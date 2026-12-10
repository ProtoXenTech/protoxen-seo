<?php

namespace ProtoXen\SEO\Core;

defined('ABSPATH') || exit;

/**
 * Idempotent migrator from Rank Math SEO metadata to ProtoXen SEO.
 */
final class Migrator
{
    /**
     * Run migration of postmeta and termmeta from Rank Math.
     *
     * @return array{post_meta_migrated:int, term_meta_migrated:int, dry_run:bool}
     */
    public static function run(bool $dry_run = false): array
    {
        global $wpdb;

        $post_count = 0;
        $term_count = 0;
        $map        = Meta::rank_math_key_map();

        foreach ($map as $px_key => $rm_key) {
            $target_key = Meta::PREFIX . $px_key;

            $post_rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s",
                    $rm_key
                )
            );

            foreach ($post_rows as $row) {
                $existing = get_post_meta((int) $row->post_id, $target_key, true);
                if ($existing !== '' && $existing !== [] && $existing !== false) {
                    continue;
                }
                if (!$dry_run) {
                    update_post_meta((int) $row->post_id, $target_key, maybe_unserialize($row->meta_value));
                }
                $post_count++;
            }

            $term_rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT term_id, meta_value FROM {$wpdb->termmeta} WHERE meta_key = %s",
                    $rm_key
                )
            );

            foreach ($term_rows as $row) {
                $existing = get_term_meta((int) $row->term_id, $target_key, true);
                if ($existing !== '' && $existing !== [] && $existing !== false) {
                    continue;
                }
                if (!$dry_run) {
                    update_term_meta((int) $row->term_id, $target_key, maybe_unserialize($row->meta_value));
                }
                $term_count++;
            }
        }

        $redirects_count = self::migrate_redirects($dry_run);
        $logs_count      = self::migrate_404_logs($dry_run);

        return [
            'post_meta_migrated' => $post_count,
            'term_meta_migrated' => $term_count,
            'redirects_migrated' => $redirects_count,
            'logs_404_migrated'  => $logs_count,
            'dry_run'            => $dry_run,
        ];
    }

    private static function migrate_redirects(bool $dry_run): int
    {
        global $wpdb;
        $rm_table = $wpdb->prefix . 'rank_math_redirections';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $rm_table)) !== $rm_table) {
            return 0;
        }

        $count = 0;
        $rows  = $wpdb->get_results("SELECT sources, url_to, header_code, status FROM {$rm_table}");
        foreach ($rows as $row) {
            $sources = maybe_unserialize($row->sources);
            if (!is_array($sources)) {
                continue;
            }
            foreach ($sources as $src) {
                $pattern = is_array($src) ? (string) ($src['pattern'] ?? '') : '';
                $comp    = is_array($src) ? (string) ($src['comparison'] ?? 'exact') : 'exact';
                if ($pattern === '') {
                    continue;
                }
                if (!$dry_run) {
                    \ProtoXen\SEO\Redirects\Manager::upsert([
                        'source_url'  => $pattern,
                        'target_url'  => (string) $row->url_to,
                        'match_type'  => in_array($comp, ['exact', 'starts', 'contains', 'regex'], true) ? $comp : 'exact',
                        'status_code' => (int) $row->header_code ?: 301,
                        'status'      => $row->status === 'active' ? 'active' : 'inactive',
                    ]);
                }
                $count++;
            }
        }
        return $count;
    }

    private static function migrate_404_logs(bool $dry_run): int
    {
        global $wpdb;
        $rm_table = $wpdb->prefix . 'rank_math_404_logs';
        $px_table = \ProtoXen\SEO\Monitor404\Logger::table();
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $rm_table)) !== $rm_table) {
            return 0;
        }

        $count = 0;
        $rows  = $wpdb->get_results("SELECT uri, referer, user_agent, times_accessed, accessed FROM {$rm_table}");
        foreach ($rows as $row) {
            $uri = '/' . ltrim((string) wp_parse_url((string) $row->uri, PHP_URL_PATH), '/');
            if ($uri === '/' || \ProtoXen\SEO\Monitor404\Logger::should_ignore($uri)) {
                continue;
            }
            if (!$dry_run) {
                $wpdb->query(
                    $wpdb->prepare(
                        "INSERT IGNORE INTO {$px_table} (uri, referrer, user_agent, hits, last_accessed, created_at)
                         VALUES (%s, %s, %s, %d, %s, %s)",
                        substr($uri, 0, 490),
                        substr((string) $row->referer, 0, 490),
                        substr((string) $row->user_agent, 0, 290),
                        max(1, (int) $row->times_accessed),
                        $row->accessed ?: current_time('mysql', true),
                        $row->accessed ?: current_time('mysql', true)
                    )
                );
            }
            $count++;
        }
        return $count;
    }

    public static function register_cli(): void
    {
        if (!defined('WP_CLI') || !WP_CLI) {
            return;
        }

        \WP_CLI::add_command('protoxen-seo migrate', static function (array $args, array $assoc_args): void {
            $dry_run = isset($assoc_args['dry-run']);
            $result  = self::run($dry_run);
            $prefix  = $dry_run ? '[DRY RUN] ' : '';

            \WP_CLI::success(sprintf(
                '%sMigrated %d post meta, %d term meta, %d redirects, and %d 404 logs from Rank Math.',
                $prefix,
                $result['post_meta_migrated'],
                $result['term_meta_migrated'],
                $result['redirects_migrated'],
                $result['logs_404_migrated']
            ));
        });
    }
}
