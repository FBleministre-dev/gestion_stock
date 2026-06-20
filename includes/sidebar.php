<?php
// includes/sidebar.php
require_once __DIR__ . '/config.php';



// Fonction utilitaire : vérifie si l'utilisateur a un des rôles donnés
function has_any_role(array $roles): bool
{
    $current_role = $_SESSION['role'] ?? null;
    return in_array($current_role, $roles, true);
}

$current_page = $current_page ?? ''; // S'assure que $current_page est défini pour éviter les warnings
?>


<aside class="sidebar">
    <div class="sidebar-header">
        <h3>Menu</h3>
    </div>
    <nav class="sidebar-nav">
        <ul>
            <?php if (has_any_role(['admin', 'proprio'])): ?>
                <li>
                    <a href="../public/dashboard_admin.php"
                        class="<?= $current_page === 'dashboard_admin' ? 'active' : '' ?>">
                        <i class="fas fa-tachometer-alt"></i> Tableau de bord
                    </a>
                </li>
                <!--<li>
                    <a href="../public/admin/users.php" class="<?= $current_page === 'users' ? 'active' : '' ?>">
                        <i class="fas fa-users"></i> Gestion des Utilisateurs
                    </a>
                </li>-->
                <li>
                    <a href="../public/admin/expenses.php" class="<?= $current_page === 'expenses' ? 'active' : '' ?>">
                        <i class="fas fa-dollar-sign"></i> Gestion des Dépenses
                    </a>
                </li>
                <li>
                    <a href="../public/admin/partenaires.php" class="<?= $current_page === 'partners' ? 'active' : '' ?>">
                        <i class="fas fa-handshake"></i> Gestion des Partenaires
                    </a>
                </li>
                <li>
                    <a href="../public/admin/transactions.php"
                        class="<?= $current_page === 'transactions' ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> Gestion des Transactions
                    </a>
                </li>
                <li>
                    <a href="../public/admin/stock.php" class="<?= $current_page === 'stock' ? 'active' : '' ?>">
                        <i class="fas fa-boxes"></i> Gestion du Stock
                    </a>
                </li>
                <li>
                    <a href="../public/admin/montants_recus.php"
                        class="<?= $current_page === 'montants_recus' ? 'active' : '' ?>">
                        <i class="fas fa-money-check-alt"></i> Montants Reçus
                    </a>
                </li>
                <li>
                    <a href="../public/admin/reports.php" class="<?= $current_page === 'reports' ? 'active' : '' ?>">
                        <i class="fas fa-chart-line"></i> Rapports
                    </a>
                </li>
            <?php endif; ?>

            <?php if (has_any_role(['fournisseur', 'utilisateur_simple'])): ?>
                <li>
                    <a href="/dashboard_fournisseur.php"
                        class="<?= $current_page === 'dashboard_fournisseur' ? 'active' : '' ?>">
                        <i class="fas fa-tachometer-alt"></i> Mon Tableau de bord
                    </a>
                </li>
                <li>
                    <a href="/partner/my_transactions.php"
                        class="<?= $current_page === 'my_transactions' ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> Mes Transactions
                    </a>
                </li>
                <li>
                    <a href="/partner/my_payments.php" class="<?= $current_page === 'my_payments' ? 'active' : '' ?>">
                        <i class="fas fa-money-bill-wave"></i> Mes Paiements
                    </a>
                </li>
            <?php endif; ?>

            <li><a href="/logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </nav>
</aside>