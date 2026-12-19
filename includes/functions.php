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
 */

/*
 * Common functions
 */

// Static variables
$config       = include __DIR__ . '/config-load.php';
require_once __DIR__ . '/auth.php';

$cfgFile      = '/opt/rolink/conf/rolink.conf';
$cfgELFile    = '/opt/rolink/conf/svxlink.d/ModuleEchoLink.conf';
$cfgRefFile   = '/opt/rolink/conf/rolink.json';
$tmpRefFile   = '/tmp/rolink.json.tmp';
$verFile      = '/opt/rolink/version';
$hwCache      = '/tmp/hw_cache.json';
$remoteVerUrl = 'https://rolink.network/data/version';
$cfgRefData   = json_decode(file_get_contents($cfgRefFile), true);
$pinsArray    = [2, 3, 6, 7, 10, 18, 19];

// Switch file system status (ReadWrite <-> ReadOnly)
function toggleFS($status)
{
    // avant d'écrire : droits du site remis automatiquement si besoin
    if ($status && function_exists('hlEnsurePerms')) {
        hlEnsurePerms();
    }
    if (!preg_match('/ro,ro/', file_get_contents('/etc/fstab'))) {
        return;
    }

    exec('/usr/bin/cat /proc/mounts | grep -Po \'(?<=(ext4\s)).*(?=,noatime)\'', $prevStatus);
    $changeTo = ($status) ? '/usr/bin/sudo /usr/bin/mount -o remount,rw /' : '/usr/bin/sudo /usr/bin/mount -o remount,ro /';
    exec($changeTo);
    sleep(1);
    exec('/usr/bin/cat /proc/mounts | grep -Po \'(?<=(ext4\s)).*(?=,noatime)\'', $afterStatus);
    if ($status && $prevStatus[0] == 'ro' & $afterStatus[0] == 'ro' ||
        !$status && $prevStatus[0] == 'rw' & $afterStatus[0] == 'rw') {
        echo 'Impossible de changer le mode du système de fichiers !<br/>Veuillez redémarrer le HotLink.';
        exit(1);
    }
}

function serviceControl($service, $action)
{
    exec('/usr/bin/sudo /usr/bin/systemctl ' . $action . ' ' . $service);
}

/* Prevent SA818 TX state = on */
function unstick()
{
    global $config;
    $pinPath = '/sys/class/gpio/gpio' . $config['cfgPttPin'] . '/value';
    exec('/usr/bin/sudo /usr/bin/chmod guo+rw ' . $pinPath . '; /usr/bin/echo 0 > ' . $pinPath);
}

/* GPSD */
function gpsd()
{
    $gpsdSock = fsockopen('localhost', 2947, $errno, $errstr, 2);
    $device   = shell_exec('/usr/bin/sudo /opt/rolink/scripts/init aprs');
    if (!$gpsdSock) {
        return '{"class":"ERROR","message":"' . $errstr . '"}';
    }
    $request = "?WATCH={\"enable\":true,\"json\":true,\"scaled\":true}\n";
    fwrite($gpsdSock, $request);
    usleep(750);
    $request = "?POLL;\n";
    fwrite($gpsdSock, $request);
    usleep(750);
    $response = '';
    for ($tries = 0; $tries < 10; $tries++) {
        $line = fgets($gpsdSock, 20000);
        if (preg_match('/{"class":"POLL".+}/i', $line, $m)) {
            $response = $m[0];
            break;
        }
    }
    fclose($gpsdSock);
    if (!empty($device)) {
        $response = $device;
    }

    if (!$response) {
        $response = '{"class":"ERROR","message":"no response from GPS daemon"}';
    }
    return $response;
}

/* Handle JS/CSS changes */
function cacheBuster($target)
{
    // date + taille du fichier : sans relire tout le fichier à chaque page
    return @filemtime($target) . '-' . @filesize($target);
}

if (!function_exists('hlSvxRunning')) {
    /* SVXLink lancé ? (lecture de /proc, sans lancer de commande) */
    function hlSvxRunning()
    {
        foreach (glob('/proc/[0-9]*/comm') as $f) {
            if (trim((string) @file_get_contents($f)) === 'svxlink') {
                return true;
            }
        }
        return false;
    }
}

