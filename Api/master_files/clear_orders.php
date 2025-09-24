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
            'warning' => 'This will permanently delete ALL order data from the database.'
        ]);
        exit();
    }

    $db = (new Database())->getConnection();
    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    $db->beginTransaction();

    $deletedOrders = 0;
    $deletedOrderProducts = 0;
    $deletedKitchenRecords = 0;
    $deletedDeliveryRecords = 0;
    $deletedPayments = 0;
    $errors = [];

    try {
        // Get count of orders before deletion for reporting
        $countOrdersQuery = "SELECT COUNT(*) as order_count FROM orders";
        $countOrdersStmt = $db->prepare($countOrdersQuery);
        $countOrdersStmt->execute();
        $orderCount = $countOrdersStmt->fetch(PDO::FETCH_ASSOC)['order_count'];

        if ($orderCount == 0) {
            $db->rollBack();
            echo json_encode([
                'success' => true,
                'message' => 'No orders found to clear.',
                'data' => [
                    'ordersDeleted' => 0,
                    'orderProductsDeleted' => 0,
                    'kitchenRecordsDeleted' => 0,
                    'deliveryRecordsDeleted' => 0,
                    'paymentsDeleted' => 0,
                    'timestamp' => date('Y-m-d H:i:s')
                ]
            ]);
            exit();
        }

        // Delete from related tables first (due to foreign key constraints)
        
        // 1. Delete from orderproduct table
        $deleteOrderProductsQuery = "DELETE FROM orderproduct";
        $deleteOrderProductsStmt = $db->prepare($deleteOrderProductsQuery);
        if ($deleteOrderProductsStmt->execute()) {
            $deletedOrderProducts = $deleteOrderProductsStmt->rowCount();
        }

        // 2. Delete from kitchen table
        $deleteKitchenQuery = "DELETE FROM kitchen";
        $deleteKitchenStmt = $db->prepare($deleteKitchenQuery);
        if ($deleteKitchenStmt->execute()) {
            $deletedKitchenRecords = $deleteKitchenStmt->rowCount();
        }

        // 3. Delete from delivery table
        $deleteDeliveryQuery = "DELETE FROM delivery";
        $deleteDeliveryStmt = $db->prepare($deleteDeliveryQuery);
        if ($deleteDeliveryStmt->execute()) {
            $deletedDeliveryRecords = $deleteDeliveryStmt->rowCount();
        }

        // 4. Delete from payment table
        $deletePaymentQuery = "DELETE FROM payment";
        $deletePaymentStmt = $db->prepare($deletePaymentQuery);
        if ($deletePaymentStmt->execute()) {
            $deletedPayments = $deletePaymentStmt->rowCount();
        }

        // 5. Finally delete from orders table
        $deleteOrdersQuery = "DELETE FROM orders";
        $deleteOrdersStmt = $db->prepare($deleteOrdersQuery);
        if ($deleteOrdersStmt->execute()) {
            $deletedOrders = $deleteOrdersStmt->rowCount();
        }

        $db->commit();

        // Prepare response message
        $message = "Order data cleared successfully. ";
        $message .= "Deleted {$deletedOrders} order(s), {$deletedOrderProducts} order product(s), ";
        $message .= "{$deletedKitchenRecords} kitchen record(s), {$deletedDeliveryRecords} delivery record(s), ";
        $message .= "and {$deletedPayments} payment record(s).";

        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => [
                'ordersDeleted' => $deletedOrders,
                'orderProductsDeleted' => $deletedOrderProducts,
                'kitchenRecordsDeleted' => $deletedKitchenRecords,
                'deliveryRecordsDeleted' => $deletedDeliveryRecords,
                'paymentsDeleted' => $deletedPayments,
                'errors' => $errors,
                'timestamp' => date('Y-m-d H:i:s')
            ]
        ]);

    } catch (Exception $e) {
        $db->rollBack();
        throw $e;
    }

} catch (Exception $e) {
    if ($db && $db->inTransaction()) $db->rollBack();
    error_log("Clear Orders Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred: ' . $e->getMessage()]);
}
exit();
?>
