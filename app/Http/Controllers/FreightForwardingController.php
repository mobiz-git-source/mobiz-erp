<?php

namespace App\Http\Controllers;

use App\Models\AsnHeader;
use App\Models\AsnSubheader;
use App\Models\ChargeMaster;
use App\Models\Customer;
use App\Models\InvoiceNumber;
use App\Models\JobOrder;
use App\Models\JobOrderDetail;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Freight forwarding (2026-11-12): sea FCL / LCL, air, road and courier shipments — import, export,
 * cross-trade, transshipment and domestic — with parties, routing, containers, milestones, documents,
 * cost / sell charges and profit. A shipment can be created by hand or from an uploaded BL / AWB / CMR
 * (text PDF), is billed through job order → invoice (VAT + GL), and an import can open an ASN in WMS.
 * (2026-11-16) Renamed from ForwardingController - one of the three controllers (MobizErp, FreightForwarding, Wms).
 */
class FreightForwardingController extends Controller
{
    public const MODES = ['sea_fcl' => 'Sea FCL', 'sea_lcl' => 'Sea LCL', 'air' => 'Air', 'road' => 'Road', 'courier' => 'Courier'];
    public const DIRECTIONS = ['import' => 'Import', 'export' => 'Export', 'cross_trade' => 'Cross-trade', 'transshipment' => 'Transshipment', 'domestic' => 'Domestic'];
    public const STATUSES = ['booked' => 'Booked', 'in_transit' => 'In transit', 'arrived' => 'Arrived', 'customs' => 'At customs', 'cleared' => 'Cleared',
        'delivered' => 'Delivered', 'closed' => 'Closed', 'cancelled' => 'Cancelled'];
    public const SERVICES = ['freight' => 'Freight', 'customs' => 'Customs clearance', 'transport' => 'Transport / trucking', 'warehousing' => 'Warehousing',
        'insurance' => 'Insurance', 'documentation' => 'Documentation'];
    public const INCOTERMS = ['EXW', 'FCA', 'FAS', 'FOB', 'CFR', 'CIF', 'CPT', 'CIP', 'DAP', 'DPU', 'DDP'];
    public const CONTAINER_TYPES = ['20GP', '40GP', '40HC', '45HC', '20RF', '40RF', '20OT', '40OT', '20FR', '40FR', '20TK'];
    public const DOC_TYPES = ['BL' => 'Bill of lading', 'AWB' => 'Air waybill', 'CMR' => 'CMR / road waybill', 'INV' => 'Commercial invoice', 'PL' => 'Packing list',
        'CO' => 'Certificate of origin', 'BOE' => 'Bill of entry', 'DO' => 'Delivery order', 'INS' => 'Insurance', 'OTHER' => 'Other'];
    /** milestone => status it moves the shipment to */
    public const EVENTS = ['Booking confirmed' => 'booked', 'Cargo received' => 'booked', 'Stuffed / loaded' => 'booked', 'Departed' => 'in_transit',
        'Transshipped' => 'in_transit', 'Arrived' => 'arrived', 'Delivery order issued' => 'arrived', 'Customs declared' => 'customs',
        'Customs cleared' => 'cleared', 'Out for delivery' => 'cleared', 'Delivered' => 'delivered', 'Empty returned' => 'delivered', 'Note' => null];

    // ---------------------------------------------------------------- helpers
    private function sid(): int { return (int) Auth::user()->store_id; }

    private function ready(): bool
    {
        static $r; return $r ??= Schema::hasTable('ff_shipments') && Schema::hasTable('ff_charges');
    }

    private function dec(): int
    {
        $d = \App\Models\Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals');
        return $d === null ? 2 : (int) $d;
    }

