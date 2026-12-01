<?php
/**
 * Works out the total and page range for the Results Count block.
 *
 * @package to-search
 */

namespace TO_Search;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Result totals for a Query Loop.
 */
final class Results_Count {

	/**
	 * Returns total, lower, upper, page and pages for the block's Query Loop.
	 *
	 * @param \WP_Block $block A block inside the Query Loop.
	 * @return array{total:int,lower:int,upper:int,page:int,pages:int}
	 */
	public static function for_block( $block ) {
		if ( ! empty( $block->context['query']['inherit'] ) ) {
			global $wp_query;

			$total    = (int) $wp_query->found_posts;
			$per_page = (int) $wp_query->get( 'posts_per_page' );
			$page     = max( 1, (int) $wp_query->get( 'paged' ) );
		} else {
			$query_id = isset( $block->context['queryId'] ) ? (int) $block->context['queryId'] : 0;
			$page_key = 'query-' . $query_id . '-page';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only page number.
			$page = isset( $_GET[ $page_key ] ) ? max( 1, absint( $_GET[ $page_key ] ) ) : 1;

			// The same vars the Post Template block runs, including other plugins' filters.
			$vars = apply_filters( 'query_loop_block_query_vars', build_query_vars_from_query_block( $block, $page ), $block, $page );

			$per_page = isset( $vars['posts_per_page'] ) ? (int) $vars['posts_per_page'] : (int) get_option( 'posts_per_page' );
			$offset   = isset( $block->context['query']['offset'] ) ? (int) $block->context['query']['offset'] : 0;

			$count_query = new \WP_Query(
				array_merge(
					$vars,
					array(
						'fields'                 => 'ids',
						'posts_per_page'         => 1,
						'offset'                 => 0,
						'paged'                  => 1,
						'no_found_rows'          => false,
						'update_post_meta_cache' => false,
						'update_post_term_cache' => false,
						Filter_Query::SKIP_VAR   => true,
					)
				)
			);

			$total = max( 0, (int) $count_query->found_posts - $offset );

			// Respect the Query Loop's "max pages" setting.
			$max_pages = isset( $block->context['query']['pages'] ) ? (int) $block->context['query']['pages'] : 0;
			if ( $max_pages > 0 && $per_page > 0 ) {
				$total = min( $total, $max_pages * $per_page );
			}
		}

		if ( $per_page <= 0 ) {
			$per_page = max( 1, $total );
		}

		$pages = $total > 0 ? (int) ceil( $total / $per_page ) : 0;
		$lower = $total > 0 ? ( ( $page - 1 ) * $per_page ) + 1 : 0;
		$upper = min( $total, $page * $per_page );

		return array(
			'total' => $total,
			'lower' => min( $lower, $total ),
			'upper' => $upper,
			'page'  => $page,
			'pages' => $pages,
		);
	}

	/**
	 * Replaces [total], [lower], [upper], [page] and [pages].
	 *
	 * @param string $text   Text with tokens.
	 * @param array  $counts Counts from for_block().
	 * @return string
	 */
	public static function replace_tokens( $text, array $counts ) {
		return strtr(
			(string) $text,
			array(
				'[total]' => number_format_i18n( $counts['total'] ),
				'[lower]' => number_format_i18n( $counts['lower'] ),
				'[upper]' => number_format_i18n( $counts['upper'] ),
				'[page]'  => number_format_i18n( $counts['page'] ),
				'[pages]' => number_format_i18n( $counts['pages'] ),
			)
		);
	}
}
