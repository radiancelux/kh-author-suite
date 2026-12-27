<?php
/**
 * Single short story template with TOC or in-browser e-reader.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$post      = get_post();
	$view_mode = $post instanceof WP_Post ? KH_Author_Suite_Short_Stories::single_view_mode( $post ) : 'standalone';

	if ( 'toc' === $view_mode && $post instanceof WP_Post ) {
		$chapters = KH_Author_Suite_Short_Stories::get_chapters( (int) $post->ID );
		include KH_AUTHOR_SUITE_DIR . 'templates/partials/story-toc.php';
		get_footer();
		continue;
	}

	$post_id     = get_the_ID();
	$series      = (string) get_post_meta( $post_id, KH_Author_Suite_Short_Stories::META_SERIES, true );
	$subtitle    = (string) get_post_meta( $post_id, KH_Author_Suite_Short_Stories::META_SUBTITLE, true );
	$note        = (string) get_post_meta( $post_id, KH_Author_Suite_Short_Stories::META_CONTENT_NOTE, true );
	$companion   = (string) get_post_meta( $post_id, KH_Author_Suite_Short_Stories::META_COMPANION_URL, true );
	$comp_label  = (string) get_post_meta( $post_id, KH_Author_Suite_Short_Stories::META_COMPANION_LABEL, true );
	$words       = KH_Author_Suite_Short_Stories::word_count( get_post() );
	$minutes     = KH_Author_Suite_Short_Stories::reading_minutes( get_post() );
	$is_chapter  = 'chapter' === $view_mode;
	$parent_post = $is_chapter ? get_post( (int) $post->post_parent ) : null;
	$chapters    = ( $is_chapter && $parent_post instanceof WP_Post ) ? KH_Author_Suite_Short_Stories::get_chapters( (int) $parent_post->ID ) : array();

	if ( $is_chapter ) {
		$prev = KH_Author_Suite_Short_Stories::adjacent_chapter( (int) $post_id, false );
		$next = KH_Author_Suite_Short_Stories::adjacent_chapter( (int) $post_id, true );
		$prev_label = __( 'Previous Chapter', 'kh-author-suite' );
		$next_label = __( 'Next Chapter', 'kh-author-suite' );
	} else {
		$prev       = KH_Author_Suite_Short_Stories::adjacent_story( (int) $post_id, false );
		$next       = KH_Author_Suite_Short_Stories::adjacent_story( (int) $post_id, true );
		$prev_label = __( 'Previous story', 'kh-author-suite' );
		$next_label = __( 'Next story', 'kh-author-suite' );
	}

	if ( '' === $comp_label ) {
		$comp_label = __( 'Read the full novel', 'kh-author-suite' );
	}
	?>
	<div class="kh-ereader" data-story-id="<?php echo esc_attr( (string) $post_id ); ?>" data-theme="dark" data-font="serif" data-size="2" data-leading="1" data-measure="1" data-dropcap="1">
		<div class="kh-ereader-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="<?php echo esc_attr__( 'Reading progress', 'kh-author-suite' ); ?>">
			<span class="kh-ereader-progress-bar"></span>
		</div>

		<div class="kh-ereader-toolbar" role="toolbar" aria-label="<?php echo esc_attr__( 'Reading controls', 'kh-author-suite' ); ?>">
			<button type="button" class="kh-ereader-btn kh-ereader-display-toggle" data-kh-aa-toggle aria-expanded="false" aria-controls="kh-ereader-aa-panel" aria-label="<?php echo esc_attr__( 'Reading display settings', 'kh-author-suite' ); ?>">
				<span aria-hidden="true">Aa</span>
			</button>
			<div id="kh-ereader-aa-panel" class="kh-ereader-toolbar-panel" data-kh-aa-panel>
				<div class="kh-ereader-toolbar-group" role="group" aria-label="<?php echo esc_attr__( 'Theme', 'kh-author-suite' ); ?>">
					<button type="button" class="kh-ereader-btn" data-kh-theme="dark" aria-pressed="true"><?php echo esc_html__( 'Dark', 'kh-author-suite' ); ?></button>
					<button type="button" class="kh-ereader-btn" data-kh-theme="sepia" aria-pressed="false"><?php echo esc_html__( 'Sepia', 'kh-author-suite' ); ?></button>
					<button type="button" class="kh-ereader-btn" data-kh-theme="light" aria-pressed="false"><?php echo esc_html__( 'Light', 'kh-author-suite' ); ?></button>
				</div>
				<div class="kh-ereader-toolbar-group" role="group" aria-label="<?php echo esc_attr__( 'Type size', 'kh-author-suite' ); ?>">
					<button type="button" class="kh-ereader-btn" data-kh-size="-1"><?php echo esc_html__( 'A−', 'kh-author-suite' ); ?><span class="screen-reader-text"><?php echo esc_html__( 'Decrease font size', 'kh-author-suite' ); ?></span></button>
					<button type="button" class="kh-ereader-btn" data-kh-size="1"><?php echo esc_html__( 'A+', 'kh-author-suite' ); ?><span class="screen-reader-text"><?php echo esc_html__( 'Increase font size', 'kh-author-suite' ); ?></span></button>
				</div>
				<div class="kh-ereader-toolbar-group" role="group" aria-label="<?php echo esc_attr__( 'Typeface', 'kh-author-suite' ); ?>">
					<button type="button" class="kh-ereader-btn" data-kh-font="serif" aria-pressed="true"><?php echo esc_html__( 'Serif', 'kh-author-suite' ); ?></button>
					<button type="button" class="kh-ereader-btn" data-kh-font="sans" aria-pressed="false"><?php echo esc_html__( 'Sans', 'kh-author-suite' ); ?></button>
				</div>
				<div class="kh-ereader-toolbar-group" role="group" aria-label="<?php echo esc_attr__( 'Comfort', 'kh-author-suite' ); ?>">
					<button type="button" class="kh-ereader-btn" data-kh-leading="1" aria-label="<?php echo esc_attr__( 'Line spacing: 2 of 3', 'kh-author-suite' ); ?>" title="<?php echo esc_attr__( 'Line spacing: 2 of 3', 'kh-author-suite' ); ?>">
						<span class="kh-ereader-step-label"><?php echo esc_html__( 'Spacing', 'kh-author-suite' ); ?></span>
						<span class="kh-ereader-step" aria-hidden="true">2/3</span>
					</button>
					<button type="button" class="kh-ereader-btn" data-kh-measure="1" aria-label="<?php echo esc_attr__( 'Reading width: 2 of 3', 'kh-author-suite' ); ?>" title="<?php echo esc_attr__( 'Reading width: 2 of 3', 'kh-author-suite' ); ?>">
						<span class="kh-ereader-step-label"><?php echo esc_html__( 'Width', 'kh-author-suite' ); ?></span>
						<span class="kh-ereader-step" aria-hidden="true">2/3</span>
					</button>
					<button type="button" class="kh-ereader-btn" data-kh-dropcap="1" aria-pressed="true"><?php echo esc_html__( 'Drop cap', 'kh-author-suite' ); ?></button>
				</div>
			</div>
			<div class="kh-ereader-toolbar-group kh-ereader-toolbar-controls">
				<button type="button" class="kh-ereader-btn kh-ereader-focus-toggle" data-kh-focus="1" aria-pressed="false"><?php echo esc_html__( 'Focus mode', 'kh-author-suite' ); ?></button>
				<button type="button" class="kh-ereader-btn kh-ereader-toolbar-collapse" aria-expanded="true" aria-label="<?php echo esc_attr__( 'Collapse reading controls', 'kh-author-suite' ); ?>" title="<?php echo esc_attr__( 'Collapse reading controls', 'kh-author-suite' ); ?>">
					<span class="kh-ereader-toolbar-collapse-icon" aria-hidden="true">▴</span>
				</button>
			</div>
		</div>

		<div class="kh-ereader-resume" hidden>
			<p class="kh-ereader-resume-text"><?php echo esc_html__( 'Continue where you left off', 'kh-author-suite' ); ?></p>
			<div class="kh-ereader-resume-actions">
				<button type="button" class="kh-ereader-btn kh-ereader-resume-go"><?php echo esc_html__( 'Resume', 'kh-author-suite' ); ?></button>
				<button type="button" class="kh-ereader-btn kh-ereader-resume-reset"><?php echo esc_html__( 'Start over', 'kh-author-suite' ); ?></button>
			</div>
		</div>

		<article <?php post_class( 'kh-ereader-article' ); ?>>
			<?php if ( $is_chapter && $parent_post instanceof WP_Post ) : ?>
				<nav class="kh-ereader-breadcrumb" aria-label="<?php echo esc_attr__( 'Story', 'kh-author-suite' ); ?>">
					<a href="<?php echo esc_url( get_permalink( $parent_post ) ); ?>">
						<span class="kh-ereader-breadcrumb-arrow" aria-hidden="true">←</span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: parent story title */
								__( '%s · Table of Contents', 'kh-author-suite' ),
								get_the_title( $parent_post )
							)
						);
						?>
					</a>
				</nav>
				<?php if ( count( $chapters ) > 1 ) : ?>
					<div class="kh-ereader-chapter-switcher">
						<label class="screen-reader-text" for="kh-chapter-switcher"><?php echo esc_html__( 'Jump to chapter', 'kh-author-suite' ); ?></label>
						<select id="kh-chapter-switcher" class="kh-ereader-chapter-select" onchange="if (this.value) { window.location.href = this.value; }">
							<?php foreach ( $chapters as $chapter ) : ?>
								<option value="<?php echo esc_url( get_permalink( $chapter ) ); ?>" <?php selected( (int) $chapter->ID, (int) $post_id ); ?>>
									<?php echo esc_html( get_the_title( $chapter ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<header class="kh-ereader-header">
				<?php if ( '' !== $series ) : ?>
					<p class="kh-eyebrow"><?php echo esc_html( $series ); ?></p>
				<?php endif; ?>
				<?php $kh_heading = KH_Author_Suite_Accessibility::story_heading_tag(); ?>
				<<?php echo esc_attr( $kh_heading ); ?> class="kh-ereader-title"><?php the_title(); ?></<?php echo esc_attr( $kh_heading ); ?>>
				<?php if ( '' !== $subtitle ) : ?>
					<p class="kh-ereader-subtitle"><?php echo esc_html( $subtitle ); ?></p>
				<?php endif; ?>
				<p class="kh-ereader-meta">
					<span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: word count */
								_n( '%d word', '%d words', $words, 'kh-author-suite' ),
								$words
							)
						);
						?>
					</span>
					<span aria-hidden="true">·</span>
					<span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: estimated minutes */
								_n( '%d min read', '%d min read', $minutes, 'kh-author-suite' ),
								$minutes
							)
						);
						?>
					</span>
				</p>
				<?php if ( '' !== $note ) : ?>
					<p class="kh-ereader-note"><strong><?php echo esc_html__( 'Content note:', 'kh-author-suite' ); ?></strong> <?php echo esc_html( $note ); ?></p>
				<?php endif; ?>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="kh-ereader-featured">
					<?php the_post_thumbnail( 'large' ); ?>
				</figure>
			<?php endif; ?>

			<div class="kh-ereader-content entry-content">
				<?php the_content(); ?>
			</div>

			<?php if ( '' !== $companion ) : ?>
				<aside class="kh-ereader-companion">
					<p class="kh-ereader-companion-kicker"><?php echo esc_html__( 'Continue the story', 'kh-author-suite' ); ?></p>
					<a class="kh-ereader-companion-link" href="<?php echo esc_url( $companion ); ?>"><?php echo esc_html( $comp_label ); ?></a>
				</aside>
			<?php endif; ?>

			<nav class="kh-ereader-nav" aria-label="<?php echo esc_attr__( 'Short story navigation', 'kh-author-suite' ); ?>">
				<?php if ( $prev instanceof WP_Post ) : ?>
					<a class="kh-ereader-nav-prev" href="<?php echo esc_url( get_permalink( $prev ) ); ?>">
						<span class="kh-ereader-nav-label"><?php echo esc_html( $prev_label ); ?></span>
						<span class="kh-ereader-nav-title"><?php echo esc_html( get_the_title( $prev ) ); ?></span>
					</a>
				<?php else : ?>
					<span></span>
				<?php endif; ?>
				<?php if ( $next instanceof WP_Post ) : ?>
					<a class="kh-ereader-nav-next" href="<?php echo esc_url( get_permalink( $next ) ); ?>">
						<span class="kh-ereader-nav-label"><?php echo esc_html( $next_label ); ?></span>
						<span class="kh-ereader-nav-title"><?php echo esc_html( get_the_title( $next ) ); ?></span>
					</a>
				<?php endif; ?>
			</nav>
		</article>
	</div>
	<?php
endwhile;

get_footer();