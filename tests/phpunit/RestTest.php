<?php
/**
 * What the REST API can and cannot do to a rating.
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
class RestTest extends WP_Test_REST_TestCase {

	/**
	 * Post under test, owned by the author.
	 *
	 * @var int
	 */
	private int $post_id;

	/**
	 * Author user ID.
	 *
	 * @var int
	 */
	private int $author;

	public function set_up(): void {
		parent::set_up();
		Taxonomy::seed();
		$this->author  = self::factory()->user->create( array( 'role' => 'author' ) );
		$this->post_id = self::factory()->post->create( array( 'post_author' => $this->author ) );
	}

	/**
	 * Send a JSON request to the REST server.
	 *
	 * @param string               $method HTTP method.
	 * @param string               $route  Route.
	 * @param array<string, mixed> $body   JSON body.
	 * @return WP_REST_Response
	 */
	private function send( string $method, string $route, array $body ): WP_REST_Response {
		$request = new WP_REST_Request( $method, $route );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );

		return rest_get_server()->dispatch( $request );
	}

	public function test_a_direct_meta_write_is_not_stored(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$response = $this->send( 'POST', '/wp/v2/posts/' . $this->post_id, array( 'meta' => array( Meta::KEY => 5 ) ) );

		$this->assertFalse( metadata_exists( 'post', $this->post_id, Meta::KEY ) );
		$this->assertArrayNotHasKey( Meta::KEY, (array) ( $response->get_data()['meta'] ?? array() ) );
	}

	public function test_a_direct_meta_write_cannot_change_a_rating(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		wp_set_object_terms( $this->post_id, array( Taxonomy::term_for( 2 )->term_id ), Taxonomy::NAME );

		$this->send( 'POST', '/wp/v2/posts/' . $this->post_id, array( 'meta' => array( Meta::KEY => 5 ) ) );

		$this->assertSame( '2', get_post_meta( $this->post_id, Meta::KEY, true ) );
	}

	public function test_the_meta_is_absent_from_the_post_schema(): void {
		$response = rest_get_server()->dispatch( new WP_REST_Request( 'OPTIONS', '/wp/v2/posts' ) );
		$meta     = $response->get_data()['schema']['properties']['meta']['properties'] ?? array();

		$this->assertArrayNotHasKey( Meta::KEY, $meta );
	}

	public function test_nobody_holds_the_meta_capabilities(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertFalse( current_user_can( 'edit_post_meta', $this->post_id, Meta::KEY ) );
		$this->assertFalse( current_user_can( 'add_post_meta', $this->post_id, Meta::KEY ) );
		$this->assertFalse( current_user_can( 'delete_post_meta', $this->post_id, Meta::KEY ) );
	}

	public function test_an_author_can_rate_through_the_taxonomy_field(): void {
		wp_set_current_user( $this->author );

		$response = $this->send(
			'POST',
			'/wp/v2/posts/' . $this->post_id,
			array( Taxonomy::NAME => array( Taxonomy::term_for( 4 )->term_id ) )
		);

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( '4', get_post_meta( $this->post_id, Meta::KEY, true ) );
	}

	public function test_two_terms_in_one_request_leave_one(): void {
		wp_set_current_user( $this->author );

		$this->send(
			'POST',
			'/wp/v2/posts/' . $this->post_id,
			array( Taxonomy::NAME => array( Taxonomy::term_for( 2 )->term_id, Taxonomy::term_for( 5 )->term_id ) )
		);

		$this->assertCount( 1, wp_get_object_terms( $this->post_id, Taxonomy::NAME ) );
		$this->assertContains( get_post_meta( $this->post_id, Meta::KEY, true ), array( '2', '5' ) );
	}

	/**
	 * @dataProvider roles_that_might_add_terms
	 *
	 * @param string $role Role.
	 */
	public function test_no_role_can_create_a_rating_term( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );

		$response = $this->send( 'POST', '/wp/v2/' . Taxonomy::NAME, array( 'name' => 'Six stars' ) );

		$this->assertGreaterThanOrEqual( 400, $response->get_status() );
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

	/**
	 * @return array<string, array{string}>
	 */
	public function roles_that_might_add_terms(): array {
		return array(
			'author'        => array( 'author' ),
			'administrator' => array( 'administrator' ),
		);
	}

	public function test_an_author_cannot_delete_a_rating_term(): void {
		wp_set_current_user( $this->author );

		$request = new WP_REST_Request( 'DELETE', '/wp/v2/' . Taxonomy::NAME . '/' . Taxonomy::term_for( 3 )->term_id );
		$request->set_param( 'force', true );
		$response = rest_get_server()->dispatch( $request );

		$this->assertSame( 403, $response->get_status() );
		$this->assertNotNull( Taxonomy::term_for( 3 ) );
	}
}
