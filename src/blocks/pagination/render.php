<?php
/**
 * Search Pagination block front end.
 *
 * Real links (they work without JavaScript); the view module follows them
 * with the Interactivity API router so the page does not reload.
 *
 * @package to-search
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (unused).
 * @var WP_Block $block      Block instance.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$to_search_counts = TO_Search\Results_Count::for_block( $block );

if ( $to_search_counts['pages'] < 2 ) {
	return;
}

$to_search_show_nav = ! isset( $attributes['showPrevNext'] ) || $attributes['showPrevNext'];
$to_search_args     = array(
	'total'     => $to_search_counts['pages'],
	'current'   => $to_search_counts['page'],
	'mid_size'  => isset( $attributes['midSize'] ) ? max( 0, (int) $attributes['midSize'] ) : 2,
	'prev_next' => $to_search_show_nav,
	'prev_text' => esc_html( ! empty( $attributes['prevText'] ) ? $attributes['prevText'] : __( 'Previous page', 'to-search' ) ),
	'next_text' => esc_html( ! empty( $attributes['nextText'] ) ? $attributes['nextText'] : __( 'Next page', 'to-search' ) ),
	'type'      => 'array',
);

if ( empty( $block->context['query']['inherit'] ) ) {
	// Custom loop: core's query-{id}-page parameter, keeping filters and sort.
	$to_search_page_key         = 'query-' . ( isset( $block->context['queryId'] ) ? (int) $block->context['queryId'] : 0 ) . '-page';
	$to_search_args['base']     = esc_url_raw( add_query_arg( $to_search_page_key, '%#%', TO_Search\Filter_Query::base_url( $block ) ) );
	$to_search_args['format']   = '';
	$to_search_args['add_args'] = false;
}

$to_search_links = paginate_links( $to_search_args );

if ( empty( $to_search_links ) ) {
	return;
}

$to_search_html = '';
foreach ( $to_search_links as $to_search_link ) {
	$to_search_tags = new WP_HTML_Tag_Processor( $to_search_link );
	if ( $to_search_tags->next_tag( 'a' ) ) {
		$to_search_tags->set_attribute( 'data-wp-on--click', 'actions.paginate' );
	}
	$to_search_html .= $to_search_tags->get_updated_html();
}

$to_search_label = ! empty( $attributes['label'] ) ? $attributes['label'] : __( 'Pagination', 'to-search' );
?>
<nav
	<?php echo get_block_wrapper_attributes( array( 'class' => 'to-search-pagination' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core. ?>
	aria-label="<?php echo esc_attr( $to_search_label ); ?>"
	data-wp-interactive="to-search"
>
	<?php echo wp_kses_post( $to_search_html ); ?>
</nav>
