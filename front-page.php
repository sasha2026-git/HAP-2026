<?php if (!defined('ABSPATH')) exit;
/**
 * Template Name: Front Page
 * Hire AI People — design-baseline v3.0.1 (2026-08-22)
 * 六大 Section：Hero → Products → Solutions → Cases → FAQ → CTA
 *
 * v3.0.1 修复 v3.0.0 已知问题：
 *   - 修复 Hero CTA 按钮乱码：用 hireai_field('fp_hero_cta_1_url/title') 双字段读取，
 *     不再用 hireai_link_lang('fp_hero_cta_1', ...)'fp_hero_cta_1'（字段不存在，回落到了 URL 当 title）
 *   - 增加 Intro 区块 "探索更多" 幽灵按钮（design 要求）
 *   - 增加 Products 区块 "探索更多" 下划线链接（design 要求）
 *   - 移除 Material Symbols Outlined CDN 引用（用 inline SVG 替代）
 *   - 全 button 严格 label-md（14px / 600 / 0.1em uppercase）
 *   - 全 kicker 严格 label-sm（12px / 500 / 0.05em uppercase）
 *   - section gap 严格 120px（--gap: clamp(60px,8vw,120px)）
 *   - 金色斜体用 .hireai-fp__gold（纯色 #775a19，白底达标）
 */
get_header();

/* ── 当前语言 ── */
$suffix = hireai_lang_suffix();
$is_en  = ($suffix === '_en');
$lang   = $is_en ? 'en' : 'zh';
$home   = get_stylesheet_directory_uri();
$front_page_id = function_exists('hireai_front_page_data_id') ? hireai_front_page_data_id() : get_queried_object_id();

/* ═══════════════════════════════════════════════════════════════════════
   ACF 数据加载（严格匹配 functions.php 第 774–928 行注册的字段）
   注：fp_*_url / fp_*_title / fp_*_label 都是单独的 text 字段（_zh/_en 双后缀）
   ═══════════════════════════════════════════════════════════════════════ */

/* Hero */
$hero_kicker   = hireai_field_lang('fp_hero_kicker',   $lang, $is_en ? 'AETHER LUXE AI' : '工匠精神与算法', $front_page_id);
$hero_static   = hireai_field_lang('fp_hero_static',   $lang, $is_en ? 'Redefining' : '重新定义', $front_page_id);
$hero_accent_primary   = hireai_field_lang('fp_hero_accent_primary', $lang, $is_en ? 'Digital' : '', $front_page_id);
$hero_accent_secondary = hireai_field_lang('fp_hero_accent_secondary', $lang, '', $front_page_id);
if ('' === $hero_accent_primary && '' === $hero_accent_secondary) {
    $hero_accent = hireai_field_lang('fp_hero_accent', $lang, $is_en ? 'Digital Productivity' : '数字生产力', $front_page_id);
    if (preg_match('/^(\p{Han}{2})(\p{Han}+)$/u', $hero_accent, $hero_accent_parts)) {
        $hero_accent_primary   = $hero_accent_parts[1];
        $hero_accent_secondary = $hero_accent_parts[2];
    } else {
        $hero_accent_primary = $hero_accent;
    }
}
$hero_subtitle = hireai_field_lang('fp_hero_subtitle', $lang, $is_en ? 'Fusing cutting-edge technology with a luxurious aesthetic to craft your bespoke digital workforce.' : '融合尖端科技与奢华质感，为您打造专属的数字员工矩阵。', $front_page_id);
$hero_image    = hireai_image('fp_hero_image', $home . '/assets/img/defaults/hero-home.jpg', $front_page_id);
$hero_cta_1_url   = hireai_field('fp_hero_cta_1_url',   home_url('/ai-employees/'), $front_page_id);
$hero_cta_1_title = hireai_field_lang('fp_hero_cta_1_title', $lang, $is_en ? 'Explore Series' : '探索系列', $front_page_id);
$hero_cta_2_url   = hireai_field('fp_hero_cta_2_url',   home_url('/contact/'), $front_page_id);
$hero_cta_2_title = hireai_field_lang('fp_hero_cta_2_title', $lang, $is_en ? 'Custom Consultation' : '定制咨询', $front_page_id);

/* Products section header */
$prod_section_kicker = hireai_field_lang('fp_products_kicker', $lang, $is_en ? 'Meet Your AI Specialist Team' : '认识你的智能团队', $front_page_id);
$prod_section_title  = hireai_field_lang('fp_products_title',  $lang, $is_en ? 'AI Digital Employees' : 'AI数字员工', $front_page_id);
$prod_section_sub    = hireai_field_lang('fp_products_subtitle', $lang, $is_en ? 'Human-Guided. AI-Executed. Expert-Reviewed. Understand the roles, capabilities, and specialties of our AI digital employees — and how they collaborate behind the scenes.' : '人工引导，AI 执行。了解 AI 数字员工的角色、能力与专业方向，以及他们如何分工协作。', $front_page_id);
$cap_card_title      = hireai_field_lang('fp_cap_card_title', $lang, $is_en ? 'From General AI to Specialized Execution' : '从通用 AI，到专业执行', $front_page_id);
$cap_card_sub        = hireai_field_lang('fp_cap_card_sub', $lang, $is_en ? 'Specialized AI digital employees are more than predefined roles — they are a capability system built for real-world work.' : '专业化 AI 数字员工不只是角色设定，更是一套面向实际工作的能力体系。', $front_page_id);
$cap_card_items      = [
    [
        'icon'  => 'role',
        'title' => hireai_field_lang('fp_cap_1_title', $lang, $is_en ? 'Professional Role' : '专业角色', $front_page_id),
        'desc'  => hireai_field_lang('fp_cap_1_desc', $lang, $is_en ? 'Clear responsibilities, professional positioning, and task objectives.' : '明确职责边界、专业定位与任务目标。', $front_page_id),
    ],
    [
        'icon'  => 'workflow',
        'title' => hireai_field_lang('fp_cap_2_title', $lang, $is_en ? 'Workflows & Skills' : '工作流与技能', $front_page_id),
        'desc'  => hireai_field_lang('fp_cap_2_desc', $lang, $is_en ? 'Proven processes, case experience, and reusable skill sets.' : '沉淀专业流程、案例经验与可复用技能。', $front_page_id),
    ],
    [
        'icon'  => 'model',
        'title' => hireai_field_lang('fp_cap_3_title', $lang, $is_en ? 'Models & Tooling' : '模型与工具配置', $front_page_id),
        'desc'  => hireai_field_lang('fp_cap_3_desc', $lang, $is_en ? 'The right models and tools configured to execute each task.' : '匹配合适的模型与工具，执行具体任务。', $front_page_id),
    ],
    [
        'icon'  => 'expert',
        'title' => hireai_field_lang('fp_cap_4_title', $lang, $is_en ? 'Human Expert Guidance' : '人工专家引导', $front_page_id),
        'desc'  => hireai_field_lang('fp_cap_4_desc', $lang, $is_en ? 'Understanding needs, coordinating execution, and reviewing final results.' : '理解需求、协调执行，并审核最终成果。', $front_page_id),
    ],
];
$cap_directions_raw  = trim((string) hireai_field_lang('fp_cap_directions', $lang, $is_en ? 'Specialties｜Content Creation · Visual Design · Brand Marketing · Public Relations · Digital Operations' : '专业方向｜内容创作 · 视觉设计 · 品牌营销 · 公共关系 · 数字运营', $front_page_id));
$cap_directions_parts = preg_split('/[｜|]/u', $cap_directions_raw, 2);
$cap_directions_label = '';
$cap_directions_items = $cap_directions_raw;
if (is_array($cap_directions_parts) && 2 === count($cap_directions_parts)) {
    $parsed_label = trim($cap_directions_parts[0]);
    $parsed_items = trim($cap_directions_parts[1]);
    if ('' !== $parsed_label && '' !== $parsed_items) {
        $cap_directions_label = $parsed_label;
        $cap_directions_items = $parsed_items;
    }
}
$prod_explore_label  = hireai_field_lang('fp_products_explore_label', $lang, $is_en ? 'Explore More' : '探索更多', $front_page_id);
$prod_explore_link  = function_exists('hireai_link_lang')
    ? hireai_link_lang('fp_products_explore_url', $lang, home_url('/ai-employees/'), $prod_explore_label, $front_page_id)
    : ['url' => home_url('/ai-employees/'), 'title' => $prod_explore_label, 'target' => ''];
$prod_explore_url    = $prod_explore_link['url'];

/* v3.14.33: 数字员工区改为单张 5 人团队合影（整图可点）；旧 fp_prod1/2/3_* 字段与数据保留兼容。 */
$prod_group_image_raw = (function_exists('get_field') && $front_page_id)
    ? get_field('fp_products_group_image_' . ($is_en ? 'en' : 'zh'), $front_page_id)
    : '';
$prod_group_image_url = '';
if (!empty($prod_group_image_raw) && function_exists('site_image_url_resolve')) {
    $prod_group_image_url = (string) site_image_url_resolve($prod_group_image_raw, '');
}
$prod_group_image_id = function_exists('hireai_image_attachment_id')
    ? (int) hireai_image_attachment_id($prod_group_image_raw)
    : 0;
if ($prod_group_image_url === '') {
    foreach ([755, 1030] as $fallback_group_image_id) {
        $fallback_group_image_url = function_exists('wp_get_attachment_image_url')
            ? (string) wp_get_attachment_image_url($fallback_group_image_id, 'full')
            : '';
        if ($fallback_group_image_url !== '') {
            $prod_group_image_url = $fallback_group_image_url;
            $prod_group_image_id = $fallback_group_image_id;
            break;
        }
    }
}
$prod_group_image_alt = $is_en
    ? 'Five HireAIPeople AI digital specialists posing together as a team'
    : '聘AI 五位数字员工团队成员合影';
$prod_explore_target = !empty($prod_explore_link['target']) ? (string) $prod_explore_link['target'] : '';


/* ═══════════════════════════════════════════════════════════════════════
   v3.6.0 改造 — 5 个 Section 渲染逻辑升级
   策略:
     - 解决方案：仅读取当前语言 sol_featured_on_home=1 商品，实际数量直出
     - 其他模块：沿用既有 ACF / 内容 fallback 链
   安全约束:
     - 不删除 / 不改 hireai_* helper 函数
     - 不改 typography / spacing / radius / container 数值
     - 商品读取统一走 hireai_get_solution_products()
   ═══════════════════════════════════════════════════════════════════════ */

/* ---------- 读 NEW ACF 双语 helper（直接读 _zh / _en 后缀名） ---------- */
$hireai_v360 = function ($base, $lang_code) use ($front_page_id) {
    $sfx = ($lang_code === 'en') ? '_en' : '_zh';
    if (!function_exists('get_field') || !$front_page_id) return '';
    $v = get_field($base . $sfx, $front_page_id);
    if (is_array($v)) return isset($v['url']) ? (string) $v['url'] : '';
    return is_string($v) ? $v : '';
};
$hireai_v360_url = function ($base, $lang_code = null) use ($lang, $front_page_id) {
    if (!function_exists('get_field') || !$front_page_id) return '';
    $lang_code = $lang_code ?: $lang;
    $sfx = ($lang_code === 'en') ? '_en' : '_zh';
    $value = get_field($base . $sfx, $front_page_id);
    if (!is_string($value) || trim($value) === '') {
        $value = get_field($base, $front_page_id);
    }
    return is_string($value) && trim($value) !== '' ? hireai_localized_url(trim($value), $lang_code) : '';
};

$hireai_v360_image_url = function ($base, $lang_code = null) use ($lang, $front_page_id) {
    if (!function_exists('get_field') || !$front_page_id) return '';
    $lang_code = $lang_code ?: $lang;
    $sfx = ($lang_code === 'en') ? '_en' : '_zh';
    $v = get_field($base . $sfx, $front_page_id);
    if (is_null($v) || $v === '' || $v === false) {
        $v = get_field($base, $front_page_id);
    }
    if (is_array($v) && !empty($v['url'])) return (string) $v['url'];
    if (is_string($v)) return $v;
    return '';
};

/* ═══════════════════════════════════════════════════════════════════════
   ② 解决方案区域 — 当前语言 WC 商品（1-4 张，实际数量直出）
   ═══════════════════════════════════════════════════════════════════════ */
