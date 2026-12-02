<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-11-25) GROUP CONSOLIDATED REPORTS (group login): P&L, balance sheet, trial balance, cash flow, fund flow,
 * and the chart mapping that lines the companies' accounts up.
 *
 * Every company keeps its own chart. Each account is classified into its statement section exactly as in the company's
 * own P&L / balance sheet (MobizErpController::group_accountStages), then shown on a GROUP LINE: the account's name,
 * or the group line chosen for it in Chart mapping (group_account_map). Accounts with the same group line add up.
 * Columns: the group company, each member, and the group total.
 *
 * Eliminations column:
 *  - the inter-company accounts used by fund transfers (ic_accounts): shown on one line and taken out;
 *  - (2026-11-25, v5) trade between the companies: in Inter-company trade each company names the customer and the supplier
 *    that stand for each other company (ic_parties). Sales to those customers (less returns) come out of revenue and
 *    cost of sales; what they owe / are owed comes out of receivables and payables (a difference between the two
 *    sides is shown in equity, to be checked).
 */
class GroupReportController extends GroupController
{
    private array $stagesMemo = [];

    private function stages(int $sid): array
    {
        return $this->stagesMemo[$sid] ??= app(MobizErpController::class)->group_accountStages($sid);
    }

    /** [store_account => group line label] */
    private function mapping(int $gid): array
    {
        if (!Schema::hasTable('group_account_map')) return [];
        return DB::table('group_account_map')->where('group_store_id', $gid)->get()
            ->mapWithKeys(fn ($r) => [$r->store_id . '_' . $r->account_id => $r->group_line])->all();
    }

    /** inter-company account ids per company: [store_id => [account_id => true]] */
    private function icIds(int $gid): array
    {
        $out = [];
        foreach ($this->icAccounts($gid) as $a) if ((int) $a->counterparty_store_id !== 0) $out[(int) $a->store_id][(int) $a->account_id] = true;
        return $out;
    }

