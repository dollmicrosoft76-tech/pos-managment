<?php if (isSuperAdmin()): ?>
    <?php endif; ?>


    <div class="fw-bold"><?= $_SESSION['user']['full_name'] ?? 'Admin' ?></div>
    <small class="text-muted"><?= isSuperAdmin() ? 'Super Admin' : 'Agent' ?></small>

    <script>
$(document).ready(function() {
    loadSales();
    loadProducts();

    // Gestion de la recherche des ventes
    $('#searchButton').on('click', function() {
        loadSales($('#salesSearch').val());
    });

    $('#salesSearch').on('keypress', function(e) {
        if (e.which === 13) {
            loadSales($(this).val());
        }
    });

    // Gestion de la nouvelle vente
    $('#completeSaleBtn').on('click', function() {
        const saleData = {
            items: [], // Collecte des items à partir du récapitulatif
            discount: $('#saleDiscount').val(),
            payment_method: $('#salePaymentMethod').val(),
            amount_received: $('#saleAmountReceived').val()
        };

        $('#saleCartItems .cart-item').each(function() {
            saleData.items.push({
                product_id: $(this).data('product-id'),
                quantity: $(this).data('quantity'),
                unit_price: $(this).data('unit-price'),
                total_price: $(this).data('total-price')
            });
        });

        $.ajax({
            url: '',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(saleData),
            success: function(response) {
                showNotification('Vente enregistrée avec succès', 'success');
                $('#newSaleModal').modal('hide');
                resetSaleModal();
                loadSales();
            },
            error: function(xhr) {
                const response = xhr.responseJSON;
                showNotification(response.message || 'Erreur lors de l\'enregistrement de la vente', 'danger');
            }
        });
    });

    // Fonction pour charger les ventes
    function loadSales(search = '') {
        $.ajax({
            url: '' + (search ? '?search=' + encodeURIComponent(search) : ''),
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                const tbody = $('#salesTableBody');
                tbody.empty();

                if (!response.success || response.data.length === 0) {
                    tbody.append('<tr><td colspan="9" class="text-center">Aucune vente trouvée</td></tr>');
                    return;
                }

                response.data.forEach(sale => {
                    const tr = $(`
                        <tr>
                            <td>${sale.id}</td>
                            <td>${new Date(sale.sale_date).toLocaleString()}</td>
                            <td>${sale.product_name}</td>
                            <td>${sale.quantity}</td>
                            <td>${sale.unit_price.toLocaleString()} FCFA</td>
                            <td>${sale.total_price.toLocaleString()} FCFA</td>
                            <td><span class="badge bg-${sale.payment_method === 'cash' ? 'success' : (sale.payment_method === 'card' ? 'primary' : 'info')}">${sale.payment_method}</span></td>
                            <td>${sale.agent_name}</td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="tooltip" title="Détails">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="tooltip" title="Annuler">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </td>
                        </tr>
                    `);

                    tbody.append(tr);
                });

                // Initialiser les tooltips pour les nouveaux éléments
                $('[data-bs-toggle="tooltip"]').tooltip();
            },
            error: function() {
                showNotification('Erreur lors du chargement des ventes', 'danger');
            }
        });
    }

    // Fonction pour charger les produits
    function loadProducts() {
        $.ajax({
            url: '',
            type: 'GET',
            dataType: 'json',
            success: function(products) {
                const grid = $('#saleProductsGrid');
                grid.empty();

                products.forEach(product => {
                    const card = $(`
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 product-card">
                                <div class="card-body text-center">
                                    <div class="product-image mb-2" style="height: 80px; background-color: #f8f9fa; display: flex; align-items: center; justify-content: center;">
                                        <i class="bi bi-box-seam" style="font-size: 2rem; color: #6c757d;"></i>
                                    </div>
                                    <h6 class="card-title">${product.name}</h6>
                                    <p class="card-text text-success fw-bold">${product.price.toLocaleString()} FCFA</p>
                                    <small class="text-muted">Stock: ${product.quantity}</small>
                                    <button class="btn btn-sm btn-primary w-100 mt-2 add-to-sale" data-product-id="${product.id}" data-unit-price="${product.price}">
                                        <i class="bi bi-plus"></i> Ajouter
                                    </button>
                                </div>
                            </div>
                        </div>
                    `);

                    grid.append(card);
                });

                // Gestion de l'ajout au panier
                $('.add-to-sale').on('click', function() {
                    const productId = $(this).data('product-id');
                    const unitPrice = $(this).data('unit-price');
                    addToSale(productId, unitPrice);
                });
            },
            error: function() {
                showNotification('Erreur lors du chargement des produits', 'danger');
            }
        });
    }

    // Fonction pour ajouter un produit au récapitulatif de la vente
    function addToSale(productId, unitPrice) {
        const item = $(`<div class="cart-item" data-product-id="${productId}" data-unit-price="${unitPrice}" data-quantity="1">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>Produit ${productId}</span>
                <span id="itemTotal">${unitPrice} FCFA</span>
                <button class="btn btn-sm btn-danger remove-item"><i class="bi bi-x"></i></button>
            </div>
        </div>`);

        $('#saleCartItems').append(item);
        updateSaleSummary();

        // Gestion de la suppression d'un item
        item.find('.remove-item').on('click', function() {
            item.remove();
            updateSaleSummary();
        });
    }

    // Fonction pour mettre à jour le récapitulatif de la vente
    function updateSaleSummary() {
        let subtotal = 0;

        $('#saleCartItems .cart-item').each(function() {
            const unitPrice = $(this).data('unit-price');
            subtotal += unitPrice; // Par défaut, on suppose 1 pour chaque item
        });

        $('#saleSubtotal').text(subtotal.toLocaleString() + ' FCFA');

        // Calcul des remises et taxes
        const discount = parseFloat($('#saleDiscount').val()) || 0;
        const discountAmount = (subtotal * discount) / 100;
        const totalAfterDiscount = subtotal - discountAmount;

        // Supposons que les taxes sont de 18% par défaut
        const taxRate = 0.18;
        const taxAmount = totalAfterDiscount * taxRate;

        const total = totalAfterDiscount + taxAmount;

        $('#saleTax').text(taxAmount.toLocaleString() + ' FCFA');
        $('#saleTotal').text(total.toLocaleString() + ' FCFA');

        // Gestion du champ de monnaie si paiement en espèces
        if ($('#salePaymentMethod').val() === 'cash') {
            $('#cashPaymentField').show();
            $('#changeField').hide();
            $('#saleAmountReceived').on('input', function() {
                const amountReceived = parseFloat($(this).val()) || 0;
                const change = amountReceived - total;
                $('#saleChangeAmount').text(change >= 0 ? change.toLocaleString() + ' FCFA' : '0 FCFA');
                $('#changeField').toggle(change >= 0);
            });
        } else {
            $('#cashPaymentField').hide();
            $('#changeField').hide();
        }
    }

    // Fonction pour afficher les notifications
    function showNotification(message, type) {
        const notification = $('#notification');
        notification.removeClass('alert-success alert-danger alert-warning')
                   .addClass(`alert-${type}`)
                   .addClass('show');
        $('#notification-message').text(message);
        
        // Masquer automatiquement après 5 secondes
        setTimeout(() => {
            notification.removeClass('show');
        }, 5000);
    }

    // Réinitialiser le modal de vente
    function resetSaleModal() {
        $('#saleCartItems').empty();
        $('#saleSubtotal').text('0 FCFA');
        $('#saleTax').text('0 FCFA');
        $('#saleTotal').text('0 FCFA');
        $('#saleDiscount').val(0);
        $('#salePaymentMethod').val('cash');
        $('#saleAmountReceived').val(0);
        $('#changeField').hide();
    }

    // Gestion de la période personnalisée
    $('#applyDateRange').on('click', function() {
        const startDate = $('#startDate').val();
        const endDate = $('#endDate').val();

        if (startDate && endDate) {
            loadSales(startDate, endDate);
            $('#customDateModal').modal('hide');
        } else {
            showNotification('Veuillez sélectionner une période valide.', 'warning');
        }
    });
});
</script>





