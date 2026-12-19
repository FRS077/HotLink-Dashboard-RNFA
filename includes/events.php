<?php
/*
 *   HotLink Dashboard RNFA — création FRS077 Romuald
 *   Copyright (C) 2023 by Razvan Marin YO6NAM / www.xpander.ro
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

require_once __DIR__ . '/auth.php';
hlAuthGuard(); // flux en direct réservé aux utilisateurs connectés


/*
 *   Événements en temps réel (Server-Sent Events) : parleur + TG, GPIO, CPU
 *
 *   Optimisé pour l'Orange Pi :
 *   - charge CPU lue dans /proc/stat (plus de « top » lancé toutes les 3 s) ;
 *   - fichiers relus seulement s'ils ont changé ;
 *   - un « ping » toutes les 15 s pour détecter les onglets fermés
 *     (sinon le processus PHP restait bloqué indéfiniment) ;
 *   - durée de vie limitée à 5 min : le navigateur se reconnecte tout seul.
 */
@session_write_close();
ignore_user_abort(false);
set_time_limit(0);
header("Cache-Control: no-cache");
header("Content-Type: text/event-stream; charset=utf-8");
header("Connection: keep-alive");
header("Content-Encoding: none");
header("X-Accel-Buffering: no");
while (ob_get_level() > 0) {
    ob_end_flush();
}
ob_implicit_flush();

$config    = include __DIR__ . '/config-load.php';
$stream    = '/tmp/rolinkXstream';
$svxLog    = '/tmp/svxlink.log';
$thermal   = '/sys/devices/virtual/thermal/thermal_zone0/temp';
$gpioPaths = [
    'rx'  => '/sys/class/gpio/gpio10/value',
    'tx'  => '/sys/class/gpio/gpio7/value',
    'fan' => '/sys/class/gpio/gpio6/value',
];
$tick      = 250000;          // 0,25 s entre deux lectures
$cpuEvery  = 12;              // CPU toutes les 3 s
$pingEvery = 60;              // ping toutes les 15 s
$maxTicks  = 1200;            // 5 min puis reconnexion
$id        = 0;

function hlSend($data)
{
    global $id;
    echo 'id: ' . $id++ . "\nretry: 1000\ndata: " . json_encode($data) . "\n\n";
    flush();
}

/* Dernier TG connu pour cet indicatif (fin du journal SVXLink seulement) */
function hlTalkerTg($log, $call)
{
    if ($call === '' || !is_readable($log)) {
        return null;
    }
    $size = @filesize($log);
    $fh   = @fopen($log, 'rb');
    if (!$fh) {
        return null;
    }
    if ($size > 16384) {
        fseek($fh, -16384, SEEK_END);
    }
    $txt = (string) stream_get_contents($fh);
    fclose($fh);
    if (preg_match_all('/Talker (?:start|stop) on TG #(\d+):\s*(\S+)/', $txt, $m, PREG_SET_ORDER)) {
        for ($i = count($m) - 1; $i >= 0; $i--) {
            if (strcasecmp($m[$i][2], $call) === 0) {
                return $m[$i][1];
            }
        }
    }
    return null;
}

/* Charge CPU (%) entre deux lectures de /proc/stat */
function hlCpuLoad(&$prev)
{
    $line = strtok((string) @file_get_contents('/proc/stat'), "\n");
    if (!$line || strpos($line, 'cpu ') !== 0) {
        return null;
    }
    $v     = array_map('floatval', preg_split('/\s+/', trim(substr($line, 4))));
    $idle  = $v[3] + (isset($v[4]) ? $v[4] : 0);
    $total = array_sum(array_slice($v, 0, 8));
    $load  = null;
    if ($prev !== null && $total > $prev[1]) {
        $load = round(100 * (1 - ($idle - $prev[0]) / ($total - $prev[1])), 1);
    }
    $prev = [$idle, $total];
    return $load;
}

$prev = ['talker' => null, 'tg' => null, 'gpio' => null, 'cl' => null, 'ct' => null, 'mtime' => 0];
$cpuPrev  = null;
hlCpuLoad($cpuPrev);
$tgWait   = 0;    // nombre d'essais restants pour trouver le TG du parleur
$talker   = null;

for ($n = 0; $n < $maxTicks; $n++) {
    // Parleur : relu seulement si le fichier a changé
    clearstatcache(false, $stream);
    $mt = @filemtime($stream);
    if ($mt !== false && ($mt !== $prev['mtime'] || $prev['talker'] === null)) {
        $prev['mtime'] = $mt;
        $ev = json_decode((string) @file_get_contents($stream), true);
        if (is_array($ev) && isset($ev['t'])) {
            $data = ['ta' => $ev['t'], 'tn' => isset($ev['c']) ? $ev['c'] : ''];
            if (!empty($ev['s'])) {
                $data['s'] = $ev['s'];
            }
            $key = $data['ta'] . '|' . $data['tn'];
            if ($key !== $prev['talker']) {
                $prev['talker'] = $key;
                $talker         = (string) $data['tn'];
                $tg             = hlTalkerTg($svxLog, $talker);
                if ($tg !== null) {
                    $data['tg'] = $tg;
                }
                $prev['tg'] = $tg;
                $tgWait     = ($tg === null) ? 8 : 0; // le journal peut arriver juste après
                hlSend($data);
            }
        }
    } elseif ($tgWait > 0) {
        $tgWait--;
        $tg = hlTalkerTg($svxLog, (string) $talker);
        if ($tg !== null) {
            $tgWait = 0;
            if ($tg !== $prev['tg']) {
                $prev['tg'] = $tg;
                hlSend(['tg' => $tg]);
            }
        }
    }

    // GPIO
    $gpio = [];
    foreach ($gpioPaths as $key => $path) {
        $v = @file_get_contents($path);
        if ($v !== false) {
            $v          = trim($v);
            $gpio[$key] = ($v === '1') ? '1' : '0';
        }
    }
    $jsonGpio = json_encode($gpio);
    if ($jsonGpio !== $prev['gpio']) {
        $prev['gpio'] = $jsonGpio;
        hlSend($gpio);
    }

    // CPU
    if ($n % $cpuEvery === 0) {
        $cpu  = [];
        $load = hlCpuLoad($cpuPrev);
        if ($load !== null && $load !== $prev['cl']) {
            $cpu['cl']  = $load;
            $prev['cl'] = $load;
        }
        $raw = @file_get_contents($thermal);
        if ($raw !== false) {
            $t  = round((int) $raw / 1000, 1);
            $ct = ($config['cfgTempOffset'] == 'true') ? (int) $t + 38 : $t;
            if ($ct !== $prev['ct']) {
                $cpu['ct']  = $ct;
                $prev['ct'] = $ct;
            }
        }
        if (!empty($cpu)) {
            hlSend($cpu);
        }
    }

    // Ping : fait remarquer à PHP qu'un onglet a été fermé
    if ($n % $pingEvery === $pingEvery - 1) {
        echo ": ping\n\n";
        flush();
    }
    if (connection_aborted()) {
        exit(0);
    }
    usleep($tick);
}
exit(0);
