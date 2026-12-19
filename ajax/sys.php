<?php
/*
 *   HotLink Dashboard RNFA — création FRS077 Romuald
 *   Copyright (C) 2024 by Razvan Marin YO6NAM / www.xpander.ro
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

/*
 * System reporting / actions module
 */

include __DIR__ . '/../includes/functions.php';
hlAuthGuard(); // accès réservé aux utilisateurs connectés (si un mot de passe est défini)

$halt           = (isset($_POST['halt'])) ? filter_input(INPUT_POST, 'halt', FILTER_SANITIZE_NUMBER_INT) : '';
$reboot         = (isset($_POST['reboot'])) ? filter_input(INPUT_POST, 'reboot', FILTER_SANITIZE_NUMBER_INT) : '';
$rewifi         = (isset($_POST['rewifi'])) ? filter_input(INPUT_POST, 'rewifi', FILTER_SANITIZE_NUMBER_INT) : '';
$resvx          = (isset($_POST['resvx'])) ? filter_input(INPUT_POST, 'resvx', FILTER_SANITIZE_NUMBER_INT) : '';
$endsvx         = (isset($_POST['endsvx'])) ? filter_input(INPUT_POST, 'endsvx', FILTER_SANITIZE_NUMBER_INT) : '';
$switchHostName = (isset($_POST['switchHostName'])) ? filter_input(INPUT_POST, 'switchHostName', FILTER_SANITIZE_NUMBER_INT) : '';
$latencyCheck   = (isset($_POST['latencyCheck'])) ? filter_input(INPUT_POST, 'latencyCheck', FILTER_SANITIZE_NUMBER_INT) : '';
$changeFS       = (isset($_POST['changeFS'])) ? filter_input(INPUT_POST, 'changeFS', FILTER_SANITIZE_ADD_SLASHES) : null;
$expandFS       = (isset($_POST['expandFS'])) ? filter_input(INPUT_POST, 'expandFS', FILTER_SANITIZE_ADD_SLASHES) : null;
$updateDash     = (isset($_POST['updateDash'])) ? filter_input(INPUT_POST, 'updateDash', FILTER_SANITIZE_NUMBER_INT) : null;
$updateRoLink   = (isset($_POST['updateRoLink'])) ? filter_input(INPUT_POST, 'updateRoLink', FILTER_SANITIZE_NUMBER_INT) : null;
$getVoices      = (isset($_POST['getVoices'])) ? filter_input(INPUT_POST, 'getVoices', FILTER_SANITIZE_NUMBER_INT) : null;
$makeRO         = (isset($_POST['makeRO'])) ? filter_input(INPUT_POST, 'makeRO', FILTER_SANITIZE_NUMBER_INT) : null;
$timezone       = (isset($_POST['timezone'])) ? filter_input(INPUT_POST, 'timezone', FILTER_SANITIZE_ADD_SLASHES) : null;
$accessPassword = (isset($_POST['accessPassword'])) ? filter_input(INPUT_POST, 'accessPassword', FILTER_SANITIZE_ADD_SLASHES) : null;

// Mixer control
$mixerControl = (isset($_POST['mctrl'])) ? filter_input(INPUT_POST, 'mctrl', FILTER_SANITIZE_ADD_SLASHES) : '';
$mixerValue   = (isset($_POST['mval'])) ? filter_input(INPUT_POST, 'mval', FILTER_SANITIZE_NUMBER_INT) : '';

/* Toggle File System status*/
if (!empty($changeFS)) {
    echo switchFSState($changeFS);
    exit(0);
}

$actionMappings = [
    'switchHostName' => 'switchHostName',
    'latencyCheck'   => 'latencyCheck',
    'resvx'          => 'restartSVXLink',
    'endsvx'         => 'stopSVXLink',
    'rewifi'         => 'wifiRestart',
    'reboot'         => 'sysReboot',
    'halt'           => 'sysHalt',
    'updateDash'     => 'updateDashboard',
    'updateRoLink'   => 'updateRoLink',
    'getVoices'      => 'getVoices',
    'makeRO'         => 'makeRO',
    'expandFS'       => 'expandFS',
];

/* Process individual actions */
foreach ($actionMappings as $action => $function) {
    if ($$action == 1 && function_exists($function)) {
        echo call_user_func($function);
        exit(0);
    }
}

