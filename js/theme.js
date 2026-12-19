/*
 *   HotLink Dashboard — bascule mode clair / mode sombre
 *   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
 *
 *   Choix mémorisé dans le navigateur (localStorage "hl-theme").
 *   Sans choix enregistré, suit le réglage clair/sombre du système.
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
  var KEY = 'hl-theme';
  var root = document.documentElement;

  function current() {
    return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
  }

  // Applique le thème aux cadres de la même origine (ex. Node info)
  function applyToFrames(theme) {
    var frames = document.querySelectorAll('iframe');
    for (var i = 0; i < frames.length; i++) {
      try {
        var doc = frames[i].contentDocument;
        if (doc && doc.documentElement) {
          doc.documentElement.setAttribute('data-theme', theme);
          doc.documentElement.setAttribute('data-bs-theme', theme);
        }
      } catch (e) { /* autre origine (terminal :8080) : on ignore */ }
    }
  }

  function refreshButtons(theme) {
    var btns = document.querySelectorAll('.theme-toggle');
    for (var i = 0; i < btns.length; i++) {
      btns[i].textContent = theme === 'dark' ? '☀' : '☾';
      btns[i].title = theme === 'dark' ? 'Passer en mode clair' : 'Passer en mode sombre';
      btns[i].setAttribute('aria-label', btns[i].title);
    }
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#25292d' : '#e9e7e1');
  }

  function setTheme(theme, save) {
    root.classList.add('theme-anim');
    root.setAttribute('data-theme', theme);
    if (save) {
      try { localStorage.setItem(KEY, theme); } catch (e) {}
    }
    refreshButtons(theme);
    applyToFrames(theme);
    setTimeout(function () { root.classList.remove('theme-anim'); }, 350);
  }

  function init() {
    refreshButtons(current());
    applyToFrames(current());

    var btns = document.querySelectorAll('.theme-toggle');
    for (var i = 0; i < btns.length; i++) {
      btns[i].addEventListener('click', function (ev) {
        ev.preventDefault();
        ev.stopPropagation();
        setTheme(current() === 'dark' ? 'light' : 'dark', true);
      });
    }

    // Cadres chargés plus tard
    var frames = document.querySelectorAll('iframe');
    for (var j = 0; j < frames.length; j++) {
      frames[j].addEventListener('load', function () { applyToFrames(current()); });
    }

    // Suit le système tant que l'utilisateur n'a rien choisi
    try {
      var mq = window.matchMedia('(prefers-color-scheme: dark)');
      var onChange = function (e) {
        var saved = null;
        try { saved = localStorage.getItem(KEY); } catch (err) {}
        if (!saved) setTheme(e.matches ? 'dark' : 'light', false);
      };
      if (mq.addEventListener) mq.addEventListener('change', onChange);
      else if (mq.addListener) mq.addListener(onChange);
    } catch (e) {}
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
