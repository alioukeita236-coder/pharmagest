<?php
// 1. Sécurité : connexion obligatoire
require_once __DIR__ . '/../includes/auth_check.php';

// 2. Connexion BDD
require_once __DIR__ . '/../config/database.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: liste.php?err=' . urlencode('Identifiant de prescription invalide.'));
    exit;
}

try {
    $pdo->beginTransaction();

    // Supprime d'abord les lignes de détail puis la prescription
    $stmtDelDetails = $pdo->prepare('DELETE FROM details_prescriptions WHERE id_prescription = :id');
    $stmtDelDetails->execute(['id' => $id]);

    $stmtDelPresc = $pdo->prepare('DELETE FROM prescriptions WHERE id_prescription = :id');
    $stmtDelPresc->execute(['id' => $id]);

    $pdo->commit();

    if ($stmtDelPresc->rowCount() > 0) {
        header('Location: liste.php?msg=' . urlencode('Prescription supprimée avec succès.'));
    } else {
        header('Location: liste.php?err=' . urlencode('Prescription introuvable.'));
    }
    exit;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: liste.php?err=' . urlencode('Impossible de supprimer cette prescription.'));
    exit;
}