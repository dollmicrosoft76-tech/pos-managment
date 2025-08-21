<?php

require_once 'config/database.php';
require_once 'includes/functions.php';

// Vérifiez l'authentification
// checkAuthentication();

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Récupérer les ventes avec filtres
        $query = "
            SELECT s.id, s.sale_date, p.name as product_name, s.quantity, 
                   s.unit_price, s.total_price, s.payment_method,
                   a.username as agent_name, r.name as region_name
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN admins a ON s.admin_id = a.id
            JOIN regions r ON s.region_id = r.id
            WHERE 1=1
        ";
        
        $params = [];
        
        // Validation des dates
        if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
            if (DateTime::createFromFormat('Y-m-d', $_GET['start_date']) && DateTime::createFromFormat('Y-m-d', $_GET['end_date'])) {
                $query .= " AND DATE(s.sale_date) BETWEEN :start_date AND :end_date";
                $params[':start_date'] = $_GET['start_date'];
                $params[':end_date'] = $_GET['end_date'];
            }
        }
        
        if (isset($_GET['product_id'])) {
            $query .= " AND s.product_id = :product_id";
            $params[':product_id'] = $_GET['product_id'];
        }
        
        if (isset($_GET['region_id'])) {
            $query .= " AND s.region_id = :region_id";
            $params[':region_id'] = $_GET['region_id'];
        }
        
        if (isset($_GET['agent_id'])) {
            $query .= " AND s.admin_id = :agent_id";
            $params[':agent_id'] = $_GET['agent_id'];
        }
        
        $query .= " ORDER BY s.sale_date DESC";
        
        try {
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'data' => $sales]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur de base de données']);
        }
        break;
        
    case 'POST':
        // Ajouter une nouvelle vente
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['items']) || !is_array($data['items'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Items manquants']);
            exit;
        }

        try {
            $conn->beginTransaction();

            foreach ($data['items'] as $item) {
                $stmt = $conn->prepare("
                    INSERT INTO sales (product_id, quantity, unit_price, total_price, payment_method, admin_id, sale_date)
                    VALUES (:product_id, :quantity, :unit_price, :total_price, :payment_method, :admin_id, NOW())
                ");
                $stmt->execute([
                    ':product_id' => $item['product_id'],
                    ':quantity' => $item['quantity'],
                    ':unit_price' => $item['unit_price'],
                    ':total_price' => $item['total_price'],
                    ':payment_method' => $data['payment_method'],
                    ':admin_id' => $_SESSION['admin_id'] // Assurez-vous que l'ID de l'admin est stocké en session
                ]);
            }

            $conn->commit();
            echo json_encode(['success' => true, 'message' => 'Vente ajoutée avec succès']);
        } catch (PDOException $e) {
            $conn->rollBack();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout de la vente']);
        }
        break;

    case 'EXPORT':
        // Exporter les ventes en CSV
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['start_date']) || !isset($data['end_date'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dates manquantes']);
            exit;
        }

        // Générer le fichier CSV
        $filename = 'exports/ventes_' . date('Y-m-d') . '.csv';
        $file = fopen($filename, 'w');

        fputcsv($file, [
            'Date', 'Produit', 'Quantité', 'Prix Unitaire', 'Total', 
            'Méthode Paiement', 'Agent', 'Région'
        ]);

        $stmt = $conn->prepare("
            SELECT s.sale_date, p.name as product_name, s.quantity, 
                   s.unit_price, s.total_price, s.payment_method,
                   a.username as agent_name, r.name as region_name
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN admins a ON s.admin_id = a.id
            JOIN regions r ON s.region_id = r.id
            WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
            ORDER BY s.sale_date
        ");
        
        $stmt->execute([
            ':start_date' => $data['start_date'],
            ':end_date' => $data['end_date']
        ]);
        
        while ($sale = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($file, [
                $sale['sale_date'],
                $sale['product_name'],
                $sale['quantity'],
                $sale['unit_price'],
                $sale['total_price'],
                $sale['payment_method'],
                $sale['agent_name'],
                $sale['region_name']
            ]);
        }
        
        fclose($file);
        
        echo json_encode([
            'success' => true,
            'file' => $filename,
            'message' => 'Export terminé'
        ]);
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Méthode non autorisée']);
        break;
}
?>