<?php
/**
 * Field Filter block front end.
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

$to_search_source_key = sanitize_key( $attributes['source'] ?? '' );
$to_search_source     = '' !== $to_search_source_key ? TO_Search\Field_Sources::get( $to_search_source_key ) : null;

if ( null === $to_search_source ) {
	return;
}

$to_search_options = TO_Search\Option_Counts::field_options(
	$block,
	$to_search_source_key,
	array(
		'orderBy' => $attributes['orderBy'] ?? 'label',
	)
);

$to_search_html = TO_Search\Filter_Renderer::render(
	$block,
	$attributes,
	$to_search_source_key,
	$to_search_options,
	$to_search_source['label'],
	/* translators: %s: field label, e.g. Country. */
	sprintf( __( 'All %s', 'to-search' ), $to_search_source['label'] )
);

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Filter_Renderer.
echo $to_search_html;
