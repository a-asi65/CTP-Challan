<?php
// app/Services/ViolationMappingService.php

namespace App\Services;

use App\Core\Database;
use App\Models\ViolationCode;
use App\Models\ImportBatch;
use App\Models\ChallanViolationCode;
use App\Services\AuditService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Exception;

class ViolationMappingService
{
    /**
     * Parses an uploaded Excel/CSV spreadsheet for Violation Code Mapping.
     * Rules:
     * - Ignore Rows 1-3 (Data starts Excel Row 4)
     * - Ignore Column 1 (Data in Col 2, Col 3 / Col B, C)
     * - Complete PSID = Col 2 (B)
     * - Violation Code = Col 3 (C)
     * - Supports single codes ("6") AND delimited multi-codes ("4+2", "2+4", "6+12+19").
     * - "4+2" means Code 4 AND Code 2 (NOT mathematical addition = 6).
     * - "4+2" and "2+4" resolve to identical canonical set [Code 2, Code 4].
     * - Strictly attaches violation codes to EXISTING single challan records.
     * - NEVER creates new challan records!
     */
    public function parseAndAnalyze(string $filePath): array
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        if (!file_exists($filePath)) {
            throw new Exception("File not found at path: {$filePath}");
        }

        // Load Spreadsheet (Supports CSV, XLSX, XLS)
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

        // Extract raw data as 1-based array (Row 1 -> Index 1)
        $allSpreadsheetRows = $worksheet->toArray(null, true, true, true);
        $totalRowsInSheet = count($allSpreadsheetRows);

        if ($totalRowsInSheet < 4) {
            throw new Exception("Spreadsheet contains insufficient rows. Data rows must start from Excel Row 4.");
        }

        // 1. Fetch Master Violation Codes
        $masterVCodeMap = ViolationCode::getLookupMap(); // [code_int => row]

        $rawRows = [];
        $psidGrouped = []; // psid_string => list of parsed row indices

        $singleCodeRowsCount = 0;
        $multiCodeRowsCount = 0;
        $invalidFormatCount = 0;
        $invalidCodesCount = 0;
        $invalidRowsCount = 0;

        // 2. Read spreadsheet from Excel Row 4 onwards
        for ($row = 4; $row <= $totalRowsInSheet; $row++) {
            if (!isset($allSpreadsheetRows[$row])) {
                continue;
            }

            $rowCells = $allSpreadsheetRows[$row];

            // Col 1 (A) = Ignore
            // Col 2 (B) = Complete PSID
            // Col 3 (C) = Violation Code (Single e.g. "6" or Delimited e.g. "4+2", "2+4")

            $psidRaw = $rowCells['B'] ?? $rowCells[2] ?? null;
            $vcodeRaw = $rowCells['C'] ?? $rowCells[3] ?? null;

            // Standardize string representation
            $generatedPsid = $this->cleanStringPart($psidRaw);
            $vcodeString = trim((string)$vcodeRaw);

            // Skip trailing empty rows
            if ($generatedPsid === '' && $vcodeString === '') {
                continue;
            }

            $rowData = [
                'source_row' => $row,
                'generated_psid' => $generatedPsid,
                'violation_code_raw' => $vcodeString,
                'status' => 'PENDING',
                'reason' => '',
                'parsed_codes' => [],
                'canonical_key' => '',
                'is_multi_code' => false,
                'challan_id' => null,
            ];

            // Validate missing mandatory columns
            if ($generatedPsid === '') {
                $rowData['status'] = 'INVALID ROW';
                $rowData['reason'] = 'Missing Complete PSID (Column 2)';
                $invalidRowsCount++;
            } elseif ($vcodeString === '') {
                $rowData['status'] = 'INVALID VIOLATION CODE';
                $rowData['reason'] = 'Missing Violation Code (Column 3)';
                $invalidCodesCount++;
            } else {
                // Parse delimited or single violation codes
                $parsed = $this->parseDelimitedViolationCodes($vcodeString, $masterVCodeMap);

                if ($parsed['status'] === 'INVALID_FORMAT') {
                    $rowData['status'] = 'INVALID VIOLATION CODE FORMAT';
                    $rowData['reason'] = $parsed['error_reason'];
                    $invalidFormatCount++;
                } elseif ($parsed['status'] === 'INVALID_CODE') {
                    $rowData['status'] = 'INVALID VIOLATION CODE';
                    $rowData['reason'] = $parsed['error_reason'];
                    $invalidCodesCount++;
                } else {
                    $rowData['parsed_codes'] = $parsed['extracted_codes'];
                    $rowData['canonical_key'] = $parsed['canonical_key'];
                    $rowData['is_multi_code'] = count($parsed['extracted_codes']) > 1;

                    if ($rowData['is_multi_code']) {
                        $multiCodeRowsCount++;
                    } else {
                        $singleCodeRowsCount++;
                    }
                }
            }

            $idx = count($rawRows);
            $rawRows[] = $rowData;

            if ($generatedPsid !== '' && strpos($rowData['status'], 'INVALID') === false) {
                $psidGrouped[$generatedPsid][] = $idx;
            }
        }

