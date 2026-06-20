<?php
// public/reports.php

// Inclusion de l'en-tête, de la barre latérale et de la connexion à la base de données
$page_title = "Rapports Téléchargeables";
require_once '../../includes/header.php';
require_once '../../includes/db.php';

/**
 * Fonction pour générer un rapport Excel et l'envoyer au navigateur.
 *
 * @param array $data Tableau d'objets ou de tableaux de données.
 * @param string $filename Nom du fichier à télécharger.
 * @param string $title Titre du rapport.
 * @param array $headers En-têtes personnalisés pour les colonnes.
 * @return void
 */
function download_excel_report(array $data, string $filename, string $title, array $headers = [])
{
    if (empty($data)) {
        $_SESSION['error_message'] = "Aucune donnée à exporter pour ce rapport.";
        header('Location: reports.php');
        exit();
    }

    /* Définition des en-têtes HTTP pour le téléchargement du fichier Excel
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');*/

    // Début du contenu HTML pour Excel
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"
    xmlns="http://www.w3.org/TR/REC-html40">';
    echo '

<head>';
    echo '
    <meta charset="utf-8">';
    echo '<style>
    ';
    echo 'table { border-collapse: collapse; width: 100%; }';
    echo 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }';
    echo 'th { background-color: #4CAF50; color: white; font-weight: bold; }';
    echo '.header { background-color: #f2f2f2; text-align: center; font-size: 18px; font-weight: bold; padding: 15px; }';
    echo '.info { background-color: #e7f3ff; padding: 10px; margin: 10px 0; }';
    echo '.number { text-align: right; }';
    echo '
    </style>';
    echo '
</head>';
    echo '

<body>';

    // En-tête du rapport
    echo '<div class="header">' . htmlspecialchars($title) . '</div>';
    echo '<div class="info">';
    echo '<p><strong>Date de génération:</strong> ' . date('d/m/Y à H:i:s') . '</p>';
    echo '<p><strong>Nombre d\'enregistrements:</strong> ' . count($data) . '</p>';
    echo '</div>';

    // Tableau des données
    echo '<table>';
    echo '<thead>
            <tr>';

    // Utiliser les en-têtes personnalisés ou les clés du premier élément
    $column_keys = array_keys((array) $data[0]);
    $display_headers = !empty($headers) ? $headers : $column_keys;

    foreach ($display_headers as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>
        </thead>';

    // Corps du tableau
    echo '<tbody>';
    foreach ($data as $row) {
        echo '<tr>';
        $row_array = (array) $row;
        foreach ($column_keys as $key) {
            $value = $row_array[$key] ?? '';
            // Formatage spécial pour les nombres
            if (is_numeric($value) && strpos($key, 'price') !== false || strpos($key, 'amount') !== false) {
                echo '<td class="number">' . number_format($value, 0, ',', ' ') . ' FCFA</td>';
            } elseif (is_numeric($value) && strpos($key, 'quantity') !== false) {
                echo '<td class="number">' . number_format($value, 3) . ' kg</td>';
            } else {
                echo '<td>' . htmlspecialchars($value) . '</td>';
            }
        }
        echo '</tr>';
    }
    echo '</tbody>';
    echo '</table>';

    echo '</body>

</html>';
    exit();
}

/**
 * Fonction pour générer un rapport PDF et l'envoyer au navigateur.
 *
 * @param array $data Tableau d'objets ou de tableaux de données.
 * @param string $filename Nom du fichier à télécharger.
 * @param string $title Titre du rapport.
 * @param array $headers En-têtes personnalisés pour les colonnes.
 * @return void
 */
function download_pdf_report(array $data, string $filename, string $title, array $headers = [])
{
    if (empty($data)) {
        $_SESSION['error_message'] = "Aucune donnée à exporter pour ce rapport.";
        header('Location: reports.php');
        exit();
    }

    // Définition des en-têtes HTTP pour le téléchargement du fichier PDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '.pdf"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Génération du contenu HTML pour conversion PDF
    $html = '
<!DOCTYPE html>';
    $html .= '<html>';
    $html .= '

<head>';
    $html .= '
    <meta charset="UTF-8">';
    $html .= '<style>
    ';
    $html .= 'body { font-family: Arial, sans-serif; margin: 20px; }';
    $html .= 'table { border-collapse: collapse; width: 100%; margin-top: 20px; }';
    $html .= 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; font-size: 12px; }';
    $html .= 'th { background-color: #4CAF50; color: white; font-weight: bold; }';
    $html .= '.header { text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 20px; color: #333; }';
    $html .= '.info { background-color: #f9f9f9; padding: 15px; margin: 15px 0; border-left: 4px solid #4CAF50; }';
    $html .= '.number { text-align: right; }';
    $html .= '.page-break { page-break-before: always; }';
    $html .= '
    </style>';
    $html .= '
