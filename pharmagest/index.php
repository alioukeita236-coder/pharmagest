<?php
// Démarre la session pour savoir si l'utilisateur est déjà connecté
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si l'identifiant utilisateur existe en session -> tableau de bord
if (isset($_SESSION['utilisateur_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Sinon -> page de connexion
header('Location: auth/login.php');
exit;


?>