<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\ManticoreSearch\Tests\Unit;

use MediaWiki\Extension\ManticoreSearch\ManticoreClient;
use MediaWikiUnitTestCase;

/**
 * @covers \MediaWiki\Extension\ManticoreSearch\ManticoreClient
 */
class ManticoreClientTest extends MediaWikiUnitTestCase {

	public function testInitialLastErrorIsEmpty(): void {
		$client = new ManticoreClient( '127.0.0.1', 9306 );
		$this->assertSame( '', $client->getLastError() );
	}

	public function testSearchReturnsFalseOnUnreachablePort(): void {
		// Port 1 is closed/unreachable, so connect() should fail gracefully
		$client = new ManticoreClient( '127.0.0.1', 1 );
		$result = $client->search( 'wiki_main', 'test' );

		$this->assertFalse( $result );
		$this->assertNotSame( '', $client->getLastError() );
	}

	public function testBuildExcerptsReturnsFalseOnUnreachablePort(): void {
		$client = new ManticoreClient( '127.0.0.1', 1 );
		$result = $client->buildExcerpts( 'sample text', 'wiki_main', 'sample' );

		$this->assertFalse( $result );
		$this->assertNotSame( '', $client->getLastError() );
	}
}
