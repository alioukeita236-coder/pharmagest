<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$msg = $_GET['msg'] ?? "";

// Filtres (venant de l'adresse, en GET)
$filtre_med  = (int)($_GET['id_medicament'] ?? 0);
$filtre_type = $_GET['type'] ?? "";
if (!in_array($filtre_type, ["entree", "sortie"])) {
    $filtre_type = "";
}

// On construit la condition WHERE selon les filtres choisis
$conditions = [];
$parametres = [];

if ($filtre_med > 0) {
    $conditions[] = "ms.id_medicament = ?";
    $parametres[] = $filtre_med;
}
if ($filtre_type !== "") {
    $conditions[] = "ms.type_mouvement = ?";
    $parametres[] = $filtre_type;
}

$where = (count($conditions) > 0) ? "WHERE " . implode(" AND ", $conditions) : "";

$sql = "SELECT ms.*, m.nom_medicament, u.prenom AS prenom_user, u.nom AS nom_user
        FROM mouvements_stock ms
        JOIN medicaments m  ON ms.id_medicament = m.id_medicament
        JOIN utilisateurs u ON ms.id_utilisateur = u.id_utilisateur
        $where
        ORDER BY ms.date_mouvement DESC, ms.id_mouvement DESC
        LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($parametres);
$mouvements = $stmt->fetchAll();

// Pour la liste déroulante du filtre
$medicaments = $pdo->query("SELECT id_medicament, nom_medicament FROM medicaments ORDER BY nom_medicament")->fetchAll();

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="contenu">
    <h1 class="page-title">Historique des mouvements de stock</h1>

    <?php if ($msg === "ok"): ?>
        <div class="alert alert-succes">Mouvement enregistré avec succès.</div>
    <?php endif; ?>

    <div class="barre-actions">
        <form method="GET" action="historique.php" class="filtres">
            <select name="id_medicament">
                <option value="">Tous les médicaments</option>
                <?php foreach ($medicaments as $m): ?>
                    <option value="<?= $m['id_medicament'] ?>" <?= ($m['id_medicament'] == $filtre_med) ? "selected" : "" ?>>
                        <?= htmlspecialchars($m['nom_medicament']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="type">
                <option value="">Entrées et sorties</option>
                <option value="entree" <?= ($filtre_type === "entree") ? "selected" : "" ?>>Entrées seulement</option>
                <option value="sortie" <?= ($filtre_type === "sortie") ? "selected" : "" ?>>Sorties seulement</option>
            </select>

            <button type="submit" class="btn btn-rechercher">Filtrer</button>
            <a href="historique.php" class="btn">Réinitialiser</a>
        </form>
        <a href="mouvement.php" class="btn btn-ajouter">+ Nouveau mouvement</a>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Médicament</th>
                <th>Type</th>
                <th>Quantité</th>
                <th>Motif</th>
                <th>Utilisateur</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($mouvements) === 0): ?>
                <tr><td colspan="6">Aucun mouvement trouvé.</td></tr>
            <?php endif; ?>

            <?php foreach ($mouvements as $h): ?>
                <tr>
                    <td><?= date("d/m/Y H:i", strtotime($h['date_mouvement'])) ?></td>
                    <td><?= htmlspecialchars($h['nom_medicament']) ?></td>
                    <td>
                        <?php if ($h['type_mouvement'] === "entree"): ?>
                            <span class="badge badge-ok">Entrée</span>
                        <?php else: ?>
                            <span class="badge badge-attention">Sortie</span>
                        <?php endif; ?>
                    </td>
                    <td><?= ($h['type_mouvement'] === "entree" ? "+" : "-") . $h['quantite'] ?></td>
                    <td><?= htmlspecialchars($h['motif']) ?></td>
                    <td><?= htmlspecialchars($h['prenom_user'] . " " . $h['nom_user']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once "../includes/footer.php"; ?>