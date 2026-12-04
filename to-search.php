<?php
/*
 * Plugin Name: Tour Operator Search
 * Plugin URI:  https://www.lsdev.biz/product/tour-operator-search/
 * Description: Connects Tour Operator to FacetWP for block themes: indexes Tour Operator destinations, prices and durations, renders the destination facet, and adds a filter pattern built from your facets.
 * Version:     2.0.0
 * Author:      LightSpeed
 * Author URI:  https://www.lsdev.biz/
 * License:     GPL3+
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: to-search
 * Domain Path: /languages/
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'LSX_TO_SEARCH_PATH', plugin_dir_path( __FILE__ ) );
define( 'LSX_TO_SEARCH_CORE', __FILE__ );
define( 'LSX_TO_SEARCH_URL', plugin_dir_url( __FILE__ ) );
define( 'LSX_TO_SEARCH_VER', '2.0.0' );

require_once LSX_TO_SEARCH_PATH . 'classes/class-lsx-to-search.php';
