<?php
/**
 * The starratr/rating block.
 *
 * @package StarRatr
 */

declare(strict_types=1);

namespace StarRatr;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the dynamic rating block and supplies what its render.php shows.
 */
final class RatingBlock {

	/**
	 * Block name, as in block.json.
	 */
	public const NAME = 'starratr/rating';

	/**
	 * Handle core gives the block's `style` file. QuickPostr enqueues the
	 * same stylesheet for the composer chip.
	 */
	public const STYLE_HANDLE = 'starratr-rating-style';

	/**
	 * Built block directory, holding block.json, render.php and the scripts.
	 */
	private const BUILD_DIR = 'build/blocks/rating';

	/**
	 * Register the block type from its built block.json.
	 */
	public static function register(): void {
		$dir = STARRATR_PATH . self::BUILD_DIR;
		if ( ! file_exists( $dir . '/block.json' ) ) {
			return;
		}

		register_block_type_from_metadata( $dir );
	}

	/**
	 * What the block shows for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array{rating: int, label: string, url: string}|null Null when the post has no rating.
	 */
	public static function view( int $post_id ): ?array {
		$term   = $post_id > 0 ? Taxonomy::term_of( $post_id ) : null;
		$rating = $term ? Taxonomy::rating_of( $term ) : null;
		if ( null === $term || null === $rating ) {
			return null;
		}

		$url = get_term_link( $term );

		return array(
			'rating' => $rating,
			/* translators: 1: the post's rating, 2: the highest possible rating. */
			'label'  => sprintf( __( 'Rated %1$d out of %2$d', 'starratr' ), $rating, Taxonomy::MAX ),
			'url'    => is_wp_error( $url ) ? '' : $url,
		);
	}
}
