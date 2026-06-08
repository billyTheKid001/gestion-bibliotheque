<?php
function getConnexion(): PDO {
    $host   = 'localhost';
    $port   = '8889';       // Port MySQL de MAMP
    $dbname = 'bibliotheque';
    $user   = 'root';
    $password = 'root';     // ← nom unifié

    try {
        $pdo = new PDO(
            "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
            $user,
            $password,      // ← correspond maintenant
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        die("Erreur de connexion : " . $e->getMessage());
    }
}