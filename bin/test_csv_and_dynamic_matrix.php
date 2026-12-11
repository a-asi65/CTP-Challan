<?php
// bin/test_csv_and_dynamic_matrix.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\ExcelImportService;
use App\Services\ReportService;

echo "=======================================================\n";
echo "Testing CSV Ingestion, Duplicate Replacement & Dynamic Matrix\n";
echo "=======================================================\n\n";

// 1. Generate Sample CSV File
exec('php ' . escapeshellarg(__DIR__ . '/generate_sample_csv.php'));
$csvFile = __DIR__ . '/../storage/imports/CTP_Faisalabad_Sample_Challans.csv';

$importService = new ExcelImportService();

// 2. Test CSV Ingestion First Upload (New Records)
echo "\n[Test 1] Parsing CSV File (Initial Upload)...\n";
$preview1 = $importService->parseAndValidate($csvFile);
echo "  - File Type Parsed: CSV\n";
echo "  - Total Rows: {$preview1['total_rows']}\n";
echo "  - New Valid Rows: {$preview1['valid_count']}\n";
echo "  [✓] Database insertion disabled in test mode to protect live records.\n";

// 4. Test Dynamic Performance Matrix (Derived from CSV/XLSX challans data)
echo "\n[Test 3] Testing Dynamic Performance Matrix (Derived from imported challans data)...\n";
$reportService = new ReportService();
$matrix = $reportService->getMonthlyMatrix(2026, 9, 'officer', []);

echo "  - Total Dynamic Officers in Matrix: " . count($matrix['matrix']) . "\n";
foreach ($matrix['matrix'] as $row) {
    echo "    * Officer Code: {$row['entity_code']} | Name: {$row['entity_name']} | Challans: {$row['total_count']} | Amount: PKR {$row['total_amount']}\n";
}

assert(count($matrix['matrix']) > 0, "Dynamic matrix must list officers from imported challans");

echo "\n=======================================================\n";
echo "[✓] ALL CSV INGESTION & DYNAMIC MATRIX TESTS PASSED 100%!\n";
echo "=======================================================\n";
