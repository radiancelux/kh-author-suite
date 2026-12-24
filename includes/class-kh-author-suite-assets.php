<?php
/**
 * Front-end asset loading.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues module styles and scripts with filemtime versioning.
 */
class KH_Author_Suite_Assets {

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
	 * Hook front-end enqueue.
	 */
	public function hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueue enabled module assets.
	 *
	 * Dark Blocksy, book covers, and the review carousel stay global so existing
	 * kimberlyhumphreys.com markup keeps working after the inline pattern is removed.
	 * E-reader assets load only on short story views.
	 */
	public function enqueue(): void {
		$settings = KH_Author_Suite_Settings::instance();

		if ( $settings->enabled( 'enable_dark_blocksy' ) ) {
			wp_enqueue_style(
				'kh-author-suite-dark-blocksy',
				KH_AUTHOR_SUITE_URL . 'assets/css/dark-blocksy.css',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/css/dark-blocksy.css' )
			);
		}

		if ( $settings->enabled( 'enable_book_covers' ) ) {
			wp_enqueue_style(
				'kh-author-suite-book-covers',
				KH_AUTHOR_SUITE_URL . 'assets/css/book-covers-3d.css',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/css/book-covers-3d.css' )
			);
			wp_enqueue_style(
				'kh-author-suite-book-3d',
				KH_AUTHOR_SUITE_URL . 'assets/css/book-3d-block.css',
				array( 'kh-author-suite-book-covers' ),
				KH_Author_Suite_Helpers::asset_version( 'assets/css/book-3d-block.css' )
			);
		}

		if ( $settings->enabled( 'enable_review_carousel' ) ) {
			wp_enqueue_style(
				'kh-author-suite-review-carousel',
				KH_AUTHOR_SUITE_URL . 'assets/css/review-carousel.css',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/css/review-carousel.css' )
			);

			wp_enqueue_script(
				'kh-author-suite-review-carousel',
				KH_AUTHOR_SUITE_URL . 'assets/js/review-carousel.js',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/js/review-carousel.js' ),
				true
			);

			wp_localize_script(
				'kh-author-suite-review-carousel',
				'khAuthorSuiteCarousel',
				array(
					'interval' => (int) $settings->get( 'carousel_interval' ),
				)
			);
		}

		if ( $settings->enabled( 'enable_short_stories' ) && ( is_singular( 'kh_short_story' ) || is_post_type_archive( 'kh_short_story' ) ) ) {
			wp_enqueue_style(
				'kh-author-suite-ereader',
				KH_AUTHOR_SUITE_URL . 'assets/css/ereader.css',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/css/ereader.css' )
			);
		}

		if ( $settings->enabled( 'enable_short_stories' ) && is_singular( 'kh_short_story' ) ) {
			wp_enqueue_script(
				'kh-author-suite-ereader',
				KH_AUTHOR_SUITE_URL . 'assets/js/ereader.js',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/js/ereader.js' ),
				false
			);

			$post_id = get_queried_object_id();
			wp_localize_script(
				'kh-author-suite-ereader',
				'khAuthorSuiteEreader',
				array(
					'storyId'          => $post_id,
					'resumeThreshold'  => 15,
					'i18n'             => array(
						'resume'     => __( 'Continue where you left off', 'kh-author-suite' ),
						'resumeBtn'  => __( 'Resume', 'kh-author-suite' ),
						'startOver'  => __( 'Start over', 'kh-author-suite' ),
						'focusOn'    => __( 'Focus mode', 'kh-author-suite' ),
						'focusOff'   => __( 'Exit focus', 'kh-author-suite' ),
					),
				)
			);
		}
	}
}
