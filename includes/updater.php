<?php
/**
 * GitHub sürümlerinden güncelleme bildirimi.
 *
 * Eklenti günde bir kez KINEFI_SSS_UPDATE_REPO deposunun son sürümünü sorar. Kurulu sürümden yeniyse WordPress
 * Eklentiler ekranında olağan "güncelleme var" bildirimini gösterir. Hiçbir şey kendiliğinden kurulmaz; yönetici
 * "Şimdi güncelle" düğmesine basar. Eklenti başlığındaki "Update URI", denetimi wordpress.org yerine aşağıdaki
 * "update_plugins_github.com" kancasına yönlendirir.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const KINEFI_SSS_UPDATE_REPO  = 'kinefi/sss';
const KINEFI_SSS_UPDATE_CACHE = 'kinefi_sss_update_release';

add_filter( 'update_plugins_github.com', 'kinefi_sss_filter_plugin_update', 10, 3 );
add_filter( 'plugins_api', 'kinefi_sss_filter_plugin_information', 10, 3 );
add_action( 'load-update-core.php', 'kinefi_sss_maybe_clear_update_cache' );

/**
 * Son sürümü döndürür; yoksa veya GitHub'a ulaşılamıyorsa null. Yanıt bir gün (hata bir saat) önbelleğe alınır.
 *
 * @return array{version: string, package: string, url: string, notes: string}|null
 */
function kinefi_sss_get_latest_release( bool $force = false ): ?array {
	if ( ! $force ) {
		$cached = get_transient( KINEFI_SSS_UPDATE_CACHE );
		if ( is_array( $cached ) ) {
			return isset( $cached['version'] ) ? $cached : null;
		}
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . KINEFI_SSS_UPDATE_REPO . '/releases/latest',
		array(
			'timeout'    => 8,
			'user-agent' => 'kinefi-sss/' . KINEFI_SSS_VERSION . '; ' . home_url(),
			'headers'    => array( 'Accept' => 'application/vnd.github+json' ),
		)
	);

	$release = null;
	if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$release = kinefi_sss_parse_release( json_decode( wp_remote_retrieve_body( $response ), true ) );
	}

	set_transient(
		KINEFI_SSS_UPDATE_CACHE,
		$release ?? array( 'none' => 1 ),
		null === $release ? HOUR_IN_SECONDS : DAY_IN_SECONDS
	);

	return $release;
}

/**
 * Önbellekte bilinen daha yeni sürüm; GitHub'a hiç bağlanmaz, her yönetim ekranında çağrılabilir.
 *
 * @return array{version: string, package: string, url: string, notes: string}|null
 */
function kinefi_sss_get_cached_update(): ?array {
	$cached = get_transient( KINEFI_SSS_UPDATE_CACHE );

	if ( is_array( $cached ) && isset( $cached['version'] ) && version_compare( $cached['version'], KINEFI_SSS_VERSION, '>' ) ) {
		return $cached;
	}

	return null;
}

/**
 * "Şimdi denetle": GitHub'a hemen sorar ve Eklentiler ekranındaki listeyi tazeler.
 *
 * @return 'available'|'current'|'error'
 */
function kinefi_sss_check_for_update_now(): string {
	delete_transient( KINEFI_SSS_UPDATE_CACHE );
	$release = kinefi_sss_get_latest_release( true );
	delete_site_transient( 'update_plugins' );

	if ( null === $release ) {
		return 'error';
	}

	return version_compare( $release['version'], KINEFI_SSS_VERSION, '>' ) ? 'available' : 'current';
}

/**
 * GitHub'ın sürüm JSON'unu doğrular. İndirme, bu deponun github.com üzerinden https ile sunulan
 * "kinefi-sss-X.Y.Z.zip" dosyası olmalıdır; başka her şey yok sayılır.
 *
 * @param mixed $data Çözülmüş JSON.
 * @return array{version: string, package: string, url: string, notes: string}|null
 */
