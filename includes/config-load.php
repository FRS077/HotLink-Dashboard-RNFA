<?php
/*
 *   HotLink Dashboard — lecture et écriture de la configuration (config.php)
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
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

/*
 * Lecture de la configuration du Dashboard (config.php)
 *
 * Renvoie toujours un tableau complet : les réglages absents de config.php
 * (fichier manquant, vide ou ancien) prennent la valeur par défaut.
 * Usage : $config = include __DIR__ . '/config-load.php';
 */

if (!function_exists('hlConfigDefaults')) {
    function hlConfigDefaults()
    {
        return array(
            'cfgPttPin'      => '7',
            'cfgTty'         => '1',
            'cfgHostname'    => 'true',
            'cfgUptime'      => 'true',
            'cfgCpuStats'    => 'true',
            'cfgPublicIp'    => 'true',
            'cfgSsid'        => 'true',
            'cfgNetworking'  => 'true',
            'cfgSvxStatus'   => 'true',
            'cfgRefNodes'    => 'true',
            'cfgCallsign'    => 'true',
            'cfgDTMF'        => 'true',
            'cfgKernel'      => 'true',
            'cfgDetectSa'    => 'true',
            'cfgFreeSpace'   => 'true',
            'cfgTempOffset'  => 'true',
            'cfgAutoConnect' => 'true',
            'cfgNetAlert'    => 'true',
        );
    }

    function hlConfigFile()
    {
        return dirname(__DIR__) . '/config.php';
    }

    function hlConfigLoad()
    {
        $file = hlConfigFile();
        $cfg  = is_file($file) ? @include $file : null;
        if (!is_array($cfg)) {
            $cfg = array();
        }
        return array_merge(hlConfigDefaults(), $cfg);
    }

    /*
     * Remet les droits du site à www-data (fichiers copiés en root par FileZilla…).
     * Utilise /usr/local/bin/hotlink-fixperms, installé par la mise à jour.
     */
    function hlFixPerms()
    {
        if (!is_file('/usr/local/bin/hotlink-fixperms')) {
            return false;
        }
        exec('/usr/bin/sudo -n /usr/local/bin/hotlink-fixperms 2>/dev/null', $out, $rc);
        clearstatcache();
        return $rc === 0;
    }

    /*
     * Vérification automatique : si le site, config.php ou profiles/ ne sont plus modifiables
     * par le Dashboard (fichiers copiés en root…), les droits sont remis tout seuls.
     * Quelques tests de fichiers seulement : appelée à chaque page et avant chaque enregistrement.
     */
    function hlEnsurePerms()
    {
        static $done = false;
        if ($done) {
            return true;
        }
        $done = true;
        $web  = dirname(__DIR__);
        $chk  = [$web, $web . '/config.php', $web . '/profiles'];
        foreach ((array) glob($web . '/profiles/*') as $f) {
            $chk[] = $f;
        }
        clearstatcache();
        foreach ($chk as $p) {
            if (file_exists($p) && !is_writable($p)) {
                return hlFixPerms();
            }
        }
        return true;
    }

    /* Écrit config.php ; renvoie true si l'écriture a réussi */
    function hlConfigSave(array $cfg)
    {
        $file = hlConfigFile();
        $data = '<?php' . PHP_EOL . 'return ' . var_export($cfg, true) . ';' . PHP_EOL;
        $ok   = @file_put_contents($file, $data, LOCK_EX) !== false;
        if (!$ok && hlFixPerms()) {
            // droits corrigés automatiquement : nouvel essai
            $ok = @file_put_contents($file, $data, LOCK_EX) !== false;
        }
        if ($ok && function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
        return $ok;
    }
}

if (!function_exists('hlCurrentTz')) {
    /* Fuseau horaire du système : /etc/timezone, sinon le lien /etc/localtime */
    function hlCurrentTz()
    {
        $tz = is_readable('/etc/timezone') ? trim((string) file_get_contents('/etc/timezone')) : '';
        if ($tz === '' && is_link('/etc/localtime')) {
            $l = (string) readlink('/etc/localtime');
            $p = strpos($l, 'zoneinfo/');
            $tz = ($p === false) ? '' : substr($l, $p + 9);
        }
        return $tz;
    }
}

return hlConfigLoad();
