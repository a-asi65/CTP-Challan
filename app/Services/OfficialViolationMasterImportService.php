<?php
// app/Services/OfficialViolationMasterImportService.php

namespace App\Services;

use App\Core\Database;
use App\Models\ViolationCode;
use App\Models\ImportBatch;
use App\Services\AuditService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Exception;

class OfficialViolationMasterImportService
{
    /**
     * Parses an uploaded official Excel/CSV spreadsheet for Violation Codes master update.
     * Rules:
     * - Extract ONLY Column 1 (Code) and Column 2 (Violation Description/Name)
     * - Ignore ALL other columns (Categories, Moving/Non-moving classifications, etc.)
     * - Do NOT truncate table or delete existing records
     * - Do NOT modify existing IDs or challan records
     */
    public function parseAndAnalyze(string $filePath): array
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        if (!file_exists($filePath)) {
            throw new Exception("File not found at path: {$filePath}");
        }

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        try {
            if ($ext === 'csv') {
                $reader = IOFactory::createReader('Csv');
                $reader->setDelimiter($this->detectCsvDelimiter($filePath));
                $spreadsheet = $reader->load($filePath);
            } else {
                if (!class_exists('ZipArchive')) {
                    throw new Exception("PHP Zip Extension ('ZipArchive') is required to process Excel (.xlsx) files. Please enable extension=zip in php.ini or upload a .csv file.");
                }
                $spreadsheet = IOFactory::load($filePath);
            }
            $worksheet = $spreadsheet->getActiveSheet();
        } catch (Exception $e) {
            throw new Exception("Spreadsheet Read Error: " . $e->getMessage());
        }

        $allSpreadsheetRows = $worksheet->toArray(null, true, true, true);
        $totalRowsInSheet = count($allSpreadsheetRows);

        if ($totalRowsInSheet < 1) {
            throw new Exception("Spreadsheet is empty.");
        }

        // 1. Determine Start Data Row (Check if Row 1 or Row 2 has text headers)
        $startRow = 1;
        $row1 = $allSpreadsheetRows[1] ?? [];
        $col1Text = strtolower(trim((string)($row1['A'] ?? $row1[1] ?? '')));
        $col2Text = strtolower(trim((string)($row1['B'] ?? $row1[2] ?? '')));

        if (str_contains($col1Text, 'code') || str_contains($col2Text, 'description') || str_contains($col2Text, 'violation') || str_contains($col2Text, 'name')) {
            $startRow = 2; // Row 1 is header, data starts from Row 2
        }

        // 2. Fetch Existing Master Violation Codes from Database
        $dbMasterMap = ViolationCode::getLookupMap(); // [code_int => ['id' => ..., 'code' => ..., 'name' => ...]]

        $parsedRows = [];
        $codeGrouped = []; // code_int => list of parsed row indices

        // 3. Process Spreadsheet Rows (ONLY Col A/1 = Code, Col B/2 = Description)
        for ($row = $startRow; $row <= $totalRowsInSheet; $row++) {
            if (!isset($allSpreadsheetRows[$row])) {
                continue;
            }

            $rowCells = $allSpreadsheetRows[$row];

            // EXTRACT ONLY COLUMN 1 & COLUMN 2
            $codeRaw = $rowCells['A'] ?? $rowCells[1] ?? null;
            $nameRaw = $rowCells['B'] ?? $rowCells[2] ?? null;
            // ALL OTHER COLUMNS (C, D, E...) ARE COMPLETELY IGNORED!

            $codeStr = trim((string)$codeRaw);
            $nameStr = trim((string)$nameRaw);

            // Skip completely empty rows
            if ($codeStr === '' && $nameStr === '') {
                continue;
            }

            $rowData = [
                'source_row' => $row,
                'code_raw' => $codeStr,
                'name_raw' => $nameStr,
                'code_int' => null,
                'status' => 'PENDING',
                'reason' => '',
                'existing_id' => null,
                'existing_name' => null,
            ];

            // Validation
            if ($codeStr === '' || $nameStr === '') {
                $rowData['status'] = 'INVALID';
                $rowData['reason'] = 'Missing Violation Code or Violation Description';
            } elseif (!is_numeric($codeStr) || (int)$codeStr <= 0) {
                $rowData['status'] = 'INVALID';
                $rowData['reason'] = "Violation Code '{$codeStr}' is non-numeric or invalid";
            } else {
                $codeInt = (int)$codeStr;
                $rowData['code_int'] = $codeInt;
                $idx = count($parsedRows);
                $codeGrouped[$codeInt][] = $idx;
            }

            $parsedRows[] = $rowData;
        }

