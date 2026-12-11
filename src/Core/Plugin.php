<?php

namespace ProtoXen\SEO\Core;

use ProtoXen\SEO\Admin\AdminApp;
use ProtoXen\SEO\Content\ImageSeo;
use ProtoXen\SEO\Content\LinkAssistant;
use ProtoXen\SEO\Frontend\AdminBar;
use ProtoXen\SEO\Frontend\Breadcrumbs;
use ProtoXen\SEO\Frontend\Head;
use ProtoXen\SEO\Frontend\OpenGraph;
use ProtoXen\SEO\IndexNow\Client as IndexNowClient;
use ProtoXen\SEO\Monitor404\Logger as Monitor404Logger;
use ProtoXen\SEO\Redirects\Manager as RedirectsManager;
use ProtoXen\SEO\REST\ApiController;
use ProtoXen\SEO\Schema\Graph;
use ProtoXen\SEO\Sitemap\Router as SitemapRouter;
use ProtoXen\SEO\Technical\RobotsAndLlms;
use ProtoXen\SEO\WooCommerce\ProductSchema;
use ProtoXen\SEO\WooCommerce\ShopSEO;

defined('ABSPATH') || exit;

/**
 * Main plugin orchestrator.
 */
final class Plugin
{
    private static ?self $instance = null;
    private bool $booted = false;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        $is_admin = is_admin();
        $is_ajax  = wp_doing_ajax();
        $is_cron  = wp_doing_cron();
        $is_rest  = defined('REST_REQUEST') && REST_REQUEST;
        $is_cli   = defined('WP_CLI') && WP_CLI;

        if ($is_admin && !$is_ajax) {
            Installer::maybe_upgrade();
        }

        if ($is_cli) {
            Migrator::register_cli();
        }

        // Write/background hooks (needed in admin, REST, cron, or CLI — skipped on public frontend views).
        if ($is_admin || $is_rest || $is_cron || $is_cli) {
            if (Options::is_module_active('indexnow')) {
                add_action('transition_post_status', [new IndexNowClient(), 'on_status_transition'], 10, 3);
            }

            if (Options::is_module_active('link_assistant')) {
                (new LinkAssistant())->register();
            }

            if (Options::is_module_active('redirects')) {
                add_action('post_updated', [new RedirectsManager(), 'watch_slug_change'], 10, 3);
            }

            if (Options::is_module_active('sitemap')) {
                add_action('save_post', [\ProtoXen\SEO\Sitemap\Generator::class, 'invalidate_cache']);
                add_action('delete_post', [\ProtoXen\SEO\Sitemap\Generator::class, 'invalidate_cache']);
                add_action('edited_term', [\ProtoXen\SEO\Sitemap\Generator::class, 'invalidate_cache']);
                add_action('delete_term', [\ProtoXen\SEO\Sitemap\Generator::class, 'invalidate_cache']);
            }
        }

        // Rewrite rules must register in all contexts (including admin & WP-CLI) so flush_rewrite_rules() preserves them.
        if (Options::is_module_active('sitemap')) {
            (new SitemapRouter())->register();
        }
        (new RobotsAndLlms())->register();

        // Frontend-only rendering, redirects, and 404 capture.
        if (!$is_admin && !$is_cron && !$is_cli) {
            if (Options::is_module_active('redirects')) {
                add_action('template_redirect', [new RedirectsManager(), 'maybe_redirect'], 0);
            }

            if (Options::is_module_active('monitor_404')) {
                (new Monitor404Logger())->register();
            }

            if (Options::is_module_active('indexnow')) {
                add_action('template_redirect', [new IndexNowClient(), 'serve_key_file'], 0);
            }

            if (Options::is_module_active('image_seo')) {
                (new ImageSeo())->register();
            }

            if (Options::is_module_active('breadcrumbs')) {
                (new Breadcrumbs())->register();
            }

            // Core Frontend Head (titles, descriptions, robots, canonical)
            (new Head())->register();
            (new AdminBar())->register();

            if (Options::is_module_active('opengraph')) {
                (new OpenGraph())->register();
            }

            if (Options::is_module_active('schema')) {
                (new Graph())->register();
            }

            if (Options::is_module_active('woocommerce') && class_exists('WooCommerce')) {
                add_filter('protoxen_seo/frontend/robots', [new ShopSEO(), 'filter_shop_robots'], 15);
                if (Options::is_module_active('schema')) {
                    (new ProductSchema())->register();
                }
            }
        }

        // REST API routes (lightweight single hook; callbacks resolve on REST requests only).
        (new ApiController())->register();

        if ($is_admin) {
            if (Options::is_module_active('woocommerce') && class_exists('WooCommerce')) {
                $shop_seo = new ShopSEO();
                add_filter('woocommerce_product_data_tabs', [$shop_seo, 'add_product_data_tab']);
                add_action('woocommerce_product_data_panels', [$shop_seo, 'render_product_data_panel']);
                add_action('woocommerce_process_product_meta', [$shop_seo, 'save_product_data']);
            }
            (new AdminApp())->register();
        }
    }
}
