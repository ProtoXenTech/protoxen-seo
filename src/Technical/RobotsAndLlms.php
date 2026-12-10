<?php

namespace ProtoXen\SEO\Technical;

use ProtoXen\SEO\Core\Options;

defined('ABSPATH') || exit;

/**
 * Manages virtual robots.txt rules and /llms.txt for AI crawlers.
 */
final class RobotsAndLlms
{
    public function register(): void
    {
        add_filter('robots_txt', [$this, 'filter_robots_txt'], 20, 2);

        if (Options::is_module_active('llms_txt')) {
            add_action('init', [$this, 'register_rules'], 1);
            add_filter('query_vars', [$this, 'register_query_vars']);
            add_action('template_redirect', [$this, 'serve_llms_txt'], 1);
        }
    }

    public function register_rules(): void
    {
        add_rewrite_rule('^llms\.txt$', 'index.php?px_llms_txt=1', 'top');
    }

    /**
     * @param string[] $vars
     * @return string[]
     */
    public function register_query_vars(array $vars): array
    {
        $vars[] = 'px_llms_txt';
        return $vars;
    }

    public function filter_robots_txt(string $output, bool $public): string
    {
        if (!$public) {
            return $output;
        }

        $lines = [
            'User-agent: *',
            'Disallow: /wp-admin/',
            'Allow: /wp-admin/admin-ajax.php',
        ];

        if (class_exists('WooCommerce')) {
            $lines[] = 'Disallow: /cart/';
            $lines[] = 'Disallow: /checkout/';
            $lines[] = 'Disallow: /my-account/';
            $lines[] = 'Disallow: /*?add-to-cart=*';
        }

        $extra = trim((string) Options::get('general', 'robots_txt_extra', ''));
        if ($extra !== '') {
            $lines[] = $extra;
        }

        if (Options::is_module_active('sitemap')) {
            $lines[] = '';
            $lines[] = 'Sitemap: ' . home_url('/sitemap_index.xml');
        }

        return (string) apply_filters('protoxen_seo/robots_txt', implode("\n", $lines) . "\n");
    }

    public function serve_llms_txt(): void
    {
        if (get_query_var('px_llms_txt') !== '1') {
            return;
        }

        $site_name = html_entity_decode((string) get_bloginfo('name'), ENT_QUOTES, 'UTF-8');
        $site_desc = html_entity_decode((string) get_bloginfo('description'), ENT_QUOTES, 'UTF-8');
        $intro     = trim((string) Options::get('general', 'llms_txt_intro', ''));

        $lines = [
            '# ' . $site_name,
            '',
            '> ' . ($intro !== '' ? $intro : $site_desc),
            '',
            '## Sitemaps',
            '- [XML Sitemap Index](' . home_url('/sitemap_index.xml') . ')',
            '',
            '## Key Pages',
        ];

        $pages = get_posts([
            'post_type'      => 'page',
            'post_status'    => 'publish',
            'posts_per_page' => 20,
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ]);

        foreach ($pages as $page) {
            $lines[] = sprintf('- [%s](%s)', get_the_title($page), get_permalink($page));
        }

        if (taxonomy_exists('product_cat')) {
            $cats = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
                'parent'     => 0,
                'number'     => 25,
            ]);
            if (is_array($cats) && !empty($cats)) {
                $lines[] = '';
                $lines[] = '## Product Categories';
                foreach ($cats as $cat) {
                    $link = get_term_link($cat);
                    if (!is_wp_error($link)) {
                        $lines[] = sprintf('- [%s](%s)', $cat->name, $link);
                    }
                }
            }
        }

        $content = (string) apply_filters('protoxen_seo/llms_txt', implode("\n", $lines) . "\n");

        status_header(200);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }
}
