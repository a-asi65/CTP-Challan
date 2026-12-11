<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Officer Performance Report - CTP Faisalabad</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #333; margin: 15px; }
        .header-title { text-align: center; color: #004b23; margin-bottom: 3px; font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .header-subtitle { text-align: center; font-size: 11px; font-weight: bold; color: #444; margin-bottom: 4px; }
        .header-meta { text-align: center; font-size: 9px; color: #666; margin-bottom: 12px; }
        .summary-box { background: #f8f9fa; border: 1px solid #ddd; padding: 6px 10px; margin-bottom: 12px; font-size: 10px; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table td { border: none; padding: 2px 4px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        table.data-table th, table.data-table td { border: 1px solid #bbb; padding: 5px 6px; text-align: left; font-size: 9.5px; }
        table.data-table th { background: #004b23; color: white; font-weight: bold; font-size: 9.5px; text-transform: uppercase; }
        table.data-table tr:nth-child(even) { background-color: #fcfcfc; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .footer { position: fixed; bottom: 10px; left: 15px; right: 15px; font-size: 8.5px; color: #777; text-align: center; border-top: 1px solid #ddd; padding-top: 4px; }
    </style>
</head>
<body>
    <?php
        $periodText = '';
        if (!empty($date_from) && !empty($date_to)) {
            $periodText = ($date_from === $date_to)
                ? date('d M Y', strtotime($date_from))
                : date('d M Y', strtotime($date_from)) . ' to ' . date('d M Y', strtotime($date_to));
        } elseif (!empty($date_from)) {
            $periodText = 'From ' . date('d M Y', strtotime($date_from));
        } elseif (!empty($date_to)) {
            $periodText = 'Up to ' . date('d M Y', strtotime($date_to));
        } else {
            $periodText = 'All Time';
        }

        $totalOfficers = count($rows);
        $totalChallans = 0;
        $totalFine = 0.0;
        foreach ($rows as $r) {
            $totalChallans += (int)($r['total_challans'] ?? 0);
            $totalFine += (float)($r['total_amount'] ?? 0);
        }
    ?>

    <h3 class="header-title">CITY TRAFFIC POLICE FAISALABAD</h3>
    <div class="header-subtitle">Traffic Officer Performance Analytics & Output Report</div>
    <div class="header-meta">
        Period: <strong><?= htmlspecialchars($periodText) ?></strong> | Generated: <?= date('d M Y h:i A') ?>
    </div>

    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td width="30%"><strong>Total Officers Listed:</strong> <?= number_format($totalOfficers) ?></td>
                <td width="35%"><strong>Total Challans Issued:</strong> <?= number_format($totalChallans) ?></td>
                <td width="35%" class="text-end"><strong>Total Fine Amount:</strong> PKR <?= number_format($totalFine, 2) ?></td>
            </tr>
        </table>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 35px;">Sr#</th>
                <th>Officer Name</th>
                <th>Duty Sector</th>
                <th class="text-center" style="width: 75px;">Active Days</th>
                <th class="text-center" style="width: 85px;">Total Challans</th>
                <th class="text-center" style="width: 85px;">Challans / Day</th>
                <th class="text-end" style="width: 110px;">Fine Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="7" class="text-center" style="padding: 15px; color: #777;">
                        No officer performance records found for the selected filter parameters.
                    </td>
                </tr>
            <?php else: ?>
                <?php 
                $sr = 1;
                foreach ($rows as $o): 
                ?>
                    <tr>
                        <td class="text-center fw-bold"><?= $sr++ ?></td>
                        <td><strong><?= htmlspecialchars($o['officer_name'] ?? $o['name'] ?? 'N/A') ?></strong></td>
                        <td><?= htmlspecialchars($o['current_sector_name'] ?? 'Unassigned') ?></td>
                        <td class="text-center"><?= number_format((int)($o['active_days'] ?? 0)) ?></td>
                        <td class="text-center fw-bold"><?= number_format((int)($o['total_challans'] ?? 0)) ?></td>
                        <td class="text-center"><?= number_format((float)($o['avg_per_day'] ?? 0), 1) ?></td>
                        <td class="text-end fw-bold"><?= number_format((float)($o['total_amount'] ?? 0), 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <?php if (!empty($rows)): ?>
            <tfoot>
                <tr style="background: #e9ecef; font-weight: bold;">
                    <td colspan="4" class="text-end">TOTAL:</td>
                    <td class="text-center"><?= number_format($totalChallans) ?></td>
                    <td class="text-center">-</td>
                    <td class="text-end">PKR <?= number_format($totalFine, 2) ?></td>
                </tr>
            </tfoot>
        <?php endif; ?>
    </table>

    <div class="footer">
        City Traffic Police Faisalabad — Official Traffic Officer Performance & Output Metrics System
    </div>
</body>
</html>
