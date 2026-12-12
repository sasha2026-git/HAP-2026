<?php
/**
 * Template Name: 聘AI - AI 数字员工（Lookbook / Atelier）
 *
 * Aurelian luxury system: gold #775a19 / #e9c176, Playfair Display + Inter.
 *
 * Structure:
 *   1. Hero (centered, gold-leaf accent)
 *   2. Employee lookbook rows (alternating image/text, glass effect)
 *   3. Service process section (3-step timeline)
 *   4. CTA banner
 *
 * Data sources:
 *   - Page fields: ACF group_page_ai_employees (employees_*_zh / employees_*_en)
 *   - Employee rows: employees_row_* fields; legacy lookbook_* fields, old Pro
 *     Repeater meta, then lookbook_fallback_employees() are backward-compatible.
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

$suffix = function_exists('hireai_lang_suffix') ? hireai_lang_suffix() : '';
$is_en  = ($suffix === '_en');

/* v3.7.7: 统一从「规范页」读取 —— 站点存在多个同模板页面时，
 *   杜绝"后台在 A 页填字段、前台渲染 B 页 → 编辑与内容毫无关系" */
$lb_page_id = function_exists('hireai_ai_employees_page_id')
    ? hireai_ai_employees_page_id(get_the_ID())
    : 0;
$lb_pid     = $lb_page_id > 0 ? $lb_page_id : (get_the_ID() ?: false);

/* --------------------------------------------------------------------
 * 1. PAGE FIELDS  (Hero + sections + CTA)
 * -------------------------------------------------------------------- */
$hero_kicker     = hireai_employees_page_field('lookbook_hero_kicker',   $is_en ? 'The Atelier' : '数字工坊', $lb_pid);
$hero_title      = hireai_employees_page_field('lookbook_hero_title',    $is_en ? 'Elite Digital Solutions' : '精英数字解决方案', $lb_pid);
$hero_subtitle   = hireai_employees_page_field('lookbook_hero_subtitle', $is_en ? '"AI-led process, Human-delivered results."' : '"AI 主导流程，人类交付成果。"', $lb_pid);
$hero_image      = hireai_employees_page_image('lookbook_hero_image', '', $lb_pid);

$cta_kicker      = hireai_employees_page_field('employees_cta_kicker', $is_en ? 'Specialized Roles. Intelligent Collaboration.' : '专业分工，智能协作', $lb_pid);
$cta_heading     = hireai_employees_page_field('lookbook_cta_heading', $is_en ? 'Meet the AI Team Working Behind the Scenes.' : '认识幕后 AI 专业团队', $lb_pid);
$cta_sub         = hireai_employees_page_field('lookbook_cta_sub',     $is_en ? 'From creative work and content to branding and digital operations, our human experts and AI employees work together to help you achieve more.' : '从创意、内容到品牌与数字运营，让人工专家 + AI 员工协助您完成更多工作', $lb_pid);
/* v3.12.0: CTA 双按钮 — 主「联系我们」+ 次「为什么合作聘AI」→ /faq/#why-hireai */
$cta_btn         = hireai_employees_page_field('lookbook_cta_btn',     $is_en ? 'Explore Cases & Insights' : '了解案例&洞察', $lb_pid);
$cta_contact_url = hireai_employees_page_field('lookbook_cta_contact_url', $is_en ? '/en/cases-insights-2/' : '/zh/cases-insights/', $lb_pid);
$cta_btn2        = hireai_employees_page_field('lookbook_cta_link',    $is_en ? 'Talk to an Expert' : '与顾问交流', $lb_pid);
$cta_secondary_url = hireai_employees_page_field('lookbook_cta_url',   $is_en ? '/en/contact-2/' : '/zh/contact/', $lb_pid);

/* 员工行读取链：新编号字段 → 旧编号字段 → 旧 Pro Repeater meta → 兜底。 */
$raw_rows = hireai_ai_employee_rows($lb_pid, $is_en);

