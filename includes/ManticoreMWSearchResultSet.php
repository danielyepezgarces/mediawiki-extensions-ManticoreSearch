<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\ManticoreSearch;

use SearchResultSet;
use Wikimedia\Rdbms\IReadableDatabase;

/**
 * SearchResultSet implementation for Manticore Search.
 */
class ManticoreMWSearchResultSet extends SearchResultSet {

	public int $mNdx = 0;
	public string $mSuggestion = '';
	public int $total_hits = 0;

	/** @var array<int, \stdClass> */
	private array $mResultSet = [];
	/** @var string[] */
	private array $mTerms = [];

	public function __construct(
		array $resultSet,
		string $terms,
		private readonly ManticoreClient $manticoreClient,
		private readonly IReadableDatabase $db,
	) {
		global $wgSearchHighlightBoundaries;

		if ( isset( $resultSet['matches'] ) && is_array( $resultSet['matches'] ) ) {
			$this->total_hits = (int)( $resultSet['total_found'] ?? 0 );
			foreach ( array_keys( $resultSet['matches'] ) as $id ) {
				$row = $this->db->newSelectQueryBuilder()
					->select( [ 'page_id', 'page_title', 'page_namespace' ] )
					->from( 'page' )
					->where( [ 'page_id' => (int)$id ] )
					->caller( __METHOD__ )
					->fetchRow();
				if ( $row ) {
					$this->mResultSet[] = $row;
				}
			}
		}

		$this->mTerms = preg_split(
			"/$wgSearchHighlightBoundaries+/ui",
			$terms,
			-1,
			PREG_SPLIT_NO_EMPTY
		) ?: [];
	}

	public function numRows(): int {
		return count( $this->mResultSet );
	}

	public function getTotalHits(): int {
		return $this->total_hits;
	}

	public function termMatches(): array {
		return $this->mTerms;
	}

	public function next() {
		if ( isset( $this->mResultSet[$this->mNdx] ) ) {
			$row = $this->mResultSet[$this->mNdx];
			$this->mNdx++;
			return new ManticoreMWSearchResult( $row, $this->manticoreClient );
		}
		return false;
	}

	public function hasSuggestion(): bool {
		return false;
	}
}
