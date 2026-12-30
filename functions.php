<?php if (!defined('ABSPATH')) exit;

/* -------------------------------------------------------------------------
 * 0.0 GitHub 自动更新（plugin-update-checker）
 *     push main + tag + Release上传ZIP后，WP后台外观→主题自动提示更新
 *     style.css Version: X.Y.Z = 版本号，Release tag: vX.Y.Z，ZIP: HAP-2026-vX.Y.Z.zip
 *
 * v2.2.6 改:对齐 Allscented 的 PUC 默认配置——不调 setBranch/setReleaseAsset,
 *         让 PUC 读 GitHub Releases API(必须确保 release isDraft=false)
 *         style.css 增加 Theme URI 字段,PUC 默认就能找到 repo
 * ---------------------------------------------------------------------- */
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

if (!defined('HIREAI_SKIP_UPDATE_CHECKER')) {
    require_once __DIR__ . '/lib/plugin-update-checker.php';
    $hireai_update_checker = PucFactory::buildUpdateChecker(
        'https://github.com/sasha2026-git/HAP-2026/',
        get_stylesheet_directory() . '/style.css',
        'hireaipeople'
    );
    // 不调 setBranch/setReleaseAsset,让 PUC 用默认 stable-tag 模式从 GitHub Releases API 检测
}

/**
 * 聘AI (Hire AI People) Child — Hello Elementor 子主题
 * functions.php
 *
 * 职责：资源加载 / 导航 / WooCommerce 支持 / ACF 字段注册（双语方案 B）/
 *       辅助函数回退 / 联系表单处理 / 分页
 */

// v3.5.7-p18: HIREAI_VERSION 强化 —— 每次调用实时读 style.css（不用常量缓存）
//   - wp_get_theme()->get('Version') 有静态缓存 + get_file_data() 在某些环境下也会被 OPcache 拦截
//   - 旧方案 define('HIREAI_VERSION', ...) 一旦声明,WP 全局常量后续不可改
//   - 新方案 hireai_get_version() 每次 wp_loaded 自动检测版本变化,触发强制清缓存
if (!function_exists('hireai_get_version')) {
    function hireai_get_version() {
        $theme_data = get_file_data(get_stylesheet_directory() . '/style.css', ['Version' => 'Version']);
        return !empty($theme_data['Version']) ? $theme_data['Version'] : '1.0.0';
    }
}
if (!defined('HIREAI_VERSION')) {
    define('HIREAI_VERSION', hireai_get_version());
}

/* 每页数量（可通过常量覆盖） */
define('HIREAI_EMPLOYEES_PER_PAGE', 5);
define('HIREAI_SOLUTIONS_PER_PAGE', 9);
define('HIREAI_CASES_PER_PAGE', 6);
define('HIREAI_INSIGHTS_PER_PAGE', 3);

/* -------------------------------------------------------------------------
 * 0.0 默认页面 / 菜单初始化（后台模板下拉与 ACF 编辑区可见性）
 * ---------------------------------------------------------------------- */
function hireai_ensure_default_pages() {
    $main_pages = [
        'home'           => ['title' => '首页', 'template' => 'front-page.php'],
        'ai-employees'   => ['title' => 'AI数字员工', 'template' => 'page-ai-employees.php'],
        'employee'       => ['title' => '数字员工目录', 'template' => 'page-employee-detail.php'],
        'ai-solutions'   => ['title' => 'AI解决方案', 'template' => 'page-ai-solutions.php'],
        'cases-insights' => ['title' => '案例&洞察', 'template' => 'page-cases-insights.php'],
        'faq'            => ['title' => '常见问题', 'template' => 'page-faq.php'],
        'contact'        => ['title' => '联系', 'template' => 'page-contact.php'],
    ];

    $footer_pages = [
        'privacy-policy' => '隐私政策',
        'terms'          => '服务条款',
        'refund-policy'  => '退换货政策',
        'legal'          => '法律声明',
    ];

    $main_page_ids = [];

    foreach ($main_pages as $slug => $page) {
        $existing = get_page_by_path($slug, OBJECT, 'page');
        $page_id  = $existing instanceof WP_Post ? (int) $existing->ID : 0;

        if (!$page_id) {
            $inserted = wp_insert_post([
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $page['title'],
                'post_name'    => $slug,
                'post_content' => '',
            ], true);

            if (!$inserted || is_wp_error($inserted)) {
                continue;
            }

            $page_id = (int) $inserted;
        }

        update_post_meta($page_id, '_wp_page_template', $page['template']);
        $main_page_ids[$slug] = $page_id;
    }

    foreach ($footer_pages as $slug => $title) {
        $existing = get_page_by_path($slug, OBJECT, 'page');
        if ($existing instanceof WP_Post) {
            continue;
        }

        $inserted = wp_insert_post([
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => $title,
            'post_name'    => $slug,
            'post_content' => '',
        ], true);

        if (!$inserted || is_wp_error($inserted)) {
            continue;
        }
    }

    if (!empty($main_page_ids['home'])) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', (int) $main_page_ids['home']);
    }

    $menu = wp_get_nav_menu_object('主导航');
    if (!$menu) {
        $menu = get_term_by('name', '主导航', 'nav_menu');
    }
    if ($menu instanceof WP_Term) {
        $menu_id = (int) $menu->term_id;
    } else {
        $menu_id = wp_create_nav_menu('主导航');
    }

    if (is_wp_error($menu_id)) {
        return;
    }

    $existing_items      = wp_get_nav_menu_items($menu_id);
    $existing_page_ids   = [];
    if (is_array($existing_items)) {
        foreach ($existing_items as $item) {
            if (!($item instanceof WP_Post)) {
                continue;
            }
            $object_id = (int) get_post_meta($item->ID, '_menu_item_object_id', true);
            $item_type = get_post_meta($item->ID, '_menu_item_type', true);
            if ($object_id > 0 && $item_type === 'post_type') {
                $existing_page_ids[$object_id] = true;
            }
        }
    }

    $nav_page_slugs = ['home', 'ai-employees', 'ai-solutions', 'cases-insights', 'faq', 'contact'];
    foreach ($nav_page_slugs as $slug) {
        if (empty($main_page_ids[$slug])) {
            continue;
        }

        $page_id = (int) $main_page_ids[$slug];
        if (isset($existing_page_ids[$page_id])) {
            continue;
        }

        wp_update_nav_menu_item($menu_id, 0, [
            'menu-item-title'     => $main_pages[$slug]['title'],
            'menu-item-object'    => 'page',
            'menu-item-object-id' => $page_id,
            'menu-item-type'      => 'post_type',
            'menu-item-status'    => 'publish',
        ]);
    }

    $locations = get_theme_mod('nav_menu_locations', []);
    if (!is_array($locations)) {
        $locations = [];
    }
    $locations['primary'] = (int) $menu_id;
    set_theme_mod('nav_menu_locations', $locations);
}

function hireai_ensure_default_pages_once() {
    if (get_option('hireai_pages_auto_created')) {
        return;
    }

    hireai_ensure_default_pages();
    update_option('hireai_pages_auto_created', 1);
}

add_action('after_switch_theme', 'hireai_ensure_default_pages');
add_action('admin_init', 'hireai_ensure_default_pages_once');

/* -------------------------------------------------------------------------
 * 0.0b Polylang 双物理页迁移（v3.10.0）
 *   - 每个 zh 模板页创建/关联 en 页；
 *   - 源页 *_en meta 不删除，完整复制到英文页同名 meta 与无后缀 base meta；
 *   - 记录旧值与创建状态，失败或验收未通过时可用 rollback 函数恢复。
 * ---------------------------------------------------------------------- */
function hireai_polylang_page_configs() {
    return [
        'home' => [
            'slug' => 'home', 'template' => 'front-page.php',
            'zh_title' => '首页', 'en_title' => 'Home', 'migrate_fields' => true,
        ],
        'ai-employees' => [
            'slug' => 'ai-employees', 'template' => 'page-ai-employees.php',
            'zh_title' => 'AI数字员工', 'en_title' => 'AI Employees', 'migrate_fields' => true,
        ],
        'ai-solutions' => [
            'slug' => 'ai-solutions', 'template' => 'page-ai-solutions.php',
            'zh_title' => 'AI解决方案', 'en_title' => 'AI Solutions', 'migrate_fields' => true,
        ],
        'cases-insights' => [
            'slug' => 'cases-insights', 'template' => 'page-cases-insights.php',
            'zh_title' => '案例&洞察', 'en_title' => 'Cases & Insights', 'migrate_fields' => true,
        ],
        'faq' => [
            'slug' => 'faq', 'template' => 'page-faq.php',
            'zh_title' => '常见问题', 'en_title' => 'FAQ', 'migrate_fields' => true,
        ],
        'contact' => [
            'slug' => 'contact', 'template' => 'page-contact.php',
            'zh_title' => '联系', 'en_title' => 'Contact', 'migrate_fields' => true,
        ],
    ];
}

function hireai_polylang_pages_by_slug($slug, $template = '') {
    $pages = get_posts([
        'post_type'        => 'page',
        'post_status'      => ['publish', 'draft', 'pending', 'private'],
        'name'             => (string) $slug,
        'posts_per_page'   => -1,
        'orderby'          => 'ID',
        'order'            => 'ASC',
        'suppress_filters' => true,
    ]);

    $matched = [];
    foreach ($pages as $page) {
        if ($template === '' || get_post_meta((int) $page->ID, '_wp_page_template', true) === $template) {
            $matched[] = $page;
        }
    }
    return $matched;
}

function hireai_polylang_pages_by_template($template) {
    if ($template === '') {
        return [];
    }

    return get_posts([
        'post_type'        => 'page',
        'post_status'      => ['publish', 'draft', 'pending', 'private'],
        'posts_per_page'   => -1,
        'meta_key'         => '_wp_page_template',
        'meta_value'       => $template,
        'orderby'          => 'ID',
        'order'            => 'ASC',
        'suppress_filters' => true,
        'no_found_rows'    => true,
    ]);
}

function hireai_polylang_post_language($post_id) {
    if (function_exists('pll_get_post_language')) {
        $language = pll_get_post_language((int) $post_id, 'slug');
        if (in_array($language, ['zh', 'en'], true)) {
            return $language;
        }
    }
    return '';
}

function hireai_polylang_page_for_language($slug, $template, $language) {
    $pages = array_merge(
        hireai_polylang_pages_by_slug($slug, $template),
        hireai_polylang_pages_by_template($template)
    );

    foreach ($pages as $page) {
        if (hireai_polylang_post_language((int) $page->ID) === $language) {
            return (int) $page->ID;
        }
    }

    if ($language === 'zh') {
        $fallback = get_page_by_path($slug, OBJECT, 'page');
        if ($fallback instanceof WP_Post) {
            return (int) $fallback->ID;
        }
    }
    return 0;
}

function hireai_polylang_legacy_source_page($slug, $template) {
    $pages = array_merge(
        hireai_polylang_pages_by_slug($slug, $template),
        hireai_polylang_pages_by_template($template)
    );
    $unassigned = [];

    foreach ($pages as $page) {
        if (hireai_polylang_post_language((int) $page->ID) === '') {
            $unassigned[] = $page;
        }
    }

    $fallback = get_page_by_path($slug, OBJECT, 'page');
    if ($fallback instanceof WP_Post && hireai_polylang_post_language((int) $fallback->ID) === '') {
        $unassigned[] = $fallback;
    }

    if (empty($unassigned)) {
        return 0;
    }

    usort($unassigned, static function ($left, $right) {
        $left_score = hireai_polylang_english_meta_count((int) $left->ID);
        $right_score = hireai_polylang_english_meta_count((int) $right->ID);
        if ($left_score !== $right_score) {
            return $right_score - $left_score;
        }
        return (int) $left->ID - (int) $right->ID;
    });

    return (int) $unassigned[0]->ID;
}

function hireai_polylang_english_meta_count($post_id) {
    $count = 0;
    foreach ((array) get_post_meta((int) $post_id) as $meta_key => $values) {
        if (strpos((string) $meta_key, '_') !== 0 && preg_match('/_en($|_)/', (string) $meta_key)) {
            $count++;
        }
    }
    return $count;
}

function hireai_polylang_insert_page($config, $language) {
    $inserted = wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $language === 'en' ? $config['en_title'] : $config['zh_title'],
        'post_name' => $config['slug'],
        'post_content' => '',
    ], true);

    if (is_wp_error($inserted)) {
        return $inserted;
    }
    if (!$inserted) {
        return new WP_Error(
            'hireai_page_insert_empty',
            sprintf('wp_insert_post returned 0 for the %s %s page', $config['slug'], $language)
        );
    }

    $page_id = (int) $inserted;
    if (function_exists('pll_set_post_language')) {
        pll_set_post_language($page_id, $language);
    }
    update_post_meta($page_id, '_wp_page_template', $config['template']);
    update_post_meta($page_id, '_hireai_polylang_migration_created', 1);
    return $page_id;
}

function hireai_polylang_copy_page_fields($source_id, $target_id) {
    $copied = [];
    $source_keys = [];
    $backup = [];
    $verified = true;

    foreach ((array) get_post_meta($source_id) as $meta_key => $values) {
        $meta_key = (string) $meta_key;
        if (strpos($meta_key, '_') === 0 || !preg_match('/^(.+)_en(_(.+))?$/U', $meta_key, $matches)) {
            continue;
        }

        if (count((array) $values) !== 1) {
            $verified = false;
            continue;
        }

        $source_keys[] = $meta_key;
        $target_key = $meta_key;
        $base_key = $matches[1] . (isset($matches[3]) ? '_' . $matches[3] : '');
        $value = get_post_meta($source_id, $meta_key, true);

        foreach (array_unique([$target_key, $base_key]) as $copy_key) {
            $had_meta = metadata_exists('post', $target_id, $copy_key);
            $old_value = $had_meta ? get_post_meta($target_id, $copy_key, true) : null;
            update_post_meta($target_id, $copy_key, $value);
            $copied[] = $copy_key;
            $backup[$copy_key] = ['existed' => $had_meta, 'value' => $old_value];
        }

        foreach ([$target_key, $base_key] as $verify_key) {
            if (get_post_meta($target_id, $verify_key, true) !== $value) {
                $verified = false;
            }
        }
    }

    return [
        'source_keys' => array_values(array_unique($source_keys)),
        'copied' => array_values(array_unique($copied)),
        'backup' => $backup,
        'verified' => $verified,
    ];
}

function hireai_polylang_preserve_backup(array $backup, array $previous_backup) {
    foreach ($backup as $meta_key => $current) {
        if (array_key_exists($meta_key, $previous_backup)) {
            $backup[$meta_key] = $previous_backup[$meta_key];
        }
    }
    return $backup;
}

function hireai_polylang_pages_migrate() {
    $results = [];
    $errors = [];

    foreach (['pll_get_post', 'pll_set_post_language', 'pll_save_post_translations'] as $polylang_function) {
        if (!function_exists($polylang_function)) {
            $errors[] = $polylang_function . ' unavailable';
        }
    }
    if (!empty($errors)) {
        return [
            'version' => hireai_get_version(),
            'time' => current_time('mysql'),
            'results' => $results,
            'errors' => array_values(array_unique($errors)),
        ];
    }

    $previous_state = get_option('hireai_polylang_pages_migration');
    $previous_results = is_array($previous_state) && is_array($previous_state['results'] ?? null)
        ? $previous_state['results']
        : [];

    foreach (hireai_polylang_page_configs() as $key => $config) {
        $source_language = 'zh';
        $source_id = hireai_polylang_page_for_language($config['slug'], $config['template'], $source_language);
        if (!$source_id) {
            $source_id = hireai_polylang_legacy_source_page($config['slug'], $config['template']);
        }
        if ($source_id && hireai_polylang_post_language($source_id) === '' && function_exists('pll_set_post_language')) {
            pll_set_post_language($source_id, $source_language);
        }

        if (!$source_id) {
            $created_source = hireai_polylang_insert_page($config, $source_language);
            $source_id = is_wp_error($created_source) ? 0 : (int) $created_source;
        }
        if (!$source_id && isset($created_source)) {
            $error_message = is_wp_error($created_source)
                ? $created_source->get_error_message()
                : 'wp_insert_post returned 0';
            $errors[] = $key . ': source page could not be created (' . $error_message . ')';
            continue;
        }

        update_post_meta($source_id, '_wp_page_template', $config['template']);
        $target_language = 'en';
        $target_id = (int) (function_exists('pll_get_post') ? pll_get_post($source_id, $target_language) : 0);
        $created_target = false;

        if (!$target_id) {
            $target_id = hireai_polylang_page_for_language($config['slug'], $config['template'], $target_language);
        }
        if (!$target_id) {
            $inserted_target = hireai_polylang_insert_page($config, $target_language);
            $target_id = is_wp_error($inserted_target) ? 0 : (int) $inserted_target;
            $created_target = $target_id > 0;
        }
        if (!$target_id) {
            $error_message = is_wp_error($inserted_target)
                ? $inserted_target->get_error_message()
                : 'wp_insert_post returned 0';
            $errors[] = $key . ': translation page could not be created (' . $error_message . ')';
            continue;
        }

        update_post_meta($target_id, '_wp_page_template', $config['template']);
        if (!hireai_polylang_post_language($target_id) && function_exists('pll_set_post_language')) {
            pll_set_post_language($target_id, $target_language);
        }

        $translations_saved = false;
        if (function_exists('pll_save_post_translations') && function_exists('pll_get_post')) {
            pll_save_post_translations([
                $source_language => $source_id,
                $target_language => $target_id,
            ]);
            $translations_saved = (int) pll_get_post($source_id, $target_language) === $target_id;
        } else {
            $errors[] = $key . ': pll_save_post_translations unavailable';
        }
        if (!$translations_saved) {
            $errors[] = $key . ': Polylang translation link could not be verified';
        }

        $field_migration = null;
        $fields_already_migrated = false;
        if ($config['migrate_fields']) {
            $fields_already_migrated = get_post_meta($target_id, '_hireai_polylang_fields_migrated', true) === '3.10.0';
            if ($fields_already_migrated) {
                $previous_fields = is_array($previous_results[$key]['fields'] ?? null)
                    ? $previous_results[$key]['fields']
                    : [];
                $field_migration = [
                    'source_keys' => (array) ($previous_fields['source_keys'] ?? []),
                    'copied' => (array) ($previous_fields['copied'] ?? []),
                    'backup' => (array) ($previous_fields['backup'] ?? []),
                    'verified' => true,
                    'already_migrated' => true,
                ];
            } else {
                $field_migration = hireai_polylang_copy_page_fields($source_id, $target_id);
                $previous_fields = is_array($previous_results[$key]['fields'] ?? null)
                    ? $previous_results[$key]['fields']
                    : [];
                $field_migration['backup'] = hireai_polylang_preserve_backup(
                    $field_migration['backup'],
                    (array) ($previous_fields['backup'] ?? [])
                );
                if (!empty($field_migration['verified'])) {
                    update_post_meta($target_id, '_hireai_polylang_fields_migrated', '3.10.0');
                } else {
                    $errors[] = $key . ': English field copy verification failed';
                }
            }
        }

        $results[$key] = [
            'source_id' => $source_id,
            'target_id' => $target_id,
            'source_language' => $source_language,
            'target_language' => $target_language,
            'created_target' => $created_target,
            'fields' => $field_migration,
            'fields_already_migrated' => $fields_already_migrated,
        ];
    }

    $state = [
        'version' => hireai_get_version(),
        'time' => current_time('mysql'),
        'results' => $results,
        'errors' => $errors,
    ];
    update_option('hireai_polylang_pages_migration', $state, false);

    if (empty($errors)) {
        update_option('hireai_polylang_pages_migration_complete', hireai_get_version(), false);
        flush_rewrite_rules();
    }

    return $state;
}

function hireai_polylang_pages_rollback() {
    $state = get_option('hireai_polylang_pages_migration');
    if (!is_array($state) || empty($state['results'])) {
        return new WP_Error('hireai_no_migration', 'No migration audit record found.');
    }

    foreach (array_reverse($state['results'], true) as $key => $record) {
        $target_id = (int) ($record['target_id'] ?? 0);
        if ($target_id <= 0 || get_post_status($target_id) === false) {
            continue;
        }

        if (!empty($record['source_language']) && function_exists('pll_save_post_translations')) {
            pll_save_post_translations([
                (string) $record['source_language'] => (int) $record['source_id'],
            ]);
        }

        $fields = is_array($record['fields'] ?? null) ? $record['fields'] : [];
        foreach (($fields['backup'] ?? []) as $meta_key => $backup) {
            if (!empty($backup['existed'])) {
                update_post_meta($target_id, $meta_key, $backup['value']);
            } else {
                delete_post_meta($target_id, $meta_key);
            }
        }

        if (!empty($record['created_target'])) {
            wp_trash_post($target_id);
        }
        delete_post_meta($target_id, '_hireai_polylang_fields_migrated');
        unset($record);
    }

    delete_option('hireai_polylang_pages_migration_complete');
    update_option('hireai_polylang_pages_migration_rolled_back', current_time('mysql'), false);
    flush_rewrite_rules();
    return true;
}

function hireai_polylang_faq_duplicate_has_custom_content($page_id) {
    $page = get_post((int) $page_id);
    if (!$page instanceof WP_Post) {
        return true;
    }

    if (trim((string) $page->post_content) !== '' || trim((string) $page->post_excerpt) !== '') {
        return true;
    }
    if (trim((string) $page->post_title) !== '常见问题') {
        return true;
    }

    foreach ((array) get_post_meta((int) $page_id) as $meta_key => $values) {
        if (strpos((string) $meta_key, '_') === 0) {
            continue;
        }
        foreach ((array) $values as $value) {
            if (is_array($value)) {
                if (!empty($value)) {
                    return true;
                }
            } elseif (is_scalar($value)) {
                if (trim((string) $value) !== '') {
                    return true;
                }
            } elseif (!is_null($value)) {
                return true;
            }
        }
    }
    return false;
}

function hireai_polylang_faq_dedupe_once() {
    if (!current_user_can('manage_options') || get_option('hireai_faq_dedupe_done')) {
        return;
    }
    foreach (['pll_get_post', 'pll_set_post_language', 'pll_save_post_translations'] as $polylang_function) {
        if (!function_exists($polylang_function)) {
            return;
        }
    }

    $canonical_id = 686;
    $duplicate_id = 2519;
    $english_id = 2521;
    $page_ids = [
        'canonical' => $canonical_id,
        'duplicate' => $duplicate_id,
        'english' => $english_id,
    ];

    foreach ($page_ids as $page_id) {
        $page = get_post($page_id);
        if (!$page instanceof WP_Post || $page->post_type !== 'page' || $page->post_status === 'trash') {
            return;
        }
    }

    pll_save_post_translations(['zh' => $duplicate_id]);
    pll_set_post_language($canonical_id, 'zh');
    pll_set_post_language($english_id, 'en');
    update_post_meta($canonical_id, '_wp_page_template', 'page-faq.php');
    pll_save_post_translations([
        'zh' => $canonical_id,
        'en' => $english_id,
    ]);

    if ((int) pll_get_post($canonical_id, 'en') !== $english_id || (int) pll_get_post($english_id, 'zh') !== $canonical_id) {
        return;
    }

    $trashed = false;
    $trash_skipped_reason = '';
    if (hireai_polylang_faq_duplicate_has_custom_content($duplicate_id)) {
        $trash_skipped_reason = 'duplicate_has_custom_content';
    } elseif (wp_trash_post($duplicate_id)) {
        $trashed = true;
    } else {
        return;
    }

    $state = get_option('hireai_polylang_pages_migration');
    if (is_array($state) && isset($state['results']['faq'])) {
        $state['results']['faq']['source_id'] = $canonical_id;
        update_option('hireai_polylang_pages_migration', $state, false);
    }

    update_option('hireai_faq_dedupe_done', [
        'version' => '3.10.2',
        'time' => current_time('mysql'),
        'canonical_source_id' => $canonical_id,
        'english_target_id' => $english_id,
        'trashed_source_id' => $trashed ? $duplicate_id : 0,
        'trash_skipped_reason' => $trash_skipped_reason,
    ], false);
}
add_action('admin_init', 'hireai_polylang_faq_dedupe_once', 10);

function hireai_polylang_pages_maybe_migrate() {
    if (!current_user_can('manage_options') || !function_exists('pll_save_post_translations')) {
        return;
    }

    $completed = (string) get_option('hireai_polylang_pages_migration_complete', '');
    if ($completed !== '' && version_compare($completed, '3.10.0', '>=')) {
        return;
    }

    hireai_polylang_pages_migrate();
}
add_action('admin_init', 'hireai_polylang_pages_maybe_migrate', 20);

if (class_exists('WP_CLI')) {
    WP_CLI::add_command('hireai migrate-polylang-pages', static function () {
        $state = hireai_polylang_pages_migrate();
        WP_CLI::line(wp_json_encode($state, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        WP_CLI::success('Polylang page migration finished. Review errors field before publishing.');
    });
    WP_CLI::add_command('hireai rollback-polylang-pages', static function () {
        $result = hireai_polylang_pages_rollback();
        if (is_wp_error($result)) {
            WP_CLI::error($result->get_error_message());
        }
        WP_CLI::success('Polylang page migration rollback finished.');
    });
}

/* -------------------------------------------------------------------------
 * 0.1 数字员工详情页重写规则：/employee/<slug>/ -> 单页 + 模板 page-employee-detail.php
 *      兼容 Aurelian Prime 风格，每个数字员工是独立 WP 子页面，slug = employee-<name>
 * ---------------------------------------------------------------------- */
add_action('init', function () {
    add_rewrite_rule(
        '^employee/([^/]+)/?$',
        'index.php?pagename=employee&hireai_emp_slug=$matches[1]',
        'top'
    );
}, 20);

add_filter('query_vars', function ($vars) {
    $vars[] = 'hireai_emp_slug';
    $vars[] = 'solution_tag';
    $vars[] = 'solution_page';
    return $vars;
});

add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) {
        return;
    }
    $missing_tags = get_option('hireai_missing_solution_tags', []);
    if (empty($missing_tags) || !is_array($missing_tags)) {
        return;
    }
    printf(
        '<div class="notice notice-warning"><p><strong>聘AI：</strong>以下商品标签尚未在“站点设置 → 解决方案标签”配置中英文文案，前台筛选已隐藏：%s</p></div>',
        esc_html(implode(', ', array_map('strval', $missing_tags)))
    );
});

add_action('pre_get_posts', function ($q) {
    if (!is_admin() && $q->is_main_query() && $q->get('pagename') === 'employee' && ($slug = $q->get('hireai_emp_slug'))) {
        // 让页头/页脚用 page-employee-detail 模板（父页面）
        $q->set('pagename', 'employee');
        // 不修改主查询：靠模板层面 get_page_by_path() 取具体员工
    }
});

/* -------------------------------------------------------------------------
 * 0.2 自动把每个 employee-* 页面也映射到 /employee/<slug>/
 *      在页面保存时清 rewrite cache，使新规则立即生效
 * ---------------------------------------------------------------------- */
add_action('save_post_page', function ($post_id, $post) {
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
        return;
    }
    if ($post->post_status !== 'publish') {
        return;
    }
    // 仅当 slug 以 employee- 开头才重建 rewrite 缓存
    if (strpos($post->post_name, 'employee-') === 0) {
        flush_rewrite_rules(false);
    }
}, 20, 2);

/* v3.9.4: 页面保存时触发缓存插件失效
 *   - ACF 内部缓存由 acf/save_post 回调重置
 *   - 页面缓存依赖 LiteSpeed 自动失效
 */
add_action('save_post_page', function ($post_id, $post) {
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
        return;
    }
    // 清 LiteSpeed Cache（如果安装）
    if (class_exists('LiteSpeed_Cache_API')) {
        do_action('litespeed_purge_post', $post_id);
    }
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('[hireai v3.0.8] page_save cache_clear: post_id=' . $post_id);
    }
}, 30, 2);

/* v3.9.4 / v3.11.15: ACF save_post 清内部 values store 与对象缓存
 *   - reset() 清 ACF 内存 store
 *   - 兼容 v3.9.3 的 post_meta / acf_field_values 对象缓存清理；
 *     LiteSpeed/Redis 下只 reset 内存 store 仍可能读到旧值
 */
add_action('acf/save_post', function ($post_id) {
    if (function_exists('acf_get_store')) {
        $values_store = acf_get_store('values');
        if (is_object($values_store) && method_exists($values_store, 'reset')) {
            $values_store->reset();
        }
    }
    if (is_numeric($post_id)) {
        $post_id = (int) $post_id;
        /* LiteSpeed/Redis 等对象缓存可能单独缓存 acf_field_values 与 post_meta；
         * 只 reset ACF 内存 store 不够，保存后仍可能读到旧值。 */
        if (function_exists('wp_cache_delete_group')) {
            wp_cache_delete_group('acf_field_values');
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($post_id, 'post_meta');
            wp_cache_delete($post_id, 'posts');
        }
        if (function_exists('clean_post_cache')) {
            clean_post_cache($post_id);
        }
    }
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('[hireai v3.11.15] acf_save cache_clear: post_id=' . $post_id);
    }
}, 20);

/* v3.11.15: 部分安全/图片优化插件会从允许列表移除 webp。
 * 主题侧补回，避免 ACF 图片字段上传时报“文件类型不受支持”。 */
add_filter('upload_mimes', function ($mimes) {
    if (!is_array($mimes)) {
        $mimes = [];
    }
    if (!isset($mimes['webp']) || $mimes['webp'] !== 'image/webp') {
        $mimes['webp'] = 'image/webp';
    }
    return $mimes;
}, 99);

/* v3.11.15: 服务器 finfo 不可用或把 webp 识别成 application/octet-stream 时，
 * 用 RIFF/WEBP 文件头兜底。只处理 .webp 扩展名，不改变其它文件类型。 */
add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename, $mimes) {
    if (!is_array($data)) {
        $data = [];
    }
    if (strtolower((string) pathinfo((string) $filename, PATHINFO_EXTENSION)) !== 'webp') {
        return $data;
    }

    $type = isset($data['type']) ? (string) $data['type'] : '';
    if ($type === 'image/webp' || $type === 'image/x-webp') {
        /* 某些插件只补了 type、没补 ext，或 ext 与扩展名不一致，统一回 webp。 */
        $data['type'] = 'image/webp';
        $data['ext']  = 'webp';
        return $data;
    }
    if ($type !== '' && $type !== 'application/octet-stream') {
        return $data;
    }

    $detected = '';
    if (is_string($file) && $file !== '' && file_exists($file)) {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = (string) @finfo_file($finfo, $file);
                @finfo_close($finfo);
            }
        }
        if ($detected === '' && function_exists('getimagesize')) {
            $info = @getimagesize($file);
            if (!empty($info['mime'])) {
                $detected = (string) $info['mime'];
            }
        }
        if ($detected === '') {
            $handle = @fopen($file, 'rb');
            if ($handle) {
                $head = (string) @fread($handle, 12);
                @fclose($handle);
                if (substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP') {
                    $detected = 'image/webp';
                }
            }
        }
    }

    if ($detected === 'image/webp' || $detected === 'image/x-webp') {
        $data['type'] = 'image/webp';
        $data['ext']  = 'webp';
    }

    return $data;
}, 99, 4);

/* -------------------------------------------------------------------------
 * 0. 辅助函数（带默认值回退，ACF 未装时优雅降级）
 * ---------------------------------------------------------------------- */

/**
 * 当前语言后缀（双语方案 B）：无 URL 语言标记时用 cookie 回退，否则英文
 */
function hireai_explicit_url_lang() {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    $home_path = trim((string) wp_parse_url(hireai_site_root_url(), PHP_URL_PATH), '/');
    $path      = trim((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/', PHP_URL_PATH), '/');
    if ($home_path !== '' && strpos($path . '/', $home_path . '/') === 0) {
        $path = trim(substr($path, strlen($home_path)), '/');
    }

    $segments = $path === '' ? [] : explode('/', $path);
    $first    = strtolower((string) ($segments[0] ?? ''));
    $query_lang = isset($_GET['lang']) ? strtolower(trim((string) wp_unslash($_GET['lang']))) : '';

    if (in_array($query_lang, ['zh', 'en'], true)) {
        $cache = $query_lang;
        return $cache;
    }

    if (in_array($first, ['zh', 'en'], true)) {
        $cache = $first;
        return $cache;
    }

    $cache = '';
    return $cache;
}

function hireai_lang_suffix() {
    $url_lang = hireai_explicit_url_lang();
    if ($url_lang !== '') {
        return '_' . $url_lang;
    }

    $cookie_lang = isset($_COOKIE['hireai_lang']) ? strtolower(trim((string) $_COOKIE['hireai_lang'])) : '';
    if (in_array($cookie_lang, ['zh', 'en'], true)) {
        return '_' . $cookie_lang;
    }

    if (function_exists('pll_current_language')) {
        $polylang_lang = pll_current_language('slug');
        if (in_array($polylang_lang, ['zh', 'en'], true)) {
            return '_' . $polylang_lang;
        }
    }

    return '_zh';
}

function hireai_current_lang() {
    return hireai_lang_suffix() === '_en' ? 'en' : 'zh';
}

add_filter('request', function ($request) {
    if (is_admin() || !function_exists('pll_set_current_language')) {
        return $request;
    }

    $lang = hireai_explicit_url_lang();
    if ($lang === '' || !pll_set_current_language($lang)) {
        return $request;
    }
    if (!empty($request['page_id']) && function_exists('pll_get_post')) {
        $translated_id = pll_get_post((int) $request['page_id'], $lang);
        if ($translated_id) {
            $request['page_id'] = (int) $translated_id;
            unset($request['lang']);
        }
        return $request;
    }

    $home_path = trim((string) wp_parse_url(hireai_site_root_url(), PHP_URL_PATH), '/');
    $path      = trim((string) wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/', PHP_URL_PATH), '/');
    if ($home_path !== '' && strpos($path . '/', $home_path . '/') === 0) {
        $path = trim(substr($path, strlen($home_path)), '/');
    }

    $segments = $path === '' ? [] : explode('/', $path);
    if (in_array(strtolower((string) ($segments[0] ?? '')), ['zh', 'en'], true)) {
        array_shift($segments);
    }

    /* The zh and en account pages share the "my-account" slug, so WP_Query may
       resolve pagename to the other language before Polylang's language filter
       applies. Pin the physical page id for the current language; endpoint
       query vars (orders, invites, ...) are preserved. When the English page
       does not exist yet, leave the request untouched so the legacy ?lang=en
       fallback behaves exactly as before. */
    if (hireai_is_my_account_path($segments)) {
        $account_pin = 0;
        if ($lang === 'en' && function_exists('hireai_account_en_page_id')) {
            $account_pin = (int) hireai_account_en_page_id();
        } elseif ($lang !== 'en' && function_exists('hireai_account_page_id')) {
            $account_pin = (int) hireai_account_page_id();
        }

        if ($account_pin > 0) {
            $request['page_id'] = $account_pin;
            unset($request['pagename'], $request['page'], $request['name'], $request['attachment'], $request['lang']);
            return $request;
        }
    }

    $source_id = url_to_postid(home_url('/' . implode('/', $segments) . (empty($segments) ? '' : '/')));
    if ($source_id && function_exists('pll_get_post')) {
        $translated_id = pll_get_post((int) $source_id, $lang);
        if ($translated_id) {
            $request['page_id'] = (int) $translated_id;
            unset($request['pagename'], $request['page'], $request['name'], $request['attachment']);
            unset($request['lang']);
        }
    }

    return $request;
});

function hireai_site_root_url() {
    $site_url = get_option('home');

    return is_string($site_url) && $site_url !== '' ? untrailingslashit($site_url) : untrailingslashit(home_url('/'));
}

function hireai_language_home_url($lang) {
    if (function_exists('pll_home_url')) {
        $home_url = pll_home_url($lang);
        if (is_string($home_url) && $home_url !== '') {
            return untrailingslashit($home_url);
        }
    }

    return untrailingslashit(hireai_site_root_url()) . '/' . $lang . '/';
}

function hireai_translated_permalink($post_id, $lang) {
    if (!function_exists('pll_get_post_translations') && !function_exists('pll_get_post')) {
        return null;
    }

    $translated_id = 0;
    if (function_exists('pll_get_post_translations')) {
        $translations = pll_get_post_translations((int) $post_id);
        if (is_array($translations) && !empty($translations[$lang])) {
            $translated_id = (int) $translations[$lang];
        }
    }

    if (!$translated_id && function_exists('pll_get_post')) {
        $translated_id = (int) pll_get_post((int) $post_id, $lang);
    }

    if (!$translated_id) {
        return null;
    }

    if (function_exists('pll_get_post_language')
        && pll_get_post_language((int) $translated_id, 'slug') !== $lang) {
        return null;
    }

    $permalink = get_permalink((int) $translated_id);

    return is_string($permalink) && $permalink !== '' ? $permalink : null;
}

function hireai_translated_term_link($term_id, $lang) {
    if (!function_exists('pll_get_term_translations') && !function_exists('pll_get_term')) {
        return null;
    }

    $translated_id = 0;
    if (function_exists('pll_get_term_translations')) {
        $translations = pll_get_term_translations((int) $term_id);
        if (is_array($translations) && !empty($translations[$lang])) {
            $translated_id = (int) $translations[$lang];
        }
    }

    if (!$translated_id && function_exists('pll_get_term')) {
        $translated_id = (int) pll_get_term((int) $term_id, $lang);
    }

    if (!$translated_id) {
        return null;
    }

    if (function_exists('pll_get_term_language')
        && pll_get_term_language((int) $translated_id, 'slug') !== $lang) {
        return null;
    }

    $term_link = get_term_link((int) $translated_id);

    return is_string($term_link) && !is_wp_error($term_link) && $term_link !== '' ? $term_link : null;
}

function hireai_url_without_language_prefix($url) {
    $parts = wp_parse_url($url);
    $home_parts = wp_parse_url(hireai_site_root_url());
    $home_path = trim((string) ($home_parts['path'] ?? ''), '/');
    $path = trim((string) ($parts['path'] ?? ''), '/');

    if ($home_path !== '' && strpos($path . '/', $home_path . '/') === 0) {
        $path = trim(substr($path, strlen($home_path)), '/');
    }

    $segments = $path === '' ? [] : explode('/', $path);
    if (isset($segments[0]) && in_array(strtolower((string) $segments[0]), ['zh', 'en'], true)) {
        array_shift($segments);
    }

    $segments = array_values(array_filter($segments, static function ($segment) {
        return $segment !== '';
    }));

    return $segments;
}

function hireai_url_to_post_id($url, array $segments) {
    $candidates = [(string) $url];
    $candidates[] = hireai_site_root_url() . '/' . implode('/', $segments) . (empty($segments) ? '' : '/');

    foreach (array_unique($candidates) as $candidate) {
        $post_id = (int) url_to_postid($candidate);
        if ($post_id > 0) {
            return $post_id;
        }
    }

    $slug = (string) end($segments);
    if ($slug === '') {
        return 0;
    }

    $page = get_page_by_path($slug);
    return $page instanceof WP_Post ? (int) $page->ID : 0;
}

function hireai_url_to_term_id(array $segments) {
    $slug = (string) end($segments);
    if ($slug === '') {
        return 0;
    }

    $requested_path = implode('/', $segments);
    foreach (get_taxonomies(['public' => true], 'names') as $taxonomy) {
        $term = get_term_by('slug', $slug, $taxonomy);
        $term_link = $term instanceof WP_Term ? get_term_link($term) : '';
        if (is_string($term_link)
            && !is_wp_error($term_link)
            && implode('/', hireai_url_without_language_prefix($term_link)) === $requested_path) {
            return (int) $term->term_id;
        }
    }

    return 0;
}

function hireai_url_with_clean_query($url, $query_string) {
    if ($query_string === null || $query_string === '') {
        return $url;
    }

    parse_str((string) $query_string, $query_args);
    unset($query_args['lang']);

    return $query_args ? add_query_arg($query_args, $url) : $url;
}

function hireai_employee_detail_post_id() {
    $slug = function_exists('get_query_var') ? get_query_var('hireai_emp_slug') : '';
    if (!is_string($slug) || $slug === '') {
        return 0;
    }

    $posts = get_posts([
        'name'        => $slug,
        'post_type'   => 'post',
        'post_status' => 'publish',
        'numberposts' => 1,
    ]);

    return isset($posts[0]->ID) ? (int) $posts[0]->ID : 0;
}

function hireai_is_single_physical_bilingual_post($post_id) {
    $post_id = (int) $post_id;
    if ($post_id <= 0) {
        return false;
    }

    $single_physical_templates = [
        'front-page.php',
        'page-ai-employees.php',
        'page-ai-solutions.php',
        'page-cases-insights.php',
        'page-faq.php',
        'page-contact.php',
        'page-employee-detail.php',
    ];

    if (in_array((string) get_post_meta($post_id, '_wp_page_template', true), $single_physical_templates, true)) {
        return true;
    }

    $post = get_post($post_id);
    return $post instanceof WP_Post && $post->post_type === 'page' && $post->post_name === 'my-account';
}

function hireai_single_physical_url(array $segments, $lang, $query_string = '') {
    $lang = $lang === 'zh' ? 'zh' : 'en';
    $segments = array_values(array_filter($segments, static function ($segment) {
        return $segment !== '';
    }));

    if (empty($segments)) {
        return hireai_language_home_url($lang);
    }

    if ($lang === 'zh') {
        array_unshift($segments, 'zh');
    }

    $url = hireai_site_root_url() . '/' . implode('/', $segments) . '/';
    $url = hireai_url_with_clean_query($url, (string) $query_string);

    return $lang === 'en' ? add_query_arg(['lang' => 'en'], $url) : $url;
}

function hireai_is_employee_detail_path(array $segments) {
    return count($segments) === 2 && $segments[0] === 'employee';
}

function hireai_is_my_account_path(array $segments) {
    return isset($segments[0]) && $segments[0] === 'my-account';
}

/**
 * Resolve an internal page URL to the current language.
 *
 * Prefer Polylang post/term translations so localized slugs and physical
 * language prefixes stay authoritative. Single-physical bilingual pages retain
 * their legacy rendering URL because they have no Polylang translation post.
 */
function hireai_localized_url($url, $lang = null) {
    $url = trim((string) $url);
    if ($url === '' || $url === '#' || $url[0] === '#') {
        return $url;
    }

    $lang = in_array($lang, ['zh', 'en'], true) ? $lang : hireai_current_lang();
    $parts = wp_parse_url($url);
    $home_parts = wp_parse_url(hireai_site_root_url());

    if (!empty($parts['scheme']) && !in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)) {
        return $url;
    }

    if (!empty($parts['host']) && strtolower((string) $parts['host']) !== strtolower((string) ($home_parts['host'] ?? ''))) {
        return hireai_url_with_clean_query($url, (string) ($parts['query'] ?? ''));
    }

    $segments = hireai_url_without_language_prefix($url);
    $translated_url = null;
    $source_post_id = 0;
    $source_term_id = 0;

    if (empty($segments)) {
        $translated_url = hireai_language_home_url($lang);
    } else {
        if (hireai_is_employee_detail_path($segments)) {
            $translated_url = hireai_language_home_url($lang) . implode('/', $segments) . '/';
        } else {
            $source_post_id = hireai_url_to_post_id($url, $segments);
        }
        if ($source_post_id > 0) {
            $translated_url = hireai_translated_permalink($source_post_id, $lang);
            if ($translated_url === null && hireai_is_single_physical_bilingual_post($source_post_id)) {
                $translated_url = hireai_single_physical_url($segments, $lang, (string) ($parts['query'] ?? ''));
            }
        } else {
            $source_term_id = hireai_url_to_term_id($segments);
            if ($source_term_id > 0) {
                $translated_url = hireai_translated_term_link($source_term_id, $lang);
            }
        }
    }

    if ($translated_url === null) {
        $translated_url = empty($segments)
            ? hireai_language_home_url($lang)
            : ($source_post_id > 0 || $source_term_id > 0
                ? hireai_language_home_url($lang)
                : hireai_language_home_url($lang) . implode('/', $segments) . '/');
    }

    $translated_url = hireai_url_with_clean_query(untrailingslashit($translated_url), (string) ($parts['query'] ?? ''));

    return $translated_url . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
}

class HireAI_Localized_Nav_Walker extends Walker_Nav_Menu {
    public function start_el(&$output, $item, $depth = 0, $args = null, $current_object_id = 0) {
        if (!empty($item->hireai_skip_localize)) {
            parent::start_el($output, $item, $depth, $args, $current_object_id);
            return;
        }

        if (!empty($item->url)
            && $item->type === 'post_type'
            && ($item->object ?? '') === 'page'
            && (int) ($item->object_id ?? 0) > 0) {
            $permalink = hireai_translated_permalink((int) $item->object_id, hireai_current_lang());
            $item->url = $permalink !== null ? $permalink : hireai_localized_url($item->url);
        } elseif (!empty($item->url)) {
            $item->url = hireai_localized_url($item->url);
        }

        parent::start_el($output, $item, $depth, $args, $current_object_id);
    }
}

add_filter('wp_nav_menu_args', function ($args) {
    if (($args['theme_location'] ?? '') === 'primary') {
        $args['walker'] = new HireAI_Localized_Nav_Walker();
    }
    return $args;
});

function hireai_language_switch_url($target_lang) {
    $target_lang = $target_lang === 'zh' ? 'zh' : 'en';
    $request_uri = isset($_SERVER['REQUEST_URI']) ? esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])) : '/';
    $request_segments = hireai_url_without_language_prefix($request_uri);
    $request_query = (string) (wp_parse_url($request_uri, PHP_URL_QUERY) ?? '');

    if (hireai_is_employee_detail_path($request_segments)) {
        return hireai_url_with_clean_query(
            hireai_language_home_url($target_lang) . implode('/', $request_segments) . '/',
            $request_query
        );
    }
    if (hireai_is_my_account_path($request_segments)) {
        /* The account page has a physical page per language. Build the switch
           target from its permalink and keep the endpoint path, so no ?lang=
           parameter is generated. Only fall back to the legacy single-physical
           URL when the English page does not exist. */
        $en_id = function_exists('hireai_account_en_page_id') ? hireai_account_en_page_id() : 0;
        if ($en_id > 0) {
            $account_id = $target_lang === 'en' ? $en_id : hireai_account_page_id();
            $permalink = $account_id > 0 ? get_permalink($account_id) : '';
            if (is_string($permalink) && $permalink !== '') {
                $tail = array_slice($request_segments, 1);
                $url = trailingslashit($permalink);
                if (!empty($tail)) {
                    $url .= implode('/', $tail) . '/';
                }
                return hireai_url_with_clean_query($url, $request_query);
            }
        }

        return hireai_single_physical_url($request_segments, $target_lang, $request_query);
    }

    $current_post_id = (int) get_queried_object_id();
    if ($current_post_id === 0 && function_exists('hireai_employee_detail_post_id')) {
        $current_post_id = hireai_employee_detail_post_id();
    }
    if ($current_post_id > 0) {
        $translated_url = hireai_translated_permalink($current_post_id, $target_lang);
        if ($translated_url !== null) {
            return hireai_url_with_clean_query(
                $translated_url,
                (string) (wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/', PHP_URL_QUERY) ?? '')
            );
        }
    }

    if ($current_post_id > 0 && hireai_is_single_physical_bilingual_post($current_post_id)) {
        return hireai_single_physical_url(
            $request_segments,
            $target_lang,
            $request_query
        );
    }

    $queried_object = get_queried_object();
    if ($queried_object instanceof WP_Term) {
        $translated_term_url = hireai_translated_term_link((int) $queried_object->term_id, $target_lang);
        if ($translated_term_url !== null) {
            return hireai_url_with_clean_query(
                $translated_term_url,
                (string) (wp_parse_url(isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : '/', PHP_URL_QUERY) ?? '')
            );
        }
    }

    return hireai_language_home_url($target_lang);
}

/**
 * 取 ACF 字段（自动追加语言后缀），带默认值回退
 *
 * @param string $name     字段基础名（不含语言后缀）
 * @param mixed  $default  默认值（无 ACF 或字段为空时返回）
 * @param mixed  $post_id  可选 post_id / 'option'
 * @return mixed
 */
function site_field($name, $default = '', $post_id = false) {
    if (function_exists('get_field')) {
        $v = $post_id ? get_field($name, $post_id) : get_field($name);
        // v3.0.4 hotfix: 防御 ACF 把 text 字段错配成 link/image/repeater 时返回数组
        // ——返回数组会导致 esc_html() 输出 "Array" 或触发 PHP Warning。
        if (is_array($v)) {
            // 若是 ACF link 风格数组（['title'=>...,'url'=>...,'target'=>...]) 且 title 非空，提取 title
            if (isset($v['title']) && is_string($v['title']) && $v['title'] !== '') {
                return $v['title'];
            }
            // 否则一律回退到默认值（避免 "Array" 泄漏到前端）
            return $default;
        }
        if ($v !== null && $v !== '' && $v !== false) {
            return substr((string) $name, -4) === '_url' && is_string($v) ? hireai_localized_url($v) : $v;
        }
    }
    return $default;
}

/**
 * 取语言化字段：site_field( $name . hireai_lang_suffix(), ... )
 */
function hireai_field($name, $default = '', $post_id = false) {
    $localized_value = site_field($name . hireai_lang_suffix(), '__hireai_missing__', $post_id);
    if ($localized_value !== '__hireai_missing__') {
        return substr((string) $name, -4) === '_url' && is_string($localized_value)
            ? hireai_localized_url($localized_value)
            : $localized_value;
    }

    $value = site_field($name, $default, $post_id);
    return substr((string) $name, -4) === '_url' && is_string($value) ? hireai_localized_url($value) : $value;
}

/**
 * lookbook_field — hireai_field 的别名（v1.1.0 兼容）
 * page-ai-employees.php 使用此函数名
 */
function lookbook_field($name, $default = '', $post_id = false) {
    return hireai_field($name, $default, $post_id);
}

/**
 * lookbook_img — hireai_default_image 的别名
 */
function lookbook_img($name = '') {
    return hireai_default_image($name);
}

/**
 * lookbook_fallback_employees — 返回兜底数字员工数据
 */
function lookbook_fallback_employees() {
    $suffix = function_exists('hireai_lang_suffix') ? hireai_lang_suffix() : '';
    $is_zh  = ('_zh' === $suffix);
    $employees = [
        [
            'kicker' => $is_zh ? '战略精英' : 'Strategic Elite',
            'title'  => $is_zh ? '公共关系审计' : 'Public Relations Audit',
            'desc'   => $is_zh ? '基于专有神经网络，对您的线上与线下形象做取证级分析，精准测绘全球市场的认知、情绪与影响力缺口。' : 'A forensic analysis of your digital and physical presence. Leveraging proprietary neural networks to map perception, sentiment, and influence gaps in global markets.',
            'button' => $is_zh ? '咨询' : 'Inquire',
            'image'  => 'lookbook/service-1.png',
            'url'    => home_url('/contact/'),
        ],
        [
            'kicker' => $is_zh ? '知识产权资产' : 'Intellectual Asset',
            'title'  => $is_zh ? 'IP 联名合作' : 'IP Collaboration',
            'desc'   => $is_zh ? '让经典品牌与数字生命力交融，以传奇 IP 与生成式架构共创元宇宙内外的新收入曲线。' : 'Bridging heritage brands with digital longevity. We facilitate the synthesis of legendary IP and generative architecture to create new revenue streams.',
            'button' => $is_zh ? '查看作品' : 'Explore Portfolio',
            'image'  => 'lookbook/service-2.png',
            'url'    => home_url('/contact/'),
        ],
        [
            'kicker' => $is_zh ? '视觉商业' : 'Visual Commerce',
            'title'  => $is_zh ? '电商视觉场景' : 'E-commerce Sets',
            'desc'   => $is_zh ? '超越实体影棚。我们用 AI 驱动照片级真实感，打造沉浸式高转化视觉场景。' : 'Beyond the physical studio. We architect immersive, high-conversion visual environments using AI-driven photorealism.',
            'button' => $is_zh ? '进入展厅' : 'View Showroom',
            'image'  => 'lookbook/service-3.png',
            'url'    => home_url('/contact/'),
        ],
        [
            'kicker' => $is_zh ? '数字精品艺术' : 'Digital Fine Art',
            'title'  => $is_zh ? 'AI 艺术图像设计' : 'AI Art Image Design',
            'desc'   => $is_zh ? '策展崇高。艺术家以先进生成模型为笔，创作超越物理边界的定制图像。' : 'Curating the sublime. Our artists utilize advanced generative models as their brushes to create bespoke imagery.',
            'button' => $is_zh ? '委托创作' : 'Commission',
            'image'  => 'lookbook/service-4.png',
            'url'    => home_url('/contact/'),
        ],
        [
            'kicker' => $is_zh ? '感官生活方式' : 'Sensory Lifestyle',
            'title'  => $is_zh ? '酒单设计师' : 'Cocktail Menu Designer',
            'desc'   => $is_zh ? '调酒学与分子 AI 的交汇。我们用神经网络分析风味谱系，设计招牌饮品身份。' : 'The intersection of mixology and molecular AI. We design signature drink identities by analyzing flavor profiles through neural networks.',
            'button' => $is_zh ? '预约咨询' : 'Book Consultation',
            'image'  => 'lookbook/service-5.png',
            'url'    => home_url('/contact/'),
        ],
    ];

    return array_map(static function ($employee) {
        $employee['url'] = hireai_localized_url($employee['url']);
        return $employee;
    }, $employees);
}

/**
 * 取图片 URL，兼容 ACF image 三种 return_format（数组/ID/URL）
 *
 * v3.0.8 (Bug A): 多 suffix 回退链 — `fp_prod1_image_zh` 找不到时自动尝试
 *   1. 同 suffix（如 `_zh`）
 *   2. 无 suffix（用户手动创建字段时常见）
 *   3. 反向 suffix（`_en` ↔ `_zh`）
 *   4. 默认资产
 */
function site_image_url($name, $default = '', $post_id = false) {
    if (function_exists('get_field')) {
        $v = $post_id ? get_field($name, $post_id) : get_field($name);
        if (site_image_url_is_valid($v)) {
            return site_image_url_resolve($v, $default);
        }
        // v3.0.8: suffix fallback chain — 尝试无 suffix + 反向 suffix
        if ($post_id === false && preg_match('/_([a-z]{2,3})$/', $name, $m)) {
            $cur_suffix = $m[1];
            $base = substr($name, 0, -strlen($cur_suffix));
            // 顺序：无 suffix → 反向 suffix
            $alt_suffixes = ['', ($cur_suffix === 'zh' ? '_en' : '_zh')];
            foreach ($alt_suffixes as $alt) {
                $alt_name = $base . $alt;
                if ($alt_name === $name) continue;
                $v2 = get_field($alt_name);
                if (site_image_url_is_valid($v2)) {
                    return site_image_url_resolve($v2, $default);
                }
            }
        }
    }
    return $default;
}

/**
 * v3.0.8 (Bug A) helper — 判断 ACF image 字段值是否"有内容"
 */
function site_image_url_is_valid($v) {
    if (is_array($v)) {
        return !empty($v['url']) || !empty($v['ID']) || !empty($v['id']);
    }
    if (is_string($v)) return $v !== '';
    if (is_numeric($v)) return intval($v) > 0;
    return $v !== null && $v !== false && $v !== '';
}

/**
 * v3.0.8 (Bug A) helper — 把 ACF image 字段值统一解析成 URL 字符串
 */
function site_image_url_resolve($v, $default = '') {
    if (is_array($v)) {
        if (!empty($v['url'])) return $v['url'];
        if (!empty($v['ID'])) {
            $url = wp_get_attachment_image_url($v['ID'], 'full');
            if ($url) return $url;
        }
        if (!empty($v['id'])) {
            $url = wp_get_attachment_image_url($v['id'], 'full');
            if ($url) return $url;
        }
    }
    if (is_numeric($v) && (int) $v > 0) {
        $url = wp_get_attachment_image_url((int) $v, 'full');
        return $url ?: $default;
    }
    if (is_string($v) && $v !== '') {
        // v3.0.8: 容错非标准 URL（相对路径 / 不带协议的本地路径）
        if (filter_var($v, FILTER_VALIDATE_URL)) return $v;
        // 相对路径或本地路径 → 当成 URL 返回（避免被 default 吞掉）
        if (strpos($v, '/') === 0 || strpos($v, './') === 0) return $v;
        return $v;
    }
    return $default;
}

/**
 * v3.0.8 hotfix — 兼容层：v3.0.8 commit 不小心删了 hireai_image()，导致 Fatal error。
 * 加回原函数（与 v3.0.7 完全一致），保持所有调用点工作。
 */
function hireai_image($name, $default = '', $post_id = false) {
    return site_image_url($name . hireai_lang_suffix(), $default, $post_id);
}

/**
 * 取 ACF link 字段，统一返回 ['url','title','target']
 */
function site_link($name, $default_url = '#', $default_title = '', $post_id = false) {
    if (function_exists('get_field')) {
        $v = $post_id ? get_field($name, $post_id) : get_field($name);
        if (is_array($v) && !empty($v['url'])) {
            return [
                'url'    => hireai_localized_url($v['url']),
                'title'  => ($v['title'] !== '' && $v['title'] !== null) ? $v['title'] : $default_title,
                'target' => isset($v['target']) ? $v['target'] : '',
            ];
        }
        if (is_string($v) && $v !== '') {
            return ['url' => hireai_localized_url($v), 'title' => $default_title, 'target' => ''];
        }
    }
    return ['url' => hireai_localized_url($default_url), 'title' => $default_title, 'target' => ''];
}

/**
 * 取语言化链接
 */
function hireai_link($name, $default_url = '#', $default_title = '', $post_id = false) {
    return site_link($name . hireai_lang_suffix(), $default_url, $default_title, $post_id);
}

/**
 * 获取指定语言的 ACF 字段（双语方案 B：_zh/_en 双字段独立编辑）
 * @param string $name     字段基础名（不含语言后缀）
 * @param string $lang     'zh' 或 'en'
 * @param mixed  $default  默认值
 * @param mixed  $post_id  可选 post_id / 'option'
 */
function hireai_field_lang($name, $lang, $default = '', $post_id = false) {
    $value = site_field($name . (($lang === 'en') ? '_en' : '_zh'), $default, $post_id);
    return substr((string) $name, -4) === '_url' && is_string($value) ? hireai_localized_url($value, $lang) : $value;
}

/**
 * 获取指定语言的 ACF 图片 URL
 */
function hireai_image_lang($name, $lang, $default = '', $post_id = false) {
    return site_image_url($name . (($lang === 'en') ? '_en' : '_zh'), $default, $post_id);
}

/**
 * v3.14.29 — 读取 ACF 图片原始值（保留 ID / 数组 / URL），回退链与 site_image_url() 一致。
 * 只读，不写 meta。
 */
function site_image_value($name, $post_id = false) {
    if (!function_exists('get_field')) {
        return null;
    }
    $v = $post_id ? get_field($name, $post_id) : get_field($name);
    if (site_image_url_is_valid($v)) {
        return $v;
    }
    if ($post_id === false && preg_match('/_(zh|en)$/', (string) $name, $m)) {
        $base = substr((string) $name, 0, -3);
        $alt_suffixes = ['', ($m[1] === 'zh' ? '_en' : '_zh')];
        foreach ($alt_suffixes as $alt) {
            $alt_name = $base . $alt;
            if ($alt_name === $name) {
                continue;
            }
            $v2 = get_field($alt_name);
            if (site_image_url_is_valid($v2)) {
                return $v2;
            }
        }
    }
    return null;
}

/**
 * v3.14.29 — URL → attachment ID，单请求内缓存；找不到返回 0。
 */
function hireai_attachment_id_from_url($url) {
    static $cache = [];
    $url = trim((string) $url);
    if ($url === '' || !function_exists('attachment_url_to_postid')) {
        return 0;
    }
    if (isset($cache[$url])) {
        return $cache[$url];
    }
    $decoded = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
    $base = [$url];
    if ($decoded !== $url) {
        $base[] = $decoded;
    }
    // WebP Express pass-through URLs wrap the real upload URL in ?src=.
    if (strpos($decoded, 'webpc-passthru.php') !== false) {
        $parts = function_exists('wp_parse_url') ? wp_parse_url($decoded) : parse_url($decoded);
        if (!empty($parts['query'])) {
            $query = [];
            parse_str($parts['query'], $query);
            if (!empty($query['src']) && is_string($query['src'])) {
                $inner = html_entity_decode(trim($query['src']), ENT_QUOTES, 'UTF-8');
                if ($inner !== '') {
                    $base[] = $inner;
                }
            }
        }
    }
    $candidates = [];
    foreach ($base as $candidate) {
        $candidates[] = $candidate;
        $clean = preg_replace('/[?#].*$/', '', $candidate);
        if ($clean !== '' && $clean !== $candidate) {
            $candidates[] = $clean;
        }
        if ($clean !== '') {
            $size_stripped = preg_replace('/-\d+x\d+(?=\.[A-Za-z0-9]+$)/', '', $clean);
            if ($size_stripped !== '' && $size_stripped !== $clean) {
                $candidates[] = $size_stripped;
            }
        }
    }
    $id = 0;
    foreach (array_values(array_unique(array_filter($candidates, 'is_string'))) as $candidate) {
        $id = (int) attachment_url_to_postid($candidate);
        if ($id > 0) {
            break;
        }
    }
    $cache[$url] = $id;
    return $id;
}

/**
 * v3.14.29 — 从 ACF 图片值（数组 / ID / URL）解析 attachment ID。
 */
function hireai_image_attachment_id($value) {
    if (is_array($value)) {
        foreach (['ID', 'id'] as $key) {
            if (!empty($value[$key])) {
                return (int) $value[$key];
            }
        }
        if (!empty($value['url'])) {
            return hireai_attachment_id_from_url($value['url']);
        }
        return 0;
    }
    if (is_numeric($value) && (int) $value > 0) {
        return (int) $value;
    }
    if (is_string($value) && $value !== '') {
        return hireai_attachment_id_from_url($value);
    }
    return 0;
}

/**
 * v3.14.29 — 统一 <img> 输出。
 *
 * 有 attachment ID 时走 wp_get_attachment_image()，自动带 srcset / sizes /
 * width / height；无 ID 时按传入 src 输出普通 <img>，保持旧 fallback 行为。
 *
 * @param array $args {
 *   src, attachment_id, alt, class, sizes, loading, decoding,
 *   fetchpriority, width, height, size
 * }
 */
function hireai_image_tag($args = []) {
    $args = wp_parse_args($args, [
        'src'           => '',
        'attachment_id' => 0,
        'alt'           => null,
        'class'         => '',
        'sizes'         => '',
        'loading'       => 'lazy',
        'decoding'      => 'async',
        'fetchpriority' => '',
        'onerror'       => '',
        'width'         => 0,
        'height'        => 0,
        'size'          => 'full',
    ]);

    $src = trim((string) $args['src']);
    $attachment_id = (int) $args['attachment_id'];
    if ($attachment_id <= 0 && $src !== '') {
        $attachment_id = hireai_attachment_id_from_url($src);
    }

    $attrs = [];
    if ($args['class'] !== '') {
        $attrs['class'] = $args['class'];
    }
    if ($args['alt'] !== null) {
        $attrs['alt'] = (string) $args['alt'];
    }
    if ($args['sizes'] !== '') {
        $attrs['sizes'] = $args['sizes'];
    }
    if ($args['loading'] !== '') {
        $attrs['loading'] = $args['loading'];
    }
    if ($args['decoding'] !== '') {
        $attrs['decoding'] = $args['decoding'];
    }
    if ($args['fetchpriority'] !== '') {
        $attrs['fetchpriority'] = $args['fetchpriority'];
    }
    if ($args['onerror'] !== '') {
        $attrs['onerror'] = $args['onerror'];
    }

    if ($attachment_id > 0) {
        $html = wp_get_attachment_image($attachment_id, $args['size'], false, $attrs);
        if (is_string($html) && $html !== '') {
            return $html;
        }
    }

    if ($src === '') {
        return '';
    }

    $attrs['src'] = $src;
    if ((int) $args['width'] > 0) {
        $attrs['width'] = (int) $args['width'];
    }
    if ((int) $args['height'] > 0) {
        $attrs['height'] = (int) $args['height'];
    }

    $html = '<img';
    foreach ($attrs as $name => $value) {
        $html .= ' ' . $name . '="' . esc_attr($value) . '"';
    }
    $html .= '>';
    return $html;
}

/**
 * Speed pass 2026-12-30 — 补齐文章正文图片缺失的 srcset / sizes / width / height。
 *
 * 部分历史文章图片未带 wp-image-* class，WordPress 无法自动关联附件；
 * 这里按 src（含 webpc-passthru.php?src=...）反查附件 ID，仅补缺失属性，
 * 不覆盖已有属性、不改动图片内容或版式。
 */
function hireai_enhance_content_image_tag($filtered_image, $context = '', $attachment_id = 0) {
    if (is_admin() || is_feed() || !is_string($filtered_image) || $filtered_image === '') {
        return $filtered_image;
    }
    if (function_exists('is_singular') && !is_singular('post')) {
        return $filtered_image;
    }
    if (!class_exists('WP_HTML_Tag_Processor')) {
        return $filtered_image;
    }

    $processor = new WP_HTML_Tag_Processor($filtered_image);
    if (!$processor->next_tag('IMG')) {
        return $filtered_image;
    }

    $src = (string) $processor->get_attribute('src');
    $attachment_id = (int) $attachment_id;
    if ($attachment_id <= 0 && $src !== '') {
        $attachment_id = hireai_attachment_id_from_url($src);
    }
    if ($attachment_id <= 0) {
        return $filtered_image;
    }

    $src_data = wp_get_attachment_image_src($attachment_id, 'full');
    if (is_array($src_data) && !empty($src_data[1]) && !empty($src_data[2])) {
        $width_attr = $processor->get_attribute('width');
        $height_attr = $processor->get_attribute('height');
        if ($width_attr === null || $width_attr === '') {
            $processor->set_attribute('width', (string) (int) $src_data[1]);
        }
        if ($height_attr === null || $height_attr === '') {
            $processor->set_attribute('height', (string) (int) $src_data[2]);
        }
    }

    $srcset = (string) $processor->get_attribute('srcset');
    if ($srcset === '') {
        $generated = wp_get_attachment_image_srcset($attachment_id, 'full');
        if (is_string($generated) && $generated !== '') {
            $srcset = $generated;
            $processor->set_attribute('srcset', $generated);
        }
    }

    if ($srcset !== '') {
        $sizes = $processor->get_attribute('sizes');
        if ($sizes === null || $sizes === '') {
            $natural_width = (is_array($src_data) && !empty($src_data[1])) ? (int) $src_data[1] : 0;
            $max_width = $natural_width > 0 ? min($natural_width, 720) : 720;
            $processor->set_attribute('sizes', sprintf('(max-width: 780px) calc(100vw - 40px), %dpx', $max_width));
        }
    }

    return $processor->get_updated_html();
}
add_filter('wp_content_img_tag', 'hireai_enhance_content_image_tag', 10, 3);

/**
 * v3.14.29 — 按字段名读取 ACF 图片并输出统一 <img>（自动加当前语言后缀）。
 */
function hireai_image_field_tag($name, $args = []) {
    $args = wp_parse_args($args, [
        'default' => '',
        'post_id' => false,
    ]);
    $field_name = $name . (function_exists('hireai_lang_suffix') ? hireai_lang_suffix() : '');
    $raw = site_image_value($field_name, $args['post_id']);
    $src = site_image_url_resolve($raw, $args['default']);
    if (($src === '' || $src === null) && $args['default'] !== '') {
        $src = $args['default'];
    }
    $args['src'] = (string) $src;
    $args['attachment_id'] = hireai_image_attachment_id($raw);
    unset($args['default'], $args['post_id']);
    return hireai_image_tag($args);
}

/**
 * v3.14.29 — 首页 hero 图片 URL（供模板与 wp_head preload 共用）。
 */
function hireai_home_hero_image_url() {
    $front_page_id = function_exists('hireai_front_page_data_id')
        ? hireai_front_page_data_id()
        : (int) get_option('page_on_front');
    $default = get_stylesheet_directory_uri() . '/assets/img/defaults/hero-home.jpg';
    return (string) hireai_image('fp_hero_image', $default, $front_page_id);
}

/**
 * v3.14.29 — 品牌 logo 统一入口。
 *
 * 页头、移动端抽屉、页脚共用同一个 URL。优先保留后台自定义 logo；
 * 若后台仍指向旧版 bundled logo.png，则切换到压缩后的 logo.svg。
 */
function hireai_brand_logo_url($post_id = 'option') {
    $default = get_stylesheet_directory_uri() . '/assets/img/logo.svg';
    $candidates = [];
    if (function_exists('hireai_image')) {
        $candidates[] = hireai_image('header_logo', '', $post_id);
        $candidates[] = hireai_image('footer_logo', '', $post_id);
    }
    foreach ($candidates as $url) {
        $url = trim((string) $url);
        if ($url === '') {
            continue;
        }
        if (preg_match('#/assets/img/logo(?:@2x)?\.png(?:\?|$)#i', $url)) {
            continue;
        }
        return $url;
    }
    return $default;
}

/**
 * v3.14.29 — 仅首页输出 hero 图片 preload（存在图片时）。
 */
function hireai_preload_home_hero_image() {
    if (!is_front_page()) {
        return;
    }
    $url = hireai_home_hero_image_url();
    if ($url === '') {
        return;
    }

    $attachment_id = hireai_attachment_id_from_url($url);
    $href = $url;
    $srcset = '';
    if ($attachment_id > 0) {
        $src = wp_get_attachment_image_src($attachment_id, 'full');
        if (is_array($src) && !empty($src[0])) {
            $href = (string) $src[0];
        }
        $srcset = (string) wp_get_attachment_image_srcset($attachment_id, 'full');
    }

    echo '<link rel="preload" as="image" href="' . esc_url($href) . '"';
    if ($srcset !== '') {
        echo ' imagesrcset="' . esc_attr($srcset) . '" imagesizes="100vw"';
    }
    echo ' fetchpriority="high">' . "\n";
}
add_action('wp_head', 'hireai_preload_home_hero_image', 2);

/**
 * 获取指定语言的 ACF 链接
 */
function hireai_link_lang($name, $lang, $default_url = '#', $default_title = '', $post_id = false) {
    return site_link($name . (($lang === 'en') ? '_en' : '_zh'), $default_url, $default_title, $post_id);
}

/* -------------------------------------------------------------------------
 * 咨询通道（v3.13.0）
 *   - 全局配置来自「后台 → 咨询通道」ACF Options Page
 *   - 三通道任一为空 → 对应块隐藏；全空或总开关关闭 → 不输出「立即咨询」按钮
 *   - WhatsApp 链接只在 hireai_consult_whatsapp_url() 一处拼接
 * ---------------------------------------------------------------------- */
if (!function_exists('hireai_consult_config')) {
    function hireai_consult_config() {
        static $config = null;
        if ($config !== null) {
            return $config;
        }

        $lang = function_exists('hireai_current_lang') ? hireai_current_lang() : 'zh';
        $get = function ($name, $default = '') {
            if (!function_exists('get_field')) {
                return $default;
            }
            $value = get_field($name, 'option');
            return ($value === null || $value === false) ? $default : $value;
        };

        $enabled = $get('consult_enabled', 1);

        $qr = $get('consult_wechat_qr', '');
        if (is_array($qr)) {
            $qr = isset($qr['url']) ? $qr['url'] : '';
        }

        $wechat_link = $get('consult_wechat_link', '');
        if (is_array($wechat_link)) {
            $wechat_link = isset($wechat_link['url']) ? $wechat_link['url'] : '';
        }
        $wechat_link = is_string($wechat_link) ? trim($wechat_link) : '';
        if ($wechat_link !== '') {
            $wechat_link = hireai_localized_url($wechat_link, $lang);
        }

        $whatsapp = $get('consult_whatsapp', '');
        $whatsapp = is_string($whatsapp) ? preg_replace('/\D+/', '', $whatsapp) : '';

        $form_url = $get('consult_form_url', '/contact/');
        $form_url = is_string($form_url) ? trim($form_url) : '';
        if ($form_url === '') {
            $form_url = '/contact/';
        }
        if ($form_url !== '') {
            $form_url = hireai_localized_url($form_url, $lang);
        }

        $hide_form = (bool) $get('consult_hide_form', 0);

        $config = [
            'enabled'     => (bool) $enabled,
            'wechat_qr'   => is_string($qr) ? trim($qr) : '',
            'wechat_link' => $wechat_link,
            'whatsapp'    => $whatsapp,
            'form_url'    => $form_url,
            'hide_form'   => $hide_form,
        ];
        $config['has_wechat']   = ($config['wechat_link'] !== '' || $config['wechat_qr'] !== '');
        $config['has_whatsapp'] = ($config['whatsapp'] !== '');
        $config['has_form']     = ($config['form_url'] !== '' && !$config['hide_form']);
        $config['has_any']      = ($config['has_wechat'] || $config['has_whatsapp'] || $config['has_form']);

        return $config;
    }
}

if (!function_exists('hireai_consult_ready')) {
    function hireai_consult_ready() {
        $config = hireai_consult_config();
        return !empty($config['enabled']) && !empty($config['has_any']);
    }
}

if (!function_exists('hireai_consult_copy')) {
    function hireai_consult_copy($key, $default = '') {
        $lang = (function_exists('hireai_current_lang') && hireai_current_lang() === 'en') ? 'en' : 'zh';
        $name = 'consult_' . $key . '_' . $lang;
        if (function_exists('get_field')) {
            $value = get_field($name, 'option');
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }
        return $default;
    }
}

if (!function_exists('hireai_consult_whatsapp_url')) {
    function hireai_consult_whatsapp_url($text = '') {
        $config = hireai_consult_config();
        if (empty($config['whatsapp'])) {
            return '';
        }
        $url = 'https://wa.me/' . $config['whatsapp'];
        if ($text !== '') {
            $url .= '?text=' . rawurlencode($text);
        }
        return $url;
    }
}

if (!function_exists('hireai_consult_wa_text')) {
    function hireai_consult_wa_text($product = '', $price = '') {
        $is_en = function_exists('hireai_current_lang') && hireai_current_lang() === 'en';
        $template = hireai_consult_copy(
            'wa_text',
            $is_en ? "Hi, I'd like to know more about {product} ({price})" : '你好，我想了解 {product}（{price}）'
        );
        $product = trim((string) $product);
        $price = trim((string) $price);
        if ($product === '') {
            $product = $is_en ? 'your services' : '你们的服务';
        }
        $text = str_replace(['{product}', '{price}'], [$product, $price], $template);
        if ($price === '') {
            $text = str_replace(['（）', ' ()', '()'], '', $text);
        }
        return $text;
    }
}

if (!function_exists('hireai_consult_modal_markup')) {
    function hireai_consult_modal_markup() {
        if (!hireai_consult_ready()) {
            return;
        }
        $is_product = function_exists('is_product') && is_product();
        if (!$is_product && !is_page_template('page-site-rescue.php')) {
            return;
        }

        $config = hireai_consult_config();
        $is_en = function_exists('hireai_current_lang') && hireai_current_lang() === 'en';

        $title = hireai_consult_copy('modal_title', $is_en ? 'Pick whatever is easiest' : '选择你方便的方式');
        $close_label = hireai_consult_copy('close_label', $is_en ? 'Close' : '关闭');
        $wechat_heading = hireai_consult_copy('wechat_heading', $is_en ? 'WeChat' : '微信');
        $wechat_note = hireai_consult_copy('wechat_note', $is_en ? 'Scan to add, note: {product}' : '扫码添加，备注：{product}');
        $wechat_link_label = hireai_consult_copy('wechat_link_label', $is_en ? 'Open WeChat' : '打开微信咨询');
        $whatsapp_label = hireai_consult_copy('whatsapp_label', $is_en ? 'Chat on WhatsApp' : 'WhatsApp 咨询');
        $form_label = hireai_consult_copy('form_label', $is_en ? "Leave a request, we'll reach out" : '留个需求，我们联系你');
        $form_note = hireai_consult_copy('form_note', $is_en ? 'We reply on weekdays, 10:00–19:00' : '提交后工作日 10:00–19:00 回复');
        $wa_template = hireai_consult_copy('wa_text', $is_en ? "Hi, I'd like to know more about {product} ({price})" : '你好，我想了解 {product}（{price}）');
        $wa_text = hireai_consult_wa_text();
        $wa_base = hireai_consult_whatsapp_url();
        ?>
        <div class="consult-modal" id="hireai-consult-modal" data-consult-modal
             data-consult-lang="<?php echo esc_attr($is_en ? 'en' : 'zh'); ?>"
             data-wa-base="<?php echo esc_attr($wa_base); ?>"
             data-wa-text="<?php echo esc_attr($wa_template); ?>"
             data-form-base="<?php echo esc_attr($config['form_url']); ?>"
             data-wechat-note="<?php echo esc_attr($wechat_note); ?>"
             aria-hidden="true">
            <div class="consult-modal__backdrop" data-consult-close></div>
            <div class="consult-modal__dialog" role="dialog" aria-modal="true"
                 aria-labelledby="hireai-consult-title" tabindex="-1">
                <button type="button" class="consult-modal__close" data-consult-close aria-label="<?php echo esc_attr($close_label); ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </button>
                <h2 class="consult-modal__title" id="hireai-consult-title"><?php echo esc_html($title); ?></h2>
                <div class="consult-modal__channels">
                    <?php if ($config['has_wechat']) : ?>
                        <section class="consult-channel consult-channel--wechat">
                            <h3 class="consult-channel__title"><?php echo esc_html($wechat_heading); ?></h3>
                            <?php if ($config['wechat_link'] !== '') : ?>
                                <a class="btn btn-primary consult-channel__action" href="<?php echo esc_url($config['wechat_link']); ?>" target="_blank" rel="noopener">
                                    <?php echo esc_html($wechat_link_label); ?>
                                </a>
                            <?php else : ?>
                                <?php echo hireai_image_tag([
                                    'src'      => (string) $config['wechat_qr'],
                                    'alt'      => $is_en ? 'WeChat QR code' : '微信二维码',
                                    'class'    => 'consult-channel__qr',
                                    'sizes'    => '220px',
                                    'loading'  => 'lazy',
                                    'decoding' => 'async',
                                    'width'    => 220,
                                    'height'   => 220,
                                ]); ?>
                                <p class="consult-channel__note" data-consult-wechat-note-text><?php echo esc_html(str_replace('{product}', $is_en ? 'this product' : '该商品', $wechat_note)); ?></p>
                            <?php endif; ?>
                        </section>
                    <?php endif; ?>

                    <?php if ($config['has_whatsapp']) : ?>
                        <section class="consult-channel consult-channel--whatsapp">
                            <a class="btn btn-primary consult-channel__action" data-consult-wa
                               href="<?php echo esc_url(hireai_consult_whatsapp_url($wa_text)); ?>" target="_blank" rel="noopener">
                                <?php echo esc_html($whatsapp_label); ?>
                            </a>
                        </section>
                    <?php endif; ?>

                    <?php if ($config['has_form']) : ?>
                        <section class="consult-channel consult-channel--form">
                            <a class="btn btn-secondary consult-channel__action" data-consult-form
                               href="<?php echo esc_url($config['form_url']); ?>">
                                <?php echo esc_html($form_label); ?>
                            </a>
                            <p class="consult-channel__note"><?php echo esc_html($form_note); ?></p>
                        </section>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
}
add_action('wp_footer', 'hireai_consult_modal_markup', 5);

/**
 * v3.7.21 曾把页面字段从 lookbook_* 改名为 employees_*，v3.7.23 已回滚代码。
 * 读取时保留两个 schema 的显式映射，避免旧 meta 因字段改名而丢失。
 */
function hireai_employees_page_field($name, $default = '', $post_id = false) {
    $aliases = [
        'lookbook_hero_note'          => 'employees_hero_note',
        'lookbook_hero_kicker'        => 'employees_hero_kicker',
        'lookbook_hero_title'         => 'employees_hero_title',
        'lookbook_hero_subtitle'      => 'employees_hero_subtitle',
        'lookbook_hero_image'         => 'employees_hero_image',
        'lookbook_filter_kicker'      => 'employees_filter_kicker',
        'lookbook_filter_title'       => 'employees_filter_title',
        'lookbook_filter_all'         => 'employees_filter_all_label',
        'lookbook_process_kicker'     => 'employees_process_kicker',
        'lookbook_process_title'      => 'employees_process_title',
        'lookbook_process_note'       => 'employees_process_note',
        'lookbook_process_step1_title' => 'employees_process_01_title',
        'lookbook_process_step1_desc'  => 'employees_process_01_description',
        'lookbook_process_step2_title' => 'employees_process_02_title',
        'lookbook_process_step2_desc'  => 'employees_process_02_description',
        'lookbook_process_step3_title' => 'employees_process_03_title',
        'lookbook_process_step3_desc'  => 'employees_process_03_description',
        'lookbook_process_step4_title' => 'employees_process_04_title',
        'lookbook_process_step4_desc'  => 'employees_process_04_description',
        'lookbook_cta_heading'        => 'employees_cta_heading',
        'lookbook_cta_sub'            => 'employees_cta_subtitle',
        'lookbook_cta_btn'            => 'employees_cta_primary_label',
        'lookbook_cta_link'           => 'employees_cta_secondary_label',
        'lookbook_cta_contact_url'    => 'employees_cta_primary_url',
        'lookbook_cta_url'            => 'employees_cta_secondary_url',
        'lookbook_pagination_label'   => 'employees_pagination_label',
    ];
    $alt_name = $aliases[$name] ?? '';
    $suffix = hireai_lang_suffix();
    $mirror = $suffix === '_en' ? '_zh' : '_en';
    /* v3.12.0: 以「调用名」是否以 _url 结尾判断，而非解析到的 meta key。
     * 双语 meta 实际键是 xxx_url_zh / xxx_url_en，尾部是 _zh/_en；
     * 旧写法 substr($meta_name,-4)==='_url' 永远不命中，导致英文站点 CTA
     * 链接未走 hireai_localized_url()（英文页会跳到中文 /contact/）。 */
    $is_url_field = substr((string) $name, -4) === '_url';
    $names = array_filter([
        $alt_name ? $alt_name . $suffix : '',
        $name . $suffix,
        $alt_name ?: '',
        $name,
        $alt_name ? $alt_name . $mirror : '',
        $name . $mirror,
    ]);
    if ($post_id && function_exists('metadata_exists')) {
        foreach ($names as $meta_name) {
            if (!metadata_exists('post', (int) $post_id, $meta_name)) {
                continue;
            }
            $saved_value = get_post_meta((int) $post_id, $meta_name, true);
            if (is_string($saved_value) && $saved_value !== '') {
                return $is_url_field ? hireai_localized_url($saved_value) : $saved_value;
            }
        }
    }
    foreach ($names as $candidate) {
        $value = site_field($candidate, '__hireai_missing__', $post_id);
        if ($value !== '__hireai_missing__') {
            return $is_url_field && is_string($value)
                ? hireai_localized_url($value)
                : $value;
        }
    }
    return $is_url_field && is_string($default) ? hireai_localized_url($default) : $default;
}

function hireai_employees_page_image($name, $default = '', $post_id = false) {
    $aliases = [
        'lookbook_hero_image' => 'employees_hero_image',
        'lookbook_row_image'  => 'employees_row_image',
    ];
    $alt_name = $aliases[$name] ?? '';
    $suffix = hireai_lang_suffix();
    $mirror = $suffix === '_en' ? '_zh' : '_en';
    if ($post_id && function_exists('metadata_exists')) {
        foreach (array_filter([$alt_name . $suffix, $name . $suffix]) as $meta_name) {
            if (metadata_exists('post', (int) $post_id, $meta_name)) {
                return site_image_url_resolve(get_post_meta((int) $post_id, $meta_name, true), '');
            }
        }
    }
    $names = array_filter([
        $alt_name ? $alt_name . $suffix : '',
        $name . $suffix,
        $alt_name ?: '',
        $name,
        $alt_name ? $alt_name . $mirror : '',
        $name . $mirror,
    ]);
    foreach ($names as $candidate) {
        $value = site_image_url($candidate, '__hireai_missing__', $post_id);
        if ($value !== '__hireai_missing__') {
            return $value;
        }
    }
    return $default;
}

if (!function_exists('hireai_acf_has_repeater')) {
    function hireai_acf_has_repeater() {
        return function_exists('acf_get_field_type') && (bool) acf_get_field_type('repeater');
    }
}

function hireai_legacy_repeater_rows($repeater_name, $sub_names, $post_id) {
    if (!function_exists('get_post_meta') || !$post_id) {
        return [];
    }
    $count = (int) get_post_meta($post_id, $repeater_name, true);
    if ($count < 1) {
        return [];
    }
    $rows = [];
    for ($row_index = 0; $row_index < min($count, 12); $row_index++) {
        $row = [];
        foreach ($sub_names as $key => $sub_name) {
            $value = get_post_meta($post_id, "{$repeater_name}_{$row_index}_{$sub_name}", true);
            if ($key === 'image' && is_numeric($value) && (int) $value > 0) {
                $value = wp_get_attachment_image_url((int) $value, 'full');
            }
            $row[$key] = (string) $value;
        }
        if (implode('', $row) === '') {
            continue;
        }
        $rows[] = $row;
    }
    return $rows;
}

if (!function_exists('hireai_acf_repeater_rows')) {
    function hireai_acf_repeater_rows($post_id, $is_en) {
        if (!function_exists('have_rows') || !function_exists('get_sub_field')) {
            return [];
        }

        $read_repeater = static function ($repeater_name) use ($post_id) {
            if (!have_rows($repeater_name, $post_id)) {
                return [];
            }

            $rows = [];
            while (have_rows($repeater_name)) {
                the_row();
                $image = get_sub_field('emp_row_image');
                $rows[] = [
                    'kicker' => (string) get_sub_field('emp_row_kicker'),
                    'title'  => (string) get_sub_field('emp_row_title'),
                    'desc'   => (string) get_sub_field('emp_row_desc'),
                    'button' => (string) get_sub_field('emp_row_button'),
                    'image'  => site_image_url_resolve($image, ''),
                    'url'    => (string) get_sub_field('emp_row_url'),
                    'image_alt' => '',
                ];
            }
            return $rows;
        };

        $zh_rows = $read_repeater('lookbook_employees');
        $en_rows = $read_repeater('lookbook_employees_en');
        $rows = $is_en ? ($en_rows ?: $zh_rows) : ($zh_rows ?: $en_rows);

        foreach ($rows as $index => $row) {
            $rows[$index]['button'] = trim($row['button']) !== ''
                ? $row['button']
                : ($is_en ? 'Learn More' : '了解详情');
            $rows[$index]['url'] = trim($row['url']) !== ''
                ? hireai_localized_url($row['url'])
                : (function_exists('hireai_resolve_employee_url')
                    ? hireai_resolve_employee_url($index, home_url('/ai-employees/'))
                    : hireai_localized_url(home_url('/ai-employees/')));
        }

        return $rows;
    }
}

function hireai_ai_employee_rows($post_id, $is_en) {
    $suffix = $is_en ? '_en' : '_zh';
    $mirror = $is_en ? '_zh' : '_en';
    $parts = ['kicker', 'title', 'desc', 'button', 'image', 'url', 'image_alt'];
    $rows = [];

    if (hireai_acf_has_repeater()) {
        $repeater_rows = hireai_acf_repeater_rows($post_id, $is_en);
        if ($repeater_rows) {
            return $repeater_rows;
        }
    }

    for ($number = 1; $number <= 12; $number++) {
        $number_name = sprintf('%02d', $number);
        $values = [];
        $field_bases = [
            'kicker' => [
                "employees_row_{$number_name}_kicker",
                "lookbook_employee_{$number_name}_kicker",
            ],
            'title' => [
                "employees_row_{$number_name}_title",
                "lookbook_employee_{$number_name}_title",
            ],
            'desc' => [
                "employees_row_{$number_name}_description",
                "lookbook_employee_{$number_name}_description",
                "lookbook_employee_{$number_name}_desc",
            ],
            'button' => [
                "employees_row_{$number_name}_cta_label",
                "lookbook_employee_{$number_name}_cta_label",
                "lookbook_employee_{$number_name}_button",
            ],
            'image' => [
                "employees_row_{$number_name}_image",
                "lookbook_employee_{$number_name}_image",
            ],
            'url' => [
                "employees_row_{$number_name}_url",
                "lookbook_employee_{$number_name}_url",
            ],
            'image_alt' => [
                "employees_row_{$number_name}_image_alt",
                "lookbook_employee_{$number_name}_image_alt",
            ],
        ];
        foreach ($parts as $part) {
            $values[$part] = '';
            $field_names = [];
            foreach ($field_bases[$part] as $field_base) {
                $field_names[] = $field_base . $suffix;
                $field_names[] = $field_base;
                $field_names[] = $field_base . $mirror;
            }
            foreach (array_unique($field_names) as $field_name) {
                if ($part === 'image') {
                    $value = site_image_url($field_name, '', $post_id);
                } else {
                    $value = site_field($field_name, '', $post_id);
                }
                if ($value !== '' && $value !== null && $value !== false) {
                    $values[$part] = (string) $value;
                    break;
                }
            }
        }
        if (implode('', $values) !== '') {
            $values['button'] = $values['button'] !== ''
                ? $values['button']
                : ($is_en ? 'Learn More' : '了解详情');
            $values['url'] = $values['url'] !== ''
                ? hireai_localized_url($values['url'])
                : (function_exists('hireai_resolve_employee_url')
                    ? hireai_resolve_employee_url(count($rows), home_url('/ai-employees/'))
                    : hireai_localized_url(home_url('/ai-employees/')));
            $rows[] = $values;
        }
    }

    if ($rows) {
        return $rows;
    }

    $legacy_zh = hireai_legacy_repeater_rows('lookbook_employees', [
        'kicker' => 'emp_row_kicker',
        'title' => 'emp_row_title',
        'desc' => 'emp_row_desc',
        'button' => 'emp_row_button',
        'image' => 'emp_row_image',
        'url' => 'emp_row_url',
    ], $post_id);
    $legacy_en = hireai_legacy_repeater_rows('lookbook_employees_en', [
        'kicker' => 'emp_row_kicker',
        'title' => 'emp_row_title',
        'desc' => 'emp_row_desc',
        'button' => 'emp_row_button',
        'image' => 'emp_row_image',
        'url' => 'emp_row_url',
    ], $post_id);
    $legacy = $is_en ? ($legacy_en ?: $legacy_zh) : ($legacy_zh ?: $legacy_en);

    foreach ($legacy as $index => $row) {
        if ($is_en && empty($row['image']) && isset($legacy_zh[$index]['image'])) {
            $row['image'] = $legacy_zh[$index]['image'];
        }
        $row['image_alt'] = $row['image_alt'] ?? '';
        $row['button'] = $row['button'] !== ''
            ? $row['button']
            : ($is_en ? 'Learn More' : '了解详情');
        $row['url'] = $row['url'] !== ''
            ? hireai_localized_url($row['url'])
            : (function_exists('hireai_resolve_employee_url')
                ? hireai_resolve_employee_url(count($rows), home_url('/ai-employees/'))
                : hireai_localized_url(home_url('/ai-employees/')));
        $rows[] = $row;
    }

    return $rows;
}

/**
 * 渲染一个双语文本块（.zh/.en，CSS/JS 负责切换显示）
 */
function hireai_bilingual($zh, $en, $tag = 'span') {
    $open = '<' . $tag . ' class="zh">';
    $mid  = '</' . $tag . '><' . $tag . ' class="en" style="display:none">';
    $close= '</' . $tag . '>';
    return $open . esc_html((string) $zh) . $mid . esc_html((string) $en) . $close;
}

/**
 * 本地 SVG 图标（避免任何外部字体/图标 CDN 依赖）
 */
/**
 * 本地默认图 URL：存在时返回 assets/img/defaults/ 下的素材，不存在返回空串。
 */
function hireai_default_image($name = '') {
    if ($name === '') {
        return '';
    }
    $base = get_stylesheet_directory() . '/assets/img/';
    $uri  = get_stylesheet_directory_uri() . '/assets/img/';
    // 含斜杠时视为 assets/img/ 下的相对路径，直接查找（不做 sanitize 以保留目录分隔符）
    if (strpos($name, '/') !== false) {
        $path = $base . $name;
        if (file_exists($path)) {
            return $uri . $name;
        }
    }
    // 裸文件名：sanitize 后依次查 lookbook/、defaults/ 子目录
    $name = sanitize_file_name($name);
    if ($name === '') {
        return '';
    }
    $dirs = ['lookbook', 'defaults'];
    foreach ($dirs as $dir) {
        $path = $base . $dir . '/' . $name;
        if (file_exists($path)) {
            return $uri . $dir . '/' . $name;
        }
    }
    return '';
}

function hireai_svg($name = 'arrow', $size = 16, $class = 'hireai-icon') {
    $icons = [
        'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'  => '<path d="M6 6l12 12M18 6L6 18"/>',
        'account' => '<circle cx="12" cy="8" r="3.5"/><path d="M5.5 19.5a6.5 6.5 0 0113 0"/>',
        'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'east'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'west'   => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 7l9 6 9-6"/>',
        'chevron-left'  => '<path d="M15 6l-6 6 6 6"/>',
        'chevron-right' => '<path d="M9 6l6 6-6 6"/>',
        'shield' => '<path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
        'bolt'   => '<path d="M13 2L4 14h6l-1 8 9-12h-6l1-8z"/>',
        'image'  => '<rect x="3" y="4" width="18" height="16" rx="1"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 15l-5-5-9 9"/>',
        'public' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/>',
        'diamond'=> '<path d="M6 3h12l3 6-9 12L3 9z"/><path d="M6 3l3 6M18 3l-3 6M3 9h18"/>',
        'token'  => '<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>',
        'sparkle'=> '<path d="M12 3l1.5 4.5L18 9l-4.5 1.5L12 15l-1.5-4.5L6 9l4.5-1.5z"/><path d="M19 14l.7 2.3L22 17l-2.3.7L19 20l-.7-2.3L16 17l2.3-.7z"/>',
        'arrow-forward' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'content-copy' => '<rect x="8" y="8" width="12" height="12" rx="1"/><path d="M16 8V5a1 1 0 00-1-1H5a1 1 0 00-1 1v10a1 1 0 001 1h3"/>',
        'shield-star' => '<path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/><path d="M12 8l1.2 2.4L15.5 11l-2.3.6L12 14l-1.2-2.4L8.5 11l2.3-.6z"/>',
        'star'   => '<path d="M12 2l2.5 6.5L21 9l-5 4.5L17.5 21 12 17.5 6.5 21 8 13.5 3 9l6.5-.5z"/>',
        'gem'    => '<path d="M6 3h12l3 6-9 12L3 9z"/>',
    ];

    $paths = isset($icons[$name]) ? $icons[$name] : $icons['arrow'];
    return '<svg class="' . esc_attr($class) . '" width="' . esc_attr($size) . '" height="' . esc_attr($size) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
}

/* -------------------------------------------------------------------------
 * 免费自助体检（v3.13.0）
 *   - 落地页 page-site-rescue.php 与短码 [hireai_checkup] 共用同一份渲染
 *   - 纯前端计分，无接口、无第三方依赖；同一页面可安全实例化多次
 *   - 每个实例拥有唯一容器 id，JS 以容器为作用域初始化
 * ---------------------------------------------------------------------- */
if (!function_exists('hireai_checkup_field')) {
    /**
     * 读取体检字段：当前页 ACF 值 → 落地页同语言 ACF 值 → 字段注册默认值 → 调用方兜底。
     */
    function hireai_checkup_field($name, $default = '', $post_id = 0) {
        static $source_pages = [];

        $suffix = function_exists('hireai_lang_suffix') ? hireai_lang_suffix() : '_zh';
        $value  = function_exists('hireai_field') ? hireai_field($name, '', $post_id) : '';

        // 商品页/普通页面没有体检字段值 → 回退到落地页（同语言）已保存的文案，
        // 后台只需在 /site-rescue/ 改一次，所有嵌入位置同步。
        if ($value === '' || $value === null || $value === false) {
            $language = function_exists('hireai_current_lang') ? hireai_current_lang() : 'zh';
            if (!array_key_exists($language, $source_pages)) {
                $source_pages[$language] = (function_exists('hireai_polylang_page_for_language') && function_exists('hireai_field'))
                    ? (int) hireai_polylang_page_for_language('site-rescue', 'page-site-rescue.php', $language)
                    : 0;
            }
            $source_id = $source_pages[$language];
            if ($source_id > 0 && $source_id !== (int) $post_id) {
                $value = hireai_field($name, '', $source_id);
            }
        }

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
    }
}

if (!function_exists('hireai_checkup_enqueue_assets')) {
    /**
     * 确保体检样式/脚本已入队（幂等）。
     * wp_enqueue_scripts 里的上下文判断覆盖落地页/商品页/正文含短码的页面；
     * 这里兜底 Elementor、区块、文章列表等渲染时 post_content 不含短码的场景。
     */
    function hireai_checkup_enqueue_assets() {
        $dir = get_stylesheet_directory();
        $uri = get_stylesheet_directory_uri();
        $ver = function ($file) use ($dir) {
            $path = $dir . $file;
            $mtime = file_exists($path) ? filemtime($path) : (defined('HIREAI_VERSION') ? HIREAI_VERSION : '3.13.0');
            return (defined('HIREAI_VERSION') ? HIREAI_VERSION : '3.13.0') . '-' . $mtime;
        };

        wp_enqueue_style(
            'hireaipeople-site-rescue',
            $uri . '/assets/css/site-rescue.css',
            ['hireaipeople-style'],
            $ver('/assets/css/site-rescue.css')
        );
        wp_enqueue_script(
            'hireaipeople-site-rescue',
            $uri . '/assets/js/site-rescue.js',
            [],
            $ver('/assets/js/site-rescue.js'),
            true
        );
    }
}

if (!function_exists('hireai_checkup_default_cta_url')) {
    /**
     * 体检结果 CTA 默认地址：
     *   落地页 → 页内 #sr-pricing（平滑滚动）
     *   商品页 → 联系页（不把正在看商品的用户送回落地页价格区）
     *   其他   → /site-rescue/#sr-pricing
     */
    function hireai_checkup_default_cta_url($context = '') {
        if ($context === 'landing') {
            return '#sr-pricing';
        }

        if (function_exists('is_product') && is_product()) {
            $language = function_exists('hireai_current_lang') ? hireai_current_lang() : 'zh';
            $contact_page_id = function_exists('hireai_polylang_page_for_language')
                ? (int) hireai_polylang_page_for_language('contact', 'page-contact.php', $language)
                : 0;
            if ($contact_page_id <= 0 && function_exists('hireai_contact_page_id')) {
                $contact_page_id = (int) hireai_contact_page_id();
            }

            $url = $contact_page_id > 0 ? get_permalink($contact_page_id) : '';
            if (!is_string($url) || $url === '') {
                $url = home_url($language === 'en' ? '/en/contact/' : '/contact/');
            }
            return $url;
        }

        $url = '/site-rescue/#sr-pricing';
        return function_exists('hireai_localized_url') ? hireai_localized_url($url) : home_url($url);
    }
}

if (!function_exists('hireai_checkup_render')) {
    /**
     * 渲染免费体检区块（落地页与短码共用）。
     *
     * @param array $args {
     *     @type string $title      覆盖默认标题
     *     @type string $cta_url    覆盖 CTA 地址（默认按上下文决定）
     *     @type string $cta_label  覆盖 CTA 文案
     *     @type bool   $compact    1 = 隐藏引导长说明，只保留分数 + 3 条建议
     *     @type string $context    'landing' = 落地页（CTA 使用页内锚点）
     *     @type int    $post_id    读取 ACF 的页面 ID（默认当前文章）
     *     @type string $section_id 覆盖 section id（默认首个实例 sr-check）
     * }
     * @return string
     */
    function hireai_checkup_render(array $args = []) {
        static $instance = 0;
        $instance++;

        if (function_exists('hireai_checkup_enqueue_assets')) {
            hireai_checkup_enqueue_assets();
        }

        $suffix  = function_exists('hireai_lang_suffix') ? hireai_lang_suffix() : '_zh';
        $is_en   = ($suffix === '_en');
        $post_id = isset($args['post_id']) ? (int) $args['post_id'] : (function_exists('get_the_ID') ? (int) get_the_ID() : 0);
        $context = isset($args['context']) ? (string) $args['context'] : '';

        $compact = false;
        if (isset($args['compact'])) {
            $compact = filter_var($args['compact'], FILTER_VALIDATE_BOOLEAN);
        }

        $kicker = hireai_checkup_field('sr_check_kicker', $is_en ? 'Free self-check' : '免费自助体检', $post_id);
        $title  = (isset($args['title']) && $args['title'] !== '')
            ? (string) $args['title']
            : hireai_checkup_field('sr_check_title', $is_en ? '10 questions to see how editable your site is' : '10 个问题，看看你的网站有多好改', $post_id);
        $intro  = hireai_checkup_field('sr_check_intro', $is_en ? "Tick what's true today. Scored 0–10 in your browser only — nothing is uploaded." : '勾选符合现状的项，满分 10 分。结果只在浏览器本地计算，不会上传。', $post_id);
        $submit = hireai_checkup_field('sr_check_submit', $is_en ? 'Show my score' : '查看体检结果', $post_id);
        $reset  = hireai_checkup_field('sr_check_reset', $is_en ? 'Start over' : '重新填写', $post_id);
        $score_label  = hireai_checkup_field('sr_check_score_label', $is_en ? 'Your site score' : '你的网站得分', $post_id);
        $advice_title = hireai_checkup_field('sr_check_advice_title', $is_en ? 'Three targeted actions' : '3 条针对性建议', $post_id);
        $cta_label    = (isset($args['cta_label']) && $args['cta_label'] !== '')
            ? (string) $args['cta_label']
            : hireai_checkup_field('sr_check_cta', $is_en ? 'See rescue plans' : '了解改造方案', $post_id);

        $band_critical = hireai_checkup_field('sr_band_critical', $is_en ? 'Critical' : '危险', $post_id);
        $band_fragile  = hireai_checkup_field('sr_band_fragile', $is_en ? 'Fragile' : '亚健康', $post_id);
        $band_solid    = hireai_checkup_field('sr_band_solid', $is_en ? 'Solid' : '良好', $post_id);
        $band_healthy  = hireai_checkup_field('sr_band_healthy', $is_en ? 'Healthy' : '健康', $post_id);

        $advice_content      = hireai_checkup_field('sr_advice_content', '', $post_id);
        $advice_update       = hireai_checkup_field('sr_advice_update', '', $post_id);
        $advice_i18n         = hireai_checkup_field('sr_advice_i18n', '', $post_id);
        $advice_content_good = hireai_checkup_field('sr_advice_content_good', '', $post_id);
        $advice_update_good  = hireai_checkup_field('sr_advice_update_good', '', $post_id);
        $advice_i18n_good    = hireai_checkup_field('sr_advice_i18n_good', '', $post_id);

        $questions   = [];
        $fix_advice  = [];
        for ($i = 1; $i <= 10; $i++) {
            $questions[]        = hireai_checkup_field('sr_check_' . $i, '', $post_id);
            $fix_advice[$i - 1] = hireai_checkup_field('sr_fix_' . $i, '', $post_id);
        }

        /* 体检题分组：内容组 / 更新组 / 双语与 SEO 组（0-based 下标） */
        $question_groups = [
            ['key' => 'content', 'items' => [0, 1, 2, 3]],
            ['key' => 'update',  'items' => [4, 5, 8]],
            ['key' => 'i18n',    'items' => [6, 7, 9]],
        ];
        $group_of_question = [];
        foreach ($question_groups as $group) {
            foreach ($group['items'] as $q_index) {
                $group_of_question[$q_index] = $group['key'];
            }
        }

        $cta_url = isset($args['cta_url']) ? trim((string) $args['cta_url']) : '';
        if ($cta_url === '') {
            $cta_url = hireai_checkup_default_cta_url($context);
        } elseif (strpos($cta_url, '#') !== 0 && function_exists('hireai_localized_url')) {
            $cta_url = hireai_localized_url($cta_url);
        }

        $container_id = function_exists('wp_unique_id') ? wp_unique_id('hireai-checkup-') : 'hireai-checkup-' . $instance;
        $section_id   = (isset($args['section_id']) && $args['section_id'] !== '')
            ? (string) $args['section_id']
            : ($instance === 1 ? 'sr-check' : 'sr-check-' . $instance);

        ob_start();
        ?>
<section class="sr-section sr-check hireai-checkup<?php echo $compact ? ' hireai-checkup--compact' : ''; ?>" id="<?php echo esc_attr($section_id); ?>" data-hireai-checkup>
	<div class="sr-container">
		<div class="hireai-checkup__body" id="<?php echo esc_attr($container_id); ?>">
			<header class="sr-section__head">
				<?php if (!$compact) : ?>
					<p class="sr-kicker"><?php echo esc_html($kicker); ?></p>
				<?php endif; ?>
				<h2 class="sr-section__title"><?php echo esc_html($title); ?></h2>
				<?php if (!$compact) : ?>
					<p class="sr-check__intro"><?php echo esc_html($intro); ?></p>
				<?php endif; ?>
			</header>

			<div class="sr-check__layout is-awaiting">
				<form class="sr-check__form" data-sr-check-form novalidate>
					<ul class="sr-check__list">
						<?php foreach ($questions as $q_index => $question) : ?>
							<li class="sr-check__item">
								<label class="sr-check__label">
									<input type="checkbox"
									       class="sr-check__box"
									       data-sr-check-item
									       data-group="<?php echo esc_attr($group_of_question[$q_index] ?? 'content'); ?>"
									       data-advice="<?php echo esc_attr($fix_advice[$q_index] ?? ''); ?>"
									       value="1">
									<span class="sr-check__mark" aria-hidden="true"></span>
									<span class="sr-check__text"><?php echo esc_html($question); ?></span>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
					<div class="sr-check__actions">
						<button type="submit" class="btn btn-primary btn-lg"><?php echo esc_html($submit); ?></button>
						<button type="reset" class="btn btn-secondary btn-lg" data-sr-check-reset><?php echo esc_html($reset); ?></button>
					</div>
				</form>

				<div class="sr-check__result" data-sr-check-result hidden
					data-band-critical="<?php echo esc_attr($band_critical); ?>"
					data-band-fragile="<?php echo esc_attr($band_fragile); ?>"
					data-band-solid="<?php echo esc_attr($band_solid); ?>"
					data-band-healthy="<?php echo esc_attr($band_healthy); ?>"
					data-advice-content="<?php echo esc_attr($advice_content); ?>"
					data-advice-update="<?php echo esc_attr($advice_update); ?>"
					data-advice-i18n="<?php echo esc_attr($advice_i18n); ?>"
					data-advice-content-good="<?php echo esc_attr($advice_content_good); ?>"
					data-advice-update-good="<?php echo esc_attr($advice_update_good); ?>"
					data-advice-i18n-good="<?php echo esc_attr($advice_i18n_good); ?>"
					data-advice-title="<?php echo esc_attr($advice_title); ?>"
					data-score-label="<?php echo esc_attr($score_label); ?>"
					data-cta-label="<?php echo esc_attr($cta_label); ?>"
					data-cta-suffix="<?php echo esc_attr($is_en ? 'rescuing a site first.' : '先把网站救回来。'); ?>">
					<div class="sr-score">
						<div class="sr-score__ring" data-sr-score-ring style="--sr-score:0deg">
							<span class="sr-score__value" data-sr-score>0</span>
							<span class="sr-score__total">/10</span>
						</div>
						<p class="sr-score__label"><?php echo esc_html($score_label); ?></p>
						<p class="sr-score__band" data-sr-band></p>
					</div>
					<div class="sr-check__advice">
						<h3 class="sr-check__advice-title" data-sr-advice-title><?php echo esc_html($advice_title); ?></h3>
						<ol class="sr-check__advice-list" data-sr-advice-list></ol>
					</div>
					<a class="btn btn-primary btn-lg sr-check__cta" href="<?php echo esc_url($cta_url); ?>"<?php echo (strpos($cta_url, '#') === 0 ? ' data-sr-scroll' : ''); ?> data-sr-check-cta><?php echo esc_html($cta_label); ?></a>
				</div>
			</div>
		</div>
	</div>
</section>
		<?php
        return trim(ob_get_clean());
    }
}

if (!function_exists('hireai_checkup_shortcode')) {
    /**
     * [hireai_checkup] 短码：商品描述 / 普通页面均可嵌入。
     */
    function hireai_checkup_shortcode($atts = [], $content = null, $tag = '') {
        $atts = shortcode_atts([
            'title'     => '',
            'cta_url'   => '',
            'cta_label' => '',
            'compact'   => '',
        ], $atts, 'hireai_checkup');

        return hireai_checkup_render([
            'title'     => $atts['title'],
            'cta_url'   => $atts['cta_url'],
            'cta_label' => $atts['cta_label'],
            'compact'   => $atts['compact'],
            'post_id'   => function_exists('get_the_ID') ? (int) get_the_ID() : 0,
        ]);
    }
}
add_shortcode('hireai_checkup', 'hireai_checkup_shortcode');

/**
 * 联系页模板对应页面 ID（表单处理器读取页面字段用）
 */
function hireai_contact_page_id() {
    static $id = null;
    if ($id === null) {
        $pages = get_posts([
            'post_type'      => 'page',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_key'       => '_wp_page_template',
            'meta_value'     => 'page-contact.php',
            'fields'         => 'ids',
        ]);
        $id = !empty($pages) ? intval($pages[0]) : 0;
    }
    return $id;
}

function hireai_contact_invite_has_legacy_copy($value) {
    if (!is_string($value) || trim($value) === '') {
        return false;
    }
    if (preg_match('/VIP\s*0{2,}\d+/i', $value)) {
        return true;
    }
    if (preg_match('/[\x{00A5}\x{FFE5}]\s*500/u', $value)) {
        return true;
    }
    if (preg_match('/500\s*(?:元|块)?\s*(?:定制额度|定制奖励|bespoke credit|credit)/iu', $value)) {
        return true;
    }
    return false;
}

function hireai_contact_invite_field($field_name, $language, $default, $contact_page_id = 0) {
    $value = hireai_field_lang($field_name, $language, '', (int) $contact_page_id);
    if (is_string($value) && trim($value) !== '') {
        $value = trim($value);
        return hireai_contact_invite_has_legacy_copy($value) ? $default : $value;
    }

    $source_page_id = function_exists('hireai_polylang_page_for_language')
        ? hireai_polylang_page_for_language('ai-solutions', 'page-ai-solutions.php', $language)
        : 0;
    if ($source_page_id > 0) {
        $legacy_value = hireai_field_lang($field_name, $language, '', $source_page_id);
        if (is_string($legacy_value) && trim($legacy_value) !== '') {
            $legacy_value = trim($legacy_value);
            return hireai_contact_invite_has_legacy_copy($legacy_value) ? $default : $legacy_value;
        }
    }
    return $default;
}

function hireai_contact_invite_steps($language, $contact_page_id = 0) {
    $fallback = [
        [
            'step_no' => '01',
            'step_zh' => '分享您的专属邀请链接',
            'step_en' => 'Share your exclusive invite link',
        ],
        [
            'step_no' => '02',
            'step_zh' => '好友通过链接注册并完成首单（立减 5%）',
            'step_en' => 'Your friend signs up via the link and completes their first order (5% off)',
        ],
        [
            'step_no' => '03',
            'step_zh' => '交付完成 + 7 个工作日后，您获得 5% 站内奖励金',
            'step_en' => '7 business days after delivery is completed, you receive 5% in-site reward credit',
        ],
    ];

    foreach ([(int) $contact_page_id, function_exists('hireai_polylang_page_for_language') ? hireai_polylang_page_for_language('ai-solutions', 'page-ai-solutions.php', $language) : 0] as $source_page_id) {
        if ($source_page_id <= 0 || !function_exists('get_field')) {
            continue;
        }
        $rows = get_field('solutions_invite_steps', $source_page_id);
        if (is_array($rows) && !empty($rows)) {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    return $fallback;
                }
                if (hireai_contact_invite_has_legacy_copy((string) ($row['step_zh'] ?? ''))
                    || hireai_contact_invite_has_legacy_copy((string) ($row['step_en'] ?? ''))) {
                    return $fallback;
                }
            }
            return $rows;
        }
    }
    return $fallback;
}

/* -------------------------------------------------------------------------
 * 0.5. v3.0.7 数据集成修复：智能 slug 探测（WP_DEBUG + 中文 slug 友好）
 * ---------------------------------------------------------------------- */

/**
 * 智能探测 category ID — 多 slug + 中文名 fallback
 * 用于：cases / insights / ai-employee 这类可能只有中文 slug 的分类
 *
 * @param array $candidates 候选 slug 或 category 名（如 ['cases', 'case', '案例']）
 * @return int category term_id；找不到返回 0
 */
function hireai_find_category_id($candidates) {
    $candidates = is_array($candidates) ? $candidates : [$candidates];
    foreach ($candidates as $key) {
        $key = trim((string) $key);
        if ($key === '') continue;
        // 先按 slug 找
        $term = get_category_by_slug($key);
        if ($term && !is_wp_error($term)) {
            return (int) $term->term_id;
        }
        // slug 找不到 → 按中文名 / 显示名找（get_cat_ID 支持 name）
        $cid = get_cat_ID($key);
        if ($cid) return (int) $cid;
    }
    return 0;
}

/**
 * v3.0.8 (Bug D) — 列出全部 category（slug + name + count），仅 WP_DEBUG + admin 时用
 *
 * @return array 形如 [['slug'=>'cases','name'=>'案例','count'=>12], ...]
 */
function hireai_list_all_categories() {
    if (!function_exists('get_categories')) return [];
    $cats = get_categories(['hide_empty' => false, 'taxonomy' => 'category']);
    $out = [];
    foreach ($cats as $c) {
        $out[] = [
            'slug'  => $c->slug,
            'name'  => $c->name,
            'count' => (int) $c->count,
        ];
    }
    return $out;
}

/**
 * v3.0.8 (Bug D) — 探测不到 cases_cat_id 时 fallback 到「除 insights 外的所有 category」
 *
 * @param int $exclude_cat_id 排除的 category（如 insights_cat_id）
 * @return int category term_id；找不到返回 0
 */
function hireai_fallback_post_category_id($exclude_cat_id = 0) {
    if (!function_exists('get_categories')) return 0;
    $cats = get_categories([
        'hide_empty' => true,
        'taxonomy'   => 'category',
        'exclude'    => $exclude_cat_id ? [(int) $exclude_cat_id] : [],
    ]);
    foreach ($cats as $c) {
        if ((int) $c->term_id !== (int) $exclude_cat_id && (int) $c->count > 0) {
            return (int) $c->term_id;
        }
    }
    return 0;
}

/**
 * v3.5.7-p16: 扩展 product_cat 中文候选词 — 覆盖 page-ai-solutions.php 默认 $cards 的 kicker_zh 全部 9 个
 *   - 公关危机 / 整合营销 / 电商视觉 / 创意设计 / 酒店服务 / 数据洞察 / 金融风控 / 空间美学 / 企业服务
 *   - 同时补 slug / 拼音 / 通用 slug 的英文候选,提高探测命中率
 *
 * @return array<string> 候选 slug/name 列表(供 hireai_find_product_category_id 探测)
 */
function hireai_product_category_candidates() {
    return [
        // 通用 slug/name
        'solution', 'solutions', 'product', 'products', 'ai-solution', 'ai-solutions',
        'shop', 'store', '商城',
        '解决方案', '商品', 'AI解决方案', '产品', '服务', '解决方案商城',
        // kicker_zh 全部 9 个(中文 → slug → 拼音/英文)
        '公关危机', '危机公关', 'crisis-counsel', 'crisis', 'pr-crisis',
        '整合营销', 'integrated-marketing', 'marketing',
        '电商视觉', 'e-commerce', 'ecommerce', 'retail',
        '创意设计', 'creative-design', 'creative', 'design',
        '酒店服务', 'hospitality', 'hotel',
        '数据洞察', 'data-insight', 'data', 'insight',
        '金融风控', 'finance', 'risk-control', 'fintech',
        '空间美学', 'spatial', 'aesthetics', 'space',
        '企业服务', 'enterprise', 'enterprise-service',
        // 兜底关键词
        '公关', '营销', '电商', '设计', '酒店', '数据', '金融', '空间', '企业',
        '创意', '服务', '零售', '医疗', '娱乐', '教育',
    ];
}

/**
 * v3.0.8 (Bug E) — 智能探测 WC product_cat term_id
 *
 * v3.5.7-p16: 接受 "default" 关键字时,自动加载 hireai_product_category_candidates() 全集
 *            (覆盖 page-ai-solutions.php 默认 $cards kicker_zh 全部 9 个)
 *
 * @param array|string $candidates 候选 slug / term name,或 'default'
 * @return int product_cat term_id;找不到返回 0
 */
function hireai_find_product_category_id($candidates) {
    if (!taxonomy_exists('product_cat')) return 0;
    if ($candidates === 'default' || (is_array($candidates) && count($candidates) === 1 && $candidates[0] === 'default')) {
        $candidates = hireai_product_category_candidates();
    }
    $candidates = is_array($candidates) ? $candidates : [$candidates];
    foreach ($candidates as $key) {
        $key = trim((string) $key);
        if ($key === '') continue;
        // 1. 按 slug 找
        $term = get_term_by('slug', $key, 'product_cat');
        if ($term && !is_wp_error($term)) return (int) $term->term_id;
        // 2. 按 name 找
        $term = get_term_by('name', $key, 'product_cat');
        if ($term && !is_wp_error($term)) return (int) $term->term_id;
    }
    return 0;
}

/**
 * v3.5.7-p16: tax_query 去重 — 同一 taxonomy 多次 push 时只保留最后一次
 *   - 修 v3.5.7-p15 bug: page-ai-solutions.php 的 product_cat 在某些路径下被 push 两次
 *   - 返回干净的 tax_query 数组(已按 taxonomy 去重 + 自动补 relation='AND')
 *
 * @param array $tax_query tax_query 项列表(每项: ['taxonomy','field','terms','operator'])
 * @return array 清洗后的 tax_query
 */
function hireai_dedupe_tax_query($tax_query) {
    if (!is_array($tax_query) || empty($tax_query)) return [];
    $by_tax    = [];
    $non_assoc = [];
    foreach ($tax_query as $key => $item) {
        if (!is_array($item)) {
            $non_assoc[$key] = $item;
            continue;
        }
        $tax = isset($item['taxonomy']) ? (string) $item['taxonomy'] : '';
        if ($tax === '') continue;
        $by_tax[$tax] = $item;
    }
    $out = array_values($by_tax);
    if (count($out) > 1 && !isset($non_assoc['relation'])) {
        $out['relation'] = 'AND';
    } elseif (isset($non_assoc['relation'])) {
        $out['relation'] = $non_assoc['relation'];
    }
    return $out;
}

/**
 * v3.0.8 (Bug E) — 列出所有 product_cat（slug + name + count），仅 WP_DEBUG + admin 时用
 *
 * @return array
 */
function hireai_list_all_product_categories() {
    if (!taxonomy_exists('product_cat')) return [];
    $terms = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
    if (is_wp_error($terms)) return [];
    $out = [];
    foreach ($terms as $t) {
        $out[] = [
            'slug'  => $t->slug,
            'name'  => $t->name,
            'count' => (int) $t->count,
        ];
    }
    return $out;
}

function hireai_solution_language($language = '') {
    $language = strtolower((string) $language);
    if (in_array($language, ['zh', 'en'], true)) {
        return $language;
    }
    if (function_exists('pll_current_language')) {
        $polylang_language = strtolower((string) pll_current_language('slug'));
        if (in_array($polylang_language, ['zh', 'en'], true)) {
            return $polylang_language;
        }
    }
    return hireai_current_lang();
}

/**
 * 场景分类的语言化显示名。
 *
 * 「定制」已升级为「定制/月度/年度」，但历史 ACF / term 数据可能仍保存旧名。
 * 仅覆盖 custom 这一项，其它场景继续使用各自的数据源。
 */
function hireai_solution_scene_display_label($slug, $language = '') {
    if (sanitize_key((string) $slug) !== 'custom') {
        return '';
    }

    return hireai_solution_language($language) === 'en'
        ? 'Custom / Monthly / Annual'
        : '定制/月度/年度';
}

/**
 * product_cat badge 的语言化名称。
 *
 * 商品卡读取的是 term name；英文站若没有 product_cat 翻译 term，会直接显示中文。
 * custom 使用明确的双语映射，其它分类优先使用 Polylang 已有的英文翻译 term。
 */
function hireai_product_category_display_name($term, $language = '') {
    if (is_numeric($term)) {
        $term = get_term((int) $term, 'product_cat');
    }
    if (!$term instanceof WP_Term || $term->taxonomy !== 'product_cat') {
        return '';
    }

    $language = hireai_solution_language($language);
    $custom_label = hireai_solution_scene_display_label($term->slug, $language);
    if ($custom_label !== '') {
        return $custom_label;
    }

    if ($language === 'en' && function_exists('pll_get_term')) {
        $translated_id = (int) pll_get_term((int) $term->term_id, 'en');
        if ($translated_id > 0 && $translated_id !== (int) $term->term_id) {
            $translated_term = get_term($translated_id, 'product_cat');
            if ($translated_term instanceof WP_Term && trim((string) $translated_term->name) !== '') {
                return (string) $translated_term->name;
            }
        }
    }

    return (string) $term->name;
}

function hireai_solution_legacy_field($product_id, $base_name, $language) {
    if (!function_exists('get_field')) {
        return '';
    }
    $value = get_field($base_name . '_' . $language, (int) $product_id);
    return is_string($value) ? trim($value) : '';
}

function hireai_solution_product_price_html($product) {
    if (!is_object($product) || !method_exists($product, 'get_price_html')) {
        return '';
    }

    $effective_price = method_exists($product, 'get_price') ? $product->get_price() : null;
    if ($effective_price === null || $effective_price === '' || (float) $effective_price <= 0) {
        return '';
    }

    $sale_price = method_exists($product, 'get_sale_price') ? (string) $product->get_sale_price() : '';
    $regular_price = method_exists($product, 'get_regular_price') ? (string) $product->get_regular_price() : '';
    if (
        function_exists('wc_format_price_range')
        && $sale_price !== ''
        && $regular_price !== ''
        && $sale_price !== $regular_price
    ) {
        return (string) wc_format_price_range($regular_price, $sale_price);
    }

    return (string) $product->get_price_html();
}

if (!function_exists('hireai_solution_product_is_single_price')) {
    /**
     * 判断商品是否只有一个价格。
     * 可变商品取 variation 的 min/max，价格相同才视为单一价格。
     */
    function hireai_solution_product_is_single_price($product) {
        if (!is_object($product) || !method_exists($product, 'is_type')) {
            return false;
        }
        if ($product->is_type('simple')) {
            return true;
        }
        if (!$product->is_type('variable') || !method_exists($product, 'get_variation_price')) {
            return false;
        }

        $min = $product->get_variation_price('min');
        $max = $product->get_variation_price('max');
        if ($min === '' || $max === '') {
            return false;
        }
        return abs((float) $min - (float) $max) < 0.00001;
    }
}

if (!function_exists('hireai_solution_product_price_prefix')) {
    /**
     * 方案卡片「起步价 / Starting at」前缀。
     * 仅单一价格商品输出；价格区间或价格文案已含「起 / From / Starting at」时不重复。
     */
    function hireai_solution_product_price_prefix($product_or_id, $language = '', $rendered_price_html = '') {
        $product = is_object($product_or_id)
            ? $product_or_id
            : (function_exists('wc_get_product') ? wc_get_product((int) $product_or_id) : null);
        if (!is_object($product) || !method_exists($product, 'get_price_html')) {
            return '';
        }

        $price_html = trim((string) $rendered_price_html);
        if ($price_html === '') {
            $price_html = (string) $product->get_price_html();
        }
        if ($price_html === '') {
            return '';
        }
        if (strpos($price_html, '起') !== false
            || stripos($price_html, 'starting at') !== false
            || stripos($price_html, 'from ') !== false
            || preg_match('/&ndash;|&#8211;|–|—/u', $price_html)) {
            return '';
        }
        if (!hireai_solution_product_is_single_price($product)) {
            return '';
        }

        return hireai_solution_language($language) === 'en' ? 'Starting at' : '起步价';
    }
}

function hireai_solution_configured_tag_rows() {
    $rows = function_exists('get_field') ? get_field('solution_tag_filters', 'option') : null;
    return is_array($rows) ? $rows : [];
}

function hireai_solution_configured_tag_label(array $term_slugs, $language) {
    $language = hireai_solution_language($language);
    $term_slugs = array_values(array_filter(array_map('strval', $term_slugs)));
    if (empty($term_slugs)) {
        return '';
    }

    foreach (hireai_solution_configured_tag_rows() as $row) {
        if (!is_array($row)) {
            continue;
        }
        $configured_slug = sanitize_key((string) ($row['tag_slug'] ?? ''));
        if ($configured_slug === '' || !in_array($configured_slug, $term_slugs, true)) {
            continue;
        }
        $scene_label = hireai_solution_scene_display_label($configured_slug, $language);
        if ($scene_label !== '') {
            return $scene_label;
        }
        $label = trim((string) ($language === 'en' ? ($row['label_en'] ?? '') : ($row['label_zh'] ?? '')));
        if ($label !== '') {
            return $label;
        }
    }
    return '';
}

function hireai_make_solution_product_dto($product_id, $language = '') {
    $product_id = (int) $product_id;
    $language = hireai_solution_language($language);
    $post = get_post($product_id);
    if (!$post instanceof WP_Post || $post->post_status !== 'publish') {
        return null;
    }

    $previous_post = $GLOBALS['post'] ?? null;
    $GLOBALS['post'] = $post;
    setup_postdata($post);

    try {
        $product = function_exists('wc_get_product') ? wc_get_product($product_id) : null;
        if (is_object($product) && method_exists($product, 'is_visible') && !$product->is_visible()) {
            return null;
        }

        $title = trim((string) get_the_title($product_id));
        if ($title === '') {
            $title = hireai_solution_legacy_field($product_id, 'sol_title', $language);
        }

        $excerpt = trim((string) get_the_excerpt($product_id));
        if ($excerpt === '') {
            $excerpt = wp_trim_words(wp_strip_all_tags((string) $post->post_content), 24, '…');
        }
        if ($excerpt === '') {
            $excerpt = hireai_solution_legacy_field($product_id, 'sol_desc', $language);
        }

        /* v3.11.10: EN 语言下优先读取 sol_title_en / sol_desc_en 覆盖。
           商品本体保持中文（价格/图片/分类复用），英文站只需补这两个 meta 即可同步文案。 */
        $sol_title_lang = hireai_solution_legacy_field($product_id, 'sol_title', $language);
        if ($language === 'en' && $sol_title_lang !== '') {
            $title = $sol_title_lang;
        }
        $sol_desc_lang = hireai_solution_legacy_field($product_id, 'sol_desc', $language);
        if ($language === 'en' && $sol_desc_lang !== '') {
            $excerpt = $sol_desc_lang;
        }

        $tag_terms = wp_get_post_terms($product_id, 'product_tag', ['fields' => 'slugs']);
        if (is_wp_error($tag_terms)) {
            error_log('[hireai solution product] tag lookup failed #' . $product_id . ': ' . $tag_terms->get_error_message());
            $tag_terms = [];
        }

        $stock_status = 'instock';
        if (is_object($product) && method_exists($product, 'get_stock_status')) {
            $stock = $product->get_stock_status();
            if (is_string($stock) && $stock !== '') {
                $stock_status = $stock;
            }
        }

        $configured_tag = hireai_solution_configured_tag_label((array) $tag_terms, $language);

        return [
            'id' => $product_id,
            'language' => $language,
            'title' => $title,
            'excerpt' => $excerpt,
            'tag' => $configured_tag !== '' ? $configured_tag : hireai_solution_legacy_field($product_id, 'sol_tag', $language),
            'kicker' => hireai_solution_legacy_field($product_id, 'product_operative', $language),
            'retainer' => hireai_solution_legacy_field($product_id, 'product_retainer_label', $language),
            'price_html' => hireai_solution_product_price_html($product),
            'stock_status' => $stock_status,
            'image' => get_the_post_thumbnail_url($product_id, 'large'),
            'image_id' => (int) get_post_thumbnail_id($product_id),
            'permalink' => get_permalink($product_id),
            'personas' => array_values(array_unique(array_map('strval', (array) $tag_terms))),
        ];
    } catch (Throwable $exception) {
        error_log('[hireai solution product] DTO failed #' . $product_id . ': ' . $exception->getMessage());
        return null;
    } finally {
        wp_reset_postdata();
        if ($previous_post instanceof WP_Post) {
            $GLOBALS['post'] = $previous_post;
            setup_postdata($previous_post);
        }
    }
}

function hireai_get_featured_employee_products(array $args = []) {
    $args = wp_parse_args($args, [
        'language' => '',
        'per_page' => 8,
    ]);
    $language = hireai_solution_language($args['language']);
    $per_page = max(1, min(24, (int) $args['per_page']));

    if (!post_type_exists('product')) {
        return [];
    }

    $language_condition = null;
    if (taxonomy_exists('language') && function_exists('pll_get_post_language')) {
        $language_condition = [
            'taxonomy' => 'language',
            'field'    => 'slug',
            'terms'    => $language === 'en' ? ['en', 'en_US'] : ['zh', 'zh_CN'],
            'operator' => 'IN',
        ];
    }

    $query_args = [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 100,
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
        'no_found_rows'  => true,
        'fields'         => 'ids',
    ];

    if (function_exists('pll_current_language')) {
        $query_args['lang'] = $language;
    }

    try {
        $product_ids = [];
        $visibility_queries = [
            [
                'tax_query' => [
                    [
                        'taxonomy' => 'product_visibility',
                        'field'    => 'slug',
                        'terms'    => ['exclude-from-catalog', 'exclude-from-search'],
                        'operator' => 'NOT IN',
                    ],
                    [
                        'taxonomy' => 'product_visibility',
                        'field'    => 'slug',
                        'terms'    => ['featured'],
                        'operator' => 'IN',
                    ],
                ],
            ],
            [
                'tax_query' => [
                    [
                        'taxonomy' => 'product_visibility',
                        'field'    => 'slug',
                        'terms'    => ['exclude-from-catalog', 'exclude-from-search'],
                        'operator' => 'NOT IN',
                    ],
                ],
                'meta_query' => [
                    [
                        'key'     => '_featured',
                        'value'   => 'yes',
                        'compare' => '=',
                    ],
                ],
            ],
        ];

        foreach ($visibility_queries as $featured_query) {
            $current_query_args = array_merge($query_args, $featured_query);
            if ($language_condition) {
                $current_query_args['tax_query'][] = $language_condition;
            }
            $query = new WP_Query($current_query_args);
            $product_ids = array_merge($product_ids, (array) $query->posts);
        }

        $product_ids = array_values(array_unique(array_map('intval', $product_ids)));
        usort($product_ids, function ($left_id, $right_id) {
            $left_id = (int) $left_id;
            $right_id = (int) $right_id;
            $left_order = (int) get_post_meta($left_id, 'sol_featured_order', true);
            $right_order = (int) get_post_meta($right_id, 'sol_featured_order', true);

            if ($left_order <= 0) {
                $left_order = max(0, (int) get_post_field('menu_order', $left_id)) + 1000;
            }
            if ($right_order <= 0) {
                $right_order = max(0, (int) get_post_field('menu_order', $right_id)) + 1000;
            }
            if ($left_order === $right_order) {
                return (string) get_the_title($left_id) <=> (string) get_the_title($right_id);
            }
            return $left_order <=> $right_order;
        });

        $items = [];
        foreach (array_slice($product_ids, 0, $per_page) as $product_id) {
            $product = hireai_make_solution_product_dto($product_id, $language);
            if ($product === null || $product['title'] === '') {
                continue;
            }

            $badge = trim((string) $product['tag']);
            if ($badge === '') {
                $categories = wp_get_post_terms($product_id, 'product_cat');
                if (!is_wp_error($categories) && !empty($categories)) {
                    $badge = hireai_product_category_display_name(reset($categories), $language);
                }
            }

            $items[] = [
                'id'    => $product_id,
                'title' => $product['title'],
                'desc'  => $product['excerpt'],
                'badge' => $badge,
                'img'   => $product['image'],
                'url'   => $product['permalink'],
                'btn'   => '',
            ];
        }

        return $items;
    } catch (Throwable $exception) {
        error_log('[hireai featured employees] query failed: ' . $exception->getMessage());
        return [];
    }
}

function hireai_get_solution_products_result(array $args = []) {
    $defaults = [
        'paged' => 1,
        'per_page' => 9,
        'featured' => false,
        'tag_slug' => '',
        'language' => '',
    ];
    $args = wp_parse_args($args, $defaults);
    $language = hireai_solution_language($args['language']);
    $paged = max(1, (int) $args['paged']);
    $per_page = (int) $args['per_page'];
    $per_page = $per_page === -1 ? -1 : max(1, $per_page);
    $tag_slug = sanitize_key((string) $args['tag_slug']);
    $empty_result = [
        'items' => [],
        'total' => 0,
        'max_num_pages' => 1,
        'paged' => $paged,
        'per_page' => $per_page,
        'language' => $language,
    ];

    if (!post_type_exists('product')) {
        return $empty_result;
    }

    $tax_query = [[
        'taxonomy' => 'product_visibility',
        'field' => 'slug',
        'terms' => ['exclude-from-catalog'],
        'operator' => 'NOT IN',
    ]];

    $filter_terms = [];
    if ($tag_slug !== '') {
        $filter_taxonomy = '';
        foreach (['product_tag', 'product_cat'] as $taxonomy) {
            if (!taxonomy_exists($taxonomy)) {
                continue;
            }
            $term = get_term_by('slug', $tag_slug, $taxonomy);
            if (!$term instanceof WP_Term) {
                continue;
            }
            $filter_taxonomy = $taxonomy;
            $filter_terms = [$term->slug];
            if (function_exists('pll_get_term_translations')) {
                $translations = pll_get_term_translations((int) $term->term_id);
                if (is_array($translations)) {
                    foreach ($translations as $translated_id) {
                        $translated_term = get_term((int) $translated_id, $taxonomy);
                        if ($translated_term instanceof WP_Term && $translated_term->slug !== '') {
                            $filter_terms[] = $translated_term->slug;
                        }
                    }
                }
            }
            $tax_query[] = [
                'taxonomy' => $filter_taxonomy,
                'field' => 'slug',
                'terms' => array_values(array_unique($filter_terms)),
                'operator' => 'IN',
            ];
            break;
        }
        if ($filter_taxonomy === '') {
            $tax_query[] = [
                'taxonomy' => 'product_tag',
                'field' => 'slug',
                'terms' => [$tag_slug],
                'operator' => 'IN',
            ];
        }
    }
    if (count($tax_query) > 1) {
        $tax_query['relation'] = 'AND';
    }

    $query_args = [
        'post_type' => 'product',
        'post_status' => 'publish',
        'posts_per_page' => $per_page,
        'paged' => $paged,
        'orderby' => 'date',
        'order' => 'DESC',
        'no_found_rows' => false,
        'fields' => 'ids',
        'tax_query' => $tax_query,
    ];

    if (!empty($args['featured'])) {
        $query_args['meta_query'] = [[
            'key' => 'sol_featured_on_home',
            'value' => '1',
            'compare' => '=',
            'type' => 'NUMERIC',
        ]];
        $query_args['posts_per_page'] = -1;
        unset($query_args['paged']);
        $query_args['no_found_rows'] = true;
    }

    if (function_exists('pll_current_language')) {
        $query_args['lang'] = $language;
    }

    try {
        $query = new WP_Query($query_args);
        $product_ids = (array) $query->posts;
        if (!empty($args['featured'])) {
            usort($product_ids, function ($left_id, $right_id) {
                $left_order = (int) get_post_meta((int) $left_id, 'sol_featured_order', true);
                $right_order = (int) get_post_meta((int) $right_id, 'sol_featured_order', true);
                $left_order = $left_order > 0 ? $left_order : 99;
                $right_order = $right_order > 0 ? $right_order : 99;
                if ($left_order === $right_order) {
                    return strcmp(
                        (string) get_post_field('post_date', (int) $right_id),
                        (string) get_post_field('post_date', (int) $left_id)
                    );
                }
                return $left_order <=> $right_order;
            });
            if ($per_page !== -1) {
                $product_ids = array_slice($product_ids, ($paged - 1) * $per_page, $per_page);
            }
        }
        $items = [];
        foreach ($product_ids as $product_id) {
            $dto = hireai_make_solution_product_dto($product_id, $language);
            if ($dto !== null && $dto['title'] !== '') {
                $items[] = $dto;
            }
        }

        $total = !empty($args['featured']) ? count((array) $query->posts) : (int) $query->found_posts;
        return [
            'items' => $items,
            'total' => $total,
            'max_num_pages' => $per_page === -1
                ? 1
                : max(1, (int) ceil($total / $per_page)),
            'paged' => $paged,
            'per_page' => $per_page,
            'language' => $language,
        ];
    } catch (Throwable $exception) {
        error_log('[hireai solution products] query failed: ' . $exception->getMessage());
        return $empty_result;
    }
}

function hireai_get_solution_products(array $args = []) {
    $result = hireai_get_solution_products_result($args);
    return $result['items'];
}

function hireai_get_solution_filter_state($page_id = 0) {
    $configured = [];
    $rows = hireai_solution_configured_tag_rows();

    foreach ((array) $rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $slug = sanitize_key((string) ($row['tag_slug'] ?? ''));
        if ($slug === '' || $slug === 'all') {
            continue;
        }
        $label_zh = hireai_solution_scene_display_label($slug, 'zh');
        $label_en = hireai_solution_scene_display_label($slug, 'en');
        $configured[$slug] = [
            'slug' => $slug,
            'label_zh' => $label_zh !== '' ? $label_zh : trim((string) ($row['label_zh'] ?? '')),
            'label_en' => $label_en !== '' ? $label_en : trim((string) ($row['label_en'] ?? '')),
            'enabled' => !empty($row['enabled']),
            'order' => max(0, (int) ($row['tag_order'] ?? 99)),
        ];
    }

    $filters = array_values(array_filter($configured, function ($filter) {
        return !empty($filter['enabled']);
    }));

    /* v3.11.21: 后台「站点设置 → 解决方案标签」没有启用行时回退到 6 个场景分类，
       避免商城筛选区只剩「全部」。只要存在启用的配置行，就完全按 ACF 配置走。 */
    if (empty($filters) && function_exists('hireai_list_solution_categories')) {
        $configured = [];
        $fallback_order = 0;
        foreach (hireai_list_solution_categories() as $fallback_slug => $fallback_scene) {
            if ($fallback_slug === '' || empty($fallback_scene['is_scene'])) {
                continue;
            }
            $configured[$fallback_slug] = [
                'slug' => (string) $fallback_slug,
                'label_zh' => (string) ($fallback_scene['name_zh'] ?? ''),
                'label_en' => (string) ($fallback_scene['name_en'] ?? ''),
                'enabled' => true,
                'order' => ++$fallback_order,
            ];
        }
        $filters = array_values($configured);
    }

    usort($filters, function ($left, $right) {
        if ($left['order'] === $right['order']) {
            return strcmp($left['slug'], $right['slug']);
        }
        return $left['order'] <=> $right['order'];
    });
    array_unshift($filters, [
        'slug' => 'all',
        'label_zh' => '全部',
        'label_en' => 'All',
        'enabled' => true,
        'order' => 0,
    ]);

    $missing_tags = [];
    if (is_user_logged_in() && current_user_can('manage_options')) {
        foreach (['zh', 'en'] as $detection_language) {
            $all_products = hireai_get_solution_products_result([
                'per_page' => -1,
                'language' => $detection_language,
            ]);
            foreach ($all_products['items'] as $product) {
                foreach ((array) $product['personas'] as $persona) {
                    if (!isset($configured[$persona])) {
                        $missing_tags[$persona] = $persona;
                    } elseif (!empty($configured[$persona]['enabled']) && ($configured[$persona]['label_zh'] === '' || $configured[$persona]['label_en'] === '')) {
                        $missing_tags[$persona] = $persona;
                    }
                }
            }
        }
        foreach ($configured as $slug => $filter) {
            if (empty($filter['enabled'])) {
                continue;
            }
            if (!taxonomy_exists('product_tag') || !term_exists($slug, 'product_tag')) {
                if (!taxonomy_exists('product_cat') || !term_exists($slug, 'product_cat')) {
                    $missing_tags[$slug] = $slug;
                }
            }
        }
        update_option('hireai_missing_solution_tags', array_values($missing_tags), false);
    }

    return [
        'filters' => $filters,
        'missing_tags' => array_values($missing_tags),
    ];
}

/**
 * v3.5.7-p18 Task B: 场景分类清单(用于 AI 解决方案商城 tab)
 *   - v3.11.21: 对齐线上实际存在的 6 个 product_cat 父分类,全部 + 6 个场景共 7 个选项
 *   - name_zh / name_en 双语 fallback(ACF 未填值时回退到此处)
 *   - 调用 page-ai-solutions.php 渲染 tab UI
 *
 * @return array<string,array{slug:string,name_zh:string,name_en:string,is_scene:bool}>
 */
function hireai_list_solution_categories() {
    return [
        ''                => ['slug' => '',                'name_zh' => '全部',           'name_en' => 'All',                       'is_scene' => false],
        'brand-marketing' => ['slug' => 'brand-marketing', 'name_zh' => '品牌与营销',     'name_en' => 'Brand & Marketing',         'is_scene' => true],
        'web-ecommerce'   => ['slug' => 'web-ecommerce',   'name_zh' => '网站与电商',     'name_en' => 'Website & E-commerce',      'is_scene' => true],
        'visual-design'   => ['slug' => 'visual-design',   'name_zh' => '视觉设计创意',   'name_en' => 'Visual Design & Creative',  'is_scene' => true],
        'content-video'   => ['slug' => 'content-video',   'name_zh' => '文案内容与视频', 'name_en' => 'Copy, Content & Video',     'is_scene' => true],
        'pr-compliance'   => ['slug' => 'pr-compliance',   'name_zh' => '公关与合规',     'name_en' => 'PR & Compliance',           'is_scene' => true],
        'custom'          => ['slug' => 'custom',          'name_zh' => '定制/月度/年度', 'name_en' => 'Custom / Monthly / Annual', 'is_scene' => true],
    ];
}

/**
 * v3.5.7-p18 Task B: 把 product ID 列表转换为 cards 数组(page-ai-solutions.php 渲染用)
 *   - 提取 title / excerpt / image / price / stock / kicker_zh-en / retainer_zh-en / persona slugs
 *   - 自动跳过不可访问 / 非 publish 的商品
 *   - 若全部失败返回空数组(由 UI 显示 empty_text)
 *
 * @param array $ids product post IDs
 * @return array<int,array> card 数据
 */
function hireai_build_solution_cards_from_ids($ids) {
    $language = hireai_solution_language();
    $cards = [];
    foreach ((array) $ids as $product_id) {
        $dto = hireai_make_solution_product_dto($product_id, $language);
        if ($dto === null || $dto['title'] === '') continue;
        $cards[] = [
            'id' => $dto['id'],
            'title' => $dto['title'],
            'excerpt' => $dto['excerpt'],
            'image' => $dto['image'],
            'price' => $dto['price_html'],
            'stock' => $dto['stock_status'],
            'permalink' => $dto['permalink'],
            'kicker_zh' => $language === 'zh' ? $dto['kicker'] : '',
            'kicker_en' => $language === 'en' ? $dto['kicker'] : '',
            'retainer_zh' => $language === 'zh' ? $dto['retainer'] : '',
            'retainer_en' => $language === 'en' ? $dto['retainer'] : '',
            'personas' => $dto['personas'],
        ];
    }
    return $cards;
}

function hireai_solution_product_display_title($pid, $lang = '') {
    $pid = (int) $pid;
    $lang = in_array($lang, ['zh', 'en'], true) ? $lang : hireai_current_lang();

    if (function_exists('get_field')) {
        $override = get_field('sol_title_' . $lang, $pid);
        if (is_string($override) && trim($override) !== '') {
            return trim($override);
        }
    }

    $raw_title = trim((string) get_the_title($pid));
    if ($raw_title === '') return '';

    $segments = array_map('trim', explode('|', $raw_title));
    foreach ($segments as $segment) {
        if ($segment !== '') return $segment;
    }
    return $raw_title;
}

function hireai_solution_product_display_excerpt($pid, $lang = '') {
    $pid = (int) $pid;
    $lang = in_array($lang, ['zh', 'en'], true) ? $lang : hireai_current_lang();

    if (function_exists('get_field')) {
        $override = get_field('sol_desc_' . $lang, $pid);
        if (is_string($override) && trim($override) !== '') {
            return trim($override);
        }
    }

    $raw_excerpt = get_the_excerpt($pid);
    if (trim((string) $raw_excerpt) === '') {
        $raw_excerpt = wp_trim_words(wp_strip_all_tags((string) get_post_field('post_content', $pid)), 24, '…');
    }

    return trim((string) $raw_excerpt);
}

/**
 * 兼容映射：把当前语言 DTO 转成旧模板字段结构。
 *
 * @param array $p card 数据(从 hireai_build_solution_cards_from_ids 返回)
 * @return array
 */
function hireai_solution_card_template_fields($p) {
    $kz_zh = isset($p['kicker_zh'])   && !is_array($p['kicker_zh'])   ? (string) $p['kicker_zh']   : '';
    $kz_en = isset($p['kicker_en'])   && !is_array($p['kicker_en'])   ? (string) $p['kicker_en']   : $kz_zh;
    $rt_zh = isset($p['retainer_zh']) && !is_array($p['retainer_zh']) ? (string) $p['retainer_zh'] : '';
    $rt_en = isset($p['retainer_en']) && !is_array($p['retainer_en']) ? (string) $p['retainer_en'] : $rt_zh;
    return [
        'kicker_zh'   => $kz_zh,
        'kicker_en'   => $kz_en,
        'retainer_zh' => $rt_zh,
        'retainer_en' => $rt_en,
        'title_zh'    => (string) $p['title'],
        'title_en'    => (string) $p['title'],
        'desc_zh'     => (string) $p['excerpt'],
        'desc_en'     => (string) $p['excerpt'],
        'price'       => isset($p['price']) ? (string) $p['price'] : '',
        'image'       => !empty($p['image']) ? $p['image'] : 'defaults/solution-1.jpg',
        'is_cta'      => false,
        'link'        => (string) $p['permalink'],
        'personas'    => isset($p['personas']) ? (array) $p['personas'] : [],
    ];
}

/**
 * v3.5.7-p18 Task B: 数字人分类清单(独立维度,与场景 AND 关系)
 *   - 自动从 WC product_cat term 抽出(排除 7 个场景分类)
 *   - hide_empty=true:只列有商品的数字人分类
 *   - 调用 page-ai-solutions.php 渲染 persona chip UI
 *
 * @return array<string,array{slug:string,name:string,count:int}>
 */
function hireai_list_solution_personas() {
    if (!taxonomy_exists('product_cat')) return [];
    /* 场景 slug 用于排除 */
    $scene_slugs = array_map(
        function ($c) { return $c['slug']; },
        array_filter(
            hireai_list_solution_categories(),
            function ($c) { return !empty($c['is_scene']); }
        )
    );
    $terms = get_terms([
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'exclude'    => [],  /* 不能直接 exclude slug 列表,只能循环过滤 */
    ]);
    if (is_wp_error($terms) || empty($terms)) return [];
    $personas = [];
    foreach ($terms as $t) {
        if (in_array($t->slug, $scene_slugs, true)) continue;
        $personas[$t->slug] = [
            'slug'  => $t->slug,
            'name'  => $t->name,
            'count' => (int) $t->count,
        ];
    }
    return $personas;
}

/**
 * 智能探测"数字员工"Post — 多 slug + 中文 category fallback
 * 返回 WP_Post[] 数组（按 menu_order 排序）
 *
 * @param int $limit 拉取数量
 * @return array WP_Post 列表（可能为空数组）
 */
function hireai_resolve_employees($limit = 6) {
    // 候选：英文 slug + 中文 category 名（覆盖 v3.0.6 仅 ai-employee 失败场景）
    $cat_id = hireai_find_category_id([
        'ai-employee', 'ai-employees', 'digital-employees',
        'employee', 'employees', 'AI数字员工', '数字员工',
    ]);
    $query_args = [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => max(1, (int) $limit),
        'orderby'        => 'menu_order date',
        'order'          => 'ASC',
        'no_found_rows'  => true,
    ];
    $category_slugs = [];
    foreach ([
        'ai-employee', 'ai-employees', 'digital-employees', 'employee', 'employees',
    ] as $slug) {
        $term = get_term_by('slug', $slug, 'category');
        if ($term instanceof WP_Term) {
            $category_slugs[] = $term->slug;
            if (function_exists('pll_get_term_translations')) {
                $translations = pll_get_term_translations((int) $term->term_id);
                if (is_array($translations)) {
                    foreach ($translations as $translated_id) {
                        $translated_term = get_term((int) $translated_id, 'category');
                        if ($translated_term instanceof WP_Term && $translated_term->slug !== '') {
                            $category_slugs[] = $translated_term->slug;
                        }
                    }
                }
            }
        }
    }
    if ($cat_id > 0) {
        $term = get_term($cat_id, 'category');
        if ($term instanceof WP_Term && $term->slug !== '') {
            $category_slugs[] = $term->slug;
        }
    }
    $category_slugs = array_values(array_unique($category_slugs));
    if (empty($category_slugs)) {
        return [];
    }
    if (!empty($category_slugs)) {
        $query_args['tax_query'] = [[
            'taxonomy' => 'category',
            'field' => 'slug',
            'terms' => $category_slugs,
            'operator' => 'IN',
        ]];
    }
    $posts = get_posts($query_args);

    if (defined('WP_DEBUG') && WP_DEBUG && current_user_can('manage_options')) {
        error_log('[hireai v3.0.7] emp_search: cat_id=' . $cat_id . ', limit=' . $limit . ', found=' . count($posts));
    }
    return is_array($posts) ? $posts : [];
}

/**
 * 单个数字员工的强 URL — 用 get_permalink 让 WP 自动处理中文 slug 编码
 *
 * @param int $index 第 N 个员工（0-based）
 * @param string $fallback_url 找不到时的兜底 URL（默认 /ai-employees/ 列表页）
 * @return string permalink 或 fallback
 */
function hireai_resolve_employee_url($index = 0, $fallback_url = '') {
    $employees = hireai_resolve_employees(max(6, (int) $index + 1));
    if (isset($employees[$index]) && $employees[$index] instanceof WP_Post) {
        $url = hireai_localized_url(get_permalink($employees[$index]->ID));
        if ($url) return $url;
    }
    if ($fallback_url === '') {
        $fallback_url = hireai_localized_url(home_url('/ai-employees/'));
    }
    return $fallback_url;
}

/* 旧商品 ID 接口：仅保留调用兼容，实际统一委托给当前语言 DTO 查询层。 */
function hireai_get_ai_solutions_products($paged = 1, $per_page = 9, $category_slug = '', $persona_slug = '') {
    return hireai_get_solution_products([
        'paged' => $paged,
        'per_page' => $per_page,
        'tag_slug' => $persona_slug !== '' ? $persona_slug : $category_slug,
    ]);
}

/**
 * v3.11.26: Cases / Insights 候选分类 token（slug + 名称 + Polylang 自动建的语言变体）
 *
 * @param string $type 'cases' | 'insights' (其他值原样作为 category slug)
 * @return array<string>
 */
function hireai_cases_insights_terms($type) {
    $type = trim((string) $type);
    $map  = [
        'cases'    => ['cases', '案例', 'cases-en'],
        'insights' => ['insights', '洞察', 'insights-en'],
    ];
    return isset($map[$type]) ? $map[$type] : [$type];
}

/**
 * v3.11.26: 用 slug / name 解析分类 term_id，作为 tax_query 的第二级兜底
 *   - Polylang 可能改 slug 或只保留名称，单靠 slug IN 会漏
 *   - 解析失败返回空数组，调用方继续走全语言兜底
 *
 * @param string $type 'cases' | 'insights'
 * @return array<int> term IDs
 */
function hireai_cases_insights_term_ids($type) {
    $ids = [];
    foreach (hireai_cases_insights_terms($type) as $token) {
        foreach (['slug', 'name'] as $field) {
            $term = get_term_by($field, $token, 'category');
            if ($term instanceof WP_Term && !is_wp_error($term)) {
                $ids[(int) $term->term_id] = (int) $term->term_id;
            }
        }
    }
    return array_values($ids);
}

/**
 * v3.11.26: 缓存基础 key（保留旧 key 名，便于诊断/清理）
 *
 * @param string $type 'cases' | 'insights'
 * @return string
 */
function hireai_cases_insights_cache_base($type) {
    $type = trim((string) $type);
    $map  = [
        'cases'    => 'hireai_cases_cache_v1',
        'insights' => 'hireai_insights_cache_v1',
    ];
    return isset($map[$type]) ? $map[$type] : 'hireai_' . sanitize_key($type) . '_cache_v1';
}

/**
 * v3.11.26: 语言隔离的缓存 key
 *   - 旧版两个语言共用一个 transient，英文/后台/预览上下文写空会污染中文前台
 *   - 新 key: hireai_cases_cache_v1_zh / _en；旧 key 不再读取，发版后即自愈
 *
 * @param string $type 'cases' | 'insights'
 * @param string $lang 'zh' | 'en'；空则取当前语言
 * @return string
 */
function hireai_cases_insights_cache_key($type, $lang = '') {
    $lang = in_array($lang, ['zh', 'en'], true) ? $lang : hireai_current_lang();
    return hireai_cases_insights_cache_base($type) . '_' . $lang;
}

/**
 * v3.11.26: 清除 Cases / Insights 全部缓存（旧 key + 中英新 key）
 */
function hireai_delete_cases_insights_cache() {
    foreach (['cases', 'insights'] as $type) {
        $base = hireai_cases_insights_cache_base($type);
        delete_transient($base);
        delete_transient($base . '_zh');
        delete_transient($base . '_en');
    }
    delete_transient('hireai_cases_insights_posts');
}

/**
 * v3.11.26: Cases / Insights 三级查询链（不读写 transient）
 *   ① tax_query + slug IN（cases/案例、insights/洞察）
 *   ② get_term_by(slug|name) → term_id，再 tax_query field=term_id
 *   ③ 'lang' => ''（Polylang 全语言）再跑 ①/②，避免语言上下文缺失导致空
 *      第 3 级结果按「当前语言」二次过滤：英文页在没有英文文章时保持静态兜底，
 *      不会被全语言查询塞进中文卡片（语言未知的旧文章放行）
 *
 * @param string     $type  'cases' | 'insights'
 * @param int        $limit 拉取数量
 * @param array|null $trace 传引用时写入每次 attempt 的 ID 列表（诊断用）
 *                   v3.12.0: 第 4 个位置参数可传附加 WP_Query 参数
 *                   （场景 meta_query / offset），用 func_get_args 读取，
 *                   保持原签名不变以便旧调用方继续工作
 * @return array<int> post IDs
 */
function hireai_query_cases_insights_ids($type, $limit = 4, &$trace = null) {
    $type  = trim((string) $type);
    $limit = max(1, (int) $limit);
    $trace = [];
    $extra_args = func_num_args() > 3 ? func_get_arg(3) : [];
    $extra_args = is_array($extra_args) ? $extra_args : [];

    $terms    = hireai_cases_insights_terms($type);
    $term_ids = hireai_cases_insights_term_ids($type);

    $base = [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => $limit,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
        'fields'         => 'ids',
    ];

    $run = static function (array $extra) use ($base, $extra_args) {
        $query = new WP_Query(array_merge($base, $extra_args, $extra));
        $ids   = (isset($query->posts) && is_array($query->posts))
            ? array_values(array_filter(array_map('intval', $query->posts)))
            : [];
        wp_reset_postdata();
        return $ids;
    };

    $attempts = [
        [
            'label' => '1:slug',
            'args'  => ['tax_query' => [[
                'taxonomy' => 'category',
                'field'    => 'slug',
                'terms'    => $terms,
                'operator' => 'IN',
            ]]],
        ],
    ];

    if (!empty($term_ids)) {
        $attempts[] = [
            'label' => '2:term_id',
            'args'  => ['tax_query' => [[
                'taxonomy' => 'category',
                'field'    => 'term_id',
                'terms'    => $term_ids,
                'operator' => 'IN',
            ]]],
        ];
    }

    $attempts[] = [
        'label'      => '3:all-languages:slug',
        'match_lang' => true,
        'args'       => [
            'lang'      => '',
            'tax_query' => [[
                'taxonomy' => 'category',
                'field'    => 'slug',
                'terms'    => $terms,
                'operator' => 'IN',
            ]],
        ],
    ];

    if (!empty($term_ids)) {
        $attempts[] = [
            'label'      => '3b:all-languages:term_id',
            'match_lang' => true,
            'args'       => [
                'lang'      => '',
                'tax_query' => [[
                    'taxonomy' => 'category',
                    'field'    => 'term_id',
                    'terms'    => $term_ids,
                    'operator' => 'IN',
                ]],
            ],
        ];
    }

    /* 全语言兜底只用于「当前语言上下文丢了」的请求，不能把中文内容搬到英文页。
     * 因此第 3 级结果再按当前语言筛一遍；语言未知（未分配语言）的旧文章放行，
     * 避免 Polylang 之前的老数据被误杀。 */
    $current_lang = function_exists('hireai_current_lang') ? hireai_current_lang() : '';
    $keep_lang    = static function (array $ids) use ($current_lang) {
        if ($current_lang === '' || !function_exists('hireai_polylang_post_language')) {
            return $ids;
        }
        return array_values(array_filter($ids, static function ($id) use ($current_lang) {
            $post_lang = (string) hireai_polylang_post_language((int) $id);
            return $post_lang === '' || $post_lang === $current_lang;
        }));
    };

    foreach ($attempts as $attempt) {
        $raw_ids = $run($attempt['args']);
        $ids     = !empty($attempt['match_lang']) ? $keep_lang($raw_ids) : $raw_ids;
        $trace[] = [
            'attempt'        => $attempt['label'],
            'posts_per_page' => $limit,
            'ids'            => $ids,
            'count'          => count($ids),
            'raw_count'      => count($raw_ids),
            'lang_guarded'   => !empty($attempt['match_lang']),
        ];
        if (!empty($ids)) {
            return array_slice($ids, 0, $limit);
        }
    }

    return [];
}

/**
 * v3.11.26: 只读诊断数据（不写缓存、不改前台输出）
 *   - 仅由 ?hireai_ci_diag=1 + manage_options 的 wp_footer 注释调用
 *
 * @param string $lang 'zh' | 'en'；空则取当前语言
 * @return array
 */
function hireai_cases_insights_diag_payload($lang = '') {
    $lang = in_array($lang, ['zh', 'en'], true) ? $lang : hireai_current_lang();

    $payload = [
        'version'              => '3.11.26',
        'ci_lang'              => $lang,
        'pll_current_language' => function_exists('pll_current_language') ? (string) pll_current_language('slug') : null,
        'transients'           => [],
        'terms'                => [],
        'queries'              => [],
    ];

    foreach (['cases' => 4, 'insights' => 3] as $type => $limit) {
        $base = hireai_cases_insights_cache_base($type);
        $keys = array_values(array_unique([$base, $base . '_zh', $base . '_en']));

        $payload['transients'][$type] = [
            'cache_key_current' => hireai_cases_insights_cache_key($type, $lang),
            'keys'              => [],
        ];

        foreach ($keys as $key) {
            $value = get_transient($key);
            $payload['transients'][$type]['keys'][$key] = [
                'is_array' => is_array($value),
                'count'    => is_array($value) ? count($value) : null,
                'ids'      => is_array($value) ? array_values(array_map('intval', $value)) : null,
            ];
        }

        $payload['terms'][$type] = [];
        foreach (hireai_cases_insights_terms($type) as $token) {
            foreach (['slug', 'name'] as $field) {
                $term = get_term_by($field, $token, 'category');
                $payload['terms'][$type][] = [
                    'lookup'   => $field . ':' . $token,
                    'term_id'  => ($term instanceof WP_Term) ? (int) $term->term_id : 0,
                    'count'    => ($term instanceof WP_Term) ? (int) $term->count : null,
                    'taxonomy' => ($term instanceof WP_Term) ? (string) $term->taxonomy : null,
                    'slug'     => ($term instanceof WP_Term) ? (string) $term->slug : null,
                    'name'     => ($term instanceof WP_Term) ? (string) $term->name : null,
                ];
            }
        }

        $trace = [];
        hireai_query_cases_insights_ids($type, $limit, $trace);
        $payload['queries'][$type] = $trace;
    }

    return $payload;
}

/* v3.11.26: 管理员诊断开关 — 只输出 HTML 注释，不参与前台渲染/缓存写入 */
add_action('wp_footer', function () {
    if (!isset($_GET['hireai_ci_diag']) || (string) wp_unslash($_GET['hireai_ci_diag']) !== '1') {
        return;
    }
    if (!current_user_can('manage_options')) {
        return;
    }
    if (!is_page_template('page-cases-insights.php')) {
        return;
    }

    $json = wp_json_encode(
        hireai_cases_insights_diag_payload(hireai_current_lang()),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if (!is_string($json) || $json === '') {
        return;
    }
    echo "\n<!-- hireai-ci-diag " . str_replace('--', '- -', $json) . " -->\n";
}, 999);

/**
 * v3.11.26: 获取 Cases / Insights 文章 ID 列表
 *   - 调用 page-cases-insights.php 消费
 *   - $type: 'cases' (拉 4 篇) | 'insights' (拉 3 篇) | 其他按需
 *   - 缓存 key: hireai_cases_cache_v1_{zh|en} / hireai_insights_cache_v1_{zh|en}
 *   - 空数组缓存视为未命中；查询空结果绝不写缓存（避免整区被锁死 5 分钟）
 *   - 缓存 ID 失效（删除/下架）时自动重查
 *   - 查询走 hireai_query_cases_insights_ids() 的三级兜底链
 *
 * @param string $type 'cases' | 'insights' (其他值原样作为 category slug)
 * @param int    $limit 拉取数量
 * @return array<int> post IDs
 */
function hireai_get_cases_insights_posts($type = 'cases', $limit = 4) {
    $type  = trim((string) $type);
    $limit = max(1, (int) $limit);

    $cache_key = hireai_cases_insights_cache_key($type);
    $cached    = get_transient($cache_key);

    if (is_array($cached) && $cached !== []) {
        $cached_ids = array_slice(array_values(array_unique(array_map('intval', $cached))), 0, $limit);
        $valid      = [];
        foreach ($cached_ids as $id) {
            if ($id > 0 && get_post_type($id) === 'post' && get_post_status($id) === 'publish') {
                $valid[] = $id;
            }
        }
        if (count($valid) === count($cached_ids)) {
            return $valid;
        }
        delete_transient($cache_key);
    } elseif (is_array($cached)) {
        delete_transient($cache_key);
    }

    $ids = hireai_query_cases_insights_ids($type, $limit);
    $ids = array_slice(array_values(array_unique(array_map('intval', $ids))), 0, $limit);

    if (!empty($ids)) {
        set_transient($cache_key, $ids, 5 * MINUTE_IN_SECONDS);
    }

    return $ids;
}

/* -------------------------------------------------------------------------
 * 0.6. v3.0.8 诊断 — 仅 WP_DEBUG + admin 角色下生效
 *     控制台输出 ACF fp_prodN_image / category / product_cat / cookie / post slug 状态
 * ---------------------------------------------------------------------- */
add_action('wp_footer', function () {
    if (!defined('WP_DEBUG') || !WP_DEBUG) return;
    if (!current_user_can('manage_options')) return;
    ?>
    <script id="hireai-v308-debug">
    console.group('[HIREAI v3.0.8 诊断]');
    try {
        console.log('All categories:', <?php
            $cats = hireai_list_all_categories();
            echo json_encode(array_map(fn($c) => $c['slug'] . '(' . $c['name'] . '):' . $c['count'], $cats));
        ?>);
        console.log('WC product_type:', <?php echo json_encode(post_type_exists('product') ? 'EXISTS' : 'NOT FOUND'); ?>);
        console.log('All product_cat:', <?php
            $cats = hireai_list_all_product_categories();
            echo json_encode(array_map(fn($c) => $c['slug'] . '(' . $c['name'] . '):' . $c['count'], $cats));
        ?>);
        console.log('hireai_lang cookie:', <?php echo json_encode($_COOKIE['hireai_lang'] ?? 'none'); ?>);
        console.log('Posts (CN slug 比例):', <?php
            $all = get_posts(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 50, 'fields' => 'ids']);
            $cn = 0;
            foreach ($all as $pid) {
                $p = get_post($pid);
                if ($p && !preg_match('/^[a-z0-9-]+$/', $p->post_name)) $cn++;
            }
            echo json_encode($cn . '/' . count($all));
        ?>);
        // v3.0.8 (Bug A): ACF fp_prodN_image_zh 实际值（确认字段名 + return_format）
        console.log('fp_prod1_image_zh:', <?php
            $v = function_exists('get_field') ? get_field('fp_prod1_image_zh') : '';
            echo json_encode(is_array($v) ? ('array:' . json_encode($v)) : (string) $v);
        ?>);
        console.log('fp_prod1_image (no suffix):', <?php
            $v = function_exists('get_field') ? get_field('fp_prod1_image') : '';
            echo json_encode(is_array($v) ? ('array:' . json_encode($v)) : (string) $v);
        ?>);
        console.log('fp_prod2_image_zh:', <?php
            $v = function_exists('get_field') ? get_field('fp_prod2_image_zh') : '';
            echo json_encode(is_array($v) ? ('array:' . json_encode($v)) : (string) $v);
        ?>);
        console.log('fp_prod3_image_zh:', <?php
            $v = function_exists('get_field') ? get_field('fp_prod3_image_zh') : '';
            echo json_encode(is_array($v) ? ('array:' . json_encode($v)) : (string) $v);
        ?>);
        // v3.0.8: cases / ai-employee category 探测结果（增强 candidate 列表）
        console.log('cases_cat_id:', <?php echo json_encode(hireai_find_category_id(['cases','case','casestudy','case-studies','case-showcase','case-collection','work','works','project','projects','portfolio','案例','案例研究','案例展示','案例集','我们的案例','项目案例'])); ?>);
        console.log('insights_cat_id:', <?php echo json_encode(hireai_find_category_id(['insights','insight','industry-insights','blog','news','article','articles','洞察','观点','行业洞察','我们的洞察'])); ?>);
        console.log('ai_employee_cat_id:', <?php echo json_encode(hireai_find_category_id(['ai-employee','ai-employees','digital-employees','employee','employees','AI数字员工','数字员工'])); ?>);
        console.log('product_cat_id:', <?php echo json_encode(hireai_find_product_category_id(['solution','solutions','product','products','ai-solution','ai-solutions','shop','store','解决方案','商品','AI解决方案','产品','服务','解决方案商城','公关','电商','零售','金融','医疗','娱乐'])); ?>);
    } catch (e) {
        console.error('diag error:', e);
    }
    console.groupEnd();
    </script>
    <?php
});

/* -------------------------------------------------------------------------
 * v3.7.7 — 自定义模板页面的「规范页」解析 + 编辑提示
 *   问题背景：站点可能存在多个使用同一自定义模板的页面（自动创建 + 手工新建），
 *   ACF 字段组按 page_template 挂载会同时出现在所有这些页面上 →
 *   后台在 A 页填字段、前台渲染 B 页 → "ACF 编辑和前台内容毫无关系"。
 *   统一规则：每个自定义模板有一个规范页（按约定 slug 查找，否则取 ID 最小的），
 *   前台读取统一指向规范页；编辑非规范页时后台给出醒目提示。
 * ---------------------------------------------------------------------- */
function hireai_custom_template_canonical_id($template, $post_id = 0) {
    static $cache = [];
    $template = (string) $template;
    if ($template === '') return 0;

    $post_id       = absint($post_id);
    $post_language = '';
    if ($post_id && function_exists('pll_get_post_language')) {
        $post_language = (string) pll_get_post_language($post_id);
    } elseif (!$post_id && function_exists('pll_current_language')) {
        /* 无 post_id 时也要把当前语言纳入 cache key；否则同一请求里
         * 先后解析中英文模板页会复用第一次的结果。 */
        $post_language = (string) pll_current_language('slug');
    }

    /* 缓存键必须包含 post_id + 语言：同一请求里不同物理页会调用同一模板，
     * 只按 $template 缓存会把中文页 ID 泄漏给英文页。 */
    $cache_key = $template . ':' . $post_id . ':' . $post_language;
    if (isset($cache[$cache_key])) return (int) $cache[$cache_key];

    $id = 0;
    $slug_map = [
        'front-page.php'           => 'home',
        'page-ai-employees.php'    => 'ai-employees',
        'page-ai-solutions.php'    => 'ai-solutions',
        'page-cases-insights.php'  => 'cases-insights',
        'page-contact.php'         => 'contact',
        'page-faq.php'             => 'faq',
        'page-about.php'           => 'about',
        'page-employee-detail.php' => 'employee',
    ];
    if (isset($slug_map[$template])) {
        $by_slug = get_page_by_path($slug_map[$template]);
        if ($by_slug instanceof WP_Post && get_post_meta($by_slug->ID, '_wp_page_template', true) === $template) {
            $id = (int) $by_slug->ID;
        }
    }
    if (!$id) {
        $pages = get_pages([
            'meta_key'    => '_wp_page_template',
            'meta_value'  => $template,
            'number'      => 1,
            'sort_column' => 'ID',
        ]);
        if (!empty($pages) && $pages[0] instanceof WP_Post) {
            $id = (int) $pages[0]->ID;
        }
    }

    $resolved = $id;
    $post_is_template = $post_id
        && get_post_meta($post_id, '_wp_page_template', true) === $template;

    if ($post_is_template) {
        $canonical_language = '';
        if ($id && function_exists('pll_get_post_language')) {
            $canonical_language = (string) pll_get_post_language($id);
        }

        if ($post_language !== '' && $canonical_language !== $post_language) {
            /* 中英文是两个物理页：语言不同就不是“重复页”，前台必须读本页 meta。
             * 旧逻辑依赖 pll_get_post() 映射，映射缺失时会错误回退到中文规范页。 */
            $resolved = $post_id;
        } elseif (
            $id
            && $post_id !== $id
            && $post_language !== ''
            && function_exists('pll_get_post')
            && (int) pll_get_post($id, $post_language) === $post_id
        ) {
            /* 已明确建立翻译映射时，本页就是该语言的规范页。 */
            $resolved = $post_id;
        } elseif (!$id) {
            $resolved = $post_id;
        }
    }

    $cache[$cache_key] = (int) $resolved;
    return (int) $resolved;
}

function hireai_front_page_data_id($post_id = 0) {
    $post_id = absint($post_id ?: get_queried_object_id());
    if (!$post_id || get_post_meta($post_id, '_wp_page_template', true) !== 'front-page.php') {
        $post_id = absint(get_option('page_on_front'));
    }
    if (!$post_id) {
        $post_id = hireai_custom_template_canonical_id('front-page.php');
    }

    $language = hireai_current_lang();
    if (
        $post_id
        && $language
        && function_exists('pll_get_post')
        && get_post_meta($post_id, '_wp_page_template', true) === 'front-page.php'
    ) {
        $translated_id = absint(pll_get_post($post_id, $language));
        if ($translated_id && get_post_meta($translated_id, '_wp_page_template', true) === 'front-page.php') {
            $post_id = $translated_id;
        }
    }

    return $post_id;
}

function hireai_ai_employees_page_id($post_id = 0) {
    return hireai_custom_template_canonical_id('page-ai-employees.php', $post_id);
}

/* 后台提示：编辑「非规范页」时告知真实数据源（覆盖全部 6 个自定义模板） */
add_action('admin_notices', function () {
    if (!function_exists('get_current_screen')) return;
    $screen = get_current_screen();
    if (!$screen || empty($screen->post_type) || $screen->post_type !== 'page') return;
    $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
    if (!$post_id || !current_user_can('edit_pages')) return;
    $known = ['front-page.php', 'page-ai-employees.php', 'page-ai-solutions.php', 'page-cases-insights.php', 'page-contact.php', 'page-faq.php', 'page-about.php'];
    $tpl = (string) get_post_meta($post_id, '_wp_page_template', true);
    if (!in_array($tpl, $known, true)) return;
    $canonical = hireai_custom_template_canonical_id($tpl, $post_id);
    if (!$canonical || $canonical === $post_id) return;
    $edit_link = (string) get_edit_post_link($canonical);
    printf(
        '<div class="notice notice-warning"><p><strong>聘AI 提示：</strong>前台使用「%1$s」模板的页面统一从规范页 %2$s（ID %3$d）读取 ACF 字段。在当前页面填写的字段<strong>不会显示在前台</strong>，请到规范页编辑。%4$s</p></div>',
        esc_html($tpl),
        $edit_link !== '' ? '<a href="' . esc_url($edit_link) . '">' . esc_html((string) get_the_title($canonical)) . '</a>' : esc_html((string) get_the_title($canonical)),
        (int) $canonical,
        $tpl === 'page-ai-employees.php' ? ' 员工卡片内容另见下方「AI 数字员工页 · 员工行（Repeater）」区块——Repeater 为空时前台显示内置兜底 5 行。' : ''
    );
});

/* v3.10.7: 首页/About 双语 Tab 与 Polylang 物理页语言不匹配时降权提示 */
add_action('admin_footer-post.php', function () {
    if (
        !function_exists('get_current_screen')
        || !function_exists('pll_get_post_language')
    ) {
        return;
    }

    $screen = get_current_screen();
    if (!$screen || empty($screen->post_type) || $screen->post_type !== 'page') return;
    $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
    if (!$post_id || !current_user_can('edit_pages')) return;
    $template = (string) get_post_meta($post_id, '_wp_page_template', true);
    $group_map = [
        'front-page.php' => 'group_front_page_v375',
        'page-about.php' => 'group_page_about',
    ];
    if (!isset($group_map[$template])) return;

    $language = (string) pll_get_post_language($post_id);
    if ($language === 'zh') {
        $tab_key = $group_map[$template] . '_tab_en';
        $title = '当前页面语言：中文。此 English Tab 不会用于中文 URL；请编辑中文物理页 + 中文 Tab。';
    } elseif ($language === 'en') {
        $tab_key = $group_map[$template] . '_tab_zh';
        $title = 'Current page language: English. This Chinese tab is not used by English URLs; edit the English physical page and English tab.';
    } else {
        return;
    }
    ?>
    <style>
        [data-key="<?php echo esc_attr($tab_key); ?>"] { opacity: 0.45; }
    </style>
    <script>
        (function () {
            var title = <?php echo wp_json_encode($title); ?>;
            document.querySelectorAll('[data-key="<?php echo esc_js($tab_key); ?>"]').forEach(function (element) {
                element.setAttribute('title', title);
            });
        })();
    </script>
    <?php
});

/* v3.11.15: About 编辑页顶部按物理页语言提示应编辑哪个 Tab。
 * 仅提示，不隐藏字段；双 Tab 仍保留，避免误以为另一个 Tab 会作用于当前语言前台。 */
add_action('admin_notices', function () {
    if (!function_exists('get_current_screen') || !function_exists('pll_get_post_language')) {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || empty($screen->post_type) || $screen->post_type !== 'page' || $screen->base !== 'post') {
        return;
    }
    $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
    if (!$post_id || !current_user_can('edit_pages')) {
        return;
    }
    if ((string) get_post_meta($post_id, '_wp_page_template', true) !== 'page-about.php') {
        return;
    }

    $language = (string) pll_get_post_language($post_id);
    if ($language === 'zh') {
        $message = '当前页面语言：中文。前台 About 页读取 _zh 字段，请编辑「中文内容」Tab；「English Content」Tab 的内容不会出现在中文 About 页。';
    } elseif ($language === 'en') {
        $message = 'Current page language: English. The front end reads _en fields — edit the “English Content” tab. The “中文内容” tab does not affect the English About page.';
    } else {
        return;
    }

    echo '<div class="notice notice-info"><p><strong>聘AI About 双语提示：</strong>' . esc_html($message) . '</p></div>';
});

/* 后台提示：编辑「规范页本身」且 Repeater 均为空时，告知前台正显示兜底数据 */
add_action('admin_notices', function () {
    if (!function_exists('get_current_screen')) return;
    $screen = get_current_screen();
    if (!$screen || empty($screen->post_type) || $screen->post_type !== 'page') return;
    $post_id = isset($_GET['post']) ? (int) $_GET['post'] : 0;
    if (!$post_id || !current_user_can('edit_pages')) return;
    $tpl = (string) get_post_meta($post_id, '_wp_page_template', true);
    if ($tpl !== 'page-ai-employees.php') return;
    $canonical = hireai_custom_template_canonical_id('page-ai-employees.php', $post_id);
    if (!$canonical || $canonical !== $post_id) return;
    if (!function_exists('have_rows')) return;
    $zh_empty = !have_rows('lookbook_employees', $post_id);
    $en_empty = !have_rows('lookbook_employees_en', $post_id);
    if (!$zh_empty || !$en_empty) return;
    echo '<div class="notice notice-warning"><p><strong>聘AI 提示：</strong>员工行为空：前台当前显示内置兜底 5 行卡片。请在下方「AI 数字员工页 · 员工行（Repeater）」添加行来自定义。</p></div>';
});

/* -------------------------------------------------------------------------
 * 1. 资源加载：父主题 + 子主题样式（自托管字体）+ 脚本
 * ---------------------------------------------------------------------- */

// 每次文件改动自动生成新版本号 → 强制浏览器/CDN/全页缓存刷新（无需手动清缓存）
$ver = function ($file) {
    $path = get_stylesheet_directory() . $file;
    $mtime = file_exists($path) ? filemtime($path) : HIREAI_VERSION;
    return HIREAI_VERSION . '-' . $mtime;
};

add_action('wp_enqueue_scripts', function () use ($ver) {
    // 父主题样式（只加载一次）
    // v3.5.7-p17 Bug 1 修复：父主题 CSS URL 加 filemtime 防缓存
    //   - 即使 WP 后台缓存 / CDN / OPcache 拦截,HIREAI_VERSION + mtime 也会强制 bust
    $parent_mtime = file_exists(get_template_directory() . '/style.css') ? filemtime(get_template_directory() . '/style.css') : HIREAI_VERSION;
    wp_enqueue_style('parent-style', get_template_directory_uri() . '/style.css', [], HIREAI_VERSION . '-' . $parent_mtime);

    // 子主题样式（版本号随文件时间戳变化，缓存自动失效）
    wp_enqueue_style(
        'hireaipeople-style',
        get_stylesheet_directory_uri() . '/style.css',
        ['parent-style'],
        $ver('/style.css')
    );

    // 移除 Material Symbols CDN（v3.0.2）：所有图标改用 inline SVG（hireai_svg()），避免外网依赖 + 隐私追踪风险。

    // 字体已本地化：@font-face 在 style.css 顶部加载 assets/fonts/*.woff2，不再请求 Google Fonts。
    // 前端脚本
    wp_enqueue_script(
        'hireaipeople-main',
        get_stylesheet_directory_uri() . '/assets/js/main.js',
        [],
        $ver('/assets/js/main.js'),
        true
    );
    wp_script_add_data('hireaipeople-main', 'strategy', 'defer');

    // 把语言后缀传给 JS（FAQ 空文案等按语言取用）
    wp_localize_script('hireaipeople-main', 'HireAI', [
        'lang' => hireai_lang_suffix(),
    ]);

    /* v3.13.0 咨询弹层：仅商品页与网站改造页需要 */
    $needs_consult = (function_exists('is_product') && is_product()) || is_page_template('page-site-rescue.php');
    if ($needs_consult) {
        wp_enqueue_style(
            'hireaipeople-consult',
            get_stylesheet_directory_uri() . '/assets/css/consult.css',
            ['hireaipeople-style'],
            $ver('/assets/css/consult.css')
        );
        wp_enqueue_script(
            'hireaipeople-consult',
            get_stylesheet_directory_uri() . '/assets/js/consult-modal.js',
            [],
            $ver('/assets/js/consult-modal.js'),
            true
        );
        wp_script_add_data('hireaipeople-consult', 'strategy', 'defer');
    }

    /* v3.13.0 网站改造落地页 + 免费体检短码（落地页 / 商品页 / 任意页面） */
    $needs_site_rescue_assets = is_page_template('page-site-rescue.php');
    if (!$needs_site_rescue_assets && function_exists('is_product') && is_product()) {
        $needs_site_rescue_assets = true;
    }
    if (!$needs_site_rescue_assets && is_singular()) {
        $checkup_post = get_queried_object();
        if ($checkup_post instanceof WP_Post) {
            if (has_shortcode((string) $checkup_post->post_content, 'hireai_checkup')) {
                $needs_site_rescue_assets = true;
            } else {
                // Elementor 把内容存在 _elementor_data，post_content 里看不到短码
                $elementor_data = get_post_meta($checkup_post->ID, '_elementor_data', true);
                if (is_string($elementor_data) && strpos($elementor_data, 'hireai_checkup') !== false) {
                    $needs_site_rescue_assets = true;
                }
            }
        }
    }
    if ($needs_site_rescue_assets) {
        wp_enqueue_style(
            'hireaipeople-site-rescue',
            get_stylesheet_directory_uri() . '/assets/css/site-rescue.css',
            ['hireaipeople-style'],
            $ver('/assets/css/site-rescue.css')
        );
        wp_enqueue_script(
            'hireaipeople-site-rescue',
            get_stylesheet_directory_uri() . '/assets/js/site-rescue.js',
            [],
            $ver('/assets/js/site-rescue.js'),
            true
        );
        wp_script_add_data('hireaipeople-site-rescue', 'strategy', 'defer');
    }
});

/**
 * v3.14.29 — WooCommerce 资源条件加载。
 *
 * 首页/内容页不需要 WC 的布局与购物车脚本。主题页头/页脚没有 mini-cart
 * （只有「我的账户」文本链接），因此 wc-cart-fragments 也可以安全移除。
 * 商品、商品分类、购物车、结账、账户、商店页保持原样。
 */
function hireai_is_woocommerce_context() {
    if (!function_exists('is_woocommerce')) {
        return false;
    }
    if (is_woocommerce() || is_cart() || is_checkout() || is_account_page()) {
        return true;
    }
    if (function_exists('is_product') && is_product()) {
        return true;
    }
    if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url()) {
        return true;
    }
    return false;
}

add_action('wp_enqueue_scripts', function () {
    if (hireai_is_woocommerce_context()) {
        return;
    }

    $styles = [
        'woocommerce-layout',
        'woocommerce-smallscreen',
        'woocommerce-general',
        'woocommerce-inline',
        'partial-payment-blocks-integration-css',
    ];
    foreach ($styles as $handle) {
        wp_dequeue_style($handle);
    }

    $scripts = [
        'wc-add-to-cart',
        'wc-cart-fragments',
        'woocommerce',
        'wc-order-attribution',
        'sourcebuster-js',
        'js-cookie',
    ];
    foreach ($scripts as $handle) {
        wp_dequeue_script($handle);
    }
}, 99);

// Speed pass 2026-12-30: 站点正文无 emoji，停止加载 wp-emoji 探测脚本与样式。
add_action('init', function () {
    if (is_admin()) {
        return;
    }
    remove_action('wp_head', 'print_emoji_detection_script', 7);
    remove_action('wp_print_styles', 'print_emoji_styles');
    remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
    add_filter('emoji_svg_url', '__return_false');
});

/* -------------------------------------------------------------------------
 * 2. 主题支持 + 导航菜单
 * ---------------------------------------------------------------------- */
add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption']);
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');
    add_theme_support('automatic-feed-links');

    // WooCommerce 支持
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-zoom');
    add_theme_support('wc-product-gallery-slider');
    add_theme_support('wc-product-gallery-lightbox');

    // 卡片裁剪尺寸（4:3）
    add_image_size('hireai-card', 900, 675, true);
    add_image_size('hireai-wide', 1440, 640, true);

    // 导航菜单
    register_nav_menus([
        'primary' => '主导航',
        'footer'  => '页脚导航',
    ]);
});

/* -------------------------------------------------------------------------
 * 3. 分页函数（paginate_links 奢华风格）
 *    说明：FAQ 以「文章」形式发布（category=faq），分组用 ACF 字段 faq_group。
 * ---------------------------------------------------------------------- */
function hireai_pagination($total = 0, $current = 0) {
    if ($total <= 1) {
        return;
    }
    if (!$current) {
        $current = max(1, get_query_var('paged'));
    }
    $suffix = hireai_lang_suffix();
    $prev   = ($suffix === '_en') ? 'Prev' : '上一页';
    $next   = ($suffix === '_en') ? 'Next' : '下一页';
    $big    = 999999999;

    $links = paginate_links([
        'base'      => str_replace($big, '%#%', esc_url(get_pagenum_link($big))),
        'format'    => '?paged=%#%',
        'current'   => $current,
        'total'     => $total,
        'prev_text' => '← ' . $prev,
        'next_text' => $next . ' →',
        'type'      => 'list',
    ]);

    if ($links) {
        echo '<nav class="hireai-pagination" role="navigation" aria-label="pagination">' . wp_kses_post($links) . '</nav>';
    }
}

/* -------------------------------------------------------------------------
 * 5. 导航回退（未设置菜单时按固定顺序输出六个页面）
 * ---------------------------------------------------------------------- */
function hireai_fallback_nav() {
    $lang_suffix = hireai_lang_suffix();
    $is_en       = ($lang_suffix === '_en');
    /* ★ v3.5.5 全 6 项菜单双语 fallback（参考 footer 模式 + hireai_field_lang 后台可编辑） */
    $items       = [
        ['slug' => '',             'zh' => '首页',         'en' => 'Home'],
        ['slug' => 'ai-employees', 'zh' => 'AI 数字员工',  'en' => 'AI Employees'],
        ['slug' => 'ai-solutions', 'zh' => 'AI 解决方案商城',  'en' => 'AI Solutions'],
        ['slug' => 'cases-insights','zh' => '案例与洞察',   'en' => 'Cases & Insights'],
        ['slug' => 'faq',          'zh' => '常见问题',     'en' => 'FAQ'],
        ['slug' => 'contact',      'zh' => '联系我们',     'en' => 'Contact'],
    ];
    $current_url = trailingslashit(esc_url(home_url(add_query_arg([], $GLOBALS['wp']->request))));
    echo '<ul class="hai-header__nav-list">';
    foreach ($items as $item) {
        /* 后台可编辑：ACF nav_item_{slug}_label 双语字段（option），无则 fallback 内置 zh/en */
        $acf_field = 'nav_item_' . ($item['slug'] === '' ? 'home' : $item['slug']) . '_label';
        $fallback_label = $is_en ? $item['en'] : $item['zh'];
        $acf_label = function_exists('hireai_field_lang')
            ? hireai_field_lang($acf_field, $is_en ? 'en' : 'zh', $fallback_label, 'option')
            : $fallback_label;

        if ($item['slug'] === '') {
            $url   = hireai_localized_url(home_url('/'));
            $label = $acf_label;
            $is_current = (home_url('/') === $current_url) || (is_front_page());
        } else {
            $page = get_page_by_path($item['slug']);
            if (!$page) {
                continue;
            }
            $url   = hireai_localized_url(get_permalink($page));
            /* 优先 ACF 标签；空时回退页面标题（兼容 Polylang 多语翻译） */
            $label = $acf_label !== '' ? $acf_label : get_the_title($page);
            $is_current = (trailingslashit($url) === $current_url);
        }
        $class = $is_current ? 'menu-item current-menu-item' : 'menu-item';
        echo '<li class="' . esc_attr($class) . '"><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }
    echo '</ul>';
}

/**
 * v3.5.7：主导航已由 WordPress 菜单初始化时，覆盖其菜单标题。
 *
 * 未创建主菜单时，hireai_fallback_nav() 仍负责六项双语回退；已创建
 * 主菜单时，WordPress 会走 Walker 输出，fallback_cb 不会执行。通过
 * nav_menu_item_title 过滤可在保留后台菜单管理能力的同时，继续使用
 * site options 中六个 nav_item_*_label 双语 ACF 字段。
 */
function hireai_bilingual_nav_title($title, $item, $args = null, $depth = 0) {
    $theme_location = is_object($args) && isset($args->theme_location)
        ? (string) $args->theme_location
        : '';

    if ($theme_location !== 'primary' || !is_object($item)) {
        return $title;
    }

    $object_id = isset($item->object_id) ? (int) $item->object_id : 0;
    $post      = function_exists('get_post') ? get_post($object_id) : null;
    if (!$post || !isset($post->post_type) || $post->post_type !== 'page' || empty($post->post_name)) {
        return $title;
    }

    $field = 'nav_item_' . $post->post_name . '_label';
    $lang  = function_exists('hireai_lang_suffix') && hireai_lang_suffix() === '_en' ? 'en' : 'zh';

    return function_exists('hireai_field_lang')
        ? hireai_field_lang($field, $lang, (string) $title, 'option')
        : (string) $title;
}

add_filter('nav_menu_item_title', 'hireai_bilingual_nav_title', 10, 4);

function hireai_fallback_footer_nav() {
    $slugs = ['privacy-policy', 'terms', 'refund-policy', 'legal'];
    echo '<ul class="footer-menu">';
    foreach ($slugs as $slug) {
        $page = get_page_by_path($slug);
        if (!$page) {
            continue;
        }
        echo '<li><a href="' . esc_url(hireai_localized_url(get_permalink($page))) . '">' . esc_html(get_the_title($page)) . '</a></li>';
    }
    echo '</ul>';
}

/**
 * Footer "Invite & Earn" link.
 *
 * The default URL is built from home_url() + language prefix so the two
 * physical language sites always land on their own contact page anchor.
 * ACF may override either language independently; saved values are used as-is
 * to avoid a second localization pass changing an explicit /zh/ or /en/ path.
 */
function hireai_footer_invite_url($lang = null) {
    $lang = in_array($lang, ['zh', 'en'], true)
        ? $lang
        : (function_exists('hireai_current_lang') ? hireai_current_lang() : 'zh');

    if (function_exists('get_field')) {
        $saved = get_field('footer_invite_url_' . $lang, 'option');
        if (is_string($saved) && trim($saved) !== '') {
            return trim($saved);
        }
    }

    return home_url('/' . $lang . '/contact/#invite-earn');
}

function hireai_footer_invite_label($lang = null) {
    $lang = in_array($lang, ['zh', 'en'], true)
        ? $lang
        : (function_exists('hireai_current_lang') ? hireai_current_lang() : 'zh');

    if (function_exists('get_field')) {
        $saved = get_field('footer_invite_label_' . $lang, 'option');
        if (is_string($saved) && trim($saved) !== '') {
            return trim($saved);
        }
    }

    return $lang === 'en' ? 'Invite & Earn' : '邀约礼遇';
}

function hireai_footer_invite_url_key($url) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }

    $parts = function_exists('wp_parse_url') ? wp_parse_url($url) : parse_url($url);
    if (!is_array($parts)) {
        return '';
    }

    $path = isset($parts['path']) ? (string) $parts['path'] : '/';
    $path = preg_replace('#^/(zh|en)(?=/|$)#i', '', $path);
    $path = '/' . trim((string) $path, '/');
    if ($path === '/') {
        $path = '';
    }

    $fragment = isset($parts['fragment']) && $parts['fragment'] !== ''
        ? '#' . strtolower((string) $parts['fragment'])
        : '';

    return strtolower($path) . $fragment;
}

/**
 * Append the invite link to a custom footer menu, but never duplicate an
 * existing invite URL. This keeps the default item visible for sites whose
 * footer menu was customized before v3.14.11.
 */
function hireai_footer_menu_add_invite($items, $args = null) {
    if (!is_array($items) || !is_object($args) || ($args->theme_location ?? '') !== 'footer') {
        return $items;
    }

    $url = hireai_footer_invite_url();
    $key = hireai_footer_invite_url_key($url);
    if ($key === '') {
        return $items;
    }

    foreach ($items as $item) {
        if (is_object($item) && isset($item->url) && hireai_footer_invite_url_key($item->url) === $key) {
            return $items;
        }
    }

    $items[] = (object) [
        'ID'                    => 0,
        'db_id'                 => 0,
        'menu_item_parent'      => 0,
        'object_id'             => 0,
        'object'                => 'custom',
        'type'                  => 'custom',
        'type_label'            => 'Custom Link',
        'title'                 => hireai_footer_invite_label(),
        'url'                   => $url,
        'target'                => '',
        'attr_title'            => '',
        'description'           => '',
        'classes'               => ['menu-item', 'menu-item-type-custom', 'menu-item-object-custom'],
        'xfn'                   => '',
        'status'                => 'publish',
        'menu_order'            => 9999,
        'current'               => false,
        'current_item_ancestor' => false,
        'current_item_parent'   => false,
        'hireai_skip_localize'  => true,
    ];

    return $items;
}
add_filter('wp_nav_menu_objects', 'hireai_footer_menu_add_invite', 30, 2);

/* -------------------------------------------------------------------------
 * 6. Customizer：Logo + 页脚文字（get_theme_mod 兜底）
 * ---------------------------------------------------------------------- */
add_action('customize_register', function ($wp_customize) {
    $wp_customize->add_setting('site_logo', ['default' => '', 'sanitize_callback' => 'esc_url_raw']);
    $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, 'site_logo', [
        'label'   => 'Logo 图片（默认 images/logo.png）',
        'section' => 'title_tagline',
    ]));

    $wp_customize->add_setting('site_logo_height', ['default' => '46', 'sanitize_callback' => 'absint']);
    $wp_customize->add_control('site_logo_height', [
        'label'   => 'Logo 高度（px）',
        'section' => 'title_tagline',
        'type'    => 'number',
    ]);

    $wp_customize->add_setting('footer_copyright_zh', ['default' => '', 'sanitize_callback' => 'wp_kses_post']);
    $wp_customize->add_control('footer_copyright_zh', [
        'label'   => '页脚版权（中文）',
        'section' => 'title_tagline',
    ]);

    $wp_customize->add_setting('footer_copyright_en', ['default' => '', 'sanitize_callback' => 'wp_kses_post']);
    $wp_customize->add_control('footer_copyright_en', [
        'label'   => '页脚版权（EN）',
        'section' => 'title_tagline',
    ]);
});

/* -------------------------------------------------------------------------
 * 7. 联系表单处理（admin-post.php，nonce 验证 + wp_mail）
 * ---------------------------------------------------------------------- */
add_action('admin_post_hireai_contact', 'hireai_handle_contact');
add_action('admin_post_nopriv_hireai_contact', 'hireai_handle_contact');

function hireai_handle_contact() {
    $lang_suffix = hireai_lang_suffix();
    $page_id     = hireai_contact_page_id();
    $redirect    = wp_get_referer() ? hireai_localized_url(wp_get_referer()) : hireai_localized_url(home_url('/'));

    // nonce 验证
    if (!isset($_POST['hireai_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hireai_nonce'])), 'hireai_contact')) {
        wp_safe_redirect(add_query_arg('sent', 'error', $redirect));
        exit;
    }

    // honeypot 蜜罐：正常用户不会填写
    if (!empty($_POST['website'])) {
        wp_safe_redirect(add_query_arg('sent', 'success', $redirect));
        exit;
    }

    $name    = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $company = isset($_POST['company']) ? sanitize_text_field(wp_unslash($_POST['company'])) : '';
    $email   = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
    /* v3.7.5: 表单里的电话/微信一并收集进邮件正文 */
    $phone   = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
    $wechat  = isset($_POST['wechat']) ? sanitize_text_field(wp_unslash($_POST['wechat'])) : '';
    $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';

    if ($name === '' || !is_email($email) || $message === '') {
        wp_safe_redirect(add_query_arg('sent', 'invalid', $redirect));
        exit;
    }

    $to = site_field('contact_email' . $lang_suffix, get_option('admin_email'), $page_id);
    if (!is_email($to)) {
        $to = get_option('admin_email');
    }

    $subject = sprintf('【聘AI】新的咨询：%s', $name);
    $body    = "姓名 / Name: {$name}\n";
    if ($company !== '') {
        $body .= "公司 / Company: {$company}\n";
    }
    $body   .= "邮箱 / Email: {$email}\n";
    if ($phone !== '') {
        $body .= "电话 / Phone: {$phone}\n";
    }
    if ($wechat !== '') {
        $body .= "微信 / WeChat: {$wechat}\n";
    }
    $body   .= "------------------------------------\n";
    $body   .= wp_strip_all_tags($message) . "\n";
    $headers = ['Reply-To: ' . $email];

    $sent = wp_mail($to, $subject, $body, $headers);
    wp_safe_redirect(add_query_arg('sent', $sent ? 'success' : 'error', $redirect));
    exit;
}

/* -------------------------------------------------------------------------
 * 8. 摘要长度
 * ---------------------------------------------------------------------- */
add_filter('excerpt_length', function () {
    return 32;
});

add_filter('excerpt_more', function () {
    return '…';
});

/* -------------------------------------------------------------------------
 * 9.0 hireai_make_bilingual_group — 双语字段组构造器（v3.7.2 顶层化）
 *
 *   历史：原本是 add_action('acf/init') 内的 $hireai_make_group 闭包。
 *   问题：Sasha 站点（Polylang + ACF Free）下，acf/init hook 在主题加载阶段
 *         未及时触发，导致 6 个核心 group（首页 Hero/Modules、案例/洞察 meta、
 *         案例&洞察页）在 WP 后台完全看不到。
 *   修复：把闭包逻辑提到顶层（function hireai_make_bilingual_group），
 *         并把这 6 个 group 改为「直接同步注册」(AllScented 模式)，
 *         仅用 function_exists('acf_add_local_field_group') 单层兜底，
 *         不依赖 acf/init hook。
 *
 *   保留：闭包逻辑不变 → 字段 key/name 与 v3.7.1 完全一致，
 *         front-page.php / single.php / page-cases-insights.php 无需改动。
 * ---------------------------------------------------------------------- */
if (!function_exists('hireai_make_bilingual_group')) {
    function hireai_make_bilingual_group($key, $title, $fields, $location) {
        $out = [];
        $out[] = ['key' => $key . '_tab_zh', 'label' => '中文内容', 'type' => 'tab'];

        foreach ($fields as $f) {
            $fld = [
                'key'           => $key . '_' . str_replace(' ', '_', $f['name']) . '_zh',
                'label'         => isset($f['label_zh']) ? $f['label_zh'] : $f['label'],
                'name'          => $f['name'] . '_zh',
                'type'          => $f['type'],
                'default_value' => isset($f['zh']) ? $f['zh'] : '',
            ];
            if (!empty($f['extra'])) {
                $fld = array_merge($fld, $f['extra']);
            }
            $out[] = $fld;
        }

        $out[] = ['key' => $key . '_tab_en', 'label' => 'English Content', 'type' => 'tab'];

        foreach ($fields as $f) {
            $fld = [
                'key'           => $key . '_' . str_replace(' ', '_', $f['name']) . '_en',
                'label'         => isset($f['label_en']) ? $f['label_en'] : $f['label'],
                'name'          => $f['name'] . '_en',
                'type'          => $f['type'],
                'default_value' => isset($f['en']) ? $f['en'] : '',
            ];
            if (!empty($f['extra'])) {
                $fld = array_merge($fld, $f['extra']);
            }
            $out[] = $fld;
        }

        return [
            'key'      => $key,
            'title'    => $title,
            'fields'   => $out,
            'location' => $location,
        ];
    }
}

/* -------------------------------------------------------------------------
 * 9.1 v3.7.3 ACF 6.x 兼容注册（add_action('acf/init') 回调 + function_exists 双保险）
 *    - v3.7.2 顶层 if 守卫在 ACF 6.x 下永远 false（acf_add_local_field_group 延迟到 acf/init 注册）
 *    - v3.7.3 把整段代码包成 add_action('acf/init', ...) 回调，确保 ACF 函数就绪后再注册
 *    - 保留 hireai_make_bilingual_group() 函数定义（line 1607 顶层），避免循环依赖
 *    - 字段 key/name 仍由 hireai_make_bilingual_group 生成 → 与 v3.7.1/v3.7.2 完全一致
 *    - location 用 AllScented 同款 4 条 OR 规则（page_type + page_template + page=home + page=front-page）
 * ---------------------------------------------------------------------- */
add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    /* ---- 共享 location（首页 4 条 OR 规则，对齐 AllScented） ---- */
    $hireai_front_loc = array(
        array(array('param' => 'page_type', 'operator' => '==', 'value' => 'front_page')),
        array(array('param' => 'page_template', 'operator' => '==', 'value' => 'front-page.php')),
        array(array('param' => 'page', 'operator' => '==', 'value' => 'home')),
        array(array('param' => 'page', 'operator' => '==', 'value' => 'front-page')),
    );

    /* ---- 1/2. 首页 Hero + 各模块：v3.7.5 起已合并进第二个 acf/init 回调里的
     *   group_front_page_v375（首页唯一一套双语字段组）。
     *   原因：group_front_hero / group_front_modules / group_frontpage_v360 三套组
     *   同页并存、字段名互相竞争，前台渲染链"v360 非空则旧字段永远不看"，
     *   造成"后台改了 A 处、前台显示 B 处 / 改了不生效"。
     *   字段名与已填数据全部保留（同名 post meta 兼容），见合并组注释。 ---- */

    /* ---- 3. 案例文章 ACF：category=cases 文章的卡片覆盖字段 ---- */
    acf_add_local_field_group(hireai_make_bilingual_group('group_case_meta', '案例 — 卡片', [
        ['name' => 'case_kicker', 'label' => '案例卡片 · kicker（覆盖）', 'type' => 'text', 'zh' => '', 'en' => ''],
        ['name' => 'case_badge',  'label' => '案例卡片 · badge（覆盖）', 'type' => 'text', 'zh' => '', 'en' => ''],
        ['name' => 'case_subtitle', 'label' => '案例卡片 · 副标题（覆盖 excerpt）', 'type' => 'textarea', 'zh' => '', 'en' => '', 'extra' => ['rows' => 2]],
        ['name' => 'case_cover_image', 'label' => '案例 · 封面图片（覆盖 WP 特色图，空白则回退 featured image）', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'array', 'preview_size' => 'medium']],
    ], array(
        array(array('param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:cases')),
    )));

    /* ---- 4. 洞察文章 ACF：category=insights 文章的卡片覆盖字段 ---- */
    acf_add_local_field_group(hireai_make_bilingual_group('group_insight_meta', '洞察 — 卡片', [
        ['name' => 'insight_cat',      'label' => '洞察 · 分类标签（覆盖）', 'type' => 'text', 'zh' => '', 'en' => ''],
        ['name' => 'insight_read_time', 'label' => '洞察 · 阅读时长（覆盖）', 'type' => 'text', 'zh' => '', 'en' => ''],
        ['name' => 'insight_subtitle', 'label' => '洞察卡片 · 副标题（覆盖 excerpt）', 'type' => 'textarea', 'zh' => '', 'en' => '', 'extra' => ['rows' => 2]],
        ['name' => 'insight_cover_image', 'label' => '洞察 · 封面图片（覆盖 WP 特色图，空白则回退 featured image）', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'array', 'preview_size' => 'medium']],
    ], array(
        array(array('param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:insights')),
    )));

    /* ---- 4b. 案例 / 洞察 · 场景（v3.12.0，多选 checkbox，中英共用） ---- */
    acf_add_local_field_group([
        'key'      => 'group_case_scene_meta',
        'title'    => '案例 & 洞察 — 场景',
        'fields'   => [
            [
                'key'           => 'field_case_scene',
                'label'         => '关联场景（可多选，用于案例&洞察页「按场景」筛选）',
                'name'          => 'case_scene',
                'type'          => 'checkbox',
                'instructions'  => '可勾选多个场景；一篇文章命中任意一个被筛选场景都会出现。留空表示暂未归档，只在「全部场景」中出现。场景文案由主题固定，不需要在此维护。',
                'choices'       => [
                    'brand-marketing' => '品牌与营销 / Brand & Marketing',
                    'web-ecommerce'   => '网站与电商 / Web & E-commerce',
                    'visual-design'   => '视觉设计创意 / Visual & Creative',
                    'copy-video'      => '文案内容与视频 / Copy, Content & Video',
                    'pr-compliance'   => '公关与合规 / PR & Compliance',
                    'other'           => '其他 / Other',
                ],
                'return_format' => 'value',
                'layout'        => 'vertical',
            ],
        ],
        'location' => [
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:cases'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:insights'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:cases-en'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:insights-en'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:案例'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:洞察'],
            ],
        ],
    ]);

    /* ---- 4c. 文章 · 首页展示（案例 / 洞察按分类自动路由，v3.14.33） ---- */
    acf_add_local_field_group([
        'key'      => 'group_case_home_fields',
        'title'    => '文章 — 首页展示（案例 / 洞察）',
        'fields'   => [
            [
                'key'           => 'field_case_on_home',
                'label'         => '首页展示（按分类自动分配）',
                'name'          => 'case_on_home',
                'type'          => 'true_false',
                'instructions'  => '开启后按文章分类自动进入首页对应位置：案例类文章 → 上方 1 大 2 小案例位；洞察类文章 → 下方洞察一排（最多 3 条）。排序数字越小越靠前。',
                'default_value' => 0,
                'ui'            => 1,
                'ui_on_text'    => '是',
                'ui_off_text'   => '否',
            ],
            [
                'key'           => 'field_case_home_order',
                'label'         => '首页排序（数字越小越靠前）',
                'name'          => 'case_home_order',
                'type'          => 'number',
                'instructions'  => '同一分类内按此数字升序进入首页：案例最多取 3 篇（1 大 2 小）；洞察最多取 3 篇（下方一排）。未开启「首页展示」时不参与排序。',
                'default_value' => 10,
                'min'           => 1,
                'step'          => 1,
            ],
            [
                'key'   => 'field_case_home_title_zh',
                'label' => '首页标题 · 中文',
                'name'  => 'case_home_title_zh',
                'type'  => 'text',
                'instructions' => '已弃用：卡片标题沿用文章标题',
            ],
            [
                'key'   => 'field_case_home_title_en',
                'label' => '首页标题 · 英文',
                'name'  => 'case_home_title_en',
                'type'  => 'text',
                'instructions' => '已弃用：卡片标题沿用文章标题',
            ],
            [
                'key'   => 'field_case_home_desc_zh',
                'label' => '首页描述 · 中文',
                'name'  => 'case_home_desc_zh',
                'type'  => 'textarea',
                'rows'  => 2,
            ],
            [
                'key'   => 'field_case_home_desc_en',
                'label' => '首页描述 · 英文',
                'name'  => 'case_home_desc_en',
                'type'  => 'textarea',
                'rows'  => 2,
            ],
        ],
        'location' => [
            [
                ['param' => 'post_type', 'operator' => '==', 'value' => 'post'],
            ],
        ],
        'menu_order'            => 11,
        'position'              => 'normal',
        'style'                 => 'default',
        'label_placement'       => 'top',
        'instruction_placement' => 'label',
    ]);

    /* ---- 案例/洞察详情页 Hero 封面图开关 ---- */
    acf_add_local_field_group([
        'key'      => 'group_single_hero_visibility',
        'title'    => '详情页 — Hero 封面图',
        'fields'   => [
            [
                'key'           => 'field_show_hero_image',
                'label'         => '显示 Hero 封面图',
                'name'          => 'show_hero_image',
                'type'          => 'true_false',
                'instructions'  => '关闭后强制隐藏正文上方的特色图；未设置时默认显示，并继续沿用正文重复图自动隐藏规则。',
                'default_value' => 1,
                'ui'            => 1,
                'ui_on_text'    => '显示',
                'ui_off_text'   => '隐藏',
            ],
        ],
        'location' => [
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:cases'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:insights'],
            ],
        ],
    ]);

/* ---- 5. 案例 & 洞察页（v3.7.4 重写：AllScented 模式直接注册，去 hireai_make_bilingual_group 闭包）
     *    历史：v3.7.3 用 hireai_make_bilingual_group() 闭包，对已带 _zh 后缀的字段（如 ci_hero_h1_pre_zh）
     *          会自动追加 _zh，最终注册成带双后缀的 field name。源码里难看清字段对应关系。
     *    修复：直接展开成两层 Tab（zh + en），每个字段 name 严格按 page 实际读取的格式（带单后缀 _zh / _en）。
     *          AllScented 模式 + acf/init hook 包裹（ACF 6.x 兼容）。
     * ---------------------------------------------------------------------- */
    acf_add_local_field_group(array(
        'key'    => 'group_page_cases_insights',
        'title'  => '案例 & 洞察页',
        'fields' => array(

            /* === 中文 Tab === */
            array('key' => 'group_page_cases_insights_tab_zh', 'label' => '中文内容', 'type' => 'tab'),

            /* v3.7.6: 删除旧版布局遗留的 14 个死字段（hero_*、cases_*、insights_* 页眉与区块头、
             *   card_cta_text）—— 杂志版模板从未渲染它们，后台填了不生效，是"对不上"的主要来源。
             *   前台实际渲染的是下方 ci_* 字段（页眉/案例/洞察/咨询全部走 ci_* 前缀）。 */
            array('key' => 'field_ci_note_zh', 'label' => '使用说明', 'name' => '', 'type' => 'message',
                  'message' => '案例区/洞察区的卡片优先显示真实的「案例/洞察」文章；下方 CI · 兜底字段仅在对应文章数量不足时补位显示。',
                  'esc_html' => true),

            /* CI archive（v3.5.5 引入：页眉 + h1 + 副文） */
            array('key' => 'field_ci_hero_kicker_zh',       'label' => 'CI · Hero 眉题',           'name' => 'ci_hero_kicker_zh',       'type' => 'text',     'default_value' => '见证真实商业增长'),
            array('key' => 'field_ci_hero_h1_pre_zh',      'label' => 'CI · Hero h1 前缀',        'name' => 'ci_hero_h1_pre_zh',      'type' => 'text',     'default_value' => '实战沉淀，'),
            array('key' => 'field_ci_hero_h1_em_zh',       'label' => 'CI · Hero h1 em',          'name' => 'ci_hero_h1_em_zh',       'type' => 'text',     'default_value' => '前沿洞察'),
            array('key' => 'field_ci_hero_p_zh',           'label' => 'CI · Hero 副文',           'name' => 'ci_hero_p_zh',           'type' => 'textarea', 'default_value' => '探索AI重塑业务流的标杆实践与深度思考',                                  'rows' => 2),
            array('key' => 'field_ci_sec_h2_zh',           'label' => 'CI · 案例区 h2',           'name' => 'ci_sec_h2_zh',           'type' => 'text',     'default_value' => '卓越案例'),

            /* 案例 1-4（badge / title / desc / image） */
            array('key' => 'field_ci_case1_badge_zh',      'label' => 'CI · 案例 1 徽章',         'name' => 'ci_case1_badge_zh',      'type' => 'text',     'default_value' => '+42% 留存'),
            array('key' => 'field_ci_case1_title_zh',      'label' => 'CI · 案例 1 标题',         'name' => 'ci_case1_title_zh',      'type' => 'text',     'default_value' => '数字礼宾：高定精品馆'),
            array('key' => 'field_ci_case1_desc_zh',       'label' => 'CI · 案例 1 描述',         'name' => 'ci_case1_desc_zh',       'type' => 'textarea', 'default_value' => '为高净值客户打造超写实数字人，引领其在元宇宙私密展厅中探索收藏系列。', 'rows' => 2),
            array('key' => 'field_ci_case1_image_zh',      'label' => 'CI · 案例 1 图片',         'name' => 'ci_case1_image_zh',      'type' => 'image',    'default_value' => '', 'return_format' => 'url', 'preview_size' => 'medium'),

            array('key' => 'field_ci_case2_badge_zh',      'label' => 'CI · 案例 2 徽章',         'name' => 'ci_case2_badge_zh',      'type' => 'text',     'default_value' => 'AI 艺术整合'),
            array('key' => 'field_ci_case2_title_zh',      'label' => 'CI · 案例 2 标题',         'name' => 'ci_case2_title_zh',      'type' => 'text',     'default_value' => 'Lumina NFT 系列'),
            array('key' => 'field_ci_case2_desc_zh',       'label' => 'CI · 案例 2 描述',         'name' => 'ci_case2_desc_zh',       'type' => 'textarea', 'default_value' => '独家 IP 合作，将生成算法与传统工艺融合。',                          'rows' => 2),
            array('key' => 'field_ci_case2_image_zh',      'label' => 'CI · 案例 2 图片',         'name' => 'ci_case2_image_zh',      'type' => 'image',    'default_value' => '', 'return_format' => 'url', 'preview_size' => 'medium'),

            array('key' => 'field_ci_case3_badge_zh',      'label' => 'CI · 案例 3 徽章',         'name' => 'ci_case3_badge_zh',      'type' => 'text',     'default_value' => '3.4 倍转化'),
            array('key' => 'field_ci_case3_title_zh',      'label' => 'CI · 案例 3 标题',         'name' => 'ci_case3_title_zh',      'type' => 'text',     'default_value' => '电商进化论'),
            array('key' => 'field_ci_case3_desc_zh',       'label' => 'CI · 案例 3 描述',         'name' => 'ci_case3_desc_zh',       'type' => 'textarea', 'default_value' => '将浏览转化为沉浸式策展体验。',                                    'rows' => 2),
            array('key' => 'field_ci_case3_image_zh',      'label' => 'CI · 案例 3 图片',         'name' => 'ci_case3_image_zh',      'type' => 'image',    'default_value' => '', 'return_format' => 'url', 'preview_size' => 'medium'),

            array('key' => 'field_ci_case4_badge_zh',      'label' => 'CI · 案例 4 徽章',         'name' => 'ci_case4_badge_zh',      'type' => 'text',     'default_value' => 'IP 保护 100%'),
            array('key' => 'field_ci_case4_title_zh',      'label' => 'CI · 案例 4 标题',         'name' => 'ci_case4_title_zh',      'type' => 'text',     'default_value' => '数字 IP 金库'),
            array('key' => 'field_ci_case4_desc_zh',       'label' => 'CI · 案例 4 描述',         'name' => 'ci_case4_desc_zh',       'type' => 'textarea', 'default_value' => 'AI 集成奢侈房产的全球 PR 审计与声誉管理。',                          'rows' => 2),
            array('key' => 'field_ci_case4_image_zh',      'label' => 'CI · 案例 4 图片',         'name' => 'ci_case4_image_zh',      'type' => 'image',    'default_value' => '', 'return_format' => 'url', 'preview_size' => 'medium'),

            /* 洞察区 h2 + 副标题 */
            array('key' => 'field_ci_insights_h2_zh',       'label' => 'CI · 洞察区 h2',           'name' => 'ci_insights_h2_zh',       'type' => 'text', 'default_value' => '前沿洞察'),
            array('key' => 'field_ci_insights_subtitle_zh', 'label' => 'CI · 洞察区副标题',       'name' => 'ci_insights_subtitle_zh', 'type' => 'text', 'default_value' => '行业洞察与思想领导力'),

            /* 文章 1-3（cat / title_pre / title_em / title_post / desc / rt） */
            array('key' => 'field_ci_art1_cat_zh',         'label' => 'CI · 文章 1 分类',         'name' => 'ci_art1_cat_zh',         'type' => 'text',     'default_value' => 'Aesthetics'),
            array('key' => 'field_ci_art1_title_pre_zh',   'label' => 'CI · 文章 1 标题前缀',     'name' => 'ci_art1_title_pre_zh',   'type' => 'text',     'default_value' => '机器中的幽灵：'),
            array('key' => 'field_ci_art1_title_em_zh',    'label' => 'CI · 文章 1 标题 em',      'name' => 'ci_art1_title_em_zh',    'type' => 'text',     'default_value' => '定义'),
            array('key' => 'field_ci_art1_title_post_zh',  'label' => 'CI · 文章 1 标题后缀',     'name' => 'ci_art1_title_post_zh',  'type' => 'text',     'default_value' => ' AI 之美'),
            array('key' => 'field_ci_art1_desc_zh',        'label' => 'CI · 文章 1 描述',         'name' => 'ci_art1_desc_zh',        'type' => 'textarea', 'default_value' => '为何传统品牌正走向超风格化的数字表达。',                            'rows' => 2),
            array('key' => 'field_ci_art1_rt_zh',          'label' => 'CI · 文章 1 阅读时长',     'name' => 'ci_art1_rt_zh',          'type' => 'text',     'default_value' => '8 分钟阅读'),

            array('key' => 'field_ci_art2_cat_zh',         'label' => 'CI · 文章 2 分类',         'name' => 'ci_art2_cat_zh',         'type' => 'text',     'default_value' => 'Technology'),
            array('key' => 'field_ci_art2_title_pre_zh',   'label' => 'CI · 文章 2 标题前缀',     'name' => 'ci_art2_title_pre_zh',   'type' => 'text',     'default_value' => '神经网络与丝绸：'),
            array('key' => 'field_ci_art2_title_em_zh',    'label' => 'CI · 文章 2 标题 em',      'name' => 'ci_art2_title_em_zh',    'type' => 'text',     'default_value' => '未来'),
            array('key' => 'field_ci_art2_title_post_zh',  'label' => 'CI · 文章 2 标题后缀',     'name' => 'ci_art2_title_post_zh',  'type' => 'text',     'default_value' => ' 服务的织物'),
            array('key' => 'field_ci_art2_desc_zh',        'label' => 'CI · 文章 2 描述',         'name' => 'ci_art2_desc_zh',        'type' => 'textarea', 'default_value' => '在不失去专属触感的前提下扩展个性化关怀。',                          'rows' => 2),
            array('key' => 'field_ci_art2_rt_zh',          'label' => 'CI · 文章 2 阅读时长',     'name' => 'ci_art2_rt_zh',          'type' => 'text',     'default_value' => '12 分钟阅读'),

            array('key' => 'field_ci_art3_cat_zh',         'label' => 'CI · 文章 3 分类',         'name' => 'ci_art3_cat_zh',         'type' => 'text',     'default_value' => 'Strategy'),
            array('key' => 'field_ci_art3_title_pre_zh',   'label' => 'CI · 文章 3 标题前缀',     'name' => 'ci_art3_title_pre_zh',   'type' => 'text',     'default_value' => '新白手套：'),
            array('key' => 'field_ci_art3_title_em_zh',    'label' => 'CI · 文章 3 标题 em',      'name' => 'ci_art3_title_em_zh',    'type' => 'text',     'default_value' => 'AI'),
            array('key' => 'field_ci_art3_title_post_zh',  'label' => 'CI · 文章 3 标题后缀',     'name' => 'ci_art3_title_post_zh',  'type' => 'text',     'default_value' => ' 作为终极礼宾'),
            array('key' => 'field_ci_art3_desc_zh',        'label' => 'CI · 文章 3 描述',         'name' => 'ci_art3_desc_zh',        'type' => 'textarea', 'default_value' => '审视自动化高端体验时代中忠诚度的演变。',                            'rows' => 2),
            array('key' => 'field_ci_art3_rt_zh',          'label' => 'CI · 文章 3 阅读时长',     'name' => 'ci_art3_rt_zh',          'type' => 'text',     'default_value' => '6 分钟阅读'),

            /* 咨询区 */
            array('key' => 'field_ci_consult_kicker_zh',   'label' => 'CI · 咨询区眉题',         'name' => 'ci_consult_kicker_zh',   'type' => 'text',     'default_value' => '真实实践，持续探索'),
            array('key' => 'field_ci_consult_h2_zh',       'label' => 'CI · 咨询区 h2',           'name' => 'ci_consult_h2_zh',       'type' => 'text',     'default_value' => '看见 AI 创造的真实价值'),
            array('key' => 'field_ci_consult_p_zh',        'label' => 'CI · 咨询区副文',         'name' => 'ci_consult_p_zh',        'type' => 'textarea', 'default_value' => '从实际合作案例到行业趋势洞察，探索 AI 与专业经验结合的更多可能',                    'rows' => 2),
            array('key' => 'field_ci_consult_btn_zh',      'label' => 'CI · 咨询按钮',           'name' => 'ci_consult_btn_zh',      'type' => 'text',     'default_value' => '方案&价格'),
            array('key' => 'field_ci_consult_btn_url_zh',  'label' => 'CI · 咨询按钮链接',       'name' => 'ci_consult_btn_url_zh',  'type' => 'text',     'default_value' => '/zh/ai-solutions/'),
            array('key' => 'field_ci_consult_btn2_zh',     'label' => 'CI · 咨询次按钮',         'name' => 'ci_consult_btn2_zh',     'type' => 'text',     'default_value' => '开启合作'),
            array('key' => 'field_ci_consult_btn2_url_zh', 'label' => 'CI · 咨询次按钮链接',     'name' => 'ci_consult_btn2_url_zh', 'type' => 'text',     'default_value' => '/zh/contact/'),

            /* v3.7.6: card_cta_text 为旧版死字段已删除（卡片按钮文字由文章/兜底数据自身决定） */

            /* === English Tab === */
            array('key' => 'group_page_cases_insights_tab_en', 'label' => 'English Content', 'type' => 'tab'),

            /* v3.7.6: EN 侧同步删除旧版死字段（见中文 Tab 说明） */
            array('key' => 'field_ci_note_en', 'label' => 'Instructions', 'name' => '', 'type' => 'message',
                  'message' => 'Case/Insight sections show real posts first; the CI fallback fields below only fill in when there are not enough posts.',
                  'esc_html' => true),

            /* CI archive EN */
            array('key' => 'field_ci_hero_kicker_en',       'label' => 'CI · Hero Eyebrow',     'name' => 'ci_hero_kicker_en',       'type' => 'text',     'default_value' => 'Witness Real Business Growth'),
            array('key' => 'field_ci_hero_h1_pre_en',      'label' => 'CI · Hero h1 Prefix',    'name' => 'ci_hero_h1_pre_en',      'type' => 'text',     'default_value' => 'Proven Execution, '),
            array('key' => 'field_ci_hero_h1_em_en',       'label' => 'CI · Hero h1 em',        'name' => 'ci_hero_h1_em_en',       'type' => 'text',     'default_value' => 'Frontier Insights'),
            array('key' => 'field_ci_hero_p_en',           'label' => 'CI · Hero Paragraph',    'name' => 'ci_hero_p_en',           'type' => 'textarea', 'default_value' => 'Explore benchmark practices and deep insights reshaping workflows.',            'rows' => 2),
            array('key' => 'field_ci_sec_h2_en',           'label' => 'CI · Cases h2',          'name' => 'ci_sec_h2_en',           'type' => 'text',     'default_value' => 'Collaborative Excellence'),

            /* 案例 1-4 EN */
            array('key' => 'field_ci_case1_badge_en',      'label' => 'CI · Case 1 Badge',      'name' => 'ci_case1_badge_en',      'type' => 'text',     'default_value' => '+42% Retention'),
            array('key' => 'field_ci_case1_title_en',      'label' => 'CI · Case 1 Title',      'name' => 'ci_case1_title_en',      'type' => 'text',     'default_value' => 'Aurelian Prime for Private Banking'),
            array('key' => 'field_ci_case1_desc_en',       'label' => 'CI · Case 1 Description', 'name' => 'ci_case1_desc_en',       'type' => 'textarea', 'default_value' => 'Reimagining wealth management through a hyper-realistic digital concierge.', 'rows' => 2),
            array('key' => 'field_ci_case1_image_en',      'label' => 'CI · Case 1 Image',      'name' => 'ci_case1_image_en',      'type' => 'image',    'default_value' => '', 'return_format' => 'url', 'preview_size' => 'medium'),

            array('key' => 'field_ci_case2_badge_en',      'label' => 'CI · Case 2 Badge',      'name' => 'ci_case2_badge_en',      'type' => 'text',     'default_value' => 'AI Art Integration'),
            array('key' => 'field_ci_case2_title_en',      'label' => 'CI · Case 2 Title',      'name' => 'ci_case2_title_en',      'type' => 'text',     'default_value' => 'Lumina NFT Series'),
            array('key' => 'field_ci_case2_desc_en',       'label' => 'CI · Case 2 Description', 'name' => 'ci_case2_desc_en',       'type' => 'textarea', 'default_value' => 'Exclusive IP collaboration merging generative algorithms with heritage craft.', 'rows' => 2),
            array('key' => 'field_ci_case2_image_en',      'label' => 'CI · Case 2 Image',      'name' => 'ci_case2_image_en',      'type' => 'image',    'default_value' => '', 'return_format' => 'url', 'preview_size' => 'medium'),

            array('key' => 'field_ci_case3_badge_en',      'label' => 'CI · Case 3 Badge',      'name' => 'ci_case3_badge_en',      'type' => 'text',     'default_value' => '3.4x Conversion'),
            array('key' => 'field_ci_case3_title_en',      'label' => 'CI · Case 3 Title',      'name' => 'ci_case3_title_en',      'type' => 'text',     'default_value' => 'E-commerce Evolution'),
            array('key' => 'field_ci_case3_desc_en',       'label' => 'CI · Case 3 Description', 'name' => 'ci_case3_desc_en',       'type' => 'textarea', 'default_value' => 'Luxury retail performance scaling through personalized digital twin advisors.', 'rows' => 2),
            array('key' => 'field_ci_case3_image_en',      'label' => 'CI · Case 3 Image',      'name' => 'ci_case3_image_en',      'type' => 'image',    'default_value' => '', 'return_format' => 'url', 'preview_size' => 'medium'),

            array('key' => 'field_ci_case4_badge_en',      'label' => 'CI · Case 4 Badge',      'name' => 'ci_case4_badge_en',      'type' => 'text',     'default_value' => 'IP Protection 100%'),
            array('key' => 'field_ci_case4_title_en',      'label' => 'CI · Case 4 Title',      'name' => 'ci_case4_title_en',      'type' => 'text',     'default_value' => 'The Digital IP Vault'),
            array('key' => 'field_ci_case4_desc_en',       'label' => 'CI · Case 4 Description', 'name' => 'ci_case4_desc_en',       'type' => 'textarea', 'default_value' => 'Global PR audit and reputation management for AI-integrated luxury estates.', 'rows' => 2),
            array('key' => 'field_ci_case4_image_en',      'label' => 'CI · Case 4 Image',      'name' => 'ci_case4_image_en',      'type' => 'image',    'default_value' => '', 'return_format' => 'url', 'preview_size' => 'medium'),

            /* 洞察 EN */
            array('key' => 'field_ci_insights_h2_en',       'label' => 'CI · Insights h2',       'name' => 'ci_insights_h2_en',       'type' => 'text', 'default_value' => 'The Intelligence Journal'),
            array('key' => 'field_ci_insights_subtitle_en', 'label' => 'CI · Insights Subtitle', 'name' => 'ci_insights_subtitle_en', 'type' => 'text', 'default_value' => 'INDUSTRY INSIGHTS & THOUGHT LEADERSHIP'),

            /* 文章 1-3 EN */
            array('key' => 'field_ci_art1_cat_en',         'label' => 'CI · Article 1 Cat',         'name' => 'ci_art1_cat_en',         'type' => 'text',     'default_value' => 'Aesthetics'),
            array('key' => 'field_ci_art1_title_pre_en',   'label' => 'CI · Article 1 Title Prefix', 'name' => 'ci_art1_title_pre_en',   'type' => 'text',     'default_value' => 'The Ghost in the Machine: '),
            array('key' => 'field_ci_art1_title_em_en',    'label' => 'CI · Article 1 Title em',    'name' => 'ci_art1_title_em_en',    'type' => 'text',     'default_value' => 'Defining'),
            array('key' => 'field_ci_art1_title_post_en',  'label' => 'CI · Article 1 Title Postfix', 'name' => 'ci_art1_title_post_en',  'type' => 'text',     'default_value' => ' AI Beauty'),
            array('key' => 'field_ci_art1_desc_en',        'label' => 'CI · Article 1 Description', 'name' => 'ci_art1_desc_en',        'type' => 'textarea', 'default_value' => 'Moving beyond uncanny valley into hyper-stylized digital.',         'rows' => 2),
            array('key' => 'field_ci_art1_rt_en',          'label' => 'CI · Article 1 Read Time',   'name' => 'ci_art1_rt_en',          'type' => 'text',     'default_value' => '8 MIN READ'),

            array('key' => 'field_ci_art2_cat_en',         'label' => 'CI · Article 2 Cat',         'name' => 'ci_art2_cat_en',         'type' => 'text',     'default_value' => 'Technology'),
            array('key' => 'field_ci_art2_title_pre_en',   'label' => 'CI · Article 2 Title Prefix', 'name' => 'ci_art2_title_pre_en',   'type' => 'text',     'default_value' => 'Neural Networks & Silk: '),
            array('key' => 'field_ci_art2_title_em_en',    'label' => 'CI · Article 2 Title em',    'name' => 'ci_art2_title_em_en',    'type' => 'text',     'default_value' => 'Future'),
            array('key' => 'field_ci_art2_title_post_en',  'label' => 'CI · Article 2 Title Postfix', 'name' => 'ci_art2_title_post_en',  'type' => 'text',     'default_value' => ' Service'),
            array('key' => 'field_ci_art2_desc_en',        'label' => 'CI · Article 2 Description', 'name' => 'ci_art2_desc_en',        'type' => 'textarea', 'default_value' => 'Scaling personalized attention without losing human touch.',          'rows' => 2),
            array('key' => 'field_ci_art2_rt_en',          'label' => 'CI · Article 2 Read Time',   'name' => 'ci_art2_rt_en',          'type' => 'text',     'default_value' => '12 MIN READ'),

            array('key' => 'field_ci_art3_cat_en',         'label' => 'CI · Article 3 Cat',         'name' => 'ci_art3_cat_en',         'type' => 'text',     'default_value' => 'Strategy'),
            array('key' => 'field_ci_art3_title_pre_en',   'label' => 'CI · Article 3 Title Prefix', 'name' => 'ci_art3_title_pre_en',   'type' => 'text',     'default_value' => 'The New White Glove: '),
            array('key' => 'field_ci_art3_title_em_en',    'label' => 'CI · Article 3 Title em',    'name' => 'ci_art3_title_em_en',    'type' => 'text',     'default_value' => 'AI'),
            array('key' => 'field_ci_art3_title_post_en',  'label' => 'CI · Article 3 Title Postfix', 'name' => 'ci_art3_title_post_en',  'type' => 'text',     'default_value' => ' as Ultimate Concierge'),
            array('key' => 'field_ci_art3_desc_en',        'label' => 'CI · Article 3 Description', 'name' => 'ci_art3_desc_en',        'type' => 'textarea', 'default_value' => 'Loyalty evolution in automated high-end experiences.',               'rows' => 2),
            array('key' => 'field_ci_art3_rt_en',          'label' => 'CI · Article 3 Read Time',   'name' => 'ci_art3_rt_en',          'type' => 'text',     'default_value' => '6 MIN READ'),

            /* 咨询 EN */
            array('key' => 'field_ci_consult_kicker_en',   'label' => 'CI · Consult Eyebrow',      'name' => 'ci_consult_kicker_en',   'type' => 'text',     'default_value' => 'Real-World Practice. Continuous Exploration.'),
            array('key' => 'field_ci_consult_h2_en',       'label' => 'CI · Consult h2',           'name' => 'ci_consult_h2_en',       'type' => 'text',     'default_value' => 'See the Real Value AI Can Create.'),
            array('key' => 'field_ci_consult_p_en',        'label' => 'CI · Consult Paragraph',    'name' => 'ci_consult_p_en',        'type' => 'textarea', 'default_value' => "From real client projects to industry insights, discover what's possible when AI meets human expertise.", 'rows' => 2),
            array('key' => 'field_ci_consult_btn_en',      'label' => 'CI · Consult Button',       'name' => 'ci_consult_btn_en',      'type' => 'text',     'default_value' => 'Explore Solutions & Pricing'),
            array('key' => 'field_ci_consult_btn_url_en',  'label' => 'CI · Consult Button URL',   'name' => 'ci_consult_btn_url_en',  'type' => 'text',     'default_value' => '/en/ai-solutions-2/'),
            array('key' => 'field_ci_consult_btn2_en',     'label' => 'CI · Consult Secondary',    'name' => 'ci_consult_btn2_en',     'type' => 'text',     'default_value' => "Let's Work Together"),
            array('key' => 'field_ci_consult_btn2_url_en', 'label' => 'CI · Consult Secondary URL','name' => 'ci_consult_btn2_url_en', 'type' => 'text',     'default_value' => '/en/contact-2/'),

            /* v3.7.6: EN card_cta_text 死字段已删除 */
        ),
        'location' => array(
            array(array('param' => 'page_template', 'operator' => '==', 'value' => 'page-cases-insights.php')),
        ),
    ));

});

/* -------------------------------------------------------------------------
 * 9.2 ACF 字段注册（acf/init + function_exists 双重保护）
 *    双语方案 B：每个内容块 xxx_zh + xxx_en，两组 Tab。
 *    v3.7.3：闭包已上提为 hireai_make_bilingual_group()，此处复用同一函数。
 *    v3.7.3：以下 group 暂保留 acf/init 注册（不在本批次 5 个核心内）。
 *    v3.7.3：section 9.1 也已迁移到 acf/init 回调里（修复 ACF 6.x 注册失败问题）。
 * ---------------------------------------------------------------------- */
add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    // v3.7.2: 闭包已上提为顶层 hireai_make_bilingual_group() 函数
    // 下面 7 个 group 不在本批次「6 个核心」内，仍走 acf/init 注册（保持向后兼容）

    /* ---- 3. AI 数字员工列表页 ---- */
    acf_add_local_field_group(hireai_make_bilingual_group('group_page_ai_employees', 'AI 数字员工页', [
        ['name' => 'employees_hero_kicker', 'label' => '页眉眉题', 'type' => 'text', 'zh' => '数字工坊', 'en' => 'The Atelier'],
        ['name' => 'employees_hero_title', 'label' => '页眉标题', 'type' => 'textarea', 'zh' => '精英数字解决方案', 'en' => 'Elite Digital Solutions', 'extra' => ['rows' => 1]],
        ['name' => 'employees_hero_subtitle', 'label' => '页眉副标题', 'type' => 'textarea', 'zh' => '"AI 主导流程，人类交付成果。"', 'en' => '"AI-led process, Human-delivered results."', 'extra' => ['rows' => 2]],
        ['name' => 'employees_hero_image', 'label' => '页眉背景图', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'employees_cta_kicker', 'label' => 'CTA 眉题', 'type' => 'text', 'zh' => '专业分工，智能协作', 'en' => 'Specialized Roles. Intelligent Collaboration.'],
        ['name' => 'employees_cta_heading', 'label' => 'CTA 标题', 'type' => 'text', 'zh' => '认识幕后 AI 专业团队', 'en' => 'Meet the AI Team Working Behind the Scenes.'],
        ['name' => 'employees_cta_subtitle', 'label' => 'CTA 副标题', 'type' => 'textarea', 'zh' => '从创意、内容到品牌与数字运营，让人工专家 + AI 员工协助您完成更多工作', 'en' => 'From creative work and content to branding and digital operations, our human experts and AI employees work together to help you achieve more.', 'extra' => ['rows' => 2]],
        ['name' => 'employees_cta_primary_label', 'label' => 'CTA 主按钮', 'type' => 'text', 'zh' => '了解案例&洞察', 'en' => 'Explore Cases & Insights'],
        ['name' => 'employees_cta_secondary_label', 'label' => 'CTA 次按钮', 'type' => 'text', 'zh' => '与顾问交流', 'en' => 'Talk to an Expert'],
        ['name' => 'employees_cta_secondary_url', 'label' => 'CTA 次按钮链接', 'type' => 'text', 'zh' => '/zh/contact/', 'en' => '/en/contact-2/'],
        ['name' => 'employees_cta_primary_url', 'label' => 'CTA 主按钮链接', 'type' => 'text', 'zh' => '/zh/cases-insights/', 'en' => '/en/cases-insights-2/'],
        ['name' => 'employees_hero_note', 'label' => 'Hero 注脚', 'type' => 'text', 'zh' => '——  在职数字员工 · 精英岗位', 'en' => '— Curated roles, on call'],
        ['name' => 'employees_process_note', 'label' => '服务流程 · 注脚', 'type' => 'textarea', 'zh' => '平均 4–6 周即可交付；全程由资深管家陪跑。', 'en' => 'Average delivery in 4–6 weeks, with a dedicated concierge throughout.', 'extra' => ['rows' => 2]],

        /* ── 场景筛选 section ── */
        ['name' => 'employees_filter_kicker', 'label' => '筛选区 · 眉题', 'type' => 'text', 'zh' => '分类浏览', 'en' => 'BROWSE BY CRAFT'],
        ['name' => 'employees_filter_title', 'label' => '筛选区 · 标题', 'type' => 'textarea', 'zh' => '按角色与场景，发现属于你的数字员工。', 'en' => 'Discover your digital employee by role and craft.', 'extra' => ['rows' => 2]],
        ['name' => 'employees_filter_all_label', 'label' => '筛选区 · 「全部」标签', 'type' => 'text', 'zh' => '全部', 'en' => 'All'],

        /* ── 服务流程 section ── */
        ['name' => 'employees_process_kicker', 'label' => '服务流程 · 眉题', 'type' => 'text', 'zh' => '服务流程', 'en' => 'OUR PROCESS'],
        ['name' => 'employees_process_title', 'label' => '服务流程 · 标题', 'type' => 'textarea', 'zh' => '从了解到上线，三步即可拥有专属数字员工。', 'en' => 'Three steps from discovery to deployment.', 'extra' => ['rows' => 2]],
        ['name' => 'employees_process_01_title', 'label' => '流程 01 · 标题', 'type' => 'text', 'zh' => '需求洞察', 'en' => 'Discovery'],
        ['name' => 'employees_process_01_description', 'label' => '流程 01 · 描述', 'type' => 'textarea', 'zh' => '我们的顾问与您一起梳理业务场景与核心指标。', 'en' => 'Our consultants map your business context and KPIs.', 'extra' => ['rows' => 2]],
        ['name' => 'employees_process_02_title', 'label' => '流程 02 · 标题', 'type' => 'text', 'zh' => '方案设计', 'en' => 'Curation'],
        ['name' => 'employees_process_02_description', 'label' => '流程 02 · 描述', 'type' => 'textarea', 'zh' => '从精品模板库中挑选角色底座，并融入品牌基因。', 'en' => 'Pick an archetype from our atelier and weave in your brand DNA.', 'extra' => ['rows' => 2]],
        ['name' => 'employees_process_03_title', 'label' => '流程 03 · 标题', 'type' => 'text', 'zh' => '训练调优', 'en' => 'Calibration'],
        ['name' => 'employees_process_03_description', 'label' => '流程 03 · 描述', 'type' => 'textarea', 'zh' => '以专属语料微调模型，确保语调与判断契合业务。', 'en' => 'We fine-tune the model on your proprietary corpus to match tone and judgement.', 'extra' => ['rows' => 2]],
        ['name' => 'employees_process_04_title', 'label' => '流程 04 · 标题', 'type' => 'text', 'zh' => '上线陪跑', 'en' => 'Co-pilot'],
        ['name' => 'employees_process_04_description', 'label' => '流程 04 · 描述', 'type' => 'textarea', 'zh' => '交付上线后由专属管家持续陪跑，按月复盘迭代。', 'en' => 'After deployment, your dedicated concierge reviews and iterates monthly.', 'extra' => ['rows' => 2]],
        ['name' => 'employees_pagination_label', 'label' => '分页辅助文字', 'type' => 'text', 'zh' => '员工分页', 'en' => 'Employee pagination'],
    ], [
        [['param' => 'page_template', 'operator' => '==', 'value' => 'page-ai-employees.php']],
    ]));

    /* ---- 3b. 数字员工 — Repeater（Pro）/ 12 行普通字段（Free 兜底） ---- */
    if (hireai_acf_has_repeater()) {
        acf_add_local_field_group([
        'key'    => 'group_page_ai_employees_rows',
        'title'  => 'AI 数字员工页 · 员工行（Repeater）',
        'fields' => [
            [
                'key' => 'field_lookbook_employees_tab_zh',
                'label' => '中文内容（每行）',
                'type' => 'tab',
            ],
            [
                'key'   => 'field_lookbook_employees',
                'label' => '员工行（最多 12 行）',
                'name'  => 'lookbook_employees',
                'type'  => 'repeater',
                'instructions' => '每行对应一个数字员工展示卡。中文与英文行为空时，前台才显示内置兜底 5 行。',
                'layout' => 'row',
                'max'    => 12,
                'button_label' => '添加一行',
                'sub_fields' => [
                    ['key' => 'field_emp_row_kicker_zh',    'label' => '眉题（中文）',  'name' => 'emp_row_kicker',    'type' => 'text'],
                    ['key' => 'field_emp_row_title_zh',     'label' => '标题（中文）',  'name' => 'emp_row_title',     'type' => 'text'],
                    ['key' => 'field_emp_row_desc_zh',      'label' => '描述（中文）',  'name' => 'emp_row_desc',      'type' => 'textarea', 'rows' => 3],
                    ['key' => 'field_emp_row_button_zh',    'label' => '按钮（中文）',  'name' => 'emp_row_button',    'type' => 'text'],
                    ['key' => 'field_emp_row_image',        'label' => '展示图',         'name' => 'emp_row_image',     'type' => 'image', 'return_format' => 'url'],
                    ['key' => 'field_emp_row_url',          'label' => '链接地址',       'name' => 'emp_row_url',       'type' => 'text'],
                ],
            ],
            [
                'key' => 'field_lookbook_employees_tab_en',
                'label' => 'English Content (per row)',
                'type' => 'tab',
            ],
            [
                'key'   => 'field_lookbook_employees_en',
                'label' => 'Employee Rows (Repeater, EN)',
                'name'  => 'lookbook_employees_en',
                'type'  => 'repeater',
                'instructions' => 'One row per employee card. The built-in 5 fallback cards show only when both the Chinese and English repeaters are empty.',
                'layout' => 'row',
                'max'    => 12,
                'button_label' => 'Add Row',
                'sub_fields' => [
                    ['key' => 'field_emp_row_kicker_en',    'label' => 'Kicker (EN)',    'name' => 'emp_row_kicker',    'type' => 'text'],
                    ['key' => 'field_emp_row_title_en',     'label' => 'Title (EN)',     'name' => 'emp_row_title',     'type' => 'text'],
                    ['key' => 'field_emp_row_desc_en',      'label' => 'Description (EN)','name' => 'emp_row_desc',      'type' => 'textarea', 'rows' => 3],
                    ['key' => 'field_emp_row_button_en',    'label' => 'Button (EN)',    'name' => 'emp_row_button',    'type' => 'text'],
                    ['key' => 'field_emp_row_image_en',   'label' => 'Image',          'name' => 'emp_row_image',     'type' => 'image', 'return_format' => 'url'],
                    ['key' => 'field_emp_row_url_en',       'label' => 'Link URL',       'name' => 'emp_row_url',       'type' => 'text'],
                ],
            ],
        ],
        'location' => [
            [['param' => 'page_template', 'operator' => '==', 'value' => 'page-ai-employees.php']],
        ],
        ]);
    } else {

    $employee_sub_specs = [
        'kicker'      => ['Kicker', '眉题', 'text'],
        'title'       => ['Title', '标题', 'text'],
        'description' => ['Description', '描述', 'textarea'],
        'cta_label'   => ['Button', '按钮', 'text'],
        'image'       => ['Image', '展示图', 'image'],
        'image_alt'   => ['Image Alt Text', '图片替代文字', 'text'],
        'url'         => ['Link URL', '链接地址', 'text'],
    ];
    $free_employee_fields = [
        ['key' => 'field_lookbook_employees_tab_zh', 'label' => '中文内容（每行）', 'type' => 'tab'],
    ];

    foreach ([false, true] as $is_en) {
        if ($is_en) {
            $free_employee_fields[] = ['key' => 'field_lookbook_employees_tab_en', 'label' => 'English Content (per row)', 'type' => 'tab'];
        }
        $suffix = $is_en ? 'en' : 'zh';
        $fallback_rows = lookbook_fallback_employees();
        for ($row_number = 1; $row_number <= 12; $row_number++) {
            $fallback_row = $row_number <= 5 && isset($fallback_rows[$row_number - 1])
                ? $fallback_rows[$row_number - 1]
                : [];
            foreach ($employee_sub_specs as $sub_name => $spec) {
                [$label_en, $label_zh, $field_type] = $spec;
                $default_keys = [
                    'kicker' => 'kicker',
                    'title' => 'title',
                    'description' => 'desc',
                    'cta_label' => 'button',
                    'image' => 'image',
                    'image_alt' => '',
                    'url' => 'url',
                ];
                $default_key = $default_keys[$sub_name];
                $default_value = $default_key !== '' && isset($fallback_row[$default_key])
                    ? $fallback_row[$default_key]
                    : '';
                $field = [
                    'key'   => sprintf('field_employees_row_%02d_%s_%s', $row_number, $sub_name, $suffix),
                    'label' => sprintf('%02d · %s', $row_number, $is_en ? $label_en : $label_zh),
                    'name'  => sprintf('employees_row_%02d_%s_%s', $row_number, $sub_name, $suffix),
                    'type'  => $field_type,
                ];
                if ($field_type === 'text' || $field_type === 'textarea') {
                    $field['placeholder'] = $default_value;
                }
                if ($field_type === 'textarea') {
                    $field['rows'] = 3;
                }
                if ($field_type === 'image') {
                    $field['return_format'] = 'url';
                    $field['preview_size'] = 'medium';
                }
                if ($row_number === 1 && $sub_name === 'kicker') {
                    $field['instructions'] = 'ACF Free 不支持 Repeater。按 01 起连续填写；某行整行为空时自动隐藏。旧 Repeater 数据仍会在前台回退显示。';
                }
                $free_employee_fields[] = $field;
            }
        }
    }

    acf_add_local_field_group([
        'key'       => 'group_page_ai_employees_rows',
        'title'     => 'AI 数字员工页 · 员工行（最多 12 行）',
        'fields'    => $free_employee_fields,
        'location' => [
            [['param' => 'page_template', 'operator' => '==', 'value' => 'page-ai-employees.php']],
        ],
    ]);
    }

    /* ---- 4. AI 解决方案页 ---- */
    acf_add_local_field_group(hireai_make_bilingual_group('group_page_ai_solutions', 'AI 解决方案页', [
        ['name' => 'header_kicker', 'label' => '页眉眉题', 'type' => 'text', 'zh' => '清晰透明的合作模式', 'en' => 'Transparent Collaboration Models'],
        ['name' => 'header_title', 'label' => '页眉标题', 'type' => 'textarea', 'zh' => '按需配置，弹性交付', 'en' => 'Tailored Scale, Flexible Delivery', 'extra' => ['rows' => 1]],
        ['name' => 'header_subtitle', 'label' => '页眉副标题', 'type' => 'textarea', 'zh' => '告别冗余人力成本，每一分投入皆见成效', 'en' => 'Eliminate overhead costs; make every investment count.', 'extra' => ['rows' => 2]],
        ['name' => 'hero_cta_primary_text', 'label' => 'Hero · 主 CTA 文字', 'type' => 'text', 'zh' => '定制方案', 'en' => 'Custom Plan'],
        ['name' => 'hero_cta_primary_link', 'label' => 'Hero · 主 CTA 链接', 'type' => 'text', 'zh' => '/contact/', 'en' => '/contact/'],
        ['name' => 'hero_cta_secondary_text', 'label' => 'Hero · 次 CTA 文字', 'type' => 'text', 'zh' => '查看案例', 'en' => 'View Cases'],
        ['name' => 'hero_cta_secondary_link', 'label' => 'Hero · 次 CTA 链接', 'type' => 'text', 'zh' => '/category/cases/', 'en' => '/category/cases/'],
        ['name' => 'card_cta_text', 'label' => '卡片按钮文字', 'type' => 'text', 'zh' => '探索更多', 'en' => 'Explore More'],
        ['name' => 'empty_text', 'label' => '筛选空状态文案', 'type' => 'text', 'zh' => '该分类下暂无解决方案', 'en' => 'No solutions in this category yet.'],
        /* —— 大 CTA 收尾 —— */
        ['name' => 'final_cta_kicker', 'label' => '收尾 CTA · 眉题', 'type' => 'text', 'zh' => '按需选择，灵活合作', 'en' => 'Flexible Options. Tailored Collaboration.'],
        ['name' => 'final_cta_title', 'label' => '收尾 CTA · 标题', 'type' => 'textarea', 'zh' => '找到适合您的 AI 解决方案', 'en' => 'Find the Right AI Solution for Your Needs.', 'extra' => ['rows' => 1]],
        ['name' => 'final_cta_subtitle', 'label' => '收尾 CTA · 副标题', 'type' => 'textarea', 'zh' => '从明确需求到实际交付，以灵活的服务方案，让 AI 能力真正落地', 'en' => 'From understanding your needs to delivering practical results, our flexible services turn AI capabilities into real-world value.', 'extra' => ['rows' => 2]],
        ['name' => 'final_cta_primary_text', 'label' => '收尾 CTA · 主按钮文字', 'type' => 'text', 'zh' => '查看常见问题', 'en' => 'Explore FAQs'],
        ['name' => 'final_cta_primary_url', 'label' => '收尾 CTA · 主按钮链接', 'type' => 'text', 'zh' => '/zh/faq/', 'en' => '/en/faq-3/'],
        ['name' => 'final_cta_secondary_text', 'label' => '收尾 CTA · 次按钮文字', 'type' => 'text', 'zh' => '定制专属方案', 'en' => 'Build Your Custom Solution'],
        ['name' => 'final_cta_secondary_url', 'label' => '收尾 CTA · 次按钮链接', 'type' => 'text', 'zh' => '/zh/contact/', 'en' => '/en/contact-2/'],
    ], [
        [['param' => 'page_template', 'operator' => '==', 'value' => 'page-ai-solutions.php']],
    ]));

    /* 邀约礼遇 — 推荐步骤 repeater（中文/英文各一行） */
    acf_add_local_field_group([
        'key'    => 'group_solutions_invite_steps',
        'title'  => '联系页 — 邀约礼遇 · 推荐步骤',
        'fields' => [
            [
                'key' => 'field_solutions_invite_steps',
                'label' => '推荐步骤',
                'name'  => 'solutions_invite_steps',
                'type'  => 'repeater',
                'instructions' => '每行一步：步骤序号（01/02/03...）+ 中英文描述。',
                'layout' => 'row',
                'button_label' => '添加步骤',
                'sub_fields' => [
                    ['key' => 'field_invite_step_no',   'label' => '步骤编号', 'name' => 'step_no',  'type' => 'text'],
                    ['key' => 'field_invite_step_zh',   'label' => '描述（中文）', 'name' => 'step_zh', 'type' => 'text'],
                    ['key' => 'field_invite_step_en',   'label' => 'Description (EN)', 'name' => 'step_en', 'type' => 'text'],
                ],
            ],
        ],
        'location' => [
            [['param' => 'page_template', 'operator' => '==', 'value' => 'page-contact.php']],
        ],
    ]);

    /* 全局筛选配置：slug / 双语文案 / 启用状态 / 排序，自由增删 */
    acf_add_local_field_group([
        'key'    => 'group_solution_tag_filters',
        'title'  => '解决方案标签',
        'fields' => [
            [
                'key'       => 'field_solution_tag_filters',
                'label'     => '标签配置',
                'name'      => 'solution_tag_filters',
                'type'      => 'repeater',
                'instructions' => '每行一个商品标签筛选 chip。未配置中英文文案的标签会在前台隐藏，并在后台提示；「全部」由系统内置。',
                'layout'    => 'table',
                'button_label' => '添加标签',
                'sub_fields' => [
                    [
                        'key'   => 'field_solution_tag_slug',
                        'label' => 'product_tag slug',
                        'name'  => 'tag_slug',
                        'type'  => 'text',
                        'required' => 1,
                    ],
                    [
                        'key'   => 'field_solution_tag_label_zh',
                        'label' => '标签（中文）',
                        'name'  => 'label_zh',
                        'type'  => 'text',
                    ],
                    [
                        'key'   => 'field_solution_tag_label_en',
                        'label' => 'Label (EN)',
                        'name'  => 'label_en',
                        'type'  => 'text',
                    ],
                    [
                        'key'           => 'field_solution_tag_enabled',
                        'label'         => '启用',
                        'name'          => 'enabled',
                        'type'          => 'true_false',
                        'default_value' => 1,
                        'ui'            => 1,
                    ],
                    [
                        'key'           => 'field_solution_tag_order',
                        'label'         => '排序',
                        'name'          => 'tag_order',
                        'type'          => 'number',
                        'default_value' => 99,
                        'min'           => 0,
                        'step'          => 1,
                    ],
                ],
            ],
        ],
        'location' => [
            [['param' => 'options_page', 'operator' => '==', 'value' => 'hireai-settings']],
        ],
    ]);

    acf_add_local_field_group(hireai_make_bilingual_group('group_page_faq', '常见问题页', [
        ['name' => 'header_kicker', 'label' => '页眉眉题', 'type' => 'text', 'zh' => '全方位合作指南', 'en' => 'Comprehensive Partnership Guide'],
        ['name' => 'header_title', 'label' => '页眉标题（金色渐变大字）', 'type' => 'textarea', 'zh' => '化繁为简，即刻解惑', 'en' => 'Clarity First, Instant Answers', 'extra' => ['rows' => 1]],
        ['name' => 'header_subtitle', 'label' => '页眉副标题（斜体）', 'type' => 'textarea', 'zh' => '从安全合规到交付标准，了解您关心的每一个细节', 'en' => 'From security compliance to delivery standards, get every detail covered.', 'extra' => ['rows' => 2]],
        ['name' => 'header_hero_image', 'label' => 'Hero 横幅图片', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'header_hero_caption', 'label' => 'Hero 图替代文字', 'type' => 'text', 'zh' => '我们的数字工坊', 'en' => 'Our Atelier'],
        ['name' => 'search_placeholder', 'label' => '检索框占位符', 'type' => 'text', 'zh' => '输入关键词检索…', 'en' => 'Search questions…'],
        ['name' => 'empty_text', 'label' => '无结果文案', 'type' => 'textarea', 'zh' => '未找到匹配的问题，请尝试其他关键词。', 'en' => 'No matching questions found. Try a different keyword.', 'extra' => ['rows' => 2]],
        ['name' => 'faq_group_1_label', 'label' => '分组1 · 合作方式', 'type' => 'text', 'zh' => '合作方式', 'en' => 'Partnership'],
        ['name' => 'faq_group_2_label', 'label' => '分组2 · 财务', 'type' => 'text', 'zh' => '财务', 'en' => 'Finance'],
        ['name' => 'faq_group_3_label', 'label' => '分组3 · 隐私和安全', 'type' => 'text', 'zh' => '隐私和安全', 'en' => 'Privacy & Security'],
        ['name' => 'faq_group_4_label', 'label' => '分组4 · 其他', 'type' => 'text', 'zh' => '其他', 'en' => 'Other'],
        ['name' => 'faq_all_label', 'label' => 'FAQ 列表 · 「全部」按钮文字', 'type' => 'text', 'zh' => '全部常见问题', 'en' => 'All FAQs'],
        ['name' => 'faq_prev_label', 'label' => 'FAQ 翻页 · 上一页按钮', 'type' => 'text', 'zh' => '上一页', 'en' => 'Previous'],
        ['name' => 'faq_next_label', 'label' => 'FAQ 翻页 · 下一页按钮', 'type' => 'text', 'zh' => '下一页', 'en' => 'Next'],
        ['name' => 'faq_status_template', 'label' => 'FAQ 列表 · 计数文案模板', 'type' => 'text', 'zh' => '正在显示第 %1$d–%2$d 条，共 %3$d 条', 'en' => 'Showing %1$d–%2$d of %3$d questions', 'extra' => ['instructions' => '保留 %1$d / %2$d / %3$d 三个占位符，分别代表起始条、结束条、总条数。']],
        ['name' => 'faq_body_heading', 'label' => 'FAQ 列表 · 读屏标题', 'type' => 'text', 'zh' => '浏览常见问题', 'en' => 'Browse frequently asked questions'],
        ['name' => 'faq_sidebar_aria_label', 'label' => 'FAQ 分组导航 · 读屏标签', 'type' => 'text', 'zh' => 'FAQ 分类导航', 'en' => 'FAQ categories'],
        ['name' => 'faq_pagination_aria_label', 'label' => 'FAQ 翻页 · 读屏标签', 'type' => 'text', 'zh' => 'FAQ 翻页', 'en' => 'FAQ pagination'],
        ['name' => 'cta_kicker', 'label' => 'CTA · 眉题（小标签）', 'type' => 'text', 'zh' => '了解更多，安心开始', 'en' => 'Know More. Start with Confidence.'],
        ['name' => 'cta_title', 'label' => 'CTA · 标题（斜体大字）', 'type' => 'textarea', 'zh' => '关于 AI 合作，您想知道的都在这里', 'en' => 'Everything You Want to Know About Working with AI.', 'extra' => ['rows' => 1]],
        ['name' => 'cta_sub', 'label' => 'CTA · 副标题', 'type' => 'textarea', 'zh' => '从服务流程到交付方式，欢迎沟通任何问题', 'en' => "From service workflows to project delivery, we're here to answer your questions.", 'extra' => ['rows' => 2]],
        ['name' => 'cta_btn_label', 'label' => 'CTA · 主按钮文字', 'type' => 'text', 'zh' => '方案&价格', 'en' => 'Explore Solutions & Pricing'],
        ['name' => 'cta_btn_url', 'label' => 'CTA · 主按钮链接', 'type' => 'text', 'zh' => '/zh/ai-solutions/', 'en' => '/en/ai-solutions-2/'],
        ['name' => 'cta_link_label', 'label' => 'CTA · 副按钮文字', 'type' => 'text', 'zh' => '联系顾问', 'en' => 'Talk to an Expert'],
        ['name' => 'cta_link_url', 'label' => 'CTA · 副按钮链接', 'type' => 'text', 'zh' => '/zh/contact/', 'en' => '/en/contact-2/'],
    ], [
        [['param' => 'page_template', 'operator' => '==', 'value' => 'page-faq.php']],
    ]));

    /* ---- 6b. 常见问题页 · 问答 Repeater（页面级，zh + en 两套平行） ---- */
    acf_add_local_field_group([
        'key'    => 'group_page_faq_items',
        'title'  => '常见问题页 · 问答列表（Repeater）',
        'fields' => [
            [
                'key'   => 'field_faq_items_zh',
                'label' => '中文问答（每行：分组 + 问题 + 答案）',
                'name'  => 'faq_items_zh',
                'type'  => 'repeater',
                'instructions' => '在后台增删中文 FAQ 条目；分组 key 必须与 4 个 faq_group_*_label 对应（partnership / finance / privacy-security / other）。',
                'layout'       => 'row',
                'max'          => 60,
                'button_label' => '➕ 添加一条问答（中文）',
                'sub_fields'   => [
                    [
                        'key'      => 'field_faq_row_group_zh',
                        'label'    => '所属分组',
                        'name'     => 'faq_row_group',
                        'type'     => 'select',
                        'choices'  => [
                            'partnership'      => '合作方式',
                            'finance'          => '财务',
                            'privacy-security' => '隐私和安全',
                            'other'            => '其他',
                        ],
                        'default_value' => 'partnership',
                    ],
                    [
                        'key'   => 'field_faq_row_q_zh',
                        'label' => '问题',
                        'name'  => 'faq_row_question',
                        'type'  => 'text',
                    ],
                    [
                        'key'   => 'field_faq_row_a_zh',
                        'label' => '答案',
                        'name'  => 'faq_row_answer',
                        'type'  => 'textarea',
                        'rows'  => 4,
                        'new_lines' => 'br',
                    ],
                ],
            ],
            [
                'key'   => 'field_faq_items_en',
                'label' => 'English Q&A (rows: group + question + answer)',
                'name'  => 'faq_items_en',
                'type'  => 'repeater',
                'instructions' => 'Mirror of the Chinese repeater; rows should align 1:1 with 中文 above (or be a stand-alone set when ZH repeater is empty).',
                'layout'       => 'row',
                'max'          => 60,
                'button_label' => '➕ Add Q&A (EN)',
                'sub_fields'   => [
                    [
                        'key'      => 'field_faq_row_group_en',
                        'label'    => 'Group',
                        'name'     => 'faq_row_group',
                        'type'     => 'select',
                        'choices'  => [
                            'partnership'      => 'Partnership',
                            'finance'          => 'Finance',
                            'privacy-security' => 'Privacy & Security',
                            'other'            => 'Other',
                        ],
                        'default_value' => 'partnership',
                    ],
                    [
                        'key'   => 'field_faq_row_q_en',
                        'label' => 'Question',
                        'name'  => 'faq_row_question',
                        'type'  => 'text',
                    ],
                    [
                        'key'   => 'field_faq_row_a_en',
                        'label' => 'Answer',
                        'name'  => 'faq_row_answer',
                        'type'  => 'textarea',
                        'rows'  => 4,
                        'new_lines' => 'br',
                    ],
                ],
            ],
        ],
        'location' => [
            [['param' => 'page_template', 'operator' => '==', 'value' => 'page-faq.php']],
        ],
        'menu_order' => 5,
    ]);

    /* ---- 7. 联系页 ---- */
    acf_add_local_field_group(hireai_make_bilingual_group('group_page_contact', '联系页', [
        ['name' => 'header_kicker', 'label' => '页眉眉题', 'type' => 'text', 'zh' => '开启您的智能升级', 'en' => 'Start Your Intelligent Upgrade'],
        ['name' => 'header_title', 'label' => '页眉标题', 'type' => 'textarea', 'zh' => '即刻对话，专属定制', 'en' => 'Connect Now, Tailored for You', 'extra' => ['rows' => 1]],
        ['name' => 'header_subtitle', 'label' => '页眉副标题', 'type' => 'textarea', 'zh' => '提交您的业务需求，人工顾问将在24小时内响应', 'en' => 'Submit your needs; a dedicated consultant will respond within 24 hours.', 'extra' => ['rows' => 2]],
        ['name' => 'contact_cta_kicker', 'label' => '底部 CTA · 眉题', 'type' => 'text', 'zh' => '准备好提升智能生产力了吗', 'en' => 'Ready to Elevate Your Intelligent Productivity?'],
        ['name' => 'contact_cta_title', 'label' => '底部 CTA · 标题', 'type' => 'textarea', 'zh' => '让我们一起探索 AI 的无限可能', 'en' => "Let's Explore the Possibilities of AI Together.", 'extra' => ['rows' => 1]],
        ['name' => 'contact_cta_subtitle', 'label' => '底部 CTA · 副标题', 'type' => 'textarea', 'zh' => '了解我们的专业团队与服务方案，找到适合您的合作方式', 'en' => 'Discover our specialist team and service offerings to find the right way to work together.', 'extra' => ['rows' => 2]],
        ['name' => 'contact_cta_primary_label', 'label' => '底部 CTA · 主按钮文字', 'type' => 'text', 'zh' => '常见问题', 'en' => 'Explore FAQs'],
        ['name' => 'contact_cta_primary_url', 'label' => '底部 CTA · 主按钮链接', 'type' => 'text', 'zh' => '/zh/faq/', 'en' => '/en/faq-3/'],
        ['name' => 'contact_cta_secondary_label', 'label' => '底部 CTA · 次按钮文字', 'type' => 'text', 'zh' => '方案&价格', 'en' => 'Explore Solutions & Pricing'],
        ['name' => 'contact_cta_secondary_url', 'label' => '底部 CTA · 次按钮链接', 'type' => 'text', 'zh' => '/zh/ai-solutions/', 'en' => '/en/ai-solutions-2/'],
        ['name' => 'contact_email', 'label' => '联系邮箱', 'type' => 'text', 'zh' => 'concierge@hireaipeople.com', 'en' => 'concierge@hireaipeople.com'],
        ['name' => 'contact_wechat', 'label' => '微信号', 'type' => 'text', 'zh' => 'hireai-official', 'en' => 'hireai-official'],
        ['name' => 'wechat_qr', 'label' => '微信二维码', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'array']],
        ['name' => 'wechat_personal_qr', 'label' => '咨询顾问个人微信二维码', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'array']],
        ['name' => 'whatsapp_qr', 'label' => 'WhatsApp 二维码', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'array']],
        ['name' => 'form_name_label', 'label' => '表单 · 姓名', 'type' => 'text', 'zh' => '姓名', 'en' => 'Name'],
        ['name' => 'form_company_label', 'label' => '表单 · 公司/机构', 'type' => 'text', 'zh' => '公司/机构', 'en' => 'Company Entity'],
        ['name' => 'form_email_label', 'label' => '表单 · 邮箱', 'type' => 'text', 'zh' => '邮箱', 'en' => 'Secure Email'],
        ['name' => 'form_message_label', 'label' => '表单 · 需求描述', 'type' => 'text', 'zh' => '需求描述', 'en' => 'Inquiry Details'],
        ['name' => 'form_submit_label', 'label' => '表单 · 提交按钮', 'type' => 'text', 'zh' => '提交咨询', 'en' => 'Send Inquiry'],
        ['name' => 'form_success', 'label' => '表单 · 成功提示', 'type' => 'textarea', 'zh' => '您的咨询已发送，我们将尽快与您联系。', 'en' => "Your inquiry has been sent. We'll be in touch shortly.", 'extra' => ['rows' => 2]],
        ['name' => 'form_invalid', 'label' => '表单 · 校验失败提示', 'type' => 'textarea', 'zh' => '请填写正确的姓名、邮箱与需求描述。', 'en' => 'Please provide a valid name, email, and message.', 'extra' => ['rows' => 2]],
        ['name' => 'form_error', 'label' => '表单 · 发送失败提示', 'type' => 'textarea', 'zh' => '发送失败，请稍后重试或直接邮件联系我们。', 'en' => 'Something went wrong. Please retry or email us directly.', 'extra' => ['rows' => 2]],
        ['name' => 'contact_hero_image', 'label' => 'Banner · 装饰图', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'form_heading', 'label' => '表单 · 区块标题', 'type' => 'text', 'zh' => '咨询表单', 'en' => 'Inquiry Form'],
        ['name' => 'form_phone_label', 'label' => '表单 · 电话标签', 'type' => 'text', 'zh' => '电话', 'en' => 'Phone'],
        ['name' => 'form_wechat_label', 'label' => '表单 · 微信标签', 'type' => 'text', 'zh' => '微信', 'en' => 'WeChat'],
        ['name' => 'concierge_heading', 'label' => '管家 · 区块标题', 'type' => 'text', 'zh' => 'Direct Concierge', 'en' => 'Direct Concierge'],
        ['name' => 'concierge_desc', 'label' => '管家 · 描述', 'type' => 'textarea', 'zh' => '如有即时需求或定制咨询，请直接联系专属管家。', 'en' => 'For immediate assistance or bespoke inquiries.', 'extra' => ['rows' => 2]],
        ['name' => 'social_xhs_url', 'label' => '社交 · 小红书链接', 'type' => 'text', 'zh' => '', 'en' => ''],
        ['name' => 'social_ins_url', 'label' => '社交 · Instagram 链接', 'type' => 'text', 'zh' => '', 'en' => ''],
        ['name' => 'social_fb_url', 'label' => '社交 · Facebook 链接', 'type' => 'text', 'zh' => '', 'en' => ''],
        ['name' => 'invite_kicker', 'label' => '邀约礼遇 · 眉题', 'type' => 'text', 'zh' => '邀约礼遇', 'en' => 'INVITE & EARN'],
        ['name' => 'invite_title', 'label' => '邀约礼遇 · 标题', 'type' => 'textarea', 'zh' => '邀约礼遇 / Invite & Earn', 'en' => 'Invite & Earn', 'extra' => ['rows' => 1]],
        ['name' => 'invite_subtitle', 'label' => '邀约礼遇 · 副标题', 'type' => 'textarea', 'zh' => '把您的专属邀请链接/优惠码分享给朋友。', 'en' => 'Share your invite link or promo code with friends.', 'extra' => ['rows' => 2]],
        ['name' => 'invite_code', 'label' => '邀约礼遇 · 推荐码（已停用，前端使用登录用户真实邀请码）', 'type' => 'text', 'zh' => '', 'en' => ''],
        ['name' => 'invite_copy_text', 'label' => '邀约礼遇 · 复制按钮文字', 'type' => 'text', 'zh' => '复制链接', 'en' => 'Copy Link'],
        ['name' => 'invite_reward_amount', 'label' => '邀约礼遇 · 高亮奖励值', 'type' => 'text', 'zh' => '5%', 'en' => '5%'],
        ['name' => 'invite_reward_label', 'label' => '邀约礼遇 · 奖励描述', 'type' => 'textarea', 'zh' => '好友首单立减 5%；好友完成首单后，您可获得实付金额 5% 的站内奖励金。', 'en' => 'Your friend gets 5% off their first order; once their first order is completed, you earn 5% of the amount paid as in-site reward credit.', 'extra' => ['rows' => 2]],
        ['name' => 'invite_settlement_note', 'label' => '邀约礼遇 · 结算规则', 'type' => 'textarea', 'zh' => '奖励金于项目交付完成且收款后 7 个工作日结算（遇法定节假日顺延）；结算前退款则不计入。', 'en' => 'Rewards settle within 7 business days after project delivery is completed and payment is received (postponed on statutory holidays); refunds before settlement are not counted.', 'extra' => ['rows' => 2]],
        ['name' => 'invite_steps_label', 'label' => '邀约礼遇 · 步骤区块标签', 'type' => 'text', 'zh' => '如何运作', 'en' => 'How It Works'],
    ], [
        [['param' => 'page_template', 'operator' => '==', 'value' => 'page-contact.php']],
    ]));

    /* ---- 8. 数字员工文章（category=ai-employee）---- */
    acf_add_local_field_group(hireai_make_bilingual_group('group_employee_meta', '数字员工 — 详情', [
        ['name' => 'employee_role', 'label' => '职位', 'type' => 'text', 'zh' => '数字员工', 'en' => 'Digital Employee'],
        ['name' => 'employee_soul', 'label' => '灵魂（soul）', 'type' => 'textarea', 'zh' => '以逻辑为骨、以静谧为魂，被悉心培育出独一无二的心智与气质。', 'en' => 'Cultivated with a specific psychological profile—quiet, precise, and shaped by logic.', 'extra' => ['rows' => 4]],
        ['name' => 'employee_skill', 'label' => '技能（skill）', 'type' => 'textarea', 'zh' => '精通数据分析、市场策略与内容创作，可与您的团队无缝协作。', 'en' => 'Masters data analysis, market strategy, and content creation—ready to collaborate seamlessly with your team.', 'extra' => ['rows' => 4]],
        ['name' => 'employee_capabilities', 'label' => '能力（capabilities，每行一项）', 'type' => 'textarea', 'zh' => "深度市场调研\n实时数据分析\n多语言内容创作\n24×7 待命服务", 'en' => "Deep market research\nReal-time data analysis\nMultilingual content creation\n24×7 availability", 'extra' => ['rows' => 6]],
        ['name' => 'employee_cases_link', 'label' => '案例展示链接', 'type' => 'text',
         'zh' => '/category/cases/', 'en' => '/category/cases/',
        ],
        ['name' => 'employee_cases_link_title', 'label' => '案例展示链接文字', 'type' => 'text',
         'zh' => '查看相关案例', 'en' => 'View Related Cases',
        ],
        ['name' => 'employee_kicker', 'label' => '栏目标签（kicker）', 'type' => 'text', 'zh' => '战略精英', 'en' => 'Strategic Elite'],
        ['name' => 'employee_button_text', 'label' => '按钮文字', 'type' => 'text', 'zh' => '探索', 'en' => 'Inquire'],
        ['name' => 'employee_button_style', 'label' => '按钮样式', 'type' => 'select', 'zh' => 'auto', 'en' => 'auto', 'extra' => ['choices' => ['auto' => '自动（交替）', 'filled' => '深色实底', 'outline' => '金色描边'], 'default_value' => 'auto']],
        ['name' => 'employee_link', 'label' => '按钮/图片链接', 'type' => 'text',
         'zh' => '', 'en' => '',
        ],
        ['name' => 'employee_link_title', 'label' => '按钮/图片链接文字', 'type' => 'text',
         'zh' => '', 'en' => '',
        ],
        ['name' => 'employee_price', 'label' => '起步价', 'type' => 'text', 'zh' => '￥60,000 /月起', 'en' => '¥ 60,000 / mo'],
    ], [
        [['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:ai-employee']],
    ]));

    /* ---- 8b. 数字员工 · 场景（v3.12.0，单值 select，中英共用）----
     *   详情页「案例&洞察」按钮按此场景带 ?scene=slug 直达。
     *   留空时不猜，按钮直接进入全部案例&洞察（不带 ?scene=）。 */
    acf_add_local_field_group([
        'key'      => 'group_employee_scene_meta',
        'title'    => '数字员工 — 关联场景',
        'fields'   => [
            [
                'key'           => 'field_employee_scene',
                'label'         => '关联场景（案例&洞察入口）',
                'name'          => 'employee_scene',
                'type'          => 'select',
                'instructions'  => '选择该员工对应的案例场景；留空时按钮直接进入全部案例&洞察（不带场景参数）。场景文案由主题固定。',
                'choices'       => [
                    'brand-marketing' => '品牌与营销 / Brand & Marketing',
                    'web-ecommerce'   => '网站与电商 / Web & E-commerce',
                    'visual-design'   => '视觉设计创意 / Visual & Creative',
                    'copy-video'      => '文案内容与视频 / Copy, Content & Video',
                    'pr-compliance'   => '公关与合规 / PR & Compliance',
                    'other'           => '其他 / Other',
                ],
                'allow_null'    => 1,
                'return_format' => 'value',
                'ui'            => 1,
            ],
        ],
        'location' => [
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:ai-employee'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:ai-employee-en'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:ai-employees'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:digital-employees'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:employee'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:employees'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:AI数字员工'],
            ],
            [
                ['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:数字员工'],
            ],
        ],
    ]);

    /* ---- 9. FAQ 文章（category=faq）分组字段 ---- */
    acf_add_local_field_group([
        'key'    => 'group_faq_post',
        'title'  => 'FAQ 分组',
        'fields' => [
            [
                'key'           => 'field_faq_group',
                'label'         => 'FAQ 分组',
                'name'          => 'faq_group',
                'type'          => 'select',
                'choices'       => [
                    'partnership'     => '合作方式',
                    'finance'         => '财务',
                    'privacy-security' => '隐私和安全',
                    'other'           => '其他',
                ],
                'default_value' => 'other',
            ],
        ],
        'location' => [
            [['param' => 'post_taxonomy', 'operator' => '==', 'value' => 'category:faq']],
        ],
    ]);

    /* ---- 9.5 商品 ACF：解决方案卡片 / 单产品页卖点 ---- */
    acf_add_local_field_group(hireai_make_bilingual_group('group_product_meta', 'AI 解决方案 — 卡片与详情', [
        ['name' => 'product_operative', 'label' => '执行智能体', 'type' => 'text', 'zh' => '执行智能体：聘AI', 'en' => 'OPERATIVE: HIREAI'],
        ['name' => 'product_retainer_label', 'label' => '收费档位标签', 'type' => 'text', 'zh' => '起步档', 'en' => 'Starting Retainer'],
        ['name' => 'product_feature_1_title', 'label' => '卖点 1 · 标题', 'type' => 'text', 'zh' => '降低品牌曝光风险', 'en' => 'Mitigating Brand Exposure'],
        ['name' => 'product_feature_1_text', 'label' => '卖点 1 · 描述', 'type' => 'textarea', 'zh' => '即时形成保护品牌资产的高校准响应。', 'en' => 'Instantly formulate responses that protect brand equity.', 'extra' => ['rows' => 2]],
        ['name' => 'product_feature_2_title', 'label' => '卖点 2 · 标题', 'type' => 'text', 'zh' => '自动化神经工作流', 'en' => 'Automating Neural Workflows'],
        ['name' => 'product_feature_2_text', 'label' => '卖点 2 · 描述', 'type' => 'textarea', 'zh' => '实时情绪分析并触发自动草拟协议。', 'en' => 'Real-time sentiment analysis triggering automated draft protocols.', 'extra' => ['rows' => 2]],
    ], [
        [['param' => 'post_type', 'operator' => '==', 'value' => 'product']],
    ]));

      /* ====================================================================
       * v3.7.5 — 首页字段组大合并（唯一一套，取代以下 3 个互相竞争的组）
       *   - group_front_hero / group_front_modules（v3.7.3 直接注册，已删除）
       *   - group_frontpage_v360（v3.6.0，已删除）
       *   根因：同一前台元素存在多个字段名（如主标题 fp_hero_static 与
       *         fp_hero_title），前台渲染链「v360 非空则旧字段永远不看」，
       *         在旧组里改内容永远不生效；而后台两三套 UI 并存，无法分辨。
       *   规则：
       *     1. 只注册 front-page.php 实际渲染的字段名（v3.6.0 里从未被
       *        渲染的 fp_hero_title / fp_hero_cta_label / fp_hero_cta_url /
       *        fp_faq_subtitle / fp_cta_desc 等死字段不再注册）。
       *     2. 旧字段的历史数据仍在 post meta 中，模板兜底链继续兼容，
       *        已填内容不会丢；在新组里保存一次即自然接管。
       *     3. 2 个 repeater 的 field key 与 v3.6.0 完全一致
       *        （repeater 行数据以 key 存储，key 变更会丢数据）。
       * ==================================================================== */
      $hireai_case_permalink = static function ($post_id, $lang, $fallback) {
          $target_id = (int) $post_id;
          if (function_exists('pll_get_post')) {
              $translated_id = (int) pll_get_post($target_id, $lang);
              if ($translated_id > 0) {
                  $target_id = $translated_id;
              }
          }
          $url = function_exists('get_permalink') ? (string) get_permalink($target_id) : '';
          return $url !== '' ? $url : $fallback;
      };
      $hireai_fp_case_major_url_zh = $hireai_case_permalink(2907, 'zh', '/cases-insights/');
      $hireai_fp_case_major_url_en = $hireai_case_permalink(2986, 'en', '/en/beauty-ecommerce-dtc-visual-design-case/');
      $hireai_fp_case1_url_zh = $hireai_case_permalink(2638, 'zh', '/cases-insights/');
      $hireai_fp_case1_url_en = $hireai_case_permalink(3307, 'en', '/en/robotics-brand-visual-deck-templates/');
      $hireai_fp_case2_url_zh = $hireai_case_permalink(2884, 'zh', '/cases-insights/');
      $hireai_fp_case2_url_en = $hireai_case_permalink(3308, 'en', '/en/manufacturing-30-year-oem-brand/');
      $_front_fields = [
        /* ── ① Hero ── */
        ['name' => 'fp_hero_kicker', 'label' => '① Hero · 眉题', 'type' => 'text', 'zh' => '工匠精神与算法', 'en' => 'Prestige Digital Labor'],
        ['name' => 'fp_hero_static', 'label' => '① Hero · 主标题（常亮行）', 'type' => 'text', 'zh' => '重新定义', 'en' => 'Redefine'],
        ['name' => 'fp_hero_accent_primary', 'label' => '① Hero · 主标题第二行（金色）', 'type' => 'text', 'zh' => '数字', 'en' => 'Digital'],
        ['name' => 'fp_hero_accent_secondary', 'label' => '① Hero · 主标题第三行（金色）', 'type' => 'text', 'zh' => '生产力', 'en' => ''],
        ['name' => 'fp_hero_accent', 'label' => '① Hero · 旧版金色标题（兼容）', 'type' => 'text', 'zh' => '数字生产力', 'en' => 'Digital Productivity'],
        ['name' => 'fp_hero_subtitle', 'label' => '① Hero · 副标题', 'type' => 'textarea', 'zh' => '融合尖端科技与奢华质感，为您打造专属的数字员工矩阵。', 'en' => 'Fusing cutting-edge technology with a luxurious aesthetic to craft your bespoke digital workforce.', 'extra' => ['rows' => 3]],
        ['name' => 'fp_hero_image', 'label' => '① Hero · 背景图片', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'array', 'preview_size' => 'medium']],
        ['name' => 'fp_hero_cta_1_url', 'label' => '① Hero · 主按钮 · 链接', 'type' => 'text', 'zh' => '/ai-employees/', 'en' => '/ai-employees/'],
        ['name' => 'fp_hero_cta_1_title', 'label' => '① Hero · 主按钮 · 文字', 'type' => 'text', 'zh' => '探索系列', 'en' => 'EXPLORE SERIES'],
        ['name' => 'fp_hero_cta_2_url', 'label' => '① Hero · 次按钮 · 链接', 'type' => 'text', 'zh' => '/contact/', 'en' => '/contact/'],
        ['name' => 'fp_hero_cta_2_title', 'label' => '① Hero · 次按钮 · 文字', 'type' => 'text', 'zh' => '定制咨询', 'en' => 'CONSULTATION'],

        /* ── ③ 数字员工区块 ── */
        ['name' => 'fp_products_kicker', 'label' => '③ 数字员工 · 眉题', 'type' => 'text', 'zh' => '认识你的智能团队', 'en' => 'Meet Your AI Specialist Team'],
        ['name' => 'fp_products_title', 'label' => '③ 数字员工 · 标题', 'type' => 'textarea', 'zh' => 'AI数字员工', 'en' => 'AI Digital Employees', 'extra' => ['rows' => 1]],
        ['name' => 'fp_products_subtitle', 'label' => '③ 数字员工 · 副标题', 'type' => 'textarea', 'zh' => '人工引导，AI 执行。了解 AI 数字员工的角色、能力与专业方向，以及他们如何分工协作。', 'en' => 'Human-Guided. AI-Executed. Expert-Reviewed. Understand the roles, capabilities, and specialties of our AI digital employees — and how they collaborate behind the scenes.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_products_group_image', 'label' => '③ 数字员工 · 团队合影（16:9）', 'type' => 'image', 'zh' => 755, 'en' => 755, 'extra' => ['return_format' => 'array', 'preview_size' => 'medium', 'instructions' => '默认使用 5 人团队合影；整张图片链接到下方「探索更多」按钮的同一地址。']],
        ['name' => 'fp_cap_card_title', 'label' => '③ 能力卡 · 标题', 'type' => 'text', 'zh' => '从通用 AI，到专业执行', 'en' => 'From General AI to Specialized Execution'],
        ['name' => 'fp_cap_card_sub', 'label' => '③ 能力卡 · 副标题', 'type' => 'textarea', 'zh' => '专业化 AI 数字员工不只是角色设定，更是一套面向实际工作的能力体系。', 'en' => 'Specialized AI digital employees are more than predefined roles — they are a capability system built for real-world work.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_cap_1_title', 'label' => '③ 能力卡 · 第 1 格标题', 'type' => 'text', 'zh' => '专业角色', 'en' => 'Professional Role'],
        ['name' => 'fp_cap_1_desc', 'label' => '③ 能力卡 · 第 1 格说明', 'type' => 'textarea', 'zh' => '明确职责边界、专业定位与任务目标。', 'en' => 'Clear responsibilities, professional positioning, and task objectives.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_cap_2_title', 'label' => '③ 能力卡 · 第 2 格标题', 'type' => 'text', 'zh' => '工作流与技能', 'en' => 'Workflows & Skills'],
        ['name' => 'fp_cap_2_desc', 'label' => '③ 能力卡 · 第 2 格说明', 'type' => 'textarea', 'zh' => '沉淀专业流程、案例经验与可复用技能。', 'en' => 'Proven processes, case experience, and reusable skill sets.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_cap_3_title', 'label' => '③ 能力卡 · 第 3 格标题', 'type' => 'text', 'zh' => '模型与工具配置', 'en' => 'Models & Tooling'],
        ['name' => 'fp_cap_3_desc', 'label' => '③ 能力卡 · 第 3 格说明', 'type' => 'textarea', 'zh' => '匹配合适的模型与工具，执行具体任务。', 'en' => 'The right models and tools configured to execute each task.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_cap_4_title', 'label' => '③ 能力卡 · 第 4 格标题', 'type' => 'text', 'zh' => '人工专家引导', 'en' => 'Human Expert Guidance'],
        ['name' => 'fp_cap_4_desc', 'label' => '③ 能力卡 · 第 4 格说明', 'type' => 'textarea', 'zh' => '理解需求、协调执行，并审核最终成果。', 'en' => 'Understanding needs, coordinating execution, and reviewing final results.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_cap_directions', 'label' => '③ 能力卡 · 专业方向', 'type' => 'textarea', 'zh' => '专业方向｜内容创作 · 视觉设计 · 品牌营销 · 公共关系 · 数字运营', 'en' => 'Specialties｜Content Creation · Visual Design · Brand Marketing · Public Relations · Digital Operations', 'extra' => ['rows' => 2]],
        ['name' => 'fp_products_explore_label', 'label' => '③ 数字员工 · 按钮文字', 'type' => 'text', 'zh' => '探索更多', 'en' => 'Explore More'],
        ['name' => 'fp_products_explore_url', 'label' => '③ 数字员工 · 按钮链接', 'type' => 'text', 'zh' => '/ai-employees/', 'en' => '/ai-employees/'],

        ['name' => 'fp_prod1_title', 'label' => '③ 员工 1 · 标题', 'type' => 'text', 'zh' => 'Aurelian Prime', 'en' => 'Aurelian Prime'],
        ['name' => 'fp_prod1_desc', 'label' => '③ 员工 1 · 描述', 'type' => 'text', 'zh' => '精英女性数字分身', 'en' => 'Elite female digital avatar'],
        ['name' => 'fp_prod1_badge', 'label' => '③ 员工 1 · 徽标', 'type' => 'text', 'zh' => '限量 01/50', 'en' => 'Edition 01/50'],
        ['name' => 'fp_prod1_image', 'label' => '③ 员工 1 · 图片', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'fp_prod1_url', 'label' => '③ 员工 1 · 链接', 'type' => 'text', 'zh' => '/ai-employees/', 'en' => '/ai-employees/'],
        ['name' => 'fp_prod1_btn', 'label' => '③ 员工 1 · 按钮文字', 'type' => 'text', 'zh' => '探索更多', 'en' => 'Explore More'],

        ['name' => 'fp_prod2_title', 'label' => '③ 员工 2 · 标题', 'type' => 'text', 'zh' => 'Aurelian Executive', 'en' => 'Aurelian Executive'],
        ['name' => 'fp_prod2_desc', 'label' => '③ 员工 2 · 描述', 'type' => 'text', 'zh' => '权威与外交协议', 'en' => 'Authority & diplomacy protocol'],
        ['name' => 'fp_prod2_badge', 'label' => '③ 员工 2 · 徽标', 'type' => 'text', 'zh' => 'Executive Series', 'en' => 'Executive Series'],
        ['name' => 'fp_prod2_image', 'label' => '③ 员工 2 · 图片', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'fp_prod2_url', 'label' => '③ 员工 2 · 链接', 'type' => 'text', 'zh' => '/ai-employees/', 'en' => '/ai-employees/'],
        ['name' => 'fp_prod2_btn', 'label' => '③ 员工 2 · 按钮文字', 'type' => 'text', 'zh' => '探索更多', 'en' => 'Explore More'],

        ['name' => 'fp_prod3_title', 'label' => '③ 员工 3 · 标题', 'type' => 'text', 'zh' => 'Neural Sales Core', 'en' => 'Neural Sales Core'],
        ['name' => 'fp_prod3_desc', 'label' => '③ 员工 3 · 描述', 'type' => 'text', 'zh' => '企业级AI优化', 'en' => 'Enterprise-grade AI optimization'],
        ['name' => 'fp_prod3_badge', 'label' => '③ 员工 3 · 徽标', 'type' => 'text', 'zh' => 'Neural Series', 'en' => 'Neural Series'],
        ['name' => 'fp_prod3_image', 'label' => '③ 员工 3 · 图片', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'fp_prod3_url', 'label' => '③ 员工 3 · 链接', 'type' => 'text', 'zh' => '/ai-employees/', 'en' => '/ai-employees/'],
        ['name' => 'fp_prod3_btn', 'label' => '③ 员工 3 · 按钮文字', 'type' => 'text', 'zh' => '探索更多', 'en' => 'Explore More'],

        /* ── ④ 解决方案区块 ── */
        ['name' => 'fp_solutions_kicker', 'label' => '④ 解决方案 · 眉题', 'type' => 'text', 'zh' => '行业赋能', 'en' => 'Industry Empowerment'],
        ['name' => 'fp_solutions_title', 'label' => '④ 解决方案 · 标题', 'type' => 'textarea', 'zh' => 'AI 解决方案', 'en' => 'AI Solutions', 'extra' => ['rows' => 1]],
        ['name' => 'fp_solutions_subtitle', 'label' => '④ 解决方案 · 副标题', 'type' => 'textarea', 'zh' => '面向多元行业，打造量身定制的智能解决方案。', 'en' => 'Bespoke intelligent solutions across industries.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_solutions_explore_label', 'label' => '④ 解决方案 · 按钮文字', 'type' => 'text', 'zh' => '探索更多', 'en' => 'Explore More'],
        ['name' => 'fp_solutions_explore_url', 'label' => '④ 解决方案 · 按钮链接', 'type' => 'text', 'zh' => '/ai-solutions/', 'en' => '/ai-solutions/'],

        /* 兜底静态方案卡 1-4（repeater 未填或未满 4 张时显示） */

        /* ── ⑤ 案例与洞察区块 ── */
        ['name' => 'fp_cases_kicker', 'label' => '⑤ 案例 · 眉题', 'type' => 'text', 'zh' => '前沿视野', 'en' => 'Frontier Vision'],
        ['name' => 'fp_cases_title', 'label' => '⑤ 案例 · 标题', 'type' => 'textarea', 'zh' => '案例 & 洞察', 'en' => 'Cases & Insights', 'extra' => ['rows' => 1]],
        ['name' => 'fp_cases_subtitle', 'label' => '⑤ 案例 · 副标题', 'type' => 'textarea', 'zh' => '见证数字员工如何改变企业的运营方式。', 'en' => 'See how digital employees transform operations.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_cases_explore_label', 'label' => '⑤ 案例 · 按钮文字', 'type' => 'text', 'zh' => '探索更多', 'en' => 'Explore More'],
        ['name' => 'fp_cases_explore_url', 'label' => '⑤ 案例 · 按钮链接', 'type' => 'text', 'zh' => '/cases-insights/', 'en' => '/cases-insights/'],

        ['name' => 'fp_case_major_label', 'label' => '⑤ 主案例 · 标签', 'type' => 'text', 'zh' => '合作案例', 'en' => 'Partnership Case'],
        ['name' => 'fp_case_major_title', 'label' => '⑤ 主案例 · 标题', 'type' => 'textarea', 'zh' => '美妆电商｜B2C/D2C独立站视觉设计案例｜全案拆解', 'en' => 'Beauty E-commerce | DTC Visual Design Case | KV, Homepage and PDP', 'extra' => ['rows' => 2]],
        ['name' => 'fp_case_major_desc', 'label' => '⑤ 主案例 · 描述', 'type' => 'textarea', 'zh' => '从主视觉、首页到详情页，一套能直接上架的电商视觉。', 'en' => 'Key visual, homepage and product pages — one visual system ready to launch.', 'extra' => ['rows' => 3]],
        ['name' => 'fp_case_major_image', 'label' => '⑤ 主案例 · 图片', 'type' => 'image', 'zh' => 2921, 'en' => 2921, 'extra' => ['return_format' => 'array', 'preview_size' => 'medium']],
        ['name' => 'fp_case_major_url', 'label' => '⑤ 主案例 · 链接', 'type' => 'text', 'zh' => $hireai_fp_case_major_url_zh, 'en' => $hireai_fp_case_major_url_en],

        ['name' => 'fp_case1_tag', 'label' => '⑤ 兜底案例 1 · 标签', 'type' => 'text', 'zh' => '合作案例', 'en' => 'Partnership Case'],
        ['name' => 'fp_case1_title', 'label' => '⑤ 兜底案例 1 · 标题', 'type' => 'textarea', 'zh' => '机器人行业｜视觉设计案例｜品牌视觉与 PPT 模板创作', 'en' => 'Robotics | Visual Design Case | Brand Visual & Deck Templates', 'extra' => ['rows' => 2]],
        ['name' => 'fp_case1_desc', 'label' => '⑤ 兜底案例 1 · 描述', 'type' => 'textarea', 'zh' => '为机器人品牌做一套可复用的视觉与演示模板，从主视觉到页模板一次打通。', 'en' => 'A reusable visual and presentation system for a robotics brand — key visual, page layouts and deck templates in one language.', 'extra' => ['rows' => 3]],
        ['name' => 'fp_case1_image', 'label' => '⑤ 兜底案例 1 · 图片', 'type' => 'image', 'zh' => 2648, 'en' => 2648, 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'fp_case1_url', 'label' => '⑤ 兜底案例 1 · 链接', 'type' => 'text', 'zh' => $hireai_fp_case1_url_zh, 'en' => $hireai_fp_case1_url_en],

        ['name' => 'fp_case2_tag', 'label' => '⑤ 兜底案例 2 · 标签', 'type' => 'text', 'zh' => '合作案例', 'en' => 'Partnership Case'],
        ['name' => 'fp_case2_title', 'label' => '⑤ 兜底案例 2 · 标题', 'type' => 'textarea', 'zh' => '制造业|OEM/ODM代工厂品牌升级案例', 'en' => 'Manufacturing | OEM/ODM Brand Upgrade Case', 'extra' => ['rows' => 2]],
        ['name' => 'fp_case2_desc', 'label' => '⑤ 兜底案例 2 · 描述', 'type' => 'textarea', 'zh' => '把工厂的产能与工艺，翻译成客户看得懂的品牌语言。', 'en' => 'Turning factory capability and process into a brand language clients can read.', 'extra' => ['rows' => 3]],
        ['name' => 'fp_case2_image', 'label' => '⑤ 兜底案例 2 · 图片', 'type' => 'image', 'zh' => 3294, 'en' => 3294, 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'fp_case2_url', 'label' => '⑤ 兜底案例 2 · 链接', 'type' => 'text', 'zh' => $hireai_fp_case2_url_zh, 'en' => $hireai_fp_case2_url_en],

        /* ── ⑥ FAQ 区块 ── */
        ['name' => 'fp_faq_kicker', 'label' => '⑥ FAQ · 标题', 'type' => 'text', 'zh' => '常见问题', 'en' => 'FAQ'],
        ['name' => 'fp_faq_title', 'label' => '⑥ FAQ · 副标题', 'type' => 'textarea', 'zh' => '解答关于数字员工的疑虑，开启智能新纪元。', 'en' => 'Answers to your questions about digital employees.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_faq_explore_label', 'label' => '⑥ FAQ · 按钮文字', 'type' => 'text', 'zh' => '探索更多', 'en' => 'Explore More'],
        ['name' => 'fp_faq_explore_url', 'label' => '⑥ FAQ · 按钮链接', 'type' => 'text', 'zh' => '/faq/', 'en' => '/faq/'],

        ['name' => 'fp_faq0_q', 'label' => '⑥ FAQ · 首条问题（置顶插入）', 'type' => 'textarea', 'zh' => '既然通用大模型和 AI 工具已经很强大，为什么还需要跟聘AI合作"AI员工+人工专家"的模式？', 'en' => 'General AI models and AI tools are already powerful — why do I still need HireAIPeople\'s "AI employees + human experts" model?', 'extra' => ['rows' => 2]],
        ['name' => 'fp_faq0_a', 'label' => '⑥ FAQ · 首条回答（置顶插入）', 'type' => 'textarea', 'zh' => '因为你的时间和专业判断很宝贵。你懂你的行业、客户、业务难题和现场的真实约束；但摸索 AI 工具、学习怎么用、管理复杂的 AI 工作流，会占掉你最擅长的那部分时间。这正是我们的位置：你带来行业知识、目标和真实需求，我们的人工专家作为桥梁，把它们翻译成可执行的方案，协调专属 AI 员工，并审核最终结果。你专注业务，我们专注让 AI 为业务服务。', 'en' => 'Because your time and professional judgment are valuable. You understand your industry, your customers, the problems your business faces, and the real constraints on the ground. But exploring AI tools, learning how to use them, and managing complex AI workflows takes away from the time you spend on what you do best. That is exactly where we come in: you bring the industry knowledge, goals, and real requirements; our human experts act as the bridge, translating them into actionable plans, coordinating dedicated AI employees, and reviewing the final results. You focus on the business — we focus on making AI serve the business.', 'extra' => ['rows' => 4]],

        ['name' => 'fp_faq1_q', 'label' => '⑥ 兜底问答 1 · 问题', 'type' => 'text', 'zh' => '定制一位数字员工需要多长时间？', 'en' => 'How long does it take to customize a digital employee?'],
        ['name' => 'fp_faq1_a', 'label' => '⑥ 兜底问答 1 · 回答', 'type' => 'textarea', 'zh' => '这取决于定制的复杂程度。基础模型微调通常需要2-4周，而完全定制化可能需要8-12周。', 'en' => 'This depends on the complexity of the customization. Basic model fine-tuning typically takes 2-4 weeks, while full customization may require 8-12 weeks.', 'extra' => ['rows' => 4]],
        ['name' => 'fp_faq2_q', 'label' => '⑥ 兜底问答 2 · 问题', 'type' => 'text', 'zh' => '数字员工的知识库可以实时更新吗？', 'en' => "Can a digital employee's knowledge base be updated in real-time?"],
        ['name' => 'fp_faq2_a', 'label' => '⑥ 兜底问答 2 · 回答', 'type' => 'textarea', 'zh' => '是的，我们的系统支持通过API进行实时知识库更新。', 'en' => 'Yes, our system supports real-time knowledge base updates via API.', 'extra' => ['rows' => 4]],
        ['name' => 'fp_faq3_q', 'label' => '⑥ 兜底问答 3 · 问题', 'type' => 'text', 'zh' => '如何保障数据隐私与安全？', 'en' => 'How do you ensure data privacy and security?'],
        ['name' => 'fp_faq3_a', 'label' => '⑥ 兜底问答 3 · 回答', 'type' => 'textarea', 'zh' => '我们采用企业级加密标准，所有交互数据均在本地或专属私有云中处理。', 'en' => 'We employ enterprise-grade encryption standards. All interaction data is processed in local or dedicated private clouds.', 'extra' => ['rows' => 4]],

        ['name' => 'fp_faq4_q', 'label' => '⑥ 兜底问答 4 · 问题', 'type' => 'text', 'zh' => '合作流程和交付周期是怎样的？', 'en' => 'What are the collaboration process and delivery timelines?'],
        ['name' => 'fp_faq4_a', 'label' => '⑥ 兜底问答 4 · 回答', 'type' => 'textarea', 'zh' => '我们通常按照需求梳理、方案确认、制作交付和上线优化四个阶段推进。标准项目一般需要 2–4 周，复杂定制项目会根据功能范围提供专属排期。', 'en' => 'We typically work through requirements, solution confirmation, production delivery, and launch optimization. Standard projects usually take 2–4 weeks, while complex custom projects receive a dedicated schedule based on scope.', 'extra' => ['rows' => 4]],

        ['name' => 'fp_faq5_q', 'label' => '⑥ 兜底问答 5 · 问题', 'type' => 'text', 'zh' => '支持哪些语言和付款方式？', 'en' => 'Which languages and payment methods are supported?'],
        ['name' => 'fp_faq5_a', 'label' => '⑥ 兜底问答 5 · 回答', 'type' => 'textarea', 'zh' => '数字员工目前支持中文、英文等主流语言，可按业务需求扩展语种。我们支持对公转账及主流国际支付方式，具体条款会在合作确认阶段书面明确。', 'en' => 'Digital employees currently support Chinese, English, and other major languages, with additional languages available by business need. We support corporate transfers and major international payment methods; exact terms are confirmed in writing at the engagement stage.', 'extra' => ['rows' => 4]],

        /* ── ⑦ CTA 区块 ── */
        ['name' => 'fp_cta_kicker', 'label' => '⑦ CTA · 眉题', 'type' => 'text', 'zh' => 'AI + 人工，携手共创', 'en' => 'Human Expertise + AI. Creating More Together.'],
        ['name' => 'fp_cta_title', 'label' => '⑦ CTA · 标题', 'type' => 'textarea', 'zh' => '即刻开启 AI 提效之旅', 'en' => 'Start Your AI-Powered Productivity Journey Today.', 'extra' => ['rows' => 1]],
        ['name' => 'fp_cta_subtitle', 'label' => '⑦ CTA · 描述', 'type' => 'textarea', 'zh' => '轻装启程，快速落地', 'en' => 'A simpler way to get started. Faster results, made real.', 'extra' => ['rows' => 2]],
        ['name' => 'fp_cta_button_label', 'label' => '⑦ CTA · 按钮文字', 'type' => 'text', 'zh' => '了解方案&价格', 'en' => 'Explore Solutions & Pricing'],
        ['name' => 'fp_cta_button_url', 'label' => '⑦ CTA · 按钮链接', 'type' => 'text', 'zh' => '/zh/ai-solutions/', 'en' => '/en/ai-solutions-2/'],
        ['name' => 'fp_cta_secondary_button_label', 'label' => '⑦ CTA · 次按钮文字', 'type' => 'text', 'zh' => '联系人工顾问', 'en' => 'Talk to a Human Expert'],
        ['name' => 'fp_cta_secondary_button_url', 'label' => '⑦ CTA · 次按钮链接', 'type' => 'text', 'zh' => '/zh/contact/', 'en' => '/en/contact-2/'],
      ];

      $_front_group = hireai_make_bilingual_group('group_front_page_v375', '首页 — 全部内容（双语）', $_front_fields, [
          [['param' => 'page_type', 'operator' => '==', 'value' => 'front_page']],
          [['param' => 'page_template', 'operator' => '==', 'value' => 'front-page.php']],
      ]);
      array_unshift($_front_group['fields'], [
          'key' => 'field_front_page_editing_note',
          'label' => '数据源说明',
          'name' => '',
          'type' => 'message',
          'message' => 'Polylang 下中英文首页是两个物理页面。中文 URL 读取当前中文页的 _zh 字段，英文 URL 读取当前英文页的 _en 字段；请在对应物理页和对应语言 Tab 编辑。',
          'esc_html' => true,
      ]);

      /* ── 2 个 repeater 原样并入（field key 必须与 v3.6.0 一致，行数据以 key 存储） ── */
      $_front_group['fields'][] = [
          'key'           => 'field_fp_cases_minor_repeater',
          'label'         => '⑤ 小案例列表（最多 6 张 · 未填时回退到兜底案例 1-2）',
          'name'          => 'fp_cases_minor_repeater',
          'type'          => 'repeater',
          'max'           => 6,
          'layout'        => 'row',
          'button_label'  => '添加一张小案例',
          'sub_fields'    => [
              ['key' => 'field_fp_cases_minor_title_zh', 'label' => '标题 · 中',  'name' => 'title_zh', 'type' => 'text'],
              ['key' => 'field_fp_cases_minor_title_en', 'label' => 'Title · EN', 'name' => 'title_en', 'type' => 'text'],
              ['key' => 'field_fp_cases_minor_tag_zh',   'label' => '标签 · 中',  'name' => 'tag_zh',   'type' => 'text'],
              ['key' => 'field_fp_cases_minor_tag_en',   'label' => 'Tag · EN',   'name' => 'tag_en',   'type' => 'text'],
              ['key' => 'field_fp_cases_minor_desc_zh',  'label' => '描述 · 中',  'name' => 'desc_zh',  'type' => 'textarea', 'rows' => 2],
              ['key' => 'field_fp_cases_minor_desc_en',  'label' => 'Description · EN', 'name' => 'desc_en', 'type' => 'textarea', 'rows' => 2],
              ['key' => 'field_fp_cases_minor_image',    'label' => '图片（中英共用）', 'name' => 'image', 'type' => 'image', 'return_format' => 'array', 'preview_size' => 'medium'],
              ['key' => 'field_fp_cases_minor_url',      'label' => '链接（旧版兼容 · 中英共用）', 'name' => 'url', 'type' => 'url'],
              ['key' => 'field_fp_cases_minor_url_zh',   'label' => '链接 · 中',  'name' => 'url_zh', 'type' => 'url'],
              ['key' => 'field_fp_cases_minor_url_en',   'label' => 'Link · EN',  'name' => 'url_en', 'type' => 'url'],
          ],
      ];
      $_front_group['fields'][] = [
          'key'           => 'field_fp_faq_repeater',
          'label'         => '⑥ FAQ 问答列表（最多 10 题 · 不足 5 题时回退到兜底问答 1-5）',
          'name'          => 'fp_faq_repeater',
          'type'          => 'repeater',
          'max'           => 10,
          'layout'        => 'row',
          'button_label'  => '添加一道 FAQ',
          'sub_fields'    => [
              ['key' => 'field_fp_faq_question_zh', 'label' => '问题 · 中',  'name' => 'question_zh', 'type' => 'text'],
              ['key' => 'field_fp_faq_question_en', 'label' => 'Question · EN', 'name' => 'question_en', 'type' => 'text'],
              ['key' => 'field_fp_faq_answer_zh',   'label' => '回答 · 中',  'name' => 'answer_zh',   'type' => 'textarea', 'rows' => 3],
              ['key' => 'field_fp_faq_answer_en',   'label' => 'Answer · EN', 'name' => 'answer_en',   'type' => 'textarea', 'rows' => 3],
          ],
      ];

      $_front_group['menu_order'] = 5;
      $_front_group['position'] = 'normal';
      $_front_group['style'] = 'default';
      $_front_group['label_placement'] = 'top';
      $_front_group['instruction_placement'] = 'label';
      $_front_group['hide_on_screen'] = ['the_content', 'excerpt', 'discussion', 'comments', 'revisions', 'author', 'format', 'page_attributes'];

      acf_add_local_field_group($_front_group);

      /* ---- v3.11.3: 数字员工区展示数量（独立于解决方案推荐） ---- */
      acf_add_local_field_group([
          'key'      => 'group_front_products_limit_v3113',
          'title'    => '首页 · 数字员工区设置',
          'fields'   => [
              [
                  'key'           => 'field_fp_products_count_v3113',
                  'label'         => '精选数字员工数量上限',
                  'name'          => 'fp_products_count',
                  'type'          => 'number',
                  'default_value' => 8,
                  'min'           => 1,
                  'max'           => 24,
                  'step'          => 1,
                  'instructions'  => '首页按精选商品和排序结果最多显示该数量；留空或设为 0 时使用默认 8。',
              ],
          ],
          'location' => [
              [['param' => 'page_type', 'operator' => '==', 'value' => 'front_page']],
              [['param' => 'page_template', 'operator' => '==', 'value' => 'front-page.php']],
          ],
          'menu_order'            => 4,
          'position'              => 'side',
          'style'                 => 'default',
          'label_placement'       => 'top',
          'instruction_placement' => 'label',
      ]);

      /* ---- v3.6.0-B: Polylang 商品记录 + 首页推荐 ---- */
      acf_add_local_field_group([
          'key'      => 'group_product_featured_v360',
          'title'    => 'AI 解决方案商品记录 + 首页推荐',
          'fields'   => [
              [
                  'key' => 'field_product_polylang_note',
                  'label' => '数据来源',
                  'name' => '',
                  'type' => 'message',
                  'message' => '商品标题、摘要、正文和语言跟随当前 Polylang 商品记录；中英文请分别编辑对应翻译商品。下方字段仅作为旧双语单商品数据的兼容 fallback。',
                  'esc_html' => true,
              ],
              ['key' => 'field_sol_title_zh',             'label' => '兼容标题 · 中（仅旧数据 fallback）',        'name' => 'sol_title_zh',             'type' => 'text'],
              ['key' => 'field_sol_title_en',             'label' => 'Legacy Title · EN',                         'name' => 'sol_title_en',             'type' => 'text'],
              ['key' => 'field_sol_desc_zh',              'label' => '兼容描述 · 中（仅旧数据 fallback）',        'name' => 'sol_desc_zh',              'type' => 'textarea', 'rows' => 3],
              ['key' => 'field_sol_desc_en',              'label' => 'Legacy Description · EN',                   'name' => 'sol_desc_en',              'type' => 'textarea', 'rows' => 3],
              ['key' => 'field_sol_tag_zh',               'label' => '兼容标签 · 中（仅旧数据 fallback）',        'name' => 'sol_tag_zh',               'type' => 'text'],
              ['key' => 'field_sol_tag_en',               'label' => 'Legacy Tag · EN',                           'name' => 'sol_tag_en',               'type' => 'text'],
              [
                  'key'           => 'field_sol_featured_on_home',
                  'label'         => '★ 首页推荐开关（默认未勾选；勾选后此商品会被 front-page 解决方案区拉取）',
                  'name'          => 'sol_featured_on_home',
                  'type'          => 'true_false',
                  'default_value' => 0,
                  'ui'            => 1,
                  'ui_on_text'    => '推荐上首页',
                  'ui_off_text'   => '不上首页',
              ],
              [
                  'key'           => 'field_sol_featured_order',
                  'label'         => '首页推荐排序（数字越小越靠前；默认 99）',
                  'name'          => 'sol_featured_order',
                  'type'          => 'number',
                  'default_value' => 99,
                  'min'           => 1,
                  'max'           => 99,
                  'step'          => 1,
              ],
          ],
          'location' => [
              [['param' => 'post_type', 'operator' => '==', 'value' => 'product']],
          ],
          'menu_order'            => 10,
          'position'              => 'normal',
          'style'                 => 'default',
          'label_placement'       => 'top',
          'instruction_placement' => 'label',
          'hide_on_screen'        => [],
      ]);

    /* ---- 10. 站点选项（页脚，ACF Pro Options Page）---- */
    if (function_exists('acf_add_options_page')) {
        acf_add_options_page([
            'page_title' => '站点设置',
            'menu_title' => '站点设置',
            'menu_slug'  => 'hireai-settings',
            'capability' => 'manage_options',
            'icon_url'   => 'dashicons-admin-generic',
        ]);
    }

    acf_add_local_field_group(hireai_make_bilingual_group('group_site_options', '站点设置 — 全局内容', [
        ['name' => 'header_logo', 'label' => '页眉 Logo', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url']],
        ['name' => 'header_brand_label', 'label' => '页眉 · 品牌 aria-label（Logo 链接）', 'type' => 'text', 'zh' => '聘AI（Hire AI People）', 'en' => 'Hire AI People'],
        ['name' => 'header_logo_alt', 'label' => '页眉 · Logo alt 文本', 'type' => 'text', 'zh' => '聘AI（Hire AI People）', 'en' => 'Hire AI People'],

        ['name' => 'footer_logo', 'label' => '页脚 Logo', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url']],
        ['name' => 'header_cta_label', 'label' => '页眉CTA按钮文字', 'type' => 'text', 'zh' => '预约咨询', 'en' => 'Consultation'],
        ['name' => 'header_cta_url', 'label' => '页眉CTA按钮链接', 'type' => 'text', 'zh' => '/contact/', 'en' => '/contact/'],
        ['name' => 'header_consult_label', 'label' => '页眉咨询按钮文字', 'type' => 'text', 'zh' => '预约咨询', 'en' => 'Consultation'],
        /* ★ v3.5.5 新增：6 个导航项双语 ACF 标签（hireai_fallback_nav 后台可编辑） */
        ['name' => 'nav_item_home_label', 'label' => '导航 · 首页', 'type' => 'text', 'zh' => '首页', 'en' => 'Home'],
        ['name' => 'nav_item_ai-employees_label', 'label' => '导航 · AI 数字员工', 'type' => 'text', 'zh' => 'AI 数字员工', 'en' => 'AI Employees'],
        ['name' => 'nav_item_ai-solutions_label', 'label' => '导航 · AI 解决方案商城', 'type' => 'text', 'zh' => 'AI 解决方案商城', 'en' => 'AI Solutions'],
        ['name' => 'nav_item_cases-insights_label', 'label' => '导航 · 案例与洞察', 'type' => 'text', 'zh' => '案例与洞察', 'en' => 'Cases & Insights'],
        ['name' => 'nav_item_faq_label', 'label' => '导航 · 常见问题', 'type' => 'text', 'zh' => '常见问题', 'en' => 'FAQ'],
        ['name' => 'nav_item_contact_label', 'label' => '导航 · 联系我们', 'type' => 'text', 'zh' => '联系我们', 'en' => 'Contact'],
        ['name' => 'footer_copyright', 'label' => '版权信息', 'type' => 'text', 'zh' => '© 2026 聘AI（Hire AI People）。保留所有权利。', 'en' => '© 2026 Hire AI People. All rights reserved.'],
        ['name' => 'footer_slogan', 'label' => '品牌 Slogan', 'type' => 'text', 'zh' => '雇佣智慧 · 臻于艺术', 'en' => 'Hire Intelligence, Artfully Employed.'],
        ['name' => 'footer_desc', 'label' => '页脚介绍', 'type' => 'textarea', 'zh' => 'AI 数字员工与 AI 解决方案平台——以极简奢华之姿，重塑企业智能雇佣。', 'en' => 'A platform for AI digital employees and AI solutions—reshaping intelligent hiring with minimalist luxury.', 'extra' => ['rows' => 3]],
        ['name' => 'header_account_label', 'label' => '页眉 · 我的账户 按钮文字', 'type' => 'text', 'zh' => '我的账户', 'en' => 'MY ACCOUNT'],
        ['name' => 'header_lang_label', 'label' => '页眉 · 语言切换按钮（当前中文时显示）', 'type' => 'text', 'zh' => 'EN / 中', 'en' => '中 / EN'],
        ['name' => 'header_skip_link', 'label' => '页眉 · 跳到主要内容', 'type' => 'text', 'zh' => '跳到主要内容', 'en' => 'Skip to content'],
        ['name' => 'header_nav_aria_primary', 'label' => '页眉 · 主导航 aria', 'type' => 'text', 'zh' => '主导航', 'en' => 'Primary navigation'],
        ['name' => 'header_nav_aria_mobile', 'label' => '页眉 · 移动端导航 aria', 'type' => 'text', 'zh' => '移动端导航', 'en' => 'Mobile navigation'],
        ['name' => 'header_menu_toggle_aria', 'label' => '页眉 · 汉堡菜单 aria', 'type' => 'text', 'zh' => '切换菜单', 'en' => 'Toggle menu'],
        ['name' => 'header_menu_close_aria', 'label' => '页眉 · 关闭菜单 aria', 'type' => 'text', 'zh' => '关闭菜单', 'en' => 'Close menu'],
        ['name' => 'footer_nav_aria', 'label' => '页脚 · 页脚导航 aria', 'type' => 'text', 'zh' => '页脚导航', 'en' => 'Footer navigation'],
        ['name' => 'footer_privacy_label', 'label' => '页脚 · 隐私政策 文字', 'type' => 'text', 'zh' => '隐私政策', 'en' => 'Privacy Policy'],
        ['name' => 'footer_privacy_url', 'label' => '页脚 · 隐私政策 链接', 'type' => 'text', 'zh' => '/privacy-policy/', 'en' => '/privacy-policy/'],
        ['name' => 'footer_terms_label', 'label' => '页脚 · 服务条款 文字', 'type' => 'text', 'zh' => '服务条款', 'en' => 'Terms of Service'],
        ['name' => 'footer_terms_url', 'label' => '页脚 · 服务条款 链接', 'type' => 'text', 'zh' => '/terms/', 'en' => '/terms/'],
        ['name' => 'footer_refund_label', 'label' => '页脚 · 退换政策 文字', 'type' => 'text', 'zh' => '退换政策', 'en' => 'Refund Policy'],
        ['name' => 'footer_refund_url', 'label' => '页脚 · 退换政策 链接', 'type' => 'text', 'zh' => '/refund-policy/', 'en' => '/refund-policy/'],
        ['name' => 'footer_legal_label', 'label' => '页脚 · 法律声明 文字', 'type' => 'text', 'zh' => '法律声明', 'en' => 'Legal Notice'],
        ['name' => 'footer_legal_url', 'label' => '页脚 · 法律声明 链接', 'type' => 'text', 'zh' => '/legal/', 'en' => '/legal/'],
        ['name' => 'footer_invite_label', 'label' => '页脚 · 邀约礼遇 文字', 'type' => 'text', 'zh' => '邀约礼遇', 'en' => 'Invite & Earn'],
        ['name' => 'footer_invite_url', 'label' => '页脚 · 邀约礼遇 链接', 'type' => 'text', 'zh' => '/zh/contact/#invite-earn', 'en' => '/en/contact/#invite-earn'],
        ['name' => 'footer_license_label', 'label' => '页脚 · 版权与转载 文字', 'type' => 'text', 'zh' => '版权与转载', 'en' => 'Copyright & Reuse'],
        ['name' => 'footer_license_url', 'label' => '页脚 · 版权与转载 链接', 'type' => 'text', 'zh' => '/copyright/', 'en' => '/copyright/'],
        ['name' => 'footer_social_public_aria', 'label' => '页脚 · 社交图标 1 aria', 'type' => 'text', 'zh' => '公开', 'en' => 'Public'],
        ['name' => 'footer_social_diamond_aria', 'label' => '页脚 · 社交图标 2 aria', 'type' => 'text', 'zh' => '钻石', 'en' => 'Diamond'],
        ['name' => 'footer_social_token_aria', 'label' => '页脚 · 社交图标 3 aria', 'type' => 'text', 'zh' => '代币', 'en' => 'Token'],
    ], [
        [['param' => 'options_page', 'operator' => '==', 'value' => 'hireai-settings']],
    ]));

    acf_add_local_field_group([
        'key' => 'group_site_social_links',
        'title' => '站点设置 — 页脚社交链接',
        'fields' => [
            ['key' => 'field_footer_social_public_url', 'label' => '页脚 · 社交图标 1 URL', 'name' => 'footer_social_public_url', 'type' => 'url'],
            ['key' => 'field_footer_social_diamond_url', 'label' => '页脚 · 社交图标 2 URL', 'name' => 'footer_social_diamond_url', 'type' => 'url'],
            ['key' => 'field_footer_social_token_url', 'label' => '页脚 · 社交图标 3 URL', 'name' => 'footer_social_token_url', 'type' => 'url'],
        ],
        'location' => [
            [['param' => 'options_page', 'operator' => '==', 'value' => 'hireai-settings']],
        ],
        'menu_order' => 11,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
    ]);

    /* ---- 10.1 邀约礼遇（v3.14.9）：邀请链接落地后的跳转地址 ---- */
    acf_add_local_field_group([
        'key'   => 'group_invite_settings',
        'title' => '邀约礼遇 — 邀请链接',
        'fields' => [
            [
                'key'           => 'field_invite_signup_url',
                'label'         => '邀请注册跳转地址',
                'name'          => 'invite_signup_url',
                'type'          => 'text',
                'instructions'  => '留空时跳转 WooCommerce 账户页（已开启注册）；可填相对路径（如 /register/）或完整 URL。英文站会按 Polylang 规则本地化；没有注册页时回退到首页并带 ?invite=邀请码。',
            ],
        ],
        'location' => [
            [['param' => 'options_page', 'operator' => '==', 'value' => 'hireai-settings']],
        ],
        'menu_order'            => 12,
        'position'              => 'normal',
        'style'                 => 'default',
        'label_placement'       => 'top',
        'instruction_placement' => 'label',
    ]);

    /* ---- 11. 咨询通道（v3.13.0，ACF Options Page）---- */
    if (function_exists('acf_add_options_page')) {
        acf_add_options_page([
            'page_title' => '咨询通道',
            'menu_title' => '咨询通道',
            'menu_slug'  => 'hireai-consult',
            'capability' => 'manage_options',
            'icon_url'   => 'dashicons-format-chat',
            'position'   => 59,
        ]);
    }

    acf_add_local_field_group([
        'key'   => 'group_consult_channels',
        'title' => '咨询通道 — 三通道配置',
        'fields' => [
            [
                'key'           => 'field_consult_enabled',
                'label'         => '启用「立即咨询」按钮',
                'name'          => 'consult_enabled',
                'type'          => 'true_false',
                'default_value' => 1,
                'ui'            => 1,
                'ui_on_text'    => '启用',
                'ui_off_text'   => '关闭',
                'instructions'  => '关闭后全站商品页不显示「立即咨询」按钮。',
            ],
            [
                'key'           => 'field_consult_wechat_qr',
                'label'         => '微信二维码（个人微信 / 企业微信活码）',
                'name'          => 'consult_wechat_qr',
                'type'          => 'image',
                'return_format' => 'url',
                'preview_size'  => 'medium',
                'instructions'  => '留空且未填下方链接时，微信块自动隐藏。后续换企业微信只需替换此图，不改代码。',
            ],
            [
                'key'          => 'field_consult_wechat_link',
                'label'        => '微信客服链接（可选，优先生效）',
                'name'         => 'consult_wechat_link',
                'type'         => 'url',
                'instructions' => '填写后优先使用链接（企业微信「微信客服」接入链接），不再显示二维码；留空则使用二维码。',
            ],
            [
                'key'          => 'field_consult_whatsapp',
                'label'        => 'WhatsApp 号码',
                'name'         => 'consult_whatsapp',
                'type'         => 'text',
                'instructions' => '只填数字含国家码，例如 8613800000000。留空则隐藏 WhatsApp 块。',
            ],
            [
                'key'           => 'field_consult_form_url',
                'label'         => '表单兜底链接',
                'name'          => 'consult_form_url',
                'type'          => 'url',
                'default_value' => '/contact/',
                'instructions'  => '留空时默认使用 /contact/（按当前语言解析）；需要彻底关闭表单块请勾选下一项。',
            ],
            [
                'key'           => 'field_consult_hide_form',
                'label'         => '隐藏表单通道',
                'name'          => 'consult_hide_form',
                'type'          => 'true_false',
                'default_value' => 0,
                'ui'            => 1,
                'ui_on_text'    => '隐藏',
                'ui_off_text'   => '显示',
                'instructions'  => '勾选后不再显示表单兜底块；微信 / WhatsApp 已配置时仍会显示。默认关闭，表单通道使用 /contact/。',
            ],
        ],
        'location' => [
            [['param' => 'options_page', 'operator' => '==', 'value' => 'hireai-consult']],
        ],
        'menu_order'            => 0,
        'position'              => 'normal',
        'style'                 => 'default',
        'label_placement'       => 'top',
        'instruction_placement' => 'label',
    ]);

    acf_add_local_field_group(hireai_make_bilingual_group('group_consult_copy', '咨询通道 — 弹层文案与按钮', [
        ['name' => 'consult_cta_label', 'label' => '商品页 · 立即咨询按钮', 'type' => 'text', 'zh' => '立即咨询', 'en' => 'Talk to Us'],
        ['name' => 'consult_buy_label', 'label' => '商品页 · 立即购买按钮', 'type' => 'text', 'zh' => '立即购买', 'en' => 'Buy Now'],
        ['name' => 'consult_modal_title', 'label' => '弹层 · 标题', 'type' => 'text', 'zh' => '选择你方便的方式', 'en' => 'Pick whatever is easiest'],
        ['name' => 'consult_wechat_heading', 'label' => '弹层 · 微信小标题', 'type' => 'text', 'zh' => '微信', 'en' => 'WeChat'],
        ['name' => 'consult_wechat_note', 'label' => '弹层 · 微信扫码说明（{product} 会替换为商品名）', 'type' => 'text', 'zh' => '扫码添加，备注：{product}', 'en' => 'Scan to add, note: {product}'],
        ['name' => 'consult_wechat_link_label', 'label' => '弹层 · 微信链接按钮', 'type' => 'text', 'zh' => '打开微信咨询', 'en' => 'Open WeChat'],
        ['name' => 'consult_whatsapp_label', 'label' => '弹层 · WhatsApp 按钮', 'type' => 'text', 'zh' => 'WhatsApp 咨询', 'en' => 'Chat on WhatsApp'],
        ['name' => 'consult_wa_text', 'label' => '弹层 · WhatsApp 预填文案（{product} / {price}）', 'type' => 'text', 'zh' => '你好，我想了解 {product}（{price}）', 'en' => "Hi, I'd like to know more about {product} ({price})"],
        ['name' => 'consult_form_label', 'label' => '弹层 · 表单兜底按钮', 'type' => 'text', 'zh' => '留个需求，我们联系你', 'en' => "Leave a request, we'll reach out"],
        ['name' => 'consult_form_note', 'label' => '弹层 · 表单兜底说明', 'type' => 'text', 'zh' => '提交后工作日 10:00–19:00 回复', 'en' => 'We reply on weekdays, 10:00–19:00'],
        ['name' => 'consult_close_label', 'label' => '弹层 · 关闭按钮 aria', 'type' => 'text', 'zh' => '关闭', 'en' => 'Close'],
    ], [
        [['param' => 'options_page', 'operator' => '==', 'value' => 'hireai-consult']],
    ]));

    /* ---- 12. 网站改造落地页（v3.13.0）---- */
    acf_add_local_field_group(hireai_make_bilingual_group('group_site_rescue', '网站改造落地页 — 文案与价格', [
        ['name' => 'sr_hero_kicker', 'label' => 'Hero · Kicker', 'type' => 'text', 'zh' => 'WEBSITE RESCUE', 'en' => 'WEBSITE RESCUE'],
        ['name' => 'sr_hero_title', 'label' => 'Hero · 标题', 'type' => 'text', 'zh' => '你的网站，改一句话要等多久？', 'en' => 'How long does one line change take on your site?'],
        ['name' => 'sr_hero_subtitle', 'label' => 'Hero · 副标题', 'type' => 'textarea', 'zh' => '把「只能看」的网站，变成你自己能改的资产。', 'en' => 'Turn a view-only website into an asset you can edit yourself.', 'extra' => ['rows' => 2]],
        ['name' => 'sr_hero_cta_check', 'label' => 'Hero · 按钮 1', 'type' => 'text', 'zh' => '先做免费体检', 'en' => 'Run the free check'],
        ['name' => 'sr_hero_cta_price', 'label' => 'Hero · 按钮 2', 'type' => 'text', 'zh' => '查看方案与价格', 'en' => 'See plans & pricing'],

        ['name' => 'sr_symptoms_kicker', 'label' => '症状区 · Kicker', 'type' => 'text', 'zh' => '三种症状', 'en' => 'Three symptoms'],
        ['name' => 'sr_symptoms_title', 'label' => '症状区 · 标题', 'type' => 'text', 'zh' => '网站是不是也这样？', 'en' => 'Does this sound familiar?'],
        ['name' => 'sr_symptom_1_title', 'label' => '症状 1 · 标题', 'type' => 'text', 'zh' => '改一句话要找人等排期', 'en' => 'Every small change waits in a queue'],
        ['name' => 'sr_symptom_1_desc', 'label' => '症状 1 · 说明', 'type' => 'textarea', 'zh' => '一个标题、一张图，都要发消息、等回复、排工期。', 'en' => 'Even a headline or an image means a message, a reply, and a schedule.', 'extra' => ['rows' => 3]],
        ['name' => 'sr_symptom_2_title', 'label' => '症状 2 · 标题', 'type' => 'text', 'zh' => '后台字段乱到不敢动', 'en' => 'The admin is too messy to touch'],
        ['name' => 'sr_symptom_2_desc', 'label' => '症状 2 · 说明', 'type' => 'textarea', 'zh' => '字段名是英文缩写，编辑器和前台对不上，改错一次就要回滚。', 'en' => 'Cryptic field names, no clear mapping to the page, and one wrong edit means a rollback.', 'extra' => ['rows' => 3]],
        ['name' => 'sr_symptom_3_title', 'label' => '症状 3 · 标题', 'type' => 'text', 'zh' => '一次更新就白屏', 'en' => 'One update and the site goes blank'],
        ['name' => 'sr_symptom_3_desc', 'label' => '症状 3 · 说明', 'type' => 'textarea', 'zh' => '没有备份、没有回滚、没有更新记录，出了问题只能等救火。', 'en' => 'No backup, no rollback, no update history — when it breaks, everyone waits for a rescue.', 'extra' => ['rows' => 3]],

        ['name' => 'sr_steps_kicker', 'label' => '步骤区 · Kicker', 'type' => 'text', 'zh' => '我们做什么', 'en' => 'What we do'],
        ['name' => 'sr_steps_title', 'label' => '步骤区 · 标题', 'type' => 'text', 'zh' => '四步，把网站交还给你', 'en' => 'Four steps to hand the site back to you'],
        ['name' => 'sr_step_1_title', 'label' => '步骤 1 · 标题', 'type' => 'text', 'zh' => '内容盘点', 'en' => 'Content audit'],
        ['name' => 'sr_step_1_desc', 'label' => '步骤 1 · 说明', 'type' => 'textarea', 'zh' => '把现有页面、栏目、图片和 SEO 资产逐项登记，明确哪些保留、哪些合并。', 'en' => 'We inventory every page, section, image and SEO asset, then decide what stays and what merges.', 'extra' => ['rows' => 3]],
        ['name' => 'sr_step_2_title', 'label' => '步骤 2 · 标题', 'type' => 'text', 'zh' => '字段化', 'en' => 'Field modelling'],
        ['name' => 'sr_step_2_desc', 'label' => '步骤 2 · 说明', 'type' => 'textarea', 'zh' => '把可编辑内容拆成有中文说明的后台字段，图文、案例、SEO 都对应到具体位置。', 'en' => 'Editable content becomes labelled admin fields mapped to exact page positions.', 'extra' => ['rows' => 3]],
        ['name' => 'sr_step_3_title', 'label' => '步骤 3 · 标题', 'type' => 'text', 'zh' => '结构重构', 'en' => 'Structural rebuild'],
        ['name' => 'sr_step_3_desc', 'label' => '步骤 3 · 说明', 'type' => 'textarea', 'zh' => '在不丢内容与 URL 的前提下整理模板、组件和双语结构。', 'en' => 'Templates, components and bilingual structure are rebuilt without losing content or URLs.', 'extra' => ['rows' => 3]],
        ['name' => 'sr_step_4_title', 'label' => '步骤 4 · 标题', 'type' => 'text', 'zh' => '一键更新与培训', 'en' => 'One-click updates & training'],
        ['name' => 'sr_step_4_desc', 'label' => '步骤 4 · 说明', 'type' => 'textarea', 'zh' => '交付更新记录、回滚路径和一次后台培训，让你自己就能改。', 'en' => 'You get an update history, a rollback path and a hands-on admin training session.', 'extra' => ['rows' => 3]],

        ['name' => 'sr_pricing_kicker', 'label' => '价格区 · Kicker', 'type' => 'text', 'zh' => '方案与价格', 'en' => 'Plans & pricing'],
        ['name' => 'sr_pricing_title', 'label' => '价格区 · 标题', 'type' => 'text', 'zh' => '按站点现状选，不按报价猜', 'en' => 'Choose by scope, not by guesswork'],
        ['name' => 'sr_pricing_note', 'label' => '价格区 · 说明', 'type' => 'text', 'zh' => '价格为含税人民币，最终以评估后的书面报价为准。', 'en' => 'Prices are in CNY and confirmed by a written quote after assessment.'],
        ['name' => 'sr_price_1_name', 'label' => '价格 1 · 名称', 'type' => 'text', 'zh' => '标准改造', 'en' => 'Standard Rescue'],
        ['name' => 'sr_price_1_scope', 'label' => '价格 1 · 范围', 'type' => 'text', 'zh' => '≤12 页', 'en' => 'Up to 12 pages'],
        ['name' => 'sr_price_1_price', 'label' => '价格 1 · 价格', 'type' => 'text', 'zh' => '¥38,000', 'en' => '¥38,000'],
        ['name' => 'sr_price_1_note', 'label' => '价格 1 · 备注', 'type' => 'text', 'zh' => '适合内容结构清晰的企业站', 'en' => 'For corporate sites with a clear structure'],
        ['name' => 'sr_price_2_name', 'label' => '价格 2 · 名称', 'type' => 'text', 'zh' => '全面改造', 'en' => 'Full Rescue'],
        ['name' => 'sr_price_2_scope', 'label' => '价格 2 · 范围', 'type' => 'text', 'zh' => '≤25 页 + 中英双语 + 电商', 'en' => 'Up to 25 pages + bilingual + e-commerce'],
        ['name' => 'sr_price_2_price', 'label' => '价格 2 · 价格', 'type' => 'text', 'zh' => '¥68,000', 'en' => '¥68,000'],
        ['name' => 'sr_price_2_note', 'label' => '价格 2 · 备注', 'type' => 'text', 'zh' => '适合多语言与商品并存的站点', 'en' => 'For sites with multilingual content and products'],
        ['name' => 'sr_price_3_name', 'label' => '价格 3 · 名称', 'type' => 'text', 'zh' => '长期托管（月付）', 'en' => 'Care Plan (Monthly)'],
        ['name' => 'sr_price_3_scope', 'label' => '价格 3 · 范围', 'type' => 'text', 'zh' => '持续维护、更新与支持', 'en' => 'Ongoing maintenance, updates and support'],
        ['name' => 'sr_price_3_price', 'label' => '价格 3 · 价格', 'type' => 'text', 'zh' => '¥4,800/月', 'en' => '¥4,800/mo'],
        ['name' => 'sr_price_3_note', 'label' => '价格 3 · 备注', 'type' => 'text', 'zh' => '按月付，随时可停', 'en' => 'Monthly, cancel anytime'],
        ['name' => 'sr_price_4_name', 'label' => '价格 4 · 名称', 'type' => 'text', 'zh' => '长期托管（年付）', 'en' => 'Care Plan (Annual)'],
        ['name' => 'sr_price_4_scope', 'label' => '价格 4 · 范围', 'type' => 'text', 'zh' => '全年维护与优先响应', 'en' => 'A full year of maintenance and priority response'],
        ['name' => 'sr_price_4_price', 'label' => '价格 4 · 价格', 'type' => 'text', 'zh' => '¥48,000/年', 'en' => '¥48,000/yr'],
        ['name' => 'sr_price_4_note', 'label' => '价格 4 · 备注', 'type' => 'text', 'zh' => '年付相当于省两个月', 'en' => 'Annual billing saves two months'],
        ['name' => 'sr_price_5_name', 'label' => '价格 5 · 名称', 'type' => 'text', 'zh' => '紧急接管（48 小时）', 'en' => 'Emergency Takeover (48h)'],
        ['name' => 'sr_price_5_scope', 'label' => '价格 5 · 范围', 'type' => 'text', 'zh' => '48 小时内接管并恢复可维护状态', 'en' => 'Takeover and restore maintainability within 48 hours'],
        ['name' => 'sr_price_5_price', 'label' => '价格 5 · 价格', 'type' => 'text', 'zh' => '¥8,800', 'en' => '¥8,800'],
        ['name' => 'sr_price_5_note', 'label' => '价格 5 · 备注', 'type' => 'text', 'zh' => '适合更新事故或服务商失联', 'en' => 'For update incidents or a vanished agency'],

        ['name' => 'sr_anchor_title', 'label' => '对比锚点 · 标题', 'type' => 'text', 'zh' => '重做，还是改造？', 'en' => 'Rebuild, or rescue?'],
        ['name' => 'sr_anchor_rebuild', 'label' => '对比锚点 · 重做', 'type' => 'textarea', 'zh' => '重做定制站：¥20,000–60,000，周期长，内容与 SEO 容易断档。', 'en' => 'Rebuilding a custom site: ¥20,000–60,000, longer timeline, and content/SEO continuity is easily lost.', 'extra' => ['rows' => 2]],
        ['name' => 'sr_anchor_rescue', 'label' => '对比锚点 · 改造', 'type' => 'textarea', 'zh' => '改造：¥38,000 起，保留现有内容与 SEO，交付后你自己能改。', 'en' => 'Rescue: from ¥38,000, keeping existing content and SEO, handed back editable.', 'extra' => ['rows' => 2]],

        ['name' => 'sr_boundary_title', 'label' => '交付边界 · 标题', 'type' => 'text', 'zh' => '交付边界', 'en' => 'Delivery boundaries'],
        ['name' => 'sr_boundary_1', 'label' => '交付边界 1', 'type' => 'text', 'zh' => '页面数：标准 ≤12 页 / 全面 ≤25 页，超出 ¥800/页', 'en' => 'Page count: Standard ≤12 pages / Full ≤25 pages; ¥800 per extra page'],
        ['name' => 'sr_boundary_2', 'label' => '交付边界 2', 'type' => 'text', 'zh' => '改稿：2 轮，第 3 轮起按次计费', 'en' => 'Revisions: 2 rounds included; from round 3 billed per round'],
        ['name' => 'sr_boundary_3', 'label' => '交付边界 3', 'type' => 'text', 'zh' => '不含：文案撰写、拍摄修图、第三方系统对接、新页面设计', 'en' => 'Not included: copywriting, photography/retouching, third-party integrations, new page design'],
        ['name' => 'sr_boundary_4', 'label' => '交付边界 4', 'type' => 'text', 'zh' => '周期：标准 2–3 周 / 全面 4–6 周（自素材齐备起算）', 'en' => 'Timeline: 2–3 weeks standard / 4–6 weeks full, from asset readiness'],
        ['name' => 'sr_boundary_5', 'label' => '交付边界 5', 'type' => 'text', 'zh' => '响应：工作日 10:00–19:00，非即时响应', 'en' => 'Response: weekdays 10:00–19:00, not instant'],

        ['name' => 'sr_objections_kicker', 'label' => '异议区 · Kicker', 'type' => 'text', 'zh' => '常见异议', 'en' => 'Common objections'],
        ['name' => 'sr_objections_title', 'label' => '异议区 · 标题', 'type' => 'text', 'zh' => '先把顾虑说清楚', 'en' => "Let's address the concerns first"],
        ['name' => 'sr_objection_1_q', 'label' => '异议 1 · 问题', 'type' => 'text', 'zh' => '会不会打乱 SEO？', 'en' => 'Will this hurt SEO?'],
        ['name' => 'sr_objection_1_a', 'label' => '异议 1 · 回答', 'type' => 'textarea', 'zh' => '保留现有 URL、标题与内容；迁移前做抓取与重定向清单，改动范围逐项确认。', 'en' => 'Existing URLs, titles and content are preserved; we crawl and map redirects before migration and confirm every change.', 'extra' => ['rows' => 3]],
        ['name' => 'sr_objection_2_q', 'label' => '异议 2 · 问题', 'type' => 'text', 'zh' => '多久能完成？', 'en' => 'How long does it take?'],
        ['name' => 'sr_objection_2_a', 'label' => '异议 2 · 回答', 'type' => 'textarea', 'zh' => '标准 2–3 周，全面 4–6 周，自素材齐备起算；紧急接管 48 小时内介入。', 'en' => '2–3 weeks standard, 4–6 weeks full, from asset readiness; emergency takeover starts within 48 hours.', 'extra' => ['rows' => 3]],
        ['name' => 'sr_objection_3_q', 'label' => '异议 3 · 问题', 'type' => 'text', 'zh' => '我能改多少？', 'en' => 'How much can I edit?'],
        ['name' => 'sr_objection_3_a', 'label' => '异议 3 · 回答', 'type' => 'textarea', 'zh' => '页面文案、图片、案例、SEO 标题描述和中英内容都能在后台改。', 'en' => 'Page copy, images, cases, SEO titles/descriptions and bilingual content are all editable in the admin.', 'extra' => ['rows' => 3]],
        ['name' => 'sr_objection_4_q', 'label' => '异议 4 · 问题', 'type' => 'text', 'zh' => '出问题怎么办？', 'en' => 'What if something breaks?'],
        ['name' => 'sr_objection_4_a', 'label' => '异议 4 · 回答', 'type' => 'textarea', 'zh' => '上线前备份，更新可回滚；托管期内工作日响应，紧急情况按预案处理。', 'en' => 'We back up before launch and keep updates rollback-ready; care plans include weekday response and an incident playbook.', 'extra' => ['rows' => 3]],

        ['name' => 'sr_check_kicker', 'label' => '体检区 · Kicker', 'type' => 'text', 'zh' => '免费自助体检', 'en' => 'Free self-check'],
        ['name' => 'sr_check_title', 'label' => '体检区 · 标题', 'type' => 'text', 'zh' => '10 个问题，看看你的网站有多好改', 'en' => '10 questions to see how editable your site is'],
        ['name' => 'sr_check_intro', 'label' => '体检区 · 说明', 'type' => 'textarea', 'zh' => '勾选符合现状的项，满分 10 分。结果只在浏览器本地计算，不会上传。', 'en' => "Tick what's true today. Scored 0–10 in your browser only — nothing is uploaded.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_check_1', 'label' => '体检题 1', 'type' => 'text', 'zh' => '改首页标题在后台就能完成', 'en' => 'I can change the homepage headline from the admin'],
        ['name' => 'sr_check_2', 'label' => '体检题 2', 'type' => 'text', 'zh' => '换 banner 图不需要找技术', 'en' => "Swapping a hero image doesn't need a developer"],
        ['name' => 'sr_check_3', 'label' => '体检题 3', 'type' => 'text', 'zh' => '新增案例能自动出现在列表页', 'en' => 'New case studies show up in the list automatically'],
        ['name' => 'sr_check_4', 'label' => '体检题 4', 'type' => 'text', 'zh' => '后台字段有中文说明，不是英文缩写', 'en' => 'Backend fields are labelled, not cryptic slugs'],
        ['name' => 'sr_check_5', 'label' => '体检题 5', 'type' => 'text', 'zh' => '主题能一键更新，且有过更新记录', 'en' => 'The theme can be updated in one click, with a history'],
        ['name' => 'sr_check_6', 'label' => '体检题 6', 'type' => 'text', 'zh' => '更新出问题能退回上一版本', 'en' => 'I can roll back to the previous version'],
        ['name' => 'sr_check_7', 'label' => '体检题 7', 'type' => 'text', 'zh' => '中英文内容能分别编辑', 'en' => 'Chinese and English content are edited separately'],
        ['name' => 'sr_check_8', 'label' => '体检题 8', 'type' => 'text', 'zh' => '页面标题/描述（SEO）能在后台改', 'en' => 'SEO title and description are editable in the admin'],
        ['name' => 'sr_check_9', 'label' => '体检题 9', 'type' => 'text', 'zh' => '网站没有「点开就白屏」的历史', 'en' => 'The site has never white-screened after an update'],
        ['name' => 'sr_check_10', 'label' => '体检题 10', 'type' => 'text', 'zh' => '换服务商不需要从头重做', 'en' => "Switching agencies wouldn't mean starting over"],
        ['name' => 'sr_check_submit', 'label' => '体检 · 提交按钮', 'type' => 'text', 'zh' => '查看体检结果', 'en' => 'Show my score'],
        ['name' => 'sr_check_reset', 'label' => '体检 · 重置按钮', 'type' => 'text', 'zh' => '重新填写', 'en' => 'Start over'],
        ['name' => 'sr_check_score_label', 'label' => '体检 · 分数标签', 'type' => 'text', 'zh' => '你的网站得分', 'en' => 'Your site score'],
        ['name' => 'sr_check_advice_title', 'label' => '体检 · 建议标题', 'type' => 'text', 'zh' => '3 条针对性建议', 'en' => 'Three targeted actions'],
        ['name' => 'sr_check_cta', 'label' => '体检 · 结果 CTA', 'type' => 'text', 'zh' => '了解改造方案', 'en' => 'See rescue plans'],
        ['name' => 'sr_band_critical', 'label' => '分档 · 0–3', 'type' => 'text', 'zh' => '危险', 'en' => 'Critical'],
        ['name' => 'sr_band_fragile', 'label' => '分档 · 4–6', 'type' => 'text', 'zh' => '亚健康', 'en' => 'Fragile'],
        ['name' => 'sr_band_solid', 'label' => '分档 · 7–8', 'type' => 'text', 'zh' => '良好', 'en' => 'Solid'],
        ['name' => 'sr_band_healthy', 'label' => '分档 · 9–10', 'type' => 'text', 'zh' => '健康', 'en' => 'Healthy'],
        ['name' => 'sr_advice_content', 'label' => '建议 · 内容与后台', 'type' => 'textarea', 'zh' => '先把内容编辑权收回：为页面文案、图片和案例建立带中文说明的后台字段，再谈改版。', 'en' => 'Start by taking back content control: add labelled admin fields for copy, images and cases before any redesign.', 'extra' => ['rows' => 2]],
        ['name' => 'sr_advice_update', 'label' => '建议 · 更新与回滚', 'type' => 'textarea', 'zh' => '补上更新与回滚：建立版本记录、备份和回滚路径，避免一次更新就白屏。', 'en' => "Add update and rollback discipline: version history, backups and a rollback path so one update can't blank the site.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_advice_i18n', 'label' => '建议 · 双语与 SEO', 'type' => 'textarea', 'zh' => '把双语与 SEO 拆开管理：中英文分别编辑，标题与描述进入后台字段。', 'en' => 'Separate bilingual and SEO management: edit Chinese and English independently, with titles and descriptions in admin fields.', 'extra' => ['rows' => 2]],
        ['name' => 'sr_advice_content_good', 'label' => '建议（良好）· 内容与后台', 'type' => 'textarea', 'zh' => '内容编辑已基本可控，下一步是把字段说明和培训补齐，让团队不依赖原服务商。', 'en' => "Content editing is largely under control; next, complete field labelling and training so the team isn't dependent on the original vendor.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_advice_update_good', 'label' => '建议（良好）· 更新与回滚', 'type' => 'textarea', 'zh' => '更新流程已较稳，建议把回滚演练和更新记录固定成季度动作。', 'en' => 'Updates are relatively stable; make rollback drills and update logs a quarterly routine.', 'extra' => ['rows' => 2]],
        ['name' => 'sr_advice_i18n_good', 'label' => '建议（良好）· 双语与 SEO', 'type' => 'textarea', 'zh' => '双语与 SEO 已可维护，建议定期检查 hreflang、canonical 与标题描述的一致性。', 'en' => 'Bilingual and SEO are maintainable; review hreflang, canonical and title/description consistency regularly.', 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_1', 'label' => '体检题 1 · 未达标建议', 'type' => 'textarea', 'zh' => '先把首页标题、副标等高频文案做成带中文说明的后台字段，日常改字不再碰代码。', 'en' => "Turn the homepage headline and subtitle into labelled admin fields so routine copy edits never touch code.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_2', 'label' => '体检题 2 · 未达标建议', 'type' => 'textarea', 'zh' => '为每个 banner 位置绑定图片字段，写清推荐尺寸与替换步骤。', 'en' => "Bind every hero position to an image field with a recommended size and clear swap steps.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_3', 'label' => '体检题 3 · 未达标建议', 'type' => 'textarea', 'zh' => '把案例接入分类与列表模板，发布后自动进入列表和筛选。', 'en' => "Connect case studies to categories and the list template so new entries appear automatically.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_4', 'label' => '体检题 4 · 未达标建议', 'type' => 'textarea', 'zh' => '给字段补中文名称、填写说明和示例，编辑时不用靠猜。', 'en' => "Add Chinese labels, helper text and examples to fields so editors no longer guess.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_5', 'label' => '体检题 5 · 未达标建议', 'type' => 'textarea', 'zh' => '接入主题更新通道与版本记录，让每次更新可见、可追踪。', 'en' => "Set up a theme update channel and version log so every update is visible and traceable.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_6', 'label' => '体检题 6 · 未达标建议', 'type' => 'textarea', 'zh' => '建立更新前备份与回滚步骤，出问题能在十分钟内退回上一版。', 'en' => "Add pre-update backups and a rollback path so a bad update can be reversed in minutes.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_7', 'label' => '体检题 7 · 未达标建议', 'type' => 'textarea', 'zh' => '把中英文内容拆成独立字段或独立页面，避免互相覆盖。', 'en' => "Split Chinese and English into independent fields or pages so edits never overwrite each other.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_8', 'label' => '体检题 8 · 未达标建议', 'type' => 'textarea', 'zh' => '把 SEO 标题、描述和 canonical 做成页面字段，并接入校验。', 'en' => "Expose SEO titles, descriptions and canonicals as page fields, with validation.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_9', 'label' => '体检题 9 · 未达标建议', 'type' => 'textarea', 'zh' => '更新前先在测试环境验证并保留回滚点，再推正式站。', 'en' => "Test updates on staging with a rollback point before pushing to production.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_fix_10', 'label' => '体检题 10 · 未达标建议', 'type' => 'textarea', 'zh' => '用标准主题、字段和文档交付，换服务商时资产可以直接迁移。', 'en' => "Deliver on standard themes, fields and documentation so switching agencies doesn't restart the build.", 'extra' => ['rows' => 2]],

        ['name' => 'sr_cta_kicker', 'label' => '底部 CTA · Kicker', 'type' => 'text', 'zh' => '下一步', 'en' => 'Next step'],
        ['name' => 'sr_cta_title', 'label' => '底部 CTA · 标题', 'type' => 'text', 'zh' => '先体检，再决定要不要改', 'en' => 'Start with the check, then decide'],
        ['name' => 'sr_cta_text', 'label' => '底部 CTA · 说明', 'type' => 'textarea', 'zh' => '把网站现状发给我们，24 小时内给出可执行的改造范围与报价。', 'en' => "Send us the current state; we'll return an actionable scope and quote within 24 hours.", 'extra' => ['rows' => 2]],
        ['name' => 'sr_cta_primary', 'label' => '底部 CTA · 主按钮', 'type' => 'text', 'zh' => '提交需求', 'en' => 'Send a request'],
        ['name' => 'sr_cta_whatsapp', 'label' => '底部 CTA · WhatsApp 按钮', 'type' => 'text', 'zh' => 'WhatsApp 咨询', 'en' => 'Chat on WhatsApp'],
    ], [
        [['param' => 'page_template', 'operator' => '==', 'value' => 'page-site-rescue.php']],
    ]));

});

// ============================================================
// 自动清除 LiteSpeed Cache（主题更新后前端同步生效）
// ============================================================
if (class_exists('\LiteSpeed\Purge')) {
    // 主题版本变更时自动清除全站缓存
    add_action('after_switch_theme', function () {
        \LiteSpeed\Purge::purge_all('Theme switched');
    });
    add_action('upgrader_process_complete', function ($upgrader, $options) {
        if (isset($options['type']) && $options['type'] === 'theme') {
            \LiteSpeed\Purge::purge_all('Theme updated via WP updater');
        }
    }, 10, 2);
}

// ============================================================
// 主题更新后:清 transient + 刷 ACF 字段缓存(确保前后端/ACF 同步)
// v2.2.6 改:对齐 Allscented 的"WP 后台更新=前端更新=ACF 更新=缓存更新"
// ============================================================
add_action('upgrader_process_complete', function ($upgrader, $options) {
    if (!isset($options['type']) || $options['type'] !== 'theme') {
        return;
    }
    // 1. 清 WP theme update transient(强制重新检测,避免显示旧版本)
    delete_site_transient('update_themes');
    // 2. 清 ACF 字段缓存(确保 PHP acf_add_local_field_group 的最新定义生效)
    if (function_exists('acf_get_store')) {
        $store = acf_get_store('fields');
        if ($store) {
            $store->reset();
        }
        $groups_store = acf_get_store('field-groups');
        if ($groups_store) {
            $groups_store->reset();
        }
    }
/* ============================================================================
 * ⚠️ 重要架构约束 (v3.5.7-p24):opcache + PHP-FPM 多子进程架构下,本文件的清缓存 hook
 *   不能保证 100% 立即生效。理由:
 *
 *     1. opcache_reset() 和 opcache_invalidate($file, true) 都只对当前 PHP-FPM
 *        子进程生效(都加了 @ 抑制警告,但行为不变)
 *     2. WP-FPM pool 默认 pm.max_children=5+,多个子进程并行处理请求
 *     3. 当前 hook 触发时只 invalidate 一个子进程,其他子进程仍跑旧字节码
 *        → 下一个请求落到其他子进程时,行为看起来像没部署
 *
 *   100% 生效方案(任选一种):
 *     A. SSH 进 server 跑: sudo systemctl reload php8.2-fpm
 *        (或 php-fpm / php8.1-fpm / php7.4-fpm 看实际版本)
 *     B. WP 后台多次手动触发 save_post_product(覆盖所有子进程,通常 3-5 次)
 *
 *   历史教训:
 *     - v3.5.7-p23 部署后代码已部署但页面 HTML 没新代码痕迹
 *     - Echo 9/9 验证诊断 + 开发侧反思确认:opcache_reset 多子进程不可靠
 *     - v3.5.7-p24:opcache_reset → opcache_invalidate(__FILE__, true)
 *       优势:精确只 invalidate functions.php,不影响其他 opcache 缓存
 *       劣势:同样只对当前 PHP-FPM 子进程生效,需配合 reload
 *
 *   未来部署流程必须包含:
 *     1. git push + GitHub Release 创建
 *     2. WP 后台 → 外观 → 主题 → 检查更新 → 升级
 *     3. ⚠️ SSH 跑: sudo systemctl reload php8.X-fpm
 * ============================================================================ */

    // 3. 清 OPcache(防止 PHP 文件更新但缓存还在跑旧字节码)
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate(__FILE__, true);
    }
}, 11, 2);

/* -------------------------------------------------------------------------
 * 11. v3.0.3 — 商品 / 文章 保存时清缓存,确保前后端同步
 *      - WC 商品价格/库存/图片 -> 同步
 *      - WP 文章 (cases/insights/employee) -> 同步
 * ---------------------------------------------------------------------- */
/* v3.5.7-p17 Bug 3 修复：抽出清缓存函数 (save_post_product + transition_post_status 共用)
 *   - 清所有 hireai_solutions_* transient (page / global / pagination v1..v9)
 *   - 清 WP update_themes transient (强制 WP 检测到主题更新)
 *   - 缓存 key 与 hireai_get_ai_solutions_products() 一致
 */
function hireai_flush_solutions_cache() {
    delete_site_transient('update_themes');
    delete_transient('hireai_solutions_products');
    delete_transient('hireai_solutions_cache_v1');
    delete_transient('hireai_solutions_cache_v2');
    for ($wc_p = 1; $wc_p <= 9; $wc_p++) {
        delete_transient('hireai_solutions_cache_v1_p' . (int) $wc_p);
        /* v3.5.7-p18: 清 v2 cache(分页 × 8 个场景分类 × N 个数字人) */
        if (function_exists('hireai_list_solution_categories')) {
            $scenes = array_keys(hireai_list_solution_categories());
            foreach ($scenes as $cat) {
                delete_transient('hireai_solutions_cache_v2_p' . (int) $wc_p . '_cat' . $cat);
                delete_transient('hireai_solutions_cache_v2_p' . (int) $wc_p . '_cat' . $cat . '_per');
            }
        }
        delete_transient('hireai_solutions_cache_v2_p' . (int) $wc_p . '_cat_per');
    }
    /* v3.5.7-p18: 数字人分类缓存（p1-p9 × 所有数字人 slug） */
    if (function_exists('hireai_list_solution_personas')) {
        $personas = array_keys(hireai_list_solution_personas());
        for ($wc_p = 1; $wc_p <= 9; $wc_p++) {
            foreach ($personas as $per) {
                delete_transient('hireai_solutions_cache_v2_p' . (int) $wc_p . '_cat_per' . $per);
                delete_transient('hireai_solutions_cache_v2_p' . (int) $wc_p . '_cat_per' . $per . '_per');
            }
        }
    }
}

/* v3.5.7-p23 Bug Fix: 商品 taxonomy 变化时清 solutions cache
 *   解决「Echo 9/8 打 product_tag 后开发侧缓存不刷新 → 商城 0 张卡」
 *
 *   WP 5.4+ 的 set_object_terms 钩子在以下场景触发:
 *     - wp_set_object_terms() / wp_add_object_terms() / wp_remove_object_terms()
 *     - WP REST POST /wp/v2/product/{id} with product_tag/product_cat 字段
 *     - WP 后台 → 产品 → 编辑 → 标签/分类面板操作
 *
 *   注意:save_post_product 不会触发 set_object_terms,反之亦然 → 两个 hook 都要
 */
add_action('set_object_terms', function ($object_id, $terms, $tt_ids, $taxonomy) {
    if (get_post_type($object_id) !== 'product') return;
    if (!in_array($taxonomy, ['product_tag', 'product_cat', 'product_brand'], true)) return;
    hireai_purge_solution_related_cache('product taxonomy changed #' . (int) $object_id);
}, 10, 4);

/* v3.5.7-p17 Bug 3 修复：保留原 save_post_product hook (WC 价格/库存变化但 status 不变时仍需清缓存)
 *   - 发布、更新、下架都会影响首页/商城/联系页内容，因此均触发 targeted purge
 *   - 抽出 hireai_flush_solutions_cache() 复用
 */
add_action('save_post_product', function ($post_id, $post) {
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    // 1. transient (使用 v3.5.7-p17 抽出的统一清缓存函数)
    hireai_flush_solutions_cache();
    // 2. ACF 字段缓存
    if (function_exists('acf_get_store')) {
        $s = acf_get_store('fields');         if ($s) { $s->reset(); }
        $g = acf_get_store('field-groups');   if ($g) { $g->reset(); }
    }
    // 3. 首页 / 方案页 / 联系页中英文 URL 定向失效
    hireai_purge_solution_related_cache('product saved #' . (int) $post_id);
    // 4. OPcache
    if (function_exists('opcache_invalidate')) { @opcache_invalidate(__FILE__, true); }
}, 20, 2);

/* v3.5.7-p17 Bug 3 修复：新增 transition_post_status 监听 (覆盖 auto-draft → publish 路径)
 *   - 当商品从非 publish 变 publish 时清缓存 (例如 WC 后台快速发布按钮)
 *   - 解决 save_post 在 auto-draft -> publish 路径不触发的问题
 *   - 与 save_post_product 共用 hireai_flush_solutions_cache()
 */
add_action('transition_post_status', function ($new, $old, $post) {
    if (!$post || $post->post_type !== 'product') return;
    if (($new === 'publish' && $old !== 'publish') || ($old === 'publish' && $new !== 'publish')) {
        hireai_flush_solutions_cache();
        if (function_exists('acf_get_store')) {
            $s = acf_get_store('fields');         if ($s) { $s->reset(); }
            $g = acf_get_store('field-groups');   if ($g) { $g->reset(); }
        }
        hireai_purge_solution_related_cache('product published #' . (int) $post->ID);
        if (function_exists('opcache_invalidate')) { @opcache_invalidate(__FILE__, true); }
    }
}, 20, 3);

add_action('save_post', function ($post_id, $post) {
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    if (!($post instanceof WP_Post) || $post->post_type !== 'post') return;
    // 仅清当文章位于 case/insight/ai-employee 时
    /* v3.11.26: 白名单同时覆盖 Polylang 语言变体，且不再要求 post_status=publish
     *   - 'cases-en' (cat 165) / 'insights-en' (cat 171) 也是案例/洞察分类
     *   - 文章下架/移入回收站也要清，否则缓存里的旧 ID 会继续输出到静态兜底
     *   - 兼容 slug 前缀，Polylang 重建出 cases-2 / insights-2 也能命中
     */
    $cats = wp_get_post_terms($post_id, 'category', ['fields' => 'slugs']);
    $case_insight_cat_slugs = ['cases', '案例', 'insights', '洞察', 'cases-en', 'insights-en'];
    $is_ci_post = false;
    foreach ((array) $cats as $cat_slug) {
        $cat_slug = strtolower((string) $cat_slug);
        if (in_array($cat_slug, $case_insight_cat_slugs, true)
            || strpos($cat_slug, 'cases-') === 0
            || strpos($cat_slug, 'insights-') === 0) {
            $is_ci_post = true;
            break;
        }
    }
    if ($is_ci_post) {
        delete_site_transient('update_themes');
        /* v3.11.26: 同时清旧 key + 中英语言隔离 key */
        hireai_delete_cases_insights_cache();
        if (function_exists('acf_get_store')) {
            $s = acf_get_store('fields');         if ($s) { $s->reset(); }
            $g = acf_get_store('field-groups');   if ($g) { $g->reset(); }
        }
        if (function_exists('wp_cache_clear_cache')) { wp_cache_clear_cache(); }
        if (class_exists('\LiteSpeed\Purge')) { \LiteSpeed\Purge::purge_all('hireai post saved'); }
        if (function_exists('opcache_invalidate')) { @opcache_invalidate(__FILE__, true); }
    }
    /* v3.5.7-p18: 文章保存时强制下次 wp_loaded 重新检测版本（避免后台编辑时不刷新缓存） */
    delete_option('hireai_last_seen_version');
}, 20, 2);

function hireai_solution_related_purge_urls() {
    $urls = [];

    foreach (['zh', 'en'] as $language) {
        $home_url = function_exists('pll_home_url') ? pll_home_url($language) : '';
        if (!is_string($home_url) || $home_url === '') {
            $home_url = hireai_language_home_url($language);
        }
        $urls[] = untrailingslashit($home_url);

        $solution_page_id = function_exists('hireai_polylang_page_for_language')
            ? hireai_polylang_page_for_language('ai-solutions', 'page-ai-solutions.php', $language)
            : 0;
        $contact_page_id = function_exists('hireai_polylang_page_for_language')
            ? hireai_polylang_page_for_language('contact', 'page-contact.php', $language)
            : 0;

        $solution_url = $solution_page_id > 0 ? get_permalink($solution_page_id) : $home_url . 'ai-solutions/';
        $contact_url = $contact_page_id > 0 ? get_permalink($contact_page_id) : $home_url . 'contact/';
        if (is_string($solution_url) && $solution_url !== '') {
            $urls[] = untrailingslashit($solution_url);
        }
        if (is_string($contact_url) && $contact_url !== '') {
            $urls[] = untrailingslashit($contact_url);
        }
    }

    return array_values(array_unique(array_filter($urls)));
}

function hireai_purge_target_urls(array $urls, $reason = '') {
    $purged_urls = [];
    foreach ($urls as $url) {
        $url = esc_url_raw((string) $url);
        if ($url === '') {
            continue;
        }

        try {
            if (class_exists('\LiteSpeed\Purge') && method_exists('\LiteSpeed\Purge', 'purge_url')) {
                \LiteSpeed\Purge::purge_url($url);
                $purged_urls[] = $url;
            }
            if (function_exists('rocket_clean_files')) {
                rocket_clean_files([$url]);
                $purged_urls[] = $url;
            }
            if (function_exists('w3tc_flush_url')) {
                w3tc_flush_url($url);
                $purged_urls[] = $url;
            }
            do_action('litespeed_purge_url', $url);
        } catch (Throwable $exception) {
            error_log('[hireai cache] targeted purge failed ' . $url . ': ' . $exception->getMessage());
        }
    }

    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('[hireai cache] ' . ($reason !== '' ? $reason : 'targeted purge') . ': ' . implode(', ', array_values(array_unique($purged_urls))));
    }
    return array_values(array_unique($purged_urls));
}

function hireai_purge_solution_related_cache($reason = '') {
    hireai_flush_solutions_cache();
    delete_option('hireai_missing_solution_tags');
    return hireai_purge_target_urls(
        hireai_solution_related_purge_urls(),
        $reason !== '' ? $reason : 'solution products changed'
    );
}

/* -------------------------------------------------------------------------
 * v3.7.5 — 内容保存即清全页缓存（修复「后台改了图文、前台不生效」）
 *   之前只在 主题更新 / 商品保存 / 案例文章保存 时清 LiteSpeed；
 *   页面（page）保存、ACF 字段保存、站点设置保存都不触发缓存失效，
 *   LiteSpeed 会继续输出旧 HTML。现在统一在内容保存后清所有页面缓存。
 *   注：LiteSpeed 默认不缓存已登录用户，后台预览不受影响。
 * ---------------------------------------------------------------------- */
function hireai_purge_front_cache($reason = '') {
    if (class_exists('\LiteSpeed\Purge')) {
        \LiteSpeed\Purge::purge_all($reason !== '' ? $reason : 'hireai content saved');
    }
    if (function_exists('wp_cache_clear_cache')) { wp_cache_clear_cache(); }
    if (function_exists('rocket_clean_domain')) { rocket_clean_domain(); }
    if (function_exists('w3tc_flush_all')) { w3tc_flush_all(); }
    if (function_exists('autoptimize_cache_clear')) { autoptimize_cache_clear(); }
}

/* 任何 ACF 表单保存（页面字段 / 商品字段 / 「站点设置」选项页）→ 清缓存 */
add_action('acf/save_post', function ($post_id) {
    $what = is_string($post_id) ? $post_id : (string) get_post_type($post_id);
    if ($what === 'product') {
        hireai_purge_solution_related_cache('product ACF saved');
        return;
    }
    if (is_string($post_id)) {
        delete_option('hireai_missing_solution_tags');
    }
    hireai_purge_front_cache('hireai acf saved: ' . $what);
}, 20);

/* 页面本体保存（标题/内容/模板变更）→ 清缓存 */
add_action('save_post_page', function ($post_id) {
    if (wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    hireai_purge_front_cache('hireai page saved #' . (int) $post_id);
}, 20);

/* -------------------------------------------------------------------------
 * v3.5.7-p18 Task A: page header 缓存 hotfix —— wp_loaded + after_switch_theme
 *   - 每次 wp_loaded 检测 version 变化 → 自动清 WP object cache + LiteSpeed + OPcache
 *   - after_switch_theme 强制清（用户切主题或被强制启用子主题时）
 *   - 配合 hireai_get_version() 函数,使 HIREAI_VERSION 真正实时同步
 * ---------------------------------------------------------------------- */
add_action('wp_loaded', function () {
    $current_version = hireai_get_version();
    $stored_version  = get_option('hireai_last_seen_version', '');
    if ($current_version === $stored_version) return;

    update_option('hireai_last_seen_version', $current_version, false);

    // 1. 清 WP object cache (themes group)
    if (function_exists('wp_cache_flush_group')) {
        wp_cache_flush_group('themes');
    }
    // 2. 清 LiteSpeed 全页缓存
    if (class_exists('\LiteSpeed\Purge')) {
        \LiteSpeed\Purge::purge_all('hireai version changed to ' . $current_version);
    }
    // 3. 清 OPcache
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate(__FILE__, true);
    }
    // 4. 清 ACF 字段缓存（版本变更可能伴随 ACF 字段组调整）
    if (function_exists('acf_get_store')) {
        $s = acf_get_store('fields');         if ($s) { $s->reset(); }
        $g = acf_get_store('field-groups');   if ($g) { $g->reset(); }
    }
});

add_action('after_switch_theme', function () {
    /* v3.5.7-p18: 主题切换时强制清 OPcache + LiteSpeed（覆盖旧 hook 只清 LiteSpeed 的情况） */
    if (class_exists('\LiteSpeed\Purge')) {
        \LiteSpeed\Purge::purge_all('hireai theme switched p18');
    }
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate(__FILE__, true);
    }
    /* 强制下次 wp_loaded 重新检测版本 */
    delete_option('hireai_last_seen_version');
});

/* -------------------------------------------------------------------------
 * v3.5.7-p18 Task D: product_cat term 自动创建（如不存在）
 *   - 仅在 WP 后台 init 钩子上跑一次(用 transient 标记避免重复查询)
 *   - v3.11.21: 6 场景:web-ecommerce / visual-design / content-video /
 *     pr-compliance / brand-marketing / custom
 *   - 已存在则跳过(term_exists 检查,不覆盖线上已有 term 数据)
 * ---------------------------------------------------------------------- */
add_action('init', function () {
    if (!taxonomy_exists('product_cat')) return;
    if (get_transient('hireai_p18_product_cat_seeded')) return;
    $scenes = [
        'brand-marketing' => '品牌与营销',
        'web-ecommerce'   => '网站与电商',
        'visual-design'   => '视觉设计创意',
        'content-video'   => '文案内容与视频',
        'pr-compliance'   => '公关与合规',
        'custom'          => '定制/月度/年度',
    ];
    foreach ($scenes as $slug => $name) {
        if (!term_exists($slug, 'product_cat')) {
            wp_insert_term($name, 'product_cat', ['slug' => $slug]);
        }
    }
    set_transient('hireai_p18_product_cat_seeded', 1, DAY_IN_SECONDS);
}, 20);

/* -------------------------------------------------------------------------
 * v3.5.7-p21: 注册 category taxonomy 到 product CPT
 *   - WP 5.5+ 默认断开 category 与 product 关联,Echo 9/8 写入的 80-92 post category 静默丢失
 *   - 加这行(priority 5,在 p18 seed priority 20 之前)让防御生效,不影响现有 page-is_singular('product') 代码
 * ---------------------------------------------------------------------- */
add_action('init', function () {
    register_taxonomy_for_object_type('category', 'product');
}, 5);

/* v3.5.7-p27 Bug Fix: 禁用 Polylang 自动同步 category term
 *   解决「Sasha 后台挂 cat 时 Polylang 自动建翻译 cat(案例-zh)→ Echo 怎么挂都被覆盖」
 *   - 之前给中文文章挂 cat 156 (案例) 时 Polylang 自动建 cat 165 (案例-zh), 文章被移走
 *   - 禁用后任何 cat 挂载都直接生效,不再建翻译 cat
 *   - 单语站点(本案)不需要 sync,无副作用
 */
add_filter('pll_sync_taxonomy_terms', '__return_false', 10, 1);

/* -------------------------------------------------------------------------
 * v3.7.0 紧急修复:文章正文末尾追加「相关服务」CTA
 *   - Echo 9/15 映射表:特定 post ID 在正文末尾追加链接到 hireai 服务/数字人页
 *   - 815/787 -> 小关 AI 公关危机顾问 (335) + AI 公关服务方案 (793)
 *   - 813 -> 迈克 AI 视觉创意 (630)
 *   - 539 -> 迈克 AI 视觉创意 (630) + AI 潮联社 (632)
 *   - 仅 is_singular('post') 触发,其他页面 (page/product/...) 不影响
 *   - 渲染 .related-services 容器,样式由 style.css v3.7.0 段补 (card-grid)
 * ---------------------------------------------------------------------- */
add_filter('the_content', function ($content) {
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) return $content;
    $map = [
        815 => [
            ['id' => 335, 'label' => '小关 · AI 公关危机顾问'],
            ['id' => 793, 'label' => 'AI 公关服务方案'],
        ],
        813 => [
            ['id' => 630, 'label' => '迈克 · AI 视觉创意'],
        ],
        787 => [
            ['id' => 335, 'label' => '小关 · AI 公关危机顾问'],
            ['id' => 793, 'label' => 'AI 公关服务方案'],
        ],
        539 => [
            ['id' => 630, 'label' => '迈克 · AI 视觉创意'],
            ['id' => 632, 'label' => 'AI 潮联社'],
        ],
    ];
    $pid = get_the_ID();
    if (!isset($map[$pid]) || empty($map[$pid])) return $content;
    $links  = '<div class="related-services"><h4 class="related-services__title">相关服务</h4><ul class="related-services__list">';
    foreach ($map[$pid] as $svc) {
        $url = get_permalink((int) $svc['id']);
        if (!$url) continue;
        $links .= sprintf(
            '<li><a class="related-services__link" href="%s">%s</a></li>',
            esc_url($url),
            esc_html($svc['label'])
        );
    }
    $links .= '</ul></div>';
    return $content . $links;
}, 20);

/* FAQ 自由分类/问答数据层（独立加载，避免改动上方既有函数） */
require_once get_stylesheet_directory() . '/lib/faq-data.php';

/* FAQ repeater -> posts 迁移唯一实现（init 自动迁移与 WP-CLI 脚本共用） */
require_once get_stylesheet_directory() . '/lib/faq-migrate.php';

/* 邀约礼遇 MVP：/invite/<code> 落地路由 + 账户页「我的邀请」（插件无关） */
require_once get_stylesheet_directory() . '/lib/invite.php';

/* =========================================================================
 * v3.14.0 — FAQ 文章模式：faq_group taxonomy + term meta + 后台维护 UI
 *
 * 背景：站点是 ACF Free，repeater 字段后台不渲染。FAQ 改为「一篇文章 =
 * 一道问答」，分组用 faq_group taxonomy。repeater 仍保留为只读回退源。
 * ========================================================================= */

if (!function_exists('hireai_faq_admin_ui_lang')) {
    /**
     * Admin UI language for FAQ taxonomy labels and columns.
     *
     * @return string zh|en
     */
    function hireai_faq_admin_ui_lang() {
        if (is_admin() && function_exists('pll_current_language')) {
            $lang = strtolower((string) pll_current_language('slug'));
            if (in_array($lang, ['zh', 'en'], true)) {
                return $lang;
            }
        }

        $locale = function_exists('get_user_locale') ? get_user_locale() : get_locale();

        return stripos((string) $locale, 'en') === 0 ? 'en' : 'zh';
    }
}

if (!function_exists('hireai_faq_group_default_definitions')) {
    /**
     * Canonical FAQ group terms required by the posts model.
     *
     * @return array<string,array{zh:string,en:string,order:int}>
     */
    function hireai_faq_group_default_definitions() {
        return [
            'why-hireai'      => ['zh' => '为什么选择 HireAIPeople？', 'en' => 'Why HireAIPeople?', 'order' => 10],
            'getting-started' => ['zh' => '入门与运作方式', 'en' => 'Getting Started', 'order' => 20],
            'services'        => ['zh' => '服务与交付成果', 'en' => 'Services & Deliverables', 'order' => 30],
            'experts-ai'      => ['zh' => '人类专家、AI 数字员工与技术', 'en' => 'Experts, AI Employees & Technology', 'order' => 40],
            'pricing'         => ['zh' => '定价、付款与开票', 'en' => 'Pricing, Payment & Invoicing', 'order' => 50],
            'privacy'         => ['zh' => '隐私、安全与保密', 'en' => 'Privacy, Security & Confidentiality', 'order' => 60],
            'other'           => ['zh' => '其他', 'en' => 'Other', 'order' => 90],
        ];
    }
}

if (!function_exists('hireai_register_faq_group_taxonomy')) {
    /**
     * Register the FAQ group taxonomy and its term metadata.
     *
     * @return void
     */
    function hireai_register_faq_group_taxonomy() {
        $is_en  = ('en' === hireai_faq_admin_ui_lang());
        $labels = $is_en ? [
            'name'                       => 'FAQ Groups',
            'singular_name'              => 'FAQ Group',
            'menu_name'                  => 'FAQ Group',
            'all_items'                  => 'All FAQ Groups',
            'edit_item'                  => 'Edit FAQ Group',
            'view_item'                  => 'View FAQ Group',
            'update_item'                => 'Update FAQ Group',
            'add_new_item'               => 'Add FAQ Group',
            'new_item_name'              => 'New FAQ Group Name',
            'search_items'               => 'Search FAQ Groups',
            'not_found'                  => 'No FAQ groups found.',
            'no_terms'                   => 'No FAQ groups',
            'items_list_navigation'      => 'FAQ groups list navigation',
            'items_list'                 => 'FAQ groups list',
            'back_to_items'              => 'Back to FAQ groups',
        ] : [
            'name'                       => 'FAQ 分组',
            'singular_name'              => 'FAQ 分组',
            'menu_name'                  => 'FAQ 分组',
            'all_items'                  => '全部 FAQ 分组',
            'edit_item'                  => '编辑 FAQ 分组',
            'view_item'                  => '查看 FAQ 分组',
            'update_item'                => '更新 FAQ 分组',
            'add_new_item'               => '新增 FAQ 分组',
            'new_item_name'              => '新 FAQ 分组名称',
            'search_items'               => '搜索 FAQ 分组',
            'not_found'                  => '未找到 FAQ 分组。',
            'no_terms'                   => '暂无 FAQ 分组',
            'items_list_navigation'      => 'FAQ 分组列表导航',
            'items_list'                 => 'FAQ 分组列表',
            'back_to_items'              => '返回 FAQ 分组',
        ];

        register_taxonomy('faq_group', 'post', [
            'labels'            => $labels,
            'public'            => false,
            'show_ui'           => true,
            'show_in_rest'      => true,
            'hierarchical'      => false,
            'show_admin_column' => false,
            'show_tagcloud'     => false,
            'show_in_quick_edit'=> true,
            'rewrite'           => false,
            'query_var'         => false,
        ]);

        register_term_meta('faq_group', 'faq_group_order', [
            'type'              => 'integer',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'absint',
        ]);
        register_term_meta('faq_group', 'faq_group_key', [
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'sanitize_title',
        ]);
        register_term_meta('faq_group', 'faq_group_kicker', [
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'sanitize_text_field',
        ]);
        register_term_meta('faq_group', 'faq_group_lang', [
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'sanitize_key',
        ]);
    }
}
add_action('init', 'hireai_register_faq_group_taxonomy', 5);

if (!function_exists('hireai_faq_group_term_language')) {
    /**
     * Language for one faq_group term.
     *
     * Polylang only stores term languages for taxonomies marked as translated.
     * faq_group is a plain taxonomy, so faq_group_lang termmeta is the primary
     * source of truth and Polylang is only a fallback.
     *
     * @param int $term_id Term ID.
     * @return string zh|en|''
     */
    function hireai_faq_group_term_language($term_id) {
        $stored = strtolower(substr((string) get_term_meta((int) $term_id, 'faq_group_lang', true), 0, 2));
        if (in_array($stored, ['zh', 'en'], true)) {
            return $stored;
        }

        if (!function_exists('pll_get_term_language')) {
            return '';
        }

        $lang = strtolower(substr((string) pll_get_term_language((int) $term_id), 0, 2));

        return in_array($lang, ['zh', 'en'], true) ? $lang : '';
    }
}

if (!function_exists('hireai_faq_group_terms_by_key')) {
    /**
     * Return all faq_group terms carrying a logical key.
     *
     * @param string $key Stable logical group key.
     * @return WP_Term[]
     */
    function hireai_faq_group_terms_by_key($key) {
        $key = sanitize_title((string) $key);
        if ($key === '' || !taxonomy_exists('faq_group')) {
            return [];
        }

        $terms = get_terms([
            'taxonomy'   => 'faq_group',
            'hide_empty' => false,
            'meta_key'   => 'faq_group_key',
            'meta_value' => $key,
        ]);

        $found = is_wp_error($terms) ? [] : (array) $terms;

        foreach ([$key, $key . '-zh', $key . '-en'] as $slug) {
            $by_slug = get_terms([
                'taxonomy'   => 'faq_group',
                'hide_empty' => false,
                'slug'       => $slug,
            ]);
            if (!is_wp_error($by_slug)) {
                $found = array_merge($found, (array) $by_slug);
            }
        }

        $unique = [];
        foreach ($found as $term) {
            if ($term instanceof WP_Term) {
                $unique[(int) $term->term_id] = $term;
            }
        }

        return array_values($unique);
    }
}

if (!function_exists('hireai_faq_group_find_term')) {
    /**
     * Find a logical group term for one language.
     *
     * @param string $key  Stable logical group key.
     * @param string $lang zh|en
     * @return WP_Term|null
     */
    function hireai_faq_group_find_term($key, $lang) {
        $lang  = ('en' === $lang) ? 'en' : 'zh';
        $terms = hireai_faq_group_terms_by_key($key);

        foreach ($terms as $term) {
            if (hireai_faq_group_term_language($term->term_id) === $lang) {
                return $term;
            }
        }

        /* Adopt unassigned legacy terms into the default Chinese language. */
        if ('zh' === $lang) {
            foreach ($terms as $term) {
                if (hireai_faq_group_term_language($term->term_id) === '') {
                    return $term;
                }
            }
        }

        return null;
    }
}

if (!function_exists('hireai_faq_group_sync_translations')) {
    /**
     * Save Polylang translations for one logical group when both exist.
     *
     * @param string $key Stable logical group key.
     * @return void
     */
    function hireai_faq_group_sync_translations($key) {
        if (!function_exists('pll_save_term_translations') || !function_exists('pll_get_term_language')) {
            return;
        }
        if (function_exists('pll_is_translated_taxonomy') && !pll_is_translated_taxonomy('faq_group')) {
            return;
        }

        $translations = [];
        foreach (['zh', 'en'] as $lang) {
            foreach (hireai_faq_group_terms_by_key($key) as $term) {
                if (hireai_faq_group_term_language($term->term_id) === $lang) {
                    $translations[$lang] = (int) $term->term_id;
                    break;
                }
            }
        }

        if (count($translations) >= 2) {
            pll_save_term_translations($translations);
        }
    }
}

if (!function_exists('hireai_faq_group_ensure_term')) {
    /**
     * Idempotently create or return one faq_group term per language.
     *
     * @param string $key   Stable logical group key.
     * @param string $name  Display name.
     * @param int    $order Sidebar order.
     * @param string $lang  zh|en
     * @param array  $extra Optional kicker/intro metadata.
     * @return int|WP_Error Term ID or error.
     */
    function hireai_faq_group_ensure_term($key, $name, $order = 90, $lang = 'zh', $extra = []) {
        $key  = sanitize_title((string) $key);
        $name = trim((string) $name);
        $lang = ('en' === $lang) ? 'en' : 'zh';

        if ($key === '') {
            $key = 'other';
        }
        if ($name === '') {
            $name = ('en' === $lang) ? 'Other' : '其他';
        }
        if (!taxonomy_exists('faq_group')) {
            return new WP_Error('hireai_faq_group_missing', 'faq_group taxonomy is not registered.');
        }

        $existing = hireai_faq_group_find_term($key, $lang);
        if ($existing instanceof WP_Term) {
            if (strtolower((string) get_term_meta($existing->term_id, 'faq_group_lang', true)) !== $lang) {
                update_term_meta($existing->term_id, 'faq_group_lang', $lang);
                if (function_exists('pll_set_term_language')) {
                    pll_set_term_language($existing->term_id, $lang);
                }
            }
            if ('1' !== (string) get_term_meta($existing->term_id, '_hireai_faq_group_seeded', true)) {
                if ((int) $order > 0 && '' === (string) get_term_meta($existing->term_id, 'faq_group_order', true)) {
                    update_term_meta($existing->term_id, 'faq_group_order', (int) $order);
                }
                if ('' === (string) get_term_meta($existing->term_id, 'faq_group_key', true)) {
                    update_term_meta($existing->term_id, 'faq_group_key', $key);
                }
                if (!empty($extra['kicker']) && '' === (string) get_term_meta($existing->term_id, 'faq_group_kicker', true)) {
                    update_term_meta($existing->term_id, 'faq_group_kicker', sanitize_text_field($extra['kicker']));
                }
                if (!empty($extra['intro']) && '' === trim((string) $existing->description)) {
                    wp_update_term($existing->term_id, 'faq_group', ['description' => (string) $extra['intro']]);
                }
            }
            hireai_faq_group_sync_translations($key);
            return (int) $existing->term_id;
        }

        $args = ['slug' => $key];
        if (!empty($extra['intro'])) {
            $args['description'] = (string) $extra['intro'];
        }

        $result = wp_insert_term($name, 'faq_group', $args);
        if (is_wp_error($result)) {
            $existing_id = (int) $result->get_error_data();
            if ($result->get_error_code() === 'term_exists' && $existing_id > 0) {
                if (hireai_faq_group_term_language($existing_id) === $lang) {
                    update_term_meta($existing_id, 'faq_group_lang', $lang);
                    return $existing_id;
                }

                /* Same slug is taken by the other language: use a language suffix. */
                $args['slug'] = $key . '-' . $lang;
                $result = wp_insert_term($name, 'faq_group', $args);

                /* The suffixed slug may already exist from a manual import that
                 * never recorded a language; adopt it instead of looping. */
                if (is_wp_error($result) && $result->get_error_code() === 'term_exists') {
                    $suffixed_id = (int) $result->get_error_data();
                    $suffixed_lang = ($suffixed_id > 0) ? hireai_faq_group_term_language($suffixed_id) : '';
                    if ($suffixed_id > 0 && ($suffixed_lang === '' || $suffixed_lang === $lang)) {
                        update_term_meta($suffixed_id, 'faq_group_lang', $lang);
                        if ('' === (string) get_term_meta($suffixed_id, 'faq_group_key', true)) {
                            update_term_meta($suffixed_id, 'faq_group_key', $key);
                        }
                        if ((int) $order > 0 && '' === (string) get_term_meta($suffixed_id, 'faq_group_order', true)) {
                            update_term_meta($suffixed_id, 'faq_group_order', (int) $order);
                        }
                        if (function_exists('pll_set_term_language')) {
                            pll_set_term_language($suffixed_id, $lang);
                        }
                        hireai_faq_group_sync_translations($key);
                        return $suffixed_id;
                    }
                }
            }

            if (is_wp_error($result)) {
                return $result;
            }
        }

        $term_id = (int) ($result['term_id'] ?? 0);
        if ($term_id <= 0) {
            return new WP_Error('hireai_faq_group_insert_failed', 'faq_group term was not created.');
        }

        if (function_exists('pll_set_term_language')) {
            pll_set_term_language($term_id, $lang);
        }

        update_term_meta($term_id, 'faq_group_lang', $lang);
        update_term_meta($term_id, 'faq_group_key', $key);
        update_term_meta($term_id, 'faq_group_order', max(0, (int) $order));
        if (!empty($extra['kicker'])) {
            update_term_meta($term_id, 'faq_group_kicker', sanitize_text_field($extra['kicker']));
        }

        hireai_faq_group_sync_translations($key);

        return $term_id;
    }
}

if (!function_exists('hireai_faq_group_term_order')) {
    /**
     * Return the sidebar sort value for a term.
     *
     * @param WP_Term $term Term object.
     * @return int
     */
    function hireai_faq_group_term_order($term) {
        $order = (int) get_term_meta((int) $term->term_id, 'faq_group_order', true);
        if ($order > 0) {
            return $order;
        }

        $key = (string) get_term_meta((int) $term->term_id, 'faq_group_key', true);
        $definitions = hireai_faq_group_default_definitions();
        if ($key !== '' && isset($definitions[$key]['order'])) {
            return (int) $definitions[$key]['order'];
        }

        return 100;
    }
}

if (!function_exists('hireai_faq_group_terms_for_lang')) {
    /**
     * Return faq_group terms visible to one language, sorted for the sidebar.
     *
     * @param string $lang zh|en
     * @return WP_Term[]
     */
    function hireai_faq_group_terms_for_lang($lang = 'zh') {
        $lang = ('en' === $lang) ? 'en' : 'zh';
        if (!taxonomy_exists('faq_group')) {
            return [];
        }

        $terms = get_terms([
            'taxonomy'   => 'faq_group',
            'hide_empty' => false,
        ]);
        if (is_wp_error($terms)) {
            return [];
        }

        $filtered = [];
        foreach ((array) $terms as $term) {
            if (!($term instanceof WP_Term)) {
                continue;
            }

            /* The homepage FAQ lives in its own faq_group (key=home). It must
             * never surface on the /faq/ landing page: no sidebar item, no
             * filter chip and no questions. Keep the term and its posts in the
             * database; this is a display-only exclusion. */
            $group_key  = strtolower((string) get_term_meta((int) $term->term_id, 'faq_group_key', true));
            $group_slug = strtolower((string) $term->slug);
            if ('home' === $group_key || in_array($group_slug, ['home', 'home-zh', 'home-en'], true)) {
                continue;
            }

            $term_lang = hireai_faq_group_term_language($term->term_id);
            if ($term_lang !== $lang && !('' === $term_lang && 'zh' === $lang)) {
                continue;
            }
            $filtered[] = $term;
        }

        usort($filtered, static function ($left, $right) {
            $left_order  = hireai_faq_group_term_order($left);
            $right_order = hireai_faq_group_term_order($right);
            if ($left_order !== $right_order) {
                return $left_order <=> $right_order;
            }
            return strcasecmp((string) $left->name, (string) $right->name);
        });

        return $filtered;
    }
}

if (!function_exists('hireai_faq_group_seed_default_terms')) {
    /**
     * Seed the seven canonical groups once, per language.
     *
     * @return void
     */
    function hireai_faq_group_seed_default_terms() {
        if (get_option('hireai_faq_group_seeded_v1')) {
            return;
        }
        if (!taxonomy_exists('faq_group')) {
            return;
        }

        $definitions = hireai_faq_group_default_definitions();
        $payload     = function_exists('hireai_faq_why_hireai_seed_payload')
            ? hireai_faq_why_hireai_seed_payload()
            : [];
        $failed      = false;

        foreach ($definitions as $key => $definition) {
            foreach (['zh', 'en'] as $lang) {
                $extra = [];
                if ('why-hireai' === $key && isset($payload[$lang]['category'])) {
                    $extra['kicker'] = (string) ($payload[$lang]['category']['kicker'] ?? '');
                    $extra['intro']  = (string) ($payload[$lang]['category']['intro'] ?? '');
                }

                $result = hireai_faq_group_ensure_term(
                    $key,
                    (string) ($definition[$lang] ?? $definition['zh']),
                    (int) $definition['order'],
                    $lang,
                    $extra
                );
                if (is_wp_error($result)) {
                    $failed = true;
                    error_log(sprintf(
                        '[hireai faq group seed] %s/%s failed: %s',
                        $key,
                        $lang,
                        $result->get_error_message()
                    ));
                }
            }
        }

        if (!$failed) {
            update_option('hireai_faq_group_seeded_v1', time(), false);
        }
    }
}
add_action('init', 'hireai_faq_group_seed_default_terms', 21);

/* =========================================================================
 * v3.14.1 — FAQ repeater -> posts 自动迁移（无需 WP-CLI）
 *
 * 唯一实现位于 lib/faq-migrate.php：init 25 与
 * scripts/migrate-faq-to-posts.php 都调用 hireai_faq_migrate_run()。
 * ========================================================================= */

if (!function_exists('hireai_faq_posts_maybe_migrate')) {
    /**
     * Run the FAQ repeater -> posts migration once after a theme update.
     *
     * Guard order:
     *   1. hireai_faq_posts_migrated_v1 option exists -> done / rolled back
     *   2. hireai_faq_posts_migrate_cooldown transient -> failed recently
     *   3. at least one existing faq_group post -> user data already exists
     *
     * @return void
     */
    function hireai_faq_posts_maybe_migrate() {
        if (get_option('hireai_faq_posts_migrated_v1')) {
            return;
        }

        if (get_transient('hireai_faq_posts_migrate_cooldown')) {
            return;
        }

        if (!function_exists('hireai_faq_migrate_run') || !function_exists('hireai_faq_posts_count')) {
            set_transient('hireai_faq_posts_migrate_cooldown', 1, HOUR_IN_SECONDS);
            error_log('[hireai faq posts migrate] shared implementation missing (lib/faq-migrate.php).');
            return;
        }

        $existing = (int) hireai_faq_posts_count();
        if ($existing >= 1) {
            update_option('hireai_faq_posts_migrated_v1', time(), false);
            update_option('hireai_faq_posts_migrated_count_v1', $existing, false);
            delete_transient('hireai_faq_posts_migrate_cooldown');
            error_log(sprintf(
                '[hireai faq posts migrate] skipped: %d faq_group post(s) already exist',
                $existing
            ));
            return;
        }

        $result = hireai_faq_migrate_run('run');
        $status = (string) ($result['status'] ?? 'error');

        if (in_array($status, ['complete', 'empty'], true)) {
            $count = function_exists('hireai_faq_posts_count') ? (int) hireai_faq_posts_count() : 0;
            update_option('hireai_faq_posts_migrated_v1', time(), false);
            update_option('hireai_faq_posts_migrated_count_v1', $count, false);
            delete_transient('hireai_faq_posts_migrate_cooldown');
            error_log(sprintf(
                '[hireai faq posts migrate] %s: created=%d updated=%d skipped=%d errors=%d groups_created=%d groups_found=%d source_rows=%d backup=%s cache=%s/%s',
                $status,
                (int) ($result['totals']['created'] ?? 0),
                (int) ($result['totals']['updated'] ?? 0),
                (int) ($result['totals']['skipped'] ?? 0),
                (int) ($result['totals']['errors'] ?? 0),
                (int) ($result['totals']['groups_created'] ?? 0),
                (int) ($result['totals']['groups_found'] ?? 0),
                (int) ($result['source_rows'] ?? 0),
                !empty($result['backup_saved']) ? 'yes' : 'no',
                !empty($result['cache']['litespeed']) ? 'yes' : 'no',
                !empty($result['cache']['wp_cache']) ? 'yes' : 'no'
            ));
            return;
        }

        set_transient('hireai_faq_posts_migrate_cooldown', 1, HOUR_IN_SECONDS);
        error_log(sprintf(
            '[hireai faq posts migrate] %s: %s (zh_page=%d en_page=%d errors=%d)',
            $status,
            (string) ($result['message'] ?? ''),
            (int) ($result['targets']['zh'] ?? 0),
            (int) ($result['targets']['en'] ?? 0),
            (int) ($result['totals']['errors'] ?? 0)
        ));
    }
}
add_action('init', 'hireai_faq_posts_maybe_migrate', 25);

if (!function_exists('hireai_faq_posts_handle_notice_dismiss')) {
    /**
     * Persist dismissal of the one-time FAQ posts migration notice.
     *
     * @return void
     */
    function hireai_faq_posts_handle_notice_dismiss() {
        if (!isset($_GET['hireai_faq_posts_dismiss'])) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'hireai_faq_posts_dismiss_notice')) {
            return;
        }

        update_option('hireai_faq_posts_notice_dismissed', time(), false);
        wp_safe_redirect(remove_query_arg(['hireai_faq_posts_dismiss', '_wpnonce']));
        exit;
    }
}
add_action('admin_init', 'hireai_faq_posts_handle_notice_dismiss');

if (!function_exists('hireai_faq_posts_migrate_admin_notice')) {
    /**
     * One-time admin notice after the automatic migration.
     *
     * @return void
     */
    function hireai_faq_posts_migrate_admin_notice() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $migrated = get_option('hireai_faq_posts_migrated_v1');
        if (!$migrated || 'rolled_back' === (string) $migrated) {
            return;
        }

        if (get_option('hireai_faq_posts_notice_dismissed')) {
            return;
        }

        $count = (int) get_option('hireai_faq_posts_migrated_count_v1', 0);
        if ($count <= 0 && function_exists('hireai_faq_posts_count')) {
            $count = (int) hireai_faq_posts_count();
        }

        $posts_url = admin_url('edit.php');
        $dismiss   = wp_nonce_url(
            add_query_arg('hireai_faq_posts_dismiss', '1'),
            'hireai_faq_posts_dismiss_notice'
        );

        echo '<div class="notice notice-success"><p><strong>聘AI：</strong>FAQ 已转换为文章模式（' . esc_html((string) $count) . ' 条），可在 <a href="' . esc_url($posts_url) . '">文章</a> 列表中编辑。</p>'
            . '<p><a class="button button-secondary" href="' . esc_url($dismiss) . '">关闭</a></p></div>';
    }
}
add_action('admin_notices', 'hireai_faq_posts_migrate_admin_notice');

if (!function_exists('hireai_consult_channels_admin_notice')) {
    /**
     * Channel summary on the 「咨询通道」 options page.
     *
     * @return void
     */
    function hireai_consult_channels_admin_notice() {
        if (!current_user_can('manage_options') || !function_exists('get_field')) {
            return;
        }

        $screen    = function_exists('get_current_screen') ? get_current_screen() : null;
        $screen_id = $screen ? (string) $screen->id : '';
        if ($screen_id === '' || strpos($screen_id, 'hireai-consult') === false) {
            return;
        }

        $qr = get_field('consult_wechat_qr', 'option');
        if (is_array($qr)) {
            $qr = (string) ($qr['url'] ?? '');
        }
        $qr = trim((string) $qr);

        $wechat_link = get_field('consult_wechat_link', 'option');
        if (is_array($wechat_link)) {
            $wechat_link = (string) ($wechat_link['url'] ?? '');
        }
        $wechat_link = trim((string) $wechat_link);

        $whatsapp = get_field('consult_whatsapp', 'option');
        $whatsapp = is_string($whatsapp) ? preg_replace('/\D+/', '', $whatsapp) : '';

        $hide_form = (bool) get_field('consult_hide_form', 'option');
        $form_url  = get_field('consult_form_url', 'option');
        $form_url  = is_string($form_url) ? trim($form_url) : '';
        if ($form_url === '') {
            $form_url = '/contact/';
        }

        $has_wechat   = ($qr !== '' || $wechat_link !== '');
        $has_whatsapp = ($whatsapp !== '');
        $has_form     = (!$hide_form && $form_url !== '');

        if (!$has_wechat && !$has_whatsapp) {
            $message = $has_form
                ? '当前仅启用表单通道（默认 /contact/），建议补微信或 WhatsApp。'
                : '当前未启用任何咨询通道；「立即咨询」按钮不会显示。请填写微信 / WhatsApp，或取消勾选「隐藏表单通道」。';
            echo '<div class="notice notice-warning"><p><strong>聘AI 咨询通道：</strong>' . esc_html($message) . '</p></div>';
            return;
        }

        $channels = [];
        if ($has_wechat) {
            $channels[] = '微信';
        }
        if ($has_whatsapp) {
            $channels[] = 'WhatsApp';
        }
        if ($has_form) {
            $channels[] = '表单（' . $form_url . '）';
        }

        echo '<div class="notice" style="border-left-color:#8c8f94;"><p><strong>聘AI 咨询通道：</strong>当前启用：'
            . esc_html(implode('、', $channels)) . '。</p></div>';
    }
}
add_action('admin_notices', 'hireai_consult_channels_admin_notice');

if (!function_exists('hireai_faq_group_admin_order_field')) {
    /**
     * Render the order input on the add-term form.
     *
     * @return void
     */
    function hireai_faq_group_admin_order_field() {
        $lang  = hireai_faq_admin_ui_lang();
        $label = ('en' === $lang) ? 'Sidebar order' : '侧边栏排序';
        $lang_label = ('en' === $lang) ? 'Language' : '语言';
        $hint  = ('en' === $lang)
            ? 'Lower numbers appear first. Recommended: 10, 20, 30…'
            : '数值越小越靠前，建议按 10 / 20 / 30 递增。';
        wp_nonce_field('hireai_faq_group_order', 'hireai_faq_group_order_nonce');
        ?>
        <div class="form-field term-faq-group-lang-wrap">
            <label for="faq_group_lang"><?php echo esc_html($lang_label); ?></label>
            <select name="faq_group_lang" id="faq_group_lang">
                <option value="zh"<?php selected('zh', $lang); ?>>中文</option>
                <option value="en"<?php selected('en', $lang); ?>>English</option>
            </select>
            <p><?php echo esc_html(('en' === $lang) ? 'Each group needs one term per language.' : '每个分组请按语言各建一个 term。'); ?></p>
        </div>
        <div class="form-field term-faq-group-order-wrap">
            <label for="faq_group_order"><?php echo esc_html($label); ?></label>
            <input type="number" name="faq_group_order" id="faq_group_order" value="90" min="0" step="1">
            <p><?php echo esc_html($hint); ?></p>
        </div>
        <?php
    }
}
add_action('faq_group_add_form_fields', 'hireai_faq_group_admin_order_field');

if (!function_exists('hireai_faq_group_admin_edit_order_field')) {
    /**
     * Render the order input on the edit-term form.
     *
     * @param WP_Term $term Term object.
     * @return void
     */
    function hireai_faq_group_admin_edit_order_field($term) {
        $lang  = hireai_faq_admin_ui_lang();
        $label = ('en' === $lang) ? 'Sidebar order' : '侧边栏排序';
        $lang_label = ('en' === $lang) ? 'Language' : '语言';
        $hint  = ('en' === $lang)
            ? 'Lower numbers appear first. Recommended: 10, 20, 30…'
            : '数值越小越靠前，建议按 10 / 20 / 30 递增。';
        $term_lang = hireai_faq_group_term_language((int) $term->term_id);
        if ($term_lang === '') {
            $term_lang = $lang;
        }
        $value = (string) get_term_meta((int) $term->term_id, 'faq_group_order', true);
        if ($value === '') {
            $value = '90';
        }
        wp_nonce_field('hireai_faq_group_order', 'hireai_faq_group_order_nonce');
        ?>
        <tr class="form-field term-faq-group-lang-wrap">
            <th scope="row"><label for="faq_group_lang"><?php echo esc_html($lang_label); ?></label></th>
            <td>
                <select name="faq_group_lang" id="faq_group_lang">
                    <option value="zh"<?php selected('zh', $term_lang); ?>>中文</option>
                    <option value="en"<?php selected('en', $term_lang); ?>>English</option>
                </select>
                <p class="description"><?php echo esc_html(('en' === $lang) ? 'Each group needs one term per language.' : '每个分组请按语言各建一个 term。'); ?></p>
            </td>
        </tr>
        <tr class="form-field term-faq-group-order-wrap">
            <th scope="row"><label for="faq_group_order"><?php echo esc_html($label); ?></label></th>
            <td>
                <input type="number" name="faq_group_order" id="faq_group_order" value="<?php echo esc_attr($value); ?>" min="0" step="1">
                <p class="description"><?php echo esc_html($hint); ?></p>
            </td>
        </tr>
        <?php
    }
}
add_action('faq_group_edit_form_fields', 'hireai_faq_group_admin_edit_order_field');

if (!function_exists('hireai_faq_group_save_admin_order')) {
    /**
     * Persist faq_group_order from the term add/edit forms.
     *
     * @param int $term_id Term ID.
     * @return void
     */
    function hireai_faq_group_save_admin_order($term_id) {
        if (!current_user_can('manage_categories')) {
            return;
        }
        if (!isset($_POST['hireai_faq_group_order_nonce'])) {
            return;
        }
        $nonce = sanitize_text_field(wp_unslash($_POST['hireai_faq_group_order_nonce']));
        if (!wp_verify_nonce($nonce, 'hireai_faq_group_order')) {
            return;
        }

        $order = isset($_POST['faq_group_order']) ? absint(wp_unslash($_POST['faq_group_order'])) : 90;
        update_term_meta((int) $term_id, 'faq_group_order', $order);

        $lang = isset($_POST['faq_group_lang'])
            ? sanitize_key(wp_unslash($_POST['faq_group_lang']))
            : '';
        if (in_array($lang, ['zh', 'en'], true)) {
            update_term_meta((int) $term_id, 'faq_group_lang', $lang);
            if (function_exists('pll_set_term_language')) {
                pll_set_term_language((int) $term_id, $lang);
            }
        }
    }
}
add_action('created_faq_group', 'hireai_faq_group_save_admin_order');
add_action('edited_faq_group', 'hireai_faq_group_save_admin_order');

if (!function_exists('hireai_faq_group_default_language_on_create')) {
    /**
     * Give terms created outside the term form (REST, imports) a language.
     *
     * @param int $term_id Term ID.
     * @return void
     */
    function hireai_faq_group_default_language_on_create($term_id) {
        $stored = strtolower(substr((string) get_term_meta((int) $term_id, 'faq_group_lang', true), 0, 2));
        if (in_array($stored, ['zh', 'en'], true)) {
            return;
        }

        $lang = hireai_faq_admin_ui_lang();
        update_term_meta((int) $term_id, 'faq_group_lang', $lang);
        if (function_exists('pll_set_term_language')) {
            pll_set_term_language((int) $term_id, $lang);
        }
    }
}
add_action('created_faq_group', 'hireai_faq_group_default_language_on_create', 5);

if (!function_exists('hireai_faq_group_admin_term_columns')) {
    /**
     * Add a sortable-style order column to the FAQ Group term list.
     *
     * @param array $columns Existing columns.
     * @return array
     */
    function hireai_faq_group_admin_term_columns($columns) {
        $lang = hireai_faq_admin_ui_lang();
        $new  = [];
        foreach ((array) $columns as $key => $label) {
            $new[$key] = $label;
            if ('name' === $key) {
                $new['faq_group_order'] = ('en' === $lang) ? 'Order' : '排序';
                $new['faq_group_lang']  = ('en' === $lang) ? 'Language' : '语言';
            }
        }
        if (!isset($new['faq_group_order'])) {
            $new['faq_group_order'] = ('en' === $lang) ? 'Order' : '排序';
        }
        if (!isset($new['faq_group_lang'])) {
            $new['faq_group_lang'] = ('en' === $lang) ? 'Language' : '语言';
        }
        return $new;
    }
}
add_filter('manage_edit-faq_group_columns', 'hireai_faq_group_admin_term_columns');

if (!function_exists('hireai_faq_group_admin_term_column_value')) {
    /**
     * Render the order and language column values.
     *
     * @param string $content Existing content.
     * @param string $column  Column key.
     * @param int    $term_id Term ID.
     * @return string
     */
    function hireai_faq_group_admin_term_column_value($content, $column, $term_id) {
        if ('faq_group_lang' === $column) {
            $term_lang = hireai_faq_group_term_language((int) $term_id);
            return ('en' === $term_lang) ? 'English' : (('zh' === $term_lang) ? '中文' : '—');
        }
        if ('faq_group_order' !== $column) {
            return $content;
        }
        $term = get_term((int) $term_id, 'faq_group');
        return ($term instanceof WP_Term) ? (string) hireai_faq_group_term_order($term) : $content;
    }
}
add_filter('manage_faq_group_custom_column', 'hireai_faq_group_admin_term_column_value', 10, 3);

if (!function_exists('hireai_faq_group_admin_post_column_title')) {
    function hireai_faq_group_admin_post_column_title() {
        return ('en' === hireai_faq_admin_ui_lang()) ? 'FAQ Group' : 'FAQ 分组';
    }
}

if (!function_exists('hireai_faq_group_admin_add_post_column')) {
    /**
     * Add the FAQ Group column to the posts list.
     *
     * @param array  $columns   Existing columns.
     * @param string $post_type Current post type.
     * @return array
     */
    function hireai_faq_group_admin_add_post_column($columns, $post_type) {
        if ('post' !== $post_type || !is_array($columns)) {
            return $columns;
        }

        $new = [];
        $anchors = ['hireai_case_scene', 'categories', 'title'];
        $insert_after = '';
        foreach ($anchors as $anchor) {
            if (isset($columns[$anchor])) {
                $insert_after = $anchor;
                break;
            }
        }

        foreach ($columns as $key => $label) {
            $new[$key] = $label;
            if ($key === $insert_after) {
                $new['hireai_faq_group'] = hireai_faq_group_admin_post_column_title();
            }
        }
        if (!isset($new['hireai_faq_group'])) {
            $new['hireai_faq_group'] = hireai_faq_group_admin_post_column_title();
        }

        return $new;
    }
}
add_filter('manage_posts_columns', 'hireai_faq_group_admin_add_post_column', 11, 2);

if (!function_exists('hireai_faq_group_admin_render_post_column')) {
    /**
     * Render the FAQ Group column value for one post.
     *
     * @param string $column  Column key.
     * @param int    $post_id Post ID.
     * @return void
     */
    function hireai_faq_group_admin_render_post_column($column, $post_id) {
        if ('hireai_faq_group' !== $column) {
            return;
        }

        $terms = get_the_terms((int) $post_id, 'faq_group');
        if (empty($terms) || is_wp_error($terms)) {
            echo '<span style="color:#8c8f94">—</span>';
            return;
        }

        $links = [];
        foreach ($terms as $term) {
            $url = get_edit_term_link((int) $term->term_id, 'faq_group');
            $links[] = $url
                ? '<a href="' . esc_url($url) . '">' . esc_html($term->name) . '</a>'
                : esc_html($term->name);
        }
        echo implode(', ', $links);
    }
}
add_action('manage_posts_custom_column', 'hireai_faq_group_admin_render_post_column', 10, 2);

if (!function_exists('hireai_faq_post_order_metabox')) {
    /**
     * Register the FAQ order metabox. Inside one group the lowest menu_order
     * renders first; ties fall back to the question title.
     *
     * @return void
     */
    function hireai_faq_post_order_metabox() {
        if (!taxonomy_exists('faq_group')) {
            return;
        }
        add_meta_box(
            'hireai_faq_post_order',
            ('en' === hireai_faq_admin_ui_lang()) ? 'FAQ position' : 'FAQ 组内排序',
            'hireai_faq_post_order_metabox_render',
            'post',
            'side',
            'default'
        );
    }
}
add_action('add_meta_boxes_post', 'hireai_faq_post_order_metabox');

if (!function_exists('hireai_faq_post_order_metabox_render')) {
    /**
     * Render the menu_order input for a FAQ post.
     *
     * @param WP_Post $post Current post.
     * @return void
     */
    function hireai_faq_post_order_metabox_render($post) {
        $lang  = hireai_faq_admin_ui_lang();
        $value = (int) get_post_field('menu_order', $post->ID);
        $terms = get_the_terms((int) $post->ID, 'faq_group');
        $has_group = !empty($terms) && !is_wp_error($terms);
        wp_nonce_field('hireai_faq_post_order', 'hireai_faq_post_order_nonce');
        ?>
        <p>
            <label for="hireai_faq_menu_order"><strong><?php echo esc_html(('en' === $lang) ? 'Order in group' : '组内序号'); ?></strong></label>
            <input type="number" name="hireai_faq_menu_order" id="hireai_faq_menu_order" value="<?php echo esc_attr((string) $value); ?>" min="0" step="1" class="widefat">
        </p>
        <p class="description">
            <?php echo esc_html(('en' === $lang)
                ? 'Lower numbers render first. Suggested: 10, 20, 30… Ties sort by question title.'
                : '数值越小越靠前，建议按 10 / 20 / 30 递增；同序号按问题标题排序。'); ?>
        </p>
        <?php if (!$has_group) : ?>
            <p class="description" style="color:#b32d2e;">
                <?php echo esc_html(('en' === $lang)
                    ? 'This post is not assigned to a FAQ group yet, so it will not appear on the FAQ page.'
                    : '本文章尚未选择「FAQ 分组」，不会出现在 FAQ 页面。'); ?>
            </p>
        <?php endif; ?>
        <?php
    }
}

if (!function_exists('hireai_faq_post_order_save')) {
    /**
     * Persist the FAQ order into menu_order on save.
     *
     * Uses wp_insert_post_data instead of wp_update_post() so a normal post
     * save does not recurse into itself.
     *
     * @param array $data    Slashed post data about to be inserted.
     * @param array $postarr Raw post array.
     * @return array
     */
    function hireai_faq_post_order_save($data, $postarr) {
        if (('post' !== ($data['post_type'] ?? '')) || !isset($_POST['hireai_faq_post_order_nonce'])) {
            return $data;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return $data;
        }
        $nonce = sanitize_text_field(wp_unslash($_POST['hireai_faq_post_order_nonce']));
        if (!wp_verify_nonce($nonce, 'hireai_faq_post_order')) {
            return $data;
        }
        $post_id = (int) ($postarr['ID'] ?? 0);
        $allowed = ($post_id > 0) ? current_user_can('edit_post', $post_id) : current_user_can('edit_posts');
        if (!$allowed) {
            return $data;
        }
        if (!isset($_POST['hireai_faq_menu_order'])) {
            return $data;
        }

        $data['menu_order'] = absint(wp_unslash($_POST['hireai_faq_menu_order']));

        return $data;
    }
}
add_filter('wp_insert_post_data', 'hireai_faq_post_order_save', 10, 2);

/* =========================================================================
 * v3.11.40 — FAQ「Why HireAIPeople?」自动入库
 * v3.11.41 — 双语物理页定位（五级兜底）+ 远程诊断/强制植入 + 缓存清理
 *
 * 主题更新后由 init 自动把 why-hireai 分类写入 FAQ 页的 ACF repeater，
 * 不依赖 WP-CLI。按语言分别写入各自 FAQ 物理页的 faq_data_categories_zh /
 * faq_data_categories_en；原值先备份到 option，便于回滚。
 * ========================================================================= */

if (!function_exists('hireai_faq_why_hireai_template_value')) {
    /**
     * Return the raw page template meta, using "default" when unset.
     *
     * @param int $page_id Page ID.
     * @return string
     */
    function hireai_faq_why_hireai_template_value($page_id) {
        $value = get_post_meta((int) $page_id, '_wp_page_template', true);
        $value = is_string($value) ? trim($value) : '';

        return ('' !== $value) ? $value : 'default';
    }
}

if (!function_exists('hireai_faq_why_hireai_page_is_usable')) {
    /**
     * Check that a candidate ID is a non-trashed page.
     *
     * @param int $page_id Page ID.
     * @return bool
     */
    function hireai_faq_why_hireai_page_is_usable($page_id) {
        $page = get_post((int) $page_id);

        return ($page instanceof WP_Post && 'page' === $page->post_type && 'trash' !== $page->post_status);
    }
}

if (!function_exists('hireai_faq_why_hireai_page_language')) {
    /**
     * Best-effort language for one physical FAQ page.
     *
     * @param int $page_id Page ID.
     * @return string zh|en
     */
    function hireai_faq_why_hireai_page_language($page_id) {
        if (function_exists('pll_get_post_language')) {
            $language = (string) pll_get_post_language((int) $page_id);
            $language = strtolower(substr($language, 0, 2));
            if ('en' === $language || 'zh' === $language) {
                return $language;
            }
        }

        $slug = strtolower((string) get_post_field('post_name', (int) $page_id));
        if ('faq-2' === $slug || 'faq-3' === $slug || 0 === strpos($slug, 'faq-en')) {
            return 'en';
        }

        $permalink = (string) get_permalink((int) $page_id);
        if ('' !== $permalink && preg_match('#/en(/|$)#', $permalink)) {
            return 'en';
        }

        return 'zh';
    }
}

if (!function_exists('hireai_faq_why_hireai_page_candidates')) {
    /**
     * Locate FAQ page candidates using the five ordered fallback strategies.
     *
     * @return array{candidates:array<int,array<string,mixed>>,attempts:array<string,int>}
     */
    function hireai_faq_why_hireai_page_candidates() {
        $candidates = [];
        $seen       = [];
        $attempts   = [
            'template' => 0,
            'slug'     => 0,
            'content'  => 0,
            'constant' => 0,
            'option'   => 0,
        ];

        $push = static function ($strategy, $page_id) use (&$candidates, &$seen) {
            $page_id = (int) $page_id;
            if ($page_id <= 0 || !hireai_faq_why_hireai_page_is_usable($page_id)) {
                return;
            }

            $key = $strategy . ':' . $page_id;
            if (isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;

            $candidates[] = [
                'strategy' => (string) $strategy,
                'page_id'  => $page_id,
                'slug'     => (string) get_post_field('post_name', $page_id),
                'title'    => (string) get_post_field('post_title', $page_id),
                'status'   => (string) get_post_field('post_status', $page_id),
                'template' => hireai_faq_why_hireai_template_value($page_id),
                'lang'     => hireai_faq_why_hireai_page_language($page_id),
            ];
        };

        /* 1. Explicit page template (kept as the primary strategy). */
        $template_pages = get_pages([
            'post_type'   => 'page',
            'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
            'meta_key'    => '_wp_page_template',
            'meta_value'  => 'page-faq.php',
            'sort_column' => 'ID',
            'sort_order'  => 'ASC',
            'lang'        => '',
        ]);
        $template_pages = is_array($template_pages) ? $template_pages : [];
        $attempts['template'] = count($template_pages);
        foreach ($template_pages as $page) {
            if ($page instanceof WP_Post) {
                $push('template', $page->ID);
            }
        }

        /* 2. Known slugs, including a Polylang all-language scan. */
        $slugs      = ['faq', 'faq-en', 'faq-zh', '常见问题', 'faq-2', 'faq-3'];
        $slug_hits  = 0;
        foreach ($slugs as $slug) {
            $page = get_page_by_path($slug, OBJECT, 'page');
            if ($page instanceof WP_Post) {
                $push('slug:' . $slug, $page->ID);
                $slug_hits++;
            }
        }

        $all_pages = get_pages([
            'post_type'   => 'page',
            'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
            'sort_column' => 'ID',
            'sort_order'  => 'ASC',
            'lang'        => '',
        ]);
        $all_pages = is_array($all_pages) ? $all_pages : [];
        foreach ($all_pages as $page) {
            if (!($page instanceof WP_Post)) {
                continue;
            }
            $name    = (string) $page->post_name;
            $decoded = urldecode($name);
            $uri     = trim((string) get_page_uri($page), '/');
            $uri     = ('' !== $uri) ? basename($uri) : '';
            if (in_array($name, $slugs, true) || in_array($decoded, $slugs, true) || in_array($uri, $slugs, true)) {
                $before = count($candidates);
                $push('slug:scan', $page->ID);
                if (count($candidates) > $before) {
                    $slug_hits++;
                }
            }
        }
        $attempts['slug'] = $slug_hits;

        /* 3. FAQ marker in page content. */
        global $wpdb;
        $like        = '%' . $wpdb->esc_like('hireai_faq') . '%';
        $content_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s AND post_status NOT IN ('trash','auto-draft') AND post_content LIKE %s ORDER BY ID ASC LIMIT 20",
            'page',
            $like
        ));
        $content_ids = is_array($content_ids) ? $content_ids : [];
        $attempts['content'] = count($content_ids);
        foreach ($content_ids as $content_id) {
            $push('content', $content_id);
        }

        /* 4. Explicit constant or option override. */
        if (defined('HIREAI_FAQ_PAGE_ID')) {
            $push('constant:HIREAI_FAQ_PAGE_ID', (int) constant('HIREAI_FAQ_PAGE_ID'));
            $attempts['constant'] = 1;
        }

        $option_page_id = (int) get_option('hireai_faq_page_id', 0);
        if ($option_page_id > 0) {
            $push('option:hireai_faq_page_id', $option_page_id);
            $attempts['option'] = 1;
        }

        return [
            'candidates' => $candidates,
            'attempts'   => $attempts,
        ];
    }
}

if (!function_exists('hireai_faq_why_hireai_locate_page')) {
    /**
     * Return the first usable candidate plus the full lookup trace.
     *
     * @return array{page_id:int,strategy:string,candidate:array<string,mixed>|null,lookup:array<string,mixed>}
     */
    function hireai_faq_why_hireai_locate_page() {
        $lookup = hireai_faq_why_hireai_page_candidates();

        foreach ($lookup['candidates'] as $candidate) {
            if (hireai_faq_why_hireai_page_is_usable($candidate['page_id'])) {
                return [
                    'page_id'   => (int) $candidate['page_id'],
                    'strategy'  => (string) $candidate['strategy'],
                    'candidate' => $candidate,
                    'lookup'    => $lookup,
                ];
            }
        }

        return [
            'page_id'   => 0,
            'strategy'  => '',
            'candidate' => null,
            'lookup'    => $lookup,
        ];
    }
}

if (!function_exists('hireai_faq_why_hireai_language_pages')) {
    /**
     * Pick one target page per language. If only one physical page exists,
     * both languages fall back to it (the pre-v3.11.41 behaviour).
     *
     * @param array<string,mixed>|null $located Optional locate_page() result.
     * @return array{zh:int,en:int}
     */
    function hireai_faq_why_hireai_language_pages($located = null) {
        if (!is_array($located)) {
            $located = hireai_faq_why_hireai_locate_page();
        }

        $targets = ['zh' => 0, 'en' => 0];
        $primary = (int) ($located['page_id'] ?? 0);
        $lookup  = is_array($located['lookup'] ?? null) ? $located['lookup'] : [];

        foreach ((array) ($lookup['candidates'] ?? []) as $candidate) {
            $language = (string) ($candidate['lang'] ?? '');
            if (!isset($targets[$language]) || $targets[$language] > 0) {
                continue;
            }
            $targets[$language] = (int) ($candidate['page_id'] ?? 0);
        }

        foreach (['zh', 'en'] as $language) {
            if ($targets[$language] <= 0) {
                $targets[$language] = $primary;
            }
        }

        return $targets;
    }
}

if (!function_exists('hireai_faq_why_hireai_find_page_id')) {
    /**
     * Locate the primary FAQ page using five ordered fallback strategies.
     *
     * @return int
     */
    function hireai_faq_why_hireai_find_page_id() {
        $located = hireai_faq_why_hireai_locate_page();

        if ($located['page_id'] > 0) {
            return (int) $located['page_id'];
        }

        $attempts = (array) ($located['lookup']['attempts'] ?? []);
        error_log(sprintf(
            '[hireai faq why seed] page lookup failed; attempts: template=%d slug=%d content=%d constant=%d option=%d',
            (int) ($attempts['template'] ?? 0),
            (int) ($attempts['slug'] ?? 0),
            (int) ($attempts['content'] ?? 0),
            (int) ($attempts['constant'] ?? 0),
            (int) ($attempts['option'] ?? 0)
        ));

        return 0;
    }
}

if (!function_exists('hireai_faq_why_hireai_prepare_rows')) {
    /**
     * Return the repeater rows with why-hireai at index 0.
     *
     * Existing row at index 0 is left untouched (admin edits win). A row
     * elsewhere is moved to index 0 and refreshed from the canonical payload.
     *
     * @param mixed  $rows Current repeater value.
     * @param string $lang zh|en
     * @return array{rows:array,changed:bool,action:string}
     */
    function hireai_faq_why_hireai_prepare_rows($rows, $lang) {
        $rows = is_array($rows) ? array_values($rows) : [];

        if (empty($rows) && function_exists('hireai_faq_default_categories')) {
            $rows = hireai_faq_default_categories($lang);
        }

        $existing_index = null;

        foreach ($rows as $index => $row) {
            $key = isset($row['category_key']) ? trim((string) $row['category_key']) : '';
            if ('why-hireai' === $key) {
                $existing_index = $index;
                break;
            }
        }

        if (0 === $existing_index) {
            return [
                'rows'    => $rows,
                'changed' => false,
                'action'  => 'present',
            ];
        }

        if (null !== $existing_index) {
            unset($rows[$existing_index]);
            $rows = array_values($rows);
        }

        array_unshift($rows, hireai_faq_why_hireai_category_row($lang));

        return [
            'rows'    => $rows,
            'changed' => true,
            'action'  => (null === $existing_index) ? 'inserted' : 'moved',
        ];
    }
}

if (!function_exists('hireai_faq_why_hireai_row_is_first')) {
    /**
     * Verify the saved repeater starts with a complete why-hireai row.
     *
     * @param mixed  $rows Saved repeater value.
     * @param string $lang zh|en
     * @return bool
     */
    function hireai_faq_why_hireai_row_is_first($rows, $lang = 'zh') {
        if (!is_array($rows) || empty($rows[0]) || !is_array($rows[0])) {
            return false;
        }

        $key = isset($rows[0]['category_key']) ? trim((string) $rows[0]['category_key']) : '';
        if ('why-hireai' !== $key) {
            return false;
        }

        if (
            !is_array($rows[0]['faq_entries'] ?? null)
            || 6 !== count($rows[0]['faq_entries'])
        ) {
            return false;
        }

        $expected = hireai_faq_why_hireai_category_row($lang);
        $expected_question = (string) ($expected['faq_entries'][0]['question'] ?? '');
        $actual_question   = (string) ($rows[0]['faq_entries'][0]['question'] ?? '');

        return '' !== $expected_question && $expected_question === $actual_question;
    }
}

if (!function_exists('hireai_faq_why_hireai_backup_once')) {
    /**
     * Store the pre-migration repeater values once for rollback.
     *
     * v3.11.41 adds an optional per-page map so bilingual physical pages are
     * backed up separately. The legacy top-level "page_id"/"fields" keys are
     * kept so the existing restore helper still works.
     *
     * @param int   $page_id FAQ page ID.
     * @param mixed $zh_original Original zh repeater value.
     * @param mixed $en_original Original en repeater value.
     * @param array $extra_pages Optional page_id => ['faq_data_categories_zh'=>..., 'faq_data_categories_en'=>...].
     * @return void
     */
    function hireai_faq_why_hireai_backup_once($page_id, $zh_original, $en_original) {
        $args        = func_get_args();
        $extra_pages = isset($args[3]) && is_array($args[3]) ? $args[3] : [];
        $existing    = get_option('hireai_faq_why_seed_backup_v1', false);
        $backup   = false !== $existing ? json_decode((string) $existing, true) : null;

        if (!is_array($backup)) {
            $backup = [
                'created_at' => time(),
                'page_id'    => (int) $page_id,
                'fields'     => [
                    'faq_data_categories_zh' => is_array($zh_original) ? $zh_original : [],
                    'faq_data_categories_en' => is_array($en_original) ? $en_original : [],
                ],
            ];
        }

        if (!isset($backup['pages']) || !is_array($backup['pages'])) {
            $backup['pages'] = [];
        }

        $page_key = (string) (int) $page_id;
        if (!isset($backup['pages'][$page_key])) {
            $backup['pages'][$page_key] = [
                'fields' => [
                    'faq_data_categories_zh' => is_array($zh_original) ? $zh_original : [],
                    'faq_data_categories_en' => is_array($en_original) ? $en_original : [],
                ],
            ];
        }

        foreach ((array) $extra_pages as $extra_id => $extra_fields) {
            $extra_id = (int) $extra_id;
            if ($extra_id <= 0 || isset($backup['pages'][(string) $extra_id])) {
                continue;
            }
            $backup['pages'][(string) $extra_id] = [
                'fields' => [
                    'faq_data_categories_zh' => is_array($extra_fields['faq_data_categories_zh'] ?? null)
                        ? $extra_fields['faq_data_categories_zh']
                        : [],
                    'faq_data_categories_en' => is_array($extra_fields['faq_data_categories_en'] ?? null)
                        ? $extra_fields['faq_data_categories_en']
                        : [],
                ],
            ];
        }

        update_option(
            'hireai_faq_why_seed_backup_v1',
            wp_json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            false
        );
    }
}

if (!function_exists('hireai_faq_why_hireai_language_status')) {
    /**
     * Inspect one language repeater on one page.
     *
     * @param int    $page_id Page ID.
     * @param string $lang zh|en
     * @return array<string,mixed>
     */
    function hireai_faq_why_hireai_language_status($page_id, $lang) {
        $lang  = ('en' === $lang) ? 'en' : 'zh';
        $field = ('en' === $lang) ? 'faq_data_categories_en' : 'faq_data_categories_zh';
        $rows  = (($page_id > 0) && function_exists('get_field')) ? get_field($field, (int) $page_id) : null;
        $rows  = is_array($rows) ? array_values($rows) : [];
        $keys  = [];
        $index = null;

        foreach ($rows as $row_index => $row) {
            $key    = is_array($row) && isset($row['category_key']) ? trim((string) $row['category_key']) : '';
            $keys[] = $key;
            if ('why-hireai' === $key && null === $index) {
                $index = (int) $row_index;
            }
        }

        return [
            'page_id'    => (int) $page_id,
            'field'      => $field,
            'rows'       => count($rows),
            'keys'       => $keys,
            'has_why'    => (null !== $index),
            'why_index'  => $index,
            'at_index_0' => (0 === $index),
        ];
    }
}

if (!function_exists('hireai_faq_why_hireai_purge_cache')) {
    /**
     * Purge LiteSpeed (when present) and the WP object cache after a write.
     *
     * @return array{litespeed:bool,wp_cache:bool}
     */
    function hireai_faq_why_hireai_purge_cache() {
        $result = ['litespeed' => false, 'wp_cache' => false];

        if (class_exists('LiteSpeed_Cache_API') && method_exists('LiteSpeed_Cache_API', 'purge_all')) {
            LiteSpeed_Cache_API::purge_all();
            $result['litespeed'] = true;
        } elseif (class_exists('\LiteSpeed\Purge') && method_exists('\LiteSpeed\Purge', 'purge_all')) {
            \LiteSpeed\Purge::purge_all('hireai faq why seed v3.11.41');
            $result['litespeed'] = true;
        } elseif (has_action('litespeed_purge_all')) {
            do_action('litespeed_purge_all');
            $result['litespeed'] = true;
        }

        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
            $result['wp_cache'] = true;
        }

        return $result;
    }
}

if (!function_exists('hireai_faq_why_hireai_execute_seed')) {
    /**
     * Execute the seed without option/transient guards and return diagnostics.
     *
     * v3.11.41 writes each language to its own physical FAQ page when Polylang
     * exposes separate zh/en pages. A single-page site still writes both fields
     * to the same page.
     *
     * @param string $context auto|force
     * @return array<string,mixed>
     */
    function hireai_faq_why_hireai_execute_seed($context = 'auto') {
        $result = [
            'context'  => (string) $context,
            'status'   => 'error',
            'message'  => '',
            'page_id'  => 0,
            'strategy' => '',
            'targets'  => ['zh' => 0, 'en' => 0],
            'before'   => ['zh' => 0, 'en' => 0],
            'after'    => ['zh' => 0, 'en' => 0],
            'written'  => [],
            'cache'    => ['litespeed' => false, 'wp_cache' => false],
            'lookup'   => null,
        ];

        $located                = hireai_faq_why_hireai_locate_page();
        $result['page_id']      = (int) $located['page_id'];
        $result['strategy']     = (string) $located['strategy'];
        $result['lookup']       = $located['lookup'];
        $result['targets']      = hireai_faq_why_hireai_language_pages($located);

        if (
            !function_exists('get_field')
            || !function_exists('update_field')
            || !function_exists('hireai_faq_why_hireai_category_row')
        ) {
            $result['status']  = 'skipped';
            $result['message'] = 'ACF or canonical payload unavailable';
            return $result;
        }

        if ($result['page_id'] <= 0) {
            $result['status']  = 'skipped';
            $result['message'] = 'FAQ page not found by any strategy';
            return $result;
        }

        $target_pages = array_values(array_unique(array_filter(array_map('intval', $result['targets']))));
        if (empty($target_pages)) {
            $result['status']  = 'skipped';
            $result['message'] = 'No usable FAQ target page';
            return $result;
        }

        $originals = [];
        foreach ($target_pages as $target_page_id) {
            $originals[$target_page_id] = [
                'faq_data_categories_zh' => get_field('faq_data_categories_zh', $target_page_id),
                'faq_data_categories_en' => get_field('faq_data_categories_en', $target_page_id),
            ];
        }

        $plans = [];
        foreach (['zh', 'en'] as $lang) {
            $target_page_id = (int) ($result['targets'][$lang] ?? 0);
            $field_name     = ('en' === $lang) ? 'faq_data_categories_en' : 'faq_data_categories_zh';
            $rows           = $originals[$target_page_id][$field_name] ?? [];
            $rows           = is_array($rows) ? array_values($rows) : [];
            $plan           = hireai_faq_why_hireai_prepare_rows($rows, $lang);
            $plan['page_id'] = $target_page_id;
            $plan['field']   = $field_name;
            $plans[$lang]    = $plan;
            $result['before'][$lang] = count($rows);
        }

        if (!$plans['zh']['changed'] && !$plans['en']['changed']) {
            foreach ($plans as $lang => $plan) {
                $result['written'][] = [
                    'lang'     => $lang,
                    'page_id'  => (int) $plan['page_id'],
                    'field'    => (string) $plan['field'],
                    'action'   => 'present',
                    'changed'  => false,
                    'written'  => false,
                    'verified' => true,
                    'before'   => (int) $result['before'][$lang],
                    'after'    => (int) $result['before'][$lang],
                    'entries'  => 0,
                ];
            }
            $result['after']   = $result['before'];
            $result['status']  = 'already_present';
            $result['message'] = 'why-hireai already present in both languages';

            update_option('hireai_faq_why_seed_v1', time(), false);
            delete_transient('hireai_faq_why_seed_cooldown');
            $result['cache'] = hireai_faq_why_hireai_purge_cache();

            return $result;
        }

        $backup_page_id = $target_pages[0];
        $extra_pages    = [];
        foreach ($target_pages as $target_page_id) {
            if ($target_page_id !== $backup_page_id) {
                $extra_pages[$target_page_id] = $originals[$target_page_id];
            }
        }
        hireai_faq_why_hireai_backup_once(
            $backup_page_id,
            $originals[$backup_page_id]['faq_data_categories_zh'] ?? [],
            $originals[$backup_page_id]['faq_data_categories_en'] ?? [],
            $extra_pages
        );

        try {
            foreach ($plans as $lang => $plan) {
                $target_page_id = (int) $plan['page_id'];
                $field_name     = (string) $plan['field'];
                $record         = [
                    'lang'     => $lang,
                    'page_id'  => $target_page_id,
                    'field'    => $field_name,
                    'action'   => (string) $plan['action'],
                    'changed'  => (bool) $plan['changed'],
                    'written'  => false,
                    'verified' => true,
                    'before'   => (int) $result['before'][$lang],
                    'after'    => (int) $result['before'][$lang],
                    'entries'  => 0,
                ];

                if (!$plan['changed']) {
                    $result['written'][] = $record;
                    continue;
                }

                $field_key = ('en' === $lang) ? 'field_faq_data_categories_en' : 'field_faq_data_categories_zh';
                $updated   = update_field($field_key, $plan['rows'], $target_page_id);
                if (false === $updated) {
                    $updated = update_field($field_name, $plan['rows'], $target_page_id);
                }

                if (function_exists('acf_flush_value_cache')) {
                    acf_flush_value_cache($target_page_id, $field_name);
                }
                if (function_exists('clean_post_cache')) {
                    clean_post_cache($target_page_id);
                }

                $saved = get_field($field_name, $target_page_id);
                if (!hireai_faq_why_hireai_row_is_first($saved, $lang)) {
                    throw new RuntimeException(sprintf(
                        'verification failed for %s on page %d',
                        $field_name,
                        $target_page_id
                    ));
                }

                $record['written']  = true;
                $record['verified'] = true;
                $record['after']    = is_array($saved) ? count($saved) : 0;
                $record['entries']  = count($plan['rows'][0]['faq_entries'] ?? []);
                $result['written'][] = $record;
            }

            $zh_status = hireai_faq_why_hireai_language_status($result['targets']['zh'], 'zh');
            $en_status = hireai_faq_why_hireai_language_status($result['targets']['en'], 'en');
            $result['after'] = [
                'zh' => (int) $zh_status['rows'],
                'en' => (int) $en_status['rows'],
            ];

            $fully_seeded = !empty($zh_status['at_index_0']) && !empty($en_status['at_index_0']);
            if (!$fully_seeded) {
                throw new RuntimeException(sprintf(
                    'post-write verification failed (zh=%s en=%s)',
                    !empty($zh_status['at_index_0']) ? 'ok' : 'missing',
                    !empty($en_status['at_index_0']) ? 'ok' : 'missing'
                ));
            }

            update_option('hireai_faq_why_seed_v1', time(), false);
            delete_transient('hireai_faq_why_seed_cooldown');
            $result['cache']   = hireai_faq_why_hireai_purge_cache();
            $result['status']  = 'complete';
            $result['message'] = sprintf(
                'why-hireai seeded on zh page %d and en page %d',
                (int) $result['targets']['zh'],
                (int) $result['targets']['en']
            );
        } catch (Throwable $error) {
            $zh_status = hireai_faq_why_hireai_language_status($result['targets']['zh'], 'zh');
            $en_status = hireai_faq_why_hireai_language_status($result['targets']['en'], 'en');
            $result['after'] = [
                'zh' => (int) $zh_status['rows'],
                'en' => (int) $en_status['rows'],
            ];
            $result['status']  = 'error';
            $result['message'] = $error->getMessage();
        }

        return $result;
    }
}

if (!function_exists('hireai_faq_why_hireai_seed_suggestion')) {
    /**
     * One-line next-step hint for the remote diagnostic.
     *
     * @param array<string,mixed> $result execute_seed() result.
     * @return string
     */
    function hireai_faq_why_hireai_seed_suggestion($result = []) {
        if (!function_exists('get_field') || !function_exists('update_field')) {
            return 'ACF 未就绪：先启用 ACF 并打开一次后台，再重新执行 force。';
        }

        $page_id = (int) ($result['page_id'] ?? 0);
        if ($page_id <= 0) {
            return '未找到 FAQ 页面：在 wp-config.php 定义 HIREAI_FAQ_PAGE_ID，或写入 option hireai_faq_page_id 后重试。';
        }

        $targets = is_array($result['targets'] ?? null) ? $result['targets'] : ['zh' => $page_id, 'en' => $page_id];
        $zh      = hireai_faq_why_hireai_language_status((int) ($targets['zh'] ?? 0), 'zh');
        $en      = hireai_faq_why_hireai_language_status((int) ($targets['en'] ?? 0), 'en');

        if (!empty($zh['at_index_0']) && !empty($en['at_index_0'])) {
            return '中英两种语言均已植入：可回 FAQ 页面 ACF 中微调；需要覆盖为 canonical 内容时再执行 force。';
        }

        return '页面已找到但数据仍缺失：执行 force 重新植入；若仍失败，检查 ACF 字段组是否启用及 _wp_page_template。';
    }
}

if (!function_exists('hireai_faq_why_hireai_maybe_seed')) {
    /**
     * Seed why-hireai once per site. Failures cool down for one hour.
     *
     * @return void
     */
    function hireai_faq_why_hireai_maybe_seed() {
        if (get_option('hireai_faq_why_seed_v1')) {
            return;
        }

        if (get_transient('hireai_faq_why_seed_cooldown')) {
            return;
        }

        $result = hireai_faq_why_hireai_execute_seed('auto');

        if (in_array($result['status'], ['complete', 'already_present'], true)) {
            if (!get_option('hireai_faq_why_seed_v1')) {
                update_option('hireai_faq_why_seed_v1', time(), false);
            }
            delete_transient('hireai_faq_why_seed_cooldown');
            error_log(sprintf(
                '[hireai faq why seed] %s primary=%d zh_page=%d en_page=%d categories=%s',
                $result['status'],
                (int) $result['page_id'],
                (int) $result['targets']['zh'],
                (int) $result['targets']['en'],
                implode(',', array_map(static function ($record) {
                    return sprintf(
                        '%s:%s(page=%d,+%d)',
                        $record['lang'],
                        $record['action'],
                        $record['page_id'],
                        (int) $record['entries']
                    );
                }, $result['written']))
            ));
            return;
        }

        set_transient('hireai_faq_why_seed_cooldown', 1, HOUR_IN_SECONDS);
        error_log(sprintf(
            '[hireai faq why seed] %s: %s (attempts: template=%d slug=%d content=%d constant=%d option=%d)',
            $result['status'],
            $result['message'],
            (int) ($result['lookup']['attempts']['template'] ?? 0),
            (int) ($result['lookup']['attempts']['slug'] ?? 0),
            (int) ($result['lookup']['attempts']['content'] ?? 0),
            (int) ($result['lookup']['attempts']['constant'] ?? 0),
            (int) ($result['lookup']['attempts']['option'] ?? 0)
        ));
    }
}
add_action('init', 'hireai_faq_why_hireai_maybe_seed', 20);

if (!function_exists('hireai_faq_why_hireai_restore_backup')) {
    /**
     * Restore the pre-migration repeater values from the backup option.
     *
     * Marks the seed option as rolled_back so init does not immediately seed
     * again. Delete hireai_faq_why_seed_v1 to allow a future migration.
     *
     * @return true|WP_Error
     */
    function hireai_faq_why_hireai_restore_backup() {
        $raw = get_option('hireai_faq_why_seed_backup_v1', '');

        if (!is_string($raw) || '' === $raw) {
            return new WP_Error('hireai_faq_why_no_backup', 'No why-hireai backup found.');
        }

        $backup = json_decode($raw, true);
        if (
            !is_array($backup)
            || empty($backup['page_id'])
            || empty($backup['fields'])
            || !is_array($backup['fields'])
        ) {
            return new WP_Error('hireai_faq_why_bad_backup', 'Why-hireai backup payload is invalid.');
        }

        if (!function_exists('update_field')) {
            return new WP_Error('hireai_faq_why_no_acf', 'ACF update_field() is unavailable.');
        }

        $page_id = (int) $backup['page_id'];

        foreach (['faq_data_categories_zh', 'faq_data_categories_en'] as $field_name) {
            if (!array_key_exists($field_name, $backup['fields'])) {
                continue;
            }

            $rows = is_array($backup['fields'][$field_name]) ? $backup['fields'][$field_name] : [];
            update_field($field_name, $rows, $page_id);

            if (function_exists('acf_flush_value_cache')) {
                acf_flush_value_cache($page_id, $field_name);
            }
        }

        update_option('hireai_faq_why_seed_v1', 'rolled_back', false);
        delete_transient('hireai_faq_why_seed_cooldown');
        error_log(sprintf('[hireai faq why seed] rolled back page=%d', $page_id));

        return true;
    }
}

if (!function_exists('hireai_faq_why_hireai_debug_text')) {
    /**
     * Plain-text diagnostic payload for ?hireai_faq_seed=debug.
     *
     * @return string
     */
    function hireai_faq_why_hireai_debug_text() {
        $theme   = wp_get_theme();
        $located = hireai_faq_why_hireai_locate_page();
        $targets = hireai_faq_why_hireai_language_pages($located);
        $lookup  = (array) ($located['lookup'] ?? []);
        $lines   = [];

        $lines[] = 'HireAIPeople FAQ seed diagnostic';
        $lines[] = 'Generated (UTC): ' . gmdate('Y-m-d H:i:s');
        $lines[] = 'Theme version: ' . (string) $theme->get('Version');
        $lines[] = '';
        $lines[] = 'Page candidates (ordered by strategy):';

        if (empty($lookup['candidates'])) {
            $lines[] = '  (none)';
        } else {
            foreach ($lookup['candidates'] as $index => $candidate) {
                $lines[] = sprintf(
                    '  [%d] strategy=%s page_id=%d slug=%s template=%s status=%s lang=%s title=%s',
                    $index,
                    (string) ($candidate['strategy'] ?? ''),
                    (int) ($candidate['page_id'] ?? 0),
                    (string) ($candidate['slug'] ?? ''),
                    (string) ($candidate['template'] ?? 'default'),
                    (string) ($candidate['status'] ?? ''),
                    (string) ($candidate['lang'] ?? ''),
                    (string) ($candidate['title'] ?? '')
                );
            }
        }

        $attempts = (array) ($lookup['attempts'] ?? []);
        $lines[] = sprintf(
            'Attempt counts: template=%d slug=%d content=%d constant=%d option=%d',
            (int) ($attempts['template'] ?? 0),
            (int) ($attempts['slug'] ?? 0),
            (int) ($attempts['content'] ?? 0),
            (int) ($attempts['constant'] ?? 0),
            (int) ($attempts['option'] ?? 0)
        );
        $lines[] = 'Selected primary page: ' . ((int) $located['page_id'] > 0
            ? sprintf('%d (strategy=%s)', (int) $located['page_id'], (string) $located['strategy'])
            : '(none)');
        $lines[] = sprintf('Language targets: zh=%d en=%d', (int) $targets['zh'], (int) $targets['en']);
        $lines[] = '';

        $seed_option = get_option('hireai_faq_why_seed_v1', false);
        $lines[] = 'Option hireai_faq_why_seed_v1: ' . (false === $seed_option ? '(missing)' : (string) $seed_option);
        if (is_numeric($seed_option)) {
            $lines[] = '  as UTC date: ' . gmdate('Y-m-d H:i:s', (int) $seed_option);
        }

        $cooldown         = get_transient('hireai_faq_why_seed_cooldown');
        $cooldown_timeout = (int) get_option('_transient_timeout_hireai_faq_why_seed_cooldown', 0);
        $lines[] = 'Transient hireai_faq_why_seed_cooldown: ' . (false === $cooldown ? 'inactive' : 'active');
        if ($cooldown_timeout > 0) {
            $lines[] = '  expires (UTC): ' . gmdate('Y-m-d H:i:s', $cooldown_timeout);
        }

        $lines[] = sprintf(
            'ACF: class=%s get_field=%s update_field=%s acf_init_fired=%s',
            class_exists('ACF') ? 'yes' : 'no',
            function_exists('get_field') ? 'yes' : 'no',
            function_exists('update_field') ? 'yes' : 'no',
            did_action('acf/init') ? 'yes' : 'no'
        );

        $acf_version = defined('ACF_VERSION') ? (string) ACF_VERSION : '';
        if ($acf_version === '' && function_exists('acf_get_setting')) {
            $acf_version = (string) acf_get_setting('version');
        }
        $acf_pro = (defined('ACF_PRO') && ACF_PRO) || class_exists('ACF_Pro') ? 'yes' : 'no';
        $repeater_supported = (class_exists('acf_field_repeater') || 'yes' === $acf_pro) ? 'yes' : 'no';
        $lines[] = 'ACF_VERSION=' . ($acf_version !== '' ? $acf_version : 'unknown');
        $lines[] = 'ACF_PRO=' . $acf_pro;
        $lines[] = 'REPEATER_SUPPORTED=' . $repeater_supported;
        $lines[] = '';

        $faq_mode = 'legacy';
        foreach (['zh', 'en'] as $lang) {
            $group_terms = function_exists('hireai_faq_group_terms_for_lang')
                ? hireai_faq_group_terms_for_lang($lang)
                : [];
            $group_ids = array_map('intval', wp_list_pluck($group_terms, 'term_id'));
            $post_count = 0;
            $group_counts = [];

            if (!empty($group_ids)) {
                $post_query = new WP_Query([
                    'post_type'      => 'post',
                    'post_status'    => 'publish',
                    'posts_per_page' => -1,
                    'fields'         => 'ids',
                    'no_found_rows'  => true,
                    'tax_query'      => [
                        [
                            'taxonomy' => 'faq_group',
                            'field'    => 'term_id',
                            'terms'    => $group_ids,
                            'operator' => 'IN',
                        ],
                    ],
                    'lang'           => $lang,
                ]);
                $post_count = count((array) $post_query->posts);

                foreach ($group_terms as $group_term) {
                    $group_query = new WP_Query([
                        'post_type'      => 'post',
                        'post_status'    => 'publish',
                        'posts_per_page' => -1,
                        'fields'         => 'ids',
                        'no_found_rows'  => true,
                        'tax_query'      => [
                            [
                                'taxonomy' => 'faq_group',
                                'field'    => 'term_id',
                                'terms'    => [(int) $group_term->term_id],
                                'operator' => 'IN',
                            ],
                        ],
                        'lang'           => $lang,
                    ]);
                    $group_key = (string) get_term_meta((int) $group_term->term_id, 'faq_group_key', true);
                    if ($group_key === '') {
                        $group_key = (string) $group_term->slug;
                    }
                    $group_counts[] = $group_key . ':' . count((array) $group_query->posts);
                }
            }

            $repeater_categories = 0;
            $repeater_rows       = 0;
            $field_name          = ('en' === $lang) ? 'faq_data_categories_en' : 'faq_data_categories_zh';
            $target_page_id      = (int) ($targets[$lang] ?? 0);
            if ($target_page_id > 0 && function_exists('get_field')) {
                $repeater_rows_value = get_field($field_name, $target_page_id);
                if (is_array($repeater_rows_value)) {
                    $repeater_categories = count($repeater_rows_value);
                    foreach ($repeater_rows_value as $repeater_row) {
                        if (is_array($repeater_row) && is_array($repeater_row['faq_entries'] ?? null)) {
                            $repeater_rows += count($repeater_row['faq_entries']);
                        }
                    }
                }
            }

            $lines[] = sprintf(
                '%s FAQ posts: posts=%d groups=%d group_counts=%s',
                $lang,
                $post_count,
                count($group_terms),
                empty($group_counts) ? '(none)' : implode(', ', $group_counts)
            );
            $lines[] = sprintf(
                '%s repeater snapshot: categories=%d rows=%d field=%s page_id=%d',
                $lang,
                $repeater_categories,
                $repeater_rows,
                $field_name,
                $target_page_id
            );

            if ($post_count > 0) {
                $faq_mode = 'posts';
            } elseif ('posts' !== $faq_mode && $repeater_rows > 0) {
                $faq_mode = 'repeater';
            }
        }
        $lines[] = 'FAQ_MODE=' . $faq_mode;
        $lines[] = '';

        foreach (['zh', 'en'] as $lang) {
            $status = hireai_faq_why_hireai_language_status((int) ($targets[$lang] ?? 0), $lang);
            $lines[] = sprintf(
                '%s target: page_id=%d field=%s rows=%d has_why_hireai=%s at_index_0=%s',
                $lang,
                (int) $status['page_id'],
                (string) $status['field'],
                (int) $status['rows'],
                !empty($status['has_why']) ? 'yes' : 'no',
                !empty($status['at_index_0']) ? 'yes' : 'no'
            );

            $key_parts = [];
            foreach ((array) $status['keys'] as $key_index => $key) {
                $key_parts[] = $key_index . ':' . ('' !== $key ? $key : '(empty)');
            }
            $lines[] = '  category_key list: ' . (empty($key_parts) ? '(none)' : implode(', ', $key_parts));
        }

        $lines[] = '';
        $lines[] = 'Next step: ' . hireai_faq_why_hireai_seed_suggestion([
            'page_id' => (int) $located['page_id'],
            'targets' => $targets,
        ]);

        return implode("\n", $lines) . "\n";
    }
}

if (!function_exists('hireai_faq_why_hireai_force_text')) {
    /**
     * Plain-text result payload for ?hireai_faq_seed=force.
     *
     * @param array<string,mixed> $result Seed execution result.
     * @param mixed               $previous_option Previous seed option.
     * @param mixed               $previous_cooldown Previous cooldown transient.
     * @return string
     */
    function hireai_faq_why_hireai_force_text($result, $previous_option, $previous_cooldown) {
        $theme = wp_get_theme();
        $lines = [];

        $lines[] = 'HireAIPeople FAQ seed FORCE';
        $lines[] = 'Generated (UTC): ' . gmdate('Y-m-d H:i:s');
        $lines[] = 'Theme version: ' . (string) $theme->get('Version');
        $lines[] = '';
        $lines[] = 'Cleanup order:';
        $lines[] = '  1. delete_option(hireai_faq_why_seed_v1); previous=' . (false === $previous_option ? '(missing)' : (string) $previous_option);
        $lines[] = '  2. delete_transient(hireai_faq_why_seed_cooldown); previous=' . (false === $previous_cooldown ? '(missing)' : (string) $previous_cooldown);
        $lines[] = '  3. execute seed';
        $lines[] = '  4. seed writes option on complete/already_present';
        $lines[] = '';
        $lines[] = sprintf(
            'Page: primary=%d strategy=%s zh_target=%d en_target=%d',
            (int) ($result['page_id'] ?? 0),
            (string) ($result['strategy'] ?? ''),
            (int) ($result['targets']['zh'] ?? 0),
            (int) ($result['targets']['en'] ?? 0)
        );
        $lines[] = sprintf(
            'Rows before: zh=%d en=%d',
            (int) ($result['before']['zh'] ?? 0),
            (int) ($result['before']['en'] ?? 0)
        );
        $lines[] = 'Status: ' . (string) ($result['status'] ?? 'error');
        $lines[] = 'Message: ' . (string) ($result['message'] ?? '');

        if (!empty($result['written'])) {
            $lines[] = 'Written records:';
            foreach ($result['written'] as $record) {
                $lines[] = sprintf(
                    '  %s page_id=%d field=%s action=%s changed=%s written=%s before=%d after=%d entries=%d verified=%s',
                    (string) ($record['lang'] ?? ''),
                    (int) ($record['page_id'] ?? 0),
                    (string) ($record['field'] ?? ''),
                    (string) ($record['action'] ?? ''),
                    !empty($record['changed']) ? 'yes' : 'no',
                    !empty($record['written']) ? 'yes' : 'no',
                    (int) ($record['before'] ?? 0),
                    (int) ($record['after'] ?? 0),
                    (int) ($record['entries'] ?? 0),
                    !empty($record['verified']) ? 'yes' : 'no'
                );
            }
        }

        $lines[] = sprintf(
            'Rows after: zh=%d en=%d',
            (int) ($result['after']['zh'] ?? 0),
            (int) ($result['after']['en'] ?? 0)
        );
        $final_option = get_option('hireai_faq_why_seed_v1', false);
        $lines[] = 'Final option hireai_faq_why_seed_v1: ' . (false === $final_option ? '(missing)' : (string) $final_option);
        $lines[] = sprintf(
            'Cache: litespeed=%s wp_cache_flush=%s',
            !empty($result['cache']['litespeed']) ? 'yes' : 'no',
            !empty($result['cache']['wp_cache']) ? 'yes' : 'no'
        );
        $lines[] = '';
        $lines[] = 'Next step: ' . hireai_faq_why_hireai_seed_suggestion($result);

        return implode("\n", $lines) . "\n";
    }
}

if (!function_exists('hireai_faq_why_hireai_handle_seed_request')) {
    /**
     * Admin-only remote diagnostic and force-seed endpoint.
     *
     * URLs:
     *   /wp-admin/?hireai_faq_seed=debug
     *   /wp-admin/?hireai_faq_seed=force
     *
     * @return void
     */
    function hireai_faq_why_hireai_handle_seed_request() {
        if (!isset($_GET['hireai_faq_seed'])) {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die('forbidden');
        }

        $mode = sanitize_key(wp_unslash($_GET['hireai_faq_seed']));
        if (!in_array($mode, ['debug', 'force'], true)) {
            return;
        }

        nocache_headers();
        header('Content-Type: text/plain; charset=utf-8');

        if ('debug' === $mode) {
            echo hireai_faq_why_hireai_debug_text();
            exit;
        }

        $previous_option   = get_option('hireai_faq_why_seed_v1', false);
        $previous_cooldown = get_transient('hireai_faq_why_seed_cooldown');
        delete_option('hireai_faq_why_seed_v1');
        delete_transient('hireai_faq_why_seed_cooldown');

        $result = hireai_faq_why_hireai_execute_seed('force');
        echo hireai_faq_why_hireai_force_text($result, $previous_option, $previous_cooldown);
        exit;
    }
}
add_action('admin_init', 'hireai_faq_why_hireai_handle_seed_request', 5);

if (!function_exists('hireai_faq_why_hireai_handle_notice_dismiss')) {
    /**
     * Persist the one-time admin notice dismissal.
     *
     * @return void
     */
    function hireai_faq_why_hireai_handle_notice_dismiss() {
        if (!isset($_GET['hireai_faq_why_dismiss'])) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!wp_verify_nonce($nonce, 'hireai_faq_why_dismiss_notice')) {
            return;
        }

        update_option('hireai_faq_why_notice_dismissed', time(), false);
        wp_safe_redirect(remove_query_arg(['hireai_faq_why_dismiss', '_wpnonce']));
        exit;
    }
}
add_action('admin_init', 'hireai_faq_why_hireai_handle_notice_dismiss');

if (!function_exists('hireai_faq_why_hireai_admin_notice')) {
    /**
     * Warn until why-hireai is present in both languages; then show a
     * dismissible success hint.
     *
     * @return void
     */
    function hireai_faq_why_hireai_admin_notice() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $located  = hireai_faq_why_hireai_locate_page();
        $targets  = hireai_faq_why_hireai_language_pages($located);
        $zh       = hireai_faq_why_hireai_language_status((int) $targets['zh'], 'zh');
        $en       = hireai_faq_why_hireai_language_status((int) $targets['en'], 'en');
        $fully    = !empty($zh['at_index_0']) && !empty($en['at_index_0']);
        $debug    = add_query_arg('hireai_faq_seed', 'debug', admin_url());
        $force    = add_query_arg('hireai_faq_seed', 'force', admin_url());

        if (!$fully) {
            $zh_state = !empty($zh['has_why']) ? '已有但未置顶' : '缺失';
            $en_state = !empty($en['has_why']) ? '已有但未置顶' : '缺失';
            echo '<div class="notice notice-warning"><p><strong>聘AI：</strong>FAQ 新板块「Why HireAIPeople?」尚未植入（中文：'
                . esc_html($zh_state) . '；英文：' . esc_html($en_state) . '）。</p>'
                . '<p><a class="button button-secondary" href="' . esc_url($debug) . '">诊断</a> '
                . '<a class="button button-primary" href="' . esc_url($force) . '">点此诊断并植入</a></p></div>';
            return;
        }

        if (get_option('hireai_faq_why_notice_dismissed')) {
            return;
        }

        $page_id  = (int) $located['page_id'];
        $edit_url = $page_id ? get_edit_post_link($page_id, 'url') : '';
        $edit_url = $edit_url ? $edit_url : admin_url('edit.php?post_type=page');
        $dismiss  = wp_nonce_url(
            add_query_arg('hireai_faq_why_dismiss', '1'),
            'hireai_faq_why_dismiss_notice'
        );

        echo '<div class="notice notice-success"><p><strong>聘AI：</strong>FAQ「Why HireAIPeople?」已植入中英两种语言，可在 <a href="' . esc_url($edit_url) . '">页面 → 常见问题 → FAQ 分类</a> 中微调。</p><p><a class="button button-secondary" href="' . esc_url($dismiss) . '">关闭</a></p></div>';
    }
}
add_action('admin_notices', 'hireai_faq_why_hireai_admin_notice');

/* =========================================================================
 * v3.9.0 — About Us page fields, editable bilingual defaults, and navigation
 * ========================================================================= */

function hireai_about_process_defaults($lang = 'zh') {
    $is_en = $lang === 'en';
    return [
        [
            'number' => '01',
            'phase' => $is_en ? 'PHASE INTAKE' : '阶段一 · 摄入',
            'title' => $is_en ? 'Crystalline Data Intake' : '清晰数据摄入',
            'description' => $is_en
                ? 'Distilling brand ethos, business rules, and confidential knowledge into a governed semantic foundation.'
                : '将品牌精神、业务规则与机密知识沉淀为受治理的语义基础。',
        ],
        [
            'number' => '02',
            'phase' => $is_en ? 'PHASE SYNTHESIS' : '阶段二 · 共创',
            'title' => $is_en ? 'Neural Synthesis & Co-Creation' : '神经网络与共创',
            'description' => $is_en
                ? 'Cultivating digital temperament and skills that iterate alongside your operating team.'
                : '培育数字员工性格与技能，并与经营团队持续迭代。',
        ],
        [
            'number' => '03',
            'phase' => $is_en ? 'PHASE DEPLOYMENT' : '阶段三 · 部署',
            'title' => $is_en ? 'High-Fidelity Execution' : '高保真执行',
            'description' => $is_en
                ? 'Embedding AI employees into mission-critical workflows with measurable precision.'
                : '将 AI 数字员工嵌入关键流程，并保持可衡量的执行精度。',
        ],
    ];
}

function hireai_about_process_items($page_id, $lang = 'zh') {
    $lang = $lang === 'en' ? 'en' : 'zh';
    $defaults = hireai_about_process_defaults($lang);
    if (!function_exists('hireai_field_lang')) {
        return $defaults;
    }

    $items = [];
    foreach ($defaults as $stage_index => $default_item) {
        $item = [];
        foreach ($default_item as $field_name => $default_value) {
            $value = hireai_field_lang(
                'about_process_' . ($stage_index + 1) . '_' . $field_name,
                $lang,
                $default_value,
                $page_id
            );
            $item[$field_name] = trim((string) $value);
        }
        if (implode('', $item) !== '') {
            $items[] = $item;
        }
    }

    return $items ?: $defaults;
}

add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group') || !function_exists('hireai_make_bilingual_group')) {
        return;
    }

    $about_group = hireai_make_bilingual_group('group_page_about', '关于我们页', [
        ['name' => 'about_hero_kicker', 'label' => 'Hero · 眉题', 'type' => 'text', 'zh' => '智慧工坊', 'en' => 'THE ATELIER'],
        ['name' => 'about_hero_heading', 'label' => 'Hero · 主标题', 'type' => 'textarea', 'zh' => '关于我们', 'en' => 'About Us', 'extra' => ['rows' => 1]],
        ['name' => 'about_hero_accent', 'label' => 'Hero · 副标题', 'type' => 'textarea', 'zh' => '当代科技，邂逅高级定制。', 'en' => 'Where High Technology Meets Haute Couture.', 'extra' => ['rows' => 1]],
        ['name' => 'about_story_number', 'label' => '故事 · 编号', 'type' => 'text', 'zh' => '01', 'en' => '01'],
        ['name' => 'about_story_kicker', 'label' => '故事 · 眉题', 'type' => 'text', 'zh' => '以雄心持续向前 · 关于我们', 'en' => 'FORGING FORWARD WITH AMBITION · ABOUT US'],
        ['name' => 'about_story_image', 'label' => '故事 · 图片', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'about_story_image_alt', 'label' => '故事 · 图片替代文字', 'type' => 'text', 'zh' => '聘AI人机共创团队', 'en' => 'The HireAIPeople human and AI co-creation team'],
        ['name' => 'about_story_card_kicker', 'label' => '浮动卡片 · 眉题', 'type' => 'text', 'zh' => '我们的价值观', 'en' => 'HARMONIC PARADIGM'],
        ['name' => 'about_story_card_quote', 'label' => '浮动卡片 · 引言', 'type' => 'textarea', 'zh' => '技术的终极目的不是替代人类，而是放大人的雄心与想象力。', 'en' => 'Technology’s ultimate purpose is never to replace humanity, but to amplify human ambition.', 'extra' => ['rows' => 3]],
        ['name' => 'about_story_title', 'label' => '故事 · 标题', 'type' => 'textarea', 'zh' => '以更大的雄心向前', 'en' => 'Forging Forward with Greater Ambition', 'extra' => ['rows' => 1]],
        ['name' => 'about_story_paragraph_1', 'label' => '故事 · 段落 1', 'type' => 'textarea', 'zh' => '我们是由持续热情与严谨 AI 研究驱动的建设者。我们相信，前沿判断、市场洞察与人的想象力决定方向，基础模型则负责加速实现。', 'en' => 'We are builders driven by rigorous AI research and persistent passion. We believe frontline judgment, market discernment, and human imagination chart the direction that foundation models accelerate.', 'extra' => ['rows' => 4]],
        ['name' => 'about_story_paragraph_2', 'label' => '故事 · 段落 2', 'type' => 'textarea', 'zh' => '你对业务的触感、来自一线的反馈，以及对明天的想象，从来不是细节，而是每次合作的最高指南。', 'en' => 'Your tactile understanding of the business, customer feedback, and tomorrow’s vision are not details—they are the sovereign compass of every engagement.', 'extra' => ['rows' => 4]],
        ['name' => 'about_story_pull_quote', 'label' => '故事 · 强调引言', 'type' => 'textarea', 'zh' => '「你的雄心与判断，始终最重要。」', 'en' => '“Your ambition and judgment are paramount.”', 'extra' => ['rows' => 2]],
        ['name' => 'about_story_paragraph_3', 'label' => '故事 · 段落 3', 'type' => 'textarea', 'zh' => '我们提供稳定可靠的工程与技术底座，团队则贡献判断、同理心与精细打磨。每次交付，都应带来希望、探索的喜悦，以及对自身力量的确信。', 'en' => 'Our engineering scaffold stays unyielding while our team contributes judgment, empathy, and artisanal refinement. Every deployment should inspire hope, exploration, and conviction in your own power.', 'extra' => ['rows' => 4]],
        ['name' => 'about_method_number', 'label' => '方法论 · 编号', 'type' => 'text', 'zh' => '02', 'en' => '02'],
        ['name' => 'about_method_kicker', 'label' => '方法论 · 眉题', 'type' => 'text', 'zh' => '智能架构', 'en' => 'NEURAL ARCHITECTURE'],
        ['name' => 'about_method_title', 'label' => '方法论 · 标题', 'type' => 'textarea', 'zh' => '面向自主智能的三段式协议', 'en' => 'A Tripartite Protocol for Sovereign Intelligence', 'extra' => ['rows' => 1]],
        ['name' => 'about_method_intro', 'label' => '方法论 · 简介', 'type' => 'textarea', 'zh' => '以纪律严明的连续流程，将企业智慧转化为持续、高精度的经营表现。', 'en' => 'A disciplined continuum that translates corporate wisdom into perpetual, high-precision performance.', 'extra' => ['rows' => 2]],
        ['name' => 'about_method_image', 'label' => '方法论 · 图片', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'about_method_image_alt', 'label' => '方法论 · 图片替代文字', 'type' => 'text', 'zh' => '聘AI三阶段智能工作流架构', 'en' => 'HireAIPeople three-phase AI workflow architecture'],
        ['name' => 'about_process_1_number', 'label' => '流程 01 · 编号', 'type' => 'text', 'zh' => '01', 'en' => '01'],
        ['name' => 'about_process_1_phase', 'label' => '流程 01 · 阶段标签', 'type' => 'text', 'zh' => '阶段一 · 摄入', 'en' => 'PHASE INTAKE'],
        ['name' => 'about_process_1_title', 'label' => '流程 01 · 标题', 'type' => 'text', 'zh' => '清晰数据摄入', 'en' => 'Crystalline Data Intake'],
        ['name' => 'about_process_1_description', 'label' => '流程 01 · 描述', 'type' => 'textarea', 'zh' => '将品牌精神、业务规则与机密知识沉淀为受治理的语义基础。', 'en' => 'Distilling brand ethos, business rules, and confidential knowledge into a governed semantic foundation.', 'extra' => ['rows' => 3]],
        ['name' => 'about_process_2_number', 'label' => '流程 02 · 编号', 'type' => 'text', 'zh' => '02', 'en' => '02'],
        ['name' => 'about_process_2_phase', 'label' => '流程 02 · 阶段标签', 'type' => 'text', 'zh' => '阶段二 · 共创', 'en' => 'PHASE SYNTHESIS'],
        ['name' => 'about_process_2_title', 'label' => '流程 02 · 标题', 'type' => 'text', 'zh' => '神经网络与共创', 'en' => 'Neural Synthesis & Co-Creation'],
        ['name' => 'about_process_2_description', 'label' => '流程 02 · 描述', 'type' => 'textarea', 'zh' => '培育数字员工性格与技能，并与经营团队持续迭代。', 'en' => 'Cultivating digital temperament and skills that iterate alongside your operating team.', 'extra' => ['rows' => 3]],
        ['name' => 'about_process_3_number', 'label' => '流程 03 · 编号', 'type' => 'text', 'zh' => '03', 'en' => '03'],
        ['name' => 'about_process_3_phase', 'label' => '流程 03 · 阶段标签', 'type' => 'text', 'zh' => '阶段三 · 部署', 'en' => 'PHASE DEPLOYMENT'],
        ['name' => 'about_process_3_title', 'label' => '流程 03 · 标题', 'type' => 'text', 'zh' => '高保真执行', 'en' => 'High-Fidelity Execution'],
        ['name' => 'about_process_3_description', 'label' => '流程 03 · 描述', 'type' => 'textarea', 'zh' => '将 AI 数字员工嵌入关键流程，并保持可衡量的执行精度。', 'en' => 'Embedding AI employees into mission-critical workflows with measurable precision.', 'extra' => ['rows' => 3]],
        ['name' => 'about_team_number', 'label' => 'AI团队 · 编号', 'type' => 'text', 'zh' => '03', 'en' => '03'],
        ['name' => 'about_team_title', 'label' => 'AI团队 · 标题', 'type' => 'textarea', 'zh' => '关于AI数字员工团队', 'en' => 'The AI Digital Employee Team', 'extra' => ['rows' => 1]],
        ['name' => 'about_team_intro', 'label' => 'AI团队 · 简介', 'type' => 'textarea', 'zh' => '策略、工程、设计与运营专家，与 AI 数字员工协同工作，持续打磨每一次交付。', 'en' => 'Strategy, engineering, design, and operations specialists work with AI digital employees to refine every engagement.', 'extra' => ['rows' => 2]],
        ['name' => 'about_team_image', 'label' => 'AI团队 · 图片', 'type' => 'image', 'zh' => '', 'en' => '', 'extra' => ['return_format' => 'url', 'preview_size' => 'medium']],
        ['name' => 'about_team_image_alt', 'label' => 'AI团队 · 图片替代文字', 'type' => 'text', 'zh' => '聘AI AI 数字员工团队', 'en' => 'The HireAIPeople AI digital employee team'],
        ['name' => 'about_team_cta_label', 'label' => 'AI团队 · 按钮文字', 'type' => 'text', 'zh' => '了解AI员工', 'en' => 'Explore AI Employees'],
        ['name' => 'about_team_cta_url', 'label' => 'AI团队 · 按钮链接', 'type' => 'text', 'zh' => '/ai-employees/', 'en' => '/ai-employees/'],
        ['name' => 'about_cta_kicker', 'label' => 'CTA · 眉题', 'type' => 'text', 'zh' => '以人的专业，释放 AI 的价值', 'en' => 'Human Expertise. Unlocking the Value of AI.'],
        ['name' => 'about_cta_title', 'label' => 'CTA · 标题', 'type' => 'textarea', 'zh' => '让专业与智能，共创更多可能', 'en' => 'Where Expertise and Intelligence Create More Possibilities.', 'extra' => ['rows' => 1]],
        ['name' => 'about_cta_subtitle', 'label' => 'CTA · 副标题', 'type' => 'textarea', 'zh' => '连接人的经验与 AI 的能力，让每一个好想法都能走向实践', 'en' => 'We bring human experience and AI capabilities together to turn great ideas into reality.', 'extra' => ['rows' => 3]],
        ['name' => 'about_cta_primary_label', 'label' => 'CTA · 主按钮', 'type' => 'text', 'zh' => '认识 AI 数字员工', 'en' => 'Meet Our AI Employees'],
        ['name' => 'about_cta_primary_url', 'label' => 'CTA · 主按钮链接', 'type' => 'text', 'zh' => '/zh/ai-employees/', 'en' => '/en/ai-employees-2/'],
        ['name' => 'about_cta_secondary_label', 'label' => 'CTA · 副按钮', 'type' => 'text', 'zh' => '开启合作', 'en' => "Let's Work Together"],
        ['name' => 'about_cta_secondary_url', 'label' => 'CTA · 副按钮链接', 'type' => 'text', 'zh' => '/zh/contact/', 'en' => '/en/contact-2/'],
        ['name' => 'about_cta_assurance_1', 'label' => 'CTA · 保障 1', 'type' => 'text', 'zh' => '严格 NDA 保护', 'en' => 'Strict NDA Protected'],
        ['name' => 'about_cta_assurance_2', 'label' => 'CTA · 保障 2', 'type' => 'text', 'zh' => '自主可控架构', 'en' => 'Sovereign Architecture'],
    ], [
        [['param' => 'page_template', 'operator' => '==', 'value' => 'page-about.php']],
    ]);
    array_unshift($about_group['fields'], [
        'key' => 'field_page_about_note',
        'label' => '使用说明',
        'name' => '',
        'type' => 'message',
        'message' => '本页字段分中文/English 双 Tab；Polylang 下中英文是两个物理页面；前台语言由 URL 和 cookie 决定，改中文请编辑中文页+中文 Tab。',
        'esc_html' => true,
    ]);
    acf_add_local_field_group($about_group);

    acf_add_local_field_group([
        'key' => 'group_site_nav_about',
        'title' => '导航 · 关于我们',
        'fields' => [
            ['key' => 'field_nav_item_about_label_zh', 'label' => '中文', 'name' => 'nav_item_about_label_zh', 'type' => 'text', 'default_value' => '关于我们'],
            ['key' => 'field_nav_item_about_label_en', 'label' => 'English', 'name' => 'nav_item_about_label_en', 'type' => 'text', 'default_value' => 'About Us'],
        ],
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'hireai-settings']]],
        'menu_order' => 11,
    ]);
});

function hireai_about_insert_page($title, $lang = '') {
    $inserted = wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => $title,
        'post_name' => 'about',
        'post_content' => '',
    ], true);

    if (is_wp_error($inserted) || !$inserted) {
        return 0;
    }

    update_post_meta((int) $inserted, '_wp_page_template', 'page-about.php');
    if ($lang !== '' && function_exists('pll_set_post_language')) {
        pll_set_post_language((int) $inserted, $lang);
    }

    return (int) $inserted;
}

function hireai_about_ensure_pages() {
    $existing = get_page_by_path('about', OBJECT, 'page');
    $page_id = $existing instanceof WP_Post ? (int) $existing->ID : 0;

    if (!$page_id) {
        $page_id = hireai_about_insert_page('关于我们', function_exists('pll_default_language') ? pll_default_language('slug') : '');
    }
    if (!$page_id) {
        return 0;
    }

    update_post_meta($page_id, '_wp_page_template', 'page-about.php');
    if (function_exists('pll_set_post_language') && function_exists('pll_get_post_language')) {
        $language = pll_get_post_language($page_id);
        if (!$language) {
            $language = function_exists('pll_default_language') ? pll_default_language('slug') : 'zh';
            pll_set_post_language($page_id, $language);
        }
    }

    if (function_exists('pll_get_post') && function_exists('pll_save_post_translations')) {
        $translations = [];
        $source_language = function_exists('pll_get_post_language') ? pll_get_post_language($page_id) : 'zh';
        if (in_array($source_language, ['zh', 'en'], true)) {
            $translations[$source_language] = $page_id;
            $target_language = $source_language === 'zh' ? 'en' : 'zh';
            $translated_id = (int) pll_get_post($page_id, $target_language);

            if (!$translated_id) {
                $translated_id = hireai_about_insert_page($target_language === 'en' ? 'About Us' : '关于我们', $target_language);
            } elseif (get_post_field('post_type', $translated_id) === 'page') {
                update_post_meta($translated_id, '_wp_page_template', 'page-about.php');
            }

            if ($translated_id) {
                $translations[$target_language] = $translated_id;
                pll_save_post_translations($translations);
            }
        }
    }

    return $page_id;
}

function hireai_about_nav_items() {
    return [
        ['slug' => 'home', 'acf' => 'nav_item_home_label', 'zh' => '首页', 'en' => 'Home'],
        ['slug' => 'about', 'acf' => 'nav_item_about_label', 'zh' => '关于我们', 'en' => 'About Us'],
        ['slug' => 'ai-employees', 'acf' => 'nav_item_ai-employees_label', 'zh' => 'AI数字员工', 'en' => 'AI Employees'],
        ['slug' => 'ai-solutions', 'acf' => 'nav_item_ai-solutions_label', 'zh' => '方案&价格', 'en' => 'Solutions & Pricing'],
        ['slug' => 'cases-insights', 'acf' => 'nav_item_cases-insights_label', 'zh' => '案例&洞察', 'en' => 'Cases & Insights'],
        ['slug' => 'faq', 'acf' => 'nav_item_faq_label', 'zh' => '常见问题', 'en' => 'FAQ'],
        ['slug' => 'contact', 'acf' => 'nav_item_contact_label', 'zh' => '联系', 'en' => 'Contact'],
    ];
}

function hireai_about_nav_page_slug($item) {
    if (!is_object($item) || (int) ($item->object_id ?? 0) <= 0) {
        return '';
    }
    $object = get_post((int) $item->object_id);
    return $object instanceof WP_Post && $object->post_type === 'page' ? $object->post_name : '';
}

function hireai_about_fallback_nav() {
    $is_en = function_exists('hireai_lang_suffix') && hireai_lang_suffix() === '_en';
    $current_url = untrailingslashit(esc_url(home_url(add_query_arg([], $GLOBALS['wp']->request ?? ''))));

    echo '<ul class="hai-header__nav-list">';
    foreach (hireai_about_nav_items() as $item) {
        $fallback = $is_en ? $item['en'] : $item['zh'];
        $label = function_exists('hireai_field_lang')
            ? hireai_field_lang($item['acf'], $is_en ? 'en' : 'zh', $fallback, 'option')
            : $fallback;

        if ($item['slug'] === 'home') {
            $url = hireai_localized_url(home_url('/'));
            $is_current = is_front_page();
        } else {
            $page = get_page_by_path($item['slug']);
            if (!$page) {
                continue;
            }
            $url = hireai_localized_url(get_permalink($page));
            $is_current = untrailingslashit($url) === $current_url;
        }

        $class = $is_current ? 'menu-item current-menu-item' : 'menu-item';
        echo '<li class="' . esc_attr($class) . '"><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
    }
    echo '</ul>';
}

add_filter('wp_nav_menu_args', function ($args) {
    if (($args['theme_location'] ?? '') === 'primary' && ($args['fallback_cb'] ?? '') === 'hireai_fallback_nav') {
        $args['fallback_cb'] = 'hireai_about_fallback_nav';
    }
    if (($args['theme_location'] ?? '') === 'footer' && class_exists('HireAI_Localized_Nav_Walker')) {
        $args['walker'] = new HireAI_Localized_Nav_Walker();
    }
    return $args;
}, 20);

add_filter('nav_menu_item_title', function ($title, $item, $args = null, $depth = 0) {
    $location = is_object($args) && isset($args->theme_location) ? (string) $args->theme_location : '';
    if (!in_array($location, ['primary', 'footer'], true)) {
        return $title;
    }

    $slug = hireai_about_nav_page_slug($item);
    foreach (hireai_about_nav_items() as $nav_item) {
        if ($nav_item['slug'] === $slug) {
            $lang = function_exists('hireai_lang_suffix') && hireai_lang_suffix() === '_en' ? 'en' : 'zh';
            $fallback = $lang === 'en' ? $nav_item['en'] : $nav_item['zh'];
            $label = function_exists('hireai_field_lang')
                ? hireai_field_lang($nav_item['acf'], $lang, $lang === 'en' ? $nav_item['en'] : $nav_item['zh'], 'option')
                : ($lang === 'en' ? $nav_item['en'] : $nav_item['zh']);
            $legacy_labels = [
                'ai-solutions' => ['AI 解决方案商城', 'AI Solutions', 'AI解决方案'],
                'cases-insights' => ['案例与洞察'],
            ];
            if (isset($legacy_labels[$slug]) && in_array($label, $legacy_labels[$slug], true)) {
                return $fallback;
            }
            return $label;
        }
    }

    return $title;
}, 20, 4);

add_filter('wp_nav_menu_objects', function ($items, $args = null) {
    $location = is_object($args) && isset($args->theme_location) ? (string) $args->theme_location : '';
    if (!in_array($location, ['primary', 'footer'], true) || !is_array($items)) {
        return $items;
    }

    $order = array_column(hireai_about_nav_items(), 'slug');
    $known = [];
    $unknown = [];
    foreach ($items as $key => $item) {
        $slug = hireai_about_nav_page_slug($item);
        if (in_array($slug, $order, true)) {
            $known[$slug] = $item;
        } else {
            $unknown[$key] = $item;
        }
    }

    $ordered = [];
    foreach ($order as $slug) {
        if (isset($known[$slug])) {
            $ordered[] = $known[$slug];
        }
    }

    return array_merge($ordered, array_values($unknown));
}, 20, 2);

function hireai_about_update_navigation() {
    $about_id = hireai_about_ensure_pages();
    if (!$about_id) {
        return;
    }

    $menu = wp_get_nav_menu_object('主导航');
    if (!$menu) {
        $menu = get_term_by('name', '主导航', 'nav_menu');
    }
    if (!$menu) {
        return;
    }

    $menu_id = (int) $menu->term_id;
    $menu_items = wp_get_nav_menu_items($menu_id);
    if (!is_array($menu_items)) {
        $menu_items = [];
    }

    $item_by_slug = [];
    foreach ($menu_items as $item) {
        if ($item instanceof WP_Post && $item->type === 'post_type') {
            $object = get_post((int) $item->object_id);
            if ($object instanceof WP_Post && $object->post_type === 'page' && $object->post_name !== '') {
                $item_by_slug[$object->post_name] = $item;
            }
        }
    }

    if (!isset($item_by_slug['about'])) {
        wp_update_nav_menu_item($menu_id, 0, [
            'menu-item-title' => '关于我们',
            'menu-item-object' => 'page',
            'menu-item-object-id' => $about_id,
            'menu-item-type' => 'post_type',
            'menu-item-status' => 'publish',
        ]);
        $menu_items = wp_get_nav_menu_items($menu_id);
        $item_by_slug = [];
        foreach ((array) $menu_items as $item) {
            if ($item instanceof WP_Post && $item->type === 'post_type') {
                $object = get_post((int) $item->object_id);
                if ($object instanceof WP_Post && $object->post_type === 'page' && $object->post_name !== '') {
                    $item_by_slug[$object->post_name] = $item;
                }
            }
        }
    }

    $order = 1;
    foreach (hireai_about_nav_items() as $nav_item) {
        if (empty($item_by_slug[$nav_item['slug']])) {
            continue;
        }
        $menu_item_id = (int) $item_by_slug[$nav_item['slug']]->ID;
        if ($menu_item_id <= 0) {
            continue;
        }
        wp_update_post([
            'ID' => $menu_item_id,
            'menu_order' => $order++,
            'menu_item_parent' => 0,
        ]);
    }

    $locations = get_theme_mod('nav_menu_locations', []);
    if (!is_array($locations)) {
        $locations = [];
    }
    $locations['primary'] = $menu_id;
    set_theme_mod('nav_menu_locations', $locations);
}

function hireai_about_update_navigation_once() {
    if (get_option('hireai_about_nav_initialized_390')) {
        return;
    }
    hireai_about_update_navigation();
    update_option('hireai_about_nav_initialized_390', 1);
}

add_action('after_switch_theme', 'hireai_about_update_navigation', 20);
add_action('admin_init', 'hireai_about_update_navigation_once', 20);
add_action('init', 'hireai_about_update_navigation_once', 99);

/* -------------------------------------------------------------------------
 * v3.11.15 只读诊断：ACF 字段组 / About 双语页 meta / 附件 mime 盘点
 *   仅 manage_options 可见；不写任何数据。用于确认：
 *   1) 是否有数据库字段组与本地字段组同名冲突
 *   2) 英文 About 页的 canonical 是否错误指向中文页
 *   3) 页面实际存在哪些 about_* / _zh / _en meta
 *   4) webp 附件的 post_mime_type / post_parent 是否导致 ACF 媒体弹窗筛掉
 * ---------------------------------------------------------------------- */
function hireai_acf_diag_location_has_template($location, $template) {
    if (!is_array($location)) {
        return false;
    }
    foreach ($location as $or_group) {
        if (!is_array($or_group)) {
            continue;
        }
        foreach ($or_group as $rule) {
            if (
                is_array($rule)
                && isset($rule['param'], $rule['value'])
                && $rule['param'] === 'page_template'
                && (string) $rule['value'] === (string) $template
            ) {
                return true;
            }
        }
    }
    return false;
}

function hireai_acf_diag_collect_fields($fields, &$rows) {
    foreach ((array) $fields as $field) {
        if (!is_array($field)) {
            continue;
        }
        $rows[] = $field;
        if (!empty($field['sub_fields'])) {
            hireai_acf_diag_collect_fields($field['sub_fields'], $rows);
        }
    }
}

function hireai_acf_diag_group_fields($group) {
    $fields = function_exists('acf_get_fields') ? acf_get_fields($group) : [];
    if (!is_array($fields)) {
        $fields = (isset($group['fields']) && is_array($group['fields'])) ? $group['fields'] : [];
    }
    return $fields;
}

function hireai_acf_diag_preview($value, $limit = 90) {
    if (is_array($value) || is_object($value)) {
        $value = wp_json_encode($value);
    }
    $value = trim((string) $value);
    if ($value === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $limit) . (mb_strlen($value) > $limit ? '…' : '');
    }
    return substr($value, 0, $limit) . (strlen($value) > $limit ? '…' : '');
}

function hireai_acf_diag_field_base($name) {
    return preg_replace('/_(zh|en)$/', '', (string) $name);
}

function hireai_acf_diag_pages_for_template($template) {
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT p.ID FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
         WHERE p.post_type = 'page'
           AND p.post_status NOT IN ('trash', 'auto-draft')
           AND pm.meta_key = '_wp_page_template'
           AND pm.meta_value = %s
         ORDER BY p.ID ASC",
        $template
    ));
    return array_values(array_unique(array_map('intval', (array) $ids)));
}

/* ACF 本地字段组没有数据库 ID；数据库字段组一定有 ID（部分版本另带 local=db）。 */
function hireai_acf_diag_group_is_db($group) {
    if (!is_array($group)) {
        return false;
    }
    if (isset($group['local']) && $group['local'] === 'db') {
        return true;
    }
    return !empty($group['ID']);
}

function hireai_acf_diag_attachment_inventory($page_id = 0) {
    global $wpdb;
    $page_id = absint($page_id);
    $ids = $wpdb->get_col(
        "SELECT ID FROM {$wpdb->posts}
         WHERE post_type = 'attachment'
           AND post_status NOT IN ('trash', 'auto-draft')
         ORDER BY ID ASC"
    );

    $by_mime = [];
    $webp = [];
    $image_total = 0;
    $image_for_page = 0;
    $webp_for_page = 0;
    foreach ((array) $ids as $id) {
        $id = (int) $id;
        $mime = (string) get_post_mime_type($id);
        $mime = $mime !== '' ? $mime : '(empty)';
        $parent = (int) get_post_field('post_parent', $id);
        $file = (string) get_attached_file($id);
        $ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
        $lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language($id) : '';

        if (strpos($mime, 'image/') === 0) {
            $image_total++;
            if ($page_id && $parent === $page_id) {
                $image_for_page++;
            }
        }
        if ($mime === 'image/webp' && $page_id && $parent === $page_id) {
            $webp_for_page++;
        }

        if (!isset($by_mime[$mime])) {
            $by_mime[$mime] = ['count' => 0, 'parents' => [], 'langs' => []];
        }
        $by_mime[$mime]['count']++;
        $lang_label = $lang !== '' ? $lang : '未分配';
        $by_mime[$mime]['langs'][$lang_label] = ($by_mime[$mime]['langs'][$lang_label] ?? 0) + 1;
        if ($parent) {
            $by_mime[$mime]['parents'][$parent] = get_the_title($parent) ?: '(无标题)';
        }

        if ($mime === 'image/webp' || $ext === 'webp') {
            $webp[] = [
                'id' => $id,
                'mime' => $mime,
                'lang' => $lang,
                'parent' => $parent,
                'parent_title' => $parent ? (get_the_title($parent) ?: '(无标题)') : '',
                'file' => $file,
                'exists' => $file !== '' && file_exists($file),
            ];
        }
    }

    return [
        'total' => count((array) $ids),
        'by_mime' => $by_mime,
        'webp' => $webp,
        'image_total' => $image_total,
        'image_for_page' => $image_for_page,
        'webp_for_page' => $webp_for_page,
    ];
}

function hireai_acf_diagnostics_page() {
    if (!current_user_can('manage_options')) {
        return;
    }

    $template = 'page-about.php';
    $pages = hireai_acf_diag_pages_for_template($template);
    $selected = isset($_GET['hireai_diag_page']) ? absint(wp_unslash($_GET['hireai_diag_page'])) : 0;
    if (!$selected && !empty($pages)) {
        $selected = (int) $pages[0];
    }

    $all_groups = function_exists('acf_get_field_groups') ? acf_get_field_groups() : [];
    $about_groups = [];
    $field_groups_by_name = [];
    foreach ((array) $all_groups as $group) {
        if (!is_array($group) || !hireai_acf_diag_location_has_template(isset($group['location']) ? $group['location'] : [], $template)) {
            continue;
        }
        $about_groups[] = $group;
        $fields = hireai_acf_diag_group_fields($group);
        $flat = [];
        hireai_acf_diag_collect_fields($fields, $flat);
        foreach ($flat as $field) {
            if (empty($field['name'])) {
                continue;
            }
            $base = hireai_acf_diag_field_base($field['name']);
            $field_groups_by_name[$base][] = (string) $group['key'];
        }
    }

    $mounted = [];
    if ($selected && function_exists('acf_get_field_groups')) {
        foreach ((array) acf_get_field_groups(['post_id' => $selected]) as $group) {
            if (!empty($group['key'])) {
                $mounted[] = (string) $group['key'];
            }
        }
    }

    $inventory = hireai_acf_diag_attachment_inventory($selected);
    $allowed_mimes = function_exists('get_allowed_mime_types') ? get_allowed_mime_types() : [];
    $webp_probe = function_exists('wp_check_filetype') ? wp_check_filetype('probe.webp') : [];
    ?>
    <div class="wrap">
        <h1>聘AI · ACF 诊断</h1>
        <p>只读诊断，不会修改字段、页面或附件。用于核对 About 双语页字段来源、canonical 解析和媒体库 MIME/父页面。</p>

        <form method="get" style="margin:16px 0;padding:12px;background:#fff;border:1px solid #dcdcde;max-width:760px;">
            <input type="hidden" name="page" value="hireai-acf-diagnostics">
            <label for="hireai_diag_page"><strong>页面 ID：</strong></label>
            <input type="number" id="hireai_diag_page" name="hireai_diag_page" value="<?php echo esc_attr($selected); ?>" min="1" style="width:120px;">
            <button type="submit" class="button button-primary">查看该页</button>
            <span style="margin-left:12px;color:#646970;">About 模板页：<?php echo esc_html(implode(', ', $pages) ?: '未找到'); ?></span>
        </form>

        <h2>1. 命中 page-about.php 的字段组</h2>
        <?php if (empty($about_groups)) : ?>
            <div class="notice notice-error inline"><p>没有字段组命中 <code>page-about.php</code>。请确认 ACF 已启用、字段组注册代码已执行。</p></div>
        <?php else : ?>
            <table class="widefat striped" style="max-width:1200px;">
                <thead><tr><th>Group Key</th><th>标题</th><th>来源</th><th>字段数</th><th>图片字段 MIME / return_format</th><th>实际挂载到当前页</th></tr></thead>
                <tbody>
                <?php foreach ($about_groups as $group) :
                    $fields = hireai_acf_diag_group_fields($group);
                    $flat = [];
                    hireai_acf_diag_collect_fields($fields, $flat);
                    $is_local = !hireai_acf_diag_group_is_db($group);
                    $image_rows = [];
                    foreach ($flat as $field) {
                        if (isset($field['type']) && $field['type'] === 'image') {
                            $image_rows[] = ($field['name'] ?? '(no name)')
                                . ' | mime_types=' . (isset($field['mime_types']) && $field['mime_types'] !== '' ? $field['mime_types'] : '（未限制）')
                                . ' | library=' . (isset($field['library']) && $field['library'] !== '' ? $field['library'] : '（未设置，默认全部媒体）')
                                . ' | return_format=' . (isset($field['return_format']) && $field['return_format'] !== '' ? $field['return_format'] : '（未设置）');
                        }
                    }
                    $field_names = [];
                    foreach ($flat as $field) {
                        if (!empty($field['name'])) {
                            $field_names[] = $field['name'];
                        }
                    }
                ?>
                    <tr>
                        <td><code><?php echo esc_html($group['key'] ?? ''); ?></code></td>
                        <td><?php echo esc_html($group['title'] ?? ''); ?></td>
                        <td><?php echo $is_local ? '本地代码/JSON' : '<strong style="color:#b32d2e;">数据库</strong>'; ?></td>
                        <td><?php echo (int) count($flat); ?></td>
                        <td><?php echo $image_rows ? '<code>' . implode('</code><br><code>', array_map('esc_html', $image_rows)) . '</code>' : '—'; ?></td>
                        <td><?php echo in_array((string) ($group['key'] ?? ''), $mounted, true) ? '是' : '否'; ?></td>
                    </tr>
                    <tr><td colspan="6"><details><summary>字段清单</summary><code><?php echo esc_html(implode(', ', $field_names)); ?></code></details></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2>2. About 页面解析与 meta</h2>
        <?php if (empty($pages)) : ?>
            <div class="notice notice-error inline"><p>没有页面使用 <code>page-about.php</code> 模板。</p></div>
        <?php else : ?>
            <table class="widefat striped" style="max-width:1200px;">
                <thead><tr><th>ID</th><th>标题</th><th>语言</th><th>模板</th><th>canonical 解析结果</th><th>前台读取</th><th>结论</th></tr></thead>
                <tbody>
                <?php foreach ($pages as $page_id) :
                    $page = get_post($page_id);
                    if (!$page) continue;
                    $page_lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language($page_id) : '';
                    $page_template = (string) get_post_meta($page_id, '_wp_page_template', true);
                    $canonical = function_exists('hireai_custom_template_canonical_id') ? (int) hireai_custom_template_canonical_id($template, $page_id) : 0;
                    $diag_url = add_query_arg([
                        'page' => 'hireai-acf-diagnostics',
                        'hireai_diag_page' => (int) $page_id,
                    ], admin_url('tools.php'));
                    $warnings = [];
                    if ($page_template !== $template) $warnings[] = '模板不是 page-about.php';
                    if ($canonical && $canonical !== $page_id) $warnings[] = 'canonical 指向 #' . $canonical . '，本页编辑不会生效';
                    if (!$canonical) $warnings[] = 'canonical 解析为 0';
                ?>
                    <tr<?php echo $page_id === $selected ? ' style="background:#fff8e5;"' : ''; ?>>
                        <td><?php echo (int) $page_id; ?></td>
                        <td><a href="<?php echo esc_url(get_edit_post_link($page_id)); ?>"><?php echo esc_html(get_the_title($page_id)); ?></a> · <a href="<?php echo esc_url($diag_url); ?>">诊断此页</a></td>
                        <td><?php echo esc_html($page_lang ?: '—'); ?></td>
                        <td><code><?php echo esc_html($page_template ?: '—'); ?></code></td>
                        <td><?php echo (int) $canonical; ?></td>
                        <td><?php echo $canonical ? '#' . (int) $canonical : '—'; ?></td>
                        <td><?php echo $warnings ? '<strong style="color:#b32d2e;">' . esc_html(implode('；', $warnings)) . '</strong>' : '正常'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($selected && get_post($selected)) :
            $selected_lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language($selected) : '';
            $selected_template = (string) get_post_meta($selected, '_wp_page_template', true);
            $selected_canonical = function_exists('hireai_custom_template_canonical_id') ? (int) hireai_custom_template_canonical_id($template, $selected) : 0;
            $about_by_slug = get_page_by_path('about');
            $about_by_slug_id = $about_by_slug instanceof WP_Post ? (int) $about_by_slug->ID : 0;
            $about_by_slug_lang = ($about_by_slug_id && function_exists('pll_get_post_language')) ? (string) pll_get_post_language($about_by_slug_id) : '';
            $slug_translation = ($about_by_slug_id && $selected_lang !== '' && function_exists('pll_get_post'))
                ? (int) pll_get_post($about_by_slug_id, $selected_lang)
                : 0;
            $expected_suffix = $selected_lang === 'en' ? '_en' : '_zh';
            $bases = array_keys($field_groups_by_name);
            sort($bases);
        ?>
            <h3>当前查看：#<?php echo (int) $selected; ?> <?php echo esc_html(get_the_title($selected)); ?></h3>
            <div style="max-width:1200px;padding:12px 16px;background:#fff;border-left:4px solid <?php echo $selected_canonical === $selected ? '#00a32a' : '#d63638'; ?>;margin:12px 0;">
                <p style="margin:0 0 6px;"><strong>语言：</strong><?php echo esc_html($selected_lang ?: '未分配'); ?>　<strong>模板：</strong><code><?php echo esc_html($selected_template ?: '—'); ?></code>　<strong>canonical：</strong>#<?php echo (int) $selected_canonical; ?>　<strong>get_page_by_path('about')：</strong><?php echo $about_by_slug_id ? '#' . (int) $about_by_slug_id . '（' . esc_html($about_by_slug_lang ?: '无语言') . '）' : '未找到'; ?>　<strong>Polylang 映射：</strong><?php echo $slug_translation ? '#' . (int) $slug_translation : '未建立'; ?></p>
                <p style="margin:0;">
                    <?php if ($selected_template !== $template) : ?>
                        <strong style="color:#b32d2e;">结论：该页模板不是 page-about.php，ACF 字段组不会按模板挂载。</strong>
                    <?php elseif ($selected_canonical !== $selected) : ?>
                        <strong style="color:#b32d2e;">结论：前台会从 #<?php echo (int) $selected_canonical; ?> 读取，本页字段保存后不会出现在前台。</strong>
                    <?php else : ?>
                        <strong style="color:#00a32a;">结论：前台会从本页 #<?php echo (int) $selected; ?> 读取。</strong>
                    <?php endif; ?>
                    <?php if ($selected_lang !== '') : ?>
                        本页前台优先读取 <code><?php echo esc_html($expected_suffix); ?></code> 后缀字段。
                    <?php endif; ?>
                </p>
            </div>

            <?php
            $missing_expected = [];
            $duplicate_fields = [];
            foreach ($bases as $base) {
                if (count(array_unique($field_groups_by_name[$base])) > 1) {
                    $duplicate_fields[$base] = array_unique($field_groups_by_name[$base]);
                }
                if (!metadata_exists('post', $selected, $base . $expected_suffix)) {
                    $missing_expected[] = $base . $expected_suffix;
                }
            }
            ?>
            <?php if ($duplicate_fields) : ?>
                <div class="notice notice-error inline"><p><strong>检测到字段名冲突：</strong>以下字段同时出现在多个字段组：</p><ul><?php foreach ($duplicate_fields as $name => $keys) : ?><li><code><?php echo esc_html($name); ?></code> → <?php echo esc_html(implode(', ', $keys)); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <?php
            $db_groups = array_filter($about_groups, 'hireai_acf_diag_group_is_db');
            if ($db_groups) : ?>
                <div class="notice notice-error inline"><p><strong>检测到数据库字段组：</strong><?php echo esc_html(implode(', ', wp_list_pluck($db_groups, 'key'))); ?>。ACF Free 正常情况下字段组应全部来自主题代码。</p></div>
            <?php endif; ?>
            <?php if ($missing_expected) : ?>
                <div class="notice notice-warning inline"><p><strong>本页缺少 <?php echo esc_html($expected_suffix); ?> 后缀 meta：</strong><?php echo esc_html(implode(', ', array_slice($missing_expected, 0, 20))); ?><?php echo count($missing_expected) > 20 ? ' … 共 ' . count($missing_expected) . ' 个' : ''; ?>。这些位置前台会回退到无后缀值或代码默认值。</p></div>
            <?php endif; ?>

            <table class="widefat striped" style="max-width:1400px;">
                <thead><tr><th>字段 base</th><th>_zh 是否存在 / 值</th><th>_en 是否存在 / 值</th><th>无后缀是否存在 / 值</th><th>本页应读</th></tr></thead>
                <tbody>
                <?php foreach ($bases as $base) :
                    $expected_key = $base . $expected_suffix;
                ?>
                    <tr>
                        <td><code><?php echo esc_html($base); ?></code></td>
                        <?php foreach (['_zh', '_en', ''] as $suffix) :
                            $key = $base . $suffix;
                            $exists = metadata_exists('post', $selected, $key);
                            $value = $exists ? get_post_meta($selected, $key, true) : '';
                        ?>
                            <td><?php echo $exists ? '<span style="color:#00a32a;">有</span> ' . esc_html(hireai_acf_diag_preview($value)) : '<span style="color:#b32d2e;">无</span>'; ?></td>
                        <?php endforeach; ?>
                        <td><code><?php echo esc_html($expected_key); ?></code><?php echo metadata_exists('post', $selected, $expected_key) ? '' : ' <strong style="color:#b32d2e;">(缺失)</strong>'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2>3. 附件 MIME / 父页面盘点</h2>
        <p>
            <strong>附件总数：</strong><?php echo (int) $inventory['total']; ?>　
            <strong>image/*：</strong><?php echo (int) $inventory['image_total']; ?>　
            <strong>其中 post_parent=#<?php echo (int) $selected; ?>：</strong><?php echo (int) $inventory['image_for_page']; ?>　
            <strong>该页 image/webp：</strong><?php echo (int) $inventory['webp_for_page']; ?>　
            <strong>WebP 文件：</strong><?php echo (int) count($inventory['webp']); ?>　
            <strong>get_allowed_mime_types()['webp']：</strong><code><?php echo esc_html(isset($allowed_mimes['webp']) ? $allowed_mimes['webp'] : '未注册'); ?></code>　
            <strong>wp_check_filetype('probe.webp')：</strong><code><?php echo esc_html(wp_json_encode($webp_probe)); ?></code>
        </p>
        <table class="widefat striped" style="max-width:1200px;">
            <thead><tr><th>post_mime_type</th><th>数量</th><th>Polylang 语言</th><th>post_parent 页面（ID + 标题）</th></tr></thead>
            <tbody>
            <?php foreach ($inventory['by_mime'] as $mime => $row) : ?>
                <tr>
                    <td><code><?php echo esc_html($mime); ?></code><?php echo $mime === 'image/webp' ? '' : (strpos($mime, 'image/') === 0 ? '' : ' <strong style="color:#b32d2e;">(非 image/*，ACF type=image 查不到)</strong>'); ?></td>
                    <td><?php echo (int) $row['count']; ?></td>
                    <td>
                        <?php $lang_parts = []; foreach (($row['langs'] ?? []) as $lang_label => $lang_count) { $lang_parts[] = $lang_label . ' ' . (int) $lang_count; } echo esc_html(implode(' / ', $lang_parts) ?: '—'); ?>
                    </td>
                    <td>
                        <?php if (empty($row['parents'])) : ?>
                            —（无父页面）
                        <?php else : ?>
                            <?php $parts = []; foreach ($row['parents'] as $pid => $title) { $parts[] = '#' . (int) $pid . ' ' . $title; } echo esc_html(implode('；', $parts)); ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <h3>.webp 扩展名附件明细</h3>
        <?php if (empty($inventory['webp'])) : ?>
            <p>没有检测到 .webp 附件。</p>
        <?php else : ?>
            <table class="widefat striped" style="max-width:1400px;">
                <thead><tr><th>ID</th><th>post_mime_type</th><th>Polylang 语言</th><th>post_parent</th><th>文件</th><th>文件存在</th><th>结论</th></tr></thead>
                <tbody>
                <?php foreach ($inventory['webp'] as $row) : ?>
                    <tr>
                        <td><?php echo (int) $row['id']; ?></td>
                        <td><code><?php echo esc_html($row['mime']); ?></code></td>
                        <td><?php echo esc_html($row['lang'] !== '' ? $row['lang'] : '未分配'); ?></td>
                        <td><?php echo $row['parent'] ? '#' . (int) $row['parent'] . ' ' . esc_html($row['parent_title']) : '—'; ?></td>
                        <td><code><?php echo esc_html($row['file'] ?: '—'); ?></code></td>
                        <td><?php echo $row['exists'] ? '是' : '<strong style="color:#b32d2e;">否</strong>'; ?></td>
                        <td>
                            <?php
                            if ($row['mime'] !== 'image/webp') {
                                echo '<strong style="color:#b32d2e;">mime 不是 image/webp，ACF 图片字段会排除</strong>';
                            } elseif ($row['parent']) {
                                echo 'mime 正常；若弹窗选了“上传到此页面”，仅父页面为 #' . (int) $row['parent'] . ' 时可见';
                            } else {
                                echo 'mime 正常，无父页面；应在“全部媒体”中可见';
                            }
                            ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <p style="max-width:1200px;color:#646970;">判读：若 .webp 的 <code>post_mime_type</code> 是 <code>application/octet-stream</code> 等非 <code>image/*</code>，ACF 的 <code>type=image</code> 查询（LIKE 'image/%'）不会返回它；若 mime 正常但 <code>post_parent</code> 指向另一个页面，媒体弹窗的“上传到此页面”筛选会隐藏它。本页只读，不会自动修复历史附件。</p>
    </div>
    <?php
}

/**
 * Resolve the WooCommerce My Account page without requiring a public request.
 *
 * Front-end account links must point at the page WooCommerce actually uses.
 * The option is authoritative; the slug lookup is only a recovery path.
 */
function hireai_account_page_id() {
    static $page_id = null;

    if ($page_id !== null) {
        return $page_id;
    }

    $candidate = absint(get_option('woocommerce_myaccount_page_id'));
    if ($candidate > 0) {
        $page = get_post($candidate);
        if ($page instanceof WP_Post && $page->post_type === 'page') {
            $page_id = (int) $page->ID;
            return $page_id;
        }
    }

    $pages = get_posts([
        'name'                   => 'my-account',
        'post_type'              => 'page',
        'post_status'            => ['publish', 'draft', 'pending', 'private', 'future', 'trash'],
        'numberposts'            => 1,
        'orderby'                => 'ID',
        'order'                  => 'ASC',
        'lang'                   => '',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ]);

    if (!empty($pages[0]) && $pages[0] instanceof WP_Post) {
        $page_id = (int) $pages[0]->ID;
        return $page_id;
    }

    $page = get_page_by_path('my-account');
    $page_id = $page instanceof WP_Post ? (int) $page->ID : 0;

    return $page_id;
}

/**
 * ID of the English physical My Account page.
 *
 * Polylang's two-physical-pages model is authoritative: the English page is
 * the translation of the WooCommerce account page. 0 means the translation
 * does not exist (or is not published); the legacy ?lang=en fallback stays in
 * effect in that case.
 */
function hireai_account_en_page_id($refresh = false) {
    static $page_id = null;

    if ($page_id !== null && !$refresh) {
        return $page_id;
    }

    $page_id = 0;
    $zh_id = hireai_account_page_id();

    if ($zh_id <= 0 || !function_exists('pll_get_post')) {
        return $page_id;
    }

    $candidate = (int) pll_get_post($zh_id, 'en');
    if ($candidate <= 0 || $candidate === $zh_id) {
        return $page_id;
    }

    $page = get_post($candidate);
    if (!($page instanceof WP_Post) || $page->post_type !== 'page' || $page->post_status !== 'publish') {
        return $page_id;
    }

    if (function_exists('pll_get_post_language')
        && (string) pll_get_post_language($candidate, 'slug') !== 'en') {
        return $page_id;
    }

    $page_id = $candidate;
    return $page_id;
}

/**
 * Keep "my-account" as the English slug.
 *
 * WordPress makes page slugs unique per parent, so a second "my-account" page
 * is automatically suffixed to "my-account-2". The English account page must
 * live at /en/my-account/ like every other translated page, so this filter
 * only overrides the suffixed result for the page carrying our marker.
 */
function hireai_account_preserve_en_page_slug($slug, $post_id = 0, $post_status = '', $post_type = '', $post_parent = 0) {
    if ($post_type !== 'page') {
        return $slug;
    }

    $post_id = (int) $post_id;
    if ($post_id <= 0 || !get_post_meta($post_id, '_hireai_account_en_page', true)) {
        return $slug;
    }

    if (function_exists('pll_get_post_language')
        && (string) pll_get_post_language($post_id, 'slug') === 'en') {
        return 'my-account';
    }

    return $slug;
}
add_filter('wp_unique_post_slug', 'hireai_account_preserve_en_page_slug', 20, 5);

/**
 * Resolve the My Account URL in the current language.
 *
 * Both languages have a physical page, so Polylang supplies the /zh/ and /en/
 * prefixes through get_permalink(). Only installs where the English page could
 * not be created fall back to the legacy /zh/my-account/?lang=en URL.
 */
function hireai_account_page_url($lang = null) {
    $lang = in_array($lang, ['zh', 'en'], true) ? $lang : hireai_current_lang();
    $page_id = hireai_account_page_id();

    if ($lang === 'en') {
        $en_id = hireai_account_en_page_id();
        if ($en_id > 0) {
            $permalink = get_permalink($en_id);
            if (is_string($permalink) && $permalink !== '') {
                return $permalink;
            }
        }

        return add_query_arg(['lang' => 'en'], hireai_single_physical_url(['my-account'], 'zh'));
    }

    if ($page_id > 0) {
        $permalink = get_permalink($page_id);
        if (is_string($permalink) && $permalink !== '') {
            return $permalink;
        }
    }

    return hireai_single_physical_url(['my-account'], 'zh');
}

/**
 * True when the current front-end request renders the My Account page,
 * including any WooCommerce account endpoint such as orders or downloads.
 */
function hireai_account_is_request() {
    if (is_admin()) {
        return false;
    }

    if (function_exists('is_account_page') && is_account_page()) {
        return true;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash((string) $_SERVER['REQUEST_URI']) : '';

    return hireai_is_my_account_path(hireai_url_without_language_prefix($request_uri));
}

/**
 * Keep WooCommerce core and third-party account strings English while the
 * legacy single-physical fallback is active.
 *
 * Once /en/my-account/ exists Polylang selects en_US for the request, so the
 * switch is skipped to avoid overriding Polylang's own locale handling.
 */
function hireai_account_maybe_switch_english_locale() {
    if (is_admin()
        || (function_exists('wp_doing_ajax') && wp_doing_ajax())
        || (function_exists('wp_doing_cron') && wp_doing_cron())) {
        return;
    }

    if (hireai_current_lang() !== 'en' || !hireai_account_is_request()) {
        return;
    }

    if (hireai_account_en_page_id() > 0) {
        return;
    }

    if (function_exists('switch_to_locale')) {
        switch_to_locale('en_US');
    }
}
add_action('wp_loaded', 'hireai_account_maybe_switch_english_locale', 1);

/**
 * Keep the rendered title English on the English account page. The English
 * page is stored as "My Account"; this remains a harmless safety net and
 * still covers the legacy fallback where the zh page is rendered.
 */
function hireai_account_english_title($title, $post_id = 0) {
    if (is_admin() || hireai_current_lang() !== 'en') {
        return $title;
    }

    /* Endpoint pages (orders, downloads, ...) keep WooCommerce's own title. */
    if (function_exists('is_wc_endpoint_url') && is_wc_endpoint_url()) {
        return $title;
    }

    $account_id = hireai_account_page_id();
    $en_id = hireai_account_en_page_id();

    if (($account_id > 0 && (int) $post_id === $account_id)
        || ($en_id > 0 && (int) $post_id === $en_id)) {
        return 'My Account';
    }

    return $title;
}
add_filter('the_title', 'hireai_account_english_title', 10, 2);

/**
 * Keep the document title and its site suffix English on the English account
 * request. The site title itself is stored in Chinese in Settings > General.
 */
function hireai_account_english_document_title($parts) {
    if (is_admin() || hireai_current_lang() !== 'en' || !hireai_account_is_request()) {
        return $parts;
    }

    if (!function_exists('is_wc_endpoint_url') || !is_wc_endpoint_url()) {
        $parts['title'] = 'My Account';
    }

    $site = function_exists('hireai_field_lang')
        ? hireai_field_lang('header_brand_label', 'en', 'Hire AI People', 'option')
        : 'Hire AI People';
    $site = is_scalar($site) ? trim((string) $site) : '';
    $parts['site'] = $site !== '' ? $site : 'Hire AI People';

    return $parts;
}
add_filter('document_title_parts', 'hireai_account_english_document_title', 20);

/**
 * Legacy ?lang=en fallback for installs where the English physical page is
 * missing (for example when Polylang is unavailable and no page could be
 * created). v3.14.13 narrows this so a successful migration never generates
 * ?lang=.
 */
function hireai_account_en_url($url) {
    if (is_admin() || hireai_current_lang() !== 'en' || !is_string($url) || $url === '') {
        return $url;
    }

    if ($url[0] === '#') {
        return $url;
    }

    if (hireai_account_en_page_id() > 0) {
        return $url;
    }

    $parts = wp_parse_url($url);
    $home_parts = wp_parse_url(hireai_site_root_url());
    if (!empty($parts['host'])
        && strtolower((string) $parts['host']) !== strtolower((string) ($home_parts['host'] ?? ''))) {
        return $url;
    }

    if (!hireai_is_my_account_path(hireai_url_without_language_prefix($url))) {
        return $url;
    }

    return add_query_arg('lang', 'en', $url);
}

/**
 * Point WooCommerce endpoint URLs at the English physical page.
 *
 * wc_get_endpoint_url() builds from get_permalink( wc_get_page_id('myaccount') )
 * unless the caller passes a permalink. Rewrite that base to the English page
 * for English requests so /en/my-account/orders/ never falls back to /zh/.
 */
function hireai_account_endpoint_url_en($url, $endpoint = '', $value = '', $permalink = '') {
    if (is_admin() || hireai_current_lang() !== 'en' || !is_string($url) || $url === '') {
        return $url;
    }

    $en_id = hireai_account_en_page_id();
    if ($en_id <= 0) {
        return $url;
    }

    $en_base = get_permalink($en_id);
    if (!is_string($en_base) || $en_base === '') {
        return $url;
    }

    $source_base = is_string($permalink) && $permalink !== '' ? $permalink : '';
    if ($source_base === '') {
        $zh_id = hireai_account_page_id();
        $source_base = $zh_id > 0 ? (string) get_permalink($zh_id) : '';
    }
    if ($source_base === '') {
        return $url;
    }

    $source_base = untrailingslashit($source_base);
    $en_base = untrailingslashit($en_base);

    if ($source_base === $en_base || strpos($url, $source_base) !== 0) {
        return $url;
    }

    $tail = substr($url, strlen($source_base));
    if ($tail !== '' && $tail[0] !== '/' && $tail[0] !== '?') {
        return $url;
    }

    return $en_base . $tail;
}

/**
 * Make wc_get_page_id('myaccount') resolve to the English page on English
 * requests, so WooCommerce treats /en/my-account/ as the account page.
 */
function hireai_account_wc_page_id($page_id) {
    if (is_admin() || hireai_current_lang() !== 'en') {
        return $page_id;
    }

    $en_id = hireai_account_en_page_id();

    return $en_id > 0 ? $en_id : $page_id;
}
add_filter('woocommerce_get_myaccount_page_id', 'hireai_account_wc_page_id', 20);
add_filter('woocommerce_get_endpoint_url', 'hireai_account_endpoint_url_en', 20, 4);
add_filter('woocommerce_get_endpoint_url', 'hireai_account_en_url', 30);
add_filter('woocommerce_get_myaccount_page_permalink', 'hireai_account_en_url', 20);

/**
 * Polylang canonicalises /en/my-account/ to /zh/my-account/ while the English
 * page does not exist. Keep that legacy fallback working, but never intercept
 * the request once the physical English page has been created.
 */
function hireai_account_redirect_english_path() {
    if (is_admin()) {
        return;
    }

    if (hireai_account_en_page_id() > 0) {
        return;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash((string) $_SERVER['REQUEST_URI']) : '';
    $path = trim((string) wp_parse_url($request_uri, PHP_URL_PATH), '/');
    $home_path = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');

    if ($home_path !== '') {
        if (strpos($path . '/', $home_path . '/') !== 0) {
            return;
        }
        $path = trim(substr($path, strlen($home_path)), '/');
    }

    $segments = $path === '' ? [] : explode('/', $path);
    if (strtolower((string) ($segments[0] ?? '')) !== 'en') {
        return;
    }

    array_shift($segments);
    if (!hireai_is_my_account_path($segments)) {
        return;
    }

    $query = (string) wp_parse_url($request_uri, PHP_URL_QUERY);
    $target = hireai_single_physical_url($segments, 'zh', $query);
    $target = add_query_arg(['lang' => 'en'], $target);
    if ($target !== '') {
        wp_safe_redirect($target, 301);
        exit;
    }
}
add_action('template_redirect', 'hireai_account_redirect_english_path', 1);

/**
 * URL the My Account auth forms should post to.
 *
 * WordPress canonical redirects turn POST into GET when the target answers
 * with a 301, dropping the submitted body. Posting back to the exact URL that
 * rendered this request is the only target known to answer 200, so prefer it
 * and fall back to the resolved account URL outside a normal web request.
 */
function hireai_account_form_action() {
    $fallback = hireai_account_page_url();

    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return $fallback;
    }

    $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash((string) $_SERVER['REQUEST_URI']) : '';
    $path  = (string) wp_parse_url($request_uri, PHP_URL_PATH);
    $query = (string) wp_parse_url($request_uri, PHP_URL_QUERY);

    if ($path === '' || $path[0] !== '/' || strpos($path, '..') !== false) {
        return $fallback;
    }

    $home_path = untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
    if ($home_path !== '' && strpos($path, $home_path) === 0) {
        $path = substr($path, strlen($home_path));
        $path = $path === '' ? '/' : $path;
    }

    $url = home_url($path);
    if ($query !== '') {
        $url .= '?' . $query;
    }

    return $url;
}

/**
 * v3.11.27: one-time repair for the WooCommerce My Account page.
 *
 * The page can exist while being non-public, which makes every guest request
 * 404. This migration publishes the configured page, repairs an empty slug,
 * points WooCommerce back at it, enables account registration, and flushes
 * rewrite rules once. Translation pages are reported but never auto-created.
 */
function hireai_account_page_fix_v1() {
    if (get_option('hireai_account_page_fix_v1')) {
        return;
    }

    /* When no page exists yet, do not hit the database on every request. */
    if (get_transient('hireai_account_fix_retry')) {
        return;
    }

    $report = [
        'option_page_id'   => absint(get_option('woocommerce_myaccount_page_id')),
        'resolved_page_id' => 0,
        'old_status'       => '',
        'old_slug'         => '',
        'new_status'       => '',
        'new_slug'         => '',
        'registration'     => (string) get_option('woocommerce_enable_myaccount_registration'),
        'translations'     => [],
        'candidates'       => [],
        'template'         => '',
        'parent'           => 0,
        'content_length'   => 0,
        'content_action'   => '',
        'wc_pages'         => [],
        'aliases'          => [],
    ];

    try {
        $page_id = $report['option_page_id'];
        $page = $page_id > 0 ? get_post($page_id) : null;

        if (!($page instanceof WP_Post) || $page->post_type !== 'page') {
            $pages = get_posts([
                'name'                   => 'my-account',
                'post_type'              => 'page',
                'post_status'            => ['publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft'],
                'numberposts'            => 5,
                'orderby'                => 'ID',
                'order'                  => 'ASC',
                'lang'                   => '',
                'no_found_rows'          => true,
                'update_post_meta_cache' => false,
                'update_post_term_cache' => false,
            ]);

            $page = !empty($pages[0]) && $pages[0] instanceof WP_Post ? $pages[0] : null;
            $page_id = $page instanceof WP_Post ? (int) $page->ID : 0;
        }

        $report['resolved_page_id'] = (int) $page_id;

        if (!($page instanceof WP_Post) || $page->post_type !== 'page') {
            if (!get_transient('hireai_account_fix_notice')) {
                error_log('[hireai account fix] no WooCommerce My Account page found; will retry on next request: ' . wp_json_encode($report));
                set_transient('hireai_account_fix_notice', 1, HOUR_IN_SECONDS);
            }
            /* Do not mark the migration complete: a page may be created later. */
            set_transient('hireai_account_fix_retry', 1, 10 * MINUTE_IN_SECONDS);
            return;
        }

        $report['old_status'] = (string) $page->post_status;
        $report['old_slug']   = (string) $page->post_name;
        $report['has_account_shortcode'] = (
            has_shortcode((string) $page->post_content, 'woocommerce_my_account')
            || has_block('woocommerce/my-account', $page)
        );
        $report['template']       = (string) get_post_meta($page_id, '_wp_page_template', true);
        $report['parent']         = (int) $page->post_parent;
        $report['content_length'] = strlen(trim((string) $page->post_content));

        /* Every page whose slug looks like the account page, for the zh/en
           duplicate + translation report. Read-only; never modified. */
        $same_slug_pages = get_posts([
            'name'                   => 'my-account',
            'post_type'              => 'page',
            'post_status'            => ['publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft'],
            'numberposts'            => 10,
            'orderby'                => 'ID',
            'order'                  => 'ASC',
            'lang'                   => '',
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ]);
        foreach ($same_slug_pages as $candidate) {
            if (!($candidate instanceof WP_Post)) {
                continue;
            }
            $report['candidates'][] = [
                'id'        => (int) $candidate->ID,
                'slug'      => (string) $candidate->post_name,
                'status'    => (string) $candidate->post_status,
                'parent'    => (int) $candidate->post_parent,
                'language'  => function_exists('pll_get_post_language') ? (string) pll_get_post_language($candidate->ID) : '',
                'permalink' => (string) get_permalink($candidate),
            ];
        }

        /* Read-only snapshot of the other WooCommerce system pages and of the
           slug variants seen in 404 reports. Never modified by this migration. */
        foreach ([
            'shop'     => 'woocommerce_shop_page_id',
            'cart'     => 'woocommerce_cart_page_id',
            'checkout' => 'woocommerce_checkout_page_id',
            'terms'    => 'woocommerce_terms_page_id',
        ] as $wc_key => $wc_option) {
            $wc_id = absint(get_option($wc_option));
            $wc_page = $wc_id > 0 ? get_post($wc_id) : null;
            $report['wc_pages'][$wc_key] = $wc_page instanceof WP_Post
                ? ['id' => (int) $wc_page->ID, 'status' => (string) $wc_page->post_status, 'slug' => (string) $wc_page->post_name]
                : ['id' => $wc_id, 'status' => 'missing', 'slug' => ''];
        }
        foreach (['my-account-2', 'account'] as $alias) {
            $alias_page = get_page_by_path($alias);
            if ($alias_page instanceof WP_Post) {
                $report['aliases'][$alias] = [
                    'id'     => (int) $alias_page->ID,
                    'status' => (string) $alias_page->post_status,
                ];
            }
        }

        if ($page->post_status !== 'publish') {
            $updated = wp_update_post([
                'ID'          => (int) $page_id,
                'post_status' => 'publish',
            ], true);
            if (is_wp_error($updated)) {
                throw new RuntimeException('publish failed: ' . $updated->get_error_message());
            }
        }

        if (trim((string) $page->post_name) === '') {
            $existing = get_page_by_path('my-account');
            if ($existing instanceof WP_Post && (int) $existing->ID !== (int) $page_id) {
                error_log('[hireai account fix] slug my-account already belongs to page #' . (int) $existing->ID . '; page #' . (int) $page_id . ' will use WordPress\'s unique slug result');
            }

            $updated = wp_update_post([
                'ID'        => (int) $page_id,
                'post_name' => 'my-account',
            ], true);
            if (is_wp_error($updated)) {
                throw new RuntimeException('slug repair failed: ' . $updated->get_error_message());
            }
        }

        /* A completely empty body would publish a blank account page. Only in
           that case (and without the shortcode/block) write the canonical
           WooCommerce shortcode; any existing content is left untouched. */
        if (!$report['has_account_shortcode'] && $report['content_length'] === 0) {
            $updated = wp_update_post([
                'ID'           => (int) $page_id,
                'post_content' => '[woocommerce_my_account]',
            ], true);
            if (is_wp_error($updated)) {
                throw new RuntimeException('content repair failed: ' . $updated->get_error_message());
            }
            $report['content_action'] = 'inserted_shortcode';
        } elseif (!$report['has_account_shortcode']) {
            $report['content_action'] = 'left_untouched_non_empty';
        } else {
            $report['content_action'] = 'none';
        }

        clean_post_cache($page_id);
        $page = get_post($page_id);
        $report['new_status'] = $page instanceof WP_Post ? (string) $page->post_status : '';
        $report['new_slug']   = $page instanceof WP_Post ? (string) $page->post_name : '';

        if ((int) get_option('woocommerce_myaccount_page_id') !== (int) $page_id) {
            update_option('woocommerce_myaccount_page_id', (int) $page_id);
        }

        if (get_option('woocommerce_enable_myaccount_registration') !== 'yes') {
            update_option('woocommerce_enable_myaccount_registration', 'yes');
        }
        $report['registration'] = (string) get_option('woocommerce_enable_myaccount_registration');

        if (function_exists('pll_get_post_language')) {
            $report['translations']['source_language'] = (string) pll_get_post_language($page_id);
        }
        if (function_exists('pll_get_post_translations')) {
            $translations = pll_get_post_translations($page_id);
            $report['translations']['map'] = is_array($translations) ? $translations : [];
            foreach (['zh', 'en'] as $lang) {
                if (empty($translations[$lang])) {
                    $report['translations']['missing'][] = $lang;
                }
            }
        }

        flush_rewrite_rules(false);
        update_option('hireai_account_page_fix_v1', 1);
        error_log('[hireai account fix] complete: ' . wp_json_encode($report));
    } catch (Throwable $exception) {
        error_log('[hireai account fix] failed: ' . $exception->getMessage() . ' report=' . wp_json_encode($report));
    }
}
add_action('init', 'hireai_account_page_fix_v1', 20);

/**
 * Throttled logger for the English account page migration (max one line/hour).
 */
function hireai_account_en_page_log($message, array $report = []) {
    if (get_transient('hireai_account_en_page_logged')) {
        return;
    }

    error_log('[hireai account en page] ' . $message . ' ' . wp_json_encode($report));
    set_transient('hireai_account_en_page_logged', 1, HOUR_IN_SECONDS);
}

/**
 * v3.14.13: create/repair the English physical My Account page.
 *
 * The account page was the last single-physical bilingual exception: one zh
 * page switched with ?lang=en. Every other page follows Polylang's
 * two-physical-pages model, so this one-time migration materialises
 * /en/my-account/ and links it as the en translation of the WooCommerce page.
 *
 * Order: create/repair -> translation link -> flush rewrite -> option guard.
 * A failure leaves the guard unset so a later request retries; nothing here
 * is fatal when Polylang is unavailable.
 */
function hireai_account_en_page_migrate_v1() {
    if (get_option('hireai_account_en_page_v1')) {
        return;
    }

    if (get_transient('hireai_account_en_page_retry')) {
        return;
    }

    $report = [
        'zh_page_id'   => 0,
        'en_page_id'   => 0,
        'action'       => '',
        'created'      => false,
        'repaired'     => [],
        'slug'         => '',
        'permalink'    => '',
        'translations' => [],
    ];

    try {
        $zh_id = hireai_account_page_id();
        $report['zh_page_id'] = (int) $zh_id;
        $zh_page = $zh_id > 0 ? get_post($zh_id) : null;

        if (!($zh_page instanceof WP_Post) || $zh_page->post_type !== 'page') {
            hireai_account_en_page_log('WooCommerce My Account page not available yet; retrying later', $report);
            set_transient('hireai_account_en_page_retry', 1, 10 * MINUTE_IN_SECONDS);
            return;
        }

        if (!function_exists('pll_get_post') || !function_exists('pll_save_post_translations')) {
            hireai_account_en_page_log('Polylang unavailable; keeping the ?lang=en fallback (no page created)', $report);
            set_transient('hireai_account_en_page_retry', 1, HOUR_IN_SECONDS);
            return;
        }

        if (function_exists('pll_set_post_language')
            && (!function_exists('pll_get_post_language')
                || (string) pll_get_post_language($zh_id, 'slug') === '')) {
            pll_set_post_language($zh_id, 'zh');
            $report['repaired'][] = 'zh_language';
        }

        $en_id = (int) pll_get_post($zh_id, 'en');
        if ($en_id === (int) $zh_id) {
            $en_id = 0;
        }

        /* Adopt an English page that exists but is not linked yet (an earlier
           partial run or a manual creation). Language check keeps the zh page
           and unrelated pages out. */
        if ($en_id <= 0 && function_exists('pll_get_post_language')) {
            foreach (['my-account', 'my-account-2'] as $slug) {
                $candidates = get_posts([
                    'name'                   => $slug,
                    'post_type'              => 'page',
                    'post_status'            => ['publish', 'draft', 'pending', 'private', 'future', 'trash'],
                    'numberposts'            => 10,
                    'orderby'                => 'ID',
                    'order'                  => 'ASC',
                    'lang'                   => '',
                    'no_found_rows'          => true,
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false,
                ]);

                foreach ($candidates as $candidate) {
                    if (!($candidate instanceof WP_Post) || $candidate->post_type !== 'page') {
                        continue;
                    }
                    if ((int) $candidate->ID === (int) $zh_id) {
                        continue;
                    }
                    if ((string) pll_get_post_language((int) $candidate->ID, 'slug') !== 'en') {
                        continue;
                    }

                    $en_id = (int) $candidate->ID;
                    break 2;
                }
            }
        }

        $template = (string) get_post_meta($zh_id, '_wp_page_template', true);
        $zh_content = trim((string) $zh_page->post_content);
        $content = $zh_content === '' ? '[woocommerce_my_account]' : (string) $zh_page->post_content;

        if ($en_id > 0) {
            $en_page = get_post($en_id);
            if (!($en_page instanceof WP_Post) || $en_page->post_type !== 'page') {
                $report['en_page_id'] = (int) $en_id;
                hireai_account_en_page_log('English translation ID is not a page; retrying later', $report);
                set_transient('hireai_account_en_page_retry', 1, HOUR_IN_SECONDS);
                return;
            }
            $report['action'] = 'repaired_existing';
        } else {
            $inserted = wp_insert_post([
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => 'My Account',
                'post_name'    => 'my-account',
                'post_content' => $content,
                'post_parent'  => (int) $zh_page->post_parent,
                'post_author'  => (int) $zh_page->post_author,
            ], true);

            if (is_wp_error($inserted) || !$inserted) {
                $message = is_wp_error($inserted) ? $inserted->get_error_message() : 'wp_insert_post returned 0';
                hireai_account_en_page_log('could not create the English page: ' . $message, $report);
                set_transient('hireai_account_en_page_retry', 1, 10 * MINUTE_IN_SECONDS);
                return;
            }

            $en_id = (int) $inserted;
            $report['action'] = 'created';
            $report['created'] = true;
            $en_page = get_post($en_id);
        }

        $report['en_page_id'] = (int) $en_id;

        /* Mark the page before any update: the wp_unique_post_slug filter uses
           this marker to keep the shared slug "my-account" instead of letting
           WordPress suffix it to my-account-2 (the zh page owns that slug). */
        update_post_meta($en_id, '_hireai_account_en_page', 1);

        if (function_exists('pll_set_post_language')
            && function_exists('pll_get_post_language')
            && (string) pll_get_post_language($en_id, 'slug') !== 'en') {
            pll_set_post_language($en_id, 'en');
            $report['repaired'][] = 'language';
        }

        $updates = [];
        if ($en_page instanceof WP_Post) {
            if ($en_page->post_status !== 'publish') {
                $updates['post_status'] = 'publish';
                $report['repaired'][] = 'status';
            }
            if (trim((string) $en_page->post_title) === ''
                || (string) $en_page->post_title === (string) $zh_page->post_title) {
                $updates['post_title'] = 'My Account';
                $report['repaired'][] = 'title';
            }
            if ((string) $en_page->post_name !== 'my-account'
                && preg_match('/^my-account(-\d+)?$/', (string) $en_page->post_name)) {
                $updates['post_name'] = 'my-account';
                $report['repaired'][] = 'slug';
            }
            if (trim((string) $en_page->post_content) === '') {
                $updates['post_content'] = '[woocommerce_my_account]';
                $report['repaired'][] = 'content';
            }
        }
        if ($updates) {
            $updates['ID'] = (int) $en_id;
            $updated = wp_update_post($updates, true);
            if (is_wp_error($updated)) {
                throw new RuntimeException('page repair failed: ' . $updated->get_error_message());
            }
        }

        if ($template !== '' && (string) get_post_meta($en_id, '_wp_page_template', true) === '') {
            update_post_meta($en_id, '_wp_page_template', $template);
            $report['repaired'][] = 'template';
        }

        pll_save_post_translations([
            'zh' => (int) $zh_id,
            'en' => (int) $en_id,
        ]);

        if ((int) pll_get_post($zh_id, 'en') !== (int) $en_id) {
            throw new RuntimeException('Polylang translation link could not be verified');
        }

        if (function_exists('pll_get_post_translations')) {
            $translations = pll_get_post_translations($zh_id);
            $report['translations'] = is_array($translations) ? $translations : [];
        }

        clean_post_cache($en_id);
        hireai_account_en_page_id(true);

        $en_final = get_post($en_id);
        $report['slug'] = $en_final instanceof WP_Post ? (string) $en_final->post_name : '';
        $permalink = get_permalink($en_id);
        $report['permalink'] = is_string($permalink) ? $permalink : '';

        flush_rewrite_rules(false);
        update_option('hireai_account_en_page_v1', 1);
        error_log('[hireai account en page] complete: ' . wp_json_encode($report));
    } catch (Throwable $exception) {
        hireai_account_en_page_log('failed: ' . $exception->getMessage(), $report);
        set_transient('hireai_account_en_page_retry', 1, 10 * MINUTE_IN_SECONDS);
    }
}
add_action('init', 'hireai_account_en_page_migrate_v1', 21);

/**
 * v3.11.24: one-time hero copy sync for the four bilingual page pairs.
 *
 * ACF stores page-level values in post meta, so changing a field's default_value
 * does not update pages that already saved the old copy. This migration only
 * touches the explicitly whitelisted hero keys, and only when the stored value is
 * empty or an exact known legacy value. Anything else is left untouched.
 */
function hireai_hero_copy_sync_v31122() {
    if (get_option('hireai_hero_copy_sync_v31122')) {
        return;
    }

    $allowed_keys = [
        'header_kicker_zh', 'header_kicker_en',
        'header_title_zh', 'header_title_en',
        'header_subtitle_zh', 'header_subtitle_en',
        'ci_hero_kicker_zh', 'ci_hero_kicker_en',
        'ci_hero_h1_pre_zh', 'ci_hero_h1_pre_en',
        'ci_hero_h1_em_zh', 'ci_hero_h1_em_en',
        'ci_hero_p_zh', 'ci_hero_p_en',
    ];

    $templates = [
        'solutions' => [
            'slugs'  => ['ai-solutions', 'ai-solutions-2'],
            'fields' => [
                'header_kicker_zh' => [
                    'value' => '清晰透明的合作模式',
                    'old'   => ['BESPOKE SOLUTIONS', '清晰透明的合作模式'],
                ],
                'header_kicker_en' => [
                    'value' => 'Transparent Collaboration Models',
                    'old'   => ['BESPOKE SOLUTIONS', '清晰透明的合作模式'],
                ],
                'header_title_zh' => [
                    'value' => '按需配置，弹性交付',
                    'old'   => ['AI方案商城', 'AI Solutions Marketplace'],
                ],
                'header_title_en' => [
                    'value' => 'Tailored Scale, Flexible Delivery',
                    'old'   => ['AI Solutions Marketplace', 'AI方案商城'],
                ],
                'header_subtitle_zh' => [
                    'value' => '告别冗余人力成本，每一分投入皆见成效',
                    'old'   => [
                        '雇佣顶尖数字智脑，赋能企业未来。',
                        '雇佣顶尖数字智脑，赋能企业未来，探索专为高净值品牌与前瞻企业打造的专属AI解决方案。',
                        'Hire elite digital minds to empower your business.',
                        'Hire elite digital minds to empower your business. Discover bespoke AI solutions tailored for premium brands and forward-looking enterprises.',
                    ],
                ],
                'header_subtitle_en' => [
                    'value' => 'Eliminate overhead costs; make every investment count.',
                    'old'   => [
                        'Hire elite digital minds to empower your business.',
                        'Hire elite digital minds to empower your business. Discover bespoke AI solutions tailored for premium brands and forward-looking enterprises.',
                        '雇佣顶尖数字智脑，赋能企业未来。',
                        '雇佣顶尖数字智脑，赋能企业未来，探索专为高净值品牌与前瞻企业打造的专属AI解决方案。',
                    ],
                ],
            ],
        ],
        'cases' => [
            'slugs'  => ['cases-insights', 'cases-insights-2'],
            'fields' => [
                'ci_hero_kicker_zh' => [
                    'value' => '见证真实商业增长',
                    'old'   => ['智慧工坊', 'THE ATELIER OF INTELLIGENCE'],
                ],
                'ci_hero_kicker_en' => [
                    'value' => 'Witness Real Business Growth',
                    'old'   => ['THE ATELIER OF INTELLIGENCE', '智慧工坊'],
                ],
                'ci_hero_h1_pre_zh' => [
                    'value' => '实战沉淀，',
                    'old'   => [
                        '打造数字 ', '打造数字', '打造数字 人文',
                        'Crafting Digital ', 'Crafting Digital', 'Crafting Digital Humanity', 'Crafting Digital Humanity ',
                    ],
                ],
                'ci_hero_h1_pre_en' => [
                    'value' => 'Proven Execution, ',
                    'old'   => [
                        'Crafting Digital ',
                        'Crafting Digital',
                        'Crafting Digital Humanity',
                        'Crafting Digital Humanity ',
                    ],
                ],
                'ci_hero_h1_em_zh' => [
                    'value' => '前沿洞察',
                    'old'   => ['人文', '打造数字 人文', 'Humanity', 'Crafting Digital Humanity'],
                ],
                'ci_hero_h1_em_en' => [
                    'value' => 'Frontier Insights',
                    'old'   => ['Humanity', 'Crafting Digital Humanity'],
                ],
                'ci_hero_p_zh' => [
                    'value' => '探索AI重塑业务流的标杆实践与深度思考',
                    'old'   => ['技术精度与传承美学的交汇之处。', 'Where technical precision meets heritage aesthetic.'],
                ],
                'ci_hero_p_en' => [
                    'value' => 'Explore benchmark practices and deep insights reshaping workflows.',
                    'old'   => ['Where technical precision meets heritage aesthetic.', '技术精度与传承美学的交汇之处。'],
                ],
            ],
        ],
        'faq' => [
            'slugs'  => ['faq', 'faq-3'],
            'fields' => [
                'header_kicker_zh' => [
                    'value' => '全方位合作指南',
                    'old'   => ['THE ATELIER', '常见问题'],
                ],
                'header_kicker_en' => [
                    'value' => 'Comprehensive Partnership Guide',
                    'old'   => ['THE ATELIER', '常见问题'],
                ],
                'header_title_zh' => [
                    'value' => '化繁为简，即刻解惑',
                    'old'   => ['常见问题', 'Frequently Asked'],
                ],
                'header_title_en' => [
                    'value' => 'Clarity First, Instant Answers',
                    'old'   => ['Frequently Asked', '常见问题'],
                ],
                'header_subtitle_zh' => [
                    'value' => '从安全合规到交付标准，了解您关心的每一个细节',
                    'old'   => ['深入了解我们的合作模式、财务结构与安全协议。', 'Discover detailed insights into our partnership models, financial structures, and security protocols.'],
                ],
                'header_subtitle_en' => [
                    'value' => 'From security compliance to delivery standards, get every detail covered.',
                    'old'   => ['Discover detailed insights into our partnership models, financial structures, and security protocols.', '深入了解我们的合作模式、财务结构与安全协议。'],
                ],
            ],
        ],
        'contact' => [
            'slugs'  => ['contact', 'contact-2'],
            'fields' => [
                'header_kicker_zh' => [
                    'value' => '开启您的智能升级',
                    'old'   => ['联系', 'CONTACT'],
                ],
                'header_kicker_en' => [
                    'value' => 'Start Your Intelligent Upgrade',
                    'old'   => ['CONTACT', '联系'],
                ],
                'header_title_zh' => [
                    'value' => '即刻对话，专属定制',
                    'old'   => ['发起联络', '联络', 'Initiate Contact', 'Contact'],
                ],
                'header_title_en' => [
                    'value' => 'Connect Now, Tailored for You',
                    'old'   => ['Initiate Contact', 'Contact', '发起联络', '联络'],
                ],
                'header_subtitle_zh' => [
                    'value' => '提交您的业务需求，人工顾问将在24小时内响应',
                    'old'   => [
                        '提升您的智能生产力',
                        '提升您的智能生产力。',
                        '告诉我们您的需求，我们将在一个工作日内回复。',
                        '与我们的管家联系，定制属于您的 AI 数字员工。',
                        "Tell us your needs and we'll respond within one business day.",
                        'Connect with our concierges to curate your bespoke AI workforce.',
                    ],
                ],
                'header_subtitle_en' => [
                    'value' => 'Submit your needs; a dedicated consultant will respond within 24 hours.',
                    'old'   => [
                        "Tell us your needs and we'll respond within one business day.",
                        'Connect with our concierges to curate your bespoke AI workforce.',
                        '提升您的智能生产力',
                        '提升您的智能生产力。',
                        '告诉我们您的需求，我们将在一个工作日内回复。',
                        '与我们的管家联系，定制属于您的 AI 数字员工。',
                    ],
                ],
            ],
        ],
    ];

    $stats = ['pages' => 0, 'missing' => 0, 'written' => 0, 'already' => 0, 'custom' => 0];

    try {
        foreach ($templates as $template_name => $template) {
            foreach ($template['slugs'] as $slug) {
                $page = get_page_by_path($slug, OBJECT, 'page');
                if (!($page instanceof WP_Post)) {
                    $stats['missing']++;
                    error_log('[hireai v3.11.24 hero copy sync] missing page: ' . $slug);
                    continue;
                }

                $stats['pages']++;
                $page_id = (int) $page->ID;
                $page_written = 0;

                foreach ($template['fields'] as $key => $spec) {
                    if (!in_array($key, $allowed_keys, true)) {
                        error_log('[hireai v3.11.24 hero copy sync] blocked non-whitelisted key: ' . $key . ' page=' . $slug);
                        continue;
                    }

                    $current = get_post_meta($page_id, $key, true);
                    if (is_array($current) || is_object($current)) {
                        $stats['custom']++;
                        error_log('[hireai v3.11.24 hero copy sync] skipped non-scalar value: page=' . $slug . ' key=' . $key);
                        continue;
                    }

                    $current = (string) $current;
                    $current_trim = trim($current);
                    $target_trim  = trim((string) $spec['value']);

                    if ($current_trim === $target_trim) {
                        $stats['already']++;
                        continue;
                    }

                    $is_empty = ($current_trim === '');
                    $is_known = false;
                    foreach ($spec['old'] as $old_value) {
                        if ($current === $old_value || $current_trim === trim((string) $old_value)) {
                            $is_known = true;
                            break;
                        }
                    }

                    if (!$is_empty && !$is_known) {
                        $stats['custom']++;
                        error_log('[hireai v3.11.24 hero copy sync] skipped custom value: page=' . $slug . ' key=' . $key . ' value=' . $current);
                        continue;
                    }

                    update_post_meta($page_id, $key, $spec['value']);
                    if ((string) get_post_meta($page_id, $key, true) !== (string) $spec['value']) {
                        error_log('[hireai v3.11.24 hero copy sync] write failed: page=' . $slug . ' key=' . $key);
                        continue;
                    }
                    $stats['written']++;
                    $page_written++;
                }

                if ($page_written > 0) {
                    clean_post_cache($page_id);
                }

                error_log('[hireai v3.11.24 hero copy sync] page=' . $slug . ' template=' . $template_name . ' written=' . $page_written);
            }
        }

        if ($stats['written'] > 0) {
            if (function_exists('wp_cache_delete_group')) {
                wp_cache_delete_group('acf_field_values');
            }
            if (function_exists('acf_get_store')) {
                $acf_values_store = acf_get_store('values');
                if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
                    $acf_values_store->reset();
                }
            }
        }
    } catch (Throwable $exception) {
        error_log('[hireai v3.11.24 hero copy sync] failed: ' . $exception->getMessage());
        return;
    }

    try {
        update_option('hireai_hero_copy_sync_v31122', 1);
    } catch (Throwable $exception) {
        error_log('[hireai v3.11.24 hero copy sync] option update failed: ' . $exception->getMessage());
        return;
    }
    error_log('[hireai v3.11.24 hero copy sync] complete: ' . wp_json_encode($stats));
}
add_action('init', 'hireai_hero_copy_sync_v31122', 20);

/**
 * One-time repair for the renamed custom solution category.
 *
 * The filter has two possible label sources: ACF option rows and the PHP
 * fallback map. The product-card badge reads the product_cat term name. This
 * migration only updates the custom ACF row, and only renames an already
 * linked English Polylang term; it never creates a term or changes the `custom`
 * slug.
 */
function hireai_solution_custom_category_sync_v1() {
    if (get_option('hireai_solution_custom_category_sync_v1')) {
        return;
    }

    $report = [
        'acf_rows' => 'not_loaded',
        'acf_updated' => 0,
        'polylang_translation' => 'not_checked',
    ];

    try {
        if (function_exists('get_field') && function_exists('update_field')) {
            $rows = get_field('solution_tag_filters', 'option');
            $report['acf_rows'] = is_array($rows) ? count($rows) : 0;
            $changed = false;

            if (is_array($rows)) {
                foreach ($rows as &$row) {
                    if (!is_array($row) || sanitize_key((string) ($row['tag_slug'] ?? '')) !== 'custom') {
                        continue;
                    }

                    if (($row['label_zh'] ?? '') !== '定制/月度/年度') {
                        $row['label_zh'] = '定制/月度/年度';
                        $changed = true;
                    }
                    if (($row['label_en'] ?? '') !== 'Custom / Monthly / Annual') {
                        $row['label_en'] = 'Custom / Monthly / Annual';
                        $changed = true;
                    }
                }
                unset($row);
            }

            if ($changed) {
                update_field('solution_tag_filters', $rows, 'option');
                $report['acf_updated'] = 1;

                if (function_exists('wp_cache_delete_group')) {
                    wp_cache_delete_group('acf_field_values');
                }
                if (function_exists('acf_get_store')) {
                    $acf_values_store = acf_get_store('values');
                    if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
                        $acf_values_store->reset();
                    }
                }
            }
        }

        if (taxonomy_exists('product_cat')) {
            $custom_term = get_term_by('slug', 'custom', 'product_cat');
            if ($custom_term instanceof WP_Term) {
                $translated_id = 0;
                if (function_exists('pll_get_term_translations')) {
                    $translations = pll_get_term_translations((int) $custom_term->term_id);
                    if (is_array($translations) && !empty($translations['en'])) {
                        $translated_id = (int) $translations['en'];
                    }
                }
                if (!$translated_id && function_exists('pll_get_term')) {
                    $translated_id = (int) pll_get_term((int) $custom_term->term_id, 'en');
                }

                if ($translated_id > 0 && $translated_id !== (int) $custom_term->term_id) {
                    if (function_exists('pll_get_term_language')
                        && pll_get_term_language($translated_id, 'slug') !== 'en') {
                        $report['polylang_translation'] = 'language_mismatch';
                    } else {
                        $translated_term = get_term($translated_id, 'product_cat');
                        if ($translated_term instanceof WP_Term) {
                            if ($translated_term->name !== 'Custom / Monthly / Annual') {
                                $updated = wp_update_term($translated_id, 'product_cat', [
                                    'name' => 'Custom / Monthly / Annual',
                                ]);
                                $report['polylang_translation'] = is_wp_error($updated) ? 'update_failed' : 'updated';
                            } else {
                                $report['polylang_translation'] = 'already_current';
                            }
                        }
                    }
                } else {
                    $report['polylang_translation'] = 'missing';
                }
            }
        }
    } catch (Throwable $exception) {
        error_log('[hireai solution custom sync] failed: ' . $exception->getMessage() . ' report=' . wp_json_encode($report));
        return;
    }

    update_option('hireai_solution_custom_category_sync_v1', 1);
    error_log('[hireai solution custom sync] complete: ' . wp_json_encode($report));
}
add_action('init', 'hireai_solution_custom_category_sync_v1', 20);

add_action('admin_menu', function () {
    add_management_page(
        '聘AI · ACF 诊断',
        '聘AI · ACF 诊断',
        'manage_options',
        'hireai-acf-diagnostics',
        'hireai_acf_diagnostics_page'
    );
});

/* ==========================================================================
   v3.11.28 — Email + password registration, password reset links, abuse guard
   --------------------------------------------------------------------------
   WooCommerce 11.1.0 reads the *option* woocommerce_registration_generate_password
   in WC_Form_Handler::process_registration() (wp_loaded:20); it does not call the
   woocommerce_registration_generate_password filter. Setting the option to "no"
   makes core take the submitted password, so wc_create_new_customer() never
   generates one and the new-account email omits the set-password link.
   ========================================================================== */

/**
 * Whether the current request is a My Account registration POST.
 */
function hireai_registration_is_post() {
    if (!isset($_SERVER['REQUEST_METHOD']) || strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
        return false;
    }
    return isset($_POST['register']);
}

/**
 * Pick the Chinese or English copy for registration-side messages.
 */
function hireai_registration_message($zh, $en) {
    $is_en = function_exists('hireai_lang_suffix') && hireai_lang_suffix() === '_en';
    return $is_en ? $en : $zh;
}

/**
 * Verify the WooCommerce registration nonce outside WC's own handler.
 */
function hireai_registration_nonce_ok() {
    if (!isset($_POST['woocommerce-register-nonce'])) {
        return false;
    }
    $nonce = wp_unslash($_POST['woocommerce-register-nonce']);
    return is_string($nonce) && $nonce !== '' && (bool) wp_verify_nonce($nonce, 'woocommerce-register');
}

/**
 * Client IP used for registration throttling. REMOTE_ADDR is deliberate: the
 * site is served directly by nginx/PHP-FPM without a CDN, and forwarding
 * headers are client-controlled.
 */
function hireai_registration_client_ip() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? trim((string) wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}

/**
 * Maximum registration submissions per IP per rolling hour.
 */
function hireai_registration_rate_limit() {
    $limit = (int) apply_filters('hireai_registration_rate_limit', 5);
    return $limit > 0 ? $limit : 5;
}

function hireai_registration_rate_key() {
    return 'hireai_reg_' . substr(wp_hash(hireai_registration_client_ip() . '|' . home_url('/')), 0, 32);
}

function hireai_registration_rate_state() {
    $now   = time();
    $state = get_transient(hireai_registration_rate_key());

    if (!is_array($state) || !isset($state['count'], $state['reset']) || (int) $state['reset'] <= $now) {
        return ['count' => 0, 'reset' => $now + HOUR_IN_SECONDS];
    }

    return ['count' => max(0, (int) $state['count']), 'reset' => (int) $state['reset']];
}

function hireai_registration_rate_hit() {
    $state = hireai_registration_rate_state();
    $state['count']++;
    set_transient(hireai_registration_rate_key(), $state, max(MINUTE_IN_SECONDS, $state['reset'] - time()));
    return $state['count'];
}

/**
 * Disposable email domains. Extend through the
 * hireai_registration_blocked_email_domains filter.
 */
function hireai_registration_blocked_email_domains() {
    $domains = [
        '10minutemail.com',
        'dispostable.com',
        'emailondeck.com',
        'fakeinbox.com',
        'getnada.com',
        'grr.la',
        'guerrillamail.com',
        'guerrillamailblock.com',
        'maildrop.cc',
        'mailinator.com',
        'mintemail.com',
        'mohmal.com',
        'pokemail.net',
        'sharklasers.com',
        'spam.la',
        'spam4.me',
        'temp-mail.org',
        'tempmail.com',
        'throwawaymail.com',
        'trashmail.com',
        'yopmail.com',
    ];

    return (array) apply_filters('hireai_registration_blocked_email_domains', $domains);
}

function hireai_registration_email_domain($email) {
    $email = trim((string) $email);
    $at    = strrpos($email, '@');

    if ($at === false) {
        return '';
    }

    return strtolower(trim(substr($email, $at + 1), ". \t\n\r\0\x0B"));
}

/**
 * Runs at wp_loaded:19, before WooCommerce processes the registration at
 * wp_loaded:20. Enforces the registration options and silently drops
 * honeypot hits.
 */
function hireai_registration_preflight() {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || !hireai_registration_is_post()) {
        return;
    }

    if ('no' !== get_option('woocommerce_registration_generate_password')) {
        update_option('woocommerce_registration_generate_password', 'no');
    }
    if ('yes' !== get_option('woocommerce_registration_generate_username')) {
        update_option('woocommerce_registration_generate_username', 'yes');
    }

    $honeypot = isset($_POST['hireai_hp']) ? wp_unslash($_POST['hireai_hp']) : '';
    if (is_string($honeypot) && trim($honeypot) !== '') {
        hireai_registration_rate_hit();
        error_log('[hireai registration] honeypot hit ip_hash=' . substr(wp_hash(hireai_registration_client_ip()), 0, 12));

        $redirect = function_exists('hireai_account_page_url') ? hireai_account_page_url() : home_url('/my-account/');
        wp_safe_redirect($redirect);
        exit;
    }
}
add_action('wp_loaded', 'hireai_registration_preflight', 19);

/**
 * Throttle by IP and reject known disposable email domains. This filter is
 * applied by WC_Form_Handler::process_registration() before any account is
 * created, so returning errors stops registration entirely.
 */
function hireai_registration_guard($errors, $username = '', $password = '', $email = '') {
    if (!($errors instanceof WP_Error)) {
        return $errors;
    }
    if (!hireai_registration_is_post() || !hireai_registration_nonce_ok()) {
        return $errors;
    }

    if (hireai_registration_rate_state()['count'] >= hireai_registration_rate_limit()) {
        $errors->add(
            'hireai_registration_rate_limited',
            hireai_registration_message('尝试过于频繁，请稍后再试。', 'Too many attempts. Please try again later.')
        );
        return $errors;
    }

    /* Count every accepted submission, including ones rejected below, so a
       bot cannot probe the disposable-domain list for free. */
    hireai_registration_rate_hit();

    $domain = hireai_registration_email_domain($email);
    if ($domain !== '') {
        foreach (hireai_registration_blocked_email_domains() as $blocked) {
            $blocked = strtolower(trim((string) $blocked));
            if ($blocked === '' || strpos($blocked, '.') === false) {
                continue;
            }

            $is_match = $domain === $blocked
                || substr($domain, -1 * (strlen($blocked) + 1)) === '.' . $blocked;

            if ($is_match) {
                error_log('[hireai registration] blocked disposable email domain=' . $domain);
                $errors->add(
                    'hireai_registration_disposable_email',
                    hireai_registration_message('请使用其他邮箱地址。', 'Please use a different email address.')
                );
                return $errors;
            }
        }
    }

    return $errors;
}
add_filter('woocommerce_process_registration_errors', 'hireai_registration_guard', 10, 4);

/**
 * Validate the password pair. Runs inside wc_create_new_customer() before
 * wp_insert_user(), so errors here prevent account creation. A missing
 * password is rejected explicitly: otherwise core would generate a random one.
 */
function hireai_registration_validate_password($username = '', $email = '', $errors = null) {
    if (!($errors instanceof WP_Error)) {
        return;
    }
    if (!hireai_registration_is_post() || !hireai_registration_nonce_ok()) {
        return;
    }

    /* Validation runs on the human-visible value (quotes and backslashes
       un-slashed) so length and comparison checks match what was typed.
       Storage keeps the slashed value, see hireai_registration_customer_data(). */
    $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
    $confirm  = isset($_POST['password_confirm']) ? (string) wp_unslash($_POST['password_confirm']) : '';
    $issues   = [];

    if ($password === '' || $confirm === '') {
        $issues[] = hireai_registration_message('请填写密码并再次确认。', 'Enter a password and confirm it.');
    } else {
        if (!hash_equals($password, $confirm)) {
            $issues[] = hireai_registration_message('两次输入的密码不一致。', 'The passwords do not match.');
        }

        $length = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : strlen($password);
        if ($length < 8) {
            $issues[] = hireai_registration_message('密码至少需要 8 位。', 'Use at least 8 characters.');
        }

        $local = strstr((string) $email, '@', true);
        $local = is_string($local) ? strtolower(trim($local)) : '';
        if ($local !== '' && strtolower($password) === $local) {
            $issues[] = hireai_registration_message('密码不能与邮箱名前缀相同。', 'The password cannot match your email name.');
        }

        if (preg_match('/^\d+$/', $password)) {
            $issues[] = hireai_registration_message('密码不能是纯数字，请混合使用字母和数字。', 'Do not use digits only; mix letters and numbers.');
        }
    }

    if ($issues) {
        $errors->add('hireai_registration_password', implode(' ', $issues));
    }
}
add_action('woocommerce_register_post', 'hireai_registration_validate_password', 10, 3);

/**
 * Build a unique user_login from the email local part (suffix -2, -3, ...).
 */
function hireai_registration_unique_username($email) {
    $local = strstr((string) $email, '@', true);
    $base  = sanitize_user(is_string($local) ? $local : '', true);
    $base  = trim(strtolower(trim((string) $base)), '-_.');

    if ($base === '') {
        $base = 'customer';
    }

    $base = function_exists('mb_substr') ? mb_substr($base, 0, 40, 'UTF-8') : substr($base, 0, 40);
    $base = trim($base, '-_.');

    if ($base === '') {
        $base = 'customer';
    }

    $illegal = (array) apply_filters('illegal_user_logins', []);
    $illegal = array_map('strtolower', array_filter(array_map('strval', $illegal)));
    $candidate = $base;

    for ($i = 2; $i <= 50; $i++) {
        if (!username_exists($candidate) && !in_array(strtolower($candidate), $illegal, true)) {
            return $candidate;
        }
        $candidate = $base . '-' . $i;
    }

    return 'customer-' . strtolower(wp_generate_password(10, false, false));
}

/**
 * Inject the submitted password and derived username into the customer data.
 * This is the only place the password reaches wp_insert_user().
 */
function hireai_registration_customer_data($data) {
    if (!is_array($data) || !hireai_registration_is_post() || !hireai_registration_nonce_ok()) {
        return $data;
    }

    /* Do not unslash the password: WooCommerce passes password fields
       slashed on purpose (woocommerce/woocommerce#23922). wp_insert_user()
       hashes the value it receives and wp_signon() compares the slashed
       $_POST value, so un-slashing here would lock out any account whose
       password contains a quote or a backslash. */
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if ($password !== '') {
        $data['user_pass'] = $password;
    }

    $email = isset($data['user_email']) ? (string) $data['user_email'] : '';
    if ($email === '' && isset($_POST['email'])) {
        $email = sanitize_email(wp_unslash($_POST['email']));
    }
    if ($email !== '') {
        $data['user_login'] = hireai_registration_unique_username($email);
    }

    return $data;
}
add_filter('woocommerce_new_customer_data', 'hireai_registration_customer_data', 10, 1);

/**
 * Remove the "default generated password" nag if another plugin forces
 * password generation despite the options above.
 */
function hireai_registration_clear_default_password_nag($customer_id, $new_customer_data = [], $password_generated = false) {
    if (!hireai_registration_is_post() || !hireai_registration_nonce_ok()) {
        return;
    }

    $customer_id = absint($customer_id);
    if ($customer_id > 0) {
        delete_user_option($customer_id, 'default_password_nag', true);
    }
}
add_action('woocommerce_created_customer', 'hireai_registration_clear_default_password_nag', 10, 3);

/**
 * One-time option migration: take the password from the form instead of
 * generating one and emailing a set-password link. The guard is written only
 * after the values read back correctly.
 */
function hireai_registration_settings_v1() {
    if (get_option('hireai_registration_settings_v31128')) {
        return;
    }

    $old_password = get_option('woocommerce_registration_generate_password');
    $old_username = get_option('woocommerce_registration_generate_username');

    try {
        update_option('woocommerce_registration_generate_password', 'no');
        update_option('woocommerce_registration_generate_username', 'yes');
    } catch (Throwable $exception) {
        error_log('[hireai registration settings] update failed: ' . $exception->getMessage());
        return;
    }

    if ('no' !== get_option('woocommerce_registration_generate_password') || 'yes' !== get_option('woocommerce_registration_generate_username')) {
        error_log('[hireai registration settings] verification failed; will retry');
        return;
    }

    update_option('hireai_registration_settings_v31128', 1);
    error_log('[hireai registration settings] complete: ' . wp_json_encode([
        'old_generate_password' => $old_password,
        'new_generate_password' => 'no',
        'old_generate_username' => $old_username,
        'new_generate_username' => 'yes',
    ]));
}
add_action('init', 'hireai_registration_settings_v1', 20);

/**
 * Compatibility shim for plugins that consult the filter. WooCommerce 11.1.0
 * core itself reads the option, not this filter.
 */
add_filter('woocommerce_registration_generate_password', '__return_false');

/**
 * Lost-password URL on the localized My Account page. wc_get_endpoint_url()
 * keeps an existing ?lang= query string intact.
 */
function hireai_lost_password_url() {
    if (function_exists('wc_get_endpoint_url')) {
        $base = function_exists('hireai_account_page_url')
            ? hireai_account_page_url()
            : (function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : '');

        if (is_string($base) && $base !== '') {
            return wc_get_endpoint_url('lost-password', '', $base);
        }
    }

    return function_exists('wp_lostpassword_url') ? wp_lostpassword_url() : home_url('/wp-login.php?action=lostpassword');
}

/* ==========================================================================
 * v3.11.29 — My Account 发票申请（endpoint: invoice）
 *
 * 子页地址（跟随账户页语言，中英各自物理页）：
 *   /zh/my-account/invoice/          列表 + 申请表单
 *   /en/my-account/invoice/          英文页同一 endpoint
 *
 * 数据存自定义文章类型 hireai_invoice（public=false / show_ui=false），
 * 作者即申请用户；管理员通过 WooCommerce → 发票申请 管理。
 * ========================================================================== */

define('HIREAI_INVOICE_VERSION', '1.0.0');

/**
 * 发票状态表（前台 + 后台共用）
 */
function hireai_invoice_statuses() {
    return [
        'pending'  => ['zh' => '待处理', 'en' => 'Pending',  'admin' => '待处理'],
        'issued'   => ['zh' => '已开票', 'en' => 'Issued',   'admin' => '已开票'],
        'rejected' => ['zh' => '已驳回', 'en' => 'Rejected', 'admin' => '已驳回'],
    ];
}

/**
 * 发票状态显示文案
 */
function hireai_invoice_status_label($status, $is_en = null) {
    if ($is_en === null) {
        $is_en = function_exists('hireai_current_lang') && hireai_current_lang() === 'en';
    }
    $statuses = hireai_invoice_statuses();
    if (!isset($statuses[$status])) {
        return $is_en ? 'Pending' : '待处理';
    }
    return $is_en ? $statuses[$status]['en'] : $statuses[$status]['zh'];
}

/**
 * 发票类型显示文案
 */
function hireai_invoice_type_label($type, $is_en = null) {
    if ($is_en === null) {
        $is_en = function_exists('hireai_current_lang') && hireai_current_lang() === 'en';
    }
    if ('vat_special' === $type) {
        return $is_en ? 'VAT special invoice (electronic)' : '电子专票';
    }
    return $is_en ? 'VAT normal invoice (electronic)' : '电子普票';
}

/**
 * 注册 CPT。不公开、不进 REST、不参与搜索；后台列表由自定义页面接管。
 */
function hireai_invoice_register_post_type() {
    register_post_type('hireai_invoice', [
        'labels'              => [
            'name'          => '发票申请',
            'singular_name' => '发票申请',
        ],
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => false,
        'show_in_menu'        => false,
        'show_in_nav_menus'   => false,
        'show_in_rest'        => false,
        'query_var'           => false,
        'rewrite'             => false,
        'capability_type'     => 'post',
        'map_meta_cap'        => true,
        'supports'            => ['title', 'author'],
        'delete_with_user'    => true,
        'can_export'          => false,
    ]);
}
add_action('init', 'hireai_invoice_register_post_type', 5);

/**
 * 注册 My Account 子页 endpoint。
 *
 * 解析方式：/my-account/invoice/ → invoice='' ，/my-account/invoice/12/ → invoice='12'。
 * WooCommerce 的 woocommerce_account_content() 会遍历 $wp->query_vars，
 * 命中 woocommerce_account_invoice_endpoint 动作后停止，因此不需要改动 WC 核心。
 */
function hireai_invoice_register_endpoint() {
    add_rewrite_endpoint('invoice', EP_ROOT | EP_PAGES);
}
add_action('init', 'hireai_invoice_register_endpoint', 10);

/**
 * 把 invoice 注册为公开 query var（get_query_var / WP_Query 都能读到）。
 */
function hireai_invoice_query_vars($vars) {
    if (!in_array('invoice', $vars, true)) {
        $vars[] = 'invoice';
    }
    return $vars;
}
add_filter('query_vars', 'hireai_invoice_query_vars');

/**
 * 只在 endpoint 版本变化时 flush 一次 rewrite（绝不在每次请求里 flush）。
 */
function hireai_invoice_maybe_flush_rewrites() {
    if (get_option('hireai_invoice_rewrite_version') === HIREAI_INVOICE_VERSION) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('hireai_invoice_rewrite_version', HIREAI_INVOICE_VERSION, false);
    error_log('[hireai invoice] rewrite rules flushed for ' . HIREAI_INVOICE_VERSION);
}
add_action('init', 'hireai_invoice_maybe_flush_rewrites', 99);

/* 换主题后版本守卫失效，下次请求重新 flush 一次。 */
add_action('after_switch_theme', static function () {
    delete_option('hireai_invoice_rewrite_version');
});

/**
 * 侧边导航插入「发票申请」，排在「账户详情」之前。
 */
function hireai_invoice_menu_items($items) {
    if (!is_array($items)) {
        return $items;
    }
    $is_en = function_exists('hireai_current_lang') && hireai_current_lang() === 'en';
    $label = $is_en ? 'Invoices' : '发票申请';
    $sorted = [];
    $inserted = false;
    foreach ($items as $key => $value) {
        if ('edit-account' === $key) {
            $sorted['invoice'] = $label;
            $inserted = true;
        }
        $sorted[$key] = $value;
    }
    if (!$inserted) {
        $sorted['invoice'] = $label;
    }
    return $sorted;
}
add_filter('woocommerce_account_menu_items', 'hireai_invoice_menu_items', 20);

/**
 * 发票 endpoint URL（跟随账户页语言：英文走 /en/my-account/invoice/，不再带 ?lang=en）。
 */
function hireai_invoice_endpoint_url($invoice_id = 0) {
    $invoice_id = absint($invoice_id);
    if (function_exists('wc_get_endpoint_url')) {
        $base = function_exists('hireai_account_page_url')
            ? hireai_account_page_url()
            : (function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : '');
        if (is_string($base) && $base !== '') {
            return wc_get_endpoint_url('invoice', $invoice_id ? $invoice_id : '', $base);
        }
    }
    $url = home_url('/my-account/invoice/');
    if ($invoice_id) {
        $url .= $invoice_id . '/';
    }
    return $url;
}

/**
 * 申请人可选的订单（completed / processing）。
 */
function hireai_invoice_customer_orders($user_id) {
    if (!function_exists('wc_get_orders')) {
        return [];
    }
    $orders = wc_get_orders([
        'customer' => absint($user_id),
        'status'   => ['completed', 'processing'],
        'limit'    => 50,
        'orderby'  => 'date',
        'order'    => 'DESC',
        'return'   => 'objects',
    ]);
    return is_array($orders) ? $orders : [];
}

/**
 * 订单显示文案：#编号 · 日期 · 金额
 */
function hireai_invoice_order_label($order) {
    if (!is_object($order) || !method_exists($order, 'get_id')) {
        return '';
    }
    $date = $order->get_date_created();
    return sprintf(
        '#%s · %s · %s',
        $order->get_order_number(),
        $date ? wc_format_datetime($date) : '',
        wp_strip_all_tags($order->get_formatted_order_total())
    );
}

/**
 * 取发票申请（校验 post_type）。
 */
function hireai_invoice_get($invoice_id) {
    $invoice_id = absint($invoice_id);
    if (!$invoice_id) {
        return null;
    }
    $post = get_post($invoice_id);
    if (!$post instanceof WP_Post || 'hireai_invoice' !== $post->post_type) {
        return null;
    }
    return $post;
}

/**
 * 权限第一/二道防线：作者本人或 manage_woocommerce 管理员。
 */
function hireai_invoice_user_can_view($post) {
    if (!$post instanceof WP_Post || 'hireai_invoice' !== $post->post_type) {
        return false;
    }
    $user_id = get_current_user_id();
    if (!$user_id) {
        return false;
    }
    if ((int) $post->post_author === $user_id) {
        return true;
    }
    return current_user_can('manage_woocommerce');
}

/**
 * 当前用户可读的发票申请；无权/不存在返回 null。
 */
function hireai_invoice_get_for_current_user($invoice_id) {
    $post = hireai_invoice_get($invoice_id);
    if (!$post || !hireai_invoice_user_can_view($post)) {
        return null;
    }
    return $post;
}

/**
 * 当前用户发票列表（分页）。
 */
function hireai_invoice_get_user_invoices($user_id, $paged = 1, $per_page = 10) {
    $query = new WP_Query([
        'post_type'      => 'hireai_invoice',
        'post_status'    => 'publish',
        'author'         => absint($user_id),
        'posts_per_page' => absint($per_page),
        'paged'          => max(1, absint($paged)),
        'orderby'        => 'date',
        'order'          => 'DESC',
        'lang'           => '',
        'no_found_rows'  => false,
    ]);
    return [
        'posts' => $query->posts,
        'total' => (int) $query->found_posts,
        'pages' => (int) $query->max_num_pages,
    ];
}

/**
 * 第三道防线：直接访问他人 ID 时把请求改成 404（模板层还会再校验一次）。
 */
function hireai_invoice_guard_detail() {
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }
    $value = get_query_var('invoice');
    if ('' === $value || null === $value) {
        return;
    }
    if (!preg_match('/^\d+$/', (string) $value) || !hireai_invoice_get_for_current_user($value)) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
    }
}
add_action('template_redirect', 'hireai_invoice_guard_detail', 9);

/**
 * 5 分钟内最多 3 次申请（transient 计数）。超限返回 true。
 */
function hireai_invoice_rate_limited($user_id) {
    $user_id = absint($user_id);
    if (!$user_id) {
        return true;
    }
    $key  = 'hireai_invoice_rl_' . $user_id;
    $now  = time();
    $hits = get_transient($key);
    $hits = is_array($hits) ? array_map('intval', $hits) : [];
    $hits = array_values(array_filter($hits, static function ($timestamp) use ($now) {
        return $timestamp > ($now - 300);
    }));
    if (count($hits) >= 3) {
        return true;
    }
    $hits[] = $now;
    set_transient($key, $hits, 300);
    return false;
}

/**
 * 校验失败时暂存已填内容，回跳后表单不丢值。
 */
function hireai_invoice_store_draft($user_id, array $values) {
    set_transient('hireai_invoice_draft_' . absint($user_id), $values, 15 * MINUTE_IN_SECONDS);
}

function hireai_invoice_take_draft() {
    $user_id = get_current_user_id();
    if (!$user_id) {
        return [];
    }
    $key   = 'hireai_invoice_draft_' . $user_id;
    $draft = get_transient($key);
    if (false !== $draft) {
        delete_transient($key);
    }
    return is_array($draft) ? $draft : [];
}

/**
 * 表单校验。返回 [清洗后的 values, 错误文案数组]。
 */
function hireai_invoice_validate($input, $user_id) {
    $is_en = function_exists('hireai_current_lang') && hireai_current_lang() === 'en';
    $errors = [];

    $type = isset($input['invoice_type']) ? sanitize_key(wp_unslash($input['invoice_type'])) : '';
    if (!in_array($type, ['vat_special', 'vat_normal'], true)) {
        $errors[] = $is_en ? 'Please choose an invoice type.' : '请选择发票类型。';
        $type = 'vat_special';
    }
    $is_special = 'vat_special' === $type;

    $company_name = isset($input['company_name']) ? sanitize_text_field(wp_unslash($input['company_name'])) : '';
    if ($company_name === '') {
        $errors[] = $is_en ? 'Company name is required.' : '请填写公司名称。';
    } elseif ((function_exists('mb_strlen') ? mb_strlen($company_name) : strlen($company_name)) > 120) {
        $errors[] = $is_en ? 'Company name is too long.' : '公司名称过长。';
    }

    $tax_id = isset($input['tax_id']) ? strtoupper(preg_replace('/\s+/', '', sanitize_text_field(wp_unslash($input['tax_id'])))) : '';
    if ($tax_id === '') {
        $errors[] = $is_en ? 'Tax ID is required.' : '请填写统一社会信用代码/纳税人识别号。';
    } elseif (!preg_match('/^[0-9A-Z]{15,20}$/', $tax_id)) {
        $errors[] = $is_en
            ? 'Tax ID must be 15–20 letters or digits.'
            : '统一社会信用代码/纳税人识别号须为 15–20 位字母或数字。';
    }

    $invoice_email = isset($input['invoice_email']) ? sanitize_email(wp_unslash($input['invoice_email'])) : '';
    if ($invoice_email === '' || !is_email($invoice_email)) {
        $errors[] = $is_en ? 'A valid receiving email is required.' : '请填写有效的收票邮箱。';
        $invoice_email = '';
    }

    $company_address = isset($input['company_address']) ? sanitize_text_field(wp_unslash($input['company_address'])) : '';
    $company_phone   = isset($input['company_phone']) ? sanitize_text_field(wp_unslash($input['company_phone'])) : '';
    $bank_name       = isset($input['bank_name']) ? sanitize_text_field(wp_unslash($input['bank_name'])) : '';
    $bank_account    = isset($input['bank_account']) ? sanitize_text_field(wp_unslash($input['bank_account'])) : '';

    if ($is_special) {
        if ($company_address === '') {
            $errors[] = $is_en ? 'Registered address is required for a special VAT invoice.' : '开具电子专票需填写注册地址。';
        }
        if ($company_phone === '') {
            $errors[] = $is_en ? 'Registered phone is required for a special VAT invoice.' : '开具电子专票需填写注册电话。';
        } elseif (!preg_match('/^[0-9+\-()\s]{6,30}$/', $company_phone)) {
            $errors[] = $is_en ? 'Registered phone format looks invalid.' : '注册电话格式不正确。';
        }
        if ($bank_name === '') {
            $errors[] = $is_en ? 'Bank name is required for a special VAT invoice.' : '开具电子专票需填写开户银行。';
        }
        if ($bank_account === '') {
            $errors[] = $is_en ? 'Bank account is required for a special VAT invoice.' : '开具电子专票需填写银行账号。';
        } elseif (!preg_match('/^[0-9\-\s]{6,40}$/', $bank_account)) {
            $errors[] = $is_en ? 'Bank account format looks invalid.' : '银行账号格式不正确。';
        }
    } else {
        /* 普票不保存专票专属字段 */
        $company_address = '';
        $company_phone   = '';
        $bank_name       = '';
        $bank_account    = '';
    }

    $order_id = isset($input['order_id']) ? absint($input['order_id']) : 0;
    if ($order_id) {
        $allowed = [];
        foreach (hireai_invoice_customer_orders($user_id) as $order) {
            $allowed[] = (int) $order->get_id();
        }
        if (!in_array($order_id, $allowed, true)) {
            $errors[] = $is_en ? 'The selected order is not available.' : '所选订单不可用。';
            $order_id = 0;
        }
    }

    $note = isset($input['note']) ? sanitize_textarea_field(wp_unslash($input['note'])) : '';
    if ((function_exists('mb_strlen') ? mb_strlen($note) : strlen($note)) > 500) {
        $note = function_exists('mb_substr') ? mb_substr($note, 0, 500) : substr($note, 0, 500);
    }

    return [[
        'invoice_type'    => $type,
        'company_name'    => $company_name,
        'tax_id'          => $tax_id,
        'company_address' => $company_address,
        'company_phone'   => $company_phone,
        'bank_name'       => $bank_name,
        'bank_account'    => $bank_account,
        'invoice_email'   => $invoice_email,
        'order_id'        => $order_id,
        'note'            => $note,
    ], $errors];
}

/**
 * 写入申请记录，返回 post ID（失败返回 0）。
 */
function hireai_invoice_create($user_id, array $values) {
    $post_id = wp_insert_post([
        'post_type'    => 'hireai_invoice',
        'post_status'  => 'publish',
        'post_author'  => absint($user_id),
        'post_title'   => '发票申请 · ' . $values['company_name'],
        'post_content' => '',
        'post_excerpt' => '',
        'meta_input'   => [],
    ], true);

    if (is_wp_error($post_id) || !$post_id) {
        if (is_wp_error($post_id)) {
            error_log('[hireai invoice] insert failed: ' . $post_id->get_error_message());
        }
        return 0;
    }

    $post_id = (int) $post_id;
    wp_update_post([
        'ID'         => $post_id,
        'post_title' => sprintf('发票申请 #%d · %s', $post_id, $values['company_name']),
    ]);

    $meta = [
        'invoice_type'    => $values['invoice_type'],
        'invoice_company' => $values['company_name'],
        'invoice_tax_id'  => $values['tax_id'],
        'invoice_address' => $values['company_address'],
        'invoice_phone'   => $values['company_phone'],
        'invoice_bank'    => $values['bank_name'],
        'invoice_account' => $values['bank_account'],
        'invoice_email'   => $values['invoice_email'],
        'invoice_order_id'=> $values['order_id'],
        'invoice_note'    => $values['note'],
        'invoice_status'  => 'pending',
        'invoice_lang'    => function_exists('hireai_current_lang') ? hireai_current_lang() : 'zh',
    ];
    foreach ($meta as $key => $value) {
        update_post_meta($post_id, $key, $value);
    }

    return $post_id;
}

/**
 * 简单 HTML 邮件外壳（内联样式，表格布局）。
 */
function hireai_invoice_mail_html($heading, $intro, array $rows, $footer = '') {
    $html  = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#1a1c1c;line-height:1.65;">';
    $html .= '<h2 style="margin:0 0 12px;font-size:18px;color:#1a1c1c;">' . esc_html($heading) . '</h2>';
    if ($intro !== '') {
        $html .= '<p style="margin:0 0 16px;">' . esc_html($intro) . '</p>';
    }
    $html .= '<table cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;max-width:560px;">';
    foreach ($rows as $label => $value) {
        if ($value === '' || $value === null) {
            continue;
        }
        $html .= '<tr>';
        $html .= '<th style="text-align:left;padding:8px 12px;background:#f4f3f3;border:1px solid #e8e5df;width:170px;font-weight:600;vertical-align:top;">' . esc_html($label) . '</th>';
        $html .= '<td style="padding:8px 12px;border:1px solid #e8e5df;vertical-align:top;">' . nl2br(esc_html((string) $value)) . '</td>';
        $html .= '</tr>';
    }
    $html .= '</table>';
    if ($footer !== '') {
        $html .= '<p style="margin:18px 0 0;color:#775a19;">' . esc_html($footer) . '</p>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * wp_mail 包装：失败只记日志，不阻断流程。
 */
function hireai_invoice_send_mail($to, $subject, $html) {
    if (!is_email($to)) {
        error_log('[hireai invoice] mail skipped, invalid recipient: ' . $to . ' / ' . $subject);
        return false;
    }
    $sent = wp_mail($to, $subject, $html, ['Content-Type: text/html; charset=UTF-8']);
    if (!$sent) {
        error_log('[hireai invoice] wp_mail failed: ' . $to . ' / ' . $subject);
    }
    return (bool) $sent;
}

/**
 * 新申请：通知管理员 + 给用户回执。
 */
function hireai_invoice_send_new_emails($invoice_id) {
    $post = hireai_invoice_get($invoice_id);
    if (!$post) {
        return;
    }
    $lang = (string) get_post_meta($invoice_id, 'invoice_lang', true);
    $is_en = 'en' === $lang;
    $order_id = absint(get_post_meta($invoice_id, 'invoice_order_id', true));
    $rows = [
        ($is_en ? 'Reference' : '申请编号')   => '#' . $invoice_id,
        ($is_en ? 'Type' : '发票类型')        => hireai_invoice_type_label(get_post_meta($invoice_id, 'invoice_type', true), $is_en),
        ($is_en ? 'Company' : '公司名称')     => (string) get_post_meta($invoice_id, 'invoice_company', true),
        ($is_en ? 'Tax ID' : '税号')          => (string) get_post_meta($invoice_id, 'invoice_tax_id', true),
        ($is_en ? 'Order' : '关联订单')       => $order_id ? '#' . $order_id : '',
        ($is_en ? 'Receiving email' : '收票邮箱') => (string) get_post_meta($invoice_id, 'invoice_email', true),
        ($is_en ? 'Note' : '备注')            => (string) get_post_meta($invoice_id, 'invoice_note', true),
    ];

    $admin_email = get_option('admin_email');
    hireai_invoice_send_mail(
        $admin_email,
        sprintf('[聘AI] 新发票申请 #%d · %s', $invoice_id, (string) get_post_meta($invoice_id, 'invoice_company', true)),
        hireai_invoice_mail_html(
            '收到新的发票申请',
            '请登录后台 WooCommerce → 发票申请 处理。',
            $rows,
            admin_url('admin.php?page=hireai-invoices&invoice=' . $invoice_id)
        )
    );

    $customer_email = (string) get_post_meta($invoice_id, 'invoice_email', true);
    hireai_invoice_send_mail(
        $customer_email,
        sprintf($is_en ? '[Hire AI People] Invoice request #%d received' : '[聘AI] 已收到您的发票申请 #%d', $invoice_id),
        hireai_invoice_mail_html(
            $is_en ? 'We have received your invoice request' : '已收到您的发票申请',
            $is_en
                ? 'Our team will review it and issue the invoice. You will get another email once the status changes.'
                : '我们已收到申请，将在核实后为您开票。状态变更时会再次邮件通知。',
            $rows
        )
    );
}

/**
 * 状态变更（issued / rejected）通知用户。
 */
function hireai_invoice_send_status_email($invoice_id, $status) {
    $post = hireai_invoice_get($invoice_id);
    if (!$post) {
        return;
    }
    if (!in_array($status, ['issued', 'rejected'], true)) {
        return;
    }
    $lang  = (string) get_post_meta($invoice_id, 'invoice_lang', true);
    $is_en = 'en' === $lang;
    $to    = (string) get_post_meta($invoice_id, 'invoice_email', true);
    if (!is_email($to)) {
        $author = get_userdata((int) $post->post_author);
        $to = $author ? (string) $author->user_email : '';
    }

    $rows = [
        ($is_en ? 'Reference' : '申请编号') => '#' . $invoice_id,
        ($is_en ? 'Company' : '公司名称')   => (string) get_post_meta($invoice_id, 'invoice_company', true),
        ($is_en ? 'Type' : '发票类型')      => hireai_invoice_type_label(get_post_meta($invoice_id, 'invoice_type', true), $is_en),
        ($is_en ? 'Status' : '当前状态')    => hireai_invoice_status_label($status, $is_en),
        ($is_en ? 'Note from our team' : '处理备注') => (string) get_post_meta($invoice_id, 'invoice_admin_note', true),
    ];

    hireai_invoice_send_mail(
        $to,
        sprintf(
            $is_en ? '[Hire AI People] Invoice request #%d: %s' : '[聘AI] 发票申请 #%d：%s',
            $invoice_id,
            hireai_invoice_status_label($status, $is_en)
        ),
        hireai_invoice_mail_html(
            $is_en ? 'Your invoice request has been updated' : '您的发票申请状态已更新',
            $is_en
                ? 'Here is the latest status of your invoice request.'
                : '以下是您的发票申请最新状态，如有疑问可直接回复本邮件。',
            $rows
        )
    );
}

/**
 * 前台提交处理：校验 nonce → 限速 → 校验 → 入库 → 发信 → 回跳。
 */
function hireai_invoice_handle_submission() {
    if (is_admin() || !function_exists('wc_add_notice')) {
        return;
    }
    if (!isset($_POST['hireai_invoice_action']) || 'submit' !== $_POST['hireai_invoice_action']) {
        return;
    }
    if (!is_user_logged_in()) {
        return;
    }

    $is_en  = function_exists('hireai_current_lang') && hireai_current_lang() === 'en';
    $user_id = get_current_user_id();
    $back    = hireai_invoice_endpoint_url();

    $nonce = isset($_POST['hireai_invoice_nonce']) ? sanitize_text_field(wp_unslash($_POST['hireai_invoice_nonce'])) : '';
    if (!wp_verify_nonce($nonce, 'hireai_invoice_submit')) {
        wc_add_notice($is_en ? 'The form expired. Please try again.' : '表单已过期，请重新提交。', 'error');
        wp_safe_redirect($back);
        exit;
    }

    list($values, $errors) = hireai_invoice_validate($_POST, $user_id);
    if (!empty($errors)) {
        hireai_invoice_store_draft($user_id, $values);
        foreach ($errors as $error) {
            wc_add_notice($error, 'error');
        }
        wp_safe_redirect($back);
        exit;
    }

    /* 校验通过后再计数：只有真正会入库的提交才消耗 5 分钟 3 次的配额，
       用户改错重填不会无谓被拦。 */
    if (hireai_invoice_rate_limited($user_id)) {
        wc_add_notice($is_en ? 'Too many requests. Please wait a few minutes.' : '提交过于频繁，请 5 分钟后再试。', 'error');
        wp_safe_redirect($back);
        exit;
    }

    $invoice_id = hireai_invoice_create($user_id, $values);
    if (!$invoice_id) {
        wc_add_notice($is_en ? 'Something went wrong. Please try again later.' : '提交失败，请稍后重试。', 'error');
        wp_safe_redirect($back);
        exit;
    }

    hireai_invoice_send_new_emails($invoice_id);
    wc_add_notice($is_en ? 'Your invoice request has been submitted.' : '发票申请已提交，我们会尽快处理。', 'success');
    wp_safe_redirect(hireai_invoice_endpoint_url($invoice_id));
    exit;
}
/* 优先级 1：赶在 redirect_canonical(10) 之前处理 POST，避免 301 丢表单体。 */
add_action('template_redirect', 'hireai_invoice_handle_submission', 1);

/**
 * endpoint 渲染入口。
 */
function hireai_invoice_render_endpoint($value = '') {
    $invoice = null;
    $invoice_id = absint($value);
    if ($invoice_id) {
        $invoice = hireai_invoice_get_for_current_user($invoice_id);
        if (!$invoice) {
            echo '<p>' . esc_html(function_exists('hireai_current_lang') && hireai_current_lang() === 'en'
                ? 'This invoice request could not be found.'
                : '未找到该发票申请。') . '</p>';
            return;
        }
    }

    wc_get_template('myaccount/invoice.php', [
        'invoice' => $invoice,
        'draft'   => $invoice ? [] : hireai_invoice_take_draft(),
    ]);
}
add_action('woocommerce_account_invoice_endpoint', 'hireai_invoice_render_endpoint');

function hireai_invoice_admin_url(array $args = []) {
    return add_query_arg(array_merge(['page' => 'hireai-invoices'], $args), admin_url('admin.php'));
}

/**
 * 后台菜单：WooCommerce → 发票申请。
 */
function hireai_invoice_admin_menu() {
    $cap  = 'manage_woocommerce';
    if (class_exists('WooCommerce')) {
        $hook = add_submenu_page('woocommerce', '发票申请', '发票申请', $cap, 'hireai-invoices', 'hireai_invoice_admin_page');
    } else {
        $hook = add_menu_page('发票申请', '发票申请', 'manage_options', 'hireai-invoices', 'hireai_invoice_admin_page', 'dashicons-media-text', 56);
    }
    if ($hook) {
        add_action('load-' . $hook, 'hireai_invoice_admin_handle_post');
    }
}
add_action('admin_menu', 'hireai_invoice_admin_menu', 20);

/**
 * 后台保存状态 / 备注（在 load-{hook} 里处理，确保 redirect 前无输出）。
 */
function hireai_invoice_admin_handle_post() {
    if (!current_user_can('manage_woocommerce')) {
        return;
    }
    if ('POST' !== strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? ''))) {
        return;
    }
    if (!isset($_POST['hireai_invoice_admin_action'])) {
        return;
    }

    $invoice_id = isset($_POST['invoice_id']) ? absint($_POST['invoice_id']) : 0;
    check_admin_referer('hireai_invoice_admin_' . $invoice_id, 'hireai_invoice_admin_nonce');

    $post = hireai_invoice_get($invoice_id);
    if (!$post) {
        wp_safe_redirect(hireai_invoice_admin_url(['error' => 'not_found']));
        exit;
    }

    $statuses = hireai_invoice_statuses();
    $status   = isset($_POST['invoice_status']) ? sanitize_key(wp_unslash($_POST['invoice_status'])) : '';
    $note     = isset($_POST['invoice_admin_note']) ? sanitize_textarea_field(wp_unslash($_POST['invoice_admin_note'])) : '';
    if (!isset($statuses[$status])) {
        wp_safe_redirect(hireai_invoice_admin_url(['invoice' => $invoice_id, 'error' => 'status']));
        exit;
    }

    $old_status = (string) get_post_meta($invoice_id, 'invoice_status', true);
    if ($old_status === '') {
        $old_status = 'pending';
    }

    update_post_meta($invoice_id, 'invoice_status', $status);
    update_post_meta($invoice_id, 'invoice_admin_note', $note);
    update_post_meta($invoice_id, 'invoice_updated_at', current_time('mysql'));

    if ($old_status !== $status) {
        hireai_invoice_send_status_email($invoice_id, $status);
    }

    wp_safe_redirect(hireai_invoice_admin_url(['invoice' => $invoice_id, 'updated' => '1']));
    exit;
}

/**
 * 后台：列表 + 详情。
 */
function hireai_invoice_admin_page() {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('无权限访问。');
    }

    $invoice_id = isset($_GET['invoice']) ? absint($_GET['invoice']) : 0;
    if ($invoice_id) {
        hireai_invoice_admin_detail($invoice_id);
        return;
    }

    $statuses = hireai_invoice_statuses();
    $filter   = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
    if (!isset($statuses[$filter])) {
        $filter = '';
    }

    $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
    $args = [
        'post_type'      => 'hireai_invoice',
        'post_status'    => 'publish',
        'posts_per_page' => 30,
        'paged'          => $paged,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'lang'           => '',
    ];
    if ($filter !== '') {
        $args['meta_query'] = [[
            'key'   => 'invoice_status',
            'value' => $filter,
        ]];
    }
    $query = new WP_Query($args);

    echo '<div class="wrap">';
    echo '<h2 class="wp-heading-inline" style="font-size:23px;font-weight:400;line-height:1.3;margin:.67em 0;">发票申请</h2>';

    if (isset($_GET['updated'])) {
        echo '<div class="notice notice-success is-dismissible"><p>已保存并通知用户。</p></div>';
    }

    $tabs = ['' => '全部'] + array_map(static function ($row) {
        return $row['admin'];
    }, $statuses);
    echo '<ul class="subsubsub">';
    $tab_html = [];
    foreach ($tabs as $key => $label) {
        $url = hireai_invoice_admin_url($key === '' ? [] : ['status' => $key]);
        $current = $filter === $key ? ' class="current"' : '';
        $tab_html[] = '<li><a href="' . esc_url($url) . '"' . $current . '>' . esc_html($label) . '</a></li>';
    }
    echo implode(' | ', $tab_html); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo '</ul>';

    echo '<table class="widefat striped" style="margin-top:12px;">';
    echo '<thead><tr><th>ID</th><th>用户</th><th>公司</th><th>类型</th><th>订单</th><th>状态</th><th>时间</th><th>操作</th></tr></thead><tbody>';

    if (empty($query->posts)) {
        echo '<tr><td colspan="8">暂无发票申请。</td></tr>';
    }

    foreach ($query->posts as $post) {
        $user = get_userdata((int) $post->post_author);
        $status = (string) get_post_meta($post->ID, 'invoice_status', true);
        $order_id = absint(get_post_meta($post->ID, 'invoice_order_id', true));
        echo '<tr>';
        echo '<td>#' . esc_html((string) $post->ID) . '</td>';
        echo '<td>' . esc_html($user ? $user->user_login : '—') . '</td>';
        echo '<td>' . esc_html((string) get_post_meta($post->ID, 'invoice_company', true)) . '</td>';
        echo '<td>' . esc_html(hireai_invoice_type_label(get_post_meta($post->ID, 'invoice_type', true), false)) . '</td>';
        echo '<td>' . ($order_id ? '<a href="' . esc_url(admin_url('post.php?post=' . $order_id . '&action=edit')) . '">#' . esc_html((string) $order_id) . '</a>' : '—') . '</td>';
        echo '<td>' . esc_html(hireai_invoice_status_label($status, false)) . '</td>';
        echo '<td>' . esc_html(get_date_from_gmt($post->post_date_gmt, 'Y-m-d H:i')) . '</td>';
        echo '<td><a class="button button-small" href="' . esc_url(hireai_invoice_admin_url(['invoice' => $post->ID])) . '">查看</a></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';

    if ($query->max_num_pages > 1) {
        $links = paginate_links([
            'base'      => add_query_arg('paged', '%#%', hireai_invoice_admin_url($filter === '' ? [] : ['status' => $filter])),
            'format'    => '',
            'current'   => $paged,
            'total'     => (int) $query->max_num_pages,
            'prev_text' => '«',
            'next_text' => '»',
        ]);
        if ($links) {
            echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post($links) . '</div></div>';
        }
    }

    echo '</div>';
}

/**
 * 后台：单张申请详情 + 状态表单。
 */
function hireai_invoice_admin_detail($invoice_id) {
    $post = hireai_invoice_get($invoice_id);
    if (!$post) {
        echo '<div class="wrap"><h2 class="wp-heading-inline" style="font-size:23px;font-weight:400;line-height:1.3;margin:.67em 0;">发票申请</h2><p>未找到该申请。</p></div>';
        return;
    }

    $statuses = hireai_invoice_statuses();
    $status   = (string) get_post_meta($invoice_id, 'invoice_status', true);
    if (!isset($statuses[$status])) {
        $status = 'pending';
    }
    $user = get_userdata((int) $post->post_author);
    $order_id = absint(get_post_meta($invoice_id, 'invoice_order_id', true));
    $note = (string) get_post_meta($invoice_id, 'invoice_admin_note', true);

    $rows = [
        '申请编号' => '#' . $invoice_id,
        '提交时间' => get_date_from_gmt($post->post_date_gmt, 'Y-m-d H:i'),
        '用户'     => $user ? $user->user_login . '（' . $user->user_email . '）' : '—',
        '发票类型' => hireai_invoice_type_label(get_post_meta($invoice_id, 'invoice_type', true), false),
        '公司名称' => (string) get_post_meta($invoice_id, 'invoice_company', true),
        '税号'     => (string) get_post_meta($invoice_id, 'invoice_tax_id', true),
        '注册地址' => (string) get_post_meta($invoice_id, 'invoice_address', true),
        '注册电话' => (string) get_post_meta($invoice_id, 'invoice_phone', true),
        '开户银行' => (string) get_post_meta($invoice_id, 'invoice_bank', true),
        '银行账号' => (string) get_post_meta($invoice_id, 'invoice_account', true),
        '收票邮箱' => (string) get_post_meta($invoice_id, 'invoice_email', true),
        '关联订单' => $order_id ? '#' . $order_id : '—',
        '用户备注' => (string) get_post_meta($invoice_id, 'invoice_note', true),
    ];

    echo '<div class="wrap">';
    echo '<h2 class="wp-heading-inline" style="font-size:23px;font-weight:400;line-height:1.3;margin:.67em 0;">发票申请 #' . esc_html((string) $invoice_id) . '</h2>';
    echo '<p><a href="' . esc_url(hireai_invoice_admin_url()) . '">← 返回列表</a></p>';
    if (isset($_GET['updated'])) {
        echo '<div class="notice notice-success is-dismissible"><p>已保存并通知用户。</p></div>';
    }

    echo '<table class="widefat striped" style="max-width:760px;margin-bottom:24px;"><tbody>';
    foreach ($rows as $label => $value) {
        if ($value === '') {
            continue;
        }
        echo '<tr><th style="width:140px;">' . esc_html($label) . '</th><td>' . nl2br(esc_html($value)) . '</td></tr>';
    }
    echo '</tbody></table>';

    echo '<form method="post" action="' . esc_url(hireai_invoice_admin_url(['invoice' => $invoice_id])) . '" style="max-width:760px;">';
    wp_nonce_field('hireai_invoice_admin_' . $invoice_id, 'hireai_invoice_admin_nonce');
    echo '<input type="hidden" name="hireai_invoice_admin_action" value="save" />';
    echo '<input type="hidden" name="invoice_id" value="' . esc_attr((string) $invoice_id) . '" />';

    echo '<table class="form-table" role="presentation"><tbody>';
    echo '<tr><th scope="row"><label for="hireai-invoice-status">状态</label></th><td>';
    echo '<select id="hireai-invoice-status" name="invoice_status">';
    foreach ($statuses as $key => $row) {
        echo '<option value="' . esc_attr($key) . '"' . selected($key, $status, false) . '>' . esc_html($row['admin']) . '</option>';
    }
    echo '</select></td></tr>';

    echo '<tr><th scope="row"><label for="hireai-invoice-admin-note">开票备注</label></th><td>';
    echo '<textarea id="hireai-invoice-admin-note" name="invoice_admin_note" rows="4" class="large-text">' . esc_textarea($note) . '</textarea>';
    echo '<p class="description">保存为「已开票」或「已驳回」且状态发生变化时，会邮件通知用户。</p></td></tr>';
    echo '</tbody></table>';

    submit_button('保存', 'primary', 'submit', false);
    echo '</form>';
    echo '</div>';
}

// ===== 版权体系（v3.11.30）=====
/**
 * 解析版权与转载页 URL。
 * 只在页面已发布时返回链接，避免把 404 输出到全站。
 */
function hireai_copyright_license_url() {
    $page = get_page_by_path('copyright');
    if ($page instanceof WP_Post && $page->post_status === 'publish') {
        $url = get_permalink($page);
        if ($url) {
            return $url;
        }
    }

    $page = get_post(2967);
    if ($page instanceof WP_Post && $page->post_status === 'publish') {
        $url = get_permalink(2967);
        if ($url) {
            return $url;
        }
    }

    return '';
}

/**
 * 解析隐私政策页 URL。
 * 优先使用 /privacy/（page 3241），回退到旧的 /privacy-policy/ 页面。
 * 只返回已发布页面的 permalink；页面不存在或未发布时返回空字符串，
 * 由页脚继续走原有 footer_privacy_url 回退逻辑。
 */
function hireai_privacy_policy_url() {
    $current_lang = function_exists('hireai_current_lang') ? hireai_current_lang() : '';

    foreach (['privacy', 'privacy-policy'] as $slug) {
        $page = get_page_by_path($slug);
        if ($page instanceof WP_Post && $page->post_status === 'publish') {
            /* 多语言下跳过明确属于另一种语言的页面，英文站不回落到中文页。 */
            $page_lang = function_exists('hireai_polylang_post_language')
                ? hireai_polylang_post_language((int) $page->ID)
                : '';
            if ($page_lang !== '' && $current_lang !== '' && $page_lang !== $current_lang) {
                continue;
            }

            $url = get_permalink($page);
            if ($url) {
                return hireai_localized_url($url);
            }
        }
    }

    return '';
}

/**
 * 中文站单页 <head> 输出 <link rel="license">。
 */
function hireai_output_license_link() {
    static $done = false;
    if ($done || is_admin() || is_feed() || !is_singular()) {
        return;
    }
    if (hireai_lang_suffix() === '_en') {
        return;
    }

    $url = hireai_copyright_license_url();
    if ($url === '') {
        return;
    }

    $done = true;
    echo '<link rel="license" href="' . esc_url($url) . '">' . "\n";
}
add_action('wp_head', 'hireai_output_license_link', 5);

/**
 * RSS2 feed 版权字段。
 * 页面未发布时 license 指向 /zh/copyright/ 占位（字段保留，发布后自动切换为真实 permalink）。
 */
function hireai_rss_copyright_fields() {
    echo '<copyright>© ' . esc_html(date_i18n('Y')) . ' 聘AI（Hire AI People）。保留所有权利。</copyright>' . "\n";

    $url = hireai_copyright_license_url();
    if ($url === '') {
        $url = home_url('/zh/copyright/');
    }
    echo '<atom:link rel="license" href="' . esc_url($url) . '" />' . "\n";
}
add_action('rss2_head', 'hireai_rss_copyright_fields');
// ===== 版权体系结束（v3.11.30）=====

/* =========================================================================
 * v3.12.0 — 案例 & 洞察「按场景」筛选 / 数字员工场景入口
 *   - 场景固定 6 类，文案与 slug 由主题维护，不新建 taxonomy
 *   - 文章：case_scene（ACF checkbox 多选，中英共用；命中任一场景即出现）
 *   - 员工：employee_scene（ACF select，中英共用；留空时不猜，入口跳全部）
 * ========================================================================= */
if (!function_exists('hireai_case_scenes')) {
    /**
     * 固定场景清单。
     *
     * @return array<string, array{zh:string,en:string}>
     */
    function hireai_case_scenes() {
        return [
            'brand-marketing' => ['zh' => '品牌与营销', 'en' => 'Brand & Marketing'],
            'web-ecommerce'   => ['zh' => '网站与电商', 'en' => 'Web & E-commerce'],
            'visual-design'   => ['zh' => '视觉设计创意', 'en' => 'Visual & Creative'],
            'copy-video'      => ['zh' => '文案内容与视频', 'en' => 'Copy, Content & Video'],
            'pr-compliance'   => ['zh' => '公关与合规', 'en' => 'PR & Compliance'],
            'other'           => ['zh' => '其他', 'en' => 'Other'],
        ];
    }
}

if (!function_exists('hireai_case_scene_valid')) {
    function hireai_case_scene_valid($slug) {
        $slug = (string) $slug;
        if ($slug === '') {
            return false;
        }
        $scenes = hireai_case_scenes();
        return isset($scenes[$slug]);
    }
}

if (!function_exists('hireai_case_scene_label')) {
    function hireai_case_scene_label($slug, $lang = '') {
        $slug = (string) $slug;
        $scenes = hireai_case_scenes();
        if (!isset($scenes[$slug])) {
            return '';
        }
        if (!in_array($lang, ['zh', 'en'], true)) {
            $lang = function_exists('hireai_current_lang') ? hireai_current_lang() : 'zh';
        }
        $lang = ($lang === 'en') ? 'en' : 'zh';
        return (string) $scenes[$slug][$lang];
    }
}

if (!function_exists('hireai_case_scene_values')) {
    /**
     * 读取并归一化文章的 case_scene 值。
     * - v3.12.0+ ACF checkbox：数组，过滤空值
     * - v3.12.0 之前 select：字符串，包成单元素数组
     * - 其它类型：空数组
     *
     * @param int $post_id
     * @return string[]
     */
    function hireai_case_scene_values($post_id) {
        $post_id = (int) $post_id;
        if ($post_id <= 0) {
            return [];
        }
        $raw = get_post_meta($post_id, 'case_scene', true);
        if (is_string($raw)) {
            $raw = trim($raw);
            return ($raw === '') ? [] : [$raw];
        }
        if (!is_array($raw)) {
            return [];
        }
        $values = [];
        foreach ($raw as $value) {
            if (is_array($value) || is_object($value)) {
                continue;
            }
            $value = trim((string) $value);
            if ($value !== '') {
                $values[] = $value;
            }
        }
        return array_values(array_unique($values));
    }
}

if (!function_exists('hireai_case_scene_meta_query')) {
    /**
     * 构造「命中任一场景即出现」的 meta_query。
     * 新 checkbox 值存序列化数组，用带引号的 LIKE 精确匹配整个 slug，
     * 避免 visual-design 误命中 visual-design-2；历史单选纯字符串走 OR 等值分支。
     *
     * @param string $slug
     * @return array
     */
    function hireai_case_scene_meta_query($slug) {
        $slug = sanitize_key((string) $slug);
        if ($slug === '') {
            return [];
        }
        return [
            'relation' => 'OR',
            [
                'key'     => 'case_scene',
                'value'   => '"' . $slug . '"',
                'compare' => 'LIKE',
            ],
            [
                'key'     => 'case_scene',
                'value'   => $slug,
                'compare' => '=',
            ],
        ];
    }
}

if (!function_exists('hireai_cases_insights_page_url')) {
    function hireai_cases_insights_page_url($lang = '') {
        /* 真实页面 slug 是 cases-insights，英文物理页是 cases-insights-2；
         * 用模板解析当前语言规范页再交给 hireai_localized_url() 做翻译，
         * 避免写死 slug 导致英文/中文互跳 404。 */
        $page_id = function_exists('hireai_custom_template_canonical_id')
            ? (int) hireai_custom_template_canonical_id('page-cases-insights.php')
            : 0;
        $url = '';
        if ($page_id > 0) {
            $permalink = get_permalink($page_id);
            if (is_string($permalink) && $permalink !== '') {
                $url = $permalink;
            }
        }
        if ($url === '') {
            $url = home_url('/cases-insights/');
        }
        if (function_exists('hireai_localized_url')) {
            $url = hireai_localized_url($url, $lang);
        }
        return $url;
    }
}

if (!function_exists('hireai_case_scene_link')) {
    function hireai_case_scene_link($scene, $lang = '') {
        $scene = sanitize_key((string) $scene);
        $base  = hireai_cases_insights_page_url($lang);
        if (!hireai_case_scene_valid($scene)) {
            return $base;
        }
        return add_query_arg('scene', $scene, $base);
    }
}

if (!function_exists('hireai_employee_scene_from_text')) {
    /**
     * 历史关键词初判函数，仅保留供旧代码兼容，不再参与前台入口判断。
     * v3.12.0 修订：Sasha 要求员工场景不猜，留空即跳全部案例&洞察。
     */
    function hireai_employee_scene_from_text($text) {
        $text = (string) $text;
        if ($text === '') {
            return 'other';
        }
        $lower = function_exists('mb_strtolower') ? mb_strtolower($text) : strtolower($text);

        $names = [
            'visual-design' => ['灵韵', '宁灵', 'lyra', 'lynne'],
            'brand-marketing' => ['韦特', 'victor'],
            'copy-video' => ['泰拉', 'tara'],
            'pr-compliance' => ['安然', 'ann'],
            'web-ecommerce' => ['程杰', 'jay'],
        ];
        foreach ($names as $scene => $tokens) {
            foreach ($tokens as $token) {
                if (preg_match('/^[a-z]+$/', $token)) {
                    if (preg_match('/\b' . preg_quote($token, '/') . '\b/i', $lower)) {
                        return $scene;
                    }
                } elseif (strpos($text, $token) !== false) {
                    return $scene;
                }
            }
        }

        $keywords = [
            'visual-design' => ['视觉', '设计', 'creative', 'visual', 'design', '美术', '影像'],
            'brand-marketing' => ['营销', '品牌', 'marketing', 'brand', '增长', 'growth', '广告', 'advertising'],
            'copy-video' => ['视频', '文案', 'video', 'copy', 'content', '内容', '剪辑', '脚本'],
            'pr-compliance' => ['公关', '合规', 'public relations', 'compliance', '法务', 'legal', '审计'],
            'web-ecommerce' => ['网站', '电商', 'ecommerce', 'e-commerce', 'web', '互联网', '商城', '建站', '开发', 'development'],
        ];
        foreach ($keywords as $scene => $tokens) {
            foreach ($tokens as $token) {
                if (strpos($lower, $token) !== false) {
                    return $scene;
                }
            }
        }

        return 'other';
    }
}

if (!function_exists('hireai_employee_scene')) {
    function hireai_employee_scene($post_id = 0) {
        $post_id = (int) $post_id;
        if ($post_id <= 0) {
            return '';
        }
        $saved = get_post_meta($post_id, 'employee_scene', true);
        if (is_string($saved)) {
            $saved = trim($saved);
            if (hireai_case_scene_valid($saved)) {
                return $saved;
            }
        }
        /* v3.12.0 修订：Sasha 要求不猜，字段留空就返回空。 */
        return '';
    }
}

if (!function_exists('hireai_employee_scene_by_url')) {
    function hireai_employee_scene_by_url($url, $title = '') {
        $url = trim((string) $url);
        $post_id = 0;
        if ($url !== '' && function_exists('hireai_url_without_language_prefix') && function_exists('hireai_url_to_post_id')) {
            $segments = hireai_url_without_language_prefix($url);
            $post_id  = (int) hireai_url_to_post_id($url, $segments);
        }
        if ($post_id > 0 && get_post_type($post_id) === 'post') {
            return hireai_employee_scene($post_id);
        }
        /* v3.12.0 修订：无法解析到员工 post 时也不按标题猜，留空即跳全部案例&洞察。 */
        return '';
    }
}

if (!function_exists('hireai_employee_scene_link')) {
    function hireai_employee_scene_link($post_id = 0, $lang = '') {
        $scene = hireai_employee_scene($post_id);
        /* 场景为空时 hireai_case_scene_link() 返回案例页基础 URL，不带 ?scene=。 */
        return hireai_case_scene_link($scene, $lang);
    }
}

if (!function_exists('hireai_employee_product_tag_slug')) {
    /**
     * 把数字员工详情页的 slug / 标题映射到商品 product_tag slug。
     *
     * 优先读取显式 meta（employee_product_tag / employee_product_tag_slug），
     * 其次匹配现有 5 个员工标签；均未命中时，只有 slug 本身已是 product_tag 才返回。
     */
    function hireai_employee_product_tag_slug($post_id = 0, $slug = '', $name = '') {
        $post_id = (int) $post_id;
        if ($post_id > 0) {
            if ($slug === '') {
                $slug = (string) get_post_field('post_name', $post_id);
            }
            if ($name === '') {
                $name = (string) get_the_title($post_id);
            }
        }

        $slug = strtolower(trim((string) $slug));
        $slug = (string) preg_replace('/^employee[-_]/', '', $slug);
        $slug = str_replace('_', '-', $slug);

        if ($post_id > 0) {
            foreach (['employee_product_tag', 'employee_product_tag_slug'] as $meta_key) {
                $meta = get_post_meta($post_id, $meta_key, true);
                if (is_string($meta) && trim($meta) !== '') {
                    return sanitize_key($meta);
                }
            }
        }

        $map = [
            'ning-ling-lynne' => ['ning-ling-lynne', 'ling-yun-lyra', 'ning-ling', 'ling-yun', 'lynne', 'lyra', '宁灵', '灵韵'],
            'wei-te-victor'   => ['wei-te-victor', 'wei-te', 'victor', '韦特'],
            'tai-la-tara'     => ['tai-la-tara', 'tai-la', 'tara', '泰拉'],
            'an-ran-ann'      => ['an-ran-ann', 'an-ran', 'ann', '安然'],
            'cheng-jie-jay'   => ['cheng-jie-jay', 'cheng-jie', 'jay', '程杰'],
        ];

        if ($slug !== '') {
            foreach ($map as $tag_slug => $aliases) {
                if (in_array($slug, $aliases, true)) {
                    return $tag_slug;
                }
            }

            $slug_tokens = preg_split('/[^a-z0-9]+/', $slug, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($map as $tag_slug => $aliases) {
                foreach ($aliases as $alias) {
                    if (preg_match('/^[a-z0-9]+$/', $alias) && in_array($alias, (array) $slug_tokens, true)) {
                        return $tag_slug;
                    }
                }
            }
        }

        $name = strtolower(trim((string) $name));
        if ($name !== '') {
            foreach ($map as $tag_slug => $aliases) {
                foreach ($aliases as $alias) {
                    $alias = strtolower($alias);
                    if ($alias === '') {
                        continue;
                    }
                    if (preg_match('/^[a-z0-9]+$/', $alias)) {
                        if (preg_match('/\b' . preg_quote($alias, '/') . '\b/i', $name)) {
                            return $tag_slug;
                        }
                    } elseif (strpos($name, $alias) !== false) {
                        return $tag_slug;
                    }
                }
            }
        }

        if ($slug !== '' && get_term_by('slug', $slug, 'product_tag') instanceof WP_Term) {
            return sanitize_key($slug);
        }
        return '';
    }
}

if (!function_exists('hireai_employee_solutions_url')) {
    /**
     * 员工商品集合页：有商品标签且 count > 0 才带 solution_tag，否则回商品总页。
     */
    function hireai_employee_solutions_url($tag_slug, $lang = '') {
        $tag_slug = sanitize_key((string) $tag_slug);
        $url = home_url('/ai-solutions/');
        if ($tag_slug !== '') {
            $term = get_term_by('slug', $tag_slug, 'product_tag');
            if ($term instanceof WP_Term && (int) $term->count > 0) {
                $url = add_query_arg('solution_tag', $tag_slug, $url);
            }
        }
        return function_exists('hireai_localized_url') ? hireai_localized_url($url, $lang) : $url;
    }
}

if (!function_exists('hireai_employee_cases_url')) {
    /**
     * 员工案例集合页：先找 post_tag，再找 category 中 slug 等于员工标签的 term。
     * 案例页当前只支持 ?scene=（且必须是固定场景 slug）；其它 term 不带参数，
     * 避免拼出无效筛选。无 term 时回案例总页。
     */
    function hireai_employee_cases_url($tag_slug, $lang = '') {
        $tag_slug = sanitize_key((string) $tag_slug);
        $base = function_exists('hireai_cases_insights_page_url')
            ? hireai_cases_insights_page_url($lang)
            : home_url('/cases-insights/');
        if ($tag_slug === '') {
            return $base;
        }

        $term = get_term_by('slug', $tag_slug, 'post_tag');
        if (!$term instanceof WP_Term || (int) $term->count <= 0) {
            $term = get_term_by('slug', $tag_slug, 'category');
        }
        if (!$term instanceof WP_Term || (int) $term->count <= 0) {
            return $base;
        }

        if (function_exists('hireai_case_scene_valid') && hireai_case_scene_valid($term->slug)) {
            return add_query_arg('scene', $term->slug, $base);
        }
        return $base;
    }
}

if (!function_exists('hireai_case_scene_counts')) {
    /**
     * 统计有 case_scene 的文章数量（多选值各计一次，只用于下拉动态生成）。
     *
     * @return array<string,int>
     */
    function hireai_case_scene_counts() {
        $counts = [];
        foreach (array_keys(hireai_case_scenes()) as $scene) {
            $counts[$scene] = 0;
        }

        $terms = [];
        if (function_exists('hireai_cases_insights_terms')) {
            $terms = array_merge(
                hireai_cases_insights_terms('cases'),
                hireai_cases_insights_terms('insights')
            );
        }
        $terms = array_values(array_unique(array_filter(array_map('strval', $terms))));
        if (empty($terms) || !post_type_exists('post')) {
            return $counts;
        }

        $ids = get_posts([
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'orderby'        => 'none',
            'tax_query'      => [[
                'taxonomy' => 'category',
                'field'    => 'slug',
                'terms'    => $terms,
                'operator' => 'IN',
            ]],
        ]);

        foreach ((array) $ids as $id) {
            foreach (hireai_case_scene_values((int) $id) as $scene) {
                if (isset($counts[$scene])) {
                    $counts[$scene]++;
                }
            }
        }
        return $counts;
    }
}

if (!function_exists('hireai_v312_scene_seed_v1')) {
    /**
     * 一次性迁移（v3.12.0 修订：已废弃，不再写入员工场景）。
     *
     * v3.12.0 修订：Sasha 要求不猜，留空即跳全部。
     * 本函数不再读取关键词、不再写入 employee_scene；仅把历史 option 标记为
     * deprecated，已有 employee_scene 值（含人工填写）原样保留。
     */
    function hireai_v312_scene_seed_v1() {
        /* v3.12.0 修订：Sasha 要求不猜，留空即跳全部。 */
        $state = get_option('hireai_v312_scene_seed_v1', null);
        if ($state === null || $state === false || $state === 'deprecated') {
            return;
        }
        update_option('hireai_v312_scene_seed_v1', 'deprecated', false);
        error_log('[hireai v312 scene seed] deprecated: existing employee_scene values kept untouched.');
    }
}
add_action('init', 'hireai_v312_scene_seed_v1', 21);

if (!function_exists('hireai_v312_cta_sync_v1')) {
    /**
     * 一次性：把 AI 数字员工页 / FAQ 页 CTA 的旧默认文案同步到双按钮新默认。
     * 只覆盖空值或精确旧默认；自定义文案跳过并记录 error_log。
     */
    function hireai_v312_cta_sync_v1() {
        if (get_option('hireai_v312_cta_sync_v1')) {
            return;
        }
        try {
            /* 旧默认值清单里允许嵌套数组（如 ['联系我们', $old_start_zh]），
             * 先递归摊平再比较；否则 in_array(..., true) 对数组元素永不命中。 */
            $flatten = static function ($values) use (&$flatten) {
                $out = [];
                foreach ((array) $values as $value) {
                    if (is_array($value)) {
                        $out = array_merge($out, $flatten($value));
                    } else {
                        $out[] = (string) $value;
                    }
                }
                return $out;
            };
            $set_if = static function ($post_id, $key, $new_value, array $old_values) use ($flatten) {
                $current = get_post_meta($post_id, $key, true);
                if (is_array($current) || is_object($current)) {
                    error_log('[hireai v312 cta sync] skip non-scalar #' . $post_id . ' ' . $key);
                    return false;
                }
                $old_values = $flatten($old_values);
                if ((string) $current === '' || in_array((string) $current, $old_values, true)) {
                    update_post_meta($post_id, $key, $new_value);
                    return true;
                }
                error_log('[hireai v312 cta sync] skip custom #' . $post_id . ' ' . $key . '=' . $current);
                return false;
            };

            $old_start_zh  = ['开启旅程', '开启提效旅程'];
            $old_start_en  = ['Start The Journey', 'Start the Journey'];
            $old_book_zh   = ['下载品牌手册', '预约咨询'];
            $old_book_en   = ['Download Brand Book', 'Book Consultation'];
            $contact_url_variants = ['/contact/', '/zh/contact/', '/en/contact/', home_url('/contact/')];
            $old_cases_url = array_merge(['', '/case-insights/', '/case-insights'], $contact_url_variants);
            $old_cta_url   = array_merge([''], $contact_url_variants);

            $maps = [
                'page-ai-employees.php' => [
                    'employees_cta_primary_label_zh'   => ['联系我们', $old_start_zh],
                    'employees_cta_primary_label_en'   => ['Contact Us', $old_start_en],
                    'employees_cta_primary_url_zh'     => ['/contact/', $old_cta_url],
                    'employees_cta_primary_url_en'     => ['/contact/', $old_cta_url],
                    'employees_cta_secondary_label_zh' => ['为什么合作聘AI', $old_book_zh],
                    'employees_cta_secondary_label_en' => ['Why HireAIPeople', $old_book_en],
                    'employees_cta_secondary_url_zh'   => ['/faq/#why-hireai', $old_cases_url],
                    'employees_cta_secondary_url_en'   => ['/faq/#why-hireai', $old_cases_url],
                ],
                'page-faq.php' => [
                    'cta_btn_label_zh'  => ['联系我们', $old_start_zh],
                    'cta_btn_label_en'  => ['Contact Us', $old_start_en],
                    'cta_btn_url_zh'    => ['/contact/', $old_cta_url],
                    'cta_btn_url_en'    => ['/contact/', $old_cta_url],
                    'cta_link_label_zh' => ['为什么合作聘AI', $old_book_zh],
                    'cta_link_label_en' => ['Why HireAIPeople', $old_book_en],
                    'cta_link_url_zh'   => ['/faq/#why-hireai', $old_cases_url],
                    'cta_link_url_en'   => ['/faq/#why-hireai', $old_cases_url],
                ],
            ];

            /* 首页底部 CTA 同样承载「开启提效旅程」旧主按钮；
             * 首页字段由 group_front_page_v375 注册为 _zh / _en 双语 meta。 */
            $front_id = (int) get_option('page_on_front');
            if ($front_id > 0) {
                $front_fields = [
                    'fp_cta_button_label_zh'           => ['联系我们', $old_start_zh],
                    'fp_cta_button_label_en'           => ['Contact Us', $old_start_en],
                    'fp_cta_button_url_zh'             => ['/contact/', '/zh/contact/', '/en/contact/', '', home_url('/contact/')],
                    'fp_cta_button_url_en'             => ['/contact/', '/zh/contact/', '/en/contact/', '', home_url('/contact/')],
                    'fp_cta_secondary_button_label_zh' => ['为什么合作聘AI', $old_book_zh],
                    'fp_cta_secondary_button_label_en' => ['Why HireAIPeople', $old_book_en],
                    'fp_cta_secondary_button_url_zh'   => ['/faq/#why-hireai', '/contact/', '/zh/contact/', '/en/contact/', '', home_url('/contact/')],
                    'fp_cta_secondary_button_url_en'   => ['/faq/#why-hireai', '/contact/', '/zh/contact/', '/en/contact/', '', home_url('/contact/')],
                ];
                foreach ($front_fields as $key => $payload) {
                    $set_if($front_id, $key, $payload[0], (array) $payload[1]);
                }
            }

            foreach ($maps as $template => $fields) {
                $pages = get_posts([
                    'post_type'      => 'page',
                    'post_status'    => 'any',
                    'posts_per_page' => -1,
                    'fields'         => 'ids',
                    'meta_key'       => '_wp_page_template',
                    'meta_value'     => $template,
                ]);
                foreach ((array) $pages as $page_id) {
                    foreach ($fields as $key => $payload) {
                        $set_if((int) $page_id, $key, $payload[0], (array) $payload[1]);
                    }
                }
            }

            update_option('hireai_v312_cta_sync_v1', 1, false);
        } catch (Throwable $e) {
            error_log('[hireai v312 cta sync] failed: ' . $e->getMessage());
        }
    }
}
add_action('init', 'hireai_v312_cta_sync_v1', 22);

/* =========================================================================
 * v3.12.0 — 文章列表「场景」列 + 场景筛选（后台人工标注/核对）
 *   - 列只出现在 post 列表，跟随 Polylang 当前后台语言显示中/英文
 *   - 只有挂了 cases/insights 相关分类的文章才渲染内容，其他文章留空
 *   - 筛选「未标注」兼容 ACF 可能保存的空字符串 / 空数组序列化值
 * ========================================================================= */
if (!function_exists('hireai_admin_scene_ui_lang')) {
    function hireai_admin_scene_ui_lang() {
        if (function_exists('pll_current_language')) {
            $lang = strtolower((string) pll_current_language('slug'));
            if (in_array($lang, ['zh', 'en'], true)) {
                return $lang;
            }
        }
        $locale = function_exists('get_user_locale') ? get_user_locale() : get_locale();
        return stripos((string) $locale, 'en') === 0 ? 'en' : 'zh';
    }
}

if (!function_exists('hireai_admin_post_is_cases_insights')) {
    /**
     * 与 save_post 缓存白名单保持同一套 cases/insights 分类识别规则。
     *
     * @param int $post_id
     * @return bool
     */
    function hireai_admin_post_is_cases_insights($post_id) {
        $post_id = (int) $post_id;
        if ($post_id <= 0 || get_post_type($post_id) !== 'post') {
            return false;
        }
        $slugs = wp_get_post_terms($post_id, 'category', ['fields' => 'slugs']);
        if (is_wp_error($slugs)) {
            return false;
        }
        $exact = ['cases', '案例', 'insights', '洞察', 'cases-en', 'insights-en'];
        foreach ((array) $slugs as $slug) {
            $slug = strtolower((string) $slug);
            if ($slug === '') {
                continue;
            }
            if (in_array($slug, $exact, true)
                || strpos($slug, 'cases-') === 0
                || strpos($slug, 'insights-') === 0) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('hireai_admin_scene_column_title')) {
    function hireai_admin_scene_column_title() {
        return hireai_admin_scene_ui_lang() === 'en' ? 'Scenes' : '场景';
    }
}

if (!function_exists('hireai_admin_add_scene_column')) {
    function hireai_admin_add_scene_column($columns, $post_type) {
        if ($post_type !== 'post' || !is_array($columns)) {
            return $columns;
        }
        $new_columns = [];
        foreach ($columns as $key => $label) {
            $new_columns[$key] = $label;
            if ($key === 'categories') {
                $new_columns['hireai_case_scene'] = hireai_admin_scene_column_title();
            }
        }
        if (!isset($new_columns['hireai_case_scene'])) {
            $new_columns['hireai_case_scene'] = hireai_admin_scene_column_title();
        }
        return $new_columns;
    }
}
add_filter('manage_posts_columns', 'hireai_admin_add_scene_column', 10, 2);

if (!function_exists('hireai_admin_render_scene_column')) {
    function hireai_admin_render_scene_column($column, $post_id) {
        if ($column !== 'hireai_case_scene') {
            return;
        }
        if (!hireai_admin_post_is_cases_insights($post_id)) {
            return;
        }
        $lang   = hireai_admin_scene_ui_lang();
        $labels = [];
        foreach (hireai_case_scene_values($post_id) as $scene) {
            $label = hireai_case_scene_label($scene, $lang);
            if ($label !== '') {
                $labels[] = $label;
            }
        }
        if (!empty($labels)) {
            echo esc_html(implode($lang === 'en' ? ', ' : '、', $labels));
            return;
        }
        $edit_url = get_edit_post_link($post_id);
        echo '<span style="color:#8c8f94">—</span>';
        if ($edit_url) {
            echo ' <a href="' . esc_url($edit_url) . '" style="font-size:12px">标注</a>';
        }
    }
}
add_action('manage_posts_custom_column', 'hireai_admin_render_scene_column', 10, 2);

if (!function_exists('hireai_case_home_admin_columns')) {
    /**
     * Add the homepage visibility / order columns right after the title.
     *
     * @param array  $columns   Existing columns.
     * @param string $post_type Current post type.
     * @return array
     */
    function hireai_case_home_admin_columns($columns, $post_type) {
        if ($post_type !== 'post' || !is_array($columns)) {
            return $columns;
        }

        $new = [];
        foreach ($columns as $key => $label) {
            $new[$key] = $label;
            if ($key === 'title') {
                $new['hireai_case_on_home']    = '首页';
                $new['hireai_case_home_order'] = '排序';
            }
        }
        if (!isset($new['hireai_case_on_home'])) {
            $new['hireai_case_on_home']    = '首页';
            $new['hireai_case_home_order'] = '排序';
        }

        return $new;
    }
}
add_filter('manage_posts_columns', 'hireai_case_home_admin_columns', 12, 2);

if (!function_exists('hireai_case_home_admin_column_value')) {
    /**
     * Render the homepage visibility / order column values.
     *
     * @param string $column  Column key.
     * @param int    $post_id Post ID.
     * @return void
     */
    function hireai_case_home_admin_column_value($column, $post_id) {
        if ($column === 'hireai_case_on_home') {
            $on_home = (string) get_post_meta((int) $post_id, 'case_on_home', true);
            if ($on_home === '1' || $on_home === 'true') {
                echo '✅';
            } else {
                echo '<span style="color:#8c8f94">—</span>';
            }
            return;
        }

        if ($column === 'hireai_case_home_order') {
            $order = get_post_meta((int) $post_id, 'case_home_order', true);
            if ($order === '' || $order === null || $order === false) {
                echo '<span style="color:#8c8f94">—</span>';
                return;
            }
            echo esc_html((string) (int) $order);
        }
    }
}
add_action('manage_posts_custom_column', 'hireai_case_home_admin_column_value', 10, 2);

if (!function_exists('hireai_admin_scene_filter_dropdown')) {
    function hireai_admin_scene_filter_dropdown($post_type, $which = '') {
        if ($post_type !== 'post' || !current_user_can('edit_posts')) {
            return;
        }
        $lang     = hireai_admin_scene_ui_lang();
        $selected = isset($_GET['hireai_case_scene'])
            ? sanitize_key(wp_unslash($_GET['hireai_case_scene']))
            : '';
        $all_label  = $lang === 'en' ? 'All Scenes' : '全部场景';
        $none_label = $lang === 'en' ? 'Untagged' : '未标注';
        echo '<select name="hireai_case_scene" id="hireai-case-scene-filter">';
        echo '<option value="">' . esc_html($all_label) . '</option>';
        foreach (hireai_case_scenes() as $slug => $labels) {
            echo '<option value="' . esc_attr($slug) . '"' . selected($selected, $slug, false) . '>'
                . esc_html($labels[$lang]) . '</option>';
        }
        echo '<option value="__none__"' . selected($selected, '__none__', false) . '>'
            . esc_html($none_label) . '</option>';
        echo '</select>';
    }
}
add_action('restrict_manage_posts', 'hireai_admin_scene_filter_dropdown', 10, 2);

if (!function_exists('hireai_admin_scene_filter_query')) {
    function hireai_admin_scene_filter_query($query) {
        if (!is_admin() || !($query instanceof WP_Query) || !$query->is_main_query()) {
            return;
        }
        if (!isset($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'edit.php') {
            return;
        }
        $post_type = $query->get('post_type');
        if ($post_type !== '' && $post_type !== 'post') {
            return;
        }
        if (!isset($_GET['hireai_case_scene'])) {
            return;
        }
        $filter = sanitize_key(wp_unslash($_GET['hireai_case_scene']));
        if ($filter === '') {
            return;
        }

        if ($filter === '__none__') {
            $scene_query = [
                'relation' => 'OR',
                [
                    'key'     => 'case_scene',
                    'compare' => 'NOT EXISTS',
                ],
                [
                    'key'     => 'case_scene',
                    'value'   => '',
                    'compare' => '=',
                ],
                [
                    'key'     => 'case_scene',
                    'value'   => 'a:0:{}',
                    'compare' => '=',
                ],
            ];
        } elseif (hireai_case_scene_valid($filter)) {
            $scene_query = hireai_case_scene_meta_query($filter);
        } else {
            return;
        }
        if (empty($scene_query)) {
            return;
        }

        $existing = $query->get('meta_query');
        if (!is_array($existing) || empty($existing)) {
            $query->set('meta_query', $scene_query);
        } else {
            $query->set('meta_query', [
                'relation' => 'AND',
                $existing,
                $scene_query,
            ]);
        }
    }
}
add_action('parse_query', 'hireai_admin_scene_filter_query');

/* === v3.14.6 FAQ home dedupe begin === */
/* =========================================================================
 * v3.14.6 — 一次性清理 home 组 FAQ 重复文章（只 trash，不永久删除）
 *
 * v3.14.2 的首页 FAQ 种子在多个 PHP-FPM worker 并发时重复插入文章。
 * 数据层已在 v3.14.3 回退，但数据库中的历史重复行仍在。
 *
 * 作用范围严格限定在 faq_group 属于 home 组的已发布文章：
 *   1) 与组外任一已发布 FAQ 文章「标题 + 正文」相同 → 组外真条目的副本，删除
 *   2) 与同组另一篇 home 文章「标题 + 正文」相同 → 保留 ID 最小的一篇，其余删除
 *
 * 删除方式统一为 wp_trash_post()，可从后台回收站恢复。成功后写入 option
 * hireai_faq_home_dedupe_v3146，失败则写 1 小时 transient 冷却后重试。
 * ========================================================================= */

if (!function_exists('hireai_faq_home_dedupe_normalize_post')) {
    /**
     * Build a comparison key from a post title + body.
     *
     * HTML tags, entities and all whitespace are removed first so formatting
     * differences between seeded copies do not hide a duplicate.
     *
     * @param WP_Post $post Post object.
     * @return string
     */
    function hireai_faq_home_dedupe_normalize_post($post) {
        $title   = isset($post->post_title) ? (string) $post->post_title : '';
        $content = isset($post->post_content) ? (string) $post->post_content : '';

        $title   = wp_strip_all_tags($title);
        $content = wp_strip_all_tags($content);
        $title   = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $title   = preg_replace('/[\s\x{00A0}\x{3000}]+/u', '', $title);
        $content = preg_replace('/[\s\x{00A0}\x{3000}]+/u', '', $content);

        return md5((string) $title . '|' . (string) $content);
    }
}

if (!function_exists('hireai_faq_home_dedupe_get_terms')) {
    /**
     * Return every faq_group term without Polylang language filtering.
     *
     * @return WP_Term[]|WP_Error
     */
    function hireai_faq_home_dedupe_get_terms() {
        if (!taxonomy_exists('faq_group')) {
            return new WP_Error('hireai_faq_home_dedupe_no_taxonomy', 'faq_group taxonomy is not registered.');
        }

        $terms = get_terms([
            'taxonomy'   => 'faq_group',
            'hide_empty' => false,
            'lang'       => '',
        ]);

        return is_wp_error($terms) ? $terms : (array) $terms;
    }
}

if (!function_exists('hireai_faq_home_dedupe_is_home_term')) {
    /**
     * Whether a term is the homepage-only FAQ group.
     *
     * @param WP_Term $term Term object.
     * @return bool
     */
    function hireai_faq_home_dedupe_is_home_term($term) {
        if (!is_object($term) || empty($term->term_id)) {
            return false;
        }

        $group_key  = strtolower(trim((string) get_term_meta((int) $term->term_id, 'faq_group_key', true)));
        $group_slug = strtolower(trim((string) ($term->slug ?? '')));

        return ('home' === $group_key || in_array($group_slug, ['home', 'home-zh', 'home-en'], true));
    }
}

if (!function_exists('hireai_faq_home_dedupe_query_posts')) {
    /**
     * Fetch every published post attached to the given faq_group terms.
     *
     * `lang => ''` keeps Polylang from restricting the query to the current
     * admin language, so zh and en home groups are handled together.
     *
     * @param int[] $term_ids faq_group term IDs.
     * @return WP_Post[]|WP_Error
     */
    function hireai_faq_home_dedupe_query_posts($term_ids) {
        $term_ids = array_values(array_filter(array_map('intval', (array) $term_ids)));
        if (empty($term_ids)) {
            return [];
        }

        $posts = get_posts([
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => -1,
            'orderby'             => 'ID',
            'order'               => 'ASC',
            'lang'                => '',
            'ignore_sticky_posts' => true,
            'no_found_rows'       => true,
            'tax_query'           => [[
                'taxonomy'         => 'faq_group',
                'field'            => 'term_id',
                'terms'            => $term_ids,
                'operator'         => 'IN',
                'include_children' => false,
            ]],
        ]);

        if (!is_array($posts)) {
            return new WP_Error('hireai_faq_home_dedupe_query_failed', 'FAQ posts query failed.');
        }

        return $posts;
    }
}

if (!function_exists('hireai_faq_home_dedupe_defer')) {
    /**
     * Record a failed attempt and retry after the cooldown.
     *
     * @param string $reason Diagnostic message.
     * @return void
     */
    function hireai_faq_home_dedupe_defer($reason) {
        set_transient('hireai_faq_home_dedupe_cooldown_v3146', 1, HOUR_IN_SECONDS);
        error_log('[hireai faq home dedupe] deferred: ' . (string) $reason);
    }
}

if (!function_exists('hireai_faq_home_dedupe_run')) {
    /**
     * One-time, idempotent cleanup of duplicate homepage FAQ posts.
     *
     * @return void
     */
    function hireai_faq_home_dedupe_run() {
        if (false !== get_option('hireai_faq_home_dedupe_v3146', false)) {
            return;
        }
        if (get_transient('hireai_faq_home_dedupe_cooldown_v3146')) {
            return;
        }

        $terms = hireai_faq_home_dedupe_get_terms();
        if (is_wp_error($terms)) {
            hireai_faq_home_dedupe_defer($terms->get_error_message());
            return;
        }

        $home_term_ids    = [];
        $outside_term_ids = [];
        foreach ($terms as $term) {
            $term_id = (int) ($term->term_id ?? 0);
            if ($term_id <= 0) {
                continue;
            }
            if (hireai_faq_home_dedupe_is_home_term($term)) {
                $home_term_ids[] = $term_id;
            } else {
                $outside_term_ids[] = $term_id;
            }
        }

        /* No home group at all: nothing to clean up, keep the term data intact. */
        if (empty($home_term_ids)) {
            update_option('hireai_faq_home_dedupe_v3146', time(), false);
            error_log('[hireai faq home dedupe] complete: no home faq_group terms, nothing to do');
            return;
        }

        $home_posts = hireai_faq_home_dedupe_query_posts($home_term_ids);
        if (is_wp_error($home_posts)) {
            hireai_faq_home_dedupe_defer($home_posts->get_error_message());
            return;
        }

        $outside_posts = [];
        if (!empty($outside_term_ids)) {
            $outside_posts = hireai_faq_home_dedupe_query_posts($outside_term_ids);
            if (is_wp_error($outside_posts)) {
                hireai_faq_home_dedupe_defer($outside_posts->get_error_message());
                return;
            }
        }

        $outside_keys = [];
        foreach ($outside_posts as $outside_post) {
            $outside_keys[hireai_faq_home_dedupe_normalize_post($outside_post)] = true;
        }

        usort($home_posts, static function ($left, $right) {
            return ((int) $left->ID) <=> ((int) $right->ID);
        });

        $kept_home_keys = [];
        $trashed        = 0;
        $failed         = false;

        foreach ($home_posts as $home_post) {
            $post_id = (int) $home_post->ID;

            /* Never touch a post that also belongs to a normal FAQ group. */
            $post_terms = wp_get_object_terms($post_id, 'faq_group', ['fields' => 'ids']);
            if (is_wp_error($post_terms)) {
                $failed = true;
                error_log('[hireai faq home dedupe] failed to read terms for post=' . $post_id);
                continue;
            }

            $overlap = array_intersect(array_map('intval', (array) $post_terms), $outside_term_ids);
            if (!empty($overlap)) {
                continue;
            }

            $key = hireai_faq_home_dedupe_normalize_post($home_post);

            $duplicate_outside = isset($outside_keys[$key]);
            $duplicate_home    = isset($kept_home_keys[$key]);

            /* First home copy of a unique entry is kept; the smallest ID wins. */
            if (!$duplicate_outside && !$duplicate_home) {
                $kept_home_keys[$key] = $post_id;
                continue;
            }

            if (!wp_trash_post($post_id)) {
                $failed = true;
                error_log('[hireai faq home dedupe] failed to trash post=' . $post_id);
                continue;
            }

            $trashed++;
            error_log(sprintf(
                '[hireai faq home dedupe] trashed post=%d title=%s',
                $post_id,
                (string) $home_post->post_title
            ));
        }

        if ($failed) {
            hireai_faq_home_dedupe_defer('one or more posts could not be trashed');
            return;
        }

        update_option('hireai_faq_home_dedupe_v3146', time(), false);
        error_log(sprintf(
            '[hireai faq home dedupe] complete: home_posts=%d trashed=%d',
            count($home_posts),
            $trashed
        ));
    }
}

add_action('admin_init', 'hireai_faq_home_dedupe_run', 30);
/* === v3.14.6 FAQ home dedupe end === */

/* === v3.14.14 homepage cases content start === */
/**
 * One-time homepage case migration: replace the placeholder cards with the
 * three real cases in both languages. Guarded by option hireai_home_cases_v1.
 */
function hireai_home_cases_content_v1() {
    if (get_option('hireai_home_cases_v1')) {
        return;
    }
    if (get_transient('hireai_home_cases_retry')) {
        return;
    }

    $report = [
        'zh_page_id' => 0,
        'en_page_id' => 0,
        'zh_updated' => false,
        'en_updated' => false,
    ];

    try {
        if (!function_exists('update_field') || !function_exists('get_field')) {
            throw new RuntimeException('ACF is unavailable');
        }

        $zh_page_id = (int) get_option('page_on_front');
        if ($zh_page_id <= 0) {
            $zh_page_id = 678;
        }
        $zh_page = get_post($zh_page_id);
        if (!($zh_page instanceof WP_Post) || get_post_meta($zh_page_id, '_wp_page_template', true) !== 'front-page.php') {
            $zh_page_id = 678;
            $zh_page = get_post($zh_page_id);
        }
        if (!($zh_page instanceof WP_Post) || get_post_meta($zh_page_id, '_wp_page_template', true) !== 'front-page.php') {
            throw new RuntimeException('Chinese front page not found');
        }

        $en_page_id = 0;
        if (function_exists('pll_get_post')) {
            $en_page_id = (int) pll_get_post($zh_page_id, 'en');
        }
        if ($en_page_id > 0 && function_exists('pll_get_post_language')
            && pll_get_post_language($en_page_id, 'slug') !== 'en') {
            $en_page_id = 0;
        }
        if ($en_page_id <= 0 && function_exists('get_page_by_path')) {
            $en_page = get_page_by_path('home-2');
            if ($en_page instanceof WP_Post
                && get_post_meta((int) $en_page->ID, '_wp_page_template', true) === 'front-page.php'
                && (!function_exists('pll_get_post_language') || pll_get_post_language((int) $en_page->ID, 'slug') === 'en')) {
                $en_page_id = (int) $en_page->ID;
            }
        }
        if ($en_page_id <= 0) {
            $en_page_id = 2506;
        }
        $en_page = get_post($en_page_id);
        if (!($en_page instanceof WP_Post) || get_post_meta($en_page_id, '_wp_page_template', true) !== 'front-page.php') {
            throw new RuntimeException('English front page not found');
        }

        $report['zh_page_id'] = $zh_page_id;
        $report['en_page_id'] = $en_page_id;

        $root = function_exists('hireai_site_root_url')
            ? untrailingslashit(hireai_site_root_url())
            : untrailingslashit(home_url('/'));
        $permalink = static function ($post_id, $lang, $fallback) {
            $target_id = (int) $post_id;
            if (function_exists('pll_get_post')) {
                $translated_id = (int) pll_get_post($target_id, $lang);
                if ($translated_id > 0) {
                    $target_id = $translated_id;
                }
            }
            $url = function_exists('get_permalink') ? get_permalink($target_id) : '';
            return is_string($url) && $url !== '' ? $url : $fallback;
        };

        $zh_major = [
            'label' => '合作案例',
            'title' => '机器人行业｜品牌视觉与 PPT 模板',
            'desc'  => '为机器人品牌做一套可复用的视觉与演示模板，从主视觉到页模板一次打通。',
            'image' => 2648,
            'url'   => $permalink(2638, 'zh', $root . '/zh/cases-insights/'),
        ];
        $en_major = [
            'label' => 'Partnership Case',
            'title' => 'Robotics | Brand Visual & Deck Templates',
            'desc'  => 'A reusable visual and presentation system for a robotics brand — key visual, page layouts and deck templates in one language.',
            'image' => 2648,
            'url'   => $permalink(3307, 'en', $root . '/en/robotics-brand-visual-deck-templates/'),
        ];

        $beauty_zh_url    = $permalink(2907, 'zh', $root . '/zh/cases-insights/');
        $beauty_en_url    = $permalink(2986, 'en', $root . '/en/beauty-ecommerce-dtc-visual-design-case/');
        $manufacturing_zh = $permalink(2884, 'zh', $root . '/zh/cases-insights/');
        $manufacturing_en = $permalink(3308, 'en', $root . '/en/manufacturing-30-year-oem-brand/');

        $rows = [
            [
                'title_zh' => '美妆电商｜独立站视觉全案',
                'title_en' => 'Beauty E-commerce | DTC Visual System',
                'tag_zh'   => '合作案例',
                'tag_en'   => 'Partnership Case',
                'desc_zh'  => '从主视觉、首页到详情页，一套能直接上架的电商视觉。',
                'desc_en'  => 'Key visual, homepage and product pages — one visual system ready to launch.',
                'image'    => 2921,
                'url'      => $beauty_zh_url,
                'url_zh'   => $beauty_zh_url,
                'url_en'   => $beauty_en_url,
            ],
            [
                'title_zh' => '制造业|OEM/ODM代工厂品牌升级案例',
                'title_en' => 'Manufacturing | OEM/ODM Brand Upgrade Case',
                'tag_zh'   => '合作案例',
                'tag_en'   => 'Partnership Case',
                'desc_zh'  => '把工厂的产能与工艺，翻译成客户看得懂的品牌语言。',
                'desc_en'  => 'Turning factory capability and process into a brand language clients can read.',
                'image'    => 3294,
                'url'      => $manufacturing_zh,
                'url_zh'   => $manufacturing_zh,
                'url_en'   => $manufacturing_en,
            ],
        ];

        $write = static function ($page_id, $lang, array $major, array $rows) {
            $suffix = $lang === 'en' ? '_en' : '_zh';
            $lang_key = $lang === 'en' ? 'en' : 'zh';

            foreach (['label', 'title', 'desc'] as $key) {
                update_field('fp_case_major_' . $key . $suffix, $major[$key], $page_id);
            }
            update_field('fp_case_major_image' . $suffix, $major['image'], $page_id);
            update_field('fp_case_major_url' . $suffix, $major['url'], $page_id);

            /* The live site currently renders the legacy fp_case1/2 fallback.
               Keep it in sync so a repeater read failure cannot resurrect the
               old placeholder cards. */
            foreach ([1 => 0, 2 => 1] as $legacy_index => $row_index) {
                $row = $rows[$row_index];
                update_field('fp_case' . $legacy_index . '_tag' . $suffix, $row['tag_' . $lang_key], $page_id);
                update_field('fp_case' . $legacy_index . '_title' . $suffix, $row['title_' . $lang_key], $page_id);
                update_field('fp_case' . $legacy_index . '_desc' . $suffix, $row['desc_' . $lang_key], $page_id);
                update_field('fp_case' . $legacy_index . '_image' . $suffix, $row['image'], $page_id);
                update_field('fp_case' . $legacy_index . '_url' . $suffix, $row['url_' . $lang_key], $page_id);
            }

            $page_rows = $rows;
            foreach ($page_rows as &$page_row) {
                $page_row['url'] = $page_row['url_' . $lang_key];
            }
            unset($page_row);

            $updated = update_field('field_fp_cases_minor_repeater', $page_rows, $page_id);
            if (false === $updated) {
                update_field('fp_cases_minor_repeater', $page_rows, $page_id);
            }

            foreach (['label', 'title', 'desc', 'image', 'url'] as $key) {
                if (function_exists('acf_flush_value_cache')) {
                    acf_flush_value_cache($page_id, 'fp_case_major_' . $key . $suffix);
                }
            }
            foreach ([1, 2] as $legacy_index) {
                foreach (['tag', 'title', 'desc', 'image', 'url'] as $key) {
                    if (function_exists('acf_flush_value_cache')) {
                        acf_flush_value_cache($page_id, 'fp_case' . $legacy_index . '_' . $key . $suffix);
                    }
                }
            }
            if (function_exists('acf_flush_value_cache')) {
                acf_flush_value_cache($page_id, 'fp_cases_minor_repeater');
            }
            if (function_exists('clean_post_cache')) {
                clean_post_cache($page_id);
            }
            if (function_exists('wp_cache_delete')) {
                wp_cache_delete($page_id, 'post_meta');
                wp_cache_delete($page_id, 'posts');
            }

            $saved_title = get_field('fp_case_major_title' . $suffix, $page_id);
            $saved_rows  = get_field('fp_cases_minor_repeater', $page_id);
            $saved_case1 = get_field('fp_case1_title' . $suffix, $page_id);

            return trim((string) $saved_title) === $major['title']
                && is_array($saved_rows)
                && count($saved_rows) >= 2
                && trim((string) $saved_case1) === $rows[0]['title_' . $lang_key];
        };

        $report['zh_updated'] = (bool) $write($zh_page_id, 'zh', $zh_major, $rows);
        $report['en_updated'] = (bool) $write($en_page_id, 'en', $en_major, $rows);
        if (!$report['zh_updated'] || !$report['en_updated']) {
            throw new RuntimeException('verification failed: ' . wp_json_encode($report));
        }

        if (function_exists('hireai_purge_front_cache')) {
            hireai_purge_front_cache('home cases migration v1');
        }

        delete_transient('hireai_home_cases_retry');
        update_option('hireai_home_cases_v1', time(), false);
        error_log('[hireai home cases] done');
        error_log('[hireai home cases] ' . wp_json_encode($report));
    } catch (Throwable $exception) {
        error_log('[hireai home cases] failed: ' . $exception->getMessage());
        set_transient('hireai_home_cases_retry', 1, 10 * MINUTE_IN_SECONDS);
    }
}
add_action('init', 'hireai_home_cases_content_v1', 24);
/* === v3.14.14 homepage cases content end === */

/* === v3.14.15 homepage English case links start === */
/**
 * One-time migration: point the English homepage case cards at the real
 * English articles now that they exist. Guarded by option
 * hireai_home_cases_en_links_v1.
 */
function hireai_home_cases_en_links_v1() {
    if (get_option('hireai_home_cases_en_links_v1')) {
        return;
    }
    if (get_transient('hireai_home_cases_en_links_retry')) {
        return;
    }

    $report = [
        'en_page_id' => 0,
        'robotics_url' => '',
        'manufacturing_url' => '',
        'major_updated' => false,
        'legacy_updated' => false,
        'repeater_updated' => false,
    ];

    try {
        if (!function_exists('update_field') || !function_exists('get_field')) {
            throw new RuntimeException('ACF is unavailable');
        }

        $en_page_id = 0;
        $zh_page_id = (int) get_option('page_on_front');
        if (function_exists('pll_get_post') && $zh_page_id > 0) {
            $en_page_id = (int) pll_get_post($zh_page_id, 'en');
        }
        if ($en_page_id > 0 && function_exists('pll_get_post_language')
            && pll_get_post_language($en_page_id, 'slug') !== 'en') {
            $en_page_id = 0;
        }
        if ($en_page_id <= 0 && function_exists('get_page_by_path')) {
            $en_page = get_page_by_path('home-2');
            if ($en_page instanceof WP_Post) {
                $en_page_id = (int) $en_page->ID;
            }
        }
        if ($en_page_id <= 0) {
            $en_page_id = 2506;
        }
        $en_page = get_post($en_page_id);
        if (!($en_page instanceof WP_Post) || get_post_meta($en_page_id, '_wp_page_template', true) !== 'front-page.php') {
            throw new RuntimeException('English front page not found');
        }
        $report['en_page_id'] = $en_page_id;

        $root = function_exists('hireai_site_root_url')
            ? untrailingslashit(hireai_site_root_url())
            : untrailingslashit(home_url('/'));
        $permalink = static function ($post_id, $fallback) {
            $post = get_post((int) $post_id);
            if (!($post instanceof WP_Post)) {
                return $fallback;
            }
            $url = get_permalink((int) $post_id);
            return is_string($url) && $url !== '' ? $url : $fallback;
        };

        $robotics_url      = $permalink(3307, $root . '/en/robotics-brand-visual-deck-templates/');
        $manufacturing_url = $permalink(3308, $root . '/en/manufacturing-30-year-oem-brand/');
        $report['robotics_url'] = $robotics_url;
        $report['manufacturing_url'] = $manufacturing_url;

        if (false === update_field('fp_case_major_url_en', $robotics_url, $en_page_id)) {
            update_post_meta($en_page_id, 'fp_case_major_url_en', $robotics_url);
        }
        if (false === update_field('fp_case2_url_en', $manufacturing_url, $en_page_id)) {
            update_post_meta($en_page_id, 'fp_case2_url_en', $manufacturing_url);
        }

        $rows = get_field('fp_cases_minor_repeater', $en_page_id);
        $has_manufacturing_row = false;
        if (is_array($rows)) {
            $changed = false;
            foreach ($rows as $index => &$row) {
                if (!is_array($row)) {
                    continue;
                }
                $title = isset($row['title_en']) ? strtolower(trim((string) $row['title_en'])) : '';
                $is_manufacturing = strpos($title, 'manufacturing') !== false;
                if (!$is_manufacturing && $title === '' && (int) $index === 1) {
                    $is_manufacturing = true;
                }
                if (!$is_manufacturing) {
                    continue;
                }
                $has_manufacturing_row = true;
                if (($row['url_en'] ?? '') !== $manufacturing_url) {
                    $row['url_en'] = $manufacturing_url;
                    $changed = true;
                }
                if (($row['url'] ?? '') !== $manufacturing_url) {
                    $row['url'] = $manufacturing_url;
                    $changed = true;
                }
            }
            unset($row);

            if ($changed) {
                $updated = update_field('field_fp_cases_minor_repeater', $rows, $en_page_id);
                if (false === $updated) {
                    update_field('fp_cases_minor_repeater', $rows, $en_page_id);
                }
            }
        }

        if (function_exists('acf_flush_value_cache')) {
            acf_flush_value_cache($en_page_id, 'fp_case_major_url_en');
            acf_flush_value_cache($en_page_id, 'fp_case2_url_en');
            acf_flush_value_cache($en_page_id, 'fp_cases_minor_repeater');
        }
        if (function_exists('clean_post_cache')) {
            clean_post_cache($en_page_id);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($en_page_id, 'post_meta');
            wp_cache_delete($en_page_id, 'posts');
        }

        $report['major_updated'] = trim((string) get_field('fp_case_major_url_en', $en_page_id)) === $robotics_url;
        $report['legacy_updated'] = trim((string) get_field('fp_case2_url_en', $en_page_id)) === $manufacturing_url;

        $saved_manufacturing = null;
        $saved_rows = get_field('fp_cases_minor_repeater', $en_page_id);
        if (is_array($saved_rows)) {
            foreach ($saved_rows as $saved_row) {
                if (!is_array($saved_row)) {
                    continue;
                }
                $title = isset($saved_row['title_en']) ? strtolower(trim((string) $saved_row['title_en'])) : '';
                if (strpos($title, 'manufacturing') !== false) {
                    $saved_manufacturing = trim((string) ($saved_row['url_en'] ?? ''));
                    break;
                }
            }
        }
        $report['repeater_updated'] = !$has_manufacturing_row
            || $saved_manufacturing === $manufacturing_url;

        if (!$report['major_updated'] || !$report['legacy_updated'] || !$report['repeater_updated']) {
            throw new RuntimeException('verification failed: ' . wp_json_encode($report));
        }

        if (function_exists('hireai_purge_front_cache')) {
            hireai_purge_front_cache('home cases en links migration v1');
        }

        delete_transient('hireai_home_cases_en_links_retry');
        update_option('hireai_home_cases_en_links_v1', time(), false);
        error_log('[hireai home cases en links] done');
        error_log('[hireai home cases en links] ' . wp_json_encode($report));
    } catch (Throwable $exception) {
        error_log('[hireai home cases en links] failed: ' . $exception->getMessage());
        set_transient('hireai_home_cases_en_links_retry', 1, 10 * MINUTE_IN_SECONDS);
    }
}
add_action('init', 'hireai_home_cases_en_links_v1', 25);
/* === v3.14.15 homepage English case links end === */

/* === v3.14.20 homepage case swap start === */
/**
 * One-time homepage case swap: beauty moves to the major card, robotics moves
 * to side card 1, manufacturing stays on side card 2.
 *
 * v3.14.14 seeded both fp_case_major_* / fp_case1_2_* and the
 * fp_cases_minor_repeater. The repeater takes precedence in front-page.php,
 * so clearing it here lets the updated legacy fields and code fallbacks drive
 * the new order. Guarded by option hireai_home_cases_swap_v31420.
 */
function hireai_home_cases_swap_v31420() {
    if (get_option('hireai_home_cases_swap_v31420')) {
        return;
    }
    if (get_transient('hireai_home_cases_swap_retry')) {
        return;
    }

    $report = [
        'zh_page_id' => 0,
        'en_page_id' => 0,
        'zh_updated' => false,
        'en_updated' => false,
    ];

    try {
        if (!function_exists('update_field') || !function_exists('get_field')) {
            throw new RuntimeException('ACF is unavailable');
        }

        $zh_page_id = (int) get_option('page_on_front');
        if ($zh_page_id <= 0) {
            $zh_page_id = 678;
        }
        $zh_page = get_post($zh_page_id);
        if (!($zh_page instanceof WP_Post) || get_post_meta($zh_page_id, '_wp_page_template', true) !== 'front-page.php') {
            $zh_page_id = 678;
            $zh_page = get_post($zh_page_id);
        }
        if (!($zh_page instanceof WP_Post) || get_post_meta($zh_page_id, '_wp_page_template', true) !== 'front-page.php') {
            throw new RuntimeException('Chinese front page not found');
        }

        $en_page_id = 0;
        if (function_exists('pll_get_post')) {
            $en_page_id = (int) pll_get_post($zh_page_id, 'en');
        }
        if ($en_page_id > 0 && function_exists('pll_get_post_language')
            && pll_get_post_language($en_page_id, 'slug') !== 'en') {
            $en_page_id = 0;
        }
        if ($en_page_id <= 0 && function_exists('get_page_by_path')) {
            $en_page = get_page_by_path('home-2');
            if ($en_page instanceof WP_Post
                && get_post_meta((int) $en_page->ID, '_wp_page_template', true) === 'front-page.php'
                && (!function_exists('pll_get_post_language') || pll_get_post_language((int) $en_page->ID, 'slug') === 'en')) {
                $en_page_id = (int) $en_page->ID;
            }
        }
        if ($en_page_id <= 0) {
            $en_page_id = 2506;
        }
        $en_page = get_post($en_page_id);
        if (!($en_page instanceof WP_Post) || get_post_meta($en_page_id, '_wp_page_template', true) !== 'front-page.php') {
            throw new RuntimeException('English front page not found');
        }

        $report['zh_page_id'] = $zh_page_id;
        $report['en_page_id'] = $en_page_id;

        $root = function_exists('hireai_site_root_url')
            ? untrailingslashit(hireai_site_root_url())
            : untrailingslashit(home_url('/'));
        $permalink = static function ($post_id, $lang, $fallback) {
            $target_id = (int) $post_id;
            if (function_exists('pll_get_post')) {
                $translated_id = (int) pll_get_post($target_id, $lang);
                if ($translated_id > 0) {
                    $target_id = $translated_id;
                }
            }
            $url = function_exists('get_permalink') ? get_permalink($target_id) : '';
            return is_string($url) && $url !== '' ? $url : $fallback;
        };

        $beauty_zh_url        = $permalink(2907, 'zh', $root . '/zh/cases-insights/');
        $beauty_en_url        = $permalink(2986, 'en', $root . '/en/beauty-ecommerce-dtc-visual-design-case/');
        $robotics_zh_url      = $permalink(2638, 'zh', $root . '/zh/cases-insights/');
        $robotics_en_url      = $permalink(3307, 'en', $root . '/en/robotics-brand-visual-deck-templates/');
        $manufacturing_zh_url = $permalink(2884, 'zh', $root . '/zh/cases-insights/');
        $manufacturing_en_url = $permalink(3308, 'en', $root . '/en/manufacturing-30-year-oem-brand/');

        $major = [
            'zh' => [
                'label' => '合作案例',
                'title' => '美妆电商｜独立站视觉全案',
                'desc'  => '从主视觉、首页到详情页，一套能直接上架的电商视觉。',
                'image' => 2921,
                'url'   => $beauty_zh_url,
            ],
            'en' => [
                'label' => 'Partnership Case',
                'title' => 'Beauty E-commerce | DTC Visual System',
                'desc'  => 'Key visual, homepage and product pages — one visual system ready to launch.',
                'image' => 2921,
                'url'   => $beauty_en_url,
            ],
        ];
        $case1 = [
            'zh' => [
                'tag'   => '合作案例',
                'title' => '机器人行业｜品牌视觉与 PPT 模板',
                'desc'  => '为机器人品牌做一套可复用的视觉与演示模板，从主视觉到页模板一次打通。',
                'image' => 2648,
                'url'   => $robotics_zh_url,
            ],
            'en' => [
                'tag'   => 'Partnership Case',
                'title' => 'Robotics | Brand Visual & Deck Templates',
                'desc'  => 'A reusable visual and presentation system for a robotics brand — key visual, page layouts and deck templates in one language.',
                'image' => 2648,
                'url'   => $robotics_en_url,
            ],
        ];
        $case2 = [
            'zh' => [
                'tag'   => '合作案例',
                'title' => '制造业|OEM/ODM代工厂品牌升级案例',
                'desc'  => '把工厂的产能与工艺，翻译成客户看得懂的品牌语言。',
                'image' => 3294,
                'url'   => $manufacturing_zh_url,
            ],
            'en' => [
                'tag'   => 'Partnership Case',
                'title' => 'Manufacturing | OEM/ODM Brand Upgrade Case',
                'desc'  => 'Turning factory capability and process into a brand language clients can read.',
                'image' => 3294,
                'url'   => $manufacturing_en_url,
            ],
        ];

        $write = static function ($page_id, $lang, array $major, array $case1, array $case2) {
            $suffix = $lang === 'en' ? '_en' : '_zh';

            foreach (['label', 'title', 'desc'] as $key) {
                update_field('fp_case_major_' . $key . $suffix, $major[$key], $page_id);
            }
            update_field('fp_case_major_image' . $suffix, $major['image'], $page_id);
            update_field('fp_case_major_url' . $suffix, $major['url'], $page_id);

            foreach ([1 => $case1, 2 => $case2] as $index => $case) {
                foreach (['tag', 'title', 'desc'] as $key) {
                    update_field('fp_case' . $index . '_' . $key . $suffix, $case[$key], $page_id);
                }
                update_field('fp_case' . $index . '_image' . $suffix, $case['image'], $page_id);
                update_field('fp_case' . $index . '_url' . $suffix, $case['url'], $page_id);
            }

            /* The repeater wins over legacy fields in front-page.php. Clear the
               v3.14.14 seeded rows once so fp_case1/2 drive the new order. */
            if (function_exists('delete_field')) {
                delete_field('fp_cases_minor_repeater', $page_id);
            }
            delete_post_meta($page_id, 'fp_cases_minor_repeater');

            foreach (['label', 'title', 'desc', 'image', 'url'] as $key) {
                if (function_exists('acf_flush_value_cache')) {
                    acf_flush_value_cache($page_id, 'fp_case_major_' . $key . $suffix);
                }
            }
            foreach ([1, 2] as $index) {
                foreach (['tag', 'title', 'desc', 'image', 'url'] as $key) {
                    if (function_exists('acf_flush_value_cache')) {
                        acf_flush_value_cache($page_id, 'fp_case' . $index . '_' . $key . $suffix);
                    }
                }
            }
            if (function_exists('acf_flush_value_cache')) {
                acf_flush_value_cache($page_id, 'fp_cases_minor_repeater');
            }
            if (function_exists('clean_post_cache')) {
                clean_post_cache($page_id);
            }
            if (function_exists('wp_cache_delete')) {
                wp_cache_delete($page_id, 'post_meta');
                wp_cache_delete($page_id, 'posts');
            }

            $saved_major = get_field('fp_case_major_title' . $suffix, $page_id);
            $saved_case1 = get_field('fp_case1_title' . $suffix, $page_id);
            $saved_case2 = get_field('fp_case2_title' . $suffix, $page_id);
            $saved_rows  = get_field('fp_cases_minor_repeater', $page_id);

            return trim((string) $saved_major) === $major['title']
                && trim((string) $saved_case1) === $case1['title']
                && trim((string) $saved_case2) === $case2['title']
                && (!is_array($saved_rows) || count($saved_rows) === 0);
        };

        $report['zh_updated'] = (bool) $write($zh_page_id, 'zh', $major['zh'], $case1['zh'], $case2['zh']);
        $report['en_updated'] = (bool) $write($en_page_id, 'en', $major['en'], $case1['en'], $case2['en']);
        if (!$report['zh_updated'] || !$report['en_updated']) {
            throw new RuntimeException('verification failed: ' . wp_json_encode($report));
        }

        if (function_exists('hireai_purge_front_cache')) {
            hireai_purge_front_cache('home cases swap v3.14.20');
        }

        delete_transient('hireai_home_cases_swap_retry');
        update_option('hireai_home_cases_swap_v31420', time(), false);
        error_log('[hireai home cases swap] done');
        error_log('[hireai home cases swap] ' . wp_json_encode($report));
    } catch (Throwable $exception) {
        error_log('[hireai home cases swap] failed: ' . $exception->getMessage());
        set_transient('hireai_home_cases_swap_retry', 1, 10 * MINUTE_IN_SECONDS);
    }
}
add_action('init', 'hireai_home_cases_swap_v31420', 26);
/* === v3.14.20 homepage case swap end === */

/* === v3.14.21 homepage case labels start === */
/**
 * One-time copy update for the homepage case cards: all three cards use
 * "合作案例 / Partnership Case", and the manufacturing side card takes the
 * renamed article title. ACF meta written by v3.14.14-v3.14.20 would otherwise
 * shadow the new field defaults. Guarded by hireai_home_cases_labels_v31421.
 */
function hireai_home_cases_labels_v31421() {
    if (get_option('hireai_home_cases_labels_v31421')) {
        return;
    }
    if (get_transient('hireai_home_cases_labels_retry')) {
        return;
    }

    $report = [
        'zh_page_id' => 0,
        'en_page_id' => 0,
        'zh_updated' => false,
        'en_updated' => false,
    ];

    try {
        if (!function_exists('update_field') || !function_exists('get_field')) {
            throw new RuntimeException('ACF is unavailable');
        }

        $zh_page_id = (int) get_option('page_on_front');
        if ($zh_page_id <= 0) {
            $zh_page_id = 678;
        }
        $zh_page = get_post($zh_page_id);
        if (!($zh_page instanceof WP_Post) || get_post_meta($zh_page_id, '_wp_page_template', true) !== 'front-page.php') {
            $zh_page_id = 678;
            $zh_page = get_post($zh_page_id);
        }
        if (!($zh_page instanceof WP_Post) || get_post_meta($zh_page_id, '_wp_page_template', true) !== 'front-page.php') {
            throw new RuntimeException('Chinese front page not found');
        }

        $en_page_id = 0;
        if (function_exists('pll_get_post')) {
            $en_page_id = (int) pll_get_post($zh_page_id, 'en');
        }
        if ($en_page_id > 0 && function_exists('pll_get_post_language')
            && pll_get_post_language($en_page_id, 'slug') !== 'en') {
            $en_page_id = 0;
        }
        if ($en_page_id <= 0 && function_exists('get_page_by_path')) {
            $en_page = get_page_by_path('home-2');
            if ($en_page instanceof WP_Post
                && get_post_meta((int) $en_page->ID, '_wp_page_template', true) === 'front-page.php'
                && (!function_exists('pll_get_post_language') || pll_get_post_language((int) $en_page->ID, 'slug') === 'en')) {
                $en_page_id = (int) $en_page->ID;
            }
        }
        if ($en_page_id <= 0) {
            $en_page_id = 2506;
        }
        $en_page = get_post($en_page_id);
        if (!($en_page instanceof WP_Post) || get_post_meta($en_page_id, '_wp_page_template', true) !== 'front-page.php') {
            throw new RuntimeException('English front page not found');
        }

        $report['zh_page_id'] = $zh_page_id;
        $report['en_page_id'] = $en_page_id;

        $copy = [
            'zh' => [
                'tag'   => '合作案例',
                'title' => '制造业|OEM/ODM代工厂品牌升级案例',
            ],
            'en' => [
                'tag'   => 'Partnership Case',
                'title' => 'Manufacturing | OEM/ODM Brand Upgrade Case',
            ],
        ];

        $write = static function ($page_id, $lang, array $copy) {
            $suffix = $lang === 'en' ? '_en' : '_zh';
            $tag    = $copy[$lang]['tag'];
            $title  = $copy[$lang]['title'];

            update_field('fp_case_major_label' . $suffix, $tag, $page_id);
            update_field('fp_case1_tag' . $suffix, $tag, $page_id);
            update_field('fp_case2_tag' . $suffix, $tag, $page_id);
            update_field('fp_case2_title' . $suffix, $title, $page_id);

            /* Repeater rows carry both languages; keep them in sync so a
               manually saved repeater cannot restore the old label/title. */
            $rows = get_field('fp_cases_minor_repeater', $page_id);
            if (is_array($rows) && !empty($rows)) {
                foreach ($rows as &$row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $row['tag_zh'] = $copy['zh']['tag'];
                    $row['tag_en'] = $copy['en']['tag'];
                    $row_title_zh = isset($row['title_zh']) ? (string) $row['title_zh'] : '';
                    $row_title_en = isset($row['title_en']) ? (string) $row['title_en'] : '';
                    if (strpos($row_title_zh, '制造业') !== false || stripos($row_title_en, 'Manufacturing') !== false) {
                        $row['title_zh'] = $copy['zh']['title'];
                        $row['title_en'] = $copy['en']['title'];
                    }
                }
                unset($row);

                $updated = update_field('field_fp_cases_minor_repeater', $rows, $page_id);
                if (false === $updated) {
                    update_field('fp_cases_minor_repeater', $rows, $page_id);
                }
            }

            $fields = [
                'fp_case_major_label' . $suffix,
                'fp_case1_tag' . $suffix,
                'fp_case2_tag' . $suffix,
                'fp_case2_title' . $suffix,
            ];
            foreach ($fields as $name) {
                if (function_exists('acf_flush_value_cache')) {
                    acf_flush_value_cache($page_id, $name);
                }
            }
            if (function_exists('acf_flush_value_cache')) {
                acf_flush_value_cache($page_id, 'fp_cases_minor_repeater');
            }
            if (function_exists('clean_post_cache')) {
                clean_post_cache($page_id);
            }
            if (function_exists('wp_cache_delete')) {
                wp_cache_delete($page_id, 'post_meta');
                wp_cache_delete($page_id, 'posts');
            }

            $saved = [
                'major_label' => (string) get_field('fp_case_major_label' . $suffix, $page_id),
                'case1_tag'   => (string) get_field('fp_case1_tag' . $suffix, $page_id),
                'case2_tag'   => (string) get_field('fp_case2_tag' . $suffix, $page_id),
                'case2_title' => (string) get_field('fp_case2_title' . $suffix, $page_id),
            ];

            if (trim($saved['major_label']) !== $tag
                || trim($saved['case1_tag']) !== $tag
                || trim($saved['case2_tag']) !== $tag
                || trim($saved['case2_title']) !== $title) {
                return false;
            }

            $saved_rows = get_field('fp_cases_minor_repeater', $page_id);
            if (is_array($saved_rows) && !empty($saved_rows)) {
                foreach ($saved_rows as $saved_row) {
                    if (!is_array($saved_row)) {
                        continue;
                    }
                    if (trim((string) ($saved_row['tag_zh'] ?? '')) !== $copy['zh']['tag']
                        || trim((string) ($saved_row['tag_en'] ?? '')) !== $copy['en']['tag']) {
                        return false;
                    }
                }
            }

            return true;
        };

        $report['zh_updated'] = (bool) $write($zh_page_id, 'zh', $copy);
        $report['en_updated'] = (bool) $write($en_page_id, 'en', $copy);
        if (!$report['zh_updated'] || !$report['en_updated']) {
            throw new RuntimeException('verification failed: ' . wp_json_encode($report));
        }

        if (function_exists('hireai_purge_front_cache')) {
            hireai_purge_front_cache('home cases labels v3.14.21');
        }

        delete_transient('hireai_home_cases_labels_retry');
        update_option('hireai_home_cases_labels_v31421', time(), false);
        error_log('[hireai home cases labels] done');
        error_log('[hireai home cases labels] ' . wp_json_encode($report));
    } catch (Throwable $exception) {
        error_log('[hireai home cases labels] failed: ' . $exception->getMessage());
        set_transient('hireai_home_cases_labels_retry', 1, 10 * MINUTE_IN_SECONDS);
    }
}
add_action('init', 'hireai_home_cases_labels_v31421', 27);
/* === v3.14.21 homepage case labels end === */

/* === v3.14.22 case home fields start === */
/**
 * One-time homepage case seeding for six existing articles. Each article gets
 * the homepage visibility flag, its display order and localized card copy.
 * Guarded by option hireai_case_home_v1.
 */
function hireai_case_home_v1() {
    if (get_option('hireai_case_home_v1')) {
        return;
    }
    if (get_transient('hireai_case_home_v1_retry')) {
        return;
    }

    $items = [
        [
            'id'    => 2907,
            'lang'  => 'zh',
            'order' => 1,
            'title' => '美妆电商｜独立站视觉全案',
            'desc'  => '从主视觉、首页到详情页，一套能直接上架的电商视觉。',
        ],
        [
            'id'    => 2638,
            'lang'  => 'zh',
            'order' => 2,
            'title' => '机器人行业｜品牌视觉与 PPT 模板',
            'desc'  => '为机器人品牌做一套可复用的视觉与演示模板，从主视觉到页模板一次打通。',
        ],
        [
            'id'    => 2884,
            'lang'  => 'zh',
            'order' => 3,
            'title' => '制造业|OEM/ODM代工厂品牌升级案例',
            'desc'  => '把工厂的产能与工艺，翻译成客户看得懂的品牌语言。',
        ],
        [
            'id'    => 2986,
            'lang'  => 'en',
            'order' => 1,
            'title' => 'Beauty E-commerce | DTC Visual System',
            'desc'  => 'Key visual, homepage and product pages — one visual system ready to launch.',
        ],
        [
            'id'    => 3307,
            'lang'  => 'en',
            'order' => 2,
            'title' => 'Robotics | Brand Visual & Deck Templates',
            'desc'  => 'A reusable visual and presentation system for a robotics brand — key visual, page layouts and deck templates in one language.',
        ],
        [
            'id'    => 3308,
            'lang'  => 'en',
            'order' => 3,
            'title' => 'Manufacturing | OEM/ODM Brand Upgrade Case',
            'desc'  => 'Turning factory capability and process into a brand language clients can read.',
        ],
    ];

    $report = ['updated' => 0, 'skipped' => []];

    try {
        if (!function_exists('update_field')) {
            throw new RuntimeException('ACF is unavailable');
        }

        foreach ($items as $item) {
            $post_id = (int) $item['id'];
            $post    = get_post($post_id);
            if (!($post instanceof WP_Post) || $post->post_type !== 'post') {
                $report['skipped'][] = $post_id;
                continue;
            }

            $suffix = $item['lang'] === 'en' ? '_en' : '_zh';
            update_field('case_on_home', 1, $post_id);
            update_field('case_home_order', (int) $item['order'], $post_id);
            update_field('case_home_title' . $suffix, $item['title'], $post_id);
            update_field('case_home_desc' . $suffix, $item['desc'], $post_id);

            $fields = [
                'case_on_home',
                'case_home_order',
                'case_home_title' . $suffix,
                'case_home_desc' . $suffix,
            ];
            if (function_exists('acf_flush_value_cache')) {
                foreach ($fields as $field_name) {
                    acf_flush_value_cache($post_id, $field_name);
                }
            }
            if (function_exists('clean_post_cache')) {
                clean_post_cache($post_id);
            }
            if (function_exists('wp_cache_delete')) {
                wp_cache_delete($post_id, 'post_meta');
                wp_cache_delete($post_id, 'posts');
            }

            $saved_on_home = (string) get_post_meta($post_id, 'case_on_home', true);
            $saved_order   = (string) get_post_meta($post_id, 'case_home_order', true);
            $saved_title   = (string) get_post_meta($post_id, 'case_home_title' . $suffix, true);
            $saved_desc    = (string) get_post_meta($post_id, 'case_home_desc' . $suffix, true);

            if ($saved_on_home !== '1'
                || (int) $saved_order !== (int) $item['order']
                || trim($saved_title) !== $item['title']
                || trim($saved_desc) !== $item['desc']) {
                throw new RuntimeException('verification failed for post ' . $post_id);
            }

            $report['updated']++;
        }

        if ($report['updated'] <= 0) {
            throw new RuntimeException('no posts updated: ' . wp_json_encode($report));
        }

        if (function_exists('hireai_purge_front_cache')) {
            hireai_purge_front_cache('case home migration v1');
        }

        delete_transient('hireai_case_home_v1_retry');
        update_option('hireai_case_home_v1', time(), false);
        error_log('[hireai case home] done');
        error_log('[hireai case home] ' . wp_json_encode($report));
    } catch (Throwable $exception) {
        error_log('[hireai case home] failed: ' . $exception->getMessage());
        set_transient('hireai_case_home_v1_retry', 1, 10 * MINUTE_IN_SECONDS);
    }
}
add_action('init', 'hireai_case_home_v1', 28);
/* === v3.14.22 case home fields end === */

/* === v3.14.16 hero CTA sync start === */
/**
 * One-time Hero eyebrow/headline/subheadline/CTA migration for seven pages in
 * both languages. Guarded by option hireai_hero_cta_v1; failures leave the
 * option unset so the next request retries.
 */
function hireai_hero_cta_v1() {
    if (get_option('hireai_hero_cta_v1')) {
        return;
    }
    /* v3.14.23: once the hero restore migration has run, never re-apply the
       v3.14.16 hero copy again (even if this option was cleared). */
    if (get_option('hireai_hero_restore_v1') || get_option('hireai_hero_meta_clean_v1')) {
        return;
    }

    if (!function_exists('update_field')) {
        error_log('[hireai hero cta] failed: ACF update_field is unavailable');
        return;
    }

    $pages = [
        678 => [
            'fp_hero_kicker_zh'            => 'AI + 人工，携手共创',
            'fp_hero_static_zh'            => '即刻开启',
            'fp_hero_accent_primary_zh'    => 'AI 提效之旅',
            'fp_hero_accent_secondary_zh'  => '',
            'fp_hero_accent_zh'            => 'AI 提效之旅',
            'fp_hero_subtitle_zh'          => '轻装启程，快速落地',
            'fp_hero_cta_1_title_zh'       => '了解方案&价格',
            'fp_hero_cta_1_url_zh'         => '/zh/ai-solutions/',
            'fp_hero_cta_2_title_zh'       => '联系人工顾问',
            'fp_hero_cta_2_url_zh'         => '/zh/contact/',
        ],
        2506 => [
            'fp_hero_kicker_en'            => 'Human Expertise + AI. Creating More Together.',
            'fp_hero_static_en'            => 'Start Your',
            'fp_hero_accent_primary_en'    => 'AI-Powered Productivity',
            'fp_hero_accent_secondary_en'  => 'Journey Today.',
            'fp_hero_accent_en'            => 'AI-Powered Productivity Journey Today.',
            'fp_hero_subtitle_en'          => 'A simpler way to get started. Faster results, made real.',
            'fp_hero_cta_1_title_en'       => 'Explore Solutions & Pricing',
            'fp_hero_cta_1_url_en'         => '/en/ai-solutions-2/',
            'fp_hero_cta_2_title_en'       => 'Talk to a Human Expert',
            'fp_hero_cta_2_url_en'         => '/en/contact-2/',
        ],
        1075 => [
            'about_hero_kicker_zh'         => '以人的专业，释放 AI 的价值',
            'about_hero_heading_zh'        => '让专业与智能，共创更多可能',
            'about_hero_accent_zh'         => '连接人的经验与 AI 的能力，让每一个好想法都能走向实践',
            'about_hero_cta_1_label_zh'    => '认识 AI 数字员工',
            'about_hero_cta_1_url_zh'      => '/zh/ai-employees/',
            'about_hero_cta_2_label_zh'    => '开启合作',
            'about_hero_cta_2_url_zh'      => '/zh/contact/',
        ],
        1077 => [
            'about_hero_kicker_en'         => 'Human Expertise. Unlocking the Value of AI.',
            'about_hero_heading_en'        => 'Where Expertise and Intelligence Create More Possibilities.',
            'about_hero_accent_en'         => 'We bring human experience and AI capabilities together to turn great ideas into reality.',
            'about_hero_cta_1_label_en'    => 'Meet Our AI Employees',
            'about_hero_cta_1_url_en'      => '/en/ai-employees-2/',
            'about_hero_cta_2_label_en'    => "Let's Work Together",
            'about_hero_cta_2_url_en'      => '/en/contact-2/',
        ],
        680 => [
            'employees_hero_kicker_zh'     => '专业分工，智能协作',
            'employees_hero_title_zh'      => '认识幕后 AI 专业团队',
            'employees_hero_subtitle_zh'   => '从创意、内容到品牌与数字运营，让人工专家 + AI 员工协助您完成更多工作',
            'employees_hero_cta_1_label_zh' => '了解案例&洞察',
            'employees_hero_cta_1_url_zh'   => '/zh/cases-insights/',
            'employees_hero_cta_2_label_zh' => '与顾问交流',
            'employees_hero_cta_2_url_zh'   => '/zh/contact/',
        ],
        2513 => [
            'employees_hero_kicker_en'     => 'Specialized Roles. Intelligent Collaboration.',
            'employees_hero_title_en'      => 'Meet the AI Team Working Behind the Scenes.',
            'employees_hero_subtitle_en'   => 'From creative work and content to branding and digital operations, our human experts and AI employees work together to help you achieve more.',
            'employees_hero_cta_1_label_en' => 'Explore Cases & Insights',
            'employees_hero_cta_1_url_en'   => '/en/cases-insights-2/',
            'employees_hero_cta_2_label_en' => 'Talk to an Expert',
            'employees_hero_cta_2_url_en'   => '/en/contact-2/',
        ],
        682 => [
            'header_kicker_zh'             => '按需选择，灵活合作',
            'header_title_zh'              => '找到适合您的 AI 解决方案',
            'header_subtitle_zh'           => '从明确需求到实际交付，以灵活的服务方案，让 AI 能力真正落地',
            'hero_cta_primary_text_zh'     => '查看常见问题',
            'hero_cta_primary_link_zh'     => '/zh/faq/',
            'hero_cta_secondary_text_zh'   => '定制专属方案',
            'hero_cta_secondary_link_zh'   => '/zh/contact/',
        ],
        2515 => [
            'header_kicker_en'             => 'Flexible Options. Tailored Collaboration.',
            'header_title_en'              => 'Find the Right AI Solution for Your Needs.',
            'header_subtitle_en'           => 'From understanding your needs to delivering practical results, our flexible services turn AI capabilities into real-world value.',
            'hero_cta_primary_text_en'     => 'Explore FAQs',
            'hero_cta_primary_link_en'     => '/en/faq-3/',
            'hero_cta_secondary_text_en'   => 'Build Your Custom Solution',
            'hero_cta_secondary_link_en'   => '/en/contact-2/',
        ],
        684 => [
            'ci_hero_kicker_zh'            => '真实实践，持续探索',
            'ci_hero_h1_pre_zh'            => '看见 AI 创造的',
            'ci_hero_h1_em_zh'             => '真实价值',
            'ci_hero_p_zh'                 => '从实际合作案例到行业趋势洞察，探索 AI 与专业经验结合的更多可能',
            'ci_hero_cta_1_label_zh'       => '方案&价格',
            'ci_hero_cta_1_url_zh'         => '/zh/ai-solutions/',
            'ci_hero_cta_2_label_zh'       => '开启合作',
            'ci_hero_cta_2_url_zh'         => '/zh/contact/',
        ],
        2517 => [
            'ci_hero_kicker_en'            => 'Real-World Practice. Continuous Exploration.',
            'ci_hero_h1_pre_en'            => 'See the Real Value ',
            'ci_hero_h1_em_en'             => 'AI Can Create.',
            'ci_hero_p_en'                 => "From real client projects to industry insights, discover what's possible when AI meets human expertise.",
            'ci_hero_cta_1_label_en'       => 'Explore Solutions & Pricing',
            'ci_hero_cta_1_url_en'         => '/en/ai-solutions-2/',
            'ci_hero_cta_2_label_en'       => "Let's Work Together",
            'ci_hero_cta_2_url_en'         => '/en/contact-2/',
        ],
        686 => [
            'header_kicker_zh'             => '了解更多，安心开始',
            'header_title_zh'              => '关于 AI 合作，您想知道的都在这里',
            'header_subtitle_zh'           => '从服务流程到交付方式，欢迎沟通任何问题',
            'header_cta_primary_text_zh'   => '方案&价格',
            'header_cta_primary_url_zh'    => '/zh/ai-solutions/',
            'header_cta_secondary_text_zh' => '联系顾问',
            'header_cta_secondary_url_zh'  => '/zh/contact/',
        ],
        2521 => [
            'header_kicker_en'             => 'Know More. Start with Confidence.',
            'header_title_en'              => 'Everything You Want to Know About Working with AI.',
            'header_subtitle_en'           => "From service workflows to project delivery, we're here to answer your questions.",
            'header_cta_primary_text_en'   => 'Explore Solutions & Pricing',
            'header_cta_primary_url_en'    => '/en/ai-solutions-2/',
            'header_cta_secondary_text_en' => 'Talk to an Expert',
            'header_cta_secondary_url_en'  => '/en/contact-2/',
        ],
        688 => [
            'header_kicker_zh'             => '准备好提升智能生产力了吗',
            'header_title_zh'              => '让我们一起探索 AI 的无限可能',
            'header_subtitle_zh'           => '了解我们的专业团队与服务方案，找到适合您的合作方式',
            'header_cta_primary_text_zh'   => '常见问题',
            'header_cta_primary_url_zh'    => '/zh/faq/',
            'header_cta_secondary_text_zh' => '方案&价格',
            'header_cta_secondary_url_zh'  => '/zh/ai-solutions/',
        ],
        2523 => [
            'header_kicker_en'             => 'Ready to Elevate Your Intelligent Productivity?',
            'header_title_en'              => "Let's Explore the Possibilities of AI Together.",
            'header_subtitle_en'           => 'Discover our specialist team and service offerings to find the right way to work together.',
            'header_cta_primary_text_en'   => 'Explore FAQs',
            'header_cta_primary_url_en'    => '/en/faq-3/',
            'header_cta_secondary_text_en' => 'Explore Solutions & Pricing',
            'header_cta_secondary_url_en'  => '/en/ai-solutions-2/',
        ],
    ];

    $errors = [];
    $written = 0;

    foreach ($pages as $page_id => $fields) {
        $page = get_post($page_id);
        if (!($page instanceof WP_Post)) {
            $errors[] = 'missing page ' . $page_id;
            continue;
        }

        foreach ($fields as $field_name => $value) {
            $updated = update_field($field_name, $value, $page_id);
            if ($updated === false) {
                update_post_meta($page_id, $field_name, $value);
            }

            $rows = get_post_meta($page_id, $field_name, false);
            $actual = is_array($rows) && $rows ? (string) end($rows) : '';
            if ($actual !== (string) $value) {
                update_post_meta($page_id, $field_name, $value);
                $rows = get_post_meta($page_id, $field_name, false);
                $actual = is_array($rows) && $rows ? (string) end($rows) : '';
            }
            if ($actual !== (string) $value) {
                $errors[] = 'verify failed page=' . $page_id . ' field=' . $field_name;
                continue;
            }
            $written++;
        }

        if (function_exists('clean_post_cache')) {
            clean_post_cache($page_id);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($page_id, 'post_meta');
            wp_cache_delete($page_id, 'posts');
        }
    }

    if ($errors) {
        error_log('[hireai hero cta] failed: ' . implode('; ', array_slice($errors, 0, 20)));
        return;
    }

    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('hero cta migration v1');
    }

    update_option('hireai_hero_cta_v1', time(), false);
    error_log('[hireai hero cta] done');
}
add_action('init', 'hireai_hero_cta_v1', 21);
/* === v3.14.16 hero CTA sync end === */

/* === v3.14.23 hero restore + bottom CTA start === */
/**
 * Remove the hero meta written by hireai_hero_cta_v1 so the original
 * 13b0fab^ template defaults apply again. The homepage kept real meta in the
 * old design, so those values are written back explicitly.
 */
function hireai_hero_restore_v1() {
    if (get_option('hireai_hero_restore_v1') || get_option('hireai_hero_meta_clean_v1')) {
        return;
    }

    $hero_delete_keys = [
        1075 => [
            'about_hero_kicker_zh', 'about_hero_kicker_en',
            'about_hero_heading_zh', 'about_hero_heading_en',
            'about_hero_accent_zh', 'about_hero_accent_en',
            'about_hero_cta_1_label_zh', 'about_hero_cta_1_label_en',
            'about_hero_cta_1_url_zh', 'about_hero_cta_1_url_en',
            'about_hero_cta_2_label_zh', 'about_hero_cta_2_label_en',
            'about_hero_cta_2_url_zh', 'about_hero_cta_2_url_en',
        ],
        1077 => [
            'about_hero_kicker_zh', 'about_hero_kicker_en',
            'about_hero_heading_zh', 'about_hero_heading_en',
            'about_hero_accent_zh', 'about_hero_accent_en',
            'about_hero_cta_1_label_zh', 'about_hero_cta_1_label_en',
            'about_hero_cta_1_url_zh', 'about_hero_cta_1_url_en',
            'about_hero_cta_2_label_zh', 'about_hero_cta_2_label_en',
            'about_hero_cta_2_url_zh', 'about_hero_cta_2_url_en',
        ],
        680 => [
            'employees_hero_kicker_zh', 'employees_hero_kicker_en',
            'employees_hero_title_zh', 'employees_hero_title_en',
            'employees_hero_subtitle_zh', 'employees_hero_subtitle_en',
            'employees_hero_cta_1_label_zh', 'employees_hero_cta_1_label_en',
            'employees_hero_cta_1_url_zh', 'employees_hero_cta_1_url_en',
            'employees_hero_cta_2_label_zh', 'employees_hero_cta_2_label_en',
            'employees_hero_cta_2_url_zh', 'employees_hero_cta_2_url_en',
        ],
        2513 => [
            'employees_hero_kicker_zh', 'employees_hero_kicker_en',
            'employees_hero_title_zh', 'employees_hero_title_en',
            'employees_hero_subtitle_zh', 'employees_hero_subtitle_en',
            'employees_hero_cta_1_label_zh', 'employees_hero_cta_1_label_en',
            'employees_hero_cta_1_url_zh', 'employees_hero_cta_1_url_en',
            'employees_hero_cta_2_label_zh', 'employees_hero_cta_2_label_en',
            'employees_hero_cta_2_url_zh', 'employees_hero_cta_2_url_en',
        ],
        682 => [
            'header_kicker_zh', 'header_kicker_en',
            'header_title_zh', 'header_title_en',
            'header_subtitle_zh', 'header_subtitle_en',
            'hero_cta_primary_text_zh', 'hero_cta_primary_text_en',
            'hero_cta_primary_link_zh', 'hero_cta_primary_link_en',
            'hero_cta_secondary_text_zh', 'hero_cta_secondary_text_en',
            'hero_cta_secondary_link_zh', 'hero_cta_secondary_link_en',
        ],
        2515 => [
            'header_kicker_zh', 'header_kicker_en',
            'header_title_zh', 'header_title_en',
            'header_subtitle_zh', 'header_subtitle_en',
            'hero_cta_primary_text_zh', 'hero_cta_primary_text_en',
            'hero_cta_primary_link_zh', 'hero_cta_primary_link_en',
            'hero_cta_secondary_text_zh', 'hero_cta_secondary_text_en',
            'hero_cta_secondary_link_zh', 'hero_cta_secondary_link_en',
        ],
        684 => [
            'ci_hero_kicker_zh', 'ci_hero_kicker_en',
            'ci_hero_h1_pre_zh', 'ci_hero_h1_pre_en',
            'ci_hero_h1_em_zh', 'ci_hero_h1_em_en',
            'ci_hero_p_zh', 'ci_hero_p_en',
            'ci_hero_cta_1_label_zh', 'ci_hero_cta_1_label_en',
            'ci_hero_cta_1_url_zh', 'ci_hero_cta_1_url_en',
            'ci_hero_cta_2_label_zh', 'ci_hero_cta_2_label_en',
            'ci_hero_cta_2_url_zh', 'ci_hero_cta_2_url_en',
        ],
        2517 => [
            'ci_hero_kicker_zh', 'ci_hero_kicker_en',
            'ci_hero_h1_pre_zh', 'ci_hero_h1_pre_en',
            'ci_hero_h1_em_zh', 'ci_hero_h1_em_en',
            'ci_hero_p_zh', 'ci_hero_p_en',
            'ci_hero_cta_1_label_zh', 'ci_hero_cta_1_label_en',
            'ci_hero_cta_1_url_zh', 'ci_hero_cta_1_url_en',
            'ci_hero_cta_2_label_zh', 'ci_hero_cta_2_label_en',
            'ci_hero_cta_2_url_zh', 'ci_hero_cta_2_url_en',
        ],
        686 => [
            'header_kicker_zh', 'header_kicker_en',
            'header_title_zh', 'header_title_en',
            'header_subtitle_zh', 'header_subtitle_en',
            'header_cta_primary_text_zh', 'header_cta_primary_text_en',
            'header_cta_primary_url_zh', 'header_cta_primary_url_en',
            'header_cta_secondary_text_zh', 'header_cta_secondary_text_en',
            'header_cta_secondary_url_zh', 'header_cta_secondary_url_en',
        ],
        2521 => [
            'header_kicker_zh', 'header_kicker_en',
            'header_title_zh', 'header_title_en',
            'header_subtitle_zh', 'header_subtitle_en',
            'header_cta_primary_text_zh', 'header_cta_primary_text_en',
            'header_cta_primary_url_zh', 'header_cta_primary_url_en',
            'header_cta_secondary_text_zh', 'header_cta_secondary_text_en',
            'header_cta_secondary_url_zh', 'header_cta_secondary_url_en',
        ],
        688 => [
            'header_kicker_zh', 'header_kicker_en',
            'header_title_zh', 'header_title_en',
            'header_subtitle_zh', 'header_subtitle_en',
            'header_cta_primary_text_zh', 'header_cta_primary_text_en',
            'header_cta_primary_url_zh', 'header_cta_primary_url_en',
            'header_cta_secondary_text_zh', 'header_cta_secondary_text_en',
            'header_cta_secondary_url_zh', 'header_cta_secondary_url_en',
        ],
        2523 => [
            'header_kicker_zh', 'header_kicker_en',
            'header_title_zh', 'header_title_en',
            'header_subtitle_zh', 'header_subtitle_en',
            'header_cta_primary_text_zh', 'header_cta_primary_text_en',
            'header_cta_primary_url_zh', 'header_cta_primary_url_en',
            'header_cta_secondary_text_zh', 'header_cta_secondary_text_en',
            'header_cta_secondary_url_zh', 'header_cta_secondary_url_en',
        ],
    ];

    $home_fields = [
        678 => [
            'fp_hero_kicker_zh'           => '你无需钻研AI，也不会错过未来',
            'fp_hero_static_zh'           => '全程人工沟通交付',
            'fp_hero_accent_primary_zh'   => '让技术止于幕后',
            'fp_hero_accent_secondary_zh' => '',
            'fp_hero_accent_zh'           => '让技术止于幕后',
            'fp_hero_subtitle_zh'         => 'AI速度，真人温度',
            'fp_hero_cta_1_title_zh'      => '关于聘AI',
            'fp_hero_cta_1_url_zh'        => '/ai-employees/',
            'fp_hero_cta_2_title_zh'      => '洽谈咨询',
            'fp_hero_cta_2_url_zh'        => '/contact/',
        ],
        2506 => [
            'fp_hero_kicker_en'           => "You don't need to master AI — and you won't miss the future.",
            'fp_hero_static_en'           => 'Human communication, end to end.',
            'fp_hero_accent_primary_en'   => 'Technology stays behind the scenes.',
            'fp_hero_accent_secondary_en' => '',
            'fp_hero_accent_en'           => 'Technology stays behind the scenes.',
            'fp_hero_subtitle_en'         => 'AI speed, human warmth.',
            'fp_hero_cta_1_title_en'      => 'About HireAIPeople',
            'fp_hero_cta_1_url_en'        => '/ai-employees/',
            'fp_hero_cta_2_title_en'      => 'Talk to us',
            'fp_hero_cta_2_url_en'        => '/contact/',
        ],
    ];

    $errors = [];
    $touched = [];

    foreach ($hero_delete_keys as $page_id => $keys) {
        $page = get_post($page_id);
        if (!($page instanceof WP_Post)) {
            $errors[] = 'missing page ' . $page_id;
            continue;
        }
        foreach ($keys as $key) {
            delete_post_meta($page_id, $key);
            if (function_exists('metadata_exists') && metadata_exists('post', $page_id, $key)) {
                $errors[] = 'delete failed page=' . $page_id . ' field=' . $key;
            }
        }
        $touched[] = $page_id;
    }

    $write_field = static function ($page_id, $field_name, $value) {
        if (function_exists('update_field')) {
            update_field($field_name, $value, $page_id);
        }
        $rows = get_post_meta($page_id, $field_name, false);
        $actual = is_array($rows) && $rows ? (string) end($rows) : '';
        if ($actual !== (string) $value) {
            update_post_meta($page_id, $field_name, $value);
        }
        $rows = get_post_meta($page_id, $field_name, false);
        $actual = is_array($rows) && $rows ? (string) end($rows) : '';
        return $actual === (string) $value;
    };

    foreach ($home_fields as $page_id => $fields) {
        $page = get_post($page_id);
        if (!($page instanceof WP_Post)) {
            $errors[] = 'missing home page ' . $page_id;
            continue;
        }
        foreach ($fields as $field_name => $value) {
            if (!$write_field($page_id, $field_name, $value)) {
                $errors[] = 'verify failed page=' . $page_id . ' field=' . $field_name;
            }
        }
        $touched[] = $page_id;
    }

    foreach (array_unique($touched) as $page_id) {
        if (function_exists('clean_post_cache')) {
            clean_post_cache($page_id);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($page_id, 'post_meta');
            wp_cache_delete($page_id, 'posts');
        }
    }

    if ($errors) {
        error_log('[hireai hero restore] failed: ' . implode('; ', array_slice($errors, 0, 20)));
        return;
    }

    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('hero restore v1');
    }

    update_option('hireai_hero_restore_v1', time(), false);
    error_log('[hireai hero restore] done');
}
add_action('init', 'hireai_hero_restore_v1', 29);

/**
 * Write the approved bottom-CTA copy to all seven page pairs (14 physical
 * pages). Hero meta restoration is handled separately by
 * hireai_hero_restore_v1().
 */
function hireai_bottom_cta_v1() {
    if (get_option('hireai_bottom_cta_v1')) {
        return;
    }

    $cta_fields = [
        678 => [
            'fp_cta_kicker_zh'                 => 'AI + 人工，携手共创',
            'fp_cta_kicker_en'                 => 'Human Expertise + AI. Creating More Together.',
            'fp_cta_title_zh'                  => '即刻开启 AI 提效之旅',
            'fp_cta_title_en'                  => 'Start Your AI-Powered Productivity Journey Today.',
            'fp_cta_subtitle_zh'               => '轻装启程，快速落地',
            'fp_cta_subtitle_en'               => 'A simpler way to get started. Faster results, made real.',
            'fp_cta_button_label_zh'           => '了解方案&价格',
            'fp_cta_button_label_en'           => 'Explore Solutions & Pricing',
            'fp_cta_button_url_zh'             => '/zh/ai-solutions/',
            'fp_cta_button_url_en'             => '/en/ai-solutions-2/',
            'fp_cta_secondary_button_label_zh' => '联系人工顾问',
            'fp_cta_secondary_button_label_en' => 'Talk to a Human Expert',
            'fp_cta_secondary_button_url_zh'   => '/zh/contact/',
            'fp_cta_secondary_button_url_en'   => '/en/contact-2/',
        ],
        2506 => [
            'fp_cta_kicker_zh'                 => 'AI + 人工，携手共创',
            'fp_cta_kicker_en'                 => 'Human Expertise + AI. Creating More Together.',
            'fp_cta_title_zh'                  => '即刻开启 AI 提效之旅',
            'fp_cta_title_en'                  => 'Start Your AI-Powered Productivity Journey Today.',
            'fp_cta_subtitle_zh'               => '轻装启程，快速落地',
            'fp_cta_subtitle_en'               => 'A simpler way to get started. Faster results, made real.',
            'fp_cta_button_label_zh'           => '了解方案&价格',
            'fp_cta_button_label_en'           => 'Explore Solutions & Pricing',
            'fp_cta_button_url_zh'             => '/zh/ai-solutions/',
            'fp_cta_button_url_en'             => '/en/ai-solutions-2/',
            'fp_cta_secondary_button_label_zh' => '联系人工顾问',
            'fp_cta_secondary_button_label_en' => 'Talk to a Human Expert',
            'fp_cta_secondary_button_url_zh'   => '/zh/contact/',
            'fp_cta_secondary_button_url_en'   => '/en/contact-2/',
        ],
        1075 => [
            'about_cta_kicker_zh'          => '以人的专业，释放 AI 的价值',
            'about_cta_kicker_en'          => 'Human Expertise. Unlocking the Value of AI.',
            'about_cta_title_zh'           => '让专业与智能，共创更多可能',
            'about_cta_title_en'           => 'Where Expertise and Intelligence Create More Possibilities.',
            'about_cta_subtitle_zh'        => '连接人的经验与 AI 的能力，让每一个好想法都能走向实践',
            'about_cta_subtitle_en'        => 'We bring human experience and AI capabilities together to turn great ideas into reality.',
            'about_cta_primary_label_zh'   => '认识 AI 数字员工',
            'about_cta_primary_label_en'   => 'Meet Our AI Employees',
            'about_cta_primary_url_zh'     => '/zh/ai-employees/',
            'about_cta_primary_url_en'     => '/en/ai-employees-2/',
            'about_cta_secondary_label_zh' => '开启合作',
            'about_cta_secondary_label_en' => "Let's Work Together",
            'about_cta_secondary_url_zh'   => '/zh/contact/',
            'about_cta_secondary_url_en'   => '/en/contact-2/',
        ],
        1077 => [
            'about_cta_kicker_zh'          => '以人的专业，释放 AI 的价值',
            'about_cta_kicker_en'          => 'Human Expertise. Unlocking the Value of AI.',
            'about_cta_title_zh'           => '让专业与智能，共创更多可能',
            'about_cta_title_en'           => 'Where Expertise and Intelligence Create More Possibilities.',
            'about_cta_subtitle_zh'        => '连接人的经验与 AI 的能力，让每一个好想法都能走向实践',
            'about_cta_subtitle_en'        => 'We bring human experience and AI capabilities together to turn great ideas into reality.',
            'about_cta_primary_label_zh'   => '认识 AI 数字员工',
            'about_cta_primary_label_en'   => 'Meet Our AI Employees',
            'about_cta_primary_url_zh'     => '/zh/ai-employees/',
            'about_cta_primary_url_en'     => '/en/ai-employees-2/',
            'about_cta_secondary_label_zh' => '开启合作',
            'about_cta_secondary_label_en' => "Let's Work Together",
            'about_cta_secondary_url_zh'   => '/zh/contact/',
            'about_cta_secondary_url_en'   => '/en/contact-2/',
        ],
        680 => [
            'employees_cta_kicker_zh'          => '专业分工，智能协作',
            'employees_cta_kicker_en'          => 'Specialized Roles. Intelligent Collaboration.',
            'employees_cta_heading_zh'         => '认识幕后 AI 专业团队',
            'employees_cta_heading_en'         => 'Meet the AI Team Working Behind the Scenes.',
            'employees_cta_subtitle_zh'        => '从创意、内容到品牌与数字运营，让人工专家 + AI 员工协助您完成更多工作',
            'employees_cta_subtitle_en'        => 'From creative work and content to branding and digital operations, our human experts and AI employees work together to help you achieve more.',
            'employees_cta_primary_label_zh'   => '了解案例&洞察',
            'employees_cta_primary_label_en'   => 'Explore Cases & Insights',
            'employees_cta_primary_url_zh'     => '/zh/cases-insights/',
            'employees_cta_primary_url_en'     => '/en/cases-insights-2/',
            'employees_cta_secondary_label_zh' => '与顾问交流',
            'employees_cta_secondary_label_en' => 'Talk to an Expert',
            'employees_cta_secondary_url_zh'   => '/zh/contact/',
            'employees_cta_secondary_url_en'   => '/en/contact-2/',
        ],
        2513 => [
            'employees_cta_kicker_zh'          => '专业分工，智能协作',
            'employees_cta_kicker_en'          => 'Specialized Roles. Intelligent Collaboration.',
            'employees_cta_heading_zh'         => '认识幕后 AI 专业团队',
            'employees_cta_heading_en'         => 'Meet the AI Team Working Behind the Scenes.',
            'employees_cta_subtitle_zh'        => '从创意、内容到品牌与数字运营，让人工专家 + AI 员工协助您完成更多工作',
            'employees_cta_subtitle_en'        => 'From creative work and content to branding and digital operations, our human experts and AI employees work together to help you achieve more.',
            'employees_cta_primary_label_zh'   => '了解案例&洞察',
            'employees_cta_primary_label_en'   => 'Explore Cases & Insights',
            'employees_cta_primary_url_zh'     => '/zh/cases-insights/',
            'employees_cta_primary_url_en'     => '/en/cases-insights-2/',
            'employees_cta_secondary_label_zh' => '与顾问交流',
            'employees_cta_secondary_label_en' => 'Talk to an Expert',
            'employees_cta_secondary_url_zh'   => '/zh/contact/',
            'employees_cta_secondary_url_en'   => '/en/contact-2/',
        ],
        682 => [
            'final_cta_kicker_zh'          => '按需选择，灵活合作',
            'final_cta_kicker_en'          => 'Flexible Options. Tailored Collaboration.',
            'final_cta_title_zh'           => '找到适合您的 AI 解决方案',
            'final_cta_title_en'           => 'Find the Right AI Solution for Your Needs.',
            'final_cta_subtitle_zh'        => '从明确需求到实际交付，以灵活的服务方案，让 AI 能力真正落地',
            'final_cta_subtitle_en'        => 'From understanding your needs to delivering practical results, our flexible services turn AI capabilities into real-world value.',
            'final_cta_primary_text_zh'    => '查看常见问题',
            'final_cta_primary_text_en'    => 'Explore FAQs',
            'final_cta_primary_url_zh'     => '/zh/faq/',
            'final_cta_primary_url_en'     => '/en/faq-3/',
            'final_cta_secondary_text_zh'  => '定制专属方案',
            'final_cta_secondary_text_en'  => 'Build Your Custom Solution',
            'final_cta_secondary_url_zh'   => '/zh/contact/',
            'final_cta_secondary_url_en'   => '/en/contact-2/',
        ],
        2515 => [
            'final_cta_kicker_zh'          => '按需选择，灵活合作',
            'final_cta_kicker_en'          => 'Flexible Options. Tailored Collaboration.',
            'final_cta_title_zh'           => '找到适合您的 AI 解决方案',
            'final_cta_title_en'           => 'Find the Right AI Solution for Your Needs.',
            'final_cta_subtitle_zh'        => '从明确需求到实际交付，以灵活的服务方案，让 AI 能力真正落地',
            'final_cta_subtitle_en'        => 'From understanding your needs to delivering practical results, our flexible services turn AI capabilities into real-world value.',
            'final_cta_primary_text_zh'    => '查看常见问题',
            'final_cta_primary_text_en'    => 'Explore FAQs',
            'final_cta_primary_url_zh'     => '/zh/faq/',
            'final_cta_primary_url_en'     => '/en/faq-3/',
            'final_cta_secondary_text_zh'  => '定制专属方案',
            'final_cta_secondary_text_en'  => 'Build Your Custom Solution',
            'final_cta_secondary_url_zh'   => '/zh/contact/',
            'final_cta_secondary_url_en'   => '/en/contact-2/',
        ],
        684 => [
            'ci_consult_kicker_zh'   => '真实实践，持续探索',
            'ci_consult_kicker_en'   => 'Real-World Practice. Continuous Exploration.',
            'ci_consult_h2_zh'       => '看见 AI 创造的真实价值',
            'ci_consult_h2_en'       => 'See the Real Value AI Can Create.',
            'ci_consult_p_zh'        => '从实际合作案例到行业趋势洞察，探索 AI 与专业经验结合的更多可能',
            'ci_consult_p_en'        => "From real client projects to industry insights, discover what's possible when AI meets human expertise.",
            'ci_consult_btn_zh'      => '方案&价格',
            'ci_consult_btn_en'      => 'Explore Solutions & Pricing',
            'ci_consult_btn_url_zh'  => '/zh/ai-solutions/',
            'ci_consult_btn_url_en'  => '/en/ai-solutions-2/',
            'ci_consult_btn2_zh'     => '开启合作',
            'ci_consult_btn2_en'     => "Let's Work Together",
            'ci_consult_btn2_url_zh' => '/zh/contact/',
            'ci_consult_btn2_url_en' => '/en/contact-2/',
        ],
        2517 => [
            'ci_consult_kicker_zh'   => '真实实践，持续探索',
            'ci_consult_kicker_en'   => 'Real-World Practice. Continuous Exploration.',
            'ci_consult_h2_zh'       => '看见 AI 创造的真实价值',
            'ci_consult_h2_en'       => 'See the Real Value AI Can Create.',
            'ci_consult_p_zh'        => '从实际合作案例到行业趋势洞察，探索 AI 与专业经验结合的更多可能',
            'ci_consult_p_en'        => "From real client projects to industry insights, discover what's possible when AI meets human expertise.",
            'ci_consult_btn_zh'      => '方案&价格',
            'ci_consult_btn_en'      => 'Explore Solutions & Pricing',
            'ci_consult_btn_url_zh'  => '/zh/ai-solutions/',
            'ci_consult_btn_url_en'  => '/en/ai-solutions-2/',
            'ci_consult_btn2_zh'     => '开启合作',
            'ci_consult_btn2_en'     => "Let's Work Together",
            'ci_consult_btn2_url_zh' => '/zh/contact/',
            'ci_consult_btn2_url_en' => '/en/contact-2/',
        ],
        686 => [
            'cta_kicker_zh'     => '了解更多，安心开始',
            'cta_kicker_en'     => 'Know More. Start with Confidence.',
            'cta_title_zh'      => '关于 AI 合作，您想知道的都在这里',
            'cta_title_en'      => 'Everything You Want to Know About Working with AI.',
            'cta_sub_zh'        => '从服务流程到交付方式，欢迎沟通任何问题',
            'cta_sub_en'        => "From service workflows to project delivery, we're here to answer your questions.",
            'cta_btn_label_zh'  => '方案&价格',
            'cta_btn_label_en'  => 'Explore Solutions & Pricing',
            'cta_btn_url_zh'    => '/zh/ai-solutions/',
            'cta_btn_url_en'    => '/en/ai-solutions-2/',
            'cta_link_label_zh' => '联系顾问',
            'cta_link_label_en' => 'Talk to an Expert',
            'cta_link_url_zh'   => '/zh/contact/',
            'cta_link_url_en'   => '/en/contact-2/',
        ],
        2521 => [
            'cta_kicker_zh'     => '了解更多，安心开始',
            'cta_kicker_en'     => 'Know More. Start with Confidence.',
            'cta_title_zh'      => '关于 AI 合作，您想知道的都在这里',
            'cta_title_en'      => 'Everything You Want to Know About Working with AI.',
            'cta_sub_zh'        => '从服务流程到交付方式，欢迎沟通任何问题',
            'cta_sub_en'        => "From service workflows to project delivery, we're here to answer your questions.",
            'cta_btn_label_zh'  => '方案&价格',
            'cta_btn_label_en'  => 'Explore Solutions & Pricing',
            'cta_btn_url_zh'    => '/zh/ai-solutions/',
            'cta_btn_url_en'    => '/en/ai-solutions-2/',
            'cta_link_label_zh' => '联系顾问',
            'cta_link_label_en' => 'Talk to an Expert',
            'cta_link_url_zh'   => '/zh/contact/',
            'cta_link_url_en'   => '/en/contact-2/',
        ],
        688 => [
            'contact_cta_kicker_zh'          => '准备好提升智能生产力了吗',
            'contact_cta_kicker_en'          => 'Ready to Elevate Your Intelligent Productivity?',
            'contact_cta_title_zh'           => '让我们一起探索 AI 的无限可能',
            'contact_cta_title_en'           => "Let's Explore the Possibilities of AI Together.",
            'contact_cta_subtitle_zh'        => '了解我们的专业团队与服务方案，找到适合您的合作方式',
            'contact_cta_subtitle_en'        => 'Discover our specialist team and service offerings to find the right way to work together.',
            'contact_cta_primary_label_zh'   => '常见问题',
            'contact_cta_primary_label_en'   => 'Explore FAQs',
            'contact_cta_primary_url_zh'     => '/zh/faq/',
            'contact_cta_primary_url_en'     => '/en/faq-3/',
            'contact_cta_secondary_label_zh' => '方案&价格',
            'contact_cta_secondary_label_en' => 'Explore Solutions & Pricing',
            'contact_cta_secondary_url_zh'   => '/zh/ai-solutions/',
            'contact_cta_secondary_url_en'   => '/en/ai-solutions-2/',
        ],
        2523 => [
            'contact_cta_kicker_zh'          => '准备好提升智能生产力了吗',
            'contact_cta_kicker_en'          => 'Ready to Elevate Your Intelligent Productivity?',
            'contact_cta_title_zh'           => '让我们一起探索 AI 的无限可能',
            'contact_cta_title_en'           => "Let's Explore the Possibilities of AI Together.",
            'contact_cta_subtitle_zh'        => '了解我们的专业团队与服务方案，找到适合您的合作方式',
            'contact_cta_subtitle_en'        => 'Discover our specialist team and service offerings to find the right way to work together.',
            'contact_cta_primary_label_zh'   => '常见问题',
            'contact_cta_primary_label_en'   => 'Explore FAQs',
            'contact_cta_primary_url_zh'     => '/zh/faq/',
            'contact_cta_primary_url_en'     => '/en/faq-3/',
            'contact_cta_secondary_label_zh' => '方案&价格',
            'contact_cta_secondary_label_en' => 'Explore Solutions & Pricing',
            'contact_cta_secondary_url_zh'   => '/zh/ai-solutions/',
            'contact_cta_secondary_url_en'   => '/en/ai-solutions-2/',
        ],
    ];

    $errors = [];
    $written = 0;

    foreach ($cta_fields as $page_id => $fields) {
        $page = get_post($page_id);
        if (!($page instanceof WP_Post)) {
            $errors[] = 'missing page ' . $page_id;
            continue;
        }

        foreach ($fields as $field_name => $value) {
            if (function_exists('update_field')) {
                update_field($field_name, $value, $page_id);
            }
            $rows = get_post_meta($page_id, $field_name, false);
            $actual = is_array($rows) && $rows ? (string) end($rows) : '';
            if ($actual !== (string) $value) {
                update_post_meta($page_id, $field_name, $value);
            }
            $rows = get_post_meta($page_id, $field_name, false);
            $actual = is_array($rows) && $rows ? (string) end($rows) : '';
            if ($actual !== (string) $value) {
                $errors[] = 'verify failed page=' . $page_id . ' field=' . $field_name;
                continue;
            }
            $written++;
        }

        if (function_exists('clean_post_cache')) {
            clean_post_cache($page_id);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($page_id, 'post_meta');
            wp_cache_delete($page_id, 'posts');
        }
    }

    if ($errors) {
        error_log('[hireai bottom cta] failed: ' . implode('; ', array_slice($errors, 0, 20)));
        return;
    }

    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('bottom cta migration v1');
    }

    update_option('hireai_bottom_cta_v1', time(), false);
    error_log('[hireai bottom cta] done');
    error_log('[hireai bottom cta] fields=' . $written);
}
add_action('init', 'hireai_bottom_cta_v1', 30);
/* === v3.14.23 hero restore + bottom CTA end === */

/* === v3.14.25 hero meta clean start === */
/**
 * Remove every hero meta value written by hireai_hero_cta_v1() (and the
 * homepage snapshot written by hireai_hero_restore_v1()) so the v3.14.13
 * template + ACF defaults render again. Bottom-CTA keys are not touched.
 */
function hireai_hero_meta_clean_v1() {
    if (get_option('hireai_hero_meta_clean_v1')) {
        return;
    }

    /* Never delete manually managed hero meta on sites where neither of the
       v3.14.16/v3.14.23 hero migrations ever ran. */
    if (!get_option('hireai_hero_cta_v1') && !get_option('hireai_hero_restore_v1')) {
        update_option('hireai_hero_meta_clean_v1', time(), false);
        error_log('[hireai hero meta clean] skipped: no hero migration found');
        return;
    }

    $home_keys = [
        'fp_hero_kicker', 'fp_hero_static', 'fp_hero_accent_primary',
        'fp_hero_accent_secondary', 'fp_hero_accent', 'fp_hero_subtitle',
        'fp_hero_cta_1_title', 'fp_hero_cta_1_url',
        'fp_hero_cta_2_title', 'fp_hero_cta_2_url',
    ];
    $about_keys = [
        'about_hero_kicker', 'about_hero_heading', 'about_hero_accent',
        'about_hero_cta_1_label', 'about_hero_cta_1_url',
        'about_hero_cta_2_label', 'about_hero_cta_2_url',
    ];
    $employees_keys = [
        'employees_hero_kicker', 'employees_hero_title', 'employees_hero_subtitle',
        'employees_hero_cta_1_label', 'employees_hero_cta_1_url',
        'employees_hero_cta_2_label', 'employees_hero_cta_2_url',
    ];
    $solutions_keys = [
        'header_kicker', 'header_title', 'header_subtitle',
        'hero_cta_primary_text', 'hero_cta_primary_link',
        'hero_cta_secondary_text', 'hero_cta_secondary_link',
    ];
    $cases_keys = [
        'ci_hero_kicker', 'ci_hero_h1_pre', 'ci_hero_h1_em', 'ci_hero_p',
        'ci_hero_cta_1_label', 'ci_hero_cta_1_url',
        'ci_hero_cta_2_label', 'ci_hero_cta_2_url',
    ];
    $faq_keys = [
        'header_kicker', 'header_title', 'header_subtitle',
        'header_cta_primary_text', 'header_cta_primary_url',
        'header_cta_secondary_text', 'header_cta_secondary_url',
    ];

    $hero_keys = [];
    foreach ([678, 2506] as $page_id) {
        $hero_keys[$page_id] = [];
        foreach ($home_keys as $base) {
            $hero_keys[$page_id][] = $base . '_zh';
            $hero_keys[$page_id][] = $base . '_en';
        }
    }
    foreach ([1075, 1077] as $page_id) {
        $hero_keys[$page_id] = [];
        foreach ($about_keys as $base) {
            $hero_keys[$page_id][] = $base . '_zh';
            $hero_keys[$page_id][] = $base . '_en';
        }
    }
    foreach ([680, 2513] as $page_id) {
        $hero_keys[$page_id] = [];
        foreach ($employees_keys as $base) {
            $hero_keys[$page_id][] = $base . '_zh';
            $hero_keys[$page_id][] = $base . '_en';
        }
    }
    foreach ([682, 2515] as $page_id) {
        $hero_keys[$page_id] = [];
        foreach ($solutions_keys as $base) {
            $hero_keys[$page_id][] = $base . '_zh';
            $hero_keys[$page_id][] = $base . '_en';
        }
    }
    foreach ([684, 2517] as $page_id) {
        $hero_keys[$page_id] = [];
        foreach ($cases_keys as $base) {
            $hero_keys[$page_id][] = $base . '_zh';
            $hero_keys[$page_id][] = $base . '_en';
        }
    }
    foreach ([686, 2521, 688, 2523] as $page_id) {
        $hero_keys[$page_id] = [];
        foreach ($faq_keys as $base) {
            $hero_keys[$page_id][] = $base . '_zh';
            $hero_keys[$page_id][] = $base . '_en';
        }
    }

    $deleted = 0;
    $skipped = [];
    $errors  = [];

    foreach ($hero_keys as $page_id => $keys) {
        $page = get_post($page_id);
        if (!($page instanceof WP_Post)) {
            $skipped[] = $page_id;
            continue;
        }

        foreach (array_unique($keys) as $key) {
            $rows  = get_post_meta($page_id, $key, false);
            $count = is_array($rows) ? count($rows) : 0;
            delete_post_meta($page_id, $key);

            if (function_exists('metadata_exists') && metadata_exists('post', $page_id, $key)) {
                $errors[] = 'delete failed page=' . $page_id . ' field=' . $key;
                continue;
            }
            $deleted += $count;
        }

        if (function_exists('clean_post_cache')) {
            clean_post_cache($page_id);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($page_id, 'post_meta');
            wp_cache_delete($page_id, 'posts');
        }
    }

    if ($errors) {
        error_log('[hireai hero meta clean] failed: ' . implode('; ', array_slice($errors, 0, 20)));
        return;
    }

    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('hero meta clean v1');
    }

    update_option('hireai_hero_meta_clean_v1', time(), false);
    error_log('[hireai hero meta clean] done');
    error_log('[hireai hero meta clean] deleted=' . $deleted . ' skipped=' . implode(',', $skipped));
}
add_action('init', 'hireai_hero_meta_clean_v1', 31);
/* === v3.14.25 hero meta clean end === */

/* === v3.14.27 employees hero meta sync start === */
/**
 * Collapse duplicate AI employees hero meta rows onto the final copy.
 *
 * Older edits appended a second value under the same meta key while leaving
 * the old value in the first row. get_post_meta(..., true) only returns the
 * first row, so the template kept rendering the old copy. update_post_meta()
 * updates every existing row for the key, and adds one when none exists.
 */
function hireai_employees_hero_meta_sync_v1() {
    $done_option = 'hireai_employees_hero_meta_sync_v1';
    $lock_key    = 'hireai_employees_hero_meta_sync_v1_lock';

    if (get_option($done_option)) {
        return;
    }
    if (get_transient($lock_key)) {
        return;
    }
    set_transient($lock_key, 1, 10 * MINUTE_IN_SECONDS);

    $targets = [
        680 => [
            'lookbook_hero_title_zh'    => '认识你的AI智能团队',
            'lookbook_hero_subtitle_zh' => 'AI 交付作业，我们交付作品',
            'lookbook_hero_note_zh'     => '复杂止于幕后',
        ],
        2513 => [
            'lookbook_hero_title_en'    => 'AI Does the Work, We Deliver the craft',
            'lookbook_hero_subtitle_en' => 'Complexity Stays Backstage',
            'lookbook_hero_note_en'     => 'Complexity Stays Backstage.',
        ],
    ];

    $report = [];
    $errors = [];

    foreach ($targets as $page_id => $fields) {
        $page = get_post($page_id);
        if (!($page instanceof WP_Post)) {
            $errors[] = 'page missing: ' . $page_id;
            continue;
        }

        foreach ($fields as $key => $target_value) {
            $before_rows  = get_post_meta($page_id, $key, false);
            $before_count = is_array($before_rows) ? count($before_rows) : 0;

            $needs_update = (0 === $before_count);
            if (!$needs_update) {
                foreach ($before_rows as $before_value) {
                    if ((string) $before_value !== (string) $target_value) {
                        $needs_update = true;
                        break;
                    }
                }
            }

            if ($needs_update) {
                update_post_meta((int) $page_id, $key, $target_value);
                if (function_exists('wp_cache_delete')) {
                    wp_cache_delete((int) $page_id, 'post_meta');
                }
            }

            $after_rows  = get_post_meta($page_id, $key, false);
            $after_count = is_array($after_rows) ? count($after_rows) : 0;
            $final_value = $after_count > 0 ? (string) $after_rows[0] : '';

            $report[] = [
                'page'         => $page_id,
                'key'          => $key,
                'before_count' => $before_count,
                'after_count'  => $after_count,
                'final_value'  => $final_value,
            ];

            if (0 === $after_count) {
                $errors[] = 'no value after update page=' . $page_id . ' field=' . $key;
                continue;
            }
            foreach ($after_rows as $after_row) {
                if ((string) $after_row !== (string) $target_value) {
                    $errors[] = 'value mismatch page=' . $page_id . ' field=' . $key;
                    break;
                }
            }
        }
    }

    error_log('[hireai employees hero sync] ' . wp_json_encode($report));

    if ($errors) {
        error_log('[hireai employees hero sync] failed: ' . implode('; ', array_slice($errors, 0, 20)));
        return;
    }

    foreach (array_keys($targets) as $page_id) {
        if (function_exists('clean_post_cache')) {
            clean_post_cache($page_id);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($page_id, 'post_meta');
            wp_cache_delete($page_id, 'posts');
        }
        if (function_exists('acf_flush_value_cache')) {
            acf_flush_value_cache($page_id);
        }
    }

    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('employees hero meta sync v1');
    }

    update_option($done_option, time(), false);
    delete_transient($lock_key);
    error_log('[hireai employees hero sync] done');
}
add_action('init', 'hireai_employees_hero_meta_sync_v1', 32);
/* === v3.14.27 employees hero meta sync end === */

/* === v3.14.28 employees hero meta final start === */
/**
 * Write the final AI employees hero copy into both meta schemas.
 *
 * The page template reads employees_* first and falls back to lookbook_*;
 * older edits also left duplicate rows under the same key. update_post_meta()
 * rewrites every existing row for a key (and adds one when absent), so both
 * prefixes end up with the same final value regardless of read order.
 */
function hireai_employees_hero_meta_final_v1() {
    $done_option = 'hireai_employees_hero_meta_final_v1';
    $lock_key    = 'hireai_employees_hero_meta_final_v1_lock';

    if (get_option($done_option)) {
        return;
    }
    if (get_transient($lock_key)) {
        return;
    }
    set_transient($lock_key, 1, 10 * MINUTE_IN_SECONDS);

    $targets = [
        680 => [
            'employees_hero_kicker_zh'   => '认识你的AI智能团队',
            'employees_hero_title_zh'    => 'AI 交付作业，我们交付作品',
            'employees_hero_subtitle_zh' => '复杂止于幕后',
            'lookbook_hero_kicker_zh'    => '认识你的AI智能团队',
            'lookbook_hero_title_zh'     => 'AI 交付作业，我们交付作品',
            'lookbook_hero_subtitle_zh'  => '复杂止于幕后',
        ],
        2513 => [
            'employees_hero_kicker_en'   => 'Meet your AI teammates',
            'employees_hero_title_en'    => 'AI Does the Work, We Deliver the craft',
            'employees_hero_subtitle_en' => 'Complexity Stays Backstage',
            'lookbook_hero_kicker_en'    => 'Meet your AI teammates',
            'lookbook_hero_title_en'     => 'AI Does the Work, We Deliver the craft',
            'lookbook_hero_subtitle_en'  => 'Complexity Stays Backstage',
        ],
    ];

    $report = [];
    $errors = [];

    foreach ($targets as $page_id => $fields) {
        $page = get_post($page_id);
        if (!($page instanceof WP_Post)) {
            $errors[] = 'page missing: ' . $page_id;
            continue;
        }

        foreach ($fields as $key => $target_value) {
            $before_rows  = get_post_meta($page_id, $key, false);
            $before_count = is_array($before_rows) ? count($before_rows) : 0;

            $needs_update = (0 === $before_count);
            if (!$needs_update) {
                foreach ($before_rows as $before_value) {
                    if ((string) $before_value !== (string) $target_value) {
                        $needs_update = true;
                        break;
                    }
                }
            }

            if ($needs_update) {
                update_post_meta((int) $page_id, $key, $target_value);
                if (function_exists('wp_cache_delete')) {
                    wp_cache_delete((int) $page_id, 'post_meta');
                }
            }

            $after_rows  = get_post_meta($page_id, $key, false);
            $after_count = is_array($after_rows) ? count($after_rows) : 0;
            $final_value = $after_count > 0 ? (string) $after_rows[0] : '';

            $report[] = [
                'page'         => $page_id,
                'key'          => $key,
                'before_count' => $before_count,
                'after_count'  => $after_count,
                'final_value'  => $final_value,
            ];

            if (0 === $after_count) {
                $errors[] = 'no value after update page=' . $page_id . ' field=' . $key;
                continue;
            }
            foreach ($after_rows as $after_row) {
                if ((string) $after_row !== (string) $target_value) {
                    $errors[] = 'value mismatch page=' . $page_id . ' field=' . $key;
                    break;
                }
            }
        }
    }

    error_log('[hireai employees hero final] ' . wp_json_encode($report));

    if ($errors) {
        error_log('[hireai employees hero final] failed: ' . implode('; ', array_slice($errors, 0, 20)));
        return;
    }

    foreach (array_keys($targets) as $page_id) {
        if (function_exists('clean_post_cache')) {
            clean_post_cache($page_id);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($page_id, 'post_meta');
            wp_cache_delete($page_id, 'posts');
        }
        if (function_exists('acf_flush_value_cache')) {
            acf_flush_value_cache($page_id);
        }
    }

    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('employees hero meta final v1');
    }

    update_option($done_option, time(), false);
    delete_transient($lock_key);
    error_log('[hireai employees hero final] done');
}
add_action('init', 'hireai_employees_hero_meta_final_v1', 33);
/* === v3.14.28 employees hero meta final end === */

/* === v3.14.30 home perf meta migration start === */
/**
 * One-shot migration: dedupe duplicate meta rows on the front page and point
 * six ACF image fields at their WebP replacements.
 *
 * XML-RPC metaWeblog.editPost appended every custom field a second time, so
 * page 678 carried 760 meta rows (each key duplicated with the same value).
 * ACF reads the first row, which kept the page working but left duplicate
 * values in the editor. Only rows whose value matches an earlier row of the
 * same key are removed; rows with different values are left untouched.
 * `_key` reference rows are deduped the same way, never deleted wholesale.
 */
function hireai_perf_meta_migration_v1() {
    if ('1' === (string) get_option('hireai_perf_meta_migration_v1_done')) {
        return;
    }
    if (get_transient('hireai_perf_meta_migration_v1_lock')) {
        return;
    }
    set_transient('hireai_perf_meta_migration_v1_lock', 1, 10 * MINUTE_IN_SECONDS);

    global $wpdb;

    $post_id       = 678;
    $backup_name   = 'hireai-meta-dedupe-20261212';
    $image_targets = [
        'fp_hero_image_zh'        => 3340,
        'fp_hero_image_en'        => 3340,
        'fp_prod1_image_zh'       => 3341,
        'fp_prod1_image_en'       => 3341,
        'fp_prod2_image_zh'       => 3342,
        'fp_prod2_image_en'       => 3342,
        'fp_prod3_image_zh'       => 3343,
        'fp_prod3_image_en'       => 3343,
        'fp_case2_image_zh'       => 3332,
        'fp_case2_image_en'       => 3332,
        'fp_case_major_image_zh'  => 3333,
        'fp_case_major_image_en'  => 3333,
    ];

    $summary = [
        'post_id'          => $post_id,
        'backup_path'      => '',
        'backup_rows'      => 0,
        'before_total'     => 0,
        'dedupe_keys'      => 0,
        'deleted_rows'     => 0,
        'kept_multi_keys'  => [],
        'dedupe_verify'    => [],
        'images'           => [],
        'image_skipped'    => [],
    ];

    try {
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id ASC",
                $post_id
            )
        );
        if (!is_array($rows)) {
            error_log('[hireai v3.14.30] meta migration aborted: cannot read postmeta');
            return;
        }

        $summary['before_total'] = count($rows);

        $by_key = [];
        foreach ($rows as $row) {
            $key = (string) $row->meta_key;
            if (!isset($by_key[$key])) {
                $by_key[$key] = [];
            }
            $by_key[$key][] = [
                'meta_id' => (int) $row->meta_id,
                'value'   => (string) $row->meta_value,
            ];
        }

        $delete_rows    = [];
        $dedupe_before  = [];
        $kept_multi     = [];

        foreach ($by_key as $key => $entries) {
            $count = count($entries);
            if ($count < 2) {
                continue;
            }

            $values = [];
            foreach ($entries as $entry) {
                $values[] = $entry['value'];
            }
            if (1 !== count(array_unique($values))) {
                $kept_multi[$key] = $count;
                continue;
            }

            $dedupe_before[$key] = $count;
            foreach (array_slice($entries, 1) as $entry) {
                $delete_rows[] = [
                    'meta_id' => $entry['meta_id'],
                    'key'     => $key,
                    'value'   => $entry['value'],
                ];
            }
        }

        $summary['kept_multi_keys'] = $kept_multi;

        $upload_dir = wp_upload_dir();
        if (!empty($upload_dir['error']) || empty($upload_dir['basedir']) || !is_dir($upload_dir['basedir'])) {
            error_log('[hireai v3.14.30] meta migration aborted: uploads dir unavailable');
            return;
        }

        $backup_path = trailingslashit($upload_dir['basedir']) . $backup_name . '.json';
        if (file_exists($backup_path)) {
            $stamp       = gmdate('His');
            $backup_path = trailingslashit($upload_dir['basedir']) . $backup_name . '-' . $stamp . '.json';
            $attempt     = 1;
            while (file_exists($backup_path) && $attempt <= 10) {
                $backup_path = trailingslashit($upload_dir['basedir']) . $backup_name . '-' . $stamp . '-' . $attempt . '.json';
                $attempt++;
            }
            if (file_exists($backup_path)) {
                $backup_path = trailingslashit($upload_dir['basedir']) . $backup_name . '-' . $stamp . '-' . uniqid() . '.json';
            }
        }

        $backup_payload = [
            'post_id'    => $post_id,
            'created_at' => gmdate('c'),
            'row_count'  => count($delete_rows),
            'rows'       => $delete_rows,
        ];
        $json_flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $json_flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        $encoded = wp_json_encode($backup_payload, $json_flags);
        if (false === $encoded) {
            error_log('[hireai v3.14.30] meta migration aborted: backup encode failed');
            return;
        }
        if (false === file_put_contents($backup_path, $encoded)) {
            error_log('[hireai v3.14.30] meta migration aborted: backup write failed: ' . $backup_path);
            return;
        }

        $summary['backup_path'] = $backup_path;
        $summary['backup_rows'] = count($delete_rows);

        foreach ($delete_rows as $row) {
            $deleted = delete_metadata_by_mid('post', $row['meta_id']);
            if (false === $deleted) {
                error_log('[hireai v3.14.30] meta migration aborted: delete failed meta_id=' . $row['meta_id'] . ' key=' . $row['key']);
                return;
            }
        }

        wp_cache_delete($post_id, 'post_meta');
        $after_meta = get_post_meta($post_id);
        if (!is_array($after_meta)) {
            error_log('[hireai v3.14.30] meta migration aborted: cannot re-read postmeta');
            return;
        }

        $verify_errors = [];
        foreach ($dedupe_before as $key => $before_count) {
            $after_count = isset($after_meta[$key]) && is_array($after_meta[$key]) ? count($after_meta[$key]) : 0;
            $summary['dedupe_verify'][] = $key . ': before=' . $before_count . ' after=' . $after_count;
            if (1 !== $after_count) {
                $verify_errors[] = 'key=' . $key . ' before=' . $before_count . ' after=' . $after_count;
            }
        }
        if ($verify_errors) {
            error_log('[hireai v3.14.30] meta migration aborted: dedupe verify failed: ' . implode('; ', array_slice($verify_errors, 0, 20)));
            return;
        }

        $summary['dedupe_keys']  = count($dedupe_before);
        $summary['deleted_rows'] = count($delete_rows);

        foreach ($image_targets as $key => $new_id) {
            if (!metadata_exists('post', $post_id, $key)) {
                $summary['image_skipped'][] = $key . ': missing';
                continue;
            }

            $new_url = wp_get_attachment_url($new_id);
            $new_mime = get_post_mime_type($new_id);
            if (!$new_url || 'image/webp' !== $new_mime) {
                error_log('[hireai v3.14.30] meta migration: skip ' . $key . ' new_id=' . $new_id . ' url=' . ($new_url ? 'yes' : 'no') . ' mime=' . (string) $new_mime);
                $summary['image_skipped'][] = $key . ': invalid attachment ' . $new_id;
                continue;
            }

            $before_rows = get_post_meta($post_id, $key, false);
            $old_value   = (!empty($before_rows) && is_array($before_rows)) ? (string) $before_rows[0] : '';

            update_post_meta($post_id, $key, (string) $new_id);
            wp_cache_delete($post_id, 'post_meta');

            $after_rows = get_post_meta($post_id, $key, false);
            $final_value = (!empty($after_rows) && is_array($after_rows)) ? (string) $after_rows[0] : '';
            $summary['images'][$key] = ['old' => $old_value, 'new' => $final_value];

            if ($final_value !== (string) $new_id) {
                error_log('[hireai v3.14.30] meta migration aborted: image update failed ' . $key . ' expected=' . $new_id . ' actual=' . $final_value);
                return;
            }
        }

        clean_post_cache($post_id);
        wp_cache_delete($post_id, 'post_meta');
        wp_cache_delete($post_id, 'posts');
        if (function_exists('wp_cache_delete_group')) {
            wp_cache_delete_group('acf_field_values');
        }
        if (function_exists('acf_get_store')) {
            $acf_values_store = acf_get_store('values');
            if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
                $acf_values_store->reset();
            }
        }
        if (function_exists('acf_flush_value_cache')) {
            acf_flush_value_cache($post_id);
        }
        if (function_exists('hireai_purge_front_cache')) {
            hireai_purge_front_cache('perf meta migration v1');
        }

        update_option('hireai_perf_meta_migration_v1_done', '1', false);
        error_log('[hireai v3.14.30] meta migration: ' . wp_json_encode($summary));
    } finally {
        delete_transient('hireai_perf_meta_migration_v1_lock');
    }
}
add_action('init', 'hireai_perf_meta_migration_v1', 34);
/* === v3.14.30 home perf meta migration end === */

/* === v3.14.31 home cap card migration start === */
function hireai_home_cap_card_migration_v1() {
    $done_option   = 'hireai_home_cap_card_v1_done';
    $backup_option = 'hireai_home_cap_card_v1_backup';
    $lock_key      = 'hireai_home_cap_card_v1_lock';

    if (get_option($done_option)) {
        return;
    }
    if (get_transient($lock_key)) {
        return;
    }
    set_transient($lock_key, 1, 10 * MINUTE_IN_SECONDS);

    if (!function_exists('get_field') || !function_exists('pll_get_post')) {
        error_log('[hireai home cap card] skipped: ACF or Polylang unavailable');
        return;
    }

    $front_option_id = absint(get_option('page_on_front'));
    $zh_page_id      = 0;
    $en_page_id      = 0;

    if ($front_option_id) {
        $front_language = function_exists('pll_get_post_language')
            ? (string) pll_get_post_language($front_option_id)
            : '';
        if ('en' === $front_language) {
            $en_page_id = $front_option_id;
            $zh_page_id = absint(pll_get_post($front_option_id, 'zh'));
        } else {
            $zh_page_id = $front_option_id;
            $en_page_id = absint(pll_get_post($front_option_id, 'en'));
        }
    }

    if (!$zh_page_id || !get_post($zh_page_id)) {
        $zh_page_id = 678;
    }
    if (!$en_page_id || !get_post($en_page_id)) {
        $en_page_id = 2506;
    }

    $errors = [];
    foreach (['zh' => $zh_page_id, 'en' => $en_page_id] as $language => $page_id) {
        if (!get_post($page_id)) {
            $errors[] = 'missing page ' . $language . '=' . $page_id;
        }
    }
    if ($errors) {
        error_log('[hireai home cap card] failed: ' . implode('; ', $errors));
        return;
    }

    $cap_fields = [
        'zh' => [
            'fp_cap_card_title_zh' => '从通用 AI，到专业执行',
            'fp_cap_card_sub_zh'   => '专业化 AI 数字员工不只是角色设定，更是一套面向实际工作的能力体系。',
            'fp_cap_1_title_zh'    => '专业角色',
            'fp_cap_1_desc_zh'     => '明确职责边界、专业定位与任务目标。',
            'fp_cap_2_title_zh'    => '工作流与技能',
            'fp_cap_2_desc_zh'     => '沉淀专业流程、案例经验与可复用技能。',
            'fp_cap_3_title_zh'    => '模型与工具配置',
            'fp_cap_3_desc_zh'     => '匹配合适的模型与工具，执行具体任务。',
            'fp_cap_4_title_zh'    => '人工专家引导',
            'fp_cap_4_desc_zh'     => '理解需求、协调执行，并审核最终成果。',
            'fp_cap_directions_zh' => '专业方向｜内容创作 · 视觉设计 · 品牌营销 · 公共关系 · 数字运营',
        ],
        'en' => [
            'fp_cap_card_title_en' => 'From General AI to Specialized Execution',
            'fp_cap_card_sub_en'   => 'Specialized AI digital employees are more than predefined roles — they are a capability system built for real-world work.',
            'fp_cap_1_title_en'    => 'Professional Role',
            'fp_cap_1_desc_en'     => 'Clear responsibilities, professional positioning, and task objectives.',
            'fp_cap_2_title_en'    => 'Workflows & Skills',
            'fp_cap_2_desc_en'     => 'Proven processes, case experience, and reusable skill sets.',
            'fp_cap_3_title_en'    => 'Models & Tooling',
            'fp_cap_3_desc_en'     => 'The right models and tools configured to execute each task.',
            'fp_cap_4_title_en'    => 'Human Expert Guidance',
            'fp_cap_4_desc_en'     => 'Understanding needs, coordinating execution, and reviewing final results.',
            'fp_cap_directions_en' => 'Specialties｜Content Creation · Visual Design · Brand Marketing · Public Relations · Digital Operations',
        ],
    ];

    $section_header_updates = [
        $zh_page_id => [
            'fp_products_kicker_zh'   => ['old' => '限量神经元系列', 'new' => '认识你的智能团队'],
            'fp_products_title_zh'    => ['old' => 'AI 数字员工', 'new' => 'AI数字员工'],
            'fp_products_subtitle_zh' => ['old' => '每一位数字员工都拥有独特的灵魂、技能与能力，随时加入您的团队。', 'new' => '人工引导，AI 执行。了解 AI 数字员工的角色、能力与专业方向，以及他们如何分工协作。'],
        ],
        $en_page_id => [
            'fp_products_kicker_en'   => ['old' => 'Limited Neural Series', 'new' => 'Meet Your AI Specialist Team'],
            'fp_products_title_en'    => ['old' => 'AI Digital Employees', 'new' => 'AI Digital Employees'],
            'fp_products_subtitle_en' => ['old' => 'Each digital employee brings a unique soul, refined skills, and unmatched capabilities.', 'new' => 'Human-Guided. AI-Executed. Expert-Reviewed. Understand the roles, capabilities, and specialties of our AI digital employees — and how they collaborate behind the scenes.'],
        ],
    ];

    $pages_by_language = ['zh' => $zh_page_id, 'en' => $en_page_id];
    $backup_meta       = [];
    foreach ($cap_fields as $language => $fields) {
        $page_id = $pages_by_language[$language];
        foreach (array_keys($fields) as $key) {
            $backup_meta[$page_id][$key] = get_post_meta($page_id, $key, false);
        }
    }
    foreach ($section_header_updates as $page_id => $fields) {
        foreach (array_keys($fields) as $key) {
            if (!isset($backup_meta[$page_id][$key])) {
                $backup_meta[$page_id][$key] = get_post_meta($page_id, $key, false);
            }
        }
    }

    if ('' === (string) get_option($backup_option, '')) {
        $json_flags = JSON_UNESCAPED_UNICODE;
        if (defined('JSON_PRETTY_PRINT')) {
            $json_flags |= JSON_PRETTY_PRINT;
        }
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $json_flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        $backup_json = wp_json_encode([
            'created_at'  => gmdate('c'),
            'zh_page_id'  => $zh_page_id,
            'en_page_id'  => $en_page_id,
            'meta_before' => $backup_meta,
        ], $json_flags);
        if (false === $backup_json) {
            error_log('[hireai home cap card] failed: backup encode failed');
            return;
        }
        update_option($backup_option, $backup_json, false);
        if ((string) get_option($backup_option, '') !== (string) $backup_json) {
            error_log('[hireai home cap card] failed: backup write failed');
            return;
        }
    }

    foreach ($cap_fields as $language => $fields) {
        $page_id = $pages_by_language[$language];
        foreach ($fields as $key => $target_value) {
            update_post_meta($page_id, $key, $target_value);
            wp_cache_delete($page_id, 'post_meta');
            $after_rows = get_post_meta($page_id, $key, false);
            if (empty($after_rows)) {
                $errors[] = 'missing after update page=' . $page_id . ' key=' . $key;
                continue;
            }
            foreach ($after_rows as $after_value) {
                if ((string) $after_value !== (string) $target_value) {
                    $errors[] = 'value mismatch page=' . $page_id . ' key=' . $key;
                    break;
                }
            }
        }
    }

    foreach ($section_header_updates as $page_id => $fields) {
        foreach ($fields as $key => $change) {
            $before_rows = get_post_meta($page_id, $key, false);
            if (empty($before_rows)) {
                continue;
            }
            $normalized = array_values(array_unique(array_map(static function ($value) {
                return trim((string) $value);
            }, $before_rows)));
            if (1 !== count($normalized) || $normalized[0] !== trim((string) $change['old'])) {
                continue;
            }

            update_post_meta($page_id, $key, $change['new']);
            wp_cache_delete($page_id, 'post_meta');
            $after_rows = get_post_meta($page_id, $key, false);
            if (empty($after_rows)) {
                $errors[] = 'missing after header update page=' . $page_id . ' key=' . $key;
                continue;
            }
            foreach ($after_rows as $after_value) {
                if ((string) $after_value !== (string) $change['new']) {
                    $errors[] = 'header mismatch page=' . $page_id . ' key=' . $key;
                    break;
                }
            }
        }
    }

    if ($errors) {
        error_log('[hireai home cap card] failed: ' . implode('; ', array_slice($errors, 0, 20)));
        return;
    }

    foreach (array_unique([$zh_page_id, $en_page_id]) as $page_id) {
        clean_post_cache($page_id);
        wp_cache_delete($page_id, 'post_meta');
        wp_cache_delete($page_id, 'posts');
        if (function_exists('acf_flush_value_cache')) {
            acf_flush_value_cache($page_id);
        }
    }
    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('home cap card migration v1');
    }

    update_option($done_option, time(), false);
    delete_transient($lock_key);
    error_log('[hireai home cap card] done');
}
add_action('init', 'hireai_home_cap_card_migration_v1', 35);
/* === v3.14.31 home cap card migration end === */

/* === v3.14.33 home group image migration start === */
/**
 * 一次性写入首页「数字员工」团队合影字段（附件 755），只填空值，不覆盖后台已选图片。
 * 可重入：成功写 option；失败保留 10 分钟 transient 锁，下一轮只补未完成语言。
 */
function hireai_home_group_image_migration_v1() {
    $done_option = 'hireai_home_group_image_v1_done';
    $lock_key    = 'hireai_home_group_image_v1_lock';
    $target_id   = 755;

    if (get_option($done_option)) {
        return;
    }
    if (get_transient($lock_key)) {
        return;
    }
    set_transient($lock_key, 1, 10 * MINUTE_IN_SECONDS);

    $front_option_id = absint(get_option('page_on_front'));
    $zh_page_id      = 0;
    $en_page_id      = 0;

    if ($front_option_id) {
        $front_language = function_exists('pll_get_post_language')
            ? (string) pll_get_post_language($front_option_id)
            : '';
        if ('en' === $front_language) {
            $en_page_id = $front_option_id;
            $zh_page_id = function_exists('pll_get_post') ? absint(pll_get_post($front_option_id, 'zh')) : 0;
        } else {
            $zh_page_id = $front_option_id;
            $en_page_id = function_exists('pll_get_post') ? absint(pll_get_post($front_option_id, 'en')) : 0;
        }
    }

    if (!$zh_page_id || !get_post($zh_page_id)) {
        $zh_page_id = 678;
    }
    if (!$en_page_id || !get_post($en_page_id)) {
        $en_page_id = 2506;
    }
    if (!get_post($zh_page_id) || !get_post($en_page_id)) {
        error_log('[hireai home group image] failed: missing front pages zh=' . $zh_page_id . ' en=' . $en_page_id);
        return;
    }

    $is_empty_image_value = static function ($value) {
        if (is_array($value)) {
            return empty($value);
        }
        $text = trim((string) $value);
        return $text === '' || $text === '0';
    };

    $errors  = [];
    $written = 0;
    $skipped = 0;
    foreach (['zh' => $zh_page_id, 'en' => $en_page_id] as $language => $page_id) {
        $meta_key = 'fp_products_group_image_' . $language;
        $existing_rows = get_post_meta($page_id, $meta_key, false);
        $has_value = false;
        foreach ((array) $existing_rows as $existing_value) {
            if (!$is_empty_image_value($existing_value)) {
                $has_value = true;
                break;
            }
        }
        if ($has_value) {
            $skipped++;
            continue;
        }

        update_post_meta($page_id, $meta_key, $target_id);
        $verified = false;
        foreach ((array) get_post_meta($page_id, $meta_key, false) as $after_value) {
            if (is_array($after_value)) {
                if (!empty($after_value['ID']) && (int) $after_value['ID'] === $target_id) {
                    $verified = true;
                    break;
                }
            } elseif ((string) $after_value === (string) $target_id) {
                $verified = true;
                break;
            }
        }
        if (!$verified) {
            $errors[] = 'write/unverified page=' . $page_id . ' key=' . $meta_key;
            continue;
        }
        $written++;
    }

    if ($errors) {
        error_log('[hireai home group image] failed: ' . implode('; ', array_slice($errors, 0, 10)));
        return;
    }

    foreach (array_unique([$zh_page_id, $en_page_id]) as $page_id) {
        clean_post_cache($page_id);
        wp_cache_delete($page_id, 'post_meta');
        wp_cache_delete($page_id, 'posts');
        if (function_exists('acf_flush_value_cache')) {
            acf_flush_value_cache($page_id);
        }
    }
    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('home group image migration v1');
    }

    update_option($done_option, time(), false);
    delete_transient($lock_key);
    error_log('[hireai home group image] done: zh_page=' . $zh_page_id . ' en_page=' . $en_page_id . ' written=' . $written . ' skipped=' . $skipped);
}
add_action('init', 'hireai_home_group_image_migration_v1', 36);
/* === v3.14.33 home group image migration end === */

/* === v3.14.36 employees hero meta dedupe start === */
function hireai_employees_hero_meta_dedupe_v31436() {
    $done_option   = 'hireai_employees_hero_meta_dedupe_v31436_done';
    $backup_option = 'hireai_employees_hero_meta_dedupe_v31436_backup';
    $lock_key      = 'hireai_employees_hero_meta_dedupe_v31436_lock';

    if (get_option($done_option)) {
        return;
    }
    if (get_transient($lock_key)) {
        return;
    }
    set_transient($lock_key, 1, 10 * MINUTE_IN_SECONDS);

    global $wpdb;

    $post_ids = [680, 2513];
    $summary  = [
        'posts'        => [],
        'dedupe_keys'  => 0,
        'deleted_rows' => 0,
    ];
    $backup_rows = [];

    foreach ($post_ids as $post_id) {
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id ASC",
                $post_id
            )
        );
        if (!is_array($rows)) {
            error_log('[hireai employees hero dedupe] failed: cannot read postmeta post=' . $post_id);
            return;
        }

        $by_key = [];
        foreach ($rows as $row) {
            $key = (string) $row->meta_key;
            $by_key[$key][] = [
                'meta_id' => (int) $row->meta_id,
                'value'   => (string) $row->meta_value,
            ];
        }

        $dedupe_keys = [];
        $kept_multi  = [];
        $delete_rows = [];

        foreach ($by_key as $key => $entries) {
            $count = count($entries);
            if ($count < 2) {
                continue;
            }

            $values = [];
            foreach ($entries as $entry) {
                $values[] = $entry['value'];
            }
            if (1 !== count(array_unique($values))) {
                $kept_multi[$key] = $count;
                continue;
            }

            $dedupe_keys[$key] = [
                'before'     => $count,
                'kept_value' => $entries[0]['value'],
            ];
            foreach (array_slice($entries, 1) as $entry) {
                $delete_rows[] = [
                    'post_id' => $post_id,
                    'meta_id' => $entry['meta_id'],
                    'key'     => $key,
                    'value'   => $entry['value'],
                ];
            }
        }

        $summary['posts'][$post_id] = [
            'before_total' => count($rows),
            'dedupe_keys'  => $dedupe_keys,
            'kept_multi'   => $kept_multi,
            'delete_rows'  => count($delete_rows),
        ];
        if ($delete_rows) {
            $backup_rows = array_merge($backup_rows, $delete_rows);
        }
    }

    if ($backup_rows && '' === (string) get_option($backup_option, '')) {
        $json_flags = JSON_UNESCAPED_UNICODE;
        if (defined('JSON_PRETTY_PRINT')) {
            $json_flags |= JSON_PRETTY_PRINT;
        }
        if (defined('JSON_UNESCAPED_SLASHES')) {
            $json_flags |= JSON_UNESCAPED_SLASHES;
        }
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $json_flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        $backup_json = wp_json_encode([
            'created_at' => gmdate('c'),
            'rows'       => $backup_rows,
        ], $json_flags);
        if (false === $backup_json) {
            error_log('[hireai employees hero dedupe] failed: backup encode failed');
            return;
        }
        update_option($backup_option, $backup_json, false);
        if ((string) get_option($backup_option, '') !== (string) $backup_json) {
            error_log('[hireai employees hero dedupe] failed: backup write failed');
            return;
        }
    }

    $deleted_rows = 0;
    foreach ($backup_rows as $row) {
        $deleted = delete_metadata_by_mid('post', (int) $row['meta_id']);
        if (false === $deleted) {
            error_log('[hireai employees hero dedupe] failed: delete meta_id=' . $row['meta_id'] . ' key=' . $row['key']);
            return;
        }
        $deleted_rows++;
    }

    $verify_errors    = [];
    $dedupe_key_count = 0;
    foreach ($post_ids as $post_id) {
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($post_id, 'post_meta');
        }
        foreach ($summary['posts'][$post_id]['dedupe_keys'] as $key => $meta) {
            $dedupe_key_count++;
            $after_rows = get_post_meta($post_id, $key, false);
            if (!is_array($after_rows) || 1 !== count($after_rows) || (string) $after_rows[0] !== (string) $meta['kept_value']) {
                $verify_errors[] = 'post=' . $post_id . ' key=' . $key;
            }
        }
    }
    if ($verify_errors) {
        error_log('[hireai employees hero dedupe] failed: verify ' . implode('; ', array_slice($verify_errors, 0, 20)));
        return;
    }

    foreach ($post_ids as $post_id) {
        if (function_exists('clean_post_cache')) {
            clean_post_cache($post_id);
        }
        if (function_exists('wp_cache_delete')) {
            wp_cache_delete($post_id, 'post_meta');
            wp_cache_delete($post_id, 'posts');
        }
        if (function_exists('acf_flush_value_cache')) {
            acf_flush_value_cache($post_id);
        }
    }
    if (function_exists('wp_cache_delete_group')) {
        wp_cache_delete_group('acf_field_values');
    }
    if (function_exists('acf_get_store')) {
        $acf_values_store = acf_get_store('values');
        if ($acf_values_store && method_exists($acf_values_store, 'reset')) {
            $acf_values_store->reset();
        }
    }
    if (function_exists('hireai_purge_front_cache')) {
        hireai_purge_front_cache('employees hero meta dedupe v3.14.36');
    }

    $summary['dedupe_keys']  = $dedupe_key_count;
    $summary['deleted_rows'] = $deleted_rows;
    update_option($done_option, time(), false);
    delete_transient($lock_key);
    error_log('[hireai employees hero dedupe] done: ' . wp_json_encode($summary));
}
add_action('init', 'hireai_employees_hero_meta_dedupe_v31436', 37);
/* === v3.14.36 employees hero meta dedupe end === */

/* === v3.14.16 admin list readability start === */
/**
 * Give the post/page/product title column room back on edit.php lists.
 * Rank Math and Polylang add several narrow columns that squeeze titles into
 * one-character-per-line stacks. This only runs on edit.php.
 */
add_action('admin_enqueue_scripts', function ($hook_suffix) {
    if ($hook_suffix !== 'edit.php') {
        return;
    }

    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!($screen instanceof WP_Screen) || $screen->base !== 'edit') {
        return;
    }

    wp_register_style('hireai-admin-edit-list', false, [], defined('HIREAI_VERSION') ? HIREAI_VERSION : '3.14.16');
    wp_enqueue_style('hireai-admin-edit-list');
    wp_add_inline_style('hireai-admin-edit-list', '
.wp-list-table .column-title{width:36%;min-width:340px;white-space:normal;word-break:break-word;}
.wp-list-table .column-title a,.wp-list-table .column-title strong{white-space:normal;word-break:break-word;}
.wp-list-table [class*="column-rank_math"]{width:110px;}
@media screen and (max-width:1400px){
  .wp-list-table [class*="column-rank_math_keyword"],
  .wp-list-table [class*="column-rank_math_focus_keyword"],
  .wp-list-table [class*="column-rank_math_links"]{display:none;}
}
.wp-list-table .column-language,.wp-list-table [class*="column-language"],.wp-list-table [class*="column-pll"]{width:60px;}
.wp-list-table td,.wp-list-table th{vertical-align:top;}
');
});
/* === v3.14.16 admin list readability end === */

/* === v3.14.17 hide FAQ posts from admin list start === */
/**
 * FAQ entries are stored as posts and categorised as 常见问题 / FAQ.
 * They are useful in the FAQ screen but make the normal Posts list noisy.
 * Hide only on the default (unfiltered) edit-post screen so editors can still
 * find them through category filtering or search.
 */
if (!function_exists('hireai_admin_post_list_faq_category_ids')) {
    function hireai_admin_post_list_faq_category_ids() {
        return [259, 261];
    }
}

if (!function_exists('hireai_admin_post_list_value_is_empty')) {
    function hireai_admin_post_list_value_is_empty($value, $zero_is_empty = false) {
        if (is_array($value)) {
            return empty($value);
        }

        if ('' === trim((string) $value)) {
            return true;
        }

        return $zero_is_empty && is_scalar($value) && 0 === (int) $value;
    }
}

if (!function_exists('hireai_admin_post_list_is_unfiltered')) {
    /**
     * Whether the current Posts list request has no category filter or search.
     *
     * @param WP_Query $query Main admin query.
     * @return bool
     */
    function hireai_admin_post_list_is_unfiltered($query) {
        return hireai_admin_post_list_value_is_empty($query->get('category_name'))
            && hireai_admin_post_list_value_is_empty($query->get('cat'), true)
            && hireai_admin_post_list_value_is_empty($query->get('s'));
    }
}

add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !($query instanceof WP_Query) || !$query->is_main_query()) {
        return;
    }

    if ('post' !== $query->get('post_type')) {
        return;
    }

    if (!function_exists('get_current_screen')) {
        return;
    }

    $screen = get_current_screen();
    if (!($screen instanceof WP_Screen) || 'edit-post' !== $screen->id) {
        return;
    }

    if (!hireai_admin_post_list_is_unfiltered($query)) {
        return;
    }

    $faq_clause = [
        'taxonomy' => 'category',
        'field'    => 'term_id',
        'terms'    => hireai_admin_post_list_faq_category_ids(),
        'operator' => 'NOT IN',
    ];

    $tax_query = $query->get('tax_query');
    if (!is_array($tax_query) || empty($tax_query)) {
        $tax_query = [$faq_clause];
    } else {
        $tax_query = [
            'relation' => 'AND',
            $tax_query,
            $faq_clause,
        ];
    }

    $query->set('tax_query', $tax_query);
}, 20);

add_action('admin_notices', function () {
    if (!current_user_can('edit_posts') || !function_exists('get_current_screen')) {
        return;
    }

    $screen = get_current_screen();
    if (!($screen instanceof WP_Screen) || 'edit-post' !== $screen->id) {
        return;
    }

    foreach (['category_name', 'cat', 's'] as $key) {
        if (isset($_GET[$key]) && !hireai_admin_post_list_value_is_empty(wp_unslash($_GET[$key]), 'cat' === $key)) {
            return;
        }
    }

    echo '<div class="notice notice-info"><p>FAQ 条目已隐藏，可在分类筛选中选择「常见问题 / FAQ」查看。</p></div>';
});
/* === v3.14.17 hide FAQ posts from admin list end === */