/* Configuration */
if (isset($_POST)) {
    /* Mixer control action */
    if (!empty($mixerControl)) {
        $mixerControls = array
            (
            'vac_out' => 'Line Out',
            'vac_dac' => 'DAC',
            'vac_mb'  => 'Mic1 Boost',
            'vac_adc' => 'ADC Gain',
        );
        toggleFS(true);
        exec("/usr/bin/sudo /usr/bin/amixer set '$mixerControls[$mixerControl]' $mixerValue%");
        exec("/usr/bin/sudo /usr/sbin/alsactl store");
        toggleFS(false);
        echo $mixerControls[$mixerControl] . ' / ' . $mixerValue;
        exit(0);
    }

    /* Process config options */
    toggleFS(true);
    $changed  = false;
    $messages = [];
    $reply    = '';
    // réglages complets (valeurs par défaut pour ceux absents de config.php)
    $config   = include __DIR__ . '/../includes/config-load.php';
    $onDisk   = is_file(hlConfigFile()) ? @include hlConfigFile() : null;
    $changed  = !is_array($onDisk) || count(array_diff_key($config, $onDisk)) > 0;
    $isCfg    = isset($_POST['cfgPttPin']); // envoyé par le bouton Sauvegarder de Config
    foreach (hlConfigDefaults() as $cfgItem => $cfgDefault) {
        if (isset($_POST[$cfgItem])) {
            $newValue = (string) $_POST[$cfgItem];
            if ((string) $config[$cfgItem] !== $newValue) {
                $config[$cfgItem] = $newValue;
                $changed          = true;
            }
        }
    }
    if ($changed) {
        if (hlConfigSave($config)) {
            $messages[] = 'Configuration enregistrée';
        } else {
            // cause la plus fréquente : fichiers copiés en root (FileZilla, WinSCP…) au lieu de www-data
            $messages[] = '<b>Erreur :</b> config.php non modifiable. Lancez une fois <b>Mise à jour</b> : ensuite les droits sont corrigés automatiquement.';
        }
    }

    /* Time Zone */
    $currentTimezone = hlCurrentTz();
    if (!empty($timezone) && $timezone != $currentTimezone && in_array($timezone, timezone_identifiers_list(), true)) {
        serviceControl('rolink.service', 'stop');
        exec('/usr/bin/sudo /usr/bin/timedatectl set-timezone ' . $timezone);
        serviceControl('rolink.service', 'start');
        serviceControl('rsyslog.service', 'restart');
        $messages[] = 'Nouveau fuseau horaire : <b>' . $timezone . '</b>';
    }

    /* Dashboard Password : champ vide = pas de changement (voir includes/auth.php) */
    if (isset($_POST['accessPassword'])) {
        $newPassword = preg_replace('/\s+/', '', (string) $_POST['accessPassword']);
        if ($newPassword !== '') {
            if (hlAuthSave($newPassword)) {
                hlAuthSetCookie();   // la session en cours reste connectée
                $messages[] = 'Le mot de passe a été défini / modifié';
            } else {
                $messages[] = 'Impossible d’enregistrer le mot de passe';
            }
        }
    }
    toggleFS(false);
    if (empty($messages) && $isCfg) {
        $messages[] = 'Aucun changement à enregistrer';
    }
    foreach ($messages as $message) {
        $reply .= $message . '<br>';
    }
    echo (empty($reply) ? '' : $reply);
}

// Check details about connection (TCP Bandwidth / Latency & UDP Latency)
function latencyCheck()
{
    $env = checkEnvironment();
    if ($env) {
        return $env;
    }

    global $cfgFile;
    if (empty(exec("command -v qperf"))) {
        return 'Application non installée !<br/>Installez <b>qperf</b> manuellement';
    }

    preg_match('/HOST=([^\s,]+)/', file_get_contents($cfgFile), $host);
    if (empty($host)) {
        return 'Adresse du serveur manquante ou incorrecte !';
    }

    exec("/usr/bin/qperf -m 5k -t 1 $host[1] tcp_bw tcp_lat udp_bw udp_lat", $qperf);
    if (preg_match('/failed/', $qperf[1])) {
        return 'Serveur indisponible.<br/>Réessayez plus tard !';
    }

    preg_match('/=\s+(.*)$/', $qperf[1], $tcp_bw);
    preg_match('/=\s+(.*)$/', $qperf[3], $tcp_lat);
    preg_match('/=\s+(.*)$/', $qperf[5], $udp_sbw);
    preg_match('/=\s+(.*)$/', $qperf[6], $udp_rbw);
    preg_match('/=\s+(.*)$/', $qperf[8], $udp_lat);
    return json_encode(array($tcp_bw[1], $tcp_lat[1], $udp_sbw[1], $udp_rbw[1], $udp_lat[1]));
}

