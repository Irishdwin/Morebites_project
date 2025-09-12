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
        
        $fullName = $input['FullName'] ?? '';
        $phone = $input['Phone'] ?? '';
        $email = $input['Email'] ?? '';
        $address = $input['Address'] ?? '';
        
        if (empty($fullName) || empty($phone) || empty($address)) {
            throw new Exception('Full name, phone, and address are required');
        }
        
        // Check if customer already exists by phone
        $checkSql = "SELECT CustomerID FROM customer WHERE Phone = ?";
        $checkStmt = $pdo->prepare($checkSql);
        $checkStmt->execute([$phone]);
        $existingCustomer = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existingCustomer) {
            // Update existing customer info
            $updateSql = "UPDATE customer SET 
                         FullName = ?, 
                         Email = ?, 
                         Address = ? 
                         WHERE Phone = ?";
            $updateStmt = $pdo->prepare($updateSql);
            
            $updateStmt->execute([$fullName, $email, $address, $phone]);
            $customerId = $existingCustomer['CustomerID'];
        } else {
            // Create new customer
            $insertSql = "INSERT INTO customer (FullName, Email, Phone, Address) 
                         VALUES (?, ?, ?, ?)";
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
        // Get customer by ID
        $customerId = $_GET['customer_id'] ?? null;
        
        if (!$customerId) {
            throw new Exception('Customer ID is required');
        }
        
        $sql = "SELECT CustomerID, FullName, 
                       Email, Phone, Address 
                FROM customer WHERE CustomerID = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$customerId]);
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
