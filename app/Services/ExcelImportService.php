<?php
// app/Services/ExcelImportService.php

namespace App\Services;

use App\Models\ImportBatch;
use App\Models\Officer;
use App\Models\Sector;
use App\Repositories\ChallanRepository;
use App\Core\Database;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Exception;
use DateTime;

class ExcelImportService
{
    private ChallanRepository $challanRepo;

    public function __construct()
    {
        $this->challanRepo = new ChallanRepository();
    }

    private array $headerAliases = [
        'psid'          => ['psid', 'challanpsid', 'psidnumber', 'psidno', 'id'],
        'fine_amount'   => ['payableamount', 'payable_amount', 'fineamount', 'fine', 'amount', 'penalty', 'finepkr'],
        'violator_name' => ['violatorname', 'violator_name', 'violator', 'drivername', 'offendername', 'personname', 'offender'],
        'vehicle_type'  => ['vehicletype', 'vehicle_type', 'type', 'category', 'vehiclocategory', 'vehicle'],
        'challan_date'  => ['challandate', 'date', 'issuedate', 'offensedate', 'dateofoffense'],
        'sector_name'   => ['sectorname', 'sector', 'location', 'dutysector', 'trafficsector', 'sectorcode'],
        'officer_name'  => ['wardenname', 'officername', 'warden', 'officer', 'badgenumber', 'badge_number', 'beltno', 'issuedby'],
    ];

    public function normalizePsid($raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $str = trim((string)$raw);
        if ($str === '') {
            return null;
        }
        return $str;
    }

    public function normalizeSectorName(string $raw): string
    {
        $trimmed = trim($raw);
        // Remove trailing "Faisalabad" city suffix if present as a suffix (e.g. "Abdullah Pur Faisalabad" -> "Abdullah Pur")
        $normalized = preg_replace('/\s+Faisalabad$/i', '', $trimmed);
        return trim($normalized);
    }

