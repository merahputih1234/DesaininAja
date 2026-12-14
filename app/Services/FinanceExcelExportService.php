<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menghasilkan file Excel (.xlsx) Laporan Keuangan DesaininAja lengkap dengan
 * kartu ringkasan berformula, tabel transaksi, tabel data diagram, dan 4 grafik native Excel.
 */
class FinanceExcelExportService
{
    private const MONTHS_ID_SHORT = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    private const MONTHS_ID_LONG = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private const CHART_PALETTE = [
        '2338D8', '19C6E6', 'FFD43B', 'FF6B57', '10B981', '8B5CF6', 'EC4899', '64748B',
    ];

    /**
     * Menghitung rentang tanggal, label periode, dan nama file untuk filter semua/bulanan/tahunan.
     *
     * @return array{period:string, from:?string, to:?string, month:int, year:int, label:string, filename:string}
     */
    public function resolvePeriod(?string $period, ?int $month, ?int $year): array
    {
        $now = CarbonImmutable::now();
        $y = ($year && $year >= 2020 && $year <= 2100) ? $year : (int) $now->year;
        $m = ($month && $month >= 1 && $month <= 12) ? $month : (int) $now->month;

        $mode = in_array($period, ['all', 'monthly', 'yearly'], true) ? $period : 'all';

        if ($mode === 'monthly') {
            $start = CarbonImmutable::create($y, $m, 1)->startOfMonth();
            $end = $start->endOfMonth();
            $label = self::MONTHS_ID_LONG[$m] . ' ' . $y;
            $slug = sprintf('%04d-%02d', $y, $m);

            return [
                'period' => 'monthly',
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
                'month' => $m,
                'year' => $y,
                'label' => "Bulan {$label}",
                'filename' => "Laporan_Keuangan_DesaininAja_{$slug}.xlsx",
            ];
        }

        if ($mode === 'yearly') {
            $start = CarbonImmutable::create($y, 1, 1)->startOfYear();
            $end = $start->endOfYear();

            return [
                'period' => 'yearly',
                'from' => $start->toDateString(),
                'to' => $end->toDateString(),
                'month' => $m,
                'year' => $y,
                'label' => "Tahun {$y}",
                'filename' => "Laporan_Keuangan_DesaininAja_{$y}.xlsx",
            ];
        }

        return [
            'period' => 'all',
            'from' => null,
            'to' => null,
            'month' => $m,
            'year' => $y,
            'label' => 'Semua periode',
            'filename' => 'Laporan_Keuangan_DesaininAja_Semua.xlsx',
        ];
    }

    /**
     * Membuat binary .xlsx lengkap sesuai template DesaininAja.
     */
    public function generate(?string $period = 'all', ?int $month = null, ?int $year = null): array
    {
        $meta = $this->resolvePeriod($period, $month, $year);
        $rows = $this->fetchRows($meta['from'], $meta['to']);

        $isEmpty = $rows->isEmpty();
        if ($isEmpty) {
            $rows = collect([[
                'txn_no' => '-',
                'date_serial' => null,
                'date_text' => 'Tidak ada transaksi',
                'period_label' => $meta['label'],
                'kind' => '-',
                'category' => '-',
                'description' => 'Belum ada transaksi disetujui pada periode ini.',
                'in' => null,
                'out' => null,
                'status' => '-',
            ]]);
        }

        $rowCount = $rows->count();
        $firstDataRow = 8;
        $lastDataRow = $firstDataRow + $rowCount - 1;
        $totalRow = $lastDataRow + 1;

        // Kelompokkan data diagram
        $periodSummaries = $this->summarizeByPeriod($rows);
        $serviceSummaries = $this->summarizeByCategory($rows, 'Pendapatan');
        $expenseSummaries = $this->summarizeByCategory($rows, 'Pengeluaran');

        if (empty($periodSummaries)) {
            $periodSummaries = [['label' => $meta['label'], 'rev' => 0, 'exp' => 0]];
        }
        if (empty($serviceSummaries)) {
            $serviceSummaries = [['label' => 'Belum ada pendapatan', 'val' => 0]];
        }
        if (empty($expenseSummaries)) {
            $expenseSummaries = [['label' => 'Belum ada pengeluaran', 'val' => 0]];
        }

        $diagramTitleRow = $totalRow + 36;
        $diagramHeaderRow = $diagramTitleRow + 1;
        $diagramFirstRow = $diagramHeaderRow + 1;

        $diagramMaxRows = max(count($periodSummaries), count($serviceSummaries), count($expenseSummaries));
        $diagramPeriodLastRow = $diagramFirstRow + count($periodSummaries) - 1;
        $diagramServiceLastRow = $diagramFirstRow + count($serviceSummaries) - 1;
        $diagramExpenseLastRow = $diagramFirstRow + count($expenseSummaries) - 1;
        $noteRow = $diagramFirstRow + $diagramMaxRows + 1;

        // Nilai cached untuk formula Excel
        $revTotal = (int) $rows->where('kind', 'Pendapatan')->sum(fn ($r) => (int) ($r['in'] ?? 0) - (int) ($r['out'] ?? 0));
        $expTotal = (int) $rows->where('kind', 'Pengeluaran')->sum(fn ($r) => (int) ($r['out'] ?? 0) - (int) ($r['in'] ?? 0));
        $profitTotal = $revTotal - $expTotal;
        $inTotal = (int) $rows->sum(fn ($r) => (int) ($r['in'] ?? 0));
        $outTotal = (int) $rows->sum(fn ($r) => (int) ($r['out'] ?? 0));
        $cashTotal = $inTotal - $outTotal;

        $sheet1Xml = $this->buildSheetXml(
            $meta,
            $rows,
            $firstDataRow,
            $lastDataRow,
            $totalRow,
            $revTotal,
            $expTotal,
            $profitTotal,
            $inTotal,
            $outTotal,
            $cashTotal,
            $diagramTitleRow,
            $diagramHeaderRow,
            $diagramFirstRow,
            $diagramMaxRows,
            $periodSummaries,
            $serviceSummaries,
            $expenseSummaries,
            $noteRow,
        );

        $drawingXml = $this->buildDrawingXml($totalRow);
        $chart1Xml = $this->buildChart1Xml($diagramHeaderRow, $diagramFirstRow, $diagramPeriodLastRow);
        $chart2Xml = $this->buildChart2Xml($diagramHeaderRow, $diagramFirstRow, $diagramServiceLastRow, count($serviceSummaries));
        $chart3Xml = $this->buildChart3Xml($diagramHeaderRow, $diagramFirstRow, $diagramServiceLastRow);
        $chart4Xml = $this->buildChart4Xml($diagramHeaderRow, $diagramFirstRow, $diagramExpenseLastRow, count($expenseSummaries));

        $files = [
            '[Content_Types].xml' => $this->contentTypesXml(),
            '_rels/.rels' => $this->rootRelsXml(),
            'docProps/app.xml' => $this->appPropsXml(),
            'docProps/core.xml' => $this->corePropsXml(),
            'xl/workbook.xml' => $this->workbookXml($lastDataRow),
            'xl/_rels/workbook.xml.rels' => $this->workbookRelsXml(),
            'xl/styles.xml' => $this->stylesXml(),
            'xl/theme/theme1.xml' => $this->themeXml(),
            'xl/worksheets/sheet1.xml' => $sheet1Xml,
            'xl/worksheets/_rels/sheet1.xml.rels' => $this->sheet1RelsXml(),
            'xl/drawings/drawing1.xml' => $drawingXml,
            'xl/drawings/_rels/drawing1.xml.rels' => $this->drawing1RelsXml(),
            'xl/charts/chart1.xml' => $chart1Xml,
            'xl/charts/chart2.xml' => $chart2Xml,
            'xl/charts/chart3.xml' => $chart3Xml,
            'xl/charts/chart4.xml' => $chart4Xml,
        ];

        return [
            'content' => $this->buildZip($files),
            'filename' => $meta['filename'],
            'meta' => $meta,
        ];
    }

