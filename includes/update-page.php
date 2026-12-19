<?php
/*
 *   HotLink Dashboard — page Mise à jour (index.php?p=upd)
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   La commande exécutée est la même que l'ancien includes/update-dash.php.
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

function updForm()
{
    $run = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['runUpdate']));

    $ok = null;
    $output = [];
    if ($run) {
        $script = '/usr/local/bin/update-dash.sh';
        $before = @md5_file($script);
        exec('sudo /bin/mount -o remount,rw / && sudo ' . $script . ' 2>&1 && sudo /bin/mount -o remount,ro /', $output, $return_var);
        $ok = ($return_var === 0);
        // L'ancien script installé vient de se remplacer par le nouveau : on relance une fois
        // pour que tout soit installé (droits automatiques, numéro de version…) en un seul clic.
        clearstatcache();
        if ($ok && $before !== @md5_file($script)) {
            $output[] = '--- Nouveau script de mise à jour installé : seconde passe ---';
            exec('sudo /bin/mount -o remount,rw / && sudo ' . $script . ' 2>&1 && sudo /bin/mount -o remount,ro /', $output, $return_var);
            $ok = ($return_var === 0);
        }
    }

    // Version installée (fichier "version" du Dashboard)
    $hlV       = hlDashVersion();
    $installed = $hlV['label'] . ($hlV['date'] !== '' ? ' · ' . $hlV['date'] : '');

    $steps = ['Téléchargement des fichiers', 'Mise à jour des scripts', 'Application de la configuration', 'Nettoyage et vérifications', 'Redémarrage de l’interface'];
    $stepsHtml = '';
    foreach ($steps as $s) {
        $stepsHtml .= '<li' . ($ok === true ? ' class="done"' : '') . '>' . $s . '</li>';
    }
    $meter = '';
    for ($i = 0; $i < 20; $i++) {
        $meter .= '<i' . ($ok === true ? ' class="on' . ($i >= 17 ? ' hot' : '') . '"' : '') . '></i>';
    }
    $logTail = array_slice(array_filter(array_map('trim', $output), 'strlen'), -10);

    $h = '<h4 class="mt-2 alert alert-warning fw-bold">Mise à jour du Dashboard</h4>
<div class="card m-2 hl-upd' . ($ok === false ? ' err' : '') . '">
  <div class="card-body">
    <div class="hl-upd-info">
      <div><span>Version installée</span><b>' . htmlspecialchars($installed) . '</b></div>
      <div><span>Dernière version publiée</span><b id="hlUpdRemote">Vérification…</b></div>
    </div>
    <div id="hlUpdNew" class="hl-upd-state" hidden></div>';

    if ($ok === null) {
        // Écran d'accueil : prêt à lancer
        $h .= '
    <div class="hl-lcd" id="updLcd"><span class="led"></span><span id="updLcdText">PRÊT</span></div>
    <div class="hl-meter" id="updMeter">' . $meter . '</div>
    <ul class="hl-steps" id="updSteps">' . $stepsHtml . '</ul>
    <form method="post" action="./?p=upd" id="updForm" class="hl-upd-actions"
          onsubmit="if (!confirm(\'Confirmez-vous la mise à jour du Dashboard ?\')) return false; return hlUpdStart();">
      <input type="hidden" name="runUpdate" value="1">
      <button type="submit" class="btn btn-warning btn-lg" id="updBtn">Lancer la mise à jour</button>
    </form>
    <p class="hl-upd-note">Le HotLink télécharge la dernière version du Dashboard depuis GitHub. Ne l’éteignez pas pendant l’opération.</p>
<script>
function hlUpdStart() {
    var b = document.getElementById("updBtn"), lcd = document.getElementById("updLcd"), txt = document.getElementById("updLcdText");
    var steps = document.querySelectorAll("#updSteps li"), bars = document.querySelectorAll("#updMeter i");
    b.disabled = true; b.textContent = "Mise à jour en cours…";
    lcd.className = "hl-lcd run";
    var i = 0, n = 0;
    function tick() {
        for (var s = 0; s < steps.length; s++) { steps[s].className = s < i ? "done" : (s === i ? "run" : ""); }
        if (i < steps.length) { txt.textContent = steps[i].textContent.toUpperCase() + "…"; }
        n = Math.min(n + 1, bars.length - 1);
        for (var k = 0; k < bars.length; k++) { bars[k].className = k < n ? (k >= bars.length - 3 ? "on hot" : "on") : ""; }
        if (i < steps.length - 1) { i++; }
        setTimeout(tick, 1500);
    }
    setTimeout(tick, 50);
    return true;
}
</script>';
    } elseif ($ok) {
        // Succès
        $h .= '
    <div class="hl-lcd ok"><span class="led"></span><span>MISE À JOUR TERMINÉE</span></div>
    <div class="hl-meter">' . $meter . '</div>
    <ul class="hl-steps">' . $stepsHtml . '</ul>
    <p class="hl-upd-note">Retour au statut dans <b id="updCd">8</b> s.</p>'
        . ($logTail ? '<details class="hl-upd-log"><summary>Journal de la mise à jour</summary><pre>' . htmlspecialchars(implode("\n", $logTail)) . '</pre></details>' : '') . '
    <div class="hl-upd-actions"><a class="btn btn-warning btn-lg" href="./">Retour au statut</a></div>
<script>
(function () {
    var left = 8, cd = document.getElementById("updCd");
    var t = setInterval(function () {
        left--; if (cd) { cd.textContent = Math.max(left, 0); }
        if (left <= 0) { clearInterval(t); window.location.href = "./"; }
    }, 1000);
})();
</script>';
    } else {
        // Échec
        $h .= '
    <div class="hl-lcd err"><span class="led"></span><span>ERREUR · CODE ' . (int) $return_var . '</span></div>
    <p class="hl-upd-note">La mise à jour n’a pas abouti. Le Dashboard actuel reste en place.</p>
    <pre class="hl-upd-errlog">' . htmlspecialchars(implode("\n", $output) ?: 'Aucun message retourné par update-dash.sh') . '</pre>
    <div class="hl-upd-actions">
      <a class="btn btn-dark btn-lg" href="./?p=upd">Retour</a>
    </div>';
    }

    $h .= '
  </div>';
    if ($ok === null) {
        $h .= hlAutoUpdateBlock();   // titre "// Mise à jour automatique" comme dans Config
    }
    $h .= '
</div>';
    return $h;
}

/* Interrupteur « Mise à jour automatique » (déplacé depuis Config ; ajax/autoupdate.php) */
function hlAutoUpdateBlock()
{
    $configData = '';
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
    $configData .= '<h4 class="m-2" id="hlAu">Mise à jour automatique</h4>
    <div class="m-3">
        <div class="form-check form-switch">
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
    </script>' . PHP_EOL;
    return $configData;
}

