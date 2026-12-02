<?php

namespace App\Services\OrderImport;

/**
 * Typo-tolerant matcher for a small catalogue (hundreds to a few thousand names).
 * No AI: token similarity (Levenshtein + sound-alike + prefix) weighted by
 * how rare each word is (IDF), with a hard rule on pack size (1kg != 330g).
 *
 * Usage:
 *   $m = new FuzzyMatcher($normalizer);
 *   $m->index([ ['id'=>1,'name'=>'MIXED PICKLE 1KG'], ... ]);
 *   $m->search('Mixed pickle 1kg', 5);   // [['id'=>1,'name'=>..,'score'=>0.97], ...]
 */
class FuzzyMatcher
{
    protected TextNormalizer $norm;
    protected array $items = [];     // id => ['id','name','tokens','sizes','compact']
    protected array $df = [];        // token => document frequency
    protected array $vocab = [];     // token => true (for splitting glued words)
    protected int $n = 0;
    protected array $simCache = [];

    /**
     * @param float $forwardWeight share of the score from "every word of the query is in the name".
     *        Products: 0.7 (order text is short). Customers: 0.35 (PO headers are long,
     *        so it matters more that every word of the CUSTOMER name appears in them).
     */
    public function __construct(TextNormalizer $norm, protected float $forwardWeight = 0.7)
    {
        $this->norm = $norm;
    }

    public function index(iterable $rows, string $idKey = 'id', string $nameKey = 'name', ?string $extraKey = null): self
    {
        $this->items = $this->df = $this->vocab = [];
        foreach ($rows as $r) {
            $r = (array) $r;
            $text = $r[$nameKey] . ($extraKey && !empty($r[$extraKey]) ? ' ' . $r[$extraKey] : '');
            $a = $this->norm->analyse($text);
            $this->items[$r[$idKey]] = [
                'id' => $r[$idKey], 'name' => $r[$nameKey],
                'tokens' => $a['tokens'], 'sizes' => $a['sizes'], 'compact' => $a['compact'],
            ];
            foreach (array_unique($a['tokens']) as $t) {
                $this->df[$t] = ($this->df[$t] ?? 0) + 1;
                if (strlen($t) >= 3 && !is_numeric($t)) {
                    $this->vocab[$t] = true;
                }
            }
        }
        $this->n = max(1, count($this->items));
        return $this;
    }

    /** Export / import prepared index so it can be cached. */
    public function export(): array
    {
        return ['items' => $this->items, 'df' => $this->df, 'vocab' => $this->vocab, 'n' => $this->n];
    }

    public function import(array $data): self
    {
        $this->items = $data['items'];
        $this->df = $data['df'];
        $this->vocab = $data['vocab'];
        $this->n = $data['n'];
        return $this;
    }

    public function name($id): ?string
    {
        return $this->items[$id]['name'] ?? null;
    }

    public function has($id): bool
    {
        return isset($this->items[$id]);
    }

    public function search(string $text, int $limit = 5): array
    {
        $q = $this->norm->analyse($text);
        $qTokens = $this->splitGlued($q['tokens']);
        if (!$qTokens && !$q['sizes']) {
            return [];
        }

        $results = [];
        foreach ($this->items as $item) {
            $s = $this->score($qTokens, $q['sizes'], $q['compact'], $item);
            if ($s > 0.2) {
                $results[] = ['id' => $item['id'], 'name' => $item['name'], 'raw' => $s];
            }
        }
        usort($results, fn ($a, $b) => $b['raw'] <=> $a['raw'] ?: strlen($a['name']) <=> strlen($b['name']));
        $results = array_slice($results, 0, $limit);
        foreach ($results as &$r) {
            $r['score'] = round(min(1, $r['raw']), 3);
            unset($r['raw']);
        }
        return $results;
    }

    protected function idf(string $t): float
    {
        $df = $this->df[$t] ?? 0;
        return log(1 + $this->n / ($df + 0.5));
    }

