<?php
// app/Repositories/InchargeReportRepository.php

namespace App\Repositories;

use App\Core\Database;

class InchargeReportRepository
{
    public function getInchargePerformanceReport(
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $sectorId = null,
        ?int $circleId = null,
        array|int|null $officerIds = null,
        ?string $sort = 'circle_sector_perf',
        int $page = 1,
        int $perPage = 25
    ): array {
        $where = ["a.status != 'CANCELLED'"];
        $params = [];

        if (!empty($sectorId) && $sectorId > 0) {
            $where[] = "a.sector_id = :sector_id";
            $params[':sector_id'] = $sectorId;
        }

        if (!empty($circleId) && $circleId > 0) {
            $where[] = "a.circle_id = :circle_id";
            $params[':circle_id'] = $circleId;
        }

        if (!empty($officerIds)) {
            $idsClean = array_values(array_filter(array_map('intval', (array)$officerIds), fn($id) => $id > 0));
            if (!empty($idsClean)) {
                $inClause = implode(',', $idsClean);
                $where[] = "a.officer_id IN ({$inClause})";
            }
        }

        // Default date range if not specified: Current Month
        if (empty($dateFrom) && empty($dateTo)) {
            $dateFrom = date('Y-m-01');
            $dateTo   = date('Y-m-d');
        } elseif (!empty($dateFrom) && empty($dateTo)) {
            $dateTo = date('Y-m-d');
        } elseif (empty($dateFrom) && !empty($dateTo)) {
            $dateFrom = date('Y-m-01', strtotime($dateTo));
        }

        // Total days selected from filter (e.g. 10 days if 2026-11-01 to 2026-11-10)
        $selectedFilterDays = max(1, (int)round((strtotime($dateTo) - strtotime($dateFrom)) / 86400) + 1);

        // Filter assignments active during requested date range [dateFrom, dateTo]
        $where[] = "a.effective_from <= :date_to_filter";
        $where[] = "(a.effective_to IS NULL OR a.effective_to >= :date_from_filter)";
        $params[':date_from_filter'] = $dateFrom;
        $params[':date_to_filter']   = $dateTo;

        $whereClause = implode(' AND ', $where);

        $sql = "SELECT 
                    a.id as assignment_id,
                    a.sector_id,
                    a.circle_id,
                    a.officer_id,
                    a.effective_from,
                    a.effective_to,
                    a.status as assignment_status,
                    a.reason,
                    o.officer_name,
                    o.badge_number as belt_no,
                    o.designation as `rank`,
                    sec.sector_code,
                    sec.sector_name,
                    cir.circle_name
                FROM sector_incharge_assignments a
                JOIN officers o ON a.officer_id = o.id
                JOIN sectors sec ON a.sector_id = sec.id
                JOIN circles cir ON a.circle_id = cir.id
                WHERE {$whereClause}
                ORDER BY cir.id, sec.id, a.effective_from DESC";

        $assignments = Database::query($sql, $params);

        $results = [];
        $totalReportChallans = 0;
        $totalReportFine = 0.00;

        foreach ($assignments as $a) {
            // Determine exact overlap period [perfStart, perfEnd] for this incharge assignment
            $perfStart = max($dateFrom, $a['effective_from']);
            $perfEnd   = $dateTo;
            if (!empty($a['effective_to'])) {
                $perfEnd = min($dateTo, $a['effective_to']);
            }

            if (strtotime($perfStart) > strtotime($perfEnd)) {
                continue; // No overlap in period
            }

            // Aggregate personal performance of the selected officer from daily_officer_summaries for [perfStart, perfEnd]
            $sumSql = "SELECT 
                           COALESCE(SUM(s.challan_count), 0) as total_challans,
                           COALESCE(SUM(s.total_fine), 0.00) as total_fine,
                           COUNT(DISTINCT s.challan_date) as active_days
                       FROM daily_officer_summaries s
                       WHERE s.officer_id = :off_id
                         AND s.sector_id = :sec_id
                         AND s.challan_date BETWEEN :p_start AND :p_end";

            $sumRes = Database::fetchOne($sumSql, [
                ':off_id'  => $a['officer_id'],
                ':sec_id'  => $a['sector_id'],
                ':p_start' => $perfStart,
                ':p_end'   => $perfEnd,
            ]);

            $totChallans = (int)($sumRes['total_challans'] ?? 0);
            $totFine     = (float)($sumRes['total_fine'] ?? 0.00);
            $actDays     = (int)($sumRes['active_days'] ?? 0);

            // Days duration in assigned period
            $periodDays = max(1, (int)((strtotime($perfEnd) - strtotime($perfStart)) / 86400) + 1);
            // Average daily challans & fine: divided by total days selected from filter (not by active days)
            $avgDailyChallans = round($totChallans / $selectedFilterDays, 1);
            $avgDailyFine     = round($totFine / $selectedFilterDays, 2);

            $results[] = [
                'assignment_id'   => (int)$a['assignment_id'],
                'circle_name'     => $a['circle_name'],
                'sector_code'     => $a['sector_code'],
                'sector_name'     => $a['sector_name'],
                'sector_id'       => (int)$a['sector_id'],
                'officer_id'      => (int)$a['officer_id'],
                'officer_name'    => $a['officer_name'],
                'belt_no'         => $a['belt_no'] ?? 'N/A',
                'rank'            => $a['rank'] ?? 'Traffic Warden',
                'effective_from'  => $a['effective_from'],
                'effective_to'    => $a['effective_to'],
                'perf_start'      => $perfStart,
                'perf_end'        => $perfEnd,
                'period_display'  => date('d M Y', strtotime($perfStart)) . ' - ' . ($a['effective_to'] ? date('d M Y', strtotime($perfEnd)) : 'Present'),
                'total_challans'  => $totChallans,
                'total_fine'      => $totFine,
                'active_days'     => $actDays,
                'selected_days'   => $selectedFilterDays,
                'period_days'     => $periodDays,
                'avg_daily_challans' => $avgDailyChallans,
                'avg_daily_fine'     => $avgDailyFine,
            ];

            $totalReportChallans += $totChallans;
            $totalReportFine     += $totFine;
        }

        // Sorting
        $sortKey = !empty($sort) ? $sort : 'circle_sector_perf';
        usort($results, function($x, $y) use ($sortKey) {
            switch ($sortKey) {
                case 'challans_desc':
                    return ($y['total_challans'] <=> $x['total_challans'])
                        ?: ($y['total_fine'] <=> $x['total_fine'])
                        ?: strnatcasecmp($x['circle_name'], $y['circle_name'])
                        ?: strnatcasecmp($x['sector_name'], $y['sector_name']);

                case 'challans_asc':
                    return ($x['total_challans'] <=> $y['total_challans'])
                        ?: ($x['total_fine'] <=> $y['total_fine'])
                        ?: strnatcasecmp($x['circle_name'], $y['circle_name'])
                        ?: strnatcasecmp($x['sector_name'], $y['sector_name']);

                case 'fine_desc':
                    return ($y['total_fine'] <=> $x['total_fine'])
                        ?: ($y['total_challans'] <=> $x['total_challans'])
                        ?: strnatcasecmp($x['circle_name'], $y['circle_name'])
                        ?: strnatcasecmp($x['sector_name'], $y['sector_name']);

                case 'fine_asc':
                    return ($x['total_fine'] <=> $y['total_fine'])
                        ?: ($x['total_challans'] <=> $y['total_challans'])
                        ?: strnatcasecmp($x['circle_name'], $y['circle_name'])
                        ?: strnatcasecmp($x['sector_name'], $y['sector_name']);

                case 'sector_asc':
                    return strnatcasecmp($x['sector_name'], $y['sector_name'])
                        ?: strnatcasecmp($x['circle_name'], $y['circle_name'])
                        ?: ($y['total_challans'] <=> $x['total_challans']);

                case 'sector_desc':
                    return strnatcasecmp($y['sector_name'], $x['sector_name'])
                        ?: strnatcasecmp($x['circle_name'], $y['circle_name'])
                        ?: ($y['total_challans'] <=> $x['total_challans']);

                case 'circle_asc':
                    return strnatcasecmp($x['circle_name'], $y['circle_name'])
                        ?: strnatcasecmp($x['sector_name'], $y['sector_name'])
                        ?: ($y['total_challans'] <=> $x['total_challans']);

                case 'circle_desc':
                    return strnatcasecmp($y['circle_name'], $x['circle_name'])
                        ?: strnatcasecmp($x['sector_name'], $y['sector_name'])
                        ?: ($y['total_challans'] <=> $x['total_challans']);

                case 'officer_asc':
                    return strnatcasecmp($x['officer_name'], $y['officer_name']);

                case 'officer_desc':
                    return strnatcasecmp($y['officer_name'], $x['officer_name']);

                case 'days_desc':
                    return ($y['active_days'] <=> $x['active_days'])
                        ?: ($y['total_challans'] <=> $x['total_challans']);

                case 'days_asc':
                    return ($x['active_days'] <=> $y['active_days'])
                        ?: ($x['total_challans'] <=> $y['total_challans']);

                case 'default':
                case 'circle_sector_perf':
                default:
                    // Default: Arrange data by circle then sector name alphabetically then performance wise
                    return strnatcasecmp($x['circle_name'], $y['circle_name'])
                        ?: strnatcasecmp($x['sector_name'], $y['sector_name'])
                        ?: ($y['total_challans'] <=> $x['total_challans'])
                        ?: ($y['total_fine'] <=> $x['total_fine']);
            }
        });

        // Pagination
        $totalRecords = count($results);

        if ($perPage <= 0) {
            // Unpaginated full list (e.g. for PDF Export)
            $currentPage      = 1;
            $totalPages       = 1;
            $effectivePerPage = $totalRecords > 0 ? $totalRecords : 25;
            $paginatedData    = $results;
        } else {
            $effectivePerPage = $perPage;
            $totalPages       = max(1, (int)ceil($totalRecords / $effectivePerPage));
            $currentPage      = max(1, min($page, $totalPages));
            $offset           = ($currentPage - 1) * $effectivePerPage;
            $paginatedData    = array_slice($results, $offset, $effectivePerPage);
        }

        return [
            'date_from'             => $dateFrom,
            'date_to'               => $dateTo,
            'selected_days'         => $selectedFilterDays,
            'period_name'           => date('d M Y', strtotime($dateFrom)) . ' to ' . date('d M Y', strtotime($dateTo)),
            'total_incharges'       => $totalRecords,
            'total_report_challans' => $totalReportChallans,
            'total_report_fine'     => $totalReportFine,
            'sort'                  => $sortKey,
            'data'                  => $paginatedData,
            'all_data'              => $results,
            'pagination'            => [
                'current_page'  => $currentPage,
                'per_page'      => $effectivePerPage,
                'total_records' => $totalRecords,
                'total_pages'   => $totalPages,
            ],
        ];
    }

    public function getTopIncharges(int $limit = 5, array $filters = []): array
    {
        $report = $this->getInchargePerformanceReport(
            $filters['date_from'] ?? null,
            $filters['date_to'] ?? null,
            !empty($filters['sector_id']) ? (int)$filters['sector_id'] : null,
            null,
            null,
            'challans_desc',
            1,
            $limit
        );

        return $report['data'];
    }
}