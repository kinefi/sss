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

// 5. Blok öznitelikleri: ayarlanmamışsa genel ayar, ayarlanmışsa blok kazanır.
update_option( KINEFI_SSS_OPT_SETTINGS, array_merge( kinefi_sss_default_settings(), array( 'enable_search' => false ) ) );
assert_true( ! str_contains( kinefi_sss_render_faq(), 'kinefi-sss-search-input' ), 'Genel arama ayari kapaliyken kutu olmamali' );
assert_true( str_contains( kinefi_sss_render_faq( array( 'show_search' => true ) ), 'kinefi-sss-search-input' ), 'Blok ayari genel ayari ezmeli' );
delete_option( KINEFI_SSS_OPT_SETTINGS );

// 6. Genel renkler sarmalayıcıya uygulanmalı (stil dosyasındaki varsayılanları ezer).
$css = kinefi_sss_color_css( array_merge( kinefi_sss_default_settings(), array( 'accent_color' => '#0000ff' ) ) );
assert_true( str_starts_with( $css, '.kinefi-sss-wrapper{--kinefi-sss-accent:#0000ff;' ), 'Genel renk CSS secicisi hatali' );

// 7. Şema yalnızca gösterilen bölümün sorularını içerir.
$two = kinefi_sss_sanitize_dataset(
	array(
		'categories' => array(
			array( 'id' => 'a', 'title' => 'A' ),
			array( 'id' => 'b', 'title' => 'B' ),
			array( 'id' => 'bos', 'title' => 'Bos' ),
		),
		'items'      => array(
			array( 'id' => 'x1', 'category_id' => 'a', 'question' => 'Bir?', 'answer' => 'bir' ),
			array( 'id' => 'x2', 'category_id' => 'b', 'question' => 'Iki?', 'answer' => '<p>iki</p><p>uc</p>' ),
		),
	)
);
kinefi_sss_save_data( $two );
assert_true( '' === kinefi_sss_render_faq( array( 'category' => 'bos' ) ), 'Bos bolum cikti uretmemeli' );
assert_true( 1 === count( kinefi_sss_get_sections( 'b' ) ), 'Bolum filtresi hatali' );
assert_true( 'iki uc' === kinefi_sss_build_faq_schema( array( $two['items'][1] ) )['mainEntity'][0]['acceptedAnswer']['text'], 'Semada paragraflar birlesmemeli' );
ob_start();
kinefi_sss_output_jsonld();
$ld = (string) ob_get_clean();
assert_true( str_contains( $ld, 'Konserler' ) && ! str_contains( $ld, 'Bos' ), 'Alt bilgi semasi gosterilen sorulari icermeli' );

// 8. Yinelenen kimlik ve slug'lar benzersizleştirilir; görsel-yalnız cevap geçerlidir.
$dup = kinefi_sss_sanitize_dataset(
	array(
		'items' => array(
			array( 'id' => 'z', 'question' => 'Ayni?', 'answer' => 'a' ),
			array( 'id' => 'z', 'question' => 'Ayni?', 'answer' => '<img src="https://example.org/a.png">' ),
			array( 'id' => 'y', 'question' => array( 'dizi' ), 'answer' => 'a' ),
		),
	)
);
assert_true( array( 'z', 'z-2' ) === array_column( $dup['items'], 'id' ), 'Kimlikler benzersiz olmali' );
assert_true( array( 'ayni', 'ayni-2' ) === array_column( $dup['items'], 'slug' ), 'Sluglar benzersiz olmali' );
assert_true( $dup === kinefi_sss_sanitize_dataset( $dup ), 'Yeniden kaydetme veriyi degistirmemeli' );

// 9. Kesilen uzun slug sonda tire bırakmaz.
assert_true( ! str_ends_with( kinefi_sss_slugify( str_repeat( 'a', 79 ) . ' son' ), '-' ), 'Slug tire ile bitmemeli' );

// 10. Hatalı içe aktarma mevcut veriyi silemez.
foreach ( array( 'bozuk', '{}', '{"items":[]}', '{"categories":"x","items":[]}', '{"categories":[],"items":[]}', '{"categories":[{"title":"A"}],"items":[{"question":"?"}]}' ) as $bad ) {
	assert_true( null === kinefi_sss_parse_import( $bad ), "Gecersiz JSON reddedilmeli: {$bad}" );
}
$ok = kinefi_sss_parse_import( "\xEF\xBB\xBF" . '{"categories":[{"title":"A"}],"items":[{"question":"S","answer":"C"},{"question":""}]}' );
assert_true( null !== $ok && 1 === $ok['skipped'] && 1 === count( $ok['data']['items'] ), 'Atlanan kayit sayisi bildirilmeli' );

// 11. Güncelleme alanları birleştirir, yeni kayıt eklenir.
$rows = kinefi_sss_upsert( array( array( 'id' => 'k', 'slug' => 'eski', 'question' => 'a' ) ), 'k', array( 'question' => 'b' ), 'faq_' );
assert_true( 'eski' === $rows[0]['slug'] && 'b' === $rows[0]['question'], 'Duzenleme baglantiyi korumali' );
assert_true( 2 === count( kinefi_sss_upsert( $rows, '', array( 'question' => 'c' ), 'faq_' ) ), 'Yeni kayit eklenmeli' );

// 12. İletişim kutusu: adres yoksa çizilmez, varsa bağlantı ve varsayılan metinler gelir.
kinefi_sss_save_data( $two );
assert_true( ! str_contains( kinefi_sss_render_faq(), 'kinefi-sss-contact' ), 'Adres bos iken iletisim kutusu olmamali' );
$clean = kinefi_sss_sanitize_settings( array( 'contact_url' => 'javascript:alert(1)', 'contact_title' => '', 'contact_button' => '' ) );
assert_true( '' === $clean['contact_url'] && 'Bize Ulaşın' === $clean['contact_button'], 'Gecersiz adres ve bos metin temizlenmeli' );
update_option( KINEFI_SSS_OPT_SETTINGS, array_merge( kinefi_sss_default_settings(), array( 'contact_url' => 'https://example.org/iletisim' ) ) );
$html = kinefi_sss_render_faq();
assert_true( str_contains( $html, 'href="https://example.org/iletisim"' ) && str_contains( $html, 'Başka sorunuz mu var?' ), 'Iletisim kutusu cizilmeli' );
delete_option( KINEFI_SSS_OPT_SETTINGS );

echo "All kinefi-sss PHP tests passed.\n";
