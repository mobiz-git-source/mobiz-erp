<?php

namespace App\Services\OrderImport;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Laravel glue: loads your products/customers, reads pasted text and
 * uploaded POs, resolves them, and stores what users confirm ("memory").
 */
class OrderImportService
{
    protected array $cfg;
    protected TextNormalizer $norm;
    protected ?OrderResolver $resolver = null;
    protected array $barcodes = [];

    public function __construct()
    {
        $this->cfg = config('order_import', []);
        $this->norm = new TextNormalizer($this->cfg['word_synonyms'] ?? []);
    }

    protected function storeId(): int
    {
        return (int) Auth::user()->store_id;
    }

    /* ------------------------------------------------------------------ */
    /*  Parse                                                              */
    /* ------------------------------------------------------------------ */

    /**
     * @param UploadedFile[] $files
     */
    public function parse(?string $text, array $files = []): array
    {
        $resolver = $this->resolver();
        $orders = [];

        if ($text !== null && trim($text) !== '') {
            foreach ($resolver->ordersFromPaste($text) as $o) {
                $orders[] = $resolver->resolve($o);
            }
        }

        $extractor = new PdfTextExtractor($this->cfg);
        $pdfParser = new PdfOrderParser($this->cfg);

        foreach (array_values($files) as $i => $file) {
            $name = $file->getClientOriginalName();
            try {
                $res = $extractor->extract($file->getRealPath(), (string) $file->getMimeType());
                $found = $res['text'] !== '' ? $pdfParser->parse($res['text']) : [];
                $found = array_values(array_filter($found, fn ($o) => !empty($o['lines'])));

                if (!$found) {
                    // Scan / photo / unknown layout: user types the lines while looking at the preview
                    $orders[] = $this->manualOrder($name, $i, $res['text'] === ''
                        ? 'Scanned or handwritten file – type the items below while looking at the preview.'
                        : 'Could not find item lines in this PDF – type the items below.');
                    continue;
                }
                foreach ($found as $o) {
                    $o['file_name'] = $name;
                    $o['file_index'] = $i;
                    $o['read_by'] = $res['method'];
                    $orders[] = $resolver->resolve($o);
                }
            } catch (\Throwable $e) {
                Log::warning('Order import failed for ' . $name . ': ' . $e->getMessage());
                $orders[] = $this->manualOrder($name, $i, 'Could not read this file – type the items below.');
            }
        }

        return ['orders' => $this->flagDuplicates($orders)];
    }

    /** Warn when a customer PO number was already entered as a Sales Order. */
    protected function flagDuplicates(array $orders): array
    {
        $poNos = array_values(array_filter(array_column($orders, 'po_no')));
        $cols = array_values(array_filter(['customer_order_no', 'po_reference'], fn ($c) => Schema::hasColumn('goods_out_order', $c)));
        if (!$poNos || !$cols) {
            return $orders;
        }
        $existing = DB::table('goods_out_order')
            ->where('store_id', $this->storeId())
            ->where(function ($q) use ($cols, $poNos) {
                foreach ($cols as $c) {
                    $q->orWhereIn($c, $poNos);
                }
            })
            ->where('status', '!=', 0)
            ->get(array_merge(['id', 'invoice_no', 'in_date'], $cols))
            ->map(function ($r) use ($poNos) {
                $r->po_key = in_array($r->customer_order_no ?? null, $poNos, true) ? $r->customer_order_no : ($r->po_reference ?? null);
                return $r;
            })
            ->groupBy('po_key');

        foreach ($orders as &$o) {
            if (!empty($o['po_no']) && isset($existing[$o['po_no']])) {
                $o['duplicates'] = $existing[$o['po_no']]->map(fn ($r) => [
                    'id' => $r->id, 'invoice_no' => $r->invoice_no, 'date' => $r->in_date,
                ])->values()->all();
            }
        }
        return $orders;
    }