if (!function_exists('hireai_employee_intro_markup')) {
    function hireai_employee_intro_markup($intro)
    {
        $intro = trim((string) $intro);
        if ($intro === '') {
            return '';
        }

        $labels = ['核心能力', '性格', '服务范围', '擅长领域', '专业能力', 'Core Capabilities', 'Personality', 'Service Scope', 'Areas of Expertise', 'Strengths'];
        $label_pattern = implode('|', array_map(static function ($label) {
            return preg_quote($label, '/');
        }, $labels));

        $intro = preg_replace('/<br\s*\/?>/iu', "\n", $intro);
        $intro = wp_strip_all_tags($intro);
        $intro = preg_replace('/(?<!^)(?<![\p{L}\p{N}])(' . $label_pattern . ')(?![\p{L}\p{N}])/u', "\n" . '$1' . "\n", $intro);
        $blocks = preg_split('/\R+/u', trim((string) $intro));
        $html = '';
        $item_index = 0;
        $block_count = count($blocks);
        for ($block_index = 0; $block_index < $block_count; $block_index++) {
            $block = trim((string) $blocks[$block_index]);
            if ($block === '') {
                continue;
            }

            $label = '';
            if (preg_match('/^(' . implode('|', $labels) . ')\s*(?:[:：]\s*(.*))?$/us', $block, $matches)) {
                $label = $matches[1];
                if (isset($matches[2]) && trim((string) $matches[2]) !== '') {
                    $block = trim((string) $matches[2]);
                } elseif (isset($blocks[$block_index + 1])) {
                    $block_index++;
                    $block = trim((string) $blocks[$block_index]);
                }
            } elseif (in_array($block, $labels, true) && isset($blocks[$block_index + 1])) {
                $label = $block;
                $block_index++;
                $block = trim((string) $blocks[$block_index]);
            }

            $class = 'lb-row__desc-block';
            if ($label !== '') {
                $class .= ' lb-row__desc-block--labelled';
                if ($label === '性格' || strcasecmp($label, 'Personality') === 0) {
                    $class .= ' lb-row__desc-block--flush';
                }
            }
            $html .= '<p class="' . esc_attr($class) . '">';
            if ($label !== '') {
                $html .= '<span class="lb-row__desc-label">' . esc_html($label) . '</span>';
            }
            $html .= '<span class="lb-row__desc-text">' . esc_html($block) . '</span>';
            $html .= '</p>';
            $item_index++;
        }

        if ($item_index === 0) {
            return '<p class="lb-row__desc-block"><span class="lb-row__desc-text">' . esc_html($intro) . '</span></p>';
        }

        return $html;
    }
}

/* v3.4.0: fallback 数据兜底（两种语言的 ACF Repeater 都为空时） */
$lb_rows_from_fallback = false;
if (empty($raw_rows) && function_exists('lookbook_fallback_employees')) {
    $raw_rows = lookbook_fallback_employees();
    $lb_rows_from_fallback = true;
}

/* --------------------------------------------------------------------
 * 2.5 PAGINATION (v3.4.0) — 每页 5 个，超过自动加页
 *   URL query: ?emp_page=N (1-based)；超界自动 clamp 到 total_pages
 *   注：分页在前端 ALL/分类 filter tabs 之前，但 filter tabs 数据从 full raw_rows 提取，
 *       所以此处先 slice 渲染，再保留完整 raw_rows 供 filter 使用（filter 仍渲染全部）。
 *       当前实现：filter tabs 也只显示当前页可见分类（All + 当前页分类），因为同一分类
 *       可能跨页。但用户切 tab 时 JS 会过滤 hidden rows，无视觉问题。
 * -------------------------------------------------------------------- */
$total_rows    = count($raw_rows);
$per_page      = 5;
$current_page  = max(1, (int) ($_GET['emp_page'] ?? 1));
$total_pages   = max(1, (int) ceil($total_rows / $per_page));
if ($current_page > $total_pages) {
    $current_page = $total_pages;
}
$raw_rows = array_slice($raw_rows, ($current_page - 1) * $per_page, $per_page);

