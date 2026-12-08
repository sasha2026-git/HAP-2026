<?php
/**
 * Homepage FAQ data layer + one-time content repairs (v3.14.2).
 *
 * The homepage FAQ block is intentionally independent from the FAQ landing
 * page groups. It uses faq_group key "home" and never reads the landing-page
 * groups, so editing one side cannot change the other.
 *
 * @version 3.14.2
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('hireai_faq_home_normalize_lang')) {
    function hireai_faq_home_normalize_lang($lang) {
        return ('en' === strtolower((string) $lang)) ? 'en' : 'zh';
    }
}

if (!function_exists('hireai_faq_group_is_home_term')) {
    /**
     * Whether a faq_group term is the homepage-only group.
     *
     * @param WP_Term|int|string $term Term object, ID or slug.
     * @return bool
     */
    function hireai_faq_group_is_home_term($term) {
        if ($term instanceof WP_Term) {
            $key = strtolower((string) get_term_meta((int) $term->term_id, 'faq_group_key', true));
            if ($key === 'home') {
                return true;
            }
            $slug = strtolower((string) $term->slug);
            return in_array($slug, ['home', 'home-zh', 'home-en'], true);
        }

        if (is_numeric($term)) {
            $term = get_term((int) $term, 'faq_group');
            return ($term instanceof WP_Term) ? hireai_faq_group_is_home_term($term) : false;
        }

        return in_array(strtolower((string) $term), ['home', 'home-zh', 'home-en'], true);
    }
}

if (!function_exists('hireai_faq_home_group_definition')) {
    /**
     * Canonical definition for the homepage-only group.
     *
     * @return array{zh:string,en:string,order:int}
     */
    function hireai_faq_home_group_definition() {
        return ['zh' => '首页常见问题', 'en' => 'Home FAQ', 'order' => 5];
    }
}

if (!function_exists('hireai_faq_home_strip_manual_number')) {
    /**
     * Strip a manually typed leading number ("1.", "1、", "1.1 ") so dynamic
     * numbering never renders as "1.1　1. Question".
     *
     * @param string $title Raw title.
     * @return string
     */
    function hireai_faq_home_strip_manual_number($title) {
        $title = (string) $title;
        $stripped = preg_replace(
            '/^\s*\d{1,3}(?:(?:[.．]\d{1,3})+[.．、:：)）]?|[.．、:：)）])\s*/u',
            '',
            $title
        );

        return is_string($stripped) ? $stripped : $title;
    }
}

