<?php
function getConnexion(): PDO {
    $host     = 'localhost';
    $port     = '8889';       // MAMP → 8889 | XAMPP/WAMP → 3306
    $dbname   = 'bibliotheque';
    $user     = 'root';
    $password = 'root';       // MAMP → 'root' | XAMPP → ''

    try {
        $pdo = new PDO(
            "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        die(json_encode(['error' => 'Erreur de connexion à la base de données.']));
    }
}
