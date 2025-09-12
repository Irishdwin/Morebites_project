<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

try {
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON input');
    }
    
    // Validate required fields
    $required_fields = ['customer_id', 'order_items', 'total_amount', 'payment_method'];
    foreach ($required_fields as $field) {
        if (!isset($input[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }
    
    // Validate order_items structure
    if (!is_array($input['order_items']) || empty($input['order_items'])) {
        throw new Exception("Order items must be a non-empty array");
    }
    
    // Validate each order item
    foreach ($input['order_items'] as $index => $item) {
        if (!isset($item['product_id']) || !isset($item['quantity'])) {
            throw new Exception("Order item at index $index is missing required fields (product_id, quantity)");
        }
        
        if (!is_numeric($item['product_id']) || !is_numeric($item['quantity']) || $item['quantity'] <= 0) {
            throw new Exception("Invalid product_id or quantity in order item at index $index");
        }
    }
    
    // Database connection
    require_once '../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Validate customer exists
    $customer_check_sql = "SELECT CustomerID FROM customer WHERE CustomerID = ?";
    $customer_check_stmt = $pdo->prepare($customer_check_sql);
    $customer_check_stmt->execute([$input['customer_id']]);
    $customer = $customer_check_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$customer) {
        throw new Exception("Customer with ID {$input['customer_id']} not found");
    }
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Get or create the "Pending" status
        $status_sql = "SELECT StatusID FROM status WHERE StatusName = 'Pending' LIMIT 1";
        $status_stmt = $pdo->prepare($status_sql);
        $status_stmt->execute();
        $status_result = $status_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$status_result) {
            // If no status exists, create default statuses
            $default_statuses = [
                'Pending',
                'Preparing', 
                'Ready for Delivery',
                'Out for Delivery',
                'Delivered',
                'Cancelled'
            ];
            
            $insert_status_sql = "INSERT INTO status (StatusName) VALUES (?)";
            $insert_status_stmt = $pdo->prepare($insert_status_sql);
            
            foreach ($default_statuses as $status_name) {
                $insert_status_stmt->execute([$status_name]);
            }
            
            // Get the Pending status ID
            $status_stmt->execute();
            $status_result = $status_stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        $status_id = $status_result['StatusID'];
        
        // Create order
        $order_sql = "INSERT INTO orders (CustomerID, TotalAmount, StatusID, DeliveryAddress, ContactNumber, SpecialInstructions, OrderDate) VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $order_stmt = $pdo->prepare($order_sql);
        $order_stmt->execute([
            $input['customer_id'],
            $input['total_amount'],
            $status_id,
            $input['delivery_address'] ?? '',
            $input['contact_number'] ?? '',
            $input['special_instructions'] ?? ''
        ]);
        
        $order_id = $pdo->lastInsertId();
        
        // Add order items
        $order_items_sql = "INSERT INTO orderproduct (OrderID, ProductID, Quantity, Subtotal) VALUES (?, ?, ?, ?)";
        $order_items_stmt = $pdo->prepare($order_items_sql);
        
        foreach ($input['order_items'] as $item) {
            // Validate that the product exists
            $product_check_sql = "SELECT ProductID, Price FROM product WHERE ProductID = ?";
            $product_check_stmt = $pdo->prepare($product_check_sql);
            $product_check_stmt->execute([$item['product_id']]);
            $product = $product_check_stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$product) {
                throw new Exception("Product with ID {$item['product_id']} not found");
            }
            
            // Use the actual product price from database instead of client-provided price
            $subtotal = $product['Price'] * $item['quantity'];
            
            $order_items_stmt->execute([
                $order_id,
                $item['product_id'],
                $item['quantity'],
                $subtotal
            ]);
        }
        
        // Create payment record
        $payment_sql = "INSERT INTO payment (OrderID, Method, Amount, PaymentDate) VALUES (?, ?, ?, NOW())";
        $payment_stmt = $pdo->prepare($payment_sql);
        $payment_stmt->execute([
            $order_id,
            $input['payment_method'],
            $input['total_amount']
        ]);
        
        // Create kitchen record for order preparation
        $kitchen_sql = "INSERT INTO kitchen (OrderID, StatusID, ChefName) VALUES (?, ?, 'Pending Assignment')";
        $kitchen_stmt = $pdo->prepare($kitchen_sql);
        $kitchen_stmt->execute([$order_id, $status_id]);
        
        // Commit transaction
        $pdo->commit();
        
        $response = [
            'success' => true,
            'message' => 'Order created successfully',
            'data' => [
                'order_id' => $order_id,
                'status' => 'Pending',
                'total_amount' => $input['total_amount']
            ]
        ];
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error creating order: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