    protected function score(array $qTokens, array $qSizes, string $qCompact, array $item): float
    {
        $pTokens = $item['tokens'];
        if (!$pTokens) {
            return 0;
        }

        // A bare number in the order ("curry powder 400") matching the product's size
        $pSizeNums = array_map(fn ($s) => preg_replace('/^[a-z]+/', '', $s), $item['sizes']);
        $bareSizeHit = false;
        if (!$qSizes && $pSizeNums) {
            foreach ($qTokens as $qt) {
                if (is_numeric($qt) && (in_array($qt, $pSizeNums, true) || in_array((string) ($qt * 1000), $pSizeNums, true))) {
                    $bareSizeHit = true;
                }
            }
        }

        // Forward: how well is every word of the order explained by the product?
        $num = $den = 0.0;
        $pBest = array_fill(0, count($pTokens), 0.0);
        foreach ($qTokens as $qt) {
            $best = 0.0;
            $bestIdx = -1;
            foreach ($pTokens as $i => $pt) {
                $s = $this->tokenSim($qt, $pt);
                if ($s > $best) {
                    $best = $s;
                    $bestIdx = $i;
                }
                if ($s > $pBest[$i]) {
                    $pBest[$i] = $s;
                }
            }
            if ($bareSizeHit && is_numeric($qt) && (in_array($qt, $pSizeNums, true) || in_array((string) ($qt * 1000), $pSizeNums, true))) {
                $best = 1.0;
            }
            // weight by the rarity of the product word it matched, or of the query word itself
            $w = $bestIdx >= 0 && $best > 0 ? $this->idf($pTokens[$bestIdx]) : $this->idf($qt);
            if (is_numeric($qt)) {
                $w *= 0.5;
            }
            $num += $w * $best;
            $den += $w;
        }
        $forward = $den > 0 ? $num / $den : 0;

        // Reverse: how much of the product name is covered (prefers the plain item over "twin pack" etc.)
        $rNum = $rDen = 0.0;
        foreach ($pTokens as $i => $pt) {
            $w = $this->idf($pt);
            $rNum += $w * $pBest[$i];
            $rDen += $w;
        }
        $reverse = $rDen > 0 ? $rNum / $rDen : 0;

        $score = $this->forwardWeight * $forward + (1 - $this->forwardWeight) * $reverse;

        // Glued text ("malabarsupermarket") fully contained in the name
        if (strlen($qCompact) >= 6 && str_contains($item['compact'], $qCompact)) {
            $score = max($score, 0.9);
        }

        // Pack size is a hard signal
        if ($bareSizeHit) {
            $score += 0.06;
        } elseif ($qSizes && $item['sizes']) {
            $score = array_intersect($qSizes, $item['sizes']) ? $score + 0.08 : $score * 0.55;
        } elseif ($qSizes && !$item['sizes']) {
            $score *= 0.92;
        }

        return max(0, $score);
    }

    /** 0..1 similarity between two words, tolerant to typos. */
    public function tokenSim(string $a, string $b): float
    {
        if ($a === $b) {
            return 1.0;
        }
        $k = $a < $b ? "$a|$b" : "$b|$a";
        if (isset($this->simCache[$k])) {
            return $this->simCache[$k];
        }
        $r = 0.0;
        if (!is_numeric($a) && !is_numeric($b) && strlen($a) >= 2 && strlen($b) >= 2) {
            $la = strlen($a);
            $lb = strlen($b);
            $min = min($la, $lb);
            $max = max($la, $lb);

            // prefix / abbreviation: "chick" -> "chicken", "tam" -> "tamarind"
            if ($min >= 3 && (str_starts_with($a, $b) || str_starts_with($b, $a))) {
                $r = max($r, 0.72 + 0.23 * ($min / $max));
            }
            // edit distance
            $r = max($r, 1 - levenshtein($a, $b) / $max);
            // sounds alike: chlli / chilli, tramnd / tamarind
            if ($min >= 3) {
                $ma = metaphone($a);
                $mb = metaphone($b);
                if ($ma !== '' && $ma === $mb) {
                    $r = max($r, 0.88);
                } elseif ($ma !== '' && $mb !== '') {
                    $r = max($r, 0.9 * (1 - levenshtein($ma, $mb) / max(strlen($ma), strlen($mb))));
                }
                // same letters mostly in same order (skipped vowels: "vrmcli")
                similar_text($a, $b, $pct);
                $r = max($r, ($pct / 100) * 0.9);
            }
            if ($r < 0.62) {
                $r = 0.0;
            }
        }
        return $this->simCache[$k] = $r;
    }

    /** Split "malabarsupermarket" into ["malabar","supermarket"] when both are known words. */
    protected function splitGlued(array $tokens): array
    {
        $out = [];
        foreach ($tokens as $t) {
            if (strlen($t) >= 8 && !isset($this->vocab[$t]) && !is_numeric($t)) {
                $parts = $this->greedySplit($t);
                if ($parts) {
                    array_push($out, ...$parts);
                    continue;
                }
            }
            $out[] = $t;
        }
        return $out;
    }

    protected function greedySplit(string $t): ?array
    {
        $len = strlen($t);
        for ($i = $len - 3; $i >= 3; $i--) {
            $head = substr($t, 0, $i);
            if (isset($this->vocab[$head])) {
                $tail = substr($t, $i);
                if (isset($this->vocab[$tail])) {
                    return [$head, $tail];
                }
                if (strlen($tail) >= 6 && ($rest = $this->greedySplit($tail))) {
                    return array_merge([$head], $rest);
                }
            }
        }
        return null;
    }
}
