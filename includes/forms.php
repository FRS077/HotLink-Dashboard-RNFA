<?php
/*
 *   RoLinkX Dashboard v3.7 - Module Wi-Fi
 *   Copyright (C) 2024 by Razvan Marin YO6NAM / www.xpander.ro
 *   Modifications : Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 */

if (isset($_GET['scan'])) {
    echo scanWifi(1);
}

/*
 * Jeton CSRF pour ajax/wifi.php et ajax/wps.php.
 * WPS (Push Button) - connexion Wi-Fi via wpa_cli
 *
 * @author FRS3843 Didier
 * @copyright Groupe RNFA
 */
function wifiCsrfMeta()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return '';
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    $_SESSION['authenticated'] = true;
    return '<meta name="csrf-token" content="' . htmlspecialchars($_SESSION['csrf'], ENT_QUOTES) . '">' . PHP_EOL;
}

/* Wi-Fi form : lecture des réseaux enregistrés, bloc par bloc */
function getSSIDs()
{
    $buf = @file_get_contents('/etc/wpa_supplicant/wpa_supplicant.conf');
    if ($buf === false) {
        return false;
    }
    $ssids = array();
    $pwds  = array();
    if (preg_match_all('/network[ \t]*=[ \t]*\{(.*?)\}/s', $buf, $blocks)) {
        foreach ($blocks[1] as $b) {
            $ssid = '';
            if (preg_match('/^[ \t]*ssid[ \t]*=[ \t]*"(.*)"[ \t]*$/m', $b, $s)) {
                $ssid = $s[1];
            } elseif (preg_match('/^[ \t]*ssid[ \t]*=[ \t]*([0-9a-fA-F]+)[ \t]*$/m', $b, $s) && strlen($s[1]) % 2 === 0) {
                $ssid = hex2bin($s[1]);
            }
            $ssids[] = $ssid;
            $pwds[]  = preg_match('/^[ \t]*psk[ \t]*=/m', $b) ? '1' : '';
        }
    }
    return array(array_slice($ssids, 0, 5), array_slice($pwds, 0, 5));
}

function scanWifi($ext = 0)
{
    $apList = null;
    $networks = [];
    
    $cacheFile = '/tmp/wifi_scan_' . getmypid() . '.txt';
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < 10) {
        $reply = file($cacheFile, FILE_IGNORE_NEW_LINES);
    } else {
        exec('timeout 10 /usr/bin/sudo wpa_cli -i wlan0 scan >/dev/null 2>&1');
        exec('timeout 5 /usr/bin/sudo wpa_cli -i wlan0 scan_results 2>/dev/null > ' . $cacheFile);
        $reply = file($cacheFile, FILE_IGNORE_NEW_LINES) ?: [];
    }
    
    if (empty($reply)) {
        return '<div class="alert alert-warning">Scan WiFi échoué</div>';
    }

    array_shift($reply);

    foreach ($reply as $network) {
        $arrNetwork = preg_split("/[\t]+/", $network);
        
        if (count($arrNetwork) < 5 || !isset($arrNetwork[4])) {
            continue;
        }

        $ssid = trim($arrNetwork[4]);
        if (empty($ssid) || strlen($ssid) > 32 || preg_match('/[\x00-\x1F\x7F]/', $ssid)) {
            continue;
        }
        
        $networks[$ssid]['ssid'] = $ssid;
        $networks[$ssid] = array(
            'rssi'     => $arrNetwork[2],
            'protocol' => authType($arrNetwork[3]),
            'channel'  => freqToChan($arrNetwork[1]),
        );
    }

    if (!empty($networks)) {
        $cnt    = 1;
        $apList = '<table class="table table-sm"><thead><tr>
            <th scope="col">#</th>
            <th scope="col">SSID</th>
            <th scope="col">RSSI</th>
            <th scope="col">Auth</th>
            <th scope="col">Ch.</th>
            </tr></thead>
            <tbody>';

        foreach ($networks as $name => $data) {
            if ($data['rssi'] >= -80) {
                $lvlQuality = 'class="table-success"';
            } elseif ($data['rssi'] >= -90) {
                $lvlQuality = 'class="table-warning"';
            } else {
                $lvlQuality = 'class="table-light"';
            }

            $apList .= '<tr ' . $lvlQuality . '><th scope="row">' . $cnt . '</th>
                        <td>' . htmlspecialchars($name, ENT_QUOTES) . '</td>
                        <td>' . htmlspecialchars($data['rssi'], ENT_QUOTES) . ' dBm</td>
                        <td>' . htmlspecialchars($data['protocol'], ENT_QUOTES) . '</td>
                        <td>' . htmlspecialchars($data['channel'], ENT_QUOTES) . '</td>
                        </tr>';
            ++$cnt;
        }
        $apList .= '</tbody></table>';
    }
    return $apList ?: '';
}

function authType($type)
{
    $options = array();
    preg_match_all('/\[([^\]]+)\]/s', $type, $matches);

    foreach ($matches[1] as $match) {
        if (preg_match('/^(WPA\d?)/', $match, $protocol_match)) {
            $protocol  = $protocol_match[1];
            $options[] = htmlspecialchars($protocol, ENT_QUOTES);
        }
    }

    return count($options) === 0 ? 'Open' : implode(' / ', $options);
}

function freqToChan($freq)
{
    $freq = (int)$freq;
    
    if ($freq >= 2412 && $freq <= 2484) {
        $channel = (int)(($freq - 2407) / 5);
    } elseif ($freq >= 4915 && $freq <= 4980) {
        $channel = (int)(($freq - 4910) / 5 + 182);
    } elseif ($freq >= 5035 && $freq <= 5865) {
        $channel = (int)(($freq - 5030) / 5 + 6);
    } else {
        $channel = -1;
    }
    return ($channel >= 1 && $channel <= 196) ? $channel : 'Invalid Channel';
}

function wifiForm()
{
    $ssidList = getSSIDs();
    if ($ssidList === false) {
        $ssidList = [[], []];
    }
    
    $apsList  = '<div class="accordion mb-3" id="wifiNetworks">
    <div class="accordion-item">
     <h3 class="accordion-header" id="heading">
        <button class="bg-info text-white accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#availableNetworks" aria-expanded="false" aria-controls="availableNetworks">
            <span role="status" class="spinner-border spinner-border-sm mx-2"></span>Analyse du WiFi
        </button>
     </h3>
     <div id="availableNetworks" class="accordion-collapse collapse" aria-labelledby="heading" data-bs-parent="#wifiNetworks">
        <div id="updateList" class="accordion-body"></div>
    </div>
    </div>
    </div>';
    
    exec('/sbin/iwgetid --raw 2>/dev/null', $con);
    
    $wifiForm = wifiCsrfMeta();
    $wifiForm .= '<h4 class="mt-2 alert alert-info fw-bold">Configuration du Wi-Fi </h4>';
    $wifiForm .= '<div id="wifiScanner">' . $apsList . '</div>';
    $wifiForm .= '<div class="card">
        <div class="card-header">Ajouter / Modifier les réseaux</div>
        <div class="card-body">' . PHP_EOL;
        
    for ($i = 0; $i < 5; $i++) {
        $connected   = isset($con[0]) ? trim($con[0]) : null;
        $active      = (isset($ssidList[0][$i]) && $connected === $ssidList[0][$i]) ? true : false;
        
        $rawSsid     = isset($ssidList[0][$i]) ? $ssidList[0][$i] : '';
        $networkName = empty($rawSsid) ? 'vide' : htmlspecialchars($rawSsid, ENT_QUOTES) . ' (sauvegardé)';
        $networkKey  = empty($ssidList[1][$i]) ? 'vide' : '********';
        $count       = ($i + 1);
        
        $background  = ($active) ? ' bg-success text-white' : ' badge-light';
        $status      = ($active) ? ' (connecté)' : '';
        $delBtn      = empty($rawSsid) ? '' : '<button type="button" class="btn btn-sm btn-outline-danger wifiDel ms-2" data-slot="' . $count . '" data-name="' . htmlspecialchars($rawSsid, ENT_QUOTES) . '" data-active="' . ($active ? '1' : '0') . '">Supprimer</button>';
        
        $wifiForm .= '<h4 class="d-flex justify-content-between align-items-center badge fs-6' . $background . ' p-2 mb-2 rounded">
            <span><i class="icon-wifi">&nbsp;</i>Réseau ' . $count . $status . '</span>
            <span>' . $delBtn . '</span>
        </h4>
        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text" style="width: 7rem;">Nom du (SSID)</span>
                    <input id="wlan_network_' . $count . '" type="text" class="form-control" 
                           placeholder="' . $networkName . '" ' . (!empty($rawSsid) ? 'value="' . htmlspecialchars($rawSsid, ENT_QUOTES) . '"' : '') . ' aria-label="Network Name" aria-describedby="inputGroup-sizing-sm">
                </div>
            </div>
            <div class="col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text" style="width: 7rem;">Clé (mot de passe)</span>
                    <input id="wlan_authkey_' . $count . '" type="text" class="form-control" 
                           placeholder="' . $networkKey . '" aria-label="Network key" aria-describedby="inputGroup-sizing-sm">
                </div>
            </div>
        </div>' . PHP_EOL;
    }
    
    $wifiForm .= '<div class="row justify-content-center m-1">
            <div class="col-auto alert alert-info m-2 p-1 text-center" role="alert">
                Pour supprimer un réseau, cliquez sur « Supprimer » à côté de son nom (ou entrez un tiret (-) comme nom du SSID, puis Sauvegarder).
            </div>
            <div class="col-auto alert alert-warning m-2 p-1 text-center" role="alert">
                Les réseaux ouverts (sans clé) ne sont pas pris en charge
            </div>
        </div>
        <div class="d-flex justify-content-center mt-2">
            <button id="savewifi" class="m-2 btn btn-danger btn-lg">Sauvegarder</button>
            <button id="rewifi" class="m-2 btn btn-info btn-lg">Restart Wi-Fi</button>
        </div>
        </div>
    </div>';

    // Utilisation de la classe alert-info pour retrouver exactement le fond bleu ciel (comme "Configuration du Wi-Fi")
    $wifiForm .= '<h4 class="mt-3 alert alert-info fw-bold">Connexion automatique (WPS)</h4>';
    $wifiForm .= '<div class="card">
        <div class="card-body">
            <p class="small mb-2">
                Sans saisir de mot de passe : cliquez sur le bouton ci-dessous, puis appuyez sur le bouton
                <strong>WPS</strong> de votre box (dans les 2 minutes). Le réseau est enregistré automatiquement.
            </p>
            <div id="wpsStatus" class="alert alert-secondary small py-1 mb-2" style="display:none"></div>
            <div class="d-flex justify-content-center">
                <button id="wpsStart" type="button" class="m-1 btn btn-primary btn-lg">📶 Connexion WPS</button>
                <button id="wpsCancel" type="button" class="m-1 btn btn-outline-secondary btn-lg" style="display:none">Annuler</button>
            </div>
        </div>
    </div>' . PHP_EOL;
    
    $wifiForm .= '<script>
    var refreshCount = 0;
    var auto_refresh = setInterval(function () {
        if (++refreshCount > 50) { 
            clearInterval(auto_refresh);
            $("#heading button").html("Scan arrêté");
            return;
        }
        
        $("#heading button").html("<span role=\"status\" class=\"spinner-border spinner-border-sm mx-2\"></span>Scanning WiFi")
                    .removeClass("bg-success").addClass("bg-info");
        $("#updateList").load("includes/forms.php?scan", function() {
            $("#heading button").text("Scan terminé (cliquez pour ouvrir/fermer)")
                               .removeClass("bg-info").addClass("bg-success");
        });
    }, 9000);
    </script>' . PHP_EOL;
    
    return $wifiForm;
}

