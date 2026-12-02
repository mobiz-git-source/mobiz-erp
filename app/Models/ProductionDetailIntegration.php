<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductionDetailIntegration extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'production_detail_integration';
  
    protected $fillable = [
        'production_id', 'item', 'type', 'unit',
    ];

    public function ProductionIntegration()
    {
        return $this->belongsTo(PurchaseIntegration::class, 'production_id');
    }
}
