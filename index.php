<?php
/*
 *   HotLink Dashboard RNFA — création FRS077 Romuald
 *   Copyright (C) 2025 - 2025  by Razvan Marin YO6NAM / FRS077 Romuald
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
 * Index page
 */

$pages = array("wifi", "svx", "dtm", "sa", "log", "nod", "aprs", "loc", "tty", "cfg", "aid", "upd");
$page  = (null !== filter_input(INPUT_GET, 'p', FILTER_SANITIZE_SPECIAL_CHARS)) ? $_GET['p'] : '';

// Common functions
include __DIR__ . '/includes/functions.php';

// Password protection
dashPassword('check');

// Droits du site vérifiés à chaque page (fichiers copiés en root : réparés tout seuls)
hlEnsurePerms();

// Events ✅ CORRIGÉ POUR ON-AIR
$version    = version();
$eventsData = 'var events=0';
$ajaxData   = 'var auto_refresh = setInterval( function () { cpuData(); gpioStatus(); }, 3000);';
if ($version && $version['date'] > 20231120) {  // ✅ DATE CORRIGÉE (comme le 1er code)
    $ajaxData   = '';
    $eventsData = 'var events=1; var timeOutTimer=180;';
}

// Horloge : fuseau horaire et heure du HotLink (réglés dans Config)
$hlTz = is_readable('/etc/timezone') ? trim(file_get_contents('/etc/timezone')) : '';
if ($hlTz === '' || !in_array($hlTz, timezone_identifiers_list(), true)) {
    $hlTz = date_default_timezone_get();
}
// En texte : sur un PHP 32 bits (Orange Pi), un entier en millisecondes déborde
$hlNow = sprintf('%.0f', microtime(true) * 1000);

// Detect mobiles
require_once __DIR__ . '/includes/Mobile_Detect.php';
$detect = new Mobile_Detect();

if (in_array($page, $pages)) {
    include __DIR__ . '/includes/forms.php';
} else {
    $config = include __DIR__ . '/includes/config-load.php';
    include __DIR__ . '/includes/status.php';
}

$rolink = (isset($cfgFile) && is_file($cfgFile)) ? true : false;

