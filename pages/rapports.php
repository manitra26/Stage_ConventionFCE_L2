<?php
require '../includes/config.php';
require '../includes/header.php';

// Récupération des données pour les rapports
$locations = $pdo->query("SELECT * FROM location ORDER BY Date_deb DESC")->fetchAll(PDO::FETCH_ASSOC);
$bailleurs = $pdo->query("SELECT * FROM bailleur ORDER BY Representant")->fetchAll(PDO::FETCH_ASSOC);
$preneurs = $pdo->query("SELECT * FROM preneur ORDER BY Representant")->fetchAll(PDO::FETCH_ASSOC);
$factures = $pdo->query("SELECT f.*, l.Objet, l.Place FROM facture f LEFT JOIN location l ON f.Id_loc = l.Id_loc ORDER BY f.Id_fact DESC")->fetchAll(PDO::FETCH_ASSOC);

// Calcul des statistiques
$stats = [
    'total_locations' => count($locations),
    'locations_actives' => 0,
    'total_bailleurs' => count($bailleurs),
    'total_preneurs' => count($preneurs),
    'total_factures' => count($factures),
    'revenu_total' => 0,
    'revenu_mensuel' => 0
];

foreach ($locations as $location) {
    if ($location['Statut'] === 'Actif') {
        $stats['locations_actives']++;
    }
    $stats['revenu_total'] += $location['Montant'];
}

// Calcul du revenu mensuel (approximatif)
$stats['revenu_mensuel'] = $stats['revenu_total'] / 12;

