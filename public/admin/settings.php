<?php
$page_title = "Paramètres du Système";
require_once '../includes/header.php';

if (!has_role('admin')) {
    redirect('/login.php');
}

$current_page = 'settings';

require_once '../includes/sidebar.php';

// Récupération des paramètres actuels
$settings = $db->query("SELECT * FROM system_settings")->fetchAll(PDO::FETCH_KEY_PAIR);
?>

<div class="main-content">
    <h1><i class="fas fa-cog"></i> Paramètres du Système</h1>
    <?php display_session_messages(); ?>

    <form action="settings_save.php" method="post" class="settings-form">
        <div class="form-group">
            <label>Nom de l'entreprise</label>
            <input type="text" name="company_name" value="<?= htmlspecialchars($settings['company_name'] ?? '') ?>"
                required>
        </div>

        <div class="form-group">
            <label>Email de contact</label>
            <input type="email" name="contact_email" value="<?= htmlspecialchars($settings['contact_email'] ?? '') ?>"
                required>
        </div>

        <div class="form-group">
            <label>Devise</label>
            <select name="currency">
                <option value="FCFA" <?= ($settings['currency'] ?? '') == 'FCFA' ? 'selected' : '' ?>>FCFA</option>
                <option value="EUR" <?= ($settings['currency'] ?? '') == 'EUR' ? 'selected' : '' ?>>EUR</option>
                <option value="USD" <?= ($settings['currency'] ?? '') == 'USD' ? 'selected' : '' ?>>USD</option>
            </select>
        </div>

        <div class="form-group">
            <label>Fuseau horaire</label>
            <select name="timezone">
                <?php
                $timezones = DateTimeZone::listIdentifiers();
                foreach ($timezones as $tz) {
                    $selected = ($settings['timezone'] ?? '') == $tz ? 'selected' : '';
                    echo "<option value=\"$tz\" $selected>$tz</option>";
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label>Maintenance Mode</label>
            <select name="maintenance_mode">
                <option value="0" <?= ($settings['maintenance_mode'] ?? '0') == '0' ? 'selected' : '' ?>>Désactivé
                </option>
                <option value="1" <?= ($settings['maintenance_mode'] ?? '0') == '1' ? 'selected' : '' ?>>Activé</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>