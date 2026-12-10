<?php

namespace ProtoXen\SEO\REST;

use ProtoXen\SEO\Content\LinkAssistant;
use ProtoXen\SEO\Core\Migrator;
use ProtoXen\SEO\Core\Options;
use ProtoXen\SEO\IndexNow\Client as IndexNowClient;
use ProtoXen\SEO\Monitor404\Logger as Monitor404Logger;
use ProtoXen\SEO\Redirects\Manager as RedirectsManager;
use ProtoXen\SEO\Sitemap\Generator as SitemapGenerator;

defined('ABSPATH') || exit;

/**
 * REST API controller for ProtoXen SEO admin dashboard.
 */
final class ApiController
{
    public const NAMESPACE = 'protoxen-seo/v1';

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes(): void
    {
        register_rest_route(self::NAMESPACE, '/settings', [
            [
                'methods'             => 'GET',
                'callback'            => [$this, 'get_settings'],
                'permission_callback' => [$this, 'can_manage'],
            ],
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'save_settings'],
                'permission_callback' => [$this, 'can_manage'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/migrate', [
            'methods'             => 'POST',
            'callback'            => [$this, 'run_migration'],
            'permission_callback' => [$this, 'can_manage'],
        ]);

        register_rest_route(self::NAMESPACE, '/sitemap/flush', [
            'methods'             => 'POST',
            'callback'            => [$this, 'flush_sitemap'],
            'permission_callback' => [$this, 'can_manage'],
        ]);

        // Redirections
        register_rest_route(self::NAMESPACE, '/redirects', [
            [
                'methods'             => 'GET',
                'callback'            => [$this, 'get_redirects'],
                'permission_callback' => [$this, 'can_manage'],
            ],
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'save_redirect'],
                'permission_callback' => [$this, 'can_manage'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/redirects/(?P<id>\d+)', [
            'methods'             => 'DELETE',
            'callback'            => [$this, 'delete_redirect'],
            'permission_callback' => [$this, 'can_manage'],
        ]);

        // 404 Monitor
        register_rest_route(self::NAMESPACE, '/404-logs', [
            [
                'methods'             => 'GET',
                'callback'            => [$this, 'get_404_logs'],
                'permission_callback' => [$this, 'can_manage'],
            ],
            [
                'methods'             => 'DELETE',
                'callback'            => [$this, 'clear_404_logs'],
                'permission_callback' => [$this, 'can_manage'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/404-logs/(?P<id>\d+)', [
            'methods'             => 'DELETE',
            'callback'            => [$this, 'delete_404_log'],
            'permission_callback' => [$this, 'can_manage'],
        ]);

        // IndexNow
        register_rest_route(self::NAMESPACE, '/indexnow', [
            [
                'methods'             => 'GET',
                'callback'            => [$this, 'get_indexnow'],
                'permission_callback' => [$this, 'can_manage'],
            ],
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'submit_indexnow'],
                'permission_callback' => [$this, 'can_manage'],
            ],
        ]);

        register_rest_route(self::NAMESPACE, '/indexnow/regenerate', [
            'methods'             => 'POST',
            'callback'            => [$this, 'regenerate_indexnow_key'],
            'permission_callback' => [$this, 'can_manage'],
        ]);

        // Link Assistant & Orphans
        register_rest_route(self::NAMESPACE, '/links/orphans', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_orphan_pages'],
            'permission_callback' => [$this, 'can_manage'],
        ]);

