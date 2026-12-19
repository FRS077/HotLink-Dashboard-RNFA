/*
 *   HotLink Dashboard — horloge temps réel
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   Heure locale du HotLink (fuseau réglé dans Config) + heure UTC, basée sur
 *   l'heure du HotLink et non sur celle de l'ordinateur qui consulte la page.
 *   Une seule horloge, choix propre au navigateur (localStorage "hl-clock-pos") :
 *   "bar" = bandeau horizontal en haut des pages, "side" = barre latérale (défaut).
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

(function () {
  'use strict';
  var root = document.documentElement;
  var tz = root.getAttribute('data-hl-tz') || undefined;
  var serverNow = Number(root.getAttribute('data-hl-now'));
  // Heure du HotLink plausible (après 2020) ? sinon on garde l'heure du navigateur
  var offset = (isFinite(serverNow) && serverNow > 1577836800000) ? serverNow - Date.now() : 0;

  function fmt(opts, zone) {
    try {
      return new Intl.DateTimeFormat('fr-FR', Object.assign({ timeZone: zone }, opts));
    } catch (e) {
      return new Intl.DateTimeFormat('fr-FR', opts); // fuseau inconnu : heure du navigateur
    }
  }
  var fTime = fmt({ hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }, tz);
  var fDate = fmt({ weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }, tz);
  var fUtc  = fmt({ hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }, 'UTC');

  function parts(f, d) { return f.format(d).replace(/\u202f|\u00a0/g, ' '); }

  function tick() {
    var now = new Date(Date.now() + offset);
    var t = parts(fTime, now);            // 21:20:35
    var u = parts(fUtc, now);             // 20:20:35
    var d = parts(fDate, now).toUpperCase();
    set('[data-hl-ck="hm"]', t.slice(0, 5));
    set('[data-hl-ck="s"]', t.slice(6, 8));
    set('[data-hl-ck="time"]', t);
    set('[data-hl-ck="utc"]', u);
    set('[data-hl-ck="utchm"]', u.slice(0, 5));
    set('[data-hl-ck="date"]', d);
  }
  function set(sel, txt) {
    var els = document.querySelectorAll(sel);
    for (var i = 0; i < els.length; i++) {
      if (els[i].textContent !== txt) { els[i].textContent = txt; }
    }
  }

  /* Interrupteur unique de la page Config :
   * à gauche (décoché) = bandeau horizontal, à droite (coché) = barre latérale */
  function setPos(pos) {
    try { localStorage.setItem('hl-clock-pos', pos); } catch (e) {}
    root.classList.toggle('hl-ck-side', pos === 'side');
    root.classList.toggle('hl-ck-bar', pos === 'bar');
  }
  function bindSwitches() {
    var sw = document.getElementById('clockPos');
    if (!sw) { return; }
    sw.checked = !root.classList.contains('hl-ck-bar');
    sw.addEventListener('change', function () { setPos(sw.checked ? 'side' : 'bar'); });
    // cliquer sur un mot choisit ce côté (sans inverser si c'est déjà le cas)
    function pick(sel, side) {
      var el = document.querySelector(sel);
      if (!el) { return; }
      el.addEventListener('click', function (e) {
        e.preventDefault();
        sw.checked = side;
        setPos(side ? 'side' : 'bar');
      });
    }
    pick('.hl-dual-l', false);
    pick('.hl-dual-r', true);
  }

  function init() {
    tick();
    // aligné sur le changement de seconde
    setTimeout(function () { tick(); setInterval(tick, 1000); }, 1000 - ((Date.now() + offset) % 1000));
    bindSwitches();
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
