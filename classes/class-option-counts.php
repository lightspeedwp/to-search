<?php
/**
 * Builds filter option lists with contextual counts.
 *
 * For a filter X the count of each option is the number of distinct posts
 * that match every active filter except X, plus that option. Options are the
 * values used by the Query Loop's unfiltered results, so terms used only by
 * other post types never show. No index table is used.
 *
 * @package to-search
 */

namespace TO_Search;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Option lists and counts.
 */
final class Option_Counts {

	/**
	 * Option that versions the transient cache.
	 */
	const CACHE_VERSION_OPTION = 'to_search_cache_version';

	/**
	 * Per-request cache of post ID lists.
	 *
	 * @var array<string,int[]>
	 */
	private static $ids_cache = array();

	/**
	 * Hooks cache invalidation.
	 */
	public static function init() {
		add_action( 'save_post', array( __CLASS__, 'bump_cache_version' ) );
		add_action( 'deleted_post', array( __CLASS__, 'bump_cache_version' ) );
		add_action( 'set_object_terms', array( __CLASS__, 'bump_cache_version' ) );
		add_action( 'edited_term', array( __CLASS__, 'bump_cache_version' ) );
		add_action( 'delete_term', array( __CLASS__, 'bump_cache_version' ) );
		add_action( 'added_post_meta', array( __CLASS__, 'maybe_bump_for_meta' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'maybe_bump_for_meta' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'maybe_bump_for_meta' ), 10, 3 );
	}

	/**
	 * Invalidates cached option lists.
	 */
	public static function bump_cache_version() {
		update_option( self::CACHE_VERSION_OPTION, time() . wp_rand( 100, 999 ), false );
	}

	/**
	 * Invalidates the cache when a registered field changes.
	 *
	 * @param mixed  $meta_ids  Meta ID(s).
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 */
	public static function maybe_bump_for_meta( $meta_ids, $object_id, $meta_key ) {
		foreach ( Field_Sources::all() as $source ) {
			if ( $source['meta_key'] === $meta_key ) {
				self::bump_cache_version();
				return;
			}
		}
	}

	/**
	 * Returns the options for a taxonomy filter.
	 *
	 * @param \WP_Block $block    The filter block.
	 * @param string    $taxonomy Taxonomy name.
	 * @param array     $args     orderBy, include, exclude.
	 * @return array<int,array{value:string,label:string,count:int,selected:bool}>
	 */
	public static function taxonomy_options( $block, $taxonomy, array $args = array() ) {
		$filter = Filter_Query::instance();
		$base   = self::base_counts( $block, 'taxonomy', $taxonomy );

		if ( ! $base ) {
			return array();
		}

		$term_args = array(
			'taxonomy'   => $taxonomy,
			'include'    => array_map( 'intval', array_keys( $base ) ),
			'hide_empty' => false,
		);

		switch ( isset( $args['orderBy'] ) ? $args['orderBy'] : 'name' ) {
			case 'slug':
				$term_args['orderby'] = 'slug';
				break;
			case 'term_order':
				// Most TO taxonomies have no term_order column; term ID keeps creation order.
				$term_args['orderby'] = 'term_id';
				break;
			case 'count':
				$term_args['orderby'] = 'include';
				arsort( $base );
				$term_args['include'] = array_map( 'intval', array_keys( $base ) );
				break;
			default:
				$term_args['orderby'] = 'name';
		}

		if ( ! empty( $args['include'] ) ) {
			$term_args['include'] = array_values( array_intersect( $term_args['include'], array_map( 'intval', (array) $args['include'] ) ) );
		}
		if ( ! empty( $args['exclude'] ) ) {
			$term_args['exclude'] = array_map( 'intval', (array) $args['exclude'] );
		}

		if ( empty( $term_args['include'] ) ) {
			return array();
		}

		$terms = get_terms( $term_args );
		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$counts   = self::contextual_counts( $block, 'taxonomy', $taxonomy );
		$selected = $filter->get_active_values( $taxonomy );
		$options  = array();

		foreach ( $terms as $term ) {
			$options[] = array(
				'value'    => $term->slug,
				'label'    => html_entity_decode( $term->name, ENT_QUOTES, get_bloginfo( 'charset' ) ),
				'count'    => isset( $counts[ $term->term_id ] ) ? (int) $counts[ $term->term_id ] : 0,
				'selected' => in_array( $term->slug, $selected, true ),
				'id'       => (int) $term->term_id,
			);
		}

		return $options;
	}

