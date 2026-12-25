<?php
/**
 * Plugin bootstrap.
 *
 * @package StarRatr
 */

declare(strict_types=1);

namespace StarRatr;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires the taxonomy, the meta mirror, the block and the QuickPostr
 * extension to their hooks.
 */
final class Plugin {

	/**
	 * Option holding the plugin version that last ran its setup.
	 */
	public const VERSION_OPTION = 'starratr_version';

	/**
	 * Register every hook. Called once on `plugins_loaded`.
	 */
	public function run(): void {
		add_action( 'init', array( Taxonomy::class, 'register' ) );
		add_action( 'init', array( Meta::class, 'register' ) );
		add_action( 'init', array( RatingBlock::class, 'register' ) );
		add_action( 'init', array( QuickPostr::class, 'register_script' ) );
		add_action( 'init', array( self::class, 'maybe_upgrade' ), 11 );

		add_filter( 'pre_insert_term', array( Taxonomy::class, 'guard_vocabulary' ), 10, 2 );
		add_action( 'set_object_terms', array( Meta::class, 'on_terms_set' ), 10, 6 );
		add_action( 'deleted_term_relationships', array( Meta::class, 'on_terms_removed' ), 10, 3 );

		add_action( 'quickpostr_register_extensions', array( QuickPostr::class, 'register_extension' ) );
	}

	/**
	 * Seed the terms and repair the mirror when the stored version differs
	 * from the running one: a first run without activation (mu-plugin, a
	 * copied folder) or an update.
	 */
	public static function maybe_upgrade(): void {
		if ( STARRATR_VERSION === get_option( self::VERSION_OPTION ) ) {
			return;
		}

		Taxonomy::seed();
		Meta::repair();
		update_option( self::VERSION_OPTION, STARRATR_VERSION );
	}

	/**
	 * Activation: `init` has already fired without this plugin, so the
	 * taxonomy is registered here before the terms are seeded and the
	 * rewrite rules rebuilt.
	 */
	public static function activate(): void {
		Taxonomy::register();
		Taxonomy::seed();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation: drop the taxonomy's rules from the rewrite table.
	 */
	public static function deactivate(): void {
		unregister_taxonomy( Taxonomy::NAME );
		flush_rewrite_rules();
	}
}
