<?php
// Script to delete all customers except Test Customer, handling foreign key constraints

try {
    require_once __DIR__ . '/Api/login_signup/db.php';
    $db = (new Database())->getConnection();

    echo "=== Customer Deletion with Order Cleanup ===\n";
    echo "Goal: Keep only customer with email 'customer@morebites.com'\n\n";
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // First, show current state
        echo "BEFORE DELETION:\n";
        $stmt = $db->query("SELECT CustomerID, FullName, Email FROM customer ORDER BY CustomerID");
        $customers_before = $stmt->fetchAll();
        
        foreach ($customers_before as $customer) {
            $marker = ($customer['Email'] === 'customer@morebites.com') ? " [KEEP]" : " [DELETE]";
            echo "CustomerID: {$customer['CustomerID']} - {$customer['FullName']} - {$customer['Email']}$marker\n";
        }
        
        // Check orders
        echo "\nChecking orders...\n";
        $stmt = $db->query("SELECT COUNT(*) as count FROM orders");
        $order_count = $stmt->fetch()['count'];
        echo "Total orders: $order_count\n";
        
        if ($order_count > 0) {
            // Show orders that will be deleted
            $stmt = $db->query("SELECT o.OrderID, o.CustomerID, c.FullName, c.Email 
                               FROM orders o 
                               LEFT JOIN customer c ON o.CustomerID = c.CustomerID 
                               WHERE c.Email != 'customer@morebites.com' OR c.Email IS NULL
                               ORDER BY o.OrderID");
            $orders_to_delete = $stmt->fetchAll();
            
            if (count($orders_to_delete) > 0) {
                echo "\nOrders that will be deleted:\n";
                foreach ($orders_to_delete as $order) {
                    echo "OrderID: {$order['OrderID']} - CustomerID: {$order['CustomerID']} - {$order['FullName']}\n";
                }
            }
        }
        
        echo "\nExecuting deletion...\n";
        
        // Step 1: Delete orders for customers we want to delete
        $stmt = $db->prepare("DELETE FROM orders WHERE CustomerID IN (
            SELECT CustomerID FROM customer WHERE Email != ?
        )");
        $orders_deleted = $stmt->execute(['customer@morebites.com']);
        $deleted_orders_count = $stmt->rowCount();
        echo "✅ Deleted $deleted_orders_count order(s)\n";
        
        // Step 2: Delete customers except the target one
        $stmt = $db->prepare("DELETE FROM customer WHERE Email != ?");
        $customers_deleted = $stmt->execute(['customer@morebites.com']);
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
