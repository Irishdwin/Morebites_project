<?php
require_once 'Api/login_signup/db.php';
$db = (new Database())->getConnection();
$stmt = $db->query('SELECT CustomerID, FullName, Email FROM customer');
$customers = $stmt->fetchAll();
echo "Remaining customers: " . count($customers) . "\n";
foreach($customers as $c) {
    echo "ID: " . $c['CustomerID'] . " - " . $c['FullName'] . " - " . $c['Email'] . "\n";
}
?>
