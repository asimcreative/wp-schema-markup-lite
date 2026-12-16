<?php
/**
 * PHPUnit bootstrap.
 *
 * The schema builders are plain PHP and are tested without WordPress.
 * ABSPATH is defined so the "defined( 'ABSPATH' ) || exit;" guard at the top
 * of each class file passes.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
