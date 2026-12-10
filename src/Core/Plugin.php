<?php

namespace ProtoXen\SEO\Core;

use ProtoXen\SEO\Admin\AdminApp;
use ProtoXen\SEO\Content\ImageSeo;
use ProtoXen\SEO\Content\LinkAssistant;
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

        Installer::maybe_upgrade();
        Migrator::register_cli();

        if (Options::is_module_active('redirects')) {
            (new RedirectsManager())->register();
        }

        if (Options::is_module_active('monitor_404')) {
            (new Monitor404Logger())->register();
        }

        if (Options::is_module_active('indexnow')) {
            (new IndexNowClient())->register();
        }

        if (Options::is_module_active('link_assistant')) {
            (new LinkAssistant())->register();
        }

        if (Options::is_module_active('image_seo')) {
            (new ImageSeo())->register();
        }

        if (Options::is_module_active('breadcrumbs')) {
            (new Breadcrumbs())->register();
        }

        // Core Frontend Head (titles, descriptions, robots, canonical)
        (new Head())->register();

        if (Options::is_module_active('opengraph')) {
            (new OpenGraph())->register();
        }

        if (Options::is_module_active('schema')) {
            (new Graph())->register();
        }

        if (Options::is_module_active('woocommerce') && class_exists('WooCommerce')) {
            (new ShopSEO())->register();
            if (Options::is_module_active('schema')) {
                (new ProductSchema())->register();
            }
        }

        if (Options::is_module_active('sitemap')) {
            (new SitemapRouter())->register();
        }

        (new RobotsAndLlms())->register();
        (new ApiController())->register();

        if (is_admin()) {
            (new AdminApp())->register();
        }
    }
}
