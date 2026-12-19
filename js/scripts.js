/*
 *   HotLink Dashboard — scripts de l'interface
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   Basé sur RoLinkX Dashboard de Razvan Marin YO6NAM (GPL).
 *   Contient « Simple Sidebar » de Start Bootstrap (licence MIT, mention ci-dessous).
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
/*!
 * Start Bootstrap - Simple Sidebar v6.0.3 (https://startbootstrap.com/template/simple-sidebar)
 * Copyright 2013-2021 Start Bootstrap
 * Licensed under MIT (https://github.com/StartBootstrap/startbootstrap-simple-sidebar/blob/master/LICENSE)
 */
//
// Scripts
//
window.addEventListener('DOMContentLoaded', (event) => {
  // Enable Tooltips
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl, {
      trigger: 'hover',
      html: true
    });
  });
  // Toggle the side navigation
  const sidebarToggle = document.body.querySelector('#sidebarToggle');
  if (sidebarToggle) {
    // Uncomment Below to persist sidebar toggle between refreshes
    // if (localStorage.getItem('sb|sidebar-toggle') === 'true') {
    //     document.body.classList.toggle('sb-sidenav-toggled');
    // }
    sidebarToggle.addEventListener('click', (event) => {
      event.preventDefault();
      document.body.classList.toggle('sb-sidenav-toggled');
      localStorage.setItem('sb|sidebar-toggle', document.body.classList.contains('sb-sidenav-toggled'));
    });
  }
});
/*
 *   HotLink Dashboard RNFA — création FRS077 Romuald
 *   Copyright (C) 2024 by Razvan Marin YO6NAM / www.xpander.ro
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
// Refresh selective status data
function cpuData() {
  $.ajax({
    type: 'GET',
    dataType: 'json',
    url: 'includes/status.php?cpuData',
    success: function (data) {
      $('#cpuLoad').attr('placeholder', data[0]).val('');
      $('#cpuTemp').attr('placeholder', data[1]).val('');
      if (data[2]) {
        $('#cpuTemp').addClass(data[2]);
      } else {
        $('#cpuTemp').removeClass('bg-warning text-dark');
      }
      if (data[3]) {
        $('#resvx').text('Redémarrer HotLink');
      } else {
        $('#resvx').text('Démarrer HotLink');
      }
    }
  });
}

function gpioStatus() {
  $.ajax({
    type: 'GET',
    dataType: 'json',
    url: 'includes/status.php?gpio',
    success: function (data) {
      $('#gpioRx').attr('placeholder',
      	data['rx'] === '0' ? 'RX' : 'RX').val('').css('background',
      	data['rx'] === '0' ? 'none' : 'lightgreen');
      $('#gpioTx').attr('placeholder',
      	data['tx'] === '0' ? 'TX' : '').val(data['tx'] === '0' ? '' : 'TX').css('background',
      	data['tx'] === '0' ? 'none' : 'red').css('color', data['tx'] === '0' ? '' : 'white');
      $('#gpioFan').attr('placeholder',
      	data['fan'] === '0' ? 'Ventilo' : 'Ventilo').val('').css('background',
      	data['fan'] === '0' ? 'none' : 'lightgreen');
      $('#gpioBlock').attr('placeholder',
        data['block'] === '0' ? 'Block' : 'Block').val(data['block'] === '0' ? '' : 'Block').css('background',
        data['block'] === '0' ? 'none' : 'red').css('color', data['block'] === '0' ? '' : 'white');
    }
  });
}
/*
 * jQuery stuff
 */
