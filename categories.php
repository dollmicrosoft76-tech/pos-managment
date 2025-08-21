<?php
session_start();
$pageTitle = "Gestion des Catégories";
$activePage = "categories";

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require_once 'includes/header.php';
require_once 'includes/sidebar.php';
require_once 'config/database.php';
require_once 'includes/functions.php';



$db = new Database();
$conn = $db->getConnection();

// Gestion des requêtes
$method = $_SERVER['REQUEST_METHOD'];
$successMessage = $errorMessage = $error = '';

try {
    switch ($method) {
        case 'GET':
            // Récupérer les catégories
            $search = $_GET['search'] ?? '';
            $query = "SELECT * FROM categories WHERE name LIKE :search";
            $stmt = $conn->prepare($query);
            $stmt->bindValue(':search', "%$search%");
            $stmt->execute();
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Gestion de la suppression
            if (isset($_GET['delete'])) {
                $id = $_GET['delete'];
                
                // Vérifier si la catégorie est utilisée
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = :id");
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($result['count'] > 0) {
                    $error = "Impossible de supprimer : cette catégorie est utilisée par des produits";
                } else {
                    $stmt = $conn->prepare("DELETE FROM categories WHERE id = :id");
                    $stmt->bindParam(':id', $id);
                    
                    if ($stmt->execute()) {
                        $successMessage = 'Catégorie supprimée avec succès';
                        // header("Location: categories.php");
                        // exit();
                    } else {
                        $errorMessage = 'Erreur lors de la suppression';
                    }
                }
            }
            break;

        case 'POST':
            $data = $_POST;
            $action = $data['action'] ?? '';
            
            if ($action === 'create') {
                // Création d'une nouvelle catégorie
                $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (:name, :description)");
                $stmt->bindParam(':name', $data['name']);
                $stmt->bindParam(':description', $data['description']);

                if ($stmt->execute()) {
                    $successMessage = 'Catégorie créée avec succès';
                    // header("Location: categories.php");
                    // exit();
                } else {
                    $errorMessage = 'Erreur lors de la création de la catégorie';
                }
            } 
            elseif ($action === 'update') {
                // Mise à jour d'une catégorie
                $id = $data['id'];
                $stmt = $conn->prepare("UPDATE categories SET name = :name, description = :description WHERE id = :id");
                $stmt->bindParam(':name', $data['name']);
                $stmt->bindParam(':description', $data['description']);
                $stmt->bindParam(':id', $id);

                if ($stmt->execute()) {
                    $successMessage = 'Catégorie mise à jour avec succès';
                    // header("Location: categories.php");
                    // exit();
                } else {
                    $errorMessage = 'Erreur lors de la mise à jour';
                }
            }
            break;

        default:
            http_response_code(405);
            $errorMessage = 'Méthode non autorisée';
            break;
    }
} catch (PDOException $e) {
    $errorMessage = 'Erreur base de données : ' . $e->getMessage();
}
?>

<div class="d-flex">
    <main class="w-100">
        <div class="container-fluid">
            <!-- En-tête avec bouton d'action -->
            <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
                <div>
                    <h1 class="h3 mb-0 text-primary"><i class="bi bi-tags-fill me-2"></i> Gestion des Catégories</h1>
                    <p class="mb-0 text-muted">Organisez vos produits par catégories</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary" id="refreshDashboard">
                        <i class="bi bi-arrow-clockwise"></i> Actualiser
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="bi bi-plus-circle me-1"></i> Nouvelle Catégorie
                    </button>
                </div>
            </div>

            <!-- Notifications -->
            <?php if (!empty($successMessage)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i><?= $successMessage ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i><?= $errorMessage ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Carte principale -->
            <div class="card border-0 shadow mb-4">
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 fw-bold"><i class="bi bi-list-ul me-2"></i> Liste des Catégories</h6>
                    <form method="GET" class="d-flex">
                        <div class="input-group" >
                            <!-- <span class="input-group-text bg-white"><i class="bi bi-search"></i></span> -->
                            <input type="text" class="form-control" name="search" placeholder="Rechercher une catégorie..." value="<?= htmlspecialchars($search ?? '') ?>">
                            <button class="btn btn-light" type="submit">
                                <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Nom</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="categoriesTableBody">
                                <?php if (!empty($categories)): ?>
                                    <?php foreach ($categories as $category): ?>
                                        <tr data-id="<?= $category['id'] ?>">
                                            <td><?= htmlspecialchars($category['id']) ?></td>
                                            <td>
                                                <span class="badge bg-primary rounded-pill me-2">
                                                    <i class="bi bi-tag"></i>
                                                </span>
                                                <?= htmlspecialchars($category['name']) ?>
                                            </td>
                                            <td><?= htmlspecialchars($category['description']) ?></td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCategoryModal" 
                                                        data-id="<?= $category['id'] ?>" 
                                                        data-name="<?= htmlspecialchars($category['name']) ?>" 
                                                        data-description="<?= htmlspecialchars($category['description']) ?>">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger delete-category" 
                                                        data-id="<?= $category['id'] ?>" 
                                                        data-name="<?= htmlspecialchars($category['name']) ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-4">
                                            <div class="d-flex flex-column align-items-center">
                                                <i class="bi bi-tags display-4 text-muted mb-3"></i>
                                                <h5 class="text-muted">Aucune catégorie trouvée</h5>
                                                <?php if (!empty($search)): ?>
                                                    <a href="categories.php" class="btn btn-sm btn-outline-primary mt-2">Réinitialiser la recherche</a>
                                                <?php endif; ?>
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
    </main>
</div>

<!-- Modal pour ajouter une catégorie -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Ajouter une Catégorie</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="categories.php">
                    <input type="hidden" name="action" value="create">
                    <div class="mb-3">
                        <label for="categoryName" class="form-label">Nom de la catégorie</label>
                        <input type="text" class="form-control" id="categoryName" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="categoryDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="categoryDescription" name="description" rows="3"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour modifier une catégorie -->
<div class="modal fade" id="editCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Modifier la Catégorie</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="categories.php">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" id="editCategoryId" name="id">
                    <div class="mb-3">
                        <label for="editCategoryName" class="form-label">Nom de la catégorie</label>
                        <input type="text" class="form-control" id="editCategoryName" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editCategoryDescription" class="form-label">Description</label>
                        <textarea class="form-control" id="editCategoryDescription" name="description" rows="3"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Mettre à jour</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal de confirmation de suppression -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Confirmer la suppression</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer la catégorie "<span id="categoryToDeleteName"></span>" ?</p>
                <p class="text-danger"><small>Cette action est irréversible.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <a href="#" class="btn btn-danger" id="confirmDeleteButton">Supprimer</a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Événement pour ouvrir le modal d'édition
    const editButtons = document.querySelectorAll('[data-bs-target="#editCategoryModal"]');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const description = this.getAttribute('data-description');

            document.getElementById('editCategoryId').value = id;
            document.getElementById('editCategoryName').value = name;
            document.getElementById('editCategoryDescription').value = description;
        });
    });

    // Événement pour la suppression via AJAX
    const deleteButtons = document.querySelectorAll('.delete-category');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const categoryId = this.getAttribute('data-id');
            const categoryName = this.getAttribute('data-name');
            
            document.getElementById('categoryToDeleteName').textContent = categoryName;
            document.getElementById('confirmDeleteButton').href = `categories.php?delete=${categoryId}`;
            
            const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
            deleteModal.show();
        });
    });

    // Actualisation du dashboard
    document.getElementById('refreshDashboard').addEventListener('click', function() {
        window.location.reload();
    });
});
</script>

<?php
require_once 'includes/footer.php';
?>