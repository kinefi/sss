<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Alt bilgide basılır: o sayfada gerçekten gösterilen sorular ancak içerik işlendikten sonra bellidir.
add_action( 'wp_footer', 'kinefi_sss_output_jsonld', 5 );

/**
 * Sayfada gösterilen soruları biriktirir (kimliğe göre tekil).
 *
 * @param array<int, array<string, mixed>> $items Yeni gösterilen sorular.
 * @return array<string, array<string, mixed>> Şu ana kadar biriken tüm sorular.
 */
function kinefi_sss_collect_schema_items( array $items = array() ): array {
	static $collected = array();

	foreach ( $items as $item ) {
		$collected[ (string) $item['id'] ] = $item;
	}

	return $collected;
}

/**
 * Tekil sayfalarda, gösterilen sorular için FAQPage JSON-LD basar.
 */
function kinefi_sss_output_jsonld(): void {
	if ( ! is_singular() || empty( kinefi_sss_get_settings()['enable_schema'] ) ) {
		return;
	}

	$schema = kinefi_sss_build_faq_schema( array_values( kinefi_sss_collect_schema_items() ) );
	if ( empty( $schema['mainEntity'] ) ) {
		return;
	}

	$json = wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG );
	if ( false === $json ) {
		return;
	}

	echo "\n" . '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Soru-cevap listesinden schema.org/FAQPage dizisi oluşturur.
 *
 * @param array<int, array<string, mixed>> $items Soru öğeleri.
 * @return array<string, mixed>
 */
function kinefi_sss_build_faq_schema( array $items ): array {
	$entities = array();

	foreach ( $items as $item ) {
		$q = trim( (string) ( $item['question'] ?? '' ) );
		// Paragraf sınırlarında kelimeler birleşmesin diye etiketlerden önce boşluk eklenir.
		$a = wp_strip_all_tags( str_replace( '<', ' <', (string) ( $item['answer'] ?? '' ) ) );
		$a = trim( preg_replace( '/\s+/u', ' ', $a ) ?? $a );

		if ( '' === $q || '' === $a ) {
			continue;
		}

		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $q,
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => $a,
			),
		);
	}

	return array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	);
}
