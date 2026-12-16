<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * (2026-12-15) Leads as a formatted Excel workbook — the export, the import template and the import's column map
 * all come from the same column list, so an exported file can be edited and imported back (rows with a Lead ID
 * update that lead, rows without one are new leads).
 *
 * Sheet "Leads":  row 1 title · row 2 column groups · row 3 headers · row 4 hints · data from row 5.
 * Sheet "Summary": counts by stage / category / need / source / assignee (COUNTIF formulas on the Leads sheet).
 * Sheet "Lists":  the store's allowed values; the dropdowns on the Leads sheet point here.
 */
class LeadExcel
{
    public const HEAD_ROW = 3;
    public const FIRST_ROW = 5;

    private const GROUPS = [
        'profile'  => ['Prospect profile', '4C1D95', 'EDE9FE'],
        'contacts' => ['Contacts', '0E7490', 'CFFAFE'],
        'pipeline' => ['Pipeline', '9A3412', 'FFEDD5'],
        'tracking' => ['Tracking (not imported)', '334155', 'E2E8F0'],
    ];

    /**
     * The columns, in order: key => [header, width, group, hint, list key, type].
     * $o: need_label (string), services (bool: show service / lead type), ip (bool: trademark fields)
     */
    public static function columns(array $o): array
    {
        $c = [
            'category'       => ['Category', 18, 'profile', '', 'category'],
            'name'           => ['Company', 30, 'profile', '(required)', null],
            'company_size'   => ['Size', 11, 'profile', '(staff)', 'size'],
            'presence'       => ['Emirate / presence', 17, 'profile', '', 'presence'],
            'need'           => [$o['need_label'] ?? 'Needs us?', 18, 'profile', '(Now / Later)', 'need'],
            'budget_signal'  => ['Budget signal', 22, 'profile', '', null],
            'qualify_reason' => ['Why it qualifies', 38, 'profile', '', null],
            'ask_for'        => ['Who to ask for', 22, 'profile', '', null],
            'contact1'       => ['Contact 1', 32, 'contacts', '(name · phone · email · LinkedIn, one per line)', null],
            'contact2'       => ['Contact 2', 32, 'contacts', '', null],
            'instagram'      => ['Instagram', 22, 'contacts', '(@handle or link)', null],
            'status'         => ['Lead Status', 20, 'pipeline', '', 'status'],
            'source'         => ['Lead Source', 18, 'pipeline', '', 'source'],
        ];
        if (!empty($o['website'])) {   // (2026-12-16) after Instagram
            $at = array_search('instagram', array_keys($c), true) + 1;
            $c = array_slice($c, 0, $at, true) + ['website' => ['Website', 24, 'contacts', '(e.g. acme.com)', null]] + array_slice($c, $at, null, true);
        }
        if (!empty($o['services'])) {
            $c['service']   = ['Type of service', 20, 'pipeline', '', 'service'];
            $c['lead_type'] = ['Lead type', 16, 'pipeline', '', 'lead_type'];
        }
        if (!empty($o['ip'])) {
            $c['brands']  = ['Brands', 22, 'pipeline', '', null];
            $c['class']   = ['Class', 10, 'pipeline', '', null];
            $c['country'] = ['Country / jurisdiction', 18, 'pipeline', '', null];
        }
        $c += [
            'assigned'      => ['Assigned to', 18, 'pipeline', '', 'users'],
            'owner'         => ['Lead owner', 18, 'pipeline', '', 'users'],
            'value'         => ['Potential value (AED)', 15, 'pipeline', '', null],
            'follow_up'     => ['Next follow-up', 14, 'tracking', '', null],
            'last_activity' => ['Last activity', 14, 'tracking', '', null],
            'last_note'     => ['Latest note', 40, 'tracking', '', null],
            'activities'    => ['Activities', 10, 'tracking', '', null],
            'customer'      => ['Customer', 22, 'tracking', '', null],
            'created'       => ['Created', 13, 'tracking', '', null],
            'id'            => ['Lead ID', 9, 'tracking', '(keep to update)', null],
        ];
        return $c;
    }

