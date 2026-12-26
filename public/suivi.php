<?php require '../lib.php';
require '../defauts.php';
$u = moi();
$rech = strtoupper(trim($_GET['of'] ?? ''));
$machines = q('SELECT * FROM machines WHERE ?="" OR instr(num,?)>0 OR instr(code,?)>0 ORDER BY id DESC', [$rech, $rech, $rech])->fetchAll();
haut('Suivi des machines'); ?>
<style>
    .onglets {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        background: #e9eef0;
        padding: 6px;
        border-radius: 14px;
        margin: 16px 0
    }

    .onglets button {
        flex: 1;
        margin: 0;
        background: transparent;
        color: #17252b
    }

    .onglets button:hover {
        background: #fff
    }

    .onglets button.on {
        background: #17252b;
        color: #fff;
        box-shadow: inset 0 -4px #f2b705
    }

    .tuiles {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(115px, 1fr));
        gap: 8px;
        margin-bottom: 14px
    }

    .tuiles button {
        margin: 0;
        background: #fff;
        color: #17252b;
        border: 1px solid #d5dde1;
        border-top: 5px solid #cbd3d6;
        line-height: 1.4
    }

    .tuiles button small {
        display: block;
        font-weight: 400
    }

    .tuiles button:hover {
        background: #f6f8f9
    }

    .tuiles .fait {
        border-top-color: #17252b
    }

    .tuiles .cours {
        border-top-color: #f2b705;
        background: #fff8df
    }

    .tuiles button.on {
        background: #17252b;
        color: #fff
    }

    main {
        max-width: 1500px
    }

    .of table {
        min-width: 0;
        font-size: .95rem
    }

    .of th {
        white-space: nowrap
    }

    .of td {
        overflow-wrap: normal;
        vertical-align: top
    }

    .of td small {
        display: block;
        color: #5a6b73;
        white-space: nowrap;
        margin-top: 2px
    }

    .of .badge {
        display: inline-block;
        white-space: nowrap
    }

    [data-panneau] {
        overflow-x: auto
    }

    .manques td:first-child {
        width: 28%
    }

    .manques td:nth-child(3) {
        width: 30%
    }

    @media(max-width:900px) {

        .of table,
        .of tbody,
        .of tr,
        .of td {
            display: block;
            width: auto !important
        }

        .of thead {
            display: none
        }

        .of tr {
            border: 1px solid #d5dde1;
            border-left: 5px solid #f2b705;
            border-radius: 10px;
            margin-bottom: 10px;
            padding: 6px 0
        }

        .of tr[hidden] {
            display: none
        }

        .of td {
            border: 0;
            padding: 5px 12px
        }

        .of td::before {
            content: attr(data-label);
            display: block;
            font-size: .72rem;
            text-transform: uppercase;
            color: #5a6b73
        }
    }
</style>
<section>
    <form class="recherche">
        <input type="search" name="of" value="<?= e($rech) ?>" placeholder="Code machine (ex. OF1006)">
        <button>Rechercher</button>
        <?php if ($rech !== ''): ?><a href="suivi.php">Tout afficher</a>
        <?php endif ?>
    </form>
</section>
<?php if (!$machines): ?>
    <section>Aucun OF trouvé.</section>
