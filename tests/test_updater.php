<?php
declare(strict_types=1);

// GitHub güncelleme denetimi testleri (ağ yok: wp_remote_get taklit edilir).
require_once __DIR__ . '/wp_stubs.php';

define( 'KINEFI_SSS_VERSION', '1.2.0' );
define( 'KINEFI_SSS_FILE', dirname( __DIR__ ) . '/kinefi-sss.php' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );

$GLOBALS['__tr'] = array();
$GLOBALS['__calls'] = array();
$GLOBALS['__resp'] = array();
$GLOBALS['__site_tr_deleted'] = array();

class WP_Error {}
function add_filter( string $hook, callable $cb, int $priority = 10, int $args = 1 ): void {}
function is_wp_error( mixed $x ): bool {
	return $x instanceof WP_Error;
}
function home_url(): string {
	return 'https://example.org';
}
function plugin_basename( string $file ): string {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}
function get_transient( string $k ): mixed {
	return $GLOBALS['__tr'][ $k ][0] ?? false;
}
function set_transient( string $k, mixed $v, int $ttl ): bool {
	$GLOBALS['__tr'][ $k ] = array( $v, $ttl );
	return true;
}
function delete_transient( string $k ): bool {
	unset( $GLOBALS['__tr'][ $k ] );
	return true;
}
function delete_site_transient( string $k ): bool {
	$GLOBALS['__site_tr_deleted'][] = $k;
	return true;
}
function wp_remote_get( string $url, array $args = array() ): mixed {
	$GLOBALS['__calls'][] = array( $url, $args );
	return $GLOBALS['__resp'];
}
function wp_remote_retrieve_response_code( mixed $r ): int {
	return $r['code'];
}
function wp_remote_retrieve_body( mixed $r ): string {
	return $r['body'];
}

require_once __DIR__ . '/../includes/updater.php';

function assert_true( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL: {$msg}\n" );
		exit( 1 );
	}
}

function release( string $tag, array $extra = array() ): array {
	$v = ltrim( $tag, 'v' );

	return array_merge(
		array(
			'tag_name'   => $tag,
			'draft'      => false,
			'prerelease' => false,
			'body'       => "Notes <b>{$v}</b>",
			'assets'     => array(
				array(
					'name'                 => "kinefi-sss-{$v}.zip",
					'browser_download_url' => "https://github.com/kinefi/sss/releases/download/{$tag}/kinefi-sss-{$v}.zip",
				),
			),
		),
		$extra
	);
}

function respond( mixed $data, int $code = 200 ): void {
	$GLOBALS['__tr']    = array();
	$GLOBALS['__calls'] = array();
	$GLOBALS['__resp']  = array(
		'code' => $code,
		'body' => json_encode( $data ),
	);
}

$main = file_get_contents( dirname( __DIR__ ) . '/kinefi-sss.php' );
assert_true( str_contains( $main, 'Update URI:        https://github.com/kinefi/sss' ), 'Baslikta Update URI olmali' );
assert_true( str_contains( $main, 'Version:           ' . KINEFI_SSS_VERSION ), 'Baslik surumu sabitle ayni olmali' );

$file = plugin_basename( KINEFI_SSS_FILE );

// Daha yeni sürüm sunulur.
respond( release( 'v9.0.0' ) );
$u = kinefi_sss_filter_plugin_update( false, array(), $file );
assert_true( is_array( $u ) && '9.0.0' === $u['version'] && 'kinefi-sss' === $u['slug'], 'Yeni surum sunulmali' );
assert_true( 'https://github.com/kinefi/sss/releases/download/v9.0.0/kinefi-sss-9.0.0.zip' === $u['package'], 'Paket surum zip dosyasi olmali' );
assert_true( 1 === count( $GLOBALS['__calls'] ) && 'https://api.github.com/repos/kinefi/sss/releases/latest' === $GLOBALS['__calls'][0][0], 'Istek releases/latest adresine gitmeli' );
assert_true( DAY_IN_SECONDS === $GLOBALS['__tr'][ KINEFI_SSS_UPDATE_CACHE ][1], 'Yanit bir gun onbellege alinmali' );
kinefi_sss_filter_plugin_update( false, array(), $file );
assert_true( 1 === count( $GLOBALS['__calls'] ), 'Ikinci denetim GitHub a gitmemeli' );
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), 'baska/baska.php' ), 'Baska eklentiye dokunulmamali' );

