<?php
/**
 * WP-CLI wrapper for the shared FAQ repeater -> posts migration.
 *
 * Usage:
 *   wp eval-file scripts/migrate-faq-to-posts.php -- --dry-run
 *   wp eval-file scripts/migrate-faq-to-posts.php
 *
 * The implementation lives in lib/faq-migrate.php and is also called by
 * hireai_faq_posts_maybe_migrate() on init 25. There is only one copy.
 *
 * @version 3.14.1
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/../lib/faq-migrate.php';

$migration_args = isset($args) && is_array($args) ? $args : [];
$dry_run        = in_array('--dry-run', $migration_args, true) || in_array('--dry', $migration_args, true);
$result         = hireai_faq_migrate_run($dry_run ? 'dry-run' : 'run');

if (class_exists('WP_CLI')) {
    WP_CLI::line(sprintf(
        'RESULT status=%s source_rows=%d posts_created=%d posts_updated=%d groups_created=%d groups_found=%d errors=%d',
        (string) ($result['status'] ?? 'unknown'),
        (int) ($result['source_rows'] ?? 0),
        (int) ($result['totals']['created'] ?? 0),
        (int) ($result['totals']['updated'] ?? 0),
        (int) ($result['totals']['groups_created'] ?? 0),
        (int) ($result['totals']['groups_found'] ?? 0),
        (int) ($result['totals']['errors'] ?? 0)
    ));
    if (!empty($result['message'])) {
        WP_CLI::line('MESSAGE ' . (string) $result['message']);
    }
}
