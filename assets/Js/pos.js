$(document).ready(function() {
    let cart = [];
    const taxRate = 0.18; // 18% tax

    // Initialize product search
    $('#productSearch').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('.product-item').each(function() {
            const productName = $(this).data('name').toLowerCase();
            $(this).toggle(productName.includes(searchTerm));
        });
    });

    // Open barcode scanner modal
    $('#scanBarcodeBtn').on('click', function() {
        $('#barcodeScannerModal').modal('show');
        // In a real app, you would initialize the barcode scanner here
    });

    // Search product by barcode
    $('#searchBarcodeBtn').on('click', function() {
        const barcode = $('#manualBarcodeInput').val().trim();
        if (barcode) {
            // Simulate barcode search - in real app, this would be an AJAX call
            const product = $(`.product-item[data-barcode="${barcode}"]`);
            if (product.length) {
                addToCart(
                    product.data('id'), 
                    product.data('name'), 
                    product.data('price'),
                    product.data('barcode')
                );
                $('#barcodeScannerModal').modal('hide');
                $('#manualBarcodeInput').val('');
            } else {
                alert('Produit non trouvé!');
            }
        }
    });

    // Add product to cart
    $('.add-to-cart').on('click', function() {
        const productItem = $(this).closest('.product-item');
        addToCart(
            productItem.data('id'),
            productItem.data('name'),
            productItem.data('price'),
            productItem.data('barcode')
        );
    });

    function addToCart(productId, productName, productPrice, barcode = '') {
        const existingItem = cart.find(item => item.id === productId);

        if (existingItem) {
            existingItem.quantity += 1;
            existingItem.total = existingItem.quantity * existingItem.price;
        } else {
            cart.push({
                id: productId,
                name: productName,
                price: parseFloat(productPrice),
                quantity: 1,
                total: parseFloat(productPrice),
                barcode: barcode
            });
        }

        updateCart();
    }

    // Update cart display
    function updateCart() {
        const $cartItems = $('#cartItems');
        $cartItems.empty();

        if (cart.length === 0) {
            $cartItems.html(`
                <div class="text-center text-muted py-5">
                    <i class="bi bi-cart-x" style="font-size: 2rem;"></i>
                    <p class="mt-2">Votre panier est vide</p>
                </div>
            `);
        } else {
            cart.forEach((item, index) => {
                $cartItems.append(`
                    <div class="cart-item" data-index="${index}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0">${item.name}</h6>
                                <small>${item.price.toLocaleString()} FCFA x ${item.quantity}</small>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="fw-bold me-2">${item.total.toLocaleString()} FCFA</span>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-secondary decrease-qty" ${item.quantity <= 1 ? 'disabled' : ''}>
                                        <i class="bi bi-dash"></i>
                                    </button>
                                    <button class="btn btn-outline-secondary quantity-display" disabled>
                                        ${item.quantity}
                                    </button>
                                    <button class="btn btn-outline-secondary increase-qty">
                                        <i class="bi bi-plus"></i>
                                    </button>
                                </div>
                                <button class="btn btn-sm btn-outline-danger ms-2 remove-item">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `);
            });
        }

        updateCartSummary();
    }

    // Update cart summary (totals)
    function updateCartSummary() {
        const subtotal = cart.reduce((sum, item) => sum + item.total, 0);
        const discountPercentage = parseInt($('#cartDiscount').val()) || 0;
        const discountAmount = subtotal * (discountPercentage / 100);
        const taxAmount = (subtotal - discountAmount) * taxRate;
        const total = subtotal - discountAmount + taxAmount;

        $('#cartSubtotal').text(subtotal.toLocaleString() + ' FCFA');
        $('#cartDiscountAmount').text(discountAmount.toLocaleString() + ' FCFA');
        $('#cartTax').text(taxAmount.toLocaleString() + ' FCFA');
        $('#cartTotal').text(total.toLocaleString() + ' FCFA');

        // Update change if amount received is entered
        if ($('#paymentMethod').val() === 'cash') {
            calculateChange();
        }
    }

    // Calculate change for cash payment
    function calculateChange() {
        const amountReceived = parseFloat($('#amountReceived').val()) || 0;
        const total = parseFloat($('#cartTotal').text().replace(/[^0-9.]/g, ''));

        if (amountReceived >= total) {
            const change = amountReceived - total;
            $('#changeAmount').text(change.toLocaleString() + ' FCFA');
            $('#changeSection').removeClass('d-none');
        } else {
            $('#changeSection').addClass('d-none');
        }
    }

    // Handle quantity changes
    $(document).on('click', '.decrease-qty', function() {
        const $item = $(this).closest('.cart-item');
        const index = $item.data('index');
        
        if (cart[index].quantity > 1) {
            cart[index].quantity -= 1;
            cart[index].total = cart[index].quantity * cart[index].price;
            updateCart();
        }
    });

    $(document).on('click', '.increase-qty', function() {
        const $item = $(this).closest('.cart-item');
        const index = $item.data('index');
        
        cart[index].quantity += 1;
        cart[index].total = cart[index].quantity * cart[index].price;
        updateCart();
    });

    // Handle item removal
    $(document).on('click', '.remove-item', function() {
        const $item = $(this).closest('.cart-item');
        const index = $item.data('index');
        
        cart.splice(index, 1);
        updateCart();
    });

    // Handle discount change
    $('#cartDiscount').on('input', function() {
        let discount = parseInt($(this).val()) || 0;
        
        if (discount < 0) $(this).val(0);
        if (discount > 100) $(this).val(100);
        
        updateCartSummary();
    });

    // Handle payment method change
    $('#paymentMethod').on('change', function() {
        if ($(this).val() === 'cash') {
            $('#cashPaymentSection').removeClass('d-none');
            calculateChange();
        } else {
            $('#cashPaymentSection').addClass('d-none');
            $('#changeSection').addClass('d-none');
        }
    });

    // Handle amount received change
    $('#amountReceived').on('input', calculateChange);

    // Complete sale
    $('#completeSaleBtn').on('click', function() {
        if (cart.length === 0) {
            alert('Veuillez ajouter des produits au panier');
            return;
        }

        const paymentMethod = $('#paymentMethod').val();
        const amountReceived = parseFloat($('#amountReceived').val()) || 0;
        const total = parseFloat($('#cartTotal').text().replace(/[^0-9.]/g, ''));
        
        if (paymentMethod === 'cash' && amountReceived < total) {
            alert('Le montant reçu est inférieur au total');
            return;
        }

        // Show receipt
        generateReceipt();
        $('#receiptModal').modal('show');
    });

    // Generate receipt content
    function generateReceipt() {
        const subtotal = cart.reduce((sum, item) => sum + item.total, 0);
        const discountPercentage = parseInt($('#cartDiscount').val()) || 0;
        const discountAmount = subtotal * (discountPercentage / 100);
        const taxAmount = (subtotal - discountAmount) * taxRate;
        const total = subtotal - discountAmount + taxAmount;
        const paymentMethod = $('#paymentMethod').val();
        const amountReceived = parseFloat($('#amountReceived').val()) || 0;
        const change = paymentMethod === 'cash' ? (amountReceived - total) : 0;

        // Add items to receipt
        const $receiptItems = $('#receiptItems');
        $receiptItems.empty();
        
        cart.forEach(item => {
            $receiptItems.append(`
                <div class="d-flex justify-content-between mb-1">
                    <span>${item.name} x${item.quantity}</span>
                    <span>${item.total.toLocaleString()} FCFA</span>
                </div>
            `);
        });

        // Update totals
        $('#receiptSubtotal').text(subtotal.toLocaleString() + ' FCFA');
        $('#receiptDiscount').text(discountAmount.toLocaleString() + ' FCFA');
        $('#receiptTax').text(taxAmount.toLocaleString() + ' FCFA');
        $('#receiptTotal').text(total.toLocaleString() + ' FCFA');
        $('#receiptPaymentMethod').text(
            paymentMethod === 'cash' ? 'Espèces' : 
            paymentMethod === 'card' ? 'Carte Bancaire' : 'Mobile Money'
        );

        if (paymentMethod === 'cash') {
            $receiptItems.append(`
                <div class="d-flex justify-content-between mb-1">
                    <span>Montant Reçu:</span>
                    <span>${amountReceived.toLocaleString()} FCFA</span>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span>Monnaie:</span>
                    <span>${change.toLocaleString()} FCFA</span>
                </div>
            `);
        }
    }

    // Print receipt
    $('#printReceiptBtn').on('click', function() {
        const receiptContent = $('#receiptContent').html();
        const printWindow = window.open('', '', 'width=320,height=600');
        
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Reçu de Vente</title>
                <style>
                    body { font-family: Arial, sans-serif; font-size: 12px; padding: 10px; }
                    h5 { font-size: 14px; margin: 5px 0; }
                    .small { font-size: 10px; }
                    hr { border-top: 1px dashed #000; margin: 5px 0; }
                    .text-center { text-align: center; }
                    .fw-bold { font-weight: bold; }
                </style>
            </head>
            <body>
                ${receiptContent}
                <script>
                    window.onload = function() {
                        window.print();
                        setTimeout(function() { window.close(); }, 1000);
                    };
                </script>
            </body>
            </html>
        `);
        
        printWindow.document.close();
    });

    // Clear cart after printing receipt
    $('#receiptModal').on('hidden.bs.modal', function() {
        cart = [];
        updateCart();
        $('#cartDiscount').val(0);
        $('#paymentMethod').val('cash');
        $('#amountReceived').val(0);
        $('#changeSection').addClass('d-none');
    });
});