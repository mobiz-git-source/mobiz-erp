<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * (2026-12-02) FUND FLOW STATEMENT of the signed-in company (working capital basis), next to the cash flow statement.
 *
 * "Funds" = working capital = the Current assets and Current liabilities of the balance sheet, classified exactly as on
 * the company's own balance sheet (MobizErpController::group_accountStages), plus every cash / bank account.
 * Same engine as the cash flow (MobizErpController::cashFlow_build, 'fullLines'): in every entry that changes working
 * capital, each line on another account counts in full (a sale shows its revenue and its cost of goods), in a section:
 *     Operations  income and expense accounts                      -> funds from (or lost in) operations
 *     Assets      non-current assets (fixed assets, investments)   -> sold = source, bought = application
 *     Loans       non-current liabilities (term loans, EOSB ...)   -> raised = source, repaid = application
 *     Capital     equity (capital introduced, drawings, dividends) -> in = source, out = application
 *     Other       accounts with no balance sheet / P&L type
 * Entries only between working capital accounts (a sale on credit collected, stock bought on credit, cash to bank) do
 * not change working capital and are left out; entries with no working capital account at all (depreciation, asset
 * write-offs, provisions on long-term accounts) are the "items not involving funds" of the reconciliation.
 * Check: working capital at start + net increase = working capital at end; any difference is shown, never hidden.
 */
class FundFlowController extends Controller
{
    private const SECTIONS = ['Operations', 'Assets', 'Loans', 'Capital', 'Other'];
    private const WC_STAGES = ['current_assets', 'current_liabilities'];

    /** [from, to, hideRev] from the request (same defaults as the cash flow statement) */
    private function period(Request $request): array
    {
        $from = $request->from_date ? date('Y-m-d', strtotime($request->from_date)) : date('Y-m-01');
        $to = $request->to_date ? date('Y-m-d', strtotime($request->to_date)) : date('Y-m-d');
        if ($to < $from) [$from, $to] = [$to, $from];
        return [$from, $to, $request->query('rev', '1') !== '0'];
    }

    /** accounts with their balance sheet / P&L section, and the working capital account ids */
    private function accounts(int $storeId): array
    {
        $stages = app(MobizErpController::class)->group_accountStages($storeId)['accounts'];
        $wc = [];
        foreach ($stages as $id => $a) {
            if ($a['st'] === 'bs' && in_array($a['stage'], self::WC_STAGES, true)) $wc[(int) $id] = true;
        }
        // cash and bank are always funds, however the chart files them
        $cash = DB::table('bank_master')->where('store_id', $storeId)->whereNotNull('gl')->where('gl', '>', 0)->pluck('gl')
            ->merge(DB::table('account_heads')->where('store_id', $storeId)->whereNull('deleted_at')->where('is_bank', 1)->pluck('id'));
        foreach ($cash as $id) if ((int) $id > 0) $wc[(int) $id] = true;
        return [$stages, array_keys($wc)];
    }

    private function sectionOf(array $stages): \Closure
    {
        return function ($acc) use ($stages) {
            $a = $stages[(int) $acc] ?? null;
            if (!$a) return 'Other';
            if ($a['st'] === 'pl') return 'Operations';
            return ['non_current_assets' => 'Assets', 'non_current_liabilities' => 'Loans', 'equity' => 'Capital'][$a['stage']] ?? 'Other';
        };
    }

