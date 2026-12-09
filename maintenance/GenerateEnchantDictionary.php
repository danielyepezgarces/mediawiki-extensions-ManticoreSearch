<?php

declare( strict_types=1 );

/**
 * Generate dictionary for search suggestions
 *
 * Run without any arguments to see instructions.
 *
 * @author Svemir Brkic
 * @file
 * @ingroup extensions
 */

use MediaWiki\Maintenance\Maintenance;

$maintenancePath = getenv( 'MW_INSTALL_PATH' ) !== false
	? getenv( 'MW_INSTALL_PATH' ) . '/maintenance/Maintenance.php'
	: __DIR__ . '/../../../maintenance/Maintenance.php';

require_once $maintenancePath;

class GenerateEnchantDictionary extends Maintenance {

	public function __construct() {
		parent::__construct();

		$this->addDescription(
			"Sets up myspell dictionary (manticore.dic and manticore.aff) " .
			"for search suggestions.\n" .
			"Uses Manticore indexer to create a list of all indexed words, sorted by frequency."
		);

		$this->addOption( 'manticoreconf', 'Location of Manticore configuration file', false, true );
		$this->addOption( 'sphinxconf', 'Deprecated alias for --manticoreconf', false, true );
		$this->addOption( 'indexer', 'Full path to Manticore indexer if not in the path', false, true );
		$this->addOption( 'useindex', 'Manticore index to use (defaults to wiki_main)', false, true );
		$this->addOption( 'maxwords', 'Max. number of words (defaults to 10000)', false, true );
	}

	public function execute(): void {
		$confPath = $this->getOption( 'manticoreconf' ) ?? $this->getOption( 'sphinxconf' );
		if ( !$confPath ) {
			$this->fatalError( 'You must specify --manticoreconf (or --sphinxconf).' );
		}

		$maxWords = (int)$this->getOption( 'maxwords', 10000 );
		$indexer = wfEscapeShellArg( (string)$this->getOption( 'indexer', 'indexer' ) );
		$index = wfEscapeShellArg( (string)$this->getOption( 'useindex', 'wiki_main' ) );
		$conf = wfEscapeShellArg( (string)$confPath );

		$cmd = "$indexer --config $conf $index --buildstops manticore.dic $maxWords";
		$retval = 0;
		$this->output( wfShellExec( $cmd, $retval ) );

		if ( file_exists( 'manticore.dic' ) ) {
			$words = file( 'manticore.dic' );
			if ( is_array( $words ) && count( $words ) > 0 ) {
				file_put_contents( 'manticore.dic', count( $words ) . "\n" . implode( '', $words ) );
				file_put_contents( 'manticore.aff', "SET UTF-8\n" );
			}
		}
	}
}

$maintClass = GenerateEnchantDictionary::class;

require_once RUN_MAINTENANCE_IF_MAIN;
