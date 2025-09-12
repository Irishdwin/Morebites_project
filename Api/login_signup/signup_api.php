<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'db.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    if ($input === null) {
        $input = $_POST;
    }

    $fullName = isset($input['fullName']) ? trim($input['fullName']) : '';
    $email = isset($input['email']) ? strtolower(trim($input['email'])) : '';
    $password = isset($input['password']) ? (string)$input['password'] : '';
    $phone = isset($input['phone']) && !empty($input['phone']) ? trim($input['phone']) : null;
    $address = isset($input['address']) && !empty($input['address']) ? trim($input['address']) : null;

    if (empty($fullName) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Full name, email, and password are required.']);
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format.']);
        exit();
    }

    if (strlen($password) < 8 || !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 8 characters, with uppercase, lowercase, and number.']);
        exit();
    }

    $db = (new Database())->getConnection();
    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    $db->beginTransaction();

    $checkUserQuery = "SELECT UserID FROM users WHERE Email = ? LIMIT 1";
    $checkUserStmt = $db->prepare($checkUserQuery);
    $checkUserStmt->execute([$email]);
    if ($checkUserStmt->fetch()) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Email already exists.']);
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert into users
    $insertUserQuery = "INSERT INTO users (FullName, Email, Password, RoleID, CreatedAt) VALUES (?, ?, ?, 2, NOW())";
    $insertUserStmt = $db->prepare($insertUserQuery);
    if (!$insertUserStmt->execute([$fullName, $email, $hashedPassword])) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to create user account.']);
        exit();
    }
    $userID = $db->lastInsertId();

    // Insert into customer with UserID link
    $insertCustomerQuery = "INSERT INTO customer (FullName, Phone, Email, Address, UserID, CreatedAt) VALUES (?, ?, ?, ?, ?, NOW())";
    $insertCustomerStmt = $db->prepare($insertCustomerQuery);
    if (!$insertCustomerStmt->execute([$fullName, $phone, $email, $address, $userID])) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to create customer profile.']);
        exit();
    }
    $customerID = $db->lastInsertId();

    $db->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Account created successfully!',
        'data' => [
            'userID' => (int)$userID,
            'customerID' => (int)$customerID,
            'fullName' => $fullName,
            'email' => $email,
            'dashboardUrl' => '/new_morebites/Html/Customer/dashboard.html'
        ]
    ]);

} catch (Exception $e) {
    if ($db && $db->inTransaction()) $db->rollBack();
    error_log("Signup Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred.']);
}
exit();
?>
