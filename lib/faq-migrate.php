<?php
/**
 * Shared FAQ repeater -> posts migration.
 *
 * Single source of truth for both entry points:
 *   - scripts/migrate-faq-to-posts.php (WP-CLI, manual / dry-run)
 *   - hireai_faq_posts_maybe_migrate()  (init 25, automatic after theme update)
 *
 * The migration is idempotent:
 *   - group terms are looked up by faq_group_key + Polylang language
 *   - each Q&A post is looked up by _hireai_faq_key = "<lang>:<group>:<index>"
 *   - an existing post is updated in place; it is never duplicated
 *
 * @version 3.14.1
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('hireai_migrate_faq_line')) {
    function hireai_migrate_faq_line($message) {
        $verbose = isset($GLOBALS['hireai_faq_migrate_verbose'])
            ? (bool) $GLOBALS['hireai_faq_migrate_verbose']
            : (class_exists('WP_CLI') || 'cli' === PHP_SAPI);
        if (!$verbose) {
            return;
        }
        if (class_exists('WP_CLI')) {
            WP_CLI::line((string) $message);
            return;
        }
        echo (string) $message . "\n";
    }
}

if (!function_exists('hireai_migrate_faq_normalize_label')) {
    function hireai_migrate_faq_normalize_label($label) {
        $label = wp_strip_all_tags((string) $label);
        $label = strtolower(trim($label));
        $label = str_replace(
            ['？', '?', '，', ',', '、', '：', ':', '（', '）', '(', ')', '＆', '&', '·', '-'],
            '',
            $label
        );
        return preg_replace('/\s+/u', '', $label);
    }
}

if (!function_exists('hireai_migrate_faq_label_map')) {
    function hireai_migrate_faq_label_map() {
        $map = [];
        $labels = [
            'why-hireai'             => ['为什么选择 HireAIPeople？', 'Why HireAIPeople?'],
            'getting-started'        => ['入门与运作方式', 'Getting Started'],
            'services'               => ['服务与交付成果', 'Services & Deliverables'],
            'experts-ai'             => ['人类专家、AI 数字员工与技术', 'Experts, AI Employees & Technology', 'Experts & Technology'],
            'pricing'                => ['定价、付款与开票', 'Pricing, Payment & Invoicing', 'Pricing & Payment'],
            'privacy'                => ['隐私、安全与保密', 'Privacy, Security & Confidentiality', 'Privacy & Security'],
            'other'                  => ['其他', 'Other'],
            'timeline-quality'       => ['时间线、修改与质量保障', 'Timeline & Quality'],
            'businesses-teams'       => ['企业、团队与使用场景', 'Businesses & Teams'],
            'support-collaboration'  => ['支持与持续合作', 'Support & Collaboration'],
            'partnership'            => ['合作方式', 'Partnership'],
            'finance'                => ['财务', 'Finance'],
            'privacy-security'       => ['隐私和安全', 'Privacy & Security'],
        ];
        foreach ($labels as $slug => $names) {
            foreach ($names as $name) {
                $map[hireai_migrate_faq_normalize_label($name)] = $slug;
            }
        }
        return $map;
    }
}

if (!function_exists('hireai_migrate_faq_group_order')) {
    function hireai_migrate_faq_group_order($slug) {
        $definitions = hireai_faq_group_default_definitions();
        if (isset($definitions[$slug]['order'])) {
            return (int) $definitions[$slug]['order'];
        }
        $extra = [
            'timeline-quality'      => 70,
            'businesses-teams'      => 80,
            'support-collaboration' => 85,
            'partnership'           => 95,
            'finance'               => 96,
            'privacy-security'      => 97,
        ];
        return isset($extra[$slug]) ? (int) $extra[$slug] : 0;
    }
}

if (!function_exists('hireai_migrate_faq_resolve_group')) {
    function hireai_migrate_faq_resolve_group($row, $lang, $category_index, &$unknown_counter) {
        $key = isset($row['category_key']) ? sanitize_title((string) $row['category_key']) : '';
        if ($key !== '') {
            return $key;
        }

        $label = isset($row['category_label']) ? (string) $row['category_label'] : '';
        $map   = hireai_migrate_faq_label_map();
        $norm  = hireai_migrate_faq_normalize_label($label);
        if ($norm !== '' && isset($map[$norm])) {
            return $map[$norm];
        }

        $slug = sanitize_title($label);
        if ($slug === '') {
            $slug = 'faq-group-' . ($category_index + 1) . '-' . $lang;
        }
        $unknown_counter++;
        return $slug;
    }
}

if (!function_exists('hireai_migrate_faq_group_order_for_slug')) {
    function hireai_migrate_faq_group_order_for_slug($slug, $fallback_index) {
        $order = hireai_migrate_faq_group_order($slug);
        if ($order > 0) {
            return $order;
        }
        return 100 + ((int) $fallback_index * 10);
    }
}

if (!function_exists('hireai_migrate_faq_find_post')) {
    function hireai_migrate_faq_find_post($idempotency_key) {
        global $wpdb;

        if (!isset($wpdb) || !is_object($wpdb)) {
            return 0;
        }

        /* Direct lookup on purpose: Polylang filters WP_Query by the current
         * language, and WP-CLI has no frontend language. A meta lookup that
         * bypasses those filters is what keeps repeated runs from creating a
         * second copy of the same English FAQ. */
        $post_id = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT pm.post_id
               FROM {$wpdb->postmeta} pm
               INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
              WHERE pm.meta_key = %s
                AND pm.meta_value = %s
                AND p.post_type = 'post'
                AND p.post_status <> 'trash'
              ORDER BY pm.post_id ASC
              LIMIT 1",
            '_hireai_faq_key',
            (string) $idempotency_key
        ));

        return $post_id > 0 ? $post_id : 0;
    }
}

