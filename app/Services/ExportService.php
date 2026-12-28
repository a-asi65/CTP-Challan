<?php
// app/Services/ExportService.php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Dompdf\Dompdf;
use Dompdf\Options;

class ExportService
{
    // ==========================================
    // EXCEL EXPORTS (PhpSpreadsheet)
    // ==========================================

    public function exportDailyExcel(array $reportData): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daily Challan Report');

        $date = $reportData['date'];
        $summary = $reportData['summary'];

        // Title Block
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:F2');
        $sheet->setCellValue('A2', "Daily Performance & Challan Aggregation Report - {$date}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Summary Box
        $sheet->setCellValue('A4', 'Total Challans Issued:');
        $sheet->setCellValue('B4', $summary['total_challans'] ?? 0);
        $sheet->setCellValue('D4', 'Total Fine Amount (PKR):');
        $sheet->setCellValue('E4', $summary['total_amount'] ?? 0.00);
        $sheet->getStyle('A4:E4')->getFont()->setBold(true);

        // Sector Breakdown Table
        $sheet->setCellValue('A6', 'SECTOR-WISE BREAKDOWN');
        $sheet->getStyle('A6')->getFont()->setBold(true)->setSize(12);

        $headers = ['Sr#', 'Sector Code', 'Sector Name', 'Active Officers', 'Challan Count', 'Fine Amount (PKR)'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '7', $h);
            $this->styleHeaderCell($sheet, $col . '7');
            $col++;
        }

