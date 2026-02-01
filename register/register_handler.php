<?php

session_start();
require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../models/User.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $errors = [];


    if (empty($username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters long';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username can only contain letters, numbers, and underscores';
    }

    if (empty($email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    if (empty($password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match';
    }

    if (empty($errors)) {
        try {
            $database = new Database();
            $pdo = $database->getPDO();


            $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $checkEmail->execute(['email' => $email]);
            if ($checkEmail->fetch()) {
                $errors[] = 'Email already registered. Please use a different email or login.';
            } else {

                $checkUsername = $pdo->prepare("SELECT id FROM users WHERE username = :username");
                $checkUsername->execute(['username' => $username]);
                if ($checkUsername->fetch()) {
                    $errors[] = 'Username already taken. Please choose a different username.';
                } else {
  
                    $userId = User::createUser($username, $email, $password, $pdo, 'admin');

                    if ($userId) {

                        unset($_SESSION['form_data']);
                        
                        $_SESSION['success_message'] = 'Registration successful! You can now login with your credentials.';
                        header('Location: ../public/login.php');
                        exit();
                    } else {
                        $errors[] = 'Registration failed. Please try again.';
                    }
                }
            }
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        } catch (Exception $e) {
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }


    if (!empty($errors)) {
        $_SESSION['error_message'] = implode('<br>', $errors);
        $_SESSION['form_data'] = [
            'username' => $username,
            'email' => $email,
        ];
        header('Location: register.php');
        exit();
    }
} else {
    header('Location: register.php');
    exit();
}
