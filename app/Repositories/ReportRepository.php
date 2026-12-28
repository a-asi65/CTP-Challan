<?php
// app/Repositories/ReportRepository.php

namespace App\Repositories;

use App\Core\Database;

class ReportRepository
{
    // Executive Dashboard KPI Summary (Optimized via daily summary tables)
    public function getExecutiveSummary(array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = "s.challan_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "s.challan_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['sector_id'])) {
            $where[] = "s.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        }
        if (!empty($filters['month']) && !empty($filters['year'])) {
            $startDate = sprintf('%04d-%02d-01', (int)$filters['year'], (int)$filters['month']);
            $endDate = date('Y-m-t', strtotime($startDate));
            $where[] = "s.challan_date BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $startDate;
            $params[':end_date'] = $endDate;
        } elseif (!empty($filters['year'])) {
            $startDate = sprintf('%04d-01-01', (int)$filters['year']);
            $endDate = sprintf('%04d-12-31', (int)$filters['year']);
            $where[] = "s.challan_date BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $startDate;
            $params[':end_date'] = $endDate;
        }

        $whereClause = implode(' AND ', $where);

        $totSql = "SELECT 
                        COALESCE(SUM(s.challan_count), 0) as total_challans, 
                        COALESCE(SUM(s.total_fine), 0.00) as total_amount, 
                        COUNT(DISTINCT s.sector_id) as active_sectors 
                    FROM `daily_sector_summaries` s 
                    WHERE {$whereClause}";
        $summary = Database::fetchOne($totSql, $params);

        $offWhereClause = str_replace('s.sector_id', 'o.sector_id', str_replace('s.challan_date', 'o.challan_date', $whereClause));
        $offSql = "SELECT COUNT(DISTINCT o.officer_id) as active_officers 
                   FROM `daily_officer_summaries` o 
                   WHERE {$offWhereClause}";
        $offSummary = Database::fetchOne($offSql, $params);

        return [
            'total_challans'  => (int)($summary['total_challans'] ?? 0),
            'total_amount'    => (float)($summary['total_amount'] ?? 0.00),
            'active_officers' => (int)($offSummary['active_officers'] ?? 0),
            'active_sectors'  => (int)($summary['active_sectors'] ?? 0),
        ];
    }

    // Top Officers Aggregation (Optimized via daily_officer_summaries)
    // Top Officers Aggregation (Optimized via daily_officer_summaries)
    public function getTopOfficers(int $limit = 10, array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo   = $filters['date_to'] ?? null;

        if (empty($dateFrom) && empty($dateTo)) {
            $dateFrom = date('Y-m-01');
            $dateTo   = date('Y-m-d');
        } elseif (!empty($dateFrom) && empty($dateTo)) {
            $dateTo = date('Y-m-d');
        } elseif (empty($dateFrom) && !empty($dateTo)) {
            $dateFrom = date('Y-m-01', strtotime($dateTo));
        }

        $where[] = "s.challan_date >= :date_from";
        $params[':date_from'] = $dateFrom;
        $where[] = "s.challan_date <= :date_to";
        $params[':date_to'] = $dateTo;

        if (!empty($filters['sector_id'])) {
            $where[] = "s.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    o.id as officer_id, 
                    o.officer_name, 
                    o.badge_number, 
                    o.badge_number as belt_no,
                    o.designation as `rank`,
                    sec.sector_name,
                    sec.sector_name as current_sector_name,
                    SUM(s.challan_count) as total_challans, 
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                FROM `daily_officer_summaries` s 
                JOIN `officers` o ON s.officer_id = o.id 
                LEFT JOIN `sectors` sec ON s.sector_id = sec.id 
                WHERE {$whereClause} 
                GROUP BY o.id, o.officer_name, o.badge_number, o.designation, sec.sector_name 
                ORDER BY total_challans DESC 
                LIMIT {$limit}";

        return Database::query($sql, $params);
    }

    // Top Performing Officers Excluding Sector Incharges
    public function getTopOfficersExcludingIncharges(int $limit = 5, array $filters = []): array
    {
        $where = [
            "1=1",
            "o.id NOT IN (SELECT DISTINCT officer_id FROM sector_incharge_assignments WHERE status != 'CANCELLED')"
        ];
        $params = [];

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo   = $filters['date_to'] ?? null;

        if (empty($dateFrom) && empty($dateTo)) {
            $dateFrom = date('Y-m-01');
            $dateTo   = date('Y-m-d');
        } elseif (!empty($dateFrom) && empty($dateTo)) {
            $dateTo = date('Y-m-d');
        } elseif (empty($dateFrom) && !empty($dateTo)) {
            $dateFrom = date('Y-m-01', strtotime($dateTo));
        }

        $where[] = "s.challan_date >= :date_from";
        $params[':date_from'] = $dateFrom;
        $where[] = "s.challan_date <= :date_to";
        $params[':date_to'] = $dateTo;

        if (!empty($filters['sector_id'])) {
            $where[] = "s.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    o.id as officer_id, 
                    o.officer_name, 
                    o.badge_number, 
                    o.badge_number as belt_no,
                    o.designation as `rank`,
                    sec.sector_name,
                    sec.sector_name as current_sector_name,
                    SUM(s.challan_count) as total_challans, 
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                FROM `daily_officer_summaries` s 
                JOIN `officers` o ON s.officer_id = o.id 
                LEFT JOIN `sectors` sec ON s.sector_id = sec.id 
                WHERE {$whereClause} 
                GROUP BY o.id, o.officer_name, o.badge_number, o.designation, sec.sector_name 
                ORDER BY total_challans DESC 
                LIMIT {$limit}";

        return Database::query($sql, $params);
    }

    // Sector Distribution Aggregation (Optimized via daily_sector_summaries)
    public function getSectorDistribution(array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = "s.challan_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "s.challan_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    sec.id as sector_id, 
                    sec.sector_code, 
                    sec.sector_name, 
                    SUM(s.challan_count) as total_challans, 
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                FROM `daily_sector_summaries` s 
                JOIN `sectors` sec ON s.sector_id = sec.id 
                WHERE {$whereClause} 
                GROUP BY sec.id, sec.sector_code, sec.sector_name 
                ORDER BY total_challans DESC";

        return Database::query($sql, $params);
    }

    // Vehicle Type Distribution Analysis (Optimized via daily_vehicle_summaries)
    public function getVehicleAnalysis(array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($filters['date_from'])) {
            $where[] = "s.challan_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "s.challan_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['sector_id'])) {
            $where[] = "s.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    s.vehicle_type, 
                    SUM(s.challan_count) as total_challans, 
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                FROM `daily_vehicle_summaries` s 
                WHERE {$whereClause} 
                GROUP BY s.vehicle_type 
                ORDER BY total_challans DESC";

        return Database::query($sql, $params);
    }

    // Date-wise Trend Aggregation (Optimized via daily summary tables)
    public function getDateTrend(array $filters = []): array
    {
        $where = ["1=1"];
        $params = [];

        $dateFrom = !empty($filters['date_from']) ? $filters['date_from'] : date('Y-m-01');
        $dateTo = !empty($filters['date_to']) ? $filters['date_to'] : date('Y-m-t');

        $where[] = "s.challan_date >= :date_from";
        $params[':date_from'] = $dateFrom;

        $where[] = "s.challan_date <= :date_to";
        $params[':date_to'] = $dateTo;

        if (!empty($filters['sector_id'])) {
            $where[] = "s.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        }

        $whereClause = implode(' AND ', $where);

        if (!empty($filters['officer_id'])) {
            $offWhereClause = str_replace('s.sector_id', 'o.sector_id', str_replace('s.challan_date', 'o.challan_date', $whereClause));
            $offWhereClause .= " AND o.officer_id = :officer_id";
            $params[':officer_id'] = (int)$filters['officer_id'];
            $sql = "SELECT 
                        o.challan_date, 
                        SUM(o.challan_count) as total_challans, 
                        COALESCE(SUM(o.total_fine), 0.00) as total_amount 
                    FROM `daily_officer_summaries` o 
                    WHERE {$offWhereClause} 
                    GROUP BY o.challan_date 
                    ORDER BY o.challan_date ASC";
        } else {
            $sql = "SELECT 
                        s.challan_date, 
                        SUM(s.challan_count) as total_challans, 
                        COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                    FROM `daily_sector_summaries` s 
                    WHERE {$whereClause} 
                    GROUP BY s.challan_date 
                    ORDER BY s.challan_date ASC";
        }

        return Database::query($sql, $params);
    }

    // Daily Paginated Officers Aggregation (Optimized via daily_officer_summaries)
    public function getDailyOfficersPaginated(string $date, int $page = 1, int $limit = 12, string $search = ''): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $where = ["s.challan_date = :date"];
        $params = [':date' => $date];

        if (!empty($search)) {
            $where[] = "(o.officer_name LIKE :search_name OR o.badge_number LIKE :search_badge OR sec.sector_name LIKE :search_sector)";
            $searchVal = '%' . $search . '%';
            $params[':search_name'] = $searchVal;
            $params[':search_badge'] = $searchVal;
            $params[':search_sector'] = $searchVal;
        }

        $whereClause = implode(' AND ', $where);

        $countSql = "SELECT COUNT(DISTINCT o.id) as total_count
                     FROM `daily_officer_summaries` s
                     JOIN `officers` o ON s.officer_id = o.id
                     LEFT JOIN `sectors` sec ON s.sector_id = sec.id
                     WHERE {$whereClause}";
        $countRes = Database::fetchOne($countSql, $params);
        $totalRecords = (int)($countRes['total_count'] ?? 0);
        $totalPages = $totalRecords > 0 ? (int)ceil($totalRecords / $limit) : 1;

        $dataSql = "SELECT 
                        o.id as officer_id,
                        o.badge_number as belt_no, 
                        o.officer_name, 
                        sec.sector_name as duty_sector_name, 
                        SUM(s.challan_count) as total_challans, 
                        COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                    FROM `daily_officer_summaries` s 
                    JOIN `officers` o ON s.officer_id = o.id 
                    LEFT JOIN `sectors` sec ON s.sector_id = sec.id 
                    WHERE {$whereClause} 
                    GROUP BY o.id, o.badge_number, o.officer_name, sec.sector_name 
                    ORDER BY total_challans DESC, o.officer_name ASC
                    LIMIT {$limit} OFFSET {$offset}";

        $data = Database::query($dataSql, $params);

        return [
            'data' => $data,
            'total_records' => $totalRecords,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => $totalPages,
        ];
    }

    // Daily Officer Vehicle Breakdown for Detailed Modal View
    public function getDailyOfficerVehicleBreakdown(int $officerId, string $date): array
    {
        $sql = "SELECT 
                    s.vehicle_type,
                    SUM(s.challan_count) as total_challans,
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount
                FROM `daily_vehicle_summaries` s
                WHERE s.sector_id IN (SELECT sector_id FROM daily_officer_summaries WHERE officer_id = :officer_id AND challan_date = :date_sub)
                  AND s.challan_date = :date
                GROUP BY s.vehicle_type
                ORDER BY total_challans DESC";

        $res = Database::query($sql, [':officer_id' => $officerId, ':date_sub' => $date, ':date' => $date]);
        if (empty($res)) {
            $fallbackSql = "SELECT c.vehicle_type, COUNT(c.id) as total_challans, COALESCE(SUM(c.fine_amount), 0.00) as total_amount
                            FROM `challans` c WHERE c.officer_id = :officer_id AND c.challan_date = :date
                            GROUP BY c.vehicle_type ORDER BY total_challans DESC";
            $res = Database::query($fallbackSql, [':officer_id' => $officerId, ':date' => $date]);
        }
        return $res;
    }

    // Officer Vehicle Breakdown across Date Range for Detailed Modal View
    public function getOfficerVehicleBreakdownDateRange(int $officerId, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $where = ["c.officer_id = :officer_id"];
        $params = [':officer_id' => $officerId];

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
                    c.vehicle_type, 
                    COUNT(c.id) as total_challans, 
                    COALESCE(SUM(c.fine_amount), 0.00) as total_amount
                FROM `challans` c 
                WHERE {$whereClause} 
                GROUP BY c.vehicle_type 
                ORDER BY total_challans DESC";

        $res = Database::query($sql, $params);

        if (empty($res)) {
            $vWhere = ["s.sector_id IN (SELECT DISTINCT sector_id FROM daily_officer_summaries WHERE officer_id = :officer_id)"];
            $vParams = [':officer_id' => $officerId];

            if (!empty($dateFrom)) {
                $vWhere[] = "s.challan_date >= :date_from";
                $vParams[':date_from'] = $dateFrom;
            }
            if (!empty($dateTo)) {
                $vWhere[] = "s.challan_date <= :date_to";
                $vParams[':date_to'] = $dateTo;
            }

            $vWhereClause = implode(' AND ', $vWhere);

            $vSql = "SELECT 
                        s.vehicle_type,
                        SUM(s.challan_count) as total_challans,
                        COALESCE(SUM(s.total_fine), 0.00) as total_amount
                    FROM `daily_vehicle_summaries` s
                    WHERE {$vWhereClause}
                    GROUP BY s.vehicle_type
                    ORDER BY total_challans DESC";
            $res = Database::query($vSql, $vParams);
        }

        return $res;
    }

    // Daily Report Summary (Optimized via summary tables)
    public function getDailyReport(string $date = ''): array
    {
        if (empty($date)) {
            $latest = Database::fetchOne("SELECT MAX(challan_date) as max_date FROM `daily_sector_summaries`");
            $date = $latest['max_date'] ?? date('Y-m-d');
        }

        $summarySql = "SELECT 
                           COALESCE(SUM(s.challan_count), 0) as total_challans, 
                           COALESCE(SUM(s.total_fine), 0.00) as total_amount, 
                           COUNT(DISTINCT s.sector_id) as active_sectors 
                       FROM `daily_sector_summaries` s 
                       WHERE s.challan_date = :date";
        
        $summary = Database::fetchOne($summarySql, [':date' => $date]);

        $offSummarySql = "SELECT COUNT(DISTINCT o.officer_id) as active_officers 
                          FROM `daily_officer_summaries` o 
                          WHERE o.challan_date = :date";
        $offSummary = Database::fetchOne($offSummarySql, [':date' => $date]);

        $bySectorSql = "SELECT 
                            sec.id as sector_id,
                            sec.sector_code as code, 
                            sec.sector_name, 
                            (SELECT COUNT(DISTINCT officer_id) FROM daily_officer_summaries WHERE sector_id = sec.id AND challan_date = :date_sub) as officer_count, 
                            SUM(s.challan_count) as total_challans, 
                            COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                        FROM `daily_sector_summaries` s 
                        JOIN `sectors` sec ON s.sector_id = sec.id 
                        WHERE s.challan_date = :date 
                        GROUP BY sec.id, sec.sector_code, sec.sector_name 
                        ORDER BY total_challans DESC, sec.sector_name ASC";
        $bySector = Database::query($bySectorSql, [':date_sub' => $date, ':date' => $date]);

        $byOfficerSql = "SELECT 
                             o.id as officer_id,
                             o.badge_number as belt_no, 
                             o.officer_name, 
                             sec.sector_name as duty_sector_name, 
                             SUM(s.challan_count) as total_challans, 
                             COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                         FROM `daily_officer_summaries` s 
                         JOIN `officers` o ON s.officer_id = o.id 
                         LEFT JOIN `sectors` sec ON s.sector_id = sec.id 
                         WHERE s.challan_date = :date 
                         GROUP BY o.id, o.badge_number, o.officer_name, sec.sector_name 
                         ORDER BY total_challans DESC, o.officer_name ASC";
        $byOfficer = Database::query($byOfficerSql, [':date' => $date]);

        $officersBySectorSql = "SELECT 
                                    s.sector_id,
                                    o.id as officer_id,
                                    o.badge_number as belt_no,
                                    o.officer_name,
                                    SUM(s.challan_count) as total_challans,
                                    COALESCE(SUM(s.total_fine), 0.00) as total_amount
                                FROM `daily_officer_summaries` s
                                JOIN `officers` o ON s.officer_id = o.id
                                WHERE s.challan_date = :date
                                GROUP BY s.sector_id, o.id, o.badge_number, o.officer_name
                                ORDER BY total_challans DESC, o.officer_name ASC";
        $rawOfficersBySector = Database::query($officersBySectorSql, [':date' => $date]);
        $officersBySector = [];
        foreach ($rawOfficersBySector as $obs) {
            $officersBySector[$obs['sector_id']][] = $obs;
        }

        $detailsSql = "SELECT 
                           s.challan_date, 
                           o.badge_number, 
                           o.officer_name, 
                           sec.sector_name, 
                           v.vehicle_type, 
                           SUM(v.challan_count) as total_challans, 
                           COALESCE(SUM(v.total_fine), 0.00) as total_amount 
                       FROM `daily_vehicle_summaries` v 
                       JOIN `sectors` sec ON v.sector_id = sec.id 
                       LEFT JOIN `daily_officer_summaries` s ON s.sector_id = v.sector_id AND s.challan_date = v.challan_date
                       LEFT JOIN `officers` o ON s.officer_id = o.id
                       WHERE v.challan_date = :date 
                       GROUP BY s.challan_date, o.badge_number, o.officer_name, sec.sector_name, v.vehicle_type 
                       ORDER BY sec.sector_name ASC, total_challans DESC";

        $details = Database::query($detailsSql, [':date' => $date]);

        $totChallans = (int)($summary['total_challans'] ?? 0);
        $totAmount = (float)($summary['total_amount'] ?? 0.00);
        $actOfficers = (int)($offSummary['active_officers'] ?? 0);
        $actSectors = (int)($summary['active_sectors'] ?? 0);

        return [
            'date' => $date,
            'formatted_date' => date('d M Y', strtotime($date)),
            'total_challans' => $totChallans,
            'total_amount' => $totAmount,
            'active_officers' => $actOfficers,
            'active_sectors' => $actSectors,
            'summary' => [
                'total_challans' => $totChallans,
                'total_amount' => $totAmount,
                'active_officers' => $actOfficers,
                'active_sectors' => $actSectors,
            ],
            'by_sector' => $bySector,
            'by_officer' => $byOfficer,
            'officers_by_sector' => $officersBySector,
            'details' => $details,
        ];
    }

    // Sector Detailed Breakdown for Specific Date Range
    public function getSectorDetailReportDateRange(int $sectorId, string $dateFrom, string $dateTo): array
    {
        $sector = Database::fetchOne("SELECT * FROM `sectors` WHERE id = :id", [':id' => $sectorId]);
        if (!$sector) {
            $sector = ['id' => $sectorId, 'sector_code' => 'N/A', 'sector_name' => 'Unknown Sector'];
        }

        if ($dateFrom === $dateTo) {
            $formattedDate = date('d M Y', strtotime($dateFrom));
        } else {
            $formattedDate = date('d M Y', strtotime($dateFrom)) . ' — ' . date('d M Y', strtotime($dateTo));
        }

        $sql = "SELECT 
                    o.id as officer_id,
                    o.badge_number as belt_no,
                    o.officer_name,
                    SUM(s.challan_count) as total_challans,
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount,
                    COUNT(DISTINCT s.challan_date) as active_days
                FROM `daily_officer_summaries` s
                JOIN `officers` o ON s.officer_id = o.id
                WHERE s.sector_id = :sector_id 
                  AND s.challan_date BETWEEN :start_date AND :end_date
                GROUP BY o.id, o.badge_number, o.officer_name
                ORDER BY total_challans DESC, o.officer_name ASC";

        $officers = Database::query($sql, [
            ':sector_id'  => $sectorId,
            ':start_date' => $dateFrom,
            ':end_date'   => $dateTo,
        ]);

        $totChallans = 0;
        $totAmount = 0.00;
        foreach ($officers as &$off) {
            $actDays = (int)($off['active_days'] ?? 1);
            $count = (int)$off['total_challans'];
            $off['avg_per_day'] = $actDays > 0 ? round($count / $actDays, 1) : 0.0;
            $totChallans += $count;
            $totAmount += (float)$off['total_amount'];
        }
        unset($off);

        return [
            'date'           => $formattedDate,
            'date_from'      => $dateFrom,
            'date_to'        => $dateTo,
            'formatted_date' => $formattedDate,
            'sector'         => $sector,
            'officers'       => $officers,
            'total_challans' => $totChallans,
            'total_amount'   => $totAmount,
        ];
    }

    // Sector Detailed Breakdown for Specific Date or Month
    public function getSectorDetailReport(int $sectorId, string $date = '', int $year = 0, int $month = 0): array
    {
        $sector = Database::fetchOne("SELECT * FROM `sectors` WHERE id = :id", [':id' => $sectorId]);
        if (!$sector) {
            $sector = ['id' => $sectorId, 'sector_code' => 'N/A', 'sector_name' => 'Unknown Sector'];
        }

        if ($year > 0 && $month > 0) {
            $startDate = sprintf('%04d-%02d-01', $year, $month);
            $endDate = date('Y-m-t', strtotime($startDate));
            $formattedDate = date('F Y', strtotime($startDate));

            $sql = "SELECT 
                        o.id as officer_id,
                        o.badge_number as belt_no,
                        o.officer_name,
                        SUM(s.challan_count) as total_challans,
                        COALESCE(SUM(s.total_fine), 0.00) as total_amount,
                        COUNT(DISTINCT s.challan_date) as active_days
                    FROM `daily_officer_summaries` s
                    JOIN `officers` o ON s.officer_id = o.id
                    WHERE s.sector_id = :sector_id AND s.challan_date BETWEEN :start_date AND :end_date
                    GROUP BY o.id, o.badge_number, o.officer_name
                    ORDER BY total_challans DESC, o.officer_name ASC";

            $officers = Database::query($sql, [':sector_id' => $sectorId, ':start_date' => $startDate, ':end_date' => $endDate]);
        } else {
            if (empty($date)) {
                $latest = Database::fetchOne("SELECT MAX(challan_date) as max_date FROM `daily_sector_summaries`");
                $date = $latest['max_date'] ?? date('Y-m-d');
            }
            $formattedDate = date('d M Y', strtotime($date));

            $sql = "SELECT 
                        o.id as officer_id,
                        o.badge_number as belt_no,
                        o.officer_name,
                        SUM(s.challan_count) as total_challans,
                        COALESCE(SUM(s.total_fine), 0.00) as total_amount,
                        COUNT(DISTINCT s.challan_date) as active_days
                    FROM `daily_officer_summaries` s
                    JOIN `officers` o ON s.officer_id = o.id
                    WHERE s.sector_id = :sector_id AND s.challan_date = :date
                    GROUP BY o.id, o.badge_number, o.officer_name
                    ORDER BY total_challans DESC, o.officer_name ASC";

            $officers = Database::query($sql, [':sector_id' => $sectorId, ':date' => $date]);
        }

        $totChallans = 0;
        $totAmount = 0.00;
        foreach ($officers as &$off) {
            $actDays = (int)($off['active_days'] ?? 1);
            $count = (int)$off['total_challans'];
            $off['avg_per_day'] = $actDays > 0 ? round($count / $actDays, 1) : 0.0;
            $totChallans += $count;
            $totAmount += (float)$off['total_amount'];
        }
        unset($off);

        return [
            'date' => $date,
            'year' => $year,
            'month' => $month,
            'formatted_date' => $formattedDate,
            'sector' => $sector,
            'officers' => $officers,
            'total_challans' => $totChallans,
            'total_amount' => $totAmount,
        ];
    }

    // Monthly Report Summary (Optimized via summary tables)
    public function getMonthlyReport(int $year, int $month): array
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        $daysInMonth = (int)date('t', strtotime($startDate));

        $summarySql = "SELECT 
                           COALESCE(SUM(s.challan_count), 0) as total_challans, 
                           COALESCE(SUM(s.total_fine), 0.00) as total_amount, 
                           COUNT(DISTINCT s.challan_date) as active_days, 
                           COUNT(DISTINCT s.sector_id) as active_sectors 
                       FROM `daily_sector_summaries` s 
                       WHERE s.challan_date BETWEEN :start_date AND :end_date";

        $summary = Database::fetchOne($summarySql, [':start_date' => $startDate, ':end_date' => $endDate]);

        $offSummarySql = "SELECT COUNT(DISTINCT o.officer_id) as active_officers 
                          FROM `daily_officer_summaries` o 
                          WHERE o.challan_date BETWEEN :start_date AND :end_date";
        $offSummary = Database::fetchOne($offSummarySql, [':start_date' => $startDate, ':end_date' => $endDate]);

        $dailyBreakdownSql = "SELECT 
                                  s.challan_date, 
                                  SUM(s.challan_count) as total_challans, 
                                  COALESCE(SUM(s.total_fine), 0.00) as total_amount, 
                                  (SELECT COUNT(DISTINCT officer_id) FROM daily_officer_summaries WHERE challan_date = s.challan_date) as officer_count, 
                                  COUNT(DISTINCT s.sector_id) as sector_count 
                              FROM `daily_sector_summaries` s 
                              WHERE s.challan_date BETWEEN :start_date AND :end_date 
                              GROUP BY s.challan_date 
                              ORDER BY s.challan_date ASC";

        $dailyBreakdown = Database::query($dailyBreakdownSql, [':start_date' => $startDate, ':end_date' => $endDate]);

        $totalChallans = (int)($summary['total_challans'] ?? 0);
        $totalAmount = (float)($summary['total_amount'] ?? 0.00);
        $activeDays = (int)($summary['active_days'] ?? 0);
        $activeOfficers = (int)($offSummary['active_officers'] ?? 0);
        $activeSectors = (int)($summary['active_sectors'] ?? 0);
        $avgDailyChallans = $activeDays > 0 ? round($totalChallans / $activeDays, 1) : 0.0;

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => date('F Y', strtotime($startDate)),
            'days_in_month' => $daysInMonth,
            'avg_daily_challans' => $avgDailyChallans,
            'total_challans' => $totalChallans,
            'total_amount' => $totalAmount,
            'active_days' => $activeDays,
            'active_officers' => $activeOfficers,
            'active_sectors' => $activeSectors,
            'summary' => [
                'total_challans' => $totalChallans,
                'total_amount' => $totalAmount,
                'active_days' => $activeDays,
                'active_officers' => $activeOfficers,
                'active_sectors' => $activeSectors,
                'avg_daily_challans' => $avgDailyChallans,
            ],
            'daily_breakdown' => $dailyBreakdown,
        ];
    }

    // Officer-Wise Performance Report
    public function getOfficerReport(?string $dateFrom = null, ?string $dateTo = null, $officerIds = null, ?string $search = null, bool $excludeIncharges = false): array
    {
        $where = ["1=1"];
        $params = [];

        if ($excludeIncharges) {
            $where[] = "o.id NOT IN (SELECT DISTINCT officer_id FROM sector_incharge_assignments WHERE status != 'CANCELLED')";
        }

        $dateWhere = "";
        if (!empty($dateFrom) && !empty($dateTo)) {
            $dateWhere = "AND s.challan_date BETWEEN :date_from AND :date_to";
            $params[':date_from'] = $dateFrom;
            $params[':date_to'] = $dateTo;
        } elseif (!empty($dateFrom)) {
            $dateWhere = "AND s.challan_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        } elseif (!empty($dateTo)) {
            $dateWhere = "AND s.challan_date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $cleanOfficerIds = [];
        if (!empty($officerIds)) {
            if (!is_array($officerIds)) {
                $officerIds = [$officerIds];
            }
            $cleanOfficerIds = array_filter(array_map('intval', $officerIds));
            if (!empty($cleanOfficerIds)) {
                $inPlaceholders = [];
                foreach (array_values($cleanOfficerIds) as $idx => $id) {
                    $ph = ":off_id_" . $idx;
                    $inPlaceholders[] = $ph;
                    $params[$ph] = $id;
                }
                $where[] = "o.id IN (" . implode(',', $inPlaceholders) . ")";
            }
        }

        $search = trim((string)($search ?? ''));
        $hasSearch = !empty($search);
        $hasOfficerFilter = !empty($cleanOfficerIds);

        if ($hasSearch) {
            $searchTerms = array_filter(array_map('trim', preg_split('/[\s,]+/', $search)));
            if (!empty($searchTerms)) {
                $wordConditions = [];
                foreach (array_values($searchTerms) as $idx => $term) {
                    if ($term === '') continue;
                    $p1 = ":search_{$idx}_name";
                    $p2 = ":search_{$idx}_badge";
                    $p3 = ":search_{$idx}_desig";
                    $p4 = ":search_{$idx}_sec";
                    $wordConditions[] = "(o.officer_name LIKE {$p1} OR o.badge_number LIKE {$p2} OR o.designation LIKE {$p3} OR sec.sector_name LIKE {$p4})";
                    $val = '%' . $term . '%';
                    $params[$p1] = $val;
                    $params[$p2] = $val;
                    $params[$p3] = $val;
                    $params[$p4] = $val;
                }
                if (!empty($wordConditions)) {
                    $where[] = "(" . implode(' AND ', $wordConditions) . ")";
                }
            }
        }

        if (!$hasSearch && !$hasOfficerFilter) {
            $where[] = "s.officer_id IS NOT NULL";
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    o.id as officer_id, 
                    o.badge_number,
                    o.badge_number as belt_no, 
                    o.officer_name, 
                    o.designation,
                    o.designation as `rank`,
                    sec.sector_name as current_sector_name,
                    COUNT(DISTINCT s.challan_date) as active_days, 
                    COALESCE(SUM(s.challan_count), 0) as total_challans, 
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                FROM `officers` o 
                LEFT JOIN `sectors` sec ON o.current_sector_id = sec.id 
                LEFT JOIN `daily_officer_summaries` s ON s.officer_id = o.id {$dateWhere}
                WHERE {$whereClause} 
                GROUP BY o.id, o.badge_number, o.officer_name, o.designation, sec.sector_name 
                ORDER BY total_challans DESC, o.officer_name ASC";

        $rows = Database::query($sql, $params);
        $reportDays = 0;
        if (!empty($dateFrom) && !empty($dateTo)) {
            $reportDays = max(1, (int)round((strtotime($dateTo) - strtotime($dateFrom)) / 86400) + 1);
        } elseif (!empty($dateFrom)) {
            $reportDays = max(1, (int)round((strtotime(date('Y-m-d')) - strtotime($dateFrom)) / 86400) + 1);
        } elseif (!empty($dateTo)) {
            $reportDays = (int)date('d', strtotime($dateTo));
        } else {
            $reportDays = (int)date('t');
        }

        foreach ($rows as &$r) {
            $r['belt_no'] = $r['badge_number'] ?? 'N/A';
            $r['rank'] = $r['designation'] ?? 'Traffic Warden';
            $r['active_days'] = (int)($r['active_days'] ?? 0);
            $r['total_challans'] = (int)($r['total_challans'] ?? 0);
            $r['total_amount'] = (float)($r['total_amount'] ?? 0.00);
            $r['avg_per_day'] = $reportDays > 0 ? round($r['total_challans'] / $reportDays, 1) : 0.0;
            $r['current_sector_name'] = $r['current_sector_name'] ?? 'Unassigned';
            $r['top_offense'] = 'General';
        }
        unset($r);

        return $rows;
    }

    public function getOfficerReportPaginated(?string $dateFrom = null, ?string $dateTo = null, $officerIds = null, ?string $search = null, int $page = 1, int $limit = 25, bool $excludeIncharges = false): array
    {
        $where = ["1=1"];
        $params = [];

        if ($excludeIncharges) {
            $where[] = "o.id NOT IN (SELECT DISTINCT officer_id FROM sector_incharge_assignments WHERE status != 'CANCELLED')";
        }

        $dateWhere = "";
        if (!empty($dateFrom) && !empty($dateTo)) {
            $dateWhere = "AND s.challan_date BETWEEN :date_from AND :date_to";
            $params[':date_from'] = $dateFrom;
            $params[':date_to'] = $dateTo;
        } elseif (!empty($dateFrom)) {
            $dateWhere = "AND s.challan_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        } elseif (!empty($dateTo)) {
            $dateWhere = "AND s.challan_date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $cleanOfficerIds = [];
        if (!empty($officerIds)) {
            if (!is_array($officerIds)) {
                $officerIds = [$officerIds];
            }
            $cleanOfficerIds = array_filter(array_map('intval', $officerIds));
            if (!empty($cleanOfficerIds)) {
                $inPlaceholders = [];
                foreach (array_values($cleanOfficerIds) as $idx => $id) {
                    $ph = ":off_id_" . $idx;
                    $inPlaceholders[] = $ph;
                    $params[$ph] = $id;
                }
                $where[] = "o.id IN (" . implode(',', $inPlaceholders) . ")";
            }
        }

        $search = trim((string)($search ?? ''));
        $hasSearch = !empty($search);
        $hasOfficerFilter = !empty($cleanOfficerIds);

        if ($hasSearch) {
            $searchTerms = array_filter(array_map('trim', preg_split('/[\s,]+/', $search)));
            if (!empty($searchTerms)) {
                $wordConditions = [];
                foreach (array_values($searchTerms) as $idx => $term) {
                    if ($term === '') continue;
                    $p1 = ":search_{$idx}_name";
                    $p2 = ":search_{$idx}_badge";
                    $p3 = ":search_{$idx}_desig";
                    $p4 = ":search_{$idx}_sec";
                    $wordConditions[] = "(o.officer_name LIKE {$p1} OR o.badge_number LIKE {$p2} OR o.designation LIKE {$p3} OR sec.sector_name LIKE {$p4})";
                    $val = '%' . $term . '%';
                    $params[$p1] = $val;
                    $params[$p2] = $val;
                    $params[$p3] = $val;
                    $params[$p4] = $val;
                }
                if (!empty($wordConditions)) {
                    $where[] = "(" . implode(' AND ', $wordConditions) . ")";
                }
            }
        }

        if (!$hasSearch && !$hasOfficerFilter) {
            $where[] = "s.officer_id IS NOT NULL";
        }

        $whereClause = implode(' AND ', $where);
        $limit = max(1, min(100, $limit));
        $page = max(1, $page);

        $countSql = "SELECT COUNT(DISTINCT o.id) as total_count
                     FROM `officers` o 
                     LEFT JOIN `sectors` sec ON o.current_sector_id = sec.id 
                     LEFT JOIN `daily_officer_summaries` s ON s.officer_id = o.id {$dateWhere}
                     WHERE {$whereClause}";
        
        $countRow = Database::fetchOne($countSql, $params);
        $totalRecords = (int)($countRow['total_count'] ?? 0);
        $totalPages = $totalRecords > 0 ? (int)ceil($totalRecords / $limit) : 1;
        if ($page > $totalPages) $page = $totalPages;
        $offset = ($page - 1) * $limit;

        $sql = "SELECT 
                    o.id as officer_id, 
                    o.badge_number,
                    o.badge_number as belt_no, 
                    o.officer_name, 
                    o.designation,
                    o.designation as `rank`,
                    sec.sector_name as current_sector_name,
                    COUNT(DISTINCT s.challan_date) as active_days, 
                    COALESCE(SUM(s.challan_count), 0) as total_challans, 
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                FROM `officers` o 
                LEFT JOIN `sectors` sec ON o.current_sector_id = sec.id 
                LEFT JOIN `daily_officer_summaries` s ON s.officer_id = o.id {$dateWhere}
                WHERE {$whereClause} 
                GROUP BY o.id, o.badge_number, o.officer_name, o.designation, sec.sector_name 
                ORDER BY total_challans DESC, o.officer_name ASC
                LIMIT {$limit} OFFSET {$offset}";

        $rows = Database::query($sql, $params);
        $reportDays = 0;
        if (!empty($dateFrom) && !empty($dateTo)) {
            $reportDays = max(1, (int)round((strtotime($dateTo) - strtotime($dateFrom)) / 86400) + 1);
        } elseif (!empty($dateFrom)) {
            $reportDays = max(1, (int)round((strtotime(date('Y-m-d')) - strtotime($dateFrom)) / 86400) + 1);
        } elseif (!empty($dateTo)) {
            $reportDays = (int)date('d', strtotime($dateTo));
        } else {
            $reportDays = (int)date('t');
        }

        foreach ($rows as &$r) {
            $r['belt_no'] = $r['badge_number'] ?? 'N/A';
            $r['rank'] = $r['designation'] ?? 'Traffic Warden';
            $r['active_days'] = (int)($r['active_days'] ?? 0);
            $r['total_challans'] = (int)($r['total_challans'] ?? 0);
            $r['total_amount'] = (float)($r['total_amount'] ?? 0.00);
            $r['avg_per_day'] = $reportDays > 0 ? round($r['total_challans'] / $reportDays, 1) : 0.0;
            $r['current_sector_name'] = $r['current_sector_name'] ?? 'Unassigned';
            $r['top_offense'] = 'General';
        }
        unset($r);

        return [
            'data' => $rows,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total_records' => $totalRecords,
                'total_pages' => $totalPages,
            ]
        ];
    }

    // Sector-Wise Performance Report
    public function getSectorReport(?string $dateFrom = null, ?string $dateTo = null, $sectorId = null, $circleId = null): array
    {
        $where = ["1=1"];
        $params = [];

        if (!empty($dateFrom)) {
            $where[] = "s.challan_date >= :date_from";
            $params[':date_from'] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $where[] = "s.challan_date <= :date_to";
            $params[':date_to'] = $dateTo;
        }

        $circleIds = [];
        if (is_array($circleId)) {
            $circleIds = array_filter(array_map('intval', $circleId));
        } elseif (!empty($circleId) && (int)$circleId > 0) {
            $circleIds = [(int)$circleId];
        }
        if (!empty($circleIds)) {
            $cPlaceholders = [];
            foreach (array_values($circleIds) as $idx => $cId) {
                $pName = ":circle_id_{$idx}";
                $cPlaceholders[] = $pName;
                $params[$pName] = $cId;
            }
            $where[] = "sec.circle_id IN (" . implode(', ', $cPlaceholders) . ")";
        }

        $sectorIds = [];
        if (is_array($sectorId)) {
            $sectorIds = array_filter(array_map('intval', $sectorId));
        } elseif (!empty($sectorId) && (int)$sectorId > 0) {
            $sectorIds = [(int)$sectorId];
        }
        if (!empty($sectorIds)) {
            $sPlaceholders = [];
            foreach (array_values($sectorIds) as $idx => $sId) {
                $pName = ":sector_id_{$idx}";
                $sPlaceholders[] = $pName;
                $params[$pName] = $sId;
            }
            $where[] = "s.sector_id IN (" . implode(', ', $sPlaceholders) . ")";
        }

        $subWhere = ["sector_id = sec.id"];
        $subParams = [];
        if (!empty($dateFrom)) {
            $subWhere[] = "challan_date >= :sub_df";
            $subParams[':sub_df'] = $dateFrom;
        }
        if (!empty($dateTo)) {
            $subWhere[] = "challan_date <= :sub_dt";
            $subParams[':sub_dt'] = $dateTo;
        }
        $subWhereClause = implode(' AND ', $subWhere);
        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    sec.id as sector_id, 
                    sec.sector_code, 
                    sec.sector_code as code,
                    sec.sector_name, 
                    cir.circle_name,
                    (SELECT COUNT(DISTINCT officer_id) FROM daily_officer_summaries WHERE {$subWhereClause}) as active_officers,
                    COUNT(DISTINCT s.challan_date) as active_days,
                    SUM(s.challan_count) as total_challans, 
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount 
                FROM `daily_sector_summaries` s 
                JOIN `sectors` sec ON s.sector_id = sec.id 
                LEFT JOIN `circles` cir ON sec.circle_id = cir.id
                WHERE {$whereClause} 
                GROUP BY sec.id, sec.sector_code, sec.sector_name, cir.circle_name 
                ORDER BY COALESCE(cir.circle_name, 'Other') ASC, total_challans DESC";

        $rows = Database::query($sql, array_merge($params, $subParams));
        $isMultiDay = !empty($dateFrom) && !empty($dateTo) && $dateFrom !== $dateTo;

        foreach ($rows as &$r) {
            $r['code'] = $r['sector_code'] ?? 'N/A';
            $r['name'] = $r['sector_name'] ?? 'N/A';
            $r['description'] = !empty($r['circle_name']) ? "Circle: {$r['circle_name']}" : '';
            $r['active_officers'] = (int)($r['active_officers'] ?? 0);
            $r['active_days'] = (int)($r['active_days'] ?? 0);
            $r['total_challans'] = (int)($r['total_challans'] ?? 0);
            $r['total_amount'] = (float)($r['total_amount'] ?? 0.00);

            // Per Day Avg / Warden = Total Challans / (Active Wardens * Active Days)
            $r['per_day_avg_per_officer'] = ($r['active_officers'] * $r['active_days']) > 0 
                ? round($r['total_challans'] / ($r['active_officers'] * $r['active_days']), 1) 
                : 0.0;

            // Overall Avg / Warden = Total Challans / Active Wardens
            $r['avg_per_officer'] = $r['active_officers'] > 0 
                ? round($r['total_challans'] / $r['active_officers'], 1) 
                : 0.0;

            $r['top_offense'] = 'General';
            $r['daily_breakdown'] = [];

            if ($isMultiDay) {
                $sqlDaily = "SELECT 
                                s.challan_date,
                                SUM(s.challan_count) as total_challans,
                                COALESCE(SUM(s.total_fine), 0.00) as total_amount,
                                (SELECT COUNT(DISTINCT officer_id) FROM daily_officer_summaries WHERE sector_id = s.sector_id AND challan_date = s.challan_date) as active_officers
                            FROM daily_sector_summaries s
                            WHERE s.sector_id = :sec_id AND s.challan_date BETWEEN :df AND :dt
                            GROUP BY s.sector_id, s.challan_date
                            ORDER BY s.challan_date ASC";

                $dailyRows = Database::query($sqlDaily, [
                    ':sec_id' => $r['sector_id'],
                    ':df'     => $dateFrom,
                    ':dt'     => $dateTo,
                ]);

                foreach ($dailyRows as &$d) {
                    $dAct = (int)($d['active_officers'] ?? 0);
                    $dChall = (int)($d['total_challans'] ?? 0);
                    $d['formatted_date'] = date('d M Y', strtotime($d['challan_date']));
                    $d['active_officers'] = $dAct;
                    $d['total_challans'] = $dChall;
                    $d['total_amount'] = (float)($d['total_amount'] ?? 0.00);
                    $d['per_day_avg_per_officer'] = $dAct > 0 ? round($dChall / $dAct, 1) : 0.0;
                    $d['avg_per_officer'] = $dAct > 0 ? round($dChall / $dAct, 1) : 0.0;
                }
                unset($d);
                $r['daily_breakdown'] = $dailyRows;
            }
        }
        unset($r);

        return $rows;
    }

    // Current Month Officers Performance Breakdown per Sector
    public function getCurrentMonthOfficersBySector(int $year = 0, int $month = 0): array
    {
        if ($year <= 0) $year = (int)date('Y');
        if ($month <= 0) $month = (int)date('m');

        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));

        $sql = "SELECT 
                    s.sector_id,
                    o.id as officer_id,
                    o.badge_number as belt_no,
                    o.officer_name,
                    SUM(s.challan_count) as total_challans,
                    COALESCE(SUM(s.total_fine), 0.00) as total_amount,
                    COUNT(DISTINCT s.challan_date) as active_days
                FROM `daily_officer_summaries` s
                JOIN `officers` o ON s.officer_id = o.id
                WHERE s.challan_date BETWEEN :start_date AND :end_date
                GROUP BY s.sector_id, o.id, o.badge_number, o.officer_name
                ORDER BY s.sector_id, total_challans DESC, o.officer_name ASC";

        $rows = Database::query($sql, [':start_date' => $startDate, ':end_date' => $endDate]);

        $result = [];
        foreach ($rows as $r) {
            $sId = (int)$r['sector_id'];
            $actDays = (int)$r['active_days'];
            $totChallans = (int)$r['total_challans'];

            $result[$sId][] = [
                'officer_id' => (int)$r['officer_id'],
                'belt_no' => $r['belt_no'],
                'officer_name' => $r['officer_name'],
                'total_challans' => $totChallans,
                'total_amount' => (float)$r['total_amount'],
                'active_days' => $actDays,
                'avg_per_day' => $actDays > 0 ? round($totChallans / $actDays, 1) : 0.0,
            ];
        }

        return $result;
    }

    // Monthly Performance Cross-Tabulation Matrix (Day 1..31 Grid)
    public function getMonthlyMatrix(int $year, int $month, string $groupBy = 'officer', array $sectorIds = [], string $sortBy = 'challans'): array
    {
        $startDate = sprintf('%04d-%02d-01', $year, $month);
        $endDate = date('Y-m-t', strtotime($startDate));
        $daysInMonth = (int)date('t', strtotime($startDate));

        $validSectorIds = array_values(array_unique(array_filter(array_map('intval', (array)$sectorIds), fn($id) => $id > 0)));

        if ($groupBy === 'sector') {
            if (!empty($validSectorIds)) {
                $inPlaceholders = implode(',', array_fill(0, count($validSectorIds), '?'));
                $entitySql = "SELECT DISTINCT sec.id as entity_id, sec.sector_code as entity_code, sec.sector_name as entity_name, 'Sector' as entity_type 
                              FROM `daily_sector_summaries` s 
                              JOIN `sectors` sec ON s.sector_id = sec.id 
                              WHERE s.challan_date BETWEEN ? AND ? AND s.sector_id IN ({$inPlaceholders}) 
                              ORDER BY sec.sector_name ASC";
                $dataSql = "SELECT s.sector_id as entity_id, DAY(s.challan_date) as day_num, SUM(s.challan_count) as cnt, SUM(s.total_fine) as amount 
                            FROM `daily_sector_summaries` s 
                            WHERE s.challan_date BETWEEN ? AND ? AND s.sector_id IN ({$inPlaceholders}) 
                            GROUP BY s.sector_id, DAY(s.challan_date)";
                $entityParams = array_merge([$startDate, $endDate], $validSectorIds);
                $dataParams = array_merge([$startDate, $endDate], $validSectorIds);
            } else {
                $entitySql = "SELECT DISTINCT sec.id as entity_id, sec.sector_code as entity_code, sec.sector_name as entity_name, 'Sector' as entity_type 
                              FROM `daily_sector_summaries` s 
                              JOIN `sectors` sec ON s.sector_id = sec.id 
                              WHERE s.challan_date BETWEEN ? AND ? 
                              ORDER BY sec.sector_name ASC";
                $dataSql = "SELECT s.sector_id as entity_id, DAY(s.challan_date) as day_num, SUM(s.challan_count) as cnt, SUM(s.total_fine) as amount 
                            FROM `daily_sector_summaries` s 
                            WHERE s.challan_date BETWEEN ? AND ? 
                            GROUP BY s.sector_id, DAY(s.challan_date)";
                $entityParams = [$startDate, $endDate];
                $dataParams = [$startDate, $endDate];
            }
        } else {
            if (!empty($validSectorIds)) {
                $inPlaceholders = implode(',', array_fill(0, count($validSectorIds), '?'));
                $entitySql = "SELECT DISTINCT 
                                  o.id as entity_id, 
                                  o.badge_number as entity_code, 
                                  o.officer_name as entity_name, 
                                  o.designation as entity_type,
                                  sec.id as sector_id,
                                  sec.sector_code,
                                  sec.sector_name
                              FROM `daily_officer_summaries` s 
                              JOIN `officers` o ON s.officer_id = o.id 
                              JOIN `sectors` sec ON s.sector_id = sec.id
                              WHERE s.challan_date BETWEEN ? AND ? AND s.sector_id IN ({$inPlaceholders}) 
                              ORDER BY sec.sector_name ASC, o.officer_name ASC";
                $dataSql = "SELECT s.sector_id, s.officer_id as entity_id, DAY(s.challan_date) as day_num, SUM(s.challan_count) as cnt, SUM(s.total_fine) as amount 
                            FROM `daily_officer_summaries` s 
                            WHERE s.challan_date BETWEEN ? AND ? AND s.sector_id IN ({$inPlaceholders}) 
                            GROUP BY s.sector_id, s.officer_id, DAY(s.challan_date)";
                
                $entityParams = array_merge([$startDate, $endDate], $validSectorIds);
                $dataParams = array_merge([$startDate, $endDate], $validSectorIds);
            } else {
                $entitySql = "SELECT DISTINCT 
                                  o.id as entity_id, 
                                  o.badge_number as entity_code, 
                                  o.officer_name as entity_name, 
                                  o.designation as entity_type,
                                  sec.id as sector_id,
                                  sec.sector_code,
                                  sec.sector_name
                              FROM `daily_officer_summaries` s 
                              JOIN `officers` o ON s.officer_id = o.id 
                              JOIN `sectors` sec ON s.sector_id = sec.id
                              WHERE s.challan_date BETWEEN ? AND ? 
                              ORDER BY sec.sector_name ASC, o.officer_name ASC";
                $dataSql = "SELECT s.sector_id, s.officer_id as entity_id, DAY(s.challan_date) as day_num, SUM(s.challan_count) as cnt, SUM(s.total_fine) as amount 
                            FROM `daily_officer_summaries` s 
                            WHERE s.challan_date BETWEEN ? AND ? 
                            GROUP BY s.sector_id, s.officer_id, DAY(s.challan_date)";
                $entityParams = [$startDate, $endDate];
                $dataParams = [$startDate, $endDate];
            }
        }

        $entities = Database::query($entitySql, $entityParams);
        $records = Database::query($dataSql, $dataParams);

        $matrixMap = [];
        foreach ($records as $r) {
            $secId = (int)($r['sector_id'] ?? 0);
            $eId = (int)$r['entity_id'];
            $day = (int)$r['day_num'];
            $matrixMap[$secId][$eId][$day] = [
                'count' => (int)$r['cnt'],
                'amount' => (float)$r['amount']
            ];
            $matrixMap[$eId][$day] = [
                'count' => (int)$r['cnt'],
                'amount' => (float)$r['amount']
            ];
        }

        $matrixRows = [];
        $dayTotals = array_fill(1, $daysInMonth, 0);
        $grandTotalCount = 0;
        $grandTotalAmount = 0.00;

        foreach ($entities as $e) {
            $eId = (int)$e['entity_id'];
            $secId = (int)($e['sector_id'] ?? 0);
            $rowDays = [];
            $rowTotalCount = 0;
            $rowTotalAmount = 0.00;

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $c = $matrixMap[$secId][$eId][$d]['count'] ?? ($matrixMap[$eId][$d]['count'] ?? 0);
                $amt = $matrixMap[$secId][$eId][$d]['amount'] ?? ($matrixMap[$eId][$d]['amount'] ?? 0.00);

                $rowDays[$d] = $c;
                $rowTotalCount += $c;
                $rowTotalAmount += $amt;
                $dayTotals[$d] += $c;
            }

            $matrixRows[] = [
                'entity_id' => $eId,
                'entity_code' => $e['entity_code'],
                'entity_name' => $e['entity_name'],
                'entity_type' => $e['entity_type'],
                'sector_id' => $secId,
                'sector_code' => $e['sector_code'] ?? '',
                'sector_name' => $e['sector_name'] ?? '',
                'days' => $rowDays,
                'total_count' => $rowTotalCount,
                'total_amount' => $rowTotalAmount,
            ];

            $grandTotalCount += $rowTotalCount;
            $grandTotalAmount += $rowTotalAmount;
        }

        $groupedMatrix = [];
        if ($groupBy === 'officer') {
            foreach ($matrixRows as $r) {
                $sId = $r['sector_id'];
                if (!isset($groupedMatrix[$sId])) {
                    $groupedMatrix[$sId] = [
                        'sector_id' => $sId,
                        'sector_name' => $r['sector_name'] ?: 'General Duty',
                        'sector_code' => $r['sector_code'],
                        'officers' => [],
                        'sector_total_count' => 0,
                        'sector_total_amount' => 0.00,
                    ];
                }
                $groupedMatrix[$sId]['officers'][] = $r;
                $groupedMatrix[$sId]['sector_total_count'] += $r['total_count'];
                $groupedMatrix[$sId]['sector_total_amount'] += $r['total_amount'];
            }

            foreach ($groupedMatrix as &$g) {
                if ($sortBy === 'challans' || $sortBy === 'count') {
                    usort($g['officers'], fn($a, $b) => ($b['total_count'] <=> $a['total_count']) ?: strnatcasecmp($a['entity_name'], $b['entity_name']));
                } else {
                    usort($g['officers'], fn($a, $b) => strnatcasecmp($a['entity_name'], $b['entity_name']));
                }
            }
            unset($g);

            if ($sortBy === 'challans' || $sortBy === 'count') {
                usort($groupedMatrix, fn($a, $b) => ($b['sector_total_count'] <=> $a['sector_total_count']) ?: strnatcasecmp($a['sector_name'], $b['sector_name']));
            } else {
                usort($groupedMatrix, fn($a, $b) => strnatcasecmp($a['sector_name'], $b['sector_name']));
            }
        }

        if ($sortBy === 'challans' || $sortBy === 'count') {
            usort($matrixRows, fn($a, $b) => ($b['total_count'] <=> $a['total_count']) ?: strnatcasecmp($a['entity_name'], $b['entity_name']));
        } else {
            usort($matrixRows, fn($a, $b) => strnatcasecmp($a['entity_name'], $b['entity_name']));
        }

        return [
            'year' => $year,
            'month' => $month,
            'month_name' => date('F Y', strtotime($startDate)),
            'days_in_month' => $daysInMonth,
            'group_by' => $groupBy,
            'sort_by' => $sortBy,
            'matrix' => $matrixRows,
            'grouped_matrix' => array_values($groupedMatrix),
            'day_totals' => $dayTotals,
            'grand_total_count' => $grandTotalCount,
            'grand_total_amount' => $grandTotalAmount,
        ];
    }

    // Single Officer Monthly Performance Cross-Tabulation Matrix
    public function getOfficerMonthlyMatrix(int $officerId, int $year = 0, int $month = 0, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $hasCustomDates = !empty($dateFrom) && !empty($dateTo);

        if ($hasCustomDates) {
            $startDate = $dateFrom;
            $endDate = $dateTo;
            $formattedMonthName = date('d M Y', strtotime($startDate)) . ' – ' . date('d M Y', strtotime($endDate));
            $daysInMonth = (int)date('t', strtotime($startDate));
            $startDay = (int)date('j', strtotime($startDate));
            $endDay = (int)date('j', strtotime($endDate));
            $reportDays = max(1, (int)round((strtotime($endDate) - strtotime($startDate)) / 86400) + 1);
        } else {
            if ($year <= 0) $year = (int)date('Y');
            if ($month <= 0) $month = (int)date('m');

            $startDate = sprintf('%04d-%02d-01', $year, $month);
            $endDate = date('Y-m-t', strtotime($startDate));
            $daysInMonth = (int)date('t', strtotime($startDate));
            $startDay = 1;
            $endDay = $daysInMonth;
            $formattedMonthName = date('F Y', strtotime($startDate));
            $reportDays = $daysInMonth;
        }

        $startMonthYear = date('Y-m', strtotime($startDate));
        $endMonthYear = date('Y-m', strtotime($endDate));
        $isMultiMonth = ($hasCustomDates && $startMonthYear !== $endMonthYear);

        $officer = Database::fetchOne(
            "SELECT o.id, o.badge_number as belt_no, o.officer_name, o.designation as `rank`, sec.sector_name as current_sector_name
             FROM `officers` o 
             LEFT JOIN `sectors` sec ON o.current_sector_id = sec.id 
             WHERE o.id = :id",
            [':id' => $officerId]
        );

        if (!$officer) {
            return ['error' => 'Officer not found'];
        }

        $monthsList = [];
        if ($isMultiMonth) {
            $currTS = strtotime(date('Y-m-01', strtotime($startDate)));
            $endMonthTS = strtotime(date('Y-m-01', strtotime($endDate)));

            while ($currTS <= $endMonthTS) {
                $mKey = date('Y-m', $currTS);
                $mName = date('F Y', $currTS);
                $daysInThisMonth = (int)date('t', $currTS);

                $mStart = ($mKey === date('Y-m', strtotime($startDate))) ? $startDate : date('Y-m-01', $currTS);
                $mEnd = ($mKey === date('Y-m', strtotime($endDate))) ? $endDate : date('Y-m-t', $currTS);

                $mStartDay = (int)date('j', strtotime($mStart));
                $mEndDay = (int)date('j', strtotime($mEnd));

                $dailyMapThisMonth = [];
                for ($d = 1; $d <= 31; $d++) {
                    $dailyMapThisMonth[$d] = [
                        'count' => 0,
                        'amount' => 0.00,
                        'in_range' => ($d >= $mStartDay && $d <= $mEndDay && $d <= $daysInThisMonth)
                    ];
                }

                $monthsList[$mKey] = [
                    'year' => (int)date('Y', $currTS),
                    'month' => (int)date('n', $currTS),
                    'month_key' => $mKey,
                    'month_name' => $mName,
                    'start_day' => $mStartDay,
                    'end_day' => $mEndDay,
                    'days_in_month' => $daysInThisMonth,
                    'daily' => $dailyMapThisMonth,
                    'total_count' => 0,
                    'total_amount' => 0.00,
                ];

                $currTS = strtotime('+1 month', $currTS);
            }

            $dailySql = "SELECT s.challan_date, DAY(s.challan_date) as day_num, SUM(s.challan_count) as cnt, COALESCE(SUM(s.total_fine), 0.00) as amount
                         FROM `daily_officer_summaries` s
                         WHERE s.officer_id = :officer_id AND s.challan_date BETWEEN :start_date AND :end_date
                         GROUP BY s.challan_date, DAY(s.challan_date)
                         ORDER BY s.challan_date ASC";
        } else {
            $dailySql = "SELECT DAY(s.challan_date) as day_num, SUM(s.challan_count) as cnt, COALESCE(SUM(s.total_fine), 0.00) as amount
                         FROM `daily_officer_summaries` s
                         WHERE s.officer_id = :officer_id AND s.challan_date BETWEEN :start_date AND :end_date
                         GROUP BY DAY(s.challan_date)";
        }

        $dailyRecords = Database::query($dailySql, [
            ':officer_id' => $officerId,
            ':start_date' => $startDate,
            ':end_date'   => $endDate,
        ]);

        $dailyMap = [];
        if (!$isMultiMonth) {
            for ($d = $startDay; $d <= $endDay; $d++) {
                $dailyMap[$d] = ['count' => 0, 'amount' => 0.00];
            }
        }

        $totalCount = 0;
        $totalAmount = 0.00;
        $activeDays = 0;

        foreach ($dailyRecords as $r) {
            $c = (int)$r['cnt'];
            $amt = (float)$r['amount'];

            if (!$isMultiMonth) {
                $d = (int)$r['day_num'];
                $dailyMap[$d] = ['count' => $c, 'amount' => $amt];
            } else {
                $cDate = $r['challan_date'];
                $mKey = date('Y-m', strtotime($cDate));
                $d = (int)$r['day_num'];

                if (isset($monthsList[$mKey])) {
                    $monthsList[$mKey]['daily'][$d]['count'] = $c;
                    $monthsList[$mKey]['daily'][$d]['amount'] = $amt;
                    $monthsList[$mKey]['total_count'] += $c;
                    $monthsList[$mKey]['total_amount'] += $amt;
                }
            }

            $totalCount += $c;
            $totalAmount += $amt;
            if ($c > 0) {
                $activeDays++;
            }
        }

        // 1. Said Officer's Vehicle Category Output Summary
        $vehicleSql = "SELECT c.vehicle_type, COUNT(DISTINCT c.id) as cnt, COALESCE(SUM(c.fine_amount), 0.00) as amount
                       FROM `challans` c
                       WHERE c.officer_id = :officer_id AND c.challan_date BETWEEN :start_date AND :end_date
                       GROUP BY c.vehicle_type
                       ORDER BY cnt DESC";
        $vehicleRecords = Database::query($vehicleSql, [
            ':officer_id' => $officerId,
            ':start_date' => $startDate,
            ':end_date'   => $endDate,
        ]);

        // Fallback to daily_vehicle_summaries if raw challans query returns empty (e.g. for pre-aggregated dates)
        if (empty($vehicleRecords)) {
            $fallbackVehicleSql = "SELECT v.vehicle_type, SUM(v.challan_count) as cnt, COALESCE(SUM(v.total_fine), 0.00) as amount
                                   FROM `daily_vehicle_summaries` v
                                   WHERE v.sector_id IN (SELECT sector_id FROM daily_officer_summaries WHERE officer_id = :officer_id AND challan_date BETWEEN :sub_start_date AND :sub_end_date)
                                     AND v.challan_date BETWEEN :start_date AND :end_date
                                   GROUP BY v.vehicle_type
                                   ORDER BY cnt DESC";
            $vehicleRecords = Database::query($fallbackVehicleSql, [
                ':officer_id'      => $officerId,
                ':sub_start_date' => $startDate,
                ':sub_end_date'   => $endDate,
                ':start_date'     => $startDate,
                ':end_date'       => $endDate,
            ]);
        }

        // 2. Said Officer's Violation Codes Breakdown per Vehicle Category
        $vcodeSql = "SELECT c.vehicle_type, vc.code AS violation_code_number, vc.name AS violation_code_name, COUNT(DISTINCT c.id) AS challan_count
                    FROM `challans` c
                    JOIN `challan_violation_codes` cvc ON c.id = cvc.challan_id
                    JOIN `violation_codes` vc ON cvc.violation_code_id = vc.id
                    WHERE c.officer_id = :officer_id AND c.challan_date BETWEEN :start_date AND :end_date
                    GROUP BY c.vehicle_type, vc.id, vc.code, vc.name
                    HAVING challan_count > 0
                    ORDER BY c.vehicle_type ASC, challan_count DESC";
        $vcodeRecords = Database::query($vcodeSql, [
            ':officer_id' => $officerId,
            ':start_date' => $startDate,
            ':end_date'   => $endDate,
        ]);

        $vcodesByVehicle = [];
        foreach ($vcodeRecords as $vr) {
            $vType = $vr['vehicle_type'] ?? 'General';
            $cNum = (int)$vr['violation_code_number'];
            $cCnt = (int)$vr['challan_count'];
            $vcodesByVehicle[$vType][] = [
                'code'          => $cNum,
                'code_number'   => $cNum,
                'name'          => $vr['violation_code_name'],
                'count'         => $cCnt,
                'challan_count' => $cCnt,
            ];
        }

        foreach ($vehicleRecords as &$vr) {
            $vType = $vr['vehicle_type'] ?? 'General';
            $vr['violation_codes'] = $vcodesByVehicle[$vType] ?? [];
        }
        unset($vr);

        $sectorSql = "SELECT sec.sector_name, SUM(s.challan_count) as cnt, COALESCE(SUM(s.total_fine), 0.00) as amount
                      FROM `daily_officer_summaries` s
                      JOIN `sectors` sec ON s.sector_id = sec.id
                      WHERE s.officer_id = :officer_id AND s.challan_date BETWEEN :start_date AND :end_date
                      GROUP BY sec.id, sec.sector_name
                      ORDER BY cnt DESC";
        $sectorRecords = Database::query($sectorSql, [
            ':officer_id' => $officerId,
            ':start_date' => $startDate,
            ':end_date'   => $endDate,
        ]);

        return [
            'officer'           => $officer,
            'year'              => $year,
            'month'             => $month,
            'date_from'         => $dateFrom,
            'date_to'           => $dateTo,
            'month_name'        => $formattedMonthName,
            'days_in_month'     => $daysInMonth,
            'is_multi_month'    => $isMultiMonth,
            'start_day'         => $startDay,
            'end_day'           => $endDay,
            'months_list'       => array_values($monthsList),
            'max_day'           => 31,
            'daily'             => $dailyMap,
            'total_count'       => $totalCount,
            'total_amount'      => $totalAmount,
            'active_days'       => $activeDays,
            'report_days'       => $reportDays,
            'avg_per_day'       => $reportDays > 0 ? round($totalCount / $reportDays, 1) : 0.0,
            'vehicle_breakdown' => $vehicleRecords,
            'sector_breakdown'  => $sectorRecords,
        ];
    }


    // Violation-Wise Distribution Analysis
    public function getViolationWiseReport(array $filters = []): array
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
        if (!empty($filters['sector_id'])) {
            $where[] = "c.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        }
        if (!empty($filters['officer_id'])) {
            $where[] = "c.officer_id = :officer_id";
            $params[':officer_id'] = (int)$filters['officer_id'];
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    vc.id AS violation_code_id,
                    vc.code AS violation_code_number,
                    vc.name AS violation_name,
                    COUNT(DISTINCT cvc.challan_id) AS distinct_challan_count,
                    COUNT(cvc.id) AS total_occurrences
                FROM `violation_codes` vc
                JOIN `challan_violation_codes` cvc ON vc.id = cvc.violation_code_id
                JOIN `challans` c ON cvc.challan_id = c.id
                WHERE {$whereClause}
                GROUP BY vc.id, vc.code, vc.name
                ORDER BY distinct_challan_count DESC, vc.code ASC";

        return Database::query($sql, $params);
    }

    /**
     * Violation Code vs Vehicle Category Cross-Tabulation Matrix
     */
    public function getViolationVehicleMatrix(array $filters = []): array
    {
        $dateFrom = !empty($filters['date_from']) ? $filters['date_from'] : date('Y-m-d');
        $dateTo   = !empty($filters['date_to']) ? $filters['date_to'] : date('Y-m-d');

        // 1. Fetch all registered violation codes for X-Axis columns (sorted by code number ASC)
        $masterCodes = Database::query("SELECT id, code, name FROM `violation_codes` ORDER BY `code` ASC");

        $where = ["c.challan_date BETWEEN :date_from AND :date_to"];
        $params = [
            ':date_from' => $dateFrom,
            ':date_to'   => $dateTo,
        ];

        // Filter 0: Specific Officer ID
        if (!empty($filters['officer_id']) && (int)$filters['officer_id'] > 0) {
            $where[] = "c.officer_id = :officer_id_exact";
            $params[':officer_id_exact'] = (int)$filters['officer_id'];
        }

        // Filter 1: Hot Search Officer (Name or Belt / Badge #)
        $searchVal = trim((string)($filters['search'] ?? $filters['officer_search'] ?? $filters['officer'] ?? ''));
        if (!empty($searchVal)) {
            $where[] = "(o.officer_name LIKE :search_wild OR o.badge_number LIKE :search_badge)";
            $params[':search_wild']  = '%' . $searchVal . '%';
            $params[':search_badge'] = '%' . $searchVal . '%';
        }

        // Filter 2: Circle Jurisdiction & Sector
        if (!empty($filters['sector_id'])) {
            $where[] = "c.sector_id = :sector_id";
            $params[':sector_id'] = (int)$filters['sector_id'];
        } elseif (!empty($filters['circle_id'])) {
            $where[] = "sec.circle_id = :circle_id";
            $params[':circle_id'] = (int)$filters['circle_id'];
        }

        $whereClause = implode(' AND ', $where);

        // Query matrix data grouped by vehicle_type and violation_code
        $sql = "SELECT 
                    c.vehicle_type,
                    vc.code AS code_number,
                    COUNT(DISTINCT c.id) AS challan_count,
                    COALESCE(SUM(c.fine_amount), 0.00) AS total_amount
                FROM `challans` c
                JOIN `challan_violation_codes` cvc ON c.id = cvc.challan_id
                JOIN `violation_codes` vc ON cvc.violation_code_id = vc.id
                JOIN `officers` o ON c.officer_id = o.id
                LEFT JOIN `sectors` sec ON c.sector_id = sec.id
                WHERE {$whereClause}
                GROUP BY c.vehicle_type, vc.code
                ORDER BY c.vehicle_type ASC, vc.code ASC";

        $matrixRows = Database::query($sql, $params);

        // Fetch vehicle category fine totals in this filter range
        $vTotalsSql = "SELECT c.vehicle_type, COUNT(DISTINCT c.id) as cnt, COALESCE(SUM(c.fine_amount), 0.00) as amount
                       FROM `challans` c
                       JOIN `officers` o ON c.officer_id = o.id
                       LEFT JOIN `sectors` sec ON c.sector_id = sec.id
                       WHERE {$whereClause}
                       GROUP BY c.vehicle_type
                       ORDER BY cnt DESC";
        $vTotalsRecords = Database::query($vTotalsSql, $params);

        // Organize matrix cells: [vehicle_type][code] => count and fine amount
        $matrixMap = [];
        $matrixFineMap = [];
        foreach ($matrixRows as $r) {
            $vType = $r['vehicle_type'] ?: 'General';
            $cNum  = (int)$r['code_number'];
            $matrixMap[$vType][$cNum]     = (int)$r['challan_count'];
            $matrixFineMap[$vType][$cNum] = (float)$r['total_amount'];
        }

        // Distinct list of vehicles found in dataset (plus any registered vehicle totals)
        $vehicleTypesMap = [];
        foreach ($vTotalsRecords as $vt) {
            $vType = $vt['vehicle_type'] ?: 'General';
            $vehicleTypesMap[$vType] = [
                'vehicle_type'   => $vType,
                'total_challans' => (int)$vt['cnt'],
                'total_amount'   => (float)$vt['amount'],
            ];
        }

        // Add any vehicles present in matrixMap if missing
        foreach (array_keys($matrixMap) as $vType) {
            if (!isset($vehicleTypesMap[$vType])) {
                $vehicleTypesMap[$vType] = [
                    'vehicle_type'   => $vType,
                    'total_challans' => 0,
                    'total_amount'   => 0.00,
                ];
            }
        }

        // Build vehicles array with codes breakdown
        $vehicles = [];
        $colTotals = [];
        $colFineTotals = [];
        foreach ($masterCodes as $mc) {
            $cNum = (int)$mc['code'];
            $colTotals[$cNum] = 0;
            $colFineTotals[$cNum] = 0.00;
        }

        $grandTotalChallans = 0;
        $grandTotalAmount = 0.00;

        foreach ($vehicleTypesMap as $vType => $info) {
            $codeCounts = [];
            $codeFines = [];
            $rowChallanSum = 0;
            foreach ($masterCodes as $mc) {
                $cNum = (int)$mc['code'];
                $cnt = $matrixMap[$vType][$cNum] ?? 0;
                $amt = $matrixFineMap[$vType][$cNum] ?? 0.00;
                $codeCounts[$cNum] = $cnt;
                $codeFines[$cNum]  = $amt;
                $colTotals[$cNum]     += $cnt;
                $colFineTotals[$cNum] += $amt;
                $rowChallanSum += $cnt;
            }

            // Use vehicle total from main query or row sum
            $finalChallans = max($info['total_challans'], $rowChallanSum);

            $vehicles[] = [
                'vehicle_type'   => $vType,
                'total_challans' => $finalChallans,
                'total_amount'   => $info['total_amount'],
                'code_counts'    => $codeCounts,
                'code_fines'     => $codeFines,
            ];

            $grandTotalChallans += $finalChallans;
            $grandTotalAmount   += $info['total_amount'];
        }

        $circleName = null;
        if (!empty($filters['circle_id'])) {
            $cirRow = Database::fetchOne("SELECT circle_name FROM circles WHERE id = :id", [':id' => (int)$filters['circle_id']]);
            $circleName = $cirRow['circle_name'] ?? null;
        }

        $sectorName = null;
        if (!empty($filters['sector_id'])) {
            $secRow = Database::fetchOne("SELECT sector_name FROM sectors WHERE id = :id", [':id' => (int)$filters['sector_id']]);
            $sectorName = $secRow['sector_name'] ?? null;
        }

        $officerName = null;
        $officerBelt = null;
        $officerRank = null;
        if (!empty($filters['officer_id'])) {
            $offRow = Database::fetchOne("SELECT officer_name, badge_number as belt_no, designation as `rank` FROM officers WHERE id = :id", [':id' => (int)$filters['officer_id']]);
            if ($offRow) {
                $officerName = $offRow['officer_name'] ?? null;
                $officerBelt = $offRow['belt_no'] ?? null;
                $officerRank = $offRow['rank'] ?? null;
            }
        }

        return [
            'codes'                => $masterCodes,
            'vehicles'             => $vehicles,
            'col_totals'           => $colTotals,
            'col_fine_totals'      => $colFineTotals,
            'grand_total_challans' => $grandTotalChallans,
            'grand_total_amount'   => $grandTotalAmount,
            'filters'              => [
                'date_from'    => $dateFrom,
                'date_to'      => $dateTo,
                'search'       => $filters['search'] ?? '',
                'circle_id'    => $filters['circle_id'] ?? null,
                'circle_name'  => $circleName,
                'sector_id'    => $filters['sector_id'] ?? null,
                'sector_name'  => $sectorName,
                'officer_id'   => $filters['officer_id'] ?? null,
                'officer_name' => $officerName,
                'officer_belt' => $officerBelt,
                'officer_rank' => $officerRank,
            ]
        ];
    }

    public function getDatewiseSectorViolationReport(?string $dateFrom = null, ?string $dateTo = null, $sectorId = null, $circleId = null, string $search = ''): array
    {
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

        $circleIds = [];
        if (is_array($circleId)) {
            $circleIds = array_filter(array_map('intval', $circleId));
        } elseif (!empty($circleId) && (int)$circleId > 0) {
            $circleIds = [(int)$circleId];
        }
        if (!empty($circleIds)) {
            $cPlaceholders = [];
            foreach (array_values($circleIds) as $idx => $cId) {
                $pName = ":circle_id_{$idx}";
                $cPlaceholders[] = $pName;
                $params[$pName] = $cId;
            }
            $where[] = "sec.circle_id IN (" . implode(', ', $cPlaceholders) . ")";
        }

        $sectorIds = [];
        if (is_array($sectorId)) {
            $sectorIds = array_filter(array_map('intval', $sectorId));
        } elseif (!empty($sectorId) && (int)$sectorId > 0) {
            $sectorIds = [(int)$sectorId];
        }
        if (!empty($sectorIds)) {
            $sPlaceholders = [];
            foreach (array_values($sectorIds) as $idx => $sId) {
                $pName = ":sector_id_{$idx}";
                $sPlaceholders[] = $pName;
                $params[$pName] = $sId;
            }
            $where[] = "c.sector_id IN (" . implode(', ', $sPlaceholders) . ")";
        }

        if (!empty($search)) {
            $where[] = "(sec.sector_name LIKE :search OR sec.sector_code LIKE :search OR cir.circle_name LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    c.challan_date,
                    sec.id as sector_id, 
                    sec.sector_code, 
                    sec.sector_name, 
                    cir.id as circle_id,
                    cir.circle_name,
                    COUNT(c.id) as total_psid,
                    COUNT(CASE WHEN (c.violation_code_id IS NOT NULL OR cvc.challan_id IS NOT NULL) THEN c.id END) as mapped_with_violation,
                    COUNT(CASE WHEN (c.violation_code_id IS NULL AND cvc.challan_id IS NULL) THEN c.id END) as mapped_without_violation,
                    COALESCE(SUM(c.fine_amount), 0.00) as total_amount
                FROM `challans` c
                JOIN `sectors` sec ON c.sector_id = sec.id
                LEFT JOIN `circles` cir ON sec.circle_id = cir.id
                LEFT JOIN (
                    SELECT DISTINCT challan_id FROM `challan_violation_codes`
                ) cvc ON c.id = cvc.challan_id
                WHERE {$whereClause}
                GROUP BY c.challan_date, sec.id, sec.sector_code, sec.sector_name, cir.id, cir.circle_name
                ORDER BY c.challan_date DESC, COALESCE(cir.circle_name, 'Other') ASC, sec.sector_name ASC";

        $rows = Database::query($sql, $params);

        $grandTotalPsid = 0;
        $grandMappedWith = 0;
        $grandMappedWithout = 0;
        $grandTotalAmount = 0.0;

        foreach ($rows as &$r) {
            $r['total_psid'] = (int)$r['total_psid'];
            $r['mapped_with_violation'] = (int)$r['mapped_with_violation'];
            $r['mapped_without_violation'] = (int)$r['mapped_without_violation'];
            $r['total_amount'] = (float)$r['total_amount'];
            $r['mapped_percentage'] = $r['total_psid'] > 0 ? round(($r['mapped_with_violation'] / $r['total_psid']) * 100, 1) : 0.0;
            $r['unmapped_percentage'] = $r['total_psid'] > 0 ? round(($r['mapped_without_violation'] / $r['total_psid']) * 100, 1) : 0.0;

            $grandTotalPsid += $r['total_psid'];
            $grandMappedWith += $r['mapped_with_violation'];
            $grandMappedWithout += $r['mapped_without_violation'];
            $grandTotalAmount += $r['total_amount'];
        }

        $grandMappedPct = $grandTotalPsid > 0 ? round(($grandMappedWith / $grandTotalPsid) * 100, 1) : 0.0;

        return [
            'rows' => $rows,
            'summary' => [
                'total_records' => count($rows),
                'grand_total_psid' => $grandTotalPsid,
                'grand_mapped_with' => $grandMappedWith,
                'grand_mapped_without' => $grandMappedWithout,
                'grand_mapped_percentage' => $grandMappedPct,
                'grand_total_amount' => $grandTotalAmount,
            ],
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'circle_id' => $circleId,
                'sector_id' => $sectorId,
                'search' => $search,
            ]
        ];
    }
}
