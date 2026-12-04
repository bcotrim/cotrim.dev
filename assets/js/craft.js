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

	function initToc(toc) {
		const prose = document.querySelector('.craft-article .craft-prose');
		const headings = prose ? [...prose.querySelectorAll(':scope > h2[id]')] : [];
		if (headings.length < 2) return;

		const list = toc.querySelector('ol');
		const links = headings.map((h) => {
			const label = h.cloneNode(true);
			label.querySelectorAll('.craft-anchor').forEach((n) => n.remove());
			const a = document.createElement('a');
			a.href = `#${h.id}`;
			a.textContent = label.textContent.trim();
			const li = document.createElement('li');
			li.append(a);
			list.append(li);
			return a;
		});
		toc.hidden = false;

		let queued = false;
		const update = () => {
			queued = false;
			let current = -1;
			headings.forEach((h, i) => {
				if (h.getBoundingClientRect().top < innerHeight * 0.3) current = i;
			});
			links.forEach((a, i) => (i === current ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')));
		};
		addEventListener('scroll', () => {
			if (!queued) {
				queued = true;
				requestAnimationFrame(update);
			}
		}, { passive: true });
		update();
	}

	function initMode(button) {
		const root = document.documentElement;
		const names = { light: 'Light', dark: 'Dark' };
		const current = () => (root.dataset.theme === 'dark' ? 'dark' : 'light');
		const other = (mode) => (mode === 'dark' ? 'light' : 'dark');

		const render = () => {
			const mode = current();
			button.setAttribute('aria-label', `Theme: ${names[mode]}. Switch to ${names[other(mode)]}.`);
		};

		button.addEventListener('click', () => {
			const mode = other(current());
			root.dataset.theme = mode;
			try {
				localStorage.setItem('cotrim-theme', mode);
			} catch (e) {}
			render();
		});

		render();
	}

	document.querySelectorAll('[data-craft-mode]').forEach(initMode);
	document.querySelectorAll('.craft-toc').forEach(initToc);
	document.querySelectorAll('[data-craft-wall]').forEach(initWall);
	document.querySelectorAll('.craft-prose pre.wp-block-code').forEach(initCopy);
	document.querySelectorAll('[data-craft-clock]').forEach(initClock);
})();
