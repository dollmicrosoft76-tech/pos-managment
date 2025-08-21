<?php
session_start();
$pageTitle = "Gestion des Agents";
$activePage = "agents";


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


// Connexion à la base de données
$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

// Gestion des requêtes
switch ($method) {
    case 'GET':
        // Récupérer tous les agents
        $search = $_GET['search'] ?? '';
        $query = "
            SELECT a.*, r.name as region_name 
            FROM admins a
            LEFT JOIN regions r ON a.region_id = r.id
            WHERE a.is_super_admin = 0
        ";

        if ($search) {
            $query .= " AND (a.full_name LIKE :search OR a.username LIKE :search OR a.email LIKE :search OR r.name LIKE :search)";
        }

        $stmt = $conn->prepare($query);
        if ($search) {
            $searchParam = "%" . $search . "%";
            $stmt->bindParam(':search', $searchParam);
        }
        $stmt->execute();
        $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        break;

    case 'POST':
        // Créer ou mettre à jour un agent
        $data = $_POST;

        if (isset($data['id'])) {
            // Mise à jour de l'agent
            $stmt = $conn->prepare("UPDATE admins SET username = :username, full_name = :full_name, email = :email, region_id = :region_id WHERE id = :id");
            $stmt->bindParam(':id', $data['id']);
        } else {
            // Vérifier si l'utilisateur existe déjà
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM admins WHERE username = :username OR email = :email");
            $stmt->bindParam(':username', $data['username']);
            $stmt->bindParam(':email', $data['email']);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result['count'] > 0) {
                $errorMessage = 'Ce nom d\'utilisateur ou email existe déjà';
            } else {
                // Hasher le mot de passe
                $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
                $data['is_super_admin'] = 0;

                $stmt = $conn->prepare("
                    INSERT INTO admins 
                    (username, password, full_name, email, is_super_admin, region_id) 
                    VALUES 
                    (:username, :password, :full_name, :email, :is_super_admin, :region_id)
                ");
            }
        }

        if (!isset($errorMessage)) {
            try {
                $params = [
                    ':username' => $data['username'],
                    ':full_name' => $data['full_name'],
                    ':email' => $data['email'],
                    ':region_id' => $data['region_id']
                ];
                
                if (isset($data['id'])) {
                    $params[':id'] = $data['id'];
                } else {
                    $params[':password'] = $data['password'];
                    $params[':is_super_admin'] = $data['is_super_admin'];
                }
                
                if ($stmt->execute($params)) {
                    $successMessage = isset($data['id']) ? 'Agent mis à jour avec succès' : 'Agent créé avec succès';
                } else {
                    $errorMessage = 'Erreur lors de la création ou mise à jour';
                }
            } catch (PDOException $e) {
                $errorMessage = 'Erreur base de données: ' . $e->getMessage();
            }
        }
        break;

    case 'DELETE':
        // Supprimer un agent
        parse_str(file_get_contents("php://input"), $deleteParams);
        if (isset($deleteParams['id'])) {
            try {
                $stmt = $conn->prepare("DELETE FROM admins WHERE id = :id AND is_super_admin = 0");
                $stmt->bindParam(':id', $deleteParams['id']);
                if ($stmt->execute()) {
                    $successMessage = 'Agent supprimé avec succès';
                } else {
                    $errorMessage = 'Erreur lors de la suppression';
                }
            } catch (PDOException $e) {
                $errorMessage = 'Erreur base de données: ' . $e->getMessage();
            }
        }
        break;

    default:
        http_response_code(405);
        $errorMessage = 'Méthode non autorisée';
        break;
}
?>

