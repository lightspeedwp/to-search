<?php
/**
 * Registry of custom fields that visitors may filter by.
 *
 * Only keys in this registry are read from `filter-{key}` URL parameters, so
 * a visitor cannot query arbitrary or private post meta.
 *
 * @package to-search
 */

namespace TO_Search;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Field-source registry.
 */
final class Field_Sources {

	/**
	 * Source type: the meta value is the ID of a related post.
	 */
	const TYPE_POST_RELATION = 'post_relation';

	/**
	 * Source type: the meta value is used as-is.
	 */
	const TYPE_META_VALUE = 'meta_value';

	/**
	 * Resolved sources, built on first use.
	 *
	 * @var array<string,array>|null
	 */
	private static $sources = null;

	/**
	 * Hooks the REST route.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_route' ) );
	}

	/**
	 * Built-in Tour Operator sources.
	 *
	 * @return array<string,array>
	 */
	private static function defaults() {
		return array(
			'country'               => array(
				'label'      => __( 'Country', 'to-search' ),
				'meta_key'   => 'destination_to_tour', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'post_types' => array( 'tour' ),
				'type'       => self::TYPE_POST_RELATION,
				'related'    => array(
					'post_type'   => 'destination',
					'post_parent' => 0,
				),
			),
			'accommodation-country' => array(
				'label'      => __( 'Country (accommodation)', 'to-search' ),
				'meta_key'   => 'destination_to_accommodation', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'post_types' => array( 'accommodation' ),
				'type'       => self::TYPE_POST_RELATION,
				'related'    => array(
					'post_type'   => 'destination',
					'post_parent' => 0,
				),
			),
		);
	}

	/**
	 * Returns every valid registered source, keyed by URL key.
	 *
	 * @return array<string,array>
	 */
	public static function all() {
		if ( null !== self::$sources ) {
			return self::$sources;
		}

		/**
		 * Filters the custom fields that the field filter block can use.
		 *
		 * Each source is keyed by its URL key (`filter-{key}`) and declares:
		 * - label      (string)   Editor label.
		 * - meta_key   (string)   Post meta key.
		 * - post_types (string[]) Post types the field belongs to.
		 * - type       (string)   'post_relation' (value is a post ID) or 'meta_value'.
		 * - related    (array)    For post_relation: post_type and optional post_parent of the options.
		 *
		 * @param array<string,array> $sources Registered sources.
		 */
		$sources = (array) apply_filters( 'to_search_field_sources', self::defaults() );

		$valid = array();
		foreach ( $sources as $key => $source ) {
			$key = sanitize_key( $key );

			if ( '' === $key || empty( $source['meta_key'] ) ) {
				continue;
			}

			if ( taxonomy_exists( $key ) ) {
				_doing_it_wrong(
					__METHOD__,
					sprintf(
						/* translators: %s: field source key. */
						esc_html__( 'The field source "%s" has the same name as a taxonomy and was not registered.', 'to-search' ),
						esc_html( $key )
					),
					'2.0.0'
				);
				continue;
			}

			$valid[ $key ] = wp_parse_args(
				$source,
				array(
					'label'      => $key,
					'post_types' => array(),
					'type'       => self::TYPE_META_VALUE,
					'related'    => array(),
				)
			);
		}

		// Only cache once taxonomies exist, so the clash check is reliable.
		if ( did_action( 'init' ) ) {
			self::$sources = $valid;
		}

		return $valid;
	}

	/**
	 * Returns one source, or null when the key is not registered.
	 *
	 * @param string $key Source key.
	 * @return array|null
	 */
	public static function get( $key ) {
		$sources = self::all();
		return isset( $sources[ $key ] ) ? $sources[ $key ] : null;
	}

	/**
	 * Clears the resolved sources (used by tests and late registrations).
	 */
	public static function reset() {
		self::$sources = null;
	}

	/**
	 * Sanitises URL values for a source.
	 *
	 * @param array    $source Source definition.
	 * @param string[] $values Raw values.
	 * @return string[]
	 */
	public static function sanitize_values( array $source, array $values ) {
		$clean = array();

		foreach ( $values as $value ) {
			if ( self::TYPE_POST_RELATION === $source['type'] ) {
				$value = absint( $value );
				if ( $value > 0 ) {
					$clean[] = (string) $value;
				}
			} else {
				$value = sanitize_text_field( $value );
				if ( '' !== $value ) {
					$clean[] = $value;
				}
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Registers GET /to-search/v1/field-sources for the block editor.
	 */
	public static function register_rest_route() {
		register_rest_route(
			'to-search/v1',
			'/field-sources',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'callback'            => static function () {
					$out = array();
					foreach ( self::all() as $key => $source ) {
						$out[] = array(
							'key'        => $key,
							'label'      => $source['label'],
							'post_types' => array_values( (array) $source['post_types'] ),
							'type'       => $source['type'],
							'related'    => (object) $source['related'],
						);
					}
					return rest_ensure_response( $out );
				},
			)
		);
	}
}
