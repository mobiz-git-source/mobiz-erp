<?php

namespace App\Services\OrderImport;

/**
 * Reads WhatsApp / typed orders line by line.
 *
 *   Deira Al shams MALABARSUPERMARKET      -> header (no quantity)
 *   Mixed pickle 1kg 2ctn                  -> item "Mixed pickle 1kg", qty 2, uom ctn
 *   2 ctn green chilli sauce               -> item "green chilli sauce", qty 2, uom ctn
 *   Vermicelli - 10                        -> item "Vermicelli", qty 10, uom null
 *
 * Returns a flat list of lines; grouping into orders is done by the service
 * (it needs the matcher to decide whether a quantity-less line is a customer).
 */
class PasteParser
{
    protected array $qtyUnits;
    protected string $unitRe;
    protected array $measureUnits;
    protected string $measureRe;

    /**
     * @param array $qtyUnits     pack units: ctn, pcs, box …  (always a quantity)
     * @param array $measureUnits weight/volume: kg, g, ltr … (a quantity only when clearly separated,
     *                            otherwise it is part of the product name, e.g. "Mixed pickle 1kg")
     */
    public function __construct(array $qtyUnits, array $measureUnits = [])
    {
        $this->measureUnits = array_change_key_case($measureUnits ?: [
            'kg' => 'kg', 'kgs' => 'kg', 'kilo' => 'kg', 'kilos' => 'kg', 'kilogram' => 'kg', 'kilograms' => 'kg',
            'g' => 'g', 'gm' => 'g', 'gms' => 'g', 'gram' => 'g', 'grams' => 'g', 'grm' => 'g',
            'ltr' => 'ltr', 'ltrs' => 'ltr', 'litre' => 'ltr', 'litres' => 'ltr', 'liter' => 'ltr', 'liters' => 'ltr', 'l' => 'ltr', 'lt' => 'ltr',
            'ml' => 'ml', 'mls' => 'ml',
        ], CASE_LOWER);
        $mk = array_keys($this->measureUnits);
        usort($mk, fn ($a, $b) => strlen($b) <=> strlen($a));
        $this->measureRe = implode('|', array_map(fn ($k) => preg_quote($k, '/'), $mk));

        $this->qtyUnits = array_change_key_case($qtyUnits, CASE_LOWER);
        $keys = array_keys($this->qtyUnits);
        usort($keys, fn ($a, $b) => strlen($b) <=> strlen($a));
        $this->unitRe = implode('|', array_map(fn ($k) => preg_quote($k, '/'), $keys));
    }

    /** @return array<int, array{type:string, raw?:string, text?:string, qty?:float|null, uom?:string|null}> */
    public function parse(string $text): array
    {
        $out = [];
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        foreach (explode("\n", $text) as $rawLine) {
            $line = $this->clean($rawLine);
            if ($line === '') {
                $out[] = ['type' => 'blank'];
                continue;
            }
            $out[] = ['type' => 'line', 'raw' => trim($rawLine)] + $this->parseLine($line);
        }
        return $out;
    }

    public function parseLine(string $line): array
    {
        $u = $this->unitRe;
        $num = '(\d+(?:[.,]\d+)?)';

        // "almond 100 qty" | "almond qty 100" | "almond - qty: 100" | "qty 5 almond": the word is not a unit
        $line = trim(preg_replace('/\s*\b(?:qty|qnty|qtty|quantity|quantities|q)\b\.?\s*[:=\-]?\s*/iu', ' ', $line));
        $line = preg_replace('/\s+/', ' ', $line);

        // Rate / price anywhere in the line: "rate 120", "price: 12.5", "@120", "@ 120", "120 aed", "120 dhs", "120/-"
        $price = null;
        $priceRe = [
            '/(?:^|[\s,;\/\-(])(?:rate|price|prc|rt|unit\s*price|u\/?p)\s*[:=\-]?\s*(?:aed|dhs?|rs\.?)?\s*(\d+(?:[.,]\d{1,3})?)(?:\s*(?:aed|dhs?|\/-))?/iu',
            '/@\s*(?:aed|dhs?|rs\.?)?\s*(\d+(?:[.,]\d{1,3})?)(?:\s*(?:aed|dhs?|\/-|each|ea|per\s+\w+))?/iu',
            '/(?:^|[\s,;(])(?:aed|dhs?)\s*(\d+(?:[.,]\d{1,3})?)/iu',
            '/(?:^|[\s,;(])(\d+(?:[.,]\d{1,3})?)\s*(?:aed|dhs?|\/-)(?=$|[\s,;)])/iu',
        ];
        foreach ($priceRe as $re) {
            if (preg_match($re, $line, $pm)) {
                $price = (float) str_replace(',', '.', $pm[1]);
                $line = trim(str_replace($pm[0], ' ', $line));
                break;
            }
        }
        $line = trim(preg_replace('/\s+/', ' ', $line), " ,;:-");

        // (2026-12-11) "... 84 pcs 15.50" / "... 84 pcs x 15.50": a bare number after the quantity and its unit is the rate
        if ($price === null && preg_match('/^(.*?[a-z].*?)\s+(\d+(?:[.,]\d+)?)\s*(' . $u . ')\.?\s*(?:x|\*|@)?\s*(\d+(?:[.,]\d{1,3})?)$/iu', $line, $pm)) {
            $price = (float) str_replace(',', '.', $pm[4]);
            $line = $pm[1] . ' ' . $pm[2] . ' ' . $pm[3];
        }

        $r = $this->parseQty($line);
        $r['price'] = $price;
        return $r;
    }

