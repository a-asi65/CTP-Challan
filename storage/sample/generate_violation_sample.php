<?php
// storage/sample/generate_violation_sample.php

require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Violation Mapping');

// Header Rows 1-3 (Ignored by Importer)
$sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD');
$sheet->setCellValue('A2', 'PSID VIOLATION CODE MAPPING IMPORT FILE');
$sheet->setCellValue('A3', 'Note: Rows 1-3 & Column 1 are ignored. PSID = Col B, Violation Code = Col C');

// Merge title headers across columns A to C
$sheet->mergeCells('A1:C1');
$sheet->mergeCells('A2:C2');
$sheet->mergeCells('A3:C3');

// Styling Row 1-3
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));
$sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
$sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('666666'));

// Sample Data Rows (Row 4 onwards)
// Structure: Col A (Ignored), Col B (Complete PSID), Col C (Violation Code)
$samples = [
    ['SECTOR_SAMANABAD', '49260814557735', '6'],
    ['SECTOR_SAMANABAD', '49260814632314', '6'],
    ['SECTOR_SAMANABAD', '49260814199517', '24'],
    ['SECTOR_SAMANABAD', '49260814577263', '4+2'],
    ['SECTOR_SAMANABAD', '49260814930116', '21'],
    ['SECTOR_SAMANABAD', '49260814542664', '12'],
    ['SECTOR_SAMANABAD', '49260814614999', '24'],
    ['SECTOR_SAMANABAD', '49260814864142', '21'],
    ['SECTOR_SAMANABAD', '49260814612452', '12'],
    ['SECTOR_SAMANABAD', '49260814201258', '19'],
];

$row = 4;
foreach ($samples as $data) {
    // Explicitly store PSID and Violation Code as string text to prevent scientific notation
    $sheet->setCellValueExplicit('A' . $row, $data[0], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('B' . $row, $data[1], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('C' . $row, $data[2], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
    $row++;
}

// Auto-fit columns
foreach (range('A', 'C') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$writer = new Xlsx($spreadsheet);
$targetPath = __DIR__ . '/CTP_Faisalabad_Violation_Mapping_Sample.xlsx';
$writer->save($targetPath);

echo "[✓] Sample Excel spreadsheet successfully generated at: {$targetPath}\n";
