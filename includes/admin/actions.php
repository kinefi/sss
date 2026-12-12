<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

foreach ( array( 'save_item', 'delete_item', 'save_category', 'delete_category', 'save_settings', 'import_json', 'check_update' ) as $kinefi_sss_action ) {
	add_action( 'admin_post_kinefi_sss_' . $kinefi_sss_action, 'kinefi_sss_handle_' . $kinefi_sss_action );
}

/**
 * Yetki ve nonce denetimi. Her işleyici ilk iş olarak bunu çağırır.
 */
function kinefi_sss_guard( string $action ): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz bulunmuyor.', 'kinefi-sss' ) );
	}
	check_admin_referer( 'kinefi_sss_admin_' . $action );
}

/**
 * Ters eğik çizgileri kaldırılmış ham POST değeri. Temizleme çağıran tarafta yapılır.
 */
function kinefi_sss_post( string $key ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
}

function kinefi_sss_redirect( string $tab, string $notice, array $extra = array() ): never {
	wp_safe_redirect(
		add_query_arg(
			array_merge(
				array(
					'page'   => 'kinefi-sss',
					'tab'    => $tab,
					'notice' => $notice,
				),
				$extra
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

/**
 * Eksik alan yüzünden kaydedilemeyen girdiyi kısa süre saklar ve forma geri döner.
 *
 * @param array<string, mixed> $fields Form alanları.
 */
function kinefi_sss_reject( string $tab, string $edit_key, string $id, array $fields ): never {
	set_transient( 'kinefi_sss_draft_' . get_current_user_id(), array_merge( $fields, array( 'tab' => $tab ) ), 5 * MINUTE_IN_SECONDS );
	kinefi_sss_redirect( $tab, 'missing_fields', '' !== $id ? array( $edit_key => $id ) : array() );
}

function kinefi_sss_handle_save_item(): void {
	kinefi_sss_guard( 'save_item' );

	$id     = sanitize_key( kinefi_sss_post( 'item_id' ) );
	$fields = array(
		'category_id' => sanitize_key( kinefi_sss_post( 'category_id' ) ),
		'question'    => sanitize_text_field( kinefi_sss_post( 'question' ) ),
		'answer'      => wp_kses_post( kinefi_sss_post( 'answer' ) ),
		'order'       => (int) kinefi_sss_post( 'order' ),
		'is_open'     => '' !== kinefi_sss_post( 'is_open' ),
	);

	if ( '' === $fields['question'] || ! kinefi_sss_has_content( $fields['answer'] ) ) {
		kinefi_sss_reject( 'items', 'edit_item', $id, $fields );
	}

	$data          = kinefi_sss_get_data();
	$data['items'] = kinefi_sss_upsert( $data['items'], $id, $fields, 'faq_' );
	kinefi_sss_save_data( $data );
	kinefi_sss_redirect( 'items', 'saved' );
}

function kinefi_sss_handle_delete_item(): void {
	kinefi_sss_guard( 'delete_item' );

	$id            = sanitize_key( kinefi_sss_post( 'item_id' ) );
	$data          = kinefi_sss_get_data();
	$data['items'] = array_filter( $data['items'], static fn( array $item ): bool => (string) $item['id'] !== $id );
	kinefi_sss_save_data( $data );
	kinefi_sss_redirect( 'items', 'deleted' );
}

function kinefi_sss_handle_save_category(): void {
	kinefi_sss_guard( 'save_category' );

	$id     = sanitize_key( kinefi_sss_post( 'cat_id' ) );
	$fields = array(
		'title'        => sanitize_text_field( kinefi_sss_post( 'title' ) ),
		'description'  => sanitize_textarea_field( kinefi_sss_post( 'description' ) ),
		'accent_color' => (string) sanitize_hex_color( kinefi_sss_post( 'accent_color' ) ),
		'bg_color'     => (string) sanitize_hex_color( kinefi_sss_post( 'bg_color' ) ),
		'image_url'    => esc_url_raw( trim( kinefi_sss_post( 'image_url' ) ) ),
		'order'        => (int) kinefi_sss_post( 'order' ),
	);

	if ( '' === $fields['title'] ) {
		kinefi_sss_reject( 'categories', 'edit_cat', $id, $fields );
	}

	$data               = kinefi_sss_get_data();
	$data['categories'] = kinefi_sss_upsert( $data['categories'], $id, $fields, 'cat_' );
	kinefi_sss_save_data( $data );
	kinefi_sss_redirect( 'categories', 'saved' );
}

function kinefi_sss_handle_delete_category(): void {
	kinefi_sss_guard( 'delete_category' );

	$id   = sanitize_key( kinefi_sss_post( 'cat_id' ) );
	$data = kinefi_sss_get_data();

	if ( count( $data['categories'] ) > 1 ) {
		// Bölümün soruları, temizleme sırasında kalan ilk bölüme taşınır.
		$data['categories'] = array_filter( $data['categories'], static fn( array $cat ): bool => (string) $cat['id'] !== $id );
		kinefi_sss_save_data( $data );
	}
	kinefi_sss_redirect( 'categories', 'deleted' );
}

function kinefi_sss_handle_save_settings(): void {
	kinefi_sss_guard( 'save_settings' );

	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$raw = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
	update_option( KINEFI_SSS_OPT_SETTINGS, kinefi_sss_sanitize_settings( array_filter( $raw, 'is_scalar' ) ), false );
	kinefi_sss_redirect( 'settings', 'saved' );
}

function kinefi_sss_handle_import_json(): void {
	kinefi_sss_guard( 'import_json' );

	$import = kinefi_sss_parse_import( kinefi_sss_post( 'json_payload' ) );
	if ( null === $import ) {
		kinefi_sss_redirect( 'import_export', 'import_error' );
	}

	kinefi_sss_save_data( $import['data'] );

	if ( $import['skipped'] > 0 ) {
		kinefi_sss_redirect( 'import_export', 'imported_partial', array( 'skipped' => $import['skipped'] ) );
	}
	kinefi_sss_redirect( 'import_export', 'imported' );
}

function kinefi_sss_handle_check_update(): void {
	kinefi_sss_guard( 'check_update' );

	kinefi_sss_redirect( 'settings', 'update_' . kinefi_sss_check_for_update_now() );
}
