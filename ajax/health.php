<?php
/*
 *   HotLink Dashboard — état de santé (bannière d'alerte)
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   GET -> JSON {svx: bool, ref: "ok"|"down"|"gpio"|"unknown", host}
 *   Même logique que la tuile « Réflecteur » de la page Statut (dernier état du journal SVXLink).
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
hlAuthGuard(true);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

$svx = hlSvxRunning();

$ra   = hlReflectorAddr();
$host = $ra['host'] . ($ra['port'] !== '' ? ':' . $ra['port'] : '');

$ref = 'unknown';
$tg  = null;
$log = '/tmp/svxlink.log';
if ($svx && is_readable($log)) {
    $size = filesize($log);
    $fh   = fopen($log, 'rb');
    if ($fh) {
        if ($size > 262144) {
            fseek($fh, -262144, SEEK_END);
        }
        $txt = stream_get_contents($fh);
        fclose($fh);
        // TG sélectionné par le HotLink (dernier « Selecting TG #N »)
        if (preg_match_all('/Selecting TG #(\d+)/', (string) $txt, $tm)) {
            $tg = end($tm[1]);
        }
        if (preg_match_all('/(Could not open GPIO|Disconnected|Connection established)/', (string) $txt, $mm)) {
            $last = end($mm[1]);
            $ref  = ($last === 'Connection established') ? 'ok' : (($last === 'Disconnected') ? 'down' : 'gpio');
        }
    }
}

// Profil en service et date de la configuration : le Dashboard se met à jour
// quand le profil change (code DTMF tapé sur la radio, autre navigateur…)
require_once __DIR__ . '/../includes/profiles.php';
clearstatcache();
$profile = basename(hlProfileActive(), '.json');
$cfgm    = (int) @filemtime($cfgFile);

echo json_encode(['svx' => $svx, 'ref' => $ref, 'host' => $host, 'tg' => $tg, 'profile' => $profile, 'cfgm' => $cfgm]);
