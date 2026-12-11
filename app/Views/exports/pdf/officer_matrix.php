<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Officer Monthly Performance Matrix - CTP Faisalabad</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8px; color: #333; margin: 10px; }
        .header-title { text-align: center; color: #004b23; margin-bottom: 3px; font-size: 15px; font-weight: bold; }
        .header-subtitle { text-align: center; font-size: 11px; font-weight: bold; margin-bottom: 15px; color: #444; }
        
        .kpi-box { width: 100%; margin-bottom: 15px; border-collapse: collapse; }
        .kpi-card { border: 1px solid #ccc; padding: 6px 10px; background: #fdfdfd; text-align: center; }
        .kpi-label { font-size: 8px; color: #666; text-transform: uppercase; font-weight: bold; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #004b23; margin-top: 3px; }
        
        table.matrix-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.matrix-table th, table.matrix-table td { border: 1px solid #999; padding: 4px 2px; text-align: center; }
        table.matrix-table th { background: #004b23; color: white; font-weight: bold; }
        table.matrix-table td.left { text-align: left; font-weight: bold; background: #f8f9fa; }
        
        .bg-light { background: #f0f0f0; }
        .text-end { text-align: right; }
        .text-success { color: #198754; font-weight: bold; }
        
        .vehicle-section { margin-top: 15px; border: 1px solid #ddd; padding: 8px; background: #fafafa; }
        .vehicle-title { font-size: 9px; font-weight: bold; color: #004b23; margin-bottom: 5px; }
        .badge { display: inline-block; padding: 3px 6px; background: #e9ecef; border: 1px solid #ccc; margin-right: 5px; font-size: 8px; border-radius: 3px; }
    </style>
</head>
<body>
    <h3 class="header-title">CITY TRAFFIC POLICE FAISALABAD</h3>
    <div class="header-subtitle">
        Individual Officer Performance Matrix: <?= htmlspecialchars($officer['officer_name'] ?? 'Officer') ?> 
        [Belt #<?= htmlspecialchars($officer['belt_no'] ?? 'N/A') ?>] — <?= htmlspecialchars($month_name) ?>
    </div>

    <!-- KPI Summary Row -->
    <table class="kpi-box">
        <tr>
            <td class="kpi-card" style="border-left: 4px solid #198754;">
                <div class="kpi-label">Officer Name</div>
                <div class="kpi-val" style="font-size: 11px; color: #333;"><?= htmlspecialchars($officer['officer_name'] ?? 'N/A') ?></div>
            </td>
            <td class="kpi-card" style="border-left: 4px solid #0d6efd;">
                <div class="kpi-label">Duty Sector</div>
                <div class="kpi-val" style="font-size: 11px; color: #0d6efd;"><?= htmlspecialchars($officer['current_sector_name'] ?? 'Unassigned') ?></div>
            </td>
            <td class="kpi-card" style="border-left: 4px solid #198754;">
                <div class="kpi-label">Total Challans</div>
                <div class="kpi-val"><?= number_format($total_count) ?></div>
            </td>
            <td class="kpi-card" style="border-left: 4px solid #0d6efd;">
                <div class="kpi-label">Total Fine Amount</div>
                <div class="kpi-val" style="color: #0d6efd;">PKR <?= number_format($total_amount, 2) ?></div>
            </td>
            <td class="kpi-card" style="border-left: 4px solid #0dcaf0;">
                <div class="kpi-label">Active Days</div>
                <div class="kpi-val" style="color: #0dcaf0;"><?= $active_days ?> days</div>
            </td>
            <td class="kpi-card" style="border-left: 4px solid #ffc107;">
                <div class="kpi-label">Challans per Day</div>
                <div class="kpi-val" style="color: #d39e00;"><?= $avg_per_day ?> / day</div>
            </td>
        </tr>
    </table>

    <!-- 1..31 Daily Matrix Grid -->
    <table class="matrix-table">
    <?php if (!empty($is_multi_month) && !empty($months_list)): ?>
        <thead>
            <tr>
                <th style="width: 140px;" class="left">Month / Day</th>
                <?php for ($d = 1; $d <= 31; $d++): ?>
                    <th><?= $d ?></th>
                <?php endfor; ?>
                <th style="background: #198754; color: white;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $grandCounts = array_fill(1, 31, 0);
            foreach ($months_list as $m):
            ?>
                <tr>
                    <td class="left"><?= htmlspecialchars($m['month_name']) ?></td>
                    <?php for ($d = 1; $d <= 31; $d++):
                        $dData = $m['daily'][$d] ?? ['count' => 0, 'in_range' => false];
                        $cnt = (int)($dData['count'] ?? 0);
                        if (!empty($dData['in_range'])):
                            $grandCounts[$d] += $cnt;
                    ?>
                            <td style="<?= $cnt > 0 ? 'background: #d1e7dd; font-weight: bold; color: #0f5132;' : 'color: #aaa;' ?>">
                                <?= $cnt > 0 ? $cnt : '-' ?>
                            </td>
                        <?php else: ?>
                            <td style="background: #f0f0f0; color: #ccc;">-</td>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <td style="background: #198754; color: white; font-weight: bold;"><?= number_format($m['total_count'] ?? 0) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr style="border-top: 2px solid #000;">
                <td class="left" style="background: #e9ecef; font-weight: bold;">GRAND TOTAL</td>
                <?php for ($d = 1; $d <= 31; $d++):
                    $gc = $grandCounts[$d];
                ?>
                    <td style="<?= $gc > 0 ? 'background: #fff3cd; font-weight: bold; color: #664d03;' : 'color: #aaa;' ?>">
                        <?= $gc > 0 ? $gc : '-' ?>
                    </td>
                <?php endfor; ?>
                <td style="background: #212529; color: #ffc107; font-weight: bold;"><?= number_format($total_count) ?></td>
            </tr>
        </tbody>
    <?php else: ?>
        <thead>
            <tr>
                <th style="width: 140px;" class="left">Metric / Day</th>
                <?php $startD = $start_day ?? 1; $endD = $end_day ?? $days_in_month ?? 30; for ($d = $startD; $d <= $endD; $d++): ?>
                    <th><?= $d ?></th>
                <?php endfor; ?>
                <th style="background: #198754; color: white;">Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="left">Challans Count</td>
                <?php $startD = $start_day ?? 1; $endD = $end_day ?? $days_in_month ?? 30; for ($d = $startD; $d <= $endD; $d++): ?>
                    <?php $c = $daily[$d]['count'] ?? 0; ?>
                    <td style="<?= $c > 0 ? 'background: #d1e7dd; font-weight: bold; color: #0f5132;' : 'color: #aaa;' ?>">
                        <?= $c > 0 ? $c : '-' ?>
                    </td>
                <?php endfor; ?>
                <td style="background: #198754; color: white; font-weight: bold;"><?= number_format($total_count) ?></td>
            </tr>
            <tr>
                <td class="left">Fine Amount (PKR)</td>
                <?php $startD = $start_day ?? 1; $endD = $end_day ?? $days_in_month ?? 30; for ($d = $startD; $d <= $endD; $d++): ?>
                    <?php $amt = $daily[$d]['amount'] ?? 0; ?>
                    <td style="<?= $amt > 0 ? 'color: #0d6efd;' : 'color: #aaa;' ?>">
                        <?= $amt > 0 ? round($amt) : '-' ?>
                    </td>
                <?php endfor; ?>
                <td style="background: #0d6efd; color: white; font-weight: bold;">PKR <?= number_format($total_amount) ?></td>
            </tr>
        </tbody>
    <?php endif; ?>
    </table>

    <!-- Vehicle Breakdown Section -->
    <?php if (!empty($vehicle_breakdown)): ?>
        <div class="vehicle-section">
            <div class="vehicle-title">VEHICLE CATEGORY & VIOLATION CODE OUTPUT BREAKDOWN</div>
            <table style="width: 100%; border-collapse: collapse; margin-top: 5px;">
                <thead>
                    <tr style="background: #e9ecef; text-align: left;">
                        <th style="border: 1px solid #ccc; padding: 4px; font-size: 8px;">Vehicle Category</th>
                        <th style="border: 1px solid #ccc; padding: 4px; font-size: 8px; text-align: center;">Challans</th>
                        <th style="border: 1px solid #ccc; padding: 4px; font-size: 8px; text-align: right;">Total Fine (PKR)</th>
                        <th style="border: 1px solid #ccc; padding: 4px; font-size: 8px;">Violation Codes Breakdown</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehicle_breakdown as $v): ?>
                        <tr>
                            <td style="border: 1px solid #ccc; padding: 4px; font-weight: bold; font-size: 8px;">
                                <?= htmlspecialchars($v['vehicle_type'] ?? 'General') ?>
                            </td>
                            <td style="border: 1px solid #ccc; padding: 4px; text-align: center; font-weight: bold; font-size: 8px;">
                                <?= number_format($v['cnt']) ?>
                            </td>
                            <td style="border: 1px solid #ccc; padding: 4px; text-align: right; font-weight: bold; font-size: 8px; color: #198754;">
                                PKR <?= number_format($v['amount'], 2) ?>
                            </td>
                            <td style="border: 1px solid #ccc; padding: 4px; font-size: 8px;">
                                <?php if (!empty($v['violation_codes'])): ?>
                                    <?php foreach ($v['violation_codes'] as $vc): ?>
                                        <span style="display: inline-block; background: #f8f9fa; border: 1px solid #ddd; padding: 2px 4px; margin: 1px; border-radius: 2px;">
                                            <strong style="color: #dc3545;">Code #<?= htmlspecialchars((string)($vc['code'] ?? $vc['code_number'] ?? '')) ?></strong>: <?= number_format((int)($vc['count'] ?? $vc['challan_count'] ?? 0)) ?> challans
                                        </span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span style="color: #888;">No violation code data</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</body>
</html>
