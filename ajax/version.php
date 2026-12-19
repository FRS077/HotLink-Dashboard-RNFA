<?php
/*
 *   HotLink Dashboard — y a-t-il une nouvelle version sur GitHub ?
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   GET [refresh=1] -> JSON {ok, update, local:{sha, version}, remote:{sha, date, msg, version}}
 *   - local.sha : commit installé, noté par update-dash.sh dans .hl-commit
 *   - remote    : dernier commit de main (git ls-remote ; date via l'API GitHub), vérifié toutes les 5 min
 *   Sans .hl-commit (ancien script de mise à jour), on compare le fichier "version".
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

const HL_REPO_GIT = 'https://github.com/FRS077/HotLink-Dashboard-RNFA.git';
const HL_REPO_API = 'https://api.github.com/repos/FRS077/HotLink-Dashboard-RNFA/commits/main';
const HL_REPO_VER = 'https://raw.githubusercontent.com/FRS077/HotLink-Dashboard-RNFA/main/version';
const HL_REPO_VER_COMMITS = 'https://api.github.com/repos/FRS077/HotLink-Dashboard-RNFA/commits?path=version&sha=main&per_page=1';
const HL_REPO_CMP = 'https://api.github.com/repos/FRS077/HotLink-Dashboard-RNFA/compare/';
const HL_CACHE    = '/tmp/hl-remote-version.json';

$web = dirname(__DIR__);
$localSha = is_readable($web . '/.hl-commit') ? trim(file_get_contents($web . '/.hl-commit')) : '';
if (!preg_match('/^[0-9a-f]{40}$/', $localSha)) {
    $localSha = '';
}
$localVer = is_readable($web . '/version') ? trim(file_get_contents($web . '/version')) : '';
$localV   = hlDashVersion();

$remote = hlRemote(!empty($_GET['refresh']));
$update = false;
if ($remote['ok']) {
    if ($localSha !== '' && $remote['sha'] !== '') {
        $update = ($remote['sha'] !== $localSha);
    } elseif ($remote['version'] !== '' && $localVer !== '') {
        $update = ($remote['version'] !== $localVer);
    }
}

echo json_encode([
    'ok'     => $remote['ok'],
    'update' => $update,
    'local'  => ['sha' => substr($localSha, 0, 7), 'version' => $localVer, 'label' => $localV['label']],
    'remote' => [
        'sha'     => substr($remote['sha'], 0, 7),
        'date'    => $remote['date'],
        'msg'     => $remote['msg'],
        'version' => $remote['version'],
        'label'   => isset($remote['label']) ? $remote['label'] : '',
    ],
    'checked' => $remote['t'],
]);

/* Téléchargement court (curl si présent, sinon PHP) */
function hlFetch($url, $headers = [])
{
    if (is_executable('/usr/bin/curl')) {
        $cmd = '/usr/bin/curl -fsSL --max-time 8';
        foreach ($headers as $h) {
            $cmd .= ' -H ' . escapeshellarg($h);
        }
        exec($cmd . ' ' . escapeshellarg($url) . ' 2>/dev/null', $out, $rc);
        return ($rc === 0) ? implode("\n", $out) : null;
    }
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => implode("\r\n", $headers)]]);
    $r   = @file_get_contents($url, false, $ctx);
    return ($r === false) ? null : $r;
}

function hlRemote($force)
{
    $c = @json_decode((string) @file_get_contents(HL_CACHE), true);
    if (!is_array($c)) {
        $c = null;
    }
    if (!$force && $c && isset($c['t'])) {
        $ttl = !empty($c['ok']) ? 300 : 120;   // vérification toutes les 5 min (2 min après un échec)
        if (time() - $c['t'] < $ttl) {
            return $c;
        }
    }
    $r = ['ok' => false, 'sha' => '', 'date' => '', 'msg' => '', 'version' => '', 'label' => '', 't' => time()];
    // 1. dernier commit de main avec git : très léger, sans limite d'appels
    if (is_executable('/usr/bin/git')) {
        exec('timeout 10 /usr/bin/git ls-remote ' . escapeshellarg(HL_REPO_GIT) . ' refs/heads/main 2>/dev/null', $ls, $rc);
        if ($rc === 0 && !empty($ls[0]) && preg_match('/^([0-9a-f]{40})\s/', $ls[0], $m)) {
            $r['ok']  = true;
            $r['sha'] = $m[1];
        }
    }
    // rien n'a changé sur GitHub : on garde les détails déjà connus
    if ($r['sha'] !== '' && $c && ($c['sha'] ?? '') === $r['sha'] && !empty($c['label'])) {
        $c['t'] = time();
        @file_put_contents(HL_CACHE, json_encode($c));
        return $c;
    }
    // 2. date et message du commit (API GitHub, facultatif)
    $api = hlFetch($r['sha'] !== '' ? str_replace('/commits/main', '/commits/' . $r['sha'], HL_REPO_API) : HL_REPO_API,
                   ['User-Agent: HotLink-Dashboard', 'Accept: application/vnd.github+json']);
    $j   = $api ? json_decode($api, true) : null;
    if (is_array($j) && !empty($j['sha']) && ($r['sha'] === '' || $r['sha'] === $j['sha'])) {
        $r['ok']   = true;
        $r['sha']  = (string) $j['sha'];
        $r['date'] = (string) ($j['commit']['committer']['date'] ?? '');
        $r['msg']  = (string) strtok((string) ($j['commit']['message'] ?? ''), "\n");
    }
    $ref = ($r['sha'] !== '') ? $r['sha'] : 'main';   // lien exact du commit : jamais d'ancienne copie
    $v = hlFetch(str_replace('/main/version', '/' . $ref . '/version', HL_REPO_VER));
    if ($v !== null) {
        $r['ok']      = true;
        $r['version'] = trim($v);
    }
    // numéro complet (2.0.3) : publications depuis la dernière modification du fichier "version"
    if (preg_match('/^\d+(\.\d+)+$/', $r['version'])) {
        $hd   = ['User-Agent: HotLink-Dashboard', 'Accept: application/vnd.github+json'];
        $vc   = hlFetch(str_replace('sha=main', 'sha=' . $ref, HL_REPO_VER_COMMITS), $hd);
        $vcj  = $vc ? json_decode($vc, true) : null;
        $base = (is_array($vcj) && !empty($vcj[0]['sha'])) ? $vcj[0]['sha'] : '';
        if (preg_match('/^[0-9a-f]{40}$/', $base)) {
            $cmp  = hlFetch(HL_REPO_CMP . $base . '...' . $ref, $hd);
            $cmpj = $cmp ? json_decode($cmp, true) : null;
            if (is_array($cmpj) && isset($cmpj['ahead_by'])) {
                // même règle que update-dash.sh : 2.0 + n => 2.0.n ; 2.0.4 + n => 2.0.(4+n)
                $v          = explode('.', $r['version']);
                $p          = (isset($v[2]) ? (int) $v[2] : 0) + (int) $cmpj['ahead_by'];
                $r['label'] = $v[0] . '.' . $v[1] . ($p > 0 ? '.' . $p : '');
            }
        }
    }
    @file_put_contents(HL_CACHE, json_encode($r));
    return $r;
}
