<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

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

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<style>
main.content .historique-wrap {
    max-width: 1050px;
}

main.content .historique-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

main.content .historique-header h2 {
    margin: 0;
    font-size: 1.45rem;
    font-weight: 700;
    color: #0f172a;
}

main.content .btn-nouvelle-vente {
    display: inline-flex;
    align-items: center;
    padding: 10px 16px;
    background: #198754;
    color: #ffffff;
    border-radius: 7px;
    font-size: 0.92rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.2s;
}

main.content .btn-nouvelle-vente:hover {
    background: #157347;
}

main.content .filtre-carte {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 16px 20px;
    margin-bottom: 18px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

main.content .filtre-carte label {
    font-weight: 600;
    font-size: 0.92rem;
    color: #334155;
}

main.content .filtre-carte input[type="date"] {
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 0.92rem;
    color: #0f172a;
    background: #f8fafc;
}

main.content .filtre-carte input[type="date"]:focus {
    outline: none;
    border-color: #198754;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.14);
}

main.content .btn-rechercher {
    padding: 9px 16px;
    background: #0f766e;
    color: #ffffff;
    border: none;
    border-radius: 7px;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.2s;
}

main.content .btn-rechercher:hover {
    background: #115e59;
}

main.content .btn-reinitialiser {
    padding: 8px 14px;
    background: #ffffff;
    color: #475569;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.2s;
}

main.content .btn-reinitialiser:hover {
    background: #f1f5f9;
}

main.content .tableau-carte {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    overflow-x: auto;
}

main.content .table-ventes {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.93rem;
}

main.content .table-ventes thead th {
    background: #f1f5f9;
    color: #1e293b;
    font-weight: 700;
    text-align: left;
    padding: 13px 16px;
    border-bottom: 1px solid #cbd5e1;
    white-space: nowrap;
}

main.content .table-ventes tbody td {
    padding: 12px 16px;
    border-bottom: 1px solid #e2e8f0;
    color: #334155;
    vertical-align: middle;
}

main.content .table-ventes tbody tr:last-child td {
    border-bottom: none;
}

main.content .table-ventes tbody tr:hover {
    background: #f8fafc;
}

main.content .montant-badge {
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
}

main.content .lien-details {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 6px;
    background: #ecfdf5;
    color: #157347;
    font-weight: 600;
    font-size: 0.86rem;
    text-decoration: none;
    border: 1px solid #bbf7d0;
    white-space: nowrap;
    transition: background-color 0.2s;
}

main.content .lien-details:hover {
    background: #dcfce7;
}

main.content .ligne-vide {
    text-align: center;
    color: #64748b;
    padding: 24px 16px !important;
}
</style>

<main class="content">
    <div class="historique-wrap">
        <div class="historique-header">
            <h2>Historique des ventes</h2>
            <a href="nouvelle.php" class="btn-nouvelle-vente">+ Nouvelle vente</a>
        </div>

        <form method="GET" class="filtre-carte">
            <label for="date_filtre">Filtrer par date :</label>
            <input type="date" id="date_filtre" name="date" value="<?= htmlspecialchars($date) ?>">
            <button type="submit" class="btn-rechercher">Rechercher</button>
            <a href="historique.php" class="btn-reinitialiser">Réinitialiser</a>
        </form>

        <div class="tableau-carte">
            <table class="table-ventes">
                <thead>
                    <tr>
                        <th>N° Vente</th>
                        <th>Date</th>
                        <th>Vendeur</th>
                        <th>Montant total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($ventes) > 0): ?>
                        <?php foreach ($ventes as $vente): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($vente['id_vente']) ?></td>
                                <td><?= htmlspecialchars($vente['date_vente']) ?></td>
                                <td><?= htmlspecialchars($vente['prenom'] . ' ' . $vente['nom']) ?></td>
                                <td><span class="montant-badge"><?= number_format($vente['montant_total'], 2) ?> FCFA</span></td>
                                <td>
                                    <a href="details.php?id=<?= $vente['id_vente'] ?>" class="lien-details">
                                        Voir les détails
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="ligne-vide">Aucune vente trouvée.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>