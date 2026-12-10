<?php

namespace ProtoXen\SEO\Admin;

use ProtoXen\SEO\Core\Meta;

defined('ABSPATH') || exit;

/**
 * Admin menu, SPA settings shell, post columns, and asset enqueuing.
 */
final class AdminApp
{
    public function register(): void
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);

        (new Metabox())->register();
        (new TermMetabox())->register();

        // Add SEO status column to Posts, Pages, and Products.
        foreach (['post', 'page', 'product'] as $pt) {
            add_filter("manage_{$pt}_posts_columns", [$this, 'add_seo_column']);
            add_action("manage_{$pt}_posts_custom_column", [$this, 'render_seo_column'], 10, 2);
        }
    }

    public function register_menu(): void
    {
        $icon_svg = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>'
        );

        add_menu_page(
            __('ProtoXen SEO', 'protoxen-seo'),
            __('ProtoXen SEO', 'protoxen-seo'),
            'manage_options',
            'protoxen-seo',
            [$this, 'render_app'],
            $icon_svg,
            58
        );
    }

    public function enqueue_assets(string $hook): void
    {
        $is_settings = ($hook === 'toplevel_page_protoxen-seo');
        $is_editor   = in_array($hook, ['post.php', 'post-new.php'], true);

        if (!$is_settings && !$is_editor) {
            return;
        }

        wp_enqueue_style(
            'protoxen-seo-admin',
            PROTOXEN_SEO_URL . 'assets/dist/admin.css',
            [],
            PROTOXEN_SEO_VERSION
        );

        // Load Alpine.js locally (no CDN dependency).
        wp_enqueue_script(
            'protoxen-seo-alpine',
            PROTOXEN_SEO_URL . 'assets/vendor/alpine.min.js',
            ['protoxen-seo-admin'],
            '3.14.8',
            true
        );

        wp_enqueue_script(
            'protoxen-seo-admin',
            PROTOXEN_SEO_URL . 'assets/dist/admin.js',
            [],
            PROTOXEN_SEO_VERSION,
            false
        );

        wp_localize_script('protoxen-seo-admin', 'ProtoXenSeoConfig', [
            'restUrl' => esc_url_raw(rest_url('protoxen-seo/v1')),
            'nonce'   => wp_create_nonce('wp_rest'),
            'version' => PROTOXEN_SEO_VERSION,
        ]);
    }

    /**
     * @param array<string, string> $columns
     * @return array<string, string>
     */
    public function add_seo_column(array $columns): array
    {
        $columns['protoxen_seo'] = __('SEO', 'protoxen-seo');
        return $columns;
    }

    public function render_seo_column(string $column, int $post_id): void
    {
        if ($column !== 'protoxen_seo') {
            return;
        }

        $robots = (array) Meta::get_post($post_id, 'robots', []);
        if (in_array('noindex', $robots, true)) {
            echo '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;">noindex</span>';
            return;
        }

        $title = (string) Meta::get_post($post_id, 'title', '');
        $desc  = (string) Meta::get_post($post_id, 'description', '');
        if ($title !== '' && $desc !== '') {
            echo '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;">Ready</span>';
        } elseif ($title !== '' || $desc !== '') {
            echo '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#fffbeb;color:#b45309;border:1px solid #fde68a;">Partial</span>';
        } else {
            echo '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#f4f4f5;color:#52525b;border:1px solid #e4e4e7;">Auto</span>';
        }
    }

    public function render_app(): void
    {
        require PROTOXEN_SEO_PATH . 'src/Admin/views/app.php';
    }
}
