<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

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

    // Require confirmation parameter for safety
    $confirmed = isset($input['confirmed']) ? (bool)$input['confirmed'] : false;
    
    if (!$confirmed) {
        echo json_encode([
            'success' => false, 
            'message' => 'This action requires explicit confirmation. Please set confirmed=true in your request.',
            'warning' => 'This will permanently delete ALL customer data from both customer and users tables.'
        ]);
        exit();
    }

    $db = (new Database())->getConnection();
    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    $db->beginTransaction();

    // First, get all customers and their associated user IDs
    $getCustomersQuery = "SELECT CustomerID, UserID FROM customer";
    $getCustomersStmt = $db->prepare($getCustomersQuery);
    $getCustomersStmt->execute();
    $customers = $getCustomersStmt->fetchAll(PDO::FETCH_ASSOC);

    $deletedCustomers = 0;
    $deletedUsers = 0;
    $errors = [];

    foreach ($customers as $customer) {
        $customerID = $customer['CustomerID'];
        $userID = $customer['UserID'];

        try {
            // Check if customer has existing orders
            $orderCheckQuery = "SELECT COUNT(*) as order_count FROM orders WHERE CustomerID = ?";
            $orderCheckStmt = $db->prepare($orderCheckQuery);
            $orderCheckStmt->execute([$customerID]);
            $orderCount = $orderCheckStmt->fetch(PDO::FETCH_ASSOC)['order_count'];

            if ($orderCount > 0) {
                $errors[] = "Customer ID {$customerID} has {$orderCount} order(s) - skipped for data integrity";
                continue;
            }

            // Delete from customer table
            $deleteCustomerQuery = "DELETE FROM customer WHERE CustomerID = ?";
            $deleteCustomerStmt = $db->prepare($deleteCustomerQuery);
            if ($deleteCustomerStmt->execute([$customerID])) {
                $deletedCustomers++;
            }

            // Delete from users table if user ID exists
            if ($userID) {
                $deleteUserQuery = "DELETE FROM users WHERE UserID = ?";
                $deleteUserStmt = $db->prepare($deleteUserQuery);
                if ($deleteUserStmt->execute([$userID])) {
                    $deletedUsers++;
                }
            }

        } catch (Exception $e) {
            $errors[] = "Error deleting customer ID {$customerID}: " . $e->getMessage();
        }
    }

    $db->commit();

    // Prepare response message
    $message = "Customer data cleared successfully. ";
    $message .= "Deleted {$deletedCustomers} customer record(s) and {$deletedUsers} user account(s).";
    
    if (!empty($errors)) {
        $message .= " Warnings: " . implode('; ', $errors);
    }

    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => [
            'customersDeleted' => $deletedCustomers,
            'usersDeleted' => $deletedUsers,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);

} catch (Exception $e) {
    if ($db && $db->inTransaction()) $db->rollBack();
    error_log("Clear Customers Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred: ' . $e->getMessage()]);
}
exit();
?>
