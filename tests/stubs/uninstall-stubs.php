<?php
/**
 * Minimal WordPress function stubs for the uninstall test.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

if ( ! function_exists( 'is_multisite' ) ) {
	function is_multisite() {
		return ! empty( $GLOBALS['wpsml_test_multisite'] );
	}
}

if ( ! function_exists( 'get_sites' ) ) {
	function get_sites( $args = array() ) {
		return array( 1, 2 );
	}
}

if ( ! function_exists( 'switch_to_blog' ) ) {
	function switch_to_blog( $id ) {
		$GLOBALS['wpsml_test_blog'] = $id;
		return true;
	}
}

if ( ! function_exists( 'restore_current_blog' ) ) {
	function restore_current_blog() {
		$GLOBALS['wpsml_test_blog'] = 0;
		return true;
	}
}

if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $option ) {
		$GLOBALS['wpsml_test_deleted'][] = $GLOBALS['wpsml_test_blog'] . ':option:' . $option;
		return true;
	}
}

if ( ! function_exists( 'delete_post_meta_by_key' ) ) {
	function delete_post_meta_by_key( $key ) {
		$GLOBALS['wpsml_test_deleted'][] = $GLOBALS['wpsml_test_blog'] . ':meta:' . $key;
		return true;
	}
}
