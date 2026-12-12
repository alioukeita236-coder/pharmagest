<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$erreur = "";

// Valeurs de départ (id vient du lien "Faire un mouvement" de stocks/index.php)
$id_medicament = (int)($_GET['id'] ?? 0);
$type          = "entree";
$quantite      = "";
$motif         = "";

$medicaments = $pdo->query("SELECT id_medicament, nom_medicament, quantite_stock
                            FROM medicaments ORDER BY nom_medicament")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $id_medicament = (int)($_POST['id_medicament'] ?? 0);
    $type          = $_POST['type_mouvement'] ?? "";
    $quantite      = $_POST['quantite'] ?? "";
    $motif         = trim($_POST['motif'] ?? "");

    // Vérifications
    if ($id_medicament <= 0) {
        $erreur = "Choisissez un médicament.";
    } elseif (!in_array($type, ["entree", "sortie"])) {
        $erreur = "Choisissez le type de mouvement.";
    } elseif (!ctype_digit((string)$quantite) || $quantite < 1) {
        $erreur = "La quantité doit être un nombre entier supérieur à 0.";
    }

    if ($erreur === "") {
        if ($motif === "") {
            $motif = "Mouvement manuel";
        }
        $id_utilisateur = $_SESSION['id_utilisateur'] ?? 1;

        try {
            $pdo->beginTransaction();

            // 1) Mettre à jour le stock
            if ($type === "entree") {
                $stmt = $pdo->prepare("UPDATE medicaments SET quantite_stock = quantite_stock + ?
                                       WHERE id_medicament = ?");
                $stmt->execute([$quantite, $id_medicament]);
            } else {
                // On ne diminue QUE s'il y a assez de stock
                $stmt = $pdo->prepare("UPDATE medicaments SET quantite_stock = quantite_stock - ?
                                       WHERE id_medicament = ? AND quantite_stock >= ?");
                $stmt->execute([$quantite, $id_medicament, $quantite]);
            }

            // rowCount() = nombre de lignes modifiées. Si 0 : rien n'a été fait.
            if ($stmt->rowCount() === 0) {
                throw new Exception("Stock insuffisant ou médicament introuvable.");
            }

            // 2) Écrire dans le journal
            $stmt = $pdo->prepare("INSERT INTO mouvements_stock (id_medicament, id_utilisateur, type_mouvement, quantite, motif)
                                   VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$id_medicament, $id_utilisateur, $type, $quantite, $motif]);

            $pdo->commit();
            header("Location: historique.php?msg=ok");
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erreur = $e->getMessage();
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="contenu">
    <h1 class="page-title">Entrée / sortie de stock</h1>

    <?php if ($erreur !== ""): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="POST" action="mouvement.php" class="form-carte">

        <div class="form-groupe">
            <label for="id_medicament">Médicament</label>
            <select id="id_medicament" name="id_medicament" required>
                <option value="">-- Choisir --</option>
                <?php foreach ($medicaments as $m): ?>
                    <option value="<?= $m['id_medicament'] ?>"
                        <?= ($m['id_medicament'] == $id_medicament) ? "selected" : "" ?>>
                        <?= htmlspecialchars($m['nom_medicament']) ?> (stock : <?= $m['quantite_stock'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-groupe">
            <label for="type_mouvement">Type de mouvement</label>
            <select id="type_mouvement" name="type_mouvement" required>
                <option value="entree" <?= ($type === "entree") ? "selected" : "" ?>>Entrée (on ajoute du stock)</option>
                <option value="sortie" <?= ($type === "sortie") ? "selected" : "" ?>>Sortie (on retire du stock)</option>
            </select>
        </div>

        <div class="form-groupe">
            <label for="quantite">Quantité</label>
            <input type="number" id="quantite" name="quantite" min="1" value="<?= htmlspecialchars($quantite) ?>" required>
        </div>

        <div class="form-groupe">
            <label for="motif">Motif (facultatif)</label>
            <input type="text" id="motif" name="motif" placeholder="Ex : réception fournisseur, casse, don..."
                   value="<?= htmlspecialchars($motif) ?>">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-ajouter">Enregistrer</button>
            <a href="index.php" class="btn">Annuler</a>
        </div>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>