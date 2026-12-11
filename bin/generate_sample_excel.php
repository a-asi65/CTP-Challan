<?php
// bin/generate_sample_excel.php

require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

echo "Generating 7-Field Sample Excel Files for CTP Faisalabad...\n";

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Challan Records');

// Includes 7 Required Business Fields + Unwanted Extra Columns to test column filter
$headers = [
    'PSID',              // Required Field 1
    'Payable Amount',    // Required Field 2
    'Violator Name',     // Required Field 3
    'Document Type',     // Extra - Ignored
    'Document Number',   // Extra - Ignored
    'Vehicle Type',      // Required Field 4
    'Challan Date',      // Required Field 5
    'Sector',            // Required Field 6
    'Document Status',   // Extra - Ignored
    'Payment Status',    // Extra - Ignored
    'Penalty Amount',    // Extra - Ignored
    'Previous Amount',   // Extra - Ignored
    'Warden Name',       // Required Field 7
    'Violation Type'     // Extra - Ignored
];

// Add Title on Row 1 and Note on Row 2
$sheet->setCellValue('A1', 'CITY TRAFFIC POLICE FAISALABAD — CHALLAN INGESTION FILE');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('004B23'));

$sheet->setCellValue('A2', 'Note: Header row is located on Row 3. Data rows begin on Row 4.');
$sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('555555'));

// Headers on Row 3
$col = 'A';
foreach ($headers as $h) {
    $sheet->setCellValue($col . '3', $h);
    $sheet->getStyle($col . '3')->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFFFFF'));
    $sheet->getStyle($col . '3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('004B23');
    $sheet->getStyle($col . '3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $col++;
}

$officers = [
    'TW-101' => 'Muhammad Ali Raza',
    'TW-102' => 'Tariq Mehmood',
    'TW-103' => 'Usman Ghani',
    'TW-104' => 'Asif Javed',
    'TW-105' => 'Shahid Iqbal',
    'TW-106' => 'Bilal Ahmed Khan',
];

$sectors = [
    'Clock Tower / City Circle Faisalabad',
    'Peoples Colony Faisalabad',
    'Gulberg / Canal Road Faisalabad',
    'Madina Town Faisalabad',
    'Civil Lines Faisalabad',
    'Samanabad Faisalabad',
    'Abdullah Pur Faisalabad'
];

$violators = [
    'Muhammad Usman',
    'Ali Hassan',
    'Tariq Bashir',
    'Zubair Khan',
    'Hamza Rafique',
    'Kamran Akmal',
    'Shahid Afridi'
];

$fineAmounts = [500.00, 1000.00, 1500.00, 2000.00];
$vehicleTypes = ['Motorcycle', 'Car', 'Auto Rickshaw', 'Commercial Pickup', 'Bus'];

$rowNum = 4;
$psidSeq = 10001;

for ($d = 1; $d <= 5; $d++) {
    // Format date in DD-MM-YYYY format e.g. 03-09-2026 to verify strict date parsing
    $dateStr = sprintf('%02d-09-2026', $d);

    for ($i = 0; $i < 10; $i++) {
        $psidStr = sprintf('0099%07d', $psidSeq++); // Leading zeroes preserved as string
        $offKey = array_rand($officers);
        $offName = $officers[$offKey];
        $secName = $sectors[array_rand($sectors)];
        $violatorName = $violators[array_rand($violators)];
        $fineAmt = $fineAmounts[array_rand($fineAmounts)];
        $vType = $vehicleTypes[array_rand($vehicleTypes)];

        $sheet->setCellValueExplicit("A{$rowNum}", $psidStr, DataType::TYPE_STRING); // Explicit string for PSID
        $sheet->setCellValue("B{$rowNum}", $fineAmt);            // Payable Amount
        $sheet->setCellValue("C{$rowNum}", $violatorName);       // Violator Name
        $sheet->setCellValue("D{$rowNum}", 'Driving License');   // Extra - Ignored
        $sheet->setCellValue("E{$rowNum}", 'LIC-' . rand(10000, 99999)); // Extra - Ignored
        $sheet->setCellValue("F{$rowNum}", $vType);              // Vehicle Type
        $sheet->setCellValue("G{$rowNum}", $dateStr);            // Challan Date (03-09-2026 format)
        $sheet->setCellValue("H{$rowNum}", $secName);            // Sector (with Faisalabad suffix)
        $sheet->setCellValue("I{$rowNum}", 'Seized');            // Extra - Ignored
        $sheet->setCellValue("J{$rowNum}", 'PAID');              // Extra - Ignored
        $sheet->setCellValue("K{$rowNum}", 0.00);                // Extra - Ignored
        $sheet->setCellValue("L{$rowNum}", 0.00);                // Extra - Ignored
        $sheet->setCellValue("M{$rowNum}", $offName);            // Warden Name
        $sheet->setCellValue("N{$rowNum}", 'Red Light');         // Extra - Ignored
        
        $sheet->getStyle("B{$rowNum}")->getNumberFormat()->setFormatCode('#,##0.00');

        $rowNum++;
    }
}

foreach ($sheet->getColumnIterator() as $col) {
    $sheet->getColumnDimension($col->getColumnIndex())->setAutoSize(true);
}

$outputDir = __DIR__ . '/../storage/imports/';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

$outputPath = $outputDir . 'CTP_Faisalabad_Sample_Challans.xlsx';
$writer = new Xlsx($spreadsheet);
$writer->save($outputPath);

echo "[✓] 7-Field Sample Excel file generated at: {$outputPath}\n";
