<?php
/*
 *   HotLink Dashboard RNFA — page Position (index.php?p=loc)
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   Active ou désactive l'envoi de la position du HotLink (LOCATION_INFO dans [GLOBAL])
 *   et règle la section [LocationInfo] de /opt/rolink/conf/rolink.conf.
 *   Enregistrement : ajax/location.php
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

/* Champs de [LocationInfo] : clé => [libellé, exemple, aide débutant] */
function hlLocFields()
{
    return [
        'CALLSIGN'            => ['Indicatif', 'EL-FRS077',
            'Nom sous lequel le HotLink apparaît sur les cartes. Il doit commencer par <strong>EL-</strong> (hotspot) ou <strong>ER-</strong> (relais), ex. <strong>EL-FRS077</strong>.'],
        'LAT_POSITION'        => ['Latitude', '47.54.38N',
            'Latitude en <strong>degrés.minutes.secondes</strong> suivie de <strong>N</strong> (nord) ou <strong>S</strong> (sud), ex. <strong>47.54.38N</strong>. Utilisez le convertisseur ci-dessus si vous avez des coordonnées GPS décimales.'],
        'LON_POSITION'        => ['Longitude', '1.54.30E',
            'Longitude en <strong>degrés.minutes.secondes</strong> suivie de <strong>E</strong> (est) ou <strong>W</strong> (ouest), ex. <strong>1.54.30E</strong>.'],
        'FREQUENCY'           => ['Fréquence', '446.000',
            'Fréquence radio du HotLink en <strong>MHz</strong>, ex. <strong>446.000</strong>. Elle s’affiche sur les cartes pour que les autres sachent où vous trouver.'],
        'TX_POWER'            => ['Puissance (W)', '1',
            'Puissance d’émission du HotLink en <strong>watts</strong>. Un SA818 émet environ <strong>1</strong> W.'],
        'ANTENNA_GAIN'        => ['Gain antenne (dBd)', '0',
            'Gain de l’antenne. Laissez <strong>0</strong> pour une petite antenne fouet.'],
        'ANTENNA_HEIGHT'      => ['Hauteur antenne', '1m',
            'Hauteur de l’antenne au-dessus du sol, avec l’unité : <strong>m</strong> (mètres) ou <strong>ft</strong> (pieds), ex. <strong>1m</strong> ou <strong>10m</strong>.'],
        'ANTENNA_DIR'         => ['Direction antenne', '-1',
            '<strong>-1</strong> pour une antenne omnidirectionnelle (dans toutes les directions). Sinon, l’orientation en degrés : <strong>0</strong> à <strong>360</strong>.'],
        'TONE'                => ['CTCSS (Hz)', '0',
            'Sous-ton CTCSS à utiliser pour accéder au HotLink, ex. <strong>67.0</strong>. <strong>0</strong> = aucun sous-ton.'],
        'COMMENT'             => ['Commentaire', 'Hotlink V2 - rnfa.fr',
            'Petit texte affiché sur les cartes à côté de votre station (60 caractères maximum).'],
        'APRS_SERVER_LIST'    => ['Serveur APRS', 'franceaprs.zapto.org:10151',
            'Serveur qui reçoit votre position, sous la forme <strong>adresse:port</strong>. Gardez <strong>franceaprs.zapto.org:10151</strong> sauf avis contraire du groupe.'],
        'PATH'                => ['Chemin APRS', 'WIDE1-2',
            'Chemin de relais APRS. Gardez <strong>WIDE1-2</strong> en cas de doute.'],
        'BEACON_INTERVAL'     => ['Balise (min)', '15',
            'Intervalle d’envoi de la position, en <strong>minutes</strong>. <strong>10</strong> minutes minimum ; <strong>15</strong> ou <strong>30</strong> conviennent très bien.'],
        'STATISTICS_INTERVAL' => ['Statistiques (min)', '20',
            'Intervalle d’envoi des statistiques d’activité (nombre de passages, temps d’émission), en <strong>minutes</strong>.'],
        'PTY_PATH'            => ['Canal interne', '/tmp/svxaprs',
            'Canal interne utilisé par SVXLink. <strong>Ne le modifiez pas</strong> : gardez <strong>/tmp/svxaprs</strong>.'],
    ];
}

/* Lecture de rolink.conf : [état de LOCATION_INFO, valeurs de [LocationInfo]] */
function hlLocRead($txt)
{
    $on   = false;
    $vals = [];
    $sec  = '';
    foreach (preg_split('/\r?\n/', (string) $txt) as $line) {
        if (preg_match('/^\s*\[([^\]]+)\]/', $line, $m)) {
            $sec = $m[1];
            continue;
        }
        if ($sec === 'GLOBAL' && preg_match('/^\s*LOCATION_INFO\s*=\s*\S/', $line)) {
            $on = true;
        }
        if ($sec === 'LocationInfo' && preg_match('/^\s*([A-Z_]+)\s*=(.*)$/', $line, $m)) {
            $vals[$m[1]] = trim($m[2]);
        }
    }
    return [$on, $vals];
}

