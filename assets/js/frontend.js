(function () {
	'use strict';

	var i18n = (typeof window !== 'undefined' && window.kinefiSssI18n) || {
		expandAll: 'Tümünü Aç',
		collapseAll: 'Tümünü Kapat',
		results: '%d sonuç'
	};

	// Türkçe küçük harfe çevirir; "ı" ile "i" aynı sayılır ki "WIFI" de "wifi" bulsun.
	function normalize(str) {
		return (str || '')
			.normalize('NFC')
			.toLocaleLowerCase('tr-TR')
			.replace(/ı/g, 'i')
			.replace(/\s+/g, ' ')
			.trim();
	}

	// "#soru" için olası kimlikler: ham hali (yüzde kodlu slug) ve çözülmüş hali.
	function hashCandidates(hash) {
		var raw = (hash || '').replace(/^#/, '');
		if (!raw) {
			return [];
		}
		try {
			var decoded = decodeURIComponent(raw);
			return decoded === raw ? [raw] : [raw, decoded];
		} catch (e) {
			return [raw];
		}
	}

	function setItemOpen(item, open) {
		var trigger = item.querySelector('.kinefi-sss-trigger');
		var panel = item.querySelector('.kinefi-sss-panel');
		if (!trigger || !panel) {
			return;
		}
		item.classList.toggle('is-open', open);
		trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
		panel.hidden = !open;
	}

	function isOpen(item) {
		return item.classList.contains('is-open');
	}

	function initWrapper(wrapper) {
		var singleOpen = wrapper.getAttribute('data-single-open') === '1';
		var deepLink = wrapper.getAttribute('data-deep-link') === '1';
		var items = Array.prototype.slice.call(wrapper.querySelectorAll('.kinefi-sss-item'));
		var categories = Array.prototype.slice.call(wrapper.querySelectorAll('.kinefi-sss-category'));
		var searchInput = wrapper.querySelector('.kinefi-sss-search-input');
		var clearBtn = wrapper.querySelector('.kinefi-sss-search-clear');
		var countEl = wrapper.querySelector('.kinefi-sss-search-count');
		var noResults = wrapper.querySelector('.kinefi-sss-no-results');
		var toggleAllBtn = wrapper.querySelector('.kinefi-sss-toggle-all');
		var openBeforeSearch = null;

		var haystacks = items.map(function (item) {
			var question = item.querySelector('.kinefi-sss-question-text');
			var answer = item.querySelector('.kinefi-sss-answer');
			return normalize((question ? question.textContent : '') + ' ' + (answer ? answer.textContent : ''));
		});

		function updateToggleAll() {
			if (!toggleAllBtn) {
				return;
			}
			var visible = items.filter(function (item) {
				return !item.hidden;
			});
			var allOpen = visible.length > 0 && visible.every(isOpen);
			toggleAllBtn.setAttribute('data-state', allOpen ? 'open' : 'closed');
			toggleAllBtn.textContent = allOpen ? i18n.collapseAll : i18n.expandAll;
		}

		function open(item) {
			if (singleOpen) {
				items.forEach(function (other) {
					if (other !== item) {
						setItemOpen(other, false);
					}
				});
			}
			setItemOpen(item, true);
		}

		items.forEach(function (item) {
			var trigger = item.querySelector('.kinefi-sss-trigger');
			if (!trigger) {
				return;
			}
			trigger.addEventListener('click', function () {
				if (isOpen(item)) {
					setItemOpen(item, false);
				} else {
					open(item);
					if (deepLink && item.id && window.history && window.history.replaceState) {
						window.history.replaceState(null, '', '#' + item.id);
					}
				}
				updateToggleAll();
			});
		});

		if (toggleAllBtn) {
			toggleAllBtn.addEventListener('click', function () {
				var shouldOpen = toggleAllBtn.getAttribute('data-state') !== 'open';
				items.forEach(function (item) {
					if (!item.hidden) {
						setItemOpen(item, shouldOpen);
					}
				});
				updateToggleAll();
			});
		}

		function filterItems(rawQuery) {
			var query = normalize(rawQuery);

			// Arama bitince sorular aramadan önceki durumlarına döner.
			if (query && !openBeforeSearch) {
				openBeforeSearch = items.map(isOpen);
			}

			var matches = 0;
			items.forEach(function (item, index) {
				var matched = !query || haystacks[index].indexOf(query) !== -1;
				item.hidden = !matched;
				if (matched) {
					matches += 1;
				}
				if (query && matched && !singleOpen) {
					setItemOpen(item, true);
				} else if (!query && openBeforeSearch) {
					setItemOpen(item, openBeforeSearch[index]);
				}
			});
			if (!query) {
				openBeforeSearch = null;
			}

			categories.forEach(function (cat) {
				cat.hidden = !cat.querySelector('.kinefi-sss-item:not([hidden])');
			});
			if (clearBtn) {
				clearBtn.hidden = !query;
			}
			if (noResults) {
				noResults.hidden = matches > 0;
			}
			if (countEl) {
				countEl.textContent = query ? i18n.results.replace('%d', matches) : '';
			}

			updateToggleAll();
		}

		if (searchInput) {
			searchInput.addEventListener('input', function () {
				filterItems(searchInput.value);
			});
		}

		if (clearBtn && searchInput) {
			clearBtn.addEventListener('click', function () {
				searchInput.value = '';
				filterItems('');
				searchInput.focus();
			});
		}

		function openFromHash() {
			hashCandidates(window.location.hash).some(function (id) {
				var target = document.getElementById(id);
				if (!target || items.indexOf(target) === -1) {
					return false;
				}
				if (target.hidden) {
					searchInput.value = '';
					filterItems('');
				}
				open(target);
				updateToggleAll();
				var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
				setTimeout(function () {
					target.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' });
				}, 80);
				return true;
			});
		}

		if (deepLink) {
			window.addEventListener('hashchange', openFromHash);
			openFromHash();
		}

		updateToggleAll();
	}

	function init() {
		document.querySelectorAll('.kinefi-sss-wrapper').forEach(initWrapper);
	}

	if (typeof module !== 'undefined' && module.exports) {
		module.exports = { normalize: normalize, hashCandidates: hashCandidates };
		return;
	}

	// Betik geç yüklenirse (önbellek/optimizasyon eklentileri) DOMContentLoaded çoktan geçmiş olabilir.
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
