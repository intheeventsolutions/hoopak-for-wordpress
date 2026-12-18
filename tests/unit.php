<?php
// Checks the plugin's own rules against contract.json, the app's answers.
// Plain PHP, so the tests need nothing installed: php tests/unit.php

define( 'ABSPATH', __DIR__ );
require __DIR__ . '/../includes/contract.php';
require __DIR__ . '/../includes/link.php';
require __DIR__ . '/../includes/pages.php';

$cases  = json_decode( file_get_contents( __DIR__ . '/../contract.json' ), true )['cases'];
$failed = 0;
$passed = 0;

function same( $what, $expected, $actual ) {
	global $failed, $passed;
	if ( $expected === $actual ) {
		++$passed;
		return;
	}
	++$failed;
	echo "FAIL $what: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n";
}

$id   = $cases['id'];
$link = $cases['chatLink'];
$code = $cases['websiteCode'];
$host = substr( AUBIZCHAT_APP_ORIGIN, strlen( 'https://' ) );

foreach ( array(
	$id,
	$link,
	" $link \n",
	"$link/",
	"$link?embed=1",
	"$link#top",
	"$host/c/$id",
	strtoupper( "HTTPS://$host" ) . "/c/$id",
	$code,
	str_replace( '"', "'", $code ),
	str_replace( '"', '', $code ),
	"<!-- chat -->\n$code\n",
	'<script async data-bot="' . $id . '" src="' . AUBIZCHAT_APP_ORIGIN . '/widget.js"></script>',
) as $typed ) {
	same( "id from $typed", $id, aubizchat_id_from( $typed ) );
}
foreach ( array(
	'',
	' ',
	'Not A Link',
	'https://example.com/c/' . $id,
	"https://$host.example.com/c/$id",
	"https://example.com/$host/c/$id",
	"https://example.com/?x=$host/c/$id",
	AUBIZCHAT_APP_ORIGIN,
	AUBIZCHAT_APP_ORIGIN . '/app/share',
	AUBIZCHAT_APP_ORIGIN . '/c/',
	"$link/../../x",
	"$link\"onload=alert(1)",
	'-bad-',
	'a--b',
	"$id\nx",
	str_repeat( 'a', AUBIZCHAT_ID_MAX + 1 ),
	str_repeat( 'a', 3000 ),
	'<script>alert(1)</script>',
	'<script src="https://example.com/widget.js" data-bot="' . $id . '"></script>',
	'<script src="' . AUBIZCHAT_APP_ORIGIN . '/widget.js"></script>',
	'<script src="' . AUBIZCHAT_APP_ORIGIN . '/widget.js" data-bot="<b>"></script>',
) as $typed ) {
	same( 'no id from ' . substr( $typed, 0, 80 ), '', aubizchat_id_from( $typed ) );
}
same( 'id with a line end', false, aubizchat_is_id( "$id\n" ) );
same( 'longest id', true, aubizchat_is_id( str_repeat( 'a', AUBIZCHAT_ID_MAX ) ) );

foreach ( $cases['typedPages'] as $case ) {
	same( 'page ' . substr( $case['typed'], 0, 60 ), $case['path'], aubizchat_page_path( $case['typed'] ) );
}
foreach ( $cases['openedPages'] as $case ) {
	same( 'opened ' . $case['path'], $case['listed'], aubizchat_page_listed( $case['path'], $cases['listedPages'] ) );
}
same( 'a query is ignored', true, aubizchat_page_listed( '/blog/?s=x', $cases['listedPages'] ) );
same( 'no pages', false, aubizchat_page_listed( '/', array() ) );

echo "$passed passed, $failed failed\n";
exit( $failed ? 1 : 0 );
