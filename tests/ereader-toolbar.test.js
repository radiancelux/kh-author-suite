/**
 * Unit checks for the e-reader toolbar auto-hide decision helper.
 */
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const source = fs.readFileSync(path.join(__dirname, '..', 'assets/js/ereader.js'), 'utf8');

const localStorage = {
	_data: {},
	getItem(key) {
		return Object.prototype.hasOwnProperty.call(this._data, key) ? this._data[key] : null;
	},
	setItem(key, value) {
		this._data[key] = String(value);
	}
};

const context = {
	window: {},
	document: {
		readyState: 'complete',
		querySelector() { return null; },
		querySelectorAll() { return []; },
		getElementById() { return null; },
		addEventListener() {},
		body: {
			getAttribute() { return null; },
			classList: { contains() { return false; }, toggle() {}, add() {}, remove() {} }
		},
		documentElement: {
			classList: { contains() { return false; }, add() {}, remove() {} },
			setAttribute() {},
			scrollHeight: 2000
		},
		activeElement: null
	},
	localStorage,
	Math,
	parseInt,
	Date,
	JSON
};
context.window = context;
context.window.scrollY = 0;
context.window.pageYOffset = 0;
context.window.innerHeight = 800;
context.window.addEventListener = function () {};
context.window.requestAnimationFrame = function (fn) { return 1; };
context.window.cancelAnimationFrame = function () {};
context.window.matchMedia = function () { return { matches: false }; };
context.window.MutationObserver = undefined;
context.window.khAuthorSuiteEreader = { resumeThreshold: 15, i18n: {} };
context.window.getComputedStyle = function () {
	return { display: 'block', visibility: 'visible', position: 'sticky', bottom: '18px' };
};

vm.runInNewContext(source, context);

/* Keep the object closed over by ereader.js (reassignments to window.khAuthorSuiteEreader do not update it). */
const ereaderConfig = context.window.khAuthorSuiteEreader;

const decide = context.window.khAuthorSuiteEreaderToolbarDecide;
if (typeof decide !== 'function') {
	throw new Error('ereader toolbar decide helper was not exported');
}

function assert(name, actual, expected) {
	if (actual !== expected) {
		throw new Error(name + ': expected ' + expected + ', got ' + actual);
	}
}

const base = { threshold: 80, drawerOpen: false, focusLocked: false, reduceMotion: false };
assert('near top stays visible', decide(40, 10, base), 'show');
assert('scroll down hides', decide(200, 120, base), 'hide');
assert('scroll up reveals', decide(160, 200, base), 'show');
assert('small movement keeps state', decide(203, 200, base), 'keep');
assert('drawer keeps toolbar visible', decide(240, 180, Object.assign({}, base, { drawerOpen: true })), 'show');
assert('keyboard focus keeps toolbar visible', decide(240, 180, Object.assign({}, base, { focusLocked: true })), 'show');
assert('reduced motion keeps toolbar visible', decide(240, 180, Object.assign({}, base, { reduceMotion: true })), 'show');

/* When the shared header helper exists, the toolbar decide should reuse it. */
context.window.khAuthorSuiteHeaderDecide = function () {
	return 'show';
};
assert('delegates to shared header decide', decide(240, 180, base), 'show');
context.window.khAuthorSuiteHeaderDecide = function () {
	return 'hide';
};
assert('delegates hide from shared header decide', decide(240, 180, base), 'hide');

const visibleOffset = context.window.khAuthorSuiteEreaderVisibleHeaderOffset;
if (typeof visibleOffset !== 'function') {
	throw new Error('ereader visible header offset helper was not exported');
}

assert(
	'sticky header at top uses full height',
	visibleOffset({
		present: true,
		position: 'sticky',
		display: 'block',
		visibility: 'visible',
		rect: { top: 0, bottom: 80, height: 80 }
	}),
	80
);
assert(
	'sticky header below admin bar uses header height not bottom',
	visibleOffset({
		present: true,
		position: 'sticky',
		display: 'block',
		visibility: 'visible',
		rect: { top: 32, bottom: 112, height: 80 }
	}),
	80
);
assert(
	'non-sticky scrolled-offscreen header returns 0',
	visibleOffset({
		present: true,
		position: 'relative',
		display: 'block',
		visibility: 'visible',
		rect: { top: -120, bottom: -40, height: 80 },
		offsetHeight: 80
	}),
	0
);
assert(
	'static header partially past top clamps to visible remnant',
	visibleOffset({
		present: true,
		position: 'static',
		display: 'block',
		visibility: 'visible',
		rect: { top: -50, bottom: 30, height: 80 }
	}),
	30
);
assert(
	'hidden autohide class returns 0',
	visibleOffset({
		present: true,
		headerHidden: true,
		position: 'sticky',
		display: 'block',
		visibility: 'visible',
		rect: { top: 0, bottom: 80, height: 80 }
	}),
	0
);
assert(
	'focus mode returns 0',
	visibleOffset({
		focusMode: true,
		present: true,
		position: 'sticky',
		display: 'block',
		visibility: 'visible',
		rect: { top: 0, bottom: 80, height: 80 }
	}),
	0
);