$sol_section_kicker = $hireai_v360('fp_solutions_kicker',       $lang) ?: hireai_field_lang('fp_solutions_kicker',       $lang, $is_en ? 'Industry Empowerment' : '行业赋能', $front_page_id);
$sol_section_title  = $hireai_v360('fp_solutions_title',        $lang) ?: hireai_field_lang('fp_solutions_title',        $lang, $is_en ? 'AI Solutions' : 'AI 解决方案', $front_page_id);
$sol_section_sub    = $hireai_v360('fp_solutions_subtitle',     $lang) ?: hireai_field_lang('fp_solutions_subtitle',     $lang, $is_en ? 'Bespoke intelligent solutions across industries.' : '面向多元行业，打造量身定制的智能解决方案。', $front_page_id);
$sol_explore_label  = $hireai_v360('fp_solutions_explore_label',$lang) ?: hireai_field_lang('fp_solutions_explore_label',$lang, $is_en ? 'Explore More' : '探索更多', $front_page_id);
$sol_explore_url    = $hireai_v360_url('fp_solutions_explore_url') ?: hireai_field('fp_solutions_explore_url', home_url('/ai-solutions/'), $front_page_id);

$solution_result = hireai_get_solution_products_result([
    'featured' => true,
    'per_page' => 4,
    'language' => $lang,
]);
$solutions = $solution_result['items'];

/* v3.11.5: 精选方案不足 4 个时，用当前语言最新已发布商品补足。 */
if (!empty($solutions) && count($solutions) < 4) {
    $solution_ids = wp_list_pluck($solutions, 'id');
    $latest_solutions = hireai_get_solution_products_result([
        'featured' => false,
        'per_page' => 12,
        'language' => $lang,
    ])['items'];

    foreach ($latest_solutions as $latest_solution) {
        if (count($solutions) >= 4) {
            break;
        }
        if (in_array((int) $latest_solution['id'], array_map('intval', $solution_ids), true)) {
            continue;
        }
        $solutions[] = $latest_solution;
        $solution_ids[] = (int) $latest_solution['id'];
    }
}

/* v3.11.7: 完全没有已发布方案时使用本地 4 卡兜底，保证首页区块完整。 */
if (empty($solutions)) {
    $solution_defaults = [
        [
            'title' => $is_en ? 'Brand VI Solution' : '品牌VI方案',
            'desc'  => $is_en ? 'Build a coherent brand identity with AI-generated visual systems.' : '用 AI 视觉系统打造一致且有质感的品牌识别。',
            'tag'   => $is_en ? 'Brand Design' : '品牌设计',
            'image' => $home . '/assets/img/defaults/solution-1.jpg',
        ],
        [
            'title' => $is_en ? 'Intelligent Support Suite' : '智能客服矩阵',
            'desc'  => $is_en ? 'Resolve enquiries faster with multilingual digital assistants.' : '通过多语言数字助手更快响应客户咨询。',
            'tag'   => $is_en ? 'Customer Service' : '客户服务',
            'image' => $home . '/assets/img/defaults/solution-2.jpg',
        ],
        [
            'title' => $is_en ? 'Data Insight Assistant' : '数据洞察助手',
            'desc'  => $is_en ? 'Turn business data into clear, decision-ready reports.' : '把业务数据转成清晰的决策报告。',
            'tag'   => $is_en ? 'Data Analysis' : '数据分析',
            'image' => $home . '/assets/img/defaults/solution-3.jpg',
        ],
        [
            'title' => $is_en ? 'Workflow Automation' : '流程自动化',
            'desc'  => $is_en ? 'Connect teams and systems to reduce repetitive operations.' : '连接团队与系统，减少重复运营工作。',
            'tag'   => $is_en ? 'Operations' : '运营效率',
            'image' => $home . '/assets/img/defaults/solution-4.jpg',
        ],
    ];

    foreach ($solution_defaults as $solution_default) {
        $solutions[] = [
            'title' => $solution_default['title'],
            'desc' => $solution_default['desc'],
            'tag' => $solution_default['tag'],
            'image' => $solution_default['image'],
            'permalink' => $sol_explore_url,
            'price_html' => '',
        ];
    }
}

/* v3.11.7: DTO 键名与首页模板统一，避免 excerpt/permalink 被读成未定义键。 */
$solutions = array_map(function ($solution_product) use ($sol_explore_url) {
    return [
        'title' => (string) ($solution_product['title'] ?? ''),
        'desc' => (string) ($solution_product['desc'] ?? $solution_product['excerpt'] ?? ''),
        'tag' => (string) ($solution_product['tag'] ?? ''),
        'img' => (string) ($solution_product['image'] ?? ''),
        'url' => (string) ($solution_product['url'] ?? $solution_product['permalink'] ?? $sol_explore_url),
        'price_html' => (string) ($solution_product['price_html'] ?? ''),
    ];
}, $solutions);

/* v3.11.4: 每张方案卡使用本地封面兜底，避免缺少特色图时退化成灰色空块。 */
$solution_fallback_images = [
    $home . '/assets/img/defaults/solution-4.jpg',
    $home . '/assets/img/defaults/solution-2.jpg',
    $home . '/assets/img/defaults/solution-1.jpg',
    $home . '/assets/img/defaults/solution-3.jpg',
];

foreach ($solutions as $solution_index => $solution_product) {
    $solutions[$solution_index]['img'] = '' !== $solution_product['img']
        ? $solution_product['img']
        : $solution_fallback_images[$solution_index % 4];
}
/* ═══════════════════════════════════════════════════════════════════════
   ③ Cases & Insights — 双层 fallback (NEW ACF repeater → 旧 ACF + 默认值)
   ═══════════════════════════════════════════════════════════════════════ */
$cases_kicker        = $hireai_v360('fp_cases_kicker',        $lang) ?: hireai_field_lang('fp_cases_kicker',        $lang, $is_en ? 'Frontier Vision' : '前沿视野', $front_page_id);
$cases_title         = $hireai_v360('fp_cases_title',         $lang) ?: hireai_field_lang('fp_cases_title',         $lang, $is_en ? 'Cases & Insights' : '案例 & 洞察', $front_page_id);
$cases_sub           = $hireai_v360('fp_cases_subtitle',      $lang) ?: hireai_field_lang('fp_cases_subtitle',      $lang, $is_en ? 'See how digital employees transform operations.' : '见证数字员工如何改变企业的运营方式。', $front_page_id);
$cases_explore_label = $hireai_v360('fp_cases_explore_label', $lang) ?: hireai_field_lang('fp_cases_explore_label', $lang, $is_en ? 'Explore More' : '探索更多', $front_page_id);
$cases_explore_url   = $hireai_v360_url('fp_cases_explore_url') ?: hireai_field('fp_cases_explore_url', home_url('/cases-insights/'), $front_page_id);

/* Major case — NEW ACF 优先 */
$major_title_v360 = $hireai_v360('fp_case_major_title', $lang);
$major_label_v360 = $hireai_v360('fp_case_major_label', $lang);
$major_desc_v360  = $hireai_v360('fp_case_major_desc',  $lang);
$major_image_v360 = $hireai_v360_image_url('fp_case_major_image');

$major_fallback_image = function_exists('wp_get_attachment_image_url') ? (string) wp_get_attachment_image_url(2921, 'full') : '';
if ($major_fallback_image === '') {
    $major_fallback_image = $home . '/assets/img/defaults/case-2.jpg';
}
$major_fallback_url = $is_en
    ? (function_exists('hireai_site_root_url') ? untrailingslashit(hireai_site_root_url()) . '/en/beauty-ecommerce-dtc-visual-design-case/' : home_url('/en/beauty-ecommerce-dtc-visual-design-case/'))
    : (function_exists('get_permalink') && get_permalink(2907) ? (string) get_permalink(2907) : home_url('/cases-insights/'));

$major_case = [
    'label' => $major_label_v360 ?: hireai_field_lang('fp_case_major_label', $lang, $is_en ? 'Partnership Case' : '合作案例', $front_page_id),
    'title' => $major_title_v360 ?: hireai_field_lang('fp_case_major_title', $lang, $is_en ? 'Beauty E-commerce | DTC Visual Design Case | KV, Homepage and PDP' : '美妆电商｜B2C/D2C独立站视觉设计案例｜全案拆解', $front_page_id),
    'desc'  => $major_desc_v360  ?: hireai_field_lang('fp_case_major_desc',  $lang, $is_en ? 'Key visual, homepage and product pages — one visual system ready to launch.' : '从主视觉、首页到详情页，一套能直接上架的电商视觉。', $front_page_id),
    'img'   => $major_image_v360 ?: hireai_image('fp_case_major_image', $major_fallback_image, $front_page_id),
    'url'   => $hireai_v360_url('fp_case_major_url') ?: $major_fallback_url,
];

/* Minor cases — Layer 1: NEW ACF repeater; Layer 2: 旧 fp_case1/2 + 默认值 */
$side_cases = [];
$_v360_minor = function_exists('get_field') && $front_page_id ? get_field('fp_cases_minor_repeater', $front_page_id) : null;
if (is_array($_v360_minor) && !empty($_v360_minor)) {
    foreach (array_slice($_v360_minor, 0, 6) as $_row) {
        if (!is_array($_row)) continue;
        $_t = $is_en ? ($_row['title_en'] ?? '') : ($_row['title_zh'] ?? '');
        if (!is_string($_t) || $_t === '') continue;
        $_img = '';
        if (!empty($_row['image'])) {
            if (function_exists('site_image_url_resolve')) {
                $_img = (string) site_image_url_resolve($_row['image'], '');
            } elseif (is_array($_row['image']) && !empty($_row['image']['url'])) {
                $_img = (string) $_row['image']['url'];
            }
        }
        $_url = $is_en ? ($_row['url_en'] ?? '') : ($_row['url_zh'] ?? '');
        $_url = is_string($_url) ? trim($_url) : '';
        if ($_url === '' && !empty($_row['url'])) {
            $_url = trim((string) $_row['url']);
        }
        if ($_url !== '') {
            $_url = hireai_localized_url($_url, $lang);
        } else {
            $_url = $is_en
                ? (function_exists('hireai_site_root_url') ? untrailingslashit(hireai_site_root_url()) . '/en/cases-insights-2/' : home_url('/en/cases-insights-2/'))
                : home_url('/cases-insights/');
        }
        $side_cases[] = [
            'tag'   => $is_en ? ($_row['tag_en'] ?? '') : ($_row['tag_zh'] ?? ''),
            'title' => $_t,
            'desc'  => $is_en ? ($_row['desc_en'] ?? '') : ($_row['desc_zh'] ?? ''),
            'img'   => $_img,
            'url'   => $_url,
        ];
    }
}
if (count($side_cases) < 2) {
    $home_root = function_exists('hireai_site_root_url') ? untrailingslashit(hireai_site_root_url()) : untrailingslashit(home_url('/'));
    foreach ([1, 2] as $i) {
        if (count($side_cases) >= 2) break;
        $dflt_zh = [
            1 => ['tag' => '合作案例', 'title' => '机器人行业｜视觉设计案例｜品牌视觉与 PPT 模板创作', 'desc' => '为机器人品牌做一套可复用的视觉与演示模板，从主视觉到页模板一次打通。', 'img_id' => 2648, 'img' => 'case-1', 'url' => function_exists('get_permalink') && get_permalink(2638) ? (string) get_permalink(2638) : home_url('/cases-insights/')],
            2 => ['tag' => '合作案例', 'title' => '制造业|OEM/ODM代工厂品牌升级案例', 'desc' => '把工厂的产能与工艺，翻译成客户看得懂的品牌语言。', 'img_id' => 3294, 'img' => 'case-3', 'url' => function_exists('get_permalink') && get_permalink(2884) ? (string) get_permalink(2884) : home_url('/cases-insights/')],
        ];
        $dflt_en = [
            1 => ['tag' => 'Partnership Case', 'title' => 'Robotics | Visual Design Case | Brand Visual & Deck Templates', 'desc' => 'A reusable visual and presentation system for a robotics brand — key visual, page layouts and deck templates in one language.', 'img_id' => 2648, 'img' => 'case-1', 'url' => $home_root . '/en/robotics-brand-visual-deck-templates/'],
            2 => ['tag' => 'Partnership Case', 'title' => 'Manufacturing | OEM/ODM Brand Upgrade Case', 'desc' => 'Turning factory capability and process into a brand language clients can read.', 'img_id' => 3294, 'img' => 'case-3', 'url' => $home_root . '/en/manufacturing-30-year-oem-brand/'],
        ];
        $d = $is_en ? $dflt_en[$i] : $dflt_zh[$i];
        $fallback_img = function_exists('wp_get_attachment_image_url') ? (string) wp_get_attachment_image_url((int) $d['img_id'], 'full') : '';
        if ($fallback_img === '') {
            $fallback_img = $home . '/assets/img/defaults/' . $d['img'] . '.jpg';
        }
        $side_cases[] = [
            'tag'   => hireai_field_lang("fp_case{$i}_tag",   $lang, $d['tag'], $front_page_id),
            'title' => hireai_field_lang("fp_case{$i}_title", $lang, $d['title'], $front_page_id),
            'desc'  => hireai_field_lang("fp_case{$i}_desc",  $lang, $d['desc'], $front_page_id),
            'img'   => hireai_image("fp_case{$i}_image", $fallback_img, $front_page_id),
            'url'   => hireai_field("fp_case{$i}_url", $d['url'], $front_page_id),
        ];
    }
}

