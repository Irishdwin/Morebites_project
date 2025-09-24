<?php
// Test the updated customer API

echo "=== Testing Customer API ===\n\n";

try {
    $response = file_get_contents('http://localhost:8000/Api/master_files/list_customers.php');
    $data = json_decode($response, true);
    
    if ($data && $data['success']) {
        echo "✅ API Response: Success\n";
        echo "Total customers: " . count($data['data']) . "\n\n";
        
        foreach ($data['data'] as $customer) {
            echo "Customer ID: {$customer['id']}\n";
            echo "Name: {$customer['name']}\n";
            echo "Email: " . ($customer['email'] ? $customer['email'] : 'N/A') . "\n";
            echo "Phone: " . ($customer['phone'] ? $customer['phone'] : 'N/A') . "\n";
            echo "Address: " . ($customer['address'] ? $customer['address'] : 'N/A') . "\n";
            echo "Customer Type: {$customer['customerType']}\n";
            echo "User ID: " . ($customer['userID'] ? $customer['userID'] : 'N/A (Guest)') . "\n";
            echo "Total Orders: {$customer['totalOrders']}\n";
            echo "Total Spent: ₱" . number_format($customer['totalSpent'], 2) . "\n";
            echo "---\n";
        }
    } else {
        echo "❌ API Error: " . ($data['message'] ?? 'Unknown error') . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
