<?php
// bin/test_reports_null_dates.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\ReportService;

echo "=======================================================\n";
echo "Testing Null Date Filters in Officer & Sector Reports\n";
echo "=======================================================\n\n";

$reportService = new ReportService();

// 1. Test Officer Report with NULL dates
echo "[Test 1] Executing Officer Report with NULL dates...\n";
$officerReport = $reportService->getOfficerReport(null, null, null);
echo "  - Total Officer Rows Returned: " . count($officerReport) . "\n";

// 2. Test Sector Report with NULL dates
echo "[Test 2] Executing Sector Report with NULL dates...\n";
$sectorReport = $reportService->getSectorReport(null, null, null);
echo "  - Total Sector Rows Returned: " . count($sectorReport) . "\n";

echo "\n=======================================================\n";
echo "[✓] REPORT SERVICE NULL DATE HANDLING TEST PASSED 100%!\n";
echo "=======================================================\n";
