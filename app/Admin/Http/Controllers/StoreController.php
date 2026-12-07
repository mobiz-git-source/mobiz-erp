<?php

namespace App\Admin\Http\Controllers;

use Illuminate\Http\Request;
use App\Admin\Models\CompanyType;
use App\Admin\Models\Store;
use App\Admin\Models\Renewal;
use App\Admin\Models\Province;
use App\Admin\Http\Requests\StoreRequest;
use App\Admin\Http\Requests\StoreUpdateRequest;
use App\Admin\Http\Requests\RenewelRequest;
use DB;
use Carbon\Carbon;
use App\Admin\Helper\File;
use App\Admin\Models\InvoiceNumber;
use App\Admin\Models\StoreSettings;
use App\Admin\Models\User;
use App\Admin\Models\SystemSetup;
class StoreController extends Controller
{
    use File;
    //
    public function invoice_no(){
        try {
             
                  return $invoice_no =  InvoiceNumber::ReturnInvoice('new_company_code',0);
                  } catch (\Exception $e) {
         
            return $e->getMessage();
          }
                 }
    public function index()
    {
        try {
            $store = Store::with('companyType')->orderBy('name')->get();
            // (2026-11-25) company dashboard: users per company, group links, last login
            $users = DB::table('users')->when(\Illuminate\Support\Facades\Schema::hasColumn('users', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->groupBy('store_id')->selectRaw('store_id, COUNT(*) n')->pluck('n', 'store_id');
            $members = \Illuminate\Support\Facades\Schema::hasTable('company_group_members')
                ? DB::table('company_group_members')->get(['group_store_id', 'member_store_id']) : collect();
            $lastLogin = \Illuminate\Support\Facades\Schema::hasTable('user_login_history')
                ? DB::table('user_login_history')->groupBy('store_id')->selectRaw('store_id, MAX(login_at) t')->pluck('t', 'store_id') : collect();
        return view('admin::store.index',['store'=>$store, 'users' => $users, 'groupOf' => $members->pluck('group_store_id', 'member_store_id'),
            'membersOf' => $members->groupBy('group_store_id')->map(fn ($g) => $g->pluck('member_store_id')->all()), 'lastLogin' => $lastLogin]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }

    public function create() 
    {
        try {
            
            $province=Province::orderBy('name')->get();
            $countries=\App\Admin\Models\Country::orderBy('name')->get();   // (2026-12-07) Mobiz's list, country -> its emirates
            $CompanyType=CompanyType::Active()->get();
        $groupCandidates = \App\Admin\Http\Controllers\GroupCompanyController::candidates();   // (2026-11-25)
        return view('admin::store.create',['company'=>$CompanyType,'code'=>$this->invoice_no(),'province'=>$province,'countries'=>$countries,'groupCandidates'=>$groupCandidates]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
   public function store(StoreRequest $request)
{
    try {
        // Handle logo image
        if ($request->hasFile('image')) {
            $path = 'uploads/store';
            $image = $this->file($request->file('image'), $path);
            if (empty($image) || !is_string($image)) {
                $image = 'default.jpg';
            }
        } else {
            $image = 'default.jpg';
        }

        // Handle watermark logo (use different variable name)
        if ($request->hasFile('watermark_logo')) {
            $path = 'uploads/store';
            $watermark = $this->file($request->file('watermark_logo'), $path);
            // Check if file upload was successful
            if (empty($watermark) || !is_string($watermark) || str_contains($watermark, 'tmp')) {
                $watermark = 'default.jpg';
            }
        } else {
            $watermark = 'default.jpg';
        }
        if ($request->hasFile('qr')) {
    $path = 'uploads/store';
    $qr = $this->file($request->file('qr'), $path);

    if (empty($qr) || !is_string($qr) || str_contains($qr, 'tmp')) {
        $qr = 'default.jpg';
    }
} else {
    $qr = 'default.jpg';
}
 if ($request->hasFile('login_page_logo')) {
    $path = 'uploads/store';
    $loginlogo = $this->file($request->file('login_page_logo'), $path);

    if (empty($loginlogo) || !is_string($loginlogo) || str_contains($loginlogo, 'tmp')) {
        $loginlogo = 'default.jpg';
    }
} else {
    $loginlogo = 'default.jpg';
}
        
        $made = null;
        DB::transaction(function () use ($request, $image, $watermark,$qr,$loginlogo, &$made) {
            $made = Store::create_store($request, $image, $watermark,$qr,$loginlogo);
            // (2026-11-25) a group company and its members, straight from the create page
            if ($request->boolean('is_group')) {
                $err = \App\Admin\Http\Controllers\GroupCompanyController::saveGroup((int) $made->id, true, (array) $request->input('members', []));
                if ($err) throw new \RuntimeException($err);
            }
        }); 
        
        return redirect()->route('admin.store.index')->with('success', 'Company "' . $made->name . '" created. Its admin can log in with ' . $made->username . '.'
            . ($request->boolean('is_group') ? ' It is a group: tick its Group menus in Menu.' : ' Tick its menus in Menu.'));
    } catch (\Exception $e) {
        // (2026-11-25) keep what was typed (files and the password must be chosen again)
        return back()->withInput($request->except(['password', 'image', 'watermark_logo', 'qr', 'login_page_logo']))
            ->with('error', 'Failed to create store: ' . $e->getMessage());
    }     
}
    public function edit(Store $store) 
    {

        try {
            $province=Province::orderBy('name')->get();
            $countries=\App\Admin\Models\Country::orderBy('name')->get();   // (2026-12-07) Mobiz's list, country -> its emirates
            $CompanyType=CompanyType::Active()->get();
            $groupCandidates = \App\Admin\Http\Controllers\GroupCompanyController::candidates((int) $store->id);   // (2026-11-25)
            $groupMembers = \Illuminate\Support\Facades\Schema::hasTable('company_group_members')
                ? DB::table('company_group_members')->where('group_store_id', $store->id)->pluck('member_store_id')->all() : [];
            $memberOf = \Illuminate\Support\Facades\Schema::hasTable('company_group_members')
                ? DB::table('company_group_members as m')->join('store as s', 's.id', '=', 'm.group_store_id')->where('m.member_store_id', $store->id)->value('s.name') : null;
            return view('admin::store.edit', [
                'store' => $store,'company'=>$CompanyType,'province'=>$province,'countries'=>$countries,
                'groupCandidates' => $groupCandidates, 'groupMembers' => $groupMembers, 'memberOf' => $memberOf,
            ]);
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
  public function update(StoreUpdateRequest $request, Store $store)
{
    try {
        // Handle logo image
        if ($request->hasFile('image')) {
            $path = 'uploads/store';
            $image = $this->file($request->file('image'), $path);
            // If upload failed, keep existing
            if (empty($image) || !is_string($image)) {
                $image = $store->logo;
            }
        } else {
            $image = $store->logo;
        }

        // Handle watermark logo
        if ($request->hasFile('watermark_logo')) {
            $path = 'uploads/store';
            $watermark = $this->file($request->file('watermark_logo'), $path);
            // If upload failed, keep existing
            if (empty($watermark) || !is_string($watermark) || str_contains($watermark, 'tmp')) {
                $watermark = $store->watermark_logo;
            }
        } else {
            $watermark = $store->watermark_logo;
        }
        
         if ($request->hasFile('qr')) {
            $path = 'uploads/store';
            $qr = $this->file($request->file('qr'), $path);
            // If upload failed, keep existing
            if (empty($qr) || !is_string($qr) || str_contains($qr, 'tmp')) {
                $qr = $store->qr;
            }
        } else {
            $qr = $store->qr;
        }
        if ($request->hasFile('login_page_logo')) {
    $path = 'uploads/store';
    $loginlogo = $this->file($request->file('login_page_logo'), $path);

    if (empty($loginlogo) || !is_string($loginlogo) || str_contains($loginlogo, 'tmp')) {
        $loginlogo = $store->login_page_logo;
    }
} else {
    $loginlogo = $store->login_page_logo;
}
        DB::transaction(function () use ($request, $store, $image, $watermark,$qr,$loginlogo) {
            Store::update_store($request, $store, $image, $watermark,$qr,$loginlogo);
        }); 
        // (2026-11-25) group company and its members (the section is on the edit page only when the tables exist)
        if ($request->has('group_section')) {
            $err = \App\Admin\Http\Controllers\GroupCompanyController::saveGroup((int) $store->id, $request->boolean('is_group'), (array) $request->input('members', []));
            if ($err) return back()->withInput()->with('error', 'The company was saved, but not its group: ' . $err);
        }
        
        return redirect()->route('admin.store.index')->with('success', 'Store updated successfully');
    } catch (\Exception $e) {
        return back()->with('error', 'Failed to update store: ' . $e->getMessage());
    }    
} 
    public function destroy(Store $store) 
    {
       
        try {
            DB::transaction(function () use ($store) {
            $store->delete();
        }); 
            return redirect()->route('admin.store.index')->with('success','Store deleted successfully');
        } catch (\Exception $e) {
            return $e->getMessage();
          }
      
    }
    public function store_view( $id) 
    {
  
        try {
            
            $store=Store::find($id);
            $toDate = Carbon::parse($store->suscription_end_date);
            $fromDate = Carbon::parse(Carbon::now());
      if($store->suscription_end_date>=Carbon::now())
      { $pending_days =(int) abs($toDate->diffInDays($fromDate)); }
      else{$pending_days =(int) abs($toDate->diffInDays($fromDate));
        $pending_days =$pending_days*-1;}
            
            // $pending_days=Carbon::now()->subDays(7)->toDateString();
            return view('admin::store.view', [
                'store' => $store,'pending_days'=>$pending_days
            ]);
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
public function edit_settings($storeId)
{
    // (2026-12-01) company settings are now the first section of the one Setup page
    return redirect()->to(route('admin.store.setup', $storeId) . '#settings');
}

/** (2026-12-01) the old separate settings page, kept only for reference */
private function edit_settings_old($storeId)
{
    try {
        $settings = StoreSettings::where('store_id', $storeId)->first();
        
        $salesmen = User::whereIn('rol_id', [2, 5])
            ->where('store_id', $storeId) 
            ->get(['id', 'name', 'email']);
            
        return view('admin::store.settings', compact('settings', 'storeId', 'salesmen'));
    } catch (\Exception $e) {
        return $e->getMessage();
    }
}
    public function store_settings(Request $request)
    {
        $request->validate([
            'vat_no_vat' => 'required',
            'so_rate' => 'required',
            'sales_rate' => 'required',
            'attendance'=>'required',
            'discount' => 'required',
            'validate_qty_in_so' => 'required',
            'validate_qty_in_sales'=> 'required',
            'integration_type' => 'required',
            'so_integration' => 'required',
            'invoice_integration' => 'required',
            'salesman_wise_sales_order' => 'required',
            'recent_sales_order' => 'required',
            'sales_order_summary' => 'required',
            'recent_sales' => 'required',
            'salesman_wise_sales' => 'required',
            'sales_summary' => 'required',
            'sales_percentage_summary' => 'required',
            'printer'=>'required',
            'barcode_in_invoice' => 'required',
            'multibranch'=>'required',
            'account_posting'=>'required',
            'allow_new_product'=>'required',
            'allow_back_date'=>'required',
            'route_applicable' => 'required', 
             'invoice_no_format' => 'required', 


        ]);

        $settings = StoreSettings::updateOrCreate(
            ['store_id' => $request->store_id],
            [
                'vat_no_vat' => $request->vat_no_vat,
                'so_rate' => $request->so_rate,
                'sales_rate' => $request->sales_rate,
                'attendance'=>$request->attendance,
                'discount' => $request->discount,
                'validate_qty_in_so' => $request->validate_qty_in_so,
                'validate_qty_in_sales'=>$request->validate_qty_in_sales,
                'integration_type' => $request->integration_type,
                'so_integration' => $request->so_integration,
                'invoice_integration' => $request->invoice_integration,
                'auto_offload_for_return' => $request->auto_offload_for_return,
                'salesman_wise_sales_order' => $request->salesman_wise_sales_order,
                'recent_sales_order' => $request->recent_sales_order,
                'sales_order_summary' => $request->sales_order_summary,
                'sales_order_percentage_summary' => $request->sales_order_percentage_summary,
                'recent_sales' => $request->recent_sales,
                'salesman_wise_sales' => $request->salesman_wise_sales,
                'sales_summary' => $request->sales_summary,
                'sales_percentage_summary' => $request->sales_percentage_summary,
                'printer' => $request->printer,
                'barcode_in_invoice' => $request->barcode_in_invoice,
                'multibranch'=>$request->multibranch,
                'account_posting'=>$request->account_posting,
                'allow_new_product'=>$request->allow_new_product,
                'allow_back_date'=>$request->allow_back_date,
                'route_applicable' => $request->route_applicable, // Added field
                'invoice_no_format'   => $request->invoice_no_format,
                'qc_at_grn'   => $request->qc_at_grn,
                'slow_fast_moving_items'=> $request->slow_fast_moving_items,
            ] + (\Illuminate\Support\Facades\Schema::hasColumn('store_settings', 'inventory_required') && $request->has('inventory_required')
                    ? ['inventory_required' => $request->input('inventory_required') === 'Yes' ? 'Yes' : 'No'] : [])
        );

        return redirect()->to(route('admin.store.setup', $request->store_id) . '#settings')->with('success', 'Company settings saved.');
    }
    
    public function store_active( $id) 
    {
  
        try {
            $store=Store::find($id);
            $store->status=1;
            $store->save();
            return back();
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
    public function store_deactive( $id) 
    {
  
        try {
            $store=Store::find($id);
            $store->status=0;
            $store->save();
            return back();
            
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
    public function due_date()
    {
        try {
            $store = Store::where('suscription_end_date','<',Carbon::now())->get();
        return view('admin::store.due-date',['store'=>$store]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function buffer_days()
    {
        try {
            $stors = Store::Active()->where('suscription_end_date','>',Carbon::now())->get();
            $result=[];
            foreach ($stors as $key => $stor) {
                # code...
            $toDate = Carbon::parse($stor->suscription_end_date);
            $fromDate = Carbon::parse(Carbon::now());
            $pending_days =(int) abs($toDate->diffInDays($fromDate));
            if($stor->buffer_days>=$pending_days){
            $result[]=[$stor->id,$stor->name,$pending_days];
            }
              
            }
        
        return view('admin::store.buffer-days',['result'=>$result]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function active_store()
    {
        try {
            $store = Store::Active()->get();
        return view('admin::store.index',['store'=>$store]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function deactive_store()
    {
        try {
            $store = Store::Deactive()->get();
        return view('admin::store.index',['store'=>$store]);
    } catch (\Exception $e) {
        return $e->getMessage();
      }
    }
    public function store_renewal( $id) 
    {
  
        try {
            $store=Store::find($id);
            return view('admin::store.renewal',['store'=>$store]);
            
        } catch (\Exception $e) {
            return $e->getMessage();
          }
    }
    public function store_renewal_post(RenewelRequest $request)
    {
        try {
         
        DB::transaction(function () use ($request) {
            Renewal::create_renewel($request);
            $store=Store::find($request->store_id);
            $store->suscription_end_date=$request->suscription_end_date;
            $store->save();
        }); 
        return back();   
    } catch (\Exception $e) {
        return $e->getMessage();
      }     
    
    }
    
    public function store_setup($storeId)
{
    try {
        $store = Store::find($storeId);
        if (!$store) {
            return redirect()->route('admin.store.index')->with('error', 'Store not found');
        }
        
        $systemSetups = SystemSetup::where('store_id', $storeId)->orderBy('key')->get();

        // (2026-12-01) one Setup page: company settings (store_settings) + system setup keys picked from a list
        return view('admin::store.setup', [
            'store' => $store,
            'systemSetups' => $systemSetups,
            'settings' => StoreSettings::where('store_id', $storeId)->first(),
            'settingFields' => self::SETTING_FIELDS,
            'catalog' => self::setupCatalog(),
            'accounts' => \App\Admin\Models\AccountHead::where('store_id', $storeId)
                ->whereNull('deleted_at')
                ->get()]);
    } catch (\Exception $e) {
        return back()->with('error', $e->getMessage());
    }
}

public function update_system_setup(Request $request)
{
    try {
        $request->validate([
            'store_id' => 'required|exists:store,id',
            'key' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z][A-Za-z0-9_]*$/'],
            'value_type' => 'required|in:account,flag,number,string',
        ], ['key.regex' => 'A key is letters, digits and _ only (e.g. stock_check_in_invoicing).']);
        // (2026-12-01) keys come from the list (used by the ERP / app, or already set for a company); a brand-new key
        // only when "new key" was ticked on purpose. A listed key keeps its own type.
        $catalog = self::setupCatalog();
        if (!isset($catalog[$request->key]) && !$request->boolean('new_key')) {
            return back()->with('error', 'Unknown key "' . $request->key . '": pick a key from the list (or tick "New key" if the app really needs a new one).');
        }
        if (isset($catalog[$request->key]['type']) && $catalog[$request->key]['type'] && $catalog[$request->key]['type'] !== $request->value_type) {
            return back()->with('error', 'The key ' . $request->key . ' is a ' . $catalog[$request->key]['type'] . ' setting.');
        }
        
        DB::transaction(function () use ($request) {
            $setup = SystemSetup::updateOrCreate(
                [
                    'store_id' => $request->store_id,
                    'key' => $request->key
                ],
                [
                    'value_type' => $request->value_type,
                    'account_id' => $request->value_type == 'account' ? $request->account_id : null,
                    'flag_value' => $request->value_type == 'flag' ? $request->flag_value : null,
                    'number_value' => $request->value_type == 'number' ? $request->number_value : null,
                    'string_value' => $request->value_type == 'string' ? $request->string_value : null,
                    'description' => $request->description
                ]
            );
        });
        
        return redirect()->route('admin.store.setup', $request->store_id)
            ->with('success', 'System setup added/updated successfully');
    } catch (\Exception $e) {
        return back()->with('error', 'Failed to save system setup: ' . $e->getMessage());
    }
}

/**
 * (2026-12-01) the company settings (store_settings) on the Setup page: field => [label, [value => text, ...]]
 * The first choice is what a company without settings gets.
 */
public const SETTING_FIELDS = [
    'Sales' => [
        'vat_no_vat' => ['VAT / No VAT', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'so_rate' => ['SO rate', ['LastRate' => 'Last sale rate', 'Master' => 'Master']],
        'sales_rate' => ['Sales rate', ['LastRate' => 'Last sale rate', 'Master' => 'Master']],
        'discount' => ['Discount', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'validate_qty_in_so' => ['Validate qty in SO', ['No' => 'No', 'Yes' => 'Yes']],
        'validate_qty_in_sales' => ['Validate qty in sales', ['No' => 'No', 'Yes' => 'Yes']],
        'auto_offload_for_return' => ['Auto offload for return', ['No' => 'No', 'Yes' => 'Yes']],
        'barcode_in_invoice' => ['Barcode in invoice', ['No' => 'No', 'Yes' => 'Yes']],
        'invoice_no_format' => ['Invoice no format', ['without year' => 'Without year', 'with year' => 'With year']],
        'route_applicable' => ['Route applicable', ['Yes' => 'Yes', 'No' => 'No']],
        'allow_back_date' => ['Allow back date', ['No' => 'No', 'Yes' => 'Yes']],
        'allow_new_product' => ['Allow new product', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'printer' => ['Printer (app)', ['Bluetooth' => 'Bluetooth', 'Wifi' => 'Wifi']],
    ],
    'Dashboard (app)' => [
        'recent_sales_order' => ['Recent sales order', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'salesman_wise_sales_order' => ['Salesman wise sales order', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'sales_order_summary' => ['Sales order summary', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'sales_order_percentage_summary' => ['Sales order % summary', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'recent_sales' => ['Recent sales', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'salesman_wise_sales' => ['Salesman wise sales', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'sales_summary' => ['Sales summary', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'sales_percentage_summary' => ['Sales % summary', ['Disable' => 'Disable', 'Enable' => 'Enable']],
        'slow_fast_moving_items' => ['Slow & fast moving items', ['Disable' => 'Disable', 'Enable' => 'Enable']],
    ],
    'Accounts, stock & integration' => [
        'account_posting' => ['Account posting', ['No' => 'No', 'Yes' => 'Yes']],
        'inventory_required' => ['Inventory in ERP', ['No' => 'No', 'Yes' => 'Yes']],
        'multibranch' => ['Multi branch', ['No' => 'No', 'Yes' => 'Yes']],
        'qc_at_grn' => ['QC at GRN', ['Required ' => 'Required', 'Not Required' => 'Not Required']],
        'attendance' => ['Attendance', ['Required' => 'Required', 'NotRequired' => 'Not required']],
        'integration_type' => ['Integration type', ['NA' => 'NA', 'Tally' => 'Tally', 'Xact' => 'Xact']],
        'so_integration' => ['SO integration', ['NA' => 'NA', 'Yes' => 'Yes']],
        'invoice_integration' => ['Invoice integration', ['NA' => 'NA', 'Yes' => 'Yes']],
    ],
];

/**
 * (2026-12-01) the system setup keys the ERP reads (type, what it does, default, fixed choices), plus every key
 * already set for any company (the mobile app reads the whole list). key => [type, description, default, options, source]
 */
public const SETUP_KEYS = [
    'Trade_debtors' => ['account', 'Control account for customer balances (receivables)', null, null],
    'Trade_creditors' => ['account', 'Control account for supplier balances (payables)', null, null],
    'invoice_edit_allowed' => ['flag', 'Invoices can be edited after saving (no = only the narration)', 'no', null],
    'stock_check_in_invoicing' => ['flag', 'POS sale: check stock before selling', null, null],
    'restrict_creditors_from_bp' => ['flag', 'Business partner / customer list shows customers only (suppliers kept out)', 'no', null],
    'credit_documents_required' => ['flag', 'Credit customers need trade licence, VAT certificate and security cheque / application (no = optional)', 'yes', null],
    'material_request_pending_check' => ['flag', 'Material request: limit each material to the pending quantity of its production orders', 'no', null],
    'jobs_daily_digest' => ['flag', 'Jobs: morning email and app notice to each person with their overdue / today tasks, and to managers with the team and documents expiring (07:30)', 'no', null],
    'document_expiry_alerts' => ['flag', 'Documents: alert the responsible person (or admins) before a company document expires: at its reminder, 7 days, on the day and once after (08:15)', 'no', null],
    'trademark_renewal_reminders' => ['flag', 'Trademarks: email the client automatically 90, 60, 30 and 7 days before a renewal (needs the store email settings)', 'no', null],
    'restrict_marketing_notifications' => ['flag', 'No task status notifications to marketing managers', 'no', null],
    'sales_invoice_print_format' => ['string', 'Sales invoice print layout', 'classic', ['classic' => 'Classic', 'modern' => 'Modern']],
    'aging_buckets' => ['string', 'Ageing reports: age bucket cut-off days, comma separated (e.g. 30,60,90,120 = 0-30, 31-60, 61-90, 91-120, 120+)', '30,60,90,120', null],
];

public static function setupCatalog(): array
{
    $out = [];
    foreach (self::SETUP_KEYS as $k => [$type, $desc, $def, $opts]) {
        $out[$k] = ['type' => $type, 'description' => $desc, 'default' => $def, 'options' => $opts, 'source' => 'ERP'];
    }
    // keys set for any company that the ERP code does not name (read by the mobile app, or older features)
    foreach (SystemSetup::query()->select('key', DB::raw('MAX(value_type) as value_type'), DB::raw('MAX(description) as description'))
                 ->groupBy('key')->orderBy('key')->get() as $x) {
        if (!isset($out[$x->key])) {
            $out[$x->key] = ['type' => $x->value_type, 'description' => (string) $x->description, 'default' => null, 'options' => null, 'source' => 'In use'];
        }
    }
    ksort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return $out;
}

public function delete_system_setup($id)
{
    try {
        $setup = SystemSetup::find($id);
        if ($setup) {
            $storeId = $setup->store_id;
            $setup->delete();
            return redirect()->route('admin.store.setup', $storeId)
                ->with('success', 'System setup deleted successfully');
        }
        return back()->with('error', 'System setup not found');
    } catch (\Exception $e) {
        return back()->with('error', $e->getMessage());
    }
}
}
