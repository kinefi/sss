<?php
declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SSS akordeon HTML çıktısını üretir.
 *
 * @param array<string, mixed> $atts Blok öznitelikleri.
 */
function kinefi_sss_render_faq( array $atts = array() ): string {
	$atts = array_merge(
		array(
			'category'    => '',
			'show_search' => '',
			'expand_all'  => '',
		),
		$atts
	);

	$settings = kinefi_sss_get_settings();
	$data     = kinefi_sss_get_data();

	if ( empty( $data['items'] ) ) {
		return '';
	}

	if ( ! is_admin() ) {
		kinefi_sss_enqueue_frontend_assets();
	}

	$filter_category = sanitize_title( (string) $atts['category'] );
	$show_search     = '' !== $atts['show_search']
		? filter_var( $atts['show_search'], FILTER_VALIDATE_BOOLEAN )
		: (bool) $settings['enable_search'];
	$show_expand_all = '' !== $atts['expand_all']
		? filter_var( $atts['expand_all'], FILTER_VALIDATE_BOOLEAN )
		: (bool) $settings['enable_expand_all'];

	$single_open = ! empty( $settings['single_open_mode'] );
	$deep_link   = ! empty( $settings['enable_deep_link'] );

	$items_by_cat = array();
	foreach ( $data['items'] as $item ) {
		$cid                    = (string) ( $item['category_id'] ?? '' );
		$items_by_cat[ $cid ][] = $item;
	}

	$categories = $data['categories'];
	if ( '' !== $filter_category ) {
		$categories = array_values(
			array_filter(
				$categories,
				static fn( array $cat ): bool => ( (string) ( $cat['slug'] ?? '' ) ) === $filter_category
			)
		);
	}

	if ( empty( $categories ) ) {
		return '';
	}

	static $instance = 0;
	++$instance;
	$wrapper_id = 'kinefi-sss-' . $instance;

	ob_start();
	?>
	<div
		id="<?php echo esc_attr( $wrapper_id ); ?>"
		class="kinefi-sss-wrapper"
		data-single-open="<?php echo $single_open ? '1' : '0'; ?>"
		data-deep-link="<?php echo $deep_link ? '1' : '0'; ?>"
	>
		<?php if ( $show_search || $show_expand_all ) : ?>
			<div class="kinefi-sss-toolbar">
				<?php if ( $show_search ) : ?>
					<div class="kinefi-sss-search-box">
						<label class="screen-reader-text" for="<?php echo esc_attr( $wrapper_id . '-search' ); ?>">
							<?php esc_html_e( 'Sorularda ara', 'kinefi-sss' ); ?>
						</label>
						<input
							type="search"
							id="<?php echo esc_attr( $wrapper_id . '-search' ); ?>"
							class="kinefi-sss-search-input"
							placeholder="<?php echo esc_attr( (string) $settings['search_placeholder'] ); ?>"
							autocomplete="off"
						/>
						<button type="button" class="kinefi-sss-search-clear" hidden aria-label="<?php esc_attr_e( 'Aramayı temizle', 'kinefi-sss' ); ?>">×</button>
						<span class="kinefi-sss-search-count" aria-live="polite"></span>
					</div>
				<?php endif; ?>

				<?php if ( $show_expand_all && ! $single_open ) : ?>
					<div class="kinefi-sss-bulk-actions">
						<button type="button" class="kinefi-sss-toggle-all" data-state="closed">
							<?php esc_html_e( 'Tümünü Aç', 'kinefi-sss' ); ?>
						</button>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="kinefi-sss-no-results" hidden role="status" aria-live="polite">
			<?php esc_html_e( 'Aramanızla eşleşen bir soru bulunamadı.', 'kinefi-sss' ); ?>
		</div>

		<?php foreach ( $categories as $cat ) : ?>
			<?php
			$cat_id    = (string) $cat['id'];
			$cat_items = $items_by_cat[ $cat_id ] ?? array();
			if ( empty( $cat_items ) ) {
				continue;
			}

			$cat_styles = array();
			if ( ! empty( $cat['accent_color'] ) ) {
				$cat_styles[] = '--kinefi-sss-accent:' . esc_attr( (string) $cat['accent_color'] );
			}
			if ( ! empty( $cat['bg_color'] ) ) {
				$cat_styles[] = '--kinefi-sss-cat-bg:' . esc_attr( (string) $cat['bg_color'] );
			}
			$cat_style_attr = ! empty( $cat_styles ) ? implode( ';', $cat_styles ) . ';' : '';
			$cat_image      = ! empty( $cat['image_url'] ) ? (string) $cat['image_url'] : '';
			?>
			<section
				class="kinefi-sss-category"
				id="<?php echo esc_attr( 'kategori-' . (string) $cat['slug'] ); ?>"
				<?php if ( '' !== $cat_style_attr ) : ?>
					style="<?php echo esc_attr( $cat_style_attr ); ?>"
				<?php endif; ?>
			>
				<?php if ( '' === $filter_category ) : ?>
					<header class="kinefi-sss-category-header<?php echo '' !== $cat_image ? ' has-image' : ''; ?>">
						<?php if ( '' !== $cat_image ) : ?>
							<div class="kinefi-sss-category-media">
								<img src="<?php echo esc_url( $cat_image ); ?>" alt="<?php echo esc_attr( (string) $cat['title'] ); ?>" loading="lazy" />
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
					<?php foreach ( $cat_items as $item ) : ?>
						<?php
						$item_slug  = (string) $item['slug'];
						$panel_id   = $wrapper_id . '-panel-' . $item_slug;
						$header_id  = $wrapper_id . '-btn-' . $item_slug;
						$is_open    = ! empty( $item['is_open'] );
						$plain_text = mb_strtolower(
							(string) $item['question'] . ' ' . wp_strip_all_tags( (string) $item['answer'] ),
							'UTF-8'
						);
						?>
						<article
							id="<?php echo esc_attr( $item_slug ); ?>"
							class="kinefi-sss-item<?php echo $is_open ? ' is-open' : ''; ?>"
							data-search="<?php echo esc_attr( $plain_text ); ?>"
						>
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
					<?php endforeach; ?>
				</div>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
