<?php
/*
 *   HotLink Dashboard — changer de profil (page DTMF)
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

/*
 * GET            : liste des profils avec leur code DTMF et le profil en service
 * POST apply=X   : applique le profil X (fichier profiles/X.json)
 */
include __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/profiles.php';
hlAuthGuard(true);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply'])) {
    $file = basename((string) $_POST['apply']);
    if (substr($file, -5) !== '.json' || !is_file(hlProfilesDir() . '/' . $file)) {
        echo json_encode(['ok' => false, 'msg' => 'Profil introuvable.']);
        exit(0);
    }
    list($ok, $msg) = hlProfileApply($file);
    echo json_encode(['ok' => $ok, 'msg' => $msg]);
    exit(0);
}

$list = hlProfilesList();
echo json_encode(['ok' => true, 'active' => hlProfileActive(), 'profiles' => array_map(function ($p) {
    return ['file' => $p['file'], 'name' => $p['name'], 'dtmf' => $p['dtmf'], 'reflector' => $p['reflector']];
}, $list)]);
