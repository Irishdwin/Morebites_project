<?php
// Debug the customer API

echo "=== Debugging Customer API ===\n\n";

try {
    require_once __DIR__ . '/Api/login_signup/db.php';
    $db = (new Database())->getConnection();
    
    echo "✅ Database connection successful\n\n";
    
    // Test the query directly
    $stmt = $db->query("SELECT 
            c.CustomerID,
            c.FullName,
            c.Phone,
            c.Email,
            c.Address,
            c.CreatedAt,
            c.UserID,
            u.RoleID,
            COUNT(o.OrderID) as OrderCount,
            COALESCE(SUM(o.TotalAmount), 0) as TotalSpent
        FROM customer c
        LEFT JOIN users u ON c.UserID = u.UserID
        LEFT JOIN orders o ON c.CustomerID = o.CustomerID
        GROUP BY c.CustomerID, c.FullName, c.Phone, c.Email, c.Address, c.CreatedAt, c.UserID, u.RoleID
        ORDER BY c.CustomerID DESC");
    
    $rows = $stmt->fetchAll();
    
    echo "✅ Query executed successfully\n";
    echo "Found " . count($rows) . " customers\n\n";
    
    foreach ($rows as $row) {
        echo "CustomerID: {$row['CustomerID']}\n";
        echo "FullName: {$row['FullName']}\n";
        echo "Email: " . ($row['Email'] ? $row['Email'] : 'N/A') . "\n";
        echo "UserID: " . ($row['UserID'] ? $row['UserID'] : 'NULL') . "\n";
        echo "RoleID: " . ($row['RoleID'] ? $row['RoleID'] : 'NULL') . "\n";
        echo "OrderCount: {$row['OrderCount']}\n";
        echo "TotalSpent: {$row['TotalSpent']}\n";
        echo "---\n";
    }
    
    // Test the mapping
    echo "\n=== Testing Data Mapping ===\n";
    $customers = array_map(function($r){
        return [
            'id' => 'C' . str_pad((string)$r['CustomerID'], 3, '0', STR_PAD_LEFT),
            'customerID' => (int)$r['CustomerID'],
            'userID' => $r['UserID'] ? (int)$r['UserID'] : null,
            'roleID' => $r['RoleID'] ? (int)$r['RoleID'] : null,
            'name' => $r['FullName'],
            'phone' => $r['Phone'],
            'email' => $r['Email'],
            'address' => $r['Address'],
            'createdAt' => $r['CreatedAt'],
            'totalOrders' => (int)$r['OrderCount'],
            'totalSpent' => (float)$r['TotalSpent'],
            'customerType' => $r['UserID'] ? 'Registered User' : 'Guest Customer'
        ];
    }, $rows ?: []);
    
    echo "✅ Data mapping successful\n";
    echo "Mapped " . count($customers) . " customers\n\n";
    
    foreach ($customers as $customer) {
        echo "ID: {$customer['id']}\n";
        echo "Name: {$customer['name']}\n";
        echo "Email: " . ($customer['email'] ? $customer['email'] : 'N/A') . "\n";
        echo "Customer Type: {$customer['customerType']}\n";
        echo "---\n";
    }
    
    // Test JSON encoding
    echo "\n=== Testing JSON Encoding ===\n";
    $json_output = json_encode(['success' => true, 'data' => $customers]);
    echo "✅ JSON encoding successful\n";
    echo "JSON length: " . strlen($json_output) . " characters\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
