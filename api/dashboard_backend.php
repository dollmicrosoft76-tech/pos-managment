<?php
header('Content-Type: application/json');
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

checkAuthentication();

// Seul l'admin principal peut accéder à ces paramètres
if (!isSuperAdmin()) {
    http_response_code(403);
    echo json_encode(['message' => 'Accès non autorisé']);
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Récupérer les statistiques du tableau de bord
        $today = date('Y-m-d');

        // Ventes d'aujourd'hui
        $stmt = $conn->prepare("SELECT SUM(amount) AS total_sales FROM sales WHERE DATE(date) = :today");
        $stmt->execute([':today' => $today]);
        $salesToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_sales'] ?? 0;

        // Profits d'aujourd'hui
        $stmt = $conn->prepare("SELECT SUM(profit) AS total_profit FROM sales WHERE DATE(date) = :today");
        $stmt->execute([':today' => $today]);
        $profitToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_profit'] ?? 0;

        // Dépenses d'aujourd'hui
        $stmt = $conn->prepare("SELECT SUM(amount) AS total_expenses FROM expenses WHERE DATE(date) = :today");
        $stmt->execute([':today' => $today]);
        $expensesToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_expenses'] ?? 0;

        // Transactions d'aujourd'hui
        $stmt = $conn->prepare("SELECT COUNT(*) AS total_transactions FROM sales WHERE DATE(date) = :today");
        $stmt->execute([':today' => $today]);
        $transactionsToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_transactions'] ?? 0;

        // Récupérer les ventes hebdomadaires
        $stmt = $conn->query("SELECT DATE(date) AS sale_date, SUM(amount) AS total_sales FROM sales WHERE DATE(date) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(date)");
        $weeklySales = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les méthodes de paiement
        $paymentMethods = [
            'cash' => 0,
            'card' => 0,
            'mobile' => 0,
        ];
        $stmt = $conn->query("SELECT payment_method, COUNT(*) AS count FROM sales GROUP BY payment_method");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (array_key_exists($row['payment_method'], $paymentMethods)) {
                $paymentMethods[$row['payment_method']] = $row['count'];
            }
        }

        echo json_encode([
            'success' => true,
            'data' => [
                'sales_today' => $salesToday,
                'profit_today' => $profitToday,
                'expenses_today' => $expensesToday,
                'transactions_today' => $transactionsToday,
                'weekly_sales' => $weeklySales,
                'payment_methods' => $paymentMethods,
            ],
        ]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['message' => 'Méthode non autorisée']);
        break;
}

