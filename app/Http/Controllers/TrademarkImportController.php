<?php

namespace App\Http\Controllers;

use App\Models\Trademark;
use App\Models\TrademarkStatusLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * (2026-12-05) Import a client's existing trademarks from Excel or CSV: download the template, upload, check every row
 * (client, class, country, status, dates) in a preview, then import the good rows. The renewal date is filled in
 * (application date + 10 years) for filed and registered marks that have none. Clients must exist already.
 */
class TrademarkImportController extends Controller
{
    private const COLS = ['client', 'trademark', 'mark_type', 'class', 'country', 'status', 'application_no', 'application_date',
        'publication_date', 'registration_no', 'registration_date', 'renewal_date', 'applicant', 'goods_services', 'notes'];
    private const HEAD = ['Client *', 'Trademark *', 'Mark type', 'Class *', 'Country *', 'Status', 'Application no', 'Application date',
        'Publication date', 'Registration no', 'Registration date', 'Renewal date', 'Applicant (if not the client)', 'Goods / services', 'Notes'];

    private function sid(): int { return (int) Auth::user()->store_id; }

    public function form()
    {
        return view('trademarks.import', ['rows' => session('tm_import.rows'), 'file' => session('tm_import.file')]);
    }

    public function template()
    {
        $x = new Spreadsheet(); $s = $x->getActiveSheet(); $s->setTitle('Trademarks');
        $s->fromArray([self::HEAD], null, 'A1');
        $s->fromArray([['Al Waha Foods LLC', 'AURORA', 'Word & logo', '43', 'United Arab Emirates', 'Registered', 'UAE-2016-118233', '2016-03-14', '2016-08-02', 'REG-338120', '2017-01-10', '', '', 'Restaurant and café services', '']], null, 'A2');
        $s->getStyle('A1:O1')->getFont()->setBold(true);
        foreach (range('A', 'O') as $c) $s->getColumnDimension($c)->setAutoSize(true);
        $n = $x->createSheet(); $n->setTitle('Help');
        $n->fromArray([['Column', 'What to put'], ['Client *', 'The client\'s name exactly as in the system'], ['Trademark *', 'The mark'], ['Mark type', implode(', ', Trademark::MARK_TYPES)],
            ['Class *', 'The class number (1-45) or its name in Trademark classes'], ['Country *', 'The country name'], ['Status', implode(', ', Trademark::getStatuses()) . ' (New when empty)'],
            ['Dates', 'YYYY-MM-DD or a date cell'], ['Renewal date', 'Empty: application date + 10 years for filed and registered marks'], ['Applicant', 'Only when the owner is not the client']], null, 'A1');
        $n->getStyle('A1:B1')->getFont()->setBold(true); $n->getColumnDimension('A')->setWidth(18); $n->getColumnDimension('B')->setWidth(90);
        $x->setActiveSheetIndex(0);
        return response()->streamDownload(fn () => (new Xlsx($x))->save('php://output'), 'trademark_import_template.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function preview(Request $request)
    {
        $request->validate(['file' => 'required|file|max:10240|mimes:xlsx,xls,csv,txt']);
        try {
            $ext = strtolower((string) $request->file('file')->getClientOriginalExtension());
            $book = IOFactory::createReader(in_array($ext, ['csv', 'txt'], true) ? 'Csv' : ($ext === 'xls' ? 'Xls' : 'Xlsx'))->load($request->file('file')->getRealPath());
            $raw = $book->getSheet(0)->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            return back()->with('error', 'The file could not be read. Use the template (Excel or CSV).');
        }
        $raw = array_values(array_filter($raw, fn ($r) => count(array_filter((array) $r, fn ($v) => trim((string) $v) !== '')) > 0));
        if (count($raw) < 2) return back()->with('error', 'The file has no rows under the header.');
        // columns by header name (so the order can differ), else by position
        $map = []; $head = array_map(fn ($h) => strtolower(trim(preg_replace('/[^a-z ]/i', '', (string) $h))), $raw[0]);
        foreach (self::HEAD as $i => $h) {
            $k = strtolower(trim(preg_replace('/[^a-z ]/i', '', $h)));
            $pos = array_search($k, $head, true);
            if ($pos === false) foreach ($head as $p => $hh) if ($hh !== '' && str_starts_with($k, $hh)) { $pos = $p; break; }
            $map[self::COLS[$i]] = $pos === false ? null : $pos;
        }
        if ($map['client'] === null && $map['trademark'] === null) {   // no header names recognised: the template's column order
            foreach (self::COLS as $i => $c) $map[$c] = $i;
        }
        $sid = $this->sid();
        $customers = DB::table('customers')->where('store_id', $sid)->get(['id', 'name'])->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->name)) => $c->id]);
        $classes = DB::table('class_masters')->where('store_id', $sid)->whereNull('deleted_at')->get(['id', 'name']);
        $classBy = []; foreach ($classes as $c) { $classBy[mb_strtolower(trim($c->name))] = $c->id; if ($n = JobSetupController::classNo($c->name)) $classBy[(string) $n] = $c->id; }
        $countries = DB::table('country')->get(['id', 'name'])->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->name)) => $c->id]);
        $alias = ['uae' => 'united arab emirates', 'ksa' => 'saudi arabia', 'usa' => 'united states', 'uk' => 'united kingdom'];
        $statuses = collect(Trademark::getStatuses())->mapWithKeys(fn ($s) => [mb_strtolower($s) => $s]);
        $types = collect(Trademark::MARK_TYPES)->mapWithKeys(fn ($s) => [mb_strtolower($s) => $s]);
        $existing = DB::table('trademarks')->where('store_id', $sid)->whereNull('deleted_at')->get(['customer_id', 'trademark', 'class_id', 'country_id'])
            ->map(fn ($t) => $t->customer_id . '|' . mb_strtolower(trim($t->trademark)) . '|' . $t->class_id . '|' . $t->country_id)->flip();

        $rows = []; $seen = [];
        foreach (array_slice($raw, 1) as $n => $r) {
            $g = fn ($k) => $map[$k] === null ? '' : trim((string) ($r[$map[$k]] ?? ''));
            $errs = [];
            $client = $g('client'); $cid = $customers[mb_strtolower($client)] ?? null;
            if ($client === '') $errs[] = 'client missing'; elseif (!$cid) $errs[] = 'client "' . $client . '" not found';
            $mark = $g('trademark'); if ($mark === '') $errs[] = 'trademark missing';
            $cl = $g('class'); $clKey = mb_strtolower(preg_replace('/^class\s*/i', '', $cl)); $clid = $classBy[$clKey] ?? ($classBy[mb_strtolower($cl)] ?? null);
            if ($cl === '') $errs[] = 'class missing'; elseif (!$clid) $errs[] = 'class "' . $cl . '" not found';
            $co = $g('country'); $coKey = mb_strtolower($co); $coid = $countries[$coKey] ?? ($countries[$alias[$coKey] ?? ''] ?? null);
            if ($co === '') $errs[] = 'country missing'; elseif (!$coid) $errs[] = 'country "' . $co . '" not found';
            $st = $g('status') === '' ? 'New' : ($statuses[mb_strtolower($g('status'))] ?? null); if (!$st) $errs[] = 'status "' . $g('status') . '" unknown';
            $mt = $g('mark_type') === '' ? null : ($types[mb_strtolower($g('mark_type'))] ?? null); if ($g('mark_type') !== '' && !$mt) $errs[] = 'mark type "' . $g('mark_type') . '" unknown';
            $dates = [];
            foreach (['application_date', 'publication_date', 'registration_date', 'renewal_date'] as $dk) {
                $v = $map[$dk] === null ? null : ($r[$map[$dk]] ?? null); $dates[$dk] = null;
                if ($v === null || trim((string) $v) === '') continue;
                try {
                    $dates[$dk] = is_numeric($v) ? XlsDate::excelToDateTimeObject((float) $v)->format('Y-m-d') : \Carbon\Carbon::parse(str_replace('/', '-', (string) $v))->format('Y-m-d');
                } catch (\Throwable $e) { $errs[] = str_replace('_', ' ', $dk) . ' "' . $v . '" is not a date'; }
            }
            if ($st && in_array($st, ['Filed', 'Under Examination', 'Published', 'Registered'], true) && ($g('application_no') === '' || !$dates['application_date'])) $errs[] = 'filed marks need the application no and date';
            $auto = false;
            if (!$dates['renewal_date'] && $dates['application_date'] && in_array($st, ['Filed', 'Under Examination', 'Published', 'Registered'], true)) {
                $dates['renewal_date'] = \Carbon\Carbon::parse($dates['application_date'])->addYears(Trademark::TERM_YEARS)->format('Y-m-d'); $auto = true;
            }
            $key = $cid . '|' . mb_strtolower($mark) . '|' . $clid . '|' . $coid;
            $dup = $cid && $mark !== '' && (isset($existing[$key]) || isset($seen[$key]));
            if ($dup) $errs[] = isset($seen[$key]) ? 'repeated in the file' : 'already in the system';
            $seen[$key] = true;
            $rows[] = ['line' => $n + 2, 'client' => $client, 'customer_id' => $cid, 'trademark' => $mark, 'mark_type' => $mt, 'class' => $cl, 'class_id' => $clid, 'country' => $co, 'country_id' => $coid,
                'status' => $st, 'application_no' => $g('application_no') ?: null, 'registration_no' => $g('registration_no') ?: null, 'applicant_name' => $g('applicant') ?: null,
                'goods_services' => $g('goods_services') ?: null, 'notes' => $g('notes') ?: null, 'auto_renewal' => $auto, 'errors' => $errs, 'skip' => $dup] + $dates;
        }
        session(['tm_import.rows' => $rows, 'tm_import.file' => $request->file('file')->getClientOriginalName()]);
        return redirect()->route('trademarks.import');
    }

    public function confirm()
    {
        $rows = collect(session('tm_import.rows', []));
        $ok = $rows->filter(fn ($r) => !$r['errors']);
        if (!$ok->count()) return redirect()->route('trademarks.import')->with('error', 'No row is ready to import.');
        $sid = $this->sid(); $uid = (int) Auth::id(); $n = 0;
        DB::transaction(function () use ($ok, $sid, $uid, &$n) {
            foreach ($ok as $r) {
                $t = Trademark::create(['store_id' => $sid, 'user_id' => $uid, 'customer_id' => $r['customer_id'], 'trademark' => $r['trademark'], 'mark_type' => $r['mark_type'],
                    'class_id' => $r['class_id'], 'country_id' => $r['country_id'], 'status' => $r['status'], 'application_no' => $r['application_no'], 'application_date' => $r['application_date'],
                    'publication_date' => $r['publication_date'], 'registration_no' => $r['registration_no'], 'registration_date' => $r['registration_date'], 'renewal_date' => $r['renewal_date'],
                    'applicant_name' => $r['applicant_name'], 'goods_services' => $r['goods_services'], 'notes' => $r['notes']]);
                TrademarkStatusLog::record($t, null, $t->status, 'Imported from ' . (session('tm_import.file') ?: 'a file'));
                $n++;
            }
        });
        session()->forget(['tm_import.rows', 'tm_import.file']);
        return redirect()->route('trademarks.index')->with('success', $n . ' trademark(s) imported.' . ($rows->count() > $n ? ' ' . ($rows->count() - $n) . ' row(s) were left out.' : ''));
    }

    public function clear()
    {
        session()->forget(['tm_import.rows', 'tm_import.file']);
        return redirect()->route('trademarks.import');
    }
}
