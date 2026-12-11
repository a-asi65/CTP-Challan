<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Sector Performance Report - CTP Faisalabad</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #333; }
        .header-title { text-align: center; color: #004b23; margin-bottom: 3px; font-size: 14px; }
        .header-subtitle { text-align: center; font-size: 10px; font-weight: bold; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { border: 1px solid #aaa; padding: 5px 6px; text-align: left; }
        th { background: #004b23; color: white; font-weight: bold; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
    </style>
</head>
<body>
    <h3 class="header-title">CITY TRAFFIC POLICE FAISALABAD</h3>
    <div class="header-subtitle">Duty Sector Performance Analytics & Productivity Report</div>

    <table>
        <thead>
            <tr>
                <th>Sector Code</th>
                <th>Sector Name</th>
                <th class="text-center">Active Officers</th>
                <th class="text-center">Active Days</th>
                <th class="text-center">Total Challans</th>
                <th class="text-center">Avg / Officer</th>
                <th class="text-end">Fine Amount (PKR)</th>
                <th>Top Offense</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $lastCircleName = null;
            foreach ($rows as $s): 
                $cirName = !empty($s['circle_name']) ? $s['circle_name'] : 'Unassigned Circle';
                if ($lastCircleName !== $cirName):
                    $lastCircleName = $cirName;
            ?>
                <tr style="background-color: #e9ecef;">
                    <td colspan="8" style="font-weight: bold; background-color: #e9ecef; color: #004b23;">
                        <?= htmlspecialchars($cirName) ?> Circle Jurisdiction
                    </td>
                </tr>
            <?php endif; ?>
                <tr>
                    <td><?= htmlspecialchars($s['code']) ?></td>
                    <td><strong><?= htmlspecialchars($s['sector_name']) ?></strong></td>
                    <td class="text-center"><?= number_format($s['active_officers']) ?></td>
                    <td class="text-center"><?= number_format($s['active_days']) ?></td>
                    <td class="text-center"><?= number_format($s['total_challans']) ?></td>
                    <td class="text-center"><?= number_format($s['avg_per_officer'], 1) ?></td>
                    <td class="text-end"><?= number_format($s['total_amount'], 2) ?></td>
                    <td><?= htmlspecialchars($s['top_offense'] ?? 'General') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
