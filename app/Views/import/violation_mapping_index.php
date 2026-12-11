<?php
// app/Views/import/violation_mapping_index.php
?>
<div class="container-fluid py-3">
    <!-- Header Page Title -->
    <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
        <div>
            <h4 class="fw-bold text-dark m-0 d-flex align-items-center">
                <i class="bi bi-tag-fill text-warning me-2 fs-3"></i>
                PSID Violation Code Mapping Import
            </h4>
            <span class="text-muted small">City Traffic Police Faisalabad — Attribute Enrichment & Mapping Module</span>
        </div>
        <div>
            <a href="<?= $appConfig['app_url'] ?>/import/violation-mapping/history" class="btn btn-outline-secondary btn-sm me-2">
                <i class="bi bi-clock-history me-1"></i> Import History
            </a>
            <a href="<?= $appConfig['app_url'] ?>/sample/download-violation-template" class="btn btn-outline-success btn-sm">
                <i class="bi bi-download me-1"></i> Download Sample Excel Template
            </a>
        </div>
    </div>

    <!-- Alert / Data Safety Banner -->
    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center p-3 mb-4" style="background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);">
        <i class="bi bi-shield-check text-success fs-1 me-3"></i>
        <div>
            <h6 class="fw-bold text-dark m-0">Attribute Enrichment & Zero-Insertion Guarantee</h6>
            <small class="text-muted">
                This import facility strictly updates missing or existing <code>violation_code_id</code> attributes on existing challan records using exact PSID matching. It will <strong>NEVER create new challan records</strong>, alter dates, change officer assignments, or modify fine amounts. Pre & post database total record counts will remain 100% identical.
            </small>
        </div>
    </div>

    <div class="row">
        <!-- Left Side: Upload Form Card -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                    <i class="bi bi-cloud-arrow-up text-primary me-2 fs-5"></i>
                    <h6 class="m-0 fw-bold">Select Spreadsheet File for Analysis</h6>
                </div>
                <div class="card-body p-4">
                    <form action="<?= $appConfig['app_url'] ?>/import/violation-mapping/upload" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="_csrf_token" value="<?= \App\Core\Csrf::token() ?>">

                        <div class="mb-4">
                            <label for="excel_file" class="form-label fw-bold text-dark">
                                Upload Excel or CSV Mapping Spreadsheet <span class="text-danger">*</span>
                            </label>
                            <input class="form-control form-control-lg border-2" type="file" id="excel_file" name="excel_file" accept=".xlsx, .xls, .csv" required>
                            <div class="form-text small text-muted mt-2">
                                Supported formats: <code>.xlsx</code>, <code>.xls</code>, <code>.csv</code>. Maximum file size: 50MB.
                            </div>
                        </div>

                        <div class="border rounded p-3 mb-4 bg-light">
                            <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-check2-circle text-success me-1"></i> Pre-Import Validation Rules:</h6>
                            <ul class="small text-muted mb-0 ps-3">
                                <li>Excel Rows 1–3 are automatically ignored.</li>
                                <li>Column 1 is completely ignored.</li>
                                <li>Complete PSID is read directly from <strong>Column 2</strong>.</li>
                                <li>Violation Code is extracted from <strong>Column 3</strong> and validated against official master codes.</li>
                                <li>Existing database matches with different codes will be flagged for review.</li>
                            </ul>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg shadow-sm">
                                <i class="bi bi-search me-2"></i> Upload & Preview Mapping Analysis
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Side: File Format Specification -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                    <i class="bi bi-file-earmark-spreadsheet text-success me-2 fs-5"></i>
                    <h6 class="m-0 fw-bold">Source File Structure Specification</h6>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted">
                        The supplied Excel file must adhere to the standard multi-column structure below:
                    </p>

                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm text-center align-middle small mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Row</th>
                                    <th class="bg-secondary">Column 1 (A)</th>
                                    <th class="bg-primary">Column 2 (B)</th>
                                    <th class="bg-warning text-dark">Column 3 (C)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="table-secondary text-muted">
                                    <td>1</td>
                                    <td><em>[Ignore] Header Info</em></td>
                                    <td><em>[Ignore]</em></td>
                                    <td><em>[Ignore]</em></td>
                                </tr>
                                <tr class="table-secondary text-muted">
                                    <td>2</td>
                                    <td><em>[Ignore] Title Header</em></td>
                                    <td><em>[Ignore]</em></td>
                                    <td><em>[Ignore]</em></td>
                                </tr>
                                <tr class="table-secondary text-muted">
                                    <td>3</td>
                                    <td><em>[Ignore] Sub-Header</em></td>
                                    <td><em>[Ignore]</em></td>
                                    <td><em>[Ignore]</em></td>
                                </tr>
                                <tr class="table-success">
                                    <td class="fw-bold text-success">4</td>
                                    <td class="text-muted small"><em>Ignored Data</em></td>
                                    <td class="fw-bold font-monospace text-primary">49260814557735</td>
                                    <td class="fw-bold font-monospace text-dark">6</td>
                                </tr>
                                <tr class="table-success">
                                    <td class="fw-bold text-success">5</td>
                                    <td class="text-muted small"><em>Ignored Data</em></td>
                                    <td class="fw-bold font-monospace text-primary">49260814632314</td>
                                    <td class="fw-bold font-monospace text-dark">6</td>
                                </tr>
                                <tr class="table-success">
                                    <td class="fw-bold text-success">6</td>
                                    <td class="text-muted small"><em>Ignored Data</em></td>
                                    <td class="fw-bold font-monospace text-primary">49260814199517</td>
                                    <td class="fw-bold font-monospace text-dark">24</td>
                                </tr>
                                <tr class="table-success">
                                    <td class="fw-bold text-success">7</td>
                                    <td class="text-muted small"><em>Ignored Data</em></td>
                                    <td class="fw-bold font-monospace text-primary">49260814577263</td>
                                    <td class="fw-bold font-monospace text-dark">4+2</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light rounded small">
                        <div class="fw-bold text-dark mb-1"><i class="bi bi-arrow-right-circle text-primary me-1"></i> Resulting Constructed Match key:</div>
                        <div class="font-monospace text-dark bg-white p-2 border rounded">
                            Row 4: PSID = <strong>49260814557735</strong> &rarr; Violation Code = <strong>6</strong><br>
                            Row 5: PSID = <strong>49260814632314</strong> &rarr; Violation Code = <strong>6</strong><br>
                            Row 6: PSID = <strong>49260814199517</strong> &rarr; Violation Code = <strong>24</strong><br>
                            Row 7: PSID = <strong>49260814577263</strong> &rarr; Violation Code = <strong>4+2</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
