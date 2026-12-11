<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($title ?? 'Datewise Sector Violation Mapping Report') ?></title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #222; margin: 15px; }
        .header-title { text-align: center; color: #004b23; margin-bottom: 3px; font-size: 16px; font-weight: bold; }
        .header-subtitle { text-align: center; font-size: 12px; font-weight: bold; margin-bottom: 12px; color: #444; }
        
        .filter-info { margin-bottom: 12px; font-size: 9px; color: #444; background: #f8f9fa; border: 1px solid #ddd; padding: 6px 10px; border-radius: 4px; }
        
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data-table th, table.data-table td { border: 1px solid #666; padding: 6px 8px; text-align: left; font-size: 9px; }
        table.data-table th { background: #004b23; color: white; font-weight: bold; text-align: center; }
        table.data-table td.text-center { text-align: center; }
        table.data-table td.text-end { text-align: right; }
        
        .val-mapped { color: #2e7d32; font-weight: bold; }
        .val-unmapped { color: #c62828; font-weight: bold; }
        .tfoot-row th { background: #1b5e20; color: white; font-weight: bold; }
        .circle-label { font-size: 8px; color: #004b23; font-weight: bold; text-transform: uppercase; margin-bottom: 2px; }
        .sector-label { font-size: 10px; font-weight: bold; color: #111; }
    </style>
</head>
<body>
    <h3 class="header-title">CITY TRAFFIC POLICE FAISALABAD</h3>
    <div class="header-subtitle">Datewise Sector Violation Code Mapping Report</div>

    <?php 
        $rows = $report['rows'] ?? [];
        $summary = $report['summary'] ?? [];
        $uniqueDates = array_values(array_unique(array_filter(array_column($rows, 'challan_date'))));
        $hasMultiDates = count($uniqueDates) > 1 || ($dateFrom !== $dateTo);
    ?>

    <div class="filter-info">
        <strong>Date Range:</strong> <?= htmlspecialchars($dateFrom) ?> to <?= htmlspecialchars($dateTo) ?> | 
        <strong>Total Date-Sector Records:</strong> <?= count($rows) ?> |
        <strong>Generated On:</strong> <?= date('Y-m-d H:i:s') ?>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <?php if ($hasMultiDates): ?>
                    <th style="text-align: left; width: 110px;">Challan Date</th>
                    <th style="text-align: left;">Circle / Sector Name</th>
                <?php else: ?>
                    <th style="text-align: left;">Circle / Sector Name</th>
                <?php endif; ?>
                <th style="width: 100px;">Total PSIDs</th>
                <th style="width: 130px;">Mapped WITH Code</th>
                <th style="width: 130px;">Mapped WITHOUT Code</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="<?= $hasMultiDates ? 5 : 4 ?>" style="text-align: center; padding: 15px;">No records found matching the criteria.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <?php if ($hasMultiDates): ?>
                            <td>
                                <strong style="color: #004b23; font-size: 9px;"><?= !empty($r['challan_date']) ? date('d-M-Y', strtotime($r['challan_date'])) : 'N/A' ?></strong>
                                <?php if (!empty($r['challan_date'])): ?>
                                    <div style="font-size: 7.5px; color: #666;"><?= date('l', strtotime($r['challan_date'])) ?></div>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td>
                            <div class="sector-label"><?= htmlspecialchars($r['sector_name'] ?? 'N/A') ?></div>
                            <div class="circle-label"><?= htmlspecialchars($r['circle_name'] ?? 'N/A') ?></div>
                        </td>
                        <td style="text-align: center; font-weight: bold;"><?= number_format($r['total_psid']) ?></td>
                        <td style="text-align: center;" class="val-mapped">
                            <?= number_format($r['mapped_with_violation']) ?>
                            <?php if ($r['total_psid'] > 0): ?>
                                <span style="font-size: 7.5px; color: #2e7d32;">(<?= $r['mapped_percentage'] ?>%)</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;" class="val-unmapped">
                            <?= number_format($r['mapped_without_violation']) ?>
                            <?php if ($r['total_psid'] > 0): ?>
                                <span style="font-size: 7.5px; color: #c62828;">(<?= $r['unmapped_percentage'] ?>%)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <?php if (!empty($rows)): ?>
        <tfoot>
            <tr class="tfoot-row">
                <th colspan="<?= $hasMultiDates ? 2 : 1 ?>" style="text-align: left; padding-left: 8px;">GRAND TOTAL (<?= count($rows) ?> Records)</th>
                <th style="text-align: center;"><?= number_format($summary['grand_total_psid'] ?? 0) ?></th>
                <th style="text-align: center;"><?= number_format($summary['grand_mapped_with'] ?? 0) ?></th>
                <th style="text-align: center;"><?= number_format($summary['grand_mapped_without'] ?? 0) ?></th>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</body>
</html>