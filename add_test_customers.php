<?php
// Script to add test customers to demonstrate the customer management system

try {
    require_once __DIR__ . '/Api/login_signup/db.php';
    $db = (new Database())->getConnection();

    echo "=== Adding Test Customers ===\n\n";
    
    // Add some test customers (both registered and guest)
    $test_customers = [
        [
            'FullName' => 'John Doe',
            'Phone' => '09123456789',
            'Email' => 'john@example.com',
            'Address' => '123 Main Street, Cagayan de Oro',
            'UserID' => null // Guest customer
        ],
        [
            'FullName' => 'Jane Smith',
            'Phone' => '09987654321',
            'Email' => 'jane@example.com',
            'Address' => '456 Oak Avenue, Cagayan de Oro',
            'UserID' => null // Guest customer
        ],
        [
            'FullName' => 'Mike Johnson',
            'Phone' => '09111222333',
            'Email' => 'mike@example.com',
            'Address' => '789 Pine Road, Cagayan de Oro',
            'UserID' => null // Guest customer
        ]
    ];
    
    $added_count = 0;
    
    foreach ($test_customers as $customer) {
        $stmt = $db->prepare("INSERT INTO customer (FullName, Phone, Email, Address, UserID) VALUES (?, ?, ?, ?, ?)");
        $result = $stmt->execute([
            $customer['FullName'],
            $customer['Phone'],
            $customer['Email'],
            $customer['Address'],
            $customer['UserID']
        ]);
        
        if ($result) {
            $added_count++;
            echo "✅ Added: {$customer['FullName']} - {$customer['Email']}\n";
        } else {
            echo "❌ Failed to add: {$customer['FullName']}\n";
        }
    }
    
    echo "\n=== Summary ===\n";
    echo "Added $added_count test customers\n\n";
    
    // Show all current customers
    echo "Current customers in database:\n";
    $stmt = $db->query("SELECT CustomerID, FullName, Email, UserID FROM customer ORDER BY CustomerID");
    $customers = $stmt->fetchAll();
    
    foreach ($customers as $customer) {
        $type = $customer['UserID'] ? 'Registered User' : 'Guest Customer';
        echo "ID: {$customer['CustomerID']} - {$customer['FullName']} - {$customer['Email']} - $type\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
