<?php
require '../includes/config.php';
//require '../includes/header.php';

// Vérification de l'authentification
//if (!isset($_SESSION['user_id'])) {
    //header('Location: ../login.php');
    //exit();
//}

// Validation des paramètres
$id_loc = $_GET['id_loc'] ?? '';
if (empty($id_loc)) {
    die("Erreur : Aucune location sélectionnée");
}

// Récupération des données de la location
// Récupération des données de la location AVEC les informations de facture
$stmt = $pdo->prepare("SELECT l.*, c.Delai_des, c.Penalites, 
                              p.Representant as preneur_nom,
                              b.Representant as bailleur_nom,
                              f.Montant_avance, f.Montant_reste
                       FROM location l 
                       LEFT JOIN conditions c ON l.Id_loc = c.Id_loc 
                       LEFT JOIN preneur p ON l.Id_pre = p.Id_pre
                       LEFT JOIN bailleur b ON l.Id_bail = b.Id_bail
                       LEFT JOIN facture f ON l.Id_loc = f.Id_loc
                       WHERE l.Id_loc = ?");$stmt->execute([$id_loc]);
$location = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$location) {
    die("Location non trouvée");
}

// Vérification et valeurs par défaut pour Montant_avance et Montant_reste
$montant_avance = $location['Montant_avance'] ?? 0;
$montant_reste = $location['Montant_reste'] ?? $location['Montant'];

// Calculer le nombre de jours
$date_deb = new DateTime($location['Date_deb']);
$date_fin = new DateTime($location['Date_fin']);
$duree = $date_deb->diff($date_fin)->days + 1;

// Calculer le montant total
$montant_total = $location['Montant'];

// Formater les dates en français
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

$date_debut_formatted = formatDateFrench($location['Date_deb']);
$date_fin_formatted = formatDateFrench($location['Date_fin']);
$date_contrat = formatDateFrench(date('Y-m-d'));