</head>';
    $html .= '

<body>';

    // En-tête du rapport
    $html .= '<div class="header">' . htmlspecialchars($title) . '</div>';
    $html .= '<div class="info">';
    $html .= '<p><strong>Date de génération:</strong> ' . date('d/m/Y à H:i:s') . '</p>';
    $html .= '<p><strong>Nombre d\'enregistrements:</strong> ' . count($data) . '</p>';
    $html .= '</div>';

    // Tableau des données
    $html .= '<table>';
    $html .= '<thead>
            <tr>';

    // Utiliser les en-têtes personnalisés ou les clés du premier élément
    $column_keys = array_keys((array) $data[0]);
    $display_headers = !empty($headers) ? $headers : $column_keys;

    foreach ($display_headers as $header) {
        $html .= '<th>' . htmlspecialchars($header) . '</th>';
    }
    $html .= '</tr>
        </thead>';

    // Corps du tableau
    $html .= '<tbody>';
    foreach ($data as $row) {
        $html .= '<tr>';
        $row_array = (array) $row;
        foreach ($column_keys as $key) {
            $value = $row_array[$key] ?? '';
            // Formatage spécial pour les nombres
            if (is_numeric($value) && (strpos($key, 'price') !== false || strpos($key, 'amount') !== false)) {
                $html .= '<td class="number">' . number_format($value, 0, ',', ' ') . ' FCFA</td>';
            } elseif (is_numeric($value) && strpos($key, 'quantity') !== false) {
                $html .= '<td class="number">' . number_format($value, 3) . ' kg</td>';
            } else {
                $html .= '<td>' . htmlspecialchars($value) . '</td>';
            }
        }
        $html .= '</tr>';
    }
    $html .= '</tbody>';
    $html .= '</table>';

    $html .= '</body>

</html>';

    // Pour une vraie conversion PDF, vous devriez utiliser une bibliothèque comme TCPDF ou DomPDF
    // Ici, nous simulons avec du HTML qui peut être converti par le navigateur
    echo $html;
    exit();
}

