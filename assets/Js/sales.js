$(document).ready(function() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Sale cart
    let saleCart = [];
    
    // Add product to sale
    $('.add-to-sale').on('click', function() {
        const productCard = $(this).closest('.product-card');
        const productName = productCard.find('.card-title').text();
        const productPrice = parseFloat(productCard.find('.card-text').text().replace(/[^0-9.]/g, ''));
        
        const existingItem = saleCart.find(item => item.name === productName);
        
        if (existingItem) {
            existingItem.quantity += 1;
            existingItem.total = existingItem.quantity * existingItem.price;
        } else {
            saleCart.push({
                name: productName,
                price: productPrice,
                quantity: 1,
                total: productPrice
            });
        }
        
        updateSaleCart();
    });
    
    // Update sale cart display
    function updateSaleCart() {
        $('#saleCartItems').empty();
        let subtotal = 0;
        
        saleCart.forEach((item, index) => {
            subtotal += item.total;
            
            $('#saleCartItems').append(`
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="mb-0">${item.name}</h6>
                        <small>${item.price.toLocaleString()} FCFA x ${item.quantity}</small>
                    </div>
                    <div class="d-flex align-items-center">
                        <span class="fw-bold me-2">${item.total.toLocaleString()} FCFA</span>
                        <button class="btn btn-sm btn-outline-danger remove-sale-item" data-index="${index}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            `);
        });
        
        const discount = parseFloat($('#saleDiscount').val()) || 0;
        const discountAmount = subtotal * (discount / 100);
        const tax = subtotal * 0.18; // 18% tax
        const total = subtotal - discountAmount + tax;
        
        $('#saleSubtotal').text(subtotal.toLocaleString() + ' FCFA');
        $('#saleTax').text(tax.toLocaleString() + ' FCFA');
        $('#saleTotal').text(total.toLocaleString() + ' FCFA');
        
        // Update change if amount received is entered
        if ($('#saleAmountReceived').val() > 0) {
            calculateChange();
        }
    }
    
    // Remove item from sale
    $(document).on('click', '.remove-sale-item', function() {
        const index = $(this).data('index');
        saleCart.splice(index, 1);
        updateSaleCart();
    });
    
    // Calculate change
    function calculateChange() {
        const amountReceived = parseFloat($('#saleAmountReceived').val()) || 0;
        const total = parseFloat($('#saleTotal').text().replace(/[^0-9.]/g, ''));
        
        if (amountReceived >= total) {
            const change = amountReceived - total;
            $('#saleChangeAmount').text(change.toLocaleString() + ' FCFA');
            $('#changeField').show();
        } else {
            $('#changeField').hide();
        }
    }
    
    // Payment method change
    $('#salePaymentMethod').on('change', function() {
        if ($(this).val() === 'cash') {
            $('#cashPaymentField').show();
        } else {
            $('#cashPaymentField').hide();
            $('#changeField').hide();
        }
    });
    
    // Amount received change
    $('#saleAmountReceived').on('input', calculateChange);
    
    // Discount change
    $('#saleDiscount').on('input', updateSaleCart);
    
    // Complete sale
    $('#completeSaleBtn').on('click', function() {
        if (saleCart.length === 0) {
            alert('Veuillez ajouter des produits à la vente');
            return;
        }
        
        $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span> Enregistrement...');
        
        // Simulate AJAX request
        setTimeout(() => {
            $('#newSaleModal').modal('hide');
            showAlert('success', 'Vente enregistrée avec succès!');
            saleCart = [];
            updateSaleCart();
            $(this).html('<i class="bi bi-check-circle me-1"></i> Finaliser la Vente');
        }, 1500);
    });
    
    // Apply custom date range
    $('#applyDateRange').on('click', function() {
        const startDate = $('#startDate').val();
        const endDate = $('#endDate').val();
        
        if (!startDate || !endDate) {
            alert('Veuillez sélectionner une période valide');
            return;
        }
        
        $('#customDateModal').modal('hide');
        $('#salesPeriodDropdown').html(
            `<i class="bi bi-calendar-range me-1"></i> ${formatDate(startDate)} - ${formatDate(endDate)}`
        );
        
        // In a real app, you would reload data for the selected period
        showAlert('info', `Affichage des ventes du ${formatDate(startDate)} au ${formatDate(endDate)}`);
    });
    
    // Helper function to format date
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('fr-FR');
    }
    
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