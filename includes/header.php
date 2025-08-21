<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Commerce POS' ?></title>
    
    <!-- Actualisation des pages apres 5 secondes -->
    <meta http-equiv="refresh" content="">

    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/images/favicon/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/images/favicon/favicon-32x32.png">
    
    <!-- Fonts -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    
    <!-- CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
    <link href="/assets/css/main.css" rel="stylesheet">
    <!-- <link rel="stylesheet" href="/assets/Scss/dashboard.scss"> -->
     <!-- <link rel="stylesheet" href="/assets/Scss/_login.scss"> -->
    
    <!-- Inclure Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- JS -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<style>
    .navbar {
    transition: background-color 0.3s;
    }

    .navbar .nav-link {
        transition: color 0.2s;
    }

    .navbar .nav-link:hover {
        color: #007bff; /* Couleur au survol */
    }

    .avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background-color: #007bff; /* Couleur d'arrière-plan pour l'avatar */
        color: white;
        font-weight: bold;
    }

    .sidebar {
    transition: width 0.3s;
    z-index: 1000; /* S'assurer que la barre latérale est au-dessus du contenu */
    }

    .sidebar .nav-link {
        transition: background-color 0.2s, color 0.2s;
    }

    .sidebar .nav-link:hover {
        background-color: rgba(255, 255, 255, 0.1);
        color: #ffffff;
    }

    .sidebar .active {
        background-color: rgba(255, 255, 255, 0.2);
    }

    .sidebar-footer {
        position: absolute;
        bottom: 0;
        width: 100%;
    }

    .content {
        transition: margin-left 0.3s; /* Animation pour le contenu principal */
    }

    @media print{
        .no-print{
            display:none;
        }
    }

</style>
<body class="d-flex flex-column min-vh-100">