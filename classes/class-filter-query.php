<?php
/**
 * Applies `filter-*` and `sort` URL parameters to WP_Query.
 *
 * URL contract:
 * - filter-{taxonomy}=slug,slug     public taxonomies only
 * - filter-{field-key}=value,value  keys from Field_Sources only
 * - sort={key}                      keys from Sort_Options only
 *
 * Values within one filter are ORed; separate filters are ANDed. Filters apply
 * to the main query (archives) and to each custom Query Loop that contains a
 * to-search block for that key.
 *
 * @package to-search
 */

namespace TO_Search;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query filtering service.
 */
final class Filter_Query {

	/**
	 * URL parameter prefix.
	 */
	const PREFIX = 'filter-';

	/**
	 * Sort URL parameter.
	 */
	const SORT_PARAM = 'sort';

	/**
	 * Query var that stops this class from touching a query.
	 */
	const SKIP_VAR = 'to_search_skip';

	/**
	 * Block names that filter by a taxonomy or field.
	 */
	const TAXONOMY_BLOCK = 'to-search/taxonomy-filter';
	const FIELD_BLOCK    = 'to-search/field-filter';
	const SORT_BLOCK     = 'to-search/sort';

	/**
	 * Single instance.
	 *
	 * @var Filter_Query|null
	 */
	private static $instance = null;

	/**
	 * Parsed active filters, or null before parsing.
	 *
	 * @var array<string,array>|null
	 */
	private $active = null;

	/**
	 * Main query vars before filtering.
	 *
	 * @var array|null
	 */
	private $main_base_vars = null;

	/**
	 * Keys used by the to-search blocks inside each Query Loop, by queryId.
	 *
	 * @var array<int,array{filters:string[],sort:bool}>
	 */
	private $loop_keys = array();

	/**
	 * Returns the single instance.
	 *
	 * @return Filter_Query
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hooks into WordPress.
	 */
	private function __construct() {
		add_action( 'pre_get_posts', array( $this, 'filter_main_query' ), 20 );
		add_filter( 'query_loop_block_query_vars', array( $this, 'filter_loop_query' ), 10, 3 );
		add_filter( 'render_block_data', array( $this, 'prepare_query_block' ), 10, 1 );
		add_filter( 'pre_render_block', array( $this, 'render_nested_query' ), 10, 3 );
		add_filter( 'render_block_core/query', array( $this, 'keep_client_navigation' ), 20, 2 );
	}

	/**
	 * Keeps Interactivity API client navigation on for Query Loops that hold
	 * to-search blocks.
	 *
	 * Core turns navigation off for the whole page (core/router config
	 * clientNavigationDisabled) when a Query Loop contains any block without
	 * interactivity support, such as a theme card pattern. Filters and
	 * pagination would then reload the page. Server-rendered cards are safe
	 * to swap, so the setting is put back here. Return false from
	 * `to_search_force_client_navigation` if a loop holds blocks with their own
	 * front-end scripts that do not survive a router navigation.
	 *
	 * @param string $content Block HTML.
	 * @param array  $block   Parsed block.
	 * @return string
	 */
	public function keep_client_navigation( $content, $block ) {
		$query_id = isset( $block['attrs']['queryId'] ) ? (int) $block['attrs']['queryId'] : 0;

		if ( ! isset( $this->loop_keys[ $query_id ] ) && empty( $block['attrs']['query']['inherit'] ) ) {
			return $content;
		}

		if ( empty( $block['attrs']['enhancedPagination'] ) || ! $this->has_to_search_block( $block['innerBlocks'] ?? array() ) ) {
			return $content;
		}

		/**
		 * Filters whether to-search keeps client navigation on for a Query Loop.
		 *
		 * @param bool  $force Default true.
		 * @param array $block Parsed core/query block.
		 */
		if ( apply_filters( 'to_search_force_client_navigation', true, $block ) ) {
			wp_interactivity_config( 'core/router', array( 'clientNavigationDisabled' => false ) );
		}

		return $content;
	}

