$(document).ready(function() {
    // Sales Chart
    const salesChartCtx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(salesChartCtx, {
        type: 'line',
        data: {
            labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'],
            datasets: [{
                label: 'Ventes',
                data: [120000, 190000, 150000, 200000, 180000, 220000, 250000],
                backgroundColor: 'rgba(78, 115, 223, 0.05)',
                borderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 2,
                pointBackgroundColor: 'rgba(78, 115, 223, 1)',
                pointBorderColor: '#fff',
                pointHoverRadius: 5,
                pointHoverBackgroundColor: 'rgba(78, 115, 223, 1)',
                pointHoverBorderColor: '#fff',
                pointHitRadius: 10,
                pointBorderWidth: 2,
                tension: 0.3,
                fill: true
            }]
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

    // Payment Method Chart
    const paymentMethodChartCtx = document.getElementById('paymentMethodChart').getContext('2d');
    const paymentMethodChart = new Chart(paymentMethodChartCtx, {
        type: 'doughnut',
        data: {
            labels: ['Espèces', 'Carte', 'Mobile Money'],
            datasets: [{
                data: [55, 30, 15],
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc'],
                hoverBackgroundColor: ['#2e59d9', '#17a673', '#2c9faf'],
                hoverBorderColor: 'rgba(234, 236, 244, 1)',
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
                            return context.label + ': ' + context.raw + '%';
                        }
                    }
                }
            },
            cutout: '70%',
        },
    });

    // Update charts on region change
    $('#regionDropdown .dropdown-item').on('click', function() {
        // Simulate data change
        const newSalesData = salesChart.data.datasets[0].data.map(() => 
            Math.floor(Math.random() * 300000) + 50000
        );
        salesChart.data.datasets[0].data = newSalesData;
        salesChart.update();
        
        const newPaymentData = [
            Math.floor(Math.random() * 50) + 30,
            Math.floor(Math.random() * 40) + 20,
            Math.floor(Math.random() * 30) + 10
        ];
        paymentMethodChart.data.datasets[0].data = newPaymentData;
        paymentMethodChart.update();
    });

    // Dark/light mode toggle
    $('#themeToggle').on('click', function() {
        const currentTheme = $('html').attr('data-bs-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        $('html').attr('data-bs-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        $(this).html(newTheme === 'dark' ? 
            '<i class="bi bi-sun"></i>' : 
            '<i class="bi bi-moon"></i>'
        );
    });

    // Initialize theme
    if (localStorage.getItem('theme') === 'dark') {
        $('html').attr('data-bs-theme', 'dark');
        $('#themeToggle').html('<i class="bi bi-sun"></i>');
    }

    // Sidebar toggle for mobile
    $('.sidebar-toggle').on('click', function() {
        $('.sidebar').toggleClass('active');
    });
});