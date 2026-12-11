<?php
// app/Controllers/ReportController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ReportService;
use App\Repositories\ChallanRepository;
use App\Models\Officer;
use App\Models\Sector;
use App\Models\Circle;

class ReportController extends Controller
{
    private ReportService $reportService;
    private ChallanRepository $challanRepo;

    public function __construct()
    {
        parent::__construct();
        $this->reportService = new ReportService();
        $this->challanRepo = new ChallanRepository();
    }

    public function daily(): void
    {
        $this->requireAuth();
        $date = $this->request->get('date');
        if (empty($date)) {
            $latest = \App\Core\Database::fetchOne("SELECT MAX(challan_date) as max_date FROM `challans`");
            $date = $latest['max_date'] ?? date('Y-m-d');
        }
        $reportData = $this->reportService->getDailyReport($date);
        $initialOfficersPage = $this->reportService->getDailyOfficersPaginated($date, 1, 12, '');

        $this->render('reports/daily', [
            'title' => "Daily Performance Report - {$reportData['date']}",
            'date' => $reportData['date'],
            'report' => $reportData,
            'officersPaginated' => $initialOfficersPage,
        ]);
    }

    public function dailyOfficersAjax(): void
    {
        $this->requireAuth();
        $date = $this->request->get('date');
        if (empty($date)) {
            $latest = \App\Core\Database::fetchOne("SELECT MAX(challan_date) as max_date FROM `challans`");
            $date = $latest['max_date'] ?? date('Y-m-d');
        }

        $page = max(1, (int)($this->request->get('page') ?: 1));
        $limit = max(1, min(100, (int)($this->request->get('limit') ?: 12)));
        $search = trim((string)($this->request->get('search') ?? ''));

        $paginatedData = $this->reportService->getDailyOfficersPaginated($date, $page, $limit, $search);

        $this->json(array_merge(['status' => 'success', 'date' => $date], $paginatedData));
    }

    public function dailyOfficerDetailAjax(): void
    {
        $this->requireAuth();
        $officerId = (int)$this->request->get('officer_id');
        $date = $this->request->get('date');

        if (empty($date)) {
            $latest = \App\Core\Database::fetchOne("SELECT MAX(challan_date) as max_date FROM `challans`");
            $date = $latest['max_date'] ?? date('Y-m-d');
        }

        $vehicles = $this->reportService->getDailyOfficerVehicleBreakdown($officerId, $date);

        $this->json([
            'status' => 'success',
            'officer_id' => $officerId,
            'date' => $date,
            'vehicles' => $vehicles,
        ]);
    }

    public function monthly(): void
    {
        $this->requireAuth();
        $year = (int)($this->request->get('year') ?: date('Y'));
        $month = (int)($this->request->get('month') ?: date('m'));

        $reportData = $this->reportService->getMonthlyReport($year, $month);

        $this->render('reports/monthly', [
            'title' => "Monthly Summary Report - {$reportData['month_name']}",
            'year' => $year,
            'month' => $month,
            'report' => $reportData,
        ]);
    }

    public function officers(): void
    {
        $this->requireAuth();
        $dateFrom = $this->request->get('date_from');
        $dateTo = $this->request->get('date_to');

        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }
        
        $rawOfficerIds = $this->request->get('officer_ids') ?? $this->request->get('officer_id');
        $selectedOfficerIds = [];
        if (is_array($rawOfficerIds)) {
            $selectedOfficerIds = array_filter(array_map('intval', $rawOfficerIds));
        } elseif (is_numeric($rawOfficerIds)) {
            $selectedOfficerIds = [(int)$rawOfficerIds];
        } elseif (is_string($rawOfficerIds) && trim($rawOfficerIds) !== '') {
            $selectedOfficerIds = array_filter(array_map('intval', explode(',', $rawOfficerIds)));
        }

        $search = trim((string)($this->request->get('search') ?? ''));
        $page = max(1, (int)($this->request->get('page') ?: 1));
        $limit = max(1, min(100, (int)($this->request->get('per_page') ?: $this->request->get('limit') ?: 25)));
        $excludeIncharges = (bool)$this->request->get('exclude_incharges');

        $hasFilter = $this->request->get('filter') !== null || $this->request->get('applied') !== null || !empty($selectedOfficerIds) || $search !== '' || $excludeIncharges;