switch ($page) {
    case "wifi":
        $htmlOutput = wifiForm();
        break;
    case "svx":
        $htmlOutput = svxForm();
        break;
    case "sa":
        $htmlOutput = sa818Form();
        break;
    case "aprs":
        $htmlOutput    = aprsForm();
        $extraResource = '<link href="https://cdn.jsdelivr.net/npm/ol@v8.1.0/ol.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/ol@v8.1.0/dist/ol.js"></script>';
        break;
    case "loc":
        include_once __DIR__ . '/includes/location-page.php';
        $htmlOutput = locationPageForm();
        break;
    case "log":
        $htmlOutput = logsForm();
        break;
    case "tty":
        $htmlOutput = ttyForm();
        break;
    case "nod":
        $htmlOutput = nodForm();
        break;
    case "cfg":
        $htmlOutput = cfgForm();
        break;
    case "dtm":
        include_once __DIR__ . '/includes/dtmf-page.php';
        $htmlOutput = dtmfPageForm();
        break;
    case "aid":
        include_once __DIR__ . '/includes/aide-content.php';
        $htmlOutput = aideForm();
        break;
    case "upd":
        include_once __DIR__ . '/includes/update-page.php';
        $htmlOutput = updForm();
        break;
    default:
        $svxAction = (getSVXLinkStatus(1)) ? 'Redémarrer' : 'Démarrer';

        $htmlOutput = '
        <h4 class="m-2 mt-2 alert alert-success fw-bold talker">' .
            ($detect->isMobile() ? '&nbsp;' : 'Dernier trafic') .
            '<span id="onair" class="badge position-absolute top-50 start-50 translate-middle"></span>
        </h4>

        <div class="card m-2">' .
            // Ruban des stations connectées au réflecteur (rempli par js/hotlink-extras.js)
            (($config['cfgRefNodes'] == 'true' && $rolink) ? '<div class="hl-rib" id="hlNodes" hidden><span class="hr-lab"><b>0</b> stations</span><span class="hr-list"></span></div>' : '') . '
            <div class="card-body">';
        $htmlOutput .= ($config['cfgHostname'] == 'true' && $rolink) ? hostName() : null;
        $htmlOutput .= ($config['cfgUptime'] == 'true') ? getUpTime() : null;
        $htmlOutput .= ($config['cfgCpuStats'] == 'true') ? getCpuStats() : null;
        $htmlOutput .= ($config['cfgNetworking'] == 'true') ? networking() : null;
        $htmlOutput .= ($config['cfgSsid'] == 'true') ? getSSID() : null;
        $htmlOutput .= ($config['cfgPublicIp'] == 'true') ? getPublicIP() : null;
        $htmlOutput .= gpioStatus();
        $htmlOutput .= ($config['cfgDetectSa'] == 'true') ? sa818() : null;
        $htmlOutput .= ($config['cfgSvxStatus'] == 'true' && $rolink) ? '<div id="svxStatus">' . getSVXLinkStatus() . '</div>' : null;
        $htmlOutput .= '<div id="refContainer">' . getReflector() . '</div>';
        $htmlOutput .= ($config['cfgCallsign'] == 'true' && $rolink) ? getCallSign() . PHP_EOL : null;
        $htmlOutput .= ($rolink) ? getGPSDongle() . PHP_EOL : null;
        $htmlOutput .= ($config['cfgKernel'] == 'true') ? getKernel() : null;
        $htmlOutput .= ($config['cfgFreeSpace'] == 'true') ? getFreeSpace() : null;
        $htmlOutput .= ($rolink) ? getFileSystem() . PHP_EOL : null;
        $htmlOutput .= ($rolink) ? getRemoteVersion() . PHP_EOL : null;
        // Temps d'émission du jour (rempli par js/hotlink-extras.js depuis ajax/traffic.php)
        $htmlOutput .= ($rolink) ? '<div class="input-group mb-2 hl-tx-tile">
        <span class="input-group-text" style="width: 6.5rem;">Émission aujourd’hui</span>
        <input id="hlTxToday" type="text" class="form-control" placeholder="…" readonly>
        <svg id="hlTxSpark" class="hl-spark" viewBox="0 0 300 30" preserveAspectRatio="none"></svg>
        <div class="hl-spark-lg"><span>PAR HEURE</span><span class="r" id="hlTxMax"></span></div>
    </div>' . PHP_EOL : null;
        $htmlOutput .= ($rolink) ? '<div class="d-grid gap-2 col-7 mx-auto">
    <button id="resvx" class="btn btn-warning btn-lg">' . $svxAction . ' HotLink</button>
    <button id="endsvx" class="btn btn-dark btn-lg">Arrêter HotLink</button>
    <button id="reboot" class="btn btn-primary btn-lg">Redémarrer le système</button>
    <button id="halt" class="btn btn-danger btn-lg">Mise hors tension</button>
    </div>
    </div>
    </div>' : null;
        // Historique du trafic (rempli par js/hotlink-extras.js depuis ajax/traffic.php)
        $htmlOutput .= ($rolink) ? '<div class="card m-2 hl-history" id="hlHistory">
        <div class="card-body">
            <div class="hl-h-head"><span class="hl-h-title">Historique du trafic</span><span class="hl-h-chip"></span></div>
            <div class="hl-h-scroll"><table class="hl-h-tbl">
                <thead><tr><th>Heure</th><th>Indicatif</th><th>TG</th><th>Durée</th></tr></thead>
                <tbody><tr><td colspan="4" class="hl-h-empty">Chargement…</td></tr></tbody>
            </table></div>
        </div>
    </div>' . PHP_EOL : null;
        $ajax = ($config['cfgCpuStats'] == 'true') ? "$(document).ready(function () {
        cpuData();
        gpioStatus();
        $ajaxData
    });" : null;
}
?>
<!DOCTYPE html>
<html lang="fr" class="hl-ck-side" data-hl-tz="<?php echo htmlspecialchars($hlTz); ?>" data-hl-now="<?php echo $hlNow; ?>">
    <head>
        <meta charset="utf-8" />
        <script>
            /* Thème appliqué avant l'affichage (évite le flash blanc) */
            (function () {
                try {
                    var t = localStorage.getItem('hl-theme');
                    if (!t) t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                    document.documentElement.setAttribute('data-theme', t);
                    /* Horloge : une seule position, propre à ce navigateur (side = barre latérale, bar = bandeau) */
                    var cp = localStorage.getItem('hl-clock-pos') === 'bar' ? 'bar' : 'side';
                    document.documentElement.classList.toggle('hl-ck-side', cp === 'side');
                    document.documentElement.classList.toggle('hl-ck-bar', cp === 'bar');
                } catch (e) {}
            })();
        </script>
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="HotLink Dashboard" />
        <meta name="author" content="FRS077" />
        <title>HotLink Dashboard RNFA — <?php echo gethostname(); ?></title>
        <link rel="apple-touch-icon" sizes="57x57" href="assets/fav/apple-icon-57x57.png">
        <link rel="apple-touch-icon" sizes="60x60" href="assets/fav/apple-icon-60x60.png">
        <link rel="apple-touch-icon" sizes="72x72" href="assets/fav/apple-icon-72x72.png">
        <link rel="apple-touch-icon" sizes="76x76" href="assets/fav/apple-icon-76x76.png">
        <link rel="apple-touch-icon" sizes="114x114" href="assets/fav/apple-icon-114x114.png">
        <link rel="apple-touch-icon" sizes="120x120" href="assets/fav/apple-icon-120x120.png">
        <link rel="apple-touch-icon" sizes="144x144" href="assets/fav/apple-icon-144x144.png">
        <link rel="apple-touch-icon" sizes="152x152" href="assets/fav/apple-icon-152x152.png">
        <link rel="apple-touch-icon" sizes="180x180" href="assets/fav/apple-icon-180x180.png">
        <link rel="icon" type="image/svg+xml" href="assets/fav/hotlink.svg">
        <link rel="icon" type="image/png" sizes="192x192"  href="assets/fav/android-icon-192x192.png">
        <link rel="icon" type="image/png" sizes="32x32" href="assets/fav/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="96x96" href="assets/fav/favicon-96x96.png">
        <link rel="icon" type="image/png" sizes="16x16" href="assets/fav/favicon-16x16.png">
        <link rel="manifest" href="manifest.json">
        <meta name="msapplication-TileColor" content="#25292d">
        <meta name="msapplication-TileImage" content="assets/fav/ms-icon-144x144.png">
        <meta name="theme-color" content="#25292d">
        <link href="css/styles.css?_=<?php echo cacheBuster('css/styles.css'); ?>" rel="stylesheet" />
        <link href="css/select2.min.css" rel="stylesheet" />
        <link href="css/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
        <link href="css/jquery.toast.min.css" rel="stylesheet" />
        <link href="css/iziModal.min.css" rel="stylesheet" />
        <link href="css/modern.css?_=<?php echo cacheBuster('css/modern.css'); ?>" rel="stylesheet" />
        <style>
            .version-blink {
                font-weight: bold;
                animation: pulse-red 2s infinite;
            }
            @keyframes pulse-red {
                0% { color: #000000; text-shadow: none; transform: scale(1); }
                50% { color: #ff0000; text-shadow: 0 0 10px #ff0000; transform: scale(1.05); }
                100% { color: #000000; text-shadow: none; transform: scale(1); }
            }
        </style>
        <?php echo (isset($extraResource)) ? $extraResource . PHP_EOL : null; ?>
    </head>
    <body>
        <div class="d-flex" id="wrapper">
            <div class="border-end bg-white" id="sidebar-wrapper">
                <div class="sidebar-heading border-bottom bg-light fw-bold">
                    <a href="./" class="text-decoration-none hl-brand">
                        <svg class="hl-logo" viewBox="0 0 48 48" aria-hidden="true">
                            <path d="M24 20 L16 44 M24 20 L32 44 M19 35 H29 M17.5 40 H30.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square"/>
                            <circle cx="24" cy="17" r="3" fill="currentColor"/>
                            <path class="hl-w1" d="M17 11 A10 10 0 0 0 17 23 M31 11 A10 10 0 0 1 31 23" fill="none" stroke="currentColor" stroke-width="2"/>
                            <path class="hl-w2" d="M12 6 A17 17 0 0 0 12 28 M36 6 A17 17 0 0 1 36 28" fill="none" stroke="currentColor" stroke-width="2"/>
                        </svg>
                        <span class="hl-brandtxt"><b>HOTLINK</b><small>DASHBOARD · RNFA</small></span>
                    </a>
                    <button type="button" class="theme-toggle" title="Mode sombre" aria-label="Mode sombre">🌙</button>
                </div>
                <div class="hl-clock-side" aria-label="Heure du HotLink">
                    <div class="hl-cs-time"><span data-hl-ck="hm">--:--</span><small data-hl-ck="s">--</small></div>
                    <div class="hl-cs-date" data-hl-ck="date">&nbsp;</div>
                    <div class="hl-cs-foot"><span><?php echo htmlspecialchars(strtoupper($hlTz)); ?></span><span>UTC <b data-hl-ck="utchm">--:--</b></span></div>
                </div>
                <div class="list-group list-group-flush">
                    <a class="<?php echo ($page == '') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./"><span class="mi">01</span>Statut</a>
                    <a class="<?php echo ($page == 'wifi') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=wifi"><span class="mi">02</span>Wi-Fi</a>
                    <a class="<?php echo ($page == 'svx') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=svx"><span class="mi">03</span>SVXLink</a>
                    <a class="<?php echo ($page == 'dtm') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=dtm"><span class="mi">04</span>DTMF</a>
                    <a class="<?php echo ($page == 'sa') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=sa"><span class="mi">05</span>SA818 / SA868</a>
                    <a class="<?php echo ($page == 'aprs') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=aprs"><span class="mi">06</span>APRS</a>
                    <a class="<?php echo ($page == 'loc') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=loc"><span class="mi">07</span>Position</a>
                    <a class="<?php echo ($page == 'log') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=log"><span class="mi">08</span>Journaux</a>
                    <a class="<?php echo ($page == 'tty') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=tty"><span class="mi">09</span>Terminal</a>
                    <a class="<?php echo ($page == 'cfg') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=cfg"><span class="mi">10</span>Config</a>
                    <a class="<?php echo ($page == 'nod') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=nod"><span class="mi">11</span>Infos du node</a>
                    <a class="<?php echo ($page == 'upd') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3 menu-update" href="./?p=upd"><span class="mi">↻</span>Mise à jour</a>
                    <a class="list-group-item list-group-item-action list-group-item-light p-3" href="station.php"><span class="mi">▣</span>Écran de station</a>
                    <div class="menu-sep"></div>
                    <a class="<?php echo ($page == 'ext') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="https://rnfa.fr/" target="_blank"><span class="mi">↗</span>Dashboard RNFA</a>
                    <a class="list-group-item list-group-item-action list-group-item-light p-3" href="https://www.facebook.com/groups/1067389751809869" target="_blank"><span class="mi">↗</span>Groupe Facebook</a>
                    <a class="<?php echo ($page == 'aid') ? 'active' : ''; ?> list-group-item list-group-item-action list-group-item-light p-3" href="./?p=aid"><span class="mi">?</span>Aide</a>
            </div>
            </div>
            <div id="page-content-wrapper">
                <nav <?php echo ($detect->isMobile() ? '' : 'style="display: none !important" '); ?>class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                    <div class="container-fluid">
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                        </button>
                        <h1 class="sidebar-heading bg-light fw-light mt-1 text-dark"><a href="./" class="text-decoration-none" style="color:black">HotLink Dashboard RNFA</a></h1>
                        <svg class="hl-logo hl-logo-sm" viewBox="0 0 48 48" aria-hidden="true">
                            <path d="M24 20 L16 44 M24 20 L32 44 M19 35 H29 M17.5 40 H30.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square"/>
                            <circle cx="24" cy="17" r="3" fill="currentColor"/>
                            <path class="hl-w1" d="M17 11 A10 10 0 0 0 17 23 M31 11 A10 10 0 0 1 31 23" fill="none" stroke="currentColor" stroke-width="2"/>
                            <path class="hl-w2" d="M12 6 A17 17 0 0 0 12 28 M36 6 A17 17 0 0 1 36 28" fill="none" stroke="currentColor" stroke-width="2"/>
                        </svg>
                        <button type="button" class="theme-toggle" title="Mode sombre" aria-label="Mode sombre">🌙</button>
                        <div class="collapse navbar-collapse" id="navbarSupportedContent">
                            <ul class="navbar-nav ms-auto mt-2 mt-lg-0">
                                <li class="nav-item"><a class="<?php echo ($page == '') ? 'active p-2' : ''; ?> nav-link" href="./"><span class="mi">01</span>Statut</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'wifi') ? 'active p-2' : ''; ?> nav-link" href="./?p=wifi"><span class="mi">02</span>Wi-Fi</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'svx') ? 'active p-2' : ''; ?> nav-link" href="./?p=svx"><span class="mi">03</span>SVXLink</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'dtm') ? 'active p-2' : ''; ?> nav-link" href="./?p=dtm"><span class="mi">04</span>DTMF</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'sa') ? 'active p-2' : ''; ?> nav-link" href="./?p=sa"><span class="mi">05</span>SA818 / SA868</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'aprs') ? 'active p-2' : ''; ?> nav-link" href="./?p=aprs"><span class="mi">06</span>APRS</a></li> 
                                <li class="nav-item"><a class="<?php echo ($page == 'loc') ? 'active p-2' : ''; ?> nav-link" href="./?p=loc"><span class="mi">07</span>Position</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'log') ? 'active p-2' : ''; ?> nav-link" href="./?p=log"><span class="mi">08</span>Journaux</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'tty') ? 'active p-2' : ''; ?> nav-link" href="./?p=tty"><span class="mi">09</span>Terminal</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'cfg') ? 'active p-2' : ''; ?> nav-link" href="./?p=cfg"><span class="mi">10</span>Config</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'nod') ? 'active p-2' : ''; ?> nav-link" href="./?p=nod"><span class="mi">11</span>Infos du node</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'upd') ? 'active p-2' : ''; ?> nav-link nav-update" href="./?p=upd"><span class="mi">↻</span>Mise à jour</a></li>
                                <li class="nav-item"><a class="nav-link p-2" href="station.php"><span class="mi">▣</span>Écran de station</a></li>
                                <li class="nav-item"><a class="nav-link p-2" href="https://rnfa.fr/" target="_blank"><span class="mi">↗</span>Dashboard du RNFA</a></li>
                                <li class="nav-item"><a class="nav-link p-2" href="https://www.facebook.com/groups/1067389751809869" target="_blank"><span class="mi">↗</span>Groupe Facebook</a></li>
                                <li class="nav-item"><a class="<?php echo ($page == 'aid') ? 'active p-2' : ''; ?> nav-link" href="./?p=aid"><span class="mi">?</span>Aide</a></li>
                            </ul>
                        </div>
                    </div>
                </nav>
                <div id='main-content' class="container-fluid mb-5">
                    <div class="hl-clock-bar" aria-label="Heure du HotLink">
                        <span class="hl-cb-tz"><i></i><?php echo htmlspecialchars(strtoupper($hlTz)); ?></span>
                        <span><span class="hl-cb-lab">DATE</span><span data-hl-ck="date">&nbsp;</span></span>
                        <span class="hl-cb-sep"></span>
                        <span><span class="hl-cb-lab">LOCAL</span><span class="hl-cb-t" data-hl-ck="time">--:--:--</span></span>
                        <span class="hl-cb-sep"></span>
                        <span><span class="hl-cb-lab">UTC</span><span class="hl-cb-t" data-hl-ck="utc">--:--:--</span></span>
                    </div>
                    <?php if ($rolink) { ?><div id="hlAlert" class="hl-alert" role="alert" hidden></div><?php } ?>
                    <?php echo $htmlOutput; ?>
                </div>
            </div>
            <div id="sysmsg"></div>
        </div>
        <footer class="page-footer fixed-bottom font-small bg-light">
            <div class="text-center small p-2 hl-fv">
                <?php $hlV = hlDashVersion(); ?>
                <a class="hl-fv-by" href="./?p=aid#hl-apropos" title="À propos : création, contact et licence">HotLink Dashboard RNFA · création FRS077 Romuald</a> <span class="sep">·</span> Version
                <b><?php echo htmlspecialchars($hlV['label']); ?></b><?php if ($hlV['date'] !== '') { ?><span class="sha">· <?php echo htmlspecialchars($hlV['date']); ?></span><?php } ?>
                <a id="hlFootUpd" class="upd" href="./?p=upd" hidden><i></i>Mise à jour disponible</a>
            </div>
        </footer>
        <script><?php echo $eventsData; ?></script>
        <script src="js/jquery.js"></script>
        <script src="js/iziModal.min.js"></script>
        <script src="js/bootstrap.js"></script>
        <script src="js/select2.min.js"></script>
        <script src="js/scripts.js?_=<?php echo cacheBuster('js/scripts.js'); ?>"></script>
        <script src="js/theme.js?_=<?php echo cacheBuster('js/theme.js'); ?>"></script>
        <script src="js/clock.js?_=<?php echo cacheBuster('js/clock.js'); ?>"></script>
        <script src="js/hotlink-extras.js?_=<?php echo cacheBuster('js/hotlink-extras.js'); ?>"></script>
        <?php if ($page == 'dtm') { ?><script src="js/dtmf.js?_=<?php echo cacheBuster('js/dtmf.js'); ?>"></script><?php } ?>
        <?php echo (isset($ajax)) ? '<script>' . $ajax . '</script>' . PHP_EOL : null; ?>
    </body>
</html>
