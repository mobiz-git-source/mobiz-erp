<?php

// ── Check 1: what did GR0091 / JV0015 actually get matched against? ─────────
// If the matched bank_statement_line's date is in June (or its session_id is
// not session 13), that confirms the cross-period matching blind spot.
$suspects = ['GR0091', 'JV0015'];

foreach ($suspects as $ref) {
    $gl = \App\Models\AccountTransactions::where('account_id', 135)
        ->where('reference_no', $ref)
        ->first();

    if (!$gl) {
        echo "$ref: not found\n";
        continue;
    }

    echo "=== $ref (id={$gl->id}, dr={$gl->dr}, cr={$gl->cr}, date={$gl->date}, status={$gl->reconcile_status}) ===\n";

    $matches = \App\Models\BankReconciliationMatch::where('account_transaction_id', $gl->id)->get();
    if ($matches->isEmpty()) {
        echo "  No BankReconciliationMatch rows found at all (reconciled with no match record?)\n\n";
        continue;
    }

    foreach ($matches as $m) {
        $line = \App\Models\BankStatementLine::find($m->statement_line_id);
        if ($line) {
            echo "  matched_amount={$m->matched_amount} -> statement_line #{$line->id} txn_date={$line->txn_date} session_id={$line->session_id} desc={$line->description}\n";
        } else {
            echo "  matched_amount={$m->matched_amount} -> statement_line_id={$m->statement_line_id} (line not found)\n";
        }
    }
    echo "\n";
}

// ── Check 2: do the duplicate PDC originals exist, soft-deleted? ────────────
$originals = ['PDC1492', 'PDC1496', 'PDC1499'];
foreach ($originals as $ref) {
    $row = \App\Models\AccountTransactions::withTrashed()
        ->where('account_id', 135)
        ->where('reference_no', $ref)
        ->first();

    if (!$row) {
        echo "$ref: does not exist at all (not even soft-deleted) for account 135\n";
    } else {
        echo "$ref: id={$row->id} dr={$row->dr} cr={$row->cr} deleted_at={$row->deleted_at} reconcile_status={$row->reconcile_status}\n";
    }
}