/* v3.14.22: 文章「首页展示 + 排序」优先于上面的默认案例。
   有标记文章时：第 1 篇主卡，第 2/3 篇侧卡；不足 3 篇用现有默认按顺序补位。
   没有任何标记文章时，完全保留上面的现有默认。
   v3.14.33: 按当前语言分类路由；上方案例位只取案例分类并显式排除洞察分类。 */
$home_case_category_ids    = $is_en ? [165] : [156];
$home_insight_category_ids = $is_en ? [171] : [45];
$home_case_query_args = [
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'posts_per_page'      => 3,
    'meta_key'            => 'case_home_order',
    'orderby'             => 'meta_value_num',
    'order'               => 'ASC',
    'ignore_sticky_posts' => true,
    'no_found_rows'       => true,
    'meta_query'          => [
        [
            'key'     => 'case_on_home',
            'value'   => '1',
            'compare' => '=',
            'type'    => 'NUMERIC',
        ],
    ],
    'tax_query'           => [
        'relation' => 'AND',
        [
            'taxonomy' => 'category',
            'field'    => 'term_id',
            'terms'    => $home_case_category_ids,
            'operator' => 'IN',
        ],
        [
            'taxonomy' => 'category',
            'field'    => 'term_id',
            'terms'    => $home_insight_category_ids,
            'operator' => 'NOT IN',
        ],
    ],
];
if (function_exists('pll_current_language')) {
    $home_case_query_args['lang'] = $lang;
}
$home_case_query = new WP_Query($home_case_query_args);

if (!empty($home_case_query->posts)) {
    $default_major_case = $major_case;
    $default_side_cases = array_values($side_cases);

    $hireai_case_url_key = static function ($url) {
        $url = is_string($url) ? trim($url) : '';
        if ($url === '') {
            return '';
        }
        $url = (string) preg_replace('/[?#].*$/', '', $url);
        return untrailingslashit($url);
    };
    $hireai_case_trim = static function ($text, $limit = 60) {
        $text = trim((string) preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $text)));
        if ($text === '') {
            return '';
        }
        if (function_exists('mb_strlen') && function_exists('mb_substr')) {
            return mb_strlen($text) > $limit ? mb_substr($text, 0, $limit) . '…' : $text;
        }
        if (preg_match_all('/./us', $text, $chars) && is_array($chars[0])) {
            return count($chars[0]) > $limit ? implode('', array_slice($chars[0], 0, $limit)) . '…' : $text;
        }
        return strlen($text) > $limit ? substr($text, 0, $limit) . '…' : $text;
    };

    $case_fallback_images = [
        (string) ($default_major_case['img'] ?? $major_fallback_image),
        (string) ($default_side_cases[0]['img'] ?? $major_fallback_image),
        (string) ($default_side_cases[1]['img'] ?? ($default_side_cases[0]['img'] ?? $major_fallback_image)),
    ];

    $home_cases = [];
    foreach (array_values($home_case_query->posts) as $case_index => $case_post) {
        if (!($case_post instanceof WP_Post)) {
            continue;
        }

        $case_id     = (int) $case_post->ID;
        $case_suffix = $is_en ? '_en' : '_zh';

        /* v3.14.24: 卡片标题一律沿用文章原标题，不再读取 case_home_title_* 字段。 */
        $case_title = (string) get_the_title($case_id);

        $case_desc = trim((string) get_post_meta($case_id, 'case_home_desc' . $case_suffix, true));
        if ($case_desc === '') {
            $case_desc = (string) $case_post->post_excerpt;
            if (trim($case_desc) === '') {
                $case_desc = (string) $case_post->post_content;
            }
            $case_desc = $hireai_case_trim($case_desc, 60);
        }

        $case_img = '';
        $thumb_id = (int) get_post_thumbnail_id($case_post);
        if ($thumb_id > 0) {
            $case_img = (string) wp_get_attachment_image_url($thumb_id, 'full');
        }
        if ($case_img === '') {
            $case_img = $case_fallback_images[$case_index] ?? $major_fallback_image;
        }

        $case_label = $is_en ? 'Partnership Case' : '合作案例';
        $home_cases[] = [
            'post_id' => $case_id,
            'label'   => $case_label,
            'tag'     => $case_label,
            'title'   => $case_title,
            'desc'    => $case_desc,
            'img'     => $case_img,
            'url'     => (string) get_permalink($case_post),
        ];
    }

    if (!empty($home_cases)) {
        $major_case = $home_cases[0];
        $side_cases = array_slice($home_cases, 1, 2);

        if (count($side_cases) < 2) {
            $used_case_keys = [];
            foreach (array_merge([$major_case], $side_cases) as $used_case) {
                $used_url = $hireai_case_url_key($used_case['url'] ?? '');
                if ($used_url !== '') {
                    $used_case_keys['url:' . $used_url] = true;
                }
                $used_title = trim((string) ($used_case['title'] ?? ''));
                if ($used_title !== '') {
                    $used_case_keys['title:' . $used_title] = true;
                }
            }

            $fallback_cases = array_merge([$default_major_case], array_slice($default_side_cases, 0, 2));
            foreach ($fallback_cases as $fallback_case) {
                if (count($side_cases) >= 2) {
                    break;
                }
                if (!is_array($fallback_case) || trim((string) ($fallback_case['title'] ?? '')) === '') {
                    continue;
                }
                $fallback_url   = $hireai_case_url_key($fallback_case['url'] ?? '');
                $fallback_title = trim((string) ($fallback_case['title'] ?? ''));
                if (($fallback_url !== '' && isset($used_case_keys['url:' . $fallback_url]))
                    || ($fallback_title !== '' && isset($used_case_keys['title:' . $fallback_title]))) {
                    continue;
                }
                $fallback_case['tag'] = (string) ($fallback_case['tag'] ?? ($fallback_case['label'] ?? ''));
                if ($fallback_case['tag'] === '') {
                    $fallback_case['tag'] = $is_en ? 'Partnership Case' : '合作案例';
                }
                $side_cases[] = $fallback_case;
                if ($fallback_url !== '') {
                    $used_case_keys['url:' . $fallback_url] = true;
                }
                if ($fallback_title !== '') {
                    $used_case_keys['title:' . $fallback_title] = true;
                }
            }
        }
    }
}

/* v3.14.33: 首页新增「洞察」一排（3 张 4:5 卡片），按当前语言洞察分类取文章。
   勾选 case_on_home=1 时按 case_home_order 升序；未勾选或不足 3 篇时，剩余位置
   使用洞察页同一套静态补位卡。 */
$home_insight_query_args = [
    'post_type'           => 'post',
    'post_status'         => 'publish',
    'posts_per_page'      => 3,
    'meta_key'            => 'case_home_order',
    'orderby'             => 'meta_value_num',
    'order'               => 'ASC',
    'ignore_sticky_posts' => true,
    'no_found_rows'       => true,
    'meta_query'          => [
        [
            'key'     => 'case_on_home',
            'value'   => '1',
            'compare' => '=',
            'type'    => 'NUMERIC',
        ],
    ],
    'tax_query'           => [
        [
            'taxonomy' => 'category',
            'field'    => 'term_id',
            'terms'    => $home_insight_category_ids,
            'operator' => 'IN',
        ],
    ],
];
if (function_exists('pll_current_language')) {
    $home_insight_query_args['lang'] = $lang;
}
$home_insight_query = new WP_Query($home_insight_query_args);
$home_insight_posts = !empty($home_insight_query->posts) ? array_values($home_insight_query->posts) : [];

if (empty($home_insight_posts)) {
    $home_insight_latest_args = [
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'posts_per_page'      => 3,
        'orderby'             => 'date',
        'order'               => 'DESC',
        'ignore_sticky_posts' => true,
        'no_found_rows'       => true,
        'tax_query'           => [
            [
                'taxonomy' => 'category',
                'field'    => 'term_id',
                'terms'    => $home_insight_category_ids,
                'operator' => 'IN',
            ],
        ],
    ];
    if (function_exists('pll_current_language')) {
        $home_insight_latest_args['lang'] = $lang;
    }
    $home_insight_latest_query = new WP_Query($home_insight_latest_args);
    $home_insight_posts = !empty($home_insight_latest_query->posts) ? array_values($home_insight_latest_query->posts) : [];
}

$home_insight_cards = [];
foreach (array_slice($home_insight_posts, 0, 3) as $insight_post) {
    if (!($insight_post instanceof WP_Post)) {
        continue;
    }

    $insight_post_id = (int) $insight_post->ID;
    $insight_title = function_exists('get_the_title') ? (string) get_the_title($insight_post_id) : (string) $insight_post->post_title;

    $insight_excerpt = '';
    if (function_exists('has_excerpt') && has_excerpt($insight_post_id) && function_exists('get_the_excerpt')) {
        $insight_excerpt = trim((string) get_the_excerpt($insight_post_id));
    }
    if ($insight_excerpt === '') {
        $insight_raw_text = trim((string) $insight_post->post_excerpt) !== ''
            ? (string) $insight_post->post_excerpt
            : (string) $insight_post->post_content;
        $insight_raw_text = function_exists('wp_strip_all_tags') ? wp_strip_all_tags($insight_raw_text) : strip_tags($insight_raw_text);
        $insight_excerpt = function_exists('wp_trim_words')
            ? wp_trim_words($insight_raw_text, 28, '…')
            : trim($insight_raw_text);
    }

    $insight_subtitle = trim((string) hireai_field_lang('insight_subtitle', $lang, '', $insight_post_id));
    $insight_desc = $insight_subtitle !== '' ? $insight_subtitle : $insight_excerpt;

    $insight_cats = function_exists('get_the_category') ? get_the_category($insight_post_id) : [];
    $insight_cat_name = !empty($insight_cats) && isset($insight_cats[0]->name) ? (string) $insight_cats[0]->name : '';
    $insight_cat = trim((string) hireai_field_lang('insight_cat', $lang, $insight_cat_name, $insight_post_id));
    if ($insight_cat === '') {
        $insight_cat = $insight_cat_name;
    }

    $insight_date = function_exists('get_the_date') ? (string) get_the_date('Y.m.d', $insight_post_id) : '';
    $insight_read_time = trim((string) hireai_field_lang('insight_read_time', $lang, $insight_date, $insight_post_id));
    if ($insight_read_time === '') {
        $insight_read_time = $insight_date;
    }

    $insight_img = '';
    if (function_exists('get_field')) {
        $insight_cover = get_field('insight_cover_image', $insight_post_id);
        if (!empty($insight_cover) && function_exists('site_image_url_resolve')) {
            $insight_img = (string) site_image_url_resolve($insight_cover, '');
        }
    }
    if ($insight_img === '' && function_exists('get_the_post_thumbnail_url')) {
        $insight_img = (string) get_the_post_thumbnail_url($insight_post_id, 'large');
    }

    $insight_url = function_exists('get_permalink') ? (string) get_permalink($insight_post_id) : '';
    if ($insight_url !== '' && function_exists('hireai_localized_url')) {
        $insight_url = hireai_localized_url($insight_url, $lang);
    }

    $home_insight_cards[] = [
        'source'     => 'post',
        'img'        => $insight_img,
        'alt'        => $insight_title,
        'cat'        => $insight_cat,
        'title_pre'  => $insight_title,
        'title_em'   => '',
        'title_post' => '',
        'desc'       => $insight_desc,
        'rt'         => $insight_read_time,
        'url'        => $insight_url,
    ];
}

