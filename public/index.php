<?php require '../lib.php';
if (isset($_GET['quitter'])) {
  $_SESSION = [];
  session_destroy();
  aller('index.php');
}
$err = '';
if ($_POST) {
  $login = strtolower(trim($_POST['login'] ?? ''));
  $cle = $login . '|' . ($_SERVER['REMOTE_ADDR'] ?? '');
  q('DELETE FROM echecs WHERE t<?', [time() - 900]);
  if ((int) q('SELECT n FROM echecs WHERE cle=?', [$cle])->fetchColumn() >= 5)
    $err = 'Trop d\'essais. Réessayez dans 15 minutes.';
  else {
    $u = q('SELECT * FROM users WHERE login=?', [$login])->fetch();
    if ($u && password_verify($_POST['mdp'] ?? '', $u['mdp'])) {
      q('DELETE FROM echecs WHERE cle=?', [$cle]);
      if ($u['role'] === 'attente')
        $err = 'Compte en attente de validation.';
      else {
        session_regenerate_id(true);
        unset($u['mdp']);
        $_SESSION['moi'] = $u;
        $_SESSION['vu'] = time();
        aller('app.php');
      }
    } else {
      q('INSERT INTO echecs VALUES(?,1,?) ON CONFLICT(cle) DO UPDATE SET n=n+1, t=excluded.t', [$cle, time()]);
      $err = 'Identifiant ou mot de passe incorrect.';
    }
  }
}
haut('Connexion atelier'); ?>
<section>
  <form method="post"><?= csrf() ?>
    <input name="login" placeholder="Identifiant" autocapitalize="none" required autofocus>
    <input name="mdp" type="password" placeholder="Mot de passe" required>
    <button>Se connecter</button>
  </form>
  <p><?= e($err) ?></p><a href="inscription.php">Créer un compte</a>
</section>