/* GIANT EYE: mobile menu and a small image lightbox. No dependencies. */
(function () {
	'use strict';

	// Mobile menu
	var header = document.querySelector('.site-header');
	var toggle = document.querySelector('.nav-toggle');
	if (header && toggle) {
		// stagger: each top-level link slides in a little after the one before
		header.querySelectorAll('.main-nav > ul > li').forEach(function (li, i) { li.style.setProperty('--i', i); });
		var setOpen = function (open) {
			header.classList.toggle('open', open);
			document.documentElement.classList.toggle('ge-menu-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			toggle.textContent = open ? 'Close' : 'Menu';
		};
		toggle.addEventListener('click', function () { setOpen(!header.classList.contains('open')); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && header.classList.contains('open')) setOpen(false); });
		window.addEventListener('resize', function () { if (window.innerWidth > 760 && header.classList.contains('open')) setOpen(false); });
	}

	// Lightbox: any link to an image inside [data-lightbox]
	var isImg = /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i;
	document.querySelectorAll('[data-lightbox]').forEach(function (root) {
		var links = Array.prototype.filter.call(root.querySelectorAll('a[href]'), function (a) {
			return isImg.test(a.getAttribute('href'));
		});
		if (!links.length) return;
		links.forEach(function (a, i) {
			a.addEventListener('click', function (e) {
				if (e.metaKey || e.ctrlKey || e.shiftKey) return;
				e.preventDefault();
				open(links, i);
			});
		});
	});

	function open(links, index) {
		var last = document.activeElement;
		var ov = document.createElement('div');
		ov.className = 'lb-overlay';
		ov.setAttribute('role', 'dialog');
		ov.setAttribute('aria-modal', 'true');
		ov.innerHTML = '<img alt=""><button class="lb-close" aria-label="Close">&times;</button>' +
			(links.length > 1 ? '<button class="lb-prev" aria-label="Previous">&lsaquo;</button><button class="lb-next" aria-label="Next">&rsaquo;</button>' : '') +
			'<div class="lb-count"></div>';
		var img = ov.querySelector('img');
		var count = ov.querySelector('.lb-count');
		function show(i) {
			index = (i + links.length) % links.length;
			var inner = links[index].querySelector('img');
			img.src = links[index].href;
			img.alt = inner ? inner.alt : '';
			count.textContent = links.length > 1 ? (index + 1) + ' / ' + links.length : '';
		}
		function close() {
			document.removeEventListener('keydown', onKey);
			ov.remove();
			document.body.style.overflow = '';
			if (last) last.focus();
		}
		function onKey(e) {
			if (e.key === 'Escape') close();
			else if (e.key === 'ArrowRight') show(index + 1);
			else if (e.key === 'ArrowLeft') show(index - 1);
		}
		ov.addEventListener('click', function (e) {
			if (e.target.classList.contains('lb-next')) show(index + 1);
			else if (e.target.classList.contains('lb-prev')) show(index - 1);
			else if (e.target !== img) close();
		});
		// Swipe on touch screens
		var x0 = null;
		ov.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		ov.addEventListener('touchend', function (e) {
			if (x0 === null) return;
			var dx = e.changedTouches[0].clientX - x0;
			if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
			x0 = null;
		});
		document.addEventListener('keydown', onKey);
		document.body.appendChild(ov);
		document.body.style.overflow = 'hidden';
		show(index);
		ov.querySelector('.lb-close').focus();
	}
})();

/* Custom cursor: an inverting dot that grows over links, plus a small magnetic
   pull on menu items, buttons and tiles. Mouse only; off for reduced motion. */
