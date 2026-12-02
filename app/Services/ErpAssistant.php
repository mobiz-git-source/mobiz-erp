<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * (2026-11-17) In-app help assistant for Mobiz ERP.
 *
 * Knowledge, all inside the ERP:
 *   resources/help/guide.md   hand-written how-to articles ("## " per article, "Keywords:" line)
 *   resources/help/pages.json every screen: address, title, fields, columns, buttons (generated from the views)
 *   the menus this user can open (same rules as the sidebar), and the store's name
 *
 * How a question is answered:
 *   1. the best matching articles / screens / menus are found by word matching (no outside service)
 *   2. if a Gemini key is set, Gemini writes the answer ONLY from those (it is told to refuse anything else)
 *   3. without a key, or when Gemini fails or its free limit is reached, the best article is shown as it is
 *   4. when nothing matches, the user is offered Mobiz support on WhatsApp
 * Only the question, the guide text and menu names go to Gemini: no customer, amount or other business data.
 */
class ErpAssistant
{
    private const STOP = ['the','a','an','to','of','in','on','for','and','or','is','are','do','does','i','we','my','our','how','what',
        'where','can','with','it','this','that','be','me','you','your','from','at','by','as','after',
        'please','pls','want','need','should','which','when','will','there','any','get','show','see','use','using','way',
        'its','about','whats','im','am','was','were','has','have','had','then','than','so','if','not','no','yes','hi','hello','thanks'];

    /** @return array{answer:string, source:string, links:array, support:bool} */
    public function answer(string $question, array $history = []): array
    {
        $user = Auth::user();
        $store = DB::table('store')->where('id', $user->store_id)->first(['id', 'name', 'invoice_company_name']);
        $storeName = $store->invoice_company_name ?? $store->name ?? 'your company';
        $menus = $this->userMenus();

        $terms = $this->fixTypos($this->terms($question . ' ' . implode(' ', array_slice(array_column($history, 'q'), -1))));
        $articles = $this->rank($this->articles(), $terms, fn ($a) => [$a['title'] => 4, $a['keywords'] => 3, $a['body'] => 1])->take(3)->values();
        $pages = $this->rank($this->pages(), $terms, fn ($p) => [$p['title'] => 4, $p['about'] => 2, implode(' ', $p['fields']) . ' ' . implode(' ', $p['buttons']) => 1, $p['url'] => 2])->take(4)->values();
        $menuHits = $this->rank(collect($menus), $terms, fn ($m) => [$m['name'] => 4, $m['section'] => 1])->take(6)->values();

        // (2026-11-17) a match must cover at least half of the question's words: "e-invoice deadline" used to
        // pull the purchase article only because it has the word "invoice"
        $words = $this->questionWords($question);
        $cov = fn ($text) => $this->coverage((string) $text, $words);
        $articles = $articles->filter(fn ($a) => $cov($a['title'] . ' ' . $a['keywords'] . ' ' . $a['body']) >= 0.5)->values();
        $pages = $pages->filter(fn ($p) => $cov($p['title'] . ' ' . $p['about'] . ' ' . implode(' ', $p['fields']) . ' ' . implode(' ', $p['buttons']) . ' ' . $p['url']) >= 0.5)->values();
        $menuHits = $menuHits->filter(fn ($m) => $cov($m['section'] . ' ' . $m['name'] . ' ' . $m['url']) >= 0.5)->values();

        $best = (float) ($articles[0]['_score'] ?? 0);
        $found = $best >= 3 || ($pages[0]['_score'] ?? 0) >= 6 || ($menuHits[0]['_score'] ?? 0) >= 4;
        $links = $this->links($articles, $pages, $menuHits, $menus);

        if (config('erp_assistant.gemini_key')) {
            try {
                $text = $this->gemini($question, $history, $storeName, $articles, $pages, $menuHits, $menus);
                $support = (bool) preg_match('/\[\[SUPPORT\]\]/', $text);
                $text = trim(str_replace('[[SUPPORT]]', '', $text));
                return ['answer' => $this->markAccess($text, $menus), 'source' => 'ai', 'links' => $support ? [] : $links, 'support' => $support || !$found];
            } catch (\Throwable $e) {
                Log::warning('ErpAssistant: Gemini failed, answering from the guide', ['error' => $e->getMessage()]);
                // falls through to the guide answer; the user is told the short answer is from the guide
            }
        }

        if (!$found) {
            return ['answer' => "I couldn't find this in the Mobiz ERP guide. Mobiz support can help: use the WhatsApp button below.",
                    'source' => 'none', 'links' => $links, 'support' => true];
        }
        if ($best >= 3) {
            $a = $articles[0];
            $more = $articles->slice(1)->filter(fn ($x) => $x['_score'] >= max(3, $best * 0.6))->pluck('title')->all();
            return ['answer' => $this->markAccess('**' . $a['title'] . "**\n" . trim($a['body']) . ($more ? "\n\nRelated: " . implode('; ', $more) . ' (ask about it)' : ''), $menus),
                    'source' => 'guide', 'links' => $links, 'support' => false];
        }
        $lines = [];
        foreach ($menuHits as $m) $lines[] = '- ' . $m['section'] . ' > [' . $m['name'] . '](' . $m['url'] . ')';
        foreach ($pages as $p) if (($p['_score'] ?? 0) >= 6 && !str_contains($p['url'], '{')) $lines[] = '- [' . $p['title'] . '](' . $p['url'] . ')' . ($p['about'] ? ': ' . $p['about'] : '');
        return ['answer' => $this->markAccess("These screens look related:\n" . implode("\n", array_unique($lines)), $menus), 'source' => 'guide', 'links' => [], 'support' => false];
    }

