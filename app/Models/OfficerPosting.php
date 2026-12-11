<?php
// app/Models/OfficerPosting.php

namespace App\Models;

use App\Core\Database;
use App\Services\AuditService;
use Exception;

class OfficerPosting
{
    public const MAX_BULK_LIMIT = 50;

    public static function getActivePosting(int $officerId): ?array
    {
        $sql = "SELECT p.*, s.sector_name, s.sector_code, c.circle_name, c.circle_code
                FROM `officer_sector_postings` p
                JOIN `sectors` s ON p.sector_id = s.id
                JOIN `circles` c ON p.circle_id = c.id
                WHERE p.officer_id = :officer_id AND p.status = 'ACTIVE'
                ORDER BY p.posting_start_date DESC, p.id DESC
                LIMIT 1";
        return Database::fetchOne($sql, [':officer_id' => $officerId]);
    }

    public static function getPostingHistory(int $officerId): array
    {
        $sql = "SELECT p.*, s.sector_name, s.sector_code, c.circle_name, c.circle_code
                FROM `officer_sector_postings` p
                JOIN `sectors` s ON p.sector_id = s.id
                JOIN `circles` c ON p.circle_id = c.id
                WHERE p.officer_id = :officer_id
                ORDER BY p.posting_start_date DESC, p.id DESC";
        $postings = Database::query($sql, [':officer_id' => $officerId]);

        foreach ($postings as &$p) {
            $startDate = $p['posting_start_date'];
            $endDate = $p['posting_end_date'];

            if ($endDate !== null) {
                $cSql = "SELECT COUNT(*) as cnt, COALESCE(SUM(fine_amount), 0.00) as total_fine 
                        FROM `challans` 
                        WHERE officer_id = :off_id AND sector_id = :sec_id 
                          AND challan_date >= :s_date AND challan_date <= :e_date";
                $cRes = Database::fetchOne($cSql, [
                    ':off_id' => $officerId,
                    ':sec_id' => $p['sector_id'],
                    ':s_date' => $startDate,
                    ':e_date' => $endDate
                ]);
            } else {
                $cSql = "SELECT COUNT(*) as cnt, COALESCE(SUM(fine_amount), 0.00) as total_fine 
                        FROM `challans` 
                        WHERE officer_id = :off_id AND sector_id = :sec_id 
                          AND challan_date >= :s_date";
                $cRes = Database::fetchOne($cSql, [
                    ':off_id' => $officerId,
                    ':sec_id' => $p['sector_id'],
                    ':s_date' => $startDate
                ]);
            }

            $p['challan_count'] = (int)($cRes['cnt'] ?? 0);
            $p['total_fine'] = (float)($cRes['total_fine'] ?? 0.00);
        }
        unset($p);

        return $postings;
    }

    public static function getPostingOnDate(int $officerId, string $date): ?array
    {
        $sql = "SELECT p.*, s.sector_name, s.sector_code, c.circle_name, c.circle_code
                FROM `officer_sector_postings` p
                JOIN `sectors` s ON p.sector_id = s.id
                JOIN `circles` c ON p.circle_id = c.id
                WHERE p.officer_id = :officer_id 
                  AND p.posting_start_date <= :date 
                  AND (p.posting_end_date IS NULL OR p.posting_end_date >= :date)
                ORDER BY p.posting_start_date DESC
                LIMIT 1";
        return Database::fetchOne($sql, [':officer_id' => $officerId, ':date' => $date]);
    }

