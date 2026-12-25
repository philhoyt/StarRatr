<?php
/**
 * The rating taxonomy.
 *
 * @package StarRatr
 */

declare(strict_types=1);

namespace StarRatr;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers `starratr_rating` and its five fixed terms.
 *
 * A term's slug is its identity: `1-star`, `2-stars` … `5-stars`. The name
 * can be edited by an administrator; the slug is what maps a term to a number.
 */
final class Taxonomy {

	/**
	 * Taxonomy name.
	 */
	public const NAME = 'starratr_rating';

	/**
	 * Lowest rating.
	 */
	public const MIN = 1;

	/**
	 * Highest rating.
	 */
	public const MAX = 5;

	/**
	 * True while seed() is inserting, so guard_vocabulary() lets it through.
	 *
	 * @var bool
	 */
	private static bool $seeding = false;

	/**
	 * Register the taxonomy on posts.
	 */
	public static function register(): void {
		register_taxonomy(
			self::NAME,
			'post',
			array(
				'labels'            => array(
					'name'          => __( 'Ratings', 'starratr' ),
					'singular_name' => __( 'Rating', 'starratr' ),
					'search_items'  => __( 'Search ratings', 'starratr' ),
					'all_items'     => __( 'All ratings', 'starratr' ),
					'edit_item'     => __( 'Edit rating', 'starratr' ),
					'update_item'   => __( 'Update rating', 'starratr' ),
					'menu_name'     => __( 'Ratings', 'starratr' ),
				),
				'public'            => true,
				'hierarchical'      => false,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'show_tagcloud'     => false,
				'rewrite'           => array( 'slug' => 'rating' ),
				// The vocabulary is fixed: anyone who can write posts can rate
				// one, only administrators can touch the terms themselves.
				'capabilities'      => array(
					'manage_terms' => 'manage_options',
					'edit_terms'   => 'manage_options',
					'delete_terms' => 'manage_options',
					'assign_terms' => 'edit_posts',
				),
			)
		);
	}

	/**
	 * The slug of a rating's term.
	 *
	 * @param int $rating Rating, MIN to MAX.
	 * @return string
	 */
	public static function slug( int $rating ): string {
		return 1 === $rating ? '1-star' : $rating . '-stars';
	}

	/**
	 * Create whichever of the five terms are missing.
	 */
	public static function seed(): void {
		self::$seeding = true;

		for ( $rating = self::MIN; $rating <= self::MAX; $rating++ ) {
			if ( self::term_for( $rating ) ) {
				continue;
			}

			wp_insert_term(
				/* translators: %d: number of stars. */
				sprintf( _n( '%d star', '%d stars', $rating, 'starratr' ), $rating ),
				self::NAME,
				array( 'slug' => self::slug( $rating ) )
			);
		}

		self::$seeding = false;
	}

	/**
	 * Refuse any new term in the taxonomy that seed() did not create.
	 *
	 * The capability map alone does not close this: for a flat taxonomy the
	 * REST terms controller lets anyone with `assign_terms` create a term,
	 * which is how the editor's tag field adds one.
	 *
	 * @param string|\WP_Error $term     Term name, or an earlier error.
	 * @param string           $taxonomy Taxonomy the term is being added to.
	 * @return string|\WP_Error
	 */
	public static function guard_vocabulary( $term, $taxonomy ) {
		if ( self::NAME !== $taxonomy || self::$seeding || is_wp_error( $term ) ) {
			return $term;
		}

		return new \WP_Error(
			'starratr_fixed_vocabulary',
			__( 'Ratings are fixed at one to five stars; new ones cannot be added.', 'starratr' ),
			array( 'status' => 400 )
		);
	}

	/**
	 * The term for a rating.
	 *
	 * @param int $rating Rating.
	 * @return \WP_Term|null Null when out of range or the term is missing.
	 */
	public static function term_for( int $rating ): ?\WP_Term {
		if ( $rating < self::MIN || $rating > self::MAX ) {
			return null;
		}

		$term = get_term_by( 'slug', self::slug( $rating ), self::NAME );

		return $term instanceof \WP_Term ? $term : null;
	}

	/**
	 * The rating a term stands for.
	 *
	 * @param \WP_Term $term A term of this taxonomy.
	 * @return int|null Null for a term that is not one of the five.
	 */
	public static function rating_of( \WP_Term $term ): ?int {
		if ( self::NAME !== $term->taxonomy || 1 !== preg_match( '/^([1-5])-stars?$/', $term->slug, $matches ) ) {
			return null;
		}

		$rating = (int) $matches[1];

		return self::slug( $rating ) === $term->slug ? $rating : null;
	}

	/**
	 * The rating terms on a post, read from the database rather than the
	 * post's term cache, which is stale inside the term-relationship hooks.
	 *
	 * @param int $post_id Post ID.
	 * @return \WP_Term[]
	 */
	public static function terms_of( int $post_id ): array {
		$terms = wp_get_object_terms( $post_id, self::NAME );

		return is_array( $terms ) ? $terms : array();
	}

	/**
	 * A post's rating term: the first of its terms that is one of the five.
	 *
	 * @param int $post_id Post ID.
	 * @return \WP_Term|null
	 */
	public static function term_of( int $post_id ): ?\WP_Term {
		foreach ( self::terms_of( $post_id ) as $term ) {
			if ( null !== self::rating_of( $term ) ) {
				return $term;
			}
		}

		return null;
	}
}
