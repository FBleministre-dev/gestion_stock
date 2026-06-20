<?php
// public/forgot_password.php
$page_title = "Mot de passe oublié";
require_once '../includes/header.php';
require_once '../includes/db.php';

// Redirection si déjà connecté
if (is_logged_in()) {
    if (has_role('admin')) {
        redirect(BASE_URL . '/dashboard_admin.php');
    } else {
        redirect(BASE_URL . '/dashboard_fournisseur.php'); // Ou le dashboard approprié
    }
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Veuillez entrer une adresse email valide.";
    } else {
        try {
            /** @var PDO $conn */
            // Vérifier si l'email existe dans la base de données
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $user_id = $user['id'];
                // Générer un jeton unique
                $token = bin2hex(random_bytes(32)); // Jeton de 64 caractères hexadécimaux
                $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour')); // Jeton valide pendant 1 heure

                // Supprimer les anciens jetons pour cet utilisateur (facultatif mais bonne pratique)
                $stmt_delete_old = $conn->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?");
                $stmt_delete_old->execute([$user_id]);

                // Enregistrer le jeton dans la base de données
                $stmt_insert = $conn->prepare("INSERT INTO password_reset_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
                $stmt_insert->execute([$user_id, $token, $expires_at]);

                // Construire le lien de réinitialisation
                $reset_link = BASE_URL . '/reset_password.php?token=' . $token;

                // --- SIMULATION D'ENVOI D'EMAIL ---
                // En production, vous utiliseriez une vraie fonction d'envoi d'email ici (ex: PHPMailer, Mailgun, SendGrid)
                // Pour le développement, nous allons juste afficher le lien.
                $success_message = "Si votre adresse email est dans notre système, un lien de réinitialisation de mot de passe vous a été envoyé. ";
                $success_message .= "Pour le développement, le lien est : <br><a href='" . htmlspecialchars($reset_link) . "'>" . htmlspecialchars($reset_link) . "</a>";
                // --- FIN SIMULATION ---

            } else {
                // Pour des raisons de sécurité, ne pas indiquer si l'email n'existe pas.
                // Le message reste générique pour éviter l'énumération des utilisateurs.
                $success_message = "Si votre adresse email est dans notre système, un lien de réinitialisation de mot de passe vous a été envoyé.";
            }
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la tentative de réinitialisation. Veuillez réessayer plus tard.";
            // En production, loguer $e->getMessage()
        }
    }
}
?>

<div class="auth-container">
    <div class="auth-card">
        <div class="auth-presentation-section" style="background: linear-gradient(135deg, #0984e3 60%, #74b9ff 100%);">
            <img src="<?php echo BASE_URL; ?>/assets/images/logo.png" alt="Logo">
            <h2>Réinitialiser le Mot de Passe</h2>
            <p>Veuillez entrer votre adresse email pour recevoir un lien de réinitialisation.</p>
        </div>

        <div class="auth-form-section">
            <h2>Mot de passe oublié ?</h2>
            <?php
            if ($error_message) {
                echo '<div class="alert alert-danger">' . $error_message . '</div>';
            }
            if ($success_message) {
                echo '<div class="alert alert-success">' . $success_message . '</div>';
            }
            ?>
            <form action="" method="POST">
                <div class="form-group">
                    <label for="email">Adresse Email</label>
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
                <button type="submit" class="form-submit-btn">
                    <i class="fas fa-paper-plane"></i> Envoyer le lien
                </button>
            </form>
            <div class="form-links">
                <a href="login.php">Retour à la connexion</a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>