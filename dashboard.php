<?php
session_start();
$pageTitle = "Dashboard";
$activePage = "dashboard";

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/header.php';
require_once 'includes/sidebar.php';

require_once 'config/database.php';
require_once 'includes/functions.php';

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

// Initialiser les variables pour les statistiques
$salesToday = 0;
$profitToday = 0;
$expensesToday = 0;
$transactionsToday = 0;
$weeklySales = [];
$paymentMethods = [
    'cash' => 0,
    'card' => 0,
    'mobile_money' => 0,
];

switch ($method) {
    case 'GET':
        // Récupérer les statistiques du tableau de bord
        $today = date('Y-m-d');

        // Ventes d'aujourd'hui
        $stmt = $conn->prepare("SELECT SUM(unit_price * quantity) AS total_sales FROM sales WHERE DATE(sale_date) = :today");
        $stmt->execute([':today' => $today]);
        $salesToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_sales'] ?? 0;

        // Profits d'aujourd'hui
        $stmt = $conn->prepare("SELECT SUM(total_price) AS total_profit FROM sales WHERE DATE(sale_date) = :today");
        $stmt->execute([':today' => $today]);
        $profitToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_profit'] ?? 0;

        // Dépenses d'aujourd'hui
        $stmt = $conn->prepare("SELECT SUM(amount) AS total_expenses FROM expenses WHERE DATE(expense_date) = :today");
        $stmt->execute([':today' => $today]);
        $expensesToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_expenses'] ?? 0;

        // Transactions d'aujourd'hui
        $stmt = $conn->prepare("SELECT COUNT(*) AS total_transactions FROM sales WHERE DATE(sale_date) = :today");
        $stmt->execute([':today' => $today]);
        $transactionsToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_transactions'] ?? 0;

        // Récupérer les ventes hebdomadaires
        $stmt = $conn->prepare("SELECT DATE(sale_date) AS sale_date, SUM(total_price) AS total_sales FROM sales WHERE DATE(sale_date) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(sale_date)");
        $stmt->execute();
        $weeklySales = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les méthodes de paiement
        $stmt = $conn->query("SELECT payment_method, COUNT(*) AS count FROM sales GROUP BY payment_method");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (array_key_exists($row['payment_method'], $paymentMethods)) {
                $paymentMethods[$row['payment_method']] = $row['count'];
            }
        }

        // Récupérer les dernières ventes
        $stmt = $conn->prepare("
            SELECT s.id, p.name AS product_name, s.total_price, s.payment_method, s.quantity, a.full_name AS admin_id, s.sale_date FROM sales s 
            JOIN products p ON s.product_id = p.id 
            JOIN admins a ON s.admin_id = a.id
            ORDER BY s.sale_date DESC LIMIT 12
        ");
        $stmt->execute();
        $recentSales = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les produits populaires
        $stmt = $conn->prepare("SELECT p.name AS product_name, p.price, SUM(s.quantity) AS total_sales, p.quantity AS stock FROM products p LEFT JOIN sales s ON p.id = s.product_id GROUP BY p.id ORDER BY total_sales DESC LIMIT 5");
        $stmt->execute();
        $popularProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;

    default:
        http_response_code(405);
        echo json_encode(['message' => 'Méthode non autorisée']);
        exit;
}

// Affichage des données dans le tableau de bord
?>

