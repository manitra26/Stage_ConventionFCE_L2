<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require '../includes/config.php';

// Validation des paramètres
$id_fact = $_GET['id_fact'] ?? '';
if (empty($id_fact)) {
    die("Erreur : Aucune facture sélectionnée");
}

// Vérification de la connexion
if (!isset($pdo)) {
    die("Erreur : \$pdo n'est pas défini. Vérifiez config.php.");
}

// Récupération des données
$stmt = $pdo->prepare("SELECT f.*, l.*, p.Representant as preneur_nom, p.Adresse as preneur_adresse, b.Representant as bailleur_nom
                       FROM facture f
                       LEFT JOIN location l ON f.Id_loc = l.Id_loc 
                       LEFT JOIN preneur p ON l.Id_pre = p.Id_pre
                       LEFT JOIN bailleur b ON l.Id_bail = b.Id_bail
                       WHERE f.Id_fact = ?");
$stmt->execute([$id_fact]);
$facture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$facture) {
    die("Facture non trouvée pour l'ID : " . htmlspecialchars($id_fact));
}

// Vérification et valeurs par défaut
$montant_total_ttc = $facture['Montant'] ?? 150000; // Basé sur l'image
$montant_hors_taxe = $facture['Montant_hors_taxe'] ?? 150000;
$tva_20 = $facture['TVA_20'] ?? 0;
$frais_bancaires = $facture['Frais_banquaires'] ?? 0;

// Formater les dates
function formatDateFrench($date) {
    $months = [
        'January' => 'janvier', 'February' => 'février', 'March' => 'mars',
        'April' => 'avril', 'May' => 'mai', 'June' => 'juin',
        'July' => 'juillet', 'August' => 'août', 'September' => 'septembre',
        'October' => 'octobre', 'November' => 'novembre', 'December' => 'décembre'
    ];
    $english_month = date('F', strtotime($date));
    $french_month = $months[$english_month];
    return date('d', strtotime($date)) . ' ' . $french_month . ' ' . date('Y', strtotime($date));
}

$date_emission_formatted = formatDateFrench($facture['Date_emission'] ?? '2025-06-01'); // Ajusté pour JUIN 2025