        // 4. Source File Duplicate & Conflict Detection
        foreach ($codeGrouped as $code => $indices) {
            if (count($indices) === 1) {
                continue;
            }

            $namesInFile = [];
            foreach ($indices as $i) {
                $namesInFile[] = mb_strtolower(trim($parsedRows[$i]['name_raw']));
            }
            $uniqueNames = array_values(array_unique($namesInFile));

            if (count($uniqueNames) > 1) {
                // CONFLICT IN SOURCE: Same code with multiple different descriptions in source file
                foreach ($indices as $i) {
                    $parsedRows[$i]['status'] = 'CONFLICT IN SOURCE';
                    $parsedRows[$i]['reason'] = "Conflict in source file: Multiple differing descriptions found for Code {$code}";
                }
            } else {
                // DUPLICATE SOURCE ROW: Same code with same description
                for ($k = 1; $k < count($indices); $k++) {
                    $dupIdx = $indices[$k];
                    $firstRow = $parsedRows[$indices[0]]['source_row'];
                    $parsedRows[$dupIdx]['status'] = 'DUPLICATE';
                    $parsedRows[$dupIdx]['reason'] = "Duplicate Code entry in source file (First seen in Excel Row {$firstRow})";
                }
            }
        }

        // 5. Compare against Production Master Database
        $totalSourceRows = count($parsedRows);
        $newCodesCount = 0;
        $alreadyExistsCount = 0;
        $duplicatesCount = 0;
        $sourceConflictsCount = 0;
        $dbConflictsCount = 0;
        $invalidRowsCount = 0;

        foreach ($parsedRows as &$r) {
            if ($r['status'] === 'INVALID') {
                $invalidRowsCount++;
                continue;
            }
            if ($r['status'] === 'DUPLICATE') {
                $duplicatesCount++;
                continue;
            }
            if ($r['status'] === 'CONFLICT IN SOURCE') {
                $sourceConflictsCount++;
                continue;
            }

            $codeInt = $r['code_int'];
            if (!isset($dbMasterMap[$codeInt])) {
                $r['status'] = 'NEW';
                $r['reason'] = "New official violation code ready to add to master";
                $newCodesCount++;
            } else {
                $dbRecord = $dbMasterMap[$codeInt];
                $r['existing_id'] = (int)$dbRecord['id'];
                $r['existing_name'] = $dbRecord['name'];

                $dbNameClean = mb_strtolower(trim((string)$dbRecord['name']));
                $incomingNameClean = mb_strtolower(trim((string)$r['name_raw']));

                if ($dbNameClean === $incomingNameClean) {
                    $r['status'] = 'ALREADY EXISTS';
                    $r['reason'] = "Master record already exists with matching description";
                    $alreadyExistsCount++;
                } else {
                    $r['status'] = 'CONFLICT';
                    $r['reason'] = "Conflict: Master currently has '{$dbRecord['name']}', incoming is '{$r['name_raw']}'";
                    $dbConflictsCount++;
                }
            }
        }
        unset($r);

        $initialMasterCount = (int)Database::fetchOne("SELECT COUNT(*) AS cnt FROM `violation_codes`")['cnt'];

