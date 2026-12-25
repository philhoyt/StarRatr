<?php
/**
 * Stand-ins for QuickPostr's extension API, which exists only when that
 * plugin is active. PHPStan reads this for the signatures; the integration
 * tests load it to record what StarRatr registers.
 *
 * @package StarRatr
 */

declare(strict_types=1);

if ( ! function_exists( 'quickpostr_register_extension' ) ) {
	/**
	 * Record a registration in $GLOBALS['starratr_test_quickpostr_extensions'].
	 *
	 * @param string               $name Extension name.
	 * @param array<string, mixed> $args Extension definition.
	 * @return bool
	 */
	function quickpostr_register_extension( string $name, array $args ): bool {
		$GLOBALS['starratr_test_quickpostr_extensions'][ $name ] = $args;
		return true;
	}
}
