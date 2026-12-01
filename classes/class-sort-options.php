<?php
/**
 * Registry of sort options for the `sort` URL parameter and the sort block.
 *
 * @package to-search
 */

namespace TO_Search;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sort-option registry and SQL ordering.
 */
final class Sort_Options {

	/**
	 * Query var that carries the sort key to posts_clauses.
	 */
	const QUERY_VAR = 'to_search_sort';

	/**
	 * Resolved options.
	 *
	 * @var array<string,array>|null
	 */
	private static $options = null;

	/**
	 * Hooks the ordering filter.
	 */
	public static function init() {
		add_filter( 'posts_clauses', array( __CLASS__, 'posts_clauses' ), 20, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_route' ) );
	}

	/**
	 * Registers GET /to-search/v1/sort-options for the block editor.
	 */
	public static function register_rest_route() {
		register_rest_route(
			'to-search/v1',
			'/sort-options',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => static function () {
					$out = array();
					foreach ( self::all() as $key => $option ) {
						$out[] = array(
							'key'   => $key,
							'label' => $option['label'],
						);
					}
					return rest_ensure_response( $out );
				},
			)
		);
	}

	/**
	 * Built-in options.
	 *
	 * @return array<string,array>
	 */
	private static function defaults() {
		return array(
			'title-asc'     => array(
				'label'   => __( 'Name A - Z', 'to-search' ),
				'orderby' => 'title',
				'order'   => 'ASC',
			),
			'title-desc'    => array(
				'label'   => __( 'Name Z - A', 'to-search' ),
				'orderby' => 'title',
				'order'   => 'DESC',
			),
			'duration-asc'  => array(
				'label'     => __( 'Duration Low to High', 'to-search' ),
				'orderby'   => 'meta',
				'meta_key'  => 'duration', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_type' => 'NUMERIC',
				'order'     => 'ASC',
			),
			'duration-desc' => array(
				'label'     => __( 'Duration High to Low', 'to-search' ),
				'orderby'   => 'meta',
				'meta_key'  => 'duration', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_type' => 'NUMERIC',
				'order'     => 'DESC',
			),
			'price-asc'     => array(
				'label'     => __( 'Price Low to High', 'to-search' ),
				'orderby'   => 'meta',
				'meta_key'  => 'price', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_type' => 'NUMERIC',
				'order'     => 'ASC',
			),
			'price-desc'    => array(
				'label'     => __( 'Price High to Low', 'to-search' ),
				'orderby'   => 'meta',
				'meta_key'  => 'price', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_type' => 'NUMERIC',
				'order'     => 'DESC',
			),
			'date-desc'     => array(
				'label'   => __( 'Newest first', 'to-search' ),
				'orderby' => 'date',
				'order'   => 'DESC',
			),
		);
	}

	/**
	 * Returns every registered option.
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		if ( null !== self::$options ) {
			return self::$options;
		}

		/**
		 * Filters the sort options.
		 *
		 * Each option is keyed by its URL value (`sort={key}`) and declares:
		 * - label     (string) Default label.
		 * - orderby   (string) 'title', 'date', 'menu_order' or 'meta'.
		 * - meta_key  (string) For 'meta'.
		 * - meta_type (string) 'NUMERIC' or 'CHAR', for 'meta'.
		 * - order     (string) 'ASC' or 'DESC'.
		 *
		 * @param array<string,array> $options Registered options.
		 */
		$options = (array) apply_filters( 'to_search_sort_options', self::defaults() );

		$valid = array();
		foreach ( $options as $key => $option ) {
			$key = sanitize_key( $key );
			if ( '' === $key || empty( $option['orderby'] ) ) {
				continue;
			}
			if ( 'meta' === $option['orderby'] && empty( $option['meta_key'] ) ) {
				continue;
			}
			$option['order']     = ( isset( $option['order'] ) && 'DESC' === strtoupper( $option['order'] ) ) ? 'DESC' : 'ASC';
			$option['meta_type'] = ( isset( $option['meta_type'] ) && 'CHAR' === strtoupper( $option['meta_type'] ) ) ? 'CHAR' : 'NUMERIC';
			$option['label']     = isset( $option['label'] ) ? $option['label'] : $key;
			$valid[ $key ]       = $option;
		}

		if ( did_action( 'init' ) ) {
			self::$options = $valid;
		}

		return $valid;
	}

	/**
	 * Returns one option, or null.
	 *
	 * @param string $key Option key.
	 * @return array|null
	 */
	public static function get( $key ) {
		$options = self::all();
		return ( is_string( $key ) && isset( $options[ $key ] ) ) ? $options[ $key ] : null;
	}

	/**
	 * Replaces ORDER BY for queries that carry a to-search sort key.
	 *
	 * Meta sorts use a correlated subquery rather than a meta_query join, so
	 * posts without the field stay in the results (sorted last) and posts with
	 * duplicate meta rows are not repeated.
	 *
	 * @param array     $clauses SQL clauses.
	 * @param \WP_Query $query   Query.
	 * @return array
	 */
	public static function posts_clauses( $clauses, $query ) {
		$option = self::get( $query->get( self::QUERY_VAR ) );

		if ( null === $option ) {
			return $clauses;
		}

		global $wpdb;

		$order = $option['order'];
		$title = "{$wpdb->posts}.post_title ASC";

		switch ( $option['orderby'] ) {
			case 'title':
				$clauses['orderby'] = "{$wpdb->posts}.post_title {$order}";
				break;

			case 'date':
				$clauses['orderby'] = "{$wpdb->posts}.post_date {$order}, {$title}";
				break;

			case 'menu_order':
				$clauses['orderby'] = "{$wpdb->posts}.menu_order {$order}, {$title}";
				break;

			case 'meta':
				$value = 'NUMERIC' === $option['meta_type'] ? 'tos_pm.meta_value+0' : 'tos_pm.meta_value';
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names and $value are fixed strings.
				$expr = $wpdb->prepare( "(SELECT MIN({$value}) FROM {$wpdb->postmeta} tos_pm WHERE tos_pm.post_id = {$wpdb->posts}.ID AND tos_pm.meta_key = %s AND tos_pm.meta_value <> '')", $option['meta_key'] );

				$clauses['orderby'] = "{$expr} IS NULL ASC, {$expr} {$order}, {$title}";
				break;
		}

		return $clauses;
	}
}
