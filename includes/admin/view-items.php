<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sorular sekmesi.
 *
 * @param array<string, mixed> $data      SSS verisi.
 * @param array<string, mixed> $settings  Ayarlar.
 * @param string               $edit_item Düzenlenen soru kimliği.
 * @param array<string, mixed> $draft     Kaydedilemeyen form girdisi.
 */
function kinefi_sss_view_items( array $data, array $settings, string $edit_item, array $draft ): void {
	$cat_map      = array_column( $data['categories'], null, 'id' );
	$current_item = array(
		'id'          => '',
		'category_id' => $data['categories'][0]['id'] ?? '',
		'question'    => '',
		'answer'      => '',
		'order'       => ( count( $data['items'] ) + 1 ) * 10,
		'is_open'     => false,
	);
	foreach ( $data['items'] as $it ) {
		if ( '' !== $edit_item && (string) $it['id'] === $edit_item ) {
			$current_item = $it;
			break;
		}
	}
	// Kaydedilemeyen form girdisi kaybolmasın.
	$current_item = array_merge( $current_item, $draft );
	?>
	<div class="kinefi-sss-grid">
		<div class="kinefi-sss-card">
			<h2><?php echo '' !== $current_item['id'] ? esc_html__( 'Soruyu Düzenle', 'kinefi-sss' ) : esc_html__( 'Yeni Soru-Cevap Ekle', 'kinefi-sss' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'kinefi_sss_admin_save_item' ); ?>
				<input type="hidden" name="action" value="kinefi_sss_save_item" />
				<input type="hidden" name="item_id" value="<?php echo esc_attr( (string) $current_item['id'] ); ?>" />

				<p>
					<label for="kinefi-sss-cat"><strong><?php esc_html_e( 'Bölüm / Kategori', 'kinefi-sss' ); ?></strong></label><br />
					<select id="kinefi-sss-cat" name="category_id" class="widefat">
						<?php foreach ( $data['categories'] as $cat ) : ?>
							<option value="<?php echo esc_attr( (string) $cat['id'] ); ?>" <?php selected( (string) $current_item['category_id'], (string) $cat['id'] ); ?>>
								<?php echo esc_html( (string) $cat['title'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>

				<p>
					<label for="kinefi-sss-q"><strong><?php esc_html_e( 'Soru', 'kinefi-sss' ); ?></strong></label><br />
					<input type="text" id="kinefi-sss-q" name="question" class="widefat" required value="<?php echo esc_attr( (string) $current_item['question'] ); ?>" placeholder="<?php esc_attr_e( 'Örn: Konser biletlerini nereden alabiliriz?', 'kinefi-sss' ); ?>" />
				</p>

				<div>
					<label for="kinefi_sss_answer_editor"><strong><?php esc_html_e( 'Cevap', 'kinefi-sss' ); ?></strong></label>
					<?php
					wp_editor(
						(string) $current_item['answer'],
						'kinefi_sss_answer_editor',
						array(
							'textarea_name' => 'answer',
							'textarea_rows' => 7,
							'media_buttons' => false,
							'teeny'         => true,
						)
					);
					?>
				</div>

				<div class="kinefi-sss-inline-fields">
					<p>
						<label for="kinefi-sss-order"><strong><?php esc_html_e( 'Sıra No', 'kinefi-sss' ); ?></strong></label><br />
						<input type="number" id="kinefi-sss-order" name="order" class="small-text" value="<?php echo esc_attr( (string) $current_item['order'] ); ?>" />
					</p>
					<p style="padding-top: 22px;">
						<label>
							<input type="checkbox" name="is_open" value="1" <?php checked( ! empty( $current_item['is_open'] ) ); ?> />
							<?php esc_html_e( 'Sayfa açıldığında açık gelsin', 'kinefi-sss' ); ?>
						</label>
					</p>
				</div>

				<p>
					<button type="submit" class="button button-primary">
						<?php echo '' !== $current_item['id'] ? esc_html__( 'Soruyu Güncelle', 'kinefi-sss' ) : esc_html__( 'Soruyu Ekle', 'kinefi-sss' ); ?>
					</button>
					<?php if ( '' !== $current_item['id'] ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=items' ) ); ?>" class="button"><?php esc_html_e( 'Vazgeç', 'kinefi-sss' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>

		<div class="kinefi-sss-card">
			<h2><?php esc_html_e( 'Kayıtlı Sorular', 'kinefi-sss' ); ?></h2>
			<?php if ( empty( $data['items'] ) ) : ?>
				<p><?php esc_html_e( 'Henüz soru eklenmemiş.', 'kinefi-sss' ); ?></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th style="width: 55px;"><?php esc_html_e( 'Sıra', 'kinefi-sss' ); ?></th>
							<th><?php esc_html_e( 'Soru', 'kinefi-sss' ); ?></th>
							<th style="width: 180px;"><?php esc_html_e( 'Bölüm', 'kinefi-sss' ); ?></th>
							<th style="width: 130px;"><?php esc_html_e( 'İşlemler', 'kinefi-sss' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $data['items'] as $it ) : ?>
							<?php
							$c_info  = $cat_map[ (string) $it['category_id'] ] ?? null;
							$c_title = $c_info ? (string) $c_info['title'] : '-';
							$c_badge = ( $c_info && ! empty( $c_info['accent_color'] ) ) ? (string) $c_info['accent_color'] : (string) $settings['accent_color'];
							?>
							<tr>
								<td><?php echo esc_html( (string) $it['order'] ); ?></td>
								<td>
									<strong><?php echo esc_html( (string) $it['question'] ); ?></strong>
									<div class="row-actions">
										<span><code>#<?php echo esc_html( (string) $it['slug'] ); ?></code></span>
									</div>
								</td>
								<td>
									<span class="kinefi-sss-badge" style="border-left: 4px solid <?php echo esc_attr( $c_badge ); ?>;">
										<?php echo esc_html( $c_title ); ?>
									</span>
								</td>
								<td>
									<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=items&edit_item=' . rawurlencode( (string) $it['id'] ) ) ); ?>">
										<?php esc_html_e( 'Düzenle', 'kinefi-sss' ); ?>
									</a>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" data-confirm="<?php esc_attr_e( 'Bu soruyu silmek istediğinize emin misiniz?', 'kinefi-sss' ); ?>">
										<?php wp_nonce_field( 'kinefi_sss_admin_delete_item' ); ?>
										<input type="hidden" name="action" value="kinefi_sss_delete_item" />
										<input type="hidden" name="item_id" value="<?php echo esc_attr( (string) $it['id'] ); ?>" />
										<button type="submit" class="button button-small button-link-delete"><?php esc_html_e( 'Sil', 'kinefi-sss' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
