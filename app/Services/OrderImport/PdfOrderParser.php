<?php

namespace App\Services\OrderImport;

/**
 * Reads purchase-order text (from pdftotext) into orders.
 *
 * Item lines are found generically: a barcode (8–14 digits) followed by a
 * quantity, e.g.
 *   Nesto: "1  UN01  311769  Ahmed Bombay Biriyani Masala 55gm   54529006333   12 EA  1EA  3.90  46.80 ..."
 *   Lulu : "0010 17020  PAK.  AHMED  Pakistan Mango Pickles   2737130000003   1   CAR=18KG   225.00 ..."
 * Header fields (PO no, dates, TRN, branch) use regexes, with per-chain
 * patterns from config('order_import.chains') for the customer/branch.
 *
 * A multi-page PDF holding several POs is split by PO number.
 */
class PdfOrderParser
{
    public function __construct(protected array $config = [])
    {
    }

    public function parse(string $text): array
    {
        $pages = preg_split('/\f/', $text);
        $groups = [];
        $currentPo = null;
        foreach ($pages as $page) {
            if (trim($page) === '') {
                continue;
            }
            $po = $this->poNumber($page);
            if (!$groups || ($po && $currentPo && $po !== $currentPo)) {
                $groups[] = '';
            }
            if ($po) {
                $currentPo = $po;
            }
            $groups[count($groups) - 1] .= $page . "\n";
        }

        $orders = [];
        foreach ($groups as $g) {
            $order = $this->parseOne($g);
            if ($order['lines'] || $order['po_no']) {
                $orders[] = $order;
            }
        }
        return $orders;
    }

    public function parseOne(string $text): array
    {
        $chain = null;
        foreach ($this->config['chains'] ?? [] as $name => $c) {
            if (preg_match($c['detect'], $text)) {
                $chain = $name;
                break;
            }
        }

        [$customerText, $customerKey] = $this->customer($text, $chain);

        return [
            'source'        => 'pdf',
            'chain'         => $chain,
            'customer_text' => $customerText,
            'customer_key'  => $customerKey,
            'trns'          => $this->trns($text),
            'po_no'         => $this->poNumber($text),
            'po_date'       => $this->date($text, '(?:Order|PO|LPO)\s*Date'),
            'delivery_date' => $this->date($text, '(?:Delivery|Due|Deliver\s+By|Expected)\s*Date'),
            'delivery_location' => $this->deliveryLocation($text, $chain),
            'lines'         => $this->lines($text),
        ];
    }

