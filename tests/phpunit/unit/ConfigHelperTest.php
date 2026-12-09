<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\ManticoreSearch\Tests\Unit;

use MediaWiki\Extension\ManticoreSearch\ConfigHelper;
use MediaWikiUnitTestCase;

/**
 * @covers \MediaWiki\Extension\ManticoreSearch\ConfigHelper
 */
class ConfigHelperTest extends MediaWikiUnitTestCase {

	protected function tearDown(): void {
		unset(
			$GLOBALS['wgSphinxSearch_host'],
			$GLOBALS['wgSphinxSearch_port']
		);
		parent::tearDown();
	}

	public function testLegacyHostFallback(): void {
		$GLOBALS['wgSphinxSearch_host'] = '10.0.0.5';
		$this->assertSame( '10.0.0.5', ConfigHelper::get( 'ManticoreSearch_host' ) );
	}

	public function testLegacyPort9312MapsTo9306(): void {
		$GLOBALS['wgSphinxSearch_port'] = 9312;
		$this->assertSame( 9306, ConfigHelper::get( 'ManticoreSearch_port' ) );
	}

	public function testCustomLegacyPortIsPreserved(): void {
		$GLOBALS['wgSphinxSearch_port'] = 9399;
		$this->assertSame( 9399, ConfigHelper::get( 'ManticoreSearch_port' ) );
	}
}
