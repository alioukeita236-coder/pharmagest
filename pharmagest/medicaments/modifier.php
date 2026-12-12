<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

// 1) Quel médicament modifier ? (l'id est dans l'adresse : modifier.php?id=3)
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM medicaments WHERE id_medicament = ?");
$stmt->execute([$id]);
$med = $stmt->fetch();

// Si ce médicament n'existe pas, on retourne à la liste
if (!$med) {
    header("Location: liste.php");
    exit;
}

$erreur = "";

// 2) Valeurs de départ = celles de la base
$nom             = $med['nom_medicament'];
$categorie       = $med['categorie'];
$prix_achat      = $med['prix_achat'];
$prix_vente      = $med['prix_vente'];
$seuil_alerte    = $med['seuil_alerte'];
$date_peremption = $med['date_peremption'];
$id_fournisseur  = $med['id_fournisseur'] ?? "";

$fournisseurs = $pdo->query("SELECT id_fournisseur, nom_fournisseur FROM fournisseurs ORDER BY nom_fournisseur")->fetchAll();

// 3) Si le formulaire est envoyé
if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $nom             = trim($_POST['nom_medicament'] ?? "");
    $categorie       = trim($_POST['categorie'] ?? "");
    $prix_achat      = $_POST['prix_achat'] ?? "";
    $prix_vente      = $_POST['prix_vente'] ?? "";
    $seuil_alerte    = $_POST['seuil_alerte'] ?? "";
    $date_peremption = $_POST['date_peremption'] ?? "";
    $id_fournisseur  = $_POST['id_fournisseur'] ?? "";

    if ($nom === "") {
        $erreur = "Le nom du médicament est obligatoire.";
    } elseif (!is_numeric($prix_achat) || !is_numeric($prix_vente) || $prix_achat < 0 || $prix_vente < 0) {
        $erreur = "Les prix doivent être des nombres positifs.";
    } elseif (!ctype_digit((string)$seuil_alerte)) {
        $erreur = "Le seuil doit être un nombre entier positif.";
    } elseif ($date_peremption === "") {
        $erreur = "La date de péremption est obligatoire.";
    }

    if ($erreur === "") {
        $fournisseur_sql = ($id_fournisseur === "") ? null : (int)$id_fournisseur;

        try {
            $stmt = $pdo->prepare("UPDATE medicaments
                SET nom_medicament = ?, categorie = ?, prix_achat = ?, prix_vente = ?,
                    seuil_alerte = ?, date_peremption = ?, id_fournisseur = ?
                WHERE id_medicament = ?");
            $stmt->execute([$nom, $categorie, $prix_achat, $prix_vente, $seuil_alerte, $date_peremption, $fournisseur_sql, $id]);

            header("Location: liste.php?msg=modifie");
            exit;
        } catch (Exception $e) {
            $erreur = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="contenu">
    <h1 class="page-title">Modifier un médicament</h1>

    <?php if ($erreur !== ""): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" action="modifier.php?id=<?= $id ?>" class="form-carte">

        <div class="form-groupe">
            <label for="nom_medicament">Nom du médicament</label>
            <input type="text" id="nom_medicament" name="nom_medicament" value="<?= htmlspecialchars($nom) ?>" required>
        </div>

        <div class="form-groupe">
            <label for="categorie">Catégorie</label>
            <input type="text" id="categorie" name="categorie" value="<?= htmlspecialchars($categorie) ?>">
        </div>

        <div class="form-groupe">
            <label for="prix_achat">Prix d'achat (FCFA)</label>
            <input type="number" id="prix_achat" name="prix_achat" min="0" step="0.01" value="<?= htmlspecialchars($prix_achat) ?>" required>
        </div>

        <div class="form-groupe">
            <label for="prix_vente">Prix de vente (FCFA)</label>
            <input type="number" id="prix_vente" name="prix_vente" min="0" step="0.01" value="<?= htmlspecialchars($prix_vente) ?>" required>
        </div>

        <div class="form-groupe">
            <label>Stock actuel</label>
            <input type="text" value="<?= $med['quantite_stock'] ?>" disabled>
            <small class="info">Pour changer le stock, utilisez Stocks, puis Mouvement.</small>
        </div>

        <div class="form-groupe">
            <label for="seuil_alerte">Seuil d'alerte</label>
            <input type="number" id="seuil_alerte" name="seuil_alerte" min="0" value="<?= htmlspecialchars($seuil_alerte) ?>" required>
        </div>

        <div class="form-groupe">
            <label for="date_peremption">Date de péremption</label>
            <input type="date" id="date_peremption" name="date_peremption" value="<?= htmlspecialchars($date_peremption) ?>" required>
        </div>

        <div class="form-groupe">
            <label for="id_fournisseur">Fournisseur</label>
            <select id="id_fournisseur" name="id_fournisseur">
                <option value="">-- Aucun --</option>
                <?php foreach ($fournisseurs as $f): ?>
                    <option value="<?= $f['id_fournisseur'] ?>"
                        <?= ((string)$f['id_fournisseur'] === (string)$id_fournisseur) ? "selected" : "" ?>>
                        <?= htmlspecialchars($f['nom_fournisseur']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-modifier">Enregistrer les modifications</button>
            <a href="liste.php" class="btn">Annuler</a>
        </div>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>