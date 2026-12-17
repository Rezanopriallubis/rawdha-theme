/*! Diklinko Journal Theme 1.6.0 - navigation + article page (vanilla JS) */
(function () {
	'use strict';
	var d = document;

	function toggles() { return d.querySelectorAll('.dk-nav-toggle'); }

	/* Close one item completely, including state that the parent theme may have added (in_focus, inline display). */
	function close(li) {
		li.classList.remove('dk-open');
		li.classList.remove('in_focus');
		var a = li.querySelector(':scope > .dk-nav-toggle');
		if (a) a.setAttribute('aria-expanded', 'false');
		var ul = li.querySelector(':scope > ul');
		if (ul && ul.style && ul.style.display) ul.style.removeProperty('display');
	}
	function closeAll(except) {
		var t = toggles();
		for (var i = 0; i < t.length; i++) {
			var li = t[i].parentNode;
			if (li !== except) close(li);
		}
	}
	function toggle(btn) {
		var li = btn.parentNode;
		if (li.classList.contains('dk-open')) {
			close(li);
			if (d.activeElement === btn) btn.blur(); // otherwise focus keeps the submenu open on touch screens
			return;
		}
		closeAll(li);
		li.classList.remove('dk-shut');
		li.classList.add('dk-open');
		btn.setAttribute('aria-expanded', 'true');
	}

	/* Capture phase: we are the only handler for these toggles (parent-theme handlers never see the click). */
	
		var rorIcon = function (href, name) {
			var a = d.createElement('a');
			a.href = href; a.target = '_blank'; a.rel = 'noopener'; a.className = 'dk-ror-i';
			a.title = 'ROR'; a.setAttribute('aria-label', 'ROR: ' + name);
			var im = d.createElement('img');
			im.src = L.rorIcon; im.alt = ''; im.width = 16; im.height = 16;
			a.appendChild(im);
			return a;
		};
		
	d.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('.dk-nav-toggle') : null;
		if (btn) {
			e.preventDefault();
			e.stopPropagation();
			toggle(btn);
			return;
		}
		if (!(e.target.closest && e.target.closest('.pkp_nav_list li.dk-open'))) closeAll(null);
	}, true);
	d.addEventListener('keydown', function (e) {
		var btn = e.target.closest ? e.target.closest('.dk-nav-toggle') : null;
		if (btn && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); e.stopPropagation(); toggle(btn); return; }
		if (e.key === 'Escape') {
			// Esc must also win over :hover / :focus-within, which keep a dropdown open while the toggle has focus
			var items = d.querySelectorAll('.pkp_nav_list li.dk-has-children');
			for (var i = 0; i < items.length; i++) {
				var li = items[i];
				if (li.classList.contains('dk-open') || li.matches(':focus-within') || li.matches(':hover')) li.classList.add('dk-shut');
			}
			closeAll(null);
		}
	}, true);
	function unshut(e) {
		var li = e.target.closest ? e.target.closest('li.dk-shut') : null;
		if (!li) return;
		if (e.relatedTarget && li.contains(e.relatedTarget)) return;
		li.classList.remove('dk-shut');
	}
	d.addEventListener('mouseout', unshut, true);
	d.addEventListener('focusout', unshut, true);
})();


