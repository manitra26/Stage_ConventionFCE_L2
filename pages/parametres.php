<?php
require 'includes/config.php';

// Gestion du thème
session_start();
$current_theme = isset($_SESSION['theme']) ? $_SESSION['theme'] : 'light';

// Si le formulaire est soumis, changement du thème
if (isset($_POST['theme'])) {
    $_SESSION['theme'] = ($_POST['theme'] == 'dark') ? 'dark' : 'light';
    $current_theme = $_SESSION['theme'];
    // Redirection pour éviter la renvoi du formulaire
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr" data-theme="<?php echo $current_theme; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Gestion Parking FCE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #007BFF;
            --light: #f8f9fa;
            --dark: #343a40;
            --gray: #6c757d;
            --white: #ffffff;
            --shadow: 0 2px 10px rgba(0,0,0,0.1);
            --danger: #e74c3c;
            --success: #2ecc71;
        }

        [data-theme="dark"] {
            --primary: #1a2530;
            --secondary: #3a8ee6;
            --light: #2d3748;
            --dark: #e2e8f0;
            --gray: #a0aec0;
            --white: #2d3748;
            --shadow: 0 2px 10px rgba(0,0,0,0.3);
            --danger: #e74c3c;
            --success: #2ecc71;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background: var(--light);
            color: var(--dark);
            transition: background-color 0.3s, color 0.3s;
        }
        
        /* Header Styles */
        .main-header {
            background: var(--primary);
            padding: 0 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            height: 70px;
            display: flex;
            align-items: center;
            position: fixed;
            width: 100%;
            top: 0;
            left: 0;
            z-index: 100;
            justify-content: space-between;
        }
        
        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .toggle-sidebar {
            background: none;
            border: none;
            color: var(--white);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 8px;
            display: flex;
            align-items: center;
        }
        
        .logo-section {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo-img {
            height: 35px;
            width: auto;
            object-fit: contain;
        }
        
        .logo-text {
            color: var(--white);
            font-weight: bold;
            font-size: 1.1rem;
            white-space: nowrap;
        }
        
        /* Theme Switcher */
        .theme-switcher {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--white);
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--gray);
            transition: .4s;
            border-radius: 24px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: var(--secondary);
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
        
        /* Main Layout */
        .app-container {
            display: flex;
            margin-top: 70px;
            min-height: calc(100vh - 70px);
        }
        
        /* Sidebar Navigation */
        .sidebar {
            width: 250px;
            background: var(--primary);
            color: var(--white);
            padding: 20px 0;
            height: calc(100vh - 70px);
            position: fixed;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 90;
            left: 0;
        }
        
        .sidebar.collapsed {
            width: 0;
            overflow: hidden;
            padding: 0;
        }
        
        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-header h3 {
            color: var(--white);
            margin: 0;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
        }
        
        .sidebar-header h3 i {
            margin-right: 10px;
            color: var(--secondary);
        }
        
        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--white);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            white-space: nowrap;
        }
        
        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.1);
            border-left: 3px solid var(--secondary);
        }
        
        .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        /* Style spécifique pour la corbeille */
        .nav-item.trash-item .nav-link {
            color: var(--danger);
        }
        
        .nav-item.trash-item .nav-link:hover, 
        .nav-item.trash-item .nav-link.active {
            background: rgba(231, 76, 60, 0.1);
            border-left: 3px solid var(--danger);
        }
        
        .nav-item.trash-item .nav-link i {
            color: var(--danger);
        }
        
        /* Badge pour le nombre d'éléments dans la corbeille */
        .badge {
            background-color: var(--danger);
            color: white;
            border-radius: 50px;
            padding: 0.2rem 0.6rem;
            font-size: 0.75rem;
            margin-left: auto;
            transition: all 0.3s ease;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 25px;
            transition: margin-left 0.3s ease;
        }
        
        .main-content.expanded {
            margin-left: 0;
        }
        
        .page-header {
            margin-bottom: 25px;
        }
        
        .page-title h1 {
            color: var(--primary);
            margin: 0 0 5px 0;
            font-size: 1.8rem;
        }
        
        .page-title h2 {
            color: var(--gray);
            margin: 0;
            font-weight: normal;
            font-size: 1rem;
        }
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: var(--white);
            padding: 20px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-value {
            font-size: 2rem;
            color: var(--secondary);
            margin: 10px 0;
            font-weight: bold;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.95rem;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
        }
        
        .stat-label i {
            margin-right: 8px;
            color: var(--secondary);
        }
        
        /* Quick Actions */
        .actions-section {
            background: var(--white);
            padding: 20px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-top: 25px;
        }
        
        .actions-section h3 {
            color: var(--primary);
            margin-top: 0;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }
        
        .action-btn {
            display: inline-flex;
            align-items: center;
            padding: 10px 20px;
            margin-right: 12px;
            background: var(--secondary);
            color: var(--white);
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.3s;
            font-size: 0.95rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .action-btn:hover {
            background: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .action-btn i {
            margin-right: 8px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
            
            .action-btn {
                width: 100%;
                margin-bottom: 10px;
                margin-right: 0;
                justify-content: center;
            }
            
            .sidebar:not(.collapsed) {
                width: 100%;
                z-index: 1000;
            }
            
            .main-content:not(.expanded) {
                margin-left: 0;
            }
            
            .logo-text {
                font-size: 1rem;
            }
            
            .theme-switcher span {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Main Header -->
    <header class="main-header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div class="logo-section">
                <img src="images/Image1.jpg" alt="Logo FCE" class="logo-img">
                <span class="logo-text">Fianarantsoa Côte-Est</span>
            </div>
        </div>
        
        <div class="header-right">
            <div class="theme-switcher">
                <span>Mode sombre</span>
                <form method="post" class="theme-form">
                    <label class="switch">
                        <input type="checkbox" name="theme" value="dark" <?php echo ($current_theme == 'dark') ? 'checked' : ''; ?> onchange="this.form.submit()">
                        <span class="slider"></span>
                    </label>
                </form>
            </div>
        </div>
    </header>

    <!-- App Container -->
    <div class="app-container">
        <!-- Sidebar Navigation -->
        <nav class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-parking"></i> <span>Menu Principal</span></h3>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <a href="index.php" class="nav-link active">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="pages/locations.php" class="nav-link">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Locations</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="pages/bailleur.php" class="nav-link">
                        <i class="fas fa-user-tie"></i>
                        <span>Bailleurs</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="pages/preneurs.php" class="nav-link">
                        <i class="fas fa-users"></i>
                        <span>Preneurs</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="pages/factures.php" class="nav-link">
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>Factures</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="pages/rapports.php" class="nav-link">
                        <i class="fas fa-chart-bar"></i>
                        <span>Rapports</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="pages/factures.html" class="nav-link">
                        <i class="fas fa-cog"></i>
                        <span>Paramètres</span>
                    </a>
                </li>
                
                <!-- Ajout de la corbeille avec style distinctif -->
                <li class="nav-item trash-item">
                    <a href="pages/corbeille.php" class="nav-link">
                        <i class="fas fa-trash"></i>
                        <span>Corbeille</span>
                        <?php
                        // Récupération du nombre d'éléments dans la corbeille
                        $corbeille_count = 0;
                        try {
                            $corbeille_count = $pdo->query("SELECT COUNT(*) FROM corbeille")->fetchColumn();
                        } catch (Exception $e) {
                            // La table corbeille n'existe peut-être pas encore
                            $corbeille_count = 0;
                        }
                        ?>
                        <span class="badge" id="corbeille-badge"><?= $corbeille_count > 0 ? $corbeille_count : '0' ?></span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <div class="page-header">
                <div class="page-title">
                    <h1>Dashboard</h1>
                    <h2>Tableau de Bord</h2>
                </div>
            </div>

            <?php
            // Récupération des stats
            $stats = [
                'locations' => $pdo->query("SELECT COUNT(*) FROM location")->fetchColumn(),
                'bailleurs' => $pdo->query("SELECT COUNT(*) FROM bailleur")->fetchColumn(),
                'preneurs' => $pdo->query("SELECT COUNT(*) FROM preneur")->fetchColumn(),
                'factures' => $pdo->query("SELECT COUNT(*) FROM facture")->fetchColumn()
            ];
            ?>

            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-label"><i class="fas fa-map-marked-alt"></i> Locations actives</div>
                    <div class="stat-value"><?= $stats['locations'] ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><i class="fas fa-users"></i> Preneurs enregistrés</div>
                    <div class="stat-value"><?= $stats['preneurs'] ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><i class="fas fa-user-tie"></i> Bailleurs enregistrés</div>
                    <div class="stat-value"><?= $stats['bailleurs'] ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-label"><i class="fas fa-file-invoice"></i> Factures générées</div>
                    <div class="stat-value"><?= $stats['factures'] ?></div>
                </div>
            </div>

            <div class="actions-section">
                <h3>Actions rapides</h3>
                <a href="pages/locations.php" class="action-btn"><i class="fas fa-edit"></i> Gérer les locations</a>
                <a href="pages/factures.php" class="action-btn"><i class="fas fa-file-invoice"></i> Voir les factures</a>
                <a href="pages/corbeille.php" class="action-btn" style="background-color: var(--danger);">
                    <i class="fas fa-trash"></i> Voir la corbeille
                </a>
            </div>
        </main>
    </div>

    <script>
        // Toggle sidebar
        const toggleSidebar = document.getElementById('toggleSidebar');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        
        // Check localStorage for sidebar state
        const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        
        if (sidebarCollapsed) {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }
        
        toggleSidebar.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            
            // Save state to localStorage
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
        });
        
        // Highlight active navigation link
        document.querySelectorAll('.nav-link').forEach(link => {
            if(link.href === window.location.href) {
                link.classList.add('active');
            }
            
            link.addEventListener('click', function() {
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });
        
        // Animation pour le badge de la corbeille s'il y a des éléments
        document.addEventListener('DOMContentLoaded', function() {
            const badge = document.getElementById('corbeille-badge');
            if (badge && badge.textContent !== '0') {
                setTimeout(() => {
                    badge.style.transform = 'scale(1.2)';
                    setTimeout(() => {
                        badge.style.transform = 'scale(1)';
                    }, 300);
                }, 1000);
            }
        });
    </script>
</body>
</html>