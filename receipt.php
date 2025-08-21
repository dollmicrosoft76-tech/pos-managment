<?php
// Début du fichier - pas d'espace avant
session_start();
$pageTitle = "Impression Reçu";
require_once 'config/database.php';

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$invoiceId = $_SESSION['invoice_id'] ?? null;
$invoiceData = null;

if ($invoiceId) {
    // Récupérer les données de la facture avec le nom de l'admin
    $stmt = $conn->prepare("
        SELECT i.*, a.full_name as admin_name 
        FROM invoices i
        LEFT JOIN admins a ON i.admin_id = a.id
        WHERE i.id = :id
    ");
    $stmt->bindParam(':id', $invoiceId);
    $stmt->execute();
    $invoiceData = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$invoiceData) {
    // Inclure le header seulement si on affiche l'erreur
    require_once 'includes/header.php';
    require_once 'includes/sidebar.php';
    echo "<div class='container'><div class='alert alert-danger'>Facture non trouvée.</div></div>";
    require_once 'includes/footer.php';
    exit();
}

// Récupérer les articles de la vente
$stmt = $conn->prepare("
    SELECT p.name, s.quantity, s.unit_price, s.total_price 
    FROM sales s 
    JOIN products p ON s.product_id = p.id 
    WHERE s.invoice_id = :invoice_id
");
$stmt->bindParam(':invoice_id', $invoiceId);
$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculer le total des articles
$itemsTotal = array_reduce($items, function($carry, $item) {
    return $carry + $item['total_price'];
}, 0);

// Générer un numéro de code-barres simple
$barcodeNumber = str_pad($invoiceId, 12, '0', STR_PAD_LEFT);
$barcodeText = "*".$barcodeNumber."*";

// Maintenant inclure les parties HTML
require_once 'includes/header.php';
require_once 'includes/sidebar.php';
?>

<style>
    /* Styles modernes de ticket de caisse */
    body {
        background-color: #f8f9fa;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    
    .receipt-container {
        max-width: 800px;
        margin: 20px auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 0 20px rgba(0,0,0,0.1);
        padding: 25px;
    }
    
    .receipt-header {
        text-align: center;
        margin-bottom: 4px;
        border-bottom: 2px dashed #eee;
        padding-bottom: 15px;
    }
    
    .receipt-title {
        font-size: 24px;
        font-weight: bold;
        color: #2c3e50;
        margin-bottom: 5px;
    }
    
    .receipt-subtitle {
        font-size: 14px;
        color: #7f8c8d;
        margin-bottom: 15px;
    }
    
    .receipt-info {
        margin-bottom: 20px;
    }
    
    .receipt-info p {
        margin-bottom: 5px;
        font-size: 14px;
    }
    
    .receipt-table {
        width: 100%;
        margin-bottom: 20px;
        border-collapse: collapse;
    }
    
    .receipt-table th {
        background-color: #2c3e50;
        color: white;
        padding: 8px;
        text-align: left;
        font-size: 13px;
    }
    
    .receipt-table td {
        padding: 8px;
        border-bottom: 1px solid #eee;
        font-size: 13px;
    }
    
    .receipt-totals {
        margin-top: 20px;
        border-top: 2px dashed #eee;
        padding-top: 15px;
    }
    
    .receipt-totals div {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
    }
    
    .receipt-totals .total {
        font-weight: bold;
        font-size: 16px;
    }
    
    .barcode {
        text-align: center;
        margin-top: 25px;
        font-family: 'Libre Barcode 128', cursive;
        font-size: 40px;
        letter-spacing: 2px;
    }
    
    .barcode-text {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        font-size: 12px;
        margin-top: 5px;
        letter-spacing: normal;
    }
    
    .thank-you {
        text-align: center;
        margin-top: 20px;
        font-style: italic;
        color: #7f8c8d;
    }
    
    @media print {
        body {
            background: white;
        }
        .receipt-container {
            box-shadow: none;
            padding: 0;
            max-width: 100%;
        }
        .no-print {
            display: none;
        }
    }
</style>

<!-- Ajout de la police pour le code-barres -->
<link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&display=swap" rel="stylesheet">

<div class="receipt-container">
    <div class="receipt-header">
        <div class="receipt-title">COMMERCE POS</div>
        <div class="receipt-subtitle">123 Avenue Industriel, Ville de Bukavu</div>
        <div class="receipt-subtitle">Tél: +243 906 515 599</div>
    </div>
    
    <div class="receipt-info">
        <p><strong>Facture # : </strong><?= str_pad(rand(1000, 9999), 5, '0', STR_PAD_LEFT) ?></p>
        <p><strong>Date:</strong> <?= date('d/m/Y H:i', strtotime($invoiceData['created_at'])) ?></p>
        <p><strong>Caissier:</strong> <?= htmlspecialchars($invoiceData['admin_name'] ?? 'N/A') ?></p>
        <p><strong>Méthode de paiement:</strong> <?= htmlspecialchars($invoiceData['payment_method']) ?></p>
    </div>
    
    <table class="receipt-table">
        <thead>
            <tr>
                <th>Produit</th>
                <th>Qty</th>
                <th>Prix</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= htmlspecialchars($item['quantity']) ?></td>
                    <td><?= number_format($item['unit_price'], 0, ',', ' ') ?> FC</td>
                    <td><?= number_format($item['total_price'], 0, ',', ' ') ?> FC</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="receipt-totals">
        <div>
            <span>Sous-total:</span>
            <span><?= number_format($itemsTotal, 0, ',', ' ') ?> FC</span>
        </div>
        <div>
            <span>Remise:</span>
            <span><?= number_format($invoiceData['discount'], 0, ',', ' ') ?> FC</span>
        </div>
        <div>
            <span>Taxe (16%):</span>
            <span><?= number_format($invoiceData['tax'], 0, ',', ' ') ?> FC</span>
        </div>
        <div class="total">
            <span>TOTAL:</span>
            <span><?= number_format($invoiceData['total_amount'], 0, ',', ' ') ?> FC</span>
        </div>
    </div>
    
    <div class="barcode">
        <?= $barcodeText ?>
        <div class="barcode-text"><?= $barcodeNumber ?></div>
    </div>
    
    <div class="thank-you">
        Merci pour votre achat!<br>
        À bientôt dans notre Commerce POS
    </div>

    <div class="container no-print mt-4">
    <button class="btn btn-primary mb-2" id="printReceiptBtn">
        <i class="bi bi-printer"></i> Imprimer Facture
    </button>
    <a href="pos.php" class="btn btn-secondary mb-3">
        <i class="bi bi-arrow-left"></i> Retour au POS
    </a>
</div>
</div>



<script>
    document.getElementById('printReceiptBtn').addEventListener('click', function() {
        window.print();
    });
</script>

<?php 
// require_once 'includes/footer.php'; 
?>