<?php
// Page réservée aux adhérents connectés
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

require_once 'config/database.php';
$pdo = getConnexion();

$id_livre = (int)($_GET['id'] ?? 0);
$message  = '';
$erreur   = '';

// Vérifier que le livre existe et est disponible
$stmt = $pdo->prepare("SELECT * FROM livres WHERE id_livre = :id");
$stmt->execute([':id' => $id_livre]);
$livre = $stmt->fetch();

if (!$livre) {
    $erreur = "Livre introuvable.";
} elseif (!$livre['disponible']) {
    $erreur = "Ce livre n'est plus disponible.";
} else {
    // Traitement de la confirmation
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            // TRANSACTION : les deux opérations ensemble
            $pdo->beginTransaction();

            // 1. Créer l'emprunt
            $stmt = $pdo->prepare("
                INSERT INTO emprunts (id_livre, id_utilisateur, date_retour_prevue)
                VALUES (:id_livre, :id_user, DATE_ADD(CURDATE(), INTERVAL 14 DAY))
            ");
            $stmt->execute([
                ':id_livre' => $id_livre,
                ':id_user'  => $_SESSION['user_id'],
            ]);

            // 2. Marquer le livre comme indisponible
            $stmt = $pdo->prepare("
                UPDATE livres SET disponible = 0 WHERE id_livre = :id
            ");
            $stmt->execute([':id' => $id_livre]);

            $pdo->commit();
            $message = "✅ Emprunt enregistré ! Retour prévu dans 14 jours.";

        } catch (Exception $e) {
            $pdo->rollBack();
            $erreur = "Une erreur est survenue, l'emprunt n'a pas été enregistré.";
        }
    }
}
?>

<div class="form-container">
    <h2>📖 Emprunter un livre</h2>

    <?php if ($erreur): ?>
        <p class="erreur"><?= htmlspecialchars($erreur) ?></p>
        <a href="index.php?page=catalogue" class="btn btn-primary">← Retour au catalogue</a>

    <?php elseif ($message): ?>
        <p class="succes"><?= htmlspecialchars($message) ?></p>
        <a href="index.php?page=mes_emprunts" class="btn btn-primary">Voir mes emprunts</a>

    <?php else: ?>
        <p>Vous êtes sur le point d'emprunter :</p>
        <table class="table-livres" style="margin: 20px 0;">
            <tr><th>Titre</th><td><?= htmlspecialchars($livre['titre']) ?></td></tr>
            <tr><th>Auteur</th><td><?= htmlspecialchars($livre['auteur']) ?></td></tr>
            <tr><th>Genre</th><td><?= htmlspecialchars($livre['genre'] ?? '—') ?></td></tr>
        </table>
        <p>📅 Date de retour prévue : <strong>dans 14 jours</strong></p>

        <form method="POST" action="index.php?page=emprunter&id=<?= $id_livre ?>">
            <button type="submit">✅ Confirmer l'emprunt</button>
        </form>
        <br>
        <a href="index.php?page=catalogue" class="btn btn-primary">← Annuler</a>
    <?php endif; ?>
</div>