        $rowNum = 8;
        $sr = 1;
        foreach ($reportData['by_sector'] as $sec) {
            $sheet->setCellValue("A{$rowNum}", $sr++);
            $sheet->setCellValue("B{$rowNum}", $sec['code']);
            $sheet->setCellValue("C{$rowNum}", $sec['sector_name']);
            $sheet->setCellValue("D{$rowNum}", $sec['officer_count']);
            $sheet->setCellValue("E{$rowNum}", $sec['total_challans']);
            $sheet->setCellValue("F{$rowNum}", $sec['total_amount']);
            $sheet->getStyle("F{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
            $rowNum++;
        }

        // Total Row
        $sheet->setCellValue("A{$rowNum}", 'TOTAL');
        $sheet->setCellValue("E{$rowNum}", "=SUM(E8:E" . ($rowNum - 1) . ")");
        $sheet->setCellValue("F{$rowNum}", "=SUM(F8:F" . ($rowNum - 1) . ")");
        $sheet->getStyle("A{$rowNum}:F{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("F{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

        $this->autoWidth($sheet);

        $filename = "CTP_FSD_Daily_Report_{$date}.xlsx";
        $this->outputExcel($spreadsheet, $filename);
    }

    public function exportSectorDetailExcel(array $reportData): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sector Officer Breakdown');

        $date = $reportData['date'];
        $sector = $reportData['sector'];
        $sectorName = $sector['sector_name'] ?? 'Sector';
        $sectorCode = $sector['sector_code'] ?? '';

        // Title Block
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', "Sector Detailed Officer Breakdown: {$sectorName} [{$sectorCode}] - {$date}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Summary Box
        $sheet->setCellValue('A4', 'Total Active Officers:');
        $sheet->setCellValue('B4', count($reportData['officers']));
        $sheet->setCellValue('D4', 'Total Fine Amount (PKR):');
        $sheet->setCellValue('E4', $reportData['total_amount'] ?? 0.00);
        $sheet->getStyle('A4:E4')->getFont()->setBold(true);

        // Table Headers
        $headers = ['Sr#', 'Officer Name', 'Active Days', 'Challan Count', 'Fine Amount (PKR)'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '6', $h);
            $this->styleHeaderCell($sheet, $col . '6');
            $col++;
        }

        $rowNum = 7;
        $sr = 1;
        foreach ($reportData['officers'] as $off) {
            $sheet->setCellValue("A{$rowNum}", $sr++);
            $sheet->setCellValue("B{$rowNum}", $off['officer_name']);
            $sheet->setCellValue("C{$rowNum}", ((int)($off['active_days'] ?? 1)) . ' days');
            $sheet->setCellValue("D{$rowNum}", $off['total_challans']);
            $sheet->setCellValue("E{$rowNum}", $off['total_amount']);
            $sheet->getStyle("E{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
            $rowNum++;
        }

        // Total Row
        $sheet->setCellValue("A{$rowNum}", 'TOTAL');
        $sheet->setCellValue("D{$rowNum}", "=SUM(D7:D" . ($rowNum - 1) . ")");
        $sheet->setCellValue("E{$rowNum}", "=SUM(E7:E" . ($rowNum - 1) . ")");
        $sheet->getStyle("A{$rowNum}:E{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("E{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

        $this->autoWidth($sheet);

        $safeSector = preg_replace('/[^A-Za-z0-9_]/', '_', $sectorName);
        $filename = "CTP_FSD_Sector_{$safeSector}_Detail_{$date}.xlsx";
        $this->outputExcel($spreadsheet, $filename);
    }

    public function exportMonthlyExcel(array $reportData): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monthly Summary');

        $monthName = $reportData['month_name'];
        $summary = $reportData['summary'];

        // Header
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', "Monthly Performance Summary - {$monthName}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Daily Breakdown Table
        $headers = ['Date', 'Active Officers', 'Active Sectors', 'Total Challans', 'Total Amount (PKR)'];
        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '5', $h);
            $this->styleHeaderCell($sheet, $col . '5');
            $col++;
        }

        $rowNum = 6;
        foreach ($reportData['daily_breakdown'] as $day) {
            $sheet->setCellValue("A{$rowNum}", $day['challan_date']);
            $sheet->setCellValue("B{$rowNum}", $day['officer_count']);
            $sheet->setCellValue("C{$rowNum}", $day['sector_count']);
            $sheet->setCellValue("D{$rowNum}", $day['total_challans']);
            $sheet->setCellValue("E{$rowNum}", $day['total_amount']);
            $sheet->getStyle("E{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
            $rowNum++;
        }

        // Total
        $sheet->setCellValue("A{$rowNum}", 'TOTAL / MONTH');
        $sheet->setCellValue("D{$rowNum}", "=SUM(D6:D" . ($rowNum - 1) . ")");
        $sheet->setCellValue("E{$rowNum}", "=SUM(E6:E" . ($rowNum - 1) . ")");
        $sheet->getStyle("A{$rowNum}:E{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("E{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

        $this->autoWidth($sheet);

        $filename = "CTP_FSD_Monthly_Report_" . str_replace(' ', '_', $monthName) . ".xlsx";
        $this->outputExcel($spreadsheet, $filename);
    }

    public function exportMonthlyMatrixExcel(array $matrixData): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Monthly Matrix');

        $monthName = $matrixData['month_name'];
        $daysInMonth = $matrixData['days_in_month'];
        $groupBy = ucfirst($matrixData['group_by']);

        // Title
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(2 + $daysInMonth + 2);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', "Monthly Performance Cross-Tabulation Matrix ({$groupBy}-Wise) - {$monthName}");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header row
        $nameHeader = ($matrixData['group_by'] ?? 'officer') === 'officer' ? 'Officer Name' : 'Sector Name';
        $sheet->setCellValue('A4', 'Sr#');
        $sheet->setCellValue('B4', $nameHeader);
        $this->styleHeaderCell($sheet, 'A4');
        $this->styleHeaderCell($sheet, 'B4');

        $colIdx = 3;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue($colLetter . '4', $d);
            $this->styleHeaderCell($sheet, $colLetter . '4');
            $colIdx++;
        }

        $totCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
        $sheet->setCellValue($totCol . '4', 'Total Challans');
        $this->styleHeaderCell($sheet, $totCol . '4');
        $colIdx++;

        $amtCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
        $sheet->setCellValue($amtCol . '4', 'Total Amount (PKR)');
        $this->styleHeaderCell($sheet, $amtCol . '4');

        // Matrix Data
        $rowNum = 5;
        $sr = 1;
        foreach ($matrixData['matrix'] as $row) {
            $sheet->setCellValue("A{$rowNum}", $sr++);
            $sheet->setCellValue("B{$rowNum}", $row['entity_name']);

            $cIdx = 3;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $cL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);
                $val = $row['days'][$d] ?? 0;
                $sheet->setCellValue($cL . $rowNum, $val > 0 ? $val : '-');
                $cIdx++;
            }

            $tL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx++);
            $aL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);

            $sheet->setCellValue($tL . $rowNum, $row['total_count']);
            $sheet->setCellValue($aL . $rowNum, $row['total_amount']);
            $sheet->getStyle($tL . $rowNum)->getFont()->setBold(true);
            $sheet->getStyle($aL . $rowNum)->getFont()->setBold(true);
            $sheet->getStyle($aL . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');

            $rowNum++;
        }

        // Grand Total Row
        $sheet->setCellValue("A{$rowNum}", 'GRAND TOTAL');
        $sheet->mergeCells("A{$rowNum}:B{$rowNum}");
        $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);

        $cIdx = 3;
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $cL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);
            $dayTot = $matrixData['day_totals'][$d] ?? 0;
            $sheet->setCellValue($cL . $rowNum, $dayTot);
            $sheet->getStyle($cL . $rowNum)->getFont()->setBold(true);
            $cIdx++;
        }

        $tL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx++);
        $aL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);

        $sheet->setCellValue($tL . $rowNum, $matrixData['grand_total_count']);
        $sheet->setCellValue($aL . $rowNum, $matrixData['grand_total_amount']);
        $sheet->getStyle("A{$rowNum}:{$aL}{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle($aL . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');

        $this->autoWidth($sheet);

        $filename = "CTP_FSD_Monthly_Matrix_{$groupBy}_" . str_replace(' ', '_', $monthName) . ".xlsx";
        $this->outputExcel($spreadsheet, $filename);
    }

    private function styleHeaderCell($sheet, string $cellRef): void
    {
        $sheet->getStyle($cellRef)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
        $sheet->getStyle($cellRef)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('004B23');
        $sheet->getStyle($cellRef)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function autoWidth($sheet): void
    {
        foreach ($sheet->getColumnIterator() as $col) {
            $sheet->getColumnDimension($col->getColumnIndex())->setAutoSize(true);
        }
    }

        public function exportViolationVehicleExcel(array $matrixData): void
    {
        $spreadsheet = new Spreadsheet();
        
        // Sheet 1: Matrix
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Violation Vehicle Matrix');

        $filters    = $matrixData['filters'] ?? [];
        $dateFrom   = $filters['date_from'] ?? $matrixData['date_from'] ?? date('Y-m-d');
        $dateTo     = $filters['date_to'] ?? $matrixData['date_to'] ?? date('Y-m-d');
        $periodName = date('d M Y', strtotime($dateFrom)) . ' to ' . date('d M Y', strtotime($dateTo));

        $codes     = $matrixData['codes'] ?? $matrixData['master_codes'] ?? [];
        $vehicles  = $matrixData['vehicles'] ?? [];
        $colTotals = $matrixData['col_totals'] ?? [];
        $colFineTotals = $matrixData['col_fine_totals'] ?? [];
        $grandTotalChallans = $matrixData['grand_total_challans'] ?? 0;
        $grandTotalAmount   = $matrixData['grand_total_amount'] ?? 0.00;

        $numCodes  = count($codes);
        $totalCols = 2 + $numCodes + 2;
        $lastCol   = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalCols);

        // Header Title Banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'VIOLATION-VEHICLE WISE PERFORMANCE MATRIX REPORT');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $jurisdictionInfo = '';
        if (!empty($filters['circle_name'])) {
            $jurisdictionInfo .= ' | Circle: ' . $filters['circle_name'];
        }
        if (!empty($filters['sector_name'])) {
            $jurisdictionInfo .= ' | Sector: ' . $filters['sector_name'];
        }
        if (!empty($filters['search'])) {
            $jurisdictionInfo .= ' | Warden Search: ' . $filters['search'];
        }

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', "Period: {$periodName}{$jurisdictionInfo}");
        $sheet->getStyle('A3')->getFont()->setSize(10)->setItalic(true);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header Row (Row 5)
        $sheet->setCellValue('A5', 'Sr#');
        $sheet->setCellValue('B5', 'Vehicle Category / Type');
        $this->styleHeaderCell($sheet, 'A5');
        $this->styleHeaderCell($sheet, 'B5');

        $colIdx = 3;
        foreach ($codes as $c) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
            $cNum  = (int)$c['code'];
            $cName = $c['name'] ?? "Code #{$cNum}";
            $sheet->setCellValue($colLetter . '5', "Code #" . $cNum);
            $sheet->getComment($colLetter . '5')->getText()->createTextRun("Code #{$cNum}: {$cName}");
            $this->styleHeaderCell($sheet, $colLetter . '5');
            $colIdx++;
        }

        $totCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
        $sheet->setCellValue($totCol . '5', 'Total Challans');
        $this->styleHeaderCell($sheet, $totCol . '5');
        $colIdx++;

        $amtCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx);
        $sheet->setCellValue($amtCol . '5', 'Total Amount (PKR)');
        $this->styleHeaderCell($sheet, $amtCol . '5');

        // Data Rows
        $rowNum = 6;
        $sr = 1;
        foreach ($vehicles as $v) {
            $sheet->setCellValue("A{$rowNum}", $sr++);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->setCellValue("B{$rowNum}", $v['vehicle_type']);
            $sheet->getStyle("B{$rowNum}")->getFont()->setBold(true);

            $cIdx = 3;
            foreach ($codes as $c) {
                $cNum = (int)$c['code'];
                $cL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);
                $val = $v['code_counts'][$cNum] ?? 0;
                $sheet->setCellValue($cL . $rowNum, $val > 0 ? $val : '-');
                $sheet->getStyle($cL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $cIdx++;
            }

            $tL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx++);
            $aL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);

            $sheet->setCellValue($tL . $rowNum, $v['total_challans']);
            $sheet->setCellValue($aL . $rowNum, $v['total_amount']);

            $sheet->getStyle($tL . $rowNum)->getFont()->setBold(true);
            $sheet->getStyle($tL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle($aL . $rowNum)->getFont()->setBold(true);
            $sheet->getStyle($aL . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle($aL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $rowNum++;
        }

        // Grand Total Challans Row
        $sheet->setCellValue("A{$rowNum}", 'COLUMN TOTALS (CHALLANS)');
        $sheet->mergeCells("A{$rowNum}:B{$rowNum}");
        $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $cIdx = 3;
        foreach ($codes as $c) {
            $cNum = (int)$c['code'];
            $cL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);
            $tot = $colTotals[$cNum] ?? 0;
            $sheet->setCellValue($cL . $rowNum, $tot > 0 ? $tot : '-');
            $sheet->getStyle($cL . $rowNum)->getFont()->setBold(true);
            $sheet->getStyle($cL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $cIdx++;
        }

        $tL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx++);
        $aL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);

        $sheet->setCellValue($tL . $rowNum, $grandTotalChallans);
        $sheet->setCellValue($aL . $rowNum, '-');

        $sheet->getStyle($tL . $rowNum)->getFont()->setBold(true);
        $sheet->getStyle($tL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($aL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Format Grand Total Challans Row background
        $totalRange = "A{$rowNum}:{$lastCol}{$rowNum}";
        $sheet->getStyle($totalRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E9ECEF');

        // Column Total Fine (PKR) Row
        $rowNum++;
        $sheet->setCellValue("A{$rowNum}", 'COLUMN TOTAL FINE (PKR)');
        $sheet->mergeCells("A{$rowNum}:B{$rowNum}");
        $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $cIdx = 3;
        foreach ($codes as $c) {
            $cNum = (int)$c['code'];
            $cL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);
            $fineTot = (float)($colFineTotals[$cNum] ?? 0.00);
            if ($fineTot > 0) {
                $sheet->setCellValue($cL . $rowNum, $fineTot);
                $sheet->getStyle($cL . $rowNum)->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->setCellValue($cL . $rowNum, '-');
            }
            $sheet->getStyle($cL . $rowNum)->getFont()->setBold(true);
            $sheet->getStyle($cL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $cIdx++;
        }

        $tL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx++);
        $aL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($cIdx);

        $sheet->setCellValue($tL . $rowNum, '-');
        $sheet->setCellValue($aL . $rowNum, $grandTotalAmount);

        $sheet->getStyle($tL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($aL . $rowNum)->getFont()->setBold(true);
        $sheet->getStyle($aL . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle($aL . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $fineTotalRange = "A{$rowNum}:{$lastCol}{$rowNum}";
        $sheet->getStyle($fineTotalRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF3CD');

        // Apply Borders to Main Matrix Table
        $tableRange = "A5:{$lastCol}{$rowNum}";
        $sheet->getStyle($tableRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('DDDDDD'));

        $sheet->setShowGridLines(true);

        // Set column widths
        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(25);
        for ($i = 3; $i <= $totalCols; $i++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setWidth(12);
        }

        // ==========================================
        // VIOLATION CODES REFERENCE LEGEND TABLE (Below Matrix)
        // ==========================================
        $rowNum += 3;
        $legendStartRow = $rowNum;

        $sheet->setCellValue("A{$rowNum}", 'VIOLATION CODES REFERENCE LEGEND');
        $sheet->mergeCells("A{$rowNum}:E{$rowNum}");
        $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true)->setSize(11)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));

        $rowNum++;
        $sheet->setCellValue("A{$rowNum}", 'Code #');
        $sheet->setCellValue("B{$rowNum}", 'Violation Offense / Description');
        $sheet->setCellValue("C{$rowNum}", '');
        $sheet->mergeCells("B{$rowNum}:C{$rowNum}");
        $sheet->setCellValue("D{$rowNum}", 'Total Count');
        $sheet->setCellValue("E{$rowNum}", 'Total Fine (PKR)');
        
        $this->styleHeaderCell($sheet, "A{$rowNum}");
        $this->styleHeaderCell($sheet, "B{$rowNum}");
        $this->styleHeaderCell($sheet, "C{$rowNum}");
        $this->styleHeaderCell($sheet, "D{$rowNum}");
        $this->styleHeaderCell($sheet, "E{$rowNum}");

        $rowNum++;
        foreach ($codes as $c) {
            $cNum  = (int)$c['code'];
            $cName = $c['name'] ?? "Violation Code #{$cNum}";
            $cTot  = $colTotals[$cNum] ?? 0;
            $cFine = (float)($colFineTotals[$cNum] ?? 0.00);

            $sheet->setCellValue("A{$rowNum}", "Code #" . $cNum);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);

            $sheet->setCellValue("B{$rowNum}", $cName);
            $sheet->mergeCells("B{$rowNum}:C{$rowNum}");

            $sheet->setCellValue("D{$rowNum}", $cTot);
            $sheet->getStyle("D{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$rowNum}")->getFont()->setBold(true);

            $sheet->setCellValue("E{$rowNum}", $cFine);
            $sheet->getStyle("E{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("E{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$rowNum}")->getFont()->setBold(true);

            $rowNum++;
        }

        $legendEndRow = $rowNum - 1;
        $legendRange = "A{$legendStartRow}:E{$legendEndRow}";
        $sheet->getStyle($legendRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('CCCCCC'));

        // ==========================================
        // SHEET 2: Dedicated Violation Codes Legend Reference
        // ==========================================
        $legendSheet = $spreadsheet->createSheet();
        $legendSheet->setTitle('Violation Codes Reference');

        $legendSheet->mergeCells("A1:E1");
        $legendSheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $legendSheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $legendSheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $legendSheet->mergeCells("A2:E2");
        $legendSheet->setCellValue('A2', 'VIOLATION CODES MASTER REFERENCE LEGEND');
        $legendSheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $legendSheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $legendSheet->setCellValue('A4', 'Sr#');
        $legendSheet->setCellValue('B4', 'Code #');
        $legendSheet->setCellValue('C4', 'Violation Offense / Description');
        $legendSheet->setCellValue('D4', 'Total Violations in Period');
        $legendSheet->setCellValue('E4', 'Total Fine (PKR)');

        $this->styleHeaderCell($legendSheet, 'A4');
        $this->styleHeaderCell($legendSheet, 'B4');
        $this->styleHeaderCell($legendSheet, 'C4');
        $this->styleHeaderCell($legendSheet, 'D4');
        $this->styleHeaderCell($legendSheet, 'E4');

        $lRow = 5;
        $lSr = 1;
        foreach ($codes as $c) {
            $cNum  = (int)$c['code'];
            $cName = $c['name'] ?? "Violation Code #{$cNum}";
            $cTot  = $colTotals[$cNum] ?? 0;
            $cFine = (float)($colFineTotals[$cNum] ?? 0.00);

            $legendSheet->setCellValue("A{$lRow}", $lSr++);
            $legendSheet->setCellValue("B{$lRow}", "Code #" . $cNum);
            $legendSheet->setCellValue("C{$lRow}", $cName);
            $legendSheet->setCellValue("D{$lRow}", $cTot);
            $legendSheet->setCellValue("E{$lRow}", $cFine);

            $legendSheet->getStyle("A{$lRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $legendSheet->getStyle("B{$lRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $legendSheet->getStyle("B{$lRow}")->getFont()->setBold(true);
            $legendSheet->getStyle("D{$lRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $legendSheet->getStyle("E{$lRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $legendSheet->getStyle("E{$lRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $lRow++;
        }

        $legendSheet->setShowGridLines(true);
        $legendSheet->getColumnDimension('A')->setWidth(8);
        $legendSheet->getColumnDimension('B')->setWidth(15);
        $legendSheet->getColumnDimension('C')->setWidth(55);
        $legendSheet->getColumnDimension('D')->setWidth(25);
        $legendSheet->getColumnDimension('E')->setWidth(20);

        // Activate matrix sheet as first tab
        $spreadsheet->setActiveSheetIndex(0);

        $filename = "CTP_FSD_Violation_Vehicle_Wise_Report_" . date('Ymd_His') . ".xlsx";
        $this->outputExcel($spreadsheet, $filename);
    }

    public function exportChallansExcel(array $challans, array $filters, array $summary, array $meta): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Raw Challan Records');

        // Main Title Header
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', 'Raw Challan Records Explorer');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('333333'));
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Metadata & Filter Details Block
        $sheet->setCellValue('A4', 'Date Range:');
        $sheet->setCellValue('B4', $meta['date_range'] ?? 'All Dates');
        $sheet->setCellValue('D4', 'Circle:');
        $sheet->setCellValue('E4', $meta['circle_name'] ?? 'All Circles');
        $sheet->setCellValue('G4', 'Duty Sector:');
        $sheet->setCellValue('H4', $meta['sector_name'] ?? 'All Sectors');

        $sheet->setCellValue('A5', 'Traffic Officer:');
        $sheet->setCellValue('B5', $meta['officer_name'] ?? 'All Officers');
        $sheet->setCellValue('D5', 'Violation Status:');
        $sheet->setCellValue('E5', $meta['violation_status'] ?? 'All');
        $sheet->setCellValue('G5', 'Vehicle Type:');
        $sheet->setCellValue('H5', $meta['vehicle_type'] ?? 'All');

        $sheet->setCellValue('A6', 'Search Query:');
        $sheet->setCellValue('B6', !empty($meta['search']) ? $meta['search'] : 'None');
        $sheet->setCellValue('D6', 'Sort Order:');
        $sheet->setCellValue('E6', $meta['sort_by'] ?? 'Default');
        $sheet->setCellValue('G6', 'Exported On:');
        $sheet->setCellValue('H6', date('d M Y, h:i A'));

        $sheet->setCellValue('A7', 'Total Records:');
        $sheet->setCellValue('B7', count($challans));
        $sheet->setCellValue('D7', 'Total Fine (PKR):');
        $sheet->setCellValue('E7', (float)($summary['total_fine'] ?? 0));
        $sheet->getStyle('E7')->getNumberFormat()->setFormatCode('#,##0.00');

        $sheet->getStyle('A4:A7')->getFont()->setBold(true);
        $sheet->getStyle('D4:D7')->getFont()->setBold(true);
        $sheet->getStyle('G4:G6')->getFont()->setBold(true);

        // Table Column Headers
        $headers = [
            'A' => 'Record ID',
            'B' => 'PSID',
            'C' => 'Challan Date',
            'D' => 'Violation Codes',
            'E' => 'Violator Name',
            'F' => 'Warden / Officer',
            'G' => 'Badge #',
            'H' => 'Duty Sector',
            'I' => 'Vehicle Type',
            'J' => 'Fine Amount (PKR)',
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '9', $title);
            $this->styleHeaderCell($sheet, $col . '9');
        }

        $rowNum = 10;
        $startDataRow = 10;
        foreach ($challans as $c) {
            $sheet->setCellValue("A{$rowNum}", '#' . $c['id']);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // PSID as explicit string
            $sheet->setCellValueExplicit("B{$rowNum}", (string)($c['psid'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->getStyle("B{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Challan Date
            $sheet->setCellValue("C{$rowNum}", date('d M Y', strtotime($c['challan_date'])));
            $sheet->getStyle("C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Violation Codes
            $vcStr = $c['violation_code_number'] ?? 'Not Assigned';
            $sheet->setCellValue("D{$rowNum}", $vcStr);

            // Violator Name
            $sheet->setCellValue("E{$rowNum}", !empty($c['violator_name']) ? $c['violator_name'] : 'N/A');

            // Officer Name
            $sheet->setCellValue("F{$rowNum}", $c['officer_name'] ?? 'N/A');

            // Badge #
            $sheet->setCellValue("G{$rowNum}", !empty($c['badge_number']) ? $c['badge_number'] : '-');
            $sheet->getStyle("G{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Duty Sector
            $sheet->setCellValue("H{$rowNum}", $c['sector_name'] ?? 'N/A');

            // Vehicle Type
            $sheet->setCellValue("I{$rowNum}", $c['vehicle_type'] ?? 'N/A');
            $sheet->getStyle("I{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Fine Amount (PKR)
            $sheet->setCellValue("J{$rowNum}", (float)($c['fine_amount'] ?? 0));
            $sheet->getStyle("J{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

            $rowNum++;
        }

        // Summary Total Row
        if ($rowNum > $startDataRow) {
            $sheet->mergeCells("A{$rowNum}:I{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'TOTAL (' . number_format(count($challans)) . ' Records)');
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->setCellValue("J{$rowNum}", "=SUM(J{$startDataRow}:J" . ($rowNum - 1) . ")");
            $sheet->getStyle("J{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle("A{$rowNum}:J{$rowNum}")->getFont()->setBold(true);
            $sheet->getStyle("A{$rowNum}:J{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8F5E9');
        }

        // Apply borders across table
        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCCCCCC'],
                ],
            ],
        ];
        $sheet->getStyle("A9:J{$rowNum}")->applyFromArray($borderStyle);

        $this->autoWidth($sheet);

        $filename = "CTP_FSD_Raw_Challans_" . date('Ymd_His') . ".xlsx";
        $this->outputExcel($spreadsheet, $filename);
    }

    public function exportInchargesExcel(array $reportData): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sector Incharge Performance');

        $isOneDay = (!empty($reportData['date_from']) && !empty($reportData['date_to']) && $reportData['date_from'] === $reportData['date_to']);
        $periodName = $reportData['period_name'] ?? '';

        // Title Block
        $maxCol = $isOneDay ? 'H' : 'J';
        $sheet->mergeCells("A1:{$maxCol}1");
        $sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$maxCol}2");
        $sheet->setCellValue('A2', 'Sector Incharge Performance Report');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A3:{$maxCol}3");
        $sheet->setCellValue('A3', "Evaluation Period: {$periodName}");
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // KPI Box
        $sheet->setCellValue('A5', 'Total Incharges Listed:');
        $sheet->setCellValue('B5', $reportData['total_incharges'] ?? 0);
        $sheet->setCellValue('D5', 'Total Challans Issued:');
        $sheet->setCellValue('E5', $reportData['total_report_challans'] ?? 0);
        $sheet->setCellValue('G5', 'Total Fine Amount (PKR):');
        $sheet->setCellValue('H5', $reportData['total_report_fine'] ?? 0.00);
        $sheet->getStyle('A5:H5')->getFont()->setBold(true);
        $sheet->getStyle('H5')->getNumberFormat()->setFormatCode('#,##0.00');

        // Column Headers (Attributed Period column is excluded per requirements)
        if ($isOneDay) {
            $headers = ['Sr#', 'Officer / Incharge Name', 'Belt #', 'Rank', 'Duty Sector', 'Circle Jurisdiction', 'Total Challans', 'Total Fine Amount (PKR)'];
        } else {
            $headers = ['Sr#', 'Officer / Incharge Name', 'Belt #', 'Rank', 'Duty Sector', 'Circle Jurisdiction', 'Total Challans', 'Active Days', 'Daily Avg', 'Total Fine Amount (PKR)'];
        }

        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '7', $h);
            $this->styleHeaderCell($sheet, $col . '7');
            $col++;
        }

        $rowNum = 8;
        $startDataRow = 8;
        $sr = 1;
        $rows = $reportData['data'] ?? [];

        foreach ($rows as $r) {
            $sheet->setCellValue("A{$rowNum}", $sr++);
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue("B{$rowNum}", $r['officer_name'] ?? 'Officer');
            $sheet->setCellValueExplicit("C{$rowNum}", (string)($r['belt_no'] ?? 'N/A'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->getStyle("C{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->setCellValue("D{$rowNum}", $r['rank'] ?? 'Traffic Warden');
            $sheet->setCellValue("E{$rowNum}", $r['sector_name'] ?? 'N/A');
            $sheet->setCellValue("F{$rowNum}", $r['circle_name'] ?? 'N/A');
            $sheet->setCellValue("G{$rowNum}", (int)($r['total_challans'] ?? 0));
            $sheet->getStyle("G{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if ($isOneDay) {
                $sheet->setCellValue("H{$rowNum}", (float)($r['total_fine'] ?? 0));
                $sheet->getStyle("H{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
            } else {
                $sheet->setCellValue("H{$rowNum}", (int)($r['active_days'] ?? 0));
                $sheet->getStyle("H{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->setCellValue("I{$rowNum}", (float)($r['avg_daily_challans'] ?? 0));
                $sheet->getStyle("I{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.0');
                $sheet->getStyle("I{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->setCellValue("J{$rowNum}", (float)($r['total_fine'] ?? 0));
                $sheet->getStyle("J{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
            }

            $rowNum++;
        }

        // Totals Row
        $lastDataRow = $rowNum - 1;
        if ($lastDataRow >= $startDataRow) {
            $sheet->mergeCells("A{$rowNum}:F{$rowNum}");
            $sheet->setCellValue("A{$rowNum}", 'TOTAL');
            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->setCellValue("G{$rowNum}", "=SUM(G{$startDataRow}:G{$lastDataRow})");
            $sheet->getStyle("G{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if ($isOneDay) {
                $sheet->setCellValue("H{$rowNum}", "=SUM(H{$startDataRow}:H{$lastDataRow})");
                $sheet->getStyle("H{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle("A{$rowNum}:H{$rowNum}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowNum}:H{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8F5E9');
            } else {
                $sheet->setCellValue("H{$rowNum}", "");
                $sheet->setCellValue("I{$rowNum}", "");
                $sheet->setCellValue("J{$rowNum}", "=SUM(J{$startDataRow}:J{$lastDataRow})");
                $sheet->getStyle("J{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle("A{$rowNum}:J{$rowNum}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowNum}:J{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8F5E9');
            }
        }

        $highestCol = $sheet->getHighestColumn();
        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCCCCCC'],
                ],
            ],
        ];
        $sheet->getStyle("A7:{$highestCol}{$rowNum}")->applyFromArray($borderStyle);

        $this->autoWidth($sheet);

        $filename = "CTP_FSD_Sector_Incharge_Performance_" . date('Ymd_His') . ".xlsx";
        $this->outputExcel($spreadsheet, $filename);
    }

    public function exportOfficerExcel(array $rows, ?string $dateFrom = null, ?string $dateTo = null): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Officer Performance');

        if (!empty($dateFrom) && !empty($dateTo)) {
            $periodText = ($dateFrom === $dateTo)
                ? date('d M Y', strtotime($dateFrom))
                : date('d M Y', strtotime($dateFrom)) . ' to ' . date('d M Y', strtotime($dateTo));
        } elseif (!empty($dateFrom)) {
            $periodText = "From " . date('d M Y', strtotime($dateFrom));
        } elseif (!empty($dateTo)) {
            $periodText = "Up to " . date('d M Y', strtotime($dateTo));
        } else {
            $periodText = "All Time";
        }

        // Title Block
        $sheet->mergeCells("A1:G1");
        $sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:G2");
        $sheet->setCellValue('A2', 'Traffic Officer Performance Analytics & Output Report');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A3:G3");
        $sheet->setCellValue('A3', "Evaluation Period: {$periodText}");
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(10);
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // KPI Summary Box
        $totalOfficers = count($rows);
        $totalChallansSum = 0;
        $totalAmountSum = 0.0;
        foreach ($rows as $r) {
            $totalChallansSum += (int)($r['total_challans'] ?? 0);
            $totalAmountSum += (float)($r['total_amount'] ?? 0);
        }

        $sheet->setCellValue('A5', 'Total Officers Listed:');
        $sheet->setCellValue('B5', $totalOfficers);
        $sheet->setCellValue('C5', 'Total Challans Issued:');
        $sheet->setCellValue('D5', $totalChallansSum);
        $sheet->setCellValue('F5', 'Total Fine Amount (PKR):');
        $sheet->setCellValue('G5', $totalAmountSum);
        $sheet->getStyle('A5:G5')->getFont()->setBold(true);
        $sheet->getStyle('G5')->getNumberFormat()->setFormatCode('#,##0.00');

        // Column Headers (Belt #, Rank, Top Offense removed; Sr# introduced)
        $headers = ['Sr#', 'Officer Name', 'Duty Sector', 'Active Days', 'Total Challans', 'Challans / Day', 'Fine Amount (PKR)'];

        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '7', $h);
            $this->styleHeaderCell($sheet, $col . '7');
            $col++;
        }

        $rowNum = 8;
        $startDataRow = 8;
        $sr = 1;

        if (empty($rows)) {
            $sheet->mergeCells("A8:G8");
            $sheet->setCellValue("A8", "No officer performance records found for the selected filter parameters.");
            $sheet->getStyle("A8")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum = 9;
        } else {
            foreach ($rows as $r) {
                $sheet->setCellValue("A{$rowNum}", $sr++);
                $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->setCellValue("B{$rowNum}", (string)($r['officer_name'] ?? $r['name'] ?? 'Officer'));
                $sheet->setCellValue("C{$rowNum}", (string)($r['current_sector_name'] ?? 'Unassigned'));

                $sheet->setCellValue("D{$rowNum}", (int)($r['active_days'] ?? 0));
                $sheet->getStyle("D{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->setCellValue("E{$rowNum}", (int)($r['total_challans'] ?? 0));
                $sheet->getStyle("E{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->setCellValue("F{$rowNum}", (float)($r['avg_per_day'] ?? 0));
                $sheet->getStyle("F{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.0');
                $sheet->getStyle("F{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->setCellValue("G{$rowNum}", (float)($r['total_amount'] ?? 0));
                $sheet->getStyle("G{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

                $rowNum++;
            }

            // Totals Row
            $lastDataRow = $rowNum - 1;
            if ($lastDataRow >= $startDataRow) {
                $sheet->mergeCells("A{$rowNum}:D{$rowNum}");
                $sheet->setCellValue("A{$rowNum}", 'TOTAL');
                $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                $sheet->setCellValue("E{$rowNum}", "=SUM(E{$startDataRow}:E{$lastDataRow})");
                $sheet->getStyle("E{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->setCellValue("F{$rowNum}", "");

                $sheet->setCellValue("G{$rowNum}", "=SUM(G{$startDataRow}:G{$lastDataRow})");
                $sheet->getStyle("G{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

                $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getFont()->setBold(true);
                $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFE8F5E9');
            }
        }

        $highestCol = 'G';
        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['argb' => 'FFCCCCCC'],
                ],
            ],
        ];
        $sheet->getStyle("A7:{$highestCol}{$rowNum}")->applyFromArray($borderStyle);

        $this->autoWidth($sheet);

        $filename = "CTP_FSD_Officer_Performance_" . date('Ymd_His') . ".xlsx";
        $this->outputExcel($spreadsheet, $filename);
    }
    private function outputExcel(Spreadsheet $spreadsheet, string $filename): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    // ==========================================
    // PDF EXPORTS (Dompdf)
    // ==========================================

    public function exportDailyPdf(array $reportData): void
    {
        $payload = array_merge(['report' => $reportData], $reportData);
        $html = $this->renderPdfTemplate('daily', $payload);
        $this->outputPdf($html, "CTP_FSD_Daily_Report_{$reportData['date']}.pdf", 'portrait');
    }

    public function exportMonthlyPdf(array $reportData): void
    {
        $payload = array_merge(['report' => $reportData], $reportData);
        $html = $this->renderPdfTemplate('monthly', $payload);
        $this->outputPdf($html, "CTP_FSD_Monthly_Report_" . str_replace(' ', '_', $reportData['month_name']) . ".pdf", 'portrait');
    }

    public function exportMonthlyMatrixPdf(array $matrixData): void
    {
        $html = $this->renderPdfTemplate('matrix', $matrixData);
        $this->outputPdf($html, "CTP_FSD_Monthly_Matrix_" . str_replace(' ', '_', $matrixData['month_name']) . ".pdf", 'landscape');
    }

    public function exportOfficerPdf(array $rows, ?string $dateFrom = null, ?string $dateTo = null): void
    {
        $html = $this->renderPdfTemplate('officer', [
            'rows' => $rows,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);
        $this->outputPdf($html, "CTP_FSD_Officer_Performance_Report.pdf", 'landscape');
    }

    public function exportSectorPdf(array $rows, ?string $dateFrom = null, ?string $dateTo = null): void
    {
        $html = $this->renderPdfTemplate('sector', [
            'rows' => $rows,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]);
        $this->outputPdf($html, "CTP_FSD_Sector_Performance_Report.pdf", 'landscape');
    }

    public function exportSectorDetailPdf(array $reportData): void
    {
        $html = $this->renderPdfTemplate('sector_detail', $reportData);
        $safeSector = preg_replace('/[^A-Za-z0-9_]/', '_', $reportData['sector']['sector_name'] ?? 'Sector');
        $this->outputPdf($html, "CTP_FSD_Sector_{$safeSector}_Detail_{$reportData['date']}.pdf", 'portrait');
    }

    public function exportOfficerMatrixPdf(array $matrixData): void
    {
        $html = $this->renderPdfTemplate('officer_matrix', $matrixData);
        $officerName = preg_replace('/[^A-Za-z0-9_]/', '_', $matrixData['officer']['officer_name'] ?? 'Officer');
        $this->outputPdf($html, "CTP_FSD_Officer_{$officerName}_Matrix_" . str_replace(' ', '_', $matrixData['month_name']) . ".pdf", 'landscape');
    }

    public function exportChallansPdf(array $challans, array $filters, array $summary, array $meta): void
    {
        $html = $this->renderPdfTemplate('challans', [
            'challans' => $challans,
            'filters' => $filters,
            'summary' => $summary,
            'meta' => $meta,
        ]);
        $this->outputPdf($html, "CTP_FSD_Raw_Challans_" . date('Ymd_His') . ".pdf", 'landscape');
    }

    private function renderPdfTemplate(string $template, array $data): string
    {
        extract($data);
        ob_start();
        $templateFile = __DIR__ . "/../Views/exports/pdf/{$template}.php";
        if (file_exists($templateFile)) {
            require $templateFile;
        } else {
            echo "<h1>Report Export</h1>";
        }
        return ob_get_clean();
    }

    private function outputPdf(string $html, string $filename, string $orientation = 'portrait'): void
    {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo $dompdf->output();
        exit;
    }
}
