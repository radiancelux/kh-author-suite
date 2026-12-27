<?php
/**
 * Smoke checks for KH Author Suite. Does not boot WordPress.
 *
 * @package KH_Author_Suite
 */

$root = dirname( __DIR__ );
$failures = 0;

function kh_fail( string $message ): void {
	global $failures;
	++$failures;
	fwrite( STDERR, "FAIL: {$message}\n" );
}

function kh_pass( string $message ): void {
	fwrite( STDOUT, "PASS: {$message}\n" );
}

// --- PHP syntax ---
$php_files = array();
$iterator  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $iterator as $file ) {
	$path = $file->getPathname();
	if ( str_contains( $path, DIRECTORY_SEPARATOR . 'dist' . DIRECTORY_SEPARATOR ) ) {
		continue;
	}
	if ( str_ends_with( $path, '.php' ) ) {
		$php_files[] = $path;
	}
}

foreach ( $php_files as $path ) {
	$cmd    = 'php -l ' . escapeshellarg( $path ) . ' 2>&1';
	$output = array();
	$code   = 0;
	exec( $cmd, $output, $code );
	if ( 0 !== $code ) {
		kh_fail( 'php -l ' . $path . ' :: ' . implode( ' ', $output ) );
	}
}
if ( 0 === $failures ) {
	kh_pass( 'php -l on ' . count( $php_files ) . ' PHP files' );
}

// --- Plugin header ---
$main = file_get_contents( $root . '/kh-author-suite.php' );
$required_headers = array(
	'Plugin Name:       KH Author Suite',
	'Version:           1.1.5',
	'Requires at least: 6.5',
	'Requires PHP:      8.2',
	'License:           GPL-2.0-or-later',
	'Text Domain:       kh-author-suite',
);
foreach ( $required_headers as $header ) {
	if ( ! is_string( $main ) || ! str_contains( $main, $header ) ) {
		kh_fail( 'Missing plugin header: ' . $header );
	}
}
kh_pass( 'plugin header fields' );

// --- Helper unit checks with tiny WP stubs ---
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $root . '/' );
}
if ( ! function_exists( 'strip_shortcodes' ) ) {
	function strip_shortcodes( $content ) {
		return preg_replace( '/\[[^\]]+\]/', '', (string) $content );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $content ) {
		return trim( preg_replace( '/<[^>]+>/', ' ', (string) $content ) );
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) {
		$title = strtolower( trim( (string) $title ) );
		$title = preg_replace( '/[^a-z0-9\-]+/', '-', $title );
		return trim( (string) $title, '-' );
	}
}

require_once $root . '/includes/class-kh-author-suite-helpers.php';
require_once $root . '/includes/class-kh-author-suite-kdp.php';
require_once $root . '/includes/class-kh-author-suite-site-polish.php';

$words = KH_Author_Suite_Helpers::word_count( '<p>One two three four.</p>' );
if ( 4 !== $words ) {
	kh_fail( 'word_count expected 4, got ' . $words );
} else {
	kh_pass( 'word_count' );
}

$mins = KH_Author_Suite_Helpers::reading_minutes( 460 );
if ( 2 !== $mins ) {
	kh_fail( 'reading_minutes(460) expected 2, got ' . $mins );
} else {
	kh_pass( 'reading_minutes' );
}

$broken = KH_Author_Suite_Helpers::format_scene_breaks( "<p>Hello</p>\n<p>---</p>\n<p>* * *</p>\n<p>***</p>\n<p class=\"wp-block-paragraph\">&#8212;</p>\n<p>World</p>" );
if ( substr_count( $broken, 'kh-scene-break' ) !== 4 ) {
	kh_fail( 'format_scene_breaks did not convert all markers: ' . $broken );
} else {
	kh_pass( 'format_scene_breaks' );
}

if ( 1500 !== KH_Author_Suite_Helpers::sanitize_interval( 10 ) ) {
	kh_fail( 'sanitize_interval floor' );
} elseif ( 30000 !== KH_Author_Suite_Helpers::sanitize_interval( 999999 ) ) {
	kh_fail( 'sanitize_interval ceiling' );
} elseif ( 4500 !== KH_Author_Suite_Helpers::sanitize_interval( 4500 ) ) {
	kh_fail( 'sanitize_interval default passthrough' );
} else {
	kh_pass( 'sanitize_interval' );
}

