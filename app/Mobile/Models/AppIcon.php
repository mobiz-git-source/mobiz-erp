<?php

namespace App\Mobile\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\SoftDeletes;
class AppIcon extends Model
{
    protected $table = 'app_icons';
    protected $fillable = ['id', 'name','image','icon','url'];
    use HasFactory,SoftDeletes;
   
}
