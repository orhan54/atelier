<?php require '../lib.php';
$u = moi();
if ($u['role'] !== 'admin') {
    http_response_code(403);
    exit('Réservé à l\'admin.');
}
if ($_POST) {
    $login = strtolower(trim($_POST['login'] ?? ''));
    $mdp = $_POST['mdp'] ?? '';
    $role = $_POST['role'] ?? '';
    $moi = $login === $u['login'];
    if (isset($_POST['changer'])) {
        if ($moi)
            $msg = 'Vous ne pouvez pas changer votre propre rôle.';
        elseif (isset(ROLES[$role])) {
            q('UPDATE users SET role=? WHERE login=?', [$role, $login]);
            $msg = "Rôle de $login : " . ROLES[$role] . '.';
        }
    } elseif (isset($_POST['desactiver'])) {
        if ($moi)
            $msg = 'Vous ne pouvez pas désactiver votre propre compte.';
        else {
            q("UPDATE users SET mdp='' WHERE login=?", [$login]);
            $msg = "Compte $login désactivé.";
        }
    } elseif ($login === '' || strlen($mdp) < 8 || !isset(ROLES[$role])) {
        $msg = 'Identifiant et mot de passe (8 caractères minimum) obligatoires.';
    } else {
        // compte existant : seul le mot de passe change, le rôle est conservé
        q(
            'INSERT INTO users(login,mdp,role) VALUES(?,?,?) ON CONFLICT(login) DO UPDATE SET mdp=excluded.mdp',
            [$login, password_hash($mdp, PASSWORD_DEFAULT), $role]
        );
        $msg = "Compte $login enregistré.";
    }
    $_SESSION['msg'] = $msg ?? '';
    aller('admin.php');
}
$msg = $_SESSION['msg'] ?? '';
unset($_SESSION['msg']);
haut('Gestion des comptes'); ?>
<style>
    tbody tr {
        cursor: pointer
    }

    tbody tr:focus-within {
        background: #fff3c4
    }
</style>
<?php if ($msg): ?>
    <section class="alerte">
        <?= e($msg) ?>
    </section>
<?php endif ?>
<section>
    <h2>Nouveau compte ou nouveau mot de passe</h2>
    <form method="post">
        <?= csrf() ?>
        <input name="login" placeholder="Identifiant" required>
        <input name="mdp" type="password" placeholder="Mot de passe" autocomplete="new-password" required>
        <select name="role">
            <?php foreach (ROLES as $k => $n): ?>
                <option value="<?= $k ?>">
                    <?= e($n) ?>
                </option>
            <?php endforeach ?>
        </select>
        <button>Enregistrer</button>
    </form>
</section>
<section>
    <table>
        <thead>
            <tr>
                <th>Identifiant
                <th>État
                <th>Rôle et actions
            </tr>
        </thead>
        <tbody>
            <?php foreach (q('SELECT login,mdp,role FROM users ORDER BY login') as $x): ?>
                <tr onclick="if(!event.target.closest('select,button'))this.querySelector('select')?.focus()">
                    <td>
                        <?= e($x['login']) ?>
                    <td>
                        <?= $x['mdp'] === '' ? 'Désactivé' : 'Actif' ?>
                    <td>
                        <?php if ($x['login'] === $u['login']): ?>
                            <?= e(ROLES[$x['role']]) ?> (vous)
                        <?php else: ?>
                            <form method="post">
                                <?= csrf() ?><input type="hidden" name="login" value="<?= e($x['login']) ?>">
                                <select name="role">
                                    <?php foreach (ROLES as $k => $n): ?>
                                        <option value="<?= $k ?>" <?= $k === $x['role'] ? 'selected' : '' ?>>
                                            <?= e($n) ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                                <button name="changer">Changer le rôle</button> <button name="desactiver">Désactiver</button>
                            </form>
                        <?php endif ?>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</section>