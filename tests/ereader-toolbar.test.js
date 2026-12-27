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
context.window.requestAnimationFrame = function (fn) { fn(); };
context.window.matchMedia = function () { return { matches: false }; };
context.window.MutationObserver = undefined;
context.window.khAuthorSuiteEreader = { resumeThreshold: 15, i18n: {} };

vm.runInNewContext(source, context);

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

console.log('ereader-toolbar tests passed');
