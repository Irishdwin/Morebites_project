<?php
// Complete script to delete all customers except Test Customer, handling all foreign key constraints

try {
    require_once __DIR__ . '/Api/login_signup/db.php';
    $db = (new Database())->getConnection();

    echo "=== Complete Customer Cleanup ===\n";
    echo "Goal: Keep only customer with email 'customer@morebites.com'\n\n";
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Show current state
        echo "BEFORE DELETION:\n";
        $stmt = $db->query("SELECT CustomerID, FullName, Email FROM customer ORDER BY CustomerID");
        $customers_before = $stmt->fetchAll();
        
        foreach ($customers_before as $customer) {
            $marker = ($customer['Email'] === 'customer@morebites.com') ? " [KEEP]" : " [DELETE]";
            echo "CustomerID: {$customer['CustomerID']} - {$customer['FullName']} - {$customer['Email']}$marker\n";
        }
        
        // Get orders to delete
        $stmt = $db->prepare("SELECT OrderID FROM orders WHERE CustomerID IN (
            SELECT CustomerID FROM customer WHERE Email != ?
        )");
        $stmt->execute(['customer@morebites.com']);
        $orders_to_delete = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo "\nOrders to delete: " . count($orders_to_delete) . "\n";
        if (count($orders_to_delete) > 0) {
            echo "Order IDs: " . implode(', ', $orders_to_delete) . "\n";
        }
        
        echo "\nExecuting deletion in correct order...\n";
        
        // Step 1: Delete from orderproduct table
        if (count($orders_to_delete) > 0) {
            $placeholders = str_repeat('?,', count($orders_to_delete) - 1) . '?';
            $stmt = $db->prepare("DELETE FROM orderproduct WHERE OrderID IN ($placeholders)");
            $stmt->execute($orders_to_delete);
            echo "✅ Deleted orderproduct records\n";
        }
        
        // Step 2: Delete from payment table
        if (count($orders_to_delete) > 0) {
            $placeholders = str_repeat('?,', count($orders_to_delete) - 1) . '?';
            $stmt = $db->prepare("DELETE FROM payment WHERE OrderID IN ($placeholders)");
            $stmt->execute($orders_to_delete);
            echo "✅ Deleted payment records\n";
        }
        
        // Step 3: Delete from delivery table
        if (count($orders_to_delete) > 0) {
            $placeholders = str_repeat('?,', count($orders_to_delete) - 1) . '?';
            $stmt = $db->prepare("DELETE FROM delivery WHERE OrderID IN ($placeholders)");
            $stmt->execute($orders_to_delete);
            echo "✅ Deleted delivery records\n";
        }
        
        // Step 4: Delete from kitchen table
        if (count($orders_to_delete) > 0) {
            $placeholders = str_repeat('?,', count($orders_to_delete) - 1) . '?';
            $stmt = $db->prepare("DELETE FROM kitchen WHERE OrderID IN ($placeholders)");
            $stmt->execute($orders_to_delete);
            echo "✅ Deleted kitchen records\n";
        }
        
        // Step 5: Delete orders
        if (count($orders_to_delete) > 0) {
            $placeholders = str_repeat('?,', count($orders_to_delete) - 1) . '?';
            $stmt = $db->prepare("DELETE FROM orders WHERE OrderID IN ($placeholders)");
            $stmt->execute($orders_to_delete);
            echo "✅ Deleted " . count($orders_to_delete) . " order(s)\n";
        }
        
        // Step 6: Delete customers except the target one
        $stmt = $db->prepare("DELETE FROM customer WHERE Email != ?");
        $stmt->execute(['customer@morebites.com']);
        $deleted_customers_count = $stmt->rowCount();
        echo "✅ Deleted $deleted_customers_count customer(s)\n";
        
        // Commit transaction
        $db->commit();
        
        echo "\nAFTER DELETION:\n";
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
        
        // Check remaining orders
        $stmt = $db->query("SELECT COUNT(*) as count FROM orders");
        $remaining_orders = $stmt->fetch()['count'];
        echo "Remaining orders: $remaining_orders\n";
        
    } catch (Exception $e) {
        // Rollback on error
        $db->rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