// Aynı ya da eski sürüm sunulmaz.
foreach ( array( 'v' . KINEFI_SSS_VERSION, 'v1.0.0' ) as $tag ) {
	respond( release( $tag ) );
	assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), "{$tag} icin guncelleme sunulmamali" );
}

// Reddedilen sürümler.
respond( release( 'v9.0.0', array( 'prerelease' => true ) ) );
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), 'On surum yok sayilmali' );
respond( release( 'v9.0.0', array( 'draft' => true ) ) );
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), 'Taslak yok sayilmali' );
respond( release( 'nightly' ) );
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), 'Tuhaf etiket yok sayilmali' );
respond( release( 'v9.0.0', array( 'assets' => array() ) ) );
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), 'Zip dosyasiz surum yok sayilmali' );
$r = release( 'v9.0.0' );
$r['assets'][0]['browser_download_url'] = 'https://evil.example/kinefi-sss-9.0.0.zip';
respond( $r );
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), 'Yabanci indirme adresi yok sayilmali' );
$r = release( 'v9.0.0' );
$r['assets'][0]['name'] = 'baska.zip';
respond( $r );
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), 'Yanlis adli dosya yok sayilmali' );

// Hata bir saat önbelleğe alınır.
respond( array(), 403 );
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), 'HTTP hatasinda guncelleme olmamali' );
assert_true( HOUR_IN_SECONDS === $GLOBALS['__tr'][ KINEFI_SSS_UPDATE_CACHE ][1], 'Hata bir saat onbellege alinmali' );
kinefi_sss_filter_plugin_update( false, array(), $file );
assert_true( 1 === count( $GLOBALS['__calls'] ), 'Hata bir saat icinde yeniden denenmemeli' );
respond( array() );
$GLOBALS['__resp'] = new WP_Error();
assert_true( false === kinefi_sss_filter_plugin_update( false, array(), $file ), 'Ag hatasinda guncelleme olmamali' );

// "Tekrar denetle" önbelleği temizler.
respond( release( 'v9.0.0' ) );
kinefi_sss_get_latest_release();
$_GET['force-check'] = '1';
kinefi_sss_maybe_clear_update_cache();
assert_true( ! isset( $GLOBALS['__tr'][ KINEFI_SSS_UPDATE_CACHE ] ), 'force-check onbellegi temizlemeli' );
unset( $_GET['force-check'] );

// "Ayrıntıları gör" penceresi.
respond( release( 'v9.0.0' ) );
$info = kinefi_sss_filter_plugin_information( false, 'plugin_information', (object) array( 'slug' => 'kinefi-sss' ) );
assert_true( is_object( $info ) && '9.0.0' === $info->version && $info->download_link === $u['package'], 'Ayrinti penceresi dolmali' );
assert_true( ! str_contains( $info->sections['changelog'], '<b>' ), 'Surum notlari kacislanmali' );
assert_true( false === kinefi_sss_filter_plugin_information( false, 'plugin_information', (object) array( 'slug' => 'x' ) ), 'Baska slug a dokunulmamali' );
assert_true( false === kinefi_sss_filter_plugin_information( false, 'query_plugins', (object) array( 'slug' => 'kinefi-sss' ) ), 'Baska eyleme dokunulmamali' );

// "Şimdi denetle".
respond( release( 'v9.0.0' ) );
assert_true( null === kinefi_sss_get_cached_update() && 0 === count( $GLOBALS['__calls'] ), 'Bos onbellek: bildirim ve istek olmamali' );
assert_true( 'available' === kinefi_sss_check_for_update_now(), 'Yeni surum bildirilmeli' );
assert_true( array( 'update_plugins' ) === $GLOBALS['__site_tr_deleted'], 'Eklentiler listesi tazelenmeli' );
assert_true( '9.0.0' === kinefi_sss_get_cached_update()['version'] && 1 === count( $GLOBALS['__calls'] ), 'Bilinen guncelleme istek olmadan okunmali' );
respond( release( 'v' . KINEFI_SSS_VERSION ) );
assert_true( 'current' === kinefi_sss_check_for_update_now() && null === kinefi_sss_get_cached_update(), 'Guncel surum bildirilmeli' );
respond( array(), 500 );
assert_true( 'error' === kinefi_sss_check_for_update_now(), 'Hata bildirilmeli' );

echo "All kinefi-sss updater tests passed.\n";
