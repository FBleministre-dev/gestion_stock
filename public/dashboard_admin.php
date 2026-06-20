<?php
// public/dashboard_admin.php

// Démarrer la session si ce n'est pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Titre de la page
$page_title = "Tableau de bord Administrateur";

// Inclure les fichiers nécessaires
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Vérifier que l'utilisateur est connecté et a les droits d'admin
if (!is_logged_in()) {
    $_SESSION['error_message'] = "Vous devez être connecté pour accéder à cette page.";
    redirect('login.php');
}

// Inclure le header après les vérifications
require_once '../includes/header.php';

// Variable pour la sidebar
$current_page = 'dashboard_admin';
require_once '../includes/sidebar.php';

// Récupérer la connexion PDO
$pdo = $GLOBALS['pdo'] ?? null;

if (!$pdo) {
    die("Erreur: Connexion à la base de données non disponible.");
}

// Initialisation des variables
$total_expenses = 0;
$total_received_amounts = 0;
$pending_transactions = 0;
$active_partners = 0;
$recent_expenses = [];
$pending_transactions_list = [];

// Nouvelles variables pour les transactions
$total_transactions = 0;
$total_amount_received = 0;
$total_remaining_amount = 0;
$count_transactions = 0;
$recent_transactions = [];

try {
    // Total des dépenses
    $stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) as total_expenses FROM expenses");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_expenses = $result['total_expenses'] ?? 0;

    // Total des montants reçus (table received_amounts)
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount_fcfa), 0) as total_received FROM received_amounts");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_received_amounts = $result['total_received'] ?? 0;

    // Statistiques complètes des transactions
    $stmt = $pdo->query("
        SELECT 
            COALESCE(SUM(total_price), 0) as total_transactions,
            COALESCE(SUM(amount_received), 0) as total_received,
            COALESCE(SUM(remaining_amount), 0) as total_remaining,
            COUNT(*) as count_transactions
        FROM transactions
    ");
    $transaction_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_transactions = $transaction_stats['total_transactions'] ?? 0;
    $total_amount_received = $transaction_stats['total_received'] ?? 0;
    $total_remaining_amount = $transaction_stats['total_remaining'] ?? 0;
    $count_transactions = $transaction_stats['count_transactions'] ?? 0;

    // Transactions en attente (count)
    $stmt = $pdo->query("SELECT COUNT(*) as pending FROM transactions WHERE remaining_amount > 0");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $pending_transactions = $result['pending'] ?? 0;

    // Partenaires actifs
    $stmt = $pdo->query("SELECT COUNT(*) as active_partners FROM partners");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $active_partners = $result['active_partners'] ?? 0;

    // Dernières dépenses
    $stmt = $pdo->query("
        SELECT 
            expense_date, 
            CONCAT(COALESCE(loading_site, ''), ' → ', COALESCE(unloading_site, '')) as description, 
            total_price 
        FROM expenses 
        WHERE expense_date IS NOT NULL
        ORDER BY expense_date DESC 
        LIMIT 5
    ");
    $recent_expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récentes transactions (les 5 dernières)
    $stmt = $pdo->query("
        SELECT 
            t.transaction_date, 
            COALESCE(p.name, 'Partenaire inconnu') as partner_name, 
            t.site,
            t.transaction_type,
            t.total_price,
            t.amount_received,
            t.remaining_amount
        FROM transactions t
        LEFT JOIN partners p ON t.partner_id = p.id
        ORDER BY t.created_at DESC, t.transaction_date DESC
        LIMIT 5
    ");
    $recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Transactions en attente (détaillées)
    $stmt = $pdo->query("
        SELECT 
            t.transaction_date, 
            COALESCE(p.name, 'Partenaire inconnu') as partner_name, 
            t.site,
            t.total_price, 
            t.remaining_amount
        FROM transactions t
        LEFT JOIN partners p ON t.partner_id = p.id
        WHERE t.remaining_amount > 0
        ORDER BY t.transaction_date DESC
        LIMIT 5
    ");
    $pending_transactions_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur dans dashboard_admin.php : " . $e->getMessage());
    $_SESSION['error_message'] = "Erreur lors du chargement des données du tableau de bord.";
}
?>

<div class="main-content">
    <h1><i class="fas fa-tachometer-alt"></i> Tableau de bord Administrateur</h1>

    <?php display_session_messages(); ?>

    <p>Bienvenue, <strong><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></strong> !
        Vous êtes connecté en tant que <strong><?= htmlspecialchars($_SESSION['role'] ?? 'rôle inconnu') ?></strong>.
    </p>

    <!-- Cartes principales avec les statistiques des transactions -->
    <div class="dashboard-cards">
        <div class="card card-primary">
            <h3>Total Transactions</h3>
            <p class="card-value"><?= number_format($total_transactions, 0, ',', ' ') ?> FCFA</p>
            <i class="card-icon fas fa-exchange-alt"></i>
            <small class="card-subtitle"><?= $count_transactions ?> transactions au total</small>
        </div>
        <div class="card card-success">
            <h3>Montants Reçus</h3>
            <p class="card-value"><?= number_format($total_amount_received, 0, ',', ' ') ?> FCFA</p>
            <i class="card-icon fas fa-money-check-alt"></i>
            <small class="card-subtitle">Depuis les transactions</small>
        </div>
        <div class="card card-warning">
            <h3>Montants Restants</h3>
            <p class="card-value"><?= number_format($total_remaining_amount, 0, ',', ' ') ?> FCFA</p>
            <i class="card-icon fas fa-hourglass-half"></i>
            <small class="card-subtitle"><?= $pending_transactions ?> transactions en attente</small>
        </div>
        <div class="card card-info">
            <h3>Partenaires Actifs</h3>
            <p class="card-value"><?= $active_partners ?></p>
            <i class="card-icon fas fa-handshake"></i>
            <small class="card-subtitle">Partenaires enregistrés</small>
        </div>
    </div>

    <!-- Cartes secondaires pour autres données -->
    <div class="dashboard-cards secondary">
        <div class="card card-expenses">
            <h3>Total Dépenses</h3>
            <p class="card-value"><?= number_format($total_expenses, 0, ',', ' ') ?> FCFA</p>
            <i class="card-icon fas fa-dollar-sign"></i>
            <small class="card-subtitle">Dépenses opérationnelles</small>
        </div>
        <div class="card card-received">
            <h3>Autres Recettes</h3>
            <p class="card-value"><?= number_format($total_received_amounts, 0, ',', ' ') ?> FCFA</p>
            <i class="card-icon fas fa-coins"></i>
            <small class="card-subtitle">Montants reçus divers</small>
        </div>
        <div class="card card-balance">
            <h3>Solde Global</h3>
            <?php
            $global_balance = ($total_amount_received + $total_received_amounts) - $total_expenses;
            $balance_class = $global_balance >= 0 ? 'text-success' : 'text-danger';
            ?>
            <p class="card-value <?= $balance_class ?>"><?= number_format($global_balance, 0, ',', ' ') ?> FCFA</p>
            <i class="card-icon fas fa-balance-scale"></i>
            <small class="card-subtitle">Recettes - Dépenses</small>
        </div>
        <div class="card card-completion">
            <h3>Taux de Completion</h3>
            <?php
            $completion_rate = $count_transactions > 0 ? (($count_transactions - $pending_transactions) / $count_transactions) * 100 : 0;
            ?>
            <p class="card-value"><?= number_format($completion_rate, 1) ?>%</p>
            <i class="card-icon fas fa-chart-pie"></i>
            <small class="card-subtitle">Transactions complétées</small>
        </div>
    </div>

    <div class="dashboard-sections">
        <!-- Section des transactions en attente -->
        <div class="section-block tasks-column">
            <h2><i class="fas fa-exclamation-triangle"></i> Transactions en Attente</h2>
            <?php if (!empty($pending_transactions_list)): ?>
                <div class="pending-transactions">
                    <?php foreach ($pending_transactions_list as $transaction): ?>
                        <div class="pending-item">
                            <i class="fas fa-exclamation-circle todo"></i>
                            <div class="pending-details">
                                <strong><?= htmlspecialchars($transaction['partner_name']) ?></strong><br>
                                <small>Site: <?= htmlspecialchars($transaction['site'] ?? 'N/A') ?></small><br>
                                <small>Date: <?= htmlspecialchars($transaction['transaction_date'] ?? 'N/A') ?></small><br>
                                <span class="remaining-amount">Restant:
                                    <?= number_format($transaction['remaining_amount'], 0, ',', ' ') ?> FCFA</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="section-footer">
                    <a href="transactions.php?filter=pending" class="btn btn-warning">
                        <i class="fas fa-eye"></i> Voir toutes les transactions en attente
                    </a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>Aucune transaction en attente. Excellent travail !</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Section des récentes transactions -->
        <div class="section-block view-area">
            <h2><i class="fas fa-history"></i> Récentes Transactions</h2>
            <?php if (!empty($recent_transactions)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Partenaire</th>
                            <th>Type</th>
                            <th>Site</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_transactions as $transaction): ?>
                            <tr>
                                <td><?= htmlspecialchars($transaction['transaction_date'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($transaction['partner_name']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $transaction['transaction_type'] ?>">
                                        <?= ucfirst($transaction['transaction_type']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($transaction['site'] ?? 'N/A') ?></td>
                                <td><?= number_format($transaction['total_price'] ?? 0, 0, ',', ' ') ?> FCFA</td>
                                <td>
                                    <?php if ($transaction['remaining_amount'] > 0): ?>
                                        <span class="badge badge-warning">En attente</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Complète</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="section-footer">
                    <a href="transactions.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> Voir toutes les transactions
                    </a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-plus-circle"></i>
                    <p>Aucune transaction récente.</p>
                    <a href="transactions.php" class="btn btn-primary">Ajouter une transaction</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Section des dernières dépenses (optionnelle) -->
    <div class="dashboard-sections secondary-sections">
        <div class="section-block full-width">
            <h2><i class="fas fa-receipt"></i> Dernières Dépenses</h2>
            <?php if (!empty($recent_expenses)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_expenses as $expense): ?>
                            <tr>
                                <td><?= htmlspecialchars($expense['expense_date'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($expense['description'] ?? 'N/A') ?></td>
                                <td><?= number_format($expense['total_price'] ?? 0, 0, ',', ' ') ?> FCFA</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="section-footer">
                    <a href="expenses.php" class="btn btn-primary">
                        <i class="fas fa-eye"></i> Voir toutes les dépenses
                    </a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-file-invoice-dollar"></i>
                    <p>Aucune dépense récente à afficher.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    /* Styles supplémentaires pour le dashboard amélioré */
    .dashboard-cards.secondary {
        margin-top: 20px;
        margin-bottom: 30px;
    }

    .card {
        position: relative;
        overflow: hidden;
    }

    .card-subtitle {
        display: block;
        color: #6c757d;
        font-size: 0.875rem;
        margin-top: 5px;
    }

    .card-primary {
        border-top-color: #007bff;
    }

    .card-success {
        border-top-color: #28a745;
    }

    .card-warning {
        border-top-color: #ffc107;
    }

    .card-info {
        border-top-color: #17a2b8;
    }

    .card-expenses {
        border-top-color: #dc3545;
    }

    .card-received {
        border-top-color: #20c997;
    }

    .card-balance {
        border-top-color: #6f42c1;
    }

    .card-completion {
        border-top-color: #fd7e14;
    }

    .text-success {
        color: #28a745 !important;
    }

    .text-danger {
        color: #dc3545 !important;
    }

    .badge {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
    }

    .badge-purchase {
        background-color: #dc3545;
        color: white;
    }

    .badge-sale {
        background-color: #28a745;
        color: white;
    }

    .badge-other {
        background-color: #6c757d;
        color: white;
    }

    .badge-warning {
        background-color: #ffc107;
        color: #212529;
    }

    .badge-success {
        background-color: #28a745;
        color: white;
    }

    .section-footer {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #dee2e6;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #6c757d;
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 15px;
        color: #dee2e6;
    }

    .secondary-sections {
        margin-top: 30px;
    }

    .section-block.full-width {
        grid-column: 1 / -1;
    }

    @media (max-width: 768px) {
        .dashboard-cards.secondary {
            grid-template-columns: 1fr 1fr;
        }

        .dashboard-sections {
            grid-template-columns: 1fr;
        }
    }
</style>

<?php require_once '../includes/footer.php'; ?>