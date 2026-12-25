<?php
/**
 * QuickPostr composer integration.
 *
 * @package StarRatr
 */

declare(strict_types=1);

namespace StarRatr;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Rating chip with QuickPostr's composer extension API
 * (QuickPostr 0.21.0 and later). Without QuickPostr this class does nothing
 * and ratings are set in the editor's taxonomy panel.
 */
final class QuickPostr {

	/**
	 * Extension name, the key under `quickpostr_ext` in the post request.
	 */
	public const EXTENSION = 'rating';

	/**
	 * Script handle QuickPostr enqueues alongside the composer.
	 */
	public const SCRIPT_HANDLE = 'starratr-quickpostr';

	/**
	 * QuickPostr's registry script, which the chip registers into.
	 */
	private const REGISTRY_HANDLE = 'quickpostr-extensions';

	/**
	 * Register the chip script. Registered only: QuickPostr enqueues it where
	 * the composer renders.
	 */
	public static function register_script(): void {
		$asset_file = STARRATR_PATH . 'build/quickpostr.asset.php';
		if ( ! function_exists( 'quickpostr_register_extension' ) || ! file_exists( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		wp_register_script(
			self::SCRIPT_HANDLE,
			STARRATR_URL . 'build/quickpostr.js',
			array_merge( array( self::REGISTRY_HANDLE ), $asset['dependencies'] ),
			$asset['version'],
			array( 'in_footer' => true )
		);
		wp_set_script_translations( self::SCRIPT_HANDLE, 'starratr' );
	}

	/**
	 * Register the `rating` extension. Runs on `quickpostr_register_extensions`.
	 */
	public static function register_extension(): void {
		if ( ! function_exists( 'quickpostr_register_extension' ) ) {
			return;
		}

		quickpostr_register_extension(
			self::EXTENSION,
			array(
				'script'        => self::SCRIPT_HANDLE,
				// The block's stylesheet, which also styles the chip's stars.
				'style'         => RatingBlock::STYLE_HANDLE,
				'schema'        => self::schema(),
				'save_callback' => array( self::class, 'save' ),
				// The row name under Settings > QuickPostr > Chip Order
				// (QuickPostr 0.24.0+; older versions ignore it).
				'label'         => __( 'Rating', 'starratr' ),
			)
		);
	}

	/**
	 * JSON Schema for the extension value: a whole number of stars.
	 *
	 * @return array{type: string, minimum: int, maximum: int}
	 */
	public static function schema(): array {
		return array(
			'type'    => 'integer',
			'minimum' => Taxonomy::MIN,
			'maximum' => Taxonomy::MAX,
		);
	}

	/**
	 * Give the post its rating term, replacing any it had.
	 *
	 * QuickPostr calls this after the post is committed, with a value core
	 * has validated against schema(). The meta mirror follows through
	 * `set_object_terms`.
	 *
	 * @param mixed    $value The submitted `quickpostr_ext.rating` value.
	 * @param \WP_Post $post  The post being created or updated.
	 * @return \WP_Error|null Error when nothing was saved.
	 */
	public static function save( mixed $value, \WP_Post $post ): ?\WP_Error {
		$taxonomy = get_taxonomy( Taxonomy::NAME );
		if ( ! $taxonomy || ! is_object_in_taxonomy( $post->post_type, Taxonomy::NAME ) ) {
			return new \WP_Error( 'starratr_not_ratable', __( 'This post type cannot be rated.', 'starratr' ) );
		}

		if ( ! current_user_can( $taxonomy->cap->assign_terms ) ) {
			return new \WP_Error( 'starratr_forbidden', __( 'You are not allowed to rate posts.', 'starratr' ) );
		}

		$term = is_numeric( $value ) ? Taxonomy::term_for( (int) $value ) : null;
		if ( ! $term ) {
			return new \WP_Error( 'starratr_invalid_rating', __( 'A rating is a whole number from 1 to 5.', 'starratr' ) );
		}

		$result = wp_set_object_terms( $post->ID, array( $term->term_id ), Taxonomy::NAME );

		return is_wp_error( $result ) ? $result : null;
	}
}