--------------------------------------------------------------------------------------------------

<!-- Modal pour le reçu de vente -->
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
                    <p class="small mb-1">Agent : <?= $_SESSION['user']['full_name'] ?? 'Admin' ?></p>
                </div>
                
                <hr>
                
                <div id="receiptItems">
                    <!-- Les articles seront ajoutés ici -->
                </div>
                
                <hr>
                
                <div class="text-end">
                    <p class="mb-1">Sous-total: <span id="receiptSubtotal"></span></p>
                    <p class="mb-1">Remise: <span id="receiptDiscount"></span></p>
                    <p class="mb-1">Taxes: <span id="receiptTax"></span></p>
                    <p class="mb-1 fw-bold">Total: <span id="receiptTotal"></span></p>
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



//------------------ SIDEBAR --------------------------------------------------------------------------------------------------
<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar bg-dark text-white shadow" id="sidebar" style="width: 250px; position: fixed; height: 100%; overflow-y: auto;">
        <div class="sidebar-header p-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Commerce POS</h5>
        </div>
        <div class="sidebar-menu p-3">
            <ul class="nav flex-column">
                <!-- Menu Items -->
                <?php
                $menuItems = [
                    ['dashboard.php', 'bi-speedometer2', 'Dashboard'],
                    ['pos.php', 'bi-cash-coin', 'Point de Vente'],
                    ['sales.php', 'bi-receipt', 'Ventes'],
                    ['expenses.php', 'bi-wallet2', 'Dépenses'],
                    ['reports.php', 'bi-graph-up', 'Rapports'],
                ];

                // Vérifier si l'utilisateur est un super administrateur
                if (isset($_SESSION['user']) && $_SESSION['user']['is_super_admin'] == 1) {
                    // Ajouter les pages supplémentaires pour les super administrateurs
                    $menuItems = array_merge($menuItems, [
                        ['products.php', 'bi-box-seam', 'Produits'],
                        ['categories.php', 'bi-tags', 'Catégories'],
                        ['agents.php', 'bi-people', 'Agents'],
                        ['settings.php', 'bi-gear', 'Paramètres'],
                    ]);
                }

                foreach ($menuItems as $item) {
                    $activeClass = $activePage === basename($item[0]) ? 'active' : '';
                    echo "
                    <li class='nav-item'>
                        <a class='nav-link d-flex align-items-center $activeClass' href='{$item[0]}'>
                            <i class='bi {$item[1]} me-2'></i>
                            <span>{$item[2]}</span>
                        </a>
                    </li>";
                }
                ?>
            </ul>
        </div>
        <div class="sidebar-footer p-3 border-top">
            <div class="d-flex align-items-center">
                <div class="avatar me-2">
                    <i class="bi bi-person-circle" style="font-size: 1.5rem;"></i>
                </div>
                <div>
                    <span><?= $_SESSION['user']['full_name'] ?? 'Admin' ?></span>
                    <small class="d-block text-muted"><?= $_SESSION['user']['is_super_admin'] ? 'Super Admin' : 'Admin' ?></small>
                </div>
            </div>
            <a class="btn btn-sm btn-outline-light w-100 mt-3" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
                <i class="bi bi-box-arrow-right me-1"></i> Déconnexion
            </a>
        </div>
    </div>

    
</div>

<?php if (!isset($_SESSION['user'])): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Connexion</a>
                        </li>
                    <?php endif; ?>

                    <?php
// sidebar.php
// Assurez-vous qu'il n'y a PAS d'espace ou de ligne vide ici
// <?php if (isset($_SESSION['user'])): 
//  if ($_SESSION['user']['is_super_admin'] == 1): 
// endif; 
// endif; 
?>