const resumePad = context.window.khAuthorSuiteEreaderResumeReservePadding;
if (typeof resumePad !== 'function') {
	throw new Error('ereader resume reserve padding helper was not exported');
}
assert('resume pad hidden is 0', resumePad({ visible: false, height: 64, bottomOffset: 18 }), 0);
assert('resume pad visible height + bottom', resumePad({ visible: true, height: 64, bottomOffset: 18 }), 82);
assert('resume pad includes safe area', resumePad({ visible: true, height: 50, bottomOffset: 18, safeArea: 12 }), 80);
assert('resume pad clamps negatives', resumePad({ visible: true, height: -10, bottomOffset: -5 }), 0);

const isHeaderTx = context.window.khAuthorSuiteEreaderIsHeaderTransformTransition;
if (typeof isHeaderTx !== 'function') {
	throw new Error('ereader header transform transition helper was not exported');
}
assert('transform transition matches', isHeaderTx({ propertyName: 'transform' }), true);
assert('empty property matches', isHeaderTx({ propertyName: '' }), true);
assert('null event matches', isHeaderTx(null), true);
assert('opacity transition ignored', isHeaderTx({ propertyName: 'opacity' }), false);

const syncCollapse = context.window.khAuthorSuiteEreaderSyncCollapseButton;
if (typeof syncCollapse !== 'function') {
	throw new Error('ereader collapse sync helper was not exported');
}

function makeCollapseBtn() {
	const attrs = {};
	const icon = {
		textContent: '▴',
		attrs: { 'aria-hidden': 'true' },
		setAttribute(name, value) {
			this.attrs[name] = String(value);
		}
	};
	return {
		attrs,
		icon,
		setAttribute(name, value) {
			attrs[name] = String(value);
		},
		querySelector(sel) {
			return sel === '.kh-ereader-toolbar-collapse-icon' ? icon : null;
		}
	};
}

context.window.khAuthorSuiteEreader = {
	resumeThreshold: 15,
	i18n: {
		collapse: 'Collapse reading controls',
		expand: 'Expand reading controls'
	}
};

const expandedBtn = makeCollapseBtn();
syncCollapse(expandedBtn, false);
assert('collapse aria-expanded when open', expandedBtn.attrs['aria-expanded'], 'true');
assert('collapse aria-label when open', expandedBtn.attrs['aria-label'], 'Collapse reading controls');
assert('collapse title when open', expandedBtn.attrs.title, 'Collapse reading controls');
assert('collapse glyph when open', expandedBtn.icon.textContent, '▴');
assert('collapse glyph aria-hidden', expandedBtn.icon.attrs['aria-hidden'], 'true');

const collapsedBtn = makeCollapseBtn();
syncCollapse(collapsedBtn, true);
assert('collapse aria-expanded when collapsed', collapsedBtn.attrs['aria-expanded'], 'false');
assert('collapse aria-label when collapsed', collapsedBtn.attrs['aria-label'], 'Expand reading controls');
assert('collapse title when collapsed', collapsedBtn.attrs.title, 'Expand reading controls');
assert('collapse glyph when collapsed', collapsedBtn.icon.textContent, '▾');

const formatStep = context.window.khAuthorSuiteEreaderFormatComfortStep;
if (typeof formatStep !== 'function') {
	throw new Error('ereader comfort step format helper was not exported');
}

/* Mutate the closed-over config object used by i18n(). */
ereaderConfig.i18n.leadingStep = 'Spacing %1$d/%2$d';
ereaderConfig.i18n.measureStep = 'Width %1$d/%2$d';

const leadingMid = formatStep('leading', 1, 3);
assert('leading step text mid', leadingMid.stepText, '2/3');
assert('leading aria mid', leadingMid.ariaLabel, 'Spacing 2/3');
assert('leading title mid', leadingMid.title, 'Spacing 2/3');

