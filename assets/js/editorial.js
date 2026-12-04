(function () {
	var root = document.documentElement;

	var clockFormat = new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Lisbon', hour: '2-digit', minute: '2-digit' });
	var clocks = document.querySelectorAll('[data-clock]');
	function tick() {
		var now = new Date();
		clocks.forEach(function (el) {
			el.textContent = clockFormat.format(now);
			el.setAttribute('datetime', now.toISOString());
		});
	}
	if (clocks.length) {
		tick();
		setInterval(tick, 15000);
	}

	var wall = document.querySelector('[data-wall]');
	var caption = document.querySelector('[data-wall-caption]');
	if (wall && caption) {
		var fallback = caption.textContent;
		function show(e) {
			var slot = e.target.closest('[data-caption]');
			caption.textContent = slot ? slot.getAttribute('data-caption') : fallback;
		}
		wall.addEventListener('pointerover', show);
		wall.addEventListener('focusin', show);
		wall.addEventListener('pointerleave', function () { caption.textContent = fallback; });
		wall.addEventListener('focusout', function (e) {
			if (!wall.contains(e.relatedTarget)) caption.textContent = fallback;
		});
	}

	var article = document.querySelector('[data-article]');
	var prose = article && article.querySelector('.ed-prose');
	if (prose) {
		var queued = false;
		function progress() {
			queued = false;
			var box = prose.getBoundingClientRect();
			var span = box.height - window.innerHeight * 0.6;
			var p = span > 0 ? (window.innerHeight * 0.4 - box.top) / span : 1;
			root.style.setProperty('--read', Math.min(1, Math.max(0, p)).toFixed(4));
		}
		window.addEventListener('scroll', function () {
			if (!queued) {
				queued = true;
				requestAnimationFrame(progress);
			}
		}, { passive: true });
		window.addEventListener('resize', progress);
		progress();

		var toc = article.querySelector('.ed-toc');
		var headings = prose.querySelectorAll('h2[id]');
		if (toc && headings.length > 1) {
			var list = toc.querySelector('ol');
			var links = {};
			headings.forEach(function (h) {
				var a = document.createElement('a');
				var clone = h.cloneNode(true);
				clone.querySelectorAll('.ed-anchor').forEach(function (n) { n.remove(); });
				a.href = '#' + h.id;
				a.textContent = clone.textContent.trim();
				var li = document.createElement('li');
				li.appendChild(a);
				list.appendChild(li);
				links[h.id] = a;
			});
			toc.hidden = false;

			var current = null;
			var observer = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) current = entry.target.id;
				});
				Object.keys(links).forEach(function (id) {
					if (id === current) links[id].setAttribute('aria-current', 'true');
					else links[id].removeAttribute('aria-current');
				});
			}, { rootMargin: '0px 0px -70% 0px' });
			headings.forEach(function (h) { observer.observe(h); });
		}

		prose.querySelectorAll('.wp-block-table').forEach(function (fig) {
			if (fig.scrollWidth > fig.clientWidth) {
				fig.tabIndex = 0;
				fig.setAttribute('role', 'region');
				fig.setAttribute('aria-label', 'Table, scrolls sideways');
			}
		});

		if (navigator.clipboard) {
			prose.querySelectorAll('pre.wp-block-code').forEach(function (pre) {
				var code = pre.querySelector('code');
				if (!code) return;
				var button = document.createElement('button');
				button.type = 'button';
				button.className = 'ed-copy';
				button.textContent = 'Copy';
				button.setAttribute('aria-live', 'polite');
				button.addEventListener('click', function () {
					navigator.clipboard.writeText(code.innerText.replace(/\n$/, '')).then(function () {
						button.textContent = 'Copied';
						setTimeout(function () { button.textContent = 'Copy'; }, 1600);
					});
				});
				pre.appendChild(button);
			});
		}
	}
})();