    /**
     * The engine over the whole period in one pass (2026-12-02: it ran a month at a time, which read the ledger twice per
     * month; the engine now streams the entries, one journal in memory at a time).
     */
    private function build(int $storeId, string $from, string $to, $want, bool $hideRev, array $stages, array $wcIds, bool $withDaily = false): array
    {
        $mz = app(MobizErpController::class);
        $opt = ['fundIds' => $wcIds, 'secOf' => $this->sectionOf($stages), 'sections' => self::SECTIONS, 'fullLines' => true,
            'emptyError' => 'No working capital account found: the balance sheet has no Current assets or Current liabilities. Check the account types in the chart of accounts.'];
        $acc = []; $res = null; $detail = []; $daily = [];
        $sum = ['unallocated' => 0.0, 'reversed' => 0.0, 'reversedCount' => 0, 'journals' => 0, 'transfers' => 0];
        foreach ([[$from, $to]] as [$s, $e]) {
            $r = $mz->fundFlow_engine($storeId, $s, $e, $want, $hideRev, $opt, $withDaily);
            if ($r['error']) return $r;
            $res = $r;
            foreach (array_keys($sum) as $k) $sum[$k] += $r[$k];
            foreach ($r['sections'] as $sec => $x) {
                foreach ($x['rows'] as $row) {
                    $a = &$acc[$sec][$row['id']];
                    $a = $a ? ['in' => $a['in'] + $row['in'], 'out' => $a['out'] + $row['out']] + $a : $row;
                    unset($a);
                }
            }
            foreach ($r['detail'] as $d) $detail[] = $d;
            foreach ($r['daily'] ?? [] as $day => $v) foreach ($v as $k => $x) $daily[$day][$k] = ($daily[$day][$k] ?? 0) + $x;
        }
        if (!$res) return ['error' => 'Choose a period.'];
        $eps = $res['eps'];
        $out = [];
        foreach (self::SECTIONS as $sec) {
            $rows = [];
            foreach ($acc[$sec] ?? [] as $row) {
                $row['net'] = $row['in'] + $row['out'];
                if (abs($row['in']) > $eps || abs($row['out']) > $eps) $rows[] = $row;
            }
            usort($rows, fn ($a, $b) => abs($b['net']) <=> abs($a['net']));
            $out[$sec] = ['rows' => $rows, 'in' => array_sum(array_column($rows, 'in')), 'out' => array_sum(array_column($rows, 'out')), 'net' => array_sum(array_column($rows, 'net'))];
        }
        return ['sections' => $out, 'detail' => $detail, 'daily' => $daily] + $sum + $res;
    }

