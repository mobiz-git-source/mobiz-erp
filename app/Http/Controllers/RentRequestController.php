<?php

namespace App\Http\Controllers;

use App\Models\RentChequeEntry;
use App\Models\RentContract;
use App\Models\RentRequest;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * (2026-11-24) Rentbiz > Cheque & Cash Requests.
 *
 * The company enters the cheques / cash payments of its tenancy contracts (tenant, building, unit, cheque no, date,
 * amount, bank, details) - typed in or imported from Excel. Each month it sends the landlord a Cheques Request and a
 * Cash Request listing that month's lines. Generating takes every line of the month not yet sent:
 *   - first time in a month: batch 1 (NOV-26/1); lines added later for the same month go in batch 2, 3 ...
 *   - Sl.No runs on across months and requests: the cheque lines first, then the cash lines (as in their sheets).
 * Only the last generation can be undone (it frees its lines and gives back its Sl.Nos), so numbers never have gaps.
 * A line sent in a request cannot be changed or deleted; lines imported as "already sent before Mobiz" are kept in an
 * opening request (batch 0, no Sl.No, not printed).
 * Tenant / building / unit are free text (the Rentbiz masters are not in use yet); the form suggests earlier values.
 */
class RentRequestController extends Controller
{
    private const CASH_WORDS = ['CASH DEPOSIT', 'BANK TRANSFER', 'CASH', 'TRANSFER', 'ONLINE TRANSFER'];

    // ---------------------------------------------------------------------------------------------------------- page

