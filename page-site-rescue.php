<?php
/**
 * Template Name: 网站改造 · Website Rescue
 *
 * 独立落地页（v3.13.0）：症状 → 步骤 → 价格 → 对比 → 交付边界 → 异议 → 免费体检 → 底部 CTA
 * 文案与价格全部来自 ACF 字段组 group_site_rescue（按当前语言读取 _zh / _en）。
 * 体检为纯前端计分，不调用任何接口。
 *
 * @package HireAI
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$suffix   = function_exists('hireai_lang_suffix') ? hireai_lang_suffix() : '_zh';
$is_en    = ($suffix === '_en');
$language = $is_en ? 'en' : 'zh';
$page_id  = get_the_ID();

/* 读取当前语言的落地页字段（缺省回退设计稿文案）
 * 读取顺序：已保存的 ACF 值 → 字段组注册的 default_value → 模板兜底值。
 * 这样新增页面即使尚未保存过字段，也不会出现空白行。 */
$sr = function ($name, $default) use ($page_id, $suffix) {
    $value = function_exists('hireai_field') ? hireai_field($name, '', $page_id) : '';
    if (($value === '' || $value === null || $value === false) && function_exists('acf_get_field')) {
        $field = acf_get_field($name . $suffix);
        if (is_array($field) && isset($field['default_value'])) {
            $value = $field['default_value'];
        }
    }
    if ($value === '' || $value === null || $value === false) {
        $value = $default;
    }
    return $value;
};

/* 联系页 / WhatsApp（复用咨询通道配置） */
$contact_page = get_page_by_path('contact');
$contact_url  = function_exists('hireai_localized_url')
    ? hireai_localized_url($contact_page instanceof WP_Post ? get_permalink($contact_page) : home_url('/contact/'))
    : home_url('/contact/');

$consult_ready = function_exists('hireai_consult_ready') ? hireai_consult_ready() : false;
$rescue_wa_url = '';
if ($consult_ready && function_exists('hireai_consult_whatsapp_url')) {
    $wa_context  = $is_en ? 'Website Rescue' : '网站改造';
    $rescue_wa_url = hireai_consult_whatsapp_url(hireai_consult_wa_text($wa_context, ''));
}

$hero_kicker   = $sr('sr_hero_kicker', 'WEBSITE RESCUE');
$hero_title    = $sr('sr_hero_title', $is_en ? 'How long does one line change take on your site?' : '你的网站，改一句话要等多久？');
$hero_subtitle = $sr('sr_hero_subtitle', $is_en ? 'Turn a view-only website into an asset you can edit yourself.' : '把「只能看」的网站，变成你自己能改的资产。');
$hero_cta_check = $sr('sr_hero_cta_check', $is_en ? 'Run the free check' : '先做免费体检');
$hero_cta_price = $sr('sr_hero_cta_price', $is_en ? 'See plans & pricing' : '查看方案与价格');

$symptoms_kicker = $sr('sr_symptoms_kicker', $is_en ? 'Three symptoms' : '三种症状');
$symptoms_title  = $sr('sr_symptoms_title', $is_en ? 'Does this sound familiar?' : '网站是不是也这样？');

$steps_kicker = $sr('sr_steps_kicker', $is_en ? 'What we do' : '我们做什么');
$steps_title  = $sr('sr_steps_title', $is_en ? 'Four steps to hand the site back to you' : '四步，把网站交还给你');

$pricing_kicker = $sr('sr_pricing_kicker', $is_en ? 'Plans & pricing' : '方案与价格');
$pricing_title  = $sr('sr_pricing_title', $is_en ? 'Choose by scope, not by guesswork' : '按站点现状选，不按报价猜');
$pricing_note   = $sr('sr_pricing_note', $is_en ? 'Prices are in CNY and confirmed by a written quote after assessment.' : '价格为含税人民币，最终以评估后的书面报价为准。');

$anchor_title   = $sr('sr_anchor_title', $is_en ? 'Rebuild, or rescue?' : '重做，还是改造？');
$anchor_rebuild = $sr('sr_anchor_rebuild', '');
$anchor_rescue  = $sr('sr_anchor_rescue', '');

$boundary_title = $sr('sr_boundary_title', $is_en ? 'Delivery boundaries' : '交付边界');

$objections_kicker = $sr('sr_objections_kicker', $is_en ? 'Common objections' : '常见异议');
$objections_title  = $sr('sr_objections_title', $is_en ? "Let's address the concerns first" : '先把顾虑说清楚');


