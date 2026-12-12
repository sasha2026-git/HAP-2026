<?php if (!defined('ABSPATH')) exit;
/**
 * Template Name: 案例与洞察 (杂志版)
 * Description: 杂志排版风格的案例展示与洞察页面（v3.5.5：v2.2.6 视觉 + ACF 集成）
 *
 * - 视觉排版严格对齐 v2.2.6（227 行精简硬编码版）
 * - 数据源：ACF（group_page_cases_insights 字段），缺失时回退到 v2.2.6 硬编码默认
 * - 双语：每个字符串都通过 hireai_field_lang 后台可编辑；hero 按当前页面语言服务端只输出一侧，
 *   其余区块继续输出 .zh / .en 两个 span，由 CSS/JS 切换可见性
 */

get_header();

$ci_page_id = get_the_ID();

/* ── 语言检测 ─────────────────────────────────────────── */
$ci_lang = function_exists('hireai_lang_suffix') ? (hireai_lang_suffix() === '_en' ? 'en' : 'zh') : 'zh';

/* ── v3.12.0 场景筛选参数（URL query，服务端筛选） ─────────────
 *   ?scene=<slug>  场景；非法值不查询，直接走友好空状态
 *   ?ci_case_page / ?ci_insights_page  两个区块各自分页
 *   分页链接会保留 scene 与另一区块的页码，翻页不丢筛选 */
$ci_scene_raw     = isset($_GET['scene']) ? sanitize_key(wp_unslash($_GET['scene'])) : '';
$ci_scene         = function_exists('hireai_case_scene_valid') && hireai_case_scene_valid($ci_scene_raw) ? $ci_scene_raw : '';
$ci_scene_invalid = ($ci_scene_raw !== '' && $ci_scene === '');
$ci_case_paged    = max(1, (int) (isset($_GET['ci_case_page']) ? $_GET['ci_case_page'] : 1));
$ci_ins_paged     = max(1, (int) (isset($_GET['ci_insights_page']) ? $_GET['ci_insights_page'] : 1));
$ci_case_per      = 4;
$ci_ins_per       = 3;
$ci_scene_counts  = function_exists('hireai_case_scene_counts') ? (array) hireai_case_scene_counts() : [];
$ci_case_trace    = [];
$ci_art_trace     = [];
$ci_scene_has_data = (bool) array_filter($ci_scene_counts);
$ci_scene_label   = ($ci_scene !== '' && function_exists('hireai_case_scene_label'))
    ? (string) hireai_case_scene_label($ci_scene, $ci_lang)
    : '';
$ci_page_url      = function_exists('hireai_cases_insights_page_url')
    ? hireai_cases_insights_page_url($ci_lang)
    : home_url('/cases-insights/');

/**
 * 生成保留筛选与另一区块页码的分页链接。
 * $overrides 传 ci_case_page / ci_insights_page / scene；传 null 或 1 时移除该参数。
 */
$ci_filter_url = function (array $overrides = []) use ($ci_scene, $ci_case_paged, $ci_ins_paged, $ci_page_url) {
    $args = [];
    if ($ci_scene !== '') {
        $args['scene'] = $ci_scene;
    }
    if ($ci_case_paged > 1) {
        $args['ci_case_page'] = $ci_case_paged;
    }
    if ($ci_ins_paged > 1) {
        $args['ci_insights_page'] = $ci_ins_paged;
    }
    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '' || $value === 1 || (is_int($value) && $value <= 0)) {
            unset($args[$key]);
        } else {
            $args[$key] = $value;
        }
    }
    return add_query_arg($args, $ci_page_url);
};

/**
 * 强制读取指定语言的 ACF 字段值（不受当前 $ci_lang 影响）
 * 用法：$ci_field_lang('ci_hero_kicker', $zh_default, $en_default, 'zh')
 */
$ci_field_lang_force = function ($name, $zh_default, $en_default, $lang, $pid = null) use ($ci_page_id) {
    $def = ($lang === 'en') ? $en_default : $zh_default;
    /* v3.7.5 fix: 部分调用方传入的字段名已带 _zh/_en 后缀，旧代码会再拼一次
     * 后缀（如 ci_consult_btn_zh → ci_consult_btn_zh_zh），永远读不到注册字段，
     * 页面一直显示硬编码默认值 —— 这里统一剥离末尾后缀再读取 */
    $base = preg_replace('/_(zh|en)$/i', '', (string) $name);
    if (function_exists('hireai_field_lang')) {
        return hireai_field_lang($base, $lang, $def, $pid ? (int) $pid : $ci_page_id);
    }
    return $def;
};

/**
 * 读取 ACF 双语字段（按当前 $ci_lang 自动选 zh/en）
 * 用法：$ci_field('ci_hero_kicker', $zh_default, $en_default)
 */
$ci_field = function ($name, $zh_default, $en_default) use ($ci_lang, $ci_field_lang_force) {
    return $ci_field_lang_force($name, $zh_default, $en_default, $ci_lang);
};

/**
 * 渲染 .zh / .en 双语 span 块（保留 v2.2.6 的 CSS 切换模式）
 * - 默认隐藏 .en（与 v2.2.6 一致）；JS applyClientLang 会根据 cookie 切换
 * - 自动从 ACF 取 zh 和 en 两侧的值
 * - 传入 $force_lang 时只输出当前页面语言的一侧（hero 使用，避免英文页出现中文或双语重复）
 */
$ci_bi = function ($name, $zh_default, $en_default, $force_lang = '') use ($ci_field_lang_force) {
    if (in_array($force_lang, ['zh', 'en'], true)) {
        $value = (string) $ci_field_lang_force($name, $zh_default, $en_default, $force_lang);
        return $value === '' ? '' : '<span class="' . $force_lang . '">' . esc_html($value) . '</span>';
    }

    $zh = (string) $ci_field_lang_force($name, $zh_default, $en_default, 'zh');
    $en = (string) $ci_field_lang_force($name, $zh_default, $en_default, 'en');
    if ($zh === '' && $en === '') {
        return '';
    }
    return '<span class="zh">' . esc_html($zh) . '</span>'
         . '<span class="en" style="display:none">' . esc_html($en) . '</span>';
};

/**
 * 渲染 .zh / .en 双语 span 块（直接传值，不再读 ACF）
 */
$ci_bi_raw = function ($zh, $en) {
    $zh = (string) $zh;
    $en = (string) $en;
    if ($zh === '' && $en === '') {
        return '';
    }
    return '<span class="zh">' . esc_html($zh) . '</span>'
         . '<span class="en" style="display:none">' . esc_html($en) . '</span>';
};

/**
 * 取一个 ACF 图片字段（zh/en），缺省回退到内置默认 URL
 */
$ci_img = function ($name, $default) use ($ci_lang, $ci_page_id) {
    if (function_exists('hireai_image_lang')) {
        $u = hireai_image_lang($name, $ci_lang, $default, $ci_page_id);
        return $u !== '' ? $u : $default;
    }
    return $default;
};

/* ── 默认值（对齐 v2.2.6 视觉 / 排版） ────────────────────────── */
$DEF_IMG_C1 = get_stylesheet_directory_uri() . '/assets/img/defaults/case-1.jpg';
$DEF_IMG_C2 = get_stylesheet_directory_uri() . '/assets/img/defaults/case-2.jpg';
$DEF_IMG_C3 = get_stylesheet_directory_uri() . '/assets/img/defaults/case-3.jpg';
$DEF_IMG_C4 = get_stylesheet_directory_uri() . '/assets/img/defaults/case-4.jpg';
?>

