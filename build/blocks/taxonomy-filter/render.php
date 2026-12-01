<?php
/**
 * Taxonomy Filter block front end.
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

$to_search_taxonomy = sanitize_key( $attributes['taxonomy'] ?? '' );

if ( '' === $to_search_taxonomy || ! TO_Search\Filter_Query::instance()->is_filterable_taxonomy( $to_search_taxonomy ) ) {
	return;
}

$to_search_tax_object = get_taxonomy( $to_search_taxonomy );

$to_search_options = TO_Search\Option_Counts::taxonomy_options(
	$block,
	$to_search_taxonomy,
	array(
		'orderBy' => $attributes['orderBy'] ?? 'name',
		'include' => $attributes['include'] ?? array(),
		'exclude' => $attributes['exclude'] ?? array(),
	)
);

$to_search_html = TO_Search\Filter_Renderer::render(
	$block,
	$attributes,
	$to_search_taxonomy,
	$to_search_options,
	$to_search_tax_object->labels->singular_name,
	$to_search_tax_object->labels->all_items
);

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Filter_Renderer.
echo $to_search_html;
