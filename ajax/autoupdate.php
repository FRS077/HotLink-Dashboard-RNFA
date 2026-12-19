<?php
/*
 *   HotLink Dashboard — mise à jour automatique (Config)
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   Active / désactive la mise à jour automatique du Dashboard (crontab root)
 *   via /opt/rolink/scripts/hotlink-autoupdate.
 *   POST action=status|on|off -> JSON {ok, state, time, message}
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

// Accès réservé aux utilisateurs connectés (si un mot de passe est défini)
hlAuthGuard(true);

$script = '/opt/rolink/scripts/hotlink-autoupdate';
$action = isset($_POST['action']) ? $_POST['action'] : 'status';
if (!in_array($action, ['status', 'on', 'off'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Action inconnue']);
    exit;
}

if (!is_file($script)) {
    echo json_encode(['ok' => false, 'state' => 'missing',
        'message' => 'Script non installé : ' . $script]);
    exit;
}

echo json_encode(autoUpdateRun($script, $action));

function autoUpdateRun($script, $action)
{
    $out = [];
    exec('/usr/bin/sudo ' . escapeshellcmd($script) . ' ' . escapeshellarg($action) . ' 2>&1', $out, $rc);
    $last  = trim((string) end($out));
    $parts = explode('|', $last, 2);
    if ($rc !== 0 || $parts[0] === 'error' || !in_array($parts[0], ['on', 'off'], true)) {
        return ['ok' => false, 'state' => 'error',
            'message' => isset($parts[1]) && $parts[0] === 'error' ? $parts[1] : ($last !== '' ? $last : 'Erreur inconnue')];
    }
    $time = isset($parts[1]) ? $parts[1] : '';
    return [
        'ok'      => true,
        'state'   => $parts[0],
        'time'    => $time,
        'message' => ($parts[0] === 'on')
            ? 'Mise à jour automatique activée' . ($time ? ' (tous les jours à ' . $time . ')' : '')
            : 'Mise à jour automatique désactivée',
    ];
}
