<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductTemplateExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths
{
    /**
     * Sample rows to make the expected format obvious to the user.
     * They should delete/replace it before uploading.
     */
    public function array(): array
    {
        return [
            [
                'PROD001',
                'Sample Product',
                'Alternate Name',
                'Alt Name Export',
                'Finished Goods',
                'Electronics',
                'Mobile Phones',
                'Samsung',
                'Supplier A',
                'VAT',
                'YES',
                'Active',
              
                'Sales Revenue',
                'Sales Return',
                'Purchased',
                'Days',
                '365',
                'NO',
                'NO',
                'NO',
                'PCS',
                '1',
                '100.00',
                '90.00',
                '1234567890',
                'YES',
                'CTN',
                '12',
                '1100.00',
                '1000.00',
                '9876543210',
                'YES',
                'BOX',
                '24',
                '2100.00',
                '2000.00',
                '5678901234',
                'YES'
            ],
          
        ];
    }

    public function headings(): array
    {
        return [
            // Basic Product Information
            'Product Code',
            'Product Name',
            'Alternate Name',
            'Alternate Name Export',
            'Product Type',
            'Category',
            'Sub Category',
            'Brand',
            'Supplier',
            'Tax',
            'Rate Change Allowed (YES/NO)',
            'Status (Active/Inactive)',
          
            'Revenue GL Name',
            'Return GL Name',
            'Supply Type (Purchased/Supplied by Customer)',
            'Shelf Life Unit (Days/Months/Years)',
            'Shelf Life Value',
            'Serial Barcode Required (YES/NO)',
            'Batch Code Required (YES/NO)',
            'Expiry Required (YES/NO)',
            
            // Base Unit
            'Base Unit',
            'Base Unit Qty (always 1)',
            'Base Rate',
            'Base Minimum Rate',
            'Base Barcode',
            'Base Sellable (YES/NO)',
            
            // Second Unit (leave blank if not used)
            'Second Unit',
            'Second Unit Qty (must be > 1)',
            'Second Rate',
            'Second Minimum Rate',
            'Second Barcode',
            'Second Sellable (YES/NO)',
            
            // Third Unit (leave blank if not used)
            'Third Unit',
            'Third Unit Qty (must be > 1)',
            'Third Rate',
            'Third Minimum Rate',
            'Third Barcode',
            'Third Sellable (YES/NO)',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Bold headers
        $sheet->getStyle('1')->getFont()->setBold(true);
        
        // Set background color for headers
        $sheet->getStyle('1')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        
        // Set all rows to auto-size height
        $sheet->getDefaultRowDimension()->setRowHeight(20);
        
        // Add data validation for certain columns
        $this->addDataValidation($sheet);
        
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 15,  // Product Code
            'B' => 25,  // Product Name
            'C' => 20,  // Alternate Name
            'D' => 22,  // Alternate Name Export
            'E' => 18,  // Product Type
            'F' => 18,  // Category
            'G' => 18,  // Sub Category
            'H' => 18,  // Brand
            'I' => 20,  // Supplier
            'J' => 15,  // Tax
            'K' => 22,  // Rate Change Allowed
            'L' => 20,  // Status
            'N' => 22,  // Revenue GL Name
            'O' => 22,  // Return GL Name
            'P' => 25,  // Supply Type
            'Q' => 20,  // Shelf Life Unit
            'R' => 18,  // Shelf Life Value
            'S' => 22,  // Serial Barcode Required
            'T' => 22,  // Batch Code Required
            'U' => 20,  // Expiry Required
            'V' => 15,  // Base Unit
            'W' => 20,  // Base Unit Qty
            'X' => 15,  // Base Rate
            'Y' => 22,  // Base Minimum Rate
            'Z' => 18,  // Base Barcode
            'AA' => 20, // Base Sellable
            'AB' => 15, // Second Unit
            'AC' => 20, // Second Unit Qty
            'AD' => 15, // Second Rate
            'AE' => 22, // Second Minimum Rate
            'AF' => 18, // Second Barcode
            'AG' => 20, // Second Sellable
            'AH' => 15, // Third Unit
            'AI' => 20, // Third Unit Qty
            'AJ' => 15, // Third Rate
            'AK' => 22, // Third Minimum Rate
            'AL' => 18, // Third Barcode
            'AM' => 20, // Third Sellable
        ];
    }

    /**
     * Add data validation to important columns
     */
    private function addDataValidation(Worksheet $sheet)
    {
        // Get the last row with data (max 100 rows for validation)
        $lastRow = 100;
        
        // Rate Change Allowed - YES/NO
        $validation = $sheet->getCell('K2')->getDataValidation();
        $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(false);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1('"YES,NO"');
        
        // Apply validation to all rows in column K
        for ($i = 2; $i <= $lastRow; $i++) {
            $sheet->getCell("K{$i}")->setDataValidation(clone $validation);
        }

        // Status - Active/Inactive
        $validation = $sheet->getCell('L2')->getDataValidation();
        $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(false);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1('"Active,Inactive"');
        
        for ($i = 2; $i <= $lastRow; $i++) {
            $sheet->getCell("L{$i}")->setDataValidation(clone $validation);
        }

        // Supply Type
        $validation = $sheet->getCell('P2')->getDataValidation();
        $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(false);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1('"Purchased,Supplied by Customer"');
        
        for ($i = 2; $i <= $lastRow; $i++) {
            $sheet->getCell("P{$i}")->setDataValidation(clone $validation);
        }

        // Shelf Life Unit
        $validation = $sheet->getCell('Q2')->getDataValidation();
        $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(false);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1('"Days,Months,Years"');
        
        for ($i = 2; $i <= $lastRow; $i++) {
            $sheet->getCell("Q{$i}")->setDataValidation(clone $validation);
        }

        // YES/NO columns for various settings
        $yesNoColumns = ['S', 'T', 'U', 'AA', 'AG', 'AM'];
        foreach ($yesNoColumns as $col) {
            $validation = $sheet->getCell("{$col}2")->getDataValidation();
            $validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
            $validation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
            $validation->setAllowBlank(false);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setFormula1('"YES,NO"');
            
            for ($i = 2; $i <= $lastRow; $i++) {
                $sheet->getCell("{$col}{$i}")->setDataValidation(clone $validation);
            }
        }
    }
}