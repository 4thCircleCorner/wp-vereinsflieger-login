<?php
/**
 * Removes the cURL transport from the official client in the plugin package.
 *
 * Usage: php bin/strip-curl-transport.php <path/to/VereinsfliegerRestInterface.php>
 *
 * The repository keeps includes/VereinsfliegerRestInterface.php unchanged, so
 * new versions from Vereinsflieger can be dropped in. Its SendRequest() uses
 * cURL without SSL verification, which WordPress.org does not accept. The
 * plugin never calls it, because Vereinsflieger_Login\Rest_Interface overrides
 * it with the WordPress HTTP API. This script replaces the method body in the
 * built copy and fails if any cURL function or constant is left.
 *
 * @package Vereinsflieger_Login
 */

if ( PHP_SAPI !== 'cli' || 2 !== $argc ) {
	fwrite( STDERR, "Usage: php bin/strip-curl-transport.php <file>\n" );
	exit( 2 );
}

$file   = $argv[1];
$source = file_get_contents( $file );
if ( false === $source ) {
	fwrite( STDERR, "Cannot read {$file}\n" );
	exit( 1 );
}

$tokens = token_get_all( $source );
$count  = count( $tokens );
$start  = null;
$end    = null;

// Find "function SendRequest" and the braces of its body.
for ( $i = 0; $i < $count; $i++ ) {
	if ( ! is_array( $tokens[ $i ] ) || T_FUNCTION !== $tokens[ $i ][0] ) {
		continue;
	}

	for ( $j = $i + 1; $j < $count && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0]; $j++ ) {
		// Skip whitespace between "function" and the name.
	}

	if ( ! is_array( $tokens[ $j ] ) || T_STRING !== $tokens[ $j ][0] || 0 !== strcasecmp( $tokens[ $j ][1], 'SendRequest' ) ) {
		continue;
	}

	for ( $k = $j; $k < $count && '{' !== $tokens[ $k ]; $k++ ) {
		// Skip the parameter list.
	}

	$depth = 0;
	for ( $m = $k; $m < $count; $m++ ) {
		$token = $tokens[ $m ];
		if ( '{' === $token || ( is_array( $token ) && in_array( $token[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) {
			++$depth;
		} elseif ( '}' === $token ) {
			--$depth;
			if ( 0 === $depth ) {
				$start = $k;
				$end   = $m;
				break 2;
			}
		}
	}
}

if ( null === $start ) {
	fwrite( STDERR, "SendRequest() not found in {$file}. Check the new version of the official client.\n" );
	exit( 1 );
}

// Keep the line endings of the file (the official client uses CRLF).
$eol  = false !== strpos( $source, "\r\n" ) ? "\r\n" : "\n";
$body = $eol
	. "\t\t// Removed from the plugin package: requests are sent by Vereinsflieger_Login\\Rest_Interface::SendRequest()." . $eol
	. "\t\tthrow new \\LogicException( 'Use Vereinsflieger_Login\\\\Rest_Interface.' );" . $eol
	. "\t}";

$result = '';
foreach ( $tokens as $index => $token ) {
	if ( $index === $start ) {
		$result .= '{' . $body;
		continue;
	}
	if ( $index > $start && $index <= $end ) {
		continue;
	}
	$result .= is_array( $token ) ? $token[1] : $token;
}

// Fail if cURL is still used anywhere in the code (comments do not count).
foreach ( token_get_all( $result ) as $token ) {
	if ( is_array( $token ) && T_STRING === $token[0] && preg_match( '/^(curl_|CURL[A-Z]*_)/i', $token[1] ) ) {
		fwrite( STDERR, "{$file} still uses {$token[1]} in line {$token[2]}.\n" );
		exit( 1 );
	}
}

file_put_contents( $file, $result );
echo "Removed the cURL transport from {$file}\n";
