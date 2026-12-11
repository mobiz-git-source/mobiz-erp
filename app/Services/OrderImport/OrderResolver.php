<?php

namespace App\Services\OrderImport;

/**
 * Framework-free core: groups pasted lines into orders and resolves each
 * customer / line to your records.
 *
 * Match order for a line:  barcode  ->  memory (learned alias)  ->  fuzzy.
 * Match order for customer: memory (chain#branch or text) -> TRN -> fuzzy.
 */
class OrderResolver
{
    /**
     * @param array    $barcodes      normalised barcode => product_id
     * @param callable $productAlias  fn(string $type, string $alias, ?int $customerId): ?array{id,product_id,unit_id}
     *                                (should prefer the customer's own alias, then a global one)
     * @param callable $customerAlias fn(string $alias): ?array{id,customer_id}
     * @param callable $customerByTrn fn(array $trns): ?int
     */
    public function __construct(
        protected TextNormalizer $norm,
        protected FuzzyMatcher $products,
        protected FuzzyMatcher $customers,
        protected PasteParser $paste,
        protected array $barcodes,
        protected $productAlias,
        protected $customerAlias,
        protected $customerByTrn,
        protected array $cfg = []
    ) {
    }

    /* ------------------------------------------------------------------ */
    /*  Paste -> orders                                                    */
    /* ------------------------------------------------------------------ */

    public function ordersFromPaste(string $text): array
    {
        $orders = [];
        $cur = null;
        $sawBlank = false;
        // (2026-12-11) a product name wrapped onto two lines ("LOCALI KUNAFA 195G BAR NO.7" / "SPECIAL EDITION 50 pcs"):
        // the line without a quantity right above a quantity line is joined to it when the joined name matches a
        // product better. $prev = where that quantity-less line went; $split = the order it started (if it did).
        $prev = null;
        $split = null;

        foreach ($this->paste->parse($text) as $l) {
            if ($l['type'] === 'blank') {
                $sawBlank = true;
                $prev = null;
                continue;
            }
            $line = ['raw' => $l['raw'], 'text' => $l['text'], 'qty' => $l['qty'], 'uom' => $l['uom'],
                     'uom_text' => $l['uom_text'] ?? null, 'barcode' => null,
                     'po_price' => $l['price'] ?? null, 'price_typed' => isset($l['price'])];

            if ($l['qty'] !== null) {
                if ($prev && $cur && $this->joinsWith($prev['text'], $line['text'])) {
                    if ($prev['where'] === 'line') {
                        array_pop($cur['lines']);
                    } else {
                        array_pop($cur['header']);
                        if ($prev['split'] && !$cur['header'] && !$cur['lines']) {
                            $cur = array_pop($orders);          // it did not start a new customer after all
                        }
                    }
                    $line['text'] = $prev['text'] . ' ' . $line['text'];
                    $line['raw'] = $prev['raw'] . ' ' . $line['raw'];
                }
                $cur ??= $this->newPasteOrder();
                $cur['lines'][] = $line;
                $prev = null;
            } elseif ($cur === null || !$cur['lines']) {
                // still in the header area
                $cur ??= $this->newPasteOrder();
                // first line: header unless it clearly is a product;
                // later lines: header only if it looks more like a customer than a product
                $isHeader = !$cur['header'] ? $this->looksLikeHeader($l['text'], true) : $this->looksLikeHeader($l['text'], false);
                if (!$isHeader) {
                    $cur['lines'][] = $line;          // an item with the quantity missing
                    $prev = ['where' => 'line', 'text' => $l['text'], 'raw' => $l['raw'], 'split' => false];
                } else {
                    $cur['header'][] = $l['text'];
                    $prev = ['where' => 'header', 'text' => $l['text'], 'raw' => $l['raw'], 'split' => false];
                }
            } elseif ($this->looksLikeHeader($l['text'], $sawBlank)) {
                $orders[] = $cur;                      // next customer's order starts
                $cur = $this->newPasteOrder();
                $cur['header'][] = $l['text'];
                $prev = ['where' => 'header', 'text' => $l['text'], 'raw' => $l['raw'], 'split' => true];
            } else {
                $cur['lines'][] = $line;              // item without quantity
                $prev = ['where' => 'line', 'text' => $l['text'], 'raw' => $l['raw'], 'split' => false];
            }
            $sawBlank = false;
        }
        if ($cur) {
            $orders[] = $cur;
        }

        foreach ($orders as &$o) {
            $o['customer_text'] = trim(implode(' ', $o['header'])) ?: null;
            unset($o['header']);
        }
        return array_values(array_filter($orders, fn ($o) => $o['lines'] || $o['customer_text']));
    }

    /** (2026-12-11) the line above is the first half of this product's name: the two together match a product better */
    protected function joinsWith(string $above, string $text): bool
    {
        $alone = $this->products->search($text, 1)[0]['score'] ?? 0;
        $joined = $this->products->search($above . ' ' . $text, 1)[0]['score'] ?? 0;
        return $joined >= 0.5 && $joined > $alone + 0.05;
    }

    protected function newPasteOrder(): array
    {
        return ['source' => 'paste', 'chain' => null, 'customer_key' => null, 'trns' => [],
                'po_no' => null, 'po_date' => null, 'delivery_date' => null, 'delivery_location' => null, 'header' => [], 'lines' => []];
    }

    /** Is a quantity-less line a customer name rather than a product? */
    protected function looksLikeHeader(string $text, bool $afterBlank): bool
    {
        $c = $this->customers->search($text, 1)[0]['score'] ?? 0;
        $p = $this->products->search($text, 1)[0]['score'] ?? 0;
        if ($c >= 0.5 && $c >= $p - 0.05) {
            return true;
        }
        if ($afterBlank && $p < 0.6) {
            return true;
        }
        return $p < 0.45;
    }

