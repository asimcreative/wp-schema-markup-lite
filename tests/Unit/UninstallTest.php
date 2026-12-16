<?php
/**
 * Checks that uninstall.php removes the settings and post meta.
 *
 * Each test runs in its own process because uninstall.php declares a
 * function and can only be loaded once per process.
 *
 * @package AsimSaleem\SchemaMarkupLite
 */

namespace AsimSaleem\SchemaMarkupLite\Tests\Unit;

use AsimSaleem\SchemaMarkupLite\Output;
use AsimSaleem\SchemaMarkupLite\Settings;
use PHPUnit\Framework\TestCase;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class UninstallTest extends TestCase {

	protected function setUp(): void {
		require_once dirname( __DIR__ ) . '/stubs/uninstall-stubs.php';
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'wp-schema-markup-lite/wp-schema-markup-lite.php' );
		}
		$GLOBALS['wpsml_test_deleted'] = array();
		$GLOBALS['wpsml_test_blog']    = 0;
	}

	public function test_single_site_deletes_option_and_meta() {
		$GLOBALS['wpsml_test_multisite'] = false;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame(
			array( '0:option:' . Settings::OPTION, '0:meta:' . Output::DISABLE_META ),
			$GLOBALS['wpsml_test_deleted']
		);
	}

	public function test_multisite_cleans_every_site() {
		$GLOBALS['wpsml_test_multisite'] = true;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame(
			array(
				'1:option:' . Settings::OPTION,
				'1:meta:' . Output::DISABLE_META,
				'2:option:' . Settings::OPTION,
				'2:meta:' . Output::DISABLE_META,
			),
			$GLOBALS['wpsml_test_deleted']
		);
	}
}
