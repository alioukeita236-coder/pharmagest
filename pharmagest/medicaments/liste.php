<?php
require_once "../includes/auth_check.php";   // sécurité (vide pour l'instant)
require_once "../config/database.php";       // connexion : crée $pdo

// 2) Messages possibles après une action (ajout, modification, suppression)
$messages = [
    "ajoute"   => "Médicament ajouté avec succès.",
    "modifie"  => "Médicament modifié avec succès.",
    "supprime" => "Médicament supprimé avec succès.",
    "utilise"  => "Suppression impossible : ce médicament est déjà utilisé dans une vente, une commande ou une prescription."
];
$msg = $_GET['msg'] ?? "";

// 3) Mot recherché (vide si personne n'a cherché)
$recherche = trim($_GET['recherche'] ?? "");

// 4) La requête SQL
$base_sql = "SELECT m.*, f.nom_fournisseur
             FROM medicaments m
             LEFT JOIN fournisseurs f ON m.id_fournisseur = f.id_fournisseur";

if ($recherche !== "") {
    $stmt = $pdo->prepare($base_sql . " WHERE m.nom_medicament LIKE ? OR m.categorie LIKE ? ORDER BY m.nom_medicament");
    $stmt->execute(["%$recherche%", "%$recherche%"]);
} else {
    $stmt = $pdo->query($base_sql . " ORDER BY m.nom_medicament");
}
$medicaments = $stmt->fetchAll();

// 5) Dates de comparaison pour les alertes
$aujourdhui = date("Y-m-d");
$dans90jours = date("Y-m-d", strtotime("+90 days"));

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="contenu">
    <h1 class="page-title">Gestion des médicaments</h1>

    <?php if (isset($messages[$msg])): ?>
        <div class="alert <?= ($msg === "utilise") ? "alert-danger" : "alert-succes" ?>">
            <?= $messages[$msg] ?>
        </div>
    <?php endif; ?>

    <div class="barre-actions">
        <form method="GET" action="liste.php" class="search-bar">
            <input type="text" name="recherche" placeholder="Nom ou catégorie..."
                   value="<?= htmlspecialchars($recherche) ?>">
            <button type="submit" class="btn btn-rechercher">Rechercher</button>
            <?php if ($recherche !== ""): ?>
                <a href="liste.php" class="btn">Réinitialiser</a>
            <?php endif; ?>
        </form>
        <a href="ajouter.php" class="btn btn-ajouter">+ Ajouter un médicament</a>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Médicament</th>
                <th>Catégorie</th>
                <th>Prix vente</th>
                <th>Stock</th>
                <th>Péremption</th>
                <th>Fournisseur</th>
                <th>État</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($medicaments) === 0): ?>
                <tr><td colspan="9">Aucun médicament trouvé.</td></tr>
            <?php endif; ?>

            <?php foreach ($medicaments as $m): ?>
                <?php
                // On prépare la liste des alertes de ce médicament
                $etats = [];
                if ($m['date_peremption'] !== null && $m['date_peremption'] < $aujourdhui) {
                    $etats[] = ["Périmé", "badge-danger"];
                } elseif ($m['date_peremption'] !== null && $m['date_peremption'] <= $dans90jours) {
                    $etats[] = ["Bientôt périmé", "badge-attention"];
                }
                if ($m['quantite_stock'] <= $m['seuil_alerte']) {
                    $etats[] = ["Stock faible", "badge-attention"];
                }
                ?>
                <tr>
                    <td><?= $m['id_medicament'] ?></td>
                    <td><?= htmlspecialchars($m['nom_medicament']) ?></td>
                    <td><?= htmlspecialchars($m['categorie']) ?></td>
                    <td><?= number_format($m['prix_vente'], 0, ',', ' ') ?> FCFA</td>
                    <td><?= $m['quantite_stock'] ?></td>
                    <td><?= $m['date_peremption'] ?></td>
                    <td><?= htmlspecialchars($m['nom_fournisseur'] ?? "—") ?></td>
                    <td>
                        <?php if (count($etats) === 0): ?>
                            <span class="badge badge-ok">OK</span>
                        <?php endif; ?>
                        <?php foreach ($etats as $etat): ?>
                            <span class="badge <?= $etat[1] ?>"><?= $etat[0] ?></span>
                        <?php endforeach; ?>
                    </td>
                    <td>
                        <a href="modifier.php?id=<?= $m['id_medicament'] ?>" class="btn btn-modifier">Modifier</a>
                        <a href="supprimer.php?id=<?= $m['id_medicament'] ?>" class="btn btn-supprimer"
                           onclick="return confirm('Supprimer ce médicament ?');">Supprimer</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once "../includes/footer.php"; ?>