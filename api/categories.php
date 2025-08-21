<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

checkAuthentication();

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Récupérer toutes les catégories
        $stmt = $conn->query("SELECT * FROM categories");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($categories);
        break;
        
    case 'POST':
        // Créer une nouvelle catégorie
        $data = json_decode(file_get_contents('php://input'), true);
        
        $stmt = $conn->prepare("
            INSERT INTO categories (name, description) 
            VALUES (:name, :description)
        ");
        
        if ($stmt->execute($data)) {
            http_response_code(201);
            echo json_encode(['message' => 'Catégorie créée avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la création']);
        }
        break;
        
    case 'PUT':
        // Mettre à jour une catégorie
        parse_str(file_get_contents('php://input'), $data);
        $id = $_GET['id'];
        
        $stmt = $conn->prepare("
            UPDATE categories SET 
            name = :name,
            description = :description
            WHERE id = :id
        ");
        
        $data['id'] = $id;
        
        if ($stmt->execute($data)) {
            echo json_encode(['message' => 'Catégorie mise à jour avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la mise à jour']);
        }
        break;
        
    case 'DELETE':
        // Supprimer une catégorie
        $id = $_GET['id'];
        
        // Vérifier si la catégorie est utilisée
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            http_response_code(400);
            echo json_encode(['message' => 'Cette catégorie est utilisée par des produits']);
            break;
        }
        
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = :id");
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            echo json_encode(['message' => 'Catégorie supprimée avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la suppression']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Méthode non autorisée']);
        break;
}