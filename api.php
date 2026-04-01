<?php
session_start();
header('Content-Type: application/json');
require_once 'config/database.php';

$action = $_GET['action'] ?? '';

// ── Helpers ───────────────────────────────────────────────────
function json_success($data) {
    echo json_encode(['success' => true, 'data' => $data]);
    exit;
}
function json_error($msg) {
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}
function requireLogin() {
    if (!isset($_SESSION['user_id'])) json_error('Non connecté');
}

// ── Routes ────────────────────────────────────────────────────
switch ($action) {

    // ── Catalogue ──────────────────────────────────────────────
    case 'catalogue':
        $pdo = getConnexion();
        $recherche = trim($_GET['q'] ?? '');
        if (!empty($recherche)) {
            $stmt = $pdo->prepare("
                SELECT * FROM livres
                WHERE titre  LIKE :t OR auteur LIKE :a
                ORDER BY titre ASC
            ");
            $stmt->execute([':t' => "%$recherche%", ':a' => "%$recherche%"]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM livres ORDER BY titre ASC");
            $stmt->execute();
        }
        json_success($stmt->fetchAll());
        break;

    // ── Login ───────────────────────────────────────────────────
    case 'login':
        $body  = json_decode(file_get_contents('php://input'), true);
        $email = filter_var($body['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $mdp   = $body['mot_de_passe'] ?? '';

        if (!$email || empty($mdp)) json_error('Champs manquants.');

        $pdo  = getConnexion();
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email AND actif = 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($mdp, $user['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id_utilisateur'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_nom']  = $user['prenom'] . ' ' . $user['nom'];
            json_success([
                'nom'  => $_SESSION['user_nom'],
                'role' => $_SESSION['user_role']
            ]);
        } else {
            json_error('Email ou mot de passe incorrect.');
        }
        break;

    // ── Logout ──────────────────────────────────────────────────
    case 'logout':
        session_destroy();
        json_success([]);
        break;

    // ── Session courante ────────────────────────────────────────
    case 'session':
        if (isset($_SESSION['user_id'])) {
            json_success([
                'loggedIn' => true,
                'nom'      => $_SESSION['user_nom'],
                'role'     => $_SESSION['user_role'],
                'id'       => $_SESSION['user_id']
            ]);
        } else {
            json_success(['loggedIn' => false]);
        }
        break;

    // ── Mes emprunts ────────────────────────────────────────────
    case 'mes_emprunts':
        requireLogin();
        $pdo  = getConnexion();
        $stmt = $pdo->prepare("
            SELECT
                e.id_emprunt,
                l.titre, l.auteur, l.genre,
                e.date_emprunt,
                e.date_retour_prevue,
                DATEDIFF(e.date_retour_prevue, CURDATE()) AS jours_restants
            FROM emprunts e
            JOIN livres l ON e.id_livre = l.id_livre
            WHERE e.id_utilisateur = :id AND e.date_retour_effective IS NULL
            ORDER BY e.date_retour_prevue ASC
        ");
        $stmt->execute([':id' => $_SESSION['user_id']]);
        json_success($stmt->fetchAll());
        break;

    // ── Emprunter ───────────────────────────────────────────────
    case 'emprunter':
        requireLogin();
        $body     = json_decode(file_get_contents('php://input'), true);
        $id_livre = (int)($body['id_livre'] ?? 0);
        if (!$id_livre) json_error('Livre invalide.');

        $pdo  = getConnexion();
        $stmt = $pdo->prepare("SELECT disponible FROM livres WHERE id_livre = :id");
        $stmt->execute([':id' => $id_livre]);
        $livre = $stmt->fetch();

        if (!$livre || !$livre['disponible']) json_error('Livre non disponible.');

        try {
            $pdo->beginTransaction();
            $pdo->prepare("
                INSERT INTO emprunts (id_livre, id_utilisateur, date_retour_prevue)
                VALUES (:il, :iu, DATE_ADD(CURDATE(), INTERVAL 14 DAY))
            ")->execute([':il' => $id_livre, ':iu' => $_SESSION['user_id']]);
            $pdo->prepare("UPDATE livres SET disponible = 0 WHERE id_livre = :id")
                ->execute([':id' => $id_livre]);
            $pdo->commit();
            json_success(['message' => 'Emprunt enregistré pour 14 jours.']);
        } catch (Exception $e) {
            $pdo->rollBack();
            json_error('Erreur lors de l\'emprunt.');
        }
        break;

    default:
        json_error('Action inconnue.');
}
