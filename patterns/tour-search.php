<?php
/**
 * Pattern: Tour search with filters.
 *
 * A Query Loop for tour archives with filters in a sidebar, a results count
 * and sort above the results, and pagination below. It uses the main query,
 * so on a travel-style archive it lists that style's tours.
 *
 * @package to-search
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'title'       => __( 'Tour search with filters', 'to-search' ),
	'description' => __( 'Tours with Country, Safari Style, Type of Traveller, Time of Year and Budget filters, a results count, sorting and pagination.', 'to-search' ),
	'categories'  => array( 'query', 'to-search' ),
	'blockTypes'  => array( 'core/query' ),
	'content'     => '<!-- wp:query {"queryId":1,"query":{"perPage":12,"pages":0,"offset":0,"postType":"tour","order":"desc","orderBy":"date","inherit":true},"enhancedPagination":true,"align":"wide","layout":{"type":"default"}} -->
<div class="wp-block-query alignwide"><!-- wp:columns {"align":"wide"} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"25%"} -->
<div class="wp-block-column" style="flex-basis:25%"><!-- wp:to-search/field-filter {"source":"country","label":"' . esc_attr__( 'Country', 'to-search' ) . '","limitVisibleItems":true,"visibleItemsNumber":8} /-->

<!-- wp:to-search/taxonomy-filter {"taxonomy":"travel-style","label":"' . esc_attr__( 'Safari Style', 'to-search' ) . '","limitVisibleItems":true,"visibleItemsNumber":6} /-->

<!-- wp:to-search/taxonomy-filter {"taxonomy":"who","label":"' . esc_attr__( 'Type of Traveller', 'to-search' ) . '"} /-->

<!-- wp:to-search/taxonomy-filter {"taxonomy":"when","label":"' . esc_attr__( 'Time of Year', 'to-search' ) . '","orderBy":"term_order","limitVisibleItems":true,"visibleItemsNumber":6} /-->

<!-- wp:to-search/taxonomy-filter {"taxonomy":"budget","label":"' . esc_attr__( 'Budget', 'to-search' ) . '"} /--></div>
<!-- /wp:column -->

<!-- wp:column {"width":"75%"} -->
<div class="wp-block-column" style="flex-basis:75%"><!-- wp:group {"layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group"><!-- wp:to-search/results-count /-->

<!-- wp:to-search/sort /--></div>
<!-- /wp:group -->

<!-- wp:post-template {"layout":{"type":"grid","columnCount":null,"minimumColumnWidth":"16rem"}} -->
<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"4/3"} /-->

<!-- wp:post-title {"level":3,"isLink":true} /-->

<!-- wp:post-excerpt {"excerptLength":20} /-->
<!-- /wp:post-template -->

<!-- wp:query-no-results -->
<!-- wp:paragraph -->
<p>' . esc_html__( 'No trips match these filters. Try removing one.', 'to-search' ) . '</p>
<!-- /wp:paragraph -->
<!-- /wp:query-no-results -->

<!-- wp:to-search/pagination /--></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:query -->',
);
