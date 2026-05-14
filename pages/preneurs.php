<?php
require '../includes/config.php';
require '../includes/header.php';

// Traitement du formulaire CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['enregistrer'])) {
        $id = $_POST['id'] ?? null;
        $nom_org = $_POST['nom_org'];
        $representant = $_POST['representant'];
        $adresse = $_POST['adresse'];

        if ($id) {
            $stmt = $pdo->prepare("UPDATE preneur SET Nom_org = ?, Representant = ?, Adresse = ? WHERE Id_pre = ?");
            $stmt->execute([$nom_org, $representant, $adresse, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO preneur (Id_pre, Nom_org, Representant, Adresse) VALUES (?, ?, ?, ?)");
            $new_id = 'PRE_'.uniqid();
            $stmt->execute([$new_id, $nom_org, $representant, $adresse]);
        }
        header("Location: preneurs.php?success=1");
        exit();
    } elseif (isset($_POST['supprimer'])) {
        $stmt = $pdo->prepare("DELETE FROM preneur WHERE Id_pre = ?");
        $stmt->execute([$_POST['id']]);
        header("Location: preneurs.php?success=1");
        exit();
    }
}

// Récupération des preneurs
$search = $_GET['search'] ?? '';
$where = $search ? "WHERE Nom_org LIKE ? OR Representant LIKE ? OR Adresse LIKE ?" : "";
$params = $search ? ["%$search%", "%$search%", "%$search%"] : [];

