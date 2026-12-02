<?php

namespace App\Exports;

use App\Models\Payroll;
use App\Models\WpsEntity;
use App\Models\BankMaster;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class PayrollWpsExport implements WithMultipleSheets
{
    protected $calculation;
    protected $details;

    public function __construct($calculation, $details)
    {
        $this->calculation = $calculation;
        $this->details = $details;
    }

    /**
     * Create multiple sheets based on WPS Entity AND Payment Source
     */
    public function sheets(): array
    {
        $sheets = [];

        // Group details by employee → then by entity and payment source
        $grouped = [];
        $missingDataFound = false;
        $missingDataMessages = [];

        foreach ($this->details as $item) {
            $emp = $item->payroll;
            $entityId = $emp->wps_entity_id;
            $paymentSourceId = $emp->payment_source;

            // Check if entity or payment source is missing
            if (empty($entityId) || $entityId == 0) {
                $missingDataFound = true;
                $missingDataMessages[] = "Employee {$emp->name} has missing WPS entity.";
                continue;
            }

            if (empty($paymentSourceId) || $paymentSourceId == 0) {
                $missingDataFound = true;
                $missingDataMessages[] = "Employee {$emp->name} has missing payment source.";
                continue;
            }

            // Create a unique key combining entity and payment source
            $key = $entityId . '|' . $paymentSourceId;
            
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'entity_id' => $entityId,
                    'payment_source_id' => $paymentSourceId,
                    'items' => []
                ];
            }
            
            $grouped[$key]['items'][] = $item;
        }

        // If missing data found, throw exception with details
        if ($missingDataFound) {
            $errorMessage = "Some employees have missing data:\n" . implode("\n", array_unique($missingDataMessages));
            throw new \Exception($errorMessage);
        }

        // Check if we have any valid groups
        if (empty($grouped)) {
            throw new \Exception('No valid employee data found for export. Please ensure all employees have both WPS entity and payment source assigned.');
        }

        // Create one sheet per entity-payment source combination
        foreach ($grouped as $key => $groupData) {
            $entity = WpsEntity::find($groupData['entity_id']);
            $paymentSource = BankMaster::find($groupData['payment_source_id']);
            
            if (!$entity || !$paymentSource) {
                // Skip if either not found
                continue;
            }
            
            // Create sheet name: EntityName - BankName
            $entityName = $this->cleanSheetName($entity->name);
            $bankName = $this->cleanSheetName($paymentSource->bank_name ?? 'Unknown Bank');
            $sheetName = $entityName . ' - ' . $bankName;
            
            // Truncate to Excel's 31 character limit
            $sheetName = substr($sheetName, 0, 31);
            
            $sheets[] = new PayrollWpsSingleEntitySheet(
                $this->calculation,
                $groupData['items'],
                $sheetName,
                $entityName,
                $bankName
            );
        }

        return $sheets;
    }

    /**
     * Clean sheet name to remove invalid characters
     */
    protected function cleanSheetName($name)
    {
        // Remove invalid characters for Excel sheet names
        $invalidChars = ['\\', '/', '*', '?', ':', '[', ']'];
        $cleanName = str_replace($invalidChars, '', $name);
        
        return $cleanName;
    }
}

/**
 * ---------------------------------------------
 *  INTERNAL SHEET CLASS (UPDATED)
 * ---------------------------------------------
 */
class PayrollWpsSingleEntitySheet implements 
    FromArray, WithHeadings, WithStyles, WithColumnWidths, WithTitle
{
    protected $calculation;
    protected $items;
    protected $sheetName;
    protected $entityName;
    protected $bankName;

    public function __construct($calculation, $items, $sheetName, $entityName, $bankName)
    {
        $this->calculation = $calculation;
        $this->items = $items;
        $this->sheetName = $sheetName;
        $this->entityName = $entityName;
        $this->bankName = $bankName;
    }

    /**
     * Sheet Name - This is crucial for setting the tab name
     */
    public function title(): string
    {
        return $this->sheetName;
    }

    /**
     * Headings
     */
    public function headings(): array
    {
        return [
            [$this->entityName . ' - ' . $this->bankName], // Sheet Title with entity and bank
            ['Payroll – ' . $this->calculation->month . ' ' . $this->calculation->year],
            ['Payment Source: ' . $this->bankName],
            [],
            ['SL.No', 'Employee Name', 'Emirates ID', 'Bank Account', 'Fixed Salary', 'Variable Salary'],
        ];
    }

    /**
     * Sheet Data
     */
    public function array(): array
    {
        $rows = [];
        $fixedTotal = 0;
        $variableTotal = 0;

        // Group salary components by employee
        $employees = collect($this->items)->groupBy('employee_id');

        foreach ($employees as $empId => $components) {
            $emp = Payroll::with(['bankMaster'])->find($empId);

            $empName =
                $emp->employee_name ??
                $emp->name ??
                $emp->full_name ??
                '---';

            $empEid = $emp->id_number ?? '';
            $bankAccount = $emp->bankMaster->account_number ?? $emp->account_no ?? '';

            $fixed = 0;
            $allow = 0;
            $ded = 0;

            foreach ($components as $c) {
                if (!$c->allowanceMaster) continue;

                $type = $c->allowanceMaster->allowance_type;

                if ($type === 'Basic') $fixed += $c->amount;
                if ($type === 'Allowance') $allow += $c->amount;
                if ($type === 'Deduction') $ded += $c->amount;
            }

            $variableSalary = $allow - $ded;

            $rows[] = [
                count($rows) + 1,
                $empName,
                $empEid,
                $bankAccount,
                $fixed,
                $variableSalary,
            ];

            $fixedTotal += $fixed;
            $variableTotal += $variableSalary;
        }

        // Empty row
        $rows[] = ['', '', '', '', '', ''];

        // TOTAL
        $rows[] = [
            '',
            '',
            '',
            'TOTAL AED:',
            $fixedTotal,
            $variableTotal,
        ];

        return $rows;
    }

    /**
     * Styles
     */
    public function styles(Worksheet $sheet)
    {
        // Title row merged (A1:F1 for 6 columns)
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        // Payroll line centered
        $sheet->mergeCells('A2:F2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A2')->getFont()->setBold(true);

        // Payment Source line
        $sheet->mergeCells('A3:F3');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('A3')->getFont()->setItalic(true);

        // Column headings (row 5)
        $sheet->getStyle('A5:F5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A5:F5')->getFont()->setBold(true);

        // Data alignment
        $lastRow = count($this->array()) + 5; // +5 for header rows (1 title, 2 info lines, 1 empty, 1 headings)
        $sheet->getStyle('A6:A' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('B6:B' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('C6:C' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('D6:D' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('E6:F' . $lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Total row bold (last 2 rows)
        $sheet->getStyle('A' . ($lastRow - 1) . ':F' . $lastRow)->getFont()->setBold(true);

        return [];
    }

    /**
     * Column widths
     */
    public function columnWidths(): array
    {
        return [
            'A' => 8,    // SL.No
            'B' => 25,   // Employee Name
            'C' => 20,   // Emirates ID
            'D' => 20,   // Bank Account
            'E' => 15,   // Fixed Salary
            'F' => 15,   // Variable Salary
        ];
    }
}