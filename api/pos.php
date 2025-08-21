<?php
header('Content-Type: application/json');
require_once 'config/database.php';
// require_once '../includes/auth.php';
require_once 'includes/functions.php';

// checkAuthentication();

$db = new Database();
$conn = $db->getConnection();

// Enregistrement de la facture
if (isset($_POST['transcribe_invoice'])) {
    $total = $_POST['total'];
    $discount = $_POST['discount'] ?? 0;
    $tax = $_POST['tax'] ?? 0;
    $paymentMethod = $_POST['payment_method'];

    // Vérifiez que le panier n'est pas vide
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        try {
            $conn->beginTransaction();

            // Insérer la facture
            $stmt = $conn->prepare("
                INSERT INTO invoices (admin_id, total_amount, discount, tax, payment_method) 
                VALUES (:admin_id, :total_amount, :discount, :tax, :payment_method)
            ");

            $stmt->execute([
                ':admin_id' => $_SESSION['user']['id'],
                ':total_amount' => $total,
                ':discount' => $discount,
                ':tax' => $tax,
                ':payment_method' => $paymentMethod
            ]);

            // Récupérer l'ID de la facture insérée
            $invoiceId = $conn->lastInsertId();

            // Insérer chaque article du panier dans la table sales
            foreach ($_SESSION['cart'] as $item) {
                $stmt = $conn->prepare("
                    INSERT INTO sales (product_id, quantity, unit_price, total_price, payment_method, admin_id, region_id) 
                    VALUES (:product_id, :quantity, :unit_price, :total_price, :payment_method, :admin_id, :region_id)
                ");

                $stmt->execute([
                    ':product_id' => $item['id'],
                    ':quantity' => $item['quantity'],
                    ':unit_price' => $item['price'],
                    ':total_price' => $item['quantity'] * $item['price'],
                    ':payment_method' => $paymentMethod,
                    ':admin_id' => $_SESSION['user']['id'],
                    ':region_id' => $_SESSION['user']['region_id']
                ]);
            }

            $conn->commit();

            $successMessage ='Facture enregistrée avec succès';
            // exit;
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(400);
            $errorMessage = 'Echec lors de l enregistrement';
        }
    } else {
        $errorMessage = 'Le panier est vide';
    }
}
// $method = $_SERVER['REQUEST_METHOD'];

// switch ($method) {
//     case 'GET':
//         // Récupérer les produits disponibles
//         $query = "SELECT * FROM products WHERE quantity > 0";
        
//         if (isset($_GET['barcode'])) {
//             $query .= " AND barcode = :barcode";
//             $stmt = $conn->prepare($query);
//             $stmt->bindParam(':barcode', $_GET['barcode']);
//             $stmt->execute();
//             $product = $stmt->fetch(PDO::FETCH_ASSOC);
            
//             if ($product) {
//                 echo json_encode($product);
//             } else {
//                 http_response_code(404);
//                 echo json_encode(['message' => 'Produit non trouvé']);
//             }
//         } else {
//             $stmt = $conn->query($query);
//             $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
//             echo json_encode($products);
//         }
//         break;
        
//     case 'POST':
//         // Enregistrer une vente
//         $data = json_decode(file_get_contents('php://input'), true);
        
//         try {
//             $conn->beginTransaction();
            
//             foreach ($data['items'] as $item) {
//                 // Enregistrer la vente
//                 $stmt = $conn->prepare("
//                     INSERT INTO sales 
//                     (product_id, quantity, unit_price, total_price, payment_method, admin_id, region_id) 
//                     VALUES 
//                     (:product_id, :quantity, :unit_price, :total_price, :payment_method, :admin_id, :region_id)
//                 ");
                
//                 $stmt->execute([
//                     ':product_id' => $item['id'],
//                     ':quantity' => $item['quantity'],
//                     ':unit_price' => $item['price'],
//                     ':total_price' => $item['total'],
//                     ':payment_method' => $data['payment_method'],
//                     ':admin_id' => $_SESSION['user']['id'],
//                     ':region_id' => $_SESSION['user']['region_id']
//                 ]);
                
//                 // Mettre à jour le stock
//                 $updateStmt = $conn->prepare("
//                     UPDATE products 
//                     SET quantity = quantity - :quantity 
//                     WHERE id = :product_id
//                 ");
                
//                 $updateStmt->execute([
//                     ':quantity' => $item['quantity'],
//                     ':product_id' => $item['id']
//                 ]);
//             }
            
//             $conn->commit();
            
//             // Générer le reçu
//             $receipt = [
//                 'date' => date('Y-m-d H:i:s'),
//                 'items' => $data['items'],
//                 'subtotal' => $data['subtotal'],
//                 'discount' => $data['discount'],
//                 'tax' => $data['tax'],
//                 'total' => $data['total'],
//                 'payment_method' => $data['payment_method'],
//                 'amount_received' => $data['amount_received'] ?? 0,
//                 'change' => $data['change'] ?? 0,
//                 'agent' => $_SESSION['user']['username']
//             ];
            
//             echo json_encode([
//                 'success' => true,
//                 'receipt' => $receipt,
//                 'message' => 'Vente enregistrée avec succès'
//             ]);
//         } catch (Exception $e) {
//             $conn->rollBack();
//             http_response_code(400);
//             echo json_encode([
//                 'success' => false,
//                 'message' => 'Erreur: ' . $e->getMessage()
//             ]);
//         }
//         break;
        
//     default:
//         http_response_code(405);
//         echo json_encode(['message' => 'Méthode non autorisée']);
//         break;
// }