<?php
// app/Controllers/ViolationMappingController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ViolationMappingService;
use App\Core\Session;
use App\Core\Auth;
use App\Models\ImportBatch;
use Exception;

class ViolationMappingController extends Controller
{
    private ViolationMappingService $mappingService;

    public function __construct()
    {
        parent::__construct();
        $this->mappingService = new ViolationMappingService();
    }

    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE', 'DATA_ENTRY', 'OPERATOR']);
        $this->render('import/violation_mapping_index', [
            'title' => 'PSID Violation Code Mapping Import - CTP Faisalabad',
        ]);
    }

    public function upload(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE', 'DATA_ENTRY', 'OPERATOR']);
        $this->validateCsrf();

        $file = $this->request->file('excel_file');
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = 'Please select a valid Excel (.xlsx, .xls) or CSV file.';
            if ($file && isset($file['error'])) {
                switch ($file['error']) {
                    case UPLOAD_ERR_INI_SIZE:
                    case UPLOAD_ERR_FORM_SIZE:
                        $errorMsg = 'Uploaded file exceeds the maximum allowed upload file size limit.';
                        break;
                    case UPLOAD_ERR_PARTIAL:
                        $errorMsg = 'File upload was only partially completed. Please try again.';
                        break;
                    case UPLOAD_ERR_NO_FILE:
                        $errorMsg = 'No file was selected for upload.';
                        break;
                }
            }
            Session::flash('error', $errorMsg);
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import/violation-mapping');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            Session::flash('error', 'Invalid file format. Only XLSX, XLS, and CSV spreadsheets are accepted.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import/violation-mapping');
        }

        $uploadDir = __DIR__ . '/../../storage/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $tempFileName = uniqid('vmap_') . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file['name']);
        $targetPath = $uploadDir . $tempFileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            Session::flash('error', 'Failed to store uploaded file on server.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import/violation-mapping');
        }

        try {
            $analysis = $this->mappingService->parseAndAnalyze($targetPath);
            Session::set('import_preview_violation_mapping', [
                'temp_path' => $targetPath,
                'original_name' => $file['name'],
                'data' => $analysis,
            ]);

            $this->render('import/violation_mapping_preview', [
                'title' => 'Violation Code Mapping Preview & Validation Summary',
                'originalName' => $file['name'],
                'analysis' => $analysis,
            ]);
        } catch (Exception $e) {
            if (file_exists($targetPath)) {
                unlink($targetPath);
            }
            Session::flash('error', 'Spreadsheet Parsing Error: ' . $e->getMessage());
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import/violation-mapping');
        }
    }

    public function commit(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE', 'DATA_ENTRY', 'OPERATOR']);
        $this->validateCsrf();

        $sessionData = Session::get('import_preview_violation_mapping');
        if (!$sessionData || !file_exists($sessionData['temp_path'])) {
            Session::flash('error', 'Import session expired. Please upload the file again.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import/violation-mapping');
        }

        $forceApplyPsids = $this->request->post('force_apply_psids') ? (array)$this->request->post('force_apply_psids') : [];

        try {
            $result = $this->mappingService->commitMapping(
                $sessionData['data'],
                $sessionData['original_name'],
                Auth::id(),
                $forceApplyPsids
            );

            // Clean temp file
            if (file_exists($sessionData['temp_path'])) {
                unlink($sessionData['temp_path']);
            }
            Session::remove('import_preview_violation_mapping');

            Session::flash('success', "Violation Code Mapping Applied Successfully! Batch #{$result['batch_id']}: {$result['updated_count']} challans updated with violation codes. Pre & Post database count verified at {$result['before_count']} records.");
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import/violation-mapping/history');
        } catch (Exception $e) {
            Session::flash('error', 'Mapping Execution Error: ' . $e->getMessage());
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import/violation-mapping');
        }
    }

    public function downloadExceptions(): void
    {
        $this->requireAuth();
        $sessionData = Session::get('import_preview_violation_mapping');
        if (!$sessionData || empty($sessionData['data']['rows'])) {
            Session::flash('error', 'No active mapping import preview session found.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/import/violation-mapping');
        }

        $rows = $sessionData['data']['rows'];
        $unsuccessfulRows = array_filter($rows, fn($r) => $r['status'] !== 'UPDATED');

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="Violation_Mapping_Exceptions_' . date('Y-m-d_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Source Row', 'Complete PSID', 'Violation Code', 'Status', 'Reason / Issue Details']);

        foreach ($unsuccessfulRows as $r) {
            fputcsv($out, [
                $r['source_row'],
                $r['generated_psid'],
                $r['violation_code_raw'],
                $r['status'],
                $r['reason'],
            ]);
        }

        fclose($out);
        exit;
    }

    public function history(): void
    {
        $this->requireAuth();
        $batches = ImportBatch::all();
        $this->render('import/violation_mapping_history', [
            'title' => 'Violation Code Mapping Import History - CTP Faisalabad',
            'batches' => $batches,
        ]);
    }

    public function sampleTemplate(): void
    {
        $this->requireAuth();
        $samplePath = __DIR__ . '/../../storage/sample/CTP_Faisalabad_Violation_Mapping_Sample.xlsx';
        if (file_exists($samplePath)) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="CTP_Faisalabad_Violation_Mapping_Sample.xlsx"');
            readfile($samplePath);
            exit;
        }

        // Fallback: Generate CSV sample if XLSX template not pre-generated
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="CTP_Faisalabad_Violation_Mapping_Sample.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['CITY TRAFFIC POLICE FAISALABAD', 'VIOLATION CODE MAPPING IMPORT TEMPLATE', '']);
        fputcsv($out, ['Note: Rows 1-3 are ignored', 'Column 1 is ignored', 'PSID is Col 2, Violation Code is Col 3']);
        fputcsv($out, ['IGNORE_COL1', 'COMPLETE_PSID', 'VIOLATION_CODE']);
        
        $samples = [
            ['DATA_ROW_1', '49260814557735', '6'],
            ['DATA_ROW_2', '49260814632314', '6'],
            ['DATA_ROW_3', '49260814199517', '24'],
            ['DATA_ROW_4', '49260814577263', '4+2'],
            ['DATA_ROW_5', '49260814930116', '21'],
            ['DATA_ROW_6', '49260814542664', '12'],
            ['DATA_ROW_7', '49260814614999', '24'],
            ['DATA_ROW_8', '49260814864142', '21'],
            ['DATA_ROW_9', '49260814612452', '12'],
            ['DATA_ROW_10', '49260814201258', '19'],
        ];

        foreach ($samples as $s) {
            fputcsv($out, $s);
        }

        fclose($out);
        exit;
    }
}
