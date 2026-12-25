<?php require '../lib.php';
$u = moi();
$be = $u['role'] === 'be';
$sujets = ['gamme' => 'Amélioration sur la gamme', 'poste' => 'Amélioration sur le poste'];

// ajoute les nouvelles colonnes à la base existante, une seule fois
$cols = array_column(q('PRAGMA table_info(idees)')->fetchAll(), 'name');
foreach (['sujet', 'poste'] as $c)
  if (!in_array($c, $cols))
    q("ALTER TABLE idees ADD COLUMN $c TEXT DEFAULT ''");

$droit = fn($i) => $i && $i['user'] === $u['login'] && $i['statut'] === 'Nouvelle';
$fiche = fn($id) => q('SELECT * FROM idees WHERE id=?', [(int) $id])->fetch();

if ($_POST) {
  if (isset($_POST['supprimer'])) {
    if ($droit($fiche($_POST['supprimer'])))
      q('DELETE FROM idees WHERE id=?', [(int) $_POST['supprimer']]);
  } elseif (isset($_POST['modifier'])) {
    $sujet = $_POST['sujet'] ?? '';
    $poste = $_POST['poste'] ?? '';
    $texte = trim($_POST['texte'] ?? '');
    if ($droit($fiche($_POST['modifier'])) && isset($sujets[$sujet], POSTES[$poste]) && $texte !== '')
      q(
        'UPDATE idees SET sujet=?,poste=?,num=?,texte=? WHERE id=?',
        [$sujet, POSTES[$poste], strtoupper(trim($_POST['num'] ?? '')), $texte, (int) $_POST['modifier']]
      );
  } elseif (isset($_POST['id'])) {
    if ($be)
      q('UPDATE idees SET statut=?,reponse=? WHERE id=?', [$_POST['statut'], $_POST['reponse'], (int) $_POST['id']]);
  } else {
    $sujet = $_POST['sujet'] ?? '';
    $poste = $_POST['poste'] ?? '';
    $texte = trim($_POST['texte'] ?? '');
    if (isset($sujets[$sujet], POSTES[$poste]) && $texte !== '') {
      q(
        'INSERT INTO idees(sujet,poste,num,texte,user,cree) VALUES(?,?,?,?,?,?)',
        [$sujet, POSTES[$poste], strtoupper(trim($_POST['num'] ?? '')), $texte, $u['login'], time()]
      );
      aller('idees.php?envoye=1');
    }
  }
  aller('idees.php');
}
$edit = isset($_GET['modifier']) ? $fiche($_GET['modifier']) : null;
if (!$droit($edit))
  $edit = null;
haut("Fiches d'amélioration"); ?>
<?php if (isset($_GET['envoye'])): ?>
  <section class="alerte">Fiche envoyée au bureau d'études.</section>
<?php endif ?>
<section>
  <form method="post">
    <?= csrf() ?>
    <select name="sujet" required>
      <option value="">Type d'amélioration</option>
      <?php foreach ($sujets as $k => $n): ?>
        <option value="<?= $k ?>" <?= ($edit['sujet'] ?? '') === $k ? 'selected' : '' ?>>
          <?= $n ?>
        </option>
      <?php endforeach ?>
    </select>
    <select name="poste" required>
      <option value="">Poste concerné</option>
      <?php foreach (POSTES as $k => $n): ?>
        <option value="<?= $k ?>" <?= ($edit['poste'] ?? '') === $n ? 'selected' : '' ?>>
          <?= $n ?>
        </option>
      <?php endforeach ?>
    </select>
    <input name="num" value="<?= e($edit['num'] ?? '') ?>" placeholder="N° d'OF (facultatif)">
    <textarea name="texte" rows="5" placeholder="Décrivez le problème et l'amélioration proposée"
      required><?= e($edit['texte'] ?? '') ?></textarea>
    <?php if ($edit): ?><button name="modifier" value="<?= $edit['id'] ?>">Enregistrer les modifications</button> <a
        href="idees.php">Annuler</a>
    <?php else: ?><button>Envoyer au bureau d'études</button>
    <?php endif ?>
  </form>
</section>
<?php foreach (($be ? q('SELECT * FROM idees ORDER BY id DESC')
  : q('SELECT * FROM idees WHERE user=? ORDER BY id DESC', [$u['login']])) as $i): ?>
  <section>
    <b>
      <?= e($i['statut']) ?>
    </b> :
    <?= e($sujets[$i['sujet']] ?? 'Amélioration') ?>
    <?= e($i['poste']) ?>
    <?= e($i['num']) ?><br>
    Par
    <?= e($i['user']) ?> le
    <?= quand($i['cree']) ?>
    <p>
      <?= nl2br(e($i['texte'])) ?>
    </p>
    <?php if ($droit($i)): ?>
      <form method="post" onsubmit="return confirm('Supprimer cette fiche ?')">
        <?= csrf() ?>
        <a href="idees.php?modifier=<?= $i['id'] ?>">Modifier</a> <button name="supprimer"
          value="<?= $i['id'] ?>">Supprimer</button>
      </form>
    <?php endif ?>
    <?php if ($be): ?>
      <form method="post">
        <?= csrf() ?><input type="hidden" name="id" value="<?= $i['id'] ?>">
        <select name="statut">
          <?php foreach (['Nouvelle', 'En étude', 'Acceptée', 'Refusée'] as $s): ?>
            <option <?= $s === $i['statut'] ? 'selected' : '' ?>>
              <?= $s ?>
            </option>
          <?php endforeach ?>
        </select>
        <input name="reponse" value="<?= e($i['reponse']) ?>" placeholder="Réponse"><button>Mettre à jour</button>
      </form>
    <?php else: ?>
      <?= e($i['reponse']) ?>
    <?php endif ?>
  </section>
<?php endforeach ?>