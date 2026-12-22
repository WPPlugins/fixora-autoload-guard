<?php
/**
 * Plugin Name:       Fixora Autoload Guard
 * Description:       Find and fix autoload bloat. See which options load on every page view, safely switch off autoload on the heavy ones, and sweep expired transients before Site Health starts complaining.
 * Version:           1.0.2
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Fixora Labs
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       fixora-autoload-guard
 * Domain Path:       /languages
 *
 * @package FixoraAutoloadGuard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FIXOAUGU_VERSION', '1.0.2' );
define( 'FIXOAUGU_PLUGIN_FILE', __FILE__ );
define( 'FIXOAUGU_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FIXOAUGU_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Site Health starts warning when autoloaded options pass ~800KB.
define( 'FIXOAUGU_THRESHOLD_WARNING', 512 * 1024 );
define( 'FIXOAUGU_THRESHOLD_CRITICAL', 800 * 1024 );

require_once FIXOAUGU_PLUGIN_DIR . 'includes/class-fixoaugu-scanner.php';
require_once FIXOAUGU_PLUGIN_DIR . 'includes/class-fixoaugu-admin.php';
require_once FIXOAUGU_PLUGIN_DIR . 'includes/class-fixoaugu-site-health.php';

add_action( 'admin_menu', array( 'Fixoaugu_Admin', 'register_menu' ) );
add_action( 'admin_init', array( 'Fixoaugu_Admin', 'handle_actions' ) );
add_filter( 'site_status_tests', array( 'Fixoaugu_Site_Health', 'register_test' ) );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( 'Fixoaugu_Admin', 'action_links' ) );