/* SVXLink form */
function svxForm()
{
    $env = checkEnvironment();
    if ($env) {
        return $env;
    }

    global $cfgFile, $config, $pinsArray, $cfgRefFile;
    $svxPinsArray = array();
    $saDetect     = sa8x8Detect();
    /* Convert pins to both states (normal/inverted) */
    foreach ($pinsArray as $pin) {
        $svxPinsArray[] = 'gpio' . $pin;
        $svxPinsArray[] = '!gpio' . $pin;
    }
    $profileOption = null;
    $voicesPath    = '/opt/rolink/share/sounds';

    /* Get current variables */
    $cfgFileData = file_get_contents($cfgFile);
    /* Host / Reflector */
    preg_match('/(HOST=)(\S+)/', $cfgFileData, $varReflector);
    $reflectorValue = (isset($varReflector[2])) ? 'value=' . $varReflector[2] : '';
    /* Port */
    preg_match('/(PORT=)(\d+)/', $cfgFileData, $varPort);
    $portValue = (isset($varPort[2])) ? 'value=' . $varPort[2] : '';
    /* Callsign for authentification */
    preg_match('/(CALLSIGN=")(\S+)"/', $cfgFileData, $varCallSign);
    $callSignValue = (isset($varCallSign[2])) ? 'value=' . $varCallSign[2] : '';
    /* Key for authentification */
    preg_match('/(AUTH_KEY=)"(\S+)"/', $cfgFileData, $varAuthKey);
    $authKeyValue = (isset($varAuthKey[2])) ? 'value=' . $varAuthKey[2] : '';
    /* Callsign for beacons */
    preg_match('/(CALLSIGN=)(\w\S+)/', $cfgFileData, $varBeacon);
    $beaconValue = (isset($varBeacon[2])) ? 'value=' . $varBeacon[2] : '';
    /* RX GPIO */
    preg_match('/(GPIO_SQL_PIN=)(\S+)/', $cfgFileData, $varRxGPIO);
    $rxGPIOValue = (isset($varRxGPIO[2])) ? $varRxGPIO[2] : '';
    /* TX GPIO */
    preg_match('/(PTT_PIN=)(\S+)/', $cfgFileData, $varTxGPIO);
    $txGPIOValue = (isset($varTxGPIO[2])) ? $varTxGPIO[2] : '';
    /* Roger beep */
    preg_match('/(RGR_SOUND_ALWAYS=)(\d+)/', $cfgFileData, $varRogerBeep);
    $rogerBeepValue = (isset($varRogerBeep[2])) ? $varRogerBeep[2] : '';
    /* Squelch delay */
    preg_match('/(SQL_DELAY=)(\d+)/', $cfgFileData, $varSquelchDelay);
    $sqlDelayValue = (isset($varSquelchDelay[2])) ? 'value=' . $varSquelchDelay[2] : '';
    /* Default TG */
    preg_match('/(DEFAULT_TG=)(\d+)/', $cfgFileData, $varDefaultTg);
    $defaultTgValue = (isset($varDefaultTg[2])) ? 'value=' . $varDefaultTg[2] : '';
    /* Monitor TGs*/
    preg_match('/(MONITOR_TGS=)(.+)/', $cfgFileData, $varMonitorTgs);
    $monitorTgsValue = (isset($varMonitorTgs[2])) ? 'value=' . $varMonitorTgs[2] : '';
    /* TG Select Timeout */
    preg_match('/(TG_SELECT_TIMEOUT=)(\d+)/', $cfgFileData, $varTgSelTimeOut);
    $tgSelTimeOutValue = (isset($varTgSelTimeOut[2])) ? 'value=' . $varTgSelTimeOut[2] : '';
    /* Announce connection status interval */
    preg_match('/(ANNOUNCE_CONNECTION_STATUS=)(\d+)/', $cfgFileData, $varAnnounceConnectionStatus);
    $announceConnectionStatusValue = (isset($varAnnounceConnectionStatus[2])) ? 'value=' . $varAnnounceConnectionStatus[2] : '';
    /* Opus codec bitrate */
    preg_match('/(OPUS_ENC_BITRATE=)(\d+)/', $cfgFileData, $varCodecBitRate);
    $bitrateValue = (isset($varCodecBitRate[2])) ? 'value=' . $varCodecBitRate[2] : '';
    /* Voice Language */
    preg_match('/(DEFAULT_LANG=)(\S+)/', $cfgFileData, $varVoicePack);
    /* Short / Long Intervals */
    preg_match('/(SHORT_IDENT_INTERVAL=)(\d+)/', $cfgFileData, $varShortIdent);
    preg_match('/(LONG_IDENT_INTERVAL=)(\d+)/', $cfgFileData, $varLongIdent);
    /* TimeOut Timer (TX) */
    preg_match('/(TIMEOUT=)(\d+)\nTX/', $cfgFileData, $varTxTimeout);
    $txTimeOutValue = (isset($varTxTimeout[2])) ? 'value=' . $varTxTimeout[2] : '';
    /* DeEmphasis (RX) */
    preg_match('/(DEEMPHASIS=)(\d+)\n/', $cfgFileData, $varDeEmphasis);
    $deEmphasisValue = (isset($varDeEmphasis[2])) ? $varDeEmphasis[2] : '';
    /* PreEmphasis (TX) */
    preg_match('/(PREEMPHASIS=)(\d+)\n/', $cfgFileData, $varPreEmphasis);
    $preEmphasisValue = (isset($varPreEmphasis[2])) ? $varPreEmphasis[2] : '';
    /* MasterGain (TX) */
    preg_match('/(MASTER_GAIN=)(-?\d+(\.\d{1,2})?)\n/', $cfgFileData, $varMasterGain);
    $masterGainValue = (isset($varMasterGain[2])) ? $varMasterGain[2] : '';
    /* Reconnect after (seconds) */
    preg_match('/(RECONNECT_SECONDS=)(\d+)/', $cfgFileData, $varReconnectSeconds);
    $reconnectSecondsValue = (isset($varReconnectSeconds[2])) ? 'value=' . $varReconnectSeconds[2] : '';
    /* Limiter */
    preg_match('/(LIMITER_THRESH=)(-?\d+)\n/', $cfgFileData, $varLimiter);
    $limiterValue = (isset($varLimiter[2])) ? $varLimiter[2] : '';
    /* Fan control */
    preg_match('/(FAN_START=)(\d+)/', $cfgFileData, $varFanStart);
    $fanStartValue = (isset($varFanStart[2])) ? 'value=' . $varFanStart[2] : '';
    /* Modules */
    preg_match('/(#?)MODULES=(\S+)/', $cfgFileData, $varModules);
    $modulesValue   = (isset($varModules[1])) ? $varModules[1] : '';
    $modulesEnabled = (isset($varModules[2])) ? explode(',', strtolower(trim($varModules[2]))) : [];
    /* Tx Delay */
    preg_match('/(TX_DELAY=)(\d+)/', $cfgFileData, $varTxDelay);
    $txDelayValue = (isset($varTxDelay[2])) ? 'value=' . $varTxDelay[2] : '';

    /* Profiles section */
    $profilesPath = dirname(__FILE__) . '/../profiles/';
    $proFiles     = is_dir($profilesPath) ? array_slice(scandir($profilesPath), 2) : [];
    $skip         = array('sa818pgm.log', 'index.html');

    /* Configuration info sent to reflector ('tip' only) */
    $cfgRefFile = file_get_contents($cfgRefFile);
    $cfgRefData = json_decode($cfgRefFile, true);

    // codes DTMF des profils (donnés automatiquement s'ils manquent)
    require_once __DIR__ . '/profiles.php';
    $hlCodes = [];
    foreach (hlProfilesList() as $hp) {
        $hlCodes[$hp['file']] = $hp['dtmf'];
    }
    $hlNext = hlProfileNextCode(array_values($hlCodes));

    // Profil en service : celui qui correspond au réflecteur configuré
    $hlActive = hlProfileActive();
    $hlRa     = hlReflectorAddr();
    $hlState  = hlRefState();
    $hlAddr   = $hlRa['host'] . ($hlRa['port'] !== '' ? ':' . $hlRa['port'] : '');
    $hlStTxt  = ['ok' => 'connecté', 'down' => 'déconnecté', 'gpio' => 'erreur GPIO', 'unknown' => 'SVXLink arrêté'][$hlState];
    $hlInUse  = '<div class="hl-inuse st-' . $hlState . '"><span class="hl-iu-lab">Profil en service</span>';
    if ($hlActive !== '') {
        $hlInUse .= '<span class="hl-iu-name">' . htmlspecialchars(basename($hlActive, '.json')) . '</span>'
            . (isset($hlCodes[$hlActive]) ? '<span class="hl-iu-code">' . htmlspecialchars($hlCodes[$hlActive]) . '#</span>' : '');
    } else {
        $hlInUse .= '<span class="hl-iu-none">aucun profil enregistré pour ce réflecteur</span>';
    }
    $hlInUse .= '<span class="hl-iu-addr">' . htmlspecialchars($hlAddr !== '' ? $hlAddr : '—') . '</span>'
        . '<span class="hl-iu-st"><i></i>' . $hlStTxt . '</span></div>';
    if ($hlActive === '') {
        $hlInUse .= '<div class="form-text mb-2 hl-iu-help">Pour retrouver ce réglage plus tard, donnez-lui un nom dans « Créer un nouveau profil » puis cliquez sur <b>Sauvegarder</b>.</div>';
    }

    if (!empty($proFiles)) {
        $profileOption = '<div class="input-group input-group-sm mb-3">
              <label class="input-group-text bg-info text-white" for="svx_spn" style="width: 8rem;">Choisir un profil</label>
              <select id="svx_spn" class="form-select">
                <option value="" disabled' . ($hlActive === '' ? ' selected' : '') . '>Sélectionnez un profil</option>' . PHP_EOL;
        foreach ($proFiles as $profile) {
            // seulement les profils (.json) : ni fichiers cachés, ni journal, ni mot de passe
            if (in_array($profile, $skip) || $profile[0] === '.' || substr($profile, -5) !== '.json') {
                continue;
            }

            $isCur          = ($profile === $hlActive);
            $profileOption .= '<option value="' . $profile . '"' . ($isCur ? ' selected' : '') . '>' . basename($profile, '.json') . (isset($hlCodes[$profile]) ? ' — ' . $hlCodes[$profile] . '#' : '') . ($isCur ? '  ● en service' : '') . '</option>' . PHP_EOL;
        }
        $profileOption .= '</select>
        <button id="delsvxprofile" class="btn btn-outline-danger" type="button">Supprimer</button>
        </div>';
    }

    /* Mode débutant (aides visibles) / expert (aides masquées) */
    $modeChange = htmlspecialchars("var w=document.getElementById('svx_wrap');w.classList.toggle('svx-expert',!this.checked);try{localStorage.setItem('svxMode',this.checked?'debutant':'expert');}catch(e){}", ENT_QUOTES);
    $svxForm = '<h4 class="mt-2 alert alert-warning fw-bold">SVXLink configuration</h4>';
    $svxForm .= '<style>#svx_wrap.svx-expert .form-text{display:none;}</style>';
    $svxForm .= '<div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" role="switch" id="svx_mode" checked onchange="' . $modeChange . '">
          <label class="form-check-label" for="svx_mode"><strong>Mode débutant</strong> (afficher les aides) &mdash; décochez pour le <strong>mode expert</strong></label>
        </div>';
    $svxForm .= '<div id="svx_wrap">';
    $svxForm .= $hlInUse . $profileOption;
    $svxForm .= '<div class="separator" style="cursor:pointer;" data-bs-toggle="collapse" data-bs-target="#svx_general" aria-expanded="true" aria-controls="svx_general">Général &#9662; <small>(cliquer pour afficher / masquer)</small></div>';
    $svxForm .= '<div class="collapse show" id="svx_general">';
    $svxForm .= '<div class="input-group input-group-sm mb-1">
          <span class="input-group-text bg-info text-white" style="width: 10rem;">Créer un nouveau profil</span>
          <input id="svx_prn" type="text" class="form-control" placeholder="Donnez un nom à votre profil" aria-label="Profile name" aria-describedby="svx_prn_help">
        </div>
        <div id="svx_prn_help" class="form-text mb-2">
          Donnez un nom &agrave; la configuration actuelle pour l&rsquo;enregistrer sous forme de profil r&eacute;utilisable.
        </div>
        <div class="input-group input-group-sm mb-1 hl-pdc">
          <span class="input-group-text" style="width: 8rem;">Code DTMF</span>
          <select id="hlPdcMode" class="form-select" aria-label="Code DTMF du profil">
            <option value="auto" selected>Automatique</option>
            <option value="perso">Personnalisé…</option>
          </select>
          <span class="input-group-text hl-pdc-perso" hidden>9</span>
          <input id="svx_pdc" type="text" inputmode="numeric" maxlength="3" class="form-control hl-pdc-perso" placeholder="ex. 2" aria-label="Chiffres après le 9" hidden>
          <span class="input-group-text hl-pdc-perso" hidden>#</span>
        </div>
        <div id="hlPdcHelp" class="form-text mb-2" data-next="' . htmlspecialchars($hlNext) . '">
          Automatique : ce profil recevra le code <b>' . htmlspecialchars($hlNext) . '#</b> (un profil existant garde le sien). Depuis la radio, tapez le code pour passer sur ce profil.
        </div>';
    $svxForm .= '<div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Réflecteur (IP/DNS)</span>
          <input id="svx_ref" type="text" class="form-control" placeholder="rnfa.fr" aria-label="Server address" aria-describedby="svx_ref_help" ' . $reflectorValue . '>
        </div>
        <div id="svx_ref_help" class="form-text mb-2">
          Adresse (nom de domaine ou IP) du serveur reflector auquel votre hotspot se connecte. Exemple : <strong>rnfa.fr</strong>.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Port</span>
          <input id="svx_prt" type="text" class="form-control" placeholder="5300" aria-label="Port" aria-describedby="svx_prt_help" ' . $portValue . '>
        </div>
        <div id="svx_prt_help" class="form-text mb-2">
          Port TCP du serveur reflector. Valeur habituelle : <strong>5300</strong>, &agrave; modifier uniquement si votre administrateur vous en indique un autre.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Indicatif</span>
          <input id="svx_cal" type="text" class="form-control" placeholder="FRSXXX" aria-label="Callsign" aria-describedby="svx_cal_help" ' . $callSignValue . '>
        </div>
        <div id="svx_cal_help" class="form-text mb-2">
          Merci de changer l&rsquo;indicatif <strong>USER</strong> par le v&ocirc;tre, en <strong>MAJUSCULES</strong>.
        </div>
        <div id="auth_key" class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Mot de passe</span>
          <input id="svx_key" type="password" class="form-control" placeholder="nod_portabil" aria-label="Auth Key" aria-describedby="svx_key_help" ' . $authKeyValue . '>
          <button id="show_hide" class="input-group-text" role="button"><i class="icon-visibility" aria-hidden="true"></i></button>
        </div>
        <div id="svx_key_help" class="form-text mb-2">
          Mot de passe d&rsquo;authentification (cl&eacute;) fourni par l&rsquo;administrateur du reflector pour votre indicatif. Utilisez l&rsquo;ic&ocirc;ne &agrave; droite pour l&rsquo;afficher ou le masquer.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Indicatif (Balise)</span>
          <input id="svx_clb" type="text" class="form-control" placeholder="ER-FRSXXX ou EL-FRSXXX" aria-label="Callsign" aria-describedby="svx_clb_help" ' . $beaconValue . '>
        </div>
        <div id="svx_clb_help" class="form-text mb-2">
          Il est conseill&eacute; de faire pr&eacute;c&eacute;der l&rsquo;indicatif de la balise de
          <strong>ER-</strong> pour les relais ou de <strong>EL-</strong> pour les hotspots
          (ex. : ER-FRSXXX, EL-FRSXXX).
        </div>';
    $svxForm .= '<div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Roger Beep</span>
          <select id="svx_rgr" class="form-select" aria-describedby="svx_rgr_help">
            <option value="0"' . (($rogerBeepValue == 0) ? ' selected' : '') . '>Non</option>
            <option value="1"' . (($rogerBeepValue == 1) ? ' selected' : '') . '>Oui</option>
          </select>
        </div>
        <div id="svx_rgr_help" class="form-text mb-2">
          Petit bip &eacute;mis &agrave; la fin de chaque transmission pour signaler que le hotspot est de nouveau &agrave; l&rsquo;&eacute;coute.
        </div>';
    /* Voice language detection/selection */
    $svxForm .= '<div class="input-group input-group-sm mb-1">
        <span class="input-group-text" style="width: 8rem;">Pack vocal</span>' . PHP_EOL;
    if (is_dir($voicesPath)) {
        $svxForm .= '<select id="svx_vop" class="form-select" aria-describedby="svx_vop_help">' . PHP_EOL;
        foreach (glob($voicesPath . '/*', GLOB_ONLYDIR) as $voiceDir) {
            $availableVoicePacks = str_replace($voicesPath . '/', '', $voiceDir);
            $vsel                = ($availableVoicePacks == $varVoicePack[2]) ? ' selected' : null;
            $svxForm .= '<option value="' . $availableVoicePacks . '"' . $vsel . '>' . $availableVoicePacks . '</option>' . PHP_EOL;
        }
        $svxForm .= '</select>' . PHP_EOL;
        $svxForm .= '<button type="button" id="getVoices" class="btn btn-light btn-lg btn-block">&#128260;</button>' . PHP_EOL;
    } else {
        $svxForm .= '<button type="button" id="getVoices" class="btn btn-primary btn-lg btn-block">Télécharger et installer les voix</button>' . PHP_EOL;
    }
    $svxForm .= '</div>' . PHP_EOL;
    $svxForm .= '<div id="svx_vop_help" class="form-text mb-2">
          Langue des annonces vocales du hotspot. Le bouton &agrave; droite permet de t&eacute;l&eacute;charger ou d&rsquo;actualiser les packs vocaux.
        </div>' . PHP_EOL;
    $svxForm .= '
        <div class="input-group input-group-sm mb-1">
          <label class="input-group-text" for="svx_sid" style="width: 8rem;">Balise courte</label>
          <select id="svx_sid" class="form-select" aria-describedby="svx_sid_help">
             <option value="0">Disabled</option>' . PHP_EOL;
    /* Generate 5 minutes intervals up to 60 & identify stored value on file */
    for ($sid = 5; $sid <= 120; $sid += 5) {
        $sel = ($sid == $varShortIdent[2]) ? ' selected' : null;
        $svxForm .= '<option value="' . $sid . '"' . $sel . '>' . $sid . ' minutes</option>' . PHP_EOL;
    }
    $svxForm .= '</select>
        </div>
        <div id="svx_sid_help" class="form-text mb-2">
          Intervalle entre deux annonces courtes de l&rsquo;indicatif, en minutes. <strong>Disabled</strong> d&eacute;sactive l&rsquo;annonce.
        </div>
        <div class="input-group input-group-sm mb-1">
          <label class="input-group-text" for="svx_lid" style="width: 8rem;">Balise longue</label>
          <select id="svx_lid" class="form-select" aria-describedby="svx_lid_help">
             <option value="0">Disabled</option>' . PHP_EOL;
    /* Generate 5 minutes intervals up to 60 & identify stored value on file */
    for ($lid = 5; $lid <= 300; $lid += 5) {
        $sel = ($lid == $varLongIdent[2]) ? ' selected' : null;
        $svxForm .= '<option value="' . $lid . '"' . $sel . '>' . $lid . ' minutes</option>' . PHP_EOL;
    }
    $svxForm .= '</select>
        </div>
        <div id="svx_lid_help" class="form-text mb-2">
          Intervalle entre deux annonces longues de l&rsquo;indicatif (annonce compl&egrave;te), en minutes. <strong>Disabled</strong> d&eacute;sactive l&rsquo;annonce.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Type</span>
          <input id="svx_tip" type="text" class="form-control" placeholder="Node SVXLink" aria-label="Description" aria-describedby="svx_tip_help" value="' . $cfgRefData['tip'] . '">
        </div>
        <div id="svx_tip_help" class="form-text mb-2">
          Description de votre Node, transmise au reflector. Exemple : <strong>Node SVXLink</strong>.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Modules</span>
          <select id="svx_mod" class="form-select" aria-describedby="svx_mod_help">
            <option value="0"' . (($modulesValue === '#') ? ' selected' : '') . '>Aucun</option>
            <option value="1"' . ((empty($modulesValue) && in_array('moduleparrot', $modulesEnabled)) ? ' selected' : '') . '>Parrot</option>
			<option value="2"' . ((empty($modulesValue) && in_array('modulehelp', $modulesEnabled)) ? ' selected' : '') . '>Help</option>
			<option value="3"' . ((empty($modulesValue) && in_array('ModuleMetarInfo', $modulesEnabled)) ? ' selected' : '') . '>Metar_Info</option>
            <option value="9"' . ((empty($modulesValue) && count($modulesEnabled) > 1) ? ' selected' : '') . '>All</option>
          </select>
        </div>
        <div id="svx_mod_help" class="form-text mb-3">
          Modules SvxLink activ&eacute;s sur le n&oelig;ud : <strong>Parrot</strong> (r&eacute;p&egrave;te votre transmission pour tester la modulation), <strong>Help</strong> (aide vocale), <strong>Metar_Info</strong> (m&eacute;t&eacute;o a&eacute;ronautique). <strong>None</strong> d&eacute;sactive tout, <strong>All</strong> active l&rsquo;ensemble.
        </div>';
    $svxForm .= '</div>';
    $svxForm .= '<div class="separator mb-1" style="cursor:pointer;" data-bs-toggle="collapse" data-bs-target="#svx_avance" aria-expanded="true" aria-controls="svx_avance">Avancée &#9662; <small>(cliquer pour afficher / masquer)</small></div>';
    $svxForm .= '<div class="collapse show" id="svx_avance">';
    $svxForm .= '<div class="input-group input-group-sm mb-1">
            <label class="input-group-text" for="svx_rxp" style="width: 8rem;">RX GPIO pin</label>
            <select id="svx_rxp" class="form-select" aria-describedby="svx_rxp_help">' . PHP_EOL;
    foreach ($svxPinsArray as $rxpin) {
        $inverted     = (strpos($rxpin, '!') !== false) ? ' (inverted)' : null;
        $defaultRxPin = ($rxpin == 'gpio10') ? ' (par défaut)' : null;
        $svxForm .= '<option value="' . $rxpin . '"' . ($rxpin == $rxGPIOValue ? ' selected' : '') . '>' . (int) filter_var($rxpin, FILTER_SANITIZE_NUMBER_INT) . $defaultRxPin . $inverted . '</option>' . PHP_EOL;
    }
    $svxForm .= '</select>
        </div>
        <div id="svx_rxp_help" class="form-text mb-2">
          Broche GPIO utilis&eacute;e pour lire le signal de squelch (r&eacute;ception). <strong>inverted</strong> = logique invers&eacute;e.
        </div>
        <div class="input-group input-group-sm mb-1">
            <label class="input-group-text" for="svx_txp" style="width: 8rem;">TX GPIO pin</label>
            <select id="svx_txp" class="form-select" aria-describedby="svx_txp_help">' . PHP_EOL;
    foreach ($svxPinsArray as $txpin) {
        $inverted     = (strpos($txpin, '!') !== false) ? ' (inverted)' : null;
        $defaultTxPin = ($txpin == 'gpio7') ? ' (par défaut)' : null;
        $svxForm .= '<option value="' . $txpin . '"' . ($txpin == $txGPIOValue ? ' selected' : '') . '>' . (int) filter_var($txpin, FILTER_SANITIZE_NUMBER_INT) . $defaultTxPin . $inverted . '</option>' . PHP_EOL;
    }
    $svxForm .= '</select>
        </div>
        <div id="svx_txp_help" class="form-text mb-2">
          Broche GPIO utilis&eacute;e pour commander l&rsquo;&eacute;mission (PTT). <strong>inverted</strong> = logique invers&eacute;e.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Délai du Squelch</span>
          <input id="svx_sqd" type="text" class="form-control" placeholder="100" aria-label="Squelch Delay" aria-describedby="svx_sqd_help" ' . $sqlDelayValue . '>
        </div>
        <div id="svx_sqd_help" class="form-text mb-2">
          Temps, en millisecondes, pendant lequel le squelch doit rester ouvert avant de valider la r&eacute;ception. Aide &agrave; &eacute;viter les d&eacute;clenchements parasites.
        </div>';
    if (!is_array($saDetect)) {
        $svxForm .= '<div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Délai TX</span>
          <input id="svx_txd" type="text" class="form-control" placeholder="875" aria-label="TX Delay" aria-describedby="svx_txd_help" ' . $txDelayValue . '>
        </div>
        <div id="svx_txd_help" class="form-text mb-2">
          D&eacute;lai, en millisecondes, entre la mise en &eacute;mission (PTT) et le d&eacute;but de l&rsquo;audio, pour laisser l&rsquo;&eacute;metteur se stabiliser.
        </div>';
    }
    $svxForm .= '<div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">TG par défaut</span>
          <input id="svx_dtg" type="text" class="form-control" placeholder="59" aria-label="Default TG" aria-describedby="svx_dtg_help" ' . $defaultTgValue . '>
        </div>
        <div id="svx_dtg_help" class="form-text mb-2">
          Num&eacute;ro du TalkGroup utilis&eacute; par d&eacute;faut, auquel le hotspot revient apr&egrave;s le timeout.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Surveiller les TG</span>
          <input id="svx_mtg" type="text" class="form-control" placeholder="59" aria-label="Monitor TGs" aria-describedby="svx_mtg_help" ' . $monitorTgsValue . '>
        </div>
        <div id="svx_mtg_help" class="form-text mb-2">
          TalkGroups &eacute;cout&eacute;s en plus du TG par d&eacute;faut. S&eacute;parez les num&eacute;ros par des virgules.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Timeout du TG (s)</span>
          <input id="svx_tgt" type="text" class="form-control" placeholder="30" aria-label="TG Timeout" aria-describedby="svx_tgt_help" ' . $tgSelTimeOutValue . '>
        </div>
        <div id="svx_tgt_help" class="form-text mb-2">
          D&eacute;lai d&rsquo;inactivit&eacute; en secondes avant que le hotspot quitte automatiquement le TalkGroup (TG) s&eacute;lectionn&eacute; et revienne au TG par d&eacute;faut.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 9rem;">Reconnexion après (s)</span>
          <input id="svx_res" type="text" class="form-control" placeholder="5" aria-label="Reconnect After" aria-describedby="svx_res_help" ' . $reconnectSecondsValue . '>
        </div>
        <div id="svx_res_help" class="form-text mb-2">
          D&eacute;lai, en secondes, avant de retenter la connexion au reflector apr&egrave;s une coupure.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 9rem;">État de la connexion</span>
          <input id="svx_acs" type="text" class="form-control" placeholder="1" aria-label="Connection Status" aria-describedby="svx_acs_help" ' . $announceConnectionStatusValue . '>
        </div>
        <div id="svx_acs_help" class="form-text mb-2">
          Param&egrave;tre d&rsquo;annonce vocale de l&rsquo;&eacute;tat de la connexion au reflector. <strong>0</strong> d&eacute;sactive l&rsquo;annonce.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Durée max TX</span>
          <input id="svx_txt" type="text" class="form-control" placeholder="180" aria-label="TX Timeout" aria-describedby="svx_txt_help" ' . $txTimeOutValue . '>
        </div>
        <div id="svx_txt_help" class="form-text mb-2">
          Dur&eacute;e maximale d&rsquo;une transmission continue, en secondes. Pass&eacute; ce d&eacute;lai, l&rsquo;&eacute;mission est coup&eacute;e automatiquement (Anti-Bavard). Valeur conseill&eacute;e : <strong>180</strong>.
        </div>';
    if (!is_array($saDetect)) {
        $svxForm .= '<div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">De-Emphasis (RX)</span>
          <select id="svx_rxe" class="form-select" aria-describedby="svx_rxe_help">
            <option value="0"' . (($deEmphasisValue == 0) ? ' selected' : '') . '>Non</option>
            <option value="1"' . (($deEmphasisValue == 1) ? ' selected' : '') . '>Oui</option>
          </select>
        </div>
        <div id="svx_rxe_help" class="form-text mb-2">
          Correction audio appliqu&eacute;e &agrave; la r&eacute;ception. &Agrave; activer uniquement si votre interface fournit un signal pr&eacute;-accentu&eacute;.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Pre-Emphasis (TX)</span>
          <select id="svx_txe" class="form-select" aria-describedby="svx_txe_help">
            <option value="0"' . (($preEmphasisValue == 0) ? ' selected' : '') . '>Non</option>
            <option value="1"' . (($preEmphasisValue == 1) ? ' selected' : '') . '>Oui</option>
          </select>
        </div>
        <div id="svx_txe_help" class="form-text mb-2">
          Correction audio appliqu&eacute;e &agrave; l&rsquo;&eacute;mission. &Agrave; activer uniquement si votre interface en a besoin.
        </div>';
    }
    $svxForm .= '<div class="input-group input-group-sm mb-1">
            <label class="input-group-text" for="svx_mag" style="width: 8rem;">Gain général (TX)</label>
            <select id="svx_mag" class="form-select" aria-describedby="svx_mag_help">' . PHP_EOL;
    for ($gain = 6; $gain >= -6; $gain -= .25) {
        $svxForm .= '<option value="' . $gain . '"' . ($gain == $masterGainValue ? ' selected' : '') . '>' . (($gain > 0) ? '+' . $gain : $gain) . ' dB</option>' . PHP_EOL;
    }
    $svxForm .= '</select>
        </div>
        <div id="svx_mag_help" class="form-text mb-2">
                    Gain appliqu&eacute; &agrave; l&rsquo;audio &eacute;mis (de -6 &agrave; +6 dB) pour r&eacute;gler le niveau de modulation. Valeur par d&eacute;faut : <strong>0 dB</strong>.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Compresseur audio</span>
          <select id="svx_lim" class="form-select" aria-describedby="svx_lim_help">
            <option value="-6"' . (($limiterValue != 0) ? ' selected' : '') . '>Normal</option>
            <option value="0"' . (($limiterValue == 0) ? ' selected' : '') . '>Enhanced (defaut)</option>
          </select>
        </div>
        <div id="svx_lim_help" class="form-text mb-2">
          Limite la dynamique de l&rsquo;audio &eacute;mis pour &eacute;viter la surmodulation. <strong>Enhanced</strong> est la valeur par d&eacute;faut.
        </div>
        <div class="input-group input-group-sm mb-1">
          <label class="input-group-text" for="svx_cbr" style="width: 8rem;">Codec Bitrate</label>
          <select id="svx_cbr" class="form-select" aria-describedby="svx_cbr_help">' . PHP_EOL;
    if (isset($varCodecBitRate[2])) {
        /* Generate codec bitrates */
        for ($cbr = 8000; $cbr <= 32000; $cbr += 2000) {
            $sel       = ($cbr == $varCodecBitRate[2]) ? ' selected' : null;
            $cbrSuffix = ($cbr == 20000) ? '(par défaut)' : null;
            $svxForm .= '<option value="' . $cbr . '"' . $sel . '>' . $cbr / 1000 . ' kb/s ' . $cbrSuffix . '</option>' . PHP_EOL;
        }
    } else {
        $svxForm .= '<option value="" disabled selected>Unavailable</option>' . PHP_EOL;
    }
    $svxForm .= '
          </select>
        </div>
        <div id="svx_cbr_help" class="form-text mb-2">
          D&eacute;bit du codec audio utilis&eacute; avec le reflector (20 kb/s par d&eacute;faut). Plus il est &eacute;lev&eacute;, meilleure est la qualit&eacute;, mais plus la bande passante consomm&eacute;e est importante.
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Démarrage ventilo</span>
          <input id="svx_fan" type="text" class="form-control" placeholder="180" aria-label="Fan Start after" aria-describedby="svx_fan_help" ' . $fanStartValue . '>
        </div>
        <div id="svx_fan_help" class="form-text mb-2">
          Seuil de d&eacute;marrage du ventilateur (si votre bo&icirc;tier en poss&egrave;de un). Conservez <strong>0</strong> la valeur par d&eacute;faut en cas de doute.
        </div>
        <input type="hidden" id="autoConnect" name="autoConnect" value="' . $config['cfgAutoConnect'] . '" />';
    $svxForm .= '</div>';
    $svxForm .= '
        <div class="d-flex justify-content-center mt-4">
            <button id="savesvxcfg" type="submit" class="btn btn-danger btn-lg m-2">Sauvegarder</button>
            <button id="restore" type="submit" class="btn btn-info btn-lg m-2">Restore defaults</button>
            </div>' . PHP_EOL;
    $svxForm .= '</div>';
    $svxForm .= '<script>
    (function () {
        try {
            if (localStorage.getItem("svxMode") === "expert") {
                var w = document.getElementById("svx_wrap"), c = document.getElementById("svx_mode");
                if (w && c) { w.classList.add("svx-expert"); c.checked = false; }
            }
        } catch (e) {}
    })();
    </script>' . PHP_EOL;
    return $svxForm;
}