    protected function manualOrder(string $fileName, int $index, string $note): array
    {
        return [
            'source' => 'scan', 'manual' => true, 'note' => $note,
            'file_name' => $fileName, 'file_index' => $index,
            'chain' => null, 'customer_key' => null, 'customer_text' => null, 'trns' => [],
            'po_no' => null, 'po_date' => null, 'delivery_date' => null, 'delivery_location' => null, 'lines' => [],
            'customer' => ['customer_id' => null, 'name' => null, 'score' => 0, 'source' => null,
                           'alias_id' => null, 'key' => null, 'text' => null, 'candidates' => []],
            'counts' => ['ok' => 0, 'check' => 0, 'none' => 0],
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  Catalogue + resolver                                               */
    /* ------------------------------------------------------------------ */

    public function resolver(): OrderResolver
    {
        if ($this->resolver) {
            return $this->resolver;
        }
        $storeId = $this->storeId();
        $data = Cache::remember(
            'order_import:index:' . $storeId . ':' . $this->fingerprint(),
            now()->addMinutes(30),
            fn () => $this->buildIndex()
        );

        $products = (new FuzzyMatcher($this->norm, 0.7))->import($data['products']);
        $customers = (new FuzzyMatcher($this->norm, 0.35))->import($data['customers']);
        $this->barcodes = $data['barcodes'];

        $scope = ($this->cfg['alias_scope'] ?? 'global') === 'customer';

        $productAlias = function (string $type, string $alias, ?int $customerId) use ($storeId, $scope) {
            $q = DB::table('product_import_aliases')
                ->where('store_id', $storeId)->where('alias_type', $type)->where('alias', $alias);
            if ($scope && $customerId) {
                $q->where(fn ($w) => $w->where('customer_id', $customerId)->orWhereNull('customer_id'))
                  ->orderByRaw('customer_id IS NULL');     // the customer's own first
            } else {
                $q->whereNull('customer_id');
            }
            $row = $q->orderByDesc('last_used_at')->first(['id', 'product_id', 'unit_id']);
            return $row ? (array) $row : null;
        };

        $customerAlias = function (string $alias) use ($storeId) {
            $row = DB::table('customer_import_aliases')->where('store_id', $storeId)->where('alias', mb_substr($alias, 0, 190))
                ->first(['id', 'customer_id']);
            return $row ? (array) $row : null;
        };

        $trnColumns = $this->customerTrnColumns();
        $customerByTrn = function (array $trns) use ($trnColumns) {
            if (!$trnColumns || !$trns) {
                return null;
            }
            return Customer::store()->where(function ($q) use ($trnColumns, $trns) {
                foreach ($trnColumns as $col) {
                    $q->orWhereIn($col, $trns);
                }
            })->value('id');
        };

        return $this->resolver = new OrderResolver(
            $this->norm, $products, $customers, new PasteParser($this->cfg['qty_units'] ?? [], $this->cfg['measure_units'] ?? []),
            $this->barcodes, $productAlias, $customerAlias, $customerByTrn, $this->cfg
        );
    }

    /** Changes when products/customers change, so the cached index refreshes. */
    protected function fingerprint(): string
    {
        try {
            $p = Product::store()->selectRaw('COUNT(*) c, MAX(updated_at) m')->first();
            $c = Customer::store()->selectRaw('COUNT(*) c, MAX(updated_at) m')->first();
            return md5(json_encode([$p?->c, $p?->m, $c?->c, $c?->m]));
        } catch (\Throwable $e) {
            return date('YmdH');   // tables without updated_at: refresh hourly
        }
    }

    protected function buildIndex(): array
    {
        $products = Product::store()
            ->with('productDetail')
            ->whereIn('product_type', $this->cfg['product_types'] ?? ['Finished', 'Service'])
            ->orderBy('name')
            ->get();

        $rows = [];
        $barcodes = [];
        foreach ($products as $p) {
            $rows[] = ['id' => $p->id, 'name' => $p->name];
            foreach ($this->cfg['barcode_paths'] ?? [] as $path) {
                $val = data_get($p, $path);
                foreach ((array) $val as $code) {
                    if (is_scalar($code) && ($bc = TextNormalizer::barcode((string) $code))) {
                        $barcodes[$bc] ??= $p->id;
                    }
                }
            }
        }

        $customers = Customer::store()->get(['id', 'name', 'code'])
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'code' => $c->code])->all();

        return [
            'products'  => (new FuzzyMatcher($this->norm, 0.7))->index($rows)->export(),
            'customers' => (new FuzzyMatcher($this->norm, 0.35))->index($customers, 'id', 'name', 'code')->export(),
            'barcodes'  => $barcodes,
        ];
    }

    protected function customerTrnColumns(): array
    {
        return Cache::remember('order_import:trn_cols', now()->addDay(), function () {
            $table = (new Customer())->getTable();
            return array_values(array_filter($this->cfg['customer_trn_columns'] ?? [], fn ($c) => Schema::hasColumn($table, $c)));
        });
    }

