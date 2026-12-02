<?php

namespace App\Support;

/**
 * (2026-11-20) THE one rule for reading a document's header discount. Every page, print and app reply uses this, so
 * a discount always shows the same way: "10% = 25.38" for a percentage discount, "25.38" for an amount.
 *
 * Why it is needed: the screens and the app saved the discount differently (survey 20-Nov-2026):
 *   - sales invoices (goods_out), proforma, quotation, SO return, sales order:
 *       `discount` = the MONEY amount; `discount_percentage` = what was typed (the % for a percentage discount)
 *       discount_type 'percentage' / 'amount' (web confirmation + app) or 1 / 0 (POS, older records) or empty
 *   - sales returns (goods_out_return):
 *       type 1 / 'percentage': `discount` = the PERCENT and `discount_amount` = the money
 *       type 0 / 'amount':     `discount` = the money (`discount_amount` was sometimes left at 0)
 *   - SO returns (so_return): type 1 = `discount` is the PERCENT, type 0 = the money
 *   - purchases (purchase, purchase_grn, purchase_order, purchase_return):
 *       type 1 = `discount` is the PERCENT and `discounted_amount` = the money; type 0 = `discount` is the money
 *   (survey 2, 20-Nov-2026; proforma / sales order: `discount` taken as the money, they have no percent)
 *
 *   Discount::of($record)            -> ['type' => 'percent'|'amount'|null, 'percent' => float|null, 'amount' => float,
 *                                        'text' => '10% = 25.38' | '25.38' | '', 'label' => 'Discount (10%)' | 'Discount']
 *   Discount::of($row, 'return' | 'so_return' | 'purchase')  for a plain DB row (models are recognised by their table)
 */
class Discount
{
    public static function isPercentType($type): bool
    {
        return in_array(strtolower(trim((string) $type)), ['percentage', 'percent', '1', '%', 'p'], true);
    }

    /** which storage pattern a table uses (null = `discount` is the money) */
    public static function kindOfTable(?string $table): ?string
    {
        return match ($table) {
            'goods_out_return' => 'return',
            'so_return' => 'so_return',
            'purchase', 'purchase_grn', 'purchase_order', 'purchase_return' => 'purchase',
            default => null,
        };
    }

    public static function of($r, ?string $kind = null, ?int $decimals = null): array
    {
        $get = fn ($k) => is_array($r) ? ($r[$k] ?? null) : ($r->$k ?? null);
        $dec = $decimals ?? 2;
        if ($kind === null && is_object($r) && method_exists($r, 'getTable')) {
            $kind = self::kindOfTable($r->getTable());
        }
        $total = (float) ($get('total') ?? 0);
        $pctType = self::isPercentType($get('discount_type'));

        if (in_array($kind, ['return', 'so_return', 'purchase'], true)) {
            $moneyCol = ['return' => 'discount_amount', 'purchase' => 'discounted_amount', 'so_return' => null][$kind];
            if ($pctType) {
                $pct = (float) ($get('discount') ?? 0);
                $amount = $moneyCol ? (float) ($get($moneyCol) ?? 0) : 0.0;
                if ($amount <= 0 && $pct > 0) $amount = round($total * $pct / 100, $dec);
            } else {
                $pct = null;
                $amount = ($moneyCol && (float) ($get($moneyCol) ?? 0) > 0) ? (float) $get($moneyCol) : (float) ($get('discount') ?? 0);
            }
        } else {
            $amount = (float) ($get('discount') ?? 0);
            $pct = null;
            if ($pctType && $amount > 0) {
                // the typed % when it really gives this amount (within one fils / cent), otherwise worked out from the total
                $typed = (float) ($get('discount_percentage') ?? 0);
                $unit = 1 / (10 ** $dec);
                if ($typed > 0 && $typed <= 100 && abs(round($total * $typed / 100, $dec) - $amount) <= $unit + 1e-9) $pct = $typed;
                elseif ($total > 0) $pct = round($amount / $total * 100, 2);
            }
        }

        $amount = round($amount, $dec);
        if (abs($amount) < 1e-9) {
            return ['type' => null, 'percent' => null, 'amount' => 0.0, 'text' => '', 'label' => 'Discount'];
        }
        $money = number_format($amount, $dec);
        $p = $pct !== null ? rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.') : null;
        return [
            'type' => $pct !== null ? 'percent' : 'amount',
            'percent' => $pct !== null ? (float) $p : null,
            'amount' => $amount,
            'text' => $p !== null ? "{$p}% = {$money}" : $money,
            'label' => $p !== null ? "Discount ({$p}%)" : 'Discount',
        ];
    }
}
