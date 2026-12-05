<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-05) Jobs profit and turnaround report.
 *  Money (for the period): revenue = approved job invoices (goods_out with is_job_invoice, taxable amount per line,
 *  linked to the job's stage); cost = purchases linked to the job's stages (taxable). By job type, client, month and job.
 *  Time: for stages whose tasks are all completed, days from the first task started to the last one done, per stage
 *  name; open stages with how long they have been open (where jobs get stuck).
 */
class JobsReportController extends Controller
{
    public function index(Request $request)
    {
        $sid = (int) Auth::user()->store_id;
        $from = $request->date('from') ?: now()->startOfYear();
        $to = $request->date('to') ?: now();
        $typeId = (int) $request->query('type', 0);
        $custId = (int) $request->query('customer', 0);
        $f = $from->toDateString(); $t = $to->toDateString();

        // the job, its type and client for every stage (job type from the job, else its first job detail)
        $jobBase = DB::table('jobs as j')
            ->leftJoin('job_details as jd0', fn ($x) => $x->on('jd0.job_id', '=', 'j.id')->whereRaw('jd0.id = (SELECT MIN(x0.id) FROM job_details x0 WHERE x0.job_id = j.id)'))
            ->leftJoin('job_master as jm', 'jm.id', '=', DB::raw('COALESCE(j.job_master_id, jd0.job_master_id)'))
            ->leftJoin('customers as c', 'c.id', '=', 'j.customer_id')
            ->where('j.store_id', $sid)->whereNull('j.deleted_at')
            ->when($typeId, fn ($q) => $q->where('jm.id', $typeId))->when($custId, fn ($q) => $q->where('j.customer_id', $custId))
            ->select('j.id', 'j.job_number', 'j.created_at', 'j.customer_id', 'c.name as customer', 'jm.id as type_id', 'jm.name as type');
        $jobs = $jobBase->get()->keyBy('id');
        $ids = $jobs->keys()->all() ?: [0];

        $rev = DB::table('goods_out_detail as d')->join('goods_out as g', 'g.id', '=', 'd.goods_out_id')->join('job_activities as a', 'a.id', '=', 'd.job_activity_id')
            ->where('g.store_id', $sid)->where('g.is_job_invoice', 1)->where('g.approval_status', 'approved')->whereNull('g.deleted_at')->whereNull('d.deleted_at')
            ->whereBetween('g.in_date', [$f, $t])->whereIn('a.job_id', $ids)
            ->groupBy('a.job_id', DB::raw("DATE_FORMAT(g.in_date, '%Y-%m')"))
            ->selectRaw("a.job_id, DATE_FORMAT(g.in_date, '%Y-%m') ym, SUM(d.taxable * COALESCE(NULLIF(g.exchange_rate, 0), 1)) v")->get();
        $cost = DB::table('purchase_detail as d')->join('purchase as p', 'p.id', '=', 'd.purchase_id')->join('job_activities as a', 'a.id', '=', 'd.job_activity_id')
            ->where('p.store_id', $sid)->whereNull('p.deleted_at')->whereNull('d.deleted_at')
            ->whereBetween('p.in_date', [$f, $t])->whereIn('a.job_id', $ids)
            ->groupBy('a.job_id', DB::raw("DATE_FORMAT(p.in_date, '%Y-%m')"))
            ->selectRaw("a.job_id, DATE_FORMAT(p.in_date, '%Y-%m') ym, SUM(d.taxable * COALESCE(NULLIF(d.exchange_rate, 0), 1)) v")->get();

        $perJob = [];
        foreach ($rev as $r) { $perJob[$r->job_id]['rev'] = ($perJob[$r->job_id]['rev'] ?? 0) + (float) $r->v; }
        foreach ($cost as $r) { $perJob[$r->job_id]['cost'] = ($perJob[$r->job_id]['cost'] ?? 0) + (float) $r->v; }
        $months = [];
        for ($m = $from->copy()->startOfMonth(); $m->lte($to); $m->addMonth()) $months[$m->format('Y-m')] = ['rev' => 0, 'cost' => 0];
        foreach ($rev as $r) if (isset($months[$r->ym])) $months[$r->ym]['rev'] += (float) $r->v;
        foreach ($cost as $r) if (isset($months[$r->ym])) $months[$r->ym]['cost'] += (float) $r->v;

        $rows = collect($perJob)->map(function ($v, $jid) use ($jobs) {
            $j = $jobs[$jid] ?? null; $rv = $v['rev'] ?? 0; $c = $v['cost'] ?? 0;
            return (object) ['id' => $jid, 'no' => $j->job_number ?? ('#' . $jid), 'customer' => $j->customer ?? '–', 'customer_id' => $j->customer_id ?? null, 'type' => $j->type ?? 'Other',
                'type_id' => $j->type_id ?? null, 'rev' => $rv, 'cost' => $c, 'profit' => $rv - $c, 'margin' => $rv > 0 ? ($rv - $c) / $rv * 100 : null];
        })->values();
        $group = fn ($key, $label) => $rows->groupBy($key)->map(function ($g) use ($label) {
            $rv = $g->sum('rev'); $c = $g->sum('cost');
            return (object) ['name' => $g->first()->{$label}, 'jobs' => $g->count(), 'rev' => $rv, 'cost' => $c, 'profit' => $rv - $c, 'margin' => $rv > 0 ? ($rv - $c) / $rv * 100 : null];
        })->sortByDesc('rev')->values();
        $byType = $group('type_id', 'type');
        $byClient = $group('customer_id', 'customer')->take(10);
        $tot = (object) ['rev' => $rows->sum('rev'), 'cost' => $rows->sum('cost')];
        $tot->profit = $tot->rev - $tot->cost; $tot->margin = $tot->rev > 0 ? $tot->profit / $tot->rev * 100 : null;

        // turnaround per stage (jobs created in the last 24 months, or the period if longer)
        $since = $from->copy()->min(now()->subMonths(24))->toDateString();
        $tasks = DB::table('job_activity_tasks as t')->join('job_activities as a', 'a.id', '=', 't.job_activity_id')->join('jobs as j', 'j.id', '=', 'a.job_id')
            ->leftJoin('products as p', 'p.id', '=', 'a.name')
            ->where('j.store_id', $sid)->whereNull('t.deleted_at')->whereNull('a.deleted_at')->whereNull('j.deleted_at')->where('j.created_at', '>=', $since)
            ->whereIn('j.id', $ids)
            ->get(['a.id as act', 'a.job_id', DB::raw('COALESCE(p.name, a.name) AS stage'), 't.status', 't.start_date', 't.end_date', 't.created_at']);
        $stages = [];
        foreach ($tasks->groupBy('act') as $list) {
            $name = (string) $list->first()->stage;
            $allDone = $list->every(fn ($x) => $x->status === 'Completed');
            $start = $list->pluck('start_date')->filter()->min() ?: $list->pluck('created_at')->filter()->min();
            if (!$start) continue;
            $s = &$stages[$name];
            $s = $s ?? ['done' => 0, 'days' => 0.0, 'open' => 0, 'age' => 0.0, 'max' => 0.0];
            if ($allDone) {
                $end = $list->pluck('end_date')->filter()->max();
                if ($end) { $s['done']++; $s['days'] += max(0, \Carbon\Carbon::parse($start)->diffInHours(\Carbon\Carbon::parse($end)) / 24); }
            } elseif ($list->contains(fn ($x) => $x->status === 'Completed' || $x->status === 'In Progress' || $x->start_date)) {
                $age = \Carbon\Carbon::parse($start)->diffInHours(now()) / 24;
                $s['open']++; $s['age'] += $age; $s['max'] = max($s['max'], $age);
            }
            unset($s);
        }
        $turn = collect($stages)->map(fn ($s, $n) => (object) ['name' => $n, 'done' => $s['done'], 'avg' => $s['done'] ? $s['days'] / $s['done'] : null,
            'open' => $s['open'], 'age' => $s['open'] ? $s['age'] / $s['open'] : null, 'max' => $s['max']])
            ->filter(fn ($x) => $x->done || $x->open)->sortByDesc(fn ($x) => $x->open * 1000 + ($x->age ?? 0))->values();

        $types = DB::table('job_master')->where('store_id', $sid)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);
        $customers = DB::table('customers')->where('store_id', $sid)->whereIn('id', DB::table('jobs')->where('store_id', $sid)->whereNull('deleted_at')->select('customer_id'))->orderBy('name')->get(['id', 'name']);
        $dec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
        $top = $rows->sortByDesc('rev')->take(25)->values();
        return view('jobs.report', compact('from', 'to', 'typeId', 'custId', 'byType', 'byClient', 'months', 'tot', 'turn', 'types', 'customers', 'dec', 'top', 'rows'));
    }
}
