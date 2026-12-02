<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Used only to configure how the uploaded sheet is read
 * (first row = headings, lower-cased to: name, address, contact, country).
 * All actual validation/import logic lives in
 * CustomerController::importCustomers().
 */
class CustomerImportSheet implements WithHeadingRow
{
    //
}
