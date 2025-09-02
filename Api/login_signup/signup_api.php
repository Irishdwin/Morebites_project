<?php
// API endpoint for signup
require_once 'db.php';
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $fullName = trim($input['fullName']);
    $email = strtolower(trim($input['email']));
    $phone = !empty($input['phone']) ? trim($input['phone']) : null;
    $address = !empty($input['address']) ? trim($input['address']) : null;
    $password = $input['password'];
    $dbInstance = new Database();
    $db = $dbInstance->getConnection();
    // Check if email already exists
    $checkQuery = "SELECT * FROM users WHERE Email = ?";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->execute([$email]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Email already exists.']);
        exit();
    }
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    // Insert user
    $insertQuery = "INSERT INTO users (FullName, Email, Password, RoleID) VALUES (?, ?, ?, 2)";
    $insertStmt = $db->prepare($insertQuery);
    $insertStmt->execute([$fullName, $email, $hashedPassword]);
    // Insert customer details
    $insertCustomer = "INSERT INTO customer (FullName, Phone, Email, Address) VALUES (?, ?, ?, ?)";
    $stmtCustomer = $db->prepare($insertCustomer);
    $stmtCustomer->execute([$fullName, $phone, $email, $address]);
    echo json_encode(['success' => true, 'message' => 'Account created successfully!']);
    exit();
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}