/* 与 page-cases-insights.php 旧版静态兜底保持同文案、同 4:5 占位图。 */
$home_insight_placeholders = $is_en ? [
    1 => ['cat' => 'Aesthetics', 'title_pre' => 'The Ghost in the Machine: ', 'title_em' => 'Defining', 'title_post' => ' AI Beauty', 'desc' => 'Moving beyond uncanny valley into hyper-stylized digital.', 'rt' => '8 MIN READ'],
    2 => ['cat' => 'Technology', 'title_pre' => 'Neural Networks & Silk: ', 'title_em' => 'Future', 'title_post' => ' Service', 'desc' => 'Scaling personalized attention without losing human touch.', 'rt' => '12 MIN READ'],
    3 => ['cat' => 'Strategy', 'title_pre' => 'The New White Glove: ', 'title_em' => 'AI', 'title_post' => ' as Ultimate Concierge', 'desc' => 'Loyalty evolution in automated high-end experiences.', 'rt' => '6 MIN READ'],
] : [
    1 => ['cat' => 'Aesthetics', 'title_pre' => '机器中的幽灵：', 'title_em' => '定义', 'title_post' => ' AI 之美', 'desc' => '为何传统品牌正走向超风格化的数字表达。', 'rt' => '8 分钟阅读'],
    2 => ['cat' => 'Technology', 'title_pre' => '神经网络与丝绸：', 'title_em' => '未来', 'title_post' => ' 服务的织物', 'desc' => '在不失去专属触感的前提下扩展个性化关怀。', 'rt' => '12 分钟阅读'],
    3 => ['cat' => 'Strategy', 'title_pre' => '新白手套：', 'title_em' => 'AI', 'title_post' => ' 作为终极礼宾', 'desc' => '审视自动化高端体验时代中忠诚度的演变。', 'rt' => '6 分钟阅读'],
];
$home_insight_fallback_url = function_exists('hireai_localized_url')
    ? hireai_localized_url(home_url('/category/insights/'), $lang)
    : home_url('/category/insights/');
while (count($home_insight_cards) < 3) {
    $placeholder_index = count($home_insight_cards) + 1;
    $placeholder = $home_insight_placeholders[$placeholder_index] ?? $home_insight_placeholders[3];
    $home_insight_cards[] = [
        'source'     => 'static',
        'img'        => '',
        'alt'        => '',
        'cat'        => $placeholder['cat'],
        'title_pre'  => $placeholder['title_pre'],
        'title_em'   => $placeholder['title_em'],
        'title_post' => $placeholder['title_post'],
        'desc'       => $placeholder['desc'],
        'rt'         => $placeholder['rt'],
        'url'        => $home_insight_fallback_url,
    ];
}

/* ═══════════════════════════════════════════════════════════════════════
   ④ FAQ — 双层 fallback (NEW ACF repeater → 旧 fp_faq1..3 + 默认值)
   ═══════════════════════════════════════════════════════════════════════ */
$faq_kicker        = $hireai_v360('fp_faq_kicker',        $lang) ?: hireai_field_lang('fp_faq_kicker',        $lang, $is_en ? 'FAQ' : '常见问题', $front_page_id);
$faq_title         = $hireai_v360('fp_faq_title',         $lang) ?: hireai_field_lang('fp_faq_title',         $lang, $is_en ? 'Answers to your questions about digital employees.' : '解答关于数字员工的疑虑，开启智能新纪元。', $front_page_id);
/* v3.7.5: 删除死变量 $faq_sub（fp_faq_subtitle 从未被渲染，FAQ 副标题走 fp_faq_title） */
$faq_explore_label = $hireai_v360('fp_faq_explore_label', $lang) ?: hireai_field_lang('fp_faq_explore_label', $lang, $is_en ? 'Explore More' : '探索更多', $front_page_id);
$faq_explore_url   = $hireai_v360_url('fp_faq_explore_url') ?: hireai_field('fp_faq_explore_url', home_url('/faq/'), $front_page_id);

$faq_items = [];
$_v360_faq = function_exists('get_field') && $front_page_id ? get_field('fp_faq_repeater', $front_page_id) : null;
if (is_array($_v360_faq) && !empty($_v360_faq)) {
    foreach (array_slice($_v360_faq, 0, 10) as $_row) {
        if (!is_array($_row)) continue;
        $_q = $is_en ? ($_row['question_en'] ?? '') : ($_row['question_zh'] ?? '');
        if (!is_string($_q) || trim($_q) === '') continue;
        $faq_items[] = [
            'q' => $_q,
            'a' => $is_en ? ($_row['answer_en'] ?? '') : ($_row['answer_zh'] ?? ''),
        ];
    }
}
if (count($faq_items) < 5) {
    foreach ([1, 2, 3, 4, 5] as $i) {
        if (count($faq_items) >= 5) break;
        $dflt = [
            1 => ['q' => '定制一位数字员工需要多长时间？', 'a' => '这取决于定制的复杂程度。基础模型微调通常需要 2–4 周，而完全定制化（包括独特外观建模、声音克隆和深度行业知识库训练）可能需要 8–12 周。'],
            2 => ['q' => '数字员工的知识库可以实时更新吗？', 'a' => '是的，我们的系统支持通过 API 进行实时知识库更新。您可以随时添加新的产品信息、政策变更或行业动态，确保数字员工始终掌握最新资讯。'],
            3 => ['q' => '如何保障数据隐私与安全？',         'a' => '我们采用企业级加密标准，所有交互数据均在本地或专属私有云中处理。我们严格遵守全球数据保护法规，确保您的商业机密与客户隐私绝对安全。'],
            4 => ['q' => '合作流程和交付周期是怎样的？',       'a' => '我们通常按照需求梳理、方案确认、制作交付和上线优化四个阶段推进。标准项目一般需要 2–4 周，复杂定制项目会根据功能范围提供专属排期。'],
            5 => ['q' => '支持哪些语言和付款方式？',           'a' => '数字员工目前支持中文、英文等主流语言，可按业务需求扩展语种。我们支持对公转账及主流国际支付方式，具体条款会在合作确认阶段书面明确。'],
        ];
        $dflt_en = [
            1 => ['q' => 'How long does it take to customize a digital employee?', 'a' => 'This depends on the complexity of the customization. Basic model fine-tuning typically takes 2-4 weeks, while full customization may require 8-12 weeks.'],
            2 => ['q' => "Can a digital employee's knowledge base be updated in real-time?", 'a' => 'Yes, our system supports real-time knowledge base updates via API.'],
            3 => ['q' => 'How do you ensure data privacy and security?', 'a' => 'We employ enterprise-grade encryption standards. All interaction data is processed in local or dedicated private clouds.'],
            4 => ['q' => 'What are the collaboration process and delivery timelines?', 'a' => 'We typically work through requirements, solution confirmation, production delivery, and launch optimization. Standard projects usually take 2–4 weeks, while complex custom projects receive a dedicated schedule based on scope.'],
            5 => ['q' => 'Which languages and payment methods are supported?', 'a' => 'Digital employees currently support Chinese, English, and other major languages, with additional languages available by business need. We support corporate transfers and major international payment methods; exact terms are confirmed in writing at the engagement stage.'],
        ];
        $d = $is_en ? $dflt_en[$i] : $dflt[$i];
        $faq_items[] = [
            'q' => hireai_field_lang("fp_faq{$i}_q", $lang, $d['q'], $front_page_id),
            'a' => hireai_field_lang("fp_faq{$i}_a", $lang, $d['a'], $front_page_id),
        ];
    }
}

/* v3.14.4: 首页 FAQ 置顶插入一条（ACF 可编辑，空值用默认文案；已手填同题则不重复） */
$faq0_default_q = $is_en
    ? 'General AI models and AI tools are already powerful — why do I still need HireAIPeople\'s "AI employees + human experts" model?'
    : '既然通用大模型和 AI 工具已经很强大，为什么还需要跟聘AI合作"AI员工+人工专家"的模式？';
$faq0_default_a = $is_en
    ? 'Because your time and professional judgment are valuable. You understand your industry, your customers, the problems your business faces, and the real constraints on the ground. But exploring AI tools, learning how to use them, and managing complex AI workflows takes away from the time you spend on what you do best. That is exactly where we come in: you bring the industry knowledge, goals, and real requirements; our human experts act as the bridge, translating them into actionable plans, coordinating dedicated AI employees, and reviewing the final results. You focus on the business — we focus on making AI serve the business.'
    : '因为你的时间和专业判断很宝贵。你懂你的行业、客户、业务难题和现场的真实约束；但摸索 AI 工具、学习怎么用、管理复杂的 AI 工作流，会占掉你最擅长的那部分时间。这正是我们的位置：你带来行业知识、目标和真实需求，我们的人工专家作为桥梁，把它们翻译成可执行的方案，协调专属 AI 员工，并审核最终结果。你专注业务，我们专注让 AI 为业务服务。';
$faq0_q = hireai_field_lang('fp_faq0_q', $lang, $faq0_default_q, $front_page_id);
$faq0_a = hireai_field_lang('fp_faq0_a', $lang, $faq0_default_a, $front_page_id);
$faq0_q = (is_string($faq0_q) && trim($faq0_q) !== '') ? trim($faq0_q) : $faq0_default_q;
$faq0_a = (is_string($faq0_a) && trim($faq0_a) !== '') ? trim($faq0_a) : $faq0_default_a;
$faq0_normalize = function ($text) {
    $text = is_string($text) ? preg_replace('/\s+/u', '', trim($text)) : '';
    $text = is_string($text) ? $text : '';
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
};
$faq0_q_key = $faq0_normalize($faq0_q);
$faq0_duplicate = false;
if ($faq0_q_key !== '') {
    foreach ($faq_items as $faq_existing) {
        $faq_existing_key = $faq0_normalize(isset($faq_existing['q']) ? $faq_existing['q'] : '');
        if ($faq_existing_key === '') continue;
        $faq0_pos = function_exists('mb_strpos') ? mb_strpos($faq_existing_key, $faq0_q_key) : strpos($faq_existing_key, $faq0_q_key);
        $faq_existing_pos = function_exists('mb_strpos') ? mb_strpos($faq0_q_key, $faq_existing_key) : strpos($faq0_q_key, $faq_existing_key);
        if ($faq_existing_key === $faq0_q_key || $faq0_pos !== false || $faq_existing_pos !== false) {
            $faq0_duplicate = true;
            break;
        }
    }
}
if (!$faq0_duplicate) {
    array_unshift($faq_items, ['q' => $faq0_q, 'a' => $faq0_a]);
}

/* ═══════════════════════════════════════════════════════════════════════
   ⑤ CTA — NEW ACF 优先 → 旧字段 fallback
   ═══════════════════════════════════════════════════════════════════════ */
$cta_kicker    = $hireai_v360('fp_cta_kicker',        $lang) ?: ($is_en ? 'Human Expertise + AI. Creating More Together.' : 'AI + 人工，携手共创');
$cta_title     = $hireai_v360('fp_cta_title',         $lang) ?: hireai_field_lang('fp_cta_title',    $lang, $is_en ? 'Start Your AI-Powered Productivity Journey Today.' : '即刻开启 AI 提效之旅', $front_page_id);
$cta_desc      = $hireai_v360('fp_cta_subtitle',      $lang) ?: hireai_field_lang('fp_cta_subtitle',  $lang, $is_en ? 'A simpler way to get started. Faster results, made real.' : '轻装启程，快速落地', $front_page_id);
$cta_btn_title = $hireai_v360('fp_cta_button_label',  $lang) ?: hireai_field_lang('fp_cta_button_label',$lang, $is_en ? 'Explore Solutions & Pricing' : '了解方案&价格', $front_page_id);
$cta_btn_url   = $hireai_v360_url('fp_cta_button_url') ?: hireai_field('fp_cta_button_url', $is_en ? '/en/ai-solutions-2/' : '/zh/ai-solutions/', $front_page_id);
$cta_btn_2_title = hireai_field_lang('fp_cta_secondary_button_label', $lang, $is_en ? 'Talk to a Human Expert' : '联系人工顾问', $front_page_id);
$cta_btn_2_url   = hireai_field('fp_cta_secondary_button_url', $is_en ? '/en/contact-2/' : '/zh/contact/', $front_page_id);


/* i18n text */
$t = [
    'expand'   => $is_en ? 'Expand answer'  : '展开答案',
    'collapse' => $is_en ? 'Collapse answer' : '收起答案',
];
?>

<!-- ═══════════════════════════════════════════════════════════════════════
     页面专有样式（hireai-fp-* 命名空间；对齐设计基准）
     ═══════════════════════════════════════════════════════════════════════ -->
