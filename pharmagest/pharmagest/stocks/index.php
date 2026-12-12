<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

// Les colonnes que l'on veut pour les 3 listes (DATEDIFF = nombre de jours entre deux dates)
$colonnes = "id_medicament, nom_medicament, quantite_stock, seuil_alerte, date_peremption,
             DATEDIFF(date_peremption, CURDATE()) AS jours_restants";

// 1) Stocks faibles
$stock_faible = $pdo->query("SELECT $colonnes FROM medicaments
                             WHERE quantite_stock <= seuil_alerte
                             ORDER BY quantite_stock")->fetchAll();

// 2) Médicaments déjà périmés
$perimes = $pdo->query("SELECT $colonnes FROM medicaments
                        WHERE date_peremption < CURDATE()
                        ORDER BY date_peremption")->fetchAll();

// 3) Médicaments qui périment dans les 90 prochains jours
$bientot = $pdo->query("SELECT $colonnes FROM medicaments
                        WHERE date_peremption >= CURDATE()
                          AND date_peremption <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
                        ORDER BY date_peremption")->fetchAll();

// Fonction qui affiche un tableau (on l'utilise 3 fois)
function afficherTableau($lignes) {
    if (count($lignes) === 0) {
        echo '<p class="vide">Aucun médicament dans cette liste.</p>';
        return;
    }

    echo '<table class="table"><thead><tr>';
    echo '<th>Médicament</th><th>Stock</th><th>Seuil</th><th>Péremption</th><th>Jours restants</th><th>Action</th>';
    echo '</tr></thead><tbody>';

    foreach ($lignes as $m) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($m['nom_medicament']) . '</td>';
        echo '<td>' . $m['quantite_stock'] . '</td>';
        echo '<td>' . $m['seuil_alerte'] . '</td>';
        echo '<td>' . $m['date_peremption'] . '</td>';
        echo '<td>' . $m['jours_restants'] . '</td>';
        echo '<td><a href="mouvement.php?id=' . $m['id_medicament'] . '" class="btn btn-modifier">Faire un mouvement</a></td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
}

require_once "../includes/header.php";
require_once "../includes/sidebar.php";
?>

<div class="contenu">
    <h1 class="page-title">Gestion des stocks</h1>

    <div class="barre-actions">
        <a href="mouvement.php" class="btn btn-ajouter">+ Entrée / sortie de stock</a>
        <a href="historique.php" class="btn">Voir l'historique</a>
    </div>

    <div class="section">
        <h2>Stocks faibles (<?= count($stock_faible) ?>)</h2>
        <?php afficherTableau($stock_faible); ?>
    </div>

    <div class="section">
        <h2>Médicaments périmés (<?= count($perimes) ?>)</h2>
        <?php afficherTableau($perimes); ?>
    </div>

    <div class="section">
        <h2>Bientôt périmés, dans moins de 90 jours (<?= count($bientot) ?>)</h2>
        <?php afficherTableau($bientot); ?>
    </div>
</div>

<?php require_once "../includes/footer.php"; ?>