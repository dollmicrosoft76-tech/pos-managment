<?php
header('Content-Type: application/json');
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

checkAuthentication();

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Récupérer les dépenses
        $query = "SELECT e.*, a.username as admin_name FROM expenses e JOIN admins a ON e.admin_id = a.id WHERE 1=1";
        $params = [];
        
        if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
            $query .= " AND DATE(e.expense_date) BETWEEN :start_date AND :end_date";
            $params[':start_date'] = $_GET['start_date'];
            $params[':end_date'] = $_GET['end_date'];
        }
        
        if (isset($_GET['category'])) {
            $query .= " AND e.category = :category";
            $params[':category'] = $_GET['category'];
        }
        
        if (isset($_GET['region_id'])) {
            $query .= " AND e.region_id = :region_id";
            $params[':region_id'] = $_GET['region_id'];
        }
        
        $query .= " ORDER BY e.expense_date DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($expenses);
        break;
        
    case 'POST':
        // Créer une nouvelle dépense
        $data = json_decode(file_get_contents('php://input'), true);
        $data['admin_id'] = $_SESSION['user']['id'];
        
        $stmt = $conn->prepare("
            INSERT INTO expenses 
            (amount, description, category, payment_method, admin_id, region_id, expense_date) 
            VALUES 
            (:amount, :description, :category, :payment_method, :admin_id, :region_id, :expense_date)
        ");
        
        if ($stmt->execute($data)) {
            http_response_code(201);
            echo json_encode(['message' => 'Dépense enregistrée avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de l\'enregistrement']);
        }
        break;
        
    case 'PUT':
        // Mettre à jour une dépense (approbation)
        parse_str(file_get_contents('php://input'), $data);
        $id = $_GET['id'];
        
        // Seul l'admin principal peut approuver les dépenses
        if (!isSuperAdmin() && isset($data['status'])) {
            http_response_code(403);
            echo json_encode(['message' => 'Accès non autorisé']);
            exit;
        }
        
        $stmt = $conn->prepare("
            UPDATE expenses SET 
            status = :status
            WHERE id = :id
        ");
        
        if ($stmt->execute([
            ':status' => $data['status'],
            ':id' => $id
        ])) {
            echo json_encode(['message' => 'Dépense mise à jour avec succès']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Erreur lors de la mise à jour']);
        }
        break;
        
    case 'DELETE':
        // Supprimer une dépense
        $id = $_GET['id'];
        $stmt = $conn->prepare("DELETE FROM expenses WHERE id = :id");
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            echo json_encode(['message' => 'Dépense supprimée avec succès']);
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