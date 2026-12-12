<?php
// Détermine si la page actuelle est dans un sous-dossier (ex: utilisateurs/, prescriptions/, auth/)
$inSubdir = (dirname($_SERVER['PHP_SELF']) !== '/pharmagest' && dirname($_SERVER['PHP_SELF']) !== '\\pharmagest' && basename(dirname($_SERVER['PHP_SELF'])) !== 'pharmagest');
$base = $inSubdir ? '../' : '';

// Récupère les infos de l'utilisateur connecté en session
$nomComplet = trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? 'Utilisateur'));
$roleUtilisateur = $_SESSION['role'] ?? 'invité';
$titrePage = $titrePage ?? 'PharmaGest';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titrePage) ?> - PharmaGest</title>
    <!-- Feuille de style commune (sera complétée en fin de projet) -->
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>
<div class="app-container">
    <!-- Barre du haut -->
    <header class="topbar">
        <div class="topbar-left">
            <!-- Bouton menu mobile (géré dans script.js) -->
            <button type="button" id="btn-menu-mobile" class="btn-menu" aria-label="Menu">☰</button>
            <span class="brand-title">PharmaGest</span>
        </div>
        <div class="topbar-right">
            <span class="brand-title">
    <svg class="brand-logo" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true">
        <rect x="2" y="2" width="20" height="20" rx="5" fill="#ffffff"/>
        <path d="M10.2 6h3.6v4.2H18v3.6h-4.2V18h-3.6v-4.2H6v-3.6h4.2V6z" fill="#1b8a4b"/>
    </svg>
    PharmaGest
</span>
            <a href="<?= $base ?>auth/logout.php" class="btn-logout">Déconnexion</a>
        </div>
    </header>

    <div class="main-layout">