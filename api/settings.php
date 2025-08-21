<?php
header('Content-Type: application/json');
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

checkAuthentication();

// Seul l'admin principal peut accéder à ces paramètres
if (!isSuperAdmin()) {
    http_response_code(403);
    echo json_encode(['message' => 'Accès non autorisé']);
    exit;
}

$db = new Database();
$conn = $db->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Récupérer les paramètres
        $settings = [];
        
        // Paramètres généraux
        $stmt = $conn->query("SELECT * FROM settings WHERE type = 'general'");
        $settings['general'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Paramètres financiers
        $stmt = $conn->query("SELECT * FROM settings WHERE type = 'financial'");
        $settings['financial'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode($settings);
        break;
        
    case 'POST':
        // Mettre à jour les paramètres
        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            $conn->beginTransaction();
            
            // Supprimer les anciens paramètres
            $stmt = $conn->prepare("DELETE FROM settings WHERE type = :type");
            
            // Enregistrer les paramètres généraux
            $stmt->execute([':type' => 'general']);
            foreach ($data['general'] as $setting) {
                $stmt = $conn->prepare("
                    INSERT INTO settings (name, value, type) 
                    VALUES (:name, :value, 'general')
                ");
                $stmt->execute($setting);
            }
            
            // Enregistrer les paramètres financiers
            $stmt->execute([':type' => 'financial']);
            foreach ($data['financial'] as $setting) {
                $stmt = $conn->prepare("
                    INSERT INTO settings (name, value, type) 
                    VALUES (:name, :value, 'financial')
                ");
                $stmt->execute($setting);
            }
            
            $conn->commit();
            echo json_encode(['message' => 'Paramètres mis à jour avec succès']);
        } catch (Exception $e) {
            $conn->rollBack();
            http_response_code(400);
            echo json_encode(['message' => 'Erreur: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Sauvegarde de la base de données
        $backupFile = 'backups/backup_' . date('Y-m-d_H-i-s') . '.sql';
        
        // Commande pour sauvegarder MySQL (à adapter selon votre configuration)
        $command = "mysqldump --user=root --password= --host=localhost commerce_system > $backupFile";
        system($command, $output);
        
        if ($output === 0) {
            echo json_encode([
                'success' => true,
                'file' => $backupFile,
                'message' => 'Sauvegarde créée avec succès'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Erreur lors de la sauvegarde'
            ]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['message' => 'Méthode non autorisée']);
        break;
}