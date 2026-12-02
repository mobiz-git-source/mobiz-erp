<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Product list export.
 * (2026-11-27) built from an array with styles set once per range: it was an HTML table converted cell by cell
 * with automatic column widths, 14.8 s on store 16 (1% in the database). Same columns, title and look.
 */
class ProductExport implements FromArray, WithColumnWidths, WithEvents
{
    private int $rows = 0;

    public function array(): array
    {
        $store_id = auth()->user()->store_id;

        $products = DB::select("
            SELECT
                p.code AS product_code,
                p.name AS product_name,
                p.product_type AS product_type,
                c.id AS category_id,
                c.name AS category_name,
                u.name AS unit_name,
                pd.qty,
                pd.base_unit,
                pd.active,
                pd.is_sellable,
                pd.price AS rate,
                pd.minimum_rate AS minimum_rate,
                (
                    SELECT u2.name
                    FROM product_detail pd2
                    INNER JOIN units u2 ON u2.id = pd2.unit
                    WHERE pd2.product_id = p.id
                      AND pd2.base_unit = 'YES'
                      AND pd2.deleted_at IS NULL
                    LIMIT 1
                ) AS base_unit_name

            -- (2026-11-16) every product on the list is exported: a product with no unit rows (or a unit that
            -- no longer exists) was dropped by the old INNER JOINs and silently missing from the file
            FROM products p
            LEFT JOIN product_detail pd ON pd.product_id = p.id AND pd.deleted_at IS NULL
            LEFT JOIN units u ON u.id = pd.unit
            LEFT JOIN category c ON c.id = p.category_id
            WHERE p.store_id = ?
              AND p.status = 1
              AND p.product_type IN ('Finished', 'By-Product', 'Consumables', 'Raw-Materials', 'Semi-Finished')
              AND p.deleted_at IS NULL
            ORDER BY c.name, p.name
        ", [$store_id]);

        $d = fn ($s) => html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5);
        $out = [
            ['PRODUCT LIST'],
            ['Generated on: ' . now()->format('d-M-Y h:i A')],
            ['S.No', 'Product Code', 'Product Name', 'Product Type', 'Category', 'Unit Name', 'Conversion', 'Base Unit', 'Active', 'Sellable', 'Rate', 'Minimum Rate'],
        ];
        foreach ($products as $i => $p) {
            $out[] = [
                $i + 1,
                $d($p->product_code),
                $d($p->product_name),
                $p->product_type,
                trim(($p->category_id ?? '') . ' - ' . $d($p->category_name), ' -'),
                $d($p->unit_name),
                $p->base_unit == 'YES' ? 'Base Unit' : ($p->unit_name ? '1 ' . $d($p->unit_name) . ' = ' . number_format((float) $p->qty, 3) . ' ' . $d($p->base_unit_name) : ''),
                $p->base_unit,
                $p->active == 1 ? 'Yes' : 'No',
                $p->is_sellable == 1 ? 'Yes' : 'No',
                round((float) $p->rate, 2),
                round((float) $p->minimum_rate, 2),
            ];
        }
        $this->rows = count($products);
        return $out;
    }

    public function columnWidths(): array
    {
        return ['A' => 7, 'B' => 16, 'C' => 46, 'D' => 15, 'E' => 26, 'F' => 12, 'G' => 26, 'H' => 10, 'I' => 8, 'J' => 9, 'K' => 12, 'L' => 13];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $s = $e->sheet->getDelegate();
                $last = 3 + $this->rows;
                $s->mergeCells('A1:L1');
                $s->mergeCells('A2:L2');
                $s->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2F5597']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $s->getRowDimension(1)->setRowHeight(28);
                $s->getStyle('A2')->applyFromArray([
                    'font' => ['italic' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F2F2F2']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                ]);
                $s->getStyle('A3:L3')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9D9D9']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $s->getStyle('A1:L' . $last)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
                if ($this->rows) {
                    $s->getStyle('A4:A' . $last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $s->getStyle('F4:J' . $last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $s->getStyle('K4:L' . $last)->getNumberFormat()->setFormatCode('#,##0.00');
                }
                $s->freezePane('A4');
                $s->setAutoFilter('A3:L' . $last);
            },
        ];
    }
}
