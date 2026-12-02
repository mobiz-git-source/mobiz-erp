<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class DayCloseApi extends Model
{
    protected $table = 'day_close';
protected $fillable = [
    'in_date',
    'in_time',
    'invoice_no',
    'store_id',
    'van_id',
    'user_id',
    'scheduled',
    'visited',
    'not_visited',
    'visit_pending',
    'no_of_sales',
    'amount_of_sales',
    'no_of_order',
    'amount_of_order',
    'no_of_returns',
    'amount_of_returns',
    'collection_cash_amount',
    'collection_no_of_cheque',
    'collection_cheque_amount',
    'last_day_balance_amount',
    'last_day_balance_no_of_cheque',
    'last_day_balance_cheque_amount',
    'expense',
    'cash_deposited',
    'cash_hand_over',
    'no_of_cheque_deposited',
    'cheque_deposited_amount',
    'no_of_cheque_hand_over',
    'cheque_hand_over_amount',
    'balance_cash_in_hand',
    'no_of_cheque_in_hand',
    'cheque_amount_in_hand',
    'approvel'
];    use HasFactory,SoftDeletes;

    public static function create_dayclose($request)
    {
        $invoice_no =  ApiInvoiceNumber::ReturnInvoice('day_close',$request->store_id);
      $day_close=new self;
      $day_close->in_date=Carbon::now()->format('Y-m-d');
      $day_close->in_time= Carbon::now()->format('H:i:s');
      $day_close->store_id=$request->store_id;
      $day_close->van_id=$request->van_id;
      $day_close->user_id=$request->user_id;
      $day_close->scheduled=$request->scheduled;
      $day_close->visited=$request->visited;
      $day_close->not_visited=$request->not_visited;
      $day_close->visit_pending=$request->visit_pending;
      $day_close->no_of_sales=$request->no_of_sales;
      $day_close->amount_of_sales=$request->amount_of_sales;
      $day_close->no_of_order=$request->no_of_order;
      $day_close->amount_of_order=$request->amount_of_order;
      $day_close->no_of_returns=$request->no_of_returns;
      $day_close->amount_of_returns=$request->amount_of_returns;
      $day_close->collection_cash_amount=$request->collection_cash_amount;
      $day_close->collection_no_of_cheque=$request->collection_no_of_cheque;
      $day_close->collection_cheque_amount=$request->collection_cheque_amount;
      $day_close->last_day_balance_amount=$request->last_day_balance_amount;
      $day_close->last_day_balance_no_of_cheque=$request->last_day_balance_no_of_cheque;
      $day_close->last_day_balance_cheque_amount=$request->last_day_balance_cheque_amount;
      $day_close->expense=$request->expense;
      $day_close->cash_deposited=$request->cash_deposited;
      $day_close->cash_hand_over=$request->cash_hand_over;
      $day_close->no_of_cheque_deposited=$request->no_of_cheque_deposited;
       $day_close->cheque_deposited_amount=$request->cheque_deposited_amount;
       $day_close->no_of_cheque_hand_over=$request->no_of_cheque_hand_over;
       $day_close->cheque_hand_over_amount=$request->cheque_hand_over_amount;
       $day_close->balance_cash_in_hand=$request->balance_cash_in_hand;
       $day_close->no_of_cheque_in_hand=$request->no_of_cheque_in_hand;
       $day_close->cheque_amount_in_hand=$request->cheque_amount_in_hand;
       $day_close->invoice_no=$invoice_no;
       $day_close->save();


     if ($request->hasFile('document_name')) {
            
            $documents = $request->file('document_name');
            
            // Always treat as array - even for single file uploads
            if (!is_array($documents)) {
                $documents = [$documents];
            }

            $uploadedFilesCount = 0;
            
            foreach ($documents as $document) {
                if ($document && $document->isValid()) {
                    // Get original file name with extension
                    $originalFileName = $document->getClientOriginalName();
                    // (2026-11-20) documents and pictures only, and a plain file name (no spaces / odd characters)
                    $ext = strtolower(pathinfo($originalFileName, PATHINFO_EXTENSION) ?: (string) $document->guessExtension());
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif', 'bmp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'], true)) {
                        \Log::warning('App upload refused: file type not allowed', ['file' => $originalFileName, 'store_id' => $request->store_id ?? null]);
                        continue;
                    }
                    $base = trim(preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($originalFileName, PATHINFO_FILENAME)), '._') ?: 'file';
                    $originalFileName = substr($base, 0, 80) . '.' . $ext;
                    
                    // Correct destination path
                    $destinationPath = public_path('uploads/dayclosedocuments');

                    // Ensure directory exists
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0777, true);
                    }

                    // Check if file already exists and create unique name if needed
                    $fileNewName = $originalFileName;
                    $counter = 1;
                    $pathInfo = pathinfo($originalFileName);
                    
                    while (file_exists($destinationPath . '/' . $fileNewName)) {
                        $fileNewName = $pathInfo['filename'] . '_' . $counter . '.' . $pathInfo['extension'];
                        $counter++;
                    }

                    // Move file
                    if ($document->move($destinationPath, $fileNewName)) {
                        // Save file info in DB
                        DayCloseDocument::create([
                            'day_close_id' => $day_close->id,
                            'document_name'     => $fileNewName,
                            'store_id'          => $request->store_id,
                        ]);
                        
                        $uploadedFilesCount++;
                    } else {
                        \Log::error("Failed to move file: " . $originalFileName);
                    }
                } else {
                    \Log::warning("Invalid or missing file in upload batch");
                }
            }
            
            
        }


       VisitCustomer::where('day_close', 0)->where('store_id',$request->store_id)->where('van_id',$request->van_id)
       ->update([
        'day_close' => 1,
        'day_close_id'=>$day_close->id
       ]);
       GoodsOutApi::where('day_close', 0)->where('store_id',$request->store_id)->where('van_id',$request->van_id)
       ->update([
        'day_close' => 1,
        'day_close_id'=>$day_close->id
       ]);
       GoodsOutOrderApi::where('day_close', 0)->where('store_id',$request->store_id)->where('van_id',$request->van_id)
       ->update([
        'day_close' => 1,
        'day_close_id'=>$day_close->id
       ]);
       GoodsOutReturnApi::where('day_close', 0)->where('store_id',$request->store_id)->where('van_id',$request->van_id)
       ->update([
        'day_close' => 1,
        'day_close_id'=>$day_close->id
       ]);
       PaymentCollectionMasterApi::where('day_close', 0)->where('store_id',$request->store_id)->where('van_id',$request->van_id)
       ->update([
        'day_close' => 1,
        'day_close_id'=>$day_close->id
       ]);
       ExpenseDetail::where('day_close', 0)->where('store_id',$request->store_id)->where('user_id',$request->user_id)
       ->update([
        'day_close' => 1,
        'day_close_id'=>$day_close->id
       ]);
        ApiInvoiceNumber::updateinvoiceNumber('day_close',$request->store_id);
        return $day_close;
    }
    public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
    public function scopeActive($query)
    {
         return $query->where('status',1)->orderBy('id', 'asc');
    }
    
    public function scopeStore($query)
    {
         return $query->where('store_id',Auth::user()->store_id);
    }
public function scopeDate($query,$date)
{
    return $query->where('in_date', Carbon::parse($date)->format('Y-m-d'));
}

// public function setInDateAttribute($value)
// {
//     $this->attributes['in_date'] = Carbon::createFromFormat('m-d-Y', $value)->format('Y-m-d');
// }
}
