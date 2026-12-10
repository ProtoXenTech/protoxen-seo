<?php

namespace ProtoXen\SEO\Core;

defined('ABSPATH') || exit;

/**
 * Template variable parser for SEO titles and meta descriptions.
 */
final class Variables
{
    /**
     * Replace template variables in a string for the current or given context.
     *
     * @param string               $template Template containing %var% placeholders.
     * @param array<string, mixed> $context  Optional overrides ('post', 'term', 'title').
     */
    public static function replace(string $template, array $context = []): string
    {
        if ($template === '' || !str_contains($template, '%')) {
            return trim($template);
        }

        $post = $context['post'] ?? (is_singular() ? get_queried_object() : null);
        $term = $context['term'] ?? ((is_category() || is_tag() || is_tax()) ? get_queried_object() : null);

        $sep      = (string) Options::get('general', 'separator', '|');
        $sitename = (string) get_bloginfo('name');
        $sitedesc = (string) get_bloginfo('description');

        $title = '';
        $excerpt = '';
        $category = '';
        $wc_price = '';
        $wc_sku = '';
        $wc_brand = '';

        if ($post instanceof \WP_Post) {
            $title = get_the_title($post);
            $raw_excerpt = $post->post_excerpt !== '' ? $post->post_excerpt : wp_strip_all_tags($post->post_content);
            $excerpt = wp_trim_words(preg_replace('/\s+/', ' ', trim($raw_excerpt)) ?? '', 26, '...');

            $cats = get_the_terms($post->ID, $post->post_type === 'product' ? 'product_cat' : 'category');
            if (is_array($cats) && !empty($cats)) {
                $category = $cats[0]->name;
            }

            if ($post->post_type === 'product' && function_exists('wc_get_product')) {
                $product = wc_get_product($post->ID);
                if ($product instanceof \WC_Product) {
                    $wc_sku   = (string) $product->get_sku();
                    $wc_price = $product->get_price() !== '' ? wp_strip_all_tags(wc_price((float) $product->get_price())) : '';
                    $wc_brand = (string) Meta::get_post($post->ID, 'wc_brand', '');
                    if ($wc_brand === '') {
                        $wc_brand = (string) Options::get('woocommerce', 'default_brand', '');
                    }
                }
            }
        }

        $term_name = '';
        $term_desc = '';
        if ($term instanceof \WP_Term) {
            $term_name = $term->name;
            $term_desc = wp_trim_words(wp_strip_all_tags((string) $term->description), 26, '...');
            if ($title === '') {
                $title = $term_name;
            }
        }

        if (!empty($context['title'])) {
            $title = (string) $context['title'];
        }

        $paged = max(1, (int) get_query_var('paged', 1));
        $page_str = $paged > 1 ? sprintf('Page %d', $paged) : '';

        $replacements = [
            '%title%'            => $title,
            '%sitename%'         => $sitename,
            '%sitedesc%'         => $sitedesc,
            '%sep%'              => $sep,
            '%page%'             => $page_str,
            '%category%'         => $category,
            '%term%'             => $term_name,
            '%term_description%' => $term_desc,
            '%excerpt%'          => $excerpt,
            '%wc_price%'         => $wc_price,
            '%wc_sku%'           => $wc_sku,
            '%wc_brand%'         => $wc_brand,
            '%currentyear%'      => gmdate('Y'),
            '%currentmonth%'     => gmdate('F'),
        ];

        $result = strtr($template, $replacements);
        // Clean up duplicate separators or leading/trailing separators left by empty tokens.
        $quoted_sep = preg_quote($sep, '/');
        $result = preg_replace('/\s+/', ' ', trim($result)) ?? $result;
        if ($sep !== '') {
            $result = preg_replace('/(?:' . $quoted_sep . '\s*){2,}/', $sep . ' ', $result) ?? $result;
            $result = trim($result, " \t\n\r\0\x0B" . $sep);
        }

        return trim($result);
    }
}
