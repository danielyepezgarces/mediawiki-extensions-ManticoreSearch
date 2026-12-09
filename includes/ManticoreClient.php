<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\ManticoreSearch;

use PDO;
use PDOException;

/**
 * Lightweight Manticore Search client using PDO over the MySQL protocol (port 9306).
 * Compatible with PHP 8.3 - 8.6+.
 */
class ManticoreClient {

	private ?PDO $pdo = null;
	private string $lastError = '';

	public function __construct(
		private readonly string $host = '127.0.0.1',
		private readonly int $port = 9306,
	) {
	}

	private function connect(): ?PDO {
		if ( $this->pdo !== null ) {
			return $this->pdo;
		}

		try {
			$dsn = sprintf( 'mysql:host=%s;port=%d;charset=utf8mb4', $this->host, $this->port );
			$this->pdo = new PDO( $dsn, '', '', [
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				PDO::ATTR_EMULATE_PREPARES => true,
			] );
			return $this->pdo;
		} catch ( PDOException $e ) {
			$this->lastError = $e->getMessage();
			return null;
		}
	}

	/**
	 * Execute a ManticoreQL SELECT query and return matches + total_found.
	 *
	 * @param string $index
	 * @param string $matchQuery
	 * @param array<string, mixed> $filters
	 * @param int $offset
	 * @param int $limit
	 * @param int $maxMatches
	 * @param array<string, int> $fieldWeights
	 * @return array{matches: array<int, array<string, mixed>>, total_found: int}|false
	 */
	public function search(
		string $index,
		string $matchQuery,
		array $filters = [],
		int $offset = 0,
		int $limit = 20,
		int $maxMatches = 1000,
		array $fieldWeights = []
	): array|false {
		$pdo = $this->connect();
		if ( $pdo === null ) {
			return false;
		}

		$where = [ 'MATCH(' . $pdo->quote( $matchQuery ) . ')' ];
		foreach ( $filters as $column => $values ) {
			if ( is_array( $values ) && $values !== [] ) {
				$intVals = implode( ',', array_map( 'intval', $values ) );
				$where[] = "$column IN ($intVals)";
			}
		}

		$options = [ 'max_matches=' . $maxMatches ];
		if ( $fieldWeights !== [] ) {
			$parts = [];
			foreach ( $fieldWeights as $field => $weight ) {
				$parts[] = $field . '=' . (int)$weight;
			}
			$options[] = 'field_weights=(' . implode( ',', $parts ) . ')';
		}

		$sql = sprintf(
			'SELECT id, page_namespace, page_is_redirect FROM %s WHERE %s LIMIT %d, %d OPTION %s',
			$index,
			implode( ' AND ', $where ),
			$offset,
			$limit,
			implode( ', ', $options )
		);

		try {
			$stmt = $pdo->query( $sql );
			$rows = $stmt ? $stmt->fetchAll() : [];

			$metaStmt = $pdo->query( 'SHOW META LIKE \'total_found\'' );
			$totalFound = count( $rows );
			if ( $metaStmt ) {
				$metaRow = $metaStmt->fetch();
				if ( $metaRow && isset( $metaRow['Value'] ) ) {
					$totalFound = (int)$metaRow['Value'];
				}
			}

			$matches = [];
			foreach ( $rows as $row ) {
				$matches[(int)$row['id']] = $row;
			}

			return [
				'matches' => $matches,
				'total_found' => $totalFound,
			];
		} catch ( PDOException $e ) {
			$this->lastError = $e->getMessage();
			return false;
		}
	}

	/**
	 * Generate highlighted snippets using Manticore CALL SNIPPETS().
	 *
	 * @return string[]|false
	 */
	public function buildExcerpts(
		string $text,
		string $index,
		string $words,
		string $beforeMatch = '(searchmatch)',
		string $afterMatch = '(/searchmatch)',
		int $limit = 150,
		int $around = 75
	): array|false {
		$pdo = $this->connect();
		if ( $pdo === null ) {
			return false;
		}

		$sql = sprintf(
			'CALL SNIPPETS(%s, %s, %s, %s AS before_match, %s AS after_match, %d AS limit, %d AS around)',
			$pdo->quote( $text ),
			$pdo->quote( $index ),
			$pdo->quote( $words ),
			$pdo->quote( $beforeMatch ),
			$pdo->quote( $afterMatch ),
			$limit,
			$around
		);

		try {
			$stmt = $pdo->query( $sql );
			$row = $stmt ? $stmt->fetch() : false;
			if ( $row && isset( $row['snippet'] ) ) {
				return [ (string)$row['snippet'] ];
			}
			return [ '' ];
		} catch ( PDOException $e ) {
			$this->lastError = $e->getMessage();
			return false;
		}
	}

	public function getLastError(): string {
		return $this->lastError;
	}
}