/*
 * Version du Dashboard affichée (bas de page, Mise à jour, Aide)
 * .hl-version est écrit par update-dash.sh à chaque mise à jour : « 2.0.3|19/12/2026|abc1234 »
 *   2.0   = contenu du fichier "version" du dépôt
 *   .3    = nombre de publications depuis la dernière modification de ce fichier
 * Renvoie ['label' => '2.0.3', 'date' => '19/12/2026', 'sha' => 'abc1234']
 */
if (!function_exists('hlDashVersion')) {
    function hlDashVersion()
    {
        $web = dirname(__DIR__);
        $raw = is_readable($web . '/.hl-version') ? trim((string) file_get_contents($web . '/.hl-version')) : '';
        if (preg_match('/^(\d+(?:\.\d+)+)\|([0-9\/]*)\|([0-9a-f]{0,40})$/', $raw, $m)) {
            return ['label' => $m[1], 'date' => $m[2], 'sha' => substr($m[3], 0, 7)];
        }
        // sans le nouveau script de mise à jour : fichier "version" du dépôt
        $f = $web . '/version';
        return [
            'label' => is_readable($f) ? trim((string) file_get_contents($f)) : 'inconnue',
            'date'  => is_readable($f) ? date('d/m/Y', (int) filemtime($f)) : '',
            'sha'   => '',
        ];
    }
}

/*
 * Liste des réflecteurs de rolink.conf telle qu'affichée dans le champ « Réflecteur » :
 * ligne HOSTS= non commentée (sans les « :port »), sinon HOST=. Ex. "f62dmr.fr" ou "a.fr,b.fr".
 */
if (!function_exists('hlCfgReflectorList')) {
    function hlCfgReflectorList($txt)
    {
        if (preg_match('/^[ \t]*HOSTS[ \t]*=[ \t]*(\S+)/m', (string) $txt, $m)) {
            $list = [];
            foreach (explode(',', $m[1]) as $h) {
                $h = preg_replace('/:\d+$/', '', trim($h));
                if ($h !== '') {
                    $list[] = $h;
                }
            }
            return implode(',', $list);
        }
        return preg_match('/^[ \t]*HOST[ \t]*=[ \t]*(\S+)/m', (string) $txt, $m) ? $m[1] : '';
    }
}

/*
 * Réflecteur utilisé par SVXLink, lu dans rolink.conf (lignes non commentées) :
 * HOSTS= (SVXLink récent) avant HOST= ; « adresse:port » accepté ; port sinon dans HOST_PORT= ou PORT=.
 * Renvoie ['host' => 'rnfa.fr', 'port' => '5300'] (valeurs vides si inconnues).
 */
if (!function_exists('hlReflectorAddr')) {
    function hlReflectorAddr()
    {
        $r   = ['host' => '', 'port' => ''];
        $cfg = '/opt/rolink/conf/rolink.conf';
        $txt = is_readable($cfg) ? (string) file_get_contents($cfg) : '';
        $val = function ($key) use ($txt) {
            return preg_match('/^[ \t]*' . $key . '[ \t]*=[ \t]*"?([^"\r\n]*)"?/m', $txt, $m) ? trim($m[1]) : '';
        };
        $h = $val('HOSTS');
        if ($h === '') {
            $h = $val('HOST');
        }
        $h = trim(explode(',', $h)[0]);
        if (preg_match('/^(.+):(\d+)$/', $h, $m)) {
            $h         = $m[1];
            $r['port'] = $m[2];
        }
        $r['host'] = $h;
        if ($r['port'] === '') {
            $r['port'] = $val('HOST_PORT') !== '' ? $val('HOST_PORT') : $val('PORT');
        }
        $r['port'] = preg_replace('/\D/', '', $r['port']);
        return $r;
    }
}

/* État de la liaison au réflecteur d'après la fin du journal : 'ok', 'down', 'gpio' ou 'unknown' */
if (!function_exists('hlRefState')) {
    function hlRefState()
    {
        $log = '/tmp/svxlink.log';
        if (!function_exists('hlSvxRunning') || !hlSvxRunning() || !is_readable($log)) {
            return 'unknown';
        }
        $fh = @fopen($log, 'rb');
        if (!$fh) {
            return 'unknown';
        }
        $size = filesize($log);
        if ($size > 262144) {
            fseek($fh, -262144, SEEK_END);
        }
        $txt = (string) stream_get_contents($fh);
        fclose($fh);
        if (!preg_match_all('/(Could not open GPIO|Disconnected|Connection established)/', $txt, $m)) {
            return 'unknown';
        }
        $last = end($m[1]);
        return ($last === 'Connection established') ? 'ok' : (($last === 'Disconnected') ? 'down' : 'gpio');
    }
}

