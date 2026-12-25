<?php require '../lib.php';
require '../defauts.php';
$u = moi();
$rech = strtoupper(trim($_GET['of'] ?? ''));
$machines = q('SELECT * FROM machines WHERE ?="" OR instr(num,?)>0 ORDER BY id DESC', [$rech, $rech])->fetchAll();
haut('Suivi des machines'); ?>
<section>
    <form class="recherche">
        <input type="search" name="of" value="<?= e($rech) ?>" placeholder="Rechercher un N° d'OF (entier ou partie)">
        <button>Rechercher</button><?php if ($rech !== ''): ?><a href="suivi.php">Tout afficher</a><?php endif ?>
    </form>
</section>
<p><?= count($machines) ?> OF affiché(s)</p>
<?php if (!$machines): ?>
    <section>Aucun OF trouvé.</section><?php endif ?>
<?php foreach ($machines as $m):
    $passages = q('SELECT * FROM passages WHERE machine_id=? ORDER BY debut,id', [$m['id']])->fetchAll();
    $manques = q('SELECT * FROM manques WHERE machine_id=? ORDER BY cree', [$m['id']])->fetchAll();
    $attente = count(array_filter($manques, fn($x) => !$x['ok_date']));
    $etat = [];
    $total = 0;
    $totdef = 0;
    foreach ($passages as $p) {
        $etat[$p['poste']] = $p['fin'] ? 'fait' : 'cours';
        $td = temps_defaut($p['id']);
        $totdef += $td;
        $total += ($p['fin'] ?? time()) - $p['debut'] - $td;
    } ?>
    <section class="of">
        <div class="entete">
            <h2>OF <?= e($m['num']) ?></h2>
            <div>
                <span class="badge"><?= e($m['type']) ?></span> <span class="badge">Montage : <?= chrono($total) ?></span> <span
                    class="badge <?= $totdef ? 'attente' : '' ?>">Défaut fournisseur : <?= chrono($totdef) ?></span>
                <span
                    class="badge <?= $attente ? 'attente' : 'ok' ?>"><?= $attente ? "$attente pièce(s) en attente" : 'Aucune pièce en attente' ?></span>
            </div>
        </div>
        <div class="postes"><?php foreach (POSTES as $i => $n): ?><span
                    class="<?= $etat[$i] ?? '' ?>"><?= $n ?></span><?php endforeach ?></div>
        <?php if ($passages): ?>
            <table>
                <thead>
                    <tr>
                        <th>Poste
                        <th>Opérateur
                        <th>Début
                        <th>Fin
                        <th>Montage
                        <th>Défaut fournisseur
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($passages as $p): ?>
                        <tr>
                            <td><?= POSTES[$p['poste']] ?>
                            <td><?= e($p['user']) ?>
                            <td><?= quand($p['debut']) ?>
                            <td><?= quand($p['fin']) ?>
                            <td><?= chrono(($p['fin'] ?? time()) - $p['debut'] - temps_defaut($p['id'])) ?>
                            <td><?= chrono(temps_defaut($p['id'])) ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table><?php endif ?>
        <?php table_defauts($m['id']) ?>
        <?php foreach ($manques as $x): ?>
            <p><b><?= e($x['piece']) ?></b> : manque au <?= POSTES[$x['poste']] ?> (<?= quand($x['cree']) ?>),
                <?= $x['ok_date'] ? 'montée au ' . POSTES[$x['ok_poste']] . ' par ' . e($x['ok_user']) . ' le ' . quand($x['ok_date']) : '<b>toujours en attente</b>' ?>
            </p>
        <?php endforeach ?>
    </section>
<?php endforeach ?>