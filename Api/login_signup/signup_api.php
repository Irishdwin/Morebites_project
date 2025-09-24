<?php
// Disable error display to prevent HTML output before JSON
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once 'db.php';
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

    $fullName = isset($input['fullName']) ? trim($input['fullName']) : '';
    $email = isset($input['email']) ? strtolower(trim($input['email'])) : '';
    $password = isset($input['password']) ? (string)$input['password'] : '';
    $phone = isset($input['phone']) && !empty($input['phone']) ? trim($input['phone']) : null;
    $address = isset($input['address']) && !empty($input['address']) ? trim($input['address']) : null;

    // COMPREHENSIVE VALIDATION - PREVENT ACCOUNT CREATION FOR ANY PROBLEMS
    
    // 1. Required field validation
    if (empty($fullName) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => '❌ All required fields must be filled. Full name, email, and password are mandatory.']);
        exit();
    }
    
    // 2. Check for empty strings after trimming
    if (trim($fullName) === '' || trim($email) === '' || trim($password) === '') {
        echo json_encode(['success' => false, 'message' => '❌ Required fields cannot be empty or contain only spaces.']);
        exit();
    }

    // 3. Full name validation - STRICT VALIDATION
    if (strlen($fullName) < 2) {
        echo json_encode(['success' => false, 'message' => '❌ Full name must be at least 2 characters long.']);
        exit();
    }
    
    if (strlen($fullName) > 100) {
        echo json_encode(['success' => false, 'message' => '❌ Full name cannot exceed 100 characters.']);
        exit();
    }
    
    // Check for valid name characters (letters, spaces, hyphens, apostrophes, periods)
    if (!preg_match('/^[a-zA-Z\s\-\'\.]+$/', $fullName)) {
        echo json_encode(['success' => false, 'message' => '❌ Full name can only contain letters, spaces, hyphens, apostrophes, and periods. Special characters and numbers are not allowed.']);
        exit();
    }
    
    // Check for consecutive spaces or invalid patterns
    if (preg_match('/\s{2,}/', $fullName)) {
        echo json_encode(['success' => false, 'message' => '❌ Full name cannot contain multiple consecutive spaces.']);
        exit();
    }
    
    if (preg_match('/^[\s\-\.\']+$/', $fullName)) {
        echo json_encode(['success' => false, 'message' => '❌ Full name cannot consist only of spaces, hyphens, periods, or apostrophes.']);
        exit();
    }
    
    // Check for names that are too short after cleaning
    $cleanName = preg_replace('/\s+/', ' ', trim($fullName));
    if (strlen($cleanName) < 2) {
        echo json_encode(['success' => false, 'message' => '❌ Full name is too short after removing invalid characters.']);
        exit();
    }

    // 4. Email validation - STRICT VALIDATION
    if (strlen($email) === 0) {
        echo json_encode(['success' => false, 'message' => '❌ Email address is required.']);
        exit();
    }
    
    if (strlen($email) > 255) {
        echo json_encode(['success' => false, 'message' => '❌ Email address is too long (maximum 255 characters).']);
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => '❌ Invalid email format. Please enter a valid email address.']);
        exit();
    }

    // Additional email format checks
    if (preg_match('/[<>"\']/', $email)) {
        echo json_encode(['success' => false, 'message' => '❌ Email contains invalid characters. Please use a valid email address.']);
        exit();
    }
    
    // Check for suspicious email patterns
    if (preg_match('/\.{2,}/', $email) || preg_match('/@{2,}/', $email)) {
        echo json_encode(['success' => false, 'message' => '❌ Email format is invalid. Please check your email address.']);
        exit();
    }
    
    // Check for emails that start or end with dots
    if (preg_match('/^\.|\.$/', $email)) {
        echo json_encode(['success' => false, 'message' => '❌ Email cannot start or end with a dot.']);
        exit();
    }

    // 5. Password validation - STRICT VALIDATION
    if (strlen($password) < 8) {
        echo json_encode(['success' => false, 'message' => '❌ Password must be at least 8 characters long.']);
        exit();
    }
    
    if (strlen($password) > 128) {
        echo json_encode(['success' => false, 'message' => '❌ Password is too long (maximum 128 characters).']);
        exit();
    }
    
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        echo json_encode(['success' => false, 'message' => '❌ Password must contain at least one uppercase letter, one lowercase letter, and one number.']);
        exit();
    }
    
    // Check for common weak passwords
    $weakPasswords = [
        'password', '12345678', 'qwerty123', 'abc12345', 'password123',
        'admin123', 'user123', 'test123', 'demo123', 'sample123',
        '123456789', 'qwertyui', 'asdfghjk', 'zxcvbnm', 'password1',
        'welcome123', 'login123', 'signup123', 'account123', 'user1234'
    ];
    if (in_array(strtolower($password), $weakPasswords)) {
        echo json_encode(['success' => false, 'message' => '❌ Password is too common and easily guessable. Please choose a stronger, more unique password.']);
        exit();
    }
    
    // Check for passwords that are too simple
    if (preg_match('/^(.)\1+$/', $password)) {
        echo json_encode(['success' => false, 'message' => '❌ Password cannot consist of repeated characters.']);
        exit();
    }
    
    // Check for sequential patterns
    if (preg_match('/123456|234567|345678|456789|567890|abcdef|bcdefg|cdefgh|defghi|efghij|fghijk|ghijkl|hijklm|ijklmn|jklmno|klmnop|lmnopq|mnopqr|nopqrs|opqrst|pqrstu|qrstuv|rstuvw|stuvwx|tuvwxy|uvwxyz/', strtolower($password))) {
        echo json_encode(['success' => false, 'message' => '❌ Password contains sequential patterns. Please choose a more random password.']);
        exit();
    }

    // 6. Phone validation (if provided) - STRICT VALIDATION
    if ($phone !== null && !empty($phone)) {
        $phone = trim($phone);
        
        if (strlen($phone) < 7 || strlen($phone) > 20) {
            echo json_encode(['success' => false, 'message' => '❌ Phone number must be between 7 and 20 characters.']);
            exit();
        }
        
        // Allow only digits, spaces, hyphens, parentheses, and plus sign
        if (!preg_match('/^[\d\s\-\+\(\)]+$/', $phone)) {
            echo json_encode(['success' => false, 'message' => '❌ Phone number contains invalid characters. Only digits, spaces, hyphens, parentheses, and plus sign are allowed.']);
            exit();
        }
        
        // Check for phone numbers that are all the same digit
        $phoneDigits = preg_replace('/[^\d]/', '', $phone);
        if (preg_match('/^(.)\1+$/', $phoneDigits)) {
            echo json_encode(['success' => false, 'message' => '❌ Phone number cannot consist of repeated digits.']);
            exit();
        }
        
        // Check for obviously fake phone numbers
        if (preg_match('/^(000|111|222|333|444|555|666|777|888|999)/', $phoneDigits)) {
            echo json_encode(['success' => false, 'message' => '❌ Please enter a valid phone number.']);
            exit();
        }
    }

    // 7. Address validation (if provided) - STRICT VALIDATION
    if ($address !== null && !empty($address)) {
        $address = trim($address);
        
        if (strlen($address) > 500) {
            echo json_encode(['success' => false, 'message' => '❌ Address is too long (maximum 500 characters).']);
            exit();
        }
        
        if (strlen($address) < 5) {
            echo json_encode(['success' => false, 'message' => '❌ Address is too short. Please provide a complete address.']);
            exit();
        }
        
        // Check for potentially malicious content
        if (preg_match('/<script|javascript:|on\w+\s*=/i', $address)) {
            echo json_encode(['success' => false, 'message' => '❌ Address contains invalid content. Please provide a valid address.']);
            exit();
        }
        
        // Check for addresses that are just repeated characters
        if (preg_match('/^(.)\1+$/', $address)) {
            echo json_encode(['success' => false, 'message' => '❌ Address cannot consist of repeated characters.']);
            exit();
        }
        
        // Check for addresses that are just numbers
        if (preg_match('/^\d+$/', $address)) {
            echo json_encode(['success' => false, 'message' => '❌ Address cannot consist only of numbers. Please provide a complete address.']);
            exit();
        }
    }

    // 8. Security checks - COMPREHENSIVE VALIDATION
    // Check for SQL injection attempts
    $suspiciousPatterns = [
        'union', 'select', 'insert', 'update', 'delete', 'drop', 'create', 'alter',
        'script', 'javascript', 'vbscript', 'onload', 'onerror', 'onclick',
        'exec', 'execute', 'sp_', 'xp_', '--', '/*', '*/', ';', 'or 1=1', 'and 1=1'
    ];
    $allInput = strtolower($fullName . ' ' . $email . ' ' . $password . ' ' . ($phone ?? '') . ' ' . ($address ?? ''));
    foreach ($suspiciousPatterns as $pattern) {
        if (strpos($allInput, $pattern) !== false) {
            echo json_encode(['success' => false, 'message' => '❌ Invalid characters detected in input. Please check your information and try again.']);
            exit();
        }
    }
    
    // Check for suspicious input patterns
    if (preg_match('/[<>"\']/', $allInput)) {
        echo json_encode(['success' => false, 'message' => '❌ Input contains invalid characters. Please check your information.']);
        exit();
    }
    
    // Final validation - ensure all required data is properly formatted
    if (empty(trim($fullName)) || empty(trim($email)) || empty(trim($password))) {
        echo json_encode(['success' => false, 'message' => '❌ All required fields must be properly filled.']);
        exit();
    }

    $db = (new Database())->getConnection();
    if (!$db) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit();
    }

    $db->beginTransaction();

    // Check if email already exists in users table (case-insensitive)
    $checkUserEmailQuery = "SELECT UserID FROM users WHERE LOWER(Email) = ? LIMIT 1";
    $checkUserEmailStmt = $db->prepare($checkUserEmailQuery);
    $checkUserEmailStmt->execute([$email]);
    if ($checkUserEmailStmt->fetch()) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'This email address is already registered. Please use a different email address or try logging in instead.']);
        exit();
    }

    // Check if email already exists in customer table (case-insensitive)
    $checkCustomerEmailQuery = "SELECT CustomerID FROM customer WHERE LOWER(Email) = ? LIMIT 1";
    $checkCustomerEmailStmt = $db->prepare($checkCustomerEmailQuery);
    $checkCustomerEmailStmt->execute([$email]);
    if ($checkCustomerEmailStmt->fetch()) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'This email address is already registered. Please use a different email address or try logging in instead.']);
        exit();
    }

    // Check if full name already exists in users table
    $checkUserNameQuery = "SELECT UserID FROM users WHERE FullName = ? LIMIT 1";
    $checkUserNameStmt = $db->prepare($checkUserNameQuery);
    $checkUserNameStmt->execute([$fullName]);
    if ($checkUserNameStmt->fetch()) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Full name already exists.']);
        exit();
    }

    // Check if full name already exists in customer table
    $checkCustomerNameQuery = "SELECT CustomerID FROM customer WHERE FullName = ? LIMIT 1";
    $checkCustomerNameStmt = $db->prepare($checkCustomerNameQuery);
    $checkCustomerNameStmt->execute([$fullName]);
    if ($checkCustomerNameStmt->fetch()) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Full name already exists.']);
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Final safety check before database insert
    if (empty($email) || trim($email) === '') {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Email cannot be empty.']);
        exit();
    }

    // Insert into users
    $insertUserQuery = "INSERT INTO users (FullName, Email, Password, RoleID, CreatedAt) VALUES (?, ?, ?, 2, NOW())";
    $insertUserStmt = $db->prepare($insertUserQuery);
    if (!$insertUserStmt->execute([$fullName, $email, $hashedPassword])) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to create user account.']);
        exit();
    }
    $userID = $db->lastInsertId();

    // Insert into customer with UserID link
    $insertCustomerQuery = "INSERT INTO customer (FullName, Phone, Email, Address, UserID, CreatedAt) VALUES (?, ?, ?, ?, ?, NOW())";
    $insertCustomerStmt = $db->prepare($insertCustomerQuery);
    if (!$insertCustomerStmt->execute([$fullName, $phone, $email, $address, $userID])) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Failed to create customer profile.']);
        exit();
    }
    $customerID = $db->lastInsertId();

    $db->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Account created successfully!',
        'data' => [
            'userID' => (int)$userID,
            'customerID' => (int)$customerID,
            'fullName' => $fullName,
            'email' => $email,
            'dashboardUrl' => '/new_morebites/Html/Customer/dashboard.html'
        ]
    ]);

} catch (Exception $e) {
    if (isset($db) && $db && $db->inTransaction()) {
        $db->rollBack();
    }
    error_log("Signup Error: " . $e->getMessage());
    
    // Provide more specific error messages
    $errorMessage = 'Server error occurred. Please try again.';
    if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        if (strpos($e->getMessage(), 'Email') !== false) {
            $errorMessage = 'This email address is already registered. Please use a different email address or try logging in instead.';
        } elseif (strpos($e->getMessage(), 'FullName') !== false) {
            $errorMessage = 'This name is already registered. Please use a different name.';
        } else {
            $errorMessage = 'This information already exists in the system. Please use different details.';
        }
    } elseif (strpos($e->getMessage(), 'Integrity constraint violation') !== false) {
        $errorMessage = 'Invalid data provided. Please check your information and try again.';
    } elseif (strpos($e->getMessage(), 'database') !== false) {
        $errorMessage = 'Database connection error. Please try again.';
    } elseif (strpos($e->getMessage(), 'connection') !== false) {
        $errorMessage = 'Unable to connect to the database. Please try again later.';
    }
    
    echo json_encode(['success' => false, 'message' => $errorMessage]);
}
exit();
?>
