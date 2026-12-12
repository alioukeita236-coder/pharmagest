<?php
// 1. Sécurité : connexion + admin uniquement
require_once __DIR__ . '/../includes/auth_check.php';
verifierRole(['admin']);

// 2. Connexion BDD
require_once __DIR__ . '/../config/database.php';

$titrePage = 'Modifier un utilisateur';
$erreur = '';
$rolesValides = ['admin', 'pharmacien', 'vendeur'];

// Récupère l'ID passé dans l'URL (?id=...)
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: liste.php?err=' . urlencode('Identifiant utilisateur invalide.'));
    exit;
}

// Charge l'utilisateur existant
$stmt = $pdo->prepare('SELECT id_utilisateur, nom, prenom, email, role FROM utilisateurs WHERE id_utilisateur = :id');
$stmt->execute(['id' => $id]);
$utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$utilisateur) {
    header('Location: liste.php?err=' . urlencode('Utilisateur introuvable.'));
    exit;
}

$nom = $utilisateur['nom'];
$prenom = $utilisateur['prenom'];
$email = $utilisateur['email'];
$role = $utilisateur['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'vendeur';
    $nouveauMotDePasse = $_POST['mot_de_passe'] ?? '';

    if ($nom === '' || $prenom === '' || $email === '') {
        $erreur = 'Le nom, le prénom et l\'e-mail sont obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'L\'adresse e-mail n\'est pas valide.';
    } elseif (!in_array($role, $rolesValides, true)) {
        $erreur = 'Le rôle sélectionné est invalide.';
    } elseif ($nouveauMotDePasse !== '' && strlen($nouveauMotDePasse) < 6) {
        $erreur = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
    } else {
        // Vérifie que l'email n'est pas déjà pris par un autre utilisateur
        $check = $pdo->prepare('SELECT COUNT(*) FROM utilisateurs WHERE email = :email AND id_utilisateur != :id');
        $check->execute(['email' => $email, 'id' => $id]);

        if ((int) $check->fetchColumn() > 0) {
            $erreur = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        } else {
            if ($nouveauMotDePasse !== '') {
                // Mise à jour avec un nouveau mot de passe hashé
                $hash = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);
                $sql = 'UPDATE utilisateurs
                        SET nom = :nom, prenom = :prenom, email = :email, role = :role, mot_de_passe = :mdp
                        WHERE id_utilisateur = :id';
                $params = [
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'role' => $role,
                    'mdp' => $hash,
                    'id' => $id,
                ];
            } else {
                // Mise à jour sans changer le mot de passe
                $sql = 'UPDATE utilisateurs
                        SET nom = :nom, prenom = :prenom, email = :email, role = :role
                        WHERE id_utilisateur = :id';
                $params = [
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'email' => $email,
                    'role' => $role,
                    'id' => $id,
                ];
            }

            $update = $pdo->prepare($sql);
            $update->execute($params);

            // Si l'utilisateur modifie son propre compte, met à jour la session
            if ($id === (int) $_SESSION['utilisateur_id']) {
                $_SESSION['nom'] = $nom;
                $_SESSION['prenom'] = $prenom;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;
            }

            header('Location: liste.php?msg=' . urlencode('Utilisateur modifié avec succès.'));
            exit;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="page-header">
    <h1>Modifier un utilisateur</h1>
    <a href="liste.php" class="btn btn-secondary">← Retour à la liste</a>
</div>

<?php if ($erreur !== ''): ?>
    <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="modifier.php?id=<?= $id ?>" class="form">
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
            <label for="mot_de_passe">Nouveau mot de passe (laisser vide pour ne pas changer)</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe">
        </div>

        <div class="form-group">
            <label for="role">Rôle *</label>
            <select id="role" name="role">
                <option value="vendeur" <?= $role === 'vendeur' ? 'selected' : '' ?>>Vendeur</option>
                <option value="pharmacien" <?= $role === 'pharmacien' ? 'selected' : '' ?>>Pharmacien</option>
                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrateur</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Mettre à jour</button>
    </form>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';