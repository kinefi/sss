(function () {
	'use strict';

	function normalizeTr(str) {
		return (str || '').toLocaleLowerCase('tr-TR').trim();
	}

	function setItemOpen(item, open) {
		var trigger = item.querySelector('.kinefi-sss-trigger');
		var panel = item.querySelector('.kinefi-sss-panel');
		if (!trigger || !panel) {
			return;
		}
		item.classList.toggle('is-open', open);
		trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
		if (open) {
			panel.removeAttribute('hidden');
		} else {
			panel.setAttribute('hidden', '');
		}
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

		function updateToggleAllState() {
			if (!toggleAllBtn) {
				return;
			}
			var visibleItems = items.filter(function (it) {
				return !it.hidden;
			});
			var allOpen = visibleItems.length > 0 && visibleItems.every(function (it) {
				return it.classList.contains('is-open');
			});
			toggleAllBtn.setAttribute('data-state', allOpen ? 'open' : 'closed');
			toggleAllBtn.textContent = allOpen ? 'Tümünü Kapat' : 'Tümünü Aç';
		}

		items.forEach(function (item) {
			var trigger = item.querySelector('.kinefi-sss-trigger');
			if (!trigger) {
				return;
			}
			trigger.addEventListener('click', function () {
				var willOpen = !item.classList.contains('is-open');
				if (singleOpen && willOpen) {
					items.forEach(function (other) {
						if (other !== item) {
							setItemOpen(other, false);
						}
					});
				}
				setItemOpen(item, willOpen);
				updateToggleAllState();

				if (deepLink && willOpen && item.id && window.history && window.history.replaceState) {
					window.history.replaceState(null, '', '#' + item.id);
				}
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
				updateToggleAllState();
			});
		}

		function filterItems(rawQuery) {
			var query = normalizeTr(rawQuery);
			if (clearBtn) {
				clearBtn.hidden = query.length === 0;
			}

			var matchCount = 0;
			items.forEach(function (item) {
				var haystack = normalizeTr(item.getAttribute('data-search'));
				var matched = query === '' || haystack.indexOf(query) !== -1;
				item.hidden = !matched;
				if (matched) {
					matchCount += 1;
					if (query !== '') {
						setItemOpen(item, true);
					}
				}
			});

			categories.forEach(function (cat) {
				var visibleInCat = cat.querySelectorAll('.kinefi-sss-item:not([hidden])').length;
				cat.hidden = visibleInCat === 0;
			});

			if (noResults) {
				noResults.hidden = matchCount > 0;
			}

			if (countEl) {
				countEl.textContent = query !== '' ? matchCount + ' sonuç' : '';
			}

			updateToggleAllState();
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

		if (deepLink && window.location.hash) {
			var targetId = decodeURIComponent(window.location.hash.slice(1));
			var targetItem = targetId ? document.getElementById(targetId) : null;
			if (targetItem && wrapper.contains(targetItem) && targetItem.classList.contains('kinefi-sss-item')) {
				setItemOpen(targetItem, true);
				setTimeout(function () {
					targetItem.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}, 80);
			}
		}

		updateToggleAllState();
	}

	document.addEventListener('DOMContentLoaded', function () {
		var wrappers = document.querySelectorAll('.kinefi-sss-wrapper');
		wrappers.forEach(initWrapper);
	});
})();