$(document).ready(function () {
  // Jeton CSRF : envoyé automatiquement avec chaque requête AJAX
  // (nécessite <meta name="csrf-token" content="..."> dans le <head> de la page)
  var csrfToken = $('meta[name="csrf-token"]').attr('content');
  if (csrfToken) {
    $.ajaxSetup({
      headers: { 'X-CSRF-Token': csrfToken }
    });
  }
  // Events (Talker, GPIO, CPU Stats)
  if (events && window.location.search === '') {
    var localRx = false;
    var timerInterval;
    var url = 'includes/events.php';
    var source = null;
    var lastTg = null;

    /* Un seul flux à la fois ; fermé quand l'onglet est caché (économise le HotLink) */
    function openEs() {
      if (source) {
        source.close();
      }
      source = new EventSource(url);
      source.onmessage = function (event) {
        var data;
        try { data = JSON.parse(event.data); } catch (e) { return; }
        handleEventData(data);
      };
    }
    function checkEs() {
      if (!source || source.readyState === EventSource.CLOSED) {
        if ($('#sysmsg').iziModal('getState') === 'opened' || $('#sysmsg').iziModal('getState') === 'opening') {
          $('#sysmsg').iziModal('destroy');
        }
        openEs();
      }
    }
    var hideTimer = null;
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'visible') {
        clearTimeout(hideTimer);
        checkEs();
      } else {
        // onglet caché plus de 30 s : on libère la connexion
        hideTimer = setTimeout(function () {
          if (source) { source.close(); }
        }, 30000);
      }
    });
    openEs();

    /* Talkie-walkie : au repos (1) et en émission, avec ondes (3) */
    var WK_IDLE = '<svg class="hl-wk" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 7V1.8"/><rect x="6" y="7" width="12" height="15" rx="2"/><rect x="8.5" y="9.5" width="7" height="3.8" rx=".6"/><path d="M9 16.4h6M9 19h6"/></svg>';
    var WK_TX = '<svg class="hl-wk tx" viewBox="0 0 26 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.5 7V1.8"/><rect x="5" y="7" width="11" height="15" rx="2"/><rect x="7.3" y="9.5" width="6.4" height="3.6" rx=".6"/><path d="M7.8 16.4h5.4M7.8 19h5.4"/><path class="w1" d="M18.6 4.2a4 4 0 0 1 0 5.6"/><path class="w2" d="M21.4 1.8a7.6 7.6 0 0 1 0 10.4"/></svg>';
    /* Heure du dernier passage, dans le fuseau du HotLink */
    var fmtHms;
    try {
      fmtHms = new Intl.DateTimeFormat('fr-FR', { timeZone: document.documentElement.getAttribute('data-hl-tz') || undefined, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
    } catch (e) {
      fmtHms = new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' });
    }
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

    /* Pastille TG dans « Dernier trafic » */
    function tgChip(tg) {
      return tg ? '<span class="hl-tg" title="TalkGroup">TG ' + String(tg).replace(/[^0-9]/g, '') + '</span>' : '';
    }

    function handleEventData(data) {
      if (data['rx']) {
        $('#gpioRx').attr('placeholder',
          data['rx'] === '0' ? 'RX' : 'RX').val('').css('background',
          data['rx'] === '0' ? 'none' : 'lightgreen');
        localRx = (data['rx'] === '1') ? true : false;
      }
      if (data['tx']) {
        $('#gpioTx').attr('placeholder',
          data['tx'] === '0' ? 'TX' : '').val(data['tx'] === '0' ? '' : 'TX').css('background',
          data['tx'] === '0' ? 'none' : 'red').css('color',
          data['tx'] === '0' ? '' : 'white');
      }
      if (data['fan']) {
        $('#gpioFan').attr('placeholder', data['fan'] === '0' ? 'Ventilo' : 'Ventilo').val('').css('background',
          data['fan'] === '0' ? 'none' : 'lightgreen');
      }
      if (data['block']) {
        $('#gpioBlock').attr('placeholder',
          data['block'] === '0' ? 'Block' : 'Block').val(data['block'] === '0' ? '' : 'Block').css('background',
          data['block'] === '0' ? 'none' : 'red').css('color', data['block'] === '0' ? '' : 'white');
      }
      if (data['tg'] !== undefined && data['ta'] === undefined) {
        // TG arrivé juste après le début de l'émission
        lastTg = data['tg'];
        if ($('#onair .hl-tg').length) {
          $('#onair .hl-tg').replaceWith(tgChip(lastTg));
        } else {
          $('#onair').append(tgChip(lastTg));
        }
      }
      if (data['ta'] !== undefined) {
        lastTg = (data['tg'] !== undefined) ? data['tg'] : null;
        // pour le ruban des stations (js/hotlink-extras.js)
        try { document.dispatchEvent(new CustomEvent('hl-talker', { detail: { on: data['ta'] === '1' || data['ta'] === 1, cs: String(data['tn'] || '') } })); } catch (e) {}
      }
      if (data['ta'] === '1' || data['ta'] === 1) {
        $('#onair').html(WK_TX + '<strong>' + esc(data['tn']) + '</strong>' + tgChip(lastTg) + '<span class="small" id="timerDisplay"></span>');
        $('#onair').removeClass('badge-secondary').addClass('badge-danger').css('opacity', '');
        if (localRx === true) {
          startTimer(timeOutTimer);
        }
      }
      if (data['ta'] === '0' || data['ta'] === 0) {
        var ts = '';
        var modalState = $('#sysmsg').iziModal('getState');
        if (modalState === 'opened' || modalState === 'opening') {
          $('#sysmsg').iziModal('close');
        }
        if (data['s'] !== undefined) {
          clearInterval(timerInterval);
          $('#onair').removeClass('timeOutTimerWarn');
          date = new Date(data['s'] * 1000);
          ts = isNaN(date) ? '' : fmtHms.format(date);
        }
        $('#onair').html(
          WK_IDLE + '<strong>' + esc(data['tn']) + '</strong>' + tgChip(lastTg) +
          (ts ? '<span class="hl-oa-sep">—</span><span class="hl-oa-t">' + ts + '</span>' : '')
        );
        $('#onair').removeClass('badge-danger').addClass('badge-secondary').css('opacity', '35%');
      }
      if (data['cl']) {
        $('#cpuLoad').attr('placeholder', data['cl'] + '%').val('');
      }
      if (data['ct']) {
        $('#cpuTemp').prop('placeholder', data['ct'] + '°C').val('');
        if (data['ct'] > 60) {
          $('#cpuTemp').addClass('bg-warning text-dark');
        } else {
          if ($('#cpuTemp').hasClass('bg-warning')) {
            $('#cpuTemp').removeClass('bg-warning text-dark');
          }
        }
      }
    }
  }

  function startTimer(seconds) {
    clearInterval(timerInterval);

    function updateTimerDisplay() {
      var minutes = Math.floor(seconds / 60);
      var remainingSeconds = seconds % 60;
      var timerDisplay = `${minutes}:${remainingSeconds < 10 ? '0' : ''}${remainingSeconds}`;
      $('#timerDisplay').text('[' + timerDisplay + ']');
    }
    updateTimerDisplay();
    timerInterval = setInterval(function () {
      if (seconds > 0) {
        seconds--;
        if (seconds < 10) {
          $('#onair').addClass('timeOutTimerWarn');
        }
        updateTimerDisplay();
      } else {
        $('#sysmsg').iziModal({
          title: '<h3 class="m-3 text-white text-center">Timed out!</h3>',
          width: '50vh',
          headerColor: '#941919',
          autoOpen: true,
          overlay: true
        });
      }
    }, 1000);
  }
  $('[data-bs-toggle="tooltip"]').on("click", function () {
    $(this).tooltip("hide");
  });
  $.fn.showNotice = function (data, timeOutVal) {
    $(this).iziModal('destroy');
    $(this).iziModal({
      title: data,
      icon: 'icon-check',
      headerColor: '#00af66',
      timeout: timeOutVal,
      timeoutProgressbar: true,
      transitionIn: 'fadeInUp',
      transitionOut: 'fadeOutDown',
      bottom: 0,
      autoOpen: 50,
      zindex: 1031,
      overlay: false,
    });
  };
  // SA818 Programming
  // Normalise une fréquence saisie (145,5 -> 145.5000) ; renvoie la valeur brute si illisible (le serveur la refusera)
  function saNorm(v) {
    if (v === undefined || v === null || v === '') return '';
    var f = parseFloat(String(v).replace(',', '.'));
    return isNaN(f) ? String(v) : f.toFixed(4);
  }
  // --- SA818 extras BEGIN : mémoires, résumé avant envoi, avertissements ---
  function saEl(id) {
    return document.getElementById(id);
  }
  function saFire(el) {
    if (el) {
      el.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }
  // valeur / texte de l'option sélectionnée (vide si c'est le texte « Sélectionnez une valeur »)
  function saSelVal(id) {
    var s = saEl(id);
    if (!s || s.selectedIndex < 0) return '';
    var o = s.options[s.selectedIndex];
    return (o && !o.disabled) ? o.value : '';
  }
  function saSelText(id) {
    var s = saEl(id);
    if (!s || s.selectedIndex < 0) return '';
    var o = s.options[s.selectedIndex];
    return (o && !o.disabled) ? o.text : '';
  }
  function saSetSel(id, val) {
    var s = saEl(id);
    if (!s || !val) return;
    s.value = val;
    if (s.value === val) saFire(s);
  }
  function saCt(id) {
    var t = saSelText(id);
    if (t === '') return 'non défini';
    return (t === 'Aucune') ? t : t + ' Hz';
  }
  function saFreqNum(s) {
    var n = parseFloat(String(s || '').replace(',', '.'));
    return isNaN(n) ? null : n;
  }
  // État actuel du formulaire
  function saState() {
    var same = saEl('sa_same') ? saEl('sa_same').checked : true;
    var inp = saEl('sa_freq_in');
    var txi = saEl('sa_freq_tx');
    return {
      band: (saEl('sa_band_v') && saEl('sa_band_v').checked) ? 'VHF' : 'UHF',
      rx: saNorm(inp ? inp.value : '') || saSelVal('sa_grp'),
      tx: same ? '' : saNorm(txi ? txi.value : ''),
      same: same,
      dev: saSelVal('sa_dev'),
      ctcssRx: saSelVal('sa_tpl_rx'),
      ctcssTx: saSelVal('sa_tpl_tx'),
      sql: saSelVal('sa_sql')
    };
  }
  // Bandes où l'émission est normalement possible : radioamateur 144-146 et 430-440 MHz (France / Région 1), PMR446
  function saTxAllowed(f) {
    return (f >= 144 && f <= 146) || (f >= 430 && f <= 440) || (f >= 446 && f <= 446.2);
  }
  // Avertissements : [{lvl: 'warning'|'info', t: texte}]
  function saWarnList() {
    var st = saState();
    var out = [];
    var txs = st.tx || st.rx;
    var f = saFreqNum(txs);
    if (f !== null && !saTxAllowed(f)) {
      out.push({
        lvl: 'warning',
        t: 'TX ' + f.toFixed(4) + ' MHz hors des bandes radioamateur (144-146 / 430-440 MHz) et PMR446 : émission probablement non autorisée. Vérifie ta licence et la réglementation.'
      });
    }
    if (st.ctcssRx !== '' && st.ctcssTx !== '' && st.ctcssRx !== st.ctcssTx) {
      out.push({
        lvl: 'info',
        t: 'CTCSS différents : RX ' + saCt('sa_tpl_rx') + ' / TX ' + saCt('sa_tpl_tx') + ' (normal sur certains relais, sinon à vérifier).'
      });
    }
    return out;
  }
  function saWarn() {
    var box = saEl('sa_warn');
    if (!box) return;
    var html = '';
    saWarnList().forEach(function (w) {
      html += '<div class="alert alert-' + w.lvl + ' small py-1 mb-1">' + (w.lvl === 'warning' ? '⚠ ' : 'ℹ ') + w.t + '</div>';
    });
    box.innerHTML = html;
  }
  // Résumé affiché avant l'envoi
  function saSummary() {
    var st = saState();
    var L = [];
    var missing = (st.dev === '' || st.ctcssRx === '' || st.ctcssTx === '' || st.sql === '' || st.sql === '0');
    if (st.rx) {
      var txs = st.tx || st.rx;
      var rn = saFreqNum(st.rx);
      var tn = saFreqNum(txs);
      L.push('Bande : ' + st.band);
      L.push('RX : ' + st.rx + ' MHz');
      if (!st.tx || st.tx === st.rx) {
        L.push('TX : ' + txs + ' MHz (identique à RX)');
      } else {
        var d = (rn !== null && tn !== null) ? Math.round((tn - rn) * 1e6) / 1e6 : null;
        L.push('TX : ' + txs + ' MHz' + (d === null ? '' : ' (décalage ' + (d > 0 ? '+' : '−') + String(parseFloat(Math.abs(d).toFixed(4))).replace('.', ',') + ' MHz)'));
      }
      L.push('Mode : ' + (saSelText('sa_dev') || 'non défini'));
      L.push('CTCSS RX : ' + saCt('sa_tpl_rx') + ' | CTCSS TX : ' + saCt('sa_tpl_tx'));
      L.push('Squelch : ' + (saSelText('sa_sql') || 'non défini'));
    } else {
      L.push('Fréquence : inchangée');
    }
    L.push('Volume : ' + (saSelText('sa_vol') || 'Aucun changement'));
    L.push('Filtre : ' + (saSelText('sa_flt') || 'Aucun changement'));
    var w = saWarnList();
    if (st.rx && missing) {
      w.push({
        lvl: 'warning',
        t: 'Mode, CTCSS ou squelch non choisi (le squelch 0 compte comme non choisi) : la fréquence ne sera pas envoyée au module.'
      });
    }
    if (w.length) {
      L.push('');
      w.forEach(function (x) {
        L.push((x.lvl === 'warning' ? '⚠ ' : 'ℹ ') + x.t);
      });
    }
    return 'Programmer le module SA818 / SA868 ?\n\n' + L.join('\n');
  }
  // Mémoires nommées (stockées dans ce navigateur)
  var SA_MEM_KEY = 'sa818_mems';
  function saMemRead() {
    try {
      var a = JSON.parse(localStorage.getItem(SA_MEM_KEY) || '[]');
      return Array.isArray(a) ? a : [];
    } catch (e) {
      return [];
    }
  }
  function saMemWrite(list) {
    try {
      localStorage.setItem(SA_MEM_KEY, JSON.stringify(list));
      return true;
    } catch (e) {
      return false;
    }
  }
  function saMemIndex(list, name) {
    var idx = -1;
    list.forEach(function (m, k) {
      if (m && m.name === name) idx = k;
    });
    return idx;
  }
  function saMemRefresh(selected) {
    var s = saEl('sa_mem');
    if (!s) return;
    var list = saMemRead().filter(function (m) {
      return m && typeof m.name === 'string';
    }).sort(function (a, b) {
      return a.name.localeCompare(b.name);
    });
    s.innerHTML = '';
    var o0 = document.createElement('option');
    o0.value = '';
    o0.text = list.length ? '— Choisir une mémoire —' : '— Aucune mémoire —';
    s.add(o0);
    list.forEach(function (m) {
      var o = document.createElement('option');
      o.value = m.name;
      o.text = m.name;
      s.add(o);
    });
    if (selected) s.value = selected;
  }
  function saMemSave() {
    var inp = saEl('sa_mem_name');
    var name = (inp.value || '').trim();
    if (!name) {
      alert('Donne un nom à la mémoire.');
      inp.focus();
      return;
    }
    if ((saEl('sa_freq_in') && saEl('sa_freq_in').classList.contains('is-invalid')) || (saEl('sa_freq_tx') && saEl('sa_freq_tx').classList.contains('is-invalid'))) {
      alert('Corrige les fréquences en rouge avant d’enregistrer.');
      return;
    }
    var st = saState();
    if (!st.rx) {
      alert('Saisis d’abord une fréquence RX.');
      return;
    }
    var list = saMemRead();
    var i = saMemIndex(list, name);
    if (i >= 0 && !confirm('La mémoire « ' + name + ' » existe déjà. La remplacer ?')) return;
    if (i >= 0) list[i] = { name: name, st: st };
    else list.push({ name: name, st: st });
    if (!saMemWrite(list)) {
      alert('Impossible d’enregistrer : le stockage du navigateur est indisponible.');
      return;
    }
    saMemRefresh(name);
    inp.value = '';
  }
  function saMemLoad() {
    var s = saEl('sa_mem');
    if (!s || !s.value) return;
    var list = saMemRead();
    var i = saMemIndex(list, s.value);
    if (i < 0) return;
    var st = list[i].st || {};
    var u = saEl('sa_band_u');
    var v = saEl('sa_band_v');
    var wantV = (st.band === 'VHF');
    v.checked = wantV;
    u.checked = !wantV;
    saFire(wantV ? v : u);
    var rx = saEl('sa_freq_in');
    rx.value = st.rx || '';
    saFire(rx);
    var same = saEl('sa_same');
    same.checked = !!st.same || !st.tx;
    saFire(same);
    if (!same.checked) {
      var tx = saEl('sa_freq_tx');
      tx.value = st.tx;
      saFire(tx);
    }
    saSetSel('sa_dev', st.dev);
    saSetSel('sa_tpl_rx', st.ctcssRx);
    saSetSel('sa_tpl_tx', st.ctcssTx);
    saSetSel('sa_sql', st.sql);
    saWarn();
  }
  function saMemDelete() {
    var s = saEl('sa_mem');
    if (!s || !s.value) return;
    var name = s.value;
    if (!confirm('Supprimer la mémoire « ' + name + ' » ?')) return;
    saMemWrite(saMemRead().filter(function (m) {
      return m && m.name !== name;
    }));
    saMemRefresh();
  }
  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || !t.closest) return;
    if (t.closest('#sa_mem_save')) saMemSave();
    else if (t.closest('#sa_mem_load')) saMemLoad();
    else if (t.closest('#sa_mem_del')) saMemDelete();
    if (t.closest('#sa_helper')) setTimeout(saWarn, 0);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && e.target && e.target.id === 'sa_mem_name') {
      e.preventDefault();
      saMemSave();
    }
  });
  ['input', 'change'].forEach(function (ev) {
    document.addEventListener(ev, function (e) {
      var t = e.target;
      if (!t || !t.closest) return;
      if (t.closest('#sa_helper') || t.id === 'sa_tpl_rx' || t.id === 'sa_tpl_tx') setTimeout(saWarn, 0);
    });
  });
  saMemRefresh();
  saWarn();
  // --- SA818 extras END ---
  $("#sa_grp").select2({
    theme: "bootstrap-5"
  });
  $('#sa_grp').parent('div').children('span').children('span').children('span').css('height', ' calc(3.5rem + 2px)');
  $('#sa_grp').parent('div').children('span').children('span').children('span').children('span').css('margin-top', '18px');
  $('#sa_grp').parent('div').find('label').css('z-index', '1');
  $('#programm').click(function () {
    // Contrôle + résumé avant l'envoi au module
    if (saEl('sa_freq_in')) {
      if ($('#sa_freq_in').hasClass('is-invalid') || $('#sa_freq_tx').hasClass('is-invalid')) {
        alert('Corrige les fréquences en rouge avant d’envoyer.');
        return;
      }
      if (!confirm(saSummary())) {
        return;
      }
    }
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $('#sysmsg').iziModal('destroy');
    $('#sysmsg').iziModal({
      title: 'Envoi des données, veuillez patienter...',
      width: '55vh',
      icon: 'icon-warning',
      headerColor: '#941919',
      autoOpen: 5,
      closeOnEscape: false,
      closeButton: false,
      overlayClose: false,
      overlay: true,
    });
    $.ajax({
      type: 'POST',
      url: 'ajax/trx.php',
      data: {
        grp: saNorm($('#sa_freq_in').val()) || $('#sa_grp').val(),
        grp_tx: ($('#sa_same').prop('checked') ? '' : saNorm($('#sa_freq_tx').val())),
        band: $('input[name="sa_band"]:checked').val(),
        dev: $('#sa_dev').val(),
        tpl_rx: $('#sa_tpl_rx').val(),
        tpl_tx: $('#sa_tpl_tx').val(),
        sql: $('#sa_sql').val(),
        vol: $('#sa_vol').val(),
        flt: $('#sa_flt').val(),
      },
      success: function (data) {
        if (data) {
          $('#sysmsg').iziModal('destroy');
          $('#programm').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice(data, 3500);
          setTimeout(function () {
            location.reload();
          }, 10000);
        }
      }
    });
  });
  // SVXLink restore config
  $('#restore').click(function () {
    if (confirm("Are you sure you want to restore to defaults? This action cannot be undone.")) {
      $(this).prop('disabled', true).fadeTo('fast', 0.15);
      $.ajax({
        type: 'POST',
        url: 'ajax/svx.php',
        data: {
          restore: true
        },
        success: function (data) {
          if (data) {
            $('#restore').prop('disabled', false).fadeTo('fast', 1);
            $('#sysmsg').showNotice(data, 3000);
            setTimeout(function () {
              location.reload(true);
            }, 3500);
          }
        }
      });
    }
  });
  // SVXLink config
  $('#savesvxcfg').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    var formData = {};
    $('[id^="svx_"]').each(function () {
      var id = $(this).attr('id');
      var paramName = id.substring(4);
      formData[paramName] = $(this).val();
    });
    $.ajax({
      type: 'POST',
      url: 'ajax/svx.php',
      data: formData,
      success: function (data) {
        if (data) {
          $('#savesvxcfg').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice(data, 3000);
          setTimeout(function () {
            location.reload(true);
          }, 5000);
        }
      }
    });
  });
  // Code DTMF du profil : automatique ou personnalisé (8 + 1 à 3 chiffres)
  $('#hlPdcMode').on('change', function () {
    var perso = $(this).val() === 'perso';
    $('.hl-pdc-perso').prop('hidden', !perso);
    if (!perso) { $('#svx_pdc').val(''); }
    var next = $('#hlPdcHelp').data('next');
    $('#hlPdcHelp').html(perso
      ? 'Tapez les chiffres après le <b>9</b> (1 à 3 chiffres) : par ex. <b>2</b> donne le code <b>92#</b>. Réservés : 93, 939, 97, 98.'
      : 'Automatique : ce profil recevra le code <b>' + next + '#</b> (un profil existant garde le sien). Depuis la radio, tapez le code pour passer sur ce profil.');
    if (perso) { $('#svx_pdc').trigger('focus'); }
  });
  $('#svx_pdc').on('input', function () {
    var v = $(this).val().replace(/\D/g, '').slice(0, 3);
    $(this).val(v);
    if (v) {
      var c = '9' + v;
      $('#hlPdcHelp').html(['93', '939', '97', '98'].indexOf(c) >= 0
        ? 'Le code <b>' + c + '#</b> est réservé à une fonction du HotLink : choisissez-en un autre.'
        : 'Le profil aura le code <b>' + c + '#</b> (vérifié à l’enregistrement).');
    }
  });
  // SVXLink delete profile
  $('#delsvxprofile').click(function () {
    if (!$('#svx_spn').val()) { return; }
    if (confirm('Supprimer le profil « ' + $('#svx_spn option:selected').text().split(' — ')[0] + ' » ?')) {
      $.ajax({
        type: 'POST',
        url: 'ajax/svx.php',
        data: {
          prd: $('#svx_spn').val()
        },
        success: function (data) {
          if (data) {
            $('#sysmsg').showNotice(data, 2000);
            setTimeout(function () {
              location.reload(true);
            }, 3000);
          }
        }
      });
    }
  });
  // Load selected SVX profile and populate fields
  $('#svx_spn').on('change', function (event) {
    var selection = $('#svx_spn').val();
    if (selection) {
      $.ajax({
        type: 'GET',
        url: 'ajax/svx.php',
        data: {
          lpn: selection
        },
        success: function (data) {
          if (data) {
            var autoConnect = $('#autoConnect').val();
            var profile = jQuery.parseJSON(data);
            $('#svx_prn').val(selection.split('.').slice(0, -1).join());
            if (profile.dtmf) {
              $('#hlPdcMode').val('auto').trigger('change');
              $('#hlPdcHelp').html('Ce profil garde son code <b>' + String(profile.dtmf).replace(/\D/g, '') + '#</b>. Choisissez « Personnalisé » pour le changer.');
            }
            $('#svx_ref').val(profile.reflector);
            $('#svx_prt').val(profile.port);
            $('#svx_cal').val(profile.callsign);
            $('#svx_key').val(profile.key);
            $('#svx_clb').val(profile.beacon);
            $('#svx_tip').val(profile.type);
            if (typeof profile.bitrate !== 'undefined') {
              $('#svx_cbr').val(profile.bitrate)
            }
            if (typeof profile.rogerBeep !== 'undefined') {
              $('#svx_rgr').val(profile.rogerBeep)
            }
            if (typeof profile.shortIdent !== 'undefined') {
              $('#svx_sid').val(profile.shortIdent)
            }
            if (typeof profile.longIdent !== 'undefined') {
              $('#svx_lid').val(profile.longIdent)
            }
            if (typeof profile.connectionStatus !== 'undefined') {
              $('#svx_acs').val(profile.connectionStatus)
            }
            if (typeof profile.connectionStatus !== 'undefined') {
              $('#svx_dtg').val(profile.defaultTg)
            }
            if (autoConnect === 'true') {
              $('#sysmsg').showNotice('Profil chargé !<br/>Connexion automatique en cours...', 3000);
              $('#savesvxcfg').trigger('click');
              return true;
            }
            $('#sysmsg').showNotice('Profil chargé !<br/>Cliquez sur <b>Sauvegarder</b> pour l’appliquer', 3000);
          }
        }
      });
    }
  });

  // Retrieve EchoLink public proxy list (available servers)
  $('#svx_el_pxtype').on('change', function(event) {
    var selection = $('#svx_el_pxtype').val();
    if (selection == 1) {
      $.ajax({
        type: 'GET',
        url: 'ajax/svx.php',
        data: { getProxyList: selection },
        success: function(data) {
          if (data) {
            var jsonData = JSON.parse(data);
            if (Array.isArray(jsonData)) {
              var select = $('<select>', {
                id: 'svx_el_pxsrv',
                class: 'form-select'
              });
              $('#proxyInputContainer').empty().append(
                $('<span>', {
                  class: 'input-group-text',
                  style: 'width: 8rem;',
                  text: 'Proxy Address'
                }),
                select
              );
              jsonData.forEach(function(item) {
                select.append($('<option>', {
                  value: item,
                  text: item
                }));
              });
              $('#svx_el_pxp').val('8100');
              $('#svx_el_pxpw').val('PUBLIC');
              $('#sysmsg').showNotice('Liste des proxys chargée !<br/>Choisissez un serveur dans la liste', 3000);
            }
          }
        }
      });
    } else if (selection == 0) {
      $('#proxyInputContainer').empty().append($('<span>', {
          class: 'input-group-text',
          style: 'width: 8rem;',
          text: 'Proxy Address'
        }),
        `<input id="svx_el_pxsrv" type="text" class="form-control" placeholder="the.proxy.server" aria-label="Proxy Address" aria-describedby="inputGroup-sizing-sm">`);
    }
  });

  // SVXLink and EchoLink Show/Hide password
  $("#show_hide").on('click', function (event) {
    togglePwd('#svx_key');
  });
  $("#show_hide_el").on('click', function (event) {
    togglePwd('#svx_el_pwd');
  });
  function togglePwd(selector) {
    var passwordField = $(selector);
    var passwordType = passwordField.attr("type");

    if (passwordType === "text") {
      passwordField.attr('type', 'password');
      $(selector + '_show_hide i').toggleClass("icon-visibility icon-visibility_off");
    } else if (passwordType === "password") {
      passwordField.attr('type', 'text');
      $(selector + '_show_hide i').toggleClass("icon-visibility icon-visibility_off");
    }
  }

  // APRS/Direwolf config
  $('#saveaprscfg').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/aprs.php',
      data: {
        service: $('#aprs_service').val(),
        callsign: $('#aprs_callsign').val(),
        comment: $('#aprs_comment').val(),
        temp: $('#aprs_temp').val(),
        symbol: $('#aprs_symbol').val(),
        server: $('#aprs_server').val(),
        report: $('#aprs_report').val(),
      },
      success: function (data) {
        if (data) {
          $('#saveaprscfg').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice(data, 3000);
          setTimeout(function () {
            location.reload(true);
          }, 5000);
        }
      }
    });
  });
  // WiFi config
  $('#savewifi').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/wifi.php',
      data: {
        wn1: $('#wlan_network_1').val(),
        wk1: $('#wlan_authkey_1').val(),
        wn2: $('#wlan_network_2').val(),
        wk2: $('#wlan_authkey_2').val(),
        wn3: $('#wlan_network_3').val(),
        wk3: $('#wlan_authkey_3').val(),
        wn4: $('#wlan_network_4').val(),
        wk4: $('#wlan_authkey_4').val(),
        // 5e emplacement géré par wifi.php (champs vides si absents de la page)
        wn5: $('#wlan_network_5').val() || '',
        wk5: $('#wlan_authkey_5').val() || ''
      },
      success: function (data) {
        if (data) {
          $('#savewifi').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice(data, 3000);
          if (data.match(/enregistr/)) {
            setTimeout(function () {
              location.reload(true);
            }, 3200);
          }
        }
      },
      error: function (xhr) {
        $('#savewifi').prop('disabled', false).fadeTo('fast', 1);
        $('#sysmsg').showNotice(xhr.responseText || 'Erreur de communication avec ajax/wifi.php', 4000);
      }
    });
  });
  // WiFi : suppression d'un réseau enregistré (bouton « Supprimer » de chaque emplacement)
  $(document).on('click', '.wifiDel', function () {
    var btn = $(this);
    var slot = parseInt(btn.data('slot'), 10);
    var name = btn.data('name') || ('réseau ' + slot);
    if (!slot) {
      return;
    }
    var msg = 'Supprimer le réseau « ' + name + ' » ?';
    if (String(btn.data('active')) === '1') {
      msg += '\n\nAttention : c\'est le réseau actuellement connecté, la connexion au dashboard peut être coupée.';
    }
    if (!confirm(msg)) {
      return;
    }
    btn.prop('disabled', true);
    var payload = {};
    payload['wn' + slot] = '-';
    $.ajax({
      type: 'POST',
      url: 'ajax/wifi.php',
      data: payload,
      success: function (data) {
        $('#sysmsg').showNotice(data || 'Réseau supprimé', 3000);
        if (data && data.match(/enregistr/)) {
          setTimeout(function () {
            location.reload(true);
          }, 3200);
        } else {
          btn.prop('disabled', false);
        }
      },
      error: function (xhr) {
        btn.prop('disabled', false);
        $('#sysmsg').showNotice(xhr.responseText || 'Erreur de communication avec ajax/wifi.php', 4000);
      }
    });
  });
  // Power Off OS
  $('#halt').click(function () {
    if (confirm("Êtes-vous sûr de vouloir éteindre l'appareil ?")) {
      $(this).prop('disabled', true).fadeTo('fast', 0.15);
      $.ajax({
        type: 'POST',
        url: 'ajax/sys.php',
        data: {
          halt: 1
        }
      });
    }
  });
  // Reboot OS
  $('#reboot').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        reboot: 1
      }
    });
  });
  // WPS (Push Button) : connexion Wi-Fi automatique
  var wpsPoll = null;
  function wpsStop() {
    if (wpsPoll) {
      clearInterval(wpsPoll);
      wpsPoll = null;
    }
    $('#wpsStart').prop('disabled', false).fadeTo('fast', 1);
    $('#wpsCancel').hide();
  }
  function wpsMsg(cls, txt) {
    $('#wpsStatus').removeClass('alert-secondary alert-info alert-success alert-danger alert-warning')
      .addClass('alert-' + cls).text(txt).show();
  }
  function wpsCheck() {
    $.ajax({
      type: 'POST',
      dataType: 'json',
      url: 'ajax/wps.php',
      data: { action: 'status' },
      success: function (d) {
        if (d.state === 'pending') {
          wpsMsg('info', 'Appuyez maintenant sur le bouton WPS de votre box… (' + d.remaining + ' s restantes)');
        } else if (d.state === 'success') {
          wpsStop();
          if (d.saved === false) {
            // Connecté mais réseau non enregistré (save_config a échoué) : on affiche l'avertissement sans recharger
            wpsMsg('warning', d.msg);
            return;
          }
          wpsMsg('success', d.msg);
          $('#sysmsg').showNotice(d.msg, 3000);
          setTimeout(function () {
            location.reload(true);
          }, 3500);
        } else if (d.state === 'timeout' || d.state === 'error') {
          wpsStop();
          wpsMsg('danger', d.msg || 'Erreur WPS');
        } else {
          wpsStop();
        }
      },
      error: function () {
        // la connexion peut se couper brièvement pendant le changement de réseau : on réessaie au prochain tour
        wpsMsg('warning', 'Connexion en cours, patientez…');
      }
    });
  }
  $('#wpsStart').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    wpsMsg('info', 'Démarrage du WPS…');
    $.ajax({
      type: 'POST',
      dataType: 'json',
      url: 'ajax/wps.php',
      data: { action: 'start' },
      success: function (d) {
        if (d.state === 'pending') {
          $('#wpsCancel').show();
          wpsMsg('info', 'Appuyez maintenant sur le bouton WPS de votre box…');
          wpsPoll = setInterval(wpsCheck, 3000);
        } else {
          wpsStop();
          wpsMsg('danger', d.msg || 'Impossible de lancer le WPS');
        }
      },
      error: function (xhr) {
        wpsStop();
        var m = 'Erreur de communication avec ajax/wps.php';
        if (xhr.responseJSON && xhr.responseJSON.msg) {
          m = xhr.responseJSON.msg;
        }
        wpsMsg('danger', m);
      }
    });
  });
  $('#wpsCancel').click(function () {
    $.ajax({
      type: 'POST',
      dataType: 'json',
      url: 'ajax/wps.php',
      data: { action: 'cancel' },
      complete: function () {
        wpsStop();
        wpsMsg('secondary', 'WPS annulé');
      }
    });
  });
  // Restart Wi-Fi
  $('#rewifi').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        rewifi: 1
      },
      success: function (data) {
        if (data) {
          $('#rewifi').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice('Interface Wi-Fi rechargée', 3000);
          setTimeout(function() {
            location.reload(true);
          }, 3200);
        }
      }
    });
  });
  // Restart SVXLink service
  $('#resvx').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        resvx: 1
      },
      success: function (data) {
        if (data == true) {
          $('#resvx').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice('HotLink a été redémarré.', 3000);
          setTimeout(function () {
            $('#svxStatus').load('includes/status.php?svxStatus');
            $('#refContainer').load('includes/status.php?svxReflector');
          }, 1500);
        }
      }
    });
  });
  // Stop SVXLink service
  $('#endsvx').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        endsvx: 1
      },
      success: function (data) {
        if (data == true) {
          $('#endsvx').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice('HotLink a été arrêté.', 3000);
          setTimeout(function () {
            $('#svxStatus').load('includes/status.php?svxStatus');
            $('#refContainer').load('includes/status.php?svxReflector');
          }, 1500);
        }
      }
    });
  });
  $('#switchHostName').click(function() {
    if (confirm("Etes-vous sûr de vouloir modifier le nom d'hôte ? Cette action peut nécessiter un redémarrage du système..")) {
      $(this).prop('disabled', true).fadeTo('fast', 0.15);
      $.ajax({
        type: 'POST',
        url: 'ajax/sys.php',
        data: {
          switchHostName: 1
        },
        success: function(data) {
          if (data) {
            $('#switchHostName').prop('disabled', false).fadeTo('fast', 1);
            $('#sysmsg').showNotice(data, 3000);
            if (data.match(/reboot/)) {
              setTimeout(function() {
                location.reload(true);
              }, 3200);
            }
          }
        }
      });
    }
  });
  // Latency check
  $('#latencyCheck').click(function () {
    $(this).html('<span role="status" class="spinner-border spinner-border-sm mx-2"></span>Attendez svp...');
    $('#latencyCheck').prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        latencyCheck: 1
      },
      success: function (data) {
        if (data) {
          try {
            networkData = JSON.parse(data);
          } catch (error) {
            $('#latencyCheck').prop('disabled', false).fadeTo('fast', 1, function () {
              $('#sysmsg').showNotice(data, 3000);
              $(this).html('<i class="icon-timer px-2" aria-hidden="true"></i>Run test');
            });
            return;
          }
          // Check if returned data is incomplete
          if (Object.keys(networkData).length < 5 || networkData[0] == null || networkData[1] == null || networkData[2] == null || networkData[3] == null || networkData[4] == null) {
            $('#latencyCheck').prop('disabled', false).fadeTo('fast', 1, function () {
              $('#sysmsg').showNotice('Données incomplètes reçues<br/>Réessayez dans 30 secondes', 3000);
              $(this).html('<i class="icon-timer px-2" aria-hidden="true"></i>Run test');
            });
            return;
          }
          var tcpBandwidth = networkData[0].match(/(\S+)\s(\MB|KB)/);
          validate('#tcp_bw', tcpBandwidth, 1)
          var tcpLatency = networkData[1].match(/(\S+)\s(\S+)/);
          validate('#tcp_lat', tcpLatency, 2)
          var udpTxBandwidth = networkData[2].match(/(\S+)\s(\MB|KB)/);
          validate('#udp_sbw', udpTxBandwidth, 1)
          var udpRxBandwidth = networkData[3].match(/(\S+)\s(\MB|KB)/);
          validate('#udp_rbw', udpRxBandwidth, 1)
          var udpLatency = networkData[4].match(/(\S+)\s(\S+)/);
          validate('#udp_lat', udpLatency, 2)
          $('#tcp_bw').val(networkData[0]);
          $('#tcp_lat').val(networkData[1]);
          $('#udp_sbw').val(networkData[2]);
          $('#udp_rbw').val(networkData[3]);
          $('#udp_lat').val(networkData[4]);
          $('#latencyCheck').prop('disabled', false).fadeTo('fast', 1, function () {
            $(this).html('<i class="icon-timer px-2" aria-hidden="true"></i>Run test');
            $('#sysmsg').showNotice('Terminé avec succès', 3000);
          });
        }
      }
    });

    function validate(container, data, type) {
      var status = [];
      status['ok'] = 'bg-success text-white'
      status['limit'] = 'bg-warning text-dark'
      status['bad'] = 'bg-danger text-white'
      switch (type) {
      case 1:
        if (data[2] == 'KB') {
          if (data[1] < 350) {
            $(container).addClass(status['bad']);
          } else if (data[1] >= 350 && data[1] <= 500) {
            $(container).addClass(status['limit']);
          } else {
            $(container).addClass(status['ok']);
          }
        } else {
          $(container).addClass(status['ok']);
        }
        break;
      case 2:
        if (data[2] == 'ms') {
          if (data[1] > 150) {
            $(container).addClass(status['bad']);
          } else if (data[1] >= 100 && data[1] <= 150) {
            $(container).addClass(status['limit']);
          } else {
            $(container).addClass(status['ok']);
          }
        } else {
          $(container).addClass(status['bad']);
        }
        break;
      default:
        return;
      }
    }
  });
  // Switch file system state (RW <-> RO)
  $('#changeFS').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        changeFS: $('#changeFS').val()
      },
      success: function (data) {
        if (data) {
          $('#changeFS').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice(data, 3000);
          setTimeout(function () {
            location.reload();
          }, 3200);
        }
      }
    });
  });
  // Expand file system
  $('#expandFS').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    $('#sysmsg').iziModal('destroy');
    $('#sysmsg').iziModal({
      title: 'Extension du système de fichiers !<br/>Cela peut prendre quelques minutes...',
      width: '40vh',
      icon: 'icon-warning',
      headerColor: '#941919',
      autoOpen: 5,
      timeout: 120000,
      timeoutProgressbar: true,
      closeOnEscape: false,
      closeButton: false,
      overlayClose: false,
      overlay: true,
    });
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        expandFS: 1
      },
      success: function (data) {
        if (data) {
          $('#expandFS').prop('disabled', false).fadeTo('fast', 1);
          $('#sysmsg').showNotice(data, 3000);
          setTimeout(function () {
            location.reload();
          }, 4000);
        }
      }
    });
  });
  // Update Dashboard
  $('#updateDash').click(function () {
    $(this).text("S'il vous plaît, attendez...");
    $('#cfgSave, #updateDash, #updateRoLink').prop('disabled', true).fadeTo('fast', 0.15);
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        updateDash: 1
      },
      success: function (data) {
        if (data) {
          $('#sysmsg').showNotice(data, 3000);
          $('#cfgSave, #updateDash, #updateRoLink').prop('disabled', false).fadeTo('fast', 1)
          setTimeout(function () {
            location.reload();
          }, 4000);
        }
      }
    });
  });
  // Download voices
  $('#getVoices').click(function () {
    $('#sysmsg').iziModal('destroy');
    $('#sysmsg').iziModal({
      title: 'Téléchargement, veuillez patienter !<br/>Cela peut prendre quelques minutes...',
      width: '40vh',
      icon: 'icon-warning',
      headerColor: '#941919',
      autoOpen: 5,
      timeout: 120000,
      timeoutProgressbar: true,
      closeOnEscape: false,
      closeButton: false,
      overlayClose: false,
      overlay: true,
    });
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        getVoices: 1
      },
      success: function (data) {
        if (data) {
          $('#sysmsg').showNotice(data, 3000)
          setTimeout(function () {
            location.reload(true);
          }, 5000);
        }
      }
    });
  });
  // RoLink update
  $('#updateRoLink').click(function () {
    $('#cfgSave, #updateDash, #updateRoLink').prop('disabled', true).fadeTo('fast', 0.15);
    $('#sysmsg').iziModal('destroy');
    $('#sysmsg').iziModal({
      title: 'Mise à jour, veuillez patienter !<br/>Cela peut prendre quelques minutes...',
      width: '40vh',
      icon: 'icon-warning',
      headerColor: '#941919',
      autoOpen: 5,
      timeout: 120000,
      timeoutProgressbar: true,
      closeOnEscape: false,
      closeButton: false,
      overlayClose: false,
      overlay: true,
    });
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        updateRoLink: 1
      },
      success: function (data) {
        if (data) {
          $('#sysmsg').showNotice(data, 3000)
          $('#cfgSave, #updateDash, #updateRoLink').prop('disabled', false).fadeTo('fast', 1)
          setTimeout(function () {
            window.location.href = "/rolink";
          }, 5000);
        }
      }
    });
  });
  // Make Read-only
  $('#makeRO').click(function () {
    $('#sysmsg').iziModal('destroy');
    $('#sysmsg').iziModal({
      title: 'Traitement en cours, veuillez patienter...',
      width: '40vh',
      icon: 'icon-warning',
      headerColor: '#941919',
      autoOpen: 5,
      timeout: 75000,
      timeoutProgressbar: true,
      closeOnEscape: false,
      closeButton: false,
      overlayClose: false,
      overlay: true,
    });
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        makeRO: 1
      },
      success: function (data) {
        if (data) {
          $('#sysmsg').showNotice(data, 3000);
          $('#makeRO').unbind().prop('innerText', 'Click me to reboot!').prop('id', 'reboot');
          var rebootNow = setInterval(blinkMyButton, 1000);

          function blinkMyButton() {
            $('#reboot').fadeOut().fadeIn();
          }
          $('#reboot').click(function () {
            $('#reboot').hide();
            clearInterval(rebootNow);
            $.ajax({
              type: 'POST',
              url: 'ajax/sys.php',
              data: {
                reboot: 1
              }
            });
          });
        }
      }
    });
  });
  // Configuration values
  $('#cfgSave').click(function () {
    $(this).prop('disabled', true).fadeTo('fast', 0.15);
    setTimeout(function () {
      $('#cfgSave').prop('disabled', false).fadeTo('fast', 1);
    }, 3000);
    $.ajax({
      type: 'POST',
      url: 'ajax/sys.php',
      data: {
        cfgPttPin: $('#cfgPttPin').val(),
        cfgTty: $('#cfgTty').val(),
        cfgHostname: $('#cfgHostname').prop('checked'),
        cfgUptime: $('#cfgUptime').prop('checked'),
        cfgCpuStats: $('#cfgCpuStats').prop('checked'),
        cfgPublicIp: $('#cfgPublicIp').prop('checked'),
        cfgSsid: $('#cfgSsid').prop('checked'),
        cfgNetworking: $('#cfgNetworking').prop('checked'),
        cfgSvxStatus: $('#cfgSvxStatus').prop('checked'),
        cfgRefNodes: $('#cfgRefNodes').prop('checked'),
        cfgCallsign: $('#cfgCallsign').prop('checked'),
        cfgDTMF: $('#cfgDTMF').prop('checked'),
        cfgKernel: $('#cfgKernel').prop('checked'),
        cfgDetectSa: $('#cfgDetectSa').prop('checked'),
        cfgFreeSpace: $('#cfgFreeSpace').prop('checked'),
        cfgTempOffset: $('#cfgTempOffset').prop('checked'),
        cfgNetAlert: $('#cfgNetAlert').prop('checked'),
        cfgAutoConnect: $('#cfgAutoConnect').val(),
        accessPassword: $('#accessPassword').val(),
        timezone: $('#timezone').val(),
      },
      success: function (data) {
        if (data) {
          $('#sysmsg').showNotice(data, 3000);
          setTimeout(function () {
            location.reload(true);
          }, 3200);
        }
      }
    });
  });
  // DTMF Sender
  $('button[id^="sendDTMF"]').click(function () {
    var bcID = $(this).attr('id');
    var bcIDVal = $(this).attr('value');
    $('#' + bcID).prop('disabled', true).fadeTo('fast', 0.15);
    setTimeout(function () {
      $('#' + bcID).prop('disabled', false).fadeTo('fast', 1);
    }, 500);
    if (bcIDVal != undefined) {
      var dtmfData = bcIDVal;
    } else {
      var dtmfData = $('#dtmfCommand').val();
    }
    if (!dtmfData) return;
    $.ajax({
      type: 'POST',
      url: 'ajax/svx.php',
      data: {
        dtmfCommand: dtmfData
      },
      success: function (data) {
        if (data) {
          $('#dtmfConsole').fadeIn('fast').append(data + '<br/>');
        }
      }
    });
  });
  // Mixer control
  $(function () {
    var prevValue = 0;
    $(document).on('input change', 'input[id^="vac_"]', function () {
      var volumeSlider = $(this).attr('id');
      $('#' + volumeSlider + 'cv').html('(' + $(this).val() + '%)');
    });
    // mouse down to check for previous value
    $('input[id^="vac_"]').on('mousedown touchstart', function (e) {
      var volumeSlider = $(this).attr('id');
      var prevValue = $(this).val();
    });
    // mouse up when the mouse up from the slider with end value
    $('input[id^="vac_"]').on('mouseup touchend', function () {
      var volumeSlider = $(this).attr('id');
      var newValue = $(this).val();
      if (newValue !== prevValue) {
        $('#' + volumeSlider + 'cv').html('(' + $(this).val() + '%)');
        $.ajax({
          type: 'POST',
          url: 'ajax/sys.php',
          data: {
            mctrl: volumeSlider,
            mval: newValue
          },
          success: function (data) {},
        });
      }
    });
  });
  // Mic1 Boost enable
  $(document).bind('keypress', function (e) {
    if (window.location.search.match(/\=cfg/) && e.which == 109 || e.which == 77) {
      $('#vac_mb').prop('disabled', (i, v) => !v);
    }
  });
  // Display a log file in real time
  if (window.location.search.match(/\=log/)) {
    var selectedLogType = sessionStorage.getItem('logtype');
    if (selectedLogType != undefined || selectedLogType != null) {
      $('select').first().find(':selected').removeAttr('selected');
      $('select').find('option').each(function () {
        if ($(this).val() == selectedLogType) {
          $(this).attr('selected', true);
        }
      });
    }
    $('select').on('change', function () {
      sessionStorage.setItem('logtype', $('select').first().val());
      var url = '?p=log&t=' + $(this).val();
      if (url) {
        window.location = url;
      }
      return false;
    });
    connectToServer(0, selectedLogType);

    function connectToServer(linenum, selval) {
      $.ajax({
        dataType: 'json',
        url: 'ajax/log.php',
        data: {
          n: linenum,
          t: selval
        },
        timeout: 119000,
        success: function (data) {
          if (data == null) {
            connectToServer(0, selval);
            $('#log_data').html('<br />Error, reloading...');
          } else {
            $('#new_log_line').fadeIn('fast');
            var items = [];
            var count = parseInt(data.count);
            if (count < 0) {
              connectToServer(linenum, selval);
            }
            var loglines = data.loglines;
            loglines.reverse();
            var l = 0;
            $.each(loglines, function (key, val) {
              l = l + 1;
              items.push('<br />' + val.toString());
            });
            var newlines = items.join('');
            $('#log_data').prepend(newlines);
            $('#new_log_line').fadeOut(375);
            connectToServer(count, selval);
          }
        },
        error: function (request, status, err) {
          if (status == 'timeout') {
            connectToServer(0, selval);
            $('#log_data').html('<br/>Local timeout, reloading...');
          }
        },
      });
    }
  }
});
