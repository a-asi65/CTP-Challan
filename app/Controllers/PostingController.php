<?php
// app/Controllers/PostingController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Officer;
use App\Models\Sector;
use App\Models\Circle;
use App\Models\OfficerPosting;
use Exception;

class PostingController extends Controller
{
    private function getAppUrl(): string
    {
        $config = require __DIR__ . '/../../config/app.php';
        return $config['app_url'] ?? '';
    }

    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'READER']);

        $circleId = !empty($_GET['circle_id']) ? (int)$_GET['circle_id'] : null;
        $sectorId = !empty($_GET['sector_id']) ? (int)$_GET['sector_id'] : null;
        $search = trim($_GET['search'] ?? '');

        $allCircles = Circle::all();
        $allSectors = Sector::all();
        $allOfficers = Officer::all();

        // Apply filters
        $filteredOfficers = array_filter($allOfficers, function ($off) use ($circleId, $sectorId, $search) {
            if ($sectorId && (int)($off['current_sector_id'] ?? 0) !== $sectorId) {
                return false;
            }
            if ($circleId) {
                $sec = Sector::findById((int)($off['current_sector_id'] ?? 0));
                if (!$sec || (int)($sec['circle_id'] ?? 0) !== $circleId) {
                    return false;
                }
            }
            if ($search !== '') {
                $term = strtolower($search);
                $nameMatch = str_contains(strtolower($off['officer_name']), $term);
                $badgeMatch = str_contains(strtolower($off['badge_number']), $term);
                if (!$nameMatch && !$badgeMatch) {
                    return false;
                }
            }
            return true;
        });

        $this->render('masters/postings/index', [
            'title' => 'Officer Posting Management',
            'circles' => $allCircles,
            'sectors' => $allSectors,
            'officers' => array_values($filteredOfficers),
            'selectedCircleId' => $circleId,
            'selectedSectorId' => $sectorId,
            'searchQuery' => $search,
            'maxBulkLimit' => OfficerPosting::MAX_BULK_LIMIT,
        ]);
    }

    public function history(int $id): void
    {
        $this->requireAuth();

        $officer = Officer::findById($id);
        if (!$officer) {
            Session::flash('error', 'Officer not found.');
            $this->redirect($this->getAppUrl() . '/masters/postings');
        }

        $activePosting = OfficerPosting::getActivePosting($id);
        $postingHistory = OfficerPosting::getPostingHistory($id);

        $this->render('masters/postings/history', [
            'title' => "Posting History — {$officer['officer_name']}",
            'officer' => $officer,
            'activePosting' => $activePosting,
            'postingHistory' => $postingHistory,
        ]);
    }

    public function transfer(): void
    {
        $this->requireAuth();

        if (!$this->request->isPost()) {
            $this->redirect($this->getAppUrl() . '/masters/postings');
        }

        $officerId = (int)($this->request->post('officer_id') ?? 0);
        $newSectorId = (int)($this->request->post('new_sector_id') ?? 0);
        $effectiveDate = trim((string)$this->request->post('effective_date'));
        $remarks = trim((string)$this->request->post('remarks'));
        $user = Auth::user();

        try {
            if (!$officerId || !$newSectorId || !$effectiveDate) {
                throw new Exception("Please provide all required fields: Officer, Target Sector, and Effective Date.");
            }

            OfficerPosting::transferOfficer($officerId, $newSectorId, $effectiveDate, $remarks, $user['id'] ?? null);

            Session::flash('success', "Officer posting transfer executed successfully effective {$effectiveDate}.");
        } catch (Exception $e) {
            Session::flash('error', "Posting Transfer Failed: " . $e->getMessage());
        }

        $redirectUrl = $this->request->post('redirect_to') ?: ($this->getAppUrl() . '/masters/postings');
        $this->redirect($redirectUrl);
    }

    public function bulkTransfer(): void
    {
        $this->requireAuth();

        if (!$this->request->isPost()) {
            $this->redirect($this->getAppUrl() . '/masters/postings');
        }

        $rawOfficerIds = $this->request->post('officer_ids') ?? [];
        if (is_string($rawOfficerIds)) {
            $rawOfficerIds = explode(',', $rawOfficerIds);
        }
        $officerIds = array_values(array_unique(array_filter(array_map('intval', (array)$rawOfficerIds), fn($id) => $id > 0)));
        $newSectorId = (int)($this->request->post('new_sector_id') ?? 0);
        $effectiveDate = trim((string)$this->request->post('effective_date'));
        $remarks = trim((string)$this->request->post('remarks'));
        $user = Auth::user();

        try {
            if (empty($officerIds)) {
                throw new Exception("No officers were selected for bulk transfer.");
            }
            if (!$newSectorId || !$effectiveDate) {
                throw new Exception("Please select a Target Sector and Effective Transfer Date.");
            }

            $res = OfficerPosting::bulkTransferOfficers($officerIds, $newSectorId, $effectiveDate, $remarks, $user['id'] ?? null);

            Session::flash('success', "[✓] Bulk Transfer Complete: {$res['transferred_count']} officer(s) successfully transferred effective {$effectiveDate}. Historical challan records remain intact.");
        } catch (Exception $e) {
            Session::flash('error', "[✗] Bulk Posting Transfer Failed: " . $e->getMessage());
        }

        $this->redirect($this->getAppUrl() . '/masters/postings');
    }

    public function mismatches(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE']);

        $dateFrom = trim((string)($this->request->get('date_from') ?? ''));
        $dateTo = trim((string)($this->request->get('date_to') ?? ''));

        if (empty($dateFrom)) {
            $dateFrom = date('Y-m-d');
        }
        if (empty($dateTo)) {
            $dateTo = date('Y-m-d');
        }

        $page = max(1, (int)($this->request->get('page') ?: 1));
        $limit = max(1, min(100, (int)($this->request->get('per_page') ?: $this->request->get('limit') ?: 25)));
        $offset = ($page - 1) * $limit;

        $mismatches = OfficerPosting::getPostingMismatches($dateFrom, $dateTo, $limit, $offset);
        $totalRecords = OfficerPosting::countPostingMismatches($dateFrom, $dateTo);
        $totalPages = $totalRecords > 0 ? (int)ceil($totalRecords / $limit) : 1;

        $this->render('reports/posting_mismatches', [
            'title' => 'Import Posting Mismatch Report',
            'mismatches' => $mismatches,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $limit,
                'total_records' => $totalRecords,
                'total_pages' => $totalPages,
            ]
        ]);
    }

    public function getSectorsByCircle(): void
    {
        $this->requireAuth();
        header('Content-Type: application/json');

        $circleId = (int)($this->request->get('circle_id') ?? 0);
        if ($circleId <= 0) {
            echo json_encode([]);
            exit;
        }

        $sectors = Sector::getByCircleId($circleId);
        echo json_encode($sectors);
        exit;
    }
}
