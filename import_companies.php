<?php
require __DIR__ . '/includes/db.php';

$csvFile = __DIR__ . '/storage/akhk_companies_cleaned.csv';

if (!file_exists($csvFile)) {
    die("CSV file not found.");
}

$handle = fopen($csvFile, 'r');

if ($handle === false) {
    die("Unable to open CSV.");
}

fgetcsv($handle); // skip header

$insertCompany = $pdo->prepare("
    INSERT IGNORE INTO companies (company_name)
    VALUES (?)
");

$getCompanyId = $pdo->prepare("
    SELECT id FROM companies WHERE company_name = ?
");

$insertNumber = $pdo->prepare("
    INSERT INTO company_numbers (company_id, contact_name, phone_number)
    VALUES (?, ?, ?)
");

$count = 0;

while (($data = fgetcsv($handle)) !== false) {

    $companyName = trim($data[0]);
    $contactName = !empty($data[1]) ? trim($data[1]) : null;
    $phoneNumber = trim($data[2]);

    if (!$companyName || !$phoneNumber) {
        continue;
    }

    // Insert company if not exists
    $insertCompany->execute([$companyName]);

    // Get company ID
    $getCompanyId->execute([$companyName]);
    $companyId = $getCompanyId->fetchColumn();

    // Insert phone number
    $insertNumber->execute([$companyId, $contactName, $phoneNumber]);

    $count++;
}

fclose($handle);

echo "Import completed. Inserted {$count} phone records.";
