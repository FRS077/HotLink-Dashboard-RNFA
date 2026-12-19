<?php
/*
 *   HotLink Dashboard RNFA — création FRS077 Romuald
 *   Copyright (C) 2022 by Razvan Marin YO6NAM / www.xpander.ro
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
 * SA818(S)(V/U) radio programming module
 */

include __DIR__ . '/../includes/functions.php';
hlAuthGuard(); // accès réservé aux utilisateurs connectés (si un mot de passe est défini)
include __DIR__ . '/../includes/php_serial.class.php';
$historyFile = dirname(__FILE__) . '/../profiles/sa818pgm.log';

/* Get POST vars */
$grp    = (isset($_POST['grp'])) ? filter_input(INPUT_POST, 'grp', FILTER_SANITIZE_ADD_SLASHES) : '';
$dev    = (isset($_POST['dev'])) ? filter_input(INPUT_POST, 'dev', FILTER_SANITIZE_ADD_SLASHES) : '';
$tpl_rx = (isset($_POST['tpl_rx'])) ? filter_input(INPUT_POST, 'tpl_rx', FILTER_SANITIZE_ADD_SLASHES) : '';
$tpl_tx = (isset($_POST['tpl_tx'])) ? filter_input(INPUT_POST, 'tpl_tx', FILTER_SANITIZE_ADD_SLASHES) : '';
$sql    = (isset($_POST['sql'])) ? filter_input(INPUT_POST, 'sql', FILTER_SANITIZE_ADD_SLASHES) : '';
$vol    = (isset($_POST['vol'])) ? filter_input(INPUT_POST, 'vol', FILTER_SANITIZE_ADD_SLASHES) : '';
$flt    = (isset($_POST['flt'])) ? filter_input(INPUT_POST, 'flt', FILTER_SANITIZE_ADD_SLASHES) : '';
/* Bande choisie dans la page (interrupteur) : uhf ou vhf */
$band   = (isset($_POST['band'])) ? filter_input(INPUT_POST, 'band', FILTER_SANITIZE_ADD_SLASHES) : '';
/* Fréquence TX (optionnelle) : si absente, TX = RX comme avant */
$grpTx  = (isset($_POST['grp_tx'])) ? filter_input(INPUT_POST, 'grp_tx', FILTER_SANITIZE_ADD_SLASHES) : '';

$ctcssVars = [
    "0"  => "None", "1"   => "67.0", "2"   => "71.9", "3"   => "74.4", "4"  => "77.0", "5" => "79.7",
    "6"  => "82.5", "7"   => "85.4", "8"   => "88.5", "9"   => "91.5", "10" => "94.8",
    "11" => "97.4", "12"  => "100.0", "13" => "103.5", "14" => "107.2",
    "15" => "110.9", "16" => "114.8", "17" => "118.8", "18" => "123",
    "19" => "127.3", "20" => "131.8", "21" => "136.5", "22" => "141.3",
    "23" => "146.2", "24" => "151.4", "25" => "156.7", "26" => "162.2",
    "27" => "167.9", "28" => "173.8", "29" => "179.9", "30" => "186.2",
    "31" => "192.8", "32" => "203.5", "33" => "210.7", "34" => "218.1",
    "35" => "225.7", "36" => "233.6", "37" => "241.8", "38" => "250.3",
];

if (empty($grp) && empty($vol) && empty($flt)) {
    sleep(2);
    echo 'Pas assez de données à écrire <br/>Vérif. paramètres.';
    exit(1);
}

/* Fréquences RX (grp) et TX (grp_tx) : format 123.4567, dans la bande choisie (MHz)
 * uhf : 400-470 | vhf : 134-174 | sans interrupteur (ancien JS) : les deux
 * (mêmes limites que dans includes/forms.php) */
$saAll   = ['uhf' => [[400, 470]], 'vhf' => [[134, 174]]];
$saBands = isset($saAll[$band]) ? $saAll[$band] : [[134, 174], [400, 470]];
$saBandTxt = implode(' / ', array_map(function ($b) {
    return $b[0] . '-' . $b[1];
}, $saBands)) . ' MHz';
$freqOk = function ($f) use ($saBands) {
    if (!preg_match('/^\d{3}\.\d{4}$/', $f)) {
        return false;
    }
    foreach ($saBands as $b) {
        if ($f >= $b[0] && $f <= $b[1]) {
            return true;
        }
    }
    return false;
};
$txFreq = (!empty($grpTx)) ? $grpTx : $grp;
if (!empty($grp) && (!$freqOk($grp) || !$freqOk($txFreq))) {
    echo 'Fréquence invalide.<br/>Format attendu : 438.6500 (bande autorisée : ' . $saBandTxt . ').';
    exit(1);
}