(function () {
	'use strict';
	var d = document;

	function openDialog(dlg) {
		if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', '');
	}
	function wireDialog(dlg) {
		if (!dlg) return;
		var close = dlg.querySelector('.dk-close');
		function shut() { if (typeof dlg.close === 'function') dlg.close(); else dlg.removeAttribute('open'); }
		if (close) close.addEventListener('click', shut);
		dlg.addEventListener('click', function (e) { if (e.target === dlg) shut(); });
	}

		/* ---- person pop-up (authors + editors): photo/initials, ROR, ORCID ---- */
	var dlg = d.getElementById('dk-dialog');
	if (dlg) {
		wireDialog(dlg);
		var nameEl = d.getElementById('dk-dialog-name');
		var avatar = d.getElementById('dk-dlg-avatar');
		var body = d.getElementById('dk-dialog-body');
		var L = dlg.dataset;
		var p = function (txt, cls) {
			var e = d.createElement('p'); if (cls) e.className = cls; e.textContent = txt; return e;
		};
		var link = function (href, txt, cls) {
			var a = d.createElement('a'); a.href = href; a.textContent = txt;
			a.target = '_blank'; a.rel = 'noopener'; if (cls) a.className = cls;
			var i = d.createElement('i'); i.className = 'dk-ext'; i.setAttribute('aria-hidden', 'true');
			a.appendChild(i); return a;
		};
		var rorIcon = function (href, name) {
			var a = d.createElement('a');
			a.href = href; a.target = '_blank'; a.rel = 'noopener'; a.className = 'dk-ror-i';
			a.title = 'ROR';
			var im = d.createElement('img');
			im.src = L.rorIcon; im.alt = 'ROR: ' + name; im.width = 16; im.height = 16;
			a.appendChild(im);
			return a;
		};
		d.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('.dk-person') : null;
			if (!btn) return;
			var data;
			try { data = JSON.parse(btn.getAttribute('data-person')); } catch (x) { return; }
			nameEl.textContent = data.name || '';
			avatar.textContent = '';
			if (data.photo) {
				var im = d.createElement('img');
				im.src = data.photo; im.alt = data.name || ''; im.width = 48; im.height = 48; im.decoding = 'async';
				avatar.appendChild(im);
			} else {
				avatar.textContent = data.ini || (data.name || '?').charAt(0).toUpperCase();
			}
			body.textContent = '';
			var row = function (label, nodes) {
				var r = d.createElement('div'); r.className = 'dk-dlg-row';
				var l = d.createElement('span'); l.className = 'dk-dlg-label'; l.textContent = label;
				r.appendChild(l);
				nodes.forEach(function (n) { r.appendChild(n); });
				body.appendChild(r);
			};
			if (data.role) body.appendChild(p(data.role, 'dk-dlg-role'));
			var affs = data.affs || (data.aff ? [{ name: data.aff }] : []);
			if (affs.length) {
				var nodes = [];
				affs.forEach(function (af) {
					var ap = p(af.name || '');
					if (af.ror && L.rorIcon) { ap.appendChild(rorIcon(af.ror, af.name || '')); }
					nodes.push(ap);
				});
				row(L.lAff || 'Affiliation', nodes);
			}
			if (data.country) row(L.lCountry || 'Country', [p(data.country)]);
			if (data.eu && data.ed) {
				var mail = data.eu + '@' + data.ed;
				var ea = d.createElement('a'); ea.href = 'mailto:' + mail; ea.textContent = mail;
				var ep = d.createElement('p'); ep.appendChild(ea);
				row(L.lEmail, [ep]);
			}
			var links = d.createElement('div'); links.className = 'dk-dlg-links';
			if (data.orcid) links.appendChild(link('https://orcid.org/' + data.orcid, 'ORCID ' + data.orcid));
			links.appendChild(link('https://scholar.google.com/scholar?q=' + encodeURIComponent('"' + data.name + '"'), L.lScholar));
			body.appendChild(links);
			openDialog(dlg);
		});
	}

	/* ---- figures: MDPI-style viewer (prev/next, caption, details) ---- */
	var lb = d.getElementById('dk-lightbox');
	if (lb) {
		wireDialog(lb);
		var lbImg = d.getElementById('dk-lightbox-img');
		var lbTitle = d.getElementById('dk-lb-title');
		var lbFull = d.getElementById('dk-lb-full');
		var lbCap = d.getElementById('dk-lb-caption');
		var lbDet = d.getElementById('dk-lb-details');
		var lbPrev = d.getElementById('dk-lb-prev');
		var lbNext = d.getElementById('dk-lb-next');
		var figs = [];
		var cur = 0;
		var readFigs = function () {
			figs = [];
			Array.prototype.forEach.call(d.querySelectorAll('.dk-fig'), function (b) {
				try { figs.push(JSON.parse(b.getAttribute('data-fig'))); } catch (x) {}
			});
		};
		var show = function (i) {
			if (!figs.length) return;
			cur = (i + figs.length) % figs.length;
			var f = figs[cur];
			lbImg.src = f.src;
			lbImg.alt = f.title + (f.caption ? ': ' + f.caption : '');
			lbTitle.textContent = f.title;
			lbFull.href = f.src;
			lbCap.textContent = '';
			String(f.caption || '').split(/\n+/).forEach(function (t) {
				if (!t.trim()) return;
				var p = d.createElement('p'); p.textContent = t; lbCap.appendChild(p);
			});
			lbDet.textContent = '';
			(f.details || []).forEach(function (row) {
				var dt = d.createElement('dt'); dt.textContent = row[0];
				var dd = d.createElement('dd'); dd.textContent = row[1];
				lbDet.appendChild(dt); lbDet.appendChild(dd);
			});
			lbDet.hidden = !(f.details && f.details.length);
			lbPrev.hidden = lbNext.hidden = figs.length < 2;
		};
		d.addEventListener('click', function (e) {
			var b = e.target.closest ? e.target.closest('.dk-fig') : null;
			if (!b) return;
			readFigs();
			var all = d.querySelectorAll('.dk-fig');
			show(Array.prototype.indexOf.call(all, b));
			openDialog(lb);
		});
		lbPrev.addEventListener('click', function () { show(cur - 1); });
		lbNext.addEventListener('click', function () { show(cur + 1); });
		lb.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') { show(cur - 1); }
			else if (e.key === 'ArrowRight') { show(cur + 1); }
		});
	}

	/* ---- affiliations: show more / less ---- */
	var more = d.querySelector('.dk-more');
	var affs = d.getElementById('dk-affs');
	if (more && affs) {
		more.hidden = false;
		affs.classList.add('is-collapsed');
		more.addEventListener('click', function () {
			var collapsed = affs.classList.toggle('is-collapsed');
			more.textContent = collapsed ? more.getAttribute('data-more') : more.getAttribute('data-less');
			more.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
		});
	}

	/* ---- share ---- */
	var share = d.querySelector('.dk-share');
	if (share) {
		var shareLabel = share.querySelector('span') || share;
		share.addEventListener('click', function () {
			var url = (d.querySelector('link[rel="canonical"]') || {}).href || location.href;
			var title = ((d.querySelector('.dk-title') || {}).textContent || d.title).replace(/\s+/g, ' ').trim();
			if (navigator.share) { navigator.share({ title: title, text: title, url: url }).catch(function () {}); return; }
			if (navigator.clipboard) {
				var old = shareLabel.textContent;
				navigator.clipboard.writeText(url).then(function () {
					shareLabel.textContent = share.getAttribute('data-copied');
					setTimeout(function () { shareLabel.textContent = old; }, 1800);
				});
			}
		});
	}

	/* ---- TOC scroll-spy ---- */
	var links = d.querySelectorAll('.dk-toc a[href^="#"]');
	if (links.length && 'IntersectionObserver' in window) {
		var map = {};
		Array.prototype.forEach.call(links, function (a) { map[a.getAttribute('href').slice(1)] = a; });
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (!en.isIntersecting || !map[en.target.id]) return;
				Array.prototype.forEach.call(links, function (a) { a.removeAttribute('aria-current'); });
				map[en.target.id].setAttribute('aria-current', 'true');
			});
		}, { rootMargin: '-15% 0px -70% 0px' });
		Array.prototype.forEach.call(d.querySelectorAll('[data-dk-section]'), function (s) { io.observe(s); });
	}
})();

