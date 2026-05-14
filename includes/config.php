<?php
// Assurez-vous que ce fichier est correctement inclus
$host = 'localhost';
$dbname = 'location_fce'; // Nom de votre base
$user = 'Manuel';
$pass = '$0326724373$';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4", 
        $user, 
        $pass, 
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("ERREUR DE CONNEXION: " . $e->getMessage());
}

// Testez que la connexion fonctionne
// $pdo->query("SELECT 1")->fetchColumn(); // Décommentez pour tester
?>