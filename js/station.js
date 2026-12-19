/*
 *   HotLink Dashboard — écran de station (données en direct)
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
(function () {
  'use strict';
  var root = document.documentElement;
  var tz = root.getAttribute('data-hl-tz') || undefined;
  var fHM;
  try { fHM = new Intl.DateTimeFormat('fr-FR', { timeZone: tz, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }); }
  catch (e) { fHM = new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }); }
  function $(id) { return document.getElementById(id); }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function hms(sec) {
    sec = Math.max(0, Math.round(sec));
    var h = Math.floor(sec / 3600), m = Math.floor(sec % 3600 / 60), s = sec % 60;
    return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
  }
  function ms(sec) {
    sec = Math.max(0, Math.round(sec));
    var m = Math.floor(sec / 60), s = sec % 60;
    return m + ':' + (s < 10 ? '0' : '') + s;
  }

  var st = { talking: false, cs: null, since: null, lastAt: null, tg: null, viaEvents: false };
  var bars = $('stMeter').children, level = 0;

  function render() {
    var tx = $('stTx');
    tx.classList.toggle('on', st.talking);
    $('stTxLab').textContent = st.talking ? 'En émission' : 'Dernier trafic';
    $('stCs').textContent = st.cs || '——';
    $('stTg').textContent = st.tg || '—';
    if (st.talking && st.since) {
      $('stTimer').textContent = ms((Date.now() - st.since) / 1000);
    } else if (st.lastAt) {
      $('stTimer').textContent = 'à ' + fHM.format(new Date(st.lastAt));
    } else {
      $('stTimer').innerHTML = '&nbsp;';
    }
  }
  setInterval(render, 1000);

  /* S-mètre décoratif : s'anime pendant une émission */
  setInterval(function () {
    var target = st.talking ? 9 + Math.floor(Math.random() * 8) : 0;
    level += Math.sign(target - level) * Math.min(Math.abs(target - level), st.talking ? 3 : 2);
    for (var i = 0; i < bars.length; i++) {
      bars[i].className = i < level ? (i >= 17 ? 'on max' : (i >= 14 ? 'on hot' : 'on')) : '';
    }
  }, 160);

  /* Événements en direct (même source que la page Statut) */
  try {
    var es = new EventSource('includes/events.php');
    es.onmessage = function (ev) {
      var d;
      try { d = JSON.parse(ev.data); } catch (e) { return; }
      if (d.tg !== undefined) { st.tg = String(d.tg); $('stTgTop').textContent = st.tg; }
      if (d.ta !== undefined) {
        st.viaEvents = true;
        var talking = d.ta === '1' || d.ta === 1;
        if (talking && !st.talking) { st.since = Date.now(); }
        if (!talking && st.talking) { st.lastAt = Date.now(); }
        if (!talking && d.s) { st.lastAt = Number(d.s) * 1000; }
        st.talking = talking;
        if (d.tn) { st.cs = String(d.tn).toUpperCase(); }
        render();
      }
      if (d.cl !== undefined || d.ct !== undefined) {
        var cur = $('stCpu').textContent.split(' · ');
        $('stCpu').textContent = (d.cl !== undefined ? Math.round(d.cl) + ' %' : cur[0]) + ' · ' + (d.ct !== undefined ? d.ct + ' °C' : (cur[1] || '…'));
      }
    };
  } catch (e) {}

  /* Historique / totaux / TG / état SVXLink */
  function poll() {
    fetch('ajax/traffic.php?n=6', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.items) { return; }
        $('stTxTime').textContent = hms(d.today.seconds);
        $('stCount').textContent = d.today.count;
        var svx = $('stSvx');
        svx.textContent = d.svx ? '● EN MARCHE' : '● ARRÊTÉ';
        svx.className = 'st-state ' + (d.svx ? 'ok' : 'bad');
        var first = d.items[0];
        if (first) {
          st.tg = first.tg;
          $('stTgTop').textContent = first.tg;
          // sans flux d'événements, on se fie au journal
          if (!st.viaEvents) {
            st.talking = first.dur === null;
            st.cs = first.cs;
            st.since = first.dur === null ? first.t : null;
            st.lastAt = first.dur === null ? null : first.t + first.dur * 1000;
          } else if (st.talking && first.dur === null && first.cs === st.cs) {
            st.since = first.t;
          }
          if (!st.cs) { st.cs = first.cs; st.lastAt = first.t; }
        }
        var done = d.items.filter(function (i) { return i.dur !== null; }).slice(0, 3);
        $('stList').innerHTML = done.length ? done.map(function (i) {
          return '<span>' + fHM.format(new Date(i.t)) + '</span>' + esc(i.cs);
        }).join('<br>') : '—';
        render();
      })
      .catch(function () {});
  }
  poll();
  // en direct via le flux d'événements : le journal n'est relu que toutes les 10 s (et pas onglet caché)
  setInterval(function () { if (document.visibilityState === 'visible') { poll(); } }, 10000);
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { poll(); } });

  /* Plein écran */
  var fb = $('stFull');
  if (fb) {
    fb.addEventListener('click', function () {
      if (!document.fullscreenElement) {
        (document.documentElement.requestFullscreen || function () {}).call(document.documentElement);
      } else if (document.exitFullscreen) {
        document.exitFullscreen();
      }
    });
  }
})();
