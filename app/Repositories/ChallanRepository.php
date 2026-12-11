<?php
// app/Repositories/ChallanRepository.php

namespace App\Repositories;

use App\Core\Database;

class ChallanRepository
{
    public function insertBatch(array $records, int $batchId): array
    {
        if (empty($records)) {
            return ['inserted' => 0, 'skipped' => 0];
        }

        $sql = "INSERT IGNORE INTO `challans` 
                (`psid`, `challan_date`, `officer_id`, `sector_id`, `violator_name`, `vehicle_type`, `fine_amount`, `import_batch_id`) 
                VALUES 
                (:psid, :challan_date, :officer_id, :sector_id, :violator_name, :vehicle_type, :fine_amount, :batch_id)";

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare($sql);

        $inserted = 0;
        $skipped = 0;
        foreach ($records as $row) {
            $stmt->execute([
                ':psid' => $row['psid'],
                ':challan_date' => $row['challan_date'],
                ':officer_id' => $row['officer_id'],
                ':sector_id' => $row['sector_id'],
                ':violator_name' => $row['violator_name'] ?? '',
                ':vehicle_type' => $row['vehicle_type'] ?? 'Motorcycle',
                ':fine_amount' => $row['fine_amount'] ?? 0.00,
                ':batch_id' => $batchId,
            ]);
            if ($stmt->rowCount() > 0) {
                $inserted++;
            } else {
                $skipped++;
            }
        }

        if ($inserted > 0) {
            $this->syncSummariesForBatch($batchId);
        }

        return ['inserted' => $inserted, 'skipped' => $skipped];
    }

