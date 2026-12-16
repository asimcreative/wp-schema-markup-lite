<?php
/**
 * Dependencies of the FAQ block editor script. Written by hand: the script
 * uses the global wp.* packages directly, so there is no build step.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => '1.0.0',
);
