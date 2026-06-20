<?php
// public/stock.php

$page_title = "Gestion des Stocks";
require_once '../../includes/header.php';
//require_once '../../includes/sidebar.php';
require_once '../../includes/db.php';

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ajouter un nouveau produit
    if (isset($_POST['add_product'])) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO stock (product_name, current_quantity, unit_of_measure)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([
                $_POST['product_name'],
                $_POST['current_quantity'],
                $_POST['unit_of_measure']
            ]);

            $_SESSION['success_message'] = "Produit ajouté au stock avec succès !";
            // Redirection pour éviter la resoumission du formulaire
            //header('Location: stock.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de l'ajout : " . $e->getMessage();
        }
    }

    // Mettre à jour la quantité d'un produit existant
    if (isset($_POST['update_stock'])) {
        try {
            $stmt = $pdo->prepare("
                UPDATE stock
                SET current_quantity = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['new_stock_quantity'],
                $_POST['product_id']
            ]);
            $_SESSION['success_message'] = "Stock mis à jour avec succès !";
            // Redirection pour éviter la resoumission du formulaire
            //header('Location: stock.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }
}

// Récupération de tous les produits en stock pour l'affichage
$products = $pdo->query("SELECT * FROM stock ORDER BY product_name ASC")->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="content-container">
    <h2>Gestion des Stocks</h2>

    <p>Gérez l'inventaire des produits. Vous pouvez ajouter de nouveaux produits ou mettre à jour les quantités
        existantes.</p>

    <div class="card mb-4">
        <div class="card-header">
            <h4>Ajouter un Nouveau Produit</h4>
        </div>
        <div class="card-body">
            <form action="stock.php" method="POST">
                <div class="row">
                    <div class="col-md-5 form-group mb-3">
                        <label for="product_name">Nom du Produit</label>
                        <input type="text" class="form-control" id="product_name" name="product_name" required>
                    </div>
                    <div class="col-md-3 form-group mb-3">
                        <label for="current_quantity" class="form-label">Quantité Initiale</label>
                        <input type="number" name="current_quantity" id="current_quantity" class="form-control" min="0"
                            required>
                    </div>
                    <div class="col-md-4 form-group mb-3">
                        <label for="unit_of_measure">Unité de Mesure</label>
                        <input type="text" class="form-control" id="unit_of_measure" name="unit_of_measure"
                            placeholder="Ex: kg, litre, unité" required>
                    </div>
                </div>
                <button type="submit" name="add_product" class="btn btn-primary">Ajouter au Stock</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Stock Actuel</h4>
        </div>
        <div class="card-body">
            <?php if (empty($products)): ?>
                <p class="text-center">Le stock est vide. Ajoutez un premier produit ci-dessus.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped stock-table">
                        <thead>
                            <tr>
                                <th>Nom du Produit</th>
                                <th>Quantité Actuelle</th>
                                <th>Unité</th>
                                <th>Dernière Mise à Jour</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?= htmlspecialchars($product['product_name']) ?></td>
                                    <td><?= htmlspecialchars($product['current_quantity']) ?></td>
                                    <td><?= htmlspecialchars($product['unit_of_measure']) ?></td>
                                    <td><?= htmlspecialchars($product['last_updated']) ?></td>
                                    <td>
                                        <a href="edit_product.php?id=<?= $product['id'] ?>"
                                            class="btn btn-sm btn-info">Modifier</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    /* Style du conteneur principal */
    .content-container {
        max-width: 1100px;
        margin: 2rem auto;
        padding: 2rem;
        background-color: var(--background-light);
        border-radius: 0.75rem;
        box-shadow: var(--shadow-sm);
    }

    .content-container h2 {
        color: var(--primary-color);
        border-bottom: 2px solid var(--border-color);
        padding-bottom: 1rem;
        margin-bottom: 1.5rem;
    }

    .content-container p {
        color: var(--text-color);
        margin-bottom: 1.5rem;
    }

    /* Style des "cards" (cartes) */
    .card {
        background-color: var(--background-color);
        border: 1px solid var(--border-color);
        border-radius: 0.5rem;
        box-shadow: var(--shadow-md);
    }

    .card.mb-4 {
        margin-bottom: 1.5rem !important;
    }

    .card-header {
        background-color: var(--header-bg);
        padding: 1rem 1.5rem;
        border-bottom: 1px solid var(--border-color);
        border-radius: 0.5rem 0.5rem 0 0;
    }

    .card-header h4 {
        margin: 0;
        color: var(--text-color);
    }

    .card-body {
        padding: 1.5rem;
    }

    /* Styles pour les formulaires et les éléments de formulaire */
    .row {
        display: flex;
        flex-wrap: wrap;
        margin-right: -0.75rem;
        margin-left: -0.75rem;
    }

    .col-md-5,
    .col-md-4,
    .col-md-3 {
        position: relative;
        width: 100%;
        padding-right: 0.75rem;
        padding-left: 0.75rem;
    }

    @media (min-width: 768px) {
        .col-md-5 {
            flex: 0 0 auto;
            width: 41.66666667%;
        }

        .col-md-4 {
            flex: 0 0 auto;
            width: 33.33333333%;
        }

        .col-md-3 {
            flex: 0 0 auto;
            width: 25%;
        }
    }

    .form-group {
        margin-bottom: 1rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--text-color-dark);
    }

    .form-control {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 1px solid var(--border-color);
        border-radius: 0.25rem;
        font-size: 1rem;
        color: var(--text-color);
        background-color: var(--background-light);
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(var(--primary-rgb), 0.25);
        outline: none;
    }

    /* Styles pour les boutons */
    .btn {
        display: inline-block;
        padding: 0.75rem 1.5rem;
        font-size: 1rem;
        font-weight: bold;
        text-align: center;
        text-decoration: none;
        border: none;
        border-radius: 0.25rem;
        cursor: pointer;
        transition: background-color 0.2s ease, transform 0.1s ease;
    }

    .btn-primary {
        color: #fff;
        background-color: var(--primary-color);
    }

    .btn-primary:hover {
        background-color: var(--primary-dark);
        transform: translateY(-1px);
    }

    .btn-success {
        color: #fff;
        background-color: #28a745;
        /* Vert pour le bouton de mise à jour */
    }

    .btn-success:hover {
        background-color: #218838;
    }

    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }

    /* Style de la table */
    .table {
        width: 100%;
        margin-bottom: 1rem;
        color: var(--text-color);
        border-collapse: collapse;
    }

    .table th,
    .table td {
        padding: 0.75rem;
        vertical-align: top;
        border-top: 1px solid var(--border-color);
    }

    .table thead th {
        vertical-align: bottom;
        border-bottom: 2px solid var(--border-color);
    }

    .table-striped tbody tr:nth-of-type(odd) {
        background-color: rgba(0, 0, 0, 0.05);
    }

    .stock-table {
        font-size: 0.95rem;
    }

    .stock-table th,
    .stock-table td {
        vertical-align: middle;
    }

    .text-center {
        text-align: center !important;
    }

    .table-responsive {
        display: block;
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    /* Flexbox utilities */
    .d-flex {
        display: flex !important;
    }

    .align-items-center {
        align-items: center !important;
    }

    .me-2 {
        margin-right: 0.5rem !important;
    }
</style>

<?php require_once '../../includes/footer.php'; ?>