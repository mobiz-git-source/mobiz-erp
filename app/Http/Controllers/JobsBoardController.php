<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-05) Jobs board: every open job as a card in a column.
 *  - by status (default): To start · In progress · Ready to invoice · Done (last 60 days)
 *  - by stage (one job type chosen): a column for each of its activities, in their order, then Done.
 * Read-only: the work itself is done on the job. Progress comes from the tasks (Completed / all).
 */
class JobsBoardController extends Controller
{
    public function index(Request $request)
    {
        $sid = (int) Auth::user()->store_id;
        $today = now()->toDateString();
        $typeId = (int) $request->query('type', 0);

        $jobs = DB::table('jobs as j')
            ->leftJoin('job_activities as a', fn ($x) => $x->on('a.job_id', '=', 'j.id')->whereNull('a.deleted_at'))
            ->leftJoin('job_activity_tasks as t', fn ($x) => $x->on('t.job_activity_id', '=', 'a.id')->whereNull('t.deleted_at'))
            ->leftJoin('customers as c', 'c.id', '=', 'j.customer_id')
            ->leftJoin('job_details as jd0', fn ($x) => $x->on('jd0.job_id', '=', 'j.id')->whereRaw('jd0.id = (SELECT MIN(x0.id) FROM job_details x0 WHERE x0.job_id = j.id)'))->leftJoin('quotation_details as qd0', 'qd0.id', '=', 'j.quotation_detail_id')->leftJoin('job_master as jm', 'jm.id', '=', DB::raw('COALESCE(j.job_master_id, jd0.job_master_id, qd0.job_id)'))
            ->leftJoin('trademarks as tm', 'tm.id', '=', 'j.trademark_id')
            ->leftJoin('country as co', 'co.id', '=', DB::raw('COALESCE(j.country_id, jd0.country_id, qd0.country_id, tm.country_id)'))
            ->where('j.store_id', $sid)->whereNull('j.deleted_at')
            ->when($typeId, fn ($q) => $q->whereRaw('COALESCE(j.job_master_id, jd0.job_master_id, qd0.job_id) = ?', [$typeId]))
            ->groupBy('j.id', 'j.job_number', 'j.created_at', 'jm.id', 'j.trademark_id', 'c.name', 'jm.name', 'tm.trademark', 'tm.logo', 'co.name')
            ->select('j.id', 'j.job_number', 'j.created_at', 'jm.id as job_master_id', 'j.trademark_id', 'c.name as customer', 'jm.name as job_type',
                     'tm.trademark', 'tm.logo', 'co.name as country')
            ->selectRaw("COUNT(t.id) tasks, SUM(t.status = 'Completed') done, SUM(t.status <> 'Completed' AND t.expected_end_date < ?) overdue,
                         MAX(CASE WHEN t.status = 'Completed' THEN COALESCE(t.end_date, t.updated_at) END) last_done", [$today])
            ->orderByDesc('j.id')->get();
        $ids = $jobs->pluck('id')->all() ?: [0];

        $money = DB::table('job_activities')->where('store_id', $sid)->whereNull('deleted_at')->whereIn('job_id', $ids)
            ->groupBy('job_id')->selectRaw('job_id, COALESCE(SUM(total_amount),0) v, COALESCE(SUM(invoice_amount),0) inv')->get()->keyBy('job_id');

        // activities of each job in order, with their task counts: the current stage is the first one not finished
        $acts = DB::table('job_activities as a')
            ->leftJoin('job_activity_master as am', 'am.id', '=', 'a.activity_id')
            ->leftJoin('products as p', 'p.id', '=', 'a.name')   // "name" holds the service product's id
            ->leftJoin('job_activity_tasks as t', fn ($x) => $x->on('t.job_activity_id', '=', 'a.id')->whereNull('t.deleted_at'))
            ->whereIn('a.job_id', $ids)->whereNull('a.deleted_at')
            ->groupBy('a.job_id', 'a.id', 'a.name', 'p.name', 'a.activity_id', 'am.sequence')
            ->select('a.job_id', 'a.id', DB::raw('COALESCE(p.name, a.name) AS name'), 'a.activity_id', 'am.sequence')
            ->selectRaw("COUNT(t.id) n, SUM(t.status = 'Completed') d")
            ->orderBy('a.job_id')->orderByRaw('COALESCE(am.sequence, 9999)')->orderBy('a.id')->get()->groupBy('job_id');

        $next = DB::table('job_activity_tasks as t')->join('job_activities as a', 'a.id', '=', 't.job_activity_id')
            ->leftJoin('users as u', 'u.id', '=', 't.assigned_to')
            ->whereIn('a.job_id', $ids)->whereNull('t.deleted_at')->whereNull('a.deleted_at')->where('t.status', '<>', 'Completed')
            ->orderBy('a.job_id')->orderBy('t.sequence')->orderBy('t.id')
            ->get(['a.job_id', 't.task_name', 't.expected_end_date', 't.assigned_to', 'u.name as assignee'])->groupBy('job_id')->map->first();

        $cut = now()->subDays(60);
        $cards = collect();
        foreach ($jobs as $j) {
            $n = (int) $j->tasks; $d = (int) $j->done;
            $cur = optional(($acts[$j->id] ?? collect())->first(fn ($a) => (int) $a->n > 0 && (int) $a->d < (int) $a->n));
            $mo = $money[$j->id] ?? null;
            $v = (float) ($mo->v ?? 0); $inv = (float) ($mo->inv ?? 0);
            $finished = $n > 0 && $d >= $n;
            $toBill = $finished && $v > 0 && $inv + 0.005 < $v;
            if ($finished && !$toBill && $j->last_done && \Carbon\Carbon::parse($j->last_done)->lt($cut)) continue;   // old finished jobs drop off
            $col = $finished ? ($toBill ? 'bill' : 'done') : ($d === 0 ? 'start' : 'run');
            $nt = $next[$j->id] ?? null;
            $cards->push((object) [
                'id' => $j->id, 'no' => $j->job_number ?: 'Job #' . $j->id, 'customer' => $j->customer, 'type' => $j->job_type, 'type_id' => (int) $j->job_master_id,
                'trademark' => $j->trademark, 'trademark_id' => $j->trademark_id, 'logo' => $j->logo, 'country' => $j->country,
                'tasks' => $n, 'done' => $d, 'pct' => $n ? (int) round($d / $n * 100) : 0, 'overdue' => (int) $j->overdue,
                'value' => $v, 'invoiced' => $inv, 'col' => $col,
                'stage' => $cur->name, 'stage_act' => $cur->activity_id ? (int) $cur->activity_id : null, 'stage_key' => $cur->name ? mb_strtolower(trim($cur->name)) : null,
                'next' => $nt->task_name ?? null, 'who' => $nt->assignee ?? null, 'who_id' => $nt->assigned_to ?? null, 'due' => $nt->expected_end_date ?? null,
                'age' => (int) \Carbon\Carbon::parse($j->created_at)->diffInDays(now()),
            ]);
        }

        // columns
        if ($typeId) {
            $stages = DB::table('job_activity_master as am')->leftJoin('products as p', 'p.id', '=', 'am.name')
                ->where('am.job_id', $typeId)->whereNull('am.deleted_at')
                ->orderByRaw('COALESCE(am.sequence, 9999)')->orderBy('am.id')->get(['am.id', 'p.name as pname', 'am.name']);
            $cols = collect();
            foreach ($stages as $s) $cols->push(['key' => 'a' . $s->id, 'title' => $s->pname ?: $s->name, 'tone' => 'run']);
            // stages that jobs are in but the job type no longer lists
            foreach ($cards->whereIn('col', ['start', 'run']) as $c) {
                $key = $c->stage_act && $stages->contains('id', $c->stage_act) ? 'a' . $c->stage_act : ($c->stage_key ? 'n' . md5($c->stage_key) : 'none');
                $c->col = $key;
                if (!$cols->contains('key', $key)) $cols->push(['key' => $key, 'title' => $key === 'none' ? 'Not planned' : $c->stage, 'tone' => $key === 'none' ? 'plan' : 'run']);
            }
            $cols->push(['key' => 'bill', 'title' => 'Ready to invoice', 'tone' => 'bill']);
            $cols->push(['key' => 'done', 'title' => 'Done', 'tone' => 'done']);
        } else {
            $cols = collect([
                ['key' => 'start', 'title' => 'To start', 'tone' => 'plan'],
                ['key' => 'run', 'title' => 'In progress', 'tone' => 'run'],
                ['key' => 'bill', 'title' => 'Ready to invoice', 'tone' => 'bill'],
                ['key' => 'done', 'title' => 'Done · last 60 days', 'tone' => 'done'],
            ]);
        }

        $types = DB::table('job_master')->where('store_id', $sid)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);
        $dec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
        $isAccounts = (bool) (Auth::user()->role->is_accounts ?? false);
        $me = (int) Auth::id();
        return view('jobs.board', compact('cards', 'cols', 'types', 'typeId', 'dec', 'isAccounts', 'me'));
    }
}
