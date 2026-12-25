<?php
/**
 * Plugin Name:       StarRatr
 * Plugin URI:        https://github.com/philhoyt/StarRatr
 * Description:       Rate posts from one to five stars, stored as a taxonomy.
 * Version:           0.1.2
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Phil Hoyt
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       starratr
 *
 * @package StarRatr
 */

declare(strict_types=1);

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STARRATR_VERSION', '0.1.2' );
define( 'STARRATR_FILE', __FILE__ );
define( 'STARRATR_PATH', plugin_dir_path( __FILE__ ) );
define( 'STARRATR_URL', plugin_dir_url( __FILE__ ) );

// StarRatr\Foo\Bar lives in includes/Foo/Bar.php. vendor/ is not shipped, so
// Composer's autoloader is for tooling only.
spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'StarRatr\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$file = STARRATR_PATH . 'includes/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

require_once STARRATR_PATH . 'lib/plugin-update-checker/plugin-update-checker.php';

$starratr_update_checker = PucFactory::buildUpdateChecker(
	'https://github.com/philhoyt/StarRatr/',
	__FILE__,
	'starratr'
);
$starratr_vcs_api        = $starratr_update_checker->getVcsApi();
if ( method_exists( $starratr_vcs_api, 'enableReleaseAssets' ) ) {
	// Only a .zip asset counts, and a release without one reports no update.
	// The default falls back to GitHub's source archive, which installs as
	// <Repo>-<tag>/ and breaks the plugin directory.
	$starratr_vcs_api->enableReleaseAssets( '/\.zip$/i', $starratr_vcs_api::REQUIRE_RELEASE_ASSETS );
}

register_activation_hook( __FILE__, array( \StarRatr\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \StarRatr\Plugin::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		( new \StarRatr\Plugin() )->run();
	}
);
