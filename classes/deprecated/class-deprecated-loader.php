<?php
/**
 * Loads the deprecated FacetWP and SearchWP integration only when one of
 * those plugins is active.
 *
 * @package to-search
 * @deprecated 2.0.0 Replaced by the to-search filter blocks. Removed in 4.0.0.
 */

namespace TO_Search\Deprecated;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Conditional loader for the legacy search code.
 */
final class Loader {

	/**
	 * Version the legacy code was deprecated in.
	 */
	const DEPRECATED_VERSION = '2.0.0';

	/**
	 * Version the legacy code will be removed in.
	 */
	const REMOVAL_VERSION = '4.0.0';

	/**
	 * User meta key that stores a dismissed admin notice.
	 */
	const NOTICE_META_KEY = 'to_search_legacy_notice_dismissed';

	/**
	 * Hooks the loader. Runs after FacetWP and SearchWP have loaded.
	 */
	public static function init() {
		add_action( 'plugins_loaded', array( __CLASS__, 'maybe_load' ), 20 );
	}

	/**
	 * Whether FacetWP or SearchWP is active.
	 *
	 * @return bool
	 */
	public static function legacy_dependency_active() {
		return class_exists( 'FacetWP' )
			|| defined( 'SEARCHWP_VERSION' )
			|| class_exists( 'SWP_Query' )
			|| class_exists( '\SearchWP\SearchWP' );
	}

	/**
	 * Requires the legacy files when needed.
	 */
	public static function maybe_load() {
		/**
		 * Filters whether the deprecated FacetWP/SearchWP code is loaded.
		 *
		 * @param bool $load True when FacetWP or SearchWP is active.
		 */
		$load = (bool) apply_filters( 'to_search_load_legacy', self::legacy_dependency_active() );

		if ( ! $load ) {
			return;
		}

		$dir = LSX_TO_SEARCH_PATH . 'classes/deprecated/';

		require_once $dir . 'class-lsx-to-search.php';
		require_once $dir . 'pluggable.php';
		require_once $dir . 'block-init.php';

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			_deprecated_file(
				'classes/deprecated/class-lsx-to-search.php',
				self::DEPRECATED_VERSION,
				'the to-search filter blocks (taxonomy filter, field filter, results count, sort, pagination)',
				sprintf( 'It will be removed in %s.', self::REMOVAL_VERSION )
			);
		}

		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
		add_action( 'admin_init', array( __CLASS__, 'dismiss_notice' ) );
	}

	/**
	 * Shows a dismissible notice to administrators.
	 */
	public static function admin_notice() {
		if ( ! current_user_can( 'manage_options' ) || get_user_meta( get_current_user_id(), self::NOTICE_META_KEY, true ) ) {
			return;
		}

		$dismiss_url = wp_nonce_url( add_query_arg( 'to-search-dismiss-legacy', '1' ), 'to_search_dismiss_legacy' );
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: 1: deprecated version, 2: removal version. */
					esc_html__( 'Tour Operator Search: the FacetWP and SearchWP integration is deprecated since %1$s and will be removed in %2$s. Use the Tour Operator Search filter blocks inside a Query Loop instead.', 'to-search' ),
					esc_html( self::DEPRECATED_VERSION ),
					esc_html( self::REMOVAL_VERSION )
				);
				?>
				<a href="<?php echo esc_url( $dismiss_url ); ?>"><?php esc_html_e( 'Dismiss', 'to-search' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Stores the dismissal for the current user.
	 */
	public static function dismiss_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified below.
		if ( empty( $_GET['to-search-dismiss-legacy'] ) ) {
			return;
		}

		check_admin_referer( 'to_search_dismiss_legacy' );
		update_user_meta( get_current_user_id(), self::NOTICE_META_KEY, 1 );
		wp_safe_redirect( remove_query_arg( array( 'to-search-dismiss-legacy', '_wpnonce' ) ) );
		exit;
	}
}
