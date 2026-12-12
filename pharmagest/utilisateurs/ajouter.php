<?php
// 1. Sécurité : connexion + admin uniquement
require_once __DIR__ . '/../includes/auth_check.php';
verifierRole(['admin']);

// 2. Connexion BDD
require_once __DIR__ . '/../config/database.php';

$titrePage = 'Ajouter un utilisateur';
$erreur = '';

// Valeurs conservées en cas d'erreur de saisie
$nom = '';
$prenom = '';
$email = '';
$role = 'vendeur';
$rolesValides = ['admin', 'pharmacien', 'vendeur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $role = $_POST['role'] ?? 'vendeur';

    if ($nom === '' || $prenom === '' || $email === '' || $motDePasse === '') {
        $erreur = 'Tous les champs obligatoires doivent être remplis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'L\'adresse e-mail n\'est pas valide.';
    } elseif (!in_array($role, $rolesValides, true)) {
        $erreur = 'Le rôle sélectionné est invalide.';
    } elseif (strlen($motDePasse) < 6) {
        $erreur = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        // Vérifie si l'email existe déjà
        $check = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = :email');
        $check->execute(['email' => $email]);

        if ((int) $check->fetchColumn() > 0) {
            $erreur = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        } else {
            // Hashage sécurisé du mot de passe
            $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

            $sql = 'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role)
                    VALUES (:nom, :prenom, :email, :mot_de_passe, :role)';
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $email,
                'mot_de_passe' => $hash,
                'role' => $role,
            ]);

            header('Location: liste.php?msg=' . urlencode('Utilisateur ajouté avec succès.'));
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1>Ajouter un utilisateur</h1>
    <a href="liste.php" class="btn btn-secondary">← Retour à la liste</a>
</div>

<?php if ($erreur !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="ajouter.php" class="form">
        <div class="form-group">
            <label for="nom">Nom *</label>
            <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" required>
        </div>

        <div class="form-group">
            <label for="prenom">Prénom *</label>
            <input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($prenom) ?>" required>
        </div>

        <div class="form-group">
            <label for="email">Adresse e-mail *</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        </div>

        <div class="form-group">
            <label for="mot_de_passe">Mot de passe * (6 caractères minimum)</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required>
        </div>

        <div class="form-group">
            <label for="role">Rôle *</label>
            <select id="role" name="role">
                <option value="vendeur" <?= $role === 'vendeur' ? 'selected' : '' ?>>Vendeur</option>
                <option value="pharmacien" <?= $role === 'pharmacien' ? 'selected' : '' ?>>Pharmacien</option>
                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrateur</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Enregistrer</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';