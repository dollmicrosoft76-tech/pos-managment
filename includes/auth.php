<?php
session_start();

require_once 'config/database.php';
function checkAuthentication() {
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function isSuperAdmin() {
    return isset($_SESSION['user']['is_super_admin']) && $_SESSION['user']['is_super_admin'];
}

function loginUser($username, $password) {
    $db = new Database();
    $conn = $db->getConnection();

    $stmt = $conn->prepare("SELECT * FROM admins WHERE username = :username");
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'is_super_admin' => (bool)$user['is_super_admin'],
            'region_id' => $user['region_id']
        ];
        return true;
    }
    return false;
}

function logoutUser() {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

// Auto-check authentication for all pages except login
if (basename($_SERVER['PHP_SELF']) !== 'login.php') {
    checkAuthentication();
}