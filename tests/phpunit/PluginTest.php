<?php
/**
 * Activation, deactivation, the version check and uninstall.
 *
 * @package StarRatr
 */

declare(strict_types=1);

use StarRatr\Meta;
use StarRatr\Plugin;
use StarRatr\Taxonomy;

/**
 * @covers \StarRatr\Plugin
 */
class PluginTest extends WP_UnitTestCase {

	public function tear_down(): void {
		// Deactivation unregisters the taxonomy; later tests need it.
		Taxonomy::register();
		parent::tear_down();
	}

	/**
	 * Delete all five rating terms.
	 */
	private function delete_terms(): void {
		for ( $rating = Taxonomy::MIN; $rating <= Taxonomy::MAX; $rating++ ) {
			$term = Taxonomy::term_for( $rating );
			if ( $term ) {
				wp_delete_term( $term->term_id, Taxonomy::NAME );
			}
		}
	}

	public function test_version_constant_matches_the_header(): void {
		$header = get_file_data( STARRATR_FILE, array( 'version' => 'Version' ) );

		$this->assertSame( STARRATR_VERSION, $header['version'] );
	}

	public function test_activation_seeds_the_terms(): void {
		$this->delete_terms();
		unregister_taxonomy( Taxonomy::NAME );

		Plugin::activate();

		$this->assertTrue( taxonomy_exists( Taxonomy::NAME ) );
		$this->assertNotNull( Taxonomy::term_for( 1 ) );
		$this->assertNotNull( Taxonomy::term_for( 5 ) );
	}

	public function test_activation_adds_the_archive_rewrite_rule(): void {
		$this->set_permalink_structure( '/%postname%/' );

		Plugin::activate();

		$this->assertContains( 'index.php?' . Taxonomy::NAME . '=$matches[1]', (array) get_option( 'rewrite_rules' ) );
		$this->assertStringContainsString( '/rating/4-stars', get_term_link( Taxonomy::term_for( 4 ) ) );
	}

	public function test_deactivation_removes_the_rewrite_rule(): void {
		$this->set_permalink_structure( '/%postname%/' );
		Plugin::activate();
		// WP_Rewrite keeps generated permastruct rules in memory after a flush.
		// A deactivation request has not flushed before, so start from that state.
		$GLOBALS['wp_rewrite']->extra_rules_top = array();

		Plugin::deactivate();

		$this->assertNotContains( 'index.php?' . Taxonomy::NAME . '=$matches[1]', (array) get_option( 'rewrite_rules' ) );
	}

	public function test_version_check_seeds_and_records_the_version(): void {
		$this->delete_terms();
		update_option( Plugin::VERSION_OPTION, '0.0.1' );

		Plugin::maybe_upgrade();

		$this->assertNotNull( Taxonomy::term_for( 3 ) );
		$this->assertSame( STARRATR_VERSION, get_option( Plugin::VERSION_OPTION ) );
	}

	public function test_version_check_does_nothing_when_current(): void {
		update_option( Plugin::VERSION_OPTION, STARRATR_VERSION );
		$this->delete_terms();

		Plugin::maybe_upgrade();

		$this->assertNull( Taxonomy::term_for( 3 ) );
	}

	public function test_uninstall_removes_the_option_and_keeps_ratings(): void {
		Taxonomy::seed();
		$post_id = self::factory()->post->create();
		wp_set_object_terms( $post_id, array( Taxonomy::term_for( 4 )->term_id ), Taxonomy::NAME );
		update_option( Plugin::VERSION_OPTION, STARRATR_VERSION );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', plugin_basename( STARRATR_FILE ) );
		}
		require STARRATR_PATH . 'uninstall.php';

		$this->assertFalse( get_option( Plugin::VERSION_OPTION ) );
		$this->assertNotNull( Taxonomy::term_for( 4 ) );
		$this->assertSame( '4', get_post_meta( $post_id, Meta::KEY, true ) );
	}
}
