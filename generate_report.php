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

// Récupération des paramètres
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Vérification du format des dates
if (!DateTime::createFromFormat('Y-m-d', $startDate) || !DateTime::createFromFormat('Y-m-d', $endDate)) {
    die('Format de date invalide.');
}

$db = new Database();
$conn = $db->getConnection();

try {
    // Récupérer les dépenses
    $expensesQuery = "
        SELECT e.id, e.amount, e.description, e.expense_date, e.category
        FROM expenses e
        WHERE DATE(e.expense_date) BETWEEN :start_date AND :end_date
        ORDER BY e.expense_date DESC
    ";
    
    $expensesStmt = $conn->prepare($expensesQuery);
    $expensesStmt->bindParam(':start_date', $startDate);
    $expensesStmt->bindParam(':end_date', $endDate);
    $expensesStmt->execute();
    $expenses = $expensesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les statistiques de vente
    $salesQuery = "
        SELECT 
            SUM(total_price) as total_sales,
            COUNT(*) as transaction_count,
            AVG(total_price) as average_sale
        FROM sales
        WHERE DATE(sale_date) BETWEEN :start_date AND :end_date
    ";
    
    $salesStmt = $conn->prepare($salesQuery);
    $salesStmt->bindParam(':start_date', $startDate);
    $salesStmt->bindParam(':end_date', $endDate);
    $salesStmt->execute();
    $salesData = $salesStmt->fetch(PDO::FETCH_ASSOC);

    // Calculer le profit net
    $totalExpenses = array_sum(array_column($expenses, 'amount'));
    $netProfit = ($salesData['total_sales'] ?? 0) - $totalExpenses;

    // Récupérer les produits les plus vendus
    $productsQuery = "
        SELECT 
            p.name,
            SUM(s.quantity) as total_quantity,
            SUM(s.total_price) as total_sales
        FROM sales s
        JOIN products p ON s.product_id = p.id
        WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
        GROUP BY p.name
        ORDER BY total_sales DESC
        LIMIT 5
    ";
    
    $productsStmt = $conn->prepare($productsQuery);
    $productsStmt->bindParam(':start_date', $startDate);
    $productsStmt->bindParam(':end_date', $endDate);
    $productsStmt->execute();
    $productsData = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Dépenses par catégorie
    $expensesCategoryQuery = "
        SELECT 
            a.full_name as admin_name,
            SUM(e.amount) as total_expenses
        FROM expenses e
        JOIN admins a ON e.admin_id = a.id
        WHERE DATE(e.expense_date) BETWEEN :start_date AND :end_date
        GROUP BY a.full_name
        ORDER BY total_expenses DESC
    ";
    
    $expensesCategoryStmt = $conn->prepare($expensesCategoryQuery);
    $expensesCategoryStmt->bindParam(':start_date', $startDate);
    $expensesCategoryStmt->bindParam(':end_date', $endDate);
    $expensesCategoryStmt->execute();
    $expensesCategoryData = $expensesCategoryStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Erreur: ' . $e->getMessage()]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Financier | POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border: none;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            border-radius: 10px 10px 0 0 !important;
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
        
        .summary-card {
            border-left: 5px solid;
            border-radius: 8px;
        }
        
        .summary-sales {
            border-left-color: var(--secondary-color);
        }
        
        .summary-expenses {
            border-left-color: var(--accent-color);
        }
        
        .summary-profit {
            border-left-color: var(--primary-color);
        }
        
        .chart-container {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .badge-sales {
            background-color: #d4edda;
            color: #155724;
        }
        
        .badge-expenses {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .badge-profit {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .category-badge {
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
            
            .header-container, .table-container, .chart-container {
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
                    <h1 class="page-title"><i class="bi bi-graph-up"></i> Rapport Financier</h1>
                    <p class="text-muted mb-0">Période du <?= date('d/m/Y', strtotime($startDate)) ?> au <?= date('d/m/Y', strtotime($endDate)) ?></p>
                    <p class="text-muted">Généré le <?= date('d/m/Y à H:i') ?></p>
                </div>
                <div class="d-flex gap-2 mt-2 mt-md-0">
                    <button onclick="window.print()" class="btn btn-primary no-print">
                        <i class="bi bi-printer"></i> Imprimer
                    </button>
                    <a href="" class="btn btn-warning no-print desabled">
                        <i class="bi bi-file-earmark-pdf"></i> Exporter PDF
                    </a>
                    <a href="reports.php" class="btn btn-success no-print">
                        <i class="bi bi-plus-circle"></i> Retour Rapports
                    </a>
                </div>
            </div>
        </div>

        <!-- Résumé financier -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card summary-card summary-sales h-100">
                    <div class="card-body">
                        <h5 class="card-title">Ventes Totales</h5>
                        <h2 class="mb-0"><?= number_format($salesData['total_sales'] ?? 0, 0, ',', ' ') ?> FC</h2>
                        <div class="mt-2">
                            <span class="badge badge-sales">
                                <?= $salesData['transaction_count'] ?? 0 ?> transactions
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card summary-card summary-expenses h-100">
                    <div class="card-body">
                        <h5 class="card-title">Dépenses Totales</h5>
                        <h2 class="mb-0"><?= number_format($totalExpenses, 0, ',', ' ') ?> FC</h2>
                        <div class="mt-2">
                            <span class="badge badge-expenses">
                                <?= count($expenses) ?> dépenses
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card summary-card summary-profit h-100">
                    <div class="card-body">
                        <h5 class="card-title">Profit Net</h5>
                        <h2 class="mb-0"><?= number_format($netProfit, 0, ',', ' ') ?> FC</h2>
                        <div class="mt-2">
                            <span class="badge badge-profit">
                                Marge: <?= $salesData['total_sales'] ? number_format(($netProfit / $salesData['total_sales']) * 100, 2) : '0' ?>%
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Graphiques -->
        <div class="row">
            <div class="col-lg-6">
                <div class="chart-container">
                    <h4><i class="bi bi-bar-chart"></i> Ventes vs Dépenses</h4>
                    <canvas id="salesExpensesChart"></canvas>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-container">
                    <h4><i class="bi bi-pie-chart"></i> Dépenses par Catégorie</h4>
                    <canvas id="expensesCategoryChart"></canvas>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="chart-container">
                    <h4><i class="bi bi-star"></i> Top 5 des Produits</h4>
                    <canvas id="topProductsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Détails des dépenses -->
        <div class="table-container">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-list-ul"></i> Détail des Dépenses
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Catégorie</th>
                                    <th>Montant</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($expenses): ?>
                                    <?php foreach ($expenses as $expense): ?>
                                        <tr>
                                            <td><?= date('d/m/Y', strtotime($expense['expense_date'])) ?></td>
                                            <td><?= htmlspecialchars($expense['description']) ?></td>
                                            <td>
                                                <span class="category-badge">
                                                    <?= htmlspecialchars($expense['category'] ?? 'Non catégorisé') ?>
                                                </span>
                                            </td>
                                            <td><strong><?= number_format($expense['amount'], 0, ',', ' ') ?> FC</strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            <i class="bi bi-exclamation-circle"></i> Aucune dépense enregistrée
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Produits les plus vendus -->
        <div class="table-container mt-4">
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-trophy"></i> Produits les Plus Vendus
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th>Quantité Vendue</th>
                                    <th>Chiffre d'Affaires</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($productsData as $product): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($product['name']) ?></td>
                                        <td><?= number_format($product['total_quantity'], 0, ',', ' ') ?></td>
                                        <td><strong><?= number_format($product['total_sales'], 0, ',', ' ') ?> FC</strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Graphique Ventes vs Dépenses
        const ctxSalesExpenses = document.getElementById('salesExpensesChart').getContext('2d');
        const salesExpensesChart = new Chart(ctxSalesExpenses, {
            type: 'bar',
            data: {
                labels: ['Ventes', 'Dépenses', 'Profit'],
                datasets: [{
                    label: 'Montant (FC)',
                    data: [
                        <?= $salesData['total_sales'] ?? 0 ?>,
                        <?= $totalExpenses ?>,
                        <?= $netProfit ?>
                    ],
                    backgroundColor: [
                        'rgba(40, 167, 69, 0.7)',
                        'rgba(220, 53, 69, 0.7)',
                        'rgba(13, 110, 253, 0.7)'
                    ],
                    borderColor: [
                        'rgba(40, 167, 69, 1)',
                        'rgba(220, 53, 69, 1)',
                        'rgba(13, 110, 253, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.raw.toLocaleString() + ' FC';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' FC';
                            }
                        }
                    }
                }
            }
        });

        // Graphique Dépenses par Catégorie
        const ctxExpensesCategory = document.getElementById('expensesCategoryChart').getContext('2d');
        const expensesCategoryChart = new Chart(ctxExpensesCategory, {
            type: 'doughnut',
            data: {
                labels: [<?php echo '"' . implode('","', array_column($expensesCategoryData, 'category_name')) . '"'; ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($expensesCategoryData, 'total_expenses')); ?>],
                    backgroundColor: [
                        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF',
                        '#FF9F40', '#8AC24A', '#607D8B', '#E91E63', '#9C27B0'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value.toLocaleString()} FC (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // Graphique Produits les Plus Vendus
        const ctxTopProducts = document.getElementById('topProductsChart').getContext('2d');
        const topProductsChart = new Chart(ctxTopProducts, {
            type: 'bar',
            data: {
                labels: [<?php echo '"' . implode('","', array_column($productsData, 'name')) . '"'; ?>],
                datasets: [{
                    label: 'Chiffre d\'Affaires (FC)',
                    data: [<?php echo implode(',', array_column($productsData, 'total_sales')); ?>],
                    backgroundColor: 'rgba(75, 192, 192, 0.7)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.raw.toLocaleString() + ' FC';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return value.toLocaleString() + ' FC';
                            }
                        }
                    }
                }
            }
        });

        // Script pour améliorer l'impression
        document.addEventListener('DOMContentLoaded', function() {
            window.onbeforeprint = function() {
                document.body.insertAdjacentHTML('afterbegin', 
                    `<div class="text-center mb-3">
                        <h4>Rapport Financier</h4>
                        <p>Période du <?= date('d/m/Y', strtotime($startDate)) ?> au <?= date('d/m/Y', strtotime($endDate)) ?></p>
                        <p>Généré le <?= date('d/m/Y à H:i') ?></p>
                    </div>`);
            };
            
            window.onafterprint = function() {
                const printHeader = document.querySelector('body > div:first-child');
                if (printHeader) printHeader.remove();
            };
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>