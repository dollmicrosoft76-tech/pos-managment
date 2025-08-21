<?php
session_start();
$pageTitle = "Gestion des Ventes";
$activePage = "sales";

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

$db = new Database();
$conn = $db->getConnection();

// Récupérer les ventes
$sales = [];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $search = $_GET['search'] ?? '';
    $stmt = $conn->prepare("
        SELECT s.*, p.name as product_name, a.full_name as admin_id 
        FROM sales s
        JOIN products p ON s.product_id = p.id
        JOIN admins a ON s.admin_id = a.id
        WHERE p.name LIKE :search OR s.id LIKE :search
        ORDER BY s.sale_date DESC
    ");
    $stmt->bindValue(':search', "%$search%");
    $stmt->execute();
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Récupérer les produits disponibles
$products = [];
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = "SELECT * FROM products WHERE quantity > 0";

    if (isset($_GET['barcode'])) {
        $stmt = $conn->prepare($query . " AND barcode = :barcode");
        $stmt->bindParam(':barcode', $_GET['barcode']);
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            echo json_encode($product);
            exit;
        } else {
            http_response_code(404);
            echo json_encode(['message' => 'Produit non trouvé']);
            exit;
        }
    } else {
        $stmt = $conn->query($query);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Traitement des requêtes POST pour ajouter une vente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;

    $stmt = $conn->prepare("
        INSERT INTO sales (product_id, quantity, unit_price, total_price, payment_method, agent_id, sale_date)
        VALUES (:product_id, :quantity, :unit_price, :total_price, :payment_method, :agent_id, NOW())
    ");
    
    $stmt->bindParam(':product_id', $data['product_id']);
    $stmt->bindParam(':quantity', $data['quantity']);
    $stmt->bindParam(':unit_price', $data['unit_price']);
    $stmt->bindParam(':total_price', $data['total_price']);
    $stmt->bindParam(':payment_method', $data['payment_method']);
    $stmt->bindParam(':agent_id', $data['agent_id']);

    if ($stmt->execute()) {
        $successMessage = 'Vente enregistrée avec succès';
    } else {
        $errorMessage = 'Erreur lors de l\'enregistrement de la vente';
    }
}

/// Traitement des requêtes GET pour supprimer un produit
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // Vérifier si le produit est utilisé dans les ventes
    $stmt = $conn->prepare("DELETE FROM sales WHERE id = :id");
    $stmt->bindParam(':id', $id);
        
    if ($stmt->execute()) {
        $successMessage = 'Vente supprimer avec succès';
    } else {
        $errorMessage = 'Erreur lors de la suppression de la vente';
    }
}


// Récupérer les statistiques du tableau de bord
$today = date('Y-m-d');

// Calculer les totaux
$SalesCount = 0;
$totalSales = 0;
$totalVendues = 0;
$transacionSales = 0;
$validatedSalesCount = 0;
$transactionsToday = 0;
$totalSalesCount = count($sales);

// Calculer le total des dépenses
foreach ($sales as $sale) {
    $totalSales += $sale['total_price'];
    
    // Vérifier si la dépense est validée
    if ($sale['payment_method'] === 'cash') {
        $validatedSalesCount++;
    }
}

// Calculer le total des dépenses
foreach ($sales as $sale) {
    $totalVendues += $sale['product_id'];
    
    // Vérifier si la dépense est validée
    // if ($sale['payment_method'] === 'cash') {
    //     $SalesCount++;
    // }
}


// Calculer la moyenne quotidienne
$averageDailySales = $totalSalesCount > 0 ? $totalSales / max(count($sales), 1) : 0;

// Transactions deja effectuer
$stmt = $conn->prepare("SELECT COUNT(*) AS total_transactions FROM sales WHERE DATE(sale_date) = :today");
$stmt->execute([':today' => $today]);
$transactionsToday = $stmt->fetch(PDO::FETCH_ASSOC)['total_transactions'] ?? 0;

?>

