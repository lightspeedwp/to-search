<?php
/**
 * Sort block front end.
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

$to_search_choices = array();
foreach ( (array) ( $attributes['options'] ?? array() ) as $to_search_choice ) {
	$to_search_key    = isset( $to_search_choice['key'] ) ? sanitize_key( $to_search_choice['key'] ) : '';
	$to_search_option = TO_Search\Sort_Options::get( $to_search_key );

	if ( null === $to_search_option ) {
		continue;
	}

	$to_search_choices[ $to_search_key ] = ! empty( $to_search_choice['label'] ) ? $to_search_choice['label'] : $to_search_option['label'];
}

if ( ! $to_search_choices ) {
	return;
}

$to_search_label   = ! empty( $attributes['label'] ) ? $attributes['label'] : __( 'Sort by', 'to-search' );
$to_search_apply   = ! empty( $attributes['applyText'] ) ? $attributes['applyText'] : __( 'Sort', 'to-search' );
$to_search_active  = TO_Search\Filter_Query::instance()->get_active_sort();
$to_search_base    = TO_Search\Filter_Query::base_url( $block );
$to_search_id      = wp_unique_id( 'to-search-sort-' );
$to_search_context = array(
	'param'   => TO_Search\Filter_Query::SORT_PARAM,
	'mode'    => 'dropdown',
	'queryId' => isset( $block->context['queryId'] ) ? (int) $block->context['queryId'] : 0,
	'ready'   => false,
);
?>
<div
	<?php echo get_block_wrapper_attributes( array( 'class' => 'to-search-sort' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core. ?>
	data-wp-interactive="to-search"
	<?php echo wp_interactivity_data_wp_context( $to_search_context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the API. ?>
	data-wp-init="callbacks.init"
>
	<form class="to-search-filter__form" method="get" action="<?php echo esc_url( strtok( $to_search_base, '?' ) ); ?>" data-wp-on--submit="actions.submit">
		<?php TO_Search\Filter_Renderer::hidden_inputs( $to_search_base, TO_Search\Filter_Query::SORT_PARAM ); ?>
		<label class="screen-reader-text" for="<?php echo esc_attr( $to_search_id ); ?>"><?php echo esc_html( $to_search_label ); ?></label>
		<select id="<?php echo esc_attr( $to_search_id ); ?>" class="to-search-filter__select" name="<?php echo esc_attr( TO_Search\Filter_Query::SORT_PARAM ); ?>" data-wp-on--change="actions.change">
			<option value=""><?php echo esc_html( $to_search_label ); ?></option>
			<?php foreach ( $to_search_choices as $to_search_key => $to_search_text ) : ?>
				<option value="<?php echo esc_attr( $to_search_key ); ?>" <?php selected( $to_search_active, $to_search_key ); ?>><?php echo esc_html( $to_search_text ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="to-search-filter__apply wp-element-button" data-wp-bind--hidden="context.ready"><?php echo esc_html( $to_search_apply ); ?></button>
	</form>
</div>
