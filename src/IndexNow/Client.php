<?php

namespace ProtoXen\SEO\IndexNow;

use ProtoXen\SEO\Core\Options;

defined('ABSPATH') || exit;

/**
 * Native IndexNow API client for Bing, Yandex, Naver, and Seznam.
 */
final class Client
{
    private const KEY_OPTION = 'protoxen_seo_indexnow_key';
    private const LOG_OPTION = 'protoxen_seo_indexnow_log';
    private const ENDPOINT   = 'https://api.indexnow.org/indexnow';

    public function register(): void
    {
        add_action('template_redirect', [$this, 'serve_key_file'], 0);
        add_action('transition_post_status', [$this, 'on_status_transition'], 10, 3);
    }

    public static function get_api_key(): string
    {
        $key = (string) get_option(self::KEY_OPTION, '');
        if (strlen($key) < 16) {
            $key = bin2hex(random_bytes(16));
            update_option(self::KEY_OPTION, $key, false);
        }
        return $key;
    }

    public static function regenerate_key(): string
    {
        $key = bin2hex(random_bytes(16));
        update_option(self::KEY_OPTION, $key, false);
        return $key;
    }

    public function serve_key_file(): void
    {
        $request_path = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
        if ($request_path === '' || !str_ends_with($request_path, '.txt')) {
            return;
        }

        $key = self::get_api_key();
        if ($request_path !== $key . '.txt') {
            return;
        }

        status_header(200);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $key; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    public function on_status_transition(string $new_status, string $old_status, \WP_Post $post): void
    {
        if (wp_is_post_revision($post->ID) || wp_is_post_autosave($post->ID)) {
            return;
        }

        $allowed = (array) Options::get('general', 'indexnow_post_types', ['post', 'page', 'product']);
        if (!in_array($post->post_type, $allowed, true)) {
            return;
        }

        $should_ping = ($new_status === 'publish') || ($old_status === 'publish' && $new_status === 'trash');
        if (!$should_ping) {
            return;
        }

        $url = get_permalink($post->ID);
        if (!$url) {
            return;
        }

        self::submit_urls([$url], true);
    }

    /**
     * @param string[] $urls
     * @return array{success:bool, code:int, url_count:int, message:string}
     */
    public static function submit_urls(array $urls, bool $non_blocking = false): array
    {
        $clean = array_values(array_unique(array_filter(array_map('esc_url_raw', $urls))));
        if (empty($clean)) {
            return ['success' => false, 'code' => 0, 'url_count' => 0, 'message' => 'No valid URLs provided.'];
        }

        $key  = self::get_api_key();
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);

        $response = wp_remote_post(self::ENDPOINT, [
            'headers'     => ['Content-Type' => 'application/json; charset=utf-8'],
            'body'        => wp_json_encode([
                'host'        => $host,
                'key'         => $key,
                'keyLocation' => home_url('/' . $key . '.txt'),
                'urlList'     => $clean,
            ]),
            'timeout'     => $non_blocking ? 2 : 10,
            'blocking'    => !$non_blocking,
            'data_format' => 'body',
        ]);

        if (is_wp_error($response)) {
            $entry = [
                'time'    => gmdate('c'),
                'urls'    => $clean,
                'status'  => 'error',
                'code'    => 0,
                'message' => $response->get_error_message(),
            ];
            self::append_log($entry);
            return ['success' => false, 'code' => 0, 'url_count' => count($clean), 'message' => $response->get_error_message()];
        }

        $code    = $non_blocking ? 202 : (int) wp_remote_retrieve_response_code($response);
        $success = ($code >= 200 && $code < 300);
        $message = $non_blocking ? 'Queued (async)' : ($success ? 'Submitted' : 'HTTP ' . $code);

        self::append_log([
            'time'    => gmdate('c'),
            'urls'    => $clean,
            'status'  => $success ? 'ok' : 'error',
            'code'    => $code,
            'message' => $message,
        ]);

        return ['success' => $success, 'code' => $code, 'url_count' => count($clean), 'message' => $message];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function get_log(): array
    {
        $log = get_option(self::LOG_OPTION, []);
        return is_array($log) ? $log : [];
    }

    /**
     * @param array<string, mixed> $entry
     */
    private static function append_log(array $entry): void
    {
        $log = self::get_log();
        array_unshift($log, $entry);
        $log = array_slice($log, 0, 50);
        update_option(self::LOG_OPTION, $log, false);
    }
}
