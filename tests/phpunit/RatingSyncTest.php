<?php
/**
 * The taxonomy, the one-rating rule and the meta mirror.
 *
 * @package StarRatr
 */

declare(strict_types=1);

use StarRatr\Meta;
use StarRatr\Taxonomy;

/**
 * @covers \StarRatr\Meta
 * @covers \StarRatr\Taxonomy
 */
class RatingSyncTest extends WP_UnitTestCase {

	/**
	 * Post under test.
	 *
	 * @var int
	 */
	private int $post_id;

	public function set_up(): void {
		parent::set_up();
		Taxonomy::seed();
		$this->post_id = self::factory()->post->create();
	}

	/**
	 * Term ID of a rating.
	 *
	 * @param int $rating Rating.
	 * @return int
	 */
	private function term_id( int $rating ): int {
		return Taxonomy::term_for( $rating )->term_id;
	}

	/**
	 * Slugs of the rating terms on the post under test.
	 *
	 * @return string[]
	 */
	private function slugs(): array {
		return wp_get_object_terms( $this->post_id, Taxonomy::NAME, array( 'fields' => 'slugs' ) );
	}

	public function test_five_terms_are_seeded_with_fixed_slugs(): void {
		$slugs = get_terms(
			array(
				'taxonomy'   => Taxonomy::NAME,
				'hide_empty' => false,
				'fields'     => 'slugs',
				'orderby'    => 'slug',
			)
		);

		$this->assertSame( array( '1-star', '2-stars', '3-stars', '4-stars', '5-stars' ), $slugs );
	}

	public function test_seeding_twice_adds_nothing(): void {
		Taxonomy::seed();

		$this->assertSame(
			'5',
			wp_count_terms(
				array(
					'taxonomy'   => Taxonomy::NAME,
					'hide_empty' => false,
				)
			)
		);
	}

	public function test_taxonomy_is_registered_as_specified(): void {
		$taxonomy = get_taxonomy( Taxonomy::NAME );

		$this->assertFalse( $taxonomy->hierarchical );
		$this->assertTrue( $taxonomy->show_in_rest );
		$this->assertTrue( $taxonomy->show_admin_column );
		$this->assertSame( 'rating', $taxonomy->rewrite['slug'] );
		$this->assertSame( array( 'post' ), $taxonomy->object_type );
		$this->assertSame( 'manage_options', $taxonomy->cap->manage_terms );
		$this->assertSame( 'manage_options', $taxonomy->cap->edit_terms );
		$this->assertSame( 'manage_options', $taxonomy->cap->delete_terms );
		$this->assertSame( 'edit_posts', $taxonomy->cap->assign_terms );
	}

	public function test_setting_a_term_writes_the_meta(): void {
		wp_set_object_terms( $this->post_id, array( $this->term_id( 4 ) ), Taxonomy::NAME );

		$this->assertSame( '4', get_post_meta( $this->post_id, Meta::KEY, true ) );
	}

	public function test_changing_the_term_changes_the_meta(): void {
		wp_set_object_terms( $this->post_id, array( $this->term_id( 4 ) ), Taxonomy::NAME );
		wp_set_object_terms( $this->post_id, array( $this->term_id( 2 ) ), Taxonomy::NAME );

		$this->assertSame( array( '2-stars' ), $this->slugs() );
		$this->assertSame( '2', get_post_meta( $this->post_id, Meta::KEY, true ) );
	}

	public function test_clearing_the_terms_deletes_the_meta(): void {
		wp_set_object_terms( $this->post_id, array( $this->term_id( 4 ) ), Taxonomy::NAME );
		wp_set_object_terms( $this->post_id, array(), Taxonomy::NAME );

		$this->assertFalse( metadata_exists( 'post', $this->post_id, Meta::KEY ) );
	}

	public function test_removing_the_term_deletes_the_meta(): void {
		wp_set_object_terms( $this->post_id, array( $this->term_id( 4 ) ), Taxonomy::NAME );
		wp_remove_object_terms( $this->post_id, array( $this->term_id( 4 ) ), Taxonomy::NAME );

		$this->assertFalse( metadata_exists( 'post', $this->post_id, Meta::KEY ) );
	}