    public function index(Request $request)
    {
        $storeId = (int) Auth::user()->store_id;
        [$from, $to, $hideRev] = $this->period($request);
        $data = ['from' => $from, 'to' => $to, 'hideRev' => $hideRev, 'error' => null, 'currencyDecimals' => 2];
        try {
            [$stages, $wcIds] = $this->accounts($storeId);
            $ff = $this->build($storeId, $from, $to, null, $hideRev, $stages, $wcIds, true);
            $data['currencyDecimals'] = $ff['currencyDecimals'] ?? 2;
            if (!empty($ff['error'])) return view('account-fund_flows.index', ['error' => $ff['error']] + $data);
            $eps = $ff['eps'];
            $base = $ff['base']; $d = $ff['dateExpr'];
            $S = $ff['sections'];

            // ---- funds from operations, by P&L section, and the net profit it comes from ----
            $label = fn ($id) => $stages[$id]['label'] ?? 'Other income and expenses';
            $opsBy = [];
            foreach ($S['Operations']['rows'] as $r) {
                $l = $label($r['id']);
                $opsBy[$l]['rows'][] = $r;
                $opsBy[$l]['net'] = ($opsBy[$l]['net'] ?? 0) + $r['net'];
            }
            $plIds = array_keys(array_filter($stages, fn ($a) => $a['st'] === 'pl'));
            // (2026-12-02) one pass for the P&L of the period and the working capital at start and end (was three)
            $agg = $base()->whereIn('account_id', array_values(array_unique(array_merge($plIds, $wcIds))) ?: [0])->whereRaw("$d <= ?", [$to])
                ->groupBy('account_id')
                ->selectRaw("account_id, COALESCE(SUM(CASE WHEN $d < ? THEN COALESCE(dr, 0) - COALESCE(cr, 0) END), 0) AS o, COALESCE(SUM(dr), 0) - COALESCE(SUM(cr), 0) AS c, COALESCE(SUM(CASE WHEN $d >= ? THEN COALESCE(cr, 0) - COALESCE(dr, 0) END), 0) AS p", [$from, $from])
                ->get()->keyBy('account_id');
            $plSet = array_flip($plIds);
            $plNet = $agg->filter(fn ($x, $id) => isset($plSet[$id]) && abs((float) $x->p) > $eps)->map(fn ($x) => (float) $x->p);
            $netProfit = (float) $plNet->sum();
            $opsNet = [];
            foreach ($S['Operations']['rows'] as $r) $opsNet[$r['id']] = $r['net'];
            $names = DB::table('account_heads')->where('store_id', $storeId)->whereIn('id', array_unique(array_merge(array_keys($opsNet), $plNet->keys()->all(), $wcIds)) ?: [0])
                // (2026-12-02) opening_balance only where the column exists (as the balance sheet does)
                ->get(array_merge(['id', 'Code', 'name'], \Illuminate\Support\Facades\Schema::hasColumn('account_heads', 'opening_balance') ? ['opening_balance'] : []))->keyBy('id');
            $nm = fn ($id) => html_entity_decode((string) ($names[$id]->name ?? ('Account ' . $id)), ENT_QUOTES | ENT_HTML5);
            $adjust = [];
            foreach (array_unique(array_merge(array_keys($opsNet), $plNet->keys()->all())) as $id) {
                $x = ($opsNet[$id] ?? 0) - (float) ($plNet[$id] ?? 0);   // + = added back (an expense that used no funds)
                if (abs($x) > $eps) $adjust[] = ['id' => (int) $id, 'code' => $names[$id]->Code ?? '', 'name' => $nm($id), 'section' => $label($id), 'amount' => $x];
            }
            usort($adjust, fn ($a, $b) => abs($b['amount']) <=> abs($a['amount']));
            $ffo = $S['Operations']['net'];

            // ---- sources and applications ----
            $titles = ['Assets' => ['Sale of non-current assets', 'Purchase of non-current assets'],
                'Loans' => ['Long-term loans and liabilities raised', 'Long-term loans and liabilities repaid'],
                'Capital' => ['Capital introduced', 'Drawings, dividends and capital withdrawn'],
                'Other' => ['Other accounts (no balance sheet or P&L type)', 'Other accounts (no balance sheet or P&L type)']];
            $src = []; $app = [];
            if ($ffo > $eps) $src[] = ['key' => 'ffo', 'title' => 'Funds from operations', 'rows' => [], 'total' => $ffo];
            if ($ffo < -$eps) $app[] = ['key' => 'ffo', 'title' => 'Funds lost in operations', 'rows' => [], 'total' => -$ffo];
            foreach ($titles as $sec => [$tIn, $tOut]) {
                $in = array_values(array_filter($S[$sec]['rows'], fn ($r) => $r['in'] > $eps));
                $ou = array_values(array_filter($S[$sec]['rows'], fn ($r) => $r['out'] < -$eps));
                usort($in, fn ($a, $b) => $b['in'] <=> $a['in']);
                usort($ou, fn ($a, $b) => $a['out'] <=> $b['out']);
                if ($in) $src[] = ['key' => $sec, 'title' => $tIn, 'rows' => array_map(fn ($r) => $r + ['amount' => $r['in']], $in), 'total' => array_sum(array_column($in, 'in'))];
                if ($ou) $app[] = ['key' => $sec, 'title' => $tOut, 'rows' => array_map(fn ($r) => $r + ['amount' => -$r['out']], $ou), 'total' => -array_sum(array_column($ou, 'out'))];
            }
            $rest = $ff['unallocated'] + $ff['reversed'];
            if ($ff['unallocated'] > $eps) $src[] = ['key' => 'unallocated', 'title' => 'Entries without a journal group (other side unknown)', 'rows' => [], 'total' => $ff['unallocated']];
            if ($ff['unallocated'] < -$eps) $app[] = ['key' => 'unallocated', 'title' => 'Entries without a journal group (other side unknown)', 'rows' => [], 'total' => -$ff['unallocated']];
            if ($ff['reversed'] > $eps) $src[] = ['key' => 'reversed', 'title' => 'Cancelled and reversed entries (net)', 'rows' => [], 'total' => $ff['reversed']];
            if ($ff['reversed'] < -$eps) $app[] = ['key' => 'reversed', 'title' => 'Cancelled and reversed entries (net)', 'rows' => [], 'total' => -$ff['reversed']];
            $totSrc = array_sum(array_column($src, 'total'));
            $totApp = array_sum(array_column($app, 'total'));
            $netIncrease = $totSrc - $totApp;   // = ffo + assets + loans + capital + other + rest

            // ---- schedule of changes in working capital ----
            $o = $agg->map(fn ($x) => (float) $x->o); $c = $agg->map(fn ($x) => (float) $x->c);
            $wc = ['current_assets' => [], 'current_liabilities' => []];
            $opening = 0.0;
            foreach ($wcIds as $id) {
                $stage = ($stages[$id]['stage'] ?? '') === 'current_liabilities' ? 'current_liabilities' : 'current_assets';
                $credit = $stage === 'current_liabilities';
                $ob = (float) ($names[$id]->opening_balance ?? 0);   // as the balance sheet does: debit side for assets, credit side for liabilities
                $open = (float) ($o[$id] ?? 0) + ($credit ? -$ob : $ob);
                $close = (float) ($c[$id] ?? 0) + ($credit ? -$ob : $ob);
                $opening += $open;
                if (abs($open) <= $eps && abs($close) <= $eps) continue;
                $sg = $credit ? -1 : 1;   // liabilities shown as credit balances
                $wc[$stage][] = ['id' => $id, 'code' => $names[$id]->Code ?? '', 'name' => $nm($id), 'open' => $sg * $open, 'close' => $sg * $close,
                    'effect' => $close - $open];   // effect on working capital: + increase, - decrease
            }
            foreach ($wc as &$list) usort($list, fn ($a, $b) => abs($b['effect']) <=> abs($a['effect']));
            unset($list);
            $tot = fn ($st, $k) => array_sum(array_column($wc[$st], $k));
            $wcOpen = $tot('current_assets', 'open') - $tot('current_liabilities', 'open');
            $wcClose = $tot('current_assets', 'close') - $tot('current_liabilities', 'close');
            $wcChange = $wcClose - $wcOpen;
            // the period comparison below the tiles asks for the same period next: keep what it needs for 10 minutes
            $this->remember($storeId, $from, $to, $hideRev, ['daily' => $ff['daily'], 'opening' => $opening, 'dec' => $ff['currencyDecimals']]);

            return view('account-fund_flows.index', $data + [
                'sections' => $S, 'opsBy' => $opsBy, 'ffo' => $ffo, 'netProfit' => $netProfit, 'adjust' => $adjust,
                'src' => $src, 'app' => $app, 'totSrc' => $totSrc, 'totApp' => $totApp, 'netIncrease' => $netIncrease,
                'wc' => $wc, 'wcOpen' => $wcOpen, 'wcClose' => $wcClose, 'wcChange' => $wcChange, 'difference' => $wcChange - $netIncrease,
                'journals' => $ff['journals'], 'transfers' => $ff['transfers'], 'reversedCount' => $ff['reversedCount'],
                'wcCount' => count($wcIds),
            ]);
        } catch (\Throwable $e) {
            Log::error('Fund flow statement failed', ['error' => $e->getMessage(), 'at' => $e->getFile() . ':' . $e->getLine(), 'store_id' => $storeId]);
            return view('account-fund_flows.index', ['error' => 'The fund flow statement could not be worked out: ' . Str::limit($e->getMessage(), 300)] + $data);
        }
    }