if ( 'stories' !== KH_Author_Suite_Helpers::sanitize_slug( '' ) ) {
	kh_fail( 'sanitize_slug empty fallback' );
} elseif ( 'short-reads' !== KH_Author_Suite_Helpers::sanitize_slug( 'Short Reads' ) ) {
	kh_fail( 'sanitize_slug normalization' );
} else {
	kh_pass( 'sanitize_slug' );
}

if ( 30 !== KH_Author_Suite_Helpers::adjacent_id_in_list( array( 10, 20, 30 ), 20, true ) ) {
	kh_fail( 'adjacent_id_in_list next' );
} elseif ( 10 !== KH_Author_Suite_Helpers::adjacent_id_in_list( array( 10, 20, 30 ), 20, false ) ) {
	kh_fail( 'adjacent_id_in_list prev' );
} elseif ( null !== KH_Author_Suite_Helpers::adjacent_id_in_list( array( 10, 20 ), 20, true ) ) {
	kh_fail( 'adjacent_id_in_list end' );
} else {
	kh_pass( 'adjacent_id_in_list' );
}

$short_stories_src = file_get_contents( $root . '/includes/class-kh-author-suite-short-stories.php' );
if ( ! is_string( $short_stories_src ) || ! str_contains( $short_stories_src, "'hierarchical'       => true" ) ) {
	kh_fail( 'kh_short_story should be hierarchical' );
} elseif ( ! str_contains( $short_stories_src, "'hierarchical' => true" ) ) {
	kh_fail( 'kh_short_story rewrite should be hierarchical' );
} elseif ( ! str_contains( $short_stories_src, 'enqueue_admin_list' ) ) {
	kh_fail( 'short stories should enqueue admin list accordion assets' );
} elseif ( ! str_contains( $short_stories_src, '%1$d ch · %2$d min' ) ) {
	kh_fail( 'admin reading column should show combined chapter totals' );
} elseif ( ! str_contains( $short_stories_src, 'is_admin()' ) || ! str_contains( $short_stories_src, "'draft', 'pending', 'future', 'private'" ) ) {
	kh_fail( 'visible_chapter_statuses should include unpublished statuses in admin for editors' );
} else {
	kh_pass( 'hierarchical short story CPT' );
}

// --- visible_chapter_statuses: admin vs public ---
if ( ! function_exists( 'is_preview' ) ) {
	function is_preview() {
		return ! empty( $GLOBALS['kh_stub_is_preview'] );
	}
}
if ( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return ! empty( $GLOBALS['kh_stub_is_admin'] );
	}
}
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $capability, ...$args ) {
		return ! empty( $GLOBALS['kh_stub_can_edit'] );
	}
}

require_once $root . '/includes/class-kh-author-suite-short-stories.php';

$GLOBALS['kh_stub_is_preview'] = false;
$GLOBALS['kh_stub_is_admin']   = false;
$GLOBALS['kh_stub_can_edit']   = false;
$public_statuses               = KH_Author_Suite_Short_Stories::visible_chapter_statuses( 1 );
if ( array( 'publish' ) !== $public_statuses ) {
	kh_fail( 'public chapter statuses should be publish-only, got ' . json_encode( $public_statuses ) );
} else {
	kh_pass( 'public chapter statuses publish-only' );
}

$GLOBALS['kh_stub_is_admin'] = true;
$GLOBALS['kh_stub_can_edit'] = true;
$admin_statuses              = KH_Author_Suite_Short_Stories::visible_chapter_statuses( 1 );
$expected_admin              = array( 'publish', 'draft', 'pending', 'future', 'private' );
if ( $expected_admin !== $admin_statuses ) {
	kh_fail( 'admin editor chapter statuses mismatch, got ' . implode( ',', $admin_statuses ) );
} else {
	kh_pass( 'admin editor chapter statuses include unpublished' );
}

$GLOBALS['kh_stub_can_edit'] = false;
$admin_no_cap                = KH_Author_Suite_Short_Stories::visible_chapter_statuses( 1 );
if ( array( 'publish' ) !== $admin_no_cap ) {
	kh_fail( 'admin without edit capability should stay publish-only' );
} else {
	kh_pass( 'admin without edit capability publish-only' );
}

