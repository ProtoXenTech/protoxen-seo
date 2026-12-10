<?php

namespace ProtoXen\SEO\WooCommerce;

use ProtoXen\SEO\Core\Meta;
use ProtoXen\SEO\Core\Options;

defined('ABSPATH') || exit;

/**
 * WooCommerce shop archive robots handling and Product Data SEO fields.
 */
final class ShopSEO
{
    public function register(): void
    {
        add_filter('protoxen_seo/frontend/robots', [$this, 'filter_shop_robots'], 15);
        add_filter('woocommerce_product_data_tabs', [$this, 'add_product_data_tab']);
        add_action('woocommerce_product_data_panels', [$this, 'render_product_data_panel']);
        add_action('woocommerce_process_product_meta', [$this, 'save_product_data']);
    }

    /**
     * Mark filtered / sorted shop & product taxonomy URLs as noindex,follow.
     *
     * @param array<string, string> $robots
     * @return array<string, string>
     */
    public function filter_shop_robots(array $robots): array
    {
        if (is_admin() || !function_exists('is_shop')) {
            return $robots;
        }

        if (!is_shop() && !is_product_taxonomy()) {
            return $robots;
        }

        $params = Options::get('woocommerce', 'noindex_filter_params', []);
        if (!is_array($params) || empty($params)) {
            return $robots;
        }

        foreach ($_GET as $key => $val) {
            if ($val === '' || $val === null) {
                continue;
            }
            $key_str = (string) $key;
            foreach ($params as $param) {
                if ($key_str === $param || (str_ends_with($param, '_') && str_starts_with($key_str, $param))) {
                    $robots['index']  = 'noindex';
                    $robots['follow'] = 'follow';
                    return $robots;
                }
            }
        }

        return $robots;
    }

    /**
     * @param array<string, array<string, mixed>> $tabs
     * @return array<string, array<string, mixed>>
     */
    public function add_product_data_tab(array $tabs): array
    {
        $tabs['protoxen_seo'] = [
            'label'    => __('SEO & Schema', 'protoxen-seo'),
            'target'   => 'protoxen_seo_product_data',
            'priority' => 75,
        ];
        return $tabs;
    }

    public function render_product_data_panel(): void
    {
        global $post;
        if (!$post instanceof \WP_Post) {
            return;
        }
        $brand = (string) Meta::get_post($post->ID, 'wc_brand', '');
        $gtin  = (string) Meta::get_post($post->ID, 'wc_gtin', '');
        ?>
        <div id="protoxen_seo_product_data" class="panel woocommerce_options_panel hidden">
            <div class="options_group">
                <?php
                woocommerce_wp_text_input([
                    'id'          => '_protoxen_seo_wc_brand',
                    'label'       => __('Product Brand', 'protoxen-seo'),
                    'placeholder' => (string) Options::get('woocommerce', 'default_brand', ''),
                    'desc_tip'    => true,
                    'description' => __('Brand name used in Product JSON-LD and %wc_brand% variable.', 'protoxen-seo'),
                    'value'       => $brand,
                ]);
                woocommerce_wp_text_input([
                    'id'          => '_protoxen_seo_wc_gtin',
                    'label'       => __('GTIN / EAN / ISBN', 'protoxen-seo'),
                    'placeholder' => 'e.g. 0123456789012',
                    'desc_tip'    => true,
                    'description' => __('Global Trade Item Number for Google Merchant & Product rich results.', 'protoxen-seo'),
                    'value'       => $gtin,
                ]);
                ?>
            </div>
        </div>
        <?php
    }

    public function save_product_data(int $post_id): void
    {
        if (isset($_POST['_protoxen_seo_wc_brand'])) {
            Meta::set_post($post_id, 'wc_brand', sanitize_text_field(wp_unslash($_POST['_protoxen_seo_wc_brand'])));
        }
        if (isset($_POST['_protoxen_seo_wc_gtin'])) {
            Meta::set_post($post_id, 'wc_gtin', sanitize_text_field(wp_unslash($_POST['_protoxen_seo_wc_gtin'])));
        }
    }
}
