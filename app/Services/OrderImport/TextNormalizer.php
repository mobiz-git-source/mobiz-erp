<?php

namespace App\Services\OrderImport;

/**
 * Turns free text ("Green chlli +tramnd sauce 1kg") into comparable pieces:
 *   tokens : ['green','chlli','tramnd','sauce']
 *   sizes  : ['g1000']          (kg -> g, l -> ml, so 1kg == 1000g)
 *   key    : order-insensitive string used as the memory (alias) key
 */
class TextNormalizer
{
    /** size units => [canonical, multiplier] */
    protected const SIZE_UNITS = [
        'g' => ['g', 1], 'gm' => ['g', 1], 'gms' => ['g', 1], 'gr' => ['g', 1], 'grm' => ['g', 1],
        'grms' => ['g', 1], 'gram' => ['g', 1], 'grams' => ['g', 1], 'gms.' => ['g', 1],
        'kg' => ['g', 1000], 'kgs' => ['g', 1000], 'kilo' => ['g', 1000], 'k' => ['g', 1000], 'kgm' => ['g', 1000],
        'ml' => ['ml', 1], 'mls' => ['ml', 1], 'mi' => ['ml', 1],
        'l' => ['ml', 1000], 'lt' => ['ml', 1000], 'ltr' => ['ml', 1000], 'ltrs' => ['ml', 1000],
        'litre' => ['ml', 1000], 'liter' => ['ml', 1000], 'litres' => ['ml', 1000],
    ];

    protected array $synonyms;

    public function __construct(array $wordSynonyms = [])
    {
        $this->synonyms = array_change_key_case($wordSynonyms, CASE_LOWER);
    }

    public function analyse(string $text): array
    {
        $s = mb_strtolower($text, 'UTF-8');
        $s = str_replace(['&', '+', '/', '\\'], [' and ', ' ', ' ', ' '], $s);
        $s = preg_replace("/['’`]/u", '', $s);                  // young's -> youngs
        $s = preg_replace('/(\d),(\d{3})\b/', '$1$2', $s);         // 1,000 -> 1000
        $s = preg_replace('/(\d)([a-z])/u', '$1 $2', $s);          // 330g -> 330 g
        $s = preg_replace('/([a-z])(\d)/u', '$1 $2', $s);          // x60 -> x 60
        $s = preg_replace('/[^a-z0-9.\s]+/u', ' ', $s);
        $s = preg_replace('/(?<!\d)\.|\.(?!\d)/', ' ', $s);        // keep only decimal points
        $raw = preg_split('/\s+/', trim($s), -1, PREG_SPLIT_NO_EMPTY);

        $tokens = [];
        $sizes = [];
        $n = count($raw);
        for ($i = 0; $i < $n; $i++) {
            $t = $raw[$i];
            $next = $raw[$i + 1] ?? null;

            if (is_numeric($t)) {
                // 3 x 60 g  -> pack multiplier + size
                if ($next === 'x' && isset($raw[$i + 2]) && is_numeric($raw[$i + 2])) {
                    $tokens[] = 'x' . (0 + $t);
                    $i++;
                    continue;
                }
                if ($next !== null && isset(self::SIZE_UNITS[$next])) {
                    [$unit, $mul] = self::SIZE_UNITS[$next];
                    $sizes[] = $unit . rtrim(rtrim(number_format($t * $mul, 3, '.', ''), '0'), '.');
                    $i++;
                    continue;
                }
                $tokens[] = (string) (0 + $t);
                continue;
            }
            if ($t === 'x') {
                continue;
            }
            if (array_key_exists($t, $this->synonyms)) {
                $t = $this->synonyms[$t];
                if ($t === '') {
                    continue;
                }
                foreach (preg_split('/\s+/', $t) as $part) {
                    $tokens[] = $part;
                }
                continue;
            }
            $tokens[] = $t;
        }

        $sizes = array_values(array_unique($sizes));
        $sortedTokens = $tokens;
        sort($sortedTokens);
        $sortedSizes = $sizes;
        sort($sortedSizes);

        return [
            'tokens'  => $tokens,
            'sizes'   => $sizes,
            'compact' => implode('', $tokens),
            'key'     => trim(implode(' ', array_merge($sortedTokens, $sortedSizes))),
        ];
    }

    /** Memory key for a piece of text. */
    public function key(string $text): string
    {
        return mb_substr($this->analyse($text)['key'], 0, 190);
    }

    public static function barcode(?string $code): ?string
    {
        if ($code === null) {
            return null;
        }
        $d = ltrim(preg_replace('/\D/', '', $code), '0');
        return strlen($d) >= 6 ? $d : null;
    }
}