    /**
     * $rows: one array per lead keyed like columns() (contact1 / contact2 as arrays, dates as Y-m-d).
     * $lists: list key => values. $o: columns() options + store, title, url (lead page with __ID__), today (Y-m-d).
     */
    public static function workbook(array $rows, array $lists, array $o): Spreadsheet
    {
        $cols = self::columns($o);
        $keys = array_keys($cols);
        $L = fn (string $k) => Coordinate::stringFromColumnIndex(array_search($k, $keys, true) + 1);
        $lastCol = Coordinate::stringFromColumnIndex(count($keys));
        $n = count($rows);
        $first = self::FIRST_ROW;
        $last = $first + max($n, 1) - 1;
        $dvLast = $first + max($n + 300, 500);   // dropdowns reach below the data for new rows

        $book = new Spreadsheet();
        $book->getProperties()->setCreator('Mobiz ERP')->setTitle($o['title'] ?? 'Leads')->setSubject('Leads');
        $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        /* ---------- Lists ---------- */
        $lsheet = new Worksheet($book, 'Lists');
        $book->addSheet($lsheet);
        $listRef = [];
        $lc = 0;
        $listTitles = ['category' => 'Category', 'size' => 'Size', 'presence' => 'Emirate / presence', 'need' => $cols['need'][0],
            'status' => 'Lead Status', 'source' => 'Lead Source', 'users' => 'Users', 'service' => 'Type of service', 'lead_type' => 'Lead type'];
        foreach ($listTitles as $lk => $title) {
            $vals = array_values(array_filter(array_map('strval', $lists[$lk] ?? []), fn ($v) => $v !== ''));
            if (!$vals) continue;
            $col = Coordinate::stringFromColumnIndex(++$lc);
            $lsheet->setCellValue($col . '1', $title);
            foreach ($vals as $i => $v) $lsheet->setCellValueExplicit($col . ($i + 2), $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $lsheet->getColumnDimension($col)->setWidth(max(14, min(40, max(array_map('mb_strlen', $vals + [$title])) + 3)));
            $listRef[$lk] = "'Lists'!\$" . $col . '$2:$' . $col . '$' . (count($vals) + 1);
        }
        if ($lc) {
            $lsheet->getStyle('A1:' . Coordinate::stringFromColumnIndex($lc) . '1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334155']],
            ]);
            $lsheet->freezePane('A2');
        } else {
            $lsheet->setCellValue('A1', 'No lists are set up yet (CRM → Settings → Lists).');
        }

        /* ---------- Leads ---------- */
        $s = $book->getSheet(0)->setTitle('Leads');
        $s->getSheetView()->setZoomScale(90);
        $s->setShowGridlines(false);

        // row 1: title
        $s->setCellValue('A1', ($o['title'] ?? 'Leads'));
        $s->mergeCells('A1:' . $L('qualify_reason') . '1');
        $s->setCellValue($L('contact1') . '1', $n
            ? 'Edit and import this file back to update leads — keep the Lead ID column. Rows without a Lead ID are added as new leads.'
            : 'Fill one row per company from row ' . $first . '. A second contact can go in Contact 2. Lead Status and Source must be from the lists.');
        $s->mergeCells($L('contact1') . '1:' . $lastCol . '1');
        $s->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1E1B4B');
        $s->getStyle($L('contact1') . '1')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('64748B');
        $s->getStyle($L('contact1') . '1')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $s->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $s->getRowDimension(1)->setRowHeight(30);

        // row 2: groups, row 3: headers, row 4: hints
        $groupStart = null; $groupKey = null;
        $flush = function ($endIdx) use (&$groupStart, &$groupKey, $s) {
            if ($groupKey === null) return;
            [$label, $dark] = self::GROUPS[$groupKey];
            $a = Coordinate::stringFromColumnIndex($groupStart) . '2';
            $b = Coordinate::stringFromColumnIndex($endIdx) . '2';
            $s->setCellValue($a, $label);
            if ($a !== $b) $s->mergeCells($a . ':' . $b);
            $s->getStyle($a . ':' . $b)->applyFromArray([
                'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $dark]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
            ]);
        };
        $i = 0;
        foreach ($cols as $key => [$head, $width, $group, $hint]) {
            $i++;
            if ($group !== $groupKey) { $flush($i - 1); $groupStart = $i; $groupKey = $group; }
            $col = Coordinate::stringFromColumnIndex($i);
            $s->setCellValue($col . self::HEAD_ROW, $head);
            if ($hint !== '') $s->setCellValue($col . '4', $hint);
            $s->getColumnDimension($col)->setWidth($width);
            [, $dark, $tint] = self::GROUPS[$group];
            $s->getStyle($col . self::HEAD_ROW)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $dark]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $tint]],
                'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $dark]]],
            ]);
        }
        $flush($i);
        $s->getStyle('A3:' . $lastCol . '3')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $s->getRowDimension(3)->setRowHeight(30);
        $s->getStyle('A4:' . $lastCol . '4')->applyFromArray([
            'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '64748B']],
            'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP],
        ]);

        // data
        $r = $first;
        foreach ($rows as $row) {
            foreach ($keys as $ci => $key) {
                $cell = Coordinate::stringFromColumnIndex($ci + 1) . $r;
                $v = $row[$key] ?? null;
                if ($key === 'contact1' || $key === 'contact2') $v = self::contactText($v);
                if ($v === null || $v === '' || $v === []) continue;
                if (in_array($key, ['follow_up', 'last_activity', 'created'], true)) {
                    // a calendar date, with no time zone shift (PHPToExcel on a timestamp moved 15-Dec to 14-Dec)
                    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $v, $m)) { $s->setCellValue($cell, XlDate::formattedPHPToExcel((int) $m[1], (int) $m[2], (int) $m[3])); continue; }
                }
                if (in_array($key, ['value', 'activities', 'id'], true) && is_numeric($v)) { $s->setCellValue($cell, $v + 0); continue; }
                // text cells stay text ("1-10" is not a date, "+971…" is not a number, "=…" is not a formula)
                $s->setCellValueExplicit($cell, (string) $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            if (!empty($row['id']) && !empty($o['url'])) {
                $s->getCell($L('name') . $r)->getHyperlink()->setUrl(str_replace('__ID__', (string) $row['id'], $o['url']))->setTooltip('Open in Mobiz');
            }
            if (!empty($row['website']) && isset($cols['website']) && ($wu = \App\Http\Controllers\MobizErpController::lead_websiteUrl((string) $row['website']))) {
                $s->getCell($L('website') . $r)->getHyperlink()->setUrl($wu);
            }
            if (!empty($row['instagram'])) {
                $ig = self::instagramUrl((string) $row['instagram']);
                if ($ig) $s->getCell($L('instagram') . $r)->getHyperlink()->setUrl($ig);
            }
            $r++;
        }

        $body = 'A' . $first . ':' . $lastCol . $last;
        $s->getStyle($body)->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E5EE']]],
        ]);
        $s->getStyle($L('name') . $first . ':' . $L('name') . $last)->getFont()->setBold(true)->getColor()->setRGB('1E1B4B');
        $s->getStyle($L('instagram') . $first . ':' . $L('instagram') . $last)->getFont()->getColor()->setRGB('BE185D');
        foreach (['follow_up', 'last_activity', 'created'] as $k) {
            $s->getStyle($L($k) . $first . ':' . $L($k) . $dvLast)->getNumberFormat()->setFormatCode('dd-mmm-yyyy');
            $s->getStyle($L($k) . $first . ':' . $L($k) . $last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $s->getStyle($L('value') . $first . ':' . $L('value') . $dvLast)->getNumberFormat()->setFormatCode('#,##0.00;-#,##0.00;"–"');
        foreach (['activities', 'id', 'company_size', 'need'] as $k) {
            $s->getStyle($L($k) . $first . ':' . $L($k) . $last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        $s->getStyle($L('company_size') . $first . ':' . $L('company_size') . $dvLast)->getNumberFormat()->setFormatCode('@');
        $s->getStyle($L('id') . $first . ':' . $L('id') . $last)->getFont()->getColor()->setRGB('94A3B8');

        // banding that survives sorting, and colours that follow the value
        $cond = [];

        $needCol = $L('need');
        $paint = [
            ['YES', 'DCFCE7', '166534'], ['NOW', 'DCFCE7', '166534'],
            ['MAYBE', 'FEF3C7', '92400E'], ['LATER', 'FEF3C7', '92400E'],
            ['NO', 'F1F5F9', '64748B'], ['ADD TO FUTURE PIPELINE', 'E0E7FF', '3730A3'],
        ];
        foreach ($paint as [$text, $bg, $fg]) {
            $c = new Conditional();
            $c->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition('UPPER(TRIM(' . $needCol . $first . '))="' . $text . '"');
            $c->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB($bg);
            $c->getStyle()->getFont()->setBold(true)->getColor()->setRGB($fg);
            $cond[] = $c;
        }
        $s->getStyle($needCol . $first . ':' . $needCol . $dvLast)->setConditionalStyles($cond);

        $fu = $L('follow_up');
        $over = new Conditional();
        $over->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition('AND(' . $fu . $first . '<>"",' . $fu . $first . '<TODAY())');
        $over->getStyle()->getFont()->setBold(true)->getColor()->setRGB('B91C1C');
        $over->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('FEE2E2');
        $today = new Conditional();
        $today->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition($fu . $first . '=TODAY()');
        $today->getStyle()->getFont()->setBold(true)->getColor()->setRGB('92400E');
        $today->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('FEF3C7');
        $s->getStyle($fu . $first . ':' . $fu . $last)->setConditionalStyles([$over, $today]);
        // banding last: rules are numbered in the order they are added, and LibreOffice applies only the first match
        $band = new Conditional();
        $band->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition('MOD(ROW(),2)=0');
        $band->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('F8F8FC');
        $s->getStyle($body)->setConditionalStyles([$band]);

        // dropdowns
        foreach ($cols as $key => $def) {
            $lk = $def[4] ?? null;
            if (!$lk || empty($listRef[$lk])) continue;
            $strict = in_array($lk, ['status', 'source', 'users'], true);
            $dv = new DataValidation();
            $dv->setType(DataValidation::TYPE_LIST)->setFormula1($listRef[$lk])->setAllowBlank(true)
                ->setShowDropDown(true)->setShowErrorMessage(true)->setShowInputMessage(false)
                ->setErrorStyle($strict ? DataValidation::STYLE_STOP : DataValidation::STYLE_WARNING)
                ->setErrorTitle($def[0])
                ->setError($strict ? 'Pick a value from the list (Lists sheet).' : 'Not in the list — it will be rejected on import unless it is added in CRM → Settings → Lists.');
            $s->setDataValidation($L($key) . $first . ':' . $L($key) . $dvLast, $dv);
        }

        $s->freezePane('C' . $first);
        $s->setAutoFilter('A' . self::HEAD_ROW . ':' . $lastCol . $last);
        $s->setSelectedCells('A' . $first);

        $ps = $s->getPageSetup();
        $ps->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A3)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(2, self::HEAD_ROW);
        $s->getPageMargins()->setLeft(0.3)->setRight(0.3)->setTop(0.5)->setBottom(0.5);
        $s->getHeaderFooter()->setOddFooter('&L' . self::hf($o['title'] ?? 'Leads') . '&RPage &P of &N');

        /* ---------- Summary ---------- */
        $sum = new Worksheet($book, 'Summary');
        $book->addSheet($sum, 1);
        $sum->setShowGridlines(false);
        $sum->setCellValue('A1', 'Summary');
        $sum->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('1E1B4B');
        $sum->setCellValue('A2', ($n ? $n . ' lead' . ($n === 1 ? '' : 's') : 'No leads yet') . ' · ' . ($o['today_label'] ?? date('d-M-Y'))
            . ' · the counts follow any change made on the Leads sheet');
        $sum->getStyle('A2')->getFont()->setItalic(true)->setSize(9)->getColor()->setRGB('64748B');
        $sum->getColumnDimension('A')->setWidth(30);
        $sum->getColumnDimension('B')->setWidth(10);
        $sum->getColumnDimension('C')->setWidth(18);
        $sum->getColumnDimension('D')->setWidth(4);
        $sum->getColumnDimension('E')->setWidth(30);
        $sum->getColumnDimension('F')->setWidth(10);
        $sum->getColumnDimension('G')->setWidth(18);

        $range = fn (string $k) => "Leads!\$" . $L($k) . '$' . $first . ':$' . $L($k) . '$' . $last;
        $valR = $range('value');
        $blocks = [
            ['Lead Status', 'status', 'pipeline'], [$cols['need'][0], 'need', 'profile'],
            ['Category', 'category', 'profile'], ['Lead Source', 'source', 'pipeline'],
            ['Size', 'company_size', 'profile'], ['Assigned to', 'assigned', 'pipeline'],
        ];
        $pos = ['A' => 4, 'E' => 4];
        foreach ($blocks as $bi => [$title, $key, $group]) {
            $c0 = $bi % 2 === 0 ? 'A' : 'E';
            $c1 = chr(ord($c0) + 1); $c2 = chr(ord($c0) + 2);
            $row = $pos[$c0];
            // values: the list order first, then anything else found in the data
            $lk = $cols[$key][4] ?? null;
            $vals = array_values(array_unique(array_merge(
                $lk ? array_map('strval', $lists[$lk] ?? []) : [],
                array_map(fn ($x) => (string) ($x[$key] ?? ''), $rows)
            )));
            $vals = array_values(array_filter($vals, fn ($v) => $v !== ''));
            [, $dark, $tint] = self::GROUPS[$group];
            $sum->setCellValue($c0 . $row, $title);
            $sum->setCellValue($c1 . $row, 'Leads');
            $sum->setCellValue($c2 . $row, 'Value (AED)');
            $sum->getStyle($c0 . $row . ':' . $c2 . $row)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $dark]],
            ]);
            $top = $row + 1;
            foreach ($vals as $v) {
                $row++;
                $sum->setCellValueExplicit($c0 . $row, $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                // exact text match (COUNTIF reads a criterion like "1-10" as a date and finds nothing)
                $sum->setCellValue($c1 . $row, '=SUMPRODUCT(--(TRIM(' . $range($key) . ')=' . $c0 . $row . '))');
                $sum->setCellValue($c2 . $row, '=SUMPRODUCT((TRIM(' . $range($key) . ')=' . $c0 . $row . ')*' . $valR . ')');
            }
            $row++;
            $sum->setCellValue($c0 . $row, 'Not set');
            $sum->setCellValue($c1 . $row, $n ? '=SUMPRODUCT((LEN(TRIM(' . $range($key) . '))=0)*(LEN(TRIM(' . $range('name') . '))>0))' : 0);
            $sum->setCellValue($c2 . $row, $n ? '=SUMPRODUCT((LEN(TRIM(' . $range($key) . '))=0)*(LEN(TRIM(' . $range('name') . '))>0),' . $valR . ')' : 0);
            $sum->getStyle($c0 . $row)->getFont()->setItalic(true)->getColor()->setRGB('64748B');
            $row++;
            $sum->setCellValue($c0 . $row, 'Total');
            $sum->setCellValue($c1 . $row, '=SUM(' . $c1 . $top . ':' . $c1 . ($row - 1) . ')');
            $sum->setCellValue($c2 . $row, '=SUM(' . $c2 . $top . ':' . $c2 . ($row - 1) . ')');
            $sum->getStyle($c0 . $row . ':' . $c2 . $row)->applyFromArray([
                'font' => ['bold' => true],
                'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $dark]]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $tint]],
            ]);
            $sum->getStyle($c2 . $top . ':' . $c2 . $row)->getNumberFormat()->setFormatCode('#,##0.00;-#,##0.00;"–"');
            $sum->getStyle($c1 . $top . ':' . $c1 . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $pos[$c0] = $row + 2;
        }

        $sum->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);

        $book->setActiveSheetIndex(0);
        return $book;
    }

    /* =================== import side =================== */

    /** header text → column key ('' when not a column we read) */
    public static function keyForHeader(?string $text, string $needLabel = ''): string
    {
        $h = preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $text)));
        if ($h === '') return '';
        $need = preg_replace('/[^a-z0-9]/', '', mb_strtolower($needLabel));
        $map = [
            'category' => 'category', 'company' => 'name', 'companyname' => 'name', 'name' => 'name',
            'size' => 'company_size', 'companysize' => 'company_size',
            'emiratepresence' => 'presence', 'emirate' => 'presence', 'presence' => 'presence',
            'budgetsignal' => 'budget_signal', 'budget' => 'budget_signal',
            'whyitqualifies' => 'qualify_reason', 'whyqualifies' => 'qualify_reason',
            'whotoaskfor' => 'ask_for', 'askfor' => 'ask_for',
            'contact1' => 'contact1', 'contact2' => 'contact2', 'contact' => 'contact1',
            'instagram' => 'instagram', 'website' => 'website', 'companywebsite' => 'website', 'web' => 'website',
            'leadstatus' => 'status', 'statusname' => 'status', 'status' => 'status', 'stage' => 'status',
            'leadsource' => 'source', 'sourcename' => 'source', 'source' => 'source',
            'typeofservice' => 'service', 'service' => 'service', 'leadtype' => 'lead_type',
            'brands' => 'brands', 'class' => 'class', 'countryjurisdiction' => 'country', 'country' => 'country',
            'assignedto' => 'assigned', 'assignedtoname' => 'assigned',
            'leadowner' => 'owner', 'leadownername' => 'owner', 'owner' => 'owner',
            'potentialvalue' => 'value', 'potentialvalueaed' => 'value', 'value' => 'value',
            // the old template's one-contact-per-row columns
            'contactname' => 'contact_name', 'contactemail' => 'contact_email', 'contactphone' => 'contact_phone', 'contactrole' => 'contact_role',
            'leadid' => 'id', 'id' => 'id',
        ];
        if (isset($map[$h])) return $map[$h];
        if (str_starts_with($h, 'companyname')) return 'name';
        if (($need !== '' && str_starts_with($h, $need)) || str_starts_with($h, 'needs') || $h === 'need') return 'need';
        return '';
    }

    /**
     * Finds the header row (the one with a Company column) in the first 6 rows.
     * Returns [row index (0-based), key => column index]; [-1, []] when none.
     */
    public static function headerMap(array $rows, string $needLabel = ''): array
    {
        foreach (array_slice($rows, 0, 6, true) as $ri => $row) {
            $map = [];
            foreach ((array) $row as $ci => $text) {
                $k = self::keyForHeader(is_scalar($text) ? (string) $text : '', $needLabel);
                if ($k !== '' && !isset($map[$k])) $map[$k] = $ci;
            }
            if (isset($map['name'])) return [$ri, $map];
        }
        return [-1, []];
    }

    /** the hints row under the headers: every filled cell is "( … )" */
    public static function isHintRow(array $row): bool
    {
        $filled = array_filter(array_map(fn ($v) => trim((string) $v), $row), fn ($v) => $v !== '');
        if (!$filled) return false;
        foreach ($filled as $v) if (!preg_match('/^\(.*\)$/s', $v)) return false;
        return true;
    }

    /** one contact as cell text: "Name — Role", phone, email, LinkedIn, one per line */
    public static function contactText($c): string
    {
        if (!is_array($c)) return trim((string) $c);
        $head = trim((string) ($c['name'] ?? ''));
        if (!empty($c['role'])) $head .= ($head !== '' ? ' — ' : '') . trim($c['role']);
        return implode("\n", array_values(array_filter([$head, $c['phone'] ?? '', $c['email'] ?? '', $c['linkedin'] ?? ''],
            fn ($v) => trim((string) $v) !== '')));
    }

    /** a contact cell back into parts; any order, one item per line (or separated by ; or ·) */
    public static function parseContact($text): ?array
    {
        $text = trim((string) $text);
        if ($text === '') return null;
        $c = ['contact_name' => null, 'role' => null, 'phone' => null, 'email' => null, 'linkedin' => null];
        $rest = [];
        foreach (preg_split('/\r\n|\r|\n|;|·/u', $text) as $part) {
            $part = trim($part);
            if ($part === '') continue;
            if (!$c['linkedin'] && preg_match('~(https?://)?([a-z]{2,3}\.)?linkedin\.com/\S+~i', $part, $m)) { $c['linkedin'] = $m[0]; $part = trim(str_replace($m[0], '', $part)); }
            if (!$c['email'] && preg_match('/[^\s@,<>]+@[^\s@,<>]+\.[a-z]{2,}/i', $part, $m)) { $c['email'] = $m[0]; $part = trim(str_replace($m[0], '', $part)); }
            if (!$c['phone'] && preg_match('/\+?\d[\d\s\-().]{6,}\d/', $part, $m) && strlen(preg_replace('/\D/', '', $m[0])) >= 7) {
                $c['phone'] = preg_replace('/(?!^\+)[^\d]/', '', $m[0]); $part = trim(str_replace($m[0], '', $part));
            }
            $part = trim($part, " \t-–—,:|");
            if ($part !== '') $rest[] = $part;
        }
        if ($rest) {
            $head = array_shift($rest);
            $bits = preg_split('/\s+[—–-]\s+/u', $head, 2);
            $c['contact_name'] = trim($bits[0]) ?: null;
            $role = trim($bits[1] ?? implode(', ', $rest));
            $c['role'] = $role !== '' ? mb_substr($role, 0, 100) : null;
        }
        return ($c['contact_name'] || $c['phone'] || $c['email'] || $c['linkedin']) ? $c : null;
    }

    public static function instagramUrl(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') return null;
        if (preg_match('~^(https?://)?(www\.)?instagram\.com/~i', $v)) return preg_match('~^https?://~i', $v) ? $v : 'https://' . $v;
        $h = ltrim($v, '@');
        return preg_match('/^[A-Za-z0-9._]{1,30}$/', $h) ? 'https://instagram.com/' . $h : null;
    }

    private static function hf(string $t): string
    {
        return str_replace('&', '&&', $t);
    }
}
