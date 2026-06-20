<?php
$page_title = "Journal d'Activité";
require_once '../includes/header.php';

if (!has_any_role(['admin', 'proprio'])) {
    redirect('/login.php');
}

$current_page = 'activity_log';

require_once '../includes/sidebar.php';

// Récupération des logs depuis la base de données
$logs = $db->query("
    SELECT l.*, u.username 
    FROM activity_logs l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.timestamp DESC
")->fetchAll();