if (!function_exists('hireai_migrate_faq_category_id')) {
    function hireai_migrate_faq_category_id($lang, $allow_create = true) {
        if (!taxonomy_exists('category')) {
            return 0;
        }

        $terms = get_terms([
            'taxonomy'   => 'category',
            'hide_empty' => false,
        ]);
        if (is_wp_error($terms)) {
            $terms = [];
        }

        $unassigned = 0;
        foreach ((array) $terms as $term) {
            $slug = strtolower((string) $term->slug);
            if ($slug !== 'faq' && strpos($slug, 'faq-') !== 0 && $slug !== '常见问题') {
                continue;
            }
            if (function_exists('pll_get_term_language')) {
                $term_lang = strtolower(substr((string) pll_get_term_language((int) $term->term_id), 0, 2));
                if ($term_lang === $lang) {
                    return (int) $term->term_id;
                }
                if ($term_lang === '' && $unassigned === 0) {
                    $unassigned = (int) $term->term_id;
                }
            } elseif ($slug === 'faq') {
                return (int) $term->term_id;
            }
        }

        /* Polylang not configured for categories: reuse the neutral faq term. */
        if ($unassigned > 0) {
            return $unassigned;
        }

        if (!$allow_create) {
            hireai_migrate_faq_line(sprintf('[%s] WARNING: category=faq missing (dry-run: not created)', $lang));
            return 0;
        }

        /* The FAQ category is part of the posts data model. Create it when the
         * site does not have one yet so every migrated FAQ is classified. */
        $name = ('en' === $lang) ? 'FAQ' : '常见问题';
        $slug = ('en' === $lang) ? 'faq-en' : 'faq';
        $created = wp_insert_term($name, 'category', ['slug' => $slug]);
        if (is_wp_error($created)) {
            $existing_id = (int) $created->get_error_data();
            if ($created->get_error_code() === 'term_exists' && $existing_id > 0) {
                return $existing_id;
            }
            hireai_migrate_faq_line(sprintf(
                '[%s] WARNING: could not create category=%s: %s',
                $lang,
                $slug,
                $created->get_error_message()
            ));
            return 0;
        }

        $term_id = (int) ($created['term_id'] ?? 0);
        if ($term_id > 0 && function_exists('pll_set_term_language')) {
            pll_set_term_language($term_id, $lang);
        }
        hireai_migrate_faq_line(sprintf('[%s] created category=%s term=%d', $lang, $slug, $term_id));

        return $term_id;
    }
}

