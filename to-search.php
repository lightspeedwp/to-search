<?php
/**
 * Plugin Name: LSX Tour Operator Search
 * Plugin URI:  https://www.lsdev.biz/product/tour-operator-search/
 * Description: Filter, count, sort and paginate Tour Operator Query Loops with blocks, using WP_Query (no search index). The FacetWP/SearchWP integration is deprecated.
 * Version:     2.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Author:      LightSpeed
 * Author URI:  https://www.lsdev.biz/
 * License:     GPL3+
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: to-search
 * Domain Path: /languages/
 *
 * @package to-search
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'LSX_TO_SEARCH_PATH', plugin_dir_path( __FILE__ ) );
define( 'LSX_TO_SEARCH_CORE', __FILE__ );
define( 'LSX_TO_SEARCH_URL', plugin_dir_url( __FILE__ ) );
define( 'LSX_TO_SEARCH_VER', '2.0.0' );

/**
 * WP_Query search filter blocks.
 */
require_once LSX_TO_SEARCH_PATH . 'classes/class-plugin.php';
\TO_Search\Plugin::instance();

/**
 * Deprecated FacetWP/SearchWP integration, loaded only when either plugin is
 * active. Removed in 4.0.0.
 */
require_once LSX_TO_SEARCH_PATH . 'classes/deprecated/class-deprecated-loader.php';
\TO_Search\Deprecated\Loader::init();
