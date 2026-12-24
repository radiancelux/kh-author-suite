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
	 * Whether the carousel currently being rendered uses pull-quote mode.
	 */
	private bool $pull_quotes = true;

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
		add_shortcode( 'kh_rating_summary', array( $this, 'render_rating_summary' ) );
		add_filter( 'body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Optionally reveal carousel counts.
	 *
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public function body_class( array $classes ): array {
		if ( KH_Author_Suite_Settings::instance()->enabled( 'show_review_count' ) ) {
			$classes[] = 'kh-show-review-count';
		}
		return $classes;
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
				'id'              => '',
				'interval'        => '',
				'label'           => __( 'Reader reviews carousel', 'kh-author-suite' ),
				'mode'            => '',
				'amazon'          => '',
				'goodreads'       => '',
				'amazon_label'    => __( 'Read full reviews on Amazon', 'kh-author-suite' ),
				'goodreads_label' => __( 'Read full reviews on Goodreads', 'kh-author-suite' ),
			),
			is_array( $atts ) ? $atts : array(),
			'kh_review_carousel'
		);

		$content = (string) $content;

		// Existing production markup can be wrapped without rewriting it.
		if ( str_contains( $content, 'kh-reviews-shell' ) || str_contains( $content, 'kh-reviews-carousel' ) ) {
			return do_shortcode( $content );
		}

		$mode = strtolower( sanitize_key( (string) $atts['mode'] ) );
		if ( 'expand' === $mode || 'expandable' === $mode ) {
			$this->pull_quotes = false;
		} elseif ( 'pullquote' === $mode || 'pull-quote' === $mode ) {
			$this->pull_quotes = true;
		} else {
			$this->pull_quotes = KH_Author_Suite_Settings::instance()->enabled( 'review_pull_quotes' );
		}

		$this->reviews    = array();
		$this->collecting = true;
		do_shortcode( $content );
		$this->collecting = false;

		if ( array() === $this->reviews ) {
			return '';
		}

		return $this->render_shell( $this->reviews, $atts );
	}

	/**
	 * Render a carousel shell from prepared review arrays.
	 *
	 * @param array<int, array<string, string>> $reviews Review rows.
	 * @param array<string, string>             $atts    Carousel attributes.
	 */
	public function render_shell( array $reviews, array $atts ): string {
		$this->reviews     = $reviews;
		$carousel_id       = KH_Author_Suite_Helpers::unique_id( sanitize_html_class( (string) ( $atts['id'] ?? '' ) ), 'kh-rev' );
		$count             = count( $reviews );
		$interval          = ! empty( $atts['interval'] )
			? KH_Author_Suite_Helpers::sanitize_interval( $atts['interval'] )
			: (int) KH_Author_Suite_Settings::instance()->get( 'carousel_interval' );
		$mod               = $count >= 4 ? 4 : ( 3 === $count ? 3 : $count );
		$label             = ! empty( $atts['label'] ) ? (string) $atts['label'] : __( 'Reader reviews carousel', 'kh-author-suite' );
		$amazon            = ! empty( $atts['amazon'] ) ? esc_url( (string) $atts['amazon'] ) : '';
		$goodreads         = ! empty( $atts['goodreads'] ) ? esc_url( (string) $atts['goodreads'] ) : '';
		$amazon_label      = ! empty( $atts['amazon_label'] ) ? sanitize_text_field( (string) $atts['amazon_label'] ) : __( 'Read full reviews on Amazon', 'kh-author-suite' );
		$goodreads_label   = ! empty( $atts['goodreads_label'] ) ? sanitize_text_field( (string) $atts['goodreads_label'] ) : __( 'Read full reviews on Goodreads', 'kh-author-suite' );
		$shell_class       = 'kh-reviews-shell' . ( $this->pull_quotes ? ' kh-reviews-shell--pullquote' : '' );

		ob_start();
		?>
		<div class="<?php echo esc_attr( $shell_class ); ?>" data-interval="<?php echo esc_attr( (string) $interval ); ?>">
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
				aria-roledescription="<?php echo esc_attr__( 'carousel', 'kh-author-suite' ); ?>"
				aria-label="<?php echo esc_attr( $label ); ?>"
				data-interval="<?php echo esc_attr( (string) $interval ); ?>"
			>
				<?php foreach ( $reviews as $index => $review ) : ?>
					<?php echo $this->card_html( $review, $carousel_id, $index, $count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- card_html escapes. ?>
				<?php endforeach; ?>
			</div>
			<?php
			if ( '' !== $amazon || '' !== $goodreads ) {
				echo '<p class="kh-review-links">';
				if ( '' !== $amazon ) {
					echo '<a href="' . esc_url( $amazon ) . '">' . esc_html( $amazon_label ) . '</a>';
				}
				if ( '' !== $amazon && '' !== $goodreads ) {
					echo ' <span aria-hidden="true">·</span> ';
				}
				if ( '' !== $goodreads ) {
					echo '<a href="' . esc_url( $goodreads ) . '">' . esc_html( $goodreads_label ) . '</a>';
				}
				echo '</p>';
			}
			?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Set pull-quote mode for a subsequent render_shell() call.
	 *
	 * @param bool $enabled Whether pull quotes are enabled.
	 */
	public function set_pull_quotes( bool $enabled ): void {
		$this->pull_quotes = $enabled;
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
				'stars'    => '5',
				'title'    => '',
				'attr'     => '',
				'name'     => '',
				'platform' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'kh_review'
		);

		$attr = sanitize_text_field( $atts['attr'] );
		$name = sanitize_text_field( $atts['name'] );
		$platform = sanitize_text_field( $atts['platform'] );
		if ( '' === $attr && ( '' !== $name || '' !== $platform ) ) {
			$attr = '— ' . trim( $name . ( '' !== $name && '' !== $platform ? ', ' : '' ) . $platform );
		}

		$quote_html = wp_kses_post( wpautop( (string) $content ) );
		if ( $this->collecting && $this->pull_quotes ) {
			$quote_html = '<p>' . esc_html( KH_Author_Suite_Helpers::pull_quote( (string) $content ) ) . '</p>';
		}

		$review = array(
			'stars' => (string) max( 1, min( 5, (int) $atts['stars'] ) ),
			'title' => sanitize_text_field( $atts['title'] ),
			'attr'  => $attr,
			'quote' => $quote_html,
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
		<div class="kh-review-card<?php echo $this->pull_quotes ? ' kh-review-card--pullquote' : ' kh-review-card--long'; ?>">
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
			<?php if ( ! $this->pull_quotes ) : ?>
				<input
					type="checkbox"
					class="kh-review-more-toggle"
					id="<?php echo esc_attr( $more_id ); ?>"
					aria-label="<?php echo esc_attr__( 'See more', 'kh-author-suite' ); ?>"
				/>
			<?php endif; ?>
			<blockquote class="kh-review-quote">
				<?php echo $review['quote']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized when collected. ?>
			</blockquote>
			<?php if ( ! $this->pull_quotes ) : ?>
				<label class="kh-review-more-btn" for="<?php echo esc_attr( $more_id ); ?>">
					<span class="screen-reader-text"><?php echo esc_html__( 'See more', 'kh-author-suite' ); ?></span>
				</label>
			<?php endif; ?>
			<?php if ( '' !== $review['attr'] ) : ?>
				<p class="kh-review-attr"><?php echo esc_html( $review['attr'] ); ?></p>
			<?php endif; ?>
			<div class="kh-rev-nav">
				<label for="<?php echo esc_attr( $carousel_id . '-' . $prev ); ?>" class="kh-rev-arrow kh-rev-prev" role="button" tabindex="0" aria-label="<?php echo esc_attr__( 'Previous review', 'kh-author-suite' ); ?>">‹</label>
				<span class="kh-rev-count"><?php echo esc_html( $n . ' / ' . $count ); ?></span>
				<label for="<?php echo esc_attr( $carousel_id . '-' . $next ); ?>" class="kh-rev-arrow kh-rev-next" role="button" tabindex="0" aria-label="<?php echo esc_attr__( 'Next review', 'kh-author-suite' ); ?>">›</label>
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

	/**
	 * Render a fractional rating summary.
	 *
	 * Attributes: rating, goodreads, series, url, amazon_label.
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 */
	public function render_rating_summary( array|string $atts ): string {
		$atts = shortcode_atts(
			array(
				'rating'       => '',
				'goodreads'    => '',
				'series'       => '',
				'url'          => '',
				'amazon_label' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'kh_rating_summary'
		);

		$rating = (float) $atts['rating'];
		if ( $rating <= 0 ) {
			return '';
		}
		$rating    = max( 0, min( 5, $rating ) );
		$goodreads = '' !== $atts['goodreads'] ? (float) $atts['goodreads'] : 0.0;
		$series    = ! empty( $atts['series'] ) && '0' !== (string) $atts['series'];
		$url       = esc_url( $atts['url'] );
		$fill      = ( $rating / 5 ) * 100;

		$amazon_label = sanitize_text_field( $atts['amazon_label'] );
		if ( '' === $amazon_label ) {
			$amazon_label = $series
				? __( 'out of 5 stars across the trilogy on Amazon', 'kh-author-suite' )
				: __( 'out of 5 stars on Amazon', 'kh-author-suite' );
		}

		$classes = 'kh-rating-summary' . ( $series ? ' kh-home-trilogy-rating' : '' );

		ob_start();
		?>
		<p class="<?php echo esc_attr( $classes ); ?>" style="--kh-rating: <?php echo esc_attr( (string) $rating ); ?>;">
			<?php if ( '' !== $url ) : ?>
				<a class="kh-rating-jump" href="<?php echo esc_url( $url ); ?>">
			<?php endif; ?>
			<span class="kh-stars kh-stars-frac" aria-hidden="true">★★★★★<span class="kh-stars-fill" style="width: <?php echo esc_attr( (string) $fill ); ?>%;">★★★★★</span></span>
			<strong><?php echo esc_html( (string) $rating ); ?></strong>
			<?php echo esc_html( ' ' . $amazon_label ); ?>
			<?php if ( $goodreads > 0 ) : ?>
				· <strong><?php echo esc_html( (string) $goodreads ); ?></strong>
				<?php echo esc_html__( ' average on Goodreads', 'kh-author-suite' ); ?>
			<?php endif; ?>
			<?php if ( '' !== $url ) : ?>
				</a>
			<?php endif; ?>
		</p>
		<?php
		return (string) ob_get_clean();
	}
}
