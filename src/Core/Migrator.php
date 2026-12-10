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

        return [
            'post_meta_migrated' => $post_count,
            'term_meta_migrated' => $term_count,
            'dry_run'            => $dry_run,
        ];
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
                '%sMigrated %d post meta entries and %d term meta entries from Rank Math.',
                $prefix,
                $result['post_meta_migrated'],
                $result['term_meta_migrated']
            ));
        });
    }
}
