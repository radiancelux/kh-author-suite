<?php
/**
 * Gutenberg blocks for the reader review carousel.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the review carousel parent block and review child block.
 */
class KH_Author_Suite_Review_Block {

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
	 * Register blocks.
	 */
	public function hooks(): void {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register editor script and dynamic blocks.
	 */
	public function register(): void {
		wp_register_script(
			'kh-author-suite-review-carousel-editor',
			KH_AUTHOR_SUITE_URL . 'assets/js/review-carousel-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			KH_Author_Suite_Helpers::asset_version( 'assets/js/review-carousel-block.js' ),
			true
		);

		register_block_type(
			KH_AUTHOR_SUITE_DIR . 'blocks/review',
			array(
				'editor_script'   => 'kh-author-suite-review-carousel-editor',
				'render_callback' => array( $this, 'render_review' ),
			)
		);

		register_block_type(
			KH_AUTHOR_SUITE_DIR . 'blocks/review-carousel',
			array(
				'editor_script'   => 'kh-author-suite-review-carousel-editor',
				'render_callback' => array( $this, 'render_carousel' ),
			)
		);
	}

	/**
	 * Child review render. The parent rebuilds cards from inner block attributes.
	 *
	 * @param array<string, mixed> $atts Block attributes.
	 */
	public function render_review( array $atts ): string {
		return '';
	}

	/**
	 * Parent carousel render.
	 *
	 * @param array<string, mixed> $atts    Block attributes.
	 * @param string               $content Inner content.
	 * @param WP_Block             $block   Block instance.
	 */
	public function render_carousel( array $atts, string $content, $block ): string {
		$carousel = KH_Author_Suite_Review_Carousel::instance();
		$mode     = isset( $atts['mode'] ) ? (string) $atts['mode'] : '';
		if ( 'expand' === $mode ) {
			$pull = false;
		} elseif ( 'pullquote' === $mode ) {
			$pull = true;
		} else {
			$pull = KH_Author_Suite_Settings::instance()->enabled( 'review_pull_quotes' );
		}
		$carousel->set_pull_quotes( $pull );

		$reviews = array();
		if ( $block instanceof WP_Block ) {
			foreach ( $block->inner_blocks as $inner ) {
				if ( 'kh-author-suite/review' !== $inner->name ) {
					continue;
				}
				$reviews[] = $this->review_from_attrs( $inner->attributes, $pull );
			}
		}

		if ( array() === $reviews ) {
			return '';
		}

		return $carousel->render_shell(
			$reviews,
			array(
				'amazon'          => isset( $atts['amazon'] ) ? (string) $atts['amazon'] : '',
				'goodreads'       => isset( $atts['goodreads'] ) ? (string) $atts['goodreads'] : '',
				'amazon_label'    => isset( $atts['amazonLabel'] ) ? (string) $atts['amazonLabel'] : '',
				'goodreads_label' => isset( $atts['goodreadsLabel'] ) ? (string) $atts['goodreadsLabel'] : '',
			)
		);
	}

	/**
	 * Normalize a review block into carousel card data.
	 *
	 * @param array<string, mixed> $atts Review attributes.
	 * @return array<string, string>
	 */
	private function review_from_attrs( array $atts, bool $pull ): array {
		$quote = isset( $atts['quote'] ) ? (string) $atts['quote'] : '';
		if ( $pull ) {
			$quote_html = '<p>' . esc_html( KH_Author_Suite_Helpers::pull_quote( $quote ) ) . '</p>';
		} else {
			$quote_html = wp_kses_post( wpautop( $quote ) );
		}

		$name     = isset( $atts['name'] ) ? sanitize_text_field( (string) $atts['name'] ) : '';
		$platform = isset( $atts['platform'] ) ? sanitize_text_field( (string) $atts['platform'] ) : '';
		$attr     = '';
		if ( '' !== $name || '' !== $platform ) {
			$attr = '— ' . trim( $name . ( '' !== $name && '' !== $platform ? ', ' : '' ) . $platform );
		}

		return array(
			'stars' => (string) max( 1, min( 5, (int) ( $atts['stars'] ?? 5 ) ) ),
			'title' => isset( $atts['title'] ) ? sanitize_text_field( (string) $atts['title'] ) : '',
			'attr'  => $attr,
			'quote' => $quote_html,
		);
	}
}
