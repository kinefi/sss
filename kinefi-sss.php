<?php
/**
 * Plugin Name:       SSS & Merak Edilenler
 * Plugin URI:        https://github.com/kinefi/sss
 * Description:       Kategorilere ayrılmış, bölüm bazlı renk ve görsel destekli, canlı aramalı, erişilebilir akordeon yapısında Sıkça Sorulan Sorular (Merak Edilenler) eklentisi.
 * Version:           1.2.0
 * Requires at least: 7.0
 * Tested up to:      7.2
 * Requires PHP:      8.4
 * Author:            kinefi
 * Author URI:        https://github.com/kinefi
 * Update URI:        https://github.com/kinefi/sss
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       kinefi-sss
 * Domain Path:       /languages
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KINEFI_SSS_VERSION', '1.2.0' );
define( 'KINEFI_SSS_FILE', __FILE__ );
define( 'KINEFI_SSS_DIR', plugin_dir_path( __FILE__ ) );
define( 'KINEFI_SSS_URL', plugin_dir_url( __FILE__ ) );

require_once KINEFI_SSS_DIR . 'includes/i18n.php';
require_once KINEFI_SSS_DIR . 'includes/updater.php';
require_once KINEFI_SSS_DIR . 'includes/settings.php';
require_once KINEFI_SSS_DIR . 'includes/storage.php';
require_once KINEFI_SSS_DIR . 'includes/schema.php';
require_once KINEFI_SSS_DIR . 'includes/assets.php';
require_once KINEFI_SSS_DIR . 'includes/render.php';
require_once KINEFI_SSS_DIR . 'includes/blocks.php';

if ( is_admin() ) {
	require_once KINEFI_SSS_DIR . 'includes/admin/menu.php';
	require_once KINEFI_SSS_DIR . 'includes/admin/actions.php';
	require_once KINEFI_SSS_DIR . 'includes/admin/page.php';
}

register_activation_hook( __FILE__, 'kinefi_sss_activate' );

function kinefi_sss_activate(): void {
	if ( false === get_option( KINEFI_SSS_OPT_SETTINGS, false ) ) {
		add_option( KINEFI_SSS_OPT_SETTINGS, kinefi_sss_default_settings(), '', false );
	}
	if ( false === get_option( KINEFI_SSS_OPT_DATA, false ) ) {
		add_option( KINEFI_SSS_OPT_DATA, kinefi_sss_default_data(), '', false );
	}
}
