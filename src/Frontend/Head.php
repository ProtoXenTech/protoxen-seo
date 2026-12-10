<?php

namespace ProtoXen\SEO\Frontend;

use ProtoXen\SEO\Core\Meta;
use ProtoXen\SEO\Core\Options;
use ProtoXen\SEO\Core\Variables;

defined('ABSPATH') || exit;

/**
 * Renders document title, meta description, robots, canonical, and pagination tags.
 */
final class Head
{
    public function register(): void
    {
        add_filter('pre_get_document_title', [$this, 'filter_title'], 20);
        // Disable WordPress core's default wp_robots so we emit a single unified robots meta tag.
        remove_action('wp_head', 'wp_robots', 1);
        remove_action('wp_head', 'rel_canonical');
        add_action('wp_head', [$this, 'render_head'], 1);
    }

    public function filter_title(string $title): string
    {
        $resolved = $this->resolve_title();
        $resolved = (string) apply_filters('protoxen_seo/frontend/title', $resolved);
        return $resolved !== '' ? $resolved : $title;
    }

    public function render_head(): void
    {
        $robots = $this->resolve_robots();
        $robots = (array) apply_filters('protoxen_seo/frontend/robots', $robots);
        if (!empty($robots)) {
            $content = implode(', ', array_unique(array_filter(array_map('trim', $robots))));
            if ($content !== '') {
                printf('<meta name="robots" content="%s" />' . "\n", esc_attr($content));
            }
        }

        $description = $this->resolve_description();
        $description = (string) apply_filters('protoxen_seo/frontend/description', $description);
        if ($description !== '') {
            printf('<meta name="description" content="%s" />' . "\n", esc_attr($description));
        }

        $canonical = $this->resolve_canonical();
        $canonical = (string) apply_filters('protoxen_seo/frontend/canonical', $canonical);
        if ($canonical !== '' && (!isset($robots['index']) || $robots['index'] !== 'noindex')) {
            printf('<link rel="canonical" href="%s" />' . "\n", esc_url($canonical));
        }

        $this->render_pagination_links();
    }

    public function resolve_title(): string
    {
        if (is_front_page() || is_home()) {
            if (is_front_page()) {
                $page_id = (int) get_option('page_on_front');
                if ($page_id > 0) {
                    $custom = (string) Meta::get_post($page_id, 'title', '');
                    if ($custom !== '') {
                        return Variables::replace($custom, ['post' => get_post($page_id)]);
                    }
                }
            }
            return Variables::replace((string) Options::get('titles', 'home_title', '%sitename% %sep% %sitedesc%'));
        }

        if (is_singular()) {
            $post = get_queried_object();
            if ($post instanceof \WP_Post) {
                $custom = (string) Meta::get_post($post->ID, 'title', '');
                if ($custom !== '') {
                    return Variables::replace($custom, ['post' => $post]);
                }
                $key = $post->post_type . '_title';
                $tpl = (string) Options::get('titles', $key, '%title% %sep% %sitename%');
                return Variables::replace($tpl, ['post' => $post]);
            }
        }

        if (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $custom = (string) Meta::get_term($term->term_id, 'title', '');
                if ($custom !== '') {
                    return Variables::replace($custom, ['term' => $term]);
                }
                $key = $term->taxonomy . '_title';
                $tpl = (string) Options::get('titles', $key, '%term% %sep% %sitename%');
                return Variables::replace($tpl, ['term' => $term]);
            }
        }

        if (function_exists('is_shop') && is_shop()) {
            $shop_id = (int) wc_get_page_id('shop');
            if ($shop_id > 0) {
                $custom = (string) Meta::get_post($shop_id, 'title', '');
                if ($custom !== '') {
                    return Variables::replace($custom, ['post' => get_post($shop_id)]);
                }
                return Variables::replace((string) Options::get('titles', 'page_title', '%title% %sep% %sitename%'), ['post' => get_post($shop_id)]);
            }
        }

