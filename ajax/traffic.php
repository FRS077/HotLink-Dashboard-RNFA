<?php
/*
 *   HotLink Dashboard — historique du trafic et temps d'émission du jour
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   Lit la fin du journal SVXLink (/tmp/svxlink.log) et renvoie en JSON :
 *     items : derniers passages {t: début (ms), cs, tg, dur (s, null = en cours)}
 *     today : {count, seconds, hourly[24]} pour la journée en cours (heure du HotLink)
 *     svx   : SVXLink en marche (true/false)
 *   Lignes reconnues (format SvxLink, TIMESTAMP_FORMAT="%d-%m-%Y %H:%M:%S") :
 *     18-12-2026 21:58:31: ReflectorLogic: Talker start on TG #59: F4ABC
 *     18-12-2026 21:59:43: ReflectorLogic: Talker stop on TG #59: F4ABC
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

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

// Accès réservé aux utilisateurs connectés (si un mot de passe est défini)
hlAuthGuard(true);

// Fuseau du HotLink (celui réglé dans Config)
$tz = is_readable('/etc/timezone') ? trim(file_get_contents('/etc/timezone')) : '';
if ($tz !== '' && in_array($tz, timezone_identifiers_list(), true)) {
    date_default_timezone_set($tz);
}

$logFile  = '/tmp/svxlink.log';
$maxItems = isset($_GET['n']) ? max(1, min(50, (int) $_GET['n'])) : 15;

echo json_encode(hlTrafficCached($logFile, $maxItems));

/*
 * Cache dans /tmp : le journal n'est relu que s'il a changé
 * (ou toutes les 5 s pendant une émission, pour le temps du jour).
 */
function hlTrafficCached($logFile, $maxItems)
{
    clearstatcache(false, $logFile);
    $key   = @filesize($logFile) . '|' . @filemtime($logFile) . '|' . $maxItems . '|' . date('Ymd');
    $cache = '/tmp/hl-traffic-' . $maxItems . '.json';
    $c     = is_readable($cache) ? json_decode((string) @file_get_contents($cache), true) : null;
    if (is_array($c) && isset($c['key'], $c['t'], $c['data']) && $c['key'] === $key
        && (empty($c['open']) || time() - $c['t'] < 5)) {
        $data        = $c['data'];
        $data['now'] = time() * 1000;
        $data['svx'] = hlSvxRunning();
        return $data;
    }
    $data = hlTraffic($logFile, $maxItems);
    $open = false;
    foreach ($data['items'] as $i) {
        if ($i['dur'] === null) {
            $open = true;
            break;
        }
    }
    @file_put_contents($cache, json_encode(['key' => $key, 't' => time(), 'open' => $open, 'data' => $data]), LOCK_EX);
    return $data;
}


/* Lit au plus $maxBytes à la fin du fichier */
function hlTail($file, $maxBytes = 524288)
{
    if (!is_readable($file)) {
        return '';
    }
    $size = filesize($file);
    $fh   = fopen($file, 'rb');
    if (!$fh) {
        return '';
    }
    if ($size > $maxBytes) {
        fseek($fh, -$maxBytes, SEEK_END);
        fgets($fh); // ligne coupée
    }
    $data = stream_get_contents($fh);
    fclose($fh);
    return (string) $data;
}

/* Date d'une ligne : "18-12-2026 21:58:31" (format RoLink), sinon tentative générique */
function hlParseTime($stamp)
{
    $stamp = trim($stamp);
    foreach (['d-m-Y H:i:s', 'd.m.Y H:i:s', 'Y-m-d H:i:s', 'D M j H:i:s Y', 'D M d H:i:s Y'] as $fmt) {
        $d = DateTime::createFromFormat($fmt, $stamp);
        if ($d !== false) {
            return $d->getTimestamp();
        }
    }
    $t = strtotime($stamp);
    return ($t === false) ? null : $t;
}

function hlTraffic($logFile, $maxItems)
{
    $now        = time();
    $dayStart   = strtotime('today', $now);
    $sessions   = [];   // passages terminés ou en cours
    $open       = [];   // indicatif => index dans $sessions

    $text = hlTail($logFile);
    if ($text !== '') {
        $re = '/^(.*?):\s+\S*Logic\S*:\s+Talker (start|stop) on TG #(\d+):\s*(\S+)/m';
        if (preg_match_all($re, $text, $m, PREG_SET_ORDER)) {
            foreach ($m as $l) {
                $t = hlParseTime($l[1]);
                if ($t === null) {
                    continue;
                }
                $cs = strtoupper($l[4]);
                $tg = $l[3];
                if ($l[2] === 'start') {
                    // un seul parleur à la fois : un nouveau départ clôt les passages restés ouverts
                    foreach ($open as $i) {
                        $sessions[$i]['end'] = $t;
                    }
                    $open       = [];
                    $sessions[] = ['start' => $t, 'end' => null, 'cs' => $cs, 'tg' => $tg];
                    $open[$cs]  = count($sessions) - 1;
                } else {
                    if (isset($open[$cs])) {
                        $sessions[$open[$cs]]['end'] = $t;
                        unset($open[$cs]);
                    }
                }
            }
        }
    }

    // Plus de 15 min sans fin : c'est sûrement une ligne de fin perdue (redémarrage…)
    foreach ($sessions as &$s) {
        $end = ($s['end'] === null) ? $now : $s['end'];
        if ($end - $s['start'] > 900) {
            $s['end']  = $s['start'];
            $s['lost'] = true;
        }
    }
    unset($s);

    // Totaux du jour
    $count   = 0;
    $seconds = 0;
    $hourly  = array_fill(0, 24, 0);
    foreach ($sessions as $s) {
        $end = ($s['end'] === null) ? $now : $s['end'];
        if ($end < $dayStart) {
            continue;
        }
        $from = max($s['start'], $dayStart);
        if ($s['start'] >= $dayStart) {
            $count++;
        }
        $seconds += max(0, $end - $from);
        // répartition heure par heure
        for ($t = $from; $t < $end;) {
            $h        = (int) date('G', $t);
            $nextHour = strtotime(date('Y-m-d H:00:00', $t)) + 3600;
            $chunk    = min($end, $nextHour) - $t;
            $hourly[$h] += $chunk;
            $t += max(1, $chunk);
        }
    }

    // Derniers passages (plus récent en premier)
    $items = [];
    foreach (array_reverse($sessions) as $s) {
        if (!empty($s['lost'])) {
            continue;
        }
        $items[] = [
            't'   => $s['start'] * 1000,
            'cs'  => $s['cs'],
            'tg'  => $s['tg'],
            'dur' => ($s['end'] === null) ? null : max(0, $s['end'] - $s['start']),
        ];
        if (count($items) >= $maxItems) {
            break;
        }
    }

    return [
        'ok'    => is_readable($logFile),
        'now'   => $now * 1000,
        'items' => $items,
        'today' => ['count' => $count, 'seconds' => $seconds, 'hourly' => $hourly],
        'svx'   => hlSvxRunning(),
    ];
}
