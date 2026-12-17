<?php
/**
 * Unit tests for the 1.1.4 hardening changes.
 *
 * @package ArchinestSidebarCategories
 * @since   1.1.4
 */

declare( strict_types=1 );

use PHPUnit\Framework\TestCase;

/**
 * Source-level guards for properties that are easy to regress silently.
 *
 * @since 1.1.4
 */
final class Test_Hardening extends TestCase {

	/**
	 * Reads a shipped file.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string
	 */
	private function source( string $relative ): string {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file in a test.
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $relative );
	}

	/**
	 * Data inlined into a script block must be tag-safe, so stored text can never close the block.
	 */
	public function test_inline_script_data_is_encoded_tag_safe(): void {
		$source = $this->source( 'includes/class-menu-renderer.php' );

		$this->assertMatchesRegularExpression( '/wp_json_encode\(\s*\$data,[^)]*JSON_HEX_TAG/', $source );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Unit tests run without WordPress.
		$encoded = json_encode( array( 'label' => '</script><script>alert(1)</script>' ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		$this->assertStringNotContainsString( '</script>', (string) $encoded );
		$this->assertStringNotContainsString( '<', (string) $encoded );
	}

	/**
	 * The layouts are only read in the admin, so they must not be autoloaded on every request.
	 */
	public function test_layout_options_are_not_autoloaded(): void {
		$source = $this->source( 'includes/class-layout-repository.php' );

		preg_match_all( '/update_option\(\s*Plugin::OPTION_(?:LAYOUT|ROLE_LAYOUTS),[^;]*;/', $source, $calls );

		$this->assertCount( 3, $calls[0] );

		foreach ( $calls[0] as $call ) {
			$this->assertStringContainsString( ', false )', $call );
		}
	}

	/**
	 * Nothing in the shipped code may phone home or evaluate dynamic code.
	 */
	public function test_no_remote_calls_or_dynamic_code(): void {
		$root  = dirname( __DIR__, 2 );
		$files = array_merge(
			(array) glob( $root . '/includes/*.php' ),
			(array) glob( $root . '/includes/admin/*.php' ),
			(array) glob( $root . '/assets/js/*.js' )
		);

		$this->assertNotEmpty( $files );

		foreach ( $files as $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a local file in a test.
			$code = (string) file_get_contents( $file );
			$this->assertDoesNotMatchRegularExpression( '/\b(wp_remote_(get|post|request)|curl_exec|unserialize|eval|innerHTML|document\.write)\s*[(=]/', $code, basename( $file ) );
		}
	}

	/**
	 * A second copy of the plugin must stand aside rather than redeclare constants and functions.
	 */
	public function test_main_file_guards_against_a_second_copy(): void {
		$source = $this->source( 'archinest-sidebar-categories.php' );

		$guard = strpos( $source, "if ( defined( 'AMORG_VERSION' ) )" );
		$first = strpos( $source, "define( 'AMORG_VERSION'" );

		$this->assertNotFalse( $guard );
		$this->assertLessThan( $first, $guard );
	}
}