        return '';
    }

    public function resolve_description(): string
    {
        if (is_front_page() || is_home()) {
            if (is_front_page()) {
                $page_id = (int) get_option('page_on_front');
                if ($page_id > 0) {
                    $custom = (string) Meta::get_post($page_id, 'description', '');
                    if ($custom !== '') {
                        return Variables::replace($custom, ['post' => get_post($page_id)]);
                    }
                }
            }
            return Variables::replace((string) Options::get('titles', 'home_description', '%sitedesc%'));
        }

        if (is_singular()) {
            $post = get_queried_object();
            if ($post instanceof \WP_Post) {
                $custom = (string) Meta::get_post($post->ID, 'description', '');
                if ($custom !== '') {
                    return Variables::replace($custom, ['post' => $post]);
                }
                $key = $post->post_type . '_description';
                $tpl = (string) Options::get('titles', $key, '%excerpt%');
                return Variables::replace($tpl, ['post' => $post]);
            }
        }

        if (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $custom = (string) Meta::get_term($term->term_id, 'description', '');
                if ($custom !== '') {
                    return Variables::replace($custom, ['term' => $term]);
                }
                $key = $term->taxonomy . '_description';
                $tpl = (string) Options::get('titles', $key, '%term_description%');
                return Variables::replace($tpl, ['term' => $term]);
            }
        }

        if (function_exists('is_shop') && is_shop()) {
            $shop_id = (int) wc_get_page_id('shop');
            if ($shop_id > 0) {
                $custom = (string) Meta::get_post($shop_id, 'description', '');
                if ($custom !== '') {
                    return Variables::replace($custom, ['post' => get_post($shop_id)]);
                }
            }
        }

        return '';
    }

    /**
     * @return array<string, string>
     */
    public function resolve_robots(): array
    {
        if ('0' === (string) get_option('blog_public')) {
            return ['index' => 'noindex', 'follow' => 'nofollow'];
        }

        $robots = [
            'index'             => 'index',
            'follow'            => 'follow',
            'max-snippet'       => 'max-snippet:-1',
            'max-video-preview' => 'max-video-preview:-1',
            'max-image-preview' => 'max-image-preview:large',
        ];

        if (is_search() && Options::get('titles', 'noindex_search', true)) {
            $robots['index'] = 'noindex';
        } elseif (is_author() && Options::get('titles', 'noindex_author', false)) {
            $robots['index'] = 'noindex';
        } elseif (is_date() && Options::get('titles', 'noindex_date', true)) {
            $robots['index'] = 'noindex';
        } elseif (is_paged() && Options::get('titles', 'noindex_paginated', false)) {
            $robots['index'] = 'noindex';
        } elseif (is_404()) {
            $robots['index'] = 'noindex';
        }

        if (is_singular()) {
            $post_id = get_queried_object_id();
            $post_robots = Meta::get_post($post_id, 'robots', []);
            $robots = $this->apply_custom_robots($robots, $post_robots);
        } elseif (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $term_robots = Meta::get_term($term->term_id, 'robots', []);
                $robots = $this->apply_custom_robots($robots, $term_robots);
                if (Options::get('titles', 'noindex_empty_archives', true) && (int) $term->count === 0) {
                    $robots['index'] = 'noindex';
                }
            }
        }

        return $robots;
    }

    /**
     * @param array<string, string> $robots
     * @param mixed                 $custom
     * @return array<string, string>
     */
    private function apply_custom_robots(array $robots, mixed $custom): array
    {
        if (!is_array($custom) || empty($custom)) {
            return $robots;
        }
        if (in_array('noindex', $custom, true)) {
            $robots['index'] = 'noindex';
        }
        if (in_array('nofollow', $custom, true)) {
            $robots['follow'] = 'nofollow';
        }
        foreach (['noarchive', 'nosnippet', 'noimageindex'] as $directive) {
            if (in_array($directive, $custom, true)) {
                $robots[$directive] = $directive;
            }
        }
        return $robots;
    }

    public function resolve_canonical(): string
    {
        if (is_singular()) {
            $post_id = get_queried_object_id();
            $custom  = (string) Meta::get_post($post_id, 'canonical', '');
            if ($custom !== '') {
                return $custom;
            }
            return (string) wp_get_canonical_url($post_id);
        }

        if (is_front_page()) {
            return home_url('/');
        }

        if (is_home()) {
            $blog_id = (int) get_option('page_for_posts');
            return $blog_id > 0 ? (string) get_permalink($blog_id) : home_url('/');
        }

        if (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $custom = (string) Meta::get_term($term->term_id, 'canonical', '');
                if ($custom !== '') {
                    return $custom;
                }
                $link = get_term_link($term);
                if (!is_wp_error($link)) {
                    $paged = max(1, (int) get_query_var('paged', 1));
                    return $paged > 1 ? get_pagenum_link($paged) : $link;
                }
            }
        }

        if (function_exists('is_shop') && is_shop()) {
            $shop_id = (int) wc_get_page_id('shop');
            return $shop_id > 0 ? (string) get_permalink($shop_id) : home_url('/shop/');
        }

        return '';
    }

    private function render_pagination_links(): void
    {
        if (is_singular() || !is_paged() && !is_archive() && !is_home()) {
            return;
        }

        global $wp_query;
        $max_pages = isset($wp_query->max_num_pages) ? (int) $wp_query->max_num_pages : 1;
        if ($max_pages <= 1) {
            return;
        }

        $paged = max(1, (int) get_query_var('paged', 1));
        if ($paged > 1) {
            printf('<link rel="prev" href="%s" />' . "\n", esc_url(get_pagenum_link($paged - 1)));
        }
        if ($paged < $max_pages) {
            printf('<link rel="next" href="%s" />' . "\n", esc_url(get_pagenum_link($paged + 1)));
        }
    }
}
