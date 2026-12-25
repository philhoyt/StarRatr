<?php
/**
 * The rating post meta, a mirror of the term.
 *
 * @package StarRatr
 */

declare(strict_types=1);

namespace StarRatr;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps `starratr_rating` post meta equal to the post's rating term.
 *
 * `WP_Query` cannot order by a term, so the rating is also stored as an
 * integer for `orderby => meta_value_num`. The term is the source of truth:
 * the meta is written only here, and follows the term however it was set
 * (composer, editor, REST, PHP).
 */
final class Meta {

	/**
	 * Meta key.
	 */
	public const KEY = 'starratr_rating';

	/**
	 * Register the meta: an integer nobody but this class may write.
	 */
	public static function register(): void {
		register_post_meta(
			'post',
			self::KEY,
			array(
				'type'          => 'integer',
				'single'        => true,
				'description'   => __( 'Rating from 1 to 5, mirrored from the rating term.', 'starratr' ),
				'show_in_rest'  => false,
				// Denies edit_post_meta, add_post_meta and delete_post_meta for
				// this key, so the Custom Fields box and XML-RPC cannot write it.
				'auth_callback' => '__return_false',
			)
		);
	}

	/**
	 * After a post's terms are set: keep one rating term, then mirror it.
	 *
	 * Runs on `set_object_terms`, which also fires for each post when a term
	 * is deleted.
	 *
	 * @param int        $object_id  Post ID.
	 * @param array      $terms      Terms as passed in (unused).
	 * @param array      $tt_ids     Term taxonomy IDs that were set.
	 * @param string     $taxonomy   Taxonomy.
	 * @param bool       $append     Whether the terms were appended (unused).
	 * @param array|null $old_tt_ids Term taxonomy IDs before the call.
	 */
	public static function on_terms_set( $object_id, $terms, $tt_ids, $taxonomy, $append = false, $old_tt_ids = array() ): void {
		if ( Taxonomy::NAME !== $taxonomy ) {
			return;
		}

		$post_id = (int) $object_id;
		$added   = array_diff( array_map( 'intval', (array) $tt_ids ), array_map( 'intval', (array) $old_tt_ids ) );

		self::keep_one( $post_id, $added );
		self::sync( $post_id );
	}

	/**
	 * After terms are removed from a post with `wp_remove_object_terms()`,
	 * which does not fire `set_object_terms`.
	 *
	 * @param int    $object_id Post ID.
	 * @param array  $tt_ids    Term taxonomy IDs removed (unused).
	 * @param string $taxonomy  Taxonomy.
	 */
	public static function on_terms_removed( $object_id, $tt_ids, $taxonomy ): void {
		if ( Taxonomy::NAME === $taxonomy ) {
			self::sync( (int) $object_id );
		}
	}

	/**
	 * Cut a post's rating terms down to one.
	 *
	 * The newest wins: the last of the terms just added, so a second rating
	 * replaces the first whether it was appended or sent alongside it. With
	 * nothing newly added (a repair), the highest rating is kept.
	 *
	 * @param int   $post_id Post ID.
	 * @param int[] $added   Term taxonomy IDs added by the call being handled, in order.
	 */
	private static function keep_one( int $post_id, array $added = array() ): void {
		$terms = Taxonomy::terms_of( $post_id );
		if ( count( $terms ) < 2 ) {
			return;
		}

		$keep = self::newest( $terms, $added );
		$drop = array();
		foreach ( $terms as $term ) {
			if ( $term->term_id !== $keep->term_id ) {
				$drop[] = $term->term_id;
			}
		}

		wp_remove_object_terms( $post_id, $drop, Taxonomy::NAME );
	}

	/**
	 * Pick the term to keep out of several.
	 *
	 * @param \WP_Term[] $terms The post's rating terms, two or more.
	 * @param int[]      $added Term taxonomy IDs just added, in order.
	 * @return \WP_Term
	 */
	private static function newest( array $terms, array $added ): \WP_Term {
		$by_tt_id = array();
		foreach ( $terms as $term ) {
			$by_tt_id[ $term->term_taxonomy_id ] = $term;
		}

		foreach ( array_reverse( $added ) as $tt_id ) {
			if ( isset( $by_tt_id[ $tt_id ] ) ) {
				return $by_tt_id[ $tt_id ];
			}
		}

		usort(
			$terms,
			static fn( \WP_Term $a, \WP_Term $b ): int => (int) Taxonomy::rating_of( $b ) <=> (int) Taxonomy::rating_of( $a )
		);

		return $terms[0];
	}

	/**
	 * Write the meta from the post's current term; no term deletes it.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function sync( int $post_id ): void {
		$term   = Taxonomy::term_of( $post_id );
		$rating = $term ? Taxonomy::rating_of( $term ) : null;

		if ( null === $rating ) {
			delete_post_meta( $post_id, self::KEY );
			return;
		}

		update_post_meta( $post_id, self::KEY, $rating );
	}

	/**
	 * Bring every post that has a rating term or the meta back in line.
	 *
	 * Runs once per plugin version. It covers ratings assigned while the
	 * plugin was inactive, when nothing was listening.
	 */
	public static function repair(): void {
		$term_ids = get_terms(
			array(
				'taxonomy'   => Taxonomy::NAME,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		$tagged   = is_array( $term_ids ) && $term_ids ? get_objects_in_term( $term_ids, Taxonomy::NAME ) : array();

		$with_meta = get_posts(
			array(
				'post_type'        => 'any',
				'post_status'      => 'any',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'meta_key'         => self::KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off repair on version change.
				'no_found_rows'    => true,
				'suppress_filters' => true,
			)
		);

		$post_ids = array_unique( array_map( 'intval', array_merge( is_array( $tagged ) ? $tagged : array(), $with_meta ) ) );
		foreach ( $post_ids as $post_id ) {
			self::keep_one( $post_id );
			self::sync( $post_id );
		}
	}
}
