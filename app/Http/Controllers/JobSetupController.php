<?php

namespace App\Http\Controllers;

use App\Models\ClassMaster;
use App\Models\JobActivityDocsMaster;
use App\Models\JobActivityMaster;
use App\Models\JobMaster;
use App\Models\JobMasterActivityTask;
use App\Models\JobMasterTaskForm;
use App\Models\JobTaskChecklist;
use App\Models\JobTaskReport;
use App\Models\JobTaskSubtask;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-05) Stage 5: setup screens of the jobs module.
 *  - Job types (job_master): a catalogue with each type's stages, tasks, fee, days and use; the workflow page;
 *    switch on/off; duplicate a type with everything under it.
 *  - Trademark classes: usage per class, load the 45 Nice classes.
 *  - Activity groups: usage per group.
 * Creating and editing a job type stays on the existing builder (job-master/create, job-master/{id}/edit).
 */
class JobSetupController extends Controller
{
    public const NICE = [
        1 => 'Chemicals for industry, science, photography, agriculture; fertilisers; adhesives',
        2 => 'Paints, varnishes, lacquers; preservatives against rust; colorants, inks',
        3 => 'Cosmetics, perfumery, essential oils, toiletries; cleaning and polishing preparations',
        4 => 'Industrial oils and greases, lubricants; fuels; candles and wicks',
        5 => 'Pharmaceuticals, medical and veterinary preparations; dietary supplements; disinfectants',
        6 => 'Common metals and their alloys; metal building materials; small items of metal hardware',
        7 => 'Machines and machine tools; motors and engines (except for land vehicles)',
        8 => 'Hand tools and hand-operated implements; cutlery; razors',
        9 => 'Scientific and electronic apparatus; computers and software; mobile phones; recorded media',
        10 => 'Surgical, medical, dental and veterinary apparatus and instruments',
        11 => 'Apparatus for lighting, heating, cooling, cooking, drying, ventilating and water supply',
        12 => 'Vehicles; apparatus for locomotion by land, air or water',
        13 => 'Firearms; ammunition and projectiles; explosives; fireworks',
        14 => 'Precious metals; jewellery, precious stones; watches and clocks',
        15 => 'Musical instruments and their accessories',
        16 => 'Paper and cardboard; printed matter; stationery and office requisites; packaging materials',
        17 => 'Rubber, plastics in extruded form; packing, stopping and insulating materials; flexible pipes',
        18 => 'Leather and imitation leather; bags, luggage; umbrellas; saddlery',
        19 => 'Non-metallic building materials; asphalt, pitch; non-metallic buildings',
        20 => 'Furniture, mirrors, picture frames; containers not of metal',
        21 => 'Household and kitchen utensils; cookware, tableware; glassware, porcelain; cleaning articles',
        22 => 'Ropes, string, nets, tents, awnings, sacks; padding and stuffing materials',
        23 => 'Yarns and threads for textile use',
        24 => 'Textiles and substitutes; household linen; curtains',
        25 => 'Clothing, footwear, headwear',
        26 => 'Lace, ribbons, buttons, pins and needles; artificial flowers; hair decorations',
        27 => 'Carpets, rugs, mats; linoleum; wall hangings (non-textile)',
        28 => 'Games, toys and playthings; sporting goods; decorations for Christmas trees',
        29 => 'Meat, fish, poultry; preserved and cooked fruit and vegetables; eggs, milk, dairy; edible oils',
        30 => 'Coffee, tea, cocoa; rice, flour, bread, pastry, confectionery; sugar, honey; spices, sauces',
        31 => 'Agricultural, horticultural and forestry products; fresh fruit and vegetables; live animals',
        32 => 'Beers; non-alcoholic beverages, mineral waters, fruit juices; syrups for beverages',
        33 => 'Alcoholic beverages (except beers)',
        34 => 'Tobacco and substitutes; cigarettes, cigars; e-cigarettes; smokers\' articles; matches',
        35 => 'Advertising; business management and administration; office functions; retail services',
        36 => 'Financial, monetary and banking services; insurance; real estate services',
        37 => 'Construction; installation and repair services; cleaning services',
        38 => 'Telecommunication services',
        39 => 'Transport; packaging and storage of goods; travel arrangement',
        40 => 'Treatment of materials; recycling; custom manufacturing; printing',
        41 => 'Education; training; entertainment; sporting and cultural activities; event organisation',
        42 => 'Scientific and technological services; IT services; software design and development; SaaS',
        43 => 'Services for providing food and drink (restaurants, cafés, catering); temporary accommodation',
        44 => 'Medical and veterinary services; beauty and hygienic care; agriculture and horticulture services',
        45 => 'Legal services; security services; personal and social services',
    ];