if (!function_exists('hireai_faq_home_copy')) {
    /**
     * Exact homepage copy for the new first item plus the legacy 5 fallbacks.
     *
     * @return array<string,array<string,mixed>>
     */
    function hireai_faq_home_copy() {
        return [
            'zh' => [
                'cooperate-model' => [
                    'q' => '既然通用大模型和 AI 工具已经很强大，为什么还需要跟聘AI合作"AI员工+人工专家"的模式？',
                    'a' => '因为你的时间和专业判断很宝贵。你懂你的行业、客户、业务难题和现场的真实约束；但摸索 AI 工具、学习怎么用、管理复杂的 AI 工作流，会占掉你最擅长的那部分时间。这正是我们的位置：你带来行业知识、目标和真实需求，我们的人工专家作为桥梁，把它们翻译成可执行的方案，协调专属 AI 员工，并审核最终结果。你专注业务，我们专注让 AI 为业务服务。',
                ],
                'legacy' => [
                    1 => [
                        'q' => '定制一位数字员工需要多长时间？',
                        'a' => '这取决于定制的复杂程度。基础模型微调通常需要 2–4 周，而完全定制化（包括独特外观建模、声音克隆和深度行业知识库训练）可能需要 8–12 周。',
                    ],
                    2 => [
                        'q' => '数字员工的知识库可以实时更新吗？',
                        'a' => '是的，我们的系统支持通过 API 进行实时知识库更新。您可以随时添加新的产品信息、政策变更或行业动态，确保数字员工始终掌握最新资讯。',
                    ],
                    3 => [
                        'q' => '如何保障数据隐私与安全？',
                        'a' => '我们采用企业级加密标准，所有交互数据均在本地或专属私有云中处理。我们严格遵守全球数据保护法规，确保您的商业机密与客户隐私绝对安全。',
                    ],
                    4 => [
                        'q' => '合作流程和交付周期是怎样的？',
                        'a' => '我们通常按照需求梳理、方案确认、制作交付和上线优化四个阶段推进。标准项目一般需要 2–4 周，复杂定制项目会根据功能范围提供专属排期。',
                    ],
                    5 => [
                        'q' => '支持哪些语言和付款方式？',
                        'a' => '数字员工目前支持中文、英文等主流语言，可按业务需求扩展语种。我们支持对公转账及主流国际支付方式，具体条款会在合作确认阶段书面明确。',
                    ],
                ],
            ],
            'en' => [
                'cooperate-model' => [
                    'q' => 'General AI models and AI tools are already powerful — why do I still need HireAIPeople\'s "AI employees + human experts" model?',
                    'a' => 'Because your time and professional judgement are valuable. You understand your industry, your customers, your business challenges and the real-world constraints you work within. But exploring AI tools, learning how to use them and managing complex AI workflows takes time away from what you do best. That is where we sit: you bring the industry knowledge, goals and real requirements, and our human experts act as the bridge — translating them into executable plans, coordinating the dedicated AI employees, and reviewing the final output. You focus on your business; we focus on making AI serve it.',
                ],
                'legacy' => [
                    1 => [
                        'q' => 'How long does it take to customize a digital employee?',
                        'a' => 'This depends on the complexity of the customization. Basic model fine-tuning typically takes 2-4 weeks, while full customization may require 8-12 weeks.',
                    ],
                    2 => [
                        'q' => "Can a digital employee's knowledge base be updated in real-time?",
                        'a' => 'Yes, our system supports real-time knowledge base updates via API.',
                    ],
                    3 => [
                        'q' => 'How do you ensure data privacy and security?',
                        'a' => 'We employ enterprise-grade encryption standards. All interaction data is processed in local or dedicated private clouds.',
                    ],
                    4 => [
                        'q' => 'What are the collaboration process and delivery timelines?',
                        'a' => 'We typically work through requirements, solution confirmation, production delivery, and launch optimization. Standard projects usually take 2–4 weeks, while complex custom projects receive a dedicated schedule based on scope.',
                    ],
                    5 => [
                        'q' => 'Which languages and payment methods are supported?',
                        'a' => 'Digital employees currently support Chinese, English, and other major languages, with additional languages available by business need. We support corporate transfers and major international payment methods; exact terms are confirmed in writing at the engagement stage.',
                    ],
                ],
            ],
        ];
    }
}

if (!function_exists('hireai_faq_home_front_page_id')) {
    /**
     * Locate the front-page data source for one language.
     *
     * @param string $lang zh|en
     * @return int
     */
    function hireai_faq_home_front_page_id($lang = 'zh') {
        $lang = hireai_faq_home_normalize_lang($lang);
        $base = (int) get_option('page_on_front');
        if ($base <= 0 && function_exists('hireai_custom_template_canonical_id')) {
            $base = (int) hireai_custom_template_canonical_id('front-page.php');
        }

        if ($base > 0 && function_exists('pll_get_post')) {
            $translated = (int) pll_get_post($base, $lang);
            if ($translated > 0 && 'front-page.php' === get_post_meta($translated, '_wp_page_template', true)) {
                return $translated;
            }
        }

        $pages = get_posts([
            'post_type'        => 'page',
            'post_status'      => ['publish', 'draft', 'private'],
            'posts_per_page'   => -1,
            'meta_key'         => '_wp_page_template',
            'meta_value'       => 'front-page.php',
            'orderby'          => 'ID',
            'order'            => 'ASC',
            'suppress_filters' => true,
        ]);

        foreach ((array) $pages as $page) {
            if (!($page instanceof WP_Post)) {
                continue;
            }
            $page_lang = 'zh';
            if (function_exists('pll_get_post_language')) {
                $detected = strtolower(substr((string) pll_get_post_language((int) $page->ID), 0, 2));
                if ($detected === 'en') {
                    $page_lang = 'en';
                }
            } elseif (stripos((string) $page->post_name, 'home-en') === 0) {
                $page_lang = 'en';
            }
            if ($page_lang === $lang) {
                return (int) $page->ID;
            }
        }

        return ('en' === $lang) ? 0 : $base;
    }
}

