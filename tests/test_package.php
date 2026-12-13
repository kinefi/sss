<?php
declare(strict_types=1);

// Paket tutarlılığı: sürüm tek yerde tutulur, gerekli dosyalar sürüm paketine girer.
$root = dirname( __DIR__ );

function assert_true( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
}

$main = (string) file_get_contents( $root . '/kinefi-sss.php' );
preg_match( '/^ \* Version:\s+(\S+)/m', $main, $header );
preg_match( "/'KINEFI_SSS_VERSION', '([^']+)'/", $main, $constant );
assert_true( isset( $header[1], $constant[1] ) && $header[1] === $constant[1], 'Baslik surumu ile KINEFI_SSS_VERSION ayni olmali' );
assert_true( str_contains( (string) file_get_contents( $root . '/CHANGELOG.md' ), '## [' . $header[1] . ']' ), 'Gecerli surum icin CHANGELOG satiri olmali' );

foreach ( (array) glob( $root . '/blocks/*/block.json' ) as $file ) {
	$block = json_decode( (string) file_get_contents( $file ), true );
	$name  = basename( dirname( $file ) );
	assert_true( is_array( $block ) && ! isset( $block['version'] ), "{$name}: block.json surum tasimamali" );
	assert_true( 'kinefi-sss-frontend' === ( $block['editorStyle'] ?? '' ), "{$name}: stil duzenleyiciye ulasmali" );
	foreach ( array( 'showSearch', 'expandAll' ) as $attr ) {
		assert_true( ! isset( $block['attributes'][ $attr ]['default'] ), "{$name}: {$attr} varsayilani genel ayari gizler" );
	}
}

assert_true( str_starts_with( (string) file_get_contents( $root . '/languages/kinefi-sss-en_US.mo' ), pack( 'V', 0x950412de ) ), 'Ingilizce .mo gecerli olmali' );

$release = (string) file_get_contents( $root . '/.github/workflows/release.yml' );
foreach ( array( 'includes', 'assets', 'blocks', 'languages' ) as $dir ) {
	assert_true( is_dir( $root . '/' . $dir ) && str_contains( $release, $dir ), "{$dir} klasoru surum paketine girmeli" );
}

echo "All kinefi-sss package tests passed.\n";
