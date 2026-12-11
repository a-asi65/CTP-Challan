<?php
// app/Controllers/ExportController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ReportService;
use App\Services\ExportService;
use App\Services\AuditService;
use App\Models\Sector;
use App\Models\Circle;
use App\Models\Officer;
use App\Repositories\ChallanRepository;

class ExportController extends Controller
{
    private ReportService $reportService;
    private ExportService $exportService;
    private ChallanRepository $challanRepo;

    public function __construct()
    {
        parent::__construct();
        $this->reportService = new ReportService();
        $this->exportService = new ExportService();
        $this->challanRepo = new ChallanRepository();
    }

    public function excelDaily(): void
    {
        $this->requireAuth();
        $date = $this->request->get('date');
        if (empty($date)) {
            $latest = \App\Core\Database::fetchOne("SELECT MAX(challan_date) as max_date FROM `challans`");
            $date = $latest['max_date'] ?? date('Y-m-d');
        }
        $reportData = $this->reportService->getDailyReport($date);

        AuditService::log('EXPORT_EXCEL', 'DailyReport', $date);
        $this->exportService->exportDailyExcel($reportData);
    }

    public function excelMonthly(): void
    {
        $this->requireAuth();
        $year = (int)($this->request->get('year') ?: date('Y'));
        $month = (int)($this->request->get('month') ?: date('m'));
        $reportData = $this->reportService->getMonthlyReport($year, $month);

        AuditService::log('EXPORT_EXCEL', 'MonthlyReport', "{$year}-{$month}");
        $this->exportService->exportMonthlyExcel($reportData);
    }

    public function excelMatrix(): void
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

        if ($rawSectorIds === null && !empty($allSectors)) {
            $randomSector = $allSectors[array_rand($allSectors)];
            $selectedSectorIds = [(int)$randomSector['id']];
        }

        $matrixData = $this->reportService->getMonthlyMatrix($year, $month, $groupBy, $selectedSectorIds, $sortBy);

