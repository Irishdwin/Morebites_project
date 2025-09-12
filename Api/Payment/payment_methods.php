<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Available payment methods
    $paymentMethods = [
        [
            'id' => 'cash',
            'name' => 'Cash on Delivery',
            'description' => 'Pay with cash when your order is delivered',
            'icon' => 'fas fa-money-bill-wave',
            'available' => true
        ],
        [
            'id' => 'gcash',
            'name' => 'GCash',
            'description' => 'Pay using GCash mobile wallet',
            'icon' => 'fas fa-mobile-alt',
            'available' => true
        ],
        [
            'id' => 'paymaya',
            'name' => 'PayMaya',
            'description' => 'Pay using PayMaya mobile wallet',
            'icon' => 'fas fa-credit-card',
            'available' => true
        ],
        [
            'id' => 'bank_transfer',
            'name' => 'Bank Transfer',
            'description' => 'Transfer payment to our bank account',
            'icon' => 'fas fa-university',
            'available' => true
        ],
        [
            'id' => 'credit_card',
            'name' => 'Credit Card',
            'description' => 'Pay using credit or debit card',
            'icon' => 'fas fa-credit-card',
            'available' => false
        ]
    ];
    
    $response = [
        'success' => true,
        'data' => $paymentMethods
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => 'Error loading payment methods: ' . $e->getMessage()
    ];
    echo json_encode($response);
}
?>
