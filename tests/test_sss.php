<?php
declare(strict_types=1);

require_once __DIR__ . '/wp_stubs.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/schema.php';
require_once __DIR__ . '/../includes/assets.php';
require_once __DIR__ . '/../includes/render.php';

function assert_true( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
}

// 1. Slugify Türkçe karakter testi.
assert_true( 'subadap-nedir' === kinefi_sss_slugify( 'Şubadap nedir?' ), 'Turkce slug uretimi hatali' );
assert_true( 'konser-ve-turne-sureci' === kinefi_sss_slugify( 'Konser ve Turne Süreci' ), 'Kategori slug uretimi hatali' );

// 2. Bölüm bazlı renk ve görsel sanitizasyonu.
$dataset = kinefi_sss_sanitize_dataset(
	array(
		'categories' => array(
			array(
				'id'           => 'cat_konser',
				'title'        => 'KONSERLER',
				'accent_color' => '#1B5E20',
				'bg_color'     => '#E8F5E9',
				'image_url'    => 'https://example.org/konser.jpg',
				'order'        => 10,
			),
		),
		'items'      => array(
			array(
				'id'          => 'q1',
				'category_id' => 'cat_konser',
				'question'    => 'Konserler ücretsiz mi?',
				'answer'      => '<p>Evet, halk konserlerimiz ücretsizdir.</p>',
				'order'       => 10,
			),
		),
	)
);

assert_true( '#1b5e20' === $dataset['categories'][0]['accent_color'], 'Bolum vurgu rengi korunmali' );
assert_true( '#e8f5e9' === $dataset['categories'][0]['bg_color'], 'Bolum arka plan rengi korunmali' );
assert_true( 'https://example.org/konser.jpg' === $dataset['categories'][0]['image_url'], 'Bolum gorseli korunmali' );

// 3. Render çıktısı ve arama verisi kontrolü.
kinefi_sss_save_data( $dataset );
$html = kinefi_sss_render_faq();
assert_true( str_contains( $html, '--kinefi-sss-accent:#1b5e20' ), 'HTML icinde bolum ozel rengi olmali' );
assert_true( str_contains( $html, 'https://example.org/konser.jpg' ), 'HTML icinde bolum gorseli olmali' );
assert_true( str_contains( $html, 'kinefi-sss-search-input' ), 'Canli arama kutusu olmali' );

// 4. FAQPage JSON-LD şema testi.
$schema = kinefi_sss_build_faq_schema( $dataset['items'] );
assert_true( 'FAQPage' === $schema['@type'], 'Schema tipi FAQPage olmali' );
assert_true( 1 === count( $schema['mainEntity'] ), 'Schema icinde 1 soru olmali' );

echo "All kinefi-sss PHP tests passed.\n";
