(function () {
	'use strict';

	const pad = (n, w = 2) => String(n).padStart(w, '0');

	function tickUptime() {
		const nodes = document.querySelectorAll('[data-con-uptime]');
		if (!nodes.length) return;
		nodes.forEach((el) => {
			const since = el.getAttribute('data-since') || '2024-06-01T00:00:00Z';
			const ms = Date.now() - new Date(since).getTime();
			if (ms < 0) { el.textContent = '0d 00:00:00'; return; }
			const d = Math.floor(ms / 86400000);
			const h = Math.floor((ms % 86400000) / 3600000);
			const m = Math.floor((ms % 3600000) / 60000);
			const s = Math.floor((ms % 60000) / 1000);
			el.textContent = `${d}d ${pad(h)}:${pad(m)}:${pad(s)}`;
		});
	}

	function clockTicker() {
		const clocks = [];
		document.querySelectorAll('[data-con-clock]').forEach((node) => {
			try {
				clocks.push({
					node,
					format: new Intl.DateTimeFormat('en-GB', {
						timeZone: node.getAttribute('data-tz') || undefined,
						hour: '2-digit',
						minute: '2-digit',
						second: '2-digit',
						timeZoneName: 'short',
					}),
				});
			} catch (_) {}
		});
		return () => {
			const now = new Date();
			clocks.forEach(({ node, format }) => { node.textContent = format.format(now); });
		};
	}

	function initUptime() {
		const tickClock = clockTicker();
		const tick = () => { tickUptime(); tickClock(); };
		tick();
		setInterval(tick, 1000);
	}

	function initActiveNav() {
		const items = document.querySelectorAll('.con-nav .wp-block-navigation-item');
		if (!items.length) return;
		const cur = document.body.classList.contains('single-post') ? '/blog' : (window.location.pathname.replace(/\/+$/, '') || '/');
		items.forEach((li) => {
			const a = li.querySelector('a');
			if (!a) return;
			let href;
			try { href = new URL(a.href, window.location.origin).pathname.replace(/\/+$/, '') || '/'; }
			catch (_) { return; }
			const isExact = href === cur;
			const isRoot  = href === '/' && cur === '/';
			const isHomeSection = href !== '/' && cur.indexOf(href) === 0;
			if (isExact || isRoot || isHomeSection) {
				li.classList.add('is-current', 'current-menu-item');
			}
		});
	}

	function initBlogFilter() {
		const bar = document.querySelector('[data-con-filter]');
		if (!bar) return;
		const chips = Array.from(bar.querySelectorAll('.con-chip[data-filter]'));
		const list = document.querySelector('.con-postlist');
		if (!list || !chips.length) return;
		const empty = document.createElement('p');
		empty.className = 'con-empty';
		empty.setAttribute('role', 'status');
		empty.hidden = true;
		list.after(empty);

		function apply(tag) {
			chips.forEach((c) => {
				const on = (c.getAttribute('data-filter') || 'all') === tag;
				c.classList.toggle('is-active', on);
				c.setAttribute('aria-pressed', String(on));
			});
			let shown = 0;
			list.querySelectorAll('[data-tag]').forEach((r) => {
				const match = tag === 'all' || (r.getAttribute('data-tag') || '').split(' ').includes(tag);
				r.style.display = match ? '' : 'none';
				if (match) shown++;
			});
			list.querySelectorAll('[data-year-group]').forEach((group) => {
				const visible = Array.from(group.querySelectorAll('[data-tag]')).some((r) => r.style.display !== 'none');
				group.style.display = visible ? '' : 'none';
			});
			empty.hidden = shown > 0;
			empty.textContent = shown ? '' : `no posts tagged ${tag} yet`;
		}

		function select(tag) {
			apply(tag);
			const url = new URL(window.location.href);
			if (tag === 'all') url.searchParams.delete('tag');
			else url.searchParams.set('tag', tag);
			history.replaceState(history.state, '', url.pathname + url.search + url.hash);
		}

		chips.forEach((chip) => {
			chip.addEventListener('click', () => select(chip.getAttribute('data-filter') || 'all'));
		});

		const initial = new URLSearchParams(window.location.search).get('tag');
		const known = chips.some((c) => c.getAttribute('data-filter') === initial);
		apply(initial && known ? initial : 'all');
	}

	function initReadingProgress() {
		const bar = document.querySelector('[data-con-progress] .con-progress-fill');
		if (!bar || (window.CSS && CSS.supports('animation-timeline: scroll()'))) return;
		let ticking = false;
		function update() {
			const doc = document.documentElement;
			const max = doc.scrollHeight - window.innerHeight;
			const ratio = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
			bar.style.transform = `scaleX(${ratio})`;
			ticking = false;
		}
		window.addEventListener('scroll', () => {
			if (!ticking) { window.requestAnimationFrame(update); ticking = true; }
		}, { passive: true });
		update();
	}

	function initPalette() {
		const cfg = window.cotrimPalette;
		if (!cfg || !cfg.assets) return;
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
		const isTyping = (t) => t instanceof HTMLElement && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName));

		document.querySelectorAll('[data-palette-open]').forEach((button) => {
			button.hidden = false;
			button.addEventListener('pointerenter', load, { once: true });
			button.addEventListener('click', show);
		});

		document.addEventListener('keydown', (event) => {
			const combo = (event.metaKey || event.ctrlKey) && !event.altKey && event.key.toLowerCase() === 'k';
			const slash = event.key === '/' && !event.metaKey && !event.ctrlKey && !event.altKey && !isTyping(event.target);
			if (!combo && !slash) return;
			event.preventDefault();
			if (!document.querySelector('dialog.palette[open]')) show();
		});
	}

	const motion = () => document.documentElement.classList.contains('con-js');
	function initGlyph404() {
		const box = document.querySelector('[data-con-glyph]');
		const ascii = window.cotrimAscii;
		if (!box || !ascii) return;
		const span = box.querySelector('span') || box;
		const fonts = document.fonts ? document.fonts.ready : Promise.resolve();
		fonts.then(() => {
			const cs = getComputedStyle(span);
			const rect = box.getBoundingClientRect();
			const scale = 2;
			return ascii.fromText(span.textContent.trim(), cs.fontFamily, {
				width: rect.width * scale,
				height: rect.height * scale,
				size: parseFloat(cs.fontSize) * scale,
				weight: cs.fontWeight,
				letterSpacing: (parseFloat(cs.letterSpacing) || 0) * scale,
				align: 'left',
				middle: 0.5,
			});
		}).then((luma) => ascii.mount(box, luma, { columns: (w) => Math.max(24, Math.round(w / 5)), radius: 0.35 }))
			.catch(() => {});
	}

	function initBoot() {
		const root = document.documentElement;
		const hero = document.querySelector('[data-con-hero]');
		if (!hero || !root.classList.contains('con-boot')) return;
		const cmd = hero.querySelector('[data-con-type]');
		const word = cmd.textContent;
		const caret = document.createElement('span');
		caret.className = 'con-caret con-caret--inline';
		caret.setAttribute('aria-hidden', 'true');
		cmd.textContent = '';
		cmd.classList.add('is-typing');
		cmd.after(caret);

		let i = 0;
		(function type() {
			if (i < word.length) {
				cmd.textContent += word[i++];
				setTimeout(type, 55 + Math.random() * 50);
				return;
			}
			setTimeout(() => {
				const items = hero.querySelectorAll('[data-boot]');
				items.forEach((el, n) => setTimeout(() => {
					el.classList.add('is-shown');
				}, n * 90));
				setTimeout(() => {
					caret.remove();
					root.classList.remove('con-boot');
					try { localStorage.setItem('cotrim-phosphor-sol-booted', '1'); } catch (_) {}
				}, items.length * 90 + 200);
			}, 180);
		})();
	}

	function initFlashlight() {
		if (!window.matchMedia('(hover: hover)').matches) return;
		document.addEventListener('pointermove', (e) => {
			const card = e.target.closest && e.target.closest('.con-project-card');
			if (!card) return;
			const r = card.getBoundingClientRect();
			card.style.setProperty('--mx', e.clientX - r.left + 'px');
			card.style.setProperty('--my', e.clientY - r.top + 'px');
		}, { passive: true });
	}

	function initMotion() {
		if (!motion()) return;
		initFlashlight();
		initGlyph404();
		initBoot();
	}

	function ready(fn) {
		if (document.readyState !== 'loading') fn();
		else document.addEventListener('DOMContentLoaded', fn);
	}

	ready(() => {
		initUptime();
		initActiveNav();
		initBlogFilter();
		initReadingProgress();
		initPalette();
		initMotion();
	});
})();
