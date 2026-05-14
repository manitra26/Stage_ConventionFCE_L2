<?php
require '../includes/config.php';
require '../includes/header.php';

// Vérification de l'authentification
//if (!isset($_SESSION['user_id'])) {
//    header('Location: ../login.php');
//    exit();
//}

// Récupération de l'ID de location
$id_loc = $_GET['id_loc'] ?? '';
if (empty($id_loc)) {
    die("Erreur : Aucune location sélectionnée");
}

// Récupération des données de la location AVEC les informations de facture
$stmt = $pdo->prepare("SELECT l.*, p.Representant as preneur_nom, p.Adresse as preneur_adresse, b.Representant as bailleur_nom,
                              f.Montant_avance, f.Montant_reste, f.Id_fact
                       FROM location l 
                       LEFT JOIN preneur p ON l.Id_pre = p.Id_pre 
                       LEFT JOIN bailleur b ON l.Id_bail = b.Id_bail
                       LEFT JOIN facture f ON l.Id_loc = f.Id_loc
                       WHERE l.Id_loc = ?");
$stmt->execute([$id_loc]);
$location = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$location) {
    die("Location non trouvée");
}

// Vérification et valeurs par défaut pour Montant_avance et Montant_reste
$montant_avance = $location['Montant_avance'] ?? 0;
$montant_reste = $location['Montant_reste'] ?? $location['Montant'];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Récupération des données du formulaire
        $id_fact = $_POST['id_fact'];
        $date_emission = $_POST['date_emission'];
        $date_echeance = $_POST['date_echeance'];
        $depart = $_POST['depart'];
        $code_gare = $_POST['code_gare'];
        $exercice = $_POST['exercice'];
        $dm = $_POST['dm'];
        $tva_20 = $_POST['tva_20'];
        $mois = $_POST['mois'];
        $compte_a_debuter = $_POST['compte_a_debuter'];
        $description = $_POST['description'];
        $nom_responsable = $_POST['nom_responsable_patrimoine'];
        $montant_hors_taxe = $_POST['montant_hors_taxe'];
        $statut_paiement = $_POST['statut_paiement'];
        $frais_banquaires = $_POST['frais_banquaires'] ?? 0;
        $destination = $_POST['destination'];
        $adresse_preneur = $_POST['adresse_preneur']; // Nouveau champ
        
        // Vérifier si la facture existe déjà
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM facture WHERE Id_fact = ?");
        $stmt->execute([$id_fact]);
        $facture_exists = $stmt->fetchColumn();

        if ($facture_exists) {
            // Mise à jour de la facture existante
            $stmt = $pdo->prepare("UPDATE facture SET 
                                  Date_emission = ?, Date_echeance = ?, Depart = ?, Destination = ?, Code_gare = ?, 
                                  Exercice = ?, DM = ?, TVA_20 = ?, Mois = ?, Compte_A_Debuter = ?, 
                                  Description = ?, Nom_Responsable_Patrimoine = ?, 
                                  Montant_hors_taxe = ?, Statut_paiement = ?, Frais_banquaires = ?, Adresse_preneur = ?
                                  WHERE Id_fact = ?");
            $stmt->execute([
                $date_emission, $date_echeance, $depart, $destination, $code_gare, $exercice, $dm, $tva_20,
                $mois, $compte_a_debuter, $description, $nom_responsable, $montant_hors_taxe,
                $statut_paiement, $frais_banquaires, $adresse_preneur, $id_fact
            ]);
        } else {
            // Insertion d'une nouvelle facture
            $stmt = $pdo->prepare("INSERT INTO facture 
                                  (Id_fact, Id_loc, Montant_avance, Montant_reste, Date_emission, 
                                  Date_echeance, Depart, Destination, Code_gare, Exercice, DM, TVA_20, Mois, 
                                  Compte_A_Debuter, Description, Nom_Responsable_Patrimoine, 
                                  Montant_hors_taxe, Statut_paiement, Frais_banquaires, Adresse_preneur) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $id_fact, $id_loc, $montant_avance, $montant_reste,
                $date_emission, $date_echeance, $depart, $destination, $code_gare, $exercice, $dm, $tva_20,
                $mois, $compte_a_debuter, $description, $nom_responsable, $montant_hors_taxe,
                $statut_paiement, $frais_banquaires, $adresse_preneur
            ]);
        }
        
        $pdo->commit();
        header("Location: ?id_loc=$id_loc&success=1");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Erreur lors de l'enregistrement : " . $e->getMessage();
    }
}

