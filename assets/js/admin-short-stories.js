/**
 * KH Author Suite — collapsible chapters on All Short Stories admin list.
 */
(function () {
	'use strict';

	var LIST_SELECTOR = '#the-list';

	function getPostId(row) {
		var match = (row.id || '').match(/^post-(\d+)$/);
		return match ? match[1] : null;
	}

	function getLevel(row) {
		var match = row.className.match(/\blevel-(\d+)\b/);
		return match ? parseInt(match[1], 10) : 0;
	}

	function listRows(list) {
		return Array.prototype.filter.call(list.querySelectorAll(':scope > tr'), function (row) {
			return !row.classList.contains('no-items') && !row.classList.contains('inline-edit-row');
		});
	}

	function buildGroups(list) {
		var rows = listRows(list);
		var groups = [];
		var seen = {};

		rows.forEach(function (row) {
			var parentId = getPostId(row);
			if (!parentId || seen[parentId]) {
				return;
			}

			var children = rows.filter(function (candidate) {
				return candidate.classList.contains('kh-child-of-' + parentId);
			});

			// Fallback for hierarchical level-* markup when PHP classes are absent.
			if (!children.length && 0 === getLevel(row)) {
				var collecting = false;
				children = [];
				rows.forEach(function (candidate) {
					if (candidate === row) {
						collecting = true;
						return;
					}
					if (!collecting) {
						return;
					}
					var level = getLevel(candidate);
					if (0 === level) {
						collecting = false;
						return;
					}
					if (level > 0) {
						children.push(candidate);
					}
				});
			}

			if (!children.length) {
				return;
			}

			seen[parentId] = true;
			groups.push({ parent: row, children: children });
		});

		return groups;
	}

	function chapterLabel(count) {
		return 1 === count ? '1 chapter' : String(count) + ' chapters';
	}

	function childCheckbox(row) {
		return row.querySelector('.check-column input[type="checkbox"]');
	}

	function setChildrenCollapsed(children, collapsed) {
		children.forEach(function (child) {
			child.hidden = collapsed;
			child.classList.toggle('kh-chapter-row--collapsed', collapsed);
			var checkbox = childCheckbox(child);
			if (!checkbox) {
				return;
			}
			if (collapsed) {
				checkbox.checked = false;
				checkbox.disabled = true;
			} else {
				checkbox.disabled = false;
			}
		});
	}

	function setExpanded(group, expanded) {
		var toggle = group.parent.querySelector('.kh-chapter-toggle');
		var icon = toggle ? toggle.querySelector('.kh-chapter-toggle-icon') : null;

		setChildrenCollapsed(group.children, !expanded);
		group.parent.classList.toggle('kh-chapter-parent--expanded', expanded);
		group.parent.classList.toggle('kh-chapter-parent--collapsed', !expanded);

		if (toggle) {
			toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
		}
		if (icon) {
			icon.textContent = expanded ? '▾' : '▸';
		}
	}

	function ensureToggle(group) {
		if (!group.children.length) {
			return null;
		}

		var existing = group.parent.querySelector('.kh-chapter-toggle');
		if (existing) {
			return existing;
		}

		var titleCell = group.parent.querySelector(
			'td.column-title, td.title, th.column-title, th.title, .row-title'
		);
		if (titleCell && titleCell.classList.contains('row-title')) {
			titleCell = titleCell.closest('td, th') || titleCell.parentElement;
		}
		if (!titleCell) {
			return null;
		}

		var childIds = group.children
			.map(function (child) {
				return child.id;
			})
			.filter(Boolean);

		var toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'kh-chapter-toggle';
		toggle.setAttribute('aria-expanded', 'false');
		if (childIds.length) {
			toggle.setAttribute('aria-controls', childIds.join(' '));
		}

		var icon = document.createElement('span');
		icon.className = 'kh-chapter-toggle-icon';
		icon.setAttribute('aria-hidden', 'true');
		icon.textContent = '▸';

		var count = document.createElement('span');
		count.className = 'kh-chapter-toggle-count';
		count.textContent = chapterLabel(group.children.length);

		var sr = document.createElement('span');
		sr.className = 'screen-reader-text';
		sr.textContent = 'Toggle chapters';

		toggle.appendChild(icon);
		toggle.appendChild(document.createTextNode(' '));
		toggle.appendChild(count);
		toggle.appendChild(sr);

		var strong = titleCell.querySelector('strong');
		var rowTitle = titleCell.querySelector('a.row-title');
		if (strong && strong.parentNode) {
			strong.parentNode.insertBefore(toggle, strong);
		} else if (rowTitle && rowTitle.parentNode) {
			rowTitle.parentNode.insertBefore(toggle, rowTitle);
		} else {
			titleCell.insertBefore(toggle, titleCell.firstChild);
		}

		toggle.addEventListener('click', function (event) {
			event.preventDefault();
			event.stopPropagation();
			var expanded = 'true' !== toggle.getAttribute('aria-expanded');
			setExpanded(group, expanded);
		});

		return toggle;
	}

	function hasActiveListFilter() {
		var params = new URLSearchParams(window.location.search);
		var search = (params.get('s') || '').trim();
		if (search) {
			return true;
		}

		var filterKeys = ['author', 'm', 'cat', 'category_name', 'tag', 'tag_id', 'post_status'];
		for (var i = 0; i < filterKeys.length; i++) {
			var key = filterKeys[i];
			var value = params.get(key);
			if (!value) {
				continue;
			}
			if ('post_status' === key && ('all' === value || 'publish' === value)) {
				continue;
			}
			return true;
		}

		var searchInput = document.querySelector('#post-search-input');
		if (searchInput && String(searchInput.value || '').trim()) {
			return true;
		}

		return false;
	}

	function findGroupForRow(groups, row) {
		for (var i = 0; i < groups.length; i++) {
			var group = groups[i];
			if (group.parent === row) {
				return group;
			}
			if (group.children.indexOf(row) !== -1) {
				return group;
			}
		}
		return null;
	}

	function expandGroupForChild(groups, childRow) {
		var group = findGroupForRow(groups, childRow);
		if (group && group.children.length) {
			setExpanded(group, true);
		}
	}

	function guardBulkSelection(list) {
		function clearCollapsedChecks() {
			var collapsed = list.querySelectorAll('tr.kh-chapter-row--collapsed .check-column input[type="checkbox"]');
			Array.prototype.forEach.call(collapsed, function (checkbox) {
				checkbox.checked = false;
				checkbox.disabled = true;
			});
		}

		document.addEventListener('change', function (event) {
			var target = event.target;
			if (!(target instanceof HTMLInputElement) || 'checkbox' !== target.type) {
				return;
			}
			if (!target.closest('#cb-select-all-1, #cb-select-all-2, #the-list')) {
				return;
			}
			window.setTimeout(clearCollapsedChecks, 0);
		});

		document.addEventListener('click', function (event) {
			var target = event.target;
			if (!(target instanceof Element)) {
				return;
			}
			if (!target.closest('#cb-select-all-1, #cb-select-all-2')) {
				return;
			}
			window.setTimeout(clearCollapsedChecks, 0);
		});
	}

	function bindQuickEditExpand(groups) {
		document.addEventListener('click', function (event) {
			var target = event.target;
			if (!(target instanceof Element)) {
				return;
			}
			var link = target.closest('button.editinline, a.editinline');
			if (!link) {
				return;
			}
			var row = link.closest('tr');
			if (!row) {
				return;
			}
			if (row.classList.contains('kh-chapter-child') || getLevel(row) > 0 || /kh-child-of-\d+/.test(row.className)) {
				expandGroupForChild(groups, row);
			}
		});
	}

	function init() {
		var list = document.querySelector(LIST_SELECTOR);
		if (!list) {
			return;
		}

		var groups = buildGroups(list);
		var autoExpand = hasActiveListFilter();

		groups.forEach(function (group) {
			group.parent.classList.add('kh-chapter-parent');
			group.children.forEach(function (child) {
				child.classList.add('kh-chapter-child');
			});
			ensureToggle(group);
			setExpanded(group, autoExpand);
		});

		guardBulkSelection(list);
		bindQuickEditExpand(groups);
	}

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
