<?php
// storage/sample/generate_official_violations_sample.php

require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Official Violation Codes');

// Header Row (Row 1)
$sheet->setCellValue('A1', 'Violation Code');
$sheet->setCellValue('B1', 'Violation Description / Official Name');
$sheet->setCellValue('C1', 'Category (Ignored)');
$sheet->setCellValue('D1', 'Moving Status (Ignored)');

$sheet->getStyle('A1:D1')->getFont()->setBold(true);

// Official Violation Data Rows (Column 1 = Code, Column 2 = Description)
$data = [
    ['1', 'Exceeding prescribed speed limit', 'Moving Violation', 'Moving'],
    ['2', 'Carrying passengers in a public service vehicle exceeding permissible limit', 'Safety Violation', 'Moving'],
    ['3', 'Violation of traffic signals (Red light)', 'Moving Violation', 'Moving'],
    ['4', 'Riding a two-wheel motorcycle without crash helmet', 'Safety Equipment', 'Non-Moving'],
    ['5', 'Using tinted glasses or black paper on vehicle windows', 'Vehicle Modification', 'Non-Moving'],
    ['6', 'Violation of line, lane, or zebra crossing discipline', 'Lane Discipline', 'Moving'],
    ['7', 'Driving a motor vehicle without a valid driving license', 'Documentation', 'Non-Moving'],
    ['8', 'Illegal, obstructive, or improper parking on public roads', 'Parking Violation', 'Non-Moving'],
    ['9', 'Using mobile phone or hand-held device while driving', 'Safety Violation', 'Moving'],
    ['12', 'Overloading goods or excess passengers', 'Safety Violation', 'Moving'],
    ['13', 'Operating vehicle without route permit or fitness certificate', 'Documentation', 'Non-Moving'],
    ['18', 'Reckless, rash, or dangerous driving endangering public safety', 'Moving Violation', 'Moving'],
    ['19', 'Non-display of registration number plate or improper plate placement', 'Vehicle Equipment', 'Non-Moving'],
    ['21', 'Display of unauthorized, fancy, or non-standard number plate', 'Vehicle Equipment', 'Non-Moving'],
    ['24', 'Emitting excessive smoke or environmental pollution', 'Environmental Violation', 'Moving'],
];

$row = 2;
foreach ($data as $d) {
    $sheet->setCellValueExplicit('A' . $row, $d[0], DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('B' . $row, $d[1], DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('C' . $row, $d[2], DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('D' . $row, $d[3], DataType::TYPE_STRING);
    $row++;
}

foreach (range('A', 'D') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

$writer = new Xlsx($spreadsheet);
$targetPath = __DIR__ . '/CTP_Faisalabad_Official_Violation_Codes_Sample.xlsx';
$writer->save($targetPath);

echo "[✓] Official Violation Codes sample Excel file generated at: {$targetPath}\n";
