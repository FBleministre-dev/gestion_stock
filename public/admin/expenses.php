<?php
// public/expenses.php
$page_title = "Gestion des Dépenses";
require_once '../../includes/header.php';
require_once '../../includes/functions.php';
require_once '../../includes/config.php';


$current_page = 'expenses';
//require_once '../../includes/sidebar.php';

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_expense'])) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO expenses (expense_date, loading_site, unloading_site, tonnage, handling_cost, price_per_ton, total_price)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['expense_date'],
                $_POST['loading_site'],
                $_POST['unloading_site'],
                $_POST['tonnage'],
                $_POST['handling_cost'],
                $_POST['price_per_ton'],
                $_POST['total_price']
            ]);
            $_SESSION['success_message'] = "Dépense ajoutée avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de l'ajout : " . $e->getMessage();
        }
        redirect('/expenses.php');
    }

    if (isset($_POST['delete_expense'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id = ?");
            $stmt->execute([$_POST['expense_id']]);
            $_SESSION['success_message'] = "Dépense supprimée avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la suppression : " . $e->getMessage();
        }
        redirect('/expenses.php');
    }
}

// Récupérer les dépenses avec pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

try {
    // Total des enregistrements
    $stmt = $pdo->query("SELECT COUNT(*) FROM expenses");
    $total_records = $stmt->fetchColumn();
    $total_pages = ceil($total_records / $per_page);

    // Récupérer les dépenses
    $stmt = $pdo->prepare("
        SELECT * FROM expenses 
        ORDER BY expense_date DESC 
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$per_page, $offset]);
    $expenses = $stmt->fetchAll();

    // Statistiques
    $stmt = $pdo->query("SELECT SUM(total_price) as total, AVG(total_price) as average FROM expenses");
    $stats = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Erreur expenses: " . $e->getMessage());
    $expenses = [];
    $stats = ['total' => 0, 'average' => 0];
}
?>

