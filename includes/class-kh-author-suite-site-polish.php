<?php
/**
 * Optional site polish: auto-hide header, post hero, and book columns.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues the three configurable presentation enhancements.
 */
class KH_Author_Suite_Site_Polish {

	public const DEFAULT_HEADER_SELECTOR = 'header#header.ct-header, .site-header';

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
	 * Sanitize a header selector list.
	 *
	 * @param mixed $value Raw selector.
	 */
	public static function sanitize_selector( mixed $value ): string {
		$selector = is_string( $value ) ? trim( $value ) : '';
		if ( function_exists( 'wp_strip_all_tags' ) ) {
			$selector = wp_strip_all_tags( $selector );
		} else {
			$selector = trim( preg_replace( '/<[^>]+>/', '', $selector ) ?? '' );
		}
		if ( '' === $selector || preg_match( '/[{};<>]/', $selector ) ) {
			return self::DEFAULT_HEADER_SELECTOR;
		}
		if ( ! preg_match( '/^[A-Za-z0-9\s\#\.\,\-\_\[\]\=\"\'\:\>\+\~\(\)]+$/', $selector ) ) {
			return self::DEFAULT_HEADER_SELECTOR;
		}
		return $selector;
	}

	/**
	 * Hook assets and the columns block style.
	 */
	public function hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'init', array( $this, 'register_block_style' ) );
	}

	/**
	 * Register the Books & Series columns block style.
	 */
	public function register_block_style(): void {
		if ( ! KH_Author_Suite_Settings::instance()->enabled( 'enable_books_series_cols' ) ) {
			return;
		}
		register_block_style(
			'core/columns',
			array(
				'name'  => 'kh-books-series-cols',
				'label' => __( 'Books & Series columns', 'kh-author-suite' ),
			)
		);
	}

	/**
	 * Enqueue enabled polish assets.
	 */
	public function enqueue(): void {
		$settings = KH_Author_Suite_Settings::instance();

		if ( $settings->enabled( 'enable_header_autohide' ) ) {
			wp_enqueue_style(
				'kh-author-suite-header-autohide',
				KH_AUTHOR_SUITE_URL . 'assets/css/header-autohide.css',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/css/header-autohide.css' )
			);

			$selector = self::sanitize_selector( (string) $settings->get( 'header_selector' ) );
			if ( self::DEFAULT_HEADER_SELECTOR !== $selector ) {
				$rules = array();
				foreach ( array_map( 'trim', explode( ',', $selector ) ) as $part ) {
					if ( '' === $part ) {
						continue;
					}
					$rules[] = $part . '{transition:transform .28s cubic-bezier(.22,1,.36,1);}';
					$rules[] = $part . '.kh-header-hidden{transform:translateY(-100%);}';
					$rules[] = $part . ':focus-within{transform:none;}';
				}
				wp_add_inline_style( 'kh-author-suite-header-autohide', implode( '', $rules ) );
			}

			wp_enqueue_script(
				'kh-author-suite-header-autohide',
				KH_AUTHOR_SUITE_URL . 'assets/js/header-autohide.js',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/js/header-autohide.js' ),
				true
			);
			wp_localize_script(
				'kh-author-suite-header-autohide',
				'khAuthorSuiteHeader',
				array(
					'selector'  => $selector,
					'threshold' => 80,
				)
			);
		}

		if ( $settings->enabled( 'enable_post_hero' ) && is_singular( 'post' ) ) {
			wp_enqueue_style(
				'kh-author-suite-post-hero',
				KH_AUTHOR_SUITE_URL . 'assets/css/post-hero.css',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/css/post-hero.css' )
			);
		}

		if ( $settings->enabled( 'enable_books_series_cols' ) ) {
			wp_enqueue_style(
				'kh-author-suite-books-series-cols',
				KH_AUTHOR_SUITE_URL . 'assets/css/books-series-cols.css',
				array(),
				KH_Author_Suite_Helpers::asset_version( 'assets/css/books-series-cols.css' )
			);
		}
	}
}