$cta_kicker = $sr('sr_cta_kicker', $is_en ? 'Next step' : '下一步');
$cta_title  = $sr('sr_cta_title', $is_en ? 'Start with the check, then decide' : '先体检，再决定要不要改');
$cta_text   = $sr('sr_cta_text', $is_en ? "Send us the current state; we'll return an actionable scope and quote within 24 hours." : '把网站现状发给我们，24 小时内给出可执行的改造范围与报价。');
$cta_primary_text = $sr('sr_cta_primary', $is_en ? 'Send a request' : '提交需求');
$cta_whatsapp_text = $sr('sr_cta_whatsapp', $is_en ? 'Chat on WhatsApp' : 'WhatsApp 咨询');

$symptoms = [];
for ($i = 1; $i <= 3; $i++) {
    $symptoms[] = [
        'title' => $sr('sr_symptom_' . $i . '_title', ''),
        'desc'  => $sr('sr_symptom_' . $i . '_desc', ''),
    ];
}

$steps = [];
for ($i = 1; $i <= 4; $i++) {
    $steps[] = [
        'title' => $sr('sr_step_' . $i . '_title', ''),
        'desc'  => $sr('sr_step_' . $i . '_desc', ''),
    ];
}

$prices = [];
for ($i = 1; $i <= 5; $i++) {
    $prices[] = [
        'name'  => $sr('sr_price_' . $i . '_name', ''),
        'scope' => $sr('sr_price_' . $i . '_scope', ''),
        'price' => $sr('sr_price_' . $i . '_price', ''),
        'note'  => $sr('sr_price_' . $i . '_note', ''),
    ];
}

$boundaries = [];
for ($i = 1; $i <= 5; $i++) {
    $boundaries[] = $sr('sr_boundary_' . $i, '');
}

$objections = [];
for ($i = 1; $i <= 4; $i++) {
    $objections[] = [
        'q' => $sr('sr_objection_' . $i . '_q', ''),
        'a' => $sr('sr_objection_' . $i . '_a', ''),
    ];
}

$svg = function ($name) {
    return function_exists('hireai_svg') ? hireai_svg($name, 24, 'sr-card__icon') : '';
};

?>

