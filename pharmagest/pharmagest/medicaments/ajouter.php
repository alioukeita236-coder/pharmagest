<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$erreur = "";

// Valeurs affichées dans le formulaire (vides au départ)
$nom = "";
$categorie = "";
$prix_achat = "";
$prix_vente = "";
$quantite_stock = 0;
$seuil_alerte = 10;
$date_peremption = "";
$id_fournisseur = "";

// Liste des fournisseurs pour la liste déroulante
$fournisseurs = $pdo->query("SELECT id_fournisseur, nom_fournisseur FROM fournisseurs ORDER BY nom_fournisseur")->fetchAll();

// Ce bloc ne s'exécute que si le formulaire vient d'être envoyé
if ($_SERVER['REQUEST_METHOD'] === "POST") {

    // 1) Récupérer ce que l'utilisateur a tapé
    $nom             = trim($_POST['nom_medicament'] ?? "");
    $categorie       = trim($_POST['categorie'] ?? "");
    $prix_achat      = $_POST['prix_achat'] ?? "";
    $prix_vente      = $_POST['prix_vente'] ?? "";
    $quantite_stock  = $_POST['quantite_stock'] ?? "";
    $seuil_alerte    = $_POST['seuil_alerte'] ?? "";
    $date_peremption = $_POST['date_peremption'] ?? "";
    $id_fournisseur  = $_POST['id_fournisseur'] ?? "";

    // 2) Vérifier les données
    if ($nom === "") {
        $erreur = "Le nom du médicament est obligatoire.";
    } elseif (!is_numeric($prix_achat) || !is_numeric($prix_vente) || $prix_achat < 0 || $prix_vente < 0) {
        $erreur = "Les prix doivent être des nombres positifs.";
    } elseif (!ctype_digit((string)$quantite_stock) || !ctype_digit((string)$seuil_alerte)) {
        $erreur = "Le stock et le seuil doivent être des nombres entiers positifs.";
    } elseif ($date_peremption === "") {
        $erreur = "La date de péremption est obligatoire.";
    }

    // 3) Si tout est bon, on enregistre
    if ($erreur === "") {
        $fournisseur_sql = ($id_fournisseur === "") ? null : (int)$id_fournisseur;
        $id_utilisateur  = $_SESSION['id_utilisateur'] ?? 1;   // 1 = admin, en attendant la connexion

        try {
            $pdo->beginTransaction();   // début du "tout ou rien"

            $stmt = $pdo->prepare("INSERT INTO medicaments
                (nom_medicament, categorie, prix_achat, prix_vente, quantite_stock, seuil_alerte, date_peremption, id_fournisseur)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nom, $categorie, $prix_achat, $prix_vente, $quantite_stock, $seuil_alerte, $date_peremption, $fournisseur_sql]);

            $id_nouveau = $pdo->lastInsertId();   // l'id que MySQL vient de créer

            // Si on a mis un stock de départ, on le note dans le journal des mouvements
            if ($quantite_stock > 0) {
                $stmt = $pdo->prepare("INSERT INTO mouvements_stock (id_medicament, id_utilisateur, type_mouvement, quantite, motif)
                                       VALUES (?, ?, 'entree', ?, 'Stock initial')");
                $stmt->execute([$id_nouveau, $id_utilisateur, $quantite_stock]);
            }

            $pdo->commit();                        // tout s'est bien passé : on valide
            header("Location: liste.php?msg=ajoute");
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();                      // problème : on annule tout
            $erreur = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="contenu">
    <h1 class="page-title">Ajouter un médicament</h1>

    <?php if ($erreur !== ""): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" action="ajouter.php" class="form-carte">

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
            <label for="quantite_stock">Stock de départ</label>
            <input type="number" id="quantite_stock" name="quantite_stock" min="0" value="<?= htmlspecialchars($quantite_stock) ?>" required>
        </div>

        <div class="form-groupe">
            <label for="seuil_alerte">Seuil d'alerte (stock faible en dessous)</label>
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
            <button type="submit" class="btn btn-ajouter">Enregistrer</button>
            <a href="liste.php" class="btn">Annuler</a>
        </div>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>