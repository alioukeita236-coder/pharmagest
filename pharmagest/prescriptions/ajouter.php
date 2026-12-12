<?php
// 1. Sécurité : connexion obligatoire
require_once __DIR__ . '/../includes/auth_check.php';

// 2. Connexion BDD
require_once __DIR__ . '/../config/database.php';

$titrePage = 'Nouvelle prescription';
$erreur = '';

// Récupère la liste des médicaments pour les lignes de prescription
$medicaments = $pdo->query('SELECT id_medicament, nom_medicament FROM medicaments ORDER BY nom_medicament ASC')->fetchAll(PDO::FETCH_ASSOC);

$nomPatient = '';
$nomMedecin = '';
$datePrescription = date('Y-m-d');
$remarque = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomPatient = trim($_POST['nom_patient'] ?? '');
    $nomMedecin = trim($_POST['nom_medecin'] ?? '');
    $datePrescription = $_POST['date_prescription'] ?? date('Y-m-d');
    $remarque = trim($_POST['remarque'] ?? '');

    $idsMed = $_POST['id_medicament'] ?? [];
    $quantites = $_POST['quantite'] ?? [];
    $posologies = $_POST['posologie'] ?? [];

    // Construit uniquement les lignes valides (médicament choisi et quantité > 0)
    $lignes = [];
    foreach ($idsMed as $i => $idMedRaw) {
        $idMed = (int) $idMedRaw;
        $qte = isset($quantites[$i]) ? (int) $quantites[$i] : 0;
        $poso = trim($posologies[$i] ?? '');

        if ($idMed > 0 && $qte > 0) {
            $lignes[] = [
                'id_medicament' => $idMed,
                'quantite' => $qte,
                'posologie' => $poso,
            ];
        }
    }

    if ($nomPatient === '' || $nomMedecin === '' || $datePrescription === '') {
        $erreur = 'Veuillez renseigner le nom du patient, le nom du médecin et la date.';
    } elseif (empty($lignes)) {
        $erreur = 'Veuillez ajouter au moins un médicament avec une quantité supérieure à 0.';
    } else {
        try {
            // Transaction pour garantir l'insertion complète (prescription + détails)
            $pdo->beginTransaction();

            $sqlPresc = 'INSERT INTO prescriptions (nom_patient, nom_medecin, date_prescription, id_utilisateur, remarque)
                         VALUES (:nom_patient, :nom_medecin, :date_prescription, :id_utilisateur, :remarque)';
            $stmtPresc = $pdo->prepare($sqlPresc);
            $stmtPresc->execute([
                'nom_patient' => $nomPatient,
                'nom_medecin' => $nomMedecin,
                'date_prescription' => $datePrescription,
                'id_utilisateur' => (int) $_SESSION['utilisateur_id'],
                'remarque' => $remarque !== '' ? $remarque : null,
            ]);

            $idPrescription = (int) $pdo->lastInsertId();

            $sqlDetail = 'INSERT INTO details_prescriptions (id_prescription, id_medicament, quantite, posologie)
                          VALUES (:id_prescription, :id_medicament, :quantite, :posologie)';
            $stmtDetail = $pdo->prepare($sqlDetail);

            foreach ($lignes as $ligne) {
                $stmtDetail->execute([
                    'id_prescription' => $idPrescription,
                    'id_medicament' => $ligne['id_medicament'],
                    'quantite' => $ligne['quantite'],
                    'posologie' => $ligne['posologie'] !== '' ? $ligne['posologie'] : null,
                ]);
            }

            $pdo->commit();
            header('Location: liste.php?msg=' . urlencode('Prescription enregistrée avec succès.'));
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erreur = 'Erreur lors de l\'enregistrement de la prescription.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1>Nouvelle prescription</h1>
    <a href="liste.php" class="btn btn-secondary">← Retour à la liste</a>
</div>

<?php if ($erreur !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="ajouter.php" class="form">
        <div class="form-group">
            <label for="nom_patient">Nom du patient *</label>
            <input type="text" id="nom_patient" name="nom_patient" value="<?= htmlspecialchars($nomPatient) ?>" required>
        </div>

        <div class="form-group">
            <label for="nom_medecin">Nom du médecin *</label>
            <input type="text" id="nom_medecin" name="nom_medecin" value="<?= htmlspecialchars($nomMedecin) ?>" required>
        </div>

        <div class="form-group">
            <label for="date_prescription">Date de prescription *</label>
            <input type="date" id="date_prescription" name="date_prescription" value="<?= htmlspecialchars($datePrescription) ?>" required>
        </div>

        <div class="form-group">
            <label for="remarque">Remarque</label>
            <textarea id="remarque" name="remarque" rows="2"><?= htmlspecialchars($remarque) ?></textarea>
        </div>

        <h3>Médicaments prescrits</h3>
        <?php for ($ligneIndex = 0; $ligneIndex < 3; $ligneIndex++): ?>
            <div class="ligne-prescription">
                <div class="form-group">
                    <label>Médicament</label>
                    <select name="id_medicament[]">
                        <option value="">-- Choisir un médicament --</option>
                        <?php foreach ($medicaments as $med): ?>
                            <option value="<?= (int) $med['id_medicament'] ?>">
                                <?= htmlspecialchars($med['nom_medicament']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Quantité</label>
                    <input type="number" name="quantite[]" min="1" placeholder="Ex: 2">
                </div>

                <div class="form-group">
                    <label>Posologie</label>
                    <input type="text" name="posologie[]" placeholder="Ex: 1 comprimé matin et soir">
                </div>
            </div>
        <?php endfor; ?>

        <button type="submit" class="btn btn-primary">Enregistrer la prescription</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';