<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;
class ExpenseDetail extends Model
{
    protected $table = 'expense_detail';
    protected $fillable = ['id','invoice_no','in_date','in_time', 'expense_id','vat_amount','total_amount','amount','description','store_id','van_id','user_id'];
    use HasFactory,SoftDeletes;
   public function setInDateAttribute($value)
{
    $this->attributes['in_date'] = Carbon::parse($value)->format('Y-m-d');
}
public static function create_expense($request)
{
    try {
        // Generate invoice number
        $invoice_no = ApiInvoiceNumber::ReturnInvoice('expense_voucher', $request->store_id);
        
        // Prepare data for creation
        $expenseData = [
            'invoice_no' => $invoice_no,
            'in_date' => $request->in_date,
            'in_time' => date('H:i:s'),
            'expense_id' => $request->expense_id,
            'vat_amount' => $request->vat_amount ?? 0,
            'total_amount' => $request->total_amount ?? 0,
            'amount' => $request->amount ?? 0,
            'description' => $request->description,
            'store_id' => $request->store_id,
            'van_id' => $request->van_id ?? 0,
            'user_id' => $request->user_id,
        ];


        // Create the expense master record
        $master = self::create($expenseData);
        $master = self::find($master->id);


        /* ----------------------------------------------------------
            MULTIPLE DOCUMENT UPLOAD - Store with original file names
        ---------------------------------------------------------- */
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
                    $destinationPath = public_path('uploads/expense');

                    // Ensure directory exists
                    // (2026-12-01) "mkdir(): File exists" (26 expenses lost): the path existed as something that is not a
                    // usable folder (e.g. a link to a folder that is gone), so say exactly that instead of failing silently
                    if (!is_dir($destinationPath) && !@mkdir($destinationPath, 0775, true) && !is_dir($destinationPath)) {
                        throw new \RuntimeException('Cannot save the attachment: ' . $destinationPath . ' is not a usable folder on the server.');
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
                        \App\Services\DmsFileCompressor::compressInPlaceLater($destinationPath . '/' . $fileNewName);   // (2026-12-05) receipt photos ~10x smaller
                        // Save file info in DB
                        ExpenseDocumentDetail::create([
                            'expense_detail_id' => $master->id,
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

        // Update invoice sequence
        ApiInvoiceNumber::updateinvoiceNumber('expense_voucher', $request->store_id);

        return $master;

    } catch (\Exception $e) {
        \Log::error('Error in create_expense: ' . $e->getMessage());
        \Log::error('Error trace: ' . $e->getTraceAsString());
        throw $e;
    }
}

    public static function update_category($request)
    {
        $category->update($request->all());
    }
  
    public function scopeStore($query,$store)
    {
         return $query->where('store_id',$store);
    }
     public function scopeVan($query,$van)
    {
         return $query->where('van_id',$van);
    }
     public function scopeUser($query,$user)
    {
         return $query->where('user_id',$user);
    }
      public function van(){
        
     return $this->hasMany(Van::class,'id','van_id');
  }
      public function user(){
       
       return $this->hasMany('App\Mobile\Models\User','id','user_id');
    }
      public function expense(){
       
       return $this->hasMany('App\Mobile\Models\ExpenseMaster','id','expense_id');
    }
    //      public function documents(){
       
    //   return $this->hasMany('App\Mobile\Models\ExpenseDocumentDetail','id','expense_detail_id');
    // }
     public function documents(){
        return $this->hasMany('App\Mobile\Models\ExpenseDocumentDetail','expense_detail_id')
    ->select('expense_document_detail.*');
         
     }

}
