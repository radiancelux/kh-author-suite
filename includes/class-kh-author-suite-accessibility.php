<?php
/**
 * WCAG 2.1 AA accessibility enhancements.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Focus, contrast, reduced motion, ARIA, and heading helpers.
 */
class KH_Author_Suite_Accessibility {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Get the singleton.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Whether the accessibility module is enabled.
	 */
	public static function enabled(): bool {
		return KH_Author_Suite_Settings::instance()->enabled( 'enable_accessibility' );
	}

	/**
	 * Whether the active theme already prints a page-title heading.
	 */
	public static function theme_renders_page_title(): bool {
		if ( ! self::enabled() ) {
			return false;
		}

		$template = get_template();
		$is_blocksy = ( 'blocksy' === $template ) || str_starts_with( $template, 'blocksy' );

		/**
		 * Filter whether the theme already outputs the page title as an h1.
		 *
		 * @param bool $renders True when the theme prints the page title.
		 */
		return (bool) apply_filters( 'kh_author_suite_theme_renders_page_title', $is_blocksy );
	}

	/**
	 * Heading tag for plugin templates.
	 */
	public static function story_heading_tag(): string {
		return self::theme_renders_page_title() ? 'p' : 'h1';
	}

	/**
	 * Hook front-end enhancements.
	 */
	public function hooks(): void {
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ), 999 );
	}

	/**
	 * Mark pages that should receive accessibility styles.
	 *
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public function body_class( array $classes ): array {
		$classes[] = 'kh-a11y';
		if ( KH_Author_Suite_Settings::instance()->enabled( 'show_review_count' ) ) {
			$classes[] = 'kh-show-review-count';
		}
		return $classes;
	}

	/**
	 * Enqueue accessibility CSS and JS.
	 */
	public function enqueue(): void {
		$deps = array();
		if ( wp_style_is( 'kh-author-suite-dark-blocksy', 'registered' ) || wp_style_is( 'kh-author-suite-dark-blocksy', 'enqueued' ) ) {
			$deps[] = 'kh-author-suite-dark-blocksy';
		}

		wp_enqueue_style(
			'kh-author-suite-accessibility',
			KH_AUTHOR_SUITE_URL . 'assets/css/accessibility.css',
			$deps,
			KH_Author_Suite_Helpers::asset_version( 'assets/css/accessibility.css' )
		);

		wp_enqueue_script(
			'kh-author-suite-accessibility',
			KH_AUTHOR_SUITE_URL . 'assets/js/accessibility.js',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/js/accessibility.js' ),
			true
		);
	}
}