        register_rest_route(self::NAMESPACE, '/links/suggestions', [
            'methods'             => 'GET',
            'callback'            => [$this, 'get_link_suggestions'],
            'permission_callback' => static fn(): bool => current_user_can('edit_posts'),
        ]);
    }

    public function can_manage(): bool
    {
        return current_user_can('manage_options');
    }

    public function get_settings(): \WP_REST_Response
    {
        $data = [];
        foreach (array_keys(Options::GROUPS) as $group) {
            $data[$group] = Options::get($group);
        }

        return rest_ensure_response([
            'settings' => $data,
            'health'   => $this->collect_health_stats(),
        ]);
    }

    public function save_settings(\WP_REST_Request $request): \WP_REST_Response
    {
        $payload = $request->get_json_params();
        if (!is_array($payload)) {
            return new \WP_REST_Response(['message' => __('Invalid JSON payload.', 'protoxen-seo')], 400);
        }

        foreach ($payload as $group => $values) {
            if (!isset(Options::GROUPS[$group]) || !is_array($values)) {
                continue;
            }
            $sanitized = $this->sanitize_group($group, $values);
            Options::update($group, $sanitized);
        }

        SitemapGenerator::invalidate_cache();
        flush_rewrite_rules(false);

        return rest_ensure_response([
            'saved'    => true,
            'settings' => $this->get_settings()->get_data()['settings'],
        ]);
    }

    public function run_migration(\WP_REST_Request $request): \WP_REST_Response
    {
        $dry_run = (bool) $request->get_param('dry_run');
        $result  = Migrator::run($dry_run);
        return rest_ensure_response($result);
    }

    public function flush_sitemap(): \WP_REST_Response
    {
        SitemapGenerator::invalidate_cache();
        flush_rewrite_rules(false);
        return rest_ensure_response(['flushed' => true]);
    }

    public function get_redirects(\WP_REST_Request $request): \WP_REST_Response
    {
        global $wpdb;
        $table  = RedirectsManager::table();
        $search = sanitize_text_field((string) $request->get_param('search'));
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$table} WHERE source_url LIKE %s OR target_url LIKE %s ORDER BY id DESC LIMIT 200",
                $like,
                $like
            ), ARRAY_A);
        } else {
            $rows = $wpdb->get_results("SELECT * FROM {$table} ORDER BY id DESC LIMIT 200", ARRAY_A);
        }
        return rest_ensure_response(['items' => is_array($rows) ? $rows : []]);
    }

    public function save_redirect(\WP_REST_Request $request): \WP_REST_Response
    {
        $payload = $request->get_json_params();
        if (!is_array($payload) || empty($payload['source_url'])) {
            return new \WP_REST_Response(['message' => __('Source URL is required.', 'protoxen-seo')], 400);
        }

        $id = RedirectsManager::upsert([
            'id'          => (int) ($payload['id'] ?? 0),
            'source_url'  => sanitize_text_field((string) $payload['source_url']),
            'target_url'  => sanitize_text_field((string) ($payload['target_url'] ?? '')),
            'match_type'  => sanitize_key((string) ($payload['match_type'] ?? 'exact')),
            'status_code' => (int) ($payload['status_code'] ?? 301),
            'status'      => sanitize_key((string) ($payload['status'] ?? 'active')),
        ]);

        if (!empty($payload['from_404_id'])) {
            Monitor404Logger::delete((int) $payload['from_404_id']);
        }

        return rest_ensure_response(['id' => $id, 'saved' => true]);
    }

    public function delete_redirect(\WP_REST_Request $request): \WP_REST_Response
    {
        $deleted = RedirectsManager::delete((int) $request->get_param('id'));
        return rest_ensure_response(['deleted' => $deleted]);
    }

    public function get_404_logs(): \WP_REST_Response
    {
        global $wpdb;
        $table = Monitor404Logger::table();
        $rows  = $wpdb->get_results("SELECT * FROM {$table} ORDER BY hits DESC, last_accessed DESC LIMIT 200", ARRAY_A);
        return rest_ensure_response(['items' => is_array($rows) ? $rows : []]);
    }

    public function delete_404_log(\WP_REST_Request $request): \WP_REST_Response
    {
        $deleted = Monitor404Logger::delete((int) $request->get_param('id'));
        return rest_ensure_response(['deleted' => $deleted]);
    }

    public function clear_404_logs(): \WP_REST_Response
    {
        Monitor404Logger::clear_all();
        return rest_ensure_response(['cleared' => true]);
    }

    public function get_indexnow(): \WP_REST_Response
    {
        $key = IndexNowClient::get_api_key();
        return rest_ensure_response([
            'key'      => $key,
            'key_url'  => home_url('/' . $key . '.txt'),
            'log'      => IndexNowClient::get_log(),
        ]);
    }

    public function submit_indexnow(\WP_REST_Request $request): \WP_REST_Response
    {
        $payload = $request->get_json_params();
        $raw     = is_array($payload) ? (string) ($payload['urls'] ?? '') : '';
        $urls    = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: []));
        $result  = IndexNowClient::submit_urls($urls, false);
        return rest_ensure_response(array_merge($result, ['log' => IndexNowClient::get_log()]));
    }

    public function regenerate_indexnow_key(): \WP_REST_Response
    {
        $key = IndexNowClient::regenerate_key();
        return rest_ensure_response([
            'key'     => $key,
            'key_url' => home_url('/' . $key . '.txt'),
        ]);
    }

    public function get_orphan_pages(): \WP_REST_Response
    {
        return rest_ensure_response([
            'items' => LinkAssistant::get_orphan_pages(100),
        ]);
    }

    public function get_link_suggestions(\WP_REST_Request $request): \WP_REST_Response
    {
        $post_id = (int) $request->get_param('post_id');
        return rest_ensure_response([
            'items' => $post_id > 0 ? LinkAssistant::suggest_links($post_id) : [],
        ]);
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    private function sanitize_group(string $group, array $values): array
    {
        $clean = [];
        foreach ($values as $key => $val) {
            $k = sanitize_key((string) $key);
            if (is_bool($val)) {
                $clean[$k] = $val;
            } elseif (is_int($val)) {
                $clean[$k] = $val;
            } elseif (is_array($val)) {
                $clean[$k] = array_values(array_filter(array_map('sanitize_text_field', $val), static fn($v) => $v !== ''));
            } elseif (in_array($k, ['robots_txt_extra', 'llms_txt_intro', 'home_description', 'post_description', 'page_description', 'product_description', 'category_description', 'product_cat_description'], true)) {
                $clean[$k] = sanitize_textarea_field((string) $val);
            } elseif (in_array($k, ['org_logo', 'default_og_image', 'return_policy_url'], true)) {
                $clean[$k] = esc_url_raw((string) $val);
            } else {
                $clean[$k] = sanitize_text_field((string) $val);
            }
        }
        return $clean;
    }

    /**
     * @return array<string, mixed>
     */
    private function collect_health_stats(): array
    {
        $posts    = wp_count_posts('post');
        $pages    = wp_count_posts('page');
        $products = post_type_exists('product') ? wp_count_posts('product') : null;

        return [
            'sitemap_url'      => home_url('/sitemap_index.xml'),
            'llms_url'         => home_url('/llms.txt'),
            'robots_url'       => home_url('/robots.txt'),
            'published_posts'  => isset($posts->publish) ? (int) $posts->publish : 0,
            'published_pages'  => isset($pages->publish) ? (int) $pages->publish : 0,
            'published_prods'  => ($products && isset($products->publish)) ? (int) $products->publish : 0,
            'search_visible'   => '1' === (string) get_option('blog_public'),
            'woocommerce'      => class_exists('WooCommerce'),
        ];
    }
}
