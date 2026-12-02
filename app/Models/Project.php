<?php
// app/Models/Project.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Project extends Model
{
       use SoftDeletes;
    protected $fillable = [
        'name', 'location', 'start_date', 'end_date', 'status', 'description'
    ];
}