        // 3. File-Level In-Cell & Multi-Row Duplicate Code Analysis per PSID
        $duplicateSourceRelationshipsCount = 0;

        foreach ($psidGrouped as $psid => $indices) {
            $seenVCodeIdsForPsid = [];
            foreach ($indices as $i) {
                $codesInRow = $rawRows[$i]['parsed_codes'];
                $uniqueCodesForThisRow = [];

                foreach ($codesInRow as $vc) {
                    $vId = (int)$vc['id'];
                    if (isset($seenVCodeIdsForPsid[$vId])) {
                        // Already seen this code for this PSID earlier in file
                        $duplicateSourceRelationshipsCount++;
                    } else {
                        $seenVCodeIdsForPsid[$vId] = true;
                        $uniqueCodesForThisRow[] = $vc;
                    }
                }

                // If all codes in this row were duplicates of earlier rows
                if (empty($uniqueCodesForThisRow) && !empty($codesInRow)) {
                    $firstIdx = $indices[0];
                    $firstRow = $rawRows[$firstIdx]['source_row'];
                    $rawRows[$i]['status'] = 'DUPLICATE SOURCE RELATIONSHIP';
                    $rawRows[$i]['reason'] = "Duplicate relationship for combination {$rawRows[$i]['canonical_key']} under PSID {$psid} (First seen in Excel Row {$firstRow})";
                }
            }
        }

        // 4. Gather PSIDs needing Database Lookup
        $psidsToQuery = [];
        foreach ($rawRows as $r) {
            if ($r['status'] === 'PENDING') {
                $psidsToQuery[] = $r['generated_psid'];
            }
        }
        $psidsToQuery = array_values(array_unique($psidsToQuery));

        // 5. Batch Search Existing Production Database (Query in chunks of 500)
        $dbChallansMap = []; // psid_string => ['id' => ..., 'psid' => ...]
        if (!empty($psidsToQuery)) {
            $chunks = array_chunk($psidsToQuery, 500);
            foreach ($chunks as $chunk) {
                $inClause = implode(',', array_fill(0, count($chunk), '?'));
                $sql = "SELECT `id`, `psid`, `violation_code_id` 
                        FROM `challans` 
                        WHERE `psid` IN ({$inClause})";
                $results = Database::query($sql, $chunk);
                foreach ($results as $res) {
                    $dbChallansMap[(string)$res['psid']] = $res;
                }
            }
        }

        // 6. Query Existing Junction Records for Matched Challans
        $matchedChallanIds = [];
        foreach ($dbChallansMap as $psid => $cRec) {
            $matchedChallanIds[] = (int)$cRec['id'];
        }

        $existingJunctionMap = []; // [challan_id => [violation_code_id1 => true, ...]]
        if (!empty($matchedChallanIds)) {
            $jChunks = array_chunk($matchedChallanIds, 500);
            foreach ($jChunks as $chunk) {
                $inClause = implode(',', array_fill(0, count($chunk), '?'));
                $jSql = "SELECT `challan_id`, `violation_code_id` 
                         FROM `challan_violation_codes` 
                         WHERE `challan_id` IN ({$inClause})";
                $jRows = Database::query($jSql, $chunk);
                foreach ($jRows as $jr) {
                    $cid = (int)$jr['challan_id'];
                    $vcid = (int)$jr['violation_code_id'];
                    $existingJunctionMap[$cid][$vcid] = true;
                }
            }
        }

