<?php require '../lib.php';
if (isset($_GET['quitter'])) {
  session_destroy();
  aller('index.php');
}
$err = '';
if ($_POST) {
  $u = q('SELECT * FROM users WHERE login=?', [strtolower(trim($_POST['login'] ?? ''))])->fetch();
  if ($u && password_verify($_POST['mdp'] ?? '', $u['mdp'])) {
    if ($u['role'] === 'attente')
      $err = 'Compte en attente de validation par l\'admin.';
    else {
      session_regenerate_id(true);
      unset($u['mdp']);
      $_SESSION['moi'] = $u;
      aller('app.php');
    }
  } else
    $err = 'Identifiant ou mot de passe incorrect.';
}
haut('Connexion atelier'); ?>
<section>
  <form method="post">
    <?= csrf() ?>
    <input name="login" placeholder="Identifiant" required autofocus>
    <input name="mdp" type="password" placeholder="Mot de passe" required>
    <button>Se connecter</button>
    <?= e($err) ?>
  </form>
  <a href="inscription.php">Créer un compte</a>
</section>