if (!function_exists('hireai_migrate_faq_target_pages')) {
    function hireai_migrate_faq_target_pages() {
        if (function_exists('hireai_faq_why_hireai_locate_page')
            && function_exists('hireai_faq_why_hireai_language_pages')) {
            $located = hireai_faq_why_hireai_locate_page();
            $targets = hireai_faq_why_hireai_language_pages($located);
            if ((int) ($targets['zh'] ?? 0) > 0 || (int) ($targets['en'] ?? 0) > 0) {
                return $targets;
            }
        }

        $targets = ['zh' => 0, 'en' => 0];
        $pages   = get_pages([
            'meta_key'   => '_wp_page_template',
            'meta_value' => 'page-faq.php',
            'number'     => 20,
        ]);
        foreach ((array) $pages as $page) {
            $lang = 'zh';
            if (function_exists('pll_get_post_language')) {
                $detected = strtolower(substr((string) pll_get_post_language((int) $page->ID), 0, 2));
                if ($detected === 'en') {
                    $lang = 'en';
                }
            } else {
                $slug = strtolower((string) $page->post_name);
                if (strpos($slug, 'faq-en') === 0 || in_array($slug, ['faq-2', 'faq-3'], true)) {
                    $lang = 'en';
                }
            }
            if ((int) $targets[$lang] === 0) {
                $targets[$lang] = (int) $page->ID;
            }
        }

        if ((int) $targets['zh'] === 0) {
            $page = get_page_by_path('faq');
            if ($page instanceof WP_Post) {
                $targets['zh'] = (int) $page->ID;
            }
        }
        if ((int) $targets['en'] === 0) {
            $targets['en'] = (int) $targets['zh'];
        }

        return $targets;
    }
}

if (!function_exists('hireai_faq_migrate_backup_repeater')) {
    /**
     * Snapshot the raw repeater fields before the first write.
     *
     * @param array{zh:int,en:int} $targets FAQ page IDs per language.
     * @return array<string,mixed>
     */
    function hireai_faq_migrate_backup_repeater($targets) {
        $backup = [
            'version'    => 1,
            'created_at' => time(),
            'fields'     => [],
            'empty'      => true,
        ];
        $seen = [];

        foreach (['zh', 'en'] as $lang) {
            $page_id = (int) ($targets[$lang] ?? 0);
            if ($page_id <= 0) {
                continue;
            }
            $field = ('en' === $lang) ? 'faq_data_categories_en' : 'faq_data_categories_zh';
            $key   = $page_id . ':' . $field;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $value = get_post_meta($page_id, $field, true);
            if (function_exists('get_field') && (null === $value || '' === $value)) {
                $acf_value = get_field($field, $page_id);
                if (null !== $acf_value && false !== $acf_value) {
                    $value = $acf_value;
                }
            }

            $backup['fields'][] = [
                'lang'    => $lang,
                'page_id' => $page_id,
                'field'   => $field,
                'value'   => $value,
            ];
            if (!empty($value)) {
                $backup['empty'] = false;
            }
        }

        return $backup;
    }
}

