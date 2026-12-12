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
        $id_utilisateur = $_SESSION['utilisateur_id'] ?? $_SESSION['id_utilisateur'] ?? 1;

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

<style>
.contenu .mouvement-wrap {
    max-width: 720px;
}

.contenu .form-carte {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 24px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
}

.contenu .form-grille {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.contenu .form-groupe {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 16px;
}

.contenu .form-grille .form-groupe {
    margin-bottom: 0;
}

.contenu .form-groupe label {
    font-weight: 600;
    font-size: 0.92rem;
    color: #1e293b;
}

.contenu .form-groupe select,
.contenu .form-groupe input[type="number"],
.contenu .form-groupe input[type="text"] {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 0.95rem;
    color: #0f172a;
    background-color: #f8fafc;
    box-sizing: border-box;
    transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
}

.contenu .form-groupe select:focus,
.contenu .form-groupe input:focus {
    outline: none;
    border-color: #198754;
    background-color: #ffffff;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.14);
}

.contenu .form-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #f1f5f9;
    flex-wrap: wrap;
}

.contenu .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 18px;
    border-radius: 7px;
    font-size: 0.92rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    transition: background-color 0.2s, border-color 0.2s;
}

.contenu .btn:hover {
    background: #f1f5f9;
}

.contenu .btn-ajouter {
    background: #198754;
    border-color: #198754;
    color: #ffffff;
}

.contenu .btn-ajouter:hover {
    background: #157347;
    border-color: #157347;
}

.contenu .alert-danger {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-radius: 8px;
    padding: 12px 16px;
    margin-bottom: 18px;
    font-size: 0.92rem;
}

@media (max-width: 768px) {
    .contenu .form-grille {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="contenu">
    <div class="mouvement-wrap">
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

            <div class="form-grille">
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
            </div>

            <div class="form-groupe" style="margin-top: 16px;">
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
</div>

<?php require_once "../includes/footer.php"; ?>