<?php endif ?>
<?php foreach ($machines as $m):
    $passages = q('SELECT * FROM passages WHERE machine_id=? ORDER BY debut,id', [$m['id']])->fetchAll();
    $manques = q('SELECT * FROM manques WHERE machine_id=? ORDER BY cree', [$m['id']])->fetchAll();
    $nbDef = q('SELECT COUNT(*) FROM defauts WHERE machine_id=?', [$m['id']])->fetchColumn();
    $montage = [];
    $defaut = [];
    $etat = [];
    foreach ($passages as $k => $p) {
        $i = $p['poste'];
        $td = temps_defaut($p['id']);
        $passages[$k]['td'] = $td;
        $passages[$k]['tm'] = ($p['fin'] ?? time()) - $p['debut'] - $td;
        $montage[$i] = ($montage[$i] ?? 0) + $passages[$k]['tm'];
        $defaut[$i] = ($defaut[$i] ?? 0) + $td;
        $etat[$i] = $p['fin'] ? 'fait' : 'cours';
    } ?>
    <section class="of">
        <div class="entete">
            <h2>
                <?= e(titre_of($m)) ?>
            </h2>
            <div><span class="badge">
                    <?= e($m['type']) ?>
                </span>
                <span class="badge">Montage total :
                    <?= chrono(array_sum($montage)) ?>
                </span>
            </div>
        </div>
        <div class="onglets">
            <button type="button" class="on" data-v="prod">Production</button>
            <button type="button" data-v="manques">Pièces manquantes (
                <?= count($manques) ?>)
            </button>
            <button type="button" data-v="defauts">Défauts fournisseur (
                <?= $nbDef ?>)
            </button>
        </div>

        <div data-panneau="prod">
            <div class="tuiles">
                <?php foreach (POSTES as $i => $n): ?>
                    <button type="button" data-p="<?= $i ?>" class="<?= $etat[$i] ?? '' ?>">
                        <?= $n ?><small>
                            <?= isset($montage[$i]) ? chrono($montage[$i]) : '-' ?>
                        </small>
                    </button>
                <?php endforeach ?>
            </div>
            <p>Cliquez sur un poste pour voir son détail, recliquez pour tout afficher.</p>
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
                        <tr data-p="<?= $p['poste'] ?>">
                            <td>
                                <?= POSTES[$p['poste']] ?>
                            <td>
                                <?= e($p['user']) ?>
                            <td>
                                <?= quand($p['debut']) ?>
                            <td>
                                <?= $p['fin'] ? quand($p['fin']) : 'En cours' ?>
                            <td>
                                <?= chrono($p['tm']) ?>
                            <td>
                                <?= chrono($p['td']) ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>

        <div data-panneau="manques" hidden>
            <?php if (!$manques): ?>
                <p>Aucune pièce manquante.</p>
            <?php else: ?>
                <table class="manques">
                    <thead>
                        <tr>
                            <th>Pièce
                            <th>Signalement
                            <th>Commentaire
                            <th>Montage
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($manques as $x): ?>
                            <tr>
                                <td><b>
                                        <?= e($x['piece']) ?>
                                    </b>
                                <td>
                                    <?= POSTES[$x['poste']] ?><small>
                                        <?= e($x['user']) ?> ·
                                        <?= quand($x['cree']) ?>
                                    </small>
                                <td>
                                    <?= e($x['note'] ?: '-') ?>
                                <td>
                                    <?php if ($x['ok_date']): ?><span class="badge ok">✓ Montée au
                                            <?= POSTES[$x['ok_poste']] ?>
                                        </span><small>
                                            <?= e($x['ok_user']) ?> ·
                                            <?= quand($x['ok_date']) ?>
                                        </small>
                                    <?php else: ?><span class="badge attente">En attente</span>
                                    <?php endif ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            <?php endif ?>
        </div>

        <div data-panneau="defauts" hidden>
            <?php if ($nbDef)
                table_defauts($m['id']);
            else
                echo '<p>Aucun défaut fournisseur.</p>'; ?>
        </div>
    </section>
<?php endforeach ?>
<script>
    // reprend le titre de chaque colonne pour l'affichage en fiches
    document.querySelectorAll('.of table').forEach(t => {
        const titres = [...t.querySelectorAll('th')].map(th => th.textContent.trim());
        t.querySelectorAll('tbody tr').forEach(tr => [...tr.cells].forEach((td, i) => td.dataset.label = titres[i]));
    });
    document.querySelectorAll('.of').forEach(of => of.addEventListener('click', ev => {
        const b = ev.target.closest('button'); if (!b) return;
        if (b.dataset.v) {
            of.querySelectorAll('[data-v]').forEach(x => x.classList.toggle('on', x === b));
            of.querySelectorAll('[data-panneau]').forEach(x => x.hidden = x.dataset.panneau !== b.dataset.v);
        } else if (b.dataset.p !== undefined) {
            const choix = b.classList.contains('on') ? null : b.dataset.p;
            of.querySelectorAll('.tuiles button').forEach(x => x.classList.toggle('on', x.dataset.p === choix));
            of.querySelectorAll('tr[data-p]').forEach(x => x.hidden = choix !== null && x.dataset.p !== choix);
        }
    }));
</script>