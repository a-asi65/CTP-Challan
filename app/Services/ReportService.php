<?php
// app/Services/ReportService.php

namespace App\Services;

use App\Repositories\ReportRepository;

class ReportService
{
    private ReportRepository $repo;

    public function __construct()
    {
        $this->repo = new ReportRepository();
    }

    public function getExecutiveSummary(array $filters = []): array
    {
        $yesterdayStr = date('Y-m-d', strtotime('-1 day'));
        $monthVal = (int)date('m');
        $yearVal = !empty($filters['year']) ? (int)$filters['year'] : (int)date('Y');

        $yesterdayFilters = array_merge($filters, ['date_from' => $yesterdayStr, 'date_to' => $yesterdayStr]);
        unset($yesterdayFilters['month'], $yesterdayFilters['year']);

        $monthFilters = $filters;
        unset($monthFilters['date_from'], $monthFilters['date_to']);
        $monthFilters['month'] = $monthVal;
        $monthFilters['year'] = $yearVal;

        $yearFilters = $filters;
        unset($yearFilters['date_from'], $yearFilters['date_to'], $yearFilters['month']);
        $yearFilters['year'] = $yearVal;

        $yesterdayKPI = $this->repo->getExecutiveSummary($yesterdayFilters);
        $monthKPI = $this->repo->getExecutiveSummary($monthFilters);
        $yearKPI = $this->repo->getExecutiveSummary($yearFilters);
        $overallKPI = $this->repo->getExecutiveSummary($filters);

        return [
            'kpis' => [
                'yesterday_challans' => $yesterdayKPI['total_challans'],
                'yesterday_amount'   => $yesterdayKPI['total_amount'],
                'today_challans'     => $yesterdayKPI['total_challans'],
                'today_amount'       => $yesterdayKPI['total_amount'],
                'month_challans'     => $monthKPI['total_challans'],
                'month_amount'       => $monthKPI['total_amount'],
                'active_officers'    => $overallKPI['active_officers'],
                'year_challans'      => $yearKPI['total_challans'],
                'year_amount'        => $yearKPI['total_amount'],
                'overall_challans'   => $overallKPI['total_challans'],
                'overall_amount'     => $overallKPI['total_amount'],
            ],
            'top_officers' => $this->repo->getTopOfficers(10, $filters),
            'top_officers_non_incharge' => $this->repo->getTopOfficersExcludingIncharges(5, $filters),
            'sector_distribution' => $this->repo->getSectorDistribution($filters),
            'vehicle_distribution' => $this->repo->getVehicleAnalysis($filters),
            'date_trend' => $this->repo->getDateTrend($filters),
        ];
    }

    public function getTopOfficersExcludingIncharges(int $limit = 5, array $filters = []): array
    {
        return $this->repo->getTopOfficersExcludingIncharges($limit, $filters);
    }

    public function getDailyReport(string $date): array
    {
        return $this->repo->getDailyReport($date);
    }

    public function getDailyOfficersPaginated(string $date, int $page = 1, int $limit = 15, string $search = ''): array
    {
        return $this->repo->getDailyOfficersPaginated($date, $page, $limit, $search);
    }

    public function getDailyOfficerVehicleBreakdown(int $officerId, string $date): array
    {
        return $this->repo->getDailyOfficerVehicleBreakdown($officerId, $date);
    }

    public function getOfficerVehicleBreakdownDateRange(int $officerId, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        return $this->repo->getOfficerVehicleBreakdownDateRange($officerId, $dateFrom, $dateTo);
    }

    public function getSectorDetailReportDateRange(int $sectorId, string $dateFrom, string $dateTo): array
    {
        return $this->repo->getSectorDetailReportDateRange($sectorId, $dateFrom, $dateTo);
    }

    public function getSectorDetailReport(int $sectorId, string $date = '', int $year = 0, int $month = 0): array
    {
        return $this->repo->getSectorDetailReport($sectorId, $date, $year, $month);
    }

    public function getMonthlyReport(int $year, int $month): array
    {
        return $this->repo->getMonthlyReport($year, $month);
    }

    public function getOfficerReport(?string $dateFrom = null, ?string $dateTo = null, $officerIds = null, ?string $search = null, bool $excludeIncharges = false): array
    {
        return $this->repo->getOfficerReport($dateFrom, $dateTo, $officerIds, $search, $excludeIncharges);
    }

    public function getOfficerReportPaginated(?string $dateFrom = null, ?string $dateTo = null, $officerIds = null, ?string $search = null, int $page = 1, int $limit = 25, bool $excludeIncharges = false): array
    {
        return $this->repo->getOfficerReportPaginated($dateFrom, $dateTo, $officerIds, $search, $page, $limit, $excludeIncharges);
    }

    public function getSectorReport(?string $dateFrom = null, ?string $dateTo = null, $sectorId = null, $circleId = null): array
    {
        return $this->repo->getSectorReport($dateFrom, $dateTo, $sectorId, $circleId);
    }

    public function getCurrentMonthOfficersBySector(int $year = 0, int $month = 0): array
    {
        return $this->repo->getCurrentMonthOfficersBySector($year, $month);
    }

    public function getMonthlyMatrix(int $year, int $month, string $groupBy = 'officer', array $sectorIds = [], string $sortBy = 'challans'): array
    {
        return $this->repo->getMonthlyMatrix($year, $month, $groupBy, $sectorIds, $sortBy);
    }

    public function getVehicleAnalysis(array $filters = []): array
    {
        return $this->repo->getVehicleAnalysis($filters);
    }

    public function getOfficerMonthlyMatrix(int $officerId, int $year = 0, int $month = 0, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        return $this->repo->getOfficerMonthlyMatrix($officerId, $year, $month, $dateFrom, $dateTo);
    }

    public function getViolationVehicleMatrix(array $filters = []): array
    {
        return $this->repo->getViolationVehicleMatrix($filters);
    }

    public function getDatewiseSectorViolationReport(?string $dateFrom = null, ?string $dateTo = null, $sectorId = null, $circleId = null, string $search = ''): array
    {
        return $this->repo->getDatewiseSectorViolationReport($dateFrom, $dateTo, $sectorId, $circleId, $search);
    }
}
