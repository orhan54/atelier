<?php
session_set_cookie_params([
  'lifetime' => 0,
  'path' => '/',
  'secure' => true,
  'httponly' => true,
  'samesite' => 'Lax'
]);

session_start();
const POSTES = ['Châssis 1', 'Châssis 2', 'Poste 1', 'Poste 2', 'Poste 3', 'Poste 4', 'Poste 5', 'Poste 6', 'Poste 7'];
const ROLES = ['ouvrier' => 'Ouvrier', 'be' => "Bureau d'études", 'chef' => 'Chef de ligne', 'directeur' => 'Directeur', 'admin' => 'Admin', 'attente' => 'En attente'];

function db(): PDO
{
  static $db;
  if ($db)
    return $db;
  $db = new PDO(
    'sqlite:' . __DIR__ . '/data/atelier.sqlite',
    null,
    null,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
  );
  $db->exec("
  CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, login TEXT UNIQUE, mdp TEXT, role TEXT);
  CREATE TABLE IF NOT EXISTS machines(id INTEGER PRIMARY KEY, num TEXT UNIQUE, type TEXT);
  CREATE TABLE IF NOT EXISTS passages(id INTEGER PRIMARY KEY, machine_id INT, poste INT, user TEXT, debut INT, fin INT);
  CREATE TABLE IF NOT EXISTS manques(id INTEGER PRIMARY KEY, machine_id INT, poste INT, piece TEXT, note TEXT, bloquant INT,
    user TEXT, cree INT, ok_poste INT, ok_user TEXT, ok_date INT);
  CREATE TABLE IF NOT EXISTS idees(id INTEGER PRIMARY KEY, num TEXT, texte TEXT, user TEXT, cree INT,
    statut TEXT DEFAULT 'Nouvelle', reponse TEXT DEFAULT '');");
  // comptes de démonstration : ajoutés s'ils n'existent pas encore
  $existe = $db->prepare('SELECT 1 FROM users WHERE login=?');
  $ajout = $db->prepare('INSERT INTO users(login,mdp,role) VALUES(?,?,?)');
  foreach (['ouvrier' => 'ouvrier', 'ouvrier1' => 'ouvrier', 'ouvrier2' => 'ouvrier', 'be' => 'be', 'chef1' => 'chef', 'chef2' => 'chef', 'directeur' => 'directeur', 'admin' => 'admin'] as $l => $r) {
    $existe->execute([$l]);
    if (!$existe->fetchColumn())
      $ajout->execute([$l, password_hash('demo123', PASSWORD_DEFAULT), $r]);
  }
  return $db;
}
function q(string $sql, array $p = []): PDOStatement
{
  $s = db()->prepare($sql);
  $s->execute($p);
  return $s;
}
function e($v): string
{
  return htmlspecialchars((string) $v, ENT_QUOTES);
}
function quand($t): string
{
  return $t ? date('d/m/Y H:i', $t) : '-';
}
function duree($s): string
{
  return sprintf('%dh%02d', intdiv($s, 3600), intdiv($s % 3600, 60));
}
function aller(string $url): never
{
  header("Location: $url");
  exit;
}
function csrf(): string
{
  $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
  return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function verif(): void
{
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(403);
    exit('Session expirée.');
  }
}
function moi(): array
{
  return $_SESSION['moi'] ?? aller('index.php');
}

date_default_timezone_set('Europe/Paris');
if ($_SERVER['REQUEST_METHOD'] === 'POST')
  verif();

function haut(string $titre): void
{
  $u = $_SESSION['moi'] ?? null;
  $page = basename($_SERVER['SCRIPT_NAME']);
  $menu = ['app.php' => 'Machine', 'idees.php' => 'Améliorations', 'suivi.php' => 'Suivi'];
  if ($u && $u['role'] === 'admin')
    $menu['admin.php'] = 'Comptes'; ?>
  <!doctype html>
  <html lang="fr">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($titre) ?></title>
  <link rel="stylesheet" href="style.css">

  <body class="<?= $u ? '' : 'invite' ?>">
    <?php if ($u): ?>
      <header>
        <div class="barre">
          <span class="marque">Suivi atelier</span>
          <nav><?php foreach ($menu as $lien => $nom): ?>
              <a href="<?= $lien ?>" class="<?= $page === $lien ? 'actif' : '' ?>"><?= $nom ?></a>
            <?php endforeach ?>
          </nav>
          <span class="profil"><?= e($u['login']) ?> · <?= ROLES[$u['role']] ?><a
              href="index.php?quitter=1">Déconnexion</a></span>
        </div>
      </header>
    <?php endif ?>
    <main>
      <h1><?= e($titre) ?></h1>
    <?php }
