<?php
require '../includes/config.php';
require '../includes/header.php';

if (!isset($_GET['id'])) {
    header("Location: conventions_list.php");
    exit();
}

$conventionId = $_GET['id'];

try {
    $stmt = $pdo->prepare("SELECT l.*, 
                          CONCAT(p.Nom, ' ', p.Prenom) AS Preneur_nom,
                          CONCAT(b.Nom, ' ', b.Prenom) AS Bailleur_nom,
                          c.Delai_des, c.Penalites
                          FROM location l
                          JOIN preneur p ON l.Id_pre = p.Id_pre
                          JOIN bailleur b ON l.Id_bail = b.Id_bail
                          LEFT JOIN conditions c ON l.Id_loc = c.Id_loc
                          WHERE l.Id_loc = ?");
    $stmt->execute([$conventionId]);
    $convention = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$convention) {
        header("Location: conventions_list.php");
        exit();
    }
} catch (PDOException $e) {
    die("Erreur de base de données: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Convention <?= htmlspecialchars($conventionId) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .convention-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background: #fff;
            border: 1px solid #ddd;
        }
        .convention-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .convention-title {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 1rem;
        }
        .convention-body {
            line-height: 1.6;
        }
        .convention-section {
            margin-bottom: 1.5rem;
        }
        .convention-section-title {
            font-weight: bold;
            margin-bottom: 0.5rem;
            border-bottom: 1px solid #ddd;
            padding-bottom: 0.3rem;
        }
        .signature-area {
            display: flex;
            justify-content: space-between;
            margin-top: 3rem;
        }
        .signature {
            width: 45%;
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #000;
            margin-top: 3rem;
            padding-top: 0.5rem;
        }
        .btn-print {
            display: block;
            margin: 2rem auto;
            padding: 0.5rem 1rem;
            background-color: #0d6efd;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <div class="main-content">
            <div class="convention-container">
                <div class="convention-header">
                    <div class="convention-title">CONVENTION DE LOCATION N° <?= htmlspecialchars($conventionId) ?></div>
                    <div>Fait à Fianarantsoa, le <?= date('d/m/Y', strtotime($convention['Date_deb'])) ?></div>
                </div>
                
                <div class="convention-body">
                    <div class="convention-section">
                        <div class="convention-section-title">ENTRE LES SOUSSIGNÉS</div>
                        <p><strong>Le Bailleur:</strong> <?= htmlspecialchars($convention['Bailleur_nom']) ?></p>
                        <p><strong>Le Preneur:</strong> <?= htmlspecialchars($convention['Preneur_nom']) ?></p>
                    </div>
                    
                    <div class="convention-section">
                        <div class="convention-section-title">OBJET</div>
                        <p>La présente convention a pour objet la location de <?= htmlspecialchars($convention['Objet']) ?> situé à <?= htmlspecialchars($convention['Place']) ?> pour la période du <?= date('d/m/Y', strtotime($convention['Date_deb'])) ?> au <?= date('d/m/Y', strtotime($convention['Date_fin'])) ?>.</p>
                    </div>
                    
                    <div class="convention-section">
                        <div class="convention-section-title">CONDITIONS FINANCIÈRES</div>
                        <p>Le montant de la location est fixé à <?= number_format($convention['Montant'], 0, ',', ' ') ?> Ariary.</p>
                        <p><strong>Statut de paiement:</strong> <?= htmlspecialchars($convention['Statut']) ?></p>
                    </div>
                    
                    <div class="convention-section">
                        <div class="convention-section-title">CONDITIONS PARTICULIÈRES</div>
                        <p><strong>Délai de désinstallation:</strong> <?= htmlspecialchars($convention['Delai_des']) ?></p>
                        <p><strong>Pénalités:</strong> <?= htmlspecialchars($convention['Penalites']) ?></p>
                    </div>
                    
                    <div class="signature-area">
                        <div class="signature">
                            <p>Le Bailleur</p>
                            <div class="signature-line"></div>
                        </div>
                        <div class="signature">
                            <p>Le Preneur</p>
                            <div class="signature-line"></div>
                        </div>
                    </div>
                </div>
                
                <div class="btn-group">
                    <button onclick="window.print()" class="btn-print">
                        <i class="fas fa-print"></i> Imprimer la convention
                    </button>
                    <a href="conventions_list.php" class="btn-print" style="background-color: #6c757d; text-decoration: none;">
                        <i class="fas fa-arrow-left"></i> Retour à la liste
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>