(function () {
	'use strict';
	var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (!fine || calm) return;

	// Settings from Appearance > Customize > GIANT EYE design (printed in <head> as window.GE).
	var GE = window.GE || {};
	var useDot = GE.cursor !== false, useGlow = GE.mouseGlow !== false;
	var base = GE.cursorSize || 14;
	var wob = GE.wobble == null ? 1 : GE.wobble;
	var mag = GE.magnet == null ? 1 : GE.magnet;

	var dot = null;
	if (useDot) {
		dot = document.createElement('div');
		dot.className = 'ge-cursor';
		dot.setAttribute('aria-hidden', 'true');
		document.body.appendChild(dot);
		document.documentElement.classList.add('has-ge-cursor');
	}

	var HOT = 'a, button, [role="button"], input[type="submit"], label, summary, .lb';
	var MAGNETIC = '.main-nav > ul > li > a, .site-title, .collection-card, .artwork-card, .ge-contact button, .back-link, .to-top, .artwork-nav a';
	var x = -100, y = -100, cx = -100, cy = -100, size = base, target = base, shown = false;
	// Jelly: springs (value + velocity) so the dot overshoots a little and settles with a wobble.
	var sizeV = 0, stretch = 0, stretchV = 0, angle = 0;
	var root = document.documentElement, gx = 50, gy = -40; // trailing glow, in % of the window

	function loop() {
		var dx = x - cx, dy = y - cy;
		cx += dx * 0.22;
		cy += dy * 0.22;
		if (dot) {
			// size: springy grow and shrink
			sizeV = (sizeV + (target - size) * 0.16) * 0.72;
			size += sizeV;
			// stretch along the direction of travel, springing back to round when the mouse stops
			var speed = Math.sqrt(dx * dx + dy * dy);
			if (speed > 0.5) angle = Math.atan2(dy, dx) * 180 / Math.PI;
			stretchV = (stretchV + (Math.min(speed / 220, 0.25) * wob - stretch) * 0.2) * 0.78;
			stretch += stretchV;
			var s = Math.max(size, 2);
			dot.style.width = dot.style.height = s + 'px';
			dot.style.transform = 'translate3d(' + (cx - s / 2) + 'px,' + (cy - s / 2) + 'px,0) rotate(' + angle + 'deg) scale(' + (1 + stretch) + ',' + (1 - stretch * 0.6) + ')';
		}
		if (useGlow && shown) {
			// the background light follows slowly, far behind the cursor
			gx += (x / window.innerWidth * 100 - gx) * 0.03;
			gy += (y / window.innerHeight * 100 - gy) * 0.03;
			root.style.setProperty('--mx', gx.toFixed(2) + '%');
			root.style.setProperty('--my', gy.toFixed(2) + '%');
		}
		requestAnimationFrame(loop);
	}
	if (dot || useGlow) requestAnimationFrame(loop);

	document.addEventListener('mousemove', function (e) {
		x = e.clientX; y = e.clientY;
		if (!shown) { shown = true; cx = x; cy = y; if (dot) dot.classList.add('on'); }
	}, { passive: true });
	document.addEventListener('mouseleave', function () { if (dot) dot.classList.remove('on'); shown = false; });

	if (dot) {
		document.addEventListener('mouseover', function (e) {
			var t = e.target;
			if (t.tagName === 'IFRAME') { dot.classList.remove('on'); shown = false; return; } // videos swallow mouse events
			if (t.closest('input:not([type="submit"]), textarea')) { target = 4; return; }
			var hot = t.closest(HOT);
			target = hot ? base * (hot.closest('.artwork-card, .collection-card, .lb') ? 6.4 : 4) : base;
		});
	}

	// Magnetic wobble: elements lean toward the cursor, then spring back.
	if (mag > 0) {
		document.querySelectorAll(MAGNETIC).forEach(function (el) {
			var tile = el.matches('.collection-card, .artwork-card');
			var strength = (tile ? 0.06 : 0.3) * mag;
			var max = (tile ? 10 : 8) * mag;
			el.classList.add('ge-magnetic');
			el.addEventListener('mousemove', function (e) {
				var r = el.getBoundingClientRect();
				var dx = (e.clientX - (r.left + r.width / 2)) * strength;
				var dy = (e.clientY - (r.top + r.height / 2)) * strength;
				dx = Math.max(-max, Math.min(max, dx));
				dy = Math.max(-max, Math.min(max, dy));
				el.style.transform = 'translate(' + dx + 'px,' + dy + 'px)';
			});
			el.addEventListener('mouseleave', function () { el.style.transform = ''; });
		});
	}
})();

