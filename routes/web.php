<?php
// routes/web.php

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ImportController;
use App\Controllers\ReportController;
use App\Controllers\ExportController;
use App\Controllers\OfficerController;
use App\Controllers\SectorController;
use App\Controllers\AuditLogController;
use App\Controllers\SampleDataController;
use App\Controllers\InchargeController;

use App\Controllers\UserController;
use App\Controllers\BackupController;

// 1. Authentication Routes
Router::get('/login', [AuthController::class, 'showLogin']);
Router::post('/login', [AuthController::class, 'login']);
Router::get('/logout', [AuthController::class, 'logout']);

// Self Change Password Routes (All Logged-In Users)
Router::get('/profile/change-password', [UserController::class, 'showChangePassword']);
Router::post('/profile/change-password', [UserController::class, 'changePassword']);

// 2. Dashboard Routes
Router::get('/', [DashboardController::class, 'index']);
Router::get('/dashboard', [DashboardController::class, 'index']);
Router::get('/dashboard/ajax/kpis', [DashboardController::class, 'kpiAjax']);
Router::get('/dashboard/ajax/trend', [DashboardController::class, 'trendAjax']);
Router::get('/dashboard/ajax/top-officers', [DashboardController::class, 'topOfficersAjax']);
Router::get('/dashboard/ajax/sectors', [DashboardController::class, 'sectorDistributionAjax']);
Router::get('/dashboard/ajax/vehicles', [DashboardController::class, 'vehicleAnalysisAjax']);
Router::get('/dashboard/ajax/top-incharges', [DashboardController::class, 'topInchargesAjax']);
Router::get('/dashboard/ajax/top-officers-non-incharge', [DashboardController::class, 'topOfficersNonInchargeAjax']);
Router::get('/dashboard/ajax/officer-vehicle-detail', [DashboardController::class, 'officerVehicleDetailAjax']);

use App\Controllers\ViolationMappingController;

// 3. Import Routes
Router::get('/import', [ImportController::class, 'index']);
Router::post('/import/upload', [ImportController::class, 'upload']);
Router::post('/import/commit', [ImportController::class, 'commit']);
Router::get('/import/history', [ImportController::class, 'history']);
Router::get('/import/download-exceptions', [ImportController::class, 'downloadExceptions']);

// Dedicated Violation Code Mapping Import Routes
Router::get('/import/violation-mapping', [ViolationMappingController::class, 'index']);
Router::post('/import/violation-mapping/upload', [ViolationMappingController::class, 'upload']);
Router::post('/import/violation-mapping/commit', [ViolationMappingController::class, 'commit']);
Router::get('/import/violation-mapping/history', [ViolationMappingController::class, 'history']);
Router::get('/import/violation-mapping/download-exceptions', [ViolationMappingController::class, 'downloadExceptions']);
Router::get('/sample/download-violation-template', [ViolationMappingController::class, 'sampleTemplate']);

// 4. Report Routes
Router::get('/reports/daily', [ReportController::class, 'daily']);
Router::get('/reports/daily/officers-ajax', [ReportController::class, 'dailyOfficersAjax']);
Router::get('/reports/daily/officer-detail-ajax', [ReportController::class, 'dailyOfficerDetailAjax']);
Router::get('/reports/monthly', [ReportController::class, 'monthly']);
Router::get('/reports/officers', [ReportController::class, 'officers']);
Router::get('/reports/officers/ajax', [ReportController::class, 'officersAjax']);
Router::get('/reports/sectors', [ReportController::class, 'sectors']);
Router::get('/reports/sectors/monthly-officers', [ReportController::class, 'sectorMonthlyOfficers']);
Router::get('/reports/officer-matrix', [ReportController::class, 'officerMatrix']);
Router::get('/reports/matrix', [ReportController::class, 'matrix']);
Router::get('/reports/challans', [ReportController::class, 'challans']);
Router::get('/reports/challans/ajax', [ReportController::class, 'challansAjax']);
Router::get('/reports/violation-vehicle', [ReportController::class, 'violationVehicle']);
Router::get('/reports/violation-vehicle/ajax', [ReportController::class, 'violationVehicleAjax']);
Router::get('/reports/violation-vehicle/officers-search', [ReportController::class, 'violationVehicleOfficersSearch']);
Router::get('/reports/datewise-sector-violations', [ReportController::class, 'datewiseSectorViolations']);
Router::get('/reports/datewise-sector-violations/ajax', [ReportController::class, 'datewiseSectorViolationsAjax']);

