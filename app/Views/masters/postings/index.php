<!-- app/Views/masters/postings/index.php -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1 text-dark">
            <i class="bi bi-person-badge text-success me-2"></i>Officer Sector Posting Management
        </h4>
        <p class="text-muted small mb-0">Assign, transfer, or bulk-reassign Wardens/Officers while maintaining strict historical challan sector integrity.</p>
    </div>
    <div>
        <?php if (\App\Core\Auth::hasRole(['SUPER_ADMIN', 'ADMIN', 'READER', 'EXECUTIVE'])): ?>
        <a href="<?= $appConfig['app_url'] ?>/reports/posting-mismatches" class="btn btn-outline-warning text-dark me-2">
            <i class="bi bi-exclamation-triangle me-1"></i> Posting Mismatches
        </a>
        <?php endif; ?>
        <a href="<?= $appConfig['app_url'] ?>/masters/officers" class="btn btn-outline-secondary">
            <i class="bi bi-people me-1"></i> Officers Registry
        </a>
    </div>
</div>

<!-- Warning Info Banner -->
<div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
    <i class="bi bi-shield-check fs-3 text-success me-3"></i>
    <div>
        <strong class="d-block text-dark">Historical Data Protection Active</strong>
        <span class="small text-muted">Posting transfers update current and future officer assignments only. Historical challans permanently remain under the sector where the offense occurred.</span>
    </div>
</div>

