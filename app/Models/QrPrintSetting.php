<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QrPrintSetting extends Model
{
     protected $table = 'qr_print_settings';
    use HasFactory;

    protected $fillable = [
    'unit', 'qr_width', 'qr_height',
    'gap_row', 'gap_col',
    'margin_top', 'margin_bottom',
    'margin_left', 'margin_right',
    'qr_per_page'
];

}
