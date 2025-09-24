<?php
// Verify current customers after deletion

try {
    require_once __DIR__ . '/Api/login_signup/db.php';
    $db = (new Database())->getConnection();

    echo "Current customers in database:\n\n";
    $stmt = $db->query("SELECT CustomerID, UserID, FullName, Phone, Email, Address, CreatedAt FROM customer ORDER BY CustomerID");
    $customers = $stmt->fetchAll();
    
    if (count($customers) == 0) {
        echo "❌ No customers found in database.\n";
    } else {
        echo "✅ Found " . count($customers) . " customer(s):\n\n";
        foreach ($customers as $customer) {
            echo "CustomerID: " . $customer['CustomerID'] . "\n";
            echo "UserID: " . ($customer['UserID'] ? $customer['UserID'] : 'NULL') . "\n";
            echo "FullName: " . $customer['FullName'] . "\n";
            echo "Phone: " . ($customer['Phone'] ? $customer['Phone'] : 'N/A') . "\n";
            echo "Email: " . ($customer['Email'] ? $customer['Email'] : 'N/A') . "\n";
            echo "Address: " . ($customer['Address'] ? $customer['Address'] : 'N/A') . "\n";
            echo "CreatedAt: " . $customer['CreatedAt'] . "\n";
            echo "---\n";
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