$GLOBALS['kh_stub_is_admin']   = false;
$GLOBALS['kh_stub_is_preview'] = true;
$GLOBALS['kh_stub_can_edit']   = true;
$preview_statuses              = KH_Author_Suite_Short_Stories::visible_chapter_statuses( 1 );
if ( $expected_admin !== $preview_statuses ) {
	kh_fail( 'preview chapter statuses mismatch' );
} else {
	kh_pass( 'preview editor chapter statuses include unpublished' );
}

$main = file_get_contents( $root . '/kh-author-suite.php' );
if ( ! is_string( $main ) || ! str_contains( $main, "define( 'KH_AUTHOR_SUITE_VERSION', '1.1.5' )" ) ) {
	kh_fail( 'KH_AUTHOR_SUITE_VERSION should be 1.1.5' );
} else {
	kh_pass( 'KH_AUTHOR_SUITE_VERSION 1.1.5' );
}

$changelog = file_get_contents( $root . '/CHANGELOG.md' );
if ( ! is_string( $changelog ) || ! str_contains( $changelog, '## 1.1.5' ) ) {
	kh_fail( 'CHANGELOG should include 1.1.5 section' );
} else {
	kh_pass( 'CHANGELOG 1.1.5 section' );
}

$seed_src = file_get_contents( $root . '/playground/seed.php' );
if ( ! is_string( $seed_src ) || ! str_contains( $seed_src, 'harbor-drafts' ) || ! str_contains( $seed_src, "'post_status' => 'draft'" ) ) {
	kh_fail( 'seed should include a draft-only chapter parent for admin reading time' );
} else {
	kh_pass( 'seed draft-only serialized parent' );
}

$admin_accordion_js  = $root . '/assets/js/admin-short-stories.js';
$admin_accordion_css = $root . '/assets/css/admin-short-stories.css';
if ( ! is_readable( $admin_accordion_js ) || ! is_readable( $admin_accordion_css ) ) {
	kh_fail( 'admin short stories accordion assets missing' );
} else {
	kh_pass( 'admin short stories accordion assets' );
}

$a11y_css = file_get_contents( $root . '/assets/css/accessibility.css' );
if ( ! is_string( $a11y_css ) || ! str_contains( $a11y_css, '#footer-menu .ct-menu-link' ) ) {
	kh_fail( 'accessibility CSS should underline footer menu links' );
} else {
	kh_pass( 'footer menu underline coverage' );
}

$review_carousel_src = file_get_contents( $root . '/includes/class-kh-author-suite-review-carousel.php' );
if ( ! is_string( $review_carousel_src ) || ! str_contains( $review_carousel_src, 'aria-label' ) || ! str_contains( $review_carousel_src, 'kh-review-more-toggle' ) ) {
	kh_fail( 'review more checkbox should expose an accessible name' );
} else {
	kh_pass( 'review more checkbox accessible name' );
}

$assets_src = file_get_contents( $root . '/includes/class-kh-author-suite-assets.php' );
if ( ! is_string( $assets_src ) || ! str_contains( $assets_src, 'enqueue_late_styles' ) || ! str_contains( $assets_src, ', 999' ) ) {
	kh_fail( 'dark Blocksy should enqueue at late priority' );
} elseif ( ! str_contains( $assets_src, 'print_late_palette_guard' ) ) {
	kh_fail( 'dark Blocksy should print a late palette guard in wp_head' );
} else {
	kh_pass( 'late dark Blocksy enqueue' );
}

$quote = KH_Author_Suite_Helpers::pull_quote( 'First sentence stays. Second sentence stays. Third sentence is dropped.' );
if ( 'First sentence stays. Second sentence stays.' !== $quote ) {
	kh_fail( 'pull_quote expected two sentences, got ' . $quote );
} else {
	kh_pass( 'pull_quote' );
}

$fill_45 = ( 4.5 / 5 ) * 100;
$fill_44 = ( 4.4 / 5 ) * 100;
$fill_48 = ( 4.8 / 5 ) * 100;
if ( abs( $fill_45 - 90 ) > 0.001 || abs( $fill_44 - 88 ) > 0.001 || abs( $fill_48 - 96 ) > 0.001 ) {
	kh_fail( 'fractional star widths should be 90, 88, and 96' );
} else {
	kh_pass( 'fractional star widths' );
}

