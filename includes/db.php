<?php
// includes/db.php

// Configuration de la base de données
$host = 'localhost';
$dbname = 'gestion_stock_db'; // Unifié avec config.php
$user = 'root';
$pass = '70446100';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // Si $pdo n'existe pas déjà, le créer
    if (!isset($pdo)) {
        $pdo = new PDO($dsn, $user, $pass, $options);
    }

    // Alias pour compatibilité avec le code existant
    $conn = $pdo;

    // Stocker dans $GLOBALS pour accès global
    $GLOBALS['pdo'] = $pdo;
} catch (PDOException $e) {
    error_log("Erreur de connexion à la base de données: " . $e->getMessage());
    die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
}
