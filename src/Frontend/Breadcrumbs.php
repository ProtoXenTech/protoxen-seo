<?php

namespace ProtoXen\SEO\Frontend;

use ProtoXen\SEO\Core\Options;

defined('ABSPATH') || exit;

/**
 * Frontend Breadcrumbs generator ([protoxen_seo_breadcrumbs] shortcode & helper).
 */
final class Breadcrumbs
{
    public function register(): void
    {
        add_shortcode('protoxen_seo_breadcrumbs', [$this, 'shortcode']);
    }

    /**
     * @param array<string, mixed>|string $atts
     */
    public function shortcode(array|string $atts = []): string
    {
        return self::render(false);
    }

    /**
     * Build the breadcrumb trail items.
     *
     * @return array<int, array{label:string, url:string}>
     */
    public static function trail(): array
    {
        $home_label = (string) Options::get('general', 'breadcrumb_home', 'Home');
        $items      = [
            ['label' => $home_label ?: 'Home', 'url' => home_url('/')],
        ];

        if (is_front_page()) {
            return $items;
        }

        if (function_exists('is_shop') && is_shop()) {
            $shop_id = (int) wc_get_page_id('shop');
            $items[] = [
                'label' => $shop_id > 0 ? get_the_title($shop_id) : __('Shop', 'protoxen-seo'),
                'url'   => '',
            ];
            return (array) apply_filters('protoxen_seo/breadcrumbs/trail', $items);
        }

        if (function_exists('is_product') && is_product()) {
            $shop_id = (int) wc_get_page_id('shop');
            if ($shop_id > 0) {
                $items[] = ['label' => get_the_title($shop_id), 'url' => (string) get_permalink($shop_id)];
            }
            $terms = get_the_terms(get_queried_object_id(), 'product_cat');
            if (is_array($terms) && !empty($terms)) {
                self::append_term_hierarchy($items, $terms[0], 'product_cat');
            }
            $items[] = ['label' => get_the_title(), 'url' => ''];
        } elseif (is_singular('post')) {
            $terms = get_the_terms(get_queried_object_id(), 'category');
            if (is_array($terms) && !empty($terms) && $terms[0]->slug !== 'uncategorized') {
                self::append_term_hierarchy($items, $terms[0], 'category');
            }
            $items[] = ['label' => get_the_title(), 'url' => ''];
        } elseif (is_singular()) {
            $items[] = ['label' => get_the_title(), 'url' => ''];
        } elseif (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                if ($term->parent > 0) {
                    $parent = get_term($term->parent, $term->taxonomy);
                    if ($parent instanceof \WP_Term) {
                        self::append_term_hierarchy($items, $parent, $term->taxonomy);
                    }
                }
                $items[] = ['label' => $term->name, 'url' => ''];
            }
        } elseif (is_search()) {
            $items[] = ['label' => sprintf(__('Search: %s', 'protoxen-seo'), get_search_query()), 'url' => ''];
        } elseif (is_404()) {
            $items[] = ['label' => __('Page Not Found', 'protoxen-seo'), 'url' => ''];
        }

        return (array) apply_filters('protoxen_seo/breadcrumbs/trail', $items);
    }

    public static function render(bool $echo = true): string
    {
        $trail = self::trail();
        if (count($trail) <= 1) {
            return '';
        }

        $sep   = esc_html((string) Options::get('general', 'breadcrumb_sep', '/'));
        $parts = [];
        $last  = count($trail) - 1;

        foreach ($trail as $idx => $item) {
            if ($idx < $last && $item['url'] !== '') {
                $parts[] = sprintf('<a href="%s">%s</a>', esc_url($item['url']), esc_html($item['label']));
            } else {
                $parts[] = sprintf('<span aria-current="page">%s</span>', esc_html($item['label']));
            }
        }

        $html = '<nav class="protoxen-seo-breadcrumbs" aria-label="Breadcrumb">' . implode(' <span class="px-bc-sep" aria-hidden="true">' . $sep . '</span> ', $parts) . '</nav>';
        if ($echo) {
            echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        return $html;
    }

    /**
     * @param array<int, array{label:string, url:string}> $items
     */
    private static function append_term_hierarchy(array &$items, \WP_Term $term, string $taxonomy): void
    {
        $ancestors = array_reverse(get_ancestors($term->term_id, $taxonomy, 'taxonomy'));
        foreach ($ancestors as $anc_id) {
            $anc = get_term((int) $anc_id, $taxonomy);
            if ($anc instanceof \WP_Term) {
                $link = get_term_link($anc);
                if (!is_wp_error($link)) {
                    $items[] = ['label' => $anc->name, 'url' => $link];
                }
            }
        }
        $link = get_term_link($term);
        if (!is_wp_error($link)) {
            $items[] = ['label' => $term->name, 'url' => $link];
        }
    }
}
