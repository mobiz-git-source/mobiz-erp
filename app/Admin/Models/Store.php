<?php

namespace App\Admin\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Admin\Models\User;
class Store extends Model
{
    protected $table = 'store';
    protected $fillable = ['id','code','name','comapny_id','logo','address','emirate','country','contact_number','whatsapp_number','email','username','password','no_of_users','suscription_end_date','buffer_days','description','trn','invoice_heading','invoice_company_name','invoice_footer','status','allow_access','display_store_name','watermark_logo','qr','fax','name_ar','login_page_logo','ai_assistant','app_allowed'];
    use HasFactory,SoftDeletes;

    // (2026-12-01) a renewal or an "allow access" change takes effect at once (App\Http\Middleware\SubscriptionGate caches it)
    protected static function booted()
    {
        static::saved(fn ($s) => \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\SubscriptionGate::cacheKey((int) $s->id)));
    }
    public static function create_store($request,$image,$watermark,$qr,$loginlogo)
    {
      $data = $request->validated(); // Use validated data instead of all()
    $data['logo'] = $image;
    $data['watermark_logo'] = $watermark;
     $data['login_page_logo'] = $loginlogo;
    $data['qr'] = $qr;
     $data['address'] = $request->address;
    // (2026-12-07) country and emirate (they are not in the validated fields, so they were never saved on create)
    $data['country'] = $request->country;
    $data['emirate'] = $request->emirate;
    // (2026-12-09) AI assistant and mobile app, set here per company
    $data['ai_assistant'] = (int) $request->input('ai_assistant', 0) === 1 ? 1 : 0;
    if (\App\Support\StoreApp::hasColumn()) $data['app_allowed'] = (int) $request->input('app_allowed', 1) === 1 ? 1 : 0;
    
    // (2026-11-25) this used to stop here ("return self::create(...)"), so the company's admin login, its document
    // numbers and the next company code were never made and a new company could not log in.
    // The password is kept only as a hash (the login uses the users table).
    $plain = (string) $request->password;
    $data['password'] = Hash::make($plain);
    $store = self::create($data);
    $next = InvoiceNumber::where('bill_mode', 'new_company_code')->where('store_id', 0)->first();
    if ($next) { $next->bill_no = $next->bill_no + 1; $next->save(); }
    User::create([
        'name' => $request->name,
        'email' => strtolower(trim((string) $request->username)),
        'password' => Hash::make($plain),
        'is_shop_admin' => 1,
        'store_id' => $store->id,
    ]);
    self::seedNumbering($store);
    return $store;
    }

    /**
     * (2026-11-25) document numbering of a new company: the standard list below, plus every other numbering a running
     * company has (copied from the company with the most, counters at 0), so new modules are numbered from day one.
     */
    private static function seedNumbering($store): void
    {
        self::addNumbering($store->id, [
            'bill_type' => 'Van Stock Request',
            'bill_mode' => 'van_stock_request',
            'bill_no' => 0,
            'bill_prefix' => 'VS',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Offload Request',
            'bill_mode' => 'Offload_request',
            'bill_no' => 0,
            'bill_prefix' => 'OL',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Sales Invoice',
            'bill_mode' => 'sales_invoice',
            'bill_no' => 0,
            'bill_prefix' => 'SI',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Purchase Return',
            'bill_mode' => 'purchase_return',
            'bill_no' => 0,
            'bill_prefix' => 'PR',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Sales Return',
            'bill_mode' => 'sales_return',
            'bill_no' => 0,
            'bill_prefix' => 'SR',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Sales Order',
            'bill_mode' => 'sales_order',
            'bill_no' => 0,
            'bill_prefix' => 'SO',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Customer Code Generation',
            'bill_mode' => 'customer_code_generation',
            'bill_no' => 0,
            'bill_prefix' => 'AR',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Receipt Voucher',
            'bill_mode' => 'receipt_voucher',
            'bill_no' => 0,
            'bill_prefix' => 'RV',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Expense Voucher',
            'bill_mode' => 'expense_voucher',
            'bill_no' => 0,
            'bill_prefix' => 'EX',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Day Close',
            'bill_mode' => 'day_close',
            'bill_no' => 0,
            'bill_prefix' => 'DC',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Supplier Code Generation',
            'bill_mode' => 'supplier_code_generation',
            'bill_no' => 0,
            'bill_prefix' => 'AP',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Payment Voucher',
            'bill_mode' => 'payment_voucher',
            'bill_no' => 0,
            'bill_prefix' => 'AP',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Sales Return',
            'bill_mode' => 'sales_return',
            'bill_no' => 0,
            'bill_prefix' => 'SR',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Pick List',
            'bill_mode' => 'pick_list',
            'bill_no' => 0,
            'bill_prefix' => 'PL',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Van Transfer',
            'bill_mode' => 'van_transfar',
            'bill_no' => 0,
            'bill_prefix' => 'VT',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Petty Cash',
            'bill_mode' => 'petty_cash',
            'bill_no' => 0,
            'bill_prefix' => 'PC',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'BOM',
            'bill_mode' => 'bom',
            'bill_no' => 0,
            'bill_prefix' => 'BOM',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Production',
            'bill_mode' => 'production',
            'bill_no' => 0,
            'bill_prefix' => 'PRO',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Stock Take',
            'bill_mode' => 'stock_take',
            'bill_no' => 0,
            'bill_prefix' => 'ST',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        self::addNumbering($store->id, [
            'bill_type' => 'Group Receipt',
            'bill_mode' => 'group_receipt',
            'bill_no' => 0,
            'bill_prefix' => 'GR',
            'store_id'=>$store->id,
            'financial_year'=>1,
        ]);
        $tpl = \Illuminate\Support\Facades\DB::table('invoice_numbers')->where('store_id', '>', 0)->where('store_id', '!=', $store->id)
            ->groupBy('store_id')->selectRaw('store_id, COUNT(*) c')->orderByDesc('c')->value('store_id');
        if ($tpl) {
            $have = InvoiceNumber::where('store_id', $store->id)->pluck('bill_mode')->flip();
            foreach (InvoiceNumber::where('store_id', $tpl)->get(['bill_type', 'bill_mode', 'bill_prefix']) as $r) {
                if ($have->has($r->bill_mode)) continue;
                self::addNumbering($store->id, ['bill_type' => $r->bill_type, 'bill_mode' => $r->bill_mode, 'bill_no' => 0, 'bill_prefix' => $r->bill_prefix,
                    'store_id' => $store->id, 'financial_year' => 1]);
                $have[$r->bill_mode] = 1;
            }
        }
    }

    /**
     * (2026-11-25) one numbering row, unless the company already has it. A prefix may be used once per company
     * (unique key store + prefix): when it is taken (e.g. AP for both supplier codes and payment vouchers), the
     * row gets the prefix with a number added (AP2, AP3 …), which can be changed later in the company's setup.
     */
    private static function addNumbering(int $storeId, array $row): void
    {
        if (InvoiceNumber::where('store_id', $storeId)->where('bill_mode', $row['bill_mode'])->exists()) return;
        $base = (string) ($row['bill_prefix'] ?? '');
        $prefix = $base; $n = 1;
        while (InvoiceNumber::where('store_id', $storeId)->where('bill_prefix', $prefix)->exists()) { $n++; $prefix = $base . $n; }
        InvoiceNumber::create(['bill_type' => $row['bill_type'], 'bill_mode' => $row['bill_mode'], 'bill_no' => 0, 'bill_prefix' => $prefix,
            'store_id' => $storeId, 'financial_year' => 1]);
    }

   public static function update_store($request, $store, $image, $watermark,$qr,$loginlogo)
{
    $data = $request->validated(); // Use validated data instead of all()
    $data['logo'] = $image;
    $data['watermark_logo'] = $watermark;
     $data['login_page_logo'] = $loginlogo;
    $data['qr'] = $qr;
    $data['address'] = $request->address;
    $data['description'] = $request->description;
     $data['whatsapp_number'] = $request->whatsapp_number;
     $data['trn'] = $request->trn;
     $data['invoice_heading'] = $request->invoice_heading;
     $data['invoice_footer'] = $request->invoice_footer;
     $data['display_store_name'] = $request->display_store_name;
          $data['invoice_company_name'] = $request->invoice_company_name;

      $data['status'] = $request->status;
       $data['emirate'] = $request->emirate;
       $data['country'] = $request->country;   // (2026-12-07) was never saved (not in the validated fields)
        $data['email'] = $request->email;
      $data['fax'] = $request->fax;
        $data['contact_number'] = $request->contact_number;
              $data['name_ar'] = $request->name_ar;
               $data['allow_access'] = $request->allow_access;
               // (2026-12-09) AI assistant and mobile app, set here per company
               if ($request->has('ai_assistant')) $data['ai_assistant'] = (int) $request->ai_assistant === 1 ? 1 : 0;
               if ($request->has('app_allowed') && \App\Support\StoreApp::hasColumn()) $data['app_allowed'] = (int) $request->app_allowed === 1 ? 1 : 0;

    $store->update($data);
}
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    public function scopeDeactive($query)
    {
         return $query->where('status',0)->orderBy('id', 'asc');
    }
    public function companyType(){
        
        return $this->hasMany(CompanyType::class,'id','comapny_id');
     }
     public function branches()
{
    return $this->hasMany(Branch::class);
}
}
