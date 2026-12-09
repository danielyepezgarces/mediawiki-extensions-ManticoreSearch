<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\ManticoreSearch;

use MediaWiki\MediaWikiServices;

/**
 * Resolves ManticoreSearch configuration with backwards-compatible fallback
 * to legacy SphinxSearch global variables ($wgSphinxSearch_*).
 */
class ConfigHelper {

	/**
	 * Map of new config keys (without wg prefix) to legacy global names.
	 */
	private const LEGACY_MAP = [
		'ManticoreSearch_host' => 'wgSphinxSearch_host',
		'ManticoreSearch_port' => 'wgSphinxSearch_port',
		'ManticoreSearch_index' => 'wgSphinxSearch_index',
		'ManticoreSearch_index_list' => 'wgSphinxSearch_index_list',
		'ManticoreSearch_index_weights' => 'wgSphinxSearch_index_weights',
		'ManticoreSearch_maxmatches' => 'wgSphinxSearch_maxmatches',
		'ManticoreSearch_cutoff' => 'wgSphinxSearch_cutoff',
		'ManticoreSearch_weights' => 'wgSphinxSearch_weights',
		'ManticoreSearchMWHighlighter' => 'wgSphinxSearchMWHighlighter',
		'ManticoreSuggestMode' => 'wgSphinxSuggestMode',
		'ManticoreSearchAspellPath' => 'wgSphinxSearchAspellPath',
		'ManticoreSearchPersonalDictionary' => 'wgSphinxSearchPersonalDictionary',
		'EnableManticoreInfixSearch' => 'wgEnableSphinxInfixSearch',
		'EnableManticorePrefixSearch' => 'wgEnableSphinxPrefixSearch',
	];

	public static function get( string $key ): mixed {
		$config = MediaWikiServices::getInstance()->getMainConfig();
		$legacyGlobal = self::LEGACY_MAP[$key] ?? null;

		if ( $legacyGlobal !== null && isset( $GLOBALS[$legacyGlobal] ) ) {
			// Legacy port 9312 (SphinxAPI) should map to 9306 (ManticoreQL) unless overridden
			if ( $key === 'ManticoreSearch_port' && (int)$GLOBALS[$legacyGlobal] === 9312 ) {
				return 9306;
			}
			return $GLOBALS[$legacyGlobal];
		}

		return $config->get( $key );
	}
}
