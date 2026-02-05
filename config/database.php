<?php
// Configuration de la connexion à la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'rh_database'); // Changez selon votre nom de BDD
define('DB_USER', 'root');
define('DB_PASS', 'Root123456'); // Mot de passe si vous en avez un

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>