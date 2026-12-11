<?php
// bin/test_monthly_report.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\ReportService;

echo "=======================================================\n";
echo "Testing Monthly Summary Report Array Structure & Keys\n";
echo "=======================================================\n\n";

$reportService = new ReportService();
$monthlyReport = $reportService->getMonthlyReport((int)date('Y'), (int)date('m'));

echo "[Step 1] Inspecting getMonthlyReport Dataset Keys...\n";
echo "  - Month Name: {$monthlyReport['month_name']}\n";
echo "  - Days in Month: {$monthlyReport['days_in_month']}\n";
echo "  - Avg Daily Challans: {$monthlyReport['avg_daily_challans']}\n";
echo "  - Summary Array Keys: " . implode(', ', array_keys($monthlyReport['summary'])) . "\n";

assert(isset($monthlyReport['avg_daily_challans']), "Top-level avg_daily_challans key must be set");
assert(isset($monthlyReport['days_in_month']), "Top-level days_in_month key must be set");
assert(isset($monthlyReport['summary']['avg_daily_challans']), "Summary avg_daily_challans key must be set");

echo "\n=======================================================\n";
echo "[✓] MONTHLY REPORT ARRAY KEYS VERIFICATION PASSED 100%!\n";
echo "=======================================================\n";
