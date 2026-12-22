<?php
/**
 * Database scanning logic for Fixora Autoload Guard.
 *
 * WordPress 6.6+ stores autoload as on/off/auto/auto-on/auto-off
 * (legacy 'yes'/'no' still appear on older or upgraded sites).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Fixoaugu_Scanner {

	/**
	 * Autoload column values that mean "loaded on every request".
	 */
	const AUTOLOAD_ON_VALUES = array( 'yes', 'on', 'auto', 'auto-on' );

	/**
	 * Total count and byte size of autoloaded options.
	 *
	 * @return array { total_options: int, total_size: int }
	 */
	public static function get_stats() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live size of the options table; no core API returns it and a cached value would show stale numbers.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS total_options, COALESCE(SUM(LENGTH(option_value)), 0) AS total_size
				 FROM {$wpdb->options}
				 WHERE autoload IN (" . implode( ',', array_fill( 0, count( self::AUTOLOAD_ON_VALUES ), '%s' ) ) . ')',
				self::AUTOLOAD_ON_VALUES
			),
			ARRAY_A
		);

		return array(
			'total_options' => (int) $row['total_options'],
			'total_size'    => (int) $row['total_size'],
		);
	}

	/**
	 * Largest options in the database, biggest first, regardless of autoload
	 * status — so an option switched off stays visible and can be switched back on.
	 *
	 * @param int $limit Max rows.
	 * @return array[] Each: option_name, option_size, autoload.
	 */
	public static function get_top_options( $limit = 100 ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live list of the largest options; no core API sorts options by size.
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_name, LENGTH(option_value) AS option_size, autoload
				 FROM {$wpdb->options}
				 ORDER BY option_size DESC
				 LIMIT %d",
				(int) $limit
			),
			ARRAY_A
		);
	}

	/**
	 * Find expired transients (regular + site) by their timeout rows.
	 *
	 * @param int $limit Max rows per type.
	 * @return array { transients: string[], site_transients: string[] }
	 */
	public static function get_expired_transients( $limit = 500 ) {
		global $wpdb;

		$now = time();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Expired transient timeouts are only reachable with a direct query; results must be live.
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options}
				 WHERE option_name LIKE %s AND option_value < %d
				 LIMIT %d",
				$wpdb->esc_like( '_transient_timeout_' ) . '%',
				$now,
				$limit
			)
		);

		$transients = array();
		foreach ( (array) $rows as $option_name ) {
			$transients[] = substr( $option_name, strlen( '_transient_timeout_' ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Same as above for site transients.
		$site_rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options}
				 WHERE option_name LIKE %s AND option_value < %d
				 LIMIT %d",
				$wpdb->esc_like( '_site_transient_timeout_' ) . '%',
				$now,
				$limit
			)
		);

		$site_transients = array();
		foreach ( (array) $site_rows as $option_name ) {
			$site_transients[] = substr( $option_name, strlen( '_site_transient_timeout_' ) );
		}

		return array(
			'transients'      => $transients,
			'site_transients' => $site_transients,
		);
	}

	/**
	 * Delete expired transients found by get_expired_transients().
	 *
	 * @return int Number deleted.
	 */
	public static function delete_expired_transients() {
		$found   = self::get_expired_transients( 1000 );
		$deleted = 0;

		foreach ( $found['transients'] as $name ) {
			// delete_transient() reports false when only the timeout row is left
			// (an orphaned timeout), so remove that row directly as well.
			if ( delete_transient( $name ) || delete_option( '_transient_timeout_' . $name ) ) {
				++$deleted;
			}
		}

		foreach ( $found['site_transients'] as $name ) {
			if ( delete_site_transient( $name ) || delete_site_option( '_site_transient_timeout_' . $name ) ) {
				++$deleted;
			}
		}

		return $deleted;
	}

	/**
	 * Switch autoload on/off for a single option without touching its value.
	 *
	 * Uses wp_set_option_autoload() on WP 6.4+, direct (safe) DB update below.
	 *
	 * @param string $option_name Option name.
	 * @param bool   $enable      True to autoload, false to stop autoloading.
	 * @return bool True on success.
	 */
	public static function set_autoload( $option_name, $enable ) {
		$option_name = trim( (string) $option_name );

		if ( '' === $option_name || self::is_protected( $option_name ) ) {
			return false;
		}

		if ( function_exists( 'wp_set_option_autoload' ) ) {
			return (bool) wp_set_option_autoload( $option_name, (bool) $enable );
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fallback for WordPress before 6.4, which has no wp_set_option_autoload(); the options cache is cleared right after.
		$result = $wpdb->update(
			$wpdb->options,
			array( 'autoload' => $enable ? 'yes' : 'no' ),
			array( 'option_name' => $option_name ),
			array( '%s' ),
			array( '%s' )
		);

		if ( false !== $result ) {
			wp_cache_delete( 'alloptions', 'options' );
			wp_cache_delete( $option_name, 'options' );
			return true;
		}

		return false;
	}

	/**
	 * Core options that must never lose autoload. Filterable.
	 *
	 * @return string[]
	 */
	public static function default_protected_options() {
		return array(
			'siteurl',
			'home',
			'blogname',
			'blogdescription',
			'users_can_register',
			'admin_email',
			'start_of_week',
			'blog_charset',
			'date_format',
			'time_format',
			'links_updated_date',
			'gmt_offset',
			'timezone_string',
			'show_on_front',
			'page_on_front',
			'page_for_posts',
			'default_category',
			'default_comment_status',
			'default_ping_status',
			'default_pingback_flag',
			'posts_per_page',
			'posts_per_rss',
			'rss_use_excerpt',
			'blog_public',
			'default_role',
			'db_version',
			'active_plugins',
			'template',
			'stylesheet',
			'current_theme',
			'theme_switched',
			'sidebars_widgets',
			'cron',
			'rewrite_rules',
			'permalink_structure',
			'category_base',
			'tag_base',
			'upload_path',
			'upload_url_path',
			'uploads_use_yearmonth_folders',
			'thumbnail_size_w',
			'thumbnail_size_h',
			'thumbnail_crop',
			'medium_size_w',
			'medium_size_h',
			'medium_large_size_w',
			'medium_large_size_h',
			'large_size_w',
			'large_size_h',
			'image_default_link_type',
			'image_default_size',
			'image_default_align',
			'close_comments_for_old_posts',
			'close_comments_days_old',
			'thread_comments',
			'thread_comments_depth',
			'page_comments',
			'comments_per_page',
			'default_comments_page',
			'comment_order',
			'comments_notify',
			'moderation_notify',
			'comment_moderation',
			'comment_max_links',
			'moderation_keys',
			'disallowed_keys',
			'show_avatars',
			'avatar_rating',
			'avatar_default',
			'require_name_email',
			'comment_registration',
			'html_type',
			'use_trackback',
			'default_link_category',
			'link_manager_enabled',
			'enable_xmlrpc',
		);
	}

	/**
	 * Whether an option is off-limits for autoload toggling.
	 *
	 * @param string $option_name Option name.
	 * @return bool
	 */
	public static function is_protected( $option_name ) {
		$protected = apply_filters( 'fixoaugu_protected_options', self::default_protected_options() );

		if ( in_array( $option_name, (array) $protected, true ) ) {
			return true;
		}

		foreach ( array( 'theme_mods_', 'widget_' ) as $prefix ) {
			if ( 0 === strpos( $option_name, $prefix ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Human label for an option's likely origin, based on its name.
	 *
	 * @param string $option_name Option name.
	 * @return string
	 */
	public static function guess_type( $option_name ) {
		if ( 0 === strpos( $option_name, '_transient_' ) || 0 === strpos( $option_name, '_site_transient_' ) ) {
			return __( 'Transient', 'fixora-autoload-guard' );
		}

		if ( 0 === strpos( $option_name, 'theme_mods_' ) || 0 === strpos( $option_name, 'widget_' ) ) {
			return __( 'Theme', 'fixora-autoload-guard' );
		}

		return __( 'Plugin / Core', 'fixora-autoload-guard' );
	}
}
