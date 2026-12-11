<?php
// bin/generate_sample_csv.php

require_once __DIR__ . '/../vendor/autoload.php';

echo "Generating 5-Field Sample CSV File for CTP Faisalabad...\n";

// Row 1: Title, Row 2: Note, Row 3: Headers
$headers = ['Challan Date', 'Warden Name', 'Sector', 'Vehicle Type', 'Payable Amount', 'PSID', 'Violation Type'];
$rows = [];
$rows[] = "CITY TRAFFIC POLICE FAISALABAD — CHALLAN INGESTION FILE,,,,,,";
$rows[] = "Note: Header row is located on Row 3. Data rows begin on Row 4.,,,,,,";
$rows[] = implode(',', $headers);

$officers = ['Muhammad Ali Raza', 'Tariq Mehmood', 'Usman Ghani'];
$sectors = ['Clock Tower / City Circle', 'Peoples Colony', 'Gulberg / Canal Road'];
$vehicleTypes = ['Motorcycle', 'Car', 'Auto Rickshaw'];

for ($i = 1; $i <= 10; $i++) {
    $dateStr = sprintf('%02d-09-2026', rand(1, 5));
    $rows[] = sprintf('"%s","%s","%s","%s",1000.00,"9900%d","Signal Violation"',
        $dateStr,
        $officers[array_rand($officers)],
        $sectors[array_rand($sectors)],
        $vehicleTypes[array_rand($vehicleTypes)],
        10000 + $i
    );
}

$outputDir = __DIR__ . '/../storage/imports/';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

$csvPath = $outputDir . 'CTP_Faisalabad_Sample_Challans.csv';
file_put_contents($csvPath, implode("\n", $rows));

echo "[✓] Sample CSV file generated at: {$csvPath}\n";
