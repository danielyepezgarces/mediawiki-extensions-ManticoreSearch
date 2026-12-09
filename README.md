# ManticoreSearch for MediaWiki

Extension for MediaWiki 1.43.0+ using Manticore Search over the MySQL protocol (PDO, port `9306`).
Supports PHP 8.3 – 8.6 and MariaDB 10.11+.

> **Note:** This project is a modernized fork of the MediaWiki **SphinxSearch** extension, maintained by **Daniel Yepez Garces**.

## Why Manticore Search instead of Sphinx?

* **Active development & modern SQL/HTTP protocols:** Manticore Search is an actively maintained fork of Sphinx with native MySQL protocol (`9306`) and HTTP/JSON (`9308`) support, removing the need for the legacy binary SphinxAPI (`9312`) or unmaintained PHP libraries.
* **Native `utf8mb4` & MariaDB 10.11+ compatibility:** Full Unicode (`utf8mb4`) support out of the box without manual `charset_table` workarounds, plus compatibility with MediaWiki's modern MCR database schema.
* **Better performance & Real-Time indexes:** Improved multi-threaded query execution, lower memory footprint, and support for Real-Time (RT) indexes alongside traditional plain indexes.
* **PHP 8.3 – 8.6 ready:** Uses standard `PDO` (`pdo_mysql`) with strict typing, avoiding deprecated dynamic properties and legacy extensions.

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
