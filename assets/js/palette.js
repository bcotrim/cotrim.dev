(function () {
	'use strict';

	const cfg = window.cotrimPalette;
	if (!cfg || cfg.open) return;

	const HISTORY_KEY = 'cotrim-tui:palette-history';
	const WIPED_SLUG = 'the-day-an-ai-agent-wiped-my-branch';
	const posts = cfg.posts || [];
	const links = cfg.links || {};
	const blogUrl = cfg.blog || '/blog/';
	const nowUrl = cfg.now || '/now/';

	const BASE = [
		{ command: 'ls blog', label: 'ls blog', hint: 'list every post' },
		{ command: 'cd blog', label: 'cd blog', hint: 'go to the writing index' },
		{ command: 'cd now', label: 'cd now', hint: 'what I am up to' },
		{ command: 'cd ~', label: 'cd ~', hint: 'go home' },
		{ command: 'whoami', label: 'whoami', hint: 'who is this' },
		...Object.keys(links).map((name) => ({
			command: `open ${name}`,
			label: `open ${name}`,
			hint: links[name].replace(/^mailto:|^https?:\/\//, '').replace(/\/$/, ''),
		})),
		{ command: 'help', label: 'help', hint: 'list commands' },
		{ command: 'clear', label: 'clear', hint: 'clear the screen' },
	];

	const POST_SUGGESTIONS = posts.map((post) => ({
		command: `open ${post.slug}`,
		label: post.title,
		hint: `${post.number} · ${post.tag}`,
	}));

	function readHistory() {
		try {
			const value = JSON.parse(sessionStorage.getItem(HISTORY_KEY) || '[]');
			return Array.isArray(value) ? value : [];
		} catch (_) {
			return [];
		}
	}

	function writeHistory(list) {
		try {
			sessionStorage.setItem(HISTORY_KEY, JSON.stringify(list.slice(-50)));
		} catch (_) {}
	}

	function score(query, text) {
		const q = query.toLowerCase();
		const t = text.toLowerCase();
		if (!q) return 0;
		if (t.startsWith(q)) return 3 + q.length / t.length;
		if (t.includes(q)) return 2 + q.length / t.length;
		let i = 0;
		let gaps = 0;
		let last = -1;
		for (const ch of q) {
			const found = t.indexOf(ch, i);
			if (found === -1) return 0;
			if (last !== -1) gaps += found - last - 1;
			last = found;
			i = found + 1;
		}
		return 1 / (1 + gaps / 4);
	}

	function findPost(query) {
		const q = query.replace(/^#0*/, '').trim();
		if (!q) return undefined;
		const byNumber = posts.find((p) => p.number.replace(/^#0*/, '') === q);
		if (byNumber) return byNumber;
		const ranked = posts
			.map((post) => ({ post, s: Math.max(score(q, post.slug), score(q, post.title)) }))
			.filter(({ s }) => s > 0.35)
			.sort((a, b) => b.s - a.s);
		return ranked.length ? ranked[0].post : undefined;
	}

	function el(tag, className, text) {
		const node = document.createElement(tag);
		if (className) node.className = className;
		if (text !== undefined) node.textContent = text;
		return node;
	}

	let dialog;
	let output;
	let input;
	let list;
	let suggestions = [];
	let active = -1;
	let history = readHistory();
	let historyIndex = -1;
	let returnFocus = null;

	function print(content, className) {
		const line = el('p', ('pal-line ' + (className || '')).trim());
		if (typeof content === 'string') line.textContent = content;
		else line.append(content);
		output.append(line);
		output.scrollTop = output.scrollHeight;
	}

	function echo(command) {
		const line = el('span');
		line.append(el('span', 'sign', '~ $ '), command);
		print(line, 'pal-echo');
	}

	function link(text, href) {
		const a = el('a', 'pal-link', text);
		a.href = href;
		return a;
	}

	function go(url) {
		dialog.close();
		if (/^https?:/.test(url) && new URL(url).origin !== window.location.origin) {
			window.open(url, '_blank', 'noopener');
			return;
		}
		window.location.href = url;
	}

	function listPosts() {
		posts.forEach((post) => {
			const line = el('span');
			line.append(el('span', 'pal-dim', `${post.number}  `), link(post.title, post.url));
			print(line);
		});
		print(`${posts.length} post${posts.length === 1 ? '' : 's'}`, 'pal-dim');
	}

	function cd(target) {
		const t = (target || '~').replace(/\/+$/, '') || '/';
		if (['~', '/'].includes(t)) return go('/');
		if (['blog', '~/blog', '/blog'].includes(t)) return go(blogUrl);
		if (['now', '~/now', '/now'].includes(t)) return go(nowUrl);
		if (t === '..') {
			if (document.body.classList.contains('single-post')) return go(blogUrl);
			const parts = window.location.pathname.split('/').filter(Boolean);
			return go(parts.length > 1 ? `/${parts.slice(0, -1).join('/')}/` : '/');
		}
		const post = findPost(t.replace(/^(~\/|\/)?blog\//, ''));
		if (post) return go(post.url);
		print(`cd: no such file or directory: ${target}`, 'pal-err');
	}

	function open(target) {
		if (!target) return print("open: missing operand. try 'open github' or 'open <post>'", 'pal-err');
		const name = target.toLowerCase();
		if (links[name]) return go(links[name]);
		const post = findPost(target);
		if (post) return go(post.url);
		print(`open: nothing matches '${target}'`, 'pal-err');
	}

	function help() {
		[
			['ls blog', 'list every post'],
			['cd <~|blog|now|..|post>', 'navigate'],
			['open <post|github|linkedin|mail|rss>', 'fuzzy-open a post or link'],
			['whoami', 'who is this'],
			['clear', 'clear the screen'],
			['exit', 'close (or press esc)'],
			['', ''],
			['keys', ''],
			['j / k', 'move through lists, or scroll a post'],
			['[ / ]', 'previous / next section in a post'],
			['g h · g b · g n', 'go home, blog, now'],
			['g g · G', 'top / bottom of the page'],
			['1–5', 'jump to a pane'],
			['/', 'filter the blog list, or open this hub'],
			['⌘K · ctrl K', 'open this hub'],
		].forEach(([cmd, desc]) => {
			const line = el('span');
			line.append(el('span', 'pal-cmd', cmd.padEnd(38, ' ')), el('span', 'pal-dim', desc));
			print(line);
		});
	}

	function run(raw) {
		const command = raw.trim();
		if (!command) return;
		echo(command);
		history = history.filter((h) => h !== command).concat(command);
		historyIndex = -1;
		writeHistory(history);

		const parts = command.split(/\s+/);
		const name = parts.shift() || '';
		const arg = parts.join(' ');

		if (name === 'rm' && /-\w*r\w*f|-\w*f\w*r/.test(arg)) {
			print("whoa. I've seen what a force-push did to a branch once.", 'pal-warn');
			const post = posts.find((p) => p.slug === WIPED_SLUG);
			if (post) {
				const line = el('span');
				line.append(el('span', 'pal-dim', 'required reading: '), link(`${post.number} ${post.title}`, post.url));
				print(line);
			}
			return;
		}

		switch (name) {
			case 'help':
			case '?':
				return help();
			case 'clear':
				output.replaceChildren();
				return;
			case 'ls':
				return arg && !/^(~\/)?blog\/?$|^-/.test(arg)
					? print(`ls: cannot access '${arg}': no such file or directory`, 'pal-err')
					: listPosts();
			case 'cd':
				return cd(arg || '~');
			case 'open':
			case 'cat':
				return open(arg);
			case 'whoami': {
				const hero = document.querySelector('[data-tui-hero]');
				if (hero) {
					dialog.close();
					hero.scrollIntoView({ behavior: 'smooth' });
					return;
				}
				return go('/');
			}
			case 'sudo':
				print('bernardo is not in the sudoers file. this incident will be reported.', 'pal-warn');
				return print('(nice try, though)', 'pal-dim');
			case 'exit':
			case 'q':
			case ':q':
				return dialog.close();
			default:
				print(`command not found: ${name}. try 'help'`, 'pal-err');
		}
	}

	function compute() {
		const q = input.value.trim();
		if (!q) {
			suggestions = POST_SUGGESTIONS.slice(0, 3).concat(BASE.slice(0, 4));
		} else {
			const term = q.replace(/^(open|cd|cat)\s+/, '');
			suggestions = BASE.concat(POST_SUGGESTIONS)
				.map((s) => ({ s, v: Math.max(score(q, s.command), score(term, s.label), score(term, s.command)) }))
				.filter(({ v }) => v > 0.35)
				.sort((a, b) => b.v - a.v)
				.slice(0, 7)
				.map(({ s }) => s);
		}
		active = q && suggestions.length ? 0 : -1;
		renderList();
	}

	function renderList() {
		list.replaceChildren(...suggestions.map((s, i) => {
			const item = el('li', 'pal-item');
			item.id = `pal-opt-${i}`;
			item.setAttribute('role', 'option');
			item.setAttribute('aria-selected', String(i === active));
			item.append(el('span', 'pal-item-label', s.label));
			if (s.hint) item.append(el('span', 'pal-item-hint', s.hint));
			item.addEventListener('mousedown', (e) => {
				e.preventDefault();
				input.value = '';
				run(s.command);
				if (dialog.open) compute();
			});
			return item;
		}));
		list.hidden = suggestions.length === 0;
		input.setAttribute('aria-expanded', String(!list.hidden));
		if (active >= 0) input.setAttribute('aria-activedescendant', `pal-opt-${active}`);
		else input.removeAttribute('aria-activedescendant');
	}

	function move(delta) {
		if (!suggestions.length) return;
		active = (active + delta + suggestions.length) % suggestions.length;
		renderList();
		const node = list.children[active];
		if (node) node.scrollIntoView({ block: 'nearest' });
	}

	function browseHistory(delta) {
		if (!history.length) return;
		if (historyIndex === -1) historyIndex = delta < 0 ? history.length - 1 : -1;
		else historyIndex = Math.min(history.length, Math.max(0, historyIndex + delta));
		if (historyIndex >= history.length) historyIndex = -1;
		input.value = historyIndex === -1 ? '' : history[historyIndex];
		list.hidden = true;
		input.setAttribute('aria-expanded', 'false');
	}

	function onKey(event) {
		const browsing = historyIndex !== -1 || !input.value;
		switch (event.key) {
			case 'ArrowDown':
			case 'ArrowUp': {
				event.preventDefault();
				const delta = event.key === 'ArrowDown' ? 1 : -1;
				if (browsing && (event.key === 'ArrowUp' || historyIndex !== -1)) browseHistory(delta);
				else move(delta);
				break;
			}
			case 'Tab': {
				const pick = suggestions[active] || suggestions[0];
				if (!pick) return;
				event.preventDefault();
				input.value = `${pick.command} `;
				compute();
				break;
			}
			case 'Enter': {
				event.preventDefault();
				const pick = active >= 0 ? suggestions[active] : undefined;
				const typed = input.value.trim();
				const command = pick && typed && !typed.includes(' ') ? pick.command : typed || (pick && pick.command);
				input.value = '';
				if (command) run(command);
				if (dialog.open) compute();
				break;
			}
			case 'l':
				if (event.ctrlKey) {
					event.preventDefault();
					output.replaceChildren();
				}
				break;
		}
	}

	function build() {
		dialog = el('dialog', 'palette');
		dialog.setAttribute('aria-label', 'Command palette');

		const head = el('div', 'pal-head');
		head.append(el('span', 'pal-title', 'hub'), el('kbd', 'pal-esc', 'esc'));

		output = el('div', 'pal-out');
		output.setAttribute('role', 'log');
		output.setAttribute('aria-live', 'polite');

		const form = el('form', 'pal-form');
		const prompt = el('label', 'pal-prompt');
		prompt.htmlFor = 'pal-input';
		prompt.append(el('span', 'sign', '~ $'));
		input = el('input', 'pal-input');
		input.id = 'pal-input';
		input.type = 'text';
		input.autocomplete = 'off';
		input.spellcheck = false;
		input.placeholder = "type a command, or 'help'";
		input.setAttribute('autocapitalize', 'off');
		input.setAttribute('role', 'combobox');
		input.setAttribute('aria-expanded', 'false');
		input.setAttribute('aria-controls', 'pal-list');
		input.setAttribute('aria-autocomplete', 'list');
		form.append(prompt, input);
		form.addEventListener('submit', (e) => e.preventDefault());

		list = el('ul', 'pal-list');
		list.id = 'pal-list';
		list.setAttribute('role', 'listbox');
		list.setAttribute('aria-label', 'Suggestions');

		const hint = el('p', 'pal-hint', '↑↓ select · tab complete · enter run · esc close');

		dialog.append(head, output, form, list, hint);
		document.body.append(dialog);

		input.addEventListener('input', () => {
			historyIndex = -1;
			compute();
		});
		input.addEventListener('keydown', onKey);
		dialog.addEventListener('click', (e) => {
			if (e.target === dialog) dialog.close();
		});
		dialog.addEventListener('close', () => {
			document.documentElement.classList.remove('palette-open');
			if (returnFocus && document.contains(returnFocus)) returnFocus.focus();
		});

		print('cotrim.dev shell. type help for commands.', 'pal-dim');
	}

	cfg.open = function (command) {
		if (!dialog) build();
		if (dialog.open) return;
		returnFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
		document.documentElement.classList.add('palette-open');
		dialog.showModal();
		input.value = '';
		compute();
		input.focus();
		if (command) run(command);
	};
})();
