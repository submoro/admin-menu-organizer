<?php
/**
 * WordPress function stubs for the Layout_Repository save tests.
 *
 * Defined in the plugin namespace, which PHP resolves before the global one,
 * so the unit suite still needs no WordPress.
 *
 * @package ArchinestSidebarCategories
 * @since   1.1.6
 */

// phpcs:ignoreFile

declare( strict_types=1 );

namespace AMORG {

	/**
	 * In-memory stand-in for the options and user meta tables.
	 *
	 * @since 1.1.6
	 */
	final class Fake_Store {
		/**
		 * Options.
		 *
		 * @var array
		 */
		public static $options = array();

		/**
		 * User meta, keyed by key only; one user is enough here.
		 *
		 * @var array
		 */
		public static $meta = array();
	}

	if ( ! function_exists( __NAMESPACE__ . '\\get_option' ) ) {
		/**
		 * Stub.
		 *
		 * @param string $name    Option.
		 * @param mixed  $default Default.
		 * @return mixed
		 */
		function get_option( $name, $default = false ) {
			return Fake_Store::$options[ $name ] ?? $default;
		}

		/**
		 * Stub.
		 *
		 * @param string $name  Option.
		 * @param mixed  $value Value.
		 * @return bool
		 */
		function update_option( $name, $value ) {
			Fake_Store::$options[ $name ] = $value;
			return true;
		}

		/**
		 * Stub.
		 *
		 * @param int    $user_id User.
		 * @param string $key     Key.
		 * @return mixed
		 */
		function get_user_meta( $user_id, $key ) {
			return Fake_Store::$meta[ $key ] ?? '';
		}

		/**
		 * Stub.
		 *
		 * @param int    $user_id User.
		 * @param string $key     Key.
		 * @param mixed  $value   Value.
		 * @return bool
		 */
		function update_user_meta( $user_id, $key, $value ) {
			Fake_Store::$meta[ $key ] = $value;
			return true;
		}

		/**
		 * Stub.
		 *
		 * @param string $text Text.
		 * @return string
		 */
		function __( $text ) {
			return $text;
		}

		/**
		 * Stub: no filters registered.
		 *
		 * @param string $tag   Hook.
		 * @param mixed  $value Value.
		 * @return mixed
		 */
		function apply_filters( $tag, $value ) {
			return $value;
		}

		/**
		 * Stub: every role exists.
		 *
		 * @return object
		 */
		function wp_roles() {
			return new class() extends \WP_Roles {
				/**
				 * Skips core's constructor.
				 */
				public function __construct() {
					$this->roles = array( 'editor' => array() );
				}
			};
		}
	}
}

namespace {
	if ( ! class_exists( 'WP_Roles' ) ) {
		class WP_Roles {
			public $roles = array();
		}
	}
}
