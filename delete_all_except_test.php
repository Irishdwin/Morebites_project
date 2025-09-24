<?php
// Simple script to delete all customers except Test Customer with email customer@morebites.com

try {
    require_once __DIR__ . '/Api/login_signup/db.php';
    $db = (new Database())->getConnection();

    echo "=== Customer Deletion Script ===\n";
    echo "Goal: Keep only customer with email 'customer@morebites.com'\n\n";
    
    // Show current customers
    echo "BEFORE DELETION:\n";
    $stmt = $db->query("SELECT CustomerID, FullName, Email FROM customer ORDER BY CustomerID");
    $customers_before = $stmt->fetchAll();
    
    foreach ($customers_before as $customer) {
        $marker = ($customer['Email'] === 'customer@morebites.com') ? " [KEEP]" : " [DELETE]";
        echo "CustomerID: {$customer['CustomerID']} - {$customer['FullName']} - {$customer['Email']}$marker\n";
    }
    
    echo "\nExecuting deletion...\n";
    
    // Delete all customers except the one with email "customer@morebites.com"
    $stmt = $db->prepare("DELETE FROM customer WHERE Email != ?");
    $result = $stmt->execute(['customer@morebites.com']);
    
    if ($result) {
        $deleted_count = $stmt->rowCount();
        echo "✅ Successfully deleted $deleted_count customer(s)\n\n";
        
        // Show remaining customers
        echo "AFTER DELETION:\n";
        $stmt = $db->query("SELECT CustomerID, FullName, Email FROM customer ORDER BY CustomerID");
        $customers_after = $stmt->fetchAll();
        
        if (count($customers_after) > 0) {
            foreach ($customers_after as $customer) {
                echo "CustomerID: {$customer['CustomerID']} - {$customer['FullName']} - {$customer['Email']} [REMAINING]\n";
            }
            echo "\n✅ SUCCESS: Only the target customer remains!\n";
        } else {
            echo "❌ No customers found after deletion!\n";
        }
    } else {
        echo "❌ Failed to delete customers\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
