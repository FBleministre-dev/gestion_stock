<?php
// public/index.php
$page_title = "Accueil";
require_once '../includes/header.php';
require_once '../includes/functions.php';

if (is_logged_in()) {
    if (has_role('admin')) {
        redirect('dashboard_admin.php');
    } elseif (has_role('utilisateur_simple')) {
        redirect('dashboard_utilisateur_simple.php');
    }
}
?>

<style>
    body {
        margin: 0;
        font-family: 'Segoe UI', sans-serif;
        background: #f9fafb;
        color: #333;
    }

    .page-wrapper {
        max-width: 1200px;
        margin: auto;
        padding: 20px;
    }

    .hero-section {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #4f46e5, #6366f1);
        color: white;
        border-radius: 12px;
        padding: 60px 20px;
        text-align: center;
        margin-bottom: 40px;
        position: relative;
        overflow: hidden;
    }

    .hero-section .highlight {
        color: #facc15;
    }

    .hero-subtitle {
        font-size: 1.2rem;
        margin-top: 10px;
        max-width: 700px;
        margin-left: auto;
        margin-right: auto;
    }

    .hero-buttons {
        margin-top: 30px;
        display: flex;
        gap: 20px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: bold;
        text-decoration: none;
        transition: all 0.3s ease;
        font-size: 1rem;
    }

    .btn-primary {
        background: #facc15;
        color: #1e1e1e;
    }

    .btn-primary:hover {
        background: #eab308;
    }

    .btn-secondary {
        background: white;
        color: #4f46e5;
        border: 2px solid white;
    }

    .btn-secondary:hover {
        background: transparent;
        color: white;
        border-color: white;
    }

    .features-section {
        padding: 40px 20px;
        background: white;
        border-radius: 12px;
    }

    .section-title {
        text-align: center;
        font-size: 2rem;
        margin-bottom: 30px;
        color: #1f2937;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 30px;
    }

    .feature-card {
        background: #f3f4f6;
        padding: 20px;
        border-radius: 10px;
        text-align: center;
        transition: transform 0.3s ease;
    }

    .feature-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.05);
    }

    .feature-icon {
        font-size: 2.5rem;
        color: #4f46e5;
        margin-bottom: 15px;
    }

    .feature-card h3 {
        margin-bottom: 10px;
        color: #1f2937;
    }

    .feature-card p {
        color: #4b5563;
    }

    .quick-stats {
        display: flex;
        justify-content: space-around;
        margin-top: 40px;
        flex-wrap: wrap;
        gap: 20px;
    }

    .stat-item {
        text-align: center;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: bold;
        color: #4f46e5;
    }

    .stat-label {
        font-size: 1rem;
        color: #6b7280;
    }

    @media (max-width: 768px) {
        .hero-buttons {
            flex-direction: column;
        }

        .features-grid {
            grid-template-columns: 1fr;
        }

        .quick-stats {
            flex-direction: column;
            align-items: center;
        }
    }
</style>

<div class="page-wrapper">
    <section class="hero-section">
        <div class="hero-content">
            <h1>Bienvenue sur<br><span class="highlight">Gestion Stock</span></h1>
            <p class="hero-subtitle">
                Votre solution complète pour la gestion des transactions de produits, des partenaires, des stocks et des
                dépenses.
            </p>
            <div class="hero-buttons">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </a>
                <a href="register.php" class="btn btn-secondary">
                    <i class="fas fa-user-plus"></i> S'inscrire
                </a>
            </div>
        </div>
    </section>

    <section class="features-section">
        <div class="features-container">
            <h2 class="section-title">Nos fonctionnalités</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                    <h3>Gestion Financière</h3>
                    <p>Suivez vos encaissements, décaissements et analysez vos performances financières en temps réel.
                    </p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-boxes"></i></div>
                    <h3>Gestion de Stock</h3>
                    <p>Contrôlez vos entrées, sorties et mouvements de stock avec précision et simplicité.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon"><i class="fas fa-handshake"></i></div>
                    <h3>Gestion Partenaires</h3>
                    <p>Gérez efficacement vos clients, fournisseurs et toutes vos relations commerciales.</p>
                </div>
            </div>
            <div class="quick-stats">
                <div class="stat-item">
                    <div class="stat-number">1000+</div>
                    <div class="stat-label">Transactions</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Entreprises</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label">Support</div>
                </div>
            </div>
        </div>
    </section>

    <?php require_once '../includes/footer.php'; ?>
</div>