/* Images fade in as they scroll into view. */
(function () {
	'use strict';
	if (!('IntersectionObserver' in window)) return;
	var els = document.querySelectorAll('.media-stack > *, .artworks-grid > *, .collections-grid > *, .post-card, .entry-content figure');
	if (!els.length) return;
	var io = new IntersectionObserver(function (entries) {
		entries.forEach(function (en) {
			if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
		});
	}, { rootMargin: '0px 0px -8% 0px' });
	els.forEach(function (el) { el.classList.add('reveal'); io.observe(el); });
})();

/* Scroll: the header tightens after the first screenful, its violet drifts toward blue, and
   a line of light along its bottom edge traces how far down the page you are. */
(function () {
	'use strict';
	var root = document.documentElement;
	var header = document.querySelector('.site-header');
	var queued = false;
	function update() {
		queued = false;
		var y = window.scrollY || 0;
		var max = Math.max(1, root.scrollHeight - window.innerHeight);
		root.style.setProperty('--scroll', Math.min(1, y / max).toFixed(4));
		root.style.setProperty('--top', Math.min(1, y / 240).toFixed(3));
		if (header) header.classList.toggle('is-scrolled', y > 80);
	}
	function onScroll() { if (!queued) { queued = true; requestAnimationFrame(update); } }
	window.addEventListener('scroll', onScroll, { passive: true });
	window.addEventListener('resize', onScroll);
	update();
})();

/* Touch screens: a ripple where you tap, and the tile in the middle of the screen lights up
   (the background light glides toward it). Settings: Appearance > Customize > GIANT EYE design. */
(function () {
	'use strict';
	if (window.matchMedia('(hover: hover)').matches) return;
	var GE = window.GE || {};
	var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var root = document.documentElement;
	root.classList.add('ge-touch');

	// Press: the tile sinks as soon as a finger lands on it, and springs back when it lifts.
	var pressed = null, y0 = 0;
	var release = function () { if (pressed) { pressed.classList.remove('is-pressed'); pressed = null; } };
	document.addEventListener('pointerdown', function (e) {
		var t = e.target.closest && e.target.closest('.collection-card, .artwork-card');
		if (t) { pressed = t; y0 = window.scrollY; t.classList.add('is-pressed'); }
	}, { passive: true });
	['pointerup', 'pointercancel'].forEach(function (ev) {
		window.addEventListener(ev, function () { setTimeout(release, 120); }, { passive: true });
	});
	// a finger that starts scrolling is not a press (small layout shifts are ignored)
	window.addEventListener('scroll', function () { if (pressed && Math.abs(window.scrollY - y0) > 8) release(); }, { passive: true });
	window.addEventListener('pageshow', release); // coming back with the Back button

	if (GE.tapRipple !== false && !calm) {
		document.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'touch') return;
			var r = document.createElement('span');
			r.className = 'ge-ripple';
			r.style.left = e.clientX + 'px';
			r.style.top = e.clientY + 'px';
			document.body.appendChild(r);
			setTimeout(function () { r.remove(); }, 700);
		}, { passive: true });
	}

	if (GE.tileFocus !== false && 'IntersectionObserver' in window) {
		var tiles = document.querySelectorAll('.collection-card, .artwork-card');
		if (!tiles.length) return;
		var current = null;
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (!en.isIntersecting) { en.target.classList.remove('in-focus'); return; }
				if (current && current !== en.target) current.classList.remove('in-focus');
				current = en.target;
				current.classList.add('in-focus');
				if (GE.mouseGlow !== false) {
					var b = current.getBoundingClientRect();
					root.style.setProperty('--mx', ((b.left + b.width / 2) / window.innerWidth * 100).toFixed(1) + '%');
					root.style.setProperty('--my', '50%');
				}
			});
		}, { rootMargin: '-42% 0px -42% 0px' }); // a band across the middle of the screen
		tiles.forEach(function (t) { io.observe(t); });
	}
})();
