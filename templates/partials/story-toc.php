<?php
/**
 * Table of contents for a serialized parent short story.
 *
 * @package KH_Author_Suite
 *
 * @var WP_Post   $post
 * @var WP_Post[] $chapters
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$subtitle   = (string) get_post_meta( $post->ID, KH_Author_Suite_Short_Stories::META_SUBTITLE, true );
$series     = (string) get_post_meta( $post->ID, KH_Author_Suite_Short_Stories::META_SERIES, true );
$summary    = KH_Author_Suite_Short_Stories::serialized_reading_summary( $post );
$first      = $chapters[0] ?? null;
$kh_heading = KH_Author_Suite_Accessibility::story_heading_tag();
?>
<div class="kh-story-toc kh-stories-archive">
	<article <?php post_class( 'kh-story-toc-article' ); ?>>
		<header class="kh-story-toc-header">
			<?php if ( '' !== $series ) : ?>
				<p class="kh-eyebrow"><?php echo esc_html( $series ); ?></p>
			<?php endif; ?>
			<<?php echo esc_attr( $kh_heading ); ?> class="kh-story-toc-title"><?php echo esc_html( get_the_title( $post ) ); ?></<?php echo esc_attr( $kh_heading ); ?>>
			<?php if ( '' !== $subtitle ) : ?>
				<p class="kh-story-toc-subtitle"><?php echo esc_html( $subtitle ); ?></p>
			<?php endif; ?>
			<p class="kh-story-toc-meta">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: chapter count, 2: total minutes */
						_n( '%1$d chapter · %2$d min read', '%1$d chapters · %2$d min read', $summary['count'], 'kh-author-suite' ),
						$summary['count'],
						$summary['minutes']
					)
				);
				?>
			</p>
		</header>

		<?php if ( has_post_thumbnail( $post ) ) : ?>
			<figure class="kh-story-toc-cover">
				<?php echo get_the_post_thumbnail( $post, 'large' ); ?>
			</figure>
		<?php endif; ?>

		<?php if ( '' !== (string) $post->post_content ) : ?>
			<div class="kh-story-toc-intro entry-content">
				<?php echo wp_kses_post( apply_filters( 'the_content', $post->post_content ) ); ?>
			</div>
		<?php endif; ?>

		<?php if ( $first instanceof WP_Post ) : ?>
			<p class="kh-story-toc-start">
				<a class="kh-story-toc-start-btn wp-block-button__link wp-element-button" href="<?php echo esc_url( get_permalink( $first ) ); ?>">
					<?php echo esc_html__( 'Start Reading', 'kh-author-suite' ); ?>
				</a>
			</p>
		<?php endif; ?>

		<nav class="kh-story-toc-chapters" aria-label="<?php echo esc_attr__( 'Chapters', 'kh-author-suite' ); ?>">
			<h2 class="kh-story-toc-chapters-title"><?php echo esc_html__( 'Chapters', 'kh-author-suite' ); ?></h2>
			<ol class="kh-story-toc-list">
				<?php foreach ( $chapters as $chapter ) : ?>
					<li>
						<a href="<?php echo esc_url( get_permalink( $chapter ) ); ?>">
							<span class="kh-story-toc-chapter-title"><?php echo esc_html( get_the_title( $chapter ) ); ?></span>
							<span class="kh-story-toc-chapter-time">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %d: minutes */
										_n( '%d min', '%d min', KH_Author_Suite_Short_Stories::reading_minutes( $chapter ), 'kh-author-suite' ),
										KH_Author_Suite_Short_Stories::reading_minutes( $chapter )
									)
								);
								?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
	</article>
</div>