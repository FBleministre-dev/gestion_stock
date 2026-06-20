<?php
// public/login.php

// Démarrer la session si ce n'est pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$page_title = "Connexion";

// Inclure les fichiers nécessaires
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirection si déjà connecté
/*if (is_logged_in()) {
    if (has_any_role(['admin', 'proprio'])) {
        redirect('dashboard_admin.php');
    } elseif (has_any_role(['fournisseur', 'utilisateur_simple'])) {
        redirect('dashboard_partner.php');
    }
}*/

// Inclure le header après les vérifications
require_once '../includes/header.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_or_email = sanitize_input($_POST['username_or_email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username_or_email) || empty($password)) {
        $error_message = "Veuillez entrer votre nom d'utilisateur/email et votre mot de passe.";
    } else {
        try {
            // Récupérer la connexion PDO
            $pdo = $GLOBALS['pdo'] ?? null;

            if (!$pdo) {
                throw new Exception("Connexion à la base de données non disponible.");
            }

            // Tenter de trouver l'utilisateur par nom d'utilisateur ou par email
            $stmt = $pdo->prepare("SELECT id, username, password, email, role FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username_or_email, $username_or_email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Connexion réussie, définir les variables de session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Message de succès
                $_SESSION['success_message'] = "Connexion réussie ! Bienvenue, " . htmlspecialchars($user['username']) . ".";

                // Redirection selon le rôle
                if (in_array($user['role'], ['admin'])) {
                    redirect('dashboard_admin.php');
                } elseif (in_array($user['role'], ['utilisateur_simple'])) {
                    redirect('dashboard_utilisateur_simple.php');
                } else {
                    // Rôle non reconnu, redirection par défaut
                    redirect('dashboard_admin.php');
                }
            } else {
                $error_message = "Nom d'utilisateur/Email ou mot de passe incorrect.";
            }
        } catch (PDOException $e) {
            error_log("Erreur PDO dans login.php: " . $e->getMessage());
            $error_message = "Erreur de base de données. Veuillez réessayer.";
        } catch (Exception $e) {
            error_log("Erreur dans login.php: " . $e->getMessage());
            $error_message = "Une erreur est survenue. Veuillez réessayer.";
        }
    }
}
?>

<style>
    body {
        background: linear-gradient(135deg, #00b894 0%, #0984e3 100%);
        min-height: 100vh;
        font-family: 'Segoe UI', Arial, sans-serif;
        margin: 0;
        padding: 0;
    }

    .auth-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 90vh;
    }

    .auth-card {
        display: flex;
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 8px 32px rgba(44, 62, 80, 0.18);
        overflow: hidden;
        max-width: 900px;
        width: 100%;
        margin: 2rem;
    }

    .auth-presentation-section {
        background: linear-gradient(135deg, #00b894 60%, #0984e3 100%);
        color: #fff;
        padding: 2.5rem 2rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        width: 45%;
        min-width: 260px;
    }

    .auth-presentation-section img {
        width: 90px;
        height: 90px;
        object-fit: contain;
        margin-bottom: 1.5rem;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.15);
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
    }

    .auth-presentation-section h2 {
        font-size: 2rem;
        margin-bottom: 1rem;
        font-weight: 700;
    }

    .auth-presentation-section p {
        font-size: 1.1rem;
        opacity: 0.95;
        text-align: center;
    }

    .auth-form-section {
        flex: 1;
        padding: 2.5rem 2rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .auth-form-section h2 {
        color: #00b894;
        margin-bottom: 1.5rem;
        font-size: 1.6rem;
        font-weight: 600;
        letter-spacing: 1px;
    }

    .form-group {
        margin-bottom: 1.2rem;
        position: relative;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.4rem;
        color: #222;
        font-weight: 500;
    }

    .form-group i {
        position: absolute;
        left: 10px;
        top: 38px;
        color: #00b894;
        font-size: 1rem;
        opacity: 0.8;
    }

    .form-group input {
        width: 100%;
        padding: 10px 10px 10px 34px;
        border: 1px solid #dfe6e9;
        border-radius: 6px;
        font-size: 1rem;
        background: #f8fafd;
        transition: border 0.2s;
        outline: none;
        box-sizing: border-box;
    }

    .form-group input:focus {
        border: 1.5px solid #00b894;
        background: #f1f8f6;
    }

    .form-submit-btn {
        width: 100%;
        background: linear-gradient(90deg, #00b894 60%, #0984e3 100%);
        color: #fff;
        border: none;
        border-radius: 6px;
        padding: 12px 0;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        margin-top: 0.5rem;
        transition: background 0.2s, box-shadow 0.2s;
        box-shadow: 0 2px 8px rgba(0, 184, 148, 0.08);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.7em;
    }

    .form-submit-btn:hover {
        background: linear-gradient(90deg, #0984e3 60%, #00b894 100%);
        box-shadow: 0 4px 16px rgba(9, 132, 227, 0.13);
    }

    .form-links {
        margin-top: 1.2rem;
        text-align: center;
        font-size: 1rem;
    }

    .form-links a {
        color: #0984e3;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s;
    }

    .form-links a:hover {
        color: #00b894;
        text-decoration: underline;
    }

    .alert {
        padding: 0.8rem 1rem;
        border-radius: 6px;
        margin-bottom: 1rem;
        font-size: 1rem;
    }

    .alert-danger {
        background: #fff0f0;
        color: #d63031;
        border: 1px solid #fab1a0;
    }

    .alert-success {
        background: #e8f5e9;
        color: #2e7d32;
        border: 1px solid #a5d6a7;
    }

    @media (max-width: 900px) {
        .auth-card {
            flex-direction: column;
            max-width: 98vw;
        }

        .auth-presentation-section,
        .auth-form-section {
            width: 100%;
            min-width: unset;
            padding: 2rem 1.2rem;
        }

        .auth-presentation-section {
            border-radius: 18px 18px 0 0;
        }

        .auth-form-section {
            border-radius: 0 0 18px 18px;
        }
    }
</style>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-presentation-section">
            <img src="assets/images/login.jpg" alt="Connexion GStock" onerror="this.style.display='none'">
            <h2>Accédez à votre compte GStock</h2>
            <p>Connectez-vous pour gérer vos opérations et accéder à toutes les fonctionnalités.</p>
        </div>

        <div class="auth-form-section">
            <h2>Connexion</h2>

            <?php
            // Afficher les messages d'erreur
            if (!empty($error_message)) {
                echo '<div class="alert alert-danger">' . htmlspecialchars($error_message) . '</div>';
            }

            // Afficher les messages de session (succès/erreur)
            display_session_messages();
            ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label for="username_or_email">Nom d'utilisateur ou Email</label>
                    <i class="fas fa-user-circle"></i>
                    <input type="text" id="username_or_email" name="username_or_email"
                        value="<?php echo htmlspecialchars($_POST['username_or_email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <i class="fas fa-key"></i>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="form-submit-btn">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>
            <div class="form-links">
                Vous n'avez pas de compte ? <a href="register.php">Inscrivez-vous ici</a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>