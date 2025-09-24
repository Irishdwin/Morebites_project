<?php
// Script to delete all customers except the one with email "customer@morebites.com" (Test Customer)

error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    require_once __DIR__ . '/Api/login_signup/db.php';
    $db = (new Database())->getConnection();

    echo "<h2>Customer Deletion Script</h2>";
    echo "<h3>Database: morebites_db</h3>";
    echo "<p><strong>Goal:</strong> Keep only customer with email 'customer@morebites.com' (Test Customer)</p>";
    
    // First, show current customers
    echo "<h3>Before Deletion:</h3>";
    $stmt = $db->query("SELECT CustomerID, UserID, FullName, Phone, Email, Address, CreatedAt FROM customer ORDER BY CustomerID");
    $customers_before = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; width: 100%;'>";
    echo "<tr style='background-color: #f8f9fa;'>";
    echo "<th>CustomerID</th><th>UserID</th><th>FullName</th><th>Phone</th><th>Email</th><th>Address</th><th>CreatedAt</th>";
    echo "</tr>";
    
    foreach ($customers_before as $customer) {
        $rowStyle = $customer['Email'] === 'customer@morebites.com' ? 'background-color: #d4edda;' : '';
        echo "<tr style='$rowStyle'>";
        echo "<td>" . htmlspecialchars($customer['CustomerID']) . "</td>";
        echo "<td>" . ($customer['UserID'] ? htmlspecialchars($customer['UserID']) : 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($customer['FullName']) . "</td>";
        echo "<td>" . htmlspecialchars($customer['Phone'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($customer['Email'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($customer['Address'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($customer['CreatedAt']) . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    // Check if the target customer exists
    $stmt = $db->prepare("SELECT * FROM customer WHERE Email = ?");
    $stmt->execute(['customer@morebites.com']);
    $target_customer = $stmt->fetch();
    
    if ($target_customer) {
        echo "<p style='color: green;'>✅ Target customer found: " . htmlspecialchars($target_customer['FullName']) . " (CustomerID: " . $target_customer['CustomerID'] . ")</p>";
    } else {
        echo "<p style='color: red;'>❌ Customer with email 'customer@morebites.com' not found!</p>";
        echo "<p>Available emails: ";
        $emails = array_filter(array_column($customers_before, 'Email'));
        echo implode(', ', $emails);
        echo "</p>";
    }

    // Delete all customers except the one with email "customer@morebites.com"
    echo "<h3>Executing Deletion...</h3>";
    $stmt = $db->prepare("DELETE FROM customer WHERE Email != ?");
    $result = $stmt->execute(['customer@morebites.com']);
    
    if ($result) {
        $deleted_count = $stmt->rowCount();
        echo "<h3>Deletion Results:</h3>";
        echo "<p style='color: green; font-weight: bold;'>✅ Successfully deleted $deleted_count customer(s)</p>";
        echo "<p>Only customer with email 'customer@morebites.com' remains in the database.</p>";
        
        // Show remaining customers after deletion
        echo "<h3>After Deletion:</h3>";
        $stmt = $db->query("SELECT CustomerID, UserID, FullName, Phone, Email, Address, CreatedAt FROM customer ORDER BY CustomerID");
        $customers_after = $stmt->fetchAll();
        
        if (count($customers_after) > 0) {
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0; width: 100%;'>";
            echo "<tr style='background-color: #f8f9fa;'>";
            echo "<th>CustomerID</th><th>UserID</th><th>FullName</th><th>Phone</th><th>Email</th><th>Address</th><th>CreatedAt</th>";
            echo "</tr>";
            
            foreach ($customers_after as $customer) {
                echo "<tr style='background-color: #d4edda;'>";
                echo "<td>" . htmlspecialchars($customer['CustomerID']) . "</td>";
                echo "<td>" . ($customer['UserID'] ? htmlspecialchars($customer['UserID']) : 'NULL') . "</td>";
                echo "<td>" . htmlspecialchars($customer['FullName']) . "</td>";
                echo "<td>" . htmlspecialchars($customer['Phone'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($customer['Email'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($customer['Address'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($customer['CreatedAt']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            echo "<div style='background-color: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "<h4 style='color: #155724; margin: 0;'>✅ SUCCESS!</h4>";
            echo "<p style='color: #155724; margin: 5px 0;'>Only the customer with email 'customer@morebites.com' remains in the database.</p>";
            echo "</div>";
        } else {
            echo "<p style='color: red;'>No customers found after deletion!</p>";
        }
        
    } else {
        echo "<p style='color: red; font-weight: bold;'>❌ Failed to delete customers</p>";
    }

} catch (Exception $e) {
    echo "<p style='color: red; font-weight: bold;'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1200px;
    margin: 20px auto;
    padding: 20px;
    background-color: #f5f5f5;
}
table {
    background: white;
    border-radius: 5px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}
th, td {
    padding: 8px;
    text-align: left;
    border: 1px solid #ddd;
}
th {
    background-color: #f8f9fa;
    font-weight: bold;
}
h2, h3 {
    color: #333;
}
</style>