	/**
	 * Returns the options for a field filter.
	 *
	 * @param \WP_Block $block      The filter block.
	 * @param string    $source_key Field source key.
	 * @param array     $args       orderBy.
	 * @return array<int,array{value:string,label:string,count:int,selected:bool}>
	 */
	public static function field_options( $block, $source_key, array $args = array() ) {
		$source = Field_Sources::get( $source_key );
		if ( null === $source ) {
			return array();
		}

		$base = self::base_counts( $block, 'field', $source_key );
		if ( ! $base ) {
			return array();
		}

		$order_by = isset( $args['orderBy'] ) ? $args['orderBy'] : 'label';
		$counts   = self::contextual_counts( $block, 'field', $source_key );
		$selected = Filter_Query::instance()->get_active_values( $source_key );
		$options  = array();

		if ( Field_Sources::TYPE_POST_RELATION === $source['type'] ) {
			$query = array(
				'post_type'        => isset( $source['related']['post_type'] ) ? $source['related']['post_type'] : 'any',
				'post_status'      => 'publish',
				'post__in'         => array_map( 'intval', array_keys( $base ) ),
				'posts_per_page'   => -1,
				'orderby'          => 'menu_order' === $order_by ? array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				) : 'title',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			);
			if ( isset( $source['related']['post_parent'] ) ) {
				$query['post_parent'] = (int) $source['related']['post_parent'];
			}

			foreach ( get_posts( $query ) as $post ) {
				$value     = (string) $post->ID;
				$options[] = array(
					'value'    => $value,
					'label'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES, get_bloginfo( 'charset' ) ),
					'count'    => isset( $counts[ $value ] ) ? (int) $counts[ $value ] : 0,
					'selected' => in_array( $value, $selected, true ),
					'id'       => (int) $post->ID,
				);
			}
		} else {
			foreach ( array_keys( $base ) as $value ) {
				$value = (string) $value;
				/**
				 * Filters the label of a meta_value field option.
				 *
				 * @param string $label      Default label (the stored value).
				 * @param string $value      Stored value.
				 * @param string $source_key Field source key.
				 */
				$label     = apply_filters( 'to_search_field_option_label', $value, $value, $source_key );
				$options[] = array(
					'value'    => $value,
					'label'    => (string) $label,
					'count'    => isset( $counts[ $value ] ) ? (int) $counts[ $value ] : 0,
					'selected' => in_array( $value, $selected, true ),
					'id'       => 0,
				);
			}
			usort(
				$options,
				static function ( $a, $b ) {
					return strnatcasecmp( $a['label'], $b['label'] );
				}
			);
		}

		if ( 'count' === $order_by ) {
			usort(
				$options,
				static function ( $a, $b ) {
					return $b['count'] <=> $a['count'];
				}
			);
		}

		return $options;
	}

	/**
	 * Counts in the unfiltered Query Loop results (cached in a transient).
	 *
	 * @param \WP_Block $block Filter block.
	 * @param string    $type  'taxonomy' or 'field'.
	 * @param string    $key   Taxonomy or source key.
	 * @return array<string,int>
	 */
	private static function base_counts( $block, $type, $key ) {
		$vars      = Filter_Query::instance()->get_block_query_vars( $block, null, false );
		$cache_key = 'to_search_opts_' . md5( wp_json_encode( array( get_option( self::CACHE_VERSION_OPTION, '0' ), $type, $key, self::normalise_vars( $vars ) ) ) );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$counts = self::count_values( $type, $key, self::get_ids( $vars ) );
		set_transient( $cache_key, $counts, DAY_IN_SECONDS );

		return $counts;
	}

	/**
	 * Counts with every other active filter applied.
	 *
	 * @param \WP_Block $block Filter block.
	 * @param string    $type  'taxonomy' or 'field'.
	 * @param string    $key   Taxonomy or source key.
	 * @return array<string,int>
	 */
	private static function contextual_counts( $block, $type, $key ) {
		$filter = Filter_Query::instance();
		$others = array_diff_key( $filter->get_active_filters(), array( $key => true ) );

		// No other filter: the base counts are already contextual.
		if ( ! $others ) {
			return self::base_counts( $block, $type, $key );
		}

		/**
		 * Filters whether contextual counts are calculated. Return false on
		 * large sites to show unfiltered counts instead.
		 *
		 * @param bool   $enabled Default true.
		 * @param string $key     Filter key.
		 */
		if ( ! apply_filters( 'to_search_option_counts', true, $key ) ) {
			return self::base_counts( $block, $type, $key );
		}

		return self::count_values( $type, $key, self::get_ids( $filter->get_block_query_vars( $block, $key ) ) );
	}

	/**
	 * Counts distinct posts per term or meta value among the given IDs.
	 *
	 * @param string $type 'taxonomy' or 'field'.
	 * @param string $key  Taxonomy or source key.
	 * @param int[]  $ids  Post IDs.
	 * @return array<string,int>
	 */
	private static function count_values( $type, $key, array $ids ) {
		if ( ! $ids ) {
			return array();
		}

		global $wpdb;

		$id_list = implode( ',', array_map( 'intval', $ids ) );
		$counts  = array();

		if ( 'taxonomy' === $type ) {
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- $id_list is integers only.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT tt.term_id AS v, COUNT(DISTINCT tr.object_id) AS c
					FROM {$wpdb->term_relationships} tr
					INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
					WHERE tt.taxonomy = %s AND tr.object_id IN ({$id_list})
					GROUP BY tt.term_id",
					$key
				)
			);
		} else {
			$source = Field_Sources::get( $key );
			$rows   = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT DISTINCT post_id, meta_value
					FROM {$wpdb->postmeta}
					WHERE meta_key = %s AND post_id IN ({$id_list}) AND meta_value <> ''",
					$source['meta_key']
				)
			);
			// phpcs:enable

			// Values may be one row each or a serialized array per post.
			$per_post = array();
			foreach ( (array) $rows as $row ) {
				foreach ( (array) maybe_unserialize( $row->meta_value ) as $value ) {
					if ( is_scalar( $value ) && '' !== (string) $value ) {
						$per_post[ (string) $value ][ (int) $row->post_id ] = true;
					}
				}
			}

			foreach ( $per_post as $value => $posts ) {
				$counts[ (string) $value ] = count( $posts );
			}

			return $counts;
		}

		foreach ( (array) $rows as $row ) {
			$counts[ (string) $row->v ] = (int) $row->c;
		}

		return $counts;
	}

	/**
	 * Runs a query for post IDs only (cached for the request).
	 *
	 * @param array $vars Query vars.
	 * @return int[]
	 */
	private static function get_ids( array $vars ) {
		$vars = self::normalise_vars( $vars );
		$hash = md5( wp_json_encode( $vars ) );

		if ( ! isset( self::$ids_cache[ $hash ] ) ) {
			$query                    = new \WP_Query( $vars );
			self::$ids_cache[ $hash ] = array_map( 'intval', $query->posts );
		}

		return self::$ids_cache[ $hash ];
	}

	/**
	 * Turns Query Loop vars into an all-results, IDs-only query.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	private static function normalise_vars( array $vars ) {
		unset(
			$vars['paged'],
			$vars['page'],
			$vars['offset'],
			$vars['posts_per_page'],
			$vars['nopaging'],
			$vars['orderby'],
			$vars['order'],
			$vars[ Sort_Options::QUERY_VAR ],
			$vars['fields'],
			$vars['cache_results'],
			$vars['update_post_meta_cache'],
			$vars['update_post_term_cache']
		);

		// Drop empty WP_Query defaults so equal queries hash the same.
		$vars = array_filter(
			$vars,
			static function ( $value ) {
				return '' !== $value && array() !== $value && null !== $value;
			}
		);

		ksort( $vars );

		return array_merge(
			$vars,
			array(
				'fields'                 => 'ids',
				'posts_per_page'         => -1,
				'nopaging'               => true,
				'no_found_rows'          => true,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'ignore_sticky_posts'    => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'suppress_filters'       => false,
				Filter_Query::SKIP_VAR   => true,
			)
		);
	}
}
