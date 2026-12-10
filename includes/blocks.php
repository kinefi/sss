<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'kinefi_sss_register_blocks' );

/**
 * kinefi-sss/liste Gutenberg bloğunu kaydeder.
 */
function kinefi_sss_register_blocks(): void {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'kinefi-sss-blocks-editor',
		KINEFI_SSS_URL . 'assets/js/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render' ),
		KINEFI_SSS_VERSION,
		true
	);

	wp_register_style(
		'kinefi-sss-blocks-editor-style',
		KINEFI_SSS_URL . 'assets/css/frontend.css',
		array(),
		KINEFI_SSS_VERSION
	);

	$data       = kinefi_sss_get_data();
	$categories = array(
		array(
			'label' => 'Tüm Kategoriler',
			'value' => '',
		),
	);

	foreach ( $data['categories'] as $cat ) {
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
		)
	);

	register_block_type(
		'kinefi-sss/liste',
		array(
			'api_version'     => 3,
			'editor_script'   => 'kinefi-sss-blocks-editor',
			'editor_style'    => 'kinefi-sss-blocks-editor-style',
			'render_callback' => 'kinefi_sss_render_block_liste',
			'attributes'      => array(
				'category'   => array(
					'type'    => 'string',
					'default' => '',
				),
				'showSearch' => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'expandAll'  => array(
					'type'    => 'boolean',
					'default' => true,
				),
			),
		)
	);
}

/**
 * Gutenberg bloğu için sunucu taraflı HTML üretir.
 *
 * @param array<string, mixed> $attributes Blok öznitelikleri.
 */
function kinefi_sss_render_block_liste( array $attributes ): string {
	return kinefi_sss_render_faq(
		array(
			'category'    => (string) ( $attributes['category'] ?? '' ),
			'show_search' => ! empty( $attributes['showSearch'] ) ? '1' : '0',
			'expand_all'  => ! empty( $attributes['expandAll'] ) ? '1' : '0',
		)
	);
}
