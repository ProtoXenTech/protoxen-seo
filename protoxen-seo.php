<?php
/**
 * Plugin Name: ProtoXen SEO
 * Plugin URI:  https://protoxen.com
 * Description: Lightweight, modern, and modular WordPress & WooCommerce SEO plugin with clean JSON-LD schema, XML sitemaps, OpenGraph, and live SERP previews.
 * Version:     1.2.0
 * Author:      ProtoXen
 * Author URI:  https://protoxen.com
 * License:     GPL-2.0-or-later
 * Text Domain: protoxen-seo
 * Requires PHP: 8.0
 * Requires at least: 6.2
 */

defined('ABSPATH') || exit;

define('PROTOXEN_SEO_VERSION', '1.2.0');
define('PROTOXEN_SEO_FILE', __FILE__);
define('PROTOXEN_SEO_PATH', plugin_dir_path(__FILE__));
define('PROTOXEN_SEO_URL', plugin_dir_url(__FILE__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'ProtoXen\\SEO\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = PROTOXEN_SEO_PATH . 'src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_readable($file)) {
        require_once $file;
    }
});

register_activation_hook(__FILE__, static function (): void {
    \ProtoXen\SEO\Core\Installer::install_tables();
    \ProtoXen\SEO\Core\Options::ensure_defaults();
    update_option('protoxen_seo_db_version', \ProtoXen\SEO\Core\Installer::DB_VERSION, true);
    (new \ProtoXen\SEO\Sitemap\Router())->register_rules();
    (new \ProtoXen\SEO\Technical\RobotsAndLlms())->register_rules();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, static function (): void {
    flush_rewrite_rules();
});

add_action('plugins_loaded', static function (): void {
    \ProtoXen\SEO\Core\Plugin::instance()->boot();
}, 15);
