<?php
// Test the API directly by simulating the request
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['status'] = 'ready';

// Capture output
ob_start();

try {
    include 'Api/Delivery/get_ready_orders.php';
    $output = ob_get_contents();
    ob_end_clean();
    
    echo "API Output:\n";
    echo $output . "\n";
    
    $data = json_decode($output, true);
    if ($data) {
        echo "\nParsed JSON:\n";
        print_r($data);
    } else {
        echo "\nError: Invalid JSON output\n";
    }
    
} catch (Exception $e) {
    ob_end_clean();
    echo "Error: " . $e->getMessage() . "\n";
}
?>