$stmt = $pdo->prepare("SELECT * FROM preneur $where ORDER BY Nom_org");
$stmt->execute($params);
$preneurs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FCE - Gestion des Preneurs</title>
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
            background: url('../images/fce2.jpg') center/cover no-repeat;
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
        
        textarea.form-control {
            min-height: 100px;
            resize: vertical;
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
            padding: 0.6rem 0.8rem;
            border-radius: 6px;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: none;
            margin: 0 0.25rem;
            min-width: 35px;
            min-height: 35px;
            text-decoration: none;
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
            
            .table td, .table th {
                padding: 0.5rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <div class="hero-image">
            <div class="hero-content">
                <h1>Gestion des Preneurs</h1>
                <p>Fanarantsoa Côte-Est - Système de gestion des locations</p>
            </div>
        </div>
        
        <div class="main-content">
            <div class="header-buttons">
                <a href="../index.php" class="header-btn btn-back" title="Retour au dashboard">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="preneurs.php" class="header-btn btn-refresh" title="Actualiser la page">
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
                    <?= isset($_GET['edit']) ? 'Modifier' : 'Ajouter' ?> un Preneur
                </h2>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="id" value="<?= $_GET['edit'] ?? '' ?>">
                            
                            <div class="form-group">
                                <label for="nom_org" class="form-label">Nom Organisation</label>
                                <input type="text" id="nom_org" name="nom_org" class="form-control" 
                                       value="<?= isset($_GET['edit']) ? htmlspecialchars($pdo->query("SELECT Nom_org FROM preneur WHERE Id_pre = '{$_GET['edit']}'")->fetchColumn()) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="representant" class="form-label">Représentant</label>
                                <input type="text" id="representant" name="representant" class="form-control" 
                                       value="<?= isset($_GET['edit']) ? htmlspecialchars($pdo->query("SELECT Representant FROM preneur WHERE Id_pre = '{$_GET['edit']}'")->fetchColumn()) : '' ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="adresse" class="form-label">Adresse</label>
                                <textarea id="adresse" name="adresse" class="form-control" rows="3"><?= isset($_GET['edit']) ? htmlspecialchars($pdo->query("SELECT Adresse FROM preneur WHERE Id_pre = '{$_GET['edit']}'")->fetchColumn()) : '' ?></textarea>
                            </div>
                            
                            <div class="btn-group">
                                <button type="submit" name="enregistrer" class="btn btn-success">
                                    <i class="fas fa-save"></i> Enregistrer
                                </button>
                                <?php if(isset($_GET['edit'])): ?>
                                    <a href="preneurs.php" class="btn btn-outline">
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
                               placeholder="Rechercher par nom, représentant ou adresse..." 
                               value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i> <span class="search-text">Rechercher</span>
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="section">
                <h2 class="section-title">
                    <i class="fas fa-list"></i> Liste des Preneurs
                </h2>
                
                <?php if (empty($preneurs)): ?>
                    <div class="empty-state">
                        <i class="fas fa-users-slash"></i>
                        <h3>Aucun preneur trouvé</h3>
                        <p>Commencez par ajouter un nouveau preneur</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Organisation</th>
                                    <th>Représentant</th>
                                    <th>Adresse</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($preneurs as $preneur): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($preneur['Id_pre']) ?></strong></td>
                                    <td><?= htmlspecialchars($preneur['Nom_org']) ?></td>
                                    <td><?= htmlspecialchars($preneur['Representant']) ?></td>
                                    <td><?= htmlspecialchars($preneur['Adresse'] ?? 'Non spécifiée') ?></td>
                                    <td style="white-space: nowrap; text-align: center;">
                                        <div class="action-buttons">
                                            <a href="preneurs.php?edit=<?= $preneur['Id_pre'] ?>" class="action-btn edit-btn" title="Modifier">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" style="display: inline-block; margin: 0;">
                                                <input type="hidden" name="id" value="<?= $preneur['Id_pre'] ?>">
                                                <button type="submit" name="supprimer" class="action-btn delete-btn" title="Supprimer"
                                                        onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce preneur ?')">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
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
            // Sélection du formulaire et des champs
            const form = document.querySelector('form');
            const nomOrgInput = document.querySelector('#nom_org');
            const representantInput = document.querySelector('#representant');
            const adresseInput = document.querySelector('#adresse');
            
            // Fonction pour créer un message d'erreur
            function createErrorMessage(input, message) {
                // Supprimer les messages d'erreur existants
                const existingError = input.parentElement.querySelector('.error-message');
                if (existingError) {
                    existingError.remove();
                }
                
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.textContent = message;
                input.parentElement.appendChild(errorDiv);
                
                // Styliser le champ en erreur
                input.style.borderColor = '#e74c3c';
                input.style.boxShadow = '0 0 0 3px rgba(231, 76, 60, 0.2)';
            }
            
            // Fonction pour supprimer les messages d'erreur
            function clearErrorMessages(input) {
                const errorDiv = input.parentElement.querySelector('.error-message');
                if (errorDiv) {
                    errorDiv.remove();
                }
                input.style.borderColor = '';
                input.style.boxShadow = '';
            }
            
            // Expression régulière pour valider les caractères autorisés
            // Autorise : lettres (accentuées incluses), chiffres, espaces, tirets, apostrophes, virgules, points
            const validPattern = /^[A-Za-zÀ-ÿ0-9\s'-,.]+$/;
            
            // Expression régulière pour détecter les séquences répétitives de chiffres
            const repetitiveNumberPattern = /^(\d)\1{4,}$/;
            
            // Expression régulière pour détecter les entrées composées uniquement de chiffres
            const onlyNumbersPattern = /^\d+$/;
            
            // Validation du champ Nom Organisation
            function validateNomOrg() {
                const value = nomOrgInput.value.trim();
                
                if (!value) {
                    createErrorMessage(nomOrgInput, 'Le nom de l\'organisation est requis');
                    return false;
                }
                
                if (!validPattern.test(value)) {
                    createErrorMessage(nomOrgInput, 'Le nom de l\'organisation ne peut contenir que des lettres, chiffres, espaces, tirets et apostrophes');
                    return false;
                }
                
                if (onlyNumbersPattern.test(value)) {
                    createErrorMessage(nomOrgInput, 'Le nom de l\'organisation ne peut pas être composé uniquement de chiffres');
                    return false;
                }
                
                if (repetitiveNumberPattern.test(value)) {
                    createErrorMessage(nomOrgInput, 'Le nom de l\'organisation ne peut pas être une séquence répétitive de chiffres (ex: 11111)');
                    return false;
                }
                
                if (value.length < 2) {
                    createErrorMessage(nomOrgInput, 'Le nom de l\'organisation doit contenir au moins 2 caractères');
                    return false;
                }
                
                clearErrorMessages(nomOrgInput);
                return true;
            }
            
            // Validation du champ Représentant
            function validateRepresentant() {
                const value = representantInput.value.trim();
                
                if (!value) {
                    createErrorMessage(representantInput, 'Le nom du représentant est requis');
                    return false;
                }
                
                if (!validPattern.test(value)) {
                    createErrorMessage(representantInput, 'Le nom du représentant ne peut contenir que des lettres, chiffres, espaces, tirets et apostrophes');
                    return false;
                }
                
                if (onlyNumbersPattern.test(value)) {
                    createErrorMessage(representantInput, 'Le nom du représentant ne peut pas être composé uniquement de chiffres');
                    return false;
                }
                
                if (repetitiveNumberPattern.test(value)) {
                    createErrorMessage(representantInput, 'Le nom du représentant ne peut pas être une séquence répétitive de chiffres (ex: 11111)');
                    return false;
                }
                
                if (value.length < 2) {
                    createErrorMessage(representantInput, 'Le nom du représentant doit contenir au moins 2 caractères');
                    return false;
                }
                
                clearErrorMessages(representantInput);
                return true;
            }
            
            // Validation du champ Adresse
            function validateAdresse() {
                const value = adresseInput.value.trim();
                
                if (!value) {
                    createErrorMessage(adresseInput, 'L\'adresse est requise');
                    return false;
                }
                
                if (value.length < 5) {
                    createErrorMessage(adresseInput, 'L\'adresse doit contenir au moins 5 caractères');
                    return false;
                }
                
                clearErrorMessages(adresseInput);
                return true;
            }
            
            // Écouteur pour la soumission du formulaire
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                if (!validateNomOrg()) {
                    isValid = false;
                }
                
                if (!validateRepresentant()) {
                    isValid = false;
                }
                
                if (!validateAdresse()) {
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                }
            });
            
            // Validation en temps réel
            nomOrgInput.addEventListener('input', validateNomOrg);
            representantInput.addEventListener('input', validateRepresentant);
            adresseInput.addEventListener('input', validateAdresse);
            
            // Confirmation avant suppression
            document.querySelectorAll('.delete-btn').forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                        e.preventDefault();
                    }
                });
            });
            
            // Animation pour les cartes
            document.querySelectorAll('.card').forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, 100 * index);
            });
            
            // Animation pour le bouton d'actualisation
            document.querySelector('.btn-refresh').addEventListener('click', function(e) {
                const icon = this.querySelector('i');
                icon.classList.remove('fa-sync-alt');
                icon.classList.add('fa-spinner', 'fa-spin');
                setTimeout(() => {
                    icon.classList.remove('fa-spinner', 'fa-spin');
                    icon.classList.add('fa-sync-alt');
                }, 1000);
            });
            
            // Masquer le texte "Rechercher" sur mobile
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