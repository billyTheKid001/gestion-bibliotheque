<?php
require_once 'config/database.php';

$pdo = getConnexion();
$recherche = trim($_GET['recherche'] ?? '');

if (!empty($recherche)) {
    $stmt = $pdo->prepare("
        SELECT * FROM livres
        WHERE titre  LIKE :motcle_titre
           OR auteur LIKE :motcle_auteur
        ORDER BY titre ASC
    ");
    $stmt->execute([
        ':motcle_titre'  => '%' . $recherche . '%',
        ':motcle_auteur' => '%' . $recherche . '%',
    ]);
    
} else {
    $stmt = $pdo->prepare("SELECT * FROM livres ORDER BY titre ASC");
    $stmt->execute();
}

$livres = $stmt->fetchAll();
?>

<h2>📚 Catalogue</h2>

<form method="GET" action="index.php" class="search-form">
    <input type="hidden" name="page" value="catalogue">
    <input
        type="text"
        name="recherche"
        placeholder="Rechercher un titre ou un auteur..."
        value="<?= htmlspecialchars($recherche) ?>"
    >
    <button type="submit">🔍 Rechercher</button>
</form>

<?php if (empty($livres)): ?>
    <p class="info">Aucun livre trouvé pour cette recherche.</p>
<?php else: ?>
<table class="table-livres">
    <thead>
        <tr>
            <th>Titre</th>
            <th>Auteur</th>
            <th>Genre</th>
            <th>Année</th>
            <th>Disponibilité</th>
            <?php if (isset($_SESSION['user_id'])): ?>
                <th>Action</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($livres as $livre): ?>
        <tr>
            <td><?= htmlspecialchars($livre['titre']) ?></td>
            <td><?= htmlspecialchars($livre['auteur']) ?></td>
            <td><?= htmlspecialchars($livre['genre'] ?? '—') ?></td>
            <td><?= htmlspecialchars($livre['annee_publication'] ?? '—') ?></td>
            <td>
                <?php if ($livre['disponible']): ?>
                    <span class="badge badge-ok">✅ Disponible</span>
                <?php else: ?>
                    <span class="badge badge-ko">❌ Emprunté</span>
                <?php endif; ?>
            </td>
            <?php if (isset($_SESSION['user_id'])): ?>
            <td>
                <?php if ($livre['disponible']): ?>
                    <a href="index.php?page=emprunter&id=<?= (int)$livre['id_livre'] ?>" class="btn btn-primary">
                        Emprunter
                    </a>
                <?php else: ?>
                    —
                <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>