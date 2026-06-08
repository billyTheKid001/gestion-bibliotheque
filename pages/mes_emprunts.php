<?php
// Page réservée aux adhérents connectés
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

require_once 'config/database.php';
$pdo = getConnexion();

$stmt = $pdo->prepare("
    SELECT
        l.titre,
        l.auteur,
        e.date_emprunt,
        e.date_retour_prevue,
        DATEDIFF(e.date_retour_prevue, CURDATE()) AS jours_restants
    FROM emprunts e
    JOIN livres l ON e.id_livre = l.id_livre
    WHERE e.id_utilisateur        = :idUser
      AND e.date_retour_effective IS NULL
    ORDER BY e.date_retour_prevue ASC
");
$stmt->execute([':idUser' => $_SESSION['user_id']]);
$emprunts = $stmt->fetchAll();
?>

<h2>📖 Mes emprunts en cours</h2>

<?php if (empty($emprunts)): ?>
    <p class="info">Vous n'avez aucun emprunt en cours.</p>
<?php else: ?>
    <table class="table-livres">
        <thead>
            <tr>
                <th>Titre</th>
                <th>Auteur</th>
                <th>Emprunté le</th>
                <th>Retour prévu</th>
                <th>Jours restants</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($emprunts as $emprunt): ?>
            <tr class="<?= $emprunt['jours_restants'] < 0 ? 'retard' : '' ?>">
                <td><?= htmlspecialchars($emprunt['titre']) ?></td>
                <td><?= htmlspecialchars($emprunt['auteur']) ?></td>
                <td><?= htmlspecialchars($emprunt['date_emprunt']) ?></td>
                <td><?= htmlspecialchars($emprunt['date_retour_prevue']) ?></td>
                <td>
                    <?php if ($emprunt['jours_restants'] < 0): ?>
                        <span class="badge badge-ko">
                            ⚠️ En retard de <?= abs($emprunt['jours_restants']) ?> jour(s)
                        </span>
                    <?php else: ?>
                        <span class="badge badge-ok">
                            <?= $emprunt['jours_restants'] ?> jour(s)
                        </span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
