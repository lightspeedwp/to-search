<?php
/**
 * FacetWP integration for Tour Operator.
 *
 * Indexes Tour Operator connections (destination titles and depths, prices
 * and durations), renders the destination facet as countries with their
 * regions, and prefixes price sliders with the Tour Operator currency.
 *
 * @package to-search
 */

/**
 * FacetWP integration for Tour Operator.
 */
class LSX_TO_Search_FacetWP {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'facetwp_indexer_row_data', array( $this, 'facetwp_index_row_data' ), 10, 2 );
		add_filter( 'facetwp_index_row', array( $this, 'facetwp_index_row' ), 10, 2 );
		add_filter( 'facetwp_facet_html', array( $this, 'destination_facet_html' ), 10, 2 );
		add_filter( 'facetwp_render_output', array( $this, 'slide_price_to_currencies' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Load the destination facet styles when FacetWP is active.
	 *
	 * Countries and regions are flat checkboxes; these rules hide a region
	 * until its country is ticked.
	 *
	 * @return void
	 */
	public function assets() {
		if ( ! function_exists( 'FWP' ) ) {
			return;
		}

		wp_enqueue_style( 'to-search-destination-facet', LSX_TO_SEARCH_URL . 'assets/css/destination-facet.css', array(), LSX_TO_SEARCH_VER );
	}
	/**
	 *	Alter the rows and include extra facets rows for the continents
	 */
	function facetwp_index_row_data( $rows, $params ) {
		switch ( ( $params['facet']['source'] ?? '' ) ) {
			case 'cf/destination_to_tour':
			case 'cf/destination_to_accommodation':
				$countries = array();

				foreach ( $rows as $r_index => $row ) {

					$parent = wp_get_post_parent_id( $row['facet_value'] );
					$rows[ $r_index ]['parent_id'] = $parent;

					if ( 0 === $parent || '0' === $parent ) {
						if ( ! isset( $countries[ $r_index ] ) ) {
							$countries[ $r_index ] = $row['facet_value'];
						}

						if ( ! empty( tour_operator()->options['display']['enable_search_continent_filter'] ) ) {
							$rows[ $r_index ]['depth'] = 1;
						} else {
							$rows[ $r_index ]['depth'] = 0;
						}
					} else {
						if ( ! empty( tour_operator()->options['display']['enable_search_continent_filter'] ) ) {
							$rows[ $r_index ]['depth'] = 2;
						} else {
							$rows[ $r_index ]['depth'] = 1;
						}
					}
				}
				if ( ! empty( tour_operator()->options['display']['enable_search_continent_filter'] ) ) {
					if ( ! empty( $countries ) ) {
						foreach ( $countries as $row_index => $country ) {
							$continents = wp_get_object_terms( $country, 'continent' );
							$continent_id = 0;

							if ( ! is_wp_error( $continents ) ) {
								$new_row = $params['defaults'];
								if ( ! is_array( $continents ) ) {
									$continents = array( $continents );
								}

								foreach ( $continents as $continent ) {
									$new_row['facet_value'] = $continent->slug;
									$new_row['facet_display_value'] = $continent->name;
									$continent_id = $continent->term_id;
									$new_row['depth'] = 0;
								}
								$rows[] = $new_row;
								$rows[ $row_index ]['parent_id'] = $continent_id;
							}
						}
					}
				}

				break;

			default:
				break;
		}

		return $rows;
	}

	/**
	 * Displays the destination specific settings
	 */
	public function facetwp_index_row( $params, $class ) {
		$custom_field = false;
		$meta_key = false;

		preg_match( '/cf\//', ( $class->facet['source'] ?? '' ), $custom_field );
		preg_match( '/_to_/', ( $class->facet['source'] ?? '' ), $meta_key );

		if ( ! empty( $custom_field ) && ! empty( $meta_key ) ) {

			if ( ( 'cf/destination_to_accommodation' === ( $class->facet['source'] ?? '' ) || 'cf/destination_to_tour' === ( $class->facet['source'] ?? '' ) ) && ! empty( tour_operator()->options['display']['enable_search_continent_filter'] ) && ( '0' === (string) $params['depth'] ) ) {
				$title = '';
			} else {
				$title = get_the_title( $params['facet_value'] );
				if ( '' !== $title ) {
					$params['facet_display_value'] = $title;
				}
				if ( '' === $title && ! empty( $meta_key ) ) {
					$params['facet_value'] = '';
				}
			}
		}

		// If its a price, save the value as a standard number.
		if ( 'cf/price' === ( $class->facet['source'] ?? '' ) ) {
			$params['facet_value'] = preg_replace( '/[^0-9.]/', '', $params['facet_value'] );
			$params['facet_value'] = ltrim( $params['facet_value'], '.' );
			#$params['facet_value'] = number_format( (int) $params['facet_value'], 2 );
			$params['facet_display_value'] = $params['facet_value'];
		}

		// If its a duration, save the value as a standard number.
		if ( 'cf/duration' === ( $class->facet['source'] ?? '' ) ) {
			$params['facet_value'] = preg_replace( '/[^0-9 ]/', '', $params['facet_value'] );
			$params['facet_value'] = trim( $params['facet_value'] );
			$params['facet_value'] = explode( ' ', $params['facet_value'] );
			$params['facet_value'] = $params['facet_value'][0];
			#$params['facet_value'] = (int) $params['facet_value'];
			$params['facet_display_value'] = $params['facet_value'];
		}

		return $params;
	}


	/**
	 * Checks the facet source value and outputs the destination facet HTML if needed.
	 *
	 * @param  string  $output
	 * @param  array   $params
	 * @return string
	 */
	public function destination_facet_html( $output, $params ) {
		$possible_keys = array(
			'cf/destination_to_accommodation',
			'cf/destination_to_tour',
			'cf/destination_to_special',
			'cf/destination_to_activity',
			'cf/destination_to_review',
			'cf/destination_to_vehicle',
		);
		if ( in_array( $params['facet']['source'] ?? '', $possible_keys, true ) ) {
			$output = $this->destination_facet_render( $params );
		}
		return $output;
	}

	/**
	 * Generate the facet HTML
	 */
	public function destination_facet_render( $params ) {
		$facet = $params['facet'];

		$output = '';
		$values = (array) $params['values'];
		$selected_values = (array) $params['selected_values'];
		$soft_limit = empty( $facet['soft_limit'] ) ? 0 : (int) $facet['soft_limit'];
		$countries = array();
		$continents = array();

		$continent_terms = get_terms(
			array(
				'taxonomy' => 'continent',
			)
		);

		if ( ! is_wp_error( $continent_terms ) ) {
			foreach ( $continent_terms as $continent ) {
				$continents[ $continent->term_id ] = $continent->slug;
			}
		}

		//Create a relationship of the facet value and the their depths
		$depths = array();
		$parents = array();
		foreach ( $values as $value ) {
			$depths[ $value['facet_value'] ] = (int) $value['depth'];
			$parents[ $value['facet_value'] ] = (int) $value['parent_id'];
		}

		//Determine the current depth and check if the selected values parents are in the selected array.
		$current_depth = 0;
		$additional_values = array();
		if ( ! empty( $selected_values ) ) {
			foreach ( $selected_values as $selected ) {
				// A selected value can be missing from the values, for example from an old or edited URL.
				$selected_depth = $depths[ $selected ] ?? 0;
				if ( $selected_depth > $current_depth ) {
					$current_depth = $selected_depth;
				}
			}
			$current_depth++;
		}

		if ( ! empty( $additional_values ) ) {
			$selected_values = array_merge( $selected_values, $additional_values );
		}

		// This is where the items are sorted by their depth
		$sorted_values = array();
		$stored = $values;

		//sort the options so
		foreach ( $values as $key => $result ) {
			if ( ! empty( tour_operator()->options['display']['enable_search_continent_filter'] ) ) {
				if ( in_array( $result['facet_value'], $continents ) ) {
					$sorted_values[] = $result;
					$destinations = $this->get_countries( $stored, $result['facet_value'], $continents, '1' );

					if ( ! empty( $destinations ) ) {
						foreach ( $destinations as $destination ) {
							$sorted_values[] = $destination;
						}
					}
				}
			} else {
				if ( '0' === $result['depth'] || 0 === $result['depth'] ) {
					$sorted_values[] = $result;
					$destinations = $this->get_regions( $stored, $result['facet_value'], '1' );

					if ( ! empty( $destinations ) ) {
						foreach ( $destinations as $destination ) {
							$sorted_values[] = $destination;
						}
					}
				}
			}
		}
		$values = $sorted_values;

		$continent_class = '';
		$country_class = '';

		// Run through each value and output the values.
		foreach ( $values as $key => $facet ) {
			$depth_type = '';

			if ( ! empty( tour_operator()->options['display']['enable_search_continent_filter'] ) ) {
				switch ( $facet['depth'] ) {
					case '0':
						$depth_type = '';
						$continent_class = in_array( $facet['facet_value'], $selected_values ) ? $depth_type .= ' continent-checked' : '';
						break;

					case '1':
						$depth_type = 'country' . $continent_class;
						$country_class = in_array( $facet['facet_value'], $selected_values ) ? $depth_type .= ' country-checked' : '';
						break;

					case '2':
						$depth_type = 'region' . $continent_class . $country_class;
						break;
				}
			} else {
				switch ( $facet['depth'] ) {
					case '0':
						$depth_type = 'country continent-checked';
						$country_class = in_array( $facet['facet_value'], $selected_values ) ? $depth_type .= ' country-checked' : '';
						break;

					case '1':
						$depth_type = 'region continent-checked' . $country_class;
						break;
				}
			}

			if ( $facet['depth'] <= $current_depth ) {
				$options[] = $this->format_single_facet( $key, $facet, $selected_values, $depth_type );
			}
		}

		if ( ! empty( $options ) ) {
			$output = implode( '', $options );
		}

		return $output;
	}

	/**
	 * Gets the direct countries from the array.
	 */
	public function get_countries( $values, $parent, $continents, $depth ) {
		$children = array();
		$stored = $values;

		foreach ( $values as $value ) {
			if ( isset( $continents[ $value['parent_id'] ] ) && $continents[ $value['parent_id'] ] === $parent && $value['depth'] === $depth ) {
				$children[] = $value;

				$destinations = $this->get_regions( $stored, $value['facet_value'], '2' );
				if ( ! empty( $destinations ) ) {
					foreach ( $destinations as $destination ) {
						$children[] = $destination;
					}
				}
			}
		}
		return $children;
	}

	/**
	 * Gets the direct regions from the array.
	 */
	public function get_regions( $values, $parent, $depth ) {
		$children = array();
		foreach ( $values as $value ) {
			if ( $value['parent_id'] === $parent && $value['depth'] === $depth ) {
				$children[] = $value;
			}
		}
		return $children;
	}

	public function format_single_facet( $key, $result, $selected_values, $region = '' ) {
		$temp_html = '';

		$selected = in_array( $result['facet_value'], $selected_values ) ? ' checked' : '';
		$selected .= ( 0 == $result['counter'] && '' == $selected ) ? ' disabled' : '';
		$selected .= ' ' . $region;

		$temp_html .= '<div class="facetwp-checkbox' . $selected . '" data-value="' . $result['facet_value'] . '">';
		$temp_html .= $result['facet_display_value'] . ' <span class="facetwp-counter">(' . $result['counter'] . ')</span>';
		$temp_html .= '</div>';

		return $temp_html;
	}

	public function slide_price_to_currencies( $output, $params ) {
		if ( ! empty( $output['settings']['price'] ) ) {
			$currency = '';

			if ( ! empty( tour_operator()->options['general'] ) && is_array( tour_operator()->options['general'] ) ) {
				if ( ! empty( tour_operator()->options['general']['currency'] ) ) {
					$currency = tour_operator()->options['general']['currency'];
					$currency_symbol = apply_filters( 'lsx_to_search_slider_currency', $currency );
					$currency = '<span class="currency-icon ' . mb_strtolower( $currency ) . '">' . $currency_symbol . '</span>';
				}
			}

			if ( ! empty( $currency ) ) {
				$output['settings']['price']['prefix'] = $currency . '<span>';
				$output['settings']['price']['suffix'] = '</span>';
			}
		}

		return $output;
	}
}

new LSX_TO_Search_FacetWP();
