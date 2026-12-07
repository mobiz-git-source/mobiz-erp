<?php

namespace App\Imports;

use App\Models\InvoiceTallyIntegration;
use App\Models\InvoiceOutstanding;
use App\Models\Customer;
use App\Models\RouteAssign;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CustomerOpeningBalanceImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnFailure
{
    use SkipsFailures;

    protected $successCount = 0;
    protected $errorCount = 0;
    protected $errors = [];

    public function model(array $row)
    {
        try {
            Log::info('Processing row: ' . json_encode($row));

            // Get values from row
            $dateValue = $this->getValueFromRow($row, ['date', 'invoice_date', 'Invoice Date', 'InvoiceDate', 'Date']);
            $customerName = $this->getValueFromRow($row, ['customer', 'customer_name', 'Customer Name', 'CustomerName', 'Customer']);
            $invoiceNo = $this->getValueFromRow($row, ['invoice', 'invoice_no', 'invoice_number', 'Invoice Number', 'InvoiceNo']);
            $drAmount = floatval($this->getValueFromRow($row, ['dr_amount', 'DR Amount', 'DR', 'debit']) ?? 0);
            $crAmount = floatval($this->getValueFromRow($row, ['cr_amount', 'CR Amount', 'CR', 'credit']) ?? 0);
            
            // Handle balance amount if provided
            $balanceAmount = floatval($this->getValueFromRow($row, ['balance_amount', 'Balance Amount', 'Balance']) ?? 0);
            
            if ($balanceAmount != 0 && $drAmount == 0 && $crAmount == 0) {
                if ($balanceAmount > 0) {
                    $drAmount = $balanceAmount;
                } else {
                    $crAmount = abs($balanceAmount);
                }
            }

            // Validate required fields
            if (empty(trim($customerName))) {
                $this->errorCount++;
                $this->errors[] = "Row: Customer name is empty. Data: " . json_encode($row);
                return null;
            }

            if (empty(trim($invoiceNo))) {
                $this->errorCount++;
                $this->errors[] = "Row: Invoice number is empty for customer: {$customerName}";
                return null;
            }

            // Validate DR and CR
            if ($drAmount == 0 && $crAmount == 0) {
                $this->errorCount++;
                $this->errors[] = "Row: Both DR and CR are zero for customer: {$customerName}";
                return null;
            }

            // Format date
            $formattedDate = $this->formatDate($dateValue);
            
            if (!$formattedDate) {
                $this->errorCount++;
                $this->errors[] = "Row: Invalid date format for customer: {$customerName}, Date: '{$dateValue}'";
                return null;
            }

            // Find customer
            $customer = Customer::where('name', trim($customerName))
                ->where('store_id', Auth::user()->store_id)
                ->first();

            if (!$customer) {
                $this->errorCount++;
                $this->errors[] = "Row: Customer not found: '{$customerName}'";
                return null;
            }

            // Check if invoice already exists
            // (2026-12-07) shared check: the register AND the customers' outstanding rows, any customer of the
            // company, ignoring case and spaces (was: the register only, exact text) -- see OpeningBalanceGuard
            $takenBy = \App\Support\OpeningBalanceGuard::takenBy((int) Auth::user()->store_id, (string) $invoiceNo, $drAmount - $crAmount);

            if ($takenBy) {
                $this->errorCount++;
                $this->errors[] = "Row: Same invoice number and amount already exist: '{$invoiceNo}' ({$takenBy})";
                return null;
            }

            // Calculate balance
            $calculatedBalance = $drAmount - $crAmount;

            // Start transaction
            DB::transaction(function () use ($formattedDate, $invoiceNo, $customer, $drAmount, $crAmount, $calculatedBalance) {
                // Create InvoiceTallyIntegration record
                $invoice = new InvoiceTallyIntegration();
                $invoice->invoice_date = $formattedDate;
                $invoice->invoice_no = trim($invoiceNo);
                $invoice->customer_id = $customer->id;
                $invoice->invoice_amount = 0;
                $invoice->balance_amount = abs($calculatedBalance); // Store as positive
                $invoice->dr = (float)$drAmount;
                $invoice->cr = (float)$crAmount;
                $invoice->store_id = Auth::user()->store_id;
                $invoice->invoice_type = '';
                $invoice->save();

                // Get route assign for user_id
                $routeAssign = RouteAssign::where('route_id', $customer->route_id)->first();

                // Create InvoiceOutstanding record
                $master_create = new InvoiceOutstanding();
                $master_create->customer_id = $customer->id;
                $master_create->master_id = $invoice->id;
                $master_create->invoice_no = trim($invoiceNo);
                $master_create->invoice_date = $formattedDate;
                $master_create->invoice_type = 'Balance';
                
                // For outstanding table: store amount as negative if CR is greater
                if ($crAmount > $drAmount) {
                    $master_create->amount = -($crAmount - $drAmount); // Negative for credit
                } else {
                    $master_create->amount = $drAmount - $crAmount; // Positive for debit
                }
                
                $master_create->dr = $drAmount;
                $master_create->cr = $crAmount;
                $master_create->paid = 0;
                $master_create->van_id = 0;
                $master_create->store_id = Auth::user()->store_id;
                $master_create->user_id = $routeAssign ? $routeAssign->user_id : 0;
                $master_create->narration = 'Opening Balance';
                $master_create->reference = '';
                $master_create->transaction_status = 0;
                $master_create->is_opening = 1;
                $master_create->save();
            });

            $this->successCount++;
            return null; // We already created the records directly

        } catch (\Exception $e) {
            $this->errorCount++;
            if (\App\Support\OpeningBalanceGuard::isDuplicateKey($e)) {   // SQL 41's unique index
                $this->errors[] = "Row: Invoice number already exists: '" . ($invoiceNo ?? '') . "'";
                return null;
            }
            $this->errors[] = "Row: " . $e->getMessage() . " - Data: " . json_encode($row);
            Log::error('Import error: ' . $e->getMessage() . ' - Row: ' . json_encode($row));
            return null;
        }
    }

    /**
     * Get value from row with multiple possible column names
     */
    private function getValueFromRow(array $row, array $possibleKeys)
    {
        foreach ($possibleKeys as $key) {
            if (isset($row[$key])) {
                return $row[$key];
            }
        }
        return null;
    }

    /**
     * Format date from various formats
     */
    private function formatDate($dateValue)
    {
        if (empty(trim($dateValue))) {
            return null;
        }

        $dateValue = trim($dateValue);

        // Check if it's an Excel serial number
        if (is_numeric($dateValue)) {
            try {
                return Carbon::instance(Date::excelToDateTimeObject($dateValue))
                    ->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }

        // Try multiple date formats
        $formats = [
            'd/m/Y',      // 04/06/2026
            'd-m-Y',      // 04-06-2026
            'Y-m-d',      // 2026-06-04
            'm/d/Y',      // 06/04/2026
            'm-d-Y',      // 06-04-2026
            'd M Y',      // 04 Jun 2026
            'd-M-y',      // 04-06-26
            'd/m/y',      // 04/06/26
            'Y-m-d H:i:s',// 2026-06-04 12:00:00
            'd/m/Y H:i:s',// 04/06/2026 12:00:00
        ];

        foreach ($formats as $format) {
            try {
                $date = Carbon::createFromFormat($format, $dateValue);
                if ($date) {
                    return $date->format('Y-m-d');
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        // Try strtotime as last resort
        try {
            $timestamp = strtotime($dateValue);
            if ($timestamp !== false && $timestamp > 0) {
                return date('Y-m-d', $timestamp);
            }
        } catch (\Exception $e) {
            // Do nothing
        }

        return null;
    }

    /**
     * Validation rules
     */
    public function rules(): array
    {
        return [
            // Add validation rules if needed
        ];
    }

    /**
     * Get import statistics
     */
    public function getStatistics()
    {
        return [
            'success' => $this->successCount,
            'errors' => $this->errorCount,
            'error_messages' => $this->errors
        ];
    }
}