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
	 * Plugin activation: seed options, register the CPT, flush rewrites.
	 */
	public static function activate(): void {
		$settings = KH_Author_Suite_Settings::instance();
		$settings->maybe_seed();

		if ( $settings->enabled( 'enable_short_stories' ) ) {
			KH_Author_Suite_Short_Stories::register_post_type();
		}

		flush_rewrite_rules();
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

		$settings = KH_Author_Suite_Settings::instance();
		$settings->hooks();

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
