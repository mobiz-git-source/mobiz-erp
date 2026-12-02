<?php

namespace App\Http\Controllers;

use App\Http\Middleware\MenuAccess;
use App\Models\SystemCounter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * (2026-11-25) GROUP COMPANY -- a company of type Group (store.is_group = 1, set in erpadmin > Stores > Group) with its
 * own login. Its member companies (company_group_members) stay complete, separate ERPs.
 *
 * The group login has the standard pages for its own books (bank, chart of accounts, journal, reports) plus:
 *   group                    dashboard: every bank of the group company and the members, funds out with each company
 *   group/setup              the inter-company account each company uses with each other company (+ bank charges account)
 *   group/transfers          fund transfers: allocation (group -> company), return (company -> group),
 *                            re-allocation (company -> company). Every transfer waits for approval by a second group
 *                            user (menu "Approve fund transfers"), then posts in BOTH companies' books in one step
 *   group/balances           who owes whom (inter-company current accounts) at a date, with mismatches flagged
 *
 * Entries: sender  Dr inter-company account (with the receiver) / Cr bank  (+ Dr bank charges / Cr bank)
 *          receiver Dr bank / Cr inter-company account (with the sender)
 * All amounts are booked in the company currency (base_amount); each side keeps its bank currency, rate and amount.
 * Cancel = reversing entries in both companies on the cancel date; nothing is deleted.
 * Not purchase settlements: no invoice, outstanding or ageing is touched.
 */
class GroupController extends Controller
{
    public const TYPES = ['allocation' => 'Allocation', 'return' => 'Return', 'reallocation' => 'Re-allocation'];
    public const STATUSES = ['pending' => 'Waiting for approval', 'posted' => 'Posted', 'rejected' => 'Rejected', 'withdrawn' => 'Withdrawn', 'cancelled' => 'Cancelled'];
    private const TXN = 'Inter-company Transfer';
    private const TXN_CANCEL = 'Inter-company Transfer Cancel';

    // ------------------------------------------------------------------ basics

    /** The signed-in group company; any other login gets a clear message. */
    protected function group(): object
    {
        $u = Auth::user();
        $s = $u ? DB::table('store')->where('id', $u->store_id)->first() : null;
        if (!$s || !Schema::hasTable('company_group_members') || !Schema::hasColumn('store', 'is_group')) {
            abort(403, 'The group pages are not set up yet (run group_company_v1.sql).');
        }
        if (!(int) $s->is_group) {
            abort(403, 'These pages are for the group login. Sign in with the group company\'s username to use them.');
        }
        return $s;
    }

