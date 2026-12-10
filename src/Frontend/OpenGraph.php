<?php

namespace ProtoXen\SEO\Frontend;

use ProtoXen\SEO\Core\Meta;
use ProtoXen\SEO\Core\Options;
use ProtoXen\SEO\Core\Variables;

defined('ABSPATH') || exit;

/**
 * OpenGraph, Twitter Card, and Slack enhanced meta tags.
 */
final class OpenGraph
{
    public function register(): void
    {
        add_action('wp_head', [$this, 'render'], 5);
    }

    public function render(): void
    {
        $head = new Head();

        $title       = (string) apply_filters('protoxen_seo/frontend/title', $head->resolve_title());
        $description = (string) apply_filters('protoxen_seo/frontend/description', $head->resolve_description());
        $url         = (string) apply_filters('protoxen_seo/frontend/canonical', $head->resolve_canonical());
        $site_name   = (string) get_bloginfo('name');
        $locale      = str_replace('-', '_', get_locale());
        $type        = $this->resolve_og_type();
        $image       = $this->resolve_image();

        $og_title = $title;
        $og_desc  = $description;

        if (is_singular()) {
            $post = get_queried_object();
            if ($post instanceof \WP_Post) {
                $custom_og_title = (string) Meta::get_post($post->ID, 'og_title', '');
                $custom_og_desc  = (string) Meta::get_post($post->ID, 'og_description', '');
                if ($custom_og_title !== '') {
                    $og_title = Variables::replace($custom_og_title, ['post' => $post]);
                }
                if ($custom_og_desc !== '') {
                    $og_desc = Variables::replace($custom_og_desc, ['post' => $post]);
                }
            }
        }

        $tags = [
            'og:locale'      => $locale,
            'og:type'        => $type,
            'og:title'       => $og_title ?: $site_name,
            'og:description' => $og_desc,
            'og:url'         => $url ?: home_url('/'),
            'og:site_name'   => $site_name,
        ];

        if ($image !== '') {
            $tags['og:image']            = $image;
            $tags['og:image:secure_url'] = set_url_scheme($image, 'https');
        }

        $fb_app_id = (string) Options::get('social', 'fb_app_id', '');
        if ($fb_app_id !== '') {
            $tags['fb:app_id'] = $fb_app_id;
        }

        if ($type === 'product' && function_exists('wc_get_product')) {
            $product = wc_get_product(get_queried_object_id());
            if ($product instanceof \WC_Product) {
                if ($product->get_price() !== '') {
                    $tags['product:price:amount']   = (string) $product->get_price();
                    $tags['product:price:currency'] = get_woocommerce_currency();
                }
                $tags['product:availability'] = $product->is_in_stock() ? 'instock' : 'oos';
            }
        }

        foreach ($tags as $property => $content) {
            if ($content !== '') {
                printf('<meta property="%s" content="%s" />' . "\n", esc_attr($property), esc_attr($content));
            }
        }

        $twitter = [
            'twitter:card'        => (string) Options::get('social', 'twitter_card_type', 'summary_large_image'),
            'twitter:title'       => $og_title ?: $site_name,
            'twitter:description' => $og_desc,
            'twitter:image'       => $image,
        ];

        $twitter_site = (string) Options::get('social', 'twitter_site', '');
        if ($twitter_site !== '') {
            $twitter['twitter:site'] = '@' . ltrim($twitter_site, '@');
        }

        foreach ($twitter as $name => $content) {
            if ($content !== '') {
                printf('<meta name="%s" content="%s" />' . "\n", esc_attr($name), esc_attr($content));
            }
        }
    }

    private function resolve_og_type(): string
    {
        if (function_exists('is_product') && is_product()) {
            return 'product';
        }
        if (is_singular('post')) {
            return 'article';
        }
        return 'website';
    }

    private function resolve_image(): string
    {
        $image = '';

        if (is_singular()) {
            $post_id = get_queried_object_id();
            $custom  = (string) Meta::get_post($post_id, 'og_image', '');
            if ($custom !== '') {
                $image = $custom;
            } elseif (has_post_thumbnail($post_id)) {
                $thumb = wp_get_attachment_image_url((int) get_post_thumbnail_id($post_id), 'full');
                if ($thumb) {
                    $image = $thumb;
                }
            }
        } elseif (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            if ($term instanceof \WP_Term) {
                $custom = (string) Meta::get_term($term->term_id, 'og_image', '');
                if ($custom !== '') {
                    $image = $custom;
                } else {
                    $thumb_id = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
                    if ($thumb_id > 0) {
                        $thumb = wp_get_attachment_image_url($thumb_id, 'full');
                        if ($thumb) {
                            $image = $thumb;
                        }
                    }
                }
            }
        }

        if ($image === '') {
            $image = (string) Options::get('social', 'default_og_image', '');
        }

        return (string) apply_filters('protoxen_seo/opengraph/image', $image);
    }
}
