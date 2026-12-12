<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: liste.php');
    exit;
}

try {
    $stmt = $pdo->prepare(
        "DELETE FROM fournisseurs WHERE id_fournisseur = ?"
    );

    $stmt->execute([$id]);

    header('Location: liste.php');
    exit;

} catch (PDOException $e) {
    die("Impossible de supprimer ce fournisseur : il est peut-être lié à des médicaments ou à des commandes.");
}
?>