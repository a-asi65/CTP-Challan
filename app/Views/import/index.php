<?php
// app/Views/import/index.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">Import Challan Records (.csv / .xlsx)</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb m-0 small text-muted">
                <li class="breadcrumb-item"><a href="<?= $appConfig['app_url'] ?>/dashboard">Home</a></li>
                <li class="breadcrumb-item active">Import Challan Records</li>
            </ol>
        </nav>
    </div>
    <a href="<?= $appConfig['app_url'] ?>/sample/download" class="btn btn-outline-success btn-sm">
        <i class="bi bi-file-earmark-arrow-down me-1"></i> Download Sample Spreadsheet
    </a>
</div>

<div class="row">
    <div class="col-lg-9 mx-auto">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-success text-white py-3">
                <h5 class="card-title m-0 fs-6 text-white"><i class="bi bi-cloud-arrow-up me-2"></i> Upload Traffic Challan File (CSV or XLSX)</h5>
            </div>
            <div class="card-body p-3 p-sm-4">

                <div class="alert alert-info border-info small mb-4">
                    <h6 class="fw-bold mb-2"><i class="bi bi-info-circle me-1"></i> Required 7 Business Ingestion Fields:</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-2 text-dark">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Required Business Field</th>
                                <th>Source Header Alias Examples</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>1</td><td><strong>PSID</strong></td><td><code>PSID</code>, <code>Challan PSID</code>, <code>ID</code></td></tr>
                            <tr><td>2</td><td><strong>Payable Amount</strong></td><td><code>Payable Amount</code>, <code>Fine Amount</code>, <code>Fine</code></td></tr>
                            <tr><td>3</td><td><strong>Violator Name</strong></td><td><code>Violator Name</code>, <code>Violator</code>, <code>Offender</code></td></tr>
                            <tr><td>4</td><td><strong>Vehicle Type</strong></td><td><code>Vehicle Type</code>, <code>Vehicle</code>, <code>Category</code></td></tr>
                            <tr><td>5</td><td><strong>Challan Date</strong></td><td><code>Challan Date</code>, <code>Date</code>, <code>Issue Date</code></td></tr>
                            <tr><td>6</td><td><strong>Sector</strong></td><td><code>Sector</code>, <code>Sector Name</code>, <code>Duty Sector</code></td></tr>
                            <tr><td>7</td><td><strong>Warden Name</strong></td><td><code>Warden Name</code>, <code>Officer Name</code>, <code>Warden</code></td></tr>
                        </tbody>
                    </table>
                    </div>
                    <p class="m-0 text-muted"><em>Note: Header row is expected on <strong>Row 3</strong> (First two rows are ignored). All other non-business columns are automatically filtered out.</em></p>
                </div>

                <form action="<?= $appConfig['app_url'] ?>/import/upload" method="POST" enctype="multipart/form-data" id="importUploadForm">
                    <?= $csrfField ?>

                    <!-- Import Mode Selector -->
                    <div class="card bg-light border-0 shadow-sm mb-4">
                        <div class="card-body p-3">
                            <label class="form-label fw-bold text-dark mb-2">
                                <i class="bi bi-layers-half me-1 text-success"></i> Select Import Mode:
                            </label>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-check card p-3 h-100 border bg-white cursor-pointer shadow-2xs">
                                        <input class="form-check-input" type="radio" name="import_type" id="mode_current" value="CURRENT" checked onchange="toggleImportMode()">
                                        <label class="form-check-label w-100" for="mode_current">
                                            <strong class="text-dark d-block mb-1"><i class="bi bi-clock-history me-1 text-primary"></i> Current Operational Import</strong>
                                            <span class="small text-muted d-block">For ongoing operational daily/monthly challan imports.</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check card p-3 h-100 border border-success border-2 bg-success-subtle cursor-pointer shadow-2xs">
                                        <input class="form-check-input" type="radio" name="import_type" id="mode_historical" value="HISTORICAL" onchange="toggleImportMode()">
                                        <label class="form-check-label w-100" for="mode_historical">
                                            <strong class="text-success d-block mb-1"><i class="bi bi-shield-lock-fill me-1"></i> Historical Data Import Mode</strong>
                                            <span class="badge bg-success mb-1">Preserves Current Officer Postings</span>
                                            <span class="small text-dark d-block">Imports historical challan records while leaving current officer postings 100% untouched.</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Historical Date Period Controls -->
                            <div id="historicalPeriodCard" class="mt-3 p-3 bg-white rounded border border-success" style="display: none;">
                                <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-calendar-range text-success me-2 fs-5"></i>
                                        <span class="fw-bold small text-dark">Historical Data Target Period Selector:</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <label for="hist_year_select" class="small fw-bold text-muted m-0">Target Year:</label>
                                        <select id="hist_year_select" class="form-select form-select-sm fw-bold text-success border-success" style="width: 110px;" onchange="updateHistoricalYear()">
                                            <?php
                                            $currentYear = (int)date('Y');
                                            for ($y = $currentYear - 3; $y <= $currentYear + 2; $y++) {
                                                $selected = ($y === $currentYear) ? 'selected' : '';
                                                echo "<option value='{$y}' {$selected}>{$y}</option>";
                                            }
                                            ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-3 align-items-center mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted mb-1">Period From Date:</label>
                                        <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" value="<?= date('Y-01-01') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small text-muted mb-1">Period To Date:</label>
                                        <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" value="<?= date('Y-01-31') ?>">
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold text-muted mb-1 d-block">Quick Select Target Month:</label>
                                    <div class="d-flex flex-wrap gap-1" id="monthButtonsContainer">
                                        <?php
                                        $months = [
                                            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
                                            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
                                            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'
                                        ];
                                        foreach ($months as $mNum => $mName) {
                                            $activeClass = ($mNum === 1) ? 'btn-success text-white' : 'btn-outline-success';
                                            echo "<button type='button' class='btn btn-sm {$activeClass} hist-month-btn px-2 py-1 small fw-semibold' data-month='{$mNum}' onclick='selectMonthPeriod({$mNum}, this)'>{$mName}</button>";
                                        }
                                        ?>
                                    </div>
                                </div>

                                <small class="text-muted d-block mt-2" style="font-size: 0.78rem;">
                                    <i class="bi bi-info-circle me-1 text-primary"></i> Challan dates in the file outside the selected period range will be flagged for review to prevent accidental period overlap.
                                </small>
                            </div>

                        </div>
                    </div>

                    <!-- File Input Box -->
                    <div class="mb-4 text-center p-4 border border-2 border-dashed rounded-3 bg-light">
                        <i class="bi bi-file-earmark-spreadsheet text-success display-3 mb-2 d-block"></i>
                        <label for="excel_file" class="form-label fw-bold text-dark fs-5 mb-1">Select CSV or Excel File (.csv, .xlsx, .xls)</label>
                        <p class="text-muted small mb-3">Accepts .csv, .xlsx, or .xls files up to 10MB</p>
                        <input type="file" name="excel_file" id="excel_file" class="form-control form-control-lg mx-auto" style="max-width: 400px;" accept=".csv, .xlsx, .xls" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <a href="<?= $appConfig['app_url'] ?>/dashboard" class="btn btn-light">
                            <i class="bi bi-arrow-left me-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-success px-4 py-2 fw-semibold">
                            <i class="bi bi-search me-1"></i> Validate & Preview File Data
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
let currentSelectedMonth = 1;

