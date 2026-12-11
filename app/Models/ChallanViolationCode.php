<?php
// app/Models/ChallanViolationCode.php

namespace App\Models;

use App\Core\Database;

class ChallanViolationCode
{
    /**
     * Retrieves all assigned violation codes for a specific challan ID.
     */
    public static function getByChallanId(int $challanId): array
    {
        $sql = "SELECT cvc.`id` AS junction_id, cvc.`challan_id`, cvc.`violation_code_id`, 
                       vc.`code` AS violation_code_number, vc.`name` AS violation_code_name, vc.`status`
                FROM `challan_violation_codes` cvc
                JOIN `violation_codes` vc ON cvc.`violation_code_id` = vc.`id`
                WHERE cvc.`challan_id` = :challan_id
                ORDER BY vc.`code` ASC";
        return Database::query($sql, [':challan_id' => $challanId]);
    }

    /**
     * Batch retrieves assigned violation codes for an array of challan IDs to eliminate N+1 queries.
     * Returns an associative array keyed by challan_id: [challan_id => [array of violation code objects]]
     */
    public static function getByChallanIds(array $challanIds): array
    {
        $cleanIds = array_filter(array_map('intval', $challanIds));
        if (empty($cleanIds)) {
            return [];
        }

        $resultMap = [];
        foreach ($cleanIds as $cid) {
            $resultMap[$cid] = [];
        }

        // Query in chunks of 500
        $chunks = array_chunk($cleanIds, 500);
        foreach ($chunks as $chunk) {
            $inClause = implode(',', array_fill(0, count($chunk), '?'));
            $sql = "SELECT cvc.`id` AS junction_id, cvc.`challan_id`, cvc.`violation_code_id`, 
                           vc.`code` AS violation_code_number, vc.`name` AS violation_code_name, vc.`status`
                    FROM `challan_violation_codes` cvc
                    JOIN `violation_codes` vc ON cvc.`violation_code_id` = vc.`id`
                    WHERE cvc.`challan_id` IN ({$inClause})
                    ORDER BY vc.`code` ASC";
            $rows = Database::query($sql, $chunk);
            foreach ($rows as $r) {
                $cid = (int)$r['challan_id'];
                $resultMap[$cid][] = $r;
            }
        }

        return $resultMap;
    }

    /**
     * Checks whether a specific violation code is attached to a challan.
     */
    public static function exists(int $challanId, int $violationCodeId): bool
    {
        $sql = "SELECT COUNT(*) AS cnt FROM `challan_violation_codes` 
                WHERE `challan_id` = :challan_id AND `violation_code_id` = :vcode_id";
        $row = Database::fetchOne($sql, [
            ':challan_id' => $challanId,
            ':vcode_id' => $violationCodeId
        ]);
        return ((int)($row['cnt'] ?? 0)) > 0;
    }

    /**
     * Attaches a single violation code to a challan safely (INSERT IGNORE).
     */
    public static function attach(int $challanId, int $violationCodeId): bool
    {
        $sql = "INSERT IGNORE INTO `challan_violation_codes` (`challan_id`, `violation_code_id`) 
                VALUES (:challan_id, :vcode_id)";
        return Database::execute($sql, [
            ':challan_id' => $challanId,
            ':vcode_id' => $violationCodeId,
        ]);
    }

    /**
     * Removes a single violation code from a challan.
     */
    public static function detach(int $challanId, int $violationCodeId): bool
    {
        $sql = "DELETE FROM `challan_violation_codes` 
                WHERE `challan_id` = :challan_id AND `violation_code_id` = :vcode_id";
        return Database::execute($sql, [
            ':challan_id' => $challanId,
            ':vcode_id' => $violationCodeId,
        ]);
    }

    /**
     * Syncs a list of violation code IDs for a challan (attaches new ones, removes unselected ones).
     */
    public static function sync(int $challanId, array $violationCodeIds): void
    {
        $cleanVcodeIds = array_unique(array_filter(array_map('intval', $violationCodeIds)));
        
        $current = self::getByChallanId($challanId);
        $currentVcodeIds = array_column($current, 'violation_code_id');

        // To remove: in current but not in new
        $toRemove = array_diff($currentVcodeIds, $cleanVcodeIds);
        foreach ($toRemove as $vId) {
            self::detach($challanId, $vId);
        }

        // To attach: in new but not in current
        $toAttach = array_diff($cleanVcodeIds, $currentVcodeIds);
        foreach ($toAttach as $vId) {
            self::attach($challanId, $vId);
        }
    }
}
