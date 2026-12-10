<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * İlk kurulumda örnek kategori ve soru yapısını döndürür.
 *
 * @return array<string, mixed>
 */
function kinefi_sss_default_data(): array {
	return array(
		'categories' => array(
			array(
				'id'           => 'cat_genel',
				'slug'         => 'genel-sorular',
				'title'        => 'GENEL SORULAR',
				'description'  => '',
				'accent_color' => '',
				'bg_color'     => '',
				'image_url'    => '',
				'order'        => 10,
			),
		),
		'items'      => array(
			array(
				'id'          => 'faq_1',
				'category_id' => 'cat_genel',
				'slug'        => 'bu-bolum-nasil-calisir',
				'question'    => 'Bu bölüm nasıl çalışır?',
				'answer'      => '<p>Yönetim panelindeki <strong>Merak Edilenler</strong> menüsünden yeni bölümler, bölüm renkleri, başlık görselleri ve soru-cevaplar ekleyebilirsiniz.</p>',
				'order'       => 10,
				'is_open'     => false,
			),
		),
	);
}

/**
 * Tüm SSS verisini okur ve sıralar.
 *
 * @return array{categories: array<int, array<string, mixed>>, items: array<int, array<string, mixed>>}
 */
function kinefi_sss_get_data(): array {
	$raw = get_option( KINEFI_SSS_OPT_DATA, array() );

	if ( ! is_array( $raw ) ) {
		return array(
			'categories' => array(),
			'items'      => array(),
		);
	}

	$categories = isset( $raw['categories'] ) && is_array( $raw['categories'] ) ? $raw['categories'] : array();
	$items      = isset( $raw['items'] ) && is_array( $raw['items'] ) ? $raw['items'] : array();

	usort(
		$categories,
		static fn( array $a, array $b ): int => ( (int) ( $a['order'] ?? 0 ) ) <=> ( (int) ( $b['order'] ?? 0 ) )
	);

	usort(
		$items,
		static fn( array $a, array $b ): int => ( (int) ( $a['order'] ?? 0 ) ) <=> ( (int) ( $b['order'] ?? 0 ) )
	);

	return array(
		'categories' => array_values( $categories ),
		'items'      => array_values( $items ),
	);
}

/**
 * SSS verisini autoload kapalı şekilde kaydeder.
 *
 * @param array<string, mixed> $data Veri dizisi.
 */
function kinefi_sss_save_data( array $data ): bool {
	$clean = kinefi_sss_sanitize_dataset( $data );
	return update_option( KINEFI_SSS_OPT_DATA, $clean, false );
}

/**
 * Türkçe karakterleri URL dostu ASCII karşılıklarına dönüştürür.
 */
function kinefi_sss_slugify( string $text ): string {
	$map = array(
		'ç' => 'c',
		'Ç' => 'c',
		'ğ' => 'g',
		'Ğ' => 'g',
		'ı' => 'i',
		'İ' => 'i',
		'ö' => 'o',
		'Ö' => 'o',
		'ş' => 's',
		'Ş' => 's',
		'ü' => 'u',
		'Ü' => 'u',
	);

	$replaced = strtr( $text, $map );
	$slug     = sanitize_title( $replaced );

	return '' !== $slug ? mb_substr( $slug, 0, 80 ) : 'soru-' . substr( md5( $text ), 0, 6 );
}

/**
 * Tüm veri setini doğrular ve temizler.
 *
 * @param array<string, mixed> $raw Ham veri seti.
 * @return array{categories: array<int, array<string, mixed>>, items: array<int, array<string, mixed>>}
 */
