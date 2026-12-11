<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Monthly Performance Matrix - CTP Faisalabad</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8px; color: #333; }
        .header-title { text-align: center; color: #004b23; margin-bottom: 3px; font-size: 14px; }
        .header-subtitle { text-align: center; font-size: 10px; font-weight: bold; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #aaa; padding: 3px 2px; text-align: center; }
        th { background: #004b23; color: white; font-weight: bold; }
        td.left { text-align: left; font-weight: bold; }
        .bg-light { background: #f0f0f0; }
        .text-end { text-align: right; }
    </style>
</head>
<body>
    <h3 class="header-title">CITY TRAFFIC POLICE FAISALABAD</h3>
    <div class="header-subtitle">Monthly Performance Cross-Tabulation Matrix (<?= ucfirst($group_by) ?>-Wise) - <?= htmlspecialchars($month_name) ?></div>

    <table>
        <thead>
            <tr>
                <th style="width: 25px;">Sr#</th>
                <th style="width: 140px;" class="left"><?= ($group_by ?? 'officer') === 'officer' ? 'Officer Name' : 'Sector Name' ?></th>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                    <th><?= $d ?></th>
                <?php endfor; ?>
                <th>Total</th>
                <th>Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (($group_by ?? 'officer') === 'officer' && !empty($grouped_matrix)): ?>
                <?php $sr = 1; foreach ($grouped_matrix as $secGroup): ?>
                    <tr style="background: #d1e7dd; font-weight: bold;">
                        <td colspan="<?= 2 + $days_in_month + 2 ?>" style="text-align: left; padding: 4px 6px; color: #0f5132; background-color: #d1e7dd;">
                            SECTOR: <?= htmlspecialchars($secGroup['sector_name']) ?> [<?= htmlspecialchars($secGroup['sector_code']) ?>] — <?= count($secGroup['officers']) ?> Officers (Sector Total: <?= number_format($secGroup['sector_total_count']) ?> Challans | PKR <?= number_format($secGroup['sector_total_amount'], 2) ?>)
                        </td>
                    </tr>
                    <?php foreach ($secGroup['officers'] as $row): ?>
                        <tr>
                            <td><?= $sr++ ?></td>
                            <td class="left"><?= htmlspecialchars($row['entity_name']) ?></td>
                            <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                                <?php $c = $row['days'][$d] ?? 0; ?>
                                <td><?= $c > 0 ? $c : '-' ?></td>
                            <?php endfor; ?>
                            <td class="bg-light" style="font-weight: bold;"><?= number_format($row['total_count']) ?></td>
                            <td class="bg-light text-end"><?= number_format($row['total_amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <?php $sr = 1; foreach ($matrix as $row): ?>
                    <tr>
                        <td><?= $sr++ ?></td>
                        <td class="left"><?= htmlspecialchars($row['entity_name']) ?></td>
                        <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                            <?php $c = $row['days'][$d] ?? 0; ?>
                            <td><?= $c > 0 ? $c : '-' ?></td>
                        <?php endfor; ?>
                        <td class="bg-light" style="font-weight: bold;"><?= number_format($row['total_count']) ?></td>
                        <td class="bg-light text-end"><?= number_format($row['total_amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr style="background: #e9ecef; font-weight: bold;">
                <td colspan="2" class="left">DAILY GRAND TOTAL</td>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                    <td><?= number_format($day_totals[$d] ?? 0) ?></td>
                <?php endfor; ?>
                <td><?= number_format($grand_total_count) ?></td>
                <td class="text-end">PKR <?= number_format($grand_total_amount, 2) ?></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
