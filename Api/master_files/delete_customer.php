<?php
// Disable error display to prevent HTML output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../login_signup/db.php';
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

    $customerID = isset($input['customerID']) ? (int)$input['customerID'] : null;

    if (!$customerID) {
        echo json_encode(['success' => false, 'message' => 'Customer ID is required.']);
        exit();
    }

    $db = (new Database())->getConnection();
    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    $db->beginTransaction();

    // First, get the UserID from the customer table
    $getUserIDQuery = "SELECT UserID FROM customer WHERE CustomerID = ? LIMIT 1";
    $getUserIDStmt = $db->prepare($getUserIDQuery);
    $getUserIDStmt->execute([$customerID]);
    $customerData = $getUserIDStmt->fetch(PDO::FETCH_ASSOC);

    if (!$customerData) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Customer not found.']);
        exit();
    }

    $userID = $customerData['UserID'];

    // Check if customer has existing orders
    $orderCheckQuery = "SELECT COUNT(*) as order_count FROM orders WHERE CustomerID = ?";
    $orderCheckStmt = $db->prepare($orderCheckQuery);
    $orderCheckStmt->execute([$customerID]);
    $orderCount = $orderCheckStmt->fetch(PDO::FETCH_ASSOC)['order_count'];

    if ($orderCount > 0) {
        $db->rollBack();
        echo json_encode([
            'success' => false, 
            'message' => "Cannot delete customer. This customer has {$orderCount} order(s) and cannot be removed for data integrity reasons. Consider deactivating the account instead."
        ]);
        exit();
    }

    // Delete from customer table first (due to foreign key constraints)
    $deleteCustomerQuery = "DELETE FROM customer WHERE CustomerID = ?";
    $deleteCustomerStmt = $db->prepare($deleteCustomerQuery);
    if (!$deleteCustomerStmt->execute([$customerID])) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to delete customer record.']);
        exit();
    }

    // Delete from users table
    $deleteUserQuery = "DELETE FROM users WHERE UserID = ?";
    $deleteUserStmt = $db->prepare($deleteUserQuery);
    if (!$deleteUserStmt->execute([$userID])) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to delete user account.']);
        exit();
    }

    $db->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Customer account and profile deleted successfully.',
        'data' => [
            'customerID' => $customerID,
            'userID' => $userID
        ]
    ]);

} catch (Exception $e) {
    if (isset($db) && $db && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log("Customer Deletion Error: " . $e->getMessage());
    
    // Provide more specific error messages
    $errorMessage = 'Server error occurred.';
    if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
        $errorMessage = 'Cannot delete customer due to existing related data. Please check for orders or other dependencies.';
    } elseif (strpos($e->getMessage(), 'database') !== false) {
        $errorMessage = 'Database connection error. Please try again.';
    }
    
    echo json_encode(['success' => false, 'message' => $errorMessage]);
}
exit();
?>