?>
<!-- ════════════════════════════════════════════════════════
     AI 数字员工 — Aurelian Luxury Lookbook
     ════════════════════════════════════════════════════════ -->
<style>
/* ── Page-scoped: section header + filter tabs + process timeline ── */
.lb-att {
    --lb-att-cream: #faf9f9;
    --lb-att-ink:   #1a1c1c;
    --lb-att-mid:   #444748;
    --lb-att-gold:  #775a19;
    --lb-att-goldl: #e9c176;
    --lb-att-line:  rgba(196, 199, 199, 0.5);
    --lb-desc-base: 14.4px;
    --lb-desc-cap: 17.28px;
    --lb-row-block-height: clamp(420px, 30vw, 470px);
    /* v3.0.8 (Bug B): section gap 160-200px（hireaipeople.txt 规范）
     *   之前 page-ai-employees.php 的 .lb-hero/.lb-container/.lb-cta padding-block
     *   仅 64-120px → section 之间没间隙 */
    --gap: clamp(160px, 18vw, 200px);
    background: var(--lb-att-cream);
}

.lb-att--en {
    --lb-desc-base: 12.8px;
    --lb-desc-cap: 15.36px;
}

/* Hero */
/* v3.5.7: 移除 italic（font-weight:700 + 非斜体 + 香槟金渐变）— Sasha brief 2026-09-01 */
.lb-att .lb-hero__title {
    background: linear-gradient(135deg, #775a19 0%, #fed488 50%, #775a19 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    color: transparent;
    font-style: normal;
}
.lb-att .lb-hero {
    position: relative;
    overflow: hidden;
    max-width: 1200px;
    margin-inline: auto;
}
.lb-att .lb-hero > :not(.lb-hero__bg) {
    position: relative;
    z-index: 1;
}
.lb-att .lb-hero__bg {
    position: absolute;
    inset: 0;
    z-index: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    opacity: 0.26;
    pointer-events: none;
}
.lb-att .lb-hero__kicker {
    font-size: 11px;
    letter-spacing: 0.3em;
    margin-bottom: 12px;
}
.lb-att .lb-hero__title {
    font-size: clamp(32px, 5vw, 56px);
    font-weight: 600;
    margin-bottom: 20px;
}
.lb-att .lb-hero__subtitle {
    font-size: clamp(14px, 1.2vw, 16px);
    color: var(--lb-att-mid);
}

/* Section divider */
.lb-att__rule {
    display: block;
    width: 56px;
    height: 1px;
    margin: 32px auto;
    background: linear-gradient(90deg, transparent, var(--lb-att-gold), transparent);
}

/* Section module head — divider-style */
.lb-att-head {
    text-align: center;
    margin: 0 auto clamp(28px, 4vw, 48px);
    max-width: 720px;
}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing) — was 0.3em (way too wide); font uses Montserrat */
.lb-att-head__kicker {
    display: block;
    font-family: var(--font-label, 'Montserrat', 'Inter'), sans-serif;
    font-size: var(--fs-label, 12px);
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--lb-att-gold);
    margin-bottom: 16px;
}
.lb-att-head__title {
    font-family: var(--font-serif, 'Playfair Display'), Georgia, serif;
    font-size: clamp(28px, 4vw, 40px);
    font-weight: 600;
    line-height: 1.2;
    color: var(--lb-att-ink);
    margin: 0;
}

/* Filter tabs */
.lb-att-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
    margin: 0 auto clamp(40px, 6vw, 64px);
    max-width: 980px;
}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing) — was 0.14em; font uses Montserrat */
.lb-att-tab {
    font-family: var(--font-label, 'Montserrat', 'Inter'), sans-serif;
    font-size: var(--fs-label, 12px);
    font-weight: 500;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    padding: 10px 22px;
    border: 1px solid var(--lb-att-line);
    border-radius: 999px;
    background: rgba(255,255,255,0.6);
    color: var(--lb-att-mid);
    cursor: pointer;
    transition: all 0.3s var(--lb-ease, cubic-bezier(0.22,1,0.36,1));
    text-decoration: none;
}
.lb-att-tab:hover {
    color: var(--lb-att-ink);
    border-color: var(--lb-att-gold);
}
.lb-att-tab.is-active {
    background: var(--lb-att-ink);
    border-color: var(--lb-att-ink);
    color: #fff;
}

