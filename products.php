<?php
session_start(); // Assurez-vous que la session est démarrée
$pageTitle = "Gestion des Produits";
$activePage = "products";

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user'])) {
    // Redirige vers la page de connexion si l'utilisateur n'est pas connecté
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



// Connexion à la base de données
$db = new Database();
$conn = $db->getConnection();

// Récupérer les produits
$products = [];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search = $_GET['search'] ?? '';
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.name LIKE :search OR p.barcode LIKE :search
    ");
    $stmt->bindValue(':search', "%$search%");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Traitement des requêtes POST pour ajouter un produit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $data = $_POST;

    $stmt = $conn->prepare("
        INSERT INTO products 
        (name, description, category_id, barcode, price, cost, quantity) 
        VALUES 
        (:name, :description, :category_id, :barcode, :price, :cost, :quantity)
    ");
    
    $stmt->bindParam(':name', $data['name']);
    $stmt->bindParam(':description', $data['description']);
    $stmt->bindParam(':category_id', $data['category_id']);
    $stmt->bindParam(':barcode', $data['barcode']);
    $stmt->bindParam(':price', $data['price']);
    $stmt->bindParam(':cost', $data['cost']);
    $stmt->bindParam(':quantity', $data['quantity']);

    if ($stmt->execute()) {
        $successMessage = 'Produit créé avec succès';
        // exit;
    } else {
        $errorMessage = 'Erreur lors de la création du Produit';
    }
}

// Traitement des requêtes POST pour mettre à jour un produit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $data = $_POST;
    $id = $data['id'];

    $stmt = $conn->prepare("
        UPDATE products SET 
        name = :name,
        description = :description,
        category_id = :category_id,
        barcode = :barcode,
        price = :price,
        cost = :cost,
        quantity = :quantity
        WHERE id = :id
    ");
    
    $stmt->bindParam(':name', $data['name']);
    $stmt->bindParam(':description', $data['description']);
    $stmt->bindParam(':category_id', $data['category_id']);
    $stmt->bindParam(':barcode', $data['barcode']);
    $stmt->bindParam(':price', $data['price']);
    $stmt->bindParam(':cost', $data['cost']);
    $stmt->bindParam(':quantity', $data['quantity']);
    $stmt->bindParam(':id', $id);

    if ($stmt->execute()) {
        $successMessage = 'Produit mise à jour avec succès';
        // exit;
    } else {
        $errorMessage = 'Erreur lors de la mise à jour Produit';
    }
}

/// Traitement des requêtes GET pour supprimer un produit
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Vérifier si le produit est utilisé dans les ventes
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sales WHERE product_id = :id");
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result['count'] > 0) {
        $error = "Ce produit ne peut pas être supprimé car il est utilisé dans des ventes.";
    } else {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = :id");
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $successMessage = 'Produit supprimer avec succès';
            // exit;
        } else {
            $errorMessage = 'Erreur lors de la suppression du Produit';
        }
    }
}


?>

