<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SSS akordeon HTML çıktısını üretir.
 *
 * @param array<string, mixed> $atts category (slug), show_search ve expand_all (bool|null; null = genel ayar).
 */
function kinefi_sss_render_faq( array $atts = array() ): string {
	$settings = kinefi_sss_get_settings();
	$category = sanitize_title( (string) ( $atts['category'] ?? '' ) );
	$sections = kinefi_sss_get_sections( $category );

	if ( empty( $sections ) ) {
		return '';
	}

	kinefi_sss_enqueue_frontend_assets();
	kinefi_sss_collect_schema_items( array_merge( ...array_column( $sections, 'items' ) ) );

	$single_open = ! empty( $settings['single_open_mode'] );
	$show_search = (bool) ( $atts['show_search'] ?? $settings['enable_search'] );
	// "Tümünü Aç", tek açık soru moduyla çelişir.
	$show_toggle = (bool) ( $atts['expand_all'] ?? $settings['enable_expand_all'] ) && ! $single_open;

	static $instance = 0;
	++$instance;
	$wrapper_id = 'kinefi-sss-' . $instance;

	ob_start();
	?>
	<div
		id="<?php echo esc_attr( $wrapper_id ); ?>"
		class="kinefi-sss-wrapper"
		data-single-open="<?php echo $single_open ? '1' : '0'; ?>"
		data-deep-link="<?php echo ! empty( $settings['enable_deep_link'] ) ? '1' : '0'; ?>"
	>
		<?php
		if ( $show_search || $show_toggle ) {
			kinefi_sss_render_toolbar( $wrapper_id, $show_search, $show_toggle, (string) $settings['search_placeholder'] );
		}
		?>
		<div class="kinefi-sss-no-results" hidden role="status">
			<?php esc_html_e( 'Aramanızla eşleşen bir soru bulunamadı.', 'kinefi-sss' ); ?>
		</div>
		<?php
		foreach ( $sections as $section ) {
			kinefi_sss_render_section( $wrapper_id, $section['category'], $section['items'], '' === $category );
		}
		kinefi_sss_render_contact( $settings );
		?>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Gösterilecek bölümleri sorularıyla birlikte döndürür; boş bölümler atlanır.
 *
 * @param string $slug Yalnızca bu bölüm; boşsa tümü.
 * @return array<int, array{category: array<string, mixed>, items: array<int, array<string, mixed>>}>
 */
function kinefi_sss_get_sections( string $slug = '' ): array {
	$data     = kinefi_sss_get_data();
	$by_cat   = array();
	$sections = array();

	foreach ( $data['items'] as $item ) {
		$by_cat[ (string) ( $item['category_id'] ?? '' ) ][] = $item;
	}

	foreach ( $data['categories'] as $cat ) {
		$items = $by_cat[ (string) ( $cat['id'] ?? '' ) ] ?? array();
		if ( empty( $items ) || ( '' !== $slug && (string) ( $cat['slug'] ?? '' ) !== $slug ) ) {
			continue;
		}
		$sections[] = array(
			'category' => $cat,
			'items'    => $items,
		);
	}

	return $sections;
}

function kinefi_sss_render_toolbar( string $wrapper_id, bool $show_search, bool $show_toggle, string $placeholder ): void {
	$search_id = $wrapper_id . '-search';

	// Kayıtlı varsayılan metin, site diline göre çevrilir.
	if ( kinefi_sss_default_settings()['search_placeholder'] === $placeholder ) {
		$placeholder = __( 'Merak ettiklerinizi arayın...', 'kinefi-sss' );
	}
	?>
	<div class="kinefi-sss-toolbar">
		<?php if ( $show_search ) : ?>
			<div class="kinefi-sss-search-box">
				<label class="screen-reader-text" for="<?php echo esc_attr( $search_id ); ?>">
					<?php esc_html_e( 'Sorularda ara', 'kinefi-sss' ); ?>
				</label>
				<div class="kinefi-sss-search-field">
					<input
						type="search"
						id="<?php echo esc_attr( $search_id ); ?>"
						class="kinefi-sss-search-input"
						placeholder="<?php echo esc_attr( $placeholder ); ?>"
						autocomplete="off"
					/>
					<button type="button" class="kinefi-sss-search-clear" hidden aria-label="<?php esc_attr_e( 'Aramayı temizle', 'kinefi-sss' ); ?>">×</button>
				</div>
				<span class="kinefi-sss-search-count" aria-live="polite"></span>
			</div>
		<?php endif; ?>

		<?php if ( $show_toggle ) : ?>
			<div class="kinefi-sss-bulk-actions">
				<button type="button" class="kinefi-sss-toggle-all" data-state="closed">
					<?php esc_html_e( 'Tümünü Aç', 'kinefi-sss' ); ?>
				</button>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Listenin altındaki "Başka sorunuz mu var?" kutusu. Bağlantı adresi boşsa çizilmez.
 *
 * @param array<string, mixed> $settings Eklenti ayarları.
 */
function kinefi_sss_render_contact( array $settings ): void {
	$url = (string) $settings['contact_url'];
	if ( '' === $url ) {
		return;
	}

	$defaults = kinefi_sss_default_settings();
	// Kayıtlı varsayılan metinler, site diline göre çevrilir.
	$title  = $defaults['contact_title'] === $settings['contact_title'] ? __( 'Başka sorunuz mu var?', 'kinefi-sss' ) : (string) $settings['contact_title'];
	$button = $defaults['contact_button'] === $settings['contact_button'] ? __( 'Bize Ulaşın', 'kinefi-sss' ) : (string) $settings['contact_button'];
	?>
	<aside class="kinefi-sss-contact">
		<p class="kinefi-sss-contact-title"><?php echo esc_html( $title ); ?></p>
		<a class="kinefi-sss-contact-link" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $button ); ?></a>
	</aside>
	<?php
}

/**
 * @param array<string, mixed>             $cat   Bölüm.
 * @param array<int, array<string, mixed>> $items Bölümün soruları.
 */
function kinefi_sss_render_section( string $wrapper_id, array $cat, array $items, bool $show_header ): void {
	$style = '';
	if ( ! empty( $cat['accent_color'] ) ) {
		$style .= '--kinefi-sss-accent:' . $cat['accent_color'] . ';';
	}
	if ( ! empty( $cat['bg_color'] ) ) {
		$style .= '--kinefi-sss-cat-bg:' . $cat['bg_color'] . ';';
	}
	$image = (string) ( $cat['image_url'] ?? '' );
	?>
	<section
		class="kinefi-sss-category"
		id="<?php echo esc_attr( 'kategori-' . (string) $cat['slug'] ); ?>"
		<?php if ( '' !== $style ) : ?>
			style="<?php echo esc_attr( $style ); ?>"
		<?php endif; ?>
	>
		<?php if ( $show_header ) : ?>
			<header class="kinefi-sss-category-header<?php echo '' !== $image ? ' has-image' : ''; ?>">
				<?php if ( '' !== $image ) : ?>
					<div class="kinefi-sss-category-media">
						<?php // Süs görseli: başlık hemen yanında yazdığı için alt boş bırakılır. ?>
						<img src="<?php echo esc_url( $image ); ?>" alt="" loading="lazy" />
					</div>
				<?php endif; ?>
				<div class="kinefi-sss-category-heading-text">
					<h2 class="kinefi-sss-category-title"><?php echo esc_html( (string) $cat['title'] ); ?></h2>
					<?php if ( ! empty( $cat['description'] ) ) : ?>
						<p class="kinefi-sss-category-desc"><?php echo esc_html( (string) $cat['description'] ); ?></p>
					<?php endif; ?>
				</div>
			</header>
		<?php endif; ?>

		<div class="kinefi-sss-list">
			<?php
			foreach ( $items as $item ) {
				kinefi_sss_render_item( $wrapper_id, $item );
			}
			?>
		</div>
	</section>
	<?php
}

/**
 * @param array<string, mixed> $item Soru.
 */
function kinefi_sss_render_item( string $wrapper_id, array $item ): void {
	$slug      = (string) $item['slug'];
	$panel_id  = $wrapper_id . '-panel-' . $slug;
	$header_id = $wrapper_id . '-btn-' . $slug;
	$is_open   = ! empty( $item['is_open'] );
	?>
	<article id="<?php echo esc_attr( $slug ); ?>" class="kinefi-sss-item<?php echo $is_open ? ' is-open' : ''; ?>">
		<h3 class="kinefi-sss-question-heading">
			<button
				type="button"
				id="<?php echo esc_attr( $header_id ); ?>"
				class="kinefi-sss-trigger"
				aria-expanded="<?php echo $is_open ? 'true' : 'false'; ?>"
				aria-controls="<?php echo esc_attr( $panel_id ); ?>"
			>
				<span class="kinefi-sss-question-text"><?php echo esc_html( (string) $item['question'] ); ?></span>
				<span class="kinefi-sss-icon" aria-hidden="true">+</span>
			</button>
		</h3>
		<div
			id="<?php echo esc_attr( $panel_id ); ?>"
			class="kinefi-sss-panel"
			role="region"
			aria-labelledby="<?php echo esc_attr( $header_id ); ?>"
			<?php echo $is_open ? '' : 'hidden'; ?>
		>
			<div class="kinefi-sss-answer">
				<?php echo wp_kses_post( wpautop( (string) $item['answer'] ) ); ?>
			</div>
		</div>
	</article>
	<?php
}
