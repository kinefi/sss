<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'kinefi_sss_register_assets' );

function kinefi_sss_register_assets(): void {
	wp_register_style(
		'kinefi-sss-frontend',
		KINEFI_SSS_URL . 'assets/css/frontend.css',
		array(),
		KINEFI_SSS_VERSION
	);

	wp_register_script(
		'kinefi-sss-frontend',
		KINEFI_SSS_URL . 'assets/js/frontend.js',
		array(),
		KINEFI_SSS_VERSION,
		true
	);
}

function kinefi_sss_enqueue_frontend_assets(): void {
	wp_enqueue_style( 'kinefi-sss-frontend' );
	wp_enqueue_script( 'kinefi-sss-frontend' );

	$settings   = kinefi_sss_get_settings();
	$custom_css = sprintf(
		':root{--kinefi-sss-accent:%s;--kinefi-sss-cat-bg:%s;--kinefi-sss-border:%s;}',
		esc_attr( (string) $settings['accent_color'] ),
		esc_attr( (string) $settings['category_bg_color'] ),
		esc_attr( (string) $settings['border_color'] )
	);

	wp_add_inline_style( 'kinefi-sss-frontend', $custom_css );
}
