<?php // défauts fournisseur : temps compté à part du temps de montage
q('CREATE TABLE IF NOT EXISTS defauts(id INTEGER PRIMARY KEY, machine_id INT, passage_id INT, poste INT,
  piece TEXT, page TEXT, note TEXT, user TEXT, debut INT, fin INT, fin_user TEXT)');

function defaut_ouvert($passage)
{
  return q('SELECT * FROM defauts WHERE passage_id=? AND fin IS NULL', [$passage])->fetch();
}
function temps_defaut($passage): int
{
  $t = 0;
  foreach (q('SELECT debut,fin FROM defauts WHERE passage_id=?', [$passage]) as $d)
    $t += ($d['fin'] ?? time()) - $d['debut'];
  return $t;
}
function chrono(int $s): string
{
  return sprintf('%dh %02dm %02ds', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60);
}

// ajoute la colonne "référence" à une base déjà existante
if (!in_array('ref', array_column(q('PRAGMA table_info(defauts)')->fetchAll(), 'name')))
  q("ALTER TABLE defauts ADD COLUMN ref TEXT DEFAULT ''");

// historique : une ligne par défaut, avec sa durée
function table_defauts($machine): void
{
  $liste = q('SELECT * FROM defauts WHERE machine_id=? ORDER BY debut', [$machine])->fetchAll();
  if (!$liste)
    return; ?>
  <h2>Historique des défauts fournisseur</h2>
  <table>
    <thead>
      <tr>
        <th>Pièce
        <th>Référence
        <th>Diapo
        <th>Poste
        <th>Défaut
        <th>Signalé par
        <th>Début
        <th>Changée le
        <th>Durée
      </tr>
    </thead>
    <tbody>
      <?php foreach ($liste as $d): ?>
        <tr>
          <td><?= e($d['piece']) ?>
          <td><?= e($d['ref']) ?>
          <td><?= e($d['page']) ?>
          <td><?= POSTES[$d['poste']] ?>
          <td><?= e($d['note']) ?>
          <td><?= e($d['user']) ?>
          <td><?= quand($d['debut']) ?>
          <td><?= $d['fin'] ? quand($d['fin']) : 'En cours' ?>
          <td><?= chrono(($d['fin'] ?? time()) - $d['debut']) ?>
        </tr>
      <?php endforeach ?>
    </tbody>
  </table>
<?php }
