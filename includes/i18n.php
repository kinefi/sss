<?php
/**
 * Çeviri desteği. Kaynak dil Türkçedir; /languages içinde İngilizce (en_US) katalog bulunur.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'kinefi_sss_load_textdomain', 0 );
add_filter( 'load_textdomain_mofile', 'kinefi_sss_pick_mofile', 10, 2 );

function kinefi_sss_load_textdomain(): void {
	load_plugin_textdomain( 'kinefi-sss', false, dirname( plugin_basename( KINEFI_SSS_FILE ) ) . '/languages' );
}

/**
 * Kataloğu olmayan diller İngilizceye düşer; yalnızca Türkçe siteler kaynak metinleri görür.
 */
function kinefi_sss_pick_mofile( string $mofile, string $domain ): string {
	if ( 'kinefi-sss' !== $domain || file_exists( $mofile ) || preg_match( '/-tr_TR\.mo$/', $mofile ) ) {
		return $mofile;
	}

	$fallback = dirname( $mofile ) . '/kinefi-sss-en_US.mo';

	return file_exists( $fallback ) ? $fallback : $mofile;
}