// Fonction pour convertir en lettres
function nombreEnLettres($nombre) {
    if ($nombre == 0) return 'zéro';
    $unites = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf'];
    $dizaines = ['', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingt', 'quatre-vingt-dix'];
    $centaines = ['', 'cent', 'deux cents', 'trois cents', 'quatre cents', 'cinq cents', 'six cents', 'sept cents', 'huit cents', 'neuf cents'];
    $texte = '';
    if ($nombre >= 1000000) {
        $millions = floor($nombre / 1000000);
        $texte .= nombreEnLettres($millions) . ' million ';
        $nombre %= 1000000;
    }
    if ($nombre >= 1000) {
        $milliers = floor($nombre / 1000);
        if ($milliers > 1) $texte .= nombreEnLettres($milliers) . ' mille ';
        else $texte .= 'mille ';
        $nombre %= 1000;
    }
    if ($nombre >= 100) {
        $centaine = floor($nombre / 100);
        $texte .= $centaines[$centaine] . ' ';
        $nombre %= 100;
    }
    if ($nombre > 0) {
        if ($nombre < 10) $texte .= $unites[$nombre];
        elseif ($nombre < 20) {
            switch ($nombre) {
                case 10: $texte .= 'dix'; break;
                case 11: $texte .= 'onze'; break;
                case 12: $texte .= 'douze'; break;
                case 13: $texte .= 'treize'; break;
                case 14: $texte .= 'quatorze'; break;
                case 15: $texte .= 'quinze'; break;
                case 16: $texte .= 'seize'; break;
                default: $texte .= 'dix-' . $unites[$nombre - 10];
            }
        } else {
            $dizaine = floor($nombre / 10);
            $unite = $nombre % 10;
            $texte .= $dizaines[$dizaine];
            if ($unite > 0) $texte .= '-' . $unites[$unite];
        }
    }
    return trim($texte);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture - <?= htmlspecialchars($facture['Id_fact']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Times New Roman', serif; line-height: 1.6; color: #000; background-color: #fff; margin: 0; padding: 20px; font-size: 14px; }
        .facture-container { max-width: 800px; margin: 0 auto; padding: 30px; background: white; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); }
        .action-buttons { display: flex; justify-content: flex-end; gap: 15px; margin-bottom: 30px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; padding: 12px 24px; border-radius: 6px; font-weight: 500; text-decoration: none; transition: all 0.3s ease; cursor: pointer; border: none; font-size: 14px; }
        .btn-print { background-color: #3498db; color: white; box-shadow: 0 2px 5px rgba(52, 152, 219, 0.3); }
        .btn-print:hover { background-color: #2980b9; transform: translateY(-2px); box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3); }
        .btn-back { background-color: #f1f1f1; color: #333; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1); }
        .btn-back:hover { background-color: #e1e1e1; transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        .btn i { margin-right: 8px; font-size: 16px; }
        .header-container { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #2980b9; }
        .logo-container { flex: 0 0 auto; margin-right: 20px; }
        .logo-fce { width: 90px; height: 90px; display: flex; align-items: center; justify-content: center; font-size: 12px; color: #666; background-color: #f8f9fa; padding: 10px; }
        .header-info { flex: 1; text-align: center; margin-right: 20px; }
        .company-name { font-size: 16px; font-weight: bold; text-transform: uppercase; margin: 5px 0; }
        .company-location { font-size: 14px; font-weight: bold; margin: 3px 0; }
        .facture-title { font-weight: bold; font-size: 16px; margin: 10px 0 5px 0; }
        .facture-details { font-size: 14px; margin-left: 500px; text-align: center; margin-top: -130px; }
        .facture-details p { margin: 5px 0; }
        .content { font-size: 14px; line-height: 1.8; text-align: justify; }
        .content p { margin: 15px 0; }
        .content strong { font-weight: bold; }
        .facture-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .facture-table th, .facture-table td { border: 1px solid #000; padding: 8px; text-align: left; }
        .facture-table th { background-color: #f8f9fa; font-weight: bold; }
        .info-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .info-table th, .info-table td { border: 1px solid #000; padding: 8px; text-align: left; }
        .info-table th { background-color: #f8f9fa; font-weight: bold; width: 30%; }
        .signatures { display: flex; justify-content: space-between; margin-top: 50px; }
        .signature-block { width: 45%; text-align: center; }
        .signature-line { margin-top: 50px; padding-top: 5px; width: 200px; margin-left: auto; margin-right: auto; }
        .footer { margin-top: 40px; text-align: center; font-size: 13px; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; padding-top: 3px; border-top: 3px solid #2980b9; line-height: 1.0; }
        .head { margin-right: 150px; }
        @media print { body { padding: 0; margin: 0; font-size: 12px; line-height: 1.6; } .facture-container { width: 100%; padding: 15mm; margin: 0; box-shadow: none; border: none; } .action-buttons { display: none !important; } .company-name, .company-location, .facture-title, .facture-details, .content { font-size: 16px; } .logo-fce { width:90px;height:90px; } @page { margin: 5mm; } }
    </style>
</head>
<body>
    <div class="facture-container">
        <div class="action-buttons">
            <button onclick="window.print()" class="btn btn-print"><i class="fas fa-print"></i> Imprimer</button>
            <a href="factures.php?id_loc=<?= htmlspecialchars($facture['Id_loc']) ?>" class="btn btn-back"><i class="fas fa-arrow-left"></i> Retour</a>
        </div>
        <div class="header-container">
            <div class="logo-container">
                <div class="logo-fce">
                    <img src="../images/Image2.png" alt="Logo FCE" style="max-width: 100%; max-height: 100%;">
                </div>
            </div>
            <div class="header-info">
                <div class="head">
                    <p class="company-location">RESEAU NATIONAL DES CHEMINS</p>
                    <p class="company-location">DE FER MALAGASY</p>
                    <p class="company-name">DIRECTION DE LA F.C.E</p>
                    <p class="company-location">LIGNE FERROVIAIRE FIANARANTSOA</p>
                    <p class="company-location">COTE_EST</p>
                </div>
                <div class="facture-details">
                    <p><strong>DM :</strong> <?= htmlspecialchars($facture['DM'] ?? 'N/A') ?></p>
                    <p><strong>Facture N° :</strong> <?= htmlspecialchars($facture['Id_fact']) ?></p>
                    <p><strong>Exercice :</strong> <?= htmlspecialchars($facture['Exercice'] ?? '2025') ?></p>
                    <p><strong>Mois :</strong> <?= htmlspecialchars($facture['Mois'] ?? 'JUIN') ?></p>
                </div>
            </div>
        </div>
        <div class="content">
            <table class="info-table">
                <tr>
                    <th>Compte à débuter</th>
                    <td>41 580 001</td>
                    <td><?= number_format($montant_total_ttc, 0, ',', ' ') ?> Ar</td>
                    <td rowspan="5"><?= htmlspecialchars($facture['preneur_nom'] ?? 'RAZAFIMBELO Guy') ?></td>
                </tr>
                <tr>
                    <th>Convention N°</th>
                    <td colspan="2">480 002/PARK/2024</td>
                </tr>
                <tr>
                    <th>Code gare</th>
                    <td colspan="2">480</td>
                </tr>
                <tr>
                    <th>Départ : FIANARANTSOA</th>
                    <th>Destination</th>
                    <td>FIANARANTSOA</td>
                </tr>
                <tr>
                    <th>Code tarif</th>
                    <td colspan="2"></td>
                </tr>
                <tr>
                    <th>Compte à créditer</th>
                    <td colspan="3">Ambalapaiso FIA FIANARANTSOA</td>
                </tr>
                <tr>
                    <th>Montant hors taxe</th>
                    <td colspan="3"><?= number_format($montant_hors_taxe, 0, ',', ' ') ?> Ar</td>
                </tr>
                <tr>
                    <th>TVA 20%</th>
                    <td colspan="3"><?= number_format($tva_20, 0, ',', ' ') ?> Ar</td>
                </tr>
                <tr>
                    <th>Frais bancaire</th>
                    <td colspan="3"><?= number_format($frais_bancaires, 0, ',', ' ') ?> Ar</td>
                </tr>
            </table>

            <p><strong>RÉFÉRENCE</strong></p>
            <p><strong>LIBELLES</strong></p>
            <p>Location Parking VU FIA</p>
            <p>mois de JUIN 2025</p>
            <p><strong>Location : LIBELLES</strong></p>
            <p>Montant(Ar) : <?= number_format($montant_total_ttc, 0, ',', ' ') ?></p>
            <p>A régulariser avant dix (10) jours après la réception de la présente facture</p>

            <p>
                <strong><?= htmlspecialchars($facture['preneur_nom'] ?? 'RAZAFIMBELO Guy') ?></strong><br>
                <?= htmlspecialchars($facture['preneur_adresse'] ?? 'Lot 262/3702 Andavale') ?>
            </p>

            <p>Fait à Fianarantsoa, le <?= $date_emission_formatted ?></p>
            <div class="signatures">
                <div class="signature-block"><p>Le Directeur Adjoint de la F.C.E</p><div class="signature-line"></div><p><?= htmlspecialchars($facture['bailleur_nom']) ?></p></div>
                <div class="signature-block"><p>Le Chef de Service Patrimoine</p><div class="signature-line"></div><p><?= htmlspecialchars($facture['Nom_Responsable_Patrimoine']) ?></p></div>
            </div>
        </div>
        <div class="footer">
            <strong><p>1, Avenue du Général Leclerc Ampasambazaha Fianarantsoa 301 – BP 1003</p></strong>
            <strong><p>Tel: 020 85 001 27 – 038 92 932 14 – 034 55 499 17</p></strong>
            <strong><p>Email: contact.fce@fce.mg</p></strong>
        </div>
    </div>
</body>
</html>