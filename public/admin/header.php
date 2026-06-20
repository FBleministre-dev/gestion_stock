<?php
// includes/header.php

// S'assure que config.php est toujours inclus en premier
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/config.php';
}
// functions.php est déjà inclus via config.php
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? SITE_NAME; ?> - GSTOCK</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
</head>

<body>
    <header class="main-header">
        <div class="container header-content">
            <div class="logo">
                <a href="/index.php">GSTOCK</a>
            </div>
            <nav class="main-nav">
                <ul>
                    <?php if (is_logged_in()): ?>
                    <?php if (has_any_role(['admin', 'proprio'])): ?>
                    <li><a href="/dashboard_admin.php"><i class="fas fa-tachometer-alt"></i>
                            Tableau de bord Admin</a></li>
                    <?php endif; ?>
                    <?php if (has_any_role(['fournisseur', 'utilisateur_simple'])): ?>
                    <li><a href="/dashboard_fournisseur.php"><i class="fas fa-boxes"></i> Tableau
                            de bord Fournisseur</a></li>
                    <?php endif; ?>
                    <li><a href="/logout.php" class="btn btn-sm btn-logout"><i class="fas fa-sign-out-alt"></i>
                            Déconnexion</a></li>
                    <?php else: ?>
                    <li><a href="/login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a>
                    </li>
                    <li><a href="/register.php"><i class="fas fa-user-plus"></i> Inscription</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">