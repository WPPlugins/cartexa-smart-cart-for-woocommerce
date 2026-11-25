<?php
/**
 * Plugin Uninstall Handler.
 *
 * Executed by WordPress when the user deletes the plugin.
 * Permanently removes all Cartexa data from the database.
 *
 * Philosophy:
 * - Deactivation is reversible — data preserved.
 * - Uninstall is permanent — user explicitly chose to delete.
 *
 * @package Cartexa
 * @since   1.0.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Uninstall file scope.

// Autoloader unavailable here — include directly.
$install_file  = plugin_dir_path( __FILE__ ) . 'includes/class-cartexa-install.php';
$settings_file = plugin_dir_path( __FILE__ ) . 'includes/class-cartexa-settings.php';

if ( ! file_exists( $install_file ) ) {
	return;
}

// Minimal constant stub so included classes don't error.
if ( ! defined( 'CARTEXA_VERSION' ) ) {
	define( 'CARTEXA_VERSION', '1.0.2' );
}

require_once $install_file;

if ( file_exists( $settings_file ) ) {
	require_once $settings_file;
}

// Multisite: clean each site in the network.
if ( is_multisite() ) {
	$site_ids = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		cartexa_run_uninstall();
		restore_current_blog();
	}
} else {
	cartexa_run_uninstall();
}

/**
 * Delete all plugin data for the current site.
 *
 * @return void
 */
function cartexa_run_uninstall(): void {
	// 1. Options.
	foreach ( \Cartexa\Install::get_option_keys() as $key ) {
		delete_option( $key );
	}

	// 2. Transients.
	\Cartexa\Install::clear_transients();

	// 3. User meta — Save for Later lists of logged-in customers (stored network-wide).
	delete_metadata( 'user', 0, '_cartexa_saved_items', '', true );

	// 4. Custom DB tables — placeholder for future versions.
}