    private function cacheKey(int $storeId, string $from, string $to, bool $hideRev): string
    {
        return "fundflow:split:$storeId:$from:$to:" . ($hideRev ? 1 : 0);
    }

    private function remember(int $storeId, string $from, string $to, bool $hideRev, array $v): void
    {
        try { \Illuminate\Support\Facades\Cache::put($this->cacheKey($storeId, $from, $to, $hideRev), $v, now()->addMinutes(10)); } catch (\Throwable $e) {}
    }

    /**
     * (2026-12-02) period comparison: fund-flow-statement/split?from_date=&to_date=&split=week|month|quarter|half|year
     * Per period: working capital at start, funds from operations, non-current assets, loans, capital, other, net
     * increase, working capital at end (the running balance of the working capital accounts).
     */
    public function split(Request $request)
    {
        try {
            $storeId = (int) Auth::user()->store_id;
            [$from, $to, $hideRev] = $this->period($request);
            $mz = app(MobizErpController::class);
            $buckets = $mz->fundFlow_buckets($from, $to, (string) $request->query('split', 'month'));
            // (2026-12-02) the statement page just worked this out for the same period: reuse it (10 minutes)
            $cached = null;
            try { $cached = \Illuminate\Support\Facades\Cache::get($this->cacheKey($storeId, $from, $to, $hideRev)); } catch (\Throwable $e) {}
            if (is_array($cached) && isset($cached['daily'], $cached['opening'], $cached['dec'])) {
                ['daily' => $daily, 'opening' => $opening, 'dec' => $dec] = $cached;
            } else {
                [$stages, $wcIds] = $this->accounts($storeId);
                $ff = $this->build($storeId, $from, $to, null, $hideRev, $stages, $wcIds, true);
                if (!empty($ff['error'])) return response()->json(['success' => false, 'error' => $ff['error']], 422);
                $d = $ff['dateExpr']; $base = $ff['base']; $dec = $ff['currencyDecimals'];
                $ob = 0.0;
                if (\Illuminate\Support\Facades\Schema::hasColumn('account_heads', 'opening_balance')) {
                    foreach (DB::table('account_heads')->whereIn('id', $wcIds ?: [0])->get(['id', 'opening_balance']) as $h) {
                        $ob += (($stages[$h->id]['stage'] ?? '') === 'current_liabilities' ? -1 : 1) * (float) $h->opening_balance;
                    }
                }
                $opening = $ob + (float) $base()->whereIn('account_id', $wcIds)->whereRaw("$d < ?", [$from])
                    ->selectRaw('COALESCE(SUM(dr), 0) - COALESCE(SUM(cr), 0) AS b')->value('b');
                $daily = $ff['daily'];   // with 'move': the working capital accounts' own change, by day (from the engine)
                $this->remember($storeId, $from, $to, $hideRev, ['daily' => $daily, 'opening' => $opening, 'dec' => $dec]);
            }
            $buckets = $mz->fundFlow_fill($buckets, $daily, array_merge(self::SECTIONS, ['Unallocated', 'move']));
            $run = $opening;
            foreach ($buckets as &$b) {
                $v = $b['v'];
                $net = $v['Operations'] + $v['Assets'] + $v['Loans'] + $v['Capital'] + $v['Other'] + $v['Unallocated'];
                $b['v'] = ['open' => round($run, $dec), 'ffo' => round($v['Operations'], $dec), 'assets' => round($v['Assets'], $dec),
                    'loans' => round($v['Loans'], $dec), 'capital' => round($v['Capital'], $dec), 'other' => round($v['Other'] + $v['Unallocated'], $dec),
                    'net' => round($net, $dec)];
                $run += $v['move'];
                $b['v']['close'] = round($run, $dec);
            }
            unset($b);
            return response()->json(['success' => true, 'opening' => round($opening, $dec), 'buckets' => $buckets]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'error' => collect($e->errors())->flatten()->first()], 422);
        } catch (\Throwable $e) {
            Log::error('Fund flow period split failed', ['error' => $e->getMessage(), 'at' => $e->getFile() . ':' . $e->getLine()]);
            return response()->json(['success' => false, 'error' => 'The period comparison could not be loaded: ' . Str::limit($e->getMessage(), 300)], 500);
        }
    }

    /**
     * Drill-down: the entries behind one line. GET fund-flow-statement/details?from_date=&to_date=&account=<id>|unallocated|reversed|all
     * One row per entry: date, reference, type, description, the working capital accounts on it, and the funds put on this account.
     */
    public function details(Request $request)
    {
        try {
            $storeId = (int) Auth::user()->store_id;
            [$from, $to, $hideRev] = $this->period($request);
            $want = (string) $request->query('account', '');
            if (!in_array($want, ['unallocated', 'all', 'reversed'], true) && !ctype_digit($want)) {
                return response()->json(['success' => false, 'error' => 'Choose an account.'], 422);
            }
            if (ctype_digit($want) && !DB::table('account_heads')->where('store_id', $storeId)->where('id', (int) $want)->exists()) {
                return response()->json(['success' => false, 'error' => 'Account not found.'], 404);
            }
            [$stages, $wcIds] = $this->accounts($storeId);
            $ff = $this->build($storeId, $from, $to, $want, $hideRev || $want === 'reversed', $stages, $wcIds);
            if (!empty($ff['error'])) return response()->json(['success' => false, 'error' => $ff['error']], 422);
            $detail = $ff['detail'];
            $dec = $ff['currencyDecimals'];
            if (count($detail) > 5000) {
                return response()->json(['success' => false, 'error' => 'More than 5,000 entries: choose a shorter period.'], 422);
            }

            $groups = collect($detail)->pluck('g')->filter(fn ($g) => $g !== null)->unique()->values();
            $info = collect();
            foreach ($groups->chunk(1000) as $chunk) {
                $info = $info->concat($ff['base']()->whereIn('group_no', $chunk->all())->orderBy('id')
                    ->get(['id', 'group_no', 'account_id', 'date', 'reference_no', 'transaction_type', 'description', 'narration']));
            }
            $byGroup = $info->groupBy('group_no');
            $lineIds = collect($detail)->pluck('line')->filter()->all();
            $singles = $lineIds ? $ff['base']()->whereIn('id', $lineIds)
                ->get(['id', 'group_no', 'account_id', 'date', 'reference_no', 'transaction_type', 'description', 'narration'])->keyBy('id') : collect();

            $ids = collect($detail)->flatMap(fn ($x) => array_merge($x['cash'] ?? [], $x['acc'] ? [$x['acc']] : []))->unique()->all();
            if (ctype_digit($want)) $ids[] = (int) $want;
            $heads = DB::table('account_heads')->where('store_id', $storeId)->whereIn('id', $ids ?: [0])->get(['id', 'Code', 'name'])->keyBy('id');
            $nm = fn ($id) => isset($heads[$id]) ? html_entity_decode((string) $heads[$id]->name, ENT_QUOTES | ENT_HTML5) : ('Account ' . $id);
            $date = function ($v) {
                if (!$v) return ['', ''];
                $v = substr((string) $v, 0, 10);
                try {
                    $c = preg_match('/^\d{4}-/', $v) ? Carbon::createFromFormat('Y-m-d', $v) : Carbon::createFromFormat('d-m-Y', $v);
                } catch (\Throwable $e) {
                    return [$v, $v];
                }
                return [$c->toDateString(), sys_date($c->toDateString())];
            };
            $secName = ['Operations' => 'Operations', 'Assets' => 'Non-current assets', 'Loans' => 'Long-term loans', 'Capital' => 'Capital', 'Other' => 'Other', 'Reversed' => 'Reversed', '' => ''];

            $rows = [];
            foreach ($detail as $x) {
                if ($x['g'] === null) {
                    $l = $singles[$x['line']] ?? null;
                } else {
                    $ls = $byGroup[$x['g']] ?? collect();
                    $l = ($x['acc'] ? $ls->firstWhere('account_id', $x['acc']) : null) ?? $ls->first(fn ($r) => in_array((int) $r->account_id, $x['cash'], true)) ?? $ls->first();
                }
                if (!$l) continue;
                [$iso, $shown] = $date($l->date);
                $desc = trim((string) ($l->description ?? ''));
                if ($l->narration && $l->narration !== $l->description) $desc = trim($desc . ($desc !== '' ? ' — ' : '') . $l->narration);
                $wcNames = array_values(array_unique(array_map($nm, $x['cash'])));
                $rows[] = [
                    'line' => (int) $l->id, 'group' => $x['g'], 'iso' => $iso, 'date' => $shown,
                    'ref' => (string) ($l->reference_no ?? ''), 'type' => (string) ($l->transaction_type ?? ''),
                    'desc' => html_entity_decode($desc, ENT_QUOTES | ENT_HTML5),
                    'account' => $x['acc'] ? trim(($heads[$x['acc']]->Code ?? '') . ' ' . $nm($x['acc'])) : '',
                    'section' => $secName[$x['sec']] ?? $x['sec'],
                    'fund' => count($wcNames) > 3 ? implode(', ', array_slice($wcNames, 0, 3)) . ' +' . (count($wcNames) - 3) : implode(', ', $wcNames),
                    'split' => isset($x['part']) && $x['part'] < 0.99995 ? round($x['part'] * 100, 1) : null,
                    'amt' => round($x['amt'], $dec),
                ];
            }
            usort($rows, fn ($a, $b) => [$a['iso'], $a['line']] <=> [$b['iso'], $b['line']]);

            $title = $want === 'all' ? 'All entries that changed working capital'
                : ($want === 'reversed' ? 'Cancelled and reversed entries'
                : ($want === 'unallocated' ? 'Entries without a journal group' : trim(($heads[(int) $want]->Code ?? '') . ' ' . $nm((int) $want))));
            return response()->json([
                'success' => true, 'title' => $title, 'rows' => $rows, 'count' => count($rows),
                'in' => round(array_sum(array_map(fn ($r) => max($r['amt'], 0), $rows)), $dec),
                'out' => round(array_sum(array_map(fn ($r) => min($r['amt'], 0), $rows)), $dec),
                'net' => round(array_sum(array_column($rows, 'amt')), $dec),
            ]);
        } catch (\Throwable $e) {
            Log::error('Fund flow details failed', ['account' => $request->query('account'), 'error' => $e->getMessage(), 'at' => $e->getFile() . ':' . $e->getLine()]);
            return response()->json(['success' => false, 'error' => 'Could not load the entries: ' . Str::limit($e->getMessage(), 300)], 500);
        }
    }
}