/* EchoLink form */
function echoLinkForm()
{
    global $cfgELFile;
    $echoLinkData = file_get_contents($cfgELFile);
    preg_match('/CALLSIGN=(\S+)/', $echoLinkData, $elCallSign);
    preg_match('/PASSWORD=(\S+)/', $echoLinkData, $elPassword);
    preg_match('/SYSOPNAME=(.*)/', $echoLinkData, $elSysop);
    preg_match('/TIMEOUT=(\d+)/', $echoLinkData, $elTimeout);
    preg_match('/LOCATION=(.*)/', $echoLinkData, $elLocation);
    preg_match('/LINK_IDLE_TIMEOUT=(\d+)/', $echoLinkData, $elLinkIdleTimeout);
    // Proxy options
    preg_match('/(#?)PROXY_SERVER=(\S+)/', $echoLinkData, $elProxyServer);
    preg_match('/(#?)PROXY_PORT=(\d+)/', $echoLinkData, $elProxyPort);
    preg_match('/(#?)PROXY_PASSWORD=(\S+)/', $echoLinkData, $elProxyPassword);
    $echoLinkForm = '<div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Indicatif</span>
          <input id="svx_el_cal" type="text" class="form-control" placeholder="YO1XYZ" aria-label="Callsign" aria-describedby="inputGroup-sizing-sm" value=' . $elCallSign[1] . '>
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Password</span>
          <input id="svx_el_pwd" type="password" class="form-control" placeholder="s3cr3t" aria-label="Password" aria-describedby="inputGroup-sizing-sm" value=' . $elPassword[1] . '>
          <button id="show_hide_el" class="input-group-text" role="button"><i class="icon-visibility" aria-hidden="true"></i></button>
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Sysop</span>
          <input id="svx_el_sop" type="text" class="form-control" placeholder="John Doe" aria-label="Sysop Name" aria-describedby="inputGroup-sizing-sm" value="' . $elSysop[1] . '">
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Location</span>
          <input id="svx_el_loc" type="text" class="form-control" placeholder="..." aria-label="Callsign" aria-describedby="inputGroup-sizing-sm" value="' . htmlspecialchars($elLocation[1], ENT_QUOTES, 'UTF-8') . '">
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Timeout</span>
          <input id="svx_el_to" type="text" class="form-control" placeholder="60" aria-label="Timeout" aria-describedby="inputGroup-sizing-sm" value="' . $elTimeout[1] . '">
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Link Idle Timeout</span>
          <input id="svx_el_lit" type="text" class="form-control" placeholder="300" aria-label="Link Idle Timeout" aria-describedby="inputGroup-sizing-sm" value="' . $elLinkIdleTimeout[1] . '">
        </div>
         <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Proxy Server</span>
          <select id="svx_el_pxtype" class="form-select">
             <option value="" selected disabled>- please select-</option>
            <option value="0">Custom</option>
            <option value="1">Public</option>
          </select>
        </div>
        <div class="input-group input-group-sm mb-1" id="proxyInputContainer">
          <span class="input-group-text" style="width: 8rem;">Proxy Address</span>
          <input id="svx_el_pxsrv" type="text" class="form-control" placeholder="the.proxy.server" aria-label="Proxy Server" aria-describedby="inputGroup-sizing-sm" value="' . $elProxyServer[2] . '">
        </div>
        <div class="input-group input-group-sm mb-1">
          <span class="input-group-text" style="width: 8rem;">Proxy Port</span>
          <input id="svx_el_pxp" type="text" class="form-control" placeholder="8100" aria-label="Proxy Port" aria-describedby="inputGroup-sizing-sm" value="' . $elProxyPort[2] . '">
        </div>
        <div class="input-group input-group-sm mb-3">
          <span class="input-group-text" style="width: 8rem;">Proxy Password</span>
          <input id="svx_el_pxpw" type="text" class="form-control" placeholder="PUBLIC" aria-label="Proxy Password" aria-describedby="inputGroup-sizing-sm" value="' . $elProxyPassword[2] . '">
        </div>';
    return $echoLinkForm;
}

