<?php
session_start();
$pageTitle = "Gestion des Factures";
require_once 'includes/header.php';
require_once 'includes/functions.php';
// require_once 'includes/sidebar.php';
require_once 'config/database.php';

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Récupérer les factures
$invoices = [];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search = $_GET['search'] ?? '';
    $stmt = $conn->prepare("
        SELECT i.*, a.full_name as admin_name
        FROM invoices i
        JOIN admins a ON i.admin_id = a.id
        WHERE a.full_name LIKE :search OR i.created_at LIKE :search
    ");
    $stmt->bindValue(':search', "%$search%");
    $stmt->execute();
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// $query = "SELECT * FROM invoices";
// $stmt = $conn->query($query);
// $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="d-flex">
    <main class="container-fluid d-flex justify-content-center align-items-center">
        <div class="w-100 mt-5 px-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="mb-0">Gestion des Factures</h1>
                <a href="pos.php" class="btn btn-success">
                    <i class="bi bi-plus-circle me-1"></i> Retour
                </a>
            </div>

            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 fw-bold text-primary">Liste des Factures</h6>
                    <form method="GET" action="gestion_factures.php" class="d-flex">
                        <input type="text" class="form-control me-2" placeholder="Rechercher..." name="search" value="<?= htmlspecialchars($search ?? '') ?>">
                        <button class="btn btn-outline-secondary" type="submit">
                            <i class="bi bi-search"></i>
                        </button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered table-striped table-dark">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Gérant</th>
                                    <th>Total</th>
                                    <th>Remise</th>
                                    <th>Taxe</th>
                                    <th>Méthode de Paiement</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (!empty($invoices)): ?>
                                <?php foreach ($invoices as $invoice): ?>
                                    <tr>
                                        <td><?= $invoice['id'] ?></td>
                                        <td><?= htmlspecialchars($invoice['admin_id']) ?></td>
                                        <td><?= number_format($invoice['total_amount'], 2, ',', ' ') ?> FC</td>
                                        <td><?= number_format($invoice['discount'], 2, ',', ' ') ?> FC</td>
                                        <td><?= number_format($invoice['tax'], 2, ',', ' ') ?> FC</td>
                                        <td><?= htmlspecialchars($invoice['payment_method']) ?></td>
                                        <td><?= $invoice['created_at'] ?></td>
                                        <td>
                                            <a href="receipt.php?id=<?= $invoice['id'] ?>" class="btn btn-primary">Imprimer</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">Aucune facture trouvé</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php 
require_once 'includes/footer.php'; 
?>
