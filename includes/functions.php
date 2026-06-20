<?php
// includes/functions.php


/**
 * Fonction pour rediriger l'utilisateur
 */
function redirect(string $url): void
{
    // Vérifier si les headers ont déjà été envoyés
    if (headers_sent()) {
        // Si les headers ont été envoyés, utiliser JavaScript
        echo "<script>window.location.href = '" . htmlspecialchars($url, ENT_QUOTES) . "';</script>";
        echo "<noscript><meta http-equiv='refresh' content='0;url=" . htmlspecialchars($url, ENT_QUOTES) . "'></noscript>";
    } else {
        // Redirection normale
        header("Location: " . $url);
    }
    exit;
}

/**
 * Vérifier si l'utilisateur est connecté
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Vérifier le rôle de l'utilisateur
 */
function has_role(string $role): bool
{
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Vérifier si l'utilisateur a un des rôles spécifiés
 */
/*function has_any_role(array $roles): bool
{
    if (!is_logged_in() || !isset($_SESSION['role'])) {
        return false;
    }

    return in_array($_SESSION['role'], $roles);
}*/

/**
 * Vérifier si l'utilisateur est administrateur
 */
function is_admin(): bool
{
    return has_any_role(['admin', 'proprio']);
}

/**
 * Vérifier si l'utilisateur est partenaire
 */
function is_partner(): bool
{
    return has_any_role(['fournisseur', 'utilisateur_simple']);
}

/**
 * Fonction pour sanitiser les entrées utilisateur
 */
function sanitize_input(string $data): string
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Fonction pour valider un email
 */
function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Fonction pour valider un mot de passe
 */
function validate_password(string $password): array
{
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une lettre majuscule.";
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une lettre minuscule.";
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins un chiffre.";
    }

    return $errors;
}

/**
 * Fonction pour afficher les messages de succès ou d'erreur stockés en session
 */
function display_session_messages(): void
{
    if (isset($_SESSION['success_message'])) {
        echo '<div class="alert alert-success">' . htmlspecialchars($_SESSION['success_message']) . '</div>';
        unset($_SESSION['success_message']); // Supprime le message après l'affichage
    }

    if (isset($_SESSION['error_message'])) {
        echo '<div class="alert alert-danger">' . htmlspecialchars($_SESSION['error_message']) . '</div>';
        unset($_SESSION['error_message']); // Supprime le message après l'affichage
    }
}

/**
 * Fonction pour définir un message de succès en session
 */
function set_success_message(string $message): void
{
    $_SESSION['success_message'] = $message;
}

/**
 * Fonction pour définir un message d'erreur en session
 */
function set_error_message(string $message): void
{
    $_SESSION['error_message'] = $message;
}

/**
 * Fonction pour formater un montant en FCFA
 */
function format_currency(float $amount): string
{
    return number_format($amount, 0, ',', ' ') . ' FCFA';
}

/**
 * Fonction pour formater une date
 */
function format_date(string $date, string $format = 'd/m/Y'): string
{
    $dateTime = DateTime::createFromFormat('Y-m-d', $date);
    if ($dateTime === false) {
        $dateTime = DateTime::createFromFormat('Y-m-d H:i:s', $date);
    }

    return $dateTime ? $dateTime->format($format) : $date;
}

/**
 * Fonction pour vérifier les permissions d'accès à une page
 */
function check_access_permission(array $allowed_roles = []): void
{
    if (!is_logged_in()) {
        set_error_message("Vous devez être connecté pour accéder à cette page.");
        redirect('login.php');
    }

    if (!empty($allowed_roles) && !has_any_role($allowed_roles)) {
        set_error_message("Accès refusé. Vous n'avez pas les droits nécessaires.");
        redirect('login.php');
    }
}

/**
 * Fonction pour déconnecter l'utilisateur
 */
function logout(): void
{
    // Détruire toutes les variables de session
    $_SESSION = [];

    // Si vous voulez détruire complètement la session, effacez également
    // le cookie de session. Note : cela détruira la session et pas
    // seulement les données de session !
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // Finalement, détruire la session.
    session_destroy();
}

/**
 * Obtenir les initiales de l'utilisateur
 */
function get_user_initials(): string
{
    $initials = '';
    if (isset($_SESSION['user_name']) && isset($_SESSION['user_firstname'])) {
        $name_parts = explode(' ', trim($_SESSION['user_name']));
        $firstname_parts = explode(' ', trim($_SESSION['user_firstname']));

        $first_initial = !empty($firstname_parts[0]) ? strtoupper(substr($firstname_parts[0], 0, 1)) : '';
        $last_initial = !empty($name_parts[0]) ? strtoupper(substr($name_parts[0], 0, 1)) : '';

        return $first_initial . $last_initial;
    }
    return 'UT'; // Valeur par défaut si les données ne sont pas disponibles
}

/**
 * Obtenir le rôle formaté de l'utilisateur
 */
function get_user_role(): string
{
    if (isset($_SESSION['role'])) {
        $role = $_SESSION['role'];

        // Mapper les rôles pour un affichage plus convivial
        $role_map = [
            'admin' => 'Administrateur',
            'proprio' => 'Propriétaire',
            'fournisseur' => 'Fournisseur',
            'utilisateur_simple' => 'Utilisateur',
        ];

        return $role_map[$role] ?? ucfirst($role); // Retourne le rôle mappé ou le rôle original capitalisé
    }
    return 'Utilisateur'; // Valeur par défaut
}

/**
 * Fonction pour générer un token CSRF
 */
function generate_csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Fonction pour vérifier le token CSRF
 */
function verify_csrf_token(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Fonction pour échapper les données pour l'affichage HTML
 */
function h(string $string): string
{
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Fonction pour logger les erreurs
 */
function log_error(string $message, array $context = []): void
{
    $logMessage = date('Y-m-d H:i:s') . " - " . $message;
    if (!empty($context)) {
        $logMessage .= " - Context: " . json_encode($context);
    }
    error_log($logMessage);
}
