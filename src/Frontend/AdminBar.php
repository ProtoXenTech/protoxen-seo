<?php

namespace ProtoXen\SEO\Frontend;

use ProtoXen\SEO\Core\Meta;

defined('ABSPATH') || exit;

/**
 * Ultra-lightweight WP Admin Bar SEO overview for editors/admins.
 *
 * Uses only already-queried objects and primed meta caches (0 extra DB queries).
 */
final class AdminBar
{
    public function register(): void
    {
        add_action('admin_bar_menu', [$this, 'add_menu'], 95);
    }

    public function add_menu(\WP_Admin_Bar $wp_admin_bar): void
    {
        if (is_admin() || !is_admin_bar_showing() || !current_user_can('edit_posts')) {
            return;
        }

        $obj = get_queried_object();
        $title = '';
        $desc = '';
        $kw = '';
        $robots = [];
        $edit_url = '';

        if ($obj instanceof \WP_Post) {
            $title    = (string) Meta::get_post($obj->ID, 'title', '');
            $desc     = (string) Meta::get_post($obj->ID, 'description', '');
            $kw       = (string) Meta::get_post($obj->ID, 'focus_keyword', '');
            $robots   = (array) Meta::get_post($obj->ID, 'robots', []);
            $edit_url = (string) get_edit_post_link($obj->ID, 'raw');
        } elseif ($obj instanceof \WP_Term) {
            $title    = (string) Meta::get_term($obj->term_id, 'title', '');
            $desc     = (string) Meta::get_term($obj->term_id, 'description', '');
            $kw       = (string) Meta::get_term($obj->term_id, 'focus_keyword', '');
            $robots   = (array) Meta::get_term($obj->term_id, 'robots', []);
            $edit_url = (string) get_edit_term_link($obj->term_id, $obj->taxonomy);
        } else {
            return;
        }

        $is_noindex = in_array('noindex', $robots, true);
        $title_len  = function_exists('mb_strlen') ? mb_strlen($title) : strlen($title);
        $desc_len   = function_exists('mb_strlen') ? mb_strlen($desc) : strlen($desc);

        // Lightweight in-memory score (max 100): Title (35), Description (35), Focus KW (15), Indexable (15).
        $score = 0;
        if ($title_len >= 30 && $title_len <= 65) {
            $score += 35;
        } elseif ($title_len > 0) {
            $score += 20;
        }
        if ($desc_len >= 110 && $desc_len <= 165) {
            $score += 35;
        } elseif ($desc_len > 0) {
            $score += 20;
        }
        if ($kw !== '') {
            $score += 15;
        }
        if (!$is_noindex) {
            $score += 15;
        }

        if ($is_noindex) {
            $badge_label = 'noindex';
            $dot_color   = '#f87171';
        } elseif ($score >= 85) {
            $badge_label = $score . '/100';
            $dot_color   = '#4ade80';
        } elseif ($score >= 50) {
            $badge_label = $score . '/100';
            $dot_color   = '#fbbf24';
        } else {
            $badge_label = 'Auto';
            $dot_color   = '#a1a1aa';
        }

        $wp_admin_bar->add_node([
            'id'    => 'protoxen-seo-bar',
            'title' => sprintf(
                '<span style="display:inline-flex;align-items:center;gap:6px;"><span style="width:8px;height:8px;border-radius:999px;background:%s;display:inline-block;"></span><span>SEO: %s</span></span>',
                esc_attr($dot_color),
                esc_html($badge_label)
            ),
            'href'  => $edit_url !== '' ? esc_url($edit_url . '#protoxen-seo-metabox') : esc_url(admin_url('admin.php?page=protoxen-seo')),
        ]);

        $wp_admin_bar->add_node([
            'id'     => 'protoxen-seo-bar-title',
            'parent' => 'protoxen-seo-bar',
            'title'  => $title_len > 0
                ? sprintf(__('Title: %d chars', 'protoxen-seo'), $title_len)
                : __('Title: Auto template', 'protoxen-seo'),
        ]);

        $wp_admin_bar->add_node([
            'id'     => 'protoxen-seo-bar-desc',
            'parent' => 'protoxen-seo-bar',
            'title'  => $desc_len > 0
                ? sprintf(__('Description: %d chars', 'protoxen-seo'), $desc_len)
                : __('Description: Auto / Missing', 'protoxen-seo'),
        ]);

        $wp_admin_bar->add_node([
            'id'     => 'protoxen-seo-bar-robots',
            'parent' => 'protoxen-seo-bar',
            'title'  => sprintf(__('Robots: %s', 'protoxen-seo'), $is_noindex ? 'noindex' : 'index, follow'),
        ]);

        if ($kw !== '') {
            $wp_admin_bar->add_node([
                'id'     => 'protoxen-seo-bar-kw',
                'parent' => 'protoxen-seo-bar',
                'title'  => sprintf(__('Keyword: %s', 'protoxen-seo'), esc_html($kw)),
            ]);
        }

        if ($edit_url !== '') {
            $wp_admin_bar->add_node([
                'id'     => 'protoxen-seo-bar-edit',
                'parent' => 'protoxen-seo-bar',
                'title'  => __('Edit Page SEO →', 'protoxen-seo'),
                'href'   => esc_url($edit_url . '#protoxen-seo-metabox'),
            ]);
        }

        if (current_user_can('manage_options')) {
            $wp_admin_bar->add_node([
                'id'     => 'protoxen-seo-bar-settings',
                'parent' => 'protoxen-seo-bar',
                'title'  => __('ProtoXen SEO Settings', 'protoxen-seo'),
                'href'   => esc_url(admin_url('admin.php?page=protoxen-seo')),
            ]);
        }
    }
}