	public function test_two_terms_at_once_keep_only_the_last(): void {
		wp_set_object_terms( $this->post_id, array( $this->term_id( 5 ), $this->term_id( 2 ) ), Taxonomy::NAME );

		$this->assertSame( array( '2-stars' ), $this->slugs() );
		$this->assertSame( '2', get_post_meta( $this->post_id, Meta::KEY, true ) );
	}

	public function test_an_appended_term_replaces_the_first(): void {
		wp_set_object_terms( $this->post_id, array( $this->term_id( 3 ) ), Taxonomy::NAME );
		wp_set_object_terms( $this->post_id, array( $this->term_id( 1 ) ), Taxonomy::NAME, true );

		$this->assertSame( array( '1-star' ), $this->slugs() );
		$this->assertSame( '1', get_post_meta( $this->post_id, Meta::KEY, true ) );
	}

	public function test_deleting_the_term_deletes_the_meta(): void {
		wp_set_object_terms( $this->post_id, array( $this->term_id( 4 ) ), Taxonomy::NAME );

		wp_delete_term( $this->term_id( 4 ), Taxonomy::NAME );

		$this->assertSame( array(), $this->slugs() );
		$this->assertFalse( metadata_exists( 'post', $this->post_id, Meta::KEY ) );
	}

	public function test_other_taxonomies_leave_the_meta_alone(): void {
		wp_set_object_terms( $this->post_id, array( $this->term_id( 4 ) ), Taxonomy::NAME );
		wp_set_object_terms( $this->post_id, array( 'news' ), 'post_tag' );

		$this->assertSame( '4', get_post_meta( $this->post_id, Meta::KEY, true ) );
	}

	public function test_meta_orders_a_query_and_leaves_unrated_posts_out(): void {
		$three = self::factory()->post->create();
		$five  = self::factory()->post->create();
		wp_set_object_terms( $this->post_id, array( $this->term_id( 1 ) ), Taxonomy::NAME );
		wp_set_object_terms( $three, array( $this->term_id( 3 ) ), Taxonomy::NAME );
		wp_set_object_terms( $five, array( $this->term_id( 5 ) ), Taxonomy::NAME );
		self::factory()->post->create(); // Unrated.

		$query = new WP_Query(
			array(
				'fields'   => 'ids',
				'meta_key' => Meta::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- the query under test.
				'orderby'  => 'meta_value_num',
				'order'    => 'DESC',
			)
		);

		$this->assertSame( array( $five, $three, $this->post_id ), $query->posts );
	}

	public function test_no_new_term_can_be_added(): void {
		$result = wp_insert_term( 'Six stars', Taxonomy::NAME, array( 'slug' => '6-stars' ) );

		$this->assertWPError( $result );
		$this->assertSame( 'starratr_fixed_vocabulary', $result->get_error_code() );
	}

	public function test_terms_of_other_taxonomies_can_still_be_added(): void {
		$this->assertIsArray( wp_insert_term( 'News', 'post_tag' ) );
	}

	public function test_repair_cuts_two_terms_to_the_highest_and_writes_the_meta(): void {
		remove_action( 'set_object_terms', array( Meta::class, 'on_terms_set' ) );
		wp_set_object_terms( $this->post_id, array( $this->term_id( 2 ), $this->term_id( 4 ) ), Taxonomy::NAME );
		add_action( 'set_object_terms', array( Meta::class, 'on_terms_set' ), 10, 6 );

		Meta::repair();

		$this->assertSame( array( '4-stars' ), $this->slugs() );
		$this->assertSame( '4', get_post_meta( $this->post_id, Meta::KEY, true ) );
	}

	public function test_repair_deletes_meta_that_has_no_term(): void {
		update_post_meta( $this->post_id, Meta::KEY, 5 );

		Meta::repair();

		$this->assertFalse( metadata_exists( 'post', $this->post_id, Meta::KEY ) );
	}
}
