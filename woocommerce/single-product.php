<?php if (!defined('ABSPATH')) exit;
/**
 * 单产品页（奢华风格）— 参考 ai_aether_ai_light_luxe_4
 * 保留 WooCommerce 定价变体与购物车表单。
 */
get_header();

$suffix = hireai_lang_suffix();
$contact_page = get_page_by_path('contact');
$contact_url = hireai_localized_url($contact_page instanceof WP_Post ? get_permalink($contact_page) : home_url('/contact/'));

// 主题 header 已打开 <main>；替换 WooCommerce 默认 wrapper，保留 hook 供兼容层注入。
$open_hireai_wc_scope = function () {
	echo '<div class="hireai-wc-scope">';
};
$close_hireai_wc_scope = function () {
	echo '</div>';
};
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
add_action('woocommerce_before_main_content', $open_hireai_wc_scope, 10);
add_action('woocommerce_after_main_content', $close_hireai_wc_scope, 10);
do_action('woocommerce_before_main_content');

while (have_posts()) :
	the_post();

	global $product;
	if (!$product instanceof WC_Product && function_exists('wc_setup_product_data')) {
		wc_setup_product_data(get_the_ID());
		global $product;
	}

	if (!$product instanceof WC_Product && function_exists('wc_get_product')) {
		$product = wc_get_product(get_the_ID());
	}

	if (!$product instanceof WC_Product) {
		continue;
	}

	$cat_list = $product ? wc_get_product_category_list($product->get_id(), ' · ') : '';
	$feature_1_title = hireai_field('product_feature_1_title', $suffix === '_en' ? 'Mitigating Brand Exposure' : '降低品牌曝光风险', get_the_ID());
	$feature_1_text  = hireai_field('product_feature_1_text', $suffix === '_en' ? 'Instantly formulate responses that protect brand equity.' : '即时形成保护品牌资产的高校准响应。', get_the_ID());
	$feature_2_title = hireai_field('product_feature_2_title', $suffix === '_en' ? 'Automating Neural Workflows' : '自动化神经工作流', get_the_ID());
	$feature_2_text  = hireai_field('product_feature_2_text', $suffix === '_en' ? 'Real-time sentiment analysis triggering automated draft protocols.' : '实时情绪分析并触发自动草拟协议。', get_the_ID());
	$retainer_label  = hireai_field('product_retainer_label', $suffix === '_en' ? 'Starting Retainer' : '起步档', get_the_ID());

	$is_en = $suffix === '_en';
	$home_label = $is_en ? 'Home' : '首页';
	$products_label = $is_en ? 'Products' : '产品';
	$home_url = hireai_language_home_url(hireai_current_lang());
	$shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
	if (!$shop_url) {
		$shop_url = home_url('/shop/');
	}
	if ($is_en) {
		$shop_url = add_query_arg('lang', 'en', $shop_url);
	}
	$product_url = get_permalink($product->get_id());
	$product_title = wp_strip_all_tags(get_the_title($product->get_id()));
	$product_price_text = '';
	if ($product instanceof WC_Product) {
		$product_price_text = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags(html_entity_decode((string) $product->get_price_html(), ENT_QUOTES, 'UTF-8'))));
	}

	$product_terms = get_the_terms($product->get_id(), 'product_cat');
	$primary_term = null;
	if (!is_wp_error($product_terms) && !empty($product_terms)) {
		foreach ($product_terms as $term) {
			if (in_array($term->slug, ['uncategorized', 'uncategorized-en'], true)) {
				continue;
			}
			$primary_term = $term;
			break;
		}
	}

	$breadcrumb_items = [
		['name' => $home_label, 'url' => $home_url],
		['name' => $products_label, 'url' => $shop_url],
	];
	if ($primary_term instanceof WP_Term) {
		$term_url = get_term_link($primary_term);
		if (!is_wp_error($term_url)) {
			$breadcrumb_items[] = [
				'name' => hireai_product_category_display_name($primary_term, $is_en ? 'en' : 'zh'),
				'url'  => $term_url,
			];
		}
	}
	$breadcrumb_items[] = ['name' => $product_title, 'url' => $product_url];

	do_action('woocommerce_before_single_product');
	?>

	<div class="container">
		<nav class="product-breadcrumb" aria-label="<?php echo esc_attr($is_en ? 'Breadcrumb' : '面包屑导航'); ?>">
			<ol>
				<?php foreach ($breadcrumb_items as $index => $item) : ?>
					<?php $is_last = $index === count($breadcrumb_items) - 1; ?>
					<li<?php echo $is_last ? ' aria-current="page"' : ''; ?>>
						<?php if ($is_last) : ?>
							<span><?php echo esc_html($item['name']); ?></span>
						<?php else : ?>
							<a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['name']); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<?php
		$breadcrumb_schema = [
			'@context' => 'https://schema.org',
			'@type' => 'BreadcrumbList',
			'itemListElement' => [],
		];
		foreach ($breadcrumb_items as $index => $item) {
			$entry = [
				'@type' => 'ListItem',
				'position' => $index + 1,
				'name' => $item['name'],
			];
			if (!empty($item['url'])) {
				$entry['item'] = $item['url'];
			}
			$breadcrumb_schema['itemListElement'][] = $entry;
		}
		?>
		<script type="application/ld+json"><?php echo wp_json_encode($breadcrumb_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
		<div class="product-single">
			<div class="product-single__gallery" data-reveal>
				<?php woocommerce_show_product_images(); ?>
			</div>

			<div class="product-single__summary" data-reveal>
				<?php if ($cat_list) : ?>
					<span class="chip product-single__cat"><?php echo wp_kses_post($cat_list); ?></span>
				<?php endif; ?>

				<h1 class="display-lg product-single__title"><?php the_title(); ?></h1>

				<div class="product-single__divider" aria-hidden="true"></div>

				<?php
				$render_retainer_with_price = function () use ($retainer_label, $suffix) {
					ob_start();
					woocommerce_template_single_price();
					$price_html = ob_get_clean();
					$has_price_range = (bool) preg_match('/<span aria-hidden="true">\s*(?:&ndash;|&#8211;|–|-)\s*<\/span>/u', $price_html)
						&& (bool) preg_match('/<span class="screen-reader-text">[^<]*(?:Price range|价格范围)/u', $price_html);
					if ($has_price_range) {
						$price_html = preg_replace('/<span class="screen-reader-text">[^<]*(?:Price range|价格范围).*?<\/span>\s*/su', '', $price_html, 1);
						$price_html = preg_replace('/(<span class="[^"]*woocommerce-Price-amount[^"]*"[^>]*?) aria-hidden="true"/u', '$1', $price_html);
						$range_separator = $suffix === '_en' ? 'to' : '至';
						$price_html = preg_replace(
							'/(<span aria-hidden="true">\s*(?:&ndash;|&#8211;|–|-)\s*<\/span>)/u',
							'$1<span class="screen-reader-text">' . esc_html($range_separator) . '</span>',
							$price_html,
							1
						);
					}
					echo '<div class="product-single__price-line"><span class="product-single__retainer">' . esc_html($retainer_label) . '</span>' . $price_html . '</div>';
				};
				$render_product_features = function () use ($suffix, $feature_1_title, $feature_1_text, $feature_2_title, $feature_2_text) {
					?>
					<div class="product-single__features">
						<h2 class="screen-reader-text"><?php echo esc_html($suffix === '_en' ? 'Key Features' : '核心特性'); ?></h2>
						<div class="product-feature">
							<span class="product-feature__icon" aria-hidden="true"></span>
							<div>
								<h3 class="product-feature__title"><?php echo esc_html($feature_1_title); ?></h3>
								<p class="product-feature__text"><?php echo esc_html($feature_1_text); ?></p>
							</div>
						</div>
						<div class="product-feature">
							<span class="product-feature__icon" aria-hidden="true"></span>
							<div>
								<h3 class="product-feature__title"><?php echo esc_html($feature_2_title); ?></h3>
								<p class="product-feature__text"><?php echo esc_html($feature_2_text); ?></p>
							</div>
						</div>
					</div>
					<?php
				};
				$render_product_actions = function () use ($is_en, $product_title, $product_price_text) {
					$consult_ready = function_exists('hireai_consult_ready') && hireai_consult_ready();
					$consult_label = function_exists('hireai_consult_copy')
						? hireai_consult_copy('cta_label', $is_en ? 'Talk to Us' : '立即咨询')
						: ($is_en ? 'Talk to Us' : '立即咨询');
					$buy_label = function_exists('hireai_consult_copy')
						? hireai_consult_copy('buy_label', $is_en ? 'Buy Now' : '立即购买')
						: ($is_en ? 'Buy Now' : '立即购买');
					?>
					<div class="product-single__actions">
						<?php if ($consult_ready) : ?>
							<a class="btn btn-primary btn-lg product-single__action product-single__consult"
							   href="#hireai-consult-modal"
							   data-consult-open
							   data-product-name="<?php echo esc_attr($product_title); ?>"
							   data-product-price="<?php echo esc_attr($product_price_text); ?>">
								<?php echo esc_html($consult_label); ?>
							</a>
						<?php endif; ?>
						<div class="product-single__action product-single__buy">
							<?php
							if (function_exists('woocommerce_template_single_add_to_cart')) {
								// 保留原生 WooCommerce 加购/购买表单与流程，仅替换按钮文案。
								$buy_text_filter = function () use ($buy_label) {
									return $buy_label;
								};
								add_filter('woocommerce_product_single_add_to_cart_text', $buy_text_filter, 99);
								woocommerce_template_single_add_to_cart();
								remove_filter('woocommerce_product_single_add_to_cart_text', $buy_text_filter, 99);
							}
							?>
						</div>
					</div>
					<?php
				};

				// WooCommerce 11.x 在 woocommerce_single_product_summary 上以优先级 5 注册标题、
				// 优先级 10 注册价格。必须用同一优先级移除，否则原生标题/价格会与模板输出重复。
				remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
				remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_price', 10);
				// v3.13.0: 原生加购表单改在 actions(55) 内输出，与「立即咨询」并列；流程本身不变。
				remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
				$meta_buffer_state = ['active' => false];
				$start_meta_sku_buffer = function () use ($product, &$meta_buffer_state) {
					if ($product instanceof WC_Product && '' === (string) $product->get_sku()) {
						$meta_buffer_state['active'] = true;
						ob_start();
					}
				};
				$end_meta_sku_buffer = function () use (&$meta_buffer_state) {
					if (empty($meta_buffer_state['active'])) {
						return;
					}
					$meta_html = ob_get_clean();
					$meta_buffer_state['active'] = false;
					$meta_html = preg_replace('/<span class="sku_wrapper">.*?<\/span>\s*<\/span>\s*/su', '', $meta_html);
					echo $meta_html;
				};
				add_action('woocommerce_product_meta_start', $start_meta_sku_buffer, 1);
				add_action('woocommerce_product_meta_end', $end_meta_sku_buffer, 99);
				add_action('woocommerce_single_product_summary', $render_retainer_with_price, 30);
				add_action('woocommerce_single_product_summary', $render_product_features, 45);
				add_action('woocommerce_single_product_summary', $render_product_actions, 55);
				do_action('woocommerce_single_product_summary');
				add_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
				remove_action('woocommerce_single_product_summary', $render_retainer_with_price, 30);
				remove_action('woocommerce_single_product_summary', $render_product_features, 45);
				remove_action('woocommerce_single_product_summary', $render_product_actions, 55);
				remove_action('woocommerce_product_meta_start', $start_meta_sku_buffer, 1);
				remove_action('woocommerce_product_meta_end', $end_meta_sku_buffer, 99);
				?>
			</div>
		</div>
	</div>

	<div class="container">
		<div class="product-single__description hireai-prose">
			<?php
			ob_start();
			the_content();
			$description_html = ob_get_clean();
			$has_description_table = (bool) preg_match('/<table\b/i', $description_html);
			?>
			<?php if ($has_description_table) : ?>
				<p class="product-single__scroll-hint"><?php echo esc_html($is_en ? 'Swipe to view' : '左右滑动查看'); ?></p>
			<?php endif; ?>
			<div class="product-single__table-scroll<?php echo $has_description_table ? ' product-single__table-scroll--scrollable' : ''; ?>">
				<div class="product-single__description-body">
					<?php echo $description_html; ?>
				</div>
			</div>
		</div>

		<?php
		$render_related_products = function () {
			woocommerce_related_products([
				'posts_per_page' => 3,
				'columns'        => 3,
				'orderby'        => 'rand',
			]);
		};

		// 默认 hook 会重复输出 tabs/upsell；这里只保留当前商品的相关方案。
		remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);
		remove_action('woocommerce_after_single_product_summary', 'woocommerce_upsell_display', 15);
		remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
		add_action('woocommerce_after_single_product_summary', $render_related_products, 20);
		do_action('woocommerce_after_single_product_summary');
		remove_action('woocommerce_after_single_product_summary', $render_related_products, 20);
		?>
	</div>

	<?php do_action('woocommerce_after_single_product'); ?>

<?php endwhile; ?>

<?php
do_action('woocommerce_after_main_content');
remove_action('woocommerce_before_main_content', $open_hireai_wc_scope, 10);
remove_action('woocommerce_after_main_content', $close_hireai_wc_scope, 10);
get_footer();
?>
