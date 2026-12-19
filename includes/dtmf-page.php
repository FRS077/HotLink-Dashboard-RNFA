<?php
/*
 *   HotLink Dashboard — page DTMF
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

/*
 * Page « DTMF » : clavier, changement de TG, fonctions du HotLink, journal des envois.
 * Les commandes partent par ajax/svx.php (dtmfCommand) ; le comportement est géré par js/dtmf.js.
 */
function dtmfPageForm()
{
    $tgs = [
        ['59', 'Local'],
        ['62', 'QSY'],
        ['99', 'Perroquet'],
        ['100', 'SSTV'],
        ['101', 'PKT radio'],
        ['102', 'Tests'],
    ];
    $groups = [
        'Liaison réflecteur' => [
            ['551#', 'Activer la liaison', 'Transmet l’audio vers et depuis le réflecteur', ''],
            ['55#', 'Couper la liaison', 'Coupe l’audio vers et depuis le réflecteur', ''],
        ],
        'Tests' => [
            ['1#', 'Perroquet local', 'Répète ce que vous dites : test audio (arrêt après 60 s sans PTT)', ''],
            ['#', 'Arrêter le perroquet', 'Désactive le perroquet s’il est actif', ''],
        ],
        'Annonces' => [
            ['0#', 'Aide vocale', 'Liste des fonctions disponibles', ''],
            ['5#', 'Météo aéroport', 'Annonce la météo de l’aéroport', ''],
            ['25#', 'Adresse IP', 'Annonce l’adresse IP locale du HotLink', ''],
            ['26#', 'Température', 'Annonce la température du HotLink', ''],
            ['37#', 'Ventilateur', 'Met en marche le ventilateur', ''],
            ['38#', 'Arrêt ventilateur', 'Arrête le ventilateur', ''],
        ],
        'Système' => [
            ['#', 'Tout stopper', 'Désactive tous les codes DTMF actifs', ''],
            ['97#', 'Redémarrer', 'Redémarre le HotLink après une annonce vocale (~5 s)', 'Redémarrer le HotLink ?'],
            ['98#', 'Arrêter', 'Arrête le HotLink : il faudra le rallumer à la main', 'Arrêter le HotLink ? Il faudra le rallumer physiquement.'],
        ],
    ];

    $keys = ['1', '2', '3', 'A', '4', '5', '6', 'B', '7', '8', '9', 'C', '*', '0', '#', 'D'];
    $sub  = ['1' => '', '2' => 'ABC', '3' => 'DEF', '4' => 'GHI', '5' => 'JKL', '6' => 'MNO', '7' => 'PQRS', '8' => 'TUV', '9' => 'WXYZ', '0' => '', '*' => '', '#' => ''];
    $pad  = '';
    foreach ($keys as $k) {
        $letter = ctype_upper($k);
        $pad .= '<button type="button" class="hl-key' . ($letter ? ' fn' : '') . '" data-key="' . $k . '">' . $k
            . (isset($sub[$k]) && $sub[$k] !== '' ? '<small>' . $sub[$k] . '</small>' : '') . '</button>';
    }

    $tgHtml = '';
    foreach ($tgs as $t) {
        $tgHtml .= '<button type="button" class="hl-tgbtn" data-cmd="551' . $t[0] . '#" data-tg="' . $t[0] . '"><b>' . $t[0] . '</b><span>' . $t[1] . '</span></button>';
    }

    // Profils SVXLink et leur code DTMF
    require_once __DIR__ . '/profiles.php';
    $active   = hlProfileActive();
    $profHtml = '';
    foreach (hlProfilesList() as $pr) {
        $cur       = ($pr['file'] === $active);
        $profHtml .= '<button type="button" class="hl-fn hl-prof-btn' . ($cur ? ' cur' : '') . '" data-profile="' . htmlspecialchars($pr['file']) . '" data-name="' . htmlspecialchars($pr['name']) . '" title="' . htmlspecialchars($pr['reflector']) . '">'
            . '<span class="c">' . htmlspecialchars($pr['dtmf']) . '#</span><span class="l">' . htmlspecialchars($pr['name']) . '</span></button>';
    }
    $profBlock = ($profHtml !== '')
        ? '<div class="hl-dt-h">Profils (changer de réflecteur)</div><div class="hl-prof">' . $profHtml . '</div>
        <p class="hl-dt-hint">Cliquez sur un profil pour l’appliquer, ou tapez son code sur votre radio : le HotLink change de réflecteur et se reconnecte en ~10 s. Les codes se créent avec les profils (page <a href="./?p=svx">SVXLink</a>).</p>'
        : '<div class="hl-dt-h">Profils (changer de réflecteur)</div><p class="hl-dt-hint">Aucun profil pour l’instant : créez-en un dans la page <a href="./?p=svx">SVXLink</a>, il recevra automatiquement son code DTMF.</p>';

    $fnHtml = '';
    foreach ($groups as $title => $items) {
        $fnHtml .= '<div class="hl-fn-group"><div class="hl-fn-title">' . $title . '</div><div class="hl-fn-list">';
        foreach ($items as $it) {
            $danger = ($it[3] !== '');
            $fnHtml .= '<button type="button" class="hl-fn' . ($danger ? ' danger' : '') . '" data-cmd="' . htmlspecialchars($it[0]) . '"'
                . ($danger ? ' data-confirm="' . htmlspecialchars($it[3]) . '"' : '') . ' title="' . htmlspecialchars($it[2]) . '">'
                . '<span class="c">' . htmlspecialchars($it[0]) . '</span><span class="l">' . $it[1] . '</span></button>';
        }
        $fnHtml .= '</div></div>';
    }

    return '<h4 class="mt-2 alert alert-info fw-bold">Commandes DTMF</h4>
<div class="card m-2 hl-dt">
  <div class="card-body">
    <div class="hl-dt-grid">

      <section class="hl-dt-pad" aria-label="Clavier DTMF">
        <div class="hl-dt-lcd">
          <div class="hl-dt-top">
            <span>TG <b id="dtTg">—</b></span>
            <span>LIAISON <b id="dtRef">…</b></span>
            <span id="dtSvx" class="hl-dt-svx"></span>
          </div>
          <div class="hl-dt-cmd"><span id="dtCmd"></span><i class="hl-dt-caret"></i></div>
        </div>
        <div class="hl-keypad">' . $pad . '</div>
        <div class="hl-dt-actions">
          <button type="button" class="btn btn-secondary" id="dtBack" title="Effacer le dernier caractère" aria-label="Effacer le dernier caractère">⌫</button>
          <button type="button" class="btn btn-secondary" id="dtClear">Effacer</button>
          <button type="button" class="btn btn-danger" id="dtSend">Envoyer ▸</button>
        </div>
        <div class="form-check form-switch hl-dt-sound">
          <input class="form-check-input" type="checkbox" id="dtSound">
          <label class="form-check-label" for="dtSound">Entendre les tonalités dans le navigateur</label>
        </div>
      </section>

      <section class="hl-dt-side">
        <div class="hl-dt-h">Changer de TG</div>
        <div class="hl-tg-grid">' . $tgHtml . '</div>
        <div class="input-group hl-dt-other">
          <span class="input-group-text">Autre TG</span>
          <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="7" class="form-control" id="dtTgIn" placeholder="ex. 59" aria-label="Numéro de TG">
          <button type="button" class="btn btn-danger" id="dtTgGo">Aller</button>
        </div>
        <p class="hl-dt-hint">Commande envoyée : <code>551</code> + numéro du TG + <code>#</code> · sans PTT pendant ~30 s, retour au TG 59.</p>

        ' . $profBlock . '

        <div class="hl-dt-h">Fonctions du HotLink</div>
        ' . $fnHtml . '
      </section>
    </div>

    <div class="hl-dt-h">Journal des envois</div>
    <div class="hl-dt-log" id="dtLog"><div class="hl-dt-empty">Aucune commande envoyée depuis l’ouverture de la page.</div></div>

    <div class="hl-callout">⚠️ Ces commandes sont reçues par <b>votre HotLink</b> comme si vous les tapiez sur votre radio. Elles ne concernent pas les relais ou les autres nodes.
    Raccourcis clavier : chiffres, <b>*</b>, <b>#</b>, <b>Entrée</b> pour envoyer, <b>Retour arrière</b> pour corriger.</div>
  </div>
</div>';
}
