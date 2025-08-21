$(document).ready(function() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Generate barcode
    $('#generateBarcode').on('click', function() {
        const randomBarcode = 'PROD' + Math.floor(1000 + Math.random() * 9000);
        $('#productBarcode').val(randomBarcode);
    });
    
    // Save product
    $('#saveProduct').on('click', function() {
        const form = $('#productForm');
        if (form[0].checkValidity()) {
            // Simulate AJAX save
            setTimeout(() => {
                $('#addProductModal').modal('hide');
                showAlert('success', 'Produit enregistré avec succès!');
                form[0].reset();
            }, 1000);
        } else {
            form[0].reportValidity();
        }
    });
    
    // Product search
    $('#productSearch').on('keyup', function() {
        const value = $(this).val().toLowerCase();
        $('#productsTable tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });
    
    // Export products
    $('#exportProducts').on('click', function() {
        // In a real app, this would generate an Excel or CSV file
        showAlert('info', 'Export des produits en cours...');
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
    
    // Initialize DataTable (if using the library)
    if ($.fn.DataTable) {
        $('#productsTable').DataTable({
            responsive: true,
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
            }
        });
    }
});