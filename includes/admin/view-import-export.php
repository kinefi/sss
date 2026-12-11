<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * İçe / dışa aktarma sekmesi.
 *
 * @param array<string, mixed> $data SSS verisi.
 */
function kinefi_sss_view_import_export( array $data ): void {
	?>
	<div class="kinefi-sss-grid">
		<div class="kinefi-sss-card">
			<h2><?php esc_html_e( 'Dışa Aktar (Yedek Al)', 'kinefi-sss' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Tüm bölümlerinizi, renklerinizi, görsel adreslerinizi ve soru-cevaplarınızı JSON olarak kopyalayıp yedekleyebilirsiniz.', 'kinefi-sss' ); ?></p>
			<textarea rows="14" class="widefat code" readonly><?php echo esc_textarea( (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?></textarea>
		</div>

		<div class="kinefi-sss-card">
			<h2><?php esc_html_e( 'İçe Aktar (JSON Yükle)', 'kinefi-sss' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Hazırladığınız veya yedeklediğiniz JSON verisini yapıştırarak toplu olarak içeri aktarabilirsiniz. Mevcut verilerin üzerine yazılır.', 'kinefi-sss' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Mevcut tüm bölümler ve sorular bu JSON verisiyle değiştirilecek. Devam edilsin mi?', 'kinefi-sss' ); ?>">
				<?php wp_nonce_field( 'kinefi_sss_admin_import_json' ); ?>
				<input type="hidden" name="action" value="kinefi_sss_import_json" />
				<textarea name="json_payload" rows="12" class="widefat code" required aria-label="<?php esc_attr_e( 'İçe aktarılacak JSON', 'kinefi-sss' ); ?>" placeholder='{"categories":[...],"items":[...]}'></textarea>
				<p>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'JSON Verisini İçe Aktar', 'kinefi-sss' ); ?></button>
				</p>
			</form>
		</div>
	</div>
	<?php
}