/* Stop SVXLink */
function stopSVXLink()
{
    unstick();
    serviceControl('rolink.service', 'stop');
    return true;
}

/* Restart SVXLink */
function restartSVXLink()
{
    unstick();
    serviceControl('rolink.service', 'restart');
    return true;
}

/* Restart Wi-Fi */
function wifiRestart()
{
    exec("/usr/bin/sudo /opt/rolink/scripts/network reload");
    return true;
}

/* Power Off System */
function sysHalt()
{
    /* If stuck in TX, force exit */
    unstick();
    exec('/usr/bin/sudo /usr/sbin/halt -p');
}

/* Reboot System */
function sysReboot()
{
    exec("/usr/bin/sudo /usr/sbin/reboot");
}

/* Switch Host Name */
function switchHostName()
{
    $env = checkEnvironment();
    if ($env) {
        return $env;
    }

    global $cfgFile;
    $hostName = gethostname();
    preg_match('/CALLSIGN=(\S+)/', file_get_contents($cfgFile), $callSign);
    $newHostName = preg_replace('/[^a-zA-Z0-9\-\._]/', '', trim(strtolower($callSign[1])));
    if ($newHostName != 'N0CALL' && $newHostName !== $hostName) {
        toggleFS(true);
        exec("/usr/bin/sudo /usr/bin/hostnamectl set-hostname $newHostName");
        exec("/usr/bin/sudo /usr/bin/sed -i 's/$hostName/$newHostName/' /etc/hosts");
        toggleFS(false);
        return 'Le nom d’hôte est passé de <br/><b>' . $hostName . '</b> à <b>' . $newHostName . '</b><br/>Redémarrez le système pour appliquer le changement.';
    } else {
        return 'New and old hostnames are the same.';
    }
    return false;
}

/* Switch file system state */
function switchFSState($changeFS)
{
    $askedFSS = ($changeFS == 'ro') ? true : false;
    toggleFS($askedFSS);
    echo 'État du système de fichiers modifié !';
}

/* Update dashboard */
function updateDashboard()
{
    toggleFS(true);
    exec("/usr/bin/sudo /opt/rolink/scripts/update_dash.sh", $reply);
    $result = ($reply[0] == 'Finished!') ? 'Mise à jour réussie !' : 'Échec de la mise à jour !';
    toggleFS(false);
    return $result;
}

/* Update RoLink (svxlink) */
function updateRoLink()
{
    toggleFS(true);
    exec("/usr/bin/sudo /opt/rolink/scripts/init update_rolink", $reply);
    toggleFS(false);
    return $reply[0];
}

/* Download & install voice pack */
function getVoices()
{
    toggleFS(true);
    exec("/usr/bin/sudo /opt/rolink/scripts/init get_sounds", $reply);
    toggleFS(false);
    return $reply[0];
}

/* Make FS Read-only */
function makeRO()
{
    exec("/usr/bin/sudo /opt/rolink/scripts/init ro s", $reply);
    sleep(1);
    if (is_numeric($reply[0])) {
        $result = ($reply[0] == '0') ? '<b>Réussi ! Redémarrez le système</b>' : '<b>Terminé avec des avertissements (pas de watchdog) !</br>Redémarrez le système</b>';
    } elseif (!empty($reply[0])) {
        $result = $reply[0];
    }
    return $result;
}

/* Expand File System */
function expandFS()
{
    toggleFS(true);
    serviceControl('armbian-resize-filesystem.service', 'start');
    serviceControl('fstrim.service', 'start');
    toggleFS(false);
    return 'File system expanded!';
}
