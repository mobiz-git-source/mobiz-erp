<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class ProformaOrderApi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'proforma_order';

    protected $fillable = [
        'id',
        'customer_id',
        'bill_mode',
        'in_date',
        'in_time',
        'invoice_no',
        'delivery_no',
        'other_charge',
        'discount',
        'discount_type',
        'round_off',
        'total',
        'total_tax',
        'grand_total',
        'receipt',
        'balance',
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

    public static function create_proforma_order($request)
    {
        $request['in_date'] = Carbon::now()->toDateString();
        $request['in_time'] = date('H:i:s');

        $invoice_no = ApiInvoiceNumber::ReturnInvoice('proforma_order', $request->store_id);
        $request['invoice_no'] = $invoice_no;
        $request['status'] = 1;

        if ($request->discount_type == 'percentage') {
            $discount = ($request->total * $request->discount) / 100;
        } else {
            $discount = $request->discount;
        }

        $request['discount'] = $discount;
        $request['discounted_amount'] = $request->total - $discount;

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
            $qty = $request->input('quantity')[$key];
            $mrp = $request->input('mrp')[$key];
            $taxable = ($qty * $mrp);

            if ($master->if_vat == 1) {
                $product = Product::find($val);
                $percentage = $product->tax_percentage;
                $tax_amount = $taxable * $percentage / 100;
                $tax_amount = round($tax_amount, 2);
                $payble = $taxable + $tax_amount;
            } else {
                $taxable = 0;
                $tax_amount = 0;
                $payble = ($qty * $mrp);
            }

            $type = $request->input('product_type')[$key];

            $detail = new ProformaOrderDetailApi;
            $detail->goods_out_id = $master->id;
            $detail->item_id = $val;
            $detail->unit = $request->input('unit')[$key];
            $detail->quantity = $request->input('quantity')[$key];
            $detail->product_type = $request->input('product_type')[$key];

            if ($type == 2) {
                $detail->mrp = 0;
                $detail->taxable = 0;
                $detail->tax_amt = 0;
                $detail->amount = 0;
            } else {
                $detail->mrp = $request->input('mrp')[$key];
                $detail->taxable = $taxable;
                $detail->tax_amt = $tax_amount;
                $detail->amount = $payble;
            }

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

        ApiInvoiceNumber::updateinvoiceNumber('proforma_order', $request->store_id);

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
        return $this->hasMany(ProformaOrderDetailApi::class, 'goods_out_id')
            ->join('products', 'products.id', '=', 'proforma_order_detail.item_id')
            ->join('units', 'units.id', '=', 'proforma_order_detail.unit')
            ->join('product_type', 'product_type.id', '=', 'proforma_order_detail.product_type')
            ->join('taxes', 'taxes.id', '=', 'products.tax_id')
            ->select(
                'proforma_order_detail.*',
                'products.*',
                'units.name as unit',
                'taxes.percentage',
                'product_type.name as product_type'
            );
    }

    public function customer()
    {
        return $this->hasMany(Customer::class, 'id', 'customer_id');
    }

    public function scopeStore($query, $store)
    {
        return $query->where('proforma_order.store_id', $store);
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

    public function van()
    {
        return $this->hasMany(Van::class, 'id', 'van_id');
    }

    public function store()
    {
        return $this->hasMany(Store::class, 'id', 'store_id');
    }

    public function user()
    {
        return $this->hasMany(User::class, 'id', 'user_id');
    }

    public function scopeLast15Days($query)
    {
        return $query->where('in_date', '>=', now()->subDays(15));
    }
}