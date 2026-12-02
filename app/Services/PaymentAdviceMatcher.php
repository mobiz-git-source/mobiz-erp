<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Payment Advice matcher (2026-10-12) — customer-group receipts (Nesto etc.).
 *
 * The customer (e.g. Nesto) sends one payment advice Excel per payment, with one
 * line per document it is settling, split by "Company Code". Each company code is
 * one of our customers inside the customer group (the code appears in
 * customers.name, e.g. "NESTO HYPERMARKET 8020 - AL QUSAIS").
 *
 * This class is deliberately free of Eloquent / Auth so it can be unit-tested:
 *   - readRows()  : Excel  -> normalised advice lines
 *   - match()     : advice lines + group customers + open invoice_outstanding rows
 *                   -> per-line result (ok / warning / error), per-customer totals
 *                      and the allocation map [invoice_outstanding_id => amount]
 *
 * Status meaning (drives the colours on the collection page):
 *   ok      – matched exactly, amount allocated
 *   warning – allocated, but the user must look at it (short payment, reference
 *             matched only after typo-normalisation, matched by amount only, …)
 *   error   – NOT allocated (customer not found, invoice not found / already paid /
 *             belongs to another customer, advice pays more than is open, rebate or
 *             deduction with no matching credit row, duplicate line, …)
 *
 * All money comparisons are done in integer minor units at the store's own
 * currency precision (2dp or 3dp) — same approach as payment_collection_new_store.
 */
class PaymentAdviceMatcher
{
    /** header aliases => internal key (headers are compared lower-case, alnum only) */
    private const HEADERS = [
        'documentnumber' => 'document_no',
        'documentno'     => 'document_no',
        'docno'          => 'document_no',
        'companycode'    => 'company_code',
        'postingdate'    => 'posting_date',
        'reference'      => 'reference',
        'description'    => 'description',
        'transtype'      => 'trans_type',
        'transactiontype'=> 'trans_type',
        'pmtdeduct'      => 'deduction',
        'paymentdeduction'=> 'deduction',
        'docamount'      => 'doc_amount',
        'documentamount' => 'doc_amount',
        'netamount'      => 'net_amount',
    ];

    private int $decimals;
    private int $scale;

    public function __construct(int $currencyDecimals = 2)
    {
        $this->decimals = $currencyDecimals;
        $this->scale    = (int) pow(10, $currencyDecimals);
    }

    // ------------------------------------------------------------------
    // Excel reading
    // ------------------------------------------------------------------

    /**
     * @return array<int, array> advice lines (row = Excel row number)
     * @throws \RuntimeException when the sheet does not look like a payment advice
     */
    public function readRows(string $path): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();
        $data  = $sheet->toArray(null, false, false, false); // raw values, 0-indexed

        // Locate the header row (first 15 rows) — must contain Company Code + Net Amount.
        $headerIdx = null;
        $map = [];
        foreach (array_slice($data, 0, 15, true) as $i => $row) {
            $candidate = [];
            foreach ($row as $col => $cell) {
                $key = preg_replace('/[^a-z0-9]/', '', strtolower((string) $cell));
                if (isset(self::HEADERS[$key]) && !isset($candidate[self::HEADERS[$key]])) {
                    $candidate[self::HEADERS[$key]] = $col;
                }
            }
            if (isset($candidate['company_code'], $candidate['net_amount'])) {
                $headerIdx = $i;
                $map = $candidate;
                break;
            }
        }
        if ($headerIdx === null) {
            throw new \RuntimeException('This file does not look like a payment advice: "Company Code" and "Net Amount" columns were not found.');
        }

        $get = fn(array $row, string $key) => isset($map[$key]) ? ($row[$map[$key]] ?? null) : null;

