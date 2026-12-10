<?php

namespace ProtoXen\SEO\Content;

use ProtoXen\SEO\Core\Meta;

defined('ABSPATH') || exit;

/**
 * Internal/external link counter, orphan page detector, and contextual link suggester.
 */
final class LinkAssistant
{
    public function register(): void
    {
        add_action('save_post', [$this, 'index_post_links'], 20, 2);
        add_action('delete_post', [$this, 'delete_post_links']);
    }

    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'protoxen_seo_links';
    }

    public function index_post_links(int $post_id, \WP_Post $post): void
    {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        if ($post->post_status !== 'publish' || !in_array($post->post_type, ['post', 'page', 'product'], true)) {
            return;
        }

        global $wpdb;
        $table = self::table();
        $wpdb->delete($table, ['post_id' => $post_id], ['%d']);

        $links    = self::extract_links((string) $post->post_content, (string) wp_parse_url(home_url(), PHP_URL_HOST));
        $internal = 0;
        $external = 0;

        foreach ($links as $link) {
            $target_id = 0;
            if ($link['type'] === 'internal') {
                $internal++;
                $target_id = (int) url_to_postid($link['url']);
            } else {
                $external++;
            }

            $wpdb->insert($table, [
                'post_id'        => $post_id,
                'target_post_id' => $target_id,
                'url'            => substr($link['url'], 0, 490),
                'type'           => $link['type'],
            ], ['%d', '%d', '%s', '%s']);
        }

        update_post_meta($post_id, 'protoxen_seo_link_counts', [
            'internal' => $internal,
            'external' => $external,
        ]);
    }

    public function delete_post_links(int $post_id): void
    {
        global $wpdb;
        $table = self::table();
        $wpdb->delete($table, ['post_id' => $post_id], ['%d']);
        $wpdb->delete($table, ['target_post_id' => $post_id], ['%d']);
    }

    /**
     * Extract unique anchor URLs and classify internal vs external.
     *
     * @return array<int, array{url:string, type:string}>
     */
    public static function extract_links(string $content, string $site_host): array
    {
        if ($content === '' || !preg_match_all('/<a\s[^>]*href=["\']([^"\']+)["\']/i', $content, $matches)) {
            return [];
        }

        $results = [];
        $seen    = [];
        foreach ($matches[1] as $raw_url) {
            $url = trim($raw_url);
            if ($url === '' || str_starts_with($url, '#') || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:') || str_starts_with($url, 'javascript:')) {
                continue;
            }
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;

            $host = (string) wp_parse_url($url, PHP_URL_HOST);
            $type = ($host === '' || strtolower($host) === strtolower($site_host)) ? 'internal' : 'external';
            $results[] = ['url' => $url, 'type' => $type];
        }

        return $results;
    }

    /**
     * Get incoming internal link count for a post.
     */
    public static function get_incoming_count(int $post_id): int
    {
        global $wpdb;
        $table = self::table();
        return (int) $wpdb->get_var(
            $wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE target_post_id = %d AND type = 'internal'", $post_id)
        );
    }

    /**
     * Find published posts/pages/products with 0 incoming internal links.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function get_orphan_pages(int $limit = 50): array
    {
        global $wpdb;
        $table = self::table();

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.ID, p.post_title, p.post_type, p.post_date
                 FROM {$wpdb->posts} p
                 LEFT JOIN {$table} l ON l.target_post_id = p.ID AND l.type = 'internal'
                 WHERE p.post_status = 'publish'
                   AND p.post_type IN ('post', 'page', 'product')
                   AND l.id IS NULL
                 ORDER BY p.post_date DESC
                 LIMIT %d",
                $limit
            ),
            ARRAY_A
        );

        if (!is_array($rows)) {
            return [];
        }

        return array_map(static function (array $row): array {
            $id     = (int) $row['ID'];
            $counts = get_post_meta($id, 'protoxen_seo_link_counts', true);
            return [
                'id'          => $id,
                'title'       => $row['post_title'],
                'post_type'   => $row['post_type'],
                'url'         => get_permalink($id),
                'edit_url'    => get_edit_post_link($id, 'raw'),
                'cornerstone' => (bool) Meta::get_post($id, 'cornerstone', false),
                'outbound'    => is_array($counts) ? (int) ($counts['internal'] ?? 0) : 0,
            ];
        }, $rows);
    }

    /**
     * Suggest internal link targets for a post based on title & focus keyword overlap.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function suggest_links(int $post_id, int $limit = 8): array
    {
        $post = get_post($post_id);
        if (!$post instanceof \WP_Post) {
            return [];
        }

        $seed_text = trim($post->post_title . ' ' . (string) Meta::get_post($post_id, 'focus_keyword', ''));
        $tokens    = array_values(array_unique(array_filter(
            preg_split('/[^a-z0-9]+/i', strtolower($seed_text)) ?: [],
            static fn(string $t): bool => strlen($t) >= 4
        )));

        if (empty($tokens)) {
            return [];
        }

        $candidates = get_posts([
            'post_type'      => ['post', 'page', 'product'],
            'post_status'    => 'publish',
            'posts_per_page' => 80,
            'post__not_in'   => [$post_id],
        ]);

        $scored = [];
        foreach ($candidates as $cand) {
            $haystack = strtolower($cand->post_title . ' ' . (string) Meta::get_post($cand->ID, 'focus_keyword', ''));
            $score    = 0;
            foreach ($tokens as $tok) {
                if (str_contains($haystack, $tok)) {
                    $score += 10;
                }
            }
            if ((bool) Meta::get_post($cand->ID, 'cornerstone', false)) {
                $score += 5;
            }
            if ($score > 0) {
                $scored[] = [
                    'id'          => $cand->ID,
                    'title'       => $cand->post_title,
                    'post_type'   => $cand->post_type,
                    'url'         => get_permalink($cand->ID),
                    'score'       => $score,
                    'cornerstone' => (bool) Meta::get_post($cand->ID, 'cornerstone', false),
                ];
            }
        }

        usort($scored, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, $limit);
    }
}
