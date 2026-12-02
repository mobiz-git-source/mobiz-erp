<?php

namespace App\Exports;

use App\Models\WarehouseStockTakeDetail;
use Maatwebsite\Excel\Concerns\FromCollection;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StockTakeExport implements FromCollection, WithHeadings
{
    /**
    * @return \Illuminate\Support\Collection
    */
      protected $stockTake;

    public function __construct($stockTake)
    {
        $this->stockTake = $stockTake;
    }
  public function collection()
    {
        return collect($this->stockTake->detail)->map(function ($row) {
            return [
                'Product' => $row->products->name ?? '',
                'Unit' => $row->unit,
                'Quantity' => $row->quantity,
               
            ];
        });
    }

    public function headings(): array
    {
        return ['Product', 'Unit', 'Quantity'];
    }
}
