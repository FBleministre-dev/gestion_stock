<?php
// includes/config.php

// Constantes de base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_stock_db');
define('DB_USER', 'root');
define('DB_PASS', '70446100');

// Connexion PDO globale
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Stocker dans $GLOBALS pour accès global
    $GLOBALS['pdo'] = $pdo;

    // Alias pour compatibilité
    $conn = $pdo;
} catch (PDOException $e) {
    error_log("Erreur de connexion à la base de données: " . $e->getMessage());
    die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
}
