<?php
session_start();

// Récupère le paramètre "page" dans l'URL, "catalogue" par défaut
$page = $_GET['page'] ?? 'catalogue';

// Liste blanche des pages autorisées (protection Path Traversal)
$pages_autorisees = ['catalogue', 'login', 'logout', 'mes_emprunts', 'emprunter'];

if (!in_array($page, $pages_autorisees)) {
    $page = 'catalogue';
}

require 'includes/header.php';
require "pages/$page.php";
require 'includes/footer.php';
