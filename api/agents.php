<?php
header('Content-Type: application/json');
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// checkAuthentication();

// Seul l'admin principal peut gérer les agents
// if (!isSuperAdmin()) {
//     http_response_code(403);
//     echo json_encode(['message' => 'Accès non autorisé']);
//     exit;
// }

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Récupérer tous les agents
        $search = $_GET['search'] ?? '';
        $query = "
            SELECT a.*, r.name as region_name 
            FROM admins a
            LEFT JOIN regions r ON a.region_id = r.id
            WHERE a.is_super_admin = 0
        ";

        if ($search) {
            $query .= " AND (a.full_name LIKE :search OR a.username LIKE :search OR a.email LIKE :search)";
        }

        $stmt = $conn->prepare($query);
        if ($search) {
            $searchParam = "%" . $search . "%";
            $stmt->bindParam(':search', $searchParam);
        }
        $stmt->execute();
        $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($agents);
        break;

    case 'POST':
        // Créer un nouvel agent
        $data = json_decode(file_get_contents('php://input'), true);

        // Vérifier si le nom d'utilisateur existe déjà
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admins WHERE username = :username");
        $stmt->bindParam(':username', $data['username']);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result['count'] > 0) {
            http_response_code(400);
            echo json_encode(['message' => 'Ce nom d\'utilisateur existe déjà']);
            exit;
        }

        // Hasher le mot de passe
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        $data['is_super_admin'] = 0;

        $stmt = $conn->prepare("
            INSERT INTO admins 
            (username, password, full_name, email, is_super_admin, region_id) 
            VALUES 
            (:username, :password, :full_name, :email, :is_super_admin, :region_id)
        ");

        if ($stmt->execute($data)) {
            http_response_code(201);
            echo json_encode(['message' => 'Agent créé avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la création']);
        }
        break;

    case 'PUT':
        // Mettre à jour un agent
        parse_str(file_get_contents('php://input'), $data);
        $id = $_GET['id'];

        // Si le mot de passe est fourni, le hasher
        if (!empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']);
        }

        $query = "UPDATE admins SET ";
        $updates = [];
        foreach ($data as $key => $value) {
            if ($key !== 'id') {
                $updates[] = "$key = :$key";
            }
        }
        $query .= implode(', ', $updates) . " WHERE id = :id";

        $stmt = $conn->prepare($query);
        $data['id'] = $id;

        if ($stmt->execute($data)) {
            echo json_encode(['message' => 'Agent mis à jour avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la mise à jour']);
        }
        break;

    case 'DELETE':
        // Désactiver un agent (ne pas supprimer pour garder l'historique)
        $id = $_GET['id'];
        $stmt = $conn->prepare("UPDATE admins SET is_active = 0 WHERE id = :id");
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            echo json_encode(['message' => 'Agent désactivé avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la désactivation']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['message' => 'Méthode non autorisée']);
        break;
}
