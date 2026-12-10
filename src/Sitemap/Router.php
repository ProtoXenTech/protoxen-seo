<?php

namespace ProtoXen\SEO\Sitemap;

defined('ABSPATH') || exit;

/**
 * Sitemap rewrite rules and request dispatcher.
 */
final class Router
{
    public function register(): void
    {
        add_filter('wp_sitemaps_enabled', '__return_false');
        add_action('init', [$this, 'register_rules'], 1);
        add_filter('query_vars', [$this, 'register_query_vars']);
        add_action('template_redirect', [$this, 'dispatch'], 1);

        // Cache invalidation on content updates.
        add_action('save_post', [Generator::class, 'invalidate_cache']);
        add_action('delete_post', [Generator::class, 'invalidate_cache']);
        add_action('edited_term', [Generator::class, 'invalidate_cache']);
        add_action('delete_term', [Generator::class, 'invalidate_cache']);
    }

    public function register_rules(): void
    {
        add_rewrite_rule('^sitemap_index\.xml$', 'index.php?px_sitemap=index', 'top');
        add_rewrite_rule('^([a-z0-9_-]+)-sitemap([0-9]+)?\.xml$', 'index.php?px_sitemap=$matches[1]&px_sitemap_n=$matches[2]', 'top');
    }

    /**
     * @param string[] $vars
     * @return string[]
     */
    public function register_query_vars(array $vars): array
    {
        $vars[] = 'px_sitemap';
        $vars[] = 'px_sitemap_n';
        return $vars;
    }

    public function dispatch(): void
    {
        $type = (string) get_query_var('px_sitemap');
        if ($type === '') {
            return;
        }

        $page = max(1, (int) get_query_var('px_sitemap_n', 1));
        $generator = new Generator();
        $xml = $type === 'index'
            ? $generator->render_index()
            : $generator->render_type($type, $page);

        if ($xml === '') {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            return;
        }

        status_header(200);
        header('Content-Type: application/xml; charset=UTF-8');
        header('X-Robots-Tag: noindex, follow', true);
        echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }
}
