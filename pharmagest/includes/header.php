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
    <style>
html, body {
    height: 100%;
    margin: 0;
    padding: 0;
}

.app-container {
    display: flex;
    flex-direction: column;
    height: 100vh;
    width: 100%;
    overflow: hidden;
}

.topbar {
    flex-shrink: 0;
    z-index: 20;
}

.main-layout {
    display: flex;
    flex: 1;
    min-height: 0;
    width: 100%;
    overflow: hidden;
}

/* Sidebar fixe : ne défile pas avec la page ouverte */
.sidebar,
aside.sidebar,
nav.sidebar {
    height: 100%;
    overflow-y: auto;
    flex-shrink: 0;
}

/* Seule la page ouverte défile (ex: medicaments/liste.php) */
main.content,
.contenu {
    flex: 1;
    min-width: 0;
    min-height: 0;
    height: 100%;
    overflow-y: auto;
    overflow-x: auto;
    box-sizing: border-box;
}
/* Barres de défilement fines et discrètes */
.sidebar::-webkit-scrollbar,
aside.sidebar::-webkit-scrollbar,
nav.sidebar::-webkit-scrollbar,
main.content::-webkit-scrollbar,
.contenu::-webkit-scrollbar,
.table-wrap::-webkit-scrollbar,
.tableau-carte::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

.sidebar::-webkit-scrollbar-track,
aside.sidebar::-webkit-scrollbar-track,
nav.sidebar::-webkit-scrollbar-track,
main.content::-webkit-scrollbar-track,
.contenu::-webkit-scrollbar-track,
.table-wrap::-webkit-scrollbar-track,
.tableau-carte::-webkit-scrollbar-track {
    background: transparent;
}

.sidebar::-webkit-scrollbar-thumb,
aside.sidebar::-webkit-scrollbar-thumb,
nav.sidebar::-webkit-scrollbar-thumb,
main.content::-webkit-scrollbar-thumb,
.contenu::-webkit-scrollbar-thumb,
.table-wrap::-webkit-scrollbar-thumb,
.tableau-carte::-webkit-scrollbar-thumb {
    background: rgba(100, 116, 139, 0.22);
    border-radius: 999px;
}

.sidebar:hover::-webkit-scrollbar-thumb,
aside.sidebar:hover::-webkit-scrollbar-thumb,
nav.sidebar:hover::-webkit-scrollbar-thumb,
main.content:hover::-webkit-scrollbar-thumb,
.contenu:hover::-webkit-scrollbar-thumb,
.table-wrap:hover::-webkit-scrollbar-thumb,
.tableau-carte:hover::-webkit-scrollbar-thumb {
    background: rgba(100, 116, 139, 0.45);
}

/* Firefox */
.sidebar,
aside.sidebar,
nav.sidebar,
main.content,
.contenu,
.table-wrap,
.tableau-carte {
    scrollbar-width: thin;
    scrollbar-color: rgba(100, 116, 139, 0.25) transparent;
}
</style>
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