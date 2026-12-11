<?php
$rep = $report ?? [
    'month_name' => $month_name ?? date('F Y'),
    'summary' => $summary ?? [],
    'avg_daily_challans' => $avg_daily_challans ?? 0.0,
    'daily_breakdown' => $daily_breakdown ?? [],
];
$repMonthName = $rep['month_name'] ?? date('F Y');
$repSummary = $rep['summary'] ?? [];
$repAvgDaily = $rep['avg_daily_challans'] ?? 0.0;
$repDailyBreakdown = $rep['daily_breakdown'] ?? [];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Monthly Performance Summary - CTP Faisalabad</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #333; }
        .header-title { text-align: center; color: #004b23; margin-bottom: 5px; }
        .header-subtitle { text-align: center; font-size: 12px; font-weight: bold; margin-bottom: 20px; }
        .summary-box { background: #f8f9fa; border: 1px solid #ddd; padding: 10px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        th { background: #004b23; color: white; font-weight: bold; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .footer-signatures { margin-top: 40px; width: 100%; }
        .footer-signatures td { border: none; text-align: center; padding-top: 50px; }
    </style>
</head>
<body>
    <h2 class="header-title">CITY TRAFFIC POLICE FAISALABAD</h2>
    <div class="header-subtitle">Monthly Performance Summary Report - <?= htmlspecialchars($repMonthName) ?></div>

    <div class="summary-box">
        <strong>Total Monthly Challans:</strong> <?= number_format($repSummary['total_challans'] ?? 0) ?> &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Total Fine Collection:</strong> PKR <?= number_format($repSummary['total_amount'] ?? 0, 2) ?> &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Daily Average:</strong> <?= number_format($repAvgDaily, 1) ?>
    </div>

    <h3>Day-by-Day Performance Breakdown</h3>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th class="text-center">Active Officers</th>
                <th class="text-center">Active Sectors</th>
                <th class="text-center">Challans Issued</th>
                <th class="text-end">Fine Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($repDailyBreakdown)): ?>
                <tr><td colspan="5" class="text-center">No daily data recorded for this month.</td></tr>
            <?php else: ?>
                <?php foreach ($repDailyBreakdown as $day): ?>
                    <tr>
                        <td><?= date('d M Y (D)', strtotime($day['challan_date'])) ?></td>
                        <td class="text-center"><?= number_format($day['officer_count']) ?></td>
                        <td class="text-center"><?= number_format($day['sector_count']) ?></td>
                        <td class="text-center"><?= number_format($day['total_challans']) ?></td>
                        <td class="text-end"><?= number_format($day['total_amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="footer-signatures">
        <tr>
            <td>_______________________<br>Incharge Data Cell</td>
            <td>_______________________<br>DSP Traffic Circle</td>
            <td>_______________________<br>Chief Traffic Officer</td>
        </tr>
    </table>
</body>
</html>
