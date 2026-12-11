<?php
// app/Views/audit/index.php
?>
<div class="pagetitle d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark m-0">System Operational Audit Trail</h1>
        <p class="text-muted small m-0">Security Log of User Ingestions, Actions & System Activity</p>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h5 class="card-title m-0 fs-6"><i class="bi bi-journal-text text-success me-2"></i> Recent System Activity Logs</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0 datatable small">
                <thead class="table-light">
                    <tr>
                        <th>Log ID</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Action / Event</th>
                        <th>Entity</th>
                        <th>Details</th>
                        <th>IP Address</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><span class="fw-bold text-muted">#<?= $log['id'] ?></span></td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($log['user_name'] ?? 'System / Anonymous') ?></td>
                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($log['user_role'] ?? 'System') ?></span></td>
                            <td><span class="badge bg-dark font-monospace"><?= htmlspecialchars($log['action']) ?></span></td>
                            <td><?= htmlspecialchars(!empty($log['entity_type']) ? ($log['entity_type'] . (!empty($log['entity_id']) ? " (#{$log['entity_id']})" : '')) : 'N/A') ?></td>
                            <td class="font-monospace text-truncate" style="max-width: 250px;"><?= htmlspecialchars($log['details'] ?? '') ?></td>
                            <td><code><?= htmlspecialchars($log['ip_address']) ?></code></td>
                            <td class="text-muted"><?= date('d M Y, h:i A', strtotime($log['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
