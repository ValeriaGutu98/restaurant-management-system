<?php


require_once __DIR__ . '/database/db.php';
require_once __DIR__ . '/models/User.php';

try {
    $database = new Database();
    $pdo = $database->getPDO();
    
    $user = new User();
    $user->ensureDefaultAdmin();
    
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Setup Complete</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
            .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; }
            .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='success'>
            <h2>✓ Setup Complete!</h2>
            <p>The database has been initialized and the default admin user has been created.</p>
        </div>
        <div class='info'>
            <h3>Default Login Credentials:</h3>
            <p><strong>Email:</strong> admin@restaurant.com</p>
            <p><strong>Password:</strong> admin123</p>
            <p style='margin-top: 15px;'><a href='public/login.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Go to Login Page</a></p>
        </div>
    </body>
    </html>";
    
} catch (Exception $e) {
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Setup Error</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
            .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>✗ Setup Error</h2>
            <p>An error occurred: " . htmlspecialchars($e->getMessage()) . "</p>
            <p>Please check your database configuration in database/db.php</p>
        </div>
    </body>
    </html>";
}
