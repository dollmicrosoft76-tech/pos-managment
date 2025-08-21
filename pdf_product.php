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
        $this->Cell(0, 10, 'Liste des Produits', 0, 1, 'C');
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
$pdf->Cell(30, 10, 'Numero', 1, 0, 'C', true);
$pdf->Cell(80, 10, 'Nom', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Prix (FC)', 1, 0, 'C', true);
$pdf->Cell(50, 10, 'Categorie', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Quantite',1, 0, 'C', true);
$pdf->Cell(40, 10, 'Code-barre', 1, 0, 'C', true);
$pdf->Ln();

// Récupérer les produits
$db = new Database();
$conn = $db->getConnection();

$query = "
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id";
$stmt = $conn->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si des produits ont été récupérés
if ($products) {
    // Remplir le tableau avec les données des produits
    foreach ($products as $product) {
        $pdf->Cell(30, 10, htmlspecialchars($product['id']), 1);
        $pdf->Cell(80, 10, htmlspecialchars($product['name']), 1);
        $pdf->Cell(40, 10, number_format($product['price'], 0, ',', ' ') . ' FC', 1);
        $pdf->Cell(50, 10, htmlspecialchars($product['category_name']), 1);
        $pdf->Cell(30, 10, htmlspecialchars($product['quantity']), 1);
        $pdf->Cell(40, 10, htmlspecialchars($product['barcode']), 1);
        $pdf->Ln();
    }
} else {
    // Si aucun produit n'est trouvé, afficher un message
    $pdf->Cell(0, 10, 'Aucun produit trouvé', 1, 1, 'C');
}

// Générer le PDF
$pdf->Output('D', 'Liste_des_Produits.pdf');
?>
