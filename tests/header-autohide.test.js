/**
 * Unit checks for the header auto-hide decision helper.
 */
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const source = fs.readFileSync(path.join(__dirname, '..', 'assets/js/header-autohide.js'), 'utf8');
const header = {
	classList: { add() {}, remove() {}, contains() { return false; } },
	addEventListener() {},
	contains() { return false; },
	matches() { return false; }
};
const context = {
	window: {},
	document: {
		querySelector() { return header; },
		getElementById() { return null; },
		body: { getAttribute() { return null; }, classList: { contains() { return false; } } },
		documentElement: { classList: { contains() { return false; } } },
		activeElement: null
	},
	Math,
	parseInt
};
context.window = context;
context.window.scrollY = 0;
context.window.pageYOffset = 0;
context.window.addEventListener = function () {};
context.window.requestAnimationFrame = function (fn) { fn(); };
context.window.matchMedia = function () { return { matches: false }; };
context.window.MutationObserver = undefined;

vm.runInNewContext(source, context);

const decide = context.window.khAuthorSuiteHeaderDecide;
if (typeof decide !== 'function') {
	throw new Error('decide helper was not exported');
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
assert('drawer keeps header visible', decide(240, 180, Object.assign({}, base, { drawerOpen: true })), 'show');
assert('keyboard focus keeps header visible', decide(240, 180, Object.assign({}, base, { focusLocked: true })), 'show');
assert('reduced motion keeps header visible', decide(240, 180, Object.assign({}, base, { reduceMotion: true })), 'show');

console.log('header-autohide tests passed');
