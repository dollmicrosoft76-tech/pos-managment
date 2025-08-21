<?php
session_start();
// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    // Redirige vers la page de connexion si l'utilisateur n'est pas connecté
    header("Location: login.php");
    exit();
}

$pageTitle = "Gestion des Dépenses";
$activePage = "expenses";
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = new Database();
$conn = $db->getConnection();

// Récupérer les dépenses
$expenses = [];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search = $_GET['search'] ?? '';
    $stmt = $conn->prepare("
        SELECT e.*, a.full_name as admin_name, b.name as region_name
        FROM expenses e
        JOIN admins a ON e.admin_id = a.id
        JOIN regions b ON e.region_id = b.id
        WHERE a.username LIKE :search OR e.description LIKE :search
        ORDER BY e.expense_date DESC
    ");
    $stmt->bindValue(':search', "%$search%");
    $stmt->execute();
    $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Enregistrer une nouvelle dépense
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;

    // Vérifier que les champs requis sont remplis
    if (isset($data['amount'], $data['description'], $data['category'], $data['region_id'], $data['status'])) {
        $stmt = $conn->prepare("
            INSERT INTO expenses (amount, description, category, admin_id, region_id, status) 
            VALUES (:amount, :description, :category, :admin_id, :region_id, :status)
        ");

        // Exécuter la requête avec les données fournies
        if ($stmt->execute([
            ':amount' => $data['amount'],
            ':description' => $data['description'],
            ':category' => $data['category'],
            ':admin_id' => $_SESSION['user']['id'], // Utiliser l'ID de l'admin connecté
            ':region_id' => $data['region_id'],
            ':status' => $data['status']
        ])) {
            $successMessage = 'Dépense créée avec succès';
        } else {
            $errorMessage = 'Erreur lors de la création de la dépense';
        }
    } else {
        $errorMessage = 'Tous les champs sont requis.';
    }
}

/// Traitemen du formulaire GET pour supprimer une depense
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Vérifier si le produit est utilisé dans les ventes
    $stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($stmt->execute()) {
      $successMessage = 'Depense supprimer avec succès';
    } else {
      $errorMessage = 'Erreur lors de la suppression de la depense';
    }
}


// Calculer les totaux
$totalExpenses = 0;
$monthlyExpenses = 0;
$validatedExpensesCount = 0;
$totalExpensesCount = count($expenses);

// Calculer le total des dépenses
foreach ($expenses as $expense) {
    $totalExpenses += $expense['amount'];
    
    // Vérifier si la dépense est validée
    if ($expense['status'] === 'validated') {
        $validatedExpensesCount++;
    }
}

// Calculer les dépenses du mois en cours
$currentMonth = date('m');
$currentYear = date('Y');
foreach ($expenses as $expense) {
    if (date('m', strtotime($expense['expense_date'])) == $currentMonth && date('Y', strtotime($expense['expense_date'])) == $currentYear) {
        $monthlyExpenses += $expense['amount'];
    }
}

// Calculer la moyenne quotidienne
$averageDailyExpenses = $totalExpensesCount > 0 ? $totalExpenses / max(count($expenses), 1) : 0;

// Pourcentage des dépenses validées
$validatedExpenses = $totalExpensesCount > 0 ? ($validatedExpensesCount / $totalExpensesCount) * 100 : 0;

?>

