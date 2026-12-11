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
 * Skaler olmayan (dizi, nesne, null) değerleri boş metne çevirir; elle düzenlenmiş JSON'a karşı koruma.
 */
function kinefi_sss_str( mixed $value ): string {
	return is_scalar( $value ) ? (string) $value : '';
}

/**
 * Bölüm veya soru listesini sıra numarasına göre dizer.
 *
 * @param array<int|string, mixed> $rows Kayıtlar.
 * @return array<int, array<string, mixed>>
 */
function kinefi_sss_sort_by_order( array $rows ): array {
	$rows = array_values( array_filter( $rows, 'is_array' ) );

	usort(
		$rows,
		static fn( array $a, array $b ): int => ( (int) ( $a['order'] ?? 0 ) ) <=> ( (int) ( $b['order'] ?? 0 ) )
	);

	return $rows;
}

/**
 * Tüm SSS verisini okur ve sıralar.
 *
 * @return array{categories: array<int, array<string, mixed>>, items: array<int, array<string, mixed>>}
 */
function kinefi_sss_get_data(): array {
	$raw = get_option( KINEFI_SSS_OPT_DATA, array() );
	$raw = is_array( $raw ) ? $raw : array();

	return array(
		'categories' => kinefi_sss_sort_by_order( (array) ( $raw['categories'] ?? array() ) ),
		'items'      => kinefi_sss_sort_by_order( (array) ( $raw['items'] ?? array() ) ),
	);
}

/**
 * SSS verisini autoload kapalı şekilde kaydeder.
 *
 * @param array<string, mixed> $data Veri dizisi.
 */
function kinefi_sss_save_data( array $data ): bool {
	return update_option( KINEFI_SSS_OPT_DATA, kinefi_sss_sanitize_dataset( $data ), false );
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

	// Kesme sonrası sonda tire kalırsa bağlantı bir sonraki kayıtta değişirdi.
	$slug = rtrim( mb_substr( sanitize_title( strtr( $text, $map ) ), 0, 80 ), '-' );

	return '' !== $slug ? $slug : 'soru-' . substr( md5( $text ), 0, 6 );
}

/**
 * Değeri kullanılanlar arasında benzersiz hale getirir (deger, deger-2, deger-3...).
 *
 * @param array<int|string, true> $used Kullanılmış değerler; sonuç listeye eklenir.
 */
function kinefi_sss_unique( string $base, array &$used ): string {
	$value  = $base;
	$suffix = 2;

	while ( isset( $used[ $value ] ) ) {
		$value = $base . '-' . $suffix;
		++$suffix;
	}
	$used[ $value ] = true;

	return $value;
}

/**
 * Tek bir bölümü temizler. Başlığı olmayan kayıt geçersizdir.
 *
 * @return array<string, mixed>|null
 */
function kinefi_sss_sanitize_category( mixed $cat, int $index ): ?array {
	if ( ! is_array( $cat ) ) {
		return null;
	}

	$title = sanitize_text_field( kinefi_sss_str( $cat['title'] ?? '' ) );
	if ( '' === $title ) {
		return null;
	}

	$id   = sanitize_key( kinefi_sss_str( $cat['id'] ?? '' ) );
	$slug = kinefi_sss_str( $cat['slug'] ?? '' );

	return array(
		'id'           => '' !== $id ? $id : 'cat_' . substr( md5( $title . '_' . $index ), 0, 8 ),
		'slug'         => kinefi_sss_slugify( '' !== $slug ? $slug : $title ),
		'title'        => mb_substr( $title, 0, 160 ),
		'description'  => sanitize_textarea_field( kinefi_sss_str( $cat['description'] ?? '' ) ),
		'accent_color' => (string) sanitize_hex_color( kinefi_sss_str( $cat['accent_color'] ?? '' ) ),
		'bg_color'     => (string) sanitize_hex_color( kinefi_sss_str( $cat['bg_color'] ?? '' ) ),
		'image_url'    => esc_url_raw( trim( kinefi_sss_str( $cat['image_url'] ?? '' ) ) ),
		'order'        => (int) ( $cat['order'] ?? ( ( $index + 1 ) * 10 ) ),
	);
}

/**
 * Tek bir soruyu temizler. Sorusu veya cevabı boş kayıt geçersizdir.
 *
 * @return array<string, mixed>|null
 */