    /* ------------------------------------------------------------------ */
    /*  Resolve                                                            */
    /* ------------------------------------------------------------------ */

    public function resolve(array $order): array
    {
        $order['customer'] = $this->resolveCustomer($order);
        $customerId = $order['customer']['customer_id'] ?? null;

        foreach ($order['lines'] as &$line) {
            $line = $this->resolveLine($line, $customerId);
        }
        unset($line);

        $order['counts'] = ['ok' => 0, 'check' => 0, 'none' => 0];
        foreach ($order['lines'] as $l) {
            $order['counts'][$l['status']]++;
        }
        return $order;
    }

    public function resolveCustomer(array $order): array
    {
        $text = $order['customer_text'] ?? '';
        $keys = array_filter([$order['customer_key'] ?? null, $text !== '' ? $this->norm->key($text) : null]);
        $result = ['customer_id' => null, 'name' => null, 'score' => 0, 'source' => null, 'alias_id' => null,
                   'key' => $order['customer_key'] ?? ($text !== '' ? $this->norm->key($text) : null),
                   'text' => $text ?: null, 'candidates' => []];

        foreach ($keys as $k) {
            $hit = ($this->customerAlias)($k);
            if ($hit && $this->customers->has($hit['customer_id'])) {
                return array_merge($result, ['customer_id' => $hit['customer_id'], 'name' => $this->customers->name($hit['customer_id']),
                    'score' => 1, 'source' => 'memory', 'alias_id' => $hit['id']]);
            }
        }

        if (!empty($order['trns']) && ($id = ($this->customerByTrn)($order['trns'])) && $this->customers->has($id)) {
            return array_merge($result, ['customer_id' => $id, 'name' => $this->customers->name($id), 'score' => 1, 'source' => 'trn']);
        }

        if ($text !== '') {
            $cands = $this->customers->search($text, $this->cfg['max_candidates'] ?? 5);
            $result['candidates'] = $cands;
            $top = $cands[0]['score'] ?? 0;
            $gap = $top - ($cands[1]['score'] ?? 0);
            // long PO headers dilute the score, so a clear winner is also accepted
            if ($cands && ($top >= ($this->cfg['thresholds']['customer'] ?? 0.6) || ($top >= 0.4 && $gap >= 0.2))) {
                $result = array_merge($result, ['customer_id' => $cands[0]['id'], 'name' => $cands[0]['name'],
                    'score' => $cands[0]['score'], 'source' => 'fuzzy']);
            }
        }
        return $result;
    }

    public function resolveLine(array $line, ?int $customerId): array
    {
        $t = $this->cfg['thresholds'] ?? [];
        // "almond 100 kg" with no quantity: is "100 kg" the quantity or part of the product name?
        if (($line['qty'] ?? null) === null && empty($line['barcode']) && ($split = $this->paste->splitTrailingMeasure($line['text']))) {
            $full = $this->products->search($line['text'], 1)[0]['score'] ?? 0;
            $bare = $this->products->search($split['text'], 1)[0]['score'] ?? 0;
            if ($bare >= 0.55 && $bare > $full + 0.03) {
                $line = array_merge($line, $split);
            }
        }
        $line['key'] = $line['text'] !== '' ? $this->norm->key($line['text']) : '';
        $line += ['product_id' => null, 'product_name' => null, 'score' => 0, 'source' => null,
                  'alias_id' => null, 'unit_id' => null, 'candidates' => [], 'status' => 'none'];

        $set = function (int $pid, string $source, float $score, ?array $alias = null) use (&$line) {
            $line['product_id'] = $pid;
            $line['product_name'] = $this->products->name($pid);
            $line['source'] = $source;
            $line['score'] = $score;
            $line['alias_id'] = $alias['id'] ?? null;
            $line['unit_id'] = $alias['unit_id'] ?? null;
        };

        // 1. barcode printed on the PO equals our product barcode
        if (!empty($line['barcode']) && isset($this->barcodes[$line['barcode']]) && $this->products->has($this->barcodes[$line['barcode']])) {
            $set($this->barcodes[$line['barcode']], 'barcode', 1);
        }

        // 2. memory: customer's own barcode, then the text
        if (!$line['product_id']) {
            $tries = [];
            if (!empty($line['barcode'])) {
                $tries[] = ['barcode', $line['barcode']];
            }
            if ($line['key'] !== '') {
                $tries[] = ['text', $line['key']];
            }
            foreach ($tries as [$type, $alias]) {
                $hit = ($this->productAlias)($type, $alias, $customerId);
                if ($hit && $this->products->has($hit['product_id'])) {
                    $set($hit['product_id'], 'memory', 1, $hit);
                    break;
                }
            }
        }

        // 3. nearest names (always computed when not certain, for "did you mean")
        if (!$line['product_id'] && $line['text'] !== '') {
            $cands = $this->products->search($line['text'], $this->cfg['max_candidates'] ?? 5);
            $line['candidates'] = $cands;
            if ($cands && $cands[0]['score'] >= ($t['suggest'] ?? 0.55)) {
                $set($cands[0]['id'], 'fuzzy', $cands[0]['score']);
                $gap = $cands[0]['score'] - ($cands[1]['score'] ?? 0);
                $exact = $this->norm->key($cands[0]['name']) === $line['key'];   // same words as the product name
                $line['status'] = ($exact || ($cands[0]['score'] >= ($t['confident'] ?? 0.9) && $gap >= ($t['margin'] ?? 0.12))) ? 'ok' : 'check';
                if ($exact) {
                    $line['source'] = 'exact';
                }
            }
        } elseif ($line['product_id']) {
            $line['status'] = 'ok';
        }

        return $line;
    }
}
