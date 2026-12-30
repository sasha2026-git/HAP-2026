<?php
/**
 * Template Name: 聘AI - AI 方案商城（Marketplace v3）
 * 说明：方案商城模板。Hero + 全局商品标签筛选 + 每页 9 张方案卡片 + 顶部/底部分页。
 *       页面文案来自 group_page_ai_solutions，标签配置来自“站点设置 → 解决方案标签”。
 * 版本：3.11.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

get_header();

$suffix = function_exists( 'hireai_lang_suffix' ) ? hireai_lang_suffix() : '';
$is_en  = ( '_en' === $suffix );
$page_id = get_the_ID();

/* ====== 文案（页面 ACF 可编辑，缺省 = 设计稿文案） ====== */
$hero_kicker       = hireai_field( 'header_kicker', $is_en ? 'Transparent Collaboration Models' : '清晰透明的合作模式', $page_id );
$hero_title        = hireai_field( 'header_title', $is_en ? 'Tailored Scale, Flexible Delivery' : '按需配置，弹性交付', $page_id );
$hero_subtitle     = hireai_field( 'header_subtitle', $is_en ? 'Eliminate overhead costs; make every investment count.' : '告别冗余人力成本，每一分投入皆见成效', $page_id );
/* v3.11.21: Hero 按钮不再渲染；ACF 字段 hero_cta_primary_* / hero_cta_secondary_* 保留，后续可直接恢复模板输出。 */

$card_cta_text     = hireai_field( 'card_cta_text', $is_en ? 'Explore More' : '探索更多', $page_id );
$empty_text        = hireai_field( 'empty_text', $is_en ? 'No solutions in this category yet.' : '该分类下暂无解决方案', $page_id );

/* ====== 收尾 CTA ====== */
$final_kicker         = hireai_field( 'final_cta_kicker', $is_en ? 'Flexible Options. Tailored Collaboration.' : '按需选择，灵活合作', $page_id );
$final_title          = hireai_field( 'final_cta_title', $is_en ? 'Find the Right AI Solution for Your Needs.' : '找到适合您的 AI 解决方案', $page_id );
$final_subtitle       = hireai_field( 'final_cta_subtitle', $is_en ? 'From understanding your needs to delivering practical results, our flexible services turn AI capabilities into real-world value.' : '从明确需求到实际交付，以灵活的服务方案，让 AI 能力真正落地', $page_id );
$final_cta_primary    = hireai_field( 'final_cta_primary_text', $is_en ? 'Explore FAQs' : '查看常见问题', $page_id );
$final_cta_primary_url = hireai_field( 'final_cta_primary_url', $is_en ? '/en/faq-3/' : '/zh/faq/', $page_id );
$final_cta_secondary  = hireai_field( 'final_cta_secondary_text', $is_en ? 'Build Your Custom Solution' : '定制专属方案', $page_id );
$final_cta_secondary_url = hireai_field( 'final_cta_secondary_url', $is_en ? '/en/contact-2/' : '/zh/contact/', $page_id );

$filter_state = function_exists('hireai_get_solution_filter_state')
    ? hireai_get_solution_filter_state($page_id)
    : ['filters' => [], 'missing_tags' => []];
$filters      = $filter_state['filters'];

/* 2026-12-31: 商城筛选条改版（A 方案）— 4 个一级书签固定分组，保留 ?solution_tag 服务端筛选与分页。
   专业服务 / 即用方案只作为下拉分组；新增分类 slug 由后台建好后自动生效，不在代码里建 term。 */
$bookmark_professional_slugs = [ 'brand-marketing', 'web-ecommerce', 'visual-design', 'content-video', 'pr-compliance' ];
$bookmark_ready_slugs        = [ 'reusable-industry-solutions', 'industry-research-reports' ];
$bookmark_slugs              = array_values( array_unique( array_merge( $bookmark_professional_slugs, $bookmark_ready_slugs, [ 'custom' ] ) ) );

$requested_tag = get_query_var('solution_tag', '');
if ($requested_tag === '' && isset($_GET['solution_tag']) && is_string($_GET['solution_tag'])) {
    $requested_tag = wp_unslash($_GET['solution_tag']);
}
$active_tag   = sanitize_key(is_string($requested_tag) ? $requested_tag : '');
$requested_page = get_query_var('solution_page', 1);
if (($requested_page === 1 || $requested_page === '') && isset($_GET['solution_page']) && is_string($_GET['solution_page'])) {
    $requested_page = wp_unslash($_GET['solution_page']);
}
$current_page = max(1, (int) (is_scalar($requested_page) ? $requested_page : 1));
if ($active_tag === 'all' || !in_array($active_tag, $bookmark_slugs, true)) {
    $active_tag = '';
}

$solution_filter_href = function ( $slug ) {
    return $slug === 'all'
        ? remove_query_arg( [ 'solution_tag', 'solution_page' ] )
        : add_query_arg( [ 'solution_tag' => $slug, 'solution_page' => false ] );
};

