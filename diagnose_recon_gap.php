<?php

$sessionId = 13; // session 13 — Rak Bank, May 2025

$session   = \App\Models\BankReconciliationSession::find($sessionId);
$accountId = $session->bank_account_id;

$reconciliationStart = \App\Models\BankReconciliationSession::where('bank_account_id', $accountId)->min('from_date');

echo "Go-live floor: $reconciliationStart\n";
echo "Session period: {$session->from_date} to {$session->to_date}\n";
echo "Bank closing balance (entered on session form): {$session->closing_balance}\n\n";

// ── 1. Did a statement actually get uploaded for this session? ──────────────
$lines = \App\Models\BankStatementLine::where('session_id', $sessionId)->get();
echo "=== Bank statement lines for this session ===\n";
echo "Total lines: " . $lines->count() . "\n";
if ($lines->isEmpty()) {
    echo "  >>> NO STATEMENT LINES EXIST FOR THIS SESSION. <<<\n";
    echo "  The bank-side buckets can never show anything — go re-check the upload.\n\n";
} else {
    echo "  by match_status: " . json_encode($lines->groupBy('match_status')->map->count()) . "\n";
    echo "  total deposit column:    " . $lines->sum('deposit') . "\n";
    echo "  total withdrawal column: " . $lines->sum('withdrawal') . "\n";
    $uncleared = $lines->whereIn('match_status', ['unmatched', 'partial', 'needs_review']);
    echo "  uncleared deposit total:    " . $uncleared->sum(fn($l) => $l->deposit - ($l->matched_amount ?? 0)) . "\n";
    echo "  uncleared withdrawal total: " . $uncleared->sum(fn($l) => $l->withdrawal - ($l->matched_amount ?? 0)) . "\n\n";
}

// ── 2. Any GL row still flagged unreconciled/partial in the eligible window? ─
$gl = \App\Models\AccountTransactions::where('account_id', $accountId)
    ->where('is_reversed', 0)
    ->where('is_reversal_entry', 0)
    ->whereNull('deleted_at')
    ->whereIn('reconcile_status', ['unreconciled', 'partial'])
    ->whereDate('date', '>=', $reconciliationStart)
    ->whereDate('date', '<=', $session->to_date)
    ->get();

echo "=== Unreconciled/partial GL rows (within eligible window) ===\n";
echo "Count: " . $gl->count() . "\n";
foreach ($gl as $t) {
    echo "  #{$t->id} {$t->date} dr={$t->dr} cr={$t->cr} status={$t->reconcile_status} reconciled_amount={$t->reconciled_amount}\n";
}
echo "Net dr-cr of these: " . ($gl->sum('dr') - $gl->sum('cr')) . "\n\n";

// ── 3. Sanity check: any "reconciled" row whose reconciled_amount doesn't ───
//      actually match its own dr/cr (i.e. matched at the wrong amount)?
$mismatches = \App\Models\AccountTransactions::where('account_id', $accountId)
    ->where('reconcile_status', 'reconciled')
    ->whereNull('deleted_at')
    ->whereDate('date', '<=', $session->to_date)
    ->get()
    ->filter(function ($t) {
        $glAmount = $t->dr > 0 ? $t->dr : $t->cr;
        return abs($glAmount - ($t->reconciled_amount ?? 0)) > 0.01;
    });

echo "=== Reconciled rows where reconciled_amount != dr/cr (bad match?) ===\n";
echo "Count: " . $mismatches->count() . "\n";
foreach ($mismatches as $t) {
    echo "  #{$t->id} {$t->date} dr={$t->dr} cr={$t->cr} reconciled_amount={$t->reconciled_amount} (off by " .
         round(abs(($t->dr > 0 ? $t->dr : $t->cr) - ($t->reconciled_amount ?? 0)), 2) . ")\n";
}
