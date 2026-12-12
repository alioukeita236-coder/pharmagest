<?php
// 1. Sécurité : connexion obligatoire + rôle admin uniquement
require_once __DIR__ . '/../includes/auth_check.php';
verifierRole(['admin']);

// 2. Connexion à la base de données ($pdo)
$configPath = __DIR__ . '/../config/database.php';
if (!file_exists($configPath)) {
    die('Fichier config/database.php introuvable.');
}
require_once $configPath;

$titrePage = 'Gestion des utilisateurs';

// Message flash éventuel après ajout, modification ou suppression
$message = $_GET['msg'] ?? '';
$erreur = $_GET['err'] ?? '';

$idSessionCourant = (int) ($_SESSION['utilisateur_id'] ?? 0);

// Récupère tous les utilisateurs (jamais le mot_de_passe)
$sql = 'SELECT id_utilisateur, nom, prenom, email, role, date_creation
        FROM utilisateurs
        ORDER BY id_utilisateur ASC';
$utilisateurs = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

// 3. Interface commune
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1>Utilisateurs</h1>
    <a href="ajouter.php" class="btn btn-primary">+ Ajouter un utilisateur</a>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($erreur !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>#</th>
                <th>Nom & Prénom</th>
                <th>Email</th>
                <th>Rôle</th>
                <th>Date création</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <td><?= (int) $u['id_utilisateur'] ?></td>
                    <td><?= htmlspecialchars($u['nom'] . ' ' . $u['prenom']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><span class="badge"><?= htmlspecialchars($u['role']) ?></span></td>
                    <td><?= htmlspecialchars($u['date_creation']) ?></td>
                    <td class="actions">
                        <a href="modifier.php?id=<?= (int) $u['id_utilisateur'] ?>" class="btn btn-sm">Modifier</a>

                        <?php if ((int) $u['id_utilisateur'] !== $idSessionCourant): ?>
                            <a
                                href="supprimer.php?id=<?= (int) $u['id_utilisateur'] ?>"
                                class="btn btn-sm btn-danger btn-supprimer"
                                data-confirm="Voulez-vous vraiment supprimer cet utilisateur ?"
                            >
                                Supprimer
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';