<?php

declare( strict_types=1 );

use MediaWiki\Extension\ManticoreSearch\ManticoreMWSearch;

/**
 * Backwards-compatibility alias for installations migrating from SphinxSearch
 * that still have `$wgSearchType = 'SphinxMWSearch';` in LocalSettings.php.
 */
class SphinxMWSearch extends ManticoreMWSearch {
}