    private function fetchRows(?string $from, ?string $to): Collection
    {
        $raw = DB::table('financial_transactions as f')
            ->join('transaction_categories as c', 'c.id', '=', 'f.category_id')
            ->leftJoin('expense_categories as e', 'e.id', '=', 'f.expense_category_id')
            ->leftJoin('orders as o', 'o.id', '=', 'f.order_id')
            ->where('f.status', 'approved')
            ->when($from, fn ($q) => $q->whereDate('f.transaction_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('f.transaction_date', '<=', $to))
            ->orderByRaw('CASE WHEN f.transaction_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('f.transaction_date')
            ->orderBy('f.txn_no')
            ->orderBy('f.id')
            ->select(
                'f.txn_no',
                'f.transaction_date',
                'f.direction',
                'f.amount',
                'f.description',
                'f.order_id',
                'f.is_historical',
                'c.code as category_code',
                'c.name as category_name',
                'e.name as expense_name',
                'o.order_no',
            )
            ->get();

        $orderIds = $raw->pluck('order_id')->filter()->unique()->values();
        $orderServices = [];
        if ($orderIds->isNotEmpty()) {
            $items = DB::table('order_items as oi')
                ->join('services as s', 's.id', '=', 'oi.service_id')
                ->whereIn('oi.order_id', $orderIds)
                ->orderBy('oi.id')
                ->select('oi.order_id', 's.slug', 's.name')
                ->get();

            foreach ($items as $item) {
                if (! isset($orderServices[$item->order_id])) {
                    $orderServices[$item->order_id] = $this->shortServiceLabel((string) $item->slug, (string) $item->name);
                }
            }
        }

        return $raw->map(function ($r) use ($orderServices) {
            $dateSerial = null;
            $dateText = 'Belum diverifikasi';
            $periodLabel = 'Tanpa tanggal';

            if (! empty($r->transaction_date)) {
                $dt = CarbonImmutable::parse($r->transaction_date);
                $dateSerial = (int) floor((gmmktime(0, 0, 0, $dt->month, $dt->day, $dt->year) / 86400) + 25569);
                $dateText = null;
                $periodLabel = (self::MONTHS_ID_SHORT[$dt->month] ?? $dt->format('M')) . ' ' . $dt->year;
            }

            $code = (string) $r->category_code;
            $desc = trim((string) ($r->description ?? ''));
            $orderNo = $r->order_no ? (string) $r->order_no : null;

            [$kind, $catLabel, $fullDesc] = match ($code) {
                'capital_in' => [
                    'Modal',
                    stripos($desc, 'awal') !== false ? 'Modal awal' : 'Tambahan modal',
                    trim("{$r->category_name} {$desc}"),
                ],
                'owner_withdrawal' => [
                    'Penarikan',
                    'Penarikan pemilik',
                    trim("{$r->category_name} {$desc}"),
                ],
                'expense' => [
                    'Pengeluaran',
                    $r->expense_name ? (string) $r->expense_name : 'Lainnya',
                    trim($r->category_name . ($r->expense_name ? " ({$r->expense_name})" : '') . " {$desc}"),
                ],
                'income_dp', 'income_payment', 'refund' => [
                    'Pendapatan',
                    $orderServices[$r->order_id] ?? 'Lainnya',
                    trim("{$r->category_name} {$desc}" . ($orderNo && ! str_contains($desc, $orderNo) ? " · {$orderNo}" : ($orderNo ? " · {$orderNo}" : ''))),
                ],
                default => [
                    'Lainnya',
                    (string) $r->category_name,
                    $desc !== '' ? $desc : (string) $r->category_name,
                ],
            };

            return [
                'txn_no' => (string) $r->txn_no,
                'date_serial' => $dateSerial,
                'date_text' => $dateText,
                'period_label' => $periodLabel,
                'kind' => $kind,
                'category' => $catLabel,
                'description' => $fullDesc,
                'in' => $r->direction === 'in' ? (int) $r->amount : null,
                'out' => $r->direction === 'out' ? (int) $r->amount : null,
                'status' => 'Disetujui',
            ];
        });
    }

    private function shortServiceLabel(string $slug, string $name): string
    {
        return match ($slug) {
            'banner-baliho' => 'Banner',
            'poster-feeds-umkm' => 'Poster',
            'cv' => 'CV',
            'paket-event' => 'Event',
            default => str($name)->before('/')->trim()->limit(22, '')->toString() ?: 'Desain',
        };
    }

    private function summarizeByPeriod(Collection $rows): array
    {
        $map = [];
        foreach ($rows as $r) {
            if ($r['kind'] === '-') {
                continue;
            }
            $p = $r['period_label'];
            if (! isset($map[$p])) {
                $map[$p] = ['label' => $p, 'rev' => 0, 'exp' => 0];
            }
            if ($r['kind'] === 'Pendapatan') {
                $map[$p]['rev'] += (int) ($r['in'] ?? 0) - (int) ($r['out'] ?? 0);
            } elseif ($r['kind'] === 'Pengeluaran') {
                $map[$p]['exp'] += (int) ($r['out'] ?? 0) - (int) ($r['in'] ?? 0);
            }
        }

        return array_values($map);
    }

    private function summarizeByCategory(Collection $rows, string $kind): array
    {
        $map = [];
        foreach ($rows as $r) {
            if ($r['kind'] !== $kind) {
                continue;
            }
            $cat = $r['category'];
            $delta = $kind === 'Pendapatan'
                ? ((int) ($r['in'] ?? 0) - (int) ($r['out'] ?? 0))
                : ((int) ($r['out'] ?? 0) - (int) ($r['in'] ?? 0));
            $map[$cat] = ($map[$cat] ?? 0) + $delta;
        }
        arsort($map);

        $out = [];
        foreach ($map as $label => $val) {
            $out[] = ['label' => (string) $label, 'val' => (int) $val];
        }

        return $out;
    }

    private function esc(string $v): string
    {
        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function inlineCell(string $ref, int $style, string $text): string
    {
        return "<c r=\"{$ref}\" s=\"{$style}\" t=\"inlineStr\"><is><t>{$this->esc($text)}</t></is></c>";
    }

    private function numCell(string $ref, int $style, int|float|null $val): string
    {
        if ($val === null) {
            return "<c r=\"{$ref}\" s=\"{$style}\" t=\"n\"></c>";
        }

        return "<c r=\"{$ref}\" s=\"{$style}\" t=\"n\"><v>{$val}</v></c>";
    }

    private function formulaCell(string $ref, int $style, string $formula, int|float $cached): string
    {
        return "<c r=\"{$ref}\" s=\"{$style}\"><f>{$this->esc($formula)}</f><v>{$cached}</v></c>";
    }

    private function buildSheetXml(
        array $meta,
        Collection $rows,
        int $firstDataRow,
        int $lastDataRow,
        int $totalRow,
        int $revTotal,
        int $expTotal,
        int $profitTotal,
        int $inTotal,
        int $outTotal,
        int $cashTotal,
        int $diagramTitleRow,
        int $diagramHeaderRow,
        int $diagramFirstRow,
        int $diagramMaxRows,
        array $periodSummaries,
        array $serviceSummaries,
        array $expenseSummaries,
        int $noteRow,
    ): string {
        $subtitle = "Transaksi disetujui · Periode: {$meta['label']}";

        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml[] = '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $xml[] = '<sheetPr><outlinePr summaryBelow="1" summaryRight="1"/><pageSetUpPr fitToPage="1"/></sheetPr>';
        $xml[] = "<dimension ref=\"A1:J{$noteRow}\"/>";
        $xml[] = '<sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="7" topLeftCell="A8" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A1" sqref="A1"/></sheetView></sheetViews>';
        $xml[] = '<sheetFormatPr baseColWidth="8" defaultRowHeight="15"/>';
        $xml[] = '<cols>'
            . '<col width="2" customWidth="1" min="1" max="1"/>'
            . '<col width="15" customWidth="1" min="2" max="2"/>'
            . '<col width="19" customWidth="1" min="3" max="3"/>'
            . '<col width="15" customWidth="1" min="4" max="4"/>'
            . '<col width="13" customWidth="1" min="5" max="5"/>'
            . '<col width="13" customWidth="1" min="6" max="6"/>'
            . '<col width="62" customWidth="1" min="7" max="7"/>'
            . '<col width="14" customWidth="1" min="8" max="8"/>'
            . '<col width="14" customWidth="1" min="9" max="9"/>'
            . '<col width="12" customWidth="1" min="10" max="10"/>'
            . '</cols>';
        $xml[] = '<sheetData>';

        // Row 1 & 2: Header Banner
        $xml[] = '<row r="1" ht="36" customHeight="1">'
            . $this->numCell('A1', 1, null)
            . $this->inlineCell('B1', 2, 'Laporan keuangan DesaininAja')
            . $this->numCell('C1', 1, null) . $this->numCell('D1', 1, null) . $this->numCell('E1', 1, null)
            . $this->numCell('F1', 1, null) . $this->numCell('G1', 1, null) . $this->numCell('H1', 1, null)
            . $this->numCell('I1', 1, null) . $this->numCell('J1', 1, null)
            . '</row>';

        $xml[] = '<row r="2" ht="22" customHeight="1">'
            . $this->numCell('A2', 1, null)
            . $this->inlineCell('B2', 3, $subtitle)
            . $this->numCell('C2', 1, null) . $this->numCell('D2', 1, null) . $this->numCell('E2', 1, null)
            . $this->numCell('F2', 1, null) . $this->numCell('G2', 1, null) . $this->numCell('H2', 1, null)
            . $this->numCell('I2', 1, null) . $this->numCell('J2', 1, null)
            . '</row>';

        // Row 4 & 5: KPI Cards
        $xml[] = '<row r="4" ht="24" customHeight="1">'
            . $this->inlineCell('B4', 4, 'Pendapatan')
            . $this->inlineCell('D4', 5, 'Pengeluaran')
            . $this->inlineCell('G4', 6, 'Laba bersih')
            . $this->inlineCell('H4', 7, 'Saldo kas')
            . '</row>';

        $revFormula = "SUMIFS(\$H\${$firstDataRow}:\$H\${$lastDataRow},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pendapatan\")-SUMIFS(\$I\${$firstDataRow}:\$I\${$lastDataRow},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pendapatan\")";
        $expFormula = "SUMIFS(\$I\${$firstDataRow}:\$I\${$lastDataRow},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pengeluaran\")-SUMIFS(\$H\${$firstDataRow}:\$H\${$lastDataRow},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pengeluaran\")";

        $xml[] = '<row r="5" ht="40" customHeight="1">'
            . $this->formulaCell('B5', 8, $revFormula, $revTotal)
            . $this->formulaCell('D5', 9, $expFormula, $expTotal)
            . $this->formulaCell('G5', 10, 'B5-D5', $profitTotal)
            . $this->formulaCell('H5', 11, "H{$totalRow}-I{$totalRow}", $cashTotal)
            . '</row>';

        // Row 7: Table Headers
        $xml[] = '<row r="7" ht="24" customHeight="1">'
            . $this->inlineCell('B7', 12, 'Nomor')
            . $this->inlineCell('C7', 12, 'Tanggal')
            . $this->inlineCell('D7', 12, 'Periode')
            . $this->inlineCell('E7', 12, 'Jenis')
            . $this->inlineCell('F7', 12, 'Kategori')
            . $this->inlineCell('G7', 12, 'Keterangan')
            . $this->inlineCell('H7', 12, 'Masuk')
            . $this->inlineCell('I7', 12, 'Keluar')
            . $this->inlineCell('J7', 12, 'Status')
            . '</row>';

        // Rows 8..lastDataRow: Transactions
        $rIdx = $firstDataRow;
        foreach ($rows->values() as $idx => $row) {
            $even = ($idx % 2) === 1;
            $sText = $even ? 17 : 13;
            $sDate = $even ? 18 : 14;
            $sWrap = $even ? 19 : 15;
            $sMoney = $even ? 20 : 16;

            $dateCell = $row['date_serial'] !== null
                ? $this->numCell("C{$rIdx}", $sDate, $row['date_serial'])
                : $this->inlineCell("C{$rIdx}", $sDate, (string) $row['date_text']);

            $xml[] = "<row r=\"{$rIdx}\" ht=\"32\" customHeight=\"1\">"
                . $this->inlineCell("B{$rIdx}", $sText, $row['txn_no'])
                . $dateCell
                . $this->inlineCell("D{$rIdx}", $sText, $row['period_label'])
                . $this->inlineCell("E{$rIdx}", $sText, $row['kind'])
                . $this->inlineCell("F{$rIdx}", $sText, $row['category'])
                . $this->inlineCell("G{$rIdx}", $sWrap, $row['description'])
                . $this->numCell("H{$rIdx}", $sMoney, $row['in'])
                . $this->numCell("I{$rIdx}", $sMoney, $row['out'])
                . $this->inlineCell("J{$rIdx}", $sText, $row['status'])
                . '</row>';
            $rIdx++;
        }

        // Total Row
        $xml[] = "<row r=\"{$totalRow}\">"
            . $this->inlineCell("B{$totalRow}", 21, 'Total kas')
            . $this->numCell("C{$totalRow}", 21, null)
            . $this->numCell("D{$totalRow}", 21, null)
            . $this->numCell("E{$totalRow}", 21, null)
            . $this->numCell("F{$totalRow}", 21, null)
            . $this->numCell("G{$totalRow}", 21, null)
            . $this->formulaCell("H{$totalRow}", 22, "SUM(\$H\${$firstDataRow}:\$H\${$lastDataRow})", $inTotal)
            . $this->formulaCell("I{$totalRow}", 22, "SUM(\$I\${$firstDataRow}:\$I\${$lastDataRow})", $outTotal)
            . $this->numCell("J{$totalRow}", 21, null)
            . '</row>';

        // Data diagram section
        $xml[] = "<row r=\"{$diagramTitleRow}\">"
            . $this->inlineCell("B{$diagramTitleRow}", 23, 'Data diagram')
            . '</row>';

        $xml[] = "<row r=\"{$diagramHeaderRow}\">"
            . $this->inlineCell("B{$diagramHeaderRow}", 24, 'Periode')
            . $this->inlineCell("C{$diagramHeaderRow}", 24, 'Pendapatan')
            . $this->inlineCell("D{$diagramHeaderRow}", 24, 'Pengeluaran')
            . $this->inlineCell("E{$diagramHeaderRow}", 24, 'Layanan')
            . $this->inlineCell("F{$diagramHeaderRow}", 24, 'Pendapatan')
            . $this->inlineCell("H{$diagramHeaderRow}", 24, 'Biaya')
            . $this->inlineCell("I{$diagramHeaderRow}", 24, 'Jumlah')
            . '</row>';

        for ($i = 0; $i < $diagramMaxRows; $i++) {
            $dr = $diagramFirstRow + $i;
            $cells = '';
            if (isset($periodSummaries[$i])) {
                $ps = $periodSummaries[$i];
                $fRev = "SUMIFS(\$H\${$firstDataRow}:\$H\${$lastDataRow},\$D\${$firstDataRow}:\$D\${$lastDataRow},B{$dr},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pendapatan\")-SUMIFS(\$I\${$firstDataRow}:\$I\${$lastDataRow},\$D\${$firstDataRow}:\$D\${$lastDataRow},B{$dr},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pendapatan\")";
                $fExp = "SUMIFS(\$I\${$firstDataRow}:\$I\${$lastDataRow},\$D\${$firstDataRow}:\$D\${$lastDataRow},B{$dr},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pengeluaran\")-SUMIFS(\$H\${$firstDataRow}:\$H\${$lastDataRow},\$D\${$firstDataRow}:\$D\${$lastDataRow},B{$dr},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pengeluaran\")";
                $cells .= $this->inlineCell("B{$dr}", 25, $ps['label'])
                    . $this->formulaCell("C{$dr}", 26, $fRev, $ps['rev'])
                    . $this->formulaCell("D{$dr}", 26, $fExp, $ps['exp']);
            }
            if (isset($serviceSummaries[$i])) {
                $ss = $serviceSummaries[$i];
                $fSvc = "SUMIFS(\$H\${$firstDataRow}:\$H\${$lastDataRow},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pendapatan\",\$F\${$firstDataRow}:\$F\${$lastDataRow},E{$dr})-SUMIFS(\$I\${$firstDataRow}:\$I\${$lastDataRow},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pendapatan\",\$F\${$firstDataRow}:\$F\${$lastDataRow},E{$dr})";
                $cells .= $this->inlineCell("E{$dr}", 25, $ss['label'])
                    . $this->formulaCell("F{$dr}", 26, $fSvc, $ss['val']);
            }
            if (isset($expenseSummaries[$i])) {
                $es = $expenseSummaries[$i];
                $fCost = "SUMIFS(\$I\${$firstDataRow}:\$I\${$lastDataRow},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pengeluaran\",\$F\${$firstDataRow}:\$F\${$lastDataRow},H{$dr})-SUMIFS(\$H\${$firstDataRow}:\$H\${$lastDataRow},\$E\${$firstDataRow}:\$E\${$lastDataRow},\"Pengeluaran\",\$F\${$firstDataRow}:\$F\${$lastDataRow},H{$dr})";
                $cells .= $this->inlineCell("H{$dr}", 25, $es['label'])
                    . $this->formulaCell("I{$dr}", 26, $fCost, $es['val']);
            }
            $xml[] = "<row r=\"{$dr}\">{$cells}</row>";
        }

        $noteText = "Catatan: modal dan penarikan pemilik tidak dihitung sebagai pendapatan/pengeluaran. Periode: {$meta['label']}.";
        $xml[] = "<row r=\"{$noteRow}\">" . $this->inlineCell("B{$noteRow}", 27, $noteText) . '</row>';

        $xml[] = '</sheetData>';
        $xml[] = "<autoFilter ref=\"B7:J{$lastDataRow}\"/>";
        $xml[] = '<mergeCells count="6"><mergeCell ref="D5:F5"/><mergeCell ref="B5:C5"/><mergeCell ref="H5:J5"/><mergeCell ref="D4:F4"/><mergeCell ref="H4:J4"/><mergeCell ref="B4:C4"/></mergeCells>';
        $xml[] = '<pageMargins left="0.75" right="0.75" top="1" bottom="1" header="0.5" footer="0.5"/>';
        $xml[] = '<pageSetup orientation="landscape" fitToHeight="0" fitToWidth="1"/>';
        $xml[] = '<drawing r:id="rId1"/>';
        $xml[] = '</worksheet>';

        return implode('', $xml);
    }

    private function buildDrawingXml(int $totalRow): string
    {
        $topRow = $totalRow + 1;
        $bottomRow = $totalRow + 17;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<wsDr xmlns="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing">'
            . $this->chartAnchor(1, 'Chart 1', 'rId1', 1, $topRow, 4860000, 2700000)
            . $this->chartAnchor(2, 'Chart 2', 'rId2', 6, $topRow, 5760000, 2700000)
            . $this->chartAnchor(3, 'Chart 3', 'rId3', 1, $bottomRow, 4860000, 2700000)
            . $this->chartAnchor(4, 'Chart 4', 'rId4', 6, $bottomRow, 5760000, 2700000)
            . '</wsDr>';
    }

    private function chartAnchor(int $id, string $name, string $rId, int $col, int $row, int $cx, int $cy): string
    {
        return "<oneCellAnchor><from><col>{$col}</col><colOff>0</colOff><row>{$row}</row><rowOff>0</rowOff></from>"
            . "<ext cx=\"{$cx}\" cy=\"{$cy}\"/>"
            . "<graphicFrame><nvGraphicFramePr><cNvPr id=\"{$id}\" name=\"{$name}\"/><cNvGraphicFramePr/></nvGraphicFramePr><xfrm/>"
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/chart">'
            . "<c:chart xmlns:c=\"http://schemas.openxmlformats.org/drawingml/2006/chart\" xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\" r:id=\"{$rId}\"/>"
            . '</a:graphicData></a:graphic></graphicFrame><clientData/></oneCellAnchor>';
    }

    private function buildChart1Xml(int $hdrRow, int $firstRow, int $lastRow): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<chartSpace xmlns="http://schemas.openxmlformats.org/drawingml/2006/chart"><roundedCorners val="0"/><chart>'
            . '<title><tx><rich><a:bodyPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"/><a:p xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:pPr><a:defRPr/></a:pPr><a:r><a:t>Pendapatan vs pengeluaran</a:t></a:r></a:p></rich></tx><overlay val="0"/></title>'
            . '<plotArea><barChart><barDir val="col"/><grouping val="clustered"/>'
            . "<ser><idx val=\"0\"/><order val=\"0\"/><tx><strRef><f>'Keuangan'!C{$hdrRow}</f></strRef></tx><spPr><a:solidFill xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:srgbClr val=\"2338D8\"/></a:solidFill><a:ln xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:prstDash val=\"solid\"/></a:ln></spPr><cat><numRef><f>'Keuangan'!\$B\${$firstRow}:\$B\${$lastRow}</f></numRef></cat><val><numRef><f>'Keuangan'!\$C\${$firstRow}:\$C\${$lastRow}</f></numRef></val></ser>"
            . "<ser><idx val=\"1\"/><order val=\"1\"/><tx><strRef><f>'Keuangan'!D{$hdrRow}</f></strRef></tx><spPr><a:solidFill xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:srgbClr val=\"FF6B57\"/></a:solidFill><a:ln xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:prstDash val=\"solid\"/></a:ln></spPr><cat><numRef><f>'Keuangan'!\$B\${$firstRow}:\$B\${$lastRow}</f></numRef></cat><val><numRef><f>'Keuangan'!\$D\${$firstRow}:\$D\${$lastRow}</f></numRef></val></ser>"
            . '<dLbls><numFmt formatCode="#,##0"/><showLegendKey val="0"/><showVal val="1"/><showCatName val="0"/><showSerName val="0"/><showPercent val="0"/></dLbls>'
            . '<gapWidth val="150"/><axId val="10"/><axId val="100"/></barChart>'
            . '<catAx><axId val="10"/><scaling><orientation val="minMax"/></scaling><delete val="0"/><axPos val="l"/><majorTickMark val="none"/><minorTickMark val="none"/><crossAx val="100"/><lblOffset val="100"/></catAx>'
            . '<valAx><axId val="100"/><scaling><orientation val="minMax"/></scaling><delete val="0"/><axPos val="l"/><numFmt formatCode="#,##0" sourceLinked="0"/><majorTickMark val="none"/><minorTickMark val="none"/><crossAx val="10"/></valAx>'
            . '</plotArea><legend><legendPos val="b"/><overlay val="0"/></legend><plotVisOnly val="1"/><dispBlanksAs val="gap"/></chart></chartSpace>';
    }

    private function buildChart2Xml(int $hdrRow, int $firstRow, int $lastRow, int $count): string
    {
        $dPts = '';
        for ($i = 0; $i < $count; $i++) {
            $color = self::CHART_PALETTE[$i % count(self::CHART_PALETTE)];
            $dPts .= "<dPt><idx val=\"{$i}\"/><spPr><a:solidFill xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:srgbClr val=\"{$color}\"/></a:solidFill><a:ln xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:prstDash val=\"solid\"/></a:ln></spPr></dPt>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<chartSpace xmlns="http://schemas.openxmlformats.org/drawingml/2006/chart"><roundedCorners val="0"/><chart>'
            . '<title><tx><rich><a:bodyPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"/><a:p xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:pPr><a:defRPr/></a:pPr><a:r><a:t>Porsi pendapatan per layanan</a:t></a:r></a:p></rich></tx><overlay val="0"/></title>'
            . '<plotArea><doughnutChart><varyColors val="1"/>'
            . "<ser><idx val=\"0\"/><order val=\"0\"/><tx><strRef><f>'Keuangan'!F{$hdrRow}</f></strRef></tx><spPr><a:ln xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:prstDash val=\"solid\"/></a:ln></spPr>{$dPts}<cat><numRef><f>'Keuangan'!\$E\${$firstRow}:\$E\${$lastRow}</f></numRef></cat><val><numRef><f>'Keuangan'!\$F\${$firstRow}:\$F\${$lastRow}</f></numRef></val></ser>"
            . '<dLbls><showLegendKey val="0"/><showVal val="0"/><showCatName val="0"/><showSerName val="0"/><showPercent val="1"/></dLbls>'
            . '<firstSliceAng val="0"/><holeSize val="55"/></doughnutChart></plotArea>'
            . '<legend><legendPos val="b"/><overlay val="0"/></legend><plotVisOnly val="1"/><dispBlanksAs val="gap"/></chart></chartSpace>';
    }

    private function buildChart3Xml(int $hdrRow, int $firstRow, int $lastRow): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<chartSpace xmlns="http://schemas.openxmlformats.org/drawingml/2006/chart"><roundedCorners val="0"/><chart>'
            . '<title><tx><rich><a:bodyPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"/><a:p xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:pPr><a:defRPr/></a:pPr><a:r><a:t>Pendapatan per layanan (Rp)</a:t></a:r></a:p></rich></tx><overlay val="0"/></title>'
            . '<plotArea><barChart><barDir val="bar"/><grouping val="clustered"/>'
            . "<ser><idx val=\"0\"/><order val=\"0\"/><tx><strRef><f>'Keuangan'!F{$hdrRow}</f></strRef></tx><spPr><a:solidFill xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:srgbClr val=\"19C6E6\"/></a:solidFill><a:ln xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:prstDash val=\"solid\"/></a:ln></spPr><cat><numRef><f>'Keuangan'!\$E\${$firstRow}:\$E\${$lastRow}</f></numRef></cat><val><numRef><f>'Keuangan'!\$F\${$firstRow}:\$F\${$lastRow}</f></numRef></val></ser>"
            . '<dLbls><numFmt formatCode="#,##0"/><showLegendKey val="0"/><showVal val="1"/><showCatName val="0"/><showSerName val="0"/><showPercent val="0"/></dLbls>'
            . '<gapWidth val="150"/><axId val="10"/><axId val="100"/></barChart>'
            . '<catAx><axId val="10"/><scaling><orientation val="minMax"/></scaling><delete val="0"/><axPos val="l"/><majorTickMark val="none"/><minorTickMark val="none"/><crossAx val="100"/><lblOffset val="100"/></catAx>'
            . '<valAx><axId val="100"/><scaling><orientation val="minMax"/></scaling><delete val="0"/><axPos val="l"/><numFmt formatCode="#,##0" sourceLinked="0"/><majorTickMark val="none"/><minorTickMark val="none"/><crossAx val="10"/></valAx>'
            . '</plotArea><plotVisOnly val="1"/><dispBlanksAs val="gap"/></chart></chartSpace>';
    }

    private function buildChart4Xml(int $hdrRow, int $firstRow, int $lastRow, int $count): string
    {
        $palette = ['FF6B57', 'FFD43B', '19C6E6', '2338D8', '8B5CF6', '10B981', 'EC4899', '64748B'];
        $dPts = '';
        for ($i = 0; $i < $count; $i++) {
            $color = $palette[$i % count($palette)];
            $dPts .= "<dPt><idx val=\"{$i}\"/><spPr><a:solidFill xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:srgbClr val=\"{$color}\"/></a:solidFill><a:ln xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:prstDash val=\"solid\"/></a:ln></spPr></dPt>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<chartSpace xmlns="http://schemas.openxmlformats.org/drawingml/2006/chart"><roundedCorners val="0"/><chart>'
            . '<title><tx><rich><a:bodyPr xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"/><a:p xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:pPr><a:defRPr/></a:pPr><a:r><a:t>Komposisi pengeluaran</a:t></a:r></a:p></rich></tx><overlay val="0"/></title>'
            . '<plotArea><doughnutChart><varyColors val="1"/>'
            . "<ser><idx val=\"0\"/><order val=\"0\"/><tx><strRef><f>'Keuangan'!I{$hdrRow}</f></strRef></tx><spPr><a:ln xmlns:a=\"http://schemas.openxmlformats.org/drawingml/2006/main\"><a:prstDash val=\"solid\"/></a:ln></spPr>{$dPts}<cat><numRef><f>'Keuangan'!\$H\${$firstRow}:\$H\${$lastRow}</f></numRef></cat><val><numRef><f>'Keuangan'!\$I\${$firstRow}:\$I\${$lastRow}</f></numRef></val></ser>"
            . '<dLbls><showLegendKey val="0"/><showVal val="0"/><showCatName val="0"/><showSerName val="0"/><showPercent val="1"/></dLbls>'
            . '<firstSliceAng val="0"/><holeSize val="55"/></doughnutChart></plotArea>'
            . '<legend><legendPos val="b"/><overlay val="0"/></legend><plotVisOnly val="1"/><dispBlanksAs val="gap"/></chart></chartSpace>';
    }

    private function workbookXml(int $lastDataRow): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<workbookPr/><workbookProtection/>'
            . '<bookViews><workbookView visibility="visible" minimized="0" showHorizontalScroll="1" showVerticalScroll="1" showSheetTabs="1" tabRatio="600" firstSheet="0" activeTab="0" autoFilterDateGrouping="1"/></bookViews>'
            . '<sheets><sheet xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" name="Keuangan" sheetId="1" state="visible" r:id="rId1"/></sheets>'
            . "<definedNames><definedName name=\"_xlnm._FilterDatabase\" localSheetId=\"0\" hidden=\"1\">'Keuangan'!\$B\$7:\$J\${$lastDataRow}</definedName></definedNames>"
            . '<calcPr calcId="124519" fullCalcOnLoad="1"/></workbook>';
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/theme/theme1.xml" ContentType="application/vnd.openxmlformats-officedocument.theme+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>'
            . '<Override PartName="/xl/charts/chart1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>'
            . '<Override PartName="/xl/charts/chart2.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>'
            . '<Override PartName="/xl/charts/chart3.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>'
            . '<Override PartName="/xl/charts/chart4.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml" Id="rId1"/>'
            . '<Relationship Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml" Id="rId2"/>'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml" Id="rId3"/>'
            . '</Relationships>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="/xl/worksheets/sheet1.xml" Id="rId1"/>'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml" Id="rId2"/>'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/theme" Target="theme/theme1.xml" Id="rId3"/>'
            . '</Relationships>';
    }

    private function sheet1RelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="/xl/drawings/drawing1.xml" Id="rId1"/>'
            . '</Relationships>';
    }

    private function drawing1RelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="/xl/charts/chart1.xml" Id="rId1"/>'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="/xl/charts/chart2.xml" Id="rId2"/>'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="/xl/charts/chart3.xml" Id="rId3"/>'
            . '<Relationship Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="/xl/charts/chart4.xml" Id="rId4"/>'
            . '</Relationships>';
    }

    private function appPropsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
            . '<Application>DesaininAja Export</Application><AppVersion>1.0</AppVersion></Properties>';
    }

