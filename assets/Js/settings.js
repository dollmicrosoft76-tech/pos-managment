$(document).ready(function() {
    // Save general settings
    $('#generalSettingsForm').on('submit', function(e) {
        e.preventDefault();
        
        // Simulate save
        $(this).find('button[type="submit"]').html('<span class="spinner-border spinner-border-sm" role="status"></span>');
        
        setTimeout(() => {
            showAlert('success', 'Paramètres généraux enregistrés avec succès!');
            $(this).find('button[type="submit"]').html('Enregistrer');
        }, 1500);
    });
    
    // Save financial settings
    $('#financialSettingsForm').on('submit', function(e) {
        e.preventDefault();
        
        // Simulate save
        $(this).find('button[type="submit"]').html('<span class="spinner-border spinner-border-sm" role="status"></span>');
        
        setTimeout(() => {
            showAlert('success', 'Paramètres financiers enregistrés avec succès!');
            $(this).find('button[type="submit"]').html('Enregistrer');
        }, 1500);
    });
    
    // Create backup
    $('#backupBtn').on('click', function() {
        $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span> Création...');
        
        setTimeout(() => {
            showAlert('success', 'Sauvegarde créée avec succès!');
            $(this).html('<i class="bi bi-database me-1"></i> Créer Sauvegarde');
            
            // In a real app, this would download the backup file
            // window.location.href = 'api/create_backup.php';
        }, 2000);
    });
    
    // Reset test data
    $('#resetTestDataBtn').on('click', function() {
        if (confirm('Êtes-vous sûr de vouloir réinitialiser les données de test? Cette action est irréversible.')) {
            $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span> Réinitialisation...');
            
            setTimeout(() => {
                showAlert('success', 'Données de test réinitialisées avec succès!');
                $(this).html('<i class="bi bi-arrow-counterclockwise me-1"></i> Réinitialiser Données Test');
            }, 2500);
        }
    });
    
    // Delete all data
    $('#deleteAllDataBtn').on('click', function() {
        if (confirm('ATTENTION: Cette action supprimera TOUTES les données. Êtes-vous absolument sûr?')) {
            $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span> Suppression...');
            
            setTimeout(() => {
                showAlert('danger', 'Toutes les données ont été supprimées!');
                $(this).html('<i class="bi bi-trash me-1"></i> Supprimer Toutes les Données');
            }, 3000);
        }
    });
    
    // Show alert function
    function showAlert(type, message) {
        const alert = $(`
            <div class="alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3" role="alert" style="z-index: 9999;">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `);
        $('body').append(alert);
        setTimeout(() => alert.alert('close'), 3000);
    }
});x