<?php
/**
 * Reader review carousel shortcodes.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders [kh_review_carousel] / [kh_review] and stays compatible with existing markup.
 */
class KH_Author_Suite_Review_Carousel {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Reviews collected while a carousel shortcode is open.
	 *
	 * @var array<int, array<string, string>>
	 */
	private array $reviews = array();

	/**
	 * Whether nested [kh_review] shortcodes should be collected.
	 */
	private bool $collecting = false;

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
	 * Register shortcodes.
	 */
	public function hooks(): void {
		add_shortcode( 'kh_review_carousel', array( $this, 'render_carousel' ) );
		add_shortcode( 'kh_review', array( $this, 'render_review' ) );
	}

	/**
	 * Render a carousel. Nested [kh_review] shortcodes become slides.
	 * Raw .kh-reviews-shell HTML inside the shortcode is passed through unchanged.
	 *
	 * @param array<string, string>|string $atts    Attributes.
	 * @param string|null                  $content Inner content.
	 */
	public function render_carousel( array|string $atts, ?string $content = null ): string {
		$atts = shortcode_atts(
			array(
				'id'       => '',
				'interval' => '',
				'label'    => __( 'Reader reviews carousel', 'kh-author-suite' ),
			),
			is_array( $atts ) ? $atts : array(),
			'kh_review_carousel'
		);

		$content = (string) $content;

		// Existing production markup can be wrapped without rewriting it.
		if ( str_contains( $content, 'kh-reviews-shell' ) || str_contains( $content, 'kh-reviews-carousel' ) ) {
			return do_shortcode( $content );
		}

		$this->reviews    = array();
		$this->collecting = true;
		do_shortcode( $content );
		$this->collecting = false;

		if ( array() === $this->reviews ) {
			return '';
		}

		$carousel_id = KH_Author_Suite_Helpers::unique_id( sanitize_html_class( $atts['id'] ), 'kh-rev' );
		$count       = count( $this->reviews );
		$interval    = '' !== $atts['interval']
			? KH_Author_Suite_Helpers::sanitize_interval( $atts['interval'] )
			: (int) KH_Author_Suite_Settings::instance()->get( 'carousel_interval' );

		$mod = $count >= 4 ? 4 : ( 3 === $count ? 3 : $count );

		ob_start();
		?>
		<div class="kh-reviews-shell" data-interval="<?php echo esc_attr( (string) $interval ); ?>">
			<?php for ( $i = 1; $i <= $count; $i++ ) : ?>
				<input
					type="radio"
					class="kh-rev-radio"
					name="<?php echo esc_attr( 'kh-rev-' . $carousel_id ); ?>"
					id="<?php echo esc_attr( $carousel_id . '-' . $i ); ?>"
					aria-label="<?php echo esc_attr( sprintf( /* translators: 1: review number, 2: total reviews */ __( 'Show review %1$d of %2$d', 'kh-author-suite' ), $i, $count ) ); ?>"
				/>
			<?php endfor; ?>
			<div
				class="kh-reviews-grid kh-reviews-carousel kh-reviews-carousel--<?php echo esc_attr( (string) $mod ); ?>"
				tabindex="0"
				role="region"
				aria-label="<?php echo esc_attr( $atts['label'] ); ?>"
				data-interval="<?php echo esc_attr( (string) $interval ); ?>"
			>
				<?php foreach ( $this->reviews as $index => $review ) : ?>
					<?php echo $this->card_html( $review, $carousel_id, $index, $count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card_html escapes. ?>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Collect or render a single review.
	 *
	 * @param array<string, string>|string $atts    Attributes.
	 * @param string|null                  $content Review quote.
	 */
	public function render_review( array|string $atts, ?string $content = null ): string {
		$atts = shortcode_atts(
			array(
				'stars' => '5',
				'title' => '',
				'attr'  => '',
			),
			is_array( $atts ) ? $atts : array(),
			'kh_review'
		);

		$review = array(
			'stars' => (string) max( 1, min( 5, (int) $atts['stars'] ) ),
			'title' => sanitize_text_field( $atts['title'] ),
			'attr'  => sanitize_text_field( $atts['attr'] ),
			'quote' => wp_kses_post( wpautop( (string) $content ) ),
		);

		if ( $this->collecting ) {
			$this->reviews[] = $review;
			return '';
		}

		return '<div class="kh-reviews-grid">' . $this->standalone_card( $review ) . '</div>';
	}

	/**
	 * Markup for one carousel card, matching the live site structure.
	 *
	 * @param array<string, string> $review      Review data.
	 * @param string                $carousel_id Carousel id prefix.
	 * @param int                   $index       Zero-based index.
	 * @param int                   $count       Total reviews.
	 */
	private function card_html( array $review, string $carousel_id, int $index, int $count ): string {
		$n        = $index + 1;
		$prev     = 1 === $n ? $count : $n - 1;
		$next     = $n === $count ? 1 : $n + 1;
		$more_id  = 'kh-rm-' . $carousel_id . '-' . $n;
		$stars    = (int) $review['stars'];
		$star_str = str_repeat( '★', $stars ) . str_repeat( '☆', 5 - $stars );

		ob_start();
		?>
		<div class="kh-review-card kh-review-card--long">
			<p class="kh-review-stars">
				<span class="kh-stars" aria-hidden="true"><?php echo esc_html( $star_str ); ?></span>
				<span class="screen-reader-text">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: star rating */
							_n( '%d out of 5 stars', '%d out of 5 stars', $stars, 'kh-author-suite' ),
							$stars
						)
					);
					?>
				</span>
			</p>
			<?php if ( '' !== $review['title'] ) : ?>
				<p class="kh-review-title"><?php echo esc_html( $review['title'] ); ?></p>
			<?php endif; ?>
			<input type="checkbox" class="kh-review-more-toggle" id="<?php echo esc_attr( $more_id ); ?>" />
			<blockquote class="kh-review-quote">
				<?php echo $review['quote']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post above. ?>
			</blockquote>
			<label class="kh-review-more-btn" for="<?php echo esc_attr( $more_id ); ?>">
				<span class="screen-reader-text"><?php echo esc_html__( 'Toggle full review text', 'kh-author-suite' ); ?></span>
			</label>
			<?php if ( '' !== $review['attr'] ) : ?>
				<p class="kh-review-attr"><?php echo esc_html( $review['attr'] ); ?></p>
			<?php endif; ?>
			<div class="kh-rev-nav">
				<label for="<?php echo esc_attr( $carousel_id . '-' . $prev ); ?>" class="kh-rev-arrow kh-rev-prev" aria-label="<?php echo esc_attr__( 'Previous review', 'kh-author-suite' ); ?>">‹</label>
				<span class="kh-rev-count" aria-hidden="true"><?php echo esc_html( $n . ' / ' . $count ); ?></span>
				<label for="<?php echo esc_attr( $carousel_id . '-' . $next ); ?>" class="kh-rev-arrow kh-rev-next" aria-label="<?php echo esc_attr__( 'Next review', 'kh-author-suite' ); ?>">›</label>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Standalone review card used when [kh_review] is not nested.
	 *
	 * @param array<string, string> $review Review data.
	 */
	private function standalone_card( array $review ): string {
		$stars    = (int) $review['stars'];
		$star_str = str_repeat( '★', $stars ) . str_repeat( '☆', 5 - $stars );
		ob_start();
		?>
		<div class="kh-review-card">
			<p class="kh-review-stars">
				<span class="kh-stars" aria-hidden="true"><?php echo esc_html( $star_str ); ?></span>
			</p>
			<?php if ( '' !== $review['title'] ) : ?>
				<p class="kh-review-title"><?php echo esc_html( $review['title'] ); ?></p>
			<?php endif; ?>
			<blockquote class="kh-review-quote"><?php echo $review['quote']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></blockquote>
			<?php if ( '' !== $review['attr'] ) : ?>
				<p class="kh-review-attr"><?php echo esc_html( $review['attr'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
