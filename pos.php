<?php
ob_start();
session_start();
$pageTitle = "Point de Vente";
$activePage = "pos";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/sidebar.php';

$db = new Database();
$conn = $db->getConnection();

// Initialisations
$subtotal = 0;
$taxRate = 0.16;
$errorMessage = '';
$successMessage = '';

// Récupérer les produits disponibles
$query = "SELECT * FROM products WHERE quantity > 0 ORDER BY name";
$stmt = $conn->query($query);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Initialiser le panier
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Traitement des requêtes POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ajout au panier
    if (isset($_POST['add_to_cart'])) {
        $productId = (int)$_POST['product_id'];
        $quantity = (int)$_POST['quantity'];

        if ($quantity <= 0) {
            $errorMessage = 'La quantité doit être supérieure à 0';
        } else {
            $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
            $stmt->bindParam(':id', $productId, PDO::PARAM_INT);
            $stmt->execute();
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($product) {
                if ($product['quantity'] < $quantity) {
                    $errorMessage = 'Stock insuffisant pour ce produit';
                } else {
                    // Vérifier si le produit existe déjà dans le panier
                    $productExists = false;
                    foreach ($_SESSION['cart'] as &$cartItem) {
                        if ($cartItem['id'] == $productId) {
                            $newQuantity = $cartItem['quantity'] + $quantity;
                            if ($product['quantity'] >= $newQuantity) {
                                $cartItem['quantity'] = $newQuantity;
                                $successMessage = 'Quantité mise à jour dans le panier';
                            } else {
                                $errorMessage = 'Stock insuffisant pour la quantité demandée';
                            }
                            $productExists = true;
                            break;
                        }
                    }

                    if (!$productExists) {
                        $_SESSION['cart'][] = [
                            'id' => $product['id'],
                            'name' => $product['name'],
                            'price' => $product['price'],
                            'quantity' => $quantity
                        ];
                        $successMessage = 'Produit ajouté au panier';
                    }
                }
            } else {
                $errorMessage = 'Produit introuvable';
            }
        }
    }

    // Vider le panier
    if (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
        $successMessage = 'Le panier a été vidé avec succès.';
    }

    // Finaliser la vente
    if (isset($_POST['finalize_sale'])) {
        $discount = isset($_POST['discount']) ? (float)$_POST['discount'] : 0;
        $paymentMethod = $_POST['payment_method'] ?? 'cash';
        $adminId = $_SESSION['user']['id'];
        $regionId = $_SESSION['user']['region_id'] ?? null;

        if (empty($_SESSION['cart'])) {
            $errorMessage = 'Le panier est vide';
        } else {
            try {
                $conn->beginTransaction();

                // Calcul des totaux
                $subtotal = array_reduce($_SESSION['cart'], function($carry, $item) {
                    return $carry + ($item['price'] * $item['quantity']);
                }, 0);

                $discountAmount = $subtotal * ($discount / 100);
                $amountAfterDiscount = $subtotal - $discountAmount;
                $taxAmount = $amountAfterDiscount * $taxRate;
                $total = $amountAfterDiscount;

                // Insérer la facture
                $stmt = $conn->prepare("
                    INSERT INTO invoices (admin_id, total_amount, discount, tax, payment_method) 
                    VALUES (:admin_id, :total_amount, :discount, :tax, :payment_method)
                ");
                $stmt->execute([
                    ':admin_id' => $adminId,
                    ':total_amount' => $total,
                    ':discount' => $discount,
                    ':tax' => $taxAmount,
                    ':payment_method' => $paymentMethod
                ]);

                $invoiceId = $conn->lastInsertId();

                // Insérer les ventes
                foreach ($_SESSION['cart'] as $item) {
                    // Vente
                    $stmt = $conn->prepare("
                        INSERT INTO sales (product_id, quantity, unit_price, total_price, 
                                          payment_method, admin_id, region_id, invoice_id) 
                        VALUES (:product_id, :quantity, :unit_price, :total_price, 
                                :payment_method, :admin_id, :region_id, :invoice_id)
                    ");
                    $stmt->execute([
                        ':product_id' => $item['id'],
                        ':quantity' => $item['quantity'],
                        ':unit_price' => $item['price'],
                        ':total_price' => $item['price'] * $item['quantity'],
                        ':payment_method' => $paymentMethod,
                        ':admin_id' => $adminId,
                        ':region_id' => $regionId,
                        ':invoice_id' => $invoiceId
                    ]);

                    // Mise à jour du stock
                    $stmt = $conn->prepare("
                        UPDATE products 
                        SET quantity = quantity - :quantity 
                        WHERE id = :product_id AND quantity >= :quantity
                    ");
                    $stmt->execute([
                        ':quantity' => $item['quantity'],
                        ':product_id' => $item['id']
                    ]);

                    if ($stmt->rowCount() === 0) {
                        throw new Exception("Stock insuffisant pour le produit: " . $item['name']);
                    }
                }

                $conn->commit();
                $_SESSION['invoice_id'] = $invoiceId;
                $_SESSION['cart'] = [];
                header("Location: receipt.php");
                exit();

            } catch (Exception $e) {
                $conn->rollBack();
                $errorMessage = 'Erreur lors de la finalisation de la vente: ' . $e->getMessage();
            }
        }
    }
}

// Calculer les totaux pour l'affichage
$subtotal = array_reduce($_SESSION['cart'] ?? [], function($carry, $item) {
    return $carry + ($item['price'] * $item['quantity']);
}, 0);

$taxAmount = $subtotal * $taxRate;
$total = $subtotal;
?>

<div class="d-flex">
<main class="w-100">
    <div class="container-fluid px-4">
        <!-- Messages d'alerte -->
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($successMessage) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($errorMessage) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Colonne des produits -->
            <div class="col-lg-8">
                <div class="card border-0 shadow mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                        <h5 class="mb-0"><i class="bi bi-grid me-2"></i>Produits Disponibles</h5>
                        <div class="d-flex" style="width: 300px;">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Rechercher produit..." id="productSearch">
                                <button class="btn btn-light" type="button">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3" id="productGrid">
                            <?php foreach ($products as $product): ?>
                                <div class="col product-item">
                                    <div class="card h-100 border-0 shadow-sm">
                                        <div class="card-body text-center d-flex flex-column">
                                            <div class="product-image mb-3">
                                                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle d-inline-flex">
                                                    <i class="bi bi-box-seam fs-3"></i>
                                                </div>
                                            </div>
                                            <h6 class="product-name mb-1"><?= htmlspecialchars($product['name']) ?></h6>
                                            <p class="product-price text-success fw-bold mb-2">
                                                <?= number_format($product['price'], 0, ',', ' ') ?> FC
                                            </p>
                                            <small class="text-muted d-block mb-3">
                                                Stock: <span class="badge bg-<?= $product['quantity'] > 10 ? 'success' : ($product['quantity'] > 0 ? 'warning' : 'danger') ?>">
                                                    <?= $product['quantity'] ?>
                                                </span>
                                            </small>
                                            <form method="POST" class="mt-auto">
                                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                <div class="input-group mb-2">
                                                    <button class="btn btn-outline-secondary" type="button" onclick="this.parentNode.querySelector('input[type=number]').stepDown()">-</button>
                                                    <input type="number" name="quantity" value="1" min="1" 
                                                           max="<?= $product['quantity'] ?>" class="form-control text-center">
                                                    <button class="btn btn-outline-secondary" type="button" onclick="this.parentNode.querySelector('input[type=number]').stepUp()">+</button>
                                                </div>
                                                <button class="btn btn-primary w-100 py-2" name="add_to_cart">
                                                    <i class="bi bi-cart-plus me-1"></i> Ajouter
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Colonne du panier -->
            <div class="col-lg-4">
                <div class="card border-0 shadow sticky-top" style="top: 20px;">
                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0"><i class="bi bi-cart3 me-2"></i>Panier</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="saleForm">
                            <?php if (empty($_SESSION['cart'])): ?>
                                <div class="text-center text-muted py-5">
                                    <i class="bi bi-cart-x fs-1 opacity-50"></i>
                                    <p class="mt-3">Votre panier est vide</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Produit</th>
                                                <th class="text-center">Qté</th>
                                                <th class="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($_SESSION['cart'] as $item): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="me-2">
                                                                <span class="bg-primary bg-opacity-10 text-primary p-2 rounded d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                                                    <i class="bi bi-box-seam"></i>
                                                                </span>
                                                            </div>
                                                            <div>
                                                                <h6 class="mb-0"><?= htmlspecialchars($item['name']) ?></h6>
                                                                <small class="text-muted"><?= number_format($item['price'], 0, ',', ' ') ?> FC</small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td class="text-center"><?= $item['quantity'] ?></td>
                                                    <td class="text-end fw-bold"><?= number_format($item['price'] * $item['quantity'], 0, ',', ' ') ?> FC</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="border-top pt-3 mt-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Sous-total:</span>
                                        <span><?= number_format($subtotal, 0, ',', ' ') ?> FC</span>
                                    </div>
                                    
                                    <div class="mb-2">
                                        <label class="d-flex justify-content-between align-items-center">
                                            <span>Remise (%):</span>
                                            <input type="number" name="discount" value="0" min="0" max="100" 
                                                   class="form-control form-control-sm" style="width: 80px;">
                                        </label>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Taxes (16%):</span>
                                        <span><?= number_format($taxAmount, 0, ',', ' ') ?> FC</span>
                                    </div>
                                    
                                    <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2">
                                        <span>Total:</span>
                                        <span class="text-primary"><?= number_format($total, 0, ',', ' ') ?> FC</span>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="mt-4">
                                <select class="form-select mb-3" name="payment_method" required>
                                    <option value="">Méthode de paiement</option>
                                    <option value="cash">Espèces</option>
                                    <option value="card">Carte Bancaire</option>
                                    <option value="mobile_money">Mobile Money</option>
                                </select>
                                
                                <?php if (!empty($_SESSION['cart'])): ?>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="finalize_sale" class="btn btn-success py-2">
                                            <i class="bi bi-check-circle me-1"></i> Finaliser la Vente
                                        </button>
                                        <button type="submit" name="clear_cart" class="btn btn-outline-danger py-2">
                                            <i class="bi bi-trash me-1"></i> Vider le Panier
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Recherche de produits
    document.getElementById('productSearch').addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        document.querySelectorAll('.product-item').forEach(item => {
            const productName = item.querySelector('.product-name').textContent.toLowerCase();
            item.style.display = productName.includes(searchTerm) ? 'block' : 'none';
        });
    });

    // Gestion des boutons +/-
    document.querySelectorAll('.input-group button').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.parentNode.querySelector('input[type=number]');
            if (this.textContent === '+') {
                input.stepUp();
            } else {
                input.stepDown();
            }
        });
    });
});
</script>

<?php 
require_once 'includes/footer.php'; 
ob_end_flush();
?>