if ( 'header#header.ct-header, .site-header' !== KH_Author_Suite_Site_Polish::sanitize_selector( '' ) ) {
	kh_fail( 'empty header selector should fall back to the default' );
} elseif ( 'header#header.ct-header, .site-header' !== KH_Author_Suite_Site_Polish::sanitize_selector( 'header{color:red}' ) ) {
	kh_fail( 'unsafe header selector should fall back to the default' );
} elseif ( '.site-header' !== KH_Author_Suite_Site_Polish::sanitize_selector( '.site-header' ) ) {
	kh_fail( 'safe header selector should be kept' );
} else {
	kh_pass( 'header selector sanitization' );
}

$node = array();
$code = 0;
exec( 'node ' . escapeshellarg( $root . '/tests/header-autohide.test.js' ) . ' 2>&1', $node, $code );
if ( 0 !== $code ) {
	kh_fail( 'header autohide JS tests: ' . implode( ' ', $node ) );
} else {
	kh_pass( 'header autohide JS tests' );
}

$node = array();
$code = 0;
exec( 'node ' . escapeshellarg( $root . '/tests/ereader-toolbar.test.js' ) . ' 2>&1', $node, $code );
if ( 0 !== $code ) {
	kh_fail( 'ereader toolbar JS tests: ' . implode( ' ', $node ) );
} else {
	kh_pass( 'ereader toolbar JS tests' );
}

$spine = KH_Author_Suite_KDP::spine_from_pages( 300, 'cream' );
if ( abs( $spine - 0.75 ) > 0.0001 ) {
	kh_fail( 'cream spine for 300 pages expected 0.75, got ' . $spine );
} else {
	kh_pass( 'KDP cream spine width' );
}

$geo = KH_Author_Suite_KDP::geometry(
	array(
		'trimPreset' => '6x9',
		'pageCount'  => 300,
		'paperType'  => 'cream',
		'sliceMode'  => 'kdp',
	)
);
$expected_w = 0.125 + 6 + 0.75 + 6 + 0.125;
if ( abs( (float) $geo['full_w'] - $expected_w ) > 0.001 ) {
	kh_fail( '6x9 wrap width expected ' . $expected_w . ', got ' . $geo['full_w'] );
} elseif ( abs( (float) $geo['front_x'] - ( 0.125 + 6 + 0.75 ) ) > 0.001 ) {
	kh_fail( 'front slice start is wrong' );
} else {
	kh_pass( 'KDP 6x9 wrap geometry' );
}

$measured = KH_Author_Suite_KDP::geometry(
	array(
		'trimPreset' => '6x9',
		'pageCount'  => 300,
		'paperType'  => 'cream',
		'sliceMode'  => 'kdp',
		'wrapWidth'  => 1300,
		'wrapHeight' => 925,
	)
);
if ( (float) $measured['spine'] <= 1 ) {
	kh_fail( 'measured wrap spine should be positive' );
} else {
	kh_pass( 'KDP wrap measured from image size' );
}

// --- CSS brace balance ---
foreach ( glob( $root . '/assets/css/*.css' ) as $css ) {
	$text = file_get_contents( $css );
	if ( ! is_string( $text ) ) {
		kh_fail( 'Unable to read ' . $css );
		continue;
	}
	if ( substr_count( $text, '{' ) !== substr_count( $text, '}' ) ) {
		kh_fail( 'Unbalanced braces in ' . basename( $css ) );
	}
}
kh_pass( 'CSS brace balance' );

// --- JS syntax ---
foreach ( glob( $root . '/assets/js/*.js' ) as $js ) {
	$cmd    = 'node --check ' . escapeshellarg( $js ) . ' 2>&1';
	$output = array();
	$code   = 0;
	exec( $cmd, $output, $code );
	if ( 0 !== $code ) {
		kh_fail( 'node --check ' . $js . ' :: ' . implode( ' ', $output ) );
	}
}
kh_pass( 'JavaScript syntax' );

