<?php
$rep = $report ?? [
    'date' => $date ?? date('Y-m-d'),
    'summary' => $summary ?? [],
    'by_sector' => $by_sector ?? [],
    'by_officer' => $by_officer ?? [],
];
$repDate = !empty($rep['date']) ? $rep['date'] : date('Y-m-d');
$repSummary = $rep['summary'] ?? [];
$repBySector = $rep['by_sector'] ?? [];
$repByOfficer = $rep['by_officer'] ?? [];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Daily Performance Report - CTP Faisalabad</title>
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
    <div class="header-subtitle">Daily Performance & Aggregation Report (<?= date('d F Y', strtotime($repDate)) ?>)</div>

    <div class="summary-box">
        <strong>Total Challans Issued:</strong> <?= number_format($repSummary['total_challans'] ?? 0) ?> &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Total Fine Amount:</strong> PKR <?= number_format($repSummary['total_amount'] ?? 0, 2) ?> &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Active Officers:</strong> <?= number_format($repSummary['active_officers'] ?? 0) ?>
    </div>

    <h3>1. Sector-Wise Breakdown</h3>
    <table>
        <thead>
            <tr>
                <th>Sector Code</th>
                <th>Sector Name</th>
                <th class="text-center">Officers</th>
                <th class="text-center">Challans</th>
                <th class="text-end">Fine Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($repBySector)): ?>
                <tr><td colspan="5" class="text-center">No sector data recorded for this date.</td></tr>
            <?php else: ?>
                <?php foreach ($repBySector as $sec): ?>
                    <tr>
                        <td><?= htmlspecialchars($sec['code'] ?? '') ?></td>
                        <td><?= htmlspecialchars($sec['sector_name'] ?? '') ?></td>
                        <td class="text-center"><?= number_format($sec['officer_count'] ?? 0) ?></td>
                        <td class="text-center"><?= number_format($sec['total_challans'] ?? 0) ?></td>
                        <td class="text-end"><?= number_format($sec['total_amount'] ?? 0, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <h3>2. Top Active Officers</h3>
    <table>
        <thead>
            <tr>
                <th>Belt #</th>
                <th>Officer Name</th>
                <th>Duty Sector</th>
                <th class="text-center">Challans</th>
                <th class="text-end">Fine Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($repByOfficer)): ?>
                <tr><td colspan="5" class="text-center">No officer performance recorded for this date.</td></tr>
            <?php else: ?>
                <?php foreach ($repByOfficer as $off): ?>
                    <tr>
                        <td><?= htmlspecialchars($off['belt_no'] ?? '') ?></td>
                        <td><?= htmlspecialchars($off['officer_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($off['duty_sector_name'] ?? '') ?></td>
                        <td class="text-center"><?= number_format($off['total_challans'] ?? 0) ?></td>
                        <td class="text-end"><?= number_format($off['total_amount'] ?? 0, 2) ?></td>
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
