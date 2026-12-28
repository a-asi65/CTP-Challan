<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Violation-Vehicle wise Report - CTP Faisalabad</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 7px; color: #222; margin: 5px; }
        .header-title { text-align: center; color: #004b23; margin-bottom: 2px; font-size: 13px; font-weight: bold; }
        .header-subtitle { text-align: center; font-size: 10px; font-weight: bold; margin-bottom: 8px; color: #444; }
        
        .filter-info { margin-bottom: 8px; font-size: 8px; color: #555; background: #f8f9fa; border: 1px solid #ddd; padding: 4px 8px; border-radius: 3px; }
        
        table.matrix-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; table-layout: fixed; }
        table.matrix-table th, table.matrix-table td { border: 1px solid #777; padding: 3px 1px; text-align: center; font-size: 7px; word-wrap: break-word; }
        table.matrix-table th { background: #004b23; color: white; font-weight: bold; font-size: 7px; }
        table.matrix-table th.vcat-header { width: 100px; text-align: left; padding-left: 4px; }
        table.matrix-table td.vcat-label { text-align: left; font-weight: bold; background: #f1f3f5; padding-left: 4px; }
        
        .row-total-cell { background: #e8f5e9; font-weight: bold; color: #1b5e20; }
        .col-total-row th, .col-total-row td { background: #1b5e20; color: white; font-weight: bold; }
        .col-fine-row th, .col-fine-row td { background: #343a40; color: #ffecb3; font-weight: bold; font-size: 6px; }
        .grand-total-cell { background: #0d47a1; color: white; font-weight: bold; }
        .val-zero { color: #ccc; }
        .val-active { color: #000; font-weight: bold; }
        .amt-sub { display: block; font-size: 6px; color: #555; font-weight: normal; }
    </style>
</head>
<body>
    <h3 class="header-title">CITY TRAFFIC POLICE FAISALABAD</h3>
    <div class="header-subtitle">Violation-Vehicle wise Report</div>

    <?php 
        $codes = $matrix['codes'] ?? [];
        $vehicles = $matrix['vehicles'] ?? [];
        $colTotals = $matrix['col_totals'] ?? [];
        $colFineTotals = $matrix['col_fine_totals'] ?? [];
        $grandTotalChallans = $matrix['grand_total_challans'] ?? 0;
        $grandTotalAmount = $matrix['grand_total_amount'] ?? 0.00;
        $filters = $matrix['filters'] ?? [];
    ?>

    <div class="filter-info" style="font-size: 8.5px; padding: 5px 10px;">
        <?php if (!empty($filters['search'])): ?>
            <strong style="font-size: 9.5px; color: #004b23; margin-right: 18px; text-decoration: underline;"><?= htmlspecialchars($filters['search']) ?></strong>
        <?php endif; ?>
        <?php if (!empty($filters['circle_name'])): ?>
            <span style="margin-right: 18px;"><strong>Circle:</strong> <?= htmlspecialchars($filters['circle_name']) ?></span>
        <?php elseif (!empty($filters['circle_id'])): ?>
            <span style="margin-right: 18px;"><strong>Circle ID:</strong> <?= (int)$filters['circle_id'] ?></span>
        <?php endif; ?>
        <?php if (!empty($filters['sector_name'])): ?>
            <span style="margin-right: 18px;"><strong>Sector:</strong> <?= htmlspecialchars($filters['sector_name']) ?></span>
        <?php elseif (!empty($filters['sector_id'])): ?>
            <span style="margin-right: 18px;"><strong>Sector ID:</strong> <?= (int)$filters['sector_id'] ?></span>
        <?php endif; ?>
        <span><strong>Period:</strong> <?= htmlspecialchars($filters['date_from'] ?? date('Y-m-d')) ?> to <?= htmlspecialchars($filters['date_to'] ?? date('Y-m-d')) ?></span>
    </div>

    <table class="matrix-table">
        <thead>
            <tr>
                <th class="vcat-header">Vehicle Category</th>
                <?php foreach ($codes as $vc): ?>
                    <th title="<?= htmlspecialchars($vc['name']) ?>">Code <?= htmlspecialchars($vc['code']) ?></th>
                <?php endforeach; ?>
                <th style="background: #198754; width: 65px;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($vehicles as $v): ?>
                <tr>
                    <td class="vcat-label"><?= htmlspecialchars($v['vehicle_type']) ?></td>
                    <?php foreach ($codes as $vc): 
                        $cCode = (int)$vc['code'];
                        $cnt = (int)($v['code_counts'][$cCode] ?? 0);
                    ?>
                        <td class="<?= $cnt > 0 ? 'val-active' : 'val-zero' ?>">
                            <?= $cnt > 0 ? number_format($cnt) : '-' ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="row-total-cell">
                        <?= number_format($v['total_challans']) ?>
                        <span class="amt-sub" style="color: #1b5e20;">Rs.<?= number_format($v['total_amount']) ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="col-total-row">
                <td style="text-align: left; padding-left: 4px;">Total Challans</td>
                <?php foreach ($codes as $vc): 
                    $cCode = (int)$vc['code'];
                    $ct = (int)($colTotals[$cCode] ?? 0);
                ?>
                    <td>
                        <?= $ct > 0 ? number_format($ct) : '-' ?>
                    </td>
                <?php endforeach; ?>
                <td class="grand-total-cell" rowspan="2" style="vertical-align: middle;">
                    <?= number_format($grandTotalChallans) ?>
                    <span class="amt-sub" style="color: #e3f2fd;">Rs.<?= number_format($grandTotalAmount) ?></span>
                </td>
            </tr>
            <tr class="col-fine-row">
                <td style="text-align: left; padding-left: 4px;">Total Fine (PKR)</td>
                <?php foreach ($codes as $vc): 
                    $cCode = (int)$vc['code'];
                    $cf = (float)($colFineTotals[$cCode] ?? 0.00);
                ?>
                    <td>
                        <?= $cf > 0 ? number_format($cf) : '-' ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>
</body>
</html>
