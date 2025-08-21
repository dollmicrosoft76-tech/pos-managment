$(document).ready(function() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Category search
    $('#categorySearch').on('keyup', function() {
        const value = $(this).val().toLowerCase();
        $('#categoriesTable tbody tr').filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
        });
    });
    
    // Save new category
    $('#saveCategory').on('click', function() {
        const form = $('#categoryForm');
        if (form[0].checkValidity()) {
            // Simulate save
            $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span>');
            
            setTimeout(() => {
                $('#addCategoryModal').modal('hide');
                showAlert('success', 'Catégorie ajoutée avec succès!');
                form[0].reset();
                $(this).html('Enregistrer');
                
                // In a real app, you would reload the categories table
            }, 1500);
        } else {
            form[0].reportValidity();
        }
    });
    
    // Edit category
    $(document).on('click', '.edit-category', function() {
        const row = $(this).closest('tr');
        const name = row.find('td:eq(0) span').text();
        const description = row.find('td:eq(1)').text();
        const color = row.find('.category-color').css('background-color');
        
        // Convert RGB to HEX
        const rgb = color.match(/^rgb\((\d+),\s*(\d+),\s*(\d+)\)$/);
        const hex = rgb ? "#" + 
            ("0" + parseInt(rgb[1], 10).toString(16)).slice(-2) +
            ("0" + parseInt(rgb[2], 10).toString(16)).slice(-2) +
            ("0" + parseInt(rgb[3], 10).toString(16)).slice(-2) : color;
        
        $('#editCategoryId').val('1'); // In real app, use actual ID
        $('#editCategoryName').val(name);
        $('#editCategoryDescription').val(description);
        $('#editCategoryColor').val(hex);
        
        $('#editCategoryModal').modal('show');
    });
    
    // Update category
    $('#updateCategory').on('click', function() {
        const form = $('#editCategoryForm');
        if (form[0].checkValidity()) {
            // Simulate update
            $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span>');
            
            setTimeout(() => {
                $('#editCategoryModal').modal('hide');
                showAlert('success', 'Catégorie mise à jour avec succès!');
                $(this).html('Mettre à jour');
                
                // In a real app, you would update the row in the table
            }, 1500);
        } else {
            form[0].reportValidity();
        }
    });
    
    // Delete category
    $(document).on('click', '.delete-category', function() {
        if (confirm('Êtes-vous sûr de vouloir supprimer cette catégorie? Les produits associés ne seront pas supprimés.')) {
            // Simulate delete
            const row = $(this).closest('tr');
            row.fadeOut(300, function() {
                row.remove();
                showAlert('success', 'Catégorie supprimée avec succès!');
            });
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
});