// 5. Export Routes
Router::get('/export/excel/daily', [ExportController::class, 'excelDaily']);
Router::get('/export/excel/monthly', [ExportController::class, 'excelMonthly']);
Router::get('/export/excel/matrix', [ExportController::class, 'excelMatrix']);
Router::get('/export/pdf/daily', [ExportController::class, 'pdfDaily']);
Router::get('/export/pdf/monthly', [ExportController::class, 'pdfMonthly']);
Router::get('/export/pdf/matrix', [ExportController::class, 'pdfMatrix']);
Router::get('/export/excel/officers', [ExportController::class, 'excelOfficers']);
Router::get('/export/pdf/officers', [ExportController::class, 'pdfOfficers']);
Router::get('/export/pdf/sectors', [ExportController::class, 'pdfSectors']);
Router::get('/export/excel/sector-detail', [ExportController::class, 'excelSectorDetail']);
Router::get('/export/pdf/sector-detail', [ExportController::class, 'pdfSectorDetail']);
Router::get('/export/pdf/officer-matrix', [ExportController::class, 'pdfOfficerMatrix']);
Router::get('/export/excel/incharges', [ExportController::class, 'excelIncharges']);
Router::get('/export/pdf/incharges', [ExportController::class, 'pdfIncharges']);
Router::get('/export/excel/violation-vehicle', [ExportController::class, 'excelViolationVehicle']);
Router::get('/export/pdf/violation-vehicle', [ExportController::class, 'pdfViolationVehicle']);
Router::get('/export/excel/datewise-sector-violations', [ExportController::class, 'excelDatewiseSectorViolations']);
Router::get('/export/pdf/datewise-sector-violations', [ExportController::class, 'pdfDatewiseSectorViolations']);
Router::get('/export/excel/challans', [ExportController::class, 'excelChallans']);
Router::get('/export/pdf/challans', [ExportController::class, 'pdfChallans']);

use App\Controllers\PostingController;

use App\Controllers\ViolationCodeMasterController;

// 6. Master Registries
Router::get('/masters/officers', [OfficerController::class, 'index']);
Router::post('/masters/officers', [OfficerController::class, 'store']);
Router::get('/masters/sectors', [SectorController::class, 'index']);
Router::post('/masters/sectors', [SectorController::class, 'store']);

// Official Violation Codes Master Registry Routes
Router::get('/masters/violation-codes', [ViolationCodeMasterController::class, 'index']);
Router::get('/masters/violation-codes/import', [ViolationCodeMasterController::class, 'importIndex']);
Router::post('/masters/violation-codes/upload', [ViolationCodeMasterController::class, 'upload']);
Router::post('/masters/violation-codes/commit', [ViolationCodeMasterController::class, 'commit']);
Router::get('/masters/violation-codes/download-exceptions', [ViolationCodeMasterController::class, 'downloadExceptions']);
Router::get('/sample/download-official-violations-template', [ViolationCodeMasterController::class, 'sampleTemplate']);

// Officer Posting Management Routes
Router::get('/masters/postings', [PostingController::class, 'index']);
Router::get('/masters/postings/history/{id}', [PostingController::class, 'history']);
Router::post('/masters/postings/transfer', [PostingController::class, 'transfer']);
Router::post('/masters/postings/bulk-transfer', [PostingController::class, 'bulkTransfer']);
Router::get('/api/sectors-by-circle', [PostingController::class, 'getSectorsByCircle']);

Router::get('/reports/incharges', [InchargeController::class, 'report']);
Router::get('/reports/incharges/ajax', [InchargeController::class, 'reportAjax']);
Router::get('/reports/posting-mismatches', [PostingController::class, 'mismatches']);

// Sector Incharge Management Routes
Router::get('/masters/incharges', [InchargeController::class, 'index']);
Router::post('/masters/incharges/assign', [InchargeController::class, 'assign']);
Router::post('/masters/incharges/close', [InchargeController::class, 'close']);
Router::post('/masters/incharges/update', [InchargeController::class, 'update']);
Router::get('/masters/incharges/history', [InchargeController::class, 'history']);

// Admin User Management Routes
Router::get('/masters/users', [UserController::class, 'index']);
Router::post('/masters/users/store', [UserController::class, 'store']);
Router::post('/masters/users/update', [UserController::class, 'update']);
Router::post('/masters/users/reset-password', [UserController::class, 'adminResetPassword']);
Router::post('/masters/users/toggle-status', [UserController::class, 'toggleStatus']);

// 7. Audit Logs
Router::get('/audit/logs', [AuditLogController::class, 'index']);

// 8. Sample Data Helpers
Router::get('/sample/download', [SampleDataController::class, 'downloadSample']);

// 9. Backup & Disaster Recovery Routes
Router::get('/backup', [BackupController::class, 'index']);
Router::get('/backup/history', [BackupController::class, 'history']);
Router::get('/backup/settings', [BackupController::class, 'settings']);
Router::post('/backup/settings', [BackupController::class, 'settings']);
Router::post('/backup/create', [BackupController::class, 'create']);
Router::post('/backup/verify', [BackupController::class, 'verify']);
Router::get('/backup/download', [BackupController::class, 'download']);
Router::post('/backup/restore', [BackupController::class, 'restore']);
Router::post('/backup/delete', [BackupController::class, 'delete']);
Router::get('/backup/report', [BackupController::class, 'exportReport']);

