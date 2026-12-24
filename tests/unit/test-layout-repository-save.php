<?php
/**
 * Unit tests for save integrity in Layout_Repository.
 *
 * The repository calls a handful of WordPress functions. They are stubbed in
 * the plugin namespace below, which PHP resolves before the global ones, so
 * the suite still needs no WordPress.
 *
 * @package ArchinestSidebarCategories
 * @since   1.1.6
 */

declare( strict_types=1 );

require_once dirname( __DIR__ ) . '/fixtures/wp-stubs.php';

use AMORG\Fake_Store;
use AMORG\Layout_Repository;
use AMORG\Menu_Reader;
use AMORG\Plugin;
use PHPUnit\Framework\TestCase;

/**
 * Saves must merge into stored data and never blank it.
 *
 * @since 1.1.6
 */
final class Test_Layout_Repository_Save extends TestCase {

	/**
	 * A stored layout with two groups.
	 *
	 * @return array
	 */
	private function stored(): array {
		return array(
			'schema' => 2,
			'groups' => array(
				array(
					'id'    => 'content',
					'label' => 'My Content',
					'items' => array( 'edit.php', 'upload.php' ),
				),
				array(
					'id'    => 'tools',
					'items' => array( 'options-general.php' ),
				),
			),
		);
	}

	/**
	 * Resets the fake store.
	 */
	protected function setUp(): void {
		parent::setUp();
		Fake_Store::$options = array( Plugin::OPTION_LAYOUT => $this->stored() );
		Fake_Store::$meta    = array();
		Layout_Repository::flush();
	}

	/**
	 * The reader as it is during a REST request: no admin menu built.
	 *
	 * @return Menu_Reader
	 */
	private function rest_reader(): Menu_Reader {
		return new Menu_Reader( array(), array() );
	}

	/**
	 * Items of a stored group.
	 *
	 * @param array  $layout Layout.
	 * @param string $id     Group ID.
	 * @return array
	 */
	private function items_of( array $layout, string $id ): array {
		foreach ( $layout['groups'] as $group ) {
			if ( $group['id'] === $id ) {
				return $group['items'];
			}
		}

		return array();
	}

	/**
	 * A REST save, with no live menu, keeps existing assignments.
	 */
	public function test_rest_save_with_empty_menu_keeps_assignments(): void {
		$payload = array(
			'schema' => 2,
			'groups' => array(
				array(
					'id'    => 'content',
					'items' => array( 'edit.php', 'upload.php', 'unknown-new.php' ),
				),
				array(
					'id'    => 'tools',
					'items' => array( 'options-general.php' ),
				),
			),
		);

		$saved = Layout_Repository::save_site_layout( $payload, $this->rest_reader() );

		$this->assertSame( array( 'edit.php', 'upload.php' ), $this->items_of( $saved, 'content' ) );
		$this->assertSame( array( 'options-general.php' ), $this->items_of( $saved, 'tools' ) );
		$this->assertSame( $saved, Fake_Store::$options[ Plugin::OPTION_LAYOUT ] );
	}

	/**
	 * A partial payload leaves unmentioned groups and items alone.
	 */
	public function test_partial_payload_is_merged(): void {
		$payload = array(
			'schema' => 2,
			'groups' => array(
				array(
					'id'    => 'content',
					'label' => 'Renamed',
				),
			),
		);

		$saved = Layout_Repository::save_site_layout( $payload, $this->rest_reader() );

		$this->assertSame( array( 'edit.php', 'upload.php' ), $this->items_of( $saved, 'content' ) );
		$this->assertSame( array( 'options-general.php' ), $this->items_of( $saved, 'tools' ) );
		$this->assertSame( 'Renamed', $saved['groups'][0]['label'] );
	}

	/**
	 * Unusable input writes nothing.
	 *
	 * @dataProvider invalid_payloads
	 *
	 * @param mixed $payload Bad payload.
	 */
	public function test_invalid_payload_changes_nothing( $payload ): void {
		$before = Fake_Store::$options[ Plugin::OPTION_LAYOUT ];

		Layout_Repository::save_site_layout( $payload, $this->rest_reader() );

		$this->assertSame( $before, Fake_Store::$options[ Plugin::OPTION_LAYOUT ] );
	}

