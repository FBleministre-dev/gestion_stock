<?php
// public/admin/revenues.php
$page_title = "Gestion des Montants Reçus";
require_once '../../includes/header.php';
require_once '../../includes/functions.php';

if (!has_any_role(['admin', 'proprio'])) {
    redirect('/login.php');
}

$current_page = 'revenues';
require_once '../../includes/sidebar.php';

// --- Database Interaction Placeholder Functions for Revenues ---
function get_all_revenues()
{
    // Example: SELECT * FROM revenues ORDER BY date DESC;
    // return db_query_all("SELECT * FROM revenues ORDER BY date DESC");
    return [ // Fictitious data
        ['id' => 101, 'date' => '2025-07-30', 'description' => 'Vente de produit A', 'amount' => 500000, 'source' => 'Client X'],
        ['id' => 102, 'date' => '2025-07-29', 'description' => 'Prestation de service', 'amount' => 1500000, 'source' => 'Entreprise Y'],
        ['id' => 103, 'date' => '2025-07-28', 'description' => 'Remboursement prêt', 'amount' => 200000, 'source' => 'Partenaire Z'],
    ];
}

function add_revenue($date, $description, $amount, $source)
{
    // Example: INSERT INTO revenues (date, description, amount, source) VALUES (?, ?, ?, ?);
    // return db_execute("INSERT INTO revenues (date, description, amount, source) VALUES (?, ?, ?, ?)", [$date, $description, $amount, $source]);
    return true; // Simulate success
}

function update_revenue($id, $date, $description, $amount, $source)
{
    // Example: UPDATE revenues SET date=?, description=?, amount=?, source=? WHERE id=?;
    // return db_execute("UPDATE revenues SET date=?, description=?, amount=?, source=? WHERE id=?", [$date, $description, $amount, $source, $id]);
    return true; // Simulate success
}

function delete_revenue($id)
{
    // Example: DELETE FROM revenues WHERE id=?;
    // return db_execute("DELETE FROM revenues WHERE id=?", [$id]);
    return true; // Simulate success
}
// --- End Database Interaction Placeholder Functions ---

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_revenue'])) {
        $date = filter_input(INPUT_POST, 'date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
        $source = filter_input(INPUT_POST, 'source', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    } elseif (isset($_POST['edit_revenue'])) {
        $id = filter_input(INPUT_POST, 'revenue_id', FILTER_VALIDATE_INT);
        $date = filter_input(INPUT_POST, 'date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $description = filter_input(INPUT_POST, 'description', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
        $source = filter_input(INPUT_POST, 'source', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    } elseif (isset($_POST['delete_revenue'])) {
        $id = filter_input(INPUT_POST, 'revenue_id', FILTER_VALIDATE_INT);
    }
    redirect('/admin/revenues.php');
}

$revenues = get_all_revenues();
?>

<div class="main-content">
    <h1><i class="fas fa-money-bill-wave"></i> Gestion des Montants Reçus</h1>
    <?php display_session_messages(); ?>

    <div class="form-section">
        <h2>Ajouter un nouveau montant reçu</h2>
        <form action="" method="POST">
            <div class="form-group">
                <label for="date">Date:</label>
                <input type="date" id="date" name="date" required>
            </div>
            <div class="form-group">
                <label for="description">Description:</label>
                <input type="text" id="description" name="description" required>
            </div>
            <div class="form-group">
                <label for="amount">Montant (FCFA):</label>
                <input type="number" id="amount" name="amount" step="0.01" required>
            </div>
            <div class="form-group">
                <label for="source">Source:</label>
                <input type="text" id="source" name="source" required>
            </div>
            <button type="submit" name="add_revenue" class="btn btn-primary">Ajouter le montant</button>
        </form>
    </div>

    <div class="data-section">
        <h2>Liste des Montants Reçus</h2>
        <?php if (!empty($revenues)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Montant</th>
                        <th>Source</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($revenues as $revenue): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($revenue['id']); ?></td>
                            <td><?php echo htmlspecialchars($revenue['date']); ?></td>
                            <td><?php echo htmlspecialchars($revenue['description']); ?></td>
                            <td><?php echo number_format($revenue['amount'], 0, ',', ' '); ?> FCFA</td>
                            <td><?php echo htmlspecialchars($revenue['source']); ?></td>
                            <td class="actions">
                                <button class="btn btn-sm btn-edit"
                                    onclick="editRevenue(<?php echo htmlspecialchars(json_encode($revenue)); ?>)">Modifier</button>
                                <form action="" method="POST" style="display:inline-block;"
                                    onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce montant reçu?');">
                                    <input type="hidden" name="revenue_id"
                                        value="<?php echo htmlspecialchars($revenue['id']); ?>">
                                    <button type="submit" name="delete_revenue" class="btn btn-sm btn-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Aucun montant reçu enregistré.</p>
        <?php endif; ?>
    </div>

    <div id="editRevenueModal" class="modal" style="display: none;">
        <div class="modal-content">
            <span class="close-button" onclick="closeModal()">&times;</span>
            <h2>Modifier le Montant Reçu</h2>
            <form action="" method="POST">
                <input type="hidden" id="edit_revenue_id" name="revenue_id">
                <div class="form-group">
                    <label for="edit_date">Date:</label>
                    <input type="date" id="edit_date" name="date" required>
                </div>
                <div class="form-group">
                    <label for="edit_description">Description:</label>
                    <input type="text" id="edit_description" name="description" required>
                </div>
                <div class="form-group">
                    <label for="edit_amount">Montant (FCFA):</label>
                    <input type="number" id="edit_amount" name="amount" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="edit_source">Source:</label>
                    <input type="text" id="edit_source" name="source" required>
                </div>
                <button type="submit" name="edit_revenue" class="btn btn-primary">Mettre à jour</button>
            </form>
        </div>
    </div>

</div>

<script>
    function editRevenue(revenue) {
        document.getElementById('edit_revenue_id').value = revenue.id;
        document.getElementById('edit_date').value = revenue.date;
        document.getElementById('edit_description').value = revenue.description;
        document.getElementById('edit_amount').value = revenue.amount;
        document.getElementById('edit_source').value = revenue.source;
        document.getElementById('editRevenueModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('editRevenueModal').style.display = 'none';
    }

    window.onclick = function(event) {
        var modal = document.getElementById('editRevenueModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

<?php require_once '../../includes/footer.php'; ?>