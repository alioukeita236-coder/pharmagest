<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: liste.php');
    exit;
}

$id_commande = filter_input(INPUT_POST, 'id_commande', FILTER_VALIDATE_INT);
$id_utilisateur = $_SESSION['utilisateur_id']
    ?? $_SESSION['id_utilisateur']
    ?? $_SESSION['user_id']
    ?? ($_SESSION['utilisateur']['id_utilisateur'] ?? ($_SESSION['utilisateur']['id'] ?? null));

if (!$id_commande || !$id_utilisateur) {
    die("Informations invalides.");
}

try {
    $pdo->beginTransaction();

    // Vérifier la commande
    $stmt = $pdo->prepare("
        SELECT statut FROM commandes
        WHERE id_commande = ?
        FOR UPDATE
    ");
    $stmt->execute([$id_commande]);
    $commande = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$commande || $commande['statut'] !== 'en_attente') {
        throw new Exception("Cette commande ne peut pas être réceptionnée.");
    }

    // Récupérer les médicaments commandés
    $stmt = $pdo->prepare("
        SELECT id_medicament, quantite
        FROM details_commandes
        WHERE id_commande = ?
    ");
    $stmt->execute([$id_commande]);
    $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($details)) {
        throw new Exception("Cette commande ne contient aucun médicament.");
    }

    // Préparer les requêtes
    $majStock = $pdo->prepare("
        UPDATE medicaments
        SET quantite_stock = quantite_stock + ?
        WHERE id_medicament = ?
    ");

    $mouvement = $pdo->prepare("
        INSERT INTO mouvements_stock
        (id_medicament, id_utilisateur, type_mouvement, quantite, motif)
        VALUES (?, ?, 'entree', ?, ?)
    ");

    // Augmenter le stock et enregistrer les mouvements
    foreach ($details as $ligne) {
        $majStock->execute([
            $ligne['quantite'],
            $ligne['id_medicament']
        ]);

        $mouvement->execute([
            $ligne['id_medicament'],
            $id_utilisateur,
            $ligne['quantite'],
            "Réception de la commande N° " . $id_commande
        ]);
    }

    // Mettre à jour le statut
    $stmt = $pdo->prepare("
        UPDATE commandes
        SET statut = 'recue'
        WHERE id_commande = ?
    ");
    $stmt->execute([$id_commande]);

    $pdo->commit();

    header('Location: details.php?id=' . $id_commande);
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Erreur lors de la réception : " . htmlspecialchars($e->getMessage()));
}
?>