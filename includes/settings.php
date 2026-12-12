<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KINEFI_SSS_OPT_SETTINGS = 'kinefi_sss_settings';
const KINEFI_SSS_OPT_DATA     = 'kinefi_sss_data';

/**
 * Varsayılan ayarları döndürür.
 *
 * @return array<string, mixed>
 */
function kinefi_sss_default_settings(): array {
	return array(
		'enable_search'       => true,
		'enable_expand_all'   => true,
		'enable_schema'       => true,
		'enable_deep_link'    => true,
		'single_open_mode'    => false,
		'accent_color'        => '#e65100',
		'category_bg_color'   => '#f7f5f0',
		'border_color'        => '#e2dfd7',
		'search_placeholder'  => 'Merak ettiklerinizi arayın...',
		'contact_url'         => '',
		'contact_title'       => 'Başka sorunuz mu var?',
		'contact_button'      => 'Bize Ulaşın',
		'delete_on_uninstall' => false,
	);
}

/**
 * Kayıtlı ayarları varsayılanlarla birleştirir.
 *
 * @return array<string, mixed>
 */
function kinefi_sss_get_settings(): array {
	$saved    = get_option( KINEFI_SSS_OPT_SETTINGS, array() );
	$defaults = kinefi_sss_default_settings();

	if ( ! is_array( $saved ) ) {
		return $defaults;
	}

	return array_merge( $defaults, $saved );
}

/**
 * Ayar girdilerini doğrular ve temizler.
 *
 * @param array<string, mixed> $input Ham form verisi.
 * @return array<string, mixed>
 */
function kinefi_sss_sanitize_settings( array $input ): array {
	$defaults = kinefi_sss_default_settings();

	$accent_color      = sanitize_hex_color( (string) ( $input['accent_color'] ?? '' ) );
	$category_bg_color = sanitize_hex_color( (string) ( $input['category_bg_color'] ?? '' ) );
	$border_color      = sanitize_hex_color( (string) ( $input['border_color'] ?? '' ) );

	$placeholder = sanitize_text_field( (string) ( $input['search_placeholder'] ?? '' ) );
	if ( '' === $placeholder ) {
		$placeholder = $defaults['search_placeholder'];
	}

	$contact_title  = sanitize_text_field( (string) ( $input['contact_title'] ?? '' ) );
	$contact_button = sanitize_text_field( (string) ( $input['contact_button'] ?? '' ) );

	return array(
		'enable_search'       => ! empty( $input['enable_search'] ),
		'enable_expand_all'   => ! empty( $input['enable_expand_all'] ),
		'enable_schema'       => ! empty( $input['enable_schema'] ),
		'enable_deep_link'    => ! empty( $input['enable_deep_link'] ),
		'single_open_mode'    => ! empty( $input['single_open_mode'] ),
		'accent_color'        => $accent_color ? $accent_color : $defaults['accent_color'],
		'category_bg_color'   => $category_bg_color ? $category_bg_color : $defaults['category_bg_color'],
		'border_color'        => $border_color ? $border_color : $defaults['border_color'],
		'search_placeholder'  => mb_substr( $placeholder, 0, 120 ),
		'contact_url'         => esc_url_raw( trim( (string) ( $input['contact_url'] ?? '' ) ) ),
		'contact_title'       => mb_substr( '' !== $contact_title ? $contact_title : $defaults['contact_title'], 0, 120 ),
		'contact_button'      => mb_substr( '' !== $contact_button ? $contact_button : $defaults['contact_button'], 0, 60 ),
		'delete_on_uninstall' => ! empty( $input['delete_on_uninstall'] ),
	);
}
