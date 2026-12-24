<?php
/**
 * Trailer video block and front-end enhancement.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the trailer block and shared play-overlay assets.
 */
class KH_Author_Suite_Trailer {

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
	 * Hook registration and assets.
	 */
	public function hooks(): void {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor' ) );
	}

	/**
	 * Register the block.
	 */
	public function register(): void {
		wp_register_script(
			'kh-author-suite-trailer-editor',
			KH_AUTHOR_SUITE_URL . 'assets/js/trailer-video-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			KH_Author_Suite_Helpers::asset_version( 'assets/js/trailer-video-block.js' ),
			true
		);

		wp_register_style(
			'kh-author-suite-trailer',
			KH_AUTHOR_SUITE_URL . 'assets/css/trailer-video.css',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/css/trailer-video.css' )
		);

		register_block_type(
			KH_AUTHOR_SUITE_DIR . 'blocks/trailer-video',
			array(
				'editor_script'   => 'kh-author-suite-trailer-editor',
				'style'           => 'kh-author-suite-trailer',
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Editor preview styles.
	 */
	public function enqueue_editor(): void {
		wp_enqueue_style( 'kh-author-suite-trailer' );
	}

	/**
	 * Front-end assets. Also enhances existing trailer markup.
	 */
	public function enqueue(): void {
		wp_enqueue_style(
			'kh-author-suite-trailer',
			KH_AUTHOR_SUITE_URL . 'assets/css/trailer-video.css',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/css/trailer-video.css' )
		);
		wp_enqueue_script(
			'kh-author-suite-trailer',
			KH_AUTHOR_SUITE_URL . 'assets/js/trailer-video.js',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/js/trailer-video.js' ),
			true
		);
	}

	/**
	 * Render the trailer block.
	 *
	 * @param array<string, mixed> $atts Block attributes.
	 */
	public function render( array $atts ): string {
		$src = isset( $atts['src'] ) ? esc_url( (string) $atts['src'] ) : '';
		if ( '' === $src ) {
			return '';
		}
		$poster  = isset( $atts['poster'] ) ? esc_url( (string) $atts['poster'] ) : '';
		$title   = isset( $atts['title'] ) ? sanitize_text_field( (string) $atts['title'] ) : '';
		$caption = isset( $atts['caption'] ) ? sanitize_text_field( (string) $atts['caption'] ) : '';
		$label   = '' !== $title
			? sprintf( /* translators: %s: trailer title */ __( 'Play %s', 'kh-author-suite' ), $title )
			: __( 'Play book trailer', 'kh-author-suite' );

		ob_start();
		?>
		<figure class="wp-block-video kh-trailer-figure">
			<div class="kh-trailer-wrap">
				<video controls poster="<?php echo esc_url( $poster ); ?>" src="<?php echo esc_url( $src ); ?>"></video>
				<button type="button" class="kh-trailer-play-overlay" aria-label="<?php echo esc_attr( $label ); ?>">
					<span class="kh-trailer-play-badge" aria-hidden="true">
						<svg viewBox="0 0 24 24" width="96" height="96" focusable="false" aria-hidden="true"><path d="M8 5.2v13.6c0 .8.9 1.3 1.6.9l10.6-6.8c.6-.4.6-1.4 0-1.8L9.6 4.3C8.9 3.9 8 4.4 8 5.2z" fill="#FFFFFF"/></svg>
					</span>
				</button>
			</div>
			<?php if ( '' !== $caption ) : ?>
				<figcaption class="wp-element-caption"><?php echo esc_html( $caption ); ?></figcaption>
			<?php endif; ?>
		</figure>
		<?php
		return (string) ob_get_clean();
	}
}
