<?php
// includes/header.php

// S'assure que config.php est toujours inclus en premier
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/config.php';
}
// functions.php est déjà inclus via config.php

// Définir le nom du site si non défini dans config.php
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'GStock');
}

// Définir le titre par défaut si non défini
if (!isset($page_title)) {
    $page_title = 'GStock';
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - GStock</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        /* Variables pour une gestion facile des couleurs et des espacements */
        :root {
            --primary-color: #007bff;
            --secondary-color: #6c757d;
            --danger-color: #dc3545;
            --header-bg-color: #ffffff;
            --body-bg-color: #f8f9fa;
            --text-color: #212529;
            --link-color: #343a40;
            --link-hover-color: #0056b3;
            --box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.05);
            --border-color: #dee2e6;
            --font-family: 'Roboto', sans-serif;
        }

        /* Styles de base pour le corps de la page */
        body {
            font-family: var(--font-family);
            background-color: var(--body-bg-color);
            color: var(--text-color);
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        /* En-tête principal */
        .main-header {
            background-color: var(--header-bg-color);
            box-shadow: var(--box-shadow);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        /* Conteneur pour centrer le contenu */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Style du logo */
        .logo a {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .logo a:hover {
            color: var(--link-hover-color);
        }

        /* Navigation principale */
        .main-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            align-items: center;
        }

        .main-nav li {
            margin-left: 1.5rem;
        }

        .main-nav a {
            color: var(--link-color);
            text-decoration: none;
            font-weight: 400;
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            transition: background-color 0.2s ease, color 0.2s ease;
            display: flex;
            align-items: center;
        }

        .main-nav a:hover {
            background-color: #f1f1f1;
            color: var(--primary-color);
        }

        .main-nav .fas {
            margin-right: 0.5rem;
        }

        /* Styles pour l'info utilisateur */
        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background-color: #e9ecef;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-size: 0.9rem;
        }

        .user-avatar {
            width: 30px;
            height: 30px;
            background-color: var(--primary-color);
            color: #ffffff;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 50%;
            font-weight: 700;
            text-transform: uppercase;
        }

        .user-role {
            color: var(--secondary-color);
            font-weight: 400;
        }

        /* Boutons dans l'en-tête */
        .btn {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.2s ease, transform 0.2s ease;
            border: none;
        }

        .btn-sm {
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
        }

        .btn-logout {
            background-color: var(--danger-color);
            color: #ffffff;
        }

        .btn-logout:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        /* Style du conteneur de la page principale */
        main.container {
            padding: 2rem 1.5rem;
        }

        /* Responsive design pour les petits écrans */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .logo {
                margin-bottom: 1rem;
            }

            .main-nav ul {
                flex-direction: column;
                gap: 0.5rem;
            }

            .main-nav li {
                margin: 0;
                width: 100%;
            }

            .main-nav a {
                justify-content: center;
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <header class="main-header">
        <div class="container header-content">
            <div class="logo">
                <a href="index.php"><?php echo SITE_NAME; ?></a>
            </div>
            <nav class="main-nav">
                <ul>
                    <?php if (function_exists('is_logged_in') && is_logged_in()): ?>
                        <?php if (function_exists('has_any_role') && has_any_role(['admin', 'proprio'])): ?>
                            <li><a href="dashboard_admin.php"><i class="fas fa-tachometer-alt"></i>Tableau de bord Admin</a>
                            </li>
                        <?php endif; ?>

                        <?php if (function_exists('has_any_role') && has_any_role(['fournisseur', 'utilisateur_simple'])): ?>
                            <li><a href="dashboard_fournisseur.php"><i class="fas fa-boxes"></i>Tableau de bord Fournisseur</a>
                            </li>
                        <?php endif; ?>

                        <li class="user-info">
                            <div class="user-profile">
                                <span class="user-avatar"><?php echo get_user_initials(); ?></span>
                                <span class="user-role"><?php echo get_user_role(); ?></span>
                            </div>
                            <a href="logout.php" class="btn btn-sm btn-logout"><i class="fas fa-sign-out-alt"></i>
                                Déconnexion</a>
                        </li>
                    <?php else: ?>
                        <li><a href="login.php"><i class="fas fa-sign-in-alt"></i> Connexion</a></li>
                        <li><a href="register.php"><i class="fas fa-user-plus"></i> Inscription</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">