	/**
	 * Whether parsed inner blocks contain any to-search block.
	 *
	 * @param array $blocks Parsed blocks.
	 * @return bool
	 */
	private function has_to_search_block( array $blocks ) {
		$found = array(
			'filters' => array(),
			'sort'    => false,
			'any'     => false,
		);
		$this->collect_keys( $blocks, $found );

		return $found['any'];
	}

	/**
	 * Returns the active, validated filters from the request.
	 *
	 * @return array<string,array{type:string,values:string[]}>
	 */
	public function get_active_filters() {
		if ( null !== $this->active ) {
			return $this->active;
		}

		$active = array();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only public filtering.
		foreach ( $_GET as $param => $raw ) {
			if ( ! is_string( $param ) || 0 !== strpos( $param, self::PREFIX ) ) {
				continue;
			}

			$key    = sanitize_key( substr( $param, strlen( self::PREFIX ) ) );
			$values = $this->split_values( wp_unslash( $raw ) );

			if ( '' === $key || empty( $values ) ) {
				continue;
			}

			$source = Field_Sources::get( $key );
			if ( null !== $source ) {
				$values = Field_Sources::sanitize_values( $source, $values );
				if ( $values ) {
					$active[ $key ] = array(
						'type'   => 'field',
						'values' => $values,
					);
				}
				continue;
			}

			if ( $this->is_filterable_taxonomy( $key ) ) {
				$values = $this->existing_term_slugs( $key, $values );
				if ( $values ) {
					$active[ $key ] = array(
						'type'   => 'taxonomy',
						'values' => $values,
					);
				}
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// Only cache once taxonomies are registered.
		if ( did_action( 'init' ) ) {
			$this->active = $active;
		}

		return $active;
	}

	/**
	 * Returns the active sort key, or null.
	 *
	 * @return string|null
	 */
	public function get_active_sort() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public sorting.
		$key = isset( $_GET[ self::SORT_PARAM ] ) && is_string( $_GET[ self::SORT_PARAM ] ) ? sanitize_key( wp_unslash( $_GET[ self::SORT_PARAM ] ) ) : '';

		return ( '' !== $key && null !== Sort_Options::get( $key ) ) ? $key : null;
	}

	/**
	 * Returns the active values for one key.
	 *
	 * @param string $key Filter key.
	 * @return string[]
	 */
	public function get_active_values( $key ) {
		$active = $this->get_active_filters();
		return isset( $active[ $key ] ) ? $active[ $key ]['values'] : array();
	}

	/**
	 * Whether a taxonomy may be filtered through the URL.
	 *
	 * @param string $taxonomy Taxonomy name.
	 * @return bool
	 */
	public function is_filterable_taxonomy( $taxonomy ) {
		$object = get_taxonomy( $taxonomy );
		return $object && ( $object->public || $object->publicly_queryable );
	}

	/**
	 * Adds the active filters (and optionally the sort) to query vars.
	 *
	 * @param array         $vars        Query vars.
	 * @param string[]|null $only_keys   Keys to apply, or null for all.
	 * @param string|null   $exclude_key Key to leave out (for option counts).
	 * @param bool          $apply_sort  Whether to add the active sort.
	 * @return array
	 */
	public function apply_to_vars( array $vars, $only_keys = null, $exclude_key = null, $apply_sort = true ) {
		$tax_clauses  = array();
		$meta_clauses = array();

		foreach ( $this->get_active_filters() as $key => $filter ) {
			if ( $key === $exclude_key || ( is_array( $only_keys ) && ! in_array( $key, $only_keys, true ) ) ) {
				continue;
			}

			if ( 'taxonomy' === $filter['type'] ) {
				$tax_clauses[] = array(
					'taxonomy' => $key,
					'field'    => 'slug',
					'terms'    => $filter['values'],
					'operator' => 'IN',
				);
			} else {
				$meta_clauses[] = $this->field_clause( Field_Sources::get( $key ), $filter['values'] );
			}
		}

		if ( $tax_clauses ) {
			$vars['tax_query'] = $this->merge_clauses( isset( $vars['tax_query'] ) ? $vars['tax_query'] : array(), $tax_clauses ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		if ( $meta_clauses ) {
			$vars['meta_query'] = $this->merge_clauses( isset( $vars['meta_query'] ) ? $vars['meta_query'] : array(), $meta_clauses ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$sort = $apply_sort ? $this->get_active_sort() : null;
		if ( null !== $sort ) {
			$vars[ Sort_Options::QUERY_VAR ] = $sort;
		}

		return $vars;
	}

	/**
	 * Builds the meta_query clause for a field filter.
	 *
	 * Tour Operator stores relations either as one row per related ID or as
	 * one serialized array per post, so each value matches an exact row or a
	 * quoted entry inside a serialized array.
	 *
	 * @param array    $source Field source.
	 * @param string[] $values Selected values.
	 * @return array
	 */
	private function field_clause( array $source, array $values ) {
		$clause = array(
			'relation' => 'OR',
			array(
				'key'     => $source['meta_key'],
				'value'   => $values,
				'compare' => 'IN',
			),
		);

		foreach ( $values as $value ) {
			$clause[] = array(
				'key'     => $source['meta_key'],
				'value'   => '"' . $value . '"',
				'compare' => 'LIKE',
			);
		}

		return $clause;
	}

	/**
	 * Filters the main query on archive and search pages.
	 *
	 * @param \WP_Query $query Query.
	 */
	public function filter_main_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() || $query->get( self::SKIP_VAR ) ) {
			return;
		}

		// Singular requests (pages holding a custom Query Loop) must still find their post.
		if ( $query->is_singular() || $query->is_404() || $query->is_feed() ) {
			return;
		}

		$this->main_base_vars = $query->query_vars;

		if ( ! $this->get_active_filters() && null === $this->get_active_sort() ) {
			return;
		}

		$vars = $this->apply_to_vars(
			array(
				'tax_query'  => $query->get( 'tax_query' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				'meta_query' => $query->get( 'meta_query' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);

		foreach ( array( 'tax_query', 'meta_query', Sort_Options::QUERY_VAR ) as $var ) {
			if ( ! empty( $vars[ $var ] ) ) {
				$query->set( $var, $vars[ $var ] );
			}
		}
	}

	/**
	 * Filters custom Query Loops that contain to-search blocks.
	 *
	 * @param array     $query Query vars.
	 * @param \WP_Block $block Post Template block.
	 * @return array
	 */
	public function filter_loop_query( $query, $block ) {
		$keys = $this->get_loop_keys( $block );

		if ( null === $keys ) {
			return $query;
		}

		return $this->apply_to_vars( $query, $keys['filters'], null, $keys['sort'] );
	}

	/**
	 * Records the to-search blocks in a Query Loop and turns on enhanced
	 * pagination so the Interactivity API router can swap the results.
	 *
	 * @param array $parsed_block Parsed block.
	 * @return array
	 */
	public function prepare_query_block( $parsed_block ) {
		if ( 'core/query' !== $parsed_block['blockName'] ) {
			return $parsed_block;
		}

		$found = array(
			'filters' => array(),
			'sort'    => false,
			'any'     => false,
		);
		$this->collect_keys( $parsed_block['innerBlocks'], $found );

		if ( ! $found['any'] ) {
			return $parsed_block;
		}

		$query_id = isset( $parsed_block['attrs']['queryId'] ) ? (int) $parsed_block['attrs']['queryId'] : 0;

		$this->loop_keys[ $query_id ] = array(
			'filters' => array_values( array_unique( $found['filters'] ) ),
			'sort'    => $found['sort'],
		);

		if ( ! isset( $parsed_block['attrs']['enhancedPagination'] ) ) {
			$parsed_block['attrs']['enhancedPagination'] = true;
		}

		// Core only adds the router region when the loop has a queryId (theme
		// templates often leave it out).
		if ( ! isset( $parsed_block['attrs']['queryId'] ) ) {
			$parsed_block['attrs']['queryId'] = $query_id;
		}

		return $parsed_block;
	}

	/**
	 * Renders nested Query Loops that hold to-search blocks through
	 * render_block().
	 *
	 * For a nested block, WP_Block reads its attributes (and the queryId it
	 * passes to children) before `render_block_data` runs, so the enhanced
	 * pagination and queryId set in prepare_query_block() would be ignored.
	 * render_block() applies `render_block_data` before building the block.
	 *
	 * @param string|null    $pre          Pre-rendered content.
	 * @param array          $parsed_block Parsed block.
	 * @param \WP_Block|null $parent_block Parent block.
	 * @return string|null
	 */
	public function render_nested_query( $pre, $parsed_block, $parent_block ) {
		if ( null !== $pre || null === $parent_block || 'core/query' !== ( $parsed_block['blockName'] ?? '' ) ) {
			return $pre;
		}

		if ( ! $this->has_to_search_block( $parsed_block['innerBlocks'] ?? array() ) ) {
			return $pre;
		}

		return render_block( $parsed_block );
	}

	/**
	 * Returns the recorded keys for the Query Loop a block belongs to.
	 *
	 * @param \WP_Block $block Any block inside the Query Loop.
	 * @return array{filters:string[],sort:bool}|null
	 */
	public function get_loop_keys( $block ) {
		if ( ! empty( $block->context['query']['inherit'] ) ) {
			return null;
		}

		$query_id = isset( $block->context['queryId'] ) ? (int) $block->context['queryId'] : 0;

		return isset( $this->loop_keys[ $query_id ] ) ? $this->loop_keys[ $query_id ] : null;
	}

	/**
	 * Returns the query vars a to-search block's Query Loop runs, with all
	 * active filters applied except `$exclude_key`. Used for option counts and
	 * the results count.
	 *
	 * @param \WP_Block   $block       Block inside a Query Loop.
	 * @param string|null $exclude_key Filter to leave out.
	 * @param bool        $filtered    False to return the unfiltered base vars.
	 * @return array
	 */
	public function get_block_query_vars( $block, $exclude_key = null, $filtered = true ) {
		if ( ! empty( $block->context['query']['inherit'] ) ) {
			global $wp_query;

			$base = null !== $this->main_base_vars ? $this->main_base_vars : (array) $wp_query->query_vars;
			unset( $base['tax_query'], $base['meta_query'], $base[ Sort_Options::QUERY_VAR ] );

			if ( null !== $this->main_base_vars ) {
				// Keep any tax/meta query the main query had before filtering.
				if ( ! empty( $this->main_base_vars['tax_query'] ) ) {
					$base['tax_query'] = $this->main_base_vars['tax_query']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				}
				if ( ! empty( $this->main_base_vars['meta_query'] ) ) {
					$base['meta_query'] = $this->main_base_vars['meta_query']; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				}
			}

			return $filtered ? $this->apply_to_vars( $base, null, $exclude_key, false ) : $base;
		}

		$base = build_query_vars_from_query_block( $block, 1 );

		if ( ! $filtered ) {
			return $base;
		}

		$keys = $this->get_loop_keys( $block );

		return $this->apply_to_vars( $base, $keys ? $keys['filters'] : array(), $exclude_key, false );
	}

	/**
	 * Builds the URL for a new set of values for one key. Drops the page
	 * number so the results start at page 1.
	 *
	 * @param string    $key    Filter key, or 'sort'.
	 * @param string[]  $values New values (empty to clear).
	 * @param \WP_Block $block Block inside the Query Loop.
	 * @return string
	 */
	public function build_url( $key, array $values, $block ) {
		$param = self::SORT_PARAM === $key ? self::SORT_PARAM : self::PREFIX . $key;
		$url   = remove_query_arg( array( $param, 'paged' ), self::base_url( $block ) );

		if ( $values ) {
			$url = add_query_arg( $param, rawurlencode( implode( ',', $values ) ), $url );
		}

		return $url;
	}

	/**
	 * The current URL without any page number.
	 *
	 * @param \WP_Block $block Block inside the Query Loop.
	 * @return string
	 */
	public static function base_url( $block ) {
		$request = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$url     = home_url( $request );

		// Main query: strip /page/N/.
		$url = preg_replace( '#/page/\d+/?(\?|$)#', '/$1', $url );

		$query_id = isset( $block->context['queryId'] ) ? (int) $block->context['queryId'] : 0;

		return remove_query_arg( array( 'query-' . $query_id . '-page', 'query-page', 'paged' ), $url );
	}

	/**
	 * Splits a raw URL value (comma list or array) into trimmed strings.
	 *
	 * @param mixed $raw Raw value.
	 * @return string[]
	 */
	private function split_values( $raw ) {
		$parts = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
		$out   = array();

		foreach ( $parts as $part ) {
			if ( ! is_scalar( $part ) ) {
				continue;
			}
			foreach ( explode( ',', (string) $part ) as $piece ) {
				$piece = trim( $piece );
				if ( '' !== $piece ) {
					$out[] = $piece;
				}
			}
		}

		return array_slice( array_values( array_unique( $out ) ), 0, 100 );
	}

	/**
	 * Keeps only slugs of terms that exist.
	 *
	 * @param string   $taxonomy Taxonomy.
	 * @param string[] $values   Raw slugs.
	 * @return string[]
	 */
	private function existing_term_slugs( $taxonomy, array $values ) {
		$slugs = array_filter( array_map( 'sanitize_title', $values ) );

		if ( ! $slugs ) {
			return array();
		}

		$found = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'slug'       => $slugs,
				'hide_empty' => false,
				'fields'     => 'slugs',
			)
		);

		return is_wp_error( $found ) ? array() : array_values( array_intersect( $slugs, $found ) );
	}

	/**
	 * ANDs new clauses with an existing tax_query or meta_query.
	 *
	 * @param mixed $existing Existing query array.
	 * @param array $clauses  New clauses.
	 * @return array
	 */
	private function merge_clauses( $existing, array $clauses ) {
		$merged = array( 'relation' => 'AND' );

		if ( is_array( $existing ) && $existing ) {
			$merged[] = $existing;
		}

		return array_merge( $merged, $clauses );
	}

	/**
	 * Walks inner blocks for to-search blocks, without entering nested loops.
	 *
	 * @param array $blocks Parsed blocks.
	 * @param array $found  Collected keys (by reference).
	 */
	private function collect_keys( array $blocks, array &$found ) {
		foreach ( $blocks as $block ) {
			$name = isset( $block['blockName'] ) ? $block['blockName'] : '';

			if ( 'core/query' === $name ) {
				continue;
			}

			if ( 0 === strpos( (string) $name, 'to-search/' ) ) {
				$found['any'] = true;
			}

			if ( self::TAXONOMY_BLOCK === $name && ! empty( $block['attrs']['taxonomy'] ) ) {
				$found['filters'][] = sanitize_key( $block['attrs']['taxonomy'] );
			} elseif ( self::FIELD_BLOCK === $name && ! empty( $block['attrs']['source'] ) ) {
				$found['filters'][] = sanitize_key( $block['attrs']['source'] );
			} elseif ( self::SORT_BLOCK === $name ) {
				$found['sort'] = true;
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$this->collect_keys( $block['innerBlocks'], $found );
			}
		}
	}
}
