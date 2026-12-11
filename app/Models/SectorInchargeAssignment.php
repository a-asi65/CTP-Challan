<?php
// app/Models/SectorInchargeAssignment.php

namespace App\Models;

use App\Core\Database;
use Exception;

class SectorInchargeAssignment
{
    public static function create(array $data): int
    {
        $sectorId      = (int)($data['sector_id'] ?? 0);
        $officerId     = (int)($data['officer_id'] ?? 0);
        $effectiveFrom = trim((string)($data['effective_from'] ?? ''));
        $effectiveTo   = !empty($data['effective_to']) ? trim((string)$data['effective_to']) : null;
        $reason        = !empty($data['reason']) ? trim((string)$data['reason']) : 'Routine Administrative Declaration';
        $remarks       = !empty($data['remarks']) ? trim((string)$data['remarks']) : null;
        $createdBy     = !empty($data['created_by']) ? (int)$data['created_by'] : null;

        if ($sectorId <= 0 || $officerId <= 0 || empty($effectiveFrom)) {
            throw new Exception("Sector, Officer, and Effective From date are required.");
        }

        if ($effectiveTo !== null && strtotime($effectiveTo) < strtotime($effectiveFrom)) {
            throw new Exception("Effective To date cannot be earlier than Effective From date.");
        }

        // Get sector circle_id
        $sector = Database::fetchOne("SELECT id, circle_id, sector_name FROM sectors WHERE id = :id", [':id' => $sectorId]);
        if (!$sector) {
            throw new Exception("Invalid duty sector selected.");
        }
        $circleId = (int)$sector['circle_id'];

        // Get officer info
        $officer = Database::fetchOne("SELECT id, officer_name, badge_number FROM officers WHERE id = :id", [':id' => $officerId]);
        if (!$officer) {
            throw new Exception("Invalid officer selected.");
        }

        // Check if officer is already an active Sector Incharge of any sector during overlapping dates
        $checkOfficerSql = "SELECT a.*, s.sector_name 
                            FROM sector_incharge_assignments a
                            JOIN sectors s ON a.sector_id = s.id
                            WHERE a.officer_id = :officer_id 
                              AND a.status = 'ACTIVE'
                              AND a.effective_from <= :eff_to_check
                              AND (a.effective_to IS NULL OR a.effective_to >= :eff_from_check)
                            LIMIT 1";

        $effToCheck = $effectiveTo ?? '2099-12-31';

        $existingAssignment = Database::fetchOne($checkOfficerSql, [
            ':officer_id'      => $officerId,
            ':eff_from_check' => $effectiveFrom,
            ':eff_to_check'   => $effToCheck,
        ]);

        if ($existingAssignment) {
            $existingSector = $existingAssignment['sector_name'] ?? 'a sector';
            $effFromDate    = date('d M Y', strtotime($existingAssignment['effective_from']));
            $officerName    = $officer['officer_name'] ?? 'Officer';

            throw new Exception("Officer '{$officerName}' is already declared as active Sector Incharge for '{$existingSector}' (effective since {$effFromDate}). An officer cannot be declared as incharge of two sectors simultaneously. Please close his existing assignment first.");
        }

        $pdo = Database::getInstance();

        // Insert new Sector Incharge Assignment
        $insertSql = "INSERT INTO sector_incharge_assignments 
                      (sector_id, circle_id, officer_id, effective_from, effective_to, status, reason, remarks, created_by, updated_by)
                      VALUES 
                      (:sector_id, :circle_id, :officer_id, :effective_from, :effective_to, 'ACTIVE', :reason, :remarks, :created_by, :updated_by)";

        $stmt = $pdo->prepare($insertSql);
        $stmt->execute([
            ':sector_id' => $sectorId,
            ':circle_id' => $circleId,
            ':officer_id' => $officerId,
            ':effective_from' => $effectiveFrom,
            ':effective_to' => $effectiveTo,
            ':reason' => $reason,
            ':remarks' => $remarks,
            ':created_by' => $createdBy,
            ':updated_by' => $createdBy,
        ]);

        return (int)$pdo->lastInsertId();
    }

    public static function closeAssignment(int $id, string $effectiveTo, ?string $reason = null, ?int $updatedBy = null): bool
    {
        $assignment = Database::fetchOne("SELECT * FROM sector_incharge_assignments WHERE id = :id", [':id' => $id]);
        if (!$assignment) {
            throw new Exception("Sector Incharge assignment record not found.");
        }

        if (strtotime($effectiveTo) < strtotime($assignment['effective_from'])) {
            throw new Exception("Closing date cannot be earlier than Effective From date ({$assignment['effective_from']}).");
        }

        $sql = "UPDATE sector_incharge_assignments 
                SET effective_to = :eff_to, status = 'CLOSED', reason = COALESCE(:reason, reason), updated_by = :upd_by, updated_at = NOW() 
                WHERE id = :id";

        $pdo = Database::getInstance();
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([
            ':eff_to' => $effectiveTo,
            ':reason' => $reason,
            ':upd_by' => $updatedBy,
            ':id' => $id,
        ]);
    }

    public static function updateAssignment(int $id, array $data, ?int $updatedBy = null): bool
    {
        $sql = "UPDATE sector_incharge_assignments 
                SET officer_id = :officer_id,
                    sector_id = :sector_id,
                    effective_from = :effective_from,
                    effective_to = :effective_to,
                    reason = :reason,
                    remarks = :remarks,
                    updated_by = :updated_by,
                    updated_at = NOW()
                WHERE id = :id";

        return Database::execute($sql, [
            ':officer_id'     => (int)$data['officer_id'],
            ':sector_id'      => (int)$data['sector_id'],
            ':effective_from' => $data['effective_from'],
            ':effective_to'   => !empty($data['effective_to']) ? $data['effective_to'] : null,
            ':reason'         => $data['reason'] ?? null,
            ':remarks'        => $data['remarks'] ?? null,
            ':updated_by'     => $updatedBy,
            ':id'             => $id,
        ]);
    }

