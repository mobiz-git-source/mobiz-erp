<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\JobActivity;
use App\Models\JobActivityDocument;
use App\Models\JobActivityLog;
use App\Models\JobActivityMaster;
use App\Models\JobActivityTask;
use App\Models\JobChecklist;
use App\Models\JobMasterActivityTask;
use App\Models\JobMasterTaskForm;
use App\Models\JobSubTask;
use App\Models\JobTaskFormResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-05) Job workspace, rebuilt: the stages of a job with their tasks, worked one action at a time
 * (assign, start, complete and hand over, skip ahead, checklist, form, sub-tasks, notes, documents, reports, add a stage
 * or a task). It replaces the classic workspace (job_view / job_update, one big form; jobs.edit-details now redirects here). Rules:
 *  - a stage opens when the stage before it is complete (all its tasks Completed);
 *  - inside a stage a task can be assigned once the task before it is Completed or Skipped;
 *  - only the person a task is assigned to starts and completes it;
 *  - completing hands over to the next task (the next one, or a skippable one before it) with a person and a due
 *    date, unless the next task already has someone;
 *  - a task that allows it ("allow without complete") can be skipped ahead: it stays In Progress (skip_used) and the
 *    next task is assigned; it is completed later;
 *  - required form fields must be filled before completing (unless the task allows completing without);
 *  - admins, operations, marketing managers and accounts see every task, others only the tasks they have.
 * Notifications: the same as the classic workspace (task assigned / status changed).
 */
class JobWorkController extends Controller
{
    private function sid(): int { return (int) Auth::user()->store_id; }

    private function canViewAll(): bool
    {
        $r = Auth::user()->role;
        return (bool) ($r && ($r->is_admin == 1 || $r->is_operations_manager == 1 || $r->is_operations_executive == 1 || $r->is_marketing_manager == 1 || $r->is_accounts == 1));
    }

    private function isAdmin(): bool { return (bool) (Auth::user()->role->is_admin ?? false); }

    private function job($id): Job
    {
        return Job::where('store_id', $this->sid())->findOrFail($id);
    }

