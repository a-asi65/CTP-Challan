<?php
// app/Controllers/SampleDataController.php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ExcelImportService;
use App\Core\Session;
use App\Core\Auth;
use Exception;

class SampleDataController extends Controller
{
    public function downloadSample(): void
    {
        $filePath = __DIR__ . '/../../storage/imports/CTP_Faisalabad_Sample_Challans.xlsx';
        
        if (!file_exists($filePath)) {
            exec('php ' . escapeshellarg(__DIR__ . '/../../bin/generate_sample_excel.php'));
        }

        if (file_exists($filePath)) {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="CTP_Faisalabad_Sample_Challans.xlsx"');
            header('Content-Length: ' . filesize($filePath));
            readfile($filePath);
            exit;
        } else {
            die("Sample file not available.");
        }
    }

    public function seedSampleData(): void
    {
        die("Security Protection: Automatic sample data seeding is permanently disabled to protect live database records.");
    }
}
