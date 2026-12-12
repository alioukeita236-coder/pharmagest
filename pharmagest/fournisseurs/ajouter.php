<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom_fournisseur'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');

    if ($nom === '') {
        $erreur = "Le nom du fournisseur est obligatoire.";
    } else {
        $sql = "INSERT INTO fournisseurs
                (nom_fournisseur, telephone, email, adresse)
                VALUES (:nom, :telephone, :email, :adresse)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'nom' => $nom,
            'telephone' => $telephone,
            'email' => $email,
            'adresse' => $adresse
        ]);

        header('Location: liste.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un fournisseur</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 30px;
        }

        .conteneur {
            max-width: 550px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        h2 { color: #198754; }

        label {
            display: block;
            margin-top: 15px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        button {
            margin-top: 20px;
            padding: 11px 18px;
            background: #198754;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        a { margin-left: 10px; }

        .erreur { color: red; }
    </style>
</head>
<body>

<div class="conteneur">
    <h2>Ajouter un fournisseur</h2>

    <?php if ($erreur !== ''): ?>
        <p class="erreur"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Nom du fournisseur *</label>
        <input type="text" name="nom_fournisseur" required>

        <label>Téléphone</label>
        <input type="text" name="telephone">

        <label>Email</label>
        <input type="email" name="email">

        <label>Adresse</label>
        <input type="text" name="adresse">

        <button type="submit">Enregistrer</button>
        <a href="liste.php">Annuler</a>
    </form>
</div>

</body>
</html>