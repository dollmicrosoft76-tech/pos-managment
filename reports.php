<?php
session_start();
$pageTitle = "Rapports & Bilans";
$activePage = "reports";

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'config/database.php';
require_once 'includes/functions.php';



// Connexion à la base de données
$db = new Database();
$conn = $db->getConnection();

// Récupération des paramètres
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
    
    // Dépenses par catégorie
    $expensesCategoryQuery = "
        SELECT a.username,
            SUM(e.amount) as total_expenses
            FROM expenses e
            JOIN admins a ON e.admin_id = a.id
            WHERE DATE(e.expense_date) BETWEEN :start_date AND :end_date
    ";
    
    if ($regionId) {
        $expensesCategoryQuery .= " AND e.region_id = :region_id";
    }
    
    $expensesCategoryQuery .= " GROUP BY a.username ORDER BY total_expenses DESC";
    
    $expensesCategoryStmt = $conn->prepare($expensesCategoryQuery);
    $expensesCategoryStmt->bindParam(':start_date', $startDate);
    $expensesCategoryStmt->bindParam(':end_date', $endDate);
    
    if ($regionId) {
        $expensesCategoryStmt->bindParam(':region_id', $regionId);
    }
    
    $expensesCategoryStmt->execute();
    $expensesCategoryData = $expensesCategoryStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Préparer la réponse
    $netProfit = ($salesData['total_sales'] ?? 0) - ($expensesData['total_expenses'] ?? 0);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Erreur: ' . $e->getMessage()]);
    exit;
}

?>

<div class="d-flex">
<main class="w-100">
    <div class="container-fluid ">
        <!-- En-tête amélioré -->
        <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
            <div>
                <h1 class="h3 mb-0 text-primary"><i class="bi bi-graph-up me-2"></i> Rapports & Bilans</h1>
                <p class="mb-0 text-muted">Analyse des performances financières</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" id="refreshDashboard">
                    <i class="bi bi-arrow-clockwise"></i> Actualiser
                </button>
                <a href="generate_report.php?<?= http_build_query($_GET) ?>" class="btn btn-warning">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Exporter PDF
                </a>
            </div>
        </div>

        <!-- Section Ventes vs Dépenses -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <div class="card border-0 shadow mb-4">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-primary">
                            <i class="bi bi-arrow-up-down me-2"></i> Ventes vs Dépenses
                        </h6>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="chartTypeDropdown" data-bs-toggle="dropdown">
                                <i class="bi bi-bar-chart"></i> Type de graphique
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="chartTypeDropdown">
                                <li><a class="dropdown-item active" href="#" data-chart-type="bar">Barres</a></li>
                                <li><a class="dropdown-item" href="#" data-chart-type="line">Lignes</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="card border-success border-2 mb-3">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-success">Total des Ventes</h6>
                                        <h3 class="mb-0 fw-bold"><?= number_format($salesData['total_sales'] ?? 0, 0, ',', ' ') ?> FC</h3>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card border-danger border-2 mb-3">
                                    <div class="card-body text-center">
                                        <h6 class="card-title text-danger">Total des Dépenses</h6>
                                        <h3 class="mb-0 fw-bold"><?= number_format($expensesData['total_expenses'] ?? 0, 0, ',', ' ') ?> FC</h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="chart-area" style="height: 300px;">
                            <canvas id="salesExpensesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Résumé Financier -->
            <div class="col-lg-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-header bg-white py-3">
                        <h6 class="m-0 fw-bold text-primary">
                            <i class="bi bi-calculator me-2"></i> Résumé Financier
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="financial-summary">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Bilan</h5>
                                <span class="badge bg-primary">
                                    <?= 
                                        isset($_GET['start_date']) ? 
                                        date('d/m/Y', strtotime($_GET['start_date'])).' - '.date('d/m/Y', strtotime($_GET['end_date'])) : 
                                        date('F Y') 
                                    ?>
                                </span>
                            </div>
                            
                            <div class="list-group list-group-flush">
                                <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0 py-2">
                                    <span>Ventes Totales:</span>
                                    <span class="fw-bold text-success"><?= number_format($salesData['total_sales'] ?? 0, 0, ',', ' ') ?> FC</span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0 py-2">
                                    <span>Dépenses Totales:</span>
                                    <span class="fw-bold text-danger"><?= number_format($expensesData['total_expenses'] ?? 0, 0, ',', ' ') ?> FC</span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0 py-2">
                                    <span>Taxes (18%):</span>
                                    <span class="fw-bold"><?= number_format(($expensesData['total_expenses'] ?? 0) * 0.18, 0, ',', ' ') ?> FC</span>
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center border-0 px-0 py-2 bg-light rounded mt-2">
                                    <span class="fw-bold">Profit Net:</span>
                                    <span class="fw-bold fs-5 text-white bg-success rounded px-2 py-1">
                                        <?= number_format($netProfit, 0, ',', ' ') ?> FC
                                    </span>
                                </div>
                            </div>
                            
                            <div class="mt-4">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>Marge bénéficiaire:</span>
                                    <span class="fw-bold">
                                        <?= 
                                            $salesData['total_sales'] > 0 ? 
                                            round(($netProfit / $salesData['total_sales']) * 100, 2) : 0 
                                        ?>%
                                    </span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" 
                                         role="progressbar" 
                                         style="width: <?= $salesData['total_sales'] > 0 ? round(($netProfit / $salesData['total_sales']) * 100, 2) : 0 ?>%" 
                                         aria-valuenow="<?= $salesData['total_sales'] > 0 ? round(($netProfit / $salesData['total_sales']) * 100, 2) : 0 ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="100">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Produits et Dépenses -->
        <div class="row">
            <!-- Top Produits -->
            <div class="col-lg-6 mb-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-primary">
                            <i class="bi bi-trophy me-2"></i> Top 5 Produits
                        </h6>
                        <span class="badge bg-primary">
                            <?= number_format(array_sum(array_column($productsData, 'total_sales')), 0, ',', ' ') ?> FC
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-5">
                                <div class="chart-pie">
                                    <canvas id="topProductsChart" height="200"></canvas>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Produit</th>
                                                <th class="text-end">Ventes</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($productsData as $product): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-primary me-2"><?= $product['rank'] ?? '' ?></span>
                                                        <?= htmlspecialchars($product['name']) ?>
                                                    </div>
                                                </td>
                                                <td class="text-end fw-bold text-success">
                                                    <?= number_format($product['total_sales'], 0, ',', ' ') ?> FC
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Dépenses par Gérant -->
            <div class="col-lg-6 mb-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold text-primary">
                            <i class="bi bi-people me-2"></i> Dépenses par Gérant
                        </h6>
                        <span class="badge bg-danger">
                            <?= number_format(array_sum(array_column($expensesCategoryData, 'total_expenses')), 0, ',', ' ') ?> FC
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-5">
                                <div class="chart-pie">
                                    <canvas id="expensesCategoryChart" height="200"></canvas>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Gérant</th>
                                                <th class="text-end">Dépenses</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($expensesCategoryData as $category): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-danger me-2"><?= $category['rank'] ?? '' ?></span>
                                                        <?= htmlspecialchars($category['username']) ?>
                                                    </div>
                                                </td>
                                                <td class="text-end fw-bold text-danger">
                                                    <?= number_format($category['total_expenses'], 0, ',', ' ') ?> FC
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</div>

