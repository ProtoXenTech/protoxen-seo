<?php

namespace ProtoXen\SEO\REST;

use ProtoXen\SEO\Core\Migrator;
use ProtoXen\SEO\Core\Options;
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
