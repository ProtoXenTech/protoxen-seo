<?php

namespace ProtoXen\SEO\Sitemap;

use ProtoXen\SEO\Core\Meta;
use ProtoXen\SEO\Core\Options;

defined('ABSPATH') || exit;

/**
 * Clean, standard XML Sitemap generator (no deprecated XSLT stylesheet).
 */
final class Generator
{
    private const CACHE_GROUP = 'protoxen_seo_sitemap';

    public static function invalidate_cache(): void
    {
        $version = (int) get_option('protoxen_seo_sitemap_ver', 1);
        update_option('protoxen_seo_sitemap_ver', $version + 1, false);
    }

    private function cache_key(string $suffix): string
    {
        $ver = (int) get_option('protoxen_seo_sitemap_ver', 1);
        return 'px_sm_v' . $ver . '_' . $suffix;
    }

    public function render_index(): string
    {
        $key    = $this->cache_key('index');
        $cached = get_transient($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $per_page   = max(100, (int) Options::get('sitemap', 'items_per_page', 1000));
        $post_types = (array) Options::get('sitemap', 'post_types', ['post', 'page', 'product']);
        $taxonomies = (array) Options::get('sitemap', 'taxonomies', ['category', 'product_cat']);

        $entries = [];

        foreach ($post_types as $pt) {
            if (!post_type_exists($pt)) {
                continue;
            }
            $count = $this->count_posts($pt);
            if ($count === 0) {
                continue;
            }
            $pages   = (int) ceil($count / $per_page);
            $lastmod = $this->last_post_modified($pt);
            for ($i = 1; $i <= $pages; $i++) {
                $suffix    = $pages > 1 ? $i : '';
                $entries[] = [
                    'loc'     => home_url('/' . $pt . '-sitemap' . $suffix . '.xml'),
                    'lastmod' => $lastmod,
                ];
            }
        }

        foreach ($taxonomies as $tax) {
            if (!taxonomy_exists($tax)) {
                continue;
            }
            $terms = $this->query_terms($tax, 1, 1);
            if (empty($terms)) {
                continue;
            }
            $entries[] = [
                'loc'     => home_url('/' . $tax . '-sitemap.xml'),
                'lastmod' => gmdate('c'),
            ];
        }

        $entries = (array) apply_filters('protoxen_seo/sitemap/index_entries', $entries);

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($entries as $entry) {
            $xml .= "\t<sitemap>\n";
            $xml .= "\t\t<loc>" . esc_url($entry['loc']) . "</loc>\n";
            if (!empty($entry['lastmod'])) {
                $xml .= "\t\t<lastmod>" . esc_html($entry['lastmod']) . "</lastmod>\n";
            }
            $xml .= "\t</sitemap>\n";
        }
        $xml .= '</sitemapindex>';

        set_transient($key, $xml, HOUR_IN_SECONDS * 6);
        return $xml;
    }

    public function render_type(string $type, int $page = 1): string
    {
        $key    = $this->cache_key($type . '_' . $page);
        $cached = get_transient($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $post_types = (array) Options::get('sitemap', 'post_types', ['post', 'page', 'product']);
        $taxonomies = (array) Options::get('sitemap', 'taxonomies', ['category', 'product_cat']);

        $urls = [];
        if (in_array($type, $post_types, true) && post_type_exists($type)) {
            $urls = $this->get_post_urls($type, $page);
        } elseif (in_array($type, $taxonomies, true) && taxonomy_exists($type)) {
            $urls = $this->get_term_urls($type, $page);
        } else {
            return '';
        }

        if (empty($urls)) {
            return '';
        }

        $include_images = (bool) Options::get('sitemap', 'include_images', true);

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $ns   = $include_images ? ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"' : '';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . $ns . '>' . "\n";

        foreach ($urls as $item) {
            $xml .= "\t<url>\n";
            $xml .= "\t\t<loc>" . esc_url($item['loc']) . "</loc>\n";
            if (!empty($item['lastmod'])) {
                $xml .= "\t\t<lastmod>" . esc_html($item['lastmod']) . "</lastmod>\n";
            }
            if ($include_images && !empty($item['images'])) {
                foreach ($item['images'] as $img) {
                    $xml .= "\t\t<image:image>\n";
                    $xml .= "\t\t\t<image:loc>" . esc_url($img) . "</image:loc>\n";
                    $xml .= "\t\t</image:image>\n";
                }
            }
            $xml .= "\t</url>\n";
        }
        $xml .= '</urlset>';

        set_transient($key, $xml, HOUR_IN_SECONDS * 6);
        return $xml;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function get_post_urls(string $post_type, int $page): array
    {
        $per_page = max(100, (int) Options::get('sitemap', 'items_per_page', 1000));
        $query    = new \WP_Query([
            'post_type'              => $post_type,
            'post_status'            => 'publish',
            'posts_per_page'         => $per_page,
            'paged'                  => $page,
            'orderby'                => 'modified',
            'order'                  => 'DESC',
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ]);

        $urls = [];
        foreach ($query->posts as $post) {
            if (!$post instanceof \WP_Post) {
                continue;
            }
            $robots = Meta::get_post($post->ID, 'robots', []);
            if (is_array($robots) && in_array('noindex', $robots, true)) {
                continue;
            }
            $images = [];
            if (has_post_thumbnail($post->ID)) {
                $img = wp_get_attachment_image_url((int) get_post_thumbnail_id($post->ID), 'full');
                if ($img) {
                    $images[] = $img;
                }
            }
            $urls[] = [
                'loc'     => get_permalink($post),
                'lastmod' => get_post_modified_time('c', true, $post),
                'images'  => $images,
            ];
        }

        return (array) apply_filters('protoxen_seo/sitemap/post_urls', $urls, $post_type);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function get_term_urls(string $taxonomy, int $page): array
    {
        $per_page = max(100, (int) Options::get('sitemap', 'items_per_page', 1000));
        $terms    = $this->query_terms($taxonomy, $page, $per_page);
        $urls     = [];

        foreach ($terms as $term) {
            $robots = Meta::get_term($term->term_id, 'robots', []);
            if (is_array($robots) && in_array('noindex', $robots, true)) {
                continue;
            }
            $link = get_term_link($term);
            if (is_wp_error($link)) {
                continue;
            }
            $images   = [];
            $thumb_id = (int) get_term_meta($term->term_id, 'thumbnail_id', true);
            if ($thumb_id > 0) {
                $img = wp_get_attachment_image_url($thumb_id, 'full');
                if ($img) {
                    $images[] = $img;
                }
            }
            $urls[] = [
                'loc'    => $link,
                'images' => $images,
            ];
        }

        return (array) apply_filters('protoxen_seo/sitemap/term_urls', $urls, $taxonomy);
    }

    /**
     * @return \WP_Term[]
     */
    private function query_terms(string $taxonomy, int $page, int $per_page): array
    {
        $excluded_slugs = (array) Options::get('sitemap', 'exclude_term_slugs', ['uncategorized']);
        $terms = get_terms([
            'taxonomy'   => $taxonomy,
            'hide_empty' => true,
            'number'     => $per_page,
            'offset'     => ($page - 1) * $per_page,
        ]);

        if (is_wp_error($terms) || !is_array($terms)) {
            return [];
        }

        return array_values(array_filter($terms, static function ($term) use ($excluded_slugs): bool {
            return $term instanceof \WP_Term && !in_array($term->slug, $excluded_slugs, true);
        }));
    }

    private function count_posts(string $post_type): int
    {
        $counts = wp_count_posts($post_type);
        return isset($counts->publish) ? (int) $counts->publish : 0;
    }

    private function last_post_modified(string $post_type): string
    {
        global $wpdb;
        $date = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT MAX(post_modified_gmt) FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'",
                $post_type
            )
        );
        return $date ? gmdate('c', strtotime($date . ' UTC')) : gmdate('c');
    }
}