    private function corePropsXml(): string
    {
        $ts = gmdate('Y-m-d\TH:i:s\Z');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties">'
            . '<dc:creator xmlns:dc="http://purl.org/dc/elements/1.1/">DesaininAja</dc:creator>'
            . "<dcterms:created xmlns:dcterms=\"http://purl.org/dc/terms/\" xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\" xsi:type=\"dcterms:W3CDTF\">{$ts}</dcterms:created>"
            . "<dcterms:modified xmlns:dcterms=\"http://purl.org/dc/terms/\" xmlns:xsi=\"http://www.w3.org/2001/XMLSchema-instance\" xsi:type=\"dcterms:W3CDTF\">{$ts}</dcterms:modified>"
            . '</cp:coreProperties>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3"><numFmt numFmtId="164" formatCode="dd mmm yyyy"/><numFmt numFmtId="165" formatCode="&quot;Rp&quot;#,##0;-&quot;Rp&quot;#,##0;&quot;-&quot;"/><numFmt numFmtId="166" formatCode="yyyy-mm-dd"/></numFmts>'
            . '<fonts count="12">'
            . '<font><name val="Calibri"/><family val="2"/><color theme="1"/><sz val="11"/><scheme val="minor"/></font>'
            . '<font><name val="Arial"/><b val="1"/><color rgb="00FFFFFF"/><sz val="20"/></font>'
            . '<font><name val="Arial"/><color rgb="0019C6E6"/></font>'
            . '<font><name val="Arial"/><b val="1"/><color rgb="00FFFFFF"/></font>'
            . '<font><name val="Arial"/></font>'
            . '<font><name val="Arial"/><b val="1"/></font>'
            . '<font><name val="Arial"/><b val="1"/><color rgb="000A1230"/><sz val="11"/></font>'
            . '<font><name val="Arial"/><b val="1"/><color rgb="000A1230"/><sz val="22"/></font>'
            . '<font><name val="Arial"/><b val="1"/><color rgb="00FFFFFF"/><sz val="11"/></font>'
            . '<font><name val="Arial"/><b val="1"/><color rgb="00FFFFFF"/><sz val="22"/></font>'
            . '<font><name val="Arial"/><b val="1"/><sz val="13"/></font>'
            . '<font><name val="Arial"/><i val="1"/><color rgb="00555F7F"/><sz val="9"/></font>'
            . '</fonts>'
            . '<fills count="8">'
            . '<fill><patternFill/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="000A1230"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="002338D8"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="00EEF1FB"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="00FFD43B"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="0019C6E6"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="00FF6B57"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><bottom style="thin"><color rgb="00D5DBEF"/></bottom></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="28">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="0" fillId="2" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="6" fillId="6" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="6" fillId="7" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="6" fillId="5" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="8" fillId="3" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="7" fillId="6" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="7" fillId="7" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="7" fillId="5" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="9" fillId="3" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="0" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="0" borderId="1" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="165" fontId="4" fillId="0" borderId="1" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="4" borderId="1" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="4" borderId="1" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="165" fontId="4" fillId="4" borderId="1" applyAlignment="1" pivotButton="0" quotePrefix="0" xfId="0"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="5" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="165" fontId="5" fillId="5" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="10" fillId="0" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="165" fontId="4" fillId="0" borderId="1" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="11" fillId="0" borderId="0" pivotButton="0" quotePrefix="0" xfId="0"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0" hidden="0"/></cellStyles>'
            . '<tableStyles count="0" defaultTableStyle="TableStyleMedium9" defaultPivotStyle="PivotStyleLight16"/>'
            . '</styleSheet>';
    }

