<?php
// Test script to check email verification functionality
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'Api/login_signup/db.php';
header('Content-Type: application/json');

echo "<h2>Email Verification Test</h2>";

// Test emails from the database
$testEmails = [
    'admin@morebites.com',
    'customer@morebites.com',
    'rider@morebites.com',
    'irishdwin@morebites.com',
    'customer2@morebites.com',
    'asdads@gmail.com',
    'newuser@test.com', // This should not exist
    'test@example.com'  // This should not exist
];

try {
    $db = (new Database())->getConnection();
    if (!$db) {
        echo "❌ Database connection failed<br>";
        exit();
    }

    echo "<h3>Database Connection: ✅ Success</h3>";
    echo "<hr>";

    foreach ($testEmails as $email) {
        echo "<h4>Testing Email: " . htmlspecialchars($email) . "</h4>";
        
        // Check in users table
        $checkUserQuery = "SELECT UserID, FullName FROM users WHERE Email = ? LIMIT 1";
        $checkUserStmt = $db->prepare($checkUserQuery);
        $checkUserStmt->execute([$email]);
        $userResult = $checkUserStmt->fetch(PDO::FETCH_ASSOC);
        
        // Check in customer table
        $checkCustomerQuery = "SELECT CustomerID, FullName FROM customer WHERE Email = ? LIMIT 1";
        $checkCustomerStmt = $db->prepare($checkCustomerQuery);
        $checkCustomerStmt->execute([$email]);
        $customerResult = $checkCustomerStmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<strong>Users Table:</strong> ";
        if ($userResult) {
            echo "✅ Found - UserID: " . $userResult['UserID'] . ", Name: " . $userResult['FullName'] . "<br>";
        } else {
            echo "❌ Not found<br>";
        }
        
        echo "<strong>Customer Table:</strong> ";
        if ($customerResult) {
            echo "✅ Found - CustomerID: " . $customerResult['CustomerID'] . ", Name: " . $customerResult['FullName'] . "<br>";
        } else {
            echo "❌ Not found<br>";
        }
        
        $emailExists = $userResult || $customerResult;
        echo "<strong>Overall Result:</strong> " . ($emailExists ? "❌ EMAIL EXISTS" : "✅ EMAIL AVAILABLE") . "<br>";
        echo "<hr>";
    }

    echo "<h3>Testing API Endpoint</h3>";
    
    // Test the actual API endpoint
    foreach (['customer@morebites.com', 'newuser@test.com'] as $testEmail) {
        echo "<h4>API Test for: " . htmlspecialchars($testEmail) . "</h4>";
        
        $url = "http://localhost/new_morebites/Api/login_signup/check_email.php?email=" . urlencode($testEmail);
        echo "URL: " . htmlspecialchars($url) . "<br>";
        
        $response = file_get_contents($url);
        if ($response) {
            $data = json_decode($response, true);
            echo "API Response: <pre>" . json_encode($data, JSON_PRETTY_PRINT) . "</pre>";
        } else {
            echo "❌ Failed to get API response<br>";
        }
        echo "<hr>";
    }

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}
?>
