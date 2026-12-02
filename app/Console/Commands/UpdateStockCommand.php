<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\XactClosingStock;
use App\Models\Product;
use App\Models\Unit;
use App\Models\ProductDetail;
use Carbon\Carbon;
class UpdateStockCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update stock data from the API every three minutes';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Call the API
        $lastEntry = XactClosingStock::orderBy('id', 'DESC')->first();
        $upTime = $lastEntry ? Carbon::parse($lastEntry->created_at)->format('d-M-Y') : null;
        $username = 'vO1AqMXlvbg34THOnA5/6PZiSrIRbigu';
        $password = 'VRxGX8tfC1Ikiinj2ZTKysYs1fPJxWgnsE0xm06ulaE=';
        $response = Http::timeout(6000)->withBasicAuth($username, $password)->get('http://dipaiko.fortiddns.com:8023/data/getClosingStock', [
            'upTime' => $upTime
        ]);

        if ($response->successful()) {
            $data = $response->json();

            // Check if the API response is valid
            if ($data['Valid']) {
                foreach ($data['Records'] as $record) {
                    // Update or Insert data
                    XactClosingStock::create([
                        'BranchId' => $record['BranchId'],
                        'BranchCode' => $record['BranchCode'],
                        'ProductUnitId' => $record['ProductUnitId'],
                        'ProductId' => $record['ProductId'],
                        'ProductCode' => $record['ProductCode'],
                        'ProductName' => $record['ProductName'],
                        'UOM' => $record['UOM'],
                        'StockQty' => $record['StockQty'],
                        'StockPrice' => $record['StockPrice'],
                        'StockValue' => $record['StockValue'],
                        'sync_data'=>0
                    ]);
                }
                    $closingStock=XactClosingStock::where('sync_data',0)->get();
                    ProductDetail::where('store_id', 17)
                    ->update([
                        'stock_in' => 0,
                        'op_stock' => 0,
                        'stock_out' => 0
                    ]);
                    foreach ($closingStock as $stock) {
                    $product = Product::where('code', $stock->ProductCode);
                  
                        if ($product) {
                            ProductDetail::where('ProductUnitId', $stock->ProductUnitId)
                                ->update([
                                    'stock_in' => $stock->StockQty,
                                    'op_stock' => $stock->StockQty,
                                    'stock_out' => 0
                                ]);
                        }
                        $stock->sync_data=1;
                        $stock->save();
                  
                    }
                

                $this->info('Stock data updated successfully.');
            } else {
                $this->error('API returned invalid data.');
            }
        } else {
            $this->error('Failed to fetch data from the API.');
        }

        return 0;
    }
}
