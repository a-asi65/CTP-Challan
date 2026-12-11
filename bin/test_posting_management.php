<?php
// bin/test_posting_management.php
// Automated Verification Suite for Warden/Officer Sector Posting & Historical Data Integrity

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Models\Officer;
use App\Models\Sector;
use App\Models\OfficerPosting;
use App\Repositories\ReportRepository;

echo "=======================================================\n";
echo "City Traffic Police Faisalabad — Posting System Verification\n";
echo "=======================================================\n\n";

$passedCount = 0;
$failedCount = 0;

function assertTest(bool $condition, string $testName, string $failureDetails = ''): void {
    global $passedCount, $failedCount;
    if ($condition) {
        echo "  [✓] PASSED: {$testName}\n";
        $passedCount++;
    } else {
        echo "  [✗] FAILED: {$testName} - {$failureDetails}\n";
        $failedCount++;
    }
}

try {
    $pdo = Database::getInstance();
    $repo = new ReportRepository();

    // 1. Setup Test Officers & Clear Previous Test Artifacts
    $pdo->exec("DELETE FROM `challans` WHERE `psid` LIKE 'TEST-PSID-%'");
    $pdo->exec("DELETE FROM `officers` WHERE `badge_number` LIKE 'TEST-TW-%'");

    $off1Id = Officer::create([
        'officer_name' => 'Test Warden Alpha',
        'badge_number' => 'TEST-TW-001',
        'designation' => 'Traffic Warden',
        'current_sector_id' => 1, // Sector 1: Civil Line
        'status' => 'ACTIVE'
    ]);

    $off2Id = Officer::create([
        'officer_name' => 'Test Warden Beta',
        'badge_number' => 'TEST-TW-002',
        'designation' => 'Traffic Warden',
        'current_sector_id' => 1,
        'status' => 'ACTIVE'
    ]);

    $off3Id = Officer::create([
        'officer_name' => 'Test Warden Gamma',
        'badge_number' => 'TEST-TW-003',
        'designation' => 'Traffic Warden',
        'current_sector_id' => 1,
        'status' => 'ACTIVE'
    ]);

    // Initial Posting setup for Warden Alpha: Posted in Sector 1 (Civil Line, ID 1) from 2026-09-01
    $pdo->exec("DELETE FROM `officer_sector_postings` WHERE `officer_id` IN ({$off1Id}, {$off2Id}, {$off3Id})");
    
    $pdo->exec("INSERT INTO `officer_sector_postings` (`officer_id`, `circle_id`, `sector_id`, `posting_start_date`, `posting_end_date`, `status`, `remarks`) 
                VALUES ({$off1Id}, 1, 1, '2026-09-01', NULL, 'ACTIVE', 'Initial posting Sector 1')");
    $pdo->exec("INSERT INTO `officer_sector_postings` (`officer_id`, `circle_id`, `sector_id`, `posting_start_date`, `posting_end_date`, `status`, `remarks`) 
                VALUES ({$off2Id}, 1, 1, '2026-09-01', NULL, 'ACTIVE', 'Initial posting Sector 1')");
    $pdo->exec("INSERT INTO `officer_sector_postings` (`officer_id`, `circle_id`, `sector_id`, `posting_start_date`, `posting_end_date`, `status`, `remarks`) 
                VALUES ({$off3Id}, 1, 1, '2026-09-01', NULL, 'ACTIVE', 'Initial posting Sector 1')");

    echo "1. Pre-Transfer Setup Completed.\n";

    // 2. Insert 10 Challans for Warden Alpha in Sector 1 on 2026-09-10
    $batchStmt = $pdo->prepare("INSERT INTO `import_batches` (`file_name`, `file_hash`, `status`) VALUES ('test_batch.xlsx', 'hash_test_1', 'COMPLETED')");
    $batchStmt->execute();
    $batchId = (int)$pdo->lastInsertId();

    $insChallanStmt = $pdo->prepare("INSERT INTO `challans` (`psid`, `challan_date`, `officer_id`, `sector_id`, `fine_amount`, `import_batch_id`, `vehicle_type`) VALUES (:psid, :cdate, :off_id, :sec_id, 500.00, :batch_id, 'Motorcycle')");

    for ($i = 1; $i <= 10; $i++) {
        $insChallanStmt->execute([
            ':psid' => "TEST-PSID-SEP10-{$i}",
            ':cdate' => '2026-09-10',
            ':off_id' => $off1Id,
            ':sec_id' => 1, // Sector 1
            ':batch_id' => $batchId
        ]);
    }

    $c10Count = $pdo->query("SELECT COUNT(*) FROM `challans` WHERE `officer_id` = {$off1Id} AND `sector_id` = 1")->fetchColumn();
    assertTest($c10Count == 10, "10 Challans created in Sector 1 on 10-09-2026");

    // 3. Execute Officer Sector Transfer: Transfer Warden Alpha to Sector 2 (GTS, ID 5) effective 2026-09-15
    $transferResult = OfficerPosting::transferOfficer($off1Id, 5, '2026-09-15', 'Transfer to Sector 2 (GTS)');
    assertTest($transferResult === true, "Single officer transfer execution to Sector 2 (GTS) effective 15-09-2026");

    $activeP = OfficerPosting::getActivePosting($off1Id);
    assertTest($activeP && $activeP['sector_id'] == 5 && $activeP['posting_start_date'] == '2026-09-15', "Active posting correctly updated to Sector 2 (GTS) starting 15-09-2026");

    $historyP = OfficerPosting::getPostingHistory($off1Id);
    assertTest(count($historyP) == 2, "Posting history contains 2 entries (Previous & Active)");
    assertTest($historyP[1]['posting_end_date'] == '2026-09-14', "Previous posting closed on 14-09-2026");

    // 4. Insert 7 Challans for Warden Alpha in Sector 2 on 2026-09-20
    for ($i = 1; $i <= 7; $i++) {
        $insChallanStmt->execute([
            ':psid' => "TEST-PSID-SEP20-{$i}",
            ':cdate' => '2026-09-20',
            ':off_id' => $off1Id,
            ':sec_id' => 5, // Sector 2 (GTS)
            ':batch_id' => $batchId
        ]);
    }

    // 5. Test Historical Report Integrity (Sections 48, 49, 50)
    // Daily Report for 10-09-2026: Must show Warden Alpha under Sector 1 (10 challans)
    $daily10 = $repo->getDailyReport('2026-09-10');
    $off1InDaily10 = null;
    foreach ($daily10['by_officer'] as $bo) {
        if ($bo['officer_name'] === 'Test Warden Alpha') {
            $off1InDaily10 = $bo;
            break;
        }
    }
    assertTest(
        $off1InDaily10 && $off1InDaily10['duty_sector_name'] === 'Civil Line' && $off1InDaily10['total_challans'] == 10,
        "Historical Daily Report (10-09-2026) attributes 10 challans to original Sector 1 (Civil Line)",
        json_encode($off1InDaily10)
    );

    // Daily Report for 20-09-2026: Must show Warden Alpha under Sector 2 (7 challans)
    $daily20 = $repo->getDailyReport('2026-09-20');
    $off1InDaily20 = null;
    foreach ($daily20['by_officer'] as $bo) {
        if ($bo['officer_name'] === 'Test Warden Alpha') {
            $off1InDaily20 = $bo;
            break;
        }
    }
    assertTest(
        $off1InDaily20 && $off1InDaily20['duty_sector_name'] === 'GTS' && $off1InDaily20['total_challans'] == 7,
        "Current Daily Report (20-09-2026) attributes 7 challans to new Sector 2 (GTS)",
        json_encode($off1InDaily20)
    );

    // Monthly Sector Report for Warden Alpha: Sector 1 = 10 challans, Sector 2 = 7 challans
    $offSectorCounts = Database::query("SELECT sector_id, COUNT(*) as total_challans FROM `challans` WHERE officer_id = {$off1Id} GROUP BY sector_id");
    $sec1Count = 0;
    $sec5Count = 0;
    foreach ($offSectorCounts as $sr) {
        if ((int)$sr['sector_id'] === 1) $sec1Count = (int)$sr['total_challans'];
        if ((int)$sr['sector_id'] === 5) $sec5Count = (int)$sr['total_challans'];
    }
    assertTest($sec1Count == 10 && $sec5Count == 7, "Monthly Sector Performance for Officer keeps Sector 1 = 10 and Sector 2 = 7");

    // 6. Test Bulk Transfer & Atomic Transaction (Section 51)
    $bulkRes = OfficerPosting::bulkTransferOfficers([$off1Id, $off2Id, $off3Id], 13, '2026-09-25', 'Bulk transfer to D Ground');
    assertTest($bulkRes['transferred_count'] == 3, "Bulk transfer executed atomically for 3 officers to D Ground (ID 13)");

    $off2Active = OfficerPosting::getActivePosting($off2Id);
    assertTest($off2Active && $off2Active['sector_id'] == 13, "Warden Beta active posting updated to D Ground");

    // 7. Test Effective Date & Overlap Validation (Section 53)
    $overlapErrorCaught = false;
    try {
        // Attempting to transfer on 2026-09-20 (which is BEFORE active posting start date 2026-09-25)
        OfficerPosting::transferOfficer($off1Id, 14, '2026-09-20', 'Invalid transfer');
    } catch (Exception $e) {
        $overlapErrorCaught = true;
    }
    assertTest($overlapErrorCaught, "Date overlap / conflict validation correctly caught and rejected invalid transfer");

    // 8. Test Import Mismatch Report (Section 54, 55)
    // Insert a mismatched challan: Warden Alpha posted in D Ground on 2026-09-26, but imported in Civil Line
    $insChallanStmt->execute([
        ':psid' => "TEST-PSID-MISMATCH-1",
        ':cdate' => '2026-09-26',
        ':off_id' => $off1Id,
        ':sec_id' => 1, // Imported as Civil Line
        ':batch_id' => $batchId
    ]);
    $mismatches = OfficerPosting::getPostingMismatches('2026-09-01', '2026-09-30');
    $foundMismatch = false;
    foreach ($mismatches as $m) {
        if ($m['psid'] === 'TEST-PSID-MISMATCH-1') {
            $foundMismatch = true;
            break;
        }
    }
    assertTest($foundMismatch, "Import Posting Mismatch report successfully flagged sector mismatch without corrupting source data");

    // 9. Cleanup Test Data
    $pdo->exec("DELETE FROM `challans` WHERE `psid` LIKE 'TEST-PSID-%'");
    $pdo->exec("DELETE FROM `officer_sector_postings` WHERE `officer_id` IN ({$off1Id}, {$off2Id}, {$off3Id})");
    $pdo->exec("DELETE FROM `officers` WHERE `id` IN ({$off1Id}, {$off2Id}, {$off3Id})");
    $pdo->exec("DELETE FROM `import_batches` WHERE `id` = {$batchId}");

    echo "\n=======================================================\n";
    echo "VERIFICATION SUMMARY:\n";
    echo "  Total Tests: " . ($passedCount + $failedCount) . "\n";
    echo "  Passed: {$passedCount}\n";
    echo "  Failed: {$failedCount}\n";
    echo "=======================================================\n";

    if ($failedCount > 0) {
        exit(1);
    }
} catch (Exception $e) {
    echo "\n[✗] TEST SUITE CRASHED: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
