<?php
/**
 * Seed the FAQ category "why-hireai" into the ACF nested repeater.
 *
 * Usage (WP-CLI):
 *   wp eval-file scripts/seed-faq-why-hireai.php --path=/www/wwwroot/<site>
 *   wp eval-file scripts/seed-faq-why-hireai.php --path=/www/wwwroot/<site> -- --force
 *
 * The script is idempotent: if a category whose category_key is "why-hireai"
 * already exists in the target language repeater, it prints SKIP and writes
 * nothing. Use --force (or FORCE=1) to replace the existing row and move it
 * back to position 1.
 *
 * The category metadata and Q&A content live in
 * lib/faq-data.php::hireai_faq_why_hireai_seed_payload(); this script only
 * applies that canonical payload to the target page.
 *
 * @version 1.1.0
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "This script must run through WordPress/WP-CLI.\n");
    exit(1);
}

if (!function_exists('hireai_seed_faq_log')) {
    function hireai_seed_faq_log($message) {
        if (class_exists('WP_CLI')) {
            WP_CLI::log($message);
            return;
        }
        echo $message . PHP_EOL;
    }
}

if (!function_exists('hireai_seed_faq_guess_language')) {
    function hireai_seed_faq_guess_language($page_id) {
        if (function_exists('pll_get_post_language')) {
            $language = (string) pll_get_post_language($page_id);
            if ($language !== '') {
                return ('en' === $language) ? 'en' : 'zh';
            }
        }

        $slug = (string) get_post_field('post_name', $page_id);
        if ($slug === 'faq-3' || $slug === 'faq-2' || $slug === 'faq-en' || strpos($slug, 'faq-en-') === 0) {
            return 'en';
        }

        return 'zh';
    }
}

if (!function_exists('hireai_seed_faq_category')) {
    /**
     * Prepend the category to a repeater unless it already exists.
     *
     * @return array{status:string,old:int,new:int,entries:int}
     */
    function hireai_seed_faq_category($page_id, $lang, $force) {
        $field_name = ('en' === $lang) ? 'faq_data_categories_en' : 'faq_data_categories_zh';
        $field_key  = ('en' === $lang) ? 'field_faq_data_categories_en' : 'field_faq_data_categories_zh';

        $rows = get_field($field_name, $page_id);
        $rows = is_array($rows) ? $rows : [];
        /* If nothing is saved yet, base the new list on the bundled defaults so
         * seeding why-hireai does not drop the other FAQ categories. */
        if (empty($rows) && function_exists('hireai_faq_default_categories')) {
            $rows = hireai_faq_default_categories($lang);
        }
        $old_count = count($rows);
        $existing_index = null;

        foreach ($rows as $index => $row) {
            $key = isset($row['category_key']) ? trim((string) $row['category_key']) : '';
            if ('why-hireai' === $key) {
                $existing_index = $index;
                break;
            }
        }

        if (null !== $existing_index && !$force) {
            return [
                'status' => 'skip',
                'old' => $old_count,
                'new' => $old_count,
                'entries' => is_array($rows[$existing_index]['faq_entries'] ?? null)
                    ? count($rows[$existing_index]['faq_entries'])
                    : 0,
            ];
        }

        if (null !== $existing_index) {
            unset($rows[$existing_index]);
            $rows = array_values($rows);
        }

        $payload = hireai_faq_why_hireai_seed_payload();
        $seed    = $payload[$lang] ?? [];
        $new_row = is_array($seed['category'] ?? null) ? $seed['category'] : [];
        $new_row['faq_entries'] = is_array($seed['items'] ?? null) ? $seed['items'] : [];
        array_unshift($rows, $new_row);

        $updated = update_field($field_key, $rows, $page_id);

        if (function_exists('acf_flush_value_cache')) {
            acf_flush_value_cache($page_id, $field_name);
        }
        $saved = get_field($field_name, $page_id);
        $saved = is_array($saved) ? $saved : [];

        $saved_row = null;
        foreach ($saved as $saved_row_candidate) {
            if (isset($saved_row_candidate['category_key'])
                && 'why-hireai' === trim((string) $saved_row_candidate['category_key'])
            ) {
                $saved_row = $saved_row_candidate;
                break;
            }
        }
        $verified = is_array($saved_row)
            && is_array($saved_row['faq_entries'] ?? null)
            && count($saved_row['faq_entries']) === count($new_row['faq_entries']);

        if (!$updated && !$verified) {
            return [
                'status' => 'error',
                'old' => $old_count,
                'new' => $old_count,
                'entries' => 0,
            ];
        }

        return [
            'status' => (null !== $existing_index) ? 'replaced' : 'inserted',
            'old' => $old_count,
            'new' => count($saved),
            'entries' => count($new_row['faq_entries']),
        ];
    }
}