    public static function getCurrentInchargesForSector(int $sectorId, ?string $onDate = null): array
    {
        $targetDate = $onDate ?: date('Y-m-d');
        $sql = "SELECT a.*, o.officer_name, o.badge_number as belt_no, o.designation as `rank`,
                       s.sector_code, s.sector_name, c.circle_name
                FROM sector_incharge_assignments a
                JOIN officers o ON a.officer_id = o.id
                JOIN sectors s ON a.sector_id = s.id
                JOIN circles c ON a.circle_id = c.id
                WHERE a.sector_id = :sector_id AND a.status = 'ACTIVE'
                  AND a.effective_from <= :t_date1
                  AND (a.effective_to IS NULL OR a.effective_to >= :t_date2)
                ORDER BY a.effective_from DESC, a.id DESC";

        return Database::query($sql, [':sector_id' => $sectorId, ':t_date1' => $targetDate, ':t_date2' => $targetDate]);
    }

    public static function getAllCurrentIncharges(?string $onDate = null): array
    {
        $targetDate = $onDate ?: date('Y-m-d');
        
        // Fetch all 20 official sectors
        $allSectors = Database::query("SELECT s.id as sector_id, s.sector_code, s.sector_name, c.id as circle_id, c.circle_name 
                                       FROM sectors s 
                                       JOIN circles c ON s.circle_id = c.id 
                                       ORDER BY c.id, s.id");

        // Fetch active incharges for targetDate
        $sql = "SELECT a.*, o.officer_name, o.badge_number as belt_no, o.designation as `rank`,
                       s.sector_code, s.sector_name, c.circle_name
                FROM sector_incharge_assignments a
                JOIN officers o ON a.officer_id = o.id
                JOIN sectors s ON a.sector_id = s.id
                JOIN circles c ON a.circle_id = c.id
                WHERE a.status = 'ACTIVE'
                  AND a.effective_from <= :t_date1
                  AND (a.effective_to IS NULL OR a.effective_to >= :t_date2)
                ORDER BY c.id, s.id, a.effective_from DESC";

        $activeRows = Database::query($sql, [':t_date1' => $targetDate, ':t_date2' => $targetDate]);

        $activeMap = [];
        foreach ($activeRows as $r) {
            $sId = (int)$r['sector_id'];
            $activeMap[$sId][] = $r;
        }

        $result = [];
        foreach ($allSectors as $sec) {
            $sId = (int)$sec['sector_id'];
            if (!empty($activeMap[$sId])) {
                foreach ($activeMap[$sId] as $incharge) {
                    $result[] = [
                        'sector_id' => $sId,
                        'sector_code' => $sec['sector_code'],
                        'sector_name' => $sec['sector_name'],
                        'circle_id' => (int)$sec['circle_id'],
                        'circle_name' => $sec['circle_name'],
                        'has_incharge' => true,
                        'assignment_id' => (int)$incharge['id'],
                        'officer_id' => (int)$incharge['officer_id'],
                        'officer_name' => $incharge['officer_name'],
                        'belt_no' => $incharge['belt_no'] ?? 'N/A',
                        'rank' => $incharge['rank'] ?? 'Traffic Warden',
                        'effective_from' => $incharge['effective_from'],
                        'effective_to' => $incharge['effective_to'],
                        'status' => $incharge['status'],
                        'reason' => $incharge['reason'],
                        'remarks' => $incharge['remarks'] ?? '',
                    ];
                }
            } else {
                $result[] = [
                    'sector_id' => $sId,
                    'sector_code' => $sec['sector_code'],
                    'sector_name' => $sec['sector_name'],
                    'circle_id' => (int)$sec['circle_id'],
                    'circle_name' => $sec['circle_name'],
                    'has_incharge' => false,
                    'assignment_id' => null,
                    'officer_id' => null,
                    'officer_name' => 'No Sector Incharge Assigned',
                    'belt_no' => 'N/A',
                    'rank' => 'Traffic Warden',
                    'effective_from' => null,
                    'effective_to' => null,
                    'status' => 'VACANT',
                    'reason' => null,
                    'remarks' => null,
                ];
            }
        }

        return $result;
    }

    public static function getSectorHistory(int $sectorId): array
    {
        $sql = "SELECT a.*, o.officer_name, o.badge_number as belt_no, o.designation as `rank`,
                       COALESCE(u.full_name, u.username) as creator_name
                FROM sector_incharge_assignments a
                JOIN officers o ON a.officer_id = o.id
                LEFT JOIN users u ON a.created_by = u.id
                WHERE a.sector_id = :sector_id
                ORDER BY a.effective_from DESC, a.id DESC";

        return Database::query($sql, [':sector_id' => $sectorId]);
    }

    public static function getOfficerInchargeHistory(int $officerId): array
    {
        $sql = "SELECT a.*, s.sector_code, s.sector_name, c.circle_name
                FROM sector_incharge_assignments a
                JOIN sectors s ON a.sector_id = s.id
                JOIN circles c ON a.circle_id = c.id
                WHERE a.officer_id = :officer_id
                ORDER BY a.effective_from DESC, a.id DESC";

        return Database::query($sql, [':officer_id' => $officerId]);
    }

    public static function find(int $id): ?array
    {
        $row = Database::fetchOne("SELECT * FROM sector_incharge_assignments WHERE id = :id", [':id' => $id]);
        return $row ?: null;
    }
}