<div class="d-flex">
    <main class="w-100">
        <div class="container-fluid">
            <!-- En-tête amélioré avec date et bouton d'actualisation -->
            <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
                <div>
                    <h1 class="h3 mb-0 text-primary"><i class="bi bi-speedometer2 me-2"></i> Tableau de Bord</h1>
                    <p class="mb-0 text-muted">Aperçu des performances en temps réel</p>
                </div>
                <div class="d-flex align-items-center">
                    <span class="badge bg-light text-dark me-2">
                        <i class="bi bi-calendar me-1"></i> <?= date('d/m/Y') ?>
                    </span>
                    <button class="btn btn-sm btn-outline-primary" id="refreshDashboard">
                        <i class="bi bi-arrow-clockwise"></i> Actualiser
                    </button>
                </div>
            </div>

            <!-- Cartes de statistiques améliorées -->
            <div class="row">
                <!-- Carte Ventes -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-start border-primary border-4 shadow h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-uppercase text-primary fw-bold mb-1">Ventes</h6>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0"><?= number_format($salesToday, 0, ',', ' ') ?> FC</h3>
                                        <span class="badge bg-primary-soft text-primary ms-2">Aujourd'hui</span>
                                    </div>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-cash-stack text-primary fs-3"></i>
                                </div>
                            </div>
                            <hr>
                            <div class="text-center">
                                <a href="sales.php" class="small text-primary">Voir détails <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Carte Profit -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-start border-success border-4 shadow h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-uppercase text-success fw-bold mb-1">Profit</h6>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0"><?= number_format($profitToday, 0, ',', ' ') ?> FC</h3>
                                        <span class="badge bg-success-soft text-success ms-2">Aujourd'hui</span>
                                    </div>
                                </div>
                                <div class="bg-success bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-graph-up text-success fs-3"></i>
                                </div>
                            </div>
                            <hr>
                            <div class="text-center">
                                <a href="reports.php" class="small text-success">Analyse détaillée <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Carte Dépenses -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-start border-warning border-4 shadow h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-uppercase text-warning fw-bold mb-1">Dépenses</h6>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0"><?= number_format($expensesToday, 0, ',', ' ') ?> FC</h3>
                                        <span class="badge bg-warning-soft text-warning ms-2">Aujourd'hui</span>
                                    </div>
                                </div>
                                <div class="bg-warning bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-wallet2 text-warning fs-3"></i>
                                </div>
                            </div>
                            <hr>
                            <div class="text-center">
                                <a href="expenses.php" class="small text-warning">Voir dépenses <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Carte Transactions -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-start border-info border-4 shadow h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-uppercase text-info fw-bold mb-1">Transactions</h6>
                                    <div class="d-flex align-items-center">
                                        <h3 class="mb-0"><?= $transactionsToday ?></h3>
                                        <span class="badge bg-info-soft text-info ms-2">Aujourd'hui</span>
                                    </div>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-receipt text-info fs-3"></i>
                                </div>
                            </div>
                            <hr>
                            <div class="text-center">
                                <a href="transactions.php" class="small text-info">Historique <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphiques améliorés -->
            <div class="row mb-4">
                <!-- Graphique des ventes -->
                <div class="col-lg-8 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold text-primary">
                                <i class="bi bi-calendar-week me-2"></i> Ventes des 7 derniers jours
                            </h6>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="salesChartDropdown" data-bs-toggle="dropdown">
                                    <i class="bi bi-filter"></i> Période
                                </button>
                                <ul class="dropdown-menu" aria-labelledby="salesChartDropdown">
                                    <li><a class="dropdown-item active" href="#" data-period="week">7 jours</a></li>
                                    <li><a class="dropdown-item" href="#" data-period="month">30 jours</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="chart-area" style="height: 300px;">
                                <canvas id="salesChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

