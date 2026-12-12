<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$id = $_GET['id'] ?? 0;

// Récupérer les informations de la commande
$requete = $pdo->prepare("
    SELECT c.*, f.nom_fournisseur, u.nom, u.prenom
    FROM commandes c
    JOIN fournisseurs f ON c.id_fournisseur = f.id_fournisseur
    JOIN utilisateurs u ON c.id_utilisateur = u.id_utilisateur
    WHERE c.id_commande = ?
");
$requete->execute([$id]);
$commande = $requete->fetch(PDO::FETCH_ASSOC);

if (!$commande) {
    die("Commande introuvable.");
}

// Récupérer les médicaments de la commande
$requete = $pdo->prepare("
    SELECT dc.*, m.nom_medicament
    FROM details_commandes dc
    JOIN medicaments m ON dc.id_medicament = m.id_medicament
    WHERE dc.id_commande = ?
");
$requete->execute([$id]);
$details = $requete->fetchAll(PDO::FETCH_ASSOC);

$total = 0;

foreach ($details as $ligne) {
    $total += $ligne['quantite'] * $ligne['prix_unitaire'];
}
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<h2>Détails de la commande N° <?= htmlspecialchars($commande['id_commande']) ?></h2>

<p><strong>Fournisseur :</strong>
    <?= htmlspecialchars($commande['nom_fournisseur']) ?>
</p>

<p><strong>Date :</strong>
    <?= htmlspecialchars($commande['date_commande']) ?>
</p>

<p><strong>Responsable :</strong>
    <?= htmlspecialchars($commande['prenom'] . ' ' . $commande['nom']) ?>
</p>

<p><strong>Statut :</strong>
    <?= htmlspecialchars($commande['statut']) ?>
</p>

<h3>Médicaments commandés</h3>

<table border="1" cellpadding="10">
    <tr>
        <th>Médicament</th>
        <th>Quantité</th>
        <th>Prix unitaire</th>
        <th>Sous-total</th>
    </tr>

    <?php foreach ($details as $ligne): ?>
        <tr>
            <td><?= htmlspecialchars($ligne['nom_medicament']) ?></td>
            <td><?= htmlspecialchars($ligne['quantite']) ?></td>
            <td><?= number_format($ligne['prix_unitaire'], 2) ?> FCFA</td>
            <td><?= number_format($ligne['quantite'] * $ligne['prix_unitaire'], 2) ?> FCFA</td>
        </tr>
    <?php endforeach; ?>
</table>


<h3>Total : <?= number_format($total, 2) ?> FCFA</h3>

<?php if ($commande['statut'] === 'en_attente'): ?>
    <form action="recevoir.php" method="POST">
        <input type="hidden" name="id_commande"
               value="<?= htmlspecialchars($commande['id_commande']) ?>">
        <button type="submit">Marquer comme reçue</button>
    </form>
<?php endif; ?>

<br>
<a href="liste.php">Retour à la liste des commandes</a>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>