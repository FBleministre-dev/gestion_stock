<?php
// public/transactions.php
$page_title = "Gestion des Transactions";
require_once __DIR__ . '/../../includes/db.php';

$current_page = 'transactions';

// Afficher les messages de session
if (isset($_SESSION['success_message'])) {
    echo '<div class="alert alert-success">' . $_SESSION['success_message'] . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    echo '<div class="alert alert-danger">' . $_SESSION['error_message'] . '</div>';
    unset($_SESSION['error_message']);
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_transaction'])) {
        try {
            $remaining_amount = $_POST['total_price'] - $_POST['amount_received'];
            $stmt = $pdo->prepare("
                INSERT INTO transactions (partner_id, transaction_date, site, quantity_kg, unit_price, total_price, amount_received, remaining_amount, transaction_type)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['partner_id'],
                $_POST['transaction_date'],
                $_POST['site'],
                $_POST['quantity_kg'],
                $_POST['unit_price'],
                $_POST['total_price'],
                $_POST['amount_received'],
                $remaining_amount,
                $_POST['transaction_type']
            ]);

            // Mettre à jour le stock si c'est une vente ou un achat
            if ($_POST['transaction_type'] === 'purchase' || $_POST['transaction_type'] === 'sale') {
                $product_name = ($_POST['transaction_type'] === 'purchase') ? 'Achat' : 'Vente';
                $quantity = ($_POST['transaction_type'] === 'purchase') ? $_POST['quantity_kg'] : -$_POST['quantity_kg'];

                $stmt = $pdo->prepare("
                    INSERT INTO stock (product_name, current_quantity) 
                    VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE 
                    current_quantity = current_quantity + ?
                ");
                $stmt->execute([$product_name, $quantity, $quantity]);
            }

            $_SESSION['success_message'] = "Transaction ajoutée avec succès !";
            header('Location: transactions.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de l'ajout : " . $e->getMessage();
            header('Location: transactions.php');
            exit();
        }
    }

    if (isset($_POST['update_payment'])) {
        try {
            $stmt = $pdo->prepare("SELECT total_price, amount_received FROM transactions WHERE id = ?");
            $stmt->execute([$_POST['transaction_id']]);
            $transaction = $stmt->fetch();

            $new_amount_received = $transaction['amount_received'] + $_POST['payment_amount'];
            $remaining_amount = $transaction['total_price'] - $new_amount_received;

            $stmt = $pdo->prepare("
                UPDATE transactions 
                SET amount_received = ?, remaining_amount = ? 
                WHERE id = ?
            ");
            $stmt->execute([$new_amount_received, $remaining_amount, $_POST['transaction_id']]);

            $_SESSION['success_message'] = "Paiement mis à jour avec succès !";
            header('Location: transactions.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la mise à jour : " . $e->getMessage();
            header('Location: transactions.php');
            exit();
        }
    }
}

// Récupérer les partenaires pour le formulaire
try {
    $stmt = $pdo->query("SELECT id, name FROM partners ORDER BY name");
    $partners = $stmt->fetchAll();
} catch (PDOException $e) {
    $partners = [];
}

// Récupérer les transactions avec pagination
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

try {
    $where_clause = "";
    if ($filter === 'pending') {
        $where_clause = "WHERE remaining_amount > 0";
    } elseif ($filter === 'completed') {
        $where_clause = "WHERE remaining_amount = 0";
    }

    // Total des enregistrements
    $stmt = $pdo->query("SELECT COUNT(*) FROM transactions t " . $where_clause);
    $total_records = $stmt->fetchColumn();
    $total_pages = ceil($total_records / $per_page);

    // Récupérer les transactions avec les dernières en premier
    $stmt = $pdo->prepare("
        SELECT t.*, p.name as partner_name 
        FROM transactions t
        LEFT JOIN partners p ON t.partner_id = p.id 
        $where_clause
        ORDER BY t.transaction_date DESC, t.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$per_page, $offset]);
    $transactions = $stmt->fetchAll();

    // Statistiques
    $stmt = $pdo->query("
        SELECT 
            SUM(total_price) as total_transactions,
            SUM(amount_received) as total_received,
            SUM(remaining_amount) as total_remaining,
            COUNT(*) as count_transactions
        FROM transactions
    ");
    $stats = $stmt->fetch();
} catch (PDOException $e) {
    error_log("Erreur transactions: " . $e->getMessage());
    $transactions = [];
    $stats = ['total_transactions' => 0, 'total_received' => 0, 'total_remaining' => 0, 'count_transactions' => 0];
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --dark-color: #34495e;
            --light-color: #ecf0f1;
            --gray-color: #95a5a6;
            --white-color: #ffffff;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        .main-content {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background-color: var(--white-color);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }

        h1 {
            color: var(--dark-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        h1 i {
            color: var(--primary-color);
        }

        h2 {
            color: var(--dark-color);
            margin: 20px 0 15px;
            font-size: 1.5rem;
        }

        /* Alertes */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: var(--border-radius);
            font-weight: 500;
        }

        .alert-success {
            background-color: rgba(46, 204, 113, 0.2);
            color: var(--secondary-color);
            border-left: 4px solid var(--secondary-color);
        }

        .alert-danger {
            background-color: rgba(231, 76, 60, 0.2);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }

        /* Cartes de statistiques */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background-color: var(--white-color);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-top: 4px solid var(--primary-color);
        }

        .card:hover {
            transform: translateY(-5px);
        }

        .card h3 {
            font-size: 1rem;
            color: var(--gray-color);
            margin-bottom: 10px;
            font-weight: 500;
        }

        .card-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        .card-value.text-warning {
            color: var(--warning-color);
        }

        /* Filtres */
        .filter-section {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            background-color: var(--light-color);
            padding: 10px;
            border-radius: var(--border-radius);
        }

        .btn {
            padding: 10px 20px;
            border-radius: var(--border-radius);
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: var(--white-color);
        }

        .btn-primary:hover {
            background-color: #2980b9;
        }

        .btn-secondary {
            background-color: var(--white-color);
            color: var(--dark-color);
            border: 1px solid var(--gray-color);
        }

        .btn-secondary:hover {
            background-color: #dfe6e9;
        }

        /* Sections de formulaire et tableau */
        .form-section,
        .table-section {
            background-color: var(--white-color);
            padding: 20px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .transaction-form {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 500;
            color: var(--dark-color);
        }

        .form-group input,
        .form-group select {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }

        /* Tableau */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 0.95rem;
        }

        .data-table thead tr {
            background-color: var(--dark-color);
            color: var(--white-color);
        }

        .data-table th,
        .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .data-table th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
        }

        .data-table tbody tr {
            transition: var(--transition);
        }

        .data-table tbody tr:hover {
            background-color: rgba(52, 152, 219, 0.1);
        }

        .data-table tbody tr.pending {
            background-color: rgba(243, 156, 18, 0.05);
        }

        .data-table tbody tr.completed {
            background-color: rgba(46, 204, 113, 0.05);
        }

        /* Badges */
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            color: white;
        }

        .badge-purchase {
            background-color: var(--danger-color);
        }

        .badge-sale {
            background-color: var(--secondary-color);
        }

        .badge-other {
            background-color: var(--gray-color);
        }

        .text-warning {
            color: var(--warning-color);
            font-weight: 600;
        }

        .text-success {
            color: var(--secondary-color);
            font-weight: 600;
        }

        /* Boutons */
        .btn-sm {
            padding: 8px 12px;
            font-size: 0.85rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            gap: 5px;
        }

        .pagination a {
            padding: 8px 15px;
            border-radius: var(--border-radius);
            background-color: var(--light-color);
            color: var(--dark-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .pagination a.active,
        .pagination a:hover {
            background-color: var(--primary-color);
            color: white;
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
            background-color: rgba(0, 0, 0, 0.5);
            overflow: auto;
        }

        .modal-content {
            background-color: var(--white-color);
            margin: 10% auto;
            padding: 25px;
            border-radius: var(--border-radius);
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            position: relative;
            animation: modalopen 0.3s;
        }

        @keyframes modalopen {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .close {
            color: var(--gray-color);
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
        }

        .close:hover {
            color: var(--dark-color);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .dashboard-cards {
                grid-template-columns: 1fr 1fr;
            }

            .data-table {
                display: block;
                overflow-x: auto;
            }
        }

        @media (max-width: 480px) {
            .dashboard-cards {
                grid-template-columns: 1fr;
            }

            .filter-section {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <div class="main-content">
        <h1><i class="fas fa-exchange-alt"></i> Gestion des Transactions</h1>

        <!-- Statistiques -->
        <div class="dashboard-cards">
            <div class="card">
                <h3>Total Transactions</h3>
                <p class="card-value"><?php echo number_format($stats['total_transactions'], 0, ',', ' '); ?> FCFA</p>
            </div>
            <div class="card">
                <h3>Montants Reçus</h3>
                <p class="card-value"><?php echo number_format($stats['total_received'], 0, ',', ' '); ?> FCFA</p>
            </div>
            <div class="card">
                <h3>Montants Restants</h3>
                <p class="card-value text-warning"><?php echo number_format($stats['total_remaining'], 0, ',', ' '); ?>
                    FCFA</p>
            </div>
            <div class="card">
                <h3>Nombre Total</h3>
                <p class="card-value"><?php echo $stats['count_transactions']; ?></p>
            </div>
        </div>

        <!-- Filtres sous forme d'onglets -->
        <div class="filter-tabs">
            <div class="filter-section">
                <a href="?filter=all" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-secondary'; ?>">
                    <i class="fas fa-list"></i> Toutes
                </a>
                <a href="?filter=pending"
                    class="btn <?php echo $filter === 'pending' ? 'btn-primary' : 'btn-secondary'; ?>">
                    <i class="fas fa-clock"></i> En Attente
                </a>
                <a href="?filter=completed"
                    class="btn <?php echo $filter === 'completed' ? 'btn-primary' : 'btn-secondary'; ?>">
                    <i class="fas fa-check-circle"></i> Complétées
                </a>
            </div>
        </div>

        <!-- Formulaire d'ajout -->
        <div class="form-section">
            <h2><i class="fas fa-plus-circle"></i> Ajouter une Transaction</h2>
            <form method="POST" class="transaction-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="partner_id"><i class="fas fa-handshake"></i> Partenaire :</label>
                        <select id="partner_id" name="partner_id" required>
                            <option value="">Sélectionner un partenaire</option>
                            <?php foreach ($partners as $partner): ?>
                                <option value="<?php echo $partner['id']; ?>">
                                    <?php echo htmlspecialchars($partner['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="transaction_date"><i class="fas fa-calendar-alt"></i> Date :</label>
                        <input type="date" id="transaction_date" name="transaction_date" required
                            value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="transaction_type"><i class="fas fa-tag"></i> Type :</label>
                        <select id="transaction_type" name="transaction_type" required>
                            <option value="purchase">Achat</option>
                            <option value="sale">Vente</option>
                            <option value="other">Autre</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="site"><i class="fas fa-map-marker-alt"></i> Site :</label>
                        <input type="text" id="site" name="site" required>
                    </div>
                    <div class="form-group">
                        <label for="quantity_kg"><i class="fas fa-weight-hanging"></i> Quantité (kg) :</label>
                        <input type="number" step="0.001" id="quantity_kg" name="quantity_kg" required>
                    </div>
                    <div class="form-group">
                        <label for="unit_price"><i class="fas fa-money-bill-wave"></i> Prix Unitaire :</label>
                        <input type="number" step="0.01" id="unit_price" name="unit_price" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="total_price"><i class="fas fa-calculator"></i> Prix Total :</label>
                        <input type="number" step="0.01" id="total_price" name="total_price" required readonly>
                    </div>
                    <div class="form-group">
                        <label for="amount_received"><i class="fas fa-coins"></i> Montant Reçu :</label>
                        <input type="number" step="0.01" id="amount_received" name="amount_received" value="0">
                    </div>
                </div>
                <button type="submit" name="add_transaction" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Ajouter Transaction
                </button>
            </form>
        </div>

        <script>
            const quantityInput = document.getElementById('quantity_kg');
            const unitPriceInput = document.getElementById('unit_price');
            const totalPriceInput = document.getElementById('total_price');

            function updateTotalPrice() {
                const quantity = parseFloat(quantityInput.value) || 0;
                const unitPrice = parseFloat(unitPriceInput.value) || 0;
                const total = quantity * unitPrice;
                totalPriceInput.value = total.toFixed(2);
            }

            quantityInput.addEventListener('input', updateTotalPrice);
            unitPriceInput.addEventListener('input', updateTotalPrice);
        </script>

        <!-- Liste des transactions -->
        <div class="table-section">
            <h2><i class="fas fa-list-ul"></i> Liste des Transactions</h2>
            <?php if (!empty($transactions)): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-calendar"></i> Date</th>
                            <th><i class="fas fa-user-tie"></i> Partenaire</th>
                            <th><i class="fas fa-map-marked-alt"></i> Site</th>
                            <th><i class="fas fa-tags"></i> Type</th>
                            <th><i class="fas fa-weight"></i> Quantité</th>
                            <th><i class="fas fa-money-bill-alt"></i> Prix Total</th>
                            <th><i class="fas fa-hand-holding-usd"></i> Reçu</th>
                            <th><i class="fas fa-money-bill-wave"></i> Restant</th>
                            <th><i class="fas fa-cog"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                            <tr class="<?php echo $transaction['remaining_amount'] > 0 ? 'pending' : 'completed'; ?>">
                                <td><?php echo htmlspecialchars($transaction['transaction_date']); ?></td>
                                <td><?php echo htmlspecialchars($transaction['partner_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($transaction['site']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $transaction['transaction_type']; ?>">
                                        <?php echo ucfirst($transaction['transaction_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo number_format($transaction['quantity_kg'], 3); ?> kg</td>
                                <td><?php echo number_format($transaction['total_price'], 0, ',', ' '); ?> FCFA</td>
                                <td><?php echo number_format($transaction['amount_received'], 0, ',', ' '); ?> FCFA</td>
                                <td>
                                    <span
                                        class="<?php echo $transaction['remaining_amount'] > 0 ? 'text-warning' : 'text-success'; ?>">
                                        <?php echo number_format($transaction['remaining_amount'], 0, ',', ' '); ?> FCFA
                                    </span>
                                </td>
                                <td>
                                    <?php if ($transaction['remaining_amount'] > 0): ?>
                                        <button class="btn btn-sm btn-primary"
                                            onclick="openPaymentModal(<?php echo $transaction['id']; ?>, <?php echo $transaction['remaining_amount']; ?>)">
                                            <i class="fas fa-plus"></i> Paiement
                                        </button>
                                    <?php else: ?>
                                        <span class="text-success"><i class="fas fa-check"></i> Complète</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&filter=<?php echo $filter; ?>"
                                class="<?php echo $i === $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-database fa-3x"></i>
                    <p>Aucune transaction trouvée</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal pour ajouter un paiement -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-money-bill-wave"></i> Ajouter un Paiement</h2>
            <form id="paymentForm" method="POST">
                <input type="hidden" name="transaction_id" id="transaction_id">
                <div class="form-group">
                    <label for="payment_amount"><i class="fas fa-coins"></i> Montant du Paiement :</label>
                    <input type="number" step="0.01" id="payment_amount" name="payment_amount" required>
                    <small id="remainingAmountHelp" class="form-text text-muted"></small>
                </div>
                <button type="submit" name="update_payment" class="btn btn-primary">
                    <i class="fas fa-check"></i> Mettre à Jour
                </button>
            </form>
        </div>
    </div>

    <script>
        // Ouvrir le modal de paiement
        function openPaymentModal(transactionId, remainingAmount) {
            document.getElementById('transaction_id').value = transactionId;
            document.getElementById('payment_amount').value = remainingAmount;
            document.getElementById('remainingAmountHelp').textContent =
                `Montant restant: ${remainingAmount.toLocaleString()} FCFA`;
            document.getElementById('paymentModal').style.display = 'block';
        }

        // Fermer le modal
        document.querySelector('.modal .close').onclick = function() {
            document.getElementById('paymentModal').style.display = 'none';
        };

        // Fermer le modal en cliquant à l'extérieur
        window.onclick = function(event) {
            if (event.target === document.getElementById('paymentModal')) {
                document.getElementById('paymentModal').style.display = 'none';
            }
        };
    </script>
</body>

</html>