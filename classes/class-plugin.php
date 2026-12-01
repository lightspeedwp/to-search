<?php
/**
 * Main plugin class for the WP_Query search filters.
 *
 * @package to-search
 */

namespace TO_Search;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads the services and registers the blocks built into build/blocks/.
 */
final class Plugin {

	/**
	 * Single instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Returns the single instance, creating it on first call.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks the plugin into WordPress.
	 */
	private function __construct() {
		$dir = LSX_TO_SEARCH_PATH . 'classes/';

		require_once $dir . 'class-field-sources.php';
		require_once $dir . 'class-sort-options.php';
		require_once $dir . 'class-filter-query.php';
		require_once $dir . 'class-option-counts.php';
		require_once $dir . 'class-filter-renderer.php';
		require_once $dir . 'class-results-count.php';

		Field_Sources::init();
		Sort_Options::init();
		Option_Counts::init();
		Filter_Query::instance();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Loads translations from the plugin's languages folder.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'to-search', false, basename( LSX_TO_SEARCH_PATH ) . '/languages' );
	}

	/**
	 * Registers every block found in build/blocks/<name>/block.json.
	 *
	 * Scripts, styles and view script modules come from the block metadata,
	 * so nothing is registered by hand.
	 */
	public function register_blocks() {
		$block_files = glob( LSX_TO_SEARCH_PATH . 'build/blocks/*/block.json' );

		if ( empty( $block_files ) ) {
			return;
		}

		foreach ( $block_files as $block_file ) {
			register_block_type( dirname( $block_file ) );
		}
	}
}
