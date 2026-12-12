<?php
// 1. Sécurité : connexion obligatoire
require_once __DIR__ . '/../includes/auth_check.php';

// 2. Connexion BDD
require_once __DIR__ . '/../config/database.php';

$titrePage = 'Détail de la prescription';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: liste.php?err=' . urlencode('Identifiant de prescription invalide.'));
    exit;
}

// Récupère l'en-tête de la prescription + l'utilisateur qui l'a saisie
$sqlPresc = 'SELECT p.id_prescription, p.nom_patient, p.nom_medecin, p.date_prescription, p.remarque,
                    u.nom AS nom_user, u.prenom AS prenom_user
             FROM prescriptions p
             LEFT JOIN utilisateurs u ON p.id_utilisateur = u.id_utilisateur
             WHERE p.id_prescription = :id';
$stmtPresc = $pdo->prepare($sqlPresc);
$stmtPresc->execute(['id' => $id]);
$prescription = $stmtPresc->fetch(PDO::FETCH_ASSOC);

if (!$prescription) {
    header('Location: liste.php?err=' . urlencode('Prescription introuvable.'));
    exit;
}

// Récupère les lignes de médicaments prescrits avec jointure sur medicaments
$sqlDetails = 'SELECT dp.quantite, dp.posologie, m.nom_medicament, m.categorie
               FROM details_prescriptions dp
               INNER JOIN medicaments m ON dp.id_medicament = m.id_medicament
               WHERE dp.id_prescription = :id
               ORDER BY dp.id_detail_prescription ASC';
$stmtDetails = $pdo->prepare($sqlDetails);
$stmtDetails->execute(['id' => $id]);
$details = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1>Prescription #<?= (int) $prescription['id_prescription'] ?></h1>
    <div>
        <a href="liste.php" class="btn btn-secondary">← Retour à la liste</a>
        <a
            href="supprimer.php?id=<?= (int) $prescription['id_prescription'] ?>"
            class="btn btn-danger btn-supprimer"
            data-confirm="Voulez-vous vraiment supprimer cette prescription ?"
        >
            Supprimer
        </a>
    </div>
</div>

<div class="card">
    <h2>Informations générales</h2>
    <p><strong>Patient :</strong> <?= htmlspecialchars($prescription['nom_patient']) ?></p>
    <p><strong>Médecin :</strong> <?= htmlspecialchars($prescription['nom_medecin']) ?></p>
    <p><strong>Date :</strong> <?= htmlspecialchars($prescription['date_prescription']) ?></p>
    <p><strong>Enregistré par :</strong> <?= htmlspecialchars(trim(($prescription['prenom_user'] ?? '') . ' ' . ($prescription['nom_user'] ?? ''))) ?></p>
    <p><strong>Remarque :</strong> <?= htmlspecialchars($prescription['remarque'] ?: 'Aucune') ?></p>
</div>

<div class="card">
    <h2>Médicaments prescrits</h2>
    <?php if (empty($details)): ?>
        <p class="empty-msg">Aucun médicament associé à cette prescription.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Médicament</th>
                    <th>Catégorie</th>
                    <th>Quantité</th>
                    <th>Posologie</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d['nom_medicament']) ?></td>
                        <td><?= htmlspecialchars($d['categorie'] ?: '-') ?></td>
                        <td><?= (int) $d['quantite'] ?></td>
                        <td><?= htmlspecialchars($d['posologie'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';