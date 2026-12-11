<?php
// app/Controllers/ImportController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ExcelImportService;
use App\Core\Session;
use App\Core\Auth;
use App\Models\ImportBatch;
use Exception;

class ImportController extends Controller
{
    private ExcelImportService $importService;

    public function __construct()
    {
        parent::__construct();
        $this->importService = new ExcelImportService();
    }

    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE', 'DATA_ENTRY', 'OPERATOR']);
        $this->render('import/index', [
            'title' => 'Import Challan Data (XLSX) - CTP Faisalabad',
        ]);
    }

    public function upload(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE', 'DATA_ENTRY', 'OPERATOR']);
        $this->validateCsrf();

        $importType = in_array($this->request->post('import_type'), ['CURRENT', 'HISTORICAL']) ? $this->request->post('import_type') : 'CURRENT';
        $dateFrom = $this->request->post('date_from') ? (string)$this->request->post('date_from') : null;
        $dateTo = $this->request->post('date_to') ? (string)$this->request->post('date_to') : null;

        $file = $this->request->file('excel_file');
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', 'Please select a valid Excel or CSV file.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'])) {
            Session::flash('error', 'Invalid file type. Only XLSX, XLS, and CSV spreadsheets are accepted.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import');
        }

        $uploadDir = __DIR__ . '/../../storage/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $tempFileName = uniqid('challan_') . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file['name']);
        $targetPath = $uploadDir . $tempFileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            Session::flash('error', 'Failed to save uploaded file on server.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import');
        }

        try {
            $preview = $this->importService->parseAndValidate($targetPath, $importType, $dateFrom, $dateTo);
            Session::set('import_preview', [
                'temp_path' => $targetPath,
                'original_name' => $file['name'],
                'data' => $preview,
            ]);

            $this->render('import/preview', [
                'title' => ($importType === 'HISTORICAL' ? 'Historical' : 'Current') . ' Ingestion Preview & Validation',
                'originalName' => $file['name'],
                'preview' => $preview,
            ]);
        } catch (Exception $e) {
            if (file_exists($targetPath)) {
                unlink($targetPath);
            }
            Session::flash('error', 'Spreadsheet Parsing Error: ' . $e->getMessage());
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import');
        }
    }

    public function commit(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE', 'DATA_ENTRY', 'OPERATOR']);
        $this->validateCsrf();

        $sessionData = Session::get('import_preview');
        if (!$sessionData || !file_exists($sessionData['temp_path'])) {
            Session::flash('error', 'Import session expired. Please upload the file again.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import');
        }

        try {
            $result = $this->importService->commitImport(
                $sessionData['data'],
                $sessionData['original_name'],
                Auth::id()
            );

            // Clean up temp file & session
            if (file_exists($sessionData['temp_path'])) {
                unlink($sessionData['temp_path']);
            }
            Session::remove('import_preview');

            $modeText = ($result['import_type'] === 'HISTORICAL') ? 'Historical Data' : 'Current Data';
            Session::flash('success', "{$modeText} Import Successful! Batch #{$result['batch_id']} committed: {$result['inserted_count']} challans inserted, {$result['duplicate_count']} duplicates skipped. Current officer postings left 100% untouched.");
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/reports/monthly');
        } catch (Exception $e) {
            Session::flash('error', 'Import Execution Error: ' . $e->getMessage());
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import');
        }
    }

    public function downloadExceptions(): void
    {
        $this->requireAuth();
        $sessionData = Session::get('import_preview');
        if (!$sessionData || empty($sessionData['data']['rows'])) {
            Session::flash('error', 'No active import preview session found.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import');
        }

        $rows = $sessionData['data']['rows'];
        $invalidOrDupRows = array_filter($rows, fn($r) => $r['status'] !== 'valid');

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="Import_Exception_Report_' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Row #', 'PSID', 'Challan Date', 'Warden Name', 'Sector', 'Violator Name', 'Vehicle Type', 'Fine Amount (PKR)', 'Status', 'Issue / Error Details']);

        foreach ($invalidOrDupRows as $r) {
            fputcsv($out, [
                $r['row_number'],
                $r['psid'] ?? $r['psid_raw'] ?? 'N/A',
                $r['challan_date'] ?? $r['challan_date_raw'] ?? 'N/A',
                $r['officer_raw'] ?? 'N/A',
                $r['sector_raw'] ?? 'N/A',
                $r['violator_name'] ?? 'N/A',
                $r['vehicle_type'] ?? 'N/A',
                $r['fine_amount'] ?? 0.00,
                strtoupper($r['status']),
                implode(' | ', $r['errors'] ?? []),
            ]);
        }

        fclose($out);
        exit;
    }

    public function history(): void
    {
        $this->requireAuth();
        $batches = ImportBatch::all();
        $this->render('import/history', [
            'title' => 'Excel Import Batch History - CTP Faisalabad',
            'batches' => $batches,
        ]);
    }
}