<style>
    /* Variables pour les couleurs et espacements */
    :root {
        --primary-color: #007bff;
        --success-color: #28a745;
        --danger-color: #dc3545;
        --card-bg-color: #ffffff;
        --border-color: #dee2e6;
        --box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
        --form-bg-color: #f8f9fa;
        --text-color: #343a40;
        --table-header-bg: #e9ecef;
    }

    /* Conteneur principal */
    .main-content {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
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
        display: flex;
        flex-direction: column;
        justify-content: space-between;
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

    /* Section de formulaire */
    .form-section {
        background-color: var(--card-bg-color);
        padding: 2rem;
        border-radius: 0.75rem;
        box-shadow: var(--box-shadow);
        margin-bottom: 2rem;
    }

    .expense-form {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        font-weight: 500;
        margin-bottom: 0.5rem;
        color: var(--text-color);
    }

    .form-group input {
        padding: 0.75rem;
        border: 1px solid var(--border-color);
        border-radius: 0.5rem;
        font-size: 1rem;
        transition: border-color 0.2s ease;
    }

    .form-group input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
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
        align-self: flex-start;
        display: flex;
        align-items: center;
    }

    .btn-primary:hover {
        background-color: #0056b3;
        transform: translateY(-2px);
    }

    .btn-primary .fas {
        margin-right: 0.5rem;
    }

    /* Section de tableau */
    .table-section {
        background-color: var(--card-bg-color);
        padding: 2rem;
        border-radius: 0.75rem;
        box-shadow: var(--box-shadow);
        overflow-x: auto;
        /* Permet le défilement horizontal sur les petits écrans */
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
        /* Empêche le texte de se retourner sur plusieurs lignes */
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

    .btn-danger {
        background-color: var(--danger-color);
        color: #ffffff;
        border: none;
        padding: 0.5rem;
        border-radius: 0.25rem;
        cursor: pointer;
        transition: background-color 0.2s ease;
        font-size: 0.875rem;
    }

    .btn-danger:hover {
        background-color: #c82333;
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

<div class="main-content">
    <h1><i class="fas fa-dollar-sign"></i> Gestion des Dépenses</h1>

    <!-- Statistiques -->
    <div class="dashboard-cards">
        <div class="card">
            <h3>Total Dépenses</h3>
            <p class="card-value"><?php echo number_format($stats['total'], 0, ',', ' '); ?> FCFA</p>
        </div>
        <div class="card">
            <h3>Moyenne par Dépense</h3>
            <p class="card-value"><?php echo number_format($stats['average'], 0, ',', ' '); ?> FCFA</p>
        </div>
        <div class="card">
            <h3>Nombre Total</h3>
            <p class="card-value"><?php echo $total_records; ?></p>
        </div>
    </div>

    <!-- Formulaire d'ajout -->
    <div class="form-section">
        <h2>Ajouter une Dépense</h2>
        <form method="POST" class="expense-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="expense_date">Date :</label>
                    <input type="date" id="expense_date" name="expense_date" required>
                </div>
                <div class="form-group">
                    <label for="loading_site">Site de Chargement :</label>
                    <input type="text" id="loading_site" name="loading_site" required>
                </div>
                <div class="form-group">
                    <label for="unloading_site">Site de Déchargement :</label>
                    <input type="text" id="unloading_site" name="unloading_site" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="tonnage">Tonnage :</label>
                    <input type="number" step="0.001" id="tonnage" name="tonnage" required>
                </div>
                <div class="form-group">
                    <label for="handling_cost">Coût de Manutention :</label>
                    <input type="number" step="0.01" id="handling_cost" name="handling_cost">
                </div>
                <div class="form-group">
                    <label for="price_per_ton">Prix par Tonne :</label>
                    <input type="number" step="0.01" id="price_per_ton" name="price_per_ton">
                </div>
                <div class="form-group">
                    <label for="total_price">Prix Total :</label>
                    <input type="number" step="0.01" id="total_price" name="total_price" required>
                </div>
            </div>
            <button type="submit" name="add_expense" class="btn btn-primary">
                <i class="fas fa-plus"></i> Ajouter Dépense
            </button>
        </form>
    </div>

    <!-- Liste des dépenses -->
    <div class="table-section">
        <h2>Liste des Dépenses</h2>
        <?php if (!empty($expenses)): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Chargement</th>
                        <th>Déchargement</th>
                        <th>Tonnage</th>
                        <th>Coût Manutention</th>
                        <th>Prix/Tonne</th>
                        <th>Total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenses as $expense): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($expense['expense_date']); ?></td>
                            <td><?php echo htmlspecialchars($expense['loading_site']); ?></td>
                            <td><?php echo htmlspecialchars($expense['unloading_site']); ?></td>
                            <td><?php echo number_format($expense['tonnage'], 3); ?></td>
                            <td><?php echo number_format($expense['handling_cost'], 0, ',', ' '); ?></td>
                            <td><?php echo number_format($expense['price_per_ton'], 0, ',', ' '); ?></td>
                            <td><strong><?php echo number_format($expense['total_price'], 0, ',', ' '); ?> FCFA</strong></td>
                            <td>
                                <form method="POST" style="display:inline;"
                                    onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette dépense ?')">
                                    <input type="hidden" name="expense_id" value="<?php echo $expense['id']; ?>">
                                    <button type="submit" name="delete_expense" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" class="<?php echo $i === $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p>Aucune dépense enregistrée.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    // Auto-calculate total price
    document.addEventListener('DOMContentLoaded', function() {
        const tonnage = document.getElementById('tonnage');
        const pricePerTon = document.getElementById('price_per_ton');
        const handlingCost = document.getElementById('handling_cost');
        const totalPrice = document.getElementById('total_price');

        function calculateTotal() {
            const t = parseFloat(tonnage.value) || 0;
            const ppt = parseFloat(pricePerTon.value) || 0;
            const hc = parseFloat(handlingCost.value) || 0;
            totalPrice.value = (t * ppt + hc).toFixed(2);
        }

        tonnage.addEventListener('input', calculateTotal);
        pricePerTon.addEventListener('input', calculateTotal);
        handlingCost.addEventListener('input', calculateTotal);
    });
</script>

<?php require_once '../../includes/footer.php'; ?>