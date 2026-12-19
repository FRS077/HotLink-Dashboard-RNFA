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
(function () {
  'use strict';
  var root = document.querySelector('.hl-dt');
  if (!root) { return; }
  function $(id) { return document.getElementById(id); }
  var cmdEl = $('dtCmd'), logEl = $('dtLog'), sendBtn = $('dtSend'), soundEl = $('dtSound');
  var cmd = '', busy = false;
  var VALID = /^[0-9A-D*#]$/;

  /* Tonalités DTMF jouées dans le navigateur (facultatif) */
  var TONES = { '1': [697, 1209], '2': [697, 1336], '3': [697, 1477], 'A': [697, 1633],
    '4': [770, 1209], '5': [770, 1336], '6': [770, 1477], 'B': [770, 1633],
    '7': [852, 1209], '8': [852, 1336], '9': [852, 1477], 'C': [852, 1633],
    '*': [941, 1209], '0': [941, 1336], '#': [941, 1477], 'D': [941, 1633] };
  var ctx = null;
  function tone(seq) {
    if (!soundEl.checked) { return; }
    var C = window.AudioContext || window.webkitAudioContext;
    if (!C) { return; }
    try {
      ctx = ctx || new C();
      var t = ctx.currentTime + 0.02, g = ctx.createGain();
      g.gain.value = 0.15; g.connect(ctx.destination);
      String(seq).split('').forEach(function (k) {
        (TONES[k] || []).forEach(function (f) {
          var o = ctx.createOscillator(); o.frequency.value = f; o.connect(g); o.start(t); o.stop(t + 0.12);
        });
        t += 0.17;
      });
    } catch (e) {}
  }
  try { soundEl.checked = localStorage.getItem('hl-dtmf-sound') === '1'; } catch (e) {}
  soundEl.addEventListener('change', function () { try { localStorage.setItem('hl-dtmf-sound', soundEl.checked ? '1' : '0'); } catch (e) {} });

  function show() {
    cmdEl.textContent = cmd;
    sendBtn.disabled = busy || cmd === '';
  }
  function press(k) {
    if (!VALID.test(k) || cmd.length >= 32) { return; }
    cmd += k; tone(k); show();
    var b = root.querySelector('.hl-key[data-key="' + (k === '*' ? '\\*' : k) + '"]');
    if (b) { b.classList.add('hit'); setTimeout(function () { b.classList.remove('hit'); }, 140); }
  }

  /* Journal des envois (cette page seulement) */
  var fT = new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23', timeZone: document.documentElement.getAttribute('data-hl-tz') || undefined });
  function log(code, label, ok, msg) {
    var empty = logEl.querySelector('.hl-dt-empty');
    if (empty) { empty.remove(); }
    var row = document.createElement('div');
    row.className = 'hl-dt-row ' + (ok ? 'ok' : 'bad');
    row.innerHTML = '<span class="t"></span><span class="c"></span><span class="l"></span><span class="s"></span>';
    row.querySelector('.t').textContent = fT.format(new Date());
    row.querySelector('.c').textContent = code;
    row.querySelector('.l').textContent = label || '';
    row.querySelector('.s').textContent = ok ? 'envoyée' : (msg || 'échec');
    logEl.insertBefore(row, logEl.firstChild);
    while (logEl.children.length > 12) { logEl.removeChild(logEl.lastChild); }
  }

  function send(code, label) {
    if (busy || !code) { return; }
    busy = true; show(); root.classList.add('sending');
    tone(code);
    fetch('ajax/svx.php', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'dtmfCommand=' + encodeURIComponent(code)
    })
      .then(function (r) { return r.text(); })
      .then(function (t) {
        var plain = t.replace(/<[^>]+>/g, '');
        var ok = /envoy/i.test(plain) && !/chec/i.test(plain);
        log(code, label, ok, plain);
      })
      .catch(function () { log(code, label, false, 'HotLink injoignable'); })
      .then(function () { busy = false; root.classList.remove('sending'); show(); });
  }

  /* Clavier à l'écran */
  root.querySelectorAll('.hl-key').forEach(function (b) {
    b.addEventListener('click', function () { press(b.getAttribute('data-key')); });
  });
  $('dtBack').addEventListener('click', function () { cmd = cmd.slice(0, -1); show(); });
  $('dtClear').addEventListener('click', function () { cmd = ''; show(); });
  sendBtn.addEventListener('click', function () { var c = cmd; cmd = ''; show(); send(c, 'Clavier'); });

  /* Clavier de l'ordinateur (hors champs de saisie) */
  document.addEventListener('keydown', function (e) {
    var tag = (e.target && e.target.tagName) || '';
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || e.ctrlKey || e.metaKey || e.altKey) { return; }
    var k = e.key.length === 1 ? e.key.toUpperCase() : e.key;
    if (VALID.test(k)) { e.preventDefault(); press(k); }
    else if (k === 'Backspace') { e.preventDefault(); cmd = cmd.slice(0, -1); show(); }
    else if (k === 'Escape') { cmd = ''; show(); }
    else if (k === 'Enter' && cmd) { e.preventDefault(); sendBtn.click(); }
  });

  /* Boutons TG et fonctions : envoi direct */
  root.querySelectorAll('[data-cmd]').forEach(function (b) {
    b.addEventListener('click', function () {
      var q = b.getAttribute('data-confirm');
      if (q && !confirm(q)) { return; }
      var lab = b.classList.contains('hl-tgbtn') ? 'TG ' + b.getAttribute('data-tg') : (b.querySelector('.l') || b).textContent;
      send(b.getAttribute('data-cmd'), lab);
    });
  });
  /* Profils : application directe (pas d'envoi DTMF) */
  root.querySelectorAll('.hl-prof-btn').forEach(function (b) {
    b.addEventListener('click', function () {
      if (b.classList.contains('cur')) { log(b.querySelector('.c').textContent, b.getAttribute('data-name') + ' (déjà en service)', true); return; }
      if (!confirm('Passer sur le profil « ' + b.getAttribute('data-name') + ' » ? Le HotLink va se reconnecter (~5 s).')) { return; }
      if (busy) { return; }
      busy = true; show(); root.classList.add('sending');
      fetch('ajax/profile.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'apply=' + encodeURIComponent(b.getAttribute('data-profile')) })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          log(b.querySelector('.c').textContent, 'Profil ' + b.getAttribute('data-name'), !!d.ok, String(d.msg || '').replace(/<[^>]+>/g, ''));
          if (d.ok) {
            root.querySelectorAll('.hl-prof-btn').forEach(function (x) { x.classList.toggle('cur', x === b); });
            setTimeout(function () { location.reload(); }, 4000);   // affichage à jour (TG, liaison…)
          }
        })
        .catch(function () { log(b.querySelector('.c').textContent, 'Profil ' + b.getAttribute('data-name'), false, 'HotLink injoignable'); })
        .then(function () { busy = false; root.classList.remove('sending'); show(); });
    });
  });

  var tgIn = $('dtTgIn');
  function goTg() {
    var n = tgIn.value.replace(/\D/g, '');
    if (!n) { tgIn.focus(); return; }
    send('551' + n + '#', 'TG ' + n);
    tgIn.value = '';
  }
  $('dtTgGo').addEventListener('click', goTg);
  tgIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { goTg(); } });

  /* TG actuel, liaison et SVXLink (fournis par ajax/health.php via hotlink-extras.js) */
  document.addEventListener('hl-health', function (e) {
    var h = e.detail || {};
    $('dtTg').textContent = h.tg || '—';
    root.querySelectorAll('.hl-tgbtn').forEach(function (b) { b.classList.toggle('cur', !!h.tg && b.getAttribute('data-tg') === String(h.tg)); });
    var ref = $('dtRef');
    ref.textContent = !h.svx ? '—' : (h.ref === 'ok' ? 'CONNECTÉE' : (h.ref === 'down' ? 'COUPÉE' : (h.ref === 'gpio' ? 'GPIO ?' : '…')));
    ref.className = h.ref === 'ok' && h.svx ? 'ok' : (h.svx ? 'bad' : '');
    var svx = $('dtSvx');
    svx.textContent = h.svx ? '' : 'SVXLINK ARRÊTÉ';
    root.classList.toggle('svx-off', !h.svx);
  });
  show();
})();
