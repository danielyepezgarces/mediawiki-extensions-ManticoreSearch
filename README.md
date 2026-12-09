# ManticoreSearch for MediaWiki

Extension for MediaWiki 1.48.0+ using Manticore Search over the MySQL protocol (PDO, port `9306`).
Supports PHP 8.3 – 8.6 and MariaDB 10.11+.

## Installation

1. Place this extension in `extensions/ManticoreSearch`.
2. Add to `LocalSettings.php`:
   ```php
   wfLoadExtension( 'ManticoreSearch' );
   $wgSearchType = 'ManticoreMWSearch';
   ```
3. Configure Manticore Search using `manticore.conf` and run `indexer --all`.

## Migration from SphinxSearch (Backwards Compatibility)

If you are upgrading from `SphinxSearch`:
* `$wgSearchType = 'SphinxMWSearch';` continues to work via `includes/Compat/SphinxMWSearch.php`.
* Legacy `$wgSphinxSearch_*` globals in `LocalSettings.php` are automatically read by `ConfigHelper` (and port `9312` is automatically mapped to `9306`).
* You can migrate your `LocalSettings.php` gradually to `wfLoadExtension( 'ManticoreSearch' )` and `$wgManticoreSearch_*`.
