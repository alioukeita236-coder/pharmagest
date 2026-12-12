<?php
// Démarre la session si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si l'utilisateur est déjà connecté, on l'envoie directement au tableau de bord
if (isset($_SESSION['utilisateur_id'])) {
    header('Location: ../dashboard.php');
    exit;
}

// Charge la connexion PDO ($pdo) fournie par la Personne 1
$configPath = __DIR__ . '/../config/database.php';
if (!file_exists($configPath)) {
    die('Fichier config/database.php introuvable. Récupérez-le auprès de la Personne 1.');
}
require_once $configPath;

$erreur = '';
$email = '';

// Traitement du formulaire lors de la soumission en POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $motDePasse === '') {
        $erreur = 'Veuillez renseigner votre adresse e-mail et votre mot de passe.';
    } else {
        // Requête préparée pour récupérer l'utilisateur par son email
        $sql = 'SELECT id_utilisateur, nom, prenom, email, mot_de_passe, role FROM utilisateurs WHERE email = :email LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['email' => $email]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        // Vérifie que l'utilisateur existe et que le mot de passe correspond au hash en base
        if ($utilisateur && password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            // Régénère l'ID de session pour plus de sécurité
            session_regenerate_id(true);

            // Stocke les informations utiles dans la session
            $_SESSION['utilisateur_id'] = (int) $utilisateur['id_utilisateur'];
            $_SESSION['nom'] = $utilisateur['nom'];
            $_SESSION['prenom'] = $utilisateur['prenom'];
            $_SESSION['email'] = $utilisateur['email'];
            $_SESSION['role'] = $utilisateur['role'];

            header('Location: ../dashboard.php');
            exit;
        } else {
            $erreur = 'Adresse e-mail ou mot de passe incorrect.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - PharmaGest</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-box">
        <h1 class="login-brand">
    <svg width="34" height="34" viewBox="0 0 24 24" aria-hidden="true">
        <rect x="2" y="2" width="20" height="20" rx="5" fill="#1b8a4b"/>
        <path d="M10.2 6h3.6v4.2H18v3.6h-4.2V18h-3.6v-4.2H6v-3.6h4.2V6z" fill="#ffffff"/>
    </svg>
    <span>PharmaGest</span>
</h1>
        <p class="subtitle">Connexion à l'application de gestion de pharmacie</p>

        <?php if ($erreur !== ''): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="form-login">
            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email) ?>"
                    placeholder="ex: admin@pharmagest.ml"
                    required
                >
            </div>

            <div class="form-group">
                <label for="mot_de_passe">Mot de passe</label>
                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    placeholder="Votre mot de passe"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary">Se connecter</button>
        </form>
    </div>
</body>
</html>