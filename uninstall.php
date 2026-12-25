<?php
/**
 * Uninstall: remove the plugin's options.
 *
 * Rating terms and the `starratr_rating` post meta are content and stay, so
 * reinstalling brings every rating back. Define STARRATR_REMOVE_DATA as true
 * in wp-config.php before deleting the plugin to remove them as well.
 *
 * @package StarRatr
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'starratr_version' );

if ( defined( 'STARRATR_REMOVE_DATA' ) && STARRATR_REMOVE_DATA ) {
	delete_post_meta_by_key( 'starratr_rating' );

	// The plugin is not loaded during uninstall; terms can only be deleted
	// from a registered taxonomy.
	register_taxonomy( 'starratr_rating', 'post' );
	$starratr_term_ids = get_terms(
		array(
			'taxonomy'   => 'starratr_rating',
			'hide_empty' => false,
			'fields'     => 'ids',
		)
	);
	if ( is_array( $starratr_term_ids ) ) {
		foreach ( $starratr_term_ids as $starratr_term_id ) {
			wp_delete_term( (int) $starratr_term_id, 'starratr_rating' );
		}
	}
	unregister_taxonomy( 'starratr_rating' );
}
