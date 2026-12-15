/* Rawdhah theme scripts (vanilla JS) */
(function () {
  function $(s, c) { return (c || document).querySelector(s); }
  function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }

  document.addEventListener('DOMContentLoaded', function () {
    /* Mobile nav */
    var nav = $('.dk-nav'), toggle = $('.dk-nav-toggle');
    if (nav && toggle) {
      toggle.addEventListener('click', function () {
        var open = nav.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    /* Mobile submenu toggles */
    $$('.dk-sub-toggle').forEach(function (b) {
      b.addEventListener('click', function () {
        var li = b.parentNode, open = li.classList.toggle('is-open');
        b.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    });

    /* Active menu item (border-bottom) */
    var norm = function (p) { return p.replace(/\/+$/, '') || '/'; };
    var here = norm(location.pathname), best = null, bestLen = -1;
    $$('.dk-menu a').forEach(function (a) {
      try {
        var u = new URL(a.href, location.href);
        if (u.origin !== location.origin) return;
        var p = norm(u.pathname);
        var top = a.closest('.dk-menu > li');
        var isHome = top && top.classList.contains('dk-menu-home');
        var match = here === p || (isHome && here === p + '/index') || (!isHome && here.indexOf(p + '/') === 0);
        if (match && p.length > bestLen) { best = top; bestLen = p.length; }
      } catch (e) {}
    });
    if (best) best.classList.add('is-active');

    /* Abstract toggles */
    document.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('.dk-abs-toggle') : null;
      if (b) {
        var target = document.getElementById(b.getAttribute('aria-controls'));
        var open = b.getAttribute('aria-expanded') === 'true';
        b.setAttribute('aria-expanded', open ? 'false' : 'true');
        if (target) target.hidden = open;
        var l = $('span', b);
        if (l) l.textContent = open ? b.getAttribute('data-open') : b.getAttribute('data-close');
        return;
      }
      /* Copy buttons */
      var c = e.target.closest ? e.target.closest('[data-copy]') : null;
      if (c) {
        var text = c.getAttribute('data-copy');
        var done = function () {
          var s = $('span', c), old = s ? s.textContent : '';
          if (s && c.getAttribute('data-done')) { s.textContent = c.getAttribute('data-done'); setTimeout(function () { s.textContent = old; }, 1500); }
          else {
            var tt = c.getAttribute('title');
            c.classList.add('is-done');
            if (c.getAttribute('data-done')) c.setAttribute('title', c.getAttribute('data-done'));
            setTimeout(function () { c.classList.remove('is-done'); if (tt) c.setAttribute('title', tt); }, 1400);
          }
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(done);
        } else {
          var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select();
          try { document.execCommand('copy'); done(); } catch (er) {}
          document.body.removeChild(t);
        }
      }
    });

    /* Article tabs: scrollable strip, active tab is centred so neighbours peek in */
    $$('[data-dk-tabs]').forEach(function (wrap) {
      var nav = $('.dk-tabs-nav', wrap), list = $('.dk-tablist', wrap), tabs = $$('[role=tab]', wrap);
      var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      function edges() {
        var max = list.scrollWidth - list.clientWidth;
        nav.classList.toggle('has-left', list.scrollLeft > 4);
        nav.classList.toggle('has-right', list.scrollLeft < max - 4);
      }
      function reveal(t) {
        var left = t.offsetLeft - (list.clientWidth - t.offsetWidth) / 2;
        list.scrollTo({ left: Math.max(0, left), behavior: reduce ? 'auto' : 'smooth' });
      }
      function activate(t, focus) {
        tabs.forEach(function (o) {
          var on = o === t;
          o.classList.toggle('is-active', on);
          o.setAttribute('aria-selected', on ? 'true' : 'false');
          o.tabIndex = on ? 0 : -1;
          var p = document.getElementById(o.getAttribute('aria-controls'));
          if (p) { p.hidden = !on; p.classList.toggle('is-active', on); }
        });
        reveal(t);
        if (focus) t.focus({ preventScroll: true });
      }
      tabs.forEach(function (t) {
        var panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel && !panel.textContent.trim() && !$('img,iframe,canvas,svg,table', panel)) { t.hidden = true; }
        t.tabIndex = t.classList.contains('is-active') ? 0 : -1;
        t.addEventListener('click', function () { activate(t, false); });
        t.addEventListener('keydown', function (e) {
          var vis = tabs.filter(function (x) { return !x.hidden; }), i = vis.indexOf(t), n = null;
          if (e.key === 'ArrowRight') n = vis[(i + 1) % vis.length];
          else if (e.key === 'ArrowLeft') n = vis[(i - 1 + vis.length) % vis.length];
          else if (e.key === 'Home') n = vis[0];
          else if (e.key === 'End') n = vis[vis.length - 1];
          if (n) { e.preventDefault(); activate(n, true); }
        });
      });
      list.addEventListener('scroll', edges, { passive: true });
      window.addEventListener('resize', edges);
      edges();

      /* mouse drag to scroll */
      var down = false, moved = false, sx = 0, sl = 0;
      list.addEventListener('pointerdown', function (e) {
        if (e.pointerType !== 'mouse') return;
        down = true; moved = false; sx = e.clientX; sl = list.scrollLeft;
      });
      window.addEventListener('pointermove', function (e) {
        if (!down) return;
        var dx = e.clientX - sx;
        if (Math.abs(dx) > 5) { moved = true; list.classList.add('is-drag'); list.scrollLeft = sl - dx; }
      });
      window.addEventListener('pointerup', function () { down = false; list.classList.remove('is-drag'); });
      list.addEventListener('click', function (e) {
        if (moved) { e.stopPropagation(); e.preventDefault(); moved = false; }
      }, true);
    });

    /* Abstract language switch */
    $$('.dk-lang-switch').forEach(function (sw) {
      var scope = sw.closest('.dk-tabpanel') || document;
      $$('button', sw).forEach(function (b) {
        b.addEventListener('click', function () {
          $$('button', sw).forEach(function (o) { o.classList.toggle('is-active', o === b); });
          $$('.dk-abs-panel', scope).forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-lang') === b.getAttribute('data-lang')); });
          var lab = $('.dk-abs-label', scope);
          if (lab) { lab.textContent = b.getAttribute('data-heading') || lab.textContent; lab.setAttribute('lang', (b.getAttribute('data-lang') || '').replace('_', '-')); }
        });
      });
    });



    /* Crossref cited-by count + Dimensions badge: loaded only when the metrics tab is opened */
    var metricsLoaded = false;
    function loadMetrics() {
      if (metricsLoaded) return; metricsLoaded = true;
      $$('[data-crossref-doi]').forEach(function (el) {
        if (!window.fetch) return;
        fetch('https://api.crossref.org/works/' + encodeURIComponent(el.getAttribute('data-crossref-doi')))
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (j) {
            if (j && j.message && typeof j.message['is-referenced-by-count'] === 'number') el.textContent = j.message['is-referenced-by-count'];
          }).catch(function () {});
      });
      if ($('.__dimensions_badge_embed__')) {
        var sc = document.createElement('script');
        sc.async = true; sc.charset = 'utf-8'; sc.src = 'https://badge.dimensions.ai/badge.js';
        document.body.appendChild(sc);
      }
    }
    var mt = document.getElementById('dk-tab-metrics');
    if (mt) mt.addEventListener('click', loadMetrics);

    /* Citation tab */
    $$('.dk-cite').forEach(function (wrap) {
      var box = $('.dk-cite-box', wrap), chips = $$('.dk-cite-chip', wrap);
      var label = $('.dk-cite-copy span', wrap), btn = $('.dk-cite-copy', wrap);
      var base = label ? label.textContent.replace(/\s*\([^)]*\)\s*$/, '') : '', cache = {}, prev = box.innerHTML;
      var first = chips[0], serverFirst = wrap.getAttribute('data-first') === '1';
      if (serverFirst && first) cache[first.getAttribute('data-url')] = box.innerHTML;
      function render(chip, res) {
        if (chip.getAttribute('data-kind') === 'style') { box.innerHTML = String(res).trim(); box.classList.remove('is-pre'); }
        else { box.textContent = res; box.classList.add('is-pre'); }
      }
      function pick(chip) {
        chips.forEach(function (o) { o.classList.toggle('is-active', o === chip); });
        if (label) label.textContent = base + ' (' + chip.getAttribute('data-label') + ')';
        var url = chip.getAttribute('data-url'), kind = chip.getAttribute('data-kind');
        if (cache[url] !== undefined) { render(chip, cache[url]); prev = box.innerHTML; return; }
        box.classList.add('is-loading');
        fetch(url + (kind === 'style' ? (url.indexOf('?') < 0 ? '?' : '&') + 'return=json' : ''), { credentials: 'same-origin' })
          .then(function (r) { if (!r.ok) throw 0; return kind === 'style' ? r.json() : r.text(); })
          .then(function (res) {
            var out = kind === 'style' ? (res && res.content) : res;
            if (!out) throw 0;
            cache[url] = out; render(chip, out); prev = box.innerHTML;
          })
          .catch(function () {
            box.innerHTML = prev;
            var er = document.createElement('div'); er.className = 'dk-cite-err'; er.textContent = wrap.getAttribute('data-err') || '';
            box.appendChild(er);
          })
          .then(function () { box.classList.remove('is-loading'); });
      }
      chips.forEach(function (c) { c.addEventListener('click', function () { pick(c); }); });
      if (chips.length && !serverFirst) pick(chips[0]);
      if (btn) btn.addEventListener('click', function () {
        var text = (box.innerText || box.textContent || '').trim();
        var done = function () {
          var s = $('span', btn), old = s.textContent;
          s.textContent = wrap.getAttribute('data-copied'); setTimeout(function () { s.textContent = old; }, 1500);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(text).then(done);
        else { var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (e) {} document.body.removeChild(t); }
      });
    });


    /* Announcements archive: category chips + live search (client side) */
    var af = $('[data-dk-annfilter]');
    if (af) {
      var cards = $$('.dk-ann-card'), q = '', ty = 'all', none = $('.dk-ann-empty');
      var apply = function () {
        var n = 0;
        cards.forEach(function (c) {
          var ok = (ty === 'all' || c.getAttribute('data-type') === ty) && (!q || (c.getAttribute('data-text') || '').indexOf(q) > -1);
          c.hidden = !ok; if (ok) n++;
        });
        if (none) none.hidden = n > 0;
      };
      $$('.dk-annchips button', af).forEach(function (b) {
        b.addEventListener('click', function () {
          $$('.dk-annchips button', af).forEach(function (o) { o.classList.toggle('is-active', o === b); });
          ty = b.getAttribute('data-type'); apply();
        });
      });
      var inp = $('[data-dk-annq]', af);
      if (inp) inp.addEventListener('input', function () { q = inp.value.trim().toLowerCase(); apply(); });
    }

    /* Archive year filter */
    var filter = $('[data-dk-filter]');
    if (filter) {
      var cards = $$('.dk-issue-card');
      var years = [];
      cards.forEach(function (c) { var y = c.getAttribute('data-year'); if (y && years.indexOf(y) < 0) years.push(y); });
      years.sort().reverse();
      var lab = document.createElement('span');
      lab.className = 'dk-filter-label'; lab.textContent = filter.getAttribute('data-label') + ':';
      filter.appendChild(lab);
      var mk = function (text, val) {
        var b = document.createElement('button');
        b.type = 'button'; b.textContent = text; b.setAttribute('data-val', val);
        b.addEventListener('click', function () {
          $$('button', filter).forEach(function (o) { o.classList.toggle('is-active', o === b); });
          cards.forEach(function (c) { c.hidden = !(val === 'all' || c.getAttribute('data-year') === val); });
        });
        filter.appendChild(b); return b;
      };
      mk(filter.getAttribute('data-all') + ' (' + cards.length + ')', 'all').classList.add('is-active');
      years.forEach(function (y) { mk(y, y); });
    }
  });
})();
