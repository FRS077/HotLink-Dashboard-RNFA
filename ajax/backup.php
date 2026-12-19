<?php
/*
 *   HotLink Dashboard — sauvegarde / restauration de la configuration
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   POST action=download [mem=<mémoires SA818 du navigateur, JSON>]
 *        -> fichier hotlink-<hôte>-<date>.tar.gz
 *   POST action=restore + fichier "backup"
 *        -> JSON {ok, message, mem}
 *
 *   Contenu de la sauvegarde (dossier hotlink-backup/) :
 *     rolink.conf, rolink.json, profiles/*.json, sa818pgm.log,
 *     settings.json (réglages du Dashboard), sa818-memoires.json, manifest.txt
 *   Ne contient PAS : le mot de passe du Dashboard, le Wi-Fi.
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

include __DIR__ . '/../includes/functions.php';

// Accès réservé aux utilisateurs connectés (si un mot de passe est défini)
hlAuthGuard(true);

// Fuseau du HotLink (dates du manifeste et du nom de fichier)
$hlTz = is_readable('/etc/timezone') ? trim(file_get_contents('/etc/timezone')) : '';
if ($hlTz !== '' && in_array($hlTz, timezone_identifiers_list(), true)) {
    date_default_timezone_set($hlTz);
}

const HL_CONF     = '/opt/rolink/conf/rolink.conf';
const HL_JSON     = '/opt/rolink/conf/rolink.json';
define('HL_WEB', realpath(__DIR__ . '/..'));
define('HL_PROFILES', HL_WEB . '/profiles');
define('HL_CONFIG', HL_WEB . '/config.php');

$action = isset($_POST['action']) ? $_POST['action'] : '';
if ($action === 'download') {
    hlBackupDownload();
} elseif ($action === 'restore') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(hlBackupRestore());
} else {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'message' => 'Action inconnue']);
}
exit;

/* ------------------------------------------------------------------ */

function hlTmpDir()
{
    $d = sys_get_temp_dir() . '/hlbk-' . bin2hex(random_bytes(6));
    mkdir($d, 0700);
    return $d;
}