/* SA818 radio */
function sa818Form()
{
    $env = checkEnvironment();
    if ($env) {
        return $env;
    }

    global $cfgFile, $config;
    $historyFile = dirname(__FILE__) . '/../profiles/sa818pgm.log';
    // Last programmed details
    $lastPgmData = array(
        "date"      => null,
        "frequency" => null,
        "deviation" => null,
        "ctcssRx"   => null,
        "ctcssTx"   => null,
        "squelch"   => null,
        "volume"    => null,
        "filter"    => null,
    );
    if (is_file($historyFile)) {
        $lastPgmData = json_decode(file_get_contents($historyFile), true);
    }
    $ctcssVars = [
        "0"  => "Aucune", "1"   => "67.0", "2"   => "71.9", "3"   => "74.4", "4"  => "77.0", "5" => "79.7",
        "6"  => "82.5", "7"   => "85.4", "8"   => "88.5", "9"   => "91.5", "10" => "94.8",
        "11" => "97.4", "12"  => "100.0", "13" => "103.5", "14" => "107.2",
        "15" => "110.9", "16" => "114.8", "17" => "118.8", "18" => "123",
        "19" => "127.3", "20" => "131.8", "21" => "136.5", "22" => "141.3",
        "23" => "146.2", "24" => "151.4", "25" => "156.7", "26" => "162.2",
        "27" => "167.9", "28" => "173.8", "29" => "179.9", "30" => "186.2",
        "31" => "192.8", "32" => "203.5", "33" => "210.7", "34" => "218.1",
        "35" => "225.7", "36" => "233.6", "37" => "241.8", "38" => "250.3",
    ];
    $filterOptions = [
        ''      => 'Aucun changement',
        '0,0,0' => 'Désactiver tout (par défaut)',
        '1,0,0' => 'Activer pré/désaccentuation',
        '0,1,0' => 'Activer passe-haut',
        '0,0,1' => 'Activer passe-bas',
        '0,1,1' => 'Activer passe-bas et passe-haut',
        '1,1,0' => 'Activer pré/désaccentuation et passe-haut',
        '1,0,1' => 'Activer pré/désaccentuation et passe-bas',
        '1,1,1' => 'Tout activer',
    ];
    /* --- Saisie directe des fréquences RX / TX + clavier (le <select id="sa_grp"> reste intact) --- */
    /* Tous les handlers sont inline : ils ne dépendent pas de l'exécution d'un <script> */
    /* ===== BANDES (MHz) : interrupteur UHF / VHF dans la page =====
     * SA818-U / SA868-U = UHF | SA818-V / SA868-V = VHF
     * Les limites sont à garder identiques dans ajax/trx.php */
    $saLim = ['uhf' => [400, 470], 'vhf' => [134, 174]];
    $saEx  = ['uhf' => ['438.6500', '431.0500'], 'vhf' => ['145.7500', '145.1500']];
    $saBandSel = 'uhf';
    if (is_array($lastPgmData) && !empty($lastPgmData['band']) && isset($saLim[$lastPgmData['band']])) {
        $saBandSel = $lastPgmData['band'];
    } elseif (is_array($lastPgmData) && !empty($lastPgmData['frequency'])
        && $lastPgmData['frequency'] >= $saLim['vhf'][0] && $lastPgmData['frequency'] <= $saLim['vhf'][1]) {
        $saBandSel = 'vhf';
    }
    /* Condition JS "la valeur $v est dans la bande choisie par l'interrupteur" */
    $saBandJs = function ($v) use ($saLim) {
        return "(document.getElementById('sa_band_v').checked?("
            . $v . ">=" . $saLim['vhf'][0] . "&&" . $v . "<=" . $saLim['vhf'][1] . "):("
            . $v . ">=" . $saLim['uhf'][0] . "&&" . $v . "<=" . $saLim['uhf'][1] . "))";
    };
    $saBandTxt = $saLim[$saBandSel][0] . '-' . $saLim[$saBandSel][1] . ' MHz';
    $saBandChange = htmlspecialchars("var v=document.getElementById('sa_band_v').checked;"
        . "document.getElementById('sa_band_txt').textContent=v?'" . $saLim['vhf'][0] . "-" . $saLim['vhf'][1] . " MHz':'" . $saLim['uhf'][0] . "-" . $saLim['uhf'][1] . " MHz';"
        . "document.getElementById('sa_ex_rx').textContent=v?'" . $saEx['vhf'][0] . "':'" . $saEx['uhf'][0] . "';"
        . "document.getElementById('sa_ex_tx').textContent=v?'" . $saEx['vhf'][1] . "':'" . $saEx['uhf'][1] . "';"
        . "var a=document.getElementById('sa_freq_in'),b=document.getElementById('sa_freq_tx');"
        . "a.placeholder='ex : '+(v?'" . $saEx['vhf'][0] . "':'" . $saEx['uhf'][0] . "');b.placeholder='ex : '+(v?'" . $saEx['vhf'][1] . "':'" . $saEx['uhf'][1] . "');"
        . "var lo=v?" . $saLim['vhf'][0] . ":" . $saLim['uhf'][0] . ",hi=v?" . $saLim['vhf'][1] . ":" . $saLim['uhf'][1] . ";"
        . "[a,b].forEach(function(x){var n=parseFloat(x.value.replace(',','.'));"
        . "if(x.value!==''&&(isNaN(n)||n<lo||n>hi)){x.classList.add('is-invalid');}else{x.classList.remove('is-invalid');}});", ENT_QUOTES);
    $saFmt = "if(i.value===''){i.classList.remove('is-invalid');return;}"
        . "var v=parseFloat(i.value.replace(',','.'));"
        . "if(isNaN(v)||!" . $saBandJs('v') . "){i.classList.add('is-invalid');return;}"
        . "i.classList.remove('is-invalid');var t=(Math.round(Math.round(v*1e6)/100)/10000).toFixed(4);i.value=t;";
    $saToSel = "var s=document.getElementById('sa_grp');var o=null;"
        . "for(var n=0;n<s.options.length;n++){if(s.options[n].value===t){o=s.options[n];break;}}"
        . "if(!o){o=document.createElement('option');o.value=t;o.text=t.replace('.',',')+' MHz';s.add(o);}"
        . "s.value=t;if(window.jQuery){jQuery(s).trigger('change');}";
    $saRxChange = htmlspecialchars("var i=this;" . $saFmt . $saToSel, ENT_QUOTES);
    $saTxChange = htmlspecialchars("var i=this;" . $saFmt, ENT_QUOTES);
    /* Petit bip (Web Audio) : touches du clavier à l'écran + frappes numériques au clavier physique */
    $saBeep = function ($hz) {
        return "try{var A=window.AudioContext||window.webkitAudioContext;window._sac=window._sac||new A();var c=window._sac;"
            . "if(c.state==='suspended'){c.resume();}var o=c.createOscillator(),g=c.createGain();o.type='sine';o.frequency.value=" . $hz . ";"
            . "g.gain.value=0.06;o.connect(g);g.connect(c.destination);o.start();o.stop(c.currentTime+0.06);}catch(e){}";
    };
    /* Pas (step) : ajoute/retire le pas choisi (en kHz) à la fréquence du champ actif, bornes VHF/UHF respectées */
    $saStepCode = "if(i.disabled){return;}var v=parseFloat(i.value.replace(',','.'));if(isNaN(v)){return;}"
        . "var dh=parseInt(i.getAttribute('data-hz'));var b=Math.round(v*1e6);if(!isNaN(dh)&&Math.round(dh/100)*100===b){b=dh;}"
        . "var hz=b+d*Math.round(parseFloat(document.getElementById('sa_step').value)*1000);"
        . "var m=hz/1e6;if(!" . $saBandJs('m') . "){i.classList.add('is-invalid');return;}"
        . "i.classList.remove('is-invalid');var t=(Math.round(hz/100)/10000).toFixed(4);i.value=t;i.setAttribute('data-hz',hz);"
        . "if(i.id==='sa_freq_in'){" . $saToSel . "}";
    $saKbBeep = htmlspecialchars("if(event.key==='ArrowUp'||event.key==='ArrowDown'){event.preventDefault();var d=(event.key==='ArrowUp')?1:-1;var i=this;"
        . $saBeep(1100) . $saStepCode . "return;}if(/^[0-9.,]$/.test(event.key)){" . $saBeep(880) . "}", ENT_QUOTES);
    $saStepBtn = function ($dir, $label) use ($saBeep, $saStepCode) {
        $js = $saBeep(1100) . "var d=" . $dir . ";var i=document.getElementById(document.getElementById('sa_keypad').getAttribute('data-target'));" . $saStepCode;
        return '<button type="button" class="btn btn-outline-primary" onclick="' . htmlspecialchars($js, ENT_QUOTES) . '">' . $label . '</button>';
    };
    /* Décalage relais : TX = RX + décalage (MHz) */
    $saOffBtn = function ($off, $label) use ($saBeep, $saBandJs) {
        $js = $saBeep(1100) . "var r=parseFloat(document.getElementById('sa_freq_in').value.replace(',','.'));var t=document.getElementById('sa_freq_tx');"
            . "if(isNaN(r)){document.getElementById('sa_freq_in').classList.add('is-invalid');return;}"
            . "var hz=Math.round(r*1e6)+Math.round(" . $off . "*1e6);var m=hz/1e6;"
            . "if(!" . $saBandJs('m') . "){t.classList.add('is-invalid');return;}"
            . "document.getElementById('sa_same').checked=false;t.disabled=false;t.classList.remove('is-invalid');"
            . "t.value=(Math.round(hz/100)/10000).toFixed(4);"
            . "document.getElementById('sa_keypad').setAttribute('data-target','sa_freq_tx');document.getElementById('sa_target').textContent='Clavier : TX';";
        return '<button type="button" class="btn btn-outline-secondary" onclick="' . htmlspecialchars($js, ENT_QUOTES) . '">' . $label . '</button>';
    };
    $saSteps = ['5' => '5 kHz', '6.25' => '6,25 kHz', '10' => '10 kHz', '12.5' => '12,5 kHz', '20' => '20 kHz', '25' => '25 kHz', '50' => '50 kHz', '100' => '100 kHz', '1000' => '1 MHz'];
    $saStepOpts = '';
    foreach ($saSteps as $kHz => $lbl) {
        $saStepOpts .= '<option value="' . $kHz . '"' . (($kHz === '12.5') ? ' selected' : '') . '>' . $lbl . '</option>';
    }
    $saFocus = function ($id, $label) {
        return htmlspecialchars("document.getElementById('sa_keypad').setAttribute('data-target','" . $id . "');"
            . "document.getElementById('sa_target').textContent='Clavier : " . $label . "';", ENT_QUOTES);
    };
    $saSame = htmlspecialchars("var t=document.getElementById('sa_freq_tx');t.disabled=this.checked;"
        . "if(this.checked){t.value='';t.classList.remove('is-invalid');}"
        . "else{if(t.value===''){t.value=document.getElementById('sa_freq_in').value;}t.focus();}", ENT_QUOTES);
    $saKey = function ($k, $label, $cls, $col = 4) use ($saFmt, $saToSel, $saBeep) {
        $js = $saBeep(($k === 'ok') ? 1320 : (($k === 'back' || $k === 'clear') ? 660 : 880)) . "var i=document.getElementById(document.getElementById('sa_keypad').getAttribute('data-target'));"
            . "if(i.disabled){return;}i.classList.remove('is-invalid');";
        if ($k === 'back') {
            $js .= "i.value=i.value.slice(0,-1);";
        } elseif ($k === 'clear') {
            $js .= "i.value='';";
        } elseif ($k === 'ok') {
            $js .= $saFmt . "if(i.id==='sa_freq_in'){" . $saToSel . "}";
        } elseif ($k === '.') {
            $js .= "if(i.value!==''&&i.value.indexOf('.')<0){i.value+='.';}";
        } else {
            $js .= "if(i.value.length<9){i.value+='" . $k . "';}";
        }
        return '<div class="col-' . $col . '"><button type="button" class="btn ' . $cls . ' btn-lg w-100" onclick="'
            . htmlspecialchars($js, ENT_QUOTES) . '">' . $label . '</button></div>';
    };
    $sec = 'btn-outline-secondary';
    $lastFreq = (is_array($lastPgmData) && isset($lastPgmData['frequency'])) ? htmlspecialchars($lastPgmData['frequency'], ENT_QUOTES) : '';
    $lastTx   = (is_array($lastPgmData) && !empty($lastPgmData['frequencyTx']) && $lastPgmData['frequencyTx'] != $lastPgmData['frequency'])
        ? htmlspecialchars($lastPgmData['frequencyTx'], ENT_QUOTES) : '';
    $saHelper = '<div class="mb-3" id="sa_helper">'
        . '<div class="alert alert-warning small py-1 mb-2"><b>Important :</b> il faut savoir si ton module SA818 / SA868 est un <b>UHF</b> (référence <b>-U</b>, ' . $saLim['uhf'][0] . '-' . $saLim['uhf'][1] . ' MHz) ou un <b>VHF</b> (référence <b>-V</b>, ' . $saLim['vhf'][0] . '-' . $saLim['vhf'][1] . ' MHz). '
        . 'La référence est inscrite sur le module. Choisis la bonne bande, sinon la programmation sera refusée ou le module ne fonctionnera pas.</div>'
        . '<div class="d-flex justify-content-center mb-1"><div class="btn-group btn-group-sm" role="group" style="width:5cm" aria-label="Bande du module">'
        . '<input type="radio" class="btn-check" name="sa_band" id="sa_band_u" value="uhf" autocomplete="off"' . (($saBandSel === 'uhf') ? ' checked' : '') . ' onchange="' . $saBandChange . '">'
        . '<label class="btn btn-outline-primary" style="flex:1 1 0" for="sa_band_u">UHF</label>'
        . '<input type="radio" class="btn-check" name="sa_band" id="sa_band_v" value="vhf" autocomplete="off"' . (($saBandSel === 'vhf') ? ' checked' : '') . ' onchange="' . $saBandChange . '">'
        . '<label class="btn btn-outline-primary" style="flex:1 1 0" for="sa_band_v">VHF</label></div></div>'
        . '<div class="small text-muted text-center mb-2">Bande autorisée : <b id="sa_band_txt">' . $saBandTxt . '</b></div>'
        . '<div class="input-group mb-2"><span class="input-group-text" style="width: 4.5rem;">RX</span>'
        . '<input id="sa_freq_in" type="text" inputmode="decimal" autocomplete="off" class="form-control form-control-lg text-center fw-bold" placeholder="ex : ' . $saEx[$saBandSel][0] . '" value="' . $lastFreq . '" onfocus="' . $saFocus('sa_freq_in', 'RX') . '" onkeydown="' . $saKbBeep . '" onchange="' . $saRxChange . '">'
        . '<span class="input-group-text">MHz</span>'
        . '<div class="invalid-feedback">Fréquence hors de la bande choisie (UHF / VHF)</div></div>'
        . '<div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="sa_same"' . (($lastTx === '') ? ' checked' : '') . ' onchange="' . $saSame . '">'
        . '<label class="form-check-label" for="sa_same">TX identique à RX</label></div>'
        . '<div class="input-group mb-2"><span class="input-group-text" style="width: 4.5rem;">TX</span>'
        . '<input id="sa_freq_tx" type="text" inputmode="decimal" autocomplete="off" class="form-control form-control-lg text-center fw-bold" placeholder="ex : ' . $saEx[$saBandSel][1] . '" value="' . $lastTx . '"' . (($lastTx === '') ? ' disabled' : '') . ' onfocus="' . $saFocus('sa_freq_tx', 'TX') . '" onkeydown="' . $saKbBeep . '" onchange="' . $saTxChange . '">'
        . '<span class="input-group-text">MHz</span>'
        . '<div class="invalid-feedback">Fréquence hors de la bande choisie (UHF / VHF)</div></div>'
        . '<div id="sa_warn"></div>'
        . '<div class="alert alert-info small py-1 mb-2"><b>Exemple (relais)</b> : RX <b id="sa_ex_rx">' . $saEx[$saBandSel][0] . '</b> (ce que le module reçoit) / TX <b id="sa_ex_tx">' . $saEx[$saBandSel][1] . '</b> (ce qu\'il émet). '
        . 'Pour une simple fréquence (simplex), laisse « TX identique à RX » coché.</div>'
        . '<div class="input-group input-group-sm mb-2"><span class="input-group-text">Pas</span>'
        . '<select id="sa_step" class="form-select">' . $saStepOpts . '</select>'
        . $saStepBtn(-1, '&#9660; &minus;') . $saStepBtn(1, '&#9650; +') . '</div>'
        . '<div class="small text-muted mb-1">TX = RX + décalage relais (MHz) :</div>'
        . '<div class="btn-group btn-group-sm w-100 mb-2" role="group">'
        . $saOffBtn(-7.6, '&minus;7,6') . $saOffBtn(-0.6, '&minus;0,6') . $saOffBtn(0.6, '+0,6') . $saOffBtn(7.6, '+7,6') . '</div>'
        . '<div class="alert alert-warning small py-1 mb-2">Le pas s\'applique au champ actif (RX ou TX) avec ▼ ▲, ou avec les flèches &uarr; &darr; du clavier physique. '
        . 'Le SA818 est annoncé pour des canaux de 12,5 et 25 kHz : les autres pas (5, 6,25, 10, 20) sont acceptés ici mais le module peut arrondir au canal le plus proche.</div>'
        . '<div id="sa_target" class="small text-muted text-center mb-1">Clavier : RX</div>'
        . '<div id="sa_keypad" data-target="sa_freq_in" class="mx-auto" style="max-width: 18rem;">'
        . '<div class="row g-2 mb-2">' . $saKey('1', '1', $sec) . $saKey('2', '2', $sec) . $saKey('3', '3', $sec) . '</div>'
        . '<div class="row g-2 mb-2">' . $saKey('4', '4', $sec) . $saKey('5', '5', $sec) . $saKey('6', '6', $sec) . '</div>'
        . '<div class="row g-2 mb-2">' . $saKey('7', '7', $sec) . $saKey('8', '8', $sec) . $saKey('9', '9', $sec) . '</div>'
        . '<div class="row g-2 mb-2">' . $saKey('.', '.', $sec) . $saKey('0', '0', $sec) . $saKey('back', '&#9003;', 'btn-outline-warning') . '</div>'
        . '<div class="row g-2">' . $saKey('clear', 'Effacer', 'btn-outline-danger', 6) . $saKey('ok', 'OK', 'btn-success', 6) . '</div>'
        . '</div></div>';

$sa818Form = '<h4 class="mt-2 alert alert-danger fw-bold">Programmation du SA818 ou SA868</h4>
    <div class="card mb-2">
        <h4 class="card-header fs-5">Mémoires</h4>
        <div class="card-body">
            <div class="input-group input-group-sm mb-2">
                <select id="sa_mem" class="form-select" aria-label="Mémoires"><option value="">— Aucune mémoire —</option></select>
                <button id="sa_mem_load" type="button" class="btn btn-outline-primary">Charger</button>
                <button id="sa_mem_del" type="button" class="btn btn-outline-danger">Supprimer</button>
            </div>
            <div class="input-group input-group-sm">
                <input id="sa_mem_name" type="text" class="form-control" maxlength="40" autocomplete="off" placeholder="Nom (ex : Réseau RNFA)" aria-label="Nom de la mémoire">
                <button id="sa_mem_save" type="button" class="btn btn-outline-success">Enregistrer</button>
            </div>
			<div class="small text-muted mt-1">Cette étape n’est pas obligatoire. Vous pouvez passer directement à la programmation de la fréquence.</div>
            <div class="small text-muted mt-1">Enregistre la bande, RX, TX, mode, CTCSS et squelch. Les mémoires restent dans ce navigateur.</div>
        </div>
    </div>
    <div class="card mb-2">
        <h4 class="card-header fs-5">Fréquence</h4>
        <div class="card-body">
            ' . $saHelper . '
            <div class="form-floating mb-1" style="display:none">
                <select id="sa_grp" class="form-select" aria-label="Fréquence (MHz)">
                <option disabled' . (($lastFreq === '') ? ' selected' : '') . '>Sélectionnez une valeur</option>' . (($lastFreq !== '') ? '<option selected value="' . $lastFreq . '">' . $lastFreq . ' MHz</option>' : '') . '</select>
                <label for="sa_grp">Fréquence (MHz)</label>
            </div>
            <div class="alert alert-info small py-1 mb-2">
                <strong>Large (25 kHz)</strong> : Meilleure sensibilité RX pour répéteurs<br>
                <strong>Étroite (12,5 kHz)</strong> : Plus sélectif (zones urbaines)
            </div>
            '; $sa818Form .= '<div class="form-floating mb-1">
    <select id="sa_dev" class="form-select" aria-label="Mode FM (kHz)">
        <option selected disabled>Sélectionnez une valeur</option>
        <option ' . ((isset($lastPgmData['deviation']) && $lastPgmData['deviation'] == 0) ? 'selected' : null) . ' value="0">Étroite (12,5 kHz)</option>
        <option ' . (($lastPgmData['deviation'] == 1) ? 'selected' : null) . ' value="1">Large (25 kHz)</option>
    </select>
    <label for="sa_dev">Mode FM</label>
</div>
<div class="alert alert-info small py-1 mb-2">
    <strong>Pour CTCSS RX</strong> : Préférez 67-85.4 Hz (meilleure qualité audio)
</div>	
<div class="form-floating mb-1">
    <select id="sa_tpl_rx" class="form-select" aria-label="RX CTCSS (Hz)">
        <option selected disabled>Sélectionnez une valeur</option>';
				
    /* Build RX CTCSS selects */
    foreach ($ctcssVars as $key => $val) {
        $selected = ($lastPgmData['ctcssRx'] == sprintf("%04d", $key)) ? 'selected' : null;
        $sa818Form .= '<option value="' . sprintf("%04d", $key) . '"' . $selected . '>' . $val . '</option>' . PHP_EOL;
    }
    $sa818Form .= '</select>
            <label for="sa_tpl_tx">RX CTCSS (Hz)</label>
        </div>
        <div class="form-floating mb-1">
            <select id="sa_tpl_tx" class="form-select" aria-label="TX CTCSS (Hz)">
                <option selected disabled>Sélectionnez une valeur</option>';
    /* Build TX CTCSS selects */
    foreach ($ctcssVars as $key => $val) {
        $selected = ($lastPgmData['ctcssTx'] == sprintf("%04d", $key)) ? 'selected' : null;
        $sa818Form .= '<option value="' . sprintf("%04d", $key) . '"' . $selected . '>' . $val . '</option>' . PHP_EOL;
    }
    $sa818Form .= '</select>
            <label for="sa_tpl">TX CTCSS (Hz)</label>
        </div>
        <div class="form-floating mb-1">
            <select id="sa_sql" class="form-select" aria-label="Squelch">
                <option selected disabled>Sélectionnez une valeur</option>';
    /* Generate squelch values */
    for ($sq = 0; $sq <= 8; $sq += 1) {
        $selected = ($lastPgmData['squelch'] == $sq) ? ' selected' : '';
        $sa818Form .= '<option value="' . $sq . '"' . $selected . '>' . $sq . '</option>' . PHP_EOL;
    }
    $sa818Form .= '</select>
            <label for="sa_sql">Squelch</label>
        </div>
        </div>
        </div>
        <div class="card mb-2">
        <h4 class="card-header fs-5">Volume</h4>
        <div class="card-body">
        <div class="form-floating">
            <select id="sa_vol" class="form-select" aria-label="Volume">
                <option value="" selected>Aucun changement</option>';
    /* Generate volume values */
    for ($vol = 1; $vol <= 8; $vol += 1) {
        $sa818Form .= '<option ' . (isset($lastPgmData['volume']) && ($lastPgmData['volume'] == $vol) ? 'selected' : null) . ' value="' . $vol . '">' . $vol . '</option>' . PHP_EOL;
    }
    $sa818Form .= '</select>
            <label for="sa_vol">Volume</label>
        </div>
        </div>
        </div>
        <div class="card mb-2">
        <h4 class="card-header fs-5">Filtre</h4>
        <div class="card-body">
        <div class="form-floating">
        <select id="sa_flt" class="form-select" aria-label="Filter">' . PHP_EOL;
    foreach ($filterOptions as $value => $label) {
        $sa818Form .= '<option value="' . $value . '"' . ((isset($lastPgmData["filter"]) && ($lastPgmData["filter"] == $value)) ? " selected" : "") . '>' . $label . '</option>' . PHP_EOL;
    }
    $sa818Form .= '</select>
            <label for="sa_flt">Filtre</label>
        </div>
        </div>
        </div>';
    $sa818Form .= '<div class="col alert alert-info mt-3 p-1 mx-auto text-center" role="alert">Remarque : Utilisation <b>ttyS' . $config['cfgTty'] . '</b> et <b>GPIO' . $config['cfgPttPin'] . '</b> pour le PTT. Vous pouvez les modifier dans la page de configuration.</div>' . PHP_EOL;
    $sa818Form .= '<div class="d-flex justify-content-center my-3">
            <button id="programm" type="button" class="btn btn-danger btn-lg">Sauvegarder</button>
        </div>' . PHP_EOL;
    $sa818Form .= '<div class="d-flex justify-content-center"><small class="d-inline-flex px-1 py-1 text-muted border rounded-3">';
    $sa818Form .= 'Dernière programmation : ' . ((isset($lastPgmData['date'])) ? date('d-M-Y H:i:s', $lastPgmData['date']) : 'Unknown');
    $sa818Form .= '</small></div>';
    return $sa818Form;
}