    /** Group first, then its members: [id => store row] */
    protected function companies(object $g): Collection
    {
        $ids = DB::table('company_group_members')->where('group_store_id', $g->id)->pluck('member_store_id')->all();
        $rows = DB::table('store')->whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'logo', 'currency'])->keyBy('id');
        return collect([$g->id => (object) ['id' => $g->id, 'name' => $g->name, 'logo' => $g->logo, 'currency' => $g->currency]])->union($rows);
    }

    protected function dec(int $storeId): int
    {
        $d = DB::table('currency')->where('store_id', $storeId)->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals');
        return $d === null ? 2 : (int) $d;
    }

    /** Banks of these companies with their balance (sum of their GL) */
    protected function banks(array $storeIds): Collection
    {
        $q = DB::table('bank_master')->whereIn('store_id', $storeIds);
        if (Schema::hasColumn('bank_master', 'deleted_at')) $q->whereNull('deleted_at');
        $banks = $q->orderBy('bank_name')->get(['id', 'store_id', 'bank_name', 'account_no', 'currency', 'type', 'gl']);
        $gls = $banks->pluck('gl')->filter()->unique()->values()->all();
        $bal = $gls ? DB::table('account_transactions')->whereIn('store_id', $storeIds)->whereIn('account_id', $gls)->whereNull('deleted_at')
            ->groupBy('store_id', 'account_id')->selectRaw('store_id, account_id, COALESCE(SUM(COALESCE(dr,0) - COALESCE(cr,0)),0) AS b')->get()
            ->mapWithKeys(fn ($r) => [$r->store_id . '_' . $r->account_id => (float) $r->b]) : collect();
        foreach ($banks as $b) $b->balance = (float) ($bal[$b->store_id . '_' . $b->gl] ?? 0);
        return $banks;
    }

    /** inter-company account of $store with $other (0 = the bank charges account of $store) */
    protected function icAccounts(int $gid): Collection
    {
        return DB::table('ic_accounts')->where('group_store_id', $gid)->get()->keyBy(fn ($r) => $r->store_id . '_' . $r->counterparty_store_id);
    }

    private function canApprove(): bool
    {
        return (int) (Auth::user()->is_shop_admin ?? 0) === 1 || MenuAccess::can('group/transfers-approve');
    }

    /** balance (dr - cr) of each inter-company account up to a date: [store_cp => amount] */
    protected function icBalances(int $gid, ?string $asOf = null): array
    {
        $out = [];
        foreach ($this->icAccounts($gid) as $k => $a) {
            if ((int) $a->counterparty_store_id === 0) continue;
            $q = DB::table('account_transactions')->where('store_id', $a->store_id)->where('account_id', $a->account_id)->whereNull('deleted_at');
            if ($asOf) $q->where('in_date', '<=', $asOf);
            $out[$k] = (float) $q->selectRaw('COALESCE(SUM(COALESCE(dr,0) - COALESCE(cr,0)),0) AS b')->value('b');
        }
        return $out;
    }

    // ------------------------------------------------------------------ dashboard

    public function dashboard()
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $banks = $this->banks($cos->keys()->all());
        $ic = $this->icBalances($g->id);
        $out = [];   // funds out with each member (the group's account with that member)
        foreach ($cos as $id => $c) if ($id != $g->id) $out[$id] = $ic[$g->id . '_' . $id] ?? 0.0;
        $recent = DB::table('ic_transfers')->where('group_store_id', $g->id)->orderByDesc('id')->limit(8)->get();
        return view('group.dashboard', [
            'g' => $g, 'cos' => $cos, 'banks' => $banks->groupBy('store_id'), 'out' => $out, 'recent' => $recent,
            'pending' => DB::table('ic_transfers')->where('group_store_id', $g->id)->where('status', 'pending')->count(),
            'setupMissing' => $this->setupMissing($g, $cos), 'dec' => $this->dec($g->id),
        ]);
    }

    /** pairs of companies that have no inter-company account yet */
    private function setupMissing(object $g, Collection $cos): array
    {
        $acc = $this->icAccounts($g->id);
        $miss = [];
        foreach ($cos as $a) foreach ($cos as $b) {
            if ($a->id == $b->id) continue;
            if (!$acc->has($a->id . '_' . $b->id)) $miss[] = $a->name . ' → ' . $b->name;
        }
        return $miss;
    }

    // ------------------------------------------------------------------ setup

    public function setup()
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $ids = $cos->keys()->all();
        $heads = DB::table('account_heads')->whereIn('store_id', $ids)->whereNull('deleted_at')
            ->orderBy('Code')->get(['id', 'store_id', 'Code', 'name', 'classification', 'account_type'])->groupBy('store_id');
        return view('group.setup', ['g' => $g, 'cos' => $cos, 'heads' => $heads, 'acc' => $this->icAccounts($g->id)]);
    }

    public function setupSave(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $rows = (array) $request->input('acc', []);   // acc[store][counterparty] = ['account_id' => …, 'parent_id' => …, 'name' => …]
        $made = 0; $saved = 0; $errors = [];
        DB::beginTransaction();
        try {
            foreach ($rows as $sid => $byCp) {
                $sid = (int) $sid;
                if (!$cos->has($sid)) continue;
                foreach ((array) $byCp as $cp => $v) {
                    $cp = (int) $cp;
                    if ($cp !== 0 && (!$cos->has($cp) || $cp === $sid)) continue;
                    $accId = (int) ($v['account_id'] ?? 0);
                    $label = $cos[$sid]->name . ($cp ? ' with ' . $cos[$cp]->name : ' (bank charges)');
                    if ($accId === -1) {   // create a new posting account under the chosen group
                        $parent = DB::table('account_heads')->where('id', (int) ($v['parent_id'] ?? 0))->where('store_id', $sid)->whereNull('deleted_at')->first();
                        if (!$parent || $parent->classification !== 'Group') { $errors[] = "$label: choose the group the new account goes under."; continue; }
                        $name = trim((string) ($v['name'] ?? '')) ?: ($cp ? 'Inter-company - ' . $cos[$cp]->name : 'Bank charges');
                        $accId = $this->createAccount($sid, $parent, $name);
                        $made++;
                    }
                    if ($accId <= 0) {
                        DB::table('ic_accounts')->where(['group_store_id' => $g->id, 'store_id' => $sid, 'counterparty_store_id' => $cp])->delete();
                        continue;
                    }
                    $ok = DB::table('account_heads')->where('id', $accId)->where('store_id', $sid)->whereNull('deleted_at')->where('classification', '!=', 'Group')->exists();
                    if (!$ok) { $errors[] = "$label: the account is not a posting account of that company."; continue; }
                    DB::table('ic_accounts')->updateOrInsert(
                        ['group_store_id' => $g->id, 'store_id' => $sid, 'counterparty_store_id' => $cp],
                        ['account_id' => $accId, 'updated_by' => Auth::id(), 'updated_at' => now(), 'created_at' => now()]
                    );
                    $saved++;
                }
            }
            if ($errors) { DB::rollBack(); return back()->withInput()->with('error', implode(' ', $errors)); }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Group setup save failed', ['error' => $e->getMessage(), 'group' => $g->id]);
            return back()->withInput()->with('error', 'Not saved: ' . $e->getMessage());
        }
        return back()->with('success', "Saved ($saved account" . ($saved === 1 ? '' : 's') . ($made ? ", $made new" : '') . ').');
    }

    /** a new posting account under $parent in company $sid, with the next free code */
    private function createAccount(int $sid, object $parent, string $name): int
    {
        $exists = DB::table('account_heads')->where('store_id', $sid)->whereNull('deleted_at')->where('parent_id', $parent->id)->where('name', $name)->value('id');
        if ($exists) return (int) $exists;
        $codes = DB::table('account_heads')->where('store_id', $sid)->whereNull('deleted_at')->pluck('Code')->map(fn ($c) => (int) $c)->flip();
        $next = (int) (DB::table('account_heads')->where('store_id', $sid)->whereNull('deleted_at')->where('parent_id', $parent->id)->max(DB::raw('CAST(Code AS UNSIGNED)')) ?: ((int) $parent->Code * 100));
        do { $next++; } while ($codes->has($next));
        return (int) DB::table('account_heads')->insertGetId([
            'Code' => $next, 'name' => $name, 'account_type' => $parent->account_type, 'classification' => 'Normal', 'parent_id' => $parent->id,
            'store_id' => $sid, 'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ------------------------------------------------------------------ transfers

    public function transfers(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $q = DB::table('ic_transfers')->where('group_store_id', $g->id);
        if ($request->filled('status')) $q->where('status', $request->status);
        if ($request->filled('company')) { $c = (int) $request->company; $q->where(fn ($w) => $w->where('from_store_id', $c)->orWhere('to_store_id', $c)); }
        if ($request->filled('from')) $q->where('transfer_date', '>=', $request->from);
        if ($request->filled('to')) $q->where('transfer_date', '<=', $request->to);
        $rows = $q->orderByDesc('transfer_date')->orderByDesc('id')->limit(1000)->get();
        $banks = $this->banks($cos->keys()->all())->keyBy('id');
        $users = DB::table('users')->whereIn('id', $rows->pluck('created_by')->merge($rows->pluck('approved_by'))->filter()->unique()->all())->pluck('name', 'id');
        return view('group.transfers', ['g' => $g, 'cos' => $cos, 'rows' => $rows, 'banks' => $banks, 'users' => $users,
            'dec' => $this->dec($g->id), 'canApprove' => $this->canApprove(), 'f' => $request->only(['status', 'company', 'from', 'to'])]);
    }

    public function approveList()
    {
        return redirect()->route('group.transfers', ['status' => 'pending']);
    }

    public function create(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $link = $request->filled('link') ? DB::table('ic_transfers')->where('group_store_id', $g->id)->where('id', (int) $request->link)->first() : null;
        return view('group.transfer-form', ['g' => $g, 'cos' => $cos, 'banks' => $this->banks($cos->keys()->all()), 'dec' => $this->dec($g->id),
            'missing' => $this->setupMissing($g, $cos), 'link' => $link,
            'recentPosted' => DB::table('ic_transfers')->where('group_store_id', $g->id)->where('status', 'posted')->orderByDesc('id')->limit(200)->get(['id', 'transfer_no', 'transfer_type', 'to_store_id', 'base_amount'])]);
    }

    public function store(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $v = $request->validate([
            'transfer_date' => 'required|date', 'transfer_type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'from_bank_id' => 'required|integer', 'to_bank_id' => 'required|integer',
            'from_amount' => 'required|numeric|gt:0', 'from_rate' => 'required|numeric|gt:0', 'to_rate' => 'required|numeric|gt:0',
            'charges' => 'nullable|numeric|min:0', 'reference' => 'nullable|string|max:100', 'purpose' => 'required|string|max:500',
            'link_transfer_id' => 'nullable|integer',
        ], ['purpose.required' => 'Write what the funds are for.']);

        $banks = $this->banks($cos->keys()->all())->keyBy('id');
        $fb = $banks->get((int) $v['from_bank_id']);
        $tb = $banks->get((int) $v['to_bank_id']);
        $err = function ($m) { throw ValidationException::withMessages(['transfer' => $m]); };
        if (!$fb || !$tb) $err('Choose a bank of the group or one of its companies on both sides.');
        if (!$fb->gl || !$tb->gl) $err('The bank "' . (!$fb->gl ? $fb->bank_name : $tb->bank_name) . '" has no GL account in Bank Master.');
        $from = (int) $fb->store_id; $to = (int) $tb->store_id;
        if ($from === $to) $err('Both banks are in the same company. A transfer between banks of one company is a bank transfer in that company, not a group fund transfer.');
        $type = $v['transfer_type'];
        if ($type === 'allocation' && ($from !== (int) $g->id)) $err('An allocation goes from the group bank to a company: choose a group bank as "From".');
        if ($type === 'return' && ($to !== (int) $g->id)) $err('A return comes back to the group: choose a group bank as "To".');
        if ($type === 'reallocation' && ($from === (int) $g->id || $to === (int) $g->id)) $err('A re-allocation moves funds from one company to another: neither side is the group bank.');
        $acc = $this->icAccounts($g->id);
        foreach ([[$from, $to], [$to, $from]] as [$a, $b]) {
            if (!$acc->has($a . '_' . $b)) $err('Set up the inter-company account of ' . $cos[$a]->name . ' with ' . $cos[$b]->name . ' first (Group setup).');
        }
        $charges = (float) ($v['charges'] ?? 0);
        if ($charges > 0 && !$acc->has($from . '_0')) $err('Set up the bank charges account of ' . $cos[$from]->name . ' first (Group setup), or leave charges empty.');

        if (!empty($v['link_transfer_id']) && !DB::table('ic_transfers')->where('group_store_id', $g->id)->where('id', (int) $v['link_transfer_id'])->exists()) {
            $v['link_transfer_id'] = null;
        }
        $dec = $this->dec($g->id);
        $base = round((float) $v['from_amount'] * (float) $v['from_rate'], $dec);
        $toAmount = round($base / (float) $v['to_rate'], 4);

        $id = DB::transaction(function () use ($g, $v, $fb, $tb, $from, $to, $base, $toAmount, $charges) {
            $n = DB::table('ic_transfers')->where('group_store_id', $g->id)->lockForUpdate()->count() + 1;
            do { $no = 'FT-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT); $n++; }
            while (DB::table('ic_transfers')->where('group_store_id', $g->id)->where('transfer_no', $no)->exists());
            return DB::table('ic_transfers')->insertGetId([
                'group_store_id' => $g->id, 'transfer_no' => $no, 'transfer_date' => Carbon::parse($v['transfer_date'])->toDateString(),
                'transfer_type' => $v['transfer_type'],
                'from_store_id' => $from, 'from_bank_id' => $fb->id, 'from_currency' => $fb->currency, 'from_rate' => $v['from_rate'], 'from_amount' => $v['from_amount'], 'charges' => $charges,
                'to_store_id' => $to, 'to_bank_id' => $tb->id, 'to_currency' => $tb->currency, 'to_rate' => $v['to_rate'], 'to_amount' => $toAmount,
                'base_amount' => $base, 'reference' => $v['reference'] ?? null, 'purpose' => $v['purpose'], 'link_transfer_id' => ($v['link_transfer_id'] ?? null) ?: null,
                'status' => 'pending', 'created_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        return redirect()->route('group.transfer.show', $id)->with('success', 'Transfer saved. It posts in both companies once another group user approves it.');
    }

    public function show($id)
    {
        $g = $this->group();
        $t = DB::table('ic_transfers')->where('group_store_id', $g->id)->where('id', (int) $id)->first();
        abort_unless($t, 404);
        $cos = $this->companies($g);
        $banks = $this->banks($cos->keys()->all())->keyBy('id');
        $lines = DB::table('account_transactions as at')->leftJoin('account_heads as ah', 'ah.id', '=', 'at.account_id')
            ->whereIn('at.store_id', [$t->from_store_id, $t->to_store_id])->where('at.transaction_id', $t->id)
            ->whereIn('at.transaction_type', [self::TXN, self::TXN_CANCEL])->whereNull('at.deleted_at')
            ->orderBy('at.id')->get(['at.store_id', 'at.date', 'at.dr', 'at.cr', 'at.transaction_type', 'at.narration', 'ah.Code', 'ah.name']);
        $uids = array_filter([$t->created_by, $t->approved_by, $t->rejected_by, $t->cancelled_by]);
        return view('group.transfer-show', ['g' => $g, 't' => $t, 'cos' => $cos, 'banks' => $banks, 'lines' => $lines,
            'users' => DB::table('users')->whereIn('id', $uids ?: [0])->pluck('name', 'id'), 'dec' => $this->dec($g->id),
            'canApprove' => $this->canApprove(),
            'link' => $t->link_transfer_id ? DB::table('ic_transfers')->where('id', $t->link_transfer_id)->first(['id', 'transfer_no']) : null]);
    }

    public function approve($id)
    {
        $g = $this->group();
        if (!$this->canApprove()) return back()->with('error', 'You cannot approve fund transfers. It needs the menu Group › Approve fund transfers.');
        $t = DB::table('ic_transfers')->where('group_store_id', $g->id)->where('id', (int) $id)->first();
        abort_unless($t, 404);
        if ($t->status !== 'pending') return back()->with('error', 'This transfer is ' . strtolower(self::STATUSES[$t->status] ?? $t->status) . ', not waiting for approval.');
        if ((int) $t->created_by === (int) Auth::id()) return back()->with('error', 'Another group user must approve it: you entered this transfer.');

        // journal numbers claimed before the transaction (see SystemCounter)
        $gnFrom = SystemCounter::next('account_transactions_group');
        $gnTo = SystemCounter::next('account_transactions_group');
        try {
            DB::transaction(function () use ($g, $t, $gnFrom, $gnTo) {
                $t = DB::table('ic_transfers')->where('id', $t->id)->lockForUpdate()->first();
                if ($t->status !== 'pending') throw new \RuntimeException('It was already handled by someone else.');
                $this->post($g, $t, $gnFrom, $gnTo);
                DB::table('ic_transfers')->where('id', $t->id)->update(['status' => 'posted', 'approved_by' => Auth::id(), 'approved_at' => now(),
                    'from_group_no' => $gnFrom, 'to_group_no' => $gnTo, 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            Log::error('Group fund transfer approve failed', ['id' => $t->id, 'error' => $e->getMessage(), 'at' => $e->getFile() . ':' . $e->getLine()]);
            return back()->with('error', 'Not posted, nothing was saved: ' . $e->getMessage());
        }
        return back()->with('success', $t->transfer_no . ' approved and posted in both companies.');
    }

    /** the entries in both companies (inside the caller's transaction) */
    private function post(object $g, object $t, int $gnFrom, int $gnTo): void
    {
        $acc = $this->icAccounts($g->id);
        $cos = $this->companies($g);
        $banks = $this->banks([(int) $t->from_store_id, (int) $t->to_store_id])->keyBy('id');
        $fb = $banks->get((int) $t->from_bank_id); $tb = $banks->get((int) $t->to_bank_id);
        if (!$fb || !$tb || !$fb->gl || !$tb->gl) throw new \RuntimeException('A bank of this transfer no longer exists or has no GL.');
        $icFrom = $acc->get($t->from_store_id . '_' . $t->to_store_id);
        $icTo = $acc->get($t->to_store_id . '_' . $t->from_store_id);
        if (!$icFrom || !$icTo) throw new \RuntimeException('The inter-company accounts are not set up for these two companies (Group setup).');
        $dec = $this->dec($g->id);
        $base = round((float) $t->base_amount, $dec);
        $chg = round((float) $t->charges * (float) $t->from_rate, $dec);
        $fromName = $cos[$t->from_store_id]->name ?? ('company ' . $t->from_store_id);
        $toName = $cos[$t->to_store_id]->name ?? ('company ' . $t->to_store_id);
        $label = self::TYPES[$t->transfer_type] ?? $t->transfer_type;
        $narr = "Group fund transfer {$t->transfer_no} ({$label}) from {$fromName} to {$toName}" . ($t->reference ? " · ref {$t->reference}" : '') . ' · ' . $t->purpose;
        $narr = mb_substr($narr, 0, 500);

        $line = fn ($store, $gn, $account, $dr, $cr, $desc) => [
            'group_no' => $gn, 'date' => $t->transfer_date, 'in_date' => $t->transfer_date, 'account_id' => $account, 'dr' => $dr, 'cr' => $cr,
            'reference_no' => $t->transfer_no, 'transaction_id' => $t->id, 'transaction_type' => self::TXN, 'description' => $desc, 'narration' => $narr,
            'user_id' => Auth::id(), 'store_id' => $store, 'is_reversed' => 0, 'is_reversal_entry' => 0, 'created_at' => now(), 'updated_at' => now(),
        ];
        $rows = [
            $line($t->from_store_id, $gnFrom, $icFrom->account_id, $base, 0, "Funds sent to {$toName}"),
            $line($t->from_store_id, $gnFrom, $fb->gl, 0, $base + $chg, "Funds sent to {$toName}"),
            $line($t->to_store_id, $gnTo, $tb->gl, $base, 0, "Funds received from {$fromName}"),
            $line($t->to_store_id, $gnTo, $icTo->account_id, 0, $base, "Funds received from {$fromName}"),
        ];
        if ($chg > 0) {
            $ca = $acc->get($t->from_store_id . '_0');
            if (!$ca) throw new \RuntimeException('The bank charges account of ' . $fromName . ' is not set up (Group setup).');
            $rows[] = $line($t->from_store_id, $gnFrom, $ca->account_id, $chg, 0, "Bank charges on {$t->transfer_no}");
        }
        DB::table('account_transactions')->insert($rows);
    }

    public function reject(Request $request, $id)
    {
        $g = $this->group();
        $t = DB::table('ic_transfers')->where('group_store_id', $g->id)->where('id', (int) $id)->first();
        abort_unless($t, 404);
        if ($t->status !== 'pending') return back()->with('error', 'Only a transfer waiting for approval can be rejected or withdrawn.');
        $own = (int) $t->created_by === (int) Auth::id();
        if (!$own && !$this->canApprove()) return back()->with('error', 'Only an approver, or the user who entered it, can do this.');
        $reason = trim((string) $request->input('reason'));
        if (!$own && $reason === '') return back()->with('error', 'Write why it is rejected.');
        DB::table('ic_transfers')->where('id', $t->id)->where('status', 'pending')->update([
            'status' => $own ? 'withdrawn' : 'rejected', 'rejected_by' => Auth::id(), 'rejected_at' => now(), 'reject_reason' => $reason ?: null, 'updated_at' => now(),
        ]);
        return back()->with('success', $t->transfer_no . ($own ? ' withdrawn.' : ' rejected.'));
    }

    /** posted -> cancelled: reversing entries in both companies on the cancel date */
    public function cancel(Request $request, $id)
    {
        $g = $this->group();
        if (!$this->canApprove()) return back()->with('error', 'Cancelling a posted transfer needs the menu Group › Approve fund transfers.');
        $t = DB::table('ic_transfers')->where('group_store_id', $g->id)->where('id', (int) $id)->first();
        abort_unless($t, 404);
        if ($t->status !== 'posted') return back()->with('error', 'Only a posted transfer can be cancelled.');
        $reason = trim((string) $request->input('reason'));
        if ($reason === '') return back()->with('error', 'Write why it is cancelled.');
        $date = $request->filled('cancel_date') ? Carbon::parse($request->cancel_date)->toDateString() : now()->toDateString();
        if ($date < $t->transfer_date) return back()->with('error', 'The cancel date cannot be before the transfer date.');
        $gnFrom = SystemCounter::next('account_transactions_group');
        $gnTo = SystemCounter::next('account_transactions_group');
        try {
            DB::transaction(function () use ($t, $date, $reason, $gnFrom, $gnTo) {
                $t = DB::table('ic_transfers')->where('id', $t->id)->lockForUpdate()->first();
                if ($t->status !== 'posted') throw new \RuntimeException('It was already cancelled.');
                $orig = DB::table('account_transactions')->whereIn('store_id', [$t->from_store_id, $t->to_store_id])
                    ->where('transaction_id', $t->id)->where('transaction_type', self::TXN)->where('is_reversed', 0)->whereNull('deleted_at')->get();
                if ($orig->isEmpty()) throw new \RuntimeException('Its entries were not found.');
                $rows = [];
                foreach ($orig as $l) {
                    $rows[] = ['group_no' => (int) $l->store_id === (int) $t->from_store_id ? $gnFrom : $gnTo, 'date' => $date, 'in_date' => $date,
                        'account_id' => $l->account_id, 'dr' => $l->cr, 'cr' => $l->dr, 'reference_no' => $t->transfer_no, 'transaction_id' => $t->id,
                        'transaction_type' => self::TXN_CANCEL, 'description' => 'Cancel ' . $t->transfer_no, 'narration' => mb_substr('Cancelled: ' . $reason, 0, 500),
                        'user_id' => Auth::id(), 'store_id' => $l->store_id, 'is_reversed' => 0, 'is_reversal_entry' => 1, 'created_at' => now(), 'updated_at' => now()];
                }
                DB::table('account_transactions')->whereIn('id', $orig->pluck('id'))->update(['is_reversed' => 1]);
                DB::table('account_transactions')->insert($rows);
                DB::table('ic_transfers')->where('id', $t->id)->update(['status' => 'cancelled', 'cancelled_by' => Auth::id(), 'cancelled_at' => now(),
                    'cancel_date' => $date, 'cancel_reason' => $reason, 'updated_at' => now()]);
            });
        } catch (\Throwable $e) {
            Log::error('Group fund transfer cancel failed', ['id' => $t->id, 'error' => $e->getMessage()]);
            return back()->with('error', 'Not cancelled, nothing was changed: ' . $e->getMessage());
        }
        return back()->with('success', $t->transfer_no . ' cancelled: reversing entries posted in both companies on ' . sys_date($date) . '.');
    }

    // ------------------------------------------------------------------ balances

    public function balances(Request $request)
    {
        $g = $this->group();
        $cos = $this->companies($g);
        $asOf = $request->filled('date') ? Carbon::parse($request->date)->toDateString() : now()->toDateString();
        return view('group.balances', ['g' => $g, 'cos' => $cos, 'bal' => $this->icBalances($g->id, $asOf), 'acc' => $this->icAccounts($g->id),
            'asOf' => $asOf, 'dec' => $this->dec($g->id)]);
    }
}
