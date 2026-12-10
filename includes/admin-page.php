<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'kinefi_sss_register_admin_menu' );
add_action( 'admin_enqueue_scripts', 'kinefi_sss_enqueue_admin_assets' );
add_action( 'admin_init', 'kinefi_sss_handle_admin_actions' );

function kinefi_sss_register_admin_menu(): void {
	add_menu_page(
		__( 'Merak Edilenler (SSS)', 'kinefi-sss' ),
		__( 'Merak Edilenler', 'kinefi-sss' ),
		'manage_options',
		'kinefi-sss',
		'kinefi_sss_render_admin_page',
		'dashicons-editor-help',
		26
	);
}

function kinefi_sss_enqueue_admin_assets( string $hook ): void {
	if ( 'toplevel_page_kinefi-sss' !== $hook ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_style(
		'kinefi-sss-admin',
		KINEFI_SSS_URL . 'assets/css/admin.css',
		array( 'wp-color-picker' ),
		KINEFI_SSS_VERSION
	);
	wp_enqueue_script(
		'kinefi-sss-admin',
		KINEFI_SSS_URL . 'assets/js/admin.js',
		array( 'jquery', 'wp-color-picker' ),
		KINEFI_SSS_VERSION,
		true
	);
}

/**
 * Yönetim paneli form gönderimlerini (ekleme, düzenleme, silme, sıralama, ayarlar, JSON) işler.
 */
function kinefi_sss_handle_admin_actions(): void {
	if ( ! isset( $_POST['kinefi_sss_action'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Bu işlem için yetkiniz bulunmuyor.', 'kinefi-sss' ) );
	}

	$action = sanitize_key( wp_unslash( (string) $_POST['kinefi_sss_action'] ) );
	check_admin_referer( 'kinefi_sss_admin_' . $action );

	$data         = kinefi_sss_get_data();
	$redirect_tab = 'items';
	$notice       = 'saved';

	switch ( $action ) {
		case 'save_item':
			$item_id     = sanitize_key( wp_unslash( (string) ( $_POST['item_id'] ?? '' ) ) );
			$category_id = sanitize_key( wp_unslash( (string) ( $_POST['category_id'] ?? '' ) ) );
			$question    = sanitize_text_field( wp_unslash( (string) ( $_POST['question'] ?? '' ) ) );
			$answer      = wp_kses_post( wp_unslash( (string) ( $_POST['answer'] ?? '' ) ) );
			$order       = (int) ( $_POST['order'] ?? 10 );
			$is_open     = ! empty( $_POST['is_open'] );

			if ( '' !== $question && '' !== trim( wp_strip_all_tags( $answer ) ) ) {
				$updated = false;
				foreach ( $data['items'] as &$existing ) {
					if ( (string) $existing['id'] === $item_id ) {
						$existing['category_id'] = $category_id;
						$existing['question']    = $question;
						$existing['answer']      = $answer;
						$existing['order']       = $order;
						$existing['is_open']     = $is_open;
						$updated                 = true;
						break;
					}
				}
				unset( $existing );

				if ( ! $updated ) {
					$data['items'][] = array(
						'id'          => 'faq_' . substr( md5( $question . microtime( true ) ), 0, 8 ),
						'category_id' => $category_id,
						'slug'        => kinefi_sss_slugify( $question ),
						'question'    => $question,
						'answer'      => $answer,
						'order'       => $order,
						'is_open'     => $is_open,
					);
				}

				kinefi_sss_save_data( $data );
			}
			$redirect_tab = 'items';
			break;

		case 'delete_item':
			$item_id       = sanitize_key( wp_unslash( (string) ( $_POST['item_id'] ?? '' ) ) );
			$data['items'] = array_values(
				array_filter(
					$data['items'],
					static fn( array $item ): bool => (string) $item['id'] !== $item_id
				)
			);
			kinefi_sss_save_data( $data );
			$redirect_tab = 'items';
			$notice       = 'deleted';
			break;

		case 'save_category':
			$cat_id       = sanitize_key( wp_unslash( (string) ( $_POST['cat_id'] ?? '' ) ) );
			$title        = sanitize_text_field( wp_unslash( (string) ( $_POST['title'] ?? '' ) ) );
			$description  = sanitize_textarea_field( wp_unslash( (string) ( $_POST['description'] ?? '' ) ) );
			$accent_color = sanitize_hex_color( wp_unslash( (string) ( $_POST['accent_color'] ?? '' ) ) );
			$bg_color     = sanitize_hex_color( wp_unslash( (string) ( $_POST['bg_color'] ?? '' ) ) );
			$image_url    = esc_url_raw( trim( wp_unslash( (string) ( $_POST['image_url'] ?? '' ) ) ) );
			$order        = (int) ( $_POST['order'] ?? 10 );

			if ( '' !== $title ) {
				$updated = false;
				foreach ( $data['categories'] as &$existing_cat ) {
					if ( (string) $existing_cat['id'] === $cat_id ) {
						$existing_cat['title']        = $title;
						$existing_cat['description']  = $description;
						$existing_cat['accent_color'] = $accent_color ? $accent_color : '';
						$existing_cat['bg_color']     = $bg_color ? $bg_color : '';
						$existing_cat['image_url']    = $image_url;
						$existing_cat['order']        = $order;
						$updated                      = true;
						break;
					}
				}
				unset( $existing_cat );

				if ( ! $updated ) {
					$data['categories'][] = array(
						'id'           => 'cat_' . substr( md5( $title . microtime( true ) ), 0, 8 ),
						'slug'         => kinefi_sss_slugify( $title ),
						'title'        => $title,
						'description'  => $description,
						'accent_color' => $accent_color ? $accent_color : '',
						'bg_color'     => $bg_color ? $bg_color : '',
						'image_url'    => $image_url,
						'order'        => $order,
					);
				}

				kinefi_sss_save_data( $data );
			}
			$redirect_tab = 'categories';
			break;

		case 'delete_category':
			$cat_id             = sanitize_key( wp_unslash( (string) ( $_POST['cat_id'] ?? '' ) ) );
			$data['categories'] = array_values(
				array_filter(
					$data['categories'],
					static fn( array $cat ): bool => (string) $cat['id'] !== $cat_id
				)
			);
			kinefi_sss_save_data( $data );
			$redirect_tab = 'categories';
			$notice       = 'deleted';
			break;

		case 'save_settings':
			$raw_settings = isset( $_POST['settings'] ) && is_array( $_POST['settings'] )
				? wp_unslash( $_POST['settings'] )
				: array();
			$clean        = kinefi_sss_sanitize_settings( $raw_settings );
			update_option( KINEFI_SSS_OPT_SETTINGS, $clean, false );
			$redirect_tab = 'settings';
			break;

		case 'import_json':
			$raw_json = wp_unslash( (string) ( $_POST['json_payload'] ?? '' ) );
			$decoded  = json_decode( $raw_json, true );
			if ( is_array( $decoded ) && ( isset( $decoded['categories'] ) || isset( $decoded['items'] ) ) ) {
				kinefi_sss_save_data( $decoded );
				$notice = 'imported';
			} else {
				$notice = 'import_error';
			}
			$redirect_tab = 'import_export';
			break;
	}

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'   => 'kinefi-sss',
				'tab'    => $redirect_tab,
				'notice' => $notice,
			),
			admin_url( 'admin.php' )
		)
	);
	exit;
}