// Traitement de la requête POST pour la génération de rapport
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_type']) && isset($_POST['format'])) {
    $report_type = $_POST['report_type'];
    $format = $_POST['format'];
    $data = [];
    $title = '';
    $headers = [];

    try {
        switch ($report_type) {
            case 'transactions':
                $title = 'Rapport des Transactions';
                $headers = [
                    'ID',
                    'Partenaire',
                    'Date Transaction',
                    'Site',
                    'Quantité (kg)',
                    'Prix Unitaire',
                    'Prix Total',
                    'Montant Reçu',
                    'Montant Restant',
                    'Type Transaction'
                ];

                // Requête pour récupérer toutes les transactions
                $stmt = $pdo->query("
SELECT
t.id,
COALESCE(p.name, 'Partenaire supprimé') AS partner_name,
t.transaction_date,
t.site,
t.quantity_kg,
t.unit_price,
t.total_price,
t.amount_received,
t.remaining_amount,
CASE
WHEN t.transaction_type = 'purchase' THEN 'Achat'
WHEN t.transaction_type = 'sale' THEN 'Vente'
ELSE 'Autre'
END as transaction_type
FROM transactions t
LEFT JOIN partners p ON t.partner_id = p.id
ORDER BY t.transaction_date DESC, t.id DESC
");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;

            case 'expenses':
                $title = 'Rapport des Dépenses';
                $headers = [
                    'ID',
                    'Date Dépense',
                    'Site Chargement',
                    'Site Déchargement',
                    'Tonnage',
                    'Coût Manutention',
                    'Prix par Tonne',
                    'Prix Total'
                ];

                // Requête pour récupérer toutes les dépenses
                $stmt = $pdo->query("
SELECT
id,
expense_date,
loading_site,
unloading_site,
tonnage,
handling_cost,
price_per_ton,
total_price
FROM expenses
ORDER BY expense_date DESC, id DESC
");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;

            case 'received_amounts':
                $title = 'Rapport des Montants Reçus';
                $headers = [
                    'ID',
                    'Date',
                    'Description',
                    'Montant (FCFA)',
                    'Source'
                ];

                // Requête pour récupérer les montants reçus
                $stmt = $pdo->query("
SELECT
id,
date,
description,
amount_fcfa,
source
FROM received_amounts
ORDER BY date DESC, id DESC
");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;

            case 'partners':
                $title = 'Rapport des Partenaires';
                $headers = [
                    'ID',
                    'Nom',
                    'Email',
                    'Téléphone',
                    'Adresse',
                    'Date Création'
                ];

                // Requête pour récupérer tous les partenaires
                $stmt = $pdo->query("
SELECT
id,
name,
email,
phone,
address,
created_at
FROM partners
ORDER BY name ASC
");
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;

            case 'summary':
                $title = 'Rapport de Synthèse';
                $headers = [
                    'Indicateur',
                    'Valeur',
                    'Unité'
                ];

                // Requête pour les statistiques de synthèse
                $summary_data = [];

                // Total transactions
                $stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) as total FROM transactions");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $summary_data[] = ['Indicateur' => 'Total Transactions', 'Valeur' => $result['total'], 'Unité' => 'FCFA'];

                // Total dépenses
                $stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) as total FROM expenses");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $summary_data[] = ['Indicateur' => 'Total Dépenses', 'Valeur' => $result['total'], 'Unité' => 'FCFA'];

                // Montants reçus transactions
                $stmt = $pdo->query("SELECT COALESCE(SUM(amount_received), 0) as total FROM transactions");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $summary_data[] = ['Indicateur' => 'Montants Reçus (Transactions)', 'Valeur' => $result['total'], 'Unité' => 'FCFA'];

                // Montants restants
                $stmt = $pdo->query("SELECT COALESCE(SUM(remaining_amount), 0) as total FROM transactions");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $summary_data[] = ['Indicateur' => 'Montants Restants', 'Valeur' => $result['total'], 'Unité' => 'FCFA'];

                // Nombre de partenaires
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM partners");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $summary_data[] = ['Indicateur' => 'Nombre de Partenaires', 'Valeur' => $result['total'], 'Unité' => 'partenaires'];

                // Transactions en attente
                $stmt = $pdo->query("SELECT COUNT(*) as total FROM transactions WHERE remaining_amount > 0");
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                $summary_data[] = ['Indicateur' => 'Transactions en Attente', 'Valeur' => $result['total'], 'Unité' => 'transactions'];

                $data = $summary_data;
                break;

            default:
                $_SESSION['error_message'] = "Type de rapport non valide.";
                header('Location: reports.php');
                exit();
                break;
        }

        // Génération du fichier selon le format choisi
        $filename = strtolower(str_replace(' ', '_', $title)) . '_' . date('Y-m-d_H-i-s');

        if ($format === 'excel') {
            download_excel_report($data, $filename, $title, $headers);
        } elseif ($format === 'pdf') {
            download_pdf_report($data, $filename, $title, $headers);
        } else {
            $_SESSION['error_message'] = "Format de rapport non valide.";
            header('Location: reports.php');
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Erreur lors de la génération du rapport : " . $e->getMessage();
        header('Location: reports.php');
        exit();
    }
}

// Affichage des messages de session
if (isset($_SESSION['success_message'])) {
    echo '<div class="alert alert-success">' . $_SESSION['success_message'] . '</div>';
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    echo '<div class="alert alert-danger">' . $_SESSION['error_message'] . '</div>';
    unset($_SESSION['error_message']);
}
?>

<div class="content-container">
    <h1><i class="fas fa-file-download"></i> Rapports Téléchargeables</h1>

    <p class="description">
        Générez et téléchargez des rapports détaillés de votre activité au format Excel ou PDF.
        Tous les rapports incluent des en-têtes professionnels et sont formatés pour une lecture optimale.
    </p>

    <div class="cards-container">
        <!-- Carte Rapports de Base -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-bar"></i> Rapports de Base</h3>
            </div>
            <div class="card-body">
                <form action="reports.php" method="POST" class="report-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="report_type"><i class="fas fa-list-ul"></i> Type de Rapport</label>
                            <select class="form-control" id="report_type" name="report_type" required>
                                <option value="">-- Sélectionnez un rapport --</option>
                                <option value="transactions">📊 Transactions Complètes</option>
                                <option value="expenses">💰 Dépenses Détaillées</option>
                                <option value="received_amounts">💳 Montants Reçus</option>
                                <option value="partners">🤝 Liste des Partenaires</option>
                                <option value="summary">📈 Synthèse Générale</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="format"><i class="fas fa-file-export"></i> Format de Téléchargement</label>
                            <select class="form-control" id="format" name="format" required>
                                <option value="">-- Choisir le format --</option>
                                <option value="excel">📊 Excel (.xls)</option>
                                <option value="pdf">📄 PDF (.pdf)</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-download">
                        <i class="fas fa-download"></i> Générer et Télécharger
                    </button>
                </form>
            </div>
        </div>

        <!-- Carte Informations -->
        <div class="card info-card">
            <div class="card-header">
                <h3><i class="fas fa-info-circle"></i> Informations sur les Rapports</h3>
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <div class="info-item">
                        <i class="fas fa-table"></i>
                        <div>
                            <h4>Format Tableau</h4>
                            <p>Tous les rapports sont formatés en tableaux avec en-têtes clairs</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-calendar"></i>
                        <div>
                            <h4>Données Actuelles</h4>
                            <p>Les rapports incluent toutes les données jusqu'à la date de génération</p>
                        </div>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-shield-alt"></i>
                        <div>
                            <h4>Données Sécurisées</h4>
                            <p>Vos données sont protégées et ne sont jamais stockées lors du téléchargement</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section aperçu des rapports disponibles -->
    <div class="preview-section">
        <h2><i class="fas fa-eye"></i> Aperçu des Rapports Disponibles</h2>
        <div class="preview-grid">
            <div class="preview-item">
                <h4>Transactions Complètes</h4>
                <p>ID, Partenaire, Date, Site, Quantité, Prix, Montants reçus et restants</p>
                <span class="badge">Données Financières</span>
            </div>
            <div class="preview-item">
                <h4>Dépenses Détaillées</h4>
                <p>Date, Sites de chargement/déchargement, Tonnage, Coûts de manutention</p>
                <span class="badge">Coûts Opérationnels</span>
            </div>
            <div class="preview-item">
                <h4>Montants Reçus</h4>
                <p>Historique de tous les montants reçus avec sources et descriptions</p>
                <span class="badge">Recettes</span>
            </div>
            <div class="preview-item">
                <h4>Liste des Partenaires</h4>
                <p>Informations complètes de tous vos partenaires commerciaux</p>
                <span class="badge">Contacts</span>
            </div>
            <div class="preview-item">
                <h4>Synthèse Générale</h4>
                <p>Indicateurs clés de performance et statistiques globales</p>
                <span class="badge">Dashboard</span>
            </div>
        </div>
    </div>
</div>

<style>
    :root {
        --primary-color: #3498db;
        --secondary-color: #2ecc71;
        --danger-color: #e74c3c;
        --warning-color: #f39c12;
        --info-color: #17a2b8;
        --dark-color: #34495e;
        --light-color: #ecf0f1;
        --white-color: #ffffff;
        --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        --border-radius: 8px;
        --transition: all 0.3s ease;
    }

    .content-container {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 2rem;
        background-color: var(--light-color);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
    }

    .content-container h1 {
        color: var(--dark-color);
        border-bottom: 3px solid var(--primary-color);
        padding-bottom: 1rem;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .description {
        color: #666;
        font-size: 1.1rem;
        margin-bottom: 2rem;
        line-height: 1.6;
    }

    .cards-container {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 2rem;
        margin-bottom: 3rem;
    }

    .card {
        background-color: var(--white-color);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        overflow: hidden;
        transition: var(--transition);
    }

    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
    }

    .card-header {
        background: linear-gradient(135deg, var(--primary-color), #2980b9);
        color: white;
        padding: 1.5rem;
        font-weight: 600;
    }

    .card-header h3 {
        margin: 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-body {
        padding: 2rem;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    .form-group label {
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--dark-color);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .form-control {
        padding: 1rem;
        border: 2px solid #ddd;
        border-radius: var(--border-radius);
        font-size: 1rem;
        transition: var(--transition);
        background-color: white;
    }

    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        outline: none;
    }

    .btn {
        padding: 1rem 2rem;
        border: none;
        border-radius: var(--border-radius);
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary-color), #2980b9);
        color: white;
    }

    .btn-primary:hover {
        background: linear-gradient(135deg, #2980b9, #1e5799);
        transform: translateY(-2px);
    }

    .btn-download {
        width: 100%;
        justify-content: center;
        font-size: 1.1rem;
        padding: 1.2rem;
    }

    .info-card .card-header {
        background: linear-gradient(135deg, var(--info-color), #138496);
    }

    .info-grid {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .info-item {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
    }

    .info-item i {
        color: var(--info-color);
        font-size: 1.5rem;
        margin-top: 0.2rem;
    }

    .info-item h4 {
        margin: 0 0 0.5rem;
        color: var(--dark-color);
    }

    .info-item p {
        margin: 0;
        color: #666;
        line-height: 1.5;
    }

    .preview-section {
        background-color: var(--white-color);
        padding: 2rem;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
    }

    .preview-section h2 {
        color: var(--dark-color);
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .preview-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
    }

    .preview-item {
        padding: 1.5rem;
        border: 2px solid var(--light-color);
        border-radius: var(--border-radius);
        transition: var(--transition);
        position: relative;
    }

    .preview-item:hover {
        border-color: var(--primary-color);
        background-color: rgba(52, 152, 219, 0.05);
    }

    .preview-item h4 {
        margin: 0 0 1rem;
        color: var(--dark-color);
    }

    .preview-item p {
        margin: 0 0 1rem;
        color: #666;
        line-height: 1.5;
    }

    .badge {
        display: inline-block;
        padding: 0.5rem 1rem;
        background-color: var(--primary-color);
        color: white;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .alert {
        padding: 1rem 1.5rem;
        border-radius: var(--border-radius);
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .alert-success {
        background-color: rgba(46, 204, 113, 0.1);
        color: var(--secondary-color);
        border-left: 4px solid var(--secondary-color);
    }

    .alert-danger {
        background-color: rgba(231, 76, 60, 0.1);
        color: var(--danger-color);
        border-left: 4px solid var(--danger-color);
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .content-container {
            margin: 1rem;
            padding: 1rem;
        }

        .cards-container {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .form-row {
            grid-template-columns: 1fr;
            gap: 1rem;
        }

        .preview-grid {
            grid-template-columns: 1fr;
        }

        .info-grid {
            gap: 1rem;
        }

        .info-item {
            flex-direction: column;
            text-align: center;
        }

        .btn-download {
            padding: 1rem;
            font-size: 1rem;
        }
    }

    @media (max-width: 480px) {
        .content-container {
            padding: 0.5rem;
        }

        .card-body {
            padding: 1rem;
        }

        .preview-section {
            padding: 1rem;
        }
    }

    /* Animation pour le bouton de téléchargement */
    .btn-download:hover {
        animation: pulse 1s infinite;
    }

    @keyframes pulse {
        0% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.05);
        }

        100% {
            transform: scale(1);
        }
    }

    /* Styles pour les options du select */
    .form-control option {
        padding: 10px;
    }

    /* Effet loading pour le formulaire */
    .report-form.loading {
        opacity: 0.7;
        pointer-events: none;
    }

    .report-form.loading::after {
        content: "";
        position: absolute;
        top: 50%;
        left: 50%;
        width: 32px;
        height: 32px;
        border: 3px solid #f3f3f3;
        border-top: 3px solid var(--primary-color);
        border-radius: 50%;
        animation: spin 1s linear infinite;
        transform: translate(-50%, -50%);
    }

    @keyframes spin {
        0% {
            transform: translate(-50%, -50%) rotate(0deg);
        }

        100% {
            transform: translate(-50%, -50%) rotate(360deg);
        }
    }

    /* Styles pour les icônes dans les options */
    .form-control {
        background-image: url("data:image/svg+xml;charset=US-ASCII,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 4 5'><path fill='%23666' d='M2 0L0 2h4zm0 5L0 3h4z'/></svg>");
        background-repeat: no-repeat;
        background-position: right 12px center;
        background-size: 12px;
        padding-right: 40px;
    }

    /* Amélioration visuelle des cartes */
    .card {
        border: 1px solid rgba(0, 0, 0, 0.125);
    }

    .card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        border-radius: var(--border-radius) var(--border-radius) 0 0;
    }

    /* Style pour les tooltips */
    .tooltip {
        position: relative;
        display: inline-block;
        cursor: help;
    }

    .tooltip .tooltiptext {
        visibility: hidden;
        width: 200px;
        background-color: var(--dark-color);
        color: white;
        text-align: center;
        border-radius: 6px;
        padding: 8px;
        position: absolute;
        z-index: 1;
        bottom: 125%;
        left: 50%;
        margin-left: -100px;
        opacity: 0;
        transition: opacity 0.3s;
        font-size: 0.85rem;
    }

    .tooltip:hover .tooltiptext {
        visibility: visible;
        opacity: 1;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('.report-form');
        const reportTypeSelect = document.getElementById('report_type');
        const formatSelect = document.getElementById('format');
        const submitButton = document.querySelector('.btn-download');

        // Gestion de la soumission du formulaire
        form.addEventListener('submit', function(e) {
            // Validation
            if (!reportTypeSelect.value || !formatSelect.value) {
                e.preventDefault();
                alert('Veuillez sélectionner un type de rapport et un format.');
                return;
            }

            // Effet de chargement
            form.classList.add('loading');
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Génération en cours...';
            submitButton.disabled = true;

            // Simulation du temps de génération (en réalité, le fichier sera téléchargé)
            setTimeout(function() {
                form.classList.remove('loading');
                submitButton.innerHTML = '<i class="fas fa-download"></i> Générer et Télécharger';
                submitButton.disabled = false;
            }, 3000);
        });

        // Mise à jour dynamique des descriptions
        const descriptions = {
            'transactions': 'Rapport complet de toutes vos transactions avec détails financiers.',
            'expenses': 'Historique détaillé de toutes vos dépenses opérationnelles.',
            'received_amounts': 'Liste de tous les montants reçus avec sources.',
            'partners': 'Annuaire complet de vos partenaires commerciaux.',
            'summary': 'Vue d\'ensemble avec indicateurs clés de performance.'
        };

        reportTypeSelect.addEventListener('change', function() {
            const selectedValue = this.value;
            const description = descriptions[selectedValue];

            // Trouver ou créer l'élément de description
            let descElement = document.querySelector('.report-description');
            if (!descElement) {
                descElement = document.createElement('div');
                descElement.className = 'report-description';
                descElement.style.cssText =
                    'margin-top: 10px; padding: 10px; background-color: #f8f9fa; border-radius: 4px; font-size: 0.9rem; color: #666;';
                this.parentNode.appendChild(descElement);
            }

            if (description) {
                descElement.textContent = description;
                descElement.style.display = 'block';
            } else {
                descElement.style.display = 'none';
            }
        });

        // Animation des cartes au scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.animation = 'slideInUp 0.6s ease forwards';
                }
            });
        }, observerOptions);

        // Observer toutes les cartes et éléments d'aperçu
        document.querySelectorAll('.card, .preview-item').forEach(el => {
            observer.observe(el);
        });

        // Ajout des animations CSS
        const style = document.createElement('style');
        style.textContent = `
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .card, .preview-item {
            opacity: 0;
        }
    `;
        document.head.appendChild(style);
    });

    // Fonction pour afficher des notifications
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type}`;
        notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-circle' : 'info-circle'}"></i>
        ${message}
    `;

        const container = document.querySelector('.content-container');
        container.insertBefore(notification, container.firstChild);

        // Auto-suppression après 5 secondes
        setTimeout(() => {
            notification.remove();
        }, 5000);
    }

    // Gestion des erreurs de téléchargement
    window.addEventListener('error', function(e) {
        if (e.message.includes('download') || e.message.includes('rapport')) {
            showNotification('Erreur lors du téléchargement. Veuillez réessayer.', 'danger');
        }
    });
</script>

<?php require_once '../../includes/footer.php'; ?>