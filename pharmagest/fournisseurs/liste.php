<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$recherche = trim($_GET['recherche'] ?? '');

$sql = "SELECT * FROM fournisseurs";
$params = [];

if ($recherche !== '') {
    $sql .= " WHERE nom_fournisseur LIKE :recherche";
    $params['recherche'] = "%$recherche%";
}

$sql .= " ORDER BY id_fournisseur DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$fournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    margin-bottom: 16px;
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
    padding: 9px 15px;
    border-radius: 7px;
    background: #198754;
    color: #ffffff;
    font-size: 0.92rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.2s;
}

main.content .ajouter:hover {
    background: #157347;
}

main.content .barre-recherche {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 14px;
    margin-bottom: 18px;
}

main.content .barre-recherche input[type="text"] {
    padding: 9px 12px;
    width: 260px;
    max-width: 100%;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 0.92rem;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
}

main.content .barre-recherche input[type="text"]:focus {
    outline: none;
    border-color: #198754;
    box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.14);
}

main.content .btn-rechercher {
    padding: 9px 15px;
    border: none;
    border-radius: 7px;
    background: #0f766e;
    color: #ffffff;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.2s;
}

main.content .btn-rechercher:hover {
    background: #115e59;
}

main.content .btn-reset {
    padding: 8px 13px;
    border-radius: 7px;
    background: #ffffff;
    color: #475569;
    border: 1px solid #cbd5e1;
    font-size: 0.9rem;
    font-weight: 600;
    text-decoration: none;
    transition: background-color 0.2s;
}

main.content .btn-reset:hover {
    background: #f1f5f9;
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

main.content .actions-cell {
    white-space: nowrap;
}

main.content .modifier {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 6px;
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    margin-right: 6px;
}

main.content .modifier:hover {
    background: #dbeafe;
}

main.content .supprimer {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 6px;
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
}

main.content .supprimer:hover {
    background: #fee2e2;
}

main.content .message {
    text-align: center;
    padding: 22px 14px;
    color: #64748b;
}
</style>

<main class="content">
    <div class="conteneur">
        <div class="haut">
            <h2>Gestion des fournisseurs</h2>
            <a href="ajouter.php" class="ajouter">+ Ajouter un fournisseur</a>
        </div>

        <form method="GET" class="barre-recherche">
            <input type="text" name="recherche"
                   placeholder="Rechercher un fournisseur..."
                   value="<?= htmlspecialchars($recherche) ?>">
            <button type="submit" class="btn-rechercher">Rechercher</button>
            <?php if ($recherche !== ''): ?>
                <a href="liste.php" class="btn-reset">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom du fournisseur</th>
                        <th>Téléphone</th>
                        <th>Email</th>
                        <th>Adresse</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (count($fournisseurs) > 0): ?>
                        <?php foreach ($fournisseurs as $fournisseur): ?>
                            <tr>
                                <td><?= htmlspecialchars($fournisseur['nom_fournisseur']) ?></td>
                                <td><?= htmlspecialchars($fournisseur['telephone'] ?? '') ?></td>
                                <td><?= htmlspecialchars($fournisseur['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars($fournisseur['adresse'] ?? '') ?></td>
                                <td class="actions-cell">
                                    <a class="modifier"
                                       href="modifier.php?id=<?= $fournisseur['id_fournisseur'] ?>">
                                        Modifier
                                    </a>
                                    <a class="supprimer"
                                       href="supprimer.php?id=<?= $fournisseur['id_fournisseur'] ?>"
                                       onclick="return confirm('Voulez-vous vraiment supprimer ce fournisseur ?')">
                                        Supprimer
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="message">
                                Aucun fournisseur trouvé.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>