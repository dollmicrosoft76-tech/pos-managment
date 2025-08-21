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

// Récupérer les dépenses
$db = new Database();
$conn = $db->getConnection();

$query = "
    SELECT e.*, a.username as admin_name, r.name as region_name
    FROM expenses e
    JOIN admins a ON e.admin_id = a.id
    JOIN regions r ON e.region_id = r.id
    ORDER BY e.expense_date DESC";
$stmt = $conn->prepare($query);
$stmt->execute();
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculer le total général
$totalExpenses = array_reduce($expenses, function($carry, $expense) {
    return $carry + $expense['amount'];
}, 0);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport des Dépenses | POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --accent-color: #e74c3c;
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
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-rejected {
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
        
        .expense-category {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            background-color: #e9ecef;
        }
        
        .category-office {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .category-transport {
            background-color: #e2e3e5;
            color: #383d41;
        }
        
        .category-supplies {
            background-color: #d1ecf1;
            color: #0c5460;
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
                    <h1 class="page-title"><i class="bi bi-currency-exchange"></i> Rapport des Dépenses</h1>
                    <p class="text-muted mb-0">Généré le <?= date('d/m/Y à H:i') ?></p>
                </div>
                <div class="d-flex gap-2 mt-2 mt-md-0">
                    <button onclick="window.print()" class="btn btn-primary no-print">
                        <i class="bi bi-printer"></i> Imprimer
                    </button>
                    <a href="pdf_expense.php" class="btn btn-warning no-print">
                        <i class="bi bi-file-earmark-pdf"></i> Exporter PDF
                    </a>
                    <a href="expenses.php" class="btn btn-success no-print">
                        <i class="bi bi-plus-circle"></i> Retour Dépenses
                    </a>
                </div>
            </div>
        </div>

        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Montant</th>
                            <th>Catégorie</th>
                            <th>Agent</th>
                            <th>Région</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($expenses): ?>
                            <?php foreach ($expenses as $expense): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($expense['expense_date'])) ?></td>
                                    <td><?= htmlspecialchars($expense['description']) ?></td>
                                    <td><strong><?= number_format($expense['amount'], 0, ',', ' ') ?> FC</strong></td>
                                    <td>
                                        <span class="expense-category category-<?= strtolower(str_replace(' ', '-', $expense['category'] ?? 'other')) ?>">
                                            <?= $expense['category'] ?? 'Autre' ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($expense['admin_name']) ?></td>
                                    <td><?= htmlspecialchars($expense['region_name']) ?></td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($expense['status']) ?>">
                                            <?= $expense['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="bi bi-exclamation-circle"></i> Aucune dépense enregistrée
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if ($expenses): ?>
                <div class="total-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="total-label">Total des dépenses</span>
                            <h3 class="total-amount mb-0"><?= number_format($totalExpenses, 0, ',', ' ') ?> FC</h3>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark fs-6">
                                <?= count($expenses) ?> <?= count($expenses) > 1 ? 'dépenses' : 'dépense' ?>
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
                    '<div class="text-center mb-3"><h4>Rapport des Dépenses</h4><p>Généré le <?= date("d/m/Y à H:i") ?></p></div>');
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