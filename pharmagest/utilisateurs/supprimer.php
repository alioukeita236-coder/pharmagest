<?php
// 1. Sécurité : connexion + admin uniquement
require_once __DIR__ . '/../includes/auth_check.php';
verifierRole(['admin']);

// 2. Connexion BDD
require_once __DIR__ . '/../config/database.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: liste.php?err=' . urlencode('Identifiant utilisateur invalide.'));
    exit;
}

// Interdit de supprimer son propre compte connecté
if ($id === (int) $_SESSION['utilisateur_id']) {
    header('Location: liste.php?err=' . urlencode('Vous ne pouvez pas supprimer votre propre compte.'));
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM utilisateurs WHERE id_utilisateur = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() > 0) {
        header('Location: liste.php?msg=' . urlencode('Utilisateur supprimé avec succès.'));
    } else {
        header('Location: liste.php?err=' . urlencode('Utilisateur introuvable.'));
    }
    exit;
} catch (PDOException $e) {
    // Si l'utilisateur est référencé dans ventes, commandes, prescriptions ou mouvements_stock
    header('Location: liste.php?err=' . urlencode('Impossible de supprimer cet utilisateur car il est lié à des enregistrements existants.'));
    exit;
}