if (!function_exists('hireai_faq_home_legacy_items')) {
    /**
     * Read the five items currently rendered by the homepage fallback chain.
     *
     * Source order: fp_faq_repeater (first 5) -> fp_faq1..5 -> bundled defaults.
     *
     * @param string $lang zh|en
     * @return array<int,array{q:string,a:string}>
     */
    function hireai_faq_home_legacy_items($lang = 'zh') {
        $lang = hireai_faq_home_normalize_lang($lang);
        $copy = hireai_faq_home_copy();
        $defaults = $copy[$lang]['legacy'];
        $page_id = hireai_faq_home_front_page_id($lang);
        $items = [];

        if ($page_id > 0 && function_exists('get_field')) {
            $rows = get_field('fp_faq_repeater', $page_id);
            if (is_array($rows) && !empty($rows)) {
                foreach (array_slice($rows, 0, 5) as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $q = ('en' === $lang) ? ($row['question_en'] ?? '') : ($row['question_zh'] ?? '');
                    if (!is_string($q) || trim($q) === '') {
                        continue;
                    }
                    $a = ('en' === $lang) ? ($row['answer_en'] ?? '') : ($row['answer_zh'] ?? '');
                    $items[] = ['q' => trim($q), 'a' => trim((string) $a)];
                    if (count($items) >= 5) {
                        break;
                    }
                }
            }
        }

        if (count($items) < 5) {
            for ($i = 1; $i <= 5; $i++) {
                if (count($items) >= 5) {
                    break;
                }
                $default = $defaults[$i];
                $q = function_exists('hireai_field_lang')
                    ? hireai_field_lang('fp_faq' . $i . '_q', $lang, $default['q'], $page_id)
                    : $default['q'];
                $a = function_exists('hireai_field_lang')
                    ? hireai_field_lang('fp_faq' . $i . '_a', $lang, $default['a'], $page_id)
                    : $default['a'];
                $items[] = ['q' => trim((string) $q), 'a' => trim((string) $a)];
            }
        }

        return array_slice($items, 0, 5);
    }
}

