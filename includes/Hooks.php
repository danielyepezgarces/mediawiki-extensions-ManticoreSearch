<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\ManticoreSearch;

use MediaWiki\Search\Hook\PrefixSearchBackendHook;

/**
 * Hook handlers for ManticoreSearch (MediaWiki 1.48+).
 */
class Hooks implements PrefixSearchBackendHook {

	/**
	 * @inheritDoc
	 */
	public function onPrefixSearchBackend( $namespaces, $search, $limit, &$results, $offset ) {
		if ( ConfigHelper::get( 'EnableManticorePrefixSearch' ) ) {
			return ManticoreMWSearch::prefixSearch( $namespaces, $search, $limit, $results, $offset );
		}
		if ( ConfigHelper::get( 'EnableManticoreInfixSearch' ) ) {
			return ManticoreMWSearch::infixSearch( $namespaces, $search, $limit, $results, $offset );
		}
		return true;
	}
}