<div class="d-flex">
    <main class="w-100">
        <div class="">
            <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
                <div>
                    <h1 class="h3 mb-0 text-primary"><i class="bi bi-cash-stack me-2"></i>Gestion des Ventes</h1>
                    <p class="mb-0 text-muted">Suivi acttivités des ventes effectués</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-primary" id="refreshDashboard">
                        <i class="bi bi-arrow-clockwise me-1"></i> Actualiser
                    </button>
                    <a href="pos.php" type="button" class="btn btn-primary" >
                        <i class="bi bi-plus-circle me-1"></i> Nouvelle Vente
                    </a>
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

            <div class="row mb-4 g-4">
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-2">Ventes Totales</h6>
                                    <h3 class="mb-0 text-primary" id="totalSales"><?= number_format($totalSales, 0, ',', ' ') ?> FC</h3>
                                    <small class="text-muted">Depuis le début</small>
                                </div>
                                <div class="bg-primary bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-cash-stack text-primary fs-4"></i>
                                </div>
                                <!-- <i class="bi bi-cash-stack fs-1"></i> -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-2">Transactions</h6>
                                    <h3 class="mb-0 text-success" id="totalTransactions"><?= $transactionsToday ?></h3>
                                    <small class="text-muted">Pour Aujourd'hui</small>
                                </div>
                                <div class="bg-success bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-receipt text-success fs-4"></i>
                                </div>
                                <!-- <i class="bi bi-receipt fs-1"></i> -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-2">Moyenne/Transaction</h6>
                                    <h3 class="mb-0 text-info" id="averageTransaction"><?= number_format($averageDailySales, 0, ',', ' ') ?> FC</h3>
                                    <small class="text-muted">Moyenne des transactions</small>
                                </div>
                                <div class="bg-info bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-graph-up text-info fs-4"></i>
                                </div>
                                <!-- <i class="bi bi-graph-up fs-1"></i> -->
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-2">Produits Vendus</h6>
                                    <h3 class="mb-0 text-warning" id="totalProductsSold"><?= number_format($totalVendues, 0, ',', ' ') ?></h3>
                                    <small class="text-muted">Produits Déjà Vendues</small>
                                </div>
                                <div class="bg-warning bg-opacity-10 p-3 rounded">
                                    <i class="bi bi-cart-check text-warning fs-4"></i>
                                </div>
                                <!-- <i class="bi bi-cart-check fs-1"></i> -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow mb-4">
                <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Liste des Ventes</h6>
                    <div class="d-flex">
                        <form method="GET" action="sales.php" class="d-flex me-2">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Rechercher..." name="search" value="<?= htmlspecialchars($search) ?>">
                                <button class="btn btn-light" type="submit">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </form>
                        <a class="btn btn-warning" href="generate_sale.php">
                            <i class="bi bi-download me-1"></i> Exporter
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>N° Transaction</th>
                                    <th>Date</th>
                                    <th>Produit</th>
                                    <th>Quantité</th>
                                    <th>Prix Unitaire</th>
                                    <th>Total</th>
                                    <th>Méthode Paiement</th>
                                    <th>Agent</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="salesTableBody">
                            <?php if (!empty($sales)): ?>
                                <?php foreach ($sales as $sale): ?>
                                    <tr>
                                        <td class="fw-bold"><?= htmlspecialchars($sale['id']) ?></td>
                                        <td class="fw-bold"><?= date('d/m/Y H:i', strtotime($sale['sale_date'])) ?></td>
                                        <td class="fw-bold"><?= htmlspecialchars($sale['product_name']) ?></td>
                                        <td class="fw-bold"><?= $sale['quantity'] ?></td>
                                        <td class="fw-bold"><?= number_format($sale['unit_price'], 0, ',', ' ') ?> FC</td>
                                        <td class="fw-bold"><?= number_format($sale['total_price'], 0, ',', ' ') ?> FC</td>
                                        <td><span class="badge bg-<?= $sale['payment_method'] === 'cash' ? 'success' : ($sale['payment_method'] === 'card' ? 'primary' : 'info') ?>"><?= htmlspecialchars($sale['payment_method']) ?></span></td>
                                        <td><?= htmlspecialchars($sale['admin_id']) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#viewSalesModal<?= $sale['id']; ?>" title="Details">
                                                <i class="bi bi-eye"></i> Details
                                            </button>
                                            <a href="sales.php?delete=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-danger" title="Supprimer" onclick="return confirm('Voulez-vous vraiment supprimer cette catégorie ?');">
                                                <i class="bi bi-trash"></i> Supprimer
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">Aucun produit trouvé</td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center mt-3" id="salesPagination">
                            <!-- Pagination dynamique -->
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- View Sales Modal -->
<div class="modal fade" id="viewSalesModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-dark text-light">
                <h5 class="modal-title">Vue Produit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="" action="">
                    <!-- <input type="hidden" name="action" value="update"> -->
                    <input type="hidden" name="id" value="<?= $sale['id']; ?>">
                    <div class="mb-3">
                        <label for="produitName" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="produitName" name="name" value="<?= htmlspecialchars($sale['product_name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="produitQuantite" class="form-label">Quantite</label>
                        <input type="text" class="form-control" id="produitQuantite" name="name" value="<?= htmlspecialchars($sale['quantity']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="produitPrix" class="form-label">Prix Unitaire</label>
                        <input type="text" class="form-control" id="produitPrix" name="name" value="<?= htmlspecialchars($sale['unit_price']) ?>">
                    </div>
                    <div class="mb-3">
                        <label for="produitTotal" class="form-label">Total</label>
                        <input type="text" class="form-control" id="produitTotal" name="name" value="<?= htmlspecialchars($sale['total_price']) ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="adminName" class="form-label">Admin</label>
                        <input type="text" class="form-control" id="adminName" name="name" value="<?= htmlspecialchars($sale['admin_id']) ?>">
                    </div>
                    <div class="modal-footer">
                        <!-- <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Mettre à jour</button> -->
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Add Sales Modal -->


