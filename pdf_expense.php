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
        $this->Cell(0, 10, 'Liste des Depenses', 0, 1, 'C');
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
$pdf->Cell(30, 10, 'Date', 1, 0, 'C', true);
$pdf->Cell(110, 10, 'Description', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Montant', 1, 0, 'C', true);
$pdf->Cell(40, 10, 'Gerant', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Region', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Statut', 1, 0, 'C', true);
$pdf->Ln();

// Récupérer les dépenses
$db = new Database();
$conn = $db->getConnection();

$query = "SELECT e.*, a.username as admin_name FROM expenses e LEFT JOIN admins a ON e.admin_id = a.id";
$stmt = $conn->prepare($query);
$stmt->execute();
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Vérifier si des dépenses ont été récupérées
if ($expenses) {
    // Remplir le tableau avec les données des dépenses
    foreach ($expenses as $expense) {
        $pdf->Cell(30, 10, date('d/m/Y', strtotime($expense['expense_date'])), 1);
        $pdf->Cell(110, 10, htmlspecialchars($expense['description']), 1);
        $pdf->Cell(30, 10, number_format($expense['amount'], 0, ',', ' ') . ' FC', 1);
        $pdf->Cell(40, 10, htmlspecialchars($expense['admin_name']), 1);
        $pdf->Cell(30, 10, htmlspecialchars($expense['region_id']), 1);
        $pdf->Cell(30, 10, htmlspecialchars($expense['status']), 1);
        $pdf->Ln();
    }
} else {
    // Si aucune dépense n'est trouvée, afficher un message
    $pdf->Cell(0, 10, 'Aucune dépense trouvée', 1, 1, 'C');
}

// Générer le PDF
$pdf->Output('D', 'Liste_des_Depenses.pdf');
?>
