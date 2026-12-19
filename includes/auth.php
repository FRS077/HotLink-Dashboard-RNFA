<?php
/*
 *   HotLink Dashboard — protection par mot de passe
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   - Mot de passe stocké chiffré (password_hash / bcrypt, en JSON) dans profiles/hl-auth.php :
 *       · dossier conservé par les mises à jour (rsync --exclude profiles) et exclu de Git ;
 *       · fichier PHP : le serveur l'exécute, son contenu n'est jamais envoyé au navigateur.
 *   - Cookie "hl_auth" : jeton HMAC qui ne révèle rien du mot de passe ; il change
 *     quand le mot de passe change (toutes les sessions sont alors déconnectées).
 *   - Ancien format (assets/pwd_<sha256(mac)> en clair) : reconnu, puis converti
 *     à la première connexion réussie.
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
 */

if (!function_exists('hlAuthOk')) {

    function hlAuthFile()
    {
        return dirname(__DIR__) . '/profiles/hl-auth.php';
    }

    function hlAuthLegacyFile()
    {
        $mac = trim((string) @file_get_contents('/sys/class/net/eth0/address'));
        return dirname(__DIR__) . '/assets/pwd_' . hash('sha256', $mac);
    }

    /* Données actuelles : ['hash' => bcrypt, 'secret' => …, 'legacy' => mot de passe en clair (ancien format)] */
    function hlAuthData($reload = false)
    {
        if (!$reload && isset($GLOBALS['hlAuthCache'])) {
            return $GLOBALS['hlAuthCache'];
        }
        $d = ['hash' => '', 'secret' => '', 'legacy' => ''];
        $f = hlAuthFile();
        if (is_file($f)) {
            // lu comme texte (pas d'include : pas de cache opcache, pas de code exécuté)
            $raw = (string) @file_get_contents($f);
            $pos = strpos($raw, '?>');
            $a   = json_decode(($pos === false) ? $raw : substr($raw, $pos + 2), true);
            if (is_array($a) && !empty($a['hash'])) {
                $d['hash']   = (string) $a['hash'];
                $d['secret'] = isset($a['secret']) ? (string) $a['secret'] : '';
            }
        }
        if ($d['hash'] === '') {
            $l = hlAuthLegacyFile();
            if (is_file($l)) {
                $d['legacy'] = (string) file_get_contents($l);
            }
        }
        return $GLOBALS['hlAuthCache'] = $d;
    }

    function hlAuthEnabled()
    {
        $d = hlAuthData();
        return $d['hash'] !== '' || $d['legacy'] !== '';
    }

    function hlAuthToken()
    {
        $d = hlAuthData();
        if ($d['hash'] !== '') {
            return hash_hmac('sha256', 'hotlink-session', $d['secret'] . $d['hash']);
        }
        if ($d['legacy'] !== '') {
            return hash_hmac('sha256', 'hotlink-session-legacy', $d['legacy'] . hlAuthLegacyFile());
        }
        return '';
    }

    /* Accès autorisé : pas de mot de passe, ou cookie de session valide */
    function hlAuthOk()
    {
        if (!hlAuthEnabled()) {
            return true;
        }
        return isset($_COOKIE['hl_auth']) && hash_equals(hlAuthToken(), (string) $_COOKIE['hl_auth']);
    }

    function hlAuthVerify($pwd)
    {
        $d = hlAuthData();
        if ($d['hash'] !== '') {
            return password_verify((string) $pwd, $d['hash']);
        }
        if ($d['legacy'] !== '') {
            return hash_equals($d['legacy'], (string) $pwd);
        }
        return true;
    }

    function hlAuthSetCookie()
    {
        $t = hlAuthToken();
        if ($t === '') {
            return;
        }
        setcookie('hl_auth', $t, ['expires' => time() + 3600 * 24 * 30, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        $_COOKIE['hl_auth'] = $t;
    }

    function hlAuthClearCookie()
    {
        setcookie('hl_auth', '', ['expires' => time() - 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        unset($_COOKIE['hl_auth']);
    }

    /* Définit ('' = supprime) le mot de passe. Le système doit être en écriture (toggleFS). */
    function hlAuthSave($pwd)
    {
        $pwd = (string) $pwd;
        $f   = hlAuthFile();
        $ok  = true;
        $data = ($pwd === '') ? null : ['hash' => password_hash($pwd, PASSWORD_DEFAULT), 'secret' => bin2hex(random_bytes(16))];
        for ($try = 0; $try < 2; $try++) {
            if ($data === null) {
                $ok = !is_file($f) || @unlink($f);
            } else {
                if (!is_dir(dirname($f))) {
                    @mkdir(dirname($f), 0755, true);
                }
                /* fichier .php qui s'arrête aussitôt s'il est appelé depuis le web ; données JSON en fin de fichier */
                $ok = @file_put_contents($f, '<?php http_response_code(404); exit; /* HotLink : mot de passe chiffré — ne pas publier */ ?>' . PHP_EOL .
                    json_encode($data) . PHP_EOL, LOCK_EX) !== false;
                if ($ok) {
                    @chmod($f, 0640);
                }
            }
            // échec (fichiers copiés en root) : droits remis automatiquement, puis nouvel essai
            if ($ok || !function_exists('hlFixPerms') || !hlFixPerms()) {
                break;
            }
        }
        // l'ancien fichier en clair n'a plus lieu d'être
        $l = hlAuthLegacyFile();
        if ($ok && is_file($l)) {
            @unlink($l);
        }
        hlAuthData(true);
        return $ok;
    }

    /* Refuse la requête si l'utilisateur n'est pas connecté (fichiers ajax / flux) */
    function hlAuthGuard($json = false)
    {
        if (hlAuthOk()) {
            return;
        }
        http_response_code(403);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => 'Session expirée : rechargez la page et reconnectez-vous.']);
        } else {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Session expirée : rechargez la page et reconnectez-vous.';
        }
        exit;
    }
}