    public function index(Request $request)
    {
        $sid = Auth::user()->store_id;
        $month = $this->month($request->input('month'));
        $from = $month->copy()->startOfMonth()->toDateString();
        $to = $month->copy()->endOfMonth()->toDateString();
        $show = in_array($request->input('show'), ['month', 'waiting', 'all', 'contracts'], true) ? $request->input('show') : 'month';

        $this->ensureContracts($sid);
        $settings = $this->settings($sid);

        $monthEntries = RentChequeEntry::Store()->whereBetween('cheque_date', [$from, $to])->get();
        $kpi = [
            'cheque_n' => $monthEntries->where('pay_type', 'Cheque')->count(),
            'cheque_amt' => (float) $monthEntries->where('pay_type', 'Cheque')->sum('amount'),
            'cash_n' => $monthEntries->where('pay_type', 'Cash')->count(),
            'cash_amt' => (float) $monthEntries->where('pay_type', 'Cash')->sum('amount'),
            'waiting_n' => $monthEntries->whereNull('request_id')->count(),
            'waiting_amt' => (float) $monthEntries->whereNull('request_id')->sum('amount'),
        ];

        $requests = RentRequest::Store()->where('period', $from)->orderBy('gen_no')->orderBy('req_type', 'desc')->get();
        $nextSerial = $this->monthNextSerial($sid, $from);
        $lastGen = (int) RentRequest::Store()->where('is_opening', 0)->max('gen_no');

        // months overview: every month with lines, newest last, with what is still waiting
        $months = DB::table('rent_cheque_entries')->where('store_id', $sid)->whereNull('deleted_at')
            ->selectRaw("DATE_FORMAT(cheque_date, '%Y-%m-01') m,
                SUM(pay_type = 'Cheque') cheque_n, SUM(CASE WHEN pay_type = 'Cheque' THEN amount ELSE 0 END) cheque_amt,
                SUM(pay_type = 'Cash') cash_n, SUM(CASE WHEN pay_type = 'Cash' THEN amount ELSE 0 END) cash_amt,
                SUM(request_id IS NULL) waiting_n")
            ->groupBy('m')->orderBy('m')->get();
        $batches = DB::table('rent_requests')->where('store_id', $sid)->where('is_opening', 0)
            ->selectRaw("DATE_FORMAT(period, '%Y-%m-01') m, MAX(batch_no) b")->groupBy('m')->pluck('b', 'm');

        $q = RentChequeEntry::Store()->with('request', 'contract');
        if ($show === 'month') $q->whereBetween('cheque_date', [$from, $to]);
        if ($show === 'waiting') $q->whereNull('request_id');
        $entries = $show === 'contracts' ? collect() : $q->orderBy('cheque_date')->orderBy('tenant_name')->orderBy('id')->limit(3000)->get();

        // contracts tab: totals per contract, and how many of its lines are already sent to the landlord
        $contracts = $show !== 'contracts' ? collect() : DB::table('rent_contracts as c')
            ->leftJoin('rent_cheque_entries as e', function ($j) { $j->on('e.contract_id', '=', 'c.id')->whereNull('e.deleted_at'); })
            ->leftJoin('rent_requests as r', 'r.id', '=', 'e.request_id')
            ->where('c.store_id', $sid)->whereNull('c.deleted_at')
            ->groupBy('c.id', 'c.contract_no', 'c.tenant_name', 'c.building', 'c.unit_no', 'c.start_date', 'c.end_date')
            ->orderByDesc('c.id')
            ->get(['c.id', 'c.contract_no', 'c.tenant_name', 'c.building', 'c.unit_no', 'c.start_date', 'c.end_date',
                DB::raw('COUNT(e.id) n'), DB::raw('COALESCE(SUM(e.amount),0) total'),
                DB::raw('MIN(e.cheque_date) first_date'), DB::raw('MAX(e.cheque_date) last_date'),
                DB::raw('SUM(CASE WHEN e.request_id IS NOT NULL AND COALESCE(r.is_opening,0) = 0 THEN 1 ELSE 0 END) sent_n'),
                DB::raw('SUM(CASE WHEN e.id IS NOT NULL AND e.request_id IS NULL THEN 1 ELSE 0 END) waiting_n')]);

        $suggest = [
            'tenants' => $this->distinctValues($sid, 'tenant_name'),
            'buildings' => $this->distinctValues($sid, 'building'),
            'units' => $this->distinctValues($sid, 'unit_no'),
            'banks' => $this->distinctValues($sid, 'bank'),
        ];

        return view('rent-requests.index', compact('month', 'show', 'settings', 'kpi', 'requests', 'lastGen', 'months',
            'batches', 'entries', 'suggest', 'contracts', 'nextSerial'));
    }

    // ---------------------------------------------------------------------------------------------------- entries

    /** GET rent-requests/contract/new | rent-requests/contract/{id} - view / edit one contract and its lines */
    public function contractForm($id = null)
    {
        $sid = Auth::user()->store_id;
        $contract = null;
        if ($id !== null) {
            $contract = RentContract::Store()->with('lines.request')->find($id);
            if (!$contract) return redirect()->route('rent-requests.index', ['show' => 'contracts'])->with('error', 'Contract not found.');
        }
        $settings = $this->settings($sid);
        $suggest = [
            'tenants' => $this->distinctValues($sid, 'tenant_name'),
            'buildings' => $this->distinctValues($sid, 'building'),
            'units' => $this->distinctValues($sid, 'unit_no'),
            'banks' => $this->distinctValues($sid, 'bank'),
        ];
        return view('rent-requests.contract', compact('contract', 'settings', 'suggest'));
    }

    /**
     * POST rent-requests/contract (new) | rent-requests/contract/{id} - save the contract and its lines.
     * Lines already sent in a request are locked: they are not posted by the form and stay as they are. Tenant, building
     * and unit cannot change once a line is sent (the landlord already has them on a request).
     */
    public function saveContract(Request $request, $id = null)
    {
        $sid = Auth::user()->store_id;
        $contract = $id !== null ? RentContract::Store()->with('lines.request')->find($id) : null;
        if ($id !== null && !$contract) return back()->with('error', 'Contract not found.');

        $tenant = $this->clean($request->input('tenant_name'), 191);
        $building = $this->clean($request->input('building'), 120) ?: null;
        $unit = $this->clean($request->input('unit_no'), 120) ?: null;
        $bank = $this->clean($request->input('bank'), 60) ?: null;
        $errors = [];
        if ($tenant === '') $errors[] = 'Enter the tenant name.';

        $locked = $contract ? $contract->lines->filter(fn ($l) => $this->isLocked($l)) : collect();
        if ($contract && $locked->isNotEmpty() && ($tenant !== $contract->tenant_name || $building !== $contract->building || $unit !== $contract->unit_no)) {
            $errors[] = 'Tenant, building and unit cannot be changed: ' . $locked->count() . ' line(s) are already sent to the landlord ('
                . $locked->map(fn ($l) => $l->request->request_no ?? '')->unique()->implode(', ') . ').';
        }

        $lines = [];
        $keepIds = [];
        foreach ((array) $request->input('lines', []) as $i => $l) {
            $lineId = (int) ($l['id'] ?? 0);
            $amount = $this->num($l['amount'] ?? null);
            $date = $this->date($l['cheque_date'] ?? null);
            $blank = trim((string) ($l['cheque_no'] ?? '')) === '' && $amount === null && $date === null && !$lineId;
            if ($blank) continue;
            $n = count($lines) + $locked->count() + 1;
            if ($date === null) $errors[] = "Line $n: enter the date (" . $this->fmtHint() . ').';
            if ($amount === null || $amount <= 0) $errors[] = "Line $n: enter the amount.";
            [$type, $chequeNo] = $this->typeAndNo($l['mode'] ?? 'Cheque', $l['cheque_no'] ?? '');
            if ($type === 'Cheque' && $chequeNo === '') $errors[] = "Line $n: enter the cheque number (or choose Cash deposit / Bank transfer).";
            if ($lineId) {
                $existing = $contract ? $contract->lines->firstWhere('id', $lineId) : null;
                if (!$existing) { $errors[] = "Line $n is not part of this contract."; continue; }
                if ($this->isLocked($existing)) { $errors[] = "Line $n is already sent to the landlord and cannot be changed."; continue; }
                $keepIds[] = $lineId;
            }
            $lines[] = [
                'id' => $lineId ?: null,
                'pay_type' => $type, 'cheque_no' => $chequeNo ?: null, 'cheque_date' => $date, 'amount' => $amount,
                'bank' => $this->clean($l['bank'] ?? '', 60) ?: $bank,
                'details' => $this->clean($l['details'] ?? '', 500) ?: null,
            ];
        }
        if (!$lines && $locked->isEmpty()) $errors[] = 'Add at least one cheque / cash line.';
        if ($errors) {
            return back()->withInput()->with('error', implode(' ', array_unique($errors)));
        }

        try {
            $contract = DB::transaction(function () use ($sid, $contract, $tenant, $building, $unit, $bank, $request, $lines, $keepIds) {
                if (!$contract) {
                    $contract = new RentContract(['store_id' => $sid, 'contract_no' => $this->nextContractNo($sid), 'created_by' => Auth::id()]);
                }
                $contract->fill([
                    'tenant_name' => $tenant, 'building' => $building, 'unit_no' => $unit, 'bank' => $bank,
                    'start_date' => $this->date($request->input('start_date')),
                    'end_date' => $this->date($request->input('end_date')),
                    'remarks' => $this->clean($request->input('remarks'), 500) ?: null,
                    'updated_by' => Auth::id(),
                ])->save();

                // lines removed on the form (only unlocked ones can be removed)
                if ($contract->wasRecentlyCreated === false) {
                    foreach ($contract->lines()->get() as $old) {
                        if (!$this->isLocked($old) && !in_array($old->id, $keepIds, true)) {
                            $old->updated_by = Auth::id(); $old->save(); $old->delete();
                        }
                    }
                }
                foreach ($lines as $l) {
                    $row = $l['id'] ? RentChequeEntry::where('contract_id', $contract->id)->find($l['id']) : new RentChequeEntry(['store_id' => $sid, 'created_by' => Auth::id()]);
                    unset($l['id']);
                    $row->fill($l + ['contract_id' => $contract->id, 'tenant_name' => $tenant, 'building' => $building, 'unit_no' => $unit, 'updated_by' => Auth::id()]);
                    $row->save();
                }
                // lines "sent before Mobiz" follow the contract's tenant / building / unit too
                RentChequeEntry::where('contract_id', $contract->id)->update(['tenant_name' => $tenant, 'building' => $building, 'unit_no' => $unit]);
                return $contract;
            });
        } catch (\Throwable $e) {
            Log::error('Rent requests: save contract failed: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Could not save: ' . $e->getMessage());
        }
        return redirect()->route('rent-requests.contract', $contract->id)->with('success', 'Contract ' . $contract->contract_no . ' saved.');
    }

    /** POST rent-requests/contract/{id}/delete - only when none of its lines is sent to the landlord */
    public function deleteContract($id)
    {
        $c = RentContract::Store()->with('lines.request')->find($id);
        if (!$c) return back()->with('error', 'Contract not found.');
        $locked = $c->lines->filter(fn ($l) => $this->isLocked($l));
        if ($locked->isNotEmpty()) {
            return back()->with('error', 'Contract ' . $c->contract_no . ' has ' . $locked->count() . ' line(s) already sent to the landlord, so it cannot be deleted.');
        }
        DB::transaction(function () use ($c) {
            foreach ($c->lines as $l) { $l->updated_by = Auth::id(); $l->save(); $l->delete(); }
            $c->updated_by = Auth::id(); $c->save(); $c->delete();
        });
        return redirect()->route('rent-requests.index', ['show' => 'contracts'])->with('success', 'Contract ' . $c->contract_no . ' deleted.');
    }

    /** POST rent-requests/entries/{id}/delete */
    public function deleteEntry(Request $request, $id)
    {
        $e = RentChequeEntry::Store()->find($id);
        if (!$e) return back()->with('error', 'Line not found.');
        if ($msg = $this->lockedReason($e)) return back()->with('error', $msg);
        $e->updated_by = Auth::id();
        $e->save();
        $e->delete();
        return back()->with('success', 'Line deleted: ' . $e->tenant_name . ', ' . number_format((float) $e->amount, 2) . '.');
    }

    // ------------------------------------------------------------------------------------------------------ import

    /**
     * POST rent-requests/import - Excel with the columns of the customer's Sheet1 (found by their header names):
     * Name of Tenant, Building, Unit No, Cheque No, Cheque/Cash Date, Amount, Bank, Details of Payments.
     * A line already entered (same tenant, unit, cheque no, date and amount) is skipped.
     * "sent_until": lines dated on or before it were already sent to the landlord before Mobiz -> opening request.
     */
    public function import(Request $request)
    {
        $sid = Auth::user()->store_id;
        $file = $request->file('file');
        if (!$file || !$file->isValid()) {
            return back()->with('error', 'Choose the Excel file to import.')->with('open_modal', 'import');
        }
        $sentUntil = $this->date($request->input('sent_until'));

        try {
            $book = IOFactory::load($file->getRealPath());
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not read the file: ' . $e->getMessage())->with('open_modal', 'import');
        }
        $sheet = null;
        $hdrRow = null;
        $cols = [];
        foreach ($book->getWorksheetIterator() as $ws) {
            for ($r = 1; $r <= min(10, $ws->getHighestRow()); $r++) {
                $map = $this->headerMap($ws, $r);
                if (isset($map['tenant'], $map['date'], $map['amount'])) { $sheet = $ws; $hdrRow = $r; $cols = $map; break 2; }
            }
        }
        if (!$sheet) {
            return back()->with('error', 'No sheet with the columns "Name of Tenant", "Cheque / Cash Date" and "Amount" was found in the first 10 rows. Use the import template.')->with('open_modal', 'import');
        }

        $rows = [];
        $problems = [];
        $last = $sheet->getHighestDataRow();
        for ($r = $hdrRow + 1; $r <= $last; $r++) {
            $get = function ($key) use ($sheet, $cols, $r) {
                if (!isset($cols[$key])) return null;
                $c = $sheet->getCell($cols[$key] . $r);
                $v = $c->getCalculatedValue();
                return is_string($v) ? trim($v) : $v;
            };
            $tenant = $this->clean($get('tenant'), 191);
            $amountRaw = $get('amount');
            $date = $this->xlDate($sheet->getCell(($cols['date'] ?? 'A') . $r)->getValue());
            // empty rows, the total row (no tenant) and footer text (no amount and no date) are not lines
            if ($tenant === '' && $date === null) continue;
            if ($tenant !== '' && ($amountRaw === null || $amountRaw === '') && $date === null) continue;
            $amount = $this->num($amountRaw);
            if ($tenant === '' || $amount === null || $amount <= 0 || $date === null) {
                $why = $tenant === '' ? 'no tenant' : ($date === null ? 'date not readable' : 'no amount');
                $problems[] = "row $r ($why)";
                continue;
            }
            $chq = $get('cheque');
            $chq = is_numeric($chq) && !is_string($chq) ? str_pad((string) (int) $chq, 6, '0', STR_PAD_LEFT) : $this->clean($chq, 60);
            [$type, $chequeNo] = $this->typeAndNo('auto', $chq);
            $rows[] = [
                'store_id' => $sid, 'tenant_name' => $tenant,
                'building' => $this->clean($get('building'), 120) ?: null,
                'unit_no' => $this->clean($get('unit'), 120) ?: null,
                'pay_type' => $type, 'cheque_no' => $chequeNo ?: null, 'cheque_date' => $date, 'amount' => $amount,
                'bank' => $this->clean($get('bank'), 60) ?: null,
                'details' => $this->clean($get('details'), 500) ?: null,
                'created_by' => Auth::id(), 'row' => $r,
            ];
        }
        if (!$rows) {
            return back()->with('error', 'No lines to import.' . ($problems ? ' Skipped: ' . implode(', ', array_slice($problems, 0, 15)) . '.' : ''))->with('open_modal', 'import');
        }

        $added = 0;
        $dups = 0;
        $opening = 0;
        try {
            DB::transaction(function () use ($rows, $sid, $sentUntil, &$added, &$dups, &$opening) {
                $openingReq = [];
                foreach ($rows as $row) {
                    $exists = RentChequeEntry::where('store_id', $sid)->where('tenant_name', $row['tenant_name'])
                        ->where('cheque_date', $row['cheque_date'])->where('amount', $row['amount'])
                        ->where(function ($q) use ($row) { $row['cheque_no'] === null ? $q->whereNull('cheque_no') : $q->where('cheque_no', $row['cheque_no']); })
                        ->where(function ($q) use ($row) { $row['unit_no'] === null ? $q->whereNull('unit_no') : $q->where('unit_no', $row['unit_no']); })
                        ->exists();
                    if ($exists) { $dups++; continue; }
                    unset($row['row']);
                    $e = RentChequeEntry::create($row);
                    $added++;
                    if ($sentUntil && $row['cheque_date'] <= $sentUntil) {
                        $period = substr($row['cheque_date'], 0, 7) . '-01';
                        $key = $row['pay_type'] . '|' . $period;
                        if (!isset($openingReq[$key])) {
                            $openingReq[$key] = RentRequest::firstOrCreate(
                                ['store_id' => $sid, 'req_type' => $row['pay_type'], 'period' => $period, 'batch_no' => 0],
                                ['gen_no' => 0, 'request_no' => strtoupper(Carbon::parse($period)->format('M-y')) . '/0',
                                 'is_opening' => 1, 'created_by' => Auth::id()]
                            );
                        }
                        $e->request_id = $openingReq[$key]->id;
                        $e->save();
                        $opening++;
                    }
                }
                foreach ($openingReq as $req) $this->refreshTotals($req);
            });
        } catch (\Throwable $e) {
            Log::error('Rent requests: import failed: ' . $e->getMessage());
            return back()->with('error', 'Import stopped, nothing was saved: ' . $e->getMessage())->with('open_modal', 'import');
        }

        $this->ensureContracts($sid);
        $msg = "Imported $added line" . ($added === 1 ? '' : 's') . '.';
        if ($opening) $msg .= " $opening of them marked as already sent (on or before " . Carbon::parse($sentUntil)->format('d-M-Y') . ').';
        if ($dups) $msg .= " $dups already entered, skipped.";
        if ($problems) $msg .= ' Not imported: ' . implode(', ', array_slice($problems, 0, 20)) . (count($problems) > 20 ? ' ...' : '') . '.';
        return redirect()->route('rent-requests.index', ['show' => 'waiting'])->with($problems ? 'error' : 'success', $msg);
    }

    /** GET rent-requests/import-template */
    public function importTemplate()
    {
        $book = new Spreadsheet();
        $ws = $book->getActiveSheet()->setTitle('Contracts');
        $head = ['SL.No', 'Name Of Tenant', 'Building', 'Unit No', 'Cheque No', 'Cheque / Cash Date', 'Amount', 'Bank', 'Details Of Payments'];
        $ws->fromArray($head, null, 'A1');
        $ws->fromArray([
            [1, 'ABC TRADING LLC', 'KARAMA-1', 'K1-105', '000101', '2026-12-10', 12000, 'ENBD', 'Rent - 1st instalment'],
            [2, 'ABC TRADING LLC', 'KARAMA-1', 'K1-105', 'CASH DEPOSIT', '2026-12-10', 300, 'ENBD', 'Ejari'],
            [3, 'ABC TRADING LLC', 'KARAMA-1', 'K1-105', 'BANK TRANSFER', '2026-12-12', 600, 'ENBD', 'VAT'],
        ], null, 'A2');
        foreach (['F2', 'F3', 'F4'] as $c) {
            $ws->getCell($c)->setValue(XlDate::PHPToExcel(new \DateTime($ws->getCell($c)->getValue())));
            $ws->getStyle($c)->getNumberFormat()->setFormatCode($this->xlFmt());
        }
        $this->styleHeader($ws, 'A1:I1');
        foreach (['A' => 7, 'B' => 34, 'C' => 20, 'D' => 16, 'E' => 16, 'F' => 16, 'G' => 13, 'H' => 10, 'I' => 44] as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }
        $ws->getStyle('G2:G500')->getNumberFormat()->setFormatCode('#,##0.00');
        $ws->getStyle('E2:E500')->getNumberFormat()->setFormatCode('@');
        $ws->setCellValue('K1', 'Cheque No: the cheque number, or CASH DEPOSIT / BANK TRANSFER for cash lines.');
        $ws->setCellValue('K2', 'Dates as dates (or dd-mm-yyyy). Amount without AED.');
        return $this->sendXlsx($book, 'Cheque_Cash_Requests_Import_Template.xlsx');
    }

    // ---------------------------------------------------------------------------------------------------- generate

    /** POST rent-requests/generate {month} - cheque + cash requests of everything waiting for that month */
    public function generate(Request $request)
    {
        $sid = Auth::user()->store_id;
        $month = $this->month($request->input('month'));
        $period = $month->copy()->startOfMonth()->toDateString();
        $to = $month->copy()->endOfMonth()->toDateString();

        try {
            $made = DB::transaction(function () use ($sid, $period, $to) {
                $this->settings($sid, true);   // locked: one generation at a time per company
                // (2026-11-24) Sl.No is per month: 1 for the month's first request, then after the last Sl.No of the
                // month's earlier requests (cheques first, then cash)
                $serial = $this->monthNextSerial($sid, $period);
                $gen = (int) RentRequest::where('store_id', $sid)->max('gen_no') + 1;
                $made = [];
                foreach (['Cheque', 'Cash'] as $type) {
                    $lines = RentChequeEntry::where('store_id', $sid)->whereNull('request_id')->where('pay_type', $type)
                        ->whereBetween('cheque_date', [$period, $to])
                        ->orderBy('cheque_date')->orderBy('tenant_name')->orderBy('id')->lockForUpdate()->get();
                    if ($lines->isEmpty()) continue;
                    $batch = (int) RentRequest::where('store_id', $sid)->where('req_type', $type)->where('period', $period)->max('batch_no') + 1;
                    $req = RentRequest::create([
                        'store_id' => $sid, 'req_type' => $type, 'period' => $period, 'batch_no' => $batch, 'gen_no' => $gen,
                        'request_no' => ($type === 'Cash' ? 'CSH-' : 'CHQ-') . strtoupper(Carbon::parse($period)->format('M-y')) . '/' . $batch,
                        'serial_from' => $serial, 'created_by' => Auth::id(),
                    ]);
                    foreach ($lines as $l) {
                        $l->request_id = $req->id;
                        $l->serial_no = $serial++;
                        $l->save();
                    }
                    $req->serial_to = $serial - 1;
                    $this->refreshTotals($req);
                    $made[] = $req;
                }
                return $made;
            });
        } catch (\Throwable $e) {
            Log::error('Rent requests: generate failed: ' . $e->getMessage(), ['month' => $period]);
            return back()->with('error', 'Requests not generated: ' . $e->getMessage());
        }

        if (!$made) {
            return back()->with('error', 'Nothing waiting for ' . $month->format('F Y') . ': every line of the month is already in a request.');
        }
        $txt = collect($made)->map(fn ($r) => $r->request_no . ' (Sl.No ' . $r->serial_from . '–' . $r->serial_to . ', ' . $r->line_count . ' lines)')->implode(' and ');
        return redirect()->route('rent-requests.index', ['month' => $month->format('Y-m')])->with('success', "Generated $txt. Print or download them below.");
    }

    /** POST rent-requests/undo - undo the last generation (frees its lines, gives back its Sl.Nos) */
    public function undoLast(Request $request)
    {
        $sid = Auth::user()->store_id;
        try {
            $msg = DB::transaction(function () use ($sid) {
                $this->settings($sid, true);
                $gen = (int) RentRequest::where('store_id', $sid)->where('is_opening', 0)->max('gen_no');
                if ($gen <= 0) throw new \Exception('There is no generated request to undo.');
                $reqs = RentRequest::where('store_id', $sid)->where('gen_no', $gen)->where('is_opening', 0)->get();
                $from = (int) $reqs->min('serial_from');
                RentChequeEntry::where('store_id', $sid)->whereIn('request_id', $reqs->pluck('id'))
                    ->update(['request_id' => null, 'serial_no' => null, 'updated_by' => Auth::id()]);
                $names = $reqs->pluck('request_no')->implode(', ');
                RentRequest::whereIn('id', $reqs->pluck('id'))->delete();
                Log::info('Rent requests: generation undone', ['store_id' => $sid, 'gen' => $gen, 'requests' => $names, 'user_id' => Auth::id()]);
                return "Undone: $names. Their lines are waiting again; Sl.No $from onwards will be given again.";
            });
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', $msg);
    }

    /** POST rent-requests/settings */
    public function saveSettings(Request $request)
    {
        $sid = Auth::user()->store_id;
        $s = $this->settings($sid);
        $s->fill([
            'landlord_name' => $this->clean($request->input('landlord_name'), 191) ?: null,
            'landlord_address' => $this->clean($request->input('landlord_address'), 500) ?: null,
            'updated_by' => Auth::id(),
        ])->save();
        return back()->with('success', 'Settings saved.');
    }

    // ------------------------------------------------------------------------------------------------ print / excel

    /** GET rent-requests/request/{id}/print - A4 landscape, for the landlord */
    public function printRequest($id)
    {
        $req = RentRequest::Store()->with('entries')->find($id);
        if (!$req) abort(404, 'Request not found.');
        $store = Store::find($req->store_id);
        $settings = $this->settings($req->store_id);
        $logo = $this->logoUrl($store);
        return view('rent-requests.print', compact('req', 'store', 'settings', 'logo'));
    }

    /** GET rent-requests/request/{id}/excel - the landlord's format */
    public function excelRequest($id)
    {
        $req = RentRequest::Store()->with('entries')->find($id);
        if (!$req) abort(404, 'Request not found.');
        $store = Store::find($req->store_id);
        $settings = $this->settings($req->store_id);

        $book = new Spreadsheet();
        $book->getProperties()->setCreator($store->name ?? 'Mobiz ERP')->setTitle($req->label());
        $ws = $book->getActiveSheet()->setTitle(substr(($req->req_type === 'Cash' ? 'Cash ' : 'Cheques ') . $req->period->format('M-y') . ' B' . $req->batch_no, 0, 31));
        $ws->getSheetView()->setZoomScale(100);

        $ws->mergeCells('A1:H1');
        $ws->setCellValue('A1', strtoupper((string) ($store->name ?? '')));
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('222C3D');
        $ws->mergeCells('A2:B2');
        $ws->setCellValue('A2', $req->req_type === 'Cash' ? 'Cash Request' : 'Cheques Request');
        $ws->mergeCells('C2:H2');
        $ws->setCellValue('C2', $req->period->format('F-Y') . '   ·   Batch ' . $req->batch_no . '   ·   ' . $req->request_no);
        $ws->getStyle('A2:H2')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('FFFFFF');
        $ws->getStyle('A2:H2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('222C3D');
        $ws->getStyle('A2:H2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $ws->getRowDimension(2)->setRowHeight(26);
        $row = 3;
        if ($settings->landlord_name) {
            $ws->mergeCells("A$row:H$row");
            $ws->setCellValue("A$row", 'To: ' . $settings->landlord_name . ($settings->landlord_address ? ', ' . $settings->landlord_address : ''));
            $ws->getStyle("A$row")->getFont()->setItalic(true);
            $row++;
        }
        $ws->mergeCells("A$row:H$row");
        $ws->setCellValue("A$row", 'Sl.No ' . $req->serial_from . ' – ' . $req->serial_to . '   ·   ' . $req->line_count . ' lines   ·   Generated ' . optional($req->created_at)->format('d-M-Y'));
        $ws->getStyle("A$row")->getFont()->setSize(9)->getColor()->setRGB('6B7385');
        $row += 2;

        $hdr = $row;
        $ws->fromArray(['Sl.No', "Maturity\nDate", 'Amount', $req->req_type === 'Cash' ? 'Cash / Transfer' : 'Cheq No', 'Tower', 'Unit', "Issuer\nBank", 'Status'], null, "A$hdr");
        $this->styleHeader($ws, "A$hdr:H$hdr");
        $ws->getRowDimension($hdr)->setRowHeight(30);
        $row = $hdr + 1;
        foreach ($req->entries as $e) {
            $ws->setCellValue("A$row", $e->serial_no);
            $ws->setCellValue("B$row", XlDate::PHPToExcel($e->cheque_date->copy()->startOfDay()));
            $ws->setCellValue("C$row", (float) $e->amount);
            $ws->setCellValueExplicit("D$row", (string) $e->cheque_no, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $ws->setCellValue("E$row", $e->building);
            $ws->setCellValue("F$row", $e->unit_no);
            $ws->setCellValue("G$row", $e->bank);
            $ws->setCellValue("H$row", $e->details);
            $row++;
        }
        $lastData = $row - 1;
        if ($lastData >= $hdr + 1) {
            $ws->getStyle('B' . ($hdr + 1) . ":B$lastData")->getNumberFormat()->setFormatCode($this->xlFmt());
            $ws->getStyle('C' . ($hdr + 1) . ":C$lastData")->getNumberFormat()->setFormatCode('#,##0.00');
            $ws->getStyle('A' . ($hdr + 1) . ":H$lastData")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            $ws->getStyle('A' . ($hdr + 1) . ":B$lastData")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $ws->getStyle('D' . ($hdr + 1) . ":D$lastData")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            for ($r = $hdr + 1; $r <= $lastData; $r++) {
                if (($r - $hdr) % 2 === 0) {
                    $ws->getStyle("A$r:H$r")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F5F7FA');
                }
            }
        }
        $ws->mergeCells("A$row:B$row");
        $ws->setCellValue("A$row", 'REPORT TOTAL');
        $ws->setCellValue("C$row", $lastData > $hdr ? "=SUM(C" . ($hdr + 1) . ":C$lastData)" : 0);
        $ws->getStyle("C$row")->getNumberFormat()->setFormatCode('#,##0.00');
        $ws->getStyle("A$row:H$row")->getFont()->setBold(true);
        $ws->getStyle("A$row:H$row")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8ECF2');
        $ws->getStyle("A$hdr:H$row")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('C9CFD9');

        $sign = $row + 3;
        $ws->setCellValue("A$sign", 'Prepared by: ______________________');
        $ws->mergeCells("A$sign:D$sign");
        $ws->setCellValue("F$sign", 'Received by (Landlord): ______________________');
        $ws->mergeCells("F$sign:H$sign");

        foreach (['A' => 7, 'B' => 13, 'C' => 13, 'D' => 15, 'E' => 22, 'F' => 18, 'G' => 10, 'H' => 52] as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }
        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd($hdr, $hdr);
        $ws->getPageMargins()->setTop(0.5)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);
        $ws->getHeaderFooter()->setOddFooter('&L' . $req->request_no . '&RPage &P of &N');
        $ws->freezePane('A' . ($hdr + 1));

        $name = ($req->req_type === 'Cash' ? 'Cash_Request_' : 'Cheques_Request_') . $req->period->format('M-Y') . '_Batch' . $req->batch_no . '.xlsx';
        return $this->sendXlsx($book, $name);
    }

    /** GET rent-requests/export?show=&month= - all lines (backup / checking) */
    public function exportEntries(Request $request)
    {
        // table name on every column: the contracts table joined below has store_id too
        $q = RentChequeEntry::where('rent_cheque_entries.store_id', Auth::user()->store_id)->with('request', 'contract');
        $month = $this->month($request->input('month'));
        $show = $request->input('show', 'all');
        if ($show === 'month') $q->whereBetween('rent_cheque_entries.cheque_date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()]);
        if ($show === 'waiting') $q->whereNull('rent_cheque_entries.request_id');
        // (2026-11-24) sorted by contract no, then date
        $rows = $q->leftJoin('rent_contracts as rc', 'rc.id', '=', 'rent_cheque_entries.contract_id')
            ->select('rent_cheque_entries.*')
            ->orderByRaw('rc.contract_no IS NULL')->orderBy('rc.contract_no')
            ->orderBy('rent_cheque_entries.cheque_date')->orderBy('rent_cheque_entries.id')->get();

        $book = new Spreadsheet();
        $ws = $book->getActiveSheet()->setTitle('Contracts');
        $ws->fromArray(['SL.No', 'Contract No', 'Name Of Tenant', 'Building', 'Unit No', 'Cheque No', 'Cheque / Cash Date', 'Amount', 'Bank', 'Details Of Payments', 'Type', 'Request', 'Request Sl.No'], null, 'A1');
        $this->styleHeader($ws, 'A1:M1');
        $r = 2;
        foreach ($rows as $i => $e) {
            $ws->setCellValue("A$r", $i + 1);
            $ws->setCellValue("B$r", optional($e->contract)->contract_no);
            $ws->setCellValue("C$r", $e->tenant_name);
            $ws->setCellValue("D$r", $e->building);
            $ws->setCellValue("E$r", $e->unit_no);
            $ws->setCellValueExplicit("F$r", (string) $e->cheque_no, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $ws->setCellValue("G$r", XlDate::PHPToExcel($e->cheque_date->copy()->startOfDay()));
            $ws->setCellValue("H$r", (float) $e->amount);
            $ws->setCellValue("I$r", $e->bank);
            $ws->setCellValue("J$r", $e->details);
            $ws->setCellValue("K$r", $e->pay_type);
            $ws->setCellValue("L$r", $e->request ? ($e->request->is_opening ? 'Sent before Mobiz' : $e->request->request_no) : 'Waiting');
            $ws->setCellValue("M$r", $e->serial_no);
            $r++;
        }
        if ($r > 2) {
            $ws->getStyle("G2:G" . ($r - 1))->getNumberFormat()->setFormatCode($this->xlFmt());
            $ws->getStyle("H2:H" . ($r - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        }
        foreach (['A' => 7, 'B' => 12, 'C' => 34, 'D' => 20, 'E' => 16, 'F' => 16, 'G' => 14, 'H' => 13, 'I' => 10, 'J' => 44, 'K' => 9, 'L' => 18, 'M' => 10] as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }
        $ws->freezePane('A2');
        $ws->setAutoFilter('A1:M' . max(1, $r - 1));
        return $this->sendXlsx($book, 'Cheque_Cash_Lines_' . now()->format('Y-m-d') . '.xlsx');
    }

    // ------------------------------------------------------------------------------------------------------ helpers

    private function settings(int $sid, bool $lock = false)
    {
        DB::table('rent_request_settings')->insertOrIgnore([
            'store_id' => $sid, 'next_serial' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $q = \App\Models\RentRequestSetting::where('store_id', $sid);
        return $lock ? $q->lockForUpdate()->first() : $q->first();
    }

    /** next Sl.No of a month: 1 when the month has no request yet, else the last Sl.No used in that month + 1 */
    private function monthNextSerial(int $sid, string $period): int
    {
        $max = DB::table('rent_cheque_entries as e')->join('rent_requests as r', 'r.id', '=', 'e.request_id')
            ->where('r.store_id', $sid)->where('r.period', $period)->where('r.is_opening', 0)->whereNull('e.deleted_at')
            ->max('e.serial_no');
        return (int) $max + 1;
    }

    /** lines without a contract (imported, or entered before contracts existed): one contract per tenant + building + unit */
    private function ensureContracts(int $sid): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('rent_cheque_entries', 'contract_id')) return;
            $groups = DB::table('rent_cheque_entries')->where('store_id', $sid)->whereNull('deleted_at')->whereNull('contract_id')
                ->select('tenant_name', 'building', 'unit_no', DB::raw('MIN(bank) bank'), DB::raw('MIN(cheque_date) d1'), DB::raw('MAX(cheque_date) d2'))
                ->groupBy('tenant_name', 'building', 'unit_no')->get();
            foreach ($groups as $g) {
                DB::transaction(function () use ($sid, $g) {
                    $c = RentContract::where('store_id', $sid)->where('tenant_name', $g->tenant_name)
                        ->where(fn ($q) => $g->building === null ? $q->whereNull('building') : $q->where('building', $g->building))
                        ->where(fn ($q) => $g->unit_no === null ? $q->whereNull('unit_no') : $q->where('unit_no', $g->unit_no))
                        ->orderBy('id')->first();
                    if (!$c) {
                        $c = RentContract::create([
                            'store_id' => $sid, 'contract_no' => $this->nextContractNo($sid), 'tenant_name' => $g->tenant_name,
                            'building' => $g->building, 'unit_no' => $g->unit_no, 'bank' => $g->bank,
                            'start_date' => $g->d1, 'end_date' => $g->d2, 'created_by' => Auth::id(),
                        ]);
                    }
                    DB::table('rent_cheque_entries')->where('store_id', $sid)->whereNull('contract_id')->whereNull('deleted_at')
                        ->where('tenant_name', $g->tenant_name)
                        ->where(fn ($q) => $g->building === null ? $q->whereNull('building') : $q->where('building', $g->building))
                        ->where(fn ($q) => $g->unit_no === null ? $q->whereNull('unit_no') : $q->where('unit_no', $g->unit_no))
                        ->update(['contract_id' => $c->id]);
                });
            }
        } catch (\Throwable $e) {
            Log::error('Rent requests: grouping lines into contracts failed: ' . $e->getMessage(), ['store_id' => $sid]);
        }
    }

    /** RC-00001, RC-00002 ... per company (the settings row is locked: two users never get the same number) */
    private function nextContractNo(int $sid): string
    {
        $s = $this->settings($sid, true);
        $n = max(1, (int) ($s->next_contract_no ?? 1));
        while (RentContract::withTrashed()->where('store_id', $sid)->where('contract_no', 'RC-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT))->exists()) $n++;
        $s->next_contract_no = $n + 1;
        $s->save();
        return 'RC-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    /** in a request given to the landlord (lines "sent before Mobiz" may still be corrected) */
    private function isLocked(RentChequeEntry $e): bool
    {
        return $e->request_id && !optional($e->request)->is_opening;
    }

    /** the company's date format as an Excel number format (d-M-Y -> dd-mmm-yyyy, d/m/Y -> dd/mm/yyyy ...) */
    private function xlFmt(): string
    {
        $f = function_exists('sys_date_format') ? sys_date_format() : 'd-M-Y';
        $x = strtr($f, ['d' => 'dd', 'j' => 'd', 'M' => 'mmm', 'F' => 'mmmm', 'm' => 'mm', 'n' => 'm', 'Y' => 'yyyy', 'y' => 'yy']);
        return preg_match('/^[dmy\/\-\.\s,]+$/', $x) ? $x : 'dd-mmm-yyyy';
    }

    private function fmtHint(): string
    {
        return function_exists('sys_date') ? sys_date(now()) : now()->format('d-M-Y');
    }

    private function refreshTotals(RentRequest $req): void
    {
        $agg = RentChequeEntry::where('request_id', $req->id)->selectRaw('COUNT(*) n, COALESCE(SUM(amount),0) t')->first();
        $req->line_count = (int) $agg->n;
        $req->total_amount = (float) $agg->t;
        $req->save();
    }

    private function lockedReason(RentChequeEntry $e): ?string
    {
        if (!$e->request_id) return null;
        $r = $e->request;
        if ($r && $r->is_opening) return null;   // sent before Mobiz: may be corrected
        return 'This line is in request ' . ($r->request_no ?? '') . ' (Sl.No ' . $e->serial_no . ') and cannot be changed. '
            . 'If that request is the last one generated and was not given to the landlord yet, undo it first.';
    }

    /** [Cheque|Cash, cheque_no] from the form's mode or (import) from what is typed as cheque no */
    private function typeAndNo($mode, $chequeNo): array
    {
        $no = $this->clean($chequeNo, 60);
        $up = strtoupper(preg_replace('/\s+/', ' ', $no));
        if ($mode === 'Cash deposit') return ['Cash', 'CASH DEPOSIT'];
        if ($mode === 'Bank transfer') return ['Cash', 'BANK TRANSFER'];
        if ($mode === 'auto' || $mode === 'Cheque') {
            if (in_array($up, self::CASH_WORDS, true) || str_starts_with($up, 'CASH') || str_contains($up, 'TRANSFER')) {
                return ['Cash', str_contains($up, 'TRANSFER') ? 'BANK TRANSFER' : 'CASH DEPOSIT'];
            }
        }
        return ['Cheque', $no];
    }

    private function headerMap($ws, int $r): array
    {
        $map = [];
        $hi = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($ws->getHighestColumn());
        for ($c = 1; $c <= min($hi, 30); $c++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $h = strtolower(preg_replace('/\s+/', ' ', (string) $ws->getCell($col . $r)->getValue()));
            if ($h === '') continue;
            if (!isset($map['tenant']) && str_contains($h, 'tenant')) $map['tenant'] = $col;
            elseif (!isset($map['building']) && (str_contains($h, 'building') || str_contains($h, 'tower'))) $map['building'] = $col;
            elseif (!isset($map['unit']) && str_contains($h, 'unit')) $map['unit'] = $col;
            elseif (!isset($map['cheque']) && (str_contains($h, 'cheque no') || str_contains($h, 'cheq no') || $h === 'cheque no')) $map['cheque'] = $col;
            elseif (!isset($map['date']) && str_contains($h, 'date')) $map['date'] = $col;
            elseif (!isset($map['amount']) && str_contains($h, 'amount')) $map['amount'] = $col;
            elseif (!isset($map['bank']) && str_contains($h, 'bank')) $map['bank'] = $col;
            elseif (!isset($map['details']) && (str_contains($h, 'detail') || str_contains($h, 'status') || str_contains($h, 'remark'))) $map['details'] = $col;
        }
        return $map;
    }

    private function xlDate($v): ?string
    {
        if ($v === null || $v === '') return null;
        if ($v instanceof \DateTimeInterface) return $v->format('Y-m-d');
        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {
            return XlDate::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        return $this->date((string) $v);
    }

    private function date($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') return null;
        $company = function_exists('sys_date_format') ? sys_date_format() : 'd-M-Y';   // the company's date format first
        foreach ([$company, 'Y-m-d', 'd-m-Y', 'd/m/Y', 'd.m.Y', 'd-M-Y', 'd M Y', 'Y/m/d', 'd-m-y', 'd/m/y'] as $f) {
            $d = \DateTime::createFromFormat('!' . $f, $v);
            $err = \DateTime::getLastErrors();
            if ($d && (!$err || ($err['warning_count'] === 0 && $err['error_count'] === 0))) {
                $y = (int) $d->format('Y');
                if ($y > 1990 && $y < 2100) return $d->format('Y-m-d');
            }
        }
        return null;
    }

    private function num($v): ?float
    {
        if ($v === null) return null;
        if (is_int($v) || is_float($v)) return round((float) $v, 2);
        $s = preg_replace('/[^0-9.\-]/', '', str_ireplace('aed', '', (string) $v));
        return $s === '' || !is_numeric($s) ? null : round((float) $s, 2);
    }

    private function clean($v, int $max): string
    {
        $s = trim(preg_replace('/\s+/', ' ', (string) ($v ?? '')));
        return mb_substr($s, 0, $max);
    }

    private function month($v): Carbon
    {
        try {
            if ($v && preg_match('/^\d{4}-\d{2}$/', $v)) return Carbon::createFromFormat('!Y-m', $v);
        } catch (\Throwable $e) { /* default */ }
        return Carbon::today()->startOfMonth();
    }

    private function distinctValues(int $sid, string $col)
    {
        return DB::table('rent_cheque_entries')->where('store_id', $sid)->whereNull('deleted_at')
            ->whereNotNull($col)->where($col, '<>', '')->distinct()->orderBy($col)->limit(500)->pluck($col);
    }

    private function styleHeader($ws, string $range): void
    {
        $st = $ws->getStyle($range);
        $st->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $st->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('3A4A63');
        $st->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    }

    private function sendXlsx(Spreadsheet $book, string $name)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rr');
        (new Xlsx($book))->save($tmp);
        return response()->download($tmp, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function logoUrl($store): ?string
    {
        $f = $store->logo ?? null;
        if (!is_string($f) || $f === '' || str_contains($f, '\\') || str_contains($f, ':')) return null;
        if (file_exists(public_path('uploads/store/' . $f))) return asset('uploads/store/' . $f);
        return config('app.asset_base_url') ? config('app.asset_base_url') . '/uploads/store/' . $f : null;
    }
}