        return [
            'summary' => [
                'total_source_rows' => $totalSourceRows,
                'valid_records' => $newCodesCount + $alreadyExistsCount,
                'new_codes_added' => $newCodesCount,
                'already_existing' => $alreadyExistsCount,
                'duplicate_source_rows' => $duplicatesCount,
                'source_conflicts' => $sourceConflictsCount,
                'db_conflicts' => $dbConflictsCount,
                'invalid_rows' => $invalidRowsCount,
                'initial_master_count' => $initialMasterCount,
            ],
            'rows' => $parsedRows,
        ];
    }

    /**
     * Commits valid official violation code updates to violation_codes master table.
     * Non-destructive: Existing IDs are NEVER deleted or changed; challan table remains 100% untouched.
     */
    public function commitImport(array $previewData, string $originalFileName, ?int $userId, array $forceApplyConflictCodes = []): array
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $rows = $previewData['rows'] ?? [];

        $beforeMasterCount = (int)Database::fetchOne("SELECT COUNT(*) AS cnt FROM `violation_codes`")['cnt'];
        $beforeChallanCount = (int)Database::fetchOne("SELECT COUNT(*) AS cnt FROM `challans`")['cnt'];

        Database::beginTransaction();

        try {
            $insertedCount = 0;
            $updatedCount = 0;
            $skippedCount = 0;
            $failedCount = 0;
            $batchErrorLogs = [];

            $insertStmt = Database::getInstance()->prepare(
                "INSERT INTO `violation_codes` (`code`, `name`, `status`) 
                 VALUES (:code, :name, 'ACTIVE')"
            );

            $updateStmt = Database::getInstance()->prepare(
                "UPDATE `violation_codes` 
                 SET `name` = :name, `updated_at` = NOW() 
                 WHERE `id` = :id AND `code` = :code"
            );

            foreach ($rows as $r) {
                $status = $r['status'];
                $codeInt = $r['code_int'];
                $nameStr = $r['name_raw'];
                $existingId = $r['existing_id'];

                if ($status === 'NEW' && $codeInt && $nameStr !== '') {
                    $insertStmt->execute([
                        ':code' => $codeInt,
                        ':name' => $nameStr,
                    ]);
                    $insertedCount++;
                } elseif ($status === 'CONFLICT' && $existingId && $codeInt && in_array($codeInt, $forceApplyConflictCodes, true)) {
                    $updateStmt->execute([
                        ':id' => $existingId,
                        ':code' => $codeInt,
                        ':name' => $nameStr,
                    ]);
                    $updatedCount++;
                } elseif ($status === 'ALREADY EXISTS' || $status === 'DUPLICATE') {
                    $skippedCount++;
                } else {
                    $failedCount++;
                    $batchErrorLogs[] = [
                        'row' => $r['source_row'],
                        'code' => $r['code_raw'],
                        'name' => $nameStr,
                        'status' => $status,
                        'reason' => $r['reason'],
                    ];
                }
            }

            // Create Import Batch Record
            $fileHash = md5('OFFICIAL_VCODES_' . $originalFileName . microtime());
            $batchId = ImportBatch::create([
                'file_name' => $originalFileName,
                'file_hash' => $fileHash,
                'import_type' => 'CURRENT',
                'period_start' => date('Y-m-d'),
                'period_end' => date('Y-m-d'),
                'uploaded_by' => $userId,
                'records_found' => count($rows),
                'records_imported' => $insertedCount + $updatedCount,
                'records_skipped' => $skippedCount,
                'records_failed' => $failedCount,
                'status' => 'COMPLETED',
                'error_log' => $batchErrorLogs,
            ]);

            // Log Audit Entry
            AuditService::log(
                $userId,
                'OFFICIAL_VIOLATION_MASTER_IMPORT',
                'violation_codes',
                (string)$batchId,
                [
                    'file_name' => $originalFileName,
                    'total_source_rows' => count($rows),
                    'new_codes_inserted' => $insertedCount,
                    'descriptions_updated' => $updatedCount,
                    'skipped' => $skippedCount,
                    'failed' => $failedCount,
                ]
            );

            Database::commit();
        } catch (Exception $e) {
            Database::rollBack();
            throw new Exception("Master Import Transaction Failed: " . $e->getMessage());
        }

        $afterMasterCount = (int)Database::fetchOne("SELECT COUNT(*) AS cnt FROM `violation_codes`")['cnt'];
        $afterChallanCount = (int)Database::fetchOne("SELECT COUNT(*) AS cnt FROM `challans`")['cnt'];

        // Safety verification: Challan database must remain 100% untouched
        if ($beforeChallanCount !== $afterChallanCount) {
            throw new Exception("DATA INTEGRITY CRITICAL ERROR: Challan record counts changed during master import! Before: {$beforeChallanCount}, After: {$afterChallanCount}");
        }

        return [
            'batch_id' => $batchId,
            'inserted_count' => $insertedCount,
            'updated_count' => $updatedCount,
            'skipped_count' => $skippedCount,
            'failed_count' => $failedCount,
            'before_master_count' => $beforeMasterCount,
            'after_master_count' => $afterMasterCount,
        ];
    }

    /**
     * Detects CSV Delimiter automatically.
     */
    private function detectCsvDelimiter(string $filePath): string
    {
        $handle = @fopen($filePath, 'r');
        if (!$handle) {
            return ',';
        }
        $firstLine = fgets($handle);
        fclose($handle);
        if (!$firstLine) {
            return ',';
        }
        $delimiters = [',' => 0, ';' => 0, "\t" => 0, '|' => 0];
        foreach ($delimiters as $delim => &$count) {
            $count = substr_count($firstLine, $delim);
        }
        arsort($delimiters);
        return array_key_first($delimiters) ?: ',';
    }
}