$active_group = '';
if ( $active_tag === '' ) {
    $active_group = 'all';
} elseif ( in_array( $active_tag, $bookmark_professional_slugs, true ) ) {
    $active_group = 'professional';
} elseif ( in_array( $active_tag, $bookmark_ready_slugs, true ) ) {
    $active_group = 'ready';
} elseif ( $active_tag === 'custom' ) {
    $active_group = 'custom';
}

$filter_label_lookup = [];
foreach ( $filters as $filter ) {
    $slug = (string) ( $filter['slug'] ?? '' );
    if ( $slug === '' ) {
        continue;
    }
    $filter_label_lookup[ $slug ] = [
        'zh' => trim( (string) ( $filter['label_zh'] ?? '' ) ),
        'en' => trim( (string) ( $filter['label_en'] ?? '' ) ),
    ];
}
$bookmark_label = function ( $slug, $fallback_zh, $fallback_en ) use ( $filter_label_lookup, $is_en ) {
    $language = $is_en ? 'en' : 'zh';
    if ( isset( $filter_label_lookup[ $slug ][ $language ] ) && $filter_label_lookup[ $slug ][ $language ] !== '' ) {
        return $filter_label_lookup[ $slug ][ $language ];
    }
    return $is_en ? $fallback_en : $fallback_zh;
};
$bookmark_groups = [
    'professional' => [
        'label'       => $is_en ? 'Professional Services' : '专业服务',
        'label_short' => 'Services',
        'menu_class'  => 'sols-bookmark-menu--professional',
        'items'      => [
            [ 'slug' => 'brand-marketing', 'label' => $bookmark_label( 'brand-marketing', '品牌与营销', 'Brand & Marketing' ) ],
            [ 'slug' => 'web-ecommerce', 'label' => $bookmark_label( 'web-ecommerce', '网站与电商', 'Website & E-commerce' ) ],
            [ 'slug' => 'visual-design', 'label' => $bookmark_label( 'visual-design', '视觉设计创意', 'Visual Design & Creative' ) ],
            [ 'slug' => 'content-video', 'label' => $bookmark_label( 'content-video', '文案内容与视频', 'Copy, Content & Video' ) ],
            [ 'slug' => 'pr-compliance', 'label' => $bookmark_label( 'pr-compliance', '公关与合规', 'PR & Compliance' ) ],
        ],
    ],
    'ready' => [
        'label'       => $is_en ? 'Ready-to-Use Solutions' : '即用方案',
        'label_short' => 'Ready',
        'menu_class'  => 'sols-bookmark-menu--ready',
        'items'      => [
            [ 'slug' => 'reusable-industry-solutions', 'label' => $bookmark_label( 'reusable-industry-solutions', '可复用行业方案', 'Reusable Industry Solutions' ) ],
            [ 'slug' => 'industry-research-reports', 'label' => $bookmark_label( 'industry-research-reports', '行业调研报告', 'Industry Research Reports' ) ],
        ],
    ],
];

$solutions_result = function_exists('hireai_get_solution_products_result')
    ? hireai_get_solution_products_result([
        'paged' => $current_page,
        'per_page' => 9,
        'tag_slug' => $active_tag,
    ])
    : ['items' => [], 'max_num_pages' => 1];
$cards           = $solutions_result['items'];
$total_pages     = max(1, (int) ($solutions_result['max_num_pages'] ?? 1));
$pagination_links = $total_pages > 1 && function_exists('paginate_links')
    ? paginate_links([
        'base' => add_query_arg('solution_page', '%#%'),
        'format' => '',
        'current' => max(1, (int) ($solutions_result['paged'] ?? $current_page)),
        'total' => $total_pages,
        'prev_text' => '‹',
        'next_text' => '›',
    ])
    : '';