        // 7. Categorize each Pending row against Production Database
        $totalSourceRows = count($rawRows);
        $uniquePsidsCount = count($psidGrouped);
        $matchedPsidsSet = [];
        $newRelationshipsCount = 0;
        $alreadyExistingCount = 0;
        $notFoundCount = 0;

        foreach ($rawRows as &$r) {
            if (strpos($r['status'], 'INVALID') !== false || $r['status'] === 'DUPLICATE SOURCE RELATIONSHIP') {
                continue;
            }

            $psid = $r['generated_psid'];
            if (!isset($dbChallansMap[$psid])) {
                $r['status'] = 'PSID NOT FOUND';
                $r['reason'] = "PSID {$psid} does not exist in production database. Importer will NEVER create new challans.";
                $notFoundCount++;
            } else {
                $dbRecord = $dbChallansMap[$psid];
                $challanId = (int)$dbRecord['id'];
                $r['challan_id'] = $challanId;
                $matchedPsidsSet[$psid] = true;

                $parsedCodes = $r['parsed_codes'];
                $newCodesInRow = [];
                $alreadyExistingCodesInRow = [];

                foreach ($parsedCodes as $vc) {
                    $vcId = (int)$vc['id'];
                    if (isset($existingJunctionMap[$challanId][$vcId])) {
                        $alreadyExistingCodesInRow[] = $vc['code'];
                    } else {
                        $newCodesInRow[] = $vc;
                    }
                }

                $r['new_codes'] = $newCodesInRow;
                $r['already_existing_codes'] = $alreadyExistingCodesInRow;

                if (!empty($newCodesInRow)) {
                    $r['status'] = 'NEW RELATIONSHIP';
                    $newCount = count($newCodesInRow);
                    $newRelationshipsCount += $newCount;
                    $r['reason'] = "Ready to attach {$newCount} violation code(s) (" . implode(', ', array_column($newCodesInRow, 'code')) . ") to single Challan/PSID {$psid}";
                } else {
                    $r['status'] = 'ALREADY EXISTS';
                    $alreadyExistingCount++;
                    $r['reason'] = "Challan (PSID {$psid}) already assigned violation code(s) (" . implode(', ', $alreadyExistingCodesInRow) . ")";
                }
            }
        }
        unset($r);

        // Pre-import database counts for safety verification
        $preImportChallanCount = (int)Database::fetchOne("SELECT COUNT(*) AS cnt FROM `challans`")['cnt'];
        $preImportPsidCount = (int)Database::fetchOne("SELECT COUNT(DISTINCT `psid`) AS cnt FROM `challans`")['cnt'];

