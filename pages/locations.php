<?php
require '../includes/config.php';
require '../includes/header.php';

// Traitement du formulaire CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['enregistrer'])) {
        $type = $_POST['type'];
        $objet = $_POST['objet'];
        $place = $_POST['place'];
        $date_deb = $_POST['date_deb'];
        $date_fin = $_POST['date_fin'];
        $montant = $_POST['montant'];
        $montant_avance = $_POST['montant_avance'];
        $montant_reste = $_POST['montant_reste'];
        $id_fact = $_POST['id_fact'];
        $statut = $_POST['statut'];
        $id_pre = $_POST['id_pre'];
        $id_bail = $_POST['id_bail'];
        $delai_des = $_POST['delai_des'];
        $penalites = $_POST['penalites'];

        try {
            $pdo->beginTransaction();

            if (isset($_GET['edit'])) {
                $old_id_loc = $_GET['edit'];
                $new_id_loc = $_POST['id_loc'];

                // Validate new Id_loc for uniqueness if it has changed
                if ($new_id_loc !== $old_id_loc) {
                    $id_loc_pattern = '/^(\d{3}-\d{3}\/[A-Z]{4}\/\d{4})$/';
                    if (!preg_match($id_loc_pattern, $new_id_loc)) {
                        throw new Exception("L'ID Location doit respecter le format 'XXX-XXX/XXXX/YYYY' (ex. 480-012/PARK/2025).");
                    }

                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM location WHERE Id_loc = ?");
                    $stmt->execute([$new_id_loc]);
                    if ($stmt->fetchColumn() > 0) {
                        throw new Exception("L'ID Location '$new_id_loc' est déjà utilisé.");
                    }
                }

                // Validate new Id_fact for uniqueness
                $stmt = $pdo->prepare("SELECT Id_fact FROM facture WHERE Id_loc = ?");
                $stmt->execute([$old_id_loc]);
                $old_id_fact = $stmt->fetchColumn();

                if ($id_fact !== $old_id_fact) {
                    $id_fact_pattern = '/^[A-Za-z0-9-]{1,10}$/';
                    if (!preg_match($id_fact_pattern, $id_fact)) {
                        throw new Exception("Le numéro de la facture doit contenir 1 à 10 caractères alphanumériques ou tirets (ex. FACT-1234).");
                    }

                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM facture WHERE Id_fact = ?");
                    $stmt->execute([$id_fact]);
                    if ($stmt->fetchColumn() > 0) {
                        throw new Exception("Le numéro de la facture '$id_fact' est déjà utilisé.");
                    }
                }

                // Update the location table
                $stmt = $pdo->prepare("UPDATE location SET Id_loc = ?, Type = ?, Objet = ?, Place = ?, Date_deb = ?, Date_fin = ?, Montant = ?, Statut = ?, Id_pre = ?, Id_bail = ? WHERE Id_loc = ?");
                $stmt->execute([$new_id_loc, $type, $objet, $place, $date_deb, $date_fin, $montant, $statut, $id_pre, $id_bail, $old_id_loc]);

                // Update the conditions table
                $stmt = $pdo->prepare("UPDATE conditions SET Id_loc = ?, Delai_des = ?, Penalites = ? WHERE Id_loc = ?");
                $stmt->execute([$new_id_loc, $delai_des, $penalites, $old_id_loc]);

                // Update the facture table
                $stmt = $pdo->prepare("UPDATE facture SET Id_fact = ?, Id_loc = ?, Montant_avance = ?, Montant_reste = ? WHERE Id_loc = ?");
                $stmt->execute([$id_fact, $new_id_loc, $montant_avance, $montant_reste, $old_id_loc]);
            } else {
                $id_loc = $_POST['id_loc'];

                if (empty($id_loc)) {
                    throw new Exception("L'ID Location est requis.");
                }

                $id_loc_pattern = '/^(\d{3}-\d{3}\/[A-Z]{4}\/\d{4})$/';
                if (!preg_match($id_loc_pattern, $id_loc)) {
                    throw new Exception("L'ID Location doit respecter le format 'XXX-XXX/XXXX/YYYY' (ex. 480-012/PARK/2025).");
                }

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM location WHERE Id_loc = ?");
                $stmt->execute([$id_loc]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception("L'ID Location '$id_loc' est déjà utilisé.");
                }

                if (empty($id_fact)) {
                    throw new Exception("Le numéro de la facture est requis.");
                }

                $id_fact_pattern = '/^[A-Za-z0-9-]{1,10}$/';
                if (!preg_match($id_fact_pattern, $id_fact)) {
                    throw new Exception("Le numéro de la facture doit contenir 1 à 10 caractères alphanumériques ou tirets (ex. FACT-1234).");
                }

                $stmt = $pdo->prepare("SELECT COUNT(*) FROM facture WHERE Id_fact = ?");
                $stmt->execute([$id_fact]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception("Le numéro de la facture '$id_fact' est déjà utilisé.");
                }

                // Insertion dans la table location
                $stmt = $pdo->prepare("INSERT INTO location (Id_loc, Type, Objet, Place, Date_deb, Date_fin, Montant, Statut, Id_pre, Id_bail) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id_loc, $type, $objet, $place, $date_deb, $date_fin, $montant, $statut, $id_pre, $id_bail]);

                // Insertion dans la table conditions
                $stmt = $pdo->prepare("INSERT INTO conditions (Id_loc, Delai_des, Penalites) VALUES (?, ?, ?)");
                $stmt->execute([$id_loc, $delai_des, $penalites]);

                // Insertion dans la table facture
                $stmt = $pdo->prepare("INSERT INTO facture (Id_fact, Id_loc, Montant_avance, Montant_reste) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id_fact, $id_loc, $montant_avance, $montant_reste]);
            }

            $pdo->commit();
            header("Location: locations.php?success=1");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "Erreur lors de l'enregistrement : " . $e->getMessage();
            exit();
        }
    } elseif (isset($_POST['supprimer'])) {
        try {
            $pdo->beginTransaction();
            
            $id_loc = $_POST['id_loc'];
            
            // Récupérer les données complètes de la location
            $stmt = $pdo->prepare("SELECT l.*, c.Delai_des, c.Penalites, f.Id_fact, f.Montant_avance, f.Montant_reste 
                                   FROM location l 
                                   LEFT JOIN conditions c ON l.Id_loc = c.Id_loc 
                                   LEFT JOIN facture f ON l.Id_loc = f.Id_loc 
                                   WHERE l.Id_loc = ?");
            $stmt->execute([$id_loc]);
            $location_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($location_data) {
                // Sauvegarder dans la corbeille
                $donnees_json = json_encode($location_data);
                $stmt = $pdo->prepare("INSERT INTO corbeille (table_origine, id_origine, donnees, supprime_par) 
                                       VALUES ('location', ?, ?, ?)");
                $stmt->execute([$id_loc, $donnees_json, $_SESSION['username'] ?? 'System']);
                
                // Suppression dans la table conditions
                $stmt = $pdo->prepare("DELETE FROM conditions WHERE Id_loc = ?");
                $stmt->execute([$id_loc]);
    
                // Suppression dans la table facture
                $stmt = $pdo->prepare("DELETE FROM facture WHERE Id_loc = ?");
                $stmt->execute([$id_loc]);
    
                // Suppression dans la table location
                $stmt = $pdo->prepare("DELETE FROM location WHERE Id_loc = ?");
                $stmt->execute([$id_loc]);
            }
            
            $pdo->commit();
            header("Location: locations.php?success=1");
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "Erreur lors de la suppression : " . $e->getMessage();
            exit();
        }
    }
}

// Récupération des locations avec jointure sur conditions et facture
$search = $_GET['search'] ?? '';
$where = $search ? "WHERE l.Type LIKE ? OR l.Objet LIKE ? OR l.Place LIKE ?" : "";
$params = $search ? ["%$search%", "%$search%", "%$search%"] : [];

$stmt = $pdo->prepare("SELECT l.*, c.Delai_des, c.Penalites, f.Id_fact, f.Montant_avance, f.Montant_reste 
                       FROM location l 
                       LEFT JOIN conditions c ON l.Id_loc = c.Id_loc 
                       LEFT JOIN facture f ON l.Id_loc = f.Id_loc 
                       $where 
                       ORDER BY l.Date_deb");
$stmt->execute($params);
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupération des preneurs et bailleurs pour les menus déroulants
$preneurs = $pdo->query("SELECT Id_pre, Representant FROM preneur ORDER BY Representant")->fetchAll(PDO::FETCH_ASSOC);
$bailleurs = $pdo->query("SELECT Id_bail, Representant FROM bailleur ORDER BY Representant")->fetchAll(PDO::FETCH_ASSOC);

// Récupération des données pour le mode édition
$edit_data = [];
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT l.*, c.Delai_des, c.Penalites, f.Id_fact, f.Montant_avance, f.Montant_reste 
                           FROM location l 
                           LEFT JOIN conditions c ON l.Id_loc = c.Id_loc 
                           LEFT JOIN facture f ON l.Id_loc = f.Id_loc 
                           WHERE l.Id_loc = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_data = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FCE - Gestion des Locations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --primary-light: #3d5166;
            --secondary: #3498db;
            --success: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
            --warning-light: #f1c40f;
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
            background: url('../images/fce7.jpg') center/cover no-repeat;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: -10px;
        }
        
        .hero-image::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(44,62,80,0.2);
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
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .hero-content p {
            font-size: 1.2rem;
            opacity: 0.9;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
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
        
        .btn-refresh {
            background: linear-gradient(135deg, rgba(52,152,219,0.9) 0%, rgba(52,152,219,0.7) 100%);
        }
        
        .btn-refresh:hover {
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
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: var(--dark);
            font-size: 0.95rem;
        }
        
        .form-control {
            width: 100%;
            padding: 0.85rem 1rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
            background-color: var(--white);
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
        
        .btn-primary {
            background-color: var(--primary);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-light);
            transform: translateY(-2px);
        }
        
        .btn-success {
            background-color: var(--success);
            color: var(--white);
        }
        
        .btn-success:hover {
            background-color: #27ae60;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--border);
            color: var(--dark);
        }
        
        .btn-outline:hover {
            background-color: var(--light);
        }
        
        .search-container {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .search-input {
            flex: 1;
            padding: 0.85rem 1rem;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .search-input:focus {
            border-color: var(--secondary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .search-btn {
            background-color: var(--primary);
            color: var(--white);
            border: none;
            border-radius: var(--radius);
            padding: 0 1.75rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .search-btn:hover {
            background-color: var(--primary-light);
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
            vertical-align: middle;
        }
        
        .table tr:last-child td {
            border-bottom: none;
        }
        
        .table tr:hover td {
            background-color: var(--light);
        }
        
        .action-btn {
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: none;
        }
        
        .edit-btn {
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--secondary);
        }
        
        .edit-btn:hover {
            background-color: rgba(52, 152, 219, 0.2);
        }
        
        .delete-btn {
            background-color: rgba(231, 76, 60, 0.1);
            color: var(--danger);
        }
        
        .delete-btn:hover {
            background-color: rgba(231, 76, 60, 0.2);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--gray);
            background-color: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            color: #bdc3c7;
        }
        
        .empty-state h3 {
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            background-color: var(--white);
            box-shadow: var(--shadow);
        }
        
        .alert-success {
            border-left: 4px solid var(--success);
            background-color: rgba(46, 204, 113, 0.1);
            color: #27ae60;
        }
        
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        
        .error-message {
            color: var(--danger);
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }

        .facture-btn {
    background-color: rgba(155, 89, 182, 0.1);
    color: #9b59b6;
}

.facture-btn:hover {
    background-color: rgba(155, 89, 182, 0.2);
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
            
            .search-container {
                flex-direction: column;
            }
            
            .search-btn {
                padding: 0.85rem;
                justify-content: center;
            }
        }

        .print-btn {
            background-color: rgba(155, 89, 182, 0.1);
            color: #9b59b6;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none;
        }

        .print-btn:hover {
            background-color: rgba(155, 89, 182, 0.2);
        }
    </style>
</head>
<body>
    <div class="app-container">
        <div class="hero-image">
            <div class="hero-content">
                <h1>Gestion des Locations</h1>
                <p>Fanarantsoa Côte-Est - Système de gestion des locations</p>
            </div>
        </div>
        
        <div class="main-content">
            <div class="header-buttons">
                <a href="../index.php" class="header-btn btn-back" title="Retour au dashboard">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="locations.php" class="header-btn btn-refresh" title="Actualiser la page">
                    <i class="fas fa-sync-alt"></i> Actualiser
                </a>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Opération effectuée avec succès
                </div>
            <?php endif; ?>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-<?= isset($_GET['edit']) ? 'edit' : 'plus' ?>"></i>
                    <?= isset($_GET['edit']) ? 'Modifier' : 'Ajouter' ?> une Location
                </h2>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label for="id_loc" class="form-label">ID Location</label>
                                <input type="text" id="id_loc" name="id_loc" class="form-control" 
                                       placeholder="Ex. 480-012/PARK/2025" 
                                       value="<?= isset($_GET['edit']) ? htmlspecialchars($edit_data['Id_loc']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="id_fact" class="form-label">Numéro de la facture</label>
                                <input type="text" id="id_fact" name="id_fact" class="form-control" 
                                       placeholder="Ex. FACT-1234" 
                                       value="<?= isset($edit_data['Id_fact']) ? htmlspecialchars($edit_data['Id_fact']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="type" class="form-label">Type de location</label>
                                <input type="text" id="type" name="type" class="form-control" 
                                       value="<?= isset($edit_data['Type']) ? htmlspecialchars($edit_data['Type']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="objet" class="form-label">Objet</label>
                                <input type="text" id="objet" name="objet" class="form-control" 
                                       value="<?= isset($edit_data['Objet']) ? htmlspecialchars($edit_data['Objet']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="place" class="form-label">Lieu</label>
                                <input type="text" id="place" name="place" class="form-control" 
                                       value="<?= isset($edit_data['Place']) ? htmlspecialchars($edit_data['Place']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="date_deb" class="form-label">Date de début</label>
                                <input type="date" id="date_deb" name="date_deb" class="form-control" 
                                       value="<?= isset($edit_data['Date_deb']) ? htmlspecialchars($edit_data['Date_deb']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="date_fin" class="form-label">Date de fin</label>
                                <input type="date" id="date_fin" name="date_fin" class="form-control" 
                                       value="<?= isset($edit_data['Date_fin']) ? htmlspecialchars($edit_data['Date_fin']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="montant" class="form-label">Montant total (Ar)</label>
                                <input type="number" id="montant" name="montant" class="form-control" 
                                       value="<?= isset($edit_data['Montant']) ? htmlspecialchars($edit_data['Montant']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="montant_avance" class="form-label">Montant avance (Ar)</label>
                                <input type="number" id="montant_avance" name="montant_avance" class="form-control" 
                                       value="<?= isset($edit_data['Montant_avance']) ? htmlspecialchars($edit_data['Montant_avance']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="montant_reste" class="form-label">Montant reste (Ar)</label>
                                <input type="number" id="montant_reste" name="montant_reste" class="form-control" 
                                       value="<?= isset($edit_data['Montant_reste']) ? htmlspecialchars($edit_data['Montant_reste']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="statut" class="form-label">Statut du paiement</label>
                                <select id="statut" name="statut" class="form-control">
                                    <option value="Acompte versé" <?= isset($edit_data['Statut']) && $edit_data['Statut'] === 'Acompte versé' ? 'selected' : '' ?>>Avance à Payé</option>
                                    <option value="Vendu" <?= isset($edit_data['Statut']) && $edit_data['Statut'] === 'Vendu' ? 'selected' : '' ?>>Vendu</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="id_pre" class="form-label">Locataire</label>
                                <select id="id_pre" name="id_pre" class="form-control">
                                    <option value="">Sélectionner un locataire</option>
                                    <?php foreach ($preneurs as $preneur): ?>
                                        <option value="<?= htmlspecialchars($preneur['Id_pre']) ?>" 
                                                <?= isset($edit_data['Id_pre']) && $edit_data['Id_pre'] === $preneur['Id_pre'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($preneur['Representant']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="id_bail" class="form-label">Bailleur</label>
                                <select id="id_bail" name="id_bail" class="form-control">
                                    <option value="">Sélectionner un bailleur</option>
                                    <?php foreach ($bailleurs as $bailleur): ?>
                                        <option value="<?= htmlspecialchars($bailleur['Id_bail']) ?>" 
                                                <?= isset($edit_data['Id_bail']) && $edit_data['Id_bail'] === $bailleur['Id_bail'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($bailleur['Representant']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="delai_des" class="form-label">Délai de désinstallation</label>
                                <input type="text" id="delai_des" name="delai_des" class="form-control" 
                                       value="<?= isset($edit_data['Delai_des']) ? htmlspecialchars($edit_data['Delai_des']) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="penalites" class="form-label">Pénalités</label>
                                <input type="text" id="penalites" name="penalites" class="form-control" 
                                       value="<?= isset($edit_data['Penalites']) ? htmlspecialchars($edit_data['Penalites']) : '' ?>">
                            </div>
                            
                            <div class="btn-group">
                                <button type="submit" name="enregistrer" class="btn btn-success">
                                    <i class="fas fa-save"></i> Enregistrer
                                </button>
                                <?php if(isset($_GET['edit'])): ?>
                                    <a href="locations.php" class="btn btn-outline">
                                        <i class="fas fa-times"></i> Annuler
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-search"></i> Recherche
                </h2>
                
                <div class="search-container">
                    <form method="GET" style="flex: 1; display: flex; gap: 1rem;">
                        <input type="search" name="search" class="search-input" 
                               placeholder="Rechercher par type, objet ou lieu..." 
                               value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i> <span class="search-text">Rechercher</span>
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-list"></i> Liste des Locations
                </h2>
                
                <?php if (empty($locations)): ?>
                    <div class="empty-state">
                        <i class="fas fa-file-alt"></i>
                        <h3>Aucune location trouvée</h3>
                        <p>Commencez par ajouter une nouvelle location</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID Location</th>
                                    <th>Numéro Facture</th>
                                    <th>Type</th>
                                    <th>Objet</th>
                                    <th>Lieu</th>
                                    <th>Date Début</th>
                                    <th>Date Fin</th>
                                    <th>Montant</th>
                                    <th>Montant Avance</th>
                                    <th>Montant Reste</th>
                                    <th>Statut</th>
                                    <th>Locataire</th>
                                    <th>Bailleur</th>
                                    <th>Délai Désistement</th>
                                    <th>Pénalités</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($locations as $location): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($location['Id_loc']) ?></strong></td>
                                    <td><?= htmlspecialchars($location['Id_fact'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($location['Type']) ?></td>
                                    <td><?= htmlspecialchars($location['Objet']) ?></td>
                                    <td><?= htmlspecialchars($location['Place']) ?></td>
                                    <td><?= htmlspecialchars($location['Date_deb']) ?></td>
                                    <td><?= htmlspecialchars($location['Date_fin']) ?></td>
                                    <td><?= htmlspecialchars($location['Montant']) ?> Ar</td>
                                    <td><?= htmlspecialchars($location['Montant_avance'] ?? 'N/A') ?> Ar</td>
                                    <td><?= htmlspecialchars($location['Montant_reste'] ?? 'N/A') ?> Ar</td>
                                    <td><?= htmlspecialchars($location['Statut']) ?></td>
                                    <td>
                                        <?php
                                        $stmt = $pdo->prepare("SELECT Representant FROM preneur WHERE Id_pre = ?");
                                        $stmt->execute([$location['Id_pre']]);
                                        $nom_org = $stmt->fetchColumn();
                                        echo $nom_org ? htmlspecialchars($nom_org) : 'N/A';
                                        ?>
                                    </td>
                                    <td>
                                        <?php
                                        $stmt = $pdo->prepare("SELECT Representant FROM bailleur WHERE Id_bail = ?");
                                        $stmt->execute([$location['Id_bail']]);
                                        $nom_struct = $stmt->fetchColumn();
                                        echo $nom_struct ? htmlspecialchars($nom_struct) : 'N/A';
                                        ?>
                                    </td>
                                    <td><?= htmlspecialchars($location['Delai_des'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($location['Penalites'] ?? 'N/A') ?></td>
                                    <td style="white-space: nowrap;">
                                        <a href="locations.php?edit=<?= htmlspecialchars($location['Id_loc']) ?>" class="action-btn edit-btn">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display: inline-block;">
                                            <input type="hidden" name="id_loc" value="<?= htmlspecialchars($location['Id_loc']) ?>">
                                            <button type="submit" name="supprimer" class="action-btn delete-btn" 
                                                    onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette location ?')">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                        <a href="print_contract.php?id_loc=<?= htmlspecialchars($location['Id_loc']) ?>" class="action-btn print-btn" target="_blank">
                                            <i class="fas fa-print"></i>
                                        </a>

                                        <a href="factures.php?id_loc=<?= htmlspecialchars($location['Id_loc']) ?>" class="action-btn facture-btn" title="Facturer">
                                            <i class="fas fa-file-invoice"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const idLocInput = document.querySelector('#id_loc');
            const idFactInput = document.querySelector('#id_fact');
            const typeInput = document.querySelector('#type');
            const objetInput = document.querySelector('#objet');
            const placeInput = document.querySelector('#place');
            const dateDebInput = document.querySelector('#date_deb');
            const dateFinInput = document.querySelector('#date_fin');
            const montantInput = document.querySelector('#montant');
            const montantAvanceInput = document.querySelector('#montant_avance');
            const montantResteInput = document.querySelector('#montant_reste');
            const statutInput = document.querySelector('#statut');
            const idPreInput = document.querySelector('#id_pre');
            const idBailInput = document.querySelector('#id_bail');
            const delaiDesInput = document.querySelector('#delai_des');
            const penalitesInput = document.querySelector('#penalites');
            
            function createErrorMessage(input, message) {
                const existingError = input.parentElement.querySelector('.error-message');
                if (existingError) {
                    existingError.remove();
                }
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.textContent = message;
                input.parentElement.appendChild(errorDiv);
                
                input.style.borderColor = '#e74c3c';
                input.style.boxShadow = '0 0 0 3px rgba(231, 76, 60, 0.2)';
            }
            
            function clearErrorMessages(input) {
                const errorDiv = input.parentElement.querySelector('.error-message');
                if (errorDiv) {
                    errorDiv.remove();
                }
                input.style.borderColor = '';
                input.style.boxShadow = '';
            }
            
            const idFactPattern = /^[A-Za-z0-9-]{1,10}$/;
            const validPattern = /^[A-Za-zÀ-ÿ0-9\s'-]+$/;
            const repetitiveNumberPattern = /^(\d)\1{4,}$/;
            const onlyNumbersPattern = /^\d+$/;
            
            function validateIdLoc() {
                const value = idLocInput.value.trim();
                
                if (!value) {
                    createErrorMessage(idLocInput, 'L\'ID de la location est requis');
                    return false;
                }
                
                const idPattern = /^\d{3}-\d{3}\/[A-Z]{4}\/\d{4}$/;
                if (!idPattern.test(value)) {
                    createErrorMessage(idLocInput, 'Le format de l\'ID doit être 000-000/XXXX/0000 (ex: 480-012/PARK/2025)');
                    return false;
                }
                
                clearErrorMessages(idLocInput);
                return true;
            }
            
            function validateIdFact() {
                const value = idFactInput.value.trim();
                
                if (!value) {
                    createErrorMessage(idFactInput, 'Le numéro de la facture est requis');
                    return false;
                }
                
                if (!idFactPattern.test(value)) {
                    createErrorMessage(idFactInput, 'Le numéro de la facture ne peut contenir que des lettres, chiffres ou tirets (ex: FACT-1234)');
                    return false;
                }
                
                clearErrorMessages(idFactInput);
                return true;
            }
            
            function validateType() {
                const value = typeInput.value.trim();
                
                if (!value) {
                    createErrorMessage(typeInput, 'Le type de location est requis');
                    return false;
                }
                
                if (!validPattern.test(value)) {
                    createErrorMessage(typeInput, 'Le type ne peut contenir que des lettres, chiffres, espaces, tirets et apostrophes');
                    return false;
                }
                
                if (value.length < 2) {
                    createErrorMessage(typeInput, 'Le type doit contenir au moins 2 caractères');
                    return false;
                }
                
                clearErrorMessages(typeInput);
                return true;
            }
            
            function validateObjet() {
                const value = objetInput.value.trim();
                
                if (!value) {
                    createErrorMessage(objetInput, 'L\'objet est requis');
                    return false;
                }
                
                if (!validPattern.test(value)) {
                    createErrorMessage(objetInput, 'L\'objet ne peut contenir que des lettres, chiffres, espaces, tirets et apostrophes');
                    return false;
                }
                
                if (value.length < 2) {
                    createErrorMessage(objetInput, 'L\'objet doit contenir au moins 2 caractères');
                    return false;
                }
                
                clearErrorMessages(objetInput);
                return true;
            }
            
            function validatePlace() {
                const value = placeInput.value.trim();
                
                if (!value) {
                    createErrorMessage(placeInput, 'Le lieu est requis');
                    return false;
                }
                
                if (!validPattern.test(value)) {
                    createErrorMessage(placeInput, 'Le lieu ne peut contenir que des lettres, chiffres, espaces, tirets et apostrophes');
                    return false;
                }
                
                if (value.length < 2) {
                    createErrorMessage(placeInput, 'Le lieu doit contenir au moins 2 caractères');
                    return false;
                }
                
                clearErrorMessages(placeInput);
                return true;
            }
            
            function validateDates() {
                const dateDeb = dateDebInput.value;
                const dateFin = dateFinInput.value;
                
                if (!dateDeb) {
                    createErrorMessage(dateDebInput, 'La date de début est requise');
                    return false;
                }
                
                if (!dateFin) {
                    createErrorMessage(dateFinInput, 'La date de fin est requise');
                    return false;
                }
                
                if (dateDeb > dateFin) {
                    createErrorMessage(dateFinInput, 'La date de fin doit être postérieure à la date de début');
                    return false;
                }
                
                clearErrorMessages(dateDebInput);
                clearErrorMessages(dateFinInput);
                return true;
            }
            
            function validateMontant() {
                const value = montantInput.value;
                
                if (!value) {
                    createErrorMessage(montantInput, 'Le montant est requis');
                    return false;
                }
                
                if (value < 0) {
                    createErrorMessage(montantInput, 'Le montant ne peut pas être négatif');
                    return false;
                }
                
                clearErrorMessages(montantInput);
                return true;
            }
            
            function validateMontantAvance() {
                const value = montantAvanceInput.value;
                
                if (value && value < 0) {
                    createErrorMessage(montantAvanceInput, 'Le montant avance ne peut pas être négatif');
                    return false;
                }
                
                clearErrorMessages(montantAvanceInput);
                return true;
            }
            
            function validateMontantReste() {
                const value = montantResteInput.value;
                
                if (value && value < 0) {
                    createErrorMessage(montantResteInput, 'Le montant reste ne peut pas être négatif');
                    return false;
                }
                
                clearErrorMessages(montantResteInput);
                return true;
            }
            
            function validateStatut() {
                const value = statutInput.value;
                
                if (!value) {
                    createErrorMessage(statutInput, 'Le statut est requis');
                    return false;
                }
                
                if (!['Acompte versé', 'Vendu'].includes(value)) {
                    createErrorMessage(statutInput, 'Le statut doit être "Acompte versé" ou "Vendu"');
                    return false;
                }
                
                clearErrorMessages(statutInput);
                return true;
            }
            
            function validateIdPre() {
                const value = idPreInput.value;
                
                if (!value) {
                    createErrorMessage(idPreInput, 'Le locataire est requis');
                    return false;
                }
                
                clearErrorMessages(idPreInput);
                return true;
            }
            
            function validateIdBail() {
                const value = idBailInput.value;
                
                if (!value) {
                    createErrorMessage(idBailInput, 'Le bailleur est requis');
                    return false;
                }
                
                clearErrorMessages(idBailInput);
                return true;
            }
            
            function validateDelaiDes() {
                const value = delaiDesInput.value.trim();
                
                if (value && !validPattern.test(value)) {
                    createErrorMessage(delaiDesInput, 'Le délai de désistement ne peut contenir que des lettres, chiffres, espaces, tirets et apostrophes');
                    return false;
                }
                
                if (value.length > 50) {
                    createErrorMessage(delaiDesInput, 'Le délai de désistement ne peut pas dépasser 50 caractères');
                    return false;
                }
                
                clearErrorMessages(delaiDesInput);
                return true;
            }
            
            function validatePenalites() {
                const value = penalitesInput.value.trim();
                
                if (value && !validPattern.test(value)) {
                    createErrorMessage(penalitesInput, 'Les pénalités ne peuvent contenir que des lettres, chiffres, espaces, tirets et apostrophes');
                    return false;
                }
                
                if (value.length > 200) {
                    createErrorMessage(penalitesInput, 'Les pénalités ne peuvent pas dépasser 200 caractères');
                    return false;
                }
                
                clearErrorMessages(penalitesInput);
                return true;
            }
            
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                if (!validateIdLoc()) isValid = false;
                if (!validateIdFact()) isValid = false;
                if (!validateType()) isValid = false;
                if (!validateObjet()) isValid = false;
                if (!validatePlace()) isValid = false;
                if (!validateDates()) isValid = false;
                if (!validateMontant()) isValid = false;
                if (!validateMontantAvance()) isValid = false;
                if (!validateMontantReste()) isValid = false;
                if (!validateStatut()) isValid = false;
                if (!validateIdPre()) isValid = false;
                if (!validateIdBail()) isValid = false;
                if (!validateDelaiDes()) isValid = false;
                if (!validatePenalites()) isValid = false;
                
                if (!isValid) {
                    e.preventDefault();
                }
            });
            
            idLocInput.addEventListener('input', validateIdLoc);
            idFactInput.addEventListener('input', validateIdFact);
            typeInput.addEventListener('input', validateType);
            objetInput.addEventListener('input', validateObjet);
            placeInput.addEventListener('input', validatePlace);
            dateDebInput.addEventListener('input', validateDates);
            dateFinInput.addEventListener('input', validateDates);
            montantInput.addEventListener('input', validateMontant);
            montantAvanceInput.addEventListener('input', validateMontantAvance);
            montantResteInput.addEventListener('input', validateMontantReste);
            statutInput.addEventListener('change', validateStatut);
            idPreInput.addEventListener('change', validateIdPre);
            idBailInput.addEventListener('change', validateIdBail);
            delaiDesInput.addEventListener('input', validateDelaiDes);
            penalitesInput.addEventListener('input', validatePenalites);
            
            document.querySelectorAll('.delete-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                        e.preventDefault();
                    }
                });
            });
            
            document.querySelectorAll('.card').forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100 * index);
            });
            
            document.querySelector('.btn-refresh').addEventListener('click', function(e) {
                const icon = this.querySelector('i');
                icon.classList.remove('fa-sync-alt');
                icon.classList.add('fa-spinner', 'fa-spin');
                setTimeout(() => {
                    icon.classList.remove('fa-spinner', 'fa-spin');
                    icon.classList.add('fa-sync-alt');
                }, 1000);
            });
            
            function handleSearchText() {
                const searchTexts = document.querySelectorAll('.search-text');
                if (window.innerWidth < 768) {
                    searchTexts.forEach(el => el.style.display = 'none');
                } else {
                    searchTexts.forEach(el => el.style.display = 'inline');
                }
            }
            
            window.addEventListener('resize', handleSearchText);
            handleSearchText();
        });
    </script>
</body>
</html>