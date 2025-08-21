<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/header.php';

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Récupérer les produits
$db = new Database();
$conn = $db->getConnection();

$query = "
    SELECT p.*, c.name as category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    ORDER BY p.name ASC";
$stmt = $conn->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculer le total des produits et la valeur totale du stock
$totalProducts = count($products);
$totalStockValue = array_reduce($products, function($carry, $product) {
    return $carry + ($product['price'] * $product['quantity']);
}, 0);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaire des Produits | POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --accent-color: #e74a3b;
            --light-bg: #f8f9fc;
        }
        
        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .header-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .page-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 0;
        }
        
        .table-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .table thead {
            background-color: var(--primary-color);
            color: white;
        }
        
        .table th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        .stock-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .stock-high {
            background-color: #d4edda;
            color: #155724;
        }
        
        .stock-medium {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .stock-low {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .total-card {
            background-color: var(--primary-color);
            color: white;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }
        
        .total-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .total-amount {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .product-category {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            background-color: #e9ecef;
        }
        
        @media print {
            body {
                background-color: white;
                font-size: 12px;
            }
            
            .no-print {
                display: none !important;
            }
            
            .header-container, .table-container {
                box-shadow: none;
                border-radius: 0;
                padding: 0;
            }
            
            .table thead {
                background-color: var(--primary-color) !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="header-container">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="page-title"><i class="bi bi-box-seam"></i> Inventaire des Produits</h1>
                    <p class="text-muted mb-0">Généré le <?= date('d/m/Y à H:i') ?></p>
                </div>
                <div class="d-flex gap-2 mt-2 mt-md-0">
                    <button onclick="window.print()" class="btn btn-primary no-print">
                        <i class="bi bi-printer"></i> Imprimer
                    </button>
                    <a href="pdf_product.php" class="btn btn-warning no-print">
                        <i class="bi bi-file-earmark-pdf"></i> Exporter PDF
                    </a>
                    <a href="products.php" class="btn btn-success no-print">
                        <i class="bi bi-plus-circle"></i> Retour Produits
                    </a>
                </div>
            </div>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nom</th>
                            <th>Description</th>
                            <th>Prix Unitaire</th>
                            <th>Catégorie</th>
                            <th>Code Barre</th>
                            <th>Quantité</th>
                            <th>Valeur Stock</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($products): ?>
                            <?php foreach ($products as $product): 
                                $stockValue = $product['price'] * $product['quantity'];
                                $stockStatus = '';
                                if ($product['quantity'] > 20) {
                                    $stockStatus = 'high';
                                } elseif ($product['quantity'] > 5) {
                                    $stockStatus = 'medium';
                                } else {
                                    $stockStatus = 'low';
                                }
                            ?>
                                <tr>
                                    <td><?= htmlspecialchars($product['id']) ?></td>
                                    <td><strong><?= htmlspecialchars($product['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($product['description']) ?></td>
                                    <td><?= number_format($product['price'], 0, ',', ' ') ?> FC</td>
                                    <td>
                                        <span class="product-category">
                                            <?= htmlspecialchars($product['category_name']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($product['barcode']) ?></td>
                                    <td><?= number_format($product['quantity'], 0, ',', ' ') ?></td>
                                    <td><strong><?= number_format($stockValue, 0, ',', ' ') ?> FC</strong></td>
                                    <td>
                                        <span class="stock-status stock-<?= $stockStatus ?>">
                                            <?= $stockStatus === 'high' ? 'Disponible' : ($stockStatus === 'medium' ? 'Stock moyen' : 'Stock faible') ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">
                                    <i class="bi bi-exclamation-circle"></i> Aucun produit enregistré
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($products): ?>
                <div class="total-card">
                    <div class="row">
                        <div class="col-md-4">
                            <span class="total-label">Nombre total de produits</span>
                            <h3 class="total-amount mb-0"><?= $totalProducts ?></h3>
                        </div>
                        <div class="col-md-4">
                            <span class="total-label">Valeur totale du stock</span>
                            <h3 class="total-amount mb-0"><?= number_format($totalStockValue, 0, ',', ' ') ?> FC</h3>
                        </div>
                        <div class="col-md-4 d-flex align-items-center justify-content-end">
                            <span class="badge bg-light text-dark fs-6">
                                <?= $totalProducts ?> <?= $totalProducts > 1 ? 'produits' : 'produit' ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script pour améliorer l'impression
        document.addEventListener('DOMContentLoaded', function() {
            // Ajouter un message avant l'impression
            window.onbeforeprint = function() {
                document.body.insertAdjacentHTML('afterbegin', 
                    '<div class="text-center mb-3"><h4>Inventaire des Produits</h4><p>Généré le <?= date("d/m/Y à H:i") ?></p></div>');
            };
            
            // Nettoyer après l'impression
            window.onafterprint = function() {
                const printHeader = document.querySelector('body > div:first-child');
                if (printHeader) printHeader.remove();
            };
        });
    </script>
</body>
</html>