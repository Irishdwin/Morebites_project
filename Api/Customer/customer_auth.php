<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Database connection
    require_once '../login_signup/db.php';
    $database = new Database();
    $pdo = $database->getConnection();
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'POST') {
        // Create or get customer
        $input = json_decode(file_get_contents('php://input'), true);
        
        $fullName = $input['FullName'] ?? 'Guest Customer';
        $phone = $input['Phone'] ?? '';
        $email = $input['Email'] ?? '';
        $address = $input['Address'] ?? '';
        
        if (empty($address)) {
            throw new Exception('Delivery address is required');
        }
        
        // Check if this is a logged-in user (has email and full name that's not "Guest Customer")
        if ($fullName !== 'Guest Customer' && !empty($email)) {
            // This is a logged-in user, find their existing customer record
            $checkSql = "SELECT CustomerID FROM customer WHERE Email = ? AND FullName = ? AND UserID IS NOT NULL";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([$email, $fullName]);
            $existingCustomer = $checkStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($existingCustomer) {
                // Update existing customer's address
                $updateSql = "UPDATE customer SET Address = ? WHERE CustomerID = ?";
                $updateStmt = $pdo->prepare($updateSql);
                $updateStmt->execute([$address, $existingCustomer['CustomerID']]);
                $customerId = $existingCustomer['CustomerID'];
            } else {
                // This shouldn't happen for logged-in users, but handle gracefully
                throw new Exception('Customer account not found. Please log in again.');
            }
        } else {
            // Guest checkout - create a temporary customer record for order processing only
            // This record will not appear in customer management (no UserID)
            $insertSql = "INSERT INTO customer (FullName, Email, Phone, Address, UserID) 
                         VALUES (?, ?, ?, ?, NULL)";
            $insertStmt = $pdo->prepare($insertSql);
            $insertStmt->execute([$fullName, $email, $phone, $address]);
            $customerId = $pdo->lastInsertId();
        }
        
        $response = [
            'success' => true,
            'message' => 'Customer authenticated successfully',
            'data' => [
                'CustomerID' => $customerId,
                'FullName' => $fullName,
                'Phone' => $phone,
                'Email' => $email,
                'Address' => $address
            ]
        ];
        
    } else if ($method === 'GET') {
        // Get customer by ID or UserID
        $customerId = $_GET['customer_id'] ?? null;
        
        if (!$customerId) {
            throw new Exception('Customer ID is required');
        }
        
        // Check if the parameter is a UserID (from users table) or CustomerID
        $sql = "SELECT c.CustomerID, c.FullName, c.Email, c.Phone, c.Address 
                FROM customer c 
                WHERE c.CustomerID = ? OR c.UserID = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$customerId, $customerId]);
        $customer = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$customer) {
            throw new Exception('Customer not found');
        }
        
        $response = [
            'success' => true,
            'data' => $customer
        ];
    }
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