    // ------------------------------------------------------------------ access

    /**
     * Can this user open the page? The ERP shows each user only the menus ticked for them (User Access).
     * A page counts as theirs when one of their menus is in the same section of the system (same first part
     * of the address: /purchase-order/list lets them reach /purchase-order/create).
     */
    private function canOpen(string $url, array $menus): bool
    {
        if (!$menus) return false;
        // first part of the address without -list / -index / -create ... (menus use several styles)
        $seg = function ($u) {
            $s = strtolower(explode('/', trim((string) parse_url((string) $u, PHP_URL_PATH), '/'))[0] ?? '');
            $s = preg_replace('/([._-](list|index|create|new|report|view|all|pending))+$/', '', $s);
            // (2026-11-18) old menu addresses that now open another section (routes/web.php: they redirect to /pm)
            return in_array($s, ['projects', 'project-resources', 'skills', 'worker-camps', 'camp-rooms', 'bus-management', 'resource-allocations'], true) ? 'pm' : $s;
        };
        $want = $seg($url);
        if ($want === '') return true;
        // (2026-11-18) Projects pages are separate menus (pm, pm/projects, pm/my-work ...): the menu access rule decides
        if ($want === 'pm') return \App\Http\Middleware\MenuAccess::can(trim((string) parse_url($url, PHP_URL_PATH), '/'));
        foreach ($menus as $m) {
            $have = $seg($m['url']);
            if ($have === '') continue;
            if ($have === $want || (strlen($have) >= 5 && (str_starts_with($want, $have) || str_starts_with($have, $want)))) return true;
        }
        return false;
    }

    /** links to pages the user cannot open become plain text with a note to ask their admin */
    private function markAccess(string $text, array $menus): string
    {
        return preg_replace_callback('/\[([^\]]+)\]\((\/[^)\s]*)\)/', function ($m) use ($menus) {
            if ($this->canOpen($m[2], $menus)) return $m[0];
            // a shop admin already has every menu the company has: then the screen is not switched on for the company
            return '**' . $m[1] . '** _(' . ((int) (Auth::user()->is_shop_admin ?? 0) === 1
                ? 'not switched on for your company: ask Mobiz support'
                : 'not in your menus: ask your admin for access') . ')_';
        }, $text);
    }

    // ------------------------------------------------------------------ knowledge

    private function articles()
    {
        $file = resource_path('help/guide.md');
        return Cache::remember('erp_assistant_guide_' . @filemtime($file), 3600, function () use ($file) {
            $out = [];
            foreach (preg_split('/^## /m', (string) @file_get_contents($file)) as $i => $chunk) {
                if ($i === 0 || trim($chunk) === '') continue;
                $lines = preg_split('/\R/', trim($chunk));
                $title = trim(array_shift($lines));
                $kw = '';
                if ($lines && stripos($lines[0], 'Keywords:') === 0) $kw = trim(substr(array_shift($lines), 9));
                $out[] = ['title' => $title, 'keywords' => $kw, 'body' => trim(implode("\n", $lines))];
            }
            return $out;
        });
    }

    private function pages()
    {
        $file = resource_path('help/pages.json');
        return Cache::remember('erp_assistant_pages_' . @filemtime($file), 3600, fn () => json_decode((string) @file_get_contents($file), true) ?: []);
    }

