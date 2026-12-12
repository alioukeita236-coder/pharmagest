<?php
// Paramètres de connexion à la base de données MySQL (XAMPP)
$host = 'localhost';
$dbname = 'pharmagest';
$username = 'root';
$password = ''; // Par défaut, le mot de passe est vide sous XAMPP

try {
    // Création de la connexion PDO avec gestion des erreurs en exception
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // Message clair si la base n'est pas encore créée ou si MySQL est arrêté
    die('Erreur de connexion à la base de données : ' . htmlspecialchars($e->getMessage()));
}