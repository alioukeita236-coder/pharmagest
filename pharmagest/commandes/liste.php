<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$sql = "SELECT c.id_commande, c.date_commande, c.statut,
               f.nom_fournisseur,
               u.nom, u.prenom
        FROM commandes c
        INNER JOIN fournisseurs f
            ON c.id_fournisseur = f.id_fournisseur
        INNER JOIN utilisateurs u
            ON c.id_utilisateur = u.id_utilisateur
        ORDER BY c.id_commande DESC";

$stmt = $pdo->query($sql);
$commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="content">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .conteneur {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        .haut {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        h2 { color: #198754; }

        .ajouter, button {
            background: #198754;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #198754;
            color: white;
        }

        .statut {
            padding: 5px 9px;
            border-radius: 5px;
            font-size: 13px;
        }

        .en_attente { background: #fff3cd; color: #856404; }
        .recue { background: #d1e7dd; color: #0f5132; }
        .annulee { background: #f8d7da; color: #842029; }

        .details {
            color: #0d6efd;
            text-decoration: none;
        }

        .vide {
            text-align: center;
            padding: 20px;
            color: #666;
        }
    </style>


<div class="conteneur">

    <div class="haut">
        <h2>Gestion des commandes</h2>
        <a href="nouvelle.php" class="ajouter">+ Nouvelle commande</a>
    </div>

    <table>
        <thead>
            <tr>
                <th>N°</th>
                <th>Fournisseur</th>
                <th>Date</th>
                <th>Responsable</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            <?php if (count($commandes) > 0): ?>

                <?php foreach ($commandes as $commande): ?>
                    <tr>
                        <td><?= $commande['id_commande'] ?></td>
                        <td><?= htmlspecialchars($commande['nom_fournisseur']) ?></td>
                        <td><?= htmlspecialchars($commande['date_commande']) ?></td>
                        <td>
                            <?= htmlspecialchars($commande['prenom'] . ' ' . $commande['nom']) ?>
                        </td>
                        <td>
                            <span class="statut <?= htmlspecialchars($commande['statut']) ?>">
                                <?= htmlspecialchars($commande['statut']) ?>
                            </span>
                        </td>
                        <td>
                            <a class="details"
                               href="details.php?id=<?= $commande['id_commande'] ?>">
                                Voir les détails
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>
                <tr>
                    <td colspan="6" class="vide">Aucune commande enregistrée.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

</div>

</body>
</html>