<?php

namespace ProtoXen\SEO\Redirects;

use ProtoXen\SEO\Core\Options;

defined('ABSPATH') || exit;

/**
 * High-speed URL redirection engine with slug-change auto-redirects.
 */
final class Manager
{
    private const CACHE_KEY = 'protoxen_seo_active_redirects';

    public function register(): void
    {
        add_action('template_redirect', [$this, 'maybe_redirect'], 0);
        add_action('post_updated', [$this, 'watch_slug_change'], 10, 3);
    }

    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'protoxen_seo_redirects';
    }

    public static function invalidate_cache(): void
    {
        delete_transient(self::CACHE_KEY);
    }

    public function maybe_redirect(): void
    {
        if (is_admin() || wp_doing_ajax() || wp_doing_cron()) {
            return;
        }

        $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';
        $parsed_path = (string) wp_parse_url($request_uri, PHP_URL_PATH);
        $path        = '/' . trim($parsed_path, '/');
        if ($path !== '/') {
            $path_trailing = $path . '/';
        } else {
            $path_trailing = '/';
        }

        $rules = $this->get_active_rules();
        $rules = (array) apply_filters('protoxen_seo/redirects/rules', $rules, $path);

        foreach ($rules as $rule) {
            if (!is_array($rule)) {
                continue;
            }
            $matched_target = $this->match_rule($rule, $path, $path_trailing, $request_uri);
            if ($matched_target === null) {
                continue;
            }

            if (!empty($rule['id'])) {
                $this->record_hit((int) $rule['id']);
            }

            $code = (int) ($rule['status_code'] ?? 301);
            if ($code === 410 || $code === 451) {
                status_header($code);
                nocache_headers();
                exit;
            }

            $target = $matched_target;
            if (!str_starts_with($target, 'http://') && !str_starts_with($target, 'https://')) {
                $target = home_url('/' . ltrim($target, '/'));
            }

            // Preserve query string if target doesn't already have one.
            $query = (string) wp_parse_url($request_uri, PHP_URL_QUERY);
            if ($query !== '' && !str_contains($target, '?')) {
                $target .= '?' . $query;
            }

            wp_redirect($target, $code);
            exit;
        }
    }

    /**
     * Match a single redirect rule against the current request path.
     *
     * @param array<string, mixed> $rule
     */
    public function match_rule(array $rule, string $path, string $path_trailing, string $raw_uri): ?string
    {
        $source     = (string) ($rule['source_url'] ?? '');
        $target     = (string) ($rule['target_url'] ?? '');
        $match_type = (string) ($rule['match_type'] ?? 'exact');

        if ($source === '') {
            return null;
        }

        if ($match_type === 'regex') {
            $pattern = '#' . str_replace('#', '\#', $source) . '#i';
            if (@preg_match($pattern, $raw_uri, $matches) === 1) {
                foreach ($matches as $idx => $val) {
                    if ($idx > 0) {
                        $target = str_replace('$' . $idx, (string) $val, $target);
                    }
                }
                return $target;
            }
            return null;
        }

        $norm_source = '/' . trim($source, '/');
        if ($match_type === 'exact') {
            return ($path === $norm_source || rtrim($path_trailing, '/') === $norm_source) ? $target : null;
        }

        if ($match_type === 'starts') {
            return str_starts_with($path, $norm_source) ? $target : null;
        }

        if ($match_type === 'contains') {
            return str_contains($raw_uri, $source) ? $target : null;
        }

        return null;
    }

    public function watch_slug_change(int $post_id, \WP_Post $post_after, \WP_Post $post_before): void
    {
        if (!Options::get('general', 'auto_redirect_slugs', true)) {
            return;
        }
        if ($post_before->post_status !== 'publish' || $post_after->post_status !== 'publish') {
            return;
        }
        if ($post_before->post_name === $post_after->post_name || $post_before->post_name === '') {
            return;
        }
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        $old_link = wp_parse_url(get_permalink($post_before), PHP_URL_PATH);
        $new_link = wp_parse_url(get_permalink($post_after), PHP_URL_PATH);
        if (!$old_link || !$new_link || $old_link === $new_link) {
            return;
        }

        // Replace new slug with old slug in path if WP already updated permalink.
        $old_path = str_replace('/' . $post_after->post_name . '/', '/' . $post_before->post_name . '/', (string) $new_link);
        if ($old_path === $new_link) {
            return;
        }

        self::upsert([
            'source_url'  => $old_path,
            'target_url'  => (string) $new_link,
            'match_type'  => 'exact',
            'status_code' => 301,
            'status'      => 'active',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function get_active_rules(): array
    {
        $cached = get_transient(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        global $wpdb;
        $table = self::table();
        $rows  = $wpdb->get_results("SELECT id, source_url, target_url, match_type, status_code FROM {$table} WHERE status = 'active' ORDER BY id DESC", ARRAY_A);
        $rules = is_array($rows) ? $rows : [];

        set_transient(self::CACHE_KEY, $rules, HOUR_IN_SECONDS * 6);
        return $rules;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function upsert(array $data): int
    {
        global $wpdb;
        $table = self::table();

        $source = '/' . ltrim(trim((string) ($data['source_url'] ?? '')), '/');
        if (($data['match_type'] ?? 'exact') === 'regex') {
            $source = trim((string) ($data['source_url'] ?? ''));
        }

        $row = [
            'source_url'  => $source,
            'target_url'  => trim((string) ($data['target_url'] ?? '')),
            'match_type'  => in_array($data['match_type'] ?? 'exact', ['exact', 'starts', 'contains', 'regex'], true) ? $data['match_type'] : 'exact',
            'status_code' => in_array((int) ($data['status_code'] ?? 301), [301, 302, 307, 410, 451], true) ? (int) $data['status_code'] : 301,
            'status'      => ($data['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active',
        ];

        $id = isset($data['id']) ? (int) $data['id'] : 0;
        if ($id > 0) {
            $wpdb->update($table, $row, ['id' => $id]);
        } else {
            $wpdb->insert($table, $row);
            $id = (int) $wpdb->insert_id;
        }

        self::invalidate_cache();
        return $id;
    }

    public static function delete(int $id): bool
    {
        global $wpdb;
        $deleted = (bool) $wpdb->delete(self::table(), ['id' => $id], ['%d']);
        self::invalidate_cache();
        return $deleted;
    }

    private function record_hit(int $id): void
    {
        global $wpdb;
        $table = self::table();
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$table} SET hits = hits + 1, last_accessed = %s WHERE id = %d",
                current_time('mysql', true),
                $id
            )
        );
    }
}
