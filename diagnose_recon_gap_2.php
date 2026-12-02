<?php

$sessionId = 13; // session 13 — Rak Bank, May 2025

$session   = \App\Models\BankReconciliationSession::find($sessionId);
$accountId = $session->bank_account_id;

// ── ALL GL transactions in this period, regardless of reconcile_status ──────
$periodGl = \App\Models\AccountTransactions::where('account_id', $accountId)
    ->whereNull('deleted_at')
    ->where('is_reversed', 0)
    ->where('is_reversal_entry', 0)
    ->whereDate('date', '>=', $session->from_date->format('Y-m-d'))
    ->whereDate('date', '<=', $session->to_date->format('Y-m-d'))
    ->get();

echo "=== ALL GL transactions in period (any reconcile_status) ===\n";
echo "Count: " . $periodGl->count() . "\n";
echo "Sum DR (receipts):  " . $periodGl->sum('dr') . "\n";
echo "Sum CR (payments):  " . $periodGl->sum('cr') . "\n";
echo "By status: " . json_encode($periodGl->groupBy('reconcile_status')->map->count()) . "\n\n";

// ── Bank statement totals for the same period ────────────────────────────────
$lines = \App\Models\BankStatementLine::where('session_id', $sessionId)->get();

echo "=== Bank statement totals ===\n";
echo "Count: " . $lines->count() . "\n";
echo "Sum deposit (receipts):    " . $lines->sum('deposit') . "\n";
echo "Sum withdrawal (payments): " . $lines->sum('withdrawal') . "\n\n";

echo "=== Comparison ===\n";
echo "DR vs deposit gap:    " . round($periodGl->sum('dr') - $lines->sum('deposit'), 2) . "\n";
echo "CR vs withdrawal gap: " . round($periodGl->sum('cr') - $lines->sum('withdrawal'), 2) . "\n\n";

// ── If a side is off, list the GL entries on that side so we can eyeball them
//    against the actual bank statement transaction-by-transaction.
echo "=== GL receipts (DR) in period, for manual comparison ===\n";
foreach ($periodGl->where('dr', '>', 0)->sortBy('date') as $t) {
    echo "  #{$t->id} {$t->date} dr={$t->dr} status={$t->reconcile_status} reconciled_amount={$t->reconciled_amount}\n";
}

echo "\n=== GL payments (CR) in period, for manual comparison ===\n";
foreach ($periodGl->where('cr', '>', 0)->sortBy('date') as $t) {
    echo "  #{$t->id} {$t->date} cr={$t->cr} status={$t->reconcile_status} reconciled_amount={$t->reconciled_amount}\n";
}