    private function norm(string $s): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', html_entity_decode($s, ENT_QUOTES))));
    }

    /** customer / supplier that stands for each other company: [store_cp => row(customer_id, supplier_id)] */
    private function icParties(int $gid): Collection
    {
        if (!Schema::hasTable('ic_parties')) return collect();
        return DB::table('ic_parties')->where('group_store_id', $gid)->get()->keyBy(fn ($r) => $r->store_id . '_' . $r->counterparty_store_id);
    }

    /** taxable amount of confirmed documents (header: grand total - VAT - round off) of a company with some parties */
    private function docTaxable(string $table, string $partyCol, int $sid, array $partyIds, string $from, string $to, bool $purchase): array
    {
        if (!$partyIds || !Schema::hasTable($table) || !Schema::hasColumn($table, $partyCol)) return [];
        $round = Schema::hasColumn($table, 'round_off') ? ' - COALESCE(x.round_off, 0)' : '';
        $q = DB::table($table . ' as x')->where('x.store_id', $sid)->whereIn("x.$partyCol", $partyIds)
            ->where('x.status', $purchase ? '>=' : '=', 2)->whereBetween('x.in_date', [$from, $to . ' 23:59:59']);
        if (Schema::hasColumn($table, 'deleted_at')) $q->whereNull('x.deleted_at');
        return $q->groupBy("x.$partyCol")->selectRaw("x.$partyCol AS p, COALESCE(SUM(COALESCE(x.grand_total,0) - COALESCE(x.total_tax,0)$round),0) AS t")
            ->pluck('t', 'p')->map(fn ($v) => (float) $v)->all();
    }

    /**
     * trade between the companies in a period and the balances at its end, per ordered pair "seller_buyer":
     * ['sales' => seller's sales to the buyer (less returns), 'purch' => buyer's purchases from the seller (less returns),
     *  'recv' => receivable in the seller's books, 'pay' => payable in the buyer's books]
     */
    private function icTrade(int $gid, Collection $cos, string $from, string $to): array
    {
        $parties = $this->icParties($gid);
        $out = [];
        foreach ($cos as $a => $ca) {
            $cust = []; $supp = [];
            foreach ($cos as $b => $cb) {
                if ($a == $b) continue;
                $p = $parties[$a . '_' . $b] ?? null;
                if ($p && $p->customer_id) $cust[(int) $p->customer_id] = $b;
                if ($p && $p->supplier_id) $supp[(int) $p->supplier_id] = $b;
            }
            $ci = array_keys($cust); $si = array_keys($supp);
            $s = $this->docTaxable('goods_out', 'customer_id', $a, $ci, $from, $to, false);
            $sr = $this->docTaxable('goods_out_return', 'customer_id', $a, $ci, $from, $to, false);
            $pu = $this->docTaxable('purchase', 'supplier_id', $a, $si, $from, $to, true);
            $pr = $this->docTaxable('purchase_return', 'supplier_id', $a, $si, $from, $to, true);
            $recv = $ci ? DB::table('invoice_outstanding')->whereIn('customer_id', $ci)->where('status', 1)->whereNull('deleted_at')->where('invoice_date', '<=', $to)
                ->groupBy('customer_id')->selectRaw('customer_id p, COALESCE(SUM(amount),0) t')->pluck('t', 'p')->all() : [];
            $pay = $si ? DB::table('supplier_outstanding')->whereIn('supplier_id', $si)->where('status', 1)->whereNull('deleted_at')->where('invoice_date', '<=', $to)
                ->groupBy('supplier_id')->selectRaw('supplier_id p, COALESCE(SUM(amount),0) t')->pluck('t', 'p')->all() : [];
            foreach ($cust as $id => $b) {
                $k = $a . '_' . $b;
                $out[$k]['sales'] = ($out[$k]['sales'] ?? 0) + ($s[$id] ?? 0) - ($sr[$id] ?? 0);
                $out[$k]['recv'] = ($out[$k]['recv'] ?? 0) + (float) ($recv[$id] ?? 0);
            }
            foreach ($supp as $id => $b) {
                $k = $b . '_' . $a;   // the other company sold to this one
                $out[$k]['purch'] = ($out[$k]['purch'] ?? 0) + ($pu[$id] ?? 0) - ($pr[$id] ?? 0);
                $out[$k]['pay'] = ($out[$k]['pay'] ?? 0) - (float) ($pay[$id] ?? 0);   // supplier_outstanding: owed to the supplier is negative
            }
        }
        foreach ($out as &$x) $x += ['sales' => 0.0, 'purch' => 0.0, 'recv' => 0.0, 'pay' => 0.0];
        return $out;
    }

    private function period(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->from)->toDateString() : now()->startOfYear()->toDateString();
        $to = $request->filled('to') ? Carbon::parse($request->to)->toDateString() : now()->toDateString();
        if ($to < $from) [$from, $to] = [$to, $from];
        return [$from, $to];
    }

    /** sum of (dr - cr) per account, per company, for a date range (from = null: from the beginning) */
    private function sums(int $sid, ?string $from, string $to): array
    {
        $q = DB::table('account_transactions')->where('store_id', $sid)->whereNull('deleted_at')->where('date', '<=', $to);
        if ($from) $q->where('date', '>=', $from);
        return $q->groupBy('account_id')->selectRaw('account_id, COALESCE(SUM(COALESCE(dr,0) - COALESCE(cr,0)),0) AS b')->pluck('b', 'account_id')
            ->map(fn ($v) => (float) $v)->all();
    }

    private function view(string $name, array $data)
    {
        $g = $data['g'];
        return view('group.reports.' . $name, $data + ['dec' => $this->dec($g->id), 'unmapped' => $data['unmapped'] ?? []]);
    }

    // ------------------------------------------------------------------ P&L

    public function pl(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        [$from, $to] = $this->period($request);
        $map = $this->mapping($g->id);
        $lines = [];     // stage => [lineKey => ['label', 'v' => [sid => amount], 'accounts' => []]]
        $stageTot = [];  // stage => [sid => amount]
        $layout = null; $stages = null;
        foreach ($cos as $sid => $c) {
            $st = $this->stages($sid);
            $layout ??= $st['pl_layout']; $stages ??= $st['pl_stages'];
            foreach ($this->sums($sid, $from, $to) as $acc => $dmc) {
                $a = $st['accounts'][$acc] ?? null;
                if (!$a || $a['st'] !== 'pl' || abs($dmc) < 0.000001) continue;
                $v = $a['credit'] ? -$dmc : $dmc;
                $label = $map[$sid . '_' . $acc] ?? html_entity_decode((string) $a['name'], ENT_QUOTES);
                $k = $this->norm($label);
                $lines[$a['stage']][$k]['label'] ??= $label;
                $lines[$a['stage']][$k]['v'][$sid] = ($lines[$a['stage']][$k]['v'][$sid] ?? 0) + $v;
                $lines[$a['stage']][$k]['accounts'][] = $c->name . ': ' . $a['code'] . ' ' . $a['name'];
                $stageTot[$a['stage']][$sid] = ($stageTot[$a['stage']][$sid] ?? 0) + $v;
            }
        }
        // trade between the companies: out of revenue and, the same amount, out of cost of sales (the goods are taken as sold on)
        $icSales = array_sum(array_column($this->icTrade($g->id, $cos, $from, $to), 'sales'));
        $stageElim = [];
        if (abs($icSales) > 0.000001) {
            $lines['revenue']['__ic'] = ['label' => 'Sales between group companies', 'v' => [], 'e' => -$icSales, 'ic' => true, 'accounts' => ['sales to the customers named in Inter-company trade, less returns']];
            $lines['cost_of_sales']['__ic'] = ['label' => 'Purchases between group companies', 'v' => [], 'e' => -$icSales, 'ic' => true, 'accounts' => ['the same amount, taken out of cost of sales']];
            $stageElim = ['revenue' => -$icSales, 'cost_of_sales' => -$icSales];
        }
        $rows = [];
        foreach ((array) $layout as $item) {
            if ($item[0] === 'stage') {
                $stg = $item[1];
                $ls = $lines[$stg] ?? [];
                uasort($ls, fn ($a, $b) => abs(array_sum($b['v'])) <=> abs(array_sum($a['v'])));
                $rows[] = ['type' => 'stage', 'label' => $stages[$stg]['label'], 'v' => $stageTot[$stg] ?? [], 'e' => $stageElim[$stg] ?? 0, 'lines' => array_values($ls)];
            } else {
                [, $key, $label, $formula] = $item;
                $v = []; $e = 0.0;
                foreach ($cos as $sid => $c) {
                    $v[$sid] = 0.0;
                    foreach ($formula as $stg => $mult) $v[$sid] += $mult * ($stageTot[$stg][$sid] ?? 0);
                }
                foreach ($formula as $stg => $mult) $e += $mult * ($stageElim[$stg] ?? 0);
                $rows[] = ['type' => 'total', 'key' => $key, 'label' => $label, 'v' => $v, 'e' => $e];
            }
        }
        $hasIcParties = $this->icParties($g->id)->isNotEmpty();
        return $this->view('pl', compact('g', 'cos', 'from', 'to', 'rows', 'hasIcParties'));
    }

    // ------------------------------------------------------------------ balance sheet

    public function bs(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $to = $request->filled('date') ? Carbon::parse($request->date)->toDateString() : now()->toDateString();
        $map = $this->mapping($g->id);
        $ic = $this->icIds($g->id);
        $bsStages = null;
        $lines = []; $stageTot = []; $icNet = []; $profit = [];
        foreach ($cos as $sid => $c) {
            $st = $this->stages($sid);
            $bsStages ??= $st['bs_stages'];
            foreach ($this->sums($sid, null, $to) as $acc => $dmc) {
                if (abs($dmc) < 0.000001) continue;
                if (isset($ic[$sid][$acc])) { $icNet[$sid] = ($icNet[$sid] ?? 0) + $dmc; continue; }
                $a = $st['accounts'][$acc] ?? null;
                if (!$a) continue;
                if ($a['st'] === 'pl') { $profit[$sid] = ($profit[$sid] ?? 0) - $dmc; continue; }   // retained earnings and profit to date
                $v = $a['credit'] ? -$dmc : $dmc;
                $label = $map[$sid . '_' . $acc] ?? html_entity_decode((string) $a['name'], ENT_QUOTES);
                $k = $this->norm($label);
                $lines[$a['stage']][$k]['label'] ??= $label;
                $lines[$a['stage']][$k]['v'][$sid] = ($lines[$a['stage']][$k]['v'][$sid] ?? 0) + $v;
                $lines[$a['stage']][$k]['accounts'][] = $c->name . ': ' . $a['code'] . ' ' . $a['name'];
                $stageTot[$a['stage']][$sid] = ($stageTot[$a['stage']][$sid] ?? 0) + $v;
            }
        }
        // profit to date sits in equity; inter-company (net debit = owed to the company) in current assets, eliminated
        if ($profit) {
            $lines['equity']['__profit'] = ['label' => 'Retained earnings and profit to date', 'v' => $profit, 'accounts' => ['all income and expense accounts up to the date']];
            foreach ($profit as $sid => $v) $stageTot['equity'][$sid] = ($stageTot['equity'][$sid] ?? 0) + $v;
        }
        if ($icNet) {
            $lines['current_assets']['__ic'] = ['label' => 'Inter-company current accounts (net)', 'v' => $icNet, 'ic' => true, 'accounts' => ['fund-transfer accounts between the group\'s companies']];
            foreach ($icNet as $sid => $v) $stageTot['current_assets'][$sid] = ($stageTot['current_assets'][$sid] ?? 0) + $v;
        }
        if ($icNet) $lines['current_assets']['__ic']['e'] = -array_sum($icNet);
        // trade balances between the companies: receivables against payables; a difference between the two sides goes to equity
        $tr = $this->icTrade($g->id, $cos, $to, $to);
        $R = array_sum(array_column($tr, 'recv')); $P = array_sum(array_column($tr, 'pay'));
        if (abs($R) > 0.000001) $lines['current_assets']['__icr'] = ['label' => 'Owed by group companies (trade)', 'v' => [], 'e' => -$R, 'ic' => true, 'accounts' => ['inside the receivables above: customers named in Inter-company trade']];
        if (abs($P) > 0.000001) $lines['current_liabilities']['__icp'] = ['label' => 'Owed to group companies (trade)', 'v' => [], 'e' => -$P, 'ic' => true, 'accounts' => ['inside the payables above: suppliers named in Inter-company trade']];
        if (abs($R - $P) > 0.005) $lines['equity']['__icd'] = ['label' => 'Inter-company trade difference (to check)', 'v' => [], 'e' => $P - $R, 'ic' => true, 'accounts' => ['what one company shows as owed by the other differs from what the other shows: see Inter-company trade']];
        $sections = [];
        foreach ((array) $bsStages as $key => $def) {
            $ls = $lines[$key] ?? [];
            uasort($ls, fn ($a, $b) => abs(array_sum($b['v']) + ($b['e'] ?? 0)) <=> abs(array_sum($a['v']) + ($a['e'] ?? 0)));
            $sections[$key] = ['label' => $def['label'], 'kind' => $def['kind'], 'v' => $stageTot[$key] ?? [], 'e' => array_sum(array_map(fn ($l) => $l['e'] ?? 0, $ls)), 'lines' => array_values($ls)];
        }
        return $this->view('bs', compact('g', 'cos', 'to', 'sections'));
    }

    // ------------------------------------------------------------------ trial balance

    public function tb(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $to = $request->filled('date') ? Carbon::parse($request->date)->toDateString() : now()->toDateString();
        $map = $this->mapping($g->id);
        $ic = $this->icIds($g->id);
        $rows = []; $unclassified = [];
        foreach ($cos as $sid => $c) {
            $st = $this->stages($sid);
            foreach ($this->sums($sid, null, $to) as $acc => $dmc) {
                if (abs($dmc) < 0.000001) continue;
                $a = $st['accounts'][$acc] ?? null;
                $head = $st['heads'][$acc] ?? null;
                if (isset($ic[$sid][$acc])) { $sec = 'Inter-company (eliminated)'; $label = 'Inter-company current accounts'; $ord = 9; }
                elseif ($a) { $sec = ($a['st'] === 'pl' ? 'P&L · ' : 'Balance sheet · ') . $a['label']; $label = $map[$sid . '_' . $acc] ?? html_entity_decode((string) $a['name'], ENT_QUOTES); $ord = $a['st'] === 'bs' ? 1 : 2; }
                else { $sec = 'Not classified'; $label = $head ? html_entity_decode((string) $head['name'], ENT_QUOTES) : 'Account #' . $acc; $ord = 8; }
                $k = $ord . '|' . $sec . '|' . $this->norm($label);
                $rows[$k]['sec'] = $sec; $rows[$k]['ord'] = $ord; $rows[$k]['label'] ??= $label; $rows[$k]['ic'] = $ord === 9;
                $rows[$k]['v'][$sid] = ($rows[$k]['v'][$sid] ?? 0) + $dmc;
            }
        }
        ksort($rows);
        return $this->view('tb', ['g' => $g, 'cos' => $cos, 'to' => $to, 'rows' => array_values($rows)]);
    }

    // ------------------------------------------------------------------ cash flow

    public function cf(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        [$from, $to] = $this->period($request);
        $map = $this->mapping($g->id);
        $ic = $this->icIds($g->id);
        $mz = app(MobizErpController::class);
        $sec = ['Operating' => [], 'Investing' => [], 'Financing' => [], 'Inter-company funding' => [], 'No journal group' => []];
        $open = []; $close = []; $problems = [];
        foreach ($cos as $sid => $c) {
            try { $r = $mz->group_cashFlow($sid, $from, $to); }
            catch (\Throwable $e) { Log::error('Group cash flow failed', ['store' => $sid, 'error' => $e->getMessage()]); $r = ['error' => $e->getMessage()]; }
            if ($r['error']) { $problems[] = $c->name . ': ' . $r['error']; continue; }
            $open[$sid] = $r['opening']; $close[$sid] = $r['closing'];
            foreach ($r['sections'] as $s => $x) {
                foreach ($x['rows'] as $row) {
                    $isIc = isset($ic[$sid][(int) $row['id']]);
                    $s2 = $isIc ? 'Inter-company funding' : $s;
                    $label = $isIc ? 'Funds from / to other group companies' : ($map[$sid . '_' . $row['id']] ?? $row['name']);
                    $k = $this->norm($label);
                    $sec[$s2][$k]['label'] ??= $label;
                    foreach (['in', 'out'] as $d) $sec[$s2][$k][$d][$sid] = ($sec[$s2][$k][$d][$sid] ?? 0) + (float) $row[$d];
                }
            }
            if (abs($r['unallocated']) > 0.000001) {
                $sec['No journal group']['x']['label'] = 'Cash entries without a journal group';
                $sec['No journal group']['x']['in'][$sid] = max($r['unallocated'], 0);
                $sec['No journal group']['x']['out'][$sid] = min($r['unallocated'], 0);
            }
        }
        foreach ($sec as $s => &$ls) uasort($ls, fn ($a, $b) => abs(array_sum($b['in'] ?? []) + array_sum($b['out'] ?? [])) <=> abs(array_sum($a['in'] ?? []) + array_sum($a['out'] ?? [])));
        unset($ls);
        return $this->view('cf', compact('g', 'cos', 'from', 'to', 'sec', 'open', 'close', 'problems'));
    }

    // ------------------------------------------------------------------ fund flow

    public function ff(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        [$from, $to] = $this->period($request);
        $ids = $cos->keys()->all();
        // fund position: every bank at the start, its movement, at the end
        $q = DB::table('bank_master')->whereIn('store_id', $ids);
        if (Schema::hasColumn('bank_master', 'deleted_at')) $q->whereNull('deleted_at');
        $banks = $q->orderBy('store_id')->orderBy('bank_name')->get(['id', 'store_id', 'bank_name', 'account_no', 'currency', 'gl']);
        $gls = $banks->pluck('gl')->filter()->unique()->all() ?: [0];
        $agg = fn ($op, $day) => DB::table('account_transactions')->whereIn('store_id', $ids)->whereIn('account_id', $gls)->whereNull('deleted_at')->where('date', $op, $day)
            ->groupBy('store_id', 'account_id')->selectRaw('store_id, account_id, COALESCE(SUM(COALESCE(dr,0) - COALESCE(cr,0)),0) b')->get()
            ->mapWithKeys(fn ($r) => [$r->store_id . '_' . $r->account_id => (float) $r->b]);
        $o = $agg('<', $from); $c = $agg('<=', $to);
        foreach ($banks as $b) { $b->open = (float) ($o[$b->store_id . '_' . $b->gl] ?? 0); $b->close = (float) ($c[$b->store_id . '_' . $b->gl] ?? 0); }

        // allocation matrix from the posted transfers
        $tr = DB::table('ic_transfers')->where('group_store_id', $g->id)->where('status', 'posted')->where('transfer_date', '<=', $to)->get();
        $alloc = [];
        foreach ($cos as $sid => $co) {
            if ($sid == $g->id) continue;
            $in = fn ($t) => $t->transfer_date >= $from;
            $alloc[$sid] = [
                'allocated' => $tr->where('transfer_type', 'allocation')->where('to_store_id', $sid)->filter($in)->sum('base_amount'),
                'returned' => $tr->where('transfer_type', 'return')->where('from_store_id', $sid)->filter($in)->sum('base_amount'),
                'realloc_in' => $tr->where('transfer_type', 'reallocation')->where('to_store_id', $sid)->filter($in)->sum('base_amount'),
                'realloc_out' => $tr->where('transfer_type', 'reallocation')->where('from_store_id', $sid)->filter($in)->sum('base_amount'),
            ];
            $alloc[$sid]['net_period'] = $alloc[$sid]['allocated'] - $alloc[$sid]['returned'] + $alloc[$sid]['realloc_in'] - $alloc[$sid]['realloc_out'];
        }
        $icBal = $this->icBalances($g->id, $to);

        // sources and uses of funds by company, from the cash flow
        $mz = app(MobizErpController::class);
        $ic = $this->icIds($g->id);
        $su = []; $problems = [];
        foreach ($cos as $sid => $co) {
            try { $r = $mz->group_cashFlow($sid, $from, $to); } catch (\Throwable $e) { $r = ['error' => $e->getMessage()]; }
            if ($r['error']) { $problems[] = $co->name . ': ' . $r['error']; continue; }
            $x = ['Operating' => 0.0, 'Investing' => 0.0, 'Financing' => 0.0, 'Inter-company' => 0.0, 'Other' => (float) $r['unallocated']];
            foreach ($r['sections'] as $s => $sx) foreach ($sx['rows'] as $row) {
                $k = isset($ic[$sid][(int) $row['id']]) ? 'Inter-company' : $s;
                $x[$k] += (float) $row['net'];
            }
            $x['open'] = $r['opening']; $x['close'] = $r['closing'];
            $su[$sid] = $x;
        }
        return $this->view('ff', compact('g', 'cos', 'from', 'to', 'banks', 'alloc', 'icBal', 'su', 'problems'));
    }

    // ------------------------------------------------------------------ chart mapping

    public function mappingPage(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $map = $this->mapping($g->id);
        $used = [];
        foreach ($cos as $sid => $c) {
            $used[$sid] = DB::table('account_transactions')->where('store_id', $sid)->whereNull('deleted_at')->distinct()->pluck('account_id')->flip()->all();
        }
        $rows = [];
        $ic = $this->icIds($g->id);
        foreach ($cos as $sid => $c) {
            foreach ($this->stages($sid)['accounts'] as $acc => $a) {
                if (isset($ic[$sid][$acc])) continue;
                $rows[] = ['sid' => $sid, 'company' => $c->name, 'id' => $acc, 'code' => $a['code'], 'name' => html_entity_decode((string) $a['name'], ENT_QUOTES),
                    'st' => $a['st'], 'section' => $a['label'], 'line' => $map[$sid . '_' . $acc] ?? '', 'used' => isset($used[$sid][$acc])];
            }
        }
        usort($rows, fn ($x, $y) => [$x['st'] === 'bs' ? 0 : 1, $x['section'], $x['name'], $x['company']] <=> [$y['st'] === 'bs' ? 0 : 1, $y['section'], $y['name'], $y['company']]);
        $lines = collect($rows)->map(fn ($r) => $r['line'] ?: $r['name'])->unique()->sort()->values();
        return view('group.reports.mapping', ['g' => $g, 'cos' => $cos, 'rows' => $rows, 'lines' => $lines, 'ready' => Schema::hasTable('group_account_map')]);
    }

    public function mappingSave(Request $request)
    {
        $g = $this->group();
        if (!Schema::hasTable('group_account_map')) return back()->with('error', 'Run group_company_v4.sql first.');
        $cos = $this->companies($g);
        $n = 0;
        DB::transaction(function () use ($request, $g, $cos, &$n) {
            foreach ((array) $request->input('line', []) as $key => $label) {
                [$sid, $acc] = array_map('intval', explode('_', (string) $key) + [0, 0]);
                if (!$cos->has($sid) || $acc <= 0) continue;
                $label = trim((string) $label);
                $name = DB::table('account_heads')->where('id', $acc)->where('store_id', $sid)->value('name');
                if ($name === null) continue;
                if ($label === '' || mb_strtolower($label) === mb_strtolower(html_entity_decode($name, ENT_QUOTES))) {
                    $n += DB::table('group_account_map')->where(['group_store_id' => $g->id, 'store_id' => $sid, 'account_id' => $acc])->delete();
                    continue;
                }
                DB::table('group_account_map')->updateOrInsert(['group_store_id' => $g->id, 'store_id' => $sid, 'account_id' => $acc],
                    ['group_line' => mb_substr($label, 0, 150), 'updated_by' => Auth::id(), 'updated_at' => now(), 'created_at' => now()]);
                $n++;
            }
        });
        return back()->with('success', "Chart mapping saved ($n change" . ($n === 1 ? '' : 's') . ').');
    }

    // ------------------------------------------------------------------ inter-company trade

    /** a party that looks like the other company (name), for a first suggestion */
    private function guessParty(Collection $list, string $name): ?int
    {
        $n = $this->norm(preg_replace('/\b(llc|l\.l\.c|fze|fzco|fzc|est|trading|co|company|ltd|limited|group)\b\.?/i', '', $name));
        if ($n === '') return null;
        $best = null; $score = 0;
        foreach ($list as $p) {
            $pn = $this->norm(preg_replace('/\b(llc|l\.l\.c|fze|fzco|fzc|est|trading|co|company|ltd|limited|group)\b\.?/i', '', (string) $p->name));
            if ($pn === '') continue;
            similar_text($n, $pn, $pct);
            if (str_contains($pn, $n) || str_contains($n, $pn)) $pct = max($pct, 90);
            if ($pct > $score) { $score = $pct; $best = (int) $p->id; }
        }
        return $score >= 75 ? $best : null;
    }

    public function icTradePage(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        [$from, $to] = $this->period($request);
        $ready = Schema::hasTable('ic_parties');
        $parties = $this->icParties($g->id);
        $list = [];
        foreach ($cos as $sid => $c) {
            foreach (['customers' => 'cust', 'suppliers' => 'supp'] as $t => $k) {
                $q = DB::table($t)->where('store_id', $sid);
                if (Schema::hasColumn($t, 'deleted_at')) $q->whereNull('deleted_at');
                $list[$sid][$k] = $q->orderBy('name')->get(['id', 'name']);
            }
        }
        $pairs = [];
        foreach ($cos as $a => $ca) foreach ($cos as $b => $cb) {
            if ($a == $b) continue;
            $p = $parties[$a . '_' . $b] ?? null;
            $pairs[] = ['a' => $a, 'b' => $b,
                'cust' => $p->customer_id ?? null, 'supp' => $p->supplier_id ?? null, 'from' => $p->invoices_from ?? null,
                'custGuess' => $p ? null : $this->guessParty($list[$a]['cust'], $cb->name),
                'suppGuess' => $p ? null : $this->guessParty($list[$a]['supp'], $cb->name)];
        }
        $trade = $ready ? $this->icTrade($g->id, $cos, $from, $to) : [];
        return view('group.reports.ic-trade', ['g' => $g, 'cos' => $cos, 'from' => $from, 'to' => $to, 'ready' => $ready, 'list' => $list,
            'hasFrom' => $ready && Schema::hasColumn('ic_parties', 'invoices_from'),
            'pairs' => $pairs, 'trade' => $trade, 'dec' => $this->dec($g->id)]);
    }

    public function icTradeSave(Request $request)
    {
        $g = $this->group();
        if (!Schema::hasTable('ic_parties')) return back()->with('error', 'Run group_company_v5.sql first.');
        $cos = $this->companies($g);
        $errors = []; $n = 0;
        try {
            DB::transaction(function () use ($request, $g, $cos, &$errors, &$n) {
                foreach ((array) $request->input('party', []) as $a => $byB) {
                    $a = (int) $a;
                    if (!$cos->has($a)) continue;
                    foreach ((array) $byB as $b => $v) {
                        $b = (int) $b;
                        if ($a === $b || !$cos->has($b)) continue;
                        $cust = (int) ($v['customer_id'] ?? 0) ?: null;
                        $supp = (int) ($v['supplier_id'] ?? 0) ?: null;
                        if ($cust && !DB::table('customers')->where('id', $cust)->where('store_id', $a)->exists()) { $errors[] = $cos[$a]->name . ': that customer is not in this company.'; continue; }
                        if ($supp && !DB::table('suppliers')->where('id', $supp)->where('store_id', $a)->exists()) { $errors[] = $cos[$a]->name . ': that supplier is not in this company.'; continue; }
                        $key = ['group_store_id' => $g->id, 'store_id' => $a, 'counterparty_store_id' => $b];
                        if (!$cust && !$supp) { DB::table('ic_parties')->where($key)->delete(); continue; }
                        $vals = ['customer_id' => $cust, 'supplier_id' => $supp, 'updated_by' => Auth::id(), 'updated_at' => now(), 'created_at' => now()];
                        // (2026-11-26) from this date the seller's invoices to that customer go to the other company as purchases to approve
                        if (Schema::hasColumn('ic_parties', 'invoices_from')) {
                            $f = trim((string) ($v['invoices_from'] ?? ''));
                            if ($f !== '' && !$cust) { $errors[] = $cos[$a]->name . ': choose the customer before the date invoices go across.'; continue; }
                            $vals['invoices_from'] = $f !== '' ? \Carbon\Carbon::parse($f)->toDateString() : null;
                        }
                        DB::table('ic_parties')->updateOrInsert($key, $vals);
                        $n++;
                    }
                }
                if ($errors) throw new \RuntimeException(implode(' ', $errors));
            });
        } catch (\Throwable $e) {
            Log::error('Inter-company trade setup not saved', ['group' => $g->id, 'error' => $e->getMessage()]);
            return back()->withInput()->with('error', 'Not saved: ' . $e->getMessage());
        }
        return back()->with('success', "Saved ($n pair" . ($n === 1 ? '' : 's') . ').');
    }
}