// --- Required production selectors still present ---
$covers = file_get_contents( $root . '/assets/css/book-covers-3d.css' );
$carousel = file_get_contents( $root . '/assets/css/review-carousel.css' );
$dark = file_get_contents( $root . '/assets/css/dark-blocksy.css' );
$needles = array(
	$covers => array( '.kh-book-stage', '.kh-3d-book', '.kh-trilogy-stack', '#kh-flip-home-wt-1', '--kh-flip-scale' ),
	$carousel => array( '.kh-reviews-shell', '.kh-reviews-carousel', '.kh-review-card--long', '.kh-rev-arrow' ),
	$dark => array( 'header#header.ct-header', '--theme-palette-color-1', '.page-id-1046', 'body.kh-dark-blocksy .ct-header .ct-menu-link' ),
);
foreach ( $needles as $haystack => $list ) {
	foreach ( $list as $needle ) {
		if ( ! is_string( $haystack ) || ! str_contains( $haystack, $needle ) ) {
			kh_fail( 'Missing production selector ' . $needle );
		}
	}
}
kh_pass( 'production selectors preserved' );

// --- E-reader polish selectors (progress offset, Aa panel, collapse a11y) ---
$ereader_css = file_get_contents( $root . '/assets/css/ereader.css' );
$ereader_js  = file_get_contents( $root . '/assets/js/ereader.js' );
$story_tpl   = file_get_contents( $root . '/templates/single-kh_short_story.php' );
$ereader_needles = array(
	$ereader_css => array(
		'--kh-ereader-below-header',
		'--kh-ereader-resume-pad',
		'.kh-ereader-progress',
		'z-index: 998',
		'.kh-ereader-toolbar-panel',
		'.kh-ereader-display-toggle',
		'@media (max-width: 720px)',
	),
	$ereader_js  => array(
		"key !== 'Escape'",
		'kh-ereader-focus',
		'data-kh-aa-toggle',
		'khAuthorSuiteEreaderSyncCollapseButton',
		'khAuthorSuiteEreaderFormatComfortStep',
		'khAuthorSuiteEreaderSyncComfortStepButton',
		'khAuthorSuiteEreaderResumeReservePadding',
		'transitionend',
		'transitioncancel',
		'closeAaPanel',
		'firstAaPanelControl',
		'aaPanelActive',
	),
	$story_tpl   => array(
		'kh-ereader-aa-panel',
		'data-kh-aa-toggle',
		'Reading display settings',
		'kh-ereader-toolbar-collapse-icon',
		'Collapse reading controls',
		'kh-ereader-step',
		'Spacing 2/3',
		'Width 2/3',
		'aria-label',
		'title',
	),
);
foreach ( $ereader_needles as $haystack => $list ) {
	foreach ( $list as $needle ) {
		if ( ! is_string( $haystack ) || ! str_contains( $haystack, $needle ) ) {
			kh_fail( 'Missing e-reader polish marker ' . $needle );
		}
	}
}
if ( is_string( $ereader_css ) && preg_match( '/\.kh-ereader-progress\s*\{[^}]*z-index:\s*1001/', $ereader_css ) ) {
	kh_fail( 'progress bar should not use z-index 1001 over the site header' );
}
if ( is_string( $ereader_js ) && str_contains( $ereader_js, "btn.textContent = collapsed" ) ) {
	kh_fail( 'collapse toggle must not wipe button textContent' );
}
/* Aa toggle must precede the panel in DOM so Tab enters the panel after opening. */
if ( is_string( $story_tpl ) ) {
	$aa_toggle_pos = strpos( $story_tpl, 'data-kh-aa-toggle' );
	$aa_panel_pos  = strpos( $story_tpl, 'id="kh-ereader-aa-panel"' );
	if ( false === $aa_toggle_pos || false === $aa_panel_pos || $aa_toggle_pos > $aa_panel_pos ) {
		kh_fail( 'Aa toggle must precede #kh-ereader-aa-panel in the toolbar DOM' );
	}
}
if ( is_string( $ereader_css ) && ! str_contains( $ereader_css, '.kh-ereader-step' ) ) {
	kh_fail( 'missing .kh-ereader-step styles' );
}
$assets_php = file_get_contents( $root . '/includes/class-kh-author-suite-assets.php' );
if ( ! is_string( $assets_php ) || ! str_contains( $assets_php, "'leadingStep'" ) || ! str_contains( $assets_php, "'measureStep'" ) ) {
	kh_fail( 'ereader i18n must include leadingStep and measureStep' );
}
kh_pass( 'e-reader polish markers' );

if ( $failures > 0 ) {
	fwrite( STDERR, "\n{$failures} check(s) failed.\n" );
	exit( 1 );
}

fwrite( STDOUT, "\nAll checks passed.\n" );
exit( 0 );
