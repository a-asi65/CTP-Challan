<?php
// app/Controllers/InchargeController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Auth;
use App\Services\InchargeService;
use App\Models\Sector;
use App\Models\Circle;
use App\Models\Officer;
use Exception;

class InchargeController extends Controller
{
    private InchargeService $inchargeService;

    public function __construct()
    {
        parent::__construct();
        $this->inchargeService = new InchargeService();
    }

    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE']);

        $sectors  = Sector::all();
        $circles  = Circle::all();
        $officers = Officer::all();
        $currentIncharges = $this->inchargeService->getAllCurrentIncharges();

        $this->render('masters/incharges/index', [
            'title'            => 'Sector Incharges Registry',
            'incharges'        => $currentIncharges,
            'currentIncharges' => $currentIncharges,
            'sectors'          => $sectors,
            'allSectors'       => $sectors,
            'circles'          => $circles,
            'allCircles'       => $circles,
            'officers'         => $officers,
            'allOfficers'      => $officers,
        ]);
    }

    public function assign(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE']);

        try {
            $sectorId      = (int)$this->request->post('sector_id');
            $officerId     = (int)$this->request->post('officer_id');
            $effectiveFrom = trim((string)$this->request->post('effective_from'));
            $effectiveTo   = trim((string)$this->request->post('effective_to'));
            $reason        = trim((string)$this->request->post('reason'));
            $remarks       = trim((string)$this->request->post('remarks'));

            if ($sectorId <= 0 || $officerId <= 0 || empty($effectiveFrom)) {
                throw new Exception("Please select a Sector, Officer, and valid Effective From date.");
            }

            $assignmentId = $this->inchargeService->assignIncharge([
                'sector_id'      => $sectorId,
                'officer_id'     => $officerId,
                'effective_from' => $effectiveFrom,
                'effective_to'   => !empty($effectiveTo) ? $effectiveTo : null,
                'reason'         => $reason,
                'remarks'        => $remarks,
            ], Auth::id() ?? 1);

            $msg = 'Sector Incharge declared successfully!';

            if ($this->request->isAjax()) {
                $this->json([
                    'success' => true,
                    'message' => $msg,
                    'assignment_id' => $assignmentId,
                ]);
                return;
            }

            Session::flash('success', $msg);
            $this->redirect($this->getAppUrl() . '/masters/incharges');
        } catch (Exception $e) {
            if ($this->request->isAjax()) {
                $this->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
                return;
            }

            Session::flash('error', $e->getMessage());
            $this->redirect($this->getAppUrl() . '/masters/incharges');
        }
    }

    public function close(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE']);

        try {
            $id          = (int)$this->request->post('assignment_id') ?: (int)$this->request->post('id');
            $effectiveTo = trim((string)$this->request->post('effective_to'));
            $reason      = trim((string)$this->request->post('reason'));

            if ($id <= 0 || empty($effectiveTo)) {
                throw new Exception("Assignment ID and End Date are required.");
            }

            $this->inchargeService->closeInchargeAssignment($id, $effectiveTo, $reason, Auth::id() ?? 1);

            $msg = 'Sector Incharge assignment closed successfully!';

            if ($this->request->isAjax()) {
                $this->json([
                    'success' => true,
                    'message' => $msg,
                ]);
                return;
            }

            Session::flash('success', $msg);
            $this->redirect($this->getAppUrl() . '/masters/incharges');
        } catch (Exception $e) {
            if ($this->request->isAjax()) {
                $this->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
                return;
            }

            Session::flash('error', $e->getMessage());
            $this->redirect($this->getAppUrl() . '/masters/incharges');
        }
    }

    public function update(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE']);

        try {
            $id            = (int)($this->request->post('assignment_id') ?: $this->request->post('id'));
            $sectorId      = (int)$this->request->post('sector_id');
            $officerId     = (int)$this->request->post('officer_id');
            $effectiveFrom = trim((string)$this->request->post('effective_from'));
            $effectiveTo   = trim((string)$this->request->post('effective_to'));
            $reason        = trim((string)$this->request->post('reason'));
            $remarks       = trim((string)$this->request->post('remarks'));

            if ($id <= 0 || $sectorId <= 0 || $officerId <= 0 || empty($effectiveFrom)) {
                throw new Exception("Please select a valid Sector, Officer, and Effective From date.");
            }

            $this->inchargeService->updateInchargeAssignment($id, [
                'sector_id'      => $sectorId,
                'officer_id'     => $officerId,
                'effective_from' => $effectiveFrom,
                'effective_to'   => !empty($effectiveTo) ? $effectiveTo : null,
                'reason'         => $reason,
                'remarks'        => $remarks,
            ], Auth::id() ?? 1);

            $msg = 'Sector Incharge assignment updated successfully!';

            if ($this->request->isAjax()) {
                $this->json([
                    'success' => true,
                    'message' => $msg,
                ]);
                return;
            }

            Session::flash('success', $msg);
            $this->redirect($this->getAppUrl() . '/masters/incharges');
        } catch (Exception $e) {
            if ($this->request->isAjax()) {
                $this->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 400);
                return;
            }

            Session::flash('error', $e->getMessage());
            $this->redirect($this->getAppUrl() . '/masters/incharges');
        }
    }

    public function history(): void
    {
        $this->requireAuth();
        $sectorId = (int)$this->request->get('sector_id');
        $officerId = (int)$this->request->get('officer_id');

        if ($sectorId > 0) {
            $history = $this->inchargeService->getSectorHistory($sectorId);
        } elseif ($officerId > 0) {
            $history = $this->inchargeService->getOfficerInchargeHistory($officerId);
        } else {
            $history = [];
        }

        $this->json([
            'status'  => 'success',
            'success' => true,
            'data'    => $history,
            'history' => $history,
        ]);
    }

    public function report(): void
    {
        $this->requireAuth();

        $filterApplied = (bool)$this->request->get('filter');
        $dateFrom   = $this->request->get('date_from');
        $dateTo     = $this->request->get('date_to');
        $sectorId   = $this->request->get('sector_id') ? (int)$this->request->get('sector_id') : null;
        $circleId   = $this->request->get('circle_id') ? (int)$this->request->get('circle_id') : null;
        $rawOfficer = $this->request->get('officer_ids') ?? $this->request->get('officer_id');
        $sort       = trim((string)($this->request->get('sort') ?: 'circle_sector_perf'));
        $page       = max(1, (int)($this->request->get('page') ?: 1));
        $perPageRaw = $this->request->get('per_page') ?: $this->request->get('limit') ?: 25;
        $perPage    = (int)$perPageRaw;

        $officerIds = [];
        if (!empty($rawOfficer)) {
            if (is_array($rawOfficer)) {
                $officerIds = array_values(array_unique(array_filter(array_map('intval', $rawOfficer), fn($id) => $id > 0)));
            } else {
                $id = (int)$rawOfficer;
                if ($id > 0) $officerIds = [$id];
            }
        }

        $hasFilter = $filterApplied || !empty($dateFrom) || !empty($dateTo) || !empty($sectorId) || !empty($circleId) || !empty($officerIds);

        if ($hasFilter) {
            $reportData = $this->inchargeService->getInchargePerformanceReport($dateFrom, $dateTo, $sectorId, $circleId, $officerIds, $sort, $page, $perPage);
        } else {
            $reportData = [
                'date_from'             => null,
                'date_to'               => null,
                'period_name'           => '',
                'total_incharges'       => 0,
                'total_report_challans' => 0,
                'total_report_fine'     => 0.00,
                'sort'                  => $sort,
                'data'                  => [],
                'all_data'              => [],
                'pagination'            => [
                    'current_page'  => 1,
                    'per_page'      => $perPage > 0 ? $perPage : 25,
                    'total_records' => 0,
                    'total_pages'   => 1,
                ],
            ];
        }

        $allSectors  = Sector::all();
        $allCircles  = Circle::all();
        $allOfficers = Officer::all();

        $this->render('reports/incharges', [
            'title'       => 'Sector Incharge Performance Report - CTP Faisalabad',
            'report'      => $reportData,
            'allSectors'  => $allSectors,
            'allCircles'  => $allCircles,
            'allOfficers' => $allOfficers,
            'hasFilter'   => $hasFilter,
            'sort'        => $sort,
            'page'        => $page,
            'perPage'     => $perPage,
            'pagination'  => $reportData['pagination'] ?? [],
            'filters'     => [
                'date_from'   => $dateFrom ?: date('Y-m-d'),
                'date_to'     => $dateTo ?: date('Y-m-d'),
                'sector_id'   => $sectorId,
                'circle_id'   => $circleId,
                'officer_ids' => $officerIds,
                'sort'        => $sort,
                'page'        => $page,
                'per_page'    => $perPage,
            ],
        ]);
    }

    public function reportAjax(): void
    {
        $this->requireAuth();

        try {
            $dateFrom   = $this->request->get('date_from');
            $dateTo     = $this->request->get('date_to');
            $sectorId   = $this->request->get('sector_id') ? (int)$this->request->get('sector_id') : null;
            $circleId   = $this->request->get('circle_id') ? (int)$this->request->get('circle_id') : null;
            $rawOfficer = $this->request->get('officer_ids') ?? $this->request->get('officer_id');
            $sort       = trim((string)($this->request->get('sort') ?: 'circle_sector_perf'));
            $page       = max(1, (int)($this->request->get('page') ?: 1));
            $perPage    = (int)($this->request->get('per_page') ?: $this->request->get('limit') ?: 25);

            $officerIds = [];
            if (!empty($rawOfficer)) {
                if (is_array($rawOfficer)) {
                    $officerIds = array_values(array_unique(array_filter(array_map('intval', $rawOfficer), fn($id) => $id > 0)));
                } else {
                    $id = (int)$rawOfficer;
                    if ($id > 0) $officerIds = [$id];
                }
            }

            $reportData = $this->inchargeService->getInchargePerformanceReport($dateFrom, $dateTo, $sectorId, $circleId, $officerIds, $sort, $page, $perPage);

            $this->json([
                'success' => true,
                'data' => $reportData,
            ]);
        } catch (Exception $e) {
            $this->json([
                'success' => false,
                'message' => 'Unable to load Sector Incharge performance report.',
            ], 500);
        }
    }
}