<?php require '../lib.php';
require '../defauts.php';
$u = moi();
$num = strtoupper(trim($_REQUEST['num'] ?? ''));
if (isset($_REQUEST['poste']))
  $_SESSION['poste'] = max(0, min(8, (int) $_REQUEST['poste']));
$p = $_SESSION['poste'] ?? 0;
$m = $num ? q("SELECT * FROM machines WHERE num IN (?, 'OF'||?) OR code=?", [$num, $num, $num])->fetch() : null;
if ($m)
  $num = $m['num'];
$chef = in_array($u['role'], ['chef', 'admin']);
$gammes = array_map(fn($f) => basename($f, '.pdf'), glob(__DIR__ . '/../data/docs/*.pdf'));
if ($_POST && $num) {
  $a = $_POST['action'] ?? '';
  $agit = in_array($u['role'], ['ouvrier', 'chef', 'admin']);
  if ($a === 'creer' && $chef && in_array($_POST['type'] ?? '', $gammes, true)) {
    $cree = q('INSERT OR IGNORE INTO machines(num,type) VALUES(?,?)', [$num, $_POST['type']])->rowCount();
    aller('app.php?' . ($cree ? 'cree' : 'existe') . '=1&num=' . urlencode($num));
  }
  if ($m && $agit) {
    $ouvert = q('SELECT id FROM passages WHERE machine_id=? AND poste=? AND fin IS NULL', [$m['id'], $p])->fetchColumn();
    if ($a === 'demarrer' && !$ouvert)
      q('INSERT INTO passages(machine_id,poste,user,debut) VALUES(?,?,?,?)', [$m['id'], $p, $u['login'], time()]);
    if ($a === 'manque' && trim($_POST['piece']) !== '')
      q(
        'INSERT INTO manques(machine_id,poste,piece,note,bloquant,user,cree) VALUES(?,?,?,?,?,?,?)',
        [$m['id'], $p, trim($_POST['piece']), trim($_POST['note']), isset($_POST['bloquant']) ? 1 : 0, $u['login'], time()]
      );
    if ($a === 'valider')
      q(
        'UPDATE manques SET ok_poste=?,ok_user=?,ok_date=? WHERE id=? AND machine_id=? AND ok_date IS NULL',
        [$p, $u['login'], time(), (int) $_POST['id'], $m['id']]
      );
    if ($a === 'defaut' && $ouvert && !defaut_ouvert($ouvert) && trim($_POST['piece'] ?? '') !== '')
      q(
        'INSERT INTO defauts(machine_id,passage_id,poste,piece,ref,page,note,user,debut) VALUES(?,?,?,?,?,?,?,?,?)',
        [$m['id'], $ouvert, $p, trim($_POST['piece']), trim($_POST['ref'] ?? ''), trim($_POST['page']), trim($_POST['note']), $u['login'], time()]
      );
    if ($a === 'reprendre' && $ouvert)
      q('UPDATE defauts SET fin=?,fin_user=? WHERE passage_id=? AND fin IS NULL', [time(), $u['login'], $ouvert]);
    if ($a === 'terminer' && $ouvert && !defaut_ouvert($ouvert)) {
      if (q('SELECT COUNT(*) FROM manques WHERE machine_id=? AND bloquant=1 AND ok_date IS NULL', [$m['id']])->fetchColumn())
        aller('app.php?bloque=1&num=' . urlencode($num));
      q('UPDATE passages SET fin=? WHERE id=?', [time(), $ouvert]);
    }
  }
  aller('app.php?num=' . urlencode($num));
}
haut('Poste de travail'); ?>
<section>
  <form>
    <select name="poste"><?php foreach (POSTES as $i => $n): ?>
        <option value="<?= $i ?>" <?= $i === $p ? 'selected' : '' ?>><?= $n ?></option><?php endforeach ?>
    </select>
    <input name="num" value="<?= e($num) ?>" placeholder="Code machine (ex. OF1006)" required><button>Ouvrir</button>
  </form>
</section>
<?php if (isset($_GET['cree'])): ?>
  <section class="alerte">OF enregistré.</section><?php endif ?>
<?php if (isset($_GET['existe'])): ?>
  <section class="stop">Ce code machine existe déjà, sa gamme n'a pas été modifiée.</section><?php endif ?>
<?php if ($chef): ?>
  <section>
    <h2>Créer un OF</h2>
    <form method="post"><?= csrf() ?>
      <input name="num" placeholder="Code machine (ex. OF1006)" required>
      <select name="type" required>
        <option value="">Choisir la gamme (PDF)</option>
        <?php foreach ($gammes as $g): ?>
          <option value="<?= e($g) ?>"><?= e($g) ?></option><?php endforeach ?>
      </select>
      <button name="action" value="creer">Créer l'OF</button>
    </form>
  </section><?php endif ?>
<?php if ($num && !$m): ?>
  <section>OF <?= e($num) ?> inconnu. Il doit être créé par le chef de ligne.</section>