        $lines = [];
        foreach ($data as $i => $row) {
            if ($i <= $headerIdx) {
                continue;
            }
            $code = $this->cleanCode($get($row, 'company_code'));
            $net  = $get($row, 'net_amount');
            if ($code === '' && ($net === null || $net === '')) {
                continue; // blank line
            }
            // Skip total / footer lines ("Total", empty code with an amount)
            if ($code === '' || preg_match('/total/i', (string) $get($row, 'document_no'))) {
                continue;
            }

            $doc = $get($row, 'doc_amount');
            $ded = $get($row, 'deduction');

            $lines[] = [
                'row'          => $i + 1,
                'document_no'  => $this->cleanCode($get($row, 'document_no')),
                'company_code' => $code,
                'posting_date' => $this->toDate($get($row, 'posting_date')),
                'reference'    => trim((string) $get($row, 'reference')),
                'description'  => trim((string) $get($row, 'description')),
                'trans_type'   => strtoupper(trim((string) $get($row, 'trans_type'))),
                'deduction'    => $this->toNumber($ded),
                'doc_amount'   => $doc === null || $doc === '' ? $this->toNumber($net) : $this->toNumber($doc),
                'net_amount'   => $this->toNumber($net),
            ];
        }

        if (empty($lines)) {
            throw new \RuntimeException('The payment advice has no lines.');
        }
        return $lines;
    }

    // ------------------------------------------------------------------
    // Matching
    // ------------------------------------------------------------------

    /**
     * @param array $lines      from readRows()
     * @param array $customers  [['id'=>, 'name'=>], ...]  — customers of the selected group
     * @param array $openRows   [['id'=>, 'customer_id'=>, 'invoice_no'=>, 'invoice_type'=>,
     *                            'invoice_date'=>, 'amount'=>, 'paid'=>], ...]
     *                          — open (amount != paid) invoice_outstanding rows of those customers
     * @param array $knownRows  optional, same shape — rows found store-wide by exact invoice_no
     *                          for the references in the advice (incl. fully paid / other
     *                          customers), only used to explain WHY a line did not match.
     * @param array $customerNames optional [customer_id => name] for $knownRows outside the group
     * @param float|null $groupRebateBalance open balance of the group's rebate voucher
     *                          (rebet_voucher, customer_id = group id) or null when none.
     *                          Rebates (RBT) are booked GROUP-wise, so all RBT lines of
     *                          the advice are summed and must equal this balance.
     */
    public function match(array $lines, array $customers, array $openRows, array $knownRows = [], array $customerNames = [], ?float $groupRebateBalance = null): array
    {
        // ---- 1. company code -> customer -------------------------------------------
        $codeMap = [];   // code => ['customer'=>..., 'error'=>...]
        foreach (array_unique(array_column($lines, 'company_code')) as $code) {
            $hits = array_values(array_filter($customers, fn($c) => $this->nameHasCode((string) $c['name'], $code)));
            if (count($hits) === 1) {
                $codeMap[$code] = ['customer' => $hits[0], 'error' => null];
            } elseif (count($hits) === 0) {
                $codeMap[$code] = ['customer' => null,
                    'error' => "Company code {$code} not found in any customer name in this group."];
            } else {
                $codeMap[$code] = ['customer' => null,
                    'error' => "Company code {$code} matches more than one customer in this group: "
                             . implode(', ', array_column($hits, 'name')) . '.'];
            }
        }

        // ---- 2. index open rows by customer --------------------------------------
        $byCustomer = [];
        $openById   = [];
        foreach ($openRows as $r) {
            $r['remaining_units'] = $this->units($r['amount']) - $this->units($r['paid']);
            if ($r['remaining_units'] === 0) {
                continue;
            }
            $openById[$r['id']] = $r;
            $byCustomer[$r['customer_id']][] = $r['id'];
        }
        $exactIndex = [];   // UPPER(invoice_no) => [ids]
        $fuzzyIndex = [];   // normalised        => [ids]
        foreach ($openById as $id => $r) {
            $exactIndex[$this->exactKey($r['invoice_no'])][] = $id;
            $fuzzyIndex[$this->fuzzyKey($r['invoice_no'])][] = $id;
        }
        $knownIndex = [];
        foreach ($knownRows as $r) {
            $knownIndex[$this->exactKey($r['invoice_no'])][] = $r;
        }

        // ---- 3. line by line ------------------------------------------------------
        $claimed = [];        // io id => excel row that took it
        $seenDocs = [];       // document number duplicates within the file
        $results = [];

        // Pass A: reference matches (exact, then normalised). Pass B: amount-only
        // fallback — run afterwards so a fallback can never steal an invoice that a
        // later line references explicitly.
        $pending = [];
        foreach ($lines as $idx => $line) {
            $res = $line + [
                'customer_id' => null, 'customer_name' => null,
                'invoice_outstanding_id' => null, 'invoice_no' => null,
                'invoice_amount' => null, 'invoice_remaining' => null,
                'allocate' => 0.0, 'status' => 'ok', 'match_type' => null, 'messages' => [],
            ];
            $res['kind'] = $this->isDeduction($line) ? 'deduction' : 'invoice';
            $cm = $codeMap[$line['company_code']];

            // Rebates are booked group-wise (one rebate voucher for the group), not
            // per customer: they are only totalled here and checked in step 3c.
            if ($line['trans_type'] === 'RBT') {
                $res['kind']   = 'rebate';
                $res['status'] = 'rebate';
                if ($cm['customer']) {
                    $res['customer_id']   = $cm['customer']['id'];
                    $res['customer_name'] = $cm['customer']['name'];
                }
                if ($line['document_no'] !== '' && isset($seenDocs[$line['document_no']])) {
                    $res['status'] = 'error';
                    $res['messages'][] = "Duplicate line: document {$line['document_no']} already appears on row {$seenDocs[$line['document_no']]}.";
                } elseif ($line['document_no'] !== '') {
                    $seenDocs[$line['document_no']] = $line['row'];
                }
                $results[$idx] = $res;
                continue;
            }

            if (!$cm['customer']) {
                $res['status'] = 'error';
                $res['messages'][] = $cm['error'];
                $results[$idx] = $res;
                continue;
            }
            $res['customer_id']   = $cm['customer']['id'];
            $res['customer_name'] = $cm['customer']['name'];

            if ($line['document_no'] !== '') {
                if (isset($seenDocs[$line['document_no']])) {
                    $res['status'] = 'error';
                    $res['messages'][] = "Duplicate line: document {$line['document_no']} already appears on row {$seenDocs[$line['document_no']]}.";
                    $results[$idx] = $res;
                    continue;
                }
                $seenDocs[$line['document_no']] = $line['row'];
            }

            if ($this->units($line['net_amount']) === 0) {
                $res['status'] = 'warning';
                $res['messages'][] = 'Net amount is zero — nothing to allocate.';
                $results[$idx] = $res;
                continue;
            }

            [$hit, $matchType, $otherCustomerHit] = $this->findByReference(
                $line, $res['customer_id'], $exactIndex, $fuzzyIndex, $openById, $claimed
            );

            if ($hit && $matchType === 'claimed') {
                $res['status'] = 'error';
                $res['invoice_no'] = $openById[$hit]['invoice_no'];
                $res['messages'][] = "{$openById[$hit]['invoice_no']} is already allocated by row {$claimed[$hit]} of this advice.";
                $results[$idx] = $res;
                continue;
            }
            if ($hit) {
                $this->applyHit($res, $openById[$hit], $matchType, $claimed);
                $results[$idx] = $res;
                continue;
            }

            if ($otherCustomerHit) {
                $o = $openById[$otherCustomerHit];
                $res['status'] = 'error';
                $res['invoice_no'] = $o['invoice_no'];
                $res['messages'][] = "{$o['invoice_no']} is open under a different customer"
                    . (isset($customerNames[$o['customer_id']]) ? " ({$customerNames[$o['customer_id']]})" : '')
                    . ", not company code {$line['company_code']}.";
                $results[$idx] = $res;
                continue;
            }

            $pending[$idx] = $res;
        }

        // Pass B — amount-only fallback, unique open row of the same customer and sign.
        foreach ($pending as $idx => $res) {
            $want = $this->units($res['net_amount']);
            $cands = array_values(array_filter(
                $byCustomer[$res['customer_id']] ?? [],
                fn($id) => !isset($claimed[$id])
                    && $openById[$id]['remaining_units'] === $want
                    && strtolower((string) $openById[$id]['invoice_type']) !== 'receipt'
            ));
            if (count($cands) === 1) {
                $this->applyHit($res, $openById[$cands[0]], 'amount', $claimed);
                $results[$idx] = $res;
                continue;
            }

            $res['status'] = 'error';
            $ref = $res['reference'] !== '' ? $res['reference'] : $res['document_no'];
            if ($res['kind'] === 'deduction') {
                // Not an error by itself: the customer deducted it from this payment
                // but we have no credit row for it. Handled per customer in step 3b.
                $res['status'] = 'deduction';
                $label = $res['trans_type'] === 'RBT' ? 'Rebate' : ($res['trans_type'] ?: 'Deduction');
                $res['messages'][] = "{$label} {$res['document_no']} ({$res['description']}) not booked in the system — deducted from this customer's invoices below.";
                $results[$idx] = $res;
                continue;
            } else {
                $res['messages'][] = "Invoice {$ref} not found among this customer's open invoices.";
            }
            // Explain using store-wide exact lookup (fully paid / other customer).
            foreach ([$res['reference'], $res['document_no'], $res['description']] as $r) {
                if ($r === '' || !isset($knownIndex[$this->exactKey($r)])) {
                    continue;
                }
                foreach ($knownIndex[$this->exactKey($r)] as $k) {
                    $rem = $this->units($k['amount']) - $this->units($k['paid']);
                    if ((int) $k['customer_id'] !== (int) $res['customer_id']) {
                        $res['messages'][] = "{$k['invoice_no']} exists under another customer"
                            . (isset($customerNames[$k['customer_id']]) ? " ({$customerNames[$k['customer_id']]})" : '') . '.';
                    } elseif ($rem === 0) {
                        $res['messages'][] = "{$k['invoice_no']} is already fully paid.";
                    }
                }
                break;
            }
            if (count($cands) > 1) {
                $res['messages'][] = count($cands) . ' open documents of this customer have the same amount — pick the right one manually.';
            }
            $results[$idx] = $res;
        }

        ksort($results);
        $results = array_values($results);

        // ---- 3b. unbooked deductions (rebates / price variances) per customer -------
        // The customer paid invoice minus deduction. Without a credit row to allocate
        // against, the receipt can only carry what was actually paid, so the deduction
        // is taken off this customer's allocated invoices (latest first) and stays open
        // on them until the credit note / rebate is booked and allocated.
        $byCode = [];
        foreach ($results as $i => $r) {
            $byCode[$r['company_code']][] = $i;
        }
        foreach ($byCode as $code => $idxs) {
            $dedIdx = array_values(array_filter($idxs, fn($i) => $results[$i]['status'] === 'deduction'));
            if (!$dedIdx) {
                continue;
            }
            $toAbsorb = 0;
            foreach ($dedIdx as $i) {
                $toAbsorb += -$this->units($results[$i]['net_amount']); // positive units
            }
            $invIdx = array_values(array_filter($idxs, fn($i) => $results[$i]['kind'] === 'invoice'
                && $this->units($results[$i]['allocate']) > 0));
            usort($invIdx, fn($a, $b) => [$results[$b]['posting_date'], $results[$b]['row']]
                                     <=> [$results[$a]['posting_date'], $results[$a]['row']]);
            $docs = implode(', ', array_map(fn($i) => $results[$i]['document_no'], $dedIdx));
            foreach ($invIdx as $i) {
                if ($toAbsorb <= 0) {
                    break;
                }
                $alloc = $this->units($results[$i]['allocate']);
                $take  = min($alloc, $toAbsorb);
                $results[$i]['allocate'] = $this->money($alloc - $take);
                if ($results[$i]['status'] === 'ok') {
                    $results[$i]['status'] = 'warning';
                }
                $results[$i]['messages'][] = "Reduced by {$this->fmt($take)} for deductions not booked in the system ({$docs}); "
                    . "this stays open on {$results[$i]['invoice_no']} until the credit note / rebate is booked.";
                $toAbsorb -= $take;
            }
            if ($toAbsorb > 0) {
                $hasInvoiceLine = (bool) array_filter($idxs, fn($i) => $results[$i]['kind'] === 'invoice');
                $why = $hasInvoiceLine
                    ? "and this customer's invoice line(s) in this advice are exceptions, so it could not be deducted from them."
                    : 'and this customer has no invoice in this advice to deduct it from.';
                foreach ($dedIdx as $i) {
                    $label = $results[$i]['trans_type'] === 'RBT' ? 'Rebate' : ($results[$i]['trans_type'] ?: 'Deduction');
                    $results[$i]['status'] = 'error';
                    $results[$i]['messages'] = ["{$label} {$results[$i]['document_no']} ({$results[$i]['description']}) is not booked in the system {$why}"];
                }
                $results[$dedIdx[0]]['messages'][] = "Unabsorbed for company code {$code}: {$this->fmt($toAbsorb)}. "
                    . 'Book the credit note / rebate for this customer and match again, or adjust manually.';
            }
        }

        // ---- 3c. group rebate: sum of all RBT lines == group rebate voucher balance --
        $rebateIdx   = array_keys(array_filter($results, fn($r) => $r['kind'] === 'rebate' && $r['status'] === 'rebate'));
        $rebateUnits = 0;
        foreach ($rebateIdx as $i) {
            $rebateUnits += -$this->units($results[$i]['net_amount']);   // positive
        }
        $voucherUnits = $groupRebateBalance === null ? null : $this->units($groupRebateBalance);
        $rebateMsg = null;
        if ($voucherUnits === null && $rebateUnits !== 0) {
            $rebateMsg = "Advice rebates total {$this->fmt($rebateUnits)} but this group has no open rebate voucher. Enter the group rebate first.";
        } elseif ($voucherUnits !== null && $rebateUnits !== $voucherUnits) {
            $rebateMsg = "Advice rebates total {$this->fmt($rebateUnits)} but the group rebate balance is {$this->fmt($voucherUnits)} "
                . "(difference {$this->fmt($rebateUnits - $voucherUnits)}).";
        }
        $rebateOk = $rebateMsg === null;
        // A mismatch is ONE group-level exception (summary.rebate_ok), not one per
        // RBT line; the lines stay 'rebate' and the first one carries the reason.
        if (!$rebateOk && $rebateIdx) {
            $results[$rebateIdx[0]]['messages'][] = $rebateMsg;
        }

        // ---- 4. totals --------------------------------------------------------------
        $allocations = [];
        $perCustomer = [];
        $sum = ['advice' => 0, 'allocated' => 0];
        $counts = ['ok' => 0, 'warning' => 0, 'deduction' => 0, 'rebate' => 0, 'error' => 0];
        foreach ($results as $r) {
            $counts[$r['status']]++;
            $sum['advice']    += $this->units($r['net_amount']);
            $sum['allocated'] += $this->units($r['allocate']);
            if ($r['kind'] === 'rebate') {
                continue; // group-level, reported in the summary — not per customer
            }
            if ($r['invoice_outstanding_id'] && $this->units($r['allocate']) !== 0) {
                $allocations[$r['invoice_outstanding_id']] =
                    $this->money(($this->units($allocations[$r['invoice_outstanding_id']] ?? 0)) + $this->units($r['allocate']));
            }
            $code = $r['company_code'];
            if (!isset($perCustomer[$code])) {
                $perCustomer[$code] = ['company_code' => $code, 'customer_id' => $r['customer_id'],
                    'customer_name' => $r['customer_name'], 'lines' => 0, 'advice' => 0, 'allocated' => 0,
                    'errors' => 0, 'warnings' => 0];
            }
            $pc = &$perCustomer[$code];
            $pc['lines']++;
            $pc['advice']    += $this->units($r['net_amount']);
            $pc['allocated'] += $this->units($r['allocate']);
            if ($r['status'] === 'error')   $pc['errors']++;
            if ($r['status'] === 'warning' || $r['status'] === 'deduction') $pc['warnings']++;
            unset($pc);
        }
        $customersOut = [];
        foreach ($perCustomer as $pc) {
            $diff = $pc['advice'] - $pc['allocated'];
            $customersOut[] = [
                'company_code'  => $pc['company_code'],
                'customer_id'   => $pc['customer_id'],
                'customer_name' => $pc['customer_name'],
                'lines'         => $pc['lines'],
                'advice_total'  => $this->money($pc['advice']),
                'allocated'     => $this->money($pc['allocated']),
                'difference'    => $this->money($diff),
                'status'        => $pc['errors'] || $diff !== 0 ? 'error' : ($pc['warnings'] ? 'warning' : 'ok'),
            ];
        }

        // The page applies the WHOLE group rebate voucher balance (Rebate Amount is
        // read-only): Balance = Amount - (Allocated - Rebate) - RoundOff.
        $voucherApplied = $voucherUnits ?? 0;
        $difference     = $sum['advice'] - ($sum['allocated'] - $voucherApplied);

        return [
            'summary' => [
                'lines'           => count($results),
                'ok'              => $counts['ok'],
                'warning'         => $counts['warning'],
                'deduction'       => $counts['deduction'],
                'rebate'          => $counts['rebate'],
                'error'           => $counts['error'],
                'customers'       => count($customersOut),
                'advice_total'    => $this->money($sum['advice']),
                'allocated_total' => $this->money($sum['allocated']),
                'difference'      => $this->money($difference),
                'balanced'        => $difference === 0 && $rebateOk,
                'rebate_total'    => $this->money($rebateUnits),
                'rebate_voucher'  => $voucherUnits === null ? null : $this->money($voucherUnits),
                'rebate_difference' => $this->money($rebateUnits - ($voucherUnits ?? 0)),
                'rebate_ok'       => $rebateOk,
                'rebate_message'  => $rebateMsg,
            ],
            'customers'   => $customersOut,
            'lines'       => $results,
            'allocations' => $allocations,
        ];
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------

    private function findByReference(array $line, $customerId, array $exactIndex, array $fuzzyIndex, array $openById, array $claimed): array
    {
        $refs = array_values(array_unique(array_filter([
            $line['reference'], $line['description'], $line['document_no'],
        ], fn($v) => $v !== '' && strtoupper($v) !== 'REBATE')));

        $otherCustomer = null;
        foreach (['exact' => $exactIndex, 'normalised' => $fuzzyIndex] as $type => $index) {
            foreach ($refs as $ref) {
                $key = $type === 'exact' ? $this->exactKey($ref) : $this->fuzzyKey($ref);
                if ($key === '' || !isset($index[$key])) {
                    continue;
                }
                foreach ($index[$key] as $id) {
                    if (isset($claimed[$id])) {
                        continue;
                    }
                    if ((int) $openById[$id]['customer_id'] === (int) $customerId) {
                        return [$id, $type, null];
                    }
                    $otherCustomer = $otherCustomer ?? $id;
                }
                // reference exists for this customer but an earlier line already took it
                foreach ($index[$key] as $id) {
                    if (isset($claimed[$id]) && (int) $openById[$id]['customer_id'] === (int) $customerId) {
                        return [$id, 'claimed', null];
                    }
                }
            }
        }
        return [null, null, $otherCustomer];
    }

    private function applyHit(array &$res, array $row, string $matchType, array &$claimed): void
    {
        $net = $this->units($res['net_amount']);
        $rem = $row['remaining_units'];

        $res['invoice_outstanding_id'] = $row['id'];
        $res['invoice_no']        = $row['invoice_no'];
        $res['invoice_amount']    = $this->money($this->units($row['amount']));
        $res['invoice_remaining'] = $this->money($rem);
        $res['match_type']        = $matchType;

        if (($net > 0) !== ($rem > 0)) {
            $res['status'] = 'error';
            $res['messages'][] = "Sign mismatch: advice amount {$this->fmt($net)} vs open balance {$this->fmt($rem)} on {$row['invoice_no']}.";
            return;
        }
        if (abs($net) > abs($rem)) {
            $res['status'] = 'error';
            $res['messages'][] = "Advice pays {$this->fmt($net)} but only {$this->fmt($rem)} is open on {$row['invoice_no']} (over by {$this->fmt($net - $rem)}).";
            return;
        }

        $claimed[$row['id']] = $res['row'];
        $res['allocate'] = $this->money($net);

        if ($matchType === 'normalised') {
            $res['status'] = 'warning';
            $res['messages'][] = "Reference \"{$res['reference']}\" matched to {$row['invoice_no']} after correcting typing (I/1, O/0) — verify.";
        } elseif ($matchType === 'amount') {
            $res['status'] = 'warning';
            $ref = $res['reference'] !== '' ? $res['reference'] : $res['document_no'];
            $res['messages'][] = "Reference \"{$ref}\" not found; matched to {$row['invoice_no']} by amount only — verify.";
        }
        if (abs($net) < abs($rem)) {
            $res['status'] = 'warning';
            $short = $rem - $net;
            $why = $this->units($res['deduction']) !== 0 ? " (payment deduction {$this->fmt($this->units($res['deduction']))})" : '';
            $res['messages'][] = "Short payment: {$this->fmt($short)} will remain open on {$row['invoice_no']}{$why}.";
        }
    }

    private function isDeduction(array $line): bool
    {
        if (in_array($line['trans_type'], ['RBT', 'PRV', 'CN', 'CRN', 'DED', 'DN'], true)) {
            return true;
        }
        return $line['trans_type'] !== 'INV' && $this->units($line['net_amount']) < 0;
    }

    /** "8020" must appear in the name as a whole number (not part of 18020 / 80201). */
    private function nameHasCode(string $name, string $code): bool
    {
        return (bool) preg_match('/(?<![0-9])' . preg_quote($code, '/') . '(?![0-9])/', $name);
    }

    private function exactKey($v): string
    {
        return strtoupper(trim((string) $v));
    }

    /** Typing-tolerant key: drop separators; I/L -> 1, O -> 0 (SII3570 == SI13570, S113696 == SI13696). */
    private function fuzzyKey($v): string
    {
        $k = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $v));
        return strtr($k, ['I' => '1', 'L' => '1', 'O' => '0']);
    }

    private function cleanCode($v): string
    {
        if (is_float($v) && floor($v) == $v) {
            $v = (string) (int) $v;
        }
        $v = trim((string) $v);
        return preg_match('/^\d+\.0+$/', $v) ? explode('.', $v)[0] : $v;
    }

    private function toNumber($v): float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = trim((string) $v);
        if ($s === '') {
            return 0.0;
        }
        $neg = false;
        if (preg_match('/^\((.*)\)$/', $s, $m)) { $neg = true; $s = $m[1]; }
        if (str_ends_with($s, '-')) { $neg = true; $s = rtrim($s, '-'); }
        $n = (float) str_replace([',', ' '], '', $s);
        return $neg ? -abs($n) : $n;
    }

    private function toDate($v): ?string
    {
        if ($v === null || $v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return ExcelDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        $ts = strtotime((string) $v);
        return $ts ? date('Y-m-d', $ts) : (string) $v;
    }

    private function units($v): int
    {
        return (int) round(((float) $v) * $this->scale);
    }

    private function money(int $units): float
    {
        return round($units / $this->scale, $this->decimals);
    }

    private function fmt(int $units): string
    {
        return number_format($units / $this->scale, $this->decimals);
    }
}