// Fonction pour convertir les nombres en lettres
function nombreEnLettres($nombre) {
    if ($nombre == 0) {
        return 'zéro';
    }
    
    $unites = array('', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf');
    $dizaines = array('', 'dix', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingt', 'quatre-vingt-dix');
    $centaines = array('', 'cent', 'deux cents', 'trois cents', 'quatre cents', 'cinq cents', 'six cents', 'sept cents', 'huit cents', 'neuf cents');
    
    $texte = '';
    
    // Millions
    if ($nombre >= 1000000) {
        $millions = floor($nombre / 1000000);
        $texte .= nombreEnLettres($millions) . ' million ';
        $nombre %= 1000000;
    }
    
    // Milliers
    if ($nombre >= 1000) {
        $milliers = floor($nombre / 1000);
        if ($milliers > 1) {
            $texte .= nombreEnLettres($milliers) . ' mille ';
        } else {
            $texte .= 'mille ';
        }
        $nombre %= 1000;
    }
    
    // Centaines
    if ($nombre >= 100) {
        $centaine = floor($nombre / 100);
        $texte .= $centaines[$centaine] . ' ';
        $nombre %= 100;
    }
    
    // Dizaines et unités
    if ($nombre > 0) {
        if ($nombre < 10) {
            $texte .= $unites[$nombre];
        } elseif ($nombre < 20) {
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
            if ($unite > 0) {
                $texte .= '-' . $unites[$unite];
            }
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
    <title>Contrat de Location - <?= htmlspecialchars($location['Id_loc']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Styles généraux */
        body {
            font-family: 'Times New Roman', serif;
            line-height: 1.6;
            color: #000;
            background-color: #fff;
            margin: 0;
            padding: 20px;
            font-size: 14px;
        }
        
        /* Conteneur principal */
        .contract-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
            background: white;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
        
        /* Boutons d'action */
        .action-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-bottom: 30px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            font-size: 14px;
        }

        .btn-print {
            background-color: #3498db;
            color: white;
            box-shadow: 0 2px 5px rgba(52, 152, 219, 0.3);
        }

        .btn-print:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(52, 152, 219, 0.3);
        }

        .btn-back {
            background-color: #f1f1f1;
            color: #333;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .btn-back:hover {
            background-color: #e1e1e1;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .btn i {
            margin-right: 8px;
            font-size: 16px;
        }
        
        /* Nouvelle en-tête avec logo à gauche */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #2980b9;
        }
        
        .logo-container {
            flex: 0 0 auto;
            margin-right: 20px;
        }
        
        .logo-fce {
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            color: #666;
            background-color: #f8f9fa;
            /*border: 1px solid #dee2e6;*/
            padding: 5px;
        }
        
        .header-info {
            flex: 1;
            text-align: right;
        }
        
        .company-name {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            /*margin: 0 0 5px 0;*/
            margin-right: 580px;
            line-height: 1.2;
        }
        
        .company-location {
            font-size: 14px;
            font-weight: bold;
            /*margin: 0 0 15px 0;*/
            margin-right: 635px;
        }
        
        .convention-title {
            font-weight: bold;
            font-size: 16px;
            margin: 0 0 5px 0;
            /*text-decoration: underline;*/
        }
        
        .contract-number {
            font-weight: bold;
            font-size: 14px;
            /*margin: 0;*/
            margin:18px 60px 30px 0;
        }
        
        /* Contenu */
        .content {
            font-size: 14px;
            line-height: 1.8;
            text-align: justify;
        }
        
        .content p {
            margin: 15px 0;
        }
        
        .content strong {
            font-weight: bold;
        }
        
        /* Signatures */
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }
        
        .signature-block {
            width: 45%;
            text-align: center;
        }
        
        .signature-line {
            /*border-top: 1px solid #000;*/
            margin-top: 50px;
            padding-top: 5px;
            width: 200px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Pied de page */
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 11px;
            padding-top: 3px;
            border-top: 3px solid #2980b9;
            line-height: 1.0;
        }
        
        /* Impression */
        @media print {
            body {
                padding: 0;
                margin: 0;
                font-size: 12px;
                line-height: 1.6;
            }
            
            .contract-container {
                width: 100%;
                padding: 15mm;
                margin: 0;
                box-shadow: none;
                border: none;
            }
            
            .action-buttons {
                display: none !important;
            }
            
            .company-name {
                font-size: 16px;
            }
            
            .company-location {
                font-size: 16px;
            }
            
            .convention-title {
                font-size: 16px;
            }
            
            .contract-number {
                font-size: 16px;
            }
            
            .content {
                font-size: 16px;
            }
            
            .logo-fce {
                /*border: 1px solid #ccc;*/
            }
            
            @page {
                margin: 5mm;
            }
        }
    </style>
</head>
<body>
    <div class="contract-container">
        <!-- Boutons d'action -->
        <div class="action-buttons">
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Imprimer
            </button>
            <a href="locations.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>

        <!-- Nouvelle en-tête avec logo à gauche -->
        <div class="header-container">
            <div class="logo-container">
                <div class="logo-fce">
                    <!-- Remplacez par votre image logo -->
                    <img src="../images/Image2.png" alt="Logo FCE" style="max-width: 100%; max-height: 100%;">
                    <!-- Si vous n'avez pas l'image, utilisez ce texte temporaire -->
                    <!-- <span>LOGO FCE</span> -->
                </div>
            </div>
        </div>

        <div class="header-info">
                <p class="company-name">LA DIRECTION DE LA F.C.E</p>
                <p class="company-location">FIANARANTSOA</p>
                <p class="convention-title">Convention de location de demi-parking</p>
                <p class="contract-number">N° <?= htmlspecialchars($location['Id_loc']) ?></p>
            </div>











        <!-- Contenu du contrat -->
        <div class="content">
            <p>Entre les soussignés :</p>
            
            <p>&ensp;&ensp;&ensp;&ensp;&ensp;&ensp;&ensp;&ensp;&ensp;D'une part, la Ligne Ferroviaire Fianarantsoa Côte Est (FCE), représentée par Monsieur <?= htmlspecialchars($location['bailleur_nom']) ?>, ci-après dénommée le "Bailleur",</p>
            
            <p>&ensp;&ensp;&ensp;&ensp;&ensp;&ensp;&ensp;&ensp;&ensp;D'autre part, L'organisateur du <?= htmlspecialchars($location['Objet']) ?>, représenté par Madame ou Monsieur <?= htmlspecialchars($location['preneur_nom']) ?>, ci-après dénommé le "Preneur".</p>
            
            <strong><p>Il est convenu ce qui suit :</p></strong>
            
            <p><strong>Article 01 : Objet de la location</strong></p>
            <p>Le Bailleur loue au Preneur <?= htmlspecialchars($location['Place']) ?> pour une durée de <?= $duree ?> jour(s), du <?= $date_debut_formatted ?> au <?= $date_fin_formatted ?>, en vue de l'organisation d'un <?= htmlspecialchars($location['Objet']) ?>.</p>
            
            <p><strong>Article 02 : Tarif de location</strong></p>
            <p>Le montant de la location est fixé à <?= number_format($montant_total, 0, ',', ' ') ?> Ar (<?= nombreEnLettres($montant_total) ?> Ariary).</p>
            
            <p><strong>Article 03 : Modalités de paiement</strong></p>
            <p>Le preneur s'engage à payer une avance de <?= number_format($montant_avance, 0, ',', ' ') ?> Ar (<?= nombreEnLettres($montant_avance) ?> Ariary) et le reste avant l'exploitation du lieu, soit <?= number_format($montant_reste, 0, ',', ' ') ?> Ar (<?= nombreEnLettres($montant_reste) ?> Ariary).</p>                <br>
                <br>
                <br>
                <br>
        <div class="footer" style="font-size: 13px; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif">
            <strong><p>1, Avenue du Général Leclerc Ampasambazaha Fianarantsoa 301 – BP 1003</p></strong>
            <strong><p>Tel: 020 85 001 27 – 038 92 932 14 – 034 55 499 17</p></strong>
            <strong><p>Email: contact.fce@fce.mg</p></strong>
        </div>
        
                
                
                
                <br>
                <br>
                <br>
                <br>
                
                
            
                
            <!-- Nouvelle en-tête avec logo à gauche -->
                <div class="header-container">
            <div class="logo-container">
                <div class="logo-fce">
                    <!-- Remplacez par votre image logo -->
                    <img src="../images/Image2.png" alt="Logo FCE" style="max-width: 100%; max-height: 100%;">
                    <!-- Si vous n'avez pas l'image, utilisez ce texte temporaire -->
                    <!-- <span>LOGO FCE</span> -->
                </div>
            </div>
        </div>
    
            <p><strong>Article 04 : Conditions d'utilisation</strong></p>
            <p>Le Preneur s'engage à respecter strictement les conditions d'utilisation de l'espace mises en place par le Bailleur. Ces conditions incluent, mais ne sont pas limitées à :</p>
            <div class="deux_point" style="margin-left: 25px;"><p>- L'entretien, le nettoyage et la remise en état du parking après utilisation.</p>
            <p>- Le respect des consignes de sécurité et des réglementations en vigueur.</p>
            </div>
            <p>Le preneur aura <?= htmlspecialchars($location['Delai_des'] ?? 'la demi-journée du lendemain de l\'utilisation') ?> pour faire la désinstallation de leurs matériels.</p>
            <p>Tout manquement à ces obligations entraînera des sanctions prévues par la loi et pourra faire l'objet de réclamations financières pour couvrir les éventuels dommages.</p>
            
            <p><strong>Article 05 : Tribunal compétent</strong></p>
            <p>En cas de litige relatif à l'exécution ou à l'interprétation du présent contrat, les parties conviennent que le Tribunal de Première Instance de Fianarantsoa sera seul compétent.</p>
            
            <p>Le présent contrat est rédigé en trois (03) exemplaires,</p>
            
            <p style="margin-left: 536px;">Fianarantsoa le <?= $date_contrat ?>,</p>
            
            <!-- Signatures -->
            <div class="signatures">
                <div class="signature-block">
                    <p>Le Président du</p>
                    <p>(Lu et approuvé)</p>
                    <div class="signature-line"></div>
                    
                </div>
                <div class="signature-block">
                    <p>LE DIRECTEUR ADJOINT <br> DE LA FCE</p>
                    <div class="signature-line"></div>
                    <p><?= htmlspecialchars($location['bailleur_nom']) ?></p>
                </div>
            </div>
        </div>
        <br>
        <br>
        <br>
        <br>
        <br>
        <!-- Pied de page -->
        <div class="footer" style="font-size: 13px; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif">
            <strong><p>1, Avenue du Général Leclerc Ampasambazaha Fianarantsoa 301 – BP 1003</p></strong>
            <strong><p>Tel: 020 85 001 27 – 038 92 932 14 – 034 55 499 17</p></strong>
            <strong><p>Email: contact.fce@fce.mg</p></strong>
        </div>
    </div>
</body>
</html>