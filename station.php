<?php
/*
 *   HotLink Dashboard — écran de station (plein écran, pour tablette ou écran du shack)
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   Données en direct : includes/events.php (parleur, CPU), ajax/traffic.php (historique, TG),
 *   heure : js/clock.js. Le S-mètre est décoratif (SVXLink ne fournit pas le niveau de signal).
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

include __DIR__ . '/includes/functions.php';
dashPassword('check');

// Fuseau et heure du HotLink (texte : PHP 32 bits sur Orange Pi)
$hlTz = is_readable('/etc/timezone') ? trim(file_get_contents('/etc/timezone')) : '';
if ($hlTz === '' || !in_array($hlTz, timezone_identifiers_list(), true)) {
    $hlTz = date_default_timezone_get();
}
$hlNow = sprintf('%.0f', microtime(true) * 1000);

// Indicatif, réflecteur, TG par défaut (rolink.conf)
$conf = is_readable($cfgFile) ? file_get_contents($cfgFile) : '';
$cs   = preg_match('/CALLSIGN="(\S+)"/', $conf, $m) ? $m[1] : gethostname();
$host = preg_match('/^HOSTS=(\S+)/m', $conf, $m) ? $m[1] : '';
$port = preg_match('/^HOST_PORT=(\d+)/m', $conf, $m) ? $m[1] : '';
$dtg  = preg_match('/^DEFAULT_TG=(\d+)/m', $conf, $m) ? $m[1] : '';
function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
?>
<!DOCTYPE html>
<html lang="fr" class="hl-st-page" data-hl-tz="<?php echo h($hlTz); ?>" data-hl-now="<?php echo $hlNow; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Écran de station — <?php echo h($cs); ?> — HotLink Dashboard RNFA</title>
    <link rel="icon" type="image/svg+xml" href="assets/fav/hotlink.svg">
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#25292d">
    <script>
        (function () {
            try {
                var t = localStorage.getItem('hl-theme');
                if (!t) t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', t);
            } catch (e) {}
        })();
    </script>
    <link href="css/modern.css?_=<?php echo cacheBuster('css/modern.css'); ?>" rel="stylesheet">
</head>
<body class="hl-station">
<div id="hlSt">
    <header class="st-top">
        <svg class="hl-logo" viewBox="0 0 48 48" aria-hidden="true">
            <path d="M24 20 L16 44 M24 20 L32 44 M19 35 H29 M17.5 40 H30.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square"/>
            <circle cx="24" cy="17" r="3" fill="currentColor"/>
            <path class="hl-w1" d="M17 11 A10 10 0 0 0 17 23 M31 11 A10 10 0 0 1 31 23" fill="none" stroke="currentColor" stroke-width="2"/>
            <path class="hl-w2" d="M12 6 A17 17 0 0 0 12 28 M36 6 A17 17 0 0 1 36 28" fill="none" stroke="currentColor" stroke-width="2"/>
        </svg>
        <div>
            <div class="st-name"><?php echo h($cs); ?></div>
            <div class="st-sub">HOTLINK · RÉSEAU RNFA<?php echo $host ? ' · ' . h(strtoupper($host)) . ($port ? ':' . h($port) : '') : ''; ?></div>
        </div>
        <div class="st-right">
            <div>SVXLINK <b id="stSvx" class="st-state">…</b></div>
            <div>TG <span id="stTgTop"><?php echo h($dtg ?: '—'); ?></span> · <?php echo h(strtoupper($hlTz)); ?></div>
        </div>
        <div class="st-tools">
            <button type="button" id="stFull" title="Plein écran" aria-label="Plein écran">⛶</button>
            <button type="button" class="theme-toggle" title="Mode sombre" aria-label="Mode sombre">☾</button>
            <a href="./" title="Retour au Dashboard" aria-label="Retour au Dashboard">✕</a>
        </div>
    </header>

    <main class="st-mid">
        <section class="st-panel st-tx" id="stTx">
            <div class="st-lab" id="stTxLab">Dernier trafic</div>
            <div class="st-lcd">
                <span class="led"></span>
                <span class="st-cs" id="stCs">——</span>
                <span class="st-tg">TG<b id="stTg">—</b><span id="stTimer">&nbsp;</span></span>
            </div>
            <div class="st-meter" id="stMeter"><?php for ($i = 0; $i < 20; $i++) { echo '<i style="height:' . (25 + $i * 3.9) . '%"></i>'; } ?></div>
            <div class="st-scale"><span>S1</span><span>S3</span><span>S5</span><span>S7</span><span>S9</span><span>+20</span><span>+40</span></div>
        </section>
        <section class="st-panel">
            <div class="st-lab">Heure locale</div>
            <div class="st-clock"><span data-hl-ck="hm">--:--</span><small>:<span data-hl-ck="s">--</span></small></div>
            <div class="st-date" data-hl-ck="date">&nbsp;</div>
            <div class="st-lab st-lab2">UTC</div>
            <div class="st-clock utc" data-hl-ck="utc">--:--:--</div>
        </section>
    </main>

    <footer class="st-bot">
        <section class="st-panel"><div class="st-lab">Émission aujourd’hui</div><div class="st-val" id="stTxTime">--:--:--</div></section>
        <section class="st-panel"><div class="st-lab">Passages</div><div class="st-val" id="stCount">--</div></section>
        <section class="st-panel"><div class="st-lab">CPU · Temp.</div><div class="st-txt" id="stCpu">… · …</div></section>
        <section class="st-panel"><div class="st-lab">Derniers passages</div><div class="st-list" id="stList">…</div></section>
    </footer>
</div>
<script src="js/theme.js?_=<?php echo cacheBuster('js/theme.js'); ?>"></script>
<script src="js/clock.js?_=<?php echo cacheBuster('js/clock.js'); ?>"></script>
<script src="js/station.js?_=<?php echo cacheBuster('js/station.js'); ?>"></script>
</body>
</html>