function kinefi_sss_sanitize_item( mixed $item, int $index ): ?array {
	if ( ! is_array( $item ) ) {
		return null;
	}

	$question = sanitize_text_field( kinefi_sss_str( $item['question'] ?? '' ) );
	$answer   = wp_kses_post( kinefi_sss_str( $item['answer'] ?? '' ) );

	if ( '' === $question || ! kinefi_sss_has_content( $answer ) ) {
		return null;
	}

	$id   = sanitize_key( kinefi_sss_str( $item['id'] ?? '' ) );
	$slug = kinefi_sss_str( $item['slug'] ?? '' );

	return array(
		'id'          => '' !== $id ? $id : 'faq_' . substr( md5( $question . '_' . $index ), 0, 8 ),
		'category_id' => sanitize_key( kinefi_sss_str( $item['category_id'] ?? '' ) ),
		'slug'        => kinefi_sss_slugify( '' !== $slug ? $slug : $question ),
		'question'    => mb_substr( $question, 0, 300 ),
		'answer'      => $answer,
		'order'       => (int) ( $item['order'] ?? ( ( $index + 1 ) * 10 ) ),
		'is_open'     => ! empty( $item['is_open'] ),
	);
}

/**
 * Cevapta metin veya görsel var mı? Yalnızca görselden oluşan cevaplar da geçerlidir.
 */
function kinefi_sss_has_content( string $html ): bool {
	$text = str_replace( '&nbsp;', '', wp_strip_all_tags( $html ) );

	return '' !== trim( $text ) || false !== stripos( $html, '<img' );
}

/**
 * Tüm veri setini doğrular ve temizler.
 *
 * @param array<string, mixed> $raw Ham veri seti.
 * @return array{categories: array<int, array<string, mixed>>, items: array<int, array<string, mixed>>}
 */
function kinefi_sss_sanitize_dataset( array $raw ): array {
	$categories = array();
	$cat_ids    = array();
	$cat_slugs  = array();

	foreach ( array_values( (array) ( $raw['categories'] ?? array() ) ) as $index => $row ) {
		$cat = kinefi_sss_sanitize_category( $row, $index );
		if ( null === $cat ) {
			continue;
		}
		$cat['id']    = kinefi_sss_unique( $cat['id'], $cat_ids );
		$cat['slug']  = kinefi_sss_unique( $cat['slug'], $cat_slugs );
		$categories[] = $cat;
	}

	if ( empty( $categories ) ) {
		$categories[]           = kinefi_sss_sanitize_category(
			array(
				'id'    => 'cat_genel',
				'slug'  => 'genel',
				'title' => 'MERAK EDİLENLER',
			),
			0
		);
		$cat_ids['cat_genel'] = true;
	}

	$categories = kinefi_sss_sort_by_order( $categories );
	$items      = array();
	$item_ids   = array();
	$item_slugs = array();

	foreach ( array_values( (array) ( $raw['items'] ?? array() ) ) as $index => $row ) {
		$item = kinefi_sss_sanitize_item( $row, $index );
		if ( null === $item ) {
			continue;
		}
		if ( ! isset( $cat_ids[ $item['category_id'] ] ) ) {
			$item['category_id'] = $categories[0]['id'];
		}
		$item['id']   = kinefi_sss_unique( $item['id'], $item_ids );
		$item['slug'] = kinefi_sss_unique( $item['slug'], $item_slugs );
		$items[]      = $item;
	}

	return array(
		'categories' => $categories,
		'items'      => kinefi_sss_sort_by_order( $items ),
	);
}

/**
 * Kimliği eşleşen kaydı günceller; yoksa yeni kayıt olarak ekler.
 *
 * @param array<int, array<string, mixed>> $rows   Mevcut kayıtlar.
 * @param array<string, mixed>             $fields Yazılacak alanlar.
 * @return array<int, array<string, mixed>>
 */
function kinefi_sss_upsert( array $rows, string $id, array $fields, string $prefix ): array {
	foreach ( $rows as $key => $row ) {
		if ( (string) ( $row['id'] ?? '' ) === $id ) {
			$rows[ $key ] = array_merge( $row, $fields );
			return $rows;
		}
	}

	$rows[] = array_merge( array( 'id' => uniqid( $prefix ) ), $fields );

	return $rows;
}

/**
 * İçe aktarılacak JSON'u mevcut verinin üzerine yazmadan önce denetler.
 *
 * @return array{data: array<string, mixed>, skipped: int}|null Yapı geçersizse null.
 */
function kinefi_sss_parse_import( string $json ): ?array {
	$decoded = json_decode( preg_replace( '/^\xEF\xBB\xBF/', '', trim( $json ) ) ?? '', true );

	if ( ! is_array( $decoded ) || ! is_array( $decoded['categories'] ?? null ) || ! is_array( $decoded['items'] ?? null ) ) {
		return null;
	}

	$valid_cats  = array_filter( array_map( 'kinefi_sss_sanitize_category', array_values( $decoded['categories'] ), array_keys( array_values( $decoded['categories'] ) ) ) );
	$clean       = kinefi_sss_sanitize_dataset( $decoded );
	$total_items = count( $decoded['items'] );

	if ( empty( $valid_cats ) || ( $total_items > 0 && empty( $clean['items'] ) ) ) {
		return null;
	}

	return array(
		'data'    => $clean,
		'skipped' => ( $total_items - count( $clean['items'] ) ) + ( count( $decoded['categories'] ) - count( $valid_cats ) ),
	);
}
