<?php
require_once "../includes/auth_check.php";
require_once "../config/database.php";

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: liste.php");
    exit;
}

// 1) Ce médicament est-il déjà utilisé quelque part ?
$tables = ["details_ventes", "details_commandes", "details_prescriptions"];
$utilise = false;

foreach ($tables as $table) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM $table WHERE id_medicament = ?");
    $stmt->execute([$id]);
    if ($stmt->fetchColumn() > 0) {
        $utilise = true;
    }
}

if ($utilise) {
    header("Location: liste.php?msg=utilise");
    exit;
}

// 2) Pas utilisé : on peut le supprimer (avec son journal de stock)
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("DELETE FROM mouvements_stock WHERE id_medicament = ?");
    $stmt->execute([$id]);

    $stmt = $pdo->prepare("DELETE FROM medicaments WHERE id_medicament = ?");
    $stmt->execute([$id]);

    $pdo->commit();
    header("Location: liste.php?msg=supprime");
    exit;

} catch (Exception $e) {
    $pdo->rollBack();
    header("Location: liste.php?msg=utilise");   // la base a refusé : médicament encore lié ailleurs
    exit;
}