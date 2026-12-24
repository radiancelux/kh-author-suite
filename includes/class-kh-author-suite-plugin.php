<?php
/**
 * Main plugin orchestrator.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots modules according to saved settings.
 */
class KH_Author_Suite_Plugin {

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
	 * Flush rewrites after a plugin version bump (e.g. hierarchical short-story URLs).
	 */
	public static function maybe_upgrade(): void {
		$stored = (string) get_option( 'kh_author_suite_version', '0' );
		if ( version_compare( $stored, KH_AUTHOR_SUITE_VERSION, '>=' ) ) {
			return;
		}

		if ( KH_Author_Suite_Settings::instance()->enabled( 'enable_short_stories' ) ) {
			KH_Author_Suite_Short_Stories::register_post_type();
		}

		flush_rewrite_rules( false );
		update_option( 'kh_author_suite_version', KH_AUTHOR_SUITE_VERSION );
	}

	/**
	 * Playground-only: mimic Blocksy Customizer inline palette overrides for contrast E2E.
	 */
	public static function playground_blocksy_palette_override(): void {
		echo '<style id="kh-e2e-blocksy-inline-palette">:root{--theme-text-color:#3A4F66;--theme-link-initial-color:#3A4F66;}[data-header*="type-1"] .ct-header [data-id="menu"] > ul > li > a{--theme-link-initial-color:#3A4F66;color:#3A4F66 !important;}.comment-respond,#commentform,#commentform p,#commentform label{color:#3A4F66 !important;}</style>';
	}

	/**
	 * Plugin activation: seed options, register the CPT, flush rewrites.
	 */
	public static function activate(): void {
		$settings = KH_Author_Suite_Settings::instance();
		$settings->maybe_seed();

		if ( $settings->enabled( 'enable_short_stories' ) ) {
			KH_Author_Suite_Short_Stories::register_post_type();
		}

		flush_rewrite_rules();
		update_option( 'kh_author_suite_version', KH_AUTHOR_SUITE_VERSION );
	}

	/**
	 * Plugin deactivation: flush rewrites so the CPT archive disappears cleanly.
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Load translations and hook enabled modules.
	 */
	public function boot(): void {
		load_plugin_textdomain( 'kh-author-suite', false, dirname( KH_AUTHOR_SUITE_BASENAME ) . '/languages' );

		add_action( 'init', array( __CLASS__, 'maybe_upgrade' ), 4 );

		$settings = KH_Author_Suite_Settings::instance();
		$settings->hooks();

		if ( get_option( 'kh_playground_simulate_blocksy_palette_bug' ) ) {
			add_action( 'wp_head', array( __CLASS__, 'playground_blocksy_palette_override' ), 100 );
		}

		KH_Author_Suite_Assets::instance()->hooks();

		if ( $settings->enabled( 'enable_accessibility' ) ) {
			KH_Author_Suite_Accessibility::instance()->hooks();
		}

		if ( $settings->enabled( 'enable_book_covers' ) ) {
			KH_Author_Suite_Book_Covers::instance()->hooks();
			KH_Author_Suite_Book_Block::instance()->hooks();
		}

		if ( $settings->enabled( 'enable_review_carousel' ) ) {
			KH_Author_Suite_Review_Carousel::instance()->hooks();
			KH_Author_Suite_Review_Block::instance()->hooks();
		}

		KH_Author_Suite_Trailer::instance()->hooks();
		KH_Author_Suite_Site_Polish::instance()->hooks();

		if ( $settings->enabled( 'enable_short_stories' ) ) {
			KH_Author_Suite_Short_Stories::instance()->hooks();
			KH_Author_Suite_Ereader::instance()->hooks();
		}
	}
}
