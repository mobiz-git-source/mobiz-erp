<?php

namespace App\Services;

use App\Models\AccountHead;
use App\Models\AccountTransactions;
use App\Models\Customer;
use App\Models\GoodsOutDetail;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\ProductSetup;
use App\Models\Production;
use App\Models\Tax;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-11-18) Sales invoice GL posting, shared by the ERP (MobizErpController::sales_postSalesInvoiceAccounting
 * and its helpers now call this) and the mobile app (App\Mobile\Models\GoodsOutApi van / POS sales).
 *
 * Moved here unchanged from the ERP controller, except that everything takes the store explicitly
 * (the invoice's store_id) instead of Auth::user()->store_id / ->Store() scopes, so it also works for the
 * app's API user and for jobs without a web login. In the ERP the two are always the same store.
 *
 * Legs: Revenue per line (product revenue GL; scrap: Scrap Sales GL), COGS / Inventory per cost-carrying line,
 * AR (grand total), VAT payable, round off, sales discount (revenue-only portion). DR must equal CR exactly.
 */
class SalesInvoicePosting
{
    private static array $lineTypeCache = [];
    private static array $storeDecimals = [];

    // ------------------------------------------------------------------ line types / product setup

    /** Every goods line (Normal, FOC, Change, Sample) takes its cost out of inventory. */
    public static function lineCarriesCost($type): bool
    {
        return (int) $type > 0;
    }

    /**
     * product_type.cogs_applicable for a line type (1 Normal, 2 FOC, 3 Change, 4 Sample):
     * 1 = the line is expected to carry revenue and gets the COGS-vs-revenue check. Unknown = true.
     */
    public static function isCogsApplicableForLineType($lineProductType): bool
    {
        $key = (int) $lineProductType;
        if (!array_key_exists($key, self::$lineTypeCache)) {
            $value = DB::table('product_type')->where('id', $key)->value('cogs_applicable');
            self::$lineTypeCache[$key] = ($value === null) ? true : (bool) $value;
        }
        return self::$lineTypeCache[$key];
    }

    /** The product's Product Setup row (active, matched on the product type name). */
    public static function productSetup($product, $storeId)
    {
        return ProductSetup::where('store_id', $storeId)
            ->where('is_active', 1)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($product->product_type ?? ''))])
            ->first();
    }

    /**
     * Product Setup cogs_required AND inventory_required; a product type not in Product Setup posts COGS.
     * (2026-12-17) a type not kept in stock (Inventory Required = No) has its purchases posted straight to its COGS GL,
     * so the sale posts no COGS / inventory reduction (it has no Inventory GL: "Inventory GL missing for product: Scan
     * Handle"), as the sales return already does.
     */
    public static function isCogsRequired($product, $storeId): bool
    {
        $setup = self::activeSetup($storeId, $product->product_type ?? '');
        return $setup ? ((bool) $setup->cogs_required && (bool) $setup->inventory_required) : true;
    }

    /**
     * (2026-11-20) the active Product Setup row of a product type, read once a minute per company and type instead of
     * once per invoice line (a 60-line invoice asked the same question 60+ times). One minute so a long-running worker
     * still sees a setup change soon.
     */
    public static function activeSetup($storeId, $productType)
    {
        static $memo = [];
        $k = $storeId . '|' . strtolower(trim((string) $productType));
        if (isset($memo[$k]) && $memo[$k][0] > time() - 60) return $memo[$k][1];
        $row = DB::table('product_setup')
            ->where('store_id', $storeId)
            ->where('is_active', 1)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim((string) $productType))])
            ->first();
        $memo[$k] = [time(), $row];
        return $row;
    }

    public static function cogsGL($product, $storeId)
    {
        return self::setupGL($product, $storeId, 'cogs_gl_id');
    }

    public static function inventoryGL($product, $storeId)
    {
        return self::setupGL($product, $storeId, 'inventory_gl_id');
    }

    private static function setupGL($product, $storeId, string $column)
    {
        if (empty($product->product_type)) return null;
        static $memo = [];   // (2026-11-20) once a minute per company, type and account (see activeSetup)
        $k = $storeId . '|' . $product->product_type . '|' . $column;
        if (isset($memo[$k]) && $memo[$k][0] > time() - 60) return $memo[$k][1];
        $setup = ProductSetup::where('store_id', $storeId)->where('name', $product->product_type)->first();
        $gl = (!$setup || empty($setup->{$column})) ? null : AccountHead::where('store_id', $storeId)->find($setup->{$column});
        $memo[$k] = [time(), $gl];
        return $gl;
    }

    public static function scrapWriteOffGL($storeId)
    {
        $writeOff = AccountHead::where('store_id', $storeId)->where('is_inventory_write_off', 1)->first();
        if (!$writeOff) {
            throw new \Exception('Inventory Write-off GL not configured - flag the account (is_inventory_write_off) in Account Heads.');
        }
        return $writeOff;
    }

    public static function scrapSalesGL($product, $storeId): int
    {
        $setup = self::productSetup($product, $storeId);
        $glId = (int) ($setup->scrap_sales_gl_id ?? 0);
        if ($glId <= 0 || !AccountHead::where('store_id', $storeId)->where('id', $glId)->exists()) {
            throw new \Exception('Scrap Sales GL not set in Product Setup for product type "'
                . ($product->product_type ?? '-') . '" (product: ' . $product->name . ').');
        }
        return $glId;
    }

    // ------------------------------------------------------------------ decimals

    /** The store's default currency decimals (2 when none is set). */
    public static function storeDecimals($storeId): int
    {
        if (!array_key_exists($storeId, self::$storeDecimals)) {
            self::$storeDecimals[$storeId] = \App\Models\Currancy::where('store_id', $storeId)->where('is_default', 1)->value('no_of_decimals');
        }
        return (int) (self::$storeDecimals[$storeId] ?? 2);
    }

    /** The invoice currency's decimals, else the store default. */
    public static function invoiceDecimals($master): int
    {
        if (!empty($master->currency_id)) {
            $d = \App\Models\Currancy::where('id', $master->currency_id)->value('no_of_decimals');
            if ($d !== null) return (int) $d;
        }
        return self::storeDecimals($master->store_id);
    }

    // ------------------------------------------------------------------ unit cost

    /** Unit cost rounded to the store's currency decimals (0 = not found). */
    public static function unitCost($productId, $unitId, $storeId, $date, &$source = null): float
    {
        $raw = self::unitCostRaw($productId, $unitId, $storeId, $date, $source);
        return round((float) $raw, self::storeDecimals($storeId));
    }

    /**
     * Unit cost of a product in a unit, as of a date:
     *   1. the latest confirmed production on or before the date (else the first one after it);
     *   2. else the last purchase / manual / VAS material cost (App\Services\ItemCostSource).
     * Converted to the line's unit through the store's product units. 0 = not found (callers stop on it):
     * a cost in another unit with no conversion is never used as-is. $source says where it came from.
     */
    public static function unitCostRaw($productId, $unitId, $storeId, $date, &$source = null)
    {
        // (2026-11-21) the same product / unit / date is asked for several times while one invoice is saved (cost
        // posting, its check, margins; repeated lines): answered once a minute instead of 2-4 queries each time
        static $memo = [];
        $k = $productId . '|' . $unitId . '|' . $storeId . '|' . substr((string) $date, 0, 10);
        if (isset($memo[$k]) && $memo[$k][0] > time() - 60) { $source = $memo[$k][2]; return $memo[$k][1]; }
        $val = self::unitCostRawUncached($productId, $unitId, $storeId, $date, $source);
        $memo[$k] = [time(), $val, $source];
        return $val;
    }

    private static function unitCostRawUncached($productId, $unitId, $storeId, $date, &$source = null)
    {
        $source = null;

        $prod = Production::where('product_id', $productId)
            ->where('store_id', $storeId)
            ->where('production_cost', '>', 0)
            ->where('status', 2)
            ->whereNull('deleted_at')
            ->whereDate('in_date', '<=', $date)
            ->orderBy('in_date', 'desc')
            ->orderBy('in_time', 'desc')
            ->first();
        if (!$prod) {
            $prod = Production::where('product_id', $productId)
                ->where('store_id', $storeId)
                ->where('production_cost', '>', 0)
                ->where('status', 2)
                ->whereNull('deleted_at')
                ->whereDate('in_date', '>', $date)
                ->orderBy('in_date', 'asc')
                ->orderBy('in_time', 'asc')
                ->first();
        }

        if ($prod && $prod->quantity > 0) {
            $baseUnitCost = $prod->production_cost / $prod->quantity;
            $source = sprintf('Production#%s unit_cost=%.4f as_of=%s', $prod->invoice_no, $baseUnitCost, sys_date($prod->in_date));
            if ($prod->unit == $unitId) {
                return round((float) $baseUnitCost, 6);
            }
            [$from, $to] = self::unitPair($productId, $prod->unit, $unitId, $storeId);
            if ($from && $to && $from->qty > 0) {
                $converted = ($baseUnitCost / $from->qty) * $to->qty;
                $source = sprintf('Production#%s unit_cost=%.4f as_of=%s converted_to_unit=%s', $prod->invoice_no, $converted, sys_date($prod->in_date), self::unitName($unitId));
                return round((float) $converted, 6);
            }
            \Log::error('resolveProductUnitCost: unit conversion missing - cost NOT returned', [
                'product_id' => $productId, 'line_unit' => $unitId, 'cost_unit' => $prod->unit,
                'store_id' => $storeId, 'production' => $prod->invoice_no,
                'from_found' => (bool) $from, 'to_found' => (bool) $to,
            ]);
            $source = sprintf('Production#%s is in unit %s; no conversion to unit %s for this store', $prod->invoice_no, $prod->unit, $unitId);
            return 0;
        }

        $mat = ItemCostSource::row((int) $productId, (int) $storeId, $date);
        if ($mat) {
            $costLabel = ItemCostSource::label($mat);
            if ($mat->unit_id == $unitId) {
                $source = sprintf('%s unit_cost=%.4f as_of=%s', $costLabel, $mat->current_wac, sys_date($mat->in_date));
                return round((float) $mat->current_wac, 6);
            }
            [$from, $to] = self::unitPair($productId, $mat->unit_id, $unitId, $storeId);
            if ($from && $to && $from->qty > 0) {
                $converted = ($mat->current_wac / $from->qty) * $to->qty;
                $source = sprintf('%s unit_cost=%.4f as_of=%s converted_to_unit=%s', $costLabel, $converted, sys_date($mat->in_date), self::unitName($unitId));
                return round((float) $converted, 6);
            }
            if (empty($mat->unit_id)) {
                $source = sprintf('%s unit_cost=%.4f as_of=%s (no unit on cost row)', $costLabel, $mat->current_wac, sys_date($mat->in_date));
                return round((float) $mat->current_wac, 6);
            }
            \Log::error('resolveProductUnitCost: unit conversion missing - cost NOT returned', [
                'product_id' => $productId, 'line_unit' => $unitId, 'cost_unit' => $mat->unit_id,
                'store_id' => $storeId, 'cost_row' => $costLabel,
                'from_found' => (bool) $from, 'to_found' => (bool) $to,
            ]);
            $source = sprintf('%s is in unit %s; no conversion to unit %s for this store', $costLabel, $mat->unit_id, $unitId);
            return 0;
        }

        $source = 'Unresolved';
        return 0;
    }

    private static function unitPair($productId, $fromUnit, $toUnit, $storeId): array
    {
        $q = fn ($u) => ProductDetail::where('product_id', $productId)->where('unit', $u)
            ->where('store_id', $storeId)->whereNull('deleted_at')->first();
        return [$q($fromUnit), $q($toUnit)];
    }

    private static function unitName($unitId)
    {
        return optional(\App\Models\Unit::find($unitId))->name ?? $unitId;
    }

    /**
     * Sets cost_amount (qty x unit cost) on every line of the invoice that carries cost, the same way
     * the ERP invoice screen does. Lines that carry no cost get 0. Throws "Cost not found for product: X (source)"
     * when a cost-carrying line has no cost, so nothing posts with a missing cost.
     */
    public static function fillLineCosts($master, ?int $decimals = null): void
    {
        $decimals ??= self::invoiceDecimals($master);
        foreach (GoodsOutDetail::where('goods_out_id', $master->id)->get() as $detail) {
            $cost = 0;
            if (self::lineCarriesCost($detail->product_type) && $detail->quantity > 0) {
                $product = Product::find($detail->item_id);
                if (!$product) {
                    throw new \Exception('Product not found for ID: ' . $detail->item_id);
                }
                if (self::isCogsRequired($product, $master->store_id)) {
                    $source = null;
                    $unitCost = self::unitCost($detail->item_id, $detail->unit, $master->store_id, $master->in_date, $source);
                    if ($unitCost <= 0) {
                        throw new \Exception('Cost not found for product: ' . $product->name . ($source ? " ({$source})" : ''));
                    }
                    $cost = round($detail->quantity * $unitCost, $decimals);
                }
            }
            if ((float) $detail->cost_amount !== (float) $cost) {
                $detail->cost_amount = $cost;
                $detail->save();
            }
        }
    }

    // ------------------------------------------------------------------ validation

    /** true, or the message saying why the invoice cannot post. */
    public static function validate($master, $details, bool $allowCogsExceedsRevenue = false)
    {
        $expectedDebits = 0;
        $expectedCredits = 0;
        $dec = self::invoiceDecimals($master);
        $storeId = $master->store_id;
        $rate = self::baseRate($master);   // (2026-11-18) cost is in AED; revenue compared to it in AED

        // 1. revenue: every line, as posted
        $revenueTotal = 0;
        foreach ($details as $detail) {
            if ($detail->quantity > 0) {
                $revenueTotal += round($detail->mrp * $detail->quantity, $dec);
            }
        }
        $expectedCredits += round($revenueTotal, $dec);

        // 1b. zero-revenue lines of a revenue line type (checked on all lines before any COGS check, SI16643)
        foreach ($details as $detail) {
            if (!self::isCogsApplicableForLineType($detail->product_type) || $detail->quantity <= 0) continue;
            $product = Product::find($detail->item_id);
            if ($product && !self::isCogsRequired($product, $storeId)) continue;
            if (round($detail->mrp * $detail->quantity, $dec) <= 0) {
                $productName = $product ? $product->name : ('ID ' . $detail->item_id);
                return "Line for product: {$productName} is set to a revenue-applicable line type but has zero revenue (rate × qty = 0).\n" .
                    "If this item is meant to be given away free, please select the correct line type (e.g. FOC / Sample) instead of the current selection.";
            }
        }

        // 2. COGS & inventory
        $cogsTotal = 0;
        foreach ($details as $detail) {
            if (!self::isCogsApplicableForLineType($detail->product_type)) continue;
            $product = Product::find($detail->item_id);
            if ($product && !self::isCogsRequired($product, $storeId)) continue;
            if ($detail->quantity <= 0) continue;

            $productName = $product ? $product->name : ('ID ' . $detail->item_id);
            $lineItemRevenue = round($detail->mrp * $detail->quantity, $dec);
            if ($detail->cost_amount <= 0) {
                // (2026-12-13) name, code and unit instead of "product ID: 13871", and what to do about it
                $code = $product && !empty($product->code) ? ' (' . $product->code . ')' : '';
                return "No cost found for {$productName}{$code} in " . self::unitName($detail->unit) . " on " . sys_date($master->in_date) . ".\n" .
                    "The cost of goods sold comes from its purchases or opening stock up to the invoice date. " .
                    "Enter its purchase / opening stock cost (or check the unit conversion), then save the invoice again.";
            }
            $cost = round($detail->cost_amount, $dec);
            if ($cost > round($lineItemRevenue * $rate, self::storeDecimals($storeId)) && !$allowCogsExceedsRevenue) {
                $costSource = null;
                self::unitCost($detail->item_id, $detail->unit, $storeId, $master->in_date, $costSource);
                $unitName = self::unitName($detail->unit);
                return "COGS exceeds revenue for product: {$productName}\n" .
                    "Sold as    : " . number_format($detail->quantity, 3) . " {$unitName} @ " . number_format($detail->mrp, $dec) . "/{$unitName}\n" .
                    "Revenue    : " . number_format($lineItemRevenue, $dec) . "\n" .
                    "COGS       : " . number_format($cost, $dec) . "\n" .
                    "Cost source: " . ($costSource ?? 'unknown') . "\n" .
                    "Please check the unit cost / quantity before posting.";
            }
            $cogsTotal += $cost;
            $expectedDebits += $cost;
            $expectedCredits += $cost;
        }

        if ($cogsTotal > round($revenueTotal * $rate, self::storeDecimals($storeId)) && !$allowCogsExceedsRevenue) {
            return "Accounting Validation Failed: Total COGS exceeds Total Revenue\n" .
                "Revenue : " . number_format($revenueTotal, $dec) . "\n" .
                "COGS    : " . number_format($cogsTotal, $dec) . "\n" .
                "Please review product costs before posting this invoice.";
        }

        // 3. AR = grand total as posted; 4. tax = total_tax as posted
        $expectedDebits += round($master->grand_total, $dec);
        $taxTotal = round($master->total_tax, $dec);
        if ($taxTotal > 0) $expectedCredits += $taxTotal;

        // 5. discount: the revenue-only portion, as posted
        if ($master->discount > 0) {
            $expectedDebits += round($revenueTotal - $master->discounted_amount, $dec);
        }

        // 6. round off
        if ($master->round_off != 0) {
            $roundOff = round($master->round_off, $dec);
            if ($roundOff > 0) $expectedCredits += abs($roundOff);
            else $expectedDebits += abs($roundOff);
        }

        $expectedDebits = round($expectedDebits, $dec);
        $expectedCredits = round($expectedCredits, $dec);
        $difference = round($expectedDebits - $expectedCredits, $dec);
        if ($difference !== 0.00) {
            return "Accounting Validation Failed [L0057]\n" .
                "Debits  : " . number_format($expectedDebits, $dec) . "\n" .
                "Credits : " . number_format($expectedCredits, $dec) . "\n" .
                "Diff    : " . number_format($difference, $dec) . "\n" .
                "Revenue : " . number_format($revenueTotal, $dec) . "\n" .
                "Tax     : " . number_format($taxTotal, $dec) . "\n" .
                "Discount: " . number_format($master->discount, $dec) . "\n" .
                "RoundOff: " . number_format($master->round_off, $dec);
        }
        return true;
    }

    // ------------------------------------------------------------------ posting

    // ------------------------------------------------------------------ currency

    /**
     * (2026-11-18) AED (base) per 1 unit of the invoice currency. 1 for an invoice in the store's default currency
     * (whatever rate is saved on it) and for job invoices (their totals are already in base). An invoice in another
     * currency must carry a rate above 0.
     */
    public static function baseRate($master): float
    {
        if ((int) ($master->is_job_invoice ?? 0) === 1 || empty($master->currency_id)) return 1.0;
        if (SalesDocCurrency::isConverted($master)) return 1.0;   // already in AED (figures as entered are in fc_*)
        $cur = \App\Models\Currancy::where('id', $master->currency_id)->first(['id', 'is_default', 'store_id']);
        if (!$cur || (int) $cur->is_default === 1) return 1.0;
        $rate = (float) ($master->exchange_rate ?? 0);
        if ($rate <= 0) {
            throw new \Exception('Invoice ' . $master->invoice_no . ' is in a foreign currency but has no exchange rate.');
        }
        return $rate;
    }

    /** an amount of the invoice currency in base (AED), at the store's decimals */
    public static function toBase($master, $amount): float
    {
        return round((float) $amount * self::baseRate($master), self::storeDecimals($master->store_id));
    }

    /**
     * Posts the invoice's GL legs under $groupNo. Lines need cost_amount set first (fillLineCosts).
     * $userId: who posted (default: the logged-in user, else the invoice's user).
     * Throws with the reason on any missing GL / cost or DR <> CR; the caller's transaction rolls back.
     *
     * (2026-11-18) Foreign-currency invoice (e.g. USD export): every money leg is worked out in the invoice currency
     * exactly as before, then converted to AED at the invoice's rate (cost of goods is already AED). A cent left by
     * rounding the converted legs goes on the largest revenue line, so the entry balances exactly in AED.
     */
    public static function post($master, int $decimals, $vatEnabled, $groupNo, bool $allowCogsExceedsRevenue = false, $userId = null): void
    {
        $storeId = $master->store_id;
        $userId ??= optional(Auth::user())->id ?? $master->user_id;
        $rate = self::baseRate($master);
        $baseDec = self::storeDecimals($storeId);
        $legs = [];   // [account, description, type, dr, cr, detailId, costSource, isMoney, isRevenue]
        $add = function ($accountId, $description, $type, $dr, $cr, $detailId = null, $costSource = null, bool $money = true, bool $revenue = false) use (&$legs) {
            $legs[] = compact('accountId', 'description', 'type', 'dr', 'cr', 'detailId', 'costSource', 'money', 'revenue');
        };

        $details = GoodsOutDetail::where('goods_out_id', $master->id)->get();

        // scrap sale: revenue to the Scrap Sales GL, cost to Inventory Write-off; selling below cost is the point
        $isScrap = (int) ($master->is_scrap ?? 0) === 1;
        $writeOffGL = null;
        if ($isScrap) {
            $writeOffGL = self::scrapWriteOffGL($storeId);
            $allowCogsExceedsRevenue = true;
        }

        $check = self::validate($master, $details, $allowCogsExceedsRevenue);
        if ($check !== true) {
            throw new \Exception($check);
        }

        $drTotal = 0;
        $crTotal = 0;
        $tracking = [];
        $revenueTotal = 0;

        foreach ($details as $detail) {
            $product = Product::find($detail->item_id);
            if (!$product) {
                throw new \Exception('Product not found for ID: ' . $detail->item_id);
            }

            // 1. revenue (credit), full amount before discount
            $fullRevenue = round($detail->mrp * $detail->quantity, $decimals);
            $revenueTotal += $fullRevenue;
            if ($fullRevenue > 0) {
                $revenueGL = $isScrap ? self::scrapSalesGL($product, $storeId) : $product->revenue_gl_id;
                if (!$revenueGL) {
                    throw new \Exception('Missing Revenue GL for Product: ' . $product->name);
                }
                $add($revenueGL, $isScrap ? 'Scrap sale - ' . $product->name : $master->remarks, 'Invoice', 0, $fullRevenue, $detail->id, null, true, true);
                $crTotal += $fullRevenue;
                $tracking[] = ['type' => 'Revenue', 'desc' => $product->name, 'debit' => 0, 'credit' => $fullRevenue];
            }

            // 2. COGS (debit) / inventory (credit): every goods line whose product needs COGS (already in base)
            if (self::lineCarriesCost($detail->product_type) && self::isCogsRequired($product, $storeId)) {
                if ($detail->quantity <= 0) continue;
                if ($detail->cost_amount <= 0) {
                    throw new \Exception('No cost found for ' . $product->name . (!empty($product->code) ? ' (' . $product->code . ')' : '')
                        . ': enter its purchase / opening stock cost, then save again.');
                }
                $cogs = round($detail->cost_amount, $baseDec);
                $costSource = null;
                self::unitCost($detail->item_id, $detail->unit, $storeId, $master->in_date, $costSource);

                $cogsGL = $isScrap ? $writeOffGL : self::cogsGL($product, $storeId);
                if (!$cogsGL) {
                    throw new \Exception('Missing COGS GL for product: ' . $product->name);
                }
                $add($cogsGL->id, ($isScrap ? 'Inventory write-off - ' : 'COGS for ') . $product->name, 'COGS', $cogs, null, $detail->id, $costSource, false);

                $inventoryGL = self::inventoryGL($product, $storeId);
                if (!$inventoryGL) {
                    throw new \Exception('Inventory GL missing for product: ' . $product->name);
                }
                $add($inventoryGL->id, 'Inventory reduction for ' . $product->name, 'Inventory', null, $cogs, $detail->id, null, false);
                $tracking[] = ['type' => 'COGS', 'desc' => $product->name, 'debit' => $cogs, 'credit' => $cogs];
            }
        }

        // 3. accounts receivable (debit)
        $customer = Customer::find($master->customer_id);
        if (!$customer) {
            throw new \Exception('Customer not found');
        }
        if (!$customer->receivable_gl_id) {
            throw new \Exception('Missing Receivable GL for customer: ' . ($customer->name ?? $master->customer_id));
        }
        $add($customer->receivable_gl_id, $master->remarks, 'Invoice', $master->grand_total, null);
        $drTotal += $master->grand_total;
        $tracking[] = ['type' => 'AR', 'desc' => 'Accounts Receivable', 'debit' => $master->grand_total, 'credit' => 0];

        // 4. VAT payable (credit)
        if ($vatEnabled != 0 && $master->total_tax > 0) {
            $tax = Tax::where('store_id', $storeId)->first();
            if (!$tax || !$tax->payable_gl) {
                throw new \Exception('Missing Tax Payable GL for store: ' . $storeId);
            }
            $add($tax->payable_gl, $master->remarks, 'Invoice', null, $master->total_tax);
            $crTotal += $master->total_tax;
            $tracking[] = ['type' => 'Tax', 'desc' => 'Sales Tax', 'debit' => 0, 'credit' => $master->total_tax];
        }

        // 5. round off
        if ($master->round_off != 0) {
            $roundOffGL = AccountHead::where('store_id', $storeId)->where('is_round_off', 1)->first();
            if (!$roundOffGL) {
                throw new \Exception('Round Off GL account not configured for store: ' . $storeId);
            }
            $roundOff = abs($master->round_off);
            if ($master->round_off > 0) {
                $add($roundOffGL->id, null, 'Invoice', null, $roundOff);
                $crTotal += $roundOff;
                $tracking[] = ['type' => 'RoundOff', 'desc' => 'Round Off', 'debit' => 0, 'credit' => $roundOff];
            } else {
                $add($roundOffGL->id, null, 'Invoice', $roundOff, null);
                $drTotal += $roundOff;
                $tracking[] = ['type' => 'RoundOff', 'desc' => 'Round Off', 'debit' => $roundOff, 'credit' => 0];
            }
        }

        // 6. sales discount (debit): the revenue-only portion (total_tax / grand_total already carry the discount)
        if ($master->discount > 0) {
            $discountGL = AccountHead::where('store_id', $storeId)->where('is_sales_discount', 1)->first();
            if (!$discountGL) {
                throw new \Exception('Sales Discount GL account not configured for store: ' . $storeId);
            }
            $discountAmount = round($revenueTotal - $master->discounted_amount, $decimals);
            $add($discountGL->id, $master->remarks, 'Invoice', $discountAmount, null);
            $drTotal += $discountAmount;
            $tracking[] = ['type' => 'Discount', 'desc' => 'Sales Discount', 'debit' => $discountAmount, 'credit' => 0];
        }

        // zero tolerance on the money legs in the invoice currency, difference taken before rounding (DR0194)
        $glDiff = round($drTotal - $crTotal, 6);
        if ($glDiff != 0) {
            \Log::error('Sales Invoice DR/CR Mismatch', [
                'invoice_no' => $master->invoice_no, 'store_id' => $storeId,
                'total_debit' => round($drTotal, $decimals), 'total_credit' => round($crTotal, $decimals),
                'difference' => $drTotal - $crTotal, 'entries' => $tracking,
            ]);
            throw new \Exception('DR/CR Mismatch! Debit: ' . number_format($drTotal, $decimals) .
                ', Credit: ' . number_format($crTotal, $decimals) .
                ', Difference: ' . number_format($drTotal - $crTotal, $decimals));
        }

        // foreign currency: money legs to base, the rounding cent on the largest revenue line
        if ($rate != 1.0) {
            foreach ($legs as $i => $l) {
                if (!$l['money']) continue;
                $legs[$i]['dr'] = $l['dr'] ? round((float) $l['dr'] * $rate, $baseDec) : $l['dr'];
                $legs[$i]['cr'] = $l['cr'] ? round((float) $l['cr'] * $rate, $baseDec) : $l['cr'];
                if ($l['description'] === null || $l['description'] === '') {
                    $legs[$i]['description'] = null;
                }
            }
            $dr = array_sum(array_map(fn ($l) => (float) $l['dr'], $legs));
            $cr = array_sum(array_map(fn ($l) => (float) $l['cr'], $legs));
            $fx = round($dr - $cr, $baseDec);
            if ($fx != 0) {
                $big = null;
                foreach ($legs as $i => $l) {
                    if ($l['revenue'] && ($big === null || (float) $l['cr'] > (float) $legs[$big]['cr'])) $big = $i;
                }
                if ($big === null) {
                    throw new \Exception('Invoice ' . $master->invoice_no . ': converting to AED left ' . $fx . ' with no revenue line to put it on.');
                }
                $legs[$big]['cr'] = round((float) $legs[$big]['cr'] + $fx, $baseDec);
            }
        }

        // write, and check again in base
        $dr = 0.0;
        $cr = 0.0;
        $narration = $master->narration;
        $code = null;
        if ($rate != 1.0) {
            $code = \App\Models\Currancy::where('id', $master->currency_id)->value('code');
        }
        foreach ($legs as $l) {
            $t = new AccountTransactions;
            $t->group_no = $groupNo;
            $t->date = $master->in_date;
            $t->account_id = $l['accountId'];
            $t->dr = $l['dr'] ?? 0;
            $t->cr = $l['cr'] ?? 0;
            $t->reference_no = $master->invoice_no;
            $t->transaction_id = $master->id;
            $t->transaction_type = $l['type'];
            $t->description = $l['description'];
            $t->narration = $code && $l['money'] ? trim(($narration ? $narration . ' · ' : '') . $code . ' @ ' . rtrim(rtrim(number_format($rate, 6, '.', ''), '0'), '.')) : $narration;
            $t->goods_out_detail_id = $l['detailId'];
            $t->cost_source = $l['costSource'];
            $t->user_id = $userId;
            $t->store_id = $storeId;
            $t->in_date = date('Y-m-d', strtotime($master->in_date));
            $t->save();
            $dr += (float) ($l['dr'] ?? 0);
            $cr += (float) ($l['cr'] ?? 0);
        }
        if (round($dr - $cr, 6) != 0 && round($dr - $cr, $baseDec) != 0) {
            \Log::error('Sales Invoice DR/CR Mismatch after posting', ['invoice_no' => $master->invoice_no, 'store_id' => $storeId, 'dr' => $dr, 'cr' => $cr, 'rate' => $rate]);
            throw new \Exception('DR/CR Mismatch! Debit: ' . number_format($dr, $baseDec) . ', Credit: ' . number_format($cr, $baseDec));
        }
    }
}
