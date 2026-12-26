<?php
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
const INACTIVITE = 1800; // déconnexion après 30 minutes sans action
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
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]
  );
  $db->exec("
  CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, login TEXT UNIQUE, mdp TEXT, role TEXT);
  CREATE TABLE IF NOT EXISTS machines(id INTEGER PRIMARY KEY, num TEXT UNIQUE, type TEXT);
  CREATE TABLE IF NOT EXISTS passages(id INTEGER PRIMARY KEY, machine_id INT, poste INT, user TEXT, debut INT, fin INT);
  CREATE TABLE IF NOT EXISTS manques(id INTEGER PRIMARY KEY, machine_id INT, poste INT, piece TEXT, note TEXT, bloquant INT,
    user TEXT, cree INT, ok_poste INT, ok_user TEXT, ok_date INT);
  CREATE TABLE IF NOT EXISTS idees(id INTEGER PRIMARY KEY, num TEXT, texte TEXT, user TEXT, cree INT,
    statut TEXT DEFAULT 'Nouvelle', reponse TEXT DEFAULT '');
  CREATE TABLE IF NOT EXISTS echecs(cle TEXT PRIMARY KEY, n INT, t INT);");
  if (!in_array('code', array_column($db->query('PRAGMA table_info(machines)')->fetchAll(), 'name')))
    $db->exec("ALTER TABLE machines ADD COLUMN code TEXT DEFAULT ''");
  // comptes de démonstration : seulement si la base est vide
  if (!$db->query('SELECT COUNT(*) FROM users')->fetchColumn())
    foreach (['admin' => 'admin', 'chef1' => 'chef', 'ouvrier1' => 'ouvrier', 'ouvrier2' => 'ouvrier', 'be' => 'be'] as $l => $r)
      $db->prepare('INSERT INTO users(login,mdp,role) VALUES(?,?,?)')->execute([$l, password_hash('demo123', PASSWORD_DEFAULT), $r]);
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
function titre_of(array $m): string
{
  return 'Code machine : ' . $m['num'];
}
function aller(string $url): never
{
  header("Location: $url");
  exit;
}
function csrf(): string
{
  $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
  return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function verif(): void
{
  $t = $_POST['csrf'] ?? '';
  if (!is_string($t) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $t)) {
    http_response_code(403);
    exit('Session expirée, rechargez la page.');
  }
}
// le compte est relu à chaque page : désactivation et changement de rôle sont immédiats
function moi(): array
{
  $id = $_SESSION['moi']['id'] ?? 0;
  $u = $id ? q('SELECT id,login,role,mdp FROM users WHERE id=?', [$id])->fetch() : false;
  if (!$u || $u['mdp'] === '' || $u['role'] === 'attente' || time() - ($_SESSION['vu'] ?? 0) > INACTIVITE) {
    $_SESSION = [];
    aller('index.php');
  }
  unset($u['mdp']);
  $_SESSION['vu'] = time();
  return $_SESSION['moi'] = $u;
}

date_default_timezone_set('Europe/Paris');
if ($_SERVER['REQUEST_METHOD'] === 'POST')
  verif();

function haut(string $titre): void
{
  header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; frame-ancestors 'self'; form-action 'self'; base-uri 'none'");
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
  <link rel="stylesheet" href="style.css?v=3">

  <body class="<?= $u ? '' : 'invite' ?>">
    <?php if ($u): ?>
      <header>
        <div class="barre"><span class="marque">Suivi atelier</span>
          <nav><?php foreach ($menu as $l => $n): ?><a href="<?= $l ?>"
                class="<?= $page === $l ? 'actif' : '' ?>"><?= $n ?></a><?php endforeach ?></nav>
          <span class="profil"><?= e($u['login']) ?> · <?= ROLES[$u['role']] ?><a
              href="index.php?quitter=1">Déconnexion</a></span>
        </div>
      </header>
    <?php endif ?>
    <main>
      <h1><?= e($titre) ?></h1>
    <?php }