<?php elseif ($m):
  $manques = q('SELECT * FROM manques WHERE machine_id=? AND ok_date IS NULL', [$m['id']])->fetchAll();
  $pass = q('SELECT * FROM passages WHERE machine_id=? AND poste=? ORDER BY id DESC', [$m['id'], $p])->fetch();
  $cache = csrf() . '<input type="hidden" name="num" value="' . e($num) . '">'; ?>
  <h2><?= e(titre_of($m)) ?><br> <?= e($m['type']) ?>, <?= POSTES[$p] ?></h2>
  <?php $enpause = $pass && !$pass['fin'] ? defaut_ouvert($pass['id']) : false;
  foreach (q('SELECT * FROM defauts WHERE machine_id=? AND fin IS NULL', [$m['id']]) as $d): ?>
    <section class="alerte stop">
      <b>Pièce fournisseur défectueuse : <?= e($d['piece']) ?></b>
      (<?= POSTES[$d['poste']] ?><?= $d['page'] !== '' ? ', page ' . e($d['page']) : '' ?>)<br>
      <?= e($d['note']) ?><br>Montage en pause. Chrono défaut : <b class="chrono"
        data-s="<?= time() - $d['debut'] ?>"><?= chrono(time() - $d['debut']) ?></b>
      <?php if ($enpause && $d['id'] === $enpause['id']): ?>
        <form method="post"><?= $cache ?><button name="action" value="reprendre">Pièce changée : reprendre le montage</button>
        </form><?php endif ?>
    </section><?php endforeach ?>
  <?php if ($pass):
    $td = temps_defaut($pass['id']);
    $tm = ($pass['fin'] ?? time()) - $pass['debut'] - $td; ?>
    <section>Temps de montage : <b class="<?= !$pass['fin'] && !$enpause ? 'chrono' : '' ?>"
        data-s="<?= $tm ?>"><?= chrono($tm) ?></b><br>
      Temps défaut fournisseur : <b><?= chrono($td) ?></b></section><?php endif ?>
  <script>setInterval(() => document.querySelectorAll('.chrono').forEach(e => {
      const s = ++e.dataset.s;
      e.textContent = Math.floor(s / 3600) + 'h ' + String(Math.floor(s % 3600 / 60)).padStart(2, '0') + 'm ' + String(s % 60).padStart(2, '0') + 's'
    }), 1000)</script>
  <?php if (isset($_GET['bloque'])): ?>
    <section class="stop">Impossible de terminer : une pièce bloquante manque.</section><?php endif ?>
  <?php foreach ($manques as $x): ?>
    <section class="alerte <?= $x['bloquant'] ? 'stop' : '' ?>">
      <b><?= $x['bloquant'] ? 'Bloquant : ' : '' ?>Pièce manquante : <?= e($x['piece']) ?></b><br><?= e($x['note']) ?><br>
      Signalée au <?= POSTES[$x['poste']] ?> par <?= e($x['user']) ?> le <?= quand($x['cree']) ?>
      <form method="post"><?= $cache ?><input type="hidden" name="id" value="<?= $x['id'] ?>"><button name="action"
          value="valider">Pièce montée, tâche validée</button></form>
    </section><?php endforeach ?>
  <?php if ($manques): ?>
    <dialog id="d">
      <h2>Attention</h2>
      <p><?= count($manques) ?> pièce(s) manquante(s) sur cette machine.</p>
      <form method="dialog"><button>J'ai compris</button></form>
    </dialog>
    <script>document.getElementById('d').showModal()</script><?php endif ?>
  <section>
    <form method="post"><?= $cache ?>
      <?php if (!$pass || $pass['fin']): ?><button name="action" value="demarrer">Démarrer mon poste</button>
        <?php if ($pass): ?> Dernier passage terminé le <?= quand($pass['fin']) ?><?php endif ?>
      <?php else: ?>Démarré le <?= quand($pass['debut']) ?>     <?php if (!$enpause): ?><button name="action"
            value="terminer">Terminer mon poste</button><?php endif ?><?php endif ?>
    </form>
    <details>
      <summary>Signaler une pièce manquante</summary>
      <form method="post"><?= $cache ?>
        <input name="piece" placeholder="Pièce ou référence" required><textarea name="note"
          placeholder="Expliquez le problème"></textarea>
        <label><input type="checkbox" name="bloquant"> Empêche de continuer</label><br><button name="action"
          value="manque">Enregistrer le manque</button>
      </form>
    </details>
    <?php if ($pass && !$pass['fin'] && !$enpause): ?>
      <details>
        <summary>Pièce fournisseur défectueuse</summary>
        <form method="post"><?= $cache ?>
          <input name="piece" placeholder="Pièce" required><input name="ref" placeholder="Référence" required><input
            name="page" type="number" min="1" placeholder="N° de diapo" required>
          <textarea name="note" placeholder="Décrivez le défaut"></textarea><button name="action" value="defaut">Mettre en
            pause et lancer le chrono défaut</button>
        </form>
      </details><?php endif ?>
  </section>
  <style>
    section:empty {
      display: none
    }
  </style>
  <section><?php table_defauts($m['id']) ?></section>
  <section><iframe src="doc.php?type=<?= urlencode($m['type']) ?>#page=<?= $p + 1 ?>"></iframe></section>
<?php endif ?>