    public function parseAndValidate(string $filePath, string $importType = 'CURRENT', ?string $periodStart = null, ?string $periodEnd = null): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: {$filePath}");
        }

        $fileHash = hash_file('sha256', $filePath);

        // Load Spreadsheet (Supports CSV, XLSX, XLS)
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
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
        $allSpreadsheetRows = array_values($worksheet->toArray(null, true, true, true));

        if (count($allSpreadsheetRows) < 3) {
            throw new Exception("Spreadsheet is empty or missing data rows (Headers are expected on Row 3).");
        }

        // 1. Identify Header Column Mapping from Row 3 (Row 1 & Row 2 ignored)
        $rawHeaders = $allSpreadsheetRows[2]; // Index 2 is Row 3
        $dataRows = array_slice($allSpreadsheetRows, 3); // Index 3+ are data rows (Row 4 onwards)

        if (empty($dataRows)) {
            throw new Exception("Spreadsheet contains headers on Row 3 but has no data rows below it.");
        }

        $colMap = $this->mapHeaders($rawHeaders);

        $missingHeaders = [];
        if (!isset($colMap['psid']))          $missingHeaders[] = 'PSID';
        if (!isset($colMap['fine_amount']))   $missingHeaders[] = 'Payable Amount';
        if (!isset($colMap['violator_name'])) $missingHeaders[] = 'Violator Name';
        if (!isset($colMap['vehicle_type']))  $missingHeaders[] = 'Vehicle Type';
        if (!isset($colMap['challan_date']))  $missingHeaders[] = 'Challan Date';
        if (!isset($colMap['sector_name']))   $missingHeaders[] = 'Sector';
        if (!isset($colMap['officer_name']))  $missingHeaders[] = 'Warden Name';

        if (!empty($missingHeaders)) {
            throw new Exception("Import cannot continue. Missing required 7 business column(s) on Row 3: " . implode(', ', $missingHeaders));
        }

        // 2. Pre-fetch Officers & Sectors Master Tables
        $allOfficers = Officer::all();
        $allSectors = Sector::all();

        $officerMap = [];
        foreach ($allOfficers as $off) {
            $officerMap[strtolower(trim($off['badge_number']))] = $off;
            $officerMap[strtolower(preg_replace('/\s+/', ' ', trim($off['officer_name'])))] = $off;
        }

        $sectorMap = [];
        foreach ($allSectors as $sec) {
            $sectorMap[strtolower(trim($sec['sector_code']))] = $sec;
            $sectorMap[strtolower(trim($sec['sector_name']))] = $sec;
        }

        // 3. Validate Row by Row (Data starts on Row 4)
        $parsedRows = [];
        $invalidSectorCount = 0;
        $unmatchedOfficerCount = 0;
        $newOfficerCount = 0;
        $invalidDateCount = 0;

        foreach ($dataRows as $idx => $row) {
            $rowNum = $idx + 4; // Row 4, Row 5...
            $psidRaw = $row[$colMap['psid']] ?? null;
            $fineRaw = $row[$colMap['fine_amount']] ?? null;
            $violatorRaw = trim((string)($row[$colMap['violator_name']] ?? ''));
            $vehicleTypeRaw = trim((string)($row[$colMap['vehicle_type']] ?? ''));
            $cDateRaw = $row[$colMap['challan_date']] ?? null;
            $sectorRaw = (string)($row[$colMap['sector_name']] ?? '');
            $officerRaw = trim((string)($row[$colMap['officer_name']] ?? ''));

            // Skip completely empty rows
            if ($psidRaw === null && empty($cDateRaw) && $officerRaw === '' && $sectorRaw === '' && $fineRaw === null) {
                continue;
            }

            $errors = [];
            $status = 'valid';

            // 1. Validate PSID
            $psid = $this->normalizePsid($psidRaw);
            if ($psid === null) {
                $errors[] = "Missing required field: PSID";
                $status = 'invalid';
            }

            // 2. Validate Challan Date & Date Range Period
            $challanDate = $this->parseDate($cDateRaw);
            if (!$challanDate) {
                $errors[] = "Invalid Challan Date: '{$cDateRaw}'";
                $status = 'invalid';
                $invalidDateCount++;
            } elseif ($importType === 'HISTORICAL' && !empty($periodStart) && !empty($periodEnd)) {
                if ($challanDate < $periodStart || $challanDate > $periodEnd) {
                    $errors[] = "Out-of-Period Date — Challan date ({$challanDate}) is outside the selected import period ({$periodStart} to {$periodEnd})";
                    $status = 'invalid';
                    $invalidDateCount++;
                }
            }

            // 3. Validate Warden / Officer Name (Auto-create mismatched officers with belt#)
            $officerId = null;
            $isNewOfficer = false;
            if ($officerRaw === '') {
                $errors[] = "Warden Name is missing";
                $status = 'invalid';
                $unmatchedOfficerCount++;
            } else {
                $normalizedOffName = strtolower(preg_replace('/\s+/', ' ', trim($officerRaw)));
                $matchedOfficer = $officerMap[$normalizedOffName] ?? null;
                if ($matchedOfficer) {
                    $officerId = (int)$matchedOfficer['id'];
                } else {
                    // Mismatched / New officer will be added to officer master & assigned belt#
                    $isNewOfficer = true;
                    $newOfficerCount++;
                }
            }

            // 4. Validate Sector Name (Strict Official Master Enforcement — Never Create Sector)
            $sectorId = null;
            if (trim($sectorRaw) === '') {
                $errors[] = "Sector Name is missing";
                $status = 'invalid';
                $invalidSectorCount++;
            } else {
                $normalizedSector = $this->normalizeSectorName($sectorRaw);
                $key = strtolower($normalizedSector);
                if ($key === 'civil lines') $key = 'civil line';
                if ($key === 'samanabad') $key = 'saman abad';

                $matchedSector = $sectorMap[$key] ?? null;
                if ($matchedSector) {
                    $sectorId = (int)$matchedSector['id'];
                } else {
                    $errors[] = "Invalid Sector — Sector '{$sectorRaw}' does not exist in official Circle/Sector master";
                    $status = 'invalid';
                    $invalidSectorCount++;
                }
            }

            // 5. Validate Violator Name
            $violatorName = $violatorRaw !== '' ? $violatorRaw : 'N/A';

            // 6. Validate Vehicle Type
            $vehicleType = $vehicleTypeRaw !== '' ? $vehicleTypeRaw : 'Motorcycle';

            // 7. Validate Fine / Payable Amount
            $fineAmount = $this->parseFineAmount($fineRaw);
            if ($fineAmount === null) {
                $errors[] = "Invalid Payable Amount: '{$fineRaw}'";
                $status = 'invalid';
            }

            $parsedRows[] = [
                'row_number' => $rowNum,
                'psid' => $psid,
                'psid_raw' => $psidRaw,
                'challan_date' => $challanDate,
                'challan_date_raw' => $cDateRaw,
                'officer_raw' => $officerRaw,
                'officer_id' => $officerId,
                'is_new_officer' => $isNewOfficer,
                'sector_raw' => $sectorRaw,
                'sector_id' => $sectorId,
                'violator_name' => $violatorName,
                'vehicle_type' => $vehicleType,
                'fine_amount' => $fineAmount ?? 0.00,
                'status' => $status,
                'errors' => $errors,
            ];
        }

        // 4. Pre-fetch existing database records for incoming PSIDs
        $validPsids = array_values(array_filter(array_column($parsedRows, 'psid'), fn($p) => $p !== null));
        $existingDbPsids = [];

        if (!empty($validPsids)) {
            $chunks = array_chunk(array_unique($validPsids), 500);
            foreach ($chunks as $chunk) {
                $inClause = implode(',', array_fill(0, count($chunk), '?'));
                $sql = "SELECT c.psid, c.challan_date, c.officer_id, c.sector_id, c.violator_name, c.vehicle_type, c.fine_amount, 
                               o.officer_name, s.sector_name 
                        FROM `challans` c 
                        LEFT JOIN `officers` o ON c.officer_id = o.id 
                        LEFT JOIN `sectors` s ON c.sector_id = s.id 
                        WHERE c.`psid` IN ({$inClause})";
                $dbRecords = Database::query($sql, $chunk);
                foreach ($dbRecords as $rec) {
                    $existingDbPsids[$rec['psid']] = $rec;
                }
            }
        }

        // 5. PSID Deduplication Checking Pass (In-File and In-Database)
        $validCount = 0;
        $duplicateCount = 0;
        $conflictCount = 0;
        $errorCount = 0;
        $totalAmount = 0.00;
        $seenInFilePsids = [];

        foreach ($parsedRows as &$pRow) {
            if ($pRow['status'] === 'invalid') {
                $errorCount++;
                continue;
            }

            $psid = $pRow['psid'];

            // Check 1: In-file duplicate check
            if (isset($seenInFilePsids[$psid])) {
                $pRow['status'] = 'duplicate';
                $pRow['errors'][] = "Duplicate — PSID repeated within uploaded file";
                $duplicateCount++;
                continue;
            }

            // Check 2: Database existing PSID check
            if (isset($existingDbPsids[$psid])) {
                $dbRec = $existingDbPsids[$psid];

                // Compare other 6 fields
                $dateMatch = ($dbRec['challan_date'] === $pRow['challan_date']);
                $offMatch = ($dbRec['officer_id'] == $pRow['officer_id'] || strtolower(trim($dbRec['officer_name'] ?? '')) === strtolower(trim($pRow['officer_raw'])));
                $secMatch = ($dbRec['sector_id'] == $pRow['sector_id'] || strtolower(trim($dbRec['sector_name'] ?? '')) === strtolower(trim($pRow['sector_raw'])));
                $vehMatch = (strtolower(trim($dbRec['vehicle_type'])) === strtolower(trim($pRow['vehicle_type'])));
                $fineMatch = (abs((float)$dbRec['fine_amount'] - (float)$pRow['fine_amount']) < 0.01);
                $violatorMatch = (strtolower(trim($dbRec['violator_name'])) === strtolower(trim($pRow['violator_name'])));

                if ($dateMatch && $offMatch && $secMatch && $vehMatch && $fineMatch && $violatorMatch) {
                    $pRow['status'] = 'duplicate';
                    $pRow['errors'][] = "Duplicate — PSID already exists in database";
                    $duplicateCount++;
                } else {
                    $pRow['status'] = 'conflict';
                    $pRow['errors'][] = "PSID Conflict — Existing record differs (Date: {$dbRec['challan_date']}, Warden: " . ($dbRec['officer_name'] ?? 'N/A') . ", Sector: " . ($dbRec['sector_name'] ?? 'N/A') . ", Fine: PKR {$dbRec['fine_amount']})";
                    $conflictCount++;
                }
                continue;
            }

            // Valid new PSID
            $seenInFilePsids[$psid] = true;
            $validCount++;
            $totalAmount += (float)$pRow['fine_amount'];
        }
        unset($pRow);

        $existingFileBatch = ImportBatch::findByHash($fileHash);

        return [
            'file_hash' => $fileHash,
            'import_type' => $importType,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'file_hash_duplicate' => !empty($existingFileBatch),
            'existing_batch' => $existingFileBatch,
            'total_rows' => count($parsedRows),
            'valid_count' => $validCount,
            'duplicate_count' => $duplicateCount,
            'conflict_count' => $conflictCount,
            'invalid_sector_count' => $invalidSectorCount,
            'unmatched_officer_count' => $unmatchedOfficerCount,
            'new_officer_count' => $newOfficerCount,
            'invalid_date_count' => $invalidDateCount,
            'error_count' => $errorCount,
            'total_amount' => $totalAmount,
            'rows' => $parsedRows,
        ];
    }

    public function commitImport(array $previewData, string $originalFilename, ?int $userId = null): array
    {
        // Security Protection: Block system/anonymous or unauthenticated data insertion
        if ($userId === null || $userId <= 0) {
            throw new Exception("Security Protection: Data insertion or alteration by system/anonymous user is strictly prohibited. A valid authenticated user is required.");
        }

        $importType = $previewData['import_type'] ?? 'CURRENT';
        $periodStart = $previewData['period_start'] ?? null;
        $periodEnd = $previewData['period_end'] ?? null;

        $rows = $previewData['rows'] ?? [];
        $validRows = array_filter($rows, fn($r) => $r['status'] === 'valid');

        if (empty($validRows)) {
            throw new Exception("No new valid records found to commit. Duplicate or invalid records were automatically skipped.");
        }

        Database::beginTransaction();

        try {
            $officerCache = [];

            foreach ($validRows as &$row) {
                // Officer resolution (Auto-create mismatched officer & assign belt#)
                if (!$row['officer_id']) {
                    $offName = trim((string)($row['officer_raw'] ?? ''));
                    if ($offName === '') {
                        throw new Exception("Row #{$row['row_number']} is missing Warden Name.");
                    }

                    if (!isset($officerCache[strtolower($offName)])) {
                        $existing = Officer::findByBadgeOrName($offName);
                        if ($existing) {
                            $officerId = (int)$existing['id'];
                        } else {
                            // Auto-create officer master record and generate belt#
                            $beltNo = Officer::generateUniqueBadgeNumber($offName);
                            $officerId = Officer::create([
                                'officer_name' => $offName,
                                'badge_number' => $beltNo,
                                'designation' => 'Traffic Warden',
                                'current_sector_id' => ($importType === 'CURRENT' ? ($row['sector_id'] ?? null) : null),
                                'status' => 'ACTIVE'
                            ]);
                        }
                        $officerCache[strtolower($offName)] = $officerId;
                    }
                    $row['officer_id'] = $officerCache[strtolower($offName)];
                }

                // Sector resolution (Strict Official Master Enforcement — No Auto-Creation)
                if (empty($row['sector_id'])) {
                    throw new Exception("Row #{$row['row_number']} has an unassigned or invalid sector ('{$row['sector_raw']}'). Automatic sector creation is disabled.");
                }
            }
            unset($row);

            // Save Batch record with import_type, period_start, period_end
            $batchId = ImportBatch::create([
                'file_name' => basename($originalFilename),
                'file_hash' => $previewData['file_hash'],
                'import_type' => $importType,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'uploaded_by' => $userId,
                'records_found' => $previewData['total_rows'],
                'records_imported' => 0,
                'records_skipped' => 0,
                'records_failed' => ($previewData['error_count'] ?? 0) + ($previewData['conflict_count'] ?? 0),
                'status' => 'PENDING'
            ]);

            // Insert 7-field challan records with valid batch_id (Preserving historical sector on challan!)
            $stats = $this->challanRepo->insertBatch($validRows, $batchId);

            // Update Batch record with final insertion stats
            $skippedCount = ($previewData['duplicate_count'] ?? 0) + ($previewData['conflict_count'] ?? 0) + ($previewData['error_count'] ?? 0) + ($stats['skipped'] ?? 0);
            ImportBatch::create([
                'file_name' => basename($originalFilename),
                'file_hash' => $previewData['file_hash'],
                'import_type' => $importType,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'uploaded_by' => $userId,
                'records_found' => $previewData['total_rows'],
                'records_imported' => $stats['inserted'],
                'records_skipped' => $skippedCount,
                'records_failed' => ($previewData['error_count'] ?? 0) + ($previewData['conflict_count'] ?? 0),
                'status' => 'COMPLETED'
            ]);

            Database::commit();

            AuditService::log('EXCEL_IMPORT', 'ImportBatch', (string)$batchId, "Imported {$importType} file {$originalFilename}: {$stats['inserted']} challan records inserted into database, {$skippedCount} skipped. Current officer postings left untouched.");

            return [
                'batch_id' => $batchId,
                'import_type' => $importType,
                'inserted_count' => $stats['inserted'],
                'duplicate_count' => ($previewData['duplicate_count'] ?? 0) + ($stats['skipped'] ?? 0),
                'conflict_count' => $previewData['conflict_count'] ?? 0,
                'total_committed' => count($validRows),
                'total_amount' => $previewData['total_amount'] ?? 0.00,
            ];
        } catch (Exception $e) {
            Database::rollBack();
            throw $e;
        }
    }

    private function mapHeaders(array $rawHeaders): array
    {
        $colMap = [];
        foreach ($rawHeaders as $colKey => $headerName) {
            if (empty($headerName)) continue;

            $normalized = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string)$headerName));

            foreach ($this->headerAliases as $field => $aliases) {
                if (!isset($colMap[$field])) {
                    foreach ($aliases as $alias) {
                        if ($normalized === strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $alias))) {
                            $colMap[$field] = $colKey;
                            break;
                        }
                    }
                }
            }
        }
        return $colMap;
    }

    public function parseDate($dateVal): ?string
    {
        if (empty($dateVal)) {
            return null;
        }

        // Handle Excel Numeric Serial Date (e.g. 46268)
        if (is_numeric($dateVal) && $dateVal > 0) {
            try {
                $dateTime = ExcelDate::excelToDateTimeObject($dateVal);
                return $dateTime->format('Y-m-d');
            } catch (Exception $e) {
                return null;
            }
        }

        $str = trim((string)$dateVal);

        // Support DD-MM-YYYY or DD/MM/YYYY (e.g. 03-09-2026 or 03/09/2026)
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})(?:\s+.*)?$/', $str, $matches)) {
            $day = (int)$matches[1];
            $month = (int)$matches[2];
            $year = (int)$matches[3];

            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        // Support YYYY-MM-DD or YYYY/MM/DD (e.g. 2026-09-03)
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})(?:\s+.*)?$/', $str, $matches)) {
            $year = (int)$matches[1];
            $month = (int)$matches[2];
            $day = (int)$matches[3];

            if (checkdate($month, $day, $year)) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }
        }

        // Fallback strtotime
        $time = strtotime($str);
        if ($time !== false && $time > 0) {
            return date('Y-m-d', $time);
        }

        return null;
    }

    private function parseFineAmount($fineVal): ?float
    {
        if ($fineVal === null || trim((string)$fineVal) === '') {
            return null;
        }

        $str = trim((string)$fineVal);
        // Retain digits, decimal point, and negative sign
        $clean = preg_replace('/[^0-9\.\-]/', '', $str);
        if (is_numeric($clean)) {
            $val = (float)$clean;
            if ($val > 0) {
                return $val;
            }
        }

        return null;
    }

    private function detectCsvDelimiter(string $filePath): string
    {
        $handle = fopen($filePath, 'r');
        $firstLine = fgets($handle);
        fclose($handle);

        if (!$firstLine) return ',';

        $delimiters = [',' => 0, ';' => 0, "\t" => 0, '|' => 0];
        foreach ($delimiters as $delim => &$count) {
            $count = substr_count($firstLine, $delim);
        }

        arsort($delimiters);
        return array_key_first($delimiters);
    }
}