/* ---- cite pop-up: style selector + copy ---- */
(function () {
	'use strict';
	var d = document;
	var dlg = d.getElementById('dk-cite-dialog');
	var openBtn = d.querySelector('.dk-cite-open');
	if (!dlg || !openBtn) return;
	var text = d.getElementById('dk-cite-text');
	var sel = d.getElementById('dk-cite-style');
	var copy = d.getElementById('dk-cite-copy');
	var original = text.innerHTML;

	function shut() { if (typeof dlg.close === 'function') dlg.close(); else dlg.removeAttribute('open'); }
	openBtn.addEventListener('click', function () {
		if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', '');
	});
	dlg.querySelector('.dk-close').addEventListener('click', shut);
	dlg.addEventListener('click', function (e) { if (e.target === dlg) shut(); });

	if (sel) {
		sel.addEventListener('change', function () {
			var url = sel.value;
			if (!url) { text.innerHTML = original; return; }
			text.setAttribute('aria-busy', 'true');
			fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (j) { if (j && j.content) text.innerHTML = j.content; })
				.catch(function () {})
				.then(function () { text.removeAttribute('aria-busy'); });
		});
	}

	function plain() { return (text.innerText || text.textContent || '').trim(); }
	function done() {
		copy.textContent = dlg.getAttribute('data-copied');
		setTimeout(function () { copy.textContent = dlg.getAttribute('data-copy'); }, 1800);
	}
	copy.addEventListener('click', function () {
		var t = plain();
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(t).then(done).catch(fallback);
		} else { fallback(); }
		function fallback() {
			var ta = d.createElement('textarea');
			ta.value = t; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
			dlg.appendChild(ta); ta.select();
			try { d.execCommand('copy'); done(); } catch (e) {}
			dlg.removeChild(ta);
		}
	});
})();

