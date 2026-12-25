<?php
/**
 * The starratr/rating block's front-end markup.
 *
 * @package StarRatr
 */

declare(strict_types=1);

use StarRatr\RatingBlock;
use StarRatr\Taxonomy;

/**
 * @covers \StarRatr\RatingBlock
 */
class RatingBlockTest extends WP_UnitTestCase {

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
	 * Render the block the way a Query Loop does: with the post in context.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param array<string, mixed> $context    Block context.
	 * @return string
	 */
	private function render( array $attributes = array(), ?array $context = null ): string {
		$block = new WP_Block(
			array(
				'blockName' => RatingBlock::NAME,
				'attrs'     => $attributes,
			),
			$context ?? array(
				'postId'   => $this->post_id,
				'postType' => 'post',
			)
		);

		return $block->render();
	}

	/**
	 * Give the post under test a rating.
	 *
	 * @param int $rating Rating.
	 */
	private function rate( int $rating ): void {
		wp_set_object_terms( $this->post_id, array( Taxonomy::term_for( $rating )->term_id ), Taxonomy::NAME );
	}

	public function test_block_is_registered_from_block_json(): void {
		$block = WP_Block_Type_Registry::get_instance()->get_registered( RatingBlock::NAME );

		$this->assertNotNull( $block );
		$this->assertSame( 3, $block->api_version );
		$this->assertSame( array( 'postId', 'postType' ), $block->uses_context );
		$this->assertFalse( $block->attributes['linkToArchive']['default'] );
		$this->assertContains( RatingBlock::STYLE_HANDLE, $block->style_handles );
	}

	public function test_renders_five_stars_and_the_text(): void {
		$this->rate( 4 );

		$html = $this->render();

		$this->assertStringContainsString( 'Rated 4 out of 5', $html );
		$this->assertSame( 5, substr_count( $html, '★' ) );
		$this->assertSame( 4, substr_count( $html, 'starratr-star--on' ) );
		$this->assertStringContainsString( 'wp-block-starratr-rating', $html );
		$this->assertStringContainsString( 'aria-hidden="true"', $html );
		$this->assertStringNotContainsString( '<a ', $html );
	}

	public function test_one_star_lights_one(): void {
		$this->rate( 1 );

		$html = $this->render();

		$this->assertStringContainsString( 'Rated 1 out of 5', $html );
		$this->assertSame( 1, substr_count( $html, 'starratr-star--on' ) );
	}

	public function test_links_to_the_archive_when_asked(): void {
		$this->rate( 4 );

		$html = $this->render( array( 'linkToArchive' => true ) );

		$this->assertStringContainsString( 'href="' . esc_url( get_term_link( Taxonomy::term_for( 4 ) ) ) . '"', $html );
		$this->assertSame( 1, substr_count( $html, '</a>' ) );
	}

	public function test_renders_nothing_for_an_unrated_post(): void {
		$this->assertSame( '', trim( $this->render() ) );
	}

	public function test_falls_back_to_the_global_post_without_context(): void {
		$this->rate( 3 );
		$this->go_to( get_permalink( $this->post_id ) );
		setup_postdata( $GLOBALS['post'] = get_post( $this->post_id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited,Squiz.PHP.DisallowMultipleAssignments.Found -- test fixture.

		$this->assertStringContainsString( 'Rated 3 out of 5', $this->render( array(), array() ) );
	}

	public function test_view_is_null_without_a_post(): void {
		$this->assertNull( RatingBlock::view( 0 ) );
	}
}
