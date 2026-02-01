<?php

require_once __DIR__ . '/../database/db.php';

class User {
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getPDO();
    }

    public static function createUser($username, $email, $password, $pdo, $role = 'admin') {
        $sql = "INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt->bindParam(':password', $hashedPassword);
        $stmt->bindParam(':role', $role);
        $stmt->execute();

        return (int) $pdo->lastInsertId();
    }

    public static function getUserByEmail($email, $pdo) {
        $sql = "SELECT * FROM users WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function getUserById($id, $pdo) {
        $sql = "SELECT * FROM users WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function isAdmin($user): bool {
        return isset($user['role']) && $user['role'] === 'admin';
    }

    public function ensureDefaultAdmin(): void {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'");
        $count = (int) $stmt->fetchColumn();

        if ($count === 0) {
            $insert = $this->db->prepare("
                INSERT INTO users (username, email, password, role)
                VALUES (:username, :email, :password, 'admin')
            ");


            $insert->execute([
                'username' => 'Administrator',
                'email' => 'admin@restaurant.com',
                'password' => password_hash('admin123', PASSWORD_DEFAULT),
            ]);
        }
    }

    public function login($email, $password) {
        try {
            $stmt = $this->db->prepare("SELECT id, username, email, password, role FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                return ['success' => true, 'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'role' => $user['role'] ?? 'admin'
                ]];
            } else {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Login failed: ' . $e->getMessage()];
        }
    }

    public function getUserByIdInstance($id) {
        try {
            $stmt = $this->db->prepare("SELECT id, username, email, role FROM users WHERE id = :id");
            $stmt->execute(['id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null;
        }
    }
}