if (!function_exists('hireai_faq_posts_count')) {
    /**
     * Count real posts attached to any faq_group term.
     *
     * Trash and auto-draft are excluded so the automatic migration guard does
     * not overwrite user-owned drafts, while the count stays stable.
     *
     * @return int
     */
    function hireai_faq_posts_count() {
        global $wpdb;

        if (!isset($wpdb) || !is_object($wpdb)) {
            return 0;
        }

        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT p.ID)
               FROM {$wpdb->posts} p
               INNER JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
               INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
              WHERE p.post_type = %s
                AND p.post_status NOT IN ('trash', 'auto-draft')
                AND tt.taxonomy = %s",
            'post',
            'faq_group'
        ));
    }
}

if (!function_exists('hireai_faq_posts_restore_backup')) {
    /**
     * Roll back to the repeater snapshot and trash migrated FAQ posts.
     *
     * The migration option is set to "rolled_back" instead of deleted so the
     * init hook does not immediately migrate again. Delete that option to
     * re-enable automatic migration.
     *
     * @param bool $trash_posts Move generated posts to trash.
     * @return array<string,mixed>|WP_Error
     */
    function hireai_faq_posts_restore_backup($trash_posts = true) {
        $raw = get_option('hireai_faq_posts_backup_v1', '');
        if (!is_string($raw) || '' === $raw) {
            return new WP_Error('hireai_faq_no_backup', 'No FAQ posts migration backup found.');
        }

        $backup = json_decode($raw, true);
        if (!is_array($backup) || empty($backup['fields']) || !is_array($backup['fields'])) {
            return new WP_Error('hireai_faq_bad_backup', 'FAQ posts migration backup payload is invalid.');
        }

        $restored = 0;
        foreach ($backup['fields'] as $row) {
            if (!is_array($row) || empty($row['page_id']) || empty($row['field'])) {
                continue;
            }
            $page_id = (int) $row['page_id'];
            $field   = (string) $row['field'];
            $value   = $row['value'] ?? [];

            if (function_exists('update_field')) {
                update_field($field, $value, $page_id);
            } else {
                update_post_meta($page_id, $field, $value);
            }
            $restored++;
        }

        $trashed = 0;
        if ($trash_posts) {
            global $wpdb;
            if (isset($wpdb) && is_object($wpdb)) {
                $ids = $wpdb->get_col($wpdb->prepare(
                    "SELECT p.ID
                       FROM {$wpdb->posts} p
                       INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID
                      WHERE pm.meta_key = %s
                        AND p.post_type = %s
                        AND p.post_status <> %s",
                    '_hireai_faq_key',
                    'post',
                    'trash'
                ));
                foreach (array_map('intval', (array) $ids) as $post_id) {
                    if ($post_id > 0 && wp_trash_post($post_id)) {
                        $trashed++;
                    }
                }
            }
        }

        update_option('hireai_faq_posts_migrated_v1', 'rolled_back', false);
        delete_option('hireai_faq_posts_migrated_count_v1');
        delete_transient('hireai_faq_posts_migrate_cooldown');

        $cache = function_exists('hireai_faq_why_hireai_purge_cache')
            ? hireai_faq_why_hireai_purge_cache()
            : ['litespeed' => false, 'wp_cache' => false];

        return [
            'restored' => $restored,
            'trashed'  => $trashed,
            'cache'    => $cache,
        ];
    }
}

