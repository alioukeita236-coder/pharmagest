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

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
main.content .conteneur {
    width: 100%;
    max-width: none;
    margin: 0;
    background: #ffffff;
    padding: 20px 24px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    box-sizing: border-box;
}

main.content .haut {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

main.content .haut h2 {
    margin: 0;
    font-size: 1.4rem;
    font-weight: 700;
    color: #0f172a;
}

main.content .ajouter {
    display: inline-flex;
    align-items: center;
    background: #198754;
    color: #ffffff;
    padding: 9px 15px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 0.92rem;
    font-weight: 600;
    transition: background-color 0.2s;
}

main.content .ajouter:hover {
    background: #157347;
}

main.content .table-wrap {
    width: 100%;
    overflow-x: auto;
}

main.content table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.93rem;
}

main.content th,
main.content td {
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
    text-align: left;
    vertical-align: middle;
}

main.content th {
    background: #f1f5f9;
    color: #1e293b;
    font-weight: 700;
    border-bottom: 1px solid #cbd5e1;
    white-space: nowrap;
}

main.content tbody tr:last-child td {
    border-bottom: none;
}

main.content tbody tr:hover {
    background: #f8fafc;
}

main.content .statut {
    display: inline-block;
    padding: 4px 10px;
    border-radius: 999px;
    font-size: 0.82rem;
    font-weight: 600;
    white-space: nowrap;
}

main.content .en_attente {
    background: #fff3cd;
    color: #856404;
}

main.content .recue {
    background: #d1e7dd;
    color: #0f5132;
}

main.content .annulee {
    background: #f8d7da;
    color: #842029;
}

main.content .details {
    display: inline-block;
    padding: 5px 11px;
    border-radius: 6px;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    white-space: nowrap;
    transition: background-color 0.2s;
}

main.content .details:hover {
    background: #dbeafe;
}

main.content .vide {
    text-align: center;
    padding: 22px 14px;
    color: #64748b;
}
</style>

<main class="content">
    <div class="conteneur">
        <div class="haut">
            <h2>Gestion des commandes</h2>
            <a href="nouvelle.php" class="ajouter">+ Nouvelle commande</a>
        </div>

        <div class="table-wrap">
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
                                <td>#<?= htmlspecialchars($commande['id_commande']) ?></td>
                                <td><?= htmlspecialchars($commande['nom_fournisseur']) ?></td>
                                <td><?= htmlspecialchars($commande['date_commande']) ?></td>
                                <td><?= htmlspecialchars($commande['prenom'] . ' ' . $commande['nom']) ?></td>
                                <td>
                                    <span class="statut <?= htmlspecialchars($commande['statut']) ?>">
                                        <?= htmlspecialchars($commande['statut']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a class="details" href="details.php?id=<?= $commande['id_commande'] ?>">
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
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>