/* Rows wrapper (just to scope the JS filter) */
.lb-att-rows { display: flex; flex-direction: column; gap: var(--gap, clamp(160px, 18vw, 200px)); }
.lb-att-rows > .lb-row { transition: opacity 0.4s ease; }
.lb-att-rows.is-filtering > .lb-row.is-hidden {
    opacity: 0;
    transform: scale(0.98);
    pointer-events: none;
    max-height: 0;
    margin: 0;
    padding: 0;
    overflow: hidden;
    border: 0;
}
@media (prefers-reduced-motion: reduce) {
    .lb-att-rows > .lb-row { transition: none; }
}

/* Process timeline (3 steps) */
.lb-att-process {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
    counter-reset: lb-step;
}
/* v3.0.6: border-radius 4px (hireaipeople.txt 卡片圆角 0或4px) — was 12px */
.lb-att-step {
    position: relative;
    padding: 56px 28px 32px;
    border: 1px solid var(--lb-att-line);
    border-radius: 4px;
    background: rgba(255,255,255,0.7);
    -webkit-backdrop-filter: blur(10px);
    backdrop-filter: blur(10px);
    text-align: center;
}
.lb-att-step::before {
    counter-increment: lb-step;
    content: counter(lb-step, decimal-leading-zero);
    position: absolute;
    top: -18px;
    left: 50%;
    transform: translateX(-50%);
    min-width: 56px;
    padding: 6px 14px;
    background: var(--lb-att-cream);
    border: 1px solid var(--lb-att-gold);
    border-radius: 999px;
    color: var(--lb-att-gold);
    font-family: var(--font-serif, 'Playfair Display'), Georgia, serif;
    font-size: 14px;
    font-weight: 600;
    /* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing) — was 0.18em */
    letter-spacing: 0.1em;
}
.lb-att-step__title {
    font-family: var(--font-serif, 'Playfair Display'), Georgia, serif;
    font-size: 22px;
    font-weight: 600;
    line-height: 1.2;
    margin: 0 0 12px;
    color: var(--lb-att-ink);
}
.lb-att-step__desc {
    font-family: var(--font-body, 'Inter'), sans-serif;
    font-size: 15px;
    line-height: 1.6;
    color: var(--lb-att-mid);
    margin: 0;
}

/* v3.7.6: 恢复的筛选区 + 服务流程区容器 */
.lb-att-filtersec { padding: 0 var(--side, 24px); margin-bottom: clamp(56px, 8vw, 96px); }
.lb-att-processsec { max-width: 1280px; margin: 0 auto; padding: clamp(60px, 8vw, 120px) var(--side, 24px) 0; }
.lb-att-process__note { margin: 28px 0 0; text-align: center; font-family: var(--font-body, 'Inter'), sans-serif; font-size: 15px; line-height: 1.6; color: var(--lb-att-mid); }

