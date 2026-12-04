<?php
/**
 * Block pattern for FacetWP filters in block themes.
 *
 * Registers "Tour Operator Search: Filters", built from the site's own
 * FacetWP facets: the search facet and the selections above, the other
 * filters in a sidebar (each in a Details block) with Reset under them, and
 * a Query Loop of tours with the result count, sort and pager. It needs
 * FacetWP and FacetWP Blocks (the `facetwp/facet` block). Themes style it;
 * the plugin adds no layout CSS.
 *
 * @package to-search
 */

/**
 * Registers the Tour Operator Search filter pattern.
 */
class LSX_TO_Search_Patterns {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// After FacetWP builds its helper and FacetWP Blocks registers its block.
		add_action( 'init', array( $this, 'register' ), 100 );
	}

	/**
	 * Register the pattern category and the filter pattern.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'FWP' ) || ! isset( FWP()->helper ) || ! WP_Block_Type_Registry::get_instance()->is_registered( 'facetwp/facet' ) ) {
			return;
		}

		$facets = FWP()->helper->get_facets();

		if ( empty( $facets ) || ! is_array( $facets ) ) {
			return;
		}

		register_block_pattern_category(
			'to-search',
			array( 'label' => __( 'Tour Operator Search', 'to-search' ) )
		);

		register_block_pattern(
			'to-search/filters',
			array(
				'title'       => __( 'Tour Operator Search: Filters', 'to-search' ),
				'description' => __( 'The search box and selections, a Filters sidebar with your FacetWP facets and Reset, and a paged grid of tours with the result count and sort.', 'to-search' ),
				'categories'  => array( 'to-search' ),
				'keywords'    => array( 'search', 'filters', 'facets', 'facetwp', 'tours' ),
				'content'     => $this->content( $facets ),
			)
		);
	}

	/**
	 * Build the pattern markup from the FacetWP facets.
	 *
	 * @param array<int, array<string, mixed>> $facets FacetWP facets.
	 * @return string
	 */
	public function content( $facets ) {
		$groups = array(
			'search'  => array(),
			'filters' => array(),
			'reset'   => array(),
			'toolbar' => array(),
			'pager'   => array(),
		);

		foreach ( $facets as $facet ) {
			$groups[ $this->group( $facet ) ][] = $facet;
		}

		/**
		 * Filters the post type the pattern's Query Loop lists.
		 *
		 * @param string $post_type Post type. Default 'tour'.
		 */
		$post_type = (string) apply_filters( 'to_search_pattern_post_type', 'tour' );

		$html = '<!-- wp:group ' . serialize_block_attributes(
			array(
				'metadata'  => array( 'name' => __( 'Search filters', 'to-search' ) ),
				'className' => 'to-search-filters',
				'layout'    => array( 'type' => 'constrained' ),
			)
		) . ' --><div class="wp-block-group to-search-filters">';

		// Search box and the active selections.
		$html .= '<!-- wp:group ' . serialize_block_attributes(
			array(
				'className' => 'to-search-filters__search',
				'layout'    => array(
					'type'           => 'flex',
					'flexWrap'       => 'wrap',
					'justifyContent' => 'space-between',
				),
			)
		) . ' --><div class="wp-block-group to-search-filters__search">';
		foreach ( $groups['search'] as $facet ) {
			$html .= $this->facet_block( $facet );
		}
		$html .= '<!-- wp:html --><div class="facetwp-selections"></div><!-- /wp:html -->';
		$html .= '</div><!-- /wp:group -->';

		$html .= '<!-- wp:columns {"className":"to-search-filters__columns"} --><div class="wp-block-columns to-search-filters__columns">';

		// Sidebar: the filters, then Reset.
		$html .= '<!-- wp:column {"width":"25%","className":"to-search-filters__sidebar"} --><div class="wp-block-column to-search-filters__sidebar" style="flex-basis:25%">';
		$html .= '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Filters', 'to-search' ) . '</h2><!-- /wp:heading -->';
		foreach ( $groups['filters'] as $facet ) {
			$label = isset( $facet['label'] ) ? (string) $facet['label'] : (string) $facet['name'];
			$html .= '<!-- wp:details ' . serialize_block_attributes(
				array(
					'name'      => 'to-search-filters',
					'className' => 'to-search-filters__filter',
				)
			) . ' --><details class="wp-block-details to-search-filters__filter" name="to-search-filters"><summary>' . esc_html( $label ) . '</summary>';
			$html .= $this->facet_block( $facet );
			$html .= '</details><!-- /wp:details -->';
		}
		foreach ( $groups['reset'] as $facet ) {
			$html .= $this->facet_block( $facet );
		}
		$html .= '</div><!-- /wp:column -->';

		// Results: count and sort, the tours, the pager.
		$html .= '<!-- wp:column {"width":"75%","className":"to-search-filters__results"} --><div class="wp-block-column to-search-filters__results" style="flex-basis:75%">';
		$html .= '<!-- wp:query ' . serialize_block_attributes(
			array(
				'queryId'       => 120,
				'query'         => array(
					'perPage'  => 12,
					'pages'    => 0,
					'offset'   => 0,
					'postType' => $post_type,
					'order'    => 'asc',
					'orderBy'  => 'title',
					'author'   => '',
					'search'   => '',
					'exclude'  => array(),
					'sticky'   => '',
					'inherit'  => false,
				),
				'enableFacetWP' => true,
			)
		) . ' --><div class="wp-block-query">';

		$html .= '<!-- wp:group ' . serialize_block_attributes(
			array(
				'className' => 'to-search-filters__toolbar',
				'layout'    => array(
					'type'              => 'flex',
					'flexWrap'          => 'wrap',
					'justifyContent'    => 'space-between',
					'verticalAlignment' => 'center',
				),
			)
		) . ' --><div class="wp-block-group to-search-filters__toolbar">';
		foreach ( $groups['toolbar'] as $facet ) {
			$html .= $this->facet_block( $facet );
		}
		$html .= '</div><!-- /wp:group -->';

		$html .= '<!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->';
		$html .= '<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"4/3"} /-->';
		$html .= '<!-- wp:post-title {"level":3,"isLink":true} /-->';
		$html .= '<!-- wp:post-excerpt {"excerptLength":20} /-->';
		$html .= '<!-- /wp:post-template -->';

		$html .= '<!-- wp:query-no-results --><!-- wp:paragraph --><p>' . esc_html__( 'Nothing matches your search. Try another word or fewer filters.', 'to-search' ) . '</p><!-- /wp:paragraph --><!-- /wp:query-no-results -->';

		foreach ( $groups['pager'] as $facet ) {
			$html .= $this->facet_block( $facet );
		}

		$html .= '</div><!-- /wp:query -->';
		$html .= '</div><!-- /wp:column -->';
		$html .= '</div><!-- /wp:columns -->';
		$html .= '</div><!-- /wp:group -->';

		return $html;
	}

	/**
	 * Where a facet goes in the pattern.
	 *
	 * @param array<string, mixed> $facet FacetWP facet.
	 * @return string One of search, filters, reset, toolbar or pager.
	 */
	public function group( $facet ) {
		$type = isset( $facet['type'] ) ? (string) $facet['type'] : '';

		if ( 'search' === $type || 'autocomplete' === $type ) {
			return 'search';
		}

		if ( 'reset' === $type ) {
			return 'reset';
		}

		if ( 'sort' === $type ) {
			return 'toolbar';
		}

		if ( 'pager' === $type ) {
			$pager_type = isset( $facet['pager_type'] ) ? (string) $facet['pager_type'] : '';
			return in_array( $pager_type, array( 'counts', 'per_page' ), true ) ? 'toolbar' : 'pager';
		}

		return 'filters';
	}

	/**
	 * A FacetWP Facet block for a facet.
	 *
	 * @param array<string, mixed> $facet FacetWP facet.
	 * @return string
	 */
	public function facet_block( $facet ) {
		return '<!-- wp:facetwp/facet ' . serialize_block_attributes(
			array(
				'facetName'  => (string) $facet['name'],
				'facetLabel' => isset( $facet['label'] ) ? (string) $facet['label'] : (string) $facet['name'],
				'facetType'  => isset( $facet['type'] ) ? (string) $facet['type'] : '',
			)
		) . ' /-->';
	}
}

new LSX_TO_Search_Patterns();