?>
<style>
/* ============== 页面专有样式（仅本模板生效） ============== */
.sols-page-hero {
    padding-top: clamp(120px, 14vh, 180px);
    padding-bottom: clamp(40px, 6vw, 80px);
    text-align: center;
    position: relative;
}
.sols-page-hero::after {
    content: '';
    display: block;
    width: 1px;
    height: 56px;
    margin: 32px auto 0;
    background: linear-gradient(to bottom, transparent, var(--gold-leaf, #d4af37), transparent);
}
.sols-page-hero__kicker {
    display: inline-block;
    margin-bottom: 18px;
    color: var(--gold-leaf, #d4af37);
    font-family: var(--font-label, 'Inter', sans-serif);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}
/* v3.5.7: 移除 italic（font-weight:700 + 非斜体 + 香槟金渐变）— Sasha brief 2026-09-01 */
.sols-page-hero__title {
    margin: 0 auto 24px;
    max-width: 920px;
    font-family: var(--font-serif, 'Playfair Display', serif);
    font-weight: 700;
    font-size: clamp(40px, 6vw, 72px);
    line-height: 1.1;
    letter-spacing: -0.01em;
    background: linear-gradient(135deg, #775a19 0%, #fed488 50%, #775a19 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    color: transparent;
    font-style: normal;
}
.sols-page-hero__subtitle {
    max-width: 720px;
    margin: 0 auto;
    /* v3.0.8 (Bug C): 移除 italic + 用 on-surface 颜色 + 16px（DESIGN.md body-md） */
    font-family: var(--font-body-en, 'Inter'), sans-serif;
    font-size: 16px;
    font-style: normal !important;
    color: var(--on-surface, #1a1c1c);
    line-height: 1.6;
}
.sols-page-hero__actions {
    margin-top: 40px;
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    justify-content: center;
}

/* 2026-12-31: 商城分类筛选条改版（A 方案）
   4 个直角书签：全部 / 专业服务 / 即用方案 / 定制方案；专业服务、即用方案为下拉分组。
   未选中浅金渐变 + 金描边，选中/展开深金渐变反白；字体沿用站内现有字体栈与字号字重。
   Hello Elementor reset.css 的 button:hover/:focus (0,2,0) 仍在，这里全部用
   .sols-tabs-wrap 作用域提高到 (0,3,0)+，不使用 !important。 */
.sols-tabs-wrap .sols-tabs.sols-bookmark-tabs {
    position: relative;
    z-index: 5;
    display: flex;
    align-items: flex-end;
    flex-wrap: nowrap;
    gap: 6px;
    height: 66px;
    margin: 0 0 28px;
    padding: 0;
    border-bottom: 1px solid #cdb98f;
}
.sols-tabs-wrap .sols-tabs.sols-bookmark-tabs::after {
    content: "";
    position: absolute;
    inset-inline: 0;
    inset-block-end: -1px;
    height: 1px;
    background: linear-gradient(90deg, #b28a3b 0 34%, #d8ccb7 34% 100%);
    pointer-events: none;
}
.sols-tabs-wrap .sols-bookmark-item {
    position: relative;
    display: flex;
    align-items: flex-end;
    align-self: stretch;
    flex: 0 0 auto;
    height: 66px;
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 132px;
    height: 59px;
    padding: 4px 24px 0;
    gap: 8px;
    border: 1px solid #af8431;
    border-bottom-color: transparent;
    border-radius: 0;
    background-color: #fffdf8;
    background-image: linear-gradient(180deg, #fffdf8 0%, #f4e7ce 100%);
    color: #725415;
    -webkit-text-fill-color: #725415;
    clip-path: polygon(0 9px, 9px 0, calc(100% - 9px) 0, 100% 9px, 100% 100%, 0 100%);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .62);
    filter: drop-shadow(0 4px 5px rgba(73, 52, 14, .07));
    cursor: pointer;
    font-family: var(--font-label, 'Inter', sans-serif);
    font-size: 14px;
    font-weight: 600;
    letter-spacing: .04em;
    line-height: 1.2;
    text-align: center;
    text-decoration: none;
    white-space: nowrap;
    transition: height 140ms ease, background 140ms ease, color 140ms ease;
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab::after {
    content: "";
    position: absolute;
    inset-inline-start: 15px;
    inset-block-start: 10px;
    width: 26px;
    height: 1px;
    background: rgba(119, 90, 25, .38);
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab:hover,
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab:focus {
    background-color: #fff8e8;
    background-image: linear-gradient(180deg, #fffefb 0%, #fff8e8 100%);
    color: #5d4514;
    -webkit-text-fill-color: #5d4514;
    text-decoration: none;
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab:focus-visible {
    outline: 2px solid #8e681f;
    outline-offset: 3px;
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab.is-active,
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab[aria-expanded="true"],
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab.is-active:hover,
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab.is-active:focus,
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab[aria-expanded="true"]:hover,
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab[aria-expanded="true"]:focus {
    height: 66px;
    padding-top: 8px;
    border-color: #8f681d;
    background-color: #765418;
    background-image: linear-gradient(108deg, #765418 0%, #9b6f20 56%, #dfb55f 100%);
    color: #fff;
    -webkit-text-fill-color: #fff;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .28), inset 0 -2px 0 rgba(68, 45, 6, .16);
    filter: drop-shadow(0 7px 8px rgba(73, 48, 8, .17));
    text-shadow: 0 1px 1px rgba(55, 37, 6, .35);
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab.is-active::after,
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab[aria-expanded="true"]::after {
    background: rgba(255, 255, 255, .3);
}
/* 展开任一下拉时，其他选中书签退回未选中态，展开中的书签保持金色激活态。 */
.sols-tabs-wrap .sols-bookmark-tabs.is-menu-open .sols-bookmark-tab.is-active:not([aria-expanded="true"]) {
    height: 59px;
    padding-top: 4px;
    border-color: #af8431;
    background-color: #fffdf8;
    background-image: linear-gradient(180deg, #fffdf8 0%, #f4e7ce 100%);
    color: #725415;
    -webkit-text-fill-color: #725415;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, .62);
    filter: drop-shadow(0 4px 5px rgba(73, 52, 14, .07));
    text-shadow: none;
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab .sols-bookmark-label {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab .sols-bookmark-label--short {
    display: none;
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab svg {
    flex: none;
    width: 14px;
    height: 14px;
    margin-top: 2px;
    color: currentColor;
    transition: transform 140ms ease;
}
.sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab[aria-expanded="true"] svg {
    transform: rotate(180deg);
}
.sols-tabs-wrap .sols-bookmark-menu {
    position: absolute;
    top: 100%;
    left: 0;
    z-index: 60;
    width: 318px;
    max-width: calc(100vw - 24px);
    margin: 0;
    padding: 0;
    border: 1px solid #d9cdb7;
    border-top: 2px solid #a97e2a;
    border-radius: 0;
    background: #fff;
    box-shadow: 0 18px 46px rgba(57, 42, 12, .09);
    color: var(--ink, #1a1c1c);
    overflow: hidden;
    box-sizing: border-box;
}
.sols-tabs-wrap .sols-bookmark-menu[hidden] {
    display: none;
}
.sols-tabs-wrap .sols-bookmark-menu--ready {
    width: 286px;
}
.sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    min-height: 53px;
    padding: 0 18px;
    gap: 16px;
    border: 0;
    border-bottom: 1px solid #ece6db;
    border-radius: 0;
    background-color: #fff;
    background-image: none;
    color: #342e22;
    -webkit-text-fill-color: #342e22;
    cursor: pointer;
    font-family: var(--font-label, 'Inter', sans-serif);
    font-size: 14px;
    font-weight: 500;
    letter-spacing: .02em;
    line-height: 1.4;
    text-align: left;
    text-decoration: none;
    white-space: normal;
    overflow-wrap: anywhere;
    transition: background-color 120ms ease, color 120ms ease, padding 120ms ease;
}
.sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option:last-child {
    border-bottom: 0;
}
.sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option:hover,
.sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option:focus-visible {
    padding-inline-start: 22px;
    background-color: #faf2e2;
    background-image: none;
    color: #5d4514;
    -webkit-text-fill-color: #5d4514;
    text-decoration: none;
}
.sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option:focus-visible {
    outline: 2px solid rgba(119, 90, 25, .55);
    outline-offset: -2px;
}
.sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option.is-active,
.sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option[aria-current="page"] {
    background-color: #fbf3e1;
    color: #5d4514;
    -webkit-text-fill-color: #5d4514;
    font-weight: 700;
}
@media (max-width: 720px) {
    .sols-tabs-wrap {
        margin-top: 24px;
    }
    .sols-tabs-wrap .sols-tabs.sols-bookmark-tabs {
        display: grid;
        grid-template-columns: .84fr 1.08fr 1.08fr 1.08fr;
        height: 57px;
        gap: 3px;
        margin-bottom: 24px;
        overflow: visible;
    }
    .sols-tabs-wrap .sols-bookmark-item {
        min-width: 0;
        height: 57px;
    }
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab {
        width: 100%;
        min-width: 0;
        height: 52px;
        padding: 3px 8px 0;
        gap: 4px;
        clip-path: polygon(0 7px, 7px 0, calc(100% - 7px) 0, 100% 7px, 100% 100%, 0 100%);
        font-size: 13px;
        letter-spacing: 0;
    }
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab::after {
        inset-inline-start: 10px;
        inset-block-start: 8px;
        width: 16px;
    }
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab.is-active,
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab[aria-expanded="true"],
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab.is-active:hover,
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab.is-active:focus,
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab[aria-expanded="true"]:hover,
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab[aria-expanded="true"]:focus {
        height: 57px;
        padding-top: 6px;
    }
    .sols-tabs-wrap .sols-bookmark-tabs.is-menu-open .sols-bookmark-tab.is-active:not([aria-expanded="true"]) {
        height: 52px;
        padding-top: 3px;
    }
    .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab svg {
        width: 11px;
        height: 11px;
    }
    .sols-tabs-wrap .sols-bookmark-menu,
    .sols-tabs-wrap .sols-bookmark-menu--ready {
        position: fixed;
        left: 18px;
        right: 18px;
        top: var(--sols-bookmark-menu-top, 220px);
        width: auto;
        max-width: none;
    }
    .sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option {
        min-height: 50px;
        padding: 0 16px;
    }
    .sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option:hover,
    .sols-tabs-wrap .sols-bookmark-menu .sols-bookmark-option:focus-visible {
        padding-inline-start: 20px;
    }
}
@media (max-width: 899px) {
    html[lang^="en"] .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab .sols-bookmark-label--full {
        display: none;
    }
    html[lang^="en"] .sols-tabs-wrap .sols-bookmark-tabs .sols-bookmark-tab .sols-bookmark-label--short {
        display: inline;
    }
}

/* 卡片网格 */
.sols-grid {
    display: grid;
    grid-template-columns: repeat(1, 1fr);
    gap: 28px;
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 20px clamp(48px, 6vw, 80px);
}
@media (min-width: 720px) {
    .sols-grid { grid-template-columns: repeat(3, 1fr); }
}
/* v3.0.6: border-radius 4px (hireaipeople.txt 卡片圆角 0或4px) — was 12px */
.sols-card {
    background: rgba(249, 248, 243, .7);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(119, 90, 25, .2);
    border-radius: 4px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 10px 40px -10px rgba(119, 90, 25, .04);
    transition: all .4s ease;
}
.sols-card:hover {
    border-color: rgba(119, 90, 25, .5);
    box-shadow: 0 18px 50px -10px rgba(119, 90, 25, .12);
    transform: translateY(-2px);
}
.sols-card__media {
    position: relative;
    aspect-ratio: 16/9;
    overflow: hidden;
    background: var(--surface-container, #eeeeee);
    display: block;
}
.sols-card__media img {
    width: 100%; height: 100%;
    object-fit: cover;
    transition: transform .8s ease;
    display: block;
}
.sols-card:hover .sols-card__media img {
    transform: scale(1.06);
}
.sols-card__media::after {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(to top, rgba(0,0,0,.5), transparent);
    pointer-events: none;
}
.sols-card__body {
    padding: 28px;
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing); font uses Montserrat */
.sols-card__kicker {
    color: var(--gold-leaf, #775a19);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    margin-bottom: 10px;
    font-family: var(--font-label, 'Montserrat', 'Inter', sans-serif), sans-serif;
}
.sols-card__title {
    font-family: var(--font-serif, 'Playfair Display', serif);
    font-size: clamp(22px, 2vw, 28px);
    font-weight: 500;
    margin: 0 0 14px;
    color: var(--primary, #1a1c1c);
}
.sols-card__desc {
    color: var(--on-surface-variant, #444748);
    line-height: 1.6;
    font-size: 15px;
    flex: 1 1 auto;
    margin: 0 0 24px;
}
.sols-card__foot {
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px;
    padding-top: 18px;
    border-top: 1px solid rgba(196, 199, 199, .4);
}
.sols-card__price {
    color: var(--gold-leaf, #b58a2b);
    font-weight: 600;
    font-size: 14px;
    letter-spacing: .08em;
}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing); font uses Montserrat */
.sols-card__cta {
    display: inline-flex; align-items: center; gap: 8px;
    background: transparent;
    border: none;
    padding: 0;
    color: var(--primary, #1a1c1c);
    font-family: var(--font-label, 'Montserrat', 'Inter', sans-serif), sans-serif;
    font-size: 13px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    cursor: pointer;
    transition: gap .3s ease, color .3s ease;
    text-decoration: none;
}
.sols-card:hover .sols-card__cta {
    color: var(--gold-leaf, #775a19);
    gap: 12px;
}
.sols-card__cta svg { width: 14px; height: 14px; }
.sols-card--cta-highlight {
    border-color: var(--gold-leaf, #775a19);
    box-shadow: 0 10px 40px -10px rgba(119, 90, 25, .18);
}

/* 分页 */
.sols-pagination {
    display: flex; align-items: center; justify-content: center;
    gap: 10px;
    padding: 16px 20px 40px;
}
.sols-pagination .page-numbers {
    width: 40px; height: 40px;
    display: inline-flex; align-items: center; justify-content: center;
    border: 1px solid var(--outline-variant, #e2e2e2);
    border-radius: 50%;
    color: var(--on-surface-variant, #444748);
    background: transparent;
    cursor: pointer;
    transition: all .3s ease;
    font-family: var(--font-label, 'Inter', sans-serif);
    font-size: 13px;
    text-decoration: none;
}
.sols-pagination .page-numbers:hover,
.sols-pagination .page-numbers.current {
    border-color: var(--gold-leaf, #775a19);
    color: var(--gold-leaf, #775a19);
    background: rgba(119, 90, 25, .05);
}
.sols-pagination .page-numbers.dots {
    border: none;
    background: transparent;
    width: auto;
    color: var(--on-surface-variant, #444748);
    padding: 0 6px;
}

/* ============== 大 CTA 收尾 ============== */
.sols-cta {
    padding: clamp(80px, 10vw, 140px) 20px;
    text-align: center;
    background: var(--surface, #faf9f9);
    border-top: 1px solid rgba(196, 199, 199, .3);
}
.sols-cta__inner {
    max-width: 720px;
    margin: 0 auto;
}
.sols-cta__kicker {
    display: inline-block;
    margin-bottom: 14px;
    color: var(--gold-leaf, #775a19);
    font-family: var(--font-label, 'Inter', sans-serif);
    font-size: 12px;
    font-weight: 600;
    letter-spacing: .1em;
    text-transform: uppercase;
}
.sols-cta__title {
    margin: 0 0 18px;
    font-family: var(--font-serif, 'Playfair Display', serif);
    font-size: clamp(28px, 4vw, 44px);
    font-weight: 600;
    background: linear-gradient(to right, #775a19, #e9c176, #775a19);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    color: transparent;
}
.sols-cta__sub {
    margin: 0 0 32px;
    color: var(--on-surface-variant, #444748);
    font-size: clamp(15px, 1.5vw, 17px);
    line-height: 1.7;
}
.sols-cta__actions {
    display: flex; flex-wrap: wrap; gap: 16px; justify-content: center;
}
</style>

<main class="sols-main">

    <!-- ============== Hero ============== -->
    <header class="hireai-page-hero">
        <span class="kicker"><?php echo esc_html( $hero_kicker ); ?></span>
        <h1><?php echo esc_html( $hero_title ); ?></h1>
        <p><?php echo esc_html( $hero_subtitle ); ?></p>
        <div style="width:1px;height:40px;background:linear-gradient(180deg,#775a19,transparent);margin:20px auto 0"></div>
    </header>

    <!-- ============== 分类筛选：4 个直角书签（全部 / 专业服务 / 即用方案 / 定制方案） ============== -->
    <section class="sols-tabs-wrap sols-bookmark-filter" aria-label="<?php echo esc_attr( $is_en ? 'Filter by solution category' : '按场景筛选方案' ); ?>" data-sols-bookmark-filter>
        <nav class="sols-tabs sols-bookmark-tabs" aria-label="<?php echo esc_attr( $is_en ? 'Solution category filters' : '场景筛选' ); ?>" data-sols-tabs data-sols-bookmark-tabs>
            <div class="sols-bookmark-item">
                <a class="sols-bookmark-tab<?php echo $active_group === 'all' ? ' is-active' : ''; ?>"
                   href="<?php echo esc_url( $solution_filter_href( 'all' ) ); ?>"
                   aria-label="<?php echo esc_attr( $is_en ? 'All' : '全部' ); ?>"
                   <?php if ( $active_group === 'all' ) : ?>aria-current="page"<?php endif; ?>>
                    <span class="sols-bookmark-label sols-bookmark-label--full"><?php echo esc_html( $is_en ? 'All' : '全部' ); ?></span>
                    <?php if ( $is_en ) : ?>
                        <span class="sols-bookmark-label sols-bookmark-label--short">All</span>
                    <?php endif; ?>
                </a>
            </div>
            <?php foreach ( $bookmark_groups as $group_key => $group ) :
                $trigger_id = 'sols-bookmark-trigger-' . $group_key;
                $menu_id    = 'sols-bookmark-menu-' . $group_key;
                $group_active = $active_group === $group_key;
            ?>
            <div class="sols-bookmark-item">
                <button type="button"
                        class="sols-bookmark-tab sols-bookmark-trigger<?php echo $group_active ? ' is-active' : ''; ?>"
                        id="<?php echo esc_attr( $trigger_id ); ?>"
                        aria-label="<?php echo esc_attr( $group['label'] ); ?>"
                        aria-expanded="false"
                        aria-haspopup="true"
                        aria-controls="<?php echo esc_attr( $menu_id ); ?>"
                        data-sols-menu-trigger>
                    <span class="sols-bookmark-label sols-bookmark-label--full"><?php echo esc_html( $group['label'] ); ?></span>
                    <?php if ( $is_en ) : ?>
                        <span class="sols-bookmark-label sols-bookmark-label--short"><?php echo esc_html( $group['label_short'] ); ?></span>
                    <?php endif; ?>
                    <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false">
                        <path d="M5 7.5l5 5 5-5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <div class="sols-bookmark-menu <?php echo esc_attr( $group['menu_class'] ); ?>"
                     id="<?php echo esc_attr( $menu_id ); ?>"
                     aria-label="<?php echo esc_attr( $group['label'] ); ?>"
                     data-sols-menu
                     hidden>
                    <?php foreach ( $group['items'] as $item ) :
                        $item_active = $active_tag === $item['slug'];
                    ?>
                    <a class="sols-bookmark-option<?php echo $item_active ? ' is-active' : ''; ?>"
                       href="<?php echo esc_url( $solution_filter_href( $item['slug'] ) ); ?>"
                       <?php if ( $item_active ) : ?>aria-current="page"<?php endif; ?>
                       data-sols-menu-option>
                        <span><?php echo esc_html( $item['label'] ); ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <div class="sols-bookmark-item">
                <a class="sols-bookmark-tab<?php echo $active_group === 'custom' ? ' is-active' : ''; ?>"
                   href="<?php echo esc_url( $solution_filter_href( 'custom' ) ); ?>"
                   aria-label="<?php echo esc_attr( $is_en ? 'Custom Solutions' : '定制方案' ); ?>"
                   <?php if ( $active_group === 'custom' ) : ?>aria-current="page"<?php endif; ?>>
                    <span class="sols-bookmark-label sols-bookmark-label--full"><?php echo esc_html( $is_en ? 'Custom Solutions' : '定制方案' ); ?></span>
                    <?php if ( $is_en ) : ?>
                        <span class="sols-bookmark-label sols-bookmark-label--short">Custom</span>
                    <?php endif; ?>
                </a>
            </div>
        </nav>
    </section>

    <!-- ============== 商品列表：每页 9 个，顶部/底部翻页 ============== -->
    <section class="sols-grid-wrap" aria-label="<?php echo esc_attr( $is_en ? 'Solution cards' : '方案列表' ); ?>" data-sols-panels>
        <?php if ( $pagination_links ) : ?>
            <nav class="sols-pagination sols-pagination--top" aria-label="<?php echo esc_attr( $is_en ? 'Solution pagination' : '方案分页' ); ?>">
                <?php echo wp_kses_post( $pagination_links ); ?>
            </nav>
        <?php endif; ?>

        <?php if ( ! empty( $cards ) ) : ?>
        <div class="sols-grid">
            <?php foreach ( $cards as $card ) :
                $image = ! empty( $card['image'] ) ? $card['image'] : get_stylesheet_directory_uri() . '/assets/img/defaults/solution-1.jpg';
                $price_prefix = function_exists( 'hireai_solution_product_price_prefix' )
                    ? hireai_solution_product_price_prefix( (int) $card['id'], $is_en ? 'en' : 'zh', (string) $card['price_html'] )
                    : '';
            ?>
            <article class="sols-card">
                <a class="sols-card__media" href="<?php echo esc_url( $card['permalink'] ); ?>" aria-label="<?php echo esc_attr( $card['title'] ); ?>">
                    <?php
                    echo hireai_image_tag([
                        'src'      => $image,
                        'alt'      => $card['title'],
                        'sizes'    => '(max-width: 782px) 100vw, 33vw',
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                        'onerror'  => "if (!this.dataset.imageFallback) { this.dataset.imageFallback='1'; this.src='" . esc_url(get_stylesheet_directory_uri() . '/assets/img/defaults/solution-1.jpg') . "'; } else { this.style.display='none'; }",
                    ]);
                    ?>
                </a>
                <div class="sols-card__body">
                    <?php if ( $card['kicker'] !== '' ) : ?>
                        <span class="sols-card__kicker"><?php echo esc_html( $card['kicker'] ); ?></span>
                    <?php endif; ?>
                    <h3 class="sols-card__title"><?php echo esc_html( $card['title'] ); ?></h3>
                    <p class="sols-card__desc"><?php echo esc_html( $card['excerpt'] ); ?></p>
                    <div class="sols-card__foot">
                        <?php if ( $card['price_html'] !== '' ) : ?>
                            <span class="sols-card__price"><?php echo $price_prefix !== '' ? esc_html( $price_prefix ) . ' ' : ''; ?><?php echo wp_kses_post( $card['price_html'] ); ?></span>
                        <?php else : ?>
                            <span></span>
                        <?php endif; ?>
                        <a class="sols-card__cta" href="<?php echo esc_url( $card['permalink'] ); ?>">
                            <?php echo esc_html( $card_cta_text ); ?>
                            <?php echo function_exists( 'hireai_svg' ) ? hireai_svg( 'arrow', 14 ) : ''; ?>
                        </a>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else : ?>
            <div class="sols-empty">
                <p><?php echo esc_html( $empty_text ); ?></p>
                <p class="sols-empty__hint">
                    <?php echo esc_html( $is_en ? 'Contact us for bespoke solutions.' : '可联系助理定制方案' ); ?>
                    <a href="<?php echo esc_url( hireai_localized_url( '/contact/' ) ); ?>">→ /contact/</a>
                </p>
            </div>
        <?php endif; ?>

        <?php if ( $pagination_links ) : ?>
            <nav class="sols-pagination sols-pagination--bottom" aria-label="<?php echo esc_attr( $is_en ? 'Solution pagination' : '方案分页' ); ?>">
                <?php echo wp_kses_post( $pagination_links ); ?>
            </nav>
        <?php endif; ?>
    </section>

</main>

<!-- ============== 大 CTA 收尾 ============== -->
<section class="sols-cta" aria-label="<?php echo esc_attr( $final_kicker ); ?>">
    <div class="sols-cta__inner">
        <span class="sols-cta__kicker"><?php echo esc_html( $final_kicker ); ?></span>
        <h2 class="sols-cta__title"><?php echo esc_html( $final_title ); ?></h2>
        <p class="sols-cta__sub"><?php echo esc_html( $final_subtitle ); ?></p>
        <div class="sols-cta__actions">
            <a class="btn btn-solid" href="<?php echo esc_url( hireai_localized_url( $final_cta_primary_url ) ); ?>">
                <?php echo esc_html( $final_cta_primary ); ?>
                <?php echo function_exists( 'hireai_svg' ) ? hireai_svg( 'arrow', 14 ) : ''; ?>
            </a>
            <a class="btn btn-outline" href="<?php echo esc_url( hireai_localized_url( $final_cta_secondary_url ) ); ?>">
                <?php echo esc_html( $final_cta_secondary ); ?>
            </a>
        </div>
    </div>
</section>

<script>
(function () {
    'use strict';

    var root = document.querySelector('[data-sols-bookmark-filter]');
    if (!root) {
        return;
    }

    var tabs = root.querySelector('[data-sols-bookmark-tabs]');
    var triggers = Array.prototype.slice.call(root.querySelectorAll('[data-sols-menu-trigger]'));
    if (!tabs || !triggers.length) {
        return;
    }

    function menuFor(trigger) {
        var id = trigger.getAttribute('aria-controls');
        return id ? document.getElementById(id) : null;
    }

    function optionsFor(menu) {
        return Array.prototype.slice.call(menu.querySelectorAll('[data-sols-menu-option]'));
    }

    function isOpen(trigger) {
        return trigger.getAttribute('aria-expanded') === 'true';
    }

    function isMobile() {
        return window.matchMedia('(max-width: 720px)').matches;
    }

    function positionMenu(trigger, menu) {
        if (isMobile()) {
            var rect = trigger.getBoundingClientRect();
            menu.style.setProperty('--sols-bookmark-menu-top', Math.round(rect.bottom) + 'px');
        } else {
            menu.style.removeProperty('--sols-bookmark-menu-top');
        }
    }

    function closeMenus(returnFocus) {
        triggers.forEach(function (trigger) {
            if (!isOpen(trigger)) {
                return;
            }
            trigger.setAttribute('aria-expanded', 'false');
            var menu = menuFor(trigger);
            if (menu) {
                menu.setAttribute('hidden', '');
            }
            if (returnFocus === true) {
                trigger.focus();
            }
        });
        tabs.classList.remove('is-menu-open');
    }

    function openMenu(trigger, focusTarget) {
        triggers.forEach(function (other) {
            if (other === trigger) {
                return;
            }
            other.setAttribute('aria-expanded', 'false');
            var otherMenu = menuFor(other);
            if (otherMenu) {
                otherMenu.setAttribute('hidden', '');
            }
        });

        var menu = menuFor(trigger);
        if (!menu) {
            return;
        }
        positionMenu(trigger, menu);
        menu.removeAttribute('hidden');
        trigger.setAttribute('aria-expanded', 'true');
        tabs.classList.add('is-menu-open');

        if (focusTarget) {
            var options = optionsFor(menu);
            if (options.length) {
                options[focusTarget === 'last' ? options.length - 1 : 0].focus();
            }
        }
    }

    triggers.forEach(function (trigger) {
        var menu = menuFor(trigger);
        if (!menu) {
            return;
        }

        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            if (isOpen(trigger)) {
                closeMenus(false);
            } else {
                openMenu(trigger, '');
            }
        });

        trigger.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen(trigger)) {
                event.preventDefault();
                closeMenus(true);
                return;
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                openMenu(trigger, (event.key === 'ArrowUp' || event.key === 'End') ? 'last' : 'first');
            }
        });

        menu.addEventListener('keydown', function (event) {
            var options = optionsFor(menu);
            if (!options.length) {
                return;
            }
            var currentIndex = options.indexOf(document.activeElement);

            if (event.key === 'Escape') {
                event.preventDefault();
                closeMenus(true);
                return;
            }
            if (event.key === 'Tab') {
                closeMenus(false);
                return;
            }
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                var direction = event.key === 'ArrowDown' ? 1 : -1;
                var nextIndex = currentIndex < 0 ? 0 : (currentIndex + direction + options.length) % options.length;
                options[nextIndex].focus();
                return;
            }
            if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                options[event.key === 'Home' ? 0 : options.length - 1].focus();
            }
        });
    });

    document.addEventListener('click', function (event) {
        if (!root.contains(event.target)) {
            closeMenus(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && tabs.classList.contains('is-menu-open')) {
            closeMenus(true);
        }
    });

    root.addEventListener('focusout', function () {
        window.setTimeout(function () {
            if (!root.contains(document.activeElement)) {
                closeMenus(false);
            }
        }, 0);
    });

    function repositionOpenMenus() {
        triggers.forEach(function (trigger) {
            if (!isOpen(trigger)) {
                return;
            }
            var menu = menuFor(trigger);
            if (menu) {
                positionMenu(trigger, menu);
            }
        });
    }

    window.addEventListener('resize', repositionOpenMenus);
    window.addEventListener('scroll', function () {
        if (isMobile()) {
            repositionOpenMenus();
        }
    }, { passive: true });
})();
</script>


<?php get_footer(); ?>
