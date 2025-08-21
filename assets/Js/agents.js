$(document).ready(function() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Save agent
    $('#saveAgent').on('click', function() {
        const form = $('#agentForm');
        
        // Validate passwords match
        if ($('#agentPassword').val() !== $('#agentConfirmPassword').val()) {
            alert('Les mots de passe ne correspondent pas');
            return;
        }
        
        if (form[0].checkValidity()) {
            // Simulate AJAX save
            $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span> Enregistrement...');
            
            setTimeout(() => {
                $('#addAgentModal').modal('hide');
                showAlert('success', 'Agent enregistré avec succès!');
                form[0].reset();
                $(this).html('Enregistrer');
            }, 1500);
        } else {
            form[0].reportValidity();
        }
    });
    
    // Agent search
    $('#agentSearch').on('keyup', function() {
        const value = $(this).val().toLowerCase();
        $('#agentsTable tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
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
});