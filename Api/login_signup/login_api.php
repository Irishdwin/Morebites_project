<?php
// Disable error display to prevent HTML output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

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
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    // If JSON decode failed, try form data
    if ($input === null) {
        $input = $_POST;
    }
    
    $email = isset($input['email']) ? strtolower(trim($input['email'])) : '';
    $password = isset($input['password']) ? (string)$input['password'] : '';

    if ($email === '' || $password === '') {
        echo json_encode(['success' => false, 'message' => 'Email and password are required.']);
        exit();
    }

    // Test database connection
    $db = (new Database())->getConnection();
    
    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    // Query user - FIXED: Using UserID instead of UsersID
    $stmt = $db->prepare('SELECT UserID, FullName, Email, Password, RoleID FROM users WHERE Email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found with email: ' . $email]);
        exit();
    }

    if (!password_verify($password, $user['Password'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid password']);
        exit();
    }

    // Map role to dashboard
    $role = (int)$user['RoleID'];
    $dashboardUrl = '';
    switch ($role) {
        case 1: // Admin
            $dashboardUrl = '/new_morebites/Html/Admin/dashboard.html';
            break;
        case 2: // Customer
            $dashboardUrl = '/new_morebites/Html/Customer/dashboard.html';
            break;
        case 3: // Rider
            $dashboardUrl = '/new_morebites/Html/Rider/dashboard.html';
            break;
        default:
            $dashboardUrl = '/new_morebites/login.html'; // fallback
    }

    echo json_encode([
        'success' => true,
        'message' => 'Login successful.',
        'data' => [
            'userID' => (int)$user['UserID'], // FIXED: Using UserID instead of UsersID
            'fullName' => $user['FullName'],
            'email' => $user['Email'],
            'roleID' => $role,
            'dashboardUrl' => $dashboardUrl,
        ],
    ]);

} catch (Exception $e) {
    error_log("Login API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
exit();
?>