<div class="sr-page">

	<!-- 1. Hero -->
	<section class="sr-hero" id="sr-hero">
		<div class="sr-container">
			<p class="sr-kicker"><?php echo esc_html($hero_kicker); ?></p>
			<h1 class="sr-hero__title"><?php echo esc_html($hero_title); ?></h1>
			<p class="sr-hero__subtitle"><?php echo esc_html($hero_subtitle); ?></p>
			<div class="sr-hero__actions">
				<a class="btn btn-primary btn-lg" href="#sr-check" data-sr-scroll><?php echo esc_html($hero_cta_check); ?></a>
				<a class="btn btn-secondary btn-lg" href="#sr-pricing" data-sr-scroll><?php echo esc_html($hero_cta_price); ?></a>
			</div>
		</div>
	</section>

	<!-- 2. 三种症状 -->
	<section class="sr-section sr-symptoms">
		<div class="sr-container">
			<header class="sr-section__head">
				<p class="sr-kicker"><?php echo esc_html($symptoms_kicker); ?></p>
				<h2 class="sr-section__title"><?php echo esc_html($symptoms_title); ?></h2>
			</header>
			<div class="sr-grid sr-grid--3">
				<?php
				$symptom_icons = ['content-copy', 'shield', 'bolt'];
				foreach ($symptoms as $index => $symptom) :
					?>
					<article class="sr-card">
						<span class="sr-card__icon-wrap" aria-hidden="true"><?php echo $svg($symptom_icons[$index % count($symptom_icons)]); ?></span>
						<h3 class="sr-card__title"><?php echo esc_html($symptom['title']); ?></h3>
						<p class="sr-card__desc"><?php echo esc_html($symptom['desc']); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 3. 我们做什么（四步） -->
	<section class="sr-section sr-steps">
		<div class="sr-container">
			<header class="sr-section__head">
				<p class="sr-kicker"><?php echo esc_html($steps_kicker); ?></p>
				<h2 class="sr-section__title"><?php echo esc_html($steps_title); ?></h2>
			</header>
			<ol class="sr-steps__list">
				<?php foreach ($steps as $index => $step) : ?>
					<li class="sr-step">
						<span class="sr-step__num"><?php echo esc_html(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)); ?></span>
						<div class="sr-step__body">
							<h3 class="sr-step__title"><?php echo esc_html($step['title']); ?></h3>
							<p class="sr-step__desc"><?php echo esc_html($step['desc']); ?></p>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</div>
	</section>

	<!-- 4. 方案与价格 -->
	<section class="sr-section sr-pricing" id="sr-pricing">
		<div class="sr-container">
			<header class="sr-section__head">
				<p class="sr-kicker"><?php echo esc_html($pricing_kicker); ?></p>
				<h2 class="sr-section__title"><?php echo esc_html($pricing_title); ?></h2>
			</header>
			<div class="sr-pricing__table-wrap">
				<table class="sr-pricing__table">
					<thead>
						<tr>
							<th scope="col"><?php echo esc_html($is_en ? 'Plan' : '方案'); ?></th>
							<th scope="col"><?php echo esc_html($is_en ? 'Scope' : '范围'); ?></th>
							<th scope="col"><?php echo esc_html($is_en ? 'Price' : '价格'); ?></th>
							<th scope="col"><?php echo esc_html($is_en ? 'Notes' : '备注'); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($prices as $row) : ?>
							<tr>
								<th scope="row"><?php echo esc_html($row['name']); ?></th>
								<td data-label="<?php echo esc_attr($is_en ? 'Scope' : '范围'); ?>"><?php echo esc_html($row['scope']); ?></td>
								<td class="sr-pricing__price" data-label="<?php echo esc_attr($is_en ? 'Price' : '价格'); ?>"><?php echo esc_html($row['price']); ?></td>
								<td data-label="<?php echo esc_attr($is_en ? 'Notes' : '备注'); ?>"><?php echo esc_html($row['note']); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="sr-pricing__note"><?php echo esc_html($pricing_note); ?></p>
		</div>
	</section>

	<!-- 5. 对比锚点 -->
	<section class="sr-section sr-anchor">
		<div class="sr-container">
			<h2 class="sr-section__title sr-anchor__title"><?php echo esc_html($anchor_title); ?></h2>
			<div class="sr-anchor__grid">
				<div class="sr-anchor__col sr-anchor__col--muted">
					<p class="sr-anchor__label"><?php echo esc_html($is_en ? 'Rebuild' : '重做定制站'); ?></p>
					<p class="sr-anchor__text"><?php echo esc_html($anchor_rebuild); ?></p>
				</div>
				<div class="sr-anchor__col sr-anchor__col--accent">
					<p class="sr-anchor__label"><?php echo esc_html($is_en ? 'Rescue' : '改造'); ?></p>
					<p class="sr-anchor__text"><?php echo esc_html($anchor_rescue); ?></p>
				</div>
			</div>
		</div>
	</section>

	<!-- 6. 交付边界 -->
	<section class="sr-section sr-boundary">
		<div class="sr-container">
			<h2 class="sr-section__title"><?php echo esc_html($boundary_title); ?></h2>
			<ul class="sr-boundary__list">
				<?php foreach ($boundaries as $line) : ?>
					<?php if ($line !== '') : ?>
						<li><?php echo esc_html($line); ?></li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>

	<!-- 7. 常见异议 -->
	<section class="sr-section sr-objections">
		<div class="sr-container">
			<header class="sr-section__head">
				<p class="sr-kicker"><?php echo esc_html($objections_kicker); ?></p>
				<h2 class="sr-section__title"><?php echo esc_html($objections_title); ?></h2>
			</header>
			<div class="sr-objections__list">
				<?php foreach ($objections as $item) : ?>
					<details class="sr-objection">
						<summary class="sr-objection__q"><?php echo esc_html($item['q']); ?></summary>
						<p class="sr-objection__a"><?php echo esc_html($item['a']); ?></p>
					</details>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 8. 免费自助体检（渲染函数见 functions.php：hireai_checkup_render） -->
	<?php if (function_exists('hireai_checkup_render')) : ?>
		<?php echo hireai_checkup_render(['context' => 'landing']); ?>
	<?php endif; ?>

	<!-- 9. 底部 CTA -->
	<section class="sr-section sr-cta">
		<div class="sr-container sr-cta__inner">
			<p class="sr-kicker"><?php echo esc_html($cta_kicker); ?></p>
			<h2 class="sr-section__title"><?php echo esc_html($cta_title); ?></h2>
			<p class="sr-cta__text"><?php echo esc_html($cta_text); ?></p>
			<div class="sr-cta__actions">
				<a class="btn btn-primary btn-lg" href="<?php echo esc_url($contact_url); ?>"><?php echo esc_html($cta_primary_text); ?></a>
				<?php if ($rescue_wa_url !== '') : ?>
					<a class="btn btn-secondary btn-lg" href="<?php echo esc_url($rescue_wa_url); ?>" target="_blank" rel="noopener"><?php echo esc_html($cta_whatsapp_text); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</section>

</div>

<?php
get_footer();
