<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-5">
    <div class="container-fluid px-4">
        <!-- Logo et nom de l'application -->
        <a href="dashboard.php" class="navbar-brand d-flex align-items-center">
            <i class="bi bi-shop-window me-2" style="font-size: 1.8rem;"></i>
            <span class="fw-bold fs-3">Commerce POS</span>
        </a>
        
        <!-- Bouton toggle pour mobile -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <!-- Contenu de la navbar -->
        <div class="collapse navbar-collapse" id="mainNavbar">
            <!-- Menu principal -->
            <ul class="navbar-nav me-auto">
                <?php if (isset($_SESSION['user'])): ?>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center py-3 px-3" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-2"></i>
                            <span>Tableau de bord</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center py-3 px-3" href="pos.php">
                            <i class="bi bi-cash-stack me-2"></i>
                            <span>Point de vente</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center py-3 px-3" href="sales.php">
                            <i class="bi bi-receipt-cutoff me-2"></i>
                            <span>Ventes</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center py-3 px-3" href="expenses.php">
                            <i class="bi bi-wallet2 me-2"></i>
                            <span>Dépenses</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link d-flex align-items-center py-3 px-3" href="reports.php">
                            <i class="bi bi-bar-chart-line me-2"></i>
                            <span>Rapports</span>
                        </a>
                    </li>
                    
                    <?php if ($_SESSION['user']['is_super_admin'] == 1): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center py-3 px-3" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-gear me-2"></i>
                                <span>Administration</span>
                            </a>
                            <ul class="dropdown-menu shadow">
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="products.php">
                                        <i class="bi bi-box-seam me-2"></i>
                                        Produits
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="categories.php">
                                        <i class="bi bi-tags me-2"></i>
                                        Catégories
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="agents.php">
                                        <i class="bi bi-people-fill me-2"></i>
                                        Agents
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="settings.php">
                                        <i class="bi bi-sliders me-2"></i>
                                        Paramètres
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>
            
            <!-- Menu utilisateur -->
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center py-2 px-3" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <div class="avatar bg-white text-primary fw-bold me-2">
                            <?= strtoupper(substr($_SESSION['user']['full_name'] ?? 'A', 0, 1)) ?>
                        </div>
                        <span class="d-none d-lg-inline"><?= $_SESSION['user']['full_name'] ?? 'Admin' ?></span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end shadow">
                        <a class="dropdown-item d-flex align-items-center" href="">
                            <i class="bi bi-person me-2"></i>
                            Profil
                        </a>
                    <?php if ($_SESSION['user']['is_super_admin'] == 1): ?>
                        <a class="dropdown-item d-flex align-items-center" href="settings.php">
                            <i class="bi bi-gear me-2"></i>
                            Paramètres
                        </a>
                     <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item d-flex align-items-center text-danger" href="#" data-bs-toggle="modal" data-bs-target="#logoutModal">
                            <i class="bi bi-box-arrow-right me-2"></i>
                            Déconnexion
                        </a>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Modal de déconnexion -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Confirmation de déconnexion</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center">
                    <i class="bi bi-question-circle text-primary fs-3 me-3"></i>
                    <p class="mb-0">Êtes-vous sûr de vouloir vous déconnecter de votre session ?</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <a href="logout.php" class="btn btn-danger">
                    <i class="bi bi-box-arrow-right me-1"></i> Déconnexion
                </a>
            </div>
        </div>
    </div>
</div>

<style>
    /* Styles personnalisés */
    .navbar {
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
        transition: all 0.3s;
    }
    
    .avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
    }
    
    .nav-link {
        border-radius: 0.375rem;
        transition: all 0.2s;
    }
    
    .nav-link:hover {
        background-color: rgba(255, 255, 255, 0.1);
    }
    
    .dropdown-menu {
        border: none;
        min-width: 220px;
    }
    
    @media (max-width: 991.98px) {
        .navbar-collapse {
            padding-top: 1rem;
        }
        
        .nav-item {
            margin-bottom: 0.25rem;
        }
    }
</style>

<script>
    // Ajout d'un effet de rétrécissement lors du défilement
    window.addEventListener('scroll', function() {
        const navbar = document.querySelector('.navbar');
        if (window.scrollY > 50) {
            navbar.style.paddingTop = '0.25rem';
            navbar.style.paddingBottom = '0.25rem';
        } else {
            navbar.style.paddingTop = '0.5rem';
            navbar.style.paddingBottom = '0.5rem';
        }
    });
</script>