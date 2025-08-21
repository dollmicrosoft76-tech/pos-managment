<?php
session_start();
require('fpdf186/fpdf.php'); // Assurez-vous que ce chemin est correct
require_once 'config/database.php';
require_once 'includes/functions.php';

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

class PDF extends FPDF {
    function Header() {
        // Titre
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'Rapport Financier', 0, 1, 'C');
        $this->Ln(5);
        // Utilisation des variables passées pour éviter les clés indéfinies
        global $startDate, $endDate; // Rendre les variables globales
        $this->SetFont('Arial', 'I', 12);
        $this->Cell(0, 10, 'Période: ' . date('d/m/Y', strtotime($startDate)) . ' à ' . date('d/m/Y', strtotime($endDate)), 0, 1, 'C');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 10, 'Page '.$this->PageNo(), 0, 0, 'C');
    }
}

// Instanciation de la classe PDF
$pdf = new PDF();
$pdf->AddPage('L'); // Orientation paysage
$pdf->SetFont('Arial', 'B', 12);

// ** Récupération des paramètres **
$startDate = $_GET['start_date'] ?? date('Y-m-01'); // Valeur par défaut
$endDate = $_GET['end_date'] ?? date('Y-m-t'); // Valeur par défaut
$regionId = $_GET['region_id'] ?? null;

// Vérifiez si les paramètres existent
if (!$startDate || !$endDate) {
    die('Les paramètres start_date et end_date sont requis.');
}

// Connexion à la base de données
$db = new Database();
$conn = $db->getConnection();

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
    
    // Préparer la réponse
    $netProfit = ($salesData['total_sales'] ?? 0) - ($expensesData['total_expenses'] ?? 0);

    // Résumé des ventes et dépenses
    $pdf->SetFillColor(200, 220, 255); // Couleur de fond
    $pdf->Cell(90, 10, 'Total des Ventes:', 1, 0, 'C', true);
    $pdf->Cell(90, 10, number_format($salesData['total_sales'] ?? 0, 0, ',', ' ') . ' FC', 1, 1, 'C');
    $pdf->Cell(90, 10, 'Total des Dépenses:', 1, 0, 'C', true);
    $pdf->Cell(90, 10, number_format($expensesData['total_expenses'] ?? 0, 0, ',', ' ') . ' FC', 1, 1, 'C');
    $pdf->Cell(90, 10, 'Profit Net:', 1, 0, 'C', true);
    $pdf->Cell(90, 10, number_format($netProfit, 0, ',', ' ') . ' FC', 1, 1, 'C');

    // Produits les plus vendus
    $pdf->Ln(10);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Produits les Plus Vendus', 0, 1, 'C');
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(60, 10, 'Produit', 1);
    $pdf->Cell(60, 10, 'Montant Vendus (FC)', 1);
    $pdf->Ln();

    $productsQuery = "
        SELECT 
            p.name,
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
    
    foreach ($productsData as $product) {
        $pdf->Cell(60, 10, htmlspecialchars($product['name']), 1);
        $pdf->Cell(60, 10, number_format($product['total_sales'], 0, ',', ' ') . ' FC', 1);
        $pdf->Ln();
    }

    // Dépenses par catégorie
    $pdf->Ln(10);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Dépenses par Catégorie', 0, 1, 'C');
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(60, 10, 'Catégorie', 1);
    $pdf->Cell(60, 10, 'Montant Dépensé (FC)', 1);
    $pdf->Ln();

    $expensesCategoryQuery = "
        SELECT 
            c.name as category_name,
            SUM(e.amount) as total_expenses
        FROM expenses e
        JOIN categories c ON e.region_id = c.id  -- Remplacez region_id par la clé correcte
        WHERE DATE(e.expense_date) BETWEEN :start_date AND :end_date
    ";
    
    if ($regionId) {
        $expensesCategoryQuery .= " AND e.region_id = :region_id";
    }
    
    $expensesCategoryQuery .= " GROUP BY c.name ORDER BY total_expenses DESC";
    
    $expensesCategoryStmt = $conn->prepare($expensesCategoryQuery);
    $expensesCategoryStmt->bindParam(':start_date', $startDate);
    $expensesCategoryStmt->bindParam(':end_date', $endDate);
    
    if ($regionId) {
        $expensesCategoryStmt->bindParam(':region_id', $regionId);
    }
    
    $expensesCategoryStmt->execute();
    $expensesCategoryData = $expensesCategoryStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($expensesCategoryData as $category) {
        $pdf->Cell(60, 10, htmlspecialchars($category['category_name']), 1);
        $pdf->Cell(60, 10, number_format($category['total_expenses'], 0, ',', ' ') . ' FC', 1);
        $pdf->Ln();
    }

    // Ajouter les graphiques
    $pdf->Ln(10);
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'Graphiques', 0, 1, 'C');
    
    // Chemins vers les images
    $images = [
        'C:/xampp/htdocs/POS_MANAGEMENT/images/sales_expenses_chart.png',
        'C:/xampp/htdocs/POS_MANAGEMENT/images/expenses_category_chart.png',
        'C:/xampp/htdocs/POS_MANAGEMENT/images/top_products_chart.png'
    ];
    
    foreach ($images as $image) {
        if (file_exists($image)) {
            $pdf->Image($image, 10, $pdf->GetY(), 190, 100); // Ajustez le chemin et la taille
            $pdf->Ln(105); // Espacement après le graphique
        } else {
            $pdf->Cell(0, 10, "Erreur: Le fichier image $image n'existe pas.", 0, 1, 'C');
            $pdf->Ln(10); // Espacement après le message d'erreur
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Erreur: ' . $e->getMessage()]);
    exit;
}

// Générer le PDF
$pdf->Output('D', 'Rapport_Financier.pdf');
?>
