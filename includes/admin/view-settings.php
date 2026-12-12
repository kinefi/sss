<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ayarlar sekmesi.
 *
 * @param array<string, mixed> $settings Ayarlar.
 */
function kinefi_sss_view_settings( array $settings ): void {
	?>
	<div class="kinefi-sss-card" style="max-width: 760px;">
		<h2><?php esc_html_e( 'Genel Görünüm ve Davranış Ayarları', 'kinefi-sss' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'kinefi_sss_admin_save_settings' ); ?>
			<input type="hidden" name="action" value="kinefi_sss_save_settings" />

			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Sayfa İçi Canlı Arama', 'kinefi-sss' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[enable_search]" value="1" <?php checked( ! empty( $settings['enable_search'] ) ); ?> />
							<?php esc_html_e( 'SSS listesinin üstünde anlık arama kutusu göster', 'kinefi-sss' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Arama Kutusu Yer Tutucusu', 'kinefi-sss' ); ?></th>
					<td>
						<input type="text" name="settings[search_placeholder]" class="regular-text" value="<?php echo esc_attr( (string) $settings['search_placeholder'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tümünü Aç / Kapat Düğmesi', 'kinefi-sss' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[enable_expand_all]" value="1" <?php checked( ! empty( $settings['enable_expand_all'] ) ); ?> />
							<?php esc_html_e( 'Tüm soruları tek tıkla açıp kapatma düğmesini göster', 'kinefi-sss' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Tek Açık Soru Modu', 'kinefi-sss' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[single_open_mode]" value="1" <?php checked( ! empty( $settings['single_open_mode'] ) ); ?> />
							<?php esc_html_e( 'Bir soru açıldığında diğer açık soruyu otomatik kapat', 'kinefi-sss' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Doğrudan Soru Bağlantısı (#slug)', 'kinefi-sss' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[enable_deep_link]" value="1" <?php checked( ! empty( $settings['enable_deep_link'] ) ); ?> />
							<?php esc_html_e( 'Soru açıldığında URL adresine #soru-adi ekle ve bağlantıyla gelindiğinde soruyu otomatik aç', 'kinefi-sss' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'FAQPage JSON-LD', 'kinefi-sss' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[enable_schema]" value="1" <?php checked( ! empty( $settings['enable_schema'] ) ); ?> />
							<?php esc_html_e( 'Arama motorlarının içeriği anlaması için FAQPage yapılandırılmış verisi ekle (Google, Mayıs 2026\'dan beri SSS zengin sonucu göstermiyor)', 'kinefi-sss' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Varsayılan Vurgu Rengi', 'kinefi-sss' ); ?></th>
					<td>
						<input type="text" name="settings[accent_color]" class="kinefi-color-field" data-default-color="<?php echo esc_attr( kinefi_sss_default_settings()['accent_color'] ); ?>" value="<?php echo esc_attr( (string) $settings['accent_color'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Varsayılan Bölüm Başlığı Arka Planı', 'kinefi-sss' ); ?></th>
					<td>
						<input type="text" name="settings[category_bg_color]" class="kinefi-color-field" data-default-color="<?php echo esc_attr( kinefi_sss_default_settings()['category_bg_color'] ); ?>" value="<?php echo esc_attr( (string) $settings['category_bg_color'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Çerçeve Rengi', 'kinefi-sss' ); ?></th>
					<td>
						<input type="text" name="settings[border_color]" class="kinefi-color-field" data-default-color="<?php echo esc_attr( kinefi_sss_default_settings()['border_color'] ); ?>" value="<?php echo esc_attr( (string) $settings['border_color'] ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Başka Sorunuz Var Mı? Bağlantısı', 'kinefi-sss' ); ?></th>
					<td>
						<p><input type="url" name="settings[contact_url]" class="regular-text" value="<?php echo esc_attr( (string) $settings['contact_url'] ); ?>" placeholder="https://.../iletisim" aria-label="<?php esc_attr_e( 'İletişim sayfası adresi', 'kinefi-sss' ); ?>" /></p>
						<p><input type="text" name="settings[contact_title]" class="regular-text" maxlength="120" value="<?php echo esc_attr( (string) $settings['contact_title'] ); ?>" aria-label="<?php esc_attr_e( 'Kutu başlığı', 'kinefi-sss' ); ?>" /></p>
						<p><input type="text" name="settings[contact_button]" class="regular-text" maxlength="60" value="<?php echo esc_attr( (string) $settings['contact_button'] ); ?>" aria-label="<?php esc_attr_e( 'Düğme yazısı', 'kinefi-sss' ); ?>" /></p>
						<p class="description"><?php esc_html_e( 'Listenin altında iletişim sayfasına bağlantı veren bir kutu gösterir. Adres boşsa kutu görünmez.', 'kinefi-sss' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Kaldırma İşlemi', 'kinefi-sss' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="settings[delete_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_on_uninstall'] ) ); ?> />
							<?php esc_html_e( 'Eklenti tamamen silindiğinde tüm SSS kayıtlarını veritabanından temizle', 'kinefi-sss' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Ayarları Kaydet', 'kinefi-sss' ); ?></button>
			</p>
		</form>

		<h2><?php esc_html_e( 'Güncellemeler', 'kinefi-sss' ); ?></h2>
		<?php $update = kinefi_sss_get_cached_update(); ?>
		<table class="widefat striped" style="max-width: 700px;">
			<tbody>
				<tr><td><?php esc_html_e( 'Kurulu sürüm', 'kinefi-sss' ); ?></td><td><?php echo esc_html( KINEFI_SSS_VERSION ); ?></td></tr>
				<tr>
					<td><?php esc_html_e( 'Durum', 'kinefi-sss' ); ?></td>
					<td>
						<?php if ( $update ) : ?>
							<strong>
								<?php
								/* translators: %s: sürüm numarası. */
								echo esc_html( sprintf( __( 'Yeni sürüm var: %s', 'kinefi-sss' ), $update['version'] ) );
								?>
							</strong>
							— <a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Eklentiler sayfasında güncelle', 'kinefi-sss' ); ?></a>
						<?php else : ?>
							<?php esc_html_e( 'Bilinen yeni sürüm yok (denetim günde bir kez yapılır).', 'kinefi-sss' ); ?>
						<?php endif; ?>
					</td>
				</tr>
			</tbody>
		</table>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 8px;">
			<?php wp_nonce_field( 'kinefi_sss_admin_check_update' ); ?>
			<input type="hidden" name="action" value="kinefi_sss_check_update" />
			<button type="submit" class="button"><?php esc_html_e( 'Güncellemeyi şimdi denetle', 'kinefi-sss' ); ?></button>
			<span class="description"><?php esc_html_e( 'GitHub\'daki son sürüme bakar; güncelleme kendiliğinden kurulmaz.', 'kinefi-sss' ); ?></span>
		</form>
	</div>
	<?php
}