function locationPageForm()
{
    global $cfgFile;
    $cfg = isset($cfgFile) ? $cfgFile : '/opt/rolink/conf/rolink.conf';
    $txt = is_readable($cfg) ? (string) file_get_contents($cfg) : '';

    $h = '<h4 class="mt-2 alert alert-warning fw-bold">Position du HotLink</h4>';
    if ($txt === '') {
        return $h . '<div class="alert alert-danger text-center" role="alert">Fichier de configuration SVXLink introuvable.</div>';
    }
    list($on, $vals) = hlLocRead($txt);

    $modeChange = htmlspecialchars("var w=document.getElementById('loc_wrap');w.classList.toggle('svx-expert',!this.checked);try{localStorage.setItem('locMode',this.checked?'debutant':'expert');}catch(e){}", ENT_QUOTES);
    $h .= '<style>#loc_wrap.svx-expert .form-text,#loc_wrap.svx-expert .hl-loc-intro,#loc_wrap.svx-expert .hl-loc-conv{display:none;}</style>';
    $h .= '<div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" role="switch" id="locMode" onchange="' . $modeChange . '">
          <label class="form-check-label" for="locMode"><strong>Mode expert</strong> (aides masquées) &mdash; activez pour le <strong>mode débutant</strong> (afficher les aides)</label>
        </div>';
    $h .= '<div id="loc_wrap" class="svx-expert">';
    $h .= '<div class="hl-loc-intro alert alert-light">
          <p class="mb-1"><strong>À quoi sert cette page ?</strong></p>
          <p class="mb-1">SVXLink peut envoyer régulièrement la <strong>position</strong> de votre HotLink et sa <strong>fréquence</strong>
          au réseau APRS (et sur la carte EchoLink). Votre station apparaît alors sur des cartes comme <strong>aprs.fi</strong>,
          et les radioamateurs voient où et sur quelle fréquence vous joindre.</p>
          <p class="mb-0">Activez l’interrupteur, remplissez au moins <strong>l’indicatif</strong>, la <strong>latitude</strong>, la
          <strong>longitude</strong> et la <strong>fréquence</strong>, puis cliquez sur <strong>Sauvegarder</strong>.
          Le HotLink redémarre SVXLink (environ 1 minute de coupure).</p>
        </div>';

    $h .= '<div class="form-check form-switch mb-1">
          <input class="form-check-input" type="checkbox" role="switch" id="locOn"' . ($on ? ' checked' : '') . '>
          <label class="form-check-label" for="locOn"><strong>Envoyer la position du HotLink</strong> (LOCATION_INFO)</label>
        </div>
        <div class="form-text mb-3">Désactivé : la ligne <code>LOCATION_INFO=LocationInfo</code> est mise en commentaire et rien n’est envoyé.
        Les réglages ci-dessous sont gardés.</div>';

    // Convertisseur GPS décimal -> degrés.minutes.secondes (mode débutant)
    $h .= '<div class="hl-loc-conv input-group input-group-sm mb-3">
          <span class="input-group-text" style="width: 10rem;">Coordonnées GPS</span>
          <input id="locGps" type="text" class="form-control" placeholder="ex. 47.9106, 1.9083 (copiées depuis une carte)">
          <button id="locGpsBtn" class="btn btn-dark" type="button">Convertir</button>
        </div>';

    $h .= '<div class="separator">Station</div>';
    foreach (hlLocFields() as $key => $f) {
        if ($key === 'APRS_SERVER_LIST') {
            $h .= '<div class="separator">Réseau APRS</div>';
        }
        $id  = 'loc_' . strtolower($key);
        $val = isset($vals[$key]) ? $vals[$key] : '';
        $h  .= '<div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 10rem;">' . $f[0] . '</span>
          <input id="' . $id . '" data-key="' . $key . '" type="text" class="form-control hl-loc-field" placeholder="' . htmlspecialchars($f[1]) . '" value="' . htmlspecialchars($val) . '">
        </div>
        <div class="form-text mb-2">' . $f[2] . '</div>';
    }
    $h .= '</div>';
    $h .= '<div class="d-flex justify-content-center mt-4">
            <button id="locSave" type="button" class="btn btn-danger btn-lg m-2">Sauvegarder</button>
        </div>';
    $h .= '<script>
    (function () {
        try {
            // mode expert par défaut ; le mode débutant reste s’il a été choisi
            if (localStorage.getItem("locMode") === "debutant") {
                document.getElementById("loc_wrap").classList.remove("svx-expert");
                document.getElementById("locMode").checked = true;
            }
        } catch (e) {}
        function dms(v, pos, neg) {
            var a = Math.abs(v), d = Math.floor(a), mf = (a - d) * 60, m = Math.floor(mf), s = Math.round((mf - m) * 60);
            if (s === 60) { s = 0; m++; } if (m === 60) { m = 0; d++; }
            var p = function (n) { return (n < 10 ? "0" : "") + n; };
            return d + "." + p(m) + "." + p(s) + (v < 0 ? neg : pos);
        }
        document.getElementById("locGpsBtn").addEventListener("click", function () {
            var t = document.getElementById("locGps").value.replace(/;/g, ",").split(",");
            var la = parseFloat(t[0]), lo = parseFloat(t[1]);
            if (isNaN(la) || isNaN(lo) || Math.abs(la) > 90 || Math.abs(lo) > 180) { alert("Format attendu : 47.9106, 1.9083"); return; }
            document.getElementById("loc_lat_position").value = dms(la, "N", "S");
            document.getElementById("loc_lon_position").value = dms(lo, "E", "W");
        });
        document.getElementById("locSave").addEventListener("click", function () {
            var b = this, body = new URLSearchParams();
            body.append("on", document.getElementById("locOn").checked ? "1" : "0");
            document.querySelectorAll(".hl-loc-field").forEach(function (i) { body.append(i.getAttribute("data-key"), i.value.trim()); });
            b.disabled = true;
            fetch("ajax/location.php", { method: "POST", body: body, credentials: "same-origin" })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (window.jQuery && jQuery.fn.showNotice) { jQuery("#sysmsg").showNotice(d.message, 4000); } else { alert(d.message.replace(/<[^>]+>/g, "")); }
                    b.disabled = false;
                    if (d.ok && d.changed) { setTimeout(function () { location.reload(); }, 4000); }
                })
                .catch(function () { b.disabled = false; alert("Erreur pendant l’enregistrement."); });
        });
    })();
    </script>';
    return $h;
}
