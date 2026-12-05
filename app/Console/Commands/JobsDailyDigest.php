<?php

namespace App\Console\Commands;

use App\Models\Store;
use App\Models\User;
use App\Services\SystemSetupService;
use App\Services\TrademarkRenewal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * (2026-12-05) Morning digest for companies with System setup "jobs_daily_digest" = yes:
 *  - each person with open job tasks: their overdue tasks, tasks due today and tasks in progress (email + in the app);
 *  - admins and operations managers: the team's overdue tasks by person, and documents expiring in the next
 *    30 days or expired in the last 7 (trademark documents, checklist items with a valid-until date).
 * Email needs the company's Store email settings; without them only the in-app notification is sent.
 *   php artisan jobs:daily-digest [--dry-run] [--store=ID]
 */
class JobsDailyDigest extends Command
{
    protected $signature = 'jobs:daily-digest {--dry-run} {--store=}';
    protected $description = 'Morning digest of job tasks and expiring documents';

    public function handle(): int
    {
        $stores = $this->option('store') ? collect([(int) $this->option('store')])
            : DB::table('jobs')->whereNull('deleted_at')->distinct()->pluck('store_id');
        $dry = (bool) $this->option('dry-run');
        foreach ($stores as $sid) {
            $sid = (int) $sid;
            if (!$this->option('store') && strtolower((string) SystemSetupService::getOptional($sid, 'jobs_daily_digest', 'no')) !== 'yes') continue;
            try { $this->store($sid, $dry); } catch (\Throwable $e) { Log::warning('Jobs digest failed', ['store_id' => $sid, 'error' => $e->getMessage()]); $this->error("store $sid: " . $e->getMessage()); }
        }
        return 0;
    }

