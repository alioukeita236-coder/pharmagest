<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$date = $_GET['date'] ?? '';

$sql = "
    SELECT v.id_vente, v.date_vente, v.montant_total,
           u.nom, u.prenom
    FROM ventes v
    JOIN utilisateurs u ON v.id_utilisateur = u.id_utilisateur
";

if ($date !== '') {
    $sql .= " WHERE DATE(v.date_vente) = ?";
}

$sql .= " ORDER BY v.date_vente DESC";

$stmt = $pdo->prepare($sql);

if ($date !== '') {
    $stmt->execute([$date]);
} else {
    $stmt->execute();
}

$ventes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';
?>
<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="content">
   
    <!-- Le reste de ton formulaire / tableau ici -->

<h2>Historique des ventes</h2>

<form method="GET">
    <label>Filtrer par date :</label>
    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
    <button type="submit">Rechercher</button>
    <a href="historique.php">Réinitialiser</a>
</form>


<br>

<a href="nouvelle.php">+ Nouvelle vente</a>

<br><br>

<table border="1" cellpadding="10">
    <tr>
        <th>N° Vente</th>
        <th>Date</th>
        <th>Vendeur</th>
        <th>Montant total</th>
        <th>Action</th>
    </tr>

    <?php if (count($ventes) > 0): ?>
        <?php foreach ($ventes as $vente): ?>
            <tr>
                <td><?= htmlspecialchars($vente['id_vente']) ?></td>

                <td><?= htmlspecialchars($vente['date_vente']) ?></td>

                <td>
                    <?= htmlspecialchars($vente['prenom'] . ' ' . $vente['nom']) ?>
                </td>

                <td>
                    <?= number_format($vente['montant_total'], 2) ?> FCFA
                </td>

                <td>
                    <a href="details.php?id=<?= $vente['id_vente'] ?>">
                        Voir les détails
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="5">Aucune vente trouvée.</td>
        </tr>
    <?php endif; ?>

</table>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>