function kinefi_sss_parse_release( mixed $data ): ?array {
	if ( ! is_array( $data ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) || empty( $data['tag_name'] ) ) {
		return null;
	}

	$version = ltrim( (string) $data['tag_name'], 'vV' );
	if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $version ) ) {
		return null;
	}

	$prefix  = 'https://github.com/' . KINEFI_SSS_UPDATE_REPO . '/releases/download/';
	$package = '';
	foreach ( is_array( $data['assets'] ?? null ) ? $data['assets'] : array() as $asset ) {
		$url = (string) ( $asset['browser_download_url'] ?? '' );
		if ( ( $asset['name'] ?? '' ) === 'kinefi-sss-' . $version . '.zip' && str_starts_with( $url, $prefix ) ) {
			$package = $url;
			break;
		}
	}
	if ( '' === $package ) {
		return null;
	}

	return array(
		'version' => $version,
		'package' => $package,
		'url'     => 'https://github.com/' . KINEFI_SSS_UPDATE_REPO . '/releases/tag/' . rawurlencode( (string) $data['tag_name'] ),
		'notes'   => substr( (string) ( $data['body'] ?? '' ), 0, 5000 ),
	);
}

/**
 * WordPress, "Update URI" sunucusu github.com olan her eklenti için bunu sorar (WordPress 5.8+).
 * Dizi döndürmek güncelleme sunar; değeri değiştirmeden döndürmek sunmaz.
 *
 * @param mixed                $update      Şu ana kadarki yanıt.
 * @param array<string, mixed> $plugin_data Eklenti başlığı.
 * @param string               $plugin_file Eklenti dosyası (klasör/dosya.php).
 * @return mixed
 */
function kinefi_sss_filter_plugin_update( mixed $update, array $plugin_data, string $plugin_file ): mixed {
	if ( plugin_basename( KINEFI_SSS_FILE ) !== $plugin_file ) {
		return $update;
	}

	$release = kinefi_sss_get_latest_release();
	if ( null === $release || ! version_compare( $release['version'], KINEFI_SSS_VERSION, '>' ) ) {
		return $update;
	}

	return array(
		'id'           => 'https://github.com/' . KINEFI_SSS_UPDATE_REPO,
		'slug'         => 'kinefi-sss',
		'version'      => $release['version'],
		'url'          => $release['url'],
		'package'      => $release['package'],
		'tested'       => '',
		'requires_php' => '8.4',
	);
}

/**
 * Eklentiler ekranındaki "Ayrıntıları gör" penceresini sürüm notlarıyla doldurur.
 *
 * @param mixed $result Şu ana kadarki yanıt.
 * @param mixed $args   İstek bağımsız değişkenleri.
 * @return mixed
 */
function kinefi_sss_filter_plugin_information( mixed $result, string $action, mixed $args ): mixed {
	if ( 'plugin_information' !== $action || ! is_object( $args ) || 'kinefi-sss' !== ( $args->slug ?? '' ) ) {
		return $result;
	}

	$release = kinefi_sss_get_latest_release();
	if ( null === $release ) {
		return $result;
	}

	return (object) array(
		'name'          => 'SSS & Merak Edilenler',
		'slug'          => 'kinefi-sss',
		'version'       => $release['version'],
		'author'        => '<a href="https://github.com/kinefi">kinefi</a>',
		'homepage'      => 'https://github.com/' . KINEFI_SSS_UPDATE_REPO,
		'requires_php'  => '8.4',
		'download_link' => $release['package'],
		'sections'      => array(
			'changelog' => '<pre style="white-space: pre-wrap;">' . esc_html( $release['notes'] ) . '</pre>',
		),
	);
}

/**
 * Güncellemeler ekranındaki "Tekrar denetle" günlük önbelleği beklemez.
 */
function kinefi_sss_maybe_clear_update_cache(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Yalnızca önbelleği temizler; veri değişmez.
	if ( isset( $_GET['force-check'] ) ) {
		delete_transient( KINEFI_SSS_UPDATE_CACHE );
	}
}
