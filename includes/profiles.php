<?php
/*
 *   HotLink Dashboard — profils SVXLink et codes DTMF des profils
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
 * Profils SVXLink (profiles/NOM.json) et leur code DTMF « 9… # ».
 * Le code est enregistré dans le profil (clé "dtmf", sans le #, ex. "91").
 * 9 : seul premier chiffre libre (0 à 8 et 10 sont des modules SVXLink).
 * Codes réservés du HotLink (local/Logic.tcl) : 93, 939, 97, 98.
 * Automatique : premier code libre 91, 92, 94, 95, 96, 99, puis 910…999.
 * Personnalisé : 9 suivi de 1 à 3 chiffres, unique et non réservé.
 * Les anciens codes 8… (version précédente) sont convertis en 9… automatiquement.
 */

if (!function_exists('hlProfilesDir')) {
    function hlProfilesDir()
    {
        return dirname(__DIR__) . '/profiles';
    }

    /* Liste des profils [file, name, dtmf, reflector, port] ; donne un code aux profils qui n'en ont pas */
    function hlProfilesList()
    {
        $files = (array) glob(hlProfilesDir() . '/*.json');
        // les plus anciens d'abord : ils gardent les premiers codes
        usort($files, function ($a, $b) {
            return (filemtime($a) <=> filemtime($b)) ?: strcmp($a, $b);
        });
        $list = [];
        $used = [];
        $todo = [];
        foreach ($files as $f) {
            $p = json_decode((string) @file_get_contents($f), true);
            if (!is_array($p)) {
                continue;
            }
            $code = isset($p['dtmf']) ? (string) $p['dtmf'] : '';
            // ancien code 8… (le 8 est le module Trx de SVXLink) : devient 9… si possible
            if (preg_match('/^8(\d{1,3})$/', $code, $m8)) {
                $code = '9' . $m8[1];
                $conv = true;
            } else {
                $conv = false;
            }
            if (!hlProfileCodeOk($code)) {
                $code = '';
            }
            if ($code !== '' && isset($used[$code])) {
                $code = '';           // doublon : recalculé
            }
            if ($code !== '') {
                $used[$code] = true;
                if ($conv) {
                    hlProfileSetCode(basename($f), $code);
                }
            } else {
                $todo[] = count($list);
            }
            $list[] = [
                'file'      => basename($f),
                'name'      => basename($f, '.json'),
                'dtmf'      => $code,
                'reflector' => isset($p['reflector']) ? (string) $p['reflector'] : '',
                'port'      => isset($p['port']) ? (string) $p['port'] : '',
            ];
        }
        foreach ($todo as $i) {
            $code             = hlProfileNextCode(array_map('strval', array_keys($used)));
            $used[$code]      = true;
            $list[$i]['dtmf'] = $code;
            hlProfileSetCode($list[$i]['file'], $code);
        }
        usort($list, function ($a, $b) {
            return (strlen($a['dtmf']) <=> strlen($b['dtmf'])) ?: strcmp($a['dtmf'], $b['dtmf']);
        });
        return $list;
    }

    /* Codes DTMF déjà utilisés par le HotLink (ne jamais les donner à un profil) */
    function hlProfileReserved()
    {
        return ['93', '939', '97', '98'];
    }

    function hlProfileCodeOk($code)
    {
        return (bool) preg_match('/^9\d{1,3}$/', $code) && !in_array($code, hlProfileReserved(), true);
    }

    function hlProfileNextCode(array $used)
    {
        $used = array_map('strval', $used);
        for ($n = 1; $n <= 999; $n++) {
            $c = '9' . $n;
            if (hlProfileCodeOk($c) && !in_array($c, $used, true)) {
                return $c;
            }
        }
        return '';
    }

    /* Codes déjà pris par d'autres profils que $exceptFile */
    function hlProfileUsedCodes($exceptFile = '')
    {
        $used = [];
        foreach ((array) glob(hlProfilesDir() . '/*.json') as $f) {
            if (basename($f) === $exceptFile) {
                continue;
            }
            $p = json_decode((string) @file_get_contents($f), true);
            if (is_array($p) && !empty($p['dtmf'])) {
                $used[] = (string) $p['dtmf'];
            }
        }
        return $used;
    }

    function hlProfileSetCode($file, $code)
    {
        $f = hlProfilesDir() . '/' . basename($file);
        $p = json_decode((string) @file_get_contents($f), true);
        if (!is_array($p)) {
            return false;
        }
        $p['dtmf'] = $code;
        $mt        = @filemtime($f);
        $ok        = @file_put_contents($f, json_encode($p, JSON_PRETTY_PRINT)) !== false;
        if (!$ok && function_exists('hlFixPerms') && hlFixPerms()) {
            $ok = @file_put_contents($f, json_encode($p, JSON_PRETTY_PRINT)) !== false;
        }
        if ($ok && $mt) {
            @touch($f, $mt);  // garde l'ordre de création
        }
        return $ok;
    }

    /* Profil correspondant au réflecteur en service (même adresse, même port si possible) */
    function hlProfileActive()
    {
        if (!function_exists('hlReflectorAddr')) {
            return '';
        }
        $ra   = hlReflectorAddr();
        $host = strtolower($ra['host']);
        $best = '';
        foreach (hlProfilesList() as $p) {
            $hosts = array_map(function ($h) { return strtolower(preg_replace('/:\d+$/', '', trim($h))); }, explode(',', $p['reflector']));
            if ($host === '' || !in_array($host, $hosts, true)) {
                continue;
            }
            if ($ra['port'] !== '' && $p['port'] === $ra['port']) {
                return $p['file'];
            }
            if ($best === '') {
                $best = $p['file'];
            }
        }
        return $best;
    }

    /*
     * Applique un profil : met dans rolink.conf les réglages enregistrés dans le profil
     * (mêmes règles que le bouton Sauvegarder de la page SVXLink), puis redémarre RoLink.
     * Renvoie [ok, message].
     */
    function hlProfileApply($file)
    {
        $cfg = '/opt/rolink/conf/rolink.conf';
        $f   = hlProfilesDir() . '/' . basename($file);
        $p   = json_decode((string) @file_get_contents($f), true);
        if (!is_array($p) || empty($p['reflector'])) {
            return [false, 'Profil introuvable ou incomplet.'];
        }
        $txt = (string) @file_get_contents($cfg);
        if ($txt === '') {
            return [false, 'Configuration du HotLink introuvable.'];
        }
        $clean = function ($v, $re) {
            return preg_replace($re, '', (string) $v);
        };
        $host = $clean(preg_replace('/:\d+$/', '', trim(explode(',', $p['reflector'])[0])), '/[^A-Za-z0-9.\-]/');
        $port = $clean(isset($p['port']) ? $p['port'] : '', '/\D/');
        if ($host === '') {
            return [false, 'Adresse du réflecteur invalide dans le profil.'];
        }
        $rep = [];
        $rep['/^(#?HOST=)\S+/m'] = '${1}' . $host;
        $rep['/^(HOSTS=)\S+/m']  = '${1}' . $host . ($port !== '' ? ':' . $port : '');
        if ($port !== '') {
            $rep['/^(#?PORT=)\d+/m']    = '${1}' . $port;
            $rep['/^(HOST_PORT=)\d+/m'] = '${1}' . $port;
        }
        if (!empty($p['callsign'])) {
            $rep['/(CALLSIGN=")\S+"/'] = '${1}' . $clean($p['callsign'], '/[^\w\-]/') . '"';
        }
        if (isset($p['key']) && $p['key'] !== '') {
            $rep['/(AUTH_KEY=)"\S+"/'] = '${1}"' . $clean($p['key'], '/["\s\\\\$`]/') . '"';
        }
        if (!empty($p['beacon'])) {
            $rep['/(\[SimplexLogic\][^\[]*?\nCALLSIGN=)\w\S+/'] = '${1}' . $clean($p['beacon'], '/[^\w\-]/');   // balise seulement (pas l'APRS)
        }
        $num = ['defaultTg' => 'DEFAULT_TG', 'connectionStatus' => 'ANNOUNCE_CONNECTION_STATUS', 'bitrate' => 'OPUS_ENC_BITRATE',
                'shortIdent' => 'SHORT_IDENT_INTERVAL', 'longIdent' => 'LONG_IDENT_INTERVAL', 'rogerBeep' => 'RGR_SOUND_ALWAYS'];
        foreach ($num as $k => $var) {
            if (isset($p[$k]) && preg_match('/^\d+$/', (string) $p[$k])) {
                $rep['/^(' . $var . '=)\d+/m'] = '${1}' . $p[$k];
            }
        }
        $new = preg_replace(array_keys($rep), array_values($rep), $txt);
        if ($new === null) {
            return [false, 'Erreur pendant la préparation de la configuration.'];
        }
        $name = basename($file, '.json');
        if ($new === $txt) {
            return [true, 'Le profil <b>' . htmlspecialchars($name) . '</b> est déjà en service.'];
        }
        toggleFS(true);
        @file_put_contents('/tmp/rolink.conf.tmp', $new);
        serviceControl('rolink.service', 'stop');
        exec('/usr/bin/sudo /usr/bin/cp /tmp/rolink.conf.tmp ' . $cfg, $o, $rc);
        serviceControl('rolink.service', 'start');
        toggleFS(false);
        @unlink('/tmp/rolink.conf.tmp');
        return ($rc === 0)
            ? [true, 'Profil <b>' . htmlspecialchars($name) . '</b> appliqué : connexion à ' . htmlspecialchars($host) . ' en cours…']
            : [false, 'Impossible d’écrire la configuration du HotLink.'];
    }
}
