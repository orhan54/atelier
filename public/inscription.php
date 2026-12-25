<?php require '../lib.php';
$msg = '';
if ($_POST) {
    $login = strtolower(trim($_POST['login'] ?? ''));
    $mdp = $_POST['mdp'] ?? '';
    if (!preg_match('/^[a-z0-9._-]{3,30}$/', $login))
        $msg = 'Identifiant : 3 à 30 lettres ou chiffres, sans espace ni accent.';
    elseif (strlen($mdp) < 8)
        $msg = 'Mot de passe : 8 caractères minimum.';
    elseif ($mdp !== ($_POST['mdp2'] ?? ''))
        $msg = 'Les deux mots de passe sont différents.';
    elseif (q('SELECT 1 FROM users WHERE login=?', [$login])->fetchColumn())
        $msg = 'Cet identifiant existe déjà.';
    else {
        q('INSERT INTO users(login,mdp,role) VALUES(?,?,?)', [$login, password_hash($mdp, PASSWORD_DEFAULT), 'attente']);
        $msg = 'Compte créé. Il sera utilisable après validation par l\'admin.';
    }
}
haut('Créer un compte'); ?>
<section>
    <p>
        <?= e($msg) ?>
    </p>
    <form method="post">
        <?= csrf() ?>
        <input name="login" placeholder="Identifiant" required>
        <input name="mdp" type="password" placeholder="Mot de passe" autocomplete="new-password" required>
        <input name="mdp2" type="password" placeholder="Confirmer le mot de passe" autocomplete="new-password" required>
        <button>Créer mon compte</button>
    </form><a href="index.php">Retour à la connexion</a>
</section>