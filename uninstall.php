<?php
/**
 * Eklenti kaldırıldığında isteğe bağlı olarak veritabanı seçeneklerini siler.
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'kinefi_sss_settings', array() );

if ( is_array( $settings ) && ! empty( $settings['delete_on_uninstall'] ) ) {
	delete_option( 'kinefi_sss_settings' );
	delete_option( 'kinefi_sss_data' );
}
