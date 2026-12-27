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
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_late_styles' ), 999 );
		add_action( 'wp_head', array( $this, 'print_late_palette_guard' ), 999 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_books' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Body classes for palette-scoped styles (e.g. dark Blocksy comment-form contrast).
	 *
	 * @param string[] $classes Existing classes.
	 * @return string[]
	 */
	public function body_class( array $classes ): array {
		if ( KH_Author_Suite_Settings::instance()->enabled( 'enable_dark_blocksy' ) ) {
			$classes[] = 'kh-dark-blocksy';
		}
		return $classes;
	}

	/**
	 * Load the book-cover interaction script in the block editor preview.
	 */
	public function enqueue_editor_books(): void {
		if ( ! KH_Author_Suite_Settings::instance()->enabled( 'enable_book_covers' ) ) {
			return;
		}
		$this->enqueue_book_script();
	}

	/**
	 * Enqueue the shared 3D book interaction script.
	 */
	private function enqueue_book_script(): void {
		wp_enqueue_script(
			'kh-author-suite-book-covers',
			KH_AUTHOR_SUITE_URL . 'assets/js/book-covers.js',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/js/book-covers.js' ),
			true
		);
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
			$this->enqueue_book_script();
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

			wp_enqueue_script(
				'kh-author-suite-rating-stars',
				KH_AUTHOR_SUITE_URL . 'assets/js/rating-stars.js',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/js/rating-stars.js' ),
				true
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
						'resume'           => __( 'Continue where you left off', 'kh-author-suite' ),
						'resumeBtn'        => __( 'Resume', 'kh-author-suite' ),
						'startOver'        => __( 'Start over', 'kh-author-suite' ),
						'focusOn'          => __( 'Focus mode', 'kh-author-suite' ),
						'focusOff'         => __( 'Exit focus', 'kh-author-suite' ),
						'collapse'         => __( 'Collapse reading controls', 'kh-author-suite' ),
						'expand'           => __( 'Expand reading controls', 'kh-author-suite' ),
						'displaySettings'  => __( 'Reading display settings', 'kh-author-suite' ),
						/* translators: 1: current step (1-based), 2: total steps */
						'leadingStep'      => __( 'Line spacing: %1$d of %2$d', 'kh-author-suite' ),
						/* translators: 1: current step (1-based), 2: total steps */
						'measureStep'      => __( 'Reading width: %1$d of %2$d', 'kh-author-suite' ),
					),
				)
			);
		}
	}

	/**
	 * Enqueue palette styles after Blocksy Customizer inline CSS (fixes WCAG contrast regressions).
	 */
	public function enqueue_late_styles(): void {
		$settings = KH_Author_Suite_Settings::instance();
		$deps     = array();
		if ( wp_style_is( 'ct-main-styles', 'registered' ) || wp_style_is( 'ct-main-styles', 'enqueued' ) ) {
			$deps[] = 'ct-main-styles';
		}

		if ( $settings->enabled( 'enable_dark_blocksy' ) ) {
			wp_enqueue_style(
				'kh-author-suite-dark-blocksy',
				KH_AUTHOR_SUITE_URL . 'assets/css/dark-blocksy.css',
				$deps,
				KH_Author_Suite_Helpers::asset_version( 'assets/css/dark-blocksy.css' )
			);
		}
	}

	/**
	 * Win over Blocksy Customizer inline palette CSS printed mid-head.
	 */
	public function print_late_palette_guard(): void {
		if ( ! KH_Author_Suite_Settings::instance()->enabled( 'enable_dark_blocksy' ) ) {
			return;
		}
		echo '<style id="kh-author-suite-palette-guard">';
		echo 'body.kh-dark-blocksy{--theme-text-color:#D5D9E2!important;--theme-link-initial-color:#F08A8A!important;--theme-link-hover-color:#FFB3B3!important;}';
		echo 'body.kh-dark-blocksy #header.ct-header [data-id="menu"] .ct-menu-link{';
		echo '--theme-link-initial-color:#D5D9E2!important;--theme-link-hover-color:#FFFFFF!important;color:#D5D9E2!important;}';
		echo 'body.kh-dark-blocksy #header.ct-header [data-id="menu"] .current-menu-item > .ct-menu-link,';
		echo 'body.kh-dark-blocksy #header.ct-header [data-id="menu"] .current-menu-ancestor > .ct-menu-link{';
		echo '--theme-link-initial-color:#F08A8A!important;color:#F08A8A!important;}';
		echo 'body.kh-dark-blocksy #commentform,#commentform .comment-notes,#commentform .comment-form-comment,';
		echo 'body.kh-dark-blocksy #commentform p,body.kh-dark-blocksy #commentform label,body.kh-dark-blocksy #commentform a,';
		echo 'body.kh-dark-blocksy #reply-title,body.kh-dark-blocksy .comment-respond{color:#D5D9E2!important;}';
		echo 'body.kh-dark-blocksy #commentform a:hover{color:#FFB3B3!important;}';
		echo '</style>';
	}
}
