<?php
/*
 *   HotLink Dashboard — stations connectées au réflecteur (ruban du Statut)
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

/*
 * Liste des stations connectées au réflecteur, d'après le journal SVXLink :
 *   « Connected nodes: A, B, C »  (à la connexion)
 *   « Node joined: X » / « Node left: X »  (ensuite, en direct)
 * grep lit le journal en flux : PHP ne le charge jamais en entier.
 */
include __DIR__ . '/../includes/functions.php';
hlAuthGuard(true);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

$log = '/tmp/svxlink.log';
$out = ['ok' => false, 'nodes' => [], 'me' => ''];

// Indicatif de ce HotLink (marqué « vous »)
if (is_readable($cfgFile) && preg_match('/^CALLSIGN="?([^"\s]+)"?/m', (string) file_get_contents($cfgFile), $m)) {
    $out['me'] = strtoupper($m[1]);
}

if (is_readable($log) && hlSvxRunning()) {
    clearstatcache(false, $log);
    $key   = @filesize($log) . '|' . @filemtime($log);
    $cache = '/tmp/hl-nodes.json';
    $c     = is_readable($cache) ? json_decode((string) @file_get_contents($cache), true) : null;
    if (is_array($c) && isset($c['key'], $c['nodes']) && $c['key'] === $key) {
        $nodes = $c['nodes'];
    } else {
        $lines = [];
        exec('/bin/grep -E ' . escapeshellarg('Connection established|Disconnected|Connected nodes:|Node joined:|Node left:') . ' ' . escapeshellarg($log) . ' | /usr/bin/tail -n 400', $lines);
        $set = [];
        foreach ($lines as $l) {
            if (strpos($l, 'Connection established') !== false || strpos($l, 'Disconnected') !== false) {
                $set = [];
            } elseif (preg_match('/Connected nodes:\s*(.*)$/', $l, $mm)) {
                $set = [];
                foreach (explode(',', $mm[1]) as $n) {
                    $n = strtoupper(trim($n));
                    if ($n !== '') {
                        $set[$n] = true;
                    }
                }
            } elseif (preg_match('/Node joined:\s*(\S+)/', $l, $mm)) {
                $set[strtoupper($mm[1])] = true;
            } elseif (preg_match('/Node left:\s*(\S+)/', $l, $mm)) {
                unset($set[strtoupper($mm[1])]);
            }
        }
        $nodes = array_keys($set);
        natcasesort($nodes);
        $nodes = array_values($nodes);
        @file_put_contents($cache, json_encode(['key' => $key, 'nodes' => $nodes]), LOCK_EX);
    }
    $out['ok']    = true;
    $out['nodes'] = $nodes;
}

echo json_encode($out);
