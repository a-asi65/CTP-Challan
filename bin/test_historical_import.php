<?php
// bin/test_historical_import.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Services\ExcelImportService;
use App\Core\Database;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class HistoricalImportTestSuite
{
    private ExcelImportService $importService;
    private \PDO $pdo;
    private int $passCount = 0;
    private int $failCount = 0;
    private string $tempDir;
    private array $cleanupPsids = [];

    public function __construct()
    {
        $this->importService = new ExcelImportService();
        $this->pdo = Database::getInstance();
        $this->tempDir = sys_get_temp_dir() . '/ctp_hist_tests_' . time();
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0777, true);
        }
    }

    public function runAllTests(): void
    {
        echo "=====================================================================\n";
        echo " CTP FAISALABAD — HISTORICAL IMPORT MODE VERIFICATION SUITE         \n";
        echo "=====================================================================\n\n";

        try {
            $this->test1_OfficerPostingProtection();
            $this->test2_HistoricalDatePeriodValidation();
            $this->test3_StrictSectorMatchingNoAutoCreate();
            $this->test4_MismatchedOfficerAutoCreationWithBeltNo();
            $this->test5_HistoricalIdempotency();
        } finally {
            $this->cleanupData();
            $this->cleanupTempFiles();
        }

        echo "\n=====================================================================\n";
        echo sprintf(" TEST RESULTS SUMMARY: %d PASSED, %d FAILED\n", $this->passCount, $this->failCount);
        echo "=====================================================================\n";

        if ($this->failCount > 0) {
            exit(1);
        }
    }

    private function assert(string $testName, bool $condition, string $message = ''): void
    {
        if ($condition) {
            $this->passCount++;
            echo sprintf("[PASS] %s\n", $testName);
        } else {
            $this->failCount++;
            echo sprintf("[FAIL] %s - %s\n", $testName, $message);
        }
    }

    private function createXlsx(array $headers, array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'TEST TITLE - ROW 1 IGNORED');
        $sheet->setCellValue('A2', 'TEST NOTE - ROW 2 IGNORED');

        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '3', $h);
            $col++;
        }

        $rowNum = 4;
        foreach ($rows as $row) {
            $col = 'A';
            foreach ($row as $val) {
                if (is_string($val) && (str_starts_with($val, '0') || strlen($val) > 10)) {
                    $sheet->setCellValueExplicit($col . $rowNum, $val, DataType::TYPE_STRING);
                } else {
                    $sheet->setCellValue($col . $rowNum, $val);
                }
                $col++;
            }
            $rowNum++;
        }

        $filePath = $this->tempDir . '/test_' . uniqid() . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);

        return $filePath;
    }

    private function test1_OfficerPostingProtection(): void
    {
        // Get an existing officer and two distinct sectors
        $officer = $this->pdo->query("SELECT id, officer_name, current_sector_id FROM officers WHERE current_sector_id IS NOT NULL LIMIT 1")->fetch();
        if (!$officer) {
            $this->assert("Test 1: Officer Posting Safety", false, "No active officer found with current_sector_id");
            return;
        }

        $originalSectorId = (int)$officer['current_sector_id'];
        $officerId = (int)$officer['id'];
        $officerName = $officer['officer_name'];

        // Get a sector DIFFERENT from current_sector_id
        $otherSector = $this->pdo->prepare("SELECT id, sector_name FROM sectors WHERE id != :curr LIMIT 1");
        $otherSector->execute([':curr' => $originalSectorId]);
        $otherSec = $otherSector->fetch();
        $otherSectorId = (int)$otherSec['id'];
        $otherSectorName = $otherSec['sector_name'];

        $testPsid = '99 HIST' . time() . '01';
        $this->cleanupPsids[] = $testPsid;

        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            [$testPsid, 500, 'Historical Violator', 'Car', '2026-01-15', $otherSectorName, $officerName]
        ];

        $file = $this->createXlsx($headers, $rows);

        // Parse with HISTORICAL mode
        $parseResult = $this->importService->parseAndValidate(
            $file,
            'HISTORICAL',
            '2026-01-01',
            '2026-01-31'
        );

        $this->importService->commitImport(
            $parseResult,
            'test_hist_posting.xlsx',
            1,
            'HISTORICAL',
            '2026-01-01',
            '2026-01-31'
        );

        // Check officer current posting in database
        $freshOfficer = $this->pdo->prepare("SELECT current_sector_id FROM officers WHERE id = :id");
        $freshOfficer->execute([':id' => $officerId]);
        $freshSectorId = (int)$freshOfficer->fetchColumn();

        // Check challan sector in database
        $challanSector = $this->pdo->prepare("SELECT sector_id FROM challans WHERE psid = :psid");
        $challanSector->execute([':psid' => $testPsid]);
        $importedChallanSectorId = (int)$challanSector->fetchColumn();

        $cond = ($freshSectorId === $originalSectorId) && ($importedChallanSectorId === $otherSectorId);
        $this->assert(
            "Test 1: Historical Import Preservation (Officer Current Sector Unchanged)",
            $cond,
            "Officer current sector: expected $originalSectorId, got $freshSectorId. Imported challan sector: expected $otherSectorId, got $importedChallanSectorId"
        );
    }

    private function test2_HistoricalDatePeriodValidation(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        
        $psidIn = '99 HIST' . time() . '02';
        $psidOut = '99 HIST' . time() . '03';

        $rows = [
            [$psidIn, 500, 'Valid Date Violator', 'Car', '2026-01-15', 'Peoples Colony', 'Asif Javed'],
            [$psidOut, 500, 'Out of Period Violator', 'Car', '2026-03-10', 'Peoples Colony', 'Asif Javed']
        ];

        $file = $this->createXlsx($headers, $rows);

        $parseResult = $this->importService->parseAndValidate(
            $file,
            'HISTORICAL',
            '2026-01-01',
            '2026-01-31'
        );

        $validRows = array_values(array_filter($parseResult['rows'], fn($r) => $r['status'] === 'valid'));
        $invalidRows = array_values(array_filter($parseResult['rows'], fn($r) => $r['status'] === 'invalid'));

        $invalidReason = implode(', ', $invalidRows[0]['errors'] ?? []);

        $cond = (count($validRows) === 1 && $validRows[0]['psid'] === $psidIn) &&
                (count($invalidRows) === 1 && (str_contains($invalidReason, 'outside') || str_contains($invalidReason, 'import period')));

        $this->assert(
            "Test 2: Historical Date Period Validation (2026-01-01 to 2026-01-31)",
            $cond,
            "Valid count: " . count($validRows) . ", Invalid count: " . count($invalidRows) . ", reason: '$invalidReason'"
        );
    }

    private function test3_StrictSectorMatchingNoAutoCreate(): void
    {
        $initialSectorCount = (int)$this->pdo->query("SELECT COUNT(*) FROM sectors")->fetchColumn();

        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $testPsid = '99 HIST' . time() . '04';

        $rows = [
            [$testPsid, 500, 'Bad Sector Violator', 'Car', '2026-01-15', 'NonExistentSector Faisalabad', 'Asif Javed']
        ];

        $file = $this->createXlsx($headers, $rows);

        $parseResult = $this->importService->parseAndValidate(
            $file,
            'HISTORICAL',
            '2026-01-01',
            '2026-01-31'
        );

        $invalidRows = array_values(array_filter($parseResult['rows'], fn($r) => $r['status'] === 'invalid'));
        $reason = implode(', ', $invalidRows[0]['errors'] ?? []);

        $freshSectorCount = (int)$this->pdo->query("SELECT COUNT(*) FROM sectors")->fetchColumn();

        $cond = ($parseResult['error_count'] === 1 && str_contains($reason, 'Invalid Sector') && $initialSectorCount === $freshSectorCount);

        $this->assert(
            "Test 3: Strict Sector Matching in Historical Mode (No Sector Auto-Creation)",
            $cond,
            "Error count: {$parseResult['error_count']}, reason: '$reason', initial sectors: $initialSectorCount, fresh sectors: $freshSectorCount"
        );
    }

    private function test4_MismatchedOfficerAutoCreationWithBeltNo(): void
    {
        $this->pdo->exec("DELETE FROM officers WHERE officer_name LIKE 'New Test Warden%'");
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $testPsid = '99 HIST' . time() . '05';
        $this->cleanupPsids[] = $testPsid;
        $newWardenName = 'New Test Warden 999';

        $rows = [
            [$testPsid, 500, 'New Warden Violator', 'Car', '2026-01-15', 'Peoples Colony', $newWardenName]
        ];

        $file = $this->createXlsx($headers, $rows);

        $parseResult = $this->importService->parseAndValidate(
            $file,
            'HISTORICAL',
            '2026-01-01',
            '2026-01-31'
        );

        $isNewOfficerFlagged = !empty($parseResult['rows'][0]['is_new_officer']);
        $validCount = $parseResult['valid_count'];

        // Commit import
        $this->importService->commitImport(
            $parseResult,
            'test_hist_new_off.xlsx',
            1,
            'HISTORICAL',
            '2026-01-01',
            '2026-01-31'
        );

        // Fetch officer from DB
        $stmt = $this->pdo->prepare("SELECT id, badge_number, current_sector_id FROM officers WHERE officer_name = :name");
        $stmt->execute([':name' => $newWardenName]);
        $createdOfficer = $stmt->fetch();

        $badgeNumber = $createdOfficer['badge_number'] ?? '';
        $currentSectorId = $createdOfficer['current_sector_id'] ?? null;

        $cond = ($validCount === 1) && $isNewOfficerFlagged && !empty($createdOfficer) && str_starts_with($badgeNumber, 'TW-') && ($currentSectorId === null);

        $this->assert(
            "Test 4: Mismatched Officer Auto-Creation & Belt# Assignment",
            $cond,
            "Valid: $validCount, NewFlagged: " . ($isNewOfficerFlagged ? 'true' : 'false') . ", Badge: '$badgeNumber', CurrentSectorId: " . var_export($currentSectorId, true)
        );
    }

    private function test5_HistoricalIdempotency(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $testPsid = '99 HIST' . time() . '06';
        $this->cleanupPsids[] = $testPsid;

        $rows = [
            [$testPsid, 500, 'Idempotency Violator', 'Car', '2026-01-15', 'Peoples Colony', 'Asif Javed']
        ];

        $file = $this->createXlsx($headers, $rows);

        // First parse and commit
        $parse1 = $this->importService->parseAndValidate($file, 'HISTORICAL', '2026-01-01', '2026-01-31');
        $this->importService->commitImport($parse1, 'test_hist_idem.xlsx', 1, 'HISTORICAL', '2026-01-01', '2026-01-31');

        // Re-parse same file
        $parse2 = $this->importService->parseAndValidate($file, 'HISTORICAL', '2026-01-01', '2026-01-31');

        $dupRows = array_values(array_filter($parse2['rows'], fn($r) => $r['status'] === 'duplicate'));
        $reason = implode(', ', $dupRows[0]['errors'] ?? []);

        $cond = ($parse2['valid_count'] === 0 && $parse2['duplicate_count'] === 1 && str_contains($reason, 'already exists in database'));

        $this->assert(
            "Test 5: Historical Re-import Idempotency (0 inserted, 1 Duplicate PSID)",
            $cond,
            "Valid: {$parse2['valid_count']}, Dups: {$parse2['duplicate_count']}, reason: '$reason'"
        );
    }

    private function cleanupData(): void
    {
        if (!empty($this->cleanupPsids)) {
            $inClause = "'" . implode("','", $this->cleanupPsids) . "'";
            $this->pdo->exec("DELETE FROM challans WHERE psid IN ($inClause)");
            $this->pdo->exec("DELETE FROM officers WHERE officer_name LIKE 'New Test Warden%'");
            $this->pdo->exec("DELETE FROM import_batches WHERE file_name LIKE 'test_hist_%'");
        }
    }

    private function cleanupTempFiles(): void
    {
        $files = glob($this->tempDir . '/*.xlsx');
        foreach ($files as $f) {
            @unlink($f);
        }
        @rmdir($this->tempDir);
    }
}

$suite = new HistoricalImportTestSuite();
$suite->runAllTests();
