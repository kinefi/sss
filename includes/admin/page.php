<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/view-items.php';
require_once __DIR__ . '/view-categories.php';
require_once __DIR__ . '/view-settings.php';
require_once __DIR__ . '/view-import-export.php';

/**
 * Salt okunur sayfa parametresi (sekme, düzenlenen kayıt, bildirim).
 */
function kinefi_sss_query_arg( string $key ): string {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
}

/**
 * Bölüm silme onayında soruların nereye taşınacağını söyler.
 *
 * @param array<int, array<string, mixed>> $categories Sıralı bölümler.
 */
function kinefi_sss_delete_category_message( array $categories, string $id, int $item_count ): string {
	$message = __( 'Bu bölümü silmek istediğinize emin misiniz?', 'kinefi-sss' );

	foreach ( $categories as $cat ) {
		if ( (string) $cat['id'] !== $id && $item_count > 0 ) {
			/* translators: 1: soru sayısı, 2: hedef bölüm adı. */
			return $message . "\n\n" . sprintf( __( 'İçindeki %1$d soru "%2$s" bölümüne taşınacak.', 'kinefi-sss' ), $item_count, (string) $cat['title'] );
		}
	}

	return $message;
}

function kinefi_sss_render_notice( string $notice ): void {
	$messages = array(
		'saved'            => __( 'Değişiklikler kaydedildi.', 'kinefi-sss' ),
		'deleted'          => __( 'Kayıt silindi.', 'kinefi-sss' ),
		'imported'         => __( 'Veriler başarıyla içe aktarıldı.', 'kinefi-sss' ),
		/* translators: %d: atlanan kayıt sayısı. */
		'imported_partial' => sprintf( __( 'Veriler içe aktarıldı; eksik alanlı %d kayıt atlandı.', 'kinefi-sss' ), (int) kinefi_sss_query_arg( 'skipped' ) ),
		'import_error'     => __( 'Geçersiz JSON yapısı; mevcut veriler değiştirilmedi.', 'kinefi-sss' ),
		'missing_fields'   => __( 'Kaydedilmedi: zorunlu alanları doldurun.', 'kinefi-sss' ),
		/* translators: %s: sürüm numarası. */
		'update_available' => sprintf( __( 'Yeni sürüm var: %s. Eklentiler sayfasından güncelleyebilirsiniz.', 'kinefi-sss' ), (string) ( kinefi_sss_get_cached_update()['version'] ?? '' ) ),
		/* translators: %s: sürüm numarası. */
		'update_current'   => sprintf( __( 'Eklenti güncel (sürüm %s).', 'kinefi-sss' ), KINEFI_SSS_VERSION ),
		'update_error'     => __( 'Güncelleme denetlenemedi: GitHub\'a ulaşılamadı veya yayınlanmış uygun bir sürüm bulunamadı. Biraz sonra tekrar deneyin.', 'kinefi-sss' ),
	);

	if ( ! isset( $messages[ $notice ] ) ) {
		return;
	}

	$types = array(
		'import_error'     => 'notice-error',
		'update_error'     => 'notice-error',
		'update_available' => 'notice-warning',
		'missing_fields'   => 'notice-error',
		'imported_partial' => 'notice-warning',
	);
	printf(
		'<div class="notice %s is-dismissible"><p>%s</p></div>',
		esc_attr( $types[ $notice ] ?? 'notice-success' ),
		esc_html( $messages[ $notice ] )
	);
}

/**
 * Yönetim paneli arayüzünü çizer.
 */
function kinefi_sss_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$data     = kinefi_sss_get_data();
	$settings = kinefi_sss_get_settings();
	$tabs     = array(
		'items'         => __( 'Sorular & Cevaplar', 'kinefi-sss' ) . ' (' . count( $data['items'] ) . ')',
		'categories'    => __( 'Bölümler (Renk & Görsel)', 'kinefi-sss' ) . ' (' . count( $data['categories'] ) . ')',
		'settings'      => __( 'Görünüm & Arama Ayarları', 'kinefi-sss' ),
		'import_export' => __( 'İçe / Dışa Aktar (JSON)', 'kinefi-sss' ),
	);
	$active   = kinefi_sss_query_arg( 'tab' );
	$active   = isset( $tabs[ $active ] ) ? $active : 'items';

	$draft_key = 'kinefi_sss_draft_' . get_current_user_id();
	$draft     = get_transient( $draft_key );
	if ( is_array( $draft ) && ( $draft['tab'] ?? '' ) === $active ) {
		delete_transient( $draft_key );
		unset( $draft['tab'] );
	} else {
		$draft = array();
	}
	?>
	<div class="wrap kinefi-sss-admin">
		<h1><?php esc_html_e( 'Merak Edilenler & Sıkça Sorulan Sorular', 'kinefi-sss' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Sayfanıza eklemek için blok düzenleyicide "SSS & Merak Edilenler" Gutenberg bloğunu ekleyebilirsiniz. Sağ kenar çubuğundan tek bir bölüm seçebilir veya arama/açma ayarlarını özelleştirebilirsiniz.', 'kinefi-sss' ); ?>
		</p>

		<?php kinefi_sss_render_notice( kinefi_sss_query_arg( 'notice' ) ); ?>

		<?php $kinefi_sss_update = kinefi_sss_get_cached_update(); ?>
		<?php if ( $kinefi_sss_update && 'settings' !== $active ) : ?>
			<div class="notice notice-info"><p>
				<?php
				/* translators: %s: sürüm numarası. */
				echo esc_html( sprintf( __( 'Yeni sürüm var: %s', 'kinefi-sss' ), $kinefi_sss_update['version'] ) );
				?>
				— <a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Eklentiler sayfasında güncelle', 'kinefi-sss' ); ?></a>
			</p></div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $tab => $label ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=' . $tab ) ); ?>" class="nav-tab <?php echo $tab === $active ? 'nav-tab-active' : ''; ?>">
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<?php
		match ( $active ) {
			'items'         => kinefi_sss_view_items( $data, $settings, kinefi_sss_query_arg( 'edit_item' ), $draft ),
			'categories'    => kinefi_sss_view_categories( $data, $settings, kinefi_sss_query_arg( 'edit_cat' ), $draft ),
			'settings'      => kinefi_sss_view_settings( $settings ),
			'import_export' => kinefi_sss_view_import_export( $data ),
		};
		?>
	</div>
	<?php
}
