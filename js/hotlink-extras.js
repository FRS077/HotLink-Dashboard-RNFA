/*
 *   HotLink Dashboard — historique du trafic, émission du jour, courbes CPU, sauvegarde
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   Chaque partie ne s'active que si ses éléments sont présents dans la page.
 *   scripts.js n'est pas modifié : la courbe CPU lit les valeurs qu'il affiche.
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
  var fTime;
  try { fTime = new Intl.DateTimeFormat('fr-FR', { timeZone: tz, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }); }
  catch (e) { fTime = new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }); }

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function hms(sec) {
    sec = Math.max(0, Math.round(sec));
    var h = Math.floor(sec / 3600), m = Math.floor(sec % 3600 / 60), s = sec % 60;
    return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
  }
  function dur(sec) {
    sec = Math.max(0, Math.round(sec));
    var m = Math.floor(sec / 60), s = sec % 60;
    return m + ' min ' + (s < 10 ? '0' : '') + s + ' s';
  }
  /* courbe SVG (points sur une largeur de 300) */
  function polyline(vals, h, mn, mx, cls, step) {
    if (vals.length < 2) { return ''; }
    if (mx === mn) { mx = mn + 1; }
    var w = 300, pts = [];
    for (var i = 0; i < vals.length; i++) {
      var x = i * w / (vals.length - 1), y = h - 2 - (vals[i] - mn) / (mx - mn) * (h - 6);
      if (step && i > 0) { pts.push(x.toFixed(1) + ',' + pts[pts.length - 1].split(',')[1]); }
      pts.push(x.toFixed(1) + ',' + y.toFixed(1));
    }
    return '<polyline class="' + (cls || '') + '" points="' + pts.join(' ') + '"/>';
  }

  /* ---------------- 1 & 5 : historique + émission du jour ---------------- */
  var hist = document.getElementById('hlHistory');
  var tile = document.getElementById('hlTxToday');
  var lastData = null;

  function renderTraffic(d) {
    lastData = d;
    var nowMs = Date.now();
    if (tile) {
      var secs = d.today.seconds, live = d.items.length && d.items[0].dur === null;
      tile.placeholder = hms(secs) + ' · ' + d.today.count + ' passage' + (d.today.count > 1 ? 's' : '');
      var sp = document.getElementById('hlTxSpark');
      if (sp) {
        var hr = d.today.hourly.map(function (s) { return s / 60; });   // minutes par heure
        var mx = Math.max.apply(null, hr.concat([1]));
        sp.innerHTML = polyline(hr, 30, 0, mx, '', true);
        var lg = document.getElementById('hlTxMax');
        if (lg) { lg.textContent = 'MAX ' + Math.round(mx) + ' MIN / H'; }
      }
      tile.classList.toggle('hl-live', !!live);
    }
    if (hist) {
      var chip = hist.querySelector('.hl-h-chip');
      if (chip) {
        chip.innerHTML = 'AUJOURD’HUI<b>' + d.today.count + '</b>PASSAGE' + (d.today.count > 1 ? 'S' : '') + ' · ÉMISSION<b>' + hms(d.today.seconds) + '</b>';
      }
      var body = hist.querySelector('tbody');
      if (!d.items.length) {
        body.innerHTML = '<tr><td colspan="4" class="hl-h-empty">' + (d.ok ? 'Aucun passage enregistré depuis le démarrage de SVXLink.' : 'Journal SVXLink introuvable (/tmp/svxlink.log).') + '</td></tr>';
        return;
      }
      var maxDur = Math.max.apply(null, d.items.map(function (i) { return i.dur || 0; }).concat([60]));
      body.innerHTML = d.items.map(function (i) {
        var live = i.dur === null;
        var dd = live ? (d.now - i.t) / 1000 : i.dur;
        return '<tr' + (live ? ' class="live"' : '') + '><td>' + fTime.format(new Date(i.t)) + '</td><td class="cs">' + esc(i.cs) + '</td><td>' + esc(i.tg) +
          '</td><td>' + (live ? 'en cours · ' + dur(dd) : dur(dd) + '<span class="bar" style="width:' + Math.max(2, Math.round(dd / maxDur * 90)) + 'px"></span>') + '</td></tr>';
      }).join('');
    }
  }
  function pollTraffic() {
    fetch('ajax/traffic.php?n=15', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d && d.items) {
          renderTraffic(d);
          try { document.dispatchEvent(new CustomEvent('hl-traffic', { detail: d })); } catch (e) {}
        }
      })
      .catch(function () {});
  }
  if (hist || tile) {
    pollTraffic();
    // pas de requête quand l'onglet est caché ; rafraîchi dès qu'on revient
    setInterval(function () { if (document.visibilityState === 'visible') { pollTraffic(); } }, 10000);
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { pollTraffic(); } });
  }

  /* ---------------- 6 : courbes CPU / température ---------------- */
  var cpuLoad = document.getElementById('cpuLoad'), cpuTemp = document.getElementById('cpuTemp');
  if (cpuLoad && cpuTemp && cpuLoad.parentNode) {
    var KEY = 'hl-cpu-hist', MAXP = 120;     // 120 points x 5 s = 10 min
    var data;
    try { data = JSON.parse(sessionStorage.getItem(KEY) || '[]'); } catch (e) { data = []; }
    var grp = cpuLoad.parentNode;
    var wrap = document.createElement('div');
    wrap.className = 'hl-cpu-spark';
    wrap.innerHTML = '<svg class="hl-spark" viewBox="0 0 300 30" preserveAspectRatio="none"></svg>' +
      '<div class="hl-spark-lg"><span><i class="l1"></i>CHARGE</span><span><i class="l2"></i>TEMP.</span><span class="r">10 MIN</span></div>';
    grp.appendChild(wrap);
    var svg = wrap.querySelector('svg');
    function num(el) { var v = parseFloat(String(el.placeholder || el.value).replace(',', '.')); return isNaN(v) ? null : v; }
    function draw() {
      var l = data.map(function (p) { return p[0]; }), t = data.map(function (p) { return p[1]; });
      var tv = t.filter(function (v) { return v !== null; });
      svg.innerHTML = polyline(l.map(function (v) { return v === null ? 0 : v; }), 30, 0, Math.max(10, Math.max.apply(null, l.concat([0]))), 'l1') +
        (tv.length > 1 ? polyline(t.map(function (v) { return v === null ? tv[0] : v; }), 30, Math.min.apply(null, tv) - 1, Math.max.apply(null, tv) + 1, 'l2') : '');
    }
    function sample() {
      var l = num(cpuLoad), t = num(cpuTemp);
      if (l === null && t === null) { return; }
      data.push([l, t]);
      if (data.length > MAXP) { data = data.slice(-MAXP); }
      try { sessionStorage.setItem(KEY, JSON.stringify(data)); } catch (e) {}
      draw();
    }
    draw();
    setTimeout(sample, 1500);
    setInterval(sample, 5000);
  }

  /* ---------------- 7 : sauvegarde / restauration ---------------- */
  var dl = document.getElementById('hlBackupDl');
  if (dl) {
    dl.addEventListener('click', function () {
      var f = document.createElement('form');
      f.method = 'post';
      f.action = 'ajax/backup.php';
      f.style.display = 'none';
      var mem = '[]';
      try { mem = localStorage.getItem('sa818_mems') || '[]'; } catch (e) {}
      [['action', 'download'], ['mem', mem]].forEach(function (kv) {
        var i = document.createElement('input');
        i.type = 'hidden'; i.name = kv[0]; i.value = kv[1];
        f.appendChild(i);
      });
      document.body.appendChild(f);
      f.submit();
      setTimeout(function () { f.remove(); }, 1000);
    });
  }
  var rs = document.getElementById('hlRestoreBtn'), file = document.getElementById('hlRestoreFile'), msg = document.getElementById('hlRestoreMsg');
  var fileLabel = document.getElementById('hlRestoreName');
  if (file && fileLabel) {
    file.addEventListener('change', function () {
      fileLabel.textContent = file.files.length ? file.files[0].name : 'Choisir un fichier de sauvegarde…';
      if (rs) { rs.disabled = !file.files.length; }
    });
  }
  if (rs && file) {
    rs.addEventListener('click', function () {
      if (!file.files.length) { return; }
      if (!confirm('Restaurer la configuration depuis « ' + file.files[0].name + ' » ?\nLa configuration actuelle sera remplacée et HotLink redémarrera.')) { return; }
      var fd = new FormData();
      fd.append('action', 'restore');
      fd.append('backup', file.files[0]);
      rs.disabled = true;
      msg.className = 'hl-bk-msg';
      msg.textContent = 'Restauration en cours…';
      fetch('ajax/backup.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.ok && d.mem) {
            try { localStorage.setItem('sa818_mems', JSON.stringify(d.mem)); } catch (e) {}
          }
          msg.className = 'hl-bk-msg ' + (d.ok ? 'ok' : 'err');
          msg.textContent = d.message || (d.ok ? 'Restauration terminée.' : 'Erreur.');
          if (d.ok) { setTimeout(function () { location.reload(); }, 4000); }
        })
        .catch(function (e) { msg.className = 'hl-bk-msg err'; msg.textContent = 'Erreur : ' + e.message; })
        .finally(function () { rs.disabled = false; });
    });
  }
  /* ---------------- Nouvelle version disponible (badge + page Mise à jour) ---------------- */
  var updLinks = document.querySelectorAll('a[href="./?p=upd"]:not(.upd)');
  var updBox = document.getElementById('hlUpdRemote');
  function fmtDate(iso) {
    if (!iso) { return ''; }
    try {
      return new Intl.DateTimeFormat('fr-FR', { timeZone: tz, day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(new Date(iso));
    } catch (e) { return iso; }
  }
  /* date de publication : JJ/MM/AAAA */
  function verDate(iso) {
    var d = new Date(iso);
    if (!iso || isNaN(d)) { return ''; }
    var p = function (n) { return (n < 10 ? '0' : '') + n; };
    return p(d.getDate()) + '/' + p(d.getMonth() + 1) + '/' + d.getFullYear();
  }
  function showVersion(v) {
    var foot = document.getElementById('hlFootUpd');
    if (foot) { foot.hidden = !(v && v.update); }
    if (v && v.update) {
      for (var i = 0; i < updLinks.length; i++) {
        if (!updLinks[i].querySelector('.hl-new')) {
          var b = document.createElement('span');
          b.className = 'hl-new';
          b.title = 'Une nouvelle version du Dashboard est disponible';
          b.setAttribute('aria-label', 'nouvelle version disponible');
          updLinks[i].appendChild(b);
        }
      }
    }
    if (updBox) {
      var ban = document.getElementById('hlUpdNew');
      if (!v || !v.ok) {
        updBox.textContent = 'Vérification impossible (pas d’accès à GitHub)';
      } else {
        var parts = [];
        if (v.remote.label) { parts.push(v.remote.label); }
        if (v.remote.date) { parts.push(verDate(v.remote.date)); }
        if (!parts.length && v.remote.version) { parts.push(v.remote.version); }
        if (!parts.length && v.remote.sha) { parts.push(v.remote.sha); }
        updBox.textContent = parts.join(' · ') || '—';
        if (v.remote.date) { updBox.title = 'Publiée le ' + fmtDate(v.remote.date); }
        if (ban) {
          ban.hidden = false;
          ban.className = 'hl-upd-state ' + (v.update ? 'new' : 'ok');
          ban.textContent = v.update ? 'Une nouvelle version est disponible : lancez la mise à jour.' : 'Votre Dashboard est à jour.';
        }
      }
    }
  }
  if (updLinks.length || updBox) {
    var cached = null;
    try { cached = JSON.parse(sessionStorage.getItem('hl-ver') || 'null'); } catch (e) {}
    if (cached && !updBox && Date.now() - cached.at < 30 * 60 * 1000) {
      showVersion(cached.v);
    } else {
      fetch('ajax/version.php' + (updBox ? '?refresh=1' : ''), { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (v) {
          try { sessionStorage.setItem('hl-ver', JSON.stringify({ at: Date.now(), v: v })); } catch (e) {}
          showVersion(v);
        })
        .catch(function () { showVersion(null); });
    }
  }

  /* ---------------- Bannière d'alerte : SVXLink arrêté / réflecteur déconnecté ---------------- */
  var alertBox = document.getElementById('hlAlert');
  if (alertBox) {
    var onStatus = !!document.getElementById('hlHistory') || /[?&]p=/.test(location.search) === false;
    function renderHealth(h) {
      var msg = '', key = '';
      if (!h.svx) {
        key = 'svx';
        msg = '<b>SVXLink est arrêté</b> : le HotLink ne reçoit et ne transmet plus rien.' +
          (onStatus ? ' Utilisez le bouton <b>Démarrer HotLink</b> ci-dessous.' : ' <a href="./">Aller au statut</a> pour le démarrer.');
      } else if (h.ref === 'down') {
        key = 'ref';
        msg = '<b>Réflecteur déconnecté</b> : le HotLink n’est plus relié à ' + esc(h.host || 'son réflecteur') + '. Vérifiez la connexion Internet ; SVXLink se reconnecte tout seul.';
      } else if (h.ref === 'gpio') {
        key = 'gpio';
        msg = '<b>Problème GPIO</b> : SVXLink ne peut pas piloter le module radio. Vérifiez les GPIO dans <a href="./?p=svx">SVXLink</a>.';
      }
      var dismissed = null;
      try { dismissed = sessionStorage.getItem('hl-alert-off'); } catch (e) {}
      if (!key || dismissed === key) {
        alertBox.hidden = true;
        return;
      }
      alertBox.innerHTML = '<span class="hl-alert-ic">!</span><span class="hl-alert-tx">' + msg + '</span><button type="button" class="hl-alert-x" title="Masquer jusqu’au prochain changement" aria-label="Masquer">✕</button>';
      alertBox.hidden = false;
      alertBox.querySelector('.hl-alert-x').onclick = function () {
        try { sessionStorage.setItem('hl-alert-off', key); } catch (e) {}
        alertBox.hidden = true;
      };
    }
    function pollHealth() {
      fetch('ajax/health.php', { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (h) {
          if (h && typeof h.svx === 'boolean') {
            // un nouvel état efface le "masquer" précédent
            var k = !h.svx ? 'svx' : (h.ref === 'down' ? 'ref' : (h.ref === 'gpio' ? 'gpio' : ''));
            try { if (sessionStorage.getItem('hl-alert-off') && sessionStorage.getItem('hl-alert-off') !== k) { sessionStorage.removeItem('hl-alert-off'); } } catch (e) {}
            renderHealth(h);
            try { document.dispatchEvent(new CustomEvent('hl-health', { detail: h })); } catch (e) {}
            profileWatch(h);
          }
        })
        .catch(function () {});
    }
    /* Changement de profil (talkie, autre navigateur…) : la page s'actualise toute seule */
    var lastCfg = null, reloading = false;
    function profileWatch(h) {
      if (typeof h.cfgm !== 'number') { return; }
      if (lastCfg === null) { lastCfg = h.cfgm; return; }
      if (h.cfgm === lastCfg || reloading) { return; }
      lastCfg = h.cfgm;
      var t = document.createElement('div');
      t.className = 'hl-toast';
      t.textContent = h.profile ? 'Profil changé : ' + h.profile + ' — actualisation…' : 'Configuration changée — actualisation…';
      document.body.appendChild(t);
      // ne pas perdre une saisie en cours : on attend que le champ soit quitté
      var a = document.activeElement;
      var typing = a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && a.type !== 'checkbox';
      if (typing) {
        t.textContent += ' (après votre saisie)';
        a.addEventListener('blur', function () { setTimeout(function () { location.reload(); }, 300); }, { once: true });
        return;
      }
      reloading = true;
      setTimeout(function () { location.reload(); }, 2500);
    }
    // plus fréquent sur les pages SVXLink et DTMF, où le profil est affiché
    var hEvery = document.querySelector('.hl-inuse, .hl-dt') ? 8000 : 20000;
    pollHealth();
    setInterval(function () { if (document.visibilityState === 'visible') { pollHealth(); } }, hEvery);
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { pollHealth(); } });
  }

  /* ---------------- Ruban des stations connectées au réflecteur ---------------- */
  var rib = document.getElementById('hlNodes');
  if (rib) {
    var nodes = [], me = '', talker = '', heard = {};
    var fHM = new Intl.DateTimeFormat('fr-FR', { timeZone: tz, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' });
    // type d'après le nom : relais (…-RE, …-R), passerelle (sans chiffre ou …-GW), sinon station
    function kind(cs) {
      if (/-(RE|R|RL|RPT)\d*$/i.test(cs)) { return 'relais'; }
      if (/-GW$/i.test(cs) || !/\d/.test(cs)) { return 'passerelle'; }
      return 'station';
    }
    var ORDER = { station: 0, relais: 1, passerelle: 2 };
    function drawNodes() {
      var list = nodes.slice().sort(function (a, b) {
        if (a === talker) { return -1; }
        if (b === talker) { return 1; }
        return (ORDER[kind(a)] - ORDER[kind(b)]) || a.localeCompare(b);
      });
      rib.querySelector('.hr-lab b').textContent = list.length;
      rib.querySelector('.hr-lab').lastChild.textContent = list.length > 1 ? ' stations' : ' station';
      rib.querySelector('.hr-list').innerHTML = list.map(function (cs) {
        var k = kind(cs), cls = 'hc ' + k + (cs === talker ? ' tx' : '') + (cs === me ? ' me' : '');
        var t = (cs === talker ? 'En émission' : (cs === me ? 'Votre HotLink' : k.charAt(0).toUpperCase() + k.slice(1))) +
          (heard[cs] ? ' · entendu à ' + fHM.format(new Date(heard[cs])) : '');
        return '<span class="' + cls + '" title="' + esc(t) + '">' + esc(cs) + '</span>';
      }).join('');
      rib.hidden = list.length === 0;
    }
    function pollNodes() {
      fetch('ajax/nodes.php', { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d && d.nodes) { nodes = d.nodes; me = d.me || ''; drawNodes(); } })
        .catch(function () {});
    }
    // qui parle : en direct par le flux d'événements
    document.addEventListener('hl-talker', function (e) {
      var cs = String(e.detail.cs || '').toUpperCase();
      talker = e.detail.on ? cs : '';
      if (cs) { heard[cs] = Date.now(); }
      if (e.detail.on && cs && nodes.indexOf(cs) < 0) { pollNodes(); } else { drawNodes(); }
    });
    // heure du dernier passage de chaque station (historique du trafic)
    document.addEventListener('hl-traffic', function (e) {
      (e.detail.items || []).forEach(function (i) { var cs = String(i.cs).toUpperCase(); if (!heard[cs] || heard[cs] < i.t) { heard[cs] = i.t; } });
      drawNodes();
    });
    pollNodes();
    setInterval(function () { if (document.visibilityState === 'visible') { pollNodes(); } }, 20000);
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { pollNodes(); } });
  }

  /* ---------------- Supprimer le mot de passe (Config) ---------------- */
  var pwdDel = document.getElementById('hlPwdDel');
  if (pwdDel) {
    pwdDel.addEventListener('click', function () {
      if (!confirm('Supprimer le mot de passe du Dashboard ?\nToute personne sur votre réseau pourra alors l’utiliser.')) { return; }
      pwdDel.disabled = true;
      fetch('ajax/password.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'action=delete' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          var m = document.getElementById('hlPwdMsg');
          if (m) { m.textContent = d.message || ''; }
          if (d.ok) { setTimeout(function () { location.reload(); }, 1500); } else { pwdDel.disabled = false; }
        })
        .catch(function () { pwdDel.disabled = false; });
    });
  }
})();
