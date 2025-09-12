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

    // Check if email exists in users table
    $checkQuery = "SELECT UserID FROM users WHERE Email = ? LIMIT 1";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$email]);
    $userExists = $checkStmt->fetch();

    echo json_encode([
        'success' => true,
        'exists' => $userExists ? true : false,
        'message' => $userExists ? 'Email already exists' : 'Email is available'
    ]);

} catch (Exception $e) {
    error_log("Email Check Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
exit();
?>
