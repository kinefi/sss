<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// "init" kancasında kaydedilir: ön yüz ve blok düzenleyici aynı dosyaları kullanır.
add_action( 'init', 'kinefi_sss_register_assets', 5 );

function kinefi_sss_register_assets(): void {
	wp_register_style( 'kinefi-sss-frontend', KINEFI_SSS_URL . 'assets/css/frontend.css', array(), KINEFI_SSS_VERSION );
	wp_add_inline_style( 'kinefi-sss-frontend', kinefi_sss_color_css( kinefi_sss_get_settings() ) );

	wp_register_script( 'kinefi-sss-frontend', KINEFI_SSS_URL . 'assets/js/frontend.js', array(), KINEFI_SSS_VERSION, true );
}

/**
 * Genel renk ayarlarını CSS değişkenlerine çevirir. Bölüme özel renkler bunları ezer.
 *
 * @param array<string, mixed> $settings Eklenti ayarları.
 */
function kinefi_sss_color_css( array $settings ): string {
	$defaults = kinefi_sss_default_settings();
	$vars     = array(
		'--kinefi-sss-accent' => 'accent_color',
		'--kinefi-sss-cat-bg' => 'category_bg_color',
		'--kinefi-sss-border' => 'border_color',
	);
	$css      = '';

	foreach ( $vars as $var => $key ) {
		$color = sanitize_hex_color( (string) $settings[ $key ] );
		$css  .= $var . ':' . ( $color ? $color : $defaults[ $key ] ) . ';';
	}

	return '.kinefi-sss-wrapper{' . $css . '}';
}

function kinefi_sss_enqueue_frontend_assets(): void {
	wp_enqueue_style( 'kinefi-sss-frontend' );
	wp_enqueue_script( 'kinefi-sss-frontend' );

	static $localized = false;
	if ( ! $localized ) {
		wp_localize_script(
			'kinefi-sss-frontend',
			'kinefiSssI18n',
			array(
				'expandAll'   => __( 'Tümünü Aç', 'kinefi-sss' ),
				'collapseAll' => __( 'Tümünü Kapat', 'kinefi-sss' ),
				/* translators: %d: eşleşen soru sayısı. */
				'results'     => __( '%d sonuç', 'kinefi-sss' ),
			)
		);
		$localized = true;
	}
}
