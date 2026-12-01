<?php
/**
 * Results Count block front end.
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
$to_search_tag    = in_array( $attributes['tagName'] ?? 'p', array( 'p', 'div', 'span', 'h2', 'h3', 'h4' ), true ) ? $attributes['tagName'] : 'p';

if ( 0 === $to_search_counts['total'] ) {
	$to_search_text = $attributes['noneText'] ?? '';
} elseif ( 1 === $to_search_counts['total'] ) {
	$to_search_text = $attributes['singularText'] ?? '';
} else {
	$to_search_text = $attributes['pluralText'] ?? '';
}

$to_search_text = TO_Search\Results_Count::replace_tokens( $to_search_text, $to_search_counts );

printf(
	'<%1$s %2$s role="status" aria-live="polite">%3$s</%1$s>',
	tag_escape( $to_search_tag ),
	get_block_wrapper_attributes( array( 'class' => 'to-search-results-count' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core.
	wp_kses_post( $to_search_text )
);
