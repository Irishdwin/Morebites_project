<?php
require_once 'Api/login_signup/db.php';

try {
    $db = (new Database())->getConnection();
    
    // Check customer table
    $stmt = $db->prepare('SELECT CustomerID, FullName, Email, CreatedAt FROM customer WHERE Email LIKE ? ORDER BY CreatedAt DESC LIMIT 5');
    $stmt->execute(['%cardenas%']);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Recent Cardenas accounts in customer table:\n";
    if (empty($results)) {
        echo "No Cardenas accounts found in customer table.\n";
    } else {
        foreach ($results as $row) {
            echo "ID: " . $row['CustomerID'] . ", Name: " . $row['FullName'] . ", Email: " . $row['Email'] . ", Created: " . $row['CreatedAt'] . "\n";
        }
    }
    
    // Check users table
    $stmt2 = $db->prepare('SELECT UserID, FullName, Email, CreatedAt FROM users WHERE Email LIKE ? ORDER BY CreatedAt DESC LIMIT 5');
    $stmt2->execute(['%cardenas%']);
    $results2 = $stmt2->fetchAll(PDO::FETCH_ASSOC);
    
    echo "\nRecent Cardenas accounts in users table:\n";
    if (empty($results2)) {
        echo "No Cardenas accounts found in users table.\n";
    } else {
        foreach ($results2 as $row) {
            echo "ID: " . $row['UserID'] . ", Name: " . $row['FullName'] . ", Email: " . $row['Email'] . ", Created: " . $row['CreatedAt'] . "\n";
        }
    }
    
    // Check all recent accounts
    echo "\nAll recent accounts (last 10):\n";
    $stmt3 = $db->prepare('SELECT CustomerID, FullName, Email, CreatedAt FROM customer ORDER BY CreatedAt DESC LIMIT 10');
    $stmt3->execute();
    $results3 = $stmt3->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($results3 as $row) {
        echo "ID: " . $row['CustomerID'] . ", Name: " . $row['FullName'] . ", Email: " . $row['Email'] . ", Created: " . $row['CreatedAt'] . "\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