if (!function_exists('hireai_faq_migrate_run')) {
    /**
     * Run the repeater -> posts migration.
     *
     * @param string $mode run|dry-run
     * @return array<string,mixed>
     */
    function hireai_faq_migrate_run(string $mode = 'run'): array {
        $dry_run = in_array($mode, ['dry-run', 'dry'], true);
        $GLOBALS['hireai_faq_migrate_verbose'] = $dry_run || class_exists('WP_CLI') || 'cli' === PHP_SAPI;

        $result = [
            'mode'         => $dry_run ? 'dry-run' : 'run',
            'status'       => 'error',
            'message'      => '',
            'targets'      => ['zh' => 0, 'en' => 0],
            'totals'       => [
                'created'        => 0,
                'updated'        => 0,
                'skipped'        => 0,
                'errors'         => 0,
                'groups_created' => 0,
                'groups_found'   => 0,
            ],
            'source_rows'  => 0,
            'backup_saved' => false,
            'cache'        => ['litespeed' => false, 'wp_cache' => false],
        ];

        $targets = hireai_migrate_faq_target_pages();
        $result['targets'] = ['zh' => (int) ($targets['zh'] ?? 0), 'en' => (int) ($targets['en'] ?? 0)];

        hireai_migrate_faq_line('HireAIPeople FAQ repeater -> posts migration');
        hireai_migrate_faq_line('Mode: ' . ($dry_run ? 'dry-run (no writes)' : 'write'));
        hireai_migrate_faq_line(sprintf('Target pages: zh=%d en=%d', (int) $targets['zh'], (int) $targets['en']));

        if ((int) $targets['zh'] <= 0 && (int) $targets['en'] <= 0) {
            $result['message'] = 'FAQ page not found. Define HIREAI_FAQ_PAGE_ID or publish a page with template page-faq.php.';
            hireai_migrate_faq_line('ERROR: ' . $result['message']);
            return $result;
        }

        if (!$dry_run) {
            $backup = hireai_faq_migrate_backup_repeater($targets);
            if (!$backup['empty']) {
                if (!get_option('hireai_faq_posts_backup_v1')) {
                    update_option(
                        'hireai_faq_posts_backup_v1',
                        wp_json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        false
                    );
                }
                $result['backup_saved'] = true;
            }
        }

        $migration_totals = $result['totals'];
        $source_rows      = 0;
        $polylang_missing_logged = false;
        $unknown_counter         = 0;

        foreach (['zh', 'en'] as $lang) {
            $page_id = (int) ($targets[$lang] ?? 0);
            if ($page_id <= 0) {
                hireai_migrate_faq_line(sprintf('[%s] ERROR: no target page', $lang));
                $migration_totals['errors']++;
                continue;
            }

            $field_name = ('en' === $lang) ? 'faq_data_categories_en' : 'faq_data_categories_zh';
            $rows       = function_exists('get_field')
                ? get_field($field_name, $page_id)
                : get_post_meta($page_id, $field_name, true);
            $rows       = is_array($rows) ? array_values($rows) : [];

            /* Rebuild the exact content the current page renders: repeater rows first,
             * bundled defaults when empty, and the canonical why-hireai row first. */
            if (function_exists('hireai_faq_why_hireai_prepare_rows')) {
                $prepared = hireai_faq_why_hireai_prepare_rows($rows, $lang);
                if (is_array($prepared['rows'] ?? null)) {
                    $rows = array_values($prepared['rows']);
                }
            } elseif (empty($rows) && function_exists('hireai_faq_default_categories')) {
                $rows = hireai_faq_default_categories($lang);
            }

            hireai_migrate_faq_line('');
            hireai_migrate_faq_line(sprintf(
                '[%s] page_id=%d field=%s source_categories=%d',
                $lang,
                $page_id,
                $field_name,
                count($rows)
            ));

            $source_rows += count($rows);

            if (empty($rows)) {
                hireai_migrate_faq_line(sprintf('[%s] SKIP: no repeater or bundled categories', $lang));
                continue;
            }

            $category_term_id = hireai_migrate_faq_category_id($lang, !$dry_run);
            if ($category_term_id <= 0) {
                hireai_migrate_faq_line(sprintf(
                    '[%s] WARNING: category=faq not found; %s',
                    $lang,
                    $dry_run ? 'dry-run cannot create it' : 'posts will be created without it'
                ));
            }

            foreach ($rows as $category_index => $row) {
                if (!is_array($row)) {
                    $migration_totals['skipped']++;
                    continue;
                }

                $group_slug = hireai_migrate_faq_resolve_group($row, $lang, (int) $category_index, $unknown_counter);
                $group_name = trim((string) ($row['category_label'] ?? ''));
                if ($group_name === '') {
                    $group_name = $group_slug;
                }
                $group_order = hireai_migrate_faq_group_order_for_slug($group_slug, (int) $category_index);
                $group_extra = [
                    'kicker' => trim((string) ($row['kicker'] ?? '')),
                    'intro'  => trim((string) ($row['intro'] ?? '')),
                ];

                $existing_term = function_exists('hireai_faq_group_find_term')
                    ? hireai_faq_group_find_term($group_slug, $lang)
                    : null;

                if ($dry_run) {
                    $term_id = $existing_term instanceof WP_Term ? (int) $existing_term->term_id : 0;
                    if ($term_id > 0) {
                        $migration_totals['groups_found']++;
                        hireai_migrate_faq_line(sprintf(
                            '  [dry-run] %s group=%s term=%d existing=yes order=%d',
                            $lang,
                            $group_slug,
                            $term_id,
                            $group_order
                        ));
                    } else {
                        $migration_totals['groups_created']++;
                        hireai_migrate_faq_line(sprintf(
                            '  [dry-run] %s group=%s term=new order=%d name=%s',
                            $lang,
                            $group_slug,
                            $group_order,
                            $group_name
                        ));
                    }
                } else {
                    $term_result = hireai_faq_group_ensure_term($group_slug, $group_name, $group_order, $lang, $group_extra);
                    if (is_wp_error($term_result)) {
                        $migration_totals['errors']++;
                        hireai_migrate_faq_line(sprintf(
                            '  [%s] ERROR group=%s: %s',
                            $lang,
                            $group_slug,
                            $term_result->get_error_message()
                        ));
                        continue;
                    }
                    $term_id = (int) $term_result;
                    if ($existing_term instanceof WP_Term) {
                        $migration_totals['groups_found']++;
                    } else {
                        $migration_totals['groups_created']++;
                    }
                    hireai_migrate_faq_line(sprintf(
                        '  [%s] group=%s term=%d %s order=%d',
                        $lang,
                        $group_slug,
                        $term_id,
                        $existing_term instanceof WP_Term ? 'found' : 'created',
                        $group_order
                    ));
                }

                $entries = is_array($row['faq_entries'] ?? null) ? array_values($row['faq_entries']) : [];
                $group_created = 0;
                $group_updated = 0;
                $group_skipped = 0;
                $group_errors  = 0;

                foreach ($entries as $entry_index => $entry) {
                    if (!is_array($entry)) {
                        $group_skipped++;
                        continue;
                    }
                    $question = trim((string) ($entry['question'] ?? ''));
                    $answer   = trim((string) ($entry['answer'] ?? ''));
                    if ($question === '' && $answer === '') {
                        $group_skipped++;
                        continue;
                    }

                    $position      = (int) $entry_index + 1;
                    $idempotent_key = $lang . ':' . $group_slug . ':' . $position;
                    $existing_post_id = hireai_migrate_faq_find_post($idempotent_key);

                    if ($dry_run) {
                        if ($existing_post_id > 0) {
                            $group_updated++;
                        } else {
                            $group_created++;
                        }
                        continue;
                    }

                    $post_args = [
                        'post_type'    => 'post',
                        'post_status'  => 'publish',
                        'post_title'   => $question,
                        'post_content' => $answer,
                        'menu_order'   => $position,
                    ];

                    if ($existing_post_id > 0) {
                        $existing_post = get_post($existing_post_id);
                        $needs_update  = !($existing_post instanceof WP_Post)
                            || (string) $existing_post->post_title !== $question
                            || (string) $existing_post->post_content !== $answer
                            || (int) $existing_post->menu_order !== $position
                            || (string) $existing_post->post_status !== 'publish';

                        if ($needs_update) {
                            $post_args['ID'] = $existing_post_id;
                            $updated = wp_update_post($post_args, true);
                            if (is_wp_error($updated)) {
                                $group_errors++;
                                hireai_migrate_faq_line(sprintf(
                                    '    ERROR update %s: %s',
                                    $idempotent_key,
                                    $updated->get_error_message()
                                ));
                                continue;
                            }
                            $post_id = (int) $existing_post_id;
                            $group_updated++;
                        } else {
                            $post_id = (int) $existing_post_id;
                            $group_skipped++;
                        }
                    } else {
                        $inserted = wp_insert_post($post_args, true);
                        if (is_wp_error($inserted)) {
                            $group_errors++;
                            hireai_migrate_faq_line(sprintf(
                                '    ERROR insert %s: %s',
                                $idempotent_key,
                                $inserted->get_error_message()
                            ));
                            continue;
                        }
                        $post_id = (int) $inserted;
                        $group_created++;
                    }

                    update_post_meta($post_id, '_hireai_faq_key', $idempotent_key);

                    /* Set the post language before assigning translated categories so
                     * Polylang does not sync a category from the wrong language. */
                    if (function_exists('pll_set_post_language')) {
                        pll_set_post_language($post_id, $lang);
                    } elseif (!$polylang_missing_logged) {
                        $polylang_missing_logged = true;
                        hireai_migrate_faq_line('WARNING: pll_set_post_language() is unavailable; post languages were not set.');
                    }

                    if ($category_term_id > 0) {
                        $category_result = wp_set_post_terms($post_id, [$category_term_id], 'category', true);
                        if (is_wp_error($category_result)) {
                            $group_errors++;
                            hireai_migrate_faq_line(sprintf(
                                '    ERROR category %s: %s',
                                $idempotent_key,
                                $category_result->get_error_message()
                            ));
                        }
                    }

                    $group_result = wp_set_post_terms($post_id, [$term_id], 'faq_group', false);
                    if (is_wp_error($group_result)) {
                        $group_errors++;
                        hireai_migrate_faq_line(sprintf(
                            '    ERROR faq_group %s: %s',
                            $idempotent_key,
                            $group_result->get_error_message()
                        ));
                    }
                }

                $migration_totals['created'] += $group_created;
                $migration_totals['updated'] += $group_updated;
                $migration_totals['skipped'] += $group_skipped;
                $migration_totals['errors']  += $group_errors;

                hireai_migrate_faq_line(sprintf(
                    '  [%s] group=%s posts: created=%d updated=%d skipped=%d errors=%d',
                    $lang,
                    $group_slug,
                    $group_created,
                    $group_updated,
                    $group_skipped,
                    $group_errors
                ));
            }
        }

        $result['totals']      = $migration_totals;
        $result['source_rows'] = (int) $source_rows;

        hireai_migrate_faq_line('');
        hireai_migrate_faq_line(sprintf(
            'TOTAL%s groups_created=%d groups_found=%d posts_created=%d posts_updated=%d skipped=%d errors=%d',
            $dry_run ? ' (dry-run)' : '',
            $migration_totals['groups_created'],
            $migration_totals['groups_found'],
            $migration_totals['created'],
            $migration_totals['updated'],
            $migration_totals['skipped'],
            $migration_totals['errors']
        ));

        if ($source_rows <= 0) {
            $result['status']  = 'empty';
            $result['message'] = 'No repeater rows or bundled FAQ defaults were found.';
            return $result;
        }

        if ($migration_totals['errors'] > 0) {
            $result['status']  = 'error';
            $result['message'] = sprintf('%d error(s) during migration.', (int) $migration_totals['errors']);
            return $result;
        }

        $result['status'] = $dry_run ? 'dry-run' : 'complete';
        $result['message'] = $dry_run ? 'Dry run completed.' : 'Migration completed.';

        if (!$dry_run && function_exists('hireai_faq_why_hireai_purge_cache')) {
            $result['cache'] = hireai_faq_why_hireai_purge_cache();
        }

        return $result;
    }
}
