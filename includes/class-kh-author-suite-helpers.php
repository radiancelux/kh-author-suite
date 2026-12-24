<?php
/**
 * Shared helpers for KH Author Suite.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pure-ish helpers used by short stories, the e-reader, and tests.
 */
class KH_Author_Suite_Helpers {

	public const WORDS_PER_MINUTE = 230;

	/**
	 * Count words in HTML or plain text.
	 *
	 * @param string $content Post content.
	 */
	public static function word_count( string $content ): int {
		$text = $content;
		if ( function_exists( 'strip_shortcodes' ) ) {
			$text = strip_shortcodes( $text );
		}
		if ( function_exists( 'wp_strip_all_tags' ) ) {
			$text = wp_strip_all_tags( $text );
		} else {
			$text = trim( preg_replace( '/<[^>]+>/', ' ', $text ) ?? '' );
		}

		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) ?? '' );

		if ( '' === $text ) {
			return 0;
		}

		$parts = preg_split( '/\s+/u', $text );
		return is_array( $parts ) ? count( $parts ) : 0;
	}

	/**
	 * Estimate reading time in whole minutes.
	 *
	 * @param int $words Word count.
	 * @param int $wpm   Words per minute.
	 */
	public static function reading_minutes( int $words, int $wpm = self::WORDS_PER_MINUTE ): int {
		$wpm = max( 1, $wpm );
		if ( $words <= 0 ) {
			return 1;
		}
		return max( 1, (int) round( $words / $wpm ) );
	}

	/**
	 * Convert standalone scene-break paragraphs into styled horizontal rules.
	 *
	 * Matches ---, ***, and * * * after WordPress has wrapped them in <p> tags.
	 * Also matches the em dash WordPress texturize produces from ---.
	 *
	 * @param string $content Filtered post content.
	 */
	public static function format_scene_breaks( string $content ): string {
		$pattern = '/<p(?:\s[^>]*)?>\s*(?:-{3,}|\*{3,}|(?:\*\s+){2,}\*|—|–|&mdash;|&#8212;|&ndash;|&#8211;)\s*<\/p>/iu';
		$result  = preg_replace( $pattern, '<hr class="kh-scene-break" />', $content );
		return is_string( $result ) ? $result : $content;
	}

	/**
	 * Keep the first one or two sentences of a review, verbatim.
	 *
	 * @param string $content Review HTML or text.
	 */
	public static function pull_quote( string $content ): string {
		$text = $content;
		if ( function_exists( 'wp_strip_all_tags' ) ) {
			$text = wp_strip_all_tags( $text );
		} else {
			$text = trim( preg_replace( '/<[^>]+>/', ' ', $text ) ?? '' );
		}
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = trim( preg_replace( '/\s+/u', ' ', $text ) ?? '' );
		if ( '' === $text ) {
			return '';
		}

		$parts = preg_split( '/(?<=[.!?])\s+/u', $text ) ?: array( $text );
		$keep  = array();
		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( '' === $part ) {
				continue;
			}
			$keep[] = $part;
			if ( count( $keep ) >= 2 ) {
				break;
			}
		}

		return implode( ' ', $keep );
	}

	/**
	 * Clamp the carousel interval to a safe range.
	 *
	 * @param mixed $value Raw interval in milliseconds.
	 */
	public static function sanitize_interval( mixed $value ): int {
		$interval = (int) $value;
		if ( $interval < 1500 ) {
			return 1500;
		}
		if ( $interval > 30000 ) {
			return 30000;
		}
		return $interval;
	}

	/**
	 * Sanitize the short-story archive slug.
	 *
	 * @param mixed $value Raw slug.
	 */
	public static function sanitize_slug( mixed $value ): string {
		$slug = is_string( $value ) ? $value : '';
		if ( function_exists( 'sanitize_title' ) ) {
			$slug = sanitize_title( $slug );
		} else {
			$slug = strtolower( trim( preg_replace( '/[^a-z0-9\-]+/i', '-', $slug ) ?? '' ) );
			$slug = trim( $slug, '-' );
		}
		return '' !== $slug ? $slug : 'stories';
	}

	/**
	 * Sanitize a checkbox-like value to 0 or 1.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function sanitize_toggle( mixed $value ): int {
		return empty( $value ) ? 0 : 1;
	}

	/**
	 * Return a filemtime-based version, falling back to the plugin version.
	 *
	 * @param string $relative Path relative to the plugin root.
	 */
	public static function asset_version( string $relative ): string {
		$path = KH_AUTHOR_SUITE_DIR . ltrim( $relative, '/' );
		if ( is_readable( $path ) ) {
			$mtime = filemtime( $path );
			if ( false !== $mtime ) {
				return (string) $mtime;
			}
		}
		return KH_AUTHOR_SUITE_VERSION;
	}

	/**
	 * Build a unique HTML id from a preferred value or a prefix.
	 *
	 * @param string $preferred Preferred id.
	 * @param string $prefix    Fallback prefix.
	 */
	/**
	 * Find the neighbor index in an ordered ID list.
	 *
	 * @param int[] $ordered_ids Ordered post IDs.
	 * @param int   $current_id  Current post ID.
	 * @param bool  $next        True for next, false for previous.
	 */
	public static function adjacent_id_in_list( array $ordered_ids, int $current_id, bool $next ): ?int {
		$index = array_search( $current_id, $ordered_ids, true );
		if ( false === $index ) {
			return null;
		}
		$target = $next ? $index + 1 : $index - 1;
		if ( ! isset( $ordered_ids[ $target ] ) ) {
			return null;
		}
		return (int) $ordered_ids[ $target ];
	}

	public static function unique_id( string $preferred, string $prefix ): string {
		$preferred = preg_replace( '/[^A-Za-z0-9_\-]/', '', $preferred ) ?? '';
		if ( '' !== $preferred ) {
			return $preferred;
		}

		static $i = 0;
		++$i;
		return $prefix . '-' . $i;
	}
}
