<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\XactSalesIntegration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncSales extends Command
{
    // The name and signature of the console command
    protected $signature = 'sales:sync';

    // The console command description
    protected $description = 'Synchronize unsynced sales  with the external API every 3 minutes';

    // Execute the console command
    public function handle()
    {
        // API endpoint and credentials
        $url = 'http://dipaiko.fortiddns.com:8023/trans/insertSales';
        $username = 'vO1AqMXlvbg34THOnA5/6PZiSrIRbigu';
        $password = 'VRxGX8tfC1Ikiinj2ZTKysYs1fPJxWgnsE0xm06ulaE=';
        $sales = XactSalesIntegration::with('lines')->unSynchData()->where('ClientCode','CO0017')->get();
        // Data to be sent
        foreach ($sales as $sale) {
        $data = [
            "Data" => [
                "TRANS_DATE" => $sale->TRANS_DATE,
                "TRANS_NO" => $sale->TRANS_NO,
                "REF_NO" => $sale->REF_NO ?? "",
                "PARTY_ID" => is_numeric($sale->PARTY_ID) ? intval($sale->PARTY_ID) : 0,
                "GROSS_AMOUNT" => $sale->GROSS_AMOUNT,
                "TAX_AMOUNT" => $sale->TAX_AMOUNT,
                "ROUND_OFF" => $sale->ROUND_OFF,
            ],
            "Lines" => $sale->lines->map(function ($line) {
                return [
                    "TRANS_NO" => $line->TRANS_NO,
                    "PRODUCT_UNIT_ID" => is_numeric($line->PRODUCT_UNIT_ID) ? intval($line->PRODUCT_UNIT_ID) : 0,
                    "QTY" => $line->QTY,
                    "PRICE" => $line->PRICE,
                    "AMOUNT" => $line->AMOUNT,
                    "REMARKS" => ""
                ];
            })->toArray()
        ];

        // Send the POST request
        $response = Http::withBasicAuth($username, $password)
            ->post($url, $data);

        // Check the response status
        if ($response->successful()) {
            $this->info('Sales  sent successfully.');
         
            $sale->process_status='complete';
            $sale->sync_data=1;
            $sale->save();
        } else {
           
            $errorMessage = 'Failed to sync Sales: ' . $sale->trans_no . ' - Response: ' . $response->body();
            Log::error($errorMessage);

            $sale->process_status=$response->json()['Message'] ?? 'Unknown error';
            $sale->sync_data=0;
            $sale->save();
            $this->error('Failed to send sales . Status: ' . $response->status());
            $this->error('Response: ' . $response->body());
        }
    }
        return 0;
    
    }
}
