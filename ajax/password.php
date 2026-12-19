<?php
/*
 *   HotLink Dashboard — suppression du mot de passe (Config)
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   POST action=delete -> JSON {ok, message}
 *   (définir / modifier le mot de passe se fait avec « Sauvegarder » dans Config)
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

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_POST['action'] ?? '') !== 'delete') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Action inconnue']);
    exit;
}

toggleFS(true);
$ok = hlAuthSave('');
toggleFS(false);
if ($ok) {
    hlAuthClearCookie();
}
echo json_encode([
    'ok'      => $ok,
    'message' => $ok ? 'Mot de passe supprimé : le Dashboard est accessible sans mot de passe.' : 'Impossible de supprimer le mot de passe.',
]);
