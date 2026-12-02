<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Schema;
use App\Exports\StockTakeExport;
use App\Models\AccountHead;
use App\Models\AccountsHeadType;
use App\Models\AsnHeader;
use App\Models\AsnSubheader;
use App\Models\AsnSubheaderDetail;
use App\Models\BinshiftDetail;
use App\Models\BinshiftMaster;
use App\Models\Bom;
use App\Models\BomDetail;
use App\Models\Category;
use App\Models\ChargeMaster;
use App\Models\ContainerMaster;
use App\Models\Currancy;
use App\Models\Customer;
use App\Models\CustomerDocument;
use App\Models\CustomerDocumentDetail;
use App\Models\DeliveryDetail;
use App\Models\DeliveryMaster;
use App\Models\GenerateInvoice;
use App\Models\InvoiceNumber;
use App\Models\JobOrder;
use App\Models\JobOrderDetail;
use App\Models\OutboundDetail;
use App\Models\OutboundMaster;
use App\Models\PackageType;
use App\Models\Palletization;
use App\Models\PalletizationDetail;
use App\Models\PortMaster;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\ProductStockTranserByProductDetail;
use App\Models\ProductionDetailIntegration;
use App\Models\ProductionIntegration;
use App\Models\ProductionOrder;
use App\Models\ReceiveAsnDetail;
use App\Models\ReceiveAsnHeader;
use App\Models\ReceiveAsnSubheader;
use App\Models\ReceivePutawayDetail;
use App\Models\ReceivePutawayMaster;
use App\Models\Shift;
use App\Models\StockTransaction;
use App\Models\StockTransferIntegration;
use App\Models\StockTransferIntegrationDetail;
use App\Models\Store;
use App\Models\SubCategory;
use App\Models\Tariffmaster;
use App\Models\Unit;
use App\Models\User;
use App\Models\WMSStockTake;
use App\Models\WMSStockTakeDetail;
use App\Models\WMSstocktransaction;
use App\Models\Warehouse;
use App\Models\WmsPackingDetail;
use App\Models\WmsPackingMaster;
use App\Models\WmsPickingDetail;
use App\Models\WmsPickingMaster;
use App\Models\WmsPicklistDetail;
use App\Models\WmsPicklistMaster;
use App\Models\WorkCenter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\VasActivity;  // (merged 2026-11-16: VasActivityController)
use App\Models\VasDefinition;  // (merged 2026-11-16: VasDefinitionController)
use App\Models\VasDefinitionConsumed;  // (merged 2026-11-16: VasDefinitionController)
use App\Models\VasDefinitionProduced;  // (merged 2026-11-16: VasDefinitionController)

/**
 * Warehouse Management System (WMS) -- one controller for the module
 * (2026-11-12). Was 21 controllers; methods keep their names with a
 * prefix per former controller (asn_, putaway_, outbound_, ...). URLs and
 * route names are unchanged. Views live flat in resources/views/wms/.
 */
class WmsController extends Controller
{

    // ======================================================================
    // ASNController (merged 2026-11-12) -- methods prefixed asn_
    // ======================================================================

public function asn_index()
{
    $asns = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->with('customer')
        ->latest()->limit(2000)->get();
    // receipt status per ASN: 1 = received (awaiting put away), 2 = put away
    $receipts = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())
        ->whereIn('asn_header_id', $asns->pluck('id'))->get(['id', 'asn_header_id', 'status'])->keyBy('asn_header_id');

    return view('wms.asn-index', compact('asns', 'receipts'));
}

   public function asn_create()
{
    $customers = Customer::orderBy('name', 'asc')->store()->get();
    $containerMaster = ContainerMaster::store()->get();
    $products = Product::store()->get();
    $packages = PackageType::store()->get();

    return view('wms.asn-create', compact('customers','containerMaster','products','packages',))
        ->with('invoice_no', $this->asn_invoice_no());
}

public function asn_getUnits(Request $request)
{
    $productId = $request->get('product_id');

    $units = ProductDetail::where('product_id', $productId)
        ->join('units', 'units.id', '=', 'product_detail.unit') // your column is `unit`
        ->select('units.id', 'units.name', 'product_detail.price')
        ->get()
        ->map(function($r){
            return ['id' => $r->id, 'name' => $r->name];
        });

    return response()->json(['units' => $units]);
}


public function asn_view($id)
{ 
    $asn = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->with([
        'customer',
        'subheaders.containerType',
        'subheaders.details' 
    ])->findOrFail($id);

    return view('wms.asn-view', compact('asn'));
}




    public function asn_invoice_no(){
        try {
             
         return $invoice_no =  InvoiceNumber::ReturnInvoice('asn_code',Auth::user()->store_id);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
                 }
                 
public function asn_store(Request $request)
{
    DB::beginTransaction();

    try {
        // return $request->all();
       $request->validate([
    'customer_id'  => 'required|exists:customers,id',
    'doc_number'   => 'required',
    'subheaders'   => 'required|array|min:1',
    'subheaders.*.vessel_name' => 'required|string',
    'subheaders.*.container_type_id' => 'required|exists:container_type_masters,id',
    'details'      => 'required|array',
    'details.*'    => 'array',
    'details.*.*.item_id' => 'required|exists:products,id',
    'details.*.*.unit' => 'required|exists:units,id',
    'details.*.*.package_type_id' => 'required|exists:package_types,id',
    'details.*.*.qty'     => 'required|numeric|min:1',
]);
        $det = $request->input('details', []);
        foreach ($det as &$grp) { if (is_array($grp)) $this->wms_fillMeasures($grp, (int) $request->customer_id, 'ASN line'); }
        unset($grp);
        $request->merge(['details' => $det]);

        // (2026-11-18) the number is taken at save under a row lock (the form only shows a preview): two users with the form open no longer save the same number
        $request->merge(['doc_number' => \App\Models\InvoiceNumber::nextInvoiceNumber('asn_code', Auth::user()->store_id)]);
        // 1. Store HEADER
        $header = AsnHeader::create([
            'customer_id'  => $request->customer_id,
            'doc_number'   => $request->doc_number,
            'reference_no' => $request->reference_no,
            'job_number'   => $request->job_number,
            'our_reference' => $request->our_reference,
            'customs_doc_required' => $request->customs_doc_required,
            'status'       => 1,
            'store_id'     => Auth::user()->store_id,
            'user_id'      => Auth::user()->id,
        ]);

        // 2. Store SUBHEADERS + DETAILS
        foreach ($request->subheaders as $sIndex => $subheaderData) {
            $be_date = !empty($subheaderData['be_date'])
                ? \Carbon\Carbon::parse($subheaderData['be_date'])->format('Y-m-d')
                : null;

            $subheader = AsnSubheader::create([
                'asn_header_id'     => $header->id,
                'vessel_name'       => $subheaderData['vessel_name'] ?? null,
                'voyage'            => $subheaderData['voyage'] ?? null,
                'hbl_no'            => $subheaderData['hbl_no'] ?? null,
                'mbl_no'            => $subheaderData['mbl_no'] ?? null,
                'be_no'             => $subheaderData['be_no'] ?? null,
                'be_date'           => $be_date,
                'container_type_id' => $subheaderData['container_type_id'] ?? null,
                'container_no'      => $subheaderData['container_no'] ?? null,
                'seal'              => $subheaderData['seal'] ?? null,
                // (2026-11-21) shipping line, ports (standard codes as you type) and ETA
                'shipping_line'     => $subheaderData['shipping_line'] ?? null,
                'pol'               => $subheaderData['pol'] ?? null,
                'pod'               => $subheaderData['pod'] ?? null,
                'eta'               => !empty($subheaderData['eta']) ? Carbon::parse($subheaderData['eta'])->toDateString() : null,
                'store_id'          => Auth::user()->store_id,
                'user_id'           => Auth::user()->id,
            ]);

            // 3. Store DETAILS for this subheader
            if (!empty($request->details[$sIndex])) {
                foreach ($request->details[$sIndex] as $detailData) {
                    $expiry = !empty($detailData['expiry'])
                        ? \Carbon\Carbon::parse($detailData['expiry'])->format('Y-m-d')
                        : null;

                    AsnSubheaderDetail::create([
                        'header_id'      => $header->id,
                        'subheader_id'   => $subheader->id,
                        'item_id'        => $detailData['item_id'] ?? null,
                        'description'    => $detailData['description'] ?? null,
                        'package_type_id' => $subheaderData['package_type_id'] ?? null,
                        'qty'            => $detailData['qty'] ?? null,
                        'coo'            => $detailData['coo'] ?? null,
                        'currency'       => $detailData['currency'] ?? null,
                        'price'          => $detailData['price'] ?? null,
                        'serial_no'      => $detailData['serial_no'] ?? null,
                        'pallet_id'      => $detailData['pallet_id'] ?? null,
                        'unit_weight'    => $detailData['unit_weight'] ?? null,
                        'unit_volume'    => $detailData['unit_volume'] ?? null,
                        'length'         => $detailData['length'] ?? null,
                        'width'          => $detailData['width'] ?? null,
                        'height'         => $detailData['height'] ?? null,
                         'gross_weight'   => $detailData['gross_weight'] ?? null,
                        'storage_basis'  => $detailData['storage_basis'] ?? null,
                        'serial_barcode' => $detailData['serial_barcode'] ?? null,
                        'batch'          => $detailData['batch'] ?? null,
                        'unit'           => $detailData['unit'] ?? null,
                        'expiry'         => $expiry,
                        'store_id'       => Auth::user()->store_id,
                        'user_id'        => Auth::user()->id,
                    ]);
                }
            }
        }

        // Update invoice number only once per header
        // (2026-11-18) number already taken at save (nextInvoiceNumber above)
        DB::commit();
        return redirect()->route('asn.index')->with('success', 'ASN Created Successfully');

    } catch (\Illuminate\Validation\ValidationException $ve) {
        DB::rollBack();

        Log::error('ASN Validation Error', [
            'errors' => $ve->errors(),
            'input'  => $request->all(),
        ]);

        return back()->withErrors($ve->errors())->withInput();

    } catch (\Exception $e) {
        DB::rollBack();
 
        Log::error('ASN Store Error', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
            'input'   => $request->all(),
        ]);

        return back()->with('error', 'Error: '.$e->getMessage())->withInput();
    }
}
  public function asn_job_invoice_no()
{
    try {
        return InvoiceNumber::ReturnInvoice('job_no', Auth::user()->store_id);
    } catch (\Exception $e) {
        return $e->getMessage();
    }
}

public function asn_confirm($id)
{
    $asn = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

    // Assuming ASN has a customer_id field
    $jobNumbers = DB::table('asn_header_masters')
        ->where('customer_id', $asn->customer_id)
        ->pluck('job_number');

    $job_invoice_no = $this->asn_job_invoice_no();

    return view('wms.asn-confirm', compact('asn', 'jobNumbers', 'job_invoice_no'));
}



public function asn_JobNumber(Request $request)
{ 
    $request->validate([
        'asn_id' => 'required|exists:asn_header_masters,id',
        'job_number' => 'required|string|max:255',
    ]);

    $asn = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($request->asn_id);
    // (2026-11-18) a new job number (the preview shown) is taken under a row lock; an existing job number from the
    // dropdown, or one typed in, is kept and does not count the series up (it always did)
    $jobNo = trim((string) $request->job_number);
    if ($jobNo === (string) InvoiceNumber::ReturnInvoice('job_no', Auth::user()->store_id)) {
        $jobNo = InvoiceNumber::nextInvoiceNumber('job_no', Auth::user()->store_id);
    }
    $asn->job_number = $jobNo;
    $asn->save();
     $asn->update(['status' => 2]); 

    return redirect()->route('asn.index')->with('success', 'Job number assigned successfully!');
}

public function asn_receive(Request $request,$id)
{
    $asnHeader = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->with(['subheaders.details'])->findOrFail($id);
    if ($done = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->where('asn_header_id', $asnHeader->id)->first()) {
        return redirect()->route('putaway.details', $done->id)->with('error', "ASN {$asnHeader->doc_number} is already received ({$done->doc_number}).");
    }
    $customers = Customer::orderBy('name', 'asc')->store()->get();
    $containerMaster = ContainerMaster::store()->get();
    $products = Product::store()->get();
    $receiveInvoiceNo = $this->asn_receive_invoice_no();
    $packages = PackageType::store()->get();
    $warehouses = Warehouse::where('parent_id', 0)->store()->get();
    $productDetails = Product::where((new Product)->qualifyColumn('store_id'), $this->wms_sid())->with('productDetail')->get()->mapWithKeys(function ($product) {
        return [
            $product->id => $product->productDetail->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'name' => $detail->name
                ];
            })->toArray()
        ];
    });
    return view('wms.asn-receive', compact(
        'packages',
        'asnHeader',
        'customers',
        'containerMaster',
        'products',
        'receiveInvoiceNo',
        'warehouses',
        'productDetails'
        
    ));
}


public function asn_getBins($warehouseId)
{
    $bins = Warehouse::where('parent_id', $warehouseId)->get(['id', 'name']);
    return response()->json($bins);
}

    public function asn_receive_invoice_no()
{
    try {
        return InvoiceNumber::ReturnInvoice('receive_asn', Auth::user()->store_id);
    } catch (\Exception $e) {
        return $e->getMessage();
    }
}
 

public function asn_storeReceive(Request $request, $asnHeaderId)
{
    DB::beginTransaction();

    try {
        // === VALIDATION ===
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'doc_number'  => 'required',
            'subheaders'  => 'required|array|min:1',
        ]);

        foreach ($request->subheaders as $asnSubheaderId => $subheaderData) {
            if (empty($subheaderData['details']) || !is_array($subheaderData['details'])) {
                throw new \Exception("Each Subheader must contain at least one detail.");
            }

            foreach ($subheaderData['details'] as $detailId => $detailData) {
                $receive_qty = (float) ($detailData['receive_qty'] ?? 0);
                $damage_flag = $detailData['damage_flag'] ?? 'No';
                $damage_qty  = (float) ($detailData['damage_qty'] ?? 0);

                // Validation: either receive_qty or damage_qty must be > 0
                if ($damage_flag === 'Yes') {
                    if ($damage_qty <= 0) {
                        throw new \Exception("Damage Qty must be greater than 0 when Damage Flag is Yes.");
                    }
                } else {
                    if ($receive_qty <= 0) {
                        throw new \Exception("Receive Qty must be greater than 0 when Damage Flag is No.");
                    }
                }
            }
        }

        // (2026-11-12) every received line needs its billing measures
        $subs = $request->input('subheaders', []);
        foreach ($subs as &$sd) { if (!empty($sd['details']) && is_array($sd['details'])) $this->wms_fillMeasures($sd['details'], (int) $request->customer_id, 'Receive line'); }
        unset($sd);
        $nsubs = $request->input('new_subheaders', []);
        foreach ($nsubs as &$sd) { if (!empty($sd['details']) && is_array($sd['details'])) $this->wms_fillMeasures($sd['details'], (int) $request->customer_id, 'Added line'); }
        unset($sd);
        $request->merge(['subheaders' => $subs, 'new_subheaders' => $nsubs]);

        // (2026-11-12) an ASN is received once
        if (ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->where('asn_header_id', $asnHeaderId)->lockForUpdate()->exists()) {
            throw new \Exception('This ASN has already been received.');
        }

        // === CREATE HEADER ===
        // (2026-11-18) the number is taken at save under a row lock (the form only shows a preview): two users with the form open no longer save the same number
        $request->merge(['doc_number' => \App\Models\InvoiceNumber::nextInvoiceNumber('receive_asn', Auth::user()->store_id)]);
        $receiveHeader = ReceiveAsnHeader::create([
            'asn_header_id'        => $asnHeaderId,
            'customer_id'          => $request->customer_id,
            'doc_number'           => $request->doc_number,
            'reference_no'         => $request->reference_no,
            'job_number'           => $request->job_number,
            'status'               => 1,
            'store_id'             => Auth::user()->store_id,
            'user_id'              => Auth::id(),
            'our_reference'        => $request->our_reference,
            'customs_doc_required' => $request->customs_doc_required,
        ]);

        if (!$receiveHeader) {
            throw new \Exception("Failed to create Receive ASN Header.");
        }

        $rsByPos = [];
        // === LOOP SUBHEADERS ===
        foreach ($request->subheaders as $asnSubheaderId => $subheaderData) {
            $be_date = !empty($subheaderData['be_date'])
                ? \Carbon\Carbon::parse($subheaderData['be_date'])->format('Y-m-d')
                : null;

            $receiveSubheader = ReceiveAsnSubheader::create([
                'receive_asn_header_id' => $receiveHeader->id,
                'asn_subheader_id'      => $asnSubheaderId,
                'asn_header_id'         => $asnHeaderId,
                'vessel_name'           => $subheaderData['vessel_name'] ?? null,
                'voyage'                => $subheaderData['voyage'] ?? null,
                'hbl_no'                => $subheaderData['hbl_no'] ?? null,
                'mbl_no'                => $subheaderData['mbl_no'] ?? null,
                'be_no'                 => $subheaderData['be_no'] ?? null,
                'be_date'               => $be_date,
                'container_type_id'     => $subheaderData['container_type_id'] ?? null,
                'container_no'          => $subheaderData['container_no'] ?? null,
                'seal'                  => $subheaderData['seal'] ?? null,
                'store_id'              => Auth::user()->store_id,
                'user_id'               => Auth::id(),
            ]);

            if (!$receiveSubheader) {
                throw new \Exception("Failed to create Receive ASN Subheader.");
            }
            $rsByPos[] = $receiveSubheader;

            // === LOOP DETAILS ===
            foreach ($subheaderData['details'] as $detailId => $detailData) {
                $expiry = !empty($detailData['expiry'])
                    ? \Carbon\Carbon::parse($detailData['expiry'])->format('Y-m-d')
                    : null;

                $damage_flag = $detailData['damage_flag'] ?? 'No';
                $receive_qty = ($damage_flag === 'Yes') ? 0 : ($detailData['receive_qty'] ?? 0);
                $damage_qty  = ($damage_flag === 'Yes') ? ($detailData['damage_qty'] ?? 0) : 0;

                $rcvLine = ReceiveAsnDetail::create([
                    'receive_asn_subheader_id' => $receiveSubheader->id,
                    'header_id'                => $asnHeaderId,
                    'subheader_id'             => $asnSubheaderId,
                    'asn_subheader_detail_id'  => $detailId,
                    'item_id'                  => $detailData['item_id'] ?? null,
                    'description'              => $detailData['description'] ?? null,
                    'package_type_id'          => $detailData['package_type_id'] ?? null,
                    'qty'                      => $detailData['qty'] ?? null,
                    'receive_qty'              => $receive_qty,
                    'damage_flag'              => $damage_flag,
                    'damage_qty'               => $damage_qty,
                    'excess_flag'              => $detailData['excess_flag'] ?? 'No',
                    'damage_remarks'           => $detailData['damage_remarks'] ?? null,
                    'damage_reason'            => $this->wms_damageReason($detailData, (float) $damage_qty),
                    'coo'                      => $detailData['coo'] ?? null,
                    'currency'                 => $detailData['currency'] ?? null,
                    'price'                    => $detailData['price'] ?? null,
                    'serial_no'                => $detailData['serial_no'] ?? null,
                    'pallet_id'                => $detailData['pallet_id'] ?? null,
                    'unit_weight'              => $detailData['unit_weight'] ?? null,
                    'unit_volume'              => $detailData['unit_volume'] ?? null,
                    'length'                   => $detailData['length'] ?? null,
                    'width'                    => $detailData['width'] ?? null,
                    'height'                   => $detailData['height'] ?? null,
                    'gross_weight'             => $detailData['gross_weight'] ?? null,
                    'storage_basis'            => $detailData['storage_basis'] ?? null,
                    'serial_barcode'           => $detailData['serial_barcode'] ?? null,
                    'warehouse_id'             => $detailData['warehouse_id'] ?? null,
                    'bin_id'                   => $detailData['bin_id'] ?? null,
                    'batch'                    => $detailData['batch'] ?? null,
                    'unit'                    => $detailData['unit'] ?? null,
                    'expiry'                   => $expiry,
                    'store_id'                 => Auth::user()->store_id,
                    'user_id'                  => Auth::id(),
                ]);
                $this->wms_saveDamagePhotos($rcvLine, $request->file("damage_photos.$asnSubheaderId.$detailId"));   // (2026-11-18)
            }
        }

        // (2026-11-12) lines / containers added on the receive screen (not on the ASN).
        // new_subheaders[i]: i below the ASN's container count = extra lines for that container,
        // otherwise a new container.
        foreach ((array) $request->input('new_subheaders', []) as $pos => $ns) {
            $lines = array_filter((array) ($ns['details'] ?? []), fn ($d) => !empty($d['item_id']));
            if (!$lines) continue;
            $target = $rsByPos[(int) $pos] ?? null;
            if (!$target) {
                $target = ReceiveAsnSubheader::create([
                    'receive_asn_header_id' => $receiveHeader->id,
                    'asn_subheader_id'      => null,
                    'asn_header_id'         => $asnHeaderId,
                    'vessel_name'           => $ns['vessel_name'] ?? null,
                    'voyage'                => $ns['voyage'] ?? null,
                    'hbl_no'                => $ns['hbl_no'] ?? null,
                    'mbl_no'                => $ns['mbl_no'] ?? null,
                    'be_no'                 => $ns['be_no'] ?? null,
                    'be_date'               => !empty($ns['be_date']) ? \Carbon\Carbon::parse($ns['be_date'])->format('Y-m-d') : null,
                    'container_type_id'     => $ns['container_type_id'] ?? null,
                    'container_no'          => $ns['container_no'] ?? null,
                    'seal'                  => $ns['seal'] ?? null,
                    'store_id'              => Auth::user()->store_id,
                    'user_id'               => Auth::id(),
                ]);
            }
            foreach ($lines as $dIdx => $d) {
                $flag = ($d['damage_flag'] ?? 'No') === 'Yes' ? 'Yes' : 'No';
                $rq = $flag === 'Yes' ? 0 : (float) ($d['receive_qty'] ?? 0);
                $dq = $flag === 'Yes' ? (float) ($d['damage_qty'] ?? 0) : 0;
                if ($rq <= 0 && $dq <= 0) throw new \Exception('An added line has no receive or damage quantity.');
                $rcvLine = ReceiveAsnDetail::create([
                    'receive_asn_subheader_id' => $target->id,
                    'header_id'                => $asnHeaderId,
                    'subheader_id'             => $target->asn_subheader_id,
                    'asn_subheader_detail_id'  => null,
                    'item_id'                  => $d['item_id'],
                    'unit'                     => $d['unit'] ?? null,
                    'description'              => $d['description'] ?? null,
                    'package_type_id'          => $d['package_type_id'] ?? null,
                    'qty'                      => $d['qty'] ?? 0,
                    'receive_qty'              => $rq,
                    'damage_flag'              => $flag,
                    'damage_qty'               => $dq,
                    'excess_flag'              => $d['excess_flag'] ?? 'No',
                    'damage_remarks'           => $d['damage_remarks'] ?? null,
                    'damage_reason'            => $this->wms_damageReason($d, (float) $dq),
                    'coo'                      => $d['coo'] ?? null,
                    'currency'                 => $d['currency'] ?? null,
                    'price'                    => $d['price'] ?? null,
                    'serial_no'                => $d['serial_no'] ?? null,
                    'pallet_id'                => $d['pallet_id'] ?? null,
                    'unit_weight'              => $d['unit_weight'] ?? null,
                    'unit_volume'              => $d['unit_volume'] ?? null,
                    'length'                   => $d['length'] ?? null,
                    'width'                    => $d['width'] ?? null,
                    'height'                   => $d['height'] ?? null,
                    'gross_weight'             => $d['gross_weight'] ?? null,
                    'storage_basis'            => $d['storage_basis'] ?? null,
                    'serial_barcode'           => $d['serial_barcode'] ?? null,
                    'warehouse_id'             => $d['warehouse_id'] ?? null,
                    'bin_id'                   => $d['bin_id'] ?? null,
                    'batch'                    => $d['batch'] ?? null,
                    'expiry'                   => !empty($d['expiry']) ? \Carbon\Carbon::parse($d['expiry'])->format('Y-m-d') : null,
                    'store_id'                 => Auth::user()->store_id,
                    'user_id'                  => Auth::id(),
                ]);
                $this->wms_saveDamagePhotos($rcvLine, $request->file("new_damage_photos.$pos.$dIdx"));   // (2026-11-18)
            }
        }

        // (2026-11-18) number already taken at save (nextInvoiceNumber above)
        DB::commit();

        return redirect()->route('asn.index')->with('success', 'ASN Received Successfully');

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('ASN Receive Transaction Error', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
            'input'   => $request->all(),
        ]);
        return back()->withErrors(['error' => $e->getMessage()])->withInput();
    }
}




public function asn_edit($id)
{
    $asn = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->with([
        'customer',
        'subheaders.details',
        'subheaders.containerType'
    ])->findOrFail($id);

    $customers = Customer::orderBy('name', 'asc')->store()->get();
    $containerMaster = ContainerMaster::store()->get();
    $products = Product::store()->get();
    $packages = PackageType::store()->get();  
 $productDetails = Product::where((new Product)->qualifyColumn('store_id'), $this->wms_sid())->with('productDetail')->get()->mapWithKeys(function ($product) {
        return [
            $product->id => $product->productDetail->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'name' => $detail->name
                ];
            })->toArray()
        ];
    });
    return view('wms.asn-edit', compact(
        'asn', 'customers', 'containerMaster', 'products', 'packages', 'productDetails'
    ));
}


public function asn_update(Request $request, $id)
{
    DB::beginTransaction();

    try {
        $request->validate([
            'customer_id'  => 'required|exists:customers,id',
            'doc_number'   => 'required',
           
            'subheaders'   => 'required|array|min:1',
            'subheaders.*.vessel_name' => 'required|string',
            'subheaders.*.container_type_id' => 'required|exists:container_type_masters,id',
            'details'      => 'required|array',
            'details.*'    => 'array',
            'details.*.*.item_id' => 'required|exists:products,id',
            'details.*.*.unit' => 'required|exists:units,id',
            'details.*.*.qty'     => 'required|numeric|min:1',
            'details.*.*.package_type_id' => 'required|exists:package_types,id',

        ]);
        $det = $request->input('details', []);
        foreach ($det as &$grp) { if (is_array($grp)) $this->wms_fillMeasures($grp, (int) $request->customer_id, 'ASN line'); }
        unset($grp);
        $request->merge(['details' => $det]);

        $asn = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

        // === Update Header ===
        $asn->update([
            'customer_id'  => $request->customer_id,
            'doc_number'   => $request->doc_number,
            'reference_no' => $request->reference_no,
            'job_number'   => $request->job_number,
            'our_reference' => $request->our_reference,
            'customs_doc_required'   => $request->customs_doc_required,
             'status'       => 1,
            'user_id'      => Auth::id(),
        ]);

        // === Remove old subheaders/details and re-insert ===
        $asn->subheaders()->each(function ($subheader) {
            $subheader->details()->delete();
            $subheader->delete();
        });

        foreach ($request->subheaders as $sIndex => $subheaderData) {
            $be_date = !empty($subheaderData['be_date'])
                ? Carbon::parse($subheaderData['be_date'])->format('Y-m-d')
                : null;

            $subheader = AsnSubheader::create([
                'asn_header_id'     => $asn->id,
                'vessel_name'       => $subheaderData['vessel_name'],
                'voyage'            => $subheaderData['voyage'] ?? null,
                'hbl_no'            => $subheaderData['hbl_no'] ?? null,
                'mbl_no'            => $subheaderData['mbl_no'] ?? null,
                'be_no'             => $subheaderData['be_no'] ?? null,
                'be_date'           => $be_date,
                'container_type_id' => $subheaderData['container_type_id'],
                'container_no'      => $subheaderData['container_no'] ?? null,
                'seal'              => $subheaderData['seal'] ?? null,
                // (2026-11-21) shipping line, ports (standard codes as you type) and ETA
                'shipping_line'     => $subheaderData['shipping_line'] ?? null,
                'pol'               => $subheaderData['pol'] ?? null,
                'pod'               => $subheaderData['pod'] ?? null,
                'eta'               => !empty($subheaderData['eta']) ? Carbon::parse($subheaderData['eta'])->toDateString() : null,
                'store_id'          => Auth::user()->store_id,
                'user_id'           => Auth::id(),
            ]);

            if (!empty($request->details[$sIndex])) {
                foreach ($request->details[$sIndex] as $detailData) {
                    $expiry = !empty($detailData['expiry'])
                        ? Carbon::parse($detailData['expiry'])->format('Y-m-d')
                        : null;

                    AsnSubheaderDetail::create([
                        'header_id'      => $asn->id,
                        'subheader_id'   => $subheader->id,
                        'item_id'        => $detailData['item_id'],
                        'description'    => $detailData['description'] ?? null,
                        'package_type_id' => $detailData['package_type_id'] ?? null,
                        'qty'            => $detailData['qty'],
                        'coo'            => $detailData['coo'] ?? null,
                        'currency'       => $detailData['currency'] ?? null,
                        'price'          => $detailData['price'] ?? null,
                        'serial_no'      => $detailData['serial_no'] ?? null,
                        'pallet_id'      => $detailData['pallet_id'] ?? null,
                        'unit_weight'    => $detailData['unit_weight'] ?? null,
                        'unit_volume'    => $detailData['unit_volume'] ?? null,
                        'length'         => $detailData['length'] ?? null,
                        'width'          => $detailData['width'] ?? null,
                        'height'         => $detailData['height'] ?? null,
                        'gross_weight'    => $detailData['gross_weight'] ?? null,
                        'storage_basis'  => $detailData['storage_basis'] ?? null,
                        'serial_barcode' => $detailData['serial_barcode'] ?? null,
                        'batch'          => $detailData['batch'] ?? null,
                         'unit'         => $detailData['unit'] ?? null,
                        'expiry'         => $expiry,
                        'store_id'       => Auth::user()->store_id,
                        'user_id'        => Auth::id(),
                    ]);
                }
            }
        }

        DB::commit();
        return redirect()->route('asn.index')->with('success', 'ASN Updated Successfully');

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('ASN Update Error', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
            'input'   => $request->all(),
        ]);
        return back()->with('error', 'Error: '.$e->getMessage())->withInput();
    }
}







    // ======================================================================
    // BinMasterController (merged 2026-11-12) -- methods prefixed binMaster_
    // ======================================================================

    public function binMaster_index()
{
    $bins = Warehouse::where('type', 'Bin')
        ->with('parent')
        ->store()->get(); 

    return view('wms.bin-master-index', compact('bins'));
}
     public function binMaster_create()
    {
        $warehouses = Warehouse::where('parent_id', 0)->where('type', '!=', 'Bin')->store()->get(); 
        return view('wms.bin-master-create', compact('warehouses'));
    }


   public function binMaster_store(Request $request)
{
    $request->validate([
        'name'       => 'required|string|max:255',
        'parent_id'  => 'required|exists:warehouse,id',
        'status'     => 'required|in:0,1',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate bin creation on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
            ->withInput();
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'bin_master_create',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($inserted === 0) {
        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
        $message = ($existing && $existing->result_invoice_no)
            ? 'This bin was already created (ID: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
            : 'This bin creation request was already processed. Duplicate request ignored.';

        return redirect()->route('binmaster.index')
            ->with('info', $message);
    }

    try {
        $bin = Warehouse::create([
            'name'       => $request->name,
            'type'       => 'Bin',
            'location'   => 'Store',
            'is_default' => 'Yes',
            'parent_id'  => $request->parent_id,
            'store_id'   => Auth::user()->store_id ?? null,
            'status'     => 1,
        ]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $bin->id,
                'updated_at'        => now(),
            ]);

        return redirect()->route('binmaster.index')->with('success', 'Bin created successfully.');

    } catch (\Exception $e) {
        // Delete the token record since the transaction failed
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        return back()->with('error', 'Error creating bin: ' . $e->getMessage())->withInput();
    }
}   

 public function binMaster_destroy(Request $request, $id)
{
    // ✅ IDEMPOTENCY GUARD — blocks duplicate bin deletion on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'bin_master_delete',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($inserted === 0) {
        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
        $message = ($existing && $existing->result_invoice_no)
            ? 'This bin was already deleted (ID: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
            : 'This bin deletion request was already processed. Duplicate request ignored.';

        return redirect()->route('binmaster.index')
            ->with('info', $message);
    }

    try {
        $bin = Warehouse::where('type', 'Bin')->findOrFail($id);
        $bin->delete();

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $bin->id,
                'updated_at'        => now(),
            ]);

        return redirect()->route('binmaster.index')->with('success', 'Bin deleted successfully.');

    } catch (\Exception $e) {
        // Delete the token record since the transaction failed
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        return redirect()->back()->with('error', 'Error deleting bin: ' . $e->getMessage());
    }
}


public function binMaster_edit($id)
{
    $bin = Warehouse::where('parent_id', '!=', 0)->findOrFail($id);

    $warehouses = Warehouse::where('parent_id', 0)
        ->where('type', '!=', 'Bin')
        ->store()
        ->get();  

    return view('wms.bin-master-edit', compact('bin', 'warehouses'));
}