/* Update configuration info sent to reflector */
if (!empty($grp)) {
    $nfoParam           = json_decode(file_get_contents($cfgRefFile), true);
    $nfoParam['pl_in']  = $ctcssVars[floatval($tpl_rx)];
    $nfoParam['pl_out'] = $ctcssVars[floatval($tpl_tx)];
    $nfoParam['rx_frq'] = sprintf("%0.3f", $grp);
    $nfoParam['tx_frq'] = sprintf("%0.3f", $txFreq);
    $nfoParam['isx']    = 2;
    toggleFS(true);
    $nfoParams = json_encode($nfoParam, JSON_PRETTY_PRINT);
    file_put_contents($tmpRefFile, $nfoParams);
    shell_exec("/usr/bin/sudo /usr/bin/cp $tmpRefFile $cfgRefFile");
}

/* Stop SVXLink service before attempting anything */
serviceControl('rolink.service', 'stop');

/* If stuck in TX, force exit */
unstick();

/* Build the AT commands */
if (!empty($grp) && isset($dev) && !empty($tpl_rx) && !empty($tpl_tx) && !empty($sql)) {
    // Frequency, Deviation, CTCSS, SQL
    $pgmGroup = 'AT+DMOSETGROUP=' . $dev . ',' . $txFreq . ',' . $grp . ',' . $tpl_tx . ',' . $sql . ',' . $tpl_rx;
    $groupCmd = writeToSerial($pgmGroup, $config['cfgTty'], 2);
}
if (!empty($vol)) {
    // Audio input preamp
    $pgmVolume = 'AT+DMOSETVOLUME=' . $vol;
    $volumeCmd = writeToSerial($pgmVolume, $config['cfgTty'], 1);
}
if (!empty($flt)) {
    // Filters
    $pgmFilter = 'AT+SETFILTER=' . $flt;
    $filterCmd = writeToSerial($pgmFilter, $config['cfgTty'], 1);
}
function writeToSerial($command, $tty = 1, $delay = 1)
{
    if (empty($command)) {
        return 'Commande vide. Sortie...';
    }

    shell_exec('/usr/bin/sudo /usr/bin/chmod guo+rw /dev/ttyS' . $tty);
    $serial = new phpSerial;
    $serial->deviceSet("/dev/ttyS" . $tty);
    $serial->deviceOpen('w+');
    stream_set_timeout($serial->_dHandle, 6);
    /* Connect to device */
    $serial->sendMessage("AT+DMOCONNECT\r\n", 1);
    $cstatus = trim($serial->readPort());
    if ($cstatus != "+DMOCONNECT:0") {
        $serial->deviceClose();
        return 'Échec connexion!';
    }
    /* Process command */
    $serial->sendMessage($command . "\r\n", $delay);
    $reply = $serial->readPort();
    $serial->deviceClose();
    return $reply;
}

/* Write programmed data to log */
$last              = array();
$last['date']      = time();
$last['frequency'] = $grp;
$last['frequencyTx'] = $txFreq;
$last['band']      = (isset($saAll[$band])) ? $band : '';
$last['deviation'] = $dev;
$last['ctcssRx']   = $tpl_rx;
$last['ctcssTx']   = $tpl_tx;
$last['squelch']   = $sql;
$last['volume']    = $vol;
$last['filter']    = $flt;
if ($groupCmd != 'Échec connexion!') {
    if (!is_dir(dirname($historyFile))) {
        @mkdir(dirname($historyFile), 0755, true);   // dossier absent du dépôt GitHub : créé ici
    }
    file_put_contents($historyFile, json_encode($last));
}

/* Send feedback to user */
$moduleReply = '<b>Réponse du SA818</b></br>';
$moduleReply .= (isset($groupCmd)) ? 'Fréquence : ' . str_replace("+DMOSETGROUP:0", "OK !", $groupCmd) . '</br>' : '';
$moduleReply .= (isset($volumeCmd)) ? 'Volume : ' . str_replace("+DMOSETVOLUME:0", "OK !", $volumeCmd) . '</br>' : '';
$moduleReply .= (isset($filterCmd)) ? 'Filtre : ' . str_replace("+DMOSETFILTER:0", "OK !", $filterCmd) . '</br>' : '';
echo $moduleReply;

/* All done, start SVXLink service */
toggleFS(false);
serviceControl('rolink.service', 'start');