const leadingFirst = formatStep('leading', 0, 3);
assert('leading step text first', leadingFirst.stepText, '1/3');
assert('leading aria first', leadingFirst.ariaLabel, 'Spacing 1/3');

const leadingLast = formatStep('leading', 2, 3);
assert('leading step text last', leadingLast.stepText, '3/3');
assert('leading aria last', leadingLast.ariaLabel, 'Spacing 3/3');

const measureMid = formatStep('measure', 1, 3);
assert('measure step text mid', measureMid.stepText, '2/3');
assert('measure aria mid', measureMid.ariaLabel, 'Width 2/3');
assert('measure title mid', measureMid.title, 'Width 2/3');

const measureClamped = formatStep('measure', 99, 3);
assert('measure clamps high index', measureClamped.stepText, '3/3');
assert('measure clamps high aria', measureClamped.ariaLabel, 'Width 3/3');

const syncStep = context.window.khAuthorSuiteEreaderSyncComfortStepButton;
if (typeof syncStep !== 'function') {
	throw new Error('ereader comfort step sync helper was not exported');
}

function makeStepBtn() {
	const attrs = {};
	const step = { textContent: '2/3' };
	return {
		attrs,
		step,
		setAttribute(name, value) {
			attrs[name] = String(value);
		},
		querySelector(sel) {
			return sel === '.kh-ereader-step' ? step : null;
		}
	};
}

const spacingBtn = makeStepBtn();
syncStep(spacingBtn, 'leading', 0, 3);
assert('sync leading step text', spacingBtn.step.textContent, '1/3');
assert('sync leading aria', spacingBtn.attrs['aria-label'], 'Spacing 1/3');
assert('sync leading title', spacingBtn.attrs.title, 'Spacing 1/3');

const widthBtn = makeStepBtn();
syncStep(widthBtn, 'measure', 2, 3);
assert('sync measure step text', widthBtn.step.textContent, '3/3');
assert('sync measure aria', widthBtn.attrs['aria-label'], 'Width 3/3');
assert('sync measure title', widthBtn.attrs.title, 'Width 3/3');

/* English fallbacks when i18n keys are missing. */
delete ereaderConfig.i18n.leadingStep;
delete ereaderConfig.i18n.measureStep;
const fallback = formatStep('leading', 1, 3);
assert('leading fallback aria', fallback.ariaLabel, 'Spacing 2/3');
const fallbackMeasure = formatStep('measure', 0, 3);
assert('measure fallback aria', fallbackMeasure.ariaLabel, 'Width 1/3');

/* Exercise the real click handlers and persisted preferences through a full cycle. */
function loadComfortReader(storage) {
	const listeners = {};
	const buttons = {};
	['leading', 'measure'].forEach(function (kind) {
		const btn = makeStepBtn();
		const attr = 'data-kh-' + kind;
		btn.hasAttribute = function (name) { return name === attr; };
		btn.getAttribute = function (name) { return name === attr ? '1' : null; };
		btn.closest = function () { return btn; };
		buttons['[' + attr + ']'] = btn;
	});
	const root = {
		attrs: {},
		styles: {},
		setAttribute(name, value) { this.attrs[name] = String(value); },
		getAttribute(name) { return Object.prototype.hasOwnProperty.call(this.attrs, name) ? this.attrs[name] : null; },
		querySelector(sel) { return buttons[sel] || null; },
		querySelectorAll() { return []; },
		contains(el) { return Object.values(buttons).includes(el); },
		addEventListener(type, fn) { listeners[type] = fn; }
	};
	root.style = {
		setProperty(name, value) { root.styles[name] = value; }
	};
	const ctx = Object.assign({}, context, {
		document: Object.assign({}, context.document, {
			querySelector(sel) { return sel === '.kh-ereader' ? root : null; }
		}),
		localStorage: storage,
		khAuthorSuiteEreader: { resumeThreshold: 15, i18n: {} }
	});
	ctx.window = ctx;
	vm.runInNewContext(source, ctx);
	return {
		root,
		click(kind) {
			listeners.click({ target: buttons['[data-kh-' + kind + ']'] });
		},
		button(kind) {
			return buttons['[data-kh-' + kind + ']'];
		}
	};
}

