<?php
/**
 * Registration code that first runs during bootstrap, before PHPUnit starts
 * counting coverage. Each test runs it again and checks the result.
 *
 * @package StarRatr
 */

declare(strict_types=1);

use StarRatr\Meta;
use StarRatr\Plugin;
use StarRatr\QuickPostr;
use StarRatr\RatingBlock;
use StarRatr\Taxonomy;

/**
 * @covers \StarRatr\Plugin
 * @covers \StarRatr\Taxonomy
 * @covers \StarRatr\Meta
 * @covers \StarRatr\RatingBlock
 * @covers \StarRatr\QuickPostr
 */
class RegistrationTest extends WP_UnitTestCase {

	public function test_run_hooks_everything(): void {
		( new Plugin() )->run();

		$this->assertSame( 10, has_action( 'init', array( Taxonomy::class, 'register' ) ) );
		$this->assertSame( 10, has_action( 'init', array( Meta::class, 'register' ) ) );
		$this->assertSame( 10, has_action( 'init', array( RatingBlock::class, 'register' ) ) );
		$this->assertSame( 10, has_action( 'init', array( QuickPostr::class, 'register_script' ) ) );
		$this->assertSame( 11, has_action( 'init', array( Plugin::class, 'maybe_upgrade' ) ) );
		$this->assertSame( 10, has_filter( 'pre_insert_term', array( Taxonomy::class, 'guard_vocabulary' ) ) );
		$this->assertSame( 10, has_action( 'set_object_terms', array( Meta::class, 'on_terms_set' ) ) );
		$this->assertSame( 10, has_action( 'deleted_term_relationships', array( Meta::class, 'on_terms_removed' ) ) );
		$this->assertSame( 10, has_action( 'quickpostr_register_extensions', array( QuickPostr::class, 'register_extension' ) ) );
	}

	public function test_taxonomy_registers(): void {
		unregister_taxonomy( Taxonomy::NAME );

		Taxonomy::register();

		$this->assertTrue( taxonomy_exists( Taxonomy::NAME ) );
		$this->assertTrue( is_object_in_taxonomy( 'post', Taxonomy::NAME ) );
	}

	public function test_meta_registers_as_a_private_integer(): void {
		unregister_post_meta( 'post', Meta::KEY );

		Meta::register();

		$meta = get_registered_meta_keys( 'post', 'post' )[ Meta::KEY ];
		$this->assertSame( 'integer', $meta['type'] );
		$this->assertTrue( $meta['single'] );
		$this->assertFalse( $meta['show_in_rest'] );
	}

	public function test_block_registers_from_the_build(): void {
		unregister_block_type( RatingBlock::NAME );

		RatingBlock::register();

		$this->assertTrue( WP_Block_Type_Registry::get_instance()->is_registered( RatingBlock::NAME ) );
	}

	public function test_chip_script_registers_after_the_registry(): void {
		wp_deregister_script( QuickPostr::SCRIPT_HANDLE );

		QuickPostr::register_script();

		$script = wp_scripts()->registered[ QuickPostr::SCRIPT_HANDLE ];
		$this->assertSame( 'quickpostr-extensions', $script->deps[0] );
		$this->assertStringEndsWith( 'build/quickpostr.js', $script->src );
	}

	public function test_ratings_outside_the_range_have_no_term(): void {
		$this->assertNull( Taxonomy::term_for( 0 ) );
		$this->assertNull( Taxonomy::term_for( 6 ) );
	}

	public function test_a_term_of_another_taxonomy_is_not_a_rating(): void {
		$tag = self::factory()->tag->create_and_get( array( 'slug' => '4-stars' ) );

		$this->assertNull( Taxonomy::rating_of( $tag ) );
	}
}
