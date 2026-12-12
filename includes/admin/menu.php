<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'kinefi_sss_register_admin_menu' );
add_action( 'admin_enqueue_scripts', 'kinefi_sss_enqueue_admin_assets' );

function kinefi_sss_register_admin_menu(): void {
	add_menu_page(
		__( 'Sıkça Sorulan Sorular', 'kinefi-sss' ),
		__( 'Sıkça Sorulan Sorular', 'kinefi-sss' ),
		'manage_options',
		'kinefi-sss',
		'kinefi_sss_render_admin_page',
		'dashicons-editor-help',
		26
	);
}

function kinefi_sss_enqueue_admin_assets( string $hook ): void {
	if ( 'toplevel_page_kinefi-sss' !== $hook ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style( 'kinefi-sss-admin', KINEFI_SSS_URL . 'assets/css/admin.css', array( 'wp-color-picker' ), KINEFI_SSS_VERSION );
	wp_enqueue_script( 'kinefi-sss-admin', KINEFI_SSS_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), KINEFI_SSS_VERSION, true );
	wp_localize_script(
		'kinefi-sss-admin',
		'kinefiSssAdmin',
		array(
			'sampleTitle'    => __( 'ÖRNEK BÖLÜM BAŞLIĞI', 'kinefi-sss' ),
			'mediaTitle'     => __( 'Bölüm Görseli Seç', 'kinefi-sss' ),
			'mediaButton'    => __( 'Görseli Kullan', 'kinefi-sss' ),
			'answerRequired' => __( 'Lütfen bir cevap yazın.', 'kinefi-sss' ),
		)
	);
}