    public function syncSummariesForBatch(int $batchId): void
    {
        $pdo = Database::getInstance();

        // 1. Sync daily_sector_summaries
        $pdo->exec("INSERT INTO `daily_sector_summaries` (`challan_date`, `sector_id`, `challan_count`, `total_fine`)
                    SELECT `challan_date`, `sector_id`, COUNT(*), COALESCE(SUM(`fine_amount`), 0.00)
                    FROM `challans`
                    WHERE `import_batch_id` = {$batchId}
                    GROUP BY `challan_date`, `sector_id`
                    ON DUPLICATE KEY UPDATE 
                        `challan_count` = `challan_count` + VALUES(`challan_count`), 
                        `total_fine` = `total_fine` + VALUES(`total_fine`)");

        // 2. Sync daily_officer_summaries
        $pdo->exec("INSERT INTO `daily_officer_summaries` (`challan_date`, `officer_id`, `sector_id`, `challan_count`, `total_fine`)
                    SELECT `challan_date`, `officer_id`, `sector_id`, COUNT(*), COALESCE(SUM(`fine_amount`), 0.00)
                    FROM `challans`
                    WHERE `import_batch_id` = {$batchId}
                    GROUP BY `challan_date`, `officer_id`, `sector_id`
                    ON DUPLICATE KEY UPDATE 
                        `challan_count` = `challan_count` + VALUES(`challan_count`), 
                        `total_fine` = `total_fine` + VALUES(`total_fine`)");

        // 3. Sync daily_vehicle_summaries
        $pdo->exec("INSERT INTO `daily_vehicle_summaries` (`challan_date`, `sector_id`, `vehicle_type`, `challan_count`, `total_fine`)
                    SELECT `challan_date`, `sector_id`, `vehicle_type`, COUNT(*), COALESCE(SUM(`fine_amount`), 0.00)
                    FROM `challans`
                    WHERE `import_batch_id` = {$batchId}
                    GROUP BY `challan_date`, `sector_id`, `vehicle_type`
                    ON DUPLICATE KEY UPDATE 
                        `challan_count` = `challan_count` + VALUES(`challan_count`), 
                        `total_fine` = `total_fine` + VALUES(`total_fine`)");
    }

    public function getFilteredList(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = "c.challan_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "c.challan_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['officer_id'])) {
            $where[] = "c.officer_id = :officer_id";
            $params[':officer_id'] = (int)$filters['officer_id'];
        }
        if (!empty($filters['sector_id'])) {
            $where[] = "c.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        }
        if (!empty($filters['circle_id'])) {
            $where[] = "s.circle_id = :circle_id";
            $params[':circle_id'] = (int)$filters['circle_id'];
        }
        if (!empty($filters['vehicle_type'])) {
            $where[] = "c.vehicle_type = :vehicle_type";
            $params[':vehicle_type'] = $filters['vehicle_type'];
        }
        if (!empty($filters['violation_status'])) {
            $vStatus = $filters['violation_status'];
            if ($vStatus === 'unassigned') {
                $where[] = "NOT EXISTS (SELECT 1 FROM `challan_violation_codes` cvc WHERE cvc.`challan_id` = c.`id`) AND c.`violation_code_id` IS NULL";
            } elseif ($vStatus === 'assigned') {
                $where[] = "(EXISTS (SELECT 1 FROM `challan_violation_codes` cvc WHERE cvc.`challan_id` = c.`id`) OR c.`violation_code_id` IS NOT NULL)";
            }
        }
        if (!empty($filters['search'])) {
            $sVal = trim((string)$filters['search']);
            if (is_numeric($sVal)) {
                // Exact numeric match search (PSID or Badge)
                $where[] = "(c.psid = :s_psid OR c.officer_id IN (SELECT id FROM officers WHERE badge_number = :s_badge))";
                $params[':s_psid'] = $sVal;
                $params[':s_badge'] = $sVal;
            } else {
                $where[] = "(c.psid LIKE :s1 OR c.violator_name LIKE :s2 OR o.officer_name LIKE :s3 OR o.badge_number LIKE :s4 OR s.sector_name LIKE :s5 OR c.vehicle_type LIKE :s6)";
                $sWild = '%' . $sVal . '%';
                $params[':s1'] = $sWild;
                $params[':s2'] = $sWild;
                $params[':s3'] = $sWild;
                $params[':s4'] = $sWild;
                $params[':s5'] = $sWild;
                $params[':s6'] = $sWild;
            }
        }

        $whereClause = implode(' AND ', $where);

        // Dynamic Sorting logic (Default: Sector Name A-Z, then Officer Name A-Z)
        $sortBy = $filters['sort_by'] ?? 'sector_officer_asc';
        switch ($sortBy) {
            case 'officer_asc':
                $orderBy = "o.officer_name ASC, c.challan_date DESC, c.id DESC";
                break;
            case 'officer_desc':
                $orderBy = "o.officer_name DESC, c.challan_date DESC, c.id DESC";
                break;
            case 'date_desc':
                $orderBy = "c.challan_date DESC, c.id DESC";
                break;
            case 'date_asc':
                $orderBy = "c.challan_date ASC, c.id ASC";
                break;
            case 'fine_desc':
                $orderBy = "c.fine_amount DESC, c.id DESC";
                break;
            case 'fine_asc':
                $orderBy = "c.fine_amount ASC, c.id ASC";
                break;
            case 'id_desc':
                $orderBy = "c.id DESC";
                break;
            case 'sector_officer_asc':
            default:
                $orderBy = "s.sector_name ASC, o.officer_name ASC, c.challan_date DESC, c.id DESC";
                break;
        }

        $limitClause = "";
        if ($limit > 0) {
            $limitClause = " LIMIT {$limit} OFFSET {$offset}";
        } elseif ($limit <= 0) {
            // Unpaginated / batch export mode with safety ceiling
            $limitClause = " LIMIT 15000";
        }

        $sql = "SELECT c.id, c.psid, c.challan_date, c.violator_name, c.vehicle_type, c.fine_amount, c.created_at, 
                       o.officer_name, o.badge_number, s.sector_name, s.sector_code
                FROM `challans` c 
                JOIN `officers` o ON c.officer_id = o.id 
                JOIN `sectors` s ON c.sector_id = s.id 
                WHERE {$whereClause} 
                ORDER BY {$orderBy}" . $limitClause;

        $rows = Database::query($sql, $params);
        if (empty($rows)) {
            return [];
        }

        $challanIds = array_column($rows, 'id');
        $vcodeMap = \App\Models\ChallanViolationCode::getByChallanIds($challanIds);

        foreach ($rows as &$r) {
            $cid = (int)$r['id'];
            $vcodes = $vcodeMap[$cid] ?? [];
            $r['violation_codes'] = $vcodes;

            if (!empty($vcodes)) {
                $codeNums = array_column($vcodes, 'violation_code_number');
                $codeNames = array_column($vcodes, 'violation_code_name');
                $r['violation_code_number'] = implode(', ', $codeNums);
                $r['violation_code_name'] = implode('; ', $codeNames);
            } else {
                $r['violation_code_number'] = 'Not Assigned';
                $r['violation_code_name'] = 'Not Assigned';
            }
        }
        unset($r);

        return $rows;
    }

    public function countFiltered(array $filters = []): int
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = "c.challan_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "c.challan_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['officer_id'])) {
            $where[] = "c.officer_id = :officer_id";
            $params[':officer_id'] = (int)$filters['officer_id'];
        }
        if (!empty($filters['sector_id'])) {
            $where[] = "c.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        }
        if (!empty($filters['circle_id'])) {
            $where[] = "c.sector_id IN (SELECT id FROM sectors WHERE circle_id = :circle_id)";
            $params[':circle_id'] = (int)$filters['circle_id'];
        }
        if (!empty($filters['vehicle_type'])) {
            $where[] = "c.vehicle_type = :vehicle_type";
            $params[':vehicle_type'] = $filters['vehicle_type'];
        }
        if (!empty($filters['violation_status'])) {
            $vStatus = $filters['violation_status'];
            if ($vStatus === 'unassigned') {
                $where[] = "NOT EXISTS (SELECT 1 FROM `challan_violation_codes` cvc WHERE cvc.`challan_id` = c.`id`) AND c.`violation_code_id` IS NULL";
            } elseif ($vStatus === 'assigned') {
                $where[] = "(EXISTS (SELECT 1 FROM `challan_violation_codes` cvc WHERE cvc.`challan_id` = c.`id`) OR c.`violation_code_id` IS NOT NULL)";
            }
        }
        
        $hasSearch = !empty($filters['search']);
        if ($hasSearch) {
            $sVal = trim((string)$filters['search']);
            if (is_numeric($sVal)) {
                $where[] = "(c.psid = :c_psid OR c.officer_id IN (SELECT id FROM officers WHERE badge_number = :c_badge))";
                $params[':c_psid'] = $sVal;
                $params[':c_badge'] = $sVal;
            } else {
                $where[] = "(c.psid LIKE :c1 OR c.violator_name LIKE :c2 OR o.officer_name LIKE :c3 OR o.badge_number LIKE :c4 OR s.sector_name LIKE :c5 OR c.vehicle_type LIKE :c6)";
                $cVal = '%' . $sVal . '%';
                $params[':c1'] = $cVal;
                $params[':c2'] = $cVal;
                $params[':c3'] = $cVal;
                $params[':c4'] = $cVal;
                $params[':c5'] = $cVal;
                $params[':c6'] = $cVal;
            }
        }

        $whereClause = implode(' AND ', $where);

        if (!$hasSearch) {
            // Count directly on challans indexed table without unnecessary joins
            $sql = "SELECT COUNT(*) as cnt FROM `challans` c WHERE {$whereClause}";
        } else {
            $sql = "SELECT COUNT(*) as cnt FROM `challans` c 
                    JOIN `officers` o ON c.officer_id = o.id 
                    JOIN `sectors` s ON c.sector_id = s.id 
                    WHERE {$whereClause}";
        }
        
        $row = Database::fetchOne($sql, $params);
        return (int)($row['cnt'] ?? 0);
    }
}