        $result = $hasFilter ? $this->reportService->getOfficerReportPaginated($dateFrom, $dateTo, $selectedOfficerIds, $search, $page, $limit, $excludeIncharges) : [
            'data' => [],
            'pagination' => [
                'current_page' => 1,
                'per_page' => $limit,
                'total_records' => 0,
                'total_pages' => 1,
            ]
        ];

        $allOfficers = Officer::all();

        $inchargeAssignments = \App\Core\Database::query("SELECT DISTINCT officer_id FROM sector_incharge_assignments WHERE status != 'CANCELLED'");
        $inchargeOfficerIds = array_values(array_filter(array_map('intval', array_column($inchargeAssignments, 'officer_id'))));

        $this->render('reports/officers', [
            'title'              => 'Officer Performance Report',
            'dateFrom'           => $dateFrom,
            'dateTo'             => $dateTo,
            'selectedOfficerIds' => $selectedOfficerIds,
            'search'             => $search,
            'hasFilter'          => $hasFilter,
            'officers'           => $result['data'],
            'pagination'         => $result['pagination'],
            'allOfficers'        => $allOfficers,
            'inchargeOfficerIds' => $inchargeOfficerIds,
            'excludeIncharges'   => $excludeIncharges,
        ]);
    }

    public function officersAjax(): void
    {
        $this->requireAuth();

        $dateFrom = $this->request->get('date_from');
        $dateTo = $this->request->get('date_to');

        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $rawOfficerIds = $this->request->get('officer_ids') ?? $this->request->get('officer_id');
        $selectedOfficerIds = [];
        if (is_array($rawOfficerIds)) {
            $selectedOfficerIds = array_filter(array_map('intval', $rawOfficerIds));
        } elseif (is_numeric($rawOfficerIds)) {
            $selectedOfficerIds = [(int)$rawOfficerIds];
        } elseif (is_string($rawOfficerIds) && trim($rawOfficerIds) !== '') {
            $selectedOfficerIds = array_filter(array_map('intval', explode(',', $rawOfficerIds)));
        }

        $search = trim((string)($this->request->get('search') ?? ''));
        $page = max(1, (int)($this->request->get('page') ?: 1));
        $limit = max(1, min(100, (int)($this->request->get('per_page') ?: $this->request->get('limit') ?: 25)));
        $excludeIncharges = (bool)$this->request->get('exclude_incharges');

        $hasFilter = $this->request->get('filter') !== null || $this->request->get('applied') !== null || !empty($selectedOfficerIds) || $search !== '' || $excludeIncharges;

        $result = $hasFilter ? $this->reportService->getOfficerReportPaginated($dateFrom, $dateTo, $selectedOfficerIds, $search, $page, $limit, $excludeIncharges) : [
            'data' => [],
            'pagination' => [
                'current_page' => 1,
                'per_page' => $limit,
                'total_records' => 0,
                'total_pages' => 1,
            ]
        ];

        $this->json([
            'success' => true,
            'data' => $result['data'],
            'pagination' => $result['pagination'],
            'filters' => [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'selected_officer_ids' => $selectedOfficerIds,
                'search' => $search,
                'has_filter' => $hasFilter,
                'exclude_incharges' => $excludeIncharges,
            ]
        ]);
    }

    public function sectors(): void
    {
        $this->requireAuth();
        $dateFrom = $this->request->get('date_from');
        $dateTo = $this->request->get('date_to');

        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $circleId = $this->request->get('circle_id');
        $circleIds = $this->request->get('circle_ids');
        if (empty($circleIds) && !empty($circleId)) {
            $circleIds = is_array($circleId) ? $circleId : [$circleId];
        }

        $sectorId = $this->request->get('sector_id');
        $sectorIds = $this->request->get('sector_ids');
        if (empty($sectorIds) && !empty($sectorId)) {
            $sectorIds = is_array($sectorId) ? $sectorId : [$sectorId];
        }

        $hasFilter = $this->request->get('filter') !== null || $this->request->get('applied') !== null || !empty($circleIds) || !empty($sectorIds);

        $sectorRows = $hasFilter ? $this->reportService->getSectorReport($dateFrom, $dateTo, $sectorIds, $circleIds) : [];
        $allSectors = Sector::all();
        $allCircles = Circle::all();

        $this->render('reports/sectors', [
            'title' => 'Sector Performance Report',
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'selectedCircleIds' => array_filter(array_map('intval', (array)($circleIds ?? []))),
            'selectedCircleId' => !empty($circleIds) ? (int)reset($circleIds) : (!empty($circleId) ? (int)$circleId : null),
            'selectedSectorIds' => array_filter(array_map('intval', (array)($sectorIds ?? []))),
            'selectedSectorId' => !empty($sectorIds) ? (int)reset($sectorIds) : (!empty($sectorId) ? (int)$sectorId : null),
            'hasFilter' => $hasFilter,
            'sectors' => $sectorRows,
            'allSectors' => $allSectors,
            'allCircles' => $allCircles,
            'currentMonthName' => date('F Y'),
        ]);
    }

    public function sectorMonthlyOfficers(): void
    {
        $this->requireAuth();
        $sectorId = (int)$this->request->get('sector_id');
        $dateFrom = trim((string)$this->request->get('date_from'));
        $dateTo   = trim((string)$this->request->get('date_to'));
        $year     = (int)($this->request->get('year') ?: date('Y'));
        $month    = (int)($this->request->get('month') ?: date('m'));

        if (!empty($dateFrom) && !empty($dateTo)) {
            $reportData = $this->reportService->getSectorDetailReportDateRange($sectorId, $dateFrom, $dateTo);
        } else {
            $reportData = $this->reportService->getSectorDetailReport($sectorId, '', $year, $month);
        }

        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'sector' => $reportData['sector'],
            'year' => $year,
            'month' => $month,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'month_name' => $reportData['formatted_date'],
            'officers' => $reportData['officers'],
            'total_challans' => $reportData['total_challans'],
            'total_amount' => $reportData['total_amount'],
        ]);
        exit;
    }

    public function officerMatrix(): void
    {
        $this->requireAuth();
        $officerId = (int)$this->request->get('officer_id');
        $dateFrom = trim((string)($this->request->get('date_from') ?? ''));
        $dateTo = trim((string)($this->request->get('date_to') ?? ''));
        $year = (int)($this->request->get('year') ?: date('Y'));
        $month = (int)($this->request->get('month') ?: date('m'));

        $matrixData = $this->reportService->getOfficerMonthlyMatrix($officerId, $year, $month, $dateFrom, $dateTo);

        header('Content-Type: application/json');
        echo json_encode(array_merge(['status' => 'success'], $matrixData));
        exit;
    }


    public function matrix(): void
    {
        $this->requireAuth();
        $year = (int)($this->request->get('year') ?: date('Y'));
        $month = (int)($this->request->get('month') ?: date('m'));
        $groupBy = in_array($this->request->get('group_by'), ['sector', 'officer']) ? $this->request->get('group_by') : 'officer';
        $sortBy = in_array($this->request->get('sort_by'), ['name', 'challans', 'count']) ? $this->request->get('sort_by') : 'challans';

        $allSectors = Sector::all();

        $rawSectorIds = $this->request->get('sector_ids') ?? $this->request->get('sector_id');
        $selectedSectorIds = [];
        if (is_array($rawSectorIds)) {
            $selectedSectorIds = array_filter(array_map('intval', $rawSectorIds));
        } elseif (is_numeric($rawSectorIds)) {
            $selectedSectorIds = [(int)$rawSectorIds];
        } elseif (is_string($rawSectorIds) && trim($rawSectorIds) !== '') {
            $selectedSectorIds = array_filter(array_map('intval', explode(',', $rawSectorIds)));
        }

        // By default on initial page load, randomly select ONE sector to prevent high query latency
        if ($rawSectorIds === null && !empty($allSectors)) {
            $randomSector = $allSectors[array_rand($allSectors)];
            $selectedSectorIds = [(int)$randomSector['id']];
        }

        $matrixData = $this->reportService->getMonthlyMatrix($year, $month, $groupBy, $selectedSectorIds, $sortBy);

        $this->render('reports/matrix', [
            'title' => "Monthly Performance Matrix ({$matrixData['month_name']})",
            'year' => $year,
            'month' => $month,
            'groupBy' => $groupBy,
            'sortBy' => $sortBy,
            'selectedSectorIds' => $selectedSectorIds,
            'allSectors' => $allSectors,
            'matrix' => $matrixData,
        ]);
    }

    public function challans(): void
    {
        $this->requireAuth();

        $dateFrom = $this->request->get('date_from');
        $dateTo = $this->request->get('date_to');

        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $filters = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'officer_id' => $this->request->get('officer_id'),
            'circle_id' => $this->request->get('circle_id'),
            'sector_id' => $this->request->get('sector_id'),
            'vehicle_type' => $this->request->get('vehicle_type'),
            'violation_status' => $this->request->get('violation_status'),
            'sort_by' => $this->request->get('sort_by') ?: 'sector_officer_asc',
            'search' => $this->request->get('search'),
        ];

        $limit = max(1, min(100, (int)($this->request->get('per_page') ?: $this->request->get('limit') ?: 25)));
        $page = max(1, (int)($this->request->get('page') ?: 1));
        $offset = ($page - 1) * $limit;

        $challans = $this->challanRepo->getFilteredList($filters, $limit, $offset);
        $totalRecords = $this->challanRepo->countFiltered($filters);
        $totalPages = $totalRecords > 0 ? (int)ceil($totalRecords / $limit) : 1;

        $allOfficers = Officer::all();
        $allSectors = Sector::all();
        $allCircles = Circle::all();

        $this->render('reports/challans', [
            'title' => 'Raw Challan Records Explorer',
            'challans' => $challans,
            'filters' => $filters,
            'totalRecords' => $totalRecords,
            'page' => $page,
            'limit' => $limit,
            'totalPages' => $totalPages,
            'allOfficers' => $allOfficers,
            'allSectors' => $allSectors,
            'allCircles' => $allCircles,
        ]);
    }

    public function challansAjax(): void
    {
        $this->requireAuth();

        $dateFrom = $this->request->get('date_from');
        $dateTo = $this->request->get('date_to');

        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $filters = [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'officer_id' => $this->request->get('officer_id'),
            'circle_id' => $this->request->get('circle_id'),
            'sector_id' => $this->request->get('sector_id'),
            'vehicle_type' => $this->request->get('vehicle_type'),
            'violation_status' => $this->request->get('violation_status'),
            'sort_by' => $this->request->get('sort_by') ?: 'sector_officer_asc',
            'search' => trim((string)($this->request->get('search') ?? '')),
        ];

        $limit = max(1, min(100, (int)($this->request->get('per_page') ?: $this->request->get('limit') ?: 25)));
        $page = max(1, (int)($this->request->get('page') ?: 1));
        $offset = ($page - 1) * $limit;

        $challans = $this->challanRepo->getFilteredList($filters, $limit, $offset);
        $totalRecords = $this->challanRepo->countFiltered($filters);
        $totalPages = $totalRecords > 0 ? (int)ceil($totalRecords / $limit) : 1;

        $this->json([
            'success' => true,
            'data' => $challans,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total_records' => $totalRecords,
                'total_pages' => $totalPages,
            ],
            'filters' => $filters,
        ]);
    }

    public function violationVehicle(): void
    {
        $this->requireAuth();

        $dateFrom = trim((string)($this->request->get('date_from') ?? ''));
        $dateTo   = trim((string)($this->request->get('date_to') ?? ''));

        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $officerId = $this->request->get('officer_id') ? (int)$this->request->get('officer_id') : null;
        $search   = trim((string)($this->request->get('search') ?? $this->request->get('officer_search') ?? $this->request->get('officer') ?? ''));
        $circleId = $this->request->get('circle_id') ? (int)$this->request->get('circle_id') : null;
        $sectorId = $this->request->get('sector_id') ? (int)$this->request->get('sector_id') : null;

        $filters = [
            'date_from'  => $dateFrom,
            'date_to'    => $dateTo,
            'officer_id' => $officerId,
            'search'     => $search,
            'circle_id'  => $circleId,
            'sector_id'  => $sectorId,
        ];

        $matrix = $this->reportService->getViolationVehicleMatrix($filters);
        $allCircles = Circle::all();
        $allSectors = Sector::all();

        $this->render('reports/violation_vehicle', [
            'title'      => 'Violation-Vehicle wise Report — CTP Faisalabad',
            'matrix'     => $matrix,
            'filters'    => $filters,
            'allCircles' => $allCircles,
            'allSectors' => $allSectors,
        ]);
    }

    public function violationVehicleAjax(): void
    {
        $this->requireAuth();

        $dateFrom = trim((string)($this->request->get('date_from') ?? ''));
        $dateTo   = trim((string)($this->request->get('date_to') ?? ''));

        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $officerId = $this->request->get('officer_id') ? (int)$this->request->get('officer_id') : null;
        $search   = trim((string)($this->request->get('search') ?? $this->request->get('officer_search') ?? $this->request->get('officer') ?? ''));
        $circleId = $this->request->get('circle_id') ? (int)$this->request->get('circle_id') : null;
        $sectorId = $this->request->get('sector_id') ? (int)$this->request->get('sector_id') : null;

        $filters = [
            'date_from'  => $dateFrom,
            'date_to'    => $dateTo,
            'officer_id' => $officerId,
            'search'     => $search,
            'circle_id'  => $circleId,
            'sector_id'  => $sectorId,
        ];

        $matrix = $this->reportService->getViolationVehicleMatrix($filters);

        $this->json([
            'success' => true,
            'data'    => $matrix,
        ]);
    }

    public function violationVehicleOfficersSearch(): void
    {
        $this->requireAuth();
        $q = trim((string)($this->request->get('q') ?? $this->request->get('search') ?? ''));

        if (strlen($q) < 1) {
            $this->json(['success' => true, 'officers' => []]);
            return;
        }

        $sql = "SELECT o.id, o.officer_name, o.badge_number, s.sector_name, c.circle_name
                FROM `officers` o
                LEFT JOIN `sectors` s ON o.current_sector_id = s.id
                LEFT JOIN `circles` c ON s.circle_id = c.id
                WHERE o.officer_name LIKE :q1 OR o.badge_number LIKE :q2
                ORDER BY o.officer_name ASC
                LIMIT 15";

        $wild = '%' . $q . '%';
        $officers = \App\Core\Database::query($sql, [':q1' => $wild, ':q2' => $wild]);

        $this->json([
            'success'  => true,
            'officers' => $officers
        ]);
    }

    public function datewiseSectorViolations(): void
    {
        $this->requireAuth();

        $dateFrom = trim((string)($this->request->get('date_from') ?? ''));
        $dateTo = trim((string)($this->request->get('date_to') ?? ''));

        if (empty($dateFrom) && empty($dateTo)) {
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $dateFrom = $yesterday;
            $dateTo = $yesterday;
        } elseif (empty($dateFrom)) {
            $dateFrom = $dateTo;
        } elseif (empty($dateTo)) {
            $dateTo = $dateFrom;
        }

        $circleId = $this->request->get('circle_id');
        $circleIds = $this->request->get('circle_ids');
        if (empty($circleIds) && !empty($circleId)) {
            $circleIds = is_array($circleId) ? $circleId : [$circleId];
        }

        $sectorId = $this->request->get('sector_id');
        $sectorIds = $this->request->get('sector_ids');
        if (empty($sectorIds) && !empty($sectorId)) {
            $sectorIds = is_array($sectorId) ? $sectorId : [$sectorId];
        }

        $search = trim((string)($this->request->get('search') ?? ''));

        $reportData = $this->reportService->getDatewiseSectorViolationReport($dateFrom, $dateTo, $sectorIds, $circleIds, $search);
        $allSectors = Sector::all();
        $allCircles = Circle::all();

        $allRows = $reportData['rows'] ?? [];

        // Group rows by challan_date for datewise analysis
        $uniqueDates = [];
        $rowsByDate = [];
        foreach ($allRows as $r) {
            $d = $r['challan_date'];
            if (!isset($rowsByDate[$d])) {
                $rowsByDate[$d] = [];
                $uniqueDates[] = $d;
            }
            $rowsByDate[$d][] = $r;
        }

        // Determine if a sector is selected and if selected days are more than one
        $selectedSectorId = null;
        if (!empty($sectorIds)) {
            $first = is_array($sectorIds) ? reset($sectorIds) : $sectorIds;
            if ((int)$first > 0) {
                $selectedSectorId = (int)$first;
            }
        }

        $isSectorSelected = ($selectedSectorId !== null);
        $hasMultipleDates = (count($uniqueDates) > 1) || ($dateFrom !== $dateTo);

        $selectedSector = null;
        $selectedCircle = null;
        if ($selectedSectorId) {
            $selectedSector = Sector::findById($selectedSectorId);
            if (!empty($selectedSector['circle_id'])) {
                $selectedCircle = Circle::findById((int)$selectedSector['circle_id']);
            }
        }

        // If a sector is selected and selected days are more than one, show date-wise data on a single page
        if ($isSectorSelected && $hasMultipleDates) {
            $viewMode = 'sector_datewise';
            $pageRows = $allRows;
            $totalPages = 1;
            $currentPage = 1;
            $currentDate = null;
        } else {
            $viewMode = 'all_sectors_date';
            $totalPages = max(1, count($uniqueDates));
            $currentPage = (int)($this->request->get('page') ?? 1);
            if ($currentPage < 1) {
                $currentPage = 1;
            }
            if ($currentPage > $totalPages) {
                $currentPage = $totalPages;
            }

            $currentDate = !empty($uniqueDates) ? ($uniqueDates[$currentPage - 1] ?? null) : $dateFrom;
            $pageRows = ($currentDate && isset($rowsByDate[$currentDate])) ? $rowsByDate[$currentDate] : [];
        }

        $pageTotalPsid = 0;
        $pageMappedWith = 0;
        $pageMappedWithout = 0;
        foreach ($pageRows as $r) {
            $pageTotalPsid += (int)($r['total_psid'] ?? 0);
            $pageMappedWith += (int)($r['mapped_with_violation'] ?? 0);
            $pageMappedWithout += (int)($r['mapped_without_violation'] ?? 0);
        }

        $this->render('reports/datewise_sector_violations', [
            'title' => 'Datewise Sector Violation Mapping Report',
            'report' => $reportData,
            'pageRows' => $pageRows,
            'currentDate' => $currentDate,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'uniqueDates' => $uniqueDates,
            'pageTotalPsid' => $pageTotalPsid,
            'pageMappedWith' => $pageMappedWith,
            'pageMappedWithout' => $pageMappedWithout,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'selectedCircleIds' => $circleIds ?? [],
            'selectedSectorIds' => $sectorIds ?? [],
            'selectedSector' => $selectedSector,
            'selectedCircle' => $selectedCircle,
            'viewMode' => $viewMode,
            'search' => $search,
            'allSectors' => $allSectors,
            'allCircles' => $allCircles,
        ]);
    }

    public function datewiseSectorViolationsAjax(): void
    {
        $this->requireAuth();

        $dateFrom = trim((string)($this->request->get('date_from') ?? ''));
        $dateTo = trim((string)($this->request->get('date_to') ?? ''));

        if (empty($dateFrom) && empty($dateTo)) {
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $dateFrom = $yesterday;
            $dateTo = $yesterday;
        } elseif (empty($dateFrom)) {
            $dateFrom = $dateTo;
        } elseif (empty($dateTo)) {
            $dateTo = $dateFrom;
        }

        $circleId = $this->request->get('circle_id');
        $circleIds = $this->request->get('circle_ids');
        if (empty($circleIds) && !empty($circleId)) {
            $circleIds = is_array($circleId) ? $circleId : [$circleId];
        }

        $sectorId = $this->request->get('sector_id');
        $sectorIds = $this->request->get('sector_ids');
        if (empty($sectorIds) && !empty($sectorId)) {
            $sectorIds = is_array($sectorId) ? $sectorId : [$sectorId];
        }

        $search = trim((string)($this->request->get('search') ?? ''));

        $reportData = $this->reportService->getDatewiseSectorViolationReport($dateFrom, $dateTo, $sectorIds, $circleIds, $search);

        $selectedSectorId = !empty($sectorIds) ? (int)(is_array($sectorIds) ? reset($sectorIds) : $sectorIds) : null;
        $uniqueDates = array_values(array_unique(array_column($reportData['rows'] ?? [], 'challan_date')));
        $hasMultipleDates = (count($uniqueDates) > 1) || ($dateFrom !== $dateTo);
        $reportData['view_mode'] = ($selectedSectorId && $hasMultipleDates) ? 'sector_datewise' : 'all_sectors_date';

        $this->json([
            'success' => true,
            'data' => $reportData,
        ]);
    }
}
