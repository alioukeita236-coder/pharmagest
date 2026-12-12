<?php
// 1. Sécurité : vérifie que l'utilisateur est bien connecté
require_once __DIR__ . '/includes/auth_check.php';

// 2. Connexion à la base de données ($pdo)
$configPath = __DIR__ . '/config/database.php';
if (!file_exists($configPath)) {
    die('Fichier config/database.php introuvable. Récupérez-le auprès de la Personne 1.');
}
require_once $configPath;

// Titre de la page utilisé dans header.php
$titrePage = 'Tableau de bord';

// --- STATISTIQUES ---

// Nombre total de médicaments enregistrés
$nbMedicaments = (int) $pdo->query('SELECT COUNT(*) FROM medicaments')->fetchColumn();

// Nombre de ventes effectuées aujourd'hui
$stmtVentesJour = $pdo->prepare('SELECT COUNT(*) FROM ventes WHERE DATE(date_vente) = CURDATE()');
$stmtVentesJour->execute();
$nbVentesJour = (int) $stmtVentesJour->fetchColumn();

// Chiffre d'affaires du jour (somme des montant_total du jour)
$stmtCaJour = $pdo->prepare('SELECT COALESCE(SUM(montant_total), 0) FROM ventes WHERE DATE(date_vente) = CURDATE()');
$stmtCaJour->execute();
$caJour = (float) $stmtCaJour->fetchColumn();

// Nombre total de fournisseurs
$nbFournisseurs = (int) $pdo->query('SELECT COUNT(*) FROM fournisseurs')->fetchColumn();

// --- ALERTES STOCK ET PÉREMPTION ---

// Médicaments dont le stock est inférieur ou égal au seuil d'alerte
$sqlStockFaible = 'SELECT id_medicament, nom_medicament, quantite_stock, seuil_alerte
                   FROM medicaments
                   WHERE quantite_stock <= seuil_alerte
                   ORDER BY quantite_stock ASC';
$stocksFaibles = $pdo->query($sqlStockFaible)->fetchAll(PDO::FETCH_ASSOC);

// Médicaments déjà périmés ou qui périment dans les 90 jours
$sqlPeremption = 'SELECT id_medicament, nom_medicament, date_peremption, quantite_stock
                  FROM medicaments
                  WHERE date_peremption IS NOT NULL
                    AND date_peremption <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
                  ORDER BY date_peremption ASC';
$alertesPeremption = $pdo->query($sqlPeremption)->fetchAll(PDO::FETCH_ASSOC);

// 3. Inclusion de l'interface commune
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="page-header">
    <h1>Tableau de bord</h1>
    <p>Vue d'ensemble de l'activité de la pharmacie et alertes prioritaires.</p>
</div>

<!-- Cartes de statistiques -->
<section class="stats-grid">
    <div class="stat-card">
        <h3>Médicaments</h3>
        <p class="stat-value"><?= $nbMedicaments ?></p>
        <span class="stat-label">Références en catalogue</span>
    </div>

    <div class="stat-card">
        <h3>Ventes du jour</h3>
        <p class="stat-value"><?= $nbVentesJour ?></p>
        <span class="stat-label">Tickets enregistrés aujourd'hui</span>
    </div>

    <div class="stat-card">
        <h3>Chiffre d'affaires du jour</h3>
        <p class="stat-value"><?= number_format($caJour, 2, ',', ' ') ?> FCFA</p>
        <span class="stat-label">Total des ventes du jour</span>
    </div>

    <div class="stat-card">
        <h3>Fournisseurs</h3>
        <p class="stat-value"><?= $nbFournisseurs ?></p>
        <span class="stat-label">Partenaires enregistrés</span>
    </div>
</section>

<!-- Alertes stock faible et péremption -->
<section class="alerts-grid">
    <!-- Bloc stock faible -->
    <div class="card">
        <h2>Alertes stock faible</h2>
        <?php if (empty($stocksFaibles)): ?>
            <p class="empty-msg">Aucun médicament en stock faible.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Médicament</th>
                        <th>Stock</th>
                        <th>Seuil</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stocksFaibles as $med): ?>
                        <tr>
                            <td><?= htmlspecialchars($med['nom_medicament']) ?></td>
                            <td><strong class="badge-danger"><?= (int) $med['quantite_stock'] ?></strong></td>
                            <td><?= (int) $med['seuil_alerte'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Bloc péremption -->
    <div class="card">
        <h2>Alertes péremption (≤ 90 jours / périmés)</h2>
        <?php if (empty($alertesPeremption)): ?>
            <p class="empty-msg">Aucune alerte de péremption proche.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Médicament</th>
                        <th>Date péremption</th>
                        <th>État</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $aujourdhui = date('Y-m-d');
                    foreach ($alertesPeremption as $item):
                        $estPerime = ($item['date_peremption'] < $aujourdhui);
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($item['nom_medicament']) ?></td>
                            <td><?= htmlspecialchars($item['date_peremption']) ?></td>
                            <td>
                                <?php if ($estPerime): ?>
                                    <span class="badge-danger">Périmé</span>
                                <?php else: ?>
                                    <span class="badge-warning">Bientôt périmé</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<?php
// 4. Pied de page commun
require_once __DIR__ . '/includes/footer.php';