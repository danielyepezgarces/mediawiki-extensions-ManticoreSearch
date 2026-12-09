<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\ManticoreSearch;

use MediaWiki\Title\Title;
use RevisionSearchResult;
use SearchHighlighter;
use stdClass;

/**
 * SearchResult implementation for Manticore Search.
 */
class ManticoreMWSearchResult extends RevisionSearchResult {

	public function __construct(
		stdClass $row,
		private readonly ?ManticoreClient $manticoreClient = null,
	) {
		$this->initFromTitle( Title::makeTitle( (int)$row->page_namespace, $row->page_title ) );
	}

	/**
	 * @inheritDoc
	 */
	public function getTextSnippet( $terms = [] ) {
		global $wgAdvancedSearchHighlighting;

		$this->initText();
		$contextlines = 2;
		$contextchars = 75;

		if ( ConfigHelper::get( 'ManticoreSearchMWHighlighter' ) || $this->manticoreClient === null ) {
			$h = new SearchHighlighter();
			if ( $wgAdvancedSearchHighlighting ) {
				return $h->highlightText( $this->mText, $terms, $contextlines, $contextchars );
			}
			return $h->highlightSimple( $this->mText, $terms, $contextlines, $contextchars );
		}

		$index = (string)ConfigHelper::get( 'ManticoreSearch_index' );
		$excerpts = $this->manticoreClient->buildExcerpts(
			(string)$this->mText,
			$index,
			implode( ' ', $terms ),
			'(searchmatch)',
			'(/searchmatch)',
			$contextlines * $contextchars,
			$contextchars
		);

		if ( is_array( $excerpts ) ) {
			$ret = '';
			foreach ( $excerpts as $entry ) {
				$entry = preg_replace( '/([\[\]\{\}\*\#\|\!]+|==+|<br ?\/?>)/', ' ', $entry );
				$entry = str_replace( [ '<', '>' ], [ '&lt;', '&gt;' ], (string)$entry );
				$entry = str_replace(
					[ '(searchmatch)', '(/searchmatch)' ],
					[ "<span class='searchmatch'>", '</span>' ],
					$entry
				);
				$ret .= "<div style='margin: 0.2em 1em 0.2em 1em;'>$entry</div>\n";
			}
			return $ret;
		}

		return wfMessage( 'internalerror_info', $this->manticoreClient->getLastError() )->text();
	}
}