if (!function_exists('hireai_faq_home_plain_text')) {
    function hireai_faq_home_plain_text($html) {
        $text = (string) $html;
        $text = preg_replace('#<br\s*/?>#i', "\n", $text);
        $text = preg_replace('#</(p|div|li|h[1-6]|blockquote)>#i', "\n", (string) $text);
        $text = wp_strip_all_tags((string) $text);
        $text = html_entity_decode((string) $text, ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8');
        $text = preg_replace("/[ \t]+\n/", "\n", (string) $text);
        return trim((string) preg_replace("/\n{3,}/", "\n\n", (string) $text));
    }
}

if (!function_exists('hireai_faq_home_get_items')) {
    /**
     * Return up to six homepage FAQ posts for the current language.
     *
     * @param string $lang zh|en
     * @return array<int,array{q:string,a:string}>
     */
    function hireai_faq_home_get_items($lang = 'zh') {
        $lang = hireai_faq_home_normalize_lang($lang);
        if (!taxonomy_exists('faq_group') || !function_exists('hireai_faq_group_find_term')) {
            return [];
        }

        $term = hireai_faq_group_find_term('home', $lang);
        if (!($term instanceof WP_Term)) {
            return [];
        }

        $query = new WP_Query([
            'post_type'           => 'post',
            'post_status'         => 'publish',
            'posts_per_page'      => 6,
            'orderby'             => ['menu_order' => 'ASC', 'title' => 'ASC'],
            'order'               => 'ASC',
            'tax_query'           => [
                [
                    'taxonomy' => 'faq_group',
                    'field'    => 'term_id',
                    'terms'    => [(int) $term->term_id],
                    'operator' => 'IN',
                ],
            ],
            'lang'                => $lang,
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
        ]);

        $items = [];
        foreach ((array) $query->posts as $post) {
            if (!($post instanceof WP_Post)) {
                continue;
            }
            $q = trim((string) get_the_title($post));
            $a = hireai_faq_home_plain_text($post->post_content);
            if ($q === '' && $a === '') {
                continue;
            }
            $items[] = ['q' => $q, 'a' => $a];
        }
        wp_reset_postdata();

        return $items;
    }
}

if (!function_exists('hireai_faq_group_ensure_home_terms')) {
    /**
     * Idempotently ensure the homepage group exists in both languages.
     *
     * @return bool
     */
    function hireai_faq_group_ensure_home_terms() {
        if (!taxonomy_exists('faq_group') || !function_exists('hireai_faq_group_ensure_term')) {
            return false;
        }

        $definition = hireai_faq_home_group_definition();
        $ok = true;
        foreach (['zh', 'en'] as $lang) {
            $result = hireai_faq_group_ensure_term(
                'home',
                (string) $definition[$lang],
                (int) $definition['order'],
                $lang
            );
            if (is_wp_error($result)) {
                $ok = false;
                error_log('[hireai faq home group] ' . $lang . ': ' . $result->get_error_message());
            }
        }

        return $ok;
    }
}

if (!function_exists('hireai_faq_home_seed_posts')) {
    /**
     * One-time seed: 5 legacy homepage items + the new first item.
     *
     * Existing posts are never overwritten, so later admin edits survive.
     *
     * @return void
     */
    function hireai_faq_home_seed_posts() {
        if (get_option('hireai_faq_home_posts_v3142')) {
            return;
        }
        if (get_transient('hireai_faq_home_posts_cooldown_v3142')) {
            return;
        }
        if (!function_exists('hireai_faq_group_ensure_term') || !function_exists('hireai_migrate_faq_find_post')) {
            set_transient('hireai_faq_home_posts_cooldown_v3142', 1, HOUR_IN_SECONDS);
            error_log('[hireai faq home seed] required helpers are missing.');
            return;
        }

        $created = 0;
        $skipped = 0;
        $errors  = 0;

        foreach (['zh', 'en'] as $lang) {
            $term_id = hireai_faq_group_ensure_term(
                'home',
                (string) hireai_faq_home_group_definition()[$lang],
                (int) hireai_faq_home_group_definition()['order'],
                $lang
            );
            if (is_wp_error($term_id)) {
                $errors++;
                error_log('[hireai faq home seed] group ' . $lang . ': ' . $term_id->get_error_message());
                continue;
            }

            $copy = hireai_faq_home_copy();
            $new  = $copy[$lang]['cooperate-model'];
            $legacy = hireai_faq_home_legacy_items($lang);
            $rows = [
                [
                    'key'        => $lang . ':home:cooperate-model',
                    'q'          => (string) $new['q'],
                    'a'          => (string) $new['a'],
                    'menu_order' => 1,
                ],
            ];
            foreach ($legacy as $index => $item) {
                $rows[] = [
                    'key'        => $lang . ':home:' . ((int) $index + 1),
                    'q'          => (string) $item['q'],
                    'a'          => (string) $item['a'],
                    'menu_order' => (int) $index + 2,
                ];
            }

            $category_term_id = function_exists('hireai_migrate_faq_category_id')
                ? (int) hireai_migrate_faq_category_id($lang, true)
                : 0;

            foreach ($rows as $row) {
                $existing_id = (int) hireai_migrate_faq_find_post($row['key']);
                if ($existing_id > 0) {
                    $assigned = wp_get_post_terms($existing_id, 'faq_group', ['fields' => 'ids']);
                    if (is_wp_error($assigned) || !in_array((int) $term_id, array_map('intval', (array) $assigned), true)) {
                        wp_set_post_terms($existing_id, [(int) $term_id], 'faq_group', false);
                    }
                    $skipped++;
                    continue;
                }

                $post_id = wp_insert_post([
                    'post_type'    => 'post',
                    'post_status'  => 'publish',
                    'post_title'   => (string) $row['q'],
                    'post_content' => (string) $row['a'],
                    'menu_order'   => (int) $row['menu_order'],
                ], true);
                if (is_wp_error($post_id)) {
                    $errors++;
                    error_log('[hireai faq home seed] ' . $row['key'] . ': ' . $post_id->get_error_message());
                    continue;
                }

                $post_id = (int) $post_id;
                update_post_meta($post_id, '_hireai_faq_key', (string) $row['key']);
                if (function_exists('pll_set_post_language')) {
                    pll_set_post_language($post_id, $lang);
                }
                if ($category_term_id > 0) {
                    wp_set_post_terms($post_id, [$category_term_id], 'category', true);
                }
                wp_set_post_terms($post_id, [(int) $term_id], 'faq_group', false);
                $created++;
            }
        }

        if ($errors === 0) {
            update_option('hireai_faq_home_posts_v3142', time(), false);
            delete_transient('hireai_faq_home_posts_cooldown_v3142');
            error_log(sprintf('[hireai faq home seed] complete: created=%d skipped=%d', $created, $skipped));
            return;
        }

        set_transient('hireai_faq_home_posts_cooldown_v3142', 1, HOUR_IN_SECONDS);
        error_log(sprintf('[hireai faq home seed] failed: created=%d skipped=%d errors=%d', $created, $skipped, $errors));
    }
}

if (!function_exists('hireai_faq_why_title_repair_v3142')) {
    /**
     * Update only the why-hireai human-expert item title (ZH + EN).
     *
     * Never creates posts and never touches post_content.
     *
     * @return void
     */
    function hireai_faq_why_title_repair_v3142() {
        if (get_option('hireai_faq_why_title_repair_v3142')) {
            return;
        }
        if (get_transient('hireai_faq_why_title_repair_cooldown_v3142')) {
            return;
        }

        $copy = hireai_faq_home_copy();
        $old_titles = [
            'zh' => '既然 AI 已经能做这么多，为什么还需要人工专家？',
            'en' => 'Why do I need human experts if AI can already do so much?',
        ];
        $new_titles = [
            'zh' => (string) $copy['zh']['cooperate-model']['q'],
            'en' => (string) $copy['en']['cooperate-model']['q'],
        ];

        $errors = 0;
        foreach (['zh', 'en'] as $lang) {
            $post_id = function_exists('hireai_migrate_faq_find_post')
                ? (int) hireai_migrate_faq_find_post($lang . ':why-hireai:5')
                : 0;

            if ($post_id <= 0) {
                $term = function_exists('hireai_faq_group_find_term')
                    ? hireai_faq_group_find_term('why-hireai', $lang)
                    : null;
                if ($term instanceof WP_Term) {
                    $matches = get_posts([
                        'post_type'        => 'post',
                        'post_status'      => ['publish', 'draft', 'private'],
                        'posts_per_page'   => 1,
                        'title'            => $old_titles[$lang],
                        'tax_query'        => [
                            [
                                'taxonomy' => 'faq_group',
                                'field'    => 'term_id',
                                'terms'    => [(int) $term->term_id],
                            ],
                        ],
                        'suppress_filters' => true,
                    ]);
                    if (!empty($matches[0]) && $matches[0] instanceof WP_Post) {
                        $post_id = (int) $matches[0]->ID;
                    }
                }
            }

            if ($post_id <= 0) {
                $errors++;
                error_log('[hireai faq why title] ' . $lang . ': source item not found; no post created.');
                continue;
            }

            $post = get_post($post_id);
            if (!($post instanceof WP_Post)) {
                $errors++;
                error_log('[hireai faq why title] ' . $lang . ': post ' . $post_id . ' could not be loaded.');
                continue;
            }

            if ((string) $post->post_title !== $new_titles[$lang]) {
                $updated = wp_update_post([
                    'ID'         => $post_id,
                    'post_title' => $new_titles[$lang],
                ], true);
                if (is_wp_error($updated)) {
                    $errors++;
                    error_log('[hireai faq why title] ' . $lang . ': ' . $updated->get_error_message());
                    continue;
                }
            }

            error_log(sprintf('[hireai faq why title] %s: post=%d title updated', $lang, $post_id));
        }

        if ($errors === 0) {
            update_option('hireai_faq_why_title_repair_v3142', time(), false);
            delete_transient('hireai_faq_why_title_repair_cooldown_v3142');
        } else {
            set_transient('hireai_faq_why_title_repair_cooldown_v3142', 1, HOUR_IN_SECONDS);
        }
    }
}

add_action('init', 'hireai_faq_group_ensure_home_terms', 22);
add_action('init', 'hireai_faq_home_seed_posts', 26);
add_action('init', 'hireai_faq_why_title_repair_v3142', 27);
