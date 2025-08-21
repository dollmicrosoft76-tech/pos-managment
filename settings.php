<?php
session_start();
$pageTitle = "Paramètres";
$activePage = "settings";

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

$method = $_SERVER['REQUEST_METHOD'];
$message = '';

// Initialiser les variables
$regions = [];
$invoices = [];
$currentInvoice = null;

// Récupérer les paramètres
if ($method === 'GET') {
    // Récupérer les régions
    $stmt = $conn->query("SELECT * FROM regions");
    $regions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les factures
    $stmt = $conn->query("
    SELECT i.*, a.full_name as admin_name
    FROM invoices i
    JOIN admins a ON i.admin_id = a.id
    ORDER BY i.created_at DESC");
    $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ajouter une nouvelle région
if ($method === 'POST' && isset($_POST['add_region'])) {
    $regionName = $_POST['region_name'];
    $regionLocation = $_POST['region_location'];

    try {
        $stmt = $conn->prepare("INSERT INTO regions (name, location) VALUES (:name, :location)");
        $stmt->execute([':name' => $regionName, ':location' => $regionLocation]);
        $message = 'Région ajoutée avec succès.';
    } catch (Exception $e) {
        $message = 'Erreur: ' . $e->getMessage();
    }
}

// Supprimer une région
if ($method === 'POST' && isset($_POST['delete_region'])) {
    $regionId = $_POST['region_id'];

    try {
        $stmt = $conn->prepare("DELETE FROM regions WHERE id = :id");
        $stmt->execute([':id' => $regionId]);
        $message = 'Région supprimée avec succès.';
    } catch (Exception $e) {
        $message = 'Erreur: ' . $e->getMessage();
    }
}

// Afficher une facture dans le modal
// if ($method === 'POST' && isset($_POST['view_invoice'])) {
//     $invoiceId = $_POST['invoice_id'];
//     $stmt = $conn->prepare("SELECT * FROM invoices WHERE id = :id");
//     $stmt->execute([':id' => $invoiceId]);
//     $currentInvoice = $stmt->fetch(PDO::FETCH_ASSOC);
// }
?>

<div class="d-flex">
<main class="w-100">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
            <div>
                <h1 class="h3 mb-0 text-primary"><i class="bi bi-gear-fill me-2"></i>Paramètres du Système</h1>
                <p class="mb-0 text-muted">Configurez les préférences de votre application</p>
            </div>
        </div>

        <!-- Notification Alert -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Carte Ajouter Région -->
            <div class="col-lg-4">
                <div class="card border-0 shadow h-100">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="m-0 fw-bold"><i class="bi bi-map me-2"></i>Ajouter Région</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="regionName" class="form-label fw-bold">Nom de la Région</label>
                                <input type="text" class="form-control" id="regionName" name="region_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="regionLocation" class="form-label fw-bold">Localisation</label>
                                <input type="text" class="form-control" id="regionLocation" name="region_location" required>
                            </div>
                            <button type="submit" name="add_region" class="btn btn-primary w-100 py-2">
                                <i class="bi bi-save me-1"></i> Ajouter Région
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Carte Liste des Régions -->
            <div class="col-lg-8">
                <div class="card border-0 shadow h-100">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="m-0 fw-bold"><i class="bi bi-list-check me-2"></i>Liste des Régions</h6>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nom</th>
                                    <th>Localisation</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($regions as $region): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($region['id']) ?></td>
                                        <td><?= htmlspecialchars($region['name']) ?></td>
                                        <td><?= htmlspecialchars($region['location']) ?></td>
                                        <td>
                                            <form method="POST" action="" style="display:inline;">
                                                <input type="hidden" name="region_id" value="<?= htmlspecialchars($region['id']) ?>">
                                                <button type="submit" name="delete_region" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette région ?');">
                                                    <i class="bi bi-trash me-1"></i> Supprimer
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Carte Liste des Factures -->
        <div class="row g-4 mt-4">
            <div class="col-12">
                <div class="card border-0 shadow h-100">
                    <div class="card-header bg-primary text-white py-3">
                        <h6 class="m-0 fw-bold"><i class="bi bi-file-earmark-text me-2"></i>Liste des Factures</h6>
                    </div>
                    <div class="card-body">
                      <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>ID Fact</th>
                                    <th>Date Facture</th>
                                    <th>Gérant</th>
                                    <th>Montant Payé (FC)</th>
                                    <th>Tax (TVA)</th>
                                    <th>Méthode de Payement</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoices as $invoice): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($invoice['id']) ?></td>
                                        <td><?= htmlspecialchars($invoice['created_at']) ?></td>
                                        <td><?= htmlspecialchars($invoice['admin_id']) ?></td>
                                        <td><?= number_format($invoice['total_amount'], 0, ',', ' ') ?> FC</td>
                                        <td><?= htmlspecialchars($invoice['tax']) ?></td>
                                        <td><span class="badge bg-<?= $invoice['payment_method'] === 'cash' ? 'success' : ($invoice['payment_method'] === 'card' ? 'primary' : 'info') ?>"><?= htmlspecialchars($invoice['payment_method']) ?></span></td>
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
</main>
</div>

<!-- Modal pour Voir Facture -->
<div class="modal fade" id="invoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="invoiceModalLabel">Détails de la Facture</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if ($currentInvoice): ?>
                    <h6>ID FACTURE : <?= htmlspecialchars($currentInvoice['id']) ?></h6>
                    <p>Date Facture : <?= htmlspecialchars($currentInvoice['created_at']) ?></p>
                    <p>Gérant : <?= htmlspecialchars($currentInvoice['admin_id']) ?></p>
                    <p>Montant (FC) : <?= htmlspecialchars($currentInvoice['total_amount']) ?></p>
                    <p>Tax (TVA) : <?= htmlspecialchars($currentInvoice['tax']) ?></p>
                    <p>Méthode de Payement : <?= htmlspecialchars($currentInvoice['payment_method']) ?></p> <!-- Assurez-vous que la colonne description existe dans votre table -->
                <?php else: ?>
                    <p>Aucune facture sélectionnée.</p>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
