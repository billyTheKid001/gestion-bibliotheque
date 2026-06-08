<?php
require_once 'config/database.php';

$erreur = '';

// Traitement du formulaire si soumis en POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $mdp   = $_POST['mot_de_passe'] ?? '';

    if (!$email || empty($mdp)) {
        $erreur = "Veuillez remplir tous les champs.";
    } else {
        $pdo  = getConnexion();
        $stmt = $pdo->prepare("
            SELECT * FROM utilisateurs
            WHERE email = :email AND actif = 1
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($mdp, $user['mot_de_passe'])) {
            // Régénère l'ID de session → protection fixation de session
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id_utilisateur'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_nom']  = $user['prenom'] . ' ' . $user['nom'];

            header('Location: index.php?page=catalogue');
            exit;
        } else {
            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}
?>

<div class="form-container">
    <h2>Connexion</h2>

    <?php if ($erreur): ?>
        <p class="erreur"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form method="POST" action="index.php?page=login">
        <label for="email">Email</label>
        <input type="email" name="email" id="email" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" name="mot_de_passe" id="mot_de_passe" required>

        <button type="submit">Se connecter</button>
    </form>
</div>
