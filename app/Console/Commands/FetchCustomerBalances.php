<?php

// app/Console/Commands/FetchCustomerBalances.php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\CustomerBalance;
use App\Models\InvoiceOutstanding;
use App\Models\Store;
use App\Models\Customer;

class FetchCustomerBalances extends Command
{
    protected $signature = 'fetch:customer-balances';
    protected $description = 'Fetch customer balances from external API and save to database';

    public function handle()
    {
        $username = 'vO1AqMXlvbg34THOnA5/6PZiSrIRbigu';
        $password = 'VRxGX8tfC1Ikiinj2ZTKysYs1fPJxWgnsE0xm06ulaE=';
        $url = 'http://dipaiko.fortiddns.com:8023/data/getCustomerBalance?customerId=';

        // Fetch data from the API
        $response = Http::withBasicAuth($username, $password)->get($url);

        if ($response->successful()) {
            $data = $response->json();

            // Check if response is valid
            if ($data['Valid']) {
                foreach ($data['Data'] as $customer) {
                    // Insert or update customer balance in the database
                    CustomerBalance::updateOrCreate(
                        ['customer_id' => $customer['CustomerId']],
                        [
                            'balance' => $customer['Balance'],
                            'client_code' => $data['ClientCode'],
                        ]
                    );
                }
                $this->UnSync_Data_to_Product();
                $this->info('Customer balances updated successfully.');
            } else {
                $this->error('API response is not valid: ' . $data['Message']);
            }
        } else {
            $this->error('Failed to fetch data from API: ' . $response->status());
        }
    }
    public static function UnSync_Data_to_Product()
    {
        $update_balance=CustomerBalance::where('sync_data',0)->get();
         foreach($update_balance as $master){
             
               $store=Store::where('code',$master->client_code)->first();
       if($store)
       {
      $customer=Customer::where('erp_customer_code',$master->customer_id)->first();
      if($customer)
      {
      $master_create=InvoiceOutstanding::where('customer_id',$customer->id)->first();
      if($master_create){}else{$master_create=new InvoiceOutstanding;}
      $master_create->customer_id=$customer->id;
      $master_create->master_id=$master->id;
      $master_create->invoice_no='Balance';
      $master_create->invoice_date=$master->date;
      if($master->balance>0)
      {
      $master_create->invoice_type='balance';
      }
      else{
        $master_create->invoice_type='balance_minus';
      }
      $master_create->amount=$master->balance;
      $master_create->paid=0;
      $master_create->van_id=0;
      $master_create->store_id=$store->id;
      $master_create->user_id=0;
      $master_create->remarks='Opening Balance Tally';
      $master_create->transaction_status=0;
      $master_create->save();
 
    }
       }
       $master->sync_data=1;
       $master->save();
         }
      return  $update_balance;
    }
}