<div class="d-flex">
<main class="w-100">
    <div class="container-fluid">
        <!-- Header avec bouton d'action -->
        <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded shadow-sm">
            <div>
                <h1 class="h3 mb-0 text-primary"><i class="bi bi-people-fill me-2"></i>Gestion des Agents</h1>
                <p class="mb-0 text-muted">Gérez les comptes de vos agents commerciaux</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-sm btn-outline-primary" id="refreshDashboard">
                    <i class="bi bi-arrow-clockwise"></i> Actualiser
                </button>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAgentModal">
                    <i class="bi bi-plus-circle me-1"></i> Nouvel Agent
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

        <!-- Carte principale -->
        <div class="card border-0 shadow mb-4">
            <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold"><i class="bi bi-list-ul me-2"></i>Liste des Agents</h6>
                <form method="GET" class="d-flex">
                    <div class="input-group" >
                        <!-- <span class="input-group-text bg-white"><i class="bi bi-search"></i></span> -->
                        <input type="text" class="form-control" name="search" placeholder="Rechercher un agent..." value="<?= htmlspecialchars($search ?? '') ?>">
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
                                <th>Nom Complet</th>
                                <th>Identifiant</th>
                                <th>Email</th>
                                <th>Région</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($agents)): ?>
                                <?php foreach ($agents as $agent): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar me-3">
                                                    <span class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                        <?= strtoupper(substr($agent['full_name'], 0, 1)) ?>
                                                    </span>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($agent['full_name']); ?></h6>
                                                    <small class="text-muted">Créé le <?= date('d/m/Y', strtotime($agent['created_at'])) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($agent['username']); ?></td>
                                        <td><?= htmlspecialchars($agent['email']); ?></td>
                                        <td>
                                            <?php if ($agent['region_name']): ?>
                                                <span class="badge bg-info"><?= htmlspecialchars($agent['region_name']); ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Non assigné</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $agent['is_active'] ? 'success' : 'secondary' ?>">
                                                <?= $agent['is_active'] ? 'Actif' : 'Inactif' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editAgentModal<?= $agent['id']; ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger delete-agent" data-id="<?= $agent['id']; ?>">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Modal pour modifier l'agent -->
                                    <div class="modal fade" id="editAgentModal<?= $agent['id']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header bg-primary text-white">
                                                    <h5 class="modal-title">Modifier l'Agent</h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <form method="POST" action="agents.php">
                                                        <input type="hidden" name="id" value="<?= $agent['id']; ?>">
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label for="agentFullName" class="form-label">Nom Complet</label>
                                                                <input type="text" class="form-control" id="agentFullName" name="full_name" value="<?= htmlspecialchars($agent['full_name']); ?>" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label for="agentUsername" class="form-label">Nom d'utilisateur</label>
                                                                <input type="text" class="form-control" id="agentUsername" name="username" value="<?= htmlspecialchars($agent['username']); ?>" required>
                                                            </div>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-md-6 mb-3">
                                                                <label for="agentEmail" class="form-label">Email</label>
                                                                <input type="email" class="form-control" id="agentEmail" name="email" value="<?= htmlspecialchars($agent['email']); ?>" required>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label for="agentRegion" class="form-label">Région</label>
                                                                <select class="form-select" id="agentRegion" name="region_id" required>
                                                                    <option value="">Sélectionner une région</option>
                                                                    <?php
                                                                    $regionStmt = $conn->prepare("SELECT * FROM regions");
                                                                    $regionStmt->execute();
                                                                    $regions = $regionStmt->fetchAll(PDO::FETCH_ASSOC);
                                                                    foreach ($regions as $region): ?>
                                                                        <option value="<?= $region['id']; ?>" <?= $region['id'] == $agent['region_id'] ? 'selected' : ''; ?>>
                                                                            <?= htmlspecialchars($region['name']); ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </select>
                                                            </div>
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
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="bi bi-people display-4 text-muted mb-3"></i>
                                            <h5 class="text-muted">Aucun agent trouvé</h5>
                                            <?php if ($search): ?>
                                                <a href="agents.php" class="btn btn-sm btn-outline-primary mt-2">Réinitialiser la recherche</a>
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

<!-- Modal pour ajouter un agent -->
<div class="modal fade" id="addAgentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Ajouter un Nouvel Agent</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="agents.php" id="addAgentForm">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="agentFullName" class="form-label">Nom Complet</label>
                            <input type="text" class="form-control" id="agentFullName" name="full_name" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="agentUsername" class="form-label">Nom d'utilisateur</label>
                            <input type="text" class="form-control" id="agentUsername" name="username" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="agentEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="agentEmail" name="email" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="agentRegion" class="form-label">Région</label>
                            <select class="form-select" id="agentRegion" name="region_id" required>
                                <option value="">Sélectionner une région</option>
                                <?php
                                $regionStmt = $conn->prepare("SELECT * FROM regions");
                                $regionStmt->execute();
                                $regions = $regionStmt->fetchAll(PDO::FETCH_ASSOC);
                                foreach ($regions as $region): ?>
                                    <option value="<?= $region['id']; ?>"><?= htmlspecialchars($region['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="agentPassword" class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" id="agentPassword" name="password" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="agentPasswordConfirm" class="form-label">Confirmer le mot de passe</label>
                            <input type="password" class="form-control" id="agentPasswordConfirm" required>
                        </div>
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

<script>
// Suppression via AJAX
document.querySelectorAll('.delete-agent').forEach(button => {
    button.addEventListener('click', function() {
        const agentId = this.getAttribute('data-id');
        if (confirm('Êtes-vous sûr de vouloir supprimer cet agent ?')) {
            fetch('agents.php', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${agentId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Erreur lors de la suppression');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Une erreur est survenue');
            });
        }
    });
});

// Validation du formulaire d'ajout
document.getElementById('addAgentForm').addEventListener('submit', function(e) {
    const password = document.getElementById('agentPassword').value;
    const confirmPassword = document.getElementById('agentPasswordConfirm').value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Les mots de passe ne correspondent pas');
    }
});

// Actualisation du dashboard
document.getElementById('refreshDashboard').addEventListener('click', function() {
        window.location.reload();
    });
</script>

<?php
require_once 'includes/footer.php';
?>