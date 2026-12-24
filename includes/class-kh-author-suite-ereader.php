<?php
/**
 * In-browser e-reader presentation helpers.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filters story content and body classes for the reading view.
 */
class KH_Author_Suite_Ereader {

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
	 * Hook content filters.
	 */
	public function hooks(): void {
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'the_content', array( $this, 'filter_content' ), 12 );
	}

	/**
	 * Mark short story views for CSS.
	 *
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public function body_class( array $classes ): array {
		if ( is_singular( KH_Author_Suite_Short_Stories::POST_TYPE ) ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && 'toc' === KH_Author_Suite_Short_Stories::single_view_mode( $post ) ) {
				$classes[] = 'kh-story-toc-view';
			} else {
				$classes[] = 'kh-ereader-view';
			}
		}
		if ( is_post_type_archive( KH_Author_Suite_Short_Stories::POST_TYPE ) ) {
			$classes[] = 'kh-stories-archive-view';
		}
		return $classes;
	}

	/**
	 * Style scene breaks in short story content.
	 *
	 * @param string $content Post content.
	 */
	public function filter_content( string $content ): string {
		if ( ! is_singular( KH_Author_Suite_Short_Stories::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		return KH_Author_Suite_Helpers::format_scene_breaks( $content );
	}
}
