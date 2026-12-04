(function () {
	'use strict';

	const doc = document.documentElement;
	const body = document.body;
	const pad = (n) => String(n).padStart(2, '0');
	const reading = !!document.querySelector('.tui-read');
	const isTyping = (t) => t instanceof HTMLElement && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName));
	const visible = (el) => !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);

	function initClock() {
		const clocks = [];
		document.querySelectorAll('[data-tui-clock]').forEach((node) => {
			try {
				clocks.push({ node, fmt: new Intl.DateTimeFormat('en-GB', { timeZone: node.dataset.tz, hour: '2-digit', minute: '2-digit', timeZoneName: 'short' }) });
			} catch (_) {}
		});
		const ups = document.querySelectorAll('[data-tui-uptime]');
		function tick() {
			const now = new Date();
			clocks.forEach(({ node, fmt }) => { node.textContent = fmt.format(now); });
			ups.forEach((el) => {
				const ms = Math.max(0, now - new Date(el.dataset.since));
				el.textContent = `${Math.floor(ms / 864e5)}d ${pad(Math.floor(ms / 36e5) % 24)}:${pad(Math.floor(ms / 6e4) % 60)}:${pad(Math.floor(ms / 1e3) % 60)}`;
			});
		}
		tick();
		setInterval(tick, 1000);
	}

	function initPalette() {
		const cfg = window.cotrimPalette;
		if (!cfg || !cfg.assets) return null;
		const isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);
		let loading = null;

		function inject(tag, attrs) {
			return new Promise((resolve, reject) => {
				const node = Object.assign(document.createElement(tag), attrs);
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

		document.querySelectorAll('[data-palette-open]').forEach((button) => {
			const key = button.querySelector('[data-palette-key]');
			if (key) key.textContent = isMac ? '⌘K' : 'ctrl K';
			button.hidden = false;
			button.addEventListener('pointerenter', load, { once: true });
			button.addEventListener('click', () => open());
		});

		function open(command) {
			if (document.querySelector('dialog.palette[open]')) return;
			load().then(() => cfg.open && cfg.open(command)).catch(() => {});
		}
		return open;
	}

	function initPreview() {
		const target = document.querySelector('[data-tui-preview]');
		if (!target) return;
		const pane = target.closest('.tui-pane');
		const rows = () => Array.from(document.querySelectorAll('a.tui-row')).filter((r) => r.querySelector('template'));
		let current = null;

		function select(row) {
			if (!row || row === current || !visible(target)) return;
			if (current) current.classList.remove('is-sel');
			current = row;
			row.classList.add('is-sel');
			target.replaceChildren(row.querySelector('template').content.cloneNode(true));
			target.classList.remove('is-swapped');
			void target.offsetWidth;
			target.classList.add('is-swapped');
		}

		const first = rows()[0];
		if (first && visible(target)) {
			current = first;
			first.classList.add('is-sel');
		}

		const pick = (e) => {
			const row = e.target.closest && e.target.closest('a.tui-row');
			if (row && row.querySelector('template')) select(row);
		};
		document.addEventListener('focusin', pick);
		document.addEventListener('pointerover', pick);
		pane.addEventListener('pointerenter', () => pane.classList.add('is-active'));
		pane.addEventListener('pointerleave', () => pane.classList.remove('is-active'));
	}

	function initFilter() {
		const input = document.querySelector('[data-tui-filter]');
		if (!input) return null;
		const items = Array.from(document.querySelectorAll('.tui-tree li'));
		const groups = Array.from(document.querySelectorAll('[data-tui-group]'));
		const count = document.querySelector('[data-tui-count]');
		const empty = document.querySelector('[data-tui-empty]');

		function apply() {
			const terms = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
			let shown = 0;
			items.forEach((li) => {
				const title = li.querySelector('[data-title]').dataset.title;
				const match = terms.every((t) => title.includes(t));
				li.hidden = !match;
				if (match) shown++;
			});
			groups.forEach((g) => {
				g.hidden = !g.querySelector('li:not([hidden])');
				if (terms.length && !g.hidden) g.open = true;
			});
			count.textContent = `${shown} of ${items.length}`;
			empty.hidden = shown > 0;
		}

		input.addEventListener('input', apply);
		input.addEventListener('keydown', (e) => {
			if (e.key === 'Escape') {
				input.value = '';
				apply();
				input.blur();
			} else if (e.key === 'Enter' || e.key === 'ArrowDown') {
				e.preventDefault();
				const row = document.querySelector('.tui-tree li:not([hidden]) a.tui-row');
				if (row && visible(row)) row.focus();
			}
		});
		return () => { input.focus(); input.select(); };
	}

	function initProgress() {
		const pos = document.querySelector('[data-tui-pos]');
		if (!pos) return;
		let ticking = false;
		function update() {
			ticking = false;
			const max = doc.scrollHeight - window.innerHeight;
			const y = window.scrollY;
			pos.textContent = max <= 4 ? 'All' : y <= 4 ? 'Top' : y >= max - 4 ? 'Bot' : `${Math.round((y / max) * 100)}%`;
		}
		window.addEventListener('scroll', () => {
			if (!ticking) { ticking = true; requestAnimationFrame(update); }
		}, { passive: true });
		update();
	}

	function initOutline() {
		const outline = document.querySelector('[data-tui-outline]');
		if (!outline) return;
		if (window.matchMedia('(max-width: 999px)').matches) outline.open = false;
		const links = Array.from(outline.querySelectorAll('a[href^="#"]'));
		const map = new Map();
		links.forEach((a) => {
			const h = document.getElementById(decodeURIComponent(a.hash.slice(1)));
			if (h) map.set(h, a);
		});
		if (!map.size || !('IntersectionObserver' in window)) return;
		const heads = Array.from(map.keys());
		let active = null;
		function mark() {
			const line = window.innerHeight * 0.3;
			let cur = null;
			heads.forEach((h) => { if (h.getBoundingClientRect().top <= line) cur = h; });
			const a = cur ? map.get(cur) : null;
			if (a === active) return;
			if (active) active.removeAttribute('aria-current');
			active = a;
			if (a) {
				a.setAttribute('aria-current', 'location');
				if (outline.scrollHeight > outline.clientHeight) a.scrollIntoView({ block: 'nearest' });
			}
		}
		const io = new IntersectionObserver(mark, { rootMargin: '0px 0px -60% 0px' });
		heads.forEach((h) => io.observe(h));
		window.addEventListener('scroll', () => requestAnimationFrame(mark), { passive: true });
		mark();
	}

	function initKeys(openPalette, focusFilter) {
		const whichkey = document.querySelector('[data-tui-whichkey]');
		const cfg = window.cotrimPalette || {};
		let pending = null;

		const rows = () => Array.from(document.querySelectorAll('main a.tui-row, main .tui-ol a')).filter((r) => visible(r) && !r.closest('[hidden]'));

		function moveRow(delta) {
			const list = rows();
			if (!list.length) return false;
			const i = list.indexOf(document.activeElement);
			const next = i === -1 ? (delta > 0 ? 0 : list.length - 1) : Math.min(list.length - 1, Math.max(0, i + delta));
			list[next].focus();
			list[next].scrollIntoView({ block: 'nearest' });
			return true;
		}

		function jumpSection(delta) {
			const heads = Array.from(document.querySelectorAll('.tui-prose :is(h2, h3)[id]'));
			const y = 80;
			const tops = heads.map((h) => h.getBoundingClientRect().top);
			const target = delta > 0 ? heads.find((h, i) => tops[i] > y + 4) : heads.filter((h, i) => tops[i] < y - 4).pop();
			if (target) {
				target.scrollIntoView();
				const a = target.querySelector('.tui-anchor');
				if (a) a.focus({ preventScroll: true });
			}
		}

		function closeChord() {
			pending = null;
			if (whichkey) whichkey.hidden = true;
		}

		function go(url) { if (url) window.location.href = url; }

		document.addEventListener('keydown', (e) => {
			const k = e.key;
			if ((e.metaKey || e.ctrlKey) && !e.altKey && k.toLowerCase() === 'k') {
				e.preventDefault();
				if (openPalette) openPalette();
				return;
			}
			if (e.metaKey || e.ctrlKey || e.altKey || isTyping(e.target) || document.querySelector('dialog[open]')) return;

			if (pending) {
				const target = { h: '/', b: cfg.blog, n: cfg.now }[k];
				closeChord();
				if (k === 'g') window.scrollTo(0, 0);
				else if (k === 'e') window.scrollTo(0, doc.scrollHeight);
				else if (target) go(target);
				else return;
				e.preventDefault();
				return;
			}

			switch (k) {
				case 'g':
					pending = setTimeout(closeChord, 1600);
					if (whichkey) whichkey.hidden = false;
					break;
				case 'G':
					window.scrollTo(0, doc.scrollHeight);
					break;
				case 'j':
				case 'k': {
					const d = k === 'j' ? 1 : -1;
					const inList = document.activeElement && document.activeElement.closest && document.activeElement.closest('main a.tui-row, main .tui-ol a');
					if (reading && !inList) window.scrollBy(0, d * 96);
					else if (!moveRow(d)) window.scrollBy(0, d * 96);
					break;
				}
				case ']':
				case '[':
					if (!reading) return;
					jumpSection(k === ']' ? 1 : -1);
					break;
				case '/':
					if (focusFilter) focusFilter();
					else if (openPalette) openPalette();
					break;
				case '?':
					if (openPalette) openPalette('help');
					break;
				case 'Escape':
					if (document.activeElement && document.activeElement !== body) document.activeElement.blur();
					return;
				default:
					if (/^[1-9]$/.test(k)) {
						const pane = Array.from(document.querySelectorAll('.tui-pane')).find((p) => {
							const key = p.querySelector(':scope > .tui-pane-title .tui-key');
							return key && key.textContent === k;
						});
						const first = pane && Array.from(pane.querySelectorAll('a, input, button, summary')).find(visible);
						if (!first) return;
						first.focus();
						first.scrollIntoView({ block: 'nearest' });
						break;
					}
					return;
			}
			e.preventDefault();
		});

		if (whichkey) whichkey.addEventListener('click', closeChord);
	}

	function initCopy() {
		if (!navigator.clipboard) return;
		document.querySelectorAll('.tui-prose pre.wp-block-code').forEach((pre) => {
			const code = pre.querySelector('code');
			if (!code) return;
			const button = Object.assign(document.createElement('button'), { type: 'button', className: 'tui-copy', textContent: 'copy' });
			button.setAttribute('aria-label', 'Copy code');
			button.addEventListener('click', () => {
				navigator.clipboard.writeText(code.innerText).then(() => {
					button.textContent = 'copied ✓';
					setTimeout(() => { button.textContent = 'copy'; }, 1600);
				}, () => {});
			});
			pre.append(button);
		});
	}

	function initScrollables() {
		const n = { table: 0, code: 0 };
		document.querySelectorAll('.tui-prose .wp-block-code > span, .tui-prose .wp-block-table').forEach((el) => {
			const kind = el.classList.contains('wp-block-table') ? 'table' : 'code';
			n[kind]++;
			if (el.scrollWidth <= el.clientWidth) return;
			el.tabIndex = 0;
			el.setAttribute('role', 'region');
			el.setAttribute('aria-label', `${kind === 'table' ? 'Table' : 'Code block'} ${n[kind]}, scrolls sideways`);
		});
	}

	function ready(fn) {
		if (document.readyState !== 'loading') fn();
		else document.addEventListener('DOMContentLoaded', fn);
	}

	ready(() => {
		initClock();
		const openPalette = initPalette();
		initPreview();
		initProgress();
		initOutline();
		initCopy();
		initScrollables();
		initKeys(openPalette, initFilter());
	});
})();
