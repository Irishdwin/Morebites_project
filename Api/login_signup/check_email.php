<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $email = isset($_GET['email']) ? strtolower(trim($_GET['email'])) : '';
    
    if (empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Email parameter is required']);
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit();
    }

    $db = (new Database())->getConnection();
    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    // Check if email exists in users table (case-insensitive)
    $checkUserQuery = "SELECT UserID, FullName, Email FROM users WHERE LOWER(Email) = ? LIMIT 1";
    $checkUserStmt = $db->prepare($checkUserQuery);
    $checkUserStmt->execute([$email]);
    $userResult = $checkUserStmt->fetch(PDO::FETCH_ASSOC);

    // Check if email exists in customer table (case-insensitive)
    $checkCustomerQuery = "SELECT CustomerID, FullName, Email FROM customer WHERE LOWER(Email) = ? LIMIT 1";
    $checkCustomerStmt = $db->prepare($checkCustomerQuery);
    $checkCustomerStmt->execute([$email]);
    $customerResult = $checkCustomerStmt->fetch(PDO::FETCH_ASSOC);

    // Email exists if found in either table
    $emailExists = $userResult || $customerResult;

    echo json_encode([
        'success' => true,
        'exists' => $emailExists,
        'message' => $emailExists ? 'Email already exists. Please use a different email address.' : 'Email is available',
        'details' => [
            'in_users_table' => $userResult ? true : false,
            'in_customer_table' => $customerResult ? true : false,
            'user_data' => $userResult,
            'customer_data' => $customerResult,
            'searched_email' => $email
        ]
    ]);

} catch (Exception $e) {
    error_log("Email Check Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
exit();
?>