/* ---- article metrics: Crossref citations + Dimensions badge (lazy) ---- */
(function () {
	'use strict';
	var d = document;
	var els = d.querySelectorAll('[data-dk-crossref]');
	function fmt(n) { try { return Number(n).toLocaleString(d.documentElement.lang || undefined); } catch (e) { return String(n); } }
	function idle(fn) { if (window.requestIdleCallback) requestIdleCallback(fn, { timeout: 3000 }); else setTimeout(fn, 1200); }
	Array.prototype.forEach.call(els, function (el) {
		var doi = el.getAttribute('data-dk-crossref');
		var key = 'dkcr:' + doi;
		try {
			var c = JSON.parse(localStorage.getItem(key) || 'null');
			if (c && Date.now() - c.t < 864e5) { el.textContent = fmt(c.n); return; }
		} catch (e) {}
		idle(function () {
			fetch('https://api.crossref.org/works/doi/' + encodeURI(doi))
				.then(function (r) { return r.ok ? r.json() : null; })
				.then(function (j) {
					if (!j || !j.message) return;
					var n = j.message['is-referenced-by-count'];
					if (typeof n !== 'number') return;
					el.textContent = fmt(n);
					try { localStorage.setItem(key, JSON.stringify({ n: n, t: Date.now() })); } catch (e) {}
				})
				.catch(function () {});
		});
	});

	var badge = d.querySelector('.__dimensions_badge_embed__');
	if (badge) {
		var loaded = false;
		var load = function () {
			if (loaded) return; loaded = true;
			var s = d.createElement('script');
			s.async = true; s.charset = 'utf-8'; s.src = 'https://badge.dimensions.ai/badge.js';
			d.head.appendChild(s);
		};
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { io.disconnect(); load(); } });
			io.observe(badge);
		} else { load(); }
	}
})();

/* ---- publisher bar: mobile menu ---- */
(function () {
	'use strict';
	var d = document;
	var t = d.querySelector('.dk-pub-toggle');
	var m = d.getElementById('dk-pub-menu');
	if (!t || !m) return;
	t.addEventListener('click', function () {
		var open = m.classList.toggle('is-open');
		t.setAttribute('aria-expanded', open ? 'true' : 'false');
	});
	d.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && m.classList.contains('is-open')) {
			m.classList.remove('is-open'); t.setAttribute('aria-expanded', 'false'); t.focus();
		}
	});
})();


/* =====================================================================
   Tempel di AKHIR js/theme.js
   ===================================================================== */

