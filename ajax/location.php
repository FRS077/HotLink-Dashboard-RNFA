<?php
/*
 *   HotLink Dashboard RNFA — enregistrement de la page Position
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   POST on=0|1 + clés de [LocationInfo] -> JSON {ok, changed, message}
 *   Ne modifie QUE la ligne LOCATION_INFO de [GLOBAL] et les lignes de [LocationInfo].
 *   Copie de sécurité au premier enregistrement : rolink.conf.avant-position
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
 */

include __DIR__ . '/../includes/functions.php';
hlAuthGuard(); // accès réservé aux utilisateurs connectés (si un mot de passe est défini)
header('Content-Type: application/json; charset=utf-8');

function hlLocOut($ok, $msg, $changed = false)
{
    echo json_encode(['ok' => $ok, 'changed' => $changed, 'message' => $msg]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    hlLocOut(false, 'Requête invalide.');
}

$cfg = isset($cfgFile) ? $cfgFile : '/opt/rolink/conf/rolink.conf';
$txt = is_readable($cfg) ? (string) file_get_contents($cfg) : '';
if ($txt === '') {
    hlLocOut(false, 'Fichier de configuration SVXLink introuvable.');
}

/* Valeurs reçues, vérifiées une par une (rien d'autre ne peut entrer dans le fichier) */
$rules = [
    'CALLSIGN'            => ['/^E[LR]-[A-Z0-9]{1,7}$/', 'Indicatif : EL-xxxx ou ER-xxxx (ex. EL-FRS077)'],
    'LAT_POSITION'        => ['/^\d{1,2}\.[0-5]\d\.[0-5]\d[NS]$/', 'Latitude : format 47.54.38N'],
    'LON_POSITION'        => ['/^\d{1,3}\.[0-5]\d\.[0-5]\d[EW]$/', 'Longitude : format 1.54.30E'],
    'FREQUENCY'           => ['/^\d{2,4}(\.\d{1,4})?$/', 'Fréquence en MHz, ex. 446.000'],
    'TX_POWER'            => ['/^\d{1,4}$/', 'Puissance : un nombre de watts'],
    'ANTENNA_GAIN'        => ['/^-?\d{1,2}$/', 'Gain antenne : un nombre (ex. 0)'],
    'ANTENNA_HEIGHT'      => ['/^\d{1,4}(m|ft)$/', 'Hauteur antenne : ex. 1m ou 30ft'],
    'ANTENNA_DIR'         => ['/^(-1|[0-9]{1,2}|[12][0-9]{2}|3[0-5][0-9]|360)$/', 'Direction antenne : -1 ou 0 à 360'],
    'TONE'                => ['/^\d{1,3}(\.\d)?$/', 'CTCSS : 0 ou une fréquence, ex. 67.0'],
    'COMMENT'             => ['/^[^\r\n\x00-\x1f"]{0,60}$/u', 'Commentaire : 60 caractères maximum, sans guillemets'],
    'APRS_SERVER_LIST'    => ['/^[A-Za-z0-9.\-]+:\d{1,5}(,[A-Za-z0-9.\-]+:\d{1,5})*$/', 'Serveur APRS : adresse:port'],
    'PATH'                => ['/^[A-Z0-9\-]{1,9}(,[A-Z0-9\-]{1,9}){0,3}$/', 'Chemin APRS : ex. WIDE1-2'],
    'BEACON_INTERVAL'     => ['/^\d{2,4}$/', 'Balise : 10 minutes minimum'],
    'STATISTICS_INTERVAL' => ['/^\d{1,4}$/', 'Statistiques : un nombre de minutes'],
    'PTY_PATH'            => ['/^\/[A-Za-z0-9_\/.\-]+$/', 'Canal interne : un chemin, ex. /tmp/svxaprs'],
];
$want   = [];
$errors = [];
foreach ($rules as $key => $r) {
    if (!isset($_POST[$key])) {
        continue;
    }
    $v = trim((string) $_POST[$key]);
    if (in_array($key, ['CALLSIGN', 'LAT_POSITION', 'LON_POSITION', 'PATH'], true)) {
        $v = strtoupper($v);
    }
    if ($key === 'ANTENNA_HEIGHT') {
        $v = strtolower($v);
    }
    if ($v === '') {
        continue;                                   // champ vide : la ligne existante est gardée
    }
    if (!preg_match($r[0], $v)) {
        $errors[] = $r[1];
        continue;
    }
    if ($key === 'BEACON_INTERVAL' && (int) $v < 10) {
        $errors[] = $r[1];
        continue;
    }
    $want[$key] = $v;
}
$on = (isset($_POST['on']) && $_POST['on'] === '1');
if ($on && (empty($want['CALLSIGN']) && !preg_match('/\[LocationInfo\][^\[]*\nCALLSIGN=E[LR]-/', $txt))) {
    $errors[] = 'Pour activer la position, il faut un indicatif EL-xxxx ou ER-xxxx';
}
if ($errors) {
    hlLocOut(false, 'Non enregistré :<br>' . implode('<br>', array_map('htmlspecialchars', array_unique($errors))));
}

/* Réécriture : seulement LOCATION_INFO dans [GLOBAL] et les lignes de [LocationInfo] */
$lines   = preg_split('/\r?\n/', $txt);
$out     = [];
$sec     = '';
$seenLoc = false;     // ligne LOCATION_INFO trouvée dans [GLOBAL]
$seenSec = false;     // section [LocationInfo] trouvée
$done    = [];        // clés de [LocationInfo] déjà écrites
$locLine = ($on ? '' : '#') . 'LOCATION_INFO=LocationInfo';

$flushSection = function ($sec) use (&$out, &$done, $want, $locLine, &$seenLoc) {
    // fin d'une section : ajouter ce qui manque
    if ($sec === 'GLOBAL' && !$seenLoc) {
        $out[]   = $locLine;
        $seenLoc = true;
    }
    if ($sec === 'LocationInfo') {
        foreach ($want as $k => $v) {
            if (!isset($done[$k])) {
                $out[]    = $k . '=' . $v;
                $done[$k] = true;
            }
        }
    }
};

foreach ($lines as $line) {
    if (preg_match('/^\s*\[([^\]]+)\]/', $line, $m)) {
        // ne pas laisser de ligne vide entre les nouvelles lignes et la section suivante
        $blank = [];
        while ($out && trim(end($out)) === '') {
            $blank[] = array_pop($out);
        }
        $flushSection($sec);
        $out = array_merge($out, $blank);
        $sec = $m[1];
        if ($sec === 'LocationInfo') {
            $seenSec = true;
        }
        $out[] = $line;
        continue;
    }
    if ($sec === 'GLOBAL' && preg_match('/^\s*#?\s*LOCATION_INFO\s*=/', $line)) {
        if (!$seenLoc) {
            $out[]   = $locLine;
            $seenLoc = true;
        }
        continue;   // une seule ligne LOCATION_INFO
    }
    if ($sec === 'LocationInfo' && preg_match('/^\s*([A-Z_]+)\s*=/', $line, $m) && isset($want[$m[1]])) {
        if (!isset($done[$m[1]])) {
            $out[]          = $m[1] . '=' . $want[$m[1]];
            $done[$m[1]]    = true;
        }
        continue;
    }
    $out[] = $line;
}
$blank = [];
while ($out && trim(end($out)) === '') {
    $blank[] = array_pop($out);
}
$flushSection($sec);
if (!$seenSec) {
    // pas de section [LocationInfo] dans ce fichier : on la crée à la fin
    $out[] = '';
    $out[] = '[LocationInfo]';
    foreach ($want as $k => $v) {
        $out[] = $k . '=' . $v;
    }
}
$out = array_merge($out, $blank);
$new = implode("\n", $out);
if (substr($txt, -1) === "\n" && substr($new, -1) !== "\n") {
    $new .= "\n";
}

if ($new === $txt) {
    hlLocOut(true, 'Aucune modification.', false);
}

toggleFS(true);
if (!is_file($cfg . '.avant-position')) {
    exec('/usr/bin/sudo /usr/bin/cp ' . escapeshellarg($cfg) . ' ' . escapeshellarg($cfg . '.avant-position'));
}
$tmp = '/tmp/rolink.conf.tmp';
file_put_contents($tmp, $new);
serviceControl('rolink.service', 'stop');
exec('/usr/bin/sudo /usr/bin/cp ' . escapeshellarg($tmp) . ' ' . escapeshellarg($cfg), $o, $rc);
serviceControl('rolink.service', 'start');
toggleFS(false);
@unlink($tmp);

if ($rc !== 0) {
    hlLocOut(false, 'Impossible d’écrire la configuration du HotLink.');
}
hlLocOut(true, 'Position ' . ($on ? '<b>activée</b>' : '<b>désactivée</b>') . ' et enregistrée.<br>Redémarrage de SVXLink (environ 1 minute)…', true);