/* APRS */
function aprsForm($ajax = false)
{
    $cfgFiles = array(
        '/opt/rolink/conf/rolink.conf' => 'HotLink',
        '/etc/direwolf.conf'           => 'DireWolf',
    );
    foreach ($cfgFiles as $path => $name) {
        if (!is_file($path)) {
            return '<div class="alert alert-danger text-center" role="alert">' . $name . ' n’est pas installé !</div>';
        }

    }
    if ($ajax) {
        include_once __DIR__ . '/functions.php';
    }

    $callsign = $aprsfiLink = $comment = $server = $symbol = '';
    $report   = 0;
    if (preg_match('/IGLOGIN (\S+)/', file_get_contents('/etc/direwolf.conf'), $matches)) {
        $callsign   = $matches[1];
        $aprsfiLink = (empty($callsign) && $callsign == 'N0CALL-15') ? null : '<span data-bs-toggle="tooltip" title="View ' . $callsign . ' on aprs.fi" class="input-group-text">
            <a class="mx-2" href="cbaprs.at/#!call=' . $callsign . '" target="_blank"><i class="icon-exit_to_app"></i></a>
        </span>';
    }
    $aprsForm = '<h4 class="mt-2 alert alert-primary fw-bold">APRS</h4>';
    $data     = json_decode(gpsd(), true);
    if ($data['class'] == 'ERROR') {
        $aprsForm .= '<div class="alert alert-danger text-center" role="alert">' . $data['message'] . '</div>';
        return $aprsForm;
    }
    ;

    $svcDirewolf = trim(shell_exec("systemctl is-active direwolf"));
    $svcGPSD     = trim(shell_exec("systemctl is-active gpsd"));

    $aprsForm .= '<div class="accordion mb-3" id="gpsdata">
   <div class="accordion-item">
      <h3 class="accordion-header" id="heading">
         <button class="bg-' . (($svcDirewolf == 'active' && $svcGPSD == 'active') ? 'success' : 'danger') . ' text-white accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#position" aria-expanded="true" aria-controls="position">Statut</button>
      </h3>
      <div id="position" class="accordion-collapse collapse show" aria-labelledby="heading" data-bs-parent="#gpsdata">
    <div id="dynamicData" class="accordion-body">';

    $dynamicData = '<div class="input-group input-group-sm mb-1">
            <span class="input-group-text" style="width: 6.5rem;">Direwolf</span>
            <input type="text" class="form-control ' . (($svcDirewolf == 'active') ? 'text-success' : 'text-danger') . '" value="' . $svcDirewolf . '" readonly>
            ' . (($svcDirewolf == 'active') ? $aprsfiLink : null) . '
        </div>
    <div class="input-group input-group-sm mb-1">
            <span class="input-group-text" style="width: 6.5rem;">GPSD</span>
            <input type="text" class="form-control ' . (($svcGPSD == 'active') ? 'text-success' : 'text-danger') . '" value="' . $svcGPSD . '" readonly>
    </div>';

    if ($svcGPSD == 'active' && isset($data['tpv'][0])) {
        $fixDescriptions = [0 => "unknown", 1 => "no fix", 2 => "2D", 3 => "3D"];
        $gpsData         = $data['tpv'][0];
        if ($gpsData['mode'] === 0) {
            return '<meta http-equiv="refresh" content="3"><div class="alert alert-warning text-center" role="alert">Status unknown. Reloading...</div>';
        }

        $fixMode     = $fixDescriptions[$gpsData['mode']];
        $coordinates = number_format($gpsData['lat'], 5) . ', ' . number_format($gpsData['lon'], 5);
        $altitude    = (($gpsData['mode'] == 3) ? round($gpsData['alt']) . ' m' : 'N/A');
        $speed       = (($gpsData['mode'] == 3) ? round($gpsData['speed'] * 3.6) . ' km/h' : 'N/A');

        // Convert reported time to selected timezone (Config page)
        $utcTime     = new DateTime($gpsData['time'], new DateTimeZone("UTC"));
        $timezone    = trim(file_get_contents('/etc/timezone'));
        $eetTimeZone = new DateTimeZone($timezone);
        $utcTime->setTimezone($eetTimeZone);
        $time = $utcTime->format("H:i:s d/m/Y");

        // Maidenhead Locator
        $longitude  = $gpsData['lon'] + 180;
        $latitude   = $gpsData['lat'] + 90;
        $letterA    = ord('A');
        $numberZero = ord('0');
        $locator    = chr($letterA + intval($longitude / 20));
        $locator .= chr($letterA + intval($latitude / 10));
        $locator .= chr($numberZero + intval(($longitude % 20) / 2));
        $locator .= chr($numberZero + intval($latitude % 10));
        $locator .= chr($letterA + intval(($longitude - intval($longitude / 2) * 2) / (2 / 24)));
        $locator .= chr($letterA + intval(($latitude - intval($latitude / 1) * 1) / (1 / 24)));

        $dynamicData .= '<div class="input-group input-group-sm mb-1">
            <span class="input-group-text" style="width: 6.5rem;">Fix mode</span>
            <input type="text" class="form-control" value="' . $fixMode . '" readonly>
        </div>';
        $dynamicData .= ($gpsData['mode'] < 2) ? null : '<div class="input-group input-group-sm mb-1">
            <div class="input-group-prepend input-group-sm">
                <span class="input-group-text" style="width: 6.5rem;">Lat / Lon</span>
            </div>
            <input type="text" class="form-control" value="' . $coordinates . '" readonly>
        </div>
        <div class="input-group input-group-sm mb-1">
            <div class="input-group-prepend input-group-sm">
                <span class="input-group-text" style="width: 6.5rem;">Grid Square</span>
            </div>
            <input type="text" class="form-control" value="' . $locator . '" readonly>
        </div>
        <div class="input-group input-group-sm mb-1">
            <span class="input-group-text" style="width: 6.5rem;">Altitude</span>
            <input type="text" class="form-control" value="' . $altitude . '" readonly>
        </div>
        <div class="input-group input-group-sm mb-1">
            <span class="input-group-text" style="width: 6.5rem;">Speed</span>
            <input type="text" class="form-control" value="' . $speed . '" readonly>
        </div>';
        $dynamicData .= '<div class="input-group input-group-sm mb-1">
            <span class="input-group-text" style="width: 6.5rem;">Time</span>
            <input type="text" class="form-control" value="' . $time . '" readonly>
        </div>';
        $dynamicData .= ($gpsData['mode'] < 2) ? null : '<div class="col-auto fill">
            <div class="map" id="map"></div>
        </div>
        <script>
            var LonLat = ol.proj.fromLonLat([' . $gpsData['lon'] . ',' . $gpsData['lat'] . '])
            var stroke = new ol.style.Stroke({color: "red", width: 2});
            var feature = new ol.Feature(new ol.geom.Point(LonLat))
            var x = new ol.style.Style({
                image: new ol.style.Icon({
                anchor: [0.5, 1],
                crossOrigin: "anonymous",
                src: "assets/img/pin.png",
                })
            })
            feature.setStyle(x)
            var source = new ol.source.Vector({
                features: [feature]
            });
            var vectorLayer = new ol.layer.Vector({
              source: source
            });
            var map = new ol.Map({
              target: "map",
              layers: [
                new ol.layer.Tile({
                  source: new ol.source.OSM()
                }),
                vectorLayer
              ],
              view: new ol.View({
                center: LonLat,
                zoom: 10
              })
            });
        </script>' . PHP_EOL;
    }
    /* Return updates only */
    if ($ajax) {
        return $dynamicData;
    }

    /* Read config*/
    $aprsConfig = file('/etc/direwolf.conf', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($aprsConfig as $line) {
        if (preg_match('/IGSERVER (\S+)/', $line, $matches)) {
            $server = $matches[1];
        } elseif (preg_match('/TBEACON.*symbol="([^"]+)".*comment="([^"]+)"(?:.*commentcmd="([^"]*)")?/', $line, $matches)) {
            $symbol  = $matches[1];
            $comment = $matches[2];
            $temp    = (isset($matches[3])) ? (preg_match('/tempc/', $matches[3]) ? 2 : 1) : 0;
        } elseif (preg_match('/KISSCOPY (\S+)/', $line, $matches)) {
            $report = $matches[1];
        }
    }
    $aprsForm .= $dynamicData;
    $aprsForm .= '</div>
      </div>
 </div>
 </div>
<div class="alert alert-warning" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    <strong>Important :</strong> Pour utiliser le système APRS, il faut <strong>absolument un dongle GPS connecté</strong>.
</div>
<div class="card mb-2">
    <h4 class="card-header fs-5">Configuration</h4>
    <div class="card-body">
        <div class="input-group input-group-sm mb-1">
            <span data-bs-toggle="tooltip" title="Gére le service Direwolf, qui s’occupe de l’envoi des données GPS vers APRS-IS." class="input-group-text" style="width: 8rem;">Direwolf</span>
            <select id="aprs_service" class="form-select">
                <option value="0"' . (($svcDirewolf == 'inactive') ? ' selected' : null) . '>Désactivé</option>
                <option value="1"' . (($svcDirewolf == 'active') ? ' selected' : null) . '>Activé</option>
            </select>
        </div>
        <div class="input-group input-group-sm mb-1">
            <span data-bs-toggle="tooltip" title="Utilisez un indicatif valide avec un suffixe approprié. Le mot de passe sera généré automatiquement." class="input-group-text" style="width: 8rem;">Indicatif</span>
            <input id="aprs_callsign" type="text" class="form-control" placeholder="FRXXX-15" aria-label="Callsign" aria-describedby="inputGroup-sizing-sm" value="' . $callsign . '">
        </div>
        <div class="input-group input-group-sm mb-1">
            <span data-bs-toggle="tooltip" title="Commentaire ou son statut." class="input-group-text" style="width: 8rem;">Comment</span>
            <input id="aprs_comment" type="text" class="form-control" placeholder="Node RNFA" aria-label="Comment" aria-describedby="inputGroup-sizing-sm" value="' . $comment . '">
        </div>
        <div class="input-group input-group-sm mb-1">
            <span data-bs-toggle="tooltip" title="Choisissez si vous voulez inclure la lecture de la température du CPU à la fin de votre commentaire. Sélectionnez. <b>Yes (compensated)</b> ajoutera +38°C au résultat, ce qui est requis pour le SoC H2+ de Orange Pi Zero." class="input-group-text" style="width: 8rem;">Temp CPU</span>
            <select id="aprs_temp" class="form-select">
                <option value="0"' . (($temp == 0) ? ' selected' : null) . '>Non</option>
                <option value="1"' . (($temp == 1) ? ' selected' : null) . '>Oui</option>
                <option value="2"' . (($temp == 2) ? ' selected' : null) . '>Oui (compensated)</option>
            </select>
        </div>
        <div class="input-group input-group-sm mb-1">
            <span class="input-group-text" style="width: 8rem;">Symbole</span>
            <select id="aprs_symbol" class="form-select">';
        $symbols = array(
        '/['     => 'Person',
        '\b'     => 'Bike',
        '/<'     => 'Motorcycle',
        '/>'     => 'Car',
        '/k'     => 'Truck',
        '\k'     => 'SUV',
        '\j'     => 'Jeep',
		'/b'   => 'Boat',
		'/p'   => 'Plane',
        '/-'     => 'House',
    );
    foreach ($symbols as $sym => $name) {
        $selected = ($symbol == $sym) ? 'selected' : '';
        $aprsForm .= "<option value=\"$sym\" $selected>$name</option>" . PHP_EOL;
    }
    $aprsForm .= '</select>
        </div>
        <div class="input-group input-group-sm mb-1">
            <span class="input-group-text" style="width: 8rem;">Serveur</span>
            <select id="aprs_server" class="form-select">';
    $servers = array(
        'FranceAprs'       => 'franceaprs.zapto.org:10151',
		'CbAprs'       => 'cbaprs.at:27235',
		'Worldwide'       => 'rotate.aprs2.net',
        'Europe / Africa' => 'euro.aprs2.net',
        'North America'   => 'noam.aprs2.net',
        'South America'   => 'soam.aprs2.net',
        'Asia'            => 'asia.aprs2.net',
        'Oceania'         => 'aunz.aprs2.net',
    );
    foreach ($servers as $label => $value) {
        $selected = ($server == $value) ? 'selected' : '';
        $aprsForm .= "<option value=\"$value\" $selected>$label</option>" . PHP_EOL;
    }
    $aprsForm .= '</select>
        </div>
        <div class="input-group input-group-sm mb-1">
            <span data-bs-toggle="tooltip" title="Indiquez si vous souhaitez notifier le serveur (réflecteur) de votre utilisation du service GPS." class="input-group-text" style="width: 9rem;">Rapport de position</span>
            <select id="aprs_report" class="form-select">
                <option value="0"' . ((!$report) ? ' selected' : null) . '>Non</option>
                <option value="1"' . (($report) ? ' selected' : null) . '>Oui</option>
            </select>
        </div>
        <div class="d-flex justify-content-center mx-2">
            <button id="saveaprscfg" type="submit" class="btn btn-danger btn-lg m-2">Sauvegarder</button>
        </div>
    </div>
</div>';
    $aprsForm .= '<script>
    var auto_refresh = setInterval( function () {
        $("#dynamicData").load("includes/forms.php?gpsStatus");
    }, 30000);
    </script>' . PHP_EOL;
    return $aprsForm;
}

/* Logs */
function logsForm()
{
    $env = checkEnvironment();
    if ($env) {
        return $env;
    }

    $logData = '<h4 class="mt-2 alert alert-dark fw-bold">Logs</h4>';
    $logData .= '<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-12">
            <div class="card bg-light shadow border-0">
                <div class="card-header bg-white">
                    <img id="new_log_line" src="assets/img/new.svg" alt="received" style="display:none;">
                    <div id="log_selector">
                        <select id="log">
                            <option value="" disabled>-Fichier journal-</option>
							<option value="1" selected>Syslog</option>
                            <option value="2">RNFA</option>
							
                        </select>
                    </div>
                </div>
                <div class="card-body px-lg-3 py-lg-2 scrolog">
                    <div class="small" id="log_data" style="height:65vh;overflow:auto"></div>
                </div>
            </div>
        </div>
    </div>
</div>';
    return $logData;
}

/* Terminal */
function ttyForm()
{
    $env = checkEnvironment();
    if ($env) {
        return $env;
    }

    $ttydService = '/lib/systemd/system/ttyd.service';
    if (!is_file($ttydService)) {
        return '<div class="alert alert-danger text-center" role="alert">Le paquet ttyd n’est pas installé</div>';
    }

    $host     = parse_url($_SERVER['HTTP_HOST']);
    $host     = (empty($host['host']) ? $_SERVER['HTTP_HOST'] : $host['host']);
    $ttyFrame = '<h4 class="mt-2 alert alert-primary fw-bold">Terminal</h4>';
    
    // ✅ Ajout du style CSS pour l'animation clignotante (texte uniquement)
    $ttyFrame .= '<style>
        @keyframes blink-text-red-green {
            0%   { color: #dc3545; }
            50%  { color: #198754; }
            100% { color: #dc3545; }
        }
        .blink-text {
            animation: blink-text-red-green 1s infinite;
        }
    </style>';
    
    $ttyFrame .= '<div class="alert alert-secondary py-2 mb-2">';
    $ttyFrame .= 'Login: <strong class="blink-text">root</strong> | ';
    $ttyFrame .= 'Passwd: <strong class="blink-text">1234</strong> ';
    $ttyFrame .= '<span class="badge bg-warning text-dark ms-2" style="cursor: help;" ';
    $ttyFrame .= 'data-bs-toggle="tooltip" data-bs-placement="top" ';
    $ttyFrame .= 'title="Pour changer le mot de passe, exécutez :<br><code>passwd</code><br>dans le terminal ci-dessous">';
    $ttyFrame .= '⚠️ Changez le mot de passe !</span>';
    $ttyFrame .= '</div>';
    
    $ttyFrame .= '<div class="row">
        <div class="col-lg-12">
            <div class="card bg-light shadow border-0">
                <div class="card-body px-lg-3 py-lg-2">
                    <iframe style="height:65vh;overflow:auto" class="col-lg-12 col-md-12 col-sm-12 embed-responsive-item" src="//' . $host . ':8080"></iframe>
                </div>
            </div>
        </div>
    </div>';
    return $ttyFrame;
}

/* Node info */
function nodForm()
{
    $env = checkEnvironment();
    if ($env) return $env;

    $nodData = '<h4 class="mt-2 alert alert-dark fw-bold">Infos du node</h4>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-12">
                <iframe id="nodFrame" 
                        src="ajax/nod.php" 
                        style="width:100%; height:75vh; border:none; overflow:auto; background:#f8f9fa;"
                        frameborder="0"
                        onload="this.style.opacity=\'1\'"
                        onerror="this.contentDocument.body.innerHTML=\'<div class=\\"alert alert-danger p-4 text-center\\"><strong>Erreur ajax/nod.php</strong><br>Vérifiez les journaux du serveur</div>\'">
                </iframe>
            </div>
        </div>
    </div>';
    return $nodData;
}


/* Config */
function cfgForm()
{
    $env = checkEnvironment();
    if ($env) {
        return $env;
    }

    global $pinsArray, $config;
    $ttysArray = array(1, 2, 3);
    $version   = version();
    if ($version && $version['date'] >= 20230126) {
        $saDetect = sa8x8Detect();
    }

    $statusPageItems = array(
        'cfgHostname'   => 'Nom d’hôte',
        'cfgUptime'     => 'En ligne depuis',
        'cfgCpuStats'   => 'Statistiques CPU',
        'cfgNetworking' => 'Réseau',
        'cfgSsid'       => 'Info Wi-Fi',
        'cfgPublicIp'   => 'IP externe',
        'cfgSvxStatus'  => 'Statut SVXLink',
        'cfgRefNodes'   => 'Stations du réflecteur',
        'cfgCallsign'   => 'Indicatif',
        'cfgDTMF'       => 'Envoi DTMF',
        'cfgKernel'     => 'Version du noyau',
        'cfgDetectSa'   => 'Détection du SA818',
        'cfgFreeSpace'  => 'Espace libre',
        'cfgTempOffset' => 'Température du processeur',
        'cfgNetAlert'   => 'Mélodie si perte d’Internet',
    );

    // Get mixer's current values
    exec('/usr/bin/sudo /usr/bin/amixer get \'Line Out\' | grep -Po \'(?<=(\[)).*(?=\%\])\' | head -1', $mixerGetLineOut);
    exec('/usr/bin/sudo /usr/bin/amixer get \'DAC\' | grep -Po \'(?<=(\[)).*(?=\%\])\' | head -1', $mixerGetDAC);
    exec('/usr/bin/sudo /usr/bin/amixer get \'Mic1 Boost\' | grep -Po \'(?<=(\[)).*(?=\%\])\' | head -1', $mixerGetMic1Boost);
    exec('/usr/bin/sudo /usr/bin/amixer get \'ADC Gain\' | grep -Po \'(?<=(\[)).*(?=\%\])\' | head -1', $mixerGetADCGain);

    $configData = '<h4 class="mt-2 alert alert-warning fw-bold">Configuration</h4>
    <div class="card m-1">
        <h4 class="m-2">Série et GPIO</h4>
        <div class="form-floating m-2">
            <select id="cfgPttPin" class="form-select" aria-label="Pin GPIO (PTT)">' . PHP_EOL;
    foreach ($pinsArray as $pin) {
        $configData .= '<option value="' . $pin . '"' . ($pin == $config['cfgPttPin'] ? ' selected' : '') . '>' . $pin . '</option>' . PHP_EOL;
    }
    $configData .= '</select>
        <label for="cfgPttPin">Pin GPIO (PTT)</label>
        </div>' . PHP_EOL;
    $configData .= '<div class="form-floating m-2">
                <select id="cfgTty" class="form-select" aria-label="Port série (ttyS)">' . PHP_EOL;
    foreach ($ttysArray as $tty) {
        $ttyDetails = null;
        if ($saDetect != null && (int) $tty == (int) $saDetect['port']) {
            $ttyDetails = ' (détecté : ' . $saDetect['version'] . ')';
        }
        $configData .= '<option value="' . $tty . '"' . ($tty == $config['cfgTty'] ? ' selected' : '') . '>' . $tty . $ttyDetails . '</option>' . PHP_EOL;
    }
    $configData .= '</select>
        <label for="cfgTty">Port série (ttyS)</label>
    </div>
    <h4 class="m-2">Système</h4>
    <div class="form-floating m-2">
        <select id="timezone" class="form-select" aria-label="Time Zone">' . PHP_EOL;
    $tz    = file('./assets/timezones.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $curTz = hlCurrentTz();
    // fuseau actuel absent de la liste : on l'ajoute, sinon "Sauvegarder" le changerait en Africa/Abidjan
    if ($curTz !== '' && !in_array($curTz, $tz, true)) {
        array_unshift($tz, $curTz);
    }
    foreach ($tz as $timezone) {
        $configData .= '<option value="' . $timezone . '"' . ($timezone == $curTz ? ' selected' : '') . '>' . $timezone . '</option>' . PHP_EOL;
    }
    $configData .= '</select>
        <label for="timezone">Fuseau horaire</label>
    </div>
    <div class="form-floating m-2">
        <select id="cfgAutoConnect" name="cfgAutoConnect" class="form-select" aria-label="Auto connect">' . PHP_EOL;
    $configData .= '<option ' . (($config['cfgAutoConnect'] == 'true') ? 'selected' : null) . ' value="true">Oui</option>
                        <option ' . (($config['cfgAutoConnect'] == 'false') ? 'selected' : null) . ' value="false">Non</option>';
    $configData .= '</select>
        <label for="cfgAutoConnect">Connexion automatique lors du changement de profil</label>
    </div>
    <div class="form-floating m-2">
        <input id="accessPassword" type="password" class="form-control" autocomplete="new-password" aria-label="Mot de passe du Dashboard" placeholder=" ">';
    // Le mot de passe n'est jamais réaffiché : champ vide = pas de changement
    $pwdSet = hlAuthEnabled();
    $configData .= '
        <label for="accessPassword">Mot de passe du Dashboard' . ($pwdSet ? ' (défini — laisser vide pour ne pas le changer)' : ' (non défini — tapez-en un pour protéger le Dashboard)') . '</label>
    </div>' . ($pwdSet ? '
    <div class="m-2 hl-pwd-actions">
        <button type="button" class="btn btn-danger btn-sm" id="hlPwdDel">Supprimer le mot de passe</button>
        <span class="form-text" id="hlPwdMsg">Le mot de passe est enregistré chiffré sur le HotLink.</span>
    </div>' : '') . '
    <h4 class="m-2">État de la page Statut</h4>
    <div class="row form-floating m-2">' . PHP_EOL;
    foreach ($statusPageItems as $cfgName => $cfgTitle) {
        $configData .= '<div class="form-check col col-lg-2 m-3">
            <input class="form-check-input" type="checkbox" id="' . $cfgName . '"' . ($config[$cfgName] == 'true' ? ' checked' : '') . '>
            <label class="form-check-label" for="' . $cfgName . '">' . $cfgTitle . '</label>
        </div>' . PHP_EOL;
    }
    // Horloge : une seule à la fois, choix propre à ce navigateur (géré par js/clock.js, pas par "Sauvegarder")
    $configData .= '<div class="form-check hl-dual col col-lg-4 m-3">
            <span class="hl-dual-title">Horloge</span>
            <label class="hl-dual-l" for="clockPos">Horizontale</label>
            <input class="form-check-input" type="checkbox" id="clockPos" aria-label="Horloge : horizontale ou barre latérale">
            <label class="hl-dual-r" for="clockPos">Barre latérale</label>
        </div>' . PHP_EOL;
    $configData .= '</div>' . PHP_EOL;

    // Mise à jour automatique du Dashboard (crontab root, via script dédié)
    $auScript = '/opt/rolink/scripts/hotlink-autoupdate';
    $auState  = 'missing';
    $auTime   = '';
    if (is_file($auScript)) {
        $auOut = [];
        exec('/usr/bin/sudo ' . $auScript . ' status 2>&1', $auOut);
        $auParts = explode('|', trim((string) end($auOut)), 2);
        $auState = in_array($auParts[0], ['on', 'off'], true) ? $auParts[0] : 'error';
        $auTime  = isset($auParts[1]) ? $auParts[1] : '';
    }
    $auInfo = [
        'on'      => 'Activée' . ($auTime ? ' — tous les jours à ' . $auTime : ''),
        'off'     => 'Désactivée — le Dashboard ne se met à jour que depuis le menu « Mise à jour ».',
        'missing' => 'Non disponible sur ce HotLink.',
        'error'   => 'Impossible de lire la crontab.',
    ];
    // Sauvegarde / restauration de la configuration (ajax/backup.php + js/hotlink-extras.js)
    $configData .= '<h4 class="m-2">Sauvegarde de la configuration</h4>
    <div class="hl-bk">
        <div class="hl-bk-box">
            <h5>Sauvegarder</h5>
            <p>Télécharge un seul fichier avec toute la configuration de ce HotLink.</p>
            <ul>
                <li>SVXLink (rolink.conf) et profils</li>
                <li>Infos du node (rolink.json)</li>
                <li>Dernier réglage et mémoires SA818</li>
                <li>Réglages du Dashboard</li>
            </ul>
            <button type="button" class="btn btn-warning" id="hlBackupDl">Télécharger la sauvegarde</button>
            <p class="hl-bk-note">Contient la clé d’authentification du réflecteur : ne partagez pas ce fichier.</p>
        </div>
        <div class="hl-bk-box">
            <h5>Restaurer</h5>
            <p>Remet une sauvegarde sur ce HotLink. La configuration actuelle est d’abord mise de côté.</p>
            <label class="hl-bk-file"><input type="file" id="hlRestoreFile" accept=".gz,.tgz,application/gzip"><span id="hlRestoreName">Choisir un fichier de sauvegarde…</span></label>
            <button type="button" class="btn btn-primary" id="hlRestoreBtn" disabled>Restaurer</button>
            <div id="hlRestoreMsg" class="hl-bk-msg"></div>
            <p class="hl-bk-note">Le mot de passe du Dashboard et le Wi-Fi ne sont pas inclus.</p>
        </div>
    </div>' . PHP_EOL;
    $configData .= '<h4 class="m-2">Mise à jour automatique</h4>
    <div class="m-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="autoUpdate"' . ($auState == 'on' ? ' checked' : '') . (in_array($auState, ['on', 'off'], true) ? '' : ' disabled') . '>
            <label class="form-check-label" for="autoUpdate">Mettre à jour le Dashboard automatiquement chaque nuit</label>
        </div>
        <div id="autoUpdateInfo" class="form-text ms-1">' . htmlspecialchars($auInfo[$auState]) . '</div>'
        . ($auState === 'missing' ? '
        <div class="hl-au-install">
            <p>Pour l’activer, installez une seule fois le nouveau script de mise à jour : sur le HotLink, en root, tapez :</p>
            <div class="hl-au-cmd"><code id="hlAuCmd">curl -fsSL https://raw.githubusercontent.com/FRS077/HotLink-Dashboard-RNFA/main/assets/update-dash.sh | sudo bash</code>
            <button type="button" class="btn btn-dark btn-sm" onclick="var t=document.getElementById(\'hlAuCmd\').textContent;(navigator.clipboard&&navigator.clipboard.writeText(t).then(function(){},function(){}));this.textContent=\'Copié\';">Copier</button></div>
            <p>Cette commande met aussi le Dashboard à jour. Ensuite, tout se fait automatiquement à chaque mise à jour.</p>
        </div>' : '') . '
    </div>
    <script>
    document.addEventListener("DOMContentLoaded", function () {
        var box = document.getElementById("autoUpdate"), info = document.getElementById("autoUpdateInfo");
        if (!box) return;
        box.addEventListener("change", function () {
            var wanted = box.checked;
            box.disabled = true;
            info.textContent = "Application en cours…";
            fetch("ajax/autoupdate.php", {
                method: "POST",
                headers: {"Content-Type": "application/x-www-form-urlencoded"},
                body: "action=" + (wanted ? "on" : "off"),
                credentials: "same-origin"
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (!d.ok) { throw new Error(d.message || "Erreur"); }
                box.checked = (d.state === "on");
                info.textContent = (d.state === "on")
                    ? "Activée" + (d.time ? " — tous les jours à " + d.time : "")
                    : "Désactivée — le Dashboard ne se met à jour que depuis le menu « Mise à jour ».";
                info.style.color = "";
                if (window.jQuery && jQuery.fn.showNotice) { jQuery("#sysmsg").showNotice(d.message, 3000); }
            }).catch(function (e) {
                box.checked = !wanted;
                info.textContent = "Erreur : " + e.message;
                info.style.color = "var(--bad, #c62a12)";
            }).finally(function () { box.disabled = false; });
        });
    });
    </script>
<h4 class="m-2">Contrôle audio</h4>
<div class="row m-3">
    <p class="lead">Sortie</p>
    <div class="col-sm-3">
        <div class="d-flex flex-column">
            <label for="vac_out">Volume de sortie<span class="mx-2" id="vac_outcv">(' . $mixerGetLineOut[0] . '%)</span></label>
            <input type="range" min="6" max="100" step="3" class="form-control-range" id="vac_out" value="' . $mixerGetLineOut[0] . '">
        </div>
    </div>
    <div class="col-sm-3">
        <div class="d-flex flex-column">
            <label for="vac_dac">DAC<span class="mx-2" id="vac_daccv">(' . $mixerGetDAC[0] . '%)</span></label>
            <input type="range" min="0" max="100" step="2" class="form-control-range" id="vac_dac" value="' . $mixerGetDAC[0] . '">
        </div>
    </div>
</div>
<div class="row m-3">
    <p class="lead">Entrée</p>
    <div class="col-sm-3">
        <div class="d-flex flex-column">
            <label for="vac_mb">Mic1 Boost<span class="mx-2" id="vac_mbcv">(' . $mixerGetMic1Boost[0] . '%)</span></label>
            <input type="range" min="0" max="100" step="10" class="form-control-range" id="vac_mb" value="' . $mixerGetMic1Boost[0] . '" disabled>
        </div>
    </div>
    <div class="col-sm-3">
        <div class="d-flex flex-column">
            <label for="vac_adc">ADC Gain<span class="mx-2" id="vac_adccv">(' . $mixerGetADCGain[0] . '%)</span></label>
            <input type="range" min="0" max="100" step="10" class="form-control-range" id="vac_adc" value="' . $mixerGetADCGain[0] . '">
        </div>
    </div>
</div>
        <div class="alert alert-info m-2 p-1" role="alert">Remarque : le réglage des curseurs a un effet immédiat !</div>
</div>
    <div class="d-flex justify-content-center mt-4">
        <button id="cfgSave" type="button" class="btn btn-danger btn-lg mx-2">Sauvegarder</button>';
    if ($version) {
        $isOnline = checkdnsrr('google.com');
        // Check if RoLink version is capable of updates and if we're connected to the internet
        //if ($version['date'] > 20211204 && $isOnline) {
  //          $configData .= '<button id="updateDash" type="button" class="btn btn-primary btn-lg mx-2"> Mettre à jour le Dashboard</button>';
 // Mise à jour du Dashboard : déplacée dans le menu (cellule "Mise à jour" sous Node Info)
 //           $configData .= '<button id="updateRoLink" type="button" class="btn btn-warning btn-lg mx-2">RNFA update</button>';
 //       }
        $configData .= ($isOnline) ? null : '<button type="button" class="btn btn-dark btn-lg mx-2">Pas d’accès à Internet</button>';
    }
	

    // Show "Make Read-only" button
    if (!preg_match('/ro,ro/', file_get_contents('/etc/fstab'))) {
        $configData .= '</div><div class="d-flex justify-content-center m-2"><button id="makeRO" type="button" class="btn btn-dark btn-lg">Passer le système en lecture seule</button>';
    }
    $configData .= '</div>' . PHP_EOL;
    return $configData;
}
