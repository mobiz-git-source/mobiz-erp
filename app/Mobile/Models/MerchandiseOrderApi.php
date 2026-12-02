<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class MerchandiseOrderApi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'merchandise_order';

    protected $fillable = [
        'id',
        'customer_id',
        'bill_mode',
        'in_date',
        'in_time',
        'invoice_no',
        'delivery_no',
        'order_type',
        'if_vat',
        'van_id',
        'user_id',
        'store_id',
        'scheduled_date',
        'schedule_date',
        'status',
        'po_reference',
        'delivery_location',
        'delivery_note_create',
        'delivery_note',
        'driver_id',
        'deliverd',
        'delivery_loading',
        'convert_to_sale',
        'convert_to_picklist',
        'pick_list_id',
        'day_close',
        'close_status',
        'day_close_id',
        'customer_order_no',
        'customer_order_date',
        'narration',
    ];

    protected $casts = [
        'in_date' => 'date:Y-m-d',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function create_merchandise_order($request)
    {
        $request['in_date'] = Carbon::now()->toDateString();
        $request['in_time'] = date('H:i:s');

        $invoice_no = ApiInvoiceNumber::ReturnInvoice('merchandise_order', $request->store_id);
        $request['invoice_no'] = $invoice_no;
        $request['status'] = 1;

        $customer = Customer::find($request->customer_id);
        $request['bill_mode'] = $customer->payment_terms;

        $request['delivery_note_create'] = 0;
        $request['delivery_note'] = null;
        $request['driver_id'] = null;
        $request['schedule_date'] = null;
        $request['deliverd'] = 0;
        $request['delivery_loading'] = 0;

        $master = self::create($request->all());
        $master = self::find($master->id);

        foreach ($request->input('item_id') as $key => $val) {
            $detail = new MerchandiseOrderDetailApi;
            $detail->goods_out_id = $master->id;
            $detail->item_id = $val;
            $detail->unit = $request->input('unit')[$key];
            $detail->quantity = $request->input('quantity')[$key];
            $detail->product_type = $request->input('product_type')[$key];
            $detail->convert_qty = 0;
            $detail->van_id = $request->van_id;
            $detail->user_id = $request->user_id;
            $detail->customer_id = $request->customer_id;
            $detail->in_date = Carbon::now()->toDateString();
            $detail->store_id = $request->store_id;
            $detail->status = 1;
            $detail->description = $request->input('description')[$key] ?? null;
            $detail->save();
        }

        ApiInvoiceNumber::updateinvoiceNumber('merchandise_order', $request->store_id);

        return self::find($master->id);
    }

 public static function update_goods_out($request, $goods_out)
    {
        $request['store_id'] = Auth::user()->store_id;
        $goods_out->update($request->all());
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1)->orderBy('id', 'asc');
    }


public function detail()
{
    return $this->hasMany(
        MerchandiseOrderDetailApi::class,
        'goods_out_id',
        'id'
    )
    ->leftJoin(
        'products',
        'products.id',
        '=',
        'merchandise_order_detail.item_id'
    )
    ->leftJoin(
        'units',
        'units.id',
        '=',
        'merchandise_order_detail.unit'
    )
    ->leftJoin(
        'product_type',
        'product_type.id',
        '=',
        'merchandise_order_detail.product_type'
    )
    ->select(
        'merchandise_order_detail.*',
        'products.name as product_name',
        'products.code as product_code',
        'units.name as unit_name',
        'product_type.name as product_type_name'
    );
}


  public function customer()
{
    return $this->belongsTo(Customer::class, 'customer_id', 'id');
}

public function van()
{
    return $this->belongsTo(Van::class, 'van_id', 'id');
}

public function store()
{
    return $this->belongsTo(Store::class, 'store_id', 'id');
}

public function user()
{
    return $this->belongsTo(User::class, 'user_id', 'id');
}

    public function scopeStore($query, $store)
    {
        return $query->where('merchandise_order.store_id', $store);
    }

    public function scopeCustomerData($query, $customer)
    {
        return $query->where('customer_id', $customer);
    }

    public function scopeIndate($query, $date)
    {
        return $query->where('in_date', $date);
    }

    public function scopeVan($query, $van)
    {
        return $query->where('van_id', $van);
    }

    

    public function scopeLast15Days($query)
    {
        return $query->where('in_date', '>=', now()->subDays(15));
    }
    
}