<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$erreur = '';

$medicaments = $pdo->query(
    "SELECT id_medicament, nom_medicament, prix_vente, quantite_stock
     FROM medicaments
     ORDER BY nom_medicament"
)->fetchAll(PDO::FETCH_ASSOC);

// Récupère l'ID utilisateur selon la clé enregistrée en session (utilisateur_id en priorité)
$id_utilisateur = $_SESSION['utilisateur_id']
    ?? $_SESSION['id_utilisateur']
    ?? $_SESSION['user_id']
    ?? ($_SESSION['utilisateur']['id_utilisateur'] ?? ($_SESSION['utilisateur']['id'] ?? null));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = $_POST['id_medicament'] ?? [];
    $quantites = $_POST['quantite'] ?? [];

    if (!$id_utilisateur) {
        $erreur = "Session utilisateur introuvable. Veuillez vous reconnecter.";
    } elseif (empty($ids) || empty($quantites) || count($ids) !== count($quantites)) {
        $erreur = "Veuillez sélectionner au moins un médicament.";
    } else {
        try {
            $pdo->beginTransaction();

            $total = 0;
            $lignes = [];

            foreach ($ids as $index => $id) {
                $id = filter_var($id, FILTER_VALIDATE_INT);
                $quantite = filter_var($quantites[$index] ?? null, FILTER_VALIDATE_INT);

                if (!$id || !$quantite || $quantite < 1) {
                    throw new Exception("Médicament ou quantité invalide.");
                }

                $stmt = $pdo->prepare(
                    "SELECT prix_vente, quantite_stock
                     FROM medicaments
                     WHERE id_medicament = ?
                     FOR UPDATE"
                );
                $stmt->execute([$id]);
                $medicament = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$medicament) {
                    throw new Exception("Médicament introuvable.");
                }

                if ($quantite > $medicament['quantite_stock']) {
                    throw new Exception("Stock insuffisant pour un médicament.");
                }

                $prix = $medicament['prix_vente'];
                $total += $prix * $quantite;

                $lignes[] = [
                    'id' => $id,
                    'quantite' => $quantite,
                    'prix' => $prix
                ];
            }

            $stmt = $pdo->prepare(
                "INSERT INTO ventes (id_utilisateur, date_vente, montant_total)
                 VALUES (?, NOW(), ?)"
            );
            $stmt->execute([$id_utilisateur, $total]);

            $id_vente = $pdo->lastInsertId();

            $detail = $pdo->prepare(
                "INSERT INTO details_ventes
                 (id_vente, id_medicament, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?)"
            );

            $stock = $pdo->prepare(
                "UPDATE medicaments
                 SET quantite_stock = quantite_stock - ?
                 WHERE id_medicament = ?"
            );

            $mouvement = $pdo->prepare(
                "INSERT INTO mouvements_stock
                 (id_medicament, id_utilisateur, type_mouvement, quantite, motif)
                 VALUES (?, ?, 'sortie', ?, ?)"
            );

            foreach ($lignes as $ligne) {
                $detail->execute([
                    $id_vente,
                    $ligne['id'],
                    $ligne['quantite'],
                    $ligne['prix']
                ]);

                $stock->execute([
                    $ligne['quantite'],
                    $ligne['id']
                ]);

                $mouvement->execute([
                    $ligne['id'],
                    $id_utilisateur,
                    $ligne['quantite'],
                    "Vente N° " . $id_vente
                ]);
            }

            $pdo->commit();

            header('Location: details.php?id=' . $id_vente);
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $erreur = "Erreur : " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="content">
    <h2>Enregistrer une nouvelle vente</h2>

    <?php if ($erreur !== ''): ?>
        <p style="color:red;">
            <?= htmlspecialchars($erreur) ?>
        </p>
    <?php endif; ?>

    <form method="POST">
        <div id="lignes">
            <div class="ligne">
                <label>Médicament :</label>

                <select name="id_medicament[]" required>
                    <option value="">Choisir un médicament</option>

                    <?php foreach ($medicaments as $m): ?>
                        <option value="<?= $m['id_medicament'] ?>">
                            <?= htmlspecialchars($m['nom_medicament']) ?>
                            - <?= number_format($m['prix_vente'], 2) ?> FCFA
                            (Stock : <?= $m['quantite_stock'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Quantité :</label>
                <input type="number" name="quantite[]" min="1" required>
            </div>
        </div>

        <button type="button" onclick="ajouterLigne()">
            + Ajouter un médicament
        </button>

        <br><br>

        <button type="submit">Enregistrer la vente</button>

        <a href="historique.php">Annuler</a>
    </form>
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