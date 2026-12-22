<?php
/**
 * Admin UI for Fixora Autoload Guard: Tools -> Autoload Guard.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fixoaugu_Admin {

	/**
	 * Register the Tools submenu page.
	 */
	public static function register_menu() {
		$hook = add_management_page(
			__( 'Autoload Guard', 'fixora-autoload-guard' ),
			__( 'Autoload Guard', 'fixora-autoload-guard' ),
			'manage_options',
			'fixoaugu-autoload-guard',
			array( __CLASS__, 'render_page' )
		);

		add_action( 'load-' . $hook, array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Add a "Scan now" link on the plugins list.
	 *
	 * @param string[] $links Existing action links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$url     = admin_url( 'tools.php?page=fixoaugu-autoload-guard' );
		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Scan now', 'fixora-autoload-guard' ) . '</a>';
		return $links;
	}

	/**
	 * Load the admin stylesheet on our page only.
	 */
	public static function enqueue_assets() {
		wp_enqueue_style(
			'fixoaugu-admin',
			FIXOAUGU_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			FIXOAUGU_VERSION
		);
	}

	/**
	 * Handle toggle + cleanup actions. Runs on admin_init.
	 */
	public static function handle_actions() {
		if ( ! isset( $_GET['fixoaugu_action'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		check_admin_referer( 'fixoaugu_actions' );
		$action = sanitize_key( wp_unslash( $_GET['fixoaugu_action'] ) );

		$msg = 'noop';

		if ( 'toggle' === $action && isset( $_GET['fixoaugu_option'], $_GET['fixoaugu_enable'] ) ) {
			$option = sanitize_text_field( wp_unslash( $_GET['fixoaugu_option'] ) );
			$enable = '1' === sanitize_key( wp_unslash( $_GET['fixoaugu_enable'] ) );

			if ( Fixoaugu_Scanner::set_autoload( $option, $enable ) ) {
				$msg = $enable ? 'autoload-on' : 'autoload-off';
			} else {
				$msg = 'toggle-failed';
			}
		} elseif ( 'clean_transients' === $action ) {
			$deleted = Fixoaugu_Scanner::delete_expired_transients();
			$msg     = 'cleaned-' . (int) $deleted;
		}

		wp_safe_redirect(
			add_query_arg(
				'fixoaugu_msg',
				$msg,
				remove_query_arg( array( 'fixoaugu_action', 'fixoaugu_option', 'fixoaugu_enable', '_wpnonce' ) )
			)
		);
		exit;
	}

	/**
	 * Render the Tools -> Autoload Guard page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'fixora-autoload-guard' ) );
		}

		$stats     = Fixoaugu_Scanner::get_stats();
		$top       = Fixoaugu_Scanner::get_top_options( 100 );
		$expired   = Fixoaugu_Scanner::get_expired_transients( 500 );
		$junk      = count( $expired['transients'] ) + count( $expired['site_transients'] );
		$base_url  = admin_url( 'tools.php?page=fixoaugu-autoload-guard' );

		self::render_notices();

		$size   = $stats['total_size'];
		$status = 'good';
		$label  = __( 'Healthy', 'fixora-autoload-guard' );

		if ( $size >= FIXOAUGU_THRESHOLD_CRITICAL ) {
			$status = 'critical';
			$label  = __( 'Overloaded', 'fixora-autoload-guard' );
		} elseif ( $size >= FIXOAUGU_THRESHOLD_WARNING ) {
			$status = 'warning';
			$label  = __( 'Getting heavy', 'fixora-autoload-guard' );
		}

		$pct = min( 100, (int) round( ( $size / FIXOAUGU_THRESHOLD_CRITICAL ) * 100 ) );
		?>
		<div class="wrap fixoaugu-wrap">
			<h1><?php esc_html_e( 'Autoload Guard', 'fixora-autoload-guard' ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Every autoloaded option is loaded into memory on each page view. Keep this number small and your whole site gets faster.', 'fixora-autoload-guard' ); ?>
			</p>

			<div class="fixoaugu-cards">
				<div class="fixoaugu-card">
					<h2><?php esc_html_e( 'Autoloaded data', 'fixora-autoload-guard' ); ?></h2>
					<p class="fixoaugu-big"><?php echo esc_html( size_format( $size ) ); ?></p>
					<p>
						<span class="fixoaugu-badge fixoaugu-badge-<?php echo esc_attr( $status ); ?>"><?php echo esc_html( $label ); ?></span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: number of options */
								_n( '%s option', '%s options', $stats['total_options'], 'fixora-autoload-guard' ),
								number_format_i18n( $stats['total_options'] )
							)
						);
						?>
					</p>
					<div class="fixoaugu-meter" role="img" aria-label="<?php esc_attr_e( 'Autoload size versus the 800 KB warning threshold', 'fixora-autoload-guard' ); ?>">
						<div class="fixoaugu-meter-fill fixoaugu-meter-<?php echo esc_attr( $status ); ?>" style="width: <?php echo esc_attr( $pct ); ?>%;"></div>
					</div>
					<p class="description">
						<?php esc_html_e( 'Site Health starts warning around 800 KB of autoloaded data.', 'fixora-autoload-guard' ); ?>
					</p>
				</div>

				<div class="fixoaugu-card">
					<h2><?php esc_html_e( 'Expired transients', 'fixora-autoload-guard' ); ?></h2>
					<p class="fixoaugu-big"><?php echo esc_html( number_format_i18n( $junk ) ); ?></p>
					<p><?php esc_html_e( 'Expired cache entries still sitting in your database.', 'fixora-autoload-guard' ); ?></p>
					<?php if ( $junk > 0 ) : ?>
						<a class="button button-primary"
						   href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'fixoaugu_action', 'clean_transients', $base_url ), 'fixoaugu_actions' ) ); ?>"
						   onclick="return confirm('<?php echo esc_js( __( 'Delete all expired transients? This cannot be undone.', 'fixora-autoload-guard' ) ); ?>');">
							<?php esc_html_e( 'Delete expired transients', 'fixora-autoload-guard' ); ?>
						</a>
					<?php else : ?>
						<p><span class="fixoaugu-badge fixoaugu-badge-good"><?php esc_html_e( 'Clean', 'fixora-autoload-guard' ); ?></span></p>
					<?php endif; ?>
				</div>
			</div>

			<h2><?php esc_html_e( 'Largest options', 'fixora-autoload-guard' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Switch off autoload for options your site does not need on every page. Options stay in the list either way, so you can always switch them back on. Core options are protected and cannot be changed.', 'fixora-autoload-guard' ); ?>
			</p>

			<table class="widefat striped fixoaugu-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Option', 'fixora-autoload-guard' ); ?></th>
						<th><?php esc_html_e( 'Size', 'fixora-autoload-guard' ); ?></th>
						<th><?php esc_html_e( 'Type', 'fixora-autoload-guard' ); ?></th>
						<th><?php esc_html_e( 'Autoload', 'fixora-autoload-guard' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $top as $row ) : ?>
						<?php
						$option_name = $row['option_name'];
						$protected   = Fixoaugu_Scanner::is_protected( $option_name );
						$is_on       = in_array( $row['autoload'], Fixoaugu_Scanner::AUTOLOAD_ON_VALUES, true );
						?>
						<tr>
							<td><code><?php echo esc_html( $option_name ); ?></code></td>
							<td><?php echo esc_html( size_format( (int) $row['option_size'] ) ); ?></td>
							<td><?php echo esc_html( Fixoaugu_Scanner::guess_type( $option_name ) ); ?></td>
							<td>
								<?php if ( $protected ) : ?>
									<span class="fixoaugu-badge fixoaugu-badge-muted" title="<?php esc_attr_e( 'Core option: kept autoloaded for safety.', 'fixora-autoload-guard' ); ?>">
										<?php esc_html_e( 'Protected', 'fixora-autoload-guard' ); ?>
									</span>
								<?php elseif ( $is_on ) : ?>
									<span class="fixoaugu-badge fixoaugu-badge-warning"><?php esc_html_e( 'On', 'fixora-autoload-guard' ); ?></span>
									<a class="button button-small"
									   href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'fixoaugu_action' => 'toggle', 'fixoaugu_option' => $option_name, 'fixoaugu_enable' => '0' ), $base_url ), 'fixoaugu_actions' ) ); ?>">
										<?php esc_html_e( 'Switch off', 'fixora-autoload-guard' ); ?>
									</a>
								<?php else : ?>
									<span class="fixoaugu-badge fixoaugu-badge-good"><?php esc_html_e( 'Off', 'fixora-autoload-guard' ); ?></span>
									<a class="button button-small"
									   href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'fixoaugu_action' => 'toggle', 'fixoaugu_option' => $option_name, 'fixoaugu_enable' => '1' ), $base_url ), 'fixoaugu_actions' ) ); ?>">
										<?php esc_html_e( 'Switch on', 'fixora-autoload-guard' ); ?>
									</a>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">
				<?php esc_html_e( 'Showing the 100 largest options. Switching autoload off never deletes data — the option is still available when requested.', 'fixora-autoload-guard' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Show result notices after an action redirect.
	 */
	private static function render_notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only status flag set by our own redirect after a nonce-checked action; it only selects which notice text to show.
		if ( ! isset( $_GET['fixoaugu_msg'] ) ) {
			return;
		}

		$msg   = sanitize_key( wp_unslash( $_GET['fixoaugu_msg'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$type  = 'success';
		$text  = '';

		switch ( true ) {
			case 'autoload-off' === $msg:
				$text = __( 'Autoload switched off. That option will no longer load on every page view.', 'fixora-autoload-guard' );
				break;
			case 'autoload-on' === $msg:
				$text = __( 'Autoload switched on.', 'fixora-autoload-guard' );
				break;
			case 'toggle-failed' === $msg:
				$text = __( 'Could not change that option. It may be protected or no longer exist.', 'fixora-autoload-guard' );
				$type = 'error';
				break;
			case 0 === strpos( $msg, 'cleaned-' ):
				$count = (int) substr( $msg, strlen( 'cleaned-' ) );
				$text  = sprintf(
					/* translators: %d: number of deleted transients */
					_n( '%d expired transient deleted.', '%d expired transients deleted.', $count, 'fixora-autoload-guard' ),
					$count
				);
				break;
		}

		if ( '' !== $text ) {
			printf(
				'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
				esc_attr( $type ),
				esc_html( $text )
			);
		}
	}
}