<!-- Filters Card with Live Hot Search -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= $appConfig['app_url'] ?>/masters/postings" class="row g-3 align-items-center" id="filter-form">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary">Circle</label>
                <select name="circle_id" class="form-select form-select-sm" id="filter-circle">
                    <option value="">-- All Circles --</option>
                    <?php foreach ($circles as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($selectedCircleId == $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['circle_name']) ?> (<?= htmlspecialchars($c['circle_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-secondary">Sector</label>
                <select name="sector_id" class="form-select form-select-sm" id="filter-sector">
                    <option value="">-- All Sectors --</option>
                    <?php foreach ($sectors as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= ($selectedSectorId == $s['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s['sector_name']) ?> (<?= htmlspecialchars($s['sector_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold text-secondary d-flex justify-content-between">
                    <span>Search Officer</span>
                    <span class="badge bg-success-subtle text-success border border-success" id="hot-search-indicator" style="font-size: 0.68rem; display: none;">
                        <i class="bi bi-lightning-charge-fill me-1"></i>Live Filtering
                    </span>
                </label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" id="search-officer-input" class="form-control form-control-sm" placeholder="Type Officer Name or Belt Number to search instantly..." value="<?= htmlspecialchars($searchQuery) ?>" autocomplete="off">
                    <button type="button" class="btn btn-outline-secondary" id="btn-clear-search-input" style="display: none;" title="Clear Search"><i class="bi bi-x"></i></button>
                </div>
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2 mt-auto">
                <button type="submit" class="btn btn-sm btn-success w-100"><i class="bi bi-funnel me-1"></i> Apply Filter</button>
                <a href="<?= $appConfig['app_url'] ?>/masters/postings" class="btn btn-sm btn-light border" title="Reset All Filters"><i class="bi bi-x-circle"></i> Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Persistent Bulk Selection Toolbar -->
<div class="card shadow-sm border-0 mb-4 bg-light border-start border-success border-4">
    <div class="card-body p-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center gap-3">
                <div class="form-check m-0">
                    <input class="form-check-input" type="checkbox" id="select-all-officers">
                    <label class="form-check-label fw-semibold text-dark small" for="select-all-officers">Select All Visible</label>
                </div>
                <span class="badge bg-success rounded-pill px-3 py-2 fs-6" id="selected-count-badge">0 / <?= $maxBulkLimit ?> Selected</span>
            </div>
            <div>
                <button type="button" class="btn btn-sm btn-success fw-semibold" id="btn-open-bulk-modal" disabled data-bs-toggle="modal" data-bs-target="#bulkTransferModal">
                    <i class="bi bi-arrow-left-right me-1"></i> Bulk Transfer Selected Officers (<span id="btn-selected-num">0</span>)
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger ms-2" id="btn-clear-selection">
                    <i class="bi bi-trash me-1"></i> Clear Selection
                </button>
            </div>
        </div>
        
        <!-- Persistent Selected Officers Badges Tray -->
        <div id="selected-tray-wrapper" style="display: none;">
            <div class="small text-muted mb-1"><i class="bi bi-layers me-1"></i> Selected Officers Basket (Persists across live search & filters):</div>
            <div class="d-flex flex-wrap gap-1 p-2 bg-white rounded border max-vh-20 overflow-auto" id="selected-badges-tray">
                <!-- Badges dynamically rendered here -->
            </div>
        </div>
    </div>
</div>

<!-- Officers Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0" id="postings-table">
                <thead class="bg-light">
                    <tr>
                        <th width="40" class="text-center">#</th>
                        <th>Warden / Officer Name</th>
                        <th>Belt Number</th>
                        <th>Rank / Designation</th>
                        <th>Current Circle</th>
                        <th>Current Sector</th>
                        <th>Posted Since</th>
                        <th class="text-center" width="180">Actions</th>
                    </tr>
                </thead>
                <tbody id="postings-tbody">
                    <?php if (empty($officers)): ?>
                        <tr id="no-records-row">
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i> No officer records match the selected filter criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($officers as $off): ?>
                            <tr class="officer-row" 
                                data-search-text="<?= htmlspecialchars(strtolower($off['officer_name'] . ' ' . $off['badge_number'] . ' ' . ($off['rank'] ?? '') . ' ' . ($off['current_sector_name'] ?? ''))) ?>">
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input officer-checkbox" value="<?= $off['id'] ?>" 
                                           data-id="<?= $off['id'] ?>"
                                           data-name="<?= htmlspecialchars($off['officer_name']) ?>" 
                                           data-badge="<?= htmlspecialchars($off['badge_number']) ?>" 
                                           data-sector="<?= htmlspecialchars($off['current_sector_name']) ?>">
                                </td>
                                <td>
                                    <div class="fw-bold text-dark officer-name-cell"><?= htmlspecialchars($off['officer_name']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace officer-badge-cell"><?= htmlspecialchars($off['badge_number']) ?></span>
                                </td>
                                <td class="small text-muted"><?= htmlspecialchars($off['rank'] ?? 'Traffic Warden') ?></td>
                                <td>
                                    <span class="badge bg-light text-success border"><i class="bi bi-diagram-3 me-1"></i><?= htmlspecialchars($off['current_circle_name'] ?? 'Unassigned') ?></span>
                                </td>
                                <td>
                                    <span class="badge <?= ($off['current_sector_name'] !== 'Unassigned') ? 'bg-success-subtle text-success border border-success' : 'bg-warning-subtle text-warning border border-warning' ?>">
                                        <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($off['current_sector_name']) ?>
                                    </span>
                                </td>
                                <td class="small font-monospace text-secondary">
                                    <?= !empty($off['posted_since']) ? date('d M Y', strtotime($off['posted_since'])) : 'N/A' ?>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-xs btn-outline-success me-1 btn-single-transfer" 
                                            data-id="<?= $off['id'] ?>"
                                            data-name="<?= htmlspecialchars($off['officer_name']) ?>"
                                            data-badge="<?= htmlspecialchars($off['badge_number']) ?>"
                                            data-circle="<?= htmlspecialchars($off['current_circle_name']) ?>"
                                            data-sector="<?= htmlspecialchars($off['current_sector_name']) ?>">
                                        <i class="bi bi-arrow-left-right me-1"></i> Transfer
                                    </button>
                                    <a href="<?= $appConfig['app_url'] ?>/masters/postings/history/<?= $off['id'] ?>" class="btn btn-xs btn-outline-secondary" title="View Posting History">
                                        <i class="bi bi-clock-history"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Single Officer Transfer Modal -->
<div class="modal fade" id="singleTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <form method="POST" action="<?= $appConfig['app_url'] ?>/masters/postings/transfer">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-arrow-left-right me-2"></i> Transfer Officer Posting</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="officer_id" id="modal-officer-id">

                    <!-- Selected Officer Summary -->
                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="fw-bold text-dark fs-6" id="modal-officer-name">--</div>
                        <div class="small text-muted mb-2">Badge / Belt No: <span class="badge bg-secondary font-monospace" id="modal-officer-badge">--</span></div>
                        <div class="d-flex gap-2">
                            <span class="badge bg-light text-secondary border">Circle: <strong id="modal-officer-circle">--</strong></span>
                            <span class="badge bg-light text-secondary border">Sector: <strong id="modal-officer-sector">--</strong></span>
                        </div>
                    </div>

                    <!-- Target Posting Inputs -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">New Target Circle <span class="text-danger">*</span></label>
                        <select class="form-select" id="single-modal-circle" required>
                            <option value="">-- Select Target Circle --</option>
                            <?php foreach ($circles as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['circle_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">New Target Sector <span class="text-danger">*</span></label>
                        <select name="new_sector_id" class="form-select" id="single-modal-sector" required disabled>
                            <option value="">-- Select Circle First --</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Effective Posting Date <span class="text-danger">*</span></label>
                        <input type="date" name="effective_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        <small class="form-text text-muted">The change takes effect on this date. Previous challans prior to this date remain in original sector.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Transfer Reason / Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2" placeholder="e.g. Routine posting transfer order..."></textarea>
                    </div>

                    <!-- Mandatory Safety Warning -->
                    <div class="alert alert-warning p-2 small m-0 border-start border-warning border-4">
                        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                        <strong>WARNING:</strong> Changing an Officer/Warden's posting will affect future/current assignment only. Existing challans will <strong>NOT</strong> be moved from their historical sectors.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i> Confirm & Execute Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Transfer Modal -->
<div class="modal fade" id="bulkTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <form method="POST" action="<?= $appConfig['app_url'] ?>/masters/postings/bulk-transfer" id="bulk-transfer-form">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-people-fill me-2"></i> Bulk Officer Posting Transfer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="officer_ids" id="bulk-officer-ids-input">

                    <div class="alert alert-success py-2 small mb-3">
                        Selected Officers: <strong id="bulk-selected-count">0</strong> / Max Limit: <strong><?= $maxBulkLimit ?></strong>
                    </div>

                    <!-- Selected Officers List Badge Box -->
                    <div class="mb-3 p-3 bg-light rounded border max-vh-25 overflow-auto" id="bulk-selected-list">
                        <!-- Populated by JS -->
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold small">New Target Circle <span class="text-danger">*</span></label>
                            <select class="form-select" id="bulk-modal-circle" required>
                                <option value="">-- Select Target Circle --</option>
                                <?php foreach ($circles as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['circle_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold small">New Target Sector <span class="text-danger">*</span></label>
                            <select name="new_sector_id" class="form-select" id="bulk-modal-sector" required disabled>
                                <option value="">-- Select Circle First --</option>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold small">Effective Posting Date <span class="text-danger">*</span></label>
                            <input type="date" name="effective_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold small">Transfer Reason / Remarks</label>
                            <input type="text" name="remarks" class="form-control" placeholder="e.g. Routine Bulk Sector Re-assignment">
                        </div>
                    </div>

                    <!-- Mandatory Safety Warning -->
                    <div class="alert alert-warning p-2 small m-0 border-start border-warning border-4">
                        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                        <strong>ATOMIC TRANSACTION NOTICE:</strong> All selected officer transfers will execute in a single transaction. Historical challan records will remain untouched in their original sectors.
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm" id="btn-submit-bulk"><i class="bi bi-check-all me-1"></i> Confirm & Execute Bulk Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const appUrl = "<?= $appConfig['app_url'] ?>";
    const maxBulkLimit = <?= $maxBulkLimit ?>;
    const STORAGE_KEY = "ctp_posting_selected_officers";

    const searchInput = document.getElementById("search-officer-input");
    const btnClearSearchInput = document.getElementById("btn-clear-search-input");
    const hotSearchIndicator = document.getElementById("hot-search-indicator");

    const selectAllCheckbox = document.getElementById("select-all-officers");
    const officerCheckboxes = document.querySelectorAll(".officer-checkbox");
    const officerRows = document.querySelectorAll(".officer-row");
    const selectedCountBadge = document.getElementById("selected-count-badge");
    const btnSelectedNum = document.getElementById("btn-selected-num");
    const btnOpenBulkModal = document.getElementById("btn-open-bulk-modal");
    const btnClearSelection = document.getElementById("btn-clear-selection");
    const selectedTrayWrapper = document.getElementById("selected-tray-wrapper");
    const selectedBadgesTray = document.getElementById("selected-badges-tray");

    const bulkOfficerIdsInput = document.getElementById("bulk-officer-ids-input");
    const bulkSelectedCount = document.getElementById("bulk-selected-count");
    const bulkSelectedList = document.getElementById("bulk-selected-list");
    const bulkTransferForm = document.getElementById("bulk-transfer-form");

    // Persistent Selection Store Helpers (sessionStorage)
    function getStoredSelection() {
        try {
            const data = sessionStorage.getItem(STORAGE_KEY);
            return data ? JSON.parse(data) : {};
        } catch (e) {
            return {};
        }
    }

    function saveStoredSelection(store) {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(store));
        } catch (e) {}
    }

    function clearStoredSelection() {
        try {
            sessionStorage.removeItem(STORAGE_KEY);
        } catch (e) {}
    }

    // Hot Live Search Implementation
    function performLiveSearch() {
        const query = searchInput ? searchInput.value.trim().toLowerCase() : "";

        if (query.length > 0) {
            if (btnClearSearchInput) btnClearSearchInput.style.display = "inline-block";
            if (hotSearchIndicator) hotSearchIndicator.style.display = "inline-block";
        } else {
            if (btnClearSearchInput) btnClearSearchInput.style.display = "none";
            if (hotSearchIndicator) hotSearchIndicator.style.display = "none";
        }

        let visibleCount = 0;
        officerRows.forEach(row => {
            const searchText = row.dataset.searchText || "";
            if (query === "" || searchText.includes(query)) {
                row.style.display = "";
                visibleCount++;
            } else {
                row.style.display = "none";
            }
        });

        // Sync Select All checkbox for currently visible rows
        const visibleCheckboxes = Array.from(officerCheckboxes).filter(cb => cb.closest("tr").style.display !== "none");
        if (selectAllCheckbox) {
            const allVisibleChecked = visibleCheckboxes.length > 0 && visibleCheckboxes.every(cb => cb.checked);
            selectAllCheckbox.checked = allVisibleChecked;
        }
    }

    if (searchInput) {
        searchInput.addEventListener("input", performLiveSearch);
        searchInput.addEventListener("keyup", performLiveSearch);
    }

    if (btnClearSearchInput) {
        btnClearSearchInput.addEventListener("click", function() {
            if (searchInput) {
                searchInput.value = "";
                performLiveSearch();
                searchInput.focus();
            }
        });
    }

    // Update UI Tray & Badges
    function renderSelectionUI() {
        const store = getStoredSelection();
        const keys = Object.keys(store);
        const count = keys.length;

        // Sync visible checkboxes with sessionStorage state
        officerCheckboxes.forEach(cb => {
            cb.checked = !!store[cb.dataset.id];
        });

        // Update counts & buttons
        selectedCountBadge.textContent = count + " / " + maxBulkLimit + " Selected";
        btnSelectedNum.textContent = count;
        btnOpenBulkModal.disabled = (count === 0);

        const visibleCheckboxes = Array.from(officerCheckboxes).filter(cb => cb.closest("tr").style.display !== "none");
        if (selectAllCheckbox) {
            const allVisibleChecked = visibleCheckboxes.length > 0 && visibleCheckboxes.every(cb => cb.checked);
            selectAllCheckbox.checked = allVisibleChecked;
        }

        // Render persistent badges tray
        if (count > 0) {
            selectedTrayWrapper.style.display = "block";
            selectedBadgesTray.innerHTML = "";
            keys.forEach(id => {
                const item = store[id];
                const badge = document.createElement("span");
                badge.className = "badge bg-secondary d-inline-flex align-items-center gap-1 p-2";
                badge.innerHTML = '<span>' + item.name + ' (' + item.badge + ')</span>' +
                                  '<button type="button" class="btn-close btn-close-white ms-1 btn-remove-officer" style="font-size: 0.55rem;" data-id="' + id + '" title="Remove"></button>';
                selectedBadgesTray.appendChild(badge);
            });

            // Bind remove button inside tray badges
            document.querySelectorAll(".btn-remove-officer").forEach(btn => {
                btn.addEventListener("click", function(e) {
                    e.stopPropagation();
                    const removeId = this.dataset.id;
                    const currentStore = getStoredSelection();
                    delete currentStore[removeId];
                    saveStoredSelection(currentStore);
                    renderSelectionUI();
                });
            });
        } else {
            selectedTrayWrapper.style.display = "none";
            selectedBadgesTray.innerHTML = "";
        }
    }

    // Handle individual checkbox changes
    officerCheckboxes.forEach(cb => {
        cb.addEventListener("change", function() {
            const store = getStoredSelection();
            const id = this.dataset.id;

            if (this.checked) {
                if (Object.keys(store).length >= maxBulkLimit) {
                    alert("Maximum selection limit is " + maxBulkLimit + " officers.");
                    this.checked = false;
                    return;
                }
                store[id] = {
                    id: id,
                    name: this.dataset.name,
                    badge: this.dataset.badge,
                    sector: this.dataset.sector
                };
            } else {
                delete store[id];
            }
            saveStoredSelection(store);
            renderSelectionUI();
        });
    });

    // Handle Select All Visible
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener("change", function() {
            const store = getStoredSelection();
            let limitAlerted = false;
            const visibleCheckboxes = Array.from(officerCheckboxes).filter(cb => cb.closest("tr").style.display !== "none");

            visibleCheckboxes.forEach(cb => {
                const id = cb.dataset.id;
                if (this.checked) {
                    if (!store[id]) {
                        if (Object.keys(store).length >= maxBulkLimit) {
                            limitAlerted = true;
                            cb.checked = false;
                        } else {
                            cb.checked = true;
                            store[id] = {
                                id: id,
                                name: cb.dataset.name,
                                badge: cb.dataset.badge,
                                sector: cb.dataset.sector
                            };
                        }
                    }
                } else {
                    cb.checked = false;
                    delete store[id];
                }
            });

            if (limitAlerted) {
                alert("Maximum selection limit is " + maxBulkLimit + " officers. Excess selections ignored.");
            }

            saveStoredSelection(store);
            renderSelectionUI();
        });
    }

    // Clear Selection Button
    if (btnClearSelection) {
        btnClearSelection.addEventListener("click", function() {
            clearStoredSelection();
            officerCheckboxes.forEach(cb => cb.checked = false);
            if (selectAllCheckbox) selectAllCheckbox.checked = false;
            renderSelectionUI();
        });
    }

    // Dynamic Sector Loading Helper
    function loadSectorsForCircle(circleId, sectorSelectElement) {
        sectorSelectElement.innerHTML = '<option value="">Loading sectors...</option>';
        sectorSelectElement.disabled = true;

        if (!circleId) {
            sectorSelectElement.innerHTML = '<option value="">-- Select Circle First --</option>';
            return;
        }

        fetch(appUrl + '/api/sectors-by-circle?circle_id=' + circleId)
            .then(res => res.json())
            .then(sectors => {
                sectorSelectElement.innerHTML = '<option value="">-- Select Target Sector --</option>';
                sectors.forEach(s => {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = s.sector_name + ' (' + s.sector_code + ')';
                    sectorSelectElement.appendChild(opt);
                });
                sectorSelectElement.disabled = false;
            })
            .catch(err => {
                sectorSelectElement.innerHTML = '<option value="">Error loading sectors</option>';
            });
    }

    // Filter Circle -> Sector Dropdown listener
    const filterCircle = document.getElementById("filter-circle");
    const filterSector = document.getElementById("filter-sector");
    if (filterCircle) {
        filterCircle.addEventListener("change", function() {
            loadSectorsForCircle(this.value, filterSector);
        });
    }

    // Single Transfer Modal Circle listener
    const singleModalCircle = document.getElementById("single-modal-circle");
    const singleModalSector = document.getElementById("single-modal-sector");
    if (singleModalCircle) {
        singleModalCircle.addEventListener("change", function() {
            loadSectorsForCircle(this.value, singleModalSector);
        });
    }

    // Bulk Transfer Modal Circle listener
    const bulkModalCircle = document.getElementById("bulk-modal-circle");
    const bulkModalSector = document.getElementById("bulk-modal-sector");
    if (bulkModalCircle) {
        bulkModalCircle.addEventListener("change", function() {
            loadSectorsForCircle(this.value, bulkModalSector);
        });
    }

    // Open Single Transfer Modal
    const singleModal = new bootstrap.Modal(document.getElementById('singleTransferModal'));
    document.querySelectorAll(".btn-single-transfer").forEach(btn => {
        btn.addEventListener("click", function() {
            document.getElementById("modal-officer-id").value = this.dataset.id;
            document.getElementById("modal-officer-name").textContent = this.dataset.name;
            document.getElementById("modal-officer-badge").textContent = this.dataset.badge;
            document.getElementById("modal-officer-circle").textContent = this.dataset.circle;
            document.getElementById("modal-officer-sector").textContent = this.dataset.sector;
            
            singleModalCircle.value = "";
            singleModalSector.innerHTML = '<option value="">-- Select Circle First --</option>';
            singleModalSector.disabled = true;

            singleModal.show();
        });
    });

    // Populate Bulk Transfer Modal from persistent store
    btnOpenBulkModal.addEventListener("click", function() {
        const store = getStoredSelection();
        const ids = Object.keys(store);

        if (ids.length === 0) {
            alert("No officers selected.");
            return;
        }

        bulkOfficerIdsInput.value = ids.join(',');
        bulkSelectedCount.textContent = ids.length;

        bulkSelectedList.innerHTML = "";
        ids.forEach(id => {
            const item = store[id];
            const badge = document.createElement("span");
            badge.className = "badge bg-secondary me-2 mb-2 p-2";
            badge.innerHTML = '<i class="bi bi-person me-1"></i>' + item.name + ' (' + item.badge + ') — <small>' + item.sector + '</small>';
            bulkSelectedList.appendChild(badge);
        });

        bulkModalCircle.value = "";
        bulkModalSector.innerHTML = '<option value="">-- Select Circle First --</option>';
        bulkModalSector.disabled = true;
    });

    // Clear stored selection on successful bulk submit
    if (bulkTransferForm) {
        bulkTransferForm.addEventListener("submit", function() {
            clearStoredSelection();
        });
    }

    // Initial trigger for search filter & selection sync
    performLiveSearch();
    renderSelectionUI();
});
</script>
