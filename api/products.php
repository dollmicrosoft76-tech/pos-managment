<?php
header('Content-Type: application/json');

require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// checkAuthentication();

// // Seul l'admin principal peut accéder à ces paramètres
// if (!isSuperAdmin()) {
//     http_response_code(403);
//     echo json_encode(['message' => 'Accès non autorisé']);
//     exit;
// }

// Connexion à la base de données
$db = new Database();
$conn = $db->getConnection();

// Déterminez la méthode HTTP utilisée
$method = $_SERVER['REQUEST_METHOD'];


switch ($method) {
    case 'GET':
        // Récupérer les produits
        if (isset($_GET['id'])) {
            // Récupérer un produit spécifique par ID
            $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
            $stmt->bindParam(':id', $_GET['id']);
            $stmt->execute();
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($product) {
                echo json_encode($product);
            } else {
                http_response_code(404);
                echo json_encode(['message' => 'Produit non trouvé']);
            }
        } else {
            // Récupérer tous les produits avec recherche
            $search = $_GET['search'] ?? '';
            $stmt = $conn->prepare("
                SELECT p.*, c.name as category_name 
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.name LIKE :search OR p.barcode LIKE :search
            ");
            $stmt->bindValue(':search', "%$search%");
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Vérifiez si des produits ont été trouvés
            echo json_encode($products);
        }
        break;
        
    case 'POST':
        // Créer un nouveau produit
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Préparer la requête d'insertion
        $stmt = $conn->prepare("
            INSERT INTO products 
            (name, description, category_id, barcode, price, cost, quantity, region_id) 
            VALUES 
            (:name, :description, :category_id, :barcode, :price, :cost, :quantity, :region_id)
        ");
        
        // Lier les paramètres
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':category_id', $data['category_id']);
        $stmt->bindParam(':barcode', $data['barcode']);
        $stmt->bindParam(':price', $data['price']);
        $stmt->bindParam(':cost', $data['cost']);
        $stmt->bindParam(':quantity', $data['quantity']);
        $stmt->bindParam(':region_id', $data['region_id']);

        // Exécuter la requête
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(['message' => 'Produit créé avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la création']);
        }
        break;
        
    case 'PUT':
        // Mettre à jour un produit
        parse_str(file_get_contents('php://input'), $data);
        $id = $_GET['id'];
        
        // Préparer la requête de mise à jour
        $stmt = $conn->prepare("
            UPDATE products SET 
            name = :name,
            description = :description,
            category_id = :category_id,
            barcode = :barcode,
            price = :price,
            cost = :cost,
            quantity = :quantity,
            region_id = :region_id
            WHERE id = :id
        ");
        
        // Lier les paramètres
        $stmt->bindParam(':name', $data['name']);
        $stmt->bindParam(':description', $data['description']);
        $stmt->bindParam(':category_id', $data['category_id']);
        $stmt->bindParam(':barcode', $data['barcode']);
        $stmt->bindParam(':price', $data['price']);
        $stmt->bindParam(':cost', $data['cost']);
        $stmt->bindParam(':quantity', $data['quantity']);
        $stmt->bindParam(':region_id', $data['region_id']);
        $stmt->bindParam(':id', $id);

        // Exécuter la requête
        if ($stmt->execute()) {
            echo json_encode(['message' => 'Produit mis à jour avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la mise à jour']);
        }
        break;
        
    case 'DELETE':
        // Supprimer un produit
        $id = $_GET['id'];
        $stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
        $stmt->bindParam(':id', $id);
        
        // Exécuter la requête
        if ($stmt->execute()) {
            echo json_encode(['message' => 'Produit supprimé avec succès']);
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
?>