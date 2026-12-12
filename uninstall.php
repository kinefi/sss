<?php
/**
 * Eklenti kaldırıldığında, ayarlarda istenmişse veritabanı seçeneklerini siler (çoklu sitede her site için).
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$kinefi_sss_site_ids = is_multisite() ? get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) : array( get_current_blog_id() );

foreach ( $kinefi_sss_site_ids as $kinefi_sss_site_id ) {
	if ( is_multisite() ) {
		switch_to_blog( (int) $kinefi_sss_site_id );
	}

	// Güncelleme önbelleği ayardan bağımsız olarak her zaman silinir.
	delete_transient( 'kinefi_sss_update_release' );

	$kinefi_sss_settings = get_option( 'kinefi_sss_settings', array() );

	if ( is_array( $kinefi_sss_settings ) && ! empty( $kinefi_sss_settings['delete_on_uninstall'] ) ) {
		delete_option( 'kinefi_sss_settings' );
		delete_option( 'kinefi_sss_data' );
	}

	if ( is_multisite() ) {
		restore_current_blog();
	}
}
