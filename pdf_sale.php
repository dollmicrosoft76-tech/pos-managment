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
        $this->Cell(0, 10, 'Liste des Ventes Effectués', 0, 1, 'C');
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 10, 'Page '.$this->PageNo(), 0, 0, 'C');
    }
}

// Instanciation de la classe PDF en mode paysage
$pdf = new PDF();
$pdf->AddPage('L'); // Orientation paysage
$pdf->SetFont('Arial', 'B', 12);

// En-tête du tableau
$pdf->SetFillColor(200, 220, 255); // Couleur de fond
$pdf->Cell(30, 10, 'Date vente', 1, 0, 'C', true);
$pdf->Cell(80, 10, 'Produit', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Prix (FC)', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Quantite', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Total (FC)', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Paiement', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Gerant', 1, 0, 'C', true);
$pdf->Ln();

// Récupérer les ventes
$db = new Database();
$conn = $db->getConnection();

$query = "
    SELECT s.*, p.name as product_name, a.full_name as admin_name
    FROM sales s
    JOIN products p ON s.product_id = p.id
    JOIN admins a ON s.admin_id = a.id";
$stmt = $conn->prepare($query);
$stmt->execute();
$sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si des ventes ont été récupérées
if ($sales) {
    // Remplir le tableau avec les données des ventes
    foreach ($sales as $sale) {
        $pdf->Cell(30, 10, date('d/m/Y', strtotime($sale['sale_date'])), 1);
        $pdf->Cell(80, 10, htmlspecialchars($sale['product_name']), 1);
        $pdf->Cell(30, 10, number_format($sale['unit_price'], 0, ',', ' ') . ' FC', 1);
        $pdf->Cell(30, 10, htmlspecialchars($sale['quantity']), 1);
        $pdf->Cell(30, 10, number_format($sale['total_price'], 0, ',', ' ') . ' FC', 1);
        $pdf->Cell(40, 10, htmlspecialchars($sale['payment_method']), 1);
        $pdf->Cell(40, 10, htmlspecialchars($sale['admin_name']), 1);
        $pdf->Ln();
    }
} else {
    // Si aucune vente n'est trouvée, afficher un message
    $pdf->Cell(0, 10, 'Aucune vente trouvée', 1, 1, 'C');
}

// Générer le PDF
$pdf->Output('D', 'Liste_des_Ventes.pdf');
?>