<!-- Graphique des méthodes de paiement -->
<div class="col-lg-4 mb-4">
    <div class="card shadow h-100">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 fw-bold text-primary">
                <i class="bi bi-credit-card me-2"></i> Méthodes de Paiement
            </h6>
        </div>
        <div class="card-body d-flex flex-column">
            <div class="chart-pie pb-2 flex-grow-1">
                <canvas id="paymentMethodChart" height="250"></canvas>
            </div>
            <div class="mt-auto pt-3">
                <div class="row text-center small">
                    <div class="col-4">
                        <span class="d-block"><i class="bi bi-circle-fill text-primary"></i> Espèces</span>
                        <span class="fw-bold"><?= number_format($paymentMethods['cash'], 0, ',', ' ') ?> trans.</span>
                    </div>
                    <div class="col-4">
                        <span class="d-block"><i class="bi bi-circle-fill text-success"></i> Carte</span>
                        <span class="fw-bold"><?= number_format($paymentMethods['card'], 0, ',', ' ') ?> trans.</span>
                    </div>
                    <div class="col-4">
                        <span class="d-block"><i class="bi bi-circle-fill text-info"></i> Mobile</span>
                        <span class="fw-bold"><?= number_format($paymentMethods['mobile_money'], 0, ',', ' ') ?> trans.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

            <!-- Dernières ventes et produits populaires -->
            <div class="row">
                <!-- Dernières ventes -->
                <div class="col-lg-8 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold text-primary">
                                <i class="bi bi-clock-history me-2"></i> Dernières Transactions
                            </h6>
                            <a href="sales.php" class="btn btn-sm btn-outline-primary">
                                Voir tout <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Produit</th>
                                            <th>Montant</th>
                                            <th>Quantité</th>
                                            <th>Paiement</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if(!empty($recentSales)): ?>
                                            <?php foreach ($recentSales as $index => $sale): ?>
                                                <tr>
                                                    <td><?= $index + 1 ?></td>
                                                    <td><?= htmlspecialchars($sale['product_name']) ?></td>
                                                    <td class="fw-bold"><?= number_format($sale['total_price'], 0, ',', ' ') ?> FC</td>
                                                    <td><?= $sale['quantity'] ?></td>
                                                    <td>
                                                        <?php 
                                                        $badgeClass = [
                                                            'cash' => 'bg-primary',
                                                            'card' => 'bg-success',
                                                            'mobile_money' => 'bg-info'
                                                        ][$sale['payment_method']] ?? 'bg-secondary';
                                                        ?>
                                                        <span class="badge <?= $badgeClass ?>">
                                                            <?= ucfirst(str_replace('_', ' ', $sale['payment_method'])) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= date('d/m/y H:i', strtotime($sale['sale_date'])) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted">
                                                    <i class="bi bi-exclamation-circle me-2"></i> Aucune transaction récente
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Produits populaires -->
                <div class="col-lg-4 mb-4">
                    <div class="card shadow h-100">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 fw-bold text-primary">
                                <i class="bi bi-star-fill me-2"></i> Top Produits
                            </h6>
                            <a href="products.php" class="btn btn-sm btn-outline-primary">
                                Voir tout <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                        <div class="card-body">
                            <?php if(!empty($popularProducts)): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($popularProducts as $product): ?>
                                        <div class="list-group-item border-0 px-0 py-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <h6 class="mb-0"><?= htmlspecialchars($product['product_name']) ?></h6>
                                                <span class="badge bg-primary"><?= $product['total_sales'] ?> vendus</span>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center small">
                                                <span><?= number_format($product['price'], 0, ',', ' ') ?> FC</span>
                                                <span class="text-muted">Stock: <?= $product['stock'] ?></span>
                                            </div>
                                            <div class="progress mt-2" style="height: 16px;">
                                                <div class="progress-bar bg-<?= $product['stock'] > 30 ? 'success' : ($product['stock'] > 10 ? 'warning' : 'danger') ?>" 
                                                     role="progressbar" 
                                                     style="width: <?= $product['stock'] ?>%" 
                                                     aria-valuenow="<?= $product['stock'] ?>">
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-exclamation-circle display-6 mb-3"></i>
                                    <p class="mb-0">Aucun produit populaire à afficher</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php
require_once 'includes/footer.php';
?>

<!-- Inclure Chart.js avec plugin -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.0.0"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Formatage des données pour les graphiques
    const weeklySalesData = <?= json_encode($weeklySales) ?>;
    const paymentMethodsData = <?= json_encode($paymentMethods) ?>;

    // Graphique des ventes
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(salesCtx, {
        type: 'bar',
        data: {
            labels: weeklySalesData.map(sale => new Date(sale.sale_date).toLocaleDateString('fr-FR', { weekday: 'short' })),
            datasets: [{
                label: 'Ventes (FC)',
                data: weeklySalesData.map(sale => sale.total_sales),
                backgroundColor: 'rgba(78, 115, 223, 0.5)',
                borderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.parsed.y.toLocaleString('fr-FR') + ' FC';
                        }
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
        }
    });

  // Graphique des méthodes de paiement
const paymentCtx = document.getElementById('paymentMethodChart').getContext('2d');
const paymentChart = new Chart(paymentCtx, {
    type: 'doughnut',
    data: {
        labels: ['Espèces', 'Carte', 'Mobile Money'],
        datasets: [{
            data: [
                paymentMethodsData.cash,
                paymentMethodsData.card,
                paymentMethodsData.mobile_money
            ],
            backgroundColor: [
                'rgba(0, 123, 255, 0.8)',
                'rgba(40, 167, 69, 0.8)',
                'rgba(23, 162, 184, 0.8)'
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '70%',
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = Math.round((context.raw / total) * 100);
                        return `${context.label}: ${context.raw} transactions (${percentage}%)`;
                    }
                }
            },
            datalabels: {
                color: '#fff',
                formatter: (value) => {
                    return value > 0 ? value : '';
                }
            }
        }
    },
    plugins: [ChartDataLabels]
});

    // Actualisation du dashboard
    document.getElementById('refreshDashboard').addEventListener('click', function() {
        window.location.reload();
    });
});
</script>