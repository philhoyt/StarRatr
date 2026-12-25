<?php
/**
 * The QuickPostr composer extension.
 *
 * @package StarRatr
 */

declare(strict_types=1);

use StarRatr\Meta;
use StarRatr\QuickPostr;
use StarRatr\Taxonomy;

/**
 * @covers \StarRatr\QuickPostr
 */
class QuickPostrTest extends WP_UnitTestCase {

	/**
	 * Post under test.
	 *
	 * @var WP_Post
	 */
	private WP_Post $post;

	public function set_up(): void {
		parent::set_up();
		Taxonomy::seed();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'author' ) ) );
		$this->post = self::factory()->post->create_and_get( array( 'post_author' => get_current_user_id() ) );
	}

	/**
	 * What StarRatr registered with the stubbed QuickPostr API.
	 *
	 * @return array<string, mixed>
	 */
	private function registration(): array {
		$GLOBALS['starratr_test_quickpostr_extensions'] = array();
		do_action( 'quickpostr_register_extensions' );

		return $GLOBALS['starratr_test_quickpostr_extensions'][ QuickPostr::EXTENSION ];
	}

	public function test_registers_the_rating_extension(): void {
		$extension = $this->registration();

		$this->assertSame( array( 'rating' ), array_keys( $GLOBALS['starratr_test_quickpostr_extensions'] ) );
		$this->assertSame( QuickPostr::SCRIPT_HANDLE, $extension['script'] );
		$this->assertIsCallable( $extension['save_callback'] );
		$this->assertSame(
			array(
				'type'    => 'integer',
				'minimum' => 1,
				'maximum' => 5,
			),
			$extension['schema']
		);
		$this->assertEmpty( $extension['standalone'] ?? false, 'A rating is not a post by itself.' );
		$this->assertSame( 'Rating', $extension['label'] );
	}

	public function test_script_and_style_handles_are_registered(): void {
		$extension = $this->registration();

		$this->assertTrue( wp_script_is( $extension['script'], 'registered' ) );
		$this->assertContains( 'quickpostr-extensions', wp_scripts()->registered[ $extension['script'] ]->deps );
		$this->assertTrue( wp_style_is( $extension['style'], 'registered' ) );
	}

	/**
	 * @dataProvider values
	 *
	 * @param mixed $value Submitted value.
	 * @param bool  $valid Whether core accepts it.
	 */
	public function test_schema_accepts_whole_stars_only( $value, bool $valid ): void {
		$result = rest_validate_value_from_schema( $value, QuickPostr::schema(), 'rating' );

		$this->assertSame( $valid, true === $result );
	}

	/**
	 * @return array<string, array{mixed, bool}>
	 */
	public function values(): array {
		return array(
			'one'      => array( 1, true ),
			'five'     => array( 5, true ),
			'zero'     => array( 0, false ),
			'six'      => array( 6, false ),
			'half'     => array( 2.5, false ),
			'negative' => array( -1, false ),
			'word'     => array( 'great', false ),
			'null'     => array( null, false ),
		);
	}

	public function test_save_sets_the_term_and_the_meta(): void {
		$this->assertNull( QuickPostr::save( 4, $this->post ) );

		$this->assertSame( array( '4-stars' ), wp_get_object_terms( $this->post->ID, Taxonomy::NAME, array( 'fields' => 'slugs' ) ) );
		$this->assertSame( '4', get_post_meta( $this->post->ID, Meta::KEY, true ) );
	}

	public function test_save_replaces_an_earlier_rating(): void {
		QuickPostr::save( 4, $this->post );
		QuickPostr::save( 1, $this->post );

		$this->assertSame( array( '1-star' ), wp_get_object_terms( $this->post->ID, Taxonomy::NAME, array( 'fields' => 'slugs' ) ) );
		$this->assertSame( '1', get_post_meta( $this->post->ID, Meta::KEY, true ) );
	}

	public function test_save_is_refused_without_assign_terms(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$result = QuickPostr::save( 4, $this->post );

		$this->assertWPError( $result );
		$this->assertSame( 'starratr_forbidden', $result->get_error_code() );
		$this->assertSame( array(), wp_get_object_terms( $this->post->ID, Taxonomy::NAME ) );
	}

	public function test_save_refuses_a_value_outside_the_range(): void {
		foreach ( array( 0, 6, 'great', null ) as $value ) {
			$result = QuickPostr::save( $value, $this->post );

			$this->assertWPError( $result );
			$this->assertSame( 'starratr_invalid_rating', $result->get_error_code() );
		}
		$this->assertFalse( metadata_exists( 'post', $this->post->ID, Meta::KEY ) );
	}

	public function test_save_refuses_a_post_type_without_the_taxonomy(): void {
		$page = self::factory()->post->create_and_get( array( 'post_type' => 'page' ) );

		$result = QuickPostr::save( 4, $page );

		$this->assertWPError( $result );
		$this->assertSame( 'starratr_not_ratable', $result->get_error_code() );
	}
}
