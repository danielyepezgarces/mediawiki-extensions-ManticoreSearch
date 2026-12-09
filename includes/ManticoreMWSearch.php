<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\ManticoreSearch;

use MediaWiki\MediaWikiServices;
use SearchDatabase;

/**
 * Manticore Search engine integration for MediaWiki 1.48+.
 */
class ManticoreMWSearch extends SearchDatabase {

	/** @var array<int, string> */
	public array $categories = [];
	/** @var array<int, string> */
	public array $exc_categories = [];
	public ?ManticoreClient $manticoreClient = null;

	public static function initialize(): void {
		global $wgSearchType, $wgDisableSearchUpdate;

		if ( $wgSearchType === 'ManticoreMWSearch' || $wgSearchType === 'SphinxMWSearch' ) {
			$wgDisableSearchUpdate = true;
		}
	}

	/**
	 * @inheritDoc
	 */
	protected function doSearchTextInDB( $term ) {
		return $this->searchText( $term );
	}

	/**
	 * @inheritDoc
	 */
	protected function doSearchTitleInDB( $term ) {
		return $this->searchText( '@page_title ^' . $term . '*' );
	}

	public static function prefixSearch(
		array $namespaces,
		string $term,
		int $limit,
		array &$results,
		int $offset = 0
	): bool {
		return self::infixSearch( $namespaces, '^' . $term, $limit, $results, $offset );
	}

	public static function infixSearch(
		array $namespaces,
		string $term,
		int $limit,
		array &$results,
		int $offset = 0
	): bool {
		$searchEngine = new self( MediaWikiServices::getInstance()->getDBLoadBalancerFactory() );
		$searchEngine->namespaces = $namespaces;
		$searchEngine->setLimitOffset( $limit, $offset );
		$resultSet = $searchEngine->searchText( '@page_title ' . $term . '*' );
		$results = [];
		if ( $resultSet ) {
			while ( $res = $resultSet->next() ) {
				$results[] = $res->getTitle()->getPrefixedText();
			}
		}
		return false;
	}

	public function getClient(): ManticoreClient {
		if ( $this->manticoreClient === null ) {
			$host = (string)ConfigHelper::get( 'ManticoreSearch_host' );
			$port = (int)ConfigHelper::get( 'ManticoreSearch_port' );
			$this->manticoreClient = new ManticoreClient( $host, $port );
		}
		return $this->manticoreClient;
	}

	/**
	 * @param string $term
	 * @return ManticoreMWSearchResultSet|null
	 */
	public function searchText( $term ) {
		$client = $this->getClient();
		$index = (string)ConfigHelper::get( 'ManticoreSearch_index_list' );
		if ( $index === '' || $index === '*' ) {
			$index = (string)ConfigHelper::get( 'ManticoreSearch_index' );
		}

		$filters = [];
		if ( is_array( $this->namespaces ) && $this->namespaces !== [] ) {
			$filters['page_namespace'] = $this->namespaces;
		}

		$maxMatches = (int)ConfigHelper::get( 'ManticoreSearch_maxmatches' );
		$weights = (array)ConfigHelper::get( 'ManticoreSearch_weights' );

		$resultSet = $client->search(
			$index,
			$term,
			$filters,
			$this->offset,
			$this->limit,
			$maxMatches,
			$weights
		);

		if ( $resultSet === false ) {
			return null;
		}

		$dbr = $this->lbFactory->getReplicaDatabase();
		return new ManticoreMWSearchResultSet( $resultSet, $term, $client, $dbr );
	}
}
