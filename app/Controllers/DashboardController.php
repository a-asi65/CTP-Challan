<?php
// app/Controllers/DashboardController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ReportService;
use App\Models\ImportBatch;
use App\Models\Sector;
use Exception;

class DashboardController extends Controller
{
    private ReportService $reportService;

    public function __construct()
    {
        parent::__construct();
        $this->reportService = new ReportService();
    }

    private function extractFilters(): array
    {
        $filters = [
            'date_from' => $this->request->get('date_from'),
            'date_to' => $this->request->get('date_to'),
            'month' => $this->request->get('month'),
            'year' => $this->request->get('year'),
            'sector_id' => $this->request->get('sector_id'),
            'officer_id' => $this->request->get('officer_id'),
        ];

        return array_filter($filters, fn($val) => $val !== null && $val !== '');
    }

    public function index(): void
    {
        $this->requireAuth();

        $filters = $this->extractFilters();

        // Render fast shell with initial summary layer data (< 0.1s total)
        $summary = $this->reportService->getExecutiveSummary($filters);
        $recentBatches = ImportBatch::all();
        $recentBatches = array_slice($recentBatches, 0, 5);
        $allSectors = Sector::all();

        $inchargeService = new \App\Services\InchargeService();
        $topIncharges = $inchargeService->getTopIncharges(10, $filters);
        $topOfficersNonIncharge = $this->reportService->getTopOfficersExcludingIncharges(5, $filters);

        $this->render('dashboard/index', [
            'title' => 'Executive Dashboard - CTP Faisalabad',
            'summary' => $summary,
            'filters' => $filters,
            'recentBatches' => $recentBatches,
            'allSectors' => $allSectors,
            'topIncharges' => $topIncharges,
            'topOfficersNonIncharge' => $topOfficersNonIncharge,
        ]);
    }

    public function kpiAjax(): void
    {
        $this->requireAuth();
        try {
            $filters = $this->extractFilters();
            $summary = $this->reportService->getExecutiveSummary($filters);
            $this->json([
                'success' => true,
                'data' => $summary['kpis'],
            ]);
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Unable to load KPI data. ' . $e->getMessage(),
            ], 500);
        }
    }

    public function trendAjax(): void
    {
        $this->requireAuth();
        try {
            $filters = $this->extractFilters();
            $trend = $this->reportService->getDateTrend($filters);

            if (!empty($filters['date_from'])) {
                $trendBadgeTitle = date('F Y', strtotime($filters['date_from']));
            } elseif (!empty($filters['date_to'])) {
                $trendBadgeTitle = date('F Y', strtotime($filters['date_to']));
            } else {
                $trendBadgeTitle = date('F Y');
            }

            $this->json([
                'success' => true,
                'data' => $trend,
                'badge_title' => $trendBadgeTitle,
            ]);
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Unable to load trend data.',
            ], 500);
        }
    }

    public function topOfficersAjax(): void
    {
        $this->requireAuth();
        try {
            $filters = $this->extractFilters();
            $topOfficers = $this->reportService->getTopOfficers(10, $filters);
            $this->json([
                'success' => true,
                'data' => $topOfficers,
            ]);
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Unable to load Top Officers data.',
            ], 500);
        }
    }

    public function sectorDistributionAjax(): void
    {
        $this->requireAuth();
        try {
            $filters = $this->extractFilters();
            $sectors = $this->reportService->getSectorDistribution($filters);
            $this->json([
                'success' => true,
                'data' => $sectors,
            ]);
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Unable to load sector analytics.',
            ], 500);
        }
    }

    public function vehicleAnalysisAjax(): void
    {
        $this->requireAuth();
        try {
            $filters = $this->extractFilters();
            $vehicles = $this->reportService->getVehicleAnalysis($filters);
            $this->json([
                'success' => true,
                'data' => $vehicles,
            ]);
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Unable to load vehicle analysis.',
            ], 500);
        }
    }

    public function topInchargesAjax(): void
    {
        $this->requireAuth();
        try {
            $filters = $this->extractFilters();
            $limit = max(1, min(100, (int)($this->request->get('limit') ?: 10)));
            $inchargeService = new \App\Services\InchargeService();
            $topIncharges = $inchargeService->getTopIncharges($limit, $filters);
            $this->json([
                'success' => true,
                'data' => $topIncharges,
            ]);
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Unable to load Top Sector Incharges data.',
            ], 500);
        }
    }

    public function topOfficersNonInchargeAjax(): void
    {
        $this->requireAuth();
        try {
            $filters = $this->extractFilters();
            $limit = max(1, min(100, (int)($this->request->get('limit') ?: 5)));
            $topOfficers = $this->reportService->getTopOfficersExcludingIncharges($limit, $filters);
            $this->json([
                'success' => true,
                'data' => $topOfficers,
            ]);
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Unable to load Top Officers data.',
            ], 500);
        }
    }

    public function officerVehicleDetailAjax(): void
    {
        $this->requireAuth();
        try {
            $officerId = (int)$this->request->get('officer_id');
            $dateFrom = $this->request->get('date_from');
            $dateTo = $this->request->get('date_to');

            // Default to current month if dates are not explicitly supplied
            if (empty($dateFrom) && empty($dateTo)) {
                $dateFrom = date('Y-m-01');
                $dateTo   = date('Y-m-d');
            } elseif (!empty($dateFrom) && empty($dateTo)) {
                $dateTo = date('Y-m-d');
            } elseif (empty($dateFrom) && !empty($dateTo)) {
                $dateFrom = date('Y-m-01', strtotime($dateTo));
            }

            $vehicles = $this->reportService->getOfficerVehicleBreakdownDateRange($officerId, $dateFrom, $dateTo);
            $matrix   = $this->reportService->getViolationVehicleMatrix([
                'officer_id' => $officerId,
                'date_from'  => $dateFrom,
                'date_to'    => $dateTo,
            ]);

            $periodDisplay = date('d M Y', strtotime($dateFrom)) . ' — ' . date('d M Y', strtotime($dateTo));

            $this->json([
                'status'         => 'success',
                'officer_id'     => $officerId,
                'date_from'      => $dateFrom,
                'date_to'        => $dateTo,
                'period_display' => $periodDisplay,
                'vehicles'       => $vehicles,
                'matrix'         => $matrix,
            ]);
        } catch (Exception $e) {
            $this->json([
                'status' => 'error',
                'message' => 'Unable to load officer vehicle breakdown. ' . $e->getMessage(),
            ], 500);
        }
    }
}
