<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$erreur = '';

$fournisseurs = $pdo->query(
    "SELECT id_fournisseur, nom_fournisseur FROM fournisseurs ORDER BY nom_fournisseur"
)->fetchAll(PDO::FETCH_ASSOC);

$medicaments = $pdo->query(
    "SELECT id_medicament, nom_medicament, prix_achat, quantite_stock
     FROM medicaments ORDER BY nom_medicament"
)->fetchAll(PDO::FETCH_ASSOC);

// Récupère l'ID utilisateur selon la clé enregistrée en session (utilisateur_id en priorité)
$id_utilisateur = $_SESSION['utilisateur_id']
    ?? $_SESSION['id_utilisateur']
    ?? $_SESSION['user_id']
    ?? ($_SESSION['utilisateur']['id_utilisateur'] ?? ($_SESSION['utilisateur']['id'] ?? null));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_fournisseur = filter_input(INPUT_POST, 'id_fournisseur', FILTER_VALIDATE_INT);
    $ids = $_POST['id_medicament'] ?? [];
    $quantites = $_POST['quantite'] ?? [];

    if (!$id_utilisateur) {
        $erreur = "Erreur lors de la création : Utilisateur non identifié.";
    } elseif (!$id_fournisseur || empty($ids) || count($ids) !== count($quantites)) {
        $erreur = "Veuillez sélectionner un fournisseur et au moins un médicament.";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO commandes (id_fournisseur, id_utilisateur, date_commande, statut)
                 VALUES (?, ?, CURDATE(), 'en_attente')"
            );

            $stmt->execute([$id_fournisseur, $id_utilisateur]);
            $id_commande = $pdo->lastInsertId();

            $stmtDetail = $pdo->prepare(
                "INSERT INTO details_commandes
                 (id_commande, id_medicament, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?)"
            );

            foreach ($ids as $index => $id_medicament) {
                $id_medicament = filter_var($id_medicament, FILTER_VALIDATE_INT);
                $quantite = filter_var($quantites[$index] ?? null, FILTER_VALIDATE_INT);

                if (!$id_medicament || !$quantite || $quantite < 1) {
                    throw new Exception("Un médicament ou une quantité est invalide.");
                }

                $stmtPrix = $pdo->prepare(
                    "SELECT prix_achat FROM medicaments WHERE id_medicament = ?"
                );
                $stmtPrix->execute([$id_medicament]);
                $medicament = $stmtPrix->fetch(PDO::FETCH_ASSOC);

                if (!$medicament) {
                    throw new Exception("Un médicament sélectionné n'existe pas.");
                }

                $stmtDetail->execute([
                    $id_commande,
                    $id_medicament,
                    $quantite,
                    $medicament['prix_achat']
                ]);
            }

            $pdo->commit();

            header('Location: details.php?id=' . $id_commande);
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erreur = "Erreur lors de la création : " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="content">
    <style>
        .conteneur {
            max-width: 750px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        .conteneur h2 {
            color: #198754;
        }

        .conteneur label {
            display: block;
            margin-top: 15px;
        }

        .conteneur select,
        .conteneur input {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .conteneur button {
            margin-top: 20px;
            padding: 11px 18px;
            background: #198754;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .conteneur .ligne {
            border: 1px solid #ddd;
            padding: 15px;
            margin-top: 15px;
            border-radius: 5px;
        }

        .conteneur .erreur {
            color: red;
        }

        .conteneur .retour {
            margin-left: 10px;
        }
    </style>

    <div class="conteneur">
        <h2>Créer une nouvelle commande</h2>

        <?php if ($erreur !== ''): ?>
            <p class="erreur"><?= htmlspecialchars($erreur) ?></p>
        <?php endif; ?>

        <form method="POST">
            <label>Fournisseur</label>
            <select name="id_fournisseur" required>
                <option value="">Choisir un fournisseur</option>
                <?php foreach ($fournisseurs as $f): ?>
                    <option value="<?= $f['id_fournisseur'] ?>">
                        <?= htmlspecialchars($f['nom_fournisseur']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <h3>Médicaments à commander</h3>

            <div id="lignes">
                <div class="ligne">
                    <label>Médicament</label>
                    <select name="id_medicament[]" required>
                        <option value="">Choisir un médicament</option>
                        <?php foreach ($medicaments as $m): ?>
                            <option value="<?= $m['id_medicament'] ?>">
                                <?= htmlspecialchars($m['nom_medicament']) ?>
                                (Prix achat : <?= number_format($m['prix_achat'], 2) ?> FCFA)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label>Quantité</label>
                    <input type="number" name="quantite[]" min="1" required>
                </div>
            </div>

            <button type="button" onclick="ajouterLigne()">
                + Ajouter un médicament
            </button>

            <br>

            <button type="submit">Enregistrer la commande</button>
            <a href="liste.php" class="retour">Annuler</a>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
function ajouterLigne() {
    const lignes = document.getElementById('lignes');
    const nouvelleLigne = lignes.children[0].cloneNode(true);

    nouvelleLigne.querySelector('select').selectedIndex = 0;
    nouvelleLigne.querySelector('input').value = '';

    lignes.appendChild(nouvelleLigne);
}
</script>