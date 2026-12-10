<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_head', 'kinefi_sss_output_jsonld', 20 );

/**
 * Sayfada SSS bloğu varsa <head> içine FAQPage JSON-LD şeması basar.
 */
function kinefi_sss_output_jsonld(): void {
	if ( is_admin() || ! is_singular() ) {
		return;
	}

	$settings = kinefi_sss_get_settings();
	if ( empty( $settings['enable_schema'] ) ) {
		return;
	}

	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}

	if ( ! has_block( 'kinefi-sss/liste', $post ) ) {
		return;
	}

	$data = kinefi_sss_get_data();
	if ( empty( $data['items'] ) ) {
		return;
	}

	$schema = kinefi_sss_build_faq_schema( $data['items'] );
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
		$a = trim( wp_strip_all_tags( (string) ( $item['answer'] ?? '' ) ) );

		if ( '' === $q || '' === $a ) {
			continue;
		}

		$entities[] = array(
			'@type'          => 'Question',
			'name'           => $q,
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => preg_replace( '/\s+/u', ' ', $a ) ?? $a,
			),
		);
	}

	return array(
		'@context'   => 'https://schema.org',
		'@type'      => 'FAQPage',
		'mainEntity' => $entities,
	);
}