    private function q($v): string { return rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0'; }

    private function ship(int $id)
    {
        $s = DB::table('ff_shipments')->where('store_id', $this->sid())->whereNull('deleted_at')->where('id', $id)->first();
        abort_unless($s, 404);
        return $s;
    }

    private function nextJobNo(): string
    {
        $key = 'ff_job_' . $this->sid() . '_' . now()->format('y');
        DB::table('system_counters')->insertOrIgnore(['counter_key' => $key, 'value' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $n = (int) \App\Models\SystemCounter::next($key);
        return 'FF' . now()->format('y') . '-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    /** Labels that change with the transport mode. */
    public static function labels(string $mode): array
    {
        return match ($mode) {
            'air' => ['master' => 'MAWB no', 'house' => 'HAWB no', 'carrier' => 'Airline', 'vessel' => 'Aircraft', 'voyage' => 'Flight no', 'pol' => 'Airport of departure', 'pod' => 'Airport of destination'],
            'road' => ['master' => 'CMR / waybill no', 'house' => 'House waybill', 'carrier' => 'Transporter', 'vessel' => 'Truck / trailer no', 'voyage' => 'Trip / driver', 'pol' => 'Loading point / border', 'pod' => 'Destination / border'],
            'courier' => ['master' => 'Master AWB', 'house' => 'Tracking no', 'carrier' => 'Courier', 'vessel' => 'Service', 'voyage' => 'Reference', 'pol' => 'Origin', 'pod' => 'Destination'],
            default => ['master' => 'MBL no', 'house' => 'HBL no', 'carrier' => 'Shipping line', 'vessel' => 'Vessel', 'voyage' => 'Voyage', 'pol' => 'Port of loading', 'pod' => 'Port of discharge'],
        };
    }

    /** Air: chargeable kg = max(gross, CBM x 167). LCL: W/M = max(CBM, tonnes). */
    private function chargeable(string $mode, $kg, $cbm): ?float
    {
        $kg = (float) $kg; $cbm = (float) $cbm;
        if ($mode === 'air' || $mode === 'courier') return round(max($kg, $cbm * 167), 3);
        if ($mode === 'sea_lcl') return round(max($cbm, $kg / 1000), 3);
        return null;
    }

    // ---------------------------------------------------------------- list
    public function index(Request $request)
    {
        if (!$this->ready()) return view('freight.index', ['ready' => false, 'rows' => collect(), 'kpi' => [], 'customers' => collect()]);
        $sid = $this->sid();
        $rows = DB::table('ff_shipments as s')->leftJoin('customers as c', 'c.id', '=', 's.customer_id')
            ->where('s.store_id', $sid)->whereNull('s.deleted_at')
            ->when($request->customer_id, fn ($q) => $q->where('s.customer_id', $request->customer_id))
            ->orderByDesc('s.id')->limit(1000)->get(['s.*', 'c.name as customer']);
        $money = DB::table('ff_charges')->whereIn('shipment_id', $rows->pluck('id'))->groupBy('shipment_id')
            ->selectRaw('shipment_id, SUM(qty * sell_rate * ex_rate) sell, SUM(qty * cost_rate * ex_rate) cost, SUM(CASE WHEN job_order_id IS NULL AND sell_rate > 0 THEN 1 ELSE 0 END) unbilled')
            ->get()->keyBy('shipment_id');
        $ctrRows = DB::table('ff_containers')->whereIn('shipment_id', $rows->pluck('id'))->get(['shipment_id', 'container_no'])->groupBy('shipment_id');
        foreach ($rows as $r) {
            $m = $money->get($r->id);
            $r->sell = (float) ($m->sell ?? 0); $r->cost = (float) ($m->cost ?? 0); $r->unbilled = (int) ($m->unbilled ?? 0); $r->containers = $ctrRows->get($r->id, collect())->count();
            $r->ctr_nos = $ctrRows->get($r->id, collect())->pluck('container_no')->implode(' ');
        }
        $open = $rows->whereNotIn('status', ['closed', 'cancelled', 'delivered']);
        $kpi = [
            'open' => $open->count(),
            'transit' => $rows->where('status', 'in_transit')->count(),
            'arriving' => $open->filter(fn ($r) => $r->eta && $r->eta >= now()->toDateString() && $r->eta <= now()->addDays(7)->toDateString() && !$r->ata)->count(),
            'unbilled' => $rows->filter(fn ($r) => $r->unbilled > 0)->count(),
            'profit_month' => $rows->filter(fn ($r) => substr((string) $r->created_at, 0, 7) === now()->format('Y-m'))->sum(fn ($r) => $r->sell - $r->cost),
        ];
        return view('freight.index', ['ready' => true, 'rows' => $rows, 'kpi' => $kpi, 'dec' => $this->dec(),
            'customers' => Customer::store()->orderBy('name')->get(['id', 'name'])]);
    }

    // ---------------------------------------------------------------- create / edit
    public function create(Request $request)
    {
        $pre = (array) session('ff_prefill', []);
        // a plain "new shipment" (not straight from an upload, not a failed save) must not pick up an old upload
        if (!$pre && !old('mode')) session()->forget(['ff_prefill_text', 'ff_tmpfile']);
        $s = (object) array_merge(['mode' => $request->input('mode', 'sea_fcl'), 'direction' => $request->input('direction', 'import'), 'status' => 'booked',
            'services' => 'freight', 'freight_terms' => 'prepaid'], $pre);
        $containers = $pre['containers'] ?? [];
        return $this->form($s, $containers, $pre ? (session('ff_prefill_note') ?: null) : null);
    }

    public function edit($id)
    {
        $s = $this->ship((int) $id);
        $containers = DB::table('ff_containers')->where('shipment_id', $s->id)->orderBy('id')->get()->map(fn ($c) => (array) $c)->all();
        return $this->form($s, $containers, null);
    }

    private function form($s, array $containers, ?string $note)
    {
        return view('freight.form', ['s' => $s, 'containers' => $containers, 'note' => $note, 'ready' => $this->ready(),
            'customers' => Customer::store()->orderBy('name')->get(['id', 'name']),
            'ports' => \App\Models\PortMaster::store()->orderBy('name')->get()->map(fn ($p) => $p->name ?? $p->port_name ?? null)->filter()->values()]);
    }

    /**
     * (2026-11-21) Standard locations for port / place boxes on any page (freight shipment, ASN, export invoice), searched
     * as the user types: sea = UN/LOCODE sea ports, air / courier = IATA airports, "any" = both. Matches the code, the
     * name, the city or the country; best first. Route std.locations (no menu needed: reference data only).
     * Each value is what goes into the box, e.g. "Jebel Ali, AE (AEJEA)" or "Dubai International Airport, AE (DXB)".
     */
    public function locations(Request $request)
    {
        // mode: a freight mode (sea_fcl, air ...), an export "Mode of transport" text (Sea Freight, Air Freight ...) or
        // "any" (sea ports and airports together, e.g. ASN). Road has no standard list.
        $m = strtolower(trim((string) $request->input('mode', 'any')));
        $kinds = str_contains($m, 'road') ? [] : ((str_contains($m, 'air') || str_contains($m, 'courier')) ? ['air'] : (str_contains($m, 'sea') ? ['sea'] : ['sea', 'air']));
        if (!$kinds) return response()->json([]);
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 2) return response()->json([]);
        if (!\Illuminate\Support\Facades\Schema::hasTable('std_locations')) {
            return response()->json(['error' => 'Standard codes are not loaded yet: run php artisan std-locations:import'], 503);
        }
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
        $rows = DB::table('std_locations')->whereIn('kind', $kinds)
            ->where(function ($w) use ($like) {
                $w->where('code', 'like', $like . '%')->orWhere('name', 'like', '%' . $like . '%')
                  ->orWhere('city', 'like', $like . '%')->orWhere('country_name', 'like', $like . '%');
            })
            ->orderByRaw('code = ? DESC, code LIKE ? DESC, name LIKE ? DESC, city LIKE ? DESC, name', [$q, $like . '%', $like . '%', $like . '%'])
            ->limit(20)->get(['kind', 'code', 'name', 'city', 'country', 'country_name']);
        $both = count($kinds) > 1;
        return response()->json($rows->map(fn ($r) => [
            'v' => $r->name . ', ' . $r->country . ' (' . $r->code . ')', 'c' => $r->code, 'n' => $r->name,
            'l' => trim(($both ? ($r->kind === 'air' ? 'Airport · ' : 'Sea port · ') : '')
                . ($r->city && stripos($r->name, $r->city) === false ? $r->city . ' · ' : '') . ($r->country_name ?: $r->country)),
        ])->values());
    }

    public function store(Request $request) { return $this->save($request, null); }
    public function update(Request $request, $id) { return $this->save($request, (int) $id); }

    private function save(Request $request, ?int $id)
    {
        $v = $request->validate([
            'mode' => 'required|in:' . implode(',', array_keys(self::MODES)), 'direction' => 'required|in:' . implode(',', array_keys(self::DIRECTIONS)),
            'status' => 'required|in:' . implode(',', array_keys(self::STATUSES)), 'customer_id' => 'required|integer',
            'etd' => 'nullable|date', 'eta' => 'nullable|date', 'atd' => 'nullable|date', 'ata' => 'nullable|date', 'boe_date' => 'nullable|date',
            'packages' => 'nullable|numeric|min:0', 'gross_weight' => 'nullable|numeric|min:0', 'volume_cbm' => 'nullable|numeric|min:0',
            'cargo_value' => 'nullable|numeric|min:0', 'free_days' => 'nullable|integer|min:0',
            'containers' => 'array', 'containers.*.container_no' => 'nullable|string|max:20',
        ]);
        $fields = ['customer_ref', 'incoterm', 'shipper', 'consignee', 'notify_party', 'carrier', 'agent', 'vessel', 'voyage', 'booking_no', 'mbl_no', 'hbl_no',
            'place_of_receipt', 'pol', 'pod', 'place_of_delivery', 'freight_terms', 'commodity', 'hs_code', 'package_type', 'cargo_currency', 'temperature',
            'boe_no', 'do_no', 'remarks'];
        $row = [];
        foreach ($fields as $f) $row[$f] = ($t = trim((string) $request->input($f, ''))) === '' ? null : $t;
        foreach (['etd', 'eta', 'atd', 'ata', 'boe_date'] as $f) $row[$f] = $request->input($f) ?: null;
        foreach (['packages', 'gross_weight', 'volume_cbm', 'cargo_value'] as $f) $row[$f] = ($request->input($f) === null || $request->input($f) === '') ? null : (float) $request->input($f);
        $row['free_days'] = $request->input('free_days') === null || $request->input('free_days') === '' ? null : (int) $request->input('free_days');
        $row += ['mode' => $v['mode'], 'direction' => $v['direction'], 'status' => $v['status'], 'customer_id' => (int) $v['customer_id'],
            'services' => implode(',', array_intersect(array_keys(self::SERVICES), (array) $request->input('services', []))) ?: null,
            'dangerous_goods' => $request->boolean('dangerous_goods') ? 1 : 0, 'updated_at' => now()];

        $ctrs = collect($request->input('containers', []))->map(fn ($c) => [
            'container_no' => strtoupper(preg_replace('/\s+/', '', (string) ($c['container_no'] ?? ''))), 'size_type' => $c['size_type'] ?? null, 'seal_no' => $c['seal_no'] ?? null,
            'packages' => ($c['packages'] ?? '') === '' ? null : (float) $c['packages'], 'gross_weight' => ($c['gross_weight'] ?? '') === '' ? null : (float) $c['gross_weight'],
            'volume_cbm' => ($c['volume_cbm'] ?? '') === '' ? null : (float) $c['volume_cbm'],
        ])->filter(fn ($c) => $c['container_no'] !== '')->values();
        // totals from containers when the header is blank
        if ($ctrs->count()) {
            foreach (['packages', 'gross_weight', 'volume_cbm'] as $f) if ($row[$f] === null && $ctrs->sum($f) > 0) $row[$f] = $ctrs->sum($f);
        }
        $row['chargeable_weight'] = $this->chargeable($v['mode'], $row['gross_weight'], $row['volume_cbm']);

        // checks that keep the data usable
        $bad = [];
        foreach ($ctrs as $c) if (!preg_match('/^[A-Z]{4}\d{7}$/', $c['container_no'])) $bad[] = "container {$c['container_no']} (format ABCU1234567)";
        if ($ctrs->pluck('container_no')->duplicates()->count()) $bad[] = 'the same container twice';
        if ($row['etd'] && $row['eta'] && $row['eta'] < $row['etd']) $bad[] = 'ETA before ETD';
        if ($row['mode'] === 'sea_fcl' && $ctrs->isEmpty() && !in_array($row['status'], ['booked', 'cancelled'])) $bad[] = 'at least one container for a sea FCL shipment';
        if ($row['mbl_no'] && DB::table('ff_shipments')->where('store_id', $this->sid())->whereNull('deleted_at')->where('mbl_no', $row['mbl_no'])
                ->where('hbl_no', $row['hbl_no'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists()) {
            $bad[] = 'a different master / house number — this one is already on another shipment';
        }
        if ($bad) return back()->withInput()->with('error', 'Please check: ' . implode('; ', $bad) . '.');

        DB::beginTransaction();
        try {
            if ($id) {
                $this->ship($id);
                DB::table('ff_shipments')->where('id', $id)->update($row);
            } else {
                $row += ['store_id' => $this->sid(), 'job_no' => $this->nextJobNo(), 'source' => session('ff_tmpfile') ? 'upload' : 'manual',
                    'extracted_text' => session('ff_prefill_text'), 'user_id' => Auth::id(), 'created_at' => now()];
                $id = DB::table('ff_shipments')->insertGetId($row);
                DB::table('ff_events')->insert(['shipment_id' => $id, 'event' => 'Booking confirmed', 'event_at' => now(), 'remarks' => 'Shipment created',
                    'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
                // the uploaded BL / AWB becomes the shipment's first document
                if ($tmp = session('ff_tmpfile')) {
                    $dest = 'freight/' . $this->sid() . '/' . $id . '/' . basename($tmp['path']);
                    if (Storage::disk('local')->exists($tmp['path'])) Storage::disk('local')->move($tmp['path'], $dest);
                    DB::table('ff_documents')->insert(['shipment_id' => $id, 'doc_type' => $tmp['type'], 'file_path' => $dest, 'original_name' => $tmp['name'],
                        'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            DB::table('ff_containers')->where('shipment_id', $id)->delete();
            foreach ($ctrs as $c) DB::table('ff_containers')->insert($c + ['shipment_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Freight save: ' . $e->getMessage());
            return back()->withInput()->with('error', $e->getMessage());
        }
        session()->forget(['ff_prefill', 'ff_prefill_text', 'ff_prefill_note', 'ff_tmpfile']);
        return redirect()->route('ff.show', $id)->with('success', 'Shipment saved.');
    }

    // ---------------------------------------------------------------- upload BL / AWB / CMR
    public function upload()
    {
        $hasPdf = (bool) trim((string) @shell_exec('command -v pdftotext 2>/dev/null'));
        return view('freight.upload', ['hasPdf' => $hasPdf, 'ready' => $this->ready()]);
    }

    public function parse(Request $request)
    {
        $request->validate(['file' => 'required|file|max:15360|mimes:pdf,txt,jpg,jpeg,png', 'direction' => 'nullable|in:' . implode(',', array_keys(self::DIRECTIONS))]);
        $f = $request->file('file');
        $path = $f->store('freight/tmp/' . $this->sid(), 'local');
        $abs = Storage::disk('local')->path($path);
        $ext = strtolower($f->getClientOriginalExtension());
        $text = '';
        if ($ext === 'txt') {
            $text = (string) file_get_contents($abs);
        } elseif ($ext === 'pdf') {
            if (!trim((string) @shell_exec('command -v pdftotext 2>/dev/null'))) {
                return back()->with('error', 'Reading PDFs needs pdftotext on the server — run: apt install -y poppler-utils');
            }
            $text = (string) shell_exec('pdftotext -layout -enc UTF-8 ' . escapeshellarg($abs) . ' - 2>/dev/null');
        }
        $p = $this->extract($text);
        $found = collect($p)->except(['containers', 'kind'])->filter(fn ($v) => $v !== null && $v !== '')->count() + count($p['containers'] ?? []);
        $p['direction'] = $request->input('direction', 'import');
        $note = $text === '' ? 'The file was attached, but it has no readable text (scan or photo) — please fill the shipment in.'
            : ($found ? "Read {$found} field(s) from the " . ($p['kind'] ?? 'document') . ' — please check every value before saving (highlighted fields came from the document).'
                : 'The text could not be matched to bill of lading / air waybill fields — please fill the shipment in; the file is attached.');
        session()->flash('ff_prefill', array_merge($p, ['_from_doc' => array_keys(array_filter($p, fn ($v) => $v !== null && $v !== '' && $v !== []))]));
        session()->flash('ff_prefill_note', $note);
        session(['ff_prefill_text' => mb_substr($text, 0, 60000),
            'ff_tmpfile' => ['path' => $path, 'name' => $f->getClientOriginalName(), 'type' => ['air' => 'AWB', 'road' => 'CMR'][$p['mode'] ?? ''] ?? 'BL']]);
        return redirect()->route('ff.create');
    }

    /** Field extraction from BL / AWB / CMR text (pdftotext -layout). Best effort; the user reviews the form. */
    private function extract(string $t): array
    {
        $out = ['containers' => []];
        if (trim($t) === '') return $out;
        // (2026-11-25) one character = one column: curly quotes / dashes and accents to plain ASCII, so the columns of
        // the heading and value lines line up ("Carrier’s Reference" put the B/L no. 2 columns off)
        $t = strtr($t, ['’' => "'", '‘' => "'", '“' => '"', '”' => '"', '–' => '-', '—' => '-', '…' => '...', "\u{00A0}" => ' ', '³' => '3', '°' => 'o']);
        $t = preg_replace_callback('/[^\x00-\x7F]/u', function ($c) {
            $a = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $c[0]);
            return ($a !== false && strlen($a) === 1) ? $a : '?';
        }, $t) ?? $t;
        $T = preg_replace("/\r/", '', $t);
        $U = strtoupper($T);
        $isAir = (bool) preg_match('/AIR\s*WAY\s*BILL|AIRWAYBILL|\bAWB\b|AIRPORT OF DEPARTURE/', $U);
        $isRoad = !$isAir && (bool) preg_match('/\bCMR\b|CONSIGNMENT NOTE|ROAD\s+WAYBILL/', $U);
        $ctrNos = [];
        if (preg_match_all('/\b([A-Z]{3}[UJZ])\s?(\d{6})\s?-?\s?(\d)\b/', $U, $m, PREG_SET_ORDER)) foreach ($m as $x) $ctrNos[$x[1] . $x[2] . $x[3]] = true;
        $out['kind'] = $isAir ? 'air waybill' : ($isRoad ? 'road waybill' : 'bill of lading');
        $out['mode'] = $isAir ? 'air' : ($isRoad ? 'road' : (count($ctrNos) ? 'sea_fcl' : (preg_match('/\bLCL\b|CFS\s*\/\s*CFS/', $U) ? 'sea_lcl' : 'sea_fcl')));

        // (2026-11-25) value of a label: on the same line after it, or UNDER it in the same column. BLs are printed as
        // boxes, so pdftotext puts a heading row ("Ocean Vessel    Voy. No.    Port of Loading") over a value row; the
        // old reader took the start of the next line, i.e. the first column's value, and lost vessel / voyage / B/L no.
        $lines = explode("\n", $T);
        $heading = '/^(gross|net\s+weight|weight|measurement|no\.?\s+of|number\s+of|packages|marks|description|port\s+of|place\s+of|ocean\s+vessel|vessel|voy|freight|container|seal|kind\s+of|shipper|consignee|notify|b\/l|bill\s+of|booking|carrier|date|pre[- ]carriage|onward|export\s+ref|forwarding|for\s+delivery|delivery\s+agent|final\s+destination|type\s+of|movement|service|no\.?\s+of\s+original|place\s+and\s+date|signed|as\s+agent|page)\b/i';
        // the text under a label: the block (split on 2+ spaces) at its column; when that block starts well left of the
        // label (two boxes printed with one space between them, "15881430 HLCUKUL260879717"), the word under the label
        $segAt = function (string $ln, int $col, int $width) {
            if (!preg_match_all('/\S(?:.*?\S)?(?=\s{2,}|\s*$)/', $ln, $sg, PREG_OFFSET_CAPTURE)) return null;
            $best = null; $bestD = PHP_INT_MAX;
            foreach ($sg[0] as [$txt, $off]) {
                $end = $off + strlen($txt);
                if ($end < $col - 2 || $off > $col + $width + 14) continue;   // values are often right-aligned in their box
                $d = abs($off - $col);
                if ($d < $bestD) { $best = [$txt, $off]; $bestD = $d; }
            }
            if (!$best) return null;
            [$txt, $off] = $best;
            if ($off < $col - 3 && preg_match_all('/\S+/', $txt, $tk, PREG_OFFSET_CAPTURE)) {
                $pick = null;
                foreach ($tk[0] as [$w, $o]) if ($off + $o <= $col + 2 && $off + $o + strlen($w) >= $col) { $pick = substr($txt, $o); break; }   // the word across the label's column
                if ($pick === null) foreach ($tk[0] as [$w, $o]) if ($off + $o >= $col - 3) { $pick = substr($txt, $o); break; }
                if ($pick !== null) { $off = $col; $txt = $pick; }
            }
            return [$txt, $off];
        };
        $headingIn = '/\s(?:place|port)\s+of\s+\w+|\s[A-Z][A-Za-z\'’.\- ]{2,40}:\s*$/';
        $after = function (array $labels, int $max = 60, bool $firstWord = false) use ($lines, $heading, $headingIn, $segAt) {
            $clean = function ($v) use ($max, $firstWord, $heading) {
                $v = trim($v, " \t:.-#");
                if (preg_match($heading, $v)) return null;   // the next box's heading, not a value
                if ($firstWord && preg_match('/^\S+/', $v, $fw)) $v = $fw[0];
                if (mb_strlen($v) < 2 || preg_match('/^(no|nr|number|n\/a)$/i', $v) || preg_match($heading, $v)) return null;
                return mb_substr($v, 0, $max);
            };
            foreach ($labels as $l) {
                foreach ($lines as $i => $ln) {
                    if (!preg_match('/' . $l . '/i', $ln, $m, PREG_OFFSET_CAPTURE)) continue;
                    $col = $m[0][1]; $w = strlen($m[0][0]);
                    $rest = substr($ln, $col + $w);
                    // a heading, not the words inside a sentence ("the Place of Receipt or the Port of Loading")
                    if (!preg_match('/^\s*[-.]?\s*(?:no\.?|number|nr\.?)?\s*[:#]|^\s*$|^\s{2,}|^\s*[-.]?\s*(?:no\.?|number|nr\.?)\s*[.:]?\s/i', $rest)) continue;
                    $rest = preg_replace('/^[\s:.#\-]*(?:(?:no|nr)\b\.?|number)?[\s:.#\-]*/i', '', $rest);
                    if (preg_match('/^(\S(?:.*?\S)?)(?:\s{3,}|\s*$)/', $rest, $mm) && ($v = $clean(preg_replace($headingIn, '', $mm[1]))) !== null) return $v;
                    for ($j = $i + 1, $seen = 0; $j < count($lines) && $seen < 3; $j++) {
                        if (trim($lines[$j]) === '') continue;
                        $seen++;
                        $hit = $segAt($lines[$j], $col, $w);
                        if ($hit === null) continue;
                        [$v, $off] = $hit;
                        // the next box's heading in this column: this box is empty
                        if (preg_match($headingIn, ' ' . $v, $hm, PREG_OFFSET_CAPTURE)) {
                            if ($off + $hm[0][1] <= $col + $w + 2) break;
                            $v = substr($v, 0, $hm[0][1] - 1);
                        }
                        if (preg_match($heading, trim($v))) continue;   // a second heading line
                        if (($v = $clean($v)) !== null) return $v;
                    }
                }
            }
            return null;
        };
        $date = function (?string $v) {
            if (!$v || !preg_match('/(\d{1,2})[\/.\- ]([A-Za-z]{3,9}|\d{1,2})[\/.\- ,]+(\d{2,4})/', $v, $m)) return null;
            try {
                $y = strlen($m[3]) === 2 ? '20' . $m[3] : $m[3];
                $d = ctype_digit($m[2]) ? Carbon::createFromFormat('Y-m-d', $y . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT))   // day first (UAE)
                    : Carbon::parse($m[1] . ' ' . $m[2] . ' ' . $y);
                return $d->year >= 2000 && $d->year <= 2100 ? $d->toDateString() : null;
            } catch (\Throwable $e) { return null; }
        };
        // multi-line party block: lines after the label up to the next known label
        $block = function (string $label, array $stops) use ($T) {
            if (!preg_match('/^.*?' . $label . '.*$/im', $T, $m, PREG_OFFSET_CAPTURE)) return null;
            $start = $m[0][1]; $col = 0;
            foreach (explode('|', $label) as $alt) { $pos = stripos($m[0][0], $alt); if ($pos !== false) { $col = $pos; break; } }
            $lines = array_slice(explode("\n", substr($T, $start)), 1, 14);
            $got = []; $blank = 0;
            foreach ($lines as $ln) {
                $raw = substr($ln, $col, 55);
                // (2026-11-25) only text that starts in this box's column (text further right is another box)
                $seg = strlen($raw) - strlen(ltrim($raw)) > 8 ? '' : trim($raw);
                $seg = trim(preg_replace('/\s+(?:Carrier|Consignee|Shipper|Export|Forwarding|Notify|Booking|B\/L|Page|Place|Port|Vessel|Voyage)\b[\'a-z]*.*$/', '', $seg));
                // other boxes print in between (left margin, right columns): only a long gap ends the block
                if ($seg === '') { if ($got && ++$blank > 8) break; continue; }
                $blank = 0;
                if (preg_match('/^(' . implode('|', $stops) . ')/i', $seg)) break;
                if ($seg !== '') $got[] = preg_replace('/\s{2,}.*/', '', $seg);
                if (count($got) >= 6) break;
            }
            return $got ? implode("\n", $got) : null;
        };
        $stops = ['consignee', 'notify', 'also notify', 'pre-carriage', 'place of receipt', 'vessel', 'ocean vessel', 'port of', 'airport', 'issuing carrier', 'agent', 'for delivery', 'forwarding', 'carrier'];

        $out['shipper'] = $block('shipper|exporter|consignor|sender', $stops);
        $out['consignee'] = $block('consignee', array_merge($stops, ['shipper']));
        $out['notify_party'] = $block('notify', $stops);

        if ($isAir) {
            if (preg_match('/\b(\d{3})[- ]?(\d{4})\s?(\d{4})\b/', $T, $m)) $out['mbl_no'] = $m[1] . '-' . $m[2] . $m[3];
            if (preg_match('/HAWB\s*(?:NO\.?|NUMBER)?\s*[:#]?\s*([A-Z0-9-]{5,20})/i', $T, $m)) $out['hbl_no'] = $m[1];
            $out['pol'] = $after(['airport of departure', 'departure airport', 'origin']);
            $out['pod'] = $after(['airport of destination', 'destination airport', 'destination']);
            if (preg_match('/\b([A-Z0-9]{2})\s?(\d{2,4})\s*\/\s*(\d{1,2}\s?[A-Z]{3}|\d{1,2}[\/.-]\d{1,2})/i', $T, $m)) $out['voyage'] = strtoupper($m[1] . $m[2]);
            if (preg_match('/chargeable\s+weight[^\d]{0,40}([\d,]+(?:\.\d+)?)/i', $T, $m)) $out['chargeable_weight'] = (float) str_replace(',', '', $m[1]);
            if (preg_match('/(?:no\.?\s+of\s+pieces|pieces|pcs)[^\d]{0,30}(\d+)/i', $T, $m)) $out['packages'] = (float) $m[1];
            $out['carrier'] = $after(['issuing carrier', 'airline', 'carrier']);
            $out['commodity'] = $after(['nature and quantity of goods', 'nature of goods', 'description of goods'], 80);
        } else {
            $out['mbl_no'] = $isRoad ? $after(['cmr\s*no', 'consignment\s+note\s*no', 'waybill\s*no'])
                : $after(['m\s*b\s*\/?\s*l[\s\-]*(?:no\.?|number)', 'master\s*b\s*\/\s*l[\s\-]*(?:no\.?|number)?', 'b\s*\/\s*l[\s\-]*(?:no\.?|number|nr)', 'bill\s+of\s+lading\s*(?:no\.?|number)', 'sea\s*way\s*bill\s*(?:no\.?|number)', 'swb\s*(?:no\.?|number)', '\bbl\s*(?:no\.?|number)', 'waybill\s*(?:no\.?|number)'], 30);
            if (!$isRoad) {
                // carrier B/L numbers start with the line's code (MEDU…, MAEU…, COSU…): used when no label was found,
                // or when the "value" found is not one (e.g. the word ORIGINAL)
                $scac = 'MEDU|MSCU|MAEU|MRKU|SEAU|SUDU|COSU|CMDU|CMAU|HLCU|HLXU|ONEY|EGLV|OOLU|ZIMU|YMLU|YMJA|HDMU|PCIU|APLU|ANNU|WHLC|KMTU|SMLM|ESPU|GOSU|ARKU|IRSU|RCKI|NSAU|TSLU|SITU|CULU|EMKU|BMOU|SNKO|KKLU|MATS|SAFM|MCPU|UASC';
                $okBl = fn ($v) => $v && preg_match('/\d/', $v) && preg_match('/^[A-Z0-9][A-Z0-9\/-]{5,24}$/i', str_replace(' ', '', $v));
                if (!$okBl($out['mbl_no'] ?? null) && preg_match_all('/\b((?:' . $scac . ')[A-Z0-9]{6,14})\b/', $U, $bm)) {
                    foreach ($bm[1] as $cand) if (!isset($ctrNos[$cand]) && !preg_match('/^[A-Z]{3}U\d{7}$/', $cand)) { $out['mbl_no'] = $cand; break; }
                }
                if (!empty($out['mbl_no'])) $out['mbl_no'] = strtoupper(preg_replace('/\s+/', '', $out['mbl_no']));
                if (!$okBl($out['mbl_no'] ?? null)) $out['mbl_no'] = null;
                $out['hbl_no'] = $after(['house\s*b\s*\/\s*l\s*(?:no\.?|number)?', 'h\s*b\s*\/\s*l\s*(?:no\.?|number)?', 'hbl\s*(?:no\.?|number)?'], 30);
            }
            $out['booking_no'] = $after(['booking\s*(?:no\.?|ref\.?|reference|number)', 'carrier[\'’]?s\s+ref(?:erence)?\.?'], 30, true);

            // vessel and voyage: one box ("Vessel / Voyage") or two ("Ocean Vessel" | "Voy. No.")
            $vv = $after(['(?:ocean\s+)?vessel[ \t]*(?:\/|&|and)[ \t]*voy(?:age)?\.?(?:[ \t]*no\.?)?', 'vessel[ \t]{1,2}voy(?:age)?\.?(?:\s*no\.?)?'], 60);
            $vessel = $vv ?: $after(['ocean\s+vessel', 'vessel\s*name', 'name\s+of\s+vessel', '\bvessel(?:\(s\)|s)?', 'mother\s+vessel', 'feeder\s+vessel'], 45);
            $voyage = $vv ? null : $after(['voy(?:age)?[\s.\-]*(?:no\.?|number|nr\.?)', '(?<![\/&]\s)(?<![\/&])\bvoyage\b'], 20, true);   // its own box only
            if ($vessel) {
                // "MSC ANNA / FA432W", "MSC ANNA V.FA432W", "MSC ANNA VOY 041E" (not the V of a name: CSCL VENUS)
                $parts = preg_split('/\s*\/\s*|\s+V\.\s*|\s+V\s+(?=\S*\d)|\s+VOY(?:AGE)?\.?\s*(?:NO\.?\s*)?/i', $vessel, 2);
                $vessel = trim($parts[0], ' /');
                if (!$voyage && isset($parts[1]) && trim($parts[1]) !== '') $voyage = trim($parts[1]);
                if (!$voyage && preg_match('/^(.*?[A-Z].*?)\s+([0-9]{2,4}[A-Z]{0,2}|[A-Z]{0,3}[0-9]{2,4}[A-Z]?)$/i', $vessel, $m)) { $vessel = $m[1]; $voyage = $m[2]; }
            }
            $out['vessel'] = $vessel ? strtoupper($vessel) : null;
            $out['voyage'] = $voyage && preg_match('/\d/', $voyage) ? strtoupper(preg_replace('/\s+/', '', $voyage)) : null;
            $out['pol'] = $after(['port of loading', 'place of loading', 'loading port']);
            $out['pod'] = $after(['port of discharge', 'place of discharge', 'discharge port']);
            $out['place_of_receipt'] = $after(['place of receipt']);
            $out['place_of_delivery'] = $after(['place of delivery', 'final destination']);
            $out['carrier'] = $after(['shipping\s+line', 'ocean\s+carrier', '\bcarrier\b(?!\s*(?:\'s)?\s*(?:agent|receipt))']);
            $out['agent'] = $after(['delivery\s+agent', 'agent\s+at\s+(?:destination|discharge)', 'for\s+delivery\s+(?:of\s+goods\s+)?(?:please\s+)?apply\s+to'], 60);
            if (empty($out['place_of_receipt'] ?? null)) $out['place_of_receipt'] = null;
            $out['commodity'] = preg_match('/(?:SAID TO CONTAIN|\bS\.T\.C\.?|\bSTC\b)[ \t:]+([A-Z][A-Z0-9 ,&\/().-]{2,80}?)(?:\s{2,}|\d|\n|$)/i', $T, $cm)
                ? trim($cm[1]) : $after(['description of (?:packages and )?goods'], 80);
        }
        if (preg_match('/freight\s+(prepaid|collect)/i', $T, $m)) $out['freight_terms'] = strtolower($m[1]);
        // (2026-11-25) dates: on board / ETD and ETA, from the label's value (same line or the box below)
        $out['eta'] = $date($after(['\beta\b', 'estimated\s+(?:time\s+of\s+)?arrival', 'expected\s+arrival'], 30));
        if (!$out['eta'] && preg_match('/\bETA\b[^\n]{0,30}?(\d{1,2}[\/.\- ](?:\d{1,2}|[A-Za-z]{3,9})[\/.\- ]\d{2,4})/i', $T, $em)) $out['eta'] = $date($em[1]);
        $etd = $date($after(['shipped\s+on\s+board,?\s*(?:date)?', 'on\s+board\s+date', 'laden\s+on\s+board', '\betd\b', 'sailing\s+date', 'date\s+of\s+shipment'], 30));
        if ($etd) $out['etd'] = $etd;
        if (!isset($out['packages']) && preg_match('/\b(\d{1,6})\s*(PACKAGES|PKGS?|CTNS?|CARTONS|PALLETS?|PLTS?|BAGS|DRUMS|BOXES|CASES|PCS)\b/i', $T, $m)) {
            $out['packages'] = (float) $m[1]; $out['package_type'] = strtoupper($m[2]);
        }
        // (2026-11-25) a number with its unit after it, or printed under it ("10362.000" / "KGS" on the next line)
        $qtyUnit = function (string $unitRe) use ($lines) {
            foreach ($lines as $i => $ln) {
                if (preg_match('/([\d,]+(?:\.\d+)?)[ \t]*(?:' . $unitRe . ')\b/i', $ln, $m)) return (float) str_replace(',', '', $m[1]);
                $nx = $lines[$i + 1] ?? '';
                if (!preg_match_all('/\b(?:' . $unitRe . ')\b/i', $nx, $um, PREG_OFFSET_CAPTURE)) continue;
                if (!preg_match_all('/(?<![\w.,])(\d{1,3}(?:,\d{3})+(?:\.\d+)?|\d+\.\d+|\d{2,})(?![\w.,])/', $ln, $nm, PREG_OFFSET_CAPTURE)) continue;
                foreach ($um[0] as [$u, $uo]) foreach ($nm[1] as [$n, $no]) {
                    if ($uo >= $no - 4 && $uo <= $no + strlen($n) + 4) return (float) str_replace(',', '', $n);
                }
            }
            return null;
        };
        if (($gw = $qtyUnit('KGS?|KILOS?|KILOGRAMS?')) !== null) $out['gross_weight'] = $gw;
        if (($cb = $qtyUnit('CBM|M3|M³|CU\.?\s*M')) !== null) $out['volume_cbm'] = $cb;
        // (2026-11-25) commodity: the first real text in the "description of goods" column (not the container count,
        // "SLAC", the package count or a weight)
        if (!$isAir && (empty($out['commodity']) || preg_match('/\bCONT\b|CONTAINER|SLAC|^\d/i', (string) $out['commodity']))) {
            foreach ($lines as $i => $ln) {
                if (!preg_match('/description\s+of\s+(?:the\s+)?goods/i', $ln, $dm, PREG_OFFSET_CAPTURE)) continue;
                $dcol = $dm[0][1];
                if (preg_match('/(?:number\s+and\s+kind\s+of\s+packages|kind\s+of\s+packages|no\.?\s+of\s+p(?:ac)?k(?:a)?g(?:e)?s)[^\n]{0,20}$/i', substr($ln, 0, $dcol + 1), $pm, PREG_OFFSET_CAPTURE)) $dcol = $pm[0][1];
                for ($j = $i + 1; $j < min($i + 14, count($lines)) && empty($found); $j++) {
                    if (!preg_match_all('/\S(?:.*?\S)?(?=\s{2,}|\s*$)/', $lines[$j], $sg, PREG_OFFSET_CAPTURE)) continue;
                    foreach ($sg[0] as [$txt, $off]) {   // the blocks of this line in the packages / description columns
                        if ($off + strlen($txt) < $dcol - 2 || $off > $dcol + 70) continue;
                        $v = trim(preg_replace('/^\d+\s*(?:PALLETS?|PLTS?|CTNS?|CARTONS?|PKGS?|PACKAGES?|BAGS?|BOXES|CASES?|DRUMS?|PCS|PIECES|ROLLS?|CRATES?|BUNDLES?)\b\s*/i', '', $txt));
                        if ($v === '' || preg_match('/\bCONT\b|CONTAINER|SLAC|SHIPPER\S*\s+LOAD|SAID\s+TO\s+CONTAIN|^STC$|^=+$|^[\d.,\s]+(?:KGS?|M3|CBM)?$|^(KGS?|M3|CBM)$|\b\d+\s*X\s*\d{2}\s*\'/i', $v)) continue;
                        if (preg_match('/[A-Z]{3,}/i', $v)) { $out['commodity'] = mb_substr($v, 0, 120); $found = true; break; }
                    }
                }
                $found = null;
                break;
            }
        }
        if (preg_match('/\bHS\s*(?:CODE)?\s*[:.]?\s*(\d{4}[.\d]{0,8})/i', $T, $m)) $out['hs_code'] = $m[1];
        if (preg_match('/\b(EXW|FCA|FAS|FOB|CFR|CIF|CPT|CIP|DAP|DPU|DDP)\b/', $U, $m)) $out['incoterm'] = $m[1];
        if (preg_match('/\b(?:SHIPPED ON BOARD|ON BOARD DATE|DATE OF ISSUE|LADEN ON BOARD)[^\d]{0,20}(\d{1,2}[\/.-]\d{1,2}[\/.-]\d{2,4}|\d{1,2}[ -][A-Z]{3}[ -]\d{2,4})/i', $T, $m)) {
            $raw = str_replace(['.', '-'], '/', $m[1]);
            $d = preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4}$/', $raw) ? \DateTime::createFromFormat(strlen(explode('/', $raw)[2]) === 2 ? 'd/m/y' : 'd/m/Y', $raw) : null;   // day first (UAE)
            try { $out['etd'] = $d ? $d->format('Y-m-d') : Carbon::parse($m[1])->toDateString(); } catch (\Throwable $e) {}
        }

        // containers with size and seal from the same line
        foreach (array_keys($ctrNos) as $no) {
            $line = ''; $next = '';
            $ul = explode("\n", $U);
            foreach ($ul as $li => $ln) if (str_contains(preg_replace('/[\s-]/', '', $ln), $no)) { $line = $ln; $next = $ul[$li + 1] ?? ''; break; }
            $size = null;
            // (2026-11-25) the size is often printed under the container number
            if (preg_match('/\b(20|40|45)\s*\'?\s*(GP|DV|DC|HC|HQ|RF|RH|OT|FR|TK|STD)?\b/', $line, $m)
                || preg_match('/^\s*(?:\S+\s+){0,2}?(20|40|45)\s*\'?\s*(GP|DV|DC|HC|HQ|RF|RH|OT|FR|TK|STD)\b/', $next, $m)
                || preg_match('/\b(20|40|45)\s*\'\s*(GP|DV|DC|HC|HQ|RF|RH|OT|FR|TK|STD)?\b/', $next, $m)) {
                $map = ['DV' => 'GP', 'DC' => 'GP', 'STD' => 'GP', 'HQ' => 'HC', 'RH' => 'RF'];
                $size = $m[1] . ($map[$m[2] ?? ''] ?? ($m[2] ?? 'GP'));
            }
            // seal: after "SEAL", else the first code with digits next to the container number (ML-1234567, 123456, EU12345)
            $rest = trim(preg_replace('/^.*?' . substr($no, 0, 4) . '\s?' . substr($no, 4, 6) . '\s?-?\s?' . substr($no, 10) . '/', '', $line));
            $seal = preg_match('/SEAL\s*(?:NO\.?)?[^A-Z0-9]{0,6}([A-Z0-9][A-Z0-9-]{3,18}[A-Z0-9])/', $line, $sm) && str_replace(' ', '', $sm[1]) !== $no ? $sm[1]
                : (preg_match('/^(?:[\/,]\s*)?([A-Z]{0,4}-?\d{5,12}|[A-Z0-9]{2,4}-\d{4,10})\b/', $rest, $sm) ? $sm[1] : null);
            if (!$seal) {   // (2026-11-25) "SEAL:" in the lines below, with the number beside or under it
                $li0 = null;
                foreach ($ul as $li => $ln) if (str_contains(preg_replace('/[\s-]/', '', $ln), $no)) { $li0 = $li; break; }
                for ($k = 1; $li0 !== null && $k <= 3; $k++) {
                    $ln = $ul[$li0 + $k] ?? '';
                    if (!preg_match('/SEAL\s*(?:NO\.?|NOS\.?)?\s*[:#]?/', $ln, $sm2, PREG_OFFSET_CAPTURE)) continue;
                    $after1 = trim(substr($ln, $sm2[0][1] + strlen($sm2[0][0])));
                    if (preg_match('/^([A-Z0-9][A-Z0-9-]{3,18}[A-Z0-9])\b/', $after1, $x) && preg_match('/\d/', $x[1])) { $seal = $x[1]; break; }
                    $under = $ul[$li0 + $k + 1] ?? '';
                    if (preg_match('/^\s*([A-Z0-9][A-Z0-9-]{3,18}[A-Z0-9])\b/', substr($under, max(0, $sm2[0][1] - 2), 30), $x) && preg_match('/\d/', $x[1])) { $seal = $x[1]; break; }
                }
            }
            if (!$size && count($ctrNos) === 1) {   // one container: its size from the description ("40'X9'6\" HIGH CUBE")
                if (preg_match('/40\s*[\'’]?\s*X\s*9\s*[\'’]?\s*6|HIGH\s*CUBE|\b40\s*[\'’]?\s*(?:HC|HQ)\b/', $U)) $size = '40HC';
                elseif (preg_match('/\b(20|40)\s*[\'’]?\s*(?:FT\s*)?(?:X\s*8\s*[\'’]?\s*6"?\s*)?(REEFER|RF|OPEN\s*TOP|OT|FLAT|FR|TANK|TK|DRY|DV|GP|STANDARD|STD)\b/', $U, $zm)) {
                    $t = ['REEFER' => 'RF', 'RF' => 'RF', 'OT' => 'OT', 'FR' => 'FR', 'FLAT' => 'FR', 'TANK' => 'TK', 'TK' => 'TK'][preg_replace('/\s+/', '', $zm[2])] ?? (str_starts_with($zm[2], 'OPEN') ? 'OT' : 'GP');
                    $size = $zm[1] . $t;
                }
            }
            $out['containers'][] = ['container_no' => $no, 'size_type' => in_array($size, self::CONTAINER_TYPES) ? $size : null, 'seal_no' => $seal, 'packages' => null, 'gross_weight' => null, 'volume_cbm' => null];
        }
        // (2026-11-25) one container: the BL totals are that container's
        if (count($out['containers']) === 1) {
            $out['containers'][0]['packages'] = $out['packages'] ?? null;
            $out['containers'][0]['gross_weight'] = $out['gross_weight'] ?? null;
            $out['containers'][0]['volume_cbm'] = $out['volume_cbm'] ?? null;
        }
        foreach ($out as $k => $v) if (is_string($v)) $out[$k] = trim(preg_replace('/[ \t]{2,}/', ' ', $v));
        // a "value" that is really the next column's heading is dropped
        foreach (['commodity', 'carrier', 'pol', 'pod', 'place_of_receipt', 'place_of_delivery', 'vessel', 'booking_no', 'mbl_no'] as $k) {
            if (!empty($out[$k]) && preg_match('/^(gross|weight|measurement|no\.? of|packages|marks|description|port of|place of|vessel|voyage|freight|container|seal|kind of|number)\b/i', $out[$k])) $out[$k] = null;
        }
        return $out;
    }

    // ---------------------------------------------------------------- show + actions
    public function show($id)
    {
        $s = $this->ship((int) $id);
        $s->customer = optional(Customer::find($s->customer_id))->name;
        $charges = DB::table('ff_charges')->where('shipment_id', $s->id)->orderBy('id')->get();
        $jobs = JobOrder::whereIn('id', $charges->pluck('job_order_id')->filter()->unique())->pluck('job_number', 'id');
        return view('freight.show', [
            's' => $s, 'containers' => DB::table('ff_containers')->where('shipment_id', $s->id)->orderBy('id')->get(),
            'events' => DB::table('ff_events')->where('shipment_id', $s->id)->orderByDesc('event_at')->orderByDesc('id')->get(),
            'docs' => DB::table('ff_documents')->where('shipment_id', $s->id)->orderByDesc('id')->get(),
            'charges' => $charges, 'jobs' => $jobs, 'chargeList' => ChargeMaster::store()->orderBy('name')->get(['id', 'name']),
            'dec' => $this->dec(), 'L' => self::labels($s->mode), 'asn' => $s->asn_header_id ? AsnHeader::find($s->asn_header_id) : null,
        ]);
    }

    public function addEvent(Request $request, $id)
    {
        $s = $this->ship((int) $id);
        $v = $request->validate(['event' => 'required|in:' . implode(',', array_keys(self::EVENTS)), 'event_at' => 'required|date', 'location' => 'nullable|string|max:120', 'remarks' => 'nullable|string|max:255']);
        DB::table('ff_events')->insert($v + ['shipment_id' => $s->id, 'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
        $upd = [];
        if ($st = self::EVENTS[$v['event']]) {
            $order = array_keys(self::STATUSES);
            if (array_search($st, $order) > array_search($s->status, $order) && !in_array($s->status, ['closed', 'cancelled'])) $upd['status'] = $st;
        }
        $d = Carbon::parse($v['event_at'])->toDateString();
        if ($v['event'] === 'Departed' && !$s->atd) $upd['atd'] = $d;
        if ($v['event'] === 'Arrived' && !$s->ata) $upd['ata'] = $d;
        if ($upd) DB::table('ff_shipments')->where('id', $s->id)->update($upd + ['updated_at' => now()]);
        return back()->with('success', 'Milestone added.');
    }

    public function saveCharges(Request $request, $id)
    {
        $s = $this->ship((int) $id);
        $request->validate(['ch' => 'array', 'ch.*.qty' => 'nullable|numeric|min:0', 'ch.*.sell_rate' => 'nullable|numeric|min:0', 'ch.*.cost_rate' => 'nullable|numeric|min:0',
            'ch.*.ex_rate' => 'nullable|numeric|gt:0']);
        $keep = [];
        DB::transaction(function () use ($request, $s, &$keep) {
            $existing = DB::table('ff_charges')->where('shipment_id', $s->id)->get()->keyBy('id');
            foreach ((array) $request->input('ch', []) as $c) {
                $cid = (int) ($c['id'] ?? 0);
                if ($cid && ($e = $existing->get($cid)) && $e->job_order_id) { $keep[] = $cid; continue; }   // billed lines are fixed
                if (empty($c['charge_id']) && trim((string) ($c['description'] ?? '')) === '') continue;
                $row = ['charge_id' => ($c['charge_id'] ?? '') ?: null, 'description' => $c['description'] ?? null, 'basis' => $c['basis'] ?? null,
                    'qty' => (float) ($c['qty'] ?? 1) ?: 1, 'currency' => ($c['currency'] ?? '') ?: null, 'ex_rate' => (float) ($c['ex_rate'] ?? 1) ?: 1,
                    'sell_rate' => (float) ($c['sell_rate'] ?? 0), 'cost_rate' => (float) ($c['cost_rate'] ?? 0), 'vendor' => $c['vendor'] ?? null, 'updated_at' => now()];
                if ($cid && $existing->has($cid)) { DB::table('ff_charges')->where('id', $cid)->update($row); $keep[] = $cid; }
                else $keep[] = DB::table('ff_charges')->insertGetId($row + ['shipment_id' => $s->id, 'created_at' => now()]);
            }
            DB::table('ff_charges')->where('shipment_id', $s->id)->whereNull('job_order_id')->whereNotIn('id', $keep ?: [0])->delete();
        });
        return back()->with('success', 'Charges saved.');
    }

    /** Unbilled sell lines → job order (then Create invoice posts VAT + GL). */
    public function bill($id)
    {
        $s = $this->ship((int) $id);
        $lines = DB::table('ff_charges')->where('shipment_id', $s->id)->whereNull('job_order_id')->where('sell_rate', '>', 0)->get();
        if ($lines->isEmpty()) return back()->with('error', 'There are no unbilled sell charges.');
        if ($lines->contains(fn ($l) => !$l->charge_id)) return back()->with('error', 'Pick a charge (from Charges) on every sell line — the charge decides the revenue account.');
        DB::beginTransaction();
        try {
            $jobNo = InvoiceNumber::nextInvoiceNumber('job_no', $this->sid());   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
            $job = JobOrder::create(['customer_id' => $s->customer_id, 'job_number' => $jobNo, 'date' => now()->toDateString(), 'status' => 'Active',
                'store_id' => $this->sid(), 'user_id' => Auth::id()]);
            // (2026-11-18) number already claimed by nextInvoiceNumber() above
            $dec = $this->dec();
            foreach ($lines as $l) {
                $sell = round($l->qty * $l->sell_rate * $l->ex_rate, $dec); $cost = round($l->qty * $l->cost_rate * $l->ex_rate, $dec);
                JobOrderDetail::create(['job_order_id' => $job->id, 'asn_number' => trim($s->job_no . ' ' . ($l->description ?? '')), 'invoice_no' => null,
                    'charge_code' => $l->charge_id, 'basis' => $l->basis ?: 'shipment', 'qty' => $l->qty, 'selling_rate' => round($l->sell_rate * $l->ex_rate, 4),
                    'selling_amount' => $sell, 'cost_rate' => round($l->cost_rate * $l->ex_rate, 4), 'cost_amount' => $cost, 'po_number' => $s->customer_ref,
                    'store_id' => $this->sid(), 'user_id' => Auth::id()]);
            }
            DB::table('ff_charges')->whereIn('id', $lines->pluck('id'))->update(['job_order_id' => $job->id, 'updated_at' => now()]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack(); Log::error('Freight bill: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', "Job order {$jobNo} created — invoice it from Invoices → New.");
    }

    /** Import into our warehouse: an ASN with one container line per container, ready for its item lines. */
    public function createAsn($id)
    {
        $s = $this->ship((int) $id);
        if ($s->asn_header_id && AsnHeader::find($s->asn_header_id)) return redirect()->route('asn.edit', $s->asn_header_id);
        DB::beginTransaction();
        try {
            $docNo = InvoiceNumber::nextInvoiceNumber('asn_code', $this->sid());   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
            $asn = AsnHeader::create(['customer_id' => $s->customer_id, 'doc_number' => $docNo, 'reference_no' => $s->customer_ref ?: $s->hbl_no ?: $s->mbl_no,
                'job_number' => $s->job_no, 'our_reference' => $s->job_no, 'customs_doc_required' => $s->boe_no ? 'Yes' : 'No', 'status' => 1,
                'store_id' => $this->sid(), 'user_id' => Auth::id()]);
            // (2026-11-18) number already claimed by nextInvoiceNumber() above
            $ctrs = DB::table('ff_containers')->where('shipment_id', $s->id)->get();
            // (2026-11-21) container size (40HC ...) -> the ASN's container type, matched on the name without spaces / quotes
            // ("40' HC", "40 HC" and "40HC" all match); no match = left for the user to pick, as before
            $norm = fn ($t) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $t));
            $ctrTypes = DB::table('container_type_masters')->where('store_id', $this->sid())->whereNull('deleted_at')->get(['id', 'name'])
                ->mapWithKeys(fn ($t) => [$norm($t->name) => $t->id]);
            foreach ($ctrs->count() ? $ctrs : collect([null]) as $c) {
                AsnSubheader::create(['asn_header_id' => $asn->id, 'vessel_name' => $s->vessel, 'voyage' => $s->voyage, 'hbl_no' => $s->hbl_no, 'mbl_no' => $s->mbl_no,
                    'be_no' => $s->boe_no, 'be_date' => $s->boe_date, 'container_no' => $c->container_no ?? null, 'seal' => $c->seal_no ?? null,
                'container_type_id' => ($c && $c->size_type) ? ($ctrTypes[$norm($c->size_type)] ?? null) : null,
                // (2026-11-21) carried over from the shipment (were left behind)
                'shipping_line' => $s->carrier, 'pol' => $s->pol, 'pod' => $s->pod, 'eta' => $s->eta,
                    'store_id' => $this->sid(), 'user_id' => Auth::id()]);
            }
            DB::table('ff_shipments')->where('id', $s->id)->update(['asn_header_id' => $asn->id, 'updated_at' => now()]);
            DB::table('ff_events')->insert(['shipment_id' => $s->id, 'event' => 'Note', 'event_at' => now(), 'remarks' => "ASN {$docNo} created for warehouse receipt",
                'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack(); Log::error('Freight ASN: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('asn.edit', $asn->id)->with('success', "ASN {$docNo} created from {$s->job_no} — add the item lines.");
    }

    public function uploadDoc(Request $request, $id)
    {
        $s = $this->ship((int) $id);
        $request->validate(['doc_type' => 'required|in:' . implode(',', array_keys(self::DOC_TYPES)), 'file' => 'required|file|max:15360|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx,txt']);
        $f = $request->file('file');
        $path = $f->store('freight/' . $this->sid() . '/' . $s->id, 'local');
        DB::table('ff_documents')->insert(['shipment_id' => $s->id, 'doc_type' => $request->doc_type, 'file_path' => $path, 'original_name' => $f->getClientOriginalName(),
            'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Document attached.');
    }

    public function doc($id, $docId)
    {
        $s = $this->ship((int) $id);
        $d = DB::table('ff_documents')->where('shipment_id', $s->id)->where('id', $docId)->first();
        abort_unless($d && Storage::disk('local')->exists($d->file_path), 404);
        return response()->file(Storage::disk('local')->path($d->file_path), ['Content-Disposition' => 'inline; filename="' . addslashes($d->original_name ?: basename($d->file_path)) . '"']);
    }

    public function deleteDoc($id, $docId)
    {
        $s = $this->ship((int) $id);
        $d = DB::table('ff_documents')->where('shipment_id', $s->id)->where('id', $docId)->first();
        if ($d) { Storage::disk('local')->delete($d->file_path); DB::table('ff_documents')->where('id', $d->id)->delete(); }
        return back()->with('success', 'Document removed.');
    }

    public function destroy($id)
    {
        $s = $this->ship((int) $id);
        if (DB::table('ff_charges')->where('shipment_id', $s->id)->whereNotNull('job_order_id')->exists()) return back()->with('error', 'This shipment is billed — cancel it instead.');
        DB::table('ff_shipments')->where('id', $s->id)->update(['deleted_at' => now()]);
        return redirect()->route('ff.index')->with('success', "Shipment {$s->job_no} deleted.");
    }

    // ---------------------------------------------------------------- prints
    public function printDoc($id, string $type)
    {
        $titles = ['job' => 'Shipment Job Sheet', 'arrival' => 'Arrival Notice', 'do' => 'Delivery Order', 'booking' => 'Booking Confirmation', 'house' => 'House Bill (draft)'];
        abort_unless(isset($titles[$type]), 404);
        $s = $this->ship((int) $id);
        $cust = Customer::find($s->customer_id);
        $L = self::labels($s->mode);
        $info = ['Job no' => $s->job_no, 'Customer' => $cust->name ?? '', 'Mode' => self::MODES[$s->mode] . ' · ' . self::DIRECTIONS[$s->direction],
            $L['master'] => $s->mbl_no, $L['house'] => $s->hbl_no, $L['carrier'] => $s->carrier];
        if ($type === 'do') $info += ['DO no' => $s->do_no ?: $s->job_no, 'BoE' => $s->boe_no];
        $charges = DB::table('ff_charges')->where('shipment_id', $s->id)->orderBy('id')->get();
        $names = ChargeMaster::whereIn('id', $charges->pluck('charge_id')->filter())->pluck('name', 'id');
        return view('freight.print', [
            'store' => Store::find($this->sid()) ?: (object) ['name' => '', 'address' => ''], 'title' => $titles[$type], 'docNo' => $type === 'do' ? ($s->do_no ?: $s->job_no) : $s->job_no,
            'type' => $type, 's' => $s, 'L' => $L, 'cust' => $cust, 'info' => $info, 'charges' => $charges, 'names' => $names, 'dec' => $this->dec(), 'q' => fn ($v) => $this->q($v),
            'containers' => DB::table('ff_containers')->where('shipment_id', $s->id)->orderBy('id')->get(),
            'events' => DB::table('ff_events')->where('shipment_id', $s->id)->orderBy('event_at')->get(),
            'signs' => $type === 'do' ? ['Issued by', 'Received by (consignee / transporter)'] : ['Prepared by', 'Checked by'],
            'landscape' => in_array($type, ['job']),
        ]);
    }
}