    private function themeXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<a:theme xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" name="Office Theme">'
            . '<a:themeElements><a:clrScheme name="Office">'
            . '<a:dk1><a:sysClr val="windowText" lastClr="000000"/></a:dk1><a:lt1><a:sysClr val="window" lastClr="FFFFFF"/></a:lt1>'
            . '<a:dk2><a:srgbClr val="1F497D"/></a:dk2><a:lt2><a:srgbClr val="EEECE1"/></a:lt2>'
            . '<a:accent1><a:srgbClr val="4F81BD"/></a:accent1><a:accent2><a:srgbClr val="C0504D"/></a:accent2>'
            . '<a:accent3><a:srgbClr val="9BBB59"/></a:accent3><a:accent4><a:srgbClr val="8064A2"/></a:accent4>'
            . '<a:accent5><a:srgbClr val="4BACC6"/></a:accent5><a:accent6><a:srgbClr val="F79646"/></a:accent6>'
            . '<a:hlink><a:srgbClr val="0000FF"/></a:hlink><a:folHlink><a:srgbClr val="800080"/></a:folHlink>'
            . '</a:clrScheme><a:fontScheme name="Office"><a:majorFont><a:latin typeface="Cambria"/><a:ea typeface=""/><a:cs typeface=""/></a:majorFont><a:minorFont><a:latin typeface="Calibri"/><a:ea typeface=""/><a:cs typeface=""/></a:minorFont></a:fontScheme>'
            . '<a:fmtScheme name="Office"><a:fillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:fillStyleLst><a:lnStyleLst><a:ln w="9525"><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:ln></a:lnStyleLst><a:effectStyleLst><a:effectStyle><a:effectLst/></a:effectStyle></a:effectStyleLst><a:bgFillStyleLst><a:solidFill><a:schemeClr val="phClr"/></a:solidFill></a:bgFillStyleLst></a:fmtScheme>'
            . '</a:themeElements></a:theme>';
    }

    /**
     * Pure-PHP PKZIP builder menggunakan zlib (gzdeflate) sehingga tidak bergantung pada ext-zip.
     *
     * @param  array<string, string>  $entries
     */
    private function buildZip(array $entries): string
    {
        $data = '';
        $centralDir = '';
        $offset = 0;

        $dosTime = 0;
        $dosDate = ((int) date('Y') - 1980 << 9) | ((int) date('n') << 5) | (int) date('j');

        foreach ($entries as $name => $content) {
            $nameLen = strlen($name);
            $uncSize = strlen($content);
            $crc = crc32($content);
            $compressed = gzdeflate($content, 6);
            $method = $compressed !== false ? 8 : 0;
            $payload = $compressed !== false ? $compressed : $content;
            $compSize = strlen($payload);

            // Local file header (30 bytes + filename)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0x0800, // UTF-8 filename flag
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compSize,
                $uncSize,
                $nameLen,
                0
            ) . $name;

            $data .= $localHeader . $payload;

            // Central directory file header (46 bytes + filename)
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0x0800,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compSize,
                $uncSize,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $offset += strlen($localHeader) + $compSize;
        }

        $count = count($entries);
        $cdSize = strlen($centralDir);
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            $cdSize,
            $offset,
            0
        );

        return $data . $centralDir . $eocd;
    }
}
