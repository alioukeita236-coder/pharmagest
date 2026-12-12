<?php
// Réutilise $base défini dans header.php, avec sécurité au cas où
$base = $base ?? '';
$role = $_SESSION['role'] ?? '';
?>
<!-- Menu latéral de navigation -->
<aside id="sidebar" class="sidebar">
    <nav class="nav-menu">
        <ul>
            <li>
                <a href="<?= $base ?>dashboard.php">Tableau de bord</a>
            </li>

            <!-- Médicaments et Stocks (Personne 1) -->
            <?php if (in_array($role, ['admin', 'pharmacien', 'vendeur'], true)): ?>
                <li class="nav-section">Stock & Médicaments</li>
                <li><a href="<?= $base ?>medicaments/liste.php">Médicaments</a></li>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'pharmacien'], true)): ?>
                <li><a href="<?= $base ?>stocks/index.php">Alertes stock & péremption</a></li>
                <li><a href="<?= $base ?>stocks/mouvement.php">Mouvement de stock</a></li>
                <li><a href="<?= $base ?>stocks/historique.php">Historique des stocks</a></li>
            <?php endif; ?>

            <!-- Ventes, Fournisseurs et Commandes (Personne 2) -->
            <?php if (in_array($role, ['admin', 'pharmacien', 'vendeur'], true)): ?>
                <li class="nav-section">Ventes & Fournisseurs</li>
                <li><a href="<?= $base ?>ventes/nouvelle.php">Nouvelle vente</a></li>
                <li><a href="<?= $base ?>ventes/historique.php">Historique des ventes</a></li>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'pharmacien'], true)): ?>
                <li><a href="<?= $base ?>fournisseurs/liste.php">Fournisseurs</a></li>
                <li><a href="<?= $base ?>commandes/liste.php">Commandes</a></li>
            <?php endif; ?>

            <!-- Prescriptions (Personne 3) -->
            <?php if (in_array($role, ['admin', 'pharmacien', 'vendeur'], true)): ?>
                <li class="nav-section">Ordonnances</li>
                <li><a href="<?= $base ?>prescriptions/liste.php">Prescriptions</a></li>
            <?php endif; ?>

            <!-- Utilisateurs : réservé à l'admin (Personne 3) -->
            <?php if ($role === 'admin'): ?>
                <li class="nav-section">Administration</li>
                <li><a href="<?= $base ?>utilisateurs/liste.php">Utilisateurs</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</aside>

<!-- Zone principale du contenu -->
<main class="content">