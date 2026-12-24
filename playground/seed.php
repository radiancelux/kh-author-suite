<?php
/**
 * WordPress Playground demo content for KH Author Suite E2E (no live-site data).
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Demo seed orchestrator.
 */
final class KH_Playground_Seed {

	private const ASSET_DIR = KH_AUTHOR_SUITE_DIR . 'playground/assets/';

	/**
	 * Run all seed steps.
	 */
	public static function run(): void {
		self::ensure_permalinks();
		self::ensure_settings();
		self::configure_blocksy();
		$media = self::import_media();
		self::create_pages( $media );
		self::create_hero_post( $media );
		self::create_short_stories();
		self::create_navigation();
		self::assign_front_page();
		self::flush_rewrites();
		self::ensure_permalinks();
		self::write_url_map();
	}

	private static function ensure_permalinks(): void {
		global $wp_rewrite;
		$structure = '/%postname%/';
		update_option( 'permalink_structure', $structure );
		if ( $wp_rewrite instanceof WP_Rewrite ) {
			$wp_rewrite->set_permalink_structure( $structure );
			$wp_rewrite->init();
		}
		delete_option( 'rewrite_rules' );
		flush_rewrite_rules( true );
	}

	private static function ensure_settings(): void {
		update_option( KH_Author_Suite_Settings::OPTION, KH_Author_Suite_Settings::defaults() );
		update_option( 'kh_author_suite_stories_slug', 'stories' );
	}

	private static function configure_blocksy(): void {
		update_option( 'kh_playground_simulate_blocksy_palette_bug', 1 );
		update_option( 'blogname', 'KH Author Suite Demo' );
		update_option( 'blogdescription', 'Local Playground sandbox only' );
		update_option( 'show_on_front', 'page' );
		update_option( 'permalink_structure', '/%postname%/' );

		KH_Author_Suite_Short_Stories::register_post_type();

		// Single Post hero: Type 2 (full-width hero with featured image in title area).
		set_theme_mod( 'single_blog_post_hero_section', 'type-2' );
		set_theme_mod( 'single_blog_post_page_title_bg_type', 'featured_image' );

		$mods = get_theme_mods();
		if ( ! is_array( $mods ) ) {
			$mods = array();
		}
		$mods['single_blog_post_title']         = 'type-2';
		$mods['single_post_title_structure']    = 'type-2';
		$mods['single_blog_post_featured_image'] = 'yes';
		if ( function_exists( 'remove_theme_mod' ) ) {
			foreach ( array_keys( $mods ) as $key ) {
				if ( is_string( $key ) && str_contains( $key, 'single' ) && str_contains( $key, 'title' ) ) {
					// Ensure Type 2 sticks when Blocksy uses compound keys.
				}
			}
		}

		// Sticky header for autohide tests.
		set_theme_mod( 'header_sticky', 'yes' );
		set_theme_mod( 'header_sticky_offset', 0 );
	}

