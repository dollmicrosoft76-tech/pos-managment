$(document).ready(function() {
    // Sales vs Expenses Chart
    const salesExpensesCtx = document.getElementById('salesExpensesChart').getContext('2d');
    const salesExpensesChart = new Chart(salesExpensesCtx, {
        type: 'bar',
        data: {
            labels: ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'],
            datasets: [{
                label: 'Ventes',
                data: [750000, 850000, 950000, 900000],
                backgroundColor: 'rgba(78, 115, 223, 0.8)',
                borderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 1
            },
            {
                label: 'Dépenses',
                data: [300000, 350000, 400000, 200000],
                backgroundColor: 'rgba(220, 53, 69, 0.8)',
                borderColor: 'rgba(220, 53, 69, 1)',
                borderWidth: 1
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.parsed.y.toLocaleString() + ' FCFA';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString() + ' FCFA';
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // Top Products Chart
    const topProductsCtx = document.getElementById('topProductsChart').getContext('2d');
    const topProductsChart = new Chart(topProductsCtx, {
        type: 'doughnut',
        data: {
            labels: ['Produit 1', 'Produit 2', 'Produit 3', 'Produit 4', 'Produit 5'],
            datasets: [{
                data: [250000, 180000, 150000, 120000, 100000],
                backgroundColor: [
                    'rgba(78, 115, 223, 0.8)',
                    'rgba(28, 200, 138, 0.8)',
                    'rgba(253, 126, 20, 0.8)',
                    'rgba(54, 185, 204, 0.8)',
                    'rgba(108, 117, 125, 0.8)'
                ],
                hoverBackgroundColor: [
                    'rgba(78, 115, 223, 1)',
                    'rgba(28, 200, 138, 1)',
                    'rgba(253, 126, 20, 1)',
                    'rgba(54, 185, 204, 1)',
                    'rgba(108, 117, 125, 1)'
                ],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.raw.toLocaleString() + ' FCFA';
                        }
                    }
                }
            },
            cutout: '70%',
        },
    });

    // Expenses by Category Chart
    const expensesCategoryCtx = document.getElementById('expensesCategoryChart').getContext('2d');
    const expensesCategoryChart = new Chart(expensesCategoryCtx, {
        type: 'pie',
        data: {
            labels: ['Fournitures', 'Transport', 'Salaires', 'Loyer', 'Divers'],
            datasets: [{
                data: [150000, 100000, 500000, 300000, 200000],
                backgroundColor: [
                    'rgba(78, 115, 223, 0.8)',
                    'rgba(28, 200, 138, 0.8)',
                    'rgba(253, 126, 20, 0.8)',
                    'rgba(220, 53, 69, 0.8)',
                    'rgba(108, 117, 125, 0.8)'
                ],
                hoverBackgroundColor: [
                    'rgba(78, 115, 223, 1)',
                    'rgba(28, 200, 138, 1)',
                    'rgba(253, 126, 20, 1)',
                    'rgba(220, 53, 69, 1)',
                    'rgba(108, 117, 125, 1)'
                ],
                hoverBorderColor: "rgba(234, 236, 244, 1)",
            }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.raw.toLocaleString() + ' FCFA';
                        }
                    }
                }
            },
        },
    });

    // Apply custom date range
    $('#applyReportDateRange').on('click', function() {
        const startDate = $('#reportStartDate').val();
        const endDate = $('#reportEndDate').val();
        
        if (!startDate || !endDate) {
            alert('Veuillez sélectionner une période valide');
            return;
        }
        
        $('#customReportDateModal').modal('hide');
        $('#reportPeriodDropdown').html(
            `<i class="bi bi-calendar-range me-1"></i> ${formatDate(startDate)} - ${formatDate(endDate)}`
        );
        
        // In a real app, you would reload data for the selected period
        showAlert('info', `Génération du rapport pour la période du ${formatDate(startDate)} au ${formatDate(endDate)}`);
    });
    
    // Generate PDF report
    $('#generateReport').on('click', function() {
        $(this).html('<span class="spinner-border spinner-border-sm" role="status"></span> Génération...');
        
        // Simulate PDF generation
        setTimeout(() => {
            $(this).html('<i class="bi bi-file-earmark-pdf me-1"></i> Générer PDF');
            showAlert('success', 'Rapport généré avec succès!');
            
            // In a real app, this would open/download the PDF
            // window.open('api/generate_report.php', '_blank');
        }, 2000);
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