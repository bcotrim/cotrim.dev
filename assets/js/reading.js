(() => {
	const content = document.querySelector('.con-article .wp-block-post-content');
	if (!content) return;

	for (const region of content.querySelectorAll('.wp-block-code, .wp-block-table')) {
		if (region.scrollWidth > region.clientWidth) {
			region.tabIndex = 0;
			region.setAttribute('role', 'region');
			region.setAttribute('aria-label', region.matches('pre') ? 'Scrollable code' : 'Scrollable table');
		}
	}

	const headings = content.querySelectorAll('h2[id]');
	if (headings.length < 2) return;

	const contents = document.createElement('details');
	contents.className = 'contents';
	contents.open = matchMedia('(min-width: 1220px)').matches;
	const summary = document.createElement('summary');
	summary.textContent = 'In this issue';
	const list = document.createElement('ol');
	for (const heading of headings) {
		const label = heading.cloneNode(true);
		label.querySelector('.con-anchor')?.remove();
		const item = document.createElement('li');
		const link = document.createElement('a');
		link.href = '#' + encodeURIComponent(heading.id);
		link.textContent = label.textContent.trim();
		item.append(link);
		list.append(item);
	}
	contents.append(summary, list);
	content.before(contents);
})();
