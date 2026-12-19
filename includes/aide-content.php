<?php
/*
 *   HotLink Dashboard — page Aide (index.php?p=aid)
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
 */

function aideForm()
{
    return '<h4 class="mt-2 alert alert-info fw-bold">Aide — Guide d’utilisation</h4>
<div class="card m-2 hl-aide">
  <div class="card-body">

    <div class="hl-callout danger">⚠️ RNFA : <b>rnfa.fr:5300</b> — mot de passe <b>USER</b> EN MAJUSCULES !</div>

    <div class="hl-callout">
      Ces informations concernent exclusivement le réseau RNFA et son HotLink.<br>
      Pour toute utilisation avec un autre réflecteur, prenez contact avec le responsable du réseau concerné pour la configuration adaptée à son installation.<br>
      Ce dashboard a été créé pour une utilisation propre à notre installation RNFA. Il est toutefois possible de l’utiliser avec d’autres distributions pour le RRF ou RI49, sous réserve d’être titulaire d’une licence radioamateur.
    </div>

    <h2>Introduction</h2>
    <p>Ce guide vous accompagne dans l’utilisation du dashboard HotLink. Chaque section est décrite avec les actions à réaliser et les précautions à prendre.</p>

    <h2>Section : Statut</h2>
    <p>Cette section permet de visualiser l’état de <b>connectivité</b> du HotLink :</p>
    <ul>
      <li>État de connexion (en ligne / hors ligne)</li>
      <li>Réseau actif</li>
      <li>Informations de liaison</li>
      <li>En cliquant sur <b>Réflecteur</b>, vous pouvez vérifier si le hotspot est connecté ou non. Un simple clic permet également de visualiser les nodes connectés au réflecteur RNFA.</li>
    </ul>
    <p>Vous y retrouvez aussi les commandes suivantes :</p>
    <ul>
      <li>Démarrer / Redémarrer HotLink</li>
      <li>Arrêter HotLink</li>
      <li>Redémarrer le système</li>
      <li>Mise hors tension</li>
    </ul>
    <p>Il est recommandé d’éteindre correctement le HotLink avec <b>Mise hors tension</b>.</p>

    <h2>Section : Wi-Fi</h2>
    <h3>Procédure de configuration</h3>
    <ol>
      <li>Le <b>scan automatique</b> se lance dès l’ouverture de la section et recherche les réseaux Wi-Fi disponibles.</li>
      <li>Une fois le réseau souhaité trouvé, renseignez :
        <ul>
          <li><b>Nom (SSID)</b> : nom du réseau Wi-Fi de votre box Internet ou partage de connexion</li>
          <li><b>Clé (mot de passe)</b> : mot de passe de votre réseau Wi-Fi</li>
        </ul>
      </li>
      <li>Cliquez sur <b>Sauvegarder</b> pour valider la configuration.</li>
    </ol>
    <div class="hl-callout">⚠️ ATTENTION : compatibilité Wi-Fi <b>2,4 GHz uniquement</b>.</div>

    <h2>Section : SVXLink</h2>
    <h3>Paramètres modifiables</h3>
    <p>Tous les paramètres de cette section sont <b>modifiables sans risque</b> pour le système.</p>
    <h3>Procédure après modification</h3>
    <ol>
      <li>Après modification d’un ou plusieurs paramètres, <b>il est important de sauvegarder</b>.</li>
      <li>Si vous êtes sur le <b>RNFA</b>, après les modifications il faut <b>absolument faire une sauvegarde</b>.</li>
      <li>Dans <b>Réflecteur (IP/DNS)</b>, mettez l’adresse du serveur : <b>rnfa.fr</b>.</li>
      <li><b>Créez un nouveau profil</b>, nommez-le <b>RNFA</b>, puis <b>sauvegardez</b>.</li>
      <li>Après l’enregistrement, SVXLink redémarre : <b>attendez 1 à 2 minutes</b> avant de tester (le réflecteur peut refuser la connexion pendant ce temps).</li>
    </ol>
    <h3>Mode expert / mode débutant</h3>
    <p>La page s’ouvre en <b>mode expert</b> (aides masquées). Activez l’interrupteur en haut de la page pour passer en
    <b>mode débutant</b> : une explication s’affiche sous chaque réglage. Le choix est mémorisé sur votre navigateur.</p>
    <h3>Roger Beep</h3>
    <ul>
      <li><b>Oui</b> : un bip court est émis à la fin de chaque passage pour confirmer que le HotLink vous a reçu.</li>
      <li><b>Non</b> : pas de bip. Le bip de fin de parole du réflecteur peut quand même être entendu.</li>
      <li>Bip coupé ou absent une fois sur deux : le délai <code>RGR_SOUND_DELAY</code> est trop court (500 ms conseillé).</li>
    </ul>

    <h2>Section : Position</h2>
    <p>Envoie la <b>position</b> et la <b>fréquence</b> du HotLink au réseau APRS (cartes comme <b>aprs.fi</b>) et à la carte EchoLink.</p>
    <ol>
      <li>Ouvrez <b>Position</b> et passez en <b>mode débutant</b> pour voir les explications.</li>
      <li>Indicatif : <b>EL-</b> (hotspot) ou <b>ER-</b> (relais), ex. <b>EL-FRS077</b>.</li>
      <li>Latitude / longitude au format <b>47.54.38N</b> / <b>1.54.30E</b> : collez vos coordonnées GPS décimales
      (ex. <b>47.9106, 1.9083</b>) dans <b>Coordonnées GPS</b> puis cliquez sur <b>Convertir</b>.</li>
      <li>Indiquez la <b>fréquence</b>, activez <b>Envoyer la position du HotLink</b>, puis <b>Sauvegarder</b>.</li>
    </ol>
    <p>Désactiver l’interrupteur arrête l’envoi en gardant vos réglages.</p>

    <h2>Section : Mise à jour</h2>
    <ul>
      <li><b>Lancer la mise à jour</b> : installe la dernière version publiée. Vos réglages et profils sont conservés.</li>
      <li><b>Mise à jour automatique</b> : interrupteur en bas de la page ; le HotLink se met à jour chaque nuit à 3 h 00.</li>
      <li>Une nouvelle version est signalée par un point sur le menu <b>Mise à jour</b> (vérification toutes les 5 minutes).</li>
    </ul>

    <h2>Section : SA818 / SA868</h2>
    <p>Cette section permet de configurer l’émetteur-récepteur selon la version installée sur votre HotLink :</p>
    <ul>
      <li>Configuration pour module SA818</li>
      <li>Configuration pour module SA868</li>
    </ul>
    <p><b>Rassurez-vous :</b> cette configuration est <b>sans risque de dysfonctionnement</b>. Vous pouvez modifier les paramètres en toute sécurité.</p>

    <h2>Section : Terminal</h2>
    <table class="table hl-aide-table">
      <tr><th>Identifiant</th><td><code>root</code></td></tr>
      <tr><th>Mot de passe</th><td><code>1234</code></td></tr>
    </table>
    <p><b>Réservé aux utilisateurs avertis de Linux.</b></p>

    <h2>Section : Config — mot de passe du Dashboard</h2>
    <p>Un mot de passe protège toutes les pages du Dashboard. Il est <b>facultatif</b> et enregistré <b>chiffré</b> sur le HotLink.</p>
    <h3>Définir ou changer le mot de passe</h3>
    <ol>
      <li>Ouvrez <b>Config</b>.</li>
      <li>Dans le champ <b>Mot de passe du Dashboard</b>, tapez le nouveau mot de passe (les espaces sont ignorés).</li>
      <li>Cliquez sur <b>Sauvegarder</b> en bas de la page.</li>
    </ol>
    <p>Le message « Le mot de passe a été défini / modifié » confirme le changement. Vous restez connecté ; l’ancien mot de passe ne fonctionne plus.</p>
    <ul>
      <li><b>Champ laissé vide</b> : le mot de passe ne change pas. Vous pouvez modifier les autres réglages sans le retaper.</li>
      <li><b>Supprimer le mot de passe</b> : bouton sous le champ ; le Dashboard redevient accessible sans connexion.</li>
      <li>Une fois connecté, la session reste ouverte <b>30 jours</b> sur ce navigateur.</li>
    </ul>
    <h3>Mot de passe oublié</h3>
    <p>Connectez-vous au HotLink en SSH (identifiant <code>root</code>) et tapez :</p>
    <pre class="hl-aide-pre">sudo mount -o remount,rw /
sudo rm /var/www/html/profiles/hl-auth.php
sudo mount -o remount,ro /</pre>
    <p>Le Dashboard est alors accessible sans mot de passe : définissez-en un nouveau dans <b>Config</b>.</p>

    <h2>Passer d’une ancienne version RoLink / HotLink</h2>
    <p>Sur un HotLink qui a encore l’ancien Dashboard, une seule commande en SSH (identifiant <code>root</code>) installe la nouvelle version :</p>
    <pre class="hl-aide-pre">curl -fsSL https://raw.githubusercontent.com/FRS077/HotLink-Dashboard-RNFA/main/assets/update-dash.sh | sudo bash</pre>
    <p>Ensuite, le menu <b>Mise à jour</b> suffit. Le réflecteur du réseau est <b>rnfa.fr</b> (port 5300), qui remplace f62dmr.fr.
    Toutes les commandes (sauvegarde, vérifications, retour en arrière) sont détaillées dans le fichier <b>README</b> du dépôt GitHub.</p>

    <h2>Récapitulatif des bonnes pratiques</h2>
    <table class="table hl-aide-table">
      <tr><th>Section</th><th>Point clé</th></tr>
      <tr><td>Wi-Fi</td><td>Toujours sauvegarder</td></tr>
      <tr><td>SVXLink</td><td>Profil RNFA + rnfa.fr</td></tr>
      <tr><td>SVXLink</td><td>Après « Sauvegarder », attendre 1 à 2 minutes avant de tester</td></tr>
      <tr><td>Position</td><td>Indicatif EL-… ou ER-… obligatoire</td></tr>
      <tr><td>Config</td><td>Mot de passe : champ vide = pas de changement</td></tr>
      <tr><td>Config → Contrôle audio</td><td>Message « Distortion detected » : baisser ADC Gain / Mic1 Boost</td></tr>
    </table>

    <h2>Codes DTMF</h2>
    <div class="hl-callout danger">
      ⚠️ Les codes DTMF ci-dessous sont <b>uniquement pour les HotLinks</b> !<br>
      • Ne pas utiliser sur les relais standards ou les nodes<br>
      • HotLink = votre hotspot personnel connecté au réflecteur<br>
      • Vérifiez toujours la documentation de votre radio pour les DTMF
    </div>

    <div class="hl-dtmf-grid">
      <div class="hl-dtmf">
        <div class="hl-dtmf-title">Mode perroquet</div>
        <p class="hl-dtmf-sub">Tester votre retour audio et régler votre radio</p>
        <div class="hl-dtmf-code"><span class="code-dtmf">1#</span></div>
        <button type="button" class="btn btn-primary btn-sm" onclick="hlPlayDtmf(\'1#\')">▶ Jouer le DTMF « 1# »</button>
        <ul>
          <li>Le hotspot annonce <b>« mode perroquet activé »</b></li>
          <li>Parlez → vous vous entendez (test audio)</li>
          <li>Sans PTT pendant ~10 secondes → retour au <b>TG 59</b></li>
        </ul>
      </div>

      <div class="hl-dtmf">
        <div class="hl-dtmf-title">Température émetteur</div>
        <p class="hl-dtmf-sub">Connaître la température de votre émetteur</p>
        <div class="hl-dtmf-code"><span class="code-dtmf">26#</span></div>
        <button type="button" class="btn btn-primary btn-sm" onclick="hlPlayDtmf(\'26#\')">▶ Jouer le DTMF « 26# »</button>
        <ul>
          <li>Le hotspot lit la <b>température actuelle de l’émetteur</b></li>
          <li>Annonce vocale : <b>« Température XX degrés »</b></li>
          <li>~10 secondes → retour au <b>TG 59</b></li>
        </ul>
      </div>

      <div class="hl-dtmf">
        <div class="hl-dtmf-title">Changement de TG</div>
        <p class="hl-dtmf-sub">Changer de TalkGroup pour discuter avec un copain ou des copines HI !</p>
        <div class="hl-dtmf-code"><span class="code-dtmf">551<span class="tg">&lt;TG&gt;</span>#</span></div>
        <p class="hl-dtmf-sub">Ex. : TG 62 → <span class="code-dtmf">55162#</span> · TG 100 → <span class="code-dtmf">551100#</span></p>
        <ul>
          <li>Le hotspot confirme : <b>« Vous êtes maintenant sur le TG XX »</b></li>
          <li>Vous pouvez discuter sur ce TG</li>
          <li>Sans PTT pendant ~30 secondes → retour au <b>TG 59</b></li>
        </ul>
        <p class="hl-dtmf-sub">Astuce : appuyez sur le PTT, faites le DTMF, puis relâchez le PTT.</p>
      </div>
    </div>

    <div class="hl-callout">📡 Pour envoyer un DTMF depuis votre radio, reportez-vous à la documentation de votre appareil.</div>

    <h2 id="hl-apropos">À propos — HotLink Dashboard RNFA</h2>
    <table class="table hl-aide-table">
      <tr><th>Création</th><td><b>FRS077 Romuald</b> pour les hotspots <b>HotLink</b> du groupe <b>RNFA</b> — 2026 - 2027</td></tr>
      <tr><th>Site</th><td><a href="https://rnfa.fr" target="_blank" rel="noopener">rnfa.fr</a></td></tr>
      <tr><th>Contact</th><td><a href="mailto:contact.amc62@orange.fr">contact.amc62@orange.fr</a></td></tr>
      <tr><th>Version installée</th><td><code>' . (function_exists('hlDashVersion') ? htmlspecialchars(implode(' · ', array_filter([hlDashVersion()['label'], hlDashVersion()['date'], hlDashVersion()['sha']]))) : '—') . '</code></td></tr>
      <tr><th>Code source</th><td><a href="https://github.com/FRS077/HotLink-Dashboard-RNFA" target="_blank" rel="noopener">github.com/FRS077/HotLink-Dashboard-RNFA</a></td></tr>
      <tr><th>Code de départ</th><td>logiciel libre de Razvan Marin <b>YO6NAM</b> (<a href="https://github.com/yo6nam/RoLinkX-Dashboard" target="_blank" rel="noopener">voir le projet</a>) — mention obligatoire de la licence GPL</td></tr>
      <tr><th>Licence</th><td>GNU General Public License (GPL) : vous pouvez utiliser, modifier et redistribuer ce logiciel en gardant la même licence et les mentions des auteurs. Fourni <b>sans aucune garantie</b>.</td></tr>
      <tr><th>Composants</th><td>RaspAP (Wi-Fi), Bootstrap, jQuery, php_serial (Rémy Sanchez) · polices Chakra Petch, Share Tech Mono et DSEG (SIL Open Font License)</td></tr>
    </table>

    <p class="hl-signature">Dashboard et documentation réalisés par FRS077 Romuald pour le groupe RNFA — rnfa.fr — 2026 - 2027</p>
  </div>
</div>
<script>
/* Joue une séquence DTMF dans le navigateur (chaque touche ~250 ms, pause 150 ms) */
function hlPlayDtmf(seq) {
    var T = {"1":[697,1209],"2":[697,1336],"3":[697,1477],"4":[770,1209],"5":[770,1336],"6":[770,1477],
             "7":[852,1209],"8":[852,1336],"9":[852,1477],"*":[941,1209],"0":[941,1336],"#":[941,1477]};
    var Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) { return; }
    var ctx = new Ctx(), t = ctx.currentTime + 0.05, gain = ctx.createGain();
    gain.gain.value = 0.18;
    gain.connect(ctx.destination);
    seq.split("").forEach(function (k) {
        if (!T[k]) { return; }
        T[k].forEach(function (f) {
            var o = ctx.createOscillator();
            o.frequency.value = f;
            o.connect(gain);
            o.start(t);
            o.stop(t + 0.25);
        });
        t += 0.4;
    });
    setTimeout(function () { ctx.close && ctx.close(); }, (t - ctx.currentTime) * 1000 + 300);
}
</script>';
}
