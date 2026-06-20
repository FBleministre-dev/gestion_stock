<?php
// public/edit_product.php

$page_title = "Modifier un Produit";
require_once '../../includes/header.php';
require_once '../../includes/db.php';

// Vérifier que l'ID du produit est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "ID du produit manquant.";
    header('Location: stock.php');
    exit();
}

$product_id = (int)$_GET['id'];

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    try {
        $stmt = $pdo->prepare("
            UPDATE stock 
            SET product_name = ?, current_quantity = ?, unit_of_measure = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['product_name'],
            $_POST['current_quantity'],
            $_POST['unit_of_measure'],
            $product_id
        ]);

        $_SESSION['success_message'] = "Produit modifié avec succès !";
        //header('Location: stock.php');
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur lors de la modification : " . $e->getMessage();
    }
}

// Récupérer les informations du produit à modifier
try {
    $stmt = $pdo->prepare("SELECT * FROM stock WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $_SESSION['error_message'] = "Produit non trouvé.";
        header('Location: stock.php');
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Erreur lors de la récupération du produit : " . $e->getMessage();
    header('Location: stock.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?></title>
    <style>
        :root {
            --primary-color: #667eea;
            --primary-dark: #5a67d8;
            --secondary-color: #764ba2;
            --success-color: #00b894;
            --error-color: #ff6b6b;
            --warning-color: #fdcb6e;
            --text-color: #2c3e50;
            --text-light: #74b9ff;
            --background-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --background-light: rgba(255, 255, 255, 0.95);
            --border-color: #e1e8ed;
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);
            --border-radius: 12px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--background-primary);
            min-height: 100vh;
            padding: 20px;
            line-height: 1.6;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .row {
            display: flex;
            justify-content: center;
            margin: 0;
        }

        .col-md-8 {
            width: 100%;
            max-width: 600px;
            padding: 0;
        }

        .form-container {
            background: var(--background-light);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            box-shadow:
                0 20px 40px rgba(0, 0, 0, 0.1),
                0 0 0 1px rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            margin-top: 2rem;
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #667eea);
            background-size: 200% 100%;
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer {

            0%,
            100% {
                background-position: 200% 0;
            }

            50% {
                background-position: -200% 0;
            }
        }

        h2 {
            color: var(--text-color);
            text-align: center;
            margin-bottom: 30px;
            font-size: 2.2rem;
            font-weight: 300;
            position: relative;
        }

        h2::after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            margin: 15px auto 0;
            border-radius: 2px;
        }

        .alert {
            padding: 15px 20px;
            margin-bottom: 25px;
            border: none;
            border-radius: var(--border-radius);
            font-weight: 500;
            position: relative;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-danger {
            background: linear-gradient(135deg, var(--error-color), #ee5a24);
            color: white;
            box-shadow: 0 4px 15px rgba(238, 90, 36, 0.3);
        }

        .alert-success {
            background: linear-gradient(135deg, var(--success-color), #00a085);
            color: white;
            box-shadow: 0 4px 15px rgba(0, 184, 148, 0.3);
        }

        .alert::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 2px 0 0 2px;
        }

        .mb-3 {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-color);
            font-weight: 600;
            font-size: 0.95rem;
            transition: color 0.3s ease;
        }

        .form-control {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            font-size: 1rem;
            background: #ffffff;
            transition: all 0.3s ease;
            position: relative;
            color: var(--text-color);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-2px);
            animation: inputFocus 0.3s ease-out;
        }

        @keyframes inputFocus {
            0% {
                box-shadow: 0 0 0 0 rgba(102, 126, 234, 0.4);
            }

            100% {
                box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            }
        }

        .form-control:hover:not(:focus) {
            border-color: #c7d2fe;
            box-shadow: 0 2px 8px rgba(102, 126, 234, 0.1);
        }

        .form-control.valid {
            border-color: var(--success-color);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 8 8'%3e%3cpath fill='%2300b894' d='m2.3 6.73.94-.94 2.94 2.94 3.94-3.94.94.94-4.88 4.88z'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 16px;
            padding-right: 45px;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: var(--border-radius);
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            margin-right: 15px;
            margin-bottom: 10px;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, var(--text-light) 0%, #0984e3 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(116, 185, 255, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(116, 185, 255, 0.4);
        }

        .btn-container {
            text-align: center;
            margin-top: 30px;
            padding-top: 25px;
            border-top: 1px solid var(--border-color);
        }

        /* Animations d'entrée */
        .mb-3 {
            animation: fadeInUp 0.6s ease-out;
            animation-fill-mode: both;
        }

        .mb-3:nth-child(2) {
            animation-delay: 0.1s;
        }

        .mb-3:nth-child(3) {
            animation-delay: 0.2s;
        }

        .mb-3:nth-child(4) {
            animation-delay: 0.3s;
        }

        .mb-3:nth-child(5) {
            animation-delay: 0.4s;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Navigation breadcrumb */
        .breadcrumb {
            background: rgba(255, 255, 255, 0.1);
            padding: 10px 20px;
            border-radius: 25px;
            margin-bottom: 20px;
            backdrop-filter: blur(10px);
        }

        .breadcrumb a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s ease;
        }

        .breadcrumb a:hover {
            opacity: 1;
        }

        .breadcrumb span {
            color: white;
            margin: 0 10px;
            opacity: 0.6;
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }

            .form-container {
                margin: 10px;
                padding: 25px 20px;
                border-radius: 15px;
            }

            h2 {
                font-size: 1.8rem;
            }

            .btn {
                width: 100%;
                margin-right: 0;
                margin-bottom: 10px;
            }

            .btn-container {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
        }

        /* Loading animation pour le formulaire */
        .loading {
            pointer-events: none;
            opacity: 0.7;
        }

        .loading .btn-primary::after {
            content: '';
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-left: 10px;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body>
    <!-- Breadcrumb Navigation -->
    <div class="container">
        <div class="breadcrumb">
            <a href="stock.php">← Retour au stock</a>
            <span>/</span>
            <strong>Modifier le produit</strong>
        </div>
    </div>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="form-container">
                    <h2>Modifier un produit</h2>

                    <?php
                    // Affichage des messages de session (success/error)
                    if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($_SESSION['error_message']) ?>
                        </div>
                        <?php unset($_SESSION['error_message']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success">
                            <?= htmlspecialchars($_SESSION['success_message']) ?>
                        </div>
                        <?php unset($_SESSION['success_message']); ?>
                    <?php endif; ?>

                    <form action="edit_product.php?id=<?= htmlspecialchars($product_id) ?>" method="POST" id="editForm">
                        <input type="hidden" name="update_product" value="1">

                        <div class="mb-3">
                            <label for="product_name" class="form-label">Nom du produit</label>
                            <input type="text" name="product_name" id="product_name" class="form-control"
                                value="<?= htmlspecialchars($product['product_name']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="current_quantity" class="form-label">Quantité actuelle</label>
                            <input type="number" name="current_quantity" id="current_quantity" class="form-control"
                                value="<?= htmlspecialchars($product['current_quantity']) ?>" min="0" required>
                        </div>

                        <div class="mb-3">
                            <label for="unit_of_measure" class="form-label">Unité de mesure</label>
                            <input type="text" name="unit_of_measure" id="unit_of_measure" class="form-control"
                                value="<?= htmlspecialchars($product['unit_of_measure']) ?>" required>
                        </div>

                        <div class="btn-container">
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                Appliquer les modifications
                            </button>
                            <a href="stock.php" class="btn btn-secondary">Annuler</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Ajout d'effets interactifs et validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('editForm');
            const inputs = document.querySelectorAll('.form-control');
            const submitBtn = document.getElementById('submitBtn');

            // Validation en temps réel
            inputs.forEach(input => {
                // Marquer les champs pré-remplis comme valides
                if (input.value.trim() !== '') {
                    input.classList.add('valid');
                }

                input.addEventListener('input', function() {
                    if (this.value.trim() !== '') {
                        this.classList.add('valid');
                    } else {
                        this.classList.remove('valid');
                    }
                });

                // Animation au focus
                input.addEventListener('focus', function() {
                    this.parentNode.querySelector('.form-label').style.color = '#667eea';
                });

                input.addEventListener('blur', function() {
                    this.parentNode.querySelector('.form-label').style.color = '#2c3e50';
                });
            });

            // Animation de soumission
            form.addEventListener('submit', function(e) {
                submitBtn.textContent = 'Modification en cours...';
                form.classList.add('loading');
            });

            // Animation des boutons avec effet ripple
            const buttons = document.querySelectorAll('.btn');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (this.classList.contains('btn-secondary')) {
                        // Pas d'effet ripple pour le bouton annuler
                        return;
                    }

                    let ripple = document.createElement('span');
                    let rect = this.getBoundingClientRect();
                    let size = Math.max(rect.width, rect.height);
                    let x = e.clientX - rect.left - size / 2;
                    let y = e.clientY - rect.top - size / 2;

                    ripple.style.cssText = `
                        position: absolute;
                        border-radius: 50%;
                        background: rgba(255,255,255,0.6);
                        transform: scale(0);
                        animation: ripple 0.6s linear;
                        width: ${size}px;
                        height: ${size}px;
                        left: ${x}px;
                        top: ${y}px;
                        pointer-events: none;
                    `;

                    this.appendChild(ripple);

                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });

            // Confirmation avant annulation si des modifications ont été faites
            const cancelBtn = document.querySelector('.btn-secondary');
            let originalValues = {};

            // Stocker les valeurs originales
            inputs.forEach(input => {
                originalValues[input.name] = input.value;
            });

            cancelBtn.addEventListener('click', function(e) {
                let hasChanges = false;
                inputs.forEach(input => {
                    if (input.value !== originalValues[input.name]) {
                        hasChanges = true;
                    }
                });

                if (hasChanges) {
                    if (!confirm('Des modifications ont été apportées. Voulez-vous vraiment annuler ?')) {
                        e.preventDefault();
                    }
                }
            });
        });

        // Ajout de l'animation ripple CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>

</html>

<?php require_once '../../includes/footer.php'; ?>