<div class="container-fluid">
    <!-- Header avec boutons d'action -->
    <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
        <div>
            <h1 class="h3 mb-0 text-primary"><i class="bi bi-cash-stack me-2"></i>Gestion des Dépenses</h1>
            <p class="mb-0 text-muted">Suivi et gestion des dépenses opérationnelles</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-primary" id="refreshDashboard">
                <i class="bi bi-arrow-clockwise me-1"></i> Actualiser
            </button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                <i class="bi bi-plus-circle me-1"></i> Nouvelle Dépense
            </button>
        </div>
    </div>

    <!-- Notifications -->
    <?php if (isset($successMessage)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i><?= $successMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <!-- Cartes de statistiques -->
    <div class="row mb-4 g-4">
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Dépenses Totales</h6>
                            <h3 class="mb-0 text-danger" id="totalExpenses"><?= number_format($totalExpenses, 0, ',', ' ') ?> FC</h3>
                            <small class="text-muted">Depuis le début</small>
                        </div>
                        <div class="bg-danger bg-opacity-10 p-3 rounded">
                            <i class="bi bi-wallet2 text-danger fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Dépenses Ce Mois</h6>
                            <h3 class="mb-0 text-warning" id="monthlyExpenses"><?= number_format($monthlyExpenses, 0, ',', ' ') ?> FC</h3>
                            <small class="text-muted">Mois en cours</small>
                        </div>
                        <div class="bg-warning bg-opacity-10 p-3 rounded">
                            <i class="bi bi-calendar-month text-warning fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Moyenne/Jour</h6>
                            <h3 class="mb-0 text-info" id="averageDailyExpenses"><?= number_format($averageDailyExpenses, 0, ',', ' ') ?> FC</h3>
                            <small class="text-muted">Sur 30 jours</small>
                        </div>
                        <div class="bg-info bg-opacity-10 p-3 rounded">
                            <i class="bi bi-graph-up text-info fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Dépenses Validées</h6>
                            <h3 class="mb-0 text-success" id="validatedExpenses"><?= number_format($validatedExpenses, 2) ?>%</h3>
                            <small class="text-muted">Taux de validation</small>
                        </div>
                        <div class="bg-success bg-opacity-10 p-3 rounded">
                            <i class="bi bi-check-circle text-success fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Carte principale avec tableau -->
    <div class="card border-0 shadow mb-4">
        <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Liste des Dépenses</h6>
            <div class="d-flex">
                <form method="GET" action="expenses.php" class="d-flex me-2">
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Rechercher..." name="search" value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-light" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </form>
                <a class="btn btn-warning" href="generate_expense.php">
                    <i class="bi bi-download me-1"></i> Exporter
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Numéro</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Montant</th>
                            <th>Agent</th>
                            <th>Région</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="expensesBody">
                        <?php if (!empty($expenses)): ?>
                            <?php foreach ($expenses as $expense): ?>
                                <tr>
                                    <td class="fw-bold">#<?= htmlspecialchars($expense['id']) ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($expense['expense_date'])) ?></td>
                                    <td><?= htmlspecialchars($expense['description']) ?></td>
                                    <td class="fw-bold"><?= number_format($expense['amount'], 0, ',', ' ') ?> FC</td>
                                    <td><?= htmlspecialchars($expense['admin_name']) ?></td>
                                    <td>
                                        <span class="badge bg-info"><?= htmlspecialchars($expense['region_id']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $expense['status'] === 'validated' ? 'success' : 'warning' ?>">
                                            <?= $expense['status'] === 'validated' ? 'Validé' : 'En attente' ?>
                                        </span>
                                    </td>
                                    <td>
                                       <div class="d-flex gap-2">
                                        <?php if ($expense['status'] === 'pending'): ?>
                                            <button class="btn btn-sm btn-outline-success me-1 approve-expense" data-id="<?= $expense['id'] ?>" data-bs-toggle="tooltip" title="Valider">
                                                <i class="bi bi-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip" title="Détails">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        
                      <?php if ($_SESSION['user']['is_super_admin'] == 1): ?>
                         <a href="expenses.php?delete=<?= $expense['id'] ?>" class="btn btn-sm btn-outline-danger" title="Supprimer" onclick="return confirm('Voulez-vous vraiment supprimer cette depense ?');">
                                                                    <i class="bi bi-trash"></i>
                                            </a>
                       <?php endif; ?>
                                            <div/>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-4">
                                    <div class="d-flex flex-column align-items-center">
                                        <i class="bi bi-cash-coin display-4 text-muted mb-3"></i>
                                        <h5 class="text-muted">Aucune dépense trouvée</h5>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ajout Dépense -->
<div class="modal fade" id="addExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Nouvelle Dépense</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="expenseForm" method="POST" action="expenses.php">
                    <input type="hidden" name="admin_id" value="<?= $agent['id']; ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="expenseAmount" class="form-label fw-bold">Montant</label>
                            <div class="input-group">
                                <span class="input-group-text">FC</span>
                                <input type="number" class="form-control" name="amount" id="expenseAmount" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="expenseCategory" class="form-label fw-bold">Catégorie</label>
                            <select class="form-select" name="category" id="expenseCategory" required>
                                <option value="supplies">Fournitures</option>
                                <option value="transport">Transport</option>
                                <option value="salaries">Salaires</option>
                                <option value="rent">Loyer</option>
                                <option value="other">Autre</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="expenseDescription" class="form-label fw-bold">Description</label>
                            <textarea class="form-control" name="description" id="expenseDescription" rows="3" required></textarea>
                        </div>

                        <div class="col-md-6">
                            <label for="agentRegion" class="form-label fw-bold">Région</label>
                            <select class="form-select" id="agentRegion" name="region_id" required>
                                <option value="">Sélectionner une région</option>
                                <?php
                                // Charger les régions depuis la base de données
                                $regionStmt = $conn->prepare("SELECT * FROM regions");
                                $regionStmt->execute();
                                $regions = $regionStmt->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($regions as $region): ?>
                                    <option value="<?= $region['id']; ?>"><?= htmlspecialchars($region['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="expensePaymentMethod" class="form-label fw-bold">Statut</label>
                            <select class="form-select" name="status" id="expensePaymentMethod" required>
                                <option value="validated">Validée</option>
                                <option value="pending">En attente</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="modal-footer mt-4">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>

<script>
    // Initialiser les tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Actualisation du dashboard
    document.getElementById('refreshDashboard').addEventListener('click', function() {
        window.location.reload();
    });

    // Gestion de la validation des dépenses
    document.querySelectorAll('.approve-expense').forEach(button => {
        button.addEventListener('click', function() {
            const expenseId = this.getAttribute('data-id');
            // Ajouter ici la logique de validation AJAX
        });
    });
</script>