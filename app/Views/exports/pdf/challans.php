<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Raw Challan Records Explorer - CTP Faisalabad</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 7.5px;
            color: #222;
            margin: 0;
            padding: 5px;
        }
        .header-title {
            text-align: center;
            color: #004b23;
            font-size: 13px;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .header-subtitle {
            text-align: center;
            font-size: 9.5px;
            font-weight: bold;
            color: #444;
            margin: 0 0 8px 0;
        }
        .meta-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            background-color: #f8f9fa;
            border: 1px solid #ced4da;
        }
        .meta-box td {
            padding: 3px 6px;
            font-size: 7.5px;
            border: none;
            color: #333;
        }
        .meta-box td strong {
            color: #004b23;
        }
        table.records-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        table.records-table th, table.records-table td {
            border: 1px solid #aaa;
            padding: 3px 4px;
            font-size: 7.5px;
            vertical-align: middle;
        }
        table.records-table th {
            background-color: #004b23;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
        }
        table.records-table th.text-center, table.records-table td.text-center {
            text-align: center;
        }
        table.records-table th.text-end, table.records-table td.text-end {
            text-align: right;
        }
        tr.even {
            background-color: #fbfbfb;
        }
        tr.sector-divider td {
            background-color: #e9ecef;
            font-weight: bold;
            color: #004b23;
            padding: 4px 6px;
            border-top: 1.5px solid #004b23;
            border-bottom: 1.5px solid #004b23;
        }
        .total-row th, .total-row td {
            background-color: #e8f5e9;
            font-weight: bold;
            color: #1b5e20;
            border-top: 2px solid #004b23;
        }
        .footer-note {
            font-size: 6.5px;
            color: #777;
            text-align: right;
            margin-top: 4px;
        }
    </style>
</head>
<body>
    <div class="header-title">CITY TRAFFIC POLICE FAISALABAD</div>
    <div class="header-subtitle">Raw Challan Records Explorer</div>

    <table class="meta-box">
        <tr>
            <td style="width: 33%;"><strong>Period:</strong> <?= htmlspecialchars($meta['date_range'] ?? 'All Dates') ?></td>
            <td style="width: 33%;"><strong>Circle:</strong> <?= htmlspecialchars($meta['circle_name'] ?? 'All Circles') ?></td>
            <td style="width: 34%;"><strong>Sector:</strong> <?= htmlspecialchars($meta['sector_name'] ?? 'All Sectors') ?></td>
        </tr>
        <tr>
            <td><strong>Officer:</strong> <?= htmlspecialchars($meta['officer_name'] ?? 'All Officers') ?></td>
            <td><strong>Violation Status:</strong> <?= htmlspecialchars($meta['violation_status'] ?? 'All') ?></td>
            <td><strong>Vehicle Type:</strong> <?= htmlspecialchars($meta['vehicle_type'] ?? 'All') ?></td>
        </tr>
        <tr>
            <td><strong>Search Filter:</strong> <?= htmlspecialchars(!empty($meta['search']) ? $meta['search'] : 'None') ?></td>
            <td><strong>Total Records:</strong> <?= number_format($summary['total_challans'] ?? count($challans)) ?></td>
            <td><strong>Total Fine:</strong> PKR <?= number_format($summary['total_fine'] ?? 0, 2) ?></td>
        </tr>
    </table>

    <table class="records-table">
        <thead>
            <tr>
                <th style="width: 38px;" class="text-center">ID</th>
                <th style="width: 80px;" class="text-center">PSID</th>
                <th style="width: 58px;" class="text-center">Date</th>
                <th style="width: 100px;">Violation Codes</th>
                <th style="width: 110px;">Violator Name</th>
                <th style="width: 120px;">Warden / Officer</th>
                <th style="width: 90px;">Duty Sector</th>
                <th style="width: 65px;" class="text-center">Vehicle</th>
                <th style="width: 70px;" class="text-end">Fine (PKR)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($challans)): ?>
                <tr>
                    <td colspan="9" class="text-center" style="padding: 15px; color: #777;">
                        No challan records found matching the specified filter criteria.
                    </td>
                </tr>
            <?php else: ?>
                <?php 
                    $lastSector = null;
                    $sortBy = $filters['sort_by'] ?? 'sector_officer_asc';
                    $rowIdx = 0;
                    foreach ($challans as $c): 
                        $rowIdx++;
                        $secName = $c['sector_name'] ?? 'N/A';
                        $showDivider = ($sortBy === 'sector_officer_asc') && ($secName !== $lastSector);
                        if ($showDivider) {
                            $lastSector = $secName;
                        }
                ?>
                    <?php if ($showDivider): ?>
                        <tr class="sector-divider">
                            <td colspan="9">
                                Duty Sector: <?= htmlspecialchars($secName) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <tr class="<?= $rowIdx % 2 === 0 ? 'even' : '' ?>">
                        <td class="text-center" style="font-family: monospace;">#<?= $c['id'] ?></td>
                        <td class="text-center" style="font-family: monospace;"><?= htmlspecialchars((string)($c['psid'] ?? 'N/A')) ?></td>
                        <td class="text-center"><?= date('d-M-Y', strtotime($c['challan_date'])) ?></td>
                        <td>
                            <?php if (!empty($c['violation_code_number']) && $c['violation_code_number'] !== 'Not Assigned'): ?>
                                <?= htmlspecialchars($c['violation_code_number']) ?>
                            <?php else: ?>
                                <span style="color: #888; font-style: italic;">Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars(!empty($c['violator_name']) ? $c['violator_name'] : 'N/A') ?></td>
                        <td>
                            <strong><?= htmlspecialchars($c['officer_name'] ?? 'N/A') ?></strong>
                            <?php if (!empty($c['badge_number'])): ?>
                                <span style="color: #666; font-size: 6.5px;">(<?= htmlspecialchars($c['badge_number']) ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($c['sector_name'] ?? 'N/A') ?></td>
                        <td class="text-center"><?= htmlspecialchars($c['vehicle_type'] ?? 'N/A') ?></td>
                        <td class="text-end" style="font-weight: bold; color: #004b23;"><?= number_format($c['fine_amount'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="8" class="text-end" style="font-size: 8px;">
                        TOTAL (<?= number_format(count($challans)) ?> Records)
                    </td>
                    <td class="text-end" style="font-size: 8px;">
                        <?= number_format($summary['total_fine'] ?? 0, 2) ?>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer-note">
        Generated on: <?= date('d M Y, h:i A') ?> | City Traffic Police Faisalabad Management System
    </div>
</body>
</html>