<!-- Custom Date Range Modal -->
<div class="modal fade" id="customDateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Période Personnalisée</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="startDate" class="form-label">Date de Début</label>
                    <input type="date" class="form-control" id="startDate">
                </div>
                <div class="mb-3">
                    <label for="endDate" class="form-label">Date de Fin</label>
                    <input type="date" class="form-control" id="endDate">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="applyDateRange">Appliquer</button>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reçu de Vente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="receiptContent">
                <div class="text-center mb-3">
                    <h5>Commerce POS</h5>
                    <p class="small mb-1">12Ind Av.Industriel, Bukavu, RDCongo</p>
                    <p class="small mb-1">Tél: +243 906 515 599</p>
                    <p class="small mb-1"><?= date('d/m/Y H:i') ?></p>
                    <p class="small mb-1">N°: TRX<?= str_pad(rand(1000, 9999), 5, '0', STR_PAD_LEFT) ?></p>
                    <p class="small mb-1">Agent: <?= $_SESSION['user']['full_name'] ?? 'Admin' ?></p>
                </div>
                
                <hr>
                
                <div id="receiptItems">
                    <!-- Items will be ajoutés ici -->
                </div>
                
                <hr>
                
                <div class="text-end">
                    <p class="mb-1">Sous-total: <span id="receiptSubtotal">0 FCFA</span></p>
                    <p class="mb-1">Remise: <span id="receiptDiscount">0 FCFA</span></p>
                    <p class="mb-1">Taxes: <span id="receiptTax">0 FCFA</span></p>
                    <p class="mb-1 fw-bold">Total: <span id="receiptTotal">0 FCFA</span></p>
                </div>
                
                <hr>
                
                <div class="text-center">
                    <p class="small mb-1">Méthode: <span id="receiptPaymentMethod">Espèces</span></p>
                    <p class="small mb-1">Merci pour votre achat!</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="button" class="btn btn-primary" id="printReceiptBtn">
                    <i class="bi bi-printer me-1"></i> Imprimer
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    const cartItems = [];
    
    // Fonction pour ajouter un produit au panier
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            const productName = this.getAttribute('data-name');
            const productPrice = parseFloat(this.getAttribute('data-price'));

            // Ajouter le produit au panier
            cartItems.push({ id: productId, name: productName, price: productPrice, quantity: 1 });
            updateCart();
        });
    });

    // Mettre à jour le panier
    function updateCart() {
        const cartItemsContainer = document.getElementById('cartItems');
        cartItemsContainer.innerHTML = '';

        let subtotal = 0;

        cartItems.forEach(item => {
            const itemTotal = item.price * item.quantity;
            subtotal += itemTotal;

            const itemElement = document.createElement('div');
            itemElement.classList.add('cart-item');
            itemElement.innerHTML = `
                <div>${item.name} - ${item.quantity} x ${item.price.toFixed(2)} FC</div>
                <div>Total: ${itemTotal.toFixed(2)} FC</div>
            `;
            cartItemsContainer.appendChild(itemElement);
        });

        // Mettre à jour les montants
        document.getElementById('cartSubtotal').innerText = `${subtotal.toFixed(2)} FC`;
        const discount = parseFloat(document.getElementById('cartDiscount').value) || 0;
        const discountAmount = (subtotal * discount) / 100;
        const tax = (subtotal - discountAmount) * 0.16;
        const total = subtotal - discountAmount + tax;

        document.getElementById('cartTax').innerText = `${tax.toFixed(2)} FC`;
        document.getElementById('cartTotal').innerText = `${total.toFixed(2)} FC`;
    }

    // Écouter les changements de remise
    document.getElementById('cartDiscount').addEventListener('input', updateCart);

    document.getElementById('saveSaleBtn').addEventListener('click', function() {
        const paymentMethod = document.getElementById('paymentMethod').value;

            // Préparer les données de la vente
            const saleData = {
            items: cartItems,
            payment_method: paymentMethod,
        };

        // Envoyer les données à la base de données
        fetch('pos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(saleData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Vente enregistrée avec succès');
                // Réinitialiser le panier
                cartItems.length = 0;
                updateCart();
            } else {
                alert('Erreur lors de l\'enregistrement de la vente : ' + data.message);
            }
        })
        .catch(error => console.error('Erreur:', error));
    });

    // Finaliser la vente
    document.getElementById('completeSaleBtn').addEventListener('click', function() {
        const paymentMethod = document.getElementById('paymentMethod').value;
        const amountReceived = parseFloat(document.getElementById('amountReceived').value) || 0;

        // Préparer les données de la vente
        const saleData = {
            items: cartItems,
            payment_method: paymentMethod,
            amount_received: amountReceived,
        };

        // Envoyer les données à la base de données pour finaliser la vente
        fetch('pos.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(saleData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Afficher le reçu
                const receiptItemsContainer = document.getElementById('receiptItems');
                receiptItemsContainer.innerHTML = ''; // Réinitialiser le contenu du reçu

                cartItems.forEach(item => {
                    const itemElement = document.createElement('div');
                    itemElement.innerHTML = `${item.name} - ${item.quantity} x ${item.price.toFixed(2)} FCFA`;
                    receiptItemsContainer.appendChild(itemElement);
                });

                // Mettre à jour les montants dans le modal
                const subtotal = cartItems.reduce((acc, item) => acc + (item.price * item.quantity), 0);
                const discount = parseFloat(document.getElementById('cartDiscount').value) || 0;
                const discountAmount = (subtotal * discount) / 100;
                const tax = (subtotal - discountAmount) * 0.18; // 18% de taxe
                const total = subtotal - discountAmount + tax;

                document.getElementById('receiptSubtotal').innerText = `${subtotal.toFixed(2)} FCFA`;
                document.getElementById('receiptDiscount').innerText = `${discountAmount.toFixed(2)} FCFA`;
                document.getElementById('receiptTax').innerText = `${tax.toFixed(2)} FCFA`;
                document.getElementById('receiptTotal').innerText = `${total.toFixed(2)} FCFA`;
                document.getElementById('receiptPaymentMethod').innerText = paymentMethod;

                // Afficher le modal de reçu
                $('#receiptModal').modal('show');

                // Réinitialiser le panier
                cartItems.length = 0;
                updateCart();
            } else {
                alert('Erreur lors de la finalisation de la vente : ' + data.message);
            }
            })
            .catch(error => console.error('Erreur:', error));
    });

        // Imprimer le reçu
        document.getElementById('printReceiptBtn').addEventListener('click', function() {
        window.print();
    });

    // Gérer l'affichage de la monnaie à rendre
    document.getElementById('amountReceived').addEventListener('input', function() {
        const amountReceived = parseFloat(this.value) || 0;
        const total = parseFloat(document.getElementById('cartTotal').innerText) || 0;
        const change = amountReceived - total;

        document.getElementById('changeAmount').innerText = `${change.toFixed(2)} FCFA`;
        document.getElementById('changeSection').classList.toggle('d-none', change < 0);
    });

    // Afficher ou cacher la section de paiement en fonction de la méthode choisie
    document.getElementById('paymentMethod').addEventListener('change', function() {
        const paymentMethod = this.value;
        const cashPaymentSection = document.getElementById('cashPaymentSection');
        cashPaymentSection.classList.toggle('d-none', paymentMethod !== 'cash');
    });

    // Affiche les donnees isuue du vieu Sales
    document.addEventListener('DOMContentLoaded', function() {
            // Événement pour ouvrir le modal d'édition
            const editButtons = document.querySelectorAll('.btn-outline-primary');
        editButtons.forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const name = this.getAttribute('data-name');
                const quantite = this.getAttribute('data-quantite');
                const prix = this.getAttribute('data-prix');
                const total = this.getAttribute('data-total');
                const admin = this.getAttribute('data-admin');

                document.getElementById('productId').value = id;
                document.getElementById('produitName').value = name;
                document.getElementById('produitQuanite').value = quantite;
                document.getElementById('produitPrix').value = prix;
                document.getElementById('produitTotal').value = total;
                document.getElementById('adminName').value = admin;
            });
        });
    });

    // Actualisation du dashboard
    document.getElementById('refreshDashboard').addEventListener('click', function() {
        window.location.reload();
    });
</script>

<?php
require_once 'includes/footer.php';
?>
