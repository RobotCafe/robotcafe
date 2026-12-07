/* Robot Café: menu, lightbox, laser cursor, robot, engraved headings, scroll and touch effects.
   No dependencies. Settings come from Appearance > Customize > Robot Café design (window.RC). */
(function () {
	'use strict';
	var RC = window.RC || {};
	var root = document.documentElement;
	var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

	/* ---------- Phone menu (full screen) ---------- */
	var header = document.querySelector('.site-header');
	var toggle = document.querySelector('.nav-toggle');
	if (header && toggle) {
		header.querySelectorAll('.main-nav li').forEach(function (li, i) { li.querySelector('a').style.setProperty('--i', i); });
		var label = toggle.querySelector('.nav-toggle-label');
		var setOpen = function (open) {
			header.classList.toggle('open', open);
			root.classList.toggle('rc-menu-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (label) label.textContent = open ? 'Close' : 'Menu';
		};
		toggle.addEventListener('click', function () { setOpen(!header.classList.contains('open')); });
		header.querySelectorAll('.main-nav a').forEach(function (a) { a.addEventListener('click', function () { setOpen(false); }); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && header.classList.contains('open')) setOpen(false); });
		window.addEventListener('resize', function () { if (window.innerWidth > 760 && header.classList.contains('open')) setOpen(false); });
	}

	/* ---------- Lightbox for galleries ---------- */
	var isImg = /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i;
	document.querySelectorAll('[data-lightbox]').forEach(function (box) {
		var links = Array.prototype.filter.call(box.querySelectorAll('a[href]'), function (a) { return isImg.test(a.getAttribute('href')); });
		links.forEach(function (a, i) {
			a.addEventListener('click', function (e) {
				if (e.metaKey || e.ctrlKey || e.shiftKey) return;
				e.preventDefault();
				openBox(links, i);
			});
		});
	});
	function openBox(links, index) {
		var last = document.activeElement;
		var ov = document.createElement('div');
		ov.className = 'lb-overlay';
		ov.setAttribute('role', 'dialog');
		ov.setAttribute('aria-modal', 'true');
		ov.setAttribute('aria-label', 'Photo viewer');
		ov.innerHTML = '<img alt=""><button class="lb-close" aria-label="Close">&times;</button>' +
			(links.length > 1 ? '<button class="lb-prev" aria-label="Previous">&lsaquo;</button><button class="lb-next" aria-label="Next">&rsaquo;</button>' : '') +
			'<div class="lb-count"></div>';
		var img = ov.querySelector('img'), count = ov.querySelector('.lb-count');
		function show(i) {
			index = (i + links.length) % links.length;
			var inner = links[index].querySelector('img');
			img.src = links[index].href;
			img.alt = inner ? inner.alt : '';
			count.textContent = links.length > 1 ? (index + 1) + ' / ' + links.length : '';
			// load the neighbours so arrows feel instant
			[1, -1].forEach(function (d) { new Image().src = links[(index + d + links.length) % links.length].href; });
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

	/* ---------- Header and laser line on scroll ---------- */
	var queued = false;
	function onScrollFrame() {
		queued = false;
		var y = window.scrollY || 0;
		var max = Math.max(1, root.scrollHeight - window.innerHeight);
		root.style.setProperty('--scroll', Math.min(1, y / max).toFixed(4));
		if (header) header.classList.toggle('is-scrolled', y > 60);
	}
	window.addEventListener('scroll', function () { if (!queued) { queued = true; requestAnimationFrame(onScrollFrame); } }, { passive: true });
	window.addEventListener('resize', onScrollFrame);
	onScrollFrame();

	/* ---------- Engraved headings and scroll reveal ---------- */
	if ('IntersectionObserver' in window) {
		if (root.classList.contains('rc-engrave') && !calm) {
			var heads = document.querySelectorAll('.rc-engrave-h');
			var eio = new IntersectionObserver(function (entries) {
				entries.forEach(function (en) {
					if (!en.isIntersecting) return;
					var h = en.target;
					eio.unobserve(h);
					h.classList.add('is-engraving');
					h.addEventListener('animationend', function () { h.classList.remove('is-engraving'); h.classList.add('is-engraved'); }, { once: true });
				});
			}, { rootMargin: '0px 0px -12% 0px' });
			heads.forEach(function (h) { eio.observe(h); });
		} else {
			document.querySelectorAll('.rc-engrave-h').forEach(function (h) { h.classList.add('is-engraved'); });
		}
		var rev = document.querySelectorAll('.service-card, .ideas .wp-block-column, .about-photo, .wp-block-gallery .wp-block-image');
		var rio = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-in'); rio.unobserve(en.target); } });
		}, { rootMargin: '0px 0px -6% 0px' });
		rev.forEach(function (el, i) { el.classList.add('reveal'); el.style.setProperty('--d', (i % 4) * 0.07 + 's'); rio.observe(el); });
	} else {
		document.querySelectorAll('.rc-engrave-h').forEach(function (h) { h.classList.add('is-engraved'); });
	}

	/* ---------- Robot: eyes follow the pointer ---------- */
	var robots = document.querySelectorAll('.rc-robot .rc-pupils');
	if (RC.robot !== false && robots.length && !calm) {
		var look = function (px, py) {
			robots.forEach(function (p) {
				var b = p.ownerSVGElement.getBoundingClientRect();
				if (b.bottom < 0 || b.top > window.innerHeight) return;
				var dx = px - (b.left + b.width / 2), dy = py - (b.top + b.height * 0.6);
				var d = Math.sqrt(dx * dx + dy * dy) || 1, k = Math.min(1, d / 300) * 5;
				p.style.transform = 'translate(' + (dx / d * k).toFixed(2) + 'px,' + (dy / d * k).toFixed(2) + 'px)';
			});
		};
		document.addEventListener('mousemove', function (e) { look(e.clientX, e.clientY); }, { passive: true });
		document.addEventListener('pointerdown', function (e) { if (e.pointerType === 'touch') look(e.clientX, e.clientY); }, { passive: true });
	}

	/* ---------- Laser cursor: dot, scorch trail, crosshair over links, coordinates ---------- */
	if (fine && !calm && RC.cursor !== false) {
		var size = RC.cursorSize || 9;
		var dot = document.createElement('div');
		dot.className = 'rc-dot';
		dot.setAttribute('aria-hidden', 'true');
		dot.innerHTML = '<i></i><b></b>';
		dot.style.width = dot.style.height = size + 'px';
		dot.style.setProperty('--dot', size + 'px');
		document.body.appendChild(dot);
		root.classList.add('has-rc-cursor');

		var coords = null;
		if (RC.coords !== false) {
			coords = document.createElement('div');
			coords.className = 'rc-coords';
			coords.setAttribute('aria-hidden', 'true');
			document.body.appendChild(coords);
		}

		var trailMs = RC.trail == null ? 450 : RC.trail;
		var canvas = null, ctx = null, pts = [], dpr = Math.min(2, window.devicePixelRatio || 1);
		if (trailMs > 0) {
			canvas = document.createElement('canvas');
			canvas.className = 'rc-trail';
			canvas.setAttribute('aria-hidden', 'true');
			document.body.appendChild(canvas);
			ctx = canvas.getContext('2d');
			var fit = function () { canvas.width = innerWidth * dpr; canvas.height = innerHeight * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); };
			fit();
			window.addEventListener('resize', fit);
		}
		var css = getComputedStyle(root);
		var spark = (css.getPropertyValue('--spark-rgb') || '239 150 49').trim().split(/\s+/).join(',');

		var HOT = 'a, button, [role="button"], input[type="submit"], input[type="file"], label, summary, select';
		var x = -100, y = -100, cx = -100, cy = -100, shown = false, running = false;
		function frame() {
			cx += (x - cx) * 0.5;
			cy += (y - cy) * 0.5;
			dot.style.transform = 'translate3d(' + (cx - size / 2) + 'px,' + (cy - size / 2) + 'px,0)';
			if (coords) coords.style.transform = 'translate3d(' + (cx + 16) + 'px,' + (cy + 14) + 'px,0)';
			var busy = Math.abs(x - cx) > 0.3 || Math.abs(y - cy) > 0.3;
			if (ctx) {
				var now = performance.now();
				while (pts.length && now - pts[0].t > trailMs) pts.shift();
				ctx.clearRect(0, 0, innerWidth, innerHeight);
				for (var i = 1; i < pts.length; i++) {
					var a = 1 - (now - pts[i].t) / trailMs; // 1 fresh .. 0 gone
					if (pts[i].jump) continue;
					ctx.beginPath();
					ctx.moveTo(pts[i - 1].x, pts[i - 1].y);
					ctx.lineTo(pts[i].x, pts[i].y);
					ctx.lineCap = 'round';
					// scorch: a dark, slightly wide line that fades slowly
					ctx.strokeStyle = 'rgba(70,35,22,' + (a * 0.28).toFixed(3) + ')';
					ctx.lineWidth = 2.4;
					ctx.stroke();
					// glow: bright spark colour near the dot only
					if (a > 0.55) {
						ctx.strokeStyle = 'rgba(' + spark + ',' + ((a - 0.55) * 1.8).toFixed(3) + ')';
						ctx.lineWidth = 1.4;
						ctx.stroke();
					}
				}
				if (pts.length) busy = true;
			}
			if (busy) requestAnimationFrame(frame); else running = false;
		}
		function wake() { if (!running) { running = true; requestAnimationFrame(frame); } }

		document.addEventListener('mousemove', function (e) {
			x = e.clientX; y = e.clientY;
			if (!shown) {
				shown = true; cx = x; cy = y;
				dot.classList.add('on');
				if (coords) coords.classList.add('on');
				if (ctx) pts.push({ x: x, y: y, t: performance.now(), jump: true });
			}
			if (ctx) pts.push({ x: x, y: y, t: performance.now() });
			if (coords) {
				var px = Math.round(e.pageX), py = Math.round(e.pageY);
				coords.textContent = 'X ' + ('000' + px).slice(-4) + '  Y ' + ('000' + py).slice(-4);
			}
			wake();
		}, { passive: true });
		document.addEventListener('mouseleave', function () {
			shown = false; dot.classList.remove('on');
			if (coords) coords.classList.remove('on');
		});
		document.addEventListener('mouseover', function (e) {
			var t = e.target;
			if (t.tagName === 'IFRAME') { dot.classList.remove('on'); shown = false; if (coords) coords.classList.remove('on'); return; } // maps swallow mouse events
			var text = !!t.closest('input:not([type="submit"]):not([type="file"]), textarea');
			dot.classList.toggle('text', text);
			dot.classList.toggle('hot', !text && !!t.closest(HOT));
			if (coords) coords.classList.toggle('light', !!t.closest('.hero, .contact, .site-footer, .site-header'));
		});
		document.addEventListener('mousedown', function () { dot.querySelector('i').style.transform = 'scale(1.8)'; });
		document.addEventListener('mouseup', function () { dot.querySelector('i').style.transform = ''; });
	}

	/* ---------- Touch screens: burn mark, press feedback, photos scan when centred ---------- */
	if (!window.matchMedia('(hover: hover)').matches) {
		root.classList.add('rc-touch');
		var pressed = null, y0 = 0;
		var release = function () { if (pressed) { pressed.classList.remove('is-pressed'); pressed = null; } };
		document.addEventListener('pointerdown', function (e) {
			var t = e.target.closest && e.target.closest('.wp-block-gallery .wp-block-image, .wp-block-button__link, .rc-quote button');
			if (t) { pressed = t; y0 = window.scrollY; t.classList.add('is-pressed'); }
			if (RC.tapBurn !== false && !calm && e.pointerType === 'touch') {
				var s = document.createElement('span');
				s.className = 'rc-burn';
				s.style.left = e.clientX + 'px';
				s.style.top = e.clientY + 'px';
				document.body.appendChild(s);
				setTimeout(function () { s.remove(); }, 950);
			}
		}, { passive: true });
		['pointerup', 'pointercancel'].forEach(function (ev) { window.addEventListener(ev, function () { setTimeout(release, 120); }, { passive: true }); });
		window.addEventListener('scroll', function () { if (pressed && Math.abs(window.scrollY - y0) > 8) release(); }, { passive: true });
		window.addEventListener('pageshow', release);

		if (RC.tileFocus !== false && !calm && 'IntersectionObserver' in window) {
			var tiles = document.querySelectorAll('.scan, .wp-block-gallery .wp-block-image');
			var fio = new IntersectionObserver(function (entries) {
				entries.forEach(function (en) {
					var t = en.target;
					if (!en.isIntersecting) { t.classList.remove('in-focus'); return; }
					t.classList.remove('in-focus');
					void t.offsetWidth; // restart the animation
					t.classList.add('in-focus');
				});
			}, { rootMargin: '-45% 0px -45% 0px' }); // a thin band across the middle of the screen
			tiles.forEach(function (t) { fio.observe(t); });
		}
	}
})();
