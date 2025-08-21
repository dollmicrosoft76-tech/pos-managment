<?php
header('Content-Type: application/json');
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

checkAuthentication();

$db = new Database();
$conn = $db->getConnection();

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');
$regionId = $_GET['region_id'] ?? null;

try {
    // Récupérer les statistiques de vente
    $salesQuery = "
        SELECT 
            SUM(total_price) as total_sales,
            COUNT(*) as transaction_count,
            AVG(total_price) as average_sale
        FROM sales
        WHERE DATE(sale_date) BETWEEN :start_date AND :end_date
    ";
    
    if ($regionId) {
        $salesQuery .= " AND region_id = :region_id";
    }
    
    $salesStmt = $conn->prepare($salesQuery);
    $salesStmt->bindParam(':start_date', $startDate);
    $salesStmt->bindParam(':end_date', $endDate);
    
    if ($regionId) {
        $salesStmt->bindParam(':region_id', $regionId);
    }
    
    $salesStmt->execute();
    $salesData = $salesStmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les statistiques de dépenses
    $expensesQuery = "
        SELECT 
            SUM(amount) as total_expenses,
            COUNT(*) as expense_count
        FROM expenses
        WHERE DATE(expense_date) BETWEEN :start_date AND :end_date
    ";
    
    if ($regionId) {
        $expensesQuery .= " AND region_id = :region_id";
    }
    
    $expensesStmt = $conn->prepare($expensesQuery);
    $expensesStmt->bindParam(':start_date', $startDate);
    $expensesStmt->bindParam(':end_date', $endDate);
    
    if ($regionId) {
        $expensesStmt->bindParam(':region_id', $regionId);
    }
    
    $expensesStmt->execute();
    $expensesData = $expensesStmt->fetch(PDO::FETCH_ASSOC);
    
    // Produits les plus vendus
    $productsQuery = "
        SELECT 
            p.name,
            SUM(s.quantity) as total_quantity,
            SUM(s.total_price) as total_sales
        FROM sales s
        JOIN products p ON s.product_id = p.id
        WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
    ";
    
    if ($regionId) {
        $productsQuery .= " AND s.region_id = :region_id";
    }
    
    $productsQuery .= " GROUP BY p.name ORDER BY total_sales DESC LIMIT 5";
    
    $productsStmt = $conn->prepare($productsQuery);
    $productsStmt->bindParam(':start_date', $startDate);
    $productsStmt->bindParam(':end_date', $endDate);
    
    if ($regionId) {
        $productsStmt->bindParam(':region_id', $regionId);
    }
    
    $productsStmt->execute();
    $productsData = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Préparer la réponse
    $response = [
        'period' => [
            'start_date' => $startDate,
            'end_date' => $endDate
        ],
        'sales_summary' => $salesData,
        'expenses_summary' => $expensesData,
        'top_products' => $productsData,
        'net_profit' => $salesData['total_sales'] - $expensesData['total_expenses']
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Erreur: ' . $e->getMessage()]);
}