// Récupération des données de la facture si elle existe
$facture_data = [];
if (!empty($location['Id_fact'])) {
    $stmt = $pdo->prepare("SELECT * FROM facture WHERE Id_fact = ?");
    $stmt->execute([$location['Id_fact']]);
    $facture_data = $stmt->fetch(PDO::FETCH_ASSOC);
}

// CORRECTION : Récupération de toutes les factures pour cette location AVEC l'adresse du preneur
$stmt = $pdo->prepare("SELECT f.*, p.Adresse as adresse_preneur 
                       FROM facture f 
                       LEFT JOIN location l ON f.Id_loc = l.Id_loc 
                       LEFT JOIN preneur p ON l.Id_pre = p.Id_pre 
                       WHERE f.Id_loc = ?");
$stmt->execute([$id_loc]);
$factures = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Génération automatique de l'ID de facture
$current_year = date('Y');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM facture WHERE Id_fact LIKE ?");
$stmt->execute(["FACT-$current_year-%"]);
$facture_count = $stmt->fetchColumn() + 1;
$id_fact_auto = "FACT-$current_year-" . str_pad($facture_count, 4, '0', STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facturation - FCE</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ... (le CSS reste identique) ... */
        :root {
            --primary: #2c3e50;
            --primary-light: #3d5166;
            --secondary: #3498db;
            --success: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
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
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--primary);
        }
        
        .header h1 {
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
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
            text-decoration: none;
        }
        
        .btn-primary {
            background-color: var(--primary);
            color: var(--white);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-light);
            transform: translateY(-2px);
        }
        
        .btn-back {
            background-color: var(--gray);
            color: var(--white);
        }
        
        .btn-back:hover {
            background-color: #7f8c8d;
        }
        
        .card {
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 2rem;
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
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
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
        
        .form-readonly {
            background-color: var(--light);
            cursor: not-allowed;
        }
        
        .btn-group {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--radius);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .alert-danger {
            background-color: rgba(231, 76, 60, 0.1);
            color: #c0392b;
            border-left: 4px solid var(--danger);
        }
        
        .alert-success {
            background-color: rgba(46, 204, 113, 0.1);
            color: #27ae60;
            border-left: 4px solid var(--success);
        }
        
        /* Styles pour le tableau des factures */
        .table-container {
            overflow-x: auto;
            margin-top: 2rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            background-color: var(--white);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        
        th {
            background-color: var(--primary-light);
            color: var(--white);
            font-weight: 500;
        }
        
        tr:hover {
            background-color: rgba(52, 152, 219, 0.05);
        }
        
        .actions-cell {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }
        
        .btn-success {
            background-color: var(--success);
            color: var(--white);
        }
        
        .btn-warning {
            background-color: var(--warning);
            color: var(--white);
        }
        
        .btn-danger {
            background-color: var(--danger);
            color: var(--white);
        }
        
        .btn-success:hover {
            background-color: #27ae60;
        }
        
        .btn-warning:hover {
            background-color: #e67e22;
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        .badge {
            padding: 0.35rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .badge-success {
            background-color: rgba(46, 204, 113, 0.15);
            color: var(--success);
        }
        
        .badge-warning {
            background-color: rgba(243, 156, 18, 0.15);
            color: var(--warning);
        }
        
        .badge-danger {
            background-color: rgba(231, 76, 60, 0.15);
            color: var(--danger);
        }
        
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: var(--gray);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .actions-cell {
                flex-direction: column;
            }
            
            table {
                font-size: 0.85rem;
            }
            
            th, td {
                padding: 0.5rem;
            }
        }

    </style>
</head>
<body>
    <div class="container">
        <!-- ... (le HTML reste identique jusqu'au tableau) ... -->
        <div class="header">
            <h1><i class="fas fa-file-invoice"></i> Formulaire de Facturation</h1>
            <a href="locations.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Retour aux locations
            </a>
        </div>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?= $error_message ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Facture enregistrée avec succès !
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-info-circle"></i> Informations de la Location</h2>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">ID Location</label>
                        <input type="text" class="form-control form-readonly" value="<?= htmlspecialchars($location['Id_loc']) ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Locataire</label>
                        <input type="text" class="form-control form-readonly" value="<?= htmlspecialchars($location['preneur_nom']) ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Bailleur</label>
                        <input type="text" class="form-control form-readonly" value="<?= htmlspecialchars($location['bailleur_nom']) ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Objet</label>
                        <input type="text" class="form-control form-readonly" value="<?= htmlspecialchars($location['Objet']) ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Montant Total</label>
                        <input type="text" class="form-control form-readonly" value="<?= number_format($location['Montant'], 0, ',', ' ') ?> Ar" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Montant Avance</label>
                        <input type="text" class="form-control form-readonly" 
                               value="<?= number_format($montant_avance, 0, ',', ' ') ?> Ar" readonly>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Montant Reste</label>
                        <input type="text" class="form-control form-readonly" 
                               value="<?= number_format($montant_reste, 0, ',', ' ') ?> Ar" readonly>
                    </div>
                </div>
            </div>
        </div>
        
        <form method="POST">
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-receipt"></i> Informations de Facturation</h2>
                </div>
                <div class="card-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="id_fact" class="form-label">Numéro de Facture</label>
                            <input type="text" id="id_fact" name="id_fact" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Id_fact'] ?? $id_fact_auto) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_emission" class="form-label">Date d'émission</label>
                            <input type="date" id="date_emission" name="date_emission" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Date_emission'] ?? date('Y-m-d')) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="date_echeance" class="form-label">Date d'échéance</label>
                            <input type="date" id="date_echeance" name="date_echeance" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Date_echeance'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="depart" class="form-label">Départ</label>
                            <input type="text" id="depart" name="depart" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Depart'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="destination" class="form-label">Destination</label>
                            <input type="text" id="destination" name="destination" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Destination'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="code_gare" class="form-label">Code Gare</label>
                            <input type="text" id="code_gare" name="code_gare" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Code_gare'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="exercice" class="form-label">Exercice</label>
                            <input type="text" id="exercice" name="exercice" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Exercice'] ?? date('Y')) ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="dm" class="form-label">DM</label>
                            <input type="text" id="dm" name="dm" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['DM'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="tva_20" class="form-label">TVA 20%</label>
                            <input type="number" step="0.01" id="tva_20" name="tva_20" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['TVA_20'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="mois" class="form-label">Mois</label>
                            <select id="mois" name="mois" class="form-control" required>
                                <option value="">Sélectionner un mois</option>
                                <option value="Janvier" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Janvier') ? 'selected' : '' ?>>Janvier</option>
                                <option value="Février" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Février') ? 'selected' : '' ?>>Février</option>
                                <option value="Mars" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Mars') ? 'selected' : '' ?>>Mars</option>
                                <option value="Avril" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Avril') ? 'selected' : '' ?>>Avril</option>
                                <option value="Mai" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Mai') ? 'selected' : '' ?>>Mai</option>
                                <option value="Juin" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Juin') ? 'selected' : '' ?>>Juin</option>
                                <option value="Juillet" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Juillet') ? 'selected' : '' ?>>Juillet</option>
                                <option value="Août" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Août') ? 'selected' : '' ?>>Août</option>
                                <option value="Septembre" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Septembre') ? 'selected' : '' ?>>Septembre</option>
                                <option value="Octobre" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Octobre') ? 'selected' : '' ?>>Octobre</option>
                                <option value="Novembre" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Novembre') ? 'selected' : '' ?>>Novembre</option>
                                <option value="Décembre" <?= (isset($facture_data['Mois']) && $facture_data['Mois'] == 'Décembre') ? 'selected' : '' ?>>Décembre</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="compte_a_debuter" class="form-label">Compte à Débuter</label>
                            <input type="text" id="compte_a_debuter" name="compte_a_debuter" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Compte_A_Debuter'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"><?= htmlspecialchars($facture_data['Description'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="nom_responsable_patrimoine" class="form-label">Nom Responsable Patrimoine</label>
                            <input type="text" id="nom_responsable_patrimoine" name="nom_responsable_patrimoine" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Nom_Responsable_Patrimoine'] ?? '') ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="montant_hors_taxe" class="form-label">Montant Hors Taxe</label>
                            <input type="number" id="montant_hors_taxe" name="montant_hors_taxe" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Montant_hors_taxe'] ?? $location['Montant']) ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="statut_paiement" class="form-label">Statut Paiement</label>
                            <select id="statut_paiement" name="statut_paiement" class="form-control" required>
                                <option value="">Sélectionner un statut</option>
                                <option value="Payé" <?= (isset($facture_data['Statut_paiement']) && $facture_data['Statut_paiement'] == 'Payé') ? 'selected' : '' ?>>Payé</option>
                                <option value="Impayé" <?= (isset($facture_data['Statut_paiement']) && $facture_data['Statut_paiement'] == 'Impayé') ? 'selected' : '' ?>>Impayé</option>
                                <option value="Partiellement payé" <?= (isset($facture_data['Statut_paiement']) && $facture_data['Statut_paiement'] == 'Partiellement payé') ? 'selected' : '' ?>>Partiellement payé</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="frais_banquaires" class="form-label">Frais Banquaires</label>
                            <input type="number" step="0.01" id="frais_banquaires" name="frais_banquaires" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Frais_banquaires'] ?? '0') ?>">
                        </div>

                        <div class="form-group">
                            <label for="adresse_preneur" class="form-label">Adresse du Preneur</label>
                            <input type="text" id="adresse_preneur" name="adresse_preneur" class="form-control" 
                                   value="<?= htmlspecialchars($facture_data['Adresse_preneur'] ?? $location['preneur_adresse'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer la Facture
                        </button>
                        <a href="locations.php" class="btn btn-back">
                            <i class="fas fa-times"></i> Annuler
                        </a>
                    </div>
                </div>
            </div>
        </form>


        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-list"></i> Liste des Factures</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <?php if (empty($factures)): ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Aucune facture enregistrée pour cette location.</p>
                        </div>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Numéro Facture</th>
                                    <th>ID Location</th>
                                    <th>Date d'émission</th>
                                    <th>Date d'échéance</th>
                                    <th>Départ</th>
                                    <th>Destination</th>
                                    <th>Code Gare</th>
                                    <th>Exercice</th>
                                    <th>DM</th>
                                    <th>TVA 20%</th>
                                    <th>Mois</th>
                                    <th>Compte à Débuter</th>
                                    <th>Description</th>
                                    <th>Nom Responsable Patrimoine</th>
                                    <th>Montant Hors Taxe (Ar)</th>
                                    <th>Statut Paiement</th>
                                    <th>Frais Banquaires (Ar)</th>
                                    <th>Adresse Preneur</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($factures as $facture): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($facture['Id_fact']) ?></td>
                                        <td><?= htmlspecialchars($facture['Id_loc']) ?></td>
                                        <td><?= htmlspecialchars($facture['Date_emission'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['Date_echeance'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['Depart'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['Destination'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['Code_gare'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['Exercice'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['DM'] ?? 'N/A') ?></td>
                                        <td><?= number_format($facture['TVA_20'] ?? 0, 2, ',', ' ') ?></td>
                                        <td><?= htmlspecialchars($facture['Mois'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['Compte_A_Debuter'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['Description'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($facture['Nom_Responsable_Patrimoine'] ?? 'N/A') ?></td>
                                        <td><?= number_format($facture['Montant_hors_taxe'] ?? 0, 0, ',', ' ') ?></td>
                                        <td>
                                            <span class="badge <?= ($facture['Statut_paiement'] == 'Payé') ? 'badge-success' : (($facture['Statut_paiement'] == 'Impayé') ? 'badge-danger' : 'badge-warning') ?>">
                                                <?= htmlspecialchars($facture['Statut_paiement'] ?? 'N/A') ?>
                                            </span>
                                        </td>
                                        <td><?= number_format($facture['Frais_banquaires'] ?? 0, 2, ',', ' ') ?></td>
                                        <!-- CORRECTION : Affichage de l'adresse du preneur -->
                                        <td><?= htmlspecialchars($facture['adresse_preneur'] ?? 'N/A') ?></td>
                                        <td class="actions-cell">
                                            <a href="print_facture.php?id_fact=<?= htmlspecialchars($facture['Id_fact']) ?>" class="btn btn-sm btn-success" target="_blank">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="?id_loc=<?= htmlspecialchars($id_loc) ?>&id_fact=<?= htmlspecialchars($facture['Id_fact']) ?>&edit=1" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?id_loc=<?= htmlspecialchars($id_loc) ?>&id_fact=<?= htmlspecialchars($facture['Id_fact']) ?>&delete=1" class="btn btn-sm btn-danger" onclick="return confirm('Voulez-vous vraiment supprimer cette facture ?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // ... (le JavaScript reste identique) ...
        document.addEventListener('DOMContentLoaded', function() {
            // Calcul automatique de la TVA si le montant hors taxe est modifié
            const montantHorsTaxe = document.getElementById('montant_hors_taxe');
            const tva20 = document.getElementById('tva_20');
            
            if (montantHorsTaxe && tva20) {
                montantHorsTaxe.addEventListener('change', function() {
                    const montant = parseFloat(this.value) || 0;
                    tva20.value = (montant * 0.2).toFixed(2);
                });
            }
            
            // Définir la date d'échéance à 30 jours après la date d'émission
            const dateEmission = document.getElementById('date_emission');
            const dateEcheance = document.getElementById('date_echeance');
            
            if (dateEmission && dateEcheance) {
                dateEmission.addEventListener('change', function() {
                    if (this.value && !dateEcheance.value) {
                        const emissionDate = new Date(this.value);
                        emissionDate.setDate(emissionDate.getDate() + 30);
                        const echeanceDate = emissionDate.toISOString().split('T')[0];
                        dateEcheance.value = echeanceDate;
                    }
                });
            }
        });

        // Gestion de la suppression
        const deleteLinks = document.querySelectorAll('.btn-danger');
        deleteLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                if (!confirm('Voulez-vous vraiment supprimer cette facture ?')) {
                    e.preventDefault();
                }
            });
        });

        // Gestion de la modification (pré-remplissage du formulaire si un ID de facture est fourni)
        const urlParams = new URLSearchParams(window.location.search);
        const editFactureId = urlParams.get('edit');
        if (editFactureId) {
            // Simuler une requête pour pré-remplir le formulaire (à adapter avec une API ou PHP)
            fetch(`get_facture.php?id_fact=${editFactureId}`)
                .then(response => response.json())
                .then(data => {
                    if (data) {
                        document.getElementById('id_fact').value = data.Id_fact || '';
                        document.getElementById('date_emission').value = data.Date_emission || '';
                        document.getElementById('date_echeance').value = data.Date_echeance || '';
                        document.getElementById('depart').value = data.Depart || '';
                        document.getElementById('destination').value = data.Destination || '';
                        document.getElementById('code_gare').value = data.Code_gare || '';
                        document.getElementById('exercice').value = data.Exercice || '';
                        document.getElementById('dm').value = data.DM || '';
                        document.getElementById('tva_20').value = data.TVA_20 || '';
                        document.getElementById('mois').value = data.Mois || '';
                        document.getElementById('compte_a_debuter').value = data.Compte_A_Debuter || '';
                        document.getElementById('description').value = data.Description || '';
                        document.getElementById('nom_responsable_patrimoine').value = data.Nom_Responsable_Patrimoine || '';
                        document.getElementById('montant_hors_taxe').value = data.Montant_hors_taxe || '';
                        document.getElementById('statut_paiement').value = data.Statut_paiement || '';
                        document.getElementById('frais_banquaires').value = data.Frais_banquaires || 0;
                        document.getElementById('adresse_preneur').value = data.Adresse_preneur || '';
                    }
                })
                .catch(error => console.error('Erreur lors du chargement de la facture :', error));
        }

        // Gestion de l'impression (optionnel, peut être géré côté serveur)
        /*const printLinks = document.querySelectorAll('.btn-success');
        printLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                // L'impression est gérée par le lien target="_blank" vers print_facture.php
                // Ajout d'une confirmation si nécessaire
                if (!confirm('Voulez-vous imprimer cette facture ?')) {
                    e.preventDefault();
                }
            });
        });*/

    </script>    
</body>
</html>