    private function store(int $sid, bool $dry): void
    {
        $today = now()->startOfDay(); $tomorrow = $today->copy()->addDay();
        $tasks = DB::table('job_activity_tasks as t')->join('job_activities as a', 'a.id', '=', 't.job_activity_id')->join('jobs as j', 'j.id', '=', 'a.job_id')
            ->leftJoin('products as p', 'p.id', '=', 'a.name')->leftJoin('customers as c', 'c.id', '=', 'j.customer_id')->leftJoin('trademarks as tm', 'tm.id', '=', 'j.trademark_id')
            ->where('j.store_id', $sid)->whereNull('t.deleted_at')->whereNull('a.deleted_at')->whereNull('j.deleted_at')
            ->where('t.status', '<>', 'Completed')->whereNotNull('t.assigned_to')
            ->orderByRaw('t.expected_end_date IS NULL, t.expected_end_date')
            ->get(['t.id', 't.task_name', 't.status', 't.expected_end_date', 't.assigned_to', 'j.id as job_id', 'j.job_number', DB::raw('COALESCE(p.name, a.name) AS stage'), 'c.name as customer', 'tm.trademark']);
        foreach ($tasks as $t) {
            $due = $t->expected_end_date ? \Carbon\Carbon::parse($t->expected_end_date) : null;
            $t->bucket = $due && $due->lt($today) ? 'late' : ($due && $due->lt($tomorrow) ? 'today' : ($t->status === 'In Progress' ? 'run' : 'later'));
            $t->due_text = $due ? $due->format('d M') : '';
            $t->late_days = $due && $due->lt($today) ? (int) $due->startOfDay()->diffInDays($today) : 0;
        }
        $docs = collect();
        $win = [$today->copy()->subDays(7)->toDateString(), $today->copy()->addDays(30)->toDateString()];
        try {
            $docs = $docs->merge(DB::table('trademark_documents as d')->join('trademarks as tm', 'tm.id', '=', 'd.trademark_id')->leftJoin('customers as c', 'c.id', '=', 'tm.customer_id')
                ->where('d.store_id', $sid)->whereNull('d.deleted_at')->whereBetween('d.expiry_date', $win)
                ->get([DB::raw("COALESCE(d.title, d.doc_type) AS name"), 'd.expiry_date', 'tm.trademark AS what', 'c.name as customer', 'd.uploaded_by AS owner']));
        } catch (\Throwable $e) { /* table not there */ }
        $docs = $docs->merge(DB::table('job_checklists as k')->join('job_task_checklists as m', 'm.id', '=', 'k.job_master_checklist_id')
            ->join('job_activity_tasks as t', 't.id', '=', 'k.job_task_id')->join('job_activities as a', 'a.id', '=', 't.job_activity_id')->join('jobs as j', 'j.id', '=', 'a.job_id')
            ->leftJoin('customers as c', 'c.id', '=', 'j.customer_id')
            ->where('j.store_id', $sid)->whereNull('k.deleted_at')->whereNull('j.deleted_at')->whereBetween('k.valid_until', $win)
            ->get(['m.name', 'k.valid_until AS expiry_date', 'j.job_number AS what', 'c.name as customer', 't.assigned_to AS owner']))
            ->sortBy('expiry_date')->values();
        foreach ($docs as $d) { $e = \Carbon\Carbon::parse($d->expiry_date); $d->days = (int) $today->diffInDays($e, false); }

        $store = Store::find($sid);
        $company = $store->invoice_company_name ?: ($store->name ?? '');
        $mailer = null; $ms = null;
        try { [$mailer, $ms] = TrademarkRenewal::mailer($sid); } catch (\Throwable $e) { $mailer = null; }
        $url = rtrim((string) config('app.url'), '/');

        // each person
        $people = User::where('store_id', $sid)->whereIn('id', $tasks->pluck('assigned_to')->unique()->all() ?: [0])->get()->keyBy('id');
        foreach ($tasks->groupBy('assigned_to') as $uid => $list) {
            $u = $people[$uid] ?? null; if (!$u) continue;
            $late = $list->where('bucket', 'late'); $todayL = $list->where('bucket', 'today'); $run = $list->where('bucket', 'run');
            if (!$late->count() && !$todayL->count() && !$run->count()) continue;
            $title = 'Your tasks today: ' . collect([$late->count() ? $late->count() . ' overdue' : null, $todayL->count() ? $todayL->count() . ' due today' : null, $run->count() ? $run->count() . ' in progress' : null])->filter()->implode(', ');
            if ($dry) { $this->line("store $sid · {$u->name}: $title"); continue; }
            \App\Services\NotificationService::sendUserNotification($u->id, 'Your tasks today', $title, ['url' => $url . '/task-list'], null, 'JobsDigest');
            if ($mailer && filter_var($u->email, FILTER_VALIDATE_EMAIL)) {
                $this->mail($mailer, $ms, $company, $u->email, $title, ['company' => $company, 'name' => $u->name, 'late' => $late, 'today' => $todayL, 'run' => $run, 'team' => null, 'docs' => collect(), 'url' => $url]);
            }
        }

        // managers: the team and expiring documents
        $byPerson = $tasks->where('bucket', 'late')->groupBy('assigned_to')->map(fn ($g, $uid) => (object) ['name' => $people[$uid]->name ?? 'Someone', 'n' => $g->count(), 'oldest' => $g->max('late_days')])->sortByDesc('n')->values();
        if (!$byPerson->count() && !$docs->count()) return;
        $managers = User::where('store_id', $sid)->whereHas('role', fn ($q) => $q->where('is_admin', 1)->orWhere('is_operations_manager', 1))->get();
        $title = 'Team today: ' . collect([$byPerson->sum('n') ? $byPerson->sum('n') . ' overdue task' . ($byPerson->sum('n') === 1 ? '' : 's') : null, $docs->count() ? $docs->count() . ' document' . ($docs->count() === 1 ? '' : 's') . ' expiring' : null])->filter()->implode(', ');
        foreach ($managers as $u) {
            if ($dry) { $this->line("store $sid · manager {$u->name}: $title"); continue; }
            \App\Services\NotificationService::sendUserNotification($u->id, 'Team today', $title, ['url' => $url . '/jobs-dashboard'], null, 'JobsDigest');
            if ($mailer && filter_var($u->email, FILTER_VALIDATE_EMAIL)) {
                $this->mail($mailer, $ms, $company, $u->email, $title, ['company' => $company, 'name' => $u->name, 'late' => collect(), 'today' => collect(), 'run' => collect(), 'team' => $byPerson, 'docs' => $docs, 'url' => $url]);
            }
        }
    }

    private function mail($mailer, $ms, string $company, string $to, string $subject, array $data): void
    {
        try {
            Mail::mailer($mailer)->send('emails.daily-digest', $data, function ($m) use ($to, $subject, $ms, $company) {
                $m->to($to)->subject($subject)->from($ms->from_address, $ms->from_name ?: $company);
            });
        } catch (\Throwable $e) {
            Log::warning('Jobs digest email not sent', ['to' => $to, 'error' => $e->getMessage()]);
        }
    }
}