[
	{ kind: 'leading', label: 'Spacing', css: '--kh-ereader-leading', values: ['1.5', '1.7', '1.9'] },
	{ kind: 'measure', label: 'Width', css: '--kh-ereader-measure', values: ['38rem', '44rem', '52rem'] }
].forEach(function (control) {
	const kind = control.kind;
	const data = {};
	const storage = {
		getItem(key) { return Object.prototype.hasOwnProperty.call(data, key) ? data[key] : null; },
		setItem(key, value) { data[key] = String(value); }
	};
	let reader = loadComfortReader(storage);

	function check(index, stage) {
		const prefix = kind + ' ' + stage;
		const step = (index + 1) + '/3';
		assert(prefix + ' rendered index', reader.root.attrs['data-' + kind], String(index));
		assert(prefix + ' CSS value', reader.root.styles[control.css], control.values[index]);
		assert(prefix + ' visible step', reader.button(kind).step.textContent, step);
		assert(prefix + ' aria-label', reader.button(kind).attrs['aria-label'], control.label + ' ' + step);
		assert(prefix + ' title', reader.button(kind).attrs.title, control.label + ' ' + step);
	}

	check(1, 'default');
	[2, 0, 1].forEach(function (index) {
		reader.click(kind);
		check(index, 'after clicking to ' + index);
		assert(kind + ' saved index', JSON.parse(storage.getItem('khAuthorSuiteEreaderPrefs'))[kind], index);
		if (index === 0) {
			reader = loadComfortReader(storage);
			check(0, 'reloaded');
		}
	});
});

/**
 * Full init harness for header-offset transition tracking and resume padding.
 */