/* ---- article: reading progress bar + article title in the sticky toolbar ---- */
(function () {
	'use strict';
	var d = document;
	var bar = d.querySelector('.dk-toolbar');
	var title = d.querySelector('.dk-title');
	var label = d.querySelector('.dk-journal');
	var main = d.querySelector('.dk-main');
	if (!bar || !title || !label || !main) return;

	var prog = d.createElement('div');
	prog.className = 'dk-progress';
	prog.setAttribute('aria-hidden', 'true');
	var fill = d.createElement('span');
	prog.appendChild(fill);
	bar.appendChild(prog);

	var ticking = false;
	function update() {
		ticking = false;
		var r = main.getBoundingClientRect();
		var total = r.height - window.innerHeight;
		var p = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 0;
		fill.style.transform = 'scaleX(' + p + ')';
	}
	window.addEventListener('scroll', function () {
		if (!ticking) { ticking = true; window.requestAnimationFrame(update); }
	}, { passive: true });
	window.addEventListener('resize', update);
	update();

	/* when the page title has scrolled out of view, the toolbar shows it instead of the journal name */
	if ('IntersectionObserver' in window) {
		var orig = label.textContent;
		var t = (title.textContent || '').replace(/\s+/g, ' ').trim();
		var io = new IntersectionObserver(function (es) {
			var e = es[es.length - 1];
			var gone = !e.isIntersecting && e.boundingClientRect.top < 0;
			label.textContent = gone ? t : orig;
			label.classList.toggle('is-title', gone);
			if (gone) label.setAttribute('title', t); else label.removeAttribute('title');
		});
		io.observe(title);
	}
})();

/* ---- article sidebars: copy link, copy citation ---- */
(function () {
	'use strict';
	var d = document;
	function copy(text, done) {
		function fallback() {
			var ta = d.createElement('textarea');
			ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
			d.body.appendChild(ta); ta.select();
			try { d.execCommand('copy'); done(); } catch (e) {}
			d.body.removeChild(ta);
		}
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done).catch(fallback);
		} else { fallback(); }
	}
	function flash(btn) {
		var s = btn.querySelector('span');
		if (s) {
			var old = s.textContent;
			s.textContent = btn.getAttribute('data-done');
			setTimeout(function () { s.textContent = old; }, 1800);
		} else {
			btn.classList.add('is-done');
			setTimeout(function () { btn.classList.remove('is-done'); }, 1800);
		}
	}
	d.addEventListener('click', function (e) {
		var t = e.target;
		var l = t.closest ? t.closest('.dk-copylink') : null;
		if (l) {
			copy((d.querySelector('link[rel="canonical"]') || {}).href || location.href, function () { flash(l); });
			return;
		}
		var c = t.closest ? t.closest('.dk-copycite') : null;
		if (c) {
			var el = d.getElementById('dk-side-cite');
			if (el) copy((el.innerText || el.textContent || '').trim(), function () { flash(c); });
		}
	});
})();
 
/* ---- Altmetric + PlumX badges: third-party scripts, loaded only when the card is near the viewport ---- */
(function () {
	'use strict';
	var d = document;
	var box = d.querySelector('.dk-alt');
	if (!box) return;
	var done = false;
	function add(src) {
		var s = d.createElement('script');
		s.async = true; s.src = src;
		d.head.appendChild(s);
	}
	function load() {
		if (done) return;
		done = true;
		add('https://d1bxh8uas1mnw7.cloudfront.net/assets/embed.js');
		add('https://cdn.plu.mx/widget-popup.js');
	}
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (es) {
			if (es[0].isIntersecting) { io.disconnect(); load(); }
		}, { rootMargin: '200px' });
		io.observe(box);
	} else { load(); }
})();

/* ---- Crossmark: widget Crossref dimuat malas ---- */
(function () {
	'use strict';
	var d = document;
	var cm = d.querySelector('.dk-crossmark');
	if (!cm) return;
	var done = false;
	function load() {
		if (done) return;
		done = true;
		var s = d.createElement('script');
		s.async = true; s.src = 'https://crossmark-cdn.crossref.org/widget/v2.0/widget.js';
		d.head.appendChild(s);
	}
	if ('IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (es) {
			if (es[0].isIntersecting) { io.disconnect(); load(); }
		}, { rootMargin: '200px' });
		io.observe(cm);
	} else { load(); }
})();