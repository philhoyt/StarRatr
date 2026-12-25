<?php
/**
 * PHPUnit bootstrap: loads the WordPress test suite (wp-env sets
 * WP_TESTS_DIR in its containers) with the plugin active.
 *
 * @package StarRatr
 */

declare(strict_types=1);

$starratr_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( false === $starratr_tests_dir ) {
	$starratr_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $starratr_tests_dir . '/includes/functions.php' ) ) {
	echo "WordPress test library not found in {$starratr_tests_dir}. Run the suite with `npm run test:php`.\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI.
	exit( 1 );
}

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' );

require_once $starratr_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		// QuickPostr is not installed here; its API is stubbed so the
		// extension half of the plugin runs.
		require dirname( __DIR__ ) . '/stubs/quickpostr-functions.php';
		require dirname( __DIR__, 2 ) . '/starratr.php';
	}
);

require $starratr_tests_dir . '/includes/bootstrap.php';
