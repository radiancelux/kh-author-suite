<?php
/**
 * Gutenberg block: kh-author-suite/book-3d
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the KDP 3D book block and renders it on the server.
 */
class KH_Author_Suite_Book_Block {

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
	 * Register assets and the block.
	 */
	public function hooks(): void {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register the editor script, styles, and dynamic block.
	 */
	public function register(): void {
		wp_register_script(
			'kh-author-suite-book-3d-editor',
			KH_AUTHOR_SUITE_URL . 'assets/js/book-3d-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-data' ),
			KH_Author_Suite_Helpers::asset_version( 'assets/js/book-3d-block.js' ),
			true
		);

		wp_register_style(
			'kh-author-suite-book-covers',
			KH_AUTHOR_SUITE_URL . 'assets/css/book-covers-3d.css',
			array(),
			KH_Author_Suite_Helpers::asset_version( 'assets/css/book-covers-3d.css' )
		);

		wp_register_style(
			'kh-author-suite-book-3d',
			KH_AUTHOR_SUITE_URL . 'assets/css/book-3d-block.css',
			array( 'kh-author-suite-book-covers' ),
			KH_Author_Suite_Helpers::asset_version( 'assets/css/book-3d-block.css' )
		);

		wp_register_style(
			'kh-author-suite-book-3d-editor',
			KH_AUTHOR_SUITE_URL . 'assets/css/book-3d-editor.css',
			array( 'kh-author-suite-book-3d', 'wp-edit-blocks' ),
			KH_Author_Suite_Helpers::asset_version( 'assets/css/book-3d-editor.css' )
		);

		register_block_type(
			KH_AUTHOR_SUITE_DIR . 'blocks/book-3d',
			array(
				'editor_script'   => 'kh-author-suite-book-3d-editor',
				'editor_style'    => 'kh-author-suite-book-3d-editor',
				'style'           => 'kh-author-suite-book-3d',
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Front-end render callback.
	 *
	 * @param array<string, mixed> $atts Block attributes.
	 */
	public function render( array $atts ): string {
		$mode  = ( isset( $atts['mode'] ) && 'separate' === $atts['mode'] ) ? 'separate' : 'wrap';
		$title = isset( $atts['title'] ) ? sanitize_text_field( (string) $atts['title'] ) : '';
		$alt   = isset( $atts['wrapAlt'] ) ? sanitize_text_field( (string) $atts['wrapAlt'] ) : '';
		if ( '' === $alt ) {
			$alt = '' !== $title ? $title : __( 'Book cover', 'kh-author-suite' );
		}

		$flip_id = isset( $atts['flipId'] ) ? sanitize_html_class( (string) $atts['flipId'] ) : '';
		if ( '' === $flip_id ) {
			$flip_id = KH_Author_Suite_Helpers::unique_id( '', 'kh-flip-block' );
		}

		if ( 'separate' === $mode ) {
			$front = isset( $atts['frontUrl'] ) ? esc_url( (string) $atts['frontUrl'] ) : '';
			$spine = isset( $atts['spineUrl'] ) ? esc_url( (string) $atts['spineUrl'] ) : '';
			$back  = isset( $atts['backUrl'] ) ? esc_url( (string) $atts['backUrl'] ) : '';
			if ( '' === $front ) {
				return '';
			}
			$book_class = 'kh-3d-book';
			$style      = '';
			$wrap_url   = '';
		} else {
			$wrap_url = isset( $atts['wrapUrl'] ) ? esc_url( (string) $atts['wrapUrl'] ) : '';
			if ( '' === $wrap_url ) {
				return '';
			}
			$front      = $wrap_url;
			$spine      = $wrap_url;
			$back       = $wrap_url;
			$geo        = KH_Author_Suite_KDP::geometry( $atts );
			$book_class = 'kh-3d-book kh-kdp-wrap';
			$style      = ' style="' . esc_attr( KH_Author_Suite_KDP::css_vars( $geo ) ) . '"';
		}

		$can_flip   = '' !== $back;
		$flip_label = '' !== $title
			? sprintf( /* translators: %s: book title */ __( 'Flip %s cover to view back cover', 'kh-author-suite' ), $title )
			: __( 'Flip book cover to view back cover', 'kh-author-suite' );
		$hover_title = '' !== $title
			? sprintf( /* translators: %s: book title */ __( 'Hover for spine · Click to flip %s', 'kh-author-suite' ), $title )
			: __( 'Hover for spine · Click to flip', 'kh-author-suite' );

		$cta_url       = isset( $atts['ctaUrl'] ) ? esc_url( (string) $atts['ctaUrl'] ) : '';
		$cta_label     = isset( $atts['ctaLabel'] ) ? sanitize_text_field( (string) $atts['ctaLabel'] ) : '';
		$details_url   = isset( $atts['detailsUrl'] ) ? esc_url( (string) $atts['detailsUrl'] ) : '';
		$details_label = isset( $atts['detailsLabel'] ) ? sanitize_text_field( (string) $atts['detailsLabel'] ) : '';
		if ( '' === $details_label ) {
			$details_label = __( 'Book Details', 'kh-author-suite' );
		}

		ob_start();
		?>
		<div class="kh-book-cover-block kh-book-3d-block">
			<?php if ( '' !== $title ) : ?>
				<p class="kh-book-3d-title"><?php echo esc_html( $title ); ?></p>
			<?php endif; ?>
			<div class="kh-book-stage">
				<?php if ( $can_flip ) : ?>
					<input type="checkbox" class="kh-flip-toggle" id="<?php echo esc_attr( $flip_id ); ?>" aria-label="<?php echo esc_attr( $flip_label ); ?>" />
					<label class="<?php echo esc_attr( $book_class ); ?>" for="<?php echo esc_attr( $flip_id ); ?>" title="<?php echo esc_attr( $hover_title ); ?>"<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php else : ?>
					<div class="<?php echo esc_attr( $book_class ); ?>"<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php endif; ?>
						<span class="kh-book-front">
							<img src="<?php echo esc_url( $front ); ?>" alt="<?php echo esc_attr( $alt ); ?>" />
						</span>
						<span class="kh-book-spine"<?php echo '' !== $spine ? ' style="background-image:url(\'' . esc_url( $spine ) . '\')"' : ''; ?>></span>
						<span class="kh-book-pages" aria-hidden="true"></span>
						<?php if ( $can_flip ) : ?>
							<span class="kh-book-back">
								<img src="<?php echo esc_url( $back ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %s: book title or alt */ __( '%s back cover', 'kh-author-suite' ), '' !== $title ? $title : $alt ) ); ?>" />
							</span>
						<?php endif; ?>
				<?php if ( $can_flip ) : ?>
					</label>
				<?php else : ?>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( ( '' !== $cta_url && '' !== $cta_label ) || '' !== $details_url ) : ?>
				<div class="kh-book-cover-actions kh-book-3d-actions">
					<?php if ( '' !== $cta_url && '' !== $cta_label ) : ?>
						<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $cta_url ); ?>"><?php echo esc_html( $cta_label ); ?></a>
					<?php endif; ?>
					<?php if ( '' !== $details_url ) : ?>
						<a class="wp-block-button__link wp-element-button kh-book-3d-details" href="<?php echo esc_url( $details_url ); ?>"><?php echo esc_html( $details_label ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