<style>

*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--gold:#775a19;--gold-l:#e9c176;--txt:#1a1c1c;--txt-v:#444748;--out-v:#c4c7c7;--bg:#faf9f9;--bg-s:#f4f3f3;--dark:#1b1c19;--fd:'Playfair Display',serif;--fb:'Inter',sans-serif;--f-body:var(--fb)}
body{font-family:var(--fb);background:var(--bg);color:var(--txt);-webkit-font-smoothing:antialiased}


.hero{
  display:block !important;
  min-height:auto !important;
  padding:24px 24px 60px !important;
  max-width:1200px !important;
  margin:0 auto !important;
  background:#faf9f9 !important;
  border-radius:0 !important;
  text-align:center !important;
  align-items:unset !important;
  position:relative !important;
}
.hero h1{color:#1a1c1c !important;margin-bottom:12px !important}
.hero p{color:#444748}
.hero span.kicker{
  font-size:11px !important;
  font-weight:600 !important;
  letter-spacing:.3em !important;
  text-transform:uppercase !important;
  color:#775a19 !important;
  display:block !important;
  margin-bottom:12px !important;
  text-align:center !important;
  margin-left:auto !important;
  margin-right:auto !important;
}
/* ★ v3.5.7 Hero 加粗非斜体规范：font-weight:600 + 香槟金渐变（#775a19 → #fed488 → #775a19），font-style:normal（移除 italic） */
.hero h1{font-family:var(--fd);font-size:clamp(32px,5vw,56px);font-weight:600;line-height:1.1;margin:0 0 20px}
.hero h1{background:linear-gradient(135deg,#775a19 0%,#fed488 50%,#775a19 100%);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;font-style:normal}
.hero p{font-size:clamp(14px,1.2vw,16px) !important;line-height:1.6 !important;color:var(--txt-v) !important;margin:0 auto !important}

.cases{max-width:1200px;margin:0 auto;padding:0 24px 40px}
.sec-hdr{margin-bottom:40px}
/* ★ v3.5.5 修复：.sec-hdr h2 与 .insights-hdr h2 完全一致（字号/字重/letter-spacing/颜色/上下 padding） */
.sec-hdr h2,.insights-hdr h2{font-family:var(--fd);font-size:32px;font-weight:600;letter-spacing:0;margin:0 0 12px;line-height:1.2}
.sec-hdr__line{height:4px;width:48px;background:var(--gold);margin-top:10px}

/* ── v3.12.0 场景筛选（单下拉，URL query 服务端筛选） ── */
.ci-filter{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 28px}
.ci-filter__label{font-size:11px;font-weight:600;letter-spacing:.22em;text-transform:uppercase;color:var(--txt-v)}
.ci-filter__select{
  appearance:none;-webkit-appearance:none;
  min-width:240px;max-width:100%;
  padding:11px 44px 11px 16px;
  font-family:var(--f-body);font-size:14px;color:var(--txt);
  background:transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23775a19' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E") no-repeat right 16px center;
  border:1px solid rgba(119,90,25,.35);border-radius:10px;
  cursor:pointer;transition:border-color .25s,box-shadow .25s;
}
.ci-filter__select:hover,.ci-filter__select:focus{
  border-color:var(--gold);box-shadow:0 0 0 3px rgba(233,193,118,.18);outline:none;
}
.ci-filter__submit{
  padding:11px 22px;border:1px solid var(--gold);border-radius:10px;
  background:var(--gold);color:#fff;font-family:var(--f-body);font-size:13px;font-weight:600;cursor:pointer;
}
.ci-filter__active{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:0 0 28px}
.ci-filter__badge{font-size:13px;color:var(--txt-v)}
.ci-filter__badge b{color:var(--gold);font-weight:600}
.ci-filter__clear{font-size:13px;font-weight:600;color:var(--gold);text-decoration:underline;text-underline-offset:3px}
.ci-filter__clear:hover{color:#5c4613}

/* 空状态 */
.ci-empty{
  max-width:720px;margin:0 auto;padding:48px 24px;text-align:center;
  background:var(--bg-s);border:1px solid rgba(119,90,25,.18);border-radius:12px;
}
.ci-empty h3{font-family:var(--fd);font-size:22px;margin:0 0 10px;color:var(--txt)}
.ci-empty p{font-size:14px;line-height:1.7;color:var(--txt-v);margin:0 0 18px}
.ci-empty .ci-filter__clear{display:inline-block}
.ci-empty-wrap{padding:0 24px 40px}

.cases-grid{display:grid;grid-template-columns:repeat(12,1fr);gap:20px;align-items:start}
.case{position:relative;overflow:hidden;border-radius:12px}
.case__media{position:relative;overflow:hidden;border-radius:12px}
.case__img{width:90%;display:block;object-fit:cover;transition:transform .7s;margin:0 auto}
.case:hover .case__img{transform:scale(1.05)}
.case__badge{position:absolute;padding:6px 16px;background:rgba(249,248,243,.7);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);border:1px solid rgba(119,90,25,.2);border-radius:9999px;font-size:12px;font-weight:600;color:var(--gold);letter-spacing:.05em;white-space:nowrap;z-index:2}
.badge-tr{top:20px;right:20px}
.badge-bl{bottom:20px;left:20px}
.badge-tl{top:20px;left:20px}
.badge-br{bottom:20px;right:20px}
.case__body{width:90%;margin-inline:auto;padding:20px 0 0}
.case__body h3{font-family:var(--fd);font-size:20px;margin:0 0 6px}
.case__body p{font-size:14px;line-height:1.5;color:var(--txt-v)}
/* v3.7.16: block inherited Elementor link colors for every case-card state. */
html body .case,html body .case:link,html body .case:visited,html body .case:hover,html body .case:active,html body .case:focus-visible{color:var(--txt)}
html body .case__body h3,html body .case:hover .case__body h3{color:var(--txt);-webkit-text-fill-color:var(--txt)}
html body .case__body p,html body .case:hover .case__body p,html body .case:active .case__body p,html body .case:focus-visible .case__body p{color:var(--txt-v);-webkit-text-fill-color:var(--txt-v)}
html body .case__badge,html body .case:hover .case__badge,html body .case:active .case__badge,html body .case:focus-visible .case__badge{color:var(--gold);-webkit-text-fill-color:var(--gold)}
html body .case__cta,html body .case:hover .case__cta,html body .case:active .case__cta,html body .case:focus-visible .case__cta{color:var(--gold);-webkit-text-fill-color:var(--gold)}

/* ★ Grid 列跨度（v2.2.6 原版） */
.case-1{grid-column: span 8}
.case-1 .case__img{aspect-ratio:16/9}
.case-2{grid-column: span 4;margin-top:128px}
.case-2 .case__img{aspect-ratio:3/4}
.case-3{grid-column: span 6}
.case-3 .case__img{aspect-ratio:1/1}
.case-4{grid-column: span 6;margin-top:96px}
.case-4 .case__img{aspect-ratio:4/5}

/* v3.12.0 场景筛选后卡片数量不足 4 张时的布局修正 */
.cases-grid--single .case-1{grid-column:span 12;justify-self:center;width:100%;max-width:820px}
.cases-grid--compact .case-2,.cases-grid--compact .case-4{margin-top:0}

.pagi{display:flex;justify-content:center;gap:8px;padding:24px 0}
.pagi__dot{width:8px;height:8px;border-radius:50%;border:1px solid var(--out-v);background:transparent;cursor:pointer;padding:0;transition:all .3s}
.pagi__dot.on{background:var(--gold);border-color:var(--gold)}
.pagi__btn{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border:1px solid rgba(119,90,25,.35);border-radius:9999px;font-family:var(--f-body);font-size:13px;font-weight:600;color:var(--gold);text-decoration:none;transition:all .3s;background:transparent}
.pagi__btn:hover{border-color:var(--gold);background:rgba(233,193,118,.14);color:var(--gold)}
.pagi__btn[aria-disabled="true"]{opacity:.4;pointer-events:none}
.pagi__status{font-size:12px;letter-spacing:.08em;color:var(--txt-v);padding:0 8px}

.insights{background:var(--bg-s);padding:60px 24px}
.insights-hdr{text-align:center;margin-bottom:48px}
.insights-hdr p{font-size:12px;font-weight:600;letter-spacing:.3em;text-transform:uppercase;color:var(--txt-v)}
.art-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:28px;max-width:1200px;margin:0 auto}
.art{cursor:pointer}
html body .art-card__cta,html body .art:hover .art-card__cta,html body .art:active .art-card__cta,html body .art:focus-visible .art-card__cta{color:var(--gold);-webkit-text-fill-color:var(--gold)}
.art__iw{width:80%;margin-inline:auto;aspect-ratio:4/5;border-radius:8px;overflow:hidden;margin-bottom:16px}
.art__content{width:80%;margin-inline:auto}
.art__ph{width:100%;height:100%;background:linear-gradient(135deg,var(--bg),#e8e5df);display:flex;align-items:center;justify-content:center;font-size:48px;color:#747878;transition:transform .7s}
/* v3.5.7-p17 Bug 2 修复：洞察 ACF 配图样式 */
.art__img{width:100%;height:100%;object-fit:cover;transition:transform .7s;}
.art:hover .art__img{transform:scale(1.05)}
.art:hover .art__ph{transform:scale(1.05)}
.art__cat{font-size:11px;font-weight:500;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);margin-bottom:8px;display:block}
.art h4{font-family:var(--fd);font-size:18px;line-height:1.3;margin:0 0 8px}
.art h4 em{font-style:italic}
.art:hover h4{color:var(--gold)}
.art h4,.art:hover h4,.art:active h4,.art:focus-visible h4{color:var(--txt);-webkit-text-fill-color:var(--txt)}
.art p{font-size:13px;line-height:1.5;color:var(--txt-v);margin:0 0 12px}
.art__rt{font-size:11px;font-weight:500;letter-spacing:.1em;text-transform:uppercase;color:var(--txt-v)}

.consult{background:var(--dark);position:relative;overflow:hidden;padding:80px 24px;text-align:center}
.consult__glow{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:600px;height:600px;background:radial-gradient(circle,rgba(119,90,25,.2),transparent 70%);pointer-events:none}
.consult__kicker{display:block;margin:0 0 16px;font-family:var(--fb);font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:var(--gold-l);position:relative}
.consult h2{font-family:var(--fd);font-size:clamp(28px,3.5vw,48px);color:#fff;margin:0 0 16px;position:relative}
.consult p{font-size:16px;line-height:1.6;color:rgba(255,255,255,.7);margin:0 0 32px;position:relative}
.consult__actions{display:flex;justify-content:center;align-items:center;gap:14px;flex-wrap:wrap;position:relative}
.consult__btn{display:inline-block;padding:16px 48px;background:linear-gradient(135deg,var(--gold),var(--gold-l));color:#fff;border:1px solid transparent;border-radius:9999px;font-family:var(--fb);font-size:13px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;cursor:pointer;transition:all .3s;position:relative;text-decoration:none}
.consult__btn:hover{transform:translateY(-2px);box-shadow:0 4px 20px rgba(119,90,25,.4)}
.consult__btn--ghost{background:transparent;color:#fff;border-color:rgba(233,193,118,.55)}
.consult__btn--ghost:hover{background:rgba(233,193,118,.12);border-color:var(--gold-l);box-shadow:none}

footer{border-top:1px solid var(--out-v);padding:40px 24px;text-align:center;max-width:1200px;margin:0 auto}
footer .links{display:flex;justify-content:center;gap:28px;margin-bottom:20px;flex-wrap:wrap}
footer .links a{font-size:12px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--txt-v);text-decoration:none}
footer .links a:hover{color:var(--gold)}
footer .copy{font-size:13px;color:var(--txt-v)}

/* ★ 移动端：单列 */
@media(max-width:768px){
  .cases-grid{grid-template-columns:1fr}
  .case-1,.case-2,.case-3,.case-4{grid-column:span 1;margin-top:0}
  .case-1 .case__img{aspect-ratio:16/9}
  .case-2 .case__img{aspect-ratio:3/4}
  .case-3 .case__img{aspect-ratio:1/1}
  .case-4 .case__img{aspect-ratio:4/5}
  .art-grid{grid-template-columns:1fr}
  .ci-filter{flex-direction:column;align-items:stretch}
  .ci-filter__select{width:100%;min-width:0}
  .ci-filter__submit{width:100%}
  .consult__actions{flex-direction:column}
  .consult__btn{width:100%;text-align:center}
}

</style>




<section class="hero">
  <?php
    /* Hero kicker：按当前页面语言服务端只输出一侧 */
    echo '<span class="kicker">';
    echo $ci_bi('ci_hero_kicker', '见证真实商业增长', 'Witness Real Business Growth', $ci_lang);
    echo '</span>';

    /* Hero h1：em 部分单独 ACF 字段（避免 wp_kses_post 风险），按当前页面语言只读取一侧 */
    $h1_pre = (string) $ci_field_lang_force('ci_hero_h1_pre_zh', '实战沉淀，', 'Proven Execution, ', $ci_lang);
    $h1_em  = (string) $ci_field_lang_force('ci_hero_h1_em_zh',  '前沿洞察',   'Frontier Insights',  $ci_lang);
  ?>
  <h1>
    <span class="<?php echo esc_attr($ci_lang); ?>"><?php echo esc_html($h1_pre); ?><em><?php echo esc_html($h1_em); ?></em></span>
  </h1>
  <p>
    <?php echo $ci_bi('ci_hero_p_zh', '探索AI重塑业务流的标杆实践与深度思考', 'Explore benchmark practices and deep insights reshaping workflows.', $ci_lang); ?>
  </p>
<div style="width:1px;height:40px;background:linear-gradient(180deg,#775a19,transparent);margin:20px auto 0"></div>
</section>

<?php if ( $ci_scene_invalid ) : ?>
<section class="cases ci-empty-wrap">
  <div class="ci-empty">
    <h3>
      <span class="zh">没有找到这个场景</span>
      <span class="en" style="display:none">Scene not found</span>
    </h3>
    <p>
      <span class="zh">该筛选条件无效，可能链接已过期。请选择一个有效场景，或查看全部案例与洞察。</span>
      <span class="en" style="display:none">This filter is not valid, or the link has expired. Choose a valid scene or browse everything.</span>
    </p>
    <a class="ci-filter__clear" href="<?php echo esc_url( $ci_page_url ); ?>">
      <span class="zh">查看全部案例与洞察</span>
      <span class="en" style="display:none">View all cases &amp; insights</span>
    </a>
  </div>
</section>
<?php else : ?>

<section class="cases">
  <?php if ( $ci_scene_has_data || $ci_scene !== '' ) : ?>
  <form class="ci-filter" method="get" action="<?php echo esc_url( $ci_page_url ); ?>">
    <label class="ci-filter__label" for="ci-scene-filter">
      <span class="zh">按场景筛选</span>
      <span class="en" style="display:none">Filter by scene</span>
    </label>
    <select class="ci-filter__select" id="ci-scene-filter" name="scene" onchange="this.form.submit()">
      <option value=""><?php echo esc_html( $ci_lang === 'en' ? 'All scenes' : '全部场景' ); ?></option>
      <?php foreach ( (array) $ci_scene_counts as $ci_slug => $ci_num ) : ?>
        <?php if ( (int) $ci_num <= 0 && $ci_slug !== $ci_scene ) { continue; } ?>
        <option value="<?php echo esc_attr( $ci_slug ); ?>" <?php selected( $ci_scene, $ci_slug ); ?>>
          <?php echo esc_html( hireai_case_scene_label( $ci_slug, $ci_lang ) ); ?>
        </option>
      <?php endforeach; ?>
    </select>
    <noscript><button class="ci-filter__submit" type="submit"><?php echo esc_html( $ci_lang === 'en' ? 'Apply' : '筛选' ); ?></button></noscript>
  </form>
  <?php endif; ?>
  <div class="sec-hdr">
    <h2>
      <?php echo $ci_bi('ci_sec_h2_zh', '卓越案例', 'Collaborative Excellence'); ?>
    </h2>
    <div class="sec-hdr__line"></div>
    <?php if ( $ci_scene !== '' ) : ?>
    <div class="ci-filter__active">
      <span class="ci-filter__badge">
        <span class="zh">已筛选：<b><?php echo esc_html( $ci_scene_label ); ?></b></span>
        <span class="en" style="display:none">Filtered by: <b><?php echo esc_html( $ci_scene_label ); ?></b></span>
      </span>
      <a class="ci-filter__clear" href="<?php echo esc_url( $ci_page_url ); ?>">
        <span class="zh">清除筛选</span>
        <span class="en" style="display:none">Clear filter</span>
      </a>
    </div>
    <?php endif; ?>
  </div>
<?php
  /* === v3.11.26: Cases 案例区 — 脏缓存/空缓存自愈
   *   - hireai_get_cases_insights_posts(): 空缓存视为未命中 + 三级查询兜底 + 空结果不写缓存
   *   - 仍为空时模板侧绕过缓存再直查一次（同一查询链），还空才走静态兜底
   *   - 不再使用单一分类 slug 查询（Polylang 自动建翻译分类会漏）
   * === v3.12.0: 场景筛选 + 分页
   *   - 有 scene：meta_query(case_scene 标了该 slug 即命中) + offset，多取 1 条判断下一页
   *   - 无 scene 第 1 页：沿用缓存 + 静态补位（保持现有视觉，不渲染翻页）
   *   - 无 scene 第 2 页及以后：直查 + offset，不做静态补位 */
  $ci_case_ids      = [];
  $ci_case_has_next = false;
  $ci_case_has_prev = ( $ci_case_paged > 1 );

  if ( $ci_scene !== '' || $ci_case_paged > 1 ) {
      $ci_case_query_args = [ 'offset' => ( $ci_case_paged - 1 ) * $ci_case_per ];
      if ( $ci_scene !== '' ) {
          $ci_case_query_args['meta_query'] = hireai_case_scene_meta_query( $ci_scene );
      }
      $ci_case_raw = function_exists( 'hireai_query_cases_insights_ids' )
          ? (array) hireai_query_cases_insights_ids( 'cases', $ci_case_per + 1, $ci_case_trace, $ci_case_query_args )
          : [];
      $ci_case_has_next = count( $ci_case_raw ) > $ci_case_per;
      $ci_case_ids      = array_slice( array_map( 'intval', $ci_case_raw ), 0, $ci_case_per );
  } else {
      $ci_case_ids = function_exists( 'hireai_get_cases_insights_posts' )
          ? hireai_get_cases_insights_posts( 'cases', $ci_case_per )
          : [];
      if ( empty( $ci_case_ids ) && function_exists( 'hireai_query_cases_insights_ids' ) ) {
          $ci_case_ids = hireai_query_cases_insights_ids( 'cases', $ci_case_per );
      }
      $ci_case_ids = is_array( $ci_case_ids ) ? array_slice( array_map( 'intval', $ci_case_ids ), 0, $ci_case_per ) : [];
  }
  // v3.5.7-p17 Bug 2 修复：cases 区块空 image fallback（与 v3.5.5 静态兜底一致）
  $_ci_case_default_imgs = [$DEF_IMG_C1, $DEF_IMG_C2, $DEF_IMG_C3, $DEF_IMG_C4];
  $ci_case_slots = [];
  if ( ! empty( $ci_case_ids ) ) {
      foreach ( array_slice( (array) $ci_case_ids, 0, 4 ) as $ci_pid ) {
          $ci_post_obj = get_post( $ci_pid );
          if ( ! $ci_post_obj ) continue;
          $ci_prev_post = $GLOBALS['post'] ?? null;
          $GLOBALS['post'] = $ci_post_obj;
          setup_postdata( $ci_post_obj );
          $ci_post_img  = get_the_post_thumbnail_url( $ci_pid, 'large' );
          // v3.7.1: 优先读取 ACF case_cover_image 字段（可由 WP 后台为每篇案例单独配置），空白则回退 featured image
          $ci_case_cover = function_exists('get_field') ? get_field('case_cover_image', $ci_pid) : '';
          if (is_array($ci_case_cover) && !empty($ci_case_cover['url'])) {
              $ci_post_img = $ci_case_cover['url'];
          } elseif (is_string($ci_case_cover) && $ci_case_cover !== '') {
              $ci_post_img = $ci_case_cover;
          }
          if (empty($ci_post_img)) {
              $ci_post_img = get_the_post_thumbnail_url($ci_pid, 'large');
          }
          $ci_post_excerpt = has_excerpt( $ci_pid ) ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( $ci_post_obj->post_content ), 32, '…' );
          $ci_case_subtitle_zh = trim( (string) $ci_field_lang_force( 'case_subtitle', '', '', 'zh', $ci_pid ) );
          $ci_case_subtitle_en = trim( (string) $ci_field_lang_force( 'case_subtitle', '', '', 'en', $ci_pid ) );
          $ci_post_title   = get_the_title( $ci_pid );
          $ci_post_permalink = hireai_localized_url( get_permalink( $ci_pid ) );
          $ci_case_slots[] = [
              'source'   => 'post',
              'image'    => $ci_post_img ?: $_ci_case_default_imgs[count($ci_case_slots)],
              'badge_zh' => (string) $ci_field_lang_force( 'case_badge', '', '', 'zh', $ci_pid ),
              'badge_en' => (string) $ci_field_lang_force( 'case_badge', '', '', 'en', $ci_pid ),
              'title_zh' => $ci_post_title,
              'title_en' => $ci_post_title,
              'desc_zh'  => $ci_case_subtitle_zh ?: $ci_post_excerpt,
              'desc_en'  => $ci_case_subtitle_en ?: $ci_post_excerpt,
              'href'     => $ci_post_permalink,
          ];
          wp_reset_postdata();
          if ( $ci_prev_post ) { $GLOBALS['post'] = $ci_prev_post; setup_postdata( $ci_prev_post ); }
      }
  }
  /* v3.5.5 静态兜底默认值（与硬编码一一对应） */
  $ci_case_defaults = [
      1 => [ 'img' => $DEF_IMG_C1, 'title_zh' => '数字礼宾：高定精品馆', 'title_en' => 'Aurelian Prime for Private Banking', 'desc_zh' => '为高净值客户打造超写实数字人，引领其在元宇宙私密展厅中探索收藏系列。', 'desc_en' => 'Reimagining wealth management through a hyper-realistic digital concierge.', 'badge_zh' => '+42% 留存', 'badge_en' => '+42% Retention' ],
      2 => [ 'img' => $DEF_IMG_C2, 'title_zh' => 'Lumina NFT 系列',        'title_en' => 'Lumina NFT Series',                  'desc_zh' => '独家 IP 合作，将生成算法与传统工艺融合。', 'desc_en' => 'Exclusive IP collaboration merging generative algorithms with heritage craft.', 'badge_zh' => 'AI 艺术整合', 'badge_en' => 'AI Art Integration' ],
      3 => [ 'img' => $DEF_IMG_C3, 'title_zh' => '电商进化论',              'title_en' => 'E-commerce Evolution',                'desc_zh' => '将浏览转化为沉浸式策展体验。', 'desc_en' => 'Luxury retail performance scaling through personalized digital twin advisors.', 'badge_zh' => '3.4 倍转化', 'badge_en' => '3.4x Conversion' ],
      4 => [ 'img' => $DEF_IMG_C4, 'title_zh' => '数字 IP 金库',            'title_en' => 'The Digital IP Vault',                'desc_zh' => 'AI 集成奢侈房产的全球 PR 审计与声誉管理。', 'desc_en' => 'Global PR audit and reputation management for AI-integrated luxury estates.', 'badge_zh' => 'IP 保护 100%', 'badge_en' => 'IP Protection 100%' ],
  ];
  /* 静态补位只在「全部场景 + 第 1 页」发生（与 v3.5.5 视觉一致）；
   * 场景筛选下不补位，无匹配就显示空状态。 */
  $ci_pad_allowed = ( $ci_scene === '' && $ci_case_paged === 1 );
  while ( $ci_pad_allowed && count( $ci_case_slots ) < $ci_case_per ) {
      $ci_i = count( $ci_case_slots );
      $ci_idx = $ci_i + 1;
      $ci_d = $ci_case_defaults[ $ci_idx ];
      $ci_case_slots[] = [
          'source'   => 'static',
          'image'    => $ci_img( 'ci_case' . $ci_idx . '_image', $ci_d['img'] ),
          'badge_zh' => (string) $ci_field_lang_force( 'ci_case' . $ci_idx . '_badge', $ci_d['badge_zh'], $ci_d['badge_en'], 'zh' ),
          'badge_en' => (string) $ci_field_lang_force( 'ci_case' . $ci_idx . '_badge', $ci_d['badge_zh'], $ci_d['badge_en'], 'en' ),
          'title_zh' => (string) $ci_field_lang_force( 'ci_case' . $ci_idx . '_title_zh', $ci_d['title_zh'], $ci_d['title_en'], 'zh' ),
          'title_en' => (string) $ci_field_lang_force( 'ci_case' . $ci_idx . '_title_zh', $ci_d['title_zh'], $ci_d['title_en'], 'en' ),
          'desc_zh'  => (string) $ci_field_lang_force( 'ci_case' . $ci_idx . '_desc_zh',  $ci_d['desc_zh'],  $ci_d['desc_en'],  'zh' ),
          'desc_en'  => (string) $ci_field_lang_force( 'ci_case' . $ci_idx . '_desc_zh',  $ci_d['desc_zh'],  $ci_d['desc_en'],  'en' ),
          'href'     => hireai_localized_url( home_url( '/category/cases/' ) ),
      ];
  }
  $ci_case_layout  = [ 'case-1', 'case-2', 'case-3', 'case-4' ];
  $ci_badge_layout = [ 'badge-tr', 'badge-bl', 'badge-tl', 'badge-br' ];
  $ci_case_grid_cls = 'cases-grid';
  if ( count( $ci_case_slots ) === 1 ) {
      $ci_case_grid_cls .= ' cases-grid--single';
  } elseif ( count( $ci_case_slots ) < 4 ) {
      $ci_case_grid_cls .= ' cases-grid--compact';
  }
  ?>
  <?php if ( empty( $ci_case_slots ) ) : ?>
    <?php if ( $ci_scene !== '' ) : ?>
    <div class="ci-empty">
      <h3>
        <span class="zh">该场景下暂无案例</span>
        <span class="en" style="display:none">No cases in this scene yet</span>
      </h3>
      <p>
        <span class="zh">我们正在整理这一场景的案例，欢迎先浏览其他场景或全部内容。</span>
        <span class="en" style="display:none">We are still preparing case studies for this scene. Browse another scene or view everything.</span>
      </p>
      <a class="ci-filter__clear" href="<?php echo esc_url( $ci_page_url ); ?>">
        <span class="zh">查看全部案例与洞察</span>
        <span class="en" style="display:none">View all cases &amp; insights</span>
      </a>
    </div>
    <?php else : ?>
    <div class="ci-empty">
      <h3>
        <span class="zh">暂无案例</span>
        <span class="en" style="display:none">No cases yet</span>
      </h3>
      <p>
        <span class="zh">案例发布后将展示于此。</span>
        <span class="en" style="display:none">Cases will be showcased here once published.</span>
      </p>
    </div>
    <?php endif; ?>
  <?php endif; ?>
  <div class="<?php echo esc_attr( $ci_case_grid_cls ); ?>">
    <?php /* v3.7.0: 4 张案例卡片全部显式可点 <a>(grep 验证需要 4 个 <a class="case 在源码里) */ ?>
    <?php if ( ! empty( $ci_case_slots[0] ) ) : ?>
    <a class="case <?php echo esc_attr( $ci_case_layout[0] ); ?>" href="<?php echo esc_url( $ci_case_slots[0]['href'] ); ?>">
      <div class="case__media">
        <?php echo hireai_image_tag([
            'src'      => $ci_case_slots[0]['image'],
            'alt'      => '',
            'class'    => 'case__img',
            'sizes'    => '(max-width: 782px) 100vw, 50vw',
            'loading'  => 'lazy',
            'decoding' => 'async',
        ]); ?>
        <?php if ( $ci_case_slots[0]['badge_zh'] !== '' || $ci_case_slots[0]['badge_en'] !== '' ) : ?>
        <div class="case__badge <?php echo esc_attr( $ci_badge_layout[0] ); ?>">
          <span class="zh"><?php echo esc_html( $ci_case_slots[0]['badge_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[0]['badge_en'] ); ?></span>
        </div>
        <?php endif; ?>
      </div>
      <div class="case__body">
        <h3>
          <span class="zh"><?php echo esc_html( $ci_case_slots[0]['title_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[0]['title_en'] ); ?></span>
        </h3>
        <p>
          <span class="zh"><?php echo esc_html( $ci_case_slots[0]['desc_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[0]['desc_en'] ); ?></span>
        </p>
        <span class="case__cta"><span class="zh">查看案例 →</span><span class="en" style="display:none">View Case →</span></span>
      </div>
    </a>
    <?php endif; ?>
    <?php if ( ! empty( $ci_case_slots[1] ) ) : ?>
    <a class="case <?php echo esc_attr( $ci_case_layout[1] ); ?>" href="<?php echo esc_url( $ci_case_slots[1]['href'] ); ?>">
      <div class="case__media">
        <?php echo hireai_image_tag([
            'src'      => $ci_case_slots[1]['image'],
            'alt'      => '',
            'class'    => 'case__img',
            'sizes'    => '(max-width: 782px) 100vw, 50vw',
            'loading'  => 'lazy',
            'decoding' => 'async',
        ]); ?>
        <?php if ( $ci_case_slots[1]['badge_zh'] !== '' || $ci_case_slots[1]['badge_en'] !== '' ) : ?>
        <div class="case__badge <?php echo esc_attr( $ci_badge_layout[1] ); ?>">
          <span class="zh"><?php echo esc_html( $ci_case_slots[1]['badge_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[1]['badge_en'] ); ?></span>
        </div>
        <?php endif; ?>
      </div>
      <div class="case__body">
        <h3>
          <span class="zh"><?php echo esc_html( $ci_case_slots[1]['title_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[1]['title_en'] ); ?></span>
        </h3>
        <p>
          <span class="zh"><?php echo esc_html( $ci_case_slots[1]['desc_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[1]['desc_en'] ); ?></span>
        </p>
        <span class="case__cta"><span class="zh">查看案例 →</span><span class="en" style="display:none">View Case →</span></span>
      </div>
    </a>
    <?php endif; ?>
    <?php if ( ! empty( $ci_case_slots[2] ) ) : ?>
    <a class="case <?php echo esc_attr( $ci_case_layout[2] ); ?>" href="<?php echo esc_url( $ci_case_slots[2]['href'] ); ?>">
      <div class="case__media">
        <?php echo hireai_image_tag([
            'src'      => $ci_case_slots[2]['image'],
            'alt'      => '',
            'class'    => 'case__img',
            'sizes'    => '(max-width: 782px) 100vw, 50vw',
            'loading'  => 'lazy',
            'decoding' => 'async',
        ]); ?>
        <?php if ( $ci_case_slots[2]['badge_zh'] !== '' || $ci_case_slots[2]['badge_en'] !== '' ) : ?>
        <div class="case__badge <?php echo esc_attr( $ci_badge_layout[2] ); ?>">
          <span class="zh"><?php echo esc_html( $ci_case_slots[2]['badge_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[2]['badge_en'] ); ?></span>
        </div>
        <?php endif; ?>
      </div>
      <div class="case__body">
        <h3>
          <span class="zh"><?php echo esc_html( $ci_case_slots[2]['title_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[2]['title_en'] ); ?></span>
        </h3>
        <p>
          <span class="zh"><?php echo esc_html( $ci_case_slots[2]['desc_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[2]['desc_en'] ); ?></span>
        </p>
        <span class="case__cta"><span class="zh">查看案例 →</span><span class="en" style="display:none">View Case →</span></span>
      </div>
    </a>
    <?php endif; ?>
    <?php if ( ! empty( $ci_case_slots[3] ) ) : ?>
    <a class="case <?php echo esc_attr( $ci_case_layout[3] ); ?>" href="<?php echo esc_url( $ci_case_slots[3]['href'] ); ?>">
      <div class="case__media">
        <?php echo hireai_image_tag([
            'src'      => $ci_case_slots[3]['image'],
            'alt'      => '',
            'class'    => 'case__img',
            'sizes'    => '(max-width: 782px) 100vw, 50vw',
            'loading'  => 'lazy',
            'decoding' => 'async',
        ]); ?>
        <?php if ( $ci_case_slots[3]['badge_zh'] !== '' || $ci_case_slots[3]['badge_en'] !== '' ) : ?>
        <div class="case__badge <?php echo esc_attr( $ci_badge_layout[3] ); ?>">
          <span class="zh"><?php echo esc_html( $ci_case_slots[3]['badge_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[3]['badge_en'] ); ?></span>
        </div>
        <?php endif; ?>
      </div>
      <div class="case__body">
        <h3>
          <span class="zh"><?php echo esc_html( $ci_case_slots[3]['title_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[3]['title_en'] ); ?></span>
        </h3>
        <p>
          <span class="zh"><?php echo esc_html( $ci_case_slots[3]['desc_zh'] ); ?></span>
          <span class="en" style="display:none"><?php echo esc_html( $ci_case_slots[3]['desc_en'] ); ?></span>
        </p>
        <span class="case__cta"><span class="zh">查看案例 →</span><span class="en" style="display:none">View Case →</span></span>
      </div>
    </a>
    <?php endif; ?>
  </div>
  <?php if ( ! empty( $ci_case_slots ) && ( $ci_scene !== '' || $ci_case_has_prev || $ci_case_has_next ) ) : ?>
  <nav class="pagi" aria-label="<?php echo esc_attr( $ci_lang === 'en' ? 'Cases pagination' : '案例分页' ); ?>">
    <a class="pagi__btn" href="<?php echo esc_url( $ci_filter_url( [ 'ci_case_page' => $ci_case_paged - 1 ] ) ); ?>" <?php echo $ci_case_has_prev ? '' : 'aria-disabled="true" tabindex="-1"'; ?>>
      <span class="zh">← 上一页</span><span class="en" style="display:none">← Prev</span>
    </a>
    <span class="pagi__status"><?php echo (int) $ci_case_paged; ?></span>
    <a class="pagi__btn" href="<?php echo esc_url( $ci_filter_url( [ 'ci_case_page' => $ci_case_paged + 1 ] ) ); ?>" <?php echo $ci_case_has_next ? '' : 'aria-disabled="true" tabindex="-1"'; ?>>
      <span class="zh">下一页 →</span><span class="en" style="display:none">Next →</span>
    </a>
  </nav>
  <?php endif; ?>
</section>

<section class="insights">
  <div class="insights-hdr">
    <h2>
      <?php echo $ci_bi('ci_insights_h2_zh', '前沿洞察', 'The Intelligence Journal'); ?>
    </h2>
    <p>
      <?php echo $ci_bi('ci_insights_subtitle_zh', '行业洞察与思想领导力', 'INDUSTRY INSIGHTS & THOUGHT LEADERSHIP'); ?>
    </p>
  </div>
<?php
  /* === v3.11.26: Insights 洞察区 — 脏缓存/空缓存自愈
   *   - 同 Cases：数据层空 → 模板侧绕过缓存直查 → 还空才静态兜底
   *   - 不再使用单一分类 slug 查询（Polylang 自动建翻译分类会漏）
   * === v3.12.0: 与 Cases 共用 scene 筛选（命中任一场景），独立分页（ci_insights_page） */
  $ci_art_ids      = [];
  $ci_art_has_next = false;
  $ci_art_has_prev = ( $ci_ins_paged > 1 );

  if ( $ci_scene !== '' || $ci_ins_paged > 1 ) {
      $ci_art_query_args = [ 'offset' => ( $ci_ins_paged - 1 ) * $ci_ins_per ];
      if ( $ci_scene !== '' ) {
          $ci_art_query_args['meta_query'] = hireai_case_scene_meta_query( $ci_scene );
      }
      $ci_art_raw = function_exists( 'hireai_query_cases_insights_ids' )
          ? (array) hireai_query_cases_insights_ids( 'insights', $ci_ins_per + 1, $ci_art_trace, $ci_art_query_args )
          : [];
      $ci_art_has_next = count( $ci_art_raw ) > $ci_ins_per;
      $ci_art_ids      = array_slice( array_map( 'intval', $ci_art_raw ), 0, $ci_ins_per );
  } else {
      $ci_art_ids = function_exists( 'hireai_get_cases_insights_posts' )
          ? hireai_get_cases_insights_posts( 'insights', $ci_ins_per )
          : [];
      if ( empty( $ci_art_ids ) && function_exists( 'hireai_query_cases_insights_ids' ) ) {
          $ci_art_ids = hireai_query_cases_insights_ids( 'insights', $ci_ins_per );
      }
      $ci_art_ids = is_array( $ci_art_ids ) ? array_slice( array_map( 'intval', $ci_art_ids ), 0, $ci_ins_per ) : [];
  }
  $ci_art_slots = [];
  if ( ! empty( $ci_art_ids ) ) {
      foreach ( array_slice( (array) $ci_art_ids, 0, $ci_ins_per ) as $ci_pid ) {
          $ci_post_obj = get_post( $ci_pid );
          if ( ! $ci_post_obj ) continue;
          $ci_prev_post = $GLOBALS['post'] ?? null;
          $GLOBALS['post'] = $ci_post_obj;
          setup_postdata( $ci_post_obj );
          $ci_post_title   = get_the_title( $ci_pid );
          $ci_post_excerpt = has_excerpt( $ci_pid ) ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( $ci_post_obj->post_content ), 28, '…' );
          $ci_insight_subtitle_zh = trim( (string) $ci_field_lang_force( 'insight_subtitle', '', '', 'zh', $ci_pid ) );
          $ci_insight_subtitle_en = trim( (string) $ci_field_lang_force( 'insight_subtitle', '', '', 'en', $ci_pid ) );
          $ci_post_cats    = get_the_category( $ci_pid );
          $ci_cat_name     = ! empty( $ci_post_cats ) ? $ci_post_cats[0]->name : '';
          $ci_post_date    = get_the_date( 'Y.m.d' );
          $ci_post_permalink = hireai_localized_url( get_permalink( $ci_pid ) );
          /* insight_cat / insight_read_time 覆盖优先；否则用 WP 分类 / 日期 */
          $ci_cat_zh  = (string) $ci_field_lang_force( 'insight_cat', $ci_cat_name, $ci_cat_name, 'zh', $ci_pid );
          $ci_cat_en  = (string) $ci_field_lang_force( 'insight_cat', $ci_cat_name, $ci_cat_name, 'en', $ci_pid );
          $ci_rt_zh   = (string) $ci_field_lang_force( 'insight_read_time', $ci_post_date, $ci_post_date, 'zh', $ci_pid );
          $ci_rt_en   = (string) $ci_field_lang_force( 'insight_read_time', $ci_post_date, $ci_post_date, 'en', $ci_pid );
          // v3.5.7-p17 Bug 2 修复：洞察文章优先用 ACF insight_cover_image,fallback 到 WP 特色图
          $ci_art_img = function_exists('get_field') ? get_field('insight_cover_image', $ci_pid) : '';
          if (empty($ci_art_img)) {
              $ci_art_img = get_the_post_thumbnail_url($ci_pid, 'large');
          }
          $ci_art_slots[] = [
              'source'  => 'post',
              'img'     => is_array($ci_art_img) ? ($ci_art_img['url'] ?? '') : (string) $ci_art_img,
              'cat_zh'  => $ci_cat_zh,
              'cat_en'  => $ci_cat_en,
              'title_zh' => $ci_post_title,
              'title_en' => $ci_post_title,
              'desc_zh'  => $ci_insight_subtitle_zh ?: $ci_post_excerpt,
              'desc_en'  => $ci_insight_subtitle_en ?: $ci_post_excerpt,
              'rt_zh'   => $ci_rt_zh,
              'rt_en'   => $ci_rt_en,
              'href'    => $ci_post_permalink,
          ];
          wp_reset_postdata();
          if ( $ci_prev_post ) { $GLOBALS['post'] = $ci_prev_post; setup_postdata( $ci_prev_post ); }
      }
  }
  /* v3.5.5 静态兜底默认值 */
  $ci_art_defaults = [
      1 => [ 'cat_zh' => 'Aesthetics', 'cat_en' => 'Aesthetics', 'title_zh' => '机器中的幽灵：', 'em_zh' => '定义', 'post_zh' => ' AI 之美', 'title_en' => 'The Ghost in the Machine: ', 'em_en' => 'Defining', 'post_en' => ' AI Beauty', 'desc_zh' => '为何传统品牌正走向超风格化的数字表达。', 'desc_en' => 'Moving beyond uncanny valley into hyper-stylized digital.', 'rt_zh' => '8 分钟阅读', 'rt_en' => '8 MIN READ' ],
      2 => [ 'cat_zh' => 'Technology', 'cat_en' => 'Technology', 'title_zh' => '神经网络与丝绸：', 'em_zh' => '未来', 'post_zh' => ' 服务的织物', 'title_en' => 'Neural Networks & Silk: ', 'em_en' => 'Future', 'post_en' => ' Service', 'desc_zh' => '在不失去专属触感的前提下扩展个性化关怀。', 'desc_en' => 'Scaling personalized attention without losing human touch.', 'rt_zh' => '12 分钟阅读', 'rt_en' => '12 MIN READ' ],
      3 => [ 'cat_zh' => 'Strategy',   'cat_en' => 'Strategy',   'title_zh' => '新白手套：',       'em_zh' => 'AI',     'post_zh' => ' 作为终极礼宾', 'title_en' => 'The New White Glove: ',         'em_en' => 'AI',       'post_en' => ' as Ultimate Concierge', 'desc_zh' => '审视自动化高端体验时代中忠诚度的演变。', 'desc_en' => 'Loyalty evolution in automated high-end experiences.', 'rt_zh' => '6 分钟阅读', 'rt_en' => '6 MIN READ' ],
  ];
  /* v3.12.0: 静态补位只在「全部场景 + 第 1 页」发生；
   * 场景筛选下不补位，无匹配就显示空状态。 */
  $ci_art_pad_allowed = ( $ci_scene === '' && $ci_ins_paged === 1 );
  while ( $ci_art_pad_allowed && count( $ci_art_slots ) < 3 ) {
      $ci_i = count( $ci_art_slots );
      $ci_idx = $ci_i + 1;
      $ci_d = $ci_art_defaults[ $ci_idx ];
      $ci_art_slots[] = [
          'source'   => 'static',
          'cat_zh'   => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_cat', $ci_d['cat_zh'], $ci_d['cat_en'], 'zh' ),
          'cat_en'   => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_cat', $ci_d['cat_zh'], $ci_d['cat_en'], 'en' ),
          'title_zh' => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_title_pre_zh', $ci_d['title_zh'], $ci_d['title_en'], 'zh' ),
          'em_zh'    => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_title_em_zh',  $ci_d['em_zh'],    $ci_d['em_en'],    'zh' ),
          'post_zh'  => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_title_post_zh', $ci_d['post_zh'], $ci_d['post_en'],  'zh' ),
          'title_en' => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_title_pre_zh', $ci_d['title_zh'], $ci_d['title_en'], 'en' ),
          'em_en'    => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_title_em_zh',  $ci_d['em_zh'],    $ci_d['em_en'],    'en' ),
          'post_en'  => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_title_post_zh', $ci_d['post_zh'], $ci_d['post_en'],  'en' ),
          'desc_zh'  => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_desc_zh', $ci_d['desc_zh'], $ci_d['desc_en'], 'zh' ),
          'desc_en'  => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_desc_zh', $ci_d['desc_zh'], $ci_d['desc_en'], 'en' ),
          'rt_zh'    => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_rt', $ci_d['rt_zh'], $ci_d['rt_en'], 'zh' ),
          'rt_en'    => (string) $ci_field_lang_force( 'ci_art' . $ci_idx . '_rt', $ci_d['rt_zh'], $ci_d['rt_en'], 'en' ),
          'href'     => hireai_localized_url( home_url( '/category/insights/' ) ),
      ];
  }
  ?>
  <?php if ( empty( $ci_art_slots ) && $ci_scene !== '' ) : ?>
  <div class="ci-empty">
    <h3>
      <span class="zh">该场景下暂无洞察文章</span>
      <span class="en" style="display:none">No insights in this scene yet</span>
    </h3>
    <p>
      <span class="zh">我们正在补充这一场景的洞察内容，欢迎先浏览其他场景或全部内容。</span>
      <span class="en" style="display:none">Insights for this scene are on the way. Browse another scene or view everything.</span>
    </p>
    <a class="ci-filter__clear" href="<?php echo esc_url( $ci_page_url ); ?>">
      <span class="zh">查看全部案例与洞察</span>
      <span class="en" style="display:none">View all cases &amp; insights</span>
    </a>
  </div>
  <?php endif; ?>
  <div class="art-grid">
    <?php foreach ( $ci_art_slots as $ci_a ) : ?>
      <a class="art art-card" href="<?php echo esc_url( $ci_a['href'] ); ?>">
        <div class="art__iw"><?php if (!empty($ci_a['img'])) : ?><?php echo hireai_image_tag([
            'src'      => $ci_a['img'],
            'alt'      => $ci_a['title_zh'],
            'class'    => 'art__img',
            'sizes'    => '(max-width: 782px) 100vw, 33vw',
            'loading'  => 'lazy',
            'decoding' => 'async',
        ]); ?><?php else : ?><div class="art__ph">✦</div><?php endif; ?></div>
        <div class="art__content">
          <span class="art__cat">
            <span class="zh"><?php echo esc_html( $ci_a['cat_zh'] ); ?></span>
            <span class="en" style="display:none"><?php echo esc_html( $ci_a['cat_en'] ); ?></span>
          </span>
          <?php if ( $ci_a['source'] === 'static' ) : ?>
            <h4>
              <span class="zh"><?php echo esc_html( $ci_a['title_zh'] ); ?><em><?php echo esc_html( $ci_a['em_zh'] ); ?></em><?php echo esc_html( $ci_a['post_zh'] ); ?></span>
              <span class="en" style="display:none"><?php echo esc_html( $ci_a['title_en'] ); ?><em><?php echo esc_html( $ci_a['em_en'] ); ?></em><?php echo esc_html( $ci_a['post_en'] ); ?></span>
            </h4>
          <?php else : ?>
            <h4>
              <span class="zh"><?php echo esc_html( $ci_a['title_zh'] ); ?></span>
              <span class="en" style="display:none"><?php echo esc_html( $ci_a['title_en'] ); ?></span>
            </h4>
          <?php endif; ?>
          <p>
            <span class="zh"><?php echo esc_html( $ci_a['desc_zh'] ); ?></span>
            <span class="en" style="display:none"><?php echo esc_html( $ci_a['desc_en'] ); ?></span>
          </p>
          <span class="art__rt">
            <span class="zh"><?php echo esc_html( $ci_a['rt_zh'] ); ?></span>
            <span class="en" style="display:none"><?php echo esc_html( $ci_a['rt_en'] ); ?></span>
          </span>
          <span class="art-card__cta"><span class="zh">阅读全文 →</span><span class="en" style="display:none">Read More →</span></span>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if ( ! empty( $ci_art_ids ) && ( $ci_scene !== '' || $ci_art_has_prev || $ci_art_has_next ) ) : ?>
  <nav class="pagi" aria-label="<?php echo esc_attr( $ci_lang === 'en' ? 'Insights pagination' : '洞察分页' ); ?>">
    <a class="pagi__btn" href="<?php echo esc_url( $ci_filter_url( [ 'ci_insights_page' => $ci_ins_paged - 1 ] ) ); ?>" <?php echo $ci_art_has_prev ? '' : 'aria-disabled="true" tabindex="-1"'; ?>>
      <span class="zh">← 上一页</span><span class="en" style="display:none">← Prev</span>
    </a>
    <span class="pagi__status"><?php echo (int) $ci_ins_paged; ?></span>
    <a class="pagi__btn" href="<?php echo esc_url( $ci_filter_url( [ 'ci_insights_page' => $ci_ins_paged + 1 ] ) ); ?>" <?php echo $ci_art_has_next ? '' : 'aria-disabled="true" tabindex="-1"'; ?>>
      <span class="zh">下一页 →</span><span class="en" style="display:none">Next →</span>
    </a>
  </nav>
  <?php endif; ?>
</section>

<?php endif; /* $ci_scene_invalid */ ?>

<section class="consult">
  <div class="consult__glow"></div>
  <span class="consult__kicker"><?php echo $ci_bi('ci_consult_kicker', '真实实践，持续探索', 'Real-World Practice. Continuous Exploration.'); ?></span>
  <h2>
    <?php echo $ci_bi('ci_consult_h2_zh', '看见 AI 创造的真实价值', 'See the Real Value AI Can Create.'); ?>
  </h2>
  <p>
    <?php echo $ci_bi('ci_consult_p_zh', '从实际合作案例到行业趋势洞察，探索 AI 与专业经验结合的更多可能', "From real client projects to industry insights, discover what's possible when AI meets human expertise."); ?>
  </p>
  <div class="consult__actions">
    <a class="consult__btn" href="<?php echo esc_url( hireai_localized_url( (string) $ci_field( 'ci_consult_btn_url', '/zh/ai-solutions/', '/en/ai-solutions-2/' ) ) ); ?>">
      <?php echo $ci_bi('ci_consult_btn_zh', '方案&价格', 'Explore Solutions & Pricing'); ?>
    </a>
    <a class="consult__btn consult__btn--ghost" href="<?php echo esc_url( hireai_localized_url( (string) $ci_field( 'ci_consult_btn2_url', '/zh/contact/', '/en/contact-2/' ) ) ); ?>">
      <?php echo $ci_bi('ci_consult_btn2', '开启合作', "Let's Work Together"); ?>
    </a>
  </div>
</section>

<?php get_footer(); ?>
