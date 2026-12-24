<?php
/**
 * Plugin Name:       Archinest Sidebar Categories
 * Description:       Groups WordPress admin menu items into named, collapsible categories. Auto-sorts known plugins and lets you rearrange everything by drag and drop.
 * Version:           1.1.6
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Moamen Elabd
 * Author URI:        https://www.archinest.net
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       archinest-sidebar-categories
 * Domain Path:       /languages
 *
 * @package ArchinestSidebarCategories
 *
 * Archinest Sidebar Categories is free software: you can redistribute
 * it and/or modify it under the terms of the GNU General Public License as
 * published by the Free Software Foundation, either version 2 of the License,
 * or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with
 * this program. If not, see https://www.gnu.org/licenses/gpl-2.0.html.
 */

/*
 * NOTE ON SYNTAX: this bootstrap is deliberately written in PHP 5.6-compatible
 * syntax. It has to parse on unsupported versions in order to display the
 * "requires PHP 7.4" notice rather than causing a parse error. Everything under
 * includes/ is loaded only after the guard passes and targets PHP 7.4+.
 */

defined( 'ABSPATH' ) || exit;

/*
 * Another copy of this plugin is already loaded, for example the pre-release
 * "admin-menu-categories" folder this plugin was renamed from. Declaring the
 * same constants and functions twice is a fatal error that takes the whole
 * admin down, so stand aside and say why. The functions below are wrapped
 * in function_exists() because PHP declares unconditional top-level functions
 * before this guard can run. Saved layouts are shared, because
 * the option names did not change with the rename.
 */
if ( defined( 'AMORG_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
			// Only on the Plugins screen, where the duplicate is dealt with, and
			// only for someone who can deactivate it.
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

			if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Archinest Sidebar Categories is installed twice. Deactivate the older copy; your saved groups carry over.', 'archinest-sidebar-categories' ) . '</p></div>';
		}
	);
	return;
}

define( 'AMORG_VERSION', '1.1.6' );
define( 'AMORG_MIN_PHP', '7.4' );
define( 'AMORG_MIN_WP', '6.4' );
define( 'AMORG_PLUGIN_FILE', __FILE__ );
define( 'AMORG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AMORG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AMORG_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

if ( ! function_exists( 'amorg_unmet_requirement' ) ) {
	/**
	 * Checks whether the host meets the plugin's minimum PHP and WordPress versions.
	 *
	 * @since 1.0.0
	 *
	 * @return string Empty string when requirements are met, otherwise the name of
	 *                the unmet requirement, either 'php' or 'wp'.
	 */
	function amorg_unmet_requirement() {
		if ( version_compare( PHP_VERSION, AMORG_MIN_PHP, '<' ) ) {
			return 'php';
		}

		if ( version_compare( get_bloginfo( 'version' ), AMORG_MIN_WP, '<' ) ) {
			return 'wp';
		}

		return '';
	}
}

if ( ! function_exists( 'amorg_render_requirement_notice' ) ) {
	/**
	 * Renders an admin notice explaining why the plugin did not load.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	function amorg_render_requirement_notice() {
		$unmet = amorg_unmet_requirement();

		if ( '' === $unmet || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		// The plugin did not load, so it has no screen of its own to explain
		// this on. The Plugins screen is where it is activated and fixed, so
		// that is the only place the notice appears.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}

		if ( 'php' === $unmet ) {
			$message = sprintf(
				/* translators: 1: Required PHP version, 2: PHP version running on the server. */
				__( 'Archinest Sidebar Categories requires PHP %1$s or newer. This site is running PHP %2$s, so the plugin has not been loaded.', 'archinest-sidebar-categories' ),
				AMORG_MIN_PHP,
				PHP_VERSION
			);
		} else {
			$message = sprintf(
				/* translators: 1: Required WordPress version, 2: WordPress version running on the site. */
				__( 'Archinest Sidebar Categories requires WordPress %1$s or newer. This site is running WordPress %2$s, so the plugin has not been loaded.', 'archinest-sidebar-categories' ),
				AMORG_MIN_WP,
				get_bloginfo( 'version' )
			);
		}

		printf(
			'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
			esc_html( $message )
		);
	}
}

if ( ! function_exists( 'amorg_autoload' ) ) {
	/**
	 * Registers the PSR-4-style autoloader for the AMORG namespace.
	 *
	 * Maps namespaced class names onto the WordPress file-naming convention, so
	 * AMORG\Menu_Reader resolves to includes/class-menu-reader.php and
	 * AMORG\Admin\Settings_Page resolves to includes/admin/class-settings-page.php.
	 *
	 * @since 1.0.0
	 *
	 * @param string $class_name Fully qualified class name being autoloaded.
	 * @return void
	 */
	function amorg_autoload( $class_name ) {
		if ( 0 !== strpos( $class_name, 'AMORG\\' ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( 'AMORG\\' ) );
		$parts    = explode( '\\', $relative );
		$class    = array_pop( $parts );

		$directory = '';
		foreach ( $parts as $part ) {
			$directory .= strtolower( str_replace( '_', '-', $part ) ) . '/';
		}

		$file = AMORG_PLUGIN_DIR . 'includes/' . $directory . 'class-'
			. strtolower( str_replace( '_', '-', $class ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}

spl_autoload_register( 'amorg_autoload' );

if ( ! function_exists( 'amorg_bootstrap' ) ) {
	/**
	 * Boots the plugin once all other plugins have loaded.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	function amorg_bootstrap() {
		if ( '' !== amorg_unmet_requirement() ) {
			add_action( 'admin_notices', 'amorg_render_requirement_notice' );
			return;
		}

		AMORG\Plugin::instance()->boot();
	}
}

add_action( 'plugins_loaded', 'amorg_bootstrap' );

register_activation_hook( __FILE__, array( 'AMORG\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'AMORG\Activator', 'deactivate' ) );