    public function poNumber(string $text): ?string
    {
        $patterns = [
            '/Purchase\s+Order\s*(?:No\.?|Number|#)\s*[:.]?\s*([A-Z0-9\-\/]{5,20}\d)/i',
            '/\b(?:L?PO)\s*(?:No\.?|Number|#)?\s*[:.]?\s*(\d{6,14})\b/i',
            '/\bOrder\s*(?:No\.?|Number|#)\s*[:.]?\s*([A-Z0-9\-\/]{5,20}\d)/i',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $text, $m)) {
                return trim($m[1]);
            }
        }
        return null;
    }

    protected function date(string $text, string $label): ?string
    {
        if (preg_match('/' . $label . '\s*[:.]?\s*(\d{1,2})[.\/\-](\d{1,2})[.\/\-](\d{2,4})/i', $text, $m)) {
            $y = strlen($m[3]) === 2 ? '20' . $m[3] : $m[3];
            if (checkdate((int) $m[2], (int) $m[1], (int) $y)) {
                return sprintf('%04d-%02d-%02d', $y, $m[2], $m[1]);
            }
        }
        return null;
    }

    protected function trns(string $text): array
    {
        preg_match_all('/\b(1\d{14})\b/', $text, $m);
        $own = array_map(fn ($t) => preg_replace('/\D/', '', $t), $this->config['own_trns'] ?? []);
        return array_values(array_diff(array_unique($m[1]), $own));
    }

    /**
     * Delivery address block, read by column so the supplier column on the right is not mixed in:
     *   Delivery To : LuLu Village, Muhaisnah - DXB              Address : P.O.Box -
     *                 United Arab Emirates, PO Box : 60188                 Dubai
     *   Phone : 04-2544404            Fax : 04-2544405           Phone : 04/2266173
     * -> "LuLu Village, Muhaisnah - DXB, United Arab Emirates, PO Box : 60188, Phone : 04-2544404 Fax : 04-2544405"
     */
    public function deliveryLocation(string $text, ?string $chain = null): ?string
    {
        $labels = [];
        if ($chain && !empty($this->config['chains'][$chain]['delivery_label'])) {
            $labels[] = $this->config['chains'][$chain]['delivery_label'];
        }
        $labels = array_merge($labels, [
            'Delivery\s+(?:To|Address|Location|Point)', 'Deliver\s+To', 'Ship\s+To', 'Shipping\s+Address', 'Consignee',
        ]);
        $stop = '/^(?:VAT|TRN|Tax|Purchase|Pur\.|Order|PO\b|LPO|Item|S\.?\s?No|Vendor|Supplier|Email|E-mail|Status|Time|Date|Due|Currency|Total|Remarks?|Note|Comments?|Buyer|Bill\s+To|Sold\s+To|Created|Approved|Page)\b/i';

        $lines = preg_split('/\n/', str_replace("\t", '    ', $text));
        foreach ($labels as $label) {
            foreach ($lines as $i => $line) {
                if (!preg_match('/(' . $label . ')\s*:?\s*/i', $line, $m, PREG_OFFSET_CAPTURE)) {
                    continue;
                }
                $labelCol = $m[0][1];
                $valCol = $labelCol + strlen($m[0][0]);
                $rest = substr($line, $valCol);
                // value ends where the next column starts (3+ spaces)
                $parts = preg_split('/\s{3,}/', rtrim($rest), 2);
                $first = trim($parts[0] ?? '');
                $boundary = isset($parts[1]) ? $valCol + strpos($rest, $parts[1]) : max(strlen($line), $valCol + 80);
                if ($first === '' || preg_match($stop, $first) || preg_match('/^(?:Phone|Fax|Tel|Mob)/i', $first)) {
                    continue;      // label with no value on its own line – layout not reliable here
                }
                $out = [$first];

                for ($k = $i + 1; $k <= $i + 4 && $k < count($lines); $k++) {
                    $seg = rtrim(substr(str_pad($lines[$k], $boundary), $labelCol, $boundary - $labelCol));
                    $seg = trim($seg);
                    if ($seg === '' || preg_match($stop, $seg)) {
                        break;
                    }
                    $out[] = preg_replace('/\s{2,}/', ' ', $seg);
                }
                $loc = trim(preg_replace('/\s+/', ' ', implode(', ', $out)), " ,");
                if (strlen($loc) >= 4) {
                    return mb_substr($loc, 0, 200);
                }
            }
        }
        return null;
    }

    protected function customer(string $text, ?string $chain): array
    {
        $c = $chain ? ($this->config['chains'][$chain] ?? []) : [];
        $site = !empty($c['site']) && preg_match($c['site'], $text, $m) ? $m[1] : null;
        $name = !empty($c['name']) && preg_match($c['name'], $text, $m) ? trim($m[1]) : null;
        $addr = !empty($c['address']) && preg_match($c['address'], $text, $m) ? trim($m[1]) : null;

        if (!$name) {
            // generic: "Customer:", "Bill To:", "Buyer:", "Name:"
            foreach (['Customer(?:\s+Name)?', 'Bill\s+To', 'Buyer', 'Sold\s+To', 'Ship\s+To', 'Deliver(?:y)?\s+To', 'Name'] as $lbl) {
                if (preg_match('/' . $lbl . '\s*:\s*(.+?)(?:\s{2,}|$)/mi', $text, $m) && strlen(trim($m[1])) > 2) {
                    $name = trim($m[1]);
                    break;
                }
            }
        }

        $parts = array_filter([$name, $addr]);
        $customerText = trim(implode(' ', $parts)) ?: null;
        $key = $chain && $site ? $chain . '#' . $site : null;
        return [$customerText, $key];
    }

    protected function lines(string $text): array
    {
        $lines = [];
        foreach (preg_split('/\n/', $text) as $row) {
            $row = str_replace("\t", '  ', $row);
            // barcode = 8-14 digits, then quantity, then optional UOM word
            if (!preg_match('/^(?<before>.*?)\s(?<bc>0?\d{8,14})\s+(?<qty>\d+(?:[.,]\d+)?)\s*(?<uom>[A-Za-z]{1,6})(?<uomx>[=\/\-]\S*)?(?<after>.*)$/', $row, $m)) {
                continue;
            }
            $before = rtrim($m['before']);
            if (!preg_match('/[A-Za-z]{3,}/', $before)) {
                continue;   // header / totals rows
            }
            // description = longest column (2+ spaces separate columns) that has letters
            $desc = '';
            foreach (preg_split('/\s{2,}/', trim($before)) as $col) {
                if (preg_match('/[A-Za-z]{3,}/', $col) && strlen($col) > strlen($desc)) {
                    $desc = $col;
                }
            }
            // price = first decimal number after the qty/uom, skipping pack-size "1EA"
            // drop leading item/article codes: "311769 Ahmed ..." -> "Ahmed ..."
            $desc = preg_replace('/^(?:[A-Z0-9.\-]*\d[A-Z0-9.\-]*\s+)+/', '', $desc);
            $price = null;
            if (preg_match('/(?<![\w.])(\d{1,3}(?:,\d{3})*\.\d{2,3})(?![\w.])/', $m['after'], $pm)) {
                $price = (float) str_replace(',', '', $pm[1]);
            }
            $uomRaw = strtolower($m['uom']);
            $units = $this->config['qty_units'] ?? [];
            $lines[] = [
                'raw'      => trim(preg_replace('/\s{2,}/', '  ', $row)),
                'text'     => trim($desc),
                'barcode'  => TextNormalizer::barcode($m['bc']),
                'qty'      => (float) str_replace(',', '.', $m['qty']),
                'uom'      => $units[$uomRaw] ?? $uomRaw,
                'uom_text' => $m['uom'] . ($m['uomx'] ?? ''),
                'po_price' => $price,
            ];
        }
        return $lines;
    }
}