function hlRmTree($dir)
{
    if (!is_dir($dir)) {
        return;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() && !$f->isLink() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($dir);
}

/* Construit le dossier hotlink-backup/ dans $root et renvoie son chemin */
function hlBuildTree($root, $memJson = null)
{
    $b = $root . '/hotlink-backup';
    mkdir($b . '/profiles', 0700, true);
    $list = [];
    if (is_readable(HL_CONF)) {
        copy(HL_CONF, $b . '/rolink.conf');
        $list[] = 'rolink.conf';
    }
    if (is_readable(HL_JSON)) {
        copy(HL_JSON, $b . '/rolink.json');
        $list[] = 'rolink.json';
    }
    foreach (glob(HL_PROFILES . '/*.json') ?: [] as $p) {
        copy($p, $b . '/profiles/' . basename($p));
        $list[] = 'profiles/' . basename($p);
    }
    if (is_readable(HL_PROFILES . '/sa818pgm.log')) {
        copy(HL_PROFILES . '/sa818pgm.log', $b . '/sa818pgm.log');
        $list[] = 'sa818pgm.log';
    }
    $cfg = is_readable(HL_CONFIG) ? (include HL_CONFIG) : [];
    if (is_array($cfg)) {
        file_put_contents($b . '/settings.json', json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $list[] = 'settings.json';
    }
    if ($memJson !== null) {
        $mem = json_decode($memJson, true);
        if (is_array($mem)) {
            file_put_contents($b . '/sa818-memoires.json', json_encode($mem, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $list[] = 'sa818-memoires.json';
        }
    }
    $ver = is_readable(HL_WEB . '/version') ? trim(file_get_contents(HL_WEB . '/version')) : '';
    file_put_contents($b . '/manifest.txt',
        "HotLink Dashboard - sauvegarde de configuration\n" .
        'Hôte    : ' . gethostname() . "\n" .
        'Date    : ' . date('Y-m-d H:i:s') . "\n" .
        'Version : ' . $ver . "\n" .
        "Fichiers :\n  " . implode("\n  ", $list) . "\n\n" .
        "ATTENTION : rolink.conf et les profils contiennent la clé d'authentification\n" .
        "du réflecteur. Ne partagez pas ce fichier.\n");
    return $b;
}

function hlBackupDownload()
{
    $mem  = isset($_POST['mem']) ? (string) $_POST['mem'] : null;
    $tmp  = hlTmpDir();
    hlBuildTree($tmp, $mem);
    $name = 'hotlink-' . preg_replace('/[^A-Za-z0-9-]/', '-', gethostname()) . '-' . date('Y-m-d') . '.tar.gz';
    $out  = $tmp . '/' . $name;
    exec('tar -czf ' . escapeshellarg($out) . ' -C ' . escapeshellarg($tmp) . ' hotlink-backup 2>&1', $o, $rc);
    if ($rc !== 0 || !is_file($out)) {
        hlRmTree($tmp);
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => 'Impossible de créer l’archive : ' . implode(' ', $o)]);
        return;
    }
    header('Content-Type: application/gzip');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($out));
    header('Cache-Control: no-store');
    readfile($out);
    hlRmTree($tmp);
}

/* Liste des membres autorisés dans l'archive */
function hlAllowed($name)
{
    return (bool) preg_match('#^(\./)?hotlink-backup/?$#', $name)
        || (bool) preg_match('#^(\./)?hotlink-backup/profiles/?$#', $name)
        || (bool) preg_match('#^(\./)?hotlink-backup/(rolink\.conf|rolink\.json|settings\.json|sa818pgm\.log|sa818-memoires\.json|manifest\.txt)$#', $name)
        || (bool) preg_match('#^(\./)?hotlink-backup/profiles/[A-Za-z0-9._-]{1,80}\.json$#', $name);
}

function hlBackupRestore()
{
    if (empty($_FILES['backup']) || $_FILES['backup']['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => 'Aucun fichier reçu.'];
    }
    if ($_FILES['backup']['size'] > 2 * 1024 * 1024) {
        return ['ok' => false, 'message' => 'Fichier trop gros (2 Mo maximum).'];
    }
    $tmp = hlTmpDir();
    $arc = $tmp . '/in.tar.gz';
    move_uploaded_file($_FILES['backup']['tmp_name'], $arc);

    // 1. Contrôle du contenu : fichiers ordinaires et dossiers uniquement, noms connus
    exec('tar -tvzf ' . escapeshellarg($arc) . ' 2>/dev/null', $verbose, $rc);
    exec('tar -tzf ' . escapeshellarg($arc) . ' 2>/dev/null', $names, $rc2);
    if ($rc !== 0 || $rc2 !== 0 || empty($names) || count($verbose) !== count($names)) {
        hlRmTree($tmp);
        return ['ok' => false, 'message' => 'Ce fichier n’est pas une sauvegarde HotLink valide.'];
    }
    foreach ($verbose as $i => $v) {
        $type = substr(ltrim($v), 0, 1);
        if (($type !== '-' && $type !== 'd') || !hlAllowed($names[$i])) {
            hlRmTree($tmp);
            return ['ok' => false, 'message' => 'Contenu refusé dans la sauvegarde : ' . htmlspecialchars($names[$i])];
        }
    }
    $x = $tmp . '/x';
    mkdir($x, 0700);
    exec('tar -xzf ' . escapeshellarg($arc) . ' -C ' . escapeshellarg($x) . ' --no-same-owner --no-same-permissions 2>&1', $o, $rc);
    $b = $x . '/hotlink-backup';
    if ($rc !== 0 || !is_dir($b)) {
        hlRmTree($tmp);
        return ['ok' => false, 'message' => 'Impossible de lire la sauvegarde.'];
    }

    // 2. Vérification de chaque fichier avant toute écriture
    $conf = is_file($b . '/rolink.conf') ? file_get_contents($b . '/rolink.conf') : null;
    if ($conf !== null && (strlen($conf) > 65536 || strpos($conf, "\0") !== false
        || strpos($conf, '[GLOBAL]') === false || strpos($conf, '[ReflectorLogic]') === false)) {
        hlRmTree($tmp);
        return ['ok' => false, 'message' => 'rolink.conf de la sauvegarde invalide.'];
    }
    $json = null;
    if (is_file($b . '/rolink.json')) {
        $json = json_decode(file_get_contents($b . '/rolink.json'), true);
        if (!is_array($json)) {
            hlRmTree($tmp);
            return ['ok' => false, 'message' => 'rolink.json de la sauvegarde invalide.'];
        }
    }
    $profiles = [];
    foreach (glob($b . '/profiles/*.json') ?: [] as $p) {
        $d = json_decode(file_get_contents($p), true);
        if (is_array($d)) {
            $profiles[basename($p)] = json_encode($d);
        }
    }
    $pgm = null;
    if (is_file($b . '/sa818pgm.log')) {
        $d = json_decode(file_get_contents($b . '/sa818pgm.log'), true);
        $pgm = is_array($d) ? json_encode($d) : null;
    }
    // Réglages du Dashboard : uniquement les clés connues, valeurs simples
    $newCfg = null;
    if (is_file($b . '/settings.json')) {
        $in  = json_decode(file_get_contents($b . '/settings.json'), true);
        $cur = include __DIR__ . '/../includes/config-load.php';
        if (is_array($in) && is_array($cur)) {
            $newCfg = $cur;
            foreach ($cur as $k => $v) {
                if (isset($in[$k]) && is_scalar($in[$k]) && preg_match('/^[A-Za-z0-9_.\/ -]{0,64}$/', (string) $in[$k])) {
                    $newCfg[$k] = (string) $in[$k];
                }
            }
        }
    }
    $mem = null;
    if (is_file($b . '/sa818-memoires.json')) {
        $d = json_decode(file_get_contents($b . '/sa818-memoires.json'), true);
        $mem = is_array($d) ? $d : null;
    }
    if ($conf === null && $json === null && !$profiles && $pgm === null && $newCfg === null && $mem === null) {
        hlRmTree($tmp);
        return ['ok' => false, 'message' => 'La sauvegarde est vide.'];
    }

    // 3. Écriture (système en lecture-écriture le temps de l'opération)
    toggleFS(true);

    // copie de sécurité de la configuration actuelle
    $safe = hlTmpDir();
    hlBuildTree($safe);
    exec('tar -czf ' . escapeshellarg(HL_PROFILES . '/.avant-restauration.tar.gz') . ' -C ' . escapeshellarg($safe) . ' hotlink-backup 2>/dev/null');
    hlRmTree($safe);

    $done = [];
    if ($conf !== null) {
        file_put_contents('/tmp/rolink.conf.tmp', $conf);
        exec('/usr/bin/sudo /usr/bin/cp /tmp/rolink.conf.tmp ' . HL_CONF, $o1, $r1);
        @unlink('/tmp/rolink.conf.tmp');
        $done[] = ($r1 === 0) ? 'SVXLink' : 'SVXLink (échec)';
    }
    if ($json !== null) {
        $txt = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if (@file_put_contents(HL_JSON, $txt) === false) {
            file_put_contents('/tmp/rolink.json.tmp', $txt);
            exec('/usr/bin/sudo /usr/bin/cp /tmp/rolink.json.tmp ' . HL_JSON, $o2, $r2);
            @unlink('/tmp/rolink.json.tmp');
        }
        $done[] = 'infos du node';
    }
    foreach ($profiles as $n => $txt) {
        file_put_contents(HL_PROFILES . '/' . $n, $txt);
    }
    if ($profiles) {
        $done[] = count($profiles) . ' profil(s)';
    }
    if ($pgm !== null) {
        file_put_contents(HL_PROFILES . '/sa818pgm.log', $pgm);
        $done[] = 'réglage SA818';
    }
    if ($newCfg !== null) {
        hlConfigSave($newCfg); // corrige les droits si besoin
        $done[] = 'réglages du Dashboard';
    }
    if ($mem !== null) {
        $done[] = count($mem) . ' mémoire(s) SA818';
    }

    toggleFS(false);
    hlRmTree($tmp);
    if ($conf !== null) {
        serviceControl('rolink.service', 'restart');
    }

    return [
        'ok'      => true,
        'message' => 'Restauration terminée : ' . implode(', ', $done) . '.' . ($conf !== null ? ' HotLink redémarre.' : ''),
        'mem'     => $mem,
    ];
}
