(() => {
	'use strict';
	const ignore = 'nav, footer, aside, script, style, form, button, noscript, template, svg, [hidden], [aria-hidden=true], [role=navigation], .screen-reader-text, .wp-block-navigation, .comments-area, .wp-block-comments, #comments, .hibrt, .hiblu, .hibct';
	const articles = new Map();
	const edges = new Set();
	let framePending = false;
	function scan(article) {
		let text = '', images = 0;
		function visit(node) {
			if (node.nodeType === Node.TEXT_NODE) {
				text += node.nodeValue;
				return;
			}
			if (node.nodeType !== Node.ELEMENT_NODE || node.matches(ignore)) return;
			const style = getComputedStyle(node);
			if (style.display === 'none' || style.visibility === 'hidden' || style.contentVisibility === 'hidden') return;
			if (node.matches('img')) images++;
			const separate = !style.display.startsWith('inline') || node.matches('br');
			if (separate) text += ' ';
			for (const child of node.childNodes) {
				if (node.matches('details:not([open])') && child.nodeName !== 'SUMMARY') continue;
				visit(child);
			}
			if (separate) text += ' ';
		}
		visit(article);
		const words = text.match(/[\p{L}\p{N}]+(?:[’'-][\p{L}\p{N}]+)*/gu)?.length || 0;
		return {words, images};
	}
	const label = (template, n, strings) => template.replaceAll('{minutes}', n === 1 ? strings.minute : strings.minutes).replaceAll('{n}', String(n));
	function calculate(article, items) {
		const {words, images} = scan(article);
		for (const item of items) {
			const {root, strings} = item;
			item.duration = words / Number(root.dataset.wpm) + images * Number(root.dataset.seconds) / 60;
			root.querySelector('.hibrt-total').textContent = label(strings.full, Math.max(1, Math.ceil(item.duration)), strings);
			const count = root.querySelector('.hibrt-count');
			if (count) count.textContent = label(words === 1 ? strings.word : strings.words, words, strings);
		}
		const nodes = [...article.children].filter(child => !child.matches(ignore) && child.getClientRects().length);
		items.first = nodes[0] || article;
		items.last = nodes[nodes.length - 1] || article;
	}
	function track() {
		framePending = false;
		for (const items of articles.values()) {
			const top = items.first.getBoundingClientRect().top;
			const bottom = items.last.getBoundingClientRect().bottom;
			// Reach 100% as the last line enters the viewport. For short articles, track the visible portion.
			const range = bottom - top - innerHeight;
			const ratio = range > 0 ? -top / range : (innerHeight - top) / Math.max(1, bottom - top);
			const progress = Math.max(0, Math.min(1, ratio));
			for (const item of items) {
				if (item.bar) item.bar.style.setProperty('--hibrt-ratio', progress.toFixed(5));
				const minutes = Math.ceil(item.duration * (1 - progress));
				if (item.remaining && minutes !== item.minutes) {
					item.minutes = minutes;
					item.remaining.textContent = label(item.strings.left, minutes, item.strings);
				}
			}
		}
	}
	function queue() {
		if (!framePending) requestAnimationFrame(track);
		framePending = true;
	}
	function init() {
		document.querySelectorAll('.hibrt:not(.hibrt-preview)').forEach(root => {
			if (root.dataset.hibrtInit) return;
			root.dataset.hibrtInit = '1';
			const article = root.closest('.wp-block-post-content, .entry-content, .post-content, [itemprop=articleBody]') || root.closest('article, main') || root.parentElement;
			const strings = JSON.parse(root.dataset.labels);
			const remaining = root.querySelector('.hibrt-left');
			let bar = root.querySelector('.hibrt-bar');
			if (bar && !edges.has(bar.dataset.edge)) {
				edges.add(bar.dataset.edge);
				document.body.append(bar);
			} else bar = null;
			if (!articles.has(article)) articles.set(article, []);
			articles.get(article).push({root, strings, remaining, bar});
		});
		if (!articles.size) return;
		function refresh() {
			articles.forEach((items, article) => calculate(article, items));
			queue();
		}
		refresh();
		let timer;
		window.addEventListener('resize', () => {
			clearTimeout(timer);
			timer = setTimeout(refresh, 150);
		});
		window.addEventListener('load', queue);
		window.addEventListener('scroll', queue, {passive: true});
		document.addEventListener('toggle', refresh, true);
		const observer = new ResizeObserver(queue);
		articles.forEach((items, article) => observer.observe(article));
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
	else init();
})();