    public static function transferOfficer(
        int $officerId,
        int $newSectorId,
        string $effectiveStartDate,
        ?string $remarks = null,
        ?int $createdBy = null
    ): bool {
        // 1. Validate Officer
        $officer = Officer::findById($officerId);
        if (!$officer) {
            throw new Exception("Officer with ID #{$officerId} not found.");
        }

        // 2. Validate Sector & fetch Circle
        $sector = Sector::findById($newSectorId);
        if (!$sector) {
            throw new Exception("Target Sector ID #{$newSectorId} does not exist in official master.");
        }
        $circleId = (int)$sector['circle_id'];

        // 3. Validate Date format
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveStartDate)) {
            throw new Exception("Invalid effective date format '{$effectiveStartDate}'. Expected YYYY-MM-DD.");
        }

        // 4. Retrieve current active posting
        $activePosting = self::getActivePosting($officerId);

        // Check if officer is already posted to this exact sector and active
        if ($activePosting && (int)$activePosting['sector_id'] === $newSectorId) {
            throw new Exception("Officer {$officer['officer_name']} ({$officer['badge_number']}) is already actively posted in {$sector['sector_name']}.");
        }

        // Validate effective start date against active posting start date
        if ($activePosting) {
            if ($effectiveStartDate <= $activePosting['posting_start_date']) {
                throw new Exception("Posting transfer date ({$effectiveStartDate}) must be strictly after the start date of the officer's current posting ({$activePosting['posting_start_date']}).");
            }
        }

        // 5. Check for date overlap conflicts with any future or existing posting
        $overlapSql = "SELECT * FROM `officer_sector_postings` 
                       WHERE officer_id = :off_id 
                         AND posting_start_date >= :eff_date";
        $futureOverlaps = Database::query($overlapSql, [
            ':off_id' => $officerId,
            ':eff_date' => $effectiveStartDate
        ]);
        if (!empty($futureOverlaps)) {
            throw new Exception("Cannot execute posting: An existing posting record exists starting on or after {$effectiveStartDate}. Retroactive transfers that overlap existing posting history are forbidden.");
        }

        // 6. Close current active posting
        if ($activePosting) {
            $prevEndDate = date('Y-m-d', strtotime($effectiveStartDate . ' -1 day'));
            $closeSql = "UPDATE `officer_sector_postings` 
                         SET `posting_end_date` = :end_date, `status` = 'ENDED' 
                         WHERE `id` = :posting_id";
            Database::execute($closeSql, [
                ':end_date' => $prevEndDate,
                ':posting_id' => $activePosting['id']
            ]);
        }

        // 7. Insert new active posting record
        $insertSql = "INSERT INTO `officer_sector_postings` 
                      (`officer_id`, `circle_id`, `sector_id`, `posting_start_date`, `posting_end_date`, `status`, `remarks`, `created_by`) 
                      VALUES (:officer_id, :circle_id, :sector_id, :posting_start_date, NULL, 'ACTIVE', :remarks, :created_by)";
        Database::execute($insertSql, [
            ':officer_id' => $officerId,
            ':circle_id' => $circleId,
            ':sector_id' => $newSectorId,
            ':posting_start_date' => $effectiveStartDate,
            ':remarks' => $remarks ?: 'Officer sector transfer',
            ':created_by' => $createdBy
        ]);

        // 8. Update officer's current sector reference for quick profile views
        $updOffSql = "UPDATE `officers` SET `current_sector_id` = :sec_id WHERE `id` = :off_id";
        Database::execute($updOffSql, [
            ':sec_id' => $newSectorId,
            ':off_id' => $officerId
        ]);

        // 9. Audit Logging
        $prevDesc = $activePosting 
            ? "Circle: {$activePosting['circle_name']}, Sector: {$activePosting['sector_name']} (Started: {$activePosting['posting_start_date']})" 
            : "Unassigned";
        $newDesc = "Circle: " . ($sector['circle_name'] ?? 'N/A') . ", Sector: {$sector['sector_name']}";

        AuditService::log(
            'OFFICER_TRANSFER',
            'OfficerPosting',
            (string)$officerId,
            "Transferred Officer {$officer['officer_name']} ({$officer['badge_number']}) from [{$prevDesc}] to [{$newDesc}] effective {$effectiveStartDate}. Remarks: " . ($remarks ?: 'N/A')
        );

        return true;
    }

    public static function bulkTransferOfficers(
        array $officerIds,
        int $newSectorId,
        string $effectiveStartDate,
        ?string $remarks = null,
        ?int $createdBy = null
    ): array {
        $count = count($officerIds);
        if ($count === 0) {
            throw new Exception("No officers selected for bulk transfer.");
        }
        if ($count > self::MAX_BULK_LIMIT) {
            throw new Exception("Bulk transfer limit exceeded. Maximum allowed selection is " . self::MAX_BULK_LIMIT . " officers (Selected: {$count}).");
        }

        Database::beginTransaction();

        try {
            $transferredCount = 0;
            foreach ($officerIds as $offId) {
                self::transferOfficer((int)$offId, $newSectorId, $effectiveStartDate, $remarks, $createdBy);
                $transferredCount++;
            }
            Database::commit();

            return [
                'transferred_count' => $transferredCount,
                'target_sector_id' => $newSectorId,
                'effective_date' => $effectiveStartDate
            ];
        } catch (Exception $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public static function getPostingMismatches(?string $dateFrom = null, ?string $dateTo = null, int $limit = 0, int $offset = 0): array
    {
        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $where = ["1=1"];
        $params = [];

        if (!empty($dateFrom)) {
            $where[] = "c.challan_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $where[] = "c.challan_date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    c.id as challan_id, 
                    c.psid, 
                    c.challan_date, 
                    c.fine_amount, 
                    c.vehicle_type,
                    o.id as officer_id, 
                    o.officer_name, 
                    o.badge_number,
                    s_imp.sector_name as imported_sector_name,
                    s_imp.sector_code as imported_sector_code,
                    s_post.sector_name as posted_sector_name,
                    s_post.sector_code as posted_sector_code,
                    c_post.circle_name as posted_circle_name
                FROM `challans` c
                JOIN `officers` o ON c.officer_id = o.id
                JOIN `sectors` s_imp ON c.sector_id = s_imp.id
                LEFT JOIN `officer_sector_postings` p ON p.officer_id = o.id 
                     AND p.posting_start_date <= c.challan_date 
                     AND (p.posting_end_date IS NULL OR p.posting_end_date >= c.challan_date)
                LEFT JOIN `sectors` s_post ON p.sector_id = s_post.id
                LEFT JOIN `circles` c_post ON p.circle_id = c_post.id
                WHERE {$whereClause} AND (p.sector_id IS NULL OR p.sector_id != c.sector_id)
                ORDER BY c.challan_date DESC, c.id DESC";

        if ($limit > 0) {
            $sql .= " LIMIT " . (int)$limit . " OFFSET " . (int)$offset;
        }

        return Database::query($sql, $params);
    }

    public static function countPostingMismatches(?string $dateFrom = null, ?string $dateTo = null): int
    {
        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $where = ["1=1"];
        $params = [];

        if (!empty($dateFrom)) {
            $where[] = "c.challan_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $where[] = "c.challan_date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT COUNT(DISTINCT c.id) as total
                FROM `challans` c
                JOIN `officers` o ON c.officer_id = o.id
                JOIN `sectors` s_imp ON c.sector_id = s_imp.id
                LEFT JOIN `officer_sector_postings` p ON p.officer_id = o.id 
                     AND p.posting_start_date <= c.challan_date 
                     AND (p.posting_end_date IS NULL OR p.posting_end_date >= c.challan_date)
                WHERE {$whereClause} AND (p.sector_id IS NULL OR p.sector_id != c.sector_id)";

        $res = Database::fetchOne($sql, $params);
        return (int)($res['total'] ?? 0);
    }
}
