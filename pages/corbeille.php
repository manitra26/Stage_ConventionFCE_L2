<?php
require '../includes/config.php';
require '../includes/header.php';

// Récupérer les éléments de la corbeille
$stmt = $pdo->prepare("SELECT * FROM corbeille WHERE table_origine = 'location' ORDER BY date_suppression DESC");
$stmt->execute();
$elements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Restaurer un élément
if (isset($_GET['restaurer'])) {
    try {
        $pdo->beginTransaction();
        
        $id = $_GET['restaurer'];
        $stmt = $pdo->prepare("SELECT * FROM corbeille WHERE id = ?");
        $stmt->execute([$id]);
        $element = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($element) {
            $donnees = json_decode($element['donnees'], true);
            
            // Restaurer la location
            $stmt = $pdo->prepare("INSERT INTO location (Id_loc, Type, Objet, Place, Date_deb, Date_fin, Montant, Statut, Id_pre, Id_bail) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $donnees['Id_loc'], 
                $donnees['Type'], 
                $donnees['Objet'], 
                $donnees['Place'], 
                $donnees['Date_deb'], 
                $donnees['Date_fin'], 
                $donnees['Montant'], 
                $donnees['Statut'], 
                $donnees['Id_pre'], 
                $donnees['Id_bail']
            ]);
            
            // Restaurer les conditions
            if (isset($donnees['conditions'])) {
                $stmt = $pdo->prepare("INSERT INTO conditions (Id_loc, Delai_des, Penalites) VALUES (?, ?, ?)");
                $stmt->execute([
                    $donnees['Id_loc'], 
                    $donnees['conditions']['Delai_des'], 
                    $donnees['conditions']['Penalites']
                ]);
            }
            
            // Restaurer la facture
            if (isset($donnees['facture'])) {
                $stmt = $pdo->prepare("INSERT INTO facture (Id_fact, Id_loc, Montant_avance, Montant_reste) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    $donnees['facture']['Id_fact'], 
                    $donnees['Id_loc'], 
                    $donnees['facture']['Montant_avance'], 
                    $donnees['facture']['Montant_reste']
                ]);
            }
            
            // Supprimer de la corbeille
            $stmt = $pdo->prepare("DELETE FROM corbeille WHERE id = ?");
            $stmt->execute([$id]);
            
            $pdo->commit();
            header("Location: corbeille.php?success=1");
            exit();
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "Erreur lors de la restauration : " . $e->getMessage();
    }
}

// Vider la corbeille
if (isset($_POST['vider_corbeille'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM corbeille WHERE table_origine = 'location'");
        $stmt->execute();
        header("Location: corbeille.php?success=2");
        exit();
    } catch (Exception $e) {
        echo "Erreur lors de la vidage de la corbeille : " . $e->getMessage();
    }
}

// Supprimer définitivement un élément
if (isset($_GET['supprimer_definitivement'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM corbeille WHERE id = ?");
        $stmt->execute([$_GET['supprimer_definitivement']]);
        header("Location: corbeille.php?success=3");
        exit();
    } catch (Exception $e) {
        echo "Erreur lors de la suppression définitive : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FCE - Corbeille des Locations</title>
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
            background: url('../images/fce4.jpg') center/cover no-repeat;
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
        
        .btn-danger {
            background-color: var(--danger);
            color: var(--white);
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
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
            text-decoration: none;
            margin-right: 5px;
        }
        
        .restore-btn {
            background-color: rgba(46, 204, 113, 0.1);
            color: var(--success);
        }
        
        .restore-btn:hover {
            background-color: rgba(46, 204, 113, 0.2);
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
        
        .alert-info {
            border-left: 4px solid var(--secondary);
            background-color: rgba(52, 152, 219, 0.1);
            color: #2980b9;
        }
        
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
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
        }
    </style>
</head>
<body>
    <div class="app-container">
        <div class="hero-image">
            <div class="hero-content">
                <h1>Corbeille des Locations</h1>
                <p>Fanarantsoa Côte-Est - Gestion des éléments supprimés</p>
            </div>
        </div>
        
        <div class="main-content">
            <div class="header-buttons">
                <a href="../index.php" class="header-btn btn-back" title="Retour au dashboard">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="locations.php" class="header-btn btn-refresh" title="Retour aux locations">
                    <i class="fas fa-building"></i> Locations
                </a>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php 
                    if ($_GET['success'] == 1) echo "Location restaurée avec succès";
                    elseif ($_GET['success'] == 2) echo "Corbeille vidée avec succès";
                    elseif ($_GET['success'] == 3) echo "Élément supprimé définitivement";
                    ?>
                </div>
            <?php endif; ?>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-trash"></i> Éléments dans la corbeille
                </h2>
                
                <?php if (empty($elements)): ?>
                    <div class="empty-state">
                        <i class="fas fa-trash-alt"></i>
                        <h3>Corbeille vide</h3>
                        <p>Aucun élément supprimé n'a été trouvé.</p>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-header">
                            <h2><i class="fas fa-list"></i> Locations supprimées</h2>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="btn-group">
                                    <button type="submit" name="vider_corbeille" class="btn btn-danger" 
                                            onclick="return confirm('Êtes-vous sûr de vouloir vider toute la corbeille ? Cette action est irréversible.')">
                                        <i class="fas fa-broom"></i> Vider la corbeille
                                    </button>
                                </div>
                            </form>
                            
                            <div class="table-container">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>ID Location</th>
                                            <th>Type</th>
                                            <th>Objet</th>
                                            <th>Lieu</th>
                                            <th>Date suppression</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($elements as $element): 
                                            $donnees = json_decode($element['donnees'], true);
                                        ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($donnees['Id_loc']) ?></strong></td>
                                            <td><?= htmlspecialchars($donnees['Type']) ?></td>
                                            <td><?= htmlspecialchars($donnees['Objet']) ?></td>
                                            <td><?= htmlspecialchars($donnees['Place']) ?></td>
                                            <td><?= htmlspecialchars($element['date_suppression']) ?></td>
                                            <td style="white-space: nowrap;">
                                                <a href="corbeille.php?restaurer=<?= $element['id'] ?>" class="action-btn restore-btn"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir restaurer cette location ?')">
                                                    <i class="fas fa-undo"></i> Restaurer
                                                </a>
                                                <a href="corbeille.php?supprimer_definitivement=<?= $element['id'] ?>" class="action-btn delete-btn"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement cette location ? Cette action est irréversible.')">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>