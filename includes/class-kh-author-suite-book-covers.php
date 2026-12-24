<?php
/**
 * 3D interactive book cover shortcode.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders [kh_book_cover] while leaving existing .kh-book-stage markup untouched.
 */
class KH_Author_Suite_Book_Covers {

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
	 * Register the shortcode.
	 */
	public function hooks(): void {
		add_shortcode( 'kh_book_cover', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Render a 3D hover-spine + click-to-flip book cover.
	 *
	 * Attributes:
	 * - front         Front cover image URL (required)
	 * - spine         Spine image URL
	 * - back          Back cover image URL
	 * - title         Book title, used for labels
	 * - alt           Front cover alt text
	 * - url           Optional button URL
	 * - button_label  Optional button label
	 * - id            Optional unique flip id
	 * - class         Extra class on the 3D book (for example kh-book-bh)
	 * - spine_ratio   Optional spine thickness ratio (default 0.10)
	 * - stage_class   Extra class on the stage (for example kh-trilogy-grid-stage)
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 */
	public function render_shortcode( array|string $atts ): string {
		$atts = shortcode_atts(
			array(
				'front'        => '',
				'spine'        => '',
				'back'         => '',
				'title'        => '',
				'alt'          => '',
				'url'          => '',
				'button_label' => '',
				'id'           => '',
				'class'        => '',
				'spine_ratio'  => '',
				'stage_class'  => '',
			),
			is_array( $atts ) ? $atts : array(),
			'kh_book_cover'
		);

		$front = esc_url( $atts['front'] );
		if ( '' === $front ) {
			return '';
		}

		$title = sanitize_text_field( $atts['title'] );
		$alt   = sanitize_text_field( $atts['alt'] );
		if ( '' === $alt ) {
			$alt = '' !== $title ? $title : __( 'Book cover', 'kh-author-suite' );
		}

		$flip_id = KH_Author_Suite_Helpers::unique_id( sanitize_html_class( $atts['id'] ), 'kh-flip' );
		$back    = esc_url( $atts['back'] );
		$spine   = esc_url( $atts['spine'] );
		$can_flip = '' !== $back;

		$book_classes = array( 'kh-3d-book' );
		foreach ( preg_split( '/\s+/', (string) $atts['class'] ) ?: array() as $class ) {
			$class = sanitize_html_class( $class );
			if ( '' !== $class ) {
				$book_classes[] = $class;
			}
		}

		$stage_classes = array( 'kh-book-stage' );
		foreach ( preg_split( '/\s+/', (string) $atts['stage_class'] ) ?: array() as $class ) {
			$class = sanitize_html_class( $class );
			if ( '' !== $class ) {
				$stage_classes[] = $class;
			}
		}

		$style = '';
		if ( '' !== $atts['spine_ratio'] && is_numeric( $atts['spine_ratio'] ) ) {
			$ratio = max( 0.02, min( 0.3, (float) $atts['spine_ratio'] ) );
			$style = ' style="--spine-ratio: ' . esc_attr( (string) $ratio ) . ';"';
		}

		$flip_label = '' !== $title
			? sprintf(
				/* translators: %s: book title */
				__( 'Flip %s cover to view back cover', 'kh-author-suite' ),
				$title
			)
			: __( 'Flip book cover to view back cover', 'kh-author-suite' );

		$hover_title = '' !== $title
			? sprintf(
				/* translators: %s: book title */
				__( 'Hover for spine · Click to flip %s', 'kh-author-suite' ),
				$title
			)
			: __( 'Hover for spine · Click to flip', 'kh-author-suite' );

		ob_start();
		?>
		<div class="kh-book-cover-block">
			<div class="<?php echo esc_attr( implode( ' ', $stage_classes ) ); ?>">
				<?php if ( $can_flip ) : ?>
					<input
						type="checkbox"
						class="kh-flip-toggle"
						id="<?php echo esc_attr( $flip_id ); ?>"
						aria-label="<?php echo esc_attr( $flip_label ); ?>"
					/>
					<label class="<?php echo esc_attr( implode( ' ', $book_classes ) ); ?>" for="<?php echo esc_attr( $flip_id ); ?>" title="<?php echo esc_attr( $hover_title ); ?>"<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php else : ?>
					<div class="<?php echo esc_attr( implode( ' ', $book_classes ) ); ?>"<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>>
				<?php endif; ?>
						<span class="kh-book-front">
							<img src="<?php echo esc_url( $front ); ?>" alt="<?php echo esc_attr( $alt ); ?>" />
						</span>
						<span class="kh-book-spine"<?php echo '' !== $spine ? ' style="background-image: url(\'' . esc_url( $spine ) . '\');"' : ''; ?>></span>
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
			<?php
			$url   = esc_url( $atts['url'] );
			$label = sanitize_text_field( $atts['button_label'] );
			if ( '' !== $url && '' !== $label ) :
				?>
				<div class="kh-book-cover-actions">
					<a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
