<?php
/**
 * Autoload KH Author Suite classes.
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maps KH_Author_Suite_* class names to includes/class-kh-author-suite-*.php files.
 */
class KH_Author_Suite_Autoloader {

	/**
	 * Register the autoloader.
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a matching class file.
	 *
	 * @param string $class Class name.
	 */
	public static function load( string $class ): void {
		$prefix = 'KH_Author_Suite_';
		if ( ! str_starts_with( $class, $prefix ) ) {
			return;
		}

		$slug = strtolower( str_replace( '_', '-', substr( $class, strlen( $prefix ) ) ) );
		$file = KH_AUTHOR_SUITE_DIR . 'includes/class-kh-author-suite-' . $slug . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
