<?php
/**
 * Plugin Name:       Storefront Hours
 * Description:       A block that shows opening hours with a live "Open now" status, holiday hours and structured data.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Branislav Stojanović
 * Author URI:        https://github.com/banestojanovic
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       storefront-hours
 *
 * @package StorefrontHours
 */

declare( strict_types=1 );

namespace StorefrontHours;

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';

		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$file = __DIR__ . '/includes/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

add_action(
	'init',
	static function (): void {
		register_block_type( __DIR__ . '/build/hours' );
	}
);
