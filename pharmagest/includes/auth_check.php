<?php
// Démarre la session uniquement si elle n'est pas déjà active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['utilisateur_id'])) {
    // Redirige vers la page de connexion (chemin adapté selon la profondeur du fichier)
    $loginPath = file_exists('auth/login.php') ? 'auth/login.php' : '../auth/login.php';
    header('Location: ' . $loginPath);
    exit;
}

/**
 * Vérifie si l'utilisateur connecté possède l'un des rôles autorisés.
 * Exemple : verifierRole(['admin']); ou verifierRole(['admin', 'pharmacien']);
 */
function verifierRole(array $rolesAutorises): void
{
    $roleActuel = $_SESSION['role'] ?? '';
    if (!in_array($roleActuel, $rolesAutorises, true)) {
        // Accès refusé si le rôle n'est pas autorisé
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Accès refusé</title></head><body>';
        echo '<h2>Accès refusé</h2><p>Vous n\'avez pas les droits nécessaires pour accéder à cette page.</p>';
        echo '<a href="../dashboard.php">Retour au tableau de bord</a>';
        echo '</body></html>';
        exit;
    }
}