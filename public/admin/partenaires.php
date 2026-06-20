<?php
// public/partners.php
$page_title = "Gestion des Partenaires";
require_once '../../includes/header.php';


$current_page = 'partners';
//require_once '../../includes/sidebar.php';

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_partner'])) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO partners (user_id, name, site, contact_email, contact_phone)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                !empty($_POST['user_id']) ? $_POST['user_id'] : null,
                $_POST['name'],
                $_POST['site'],
                $_POST['contact_email'],
                $_POST['contact_phone']
            ]);
            $_SESSION['success_message'] = "Partenaire ajouté avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de l'ajout : " . $e->getMessage();
        }
    }

    if (isset($_POST['update_partner'])) {
        try {
            $stmt = $pdo->prepare("
                UPDATE partners 
                SET name = ?, site = ?, contact_email = ?, contact_phone = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['name'],
                $_POST['site'],
                $_POST['contact_email'],
                $_POST['contact_phone'],
                $_POST['partner_id']
            ]);
            $_SESSION['success_message'] = "Partenaire mis à jour avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }

    if (isset($_POST['delete_partner'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM partners WHERE id = ?");
            $stmt->execute([$_POST['partner_id']]);
            $_SESSION['success_message'] = "Partenaire supprimé avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la suppression : " . $e->getMessage();
        }
    }
}

// Récupérer les utilisateurs pour le formulaire
try {
    $stmt = $pdo->query("SELECT id, username FROM users WHERE role IN ('fournisseur', 'utilisateur_simple') ORDER BY username");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
}

// Récupérer les partenaires avec leurs statistiques
try {
    $stmt = $pdo->query("
        SELECT 
            p.*,
            u.username,
            COUNT(t.id) as transaction_count,
            COALESCE(SUM(t.total_price), 0) as total_transactions,
            COALESCE(SUM(t.remaining_amount), 0) as total_remaining
        FROM partners p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN transactions t ON p.id = t.partner_id
        GROUP BY p.id
        ORDER BY p.name
    ");
    $partners = $stmt->fetchAll();

    // Statistiques globales
    $stmt = $pdo->query("SELECT COUNT(*) as total_partners FROM partners");
    $total_partners = $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log("Erreur partners: " . $e->getMessage());
    $partners = [];
    $total_partners = 0;
}
?>

<div class="main-content">
    <h1><i class="fas fa-handshake"></i> Gestion des Partenaires</h1>
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success">
            <?php echo $_SESSION['success_message'];
            unset($_SESSION['success_message']); ?>
        </div>
    <?php endif; ?>

    <!-- Statistiques -->
    <div class="dashboard-cards">
        <div class="card">
            <h3>Total Partenaires</h3>
            <p class="card-value"><?php echo $total_partners; ?></p>
        </div>
        <div class="card">
            <h3>Partenaires Actifs</h3>
            <p class="card-value"><?php echo count(array_filter($partners, fn($p) => $p['transaction_count'] > 0)); ?>
            </p>
        </div>
        <div class="card">
            <h3>Avec Compte Utilisateur</h3>
            <p class="card-value"><?php echo count(array_filter($partners, fn($p) => !empty($p['user_id']))); ?></p>
        </div>
        <div class="card">
            <h3>Soldes Restants</h3>
            <p class="card-value">
                <?php echo number_format(array_sum(array_column($partners, 'total_remaining')), 0, ',', ' '); ?> FCFA
            </p>
        </div>
    </div>

    <!-- Formulaire d'ajout -->
    <div class="form-section">
        <h2>Ajouter un Partenaire</h2>
        <form method="POST" class="partner-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Nom du Partenaire :</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="site">Site :</label>
                    <input type="text" id="site" name="site">
                </div>
                <div class="form-group">
                    <label for="user_id">Lier à un Utilisateur :</label>
                    <select id="user_id" name="user_id">
                        <option value="">Aucun utilisateur</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>">
                                <?php echo htmlspecialchars($user['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="contact_email">Email de Contact :</label>
                    <input type="email" id="contact_email" name="contact_email">
                </div>
                <div class="form-group">
                    <label for="contact_phone">Téléphone :</label>
                    <input type="tel" id="contact_phone" name="contact_phone">
                </div>
            </div>
            <button type="submit" name="add_partner" class="btn btn-primary">
                <i class="fas fa-plus"></i> Ajouter Partenaire
            </button>
        </form>
    </div>

    <!-- Liste des partenaires -->
    <div class="table-section">
        <h2>Liste des Partenaires</h2>
        <?php if (!empty($partners)): ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Site</th>
                        <th>Contact</th>
                        <th>Utilisateur Lié</th>
                        <th>Transactions</th>
                        <th>Total Volume</th>
                        <th>Solde Restant</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($partners as $partner): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($partner['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($partner['site']); ?></td>
                            <td>
                                <?php if ($partner['contact_email']): ?>
                                    <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($partner['contact_email']); ?><br>
                                <?php endif; ?>
                                <?php if ($partner['contact_phone']): ?>
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($partner['contact_phone']); ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($partner['username']): ?>
                                    <span class="badge badge-success">
                                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($partner['username']); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted">Aucun</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-info"><?php echo $partner['transaction_count']; ?></span>
                            </td>
                            <td><?php echo number_format($partner['total_transactions'], 0, ',', ' '); ?> FCFA</td>
                            <td>
                                <span class="<?php echo $partner['total_remaining'] > 0 ? 'text-warning' : 'text-success'; ?>">
                                    <?php echo number_format($partner['total_remaining'], 0, ',', ' '); ?> FCFA
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="editPartner(<?php echo $partner['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" style="display:inline;"
                                    onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce partenaire ?')">
                                    <input type="hidden" name="partner_id" value="<?php echo $partner['id']; ?>">
                                    <button type="submit" name="delete_partner" class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Aucun partenaire enregistré.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Modal pour éditer un partenaire -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Modifier Partenaire</h2>
        <form method="POST" id="editForm">
            <input type="hidden" name="partner_id" id="edit_partner_id">
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_name">Nom :</label>
                    <input type="text" id="edit_name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="edit_site">Site :</label>
                    <input type="text" id="edit_site" name="site">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="edit_contact_email">Email :</label>
                    <input type="email" id="edit_contact_email" name="contact_email">
                </div>
                <div class="form-group">
                    <label for="edit_contact_phone">Téléphone :</label>
                    <input type="tel" id="edit_contact_phone" name="contact_phone">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" name="update_partner" class="btn btn-primary">
                    <i class="fas fa-save"></i> Mettre à Jour
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Annuler</button>
            </div>
        </form>
    </div>
</div>

<script>
    const partnersData = <?php echo json_encode($partners); ?>;

    function editPartner(partnerId) {
        const partner = partnersData.find(p => p.id == partnerId);
        if (partner) {
            document.getElementById('edit_partner_id').value = partner.id;
            document.getElementById('edit_name').value = partner.name;
            document.getElementById('edit_site').value = partner.site || '';
            document.getElementById('edit_contact_email').value = partner.contact_email || '';
            document.getElementById('edit_contact_phone').value = partner.contact_phone || '';
            document.getElementById('editModal').style.display = 'block';
        }
    }

    function closeEditModal() {
        document.getElementById('editModal').style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('editModal');
        if (event.target === modal) {
            closeEditModal();
        }
    }

    // Close modal with X button
    document.querySelector('.close').onclick = closeEditModal;
</script>
<style>
    /* Variables pour une gestion facile des couleurs et des espacements */
    :root {
        --primary-color: #007bff;
        --secondary-color: #6c757d;
        --success-color: #28a745;
        --info-color: #17a2b8;
        --warning-color: #ffc107;
        --danger-color: #dc3545;
        --light-bg-color: #f8f9fa;
        --dark-bg-color: #343a40;
        --text-color: #212529;
        --card-bg-color: #ffffff;
        --border-color: #dee2e6;
        --box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
    }

    body {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        background-color: var(--light-bg-color);
        color: var(--text-color);
        line-height: 1.6;
    }

    .main-content {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    h1,
    h2 {
        color: var(--dark-bg-color);
        font-weight: 600;
        margin-bottom: 1.5rem;
    }

    h1 {
        font-size: 2.5rem;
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
        font-size: 1.75rem;
        margin-top: 2rem;
        border-left: 4px solid var(--primary-color);
        padding-left: 1rem;
    }

    /* Alertes de succès */
    .alert-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
        padding: 1rem;
        border-radius: 0.5rem;
        margin-bottom: 1.5rem;
    }

    /* Cartes de statistiques */
    .dashboard-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .dashboard-cards .card {
        background-color: var(--card-bg-color);
        border-radius: 0.75rem;
        padding: 1.5rem;
        box-shadow: var(--box-shadow);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .dashboard-cards .card:hover {
        transform: translateY(-5px);
        box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.1);
    }

    .card h3 {
        font-size: 1rem;
        color: var(--secondary-color);
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .card-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--primary-color);
        margin: 0;
    }

    /* Formulaires */
    .form-section {
        background-color: var(--card-bg-color);
        padding: 2rem;
        border-radius: 0.75rem;
        box-shadow: var(--box-shadow);
    }

    .partner-form,
    #editForm {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .form-row {
        display: flex;
        gap: 1.5rem;
        flex-wrap: wrap;
    }

    .form-group {
        flex: 1 1 300px;
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        font-weight: 600;
        margin-bottom: 0.5rem;
        color: var(--text-color);
    }

    .form-group input,
    .form-group select {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border-color);
        border-radius: 0.5rem;
        font-size: 1rem;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .form-group input:focus,
    .form-group select:focus {
        border-color: var(--primary-color);
        outline: none;
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }

    /* Boutons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.75rem 1.5rem;
        border-radius: 0.5rem;
        text-decoration: none;
        font-weight: 600;
        cursor: pointer;
        border: none;
        transition: background-color 0.2s ease, transform 0.2s ease;
    }

    .btn-primary {
        background-color: var(--primary-color);
        color: #ffffff;
    }

    .btn-primary:hover {
        background-color: #0056b3;
        transform: translateY(-2px);
    }

    .btn-danger {
        background-color: var(--danger-color);
        color: #ffffff;
    }

    .btn-danger:hover {
        background-color: #c82333;
        transform: translateY(-2px);
    }

    .btn-sm {
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
    }

    .btn .fas {
        margin-right: 0.5rem;
    }

    /* Tableau de données */
    .table-section {
        margin-top: 3rem;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
        background-color: var(--card-bg-color);
        border-radius: 0.75rem;
        overflow: hidden;
        box-shadow: var(--box-shadow);
    }

    .data-table th,
    .data-table td {
        padding: 1rem 1.25rem;
        text-align: left;
        border-bottom: 1px solid var(--border-color);
    }

    .data-table th {
        background-color: var(--dark-bg-color);
        color: #ffffff;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
    }

    .data-table tr:hover {
        background-color: #f1f1f1;
    }

    .data-table tbody tr:last-child td {
        border-bottom: none;
    }

    /* Badges */
    .badge {
        display: inline-block;
        padding: 0.25em 0.6em;
        font-size: 75%;
        font-weight: 700;
        line-height: 1;
        text-align: center;
        white-space: nowrap;
        vertical-align: baseline;
        border-radius: 0.3rem;
        color: #fff;
    }

    .badge-info {
        background-color: var(--info-color);
    }

    .badge-success {
        background-color: var(--success-color);
    }

    .text-muted {
        color: var(--secondary-color) !important;
        font-style: italic;
    }

    .text-warning {
        color: var(--warning-color) !important;
        font-weight: 600;
    }

    .text-success {
        color: var(--success-color) !important;
        font-weight: 600;
    }

    /* Modal */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0, 0, 0, 0.4);
        backdrop-filter: blur(5px);
        padding-top: 60px;
    }

    .modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 2.5rem;
        border: 1px solid var(--border-color);
        width: 90%;
        max-width: 600px;
        border-radius: 1rem;
        position: relative;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        animation-name: animatetop;
        animation-duration: 0.4s;
    }

    .modal-content h2 {
        border: none;
        padding: 0;
        margin-bottom: 1.5rem;
        text-align: center;
    }

    .close {
        color: var(--dark-bg-color);
        position: absolute;
        top: 1rem;
        right: 1.5rem;
        font-size: 2rem;
        font-weight: bold;
        cursor: pointer;
        transition: color 0.2s ease;
    }

    .close:hover,
    .close:focus {
        color: var(--danger-color);
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        margin-top: 1.5rem;
    }

    .btn-secondary {
        background-color: var(--secondary-color);
        color: #fff;
    }

    .btn-secondary:hover {
        background-color: #5a6268;
    }

    @keyframes animatetop {
        from {
            top: -300px;
            opacity: 0
        }

        to {
            top: 5%;
            opacity: 1
        }
    }

    /* Styles pour les petits écrans */
    @media (max-width: 768px) {
        .main-content {
            padding: 1rem;
        }

        h1 {
            font-size: 2rem;
        }

        .dashboard-cards {
            grid-template-columns: 1fr;
        }

        .data-table,
        .data-table thead,
        .data-table tbody,
        .data-table th,
        .data-table td,
        .data-table tr {
            display: block;
        }

        .data-table thead tr {
            position: absolute;
            top: -9999px;
            left: -9999px;
        }

        .data-table tr {
            border: 1px solid var(--border-color);
            margin-bottom: 0.5rem;
            border-radius: 0.5rem;
        }

        .data-table td {
            border: none;
            position: relative;
            padding-left: 50%;
            text-align: right;
        }

        .data-table td:before {
            content: attr(data-label);
            position: absolute;
            left: 1rem;
            width: 45%;
            padding-right: 1rem;
            white-space: nowrap;
            font-weight: 600;
            text-align: left;
        }

        /* Ajout de data-label pour chaque cellule du tableau */
        td:nth-of-type(1):before {
            content: "Nom";
        }

        td:nth-of-type(2):before {
            content: "Site";
        }

        td:nth-of-type(3):before {
            content: "Contact";
        }

        td:nth-of-type(4):before {
            content: "Utilisateur Lié";
        }

        td:nth-of-type(5):before {
            content: "Transactions";
        }

        td:nth-of-type(6):before {
            content: "Total Volume";
        }

        td:nth-of-type(7):before {
            content: "Solde Restant";
        }

        td:nth-of-type(8):before {
            content: "Actions";
        }

        .data-table td .btn {
            margin-bottom: 0.5rem;
            width: 100%;
            justify-content: center;
        }

        .form-row {
            flex-direction: column;
            gap: 1rem;
        }
    }
</style>

<?php require_once '../../includes/footer.php'; ?>