<style>
/* ── Reset / Base ──────────────────────────────────────────────────── */
.hireai-fp{box-sizing:border-box;margin:0;padding:0;background:var(--surface,#faf9f9);color:#1a1c1c;font-family:'Inter','Noto Sans SC',-apple-system,BlinkMacSystemFont,sans-serif;line-height:1.6;overflow-x:hidden;}
.hireai-fp *,.hireai-fp *::before,.hireai-fp *::after{box-sizing:border-box;}
.hireai-fp img{display:block;max-width:100%;height:auto;}
.hireai-fp-hero__bg img{height:100%;}
.hireai-fp a:not([class*="hireai-fp__btn"]){text-decoration:none;color:inherit;}
.hireai-fp button{font-family:inherit;cursor:pointer;border:0;background:none;}

/* ── Tokens（严格对齐 DESIGN.md） ─────────────────────────────────── */
.hireai-fp{
    --gold:#775a19; --gold-light:#e9c176; --gold-pale:#ffdea5;
    --gold-line:rgba(119,90,25,.18);
    --ink:#1a1c1c; --ink-muted:#444748;
    --line:rgba(196,199,199,.30);
    --surface:#faf9f9; --surface-low:#f4f3f3; --surface-white:#fff;
    --side:clamp(20px,5vw,80px);
    --max:1440px;
    --f-display:'Playfair Display','Noto Serif SC',Georgia,serif;
    --f-headline:'Playfair Display','Noto Serif SC',Georgia,serif;
    --f-body:'Inter','Noto Sans SC',-apple-system,sans-serif;
    --f-label:'Inter','Noto Sans SC',-apple-system,sans-serif;
    /* Typography tokens（严格对齐 DESIGN.md） */
    --sz-d:clamp(40px,6vw,72px);            /* display-lg  700 1.1 */
    --sz-h1:clamp(32px,4.5vw,48px);         /* headline-lg 600 1.2 */
    --sz-h2:clamp(28px,3.5vw,42px);         /* mid         600 1.2 */
    --sz-h3:clamp(20px,2vw,32px);           /* headline-md 500 1.3 */
    --sz-bl:18px; --sz-bm:16px;             /* body-lg / body-md  400 1.6 */
    --sz-lm:14px; --sz-ls:12px;             /* label-md (600 .1em) / label-sm (500 .05em); v3.3.0 sz-lm stays = label-md spec §2 */
    /* Spacing tokens（严格对齐 DESIGN.md） */
    --gap:clamp(60px,8vw,120px);            /* section-gap */
    --gutter:24px;
    /* Buttons */
    --btn-pad-y:16px; --btn-pad-x:clamp(28px,4vw,48px);
}

/* ── 通用：金质渐变斜体（hero accent 用） ──────────────────────── */
.hireai-fp__gold{
    color:#775a19;
    font-style:italic;font-weight:400;
    display:inline-block;
}

/* ── 通用：kicker 小标签（label-sm 严格对齐 DESIGN.md） ────────── */
.hireai-fp__kicker{
    display:inline-block;font-family:var(--f-label);
    font-size:var(--sz-ls);font-weight:500;line-height:1.2;
    letter-spacing:.05em;text-transform:uppercase;color:var(--gold);
    margin:0 0 16px;
}

/* ── 通用：section padding（120px） ─────────────────────────────── */
.hireai-fp__section{
    padding-block:var(--gap);
    padding-inline:var(--side);
    max-width:var(--max);
    margin-inline:auto;
}

/* ── 通用：按钮 pill（label-md 严格对齐 DESIGN.md） ─────────────── */
/* v3.0.6: min-height 56px (hireaipeople.txt 主按钮); font uses Montserrat (English body spec) */
.hireai-fp__btn{
    display:inline-flex;align-items:center;justify-content:center;
    gap:8px;cursor:pointer;text-align:center;white-space:nowrap;
    font-family:var(--f-label);font-size:var(--sz-lm);font-weight:600;
    line-height:1.2;letter-spacing:.1em;text-transform:uppercase;
    min-height:56px;
    padding:var(--btn-pad-y) var(--btn-pad-x);
    border-radius:9999px;border:1px solid transparent;
    transition:all .3s ease;
}
.hireai-fp__btn.hireai-fp__btn--primary, .hireai-fp__btn--primary.hireai-fp__btn--primary{background:#000;color:#fff!important;border-color:#000;}
.hireai-fp__btn.hireai-fp__btn--primary:hover, .hireai-fp__btn--primary.hireai-fp__btn--primary:hover{box-shadow:0 0 24px rgba(119,90,25,.45);}
.hireai-fp__btn.hireai-fp__btn--outline, .hireai-fp__btn--outline.hireai-fp__btn--outline{background:rgba(255,255,255,.7);color:#775a19!important;border:1px solid rgba(119,90,25,.45);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);}
.hireai-fp__btn.hireai-fp__btn--outline:hover, .hireai-fp__btn--outline.hireai-fp__btn--outline:hover{background:rgba(119,90,25,.12);}
.hireai-fp__btn.hireai-fp__btn--ghost, .hireai-fp__btn--ghost.hireai-fp__btn--ghost{background:transparent;color:#1a1c1c!important;border:1px solid #1a1c1c;}
.hireai-fp__btn.hireai-fp__btn--ghost:hover, .hireai-fp__btn--ghost.hireai-fp__btn--ghost:hover{background:#1a1c1c;color:#fff;}
.hireai-fp__btn.hireai-fp__btn--gold, .hireai-fp__btn--gold.hireai-fp__btn--gold{background:#775a19;color:#fff!important;border:1px solid #e9c176;}
.hireai-fp__btn.hireai-fp__btn--gold:hover, .hireai-fp__btn--gold.hireai-fp__btn--gold:hover{box-shadow:0 0 32px rgba(233,193,118,.45);transform:translateY(-1px);}

/* ═══════════════════════════════════════════════════════════════════════
   1) HERO  ── 上图下文 (图片区块 / 白底文字区 / 金色衬线标题)
   ═══════════════════════════════════════════════════════════════════════ */
.hireai-fp-hero{display:flex;flex-direction:column;width:100%;height:auto;overflow:visible;background:var(--surface-white,#fff);}
.hireai-fp-hero__bg{position:relative;left:auto;top:auto;width:100%;height:min(52vw,680px);overflow:hidden;}
.hireai-fp-hero__bg img{display:block;width:100%;height:100%;object-fit:cover;object-position:center bottom;}
.hireai-fp-hero__shade{position:absolute;inset:0;z-index:1;background:linear-gradient(180deg,rgba(23,25,27,.12) 0%,rgba(23,25,27,0) 24%,rgba(23,25,27,0) 78%,rgba(23,25,27,.22) 100%);pointer-events:none;}
.hireai-fp-hero__inner,
html body .hireai-fp .hireai-fp-hero .hireai-fp-hero__inner{position:relative;inset:auto;z-index:2;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;text-align:center;width:min(100%,920px);min-width:min(100%,920px);margin-inline:auto;padding:clamp(44px,6vw,84px) var(--side) clamp(60px,7vw,96px);background:#fff;writing-mode:horizontal-tb;}
.hireai-fp-hero__inner > *,
html body .hireai-fp .hireai-fp-hero .hireai-fp-hero__inner > *{min-width:0;max-width:100%;}
.hireai-fp-hero__kicker{margin-bottom:24px;}
.hireai-fp-hero__title{font-family:var(--f-display);font-size:var(--sz-d);font-weight:700;line-height:1.12;letter-spacing:-.02em;color:var(--gold);margin:0 0 24px;}
.hireai-fp-hero__title,
html body .hireai-fp .hireai-fp-hero .hireai-fp-hero__title{display:grid;width:100%;max-width:none;justify-items:center;}
.hireai-fp-hero__title-line,
html body .hireai-fp .hireai-fp-hero .hireai-fp-hero__title-line{display:block;width:100%;max-width:100%;overflow-wrap:break-word;writing-mode:horizontal-tb;}
.hireai-fp-hero__subtitle{font-family:var(--f-body);font-size:var(--sz-bl);font-weight:400;line-height:1.6;color:rgba(26,28,28,.80);margin:0 auto 36px;width:min(100%,680px);max-width:680px;overflow-wrap:break-word;}
/* v3.3.0: spec §4 Hero 副标题 = body-lg italic (en only); zh keeps upright */
html[lang="en"] .hireai-fp-hero__subtitle{font-style:italic;}
html[lang^="zh"] .hireai-fp-hero__title{letter-spacing:0;}
html[lang^="en"] .hireai-fp-hero__title{font-size:clamp(34px,4.55vw,49px);line-height:1.15;letter-spacing:-.03em;text-wrap:balance;}
.hireai-fp-hero__actions{display:flex;flex-wrap:wrap;justify-content:center;gap:16px;}
/* ═══════════════════════════════════════════════════════════════════════
   2) PRODUCTS  ── 设计基准 AI 数字员工 (5 人合影 16:9 → 能力卡 → CTA)
   ═══════════════════════════════════════════════════════════════════════ */
.hireai-fp-products{background:var(--surface-low,#f4f3f3);padding-block:var(--gap);padding-inline:var(--side);color:#1a1c1c;}
.hireai-fp-products__inner{max-width:var(--max);margin:0 auto;}
.hireai-fp-products__head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:24px;margin-bottom:clamp(40px,5vw,72px);padding-bottom:48px;border-bottom:1px solid var(--line);}
.hireai-fp-products__head-text{flex:1;min-width:280px;max-width:900px;}
.hireai-fp-products__title{font-family:var(--f-headline);font-size:var(--sz-h1);font-weight:600;line-height:1.2;color:#000;margin:0 0 12px;}
.hireai-fp-products__title .hireai-fp__gold{font-style:italic;font-weight:400;}
.hireai-fp-products__sub{font-family:var(--f-body);font-size:var(--sz-bm);line-height:1.6;color:var(--ink-muted);margin:0;max-width:900px;}
/* v3.14.35: 能力卡位于 5 人合影之后，桌面 4 列 / 平板与移动 2×2，压缩高度 */
.hireai-fp-cap-card{margin-bottom:clamp(24px,3vw,40px);padding:clamp(24px,2.6vw,34px);border:1px solid var(--line);border-radius:20px;background:var(--surface-white,#fff);color:var(--ink);}
.hireai-fp-cap-card__head{max-inline-size:840px;margin-bottom:clamp(14px,1.5vw,20px);}
.hireai-fp-cap-card__title{margin:0;color:var(--ink);font-family:var(--f-headline);font-size:clamp(22px,1.9vw,28px);font-weight:600;line-height:1.22;}
.hireai-fp-cap-card__sub{margin:8px 0 0;color:var(--ink-muted);font-family:var(--f-body);font-size:15.5px;line-height:1.5;}
.hireai-fp-cap-card__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 18px;margin:0;padding:0;list-style:none;}
.hireai-fp-cap-card__item{display:grid;grid-template-columns:auto minmax(0,1fr);align-items:start;gap:10px;min-inline-size:0;}
.hireai-fp-cap-card__icon{display:grid;place-items:center;inline-size:38px;block-size:38px;border:1px solid var(--gold-light);border-radius:12px;background:rgba(233,193,118,.16);color:var(--gold);}
.hireai-fp-cap-card__icon svg{display:block;inline-size:21px;block-size:21px;}
.hireai-fp-cap-card__copy{min-inline-size:0;}
.hireai-fp-cap-card__item-title{margin:0 0 5px;color:var(--ink);font-family:var(--f-body);font-size:15px;font-weight:700;line-height:1.4;overflow-wrap:break-word;}
.hireai-fp-cap-card__item-desc{margin:0;color:var(--ink-muted);font-family:var(--f-body);font-size:14.5px;line-height:1.5;overflow-wrap:break-word;}
.hireai-fp-cap-card__footer{display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;margin-top:16px;padding-top:12px;border-top:1px solid var(--line);color:var(--ink-muted);font-family:var(--f-body);font-size:13px;line-height:1.45;}
.hireai-fp-cap-card__directions-label{display:inline-flex;align-items:center;min-block-size:24px;padding:3px 9px;border:1px solid var(--gold-light);border-radius:9999px;background:var(--surface-low);color:var(--gold);font-size:12px;font-weight:600;line-height:1.2;letter-spacing:.04em;white-space:nowrap;}
.hireai-fp-cap-card__directions{min-inline-size:0;flex:1 1 180px;color:var(--ink-muted);overflow-wrap:break-word;}
@media(min-width:1024px){.hireai-fp-cap-card__grid{grid-template-columns:repeat(4,minmax(0,1fr));}}
@media(max-width:782px){
    .hireai-fp-cap-card{padding:clamp(16px,4vw,22px);border-radius:18px;}
    .hireai-fp-cap-card__head{margin-bottom:12px;}
    .hireai-fp-cap-card__title{font-size:clamp(21px,6vw,26px);line-height:1.2;}
    .hireai-fp-cap-card__sub{margin-top:7px;font-size:15px;line-height:1.4;}
    .hireai-fp-cap-card__grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;}
    .hireai-fp-cap-card__item{grid-template-columns:minmax(0,1fr);gap:6px;}
    .hireai-fp-cap-card__icon{inline-size:32px;block-size:32px;border-radius:12px;}
    .hireai-fp-cap-card__icon svg{inline-size:20px;block-size:20px;}
    .hireai-fp-cap-card__item-title{margin-bottom:4px;font-size:14.5px;line-height:1.35;}
    .hireai-fp-cap-card__item-desc{font-size:14px;line-height:1.45;}
    .hireai-fp-cap-card__footer{display:block;margin-top:12px;padding-top:10px;line-height:1.4;}
    .hireai-fp-cap-card__directions-label{min-block-size:22px;padding:2px 8px;margin-right:7px;vertical-align:middle;}
    .hireai-fp-cap-card__directions{display:inline;flex:none;}
}
.hireai-fp-products__grid{display:grid;grid-template-columns:1fr;gap:var(--gutter);margin-bottom:clamp(40px,5vw,72px);}
@media(min-width:768px){.hireai-fp-products__grid{grid-template-columns:repeat(2,1fr);}}
@media(min-width:1024px){.hireai-fp-products__grid{grid-template-columns:repeat(3,1fr);}}

.hireai-fp-product{display:flex;flex-direction:column;color:inherit;}
.hireai-fp-product__media{position:relative;aspect-ratio:3/4;overflow:hidden;margin-bottom:24px;background:#eee;border:1px solid var(--line);transition:border-color .5s;}
.hireai-fp-product__media:hover{border-color:var(--gold-light);}
.hireai-fp-product__img{width:100%;height:100%;object-fit:cover;transition:transform .7s ease-out;}
.hireai-fp-product:hover .hireai-fp-product__img{transform:scale(1.05);}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing) — was 0.18em */
.hireai-fp-product__badge{position:absolute;top:16px;right:16px;background:rgba(255,255,255,.80);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);padding:6px 14px;border-radius:9999px;border:1px solid rgba(0,0,0,.06);font-family:var(--f-label);font-size:11px;font-weight:700;line-height:1.2;letter-spacing:.1em;text-transform:uppercase;color:#000;white-space:nowrap;}
.hireai-fp-product__name{font-family:var(--f-headline);font-size:var(--sz-h3);font-weight:500;line-height:1.3;color:#000;margin:0 0 8px;}
.hireai-fp-product__desc{font-family:var(--f-body);font-size:var(--sz-bm);line-height:1.6;color:var(--ink-muted);margin:0;}
.hireai-fp-products__cta{text-align:center;}
/* v3.14.33 / v3.14.35: 数字员工区单张 5 人团队合影（16:9，整图可点），后接能力卡与 CTA */
.hireai-fp-products__group{display:block;overflow:hidden;margin-bottom:clamp(20px,3vw,32px);border:1px solid var(--line);border-radius:20px;background:#eee;transition:border-color .5s,box-shadow .3s;}
.hireai-fp-products__group:hover{border-color:var(--gold-light);box-shadow:0 12px 32px rgba(119,90,25,.08);}
.hireai-fp-products__group:focus-visible{outline:2px solid var(--gold);outline-offset:4px;}
.hireai-fp-products__group-img{display:block;width:100%;height:auto;aspect-ratio:16/9;object-fit:cover;transition:transform .7s ease-out;}
.hireai-fp-products__group:hover .hireai-fp-products__group-img{transform:scale(1.03);}

/* ═══════════════════════════════════════════════════════════════════════
    3) SOLUTIONS  ── 设计基准 AI 解决方案 (媒体在上 / 内容在下)
   ═══════════════════════════════════════════════════════════════════════ */
.hireai-fp-solutions{background:var(--surface,#faf9f9);padding-block:var(--gap);padding-inline:var(--side);}
.hireai-fp-solutions__inner{max-width:var(--max);margin:0 auto;}
.hireai-fp-solutions__head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:24px;margin-bottom:clamp(40px,5vw,64px);}
.hireai-fp-solutions__head-text{flex:1;min-width:280px;max-width:900px;}
.hireai-fp-solutions__title{font-family:var(--f-headline);font-size:var(--sz-h1);font-weight:600;line-height:1.2;color:#000;margin:0;}
.hireai-fp-solutions__title .hireai-fp__gold{font-style:italic;font-weight:400;}
.hireai-fp-solutions__sub{font-family:var(--f-body);font-size:var(--sz-bm);line-height:1.6;color:var(--ink-muted);margin:12px 0 0;max-width:900px;}

.hireai-fp-solutions__grid{display:grid;grid-template-columns:1fr;gap:24px;margin-bottom:48px;}
@media(min-width:768px){.hireai-fp-solutions__grid{grid-template-columns:repeat(2,1fr);gap:clamp(24px,3vw,48px);}}

.hireai-fp-sol{display:flex;flex-direction:column;overflow:hidden;border:1px solid var(--line);background:var(--surface-white,#fff);transition:border-color .5s;}
.hireai-fp-sol:hover{border-color:var(--gold-light);}
.hireai-fp-sol__media{position:relative;aspect-ratio:16/9;overflow:hidden;background:#eee;}
.hireai-fp-sol__img{width:100%;height:100%;object-fit:cover;transition:transform .7s ease-out;}
.hireai-fp-sol:hover .hireai-fp-sol__img{transform:scale(1.05);}
.hireai-fp-sol__placeholder{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:#e8e8e8;color:rgba(119,90,25,.45);}
.hireai-fp-sol__placeholder svg{width:64px;height:64px;}
.hireai-fp-sol__body{display:flex;flex:1;flex-direction:column;align-items:flex-start;padding:clamp(20px,2.2vw,28px);}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing) — was 0.2em */
.hireai-fp-sol__tag{display:inline-block;font-family:var(--f-label);font-size:11px;font-weight:700;line-height:1.2;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);margin-bottom:10px;}
.hireai-fp-sol__title{font-family:var(--f-headline);font-size:clamp(20px,1.8vw,26px);font-weight:500;line-height:1.3;color:#000;margin:0 0 8px;transition:color .3s;}
.hireai-fp-sol:hover .hireai-fp-sol__title{color:var(--gold);}
.hireai-fp-sol__desc{font-family:var(--f-body);font-size:14px;line-height:1.6;color:var(--ink-muted);margin:0;max-width:46ch;}
.hireai-fp-sol__price{display:inline-flex;align-items:center;gap:8px;margin-top:auto;padding-top:14px;font-family:var(--f-label);font-size:12px;font-weight:600;line-height:1.3;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);}
.hireai-fp-sol__price-value del{color:rgba(119,90,25,.62);}
.hireai-fp-sol__price-value ins{text-decoration:none;color:var(--gold);}
.hireai-fp-solutions__cta{text-align:center;}

/* ═══════════════════════════════════════════════════════════════════════
   4) CASES  ── 设计基准 案例 & 洞察 (12-col grid, 8+4)
   ═══════════════════════════════════════════════════════════════════════ */
.hireai-fp-cases{background:var(--surface-white,#fff);padding-block:var(--gap);padding-inline:var(--side);border-top:1px solid var(--line);}
.hireai-fp-cases__inner{max-width:var(--max);margin:0 auto;}
.hireai-fp-cases__head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:24px;margin-bottom:clamp(40px,5vw,64px);padding-bottom:48px;border-bottom:1px solid var(--line);}
.hireai-fp-cases__head-text{flex:1;min-width:280px;max-width:900px;}
.hireai-fp-cases__title{font-family:var(--f-headline);font-size:var(--sz-h1);font-weight:600;line-height:1.2;color:#000;margin:0;}
.hireai-fp-cases__title .hireai-fp__gold{font-style:italic;font-weight:400;}
.hireai-fp-cases__sub{font-family:var(--f-body);font-size:var(--sz-bm);line-height:1.6;color:var(--ink-muted);margin:12px 0 0;max-width:900px;}
.hireai-fp-cases__grid{display:grid;grid-template-columns:1fr;gap:clamp(28px,3vw,40px);}
@media(min-width:1024px){.hireai-fp-cases__grid{grid-template-columns:repeat(12,1fr);}}

.hireai-fp-case-major{grid-column:span 1;display:flex;flex-direction:column;cursor:pointer;transition:transform .4s;}
@media(min-width:1024px){.hireai-fp-case-major{grid-column:span 8;}}
.hireai-fp-case-major__media{aspect-ratio:16/9;overflow:hidden;border:1px solid var(--line);margin-bottom:24px;}
.hireai-fp-case-major__img{width:100%;height:100%;object-fit:cover;transition:transform .7s ease-out;}
.hireai-fp-case-major:hover .hireai-fp-case-major__img{transform:scale(1.05);}
.hireai-fp-case-major__body{padding:0 4px;}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing) — was 0.2em */
.hireai-fp-case-major__tag{display:inline-block;font-family:var(--f-label);font-size:11px;font-weight:700;line-height:1.2;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);margin-bottom:10px;}
.hireai-fp-case-major__title{font-family:var(--f-headline);font-size:clamp(20px,2vw,var(--sz-h3));font-weight:500;line-height:1.3;color:#000;margin:0 0 12px;transition:color .3s;}
.hireai-fp-case-major:hover .hireai-fp-case-major__title{color:var(--gold);}
.hireai-fp-case-major__desc{font-family:var(--f-body);font-size:var(--sz-bm);line-height:1.6;color:var(--ink-muted);margin:0;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;}

.hireai-fp-cases__side{grid-column:span 1;display:flex;flex-direction:column;gap:clamp(28px,3vw,40px);}
@media(min-width:1024px){.hireai-fp-cases__side{grid-column:span 4;}}

.hireai-fp-case-side{display:flex;flex-direction:column;cursor:pointer;}
.hireai-fp-case-side__media{aspect-ratio:16/9;overflow:hidden;border:1px solid var(--line);margin-bottom:16px;background:#eee;}
.hireai-fp-case-side__img{width:100%;height:100%;object-fit:cover;transition:transform .7s ease-out;}
.hireai-fp-case-side:hover .hireai-fp-case-side__img{transform:scale(1.05);}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing) — was 0.2em */
.hireai-fp-case-side__tag{display:inline-block;font-family:var(--f-label);font-size:11px;font-weight:700;line-height:1.2;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);margin-bottom:8px;}
.hireai-fp-case-side__title{font-family:var(--f-headline);font-size:clamp(17px,1.6vw,21px);font-weight:500;line-height:1.3;color:#000;margin:0 0 8px;transition:color .3s;}
.hireai-fp-case-side:hover .hireai-fp-case-side__title{color:var(--gold);}
.hireai-fp-case-side__desc{font-family:var(--f-body);font-size:14px;line-height:1.6;color:var(--ink-muted);margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}

.hireai-fp-insights{margin-top:clamp(40px,5vw,64px);}
.hireai-fp-insights__grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:28px;max-width:1200px;margin:0 auto;}
.hireai-fp-insight{display:flex;flex-direction:column;min-width:0;cursor:pointer;color:inherit;}
.hireai-fp-insight:focus-visible{outline:2px solid var(--gold);outline-offset:6px;border-radius:8px;}
.hireai-fp-insight__media{width:80%;margin:0 auto 16px;aspect-ratio:4/5;border-radius:8px;overflow:hidden;background:linear-gradient(135deg,var(--surface),#e8e5df);}
.hireai-fp-insight__img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .7s ease-out;}
.hireai-fp-insight:hover .hireai-fp-insight__img{transform:scale(1.05);}
.hireai-fp-insight__ph{display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-size:48px;line-height:1;color:#747878;background:linear-gradient(135deg,var(--surface),#e8e5df);transition:transform .7s ease-out;}
.hireai-fp-insight:hover .hireai-fp-insight__ph{transform:scale(1.05);}
.hireai-fp-insight__content{width:80%;margin-inline:auto;min-width:0;}
.hireai-fp-insight__cat{display:block;margin-bottom:8px;font-family:var(--f-label);font-size:11px;font-weight:500;line-height:1.2;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);}
.hireai-fp-insight__title{margin:0 0 8px;font-family:var(--f-headline);font-size:18px;font-weight:500;line-height:1.3;color:#000;transition:color .3s;}
.hireai-fp-insight__title em{font-style:italic;}
.hireai-fp-insight:hover .hireai-fp-insight__title{color:var(--gold);}
.hireai-fp-insight__desc{margin:0 0 12px;font-family:var(--f-body);font-size:13px;line-height:1.55;color:var(--ink-muted);display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;}
.hireai-fp-insight__rt{display:block;font-family:var(--f-label);font-size:11px;font-weight:500;line-height:1.2;letter-spacing:.1em;text-transform:uppercase;color:var(--ink-muted);}
.hireai-fp-insight__cta{display:inline-block;margin-top:10px;font-family:var(--f-label);font-size:12px;font-weight:600;line-height:1.2;letter-spacing:.08em;text-transform:uppercase;color:var(--gold);}

.hireai-fp-cases__cta{text-align:center;margin-top:clamp(40px,5vw,72px);}

/* ═══════════════════════════════════════════════════════════════════════
   5) FAQ  ── 设计基准 常见问题 (3 项手风琴)
   ═══════════════════════════════════════════════════════════════════════ */
.hireai-fp-faq{background:var(--surface,#faf9f9);padding-block:var(--gap);padding-inline:var(--side);border-top:1px solid var(--line);text-align:center;}
.hireai-fp-faq__title{font-family:var(--f-headline);font-size:var(--sz-h1);font-weight:600;line-height:1.2;color:#000;margin:0;}
.hireai-fp-faq__title .hireai-fp__gold{font-style:italic;font-weight:400;}
.hireai-fp-faq__sub{font-family:var(--f-body);font-size:var(--sz-bl);line-height:1.6;color:var(--ink-muted);margin:16px auto 0;max-width:640px;}
.hireai-fp-faq__list{max-width:780px;margin:clamp(40px,5vw,72px) auto 0;text-align:left;}
.hireai-fp-faq-item{border-bottom:1px solid var(--line);}
.hireai-fp-faq-item__header{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:20px 0;cursor:pointer;transition:color .3s;}
.hireai-fp-faq-item__header:hover .hireai-fp-faq-item__q,
.hireai-fp-faq-item.is-open .hireai-fp-faq-item__q{color:var(--gold);}
.hireai-fp-faq-item__q{flex:1;font-family:var(--f-headline);font-size:clamp(18px,1.6vw,22px);font-weight:500;line-height:1.3;color:#000;margin:0;text-align:left;transition:color .3s;}
.hireai-fp-faq-item__icon{flex-shrink:0;width:24px;height:24px;color:var(--ink-muted);transition:transform .3s;}
.hireai-fp-faq-item.is-open .hireai-fp-faq-item__icon{transform:rotate(45deg);}
.hireai-fp-faq-item__body{max-height:0;overflow:hidden;transition:max-height .35s ease-out;}
.hireai-fp-faq-item.is-open .hireai-fp-faq-item__body{max-height:640px;}
.hireai-fp-faq-item__answer{padding-bottom:20px;font-family:var(--f-body);font-size:var(--sz-bm);line-height:1.7;color:rgba(68,71,72,.85);}
.hireai-fp-faq__cta{text-align:center;margin-top:clamp(40px,5vw,72px);}

/* ═══════════════════════════════════════════════════════════════════════
   6) CTA BAND  ── 设计基准 大 CTA (深色 + 金色 radial glow)
   ═══════════════════════════════════════════════════════════════════════ */
.hireai-fp-cta{position:relative;background:#000;color:#fff;padding:clamp(80px,10vw,140px) var(--side);text-align:center;overflow:hidden;}
.hireai-fp-cta__glow{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:clamp(400px,60vw,720px);aspect-ratio:1/1;background:radial-gradient(circle,rgba(119,90,25,.30),transparent 65%);pointer-events:none;}
.hireai-fp-cta__inner{position:relative;max-width:760px;margin:0 auto;}
/* v3.0.6: letter-spacing 0.1em (DESIGN.md label-md letterSpacing) — was 0.3em (way too wide) */
.hireai-fp-cta__kicker{display:inline-block;font-family:var(--f-label);font-size:var(--sz-ls);font-weight:500;line-height:1.2;letter-spacing:.1em;text-transform:uppercase;color:var(--gold-light);margin-bottom:20px;}
.hireai-fp-cta__title{font-family:var(--f-headline);font-size:var(--sz-h1);font-weight:600;line-height:1.2;color:#fff;margin:0 0 20px;}
.hireai-fp-cta__desc{font-family:var(--f-body);font-size:var(--sz-bl);line-height:1.7;color:rgba(255,255,255,.7);margin:0 auto 40px;max-width:640px;}
.hireai-fp-cta__actions{display:inline-flex;flex-wrap:wrap;justify-content:center;gap:16px;}
.hireai-fp-cta__actions .hireai-fp__btn--outline{color:#fff;border-color:rgba(255,255,255,.35);background:rgba(255,255,255,.06);}
.hireai-fp-cta__actions .hireai-fp__btn--outline:hover{background:rgba(255,255,255,.14);}

/* ═══════════════════════════════════════════════════════════════════════
   Responsive fine-tune
   ═══════════════════════════════════════════════════════════════════════ */
@media(max-width:767px){
    .hireai-fp-hero__bg{height:min(62svh,520px);}
    .hireai-fp-hero__bg img{object-position:center 26%;}
    .hireai-fp-hero__inner,
    html body .hireai-fp .hireai-fp-hero .hireai-fp-hero__inner{position:relative;inset:auto;width:100%;min-width:0;padding:52px 20px 68px;}
    .hireai-fp-hero__kicker{margin-bottom:16px;}
    .hireai-fp-hero__title{font-size:clamp(32px,8vw,48px);}
    html[lang^="en"] .hireai-fp-hero__title{font-size:clamp(32px,8vw,40px);letter-spacing:-.02em;}
    .hireai-fp-hero__subtitle{max-width:100%;margin-bottom:24px;color:rgba(26,28,28,.80);}
    .hireai-fp-hero__actions{gap:12px;}
    .hireai-fp-hero__actions .hireai-fp__btn{min-height:48px;padding:14px 22px;font-size:13px;}
    .hireai-fp-products__head,.hireai-fp-solutions__head,.hireai-fp-cases__head{flex-direction:column;align-items:flex-start;}
    .hireai-fp-products__head-text,.hireai-fp-solutions__head-text,.hireai-fp-cases__head-text{width:100%;min-width:0;max-width:100%;}
    .hireai-fp-products__sub,.hireai-fp-solutions__sub,.hireai-fp-cases__sub{width:100%;max-width:100%;}
    .hireai-fp-insights__grid{grid-template-columns:minmax(0,1fr);max-width:420px;gap:32px;}
    .hireai-fp-faq__list{padding-inline:0;}
    .hireai-fp-cta__actions{flex-direction:column;align-items:stretch;}
    .hireai-fp-cta__actions .hireai-fp__btn{width:100%;}
}
</style>

<!-- ═══════════════════════════════════════════════════════════════════════
     1) HERO  ── 满屏 / 背景图 / 渐变遮罩 / 双按钮 / 向下滚动指示
     ═══════════════════════════════════════════════════════════════════════ -->
<section class="hireai-fp hireai-fp-hero" aria-label="<?php echo esc_attr($is_en ? 'Hero' : '首页主视觉'); ?>">
    <div class="hireai-fp-hero__bg" aria-hidden="true">
        <?php if ($hero_image) : ?>
        <?php
        echo hireai_image_tag([
            'src'           => $hero_image,
            'alt'           => '',
            'width'         => 1920,
            'height'        => 1080,
            'sizes'         => '100vw',
            'loading'       => 'eager',
            'fetchpriority' => 'high',
            'decoding'      => 'async',
        ]);
        ?>
        <div class="hireai-fp-hero__shade" aria-hidden="true"></div>
        <?php endif; ?>
    </div>
    <div class="hireai-fp-hero__inner">
        <?php if ($hero_kicker) : ?>
        <p class="hireai-fp__kicker hireai-fp-hero__kicker"><?php echo esc_html($hero_kicker); ?></p>
        <?php endif; ?>
        <h1 class="hireai-fp-hero__title">
            <span class="hireai-fp-hero__title-line"><?php echo esc_html($hero_static); ?></span>
            <?php if ('' !== $hero_accent_primary) : ?>
            <span class="hireai-fp-hero__title-line hireai-fp__gold"><?php echo esc_html($hero_accent_primary); ?></span>
            <?php endif; ?>
            <?php if ('' !== $hero_accent_secondary) : ?>
            <span class="hireai-fp-hero__title-line hireai-fp__gold"><?php echo esc_html($hero_accent_secondary); ?></span>
            <?php endif; ?>
        </h1>
        <?php if ($hero_subtitle) : ?>
        <p class="hireai-fp-hero__subtitle"><?php echo esc_html($hero_subtitle); ?></p>
        <?php endif; ?>
        <div class="hireai-fp-hero__actions">
            <a class="hireai-fp__btn hireai-fp__btn--primary" href="<?php echo esc_url($hero_cta_1_url); ?>">
                <?php echo esc_html($hero_cta_1_title); ?>
            </a>
            <a class="hireai-fp__btn hireai-fp__btn--outline" href="<?php echo esc_url($hero_cta_2_url); ?>">
                <?php echo esc_html($hero_cta_2_title); ?>
            </a>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     2) PRODUCTS  ── 设计基准 AI 数字员工 (5 人合影 16:9 → 能力卡 → CTA)
     ═══════════════════════════════════════════════════════════════════════ -->
<section class="hireai-fp hireai-fp-products" aria-labelledby="hireai-fp-products-title">
    <div class="hireai-fp-products__inner">
        <div class="hireai-fp-products__head">
            <div class="hireai-fp-products__head-text">
                <?php if ($prod_section_kicker) : ?>
                <span class="hireai-fp__kicker"><?php echo esc_html($prod_section_kicker); ?></span>
                <?php endif; ?>
                <h2 class="hireai-fp-products__title" id="hireai-fp-products-title"><?php echo esc_html($prod_section_title); ?></h2>
                <?php if ($prod_section_sub) : ?>
                <p class="hireai-fp-products__sub"><?php echo esc_html($prod_section_sub); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($prod_group_image_url !== '') : ?>
        <a class="hireai-fp-products__group" href="<?php echo esc_url($prod_explore_url); ?>"<?php echo $prod_explore_target !== '' ? ' target="' . esc_attr($prod_explore_target) . '" rel="noopener"' : ''; ?>>
            <?php
            echo hireai_image_tag([
                'src'           => $prod_group_image_url,
                'attachment_id' => $prod_group_image_id,
                'alt'           => $prod_group_image_alt,
                'class'         => 'hireai-fp-products__group-img',
                'sizes'         => '(max-width: 1440px) 100vw, 1440px',
                'loading'       => 'lazy',
                'decoding'      => 'async',
                'width'         => 1672,
                'height'        => 941,
            ]);
            ?>
        </a>
        <?php endif; ?>
        <article class="hireai-fp-cap-card"<?php echo '' !== trim((string) $cap_card_title) ? ' aria-labelledby="hireai-fp-cap-card-title"' : ''; ?>>
            <header class="hireai-fp-cap-card__head">
                <?php if ('' !== trim((string) $cap_card_title)) : ?>
                <h3 class="hireai-fp-cap-card__title" id="hireai-fp-cap-card-title"><?php echo esc_html($cap_card_title); ?></h3>
                <?php endif; ?>
                <?php if ('' !== trim((string) $cap_card_sub)) : ?>
                <p class="hireai-fp-cap-card__sub"><?php echo esc_html($cap_card_sub); ?></p>
                <?php endif; ?>
            </header>
            <ul class="hireai-fp-cap-card__grid" role="list">
                <?php foreach ($cap_card_items as $cap_item) : ?>
                <li class="hireai-fp-cap-card__item">
                    <span class="hireai-fp-cap-card__icon" aria-hidden="true">
                        <?php if ('role' === $cap_item['icon']) : ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <circle cx="9" cy="8" r="3"/>
                            <path d="M3.5 19v-1.2A4.8 4.8 0 0 1 8.3 13h1.4a4.8 4.8 0 0 1 4.8 4.8V19"/>
                            <circle cx="17" cy="9" r="2.5"/>
                            <path d="M15.8 13.2h.9a3.8 3.8 0 0 1 3.8 3.8v2"/>
                        </svg>
                        <?php elseif ('workflow' === $cap_item['icon']) : ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <circle cx="12" cy="5" r="2.2"/>
                            <circle cx="6" cy="18" r="2.2"/>
                            <circle cx="18" cy="18" r="2.2"/>
                            <path d="M10.4 6.8 6.9 15.8M13.6 6.8l3.5 9M8.2 18h7.6"/>
                        </svg>
                        <?php elseif ('model' === $cap_item['icon']) : ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <rect x="7" y="7" width="10" height="10" rx="2"/>
                            <rect x="10" y="10" width="4" height="4" rx="1"/>
                            <path d="M9 3v4M15 3v4M9 17v4M15 17v4M3 9h4M3 15h4M17 9h4M17 15h4"/>
                        </svg>
                        <?php else : ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                            <circle cx="7" cy="8" r="2.7"/>
                            <path d="M2.5 19v-1.3A4.2 4.2 0 0 1 6.7 13.5h.6a4.2 4.2 0 0 1 4.2 4.2V19"/>
                            <path d="M17 5.5 20.5 7v4.2c0 3-1.6 5-3.5 6.3-1.9-1.3-3.5-3.3-3.5-6.3V7L17 5.5Z"/>
                            <path d="m15.3 10.8 1.3 1.3 2.3-2.5"/>
                        </svg>
                        <?php endif; ?>
                    </span>
                    <div class="hireai-fp-cap-card__copy">
                        <?php if ('' !== trim((string) $cap_item['title'])) : ?>
                        <h4 class="hireai-fp-cap-card__item-title"><?php echo esc_html($cap_item['title']); ?></h4>
                        <?php endif; ?>
                        <?php if ('' !== trim((string) $cap_item['desc'])) : ?>
                        <p class="hireai-fp-cap-card__item-desc"><?php echo esc_html($cap_item['desc']); ?></p>
                        <?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php if ('' !== trim((string) $cap_directions_label) || '' !== trim((string) $cap_directions_items)) : ?>
            <footer class="hireai-fp-cap-card__footer">
                <?php if ('' !== trim((string) $cap_directions_label)) : ?>
                <span class="hireai-fp-cap-card__directions-label"><?php echo esc_html($cap_directions_label . '｜'); ?></span>
                <?php endif; ?>
                <?php if ('' !== trim((string) $cap_directions_items)) : ?>
                <span class="hireai-fp-cap-card__directions"><?php echo esc_html($cap_directions_items); ?></span>
                <?php endif; ?>
            </footer>
            <?php endif; ?>
        </article>
        <div class="hireai-fp-products__cta">
            <a class="hireai-fp__btn hireai-fp__btn--primary" href="<?php echo esc_url($prod_explore_url); ?>"<?php echo $prod_explore_target !== '' ? ' target="' . esc_attr($prod_explore_target) . '" rel="noopener"' : ''; ?>>
                <?php echo esc_html($prod_explore_link['title']); ?>
            </a>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     3) SOLUTIONS  ── 设计基准 AI 解决方案 (2x2 aspect-video 卡片 + primary CTA)
     ═══════════════════════════════════════════════════════════════════════ -->
<?php if ($solutions) : ?>
<section class="hireai-fp hireai-fp-solutions" aria-labelledby="hireai-fp-solutions-title">
    <div class="hireai-fp-solutions__inner">
        <div class="hireai-fp-solutions__head">
            <div class="hireai-fp-solutions__head-text">
                <?php if ($sol_section_kicker) : ?>
                <span class="hireai-fp__kicker"><?php echo esc_html($sol_section_kicker); ?></span>
                <?php endif; ?>
                <h2 class="hireai-fp-solutions__title" id="hireai-fp-solutions-title"><?php echo esc_html($sol_section_title); ?></h2>
                <?php if ($sol_section_sub) : ?>
                <p class="hireai-fp-solutions__sub"><?php echo esc_html($sol_section_sub); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="hireai-fp-solutions__grid">
            <?php foreach ($solutions as $sol) : if ('' === $sol['title']) continue; ?>
            <a class="hireai-fp-sol" href="<?php echo esc_url($sol['url']); ?>">
                <div class="hireai-fp-sol__media">
                    <?php if ('' !== $sol['img']) : ?>
                    <?php
                    echo hireai_image_tag([
                        'src'      => $sol['img'],
                        'alt'      => $sol['title'],
                        'class'    => 'hireai-fp-sol__img',
                        'sizes'    => '(max-width: 782px) 100vw, 50vw',
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                        'onerror'  => "this.src='" . esc_url($home . '/assets/img/defaults/solution-1.jpg') . "'; this.onerror=function(){ this.style.display='none'; };",
                    ]);
                    ?>
                    <?php else : ?>
                    <div class="hireai-fp-sol__placeholder" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3L12 3z"/></svg>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="hireai-fp-sol__body">
                    <?php if ('' !== $sol['tag']) : ?>
                    <span class="hireai-fp-sol__tag"><?php echo esc_html($sol['tag']); ?></span>
                    <?php endif; ?>
                    <h3 class="hireai-fp-sol__title"><?php echo esc_html($sol['title']); ?></h3>
                    <p class="hireai-fp-sol__desc"><?php echo esc_html($sol['desc']); ?></p>
                    <?php if ('' !== $sol['price_html']) : ?>
                    <span class="hireai-fp-sol__price">
                        <span><?php echo esc_html($is_en ? 'Starting at' : '起步价'); ?></span>
                        <span class="hireai-fp-sol__price-value"><?php echo wp_kses_post($sol['price_html']); ?></span>
                    </span>
                    <?php endif; ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <div class="hireai-fp-solutions__cta">
            <a class="hireai-fp__btn hireai-fp__btn--primary" href="<?php echo esc_url($sol_explore_url); ?>">
                <?php echo esc_html($sol_explore_label); ?>
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════════════════════════════
     4) CASES  ── 设计基准 案例 & 洞察 (12-col 网格 8+4)
     ═══════════════════════════════════════════════════════════════════════ -->
<section class="hireai-fp hireai-fp-cases" aria-labelledby="hireai-fp-cases-title">
    <div class="hireai-fp-cases__inner">
        <div class="hireai-fp-cases__head">
            <div class="hireai-fp-cases__head-text">
                <?php if ($cases_kicker) : ?>
                <span class="hireai-fp__kicker"><?php echo esc_html($cases_kicker); ?></span>
                <?php endif; ?>
                <h2 class="hireai-fp-cases__title" id="hireai-fp-cases-title"><?php echo esc_html($cases_title); ?></h2>
                <?php if ($cases_sub) : ?>
                <p class="hireai-fp-cases__sub"><?php echo esc_html($cases_sub); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="hireai-fp-cases__grid">
            <a class="hireai-fp-case-major" href="<?php echo esc_url($major_case['url']); ?>">
                <div class="hireai-fp-case-major__media">
                    <?php if (!empty($major_case['img'])) : ?>
                    <?php
                    echo hireai_image_tag([
                        'src'      => $major_case['img'],
                        'alt'      => '',
                        'class'    => 'hireai-fp-case-major__img',
                        'sizes'    => '(max-width: 782px) 100vw, 50vw',
                        'loading'  => 'lazy',
                        'decoding' => 'async',
                    ]);
                    ?>
                    <?php endif; ?>
                </div>
                <div class="hireai-fp-case-major__body">
                    <span class="hireai-fp-case-major__tag"><?php echo esc_html($major_case['label']); ?></span>
                    <h3 class="hireai-fp-case-major__title"><?php echo esc_html($major_case['title']); ?></h3>
                    <p class="hireai-fp-case-major__desc"><?php echo esc_html($major_case['desc']); ?></p>
                </div>
            </a>
            <div class="hireai-fp-cases__side">
                <?php foreach ($side_cases as $sc) : if (empty($sc['title'])) continue; ?>
                <a class="hireai-fp-case-side" href="<?php echo esc_url($sc['url']); ?>">
                    <div class="hireai-fp-case-side__media">
                        <?php if (!empty($sc['img'])) : ?>
                        <?php
                        echo hireai_image_tag([
                            'src'      => $sc['img'],
                            'alt'      => '',
                            'class'    => 'hireai-fp-case-side__img',
                            'sizes'    => '(max-width: 782px) 100vw, 50vw',
                            'loading'  => 'lazy',
                            'decoding' => 'async',
                        ]);
                        ?>
                        <?php endif; ?>
                    </div>
                    <span class="hireai-fp-case-side__tag"><?php echo esc_html($sc['tag']); ?></span>
                    <h4 class="hireai-fp-case-side__title"><?php echo esc_html($sc['title']); ?></h4>
                    <p class="hireai-fp-case-side__desc"><?php echo esc_html($sc['desc']); ?></p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="hireai-fp-insights">
            <div class="hireai-fp-insights__grid">
                <?php foreach ($home_insight_cards as $insight_card) : ?>
                <a class="hireai-fp-insight" href="<?php echo esc_url($insight_card['url']); ?>">
                    <div class="hireai-fp-insight__media">
                        <?php if (!empty($insight_card['img'])) : ?>
                        <?php
                        echo hireai_image_tag([
                            'src'      => $insight_card['img'],
                            'alt'      => $insight_card['alt'],
                            'class'    => 'hireai-fp-insight__img',
                            'sizes'    => '(max-width: 767px) 80vw, 33vw',
                            'loading'  => 'lazy',
                            'decoding' => 'async',
                        ]);
                        ?>
                        <?php else : ?>
                        <div class="hireai-fp-insight__ph" aria-hidden="true">✦</div>
                        <?php endif; ?>
                    </div>
                    <div class="hireai-fp-insight__content">
                        <span class="hireai-fp-insight__cat"><?php echo esc_html($insight_card['cat']); ?></span>
                        <h4 class="hireai-fp-insight__title">
                            <?php echo esc_html($insight_card['title_pre']); ?>
                            <?php if ($insight_card['title_em'] !== '') : ?><em><?php echo esc_html($insight_card['title_em']); ?></em><?php endif; ?>
                            <?php echo esc_html($insight_card['title_post']); ?>
                        </h4>
                        <?php if ($insight_card['desc'] !== '') : ?>
                        <p class="hireai-fp-insight__desc"><?php echo esc_html($insight_card['desc']); ?></p>
                        <?php endif; ?>
                        <span class="hireai-fp-insight__rt"><?php echo esc_html($insight_card['rt']); ?></span>
                        <span class="hireai-fp-insight__cta"><?php echo esc_html($is_en ? 'Read More →' : '阅读全文 →'); ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="hireai-fp-cases__cta">
            <a class="hireai-fp__btn hireai-fp__btn--primary" href="<?php echo esc_url($cases_explore_url); ?>">
                <?php echo esc_html($cases_explore_label); ?>
            </a>
        </div>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     5) FAQ  ── 设计基准 常见问题 (5 项手风琴 + ghost CTA)
     ═══════════════════════════════════════════════════════════════════════ -->
<section class="hireai-fp hireai-fp-faq" id="hireai-fp-faq" aria-labelledby="hireai-fp-faq-title">
    <h2 class="hireai-fp-faq__title" id="hireai-fp-faq-title"><?php echo esc_html($faq_kicker); ?></h2>
    <?php if ($faq_title) : ?>
    <p class="hireai-fp-faq__sub"><?php echo esc_html($faq_title); ?></p>
    <?php endif; ?>
    <div class="hireai-fp-faq__list">
        <?php foreach ($faq_items as $item) : if (empty($item['q'])) continue; ?>
        <div class="hireai-fp-faq-item">
            <div class="hireai-fp-faq-item__header"
                 role="button" tabindex="0"
                 aria-expanded="false"
                 onclick="var n=this.closest('.hireai-fp-faq-item');var o=n.classList.toggle('is-open');this.setAttribute('aria-expanded',o?'true':'false');"
                 onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();this.click();}">
                <h3 class="hireai-fp-faq-item__q"><?php echo esc_html($item['q']); ?></h3>
                <svg class="hireai-fp-faq-item__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
            </div>
            <div class="hireai-fp-faq-item__body" role="region">
                <div class="hireai-fp-faq-item__answer">
                    <p><?php echo esc_html($item['a']); ?></p>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="hireai-fp-faq__cta">
        <a class="hireai-fp__btn hireai-fp__btn--ghost" href="<?php echo esc_url($faq_explore_url); ?>">
            <?php echo esc_html($faq_explore_label); ?>
        </a>
    </div>
</section>

<!-- ═══════════════════════════════════════════════════════════════════════
     6) CTA BAND  ── 设计基准 大 CTA (深色 + 金色 radial glow + 双按钮)
     ═══════════════════════════════════════════════════════════════════════ -->
<section class="hireai-fp hireai-fp-cta" aria-labelledby="hireai-fp-cta-title">
    <div class="hireai-fp-cta__glow" aria-hidden="true"></div>
    <div class="hireai-fp-cta__inner">
        <?php if ($cta_kicker) : ?>
        <span class="hireai-fp-cta__kicker"><?php echo esc_html($cta_kicker); ?></span>
        <?php endif; ?>
        <h2 class="hireai-fp-cta__title" id="hireai-fp-cta-title"><?php echo esc_html($cta_title); ?></h2>
        <?php if ($cta_desc) : ?>
        <p class="hireai-fp-cta__desc"><?php echo esc_html($cta_desc); ?></p>
        <?php endif; ?>
        <div class="hireai-fp-cta__actions">
            <a class="hireai-fp__btn hireai-fp__btn--gold" href="<?php echo esc_url(hireai_localized_url($cta_btn_url)); ?>">
                <?php echo esc_html($cta_btn_title); ?>
            </a>
            <?php if ($cta_btn_2_title) : ?>
            <a class="hireai-fp__btn hireai-fp__btn--outline" href="<?php echo esc_url(hireai_localized_url($cta_btn_2_url)); ?>">
                <?php echo esc_html($cta_btn_2_title); ?>
            </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php get_footer(); ?>