/**
 * Yönetim paneli arayüzünü çizer.
 */
function kinefi_sss_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'items'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$edit_item  = isset( $_GET['edit_item'] ) ? sanitize_key( wp_unslash( (string) $_GET['edit_item'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$edit_cat   = isset( $_GET['edit_cat'] ) ? sanitize_key( wp_unslash( (string) $_GET['edit_cat'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$notice     = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	$data     = kinefi_sss_get_data();
	$settings = kinefi_sss_get_settings();

	$cat_map = array();
	foreach ( $data['categories'] as $cat ) {
		$cat_map[ (string) $cat['id'] ] = $cat;
	}
	?>
	<div class="wrap kinefi-sss-admin">
		<h1><?php esc_html_e( 'Merak Edilenler & Sıkça Sorulan Sorular', 'kinefi-sss' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Sayfanıza eklemek için blok düzenleyicide "SSS & Merak Edilenler" Gutenberg bloğunu ekleyebilirsiniz. Sağ kenar çubuğundan tek bir bölüm seçebilir veya arama/açma ayarlarını özelleştirebilirsiniz.', 'kinefi-sss' ); ?>
		</p>

		<?php if ( '' !== $notice ) : ?>
			<div class="notice <?php echo 'import_error' === $notice ? 'notice-error' : 'notice-success'; ?> is-dismissible">
				<p>
					<?php
					switch ( $notice ) {
						case 'deleted':
							esc_html_e( 'Kayıt silindi.', 'kinefi-sss' );
							break;
						case 'imported':
							esc_html_e( 'Veriler başarıyla içe aktarıldı.', 'kinefi-sss' );
							break;
						case 'import_error':
							esc_html_e( 'Geçersiz JSON biçimi. Lütfen yapıyı kontrol edin.', 'kinefi-sss' );
							break;
						default:
							esc_html_e( 'Değişiklikler kaydedildi.', 'kinefi-sss' );
							break;
					}
					?>
				</p>
			</div>
		<?php endif; ?>

		<nav class="nav-tab-wrapper">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=items' ) ); ?>" class="nav-tab <?php echo 'items' === $active_tab ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'Sorular & Cevaplar', 'kinefi-sss' ); ?> (<?php echo count( $data['items'] ); ?>)
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=categories' ) ); ?>" class="nav-tab <?php echo 'categories' === $active_tab ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'Bölümler (Renk & Görsel)', 'kinefi-sss' ); ?> (<?php echo count( $data['categories'] ); ?>)
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=settings' ) ); ?>" class="nav-tab <?php echo 'settings' === $active_tab ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'Görünüm & Arama Ayarları', 'kinefi-sss' ); ?>
			</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=import_export' ) ); ?>" class="nav-tab <?php echo 'import_export' === $active_tab ? 'nav-tab-active' : ''; ?>">
				<?php esc_html_e( 'İçe / Dışa Aktar (JSON)', 'kinefi-sss' ); ?>
			</a>
		</nav>

		<?php if ( 'items' === $active_tab ) : ?>
			<?php
			$current_item = array(
				'id'          => '',
				'category_id' => $data['categories'][0]['id'] ?? '',
				'question'    => '',
				'answer'      => '',
				'order'       => ( count( $data['items'] ) + 1 ) * 10,
				'is_open'     => false,
			);
			if ( '' !== $edit_item ) {
				foreach ( $data['items'] as $it ) {
					if ( (string) $it['id'] === $edit_item ) {
						$current_item = $it;
						break;
					}
				}
			}
			?>
			<div class="kinefi-sss-grid">
				<div class="kinefi-sss-card">
					<h2><?php echo '' !== $current_item['id'] ? esc_html__( 'Soruyu Düzenle', 'kinefi-sss' ) : esc_html__( 'Yeni Soru-Cevap Ekle', 'kinefi-sss' ); ?></h2>
					<form method="post">
						<?php wp_nonce_field( 'kinefi_sss_admin_save_item' ); ?>
						<input type="hidden" name="kinefi_sss_action" value="save_item" />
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
							<input type="text" id="kinefi-sss-q" name="question" class="widefat" required value="<?php echo esc_attr( (string) $current_item['question'] ); ?>" placeholder="Örn: Konser biletlerini nereden alabiliriz?" />
						</p>

						<div>
							<label><strong><?php esc_html_e( 'Cevap', 'kinefi-sss' ); ?></strong></label>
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
											<form method="post" style="display:inline;" onsubmit="return confirm('Bu soruyu silmek istediğinize emin misiniz?');">
												<?php wp_nonce_field( 'kinefi_sss_admin_delete_item' ); ?>
												<input type="hidden" name="kinefi_sss_action" value="delete_item" />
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

		<?php elseif ( 'categories' === $active_tab ) : ?>
			<?php
			$current_cat = array(
				'id'           => '',
				'title'        => '',
				'description'  => '',
				'accent_color' => '',
				'bg_color'     => '',
				'image_url'    => '',
				'order'        => ( count( $data['categories'] ) + 1 ) * 10,
			);
			if ( '' !== $edit_cat ) {
				foreach ( $data['categories'] as $c ) {
					if ( (string) $c['id'] === $edit_cat ) {
						$current_cat = $c;
						break;
					}
				}
			}
			$preview_accent = ! empty( $current_cat['accent_color'] ) ? (string) $current_cat['accent_color'] : (string) $settings['accent_color'];
			$preview_bg     = ! empty( $current_cat['bg_color'] ) ? (string) $current_cat['bg_color'] : (string) $settings['category_bg_color'];
			?>
			<div class="kinefi-sss-grid">
				<div class="kinefi-sss-card">
					<h2><?php echo '' !== $current_cat['id'] ? esc_html__( 'Bölümü Düzenle', 'kinefi-sss' ) : esc_html__( 'Yeni Bölüm Ekle', 'kinefi-sss' ); ?></h2>
					<form method="post" id="kinefi-sss-category-form">
						<?php wp_nonce_field( 'kinefi_sss_admin_save_category' ); ?>
						<input type="hidden" name="kinefi_sss_action" value="save_category" />
						<input type="hidden" name="cat_id" value="<?php echo esc_attr( (string) $current_cat['id'] ); ?>" />

						<p>
							<label for="kinefi-cat-title"><strong><?php esc_html_e( 'Bölüm Başlığı', 'kinefi-sss' ); ?></strong></label><br />
							<input type="text" id="kinefi-cat-title" name="title" class="widefat" required value="<?php echo esc_attr( (string) $current_cat['title'] ); ?>" placeholder="Örn: KONSERLER VE TURNE SÜRECİ" />
						</p>

						<p>
							<label for="kinefi-cat-desc"><strong><?php esc_html_e( 'Bölüm Açıklaması (İsteğe Bağlı)', 'kinefi-sss' ); ?></strong></label><br />
							<textarea id="kinefi-cat-desc" name="description" rows="2" class="widefat" placeholder="Bölüm başlığının altında görünecek kısa açıklama..."><?php echo esc_textarea( (string) $current_cat['description'] ); ?></textarea>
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
										<span class="kinefi-swatch" style="background:<?php echo esc_attr( $a_col ); ?>;" title="Vurgu Rengi"></span>
										<span class="kinefi-swatch" style="background:<?php echo esc_attr( $b_col ); ?>;" title="Arka Plan"></span>
									</td>
									<td>
										<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=kinefi-sss&tab=categories&edit_cat=' . rawurlencode( (string) $cat['id'] ) ) ); ?>">
											<?php esc_html_e( 'Düzenle', 'kinefi-sss' ); ?>
										</a>
										<?php if ( count( $data['categories'] ) > 1 ) : ?>
											<form method="post" style="display:inline;" onsubmit="return confirm('Bu bölümü silmek istediğinize emin misiniz?');">
												<?php wp_nonce_field( 'kinefi_sss_admin_delete_category' ); ?>
												<input type="hidden" name="kinefi_sss_action" value="delete_category" />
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

		<?php elseif ( 'settings' === $active_tab ) : ?>
			<div class="kinefi-sss-card" style="max-width: 760px;">
				<h2><?php esc_html_e( 'Genel Görünüm ve Davranış Ayarları', 'kinefi-sss' ); ?></h2>
				<form method="post">
					<?php wp_nonce_field( 'kinefi_sss_admin_save_settings' ); ?>
					<input type="hidden" name="kinefi_sss_action" value="save_settings" />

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
							<th scope="row"><?php esc_html_e( 'Google FAQPage JSON-LD', 'kinefi-sss' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="settings[enable_schema]" value="1" <?php checked( ! empty( $settings['enable_schema'] ) ); ?> />
									<?php esc_html_e( 'Google zengin sonuçları için sayfaya otomatik FAQPage yapılandırılmış verisi ekle', 'kinefi-sss' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Varsayılan Vurgu Rengi', 'kinefi-sss' ); ?></th>
							<td>
								<input type="text" name="settings[accent_color]" class="kinefi-color-field" value="<?php echo esc_attr( (string) $settings['accent_color'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Varsayılan Bölüm Başlığı Arka Planı', 'kinefi-sss' ); ?></th>
							<td>
								<input type="text" name="settings[category_bg_color]" class="kinefi-color-field" value="<?php echo esc_attr( (string) $settings['category_bg_color'] ); ?>" />
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Çerçeve Rengi', 'kinefi-sss' ); ?></th>
							<td>
								<input type="text" name="settings[border_color]" class="kinefi-color-field" value="<?php echo esc_attr( (string) $settings['border_color'] ); ?>" />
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
			</div>

		<?php elseif ( 'import_export' === $active_tab ) : ?>
			<div class="kinefi-sss-grid">
				<div class="kinefi-sss-card">
					<h2><?php esc_html_e( 'Dışa Aktar (Yedek Al)', 'kinefi-sss' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Tüm bölümlerinizi, renklerinizi, görsel adreslerinizi ve soru-cevaplarınızı JSON olarak kopyalayıp yedekleyebilirsiniz.', 'kinefi-sss' ); ?></p>
					<textarea rows="14" class="widefat code" readonly><?php echo esc_textarea( (string) wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?></textarea>
				</div>

				<div class="kinefi-sss-card">
					<h2><?php esc_html_e( 'İçe Aktar (JSON Yükle)', 'kinefi-sss' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Hazırladığınız veya yedeklediğiniz JSON verisini yapıştırarak toplu olarak içeri aktarabilirsiniz. Mevcut verilerin üzerine yazılır.', 'kinefi-sss' ); ?></p>
					<form method="post" onsubmit="return confirm('Mevcut tüm bölümler ve sorular bu JSON verisiyle değiştirilecek. Devam edilsin mi?');">
						<?php wp_nonce_field( 'kinefi_sss_admin_import_json' ); ?>
						<input type="hidden" name="kinefi_sss_action" value="import_json" />
						<textarea name="json_payload" rows="12" class="widefat code" required placeholder='{"categories":[...],"items":[...]}'></textarea>
						<p>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'JSON Verisini İçe Aktar', 'kinefi-sss' ); ?></button>
						</p>
					</form>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