function loadEreaderShell(options) {
	options = options || {};
	const listeners = { window: {}, document: {}, root: {}, header: {}, resume: {} };
	const rafQueue = [];
	let rafId = 0;
	const cancelled = new Set();
	const classSet = new Set(options.headerHidden ? ['kh-header-hidden'] : []);
	const toolbarClasses = new Set();
	const rootClasses = new Set();
	const styles = {
		root: {},
		progress: {},
		toolbar: {}
	};
	let headerRect = Object.assign({ top: 0, bottom: 80, height: 80 }, options.headerRect || {});
	const resumeState = {
		hidden: options.resumeVisible ? false : true,
		classes: new Set(options.resumeVisible ? ['is-visible'] : []),
		offsetHeight: typeof options.resumeHeight === 'number' ? options.resumeHeight : 64,
		bottom: typeof options.resumeBottom === 'string' ? options.resumeBottom : '18px'
	};

	function makeClassList(set) {
		return {
			add(name) { set.add(name); },
			remove(name) { set.delete(name); },
			contains(name) { return set.has(name); },
			toggle(name, force) {
				if (force === true) {
					set.add(name);
					return true;
				}
				if (force === false) {
					set.delete(name);
					return false;
				}
				if (set.has(name)) {
					set.delete(name);
					return false;
				}
				set.add(name);
				return true;
			}
		};
	}

	const headerAttrs = {};
	const header = {
		classList: makeClassList(classSet),
		offsetHeight: 80,
		attrs: headerAttrs,
		getAttribute(name) {
			return Object.prototype.hasOwnProperty.call(headerAttrs, name) ? headerAttrs[name] : null;
		},
		setAttribute(name, value) {
			headerAttrs[name] = String(value);
		},
		getBoundingClientRect() {
			return Object.assign({}, headerRect);
		},
		addEventListener(type, fn) {
			if (!listeners.header[type]) {
				listeners.header[type] = [];
			}
			listeners.header[type].push(fn);
		},
		contains() { return false; },
		matches() { return false; }
	};

	const progress = {
		style: {
			setProperty(name, value) { styles.progress[name] = value; },
			getPropertyValue(name) { return styles.progress[name] || ''; }
		},
		setAttribute() {}
	};

	const toolbar = {
		classList: makeClassList(toolbarClasses),
		style: {
			setProperty(name, value) { styles.toolbar[name] = value; },
			getPropertyValue(name) { return styles.toolbar[name] || ''; }
		},
		addEventListener() {},
		contains() { return false; },
		matches() { return false; },
		querySelector() { return null; }
	};

	const resumeBtns = {
		go: {
			classList: {
				contains(name) { return name === 'kh-ereader-resume-go'; }
			},
			hasAttribute() { return false; },
			closest() { return this; }
		},
		reset: {
			classList: {
				contains(name) { return name === 'kh-ereader-resume-reset'; }
			},
			hasAttribute() { return false; },
			closest() { return this; }
		}
	};

	const resume = {
		get hidden() { return resumeState.hidden; },
		set hidden(value) { resumeState.hidden = !!value; },
		classList: makeClassList(resumeState.classes),
		get offsetHeight() { return resumeState.offsetHeight; },
		getBoundingClientRect() {
			return { height: resumeState.offsetHeight, width: 300, top: 0, bottom: resumeState.offsetHeight };
		},
		addEventListener(type, fn) {
			listeners.resume[type] = fn;
		}
	};

	const root = {
		attrs: { 'data-story-id': '42' },
		classList: makeClassList(rootClasses),
		style: {
			setProperty(name, value) { styles.root[name] = value; },
			getPropertyValue(name) { return styles.root[name] || ''; }
		},
		setAttribute(name, value) { this.attrs[name] = String(value); },
		getAttribute(name) {
			return Object.prototype.hasOwnProperty.call(this.attrs, name) ? this.attrs[name] : null;
		},
		querySelector(sel) {
			if (sel === '.kh-ereader-progress') return progress;
			if (sel === '.kh-ereader-progress-bar') return { style: { width: '' } };
			if (sel === '.kh-ereader-resume') return resume;
			if (sel === '.kh-ereader-toolbar') return toolbar;
			if (sel === '[data-kh-aa-panel]') return null;
			if (sel === '[data-kh-aa-toggle]') return null;
			if (sel === '.kh-ereader-toolbar-collapse') return null;
			if (sel === 'dialog[open]') return null;
			return null;
		},
		querySelectorAll() { return []; },
		contains(el) {
			return el === resumeBtns.go || el === resumeBtns.reset || el === toolbar || el === resume;
		},
		addEventListener(type, fn) { listeners.root[type] = fn; }
	};

	const bodyClass = new Set();
	const storageData = Object.assign({}, options.storage || {});
	if (options.savedPosition) {
		storageData['khAuthorSuiteEreaderPos:42'] = JSON.stringify(options.savedPosition);
	}

	const ctx = {
		window: {},
		document: {
			readyState: 'complete',
			querySelector(sel) {
				if (sel === '.kh-ereader') return root;
				if (sel === 'header#header.ct-header, .site-header') return header;
				return null;
			},
			querySelectorAll() { return []; },
			getElementById() { return null; },
			addEventListener(type, fn) { listeners.document[type] = fn; },
			body: {
				getAttribute() { return null; },
				classList: makeClassList(bodyClass)
			},
			documentElement: {
				classList: { contains() { return false; }, add() {}, remove() {} },
				setAttribute() {},
				scrollHeight: 4000
			},
			activeElement: null
		},
		localStorage: {
			getItem(key) {
				return Object.prototype.hasOwnProperty.call(storageData, key) ? storageData[key] : null;
			},
			setItem(key, value) { storageData[key] = String(value); }
		},
		Math,
		parseInt,
		Date,
		JSON,
		parseFloat
	};
	ctx.window = ctx;
	ctx.window.scrollY = 0;
	ctx.window.pageYOffset = 0;
	ctx.window.innerHeight = 800;
	ctx.window.scrollTo = function () {};
	ctx.window.addEventListener = function (type, fn) {
		if (!listeners.window[type]) listeners.window[type] = [];
		listeners.window[type].push(fn);
	};
	ctx.window.requestAnimationFrame = function (fn) {
		rafId += 1;
		rafQueue.push({ id: rafId, fn: fn });
		return rafId;
	};
	ctx.window.cancelAnimationFrame = function (id) {
		cancelled.add(id);
	};
	ctx.window.matchMedia = function () {
		return { matches: !!options.reduceMotion, addEventListener() {}, addListener() {} };
	};
	ctx.window.MutationObserver = undefined;
	ctx.window.getComputedStyle = function (el) {
		if (el === resume) {
			return {
				display: 'flex',
				visibility: 'visible',
				position: 'fixed',
				bottom: resumeState.bottom
			};
		}
		return {
			display: 'block',
			visibility: 'visible',
			position: 'sticky',
			bottom: '0px'
		};
	};
	ctx.window.khAuthorSuiteEreader = { resumeThreshold: 15, i18n: {} };
	ctx.window.khAuthorSuiteHeader = { selector: 'header#header.ct-header, .site-header', threshold: 80 };

	vm.runInNewContext(source, ctx);

	function flushRaf(max) {
		let steps = typeof max === 'number' ? max : 20;
		while (steps-- > 0 && rafQueue.length) {
			const next = rafQueue.shift();
			if (cancelled.has(next.id)) {
				continue;
			}
			next.fn();
		}
	}

	function fireHeader(type, propertyName) {
		const list = listeners.header[type] || [];
		list.forEach(function (fn) {
			fn({ propertyName: propertyName || 'transform' });
		});
	}

	return {
		styles,
		header,
		resume,
		root,
		toolbar,
		resumeBtns,
		listeners,
		setHeaderRect(rect) {
			headerRect = Object.assign({}, headerRect, rect);
		},
		setHeaderHidden(hidden) {
			if (hidden) classSet.add('kh-header-hidden');
			else classSet.delete('kh-header-hidden');
		},
		setResumeHeight(height) {
			resumeState.offsetHeight = height;
		},
		fireHeader,
		flushRaf,
		clickResume(kind) {
			const btn = kind === 'reset' ? resumeBtns.reset : resumeBtns.go;
			listeners.root.click({ target: btn });
		},
		resize() {
			(listeners.window.resize || []).forEach(function (fn) { fn(); });
		},
		belowHeader() {
			return styles.root['--kh-ereader-below-header'] || '';
		},
		resumePad() {
			return styles.root['--kh-ereader-resume-pad'] || '';
		},
		rafPending() {
			return rafQueue.filter(function (item) { return !cancelled.has(item.id); }).length;
		}
	};
}

