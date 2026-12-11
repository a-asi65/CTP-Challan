<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($title ?? 'Sector Incharge Performance Report') ?></title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 11px; color: #222; margin: 0; padding: 10px; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; border-bottom: 2px solid #004b23; padding-bottom: 8px; }
        .header-title { font-size: 16px; font-weight: bold; color: #004b23; text-transform: uppercase; text-align: center; }
        .header-subtitle { font-size: 12px; font-weight: bold; text-align: center; color: #444; margin-top: 3px; }
        .summary-box { background: #f8f9fa; border: 1px solid #ddd; padding: 10px; margin-bottom: 15px; border-radius: 4px; }
        .summary-box table { width: 100%; border-collapse: collapse; }
        .summary-box td { padding: 4px; font-size: 11px; }
        .report-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .report-table th { background: #004b23; color: #ffffff; padding: 6px 8px; font-size: 10px; text-transform: uppercase; text-align: left; border: 1px solid #00381a; }
        .report-table td { padding: 6px 8px; border: 1px solid #ddd; font-size: 10px; }
        .report-table tr:nth-child(even) { background-color: #f9f9f9; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .footer { position: fixed; bottom: 10px; left: 10px; right: 10px; font-size: 9px; color: #666; text-align: center; border-top: 1px solid #ddd; padding-top: 5px; }
    </style>
</head>
<body>

    <table class="header-table">
        <tr>
            <td class="header-title">CITY TRAFFIC POLICE FAISALABAD</td>
        </tr>
        <tr>
            <td class="header-subtitle">SECTOR INCHARGE PERFORMANCE REPORT</td>
        </tr>
        <tr>
            <td class="text-center" style="font-size: 10px; color: #666; padding-top: 4px;">
                Period: <?= htmlspecialchars($report['period_name']) ?> | Generated: <?= date('d M Y h:i A') ?>
            </td>
        </tr>
    </table>

    <div class="summary-box">
        <table>
            <tr>
                <td width="25%"><strong>Total Incharges Listed:</strong> <?= number_format($report['total_incharges']) ?></td>
                <td width="35%"><strong>Total Challans Issued:</strong> <?= number_format($report['total_report_challans']) ?></td>
                <td width="40%"><strong>Total Fine Amount:</strong> PKR <?= number_format($report['total_report_fine'], 2) ?></td>
            </tr>
        </table>
    </div>

    <?php
        $isOneDay = (!empty($report['date_from']) && !empty($report['date_to']) && $report['date_from'] === $report['date_to']);
    ?>

    <table class="report-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 35px;">#</th>
                <th>Officer Name</th>
                <th>Duty Sector</th>
                <th class="text-center">Total Challans</th>
                <th class="text-center">Active Days</th>
                <?php if (!$isOneDay): ?>
                    <th class="text-center">Avg / Day</th>
                <?php endif; ?>
                <th class="text-end">Total Fine (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($report['data'])): ?>
                <tr>
                    <td colspan="<?= $isOneDay ? 6 : 7 ?>" class="text-center" style="padding: 15px; color: #777;">
                        No Sector Incharge performance data recorded for the selected period.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($report['data'] as $idx => $row): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= $idx + 1 ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($row['officer_name']) ?></td>
                        <td>
                            <strong><?= htmlspecialchars($row['sector_name']) ?></strong>
                            <br><small style="color: #666; font-size: 9px;"><?= htmlspecialchars($row['circle_name']) ?></small>
                        </td>
                        <td class="text-center fw-bold"><?= number_format($row['total_challans']) ?></td>
                        <td class="text-center"><?= number_format($row['active_days'] ?? 0) ?> days</td>
                        <?php if (!$isOneDay): ?>
                            <td class="text-center"><?= number_format($row['avg_daily_challans'], 1) ?></td>
                        <?php endif; ?>
                        <td class="text-end fw-bold">PKR <?= number_format($row['total_fine'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr style="background-color: #e9ecef; font-weight: bold;">
                <td colspan="3" class="text-end">GRAND TOTAL:</td>
                <td class="text-center"><?= number_format($report['total_report_challans']) ?></td>
                <td></td>
                <?php if (!$isOneDay): ?>
                    <td></td>
                <?php endif; ?>
                <td class="text-end">PKR <?= number_format($report['total_report_fine'], 2) ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        City Traffic Police Faisalabad — Official Sector Incharge Performance & CTO Executive Analytics System
    </div>

</body>
</html>
