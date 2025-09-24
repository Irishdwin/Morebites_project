<?php
// Check orders that reference customers

try {
    require_once __DIR__ . '/Api/login_signup/db.php';
    $db = (new Database())->getConnection();

    echo "=== Orders Check ===\n\n";
    
    // Check all orders
    $stmt = $db->query("SELECT o.OrderID, o.CustomerID, c.FullName, o.TotalAmount, o.OrderDate 
                       FROM orders o 
                       LEFT JOIN customer c ON o.CustomerID = c.CustomerID 
                       ORDER BY o.OrderID");
    $orders = $stmt->fetchAll();
    
    if (count($orders) > 0) {
        echo "Found " . count($orders) . " order(s):\n\n";
        foreach ($orders as $order) {
            echo "OrderID: {$order['OrderID']}\n";
            echo "CustomerID: {$order['CustomerID']}\n";
            echo "Customer Name: " . ($order['FullName'] ? $order['FullName'] : 'Unknown') . "\n";
            echo "Total Amount: ₱" . number_format($order['TotalAmount'], 2) . "\n";
            echo "Order Date: {$order['OrderDate']}\n";
            echo "---\n";
        }
        
        // Check which customers have orders
        echo "\nCustomers with orders:\n";
        $stmt = $db->query("SELECT DISTINCT o.CustomerID, c.FullName, c.Email 
                           FROM orders o 
                           LEFT JOIN customer c ON o.CustomerID = c.CustomerID 
                           ORDER BY o.CustomerID");
        $customers_with_orders = $stmt->fetchAll();
        
        foreach ($customers_with_orders as $customer) {
            echo "CustomerID: {$customer['CustomerID']} - {$customer['FullName']} - {$customer['Email']}\n";
        }
    } else {
        echo "No orders found in the system.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
