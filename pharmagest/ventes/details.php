<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    die("Identifiant de vente invalide.");
}

// Récupérer les informations de la vente
$stmt = $pdo->prepare("
    SELECT v.*, u.nom, u.prenom
    FROM ventes v
    JOIN utilisateurs u ON v.id_utilisateur = u.id_utilisateur
    WHERE v.id_vente = ?
");
$stmt->execute([$id]);
$vente = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$vente) {
    die("Vente introuvable.");
}

// Récupérer les médicaments vendus
$stmt = $pdo->prepare("
    SELECT dv.*, m.nom_medicament
    FROM details_ventes dv
    JOIN medicaments m ON dv.id_medicament = m.id_medicament
    WHERE dv.id_vente = ?
");
$stmt->execute([$id]);
$details = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails de la vente - PharmaGest</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }

        h2 {
            color: #198754;
        }

        .total {
            font-size: 20px;
            font-weight: bold;
            margin-top: 20px;
        }

        @media print {
            button, .retour {
                display: none;
            }
        }
    </style>
</head>

<body>

<h2>Reçu de vente N° <?= htmlspecialchars($vente['id_vente']) ?></h2>

<p>
    <strong>Date :</strong>
    <?= htmlspecialchars($vente['date_vente']) ?>
</p>

<p>
    <strong>Vendeur :</strong>
    <?= htmlspecialchars($vente['prenom'] . ' ' . $vente['nom']) ?>
</p>

<h3>Médicaments vendus</h3>

<table>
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

            <td>
                <?= number_format($ligne['prix_unitaire'], 2) ?> FCFA
            </td>

            <td>
                <?= number_format(
                    $ligne['quantite'] * $ligne['prix_unitaire'],
                    2
                ) ?> FCFA
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<p class="total">
    Montant total :
    <?= number_format($vente['montant_total'], 2) ?> FCFA
</p>

<button onclick="window.print()">Imprimer le reçu</button>

<a href="historique.php" class="retour">Retour à l'historique</a>

</body>
</html>