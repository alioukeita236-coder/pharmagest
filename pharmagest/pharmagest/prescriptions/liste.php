<?php
// 1. Sécurité : connexion obligatoire
require_once __DIR__ . '/../includes/auth_check.php';

// 2. Connexion BDD
$configPath = __DIR__ . '/../config/database.php';
if (!file_exists($configPath)) {
    die('Fichier config/database.php introuvable.');
}
require_once $configPath;

$titrePage = 'Prescriptions';
$recherche = trim($_GET['q'] ?? '');
$message = $_GET['msg'] ?? '';
$erreur = $_GET['err'] ?? '';

// Requête avec recherche optionnelle par nom du patient
if ($recherche !== '') {
    $sql = 'SELECT p.id_prescription, p.nom_patient, p.nom_medecin, p.date_prescription, p.remarque,
                   u.nom AS nom_user, u.prenom AS prenom_user
            FROM prescriptions p
            LEFT JOIN utilisateurs u ON p.id_utilisateur = u.id_utilisateur
            WHERE p.nom_patient LIKE :recherche
            ORDER BY p.date_prescription DESC, p.id_prescription DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['recherche' => '%' . $recherche . '%']);
} else {
    $sql = 'SELECT p.id_prescription, p.nom_patient, p.nom_medecin, p.date_prescription, p.remarque,
                   u.nom AS nom_user, u.prenom AS prenom_user
            FROM prescriptions p
            LEFT JOIN utilisateurs u ON p.id_utilisateur = u.id_utilisateur
            ORDER BY p.date_prescription DESC, p.id_prescription DESC';
    $stmt = $pdo->query($sql);
}

$prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1>Prescriptions</h1>
    <a href="ajouter.php" class="btn btn-primary">+ Nouvelle prescription</a>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if ($erreur !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<!-- Formulaire de recherche par nom du patient -->
<div class="card">
    <form method="GET" action="liste.php" class="form-inline">
        <input
            type="text"
            name="q"
            value="<?= htmlspecialchars($recherche) ?>"
            placeholder="Rechercher par nom du patient..."
        >
        <button type="submit" class="btn btn-primary">Rechercher</button>
        <?php if ($recherche !== ''): ?>
            <a href="liste.php" class="btn btn-secondary">Réinitialiser</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <?php if (empty($prescriptions)): ?>
        <p class="empty-msg">Aucune prescription trouvée.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Patient</th>
                    <th>Médecin</th>
                    <th>Date</th>
                    <th>Enregistré par</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($prescriptions as $p): ?>
                    <tr>
                        <td><?= (int) $p['id_prescription'] ?></td>
                        <td><?= htmlspecialchars($p['nom_patient']) ?></td>
                        <td><?= htmlspecialchars($p['nom_medecin']) ?></td>
                        <td><?= htmlspecialchars($p['date_prescription']) ?></td>
                        <td><?= htmlspecialchars(trim(($p['prenom_user'] ?? '') . ' ' . ($p['nom_user'] ?? ''))) ?></td>
                        <td class="actions">
                            <a href="voir.php?id=<?= (int) $p['id_prescription'] ?>" class="btn btn-sm">Voir</a>
                            <a
                                href="supprimer.php?id=<?= (int) $p['id_prescription'] ?>"
                                class="btn btn-sm btn-danger btn-supprimer"
                                data-confirm="Voulez-vous vraiment supprimer cette prescription ?"
                            >
                                Supprimer
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';