        return [
            'summary' => [
                'total_source_rows' => $totalSourceRows,
                'unique_psids' => $uniquePsidsCount,
                'single_violation_rows' => $singleCodeRowsCount,
                'multi_violation_rows' => $multiCodeRowsCount,
                'matched_psids' => count($matchedPsidsSet),
                'new_relationships' => $newRelationshipsCount,
                'already_existing' => $alreadyExistingCount,
                'psids_not_found' => $notFoundCount,
                'duplicate_source_relationships' => $duplicateSourceRelationshipsCount,
                'invalid_format_rows' => $invalidFormatCount,
                'invalid_violation_codes' => $invalidCodesCount,
                'invalid_rows' => $invalidRowsCount,
                'pre_import_challan_count' => $preImportChallanCount,
                'pre_import_psid_count' => $preImportPsidCount,
            ],
            'rows' => $rawRows,
        ];
    }

    /**
     * Parses and normalizes single or delimited multi-violation code strings (e.g. "6", "4+2", " 2 + 4 ", "6+12+19").
     * Guarantees canonical numerical ordering (4+2 and 2+4 resolve to [2, 4] with canonical key "2+4").
     */
    public function parseDelimitedViolationCodes(string $rawInput, array $masterVCodeMap): array
    {
        $input = trim($rawInput);
        if ($input === '') {
            return [
                'status' => 'EMPTY',
                'raw_input' => $rawInput,
                'canonical_key' => '',
                'extracted_codes' => [],
                'error_reason' => 'Violation code is empty',
            ];
        }

        // Check for malformed syntax (e.g. "+2", "4+", "4++2", "4+abc", "++++")
        if (!preg_match('/^[0-9\s\+]+$/', $input) || preg_match('/^\+|\+$|\+{2,}/', $input)) {
            return [
                'status' => 'INVALID_FORMAT',
                'raw_input' => $rawInput,
                'canonical_key' => '',
                'extracted_codes' => [],
                'error_reason' => "Invalid violation code format '{$rawInput}'",
            ];
        }

        $tokens = array_map('trim', explode('+', $input));
        $tokens = array_filter($tokens, fn($t) => $t !== '');

        if (empty($tokens)) {
            return [
                'status' => 'INVALID_FORMAT',
                'raw_input' => $rawInput,
                'canonical_key' => '',
                'extracted_codes' => [],
                'error_reason' => "Invalid violation code format '{$rawInput}'",
            ];
        }

        $codesMap = [];
        foreach ($tokens as $t) {
            if (!ctype_digit($t) && !is_numeric($t)) {
                return [
                    'status' => 'INVALID_FORMAT',
                    'raw_input' => $rawInput,
                    'canonical_key' => '',
                    'extracted_codes' => [],
                    'error_reason' => "Violation code token '{$t}' is non-numeric",
                ];
            }

            $codeInt = (int)$t;
            if (!isset($masterVCodeMap[$codeInt])) {
                return [
                    'status' => 'INVALID_CODE',
                    'raw_input' => $rawInput,
                    'canonical_key' => '',
                    'extracted_codes' => [],
                    'error_reason' => "Violation Code '{$codeInt}' does not exist in master table",
                ];
            }

            $vRec = $masterVCodeMap[$codeInt];
            $vId = (int)$vRec['id'];
            $codesMap[$vId] = [
                'id' => $vId,
                'code' => (int)$vRec['code'],
                'name' => $vRec['name'],
            ];
        }

        // Sort extracted codes canonically by numeric violation code number
        $extractedCodes = array_values($codesMap);
        usort($extractedCodes, fn($a, $b) => $a['code'] <=> $b['code']);

        $codeNums = array_column($extractedCodes, 'code');
        $canonicalKey = implode('+', $codeNums);

        return [
            'status' => 'OK',
            'raw_input' => $rawInput,
            'canonical_key' => $canonicalKey,
            'extracted_codes' => $extractedCodes,
            'error_reason' => '',
        ];
    }

    /**
     * Commits valid violation code mapping updates in a transaction.
     * Attach violation codes to junction table.
     * NEVER inserts new challan records!
     */
    public function commitMapping(array $previewData, string $originalFileName, ?int $userId, array $forceApplyConflictPsids = []): array
    {
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $rows = $previewData['rows'] ?? [];

        // Pre-commit reconciliation check
        $beforeChallanCount = (int)Database::fetchOne("SELECT COUNT(*) AS cnt FROM `challans`")['cnt'];
        $beforePsidCount = (int)Database::fetchOne("SELECT COUNT(DISTINCT `psid`) AS cnt FROM `challans`")['cnt'];

        Database::beginTransaction();

        try {
            $insertedCount = 0;
            $skippedCount = 0;
            $failedCount = 0;
            $batchErrorLogs = [];

            // Statement for inserting into junction table
            $insertJunctionStmt = Database::getInstance()->prepare(
                "INSERT IGNORE INTO `challan_violation_codes` (`challan_id`, `violation_code_id`) 
                 VALUES (:challan_id, :vcode_id)"
            );

            // Optional statement to keep primary single-field set if currently NULL
            $updateChallanSingleStmt = Database::getInstance()->prepare(
                "UPDATE `challans` 
                 SET `violation_code_id` = :vcode_id, `updated_at` = NOW() 
                 WHERE `id` = :challan_id AND `violation_code_id` IS NULL"
            );

            foreach ($rows as $r) {
                $status = $r['status'];
                $psid = $r['generated_psid'];
                $challanId = $r['challan_id'];
                $newCodes = $r['new_codes'] ?? [];

                if ($status === 'NEW RELATIONSHIP' && $challanId && !empty($newCodes)) {
                    foreach ($newCodes as $vc) {
                        $vcodeId = (int)$vc['id'];
                        $insertJunctionStmt->execute([
                            ':challan_id' => $challanId,
                            ':vcode_id' => $vcodeId,
                        ]);
                        if ($insertJunctionStmt->rowCount() > 0) {
                            $insertedCount++;
                        } else {
                            $skippedCount++;
                        }

                        // Keep legacy single-code field synced if NULL
                        $updateChallanSingleStmt->execute([
                            ':challan_id' => $challanId,
                            ':vcode_id' => $vcodeId,
                        ]);
                    }
                } elseif ($status === 'ALREADY EXISTS' || $status === 'DUPLICATE SOURCE RELATIONSHIP') {
                    $skippedCount++;
                } else {
                    $failedCount++;
                    $batchErrorLogs[] = [
                        'row' => $r['source_row'],
                        'psid' => $psid,
                        'code' => $r['violation_code_raw'],
                        'status' => $status,
                        'reason' => $r['reason'],
                    ];
                }
            }

            // Create Import Batch Record
            $fileHash = md5('VMAP_' . $originalFileName . microtime());
            $batchId = ImportBatch::create([
                'file_name' => $originalFileName,
                'file_hash' => $fileHash,
                'import_type' => 'CURRENT',
                'period_start' => date('Y-m-d'),
                'period_end' => date('Y-m-d'),
                'uploaded_by' => $userId,
                'records_found' => count($rows),
                'records_imported' => $insertedCount,
                'records_skipped' => $skippedCount,
                'records_failed' => $failedCount,
                'status' => 'COMPLETED',
                'error_log' => $batchErrorLogs,
            ]);

            // Audit log recording exact changes
            AuditService::log(
                $userId,
                'VIOLATION_CODE_MAPPING_IMPORT',
                'import_batches',
                (string)$batchId,
                [
                    'file_name' => $originalFileName,
                    'total_source_rows' => count($rows),
                    'relationships_created' => $insertedCount,
                    'records_skipped' => $skippedCount,
                    'records_failed' => $failedCount,
                ]
            );

            Database::commit();
        } catch (Exception $e) {
            Database::rollBack();
            throw new Exception("Transaction Failed: " . $e->getMessage());
        }

        // Post-commit reconciliation check: Challan count and PSID count MUST be identical
        $afterChallanCount = (int)Database::fetchOne("SELECT COUNT(*) AS cnt FROM `challans`")['cnt'];
        $afterPsidCount = (int)Database::fetchOne("SELECT COUNT(DISTINCT `psid`) AS cnt FROM `challans`")['cnt'];

        if ($beforeChallanCount !== $afterChallanCount || $beforePsidCount !== $afterPsidCount) {
            throw new Exception("DATA INTEGRITY CRITICAL ERROR: Challan record counts changed after mapping! Before: {$beforeChallanCount}, After: {$afterChallanCount}");
        }

        return [
            'batch_id' => $batchId,
            'inserted_count' => $insertedCount,
            'skipped_count' => $skippedCount,
            'failed_count' => $failedCount,
            'before_count' => $beforeChallanCount,
            'after_count' => $afterChallanCount,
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

    /**
     * Cleans string parts to prevent exponent conversion or decimal loss.
     */
    private function cleanStringPart(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_float($value) || is_int($value)) {
            return sprintf('%.0f', $value);
        }
        $str = trim((string)$value);
        if ($str === '') {
            return '';
        }
        if (is_numeric($str) && (strpos($str, 'e') !== false || strpos($str, 'E') !== false)) {
            return sprintf('%.0f', (float)$str);
        }
        if (preg_match('/^(\d+)\.0+$/', $str, $m)) {
            return $m[1];
        }
        return $str;
    }
}
