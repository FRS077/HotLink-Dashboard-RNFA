<?php
/*
 *   HotLink Dashboard RNFA — création FRS077 Romuald
 *   Copyright (C) 2024 by Razvan Marin YO6NAM / www.xpander.ro
 *   Modifications : Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   This program is free software; you can redistribute it and/or modify
 *   it under the terms of the GNU General Public License as published by
 *   the Free Software Foundation; either version 2 of the License, or
 *   (at your option) any later version.
 *
 *   This program is distributed in the hope that it will be useful,
 *   but WITHOUT ANY WARRANTY; without even the implied warranty of
 *   MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *   GNU General Public License for more details.
 *
 *   You should have received a copy of the GNU General Public License
 *   along with this program; if not, write to the Free Software
 *   Foundation, Inc., 675 Mass Ave, Cambridge, MA 02139, USA.
 *
 *   Page de connexion (affichée par dashPassword('check') quand un mot de passe est défini).
 *   Portions of this script based on http://www.phptoys.com/product/micro-protector.html
 */

require_once __DIR__ . '/auth.php';

$hlLoginError = false;
if (isset($_POST['submit_pwd'])) {
    $pwd = isset($_POST['passwd']) ? (string) $_POST['passwd'] : '';
    if (hlAuthVerify($pwd)) {
        // ancien mot de passe en clair : conversion au format chiffré
        $d = hlAuthData();
        if ($d['hash'] === '' && $d['legacy'] !== '' && function_exists('toggleFS')) {
            toggleFS(true);
            hlAuthSave($d['legacy']);
            toggleFS(false);
        }
        hlAuthSetCookie();
        $back = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : './';
        if ($back === '' || $back[0] !== '/') {
            $back = './';
        }
        header('Location: ' . $back);
        exit;
    }
    sleep(2); // ralentit les essais au hasard
    $hlLoginError = true;
}
hlLoginForm($hlLoginError);
exit;

function hlLoginForm($error)
{
    $base = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/includes/') !== false || strpos($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/') !== false) ? '../' : '';
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — HotLink Dashboard RNFA</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo $base; ?>assets/fav/hotlink.svg">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('hl-theme');
                if (!t) t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', t);
            } catch (e) {}
        })();
    </script>
    <link href="<?php echo $base; ?>css/modern.css" rel="stylesheet">
</head>
<body class="hl-login-page">
    <form class="hl-login" method="post" action="">
        <div class="hl-login-head">
            <svg class="hl-logo" viewBox="0 0 48 48" aria-hidden="true">
                <path d="M24 20 L16 44 M24 20 L32 44 M19 35 H29 M17.5 40 H30.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square"/>
                <circle cx="24" cy="17" r="3" fill="currentColor"/>
                <path class="hl-w1" d="M17 11 A10 10 0 0 0 17 23 M31 11 A10 10 0 0 1 31 23" fill="none" stroke="currentColor" stroke-width="2"/>
                <path class="hl-w2" d="M12 6 A17 17 0 0 0 12 28 M36 6 A17 17 0 0 1 36 28" fill="none" stroke="currentColor" stroke-width="2"/>
            </svg>
            <div><b>HOTLINK</b><small>DASHBOARD · RNFA</small></div>
        </div>
        <label for="passwd">Mot de passe</label>
        <input type="password" id="passwd" name="passwd" autocomplete="current-password" autofocus required>
        <?php if ($error) { ?><div class="hl-login-err">Mot de passe incorrect.</div><?php } ?>
        <button type="submit" name="submit_pwd" value="1">Se connecter</button>
    </form>
</body>
</html>
<?php
}
