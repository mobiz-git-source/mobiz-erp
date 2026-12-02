<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\XactSalesOrderIntegration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncSalesOrders extends Command
{
    // The name and signature of the console command
    protected $signature = 'sales-orders:sync';

    // The console command description
    protected $description = 'Synchronize unsynced sales orders with the external API every 3 minutes';

    // Execute the console command
    public function handle()
    {
        // API endpoint and credentials
        $url = 'http://dipaiko.fortiddns.com:8023/trans/insertSalesOrder';
        $username = 'vO1AqMXlvbg34THOnA5/6PZiSrIRbigu';
        $password = 'VRxGX8tfC1Ikiinj2ZTKysYs1fPJxWgnsE0xm06ulaE=';
        $salesOrders = XactSalesOrderIntegration::with('lines')->unSynchData()->where('ClientCode','CO0017')->get();
        // Data to be sent
        foreach ($salesOrders as $order) {
        $data = [
            "Data" => [
                "TRANS_DATE" => $order->TRANS_DATE,
                "TRANS_NO" => $order->TRANS_NO,
                "REF_NO" => $order->REF_NO ?? "",
                "PARTY_ID" => is_numeric($order->PARTY_ID) ? intval($order->PARTY_ID) : 0,
                "GROSS_AMOUNT" => $order->GROSS_AMOUNT,
                "TAX_AMOUNT" => $order->TAX_AMOUNT,
                "ROUND_OFF" => $order->ROUND_OFF,
            ],
            "Lines" => $order->lines->map(function ($line) {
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
    // Get the response body as an array
    $responseData = $response->json(); 

    if (isset($responseData['Valid'])) {
        if ($responseData['Valid'] == 1) {
            $this->info('Sales order sent successfully.');

            // Set process_status to the response "Massage" and sync_data to 1
            $order->process_status = $responseData['Message'] ?? '';
            $order->sync_data = 1;
            $order->save();
        } elseif ($responseData['Valid'] == -1) {
            $this->info('Sales order failed.');

            // Set process_status to the response "Massage" and sync_data to -1
            $order->process_status = $responseData['Message'] ?? '';
            $order->sync_data = -1;
            $order->save();
        }
        else{
            $order->process_status = 'Invalid Response';
            $order->save();
        }
    } else {
        // Handle unexpected responses or missing 'Valid' key
        $errorMessage = 'Failed to sync order: ' . $order->trans_no . ' - Response: ' . $response->body();
            Log::error($errorMessage);

            $order->process_status=$response->json()['Message'] ?? 'Unknown error';
            $order->sync_data=0;
            $order->save();
            $this->error('Failed to send sales order. Status: ' . $response->status());
            $this->error('Response: ' . $response->body());
    }
}

        // if ($response->successful()) {
        //     $this->info('Sales order sent successfully.');
         
        //     $order->process_status='complete';
        //     $order->sync_data=1;
        //     $order->save();
        // } else {
           
        //     $errorMessage = 'Failed to sync order: ' . $order->trans_no . ' - Response: ' . $response->body();
        //     Log::error($errorMessage);

        //     $order->process_status=$response->json()['Message'] ?? 'Unknown error';
        //     $order->sync_data=0;
        //     $order->save();
        //     $this->error('Failed to send sales order. Status: ' . $response->status());
        //     $this->error('Response: ' . $response->body());
        // }
    }
        return 0;
    
    }
}
