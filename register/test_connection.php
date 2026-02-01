<?php


echo "<!DOCTYPE html>
<html>
<head>
    <title>Connection Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        h1 { color: #333; }
        h2 { color: #555; margin-top: 20px; }
    </style>
</head>
<body>
    <h1>Registration System Connection Test</h1>";

$tests = [];
$allPassed = true;


try {
    require_once __DIR__ . '/../database/db.php';
    $database = new Database();
    $pdo = $database->getPDO();
    $tests[] = ['name' => 'Database Connection', 'status' => 'success', 'message' => 'Successfully connected to database'];
} catch (Exception $e) {
    $tests[] = ['name' => 'Database Connection', 'status' => 'error', 'message' => 'Failed: ' . $e->getMessage()];
    $allPassed = false;
}


try {
    require_once __DIR__ . '/../models/User.php';
    $tests[] = ['name' => 'User Model', 'status' => 'success', 'message' => 'User model loaded successfully'];
} catch (Exception $e) {
    $tests[] = ['name' => 'User Model', 'status' => 'error', 'message' => 'Failed: ' . $e->getMessage()];
    $allPassed = false;
}

try {
    if (isset($pdo)) {
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() > 0) {
            $tests[] = ['name' => 'Users Table', 'status' => 'success', 'message' => 'Users table exists'];
        } else {
            $tests[] = ['name' => 'Users Table', 'status' => 'error', 'message' => 'Users table does not exist. Please run init.sql'];
            $allPassed = false;
        }
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Users Table', 'status' => 'error', 'message' => 'Failed: ' . $e->getMessage()];
    $allPassed = false;
}


try {
    if (isset($pdo)) {
        $stmt = $pdo->query("DESCRIBE users");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $requiredColumns = ['id', 'username', 'email', 'password', 'role'];
        $missingColumns = array_diff($requiredColumns, $columns);
        
        if (empty($missingColumns)) {
            $tests[] = ['name' => 'Table Structure', 'status' => 'success', 'message' => 'All required columns exist'];
        } else {
            $tests[] = ['name' => 'Table Structure', 'status' => 'error', 'message' => 'Missing columns: ' . implode(', ', $missingColumns)];
            $allPassed = false;
        }
    }
} catch (Exception $e) {
    $tests[] = ['name' => 'Table Structure', 'status' => 'error', 'message' => 'Failed: ' . $e->getMessage()];
    $allPassed = false;
}


$files = [
    'register.php' => __DIR__ . '/register.php',
    'register_handler.php' => __DIR__ . '/register_handler.php',
    '../database/db.php' => __DIR__ . '/../database/db.php',
    '../models/User.php' => __DIR__ . '/../models/User.php',
];

foreach ($files as $name => $path) {
    if (file_exists($path)) {
        $tests[] = ['name' => "File: $name", 'status' => 'success', 'message' => 'File exists'];
    } else {
        $tests[] = ['name' => "File: $name", 'status' => 'error', 'message' => 'File not found at: ' . $path];
        $allPassed = false;
    }
}


foreach ($tests as $test) {
    $class = $test['status'] === 'success' ? 'success' : 'error';
    echo "<div class='$class'>";
    echo "<strong>{$test['name']}:</strong> {$test['message']}";
    echo "</div>";
}

if ($allPassed) {
    echo "<div class='success' style='margin-top: 20px;'>";
    echo "<h2>✓ All Tests Passed!</h2>";
    echo "<p>The registration system is properly configured and ready to use.</p>";
    echo "<p><a href='register.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px;'>Go to Registration Page</a></p>";
    echo "</div>";
} else {
    echo "<div class='error' style='margin-top: 20px;'>";
    echo "<h2>✗ Some Tests Failed</h2>";
    echo "<p>Please fix the errors above before using the registration system.</p>";
    echo "</div>";
}

echo "</body></html>";
