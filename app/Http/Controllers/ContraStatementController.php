<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * (2026-12-09) Supplier / customer contra statement: one statement for a supplier and the customer linked to it
 * (supplier_customers, the links Party Offset uses). Both ledgers in date order with one running net balance:
 * positive = they owe us, negative = we owe them.
 *
 * Read from the same outstanding tables as the statements of account (invoice_outstanding, supplier_outstanding).
 * Both tables already use the same sign for this: amount > 0 raises what the party owes us (our sales invoices,
 * our payments / debit notes to the supplier), amount < 0 lowers it (their receipts, credit notes, the supplier's
 * bills). A party offset (invoice_type PartyOffset) writes one row on each side (+amount supplier, -amount customer);
 * in the All transactions view the two are shown as one Contra line (debit and credit, net nil).
 */
class ContraStatementController extends Controller
{
    private function sid(): int { return (int) Auth::user()->store_id; }

    private function dec(): int
    {
        return (int) (\App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals') ?? 2);
    }

    /** the store's supplier-customer links with names */
    private function links()
    {
        return DB::table('supplier_customers as l')
            ->join('suppliers as s', 's.id', '=', 'l.supplier_id')
            ->join('customers as c', 'c.id', '=', 'l.customer_id')
            ->where('l.store_id', $this->sid())->whereNull('l.deleted_at')
            ->orderBy('c.name')
            ->get(['l.id', 'l.supplier_id', 'l.customer_id', 's.name as supplier', 'c.name as customer']);
    }

    public function index(Request $request)
    {
        return view('soa_contra.index', [
            'links' => $this->links(),
            'linkId' => (int) $request->input('link_id') ?: null,
            'from' => $request->input('from_date', now()->startOfYear()->toDateString()),
            'to' => $request->input('to_date', now()->toDateString()),
            'type' => $request->input('report_type', 'all') === 'outstanding' ? 'outstanding' : 'all',
        ]);
    }

    /** the statement for a link: [link, supplier, customer, opening, closing, rows, totals] */
    private function build(int $linkId, string $from, string $to, string $type): array
    {
        $sid = $this->sid();
        $link = DB::table('supplier_customers')->where('id', $linkId)->where('store_id', $sid)->whereNull('deleted_at')->first() ?? abort(404);
        $supplier = \App\Models\Supplier::where('store_id', $sid)->findOrFail($link->supplier_id);
        $customer = \App\Models\Customer::where('store_id', $sid)->findOrFail($link->customer_id);
        $dec = $this->dec();
        $out = $type === 'outstanding';
        $open = "ROUND(ABS(amount - paid), {$dec}) > 0";

        $sides = [
            'C' => fn () => DB::table('invoice_outstanding')->where('customer_id', $customer->id)->where('store_id', $sid)->where('status', 1),
            'S' => fn () => DB::table('supplier_outstanding')->where('supplier_id', $supplier->id)->where('store_id', $sid)->where('status', 1)->whereNull('deleted_at'),
        ];
        $opening = ['C' => 0.0, 'S' => 0.0]; $closing = ['C' => 0.0, 'S' => 0.0]; $rows = [];
        foreach ($sides as $k => $q) {
            $sum = $out ? 'COALESCE(SUM(amount - paid), 0)' : 'COALESCE(SUM(amount), 0)';
            $opening[$k] = (float) $q()->where('invoice_date', '<', $from)->when($out, fn ($x) => $x->whereRaw($open))->selectRaw("$sum as b")->value('b');
            $closing[$k] = (float) $q()->where('invoice_date', '<=', $to . ' 23:59:59')->when($out, fn ($x) => $x->whereRaw($open))->selectRaw("$sum as b")->value('b');
            $q()->whereBetween('invoice_date', [$from, $to . ' 23:59:59'])
                ->when($out, fn ($x) => $x->whereRaw($open), fn ($x) => $x->where('amount', '!=', 0))
                ->orderBy('invoice_date')->orderBy('id')
                ->get(['id', 'invoice_no', 'invoice_date', 'invoice_type', 'master_id', 'amount', 'paid', 'reference', 'other_reference', 'narration'])
                ->each(function ($r) use (&$rows, $k) {
                    $rows[] = ['side' => $k, 'date' => substr((string) $r->invoice_date, 0, 10), 'no' => (string) $r->invoice_no, 'type' => (string) $r->invoice_type,
                        'master' => (int) $r->master_id, 'amount' => (float) $r->amount, 'open' => (float) $r->amount - (float) $r->paid,
                        'oref' => trim((string) ($r->other_reference ?? '')), 'nar' => trim((string) ($r->narration ?? '')),
                        'text' => trim(implode(' · ', array_filter([$r->reference ?? '', $r->other_reference ?? '', $r->narration ?? ''], fn ($x) => trim((string) $x) !== '')))];
                });
        }

        // a party offset's two legs as one Contra line (All transactions: both legs are always there)
        if (!$out) {
            $legs = [];
            foreach ($rows as $i => $r) if ($r['type'] === 'PartyOffset' && $r['master']) $legs[$r['master']][$r['side']] = $i;
            foreach ($legs as $m => $pair) {
                if (!isset($pair['C'], $pair['S'])) continue;
                $s = $rows[$pair['S']]; $c = $rows[$pair['C']];
                $rows[$pair['S']] = ['side' => 'X', 'date' => $s['date'], 'no' => $s['no'], 'type' => 'PartyOffset', 'master' => $m,
                    'amount' => $s['amount'] + $c['amount'], 'open' => 0.0, 'dr' => max($s['amount'], 0) + max($c['amount'], 0),
                    'cr' => min($s['amount'], 0) + min($c['amount'], 0),
                    'text' => trim(implode(' · ', array_filter(['Party offset' . ($s['oref'] !== '' || $c['oref'] !== ''
                        ? ': supplier bills ' . ($s['oref'] ?: '—') . ' against customer invoices ' . ($c['oref'] ?: '—') : ''), $s['nar']])))];
                unset($rows[$pair['C']]);
            }
        }
        foreach ($rows as &$r) {
            if ($r['type'] === 'PartyOffset' && $r['side'] !== 'X') $r['contra'] = true;
            if (!isset($r['dr'])) { $r['dr'] = max($r['amount'], 0); $r['cr'] = min($r['amount'], 0); }
        }
        unset($r);
        usort($rows, fn ($a, $b) => [$a['date'], $a['side'] === 'X' ? 1 : 0, $a['no']] <=> [$b['date'], $b['side'] === 'X' ? 1 : 0, $b['no']]);

        $contra = (float) DB::table('party_offsets')->where('supplier_customer_id', $link->id)->where('store_id', $sid)
            ->where('status', 2)->whereNull('deleted_at')->whereBetween('in_date', [$from, $to . ' 23:59:59'])   // confirmed (1 draft, 0 cancelled)
            ->sum('amount');

        return compact('link', 'supplier', 'customer', 'opening', 'closing', 'rows', 'contra', 'from', 'to', 'type');
    }

    private function inputs(Request $request): array
    {
        $request->validate(['link_id' => 'required|integer', 'from_date' => 'required|date', 'to_date' => 'required|date', 'report_type' => 'nullable|in:all,outstanding']);
        $from = date('Y-m-d', strtotime($request->from_date)); $to = date('Y-m-d', strtotime($request->to_date));
        if ($from > $to) [$from, $to] = [$to, $from];
        return [(int) $request->link_id, $from, $to, $request->input('report_type') === 'outstanding' ? 'outstanding' : 'all'];
    }

    public function show(Request $request)
    {
        $d = $this->build(...$this->inputs($request));
        return view('soa_contra.print', $d + [
            'store' => \App\Models\Store::find($this->sid()),
            'currencyDecimals' => $this->dec(),
            'soaMeta' => ['key' => null, 'label' => 'Contra', 'id_input' => 'link_id', 'routes' => [], 'has_group' => false],
        ]);
    }

    /** the same statement as an Excel file */
    public function excel(Request $request)
    {
        $d = $this->build(...$this->inputs($request));
        $dec = $this->dec(); $fmt = '#,##0' . ($dec > 0 ? '.' . str_repeat('0', $dec) : '') . ';[Red]-#,##0' . ($dec > 0 ? '.' . str_repeat('0', $dec) : '');
        $out = $d['type'] === 'outstanding';
        $txt = fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? ' ' . $v : (string) $v;   // never read as a formula
        $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $ws = $ss->getActiveSheet(); $ws->setTitle('Contra statement');
        $store = \App\Models\Store::find($this->sid());
        $ws->setCellValue('A1', $store->invoice_company_name ?? $store->name ?? '');
        $ws->setCellValue('A2', 'Supplier / customer contra statement · ' . ($out ? 'Outstanding items' : 'All transactions') . ' · ' . sys_date($d['from']) . ' to ' . sys_date($d['to']));
        $ws->setCellValue('A3', $txt('Customer: ' . $d['customer']->name . '   Supplier: ' . $d['supplier']->name));
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $head = ['Date', 'Side', 'Reference', 'Details', 'Debit', 'Credit'];
        if ($out) $head[] = 'Open';
        $head[] = 'Balance';
        $ws->fromArray($head, null, 'A5');
        $last = chr(ord('A') + count($head) - 1);
        $ws->getStyle("A5:{$last}5")->getFont()->setBold(true);
        $ws->getStyle("A5:{$last}5")->getFill()->setFillType('solid')->getStartColor()->setARGB('FFEEF2FF');
        $bal = $d['opening']['C'] + $d['opening']['S'];
        $r = 6;
        $ws->fromArray(['', '', '', 'Opening balance'], null, "A{$r}"); $ws->setCellValue("{$last}{$r}", $bal); $ws->getStyle("A{$r}:{$last}{$r}")->getFont()->setBold(true); $r++;
        $sideTxt = ['C' => 'Customer', 'S' => 'Supplier', 'X' => 'Contra'];
        foreach ($d['rows'] as $x) {
            $bal += $out ? $x['open'] : $x['amount'];
            $line = [\PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(strtotime($x['date'])), $sideTxt[$x['side']] . (!empty($x['contra']) ? ' (contra)' : ''), $txt($x['no']), $txt($x['text']),
                $x['dr'] ?: null, $x['cr'] ? abs($x['cr']) : null];
            if ($out) $line[] = $x['open'];
            $line[] = $bal;
            $ws->fromArray($line, null, "A{$r}");
            $ws->getStyle("A{$r}")->getNumberFormat()->setFormatCode('dd-mmm-yyyy');
            $r++;
        }
        $ws->fromArray(['', '', '', 'Closing balance (positive: due to us, negative: we owe)'], null, "A{$r}"); $ws->setCellValue("{$last}{$r}", $bal);
        $ws->getStyle("A{$r}:{$last}{$r}")->getFont()->setBold(true);
        $ws->getStyle("E6:{$last}{$r}")->getNumberFormat()->setFormatCode($fmt);
        foreach (['A' => 13, 'B' => 16, 'C' => 16, 'D' => 60] as $c => $w) $ws->getColumnDimension($c)->setWidth($w);
        foreach (range('E', $last) as $c) $ws->getColumnDimension($c)->setWidth(16);
        $ws->freezePane('A6');
        $name = 'Contra_statement_' . preg_replace('/[^A-Za-z0-9]+/', '_', $d['customer']->name) . '_' . date('Y-m-d') . '.xlsx';
        return response()->streamDownload(function () use ($ss) { (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss))->save('php://output'); }, $name,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