/* Return version & date */
function version()
{
    global $verFile;
    $v         = [];
    $localData = file_get_contents($verFile);
    if ($localData === false) {
        return false;
    }
    $data        = explode('|', $localData);
    $v['date']   = (int) $data[0];
    $v['number'] = $data[1];
    return $v;
}

/* Check environment */
function checkEnvironment()
{
    global $cfgFile;
    if (!is_file($cfgFile)) {
        return '<div class="alert alert-danger text-center" role="alert">Le système SVXLink du HotLink n’est pas installé !</div>';
    }
    return false;
}

/* Detect SA8x8 (port & firmware)*/
function sa8x8Detect()
{
    global $hwCache;

    $cachedData = readFromCache($hwCache, 'sa8x8');
    if ($cachedData !== null) {
        return $cachedData;
    }
    // module non détecté il y a moins de 10 min : on ne réinterroge pas le port série
    $none = readFromCache($hwCache, 'sa8x8None');
    if ($none !== null && time() - (int) $none < 600) {
        return null;
    }

    $version = version();
    if ($version && $version['date'] >= 20230126) {
        $sysReply = shell_exec('/usr/bin/sudo /opt/rolink/scripts/init sa_detect');
        if (!empty($sysReply)) {
            $sysData         = explode('|', $sysReply);
            $ttyPortDetected = (int) $sysData[0];
            $sa8x8Firmware   = str_replace("+VERSION:", "", trim($sysData[1]));
            $data            = ['port' => $ttyPortDetected, 'version' => $sa8x8Firmware];
            writeToCache($hwCache, 'sa8x8', $data);
            return $data;
        }
        writeToCache($hwCache, 'sa8x8None', time());
    }
    return null;
}

/* Return external IP */
function getExtIp()
{
    global $hwCache;

    $cachedIp = readFromCache($hwCache, 'publicIp');
    if ($cachedIp !== null && time() - $cachedIp['ts'] < 300) {
        return $cachedIp['ip'];
    }

    // échec récent (pas d'Internet) : on ne réessaie pas avant 2 min, la page reste rapide
    $failed = readFromCache($hwCache, 'publicIpFail');
    if ($failed !== null && time() - (int) $failed < 120) {
        return null;
    }

    exec("/usr/bin/dig @resolver4.opendns.com myip.opendns.com +short +time=2 +tries=1 2>/dev/null", $getIP);
    if (isset($getIP[0]) && filter_var($getIP[0], FILTER_VALIDATE_IP) !== false) {
        $ip = $getIP[0];
    } else {
        $ctx   = stream_context_create(['http' => ['timeout' => 3]]);
        $getIP = trim((string) @file_get_contents('http://ipecho.net/plain', false, $ctx));
        if (filter_var($getIP, FILTER_VALIDATE_IP) !== false) {
            $ip = $getIP;
        }
    }

    if (isset($ip)) {
        $data = ['ip' => $ip, 'ts' => time()];
        writeToCache($hwCache, 'publicIp', $data);
        return $ip;
    }
    writeToCache($hwCache, 'publicIpFail', time());

    return null;
}

function readFromCache($cacheFile, $key)
{
    if (is_file($cacheFile) && is_readable($cacheFile)) {
        $data = json_decode(file_get_contents($cacheFile), true);
        if (isset($data[$key])) {
            return $data[$key];
        }
    }
    return null;
}

function writeToCache($cacheFile, $key, $value)
{
    $data = [];
    if (is_file($cacheFile) && is_readable($cacheFile)) {
        $data = json_decode(file_get_contents($cacheFile), true);
    }
    $data[$key] = $value;
    file_put_contents($cacheFile, json_encode($data));
}

function dashPassword($operation = null, $password = '')
{
    // Mot de passe : voir includes/auth.php (stockage chiffré, jeton de session)
    switch ($operation) {
        case "get":
            // ne renvoie jamais le mot de passe : seulement un indicateur "défini"
            return hlAuthEnabled() ? '********' : null;
        case "set":
            return hlAuthSave($password);
        case "check":
            if (!hlAuthOk()) {
                require_once __DIR__ . '/access.php';
                exit;
            }
            break;
    }
}