function toggleImportMode() {
    const isHistorical = document.getElementById("mode_historical").checked;
    const card = document.getElementById("historicalPeriodCard");
    if (card) {
        card.style.display = isHistorical ? "block" : "none";
    }
}

function updateHistoricalYear() {
    const yearSelect = document.getElementById("hist_year_select");
    const year = yearSelect ? parseInt(yearSelect.value, 10) : new Date().getFullYear();
    setMonthPeriod(year, currentSelectedMonth);
}

function selectMonthPeriod(month, btnElement) {
    currentSelectedMonth = month;
    const yearSelect = document.getElementById("hist_year_select");
    const year = yearSelect ? parseInt(yearSelect.value, 10) : new Date().getFullYear();
    
    document.querySelectorAll(".hist-month-btn").forEach(b => {
        b.classList.remove("btn-success", "text-white");
        b.classList.add("btn-outline-success");
    });
    if (btnElement) {
        btnElement.classList.remove("btn-outline-success");
        btnElement.classList.add("btn-success", "text-white");
    }
    
    setMonthPeriod(year, month);
}

function setMonthPeriod(year, month) {
    const start = `${year}-${String(month).padStart(2, '0')}-01`;
    const lastDay = new Date(year, month, 0).getDate();
    const end = `${year}-${String(month).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
    
    document.getElementById("date_from").value = start;
    document.getElementById("date_to").value = end;
}
</script>
