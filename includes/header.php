<?php
// Vérification stricte du fichier de configuration
$configPath = __DIR__ . '/config.php';
if (!file_exists($configPath)) {
    die("Erreur critique: Fichier config.php introuvable dans le dossier includes");
}

require $configPath;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Gestion Parking FCE' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #007BFF;
            --light: #f8f9fa;
            --dark: #343a40;
            --white: #ffffff;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--light);
        }
        
        .main-header {
            background: var(--primary);
            color: var(--white);
            padding: 0 20px;
            height: 70px;
            display: flex;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .logo img {
            height: 40px;
        }

        
    </style>
</head>
<body>
    <header class="main-header">
        <div class="logo">
            <img src="../images/Image1.jpg" alt="Logo FCE">
            <h1>Fianarantsoa Côte-Est</h1>
        </div>
    </header>
    <main style="margin-top: 80px;">