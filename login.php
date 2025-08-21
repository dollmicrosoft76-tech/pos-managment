<?php
    session_start();
    $pageTitle = "Connexion";
    require_once 'includes/header.php';
    require_once 'config/database.php';

    $message = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = $_POST['username'];
        $password = $_POST['password'];

        // Connexion à la base de données
        $db = new Database();
        $conn = $db->getConnection();

        // Requête pour récupérer l'administrateur
        $stmt = $conn->prepare("SELECT * FROM admins WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin && password_verify($password, $admin['password'])) {
            // Authentification réussie
            $_SESSION['user'] = $admin;
            header("Location: dashboard.php");
            exit();
        } else {
            $message = 'Nom d\'utilisateur ou mot de passe incorrect.';
        }
    }
?>

<div class="container-fluid vh-100 d-flex justify-content-center align-items-center" style="background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);">
    <div class="login-container container p-0 shadow-lg" style="max-width: 450px; border-radius: 10px; overflow: hidden;">
        <!-- En-tête avec fond coloré -->
        <div class="bg-primary text-white p-4 text-center">
            <i class="bi bi-shop-window" style="font-size: 2.5rem;"></i>
            <h2 class="m-2 fw-bold">Commerce POS</h2>
            <p class="mb-0 opacity-75">Système de point de vente professionnel</p>
        </div>

        <!-- Carte de formulaire -->
        <div class="bg-white p-4">
            <!-- Affichage du message d'erreur -->
            <?php if ($message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="POST" class="needs-validation" novalidate>
                <div class="mb-3">
                    <label for="username" class="form-label fw-bold">Nom d'utilisateur</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person text-primary"></i></span>
                        <input type="text" class="form-control border-start-0" id="username" name="username" placeholder="Entrez votre nom d'utilisateur" required>
                        <div class="invalid-feedback">
                            Veuillez entrer votre nom d'utilisateur.
                        </div>
                    </div>
                </div>

                  <div class="mb-3">
                    <label for="password" class="form-label fw-bold">Mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock text-primary"></i></span>
                        <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="••••••••" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="bi bi-eye"></i>
                        </button>
                        <div class="invalid-feedback">
                            Veuillez entrer votre mot de passe.
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="rememberMe">
                        <label class="form-check-label" for="rememberMe">Se souvenir de moi</label>
                    </div>
                    <a href="#" class="text-decoration-none text-secondary small">Mot de passe oublié?</a>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 rounded-3 fw-bold">
                    <i class="bi bi-box-arrow-in-right me-2"></i> Se connecter
                </button>
            </form>
        </div>

        <!-- Pied de page -->
        <div class="bg-light p-3 text-center">
            <p class="text-muted mb-0">© 2025 Commerce POS. Tous droits réservés.</p>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fonctionnalité pour afficher/masquer le mot de passe
    const togglePassword = document.querySelector('.toggle-password');
    const password = document.getElementById('password');
    
    if (togglePassword && password) {
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.innerHTML = type === 'password' ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
        });
    }

    // Validation du formulaire
    const form = document.querySelector('.needs-validation');
    if (form) {
        form.addEventListener('submit', function(event) {
            if (!this.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            this.classList.add('was-validated');
        }, false);
    }
});
</script>