    /** the stages of a job in order, each with its master tasks matched to the job's task rows, and the locks */
    private function plan(Job $job): array
    {
        $acts = JobActivity::with(['product:id,name', 'jobDetail.jobMaster', 'tasks' => fn ($q) => $q->orderBy('id'),
                'tasks.assignedUser:id,name', 'tasks.subTasks', 'tasks.checklists', 'logs' => fn ($q) => $q->orderByDesc('id'), 'logs.user:id,name',
                'documents' => fn ($q) => $q->orderByDesc('id'), 'documents.user:id,name'])
            ->where('job_id', $job->id)->orderBy('id')->get();
        $masterIds = $acts->pluck('activity_id')->filter()->unique()->all();
        $masters = JobActivityMaster::whereIn('id', $masterIds ?: [0])->get()->keyBy('id');
        $mTasks = JobMasterActivityTask::with(['subtasks' => fn ($q) => $q->orderBy('sequence'), 'checklists' => fn ($q) => $q->orderBy('sequence'), 'department:id,name'])
            ->whereIn('activity_id', $masterIds ?: [0])->orderBy('sequence')->orderBy('id')->get()->groupBy('activity_id');
        $forms = JobMasterTaskForm::whereIn('task_id', $mTasks->flatten()->pluck('id')->all() ?: [0])->where('active', 1)->orderBy('sequence')->get()->groupBy('task_id');
        $reports = \App\Models\JobTaskReport::with('report')->whereIn('task_id', $mTasks->flatten()->pluck('id')->all() ?: [0])->orderBy('sequence')->get()->groupBy('task_id');
        $taskIds = $acts->flatMap->tasks->pluck('id')->all();
        $answers = JobTaskFormResponse::whereIn('job_task_id', $taskIds ?: [0])->get()->groupBy('job_task_id');

        $stages = []; $prevDone = true; $me = (int) Auth::id(); $all = $this->canViewAll();
        foreach ($acts as $i => $a) {
            // stages added on the job store the product id in activity_id too, so a master activity counts only when it is
            // the same service (its "name" holds the product id, like the stage's)
            $ma = $masters[$a->activity_id] ?? null;
            $list = ($ma && (string) $ma->name === (string) $a->name) ? ($mTasks[$a->activity_id] ?? collect()) : collect();
            $rows = [];
            if ($list->count()) {
                foreach ($list as $k => $mt) {
                    $row = $a->tasks->where('job_master_activity_task_id', $mt->id)->sortByDesc('id')->first();
                    $rows[] = ['m' => $mt, 't' => $row, 'k' => $k];
                }
            }
            // tasks added on the job (no task of the job type behind them) come after
            $known = $list->pluck('id')->all();
            foreach ($a->tasks->filter(fn ($row) => !in_array($row->job_master_activity_task_id, $known))->sortBy(fn ($row) => [$row->sequence ?? 9999, $row->id])->values() as $row) {
                $rows[] = ['m' => null, 't' => $row, 'k' => count($rows)];
            }
            $done = collect($rows)->every(fn ($r) => $r['t'] && $r['t']->status === 'Completed');
            $open = $prevDone;
            foreach ($rows as $k => &$r) {
                $t = $r['t']; $mt = $r['m'];
                $prev = $k ? $rows[$k - 1]['t'] : null;
                $r['status'] = $t ? ($t->skip_used && $t->status !== 'Completed' ? 'Skipped' : ($t->status ?: 'Pending')) : 'Not assigned';
                $r['unlocked'] = $open && ($k === 0 || ($prev && in_array($prev->status, ['Completed', 'Skipped'], true)) || ($prev && $prev->skip_used));
                $r['mine'] = $t && (int) $t->assigned_to === $me;
                $r['visible'] = $all || $r['mine'];
                $r['can_assign'] = $r['unlocked'] && $all && (!$t || !$t->assigned_to || $t->status === 'Pending') && (!$t || $t->status !== 'Completed');
                $r['can_start'] = $t && $t->assigned_to && ($r['mine'] || $this->isAdmin()) && ($t->status ?: 'Pending') === 'Pending';
                $r['can_end'] = $t && ($r['mine'] || $this->isAdmin()) && $t->status === 'In Progress';
                $r['can_skip'] = $r['can_end'] && $mt && (int) $mt->allow_without_complete === 1 && !$t->skip_used;
                $r['late'] = $t && $t->status !== 'Completed' && $t->expected_end_date && \Carbon\Carbon::parse($t->expected_end_date)->lt(now());
                $r['forms'] = $mt ? ($forms[$mt->id] ?? collect()) : collect();
                $r['reports'] = $mt ? ($reports[$mt->id] ?? collect()) : collect();
                $r['answers'] = $t ? ($answers[$t->id] ?? collect())->keyBy('job_master_form_id') : collect();
                $r['forms_missing'] = $r['forms']->filter(fn ($f) => (int) $f->required === 1 && trim((string) optional($r['answers'][$f->id] ?? null)->response_value) === '')->count();
            }
            unset($r);
            foreach ($rows as $k => &$r) {   // who can take over when this task is finished
                $c = $this->nextCandidates($rows, $k);
                $r['handover'] = ($c && !collect($c)->contains(fn ($x) => $x['t'] && $x['t']->assigned_to))
                    ? array_map(fn ($x) => ['id' => $this->key($x), 'name' => $x['m']->task_name ?? $x['t']->task_name, 'dept' => $x['m']->department_id ?? null, 'dept_name' => $x['m'] ? ($x['m']->department->name ?? null) : null, 'skippable' => $x['m'] && (int) $x['m']->is_skippable === 1], $c)
                    : [];
            }
            unset($r);
            $stages[] = ['a' => $a, 'master' => $list->count() ? $ma : null, 'rows' => $rows, 'done' => $done, 'open' => $open,
                         'n' => count($rows), 'd' => collect($rows)->filter(fn ($r) => $r['t'] && $r['t']->status === 'Completed')->count(),
                         'type' => $a->jobDetail->jobMaster->name ?? null, 'detail' => $a->job_detail_id];
            $prevDone = $done;
        }
        return $stages;
    }

