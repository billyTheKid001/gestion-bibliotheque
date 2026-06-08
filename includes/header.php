<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bibliothèque</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>

<header class="navbar">
    <span class="navbar-brand">📚 Bibliothèque</span>
    <nav>
        <a href="index.php?page=catalogue">Catalogue</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="index.php?page=mes_emprunts">Mes emprunts</a>
            <span class="user-info">👤 <?= htmlspecialchars($_SESSION['user_nom']) ?></span>
            <a href="index.php?page=logout" class="btn-logout">Déconnexion</a>
        <?php else: ?>
            <a href="index.php?page=login" class="btn-login">Connexion</a>
        <?php endif; ?>
    </nav>
</header>

<main class="container">
