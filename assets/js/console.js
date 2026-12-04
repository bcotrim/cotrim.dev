/**
 * Console — cotrim.dev v3 runtime behaviors.
 * Pulse/blink/hover are CSS-only. JS handles live uptime, active nav,
 * blog filter, reading-progress bar, the ASCII portrait render, the
 * whoami boot sequence, scroll-in stagger, and the card flashlight.
 */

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
		const isTyping = (t) => t instanceof HTMLElement && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName));

		document.querySelectorAll('[data-palette-open]').forEach((button) => {
			const key = button.querySelector('[data-palette-key]');
			if (key) key.textContent = isMac ? '⌘K' : 'ctrl K';
			button.hidden = false;
			button.addEventListener('pointerenter', load, { once: true });
			button.addEventListener('click', show);
		});

		document.addEventListener('keydown', (event) => {
			const combo = (event.metaKey || event.ctrlKey) && !event.altKey && event.key.toLowerCase() === 'k';
			const slash = sessionStorage.getItem('cotrim-tui-keys') !== 'off' && event.key === '/' && !event.metaKey && !event.ctrlKey && !event.altKey && !isTyping(event.target);
			if (!combo && !slash) return;
			event.preventDefault();
			if (!document.querySelector('dialog.palette[open]')) show();
		});
	}

	function initTuiKeys() {
		const toggle = document.querySelector('[data-tui-toggle]');
		const help = document.querySelector('[data-tui-shortcuts]');
		if (!toggle || !help) return;

		let enabled = sessionStorage.getItem('cotrim-tui-keys') !== 'off';
		let prefixUntil = 0;
		const update = () => {
			toggle.setAttribute('aria-pressed', String(enabled));
			help.hidden = !enabled;
		};
		toggle.hidden = false;
		toggle.addEventListener('click', () => {
			enabled = !enabled;
			sessionStorage.setItem('cotrim-tui-keys', enabled ? 'on' : 'off');
			update();
		});
		update();

		document.addEventListener('keydown', (event) => {
			if (!enabled || event.defaultPrevented || event.ctrlKey || event.metaKey ||
				event.altKey || event.shiftKey || document.querySelector('dialog[open]') ||
				event.target.closest?.('input, textarea, select, [contenteditable]')) return;

			const key = event.key;
			if (key === 'h' && performance.now() < prefixUntil) {
				window.location.assign(document.querySelector('.con-mark').href);
			}
			prefixUntil = key === 'g' ? performance.now() + 1000 : 0;
			if (key !== 'j' && key !== 'k') return;
			const rows = Array.from(document.querySelectorAll('main .con-row'));
			if (!rows.length) return;
			event.preventDefault();
			const current = rows.indexOf(document.activeElement);
			const next = current < 0 ? (key === 'j' ? 0 : rows.length - 1) :
				Math.max(0, Math.min(rows.length - 1, current + (key === 'j' ? 1 : -1)));
			rows[next].focus();
		});
	}

	function ready(fn) {
		if (document.readyState !== 'loading') fn();
		else document.addEventListener('DOMContentLoaded', fn);
	}

	ready(() => {
		initUptime();
		initActiveNav();
		initReadingProgress();
		initPalette();
		initTuiKeys();
	});
})();