	private static function create_navigation(): void {
		$menu_id = wp_create_nav_menu( 'Demo Primary' );
		if ( is_wp_error( $menu_id ) ) {
			return;
		}

		$items = array(
			array( 'title' => 'Home', 'path' => 'demo-home', 'type' => 'page' ),
			array( 'title' => 'Stories', 'path' => '', 'type' => 'stories_archive' ),
			array( 'title' => 'Reviews', 'path' => 'reader-reviews', 'type' => 'page' ),
			array( 'title' => 'Blog', 'path' => 'hero-demo-post', 'type' => 'post' ),
		);
		foreach ( $items as $item ) {
			$url = home_url( '/' );
			if ( 'stories_archive' === $item['type'] ) {
				$url = get_post_type_archive_link( KH_Author_Suite_Short_Stories::POST_TYPE ) ?: home_url( '/stories/' );
			} elseif ( 'post' === $item['type'] ) {
				$post = get_page_by_path( $item['path'], OBJECT, 'post' );
				$url  = $post instanceof WP_Post ? get_permalink( $post ) : home_url( '/' . $item['path'] . '/' );
			} else {
				$page = get_page_by_path( $item['path'], OBJECT, 'page' );
				$url  = $page instanceof WP_Post ? get_permalink( $page ) : home_url( '/' . $item['path'] . '/' );
			}
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'  => $item['title'],
					'menu-item-url'    => $url,
					'menu-item-status' => 'publish',
				)
			);
		}

		$locations = get_theme_mod( 'nav_menu_locations', array() );
		$locations['menu_1'] = (int) $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/**
	 * @return array<string, int|string>
	 */
	private static function import_media(): array {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$map = array();
		$files = array(
			'wrap'   => 'kdp-full-wrap.png',
			'front'  => 'book-front.png',
			'spine'  => 'book-spine.png',
			'back'   => 'book-back.png',
			'hero'   => 'post-hero-wide.png',
			'avatar' => 'author-avatar.png',
			'video'  => 'trailer-demo.mp4',
		);

		foreach ( $files as $key => $file ) {
			$path = self::ASSET_DIR . $file;
			if ( ! is_readable( $path ) ) {
				continue;
			}
			$upload = wp_upload_bits( $file, null, (string) file_get_contents( $path ) );
			if ( ! empty( $upload['error'] ) ) {
				continue;
			}
			$type = wp_check_filetype( $upload['file'] );
			$attachment = array(
				'post_mime_type' => $type['type'] ?: 'application/octet-stream',
				'post_title'     => sanitize_file_name( pathinfo( $file, PATHINFO_FILENAME ) ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			);
			$attach_id = wp_insert_attachment( $attachment, $upload['file'] );
			if ( ! is_wp_error( $attach_id ) && str_starts_with( $type['type'] ?? '', 'image/' ) ) {
				$meta = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
				wp_update_attachment_metadata( $attach_id, $meta );
			}
			$map[ $key ] = array(
				'id'  => (int) $attach_id,
				'url' => (string) $upload['url'],
			);
		}

		return $map;
	}

	/**
	 * @param array<string, array{id:int,url:string}> $media Media map.
	 */
	private static function create_pages( array $media ): void {
		$wrap_url  = $media['wrap']['url'] ?? '';
		$front_url = $media['front']['url'] ?? '';
		$spine_url = $media['spine']['url'] ?? '';
		$back_url  = $media['back']['url'] ?? '';
		$video_url = $media['video']['url'] ?? '';

		$book_block = self::serialize_block(
			'kh-author-suite/book-3d',
			array(
				'mode'        => 'wrap',
				'wrapUrl'     => $wrap_url,
				'wrapAlt'     => 'Demo KDP wrap placeholder',
				'title'       => 'Demo KDP Novel',
				'trimPreset'  => '6x9',
				'pageCount'   => 280,
				'paperType'   => 'cream',
				'flipId'      => 'kh-flip-e2e-wrap',
			)
		);

		$separate_shortcode = sprintf(
			'[kh_book_cover front="%1$s" spine="%2$s" back="%3$s" title="Separate Panels Demo" id="kh-flip-e2e-separate" alt="Demo cover"]',
			esc_url( $front_url ),
			esc_url( $spine_url ),
			esc_url( $back_url )
		);

		self::upsert_page(
			'book-demo',
			'Book Demo',
			$book_block . "\n\n" . $separate_shortcode
		);

		$reviews = <<<'HTML'
<!-- wp:paragraph -->
<p id="top">Aggregate rating summary (click scrolls to reviews below).</p>
<!-- /wp:paragraph -->

[kh_rating_summary rating="4.5" goodreads="4.12" url="#reader-reviews"]

<!-- wp:heading -->
<h2 class="wp-block-heading" id="reader-reviews">Reader reviews</h2>
<!-- /wp:heading -->

[kh_review_carousel id="reader-reviews-carousel" amazon="#demo-amazon" goodreads="#demo-goodreads"]
[kh_review stars="5" name="Casey M." platform="Amazon" url="#demo-amazon"]This opener is short. It ends before a second sentence would appear.[/kh_review]
[kh_review stars="5" name="Jordan L." platform="Goodreads" url="#demo-goodreads"]A crisp pull-quote for testing. Another sentence keeps it readable.[/kh_review]
[kh_review stars="4" name="Riley P." platform="Amazon" url="#demo-amazon"]Carousel item three checks arrow navigation timing.[/kh_review]
[kh_review stars="5" name="Sam T." platform="Goodreads" url="#demo-goodreads"]Item four validates the four and a half second interval.[/kh_review]
[kh_review stars="5" name="Alex Q." platform="Amazon" url="#demo-amazon"]Item five ensures hover pause feels natural during E2E.[/kh_review]
[/kh_review_carousel]
HTML;

		self::upsert_page( 'reader-reviews', 'Reader Reviews', $reviews );

		$trailer_block = self::serialize_block(
			'kh-author-suite/trailer-video',
			array(
				'src'     => $video_url,
				'poster'  => $front_url,
				'title'   => 'Demo Book Trailer',
				'caption' => 'Bundled placeholder video (offline).',
			)
		);
		self::upsert_page( 'book-trailer', 'Book Trailer', $trailer_block );

		$columns = <<<HTML
<!-- wp:columns {"className":"kh-books-series-cols is-style-kh-books-series-cols"} -->
<div class="wp-block-columns kh-books-series-cols is-style-kh-books-series-cols"><!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Series Alpha</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Short blurb.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Read sample</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Series Beta</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Taller column text for baseline tests. Extra line keeps this stack higher than its neighbor without affecting the shared button row alignment on desktop.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">View series</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Series Gamma</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Medium height column.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Preorder</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->
HTML;

		self::upsert_page( 'books-series', 'Books &amp; Series', $columns );

		$long = '<!-- wp:paragraph --><p>Scroll down to exercise sticky header autohide.</p><!-- /wp:paragraph -->';
		for ( $i = 1; $i <= 40; $i++ ) {
			$long .= "\n\n<!-- wp:heading -->\n<h2>Section " . $i . "</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>Filler paragraph " . $i . " with neutral demo text only.</p>\n<!-- /wp:paragraph -->";
		}
		self::upsert_page( 'scroll-lab', 'Scroll Lab', $long );

		$home_id = self::upsert_page(
			'demo-home',
			'KH Demo Home',
			'<!-- wp:paragraph --><p>Local sandbox routes for KH Author Suite E2E.</p><!-- /wp:paragraph --><!-- wp:list --><ul><li><a href="/book-demo/">3D Book Cover</a></li><li><a href="/reader-reviews/">Review Carousel</a></li><li><a href="/book-trailer/">Trailer</a></li><li><a href="/books-series/">Books &amp; Series columns</a></li><li><a href="/scroll-lab/">Scroll lab</a></li><li><a href="/hero-demo-post/">Single post hero</a></li><li><a href="/stories/">Short stories</a></li></ul><!-- /wp:list -->'
		);
		update_option( 'page_on_front', $home_id );
	}

	/**
	 * @param array<string, array{id:int,url:string}> $media Media.
	 */
	private static function create_hero_post( array $media ): void {
		$hero_id = $media['hero']['id'] ?? 0;
		$content = '<!-- wp:paragraph --><p>Body copy below the Blocksy Type 2 hero. Plugin CSS should keep the featured image at its natural aspect ratio.</p><!-- /wp:paragraph -->';
		$post_id = self::upsert_post(
			'hero-demo-post',
			'Hero Demo Post',
			$content,
			'post',
			array(
				'comment_status' => 'open',
				'ping_status'    => 'closed',
			)
		);
		if ( $hero_id > 0 ) {
			set_post_thumbnail( $post_id, $hero_id );
		}
	}

	private static function create_short_stories(): void {
		$standalone = array(
			'slug'    => 'midnight-on-the-dock',
			'title'   => 'Midnight on the Dock',
			'excerpt' => 'A quiet harbor story for the e-reader.',
			'body'    => "<p>The lamps along the pier blinked twice, then held steady. Mara listened to the tide rearrange the pebbles below.</p>\n\n<p>---</p>\n\n<p>When the ferry finally came, it carried only postcards and a single violin case.</p>",
			'order'   => 1,
		);

		$post_id = self::upsert_post(
			$standalone['slug'],
			$standalone['title'],
			$standalone['body'],
			KH_Author_Suite_Short_Stories::POST_TYPE
		);
		if ( $post_id > 0 ) {
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_parent'  => 0,
					'post_excerpt' => $standalone['excerpt'],
					'menu_order'   => $standalone['order'],
					'post_status'  => 'publish',
				)
			);
		}

		$parent_id = self::upsert_post(
			'sphaira',
			'Sphaira',
			'<p>A serialized demo novella with nested chapters for Playground E2E.</p>',
			KH_Author_Suite_Short_Stories::POST_TYPE,
			array(
				'post_parent' => 0,
				'post_excerpt'=> 'Multi-chapter serialized short story.',
				'menu_order'  => 2,
			)
		);

		$chapters = array(
			array(
				'slug'  => 'chapter-one',
				'title' => 'Chapter One: Departure',
				'body'  => '<p>The airship bay hissed as the moorings released. Kira watched the city shrink beneath the cloudline.</p>',
				'order' => 1,
			),
			array(
				'slug'  => 'chapter-two',
				'title' => 'Chapter Two: Drift',
				'body'  => '<p>By midday the horizon was nothing but silver haze. The compass needle spun, then settled on a bearing no chart recognized.</p>',
				'order' => 2,
			),
			array(
				'slug'  => 'chapter-three',
				'title' => 'Chapter Three: Signal',
				'body'  => '<p>A pulse of light answered their lantern code from a reef that was not on any map.</p>',
				'order' => 3,
			),
		);

		if ( $parent_id > 0 ) {
			foreach ( $chapters as $chapter ) {
				$chapter_id = self::upsert_post(
					$chapter['slug'],
					$chapter['title'],
					$chapter['body'],
					KH_Author_Suite_Short_Stories::POST_TYPE,
					array(
						'post_parent' => $parent_id,
					)
				);
				if ( $chapter_id > 0 ) {
					wp_update_post(
						array(
							'ID'         => $chapter_id,
							'menu_order' => $chapter['order'],
						)
					);
				}
			}
		}

		$post_id = self::upsert_post(
			'signal-fire',
			'Signal Fire',
			'<p>On the ridge, the crew kept watch. Their signal fire was small by design, but bright enough to cross the valley.</p>',
			KH_Author_Suite_Short_Stories::POST_TYPE
		);
		if ( $post_id > 0 ) {
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_parent'  => 0,
					'post_excerpt' => 'Standalone top-level story after the serialized parent.',
					'menu_order'   => 3,
				)
			);
		}

		// Published parent whose chapters remain unpublished — exercises admin Reading time.
		$draft_parent_id = self::upsert_post(
			'harbor-drafts',
			'Harbor Drafts',
			'<p>A parent story whose chapters are still unpublished drafts for admin Reading time coverage.</p>',
			KH_Author_Suite_Short_Stories::POST_TYPE,
			array(
				'post_parent'  => 0,
				'post_excerpt' => 'Serialized parent with draft-only chapters.',
				'menu_order'   => 4,
			)
		);

		$draft_chapters = array(
			array(
				'slug'  => 'draft-berth',
				'title' => 'Draft Berth',
				'body'  => '<p>The berth ropes creaked in the fog. Nobody had launched yet, and the harbor still slept.</p><p>Kira counted lanterns until the numbers blurred into the tide.</p>',
				'order' => 1,
			),
			array(
				'slug'  => 'draft-wake',
				'title' => 'Draft Wake',
				'body'  => '<p>Morning broke in thin bands of pewter light. The draft of the hull whispered against the quay as they prepared to cast off.</p><p>Charts stayed rolled; the course was still a secret.</p>',
				'order' => 2,
			),
		);

		if ( $draft_parent_id > 0 ) {
			foreach ( $draft_chapters as $chapter ) {
				$chapter_id = self::upsert_post(
					$chapter['slug'],
					$chapter['title'],
					$chapter['body'],
					KH_Author_Suite_Short_Stories::POST_TYPE,
					array(
						'post_parent' => $draft_parent_id,
						'post_status' => 'draft',
					)
				);
				if ( $chapter_id > 0 ) {
					wp_update_post(
						array(
							'ID'          => $chapter_id,
							'menu_order'  => $chapter['order'],
							'post_status' => 'draft',
						)
					);
					update_post_meta( $chapter_id, KH_Author_Suite_Short_Stories::META_READING_TIME, 10 );
				}
			}
		}
	}

	private static function assign_front_page(): void {
		update_option( 'show_on_front', 'page' );
	}

	private static function flush_rewrites(): void {
		flush_rewrite_rules( false );
	}

	private static function write_url_map(): void {
		$map = array(
			'home'           => home_url( '/' ),
			'bookDemo'       => get_permalink( get_page_by_path( 'book-demo' ) ) ?: home_url( '/book-demo/' ),
			'reviews'        => get_permalink( get_page_by_path( 'reader-reviews' ) ) ?: home_url( '/reader-reviews/' ),
			'trailer'        => get_permalink( get_page_by_path( 'book-trailer' ) ) ?: home_url( '/book-trailer/' ),
			'booksSeries'    => get_permalink( get_page_by_path( 'books-series' ) ) ?: home_url( '/books-series/' ),
			'scrollLab'      => get_permalink( get_page_by_path( 'scroll-lab' ) ) ?: home_url( '/scroll-lab/' ),
			'heroPost'       => get_permalink( get_page_by_path( 'hero-demo-post', OBJECT, 'post' ) ) ?: home_url( '/hero-demo-post/' ),
			'storiesArchive' => get_post_type_archive_link( KH_Author_Suite_Short_Stories::POST_TYPE ) ?: home_url( '/stories/' ),
			'storySingle'    => get_permalink( get_page_by_path( 'midnight-on-the-dock', OBJECT, KH_Author_Suite_Short_Stories::POST_TYPE ) ) ?: home_url( '/stories/midnight-on-the-dock/' ),
			'storySerialized'=> get_permalink( get_page_by_path( 'sphaira', OBJECT, KH_Author_Suite_Short_Stories::POST_TYPE ) ) ?: home_url( '/stories/sphaira/' ),
			'storyChapter1'  => home_url( '/stories/sphaira/chapter-one/' ),
			'storyChapter2'  => home_url( '/stories/sphaira/chapter-two/' ),
			'storyDraftParent' => get_permalink( get_page_by_path( 'harbor-drafts', OBJECT, KH_Author_Suite_Short_Stories::POST_TYPE ) ) ?: home_url( '/stories/harbor-drafts/' ),
			'storyDraftChapter1' => home_url( '/stories/harbor-drafts/draft-berth/' ),
			'settings'       => admin_url( 'options-general.php?page=kh-author-suite' ),
		);
		$path = KH_AUTHOR_SUITE_DIR . 'playground/seed-urls.runtime.json';
		file_put_contents( $path, wp_json_encode( $map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
	}

	/**
	 * @param array<string, mixed> $attrs Block attributes.
	 */
	private static function serialize_block( string $name, array $attrs ): string {
		$json = wp_json_encode( $attrs );
		return sprintf( '<!-- wp:%s %s /-->', $name, $json );
	}

	private static function upsert_page( string $slug, string $title, string $content ): int {
		return self::upsert_post( $slug, $title, $content, 'page' );
	}

	private static function upsert_post( string $slug, string $title, string $content, string $type, array $extra = array() ): int {
		$parent   = isset( $extra['post_parent'] ) ? (int) $extra['post_parent'] : 0;
		$existing = self::find_post_by_slug( $slug, $type, $parent );
		$postarr  = array_merge(
			array(
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $content,
				'post_status'  => 'publish',
				'post_type'    => $type,
			),
			$extra
		);
		if ( $existing instanceof WP_Post ) {
			$postarr['ID'] = $existing->ID;
			$id = wp_update_post( $postarr, true );
		} else {
			$id = wp_insert_post( $postarr, true );
		}
		return is_wp_error( $id ) ? 0 : (int) $id;
	}

	private static function find_post_by_slug( string $slug, string $type, int $parent = 0 ): ?WP_Post {
		$posts = get_posts(
			array(
				'name'           => $slug,
				'post_type'      => $type,
				'post_status'    => 'any',
				'post_parent'    => $parent,
				'posts_per_page' => 1,
			)
		);
		$post = $posts[0] ?? null;
		return $post instanceof WP_Post ? $post : null;
	}
}

KH_Playground_Seed::run();