	/**
	 * Bad payloads.
	 *
	 * @return array
	 */
	public function invalid_payloads(): array {
		return array(
			'null'            => array( null ),
			'string'          => array( 'oops' ),
			'empty array'     => array( array() ),
			'no groups'       => array( array( 'schema' => 2 ) ),
			'empty groups'    => array(
				array(
					'schema' => 2,
					'groups' => array(),
				),
			),
			'only bad groups' => array(
				array(
					'schema' => 2,
					'groups' => array(
						array(
							'id'    => 'nope',
							'items' => array( 'x' ),
						),
						'junk',
					),
				),
			),
			'future schema'   => array(
				array(
					'schema' => 99,
					'groups' => array( array( 'id' => 'content' ) ),
				),
			),
		);
	}

	/**
	 * An item moved between groups leaves its old group.
	 */
	public function test_moved_item_is_not_duplicated(): void {
		$payload = array(
			'schema' => 2,
			'groups' => array(
				array(
					'id'    => 'tools',
					'items' => array( 'options-general.php', 'upload.php' ),
				),
			),
		);

		$saved = Layout_Repository::save_site_layout( $payload, $this->rest_reader() );

		$this->assertSame( array( 'options-general.php', 'upload.php' ), $this->items_of( $saved, 'tools' ) );
		$this->assertSame( array( 'edit.php' ), $this->items_of( $saved, 'content' ) );
	}

	/**
	 * A role preset save merges the same way and rejects bad input.
	 */
	public function test_role_preset_save_merges_and_rejects(): void {
		$first = array(
			'schema' => 2,
			'groups' => array(
				array(
					'id'    => 'content',
					'items' => array( 'edit.php' ),
				),
			),
		);

		$reader = new Menu_Reader(
			array( array( 'Posts', 'edit_posts', 'edit.php', '', 'menu-top', 'menu-posts', '' ) ),
			array()
		);

		Layout_Repository::save_role_layout( 'editor', $first, $reader );
		$this->assertSame( array( 'edit.php' ), $this->items_of( Fake_Store::$options[ Plugin::OPTION_ROLE_LAYOUTS ]['editor'], 'content' ) );

		Layout_Repository::save_role_layout( 'editor', array( 'groups' => 'bad' ), $this->rest_reader() );
		Layout_Repository::save_role_layout( 'editor', null, $this->rest_reader() );

		$this->assertSame( array( 'edit.php' ), $this->items_of( Fake_Store::$options[ Plugin::OPTION_ROLE_LAYOUTS ]['editor'], 'content' ) );
	}

	/**
	 * A personal layout save merges the same way.
	 */
	public function test_user_layout_save_keeps_assignments(): void {
		Fake_Store::$meta[ Plugin::META_USER_LAYOUT ] = $this->stored();

		Layout_Repository::save_user_layout(
			7,
			array(
				'schema' => 2,
				'groups' => array(),
			),
			$this->rest_reader()
		);
		Layout_Repository::save_user_layout(
			7,
			array(
				'schema' => 2,
				'groups' => array(
					array(
						'id'    => 'content',
						'label' => 'Mine',
					),
				),
			),
			$this->rest_reader()
		);

		$saved = Fake_Store::$meta[ Plugin::META_USER_LAYOUT ];

		$this->assertSame( array( 'edit.php', 'upload.php' ), $this->items_of( $saved, 'content' ) );
		$this->assertSame( array( 'options-general.php' ), $this->items_of( $saved, 'tools' ) );
	}

	/**
	 * An explicit assignment beats an inherited one.
	 */
	public function test_explicit_move_beats_inherited_items(): void {
		$payload = array(
			'schema' => 2,
			'groups' => array(
				array(
					'id'    => 'content',
					'label' => 'Only a label',
				),
				array(
					'id'    => 'tools',
					'items' => array( 'upload.php' ),
				),
			),
		);

		$saved = Layout_Repository::save_site_layout( $payload, $this->rest_reader() );

		$this->assertSame( array( 'edit.php' ), $this->items_of( $saved, 'content' ) );
		$this->assertSame( array( 'upload.php' ), $this->items_of( $saved, 'tools' ) );
	}

	/**
	 * Callers can tell a rejected save from an accepted one.
	 */
	public function test_accepts_reports_rejection(): void {
		$this->assertFalse(
			Layout_Repository::accepts(
				array(
					'schema' => 2,
					'groups' => array(),
				),
				$this->rest_reader()
			)
		);
		$this->assertTrue(
			Layout_Repository::accepts(
				array(
					'schema' => 2,
					'groups' => array( array( 'id' => 'content' ) ),
				),
				$this->rest_reader()
			)
		);
	}
}
