<?php
// app/Views/masters/violation_codes_import.php
?>
<div class="container-fluid py-3">
    <!-- Header Page Title -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold text-dark m-0 d-flex align-items-center">
                <i class="bi bi-file-earmark-arrow-up text-success me-2 fs-3"></i>
                Import Official Violation Codes Master
            </h4>
            <span class="text-muted small">City Traffic Police Faisalabad — Master Reference Data Import</span>
        </div>
        <div>
            <a href="<?= $appConfig['app_url'] ?>/masters/violation-codes" class="btn btn-outline-secondary btn-sm me-2">
                <i class="bi bi-arrow-left me-1"></i> Back to Master Registry
            </a>
            <a href="<?= $appConfig['app_url'] ?>/sample/download-official-violations-template" class="btn btn-outline-success btn-sm">
                <i class="bi bi-download me-1"></i> Download Sample Template
            </a>
        </div>
    </div>

    <!-- Non-Destructive Data Safety Banner -->
    <div class="alert alert-success border-0 shadow-sm d-flex align-items-center p-3 mb-4" style="background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);">
        <i class="bi bi-shield-check text-success fs-1 me-3"></i>
        <div>
            <h6 class="fw-bold text-dark m-0">Non-Destructive Master Reference Ingestion</h6>
            <small class="text-muted">
                This import facility strictly reads <strong>Column 1 (Code)</strong> and <strong>Column 2 (Description)</strong> to populate the master table. The existing table will <strong>NEVER be truncated or deleted</strong>, existing master IDs are preserved, and historical challan records remain 100% untouched.
            </small>
        </div>
    </div>

    <div class="row">
        <!-- Left Side: Upload Form Card -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                    <i class="bi bi-cloud-arrow-up text-success me-2 fs-5"></i>
                    <h6 class="m-0 fw-bold">Select Official Master File for Analysis</h6>
                </div>
                <div class="card-body p-4">
                    <form action="<?= $appConfig['app_url'] ?>/masters/violation-codes/upload" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="_csrf_token" value="<?= \App\Core\Csrf::token() ?>">

                        <div class="mb-4">
                            <label for="excel_file" class="form-label fw-bold text-dark">
                                Select Official Spreadsheet (.xlsx, .xls, .csv) <span class="text-danger">*</span>
                            </label>
                            <input class="form-control form-control-lg border-2" type="file" id="excel_file" name="excel_file" accept=".xlsx, .xls, .csv" required>
                            <div class="form-text small text-muted mt-2">
                                Supported file types: <code>.xlsx</code>, <code>.xls</code>, <code>.csv</code>. Maximum file size: 50MB.
                            </div>
                        </div>

                        <div class="border rounded p-3 mb-4 bg-light">
                            <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-check2-circle text-success me-1"></i> Field Mapping & Extraction Rules:</h6>
                            <ul class="small text-muted mb-0 ps-3">
                                <li><strong>Column 1:</strong> Violation Code Number (Numeric Code).</li>
                                <li><strong>Column 2:</strong> Official Violation Description / Violation Name.</li>
                                <li><strong>All Other Columns:</strong> Completely ignored (Category, Moving/Non-Moving classifications are NOT imported).</li>
                                <li><strong>Duplicate Codes:</strong> Handled safely; conflicts flagged for manual review.</li>
                            </ul>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg shadow-sm">
                                <i class="bi bi-search me-2"></i> Upload & Preview Official Master Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Side: Column Structure Visualizer -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                    <i class="bi bi-layout-three-columns text-primary me-2 fs-5"></i>
                    <h6 class="m-0 fw-bold">Official Master Spreadsheet Column Structure</h6>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted">
                        The importer processes ONLY <strong>Column 1</strong> and <strong>Column 2</strong>:
                    </p>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm align-middle small mb-0">
                            <thead class="table-dark text-center">
                                <tr>
                                    <th class="bg-primary text-white" style="width: 120px;">Column 1 (A)</th>
                                    <th class="bg-success text-white">Column 2 (B)</th>
                                    <th class="bg-secondary text-white text-muted" style="width: 130px;">Column 3+</th>
                                </tr>
                                <tr>
                                    <th class="small fw-normal">Violation Code</th>
                                    <th class="small fw-normal">Violation Description</th>
                                    <th class="small fw-normal">Other Columns</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="text-center font-monospace fw-bold text-primary">1</td>
                                    <td>Exceeding prescribed speed limit</td>
                                    <td class="text-muted small"><em>[Ignored]</em></td>
                                </tr>
                                <tr>
                                    <td class="text-center font-monospace fw-bold text-primary">2</td>
                                    <td>Carrying passengers in a public service vehicle exceeding permissible limit</td>
                                    <td class="text-muted small"><em>[Ignored]</em></td>
                                </tr>
                                <tr>
                                    <td class="text-center font-monospace fw-bold text-primary">3</td>
                                    <td>Violation of traffic signals</td>
                                    <td class="text-muted small"><em>[Ignored]</em></td>
                                </tr>
                                <tr>
                                    <td class="text-center font-monospace fw-bold text-primary">4</td>
                                    <td>Riding a two-wheel motorcycle without crash helmet</td>
                                    <td class="text-muted small"><em>[Ignored]</em></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light rounded small">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-shield-check text-success me-1"></i> Data Preservation Rule:</div>
                        <div class="text-muted">
                            Existing internal primary IDs (`violation_codes.id`) and existing code numbers are never changed, deleted, or recreated. All foreign key relationships with the 1M+ challans database remain 100% intact.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
