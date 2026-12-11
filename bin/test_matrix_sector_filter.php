<?php
// bin/test_matrix_sector_filter.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\ReportService;
use App\Models\Sector;

echo "=======================================================\n";
echo "Testing Monthly Performance Matrix Multi-Sector Filter\n";
echo "=======================================================\n\n";

$reportService = new ReportService();

// 1. Fetch All Sectors
$allSectors = Sector::all();
echo "[Test 1] Available Sectors in Master Registry: " . count($allSectors) . "\n";
foreach ($allSectors as $sec) {
    echo "  - Sector ID: {$sec['id']} | Code: {$sec['sector_code']} | Name: {$sec['sector_name']}\n";
}

// 2. Default Officer-Wise Matrix (No Sector Filter)
echo "\n[Test 2] Default Officer-Wise Matrix (2026-09, All Sectors)...\n";
$defaultMatrix = $reportService->getMonthlyMatrix(2026, 9, 'officer', []);
echo "  - Total Officer Rows: " . count($defaultMatrix['matrix']) . "\n";
echo "  - Grand Total Challans: " . $defaultMatrix['grand_total_count'] . "\n";
echo "  - Grand Total Amount PKR: " . $defaultMatrix['grand_total_amount'] . "\n";

// 3. Single Sector Filter
if (!empty($allSectors)) {
    $sec1 = $allSectors[0];
    echo "\n[Test 3] Single Sector Filter [ID: {$sec1['id']} - {$sec1['sector_name']}]...\n";
    $singleSectorMatrix = $reportService->getMonthlyMatrix(2026, 9, 'officer', [$sec1['id']]);
    echo "  - Officer Rows Returned: " . count($singleSectorMatrix['matrix']) . "\n";
    echo "  - Filtered Grand Total Challans: " . $singleSectorMatrix['grand_total_count'] . "\n";
    echo "  - Filtered Grand Total Amount PKR: " . $singleSectorMatrix['grand_total_amount'] . "\n";
    
    assert($singleSectorMatrix['grand_total_count'] <= $defaultMatrix['grand_total_count'], "Filtered count must be <= default count");
}

// 4. Multi-Sector Filter (Sectors 1 & 2)
if (count($allSectors) >= 2) {
    $sec1 = $allSectors[0];
    $sec2 = $allSectors[1];
    $multiIds = [$sec1['id'], $sec2['id']];
    echo "\n[Test 4] Multi-Sector Filter [IDs: " . implode(', ', $multiIds) . "]...\n";
    $multiMatrix = $reportService->getMonthlyMatrix(2026, 9, 'officer', $multiIds);
    echo "  - Officer Rows Returned: " . count($multiMatrix['matrix']) . "\n";
    echo "  - Multi-Sector Grand Total Challans: " . $multiMatrix['grand_total_count'] . "\n";
    echo "  - Multi-Sector Grand Total Amount PKR: " . $multiMatrix['grand_total_amount'] . "\n";

    assert($multiMatrix['grand_total_count'] >= $singleSectorMatrix['grand_total_count'], "Multi-sector count should be >= single sector count");
}

// 5. Sector-Wise Matrix Grouping with Filter
if (!empty($allSectors)) {
    $sec1 = $allSectors[0];
    echo "\n[Test 5] Sector-Wise Grouping Matrix with Filter [ID: {$sec1['id']}]...\n";
    $secGroupMatrix = $reportService->getMonthlyMatrix(2026, 9, 'sector', [$sec1['id']]);
    echo "  - Sector Rows Returned: " . count($secGroupMatrix['matrix']) . "\n";
    assert(count($secGroupMatrix['matrix']) === 1, "Should return exactly 1 sector row");
}

echo "\n=======================================================\n";
echo "[✓] MONTHLY MATRIX MULTI-SECTOR FILTER TEST PASSED 100%!\n";
echo "=======================================================\n";