    /** the menus this user can open: the same rules as the sidebar */
    private function userMenus(): array
    {
        $u = Auth::user();
        return Cache::remember('erp_assistant_menus_' . $u->id, 600, function () use ($u) {
            $adminChecked = DB::table('menu_details')->where('store_id', $u->store_id)->where('is_admin', 1)->where('checked', 1)->pluck('secondary_id')->all();
            if (!$adminChecked) return [];
            $q = DB::table('menus as m')->leftJoin('menu_primary as p', 'm.primary', '=', 'p.id')->where('m.status', 1);
            if ((int) $u->is_shop_admin === 1) {
                $q->whereIn('m.id', $adminChecked);
            } else {
                $q->join('menu_details as md', 'md.secondary_id', '=', 'm.id')->where('md.checked', 1)->where('md.store_id', $u->store_id)
                  ->where('md.user_id', $u->id)->where('md.is_admin', 0)->whereIn('md.secondary_id', $adminChecked);
            }
            return $q->orderBy('p.display_order')->orderBy('m.Display_Order')->get(['p.primary as section', 'm.secondary as name', 'm.url'])
                ->map(fn ($r) => ['section' => (string) $r->section, 'name' => (string) $r->name, 'url' => preg_match('~^https?://~', (string) $r->url) ? (string) $r->url : '/' . ltrim((string) $r->url, '/')])
                ->unique('url')->values()->all();
        });
    }

    /** "shcdule" -> "schedule": a word not in the guide takes the closest guide word (1-2 letters off) */
    private function fixTypos(array $terms): array
    {
        $vocab = Cache::remember('erp_assistant_vocab_' . @filemtime(resource_path('help/guide.md')), 3600, function () {
            $w = [];
            foreach ($this->articles() as $a) {
                foreach (preg_split('/[^a-z0-9]+/', strtolower($a['title'] . ' ' . $a['keywords']), -1, PREG_SPLIT_NO_EMPTY) as $x) if (strlen($x) > 3) $w[$x] = 1;
            }
            return array_keys($w);
        });
        $set = array_flip($vocab);
        foreach ($terms as $i => $t) {
            if (strlen($t) < 5 || isset($set[$t])) continue;
            if (in_array($t, ['einvoice', 'einvoicing'], true)) continue;   // a real word, not a typo of "invoice"
            $best = null; $bd = 3;
            foreach ($vocab as $v) {
                if (abs(strlen($v) - strlen($t)) > 2) continue;
                $d = levenshtein($t, $v);
                if ($d < $bd) { $bd = $d; $best = $v; }
            }
            if ($best !== null && $bd <= (strlen($t) >= 7 ? 2 : 1)) $terms[] = $best;
        }
        return array_values(array_unique($terms));
    }

    /** the question's own words (no history), for the coverage check */
    private function questionWords(string $q): array
    {
        // action words say what to do, not what it is about: they do not count for the coverage check
        $generic = ['make','create','add','new','do','doing','set','setup','open','find','change','edit','update','delete','remove','enter',
                    'record','give','send','start','stop','work','works','system','erp','mobiz','screen','page','option','possible','able'];
        $out = [];
        foreach ($this->terms($q) as $t) {
            if (in_array($t, $generic, true)) continue;
            $base = (strlen($t) > 4 && str_ends_with($t, 's')) ? substr($t, 0, -1) : $t;
            $out[$base] = array_values(array_unique(array_merge($out[$base] ?? [$base], [$t], $this->fixTypos([$t]))));
        }
        return $out;
    }

    private function coverage(string $text, array $words): float
    {
        if (!$words) return 1;   // only action words ("how to create"): ranking alone decides
        $t = ' ' . strtolower(preg_replace('/[^A-Za-z0-9]+/', ' ', $text)) . ' ';
        $hit = 0;
        foreach ($words as $forms) {
            foreach ($forms as $f) {
                if (str_contains($t, ' ' . $f . ' ') || (strlen($f) > 3 && str_contains($t, $f))) { $hit++; break; }
            }
        }
        return $hit / count($words);
    }

    private function terms(string $q): array
    {
        $q = strtolower($q);
        $q = preg_replace('/\be[\s-]?invoic\w*/', 'einvoice', $q);   // e-invoice / e invoicing: not the same as an invoice
        $q = str_replace(['p&l', 'e-mail', 'whats app'], ['pl profit loss', 'email', 'whatsapp'], $q);
        $words = preg_split('/[^a-z0-9]+/', $q, -1, PREG_SPLIT_NO_EMPTY);
        $out = [];
        foreach ($words as $w) {
            if (strlen($w) < 2 || in_array($w, self::STOP, true)) continue;
            $out[] = $w;
            if (strlen($w) > 4 && str_ends_with($w, 's')) $out[] = substr($w, 0, -1);   // invoices -> invoice
        }
        return array_values(array_unique($out));
    }

