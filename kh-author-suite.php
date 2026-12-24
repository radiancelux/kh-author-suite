<?php
/**
 * Plugin Name:       KH Author Suite
 * Plugin URI:        https://github.com/radiancelux/kh-author-suite
 * Description:       Dark-mode Blocksy styling, 3D interactive book covers, a reader review carousel, and an in-browser e-reader for short stories.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            KH Author Suite contributors
 * Author URI:        https://github.com/radiancelux/kh-author-suite
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kh-author-suite
 * Domain Path:       /languages
 *
 * @package KH_Author_Suite
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KH_AUTHOR_SUITE_VERSION', '1.1.0' );
define( 'KH_AUTHOR_SUITE_FILE', __FILE__ );
define( 'KH_AUTHOR_SUITE_DIR', plugin_dir_path( __FILE__ ) );
define( 'KH_AUTHOR_SUITE_URL', plugin_dir_url( __FILE__ ) );
define( 'KH_AUTHOR_SUITE_BASENAME', plugin_basename( __FILE__ ) );

require_once KH_AUTHOR_SUITE_DIR . 'includes/class-kh-author-suite-autoloader.php';
KH_Author_Suite_Autoloader::register();

register_activation_hook( __FILE__, array( 'KH_Author_Suite_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'KH_Author_Suite_Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		KH_Author_Suite_Plugin::instance()->boot();
	}
);
