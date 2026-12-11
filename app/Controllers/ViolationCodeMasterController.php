<?php
// app/Controllers/ViolationCodeMasterController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ViolationCode;
use App\Services\OfficialViolationMasterImportService;
use App\Core\Session;
use App\Core\Auth;
use App\Models\ImportBatch;
use Exception;

class ViolationCodeMasterController extends Controller
{
    private OfficialViolationMasterImportService $importService;

    public function __construct()
    {
        parent::__construct();
        $this->importService = new OfficialViolationMasterImportService();
    }

    public function index(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN']);

        $violationCodes = ViolationCode::all();

        $this->render('masters/violation_codes_index', [
            'title' => 'Official Violation Codes Master Registry - CTP Faisalabad',
            'violationCodes' => $violationCodes,
        ]);
    }

    public function importIndex(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE']);
        $this->render('masters/violation_codes_import', [
            'title' => 'Import Official Violation Codes Master - CTP Faisalabad',
        ]);
    }

    public function upload(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE']);
        $this->validateCsrf();

        $file = $this->request->file('excel_file');
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = 'Please select a valid Excel (.xlsx, .xls) or CSV file.';
            if ($file && isset($file['error'])) {
                switch ($file['error']) {
                    case UPLOAD_ERR_INI_SIZE:
                    case UPLOAD_ERR_FORM_SIZE:
                        $errorMsg = 'Uploaded file exceeds the maximum allowed file size.';
                        break;
                    case UPLOAD_ERR_PARTIAL:
                        $errorMsg = 'File upload was only partially completed.';
                        break;
                    case UPLOAD_ERR_NO_FILE:
                        $errorMsg = 'No file was selected for upload.';
                        break;
                }
            }
            Session::flash('error', $errorMsg);
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/violation-codes/import');
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            Session::flash('error', 'Invalid file format. Only XLSX, XLS, and CSV spreadsheets are accepted.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/violation-codes/import');
        }

        $uploadDir = __DIR__ . '/../../storage/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $tempFileName = uniqid('vmaster_') . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file['name']);
        $targetPath = $uploadDir . $tempFileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            Session::flash('error', 'Failed to store uploaded file on server.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/violation-codes/import');
        }

        try {
            $analysis = $this->importService->parseAndAnalyze($targetPath);
            Session::set('import_preview_official_vcodes', [
                'temp_path' => $targetPath,
                'original_name' => $file['name'],
                'data' => $analysis,
            ]);

            $this->render('masters/violation_codes_preview', [
                'title' => 'Official Violation Codes Master Import Analysis & Preview',
                'originalName' => $file['name'],
                'analysis' => $analysis,
            ]);
        } catch (Exception $e) {
            if (file_exists($targetPath)) {
                unlink($targetPath);
            }
            Session::flash('error', 'Official Master Spreadsheet Parsing Error: ' . $e->getMessage());
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/violation-codes/import');
        }
    }

    public function commit(): void
    {
        $this->requireRole(['SUPER_ADMIN', 'ADMIN', 'EXECUTIVE']);
        $this->validateCsrf();

        $sessionData = Session::get('import_preview_official_vcodes');
        if (!$sessionData || !file_exists($sessionData['temp_path'])) {
            Session::flash('error', 'Master import session expired. Please upload the file again.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/violation-codes/import');
        }

        $forceApplyConflictCodes = $this->request->post('force_apply_conflict_codes') ? array_map('intval', (array)$this->request->post('force_apply_conflict_codes')) : [];

        try {
            $result = $this->importService->commitImport(
                $sessionData['data'],
                $sessionData['original_name'],
                Auth::id(),
                $forceApplyConflictCodes
            );

            // Clean temp file
            if (file_exists($sessionData['temp_path'])) {
                unlink($sessionData['temp_path']);
            }
            Session::remove('import_preview_official_vcodes');

            Session::flash('success', "Official Violation Codes Master Ingested Successfully! Batch #{$result['batch_id']}: {$result['inserted_count']} new codes added, {$result['updated_count']} descriptions updated. Master count increased from {$result['before_master_count']} to {$result['after_master_count']}. Existing challans remained 100% untouched.");
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/violation-codes');
        } catch (Exception $e) {
            Session::flash('error', 'Master Import Execution Error: ' . $e->getMessage());
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/violation-codes/import');
        }
    }

    public function downloadExceptions(): void
    {
        $this->requireAuth();
        $sessionData = Session::get('import_preview_official_vcodes');
        if (!$sessionData || empty($sessionData['data']['rows'])) {
            Session::flash('error', 'No active master import preview session found.');
            $this->redirect((require __DIR__ . '/../../config/app.php')['app_url'] . '/masters/violation-codes/import');
        }

        $rows = $sessionData['data']['rows'];
        $exceptionRows = array_filter($rows, fn($r) => $r['status'] !== 'NEW' && $r['status'] !== 'ALREADY EXISTS');

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="Official_Violation_Master_Exceptions_' . date('Y-m-d_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Source Row', 'Violation Code', 'Violation Description', 'Status', 'Reason / Conflict Details', 'Existing DB Description']);

        foreach ($exceptionRows as $r) {
            fputcsv($out, [
                $r['source_row'],
                $r['code_raw'],
                $r['name_raw'],
                $r['status'],
                $r['reason'],
                $r['existing_name'] ?? 'N/A',
            ]);
        }

        fclose($out);
        exit;
    }

    public function sampleTemplate(): void
    {
        $this->requireAuth();
        $samplePath = __DIR__ . '/../../storage/sample/CTP_Faisalabad_Official_Violation_Codes_Sample.xlsx';
        if (file_exists($samplePath)) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="CTP_Faisalabad_Official_Violation_Codes_Sample.xlsx"');
            readfile($samplePath);
            exit;
        }

        // Fallback: Generate CSV sample if XLSX template not pre-generated
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="CTP_Faisalabad_Official_Violation_Codes_Sample.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Violation Code', 'Violation Description']);
        
        $samples = [
            ['1', 'Exceeding prescribed speed limit'],
            ['2', 'Carrying passengers in a public service vehicle exceeding permissible limit'],
            ['3', 'Violation of traffic signals'],
            ['4', 'Riding a two-wheel motorcycle without crash helmet'],
            ['5', 'Using tinted glasses or black paper on vehicle windows'],
            ['6', 'Violation of line, lane, or zebra crossing discipline'],
            ['7', 'Driving a motor vehicle without a valid driving license'],
            ['8', 'Illegal, obstructive, or improper parking on public roads'],
            ['9', 'Using mobile phone or hand-held device while driving'],
            ['12', 'Overloading goods or excess passengers'],
            ['13', 'Operating vehicle without route permit or fitness certificate'],
            ['18', 'Reckless, rash, or dangerous driving endangering public safety'],
            ['19', 'Non-display of registration number plate or improper plate placement'],
            ['21', 'Display of unauthorized, fancy, or non-standard number plate'],
            ['24', 'Emitting excessive smoke or environmental pollution'],
        ];

        foreach ($samples as $s) {
            fputcsv($out, $s);
        }

        fclose($out);
        exit;
    }
}
