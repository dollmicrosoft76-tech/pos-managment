<?php
header('Content-Type: application/json');
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST':
        // Connexion
        $data = json_decode(file_get_contents('php://input'), true);
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';
        
        $stmt = $conn->prepare("SELECT * FROM admins WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            session_start();
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'is_super_admin' => (bool)$user['is_super_admin'],
                'region_id' => $user['region_id']
            ];
            
            echo json_encode([
                'success' => true,
                'user' => $_SESSION['user']
            ]);
        } else {
            http_response_code(401); // Unauthorized
            echo json_encode([
                'success' => false,
                'message' => 'Identifiants incorrects'
            ]);
        }
        break;
        
    case 'DELETE':
        // Déconnexion
        session_start();
        session_unset();
        session_destroy();
        
        echo json_encode([
            'success' => true,
            'message' => 'Déconnexion réussie'
        ]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Méthode non autorisée']);
        break;
}
