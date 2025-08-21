$(document).ready(function() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Set today's date as default
    $('#expenseDate').val(new Date().toISOString().split('T')[0]);
    
    // Save expense
    $('#saveExpense').on('click', function() {
        const form = $('#expenseForm');
        if (form[0].checkValidity()) {
            // Simulate AJAX save
            $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span> Enregistrement...');
            
            setTimeout(() => {
                $('#addExpenseModal').modal('hide');
                showAlert('success', 'Dépense enregistrée avec succès!');
                form[0].reset();
                $(this).html('Enregistrer');
            }, 1500);
        } else {
            form[0].reportValidity();
        }
    });
    
    // Expense search
    $('#expensesSearch').on('keyup', function() {
        const value = $(this).val().toLowerCase();
        $('#expensesTable tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });
    
    // Export expenses
    $('#exportExpenses').on('click', function() {
        // In a real app, this would generate an Excel or CSV file
        showAlert('info', 'Export des dépenses en cours...');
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