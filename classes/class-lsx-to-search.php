<?php
/**
 * Tour Operator Search main class.
 *
 * Since 2.0.0 the plugin only connects Tour Operator to FacetWP for block
 * themes. The LSX theme integration (search template, pretty search URLs,
 * layout and sidebar hooks, search form shortcode and block, settings tabs,
 * scripts and styles) has been removed.
 *
 * @package to-search
 */

if ( ! class_exists( 'LSX_TO_Search' ) ) {
	/**
	 * Tour Operator Search main class.
	 */
	class LSX_TO_Search {

		/**
		 * The plugin slug, used for the text domain.
		 *
		 * @var string
		 */
		public $plugin_slug = 'to-search';

		/**
		 * Constructor.
		 */
		public function __construct() {
			add_action( 'init', array( $this, 'load_plugin_textdomain' ) );

			// Make Tour Operator the last plugin to load.
			add_action( 'activated_plugin', array( $this, 'activated_plugin' ) );

			require_once LSX_TO_SEARCH_PATH . 'classes/class-lsx-to-search-facetwp.php';
			require_once LSX_TO_SEARCH_PATH . 'classes/class-lsx-to-search-patterns.php';
		}

		/**
		 * Load the plugin text domain for translation.
		 *
		 * @return void
		 */
		public function load_plugin_textdomain() {
			load_plugin_textdomain( 'to-search', false, basename( LSX_TO_SEARCH_PATH ) . '/languages' );
		}

		/**
		 * Make Tour Operator the last plugin to load.
		 *
		 * @return void
		 */
		public function activated_plugin() {
			$plugins = get_option( 'active_plugins' );

			if ( ! is_array( $plugins ) ) {
				return;
			}

			$search = preg_grep( '/.*\/tour-operator\.php/', $plugins );

			foreach ( $search as $key => $path ) {
				array_splice( $plugins, $key, 1 );
				array_push( $plugins, $path );
				update_option( 'active_plugins', $plugins );
			}
		}
	}

	new LSX_TO_Search();
}