function kinefi_sss_sanitize_dataset( array $raw ): array {
	$raw_cats  = isset( $raw['categories'] ) && is_array( $raw['categories'] ) ? $raw['categories'] : array();
	$raw_items = isset( $raw['items'] ) && is_array( $raw['items'] ) ? $raw['items'] : array();

	$categories     = array();
	$valid_cat_ids  = array();
	$used_cat_slugs = array();

	foreach ( $raw_cats as $index => $cat ) {
		if ( ! is_array( $cat ) ) {
			continue;
		}
		$title = sanitize_text_field( (string) ( $cat['title'] ?? '' ) );
		if ( '' === $title ) {
			continue;
		}

		$id = sanitize_key( (string) ( $cat['id'] ?? '' ) );
		if ( '' === $id ) {
			$id = 'cat_' . substr( md5( $title . '_' . $index ), 0, 8 );
		}

		$base_slug = ! empty( $cat['slug'] ) ? kinefi_sss_slugify( (string) $cat['slug'] ) : kinefi_sss_slugify( $title );
		$slug      = $base_slug;
		$suffix    = 2;
		while ( isset( $used_cat_slugs[ $slug ] ) ) {
			$slug = $base_slug . '-' . $suffix;
			++$suffix;
		}
		$used_cat_slugs[ $slug ] = true;

		$accent = sanitize_hex_color( (string) ( $cat['accent_color'] ?? '' ) );
		$bg     = sanitize_hex_color( (string) ( $cat['bg_color'] ?? '' ) );
		$img    = esc_url_raw( trim( (string) ( $cat['image_url'] ?? '' ) ) );

		$categories[]         = array(
			'id'           => $id,
			'slug'         => $slug,
			'title'        => mb_substr( $title, 0, 160 ),
			'description'  => sanitize_textarea_field( (string) ( $cat['description'] ?? '' ) ),
			'accent_color' => $accent ? $accent : '',
			'bg_color'     => $bg ? $bg : '',
			'image_url'    => $img,
			'order'        => (int) ( $cat['order'] ?? ( ( $index + 1 ) * 10 ) ),
		);
		$valid_cat_ids[ $id ] = true;
	}

	if ( empty( $categories ) ) {
		$categories[]               = array(
			'id'           => 'cat_genel',
			'slug'         => 'genel',
			'title'        => 'MERAK EDİLENLER',
			'description'  => '',
			'accent_color' => '',
			'bg_color'     => '',
			'image_url'    => '',
			'order'        => 10,
		);
		$valid_cat_ids['cat_genel'] = true;
	}

	$first_cat_id    = (string) $categories[0]['id'];
	$items           = array();
	$used_item_slugs = array();

	foreach ( $raw_items as $index => $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}
		$question = sanitize_text_field( (string) ( $item['question'] ?? '' ) );
		$answer   = wp_kses_post( (string) ( $item['answer'] ?? '' ) );

		if ( '' === $question || '' === trim( wp_strip_all_tags( $answer ) ) ) {
			continue;
		}

		$id = sanitize_key( (string) ( $item['id'] ?? '' ) );
		if ( '' === $id ) {
			$id = 'faq_' . substr( md5( $question . '_' . $index ), 0, 8 );
		}

		$cat_id = sanitize_key( (string) ( $item['category_id'] ?? '' ) );
		if ( ! isset( $valid_cat_ids[ $cat_id ] ) ) {
			$cat_id = $first_cat_id;
		}

		$base_slug = ! empty( $item['slug'] ) ? kinefi_sss_slugify( (string) $item['slug'] ) : kinefi_sss_slugify( $question );
		$slug      = $base_slug;
		$suffix    = 2;
		while ( isset( $used_item_slugs[ $slug ] ) ) {
			$slug = $base_slug . '-' . $suffix;
			++$suffix;
		}
		$used_item_slugs[ $slug ] = true;

		$items[] = array(
			'id'          => $id,
			'category_id' => $cat_id,
			'slug'        => $slug,
			'question'    => mb_substr( $question, 0, 300 ),
			'answer'      => $answer,
			'order'       => (int) ( $item['order'] ?? ( ( $index + 1 ) * 10 ) ),
			'is_open'     => ! empty( $item['is_open'] ),
		);
	}

	usort(
		$categories,
		static fn( array $a, array $b ): int => $a['order'] <=> $b['order']
	);
	usort(
		$items,
		static fn( array $a, array $b ): int => $a['order'] <=> $b['order']
	);

	return array(
		'categories' => array_values( $categories ),
		'items'      => array_values( $items ),
	);
}
