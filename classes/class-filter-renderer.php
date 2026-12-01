<?php
/**
 * Shared front-end markup for the taxonomy and field filter blocks.
 *
 * @package to-search
 */

namespace TO_Search;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders a filter as a dropdown, checkbox list or radio list inside a GET
 * form. The form works without JavaScript ("Apply filters"); the view module
 * turns changes into router navigation.
 */
final class Filter_Renderer {

	/**
	 * Allowed display types.
	 */
	const DISPLAY_TYPES = array( 'dropdown', 'checkbox', 'radio' );

	/**
	 * Counter for unique element IDs.
	 *
	 * @var int
	 */
	private static $instance_count = 0;

	/**
	 * Renders a filter.
	 *
	 * @param \WP_Block $block         Block instance.
	 * @param array     $attributes    Block attributes.
	 * @param string    $key           Filter key (taxonomy or field source).
	 * @param array     $options       Options from Option_Counts.
	 * @param string    $default_label Label when the block has none.
	 * @param string    $default_all   "All" text when the block has none.
	 * @return string
	 */
	public static function render( $block, array $attributes, $key, array $options, $default_label, $default_all ) {
		$display = in_array( $attributes['displayType'] ?? '', self::DISPLAY_TYPES, true ) ? $attributes['displayType'] : 'checkbox';

		if ( ! empty( $attributes['hideEmpty'] ) ) {
			$options = array_values(
				array_filter(
					$options,
					static function ( $option ) {
						return $option['count'] > 0 || $option['selected'];
					}
				)
			);
		}

		if ( ! $options ) {
			return '';
		}

		++self::$instance_count;

		$filter     = Filter_Query::instance();
		$param      = Filter_Query::PREFIX . $key;
		$id_base    = 'to-search-' . sanitize_html_class( $key ) . '-' . self::$instance_count;
		$label      = ! empty( $attributes['label'] ) ? $attributes['label'] : $default_label;
		$all_text   = ! empty( $attributes['allItemsText'] ) ? $attributes['allItemsText'] : $default_all;
		$show_count = ! empty( $attributes['showCount'] );
		$show_label = ! isset( $attributes['showLabel'] ) || $attributes['showLabel'];
		$apply_text = ! empty( $attributes['applyText'] ) ? $attributes['applyText'] : __( 'Apply filters', 'to-search' );
		$base_url   = Filter_Query::base_url( $block );

		$limit   = ! empty( $attributes['limitVisibleItems'] ) && 'dropdown' !== $display ? max( 1, (int) ( $attributes['visibleItemsNumber'] ?? 5 ) ) : 0;
		$hidden  = $limit ? max( 0, count( $options ) - $limit ) : 0;
		$expand  = ! empty( $attributes['expandText'] ) ? $attributes['expandText'] : __( '+ Show [number] more', 'to-search' );
		$expand  = str_replace( '[number]', (string) $hidden, $expand );
		$collape = ! empty( $attributes['collapseText'] ) ? $attributes['collapseText'] : __( '- Show less', 'to-search' );

		// Keep a selected option visible even when it is past the limit.
		$has_hidden_selected = false;
		foreach ( $options as $index => $option ) {
			if ( $limit && $index >= $limit && $option['selected'] ) {
				$has_hidden_selected = true;
			}
		}

		$context = array(
			'param'        => $param,
			'mode'         => $display,
			'queryId'      => isset( $block->context['queryId'] ) ? (int) $block->context['queryId'] : 0,
			'isExpanded'   => $has_hidden_selected,
			'expandText'   => $expand,
			'collapseText' => $collape,
			'ready'        => false,
		);

		$wrapper = get_block_wrapper_attributes(
			array(
				'class' => 'to-search-filter to-search-filter--' . $display,
			)
		);

		ob_start();
		?>
		<div
			<?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by get_block_wrapper_attributes(). ?>
			data-wp-interactive="to-search"
			<?php echo wp_interactivity_data_wp_context( $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the API. ?>
			data-wp-init="callbacks.init"
		>
			<form
				class="to-search-filter__form"
				method="get"
				action="<?php echo esc_url( strtok( $base_url, '?' ) ); ?>"
				data-wp-on--submit="actions.submit"
			>
				<?php self::hidden_inputs( $base_url, $param ); ?>

				<?php if ( 'dropdown' === $display ) : ?>
					<?php if ( $show_label ) : ?>
						<label class="to-search-filter__label" for="<?php echo esc_attr( $id_base ); ?>"><?php echo esc_html( $label ); ?></label>
					<?php endif; ?>
					<select
						id="<?php echo esc_attr( $id_base ); ?>"
						class="to-search-filter__select"
						name="<?php echo esc_attr( $param ); ?>"
						<?php echo $show_label ? '' : 'aria-label="' . esc_attr( $label ) . '"'; ?>
						data-wp-on--change="actions.change"
					>
						<option value=""><?php echo esc_html( $all_text ); ?></option>
						<?php foreach ( $options as $option ) : ?>
							<option
								value="<?php echo esc_attr( $option['value'] ); ?>"
								<?php selected( $option['selected'] ); ?>
								<?php disabled( 0 === $option['count'] && ! $option['selected'] ); ?>
							><?php echo esc_html( $option['label'] . ( $show_count ? ' (' . $option['count'] . ')' : '' ) ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<fieldset class="to-search-filter__fieldset">
						<legend class="to-search-filter__label<?php echo $show_label ? '' : ' screen-reader-text'; ?>"><?php echo esc_html( $label ); ?></legend>
						<ul class="to-search-filter__list" role="list">
							<?php if ( 'radio' === $display ) : ?>
								<?php
								$none_selected = ! $filter->get_active_values( $key );
								self::choice( 'radio', $param, $id_base . '-all', '', $all_text, null, $none_selected, false, false );
								?>
							<?php endif; ?>
							<?php
							foreach ( $options as $index => $option ) {
								self::choice(
									$display,
									'checkbox' === $display ? $param . '[]' : $param,
									$id_base . '-' . $index,
									$option['value'],
									$option['label'],
									$show_count ? $option['count'] : null,
									$option['selected'],
									0 === $option['count'] && ! $option['selected'],
									$limit && $index >= $limit
								);
							}
							?>
						</ul>
						<?php if ( $hidden ) : ?>
							<button
								type="button"
								class="to-search-filter__more"
								aria-expanded="<?php echo $has_hidden_selected ? 'true' : 'false'; ?>"
								data-wp-on--click="actions.toggleMore"
								data-wp-bind--aria-expanded="context.isExpanded"
								data-wp-text="state.moreText"
							><?php echo esc_html( $has_hidden_selected ? $collape : $expand ); ?></button>
						<?php endif; ?>
					</fieldset>
				<?php endif; ?>

				<button type="submit" class="to-search-filter__apply wp-element-button" data-wp-bind--hidden="context.ready"><?php echo esc_html( $apply_text ); ?></button>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Outputs one checkbox or radio choice.
	 *
	 * @param string   $type     'checkbox' or 'radio'.
	 * @param string   $name     Input name.
	 * @param string   $id       Input ID.
	 * @param string   $value    Value.
	 * @param string   $label    Label.
	 * @param int|null $count    Count, or null to hide it.
	 * @param bool     $checked  Whether it is selected.
	 * @param bool     $is_empty Whether it has no results.
	 * @param bool     $is_extra Whether it sits past the "show more" limit.
	 */
	private static function choice( $type, $name, $id, $value, $label, $count, $checked, $is_empty, $is_extra ) {
		?>
		<li
			class="to-search-filter__item<?php echo $is_empty ? ' is-empty' : ''; ?>"
			<?php echo $is_extra ? 'data-wp-bind--hidden="!context.isExpanded"' : ''; ?>
			<?php echo $is_extra && ! $checked ? 'hidden' : ''; ?>
		>
			<input
				type="<?php echo esc_attr( $type ); ?>"
				id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( $name ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				<?php checked( $checked ); ?>
				<?php echo $is_empty ? 'aria-disabled="true"' : ''; ?>
				data-wp-on--change="actions.change"
			/>
			<label for="<?php echo esc_attr( $id ); ?>">
				<?php echo esc_html( $label ); ?>
				<?php if ( null !== $count ) : ?>
					<span class="to-search-filter__count">(<?php echo esc_html( (string) $count ); ?>)</span>
				<?php endif; ?>
			</label>
		</li>
		<?php
	}

	/**
	 * Outputs hidden inputs for the other URL parameters, so a no-JS submit
	 * keeps the other filters and the sort.
	 *
	 * @param string $url   Current URL without page number.
	 * @param string $param This filter's parameter.
	 */
	private static function hidden_inputs( $url, $param ) {
		$query = wp_parse_url( $url, PHP_URL_QUERY );
		if ( ! $query ) {
			return;
		}

		wp_parse_str( $query, $vars );

		foreach ( $vars as $name => $value ) {
			if ( $name === $param ) {
				continue;
			}
			if ( is_array( $value ) ) {
				// A previous no-JS submit used name[]; carry it on as a comma list.
				$value = implode( ',', array_filter( $value, 'is_scalar' ) );
			}
			if ( '' === (string) $value ) {
				continue;
			}
			printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $name ), esc_attr( $value ) );
		}
	}
}
