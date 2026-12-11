<?php
// bin/test_psid_ingestion.php

require_once __DIR__ . '/../vendor/autoload.php';

die("Database Protection: Automatic test suite data insertion/truncation is permanently disabled to protect live production data.\n");

use App\Services\ExcelImportService;
use App\Core\Database;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class PsidIngestionTestSuite
{
    private ExcelImportService $importService;
    private \PDO $pdo;
    private int $passCount = 0;
    private int $failCount = 0;
    private string $tempDir;

    public function __construct()
    {
        $this->importService = new ExcelImportService();
        $this->pdo = Database::getInstance();
        $this->tempDir = sys_get_temp_dir() . '/ctp_tests_' . time();
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0777, true);
        }
    }

    public function runAllTests(): void
    {
        echo "=====================================================================\n";
        echo " CTP FAISALABAD — 17 MANDATORY PSID INGESTION & DEDUPLICATION TESTS  \n";
        echo "=====================================================================\n\n";

        $this->cleanDatabase();

        $this->test1_NewPsidIngest();
        $this->test2_ExistingPsidIdenticalData();
        $this->test3_DistinctPsidIdentical6Fields();
        $this->test4_ConflictDifferentDate();
        $this->test5_ConflictDifferentOfficer();
        $this->test6_ConflictDifferentSector();
        $this->test7_ConflictDifferentVehicle();
        $this->test8_ConflictDifferentFine();
        $this->test9_InFileRepeatedPsid();
        $this->test10_MultiImportReimportSameFile();
        $this->test11_LeadingZerosPreservation();
        $this->test12_SectorCitySuffixNormalization();
        $this->test13_DateFormatParsing();
        $this->test14_ExtraColumnsIgnored();
        $this->test15_MissingPsidRejected();
        $this->test16_MissingDateRejected();
        $this->test17_InvalidFineAmountRejected();
        $this->test18_InvalidSectorRejected();

        echo "\n=====================================================================\n";
        echo sprintf(" TEST RESULTS SUMMARY: %d PASSED, %d FAILED (TOTAL 18)\n", $this->passCount, $this->failCount);
        echo "=====================================================================\n";

        $this->cleanupTempFiles();

        if ($this->failCount > 0) {
            exit(1);
        }
    }

    private function cleanDatabase(): void
    {
        $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
        $this->pdo->exec("TRUNCATE TABLE challans;");
        $this->pdo->exec("TRUNCATE TABLE import_batches;");
        $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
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

        $col = 'A';
        foreach ($headers as $h) {
            $sheet->setCellValue($col . '1', $h);
            $col++;
        }

        $rowNum = 2;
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

    private function getRowsByStatus(array $parseResult, string $status): array
    {
        return array_values(array_filter($parseResult['rows'], fn($r) => $r['status'] === $status));
    }

    // --- TEST IMPLEMENTATIONS ---

    private function test1_NewPsidIngest(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110001', 500, 'Zahid Khan', 'Motorcycle', '2026-09-01', 'Peoples Colony', 'Muhammad Ali Raza']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parseResult = $this->importService->parseAndValidate($file);

        $validCount = $parseResult['valid_count'];
        $dupCount = $parseResult['duplicate_count'];
        $conflictCount = $parseResult['conflict_count'];
        $errCount = $parseResult['error_count'];

        $cond = ($validCount === 1 && $dupCount === 0 && $conflictCount === 0 && $errCount === 0);
        $this->assert("Test 1: New PSID Ingestion", $cond, "Expected valid=1 dup=0 conflict=0 err=0, got valid=$validCount, dup=$dupCount, conflict=$conflictCount, err=$errCount");
    }

    private function test2_ExistingPsidIdenticalData(): void
    {
        // First commit record to DB
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110002', 1000, 'Tariq Mahmood', 'Car', '2026-09-02', 'Civil Lines', 'Tariq Mehmood']
        ];
        $file1 = $this->createXlsx($headers, $rows);
        $parse1 = $this->importService->parseAndValidate($file1);
        $this->importService->commitImport($parse1, 'test2.xlsx', 1);

        // Now parse same record again
        $file2 = $this->createXlsx($headers, $rows);
        $parse2 = $this->importService->parseAndValidate($file2);

        $dupRows = $this->getRowsByStatus($parse2, 'duplicate');
        $statusReason = implode(', ', $dupRows[0]['errors'] ?? []);

        $cond = ($parse2['duplicate_count'] === 1 && str_contains($statusReason, 'already exists in database'));
        $this->assert("Test 2: Existing PSID Identical Data Duplicate Detection", $cond, "Expected duplicate count=1 containing 'already exists in database', got count={$parse2['duplicate_count']}, reason: '$statusReason'");
    }

    private function test3_DistinctPsidIdentical6Fields(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110003', 500, 'Same Violator', 'Motorcycle', '2026-09-03', 'Samanabad', 'Usman Ghani'],
            ['99001110004', 500, 'Same Violator', 'Motorcycle', '2026-09-03', 'Samanabad', 'Usman Ghani']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);

        $cond = ($parse['valid_count'] === 2);
        $this->assert("Test 3: Distinct PSID with Identical 6 Other Fields Imported", $cond, "Expected 2 valid records, got {$parse['valid_count']}");
    }

    private function test4_ConflictDifferentDate(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rowsSeed = [['99001110005', 500, 'Zubair', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Asif Javed']];
        $fileSeed = $this->createXlsx($headers, $rowsSeed);
        $pSeed = $this->importService->parseAndValidate($fileSeed);
        $this->importService->commitImport($pSeed, 'test4.xlsx', 1);

        // Different date (2026-09-02 instead of 2026-09-01)
        $rowsTest = [['99001110005', 500, 'Zubair', 'Motorcycle', '2026-09-02', 'Abdullah Pur', 'Asif Javed']];
        $fileTest = $this->createXlsx($headers, $rowsTest);
        $pTest = $this->importService->parseAndValidate($fileTest);

        $conflictRows = $this->getRowsByStatus($pTest, 'conflict');
        $reason = implode(', ', $conflictRows[0]['errors'] ?? []);
        $cond = ($pTest['conflict_count'] === 1 && str_contains($reason, 'PSID Conflict'));
        $this->assert("Test 4: PSID Conflict (Different Date)", $cond, "Expected PSID Conflict, got count={$pTest['conflict_count']}, reason: '$reason'");
    }

    private function test5_ConflictDifferentOfficer(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rowsSeed = [['99001110006', 500, 'Zubair', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Asif Javed']];
        $fileSeed = $this->createXlsx($headers, $rowsSeed);
        $pSeed = $this->importService->parseAndValidate($fileSeed);
        $this->importService->commitImport($pSeed, 'test5.xlsx', 1);

        // Different Officer (Shahid Iqbal instead of Asif Javed)
        $rowsTest = [['99001110006', 500, 'Zubair', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Shahid Iqbal']];
        $fileTest = $this->createXlsx($headers, $rowsTest);
        $pTest = $this->importService->parseAndValidate($fileTest);

        $cond = ($pTest['conflict_count'] === 1);
        $this->assert("Test 5: PSID Conflict (Different Officer)", $cond, "Expected conflict count=1, got {$pTest['conflict_count']}");
    }

    private function test6_ConflictDifferentSector(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rowsSeed = [['99001110007', 500, 'Zubair', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Asif Javed']];
        $fileSeed = $this->createXlsx($headers, $rowsSeed);
        $pSeed = $this->importService->parseAndValidate($fileSeed);
        $this->importService->commitImport($pSeed, 'test6.xlsx', 1);

        // Different Sector (Civil Lines instead of Abdullah Pur)
        $rowsTest = [['99001110007', 500, 'Zubair', 'Motorcycle', '2026-09-01', 'Civil Lines', 'Asif Javed']];
        $fileTest = $this->createXlsx($headers, $rowsTest);
        $pTest = $this->importService->parseAndValidate($fileTest);

        $cond = ($pTest['conflict_count'] === 1);
        $this->assert("Test 6: PSID Conflict (Different Sector)", $cond, "Expected conflict count=1, got {$pTest['conflict_count']}");
    }

    private function test7_ConflictDifferentVehicle(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rowsSeed = [['99001110008', 500, 'Zubair', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Asif Javed']];
        $fileSeed = $this->createXlsx($headers, $rowsSeed);
        $pSeed = $this->importService->parseAndValidate($fileSeed);
        $this->importService->commitImport($pSeed, 'test7.xlsx', 1);

        // Different Vehicle (Car instead of Motorcycle)
        $rowsTest = [['99001110008', 500, 'Zubair', 'Car', '2026-09-01', 'Abdullah Pur', 'Asif Javed']];
        $fileTest = $this->createXlsx($headers, $rowsTest);
        $pTest = $this->importService->parseAndValidate($fileTest);

        $cond = ($pTest['conflict_count'] === 1);
        $this->assert("Test 7: PSID Conflict (Different Vehicle)", $cond, "Expected conflict count=1, got {$pTest['conflict_count']}");
    }

    private function test8_ConflictDifferentFine(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rowsSeed = [['99001110009', 500, 'Zubair', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Asif Javed']];
        $fileSeed = $this->createXlsx($headers, $rowsSeed);
        $pSeed = $this->importService->parseAndValidate($fileSeed);
        $this->importService->commitImport($pSeed, 'test8.xlsx', 1);

        // Different Fine Amount (1000 instead of 500)
        $rowsTest = [['99001110009', 1000, 'Zubair', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Asif Javed']];
        $fileTest = $this->createXlsx($headers, $rowsTest);
        $pTest = $this->importService->parseAndValidate($fileTest);

        $cond = ($pTest['conflict_count'] === 1);
        $this->assert("Test 8: PSID Conflict (Different Fine Amount)", $cond, "Expected conflict count=1, got {$pTest['conflict_count']}");
    }

    private function test9_InFileRepeatedPsid(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110010', 500, 'First Occurrence', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Asif Javed'],
            ['99001110010', 500, 'Second Occurrence', 'Motorcycle', '2026-09-01', 'Abdullah Pur', 'Asif Javed']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);

        $dupRows = $this->getRowsByStatus($parse, 'duplicate');
        $reason = implode(', ', $dupRows[0]['errors'] ?? []);

        $cond = ($parse['valid_count'] === 1 && $parse['duplicate_count'] === 1 && str_contains($reason, 'repeated within uploaded file'));
        $this->assert("Test 9: In-File Repeated PSID Detection", $cond, "Expected valid=1 dup=1, got valid={$parse['valid_count']}, dup={$parse['duplicate_count']}, reason: '$reason'");
    }

    private function test10_MultiImportReimportSameFile(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110011', 500, 'User A', 'Car', '2026-09-01', 'Abdullah Pur', 'Asif Javed'],
            ['99001110012', 1000, 'User B', 'Bus', '2026-09-01', 'Civil Lines', 'Shahid Iqbal']
        ];
        $file = $this->createXlsx($headers, $rows);

        // Import 1
        $p1 = $this->importService->parseAndValidate($file);
        $this->importService->commitImport($p1, 'test10.xlsx', 1);

        // Re-import same file
        $p2 = $this->importService->parseAndValidate($file);
        $valid2 = $p2['valid_count'];
        $dup2 = $p2['duplicate_count'];

        $cond = ($valid2 === 0 && $dup2 === 2);
        $this->assert("Test 10: Re-importing Same File Flags All as Duplicates", $cond, "Expected valid=0 dup=2, got valid=$valid2 dup=$dup2");
    }

    private function test11_LeadingZerosPreservation(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $leadingZeroPsid = '00123456789';
        $rows = [
            [$leadingZeroPsid, 500, 'Zero Test', 'Motorcycle', '2026-09-01', 'Peoples Colony', 'Asif Javed']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);
        $this->importService->commitImport($parse, 'test11.xlsx', 1);

        $stmt = $this->pdo->prepare("SELECT psid FROM challans WHERE psid = :psid");
        $stmt->execute([':psid' => $leadingZeroPsid]);
        $fetchedPsid = $stmt->fetchColumn();

        $cond = ($fetchedPsid === $leadingZeroPsid);
        $this->assert("Test 11: Leading Zeros Preservation ('$leadingZeroPsid')", $cond, "DB fetched: '$fetchedPsid'");
    }

    private function test12_SectorCitySuffixNormalization(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110013', 500, 'Suffix Test', 'Motorcycle', '2026-09-01', 'Abdullah Pur Faisalabad', 'Asif Javed']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);
        $this->importService->commitImport($parse, 'test12.xlsx', 1);

        $stmt = $this->pdo->query("SELECT s.sector_name FROM challans c JOIN sectors s ON c.sector_id = s.id WHERE c.psid = '99001110013'");
        $sectorName = $stmt->fetchColumn();

        $cond = ($sectorName === 'Abdullah Pur');
        $this->assert("Test 12: Sector Suffix Normalization ('Abdullah Pur Faisalabad' -> 'Abdullah Pur')", $cond, "DB fetched sector: '$sectorName'");
    }

    private function test13_DateFormatParsing(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110014', 500, 'Date Test', 'Motorcycle', '05-09-2026', 'Peoples Colony', 'Asif Javed']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);

        $validRows = $this->getRowsByStatus($parse, 'valid');
        $parsedDate = $validRows[0]['challan_date'] ?? '';
        $cond = ($parsedDate === '2026-09-05');
        $this->assert("Test 13: Strict DD-MM-YYYY Date Parsing", $cond, "Expected '2026-09-05', got '$parsedDate'");
    }

    private function test14_ExtraColumnsIgnored(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Document Type', 'Document Number', 'Vehicle Type', 'Challan Date', 'Sector', 'Document Status', 'Warden Name', 'Violation Type'];
        $rows = [
            ['99001110015', 750, 'Extra Col Test', 'DL', '12345', 'Car', '2026-09-01', 'Peoples Colony', 'Active', 'Asif Javed', 'Over Speeding']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);

        $cond = ($parse['valid_count'] === 1);
        $this->assert("Test 14: Extra Non-Required Columns Ignored Gracefully", $cond, "Expected valid=1, got valid={$parse['valid_count']}");
    }

    private function test15_MissingPsidRejected(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['', 500, 'No PSID Test', 'Motorcycle', '2026-09-01', 'Peoples Colony', 'Asif Javed']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);

        $invalidRows = $this->getRowsByStatus($parse, 'invalid');
        $reason = implode(', ', $invalidRows[0]['errors'] ?? []);
        $cond = ($parse['error_count'] === 1 && str_contains(strtolower($reason), 'psid'));
        $this->assert("Test 15: Missing PSID Rejected", $cond, "Expected error mentioning PSID, got reason: '$reason'");
    }

    private function test16_MissingDateRejected(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110016', 500, 'No Date Test', 'Motorcycle', '', 'Peoples Colony', 'Asif Javed']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);

        $invalidRows = $this->getRowsByStatus($parse, 'invalid');
        $reason = implode(', ', $invalidRows[0]['errors'] ?? []);
        $cond = ($parse['error_count'] === 1 && str_contains(strtolower($reason), 'date'));
        $this->assert("Test 16: Missing Date Rejected", $cond, "Expected error mentioning Date, got reason: '$reason'");
    }

    private function test17_InvalidFineAmountRejected(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110017', -500, 'Negative Fine Test', 'Motorcycle', '2026-09-01', 'Peoples Colony', 'Asif Javed']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);

        $invalidRows = $this->getRowsByStatus($parse, 'invalid');
        $reason = implode(', ', $invalidRows[0]['errors'] ?? []);
        $cond = ($parse['error_count'] === 1 && str_contains(strtolower($reason), 'amount'));
        $this->assert("Test 17: Invalid/Negative Fine Amount Rejected", $cond, "Expected error mentioning amount, got reason: '$reason'");
    }

    private function test18_InvalidSectorRejected(): void
    {
        $headers = ['PSID', 'Payable Amount', 'Violator Name', 'Vehicle Type', 'Challan Date', 'Sector', 'Warden Name'];
        $rows = [
            ['99001110018', 500, 'Invalid Sector Test', 'Motorcycle', '2026-09-01', 'Canal Road Faisalabad', 'Asif Javed']
        ];
        $file = $this->createXlsx($headers, $rows);
        $parse = $this->importService->parseAndValidate($file);

        $invalidRows = $this->getRowsByStatus($parse, 'invalid');
        $reason = implode(', ', $invalidRows[0]['errors'] ?? []);
        $cond = ($parse['error_count'] === 1 && str_contains(strtolower($reason), 'master'));
        $this->assert("Test 18: Invalid Unofficial Sector Rejected", $cond, "Expected error mentioning master, got reason: '$reason'");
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

$suite = new PsidIngestionTestSuite();
$suite->runAllTests();
