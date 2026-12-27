# Changelog

## 1.1.6 - 2026-12-27

- Re-sync the e-reader header offset during and after site-header CSS hide/reveal transitions so the progress bar and toolbar stay flush (no overlap or blank band while a toolbar control has focus) (#19).
- Reserve bottom padding while the fixed “Continue where you left off” resume prompt is visible so it never covers the last lines of the story; clear it when the prompt is dismissed (#19).

## 1.1.5 - 2026-12-27

- Move keyboard focus into the mobile “Aa” display panel when opened, and place the panel after the “Aa” toggle in DOM order (CSS `order` keeps the desktop toolbar layout unchanged).
- Show active Spacing / Width step indicators (`2/3`) with localized `aria-label` / `title` values on load and on every click (#16).

## 1.1.4 - 2026-12-27

- Tuck the e-reader progress bar under the visible site header (matching toolbar `--kh-ereader-below-header` offset) and keep its stacking below the header (#14 / #13).
- Exit Focus mode with `Escape`, closing the mobile “Aa” display panel first when open.
- Keep the toolbar collapse control’s `aria-label` / `title` in sync instead of replacing button text with a chevron glyph.
- Compact the mobile e-reader toolbar behind an accessible “Aa” display settings panel.

## 1.1.3 - 2026-12-27

- Auto-hide the short-story e-reader toolbar on scroll down and reveal it on scroll up, matching the main site header (#11 / #10).
- Keep the reading progress bar visible while the toolbar hides; sit cleanly below sticky headers and avoid blank gaps when static headers have scrolled away.
- Preserve Focus mode, manual toolbar collapse, open drawers/dialogs, keyboard focus, and reduced-motion preferences.

## 1.1.2

- Count draft, pending, future, and private child chapters in the wp-admin All Short Stories Reading time column when the current user can edit the parent, so unpublished serialized stories show `X ch · Y min` instead of the parent intro estimate.
- Keep public frontend chapter queries publish-only (except authorized previews).

## 1.1.1

- Collapse child chapters by default on the All Short Stories admin list, with an accessible expand/collapse toggle, search/filter auto-expand, Quick Edit expansion, and bulk-action-safe collapsed checkboxes.
- Show combined chapter count and reading time on parent stories in the admin Reading time column (e.g., `3 ch · 12 min`); standalone stories keep their own estimate.
- Underline Blocksy footer menu links (`#footer-menu .ct-menu-link`) alongside copyright links, and give review-card “See more” checkboxes a valid accessible name for axe-core.

## 1.1.0

- Fix WCAG 2.1 AA contrast regressions by loading dark Blocksy and accessibility styles after Blocksy Customizer inline palette CSS, with stronger header menu and comment-form overrides.
- Restore heading-size parity, scoped footer link underlines, balanced dark form borders, and expanded reduced-motion coverage.
- Add hierarchical serialized short stories: parent table of contents, nested chapter URLs, archive top-level cards with chapter totals, and sibling-scoped Previous/Next Chapter navigation with draft preview support.
- Extend Playground seed data and add Playwright + axe-core tests for contrast, serialization, and chapter navigation.

## 1.0.0

- WordPress Playground + Blocksy local sandbox (`npm run wp:start`) with seeded demo content for every plugin module.
- Playwright + axe-core E2E suite (`npm run test:e2e`) on desktop and mobile viewports, with CI workflow artifacts for screenshots and reports.
- Auto-hide the sticky header on scroll down and reveal it on scroll up, with reduced-motion, keyboard-focus, and mobile-drawer safeguards.
- Uncropped single-post featured-image hero with the title at the bottom left and a centered meta row below the image.
- Books & Series column alignment that keeps covers and titles level and pins action buttons to the bottom of each column.
- Settings toggles for each of those enhancements, all on by default.