<?php
require_once 'db.php';

echo "<h2>Creating Test Users (Admin, Customer, Rider)</h2>";

try {
    $db = (new Database())->getConnection();

    // Define test users
    $testUsers = [
        [
            'fullName' => 'Administrator',
            'email' => 'admin@morebites.com',
            'password' => 'admin123',
            'roleID' => 1,
            'roleName' => 'Admin'
        ],
        [
            'fullName' => 'John Customer',
            'email' => 'customer@morebites.com',
            'password' => 'customer123',
            'roleID' => 2,
            'roleName' => 'Customer'
        ],
        [
            'fullName' => 'Mike Rider',
            'email' => 'rider@morebites.com',
            'password' => 'rider123',
            'roleID' => 3,
            'roleName' => 'Rider'
        ]
    ];

    echo "<h3>Creating Test Users:</h3>";

    foreach ($testUsers as $userData) {
        // Check if user already exists
        $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE Email = ?");
        $stmt->execute([$userData['email']]);
        $userExists = $stmt->fetchColumn();

        if ($userExists > 0) {
            echo "<p>⚠️ {$userData['roleName']} user ({$userData['email']}) already exists!</p>";
            
            // Show existing user info
            $stmt = $db->prepare("SELECT UserID, FullName, Email, RoleID FROM users WHERE Email = ?");
            $stmt->execute([$userData['email']]);
            $existingUser = $stmt->fetch();
            
            if ($existingUser) {
                echo "<p style='margin-left: 20px;'>ID: {$existingUser['UserID']}, Name: {$existingUser['FullName']}, Role: {$existingUser['RoleID']}</p>";
            }
        } else {
            // Create user
            $hashedPassword = password_hash($userData['password'], PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("INSERT INTO users (FullName, Email, Password, RoleID, CreatedAt) VALUES (?, ?, ?, ?, NOW())");
            $result = $stmt->execute([
                $userData['fullName'],
                $userData['email'],
                $hashedPassword,
                $userData['roleID']
            ]);

            if ($result) {
                echo "<p>✅ {$userData['roleName']} user created successfully!</p>";
                echo "<p style='margin-left: 20px;'>Email: {$userData['email']} | Password: {$userData['password']}</p>";
            } else {
                echo "<p>❌ Error creating {$userData['roleName']} user!</p>";
            }
        }
    }

    // Verify all users were created and show summary
    echo "<hr>";
    echo "<h3>📊 User Summary:</h3>";
    
    $stmt = $db->query("
        SELECT u.UserID, u.FullName, u.Email, u.RoleID, r.RoleName
        FROM users u 
        JOIN roles r ON u.RoleID = r.RoleID 
        ORDER BY u.RoleID
    ");
    $allUsers = $stmt->fetchAll();
    
    if (count($allUsers) > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Full Name</th><th>Email</th><th>Role</th><th>Dashboard URL</th>";
        echo "</tr>";
        
        foreach ($allUsers as $user) {
            $dashboardUrl = '';
            switch ($user['RoleID']) {
                case 1:
                    $dashboardUrl = '../../Html/Admin/dashboard.html';
                    break;
                case 2:
                    $dashboardUrl = '../../Html/Customer/dashboard.html';
                    break;
                case 3:
                    $dashboardUrl = '../../Html/Rider/dashboard.html';
                    break;
            }
            
            echo "<tr>";
            echo "<td>{$user['UserID']}</td>";
            echo "<td>{$user['FullName']}</td>";
            echo "<td>{$user['Email']}</td>";
            echo "<td>{$user['RoleName']} (ID: {$user['RoleID']})</td>";
            echo "<td>{$dashboardUrl}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

    echo "<hr>";
    echo "<h3>🔑 Test Login Credentials:</h3>";
    echo "<div style='background: #e8f5e8; padding: 15px; border-radius: 5px;'>";
    echo "<h4>Admin Account:</h4>";
    echo "<p>Email: admin@morebites.com<br>Password: admin123</p>";
    
    echo "<h4>Customer Account:</h4>";
    echo "<p>Email: customer@morebites.com<br>Password: customer123</p>";
    
    echo "<h4>Rider Account:</h4>";
    echo "<p>Email: rider@morebites.com<br>Password: rider123</p>";
    echo "</div>";
    
    echo "<p style='color: red;'>⚠️ Please change these default passwords after first login!</p>";
    echo "<p>🚀 All accounts are ready for testing!</p>";

} catch (Exception $e) {
    echo "<p>❌ Error: " . $e->getMessage() . "</p>";
}
?>