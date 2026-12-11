<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bölümler sekmesi.
 *
 * @param array<string, mixed> $data     SSS verisi.
 * @param array<string, mixed> $settings Ayarlar.
 * @param string               $edit_cat Düzenlenen bölüm kimliği.
 * @param array<string, mixed> $draft    Kaydedilemeyen form girdisi.
 */
function kinefi_sss_view_categories( array $data, array $settings, string $edit_cat, array $draft ): void {
	$current_cat = array(
		'id'           => '',
		'title'        => '',
		'description'  => '',
		'accent_color' => '',
		'bg_color'     => '',
		'image_url'    => '',
		'order'        => ( count( $data['categories'] ) + 1 ) * 10,
	);
	foreach ( $data['categories'] as $c ) {
		if ( '' !== $edit_cat && (string) $c['id'] === $edit_cat ) {
			$current_cat = $c;
			break;
		}
	}
	$current_cat    = array_merge( $current_cat, $draft );
	$item_counts    = array_count_values( array_map( 'strval', array_column( $data['items'], 'category_id' ) ) );
	$preview_accent = ! empty( $current_cat['accent_color'] ) ? (string) $current_cat['accent_color'] : (string) $settings['accent_color'];
	$preview_bg     = ! empty( $current_cat['bg_color'] ) ? (string) $current_cat['bg_color'] : (string) $settings['category_bg_color'];
	?>
	<div class="kinefi-sss-grid">
		<div class="kinefi-sss-card">
			<h2><?php echo '' !== $current_cat['id'] ? esc_html__( 'Bölümü Düzenle', 'kinefi-sss' ) : esc_html__( 'Yeni Bölüm Ekle', 'kinefi-sss' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="kinefi-sss-category-form">
				<?php wp_nonce_field( 'kinefi_sss_admin_save_category' ); ?>
				<input type="hidden" name="action" value="kinefi_sss_save_category" />
				<input type="hidden" name="cat_id" value="<?php echo esc_attr( (string) $current_cat['id'] ); ?>" />

				<p>
					<label for="kinefi-cat-title"><strong><?php esc_html_e( 'Bölüm Başlığı', 'kinefi-sss' ); ?></strong></label><br />
					<input type="text" id="kinefi-cat-title" name="title" class="widefat" required value="<?php echo esc_attr( (string) $current_cat['title'] ); ?>" placeholder="<?php esc_attr_e( 'Örn: KONSERLER VE TURNE SÜRECİ', 'kinefi-sss' ); ?>" />
				</p>

				<p>
					<label for="kinefi-cat-desc"><strong><?php esc_html_e( 'Bölüm Açıklaması (İsteğe Bağlı)', 'kinefi-sss' ); ?></strong></label><br />
					<textarea id="kinefi-cat-desc" name="description" rows="2" class="widefat" placeholder="<?php esc_attr_e( 'Bölüm başlığının altında görünecek kısa açıklama...', 'kinefi-sss' ); ?>"><?php echo esc_textarea( (string) $current_cat['description'] ); ?></textarea>
				</p>

				<div class="kinefi-sss-inline-fields">
					<p>
						<label for="kinefi-cat-accent"><strong><?php esc_html_e( 'Bölüm Vurgu Rengi', 'kinefi-sss' ); ?></strong></label><br />
						<input type="text" id="kinefi-cat-accent" name="accent_color" class="kinefi-color-field" value="<?php echo esc_attr( (string) $current_cat['accent_color'] ); ?>" data-default-color="<?php echo esc_attr( (string) $settings['accent_color'] ); ?>" />
					</p>
					<p>
						<label for="kinefi-cat-bg"><strong><?php esc_html_e( 'Bölüm Başlık Arka Planı', 'kinefi-sss' ); ?></strong></label><br />
						<input type="text" id="kinefi-cat-bg" name="bg_color" class="kinefi-color-field" value="<?php echo esc_attr( (string) $current_cat['bg_color'] ); ?>" data-default-color="<?php echo esc_attr( (string) $settings['category_bg_color'] ); ?>" />
					</p>
				</div>
				<p class="description" style="margin-top:-8px;">
					<?php esc_html_e( 'Boş bırakılırsa Genel Ayarlar sekmesindeki varsayılan renkler kullanılır. Her bölüm için farklı renk seçebilirsiniz.', 'kinefi-sss' ); ?>
				</p>

				<p>
					<label for="kinefi-cat-image"><strong><?php esc_html_e( 'Bölüm Ayrım Görseli / İkonu', 'kinefi-sss' ); ?></strong></label><br />
					<input type="url" id="kinefi-cat-image" name="image_url" class="regular-text" value="<?php echo esc_attr( (string) $current_cat['image_url'] ); ?>" placeholder="https://..." />
					<button type="button" class="button" id="kinefi-sss-pick-image"><?php esc_html_e( 'Ortam Kütüphanesinden Seç', 'kinefi-sss' ); ?></button>
					<button type="button" class="button" id="kinefi-sss-clear-image" <?php echo empty( $current_cat['image_url'] ) ? 'style="display:none;"' : ''; ?>><?php esc_html_e( 'Görseli Kaldır', 'kinefi-sss' ); ?></button>
				</p>

				<p>
					<label for="kinefi-cat-order"><strong><?php esc_html_e( 'Sıra No', 'kinefi-sss' ); ?></strong></label><br />
					<input type="number" id="kinefi-cat-order" name="order" class="small-text" value="<?php echo esc_attr( (string) $current_cat['order'] ); ?>" />
				</p>

				<!-- Canlı Bölüm Başlığı Önizlemesi -->
				<div class="kinefi-sss-preview-box">
					<span class="kinefi-sss-preview-label"><?php esc_html_e( 'Canlı Bölüm Başlığı Önizlemesi', 'kinefi-sss' ); ?></span>
					<div
						id="kinefi-sss-live-cat-preview"
						class="kinefi-sss-live-cat-header"
						style="--preview-accent: <?php echo esc_attr( $preview_accent ); ?>; --preview-bg: <?php echo esc_attr( $preview_bg ); ?>;"
					>
						<div id="kinefi-sss-preview-media" class="kinefi-sss-preview-media" <?php echo empty( $current_cat['image_url'] ) ? 'style="display:none;"' : ''; ?>>
							<img id="kinefi-sss-preview-img" src="<?php echo esc_url( (string) $current_cat['image_url'] ); ?>" alt="" />
						</div>
						<div>
							<h3 id="kinefi-sss-preview-title">
								<?php echo '' !== $current_cat['title'] ? esc_html( (string) $current_cat['title'] ) : esc_html__( 'ÖRNEK BÖLÜM BAŞLIĞI', 'kinefi-sss' ); ?>
							</h3>
							<p id="kinefi-sss-preview-desc" <?php echo empty( $current_cat['description'] ) ? 'style="display:none;"' : ''; ?>>
								<?php echo esc_html( (string) $current_cat['description'] ); ?>
							</p>
						</div>
					</div>
				</div>

				<p style="margin-top: 16px;">
					<button type="submit" class="button button-primary">
						<?php echo '' !== $current_cat['id'] ? esc_html__( 'Bölümü Güncelle', 'kinefi-sss' ) : esc_html__( 'Bölümü Ekle', 'kinefi-sss' ); ?>
					</button>
					<?php if ( '' !== $current_cat['id'] ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=categories' ) ); ?>" class="button"><?php esc_html_e( 'Vazgeç', 'kinefi-sss' ); ?></a>
					<?php endif; ?>
				</p>
			</form>
		</div>

		<div class="kinefi-sss-card">
			<h2><?php esc_html_e( 'Mevcut Bölümler', 'kinefi-sss' ); ?></h2>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th style="width: 50px;"><?php esc_html_e( 'Sıra', 'kinefi-sss' ); ?></th>
						<th style="width: 60px;"><?php esc_html_e( 'Görsel', 'kinefi-sss' ); ?></th>
						<th><?php esc_html_e( 'Başlık & Bölüm Slug', 'kinefi-sss' ); ?></th>
						<th style="width: 90px;"><?php esc_html_e( 'Renkler', 'kinefi-sss' ); ?></th>
						<th style="width: 130px;"><?php esc_html_e( 'İşlemler', 'kinefi-sss' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $data['categories'] as $cat ) : ?>
						<?php
						$a_col = ! empty( $cat['accent_color'] ) ? (string) $cat['accent_color'] : (string) $settings['accent_color'];
						$b_col = ! empty( $cat['bg_color'] ) ? (string) $cat['bg_color'] : (string) $settings['category_bg_color'];
						?>
						<tr>
							<td><?php echo esc_html( (string) $cat['order'] ); ?></td>
							<td>
								<?php if ( ! empty( $cat['image_url'] ) ) : ?>
									<img src="<?php echo esc_url( (string) $cat['image_url'] ); ?>" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:6px;" />
								<?php else : ?>
									<span class="description">—</span>
								<?php endif; ?>
							</td>
							<td>
								<strong><?php echo esc_html( (string) $cat['title'] ); ?></strong><br />
								<code><?php echo esc_html( (string) $cat['slug'] ); ?></code>
							</td>
							<td>
								<span class="kinefi-swatch" style="background:<?php echo esc_attr( $a_col ); ?>;" title="<?php esc_attr_e( 'Vurgu Rengi', 'kinefi-sss' ); ?>"></span>
								<span class="kinefi-swatch" style="background:<?php echo esc_attr( $b_col ); ?>;" title="<?php esc_attr_e( 'Arka Plan', 'kinefi-sss' ); ?>"></span>
							</td>
							<td>
								<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=categories&edit_cat=' . rawurlencode( (string) $cat['id'] ) ) ); ?>">
									<?php esc_html_e( 'Düzenle', 'kinefi-sss' ); ?>
								</a>
								<?php if ( count( $data['categories'] ) > 1 ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" data-confirm="<?php echo esc_attr( kinefi_sss_delete_category_message( $data['categories'], (string) $cat['id'], $item_counts[ (string) $cat['id'] ] ?? 0 ) ); ?>">
										<?php wp_nonce_field( 'kinefi_sss_admin_delete_category' ); ?>
										<input type="hidden" name="action" value="kinefi_sss_delete_category" />
										<input type="hidden" name="cat_id" value="<?php echo esc_attr( (string) $cat['id'] ); ?>" />
										<button type="submit" class="button button-small button-link-delete"><?php esc_html_e( 'Sil', 'kinefi-sss' ); ?></button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php
}
