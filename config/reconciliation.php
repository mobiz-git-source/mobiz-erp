<?php

return [
    /*
     * Every class listed here runs for every active store, every time the
     * scheduled reconciliation check fires. To add a new check in future:
     *   1. Create a class in app/Services/Reconciliation/Checks/ implementing
     *      App\Services\Reconciliation\ReconciliationCheckInterface.
     *   2. Add its ::class reference to this array.
     * That's it — no other file needs to change.
     */
    'checks' => [
        \App\Services\Reconciliation\Checks\ReceivablesReconciliationCheck::class,
        \App\Services\Reconciliation\Checks\PayablesReconciliationCheck::class,
        \App\Services\Reconciliation\Checks\GeneralLedgerReconciliationCheck::class,
        \App\Services\Reconciliation\Checks\CustomerOutstandingPaidCheck::class,
        \App\Services\Reconciliation\Checks\SupplierOutstandingPaidCheck::class,
        // (2026-11-20) from the data health review
        \App\Services\Reconciliation\Checks\DuplicateSalesInvoiceNumberCheck::class,
        \App\Services\Reconciliation\Checks\DuplicateOutstandingRowCheck::class,
        \App\Services\Reconciliation\Checks\InvoiceOutstandingMismatchCheck::class,
    ],

    // (2026-11-20) false (default): every hourly email lists all open problems, new ones marked NEW and first, older ones
    // with the date first found. true: only the new ones.
    'only_new' => env('RECONCILIATION_ONLY_NEW', false),

    // (2026-12-04) a check that finds a difference is run again after this many seconds and reported only if the
    // difference is still there: a document saved while the check was reading (04-Dec 14:00:03, receipt RV4563 of
    // company 16: outstanding read before it, the ledger after it) showed as a false 1,000.00 receivables difference.
    // 0 = no second look.
    'recheck_seconds' => (int) env('RECONCILIATION_RECHECK_SECONDS', 20),

    // (2026-11-20) the date each company started accounting in the ERP. Invoices before it have no ledger posting (they went
    // into the opening balances) and are not checked. A company not listed: from its first ledger line.
    'accounting_start' => [
        16 => '2025-05-15',
    ],

    // Amounts within this tolerance of zero are not considered a mismatch
    // (guards against floating point rounding noise). Set to 0 to flag any
    // non-zero difference at all, however small.
    'tolerance' => 0,
];