        AuditService::log('EXPORT_EXCEL', 'MonthlyMatrix', "{$year}-{$month}-{$groupBy}");
        $this->exportService->exportMonthlyMatrixExcel($matrixData);
    }

    public function pdfDaily(): void
    {
        $this->requireAuth();
        $date = $this->request->get('date');
        if (empty($date)) {
            $latest = \App\Core\Database::fetchOne("SELECT MAX(challan_date) as max_date FROM `challans`");
            $date = $latest['max_date'] ?? date('Y-m-d');
        }
        $reportData = $this->reportService->getDailyReport($date);

        AuditService::log('EXPORT_PDF', 'DailyReport', $date);
        $this->exportService->exportDailyPdf($reportData);
    }

    public function pdfMonthly(): void
    {
        $this->requireAuth();
        $year = (int)($this->request->get('year') ?: date('Y'));
        $month = (int)($this->request->get('month') ?: date('m'));
        $reportData = $this->reportService->getMonthlyReport($year, $month);

        AuditService::log('EXPORT_PDF', 'MonthlyReport', "{$year}-{$month}");
        $this->exportService->exportMonthlyPdf($reportData);
    }

    public function pdfMatrix(): void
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

        if ($rawSectorIds === null && !empty($allSectors)) {
            $randomSector = $allSectors[array_rand($allSectors)];
            $selectedSectorIds = [(int)$randomSector['id']];
        }

        $matrixData = $this->reportService->getMonthlyMatrix($year, $month, $groupBy, $selectedSectorIds, $sortBy);

        AuditService::log('EXPORT_PDF', 'MonthlyMatrix', "{$year}-{$month}-{$groupBy}");
        $this->exportService->exportMonthlyMatrixPdf($matrixData);
    }

    public function excelOfficers(): void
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
        $excludeIncharges = (bool)$this->request->get('exclude_incharges');

        $hasFilter = !empty($dateFrom) || !empty($dateTo) || !empty($selectedOfficerIds) || $search !== '' || $excludeIncharges || $this->request->get('filter') !== null || $this->request->get('applied') !== null;

        $rows = $hasFilter ? $this->reportService->getOfficerReport($dateFrom, $dateTo, $selectedOfficerIds, $search, $excludeIncharges) : [];
        AuditService::log('EXPORT_EXCEL', 'OfficerReport', $excludeIncharges ? 'exclude_incharges' : (!empty($selectedOfficerIds) ? implode(',', $selectedOfficerIds) : 'all'));
        $this->exportService->exportOfficerExcel($rows, $dateFrom, $dateTo);
    }

    public function pdfOfficers(): void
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
        $excludeIncharges = (bool)$this->request->get('exclude_incharges');

        $hasFilter = !empty($dateFrom) || !empty($dateTo) || !empty($selectedOfficerIds) || $search !== '' || $excludeIncharges || $this->request->get('filter') !== null || $this->request->get('applied') !== null;

        $rows = $hasFilter ? $this->reportService->getOfficerReport($dateFrom, $dateTo, $selectedOfficerIds, $search, $excludeIncharges) : [];
        AuditService::log('EXPORT_PDF', 'OfficerReport', $excludeIncharges ? 'exclude_incharges' : (!empty($selectedOfficerIds) ? implode(',', $selectedOfficerIds) : 'all'));
        $this->exportService->exportOfficerPdf($rows, $dateFrom, $dateTo);
    }

    public function pdfSectors(): void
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

        $hasFilter = !empty($dateFrom) || !empty($dateTo) || !empty($circleIds) || !empty($sectorIds) || $this->request->get('filter') !== null || $this->request->get('applied') !== null;

        $rows = $hasFilter ? $this->reportService->getSectorReport($dateFrom, $dateTo, $sectorIds, $circleIds) : [];
        AuditService::log('EXPORT_PDF', 'SectorReport', !empty($sectorIds) ? implode(',', (array)$sectorIds) : 'all');
        $this->exportService->exportSectorPdf($rows, $dateFrom, $dateTo);
    }

    public function excelSectorDetail(): void
    {
        $this->requireAuth();
        $sectorId = (int)$this->request->get('sector_id');
        $dateFrom = trim((string)$this->request->get('date_from'));
        $dateTo   = trim((string)$this->request->get('date_to'));
        $date = (string)($this->request->get('date') ?? '');
        $year = (int)$this->request->get('year');
        $month = (int)$this->request->get('month');

        if (!empty($dateFrom) && !empty($dateTo)) {
            $reportData = $this->reportService->getSectorDetailReportDateRange($sectorId, $dateFrom, $dateTo);
        } else {
            $reportData = $this->reportService->getSectorDetailReport($sectorId, $date, $year, $month);
        }
        AuditService::log('EXPORT_EXCEL', 'SectorDetailReport', "Sector:{$sectorId}|From:{$dateFrom}|To:{$dateTo}|Date:{$date}|Y:{$year}|M:{$month}");
        $this->exportService->exportSectorDetailExcel($reportData);
    }

    public function pdfSectorDetail(): void
    {
        $this->requireAuth();
        $sectorId = (int)$this->request->get('sector_id');
        $dateFrom = trim((string)$this->request->get('date_from'));
        $dateTo   = trim((string)$this->request->get('date_to'));
        $date = (string)($this->request->get('date') ?? '');
        $year = (int)$this->request->get('year');
        $month = (int)$this->request->get('month');

        if (!empty($dateFrom) && !empty($dateTo)) {
            $reportData = $this->reportService->getSectorDetailReportDateRange($sectorId, $dateFrom, $dateTo);
        } else {
            $reportData = $this->reportService->getSectorDetailReport($sectorId, $date, $year, $month);
        }
        AuditService::log('EXPORT_PDF', 'SectorDetailReport', "Sector:{$sectorId}|From:{$dateFrom}|To:{$dateTo}|Date:{$date}|Y:{$year}|M:{$month}");
        $this->exportService->exportSectorDetailPdf($reportData);
    }

    public function pdfOfficerMatrix(): void
    {
        $this->requireAuth();
        $officerId = (int)$this->request->get('officer_id');
        $dateFrom = trim((string)($this->request->get('date_from') ?? ''));
        $dateTo = trim((string)($this->request->get('date_to') ?? ''));
        $year = (int)($this->request->get('year') ?: date('Y'));
        $month = (int)($this->request->get('month') ?: date('m'));

        $matrixData = $this->reportService->getOfficerMonthlyMatrix($officerId, $year, $month, $dateFrom, $dateTo);
        AuditService::log('EXPORT_PDF', 'OfficerMonthlyMatrix', "Officer:{$officerId}|{$year}-{$month}|From:{$dateFrom}|To:{$dateTo}");
        $this->exportService->exportOfficerMatrixPdf($matrixData);
    }

    public function excelIncharges(): void
    {
        $this->requireAuth();
        $dateFrom  = $this->request->get('date_from');
        $dateTo    = $this->request->get('date_to');
        $sectorId  = $this->request->get('sector_id') ? (int)$this->request->get('sector_id') : null;
        $circleId  = $this->request->get('circle_id') ? (int)$this->request->get('circle_id') : null;
        $officerId = $this->request->get('officer_id') ? (int)$this->request->get('officer_id') : null;
        $sort      = $this->request->get('sort') ?: 'circle_sector_perf';

        $inchargeService = new \App\Services\InchargeService();
        // Pass $sort and perPage = -1 (unpaginated for Excel export)
        $reportData = $inchargeService->getInchargePerformanceReport($dateFrom, $dateTo, $sectorId, $circleId, $officerId, $sort, 1, -1);

        AuditService::log('EXPORT_EXCEL', 'InchargePerformanceReport', "Period:{$reportData['period_name']}");
        $this->exportService->exportInchargesExcel($reportData);
    }

    public function pdfIncharges(): void
    {
        $this->requireAuth();
        $dateFrom  = $this->request->get('date_from');
        $dateTo    = $this->request->get('date_to');
        $sectorId  = $this->request->get('sector_id') ? (int)$this->request->get('sector_id') : null;
        $circleId  = $this->request->get('circle_id') ? (int)$this->request->get('circle_id') : null;
        $officerId = $this->request->get('officer_id') ? (int)$this->request->get('officer_id') : null;
        $sort      = $this->request->get('sort') ?: 'circle_sector_perf';

        $inchargeService = new \App\Services\InchargeService();
        // Pass $sort and perPage = -1 (unpaginated for PDF export)
        $reportData = $inchargeService->getInchargePerformanceReport($dateFrom, $dateTo, $sectorId, $circleId, $officerId, $sort, 1, -1);

        AuditService::log('EXPORT_PDF', 'InchargePerformanceReport', "Period:{$reportData['period_name']}");

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new \Dompdf\Dompdf($options);

        ob_start();
        extract(['report' => $reportData, 'title' => 'Sector Incharge Performance Report — CTP Faisalabad']);
        include __DIR__ . '/../Views/exports/pdf/incharge_performance.php';
        $html = ob_get_clean();

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = "CTP_FSD_Sector_Incharge_Performance_" . date('Ymd_His') . ".pdf";
        $dompdf->stream($filename, ["Attachment" => false]);
        exit;
    }

        public function excelViolationVehicle(): void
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

        $search   = trim((string)($this->request->get('search') ?? ''));
        $circleId = $this->request->get('circle_id') ? (int)$this->request->get('circle_id') : null;
        $sectorId = $this->request->get('sector_id') ? (int)$this->request->get('sector_id') : null;

        $filters = [
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'search'    => $search,
            'circle_id' => $circleId,
            'sector_id' => $sectorId,
        ];

        $reportService = new \App\Services\ReportService();
        $matrix = $reportService->getViolationVehicleMatrix($filters);

        AuditService::log('EXPORT_EXCEL', 'ViolationVehicleMatrix', "From:{$dateFrom}|To:{$dateTo}|Search:{$search}");
        $this->exportService->exportViolationVehicleExcel($matrix);
    }
    public function pdfViolationVehicle(): void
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

        $search   = trim((string)($this->request->get('search') ?? ''));
        $circleId = $this->request->get('circle_id') ? (int)$this->request->get('circle_id') : null;
        $sectorId = $this->request->get('sector_id') ? (int)$this->request->get('sector_id') : null;

        $filters = [
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'search'    => $search,
            'circle_id' => $circleId,
            'sector_id' => $sectorId,
        ];

        $reportService = new \App\Services\ReportService();
        $matrix = $reportService->getViolationVehicleMatrix($filters);

        AuditService::log('EXPORT_PDF', 'ViolationVehicleMatrix', "From:{$dateFrom}|To:{$dateTo}|Search:{$search}");

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new \Dompdf\Dompdf($options);

        ob_start();
        extract(['matrix' => $matrix, 'title' => 'Violation-Vehicle wise Report']);
        include __DIR__ . '/../Views/exports/pdf/violation_vehicle.php';
        $html = ob_get_clean();

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = "CTP_FSD_Violation_Vehicle_Wise_Report_" . date('Ymd_His') . ".pdf";
        $dompdf->stream($filename, ["Attachment" => false]);
        exit;
    }

    public function pdfDatewiseSectorViolations(): void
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

        $reportService = new \App\Services\ReportService();
        $reportData = $reportService->getDatewiseSectorViolationReport($dateFrom, $dateTo, $sectorIds, $circleIds, $search);

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new \Dompdf\Dompdf($options);

        ob_start();
        extract(['report' => $reportData, 'title' => 'Datewise Sector Violation Mapping Report', 'dateFrom' => $dateFrom, 'dateTo' => $dateTo]);
        include __DIR__ . '/../Views/exports/pdf/datewise_sector_violations.php';
        $html = ob_get_clean();

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = "Datewise_Sector_Violations_Report_" . date('Ymd_His') . ".pdf";
        $dompdf->stream($filename, ["Attachment" => false]);
        exit;
    }

    public function excelDatewiseSectorViolations(): void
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

        $reportService = new \App\Services\ReportService();
        $reportData = $reportService->getDatewiseSectorViolationReport($dateFrom, $dateTo, $sectorIds, $circleIds, $search);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="Datewise_Sector_Violations_Report_' . date('Ymd_His') . '.csv"');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['Challan Date', 'Circle / Sector Name', 'Total PSID', 'Mapped WITH Violation Code', 'Mapped WITHOUT Violation Code']);

        foreach ($reportData['rows'] as $r) {
            $circleSector = ($r['circle_name'] ?? 'N/A') . ' - ' . ($r['sector_name'] ?? 'N/A');
            fputcsv($output, [
                $r['challan_date'] ?? 'N/A',
                $circleSector,
                $r['total_psid'],
                $r['mapped_with_violation'],
                $r['mapped_without_violation']
            ]);
        }

        $sum = $reportData['summary'];
        fputcsv($output, []);
        fputcsv($output, ['SUMMARY', 'Grand Total (' . count($reportData['rows'] ?? []) . ' Records)', $sum['grand_total_psid'], $sum['grand_mapped_with'], $sum['grand_mapped_without']]);

        fclose($output);
        exit;
    }

    public function excelChallans(): void
    {
        $this->requireAuth();
        ini_set('memory_limit', '512M');
        set_time_limit(180);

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

        // Fetch matching records (unpaginated with safety limit)
        $challans = $this->challanRepo->getFilteredList($filters, -1, 0);

        $totalFine = 0.0;
        foreach ($challans as $c) {
            $totalFine += (float)($c['fine_amount'] ?? 0);
        }
        $summary = [
            'total_challans' => count($challans),
            'total_fine' => $totalFine,
        ];

        $meta = $this->buildChallanFilterMeta($filters);

        AuditService::log('EXPORT_EXCEL', 'ChallanExplorer', "From:{$dateFrom}|To:{$dateTo}|Count:" . count($challans));
        $this->exportService->exportChallansExcel($challans, $filters, $summary, $meta);
    }

    public function pdfChallans(): void
    {
        $this->requireAuth();
        ini_set('memory_limit', '512M');
        set_time_limit(180);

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

        // For PDF generation, Dompdf builds an in-memory document tree; cap at 3,000 records
        $challans = $this->challanRepo->getFilteredList($filters, 3000, 0);

        $totalFine = 0.0;
        foreach ($challans as $c) {
            $totalFine += (float)($c['fine_amount'] ?? 0);
        }
        $summary = [
            'total_challans' => count($challans),
            'total_fine' => $totalFine,
        ];

        $meta = $this->buildChallanFilterMeta($filters);

        AuditService::log('EXPORT_PDF', 'ChallanExplorer', "From:{$dateFrom}|To:{$dateTo}|Count:" . count($challans));
        $this->exportService->exportChallansPdf($challans, $filters, $summary, $meta);
    }

    private function buildChallanFilterMeta(array $filters): array
    {
        $meta = [];
        $meta['date_range'] = (!empty($filters['date_from']) && !empty($filters['date_to']))
            ? date('d M Y', strtotime($filters['date_from'])) . ' to ' . date('d M Y', strtotime($filters['date_to']))
            : 'All Dates';

        if (!empty($filters['officer_id'])) {
            $off = Officer::findById((int)$filters['officer_id']);
            $meta['officer_name'] = $off ? $off['officer_name'] . (!empty($off['badge_number']) ? ' (' . $off['badge_number'] . ')' : '') : 'Officer #' . $filters['officer_id'];
        } else {
            $meta['officer_name'] = 'All Officers';
        }

        if (!empty($filters['circle_id'])) {
            $crc = Circle::findById((int)$filters['circle_id']);
            $meta['circle_name'] = $crc ? $crc['circle_name'] : 'Circle #' . $filters['circle_id'];
        } else {
            $meta['circle_name'] = 'All Circles';
        }

        if (!empty($filters['sector_id'])) {
            $sec = Sector::findById((int)$filters['sector_id']);
            $meta['sector_name'] = $sec ? $sec['sector_name'] : 'Sector #' . $filters['sector_id'];
        } else {
            $meta['sector_name'] = 'All Sectors';
        }

        if (!empty($filters['violation_status'])) {
            $meta['violation_status'] = $filters['violation_status'] === 'unassigned' ? 'Unassigned Only (No Violation Code)' : ($filters['violation_status'] === 'assigned' ? 'Assigned Only (With Violation Code)' : 'All');
        } else {
            $meta['violation_status'] = 'All';
        }

        if (!empty($filters['vehicle_type'])) {
            $meta['vehicle_type'] = $filters['vehicle_type'];
        } else {
            $meta['vehicle_type'] = 'All';
        }

        $meta['search'] = !empty($filters['search']) ? $filters['search'] : '';

        $sortLabels = [
            'sector_officer_asc' => 'Sector & Officer Name (A-Z)',
            'officer_asc' => 'Officer Name (A-Z)',
            'officer_desc' => 'Officer Name (Z-A)',
            'date_desc' => 'Date (Latest First)',
            'date_asc' => 'Date (Oldest First)',
            'fine_desc' => 'Fine (High to Low)',
            'fine_asc' => 'Fine (Low to High)',
            'id_desc' => 'Record ID (Newest First)',
        ];
        $meta['sort_by'] = $sortLabels[$filters['sort_by'] ?? ''] ?? ($filters['sort_by'] ?? 'Default');

        return $meta;
    }
}
