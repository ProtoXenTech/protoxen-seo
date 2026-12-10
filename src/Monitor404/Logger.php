<?php

namespace ProtoXen\SEO\Monitor404;

defined('ABSPATH') || exit;

/**
 * Lightweight 404 monitor with bot/asset noise filtering.
 */
final class Logger
{
    /** @var string[] */
    private const IGNORED_EXTENSIONS = [
        '.map', '.ico', '.png', '.jpg', '.jpeg', '.webp', '.gif', '.svg',
        '.css', '.js', '.woff', '.woff2', '.ttf', '.eot',
    ];

    /** @var string[] */
    private const IGNORED_FRAGMENTS = [
        'wp-login.php', 'xmlrpc.php', '.env', 'wp-config', 'wlwmanifest.xml',
    ];

    public function register(): void
    {
        add_action('template_redirect', [$this, 'capture'], 99);
    }

    public static function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'protoxen_seo_404_logs';
    }

    public function capture(): void
    {
        if (!is_404() || is_admin() || wp_doing_ajax() || wp_doing_cron()) {
            return;
        }

        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        if ($uri === '' || self::should_ignore($uri)) {
            return;
        }

        $path       = '/' . ltrim((string) wp_parse_url($uri, PHP_URL_PATH), '/');
        $referrer   = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw((string) $_SERVER['HTTP_REFERER']) : '';
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 290)) : '';

        global $wpdb;
        $table = self::table();
        $now   = current_time('mysql', true);

        $wpdb->query(
            $wpdb->prepare(
                "INSERT INTO {$table} (uri, referrer, user_agent, hits, last_accessed, created_at)
                 VALUES (%s, %s, %s, 1, %s, %s)
                 ON DUPLICATE KEY UPDATE hits = hits + 1, referrer = IF(%s != '', %s, referrer), last_accessed = %s",
                substr($path, 0, 490),
                substr($referrer, 0, 490),
                $user_agent,
                $now,
                $now,
                substr($referrer, 0, 490),
                substr($referrer, 0, 490),
                $now
            )
        );
    }

    public static function should_ignore(string $uri): bool
    {
        $lower = strtolower((string) wp_parse_url($uri, PHP_URL_PATH));
        foreach (self::IGNORED_EXTENSIONS as $ext) {
            if (str_ends_with($lower, $ext)) {
                return true;
            }
        }
        foreach (self::IGNORED_FRAGMENTS as $frag) {
            if (str_contains($lower, $frag)) {
                return true;
            }
        }
        return false;
    }

    public static function delete(int $id): bool
    {
        global $wpdb;
        return (bool) $wpdb->delete(self::table(), ['id' => $id], ['%d']);
    }

    public static function clear_all(): void
    {
        global $wpdb;
        $table = self::table();
        $wpdb->query("TRUNCATE TABLE {$table}");
    }
}
