<?php
// public/register.php
$page_title = "S'inscrire";
require_once '../includes/header.php';
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Redirection si déjà connecté
if (is_logged_in()) {
    if (has_role('admin') || has_role('proprio')) {
        redirect('/dashboard_admin.php');
    } elseif (has_role('fournisseur') || has_role('utilisateur_simple')) {
        redirect('/dashboard_partner.php');
    }
}

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = sanitize_input($_POST['role'] ?? '');

    // Validation des entrées
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password) || empty($role)) {
        $error_message = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Format d'email invalide.";
    } elseif ($password !== $confirm_password) {
        $error_message = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($password) < 6) {
        $error_message = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif (!in_array($role, ['admin', 'proprio', 'fournisseur', 'utilisateur_simple'])) { // Added new roles
        $error_message = "Rôle invalide.";
    } else {
        // Hacher le mot de passe
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            // Vérifier si l'utilisateur ou l'email existe déjà
            $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetchColumn() > 0) {
                $error_message = "Ce nom d'utilisateur ou cet email est déjà pris.";
            } else {
                // Insérer l'utilisateur dans la base de données
                $stmt = $conn->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$username, $hashed_password, $email, $role])) {
                    // If it's a partner, create an entry in the partners table (assuming 'fournisseur' and 'utilisateur_simple' are types of partners)
                    if ($role === 'fournisseur' || $role === 'utilisateur_simple') {
                        $new_user_id = $conn->lastInsertId();
                        // For simplicity, using username as partner name. More detailed partner info can be added later.
                        $stmt_partner = $conn->prepare("INSERT INTO partners (user_id, name) VALUES (?, ?)");
                        $stmt_partner->execute([$new_user_id, $username]);
                    }

                    // Notification via session and immediate redirection
                    $_SESSION['success_message'] = "Compte créé avec succès ! Vous pouvez maintenant vous connecter.";
                    header('Location: ' . '/login.php');
                    exit;
                } else {
                    $error_message = "Erreur lors de la création du compte. Veuillez réessayer.";
                }
            }
        } catch (PDOException $e) {
            // Gérer les erreurs de base de données
            $error_message = "Erreur de base de données : " . $e->getMessage();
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

    .form-group input,
    .form-group select {
        width: 100%;
        padding: 10px 10px 10px 34px;
        border: 1px solid #dfe6e9;
        border-radius: 6px;
        font-size: 1rem;
        background: #f8fafd;
        transition: border 0.2s;
        outline: none;
    }

    .form-group input:focus,
    .form-group select:focus {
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

    .alert-success {
        background: #eafaf1;
        color: #27ae60;
        border: 1px solid #b2f2d7;
    }

    .alert-danger {
        background: #fff0f0;
        color: #d63031;
        border: 1px solid #fab1a0;
    }

    .img-center {
        display: block;
        margin-left: auto;
        margin-right: auto;
        max-width: 350px;
        width: 100%;
        height: auto;
        border-radius: 10px;
        box-shadow: 0 4px 16px rgba(40, 167, 69, 0.12);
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
            <img src="assets/images/register.png" alt="Description Image">
            <h2>Bienvenue sur <?php echo SITE_NAME; ?> !</h2>
            <p>Gérez vos transactions, suivez vos partenaires et gardez un œil sur vos stocks et dépenses, le
                tout en un seul endroit.</p>
        </div>

        <div class="auth-form-section">
            <h2>Inscription</h2>
            <?php
            if ($success_message) {
                echo '<div class="alert alert-success">' . $success_message . '</div>';
            }
            if ($error_message) {
                echo '<div class="alert alert-danger">' . $error_message . '</div>';
            }
            ?>
            <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">

                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <i class="fas fa-user"></i>
                    <input type="text" id="username" name="username"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe</label>
                    <i class="fas fa-lock"></i>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                <div class="form-group">
                    <label for="role">Type de compte</label>
                    <i class="fas fa-users"></i>
                    <select id="role" name="role" required>
                        <option value="">Sélectionner un rôle</option>
                        <option value="admin"
                            <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : ''; ?>>
                            Administrateur</option>
                        <option value="proprio"
                            <?php echo (isset($_POST['role']) && $_POST['role'] === 'proprio') ? 'selected' : ''; ?>>
                            Propriétaire</option>
                        <option value="fournisseur"
                            <?php echo (isset($_POST['role']) && $_POST['role'] === 'fournisseur') ? 'selected' : ''; ?>>
                            Fournisseur</option>
                        <option value="utilisateur_simple"
                            <?php echo (isset($_POST['role']) && $_POST['role'] === 'utilisateur_simple') ? 'selected' : ''; ?>>
                            Utilisateur Simple</option>
                    </select>
                </div>
                <button type="submit" class="form-submit-btn"><i class="fas fa-user-plus"></i> S'inscrire</button>
            </form>
            <div class="form-links">
                Vous avez déjà un compte ? <a href="login.php">Connectez-vous ici</a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>