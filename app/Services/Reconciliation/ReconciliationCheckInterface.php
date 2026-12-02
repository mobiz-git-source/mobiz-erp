<?php

namespace App\Services\Reconciliation;

interface ReconciliationCheckInterface
{
    /**
     * Human-readable name shown in the alert email (e.g. "Receivables Reconciliation").
     */
    public function name(): string;

    /**
     * Column headers for the discrepancy table in the email.
     * Must match the keys used in each row returned by run().
     *
     * @return string[]
     */
    public function headers(): array;

    /**
     * Run this check for a single store.
     * Return an array of associative arrays (rows) — one per discrepancy found.
     * Return an EMPTY array if the store is clean for this check.
     *
     * @return array<int, array<string, mixed>>
     */
    public function run(int $storeId): array;
}