    /** word-match score: weight per field, whole words count more than parts */
    private function rank($items, array $terms, callable $fields)
    {
        return collect($items)->map(function ($it) use ($terms, $fields) {
            $score = 0;
            foreach ($fields($it) as $text => $w) {
                $t = ' ' . strtolower(preg_replace('/[^A-Za-z0-9]+/', ' ', (string) $text)) . ' ';
                foreach ($terms as $term) {
                    if (str_contains($t, ' ' . $term . ' ')) $score += $w;
                    elseif (strlen($term) > 3 && str_contains($t, $term)) $score += $w * 0.4;
                }
            }
            $it['_score'] = $score;
            return $it;
        })->filter(fn ($x) => $x['_score'] > 0)->sortByDesc('_score');
    }

    private function links($articles, $pages, $menuHits, array $menus): array
    {
        $out = [];
        foreach ($menuHits as $m) $out[$m['url']] = $m['name'];
        foreach ($pages as $p) {
            if (($p['_score'] ?? 0) < 6 || str_contains($p['url'], '{')) continue;
            if ($this->canOpen($p['url'], $menus)) $out[$p['url']] = $p['title'];
        }
        return collect($out)->map(fn ($t, $u) => ['url' => $u, 'title' => $t])->values()->take(4)->all();
    }

    // ------------------------------------------------------------------ Gemini

    private function gemini(string $question, array $history, string $storeName, $articles, $pages, $menuHits, array $menus): string
    {
        $ctx = "GUIDE ARTICLES:\n";
        foreach ($articles as $a) $ctx .= "## {$a['title']}\n{$a['body']}\n\n";
        $ctx .= "SCREENS (address | title | fields | buttons):\n";
        foreach ($pages as $p) {
            $ctx .= "{$p['url']} | {$p['title']}" . ($p['about'] ? " ({$p['about']})" : '') . ' | ' . implode(', ', array_slice($p['fields'], 0, 15)) . ' | ' . implode(', ', $p['buttons']) . "\n";
        }
        $ctx .= "\nMENUS THIS USER CAN OPEN (section > menu = address):\n";
        foreach (array_slice($menus, 0, 400) as $m) $ctx .= "{$m['section']} > {$m['name']} = {$m['url']}\n";

        $system = "You are the help assistant inside Mobiz ERP, used by {$storeName}. Answer questions about using Mobiz ERP only.\n"
            . "Rules:\n"
            . "- Use ONLY the guide articles, screens and menus given below. Never invent screens, buttons, fields or steps.\n"
            . "- Give short numbered steps with the names shown on screen. Link screens as markdown links using the given addresses, e.g. [Users](/user).\n"
            . "- If a needed screen is not in the user's menus, say they need access from their admin (User Access).\n"
            . "- If the question is not about using Mobiz ERP (general knowledge, coding, news, personal topics), politely say you only help with Mobiz ERP.\n"
            . "- If the answer is not in the material, say you are not sure and add the exact token [[SUPPORT]] at the end so the user can ask Mobiz support. Do not guess.\n"
            . "- You cannot see or change the user's data; for questions about specific records, explain where to look.\n"
            . "- Reply in the language of the question. Keep it under 180 words.\n\n" . $ctx;

        $contents = [];
        foreach (array_slice($history, -3) as $h) {
            if (!empty($h['q']) && !empty($h['a'])) {
                $contents[] = ['role' => 'user', 'parts' => [['text' => mb_substr($h['q'], 0, 500)]]];
                $contents[] = ['role' => 'model', 'parts' => [['text' => mb_substr($h['a'], 0, 1500)]]];
            }
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $question]]];

        $model = config('erp_assistant.gemini_model', 'gemini-flash-latest');
        $res = Http::timeout(25)->withHeaders(['x-goog-api-key' => config('erp_assistant.gemini_key')])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => $contents,
                'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 700],
            ]);
        if (!$res->successful()) {
            throw new \RuntimeException('Gemini HTTP ' . $res->status() . ': ' . mb_substr($res->body(), 0, 300));
        }
        $text = collect($res->json('candidates.0.content.parts') ?? [])->pluck('text')->implode('');
        if (trim($text) === '') throw new \RuntimeException('Gemini returned no text: ' . mb_substr($res->body(), 0, 300));
        return $text;
    }
}
