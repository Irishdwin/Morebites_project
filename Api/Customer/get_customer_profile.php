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
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed');
    }
    
    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid input data');
    }
    
    $email = isset($input['email']) ? strtolower(trim($input['email'])) : '';
    $userID = isset($input['userID']) ? (int)$input['userID'] : 0;
    
    if (empty($email) && $userID <= 0) {
        throw new Exception('Email or UserID is required');
    }
    
    // Query customer data
    $sql = "SELECT c.*, u.FullName as UserFullName, u.Email as UserEmail 
            FROM customer c 
            LEFT JOIN users u ON c.UserID = u.UserID 
            WHERE ";
    
    $params = [];
    
    if (!empty($email)) {
        $sql .= "LOWER(c.Email) = ? OR LOWER(u.Email) = ?";
        $params[] = $email;
        $params[] = $email;
    } else {
        $sql .= "c.UserID = ?";
        $params[] = $userID;
    }
    
    $sql .= " LIMIT 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$customer) {
        // If no customer found, create a basic customer record from user data
        if ($userID > 0) {
            $userSql = "SELECT UserID, FullName, Email FROM users WHERE UserID = ? LIMIT 1";
            $userStmt = $pdo->prepare($userSql);
            $userStmt->execute([$userID]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                // Create customer record
                $insertSql = "INSERT INTO customer (FullName, Email, UserID, CreatedAt) VALUES (?, ?, ?, NOW())";
                $insertStmt = $pdo->prepare($insertSql);
                $insertStmt->execute([$user['FullName'], $user['Email'], $user['UserID']]);
                
                $customerID = $pdo->lastInsertId();
                
                // Get the newly created customer
                $newCustomerSql = "SELECT * FROM customer WHERE CustomerID = ? LIMIT 1";
                $newCustomerStmt = $pdo->prepare($newCustomerSql);
                $newCustomerStmt->execute([$customerID]);
                $customer = $newCustomerStmt->fetch(PDO::FETCH_ASSOC);
            }
        }
        
        if (!$customer) {
            throw new Exception('Customer profile not found');
        }
    }
    
    // Add additional customer statistics
    $statsSql = "SELECT 
                    COUNT(DISTINCT o.OrderID) as TotalOrders,
                    COALESCE(SUM(o.TotalAmount), 0) as TotalSpent,
                    MAX(o.OrderDate) as LastOrderDate
                 FROM orders o 
                 WHERE o.CustomerID = ?";
    
    $statsStmt = $pdo->prepare($statsSql);
    $statsStmt->execute([$customer['CustomerID']]);
    $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Combine customer data with statistics
    $customerData = array_merge($customer, [
        'TotalOrders' => (int)$stats['TotalOrders'],
        'TotalSpent' => (float)$stats['TotalSpent'],
        'LastOrderDate' => $stats['LastOrderDate'],
        'MemberSince' => date('Y', strtotime($customer['CreatedAt']))
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Customer profile loaded successfully',
        'customer' => $customerData
    ]);
    
} catch (Exception $e) {
    error_log("Get Customer Profile Error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
