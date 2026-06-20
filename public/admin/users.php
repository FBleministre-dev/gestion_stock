<?php
// public/admin/users.php

$page_title = "Gestion des Utilisateurs";
require_once '../../includes/header.php';
require_once '../../includes/sidebar.php';
require_once '../../includes/db.php';
require_once '../../includes/functions.php';

// Sécurité : Vérifier si l'utilisateur a le rôle 'admin' pour accéder à cette page
if (!has_role('admin')) {
    $_SESSION['error_message'] = "Accès refusé. Vous n'avez pas les permissions nécessaires.";
    redirect('/index.php');
}

// Traitement des formulaires
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ajouter un nouvel utilisateur
    if (isset($_POST['add_user'])) {
        try {
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, role_id)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $_POST['username'],
                $_POST['email'],
                $hashed_password,
                $_POST['role_id']
            ]);
            $_SESSION['success_message'] = "Utilisateur ajouté avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de l'ajout : " . $e->getMessage();
        }
        redirect('/admin/users.php');
    }

    // Mettre à jour un utilisateur existant
    if (isset($_POST['update_user'])) {
        try {
            $stmt = $pdo->prepare("
                UPDATE users
                SET username = ?, email = ?, role_id = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $_POST['username'],
                $_POST['email'],
                $_POST['role_id'],
                $_POST['user_id']
            ]);
            $_SESSION['success_message'] = "Utilisateur mis à jour avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
        redirect('/admin/users.php');
    }

    // Supprimer un utilisateur
    if (isset($_POST['delete_user'])) {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_POST['user_id']]);
            $_SESSION['success_message'] = "Utilisateur supprimé avec succès !";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la suppression : " . $e->getMessage();
        }
        redirect('/admin/users.php');
    }
}

// Récupérer tous les utilisateurs et leurs rôles
$users = $pdo->query("
    SELECT u.id, u.username, u.email, r.name AS role_name, r.id AS role_id
    FROM users u
    JOIN roles r ON u.role_id = r.id
    ORDER BY u.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer tous les rôles pour la liste déroulante
$roles = $pdo->query("SELECT * FROM roles")->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="content-container">
    <h2>Gestion des Utilisateurs</h2>
    <?php require_once '../../includes/messages.php'; ?>

    <div class="card mb-4">
        <div class="card-header">
            <h4>Ajouter un Nouvel Utilisateur</h4>
        </div>
        <div class="card-body">
            <form action="users.php" method="POST">
                <div class="row">
                    <div class="col-md-4 form-group mb-3">
                        <label for="username">Nom d'utilisateur</label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="col-md-4 form-group mb-3">
                        <label for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="col-md-4 form-group mb-3">
                        <label for="password">Mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label for="role_id">Rôle</label>
                    <select class="form-control" id="role_id" name="role_id" required>
                        <option value="">-- Sélectionner un rôle --</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= $role['id'] ?>"><?= htmlspecialchars($role['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="add_user" class="btn btn-primary">Ajouter l'utilisateur</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h4>Liste des Utilisateurs</h4>
        </div>
        <div class="card-body">
            <?php if (empty($users)): ?>
                <p class="text-center">Aucun utilisateur n'a été enregistré.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped users-table">
                        <thead>
                            <tr>
                                <th>Nom d'utilisateur</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= htmlspecialchars($user['username']) ?></td>
                                    <td><?= htmlspecialchars($user['email']) ?></td>
                                    <td><?= htmlspecialchars($user['role_name']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <button type="button" class="btn btn-sm btn-warning me-2" data-bs-toggle="modal"
                                                data-bs-target="#editUserModal_<?= $user['id'] ?>">Modifier</button>

                                            <form action="users.php" method="POST"
                                                onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                <button type="submit" name="delete_user"
                                                    class="btn btn-sm btn-danger">Supprimer</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <div class="modal fade" id="editUserModal_<?= $user['id'] ?>" tabindex="-1"
                                    aria-labelledby="editUserModalLabel" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="editUserModalLabel">Modifier l'utilisateur</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                    aria-label="Close"></button>
                                            </div>
                                            <form action="users.php" method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                                    <div class="form-group mb-3">
                                                        <label for="username_<?= $user['id'] ?>">Nom d'utilisateur</label>
                                                        <input type="text" class="form-control" id="username_<?= $user['id'] ?>"
                                                            name="username" value="<?= htmlspecialchars($user['username']) ?>"
                                                            required>
                                                    </div>
                                                    <div class="form-group mb-3">
                                                        <label for="email_<?= $user['id'] ?>">Email</label>
                                                        <input type="email" class="form-control" id="email_<?= $user['id'] ?>"
                                                            name="email" value="<?= htmlspecialchars($user['email']) ?>"
                                                            required>
                                                    </div>
                                                    <div class="form-group mb-3">
                                                        <label for="role_id_<?= $user['id'] ?>">Rôle</label>
                                                        <select class="form-control" id="role_id_<?= $user['id'] ?>"
                                                            name="role_id" required>
                                                            <?php foreach ($roles as $role): ?>
                                                                <option value="<?= $role['id'] ?>"
                                                                    <?= ($role['id'] == $user['role_id']) ? 'selected' : '' ?>>
                                                                    <?= htmlspecialchars($role['name']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary"
                                                        data-bs-dismiss="modal">Annuler</button>
                                                    <button type="submit" name="update_user" class="btn btn-primary">Enregistrer
                                                        les modifications</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php require_once '../../includes/footer.php'; ?>