    protected function parseQty(string $line): array
    {
        $u = $this->unitRe;
        $num = '(\d+(?:[.,]\d+)?)';

        // "almond, 100 kg" | "rice - 25 kg" | "oil: 5 ltr"  → weight/volume quantity (needs a separator)
        if (preg_match('/^(.*?[a-z].*?)\s*[,;:\-]\s*' . $num . '\s*(' . $this->measureRe . ')\.?$/iu', $line, $m)) {
            return $this->item($m[1], $m[2], $m[3], true);
        }
        // "100 kg almond" | "5 ltr of oil"
        if (preg_match('/^' . $num . '\s*(' . $this->measureRe . ')\.?\s+(?:of\s+)?([a-z].+)$/iu', $line, $m)) {
            return $this->item($m[3], $m[1], $m[2], true);
        }

        // "Mixed pickle 1kg 2ctn" | "Mixed pickle - 2 ctn" | "mixed pickle x 2 ctns."
        if (preg_match('/^(.*?)[\s\-:=,*x@]+' . $num . '\s*(' . $u . ')\.?$/iu', $line, $m) && trim($m[1]) !== '') {
            return $this->item($m[1], $m[2], $m[3]);
        }
        // "2 ctn mixed pickle" | "2ctns of mixed pickle"
        if (preg_match('/^' . $num . '\s*(' . $u . ')\.?\s+(?:of\s+|x\s+|-\s*)?(.+)$/iu', $line, $m)) {
            return $this->item($m[3], $m[1], $m[2]);
        }
        // "mixed pickle 1kg - 2" | "mixed pickle 1kg x2" | "mixed pickle = 2"
        if (preg_match('/^(.*?\S)\s*(?:[-:=]|\bx|\*)\s*' . $num . '$/iu', $line, $m)) {
            return $this->item($m[1], $m[2], null);
        }
        // "mixed pickle 1kg 2"  (plain trailing number, not a size like "1kg")
        if (preg_match('/^(.*?\D)\s+' . $num . '$/u', $line, $m) && preg_match('/[a-z]/i', $m[1])) {
            return $this->item($m[1], $m[2], null);
        }
        // "2 x mixed pickle" | "10 mixed pickle 330g"
        if (preg_match('/^' . $num . '\s*(?:x|\*|-)?\s+([a-z].+)$/iu', $line, $m)) {
            return $this->item($m[2], $m[1], null);
        }

        return ['text' => $line, 'qty' => null, 'uom' => null];
    }

    protected function item(string $text, string $qty, ?string $uom, bool $measure = false): array
    {
        $uomKey = $uom !== null ? mb_strtolower(rtrim($uom, '.')) : null;
        $map = $measure ? $this->measureUnits : $this->qtyUnits;
        return [
            'text' => trim($text, " \t-:=,;*"),
            'qty'  => (float) str_replace(',', '.', $qty),
            'uom'  => $uomKey !== null ? ($map[$uomKey] ?? $uomKey) : null,
            'uom_text' => $uom,
        ];
    }

    /** "almond 100 kg" (no separator): split off a trailing weight/volume. Used by the resolver to decide. */
    public function splitTrailingMeasure(string $text): ?array
    {
        if (preg_match('/^(.*?[a-z].*?)\s+(\d+(?:[.,]\d+)?)\s*(' . $this->measureRe . ')\.?$/iu', trim($text), $m)) {
            return $this->item($m[1], $m[2], $m[3], true);
        }
        return null;
    }

    protected function clean(string $line): string
    {
        $line = trim(preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u', '', $line));
        // WhatsApp export prefix: "[29/09/26, 2:40 pm] Name: "  or  "29/09/2026, 14:40 - Name: "
        $line = preg_replace('/^\[?\d{1,2}[\/.\-]\d{1,2}(?:[\/.\-]\d{2,4})?,?\s+\d{1,2}:\d{2}(?::\d{2})?\s*(?:[ap]\.?m\.?)?\]?\s*(?:-\s*)?[^:]{1,40}:\s*/iu', '', $line);
        // bullets and list numbering: "- ", "• ", "1. ", "2) "
        $line = preg_replace('/^(?:[-*•▪·>]+|\d{1,3}[.)])\s+/u', '', $line);
        return trim(preg_replace('/\s+/', ' ', $line));
    }
}
