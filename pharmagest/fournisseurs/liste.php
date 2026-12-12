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
?>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="content">
    
    
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .conteneur {
            max-width: 1000px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h2 { color: #198754; }

        .haut {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        input {
            padding: 10px;
            width: 250px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button, .ajouter {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            background: #198754;
            color: white;
            cursor: pointer;
            text-decoration: none;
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

        .modifier { color: #0d6efd; text-decoration: none; }
        .supprimer { color: #dc3545; text-decoration: none; }

        .message {
            text-align: center;
            padding: 20px;
            color: #666;
        }
    </style> 
</head> 



<div class="conteneur">

    <div class="haut">
        <h2>Gestion des fournisseurs</h2>
        <a href="ajouter.php" class="ajouter">+ Ajouter un fournisseur</a>
    </div>

    <form method="GET">
        <input type="text" name="recherche"
               placeholder="Rechercher un fournisseur..."
               value="<?= htmlspecialchars($recherche) ?>">
        <button type="submit">Rechercher</button>
    </form>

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
                        <td>
                            <a class="modifier"
                               href="modifier.php?id=<?= $fournisseur['id_fournisseur'] ?>">
                                Modifier
                            </a>
                            |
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
    </main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>     
</div>
 