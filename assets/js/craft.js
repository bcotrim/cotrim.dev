(() => {
	const still = matchMedia('(prefers-reduced-motion: reduce)');

	function initWall(wall) {
		const cols = Number(wall.dataset.cols) || 8;
		const tiles = [...wall.children].filter((t) => !t.classList.contains('is-missing'));
		const button = wall.parentElement.querySelector('[data-craft-shuffle]');
		const q = new Map(tiles.map((t) => [t, parseInt(t.style.getPropertyValue('--q'), 10) || 0]));
		const pos = new Map([...wall.children].map((t, i) => [t, [i % cols, Math.floor(i / cols)]]));
		let last = null;
		let messy = false;
		let settle;

		const set = (t, n, delay) => {
			q.set(t, n);
			t.style.transitionDelay = delay ? `${delay}ms` : '';
			t.style.setProperty('--q', n);
		};

		const label = () => {
			button.textContent = messy ? 'Tidy up' : 'Shuffle';
		};

		const turn = (t) => {
			if (!t || !q.has(t)) return;
			set(t, q.get(t) + 1, 0);
			messy = true;
			label();
		};

		const wave = (next) => {
			clearTimeout(settle);
			let max = 0;
			tiles.forEach((t) => {
				const [x, y] = pos.get(t);
				const delay = still.matches ? 0 : (x + y) * 45;
				max = Math.max(max, delay);
				set(t, next(q.get(t), x, y), delay);
			});
			settle = setTimeout(() => tiles.forEach((t) => (t.style.transitionDelay = '')), max + 700);
		};

		const hit = (e) => {
			const t = document.elementFromPoint(e.clientX, e.clientY);
			return t && wall.contains(t) ? t.closest('.craft-tile') : null;
		};

		wall.addEventListener('pointermove', (e) => {
			const t = hit(e);
			if (t !== last) {
				last = t;
				turn(t);
			}
		});
		wall.addEventListener('pointerdown', (e) => {
			if (e.pointerType === 'mouse') return;
			last = hit(e);
			turn(last);
		});
		wall.addEventListener('pointerleave', () => (last = null));

		button.hidden = false;
		button.addEventListener('click', () => {
			if (messy) {
				wave((n, x, y) => (n % 2 === (x + y) % 2 ? n + 2 : n + 1));
			} else {
				wave((n) => n + (Math.random() < 0.5 ? 1 : 2));
			}
			messy = !messy;
			label();
		});

		if (!still.matches) {
			setTimeout(() => wave((n) => n + 2), 350);
		}
	}

	function initCopy(pre, i) {
		const code = pre.querySelector('code');
		if (!code) return;
		const scroller = pre.firstElementChild;
		if (scroller.scrollWidth > scroller.clientWidth) {
			scroller.tabIndex = 0;
			scroller.setAttribute('role', 'region');
			scroller.setAttribute('aria-label', `Code sample ${i + 1}, scrollable`);
		}
		if (!navigator.clipboard) return;
		const b = document.createElement('button');
		b.type = 'button';
		b.className = 'craft-copy';
		b.textContent = 'Copy';
		b.setAttribute('aria-live', 'polite');
		let reset;
		b.addEventListener('click', () => {
			navigator.clipboard.writeText(code.innerText.replace(/\n$/, '')).then(
				() => {
					b.textContent = 'Copied';
					b.classList.add('is-done');
				},
				() => (b.textContent = 'Select and copy')
			);
			clearTimeout(reset);
			reset = setTimeout(() => {
				b.textContent = 'Copy';
				b.classList.remove('is-done');
			}, 1800);
		});
		pre.append(b);
	}

	function initClock(el) {
		let fmt;
		try {
			fmt = new Intl.DateTimeFormat('en-GB', { timeZone: el.dataset.tz, hour: '2-digit', minute: '2-digit' });
		} catch (e) {
			return;
		}
		const tick = () => (el.textContent = `, where it’s ${fmt.format(new Date())}`);
		tick();
		setInterval(tick, 15000);
	}

	function initMode(button) {
		const root = document.documentElement;
		const modes = ['system', 'light', 'dark'];
		const names = { system: 'System', light: 'Light', dark: 'Dark' };
		let mode = root.dataset.theme || 'system';

		const render = () => {
			const next = modes[(modes.indexOf(mode) + 1) % modes.length];
			button.setAttribute('aria-label', `Theme: ${names[mode]}. Switch to ${names[next]}.`);
		};

		button.addEventListener('click', () => {
			mode = modes[(modes.indexOf(mode) + 1) % modes.length];
			if (mode === 'system') delete root.dataset.theme;
			else root.dataset.theme = mode;
			try {
				if (mode === 'system') localStorage.removeItem('cotrim-theme');
				else localStorage.setItem('cotrim-theme', mode);
			} catch (e) {}
			render();
		});

		render();
	}

	document.querySelectorAll('[data-craft-mode]').forEach(initMode);
	document.querySelectorAll('[data-craft-wall]').forEach(initWall);
	document.querySelectorAll('.craft-prose pre.wp-block-code').forEach(initCopy);
	document.querySelectorAll('[data-craft-clock]').forEach(initClock);
})();