    private function sid(): int { return (int) Auth::user()->store_id; }

    /** the Nice class number in a class name ("43", "Class 43", "CLASS-43"), or null */
    public static function classNo($name): ?int
    {
        return preg_match('/^\s*(?:class\s*[-:#]?\s*)?(\d{1,2})\s*$/i', (string) $name, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 45 ? (int) $m[1] : null;
    }

    /** stage, task, fee and use figures for the given job types */
    private function stats(array $ids)
    {
        $ids = $ids ?: [0];
        $acts = DB::table('job_activity_master as am')->leftJoin('products as p', 'p.id', '=', 'am.name')->leftJoin('taxes as tx', 'tx.id', '=', 'p.tax_id')
            ->whereIn('am.job_id', $ids)->whereNull('am.deleted_at')
            ->groupBy('am.job_id')
            ->selectRaw('am.job_id, COUNT(*) n, COALESCE(SUM(am.cost),0) fee, COALESCE(SUM(am.cost * COALESCE(tx.percentage,0) / 100),0) vat,
                         COALESCE(SUM(am.expected_days),0) days, SUM(am.requires_approval = 1 OR am.requires_approval = \'Yes\') appr,
                         SUM(am.payment_required = 1 OR am.payment_required = \'Yes\') pay')
            ->get()->keyBy('job_id');
        $tasks = DB::table('job_master_activity_tasks as t')->join('job_activity_master as am', 'am.id', '=', 't.activity_id')
            ->whereIn('am.job_id', $ids)->whereNull('am.deleted_at')->whereNull('t.deleted_at')
            ->groupBy('am.job_id')->selectRaw('am.job_id, COUNT(*) n')->pluck('n', 'job_id');
        $docs = DB::table('job_activity_docs_master as d')->join('job_activity_master as am', 'am.id', '=', 'd.activity_id')
            ->whereIn('am.job_id', $ids)->whereNull('am.deleted_at')->whereNull('d.deleted_at')
            ->groupBy('am.job_id')->selectRaw('am.job_id, COUNT(*) n')->pluck('n', 'job_id');
        $jobs = DB::table('jobs')->whereIn('job_master_id', $ids)->whereNull('deleted_at')->where('store_id', $this->sid())
            ->groupBy('job_master_id')->selectRaw('job_master_id, COUNT(*) n, SUM(created_at >= ?) recent, MAX(created_at) last_at', [now()->subDays(90)])
            ->get()->keyBy('job_master_id');
        $quotes = DB::table('quotation_details')->whereIn('job_id', $ids)->whereNull('deleted_at')->where('store_id', $this->sid())
            ->groupBy('job_id')->selectRaw('job_id, COUNT(DISTINCT quotation_id) n')->pluck('n', 'job_id');
        return compact('acts', 'tasks', 'docs', 'jobs', 'quotes');
    }

    public function types(Request $request)
    {
        $types = JobMaster::where('store_id', $this->sid())->orderBy('name')->get();
        $st = $this->stats($types->pluck('id')->all());
        $firstActs = DB::table('job_activity_master as am')->leftJoin('products as p', 'p.id', '=', 'am.name')
            ->whereIn('am.job_id', $types->pluck('id')->all() ?: [0])->whereNull('am.deleted_at')
            ->orderBy('am.job_id')->orderByRaw('COALESCE(am.sequence, 9999)')->orderBy('am.id')
            ->get(['am.job_id', DB::raw('COALESCE(p.name, am.name) AS name')])->groupBy('job_id')->map(fn ($g) => $g->pluck('name')->all());
        $dec = $this->dec();
        return view('job-master.index', compact('types', 'st', 'firstActs', 'dec'));
    }

    public function show($id)
    {
        $job = JobMaster::where('store_id', $this->sid())->findOrFail($id);
        $acts = JobActivityMaster::with(['product.taxx', 'group', 'documents' => fn ($q) => $q->orderBy('id'),
                'tasks' => fn ($q) => $q->orderBy('sequence')->orderBy('id')])
            ->where('job_id', $job->id)->orderByRaw('COALESCE(sequence, 9999)')->orderBy('id')->get();
        $taskIds = $acts->flatMap->tasks->pluck('id')->all() ?: [0];
        $sub = JobTaskSubtask::whereIn('task_id', $taskIds)->get()->groupBy('task_id');
        $chk = JobTaskChecklist::whereIn('task_id', $taskIds)->get()->groupBy('task_id');
        $forms = JobMasterTaskForm::whereIn('task_id', $taskIds)->get()->groupBy('task_id');
        $depts = DB::table('department')->whereIn('id', $acts->flatMap->tasks->pluck('department_id')->filter()->unique()->all() ?: [0])->pluck('name', 'id');
        $st = $this->stats([$job->id]);
        $dec = $this->dec();
        return view('job-master.view', compact('job', 'acts', 'sub', 'chk', 'forms', 'depts', 'st', 'dec'));
    }

    public function toggle($id)
    {
        $job = JobMaster::where('store_id', $this->sid())->findOrFail($id);
        $job->active = $job->active ? 0 : 1;
        $job->save();
        return back()->with('success', $job->name . ($job->active ? ' is on: it is offered on new quotations.' : ' is off: it is no longer offered on new quotations. Existing jobs are not affected.'));
    }

    /** copy a job type with its activities, tasks (sub-tasks, checklists, forms, reports) and documents */
    public function duplicate(Request $request, $id)
    {
        $src = JobMaster::where('store_id', $this->sid())->findOrFail($id);
        $name = trim((string) $request->input('name')) ?: $src->name . ' (copy)';
        $new = DB::transaction(function () use ($src, $name) {
            $uid = (int) Auth::id();
            $job = $src->replicate(); $job->name = $name; $job->user_id = $uid; $job->active = 0; $job->save();
            foreach (JobActivityMaster::where('job_id', $src->id)->get() as $a) {
                $na = $a->replicate(); $na->job_id = $job->id; $na->user_id = $uid; $na->save();
                foreach (JobActivityDocsMaster::where('activity_id', $a->id)->get() as $d) { $nd = $d->replicate(); $nd->activity_id = $na->id; $nd->user_id = $uid; $nd->save(); }
                foreach (JobMasterActivityTask::where('activity_id', $a->id)->get() as $t) {
                    $nt = $t->replicate(); $nt->activity_id = $na->id; $nt->user_id = $uid; $nt->save();
                    foreach ([JobTaskSubtask::class, JobTaskChecklist::class, JobMasterTaskForm::class, JobTaskReport::class] as $cls) {
                        foreach ($cls::where('task_id', $t->id)->get() as $x) {
                            $nx = $x->replicate(); $nx->job_id = $job->id; $nx->activity_id = $na->id; $nx->task_id = $nt->id; $nx->user_id = $uid; $nx->save();
                        }
                    }
                }
            }
            return $job;
        });
        return redirect()->route('job-master.show', $new->id)->with('success', 'Copied to "' . $new->name . '". It is switched off until you are ready: check the fees and stages, then switch it on.');
    }

    // ------------------------------------------------------------------ job type builder (create / edit)

    public function builder($id = null)
    {
        $sid = $this->sid();
        $job = $id ? JobMaster::where('store_id', $sid)->findOrFail($id) : null;
        $tree = ['name' => $job->name ?? '', 'description' => $job->description ?? '', 'active' => $job ? (bool) $job->active : true, 'stages' => []];
        if ($job) {
            $acts = JobActivityMaster::with(['documents' => fn ($q) => $q->orderBy('id'), 'tasks' => fn ($q) => $q->orderBy('sequence')->orderBy('id'),
                    'tasks.subtasks' => fn ($q) => $q->orderBy('sequence'), 'tasks.checklists' => fn ($q) => $q->orderBy('sequence'),
                    'tasks.taskForms' => fn ($q) => $q->orderBy('sequence'), 'tasks.reports' => fn ($q) => $q->orderBy('sequence')])
                ->where('job_id', $job->id)->orderByRaw('COALESCE(sequence, 9999)')->orderBy('id')->get();
            $used = $this->usedStages($job->id);
            $flag = fn ($v) => $v === 1 || $v === '1' || $v === true || $v === 'Yes';
            foreach ($acts as $a) {
                $tree['stages'][] = [
                    'id' => $a->id, 'product_id' => (int) $a->name, 'group_id' => $a->group_id, 'cost' => (float) $a->cost, 'days' => (int) $a->expected_days,
                    'requires_approval' => $flag($a->requires_approval), 'payment_required' => $flag($a->payment_required), 'is_skippable' => $flag($a->is_skippable),
                    'include_in_quotation' => $a->include_in_quotation === null || $flag($a->include_in_quotation), 'active' => $a->active === null || $flag($a->active),
                    'prerequisites' => $a->prerequisites, 'used' => $used[$a->id] ?? 0,
                    'docs' => $a->documents->map(fn ($d) => ['id' => $d->id, 'name' => $d->document_name, 'mandatory' => $flag($d->mandatory)])->values(),
                    'tasks' => $a->tasks->map(fn ($t) => [
                        'id' => $t->id, 'name' => $t->task_name, 'department_id' => $t->department_id, 'is_skippable' => $flag($t->is_skippable),
                        'allow_without_complete' => $flag($t->allow_without_complete), 'active' => $t->active === null || $flag($t->active),
                        'subtasks' => $t->subtasks->map(fn ($x) => ['id' => $x->id, 'name' => $x->name])->values(),
                        'checklists' => $t->checklists->map(fn ($x) => ['id' => $x->id, 'name' => $x->name, 'validity_required' => $flag($x->validity_required)])->values(),
                        'forms' => $t->taskForms->map(fn ($x) => ['id' => $x->id, 'field_name' => $x->field_name, 'field_type' => $x->field_type ?: 'text',
                            'options' => $x->options ? implode(', ', (array) (json_decode($x->options, true) ?: [])) : '', 'required' => $flag($x->required),
                            'alert_required' => $flag($x->alert_required), 'alert_value' => $x->alert_value])->values(),
                        'reports' => $t->reports->map(fn ($x) => ['id' => $x->id, 'report_id' => $x->report_id])->values(),
                    ])->values(),
                ];
            }
        }
        $services = \App\Models\Product::with('taxx:id,percentage')->where('store_id', $sid)->where('product_type', 'Service')->orderBy('name')->get(['id', 'name', 'tax_id', 'price']);
        $groups = \App\Models\ActivityGroup::where('store_id', $sid)->orderBy('name')->get(['id', 'name']);
        $departments = DB::table('department')->where('store_id', $sid)->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);
        $reports = DB::table('task_reports')->orderBy('name')->get(['id', 'name']);
        $dec = $this->dec();
        return view('job-master.builder', compact('job', 'tree', 'services', 'groups', 'departments', 'reports', 'dec'));
    }

    /** how many quotation lines and job stages use each stage of a job type */
    private function usedStages(int $jobTypeId): array
    {
        $ids = JobActivityMaster::where('job_id', $jobTypeId)->pluck('id')->all() ?: [0];
        $q = DB::table('quotation_activities')->whereIn('activity_id', $ids)->whereNull('deleted_at')->groupBy('activity_id')->selectRaw('activity_id, COUNT(*) n')->pluck('n', 'activity_id');
        $j = DB::table('job_activities as ja')->join('job_activity_master as am', fn ($x) => $x->on('am.id', '=', 'ja.activity_id')->on('am.name', '=', 'ja.name'))
            ->whereIn('ja.activity_id', $ids)->whereNull('ja.deleted_at')->groupBy('ja.activity_id')->selectRaw('ja.activity_id, COUNT(*) n')->pluck('n', 'activity_id');
        $out = [];
        foreach ($ids as $i) $out[$i] = (int) ($q[$i] ?? 0) + (int) ($j[$i] ?? 0);
        return $out;
    }

    /** save the whole job type (JSON from the builder): updates in place by id, adds new, removes what was taken out */
    public function save(Request $request, $id = null)
    {
        $sid = $this->sid(); $uid = (int) Auth::id();
        $v = $request->validate([
            'name' => 'required|string|max:255', 'description' => 'nullable|string|max:2000', 'active' => 'boolean',
            'stages' => 'required|array|min:1', 'stages.*.product_id' => 'required|integer', 'stages.*.tasks' => 'array',
            'stages.*.tasks.*.name' => 'required|string|max:255',
        ], ['stages.required' => 'Add at least one stage.', 'stages.*.product_id.required' => 'Choose the service of every stage.', 'stages.*.tasks.*.name.required' => 'Every task needs a name.']);
        $job = $id ? JobMaster::where('store_id', $sid)->findOrFail($id) : null;
        $okProducts = \App\Models\Product::where('store_id', $sid)->whereIn('id', collect($v['stages'])->pluck('product_id')->all())->pluck('id')->all();
        foreach ($v['stages'] as $i => $st) abort_unless(in_array((int) $st['product_id'], $okProducts), 422, 'Stage ' . ($i + 1) . ': unknown service.');
        $b = fn ($x) => !empty($x) && $x !== 'false' ? 1 : 0;
        $in = $request->input('stages');

        // stages taken out that quotations or jobs use cannot go
        if ($job) {
            $keep = collect($in)->pluck('id')->filter()->map(fn ($x) => (int) $x)->all();
            $used = $this->usedStages($job->id);
            $gone = JobActivityMaster::where('job_id', $job->id)->whereNotIn('id', $keep ?: [0])->get();
            $blocked = $gone->filter(fn ($a) => ($used[$a->id] ?? 0) > 0);
            if ($blocked->count()) {
                $names = \App\Models\Product::whereIn('id', $blocked->pluck('name')->all())->pluck('name')->implode(', ');
                return response()->json(['message' => 'These stages are used by quotations or jobs and cannot be removed (switch them off instead): ' . $names], 422);
            }
        }

        $job = DB::transaction(function () use ($job, $v, $in, $sid, $uid, $b, $request) {
            if (!$job) { $job = new JobMaster(); $job->store_id = $sid; $job->user_id = $uid; }
            $job->name = trim($v['name']); $job->description = $v['description'] ?? null; $job->active = $request->boolean('active', true) ? 1 : 0;
            $job->save();
            $keepActs = [];
            foreach ($in as $i => $st) {
                $a = !empty($st['id']) ? JobActivityMaster::where('job_id', $job->id)->find((int) $st['id']) : null;
                $a = $a ?: new JobActivityMaster(['job_id' => $job->id, 'store_id' => $sid, 'user_id' => $uid]);
                $a->fill(['name' => (int) $st['product_id'], 'group_id' => $st['group_id'] ?: null, 'cost' => (float) ($st['cost'] ?? 0), 'expected_days' => (int) ($st['days'] ?? 0),
                    'requires_approval' => $b($st['requires_approval'] ?? 0), 'payment_required' => $b($st['payment_required'] ?? 0), 'is_skippable' => $b($st['is_skippable'] ?? 0),
                    'include_in_quotation' => $b($st['include_in_quotation'] ?? 1), 'active' => $b($st['active'] ?? 1), 'prerequisites' => $st['prerequisites'] ?? null, 'sequence' => $i + 1]);
                $a->save(); $keepActs[] = $a->id;

                $keep = [];
                foreach ($st['docs'] ?? [] as $d) {
                    if (trim((string) ($d['name'] ?? '')) === '') continue;
                    $m = !empty($d['id']) ? JobActivityDocsMaster::where('activity_id', $a->id)->find((int) $d['id']) : null;
                    $m = $m ?: new JobActivityDocsMaster(['activity_id' => $a->id, 'store_id' => $sid, 'user_id' => $uid]);
                    $m->fill(['document_name' => trim($d['name']), 'mandatory' => $b($d['mandatory'] ?? 0)])->save(); $keep[] = $m->id;
                }
                JobActivityDocsMaster::where('activity_id', $a->id)->whereNotIn('id', $keep ?: [0])->delete();

                $keepTasks = [];
                foreach ($st['tasks'] ?? [] as $k => $td) {
                    $t = !empty($td['id']) ? JobMasterActivityTask::where('activity_id', $a->id)->find((int) $td['id']) : null;
                    $t = $t ?: new JobMasterActivityTask(['activity_id' => $a->id, 'store_id' => $sid, 'user_id' => $uid]);
                    $t->fill(['task_name' => trim($td['name']), 'sequence' => $k + 1, 'department_id' => $td['department_id'] ?: null, 'is_skippable' => $b($td['is_skippable'] ?? 0),
                        'allow_without_complete' => $b($td['allow_without_complete'] ?? 0), 'active' => $b($td['active'] ?? 1)])->save();
                    $keepTasks[] = $t->id;
                    $link = ['job_id' => $job->id, 'activity_id' => $a->id, 'task_id' => $t->id, 'store_id' => $sid, 'user_id' => $uid];
                    $sync = function ($cls, array $rows, callable $vals) use ($t, $link) {
                        $keep = [];
                        foreach ($rows as $n => $r) {
                            $vals2 = $vals($r); if ($vals2 === null) continue;
                            $m = !empty($r['id']) ? $cls::where('task_id', $t->id)->find((int) $r['id']) : null;
                            $m = $m ?: new $cls($link);
                            $m->fill($vals2 + ['sequence' => $n + 1, 'active' => 1, 'job_id' => $link['job_id'], 'activity_id' => $link['activity_id']])->save(); $keep[] = $m->id;
                        }
                        $cls::where('task_id', $t->id)->whereNotIn('id', $keep ?: [0])->delete();
                    };
                    $sync(JobTaskSubtask::class, $td['subtasks'] ?? [], fn ($r) => trim((string) ($r['name'] ?? '')) === '' ? null : ['name' => trim($r['name'])]);
                    $sync(JobTaskChecklist::class, $td['checklists'] ?? [], fn ($r) => trim((string) ($r['name'] ?? '')) === '' ? null : ['name' => trim($r['name']), 'validity_required' => $b($r['validity_required'] ?? 0)]);
                    $sync(JobMasterTaskForm::class, $td['forms'] ?? [], function ($r) use ($b) {
                        if (trim((string) ($r['field_name'] ?? '')) === '') return null;
                        $opts = array_values(array_filter(array_map('trim', explode(',', (string) ($r['options'] ?? ''))), 'strlen'));
                        return ['field_name' => trim($r['field_name']), 'field_type' => in_array($r['field_type'] ?? '', ['text', 'number', 'date', 'select', 'textarea'], true) ? $r['field_type'] : 'text',
                            'options' => $opts ? json_encode($opts) : null, 'required' => $b($r['required'] ?? 0), 'alert_required' => $b($r['alert_required'] ?? 0),
                            'alert_value' => ($r['alert_value'] ?? '') !== '' ? $r['alert_value'] : null];
                    });
                    $sync(JobTaskReport::class, $td['reports'] ?? [], fn ($r) => empty($r['report_id']) ? null : ['report_id' => (int) $r['report_id']]);
                }
                $gone = JobMasterActivityTask::where('activity_id', $a->id)->whereNotIn('id', $keepTasks ?: [0])->get();
                foreach ($gone as $g) { foreach ([JobTaskSubtask::class, JobTaskChecklist::class, JobMasterTaskForm::class, JobTaskReport::class] as $cls) $cls::where('task_id', $g->id)->delete(); $g->delete(); }
            }
            foreach (JobActivityMaster::where('job_id', $job->id)->whereNotIn('id', $keepActs ?: [0])->get() as $g) {
                JobActivityDocsMaster::where('activity_id', $g->id)->delete();
                foreach (JobMasterActivityTask::where('activity_id', $g->id)->get() as $t) { foreach ([JobTaskSubtask::class, JobTaskChecklist::class, JobMasterTaskForm::class, JobTaskReport::class] as $cls) $cls::where('task_id', $t->id)->delete(); $t->delete(); }
                $g->delete();
            }
            return $job;
        });
        session()->flash('success', 'Saved "' . $job->name . '".');
        return response()->json(['ok' => true, 'url' => route('job-master.show', $job->id)]);
    }

    public function classes()
    {
        $sid = $this->sid();
        $classes = ClassMaster::where('store_id', $sid)->get()
            ->sortBy(fn ($c) => self::classNo($c->name) ? sprintf('%05d', self::classNo($c->name)) : 'z' . mb_strtolower($c->name))->values();
        $ids = $classes->pluck('id')->all() ?: [0];
        $tm = DB::table('trademarks')->where('store_id', $sid)->whereIn('class_id', $ids)->whereNull('deleted_at')->groupBy('class_id')->selectRaw('class_id, COUNT(*) n')->pluck('n', 'class_id');
        $jobs = DB::table('jobs')->where('store_id', $sid)->whereIn('class_id', $ids)->whereNull('deleted_at')->groupBy('class_id')->selectRaw('class_id, COUNT(*) n')->pluck('n', 'class_id');
        $have = $classes->map(fn ($c) => self::classNo($c->name))->filter()->all();
        $missing = count(array_diff(array_keys(self::NICE), $have));
        return view('class-master.index', compact('classes', 'tm', 'jobs', 'missing'));
    }

    /** add the Nice classes 1-45 this company does not have yet (by number); existing ones are left as they are */
    public function loadNice()
    {
        $sid = $this->sid();
        $have = ClassMaster::where('store_id', $sid)->pluck('name')->map(fn ($n) => self::classNo($n))->filter()->all();
        $add = 0;
        foreach (self::NICE as $no => $desc) {
            if (in_array($no, $have, true)) continue;
            ClassMaster::create(['store_id' => $sid, 'user_id' => Auth::id(), 'name' => (string) $no, 'description' => $desc]);
            $add++;
        }
        return redirect()->route('class-master.index')->with('success', $add ? $add . ' class(es) added. Goods (1–34) and services (35–45).' : 'All 45 classes are already there.');
    }

    public function groups()
    {
        $sid = $this->sid();
        $groups = \App\Models\ActivityGroup::where('store_id', $sid)->orderBy('name')->get();
        $use = DB::table('job_activity_master as am')->join('job_master as jm', 'jm.id', '=', 'am.job_id')
            ->where('am.store_id', $sid)->whereIn('am.group_id', $groups->pluck('id')->all() ?: [0])->whereNull('am.deleted_at')->whereNull('jm.deleted_at')
            ->groupBy('am.group_id')->selectRaw('am.group_id, COUNT(*) n, COUNT(DISTINCT am.job_id) types, GROUP_CONCAT(DISTINCT jm.name ORDER BY jm.name SEPARATOR \'|\') names')
            ->get()->keyBy('group_id');
        return view('activity-groups.index', compact('groups', 'use'));
    }

    private function dec(): int
    {
        return (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
    }
}