/* Header offset re-syncs on transitionend while revealing (toolbar focus case). */
{
	const shell = loadEreaderShell({ headerRect: { top: -40, bottom: 40, height: 80 } });
	assert('reveal mid-transition initial offset', shell.belowHeader(), '40px');

	shell.fireHeader('transitionrun', 'transform');
	shell.setHeaderRect({ top: -20, bottom: 60, height: 80 });
	shell.flushRaf(1);
	assert('reveal tracks during transitionrun rAF', shell.belowHeader(), '60px');

	shell.setHeaderRect({ top: 0, bottom: 80, height: 80 });
	shell.fireHeader('transitionend', 'transform');
	assert('reveal re-syncs on transitionend', shell.belowHeader(), '80px');
	assert('reveal clears rAF after transitionend', shell.rafPending(), 0);
}

/* Header offset re-syncs on transitioncancel while hiding (blank-band case). */
{
	const shell = loadEreaderShell({
		headerHidden: true,
		headerRect: { top: -80, bottom: 0, height: 80 }
	});
	assert('hide settled uses class short-circuit', shell.belowHeader(), '0px');

	shell.fireHeader('transitionstart', 'transform');
	shell.setHeaderRect({ top: -30, bottom: 50, height: 80 });
	shell.flushRaf(1);
	assert('hide tracks live geometry during transition', shell.belowHeader(), '50px');

	shell.setHeaderRect({ top: -80, bottom: 0, height: 80 });
	shell.fireHeader('transitioncancel', 'transform');
	assert('hide re-syncs on transitioncancel', shell.belowHeader(), '0px');
	assert('hide clears rAF after transitioncancel', shell.rafPending(), 0);
}

/* Opacity transitions are ignored (no idle polling). */
{
	const shell = loadEreaderShell({ headerRect: { top: 0, bottom: 80, height: 80 } });
	shell.fireHeader('transitionrun', 'opacity');
	assert('opacity transition does not start rAF', shell.rafPending(), 0);
}

/* Resume prompt reserves bottom padding and clears on dismiss. */
{
	const shell = loadEreaderShell({
		resumeVisible: true,
		resumeHeight: 64,
		resumeBottom: '18px',
		savedPosition: { y: 400, pct: 40, t: Date.now() }
	});
	assert('resume pad while visible', shell.resumePad(), '82px');
	assert('resume pad class while visible', shell.root.classList.contains('kh-ereader-resume-pad'), true);

	shell.setResumeHeight(72);
	shell.resize();
	assert('resume pad updates on resize', shell.resumePad(), '90px');

	shell.clickResume('go');
	assert('resume dismissed after go', shell.resume.hidden, true);
	assert('resume pad cleared after go', shell.resumePad(), '0px');
	assert('resume pad class cleared after go', shell.root.classList.contains('kh-ereader-resume-pad'), false);
}

{
	const shell = loadEreaderShell({
		resumeVisible: true,
		resumeHeight: 55,
		resumeBottom: '18px',
		savedPosition: { y: 400, pct: 40, t: Date.now() }
	});
	assert('resume pad before reset', shell.resumePad(), '73px');
	shell.clickResume('reset');
	assert('resume pad cleared after reset', shell.resumePad(), '0px');
}

console.log('ereader-toolbar tests passed');
