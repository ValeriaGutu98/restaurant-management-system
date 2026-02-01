<?php

session_start();
require_once __DIR__ . '/../models/User.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $errors = [];

    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    if (empty($password)) {
        $errors[] = 'Password is required';
    }

    if (empty($errors)) {
        $user = new User();
        $result = $user->login($email, $password);

        if ($result['success']) {
            if ($result['user']['role'] !== 'admin') {
                $_SESSION['error_message'] = 'Access denied. Only administrators can access this system.';
                header('Location: ../public/login.php');
                exit();
            }
            
            $_SESSION['user_id'] = $result['user']['id'];
            $_SESSION['username'] = $result['user']['username'];
            $_SESSION['email'] = $result['user']['email'];
            $_SESSION['role'] = $result['user']['role'];
            $_SESSION['success_message'] = 'Login successful!';
            header('Location: ../admin/index.php');
            exit();
        } else {
            $_SESSION['error_message'] = $result['message'];
            header('Location: ../public/login.php');
            exit();
        }
    } else {
        $_SESSION['error_message'] = implode('<br>', $errors);
        header('Location: ../public/login.php');
        exit();
    }
} else {
    header('Location: ../public/login.php');
    exit();
}
