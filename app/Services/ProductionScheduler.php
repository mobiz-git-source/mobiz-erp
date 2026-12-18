<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (2026-12-12) The production planner behind Production > Production Plan.
 *
 * Every open production order (not closed, not fully produced) is placed on the days and lines of its production
 * location:
 *   - capacity: each location has N lines running side by side (production_plan_lines, default 1) on its working
 *     days (default Monday to Saturday); one line does one "line-day" a day;
 *   - how long an order takes: what is left to produce ÷ how much of that product the location makes in a day
 *     (production_plan_rates when set, otherwise learned from the last 120 days of productions: the median day;
 *     with nothing known an order takes one day);
 *   - order of work: urgent, then high, then normal; orders already started first; then the earliest needed-by
 *     date (plan_due, else the sales order's delivery date); orders moved by hand (plan_locked) stay on their day;
 *   - clubbing: other orders of the same product at the same location needed within a week run right after, on
 *     the same line, as one batch (one set-up / changeover instead of several).
 * The result can be previewed (what would move) and then saved (plan_date, plan_end, plan_line, plan_batch).
 */
class ProductionScheduler
{
    public const PRIORITY = [0 => 'Normal', 1 => 'High', 2 => 'Urgent'];
    public const CLUB_WINDOW_DAYS = 7;
    public const HISTORY_DAYS = 120;

    private int $storeId;
    private string $today;

    public function __construct(int $storeId, ?string $today = null)
    {
        $this->storeId = $storeId;
        $this->today = $today ?: now()->toDateString();
    }

    /** SQL 68 has been run (the plan columns and tables exist) */
    public static function ready(): bool
    {
        return (bool) Cache::remember('production_planner_ready', 600, fn () =>
            Schema::hasColumn('production_order_master', 'plan_priority')
            && Schema::hasTable('production_plan_rates') && Schema::hasTable('production_plan_lines') ? 1 : 0);
    }

    public function today(): string
    {
        return $this->today;
    }

    /* ─────────────────────────────────────────────── data */

    /** open production orders of the company with what the planner needs */
    public function openOrders(): Collection
    {
        $ready = self::ready();
        $cols = ['o.id', 'o.invoice_no', 'o.in_date', 'o.product_id', 'o.unit', 'o.quantity', 'o.produced_qty', 'o.production_store',
            'p.name as product', 'u.name as unit_name', 'w.name as location'];
        if ($ready) {
            array_push($cols, 'o.plan_date', 'o.plan_end', 'o.plan_line', 'o.plan_priority', 'o.plan_due', 'o.plan_locked', 'o.plan_batch', 'o.plan_note');
            if (self::logReady()) array_push($cols, 'o.plan_first_start', 'o.plan_first_end');
        }
        $rows = DB::table('production_order_master as o')
            ->leftJoin('products as p', 'p.id', '=', 'o.product_id')
            ->leftJoin('units as u', 'u.id', '=', 'o.unit')
            ->leftJoin('warehouse as w', 'w.id', '=', 'o.production_store')
            ->where('o.store_id', $this->storeId)->whereNull('o.deleted_at')
            ->where('o.close_status', 0)
            ->whereRaw('COALESCE(o.quantity, 0) > 0')
            ->whereRaw('COALESCE(o.produced_qty, 0) < o.quantity')
            ->orderBy('o.id')->limit(1500)
            ->get($cols);

        $links = $this->salesLinks($rows->pluck('id')->all());
        return $rows->map(function ($o) use ($ready, $links) {
            $l = $links[$o->id] ?? null;
            $qty = (float) $o->quantity;
            $done = (float) $o->produced_qty;
            return (object) [
                'id' => (int) $o->id, 'no' => $o->invoice_no, 'created' => $o->in_date ? substr((string) $o->in_date, 0, 10) : null,
                'product_id' => (int) $o->product_id, 'product' => html_entity_decode((string) $o->product, ENT_QUOTES | ENT_HTML5),
                'unit_id' => (int) $o->unit, 'unit' => $o->unit_name, 'qty' => $qty, 'produced' => $done, 'remaining' => max(0, $qty - $done),
                'loc' => (int) $o->production_store, 'loc_name' => $o->location ?: 'No location',
                'priority' => $ready ? (int) $o->plan_priority : 0,
                'due_set' => $ready && $o->plan_due ? substr((string) $o->plan_due, 0, 10) : null,
                'so_due' => $l['due'] ?? null,
                'locked' => $ready ? (bool) $o->plan_locked : false,
                'old_start' => $ready && $o->plan_date ? substr((string) $o->plan_date, 0, 10) : null,
                'old_end' => $ready && $o->plan_end ? substr((string) $o->plan_end, 0, 10) : null,
                'old_line' => $ready ? (int) $o->plan_line : 0,
                'old_batch' => $ready ? $o->plan_batch : null,
                'first_start' => isset($o->plan_first_start) && $o->plan_first_start ? substr((string) $o->plan_first_start, 0, 10) : null,
                'first_end' => isset($o->plan_first_end) && $o->plan_first_end ? substr((string) $o->plan_first_end, 0, 10) : null,
                'note' => $ready ? (string) $o->plan_note : '',
                'customers' => $l['customers'] ?? '', 'sos' => $l['sos'] ?? '',
            ];
        });
    }

    /**
     * sales orders behind each production order: numbers, customers, earliest delivery date. A plan line points at
     * its order by production_order_items.production_order_id (SQL 68) and the order at its first plan line by
     * production_order_master.production_plan_item_id (older orders): both are used.
     */
    private function salesLinks(array $ids): array
    {
        if (!$ids || !Schema::hasTable('production_order_items')) return [];
        $dueCols = array_values(array_filter(['scheduled_date', 'schedule_date'], fn ($c) => self::hasCol('goods_out_order', $c)));
        $hasLink = self::hasCol('production_order_items', 'production_order_id');
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $pairs = [];   // plan line id => order id
            foreach (DB::table('production_order_master')->whereIn('id', $chunk)->whereNotNull('production_plan_item_id')->get(['id', 'production_plan_item_id']) as $r) {
                $pairs[(int) $r->production_plan_item_id] = (int) $r->id;
            }
            if ($hasLink) {
                foreach (DB::table('production_order_items')->whereIn('production_order_id', $chunk)->where('store_id', $this->storeId)->get(['id', 'production_order_id']) as $r) {
                    $pairs[(int) $r->id] = (int) $r->production_order_id;
                }
            }
            if (!$pairs) continue;
            $sel = array_merge(['i.id', 'g.invoice_no', 'g.id as gid', 'c.name as customer'], array_map(fn ($c) => "g.$c", $dueCols));
            $rows = DB::table('production_order_items as i')
                ->join('goods_out_order_detail as d', 'd.id', '=', 'i.goods_out_order_detail_id')
                ->join('goods_out_order as g', 'g.id', '=', 'd.goods_out_id')
                ->leftJoin('customers as c', 'c.id', '=', 'g.customer_id')
                ->whereIn('i.id', array_keys($pairs))->where('i.store_id', $this->storeId)
                ->get($sel);
            $agg = [];
            foreach ($rows as $r) {
                $oid = $pairs[(int) $r->id] ?? null;
                if (!$oid) continue;
                $due = null;
                foreach ($dueCols as $c) if (!empty($r->$c)) { $due = substr((string) $r->$c, 0, 10); break; }
                $agg[$oid]['sos'][$r->gid] = $r->invoice_no;
                if ($r->customer) $agg[$oid]['customers'][$r->customer] = true;
                if ($due && (!isset($agg[$oid]['due']) || $due < $agg[$oid]['due'])) $agg[$oid]['due'] = $due;
            }
            foreach ($agg as $oid => $a) {
                ksort($a['sos']);
                $cust = array_keys($a['customers'] ?? []);
                sort($cust);
                $out[$oid] = ['due' => $a['due'] ?? null, 'sos' => implode(', ', array_unique($a['sos'])),
                    'customers' => html_entity_decode(implode(', ', $cust), ENT_QUOTES | ENT_HTML5)];
            }
        }
        return $out;
    }

    private static function hasCol(string $t, string $c): bool
    {
        return (bool) Cache::remember("schema_has_{$t}_{$c}", 3600, fn () => Schema::hasColumn($t, $c) ? 1 : 0);
    }

    /** production locations with their lines and working days */
    public function locations(): array
    {
        $locs = DB::table('warehouse')->where('store_id', $this->storeId)->whereNull('deleted_at')
            ->where('location', 'Production')->orderBy('name')->get(['id', 'name']);
        $cfg = self::ready()
            ? DB::table('production_plan_lines')->where('store_id', $this->storeId)->get()->keyBy('production_store') : collect();
        $out = [];
        foreach ($locs as $l) {
            $c = $cfg[$l->id] ?? null;
            $out[(int) $l->id] = ['id' => (int) $l->id, 'name' => $l->name, 'lines' => max(1, (int) ($c->line_count ?? 1)),
                'days' => self::parseDays($c->work_days ?? '1,2,3,4,5,6'), 'set' => (bool) $c];
        }
        return $out;
    }

    public static function parseDays(?string $s): array
    {
        $d = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $s)), fn ($x) => $x >= 1 && $x <= 7)));
        sort($d);
        return $d ?: [1, 2, 3, 4, 5, 6];
    }

    /**
     * day output per product and location: ['pid|loc' => ['per_day' => x, 'src' => 'set'|'history'|'none']]
     */
    public function rates(Collection $orders): array
    {
        $pids = $orders->pluck('product_id')->unique()->values()->all();
        if (!$pids) return [];
        $set = [];
        if (self::ready()) {
            foreach (DB::table('production_plan_rates')->where('store_id', $this->storeId)->whereIn('product_id', $pids)->get() as $r) {
                $set[$r->product_id . '|' . (int) $r->production_store] = (float) $r->per_day;
            }
        }
        // past productions: total per day, per product / location / unit
        $since = Carbon::parse($this->today)->subDays(self::HISTORY_DAYS)->toDateString();
        $days = [];
        foreach (array_chunk($pids, 500) as $chunk) {
            $rows = DB::table('production_master')
                ->where('store_id', $this->storeId)->whereNull('deleted_at')->whereIn('product_id', $chunk)
                ->where('in_date', '>=', $since)
                ->groupBy('product_id', 'production_store', 'unit', 'in_date')
                ->selectRaw('product_id, production_store, unit, in_date, SUM(quantity) AS q')
                ->get();
            foreach ($rows as $r) {
                if ((float) $r->q <= 0) continue;
                $days[$r->product_id . '|' . (int) $r->production_store . '|' . (int) $r->unit][] = (float) $r->q;
                $days[$r->product_id . '|0|' . (int) $r->unit][] = (float) $r->q;
            }
        }
        $median = function (array $v) {
            sort($v);
            $n = count($v);
            return $n ? ($n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2) : 0;
        };
        $out = [];
        foreach ($orders as $o) {
            $k = $o->product_id . '|' . $o->loc;
            if (isset($out[$k])) continue;
            if (($set[$k] ?? 0) > 0) {
                $out[$k] = ['per_day' => $set[$k], 'src' => 'set'];
            } elseif (($set[$o->product_id . '|0'] ?? 0) > 0) {
                $out[$k] = ['per_day' => $set[$o->product_id . '|0'], 'src' => 'set'];
            } elseif (count($days[$k . '|' . $o->unit_id] ?? []) >= 2) {
                $out[$k] = ['per_day' => $median($days[$k . '|' . $o->unit_id]), 'src' => 'history', 'n' => count($days[$k . '|' . $o->unit_id])];
            } elseif (count($days[$o->product_id . '|0|' . $o->unit_id] ?? []) >= 2) {
                $v = $days[$o->product_id . '|0|' . $o->unit_id];
                $out[$k] = ['per_day' => $median($v), 'src' => 'history', 'n' => count($v)];
            } else {
                $out[$k] = ['per_day' => 0, 'src' => 'none'];
            }
        }
        return $out;
    }

    /* ─────────────────────────────────────────────── planning */

    /**
     * Plan every open order.
     * $over[orderId] = ['priority' => 0..2, 'locked' => bool, 'start' => 'Y-m-d', 'due' => 'Y-m-d'|null] (what-if, not saved)
     * $club: run same-product orders together
     */
    public function plan(array $over = [], bool $club = true): array
    {
        $orders = $this->openOrders();
        foreach ($orders as $o) {
            if (isset($over[$o->id])) {
                $v = $over[$o->id];
                if (array_key_exists('priority', $v)) $o->priority = max(0, min(2, (int) $v['priority']));
                if (array_key_exists('locked', $v)) $o->locked = (bool) $v['locked'];
                if (array_key_exists('start', $v) && $v['start']) $o->old_start = $v['start'];
                if (array_key_exists('due', $v)) $o->due_set = $v['due'] ?: null;
            }
            $o->due = $o->due_set ?: $o->so_due;
        }
        $locs = $this->locations();
        $rates = $this->rates($orders);
        $load = [];        // [loc][line][date] => used part of the day
        $placed = [];

        foreach ($orders->groupBy('loc') as $locId => $list) {
            $cfg = $locs[$locId] ?? ['id' => $locId, 'name' => $list->first()->loc_name, 'lines' => 1, 'days' => [1, 2, 3, 4, 5, 6], 'set' => false];
            $locs[$locId] = $cfg;
            $L = $cfg['lines'];
            for ($i = 1; $i <= $L; $i++) $load[$locId][$i] = [];

            foreach ($list as $o) {
                $r = $rates[$o->product_id . '|' . $o->loc] ?? ['per_day' => 0, 'src' => 'none'];
                $o->rate = $r['per_day'];
                $o->rate_src = $r['src'];
                $o->days = $r['per_day'] > 0 ? $o->remaining / $r['per_day'] : 1.0;
                if ($o->days <= 0) $o->days = 0.05;
            }

            // 1. kept on their day
            $locked = $list->filter(fn ($o) => $o->locked && $o->old_start)->sortBy('old_start');
            foreach ($locked as $o) {
                $from = max($o->old_start, $this->today);
                $line = $this->leastLoadedLine($load[$locId], $from);
                $placed[$o->id] = $this->place($load[$locId][$line], $o, $from, $cfg['days']) + ['line' => $line, 'batch' => null];
            }

            // 2. the rest, most needed first
            $queue = $list->reject(fn ($o) => $o->locked && $o->old_start)->sort(function ($a, $b) {
                return [-$a->priority, $a->produced > 0 ? 0 : 1, $a->due ?? '9999-12-31', $a->id]
                   <=> [-$b->priority, $b->produced > 0 ? 0 : 1, $b->due ?? '9999-12-31', $b->id];
            })->values()->all();

            while ($queue) {
                $o = array_shift($queue);
                $group = [$o];
                if ($club) {
                    // a lower-priority order of the same item joins only if that does not hold back a more urgent
                    // order of another item
                    // (or an order of another item that is already in production)
                    $otherTop = [-1, 0];
                    foreach ($queue as $y) {
                        if ($y->product_id !== $o->product_id || $y->unit_id !== $o->unit_id) $otherTop = max($otherTop, [$y->priority, $y->produced > 0 ? 1 : 0]);
                    }
                    foreach ($queue as $k => $y) {
                        if ($y->product_id !== $o->product_id || $y->unit_id !== $o->unit_id || $y->priority > $o->priority) continue;
                        if ($y->priority < $o->priority && [$y->priority, $y->produced > 0 ? 1 : 0] < $otherTop) continue;
                        if ($o->due && $y->due && abs(Carbon::parse($o->due)->diffInDays(Carbon::parse($y->due), false)) > self::CLUB_WINDOW_DAYS) continue;
                        $group[] = $y;
                        unset($queue[$k]);
                    }
                    $queue = array_values($queue);
                }
                $line = $this->earliestLine($load[$locId], $cfg['days']);
                $batch = count($group) > 1 ? 'B' . $o->id : null;
                $from = $this->today;
                foreach ($group as $g) {
                    $p = $this->place($load[$locId][$line], $g, $from, $cfg['days']);
                    $placed[$g->id] = $p + ['line' => $line, 'batch' => $batch];
                    $from = $p['end'];   // the next of the batch continues on the same line
                }
            }
        }

        $out = [];
        foreach ($orders as $o) {
            $p = $placed[$o->id] ?? ['start' => $this->today, 'end' => $this->today, 'line' => 1, 'batch' => null];
            $out[$o->id] = [
                'id' => $o->id, 'no' => $o->no, 'product_id' => $o->product_id, 'product' => $o->product, 'unit' => $o->unit,
                'qty' => round($o->qty, 3), 'produced' => round($o->produced, 3), 'remaining' => round($o->remaining, 3),
                'loc' => $o->loc, 'loc_name' => $o->loc_name, 'priority' => $o->priority, 'locked' => $o->locked,
                'due' => $o->due, 'due_src' => $o->due_set ? 'set' : ($o->so_due ? 'sales order' : null),
                'start' => $p['start'], 'end' => $p['end'], 'line' => $p['line'], 'batch' => $p['batch'],
                'days' => round($o->days, 2), 'rate' => round($o->rate, 3), 'rate_src' => $o->rate_src,
                'late' => $o->due && $p['end'] > $o->due, 'late_days' => $o->due && $p['end'] > $o->due ? $this->workGap($o->due, $p['end'], $locs[$o->loc]['days'] ?? [1, 2, 3, 4, 5, 6]) : 0,
                'started' => $o->produced > 0, 'note' => $o->note, 'customers' => $o->customers, 'sos' => $o->sos, 'created' => $o->created,
                'old_start' => $o->old_start, 'old_end' => $o->old_end,
                // slip against the first plan (working days later than first planned to finish)
                'first_start' => $o->first_start ?? null, 'first_end' => $o->first_end ?? null,
                'slip_days' => !empty($o->first_end) && $p['end'] > $o->first_end ? $this->workGap($o->first_end, $p['end'], $locs[$o->loc]['days'] ?? [1, 2, 3, 4, 5, 6]) : 0,
            ];
        }
        return ['orders' => $out, 'load' => $load, 'locations' => $locs, 'today' => $this->today];
    }

    /** consume line-days from $from on; returns start and end day */
    private function place(array &$lineLoad, $o, string $from, array $workDays): array
    {
        $need = max(0.05, (float) $o->days);
        $d = Carbon::parse($from);
        $start = null;
        $end = $from;
        for ($guard = 0; $need > 0.0001 && $guard < 800; $guard++, $d->addDay()) {
            if (!in_array($d->isoWeekday(), $workDays, true)) continue;
            $k = $d->toDateString();
            $free = 1 - ($lineLoad[$k] ?? 0);
            if ($free <= 0.0001) continue;
            $take = min($free, $need);
            $lineLoad[$k] = ($lineLoad[$k] ?? 0) + $take;
            $need -= $take;
            $start ??= $k;
            $end = $k;
        }
        return ['start' => $start ?? $from, 'end' => $end];
    }

    private function leastLoadedLine(array $lines, string $day): int
    {
        $best = 1;
        $min = INF;
        foreach ($lines as $i => $l) {
            if (($l[$day] ?? 0) < $min) { $min = $l[$day] ?? 0; $best = $i; }
        }
        return $best;
    }

    /** the line that is free soonest (then: least booked) */
    private function earliestLine(array $lines, array $workDays): int
    {
        $best = 1;
        $bestKey = null;
        foreach ($lines as $i => $l) {
            $d = Carbon::parse($this->today);
            for ($g = 0; $g < 800; $g++, $d->addDay()) {
                if (!in_array($d->isoWeekday(), $workDays, true)) continue;
                if (($l[$d->toDateString()] ?? 0) < 0.9999) break;
            }
            $key = [$d->toDateString(), array_sum($l)];
            if ($bestKey === null || $key < $bestKey) { $bestKey = $key; $best = $i; }
        }
        return $best;
    }

    /** working days from $a to $b (b after a) */
    private function workGap(string $a, string $b, array $workDays): int
    {
        $n = 0;
        $d = Carbon::parse($a)->addDay();
        $e = Carbon::parse($b);
        for ($g = 0; $d->lte($e) && $g < 800; $g++, $d->addDay()) {
            if (in_array($d->isoWeekday(), $workDays, true)) $n++;
        }
        return max(1, $n);
    }

    /** booked part of each working day per location (0..1, can pass 1 when orders were kept on a full day) */
    public static function utilization(array $plan, string $from, string $to): array
    {
        $out = [];
        foreach ($plan['locations'] as $locId => $cfg) {
            $d = Carbon::parse($from);
            $e = Carbon::parse($to);
            for ($g = 0; $d->lte($e) && $g < 400; $g++, $d->addDay()) {
                $k = $d->toDateString();
                if (!in_array($d->isoWeekday(), $cfg['days'], true)) { $out[$locId][$k] = null; continue; }
                $sum = 0;
                foreach ($plan['load'][$locId] ?? [] as $line) $sum += $line[$k] ?? 0;
                $out[$locId][$k] = round($sum / max(1, $cfg['lines']), 3);
            }
        }
        return $out;
    }

    /** SQL 116 has been run: schedule history (production_plan_log) and the first plan of each order */
    public static function logReady(): bool
    {
        return (bool) Cache::remember('production_plan_log_ready', 600, fn () =>
            Schema::hasTable('production_plan_log') && Schema::hasColumn('production_order_master', 'plan_first_start') ? 1 : 0);
    }

    public const LOG_REASONS = [
        'planned' => 'Planned from the sales order', 'manual' => 'Changed on the planner', 'knock_on' => 'Moved by another order',
        'not_started' => 'Not started on its day', 'settings' => 'Lines or working days changed', 'replan' => 'Plan made again',
    ];

    /**
     * Save the plan (start, end, line, batch) of every open order; returns what moved.
     * (2026-12-18) with SQL 116 every change is also written to production_plan_log: first scheduled, each move (with
     * why: the order itself was changed, another order pushed it, it was not started on its day, settings), when the
     * plan starts to finish after the needed-by day and when it is back on time. The first saved start / end of an
     * order is kept (plan_first_start / plan_first_end) to show the slip against the first plan.
     * $why = ['reason' => manual|planned|settings|replan, 'focus' => order id the user changed, 'note' => text]
     */
    public function save(array $plan, array $why = []): array
    {
        $moved = [];
        $log = self::logReady();
        $reason = $why['reason'] ?? 'replan';
        $focus = (int) ($why['focus'] ?? 0);
        $user = function_exists('auth') && auth()->check() ? (int) auth()->id() : null;
        $now = now();
        DB::transaction(function () use ($plan, &$moved, $log, $reason, $focus, $user, $now, $why) {
            $rows = [];
            $add = function ($o, string $kind, string $r, array $x = []) use (&$rows, $user, $now, $why, $focus) {
                $rows[] = ['store_id' => $this->storeId, 'production_order_id' => $o['id'], 'kind' => $kind, 'reason' => $r,
                    'start_from' => $x['start_from'] ?? null, 'start_to' => $x['start_to'] ?? null, 'end_from' => $x['end_from'] ?? null, 'end_to' => $x['end_to'] ?? null,
                    'due' => $o['due'] ?: null, 'note' => $o['id'] === $focus && !empty($why['note']) ? mb_substr((string) $why['note'], 0, 255) : null,
                    'user_id' => $user, 'created_at' => $now];
            };
            foreach ($plan['orders'] as $o) {
                // the order the user changed: its day was already written before the plan was made, so its own
                // earlier plan comes with $why['before']
                if ($o['id'] === $focus && !empty($why['before'])) {
                    $o['old_start'] = $why['before']['start'] ?? $o['old_start'];
                    $o['old_end'] = $why['before']['end'] ?? $o['old_end'];
                }
                $startMoved = $o['old_start'] && $o['old_start'] !== $o['start'];
                $endMoved = $o['old_end'] && $o['old_end'] !== $o['end'];
                if ($startMoved) {
                    $moved[] = ['id' => $o['id'], 'no' => $o['no'], 'product' => $o['product'], 'from' => $o['old_start'], 'to' => $o['start']];
                }
                $set = ['plan_date' => $o['start'], 'plan_end' => $o['end'], 'plan_line' => $o['line'], 'plan_batch' => $o['batch']];
                if ($log) {
                    // new on the schedule: no first plan yet (an order pinned when it was made already has a plan_date)
                    $isNew = !$o['first_start'];
                    if ($isNew) {
                        $add($o, 'scheduled', $reason === 'planned' ? 'planned' : $reason, ['start_to' => $o['start'], 'end_to' => $o['end']]);
                    } elseif (($startMoved || $endMoved) && $o['old_start']) {
                        // why it moved: the order the user changed, else one not started on its (past) day, else pushed by others
                        $r = $o['id'] === $focus ? 'manual'
                            : (!$o['started'] && $o['old_start'] < $this->today ? 'not_started'
                            : ($focus || $reason === 'planned' ? 'knock_on' : $reason));
                        $add($o, 'moved', $r, ['start_from' => $o['old_start'], 'start_to' => $o['start'], 'end_from' => $o['old_end'], 'end_to' => $o['end']]);
                    }
                    $wasLate = $o['old_end'] && $o['due'] && $o['old_end'] > $o['due'];
                    $lr = $o['id'] === $focus ? 'manual' : (!$o['started'] && $o['old_start'] && $o['old_start'] < $this->today ? 'not_started' : ($focus ? 'knock_on' : $reason));
                    if ($isNew) { if ($o['late']) $add($o, 'late', $reason === 'planned' ? 'planned' : $reason, ['end_to' => $o['end']]); }
                    elseif ($o['late'] && !$wasLate) $add($o, 'late', $lr, ['end_from' => $o['old_end'], 'end_to' => $o['end']]);
                    elseif ($wasLate && !$o['late']) $add($o, 'on_time', $lr, ['end_from' => $o['old_end'], 'end_to' => $o['end']]);
                }
                $q = DB::table('production_order_master')->where('id', $o['id'])->where('store_id', $this->storeId);
                $q->update($set);
                if ($log) {   // the first plan stays as it was
                    DB::table('production_order_master')->where('id', $o['id'])->whereNull('plan_first_start')
                        ->update(['plan_first_start' => $o['start'], 'plan_first_end' => $o['end']]);
                }
            }
            foreach (array_chunk($rows, 500) as $chunk) DB::table('production_plan_log')->insert($chunk);
        });
        return $moved;
    }

    /** schedule history of some orders: [orderId => [rows newest first]] */
    public function history(array $ids, int $per = 30): array
    {
        if (!$ids || !self::logReady()) return [];
        $out = [];
        $rows = DB::table('production_plan_log as l')->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->where('l.store_id', $this->storeId)->whereIn('l.production_order_id', $ids)
            ->orderByDesc('l.id')->limit(5000)->get(['l.*', 'u.name as user_name']);
        foreach ($rows as $r) {
            if (count($out[$r->production_order_id] ?? []) >= $per) continue;
            $out[$r->production_order_id][] = ['kind' => $r->kind, 'reason' => $r->reason, 'reason_text' => self::LOG_REASONS[$r->reason] ?? $r->reason,
                'start_from' => $r->start_from, 'start_to' => $r->start_to, 'end_from' => $r->end_from, 'end_to' => $r->end_to, 'due' => $r->due,
                'note' => $r->note, 'by' => $r->user_name, 'at' => substr((string) $r->created_at, 0, 16)];
        }
        return $out;
    }

    /** what a new plan changes against the saved one */
    public static function changes(array $plan): array
    {
        $out = [];
        foreach ($plan['orders'] as $o) {
            if (!$o['old_start']) {
                $out[] = ['id' => $o['id'], 'no' => $o['no'], 'product' => $o['product'], 'from' => null, 'to' => $o['start'], 'kind' => 'new'];
            } elseif ($o['old_start'] !== $o['start']) {
                $out[] = ['id' => $o['id'], 'no' => $o['no'], 'product' => $o['product'], 'from' => $o['old_start'], 'to' => $o['start'],
                    'kind' => $o['start'] > $o['old_start'] ? 'later' : 'earlier'];
            }
        }
        return $out;
    }
}
