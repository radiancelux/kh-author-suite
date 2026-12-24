<?php
/**
 * Short story archive template.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<div class="kh-stories-archive">
	<header class="kh-stories-archive-header">
		<?php $kh_heading = KH_Author_Suite_Accessibility::story_heading_tag(); ?>
		<<?php echo esc_attr( $kh_heading ); ?> class="kh-stories-archive-title"><?php echo esc_html__( 'Short Stories', 'kh-author-suite' ); ?></<?php echo esc_attr( $kh_heading ); ?>>
		<p class="kh-stories-archive-lead"><?php echo esc_html__( 'Read in the browser. Your place and reading preferences stay with you.', 'kh-author-suite' ); ?></p>
	</header>

	<?php if ( have_posts() ) : ?>
		<div class="kh-stories-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				$series   = (string) get_post_meta( get_the_ID(), KH_Author_Suite_Short_Stories::META_SERIES, true );
				$subtitle = (string) get_post_meta( get_the_ID(), KH_Author_Suite_Short_Stories::META_SUBTITLE, true );
				$post     = get_post();
				$summary  = $post instanceof WP_Post && KH_Author_Suite_Short_Stories::has_child_chapters( (int) $post->ID )
					? KH_Author_Suite_Short_Stories::serialized_reading_summary( $post )
					: null;
				$minutes  = $summary ? $summary['minutes'] : KH_Author_Suite_Short_Stories::reading_minutes( get_post() );
				?>
				<article <?php post_class( 'kh-story-card' ); ?>>
					<?php if ( has_post_thumbnail() ) : ?>
						<a class="kh-story-card-image" href="<?php the_permalink(); ?>">
							<?php the_post_thumbnail( 'medium_large' ); ?>
						</a>
					<?php endif; ?>
					<div class="kh-story-card-body">
						<?php if ( '' !== $series ) : ?>
							<p class="kh-eyebrow"><?php echo esc_html( $series ); ?></p>
						<?php endif; ?>
						<h2 class="kh-story-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<?php if ( '' !== $subtitle ) : ?>
							<p class="kh-story-card-subtitle"><?php echo esc_html( $subtitle ); ?></p>
						<?php endif; ?>
						<div class="kh-story-card-excerpt"><?php the_excerpt(); ?></div>
						<p class="kh-story-card-meta">
							<?php
							if ( null !== $summary && $summary['count'] > 0 ) {
								echo esc_html(
									sprintf(
										/* translators: 1: chapter count, 2: total minutes */
										_n( '%1$d chapter · %2$d min read', '%1$d chapters · %2$d min read', $summary['count'], 'kh-author-suite' ),
										$summary['count'],
										$summary['minutes']
									)
								);
							} else {
								echo esc_html(
									sprintf(
										/* translators: %d: estimated minutes */
										_n( '%d min read', '%d min read', $minutes, 'kh-author-suite' ),
										$minutes
									)
								);
							}
							?>
						</p>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
		<nav class="kh-stories-pagination">
			<?php
			the_posts_pagination(
				array(
					'mid_size'  => 1,
					'prev_text' => __( 'Previous', 'kh-author-suite' ),
					'next_text' => __( 'Next', 'kh-author-suite' ),
				)
			);
			?>
		</nav>
	<?php else : ?>
		<p class="kh-stories-empty"><?php echo esc_html__( 'No short stories published yet.', 'kh-author-suite' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
