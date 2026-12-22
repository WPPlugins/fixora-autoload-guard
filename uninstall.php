<?php
/**
 * Uninstall routine for Fixora Autoload Guard.
 *
 * The plugin stores no settings of its own, so there is nothing to clean up.
 * Autoload changes made by the user are left untouched on purpose — uninstalling
 * must never silently rewrite a site's options table.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
