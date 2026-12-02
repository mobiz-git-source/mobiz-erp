<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Used only to configure how the uploaded sheet is read
 * (first row = headings, lower-cased to: name/product_name, product_type/type).
 * All actual validation/import logic lives in
 * ProductController::importProducts().
 */
class ProductImportSheet implements WithHeadingRow
{
    //
}