// Traitement de la génération de rapport
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generer_rapport'])) {
    $type_rapport = $_POST['type_rapport'];
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    
    // Filtrer les données selon les dates
    $locations_filtrees = array_filter($locations, function($location) use ($date_debut, $date_fin) {
        return (!$date_debut || $location['Date_deb'] >= $date_debut) && 
               (!$date_fin || $location['Date_deb'] <= $date_fin);
    });
    
    $factures_filtrees = array_filter($factures, function($facture) use ($date_debut, $date_fin) {
        // Supposons que la facture a une date de création
        $date_facture = date('Y-m-d'); // À adapter selon votre structure
        return (!$date_debut || $date_facture >= $date_debut) && 
               (!$date_fin || $date_facture <= $date_fin);
    });
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapports - Gestion Parking FCE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --success: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
            --info: #17a2b8;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --gray: #95a5a6;
            --white: #ffffff;
            --border: #dfe6e9;
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --radius: 10px;
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
            background-color: #f9f9f9;
            color: var(--dark);
            line-height: 1.6;
        }
        
        .app-container {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        .hero-image {
            height: 250px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            padding: 2rem;
            background: url('../images/fce1.jpg') center/cover no-repeat;
            margin-top:-30px;

        }
        
        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 800px;
        }
        
        .hero-content h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        
        .hero-content p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .header-buttons {
            display: flex;
            gap: 15px;
            margin-bottom: 1.5rem;
            align-items: center;
        }
        
        .header-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            color: white;
            font-size: 0.95rem;
            backdrop-filter: blur(5px);
            text-decoration: none;
            min-width: 120px;
            text-align: center;
        }
        
        .header-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
        }
        
        .header-btn i {
            margin-right: 8px;
            transition: transform 0.3s ease;
        }
        
        .header-btn:hover i {
            transform: scale(1.1);
        }
        
        .btn-back {
            background: linear-gradient(135deg, rgba(243,156,18,0.9) 0%, rgba(241,196,15,0.8) 100%);
        }
        
        .btn-back:hover {
            background: linear-gradient(135deg, rgba(243,156,18,1) 0%, rgba(241,196,15,0.9) 100%);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, rgba(52,152,219,0.9) 0%, rgba(52,152,219,0.7) 100%);
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, rgba(52,152,219,1) 0%, rgba(52,152,219,0.8) 100%);
        }
        
        .main-content {
            flex: 1;
            padding: 2rem;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }
        
        .section {
            margin-bottom: 2.5rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .card {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: var(--transition);
            margin-bottom: 2rem;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .card-header {
            padding: 1.25rem 1.5rem;
            background-color: var(--primary);
            color: var(--white);
        }
        
        .card-header h2 {
            font-size: 1.25rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--white);
            padding: 1.5rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: block;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--gray);
            font-size: 0.95rem;
        }
        
        .chart-container {
            height: 300px;
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
        }
        
        .form-control {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .form-control:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.85rem 1.75rem;
            border-radius: var(--radius);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            gap: 0.75rem;
            font-size: 1rem;
        }
        
        .btn-success {
            background-color: var(--success);
            color: var(--white);
        }
        
        .btn-success:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
        }
        
        .btn-info {
            background-color: var(--info);
            color: var(--white);
        }
        
        .btn-info:hover {
            background-color: #138496;
            transform: translateY(-2px);
        }
        
        .table-container {
            overflow-x: auto;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            background-color: var(--white);
        }
        
        .table th {
            background-color: var(--primary);
            color: var(--white);
            font-weight: 500;
            padding: 1rem;
            text-align: left;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border);
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .table tr:hover td {
            background-color: var(--light);
        }
        
        .badge {
            padding: 0.35rem 0.65rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-success {
            background-color: rgba(46, 204, 113, 0.2);
            color: #27ae60;
        }
        
        .badge-warning {
            background-color: rgba(243, 156, 18, 0.2);
            color: #d35400;
        }
        
        .badge-danger {
            background-color: rgba(231, 76, 60, 0.2);
            color: #c0392b;
        }
        
        @media (max-width: 768px) {
            .hero-image {
                height: 200px;
                padding: 1.5rem;
            }
            
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .header-buttons {
                flex-direction: column;
                gap: 10px;
            }
            
            .header-btn {
                width: 100%;
                padding: 0.8rem;
                font-size: 0.9rem;
            }
            
            .main-content {
                padding: 1.5rem;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <div class="hero-image">
            <div class="hero-content">
                <h1>Rapports et Statistiques</h1>
                <p>Fanarantsoa Côte-Est - Analyse des données de gestion</p>
            </div>
        </div>
        
        <div class="main-content">
            <div class="header-buttons">
                <a href="../index.php" class="header-btn btn-back">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="rapports.php" class="header-btn btn-primary">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </a>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-chart-bar"></i> Statistiques Globales
                </h2>
                
                <div class="stats-container">
                    <div class="stat-card">
                        <i class="fas fa-map-marker-alt stat-icon" style="color: var(--secondary);"></i>
                        <div class="stat-value"><?= $stats['total_locations'] ?></div>
                        <div class="stat-label">Locations totales</div>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-check-circle stat-icon" style="color: var(--success);"></i>
                        <div class="stat-value"><?= $stats['locations_actives'] ?></div>
                        <div class="stat-label">Locations actives</div>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-user-tie stat-icon" style="color: var(--info);"></i>
                        <div class="stat-value"><?= $stats['total_bailleurs'] ?></div>
                        <div class="stat-label">Bailleurs</div>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-users stat-icon" style="color: var(--warning);"></i>
                        <div class="stat-value"><?= $stats['total_preneurs'] ?></div>
                        <div class="stat-label">Preneurs</div>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-file-invoice stat-icon" style="color: var(--primary);"></i>
                        <div class="stat-value"><?= $stats['total_factures'] ?></div>
                        <div class="stat-label">Factures</div>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-money-bill-wave stat-icon" style="color: var(--success);"></i>
                        <div class="stat-value"><?= number_format($stats['revenu_total'], 0, ',', ' ') ?> Ar</div>
                        <div class="stat-label">Revenu total</div>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-filter"></i> Générer un Rapport
                </h2>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                                <div class="form-group">
                                    <label class="form-label">Type de rapport</label>
                                    <select name="type_rapport" class="form-control">
                                        <option value="locations">Rapport des locations</option>
                                        <option value="factures">Rapport des factures</option>
                                        <option value="revenus">Rapport des revenus</option>
                                        <option value="bailleurs">Rapport par bailleur</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Date de début</label>
                                    <input type="date" name="date_debut" class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Date de fin</label>
                                    <input type="date" name="date_fin" class="form-control">
                                </div>
                            </div>
                            
                            <button type="submit" name="generer_rapport" class="btn btn-success">
                                <i class="fas fa-download"></i> Générer le rapport
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-list"></i> Dernières Locations
                </h2>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID Location</th>
                                <th>Objet</th>
                                <th>Lieu</th>
                                <th>Date début</th>
                                <th>Date fin</th>
                                <th>Montant</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($locations, 0, 5) as $location): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($location['Id_loc']) ?></strong></td>
                                <td><?= htmlspecialchars($location['Objet']) ?></td>
                                <td><?= htmlspecialchars($location['Place']) ?></td>
                                <td><?= htmlspecialchars($location['Date_deb']) ?></td>
                                <td><?= htmlspecialchars($location['Date_fin']) ?></td>
                                <td><?= number_format($location['Montant'], 0, ',', ' ') ?> Ar</td>
                                <td>
                                    <span class="badge <?= $location['Statut'] === 'Actif' ? 'badge-success' : 'badge-warning' ?>">
                                        <?= htmlspecialchars($location['Statut']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-file-invoice"></i> Dernières Factures
                </h2>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>N° Facture</th>
                                <th>Location</th>
                                <th>Lieu</th>
                                <th>Montant avance</th>
                                <th>Montant reste</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($factures, 0, 5) as $facture): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($facture['Id_fact']) ?></strong></td>
                                <td><?= htmlspecialchars($facture['Objet'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($facture['Place'] ?? 'N/A') ?></td>
                                <td><?= number_format($facture['Montant_avance'], 0, ',', ' ') ?> Ar</td>
                                <td><?= number_format($facture['Montant_reste'], 0, ',', ' ') ?> Ar</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animation des cartes de statistiques
            document.querySelectorAll('.stat-card').forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100 * index);
            });
            
            // Animation des tableaux
            document.querySelectorAll('.table tbody tr').forEach((row, index) => {
                row.style.opacity = '0';
                row.style.transform = 'translateX(-20px)';
                row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                
                setTimeout(() => {
                    row.style.opacity = '1';
                    row.style.transform = 'translateX(0)';
                }, 100 * index);
            });
        });
    </script>
</body>
</html>