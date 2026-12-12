<?php
// Réutilise $base défini dans header.php, avec sécurité au cas où
$base = $base ?? '';
$role = $_SESSION['role'] ?? '';

$currentPage = $_SERVER['PHP_SELF'] ?? '';
function isActiveMenu(string $needle, string $currentPage): string {
    return str_contains($currentPage, $needle) ? ' active' : '';
}
?>
<!-- Menu latéral de navigation -->
<aside id="sidebar" class="sidebar">
    <nav class="nav-menu">
        <ul>
            <li>
                <a href="<?= $base ?>dashboard.php" class="nav-link<?= isActiveMenu('dashboard.php', $currentPage) ?>">Tableau de bord</a>
            </li>

            <!-- Médicaments et Stocks (Personne 1) -->
            <?php if (in_array($role, ['admin', 'pharmacien', 'vendeur'], true)): ?>
                <li class="nav-section">Stock & Médicaments</li>
                <li><a href="<?= $base ?>medicaments/liste.php" class="nav-link<?= isActiveMenu('/medicaments/', $currentPage) ?>">Médicaments</a></li>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'pharmacien'], true)): ?>
                <li><a href="<?= $base ?>stocks/index.php" class="nav-link<?= isActiveMenu('/stocks/index.php', $currentPage) ?>">Alertes stock & péremption</a></li>
                <li><a href="<?= $base ?>stocks/mouvement.php" class="nav-link<?= isActiveMenu('/stocks/mouvement.php', $currentPage) ?>">Mouvement de stock</a></li>
                <li><a href="<?= $base ?>stocks/historique.php" class="nav-link<?= isActiveMenu('/stocks/historique.php', $currentPage) ?>">Historique des stocks</a></li>
            <?php endif; ?>

            <!-- Ventes, Fournisseurs et Commandes (Personne 2) -->
            <?php if (in_array($role, ['admin', 'pharmacien', 'vendeur'], true)): ?>
                <li class="nav-section">Ventes & Fournisseurs</li>
                <li><a href="<?= $base ?>ventes/nouvelle.php" class="nav-link<?= isActiveMenu('/ventes/nouvelle.php', $currentPage) ?>">Nouvelle vente</a></li>
                <li><a href="<?= $base ?>ventes/historique.php" class="nav-link<?= isActiveMenu('/ventes/historique.php', $currentPage) ?>">Historique des ventes</a></li>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'pharmacien'], true)): ?>
                <li><a href="<?= $base ?>fournisseurs/liste.php" class="nav-link<?= isActiveMenu('/fournisseurs/', $currentPage) ?>">Fournisseurs</a></li>
                <li><a href="<?= $base ?>commandes/liste.php" class="nav-link<?= isActiveMenu('/commandes/', $currentPage) ?>">Commandes</a></li>
            <?php endif; ?>

            <!-- Prescriptions (Personne 3) -->
            <?php if (in_array($role, ['admin', 'pharmacien', 'vendeur'], true)): ?>
                <li class="nav-section">Ordonnances</li>
                <li><a href="<?= $base ?>prescriptions/liste.php" class="nav-link<?= isActiveMenu('/prescriptions/', $currentPage) ?>">Prescriptions</a></li>
            <?php endif; ?>

            <!-- Utilisateurs : réservé à l'admin (Personne 3) -->
            <?php if ($role === 'admin'): ?>
                <li class="nav-section">Administration</li>
                <li><a href="<?= $base ?>utilisateurs/liste.php" class="nav-link<?= isActiveMenu('/utilisateurs/', $currentPage) ?>">Utilisateurs</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>

<!-- Zone principale du contenu -->
<main class="content">