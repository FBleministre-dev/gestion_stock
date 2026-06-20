<?php
// public/received_amounts.php
$page_title = "Montants Reçus";
require_once '../../includes/header.php';

$current_page = 'received_amounts';
//require_once '../../includes/sidebar.php';

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_received_amount'])) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO received_amounts (received_date, amount_fcfa, payment_mode, supplier_name)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['received_date'],
                $_POST['amount_fcfa'],
                $_POST['payment_mode'],
                $_POST['supplier_name']
            ]);
            $_SESSION['success_message'] = "Montant reçu enregistré avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de l'ajout : " . $e->getMessage();
        }
        redirect('/received_amounts.php');
    }

    if (isset($_POST['delete_received_amount'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM received_amounts WHERE id = ?");
            $stmt->execute([$_POST['amount_id']]);
            $_SESSION['success_message'] = "Montant supprimé avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la suppression : " . $e->getMessage();
        }
        redirect('/received_amounts.php');
    }
}

// Filtres et pagination
$month_filter = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

try {
    // Récupérer les fournisseurs distincts pour le formulaire
    $stmt = $pdo->query("SELECT DISTINCT supplier_name FROM received_amounts WHERE supplier_name IS NOT NULL ORDER BY supplier_name");
    $suppliers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Ajouter les partenaires
    $stmt = $pdo->query("SELECT name FROM partners ORDER BY name");
    $partners = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $all_suppliers = array_unique(array_merge($suppliers, $partners));

    // Construire la clause WHERE pour le filtre de mois
    $where_clause = "";
    $params = [];
    if ($month_filter) {
        $where_clause = "WHERE DATE_FORMAT(received_date, '%Y-%m') = ?";
        $params[] = $month_filter;
    }

    // Total des enregistrements
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM received_amounts " . $where_clause);
    $stmt->execute($params);
    $total_records = $stmt->fetchColumn();
    $total_pages = ceil($total_records / $per_page);

    // Récupérer les montants reçus
    $stmt = $pdo->prepare("
        SELECT * FROM received_amounts 
        $where_clause
        ORDER BY received_date DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$per_page, $offset]));
    $received_amounts = $stmt->fetchAll();

    // Statistiques pour le mois actuel
    $current_month_params = $month_filter ? [$month_filter] : [date('Y-m')];
    $stmt = $pdo->prepare("
        SELECT 
            SUM(amount_fcfa) as total_month,
            COUNT(*) as count_month,
            AVG(amount_fcfa) as avg_month
        FROM received_amounts 
        WHERE DATE_FORMAT(received_date, '%Y-%m') = ?
    ");
    $stmt->execute($current_month_params);
    $month_stats = $stmt->fetch();

    // Statistiques globales
    $stmt = $pdo->query("
        SELECT 
            SUM(amount_fcfa) as total_all_time,
            COUNT(*) as count_all_time
        FROM received_amounts
    ");
    $global_stats = $stmt->fetch();

    // Statistiques par mode de paiement
    $stmt = $pdo->prepare("
        SELECT payment_mode, SUM(amount_fcfa) as total, COUNT(*) as count
        FROM received_amounts 
        WHERE DATE_FORMAT(received_date, '%Y-%m') = ?
        GROUP BY payment_mode
        ORDER BY total DESC
    ");
    $stmt->execute($current_month_params);
    $payment_mode_stats = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Erreur received_amounts: " . $e->getMessage());
    $received_amounts = [];
    $month_stats = ['total_month' => 0, 'count_month' => 0, 'avg_month' => 0];
    $global_stats = ['total_all_time' => 0, 'count_all_time' => 0];
    $payment_mode_stats = [];
}
?>

<div class="main-content">
    <h1><i class="fas fa-money-check-alt"></i> Montants Reçus</h1>

    <!-- Filtre par mois -->
    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="month">Filtrer par mois :</label>
                <input type="month" id="month" name="month" value="<?php echo $month_filter; ?>">
            </div>
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="received_amounts.php" class="btn btn-secondary">Réinitialiser</a>
        </form>
    </div>

    <!-- Statistiques -->
    <div class="dashboard-cards">
        <div class="card">
            <h3>Total du Mois</h3>
            <p class="card-value"><?php echo number_format($month_stats['total_month'], 0, ',', ' '); ?> FCFA</p>
            <small><?php echo $month_filter ?: date('Y-m'); ?></small>
        </div>
        <div class="card">
            <h3>Moyenne Mensuelle</h3>
            <p class="card-value"><?php echo number_format($month_stats['avg_month'], 0, ',', ' '); ?> FCFA</p>
        </div>
        <div class="card">
            <h3>Nombre ce Mois</h3>
            <p class="card-value"><?php echo $month_stats['count_month']; ?></p>
        </div>
        <div class="card">
            <h3>Total Global</h3>
            <p class="card-value"><?php echo number_format($global_stats['total_all_time'], 0, ',', ' '); ?> FCFA</p>
            <small><?php echo $global_stats['count_all_time']; ?> entrées</small>
        </div>
    </div>

    <!-- Statistiques par mode de paiement -->
    <?php if (!empty($payment_mode_stats)): ?>
        <div class="stats-section">
            <h2>Répartition par Mode de Paiement (<?php echo $month_filter ?: date('Y-m'); ?>)</h2>
            <div class="payment-mode-stats">
                <?php foreach ($payment_mode_stats as $stat): ?>
                    <div class="stat-item">
                        <strong><?php echo htmlspecialchars($stat['payment_mode'] ?: 'Non spécifié'); ?></strong>
                        <span class="stat-amount"><?php echo number_format($stat['total'], 0, ',', ' '); ?> FCFA</span>
                        <small>(<?php echo $stat['count']; ?> transactions)</small>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Formulaire d'ajout -->
    <div class="form-section">
        <h2>Enregistrer un Montant Reçu</h2>
        <form method="POST" class="received-amount-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="received_date">Date de Réception :</label>
                    <input type="date" id="received_date" name="received_date" value="<?php echo date('Y-m-d'); ?>"
                        required>
                </div>
                <div class="form-group">
                    <label for="amount_fcfa">Montant (FCFA) :</label>
                    <input type="number" step="0.01" id="amount_fcfa" name="amount_fcfa" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="payment_mode">Mode de Paiement :</label>
                    <select id="payment_mode" name="payment_mode">
                        <option value="">Sélectionner...</option>
                        <option value="Cash">Espèces</option>
                        <option value="Cash Transfer">Virement</option>
                        <option value="Bank Transfer">Transfert Bancaire</option>
                        <option value="Check">Chèque</option>
                        <option value="Mobile Money">Mobile Money</option>
                        <option value="Other">Autre</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="supplier_name">Fournisseur/Client :</label>
                    <input type="text" id="supplier_name" name="supplier_name" list="suppliers_list">
                    <datalist id="suppliers_list">
                        <?php foreach ($all_suppliers as $supplier): ?>
                            <option value="<?php echo htmlspecialchars($supplier); ?>">
                            <?php endforeach; ?>
                    </datalist>
                </div>
            </div>
            <button type="submit" name="add_received_amount" class="btn btn-primary">
                <i class="fas fa-plus"></i> Enregistrer Montant
            </button>
        </form>
    </div>

    <!-- Liste des montants reçus -->
    <div class="table-section">
        <h2>Liste des Montants Reçus</h2>
        <?php if (!empty($received_amounts)): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Mode de Paiement</th>
                        <th>Fournisseur/Client</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($received_amounts as $amount): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($amount['received_date']); ?></td>
                            <td><strong><?php echo number_format($amount['amount_fcfa'], 0, ',', ' '); ?> FCFA</strong></td>
                            <td>
                                <?php if ($amount['payment_mode']): ?>
                                    <span
                                        class="badge badge-<?php echo strtolower(str_replace(' ', '-', $amount['payment_mode'])); ?>">
                                        <?php echo htmlspecialchars($amount['payment_mode']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Non spécifié</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($amount['supplier_name'] ?: 'N/A'); ?></td>
                            <td>
                                <form method="POST" style="display:inline;"
                                    onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce montant ?')">
                                    <input type="hidden" name="amount_id" value="<?php echo $amount['id']; ?>">
                                    <button type="submit" name="delete_received_amount" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td><strong>Total affiché:</strong></td>
                        <td><strong><?php echo number_format(array_sum(array_column($received_amounts, 'amount_fcfa')), 0, ',', ' '); ?>
                                FCFA</strong></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&month=<?php echo $month_filter; ?>"
                            class="<?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p>Aucun montant reçu pour cette période.</p>
        <?php endif; ?>
    </div>
</div>

<style>
    /* Variables pour les couleurs et espacements */
    :root {
        --primary-color: #28a745;
        /* Vert pour les revenus */
        --secondary-color: #6c757d;
        --success-color: #28a745;
        --danger-color: #dc3545;
        --warning-color: #ffc107;
        --info-color: #17a2b8;
        --card-bg-color: #ffffff;
        --border-color: #dee2e6;
        --box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
        --text-color: #343a40;
        --table-header-bg: #e9ecef;
    }

    /* En-tête de la page */
    h1 {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--text-color);
        margin-bottom: 1.5rem;
        border-bottom: 2px solid var(--border-color);
        padding-bottom: 1rem;
        display: flex;
        align-items: center;
    }

    h1 .fas {
        margin-right: 1rem;
        color: var(--primary-color);
    }

    h2 {
        font-size: 1.5rem;
        font-weight: 600;
        color: var(--text-color);
        margin-bottom: 1rem;
    }

    /* Section des filtres */
    .filter-section {
        background-color: var(--card-bg-color);
        padding: 1.5rem;
        border-radius: 0.75rem;
        box-shadow: var(--box-shadow);
        margin-bottom: 2rem;
    }

    .filter-form {
        display: flex;
        align-items: flex-end;
        gap: 1rem;
    }

    .form-group label {
        font-weight: 500;
        margin-bottom: 0.5rem;
        color: var(--text-color);
        display: block;
    }

    .form-group input {
        padding: 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: 0.5rem;
        font-size: 1rem;
    }

    .btn-primary {
        background-color: var(--primary-color);
        color: #ffffff;
        padding: 0.75rem 1.5rem;
        text-decoration: none;
        border-radius: 0.5rem;
        border: none;
        cursor: pointer;
        font-weight: 500;
        transition: background-color 0.2s ease, transform 0.2s ease;
    }

    .btn-primary:hover {
        background-color: #1e7e34;
        transform: translateY(-2px);
    }

    .btn-secondary {
        background-color: var(--secondary-color);
        color: #ffffff;
        padding: 0.75rem 1.5rem;
        text-decoration: none;
        border-radius: 0.5rem;
        border: none;
        cursor: pointer;
        font-weight: 500;
        transition: background-color 0.2s ease;
    }

    .btn-secondary:hover {
        background-color: #5a6268;
    }

    /* Cartes de statistiques */
    .dashboard-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .card {
        background-color: var(--card-bg-color);
        padding: 1.5rem;
        border-radius: 0.75rem;
        box-shadow: var(--box-shadow);
        transition: transform 0.2s ease;
    }

    .card:hover {
        transform: translateY(-5px);
    }

    .card h3 {
        font-size: 1rem;
        color: var(--text-color);
        margin: 0;
        text-transform: uppercase;
    }

    .card-value {
        font-size: 2rem;
        font-weight: 700;
        margin-top: 0.5rem;
        color: var(--primary-color);
    }

    .card small {
        font-size: 0.875rem;
        color: var(--secondary-color);
    }

    /* Statistiques par mode de paiement */
    .stats-section {
        background-color: var(--card-bg-color);
        padding: 2rem;
        border-radius: 0.75rem;
        box-shadow: var(--box-shadow);
        margin-bottom: 2rem;
    }

    .payment-mode-stats {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .stat-item {
        background-color: #f8f9fa;
        border: 1px solid var(--border-color);
        padding: 1rem;
        border-radius: 0.5rem;
        flex: 1;
        min-width: 200px;
    }

    .stat-item strong {
        font-size: 1.1rem;
        display: block;
        margin-bottom: 0.25rem;
        color: var(--text-color);
    }

    .stat-amount {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--success-color);
    }

    /* Section de formulaire */
    .form-section {
        background-color: var(--card-bg-color);
        padding: 2rem;
        border-radius: 0.75rem;
        box-shadow: var(--box-shadow);
        margin-bottom: 2rem;
    }

    .received-amount-form {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
    }

    .form-group input,
    .form-group select,
    .form-group datalist {
        padding: 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: 0.5rem;
        font-size: 1rem;
    }

    .form-group input:focus,
    .form-group select:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.25);
    }

    .btn-primary .fas {
        margin-right: 0.5rem;
    }

    /* Tableau de données */
    .table-section {
        background-color: var(--card-bg-color);
        padding: 2rem;
        border-radius: 0.75rem;
        box-shadow: var(--box-shadow);
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1.5rem;
    }

    .data-table thead tr {
        background-color: var(--table-header-bg);
    }

    .data-table th,
    .data-table td {
        padding: 1rem;
        text-align: left;
        border-bottom: 1px solid var(--border-color);
        white-space: nowrap;
    }

    .data-table th {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
        color: var(--text-color);
    }

    .data-table tbody tr:hover {
        background-color: #f1f1f1;
    }

    /* Styles pour les badges */
    .badge {
        padding: 0.25rem 0.75rem;
        border-radius: 0.5rem;
        color: #ffffff;
        font-weight: 600;
        font-size: 0.75rem;
    }

    .badge-cash {
        background-color: var(--success-color);
    }

    .badge-cash-transfer {
        background-color: var(--info-color);
    }

    .badge-bank-transfer {
        background-color: var(--primary-color);
    }

    .badge-check {
        background-color: var(--warning-color);
    }

    .badge-mobile-money {
        background-color: #6f42c1;
    }

    .badge-other {
        background-color: var(--secondary-color);
    }

    .text-muted {
        color: var(--secondary-color);
    }

    .total-row {
        background-color: #e2e6ea;
        font-weight: bold;
    }

    /* Pagination */
    .pagination {
        display: flex;
        justify-content: center;
        align-items: center;
        margin-top: 1.5rem;
        gap: 0.5rem;
    }

    .pagination a {
        text-decoration: none;
        color: var(--text-color);
        padding: 0.5rem 1rem;
        border: 1px solid var(--border-color);
        border-radius: 0.25rem;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .pagination a:hover {
        background-color: #f1f1f1;
    }

    .pagination a.active {
        background-color: var(--primary-color);
        color: #ffffff;
        border-color: var(--primary-color);
        font-weight: 600;
    }
</style>

<?php require_once '../../includes/footer.php'; ?>