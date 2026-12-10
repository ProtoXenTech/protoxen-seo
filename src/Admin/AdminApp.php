<?php

namespace ProtoXen\SEO\Admin;

use ProtoXen\SEO\Content\LinkAssistant;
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
        (new UserProfile())->register();

        // Add SEO status column to Posts, Pages, and Products.
        foreach (['post', 'page', 'product'] as $pt) {
            add_filter("manage_{$pt}_posts_columns", [$this, 'add_seo_column']);
            add_action("manage_{$pt}_posts_custom_column", [$this, 'render_seo_column'], 10, 2);
        }
    }

    public function register_menu(): void
    {
        $icon_path = PROTOXEN_SEO_PATH . 'assets/brand/wp-menu-icon.svg';
        $icon_svg  = is_readable($icon_path)
            ? 'data:image/svg+xml;base64,' . base64_encode((string) file_get_contents($icon_path))
            : 'dashicons-chart-line';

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
            'protoxen-seo-fonts',
            'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@500;600&display=swap',
            [],
            null
        );

        wp_enqueue_style(
            'protoxen-seo-admin',
            PROTOXEN_SEO_URL . 'assets/dist/admin.css',
            ['protoxen-seo-fonts'],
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
        $columns['protoxen_seo']       = __('SEO', 'protoxen-seo');
        $columns['protoxen_seo_links'] = __('Links', 'protoxen-seo');
        return $columns;
    }

    public function render_seo_column(string $column, int $post_id): void
    {
        if ($column === 'protoxen_seo_links') {
            $counts = get_post_meta($post_id, 'protoxen_seo_link_counts', true);
            $out    = is_array($counts) ? (int) ($counts['internal'] ?? 0) : 0;
            $in     = LinkAssistant::get_incoming_count($post_id);
            printf('<span style="font-variant-numeric:tabular-nums;font-size:12px;color:#52525b;" title="Incoming / Outbound Internal">%d in · %d out</span>', $in, $out);
            return;
        }

        if ($column !== 'protoxen_seo') {
            return;
        }

        if ((bool) Meta::get_post($post_id, 'cornerstone', false)) {
            echo '<span style="display:inline-block;margin-right:4px;padding:2px 6px;border-radius:999px;font-size:10px;font-weight:600;background:#eef2ff;color:#3730a3;border:1px solid #c7d2fe;">Pillar</span>';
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