/* Responsive overrides */
@media (max-width: 960px) {
    .lb-att-process { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 540px) {
    .lb-att-process { grid-template-columns: 1fr; }
    .lb-att-tab { padding: 8px 16px; font-size: 11px; }
}

/* v3.0.8 (Bug B): section gap 160-200px（覆盖 style.css 默认 64-120px）
 * v3.5.7-p6: Hero 下 margin-bottom 砍半（用户反馈线条下还有大空白）
 * v3.5.7-p7: 再砍半（用户截图手机端还有大空白 80-100px） */
.lb-att .lb-hero {
    padding: 24px 24px 20px;
    margin-bottom: 40px;
}
.lb-att .lb-container {
    padding-bottom: var(--gap, clamp(160px, 18vw, 200px));
    gap: var(--gap, clamp(160px, 18vw, 200px));
}
.lb-att .lb-cta {
    padding-block: var(--gap, clamp(160px, 18vw, 200px)) clamp(80px, 10vw, 120px);
    background: transparent;
    border-top: 1px solid var(--lb-att-line);
    border-bottom: 1px solid var(--lb-att-line);
}

/* CTA tweaks: keep on cream background, not surface-low
   v3.0.8: .lb-cta__heading 保留 italic（Stitch 设计稿允许 display 用 italic） */
.lb-att .lb-cta__heading,
.lb-att .lb-cta__heading span {
    font-style: italic;
    background: linear-gradient(135deg, #775a19 0%, #fed488 50%, #775a19 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
    color: transparent;
}

/* v3.7.27: Employee introductions need editorial breathing room while the
   long-form copy keeps the page's gold-and-charcoal hierarchy readable. */
.lb-att .lb-row__title {
    margin-bottom: clamp(16px, 2vw, 24px);
}

.lb-att .lb-row__desc {
    display: grid;
    gap: clamp(10px, 1.2vw, 16px);
    max-width: 56ch;
    margin-bottom: clamp(24px, 3vw, 36px);
    font-size: var(--lb-desc-base);
    line-height: 1.7;
}

.lb-att .lb-row__desc-block {
    margin: 0;
    color: #535757;
}

.lb-att .lb-row__desc-block:first-child {
    color: var(--lb-att-mid, #444748);
}

.lb-att .lb-row__desc-label {
    display: block;
    margin-bottom: 8px;
    font-family: var(--font-label, 'Inter'), sans-serif;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--lb-att-gold, #775a19);
}

.lb-att .lb-row__desc-block--labelled {
    margin-top: clamp(6px, 0.8vw, 10px);
    padding-top: clamp(12px, 1.6vw, 18px);
    border-top: 1px solid rgba(119, 90, 25, 0.16);
}

.lb-att .lb-btn {
    transition: color 0.35s var(--lb-ease, cubic-bezier(0.22, 1, 0.36, 1)), background-color 0.35s var(--lb-ease, cubic-bezier(0.22, 1, 0.36, 1)), border-color 0.35s var(--lb-ease, cubic-bezier(0.22, 1, 0.36, 1)), box-shadow 0.35s var(--lb-ease, cubic-bezier(0.22, 1, 0.36, 1)), transform 0.35s var(--lb-ease, cubic-bezier(0.22, 1, 0.36, 1));
}

.lb-att .lb-btn--primary:hover {
    background: linear-gradient(135deg, #775a19 0%, #a6842d 50%, #775a19 100%);
    box-shadow: 0 14px 30px rgba(119, 90, 25, 0.22), inset 0 0 0 1px rgba(233, 193, 118, 0.38);
}

.lb-att .lb-btn--outline:hover {
    background: linear-gradient(135deg, rgba(119, 90, 25, 0.08) 0%, rgba(233, 193, 118, 0.18) 100%);
    border-color: #775a19;
    box-shadow: 0 12px 26px rgba(119, 90, 25, 0.14), inset 0 0 0 1px rgba(233, 193, 118, 0.24);
    color: #775a19;
}

/* v3.12.0: 列表卡片「主按钮 + 案例&洞察」并排
   v3.13.1: 两按钮等宽等高、同一行；英文长文案白空间不换行 */
.lb-att .lb-row__actions {
    display: flex;
    flex-wrap: nowrap;
    align-items: stretch;
    gap: 16px;
    margin-top: 20px;
}
.lb-att .lb-row__actions > .lb-btn {
    flex: 1 1 0;
    min-width: 0;
    justify-content: center;
    text-align: center;
    white-space: nowrap;
    min-height: 52px;
    padding: 14px 12px;
    font-size: clamp(11px, 1.15vw, 12px);
    letter-spacing: 0.04em;
}
.lb-att .lb-row__actions > .lb-btn--primary { border: 1px solid transparent; }

.lb-att .lb-cta__heading {
    margin-bottom: clamp(24px, 3vw, 36px);
}

.lb-att .lb-cta__kicker {
    display: block;
    margin-bottom: 16px;
    color: #775a19;
    font-family: var(--font-label, Inter), sans-serif;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .16em;
    text-transform: uppercase;
}

.lb-att .lb-cta__sub {
    max-width: 58ch;
    margin: 0 auto clamp(36px, 5vw, 56px);
    line-height: 1.8;
    color: #535757;
}

.lb-att .lb-cta__actions {
    gap: clamp(18px, 2.5vw, 28px);
}

@media (min-width: 769px) {
    .lb-att .lb-row__desc {
        font-size: min(var(--lb-desc-cap), calc(var(--lb-desc-base) + max(0px, 100vw - 1440px) * 0.0015));
    }

    .lb-att .lb-row {
        align-items: center;
        gap: clamp(28px, 2.5vw, 40px);
    }

    .lb-att .lb-row__media {
        display: flex;
    }

    .lb-att .lb-row__image {
        height: var(--lb-row-block-height);
        aspect-ratio: auto;
        object-fit: cover;
    }

    .lb-att .lb-row__text {
        min-height: var(--lb-row-block-height);
        padding-left: clamp(12px, 1.5vw, 28px);
    }

    .lb-att .lb-row--reverse .lb-row__text {
        padding-right: clamp(12px, 1.5vw, 28px);
    }

    .lb-att .lb-row__desc-block--labelled {
        display: grid;
        grid-template-columns: minmax(84px, auto) minmax(0, 1fr);
        column-gap: 14px;
    }

    .lb-att .lb-row__desc-label {
        margin-bottom: 0;
        padding-top: 5px;
    }

    .lb-att .lb-row__desc-block--labelled.lb-row__desc-block--flush {
        grid-template-columns: minmax(0, 1fr);
        column-gap: 0;
    }

    .lb-att .lb-row__desc-block--flush .lb-row__desc-label {
        margin-bottom: 6px;
    }
}

@media (max-width: 768px) {
    .lb-att .lb-row__title {
        margin-bottom: 16px;
    }

    .lb-att .lb-row__desc {
        max-width: none;
        gap: 12px;
        margin-bottom: 24px;
        font-size: 15px;
        line-height: 1.72;
    }

    .lb-att .lb-row__desc-block--labelled {
        margin-top: 4px;
        padding-top: 14px;
    }

}

/* v3.13.1: 卡片文字列在平板宽度仅约 250-300px，双按钮并排会溢出，
   因此列表按钮组在 ≤900px 堆叠；桌面保持同一行等宽。 */
@media (max-width: 900px) {
    .lb-att .lb-row__actions {
        flex-direction: column;
        align-items: stretch;
    }
    .lb-att .lb-row__actions .lb-btn {
        width: 100%;
        flex: 0 0 auto;
    }
}
</style>

<div class="site-main lb-main lb-att<?php echo $is_en ? ' lb-att--en' : ''; ?>" id="content">

    <!-- ─────────── Hero ─────────── -->
    <section class="hireai-page-hero">
        <?php if ($hero_image !== '') : ?>
            <?php
            echo hireai_image_tag([
                'src'           => $hero_image,
                'alt'           => '',
                'class'         => 'hireai-page-hero__background',
                'sizes'         => '100vw',
                'loading'       => 'eager',
                'fetchpriority' => 'high',
                'decoding'      => 'async',
            ]);
            ?>
        <?php endif; ?>
        <span class="kicker"><?php echo esc_html($hero_kicker); ?></span>
        <h1><?php echo esc_html($hero_title); ?></h1>
        <p><?php echo esc_html($hero_subtitle); ?></p>
        <div style="width:1px;height:40px;background:linear-gradient(180deg,#775a19,transparent);margin:20px auto 0"></div>
    </section>

    <div class="lb-container">
        <!-- ─────────── Employee Rows ─────────── -->
        <div class="lb-att-rows" id="lb-att-rows">
            <?php
            $index = 0;
            foreach ($raw_rows as $row) :
                $index++;
                $img_url = !empty($row['image'])
                    ? (strpos($row['image'], 'http') === 0 ? $row['image'] : get_stylesheet_directory_uri() . '/assets/img/' . ltrim($row['image'], '/'))
                    : get_stylesheet_directory_uri() . '/assets/img/lookbook/service-' . min($index, 5) . '.png';
                $kicker = trim((string) ($row['kicker'] ?? ''));
                $cat    = $kicker !== '' ? $kicker : 'all';
                $style  = ($index % 2 === 0) ? 'outline' : 'primary';
                $num    = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            ?>
                <article class="lb-row <?php echo $index % 2 === 0 ? 'lb-row--reverse' : ''; ?>"
                         data-lb-reveal
                         data-category="<?php echo esc_attr($cat); ?>">
                    <div class="lb-row__media">
                        <div class="lb-row__border" aria-hidden="true"></div>
                        <?php
                        echo hireai_image_tag([
                            'src'      => $img_url,
                            'alt'      => trim((string) ($row['image_alt'] ?? '')) !== '' ? $row['image_alt'] : ($row['title'] ?? ''),
                            'class'    => 'lb-row__image',
                            'sizes'    => '(max-width: 782px) 100vw, 50vw',
                            'loading'  => 'lazy',
                            'decoding' => 'async',
                        ]);
                        ?>
                    </div>
                    <div class="lb-row__text">
                        <p class="lb-row__kicker">
                            <span><?php echo esc_html($num); ?></span>
                            <span aria-hidden="true"> / </span>
                            <span><?php echo esc_html($kicker); ?></span>
                        </p>
                        <h2 class="lb-row__title"><?php echo esc_html($row['title'] ?? ''); ?></h2>
                        <div class="lb-row__desc"><?php echo hireai_employee_intro_markup($row['desc'] ?? ''); ?></div>
                        <?php
                        $row_scene_url = function_exists('hireai_employee_scene_by_url')
                            ? hireai_case_scene_link(hireai_employee_scene_by_url($row['url'] ?? '', $row['title'] ?? ''))
                            : '';
                        ?>
                        <div class="lb-row__actions">
                            <a class="lb-btn <?php echo $style === 'outline' ? 'lb-btn--outline' : 'lb-btn--primary'; ?>"
                               href="<?php echo esc_url($row['url'] ?? hireai_localized_url(home_url('/contact/'))); ?>">
                                <?php echo esc_html($row['button'] ?? ''); ?>
                            </a>
                            <?php if ($row_scene_url !== '') : ?>
                            <a class="lb-btn lb-btn--outline lb-btn--scene"
                               href="<?php echo esc_url($row_scene_url); ?>">
                                <?php echo esc_html( $is_en ? 'Cases & Insights' : '案例&洞察' ); ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- ─────────── Employee Rows Pagination (v3.4.0) ─────────── -->
        <?php if ($total_pages > 1):
            $base_url = hireai_localized_url(remove_query_arg(['emp_page', 'lang']));
        ?>
            <nav class="lb-att-pagination" aria-label="<?php echo esc_attr(hireai_employees_page_field('lookbook_pagination_label', $is_en ? 'Employee pagination' : '员工分页', $lb_pid)); ?>">
                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <a class="lb-att-pagination__btn <?php echo $p === $current_page ? 'is-active' : ''; ?>"
                           href="<?php echo esc_url(add_query_arg('emp_page', $p, $base_url)); ?>"
                           aria-current="<?php echo $p === $current_page ? 'page' : 'false'; ?>">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>

    <!-- ─────────── 服务流程：复用后台第 4 步字段承载现在的第 3 步 ─────────── -->
    <?php
    $lb_process_d = [
        1 => ['t' => $is_en ? 'Discovery'   : '需求洞察', 'd' => $is_en ? 'Our consultants map your business context and KPIs.' : '我们的顾问与您一起梳理业务场景与核心指标。'],
        2 => ['t' => $is_en ? 'Curation'    : '方案设计', 'd' => $is_en ? 'Pick an archetype from our atelier and weave in your brand DNA.' : '从精品模板库中挑选角色底座，并融入品牌基因。'],
        4 => ['t' => $is_en ? 'Co-pilot'    : '上线陪跑', 'd' => $is_en ? 'After deployment, your dedicated concierge reviews and iterates monthly.' : '交付上线后由专属管家持续陪跑，按月复盘迭代。'],
    ];
    ?>
    <section class="lb-att-processsec">
        <div class="lb-att-head">
            <span class="lb-att-head__kicker"><?php echo esc_html(hireai_employees_page_field('lookbook_process_kicker', $is_en ? 'OUR PROCESS' : '服务流程', $lb_pid)); ?></span>
            <?php
            $lb_process_title = hireai_employees_page_field('lookbook_process_title', $is_en ? 'Three steps from discovery to deployment.' : '从了解到上线，三步即可拥有专属数字员工。', $lb_pid);
            if (in_array($lb_process_title, ['Four steps from discovery to deployment.', '从了解到上线，四步即可拥有专属数字员工。'], true)) {
                $lb_process_title = $is_en ? 'Three steps from discovery to deployment.' : '从了解到上线，三步即可拥有专属数字员工。';
            }
            ?>
            <h2 class="lb-att-head__title"><?php echo esc_html($lb_process_title); ?></h2>
        </div>
        <div class="lb-att-process">
            <?php foreach ([1, 2, 4] as $lb_i) : ?>
                <div class="lb-att-step">
                    <h3 class="lb-att-step__title"><?php echo esc_html(hireai_employees_page_field("lookbook_process_step{$lb_i}_title", $lb_process_d[$lb_i]['t'], $lb_pid)); ?></h3>
                    <p class="lb-att-step__desc"><?php echo esc_html(hireai_employees_page_field("lookbook_process_step{$lb_i}_desc", $lb_process_d[$lb_i]['d'], $lb_pid)); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <?php $lb_process_note = hireai_employees_page_field('lookbook_process_note', $is_en ? 'Average delivery in 4–6 weeks, with a dedicated concierge throughout.' : '平均 4–6 周即可交付；全程由资深管家陪跑。', $lb_pid); ?>
        <?php if ($lb_process_note !== '') : ?>
            <p class="lb-att-process__note"><?php echo esc_html($lb_process_note); ?></p>
        <?php endif; ?>
    </section>

    <!-- ─────────── CTA ─────────── -->
    <section class="lb-cta">
        <div class="lb-cta__inner">
            <?php if ($cta_kicker !== '') : ?>
                <span class="lb-cta__kicker"><?php echo esc_html($cta_kicker); ?></span>
            <?php endif; ?>
            <h2 class="lb-cta__heading"><?php echo esc_html($cta_heading); ?></h2>
            <p class="lb-cta__sub"><?php echo esc_html($cta_sub); ?></p>
            <div class="lb-cta__actions">
                <a class="lb-btn lb-btn--primary" href="<?php echo esc_url(hireai_localized_url($cta_contact_url)); ?>">
                    <?php echo esc_html($cta_btn); ?>
                </a>
                <a class="lb-btn lb-btn--outline" href="<?php echo esc_url(hireai_localized_url($cta_secondary_url)); ?>">
                    <?php echo esc_html($cta_btn2); ?>
                </a>
            </div>
        </div>
    </section>
</div><!-- /.lb-main -->

<!-- ────────────── Tiny progressive JS: reveal-on-scroll ────────────── -->
<script>
(function () {
    'use strict';
    /* Reveal-on-scroll (lightweight) */
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) {
                    e.target.classList.add('is-visible');
                    io.unobserve(e.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        document.querySelectorAll('[data-lb-reveal]').forEach(function (el) { io.observe(el); });
    } else {
        document.querySelectorAll('[data-lb-reveal]').forEach(function (el) { el.classList.add('is-visible'); });
    }

})();
</script>

<?php get_footer(); ?>
