<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'kinefi_sss_register_blocks' );
add_action( 'enqueue_block_editor_assets', 'kinefi_sss_localize_block_editor' );

/**
 * kinefi-sss/liste bloğunu kaydeder (tanım: blocks/liste/block.json).
 */
function kinefi_sss_register_blocks(): void {
	wp_register_script(
		'kinefi-sss-blocks-editor',
		KINEFI_SSS_URL . 'assets/js/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ),
		KINEFI_SSS_VERSION,
		true
	);

	register_block_type(
		KINEFI_SSS_DIR . 'blocks/liste',
		array(
			'title'           => __( 'SSS & Merak Edilenler', 'kinefi-sss' ),
			'description'     => __( 'Kategorilere ayrılmış, canlı aramalı Sıkça Sorulan Sorular akordeon listesi.', 'kinefi-sss' ),
			'render_callback' => 'kinefi_sss_render_block_liste',
		)
	);
}

/**
 * Düzenleyiciye bölüm listesini verir. Yalnızca düzenleyicide veritabanı okunur.
 */
function kinefi_sss_localize_block_editor(): void {
	$settings   = kinefi_sss_get_settings();
	$categories = array(
		array(
			'label' => __( 'Tüm Kategoriler', 'kinefi-sss' ),
			'value' => '',
		),
	);

	foreach ( kinefi_sss_get_data()['categories'] as $cat ) {
		$categories[] = array(
			'label' => (string) $cat['title'],
			'value' => (string) $cat['slug'],
		);
	}

	wp_localize_script(
		'kinefi-sss-blocks-editor',
		'kinefiSssBlockData',
		array(
			'categories' => $categories,
			'defaults'   => array(
				'showSearch' => (bool) $settings['enable_search'],
				'expandAll'  => (bool) $settings['enable_expand_all'],
			),
			'i18n'       => array(
				'panel'      => __( 'SSS Görünüm Ayarları', 'kinefi-sss' ),
				'category'   => __( 'Bölüm Filtresi', 'kinefi-sss' ),
				'showSearch' => __( 'Canlı Arama Kutusunu Göster', 'kinefi-sss' ),
				'expandAll'  => __( 'Tümünü Aç/Kapat Düğmesini Göster', 'kinefi-sss' ),
			),
		)
	);
}

/**
 * Blok için sunucu taraflı HTML üretir. Ayarlanmamış öznitelikler genel ayarı izler.
 *
 * @param array<string, mixed> $attributes Blok öznitelikleri.
 */
function kinefi_sss_render_block_liste( array $attributes ): string {
	return kinefi_sss_render_faq(
		array(
			'category'    => (string) ( $attributes['category'] ?? '' ),
			'show_search' => $attributes['showSearch'] ?? null,
			'expand_all'  => $attributes['expandAll'] ?? null,
		)
	);
}