<!-- Modal Période Personnalisée -->
<div class="modal fade" id="customReportDateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Période Personnalisée</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="GET" action="reports.php">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="reportStartDate" class="form-label">Date de Début</label>
                            <input type="date" class="form-control" id="reportStartDate" name="start_date" 
                                   value="<?= htmlspecialchars($_GET['start_date'] ?? date('Y-m-01')) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="reportEndDate" class="form-label">Date de Fin</label>
                            <input type="date" class="form-control" id="reportEndDate" name="end_date" 
                                   value="<?= htmlspecialchars($_GET['end_date'] ?? date('Y-m-t')) ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Générer Rapport</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Inclure Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Graphique Ventes vs Dépenses
    const salesExpensesCtx = document.getElementById('salesExpensesChart').getContext('2d');
    const salesExpensesChart = new Chart(salesExpensesCtx, {
        type: 'bar',
        data: {
            labels: ['Ventes', 'Dépenses', 'Profit'],
            datasets: [{
                label: 'Montant (FC)',
                data: [
                    <?= $salesData['total_sales'] ?? 0 ?>,
                    <?= $expensesData['total_expenses'] ?? 0 ?>,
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
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': ' + context.raw.toLocaleString('fr-FR') + ' FC';
                        }
                    }
                },
                datalabels: {
                    color: '#fff',
                    formatter: function(value) {
                        return value.toLocaleString('fr-FR') + ' FC';
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString('fr-FR') + ' FC';
                        }
                    }
                }
            }
        },
        plugins: [ChartDataLabels]
    });

    // Graphique Top Produits
    const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
    const topProductsChart = new Chart(topProductsCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($productsData, 'name')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($productsData, 'total_sales')) ?>,
                backgroundColor: [
                    '#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((context.raw / total) * 100);
                            return `${context.label}: ${context.raw.toLocaleString('fr-FR')} FC (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '70%'
        }
    });

    // Graphique Dépenses par Gérant
    const expensesCategoryCtx = document.getElementById('expensesCategoryChart').getContext('2d');
    const expensesCategoryChart = new Chart(expensesCategoryCtx, {
        type: 'pie',
        data: {
            labels: <?= json_encode(array_column($expensesCategoryData, 'username')) ?>,
            datasets: [{
                data: <?= json_encode(array_column($expensesCategoryData, 'total_expenses')) ?>,
                backgroundColor: [
                    '#e74a3b', '#f6c23e', '#36b9cc', '#1cc88a', '#4e73df'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = Math.round((context.raw / total) * 100);
                            return `${context.label}: ${context.raw.toLocaleString('fr-FR')} FC (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });

    // Changer le type de graphique Ventes vs Dépenses
    document.querySelectorAll('[data-chart-type]').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            salesExpensesChart.config.type = this.getAttribute('data-chart-type');
            salesExpensesChart.update();
            document.querySelectorAll('[data-chart-type]').forEach(i => i.classList.toggle('active', i === this));
        });
    });

    // Actualisation du dashboard
    document.getElementById('refreshDashboard').addEventListener('click', function() {
        window.location.reload();
    });
});
</script>