public function binMaster_update(Request $request, $id)
{
    $request->validate([
        'name'       => 'required|string|max:255',
        'parent_id'  => 'required|exists:warehouse,id',
        'status'     => 'required|in:0,1',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate bin update on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
            ->withInput();
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'bin_master_update',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($inserted === 0) {
        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
        $message = ($existing && $existing->result_invoice_no)
            ? 'This bin was already updated (ID: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
            : 'This bin update request was already processed. Duplicate request ignored.';

        return redirect()->route('binmaster.index')
            ->with('info', $message);
    }

    try {
        $bin = Warehouse::where('parent_id', '!=', 0)->findOrFail($id);

        $bin->update([
            'name'      => $request->name,
            'parent_id' => $request->parent_id,
            'status'    => 1,
        ]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $bin->id,
                'updated_at'        => now(),
            ]);

        return redirect()->route('binmaster.index')->with('success', 'Bin updated successfully.');

    } catch (\Exception $e) {
        // Delete the token record since the transaction failed
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        return back()->with('error', 'Error updating bin: ' . $e->getMessage())->withInput();
    }
}




    // ======================================================================
    // BinShiftController (merged 2026-11-12) -- methods prefixed binShift_
    // ======================================================================

    //
   public function binShift_index(Request $request)
{
    try {
        $query = BinshiftMaster::with(['detail', 'fromBin', 'toBin'])
            ->where((new BinshiftMaster)->qualifyColumn('store_id'), $this->wms_sid())->orderBy('id', 'DESC');

        if ($request->filled('from_location')) {
            $query->whereHas('fromBin', function ($q) use ($request) {
                $q->where('name', $request->from_location);
            });
        }

        if ($request->filled('to_location')) {
            $query->whereHas('toBin', function ($q) use ($request) {
                $q->where('name', $request->to_location);
            });
        }

        if ($request->filled('from_date')) {
    $query->whereDate('in_date', '>=', $request->from_date);
}

if ($request->filled('to_date')) {
    $query->whereDate('in_date', '<=', $request->to_date);
}
        $production = $query->get();

        $custNames = Customer::whereIn('id', $production->pluck('customer_id')->filter())->pluck('name', 'id');
        $prodNames = Product::whereIn('id', $production->flatMap->detail->pluck('product_id'))->pluck('name', 'id');
        return view('wms.bin-shift-index', [
            'custNames' => $custNames, 'prodNames' => $prodNames,
            'bins' => Warehouse::where('store_id', $this->wms_sid())->where('type', 'Bin')->with('parent')->orderBy('name')->get(),
            'production' => $production,
            'from_location' => $request->from_location,
            'to_location' => $request->to_location,
            'from_date' => $request->from_date,
            'to_date' => $request->to_date
        ]);
    } catch (\Exception $e) {
        return $e->getMessage();
    }
}

    
     public function binShift_edit($id)
    {
        try {
          $bom = BinshiftMaster::with('detail')->store()->find($id);
        return view('wms.bin-shift-confirm',['bom'=>$bom]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }

    public function binShift_edit_stock($id)
{ 
    try {
        $bom = BinshiftMaster::with('detail')->store()->find($id);
        $fromLocations = Warehouse::Store()
           ->where('type', 'Bin')
          ->get();
        $toLocations =Warehouse::Store()
           ->where('type', 'Bin')
          ->get();
        $products = Product::store()->get();
        $units=Unit::Store()->get();
        if (!$bom) return redirect('bin-shift/list')->with('error', 'Bin shift not found.');
        $lines = $bom->detail->map(fn ($d) => ['product_id' => $d->product_id, 'unit' => $d->unit, 'batch' => $d->batch_code, 'expiry' => $d->expiry ? Carbon::parse($d->expiry)->toDateString() : '',
            'qty' => (float) $d->quantity, 'name' => optional(Product::find($d->product_id))->name])->values()->all();
        return view('wms.bin-shift-form', ['bom' => $bom, 'lines' => $lines,
            'bins' => Warehouse::where('store_id', $this->wms_sid())->where('type', 'Bin')->with('parent')->orderBy('name')->get(),
            'customers' => Customer::store()->orderBy('name')->get(['id', 'name'])]);
        return view('wms.bin-shift-edit', [
            'customers' => Customer::store()->orderBy('name')->get(['id', 'name']),
            'bom' => $bom,
            'fromLocations' => $fromLocations,
            'toLocations' => $toLocations,
            'products' => $products,
            'units' => $units
        ]);
    } catch (\Exception $e) {
        return $e->getMessage();
    }
}


    public function binShift_view($id)
    {
        try {
          $bom = BinshiftMaster::with('detail','fromBin','toBin','user','confirmuser')->store()->find($id);
        return view('wms.bin-shift-view',['bom'=>$bom]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
        public function binShift_print($id)
    {
        try {
          $bom = BinshiftMaster::with('detail','fromBin','toBin','user','confirmuser')->store()->find($id);
        return view('wms.bin-shift-print',['bom'=>$bom]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function binShift_create(Request $request)
    {
        try {
            $productionOrder = ProductionOrder::Store()->get();
            $product = Product::store()->get();
            $fromLocations = Warehouse::Store()
           ->where('type', 'Bin')
          ->get();

           $toLocations = Warehouse::Store()
          ->where('type', 'Bin')
          ->get();

     
        return view('wms.bin-shift-form', ['bom' => null, 'lines' => [], 'bins' => Warehouse::where('store_id', $this->wms_sid())->where('type', 'Bin')->with('parent')->orderBy('name')->get(),
            'customers' => Customer::store()->orderBy('name')->get(['id', 'name'])]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }

public function binShift_store(Request $request)
{
    try {
        $validator = Validator::make($request->all(), [
            'customer_id'     => 'required|integer',
            'select_from_bin' => 'required|integer',
            'select_to_bin'   => 'required|integer|different:select_from_bin',
            'product_id.*'    => 'required|integer',
            'product_id'      => 'required|array|min:1',
            'unit.*'          => 'nullable|integer',
            'quantity.*'      => 'required|numeric|gt:0',
        ], [
            'select_from_bin.required' => 'Please select From Bin.',
            'select_to_bin.required'   => 'Please select To Bin.',
            'select_to_bin.different'  => 'From Bin and To Bin cannot be the same.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }
   $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                ->withInput();
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'bin_shift_create',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
            $message = ($existing && $existing->result_invoice_no)
                ? 'This stock transfer was already created (Invoice No: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
                : 'This stock transfer creation request was already processed. Duplicate request ignored.';

            return redirect('bin-shift/list')
                ->with('info', $message);
        }
         DB::transaction(function () use ($request, $idempotencyToken) {
            $invoice_no = InvoiceNumber::nextInvoiceNumber('bin_shift', Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
            $group_no   = $this->wms_nextGroup();

            /** 
             * 1. Save Master
             */
          $master = BinshiftMaster::create([
    'in_date'        => $request->in_date,
    'in_time'        => date('H:i:s'),
    'invoice_no'     => $invoice_no,
    'user_id'        => Auth::id(),
    'store_id'       => Auth::user()->store_id,
    'narration'      => $request->narration,
    'select_from_bin'=> $request->select_from_bin,
    'select_to_bin'  => $request->select_to_bin,
    'production_order_no'=> 0,
    'status'         => 'Draft',
]);
          BinshiftMaster::whereKey($master->id)->update(['customer_id' => (int) $request->customer_id]);
           
            foreach ($request->input('product_id') as $key => $val) {
                $productId = $request->input('product_id')[$key];
                $unit      = ($request->input('unit')[$key] ?? null) ?: $this->wms_baseUnit($productId);
                if (!$unit) throw new \Exception('No unit is set up for ' . (optional(Product::find($productId))->name ?? 'item #' . $productId) . '.');
                $batch     = $request->input('batch_code')[$key];
                $expiry    = $request->input('expiry')[$key];
                $qty       = $request->input('quantity')[$key];

                // Save Detail
                BinshiftDetail::create([
                    'master_id'          => $master->id,
                    'user_id'             => Auth::id(),
                    'product_id'      => $productId,
                    'unit'            => $unit,
                    'quantity'        => $qty,
                     'store_id'       => Auth::user()->store_id,
                    'batch_code'          => $batch,
                ]);

                // (2026-11-12) move the customer's own lots, FIFO, keeping each lot's owner and attributes
                $this->wms_binShiftMove($master, (int) $request->customer_id, (int) $request->select_from_bin, (int) $request->select_to_bin,
                    (int) $productId, $batch, $expiry, (float) $qty, $group_no, $request->in_date);
            }

            // Update invoice counter
            // (2026-11-18) number already claimed by nextInvoiceNumber() above

        DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $invoice_no,
                    'updated_at'        => now(),
                ]);
        });

        return redirect('bin-shift/list')->with('success', 'Stock transfer completed successfully.');

    } catch (\Exception $e) {
        // Delete the token record since the transaction failed
        if (isset($idempotencyToken)) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }
        Log::error('Bin Shift Store Error: '.$e->getMessage());
        return back()->withInput()->with('error', $e->getMessage());
    }
}

public function binShift_update_stock(Request $request, $id)
{
    try {
         $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                ->withInput();
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'bin_shift_update',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($inserted === 0) {
            $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
            $message = ($existing && $existing->result_invoice_no)
                ? 'This stock transfer was already updated (Invoice No: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
                : 'This stock transfer update request was already processed. Duplicate request ignored.';

            return redirect('bin-shift/list')
                ->with('info', $message);
        }
        DB::beginTransaction();

        // 1. Update Master
        $master = BinshiftMaster::where((new BinshiftMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        $master->update([
            'select_from_bin' => $request->select_from_bin,
            'select_to_bin'   => $request->select_to_bin,
            'narration'       => $request->narration ?? null,
            'in_date'         => $request->in_date,
            'in_time'         => date('H:i:s'),
            'user_id'         => Auth::id(),
            'store_id'        => Auth::user()->store_id,
            'status'          => 'Draft',
        ]);

        $group_no = WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())->where('transaction_id', $id)
            ->where('transaction_type', 'BinShift')
            ->max('group_no');

        if (!$group_no) {
            $group_no = $this->wms_nextGroup();
        }

        if (!$request->customer_id) throw new \Exception('Please select the customer.');
        BinshiftMaster::whereKey($master->id)->update(['customer_id' => (int) $request->customer_id]);
        $this->wms_binShiftReverse($master->id);
        BinshiftDetail::where((new BinshiftDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('master_id', $master->id)->delete();

        foreach ($request->input('product_id') as $key => $productId) {
            $unit   = ($request->input('unit')[$key] ?? null) ?: $this->wms_baseUnit($productId);
            if (!$unit) throw new \Exception('No unit is set up for ' . (optional(Product::find($productId))->name ?? 'item #' . $productId) . '.');
            $batch  = $request->input('batch_code')[$key];
            $expiry = $request->input('expiry')[$key];
            $qty    = $request->input('quantity')[$key];
            BinshiftDetail::create([
                'master_id' => $master->id, 'product_id' => $productId, 'unit' => $unit, 'batch_code' => $batch, 'expiry' => $expiry,
                'quantity' => $qty, 'user_id' => Auth::id(), 'store_id' => Auth::user()->store_id,
            ]);
            $this->wms_binShiftMove($master, (int) $request->customer_id, (int) $request->select_from_bin, (int) $request->select_to_bin,
                (int) $productId, $batch, $expiry, (float) $qty, $group_no, $request->in_date);
        }

              DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $master->invoice_no,
                'updated_at'        => now(),
            ]);
        DB::commit();
        return redirect('bin-shift/list')->with('success', 'Stock transfer updated successfully.');

    } catch (\Exception $e) {
        DB::rollBack();
        
        // Delete the token record since the transaction failed
        if (isset($idempotencyToken)) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }
        
        Log::error('Bin Shift Update Error: '.$e->getMessage());
        return back()->with('error', 'Something went wrong! '.$e->getMessage());
    }
}



public function binShift_getStockBatchwise(Request $request)
{
    $productId  = $request->product_id;
    $unit       = $request->unit;
    $binId      = $request->fromSelect; // bin_id from your form

    $unitDetail = ProductDetail::where('product_id', $productId)
        ->where('unit', $unit)
        ->first();

    if (!$unitDetail || $unitDetail->qty == 0) {
        return response()->json(['stock' => []]);
    }

    $query = WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())->where('item_id', $productId)->where('customer_id', (int) $request->customer_id);

    if ($binId) {
        $query->where('bin_id', $binId);
    }

    $batchStocks = $query->select('batch','expiry')
        ->selectRaw('
            COALESCE(SUM(converted_in_qty), SUM(in_qty), 0) as total_in, 
            COALESCE(SUM(converted_out_qty), SUM(out_qty), 0) + COALESCE(SUM(booked_qty), 0) as total_out
        ')
        ->groupBy('batch','expiry')
        ->get()
        ->map(function ($row) use ($unitDetail) {
            $availableQty = ($row->total_in ?? 0) - ($row->total_out ?? 0);

            if ($availableQty <= 0) {
                return null;
            }

            return [
                'batch_code' => $row->batch,
                'expiry'     => $row->expiry,
                'qty'        => number_format($availableQty / $unitDetail->qty, 3),
            ];
        })
        ->filter();

    return response()->json(['stock' => $batchStocks->values()]);
}

public function binShift_getStock(Request $request)
{
    $productId  = $request->product_id;
    $unit       = $request->unit;
    $batchCode  = $request->batch_code;
    $binId      = $request->fromSelect; // bin_id

    $unitDetail = ProductDetail::where('product_id', $productId)
        ->where('unit', $unit)
        ->first();

    if (!$unitDetail || $unitDetail->qty == 0) {
        return response()->json(['stock' => 0]);
    }

    $query = WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())->where('item_id', $productId)->where('customer_id', (int) $request->customer_id);

    if ($batchCode) {
        $query->where('batch', $batchCode);
    }

    if ($binId) {
        $query->where('bin_id', $binId);
    }

    $stockResult = $query
        ->selectRaw('
            COALESCE(SUM(converted_in_qty), SUM(in_qty), 0) as total_in, 
            COALESCE(SUM(converted_out_qty), SUM(out_qty), 0) + COALESCE(SUM(booked_qty), 0) as total_out
        ')
        ->first();

    $availableQty = ($stockResult->total_in ?? 0) - ($stockResult->total_out ?? 0);
    $stock = $availableQty / $unitDetail->qty;

    return response()->json(['stock' => round($stock, 2)]);
}


public function binShift_checkStock(Request $request)
{
    $productId  = $request->product_id;
    $unit       = $request->unit;
    $binId      = $request->fromSelect; // bin_id
    $batchCode  = $request->batch_code;
    $expiry     = $request->expiry;

    $unitDetail = ProductDetail::where('product_id', $productId)
        ->where('unit', $unit)
        ->first();

    if (!$unitDetail || $unitDetail->qty == 0) {
        return response()->json(['valid' => false]);
    }

    $query = WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())->where('item_id', $productId)->where('customer_id', (int) $request->customer_id)
        ->where('batch', $batchCode);

    if ($expiry) {
        $query->whereDate('expiry', $expiry);
    }

    if ($binId) {
        $query->where('bin_id', $binId);
    }

    $stock = $query->selectRaw('
            COALESCE(SUM(converted_in_qty), SUM(in_qty), 0) as total_in, 
            COALESCE(SUM(converted_out_qty), SUM(out_qty), 0) + COALESCE(SUM(booked_qty), 0) as total_out
        ')
        ->first();

    $availableQty = ($stock->total_in ?? 0) - ($stock->total_out ?? 0);

    if ($availableQty <= 0) {
        return response()->json(['valid' => false]);
    }

    $available = $availableQty / $unitDetail->qty;

    return response()->json([
        'valid'         => true,
        'available_qty' => number_format($available, 2)
    ]);
}




    


    // ======================================================================
    // ChargeMasterController (merged 2026-11-12) -- methods prefixed chargeMaster_
    // ======================================================================


    public function chargeMaster_index()
{
    $charges = ChargeMaster::where((new ChargeMaster)->qualifyColumn('store_id'), $this->wms_sid())->with(['glAccount'])->latest()->get();
    return view('wms.charge-master-index', compact('charges'));
}
    public function chargeMaster_create()
{
 $accounts=AccountHead::Store()->get();   
 return view('wms.charge-master-create', compact('accounts'));
}

public function chargeMaster_store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'gl_id' => 'nullable|exists:account_heads,id',
    ]);

    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
            ->withInput();
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'charge_master_create',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($inserted === 0) {
        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
        $message = ($existing && $existing->result_invoice_no)
            ? 'This charge master was already created (ID: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
            : 'This charge master creation request was already processed. Duplicate request ignored.';

        return redirect()->route('charge-masters.index')->with('info', $message);
    }

    try {
        DB::beginTransaction();

        $charge = ChargeMaster::create([
            'name' => $request->name,
            'gl_id' => $request->gl_id,
            'store_id' => auth()->user()->store_id,
            'user_id' => auth()->id(),
        ]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $charge->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()
            ->route('charge-masters.index')
            ->with('success', 'Charge Master created successfully.');

    } catch (\Exception $e) {
        DB::rollBack();

        // Delete the token record since the transaction failed
        if (isset($idempotencyToken)) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }

        Log::error('Error creating Charge Master: ' . $e->getMessage(), [
            'user_id' => auth()->id(),
            'input'   => $request->all(),
        ]);

        return back()
            ->withInput()
            ->with('error', 'Something went wrong while creating Charge Master. Please try again.');
    }
}
 public function chargeMaster_edit($id)
    {
        $charge = ChargeMaster::where((new ChargeMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
         $accounts=AccountHead::Store()->get(); 
        return view('wms.charge-master-edit', compact('charge', 'accounts'));
    }

  public function chargeMaster_update(Request $request, $id)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'gl_id' => 'nullable|exists:account_heads,id',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate charge master update on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
            ->withInput();
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'charge_master_update',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($inserted === 0) {
        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
        $message = ($existing && $existing->result_invoice_no)
            ? 'This charge master was already updated (ID: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
            : 'This charge master update request was already processed. Duplicate request ignored.';

        return redirect()->route('charge-masters.index')->with('info', $message);
    }

    try {
        DB::beginTransaction();

        $charge = ChargeMaster::where((new ChargeMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        $charge->update([
            'name' => $request->name,
            'gl_id' => $request->gl_id,
        ]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $charge->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()
            ->route('charge-masters.index')
            ->with('success', 'Charge Master updated successfully.');

    } catch (\Exception $e) {
        DB::rollBack();

        // Delete the token record since the transaction failed
        if (isset($idempotencyToken)) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }

        Log::error('Error updating Charge Master: ' . $e->getMessage(), [
            'user_id'   => auth()->id(),
            'charge_id' => $id,
            'input'     => $request->all(),
        ]);

        return back()
            ->withInput()
            ->with('error', 'Something went wrong while updating Charge Master. Please try again.');
    }
}

   public function chargeMaster_destroy(Request $request, $id)
{
    // ✅ IDEMPOTENCY GUARD — blocks duplicate charge master deletion on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'charge_master_delete',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($inserted === 0) {
        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
        $message = ($existing && $existing->result_invoice_no)
            ? 'This charge master was already deleted (ID: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
            : 'This charge master deletion request was already processed. Duplicate request ignored.';

        return redirect()->route('charge-masters.index')->with('info', $message);
    }

    try {
        $charge = ChargeMaster::where((new ChargeMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

        // ✅ Record the result on the token BEFORE deleting
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $charge->id,
                'updated_at'        => now(),
            ]);

        $charge->delete();

        return redirect()->route('charge-masters.index')
            ->with('success', 'Charge Master deleted successfully.');

    } catch (\Exception $e) {
        // Delete the token record since the transaction failed
        if (isset($idempotencyToken)) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }

        Log::error('Error deleting Charge Master: ' . $e->getMessage(), [
            'user_id'   => auth()->id(),
            'charge_id' => $id,
        ]);

        return redirect()->route('charge-masters.index')
            ->with('error', 'Something went wrong while deleting Charge Master. Please try again.');
    }
}


    // ======================================================================
    // CustomerDocumentController (merged 2026-11-12) -- methods prefixed custDoc_
    // ======================================================================
 

    public function custDoc_index()
{
    $documents = CustomerDocument::with('customer')->latest()->store()->get();

    return view('wms.customer-document-index', compact('documents'));
}
    public function custDoc_create()
{
    $billTypes = [
        'Import' => 'Import',
        'Import For Re-Export' => 'Import For Re-Export',
        'Temporary Exit' => 'Temporary Exit',
        'Export' => 'Export',
        'FZ Inter Transfer' => 'FZ Inter Transfer',
        'FZ Bill of Entry' => 'FZ Bill of Entry',
    ];

    $deliveryBasis = ['Normal' => 'Normal'];
    $markupTypes = ['NA' => 'NA'];

    $destinations = PortMaster::store()->get();
    $currencies   = Currancy::store()->get();
    $ports        = PortMaster::store()->get();
    $customers    = Customer::store()->get();
     $units        = Unit::store()->get();
    $invoice_no = $this->custDoc_invoice_no();  
    $gatepass_no = $this->custDoc_gatePass_no(); 

    return view('wms.customer-document-create', compact(
        'billTypes', 'deliveryBasis', 'markupTypes',
        'destinations', 'currencies', 'ports', 'customers','units','gatepass_no','invoice_no'
    ));
}

   public function custDoc_invoice_no(){
        try {
             
         return $invoice_no =  InvoiceNumber::ReturnInvoice('customs_document',Auth::user()->store_id);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
        }

         public function custDoc_gatePass_no(){
        try {
             
         return $invoice_no =  InvoiceNumber::ReturnInvoice('gate_pass_no',Auth::user()->store_id);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
        }

public function custDoc_store(Request $request)
{
    // return $request->all();
    $request->validate([
        'document_type'   => 'nullable|string|max:255',
        'document_date'   => 'required|date',
        'customer_id'     => 'required|exists:customers,id',
        'bill_type'       => 'required|string',
        'currency_id'     => 'required|exists:currency,id',
        'delivery_basis'  => 'required|string',
        'status'          => 'required|string',
        'no_of_packages'  => 'nullable|numeric|min:0',
        'volume'          => 'nullable|numeric|min:0',
        'volume_unit'     => 'nullable|exists:units,id',
        'gross_weight'    => 'nullable|numeric|min:0',
        'gross_weight_unit' => 'nullable|exists:units,id',
        'net_weight'      => 'nullable|numeric|min:0',
        'net_weight_unit' => 'nullable|exists:units,id',
    ]);

    DB::beginTransaction();
    try {
        // (2026-11-18) the number is taken at save under a row lock (the form only shows a preview): two users with the form open no longer save the same number
        $request->merge(['doc_number' => \App\Models\InvoiceNumber::nextInvoiceNumber('customs_document', Auth::user()->store_id)]);
        $request->merge(['gate_pass_no' => 'Gate Pass-' . \App\Models\InvoiceNumber::nextInvoiceNumber('gate_pass_no', Auth::user()->store_id)]);   // was never counted up: every document got the same gate pass
        $document = CustomerDocument::create([
            'doc_number'     => $request->doc_number,
            'gate_pass_no'     => $request->gate_pass_no,
            'document_type'  => $request->document_type,
            'bill_type'     => $request->bill_type,
            'agent_code'     => $request->agent_code,
            'markup_value'   => $request->markup_value,
            'destination_id' => $request->destination_id,
            'description'    => $request->description,
            'currency_id'    => $request->currency_id,
            'export_be_no'   => $request->export_be_no,
            'document_date'  => $request->document_date,
            'release_to'     => $request->release_to,
            'carrier_agent'  => $request->carrier_agent,
            'delivery_basis' => $request->delivery_basis,
            'port_of_loading'=> $request->port_of_loading,
            'da_number'      => $request->da_number,
            'ex_rate'        => $request->ex_rate,
            'export_date'    => $request->export_date,
            'customer_id'    => $request->customer_id,
            'importer_code'  => $request->importer_code,
            'markup_type'    => $request->markup_type,
            'exit_point'     => $request->exit_point,
            'marks'          => $request->marks,
            'status'         => $request->status,
            'exit_date'      => $request->exit_date,
            'store_id'       => Auth::user()->store_id,
            'user_id'        => Auth::id(),
            'operation_type'  => $request->operation_type,
            'gate_in_for'    => $request->gate_in_for,
             'mode_of_transport'    => $request->mode_of_transport,
        ]);

        CustomerDocumentDetail::create([
             'customer_document_id'  => $document->id, 
            'no_of_packages'     => $request->no_of_packages,
            'volume'             => $request->volume,
            'volume_unit'        => $request->volume_unit,
            'gross_weight'       => $request->gross_weight,
            'gross_weight_unit'  => $request->gross_weight_unit,
            'net_weight'         => $request->net_weight,
            'net_weight_unit'    => $request->net_weight_unit,
            'consignee'          => $request->consignee,
            'consignee_address'  => $request->consignee_address,
            'store_id'           => Auth::user()->store_id,
            'user_id'            => Auth::id(),
        ]);
        // (2026-11-18) number already taken at save (nextInvoiceNumber above)
        DB::commit();

        return redirect()->route('customer-document.index')
                         ->with('success', 'Customer Document created successfully!');
    } catch (\Exception $e) {
        DB::rollBack();

        // Log the error
        Log::error('CustomerDocument Store Error', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);

        return redirect()->route('customer-document.create')
                         ->with('error', 'Something went wrong. Please check logs.');
    }
}


public function custDoc_edit($id)
{
    $document = CustomerDocument::where((new CustomerDocument)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);

    $billTypes = [
        'Import' => 'Import',
        'Import For Re-Export' => 'Import For Re-Export',
        'Temporary Exit' => 'Temporary Exit',
        'Export' => 'Export',
        'FZ Inter Transfer' => 'FZ Inter Transfer',
        'FZ Bill of Entry' => 'FZ Bill of Entry',
    ];

    $deliveryBasis = ['Normal' => 'Normal'];
    $markupTypes   = ['NA' => 'NA'];

    $destinations = PortMaster::store()->get();
    $currencies   = Currancy::store()->get();
    $ports        = PortMaster::store()->get();
    $customers    = Customer::store()->get();
    $units        = Unit::store()->get();

    return view('wms.customer-document-edit', compact(
        'document','billTypes','deliveryBasis','markupTypes',
        'destinations','currencies','ports','customers','units'
    ));

}
public function custDoc_update(Request $request, $id)
{
    $validated = $request->validate([
        'document_type'     => 'nullable|string|max:255',
        'document_date'     => 'required|date',
        'customer_id'       => 'required|exists:customers,id',
        'bill_type'         => 'required|string',
        'currency_id'       => 'required|exists:currency,id',
        'delivery_basis'    => 'required|string',
        'status'            => 'required|string',
        'no_of_packages'    => 'nullable|numeric|min:0',
        'volume'            => 'nullable|numeric|min:0',
        'volume_unit'       => 'nullable|exists:units,id',
        'gross_weight'      => 'nullable|numeric|min:0',
        'gross_weight_unit' => 'nullable|exists:units,id',
        'net_weight'        => 'nullable|numeric|min:0',
        'net_weight_unit'   => 'nullable|exists:units,id',
        'details.*.consignee'         => 'nullable|string',
        'details.*.consignee_address' => 'nullable|string',
        'details.*.no_of_packages'    => 'nullable|numeric|min:0',
        'details.*.volume'            => 'nullable|numeric|min:0',
        'details.*.volume_unit'       => 'nullable|exists:units,id',
        'details.*.gross_weight'      => 'nullable|numeric|min:0',
        'details.*.gross_weight_unit' => 'nullable|exists:units,id',
        'details.*.net_weight'        => 'nullable|numeric|min:0',
        'details.*.net_weight_unit'   => 'nullable|exists:units,id',
    ]);

    try {
        DB::beginTransaction();

        // Step 1: Update Master
        $document = CustomerDocument::where((new CustomerDocument)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        $document->update([
             'gate_pass_no'     => $request->gate_pass_no,
            'doc_number'      => $request->doc_number,
            'document_type'   => $request->document_type,
            'bill_type'       => $request->bill_type,
            'agent_code'      => $request->agent_code,
            'markup_value'    => $request->markup_value,
            'destination_id'  => $request->destination_id,
            'description'     => $request->description,
            'currency_id'     => $request->currency_id,
            'export_be_no'    => $request->export_be_no,
            'document_date'   => $request->document_date,
            'release_to'      => $request->release_to,
            'carrier_agent'   => $request->carrier_agent,
            'delivery_basis'  => $request->delivery_basis,
            'port_of_loading' => $request->port_of_loading,
            'da_number'       => $request->da_number,
            'ex_rate'         => $request->ex_rate,
            'export_date'     => $request->export_date,
            'customer_id'     => $request->customer_id,
            'importer_code'   => $request->importer_code,
            'markup_type'     => $request->markup_type,
            'exit_point'      => $request->exit_point,
            'marks'           => $request->marks,
            'status'          => $request->status,
            'exit_date'       => $request->exit_date,
            'store_id'        => Auth::user()->store_id,
            'user_id'         => Auth::id(),
             'operation_type'  => $request->operation_type,
            'gate_in_for'    => $request->gate_in_for,
            'mode_of_transport'    => $request->mode_of_transport,
        ]);

        // Step 2: Replace Details (delete old → insert new)
        $document->details()->delete();

        if ($request->has('details')) {
            foreach ($request->details as $detail) {
                CustomerDocumentDetail::create([
                    'customer_document_id'  => $document->id,
                    'no_of_packages'        => $detail['no_of_packages'] ?? null,
                    'volume'                => $detail['volume'] ?? null,
                    'volume_unit'           => $detail['volume_unit'] ?? null,
                    'gross_weight'          => $detail['gross_weight'] ?? null,
                    'gross_weight_unit'     => $detail['gross_weight_unit'] ?? null,
                    'net_weight'            => $detail['net_weight'] ?? null,
                    'net_weight_unit'       => $detail['net_weight_unit'] ?? null,
                    'consignee'             => $detail['consignee'] ?? null,
                    'consignee_address'     => $detail['consignee_address'] ?? null,
                    'store_id'              => Auth::user()->store_id,
                    'user_id'               => Auth::id(),
                ]);
            }
        }

        DB::commit();

        return redirect()->route('customer-document.index')
                         ->with('success', 'Customer Document updated successfully!');
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error('CustomerDocument Update Error', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);
        return back()->with('error', 'Something went wrong while updating the document.');
    }
}





public function custDoc_show($id)
{
    $document = CustomerDocument::where((new CustomerDocument)->qualifyColumn('store_id'), $this->wms_sid())->with('details', 'customer', 'currency', 'destination')->findOrFail($id);

    return view('wms.customer-document-show', compact('document'));
}



public function custDoc_destroy($id)
{
    try {
        $document = CustomerDocument::where((new CustomerDocument)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        $document->delete();

        return redirect()->route('customer-document.index')
                         ->with('success', 'Customer Document deleted successfully!');
    } catch (\Exception $e) {
        return back()->with('error', 'Delete failed: ' . $e->getMessage());
    }
}


    // ======================================================================
    // DeliveryController (merged 2026-11-12) -- methods prefixed delivery_
    // ======================================================================

        public function delivery_invoice_no(){
        try {
             
         return $invoice_no =  InvoiceNumber::ReturnInvoice('delivery_code',Auth::user()->store_id);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
                 }
  public function delivery_create()
{
    $containers = ContainerMaster::store()->get();
    $orders = OutboundMaster::select('id','doc_number')->Store()->get();
    $cartons = WmsPackingDetail::store()->get();
    
    $pallets  = Palletization::store()->get();
   $notPackedItems = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->with('item')
        ->get()
        ->filter(function($detail){
            $packedQty = WmsPackingDetail::where((new WmsPackingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('item_id', $detail->item_id)
                ->whereHas('packingMaster', function($q) use ($detail){
                    $q->where('picking_master_id', $detail->picking_master_id);
                })
                ->sum('qty');

            return $packedQty < $detail->qty; 
        });
    $avail = $this->wms_availForForms();
    return view('wms.delivery-create',['invoice_no'=>$this->delivery_invoice_no()], compact('containers','orders','cartons','notPackedItems','pallets','avail'));
}

public function delivery_store(Request $request)
{
    $request->validate([
        'delivery_reference' => 'required|string|max:255',
         'loading_type' => 'required|string|max:255',
        'details'            => 'required|array|min:1',
        'details.*.order_id' => 'required|integer',
        'details.*.type'     => 'required|string',
        'details.*.qty'      => 'required',
    ]);

    if ($why = $this->wms_deliveryCheck($request->details ?? [], null)) {
        return back()->withInput()->with('error', $why);
    }

    DB::beginTransaction();
    try {
        // (2026-11-18) the number is taken at save under a row lock (the form only shows a preview): two users with the form open no longer save the same number
        $request->merge(['delivery_reference' => \App\Models\InvoiceNumber::nextInvoiceNumber('delivery_code', Auth::user()->store_id)]);
        // Save master
        $master = DeliveryMaster::create([
            'delivery_reference' => $request->delivery_reference,
            'loading_type'       => $request->loading_type,
            'container_number'   => $request->container_number,
            'vehicle_no'         => $request->vehicle_no,
            'container_id'       => $request->container_id,
            'driver'             => $request->driver,
            'mobile_no'          => $request->mobile_no,
            'id_number'          => $request->id_number,
            'status'             => 1,
            'store_id'           => auth()->user()->store_id ?? 1, // adjust as needed
            'user_id'            => auth()->id(),
        ]);

        // Save details
        foreach ($request->details as $detail) {
                 DeliveryDetail::create([
                'delivery_master_id' => $master->id,
                'order_id'           => $detail['order_id'],
                'doc_number'         => $detail['doc_number'] ?? null,
                'type'               => $detail['type'],
                'carton_barcode'     => $detail['carton_barcode'] ?? null,
                'item_id'            => $detail['item_id'] ?? null,
                'pallet_id'          => $detail['pallet_id'] ?? null,
                'qty'                => $detail['qty'],
                'status'             => 1,
                'store_id'           => auth()->user()->store_id ?? 1,
                'user_id'            => auth()->id(),
            ]);
        }
        // (2026-11-18) number already taken at save (nextInvoiceNumber above)
        DB::commit();
        return redirect()->route('delivery.index')->with('success', 'Delivery created successfully');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Error: '.$e->getMessage());
    }
}


public function delivery_index()
{
    $deliveries = DeliveryMaster::with('details')
        ->store()
        ->latest()
        ->get();

    return view('wms.delivery-index', compact('deliveries'));
}
public function delivery_edit($id)
{
    $delivery = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);

    if ($delivery->status != 1) {
        return redirect()->route('delivery.index')
            ->with('error', 'Only status 1 deliveries can be edited.');
    }

    // Load reference data like in create()
    $containers = ContainerMaster::store()->get();
    $orders     = OutboundMaster::select('id','doc_number')->store()->get();
    $cartons    = WmsPackingDetail::store()->get();
    $pallets    = Palletization::store()->get();

    $notPackedItems = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->with('item')
        ->get()
        ->filter(function($detail){
            $packedQty = WmsPackingDetail::where((new WmsPackingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('item_id', $detail->item_id)
                ->whereHas('packingMaster', function($q) use ($detail){
                    $q->where('picking_master_id', $detail->picking_master_id);
                })
                ->sum('qty');

            return $packedQty < $detail->qty; 
        });

    return view('wms.delivery-edit', compact(
        'delivery','containers','orders','cartons','pallets','notPackedItems'
    ));
}

public function delivery_update(Request $request, $id)
{
    $request->validate([
        'delivery_reference' => 'required|string|max:255',
        'loading_type' => 'required|string|max:255',
        'details'            => 'nullable|array',
        'details.*.order_id' => 'required_with:details|integer',
        'details.*.type'     => 'required_with:details|string',
        'details.*.qty'      => 'required_with:details',
    ]);

    $delivery = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);

    if ($delivery->status != 1) {
        return redirect()->route('delivery.index')
            ->with('error', 'Only status 1 deliveries can be updated.');
    }

    if ($request->has('details') && ($why = $this->wms_deliveryCheck($request->details ?? [], (int) $delivery->id))) {
        return back()->withInput()->with('error', $why);
    }

    DB::beginTransaction();
    try {
        // Update master
        $delivery->update([
            'delivery_reference' => $request->delivery_reference,
             'loading_type'       => $request->loading_type,
            'container_number'   => $request->container_number,
            'vehicle_no'         => $request->vehicle_no,
            'container_id'       => $request->container_id,
            'driver'             => $request->driver,
            'mobile_no'          => $request->mobile_no,
            'id_number'          => $request->id_number,
        ]);

        // Update details if provided
        if ($request->has('details')) {
            // Option 1: delete all old details and re-insert
            $delivery->details()->delete();

            foreach ($request->details as $detail) {
                    DeliveryDetail::create([
                    'delivery_master_id' => $delivery->id,
                    'order_id'           => $detail['order_id'],
                    'doc_number'         => $detail['doc_number'] ?? null,
                    'type'               => $detail['type'],
                    'carton_barcode'     => $detail['carton_barcode'] ?? null,
                    'item_id'            => $detail['item_id'] ?? null,
                    'pallet_id'          => $detail['pallet_id'] ?? null,
                    'qty'                => $detail['qty'],
                    'status'             => 1,
                    'store_id'           => auth()->user()->store_id ?? 1,
                    'user_id'            => auth()->id(),
                ]);
            }
        }

        DB::commit();
        return redirect()->route('delivery.index')->with('success', 'Delivery updated successfully.');
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->with('error', 'Error: '.$e->getMessage());
    }
}

public function delivery_destroy($id)
{
    $delivery = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
    if ((int) $delivery->status === 2) {
        return redirect()->route('delivery.index')->with('error', 'A completed delivery cannot be deleted.');
    }
    $delivery->details()->delete();
    $delivery->delete();

    return redirect()->route('delivery.index')->with('success', 'Delivery deleted successfully.');
}

public function delivery_view($id)
{
    $delivery = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);
    return view('wms.delivery-view', compact('delivery'));
}
public function delivery_complete($id)
{
    $delivery = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);

    if ($delivery->status != 1) {
        return redirect()->route('delivery.index')
            ->with('error', 'Only status 1 deliveries can be completed.');
    }

    return view('wms.delivery-complete', compact('delivery'));
}

public function delivery_markComplete($id)
{
    $delivery = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

    if ($delivery->status != 1) {
        return redirect()->route('delivery.index')
            ->with('error', 'Only status 1 deliveries can be marked complete.');
    }

    $delivery->update(['status' => 2]);

    return redirect()->route('delivery.index')->with('success', 'Delivery marked as completed.');
}




    // ======================================================================
    // ItemMasterController (merged 2026-11-12) -- methods prefixed itemMaster_
    // ======================================================================


public function itemMaster_index()
{
    $products = Product::with('details')
        ->where('product_type', 'Storage')
        ->paginate();

    return view('wms.item-master-index', compact('products'));
}
     public function itemMaster_create()
    {
         $categories=Category::Store()->Active()->get();
         $customers=Customer::Store()->Active()->get();
         $units = Unit::Store()->get();
        return view('wms.item-master-create', compact('units','categories','customers'));
   
}

public function itemMaster_store(Request $request)
{
    try {
        // return $request->all();
        // STEP 1: Validate
        $request->validate([
            'supplier_id'      => 'required|exists:customers,id',
            'category_id'      => 'required|exists:category,id',
            'sub_category_id'  => 'required|exists:sub_categorys,id',
            'name'             => 'required|string|max:255',
             'base_unit_id'  => 'required|exists:units,id',
        ]);

        DB::beginTransaction();

        // STEP 2: Insert product
    $product = Product::create([
    'supplier_id'             => $request->supplier_id,
    'category_id'             => $request->category_id,
    'sub_category_id'         => $request->sub_category_id,
    'tax_id'                  => 0,
    'name'                    => $request->name,
    'description'             => $request->description,
    'global_code'             => $request->global_code,
    'status'                  => $request->status,
    'pick_type'               => $request->pick_type,
    'inventory_equired'       => $request->inventory_equired,   
    'serial_barcode_required' => $request->serial_barcode_required,
    'batch_code_required'     => $request->batch_code_required,
    'expiry_required'         => $request->expiry_required,
    'temperature_controlled'  => $request->temperature_controlled,
    'imco'                    => $request->imco,
    'hs_code'                 => $request->hs_code,
    'weight'                  => $request->weight,
    'weight_unit'             => $request->weight_unit,
    'volume'                  => $request->volume,
    'volume_unit'             => $request->volume_unit,
    'length'                  => $request->length,
    'width'                   => $request->width,
    'height'                  => $request->height,
    'base_unit_id'            => $request->base_unit_id,
    'source'                  => 'WMS',
    'store_id'                => Auth::user()->store_id,
    'product_type'            => 'Storage',
    'rate_change_allowed'     => 'NO',
    'brand_id'                => 0,
    'tax_percentage'          => 0,
    'tax_inclusive'           => 0,
    'price'                   => '0.00',
    'base_unit_qty'           => 1,
    'base_unit_discount'      => '0.00',
    'base_unit_op_stock'      => 0,
    'is_multiple_unit'        => 0,
    'product_qty'             => '0.00',


        ]);
          ProductDetail::create([
    'barcode'      => null, 
    'ProductUnitId'=> 0,
    'product_id'   => $product->id,
    'unit'         => $product->base_unit_id,
    'qty'          => 0,
    'discount'     => 0.00,
    'op_stock'     => 0.000,
    'price'        => 0.000, 
    'return_price' => 0.00,
    'base_unit'    => 'YES',
    'convert_qty'  => 0.000,
    'store_id'     => Auth::user()->store_id,
]);

        
        DB::commit();

        return redirect()->route('item-master.index')->with('success', 'Product created successfully.');

    } catch (\Exception $e) {
        DB::rollBack();

        Log::error('Product Store Error: '.$e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'input' => $request->all()
        ]);

        // Redirect to custom error page
    }
}



public function itemMaster_edit($id)
{
    $product = Product::with('details')->findOrFail($id);

    $categories = Category::Store()->Active()->get();
    $customers  = Customer::Store()->Active()->get();
    $units      = Unit::Store()->get();
    $subCategories = SubCategory::where('category_id', $product->category_id)->get();

    return view('wms.item-master-edit', compact('product', 'categories', 'customers', 'units', 'subCategories'));
}

public function itemMaster_update(Request $request, $id)
{
    try {
        $request->validate([
            'supplier_id'     => 'required|exists:customers,id',
            'category_id'     => 'required|exists:category,id',
            'sub_category_id' => 'required|exists:sub_categorys,id',
            'name'            => 'required|string|max:255',
             'base_unit_id'  => 'required|exists:units,id',
        ]);

        DB::beginTransaction();

        $product = Product::findOrFail($id);

        $product->update([
           'supplier_id'             => $request->supplier_id,
    'category_id'             => $request->category_id,
    'sub_category_id'         => $request->sub_category_id,
    'tax_id'                  => 0,
    'name'                    => $request->name,
    'description'             => $request->description,
    'global_code'             => $request->global_code,
    'status'                  => $request->status,
    'pick_type'               => $request->pick_type,
    'inventory_equired'       => $request->inventory_equired,   
    'serial_barcode_required' => $request->serial_barcode_required,
    'batch_code_required'     => $request->batch_code_required,
    'expiry_required'         => $request->expiry_required,
    'temperature_controlled'  => $request->temperature_controlled,
    'imco'                    => $request->imco,
    'hs_code'                 => $request->hs_code,
    'weight'                  => $request->weight,
    'weight_unit'             => $request->weight_unit,
    'volume'                  => $request->volume,
    'volume_unit'             => $request->volume_unit,
    'length'                  => $request->length,
    'width'                   => $request->width,
    'height'                  => $request->height,
    'base_unit_id'            => $request->base_unit_id,
    'source'                  => 'WMS',
    'store_id'                => Auth::user()->store_id,
    'product_type'            => 'Storage',
    'rate_change_allowed'     => 'NO',
    'brand_id'                => 0,
    'tax_percentage'          => 0,
    'tax_inclusive'           => 0,
    'price'                   => '0.00',
    'base_unit_qty'           => 1,
    'base_unit_discount'      => '0.00',
    'base_unit_op_stock'      => 0,
    'is_multiple_unit'        => 0,
    'product_qty'             => '0.00',
        ]);

        // update detail base unit
        ProductDetail::where('product_id', $product->id)
            ->update([
               'barcode'      => null, // nullable
               'ProductUnitId'=> 0,
               'product_id'   => $product->id,
               'unit'         => $product->base_unit_id,
               'qty'          => 0,
               'discount'     => 0.00,
               'op_stock'     => 0.000,
               'price'        => 0.000,
               'return_price' => 0.00,
               'base_unit'    => 'YES',
               'convert_qty'  => 0.000,
                'store_id'     => Auth::user()->store_id,
            ]);

        DB::commit();

        return redirect()->route('item-master.index')->with('success', 'Product updated successfully.');

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Product Update Error: '.$e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'input' => $request->all()
        ]);
        return back()->with('error', 'Something went wrong while updating the product.');
    }
}

public function itemMaster_destroy($id)
{
    try {
        DB::beginTransaction();

        $product = Product::findOrFail($id);

        ProductDetail::where('product_id', $product->id)->delete();

        $product->delete();

        DB::commit();

        return redirect()->route('item-master.index')->with('success', 'Product deleted successfully.');
    } catch (\Exception $e) {
        DB::rollBack();

        Log::error('Product Delete Error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'product_id' => $id
        ]);

        return redirect()->route('item-master.index')->with('error', 'Failed to delete product.');
    }
}




    // ======================================================================
    // JobOrderController (merged 2026-11-12) -- methods prefixed jobOrder_
    // ======================================================================

    public function jobOrder_index() {
    $jobOrders = JobOrder::where((new JobOrder)->qualifyColumn('store_id'), $this->wms_sid())->with(['customer', 'user'])->orderBy('id','desc')->paginate(20);
    $currencyDecimals = \App\Models\Currancy::Store()
        ->where('is_default', 1)
        ->whereNull('deleted_at')
        ->value('no_of_decimals') ?? 2;
    return view('wms.job-order-index', compact('jobOrders','currencyDecimals'));
}

    public function jobOrder_create()
    { 
        $customers = Customer::store()->get();  
        $chargeMasters = ChargeMaster::store()->get(); // Fetch charge codes

        return view('wms.job-order-create', compact('customers','chargeMasters'));
    }


public function jobOrder_getJobNumbers($customerId)
{
    $jobs = AsnHeader::where('customer_id', $customerId)
                ->where('store_id', auth()->user()->store_id) 
                ->whereNotNull('job_number')
                ->select('job_number')
                ->distinct()
                ->get();

    return response()->json($jobs);
}







    // AJAX - get ASN doc_numbers by customer + job_number
    public function jobOrder_getAsnDocs(Request $request)
    {
        $docs = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->where('customer_id', $request->customer_id)
                    ->where('job_number', $request->job_number)
                    ->select('doc_number')
                    ->get();

        return response()->json($docs);
    }

        public function jobOrder_store(Request $request)
    {
        DB::beginTransaction();
 
        try {
            // Step 1: Save JobOrder
            $jobOrder = JobOrder::create([
                'customer_id' => $request->customer_id,
                'job_number'  => $request->job_number,
                'date'        => $request->date,
                'status'      => 'Active',
                'store_id'    => Auth::user()->store_id,
                'user_id'     => Auth::id(),
            ]);

            // Step 2: Save JobOrderDetails
            if ($request->has('asn_number')) {
                foreach ($request->asn_number as $i => $doc) {

                    JobOrderDetail::create([
                        'job_order_id'   => $jobOrder->id,
                        'asn_number'     => $doc,
                         'invoice_no'    =>null,
                        'charge_code'    => $request->charge_code[$i] ?? null,
                        'basis'          => $request->basis[$i] ?? null,
                        'qty'            => $request->qty[$i] ?? 0,
                        'selling_rate'   => $request->selling_rate[$i] ?? 0,
                        'selling_amount' => $request->selling_amount[$i] ?? 0,
                        'cost_rate'      => $request->cost_rate[$i] ?? 0,
                        'cost_amount'    => $request->cost_amount[$i] ?? 0,
                        'po_number'      => $request->po_number[$i] ?? null,
                        'store_id'       => Auth::user()->store_id,
                        'user_id'        => Auth::id(),
                    ]);

                }
            }

            // Step 3: Commit transaction
            DB::commit();

            return redirect()->route('job-order.index')
                             ->with('success', 'Job Order created successfully');

        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Failed to create Job Order: ' . $e->getMessage());
        }
    }

       public function jobOrder_edit($id)
    {
        $jobOrder = JobOrder::where((new JobOrder)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);
        $customers = Customer::store()->get();  
        $chargeMasters = ChargeMaster::store()->get();

        return view('wms.job-order-edit', compact('jobOrder','customers','chargeMasters'));
    }

    public function jobOrder_update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $jobOrder = JobOrder::where((new JobOrder)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
            $jobOrder->update([
                'customer_id' => $request->customer_id,
                'job_number'  => $request->job_number,
                'date'        => $request->date,
            ]);

            // Delete old details
            JobOrderDetail::where((new JobOrderDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('job_order_id', $id)->delete();

            // Insert updated details
            if ($request->has('asn_number')) {
                foreach ($request->asn_number as $i => $doc) {

                    JobOrderDetail::create([
                        'job_order_id'   => $jobOrder->id,
                        'asn_number'     => $doc,
                        'charge_code'    => $request->charge_code[$i] ?? null,
                        'basis'          => $request->basis[$i] ?? null,
                        'qty'            => $request->qty[$i] ?? 0,
                        'selling_rate'   => $request->selling_rate[$i] ?? 0,
                        'selling_amount' => $request->selling_amount[$i] ?? 0,
                        'cost_rate'      => $request->cost_rate[$i] ?? 0,
                        'cost_amount'    => $request->cost_amount[$i] ?? 0,
                        'po_number'      => $request->po_number[$i] ?? null,
                        'store_id'       => Auth::user()->store_id,
                        'user_id'        => Auth::id(),
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('job-order.index')->with('success', 'Job Order updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Failed to update Job Order: ' . $e->getMessage());
        }
    }

    public function jobOrder_destroy($id)
    {
        DB::beginTransaction();
        try {
            $jobOrder = JobOrder::where((new JobOrder)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
            JobOrderDetail::where((new JobOrderDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('job_order_id', $id)->delete();
            $jobOrder->delete();

            DB::commit();
            return redirect()->route('job-order.index')->with('success', 'Job Order deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Failed to delete Job Order: ' . $e->getMessage());
        }
    }

    // JobOrderController.php

public function jobOrder_show($id)
{
    $jobOrder = JobOrder::where((new JobOrder)->qualifyColumn('store_id'), $this->wms_sid())->with(['customer', 'user', 'details.charge'])->findOrFail($id);
    return view('wms.job-order-view', compact('jobOrder'));
}

  public function jobOrder_invoice_generate()
    {
         $customers = Customer::store()->get(); 
        $tax = \App\Models\Tax::Store()->first();
        $vatRate = (float) ($tax->percentage ?? 0);
        $dec = $this->wms_dec();
        return view('wms.job-order-create-invoice', compact('customers', 'vatRate', 'dec'));
    }





public function jobOrder_createInvoice(Request $request)
{
    $request->validate([
        'customer_id'   => 'required|integer',
        'job_order_ids' => 'required|array|min:1',
        'invoice_date'  => 'nullable|date',
    ]);
    $sid = $this->wms_sid();
    $dec = $this->wms_dec();
    $date = $request->input('invoice_date') ?: now()->toDateString();
    $applyVat = $request->boolean('apply_vat', true);

    DB::beginTransaction();
    try {
        $customer = Customer::store()->whereKey($request->customer_id)->first();
        if (!$customer) throw new \Exception('Customer not found.');

        $ids = array_values(array_unique(array_map('intval', $request->job_order_ids)));
        $details = JobOrderDetail::where((new JobOrderDetail)->qualifyColumn('store_id'), $sid)->whereIn('id', $ids)
            ->where(fn ($q) => $q->whereNull('invoice_no')->orWhere('invoice_no', ''))
            ->whereHas('jobOrder', fn ($q) => $q->where('customer_id', $customer->id))
            ->with('charge')->lockForUpdate()->get();
        if ($details->count() !== count($ids)) {
            throw new \Exception('Some of the selected lines are already invoiced or belong to another customer. Reload the lines and try again.');
        }

        // revenue per charge GL, rounded per GL so the entry balances to the cent
        $byGl = [];
        foreach ($details as $d) {
            $gl = $d->charge->gl_id ?? null;
            if (!$gl) throw new \Exception('Charge "' . ($d->charge->name ?? $d->charge_code) . '" has no revenue GL. Set it in Charge master.');
            $byGl[$gl] = ($byGl[$gl] ?? 0) + (float) $d->selling_amount;
        }
        $byGl = array_map(fn ($v) => round($v, $dec), $byGl);
        $amount = round(array_sum($byGl), $dec);
        if ($amount <= 0) throw new \Exception('The selected lines have no amount to invoice.');

        $tax = \App\Models\Tax::Store()->first();
        $rate = $applyVat ? (float) ($tax->percentage ?? 0) : 0.0;
        $vat = round($amount * $rate / 100, $dec);
        $total = round($amount + $vat, $dec);

        $invoice_no = InvoiceNumber::nextInvoiceNumber('job_order', Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
        $invoice = GenerateInvoice::create([
            'customer_id'   => $customer->id,
            'invoice_no'    => $invoice_no,
            'invoice_date'  => $date,
            'currency'      => $request->currency ?: 'AED',
            'exchange_rate' => 1,
            'amount'        => $amount,
            'vat'           => $vat,
            'total'         => $total,
            'store_id'      => $sid,
            'user_id'       => Auth::id(),
            'status'        => 1,
        ]);
        // (2026-11-18) number already claimed by nextInvoiceNumber() above
        JobOrderDetail::whereIn('id', $details->pluck('id'))->update(['invoice_no' => $invoice_no]);

        // receivable sub-ledger (customer statement, ageing, receipt allocation)
        $os = new \App\Models\InvoiceOutstanding;
        $os->customer_id = $customer->id;
        $os->master_id = $invoice->id;
        $os->invoice_no = $invoice_no;
        $os->invoice_date = $date;
        $os->invoice_type = 'WMS';
        $os->amount = $total;
        $os->paid = 0;
        $os->van_id = 0;
        $os->store_id = $sid;
        $os->user_id = Auth::id();
        $os->narration = 'Warehouse services ' . $invoice_no;
        $os->reference = '';
        $os->transaction_status = 0;
        $os->save();

        // general ledger: Dr customer receivable / Cr charge revenue GLs / Cr VAT payable
        $settings = \App\Models\StoreSettings::where('store_id', $sid)->first();
        if (($settings->account_posting ?? 'No') === 'Yes') {
            if (!$customer->receivable_gl_id) throw new \Exception('Customer ' . $customer->name . ' has no receivable GL.');
            if ($vat > 0 && !($tax->payable_gl ?? null)) throw new \Exception('VAT payable GL is not set on the store tax.');
            $group = (int) \App\Models\SystemCounter::next('account_transactions_group');
            $narr = 'Warehouse services ' . $invoice_no;
            $dr = 0; $cr = 0;
            \App\Models\AccountTransactions::saveaccount($group, $invoice_no, $date, $customer->receivable_gl_id, $invoice->id, $narr, 'WMS Invoice', $total, null, $narr);
            $dr += $total;
            foreach ($byGl as $gl => $amt) {
                if ($amt == 0) continue;
                \App\Models\AccountTransactions::saveaccount($group, $invoice_no, $date, $gl, $invoice->id, $narr, 'WMS Invoice', null, $amt, $narr);
                $cr += $amt;
            }
            if ($vat > 0) {
                \App\Models\AccountTransactions::saveaccount($group, $invoice_no, $date, $tax->payable_gl, $invoice->id, 'Output VAT', 'WMS Invoice', null, $vat, $narr);
                $cr += $vat;
            }
            if (abs(round($dr - $cr, $dec)) > 0) throw new \Exception("Ledger entry does not balance (Dr $dr / Cr $cr).");
        }

        DB::commit();
    } catch (\Throwable $e) {
        DB::rollBack();
        Log::error('WMS invoice: ' . $e->getMessage());
        return back()->withInput()->with('error', 'Invoice not created: ' . $e->getMessage());
    }

    return redirect()->route('invoice-generate.index')->with('success', "Invoice $invoice_no created.");
}


public function jobOrder_invoice_index()
{
    $invoices = GenerateInvoice::where((new GenerateInvoice)->qualifyColumn('store_id'), $this->wms_sid())->with('customer')
        ->orderBy('id', 'desc')
        ->get();

        $currencyDecimals = \App\Models\Currancy::Store()
        ->where('is_default', 1)
        ->whereNull('deleted_at')
        ->value('no_of_decimals') ?? 2;

    return view('wms.job-order-invoice', compact('invoices','currencyDecimals'));
}


public function jobOrder_getcustJobNumbers($customer_id)
{
    $jobs = JobOrder::where('customer_id', $customer_id)
            ->where('store_id', auth()->user()->store_id)
            ->select('id','job_number')
            ->distinct()
            ->get();

    return response()->json($jobs);
}


public function jobOrder_getJobDetails(Request $request)
{
    $query = JobOrderDetail::where((new JobOrderDetail)->qualifyColumn('store_id'), $this->wms_sid())->with('jobOrder')
        ->whereHas('jobOrder', function($q) use($request){
            $q->where('customer_id', $request->customer_id);
            if($request->job_number){
                $q->where('job_number', $request->job_number);
            }
        })
        ->where(fn ($q) => $q->whereNull('invoice_no')->orWhere('invoice_no', ''))
        ->get();

    $data = $query->map(function($row){
        return [
            'id'          => $row->id,
            'date'        => $row->jobOrder->date,
            'job_number'  => $row->jobOrder->job_number,
            'asn_number'  => $row->asn_number,
            'charge_code'   => $row->charge ? $row->charge->name : '',
            'basis'       => $row->basis,
            'qty'         => $row->qty,
            'selling_rate'=> $row->selling_rate,
            'selling_amount'=> $row->selling_amount,
        ];
    });

    return response()->json($data);
}




    // ======================================================================
    // OutboundController (merged 2026-11-12) -- methods prefixed outbound_
    // ======================================================================

 public function outbound_index()
{
    $masters = OutboundMaster::where('store_id', Auth::user()->store_id)
                ->with(['details', 'customer'])
                ->latest()->get();
    // stage per outbound: picklist -> picking -> complete
    $picklists = WmsPicklistMaster::where((new WmsPicklistMaster)->qualifyColumn('store_id'), $this->wms_sid())
        ->whereIn('outbound_master_id', $masters->pluck('id'))->get(['id', 'outbound_master_id', 'picking_created'])->keyBy('outbound_master_id');
    $pickings = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())
        ->whereIn('picklist_master_id', $picklists->pluck('id'))->get(['id', 'picklist_master_id', 'status'])->keyBy('picklist_master_id');

    return view('wms.outbound-index', compact('masters', 'picklists', 'pickings'));
} 

    public function outbound_create()
    {       
        $customers  = Customer::Store()->Active()->get();
        $products = Product::store()->get();
        return view('wms.outbound-create',['invoice_no'=>$this->outbound_invoice_no()], compact('products','customers'));
    }

       public function outbound_invoice_no(){
        try {
             
         return $invoice_no =  InvoiceNumber::ReturnInvoice('outbound_code',Auth::user()->store_id);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
                 }

public function outbound_store(Request $request)
{
    try {
        $request->validate([
            'customer_id'      => 'required|exists:customers,id',
            'idempotency_token' => 'required|string|max:100',   // ← ADD
        ]);

        // ✅ IDEMPOTENCY GUARD — blocks duplicate outbound creation on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                ->withInput();
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            if ($existing->result_invoice_no) {
                return redirect()->route('outbound.index')
                    ->with('success', "Outbound already created (No: {$existing->result_invoice_no}).");
            }
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'outbound_create',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        DB::beginTransaction();

        // (2026-11-18) the number is taken at save under a row lock (the form only shows a preview): two users with the form open no longer save the same number
        $request->merge(['doc_number' => \App\Models\InvoiceNumber::nextInvoiceNumber('outbound_code', Auth::user()->store_id)]);
        $master = OutboundMaster::create([
            'doc_number'   => $request->doc_number,
            'customer_id'   => $request->customer_id,
            'reference_no' => $request->reference_no,
            'store_id'     => Auth::user()->store_id,
            'user_id'      => Auth::user()->id,
        ]);

        if ($request->has('rows')) {
            foreach ($request->rows as $row) {
                $master->details()->create([
                    'item_id'        => $row['item_id'] ?? null,
                    'qty'            => $row['qty'] ?? 0,
                    'coo'            => $row['coo'] ?? null,
                    'be_number'      => $row['be_number'] ?? null,
                    'serial_barcode' => $row['serial_barcode'] ?? null,
                    'batch'          => $row['batch'] ?? null,
                    'expiry'         => $row['expiry'] ?? null,
                    'pallet_id'      => $row['pallet_id'] ?? null,
                    'store_id'       => Auth::user()->store_id,
                    'user_id'        => Auth::user()->id,
                ]);
            }
        }

        // (2026-11-18) number already taken at save (nextInvoiceNumber above)
        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $master->doc_number,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('outbound.index')->with('success', 'Outbound created successfully');

    } catch (\Exception $e) {
        DB::rollBack();

        // Release the reserved token on failure
        if (isset($idempotencyToken) && $idempotencyToken) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }

        return redirect()->back()->with('error', 'Failed to create Outbound: ' . $e->getMessage());
    }
}


    public function outbound_edit($id)
    {
        $master = OutboundMaster::where((new OutboundMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);
                $products = Product::store()->get();
                 $customers  = Customer::Store()->Active()->get();

        return view('wms.outbound-edit', compact('master','products','customers'));
    }

public function outbound_update(Request $request, $id)
{
    $request->validate([
        'customer_id' => 'required|exists:customers,id',
        'idempotency_token' => 'required|string|max:100',   // ← ADD
    ]);

    // ✅ IDEMPOTENCY GUARD
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
            ->withInput();
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        if ($existing->result_invoice_no) {
            return redirect()->route('outbound.index')
                ->with('success', "Outbound already updated (No: {$existing->result_invoice_no}).");
        }
        return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'outbound_update',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
    }

    try {
        DB::beginTransaction();

        $master = OutboundMaster::where((new OutboundMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

        $master->update([
            'doc_number'   => $request->doc_number,
            'customer_id'  => $request->customer_id,
            'reference_no' => $request->reference_no,
            'store_id'     => Auth::user()->store_id,
            'user_id'      => Auth::user()->id,
        ]);

        $master->details()->delete();

        if ($request->has('rows')) {
            foreach ($request->rows as $row) {
                $master->details()->create([
                    'item_id'        => $row['item_id'] ?? null,
                    'qty'            => $row['qty'] ?? 0,
                    'coo'            => $row['coo'] ?? null,
                    'be_number'      => $row['be_number'] ?? null,
                    'serial_barcode' => $row['serial_barcode'] ?? null,
                    'batch'          => $row['batch'] ?? null,
                    'expiry'         => $row['expiry'] ?? null,
                    'pallet_id'      => $row['pallet_id'] ?? null,
                    'store_id'       => Auth::user()->store_id,
                    'user_id'        => Auth::user()->id,
                ]);
            }
        }

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $master->doc_number,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('outbound.index')
            ->with('success', 'Outbound updated successfully');

    } catch (\Exception $e) {
        DB::rollBack();

        // Release the reserved token on failure
        if (isset($idempotencyToken) && $idempotencyToken) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }

        return back()->with('error', 'Update failed: ' . $e->getMessage());
    }
}



public function outbound_view($id)
{
    $master = OutboundMaster::where((new OutboundMaster)->qualifyColumn('store_id'), $this->wms_sid())->with(['details.item', 'customer'])->findOrFail($id);
    $picklist = WmsPicklistMaster::where((new WmsPicklistMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('outbound_master_id', $master->id)->first();
    $plan = $picklist ? $this->wms_pickPlan($picklist) : collect();
    $picking = $picklist ? WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('picklist_master_id', $picklist->id)->first() : null;
    return view('wms.outbound-view', compact('master', 'picklist', 'plan', 'picking'));
}

public function outbound_create_picklist($id)
{
   $master = OutboundMaster::where((new OutboundMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details.item')->findOrFail($id);
   foreach ($master->details as $d) {
       $d->cust_stock = $master->customer_id ? $this->wms_customerAvailable((int) $master->customer_id, $d) : 0;
   }

 $pickListExists = WmsPicklistMaster::where((new WmsPicklistMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('outbound_master_id', $master->id)->exists();
    return view('wms.outbound-picklist-view', compact('master','pickListExists'));
}

public function outbound_destroy(Request $request, $id)
{
    // ✅ IDEMPOTENCY GUARD
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = ($existing && $existing->result_invoice_no)
            ? "Outbound already deleted (No: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This deletion request was already processed. Duplicate request ignored.';

        return redirect()->route('outbound.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'outbound_delete',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return redirect()->route('outbound.index')
            ->with('error', 'This submission is already being processed.');
    }

    try {
        $master = OutboundMaster::where((new OutboundMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

        // ✅ Record the result on the token BEFORE deleting
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $master->doc_number,
                'updated_at'        => now(),
            ]);

        $master->delete();

        return redirect()->route('outbound.index')->with('success', 'Outbound deleted');

    } catch (\Exception $e) {
        if (isset($idempotencyToken) && $idempotencyToken) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }

        return redirect()->back()->with('error', 'Delete failed: ' . $e->getMessage());
    }
}


    public function outbound_getStockForPicklist(OutboundDetail $detail)
{
    $requiredQty = $detail->qty;

    // Get transactions by FIFO (earliest in_date first)
    $transactions = $this->wms_lotAttrs($this->wms_lots($this->wms_outboundCustomer($detail))->where('item_id', $detail->item_id), $detail)
        ->selectRaw('*, (in_qty - out_qty - booked_qty) as available_qty')
        ->having('available_qty', '>', 0)
        ->orderBy('in_date') // FIFO
        ->orderBy('id')
        ->with('bin')
        ->get();

    $stockAllocations = [];
    foreach ($transactions as $tx) {
        if ($requiredQty <= 0) {
            break;
        }

        $allocQty = min($tx->available_qty, $requiredQty);
        $stockAllocations[] = [
            'bin'       => $tx->bin->name ?? 'N/A',
            'bin_id'    => $tx->bin_id,
            'available' => $tx->available_qty,
            'allocated' => $allocQty,
        ];

        $requiredQty -= $allocQty;
    }

    return view('wms.outbound-partials-picklist-stock-popup', compact('detail', 'stockAllocations'));
}



    // ======================================================================
    // PackageTypeController (merged 2026-11-12) -- methods prefixed packageType_
    // ======================================================================

    
    public function packageType_index()
    {
        $packageTypes = PackageType::where('store_id', Auth::user()->store_id)->get();
        return view('wms.package-type-index', compact('packageTypes'));
    }

    public function packageType_create()
    {
        return view('wms.package-type-create');
    }

   public function packageType_store(Request $request)
    {
        $request->validate([
            'name'              => 'required|string|max:255',
            'status'            => 'required|in:Active,Inactive',
            'idempotency_token' => 'required|string|max:100',
        ]);

        // ✅ IDEMPOTENCY GUARD — blocks duplicate creation on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                ->withInput();
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            if ($existing->result_invoice_no) {
                return redirect()->route('package-type.index')
                    ->with('success', "Package Type already created (ID: {$existing->result_invoice_no}).");
            }
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'package_type_create',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        DB::beginTransaction();
        try {
            $packageType = PackageType::create([
                'name'     => $request->name,
                'status'   => $request->status,
                'store_id' => Auth::user()->store_id,
                'user_id'  => Auth::id(),
            ]);

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $packageType->id,
                    'updated_at'        => now(),
                ]);

            DB::commit();
            return redirect()->route('package-type.index')->with('success', 'Package Type created successfully.');
        } catch (\Exception $e) {
            DB::rollback();

            // Release the reserved token on failure
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            return redirect()->back()->with('error', 'Error creating Package Type: ' . $e->getMessage());
        }
    }

    public function packageType_edit($id)
    {
        $packageType = PackageType::where((new PackageType)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        return view('wms.package-type-edit', compact('packageType'));
    }

    public function packageType_update(Request $request, $id)
    {
        $request->validate([
            'name'              => 'required|string|max:255',
            'status'            => 'required|in:Active,Inactive',
            'idempotency_token' => 'required|string|max:100',
        ]);

        // ✅ IDEMPOTENCY GUARD — blocks duplicate update on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                ->withInput();
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            if ($existing->result_invoice_no) {
                return redirect()->route('package-type.index')
                    ->with('success', "Package Type already updated (ID: {$existing->result_invoice_no}).");
            }
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'package_type_update',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        DB::beginTransaction();
        try {
            $packageType = PackageType::where((new PackageType)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
            $packageType->update([
                'name'   => $request->name,
                'status' => $request->status,
            ]);

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $packageType->id,
                    'updated_at'        => now(),
                ]);

            DB::commit();
            return redirect()->route('package-type.index')->with('success', 'Package Type updated successfully.');
        } catch (\Exception $e) {
            DB::rollback();

            // Release the reserved token on failure
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            return redirect()->back()->with('error', 'Error updating Package Type: ' . $e->getMessage());
        }
    }

      public function packageType_destroy(Request $request, $id)
    {
        // ✅ IDEMPOTENCY GUARD — blocks duplicate deletion on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            $message = ($existing && $existing->result_invoice_no)
                ? "Package Type already deleted (ID: {$existing->result_invoice_no}). Duplicate request ignored."
                : 'This deletion request was already processed. Duplicate request ignored.';

            return redirect()->route('package-type.index')->with('info', $message);
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'package_type_delete',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return redirect()->route('package-type.index')
                ->with('error', 'This submission is already being processed.');
        }

        DB::beginTransaction();
        try {
            $packageType = PackageType::where((new PackageType)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

            // ✅ Record the result on the token BEFORE deleting
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $packageType->id,
                    'updated_at'        => now(),
                ]);

            $packageType->delete();

            DB::commit();
            return redirect()->route('package-type.index')->with('success', 'Package Type deleted successfully.');
        } catch (\Exception $e) {
            DB::rollback();

            // Release the reserved token on failure
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            return redirect()->back()->with('error', 'Error deleting Package Type: ' . $e->getMessage());
        }
    }


    // ======================================================================
    // PalletizationController (merged 2026-11-12) -- methods prefixed pallet_
    // ======================================================================

    public function pallet_index()
    {
        $palletizations = Palletization::with('details')->store()->get();
        return view('wms.palletization-index', compact('palletizations'));
    }

    public function pallet_create()
    {
        $outboundMasters = OutboundMaster::store()->get();
        $cartons = WmsPackingDetail::store()->get();
        $products  = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->with('item')
        ->get()
        ->filter(function($detail){
            $packedQty = WmsPackingDetail::where((new WmsPackingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('item_id', $detail->item_id)
                ->whereHas('packingMaster', function($q) use ($detail){
                    $q->where('picking_master_id', $detail->picking_master_id);
                })
                ->sum('qty');

            return $packedQty < $detail->qty; 
        });

        $avail = $this->wms_availForForms();
        return view('wms.palletization-create', compact('outboundMasters', 'cartons', 'products', 'avail'));
    }

    /** -----------------------------
     * Store Palletization (3-step + try/catch)
     * ----------------------------- */
    public function pallet_store(Request $request)
    {
        $validated = $request->validate([
            'pallet_no' => 'required|string|',
            'length'    => 'required|numeric|min:0',
            'width'     => 'required|numeric|min:0',
            'height'    => 'required|numeric|min:0',
            'weight'    => 'required|numeric|min:0',

            'details.*.ob_reference_id' => 'required|integer',
            'details.*.ob_reference_no' => 'required|string',
            'details.*.type'            => 'required|in:Carton,Item',
            'details.*.qty'             => 'required|numeric|min:1',
            'details.*.product_id'      => 'required_if:details.*.type,Item',
            'details.*.cartoon_barcode' => 'required_if:details.*.type,Carton',
            'idempotency_token'         => 'required|string|max:100',
        ]);
        if ($why = $this->wms_palletCheck($validated['details'] ?? [], null)) {
            return back()->withInput()->with('error', $why);
        }

        // ✅ IDEMPOTENCY GUARD — blocks duplicate palletization creation on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                ->withInput();
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            if ($existing->result_invoice_no) {
                return redirect()->route('palletizations.index')
                    ->with('success', "Palletization already saved (ID: {$existing->result_invoice_no}).");
            }
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'palletization_create',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        try {
            DB::beginTransaction();

            // Step 1: Create Header
            $pallet = Palletization::create([
                'pallet_no' => $validated['pallet_no'],
                'length'    => $validated['length'],
                'width'     => $validated['width'],
                'height'    => $validated['height'],
                'weight'    => $validated['weight'],
                'status'    => 1,
                'store_id'  => auth()->user()->store_id ?? null,
                'user_id'   => auth()->id(),
            ]);

            // Step 2: Create Details
            foreach ($validated['details'] as $detail) {
                PalletizationDetail::create([
                    'palletization_id' => $pallet->id,
                    'ob_reference_id'  => $detail['ob_reference_id'],
                    'ob_reference_no'  => $detail['ob_reference_no'],
                    'type'             => $detail['type'],
                    'item_id'          => $detail['type'] === 'Item' ? ($detail['product_id'] ?? null) : null,
                    'barcode'          => $detail['type'] === 'Carton' ? ($detail['cartoon_barcode'] ?? null) : null,
                    'qty'              => $detail['qty'] ?? 1,
                    'store_id'         => auth()->user()->store_id ?? null,
                    'user_id'          => auth()->id(),
                ]);
            }

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $pallet->pallet_no,
                    'updated_at'        => now(),
                ]);

            // Step 3: Commit
            DB::commit();

            return redirect()->route('palletizations.index')->with('success', 'Palletization saved!');
        } catch (\Throwable $e) {
            DB::rollBack();

            // Release the reserved token on failure
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            Log::error('Palletization Store Error: ' . $e->getMessage());
            return back()->with('error', 'Something went wrong while saving palletization.');
        }
    }


    /** -----------------------------
     * Edit Page
     * ----------------------------- */
    public function pallet_edit($id)
    {
        $palletization   = Palletization::where((new Palletization)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);
        $outboundMasters = OutboundMaster::store()->get();
        $cartons         = WmsPackingDetail::store()->get();
        $products = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->with('item')
    ->get()
    ->filter(function ($detail) {
        $packedQty = WmsPackingDetail::where((new WmsPackingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('item_id', $detail->item_id)
            ->whereHas('packingMaster', function ($q) use ($detail) {
                $q->where('picking_master_id', $detail->picking_master_id);
            })
            ->sum('qty');

        return $packedQty < $detail->qty;
    });

        return view('wms.palletization-edit', compact('palletization', 'outboundMasters', 'cartons', 'products'));
    }

    /** -----------------------------
     * Update Palletization (3-step + try/catch)
     * ----------------------------- */
      public function pallet_update(Request $request, $id)
    {
        $validated = $request->validate([
            'pallet_no' => 'required|string|',
            'length'    => 'required|numeric|min:0',
            'width'     => 'required|numeric|min:0',
            'height'    => 'required|numeric|min:0',
            'weight'    => 'required|numeric|min:0',

            'details.*.ob_reference_id' => 'required|integer',
            'details.*.ob_reference_no' => 'required|string',
            'details.*.type'            => 'required|in:Carton,Item',
            'details.*.qty'             => 'required|numeric|min:1',
            'details.*.product_id'      => 'required_if:details.*.type,Item',
            'details.*.cartoon_barcode' => 'required_if:details.*.type,Carton',
            'idempotency_token'         => 'required|string|max:100',
        ]);
        if ($why = $this->wms_palletCheck($validated['details'] ?? [], (int) $id)) {
            return back()->withInput()->with('error', $why);
        }

        // ✅ IDEMPOTENCY GUARD — blocks duplicate update on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                ->withInput();
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            if ($existing->result_invoice_no) {
                return redirect()->route('palletizations.index')
                    ->with('success', "Palletization already updated (ID: {$existing->result_invoice_no}).");
            }
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'palletization_update',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
        }

        try {
            DB::beginTransaction();

            // Step 1: Update Header
            $pallet = Palletization::where((new Palletization)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
            $pallet->update([
                'pallet_no' => $validated['pallet_no'],
                'length'    => $validated['length'],
                'width'     => $validated['width'],
                'height'    => $validated['height'],
                'weight'    => $validated['weight'],

                'store_id'  => auth()->user()->store_id ?? null,
                'user_id'   => auth()->id(),
            ]);

            // Step 2: Replace Details (delete old → insert new)
            $pallet->details()->delete();
            foreach ($validated['details'] as $detail) {
                PalletizationDetail::create([
                    'palletization_id' => $pallet->id,
                    'ob_reference_id'  => $detail['ob_reference_id'],
                    'ob_reference_no'  => $detail['ob_reference_no'],
                    'type'             => $detail['type'],
                    'item_id'          => $detail['type'] === 'Item' ? ($detail['product_id'] ?? null) : null,
                    'barcode'          => $detail['type'] === 'Carton' ? ($detail['cartoon_barcode'] ?? null) : null,
                    'qty'              => $detail['qty'] ?? 1,
                    'store_id'         => auth()->user()->store_id ?? null,
                    'user_id'          => auth()->id(),
                ]);
            }

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $pallet->pallet_no,
                    'updated_at'        => now(),
                ]);

            // Step 3: Commit
            DB::commit();

            return redirect()->route('palletizations.index')->with('success', 'Palletization updated!');
        } catch (\Throwable $e) {
            DB::rollBack();

            // Release the reserved token on failure
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            Log::error('Palletization Update Error: ' . $e->getMessage());
            return back()->with('error', 'Something went wrong while updating palletization.');
        }
    }

    public function pallet_view($id)
    {
        $palletization = Palletization::where((new Palletization)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);
        return view('wms.palletization-view', compact('palletization'));
    }

    public function pallet_destroy(Request $request, $id)
    {
        // ✅ IDEMPOTENCY GUARD — blocks duplicate deletion on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            $message = ($existing && $existing->result_invoice_no)
                ? "Palletization already deleted (ID: {$existing->result_invoice_no}). Duplicate request ignored."
                : 'This deletion request was already processed. Duplicate request ignored.';

            return redirect()->route('palletizations.index')->with('info', $message);
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'palletization_delete',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return redirect()->route('palletizations.index')
                ->with('error', 'This submission is already being processed.');
        }

        try {
            $palletization = Palletization::where((new Palletization)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

            // ✅ Record the result on the token BEFORE deleting
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $palletization->pallet_no,
                    'updated_at'        => now(),
                ]);

            $palletization->details()->delete();
            $palletization->delete();

            return redirect()->route('palletizations.index')->with('success', 'Palletization deleted successfully');
        } catch (\Throwable $e) {
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            return redirect()->back()->with('error', 'Delete failed: ' . $e->getMessage());
        }
    }

    public function pallet_complete(Request $request, $id)
    {
        // ✅ IDEMPOTENCY GUARD — blocks duplicate completion on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            return redirect()->back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            $message = ($existing && $existing->result_invoice_no)
                ? "Palletization already marked as complete (ID: {$existing->result_invoice_no}). Duplicate request ignored."
                : 'This completion request was already processed. Duplicate request ignored.';

            return redirect()->route('palletizations.index')->with('info', $message);
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'palletization_complete',
            'store_id'   => Auth::user()->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            return redirect()->route('palletizations.index')
                ->with('error', 'This submission is already being processed.');
        }

        try {
            $palletization = Palletization::where((new Palletization)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

            // If already complete, clean up token and return info
            if ($palletization->status == 2) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
                return redirect()->route('palletizations.index')
                    ->with('info', 'Palletization is already marked as complete.');
            }

            $palletization->status = 2;
            $palletization->save();

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $palletization->pallet_no,
                    'updated_at'        => now(),
                ]);

            return redirect()->route('palletizations.index')->with('success', 'Palletization marked as complete');
        } catch (\Throwable $e) {
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            return redirect()->back()->with('error', 'Complete failed: ' . $e->getMessage());
        }
    }




    // ======================================================================
    // PickingController (merged 2026-11-12) -- methods prefixed picking_
    // ======================================================================

     public function picking_invoice_no(){
        try {
             
         return $invoice_no =  InvoiceNumber::ReturnInvoice('wms_picking',Auth::user()->store_id);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
                 }

     public function picking_index()
{
    $masters = WmsPickingMaster::where('store_id', Auth::user()->store_id)
                ->with('details')
                ->latest()->get();
    // picklist -> outbound -> customer, and packing status, for each picking
    $picklists = WmsPicklistMaster::whereIn('id', $masters->pluck('picklist_master_id')->filter())->get(['id', 'invoice_no', 'outbound_master_id'])->keyBy('id');
    $outbounds = OutboundMaster::with('customer:id,name')->whereIn('id', $picklists->pluck('outbound_master_id')->filter())->get(['id', 'doc_number', 'reference_no', 'customer_id'])->keyBy('id');
    $packings = WmsPackingMaster::whereIn('picking_master_id', $masters->pluck('id'))->get(['id', 'picking_master_id', 'packing_status'])->keyBy('picking_master_id');

    return view('wms.wmspicking-index', compact('masters', 'picklists', 'outbounds', 'packings'));
}

public function picking_store($id)
{
    $master = WmsPicklistMaster::where((new WmsPicklistMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);
  // Check if picking already exists
    $existingPicking = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('picklist_master_id', $master->id)->first();

    if ($existingPicking) {
        return redirect('picking-index')
            ->with('warning', 'Picking already exists for this Picklist.');
    }
    DB::transaction(function () use ($master) {
        $pickingMaster = WmsPickingMaster::create([
            'picklist_master_id' => $master->id,
            'user_id'            => auth()->id(),
            'invoice_no'=>$this->picking_invoice_no(),
            'store_id' =>Auth::user()->store_id
        ]);

        foreach ($master->details as $detail) {

                WmsPickingDetail::create([
                    'picking_master_id' => $pickingMaster->id,
                    'picklist_detail_id' => $detail->id,
                    'item_id'            => $detail->item_id,
                    'qty'                => $detail->qty,   
                    'bin_id'             => $detail->bin_id, 
                    'coo'                => $detail->coo,
                    'be_number'          => $detail->be_number,
                    'serial_barcode'     => $detail->serial_barcode,
                    'batch'              => $detail->batch,
                    'expiry'             => $detail->expiry,
                    'pallet_id'          => $detail->pallet_id,
                    'store_id'           => $detail->store_id,
                ]);     
            }
            $master->picking_created='Yes';
            $master->save();
        
    });

    return redirect('picking-index')->with('success', 'Picking created successfully');
}
public function picking_view($id)
{
    $master = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details.item')->findOrFail($id);
    return view('wms.wmspicking-view', compact('master'));
}

public function picking_edit($id)
{
    $master = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details.item')->findOrFail($id);
    return view('wms.wmspicking-edit', compact('master'));
}

 public function picking_update(Request $request, $id)
{
    $master = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate update on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = ($existing && $existing->result_invoice_no)
            ? "Picking already updated (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This update request was already processed. Duplicate request ignored.';

        return redirect()->route('picking.edit', $master->id)->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'wms_picking_update',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return redirect()->route('picking.edit', $master->id)
            ->with('error', 'This submission is already being processed.');
    }

    try {
        DB::transaction(function () use ($request, $master, $idempotencyToken) {
            foreach ($request->picking_qty as $detailId => $qty) {
                $detail = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($detailId);
                if ($qty > $detail->qty) {
                    throw new \Exception("Picking qty cannot exceed ordered qty");
                }
                $detail->update(['picking_qty' => $qty]);
            }

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $master->id,
                    'updated_at'        => now(),
                ]);
        });

        return redirect()->route('picking.edit', $master->id)->with('success', 'Picking details updated successfully.');

    } catch (\Exception $e) {
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return redirect()->route('picking.edit', $master->id)->with('error', 'Error: ' . $e->getMessage());
    }
}

  public function picking_complete(Request $request, $id)
{
    $master = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate completion on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->route('picking.index')
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = ($existing && $existing->result_invoice_no)
            ? "Picking already completed (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This completion request was already processed. Duplicate request ignored.';

        return redirect()->route('picking.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'wms_picking_complete',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return redirect()->route('picking.index')
            ->with('error', 'This submission is already being processed.');
    }

    try {
        DB::transaction(function () use ($request, $master, $idempotencyToken) {
            $master = WmsPickingMaster::whereKey($master->id)->lockForUpdate()->first();
            if ($master->status === 'Complete') throw new \Exception('This picking is already complete.');
            foreach ($request->picking_qty as $detailId => $qty) {
                $detail = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($detailId);
                if ($qty > $detail->qty) {
                    throw new \Exception("Picking qty cannot exceed ordered qty");
                }
                $detail->update(['picking_qty' => $qty]);
            }

            // (2026-11-12) picked goods leave the bins: book them out and release
            // the picklist reservation (before, stock was only ever booked, never
            // taken out, so on-hand stock kept growing).
            foreach (WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())
                         ->where('picking_master_id', $master->id)->get() as $pd) {
                $this->wms_stockOutPicked($pd, (float) $pd->picking_qty, (float) $pd->qty);
            }

            $master->update(['status' => 'Complete']);

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $master->id,
                    'updated_at'        => now(),
                ]);
        });

        return redirect()->route('picking.index')->with('success', 'Picking process completed successfully.');

    } catch (\Exception $e) {
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return redirect()->route('picking.index')->with('error', 'Error: ' . $e->getMessage());
    }
}



    // ======================================================================
    // PicklistController (merged 2026-11-12) -- methods prefixed picklist_
    // ======================================================================


         public function picklist_invoice_no(){
        try {
             
         return $invoice_no =  InvoiceNumber::ReturnInvoice('wms_picklist',Auth::user()->store_id);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
                 }

public function picklist_index()
{
    $masters = WmsPicklistMaster::where('store_id', Auth::user()->store_id)
                ->with('details','outboundMaster')
                ->get(); 

    return view('wms.wmspicklist-index', compact('masters'));
}

public function picklist_store(Request $request, $id)
{
    // ✅ IDEMPOTENCY GUARD — blocks duplicate picklist creation on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect('picklist-index')
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existingToken = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existingToken) {
        if ($existingToken->result_invoice_no) {
            return redirect('picklist-index')
                ->with('success', "Picklist already created (Invoice: {$existingToken->result_invoice_no}).");
        }
        return redirect('picklist-index')
            ->with('error', 'This submission is already being processed. Please check the list before retrying.');
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'wms_picklist_create',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return redirect('picklist-index')
            ->with('error', 'This submission is already being processed. Please check the list before retrying.');
    }

    try {
        $master = OutboundMaster::where((new OutboundMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);

        // Prevent duplicate creation if this outbound already has a picklist
        $alreadyExists = WmsPicklistMaster::where((new WmsPicklistMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('outbound_master_id', $master->id)->exists();
        if ($alreadyExists) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            return redirect('picklist-index')
                ->with('warning', 'A picklist already exists for this outbound.');
        }

        DB::transaction(function () use ($master, $idempotencyToken) {
            $picklistMaster = WmsPicklistMaster::create([
                'outbound_master_id' => $master->id,
                'user_id'            => auth()->id(),
                'invoice_no'         => $this->picklist_invoice_no(),
                'store_id'           => Auth::user()->store_id,
            ]);

            foreach ($master->details as $detail) {
                $requiredQty = $detail->qty;

                // Get FIFO stock
                if (!$master->customer_id) throw new \Exception('The outbound has no customer.');
                $transactions = $this->wms_lotAttrs($this->wms_lots((int) $master->customer_id)->where('item_id', $detail->item_id), $detail)
                    ->whereRaw('in_qty - out_qty - booked_qty > 0')
                    ->selectRaw('*, (in_qty - out_qty - booked_qty) as available_qty')
                    ->orderBy('in_date')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($transactions as $tx) {
                    if ($requiredQty <= 0) {
                        break;
                    }

                    $allocQty = min($tx->available_qty, $requiredQty);

                    // the lot's own attributes go on the picklist, and the lot itself is recorded
                    $pl = WmsPicklistDetail::create([
                        'picklist_master_id' => $picklistMaster->id,
                        'outbound_detail_id' => $detail->id,
                        'item_id'            => $detail->item_id,
                        'qty'                => $allocQty,
                        'bin_id'             => $tx->bin_id,
                        'coo'                => $tx->coo,
                        'be_number'          => $tx->be_number,
                        'serial_barcode'     => $tx->serial_barcode,
                        'batch'              => $tx->batch,
                        'expiry'             => $tx->expiry,
                        'pallet_id'          => $tx->pallet_id,
                        'store_id'           => $detail->store_id,
                    ]);
                    WmsPicklistDetail::whereKey($pl->id)->update(['stock_txn_id' => $tx->id]);

                    WMSstocktransaction::whereKey($tx->id)->increment('booked_qty', $allocQty);
                    $requiredQty -= $allocQty;
                }
                if ($requiredQty > 0.0005) {
                    throw new \Exception('Not enough stock of ' . (optional($detail->item)->name ?? 'item #' . $detail->item_id)
                        . ' for this customer (short by ' . round($requiredQty, 3) . ').');
                }
            }

            $master->picklist_created = 'Yes';
            $master->save();

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $picklistMaster->invoice_no,
                    'updated_at'        => now(),
                ]);
        });

        return redirect('picklist-index')->with('success', 'Picklist created successfully');

    } catch (\Exception $e) {
        // Release the reserved token on failure
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        Log::error('Picklist creation failed: ' . $e->getMessage());

        return redirect('picklist-index')->with('error', 'Error creating picklist: ' . $e->getMessage());
    }
}
public function picklist_view($id)
{
    $master = WmsPicklistMaster::where((new WmsPicklistMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details.item')->findOrFail($id);
    $outbound = OutboundMaster::with('customer')->find($master->outbound_master_id);
    $plan = $this->wms_pickPlan($master);
    $picking = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('picklist_master_id', $master->id)->first();
    $store = Store::find(Auth::user()->store_id);
    return view('wms.wmspicklist-view', compact('master', 'outbound', 'plan', 'picking', 'store'));
}


    // ======================================================================
    // PortMasterController (merged 2026-11-12) -- methods prefixed portMaster_
    // ======================================================================

    public function portMaster_index()
    {
        $ports = PortMaster::store()->get();
        return view('wms.port-master-index', compact('ports'));
    }

    public function portMaster_create()
    {
        return view('wms.port-master-create');
    }

    public function portMaster_store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'code' => 'required',
        ]);

        DB::beginTransaction();

        try {
            $storeId = auth()->user()->store_id ?? null;

            // ✅ IDEMPOTENCY GUARD — blocks duplicate Port creation on double-click or retry.
            $idempotencyToken = $request->input('idempotency_token');

            if (empty($idempotencyToken)) {
                DB::rollBack();
                return back()
                    ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                    ->withInput();
            }

            $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

            if ($existing) {
                DB::rollBack();

                if ($existing->result_invoice_no) {
                    return redirect()->route('portmasters.index')
                        ->with('success', "Port already created (ID: {$existing->result_invoice_no}).");
                }
                return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
            }

            $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
                'token'      => $idempotencyToken,
                'form_type'  => 'port_master_create',
                'store_id'   => $storeId,
                'user_id'    => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (!$inserted) {
                DB::rollBack();
                return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
            }

            $port = PortMaster::create([
                'code'     => $request->code,
                'name'     => $request->name,
                'store_id' => $storeId,
                'user_id'  => auth()->id(),
            ]);

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $port->id,
                    'updated_at'        => now(),
                ]);

            DB::commit();

            return redirect()->route('portmasters.index')->with('success', 'Port created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();

            // Release the reserved token on failure
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            return back()
                ->with('error', 'Error creating Port: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function portMaster_edit(PortMaster $portmaster)
    {
        return view('wms.port-master-edit', compact('portmaster'));
    }

    public function portMaster_update(Request $request, PortMaster $portmaster)
    {
        $request->validate([
            'name' => 'required',
            'code' => 'required',
        ]);

        DB::beginTransaction();

        try {
            $storeId = auth()->user()->store_id ?? $portmaster->store_id;

            // ✅ IDEMPOTENCY GUARD — blocks duplicate update on double-click or retry.
            $idempotencyToken = $request->input('idempotency_token');

            if (empty($idempotencyToken)) {
                DB::rollBack();
                return back()
                    ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
                    ->withInput();
            }

            $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

            if ($existing) {
                DB::rollBack();

                if ($existing->result_invoice_no) {
                    return redirect()->route('portmasters.index')
                        ->with('success', "Port already updated (ID: {$existing->result_invoice_no}).");
                }
                return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
            }

            $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
                'token'      => $idempotencyToken,
                'form_type'  => 'port_master_update',
                'store_id'   => $storeId,
                'user_id'    => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (!$inserted) {
                DB::rollBack();
                return back()->with('error', 'This submission is already being processed. Please check the list before retrying.');
            }

            $portmaster->update([
                'code'     => $request->code,
                'name'     => $request->name,
                'store_id' => $storeId,
                'user_id'  => auth()->id(),
            ]);

            // ✅ Record the result on the token
            DB::table('idempotency_tokens')
                ->where('token', $idempotencyToken)
                ->update([
                    'result_invoice_no' => $portmaster->id,
                    'updated_at'        => now(),
                ]);

            DB::commit();

            return redirect()->route('portmasters.index')->with('success', 'Port updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();

            // Release the reserved token on failure
            if (isset($idempotencyToken) && $idempotencyToken) {
                DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            }

            return back()
                ->with('error', 'Error updating Port: ' . $e->getMessage())
                ->withInput();
        }
    }

   public function portMaster_destroy(Request $request, PortMaster $portmaster)
{
    DB::beginTransaction();

    try {
        // ✅ IDEMPOTENCY GUARD — blocks duplicate delete on double-click or retry.
        $idempotencyToken = $request->input('idempotency_token');

        if (empty($idempotencyToken)) {
            DB::rollBack();
            return back()
                ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
        }

        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

        if ($existing) {
            DB::rollBack();

            if ($existing->result_invoice_no) {
                return redirect()->route('portmasters.index')
                    ->with('success', "Port already deleted (ID: {$existing->result_invoice_no}).");
            }
            return redirect()->route('portmasters.index')
                ->with('error', 'This deletion is already being processed.');
        }

        $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
            'token'      => $idempotencyToken,
            'form_type'  => 'port_master_delete',
            'store_id'   => auth()->user()->store_id ?? $portmaster->store_id,
            'user_id'    => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (!$inserted) {
            DB::rollBack();
            return redirect()->route('portmasters.index')
                ->with('error', 'This deletion is already being processed.');
        }

        $portId = $portmaster->id;
        $portmaster->delete();

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $portId,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('portmasters.index')->with('success', 'Port deleted successfully.');

    } catch (\Exception $e) {
        DB::rollBack();

        // Release the reserved token on failure
        if (isset($idempotencyToken) && $idempotencyToken) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        }

        return back()->with('error', 'Error deleting Port: ' . $e->getMessage());
    }
}


    // ======================================================================
    // PutAwayController (merged 2026-11-12) -- methods prefixed putaway_
    // ======================================================================

    public function putaway_indexReceive()
{
    try {
        
        $receiveHeaders = ReceiveAsnHeader::with(['customer:id,name', 'user:id,name'])->store()->latest()->get();
        $this->wms_loadReceipts($receiveHeaders);

        return view('wms.putaway-receive_index', compact('receiveHeaders'));

    } catch (\Exception $e) {
        Log::error('Failed to load Receive ASN Index', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
        return back()->withErrors(['error' => 'Failed to load Receive ASN list.']);
    }
} 


public function putaway_create($id)
{
    $header = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->with(['subheaders.details.product'])->findOrFail($id);

    $details = ReceiveAsnDetail::where((new ReceiveAsnDetail)->qualifyColumn('store_id'), $this->wms_sid())->whereHas('subheader', function ($q) use ($header) {
            $q->where('receive_asn_header_id', $header->id);
        })
        ->withSum('putawayDetails as total_putaway_qty', 'qty')
       
        ->store()->get(); 

    $warehouses = Warehouse::where('parent_id', '!=', 0)
        ->with('parent')
        ->store()->get(); 

    return view('wms.putaway-create', compact('header', 'details', 'warehouses'));
}


public function putaway_store(Request $request, $id)
{
    $request->validate([
        'rows'                => 'required|array|min:1',
        'rows.*.detail_id'    => 'required|integer|exists:receive_asn_details,id',
        'rows.*.item_id'      => 'required|integer',
        'rows.*.bin_id'       => 'required|integer|exists:warehouse,id',
        'rows.*.qty'          => 'required|numeric|min:0',
        'rows.*.balance_qty'  => 'required|numeric|min:0',
        'rows.*.receive_qty'  => 'required|numeric|min:0',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate create on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Putaway already saved (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This putaway request was already processed. Duplicate request ignored.';

        return redirect()->route('receive.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'putaway_store',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return redirect()->back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $asnHeader  = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        $invoice_no = InvoiceNumber::nextInvoiceNumber('putaway_code', Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)

        // Create Putaway Master
        $putawayHeader = ReceivePutawayMaster::create([
            'receive_asn_header_id' => $id,
            'receive_reference_no'  => $request->receive_reference_no,
            'doc_number'            => $invoice_no,
            'putaway_date'          => now()->format('Y-m-d'),
            'store_id'              => Auth::user()->store_id,
            'user_id'               => Auth::id(),
            'status'                => 1,
        ]);
        if (!$putawayHeader) {
            throw new \Exception("Failed to insert ReceivePutawayMaster");
        }

        foreach ($request->rows as $row) {
            $qty     = (float) ($row['qty'] ?? 0);
            $balance = (float) ($row['balance_qty'] ?? 0);

            if ($qty > $balance) {
                throw new \Exception("Putaway Qty cannot be greater than Balance Qty for item ID: {$row['item_id']}");
            }

            if ($qty > 0) {
                $oldPutaway = ReceivePutawayDetail::where((new ReceivePutawayDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('receive_asn_detail_id', $row['detail_id'])
                    ->sum('qty');

                $newPutaway = $oldPutaway + $qty;
                $newBalance = $row['receive_qty'] - $newPutaway;

                ReceivePutawayDetail::create([
                    'putaway_master_id'     => $putawayHeader->id,
                    'receive_asn_detail_id' => $row['detail_id'],
                    'item_id'               => $row['item_id'],
                    'receive_qty'           => $row['receive_qty'],
                    'putaway_qty'           => $newPutaway,
                    'balance_qty'           => $newBalance,
                    'qty'                   => $qty,
                    'bin_id'                => $row['bin_id'],
                    'store_id'              => Auth::user()->store_id,
                    'user_id'               => Auth::id(),
                ]);

                ReceiveAsnDetail::where((new ReceiveAsnDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('id', $row['detail_id'])->update([
                    'putaway_qty' => $newPutaway,
                    'balance_qty' => $newBalance,
                ]);
            }
        }

        // (2026-11-18) number already claimed by nextInvoiceNumber() above

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $putawayHeader->doc_number,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('receive.index')
            ->with('success', 'Putaway saved successfully with Doc Number ' . $putawayHeader->doc_number);

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        \Log::error('Putaway Store Error: ' . $e->getMessage(), [
            'trace'   => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);

        return redirect()->back()
            ->withErrors(['error' => $e->getMessage()])
            ->withInput();
    }
}


public function putaway_details($id)
{
    $header = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->with(['subheaders.details.product'])->findOrFail($id);

    $details = ReceiveAsnDetail::where((new ReceiveAsnDetail)->qualifyColumn('store_id'), $this->wms_sid())->whereHas('subheader', function ($q) use ($header) {
            $q->where('receive_asn_header_id', $header->id);
        })
        ->with([
            'product:id,name',
            'bin.parent',
            'putawayDetails.bin.parent'
        ])
        ->withSum('putawayDetails as total_putaway_qty', 'qty')
        ->get();

    $expandedDetails = collect();

    // First calculate totals by item_id
    $totalsByItem = $details->groupBy('item_id')->map(function ($rows) {
        return [
            'receive_qty' => $rows->sum('receive_qty'),
            'putaway_qty' => $rows->sum('total_putaway_qty'),
        ];
    });

    foreach ($details as $detail) {
        if ($detail->putawayDetails->isEmpty()) {
            $detail->asn_bin_id = $detail->bin_id ?? 0;

            // Set balance at item-level, not row-level
            $totals = $totalsByItem[$detail->item_id];
            $detail->balance_qty = $totals['receive_qty'] - $totals['putaway_qty'];

            $expandedDetails->push($detail);
        } else {
            $grouped = $detail->putawayDetails->groupBy('bin_id');

            foreach ($grouped as $binId => $putaways) {
                $clone = clone $detail;
                $clone->putawayDetails = $putaways;
                $clone->total_putaway_qty = $putaways->sum('qty');
                $clone->asn_bin_id = $detail->bin_id ?? 0;
                $clone->putaway_bin_id = $binId;

                // Set balance at item-level
                $totals = $totalsByItem[$detail->item_id];
                $clone->balance_qty = $totals['receive_qty'] - $totals['putaway_qty'];

                $expandedDetails->push($clone);
            }
        }
    }

    $warehouses = Warehouse::where('parent_id', '!=', 0)
        ->with('parent')
        ->get();

    return view('wms.putaway-details', [
        'header' => $header,
        'details' => $expandedDetails,
        'warehouses' => $warehouses
    ]);
}



public function putaway_confirm(Request $request, $headerId)
{
    // ✅ IDEMPOTENCY GUARD — blocks duplicate confirm on double-click or retry.
    // Placed BEFORE DB::beginTransaction() and BEFORE max(group_no)+1
    // so duplicate submissions don't write orphan WMS rows or bump group_no.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Putaway already confirmed (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This confirmation request was already processed. Duplicate request ignored.';

        return redirect()->route('receive.index', $headerId)->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'putaway_confirm',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return redirect()->back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $rows   = $request->input('rows', []);
        $header = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($headerId);
        // (2026-11-12) stock is written once per receipt
        $header = ReceiveAsnHeader::whereKey($header->id)->lockForUpdate()->first();
        if ((int) $header->status === 2) {
            throw new \Exception("Receipt {$header->doc_number} is already confirmed to stock.");
        }

        $group_no = $this->wms_nextGroup();
        $userId   = auth()->id();
        $storeId  = auth()->user()->store_id;

        foreach ($rows as $row) {
            $receiveQty   = (float) ($row['receive_qty'] ?? 0);
            $putawayQty   = (float) ($row['putaway_qty'] ?? 0);
            $balanceQty   = (float) ($row['balance_qty'] ?? 0);

            $itemId       = $row['item_id'];
            $asnBinId     = $row['asn_bin_id'] ?? null;
            $putawayBinId = $row['putaway_bin_id'] ?? null;

            $putawayWarehouseId = $putawayBinId
                ? optional(Warehouse::find($putawayBinId)->parent)->id
                : null;

            $asnWarehouseId = $asnBinId
                ? optional(Warehouse::find($asnBinId)->parent)->id
                : null;

            // (2026-11-12) BoE of the container the line came in, and COO falling
            // back to the item's customs data when the ASN line has none.
            $beNo = $row['be_number'] ?? null;
            if (!$beNo && !empty($row['detail_id'])) {
                $rsId = ReceiveAsnDetail::where((new ReceiveAsnDetail)->qualifyColumn('store_id'), $this->wms_sid())->whereKey($row['detail_id'])->value('receive_asn_subheader_id');
                $beNo = $rsId ? ReceiveAsnSubheader::whereKey($rsId)->value('be_no') : null;
            }
            $extraFields = [
                'be_number'      => $beNo ?: null,
                'coo'            => ($row['coo'] ?? null) ?: ($this->wms_itemCustoms((int) $itemId)->coo ?? null),
                'currency'       => $row['currency'] ?? null,
                'price'          => $row['price'] ?? null,
                'serial_no'      => $row['serial_no'] ?? null,
                'pallet_id'      => $row['pallet_id'] ?? null,
                'unit_weight'    => $row['unit_weight'] ?? null,
                'unit_volume'    => $row['unit_volume'] ?? null,
                'length'         => $row['length'] ?? null,
                'width'          => $row['width'] ?? null,
                'height'         => $row['height'] ?? null,
                'storage_basis'  => $row['storage_basis'] ?? null,
                'serial_barcode' => $row['serial_barcode'] ?? null,
                'batch'          => $row['batch'] ?? null,
                'expiry'         => $row['expiry'] ?? null,
                'damage_remarks' => $row['damage_remarks'] ?? null,
                'excess_flag'    => $row['excess_flag'] ?? null,
            ];

            // Row 1: Putaway qty
            if ($putawayQty > 0 && $putawayBinId) {
                $lot = WMSstocktransaction::create(array_merge([
                    'group_no'             => $group_no,
                    'receive_reference_no' => $headerId,
                    'invoice_number'       => $header->doc_number,
                    'in_date'              => now()->toDateString(),
                    'in_time'              => now()->format('H:i:s'),
                    'item_id'              => $itemId,
                    'in_qty'               => $putawayQty,
                    'out_qty'              => 0,
                    'transaction_id'       => $headerId,
                    'transaction_type'     => 'putaway',
                    'description'          => 'Putaway stock',
                    'user_id'              => $userId,
                    'bin_id'               => $putawayBinId,
                    'store_id'             => $storeId,
                    'warehouse_id'         => $putawayWarehouseId,
                ], $extraFields));
                WMSstocktransaction::whereKey($lot->id)->update(['customer_id' => $header->customer_id, 'unit' => $this->wms_rowUnit($row)]);
            }

            // Row 2: Balance qty
            if ($balanceQty > 0 && $asnBinId) {
                $lot = WMSstocktransaction::create(array_merge([
                    'group_no'             => $group_no,
                    'receive_reference_no' => $headerId,
                    'invoice_number'       => $header->doc_number,
                    'in_date'              => now()->toDateString(),
                    'in_time'              => now()->format('H:i:s'),
                    'item_id'              => $itemId,
                    'in_qty'               => $balanceQty,
                    'out_qty'              => 0,
                    'transaction_id'       => $headerId,
                    'transaction_type'     => 'putaway balance',
                    'description'          => 'Balance stock kept in receive bin',
                    'user_id'              => $userId,
                    'bin_id'               => $asnBinId,
                    'store_id'             => $storeId,
                    'warehouse_id'         => $asnWarehouseId,
                ], $extraFields));
                WMSstocktransaction::whereKey($lot->id)->update(['customer_id' => $header->customer_id, 'unit' => $this->wms_rowUnit($row)]);
            }
        }

        $this->wms_boeAutoRegister($header);
        $header->update(['status' => 2]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $header->doc_number ?? $header->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()
            ->route('receive.index', $headerId)
            ->with('success', 'Putaway transactions saved successfully');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        Log::error("Putaway confirm error: " . $e->getMessage(), [
            'header_id' => $headerId,
            'rows'      => $request->all(),
        ]);

        return redirect()
            ->back()
            ->with('error', 'Failed to save putaway transactions. Please try again.');
    }
}




    // ======================================================================
    // ReceiveAsnReportController (merged 2026-11-12) -- methods prefixed asnReport_
    // ======================================================================

    // Report Page (with filter)
    public function asnReport_index(Request $request)
    {
        $from_date = $request->from_date ?? now()->startOfMonth()->toDateString();
        $to_date   = $request->to_date ?? now()->endOfMonth()->toDateString();

        $results = ReceiveAsnHeader::with(['customer', 'user'])
            ->whereBetween('created_at', [$from_date, $to_date])
            ->store() // your store scope
            ->get();

        return view('wms.asn-receive_asn_report', compact('results','from_date','to_date'));
    }

    // View Details
 public function asnReport_view($id)
{
    $header = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->with([
        'customer',
        'user',
        'receiveSubheaders.receiveDetails.product',
    ])->findOrFail($id);

    // Collect all receive details from all subheaders
    $details = $header->receiveSubheaders->flatMap->receiveDetails;

    $store = Store::find(Auth::user()->store_id);

    $photos = $this->wms_damagePhotoIds(collect($details)->pluck('id'));   // (2026-11-18) damage photos
    return view('wms.asn-receive_asn_view', compact('header', 'details', 'store', 'photos'));
}


 public function asnReport_print($id)
{
    $header = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->with([
        'customer',
        'user',
        'receiveSubheaders.receiveDetails.product',
    ])->findOrFail($id);

    $details = $header->receiveSubheaders->flatMap->receiveDetails;
    $store = Store::find(Auth::user()->store_id);

    return view('wms.asn-receive_asn_print', compact('header','details','store'));
}




    // ======================================================================
    // TariffController (merged 2026-11-12) -- methods prefixed tariff_
    // ======================================================================

    public function tariff_index()
{
    
        $tariffs = Tariffmaster::with(['customer','charge','warehouse'])->store()->get(); 
        return view('wms.tariff-index', compact('tariffs'));
   
}

public function tariff_create()
{
    try {
        $customers = Customer::store()->get(); 
        $charges = ChargeMaster::store()->get(); 
        $warehouses = Warehouse::store()->get(); 

        return view('wms.tariff-create',['invoice_no'=>$this->tariff_invoice_no()],compact('customers','charges','warehouses'));
    } catch (\Exception $e) {
        return redirect()->back()->with('error', 'Failed to load form data: ' . $e->getMessage());
    }
}




 public function tariff_invoice_no(){
        try {
             
         return $invoice_no =  InvoiceNumber::ReturnInvoice('tariff_code',Auth::user()->store_id);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
                 }
public function tariff_store(Request $request)
{
    $request->validate([
        'customer_id'  => 'required|exists:customers,id',
        'charge_id'    => 'required|exists:charge_masters,id',
        'type'         => 'nullable|in:Fixed,Variable',
        'basis'        => 'nullable|in:CBM,KG,MT,WM',   // (2026-11-18) WM = weight or measure, whichever is higher
        'rate'         => 'nullable|numeric|min:0',
        'warehouse_id' => 'nullable|exists:warehouse,id',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate create on double-click or retry.
    // Placed BEFORE DB::beginTransaction() and BEFORE
    // InvoiceNumber::updateinvoiceNumber() so a duplicate submit never burns
    // a tariff code sequence number.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Tariff already created (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This creation request was already processed. Duplicate request ignored.';

        return redirect()->route('tariff.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'tariff_create',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $warehouse = Warehouse::findOrFail($request->warehouse_id);

        // (2026-11-18) the number is taken at save under a row lock (the form only shows a preview): two users with the form open no longer save the same number
        $request->merge(['reference_no' => \App\Models\InvoiceNumber::nextInvoiceNumber('tariff_code', Auth::user()->store_id)]);
        $tariff = Tariffmaster::create([
            'customer_id'  => $request->customer_id,
            'reference_no' => $request->reference_no,
            'valid_from'   => $request->valid_from ?: now()->format('Y-m-d'),
            'valid_to'     => $request->valid_to ?: '2099-12-31',   // (2026-11-12) was always today, so every tariff expired the day it was made
            'status'       => $request->status,
            'charge_id'    => $request->charge_id,
            'type'         => $request->type,
            'basis'        => $request->basis,
            'rate'         => $request->rate,
            'storage_type' => $warehouse->storage_type,
            'warehouse_id' => $warehouse->id,
            'store_id'     => auth()->user()->store_id ?? null,
            'user_id'      => auth()->id(),
        ]);

        // (2026-11-18) number already taken at save (nextInvoiceNumber above)
        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $tariff->reference_no ?? $tariff->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        Log::info('New Tariff Created', $tariff->toArray());

        return redirect()->route('tariff.index')->with('success', 'Tariff created successfully!');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        Log::error('Tariff creation failed', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);

        return back()->withInput()
            ->with('error', 'Failed to create tariff: ' . $e->getMessage());
    }
}


public function tariff_edit(Tariffmaster $tariff)
{
    try {
        $customers = Customer::store()->get(); 
        $charges = ChargeMaster::store()->get(); 
        $warehouses = Warehouse::store()->get(); 

        return view('wms.tariff-edit', compact('tariff','customers','charges','warehouses'));
    } catch (\Exception $e) {
        return redirect()->back()->with('error', 'Failed to load form data: ' . $e->getMessage());
    }
}


public function tariff_update(Request $request, Tariffmaster $tariff)
{
    $request->validate([
        'customer_id'  => 'required|exists:customers,id',
        'charge_id'    => 'required|exists:charge_masters,id',
        'type'         => 'nullable|in:Fixed,Variable',
        'basis'        => 'nullable|in:CBM,KG,MT,WM',   // (2026-11-18) WM = weight or measure, whichever is higher
        'rate'         => 'nullable|numeric|min:0',
        'warehouse_id' => 'nullable|exists:warehouse,id',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate update on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Tariff already updated (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This update request was already processed. Duplicate request ignored.';

        return redirect()->route('tariff.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'tariff_update',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $warehouse = Warehouse::findOrFail($request->warehouse_id);

        $tariff->update([
            'customer_id'  => $request->customer_id,
            'reference_no' => $request->reference_no,
            'valid_from'   => $request->valid_from ?: ($tariff->valid_from ?: now()->format('Y-m-d')),
            'valid_to'     => $request->valid_to ?: '2099-12-31',
            'status'       => $request->status,
            'charge_id'    => $request->charge_id,
            'type'         => $request->type,
            'basis'        => $request->basis,
            'rate'         => $request->rate,
            'storage_type' => $warehouse->storage_type,
            'warehouse_id' => $warehouse->id,
            'store_id'     => auth()->user()->store_id ?? null,
            'user_id'      => auth()->id(),
        ]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $tariff->reference_no ?? $tariff->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        Log::info('Tariff Updated', $tariff->toArray());

        return redirect()->route('tariff.index')->with('success', 'Tariff updated successfully!');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        Log::error('Tariff update failed', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
            'request' => $request->all(),
        ]);

        return back()->withInput()
            ->with('error', 'Failed to update tariff: ' . $e->getMessage());
    }
}



public function tariff_destroy(Request $request, Tariffmaster $tariff)   // was: $tariffmaster
{
    // ✅ IDEMPOTENCY GUARD — blocks duplicate delete on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->route('tariff.index')
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Tariff already deleted (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This delete request was already processed. Duplicate request ignored.';

        return redirect()->route('tariff.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'tariff_destroy',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return redirect()->route('tariff.index')
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $deletedId = $tariff->id;
        $tariff->delete();

        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $tariff->reference_no ?? $deletedId,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('tariff.index')->with('success', 'Tariff deleted successfully!');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return redirect()->route('tariff.index')
            ->with('error', 'Failed to delete tariff: ' . $e->getMessage());
    }
}


    // ======================================================================
    // WMSDeliveryReportController (merged 2026-11-12) -- methods prefixed delReport_
    // ======================================================================

    // Report index page (with filters)
    public function delReport_index(Request $request)
    {
        $from_date = $request->from_date ?? now()->startOfMonth()->toDateString();
        $to_date   = $request->to_date ?? now()->endOfMonth()->toDateString();

        $results = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->with(['customer', 'user'])
            ->whereBetween('created_at', [$from_date, $to_date])
            ->get();

        return view('wms.delivery-report', compact('results','from_date','to_date'));
    }

    // View delivery note details
    public function delReport_view($id)
    {
        $delivery = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->with([
            'customer',
            'user',
            'details.product'
        ])->findOrFail($id);

        return view('wms.delivery-report-view', compact('delivery'));
    }

    // Print view (HTML only)
    public function delReport_print($id)
    {
        $delivery = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->with([
            'customer',
            'user',
            'details.product'
        ])->findOrFail($id);
   $store = Store::find(Auth::user()->store_id);
        return view('wms.delivery-print', compact('delivery','store'));
    }


    // ======================================================================
    // WMSStockReportController (merged 2026-11-12) -- methods prefixed stockReport_
    // ======================================================================

    public function stockReport_index(Request $request)
    {
        $filterStock   = $request->filter_stock ?? 'warehouse_stock';
        $productId     = $request->product_id;
        $categoryId    = $request->category_id;
        $subCategoryId = $request->sub_category_id;
        $warehouseId   = $request->warehouse_id;

        $query = WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())->with(['warehouse','bin','product','unitRelation']);

        if ($productId) {
            $query->where('item_id', $productId);
        }

        if ($categoryId) {
            $query->whereHas('product', function($q) use ($categoryId) {
                $q->where('category_id', $categoryId);
            });
        }

        if ($subCategoryId) {
            $query->whereHas('product', function($q) use ($subCategoryId) {
                $q->where('sub_category_id', $subCategoryId);
            });
        }

        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        $results = $query->get();

        // Dropdown Data
        $products     = Product::select('id','name')->store()->get();
        $categories   = Category::select('id','name')->store()->get();
        $subCategories= SubCategory::select('id','name')->store()->get();
        $warehouses = Warehouse::select('id','name')->where('parent_id', 0)->store()->get();

        return view('wms.wms-stock-report-index', compact(
            'results','filterStock','products','productId',
            'categories','categoryId','subCategories','subCategoryId',
            'warehouses','warehouseId'
        ));
    }


    
public function stockReport_stock_movement(Request $request)
{
    try {
        $from_date = $request->from_date;
        $to_date   = $request->to_date;

        $product   = Product::Store()->Active()->orderby('name','ASC')->get();
        $warehouse = Warehouse::Store()->Active()->get();
        $user      = User::Store()->get();

        $closingstock = [];
        $openingstock = [];

        if ($request->product_id) {
            // 🔹 Opening stock grouped by unit
            $opening_units = WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())->select('unit',
                    DB::raw('SUM(in_qty) as total_in'),
                    DB::raw('SUM(out_qty) as total_out'))
                ->where('warehouse_id', $request->warehouse_id)
                ->UserData($request->user_id)
                ->where('in_date', '<', $from_date)
                ->where('item_id', $request->product_id)
                ->groupBy('unit')
                ->get();

            foreach ($opening_units as $ou) {
                $unit = Unit::find($ou->unit);
                $unit_name = $unit ? $unit->name : '';
                $opening = $ou->total_in - $ou->total_out;
                $openingstock[] = [$unit_name, $opening];
            }

            // 🔹 Closing stock grouped by unit
            $closing_units = WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())->select('unit',
                    DB::raw('SUM(in_qty) as total_in'),
                    DB::raw('SUM(out_qty) as total_out'))
                ->where('warehouse_id', $request->warehouse_id)
                ->UserData($request->user_id)
                ->where('in_date', '<=', $to_date)
                ->where('item_id', $request->product_id)
                ->groupBy('unit')
                ->get();

            foreach ($closing_units as $cu) {
                $unit = Unit::find($cu->unit);
                $unit_name = $unit ? $unit->name : '';
                $closing = $cu->total_in - $cu->total_out;
                $closingstock[] = [$unit_name, $closing];
            }
        }

        // 🔹 Fetch transaction details
        $results = WMSstocktransaction::with(['warehouse','user','product','unitRelation','bin'])
            ->where('warehouse_id', $request->warehouse_id)
            ->UserData($request->user_id)
            ->Store()
            ->Intwodate($from_date, $to_date)
            ->where('item_id', $request->product_id)
            ->orderBy('in_date', 'ASC')
            ->orderBy('in_time', 'ASC')
            ->get();

        return view('wms.wms-stock-report-stock-movement', [
            'results'      => $results,
            'product'      => $product,
            'openingstock' => $openingstock,
            'closingstock' => $closingstock,
            'warehouse'    => $warehouse,
            'user'         => $user
        ]);

    } catch (\Exception $e) {
        return $e->getMessage();
    }
}




    // ======================================================================
    // WMSStockTakeController (merged 2026-11-12) -- methods prefixed stockTake_
    // ======================================================================

     public function stockTake_index()
    {
        try {
            $stockTake = WMSStockTake::with('user','warehouse')->Store()->orderBy('id','DESC')->get();
        return view('wms.wms-stock-take-index',['stockTake'=>$stockTake]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function stockTake_exportToExcel($id)
{
    $stockTake = WMSStockTake::where((new WMSStockTake)->qualifyColumn('store_id'), $this->wms_sid())->with('detail')->findOrFail($id);
    return Excel::download(new StockTakeExport($stockTake), 'stocktake_'.$id.'.xlsx');
}
     public function stockTake_create() 
    {
        try {
          $warehouses = Warehouse::Store()
           ->where('parent_id', 0)
          ->get();
        return view('wms.wms-stock-take-create',['warehouses'=>$warehouses]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
public function stockTake_store(Request $request)
{
    $request->validate([
        'warehouse_id' => 'required|exists:warehouse,id',
    ]);

    // ✅ IDEMPOTENCY GUARD — placed BEFORE InvoiceNumber::ReturnInvoice()
    // so a duplicate click never burns a wms_stock_take invoice number.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Stock take already created (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This creation request was already processed. Duplicate request ignored.';

        return redirect()->route('wms-stock-take.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'wms_stock_take_store',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $invoice_no = InvoiceNumber::nextInvoiceNumber('wms_stock_take', Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)

        $stockTake = WMSStockTake::create([
            'warehouse_id' => $request->warehouse_id,
            'user_id'      => auth()->id(),
            'in_date'      => now()->toDateString(),
            'in_time'      => now()->format('H:i:s'),
            'invoice_no'   => $invoice_no,
            'store_id'     => Auth::user()->store_id,
            'status'       => 'Pending',
        ]);

        // (2026-11-18) number already claimed by nextInvoiceNumber() above

        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $invoice_no,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('wms-stock-take.index')
            ->with('success', 'Wms stock take created successfully.');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return back()->withInput()
            ->with('error', 'Error creating stock take: ' . $e->getMessage());
    }
}



public function stockTake_addToStockstore(Request $request)
{
    // ✅ IDEMPOTENCY GUARD — blocks duplicate save of the manual-entry form.
    // The upsert logic prevents row duplication, but a stale duplicate
    // (tab opened earlier) would overwrite manual edits made since.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Stock take already saved (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This save request was already processed. Duplicate request ignored.';

        return redirect('wms-stock-take')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'wms_stock_take_add_to_store',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $stockTake = WMSStockTake::where((new WMSStockTake)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($request->stock_take_id);

        foreach ($request->stocks as $stock) {
            $existingDetail = WMSStockTakeDetail::where((new WMSStockTakeDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('stock_take_id', $stockTake->id)
                ->where('item_id', $stock['product_id'])
                ->where('bin_id', $stock['bin_id'])
                ->where('unit', $stock['unit_id'])
                ->where('batch', $stock['batch'])
                ->first();

            if ($existingDetail) {
                $existingDetail->update(['quantity' => $stock['quantity']]);
            } else {
                WMSStockTakeDetail::create([
                    'stock_take_id' => $stockTake->id,
                    'bin_id'        => $stock['bin_id'],
                    'item_id'       => $stock['product_id'],
                    'unit'          => $stock['unit_id'],
                    'quantity'      => $stock['quantity'],
                    'batch'         => $stock['batch'],
                    'expiry'        => $stock['expiry'],
                    'warehouse_id'  => $stockTake->warehouse_id,
                    'user_id'       => $stockTake->user_id,
                    'store_id'      => $stockTake->store_id,
                ]);
            }
        }

        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $stockTake->invoice_no ?? $stockTake->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect('wms-stock-take')->with('success', 'Stock Take saved successfully.');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        \Log::error('Stock take save error: ' . $e->getMessage());
        return back()->with('error', 'Error: ' . $e->getMessage());
    }
}

 public function stockTake_complete($id)
{
   
    DB::beginTransaction();

    try {
        $stockTake = WMSStockTake::where((new WMSStockTake)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        $stockTake->status = 'Complete';
        $stockTake->save();

        $stockTakeId = $id;
        $wstItems= WMSStockTakeDetail::where((new WMSStockTakeDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('stock_take_id',$stockTakeId)->pluck('item_id');
       // 1. Get existing item_id + batch from details
$existingPairs = WMSStockTakeDetail::where((new WMSStockTakeDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('stock_take_id', $stockTakeId)
    ->select('item_id', 'batch')
    ->get()
    ->map(function ($row) {
        return $row->item_id . '|' . ($row->batch ?? 'NULL');
    })->toArray();


 $results = DB::table('wms_stock_transations')
    ->select(
        'item_id',
        'batch_',
        'expiry',
        'unit',
        DB::raw('SUM(converted_in_qty) - SUM(converted_out_qty) as balance_qty')
    )
    ->whereIn('item_id', $wstItems)
    ->groupBy('item_id', 'batch', 'unit', 'expiry')
    ->havingRaw('SUM(converted_in_qty) - SUM(converted_out_qty) <> 0')
    ->get()
    ->filter(function ($row) use ($existingPairs) {
        $key = $row->item_id . '|' . ($row->batch ?? 'NULL');
        return !in_array($key, $existingPairs);
    });


        // 3. Insert missing details
        foreach ($results as $row) {
            WMSStockTakeDetail::create([
                'stock_take_id' => $stockTakeId,
                'item_id'       => $row->item_id,
                'bin_id'       => $row->bin_id,
                'unit'          => $row->unit,
                'batch'         => $row->batch, // use batch_code here for 'batch' column
                'expiry'         => $row->expiry, // use expiry here for 'expiry' column
                'quantity'      => 0,
                'warehouse_id'  => $stockTake->warehouse_id,
                'user_id'       => $stockTake->user_id,
                'store_id'      => $stockTake->store_id,
            ]);
        }

        DB::commit();
        return redirect()->back()->with('success', 'Stock Take completed successfully.');
    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
    }
}

   public function stockTake_addTostore($id) 
{
    try {
$WMSStockTake = WMSStockTake::where((new WMSStockTake)->qualifyColumn('store_id'), $this->wms_sid())->with(['detail.unitRelation'])->findOrFail($id);

        if (!$WMSStockTake) {
            return redirect()->back()->withErrors('Stock Take not found.');
        }

        $bin = Warehouse::Store()
            ->where('parent_id', $WMSStockTake->warehouse_id)
            ->get();

        $products = Product::where('store_id', Auth::user()->store_id)
            ->orderby('name','ASC')
            ->get();

        $WMSStockTakeDetail = WMSStockTakeDetail::with('products','units')
            ->Store()
            ->where('stock_take_id', $id)
            ->get();

            $productDetails = Product::where((new Product)->qualifyColumn('store_id'), $this->wms_sid())->with('productDetail')->get()
            ->mapWithKeys(function ($product) {
                return [
                    $product->id => $product->productDetail->map(function ($detail) {
                        return [
                            'id' => $detail->id,
                            'name' => $detail->name
                        ];
                    })->toArray()
                ];
            });

        return view('wms.wms-stock-take-add-to-store', [
            'WMSStockTakeDetail' => $WMSStockTakeDetail,
            'products' => $products,
            'productDetails' => $productDetails,
            'id' => $id,
            'WMSStockTake' => $WMSStockTake,
            'bins' => $bin
        ]);
    } catch (\Exception $e) {
        return $e->getMessage();
    }
}

//php

public function stockTake_view($id)
{
    try {
        $WMSStockTake = WMSStockTake::where((new WMSStockTake)->qualifyColumn('store_id'), $this->wms_sid())->find($id);
        $debug = request()->get('debug');
        $debugItemId = request()->get('item_id');

        // Fully load required relationships
        $stockTakeDetails = WMSStockTakeDetail::where((new WMSStockTakeDetail)->qualifyColumn('store_id'), $this->wms_sid())->with(['product', 'product.productDetail', 'units'])
            ->where('stock_take_id', $id)
            ->get()
            ->sortBy(fn($item) => $item->products->name ?? '')
            ->groupBy(fn($item) => $item->item_id . '-' . $item->unit)
            ->flatMap(function ($group) use ($WMSStockTake, $debug, $debugItemId) {
                $results = [];

                $item = $group->first();

                $matchedProductDetail = $item->products->productDetail
                    ->where('unit', $item->unit)
                    ->first();

                $conversionQty = $matchedProductDetail->qty ?? 1;

                $stockGroups = DB::table('wms_stock_transations')
                    ->selectRaw('batch, expiry, SUM(converted_in_qty) as stock_in, SUM(converted_out_qty) as stock_out')
                    ->where('item_id', $item->item_id)
                    ->where('warehouse_id', $WMSStockTake->warehouse_id)
                    ->groupBy('batch', 'expiry')
                    ->get();

                // DEBUG OUTPUT
                if ($debug && ($debugItemId == $item->item_id || !$debugItemId)) {
                    return response()->json([
                        'stock_take_item_id' => $item->id,
                        'item_id' => $item->item_id,
                        'unit' => $item->unit,
                        'warehouse_id' => $WMSStockTake->warehouse_id,
                        'conversion_qty' => $conversionQty,
                        'stockGroups' => $stockGroups,
                        'stockTakeItems' => $group->map(function ($i) {
                            return [
                                'id' => $i->id,
                                'item_id' => $i->item_id,
                                'unit' => $i->unit,
                                'batch' => $i->batch,
                                'expiry' => $i->expiry,
                                'qty' => $i->qty,
                            ];
                        }),
                    ])->send() && exit;
                }

                $existingKeys = [];

                foreach ($group as $stockTakeItem) {
                    $stockTakeItem->type = 'Stock Take';

                    // ✅ Explicitly assign physical quantity
                    $stockTakeItem->quantity = $stockTakeItem->quantity ?? 0;

                    // Ensure batch/expiry are present
                    $stockTakeItem->batch = $stockTakeItem->batch ?? null;
                    $stockTakeItem->expiry = $stockTakeItem->expiry ?? null;

                    // Find matching warehouse stock
                    $match = $stockGroups->first(function ($stock) use ($stockTakeItem) {
                        return ($stock->batch == $stockTakeItem->batch || (!$stock->batch && !$stockTakeItem->batch))
                            && ($stock->expiry == $stockTakeItem->expiry || (!$stock->expiry && !$stockTakeItem->expiry));
                    });

                    if ($match) {
                        $netStock = $match->stock_in - $match->stock_out;
                        $stockTakeItem->van_stock = round($netStock / $conversionQty, 3);
                        $stockTakeItem->warehouse_qty = $stockTakeItem->van_stock;
                        $stockTakeItem->stock_deffrence = $stockTakeItem->quantity - $stockTakeItem->van_stock;

                        $existingKeys[] = ($match->batch ?? '') . '-' . ($match->expiry ?? '');
                    } else {
                        $stockTakeItem->van_stock = 0;
                        $stockTakeItem->warehouse_qty = 0;
                        $stockTakeItem->stock_deffrence = $stockTakeItem->quantity;
                    }

                    if ($stockTakeItem->quantity == 0 && $stockTakeItem->warehouse_qty == 0) {
                        continue;
                    }

                    $results[] = $stockTakeItem;
                }

                // Add unmatched warehouse items
                foreach ($stockGroups as $stock) {
                    $key = ($stock->batch ?? '') . '-' . ($stock->expiry ?? '');

                    if (!in_array($key, $existingKeys)) {
                        $extra = clone $item;

                        $extra->type = 'Stock Adjust (Missing in Stock Take)';
                        $extra->batch = $stock->batch ?? null;
                        $extra->expiry = $stock->expiry ?? null;
                        $extra->quantity = 0;

                        $netStock = $stock->stock_in - $stock->stock_out;
                        $extra->van_stock = round($netStock / $conversionQty, 3);
                        $extra->warehouse_qty = $extra->van_stock;
                        $extra->stock_deffrence = 0 - $extra->van_stock;

                        if ($extra->warehouse_qty == 0) {
                        continue;
                        }

                        $results[] = $extra;
                    }
                }

                return $results;
            });

        return view('wms.wms-stock-take-view', [
            'stockTakeDetail' => $stockTakeDetails,
            'stockTakeId' => $id,
            'WMSStockTake' => $WMSStockTake
        ]);
    } catch (\Exception $e) {
        return $e->getMessage();
    }
}


public function stockTake_stock_tacke_adjust_store(Request $request)
{
    // ✅ IDEMPOTENCY GUARD — placed at the very top, BEFORE the group_no
    // computation and BEFORE DB::transaction(). A duplicate submit would
    // otherwise re-run the full adjustment, writing a second set of
    // WMSstocktransaction rows with a NEW group_no (max+1 of the rows
    // just written) — silently doubling every stock adjustment.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "Stock adjustment already saved (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This adjustment request was already processed. Duplicate request ignored.';

        return redirect('wms-stock-take')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'wms_stock_take_adjust',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->with('error', 'This submission is already being processed.');
    }

    // Validate product + unit conversion (before opening the transaction)
    foreach ($request->product as $index => $product_id) {
        $productDetail = ProductDetail::where('product_id', $product_id)
            ->where('unit', $request->units[$index])
            ->first();

        if (!$productDetail) {
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
            return back()->with('error', 'Conversion not available for product ID ' . $product_id);
        }
    }

    DB::beginTransaction();
    try {
        // Generate group_no
        $group_no = $this->wms_nextGroup();

        // Master update — guard against double-adjust with a row lock
        $master = WMSStockTake::where((new WMSStockTake)->qualifyColumn('store_id'), $this->wms_sid())->where('id', $request->stockTakeId)->lockForUpdate()->firstOrFail();

        if ((int) $master->adjusted_status === 1) {
            DB::rollBack();
            DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

            return back()->with('error', 'This stock take has already been adjusted.');
        }

        $master->adjusted_status = 1;
        $master->status          = 'Complete';
        $master->save();

        foreach ($request->product as $index => $product_id) {
            $productDetail = ProductDetail::where('product_id', $product_id)
                ->where('unit', $request->units[$index])
                ->first();

            $quantityToAdd   = (float) $request->stock_difference[$index] * ($productDetail?->qty ?? 1);
            $stockDifference = (float) $request->stock_difference[$index];

            $detail = WMSStockTakeDetail::where((new WMSStockTakeDetail)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($request->id[$index]);
            $detail->warehouse_qty    = $request->van_stock[$index];
            $detail->stock_difference = $stockDifference;
            $detail->save();

            $stockTransaction = new WMSstocktransaction();
            $stockTransaction->group_no         = $group_no;
            $stockTransaction->in_date          = now()->toDateString();
            $stockTransaction->in_time          = now()->format('H:i:s');
            $stockTransaction->item_id          = $product_id;
            $stockTransaction->unit             = $request->units[$index];
            $stockTransaction->batch            = $request->batch[$index]  ?? null;
            $stockTransaction->expiry           = $request->expiry[$index] ?? null;
            $stockTransaction->bin_id           = $request->bin_id[$index] ?? null;
            $stockTransaction->invoice_number   = $master->invoice_no ?? null;
            $stockTransaction->transaction_id   = $master->id;
            $stockTransaction->transaction_type = 'wms_stock_adjustment';
            $stockTransaction->description      = 'WMS Stock take adjustment';
            $stockTransaction->user_id          = Auth::id();
            $stockTransaction->store_id         = $master->store_id;
            $stockTransaction->warehouse_id     = $master->warehouse_id;

            if ($stockDifference > 0) {
                $stockTransaction->in_qty           = abs($stockDifference);
                $stockTransaction->converted_in_qty = abs($quantityToAdd);
            } else {
                $stockTransaction->out_qty           = abs($stockDifference);
                $stockTransaction->converted_out_qty = abs($quantityToAdd);
            }

            $stockTransaction->save();
        }

        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $master->invoice_no ?? $master->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect('wms-stock-take')->with('success', 'Stock adjustment saved successfully.');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        \Log::error('Stock adjustment save error: ' . $e->getMessage());
        return back()->with('error', 'Error: ' . $e->getMessage());
    }
}






    // ======================================================================
    // WmsPackingController (merged 2026-11-12) -- methods prefixed packing_
    // ======================================================================

    public function packing_create($picking_master_id)
    {
        $pk = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($picking_master_id);
        if ($pk->status !== 'Complete') {
            return redirect()->route('picking.edit', $pk->id)->with('error', 'Complete the picking first — packing uses the picked quantities.');
        }
        // Find or create WmsPackingMaster
        $packingMaster = WmsPackingMaster::firstOrCreate(
            ['picking_master_id' => $picking_master_id],
            [
                'invoice_no' => 'PK' . date('ym') . str_pad(WmsPackingMaster::max('id') + 1, 3, '0', STR_PAD_LEFT),
                'picklist_master_id' => WmsPickingMaster::findOrFail($picking_master_id)->picklist_master_id,
                'store_id' => auth()->user()->store_id,
                'user_id' => auth()->id(),
                'packing_status' => 'Pending',
                'status' => 1,
            ]
        );

        $packingDetails = WmsPackingDetail::where((new WmsPackingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('packing_master_id', $packingMaster->id)
            ->with('item','packingMaster.pickingMaster',
    'packingMaster.picklistMaster')
            ->get();

    // ✅ Load picking master
    $picking = WmsPickingMaster::where((new WmsPickingMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details.item')->findOrFail($picking_master_id);
        return view('wms.wmspacking-create', compact('packingMaster', 'packingDetails','picking'));
    }

   public function packing_store(Request $request, $picking_master_id)
{
    $request->validate([
        'item_id' => 'required|exists:products,id',
        'qty' => 'required|numeric|gt:0',
    ]);

    try {
        DB::transaction(function () use ($request, $picking_master_id) {
            $packingMaster = WmsPackingMaster::where((new WmsPackingMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('picking_master_id', $picking_master_id)->firstOrFail();

            // total qty already packed for this item
            $packedQty = WmsPackingDetail::where((new WmsPackingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('packing_master_id', $packingMaster->id)
                ->where('item_id', $request->item_id)
                ->sum('qty');

            $enteredQty = $request->qty;
            $totalQty   = $packedQty + $enteredQty;

            // Get allowed qty from PickingDetail
            // (2026-11-12) packing is limited to what was actually picked
            $allowedQty = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('picking_master_id', $picking_master_id)
                ->where('item_id', $request->item_id)
                ->sum('picking_qty');

            if ($totalQty > $allowedQty + 0.0005) {
                throw new \Exception("Packed qty cannot exceed the picked qty ({$allowedQty}).");
            }

            // Save packing detail
            $packingDetail = WmsPackingDetail::create([
                'packing_master_id' => $packingMaster->id,
                'item_id' => $request->item_id,
                'cartoon_barcode' => $request->cartoon_barcode ?? 'OBD' . rand(1000, 9999),
                'qty' => $enteredQty,
                'packing_qty' => $allowedQty,
                'store_id' => auth()->user()->store_id,
                'user_id' => auth()->id(),
                'status' => 'Open',
            ]);

            // ✅ If fully packed, mark this detail closed
            if ($totalQty >= $allowedQty) {
                $packingDetail->status = 'Closed';
                $packingDetail->save();
            }

            // ✅ Check if all items in this picking are fully packed
            // all picked items fully packed? (per item: picked total vs packed total)
            $pickedByItem = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('picking_master_id', $picking_master_id)
                ->groupBy('item_id')->selectRaw('item_id, SUM(picking_qty) q')->pluck('q', 'item_id');
            $allClosed = true;
            foreach ($pickedByItem as $itemId => $pickedQty) {
                if ((float) $pickedQty <= 0) continue;
                $packed = (float) WmsPackingDetail::where('packing_master_id', $packingMaster->id)->where('item_id', $itemId)->sum('qty');
                if ($packed + 0.0005 >= (float) $pickedQty) {
                    WmsPackingDetail::where('packing_master_id', $packingMaster->id)->where('item_id', $itemId)->update(['status' => 'Closed']);
                } else {
                    $allClosed = false;
                }
            }

            // ✅ If every item fully packed → mark PackingMaster Complete
            if ($allClosed) {
                $packingMaster->packing_status = 'Complete';
                $packingMaster->save();
            }
        });

        return back()->with('success', 'Item packed successfully!');
    } catch (\Exception $e) {
        return back()->with('error', $e->getMessage());
    }
}


    
    public function packing_getPickedQty($pickingId, $itemId)
{
    $qty = \App\Models\WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('picking_master_id', $pickingId)
                ->where('item_id', $itemId)
                ->sum('picking_qty');   // (2026-11-12) what was actually picked, not what was reserved
    $pm = WmsPackingMaster::where((new WmsPackingMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('picking_master_id', $pickingId)->first();
    $packed = $pm ? (float) WmsPackingDetail::where('packing_master_id', $pm->id)->where('item_id', $itemId)->sum('qty') : 0;

    return response()->json(['qty' => (float) $qty, 'packed' => $packed, 'remaining' => max(0, (float) $qty - $packed)]);
}
public function packing_checkQty($pickingId, $itemId, $enteredQty)
{
    $packingMaster = WmsPackingMaster::where((new WmsPackingMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('picking_master_id', $pickingId)->firstOrFail();

    $packedQty = WmsPackingDetail::where((new WmsPackingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('packing_master_id', $packingMaster->id)
        ->where('item_id', $itemId)
        ->sum('qty');

    $allowedQty = WmsPickingDetail::where((new WmsPickingDetail)->qualifyColumn('store_id'), $this->wms_sid())->where('picking_master_id', $pickingId)
        ->where('item_id', $itemId)
        ->sum('picking_qty');

    $totalQty = $packedQty + $enteredQty;

    if ($totalQty > $allowedQty) {
        return response()->json(['valid' => false, 'message' => 'Packed qty cannot exceed the picked qty (' . (float) $allowedQty . ').']);
    }

    return response()->json(['valid' => true]);
}



    // ======================================================================
    // Shared helpers (2026-11-12)
    // ======================================================================
    /**
     * Next WMS stock group number from system_counters (locked), instead of
     * max(group_no)+1, which gave two users saving at once the same number.
     * Seeds the counter from the table the first time.
     */
    private function wms_nextGroup(): int
    {
        $key = 'wms_stock_transaction_group';
        if (!DB::table('system_counters')->where('counter_key', $key)->exists()) {
            DB::table('system_counters')->insertOrIgnore([
                'counter_key' => $key, 'value' => (int) WMSstocktransaction::max('group_no'),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        return (int) \App\Models\SystemCounter::next($key);
    }

    /**
     * Books a picked line out of the stock rows its picklist reserved:
     * out_qty += picked, booked_qty -= reserved (the whole reservation is
     * released; an under-pick frees the rest for the next picklist).
     * Rows are matched like the picklist booked them (item, bin and the
     * line's coo / BoE / batch / expiry / pallet / serial), oldest first.
     */
    private function wms_stockOutPicked($pd, float $picked, float $reserved): void
    {
        // the exact lot the picklist reserved; older picklists (no lot recorded) use the
        // outbound customer's reserved lots in that bin
        $lotId = $pd->picklist_detail_id ? WmsPicklistDetail::whereKey($pd->picklist_detail_id)->value('stock_txn_id') : null;
        if ($lotId) {
            $rows = WMSstocktransaction::whereKey($lotId)->lockForUpdate()->get();
        } else {
            $pl = $pd->picklist_detail_id ? WmsPicklistDetail::find($pd->picklist_detail_id) : null;
            $plm = $pl ? WmsPicklistMaster::find($pl->picklist_master_id) : null;
            $cid = $plm ? (int) OutboundMaster::whereKey($plm->outbound_master_id)->value('customer_id') : 0;
            if (!$cid) throw new \Exception('Cannot tell whose stock picking line #' . $pd->id . ' is.');
            $rows = $this->wms_lotAttrs($this->wms_lots($cid)->where('item_id', $pd->item_id)->where('bin_id', $pd->bin_id)->where('booked_qty', '>', 0), $pd)
                ->orderBy('in_date')->orderBy('id')->lockForUpdate()->get();
        }

        $toOut = $picked; $toRelease = $reserved;
        foreach ($rows as $r) {
            if ($toRelease <= 0 && $toOut <= 0) break;
            $rel = min((float) $r->booked_qty, $toRelease);
            $out = min($rel, $toOut);
            $r->booked_qty = round((float) $r->booked_qty - $rel, 3);
            $r->out_qty    = round((float) $r->out_qty + $out, 3);
            $r->save();
            $toRelease -= $rel; $toOut -= $out;
        }
        if ($toOut > 0.0005) {
            throw new \Exception('Not enough reserved stock in the bin for item #' . $pd->item_id . ' (short by ' . round($toOut, 3) . '). Check the picklist.');
        }
    }

    /** Current store -- every WMS query is scoped to it. */
    private function wms_sid(): int
    {
        return (int) Auth::user()->store_id;
    }

    // ======================================================================
    // NEW (2026-11-12): customs setup, Bill of Entry register, item customs
    // data, e-Mirsal export, dashboard and reports.
    // ======================================================================
    public const WMS_BOE_TYPES = [
        'import' => ['Import', 'IN'], 'import_fz' => ['Import to free zone', 'IN'], 'transfer_in' => ['Transfer in', 'IN'],
        'temp_admission' => ['Temporary admission', 'IN'], 'transfer_out' => ['Transfer out', 'OUT'], 'export' => ['Export', 'OUT'],
        're_export' => ['Re-export', 'OUT'], 'local_sale' => ['Local sale (duty paid)', 'OUT'],
    ];
    public const WMS_REGIMES = ['mainland' => 'Mainland (duty paid)', 'free_zone' => 'Free zone', 'bonded' => 'Bonded / customs warehouse'];

    private function wms_ready(string $table): bool
    {
        static $c = [];
        return $c[$table] ??= Schema::hasTable($table);
    }

    private function wms_dec(): int
    {
        $d = Currancy::Store()->where('is_default', 1)->whereNull('deleted_at')->value('no_of_decimals');
        return $d === null ? 2 : (int) $d;
    }

    private function wms_settings(): object
    {
        $row = $this->wms_ready('wms_customs_settings') ? DB::table('wms_customs_settings')->where('store_id', $this->wms_sid())->first() : null;
        return $row ?: (object) ['store_id' => $this->wms_sid(), 'regime' => 'mainland', 'zone_name' => null, 'facility_code' => null, 'importer_code' => null,
            'agent_code' => null, 'boe_validity_days' => 0, 'alert_days' => 30, 'require_boe_on_receipt' => 0, 'require_boe_on_dispatch' => 0];
    }

    /** Item customs data (HS, origin, weights) for this store, or an empty object. */
    private function wms_itemCustoms(int $productId): object
    {
        static $cache = [];
        if (!$productId || !$this->wms_ready('wms_item_customs')) return (object) [];
        return $cache[$productId] ??= (DB::table('wms_item_customs')->where('store_id', $this->wms_sid())->where('product_id', $productId)->first() ?: (object) []);
    }

    /** Stock rows joined to the receipt (for the customer) -- alias s / r. */
    private function wms_stockQuery()
    {
        $st = (new WMSstocktransaction)->getTable();
        $rh = (new ReceiveAsnHeader)->getTable();
        return DB::table("$st as s")->leftJoin("$rh as r", 'r.id', '=', 's.receive_reference_no')
            ->where('s.store_id', $this->wms_sid())
            ->when(Schema::hasColumn($st, 'deleted_at'), fn ($q) => $q->whereNull('s.deleted_at'));
    }

    /** Stock-row date as a real DATE whatever way in_date was saved (Y-m-d, d-m-Y, d/m/Y); created_at when blank. */
    private function wms_inDate(): string
    {
        static $sql;
        if ($sql) return $sql;
        $st = (new WMSstocktransaction)->getTable();
        $fb = Schema::hasColumn($st, 'created_at') ? 'DATE(s.created_at)' : 'NULL';
        return $sql = "(CASE WHEN s.in_date REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}' THEN DATE(s.in_date)
            WHEN s.in_date REGEXP '^[0-9]{1,2}[-/.][0-9]{1,2}[-/.][0-9]{4}' THEN STR_TO_DATE(REPLACE(REPLACE(s.in_date,'/','-'),'.','-'), '%d-%m-%Y')
            ELSE $fb END)";
    }

    // ---------------- Dashboard ----------------
    public function wms_dashboard(Request $request)
    {
        $sid = $this->wms_sid(); $today = now()->toDateString(); $d = [];
        $safe = function ($key, callable $fn) use (&$d) {
            try { $d[$key] = $fn(); } catch (\Throwable $e) { Log::error("WMS dashboard [$key]: " . $e->getMessage()); $d[$key] = null; }
        };
        $sc = fn ($m) => $m::where((new $m)->qualifyColumn('store_id'), $sid);

        $safe('asn_open', fn () => $sc(AsnHeader::class)->where('status', 1)->count());
        $safe('asn_confirmed', fn () => $sc(AsnHeader::class)->where('status', 2)->count());
        $safe('receive_pending', fn () => $sc(ReceiveAsnHeader::class)->where('status', 1)->count());
        $safe('received_today', fn () => $sc(ReceiveAsnHeader::class)->whereDate('created_at', $today)->count());
        $safe('outbound_no_picklist', fn () => $sc(OutboundMaster::class)->where(fn ($q) => $q->whereNull('picklist_created')->orWhere('picklist_created', '!=', 'Yes'))->count());
        $safe('picklist_no_picking', fn () => $sc(WmsPicklistMaster::class)->where(fn ($q) => $q->whereNull('picking_created')->orWhere('picking_created', '!=', 'Yes'))->count());
        $safe('picking_open', fn () => $sc(WmsPickingMaster::class)->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Complete'))->count());
        $safe('delivery_pending', fn () => $sc(DeliveryMaster::class)->where('status', 1)->count());
        $safe('delivered_today', fn () => $sc(DeliveryMaster::class)->where('status', 2)->whereDate('updated_at', $today)->count());

        $safe('stock', function () {
            $r = $this->wms_stockQuery()->selectRaw('COALESCE(SUM(s.in_qty),0) - COALESCE(SUM(s.out_qty),0) AS onhand, COALESCE(SUM(s.booked_qty),0) AS booked,
                COUNT(DISTINCT CASE WHEN s.in_qty - s.out_qty > 0 THEN s.item_id END) AS items')->first();
            return ['onhand' => (float) $r->onhand, 'booked' => (float) $r->booked, 'items' => (int) $r->items];
        });
        $safe('bins', function () use ($sid) {
            $total = Warehouse::where('store_id', $sid)->where('type', 'Bin')->count();
            $used = $this->wms_stockQuery()->whereNotNull('s.bin_id')->groupBy('s.bin_id')->havingRaw('SUM(s.in_qty) - SUM(s.out_qty) > 0')->get(['s.bin_id'])->count();
            return ['total' => $total, 'used' => $used];
        });
        $safe('by_customer', fn () => $this->wms_stockQuery()->leftJoin((new Customer)->getTable() . ' as c', 'c.id', '=', 's.customer_id')
            ->groupBy('s.customer_id', 'c.name')->havingRaw('SUM(s.in_qty) - SUM(s.out_qty) > 0')
            ->orderByRaw('SUM(s.in_qty) - SUM(s.out_qty) DESC')->limit(8)
            ->get(['c.name', DB::raw('SUM(s.in_qty) - SUM(s.out_qty) AS qty'), DB::raw('COUNT(DISTINCT s.item_id) AS items')]));
        $safe('ageing', function () use ($today) {
            $D = $this->wms_inDate();
            $rows = $this->wms_stockQuery()->whereRaw('s.in_qty - s.out_qty > 0')
                ->selectRaw("CASE WHEN DATEDIFF(?, $D) <= 30 THEN '0-30' WHEN DATEDIFF(?, $D) <= 90 THEN '31-90'
                    WHEN DATEDIFF(?, $D) <= 180 THEN '91-180' WHEN DATEDIFF(?, $D) <= 365 THEN '181-365' ELSE '365+' END AS b,
                    SUM(s.in_qty - s.out_qty) AS qty", [$today, $today, $today, $today])->groupBy('b')->pluck('qty', 'b');
            return collect(['0-30', '31-90', '91-180', '181-365', '365+'])->mapWithKeys(fn ($k) => [$k => (float) ($rows[$k] ?? 0)]);
        });
        $safe('trend', function () {
            $from = now()->subDays(13)->toDateString();
            $in = $this->wms_stockQuery()->whereIn('s.transaction_type', ['putaway', 'putaway balance'])->whereRaw($this->wms_inDate() . ' >= ?', [$from])
                ->groupByRaw($this->wms_inDate())->selectRaw($this->wms_inDate() . ' AS dt, SUM(s.in_qty) AS q')->get()
                ->mapWithKeys(fn ($r) => [substr((string) $r->dt, 0, 10) => (float) $r->q]);
            $pm = (new WmsPickingMaster)->getTable(); $pdt = (new WmsPickingDetail)->getTable();
            $out = DB::table("$pdt as d")->join("$pm as m", 'm.id', '=', 'd.picking_master_id')->where('m.store_id', $this->wms_sid())
                ->where('m.status', 'Complete')->whereDate('m.updated_at', '>=', $from)
                ->groupBy(DB::raw('DATE(m.updated_at)'))->selectRaw('DATE(m.updated_at) AS dt, SUM(d.picking_qty) AS q')->get()
                ->mapWithKeys(fn ($r) => [substr((string) $r->dt, 0, 10) => (float) $r->q]);
            $days = [];
            for ($i = 13; $i >= 0; $i--) { $k = now()->subDays($i)->toDateString(); $days[] = ['d' => now()->subDays($i)->format('d M'), 'in' => (float) ($in[$k] ?? 0), 'out' => (float) ($out[$k] ?? 0)]; }
            return $days;
        });
        $safe('boe', function () use ($today) {
            if (!$this->wms_ready('wms_boe')) return null;
            $set = $this->wms_settings();
            $q = fn () => DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')->where('status', 'open');
            return [
                'open' => $q()->count(),
                'expired' => $q()->whereNotNull('valid_until')->where('valid_until', '<', $today)->count(),
                'soon' => $q()->whereNotNull('valid_until')->whereBetween('valid_until', [$today, now()->addDays((int) $set->alert_days)->toDateString()])
                    ->orderBy('valid_until')->limit(6)->get(['id', 'boe_no', 'boe_type', 'valid_until']),
            ];
        });
        $safe('billing', function () {
            $unbilled = JobOrderDetail::where((new JobOrderDetail)->qualifyColumn('store_id'), $this->wms_sid())->whereNull('invoice_no')->sum('selling_amount');
            $month = GenerateInvoice::where((new GenerateInvoice)->qualifyColumn('store_id'), $this->wms_sid())
                ->whereBetween('invoice_date', [now()->startOfMonth()->toDateString(), now()->toDateString()])->sum('total');
            return ['unbilled' => (float) $unbilled, 'month' => (float) $month];
        });
        $safe('tasks', fn () => [
            'Receive / put away' => $sc(ReceiveAsnHeader::class)->where('status', 1)->latest()->limit(5)->get()->map(fn ($r) => ['no' => $r->doc_number, 'url' => route('receive.index'), 'when' => $r->created_at]),
            'Create picklist' => $sc(OutboundMaster::class)->where(fn ($q) => $q->whereNull('picklist_created')->orWhere('picklist_created', '!=', 'Yes'))->latest()->limit(5)->get()
                ->map(fn ($r) => ['no' => $r->doc_number, 'url' => route('outbound.view', $r->id), 'when' => $r->created_at]),
            'Pick' => $sc(WmsPickingMaster::class)->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'Complete'))->latest()->limit(5)->get()
                ->map(fn ($r) => ['no' => $r->invoice_no, 'url' => route('picking.edit', $r->id), 'when' => $r->created_at]),
            'Deliver' => $sc(DeliveryMaster::class)->where('status', 1)->latest()->limit(5)->get()
                ->map(fn ($r) => ['no' => $r->delivery_reference ?: ('DL-' . $r->id), 'url' => route('delivery.complete', $r->id), 'when' => $r->created_at]),
        ]);

        return view('wms.dashboard', ['d' => $d, 'settings' => $this->wms_settings(), 'dec' => $this->wms_dec()]);
    }

    // ---------------- Reports ----------------
    public function wms_report(Request $request, string $type = 'stock')
    {
        $types = ['stock' => 'Stock on hand', 'ageing' => 'Stock ageing', 'occupancy' => 'Bin occupancy', 'movement' => 'Inbound / outbound',
            'grn' => 'Goods received (GRN)', 'gdn' => 'Deliveries (GDN)', 'boe' => 'Bill of Entry balance', 'expiry' => 'Expiry',
            'cbm' => 'CBM in / out / on hand'];   // (2026-11-18) storage is billed on volume
        abort_unless(isset($types[$type]), 404);
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $customerId = $request->input('customer_id');
        $q = trim((string) $request->input('q', ''));
        $today = now()->toDateString();
        $rows = collect(); $cols = [];
        $base = fn () => $this->wms_stockQuery()
            ->leftJoin((new Customer)->getTable() . ' as c', 'c.id', '=', 's.customer_id')->leftJoin((new Product)->getTable() . ' as p', 'p.id', '=', 's.item_id')
            ->leftJoin((new Warehouse)->getTable() . ' as b', 'b.id', '=', 's.bin_id')
            ->when($customerId, fn ($w) => $w->where('s.customer_id', $customerId))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('p.name', 'like', "%$q%")->orWhere('s.batch', 'like', "%$q%")
                ->orWhere('s.be_number', 'like', "%$q%")->orWhere('s.pallet_id', 'like', "%$q%")->orWhere('b.name', 'like', "%$q%")));

        try {
            switch ($type) {
                case 'stock':
                    $cols = ['Customer', 'Item', 'Bin', 'Batch', 'Expiry', 'BoE', 'COO', 'Pallet', 'On hand', 'Reserved', 'Available', 'CBM', 'Value', 'Currency', 'Since', 'Days'];
                    $rows = $base()->groupBy('c.name', 'p.name', 'b.name', 's.batch', 's.expiry', 's.be_number', 's.coo', 's.pallet_id')
                        ->havingRaw('SUM(s.in_qty) - SUM(s.out_qty) > 0')->orderBy('c.name')->orderBy('p.name')
                        ->get(['c.name as customer', 'p.name as item', 'b.name as bin', 's.batch', 's.expiry', 's.be_number', 's.coo', 's.pallet_id',
                            DB::raw('SUM(s.in_qty) - SUM(s.out_qty) AS onhand'), DB::raw('SUM(s.booked_qty) AS booked'), DB::raw('MIN(' . $this->wms_inDate() . ') AS since'),
                            DB::raw('SUM((s.in_qty - s.out_qty) * COALESCE(s.price, 0)) AS val'), DB::raw('MAX(s.currency) AS cur'),
                            DB::raw('SUM((s.in_qty - s.out_qty) * COALESCE(s.unit_volume, 0)) AS cbm')])
                        ->map(fn ($r) => [$r->customer, $r->item, $r->bin, $r->batch, $r->expiry ? sys_date($r->expiry) : '', $r->be_number, $r->coo, $r->pallet_id,
                            (float) $r->onhand, (float) $r->booked, (float) $r->onhand - (float) $r->booked, round((float) $r->cbm, 4), round((float) $r->val, 2), $r->cur, $r->since ? sys_date($r->since) : '',
                            $r->since ? Carbon::parse($r->since)->c2DiffInDays(now()) : '']);
                    break;
                case 'ageing':
                    $cols = ['Customer', 'Item', '0-30', '31-90', '91-180', '181-365', '365+', 'Total'];
                    $b = fn ($lo, $hi, $as) => DB::raw("SUM(CASE WHEN DATEDIFF('$today', {$this->wms_inDate()}) BETWEEN $lo AND $hi THEN s.in_qty - s.out_qty ELSE 0 END) AS $as");
                    $rows = $base()->whereRaw('s.in_qty - s.out_qty > 0')->groupBy('c.name', 'p.name')->orderBy('c.name')->orderBy('p.name')
                        ->get(['c.name as customer', 'p.name as item', $b(-99999, 30, 'a'), $b(31, 90, 'b2'), $b(91, 180, 'c3'), $b(181, 365, 'd4'),
                            DB::raw("SUM(CASE WHEN DATEDIFF('$today', {$this->wms_inDate()}) > 365 THEN s.in_qty - s.out_qty ELSE 0 END) as e5"), DB::raw('SUM(s.in_qty - s.out_qty) as t')])
                        ->map(fn ($r) => [$r->customer, $r->item, (float) $r->a, (float) $r->b2, (float) $r->c3, (float) $r->d4, (float) $r->e5, (float) $r->t]);
                    break;
                case 'occupancy':
                    $cols = ['Warehouse', 'Bin', 'Status', 'Items', 'Qty', 'Customers', 'Oldest stock'];
                    $stock = $this->wms_stockQuery()->whereNotNull('s.bin_id')->groupBy('s.bin_id')
                        ->get(['s.bin_id', DB::raw('SUM(s.in_qty) - SUM(s.out_qty) AS qty'), DB::raw('COUNT(DISTINCT CASE WHEN s.in_qty - s.out_qty > 0 THEN s.item_id END) AS items'),
                            DB::raw('COUNT(DISTINCT CASE WHEN s.in_qty - s.out_qty > 0 THEN s.customer_id END) AS custs'), DB::raw('MIN(CASE WHEN s.in_qty - s.out_qty > 0 THEN ' . $this->wms_inDate() . ' END) AS oldest')])->keyBy('bin_id');
                    $rows = Warehouse::where('store_id', $this->wms_sid())->where('type', 'Bin')->with('parent')
                        ->when($q !== '', fn ($w) => $w->where('name', 'like', "%$q%"))->orderBy('name')
                        ->get()->each(fn ($bin) => $bin->wh = optional($bin->parent)->name)->sortBy('wh')->values()
                        ->map(function ($bin) use ($stock) {
                            $s = $stock->get($bin->id); $qty = $s ? (float) $s->qty : 0;
                            return [$bin->wh, $bin->name, $qty > 0 ? 'Occupied' : 'Free', $s->items ?? 0, $qty, $s->custs ?? 0, ($s && $s->oldest) ? sys_date($s->oldest) : ''];
                        });
                    break;
                case 'movement':
                    $cols = ['Date', 'Type', 'Document', 'Customer', 'Item', 'Bin', 'BoE', 'In', 'Out', 'CBM in', 'CBM out'];
                    $in = $base()->whereRaw($this->wms_inDate() . ' BETWEEN ? AND ?', [$from, $to])->where('s.in_qty', '>', 0)
                        ->get([DB::raw($this->wms_inDate() . ' as d'), 's.transaction_type as t', 's.invoice_number as doc', 'c.name as customer', 'p.name as item', 'b.name as bin', 's.be_number', 's.in_qty as qin', DB::raw('0 as qout'),
                            DB::raw('s.in_qty * COALESCE(s.unit_volume, 0) as cin'), DB::raw('0 as cout')]);
                    $pm = (new WmsPickingMaster)->getTable(); $pdt = (new WmsPickingDetail)->getTable();
                    $out = DB::table("$pdt as d")->join("$pm as m", 'm.id', '=', 'd.picking_master_id')
                        ->leftJoin((new WmsPicklistMaster)->getTable() . ' as pl', 'pl.id', '=', 'm.picklist_master_id')
                        ->leftJoin((new OutboundMaster)->getTable() . ' as o', 'o.id', '=', 'pl.outbound_master_id')
                        ->leftJoin((new Customer)->getTable() . ' as c', 'c.id', '=', 'o.customer_id')->leftJoin((new Product)->getTable() . ' as p', 'p.id', '=', 'd.item_id')->leftJoin((new Warehouse)->getTable() . ' as b', 'b.id', '=', 'd.bin_id')
                        // (2026-11-18) the CBM of what was picked: the picked lot's unit volume
                        ->leftJoin((new WmsPicklistDetail)->getTable() . ' as pld', 'pld.id', '=', 'd.picklist_detail_id')
                        ->leftJoin((new WMSstocktransaction)->getTable() . ' as st', 'st.id', '=', 'pld.stock_txn_id')
                        ->where('m.store_id', $this->wms_sid())->where('m.status', 'Complete')->whereBetween(DB::raw('DATE(m.updated_at)'), [$from, $to])
                        ->when($customerId, fn ($w) => $w->where('o.customer_id', $customerId))
                        ->get([DB::raw('DATE(m.updated_at) as d'), DB::raw("'picked out' as t"), 'm.invoice_no as doc', 'c.name as customer', 'p.name as item', 'b.name as bin', 'd.be_number', DB::raw('0 as qin'), 'd.picking_qty as qout',
                            DB::raw('0 as cin'), DB::raw('d.picking_qty * COALESCE(st.unit_volume, 0) as cout')]);
                    $rows = $in->concat($out)->sortByDesc('d')->values()
                        ->map(fn ($r) => [sys_date($r->d), ucfirst((string) $r->t), $r->doc, $r->customer, $r->item, $r->bin, $r->be_number, (float) $r->qin, (float) $r->qout,
                            round((float) $r->cin, 4), round((float) $r->cout, 4)]);
                    break;
                case 'boe':
                    $cols = ['BoE', 'Date', 'Type', 'Customer', 'Duty', 'Valid until', 'Received', 'Out', 'Balance', 'Status', 'Balance value'];
                    if ($this->wms_ready('wms_boe')) {
                        $bal = $this->wms_stockQuery()->whereNotNull('s.be_number')->groupBy('s.be_number')
                            ->get(['s.be_number', DB::raw('SUM(s.in_qty) AS qin'), DB::raw('SUM(s.out_qty) AS qout'), DB::raw('SUM((s.in_qty - s.out_qty) * COALESCE(s.price, 0)) AS val')])->keyBy('be_number');
                        $rows = DB::table('wms_boe as e')->leftJoin((new Customer)->getTable() . ' as c', 'c.id', '=', 'e.customer_id')
                            ->where('e.store_id', $this->wms_sid())->whereNull('e.deleted_at')->where('e.direction', 'IN')
                            ->when($customerId, fn ($w) => $w->where('e.customer_id', $customerId))
                            ->when($q !== '', fn ($w) => $w->where('e.boe_no', 'like', "%$q%"))
                            ->orderByDesc('e.boe_date')->get(['e.*', 'c.name as customer'])
                            ->map(function ($e) use ($bal, $today) {
                                $b = $bal->get($e->boe_no); $in = (float) ($b->qin ?? 0); $out = (float) ($b->qout ?? 0);
                                $st = $e->status === 'open' && $e->valid_until && $e->valid_until < $today ? 'Expired' : ucfirst($e->status);
                                return [$e->boe_no, sys_date($e->boe_date), self::WMS_BOE_TYPES[$e->boe_type][0] ?? $e->boe_type, $e->customer, ucfirst($e->duty_status),
                                    $e->valid_until ? sys_date($e->valid_until) : '', $in, $out, $in - $out, $st, round((float) ($b->val ?? 0), 2)];
                            });
                    }
                    break;
                case 'grn':
                    $cols = ['Date', 'GRN', 'Customer', 'ASN', 'Containers', 'BoE', 'Lines', 'Expected', 'Received', 'Damaged', 'CBM', 'Net kg', 'Gross kg', 'Status'];   // (2026-11-18) CBM / weights
                    $hs = ReceiveAsnHeader::with('customer:id,name')->where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())
                        ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])->when($customerId, fn ($w) => $w->where('customer_id', $customerId))->orderBy('created_at')->get();
                    $this->wms_loadReceipts($hs);
                    $asns = AsnHeader::whereIn('id', $hs->pluck('asn_header_id'))->pluck('doc_number', 'id');
                    $stocked = WMSstocktransaction::where('store_id', $this->wms_sid())->whereIn('receive_reference_no', $hs->pluck('id'))->distinct()->pluck('receive_reference_no')->flip();
                    $rows = $hs->map(function ($h) use ($asns, $stocked) {
                        $d = $h->subheaders->flatMap->details;
                        return [sys_date($h->created_at), $h->doc_number, optional($h->customer)->name, $asns[$h->asn_header_id] ?? '',
                            $h->subheaders->pluck('container_no')->filter()->unique()->implode(', '), $h->subheaders->pluck('be_no')->filter()->unique()->implode(', '),
                            $d->count(), (float) $d->sum('qty'), (float) $d->sum('receive_qty'), (float) $d->sum('damage_qty'),
                            round((float) $d->sum(fn ($x) => (float) $x->receive_qty * (float) $x->unit_volume), 4),
                            round((float) $d->sum(fn ($x) => (float) $x->receive_qty * (float) $x->unit_weight), 3),
                            round((float) $d->sum(fn ($x) => (float) $x->gross_weight), 3),
                            isset($stocked[$h->id]) ? 'In stock' : ((float) $d->sum('putaway_qty') > 0 ? 'Put away' : 'Awaiting put away')];
                    })->filter(fn ($r) => $q === '' || stripos(implode(' ', $r), $q) !== false)->values();
                    break;
                case 'gdn':
                    $cols = ['Date', 'Delivery', 'Customer', 'Orders', 'Vehicle', 'Driver', 'Lines', 'Qty', 'CBM', 'Status'];
                    $ds = DeliveryMaster::with('details')->where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())
                        ->whereBetween(DB::raw('DATE(created_at)'), [$from, $to])->orderBy('created_at')->get();
                    $obs = OutboundMaster::with('customer:id,name')->whereIn('id', $ds->flatMap->details->pluck('order_id'))->get(['id', 'doc_number', 'customer_id'])->keyBy('id');
                    // (2026-11-18) unit CBM of what was picked for each order + item (cartons differ per lot); item customs as fallback
                    $pickCbm = DB::table((new WmsPickingDetail)->getTable() . ' as d')
                        ->join((new WmsPickingMaster)->getTable() . ' as m', 'm.id', '=', 'd.picking_master_id')
                        ->join((new WmsPicklistMaster)->getTable() . ' as pl', 'pl.id', '=', 'm.picklist_master_id')
                        ->leftJoin((new WmsPicklistDetail)->getTable() . ' as pld', 'pld.id', '=', 'd.picklist_detail_id')
                        ->leftJoin((new WMSstocktransaction)->getTable() . ' as st', 'st.id', '=', 'pld.stock_txn_id')
                        ->where('m.store_id', $this->wms_sid())->whereIn('pl.outbound_master_id', $obs->keys()->all())->where('d.picking_qty', '>', 0)
                        ->groupBy('pl.outbound_master_id', 'd.item_id')
                        ->get(['pl.outbound_master_id as ob', 'd.item_id', DB::raw('SUM(d.picking_qty * COALESCE(st.unit_volume, 0)) AS v'), DB::raw('SUM(CASE WHEN COALESCE(st.unit_volume, 0) > 0 THEN d.picking_qty ELSE 0 END) AS q')])
                        ->mapWithKeys(fn ($r) => [$r->ob . '_' . $r->item_id => ((float) $r->q > 0 ? (float) $r->v / (float) $r->q : 0.0)]);
                    $lineCbm = fn ($x) => (float) $x->qty * (($pickCbm[$x->order_id . '_' . $x->item_id] ?? 0) ?: (float) ($this->wms_itemCustoms((int) $x->item_id)->unit_volume ?? 0));
                    $rows = $ds->map(function ($d) use ($obs, $customerId, $lineCbm) {
                        $os = $d->details->pluck('order_id')->unique()->map(fn ($i) => $obs->get($i))->filter();
                        if ($customerId && !$os->contains(fn ($o) => (int) $o->customer_id === (int) $customerId)) return null;
                        return [sys_date($d->created_at), $d->delivery_reference ?: 'DL-' . $d->id, $os->map(fn ($o) => optional($o->customer)->name)->filter()->unique()->implode(', '),
                            $os->pluck('doc_number')->implode(', '), $d->vehicle_no, $d->driver, $d->details->count(), (float) $d->details->sum('qty'),
                            round((float) $d->details->sum($lineCbm), 4),   // (2026-11-18) qty x the picked lots' unit CBM
                            (int) $d->status === 2 ? 'Delivered' : 'Loading'];
                    })->filter()->filter(fn ($r) => $q === '' || stripos(implode(' ', $r), $q) !== false)->values();
                    break;
                case 'cbm':
                    // (2026-11-18) the volume picture storage is billed on (wms_billingLots: lots in, picks out, by date)
                    $cols = ['Date', 'CBM in', 'CBM out', 'CBM on hand', 'CBM-days (cumulative)'];
                    $custIds = $customerId ? [(int) $customerId]
                        : DB::table((new WMSstocktransaction)->getTable())->where('store_id', $this->wms_sid())->distinct()->pluck('customer_id')->filter()->map(fn ($v) => (int) $v)->all();
                    $days = [];
                    for ($dd = Carbon::parse($from); $dd->toDateString() <= $to; $dd->addDay()) $days[$dd->toDateString()] = ['in' => 0.0, 'out' => 0.0, 'oh' => 0.0];
                    $noVol = 0;
                    foreach ($custIds as $cid) {
                        foreach ($this->wms_billingLots($cid) as $r) {
                            if ($r->cbm <= 0) { $noVol++; continue; }
                            foreach ($days as $d => &$v) {
                                if ($r->in === $d) $v['in'] += $r->qty * $r->cbm;
                                $out = 0.0;
                                foreach ($r->outs as [$od, $oq]) { if ($od <= $d) $out += $oq; if ($od === $d) $v['out'] += $oq * $r->cbm; }
                                if ($d >= $r->in) $v['oh'] += max(0, $r->qty - $out) * $r->cbm;
                            }
                            unset($v);
                        }
                    }
                    $cum = 0.0;
                    $rows = collect($days)->map(function ($v, $d) use (&$cum) {
                        $cum += $v['oh'];
                        return [sys_date($d), round($v['in'], 4), round($v['out'], 4), round($v['oh'], 4), round($cum, 4)];
                    })->values();
                    if ($noVol) session()->now('error', "$noVol stock lot(s) have no unit CBM and are left out — fill unit volume on the receipt or in Item customs.");
                    break;
                case 'expiry':
                    $cols = ['Customer', 'Item', 'Batch', 'Expiry', 'Days left', 'Bin', 'On hand'];
                    $rows = $base()->whereNotNull('s.expiry')->groupBy('c.name', 'p.name', 's.batch', 's.expiry', 'b.name')
                        ->havingRaw('SUM(s.in_qty) - SUM(s.out_qty) > 0')->orderBy('s.expiry')
                        ->get(['c.name as customer', 'p.name as item', 's.batch', 's.expiry', 'b.name as bin', DB::raw('SUM(s.in_qty) - SUM(s.out_qty) AS onhand')])
                        ->map(fn ($r) => [$r->customer, $r->item, $r->batch, sys_date($r->expiry), (int) Carbon::parse($today)->c2DiffInDays(Carbon::parse($r->expiry), false), $r->bin, (float) $r->onhand]);
                    break;
            }
        } catch (\Throwable $e) {
            Log::error("WMS report [$type]: " . $e->getMessage());
            session()->now('error', 'The report could not be built: ' . $e->getMessage());
            $rows = collect();
        }
        $customers = Customer::store()->orderBy('name')->get(['id', 'name']);
        if ($request->boolean('print')) {
            $cname = $customerId ? optional($customers->firstWhere('id', (int) $customerId))->name : 'All customers';
            return view('wms.print-report', ['store' => $this->wms_store(), 'title' => $types[$type], 'docNo' => null, 'cols' => $cols, 'rows' => $rows,
                'landscape' => count($cols) > 7, 'signs' => ['Prepared by', 'Approved by'],
                'info' => ['Customer' => $cname, 'Period' => in_array($type, ['movement', 'grn', 'gdn', 'cbm']) ? sys_date($from) . ' – ' . sys_date($to) : 'As of ' . sys_date(now()),
                    'Filter' => $q ?: '', 'Lines' => $rows->count()]]);
        }
        return view('wms.report', compact('type', 'types', 'rows', 'cols', 'from', 'to', 'customerId', 'q', 'customers') + ['dec' => $this->wms_dec()]);
    }

    // ---------------- Customs settings ----------------
    public function wms_customsSettings()
    {
        return view('wms.customs-settings', ['s' => $this->wms_settings(), 'ready' => $this->wms_ready('wms_customs_settings')]);
    }

    public function wms_customsSettingsSave(Request $request)
    {
        $v = $request->validate([
            'regime' => 'required|in:' . implode(',', array_keys(self::WMS_REGIMES)),
            'zone_name' => 'nullable|string|max:120', 'facility_code' => 'nullable|string|max:60', 'importer_code' => 'nullable|string|max:60',
            'agent_code' => 'nullable|string|max:60', 'boe_validity_days' => 'nullable|integer|min:0|max:3650', 'alert_days' => 'nullable|integer|min:0|max:365',
        ]);
        DB::table('wms_customs_settings')->updateOrInsert(['store_id' => $this->wms_sid()], $v + [
            'boe_validity_days' => (int) ($v['boe_validity_days'] ?? 0), 'alert_days' => (int) ($v['alert_days'] ?? 30),
            'require_boe_on_receipt' => $request->boolean('require_boe_on_receipt') ? 1 : 0, 'require_boe_on_dispatch' => $request->boolean('require_boe_on_dispatch') ? 1 : 0,
            'updated_by' => Auth::id(), 'updated_at' => now(), 'created_at' => now(),
        ]);
        return redirect()->route('wms.customs.settings')->with('success', 'Customs setup saved.');
    }

    // ---------------- Bill of Entry ----------------
    public function wms_boeIndex(Request $request)
    {
        $today = now()->toDateString();
        $rows = collect();
        if ($this->wms_ready('wms_boe')) {
            $bal = $this->wms_stockQuery()->whereNotNull('s.be_number')->groupBy('s.be_number')
                ->get(['s.be_number', DB::raw('SUM(s.in_qty) AS qin'), DB::raw('SUM(s.out_qty) AS qout')])->keyBy('be_number');
            $rows = DB::table('wms_boe as e')->leftJoin((new Customer)->getTable() . ' as c', 'c.id', '=', 'e.customer_id')
                ->where('e.store_id', $this->wms_sid())->whereNull('e.deleted_at')
                ->when($request->status, fn ($w) => $request->status === 'expired'
                    ? $w->where('e.status', 'open')->whereNotNull('e.valid_until')->where('e.valid_until', '<', $today)
                    : $w->where('e.status', $request->status))
                ->when($request->q, fn ($w) => $w->where('e.boe_no', 'like', '%' . $request->q . '%'))
                ->orderByDesc('e.boe_date')->orderByDesc('e.id')->limit(500)->get(['e.*', 'c.name as customer'])
                ->each(function ($e) use ($bal, $today) {
                    $b = $bal->get($e->boe_no);
                    $e->qin = (float) ($b->qin ?? 0); $e->qout = (float) ($b->qout ?? 0); $e->balance = $e->qin - $e->qout;
                    $e->expired = $e->status === 'open' && $e->valid_until && $e->valid_until < $today;
                    $e->days_left = $e->valid_until ? (int) Carbon::parse($today)->c2DiffInDays(Carbon::parse($e->valid_until), false) : null;
                });
        }
        $unregistered = collect();
        if ($this->wms_ready('wms_boe')) {
            $known = DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')->pluck('boe_no')->map(fn ($v) => (string) $v)->all();
            $unregistered = $this->wms_stockQuery()->whereNotNull('s.be_number')->where('s.be_number', '!=', '')
                ->groupBy('s.be_number')->get(['s.be_number', DB::raw('SUM(s.in_qty) - SUM(s.out_qty) AS bal')])
                ->reject(fn ($r) => in_array((string) $r->be_number, $known, true))->values();
        }
        return view('wms.boe-index', ['unregistered' => $unregistered, 'rows' => $rows, 'settings' => $this->wms_settings(), 'ready' => $this->wms_ready('wms_boe'), 'types' => self::WMS_BOE_TYPES, 'dec' => $this->wms_dec()]);
    }

    public function wms_boeForm($id = null)
    {
        $boe = $id ? DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')->where('id', $id)->first() : null;
        abort_if($id && !$boe, 404);
        if (!$boe && request('boe_no')) $boe = (object) $this->wms_boeFromStock((string) request('boe_no'));
        $set = $this->wms_settings();
        return view('wms.boe-form', [
            'boe' => $boe, 'settings' => $set, 'types' => self::WMS_BOE_TYPES,
            'customers' => Customer::store()->orderBy('name')->get(['id', 'name']),
            'asns' => AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())->latest()->limit(300)->get(['id', 'doc_number', 'customer_id']),
            'inBoes' => DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')->where('direction', 'IN')->where('status', 'open')->orderByDesc('boe_date')->get(['id', 'boe_no']),
        ]);
    }

    public function wms_boeSave(Request $request, $id = null)
    {
        $v = $request->validate([
            'boe_no' => 'required|string|max:60', 'boe_date' => 'required|date', 'boe_type' => 'required|in:' . implode(',', array_keys(self::WMS_BOE_TYPES)),
            'customer_id' => 'nullable|integer', 'asn_header_id' => 'nullable|integer', 'related_boe_id' => 'nullable|integer', 'port_code' => 'nullable|string|max:60',
            'customs_value' => 'nullable|numeric|min:0', 'currency' => 'nullable|string|max:10', 'duty_amount' => 'nullable|numeric|min:0', 'vat_amount' => 'nullable|numeric|min:0',
            'duty_status' => 'required|in:paid,suspended,exempt,guaranteed', 'valid_until' => 'nullable|date', 'declared_packages' => 'nullable|integer|min:0',
            'declared_gross_kg' => 'nullable|numeric|min:0', 'mirsal_ref' => 'nullable|string|max:80', 'mirsal_status' => 'required|in:draft,exported,submitted,approved,rejected',
            'status' => 'required|in:open,closed,cancelled', 'remarks' => 'nullable|string|max:500',
        ]);
        $set = $this->wms_settings();
        $v['direction'] = self::WMS_BOE_TYPES[$v['boe_type']][1];
        if (empty($v['valid_until']) && $v['direction'] === 'IN' && (int) $set->boe_validity_days > 0) {
            $v['valid_until'] = Carbon::parse($v['boe_date'])->addDays((int) $set->boe_validity_days)->toDateString();
        }
        foreach (['customs_value', 'duty_amount', 'vat_amount'] as $k) $v[$k] = (float) ($v[$k] ?? 0);
        $dupe = DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')->where('boe_no', $v['boe_no'])->where('boe_type', $v['boe_type'])
            ->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
        if ($dupe) return back()->withInput()->with('error', "BoE {$v['boe_no']} ({$v['boe_type']}) is already registered.");
        try {
            if ($id) {
                $n = DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')->where('id', $id)->update($v + ['updated_at' => now()]);
                abort_if(!$n && !DB::table('wms_boe')->where('store_id', $this->wms_sid())->where('id', $id)->exists(), 404);
            } else {
                $id = DB::table('wms_boe')->insertGetId($v + ['store_id' => $this->wms_sid(), 'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
            }
            // an OUT declaration that fully clears its IN BoE closes it
            if ($v['direction'] === 'OUT' && !empty($v['related_boe_id'])) {
                $in = DB::table('wms_boe')->where('store_id', $this->wms_sid())->where('id', $v['related_boe_id'])->first();
                if ($in) {
                    $b = $this->wms_stockQuery()->where('s.be_number', $in->boe_no)->selectRaw('COALESCE(SUM(s.in_qty),0) - COALESCE(SUM(s.out_qty),0) AS bal')->value('bal');
                    if ((float) $b <= 0.0005) DB::table('wms_boe')->where('id', $in->id)->update(['status' => 'closed', 'updated_at' => now()]);
                }
            }
        } catch (\Throwable $e) {
            Log::error('WMS BoE save: ' . $e->getMessage());
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect()->route('wms.boe.show', $id)->with('success', 'Bill of Entry saved.');
    }

    public function wms_boeShow($id)
    {
        $boe = DB::table('wms_boe as e')->leftJoin((new Customer)->getTable() . ' as c', 'c.id', '=', 'e.customer_id')
            ->where('e.store_id', $this->wms_sid())->whereNull('e.deleted_at')->where('e.id', $id)->first(['e.*', 'c.name as customer']);
        abort_unless($boe, 404);
        $lines = $this->wms_boeLines($boe);
        $related = DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('related_boe_id', $boe->id)->orWhere('id', $boe->related_boe_id ?: 0))->get();
        return view('wms.boe-show', ['boe' => $boe, 'lines' => $lines, 'related' => $related, 'types' => self::WMS_BOE_TYPES, 'settings' => $this->wms_settings(), 'dec' => $this->wms_dec()]);
    }

    /** Goods under a BoE, per item / batch / COO, with customs data for the declaration. */
    private function wms_boeLines($boe)
    {
        $rows = $this->wms_stockQuery()->leftJoin((new Product)->getTable() . ' as p', 'p.id', '=', 's.item_id')->leftJoin((new Unit)->getTable() . ' as u', 'u.id', '=', 's.unit')
            ->where('s.be_number', $boe->boe_no)
            ->groupBy('s.item_id', 'p.name', 's.batch', 's.coo', 'u.name')
            ->get(['s.item_id', 'p.name as item', 's.batch', 's.coo', 'u.name as unit', DB::raw('SUM(s.in_qty) AS qin'), DB::raw('SUM(s.out_qty) AS qout'),
                DB::raw('MAX(s.price) AS price'), DB::raw('MAX(s.currency) AS currency'), DB::raw('MAX(s.unit_weight) AS unit_weight')]);
        return $rows->map(function ($r) {
            $ic = $this->wms_itemCustoms((int) $r->item_id);
            $r->hs_code = $ic->hs_code ?? null;
            $r->coo = $r->coo ?: ($ic->coo ?? null);
            $r->unit_weight = (float) ($r->unit_weight ?: ($ic->unit_weight ?? 0));
            $r->desc = $ic->customs_desc ?? $r->item;
            $r->balance = (float) $r->qin - (float) $r->qout;
            return $r;
        });
    }

    /** e-Mirsal: declaration lines as CSV for the clearing agent to upload; marks the BoE "exported". */
    public function wms_boeMirsalExport($id)
    {
        $boe = DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')->where('id', $id)->first();
        abort_unless($boe, 404);
        $set = $this->wms_settings();
        $lines = $this->wms_boeLines($boe);
        $missing = $lines->filter(fn ($l) => !$l->hs_code || !$l->coo)->pluck('item')->unique()->values();
        $out = fopen('php://temp', 'w+');
        fputcsv($out, ['Declaration', $boe->boe_no, 'Type', self::WMS_BOE_TYPES[$boe->boe_type][0] ?? $boe->boe_type, 'Date', $boe->boe_date,
            'Regime', self::WMS_REGIMES[$set->regime] ?? $set->regime, 'Facility', $set->facility_code, 'Importer', $set->importer_code, 'Agent', $set->agent_code]);
        fputcsv($out, []);
        fputcsv($out, ['Line', 'HS code', 'Goods description', 'Origin (COO)', 'Quantity', 'Unit', 'Net weight kg', 'Gross weight kg', 'Unit value', 'Value', 'Currency', 'Batch']);
        $qtyCol = $boe->direction === 'OUT' ? 'qout' : 'qin';
        foreach ($lines->values() as $i => $l) {
            $qty = (float) $l->{$qtyCol}; $wt = round($qty * $l->unit_weight, 3);
            fputcsv($out, [$i + 1, $l->hs_code, $l->desc, $l->coo, $qty, $l->unit, $wt, $wt, (float) $l->price, round($qty * (float) $l->price, 3), $l->currency, $l->batch]);
        }
        rewind($out); $csv = stream_get_contents($out); fclose($out);
        if ($boe->mirsal_status === 'draft') DB::table('wms_boe')->where('id', $boe->id)->update(['mirsal_status' => 'exported', 'updated_at' => now()]);
        if ($missing->count()) Log::error('WMS Mirsal export ' . $boe->boe_no . ': lines without HS code / COO: ' . $missing->implode(', '));
        return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Mirsal_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $boe->boe_no) . '.csv"']);
    }

    // ---------------- Item customs data ----------------
    public function wms_itemCustomsIndex(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $items = Product::where('products.store_id', $this->wms_sid())->whereNull('products.deleted_at')
            ->when($q !== '', fn ($w) => $w->where('products.name', 'like', "%$q%"))
            ->when($this->wms_ready('wms_item_customs'), fn ($w) => $w->leftJoin('wms_item_customs as ic', fn ($j) => $j->on('ic.product_id', '=', 'products.id')->where('ic.store_id', $this->wms_sid()))
                ->addSelect(['ic.hs_code', 'ic.coo', 'ic.unit_weight', 'ic.unit_volume', 'ic.customs_desc']))
            ->addSelect(['products.id', 'products.name'])
            ->when($request->missing, fn ($w) => $w->where(fn ($x) => $x->whereNull('ic.hs_code')->orWhere('ic.hs_code', '')))
            ->orderBy('products.name')->paginate(50)->withQueryString();
        return view('wms.item-customs', ['items' => $items, 'q' => $q, 'ready' => $this->wms_ready('wms_item_customs')]);
    }

    public function wms_itemCustomsSave(Request $request)
    {
        $request->validate(['items' => 'required|array', 'items.*.hs_code' => 'nullable|string|max:20', 'items.*.coo' => 'nullable|string|max:60',
            'items.*.unit_weight' => 'nullable|numeric|min:0', 'items.*.unit_volume' => 'nullable|numeric|min:0', 'items.*.customs_desc' => 'nullable|string|max:255']);
        $ids = Product::where('store_id', $this->wms_sid())->whereIn('id', array_keys($request->items))->pluck('id')->all();
        foreach ($ids as $pid) {
            $r = $request->items[$pid];
            DB::table('wms_item_customs')->updateOrInsert(['store_id' => $this->wms_sid(), 'product_id' => $pid], [
                'hs_code' => $r['hs_code'] ?? null, 'coo' => isset($r['coo']) ? strtoupper(trim($r['coo'])) : null,
                'unit_weight' => ($r['unit_weight'] ?? '') === '' ? null : $r['unit_weight'], 'unit_volume' => ($r['unit_volume'] ?? '') === '' ? null : $r['unit_volume'],
                'customs_desc' => $r['customs_desc'] ?? null, 'updated_by' => Auth::id(), 'updated_at' => now(), 'created_at' => now(),
            ]);
        }
        return back()->with('success', count($ids) . ' item(s) saved.');
    }


    // ---------------- Receipt edit (2026-11-12) ----------------
    // A receipt can be corrected until it is confirmed to stock (put-away details → confirm).
    // Quantities already put away are fixed: a line can't go below them and can't be removed.
    private function wms_receiptLocked(ReceiveAsnHeader $h): ?string
    {
        if ((int) $h->status === 2) return 'This receipt is already confirmed to stock, so it can no longer be changed.';
        $hasStock = WMSstocktransaction::where('store_id', $this->wms_sid())->where('receive_reference_no', $h->id)->exists();
        return $hasStock ? 'Stock has already been posted from this receipt, so it can no longer be changed.' : null;
    }

    public function receive_edit($id)
    {
        $header = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())
            ->with(['customer'])->findOrFail($id);
        $this->wms_loadReceipts($header);
        $put = ReceivePutawayDetail::where((new ReceivePutawayDetail)->qualifyColumn('store_id'), $this->wms_sid())
            ->whereIn('receive_asn_detail_id', $header->subheaders->flatMap->details->pluck('id'))
            ->groupBy('receive_asn_detail_id')->selectRaw('receive_asn_detail_id, SUM(qty) q')->pluck('q', 'receive_asn_detail_id');
        $unitIds = $header->subheaders->flatMap->details->pluck('item_id')->unique();
        $unitsByItem = ProductDetail::whereIn('product_id', $unitIds)->join('units', 'units.id', '=', 'product_detail.unit')
            ->get(['product_detail.product_id', 'units.id', 'units.name'])->groupBy('product_id')
            ->map(fn ($g) => $g->map(fn ($u) => ['id' => $u->id, 'name' => $u->name])->unique('id')->values());
        return view('wms.receive-edit', [
            'header' => $header, 'put' => $put, 'unitsByItem' => $unitsByItem, 'locked' => $this->wms_receiptLocked($header),
            'products' => Product::where((new Product)->qualifyColumn('store_id'), $this->wms_sid())->orderBy('name')->get(['id', 'name']),
            'bins' => Warehouse::where('store_id', $this->wms_sid())->where('type', 'Bin')->with('parent')->orderBy('name')->get(),
            'containerTypes' => ContainerMaster::store()->get(),
        ]);
    }

    public function receive_update(Request $request, $id)
    {
        $request->validate([
            'lines' => 'array', 'lines.*.receive_qty' => 'nullable|numeric|min:0', 'lines.*.damage_qty' => 'nullable|numeric|min:0',
            'new_lines' => 'array', 'new_lines.*.receive_qty' => 'nullable|numeric|min:0', 'new_lines.*.damage_qty' => 'nullable|numeric|min:0',
            'remove' => 'array',
        ]);
        $sid = $this->wms_sid();
        DB::beginTransaction();
        try {
            $header = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $sid)->whereKey($id)->lockForUpdate()->firstOrFail();
            if ($why = $this->wms_receiptLocked($header)) throw new \Exception($why);

            $header->update(['reference_no' => $request->reference_no, 'our_reference' => $request->our_reference]);

            $nl = $request->input('new_lines', []);
            $this->wms_fillMeasures($nl, (int) $header->customer_id, 'Added line');
            $request->merge(['new_lines' => $nl]);

            $subs = ReceiveAsnSubheader::where('receive_asn_header_id', $header->id)->get()->keyBy('id');
            foreach ((array) $request->input('subs', []) as $sId => $sd) {
                if (!$subs->has($sId)) continue;
                $subs[$sId]->update([
                    'vessel_name' => $sd['vessel_name'] ?? null, 'voyage' => $sd['voyage'] ?? null, 'hbl_no' => $sd['hbl_no'] ?? null, 'mbl_no' => $sd['mbl_no'] ?? null,
                    'be_no' => $sd['be_no'] ?? null, 'be_date' => !empty($sd['be_date']) ? Carbon::parse($sd['be_date'])->toDateString() : null,
                    'container_type_id' => $sd['container_type_id'] ?? null, 'container_no' => $sd['container_no'] ?? null, 'seal' => $sd['seal'] ?? null,
                ]);
            }

            $details = ReceiveAsnDetail::whereIn('receive_asn_subheader_id', $subs->keys())->lockForUpdate()->get()->keyBy('id');
            $put = ReceivePutawayDetail::whereIn('receive_asn_detail_id', $details->keys())
                ->groupBy('receive_asn_detail_id')->selectRaw('receive_asn_detail_id, SUM(qty) q')->pluck('q', 'receive_asn_detail_id');
            $name = fn ($d) => optional($d->product)->name ?? ('item #' . $d->item_id);
            $attrs = fn (array $r) => [
                'unit' => ($r['unit'] ?? '') !== '' ? $r['unit'] : null, 'coo' => $r['coo'] ?? null, 'batch' => $r['batch'] ?? null,
                'expiry' => !empty($r['expiry']) ? Carbon::parse($r['expiry'])->toDateString() : null, 'pallet_id' => $r['pallet_id'] ?? null,
                'unit_weight' => ($r['unit_weight'] ?? '') !== '' ? $r['unit_weight'] : null, 'damage_remarks' => $r['damage_remarks'] ?? null,
                'unit_volume' => ($r['unit_volume'] ?? '') !== '' ? $r['unit_volume'] : null,
                'bin_id' => ($r['bin_id'] ?? '') !== '' ? $r['bin_id'] : null,
            ];

            // removals
            $remove = array_map('intval', (array) $request->input('remove', []));
            foreach ($remove as $rid) {
                $d = $details->get($rid);
                if (!$d) continue;
                if ((float) ($put[$rid] ?? 0) > 0) throw new \Exception('Line ' . $name($d) . ' has stock put away and cannot be removed.');
                $d->delete();
                $details->forget($rid);
            }

            // changed lines: same measure rule (item taken from the saved line)
            $chk = [];
            foreach ((array) $request->input('lines', []) as $did => $r) {
                $d0 = $details->get((int) $did);
                if ($d0) $chk[$did] = $r + ['item_id' => $d0->item_id, 'unit_volume' => $r['unit_volume'] ?? $d0->unit_volume];
            }
            $this->wms_fillMeasures($chk, (int) $header->customer_id, 'Receipt line');
            foreach ($chk as $did => $r) {
                $d = $details->get((int) $did);
                if (!$d) continue;
                $rq = (float) ($r['receive_qty'] ?? 0); $dq = (float) ($r['damage_qty'] ?? 0); $p = (float) ($put[$d->id] ?? 0);
                if ($rq < $p) throw new \Exception('Line ' . $name($d) . ": received can't be less than the {$p} already put away.");
                if ($rq <= 0 && $dq <= 0) throw new \Exception('Line ' . $name($d) . ' needs a received or damaged quantity — remove the line instead.');
                ReceiveAsnDetail::whereKey($d->id)->update($attrs($r) + [
                    'receive_qty' => $rq, 'damage_qty' => $dq, 'damage_flag' => $dq > 0 ? 'Yes' : 'No',
                    'excess_flag' => $rq > (float) $d->qty && (float) $d->qty > 0 ? 'Yes' : 'No',
                    'putaway_qty' => $p, 'balance_qty' => $rq - $p,
                ]);
            }

            // added lines
            foreach ((array) $request->input('new_lines', []) as $r) {
                if (empty($r['item_id'])) continue;
                $sub = $subs->get((int) ($r['sub_id'] ?? 0));
                if (!$sub) throw new \Exception('Pick the container for each added line.');
                $rq = (float) ($r['receive_qty'] ?? 0); $dq = (float) ($r['damage_qty'] ?? 0);
                if ($rq <= 0 && $dq <= 0) throw new \Exception('Each added line needs a received or damaged quantity.');
                ReceiveAsnDetail::create($attrs($r) + [
                    'receive_asn_subheader_id' => $sub->id, 'header_id' => $header->asn_header_id, 'subheader_id' => $sub->asn_subheader_id,
                    'asn_subheader_detail_id' => null, 'item_id' => (int) $r['item_id'], 'qty' => 0,
                    'receive_qty' => $rq, 'damage_qty' => $dq, 'damage_flag' => $dq > 0 ? 'Yes' : 'No', 'excess_flag' => 'Yes',
                    'description' => $r['description'] ?? null, 'putaway_qty' => 0, 'balance_qty' => $rq,
                    'store_id' => $sid, 'user_id' => Auth::id(),
                ]);
            }

            if (!ReceiveAsnDetail::whereIn('receive_asn_subheader_id', $subs->keys())->exists()) {
                throw new \Exception('A receipt needs at least one line.');
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WMS receipt edit: ' . $e->getMessage());
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect()->route('putaway.details', $id)->with('success', 'Receipt updated.');
    }


    // ---------------- Customer-owned stock (2026-11-12) ----------------
    // Every stock row (lot) belongs to one customer (customer_id), set at put-away confirm and
    // carried by bin shifts. Outbound, picklist and picking only ever see the outbound customer's lots.
    private function wms_lots(int $customerId)
    {
        return WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())
            ->where('customer_id', $customerId);
    }

    private function wms_lotAttrs($q, $d)
    {
        return $q->when($d->coo, fn ($x) => $x->where('coo', $d->coo))
            ->when($d->be_number, fn ($x) => $x->where('be_number', $d->be_number))
            ->when($d->serial_barcode, fn ($x) => $x->where('serial_barcode', $d->serial_barcode))
            ->when($d->batch, fn ($x) => $x->where('batch', $d->batch))
            ->when($d->expiry, fn ($x) => $x->where('expiry', $d->expiry))
            ->when($d->pallet_id, fn ($x) => $x->where('pallet_id', $d->pallet_id));
    }

    private function wms_outboundCustomer($outboundDetail): int
    {
        $fk = (new OutboundMaster)->details()->getForeignKeyName();
        $cid = (int) OutboundMaster::whereKey($outboundDetail->$fk)->value('customer_id');
        if (!$cid) throw new \Exception('The outbound has no customer.');
        return $cid;
    }

    /** Available qty of the customer's lots matching an outbound line. */
    private function wms_customerAvailable(int $customerId, $d): float
    {
        return (float) $this->wms_lotAttrs($this->wms_lots($customerId)->where('item_id', $d->item_id), $d)
            ->selectRaw('COALESCE(SUM(in_qty - out_qty - booked_qty), 0) AS a')->value('a');
    }


    // ---------------- Bin shift on lots (2026-11-12) ----------------
    /** Move $qty of a customer's item from one bin to another: FIFO over its lots; each moved part becomes a new lot in the target bin with the same owner and attributes. */
    private function wms_binShiftMove($master, int $customerId, int $fromBin, int $toBin, int $productId, $batch, $expiry, float $qty, $groupNo, $date): void
    {
        if ($qty <= 0) return;
        $lots = $this->wms_lots($customerId)->where('item_id', $productId)->where('bin_id', $fromBin)
            ->when($batch, fn ($q) => $q->where('batch', $batch))
            ->when($expiry, fn ($q) => $q->whereDate('expiry', $expiry))
            ->whereRaw('in_qty - out_qty - booked_qty > 0')
            ->orderBy('in_date')->orderBy('id')->lockForUpdate()->get();
        $left = $qty;
        foreach ($lots as $lot) {
            if ($left <= 0.0005) break;
            $take = min($left, (float) $lot->in_qty - (float) $lot->out_qty - (float) $lot->booked_qty);
            WMSstocktransaction::whereKey($lot->id)->update(['out_qty' => DB::raw('out_qty + ' . (float) $take)]);
            $copy = collect($lot->getAttributes())->except(['id', 'created_at', 'updated_at', 'deleted_at', 'available_qty'])->all();
            $copy = array_merge($copy, [
                'group_no' => $groupNo, 'bin_id' => $toBin, 'warehouse_id' => optional(Warehouse::find($toBin))->parent_id,
                'in_qty' => $take, 'out_qty' => 0, 'booked_qty' => 0, 'transaction_id' => $master->id, 'transaction_type' => 'BinShift',
                'invoice_number' => $master->invoice_no, 'description' => 'Moved from bin ' . optional(Warehouse::find($fromBin))->name,
                'user_id' => Auth::id(), 'source_lot_id' => $lot->id, 'customer_id' => $customerId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (!Schema::hasColumn($lot->getTable(), 'warehouse_id')) unset($copy['warehouse_id']);
            foreach (['converted_in_qty', 'converted_out_qty'] as $c) if (array_key_exists($c, $copy)) $copy[$c] = null;
            DB::table($lot->getTable())->insert($copy);
            $left -= $take;
        }
        if ($left > 0.0005) {
            $name = optional(Product::find($productId))->name ?? 'item #' . $productId;
            throw new \Exception("Not enough free stock of {$name} for this customer in the from-bin (short by " . round($left, 3) . ').');
        }
    }

    /** Undo a bin shift's moves (for an edit). Blocked once anything moved has been reserved or picked. */
    private function wms_binShiftReverse(int $masterId): void
    {
        $rows = WMSstocktransaction::where((new WMSstocktransaction)->qualifyColumn('store_id'), $this->wms_sid())
            ->where('transaction_type', 'BinShift')->where('transaction_id', $masterId)->lockForUpdate()->get();
        foreach ($rows as $r) {
            if ((float) $r->in_qty > 0 && ((float) $r->out_qty > 0 || (float) $r->booked_qty > 0)) {
                throw new \Exception('Goods moved by this bin shift are already on a picklist or picked, so it can no longer be changed.');
            }
        }
        foreach ($rows as $r) {
            if ((float) $r->in_qty > 0 && $r->source_lot_id) {
                WMSstocktransaction::whereKey($r->source_lot_id)->update(['out_qty' => DB::raw('out_qty - ' . (float) $r->in_qty)]);
            }
            WMSstocktransaction::whereKey($r->id)->delete();
        }
    }


    /** Pick plan of a picklist: one row per reserved lot, with warehouse / bin and what has been picked. */
    private function wms_pickPlan($picklist)
    {
        $rows = WmsPicklistDetail::where('picklist_master_id', $picklist->id)->with('item')->orderBy('id')->get();
        $bins = Warehouse::whereIn('id', $rows->pluck('bin_id')->filter()->unique())->with('parent')->get()->keyBy('id');
        $picked = WmsPickingDetail::whereIn('picklist_detail_id', $rows->pluck('id'))
            ->get(['picklist_detail_id', 'picking_qty'])->groupBy('picklist_detail_id')->map(fn ($g) => (float) $g->sum('picking_qty'));
        return $rows->map(function ($r) use ($bins, $picked) {
            $b = $bins->get($r->bin_id);
            return (object) [
                'item' => optional($r->item)->name ?? ('Item #' . $r->item_id), 'warehouse' => optional(optional($b)->parent)->name,
                'bin' => optional($b)->name ?? ('#' . $r->bin_id), 'coo' => $r->coo, 'be_number' => $r->be_number, 'batch' => $r->batch,
                'expiry' => $r->expiry, 'pallet' => $r->pallet_id, 'serial' => $r->serial_barcode,
                'qty' => (float) $r->qty, 'picked' => $picked[$r->id] ?? null,
            ];
        })->sortBy(fn ($r) => ($r->warehouse ?? '') . '|' . $r->bin)->values();
    }


    // ---------------- Packing / delivery quantities (2026-11-12) ----------------
    /** Packing masters of an outbound order (via picking → picklist). */
    private function wms_orderPackingIds(int $orderId)
    {
        $pl = WmsPicklistMaster::where((new WmsPicklistMaster)->qualifyColumn('store_id'), $this->wms_sid())->where('outbound_master_id', $orderId)->pluck('id');
        $pk = WmsPickingMaster::whereIn('picklist_master_id', $pl)->pluck('id');
        return WmsPackingMaster::whereIn('picking_master_id', $pk)->pluck('id');
    }

    private function wms_deliveredQty(int $orderId, string $type, $ref, ?int $exceptDelivery): float
    {
        $col = ['carton' => 'carton_barcode', 'item' => 'item_id', 'pallet' => 'pallet_id'][$type] ?? null;
        if (!$col) return 0;
        return (float) DeliveryDetail::where((new DeliveryDetail)->qualifyColumn('store_id'), $this->wms_sid())
            ->where('order_id', $orderId)->where('type', $type)->where($col, $ref)
            ->when($exceptDelivery, fn ($q) => $q->where('delivery_master_id', '!=', $exceptDelivery))->sum('qty');
    }

    /** Null when the lines are deliverable, otherwise the reason. */
    private function wms_deliveryCheck(array $lines, ?int $exceptDelivery): ?string
    {
        $want = [];
        foreach ($lines as $l) {
            $type = strtolower((string) ($l['type'] ?? '')); $order = (int) ($l['order_id'] ?? 0); $qty = (float) ($l['qty'] ?? 0);
            if (!in_array($type, ['carton', 'item', 'pallet'])) return 'Each delivery line needs a type (pallet, carton or item).';
            if ($qty <= 0) return 'Each delivery line needs a quantity.';
            $ref = $type === 'carton' ? ($l['carton_barcode'] ?? null) : ($type === 'item' ? ($l['item_id'] ?? null) : ($l['pallet_id'] ?? null));
            if ($ref === null || $ref === '') return 'Each delivery line needs its pallet, carton or item.';
            $k = "$order|$type|$ref";
            $want[$k] = ['order' => $order, 'type' => $type, 'ref' => (string) $ref, 'qty' => ($want[$k]['qty'] ?? 0) + $qty];
        }
        $avail = $this->wms_orderAvail(array_unique(array_column($want, 'order')), null, $exceptDelivery);
        foreach ($want as $w) {
            $a = $avail[$w['order']] ?? null;
            if (!$a) return 'Order #' . $w['order'] . ' was not found.';
            $doc = $a['doc'];
            if ($w['type'] === 'pallet') {
                if (!isset($a['pallets'][(int) $w['ref']])) return "Pallet is not available for order {$doc} — it holds none of its goods or is already on a delivery.";
                if ($w['qty'] > 1) return "Pallet {$a['pallets'][(int) $w['ref']]} goes out once (qty 1).";
                continue;
            }
            $left = (float) ($w['type'] === 'carton' ? ($a['cartons'][$w['ref']] ?? 0) : ($a['items'][(int) $w['ref']] ?? 0));
            $label = $w['type'] === 'carton' ? "carton {$w['ref']}" : ((optional(Product::find($w['ref']))->name ?? 'item') . ' (loose)');
            if ($w['qty'] > $left + 0.0005) {
                return "Order {$doc}: {$label} has " . $this->wms_q(max(0, $left)) . " left to deliver (goods on a pallet go out with the pallet), not " . $this->wms_q($w['qty']) . '.';
            }
        }
        return null;
    }

    /** Palletization lines may only use what is packed / picked and not yet on another pallet or delivery. */
    private function wms_palletCheck(array $lines, ?int $exceptPallet): ?string
    {
        $want = [];
        foreach ($lines as $l) {
            $type = strtolower((string) ($l['type'] ?? '')); $order = (int) ($l['ob_reference_id'] ?? 0); $qty = (float) ($l['qty'] ?? 0);
            $ref = $type === 'carton' ? ($l['cartoon_barcode'] ?? null) : ($l['product_id'] ?? null);
            if ($ref === null || $ref === '') return 'Each pallet line needs its carton or item.';
            $k = "$order|$type|$ref";
            $want[$k] = ['order' => $order, 'type' => $type, 'ref' => (string) $ref, 'qty' => ($want[$k]['qty'] ?? 0) + $qty];
        }
        $avail = $this->wms_orderAvail(array_unique(array_column($want, 'order')), $exceptPallet, null);
        foreach ($want as $w) {
            $a = $avail[$w['order']] ?? null;
            if (!$a) return 'Order #' . $w['order'] . ' was not found.';
            $left = (float) ($w['type'] === 'carton' ? ($a['cartons'][$w['ref']] ?? 0) : ($a['items'][(int) $w['ref']] ?? 0));
            if ($w['qty'] > $left + 0.0005) {
                $label = $w['type'] === 'carton' ? "carton {$w['ref']}" : ((optional(Product::find($w['ref']))->name ?? 'item') . ' (loose)');
                return "Order {$a['doc']}: {$label} has " . $this->wms_q(max(0, $left)) . ' available (packed / picked, not on another pallet or delivery), not ' . $this->wms_q($w['qty']) . '.';
            }
        }
        return null;
    }

    public function packing_index()
    {
        $packs = WmsPackingMaster::where((new WmsPackingMaster)->qualifyColumn('store_id'), $this->wms_sid())->latest()->get();
        $pickings = WmsPickingMaster::whereIn('id', $packs->pluck('picking_master_id'))->get(['id', 'invoice_no', 'picklist_master_id'])->keyBy('id');
        $picklists = WmsPicklistMaster::whereIn('id', $pickings->pluck('picklist_master_id'))->get(['id', 'outbound_master_id'])->keyBy('id');
        $outbounds = OutboundMaster::with('customer:id,name')->whereIn('id', $picklists->pluck('outbound_master_id'))->get(['id', 'doc_number', 'customer_id'])->keyBy('id');
        $details = WmsPackingDetail::whereIn('packing_master_id', $packs->pluck('id'))->get(['packing_master_id', 'cartoon_barcode', 'qty'])->groupBy('packing_master_id');
        $picked = WmsPickingDetail::whereIn('picking_master_id', $packs->pluck('picking_master_id'))->groupBy('picking_master_id')
            ->selectRaw('picking_master_id, SUM(picking_qty) q')->pluck('q', 'picking_master_id');
        // delivered = on a completed delivery (status 2); loading = on a delivery not yet completed
        $dd = (new DeliveryDetail)->getTable(); $dm = (new DeliveryMaster)->getTable();
        $dq = fn ($status) => DB::table("$dd as d")->join("$dm as m", 'm.id', '=', 'd.delivery_master_id')
            ->where('d.store_id', $this->wms_sid())->where('d.type', 'carton')->where('m.status', $status)
            ->when(Schema::hasColumn($dm, 'deleted_at'), fn ($q) => $q->whereNull('m.deleted_at'))
            ->whereIn('d.order_id', $outbounds->keys())->groupBy('d.order_id')->selectRaw('d.order_id, SUM(d.qty) q')->pluck('q', 'd.order_id');
        $delivered = $dq(2);
        $loading = $dq(1);
        // cartons that went out on a pallet count too
        $pq = fn ($status) => DB::table("$dd as d")->join("$dm as m", 'm.id', '=', 'd.delivery_master_id')
            ->join((new PalletizationDetail)->getTable() . ' as pd', 'pd.palletization_id', '=', 'd.pallet_id')
            ->where('d.store_id', $this->wms_sid())->where('d.type', 'pallet')->where('m.status', $status)->whereRaw('LOWER(pd.type) = ?', ['carton'])
            ->when(Schema::hasColumn($dm, 'deleted_at'), fn ($q) => $q->whereNull('m.deleted_at'))
            ->whereIn('pd.ob_reference_id', $outbounds->keys())->groupBy('pd.ob_reference_id')->selectRaw('pd.ob_reference_id oid, SUM(pd.qty) q')->pluck('q', 'oid');
        foreach ($pq(2) as $k => $v) $delivered[$k] = ($delivered[$k] ?? 0) + $v;
        foreach ($pq(1) as $k => $v) $loading[$k] = ($loading[$k] ?? 0) + $v;
        return view('wms.packing-index', compact('packs', 'pickings', 'picklists', 'outbounds', 'details', 'picked', 'delivered', 'loading'));
    }


    // ---------------- BoE from receipts (2026-11-12) ----------------
    /** Defaults for a BoE number found on stock: date / customer / ASN from its receipt, type and duty from the customs regime. */
    private function wms_boeFromStock(string $boeNo): array
    {
        $set = $this->wms_settings();
        $sub = ReceiveAsnSubheader::where('store_id', $this->wms_sid())->where('be_no', $boeNo)->orderBy('id')->first();
        $hdr = $sub ? ReceiveAsnHeader::find($sub->receive_asn_header_id) : null;
        $date = $sub && $sub->be_date ? Carbon::parse($sub->be_date)->toDateString() : ($hdr ? Carbon::parse($hdr->created_at)->toDateString() : now()->toDateString());
        return [
            'boe_no' => $boeNo, 'boe_date' => $date, 'boe_type' => $set->regime === 'free_zone' ? 'import_fz' : 'import',
            'customer_id' => $hdr->customer_id ?? null, 'asn_header_id' => $hdr->asn_header_id ?? null,
            'duty_status' => $set->regime === 'mainland' ? 'paid' : 'suspended', 'mirsal_status' => 'draft', 'status' => 'open',
            'valid_until' => (int) $set->boe_validity_days > 0 ? Carbon::parse($date)->addDays((int) $set->boe_validity_days)->toDateString() : null,
        ];
    }

    /** Register (once) every BoE number a receipt brings in, so the register and its balances are always complete. */
    private function wms_boeAutoRegister($header): void
    {
        if (!$this->wms_ready('wms_boe')) return;
        $nos = ReceiveAsnSubheader::where('receive_asn_header_id', $header->id)->whereNotNull('be_no')->where('be_no', '!=', '')->pluck('be_no')->unique();
        foreach ($nos as $no) {
            if (DB::table('wms_boe')->where('store_id', $this->wms_sid())->whereNull('deleted_at')->where('boe_no', $no)->exists()) continue;
            $d = $this->wms_boeFromStock((string) $no);
            $d['direction'] = 'IN';
            DB::table('wms_boe')->insert($d + ['store_id' => $this->wms_sid(), 'remarks' => 'Registered from receipt ' . $header->doc_number,
                'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
        }
    }


    // ======================================================================
    // Storage & handling billing from tariffs (2026-11-12)
    // A tariff (customer + charge + warehouse + basis CBM/KG/MT) gets rules (wms_tariff_rules)
    // and slabs (wms_tariff_slabs). Slab = the whole quantity at the rate of the slab it falls in.
    //   storage      : measure-days of the customer's stock (after free days); the month's average
    //                  decides the slab; rate per day (x measure-days) or per month (x average)
    //   handling_in  : measure received in the period;  handling_out : measure picked in the period
    //   fixed        : the tariff rate once per bill
    // Minimum charge per bill. Generated lines become a job order, ready to invoice.
    // ======================================================================
    public const WMS_CHARGE_KINDS = ['storage' => 'Storage', 'handling_in' => 'Handling in', 'handling_out' => 'Handling out', 'fixed' => 'Fixed per bill'];

    private function wms_tariffRule(int $tariffId): object
    {
        $r = $this->wms_ready('wms_tariff_rules') ? DB::table('wms_tariff_rules')->where('tariff_id', $tariffId)->first() : null;
        return $r ?: (object) ['tariff_id' => $tariffId, 'charge_kind' => 'storage', 'rate_per' => 'day', 'free_days' => 0, 'min_charge' => 0];
    }

    private function wms_tariffSlabs(int $tariffId)
    {
        return $this->wms_ready('wms_tariff_slabs') ? DB::table('wms_tariff_slabs')->where('tariff_id', $tariffId)->orderBy('from_qty')->get() : collect();
    }

    /** Rate for a quantity: the slab it falls in (whole quantity at that rate); the tariff's own rate when it has no slabs. */
    private function wms_slabRate($tariff, float $qty): array
    {
        $slabs = $this->wms_tariffSlabs((int) $tariff->id);
        if ($slabs->isEmpty()) return [(float) $tariff->rate, 'flat'];
        foreach ($slabs as $sl) {
            if ($qty + 1e-9 >= (float) $sl->from_qty && ($sl->to_qty === null || $qty <= (float) $sl->to_qty + 1e-9)) {
                return [(float) $sl->rate, rtrim(rtrim(number_format($sl->from_qty, 3), '0'), '.') . '–' . ($sl->to_qty === null ? '∞' : rtrim(rtrim(number_format($sl->to_qty, 3), '0'), '.'))];
            }
        }
        $last = $slabs->last();
        return [(float) $last->rate, 'above slabs'];
    }

    /** Stock picture of a customer: original lots (roots) with their measures and dated outs. */
    private function wms_billingLots(int $customerId): array
    {
        $D = $this->wms_inDate();
        $lots = DB::table((new WMSstocktransaction)->getTable() . ' as s')->where('s.store_id', $this->wms_sid())->where('s.customer_id', $customerId)
            ->get(['s.id', 's.source_lot_id', 's.item_id', 's.in_qty', 's.unit_volume', 's.unit_weight', 's.warehouse_id', DB::raw("$D AS d")]);
        $byId = $lots->keyBy('id');
        $rootOf = function ($id) use ($byId) { $g = 0; while (($l = $byId->get($id)) && $l->source_lot_id && $g++ < 50) $id = $l->source_lot_id; return $id; };
        $roots = [];
        foreach ($lots as $l) {
            if ($l->source_lot_id || (float) $l->in_qty <= 0) continue;
            $ic = $this->wms_itemCustoms((int) $l->item_id);
            $roots[$l->id] = (object) ['id' => $l->id, 'item_id' => $l->item_id, 'qty' => (float) $l->in_qty, 'in' => substr((string) $l->d, 0, 10),
                'warehouse_id' => $l->warehouse_id, 'cbm' => (float) ($l->unit_volume ?: ($ic->unit_volume ?? 0)), 'kg' => (float) ($l->unit_weight ?: ($ic->unit_weight ?? 0)), 'outs' => []];
        }
        // picks (completed pickings of this customer's outbounds), dated by completion
        $pm = (new WmsPickingMaster)->getTable(); $pd = (new WmsPickingDetail)->getTable(); $pl = (new WmsPicklistDetail)->getTable();
        $plm = (new WmsPicklistMaster)->getTable(); $ob = (new OutboundMaster)->getTable();
        $picks = DB::table("$pd as d")->join("$pm as m", 'm.id', '=', 'd.picking_master_id')->leftJoin("$pl as l", 'l.id', '=', 'd.picklist_detail_id')
            ->join("$plm as lm", 'lm.id', '=', 'm.picklist_master_id')->join("$ob as o", 'o.id', '=', 'lm.outbound_master_id')
            ->where('m.store_id', $this->wms_sid())->where('m.status', 'Complete')->where('o.customer_id', $customerId)->where('d.picking_qty', '>', 0)
            ->orderBy('m.updated_at')->get(['d.item_id', 'd.picking_qty', 'l.stock_txn_id', DB::raw('DATE(m.updated_at) AS dt')]);
        foreach ($picks as $p) {
            $left = (float) $p->picking_qty;
            $rid = $p->stock_txn_id ? $rootOf($p->stock_txn_id) : null;
            if ($rid && isset($roots[$rid])) { $roots[$rid]->outs[] = [$p->dt, $left]; continue; }
            // older picks without a recorded lot: oldest lots of the item first
            foreach (collect($roots)->where('item_id', $p->item_id)->sortBy('in') as $r) {
                if ($left <= 0) break;
                $free = $r->qty - array_sum(array_column($r->outs, 1));
                if ($free <= 0) continue;
                $t = min($free, $left); $r->outs[] = [$p->dt, $t]; $left -= $t;
            }
        }
        return $roots;
    }

    private function wms_billingCompute(int $customerId, string $from, string $to): array
    {
        $tm = new Tariffmaster;
        $tariffs = Tariffmaster::with('charge')->where($tm->qualifyColumn('store_id'), $this->wms_sid())->where('customer_id', $customerId)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 0))
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $to))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $from))->get();
        $roots = $this->wms_billingLots($customerId);
        $days = (int) Carbon::parse($from)->c2DiffInDays(Carbon::parse($to)) + 1;
        $lines = []; $warn = []; $names = [];
        $noVol = collect($roots)->filter(fn ($r) => $r->cbm <= 0)->count();
        $noKg = collect($roots)->filter(fn ($r) => $r->kg <= 0)->count();
        foreach ($tariffs as $t) {
            $rule = $this->wms_tariffRule((int) $t->id);
            $basis = strtoupper((string) ($t->basis ?: 'CBM'));
            // (2026-11-18) WM (weight / measurement): per unit, the higher of its CBM and its tonnes (1,000 kg = 1 CBM)
            $m = fn ($r) => $basis === 'KG' ? $r->kg : ($basis === 'MT' ? $r->kg / 1000 : ($basis === 'WM' ? max($r->cbm, $r->kg / 1000) : $r->cbm));
            $mine = collect($roots)->filter(fn ($r) => !$t->warehouse_id || (int) $r->warehouse_id === (int) $t->warehouse_id || !$r->warehouse_id);
            $kind = $rule->charge_kind; $qty = 0.0; $detail = ''; $lotRows = []; $daily = [];
            $iname = fn ($id) => $names[$id] ??= (optional(Product::find($id))->name ?? 'Item #' . $id);
            if ($kind === 'storage') {
                $total = 0.0; $per = [];
                for ($i = 0; $i < $days; $i++) {
                    $d = Carbon::parse($from)->addDays($i)->toDateString();
                    $daily[$d] = 0.0;
                    foreach ($mine as $r) {
                        if ($d < $r->in) continue;
                        if ((int) $rule->free_days > 0 && $d < Carbon::parse($r->in)->addDays((int) $rule->free_days)->toDateString()) continue;
                        $out = 0.0; foreach ($r->outs as [$od, $oq]) if ($od <= $d) $out += $oq;
                        $oh = $r->qty - $out;
                        if ($oh > 0) {
                            $md = $oh * $m($r); $total += $md; $daily[$d] += $md;
                            $per[$r->id] = ($per[$r->id] ?? ['days' => 0, 'md' => 0.0, 'qd' => 0.0]);
                            $per[$r->id]['days']++; $per[$r->id]['md'] += $md; $per[$r->id]['qd'] += $oh;
                        }
                    }
                }
                foreach ($mine as $r) {
                    if (!isset($per[$r->id])) continue;
                    $outP = 0.0; foreach ($r->outs as [$od, $oq]) if ($od >= $from && $od <= $to) $outP += $oq;
                    $lotRows[] = (object) ['item' => $iname($r->item_id), 'in' => $r->in, 'qty' => $r->qty, 'unit' => $m($r),
                        'free_to' => (int) $rule->free_days ? Carbon::parse($r->in)->addDays((int) $rule->free_days - 1)->toDateString() : null,
                        'days' => $per[$r->id]['days'], 'avg_qty' => $per[$r->id]['qd'] / max(1, $per[$r->id]['days']), 'out' => $outP, 'md' => $per[$r->id]['md']];
                }
                $avg = $days ? $total / $days : 0;
                [$rate, $slab] = $this->wms_slabRate($t, $avg);
                if ($rule->rate_per === 'month') { $qty = $avg; $unit = "$basis (avg)"; } else { $qty = $total; $unit = "$basis-days"; }
                $detail = 'avg ' . round($avg, 3) . " $basis over $days days" . ((int) $rule->free_days ? ", {$rule->free_days} free days" : '');
            } elseif ($kind === 'handling_in') {
                foreach ($mine as $r) if ($r->in >= $from && $r->in <= $to) {
                    $qty += $r->qty * $m($r);
                    $lotRows[] = (object) ['item' => $iname($r->item_id), 'in' => $r->in, 'qty' => $r->qty, 'unit' => $m($r), 'md' => $r->qty * $m($r)];
                }
                [$rate, $slab] = $this->wms_slabRate($t, $qty); $unit = $basis; $detail = 'received in period';
            } elseif ($kind === 'handling_out') {
                foreach ($mine as $r) foreach ($r->outs as [$od, $oq]) if ($od >= $from && $od <= $to) {
                    $qty += $oq * $m($r);
                    $lotRows[] = (object) ['item' => $iname($r->item_id), 'in' => $od, 'qty' => $oq, 'unit' => $m($r), 'md' => $oq * $m($r)];
                }
                [$rate, $slab] = $this->wms_slabRate($t, $qty); $unit = $basis; $detail = 'picked in period';
            } else {
                $qty = 1; [$rate, $slab] = [(float) $t->rate, 'fixed']; $unit = 'bill';
            }
            $qty = round($qty, 3);
            $amount = round($qty * $rate, 2);
            $minApplied = false;
            if ($qty > 0 && (float) $rule->min_charge > 0 && $amount < (float) $rule->min_charge) { $amount = round((float) $rule->min_charge, 2); $minApplied = true; }
            $lines[] = (object) ['tariff' => $t, 'charge' => optional($t->charge)->name ?? ('Charge #' . $t->charge_id), 'kind' => $kind,
                'basis' => $basis, 'unit' => $unit, 'qty' => $qty, 'slab' => $slab, 'rate' => $rate, 'amount' => $amount, 'min' => $minApplied, 'detail' => $detail,
                'lots' => $lotRows, 'daily' => $daily, 'rate_per' => $rule->rate_per, 'free_days' => (int) $rule->free_days, 'min_charge' => (float) $rule->min_charge,
                'days' => $days, 'avg' => $kind === 'storage' ? ($days ? $total / $days : 0) : null, 'total_md' => $kind === 'storage' ? $total : null,
                'slabs' => $this->wms_tariffSlabs((int) $t->id), 'base_rate' => (float) $t->rate];
            if (in_array($basis, ['CBM', 'WM']) && $noVol) $warn['vol'] = "$noVol stock lot(s) have no unit volume (CBM) — they bill as 0. Fill unit volume on the receipt or in Item customs.";
            if (in_array($basis, ['KG', 'MT', 'WM']) && $noKg) $warn['kg'] = "$noKg stock lot(s) have no unit weight — they bill as 0.";
        }
        if ($tariffs->isEmpty()) $warn['none'] = 'This customer has no active tariff for the period.';
        return [$lines, array_values($warn)];
    }

    /** tariff_id => billing run (with its job order no) for this customer and period. Runs from before per-tariff billing cover the charges on their job order. */
    private function wms_billedTariffs(int $customerId, string $from, string $to): array
    {
        if (!$this->wms_ready('wms_billing_runs')) return [];
        $runs = DB::table('wms_billing_runs')->where('store_id', $this->wms_sid())->where('customer_id', $customerId)
            ->where('period_from', $from)->where('period_to', $to)->get();
        $out = [];
        $hasT = Schema::hasColumn('wms_billing_runs', 'tariff_id');
        foreach ($runs as $run) {
            $job = JobOrder::find($run->job_order_id);
            if (!$job) { DB::table('wms_billing_runs')->where('id', $run->id)->delete(); continue; }   // job order deleted: billable again
            $run->job_number = $job->job_number;
            if ($hasT && (int) $run->tariff_id > 0) { $out[(int) $run->tariff_id] = $run; continue; }
            $charges = JobOrderDetail::where('job_order_id', $job->id)->pluck('charge_code')->map(fn ($c) => (string) $c)->all();
            foreach (Tariffmaster::where('customer_id', $customerId)->where((new Tariffmaster)->qualifyColumn('store_id'), $this->wms_sid())->get(['id', 'charge_id']) as $t) {
                if (in_array((string) $t->charge_id, $charges, true)) $out[(int) $t->id] = $run;
            }
        }
        return $out;
    }

    public function wms_billing(Request $request)
    {
        $month = $request->input('month', now()->subMonthNoOverflow()->format('Y-m'));
        $from = $request->input('from') ?: Carbon::parse($month . '-01')->toDateString();
        $to = $request->input('to') ?: Carbon::parse($month . '-01')->endOfMonth()->toDateString();
        $customerId = (int) $request->input('customer_id');
        $lines = []; $warn = []; $run = null;   // $run kept for the view; billing is per tariff line now
        if ($customerId) {
            try {
                [$lines, $warn] = $this->wms_billingCompute($customerId, $from, $to);
                $billed = $this->wms_billedTariffs($customerId, $from, $to);
                foreach ($lines as $l) $l->billed = $billed[(int) $l->tariff->id] ?? null;
            }
            catch (\Throwable $e) { Log::error('WMS billing: ' . $e->getMessage()); session()->now('error', $e->getMessage()); }
        }
        $customers = Customer::store()->orderBy('name')->get(['id', 'name']);
        $tariffs = $customerId ? Tariffmaster::with('charge')->where('customer_id', $customerId)->where((new Tariffmaster)->qualifyColumn('store_id'), $this->wms_sid())->get() : collect();
        $ready = $this->wms_ready('wms_tariff_rules') && $this->wms_ready('wms_tariff_slabs') && $this->wms_ready('wms_billing_runs');
        return view('wms.billing', compact('customers', 'customerId', 'from', 'to', 'month', 'lines', 'warn', 'run', 'tariffs', 'ready') + ['dec' => $this->wms_dec(), 'kinds' => self::WMS_CHARGE_KINDS]);
    }

    public function wms_billingGenerate(Request $request)
    {
        $request->validate(['customer_id' => 'required|integer', 'from' => 'required|date', 'to' => 'required|date|after_or_equal:from']);
        $cid = (int) $request->customer_id; $from = Carbon::parse($request->from)->toDateString(); $to = Carbon::parse($request->to)->toDateString();
        DB::beginTransaction();
        try {
            if (!Schema::hasColumn('wms_billing_runs', 'tariff_id')) throw new \Exception('Run wms_billing_per_tariff.sql first.');
            [$lines] = $this->wms_billingCompute($cid, $from, $to);
            $billed = $this->wms_billedTariffs($cid, $from, $to);
            $lines = array_filter($lines, fn ($l) => $l->amount > 0 && !isset($billed[(int) $l->tariff->id]));
            if (!$lines) throw new \Exception('Nothing left to bill for this period — every charge with an amount is already on a job order.');
            $jobNo = InvoiceNumber::nextInvoiceNumber('job_no', Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)
            $job = JobOrder::create(['customer_id' => $cid, 'job_number' => $jobNo, 'date' => $to, 'status' => 'Active', 'store_id' => $this->wms_sid(), 'user_id' => Auth::id()]);
            // (2026-11-18) number already claimed by nextInvoiceNumber() above
            $label = 'Billing ' . Carbon::parse($from)->format('d M') . '–' . Carbon::parse($to)->format('d M Y');
            foreach ($lines as $l) {
                JobOrderDetail::create([
                    'job_order_id' => $job->id, 'asn_number' => $label, 'invoice_no' => null, 'charge_code' => $l->tariff->charge_id,
                    'basis' => $l->unit, 'qty' => $l->qty, 'selling_rate' => $l->min ? round($l->amount / max($l->qty, 0.001), 4) : $l->rate,
                    'selling_amount' => $l->amount, 'cost_rate' => 0, 'cost_amount' => 0, 'po_number' => null,
                    'store_id' => $this->wms_sid(), 'user_id' => Auth::id(),
                ]);
            }
            foreach ($lines as $l) {
                DB::table('wms_billing_runs')->insert(['store_id' => $this->wms_sid(), 'customer_id' => $cid, 'period_from' => $from, 'period_to' => $to, 'tariff_id' => $l->tariff->id,
                    'job_order_id' => $job->id, 'total' => $l->amount, 'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('WMS billing generate: ' . $e->getMessage());
            return back()->with('error', $e->getMessage());
        }
        return redirect()->route('job-order.view', $job->id)->with('success', "Job order {$jobNo} created from the tariff — invoice it from Create invoice.");
    }

    public function wms_tariffRules($id)
    {
        $t = Tariffmaster::with(['customer', 'charge'])->where((new Tariffmaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        return view('wms.tariff-rules', ['t' => $t, 'rule' => $this->wms_tariffRule((int) $t->id), 'slabs' => $this->wms_tariffSlabs((int) $t->id),
            'kinds' => self::WMS_CHARGE_KINDS, 'ready' => $this->wms_ready('wms_tariff_rules')]);
    }

    public function wms_tariffRulesSave(Request $request, $id)
    {
        $t = Tariffmaster::where((new Tariffmaster)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        $v = $request->validate([
            'charge_kind' => 'required|in:' . implode(',', array_keys(self::WMS_CHARGE_KINDS)), 'rate_per' => 'required|in:day,month',
            'free_days' => 'nullable|integer|min:0|max:3650', 'min_charge' => 'nullable|numeric|min:0',
            'slabs' => 'array', 'slabs.*.from_qty' => 'nullable|numeric|min:0', 'slabs.*.to_qty' => 'nullable|numeric|min:0', 'slabs.*.rate' => 'nullable|numeric|min:0',
        ]);
        $slabs = collect($request->input('slabs', []))->filter(fn ($s) => ($s['rate'] ?? '') !== '' && ($s['from_qty'] ?? '') !== '')
            ->map(fn ($s) => ['from_qty' => (float) $s['from_qty'], 'to_qty' => ($s['to_qty'] ?? '') === '' ? null : (float) $s['to_qty'], 'rate' => (float) $s['rate']])
            ->sortBy('from_qty')->values();
        foreach ($slabs as $i => $sl) {
            if ($sl['to_qty'] !== null && $sl['to_qty'] < $sl['from_qty']) return back()->withInput()->with('error', 'Slab ' . ($i + 1) . ': "to" is below "from".');
            if ($i > 0) {
                $prev = $slabs[$i - 1];
                if ($prev['to_qty'] === null || $sl['from_qty'] <= $prev['to_qty']) return back()->withInput()->with('error', 'Slabs ' . $i . ' and ' . ($i + 1) . ' overlap.');
            }
        }
        DB::transaction(function () use ($t, $v, $slabs) {
            DB::table('wms_tariff_rules')->updateOrInsert(['tariff_id' => $t->id], [
                'store_id' => $this->wms_sid(), 'charge_kind' => $v['charge_kind'], 'rate_per' => $v['rate_per'],
                'free_days' => (int) ($v['free_days'] ?? 0), 'min_charge' => (float) ($v['min_charge'] ?? 0), 'updated_at' => now(), 'created_at' => now(),
            ]);
            DB::table('wms_tariff_slabs')->where('tariff_id', $t->id)->delete();
            foreach ($slabs as $sl) DB::table('wms_tariff_slabs')->insert($sl + ['tariff_id' => $t->id, 'created_at' => now(), 'updated_at' => now()]);
        });
        return redirect()->route('wms.tariff.rules', $t->id)->with('success', 'Tariff rules saved.');
    }


    // ---------------- Billing measures on new lines (2026-11-12) ----------------
    /** Customer bills by weight (KG / MT tariff) as well as by volume? */
    private function wms_needsWeight(?int $customerId): bool
    {
        if (!$customerId) return false;
        return Tariffmaster::where((new Tariffmaster)->qualifyColumn('store_id'), $this->wms_sid())->where('customer_id', $customerId)
            ->whereIn('basis', ['KG', 'MT'])->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 0))->exists();
    }

    /**
     * Unit volume (and unit weight when the customer has a KG/MT tariff) is needed on every line, since storage
     * and handling are billed from it. A blank line takes the item's customs data; still blank = error.
     */
    /** (2026-11-18) damage reasons offered on receiving */
    public const WMS_DAMAGE_REASONS = ['Crushed / dented', 'Wet / water damage', 'Torn / open carton', 'Broken', 'Leaking', 'Seal broken', 'Pest / contamination', 'Short-dated / expired', 'Other'];

    /** reason for a damaged line: required when something is damaged; 'Other' needs the remarks */
    private function wms_damageReason(array $line, float $damagedQty): ?string
    {
        $r = trim((string) ($line['damage_reason'] ?? ''));
        if ($damagedQty <= 0) return $r !== '' ? $r : null;
        if ($r === '') {
            throw new \Exception('Choose the damage reason for every damaged line'
                . (!empty($line['item_id']) ? ' (' . (optional(Product::find($line['item_id']))->name ?? 'item') . ')' : '') . '.');
        }
        if ($r === 'Other' && trim((string) ($line['damage_remarks'] ?? '')) === '') {
            throw new \Exception('Damage reason "Other": describe it in Damage Remarks.');
        }
        return mb_substr($r, 0, 60);
    }

    /** photos of a damaged line (images, up to 8 per line, 8 MB each), kept in storage/app/wms-damage */
    private function wms_saveDamagePhotos($line, $files): void
    {
        if (!$files || !$line) return;
        if (!$this->wms_ready('wms_damage_photos')) throw new \Exception('Damage photos need the wms_damage_photos table: run wms_damage_wm.sql.');
        $files = is_array($files) ? array_values(array_filter($files)) : [$files];
        if (count($files) > 8) throw new \Exception('Up to 8 damage photos per line.');
        foreach ($files as $f) {
            if (!$f->isValid()) throw new \Exception('A damage photo did not upload: ' . $f->getErrorMessage());
            $mime = (string) $f->getMimeType();
            if (!str_starts_with($mime, 'image/')) throw new \Exception('Damage photos must be images (' . $f->getClientOriginalName() . ' is ' . $mime . ').');
            if ($f->getSize() > 8 * 1024 * 1024) throw new \Exception($f->getClientOriginalName() . ' is over 8 MB.');
            $path = $f->store('wms-damage/' . $this->wms_sid() . '/' . date('Y/m'), 'local');
            DB::table('wms_damage_photos')->insert([
                'store_id' => $this->wms_sid(), 'receive_asn_detail_id' => $line->id, 'path' => $path,
                'original_name' => mb_substr($f->getClientOriginalName(), 0, 255), 'user_id' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** one damage photo (login + same company) */
    public function wms_damagePhoto($id)
    {
        abort_unless($this->wms_ready('wms_damage_photos'), 404);
        $p = DB::table('wms_damage_photos')->where('store_id', $this->wms_sid())->where('id', (int) $id)->first();
        abort_unless($p && \Illuminate\Support\Facades\Storage::disk('local')->exists($p->path), 404);
        return response()->file(\Illuminate\Support\Facades\Storage::disk('local')->path($p->path));
    }

    /** [receive_asn_detail_id => [photo ids]] */
    private function wms_damagePhotoIds($detailIds): array
    {
        if (!$this->wms_ready('wms_damage_photos')) return [];
        return DB::table('wms_damage_photos')->where('store_id', $this->wms_sid())->whereIn('receive_asn_detail_id', collect($detailIds)->all())
            ->orderBy('id')->get(['id', 'receive_asn_detail_id'])->groupBy('receive_asn_detail_id')->map(fn ($g) => $g->pluck('id')->all())->all();
    }

    private function wms_fillMeasures(array &$lines, ?int $customerId, string $where): void
    {
        $needKg = $this->wms_needsWeight($customerId);
        $missing = [];
        foreach ($lines as &$l) {
            if (!is_array($l) || empty($l['item_id'])) continue;
            $ic = $this->wms_itemCustoms((int) $l['item_id']);
            if (!((float) ($l['unit_volume'] ?? 0) > 0) && (float) ($ic->unit_volume ?? 0) > 0) $l['unit_volume'] = (float) $ic->unit_volume;
            if (!((float) ($l['unit_weight'] ?? 0) > 0) && (float) ($ic->unit_weight ?? 0) > 0) $l['unit_weight'] = (float) $ic->unit_weight;
            $name = optional(Product::find($l['item_id']))->name ?? ('item #' . $l['item_id']);
            if (array_key_exists('unit', $l) && empty($l['unit'])) $missing[] = "$name (unit)";
            if (!((float) ($l['unit_volume'] ?? 0) > 0)) $missing[] = "$name (unit volume)";
            elseif ($needKg && !((float) ($l['unit_weight'] ?? 0) > 0)) $missing[] = "$name (unit weight)";
        }
        unset($l);
        if ($missing) {
            throw new \Exception("$where: enter " . implode(', ', array_unique($missing))
                . '. Unit volume / weight bill storage and handling — set them once per item in Item customs.');
        }
    }


    // ======================================================================
    // Customer documents (2026-11-12): ASN, GRN, release order, delivery note / gate pass, reports
    // ======================================================================
    private function wms_store()
    {
        return Store::find($this->wms_sid()) ?: (object) ['name' => '', 'address' => '', 'logo' => null];
    }

    private function wms_q($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 3), '0'), '.') ?: '0';
    }

    public function wms_printAsn($id)
    {
        $asn = AsnHeader::where((new AsnHeader)->qualifyColumn('store_id'), $this->wms_sid())
            ->with(['customer', 'subheaders.containerType', 'subheaders.details'])->findOrFail($id);
        $items = Product::whereIn('id', $asn->subheaders->flatMap->details->pluck('item_id'))->pluck('name', 'id');
        $units = Unit::whereIn('id', $asn->subheaders->flatMap->details->pluck('unit')->filter())->pluck('name', 'id');
        $receipt = ReceiveAsnHeader::where('asn_header_id', $asn->id)->first();
        return view('wms.print-asn', [
            'store' => $this->wms_store(), 'title' => 'Advance Shipping Notice', 'docNo' => $asn->doc_number, 'asn' => $asn, 'items' => $items, 'units' => $units, 'q' => fn ($v) => $this->wms_q($v),
            'landscape' => true, 'signs' => ['Submitted by (customer)', 'Accepted by (warehouse)'],
            'info' => ['Customer' => $asn->customer->name ?? '', 'Date' => sys_date($asn->created_at), 'Customer ref' => $asn->reference_no, 'Our ref' => $asn->our_reference,
                'Job no' => $asn->job_number, 'Customs docs' => $asn->customs_doc_required, 'Status' => $receipt ? 'Received (' . $receipt->doc_number . ')' : ($asn->status == 2 ? 'Confirmed' : 'Draft')],
        ]);
    }

    public function wms_printGrn($id)
    {
        $h = ReceiveAsnHeader::where((new ReceiveAsnHeader)->qualifyColumn('store_id'), $this->wms_sid())
            ->with(['customer', 'user'])->findOrFail($id);
        $this->wms_loadReceipts($h);
        $det = $h->subheaders->flatMap->details;
        $items = Product::whereIn('id', $det->pluck('item_id'))->pluck('name', 'id');
        $units = Unit::whereIn('id', $det->map(fn ($d) => $d->getRawOriginal('unit'))->filter())->pluck('name', 'id');
        $put = ReceivePutawayDetail::whereIn('receive_asn_detail_id', $det->pluck('id'))->get(['receive_asn_detail_id', 'bin_id', 'qty']);
        $bins = Warehouse::whereIn('id', $put->pluck('bin_id')->merge($det->pluck('bin_id'))->filter()->unique())->pluck('name', 'id');
        $asn = AsnHeader::find($h->asn_header_id);
        $stocked = WMSstocktransaction::where('store_id', $this->wms_sid())->where('receive_reference_no', $h->id)->exists();
        return view('wms.print-grn', [
            'store' => $this->wms_store(), 'title' => 'Goods Received Note', 'docNo' => $h->doc_number, 'h' => $h, 'items' => $items, 'units' => $units, 'put' => $put->groupBy('receive_asn_detail_id'),
            'photos' => $this->wms_damagePhotoIds($det->pluck('id')),   // (2026-11-18)
            'bins' => $bins, 'q' => fn ($v) => $this->wms_q($v), 'landscape' => true, 'signs' => ['Received by (warehouse)', 'Checked by', 'Delivered by (driver / customer)'],
            'info' => ['Customer' => $h->customer->name ?? '', 'Received on' => sys_date($h->created_at) . ' ' . optional($h->created_at)->format('H:i'), 'ASN' => $asn->doc_number ?? '',
                'Customer ref' => $h->reference_no, 'Our ref' => $h->our_reference, 'Job no' => $h->job_number, 'Received by' => $h->user->name ?? '',
                'Status' => $stocked ? 'In stock' : ($put->count() ? 'Put away — to confirm' : 'Awaiting put away')],
        ]);
    }

    public function wms_printOutbound($id)
    {
        $m = OutboundMaster::where((new OutboundMaster)->qualifyColumn('store_id'), $this->wms_sid())->with(['customer', 'details.item'])->findOrFail($id);
        $pl = WmsPicklistMaster::where('outbound_master_id', $m->id)->first();
        $pk = $pl ? WmsPickingMaster::where('picklist_master_id', $pl->id)->first() : null;
        $picked = collect();
        if ($pl) {
            $pld = WmsPicklistDetail::where('picklist_master_id', $pl->id)->get(['id', 'outbound_detail_id']);
            $byPl = WmsPickingDetail::whereIn('picklist_detail_id', $pld->pluck('id'))->get(['picklist_detail_id', 'picking_qty'])->groupBy('picklist_detail_id');
            $picked = $pld->groupBy('outbound_detail_id')->map(fn ($g) => $g->sum(fn ($x) => (float) optional($byPl->get($x->id))->sum('picking_qty')));
        }
        return view('wms.print-outbound', [
            'store' => $this->wms_store(), 'title' => 'Release Order', 'docNo' => $m->doc_number, 'm' => $m, 'picked' => $picked, 'done' => $pk && $pk->status === 'Complete',
            'q' => fn ($v) => $this->wms_q($v), 'landscape' => true, 'signs' => ['Requested by (customer)', 'Released by (warehouse)'],
            'info' => ['Customer' => $m->customer->name ?? '', 'Date' => sys_date($m->created_at), 'Reference' => $m->reference_no, 'Picklist' => $pl->invoice_no ?? '',
                'Status' => !$pl ? 'Open' : (!$pk ? 'Reserved' : ($pk->status === 'Complete' ? 'Picked' : 'Picking'))],
        ]);
    }

    public function wms_printDelivery($id)
    {
        $d = DeliveryMaster::where((new DeliveryMaster)->qualifyColumn('store_id'), $this->wms_sid())->with('details')->findOrFail($id);
        $orders = OutboundMaster::with('customer:id,name')->whereIn('id', $d->details->pluck('order_id'))->get(['id', 'doc_number', 'reference_no', 'customer_id'])->keyBy('id');
        $items = Product::whereIn('id', $d->details->pluck('item_id')->filter())->pluck('name', 'id');
        $pallets = Palletization::whereIn('id', $d->details->pluck('pallet_id')->filter())->pluck('pallet_no', 'id');
        $cartonItems = WmsPackingDetail::whereIn('cartoon_barcode', $d->details->pluck('carton_barcode')->filter())->get(['cartoon_barcode', 'item_id', 'qty']);
        $cItems = Product::whereIn('id', $cartonItems->pluck('item_id'))->pluck('name', 'id');
        $customers = $orders->map(fn ($o) => optional($o->customer)->name)->filter()->unique()->implode(', ');
        $container = $d->container_id ? optional(ContainerMaster::find($d->container_id))->name : null;
        return view('wms.print-delivery', [
            'store' => $this->wms_store(), 'title' => 'Delivery Note / Gate Pass', 'docNo' => $d->delivery_reference ?: ('DL-' . $d->id), 'd' => $d, 'orders' => $orders,
            'items' => $items, 'pallets' => $pallets, 'cartonItems' => $cartonItems->groupBy('cartoon_barcode'), 'cItems' => $cItems, 'q' => fn ($v) => $this->wms_q($v),
            'signs' => ['Released by (warehouse)', 'Security / gate', 'Driver', 'Received by (customer)'],
            'info' => ['Customer' => $customers, 'Date' => sys_date($d->created_at) . ' ' . optional($d->created_at)->format('H:i'), 'Loading' => $d->loading_type,
                'Vehicle no' => $d->vehicle_no, 'Container' => trim(($container ? $container . ' ' : '') . ($d->container_number ?? '')), 'Driver' => $d->driver,
                'Mobile' => $d->mobile_no, 'ID no' => $d->id_number, 'Status' => (int) $d->status === 2 ? 'Delivered' : 'Loading'],
        ]);
    }


    /**
     * Load a receipt's containers and lines by their real keys (receive_asn_subheader.receive_asn_header_id,
     * receive_asn_details.receive_asn_subheader_id). The model relations don't return a receipt's own lines.
     */
    private function wms_loadReceipts($headers)
    {
        $list = $headers instanceof \Illuminate\Support\Collection ? $headers : collect([$headers]);
        $subs = ReceiveAsnSubheader::whereIn('receive_asn_header_id', $list->pluck('id'))->orderBy('id')->get();
        $dets = ReceiveAsnDetail::whereIn('receive_asn_subheader_id', $subs->pluck('id'))->with(['product:id,name', 'unitData'])->orderBy('id')->get()->groupBy('receive_asn_subheader_id');
        foreach ($subs as $sub) $sub->setRelation('details', $dets->get($sub->id, collect()));
        $bySub = $subs->groupBy('receive_asn_header_id');
        foreach ($list as $h) $h->setRelation('subheaders', $bySub->get($h->id, collect()));
        return $headers;
    }


    // ---------------- Tax invoice print (2026-11-12) ----------------
    private function wms_amountWords(float $amount, string $cur = 'AED', string $sub = 'Fils'): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        $w = function ($n) use (&$w, $ones, $tens) {
            if ($n < 20) return $ones[$n];
            if ($n < 100) return trim($tens[intdiv($n, 10)] . ' ' . $ones[$n % 10]);
            if ($n < 1000) return trim($ones[intdiv($n, 100)] . ' Hundred ' . $w($n % 100));
            foreach ([1000000000 => 'Billion', 1000000 => 'Million', 1000 => 'Thousand'] as $v => $l) {
                if ($n >= $v) return trim($w(intdiv($n, $v)) . " $l " . $w($n % $v));
            }
            return '';
        };
        $int = (int) floor(round($amount, 2)); $dec = (int) round((round($amount, 2) - $int) * 100);
        return trim($cur . ' ' . ($int ? $w($int) : 'Zero') . ($dec ? " and {$w($dec)} $sub" : '') . ' Only');
    }

    /**
     * (2026-11-21) Freight shipments behind an invoice's job orders (freight charge lines record their job order), for the
     * invoice print: job no, references, line, vessel / flight, ports, dates and cargo, labelled for the mode (sea / air /
     * road / courier, as on the BL / AWB). Empty for warehouse-only invoices.
     */
    private function wms_invoiceShipments($lines): array
    {
        $jobIds = $lines->pluck('job_order_id')->filter()->unique()->values();
        if ($jobIds->isEmpty() || !Schema::hasTable('ff_charges') || !Schema::hasTable('ff_shipments')) return [];
        $shipIds = DB::table('ff_charges')->whereIn('job_order_id', $jobIds)->distinct()->pluck('shipment_id');
        if ($shipIds->isEmpty()) return [];
        $ships = DB::table('ff_shipments')->whereIn('id', $shipIds)->where('store_id', $this->wms_sid())->whereNull('deleted_at')->orderBy('id')->get();
        $ctrs = DB::table('ff_containers')->whereIn('shipment_id', $ships->pluck('id'))->orderBy('id')->get()->groupBy('shipment_id');
        $modes = \App\Http\Controllers\FreightForwardingController::MODES;
        $out = [];
        foreach ($ships as $s) {
            $L = \App\Http\Controllers\FreightForwardingController::labels((string) $s->mode);
            $pair = fn ($a, $b, $sep = ' / ') => trim(collect([$a, $b])->filter(fn ($v) => $v !== null && $v !== '')->implode($sep)) ?: null;
            $c = $ctrs->get($s->id, collect());
            $cargo = collect([
                $c->count() ? $c->map(fn ($x) => trim($x->container_no . ($x->size_type ? ' (' . $x->size_type . ')' : '')))->filter()->implode(', ') : null,
                (float) ($s->packages ?? 0) > 0 ? $this->wms_q($s->packages) . ' pkgs' : null,
                (float) ($s->gross_weight ?? 0) > 0 ? $this->wms_q($s->gross_weight) . ' kg' : null,
                (float) ($s->volume_cbm ?? 0) > 0 ? $this->wms_q($s->volume_cbm) . ' CBM' : null,
            ])->filter()->implode(' · ');
            $rows = [
                'Customer ref' => $s->customer_ref ?? null,
                $L['house'] . ' / ' . $L['master'] => $pair($s->hbl_no ?? null, $s->mbl_no ?? null),
                $L['carrier'] => $s->carrier ?? null,
                $L['vessel'] . ' / ' . $L['voyage'] => $pair($s->vessel ?? null, $s->voyage ?? null),
                $L['pol'] . ' → ' . $L['pod'] => $pair($s->pol ?? null, $s->pod ?? null, ' → '),
                'ETD / ETA' => $pair(!empty($s->etd) ? sys_date($s->etd) : null, !empty($s->eta) ? sys_date($s->eta) : null),
                'Bill of entry' => $s->boe_no ?? null,
                'Cargo' => $cargo ?: null,
            ];
            $out[] = ['title' => trim(($s->job_no ?? '') . ' · ' . ($modes[$s->mode] ?? $s->mode)), 'rows' => array_filter($rows, fn ($v) => $v !== null && $v !== '')];
        }
        return $out;
    }

    public function wms_printInvoice($id)
    {
        $inv = GenerateInvoice::with('customer')->where((new GenerateInvoice)->qualifyColumn('store_id'), $this->wms_sid())->findOrFail($id);
        $lines = JobOrderDetail::with(['jobOrder', 'charge'])->where((new JobOrderDetail)->qualifyColumn('store_id'), $this->wms_sid())
            ->where('invoice_no', $inv->invoice_no)->orderBy('id')->get();
        $c = $inv->customer;
        $pick = fn ($o, array $keys) => collect($keys)->map(fn ($k) => $o->$k ?? null)->first(fn ($v) => !empty($v));
        $rate = (float) $inv->amount > 0 ? round((float) $inv->vat / (float) $inv->amount * 100, 2) : 0;
        $dec = $this->wms_dec();
        $shipments = $this->wms_invoiceShipments($lines);
        return view('wms.print-invoice', ['shipments' => $shipments,
            'store' => $this->wms_store(), 'title' => (float) $inv->vat > 0 ? 'Tax Invoice' : 'Invoice', 'docNo' => $inv->invoice_no, 'inv' => $inv, 'lines' => $lines,
            'dec' => $dec, 'rate' => $rate, 'words' => $this->wms_amountWords((float) $inv->total, $inv->currency ?: 'AED'), 'q' => fn ($v) => $this->wms_q($v),
            'cust' => (object) ['name' => $c->name ?? '', 'address' => $pick($c, ['address', 'billing_address', 'address1', 'address_line1']),
                'trn' => $pick($c, ['trn', 'trn_no', 'vat_no', 'vat_number', 'tax_number', 'tax_no']), 'phone' => $pick($c, ['mobile', 'phone', 'contact_no', 'telephone']),
                'email' => $pick($c, ['email'])],
            'signs' => ['Prepared by', 'Authorised signatory', 'Received by (customer)'],
            'info' => ['Invoice date' => sys_date($inv->invoice_date), 'Currency' => $inv->currency ?: 'AED',
                'Job order(s)' => $lines->map(fn ($l) => optional($l->jobOrder)->job_number)->filter()->unique()->implode(', '),
                'Payment terms' => ($c->credit_days ?? null) ? $c->credit_days . ' days' : ($c->payment_terms ?? null),
                'Due date' => ($c->credit_days ?? null) ? sys_date(Carbon::parse($inv->invoice_date)->addDays((int) $c->credit_days)) : null],
        ]);
    }


    // ======================================================================
    // What an outbound order still has to go out (2026-11-12)
    //   cartons : packed (completed picking) − on a pallet − delivered loose as carton
    //   items   : picked − packed − on a pallet − delivered loose as item
    //   pallets : pallets holding the order's goods, not yet on a delivery
    // ======================================================================
    private function wms_orderAvail(array $orderIds = [], ?int $exceptPallet = null, ?int $exceptDelivery = null): array
    {
        $sid = $this->wms_sid();
        $obs = OutboundMaster::where((new OutboundMaster)->qualifyColumn('store_id'), $sid)
            ->when($orderIds, fn ($q) => $q->whereIn('id', $orderIds))->get(['id', 'doc_number', 'customer_id'])->keyBy('id');
        $pls = WmsPicklistMaster::whereIn('outbound_master_id', $obs->keys())->get(['id', 'outbound_master_id'])->keyBy('id');
        $pks = WmsPickingMaster::whereIn('picklist_master_id', $pls->keys())->where('status', 'Complete')->get(['id', 'picklist_master_id'])->keyBy('id');
        $orderOfPicking = $pks->map(fn ($p) => (int) optional($pls->get($p->picklist_master_id))->outbound_master_id);
        $packs = WmsPackingMaster::whereIn('picking_master_id', $pks->keys())->get(['id', 'picking_master_id'])->keyBy('id');
        $out = [];
        foreach ($obs as $o) $out[$o->id] = ['doc' => $o->doc_number, 'cartons' => [], 'items' => [], 'pallets' => []];

        foreach (WmsPickingDetail::whereIn('picking_master_id', $pks->keys())->get(['picking_master_id', 'item_id', 'picking_qty']) as $d) {
            $oid = $orderOfPicking[$d->picking_master_id] ?? 0; if (!$oid) continue;
            $out[$oid]['items'][$d->item_id] = ($out[$oid]['items'][$d->item_id] ?? 0) + (float) $d->picking_qty;
        }
        foreach (WmsPackingDetail::whereIn('packing_master_id', $packs->keys())->get(['packing_master_id', 'cartoon_barcode', 'item_id', 'qty']) as $d) {
            $oid = $orderOfPicking[optional($packs->get($d->packing_master_id))->picking_master_id] ?? 0; if (!$oid) continue;
            $out[$oid]['items'][$d->item_id] = ($out[$oid]['items'][$d->item_id] ?? 0) - (float) $d->qty;
            if ($d->cartoon_barcode !== null && $d->cartoon_barcode !== '') $out[$oid]['cartons'][$d->cartoon_barcode] = ($out[$oid]['cartons'][$d->cartoon_barcode] ?? 0) + (float) $d->qty;
        }
        // on pallets
        $pd = PalletizationDetail::whereIn('ob_reference_id', $obs->keys())->when($exceptPallet, fn ($q) => $q->where('palletization_id', '!=', $exceptPallet))
            ->get(['palletization_id', 'ob_reference_id', 'type', 'item_id', 'barcode', 'qty']);
        foreach ($pd as $d) {
            $oid = (int) $d->ob_reference_id; if (!isset($out[$oid])) continue;
            if (strtolower($d->type) === 'carton') $out[$oid]['cartons'][$d->barcode] = ($out[$oid]['cartons'][$d->barcode] ?? 0) - (float) $d->qty;
            else $out[$oid]['items'][$d->item_id] = ($out[$oid]['items'][$d->item_id] ?? 0) - (float) $d->qty;
        }
        // delivered (or loading) directly
        $dd = DeliveryDetail::where((new DeliveryDetail)->qualifyColumn('store_id'), $sid)->whereIn('order_id', $obs->keys())
            ->when($exceptDelivery, fn ($q) => $q->where('delivery_master_id', '!=', $exceptDelivery))->get(['order_id', 'type', 'carton_barcode', 'item_id', 'pallet_id', 'qty']);
        $palletOut = [];
        foreach ($dd as $d) {
            $oid = (int) $d->order_id; $t = strtolower((string) $d->type);
            if ($t === 'carton') $out[$oid]['cartons'][$d->carton_barcode] = ($out[$oid]['cartons'][$d->carton_barcode] ?? 0) - (float) $d->qty;
            elseif ($t === 'item') $out[$oid]['items'][$d->item_id] = ($out[$oid]['items'][$d->item_id] ?? 0) - (float) $d->qty;
            elseif ($t === 'pallet') $palletOut[(int) $d->pallet_id] = true;
        }
        // pallets not yet loaded
        $pallets = Palletization::whereIn('id', $pd->pluck('palletization_id')->merge($exceptPallet ? [] : [])->unique())->pluck('pallet_no', 'id');
        foreach ($pd as $d) {
            if (isset($palletOut[(int) $d->palletization_id])) continue;
            $out[(int) $d->ob_reference_id]['pallets'][(int) $d->palletization_id] = $pallets[$d->palletization_id] ?? ('#' . $d->palletization_id);
        }
        foreach ($out as &$o) {
            $o['cartons'] = array_filter($o['cartons'], fn ($v) => $v > 0.0005);
            $o['items'] = array_filter($o['items'], fn ($v) => $v > 0.0005);
        }
        unset($o);
        return $out;
    }

    /** The same, shaped for the select boxes of the palletization / delivery forms. */
    private function wms_availForForms(?int $exceptPallet = null, ?int $exceptDelivery = null, array $keepOrders = []): array
    {
        $a = $this->wms_orderAvail([], $exceptPallet, $exceptDelivery);
        $names = Product::whereIn('id', collect($a)->flatMap(fn ($o) => array_keys($o['items']))->unique())->pluck('name', 'id');
        $q = fn ($v) => $this->wms_q($v);
        $res = [];
        foreach ($a as $oid => $o) {
            if (!$o['cartons'] && !$o['items'] && !$o['pallets'] && !in_array($oid, $keepOrders)) continue;
            $res[$oid] = ['doc' => $o['doc'],
                'carton' => collect($o['cartons'])->map(fn ($v, $k) => ['v' => (string) $k, 'l' => $k . ' · ' . $q($v) . ' left', 'max' => (float) $v])->values(),
                'item' => collect($o['items'])->map(fn ($v, $k) => ['v' => (string) $k, 'l' => ($names[$k] ?? 'Item #' . $k) . ' · ' . $q($v) . ' loose', 'max' => (float) $v])->values(),
                'pallet' => collect($o['pallets'])->map(fn ($v, $k) => ['v' => (string) $k, 'l' => $v, 'max' => 1])->values()];
        }
        return $res;
    }


    // ---------------- Bin shift: the customer's free stock in a bin (2026-11-12) ----------------
    public function wms_binShiftLots(Request $request)
    {
        $cid = (int) $request->customer_id; $bin = (int) $request->bin_id; $except = (int) $request->except_id;
        if (!$cid || !$bin) return response()->json(['lines' => []]);
        $lots = $this->wms_lots($cid)->where('bin_id', $bin)->get(['id', 'item_id', 'unit', 'batch', 'expiry', 'in_qty', 'out_qty', 'booked_qty']);
        $free = $lots->mapWithKeys(fn ($l) => [$l->id => (float) $l->in_qty - (float) $l->out_qty - (float) $l->booked_qty])->all();
        if ($except) {   // editing: what this shift took from the bin is free again
            foreach (WMSstocktransaction::where('store_id', $this->wms_sid())->where('transaction_type', 'BinShift')->where('transaction_id', $except)
                         ->where('in_qty', '>', 0)->whereNotNull('source_lot_id')->get(['source_lot_id', 'in_qty']) as $m) {
                if (isset($free[$m->source_lot_id])) $free[$m->source_lot_id] += (float) $m->in_qty;
            }
        }
        $names = Product::whereIn('id', $lots->pluck('item_id'))->pluck('name', 'id');
        $units = Unit::whereIn('id', $lots->pluck('unit')->filter())->pluck('name', 'id');
        $out = [];
        foreach ($lots as $l) {
            $f = (float) $free[$l->id]; if ($f <= 0.0005) continue;
            $exp = $l->expiry ? Carbon::parse($l->expiry)->toDateString() : '';
            $k = $l->item_id . '|' . ($l->batch ?? '') . '|' . $exp;
            $out[$k] ??= ['key' => $k, 'product_id' => $l->item_id, 'name' => $names[$l->item_id] ?? 'Item #' . $l->item_id, 'unit' => $l->unit, 'unit_name' => $units[$l->unit] ?? '',
                'batch' => $l->batch ?? '', 'expiry' => $exp, 'free' => 0];
            $out[$k]['free'] += $f;
        }
        return response()->json(['lines' => array_values(collect($out)->sortBy('name')->all())]);
    }


    /** First (base) unit set up for an item. */
    private function wms_baseUnit($productId)
    {
        return $productId ? ProductDetail::where('product_id', $productId)->orderBy('id')->value('unit') : null;
    }

    /** Unit of a put-away row: the receipt line's unit, else the item's base unit. */
    private function wms_rowUnit(array $row)
    {
        $u = !empty($row['detail_id']) ? ReceiveAsnDetail::whereKey($row['detail_id'])->value('unit') : null;
        return $u ?: $this->wms_baseUnit($row['item_id'] ?? null);
    }


    // ======================================================================
    // ContainerTypeMasterController (merged 2026-11-16) -- methods prefixed containerType_
    // ======================================================================

public function containerType_index()
    {
        $containers = ContainerMaster::store()->get();
        return view('container_master.index', compact('containers'));
    }

public function containerType_create()
    {
        return view('container_master.create');
    }

public function containerType_store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate container creation on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.')
            ->withInput();
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'container_master_create',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($inserted === 0) {
        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
        $message = ($existing && $existing->result_invoice_no)
            ? 'This container was already created (ID: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
            : 'This container creation request was already processed. Duplicate request ignored.';

        return redirect()->route('container_master.index')->with('info', $message);
    }

    try {
        $container = ContainerMaster::create([
            'name' => $request->name,
            'store_id' => Auth::user()->store_id,
            'user_id' => Auth::user()->id,
        ]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $container->id,
                'updated_at'        => now(),
            ]);

        return redirect()->route('container_master.index')->with('success', 'Container added successfully.');

    } catch (\Exception $e) {
        // Delete the token record since the transaction failed
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        return back()->withInput()->with('error', 'Failed to create container: ' . $e->getMessage());
    }
}

/** (2026-11-16) edit / rename a container type (the old controller had no edit) */
public function containerType_edit($id)
{
    $container = ContainerMaster::store()->findOrFail($id);
    return view('container_master.edit', compact('container'));
}

public function containerType_update(Request $request, $id)
{
    $request->validate(['name' => 'required|string|max:255']);
    $container = ContainerMaster::store()->findOrFail($id);
    $dup = ContainerMaster::store()->where('name', $request->name)->where('id', '!=', $container->id)->exists();
    if ($dup) {
        return back()->withInput()->with('error', 'A container type named ' . $request->name . ' already exists.');
    }
    $container->update(['name' => $request->name]);
    return redirect()->route('container_master.index')->with('success', 'Container type updated.');
}

public function containerType_destroy(Request $request, $id)
{
    // ✅ IDEMPOTENCY GUARD — blocks duplicate container deletion on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return redirect()->back()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'container_master_delete',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if ($inserted === 0) {
        $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();
        $message = ($existing && $existing->result_invoice_no)
            ? 'This container was already deleted (ID: ' . $existing->result_invoice_no . '). Duplicate request ignored.'
            : 'This container deletion request was already processed. Duplicate request ignored.';

        return redirect()->route('container_master.index')->with('info', $message);
    }

    try {
        $container = ContainerMaster::store()->findOrFail($id);   // (2026-11-16) own store only

        // ✅ Record the result on the token BEFORE deleting
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $container->id,
                'updated_at'        => now(),
            ]);

        $container->delete();

        return redirect()->route('container_master.index')->with('success', 'Container deleted successfully.');

    } catch (\Exception $e) {
        // Delete the token record since the transaction failed
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();
        return back()->with('error', 'Failed to delete container: ' . $e->getMessage());
    }
}

    // ======================================================================
    // VasActivityController (merged 2026-11-16) -- methods prefixed vasActivity_
    // ======================================================================

public function vasActivity_index()
    {
        $activities = VasActivity::Store()->get();

        return view('vas-activity.index', compact('activities'));
    }

public function vasActivity_create()
    {
        return view('vas-activity.create');
    }

public function vasActivity_store(Request $request)
{
    $request->validate([
        'name' => 'required|max:255',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate create on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "VAS Activity already created (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This creation request was already processed. Duplicate request ignored.';

        return redirect()->route('vas-activity.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'vas_activity_create',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $activity = VasActivity::create([
            'name'     => $request->name,
            'store_id' => Auth::user()->store_id,
            'user_id'  => Auth::id(),
        ]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $activity->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('vas-activity.index')
            ->with('success', 'VAS Activity created successfully');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return back()->withInput()
            ->with('error', 'Error creating VAS Activity: ' . $e->getMessage());
    }
}

public function vasActivity_edit($id)
    {
        $activity = VasActivity::Store()->findOrFail($id);

        return view('vas-activity.edit', compact('activity'));
    }

public function vasActivity_update(Request $request, $id)
{
    $request->validate([
        'name' => 'required|max:255',
    ]);

    // ✅ IDEMPOTENCY GUARD — blocks duplicate update on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "VAS Activity already updated (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This update request was already processed. Duplicate request ignored.';

        return redirect()->route('vas-activity.index')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'vas_activity_update',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $activity = VasActivity::Store()->findOrFail($id);

        $activity->update([
            'name' => $request->name,
        ]);

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $activity->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('vas-activity.index')
            ->with('success', 'VAS Activity updated successfully');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return back()->withInput()
            ->with('error', 'Error updating VAS Activity: ' . $e->getMessage());
    }
}

public function vasActivity_destroy(Request $request, $id)
{
    // ✅ IDEMPOTENCY GUARD — blocks duplicate delete on double-click or retry.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "VAS Activity already deleted (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This delete request was already processed. Duplicate request ignored.';

        return back()->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'vas_activity_destroy',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $activity  = VasActivity::Store()->findOrFail($id);
        $deletedId = $activity->id;
        $activity->delete();

        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $deletedId,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return back()->with('success', 'VAS Activity deleted successfully');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return back()->with('error', 'Error deleting VAS Activity: ' . $e->getMessage());
    }
}

    // ======================================================================
    // VasDefinitionController (merged 2026-11-16) -- methods prefixed vasDef_
    // ======================================================================

public function vasDef_index(Request $request)
{
    try {
        // Get all VAS definitions with relationships
        $vasDefinitions = VasDefinition::with(['locationStore', 'activity'])
            ->store()
            ->orderBy('id', 'DESC')
            ->get();   // (2026-11-16) was paginate(25) - the modern list searches on the page

        return view('vas-definition.index', compact('vasDefinitions'));
    } catch (\Exception $e) {
        return redirect()->back()->withErrors(['error' => $e->getMessage()]);
    }
}

public function vasDef_create()
    {
        try {
            // Generate unique code
            $storeId = Auth::user()->store_id;
            $lastVas = VasDefinition::where('store_id', $storeId)->orderBy('id', 'DESC')->first();
          
            $code = InvoiceNumber::ReturnInvoice('vas_definition',Auth::user()->store_id);
            
          $products = Product::Store()
            ->where('product_type', 'finished') 
            ->orderBy('name', 'ASC')
            ->get();
            
            // Get stores with location = 'Store'
            $stores = Warehouse::where('store_id', $storeId)
                ->where('location', 'Store')
                ->orderBy('name', 'ASC')
                ->get();
            
            // Get VasActivities
            $activities = VasActivity::Store()->orderBy('name', 'ASC')->get();
            
            $units = Unit::Store()->orderBy('name', 'ASC')->get();
            
            return view('vas-definition.create', compact('code', 'products', 'stores', 'activities', 'units'));
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

public function vasDef_store(Request $request)
{
    $request->validate([
        'code'              => 'required',
        'name'              => 'required|string|max:255',
        'location_store_id' => 'nullable|exists:warehouse,id',
        'vas_activity_id'   => 'nullable|exists:vas_activities,id',
        'status'            => 'required|in:active,inactive',
    ]);

    // ✅ IDEMPOTENCY GUARD — placed BEFORE InvoiceNumber::ReturnInvoice()
    // so a duplicate submit never burns a vas_definition code.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "VAS Definition already created (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This creation request was already processed. Duplicate request ignored.';

        return redirect()->route('vas-definition.list')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'vas_definition_create',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $invoice_no = InvoiceNumber::nextInvoiceNumber('vas_definition', Auth::user()->store_id);   // (2026-11-18) claimed under a row lock (was a peek + a separate update)

        $vasDefinition = VasDefinition::create([
            'code'              => $invoice_no,
            'name'              => $request->name,
            'location_store_id' => $request->location_store_id,
            'vas_activity_id'   => $request->vas_activity_id,
            'status'            => $request->status,
            'store_id'          => Auth::user()->store_id,
            'user_id'           => Auth::user()->id,
        ]);

        // (2026-11-18) number already claimed by nextInvoiceNumber() above

        // Consumed items
        if ($request->has('consumed_product_id')) {
            foreach ($request->consumed_product_id as $key => $productId) {
                if (!empty($productId) && !empty($request->consumed_unit[$key] ?? null) && !empty($request->consumed_quantity[$key] ?? null)) {
                    VasDefinitionConsumed::create([
                        'vas_definition_id' => $vasDefinition->id,
                        'product_id'        => $productId,
                        'unit_id'           => $request->consumed_unit[$key],
                        'quantity'          => $request->consumed_quantity[$key],
                        'base_quantity'     => $request->consumed_quantity[$key],
                        'store_id'          => Auth::user()->store_id,
                        'user_id'           => Auth::user()->id,
                    ]);
                }
            }
        }

        // Produced items
        if ($request->has('produced_product_id')) {
            foreach ($request->produced_product_id as $key => $productId) {
                if (!empty($productId) && !empty($request->produced_unit[$key] ?? null) && !empty($request->produced_quantity[$key] ?? null)) {
                    VasDefinitionProduced::create([
                        'vas_definition_id' => $vasDefinition->id,
                        'product_id'        => $productId,
                        'unit_id'           => $request->produced_unit[$key],
                        'quantity'          => $request->produced_quantity[$key],
                        'base_quantity'     => $request->produced_quantity[$key],
                        'store_id'          => Auth::user()->store_id,
                        'user_id'           => Auth::user()->id,
                    ]);
                }
            }
        }

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $vasDefinition->code ?? $vasDefinition->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('vas-definition.list')->with('success', 'VAS Definition created successfully!');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return back()->withErrors(['error' => $e->getMessage()])->withInput();
    }
}

public function vasDef_view($id)
    {
        try {
            $vasDefinition = VasDefinition::with(['locationStore', 'activity', 'consumed.product', 'consumed.unit', 'produced.product', 'produced.unit'])
                ->store()
                ->findOrFail($id);
            
            return view('vas-definition.view', compact('vasDefinition'));
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

public function vasDef_edit($id)
    {
        try {
            $vasDefinition = VasDefinition::with(['consumed', 'produced'])
                ->store()
                ->findOrFail($id);
            
             $products = Product::Store()
            ->where('product_type', 'finished') 
            ->orderBy('name', 'ASC')
            ->get();
            
            $stores = Warehouse::where('store_id', Auth::user()->store_id)
                ->where('location', 'Store')
                ->orderBy('name', 'ASC')
                ->get();
            
            $activities = VasActivity::Store()->orderBy('name', 'ASC')->get();
            
            $units = Unit::Store()->orderBy('name', 'ASC')->get();
            
            return view('vas-definition.edit', compact('vasDefinition', 'products', 'stores', 'activities', 'units'));
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

public function vasDef_update(Request $request, $id)
{
    $vasDefinition = VasDefinition::store()->findOrFail($id);

    $request->validate([
        'code'              => 'required|unique:vas_definitions,code,' . $id,
        'name'              => 'required|string|max:255',
        'location_store_id' => 'nullable|exists:warehouse,id',
        'vas_activity_id'   => 'nullable|exists:vas_activities,id',
        'status'            => 'required|in:active,inactive',
    ]);

    // ✅ IDEMPOTENCY GUARD — placed BEFORE the wipe-and-reinsert of
    // VasDefinitionConsumed / VasDefinitionProduced.
    $idempotencyToken = $request->input('idempotency_token');

    if (empty($idempotencyToken)) {
        return back()->withInput()
            ->with('error', 'Missing idempotency token. Please refresh the page and try again.');
    }

    $existing = DB::table('idempotency_tokens')->where('token', $idempotencyToken)->first();

    if ($existing) {
        $message = $existing->result_invoice_no
            ? "VAS Definition already updated (Ref: {$existing->result_invoice_no}). Duplicate request ignored."
            : 'This update request was already processed. Duplicate request ignored.';

        return redirect()->route('vas-definition.list')->with('info', $message);
    }

    $inserted = DB::table('idempotency_tokens')->insertOrIgnore([
        'token'      => $idempotencyToken,
        'form_type'  => 'vas_definition_update',
        'store_id'   => Auth::user()->store_id,
        'user_id'    => Auth::id(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    if (!$inserted) {
        return back()->withInput()
            ->with('error', 'This submission is already being processed.');
    }

    DB::beginTransaction();
    try {
        $vasDefinition->update([
            'code'              => $request->code,
            'name'              => $request->name,
            'location_store_id' => $request->location_store_id,
            'vas_activity_id'   => $request->vas_activity_id,
            'status'            => $request->status,
        ]);

        VasDefinitionConsumed::where('vas_definition_id', $vasDefinition->id)->delete();
        VasDefinitionProduced::where('vas_definition_id', $vasDefinition->id)->delete();

        // Consumed items
        if ($request->has('consumed_product_id')) {
            foreach ($request->consumed_product_id as $key => $productId) {
                if (!empty($productId) && !empty($request->consumed_unit[$key] ?? null) && !empty($request->consumed_quantity[$key] ?? null)) {
                    VasDefinitionConsumed::create([
                        'vas_definition_id' => $vasDefinition->id,
                        'product_id'        => $productId,
                        'unit_id'           => $request->consumed_unit[$key],
                        'quantity'          => $request->consumed_quantity[$key],
                        'base_quantity'     => $request->consumed_quantity[$key],
                        'store_id'          => Auth::user()->store_id,
                        'user_id'           => Auth::user()->id,
                    ]);
                }
            }
        }

        // Produced items
        if ($request->has('produced_product_id')) {
            foreach ($request->produced_product_id as $key => $productId) {
                if (!empty($productId) && !empty($request->produced_unit[$key] ?? null) && !empty($request->produced_quantity[$key] ?? null)) {
                    VasDefinitionProduced::create([
                        'vas_definition_id' => $vasDefinition->id,
                        'product_id'        => $productId,
                        'unit_id'           => $request->produced_unit[$key],
                        'quantity'          => $request->produced_quantity[$key],
                        'base_quantity'     => $request->produced_quantity[$key],
                        'store_id'          => Auth::user()->store_id,
                        'user_id'           => Auth::user()->id,
                    ]);
                }
            }
        }

        // ✅ Record the result on the token
        DB::table('idempotency_tokens')
            ->where('token', $idempotencyToken)
            ->update([
                'result_invoice_no' => $vasDefinition->code ?? $vasDefinition->id,
                'updated_at'        => now(),
            ]);

        DB::commit();

        return redirect()->route('vas-definition.list')->with('success', 'VAS Definition updated successfully!');

    } catch (\Exception $e) {
        DB::rollBack();
        DB::table('idempotency_tokens')->where('token', $idempotencyToken)->delete();

        return back()->withErrors(['error' => $e->getMessage()])->withInput();
    }
}

public function vasDef_delete($id)
    {
        try {
            $vasDefinition = VasDefinition::store()->findOrFail($id);
            $vasDefinition->delete();
            
            return redirect()->back()->with('success', 'VAS Definition deleted successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

public function vasDef_getProductUnits($productId)
{
    try {
        // Fetch units from product_details table
        $productDetails = \App\Models\ProductDetail::where('product_id', $productId)
            ->with('unit')
            ->get();
        
        $units = $productDetails->map(function($detail) {
            return [
                'id' => $detail->unit->id,
                'name' => $detail->unit->name
            ];
        });
        
        return response()->json(['units' => $units]);
    } catch (\Exception $e) {
        return response()->json(['units' => [], 'error' => $e->getMessage()]);
    }
}
}
