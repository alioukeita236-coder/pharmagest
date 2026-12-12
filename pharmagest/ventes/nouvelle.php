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

<style>
main.content .vente-wrap {
    max-width: 860px;
}

main.content h2 {
    margin: 0 0 18px;
    font-size: 1.45rem;
    font-weight: 700;
    color: #0f172a;
}

main.content .alerte-erreur {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
    border-left: 4px solid #dc2626;
    border-radius: 8px;
    padding: 12px 16px;
    margin-bottom: 18px;
    font-size: 0.92rem;
    font-weight: 500;
}

main.content .vente-carte {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 22px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
}

main.content #lignes {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

main.content .ligne {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 150px auto;
    gap: 14px;
    align-items: end;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px;
}

main.content .champ-bloc {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}

main.content .ligne label {
    font-size: 0.86rem;
    font-weight: 600;
    color: #334155;
}

main.content .ligne select,
main.content .ligne input[type="number"] {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 0.94rem;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
    transition: border-color 0.2s, box-shadow 0.2s;
}

main.content .ligne select:focus,
main.content .ligne input[type="number"]:focus {
    outline: none;
    border-color: #198754;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.14);
}

main.content .btn-suppr-ligne {
    padding: 10px 12px;
    border: 1px solid #fecaca;
    background: #ffffff;
    color: #dc2626;
    border-radius: 7px;
    font-size: 0.86rem;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: background-color 0.2s, color 0.2s;
}

main.content .btn-suppr-ligne:hover:not(:disabled) {
    background: #fef2f2;
}

main.content .btn-suppr-ligne:disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

main.content .btn-ajouter-ligne {
    margin-top: 14px;
    padding: 9px 14px;
    border: 1px dashed #198754;
    background: #f0fdf4;
    color: #157347;
    border-radius: 7px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.2s;
}

main.content .btn-ajouter-ligne:hover {
    background: #dcfce7;
}

main.content .vente-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 22px;
    padding-top: 16px;
    border-top: 1px solid #e2e8f0;
    flex-wrap: wrap;
}

main.content .btn-valider-vente {
    padding: 11px 20px;
    background: #198754;
    color: #ffffff;
    border: none;
    border-radius: 7px;
    font-size: 0.95rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.2s;
}

main.content .btn-valider-vente:hover {
    background: #157347;
}

main.content .btn-annuler-vente {
    padding: 10px 16px;
    background: #ffffff;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 0.92rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.2s;
}

main.content .btn-annuler-vente:hover {
    background: #f1f5f9;
}

@media (max-width: 768px) {
    main.content .ligne {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="content">
    <div class="vente-wrap">
        <h2>Enregistrer une nouvelle vente</h2>

        <?php if ($erreur !== ''): ?>
            <div class="alerte-erreur">
                <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="vente-carte">
            <div id="lignes">
                <div class="ligne">
                    <div class="champ-bloc">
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
                    </div>

                    <div class="champ-bloc">
                        <label>Quantité :</label>
                        <input type="number" name="quantite[]" min="1" required>
                    </div>

                    <button type="button" class="btn-suppr-ligne" onclick="supprimerLigne(this)" disabled>
                        Retirer
                    </button>
                </div>
            </div>

            <button type="button" class="btn-ajouter-ligne" onclick="ajouterLigne()">
                + Ajouter un médicament
            </button>

            <div class="vente-actions">
                <button type="submit" class="btn-valider-vente">Enregistrer la vente</button>
                <a href="historique.php" class="btn-annuler-vente">Annuler</a>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
function mettreAJourBoutonsSuppression() {
    const lignes = document.querySelectorAll('#lignes .ligne');
    lignes.forEach((ligne) => {
        const btn = ligne.querySelector('.btn-suppr-ligne');
        if (btn) {
            btn.disabled = (lignes.length <= 1);
        }
    });
}

function ajouterLigne() {
    const lignes = document.getElementById('lignes');
    const nouvelleLigne = lignes.children[0].cloneNode(true);

    nouvelleLigne.querySelector('select').selectedIndex = 0;
    nouvelleLigne.querySelector('input').value = '';

    lignes.appendChild(nouvelleLigne);
    mettreAJourBoutonsSuppression();
}

function supprimerLigne(bouton) {
    const lignes = document.querySelectorAll('#lignes .ligne');
    if (lignes.length > 1) {
        bouton.closest('.ligne').remove();
        mettreAJourBoutonsSuppression();
    }
}
</script>