    /** users per department (payroll), for picking who does a task */
    private function people(): array
    {
        $users = User::where('store_id', $this->sid())->orderBy('name')->get(['id', 'name']);
        $dept = DB::table('payroll_master')->where('store_id', $this->sid())->whereNotNull('salesman_id')->whereNull('deleted_at')->pluck('department_id', 'salesman_id');
        return [$users, $dept];
    }

    public function show($id)
    {
        $job = Job::with(['customer:id,name', 'trademark', 'quotation:id,quotation_no', 'jobMaster:id,name'])->where('store_id', $this->sid())->findOrFail($id);
        $stages = $this->plan($job);
        [$users, $dept] = $this->people();
        $all = $this->canViewAll();
        $tot = collect($stages)->sum('n'); $dn = collect($stages)->sum('d');
        $mineOpen = collect($stages)->flatMap(fn ($s) => $s['rows'])->filter(fn ($r) => $r['mine'] && $r['t']->status !== 'Completed')->count();
        $type = $job->jobMaster->name ?? collect($stages)->pluck('type')->filter()->first();
        $services = $all ? \App\Models\Product::with('taxx:id,percentage')->where('store_id', $this->sid())->where('product_type', 'Service')->orderBy('name')->get(['id', 'name', 'tax_id', 'price']) : collect();
        $isAccounts = (bool) (Auth::user()->role->is_accounts ?? false) || $this->isAdmin();
        $dec = (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
        return view('jobs.work', compact('job', 'stages', 'users', 'dept', 'all', 'tot', 'dn', 'mineOpen', 'type', 'services', 'isAccounts', 'dec'));
    }

    // ---------------------------------------------------------------- actions

    private function back(Job $job, $activityId, string $msg, string $kind = 'success')
    {
        return redirect()->to(route('jobs.work', $job->id) . ($activityId ? '#st' . $activityId : ''))->with($kind, $msg);
    }

    /** the row of the plan for a master task (or task id) of a stage */
    private function findRow(Job $job, int $activityId, ?int $masterTaskId, ?int $taskId): array
    {
        foreach ($this->plan($job) as $s) {
            if ((int) $s['a']->id !== $activityId) continue;
            foreach ($s['rows'] as $k => $r) {
                if (($masterTaskId && $r['m'] && (int) $r['m']->id === $masterTaskId) || ($taskId && $r['t'] && (int) $r['t']->id === $taskId)) return [$s, $r, $k];
            }
        }
        abort(404);
    }

    private function notify(string $what, JobActivityTask $task, $old, Job $job): void
    {
        try {
            $ctl = app(MobizErpController::class);
            $m = new \ReflectionMethod($ctl, $what === 'assign' ? 'job_sendTaskAssignmentNotification' : 'job_sendTaskStatusNotification');
            $m->setAccessible(true);
            $what === 'assign' ? $m->invoke($ctl, $task, $old, $this->sid(), $job) : $m->invoke($ctl, $task, $old, $this->sid());
        } catch (\Throwable $e) {
            \Log::warning('Job workspace notification failed: ' . $e->getMessage());
        }
    }

    /** create or update the task row of a master task and give it to someone */
    private function give(Job $job, JobActivity $a, ?JobMasterActivityTask $mt, ?JobActivityTask $t, int $userId, string $due): JobActivityTask
    {
        abort_unless(User::where('store_id', $this->sid())->whereKey($userId)->exists(), 422, 'Choose a person of this company.');
        if (!$t) {
            $t = new JobActivityTask();
            $t->job_activity_id = $a->id; $t->job_master_activity_task_id = $mt->id; $t->task_name = $mt->task_name; $t->sequence = $mt->sequence;
            $t->store_id = $this->sid(); $t->user_id = (int) Auth::id(); $t->status = 'Pending';
        } elseif ($t->trashed()) {
            $t->restore();
        }
        $old = $t->assigned_to;
        $t->assigned_to = $userId;
        $t->expected_end_date = \Carbon\Carbon::parse($due)->format('Y-m-d H:i:s');
        if (!$t->status) $t->status = 'Pending';
        $t->save();
        if ((int) $old !== $userId) $this->notify('assign', $t, $old, $job);
        return $t;
    }

    public function assign(Request $request, $id)
    {
        $job = $this->job($id);
        $v = $request->validate(['activity_id' => 'required|integer', 'master_task_id' => 'nullable|integer', 'task_id' => 'nullable|integer', 'user_id' => 'required|integer', 'due' => 'required|date']);
        abort_unless($this->canViewAll(), 403);
        [$s, $r] = $this->findRow($job, (int) $v['activity_id'], (int) ($v['master_task_id'] ?? 0) ?: null, (int) ($v['task_id'] ?? 0) ?: null);
        if (!$r['can_assign']) return $this->back($job, $s['a']->id, 'This task cannot be assigned yet: the task or stage before it is not finished.', 'error');
        $this->give($job, $s['a'], $r['m'], $r['t'], (int) $v['user_id'], $v['due']);
        return $this->back($job, $s['a']->id, '"' . ($r['t']->task_name ?? $r['m']->task_name) . '" assigned.');
    }

    public function start(Request $request, $id)
    {
        $job = $this->job($id);
        $v = $request->validate(['activity_id' => 'required|integer', 'task_id' => 'required|integer']);
        [$s, $r] = $this->findRow($job, (int) $v['activity_id'], null, (int) $v['task_id']);
        if (!$r['can_start']) return $this->back($job, $s['a']->id, 'Only the person this task is assigned to can start it.', 'error');
        $t = $r['t']; $old = $t->status;
        $t->status = 'In Progress'; if (!$t->start_date) $t->start_date = now(); $t->save();
        $this->notify('status', $t, $old, $job);
        return $this->back($job, $s['a']->id, 'Started "' . $t->task_name . '".');
    }

    /** complete (or skip ahead) a task and hand the next one over */
    public function finish(Request $request, $id)
    {
        $job = $this->job($id);
        $v = $request->validate(['activity_id' => 'required|integer', 'task_id' => 'required|integer', 'mode' => 'required|in:complete,skip',
            'next' => 'nullable|string|max:20', 'next_user_id' => 'nullable|integer', 'next_due' => 'nullable|date']);
        [$s, $r, $k] = $this->findRow($job, (int) $v['activity_id'], null, (int) $v['task_id']);
        $skip = $v['mode'] === 'skip';
        if (!($skip ? $r['can_skip'] : $r['can_end'])) return $this->back($job, $s['a']->id, 'Only the person this task is assigned to can finish it, once it is started.', 'error');
        if (!$skip && $r['forms_missing'] && !($r['m'] && (int) $r['m']->allow_without_complete === 1)) {
            return $this->back($job, $s['a']->id, 'Fill in the required form fields of "' . $r['t']->task_name . '" first.', 'error');
        }
        // the next task(s) that can take over: the next one, with the skippable ones before it
        $cands = $this->nextCandidates($s['rows'], $k);
        $needs = $cands && !collect($cands)->contains(fn ($c) => $c['t'] && $c['t']->assigned_to);
        if (!$r['t']->skip_used && $needs) {
            $pick = collect($cands)->first(fn ($c) => $this->key($c) === (string) ($v['next'] ?? ''));
            if (!$pick || empty($v['next_user_id']) || empty($v['next_due'])) {
                return $this->back($job, $s['a']->id, 'Choose the next task, who does it and by when.', 'error');
            }
        }
        DB::transaction(function () use ($job, $s, $r, $skip, $needs, $v, $cands) {
            $t = $r['t']; $old = $t->status; $wasSkip = (bool) $t->skip_used;
            if ($skip) { $t->skip_used = 1; }
            else { $t->status = 'Completed'; $t->end_date = now(); if (!$t->start_date) $t->start_date = now(); }
            $t->save();
            if (!$skip) $this->notify('status', $t, $old, $job);
            if (!$wasSkip && $needs) {
                $pick = collect($cands)->first(fn ($c) => $this->key($c) === (string) $v['next']);
                $this->give($job, $s['a'], $pick['m'], $pick['t'], (int) $v['next_user_id'], $v['next_due']);
            }
        });
        return $this->back($job, $s['a']->id, $skip ? 'Skipped ahead: "' . $r['t']->task_name . '" stays open and the next task is assigned.' : 'Completed "' . $r['t']->task_name . '".');
    }

    /** how a hand-over candidate is named in the form: m{task of the job type} or t{task of the job} */
    private function key(array $c): string { return $c['m'] ? 'm' . $c['m']->id : 't' . $c['t']->id; }

    /** the tasks after row $k that can be handed over: up to and including the first one that is not skippable */
    private function nextCandidates(array $rows, int $k): array
    {
        $out = [];
        for ($i = $k + 1; $i < count($rows); $i++) {
            $c = $rows[$i];
            if ($c['t'] && $c['t']->status === 'Completed') continue;
            $out[] = $c;
            if (!$c['m'] || (int) $c['m']->is_skippable !== 1) break;
        }
        return $out;
    }

    public function legacy($id)
    {
        return redirect()->route('jobs.work', $id);
    }

    /** add a stage (a service) to the job, priced like on the quotation */
    public function addStage(Request $request, $id)
    {
        $job = $this->job($id);
        abort_unless($this->canViewAll(), 403);
        $v = $request->validate(['product_id' => 'required|integer', 'amount' => 'nullable|numeric|min:0', 'cost' => 'nullable|numeric|min:0',
            'vat' => 'nullable|boolean', 'remarks' => 'nullable|string|max:500']);
        $p = \App\Models\Product::with('taxx')->where('store_id', $this->sid())->findOrFail($v['product_id']);
        $amt = round((float) ($v['amount'] ?? 0), 2);
        $pct = $request->boolean('vat') ? (float) ($p->taxx->percentage ?? 0) : 0;
        $tax = round($amt * $pct / 100, 2);
        $cur = \App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('id');
        $a = new JobActivity();
        $a->store_id = $this->sid(); $a->user_id = (int) Auth::id(); $a->job_id = $job->id;
        $a->activity_id = $p->id; $a->name = $p->id; $a->quotation_activity_id = 0; $a->currency_id = $cur;
        $a->status = 'Not Started'; $a->cost = (float) ($v['cost'] ?? 0); $a->actual_cost = (float) ($v['cost'] ?? 0);
        $a->invoice_amount = $amt; $a->vat_type = $pct > 0 ? 'vat' : 'no_vat'; $a->tax = $tax; $a->total_amount = $amt + $tax;
        $a->remarks = $v['remarks'] ?? null;
        $a->save();
        JobActivityLog::create(['store_id' => $this->sid(), 'user_id' => (int) Auth::id(), 'job_activity_id' => $a->id, 'status' => 'Stage added',
            'remarks' => 'Stage added to the job' . ($amt ? ' (' . number_format($amt + $tax, 2) . ')' : ''), 'logged_by' => (int) Auth::id(), 'logged_at' => now()]);
        return $this->back($job, $a->id, 'Stage "' . $p->name . '" added. Add its tasks below.');
    }

    /** add a task of the team's own to a stage */
    public function addTask(Request $request, $id)
    {
        $job = $this->job($id);
        abort_unless($this->canViewAll(), 403);
        $v = $request->validate(['activity_id' => 'required|integer', 'name' => 'required|string|max:255', 'user_id' => 'nullable|integer', 'due' => 'nullable|date']);
        $a = JobActivity::where('job_id', $job->id)->findOrFail($v['activity_id']);
        $t = new JobActivityTask();
        $t->job_activity_id = $a->id; $t->task_name = trim($v['name']); $t->status = 'Pending';
        $t->sequence = (int) JobActivityTask::where('job_activity_id', $a->id)->max('sequence') + 1;
        $t->store_id = $this->sid(); $t->user_id = (int) Auth::id();
        if (!empty($v['user_id'])) {
            abort_unless(User::where('store_id', $this->sid())->whereKey($v['user_id'])->exists(), 422);
            $t->assigned_to = (int) $v['user_id'];
            $t->expected_end_date = !empty($v['due']) ? \Carbon\Carbon::parse($v['due'])->format('Y-m-d H:i:s') : null;
        }
        $t->save();
        if ($t->assigned_to) $this->notify('assign', $t, null, $job);
        return $this->back($job, $a->id, 'Task "' . $t->task_name . '" added.');
    }

    /** a task's report (the job type's report template filled with the job's details), ready to print */
    public function report($id, $taskId, $reportId)
    {
        $job = $this->job($id);
        $t = JobActivityTask::where('store_id', $this->sid())->whereIn('job_activity_id', JobActivity::where('job_id', $job->id)->pluck('id'))->findOrFail($taskId);
        $res = app(MobizErpController::class)->job_generateTaskReport($job->id, $t->id, (int) $reportId);
        $d = $res instanceof \Illuminate\Http\JsonResponse ? $res->getData(true) : [];
        abort_unless(!empty($d['success']), 404);
        $store = \App\Models\Store::find($this->sid());
        return view('jobs.work-report', ['title' => $d['report_name'] ?? 'Report', 'content' => $d['content'] ?? '', 'job' => $job, 'task' => $t, 'store' => $store]);
    }

    public function checklist(Request $request, $id)
    {
        $job = $this->job($id);
        $v = $request->validate(['activity_id' => 'required|integer', 'task_id' => 'required|integer', 'item_id' => 'required|integer', 'done' => 'nullable|boolean',
            'remarks' => 'nullable|string|max:1000', 'valid_until' => 'nullable|date']);
        [$s, $r] = $this->findRow($job, (int) $v['activity_id'], null, (int) $v['task_id']);
        abort_unless($r['mine'] || $this->canViewAll(), 403);
        abort_unless($r['m'] && $r['m']->checklists->contains('id', (int) $v['item_id']), 404);
        $row = JobChecklist::where('job_task_id', $r['t']->id)->where('job_master_checklist_id', $v['item_id'])->first();
        if (!$request->boolean('done')) {
            if ($row) $row->delete();
        } else {
            $row = $row ?: new JobChecklist(['job_id' => $job->id, 'job_task_id' => $r['t']->id, 'job_master_checklist_id' => $v['item_id']]);
            $row->remarks = $v['remarks'] ?? null; $row->valid_until = $v['valid_until'] ?? null;
            $row->store_id = $this->sid(); $row->user_id = (int) Auth::id(); $row->save();
        }
        return $request->expectsJson() ? response()->json(['ok' => true]) : $this->back($job, $s['a']->id, 'Checklist saved.');
    }

    public function forms(Request $request, $id)
    {
        $job = $this->job($id);
        $v = $request->validate(['activity_id' => 'required|integer', 'task_id' => 'required|integer', 'f' => 'array']);
        [$s, $r] = $this->findRow($job, (int) $v['activity_id'], null, (int) $v['task_id']);
        abort_unless($r['mine'] || $this->canViewAll(), 403);
        $alerts = [];
        foreach ($r['forms'] as $f) {
            if (!array_key_exists($f->id, $v['f'] ?? [])) continue;
            $val = $v['f'][$f->id]; if (is_array($val)) $val = implode(', ', $val);
            JobTaskFormResponse::updateOrCreate(['job_task_id' => $r['t']->id, 'job_master_form_id' => $f->id],
                ['job_id' => $job->id, 'response_value' => $val, 'store_id' => $this->sid(), 'user_id' => (int) Auth::id()]);
            if ((int) $f->alert_required === 1 && (string) $f->alert_value !== '' && (string) $val === (string) $f->alert_value) $alerts[] = $f->field_name . ': ' . $val;
        }
        return $this->back($job, $s['a']->id, 'Form saved.' . ($alerts ? ' Attention: ' . implode('; ', $alerts) . '.' : ''), $alerts ? 'warning' : 'success');
    }

    public function subtask(Request $request, $id)
    {
        $job = $this->job($id);
        $v = $request->validate(['activity_id' => 'required|integer', 'task_id' => 'required|integer', 'item_id' => 'required|integer', 'status' => 'required|in:Pending,In Progress,Completed']);
        [$s, $r] = $this->findRow($job, (int) $v['activity_id'], null, (int) $v['task_id']);
        abort_unless($r['mine'] || $this->canViewAll(), 403);
        $ms = $r['m'] ? $r['m']->subtasks->firstWhere('id', (int) $v['item_id']) : null;
        abort_unless($ms, 404);
        $row = JobSubTask::firstOrNew(['job_task_id' => $r['t']->id, 'job_master_subtask_id' => $ms->id]);
        $row->job_id = $job->id; $row->name = $row->name ?: $ms->name; $row->store_id = $this->sid(); $row->user_id = (int) Auth::id();
        $row->status = $v['status'];
        if ($v['status'] !== 'Pending' && !$row->start_date) $row->start_date = now();
        $row->end_date = $v['status'] === 'Completed' ? now() : null;
        $row->save();
        return $request->expectsJson() ? response()->json(['ok' => true]) : $this->back($job, $s['a']->id, 'Sub-task updated.');
    }

    public function note(Request $request, $id)
    {
        $job = $this->job($id);
        $v = $request->validate(['activity_id' => 'required|integer', 'remarks' => 'required|string|max:2000', 'status' => 'nullable|string|max:60']);
        $a = JobActivity::where('job_id', $job->id)->findOrFail($v['activity_id']);
        JobActivityLog::create(['store_id' => $this->sid(), 'user_id' => (int) Auth::id(), 'job_activity_id' => $a->id, 'status' => $v['status'] ?? 'Note',
            'remarks' => $v['remarks'], 'logged_by' => (int) Auth::id(), 'logged_at' => now()]);
        return $this->back($job, $a->id, 'Note added.');
    }

    public function document(Request $request, $id)
    {
        $job = $this->job($id);
        $v = $request->validate(['activity_id' => 'required|integer', 'name' => 'nullable|string|max:255', 'files' => 'required|array|max:10',
            'files.*' => 'file|max:20480|mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,csv,txt,eml,msg,zip']);
        $a = JobActivity::where('job_id', $job->id)->findOrFail($v['activity_id']);
        foreach ($request->file('files') as $f) {
            $path = $f->store('job_documents', 'public');
            try { if (class_exists(\App\Services\DmsFileCompressor::class)) \App\Services\DmsFileCompressor::compressInPlaceLater(storage_path('app/public/' . $path)); } catch (\Throwable $e) {}
            JobActivityDocument::create(['store_id' => $this->sid(), 'user_id' => (int) Auth::id(), 'job_activity_id' => $a->id, 'document_type' => $f->getClientOriginalExtension(),
                'document_name' => trim((string) ($v['name'] ?? '')) ?: pathinfo($f->getClientOriginalName(), PATHINFO_FILENAME), 'uploaded_by' => (int) Auth::id(),
                'uploaded_at' => now(), 'file_path' => $path]);
        }
        return $this->back($job, $a->id, count($request->file('files')) . ' document(s) added.');
    }
}