    /* ------------------------------------------------------------------ */
    /*  Memory                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Called when the Sales Order is submitted, with what was really saved:
     * { customer: {key, text, customer_id}, lines: [{key, text, barcode, product_id, unit_id}] }
     */
    public function learn(array $payload): array
    {
        $storeId = $this->storeId();
        $userId = Auth::id();
        $now = now();
        $saved = ['customers' => 0, 'products' => 0];

        $customerId = (int) data_get($payload, 'customer.customer_id');
        $customerKey = (string) data_get($payload, 'customer.key');
        if ($customerId && $customerKey !== '' && Customer::store()->whereKey($customerId)->exists()) {
            $alias = mb_substr($customerKey, 0, 190);
            $row = DB::table('customer_import_aliases')->where('store_id', $storeId)->where('alias', $alias)->first();
            if ($row) {
                DB::table('customer_import_aliases')->where('id', $row->id)->update([
                    'customer_id' => $customerId, 'hits' => $row->hits + 1, 'last_used_at' => $now, 'updated_at' => $now,
                ]);
            } else {
                DB::table('customer_import_aliases')->insert([
                    'store_id' => $storeId, 'alias' => $alias, 'customer_id' => $customerId,
                    'sample_text' => mb_substr((string) data_get($payload, 'customer.text'), 0, 255),
                    'hits' => 1, 'last_used_at' => $now, 'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $saved['customers']++;
        }

        $lines = array_filter((array) data_get($payload, 'lines', []), fn ($l) => !empty($l['product_id']));
        if (!$lines) {
            return $saved;
        }
        $valid = Product::store()->whereIn('id', array_column($lines, 'product_id'))->pluck('id')->flip();
        $this->resolver();   // loads our own barcodes
        $scopeCustomer = ($this->cfg['alias_scope'] ?? 'global') === 'customer' && $customerId ? $customerId : null;

        foreach ($lines as $l) {
            $pid = (int) $l['product_id'];
            if (!isset($valid[$pid])) {
                continue;
            }
            $unitId = !empty($l['unit_id']) ? (int) $l['unit_id'] : null;
            $bc = TextNormalizer::barcode($l['barcode'] ?? null);
            if ($bc && ($this->barcodes[$bc] ?? null) !== $pid) {
                $this->upsertProductAlias($storeId, $scopeCustomer, 'barcode', $bc, $pid, $unitId, $l['text'] ?? null, $userId);
                $saved['products']++;
            }
            $key = (string) ($l['key'] ?? '');
            if ($key === '' && !empty($l['text'])) {
                $key = $this->norm->key($l['text']);
            }
            if ($key !== '') {
                $this->upsertProductAlias($storeId, $scopeCustomer, 'text', mb_substr($key, 0, 190), $pid, $unitId, $l['text'] ?? null, $userId);
                $saved['products']++;
            }
        }
        return $saved;
    }

    protected function upsertProductAlias(int $storeId, ?int $customerId, string $type, string $alias, int $productId, ?int $unitId, ?string $text, ?int $userId): void
    {
        $now = now();
        $q = DB::table('product_import_aliases')->where('store_id', $storeId)->where('alias_type', $type)->where('alias', $alias);
        $customerId ? $q->where('customer_id', $customerId) : $q->whereNull('customer_id');
        $row = $q->first();

        if ($row) {
            DB::table('product_import_aliases')->where('id', $row->id)->update([
                'product_id' => $productId,
                'unit_id' => $unitId ?? ($row->product_id == $productId ? $row->unit_id : null),
                'hits' => $row->product_id == $productId ? $row->hits + 1 : 1,
                'last_used_at' => $now, 'updated_at' => $now,
            ]);
            return;
        }
        DB::table('product_import_aliases')->insert([
            'store_id' => $storeId, 'customer_id' => $customerId, 'alias_type' => $type, 'alias' => $alias,
            'sample_text' => $text !== null ? mb_substr($text, 0, 255) : null,
            'product_id' => $productId, 'unit_id' => $unitId, 'hits' => 1, 'last_used_at' => $now,
            'created_by' => $userId, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /** Remove a wrong memory (the "forget" link in the review panel). */
    public function forget(string $type, int $id): bool
    {
        $table = $type === 'customer' ? 'customer_import_aliases' : 'product_import_aliases';
        return DB::table($table)->where('store_id', $this->storeId())->where('id', $id)->delete() > 0;
    }
}