if (!function_exists('hireai_faq_why_hireai_seed_payload')) {
    hireai_seed_faq_log('[ERROR] Canonical why-hireai payload is unavailable; load the theme functions first.');
    return;
}

if (!function_exists('get_field') || !function_exists('update_field')) {
    hireai_seed_faq_log('[ERROR] ACF is not active; get_field/update_field are unavailable.');
    return;
}

$force = in_array('--force', (array) ($args ?? []), true)
    || in_array('--force', (array) ($_SERVER['argv'] ?? []), true)
    || ('1' === (string) getenv('FORCE'));

$page_ids = [];
$primary  = get_page_by_path('faq', OBJECT, 'page');
if ($primary instanceof WP_Post) {
    $page_ids[] = (int) $primary->ID;
    if (function_exists('pll_get_post')) {
        foreach (['zh', 'en'] as $language) {
            $translated_id = (int) pll_get_post($primary->ID, $language);
            if ($translated_id > 0) {
                $page_ids[] = $translated_id;
            }
        }
    }
}

foreach (['faq-3', 'faq-2', 'faq-en'] as $slug) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    if ($page instanceof WP_Post) {
        $page_ids[] = (int) $page->ID;
    }
}

$template_pages = get_posts([
    'post_type' => 'page',
    'post_status' => ['publish', 'draft', 'pending', 'private'],
    'posts_per_page' => -1,
    'fields' => 'ids',
    'meta_key' => '_wp_page_template',
    'meta_value' => 'page-faq.php',
    'lang' => '',
]);
foreach ($template_pages as $template_page_id) {
    $page_ids[] = (int) $template_page_id;
}

$page_ids = array_values(array_unique(array_filter(array_map('absint', $page_ids))));
if (empty($page_ids)) {
    hireai_seed_faq_log('[ERROR] No page using page-faq.php found.');
    return;
}

$targets = [];
$has_zh_target = false;
$has_en_target = false;
foreach ($page_ids as $page_id) {
    $language = hireai_seed_faq_guess_language($page_id);
    $targets[$page_id][$language] = true;
    if ('en' === $language) {
        $has_en_target = true;
    } else {
        $has_zh_target = true;
    }
}

/* Single-page fallback: keep both language repeaters available for manual editing. */
if (!$has_zh_target) {
    $targets[$page_ids[0]]['zh'] = true;
}
if (!$has_en_target) {
    $targets[$page_ids[0]]['en'] = true;
}

hireai_seed_faq_log('FAQ why-hireai seeder: ' . count($targets) . ' page(s), force=' . ($force ? 'yes' : 'no'));

foreach ($targets as $page_id => $languages) {
    $permalink = get_permalink($page_id);
    foreach (array_keys($languages) as $language) {
        $result = hireai_seed_faq_category((int) $page_id, $language, $force);
        $label = sprintf(
            'page #%d %s [%s]:',
            $page_id,
            $permalink ? $permalink : '(no permalink)',
            $language
        );

        if ('skip' === $result['status']) {
            hireai_seed_faq_log('[SKIP] ' . $label . ' why-hireai already exists (use --force to overwrite).');
            continue;
        }
        if ('error' === $result['status']) {
            hireai_seed_faq_log('[ERROR] ' . $label . ' update_field() failed.');
            continue;
        }

        hireai_seed_faq_log(sprintf(
            '[%s] %s categories %d -> %d, why-hireai entries=%d',
            strtoupper($result['status']),
            $label,
            $result['old'],
            $result['new'],
            $result['entries']
        ));
    }
}