<div class="d-flex">
<main class="w-100">
    <div class="container-fluid">
        <!-- Header avec boutons d'action -->
        <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
            <div>
                <h1 class="h3 mb-0 text-primary"><i class="bi bi-box-seam me-2"></i>Gestion des Produits</h1>
                <p class="mb-0 text-muted">Inventaire et gestion de votre catalogue produits</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" id="refreshDashboard">
                    <i class="bi bi-arrow-clockwise me-1"></i> Actualiser
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="bi bi-plus-circle me-1"></i> Nouveau Produit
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
        <?php if (isset($error)): ?>
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-octagon-fill me-2"></i><?= $errorMessage; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Carte principale -->
        <div class="card border-0 shadow mb-4">
            <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Inventaire des Produits</h6>
                <div class="d-flex">
                    <form method="GET" action="products.php" class="d-flex me-2">
                        <div class="input-group">
                            <input type="text" class="form-control" placeholder="Rechercher..." name="search" value="<?= htmlspecialchars($search ?? '') ?>">
                            <button class="btn btn-light" type="submit">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </form>
                    <a class="btn btn-warning" href="generate_product.php">
                        <i class="bi bi-download me-1"></i> Exporter
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Code</th>
                                <th>Nom</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Stock</th>
                                <th>Code-barres</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="productsTableBody">
                        <?php if (!empty($products)): ?>
                            <?php foreach ($products as $product): ?>
                                <tr data-id="<?= $product['id'] ?>">
                                    <td class="fw-bold"><?= $product['barcode'] ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="me-3">
                                                <span class="bg-primary bg-opacity-10 text-primary p-2 rounded d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                    <i class="bi bi-box-seam"></i>
                                                </span>
                                            </div>
                                            <div>
                                                <h6 class="mb-0"><?= htmlspecialchars($product['name']) ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars(substr($product['description'], 0, 30)) ?>...</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?= htmlspecialchars($product['category_name']) ?></span>
                                    </td>
                                    <td class="fw-bold"><?= number_format($product['price'], 0, ',', ' ') ?> FC</td>
                                    <td>
                                        <span class="badge bg-<?= $product['quantity'] > 20 ? 'success' : ($product['quantity'] > 0 ? 'warning' : 'danger') ?>">
                                            <?= $product['quantity'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <img src="https://barcode.tec-it.com/barcode.ashx?data=<?= $product['barcode'] ?>&code=Code128&dpi=96" 
                                             alt="Code-barres" style="height: 30px;">
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary edit-product" 
                                                    data-bs-toggle="modal" data-bs-target="#editProductModal" 
                                                    data-id="<?= $product['id'] ?>" 
                                                    data-name="<?= htmlspecialchars($product['name']) ?>" 
                                                    data-description="<?= htmlspecialchars($product['description']) ?>" 
                                                    data-category="<?= $product['category_id'] ?>" 
                                                    data-barcode="<?= htmlspecialchars($product['barcode']) ?>" 
                                                    data-price="<?= $product['price'] ?>" 
                                                    data-cost="<?= $product['cost'] ?>" 
                                                    data-quantity="<?= $product['quantity'] ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <a href="products.php?delete=<?= $product['id'] ?>" class="btn btn-sm btn-outline-danger" title="Supprimer" onclick="return confirm('Voulez-vous vraiment supprimer ce produit ?');">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4">
                                    <div class="d-flex flex-column align-items-center">
                                        <i class="bi bi-box display-4 text-muted mb-3"></i>
                                        <h5 class="text-muted">Aucun produit trouvé</h5>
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

<!-- Modal Ajout Produit -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Nouveau Produit</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="products.php">
                    <input type="hidden" name="action" value="create">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="productName" class="form-label fw-bold">Nom du Produit</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="productCategory" class="form-label fw-bold">Catégorie</label>
                            <select class="form-select" name="category_id" required>
                            <option value="">Sélectionner une région</option>
                            <?php
                            // Charger les régions depuis la base de données
                            $categorieStmt = $conn->prepare("SELECT * FROM categories");
                            $categorieStmt->execute();
                            $categories = $categorieStmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($categories as $category): ?>
                                <option value="<?= $category['id']; ?>"><?= htmlspecialchars($category['name']); ?></option>
                            <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="productPrice" class="form-label fw-bold">Prix de Vente</label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="price" required>
                                <span class="input-group-text">FC</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="productCost" class="form-label fw-bold">Coût</label>
                            <div class="input-group">
                                <input type="number" class="form-control" name="cost">
                                <span class="input-group-text">FC</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="productQuantity" class="form-label fw-bold">Stock Initial</label>
                            <input type="number" class="form-control" name="quantity" value="0">
                        </div>

                        <div class="col-md-6">
                            <label for="productBarcode" class="form-label fw-bold">Code-barres</label>
                            <input type="text" class="form-control" name="barcode">
                        </div>

                        <div class="col-12">
                            <label for="productDescription" class="form-label fw-bold">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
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

<!-- Modal Modification Produit -->
<div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Modifier Produit</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="products.php">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" id="editProductId" name="id">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="editProductName" class="form-label fw-bold">Nom du Produit</label>
                            <input type="text" class="form-control" id="editProductName" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="editProductCategory" class="form-label fw-bold">Catégorie</label>
                            <select class="form-select" id="editProductCategory" name="category_id" required>
                                <option value="">Sélectionner une catégorie</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= $category['id']; ?>"><?= htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label for="editProductPrice" class="form-label fw-bold">Prix de Vente</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="editProductPrice" name="price" required>
                                <span class="input-group-text">FC</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="editProductCost" class="form-label fw-bold">Coût</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="editProductCost" name="cost">
                                <span class="input-group-text">FC</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label for="editProductQuantity" class="form-label fw-bold">Stock</label>
                            <input type="number" class="form-control" id="editProductQuantity" name="quantity">
                        </div>

                        <div class="col-md-6">
                            <label for="editProductBarcode" class="form-label fw-bold">Code-barres</label>
                            <input type="text" class="form-control" id="editProductBarcode" name="barcode">
                        </div>

                        <div class="col-12">
                            <label for="editProductDescription" class="form-label fw-bold">Description</label>
                            <textarea class="form-control" id="editProductDescription" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer mt-4">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Mettre à jour</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialiser les tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Gestion du modal d'édition
        const editButtons = document.querySelectorAll('.edit-product');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const description = this.getAttribute('data-description');
                const category = this.getAttribute('data-category');
                const barcode = this.getAttribute('data-barcode');
                const price = this.getAttribute('data-price');
                const cost = this.getAttribute('data-cost');
                const quantity = this.getAttribute('data-quantity');

                document.getElementById('editProductId').value = id;
                document.getElementById('editProductName').value = name;
                document.getElementById('editProductDescription').value = description;
                document.getElementById('editProductCategory').value = category;
                document.getElementById('editProductBarcode').value = barcode;
                document.getElementById('editProductPrice').value = price;
                document.getElementById('editProductCost').value = cost;
                document.getElementById('editProductQuantity').value = quantity;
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