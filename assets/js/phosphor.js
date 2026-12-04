(function () {
	'use strict';

	const root = document.documentElement;
	const pad = (n) => String(n).padStart(2, '0');
	const motion = () => root.classList.contains('phos-motion');
	const isTyping = (t) => t instanceof HTMLElement && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName));
	const TUBES = { p1: 'P1 green', p3: 'P3 amber', p4: 'P4 white' };

	function readSettings() {
		try { return JSON.parse(localStorage.getItem('phos') || '{}') || {}; } catch (_) { return {}; }
	}

	function saveSettings(patch) {
		const next = Object.assign(readSettings(), patch);
		try { localStorage.setItem('phos', JSON.stringify(next)); } catch (_) {}
		return next;
	}

	function applySettings(s) {
		root.setAttribute('data-phosphor', TUBES[s.tube] ? s.tube : 'p1');
		if (s.fx === false) root.setAttribute('data-fx', 'off'); else root.removeAttribute('data-fx');
		if (s.keys === false) root.setAttribute('data-keys', 'off'); else root.removeAttribute('data-keys');
		document.dispatchEvent(new CustomEvent('phos-change'));
	}

	function degauss() {
		if (!motion()) return;
		root.classList.remove('phos-degauss');
		void root.offsetWidth;
		root.classList.add('phos-degauss');
		setTimeout(() => root.classList.remove('phos-degauss'), 720);
	}

	function initSetup() {
		const panel = document.querySelector('[data-phos-setup]');
		if (!panel) return;
		const s = readSettings();
		const current = { tube: TUBES[s.tube] ? s.tube : 'p1', fx: s.fx === false ? 'off' : 'on', keys: s.keys === false ? 'off' : 'on' };
		Object.keys(current).forEach((name) => {
			const input = panel.querySelector(`input[name="phos-${name}"][value="${current[name]}"]`);
			if (input) input.checked = true;
		});
		panel.hidden = false;

		panel.addEventListener('change', (event) => {
			const input = event.target;
			const name = input.name.replace('phos-', '');
			const value = name === 'tube' ? input.value : input.value === 'on';
			applySettings(saveSettings({ [name]: value }));
			if (name === 'tube') degauss();
		});

		panel.addEventListener('keydown', (event) => {
			if (event.key !== 'Escape' || !panel.open) return;
			panel.open = false;
			panel.querySelector('summary').focus();
		});

		document.addEventListener('pointerdown', (event) => {
			if (panel.open && !panel.contains(event.target)) panel.open = false;
		});
	}

	function initClock() {
		const uptime = document.querySelectorAll('[data-phos-uptime]');
		const clocks = [];
		document.querySelectorAll('[data-phos-clock]').forEach((node) => {
			try {
				clocks.push({ node, format: new Intl.DateTimeFormat('en-GB', { timeZone: node.getAttribute('data-tz') || undefined, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }) });
			} catch (_) {}
		});
		function tick() {
			const now = new Date();
			uptime.forEach((el) => {
				const ms = Math.max(0, now - new Date(el.getAttribute('data-since')));
				el.textContent = `${Math.floor(ms / 86400000)}d ${pad(Math.floor(ms / 3600000) % 24)}:${pad(Math.floor(ms / 60000) % 60)}:${pad(Math.floor(ms / 1000) % 60)}`;
			});
			clocks.forEach(({ node, format }) => { node.textContent = format.format(now); });
		}
		if (!uptime.length && !clocks.length) return;
		tick();
		setInterval(tick, 1000);
	}

	function initHotkeys() {
		document.addEventListener('keydown', (event) => {
			if (root.getAttribute('data-keys') === 'off' || event.repeat || event.metaKey || event.ctrlKey || event.altKey || isTyping(event.target)) return;
			if (document.querySelector('dialog[open]')) return;
			const key = event.key.length === 1 ? event.key.toLowerCase() : '';
			const link = key && document.querySelector(`.phos-nav [data-phos-key="${key}"]`);
			if (!link) return;
			event.preventDefault();
			link.click();
		});
	}

	function initFilter() {
		const bar = document.querySelector('[data-phos-filter]');
		const list = document.querySelector('[data-phos-list]');
		if (!bar || !list) return;
		const chips = Array.from(bar.querySelectorAll('[data-filter]'));
		const empty = document.createElement('p');
		empty.className = 'phos-empty-filter';
		empty.setAttribute('role', 'status');
		list.append(empty);

		function apply(tag) {
			chips.forEach((c) => c.setAttribute('aria-pressed', String(c.getAttribute('data-filter') === tag)));
			let shown = 0;
			list.querySelectorAll('[data-tag]').forEach((row) => {
				const match = tag === 'all' || row.getAttribute('data-tag').split(' ').includes(tag);
				row.hidden = !match;
				if (match) shown++;
			});
			list.querySelectorAll('[data-year-group]').forEach((group) => {
				group.hidden = !group.querySelector('[data-tag]:not([hidden])');
			});
			empty.textContent = shown ? '' : `no posts tagged ${tag} yet`;
		}

		chips.forEach((chip) => chip.addEventListener('click', () => {
			const tag = chip.getAttribute('data-filter');
			apply(tag);
			const url = new URL(window.location.href);
			if (tag === 'all') url.searchParams.delete('tag'); else url.searchParams.set('tag', tag);
			history.replaceState(history.state, '', url.pathname + url.search + url.hash);
		}));

		const initial = new URLSearchParams(window.location.search).get('tag');
		apply(chips.some((c) => c.getAttribute('data-filter') === initial) ? initial : 'all');
	}

	function initProgress() {
		const bar = document.querySelector('[data-phos-progress] .phos-progress-fill');
		if (!bar || (window.CSS && CSS.supports('animation-timeline: scroll()'))) return;
		let ticking = false;
		function update() {
			const max = root.scrollHeight - window.innerHeight;
			bar.style.transform = `scaleX(${max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0})`;
			ticking = false;
		}
		window.addEventListener('scroll', () => {
			if (!ticking) { requestAnimationFrame(update); ticking = true; }
		}, { passive: true });
		update();
	}

	function initToc() {
		const nav = document.querySelector('[data-phos-toc]');
		const heads = Array.from(document.querySelectorAll('.phos-prose > h2[id]'));
		if (!nav || heads.length < 2) return;
		const list = nav.querySelector('ol');
		const links = heads.map((h, i) => {
			const clone = h.cloneNode(true);
			clone.querySelectorAll('.phos-anchor').forEach((a) => a.remove());
			const li = document.createElement('li');
			const a = document.createElement('a');
			const num = document.createElement('span');
			a.href = `#${h.id}`;
			num.textContent = `${i + 1}.0`;
			a.append(num, document.createTextNode(clone.textContent.trim()));
			li.append(a);
			list.append(li);
			return a;
		});
		nav.hidden = false;

		let ticking = false;
		function update() {
			const line = parseFloat(getComputedStyle(root).scrollPaddingTop) || 120;
			let active = -1;
			heads.forEach((h, i) => { if (h.getBoundingClientRect().top <= line + 8) active = i; });
			links.forEach((a, i) => {
				if (i === active) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
			});
			ticking = false;
		}
		window.addEventListener('scroll', () => {
			if (!ticking) { requestAnimationFrame(update); ticking = true; }
		}, { passive: true });
		update();
	}

	function initScrollers() {
		document.querySelectorAll('.phos-prose .wp-block-code > span, .phos-prose .wp-block-table, .phos-prose .wp-block-preformatted').forEach((el) => {
			if (el.scrollWidth > el.clientWidth + 1) el.tabIndex = 0;
		});
	}

	function initPalette() {
		const cfg = window.cotrimPalette;
		if (!cfg || !cfg.assets) return;
		const isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
		let loading = null;

		function inject(tag, attrs) {
			return new Promise((resolve, reject) => {
				const node = document.createElement(tag);
				Object.assign(node, attrs);
				node.onload = resolve;
				node.onerror = reject;
				document.head.append(node);
			});
		}

		function load() {
			if (!loading) {
				loading = Promise.all([
					inject('link', { rel: 'stylesheet', href: cfg.assets.css }),
					inject('script', { src: cfg.assets.js, async: true }),
				]).catch((err) => { loading = null; throw err; });
			}
			return loading;
		}

		const show = () => load().then(() => { if (cfg.open) cfg.open(); }).catch(() => {});

		document.querySelectorAll('[data-palette-open]').forEach((button) => {
			const key = button.querySelector('[data-palette-key]');
			if (key) key.textContent = isMac ? '⌘K' : 'ctrl K';
			button.setAttribute('aria-label', `${key ? key.textContent : ''} command palette`.trim());
			button.hidden = false;
			button.addEventListener('pointerenter', load, { once: true });
			button.addEventListener('click', show);
		});

		document.addEventListener('keydown', (event) => {
			const combo = (event.metaKey || event.ctrlKey) && !event.altKey && event.key.toLowerCase() === 'k';
			const slash = event.key === '/' && root.getAttribute('data-keys') !== 'off' && !event.metaKey && !event.ctrlKey && !event.altKey && !isTyping(event.target);
			if (!combo && !slash) return;
			event.preventDefault();
			if (!document.querySelector('dialog.palette[open]')) show();
		});
	}

	function mountPortrait() {
		const box = document.querySelector('[data-phos-portrait]');
		const pre = box && box.querySelector('pre');
		const ascii = window.cotrimAscii;
		if (!pre || !ascii || !motion()) return;
		box.classList.add('is-gl');
		ascii.mount(box, ascii.fromAsciiText(pre.textContent), { columns: 83, cellAspect: 5 / 3, radius: 0.22 })
			.then((destroy) => { if (!destroy) box.classList.remove('is-gl'); }, () => box.classList.remove('is-gl'));
	}

	function mountGlyph404() {
		const box = document.querySelector('[data-phos-glyph]');
		const ascii = window.cotrimAscii;
		if (!box || !ascii || !motion()) return;
		const span = box.querySelector('span');
		(document.fonts ? document.fonts.ready : Promise.resolve()).then(() => {
			const cs = getComputedStyle(span);
			const rect = box.getBoundingClientRect();
			return ascii.fromText(span.textContent.trim(), cs.fontFamily, {
				width: rect.width * 2,
				height: rect.height * 2,
				size: parseFloat(cs.fontSize) * 2,
				weight: cs.fontWeight,
				letterSpacing: 0,
				align: 'left',
				middle: 0.5,
				gain: 3,
			});
		}).then((luma) => ascii.mount(box, luma, { columns: (w) => Math.max(24, Math.round(w / 6)), radius: 0.35 }))
			.catch(() => {});
	}

	function boot(done) {
		if (root.classList.contains('phos-warm')) {
			saveSettings({ booted: true });
			setTimeout(() => root.classList.remove('phos-warm'), 800);
		}
		if (!root.classList.contains('phos-boot')) { done(); return; }

		const tube = TUBES[root.getAttribute('data-phosphor')] || TUBES.p1;
		const lines = [
			['Memory test', '640K OK'],
			['Phosphor', tube],
			['Location', 'Portugal'],
			['Household', 'wife, two kids, three cats, a dog'],
			['On the web', '14 yrs'],
		];
		const screen = document.createElement('div');
		screen.className = 'phos-bootscreen';
		screen.setAttribute('aria-hidden', 'true');
		screen.innerHTML = '<pre><span class="phos-boot-head">COTRIM.DEV  ROM v4.0</span><span data-out></span></pre><p class="phos-boot-skip">press any key to skip</p>';
		const out = screen.querySelector('[data-out]');
		document.body.append(screen);
		root.classList.remove('phos-boot');

		let finished = false;
		const timers = [];
		function finish() {
			if (finished) return;
			finished = true;
			timers.forEach(clearTimeout);
			window.removeEventListener('keydown', skip, true);
			saveSettings({ booted: true });
			screen.classList.add('is-off');
			setTimeout(() => screen.remove(), 240);
			done();
		}
		function skip(event) {
			if (event.type === 'keydown') {
				event.preventDefault();
				event.stopImmediatePropagation();
			}
			finish();
		}
		window.addEventListener('keydown', skip, true);
		screen.addEventListener('pointerdown', skip);

		const dots = (label) => ` ${'.'.repeat(Math.max(3, 18 - label.length))} `;
		let t = 520;
		lines.forEach(([label, value]) => {
			timers.push(setTimeout(() => { out.textContent += `${label}${dots(label)}${value}\n`; }, t));
			t += 230;
		});
		timers.push(setTimeout(() => { out.textContent += '\nLoading cotrim.dev _'; }, t));
		timers.push(setTimeout(finish, t + 520));
	}

	function ready(fn) {
		if (document.readyState !== 'loading') fn();
		else document.addEventListener('DOMContentLoaded', fn);
	}

	ready(() => {
		initSetup();
		initClock();
		initHotkeys();
		initFilter();
		initProgress();
		initToc();
		initScrollers();
		initPalette();
		boot(() => {
			mountPortrait();
			mountGlyph404();
		});
	});
})();
