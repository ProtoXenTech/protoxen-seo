<?php

namespace ProtoXen\SEO\Schema;

use ProtoXen\SEO\Core\Meta;
use ProtoXen\SEO\Core\Options;
use ProtoXen\SEO\Frontend\Head;

defined('ABSPATH') || exit;

/**
 * Unified JSON-LD @graph builder.
 */
final class Graph
{
    public function register(): void
    {
        add_action('wp_head', [$this, 'render'], 20);
    }

    public function render(): void
    {
        $graph = $this->build();
        $graph = (array) apply_filters('protoxen_seo/schema/graph', $graph);

        if (empty($graph)) {
            return;
        }

        $payload = [
            '@context' => 'https://schema.org',
            '@graph'   => array_values($graph),
        ];

        printf(
            '<script type="application/ld+json" class="protoxen-seo-schema">%s</script>' . "\n",
            wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function build(): array
    {
        $site_url  = home_url('/');
        $site_name = (string) Options::get('general', 'org_name', get_bloginfo('name'));
        $head      = new Head();
        $canonical = (string) apply_filters('protoxen_seo/frontend/canonical', $head->resolve_canonical()) ?: $site_url;
        $title     = (string) apply_filters('protoxen_seo/frontend/title', $head->resolve_title()) ?: $site_name;
        $desc      = (string) apply_filters('protoxen_seo/frontend/description', $head->resolve_description());

        $graph = [];

        // 1. Organization / Person
        $org_node = $this->build_organization($site_url, $site_name);
        $graph['organization'] = $org_node;

        // 2. WebSite + SearchAction
        $graph['website'] = [
            '@type'           => 'WebSite',
            '@id'             => $site_url . '#website',
            'url'             => $site_url,
            'name'            => $site_name,
            'publisher'       => ['@id' => $org_node['@id']],
            'potentialAction' => [
                '@type'       => 'SearchAction',
                'target'      => $site_url . '?s={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        // 3. WebPage
        $webpage = [
            '@type'    => $this->resolve_webpage_type(),
            '@id'      => $canonical . '#webpage',
            'url'      => $canonical,
            'name'     => $title,
            'isPartOf' => ['@id' => $site_url . '#website'],
            'about'    => ['@id' => $org_node['@id']],
        ];
        if ($desc !== '') {
            $webpage['description'] = $desc;
        }
        $graph['webpage'] = $webpage;

        // 4. BreadcrumbList (non-homepage)
        if (!is_front_page()) {
            $breadcrumbs = $this->build_breadcrumbs($site_url, $site_name, $canonical, $title);
            if (!empty($breadcrumbs)) {
                $graph['breadcrumb'] = $breadcrumbs;
                $graph['webpage']['breadcrumb'] = ['@id' => $breadcrumbs['@id']];
            }
        }

        // 5. Article (singular blog posts)
        if (is_singular('post')) {
            $post = get_queried_object();
            if ($post instanceof \WP_Post) {
                $schema_type = (string) Meta::get_post($post->ID, 'schema_type', 'Article');
                if (in_array($schema_type, ['Article', 'BlogPosting', 'NewsArticle'], true)) {
                    $author_id   = (int) $post->post_author;
                    $author_node = [
                        '@type' => 'Person',
                        'name'  => get_the_author_meta('display_name', $author_id),
                        'url'   => get_author_posts_url($author_id),
                    ];
                    $job_title = (string) get_user_meta($author_id, 'protoxen_seo_job_title', true);
                    if ($job_title !== '') {
                        $author_node['jobTitle'] = $job_title;
                    }
                    $creds = (string) get_user_meta($author_id, 'protoxen_seo_credentials', true);
                    if ($creds !== '') {
                        $author_node['knowsAbout'] = array_values(array_filter(array_map('trim', explode(',', $creds))));
                    }
                    $same_as = (string) get_user_meta($author_id, 'protoxen_seo_same_as', true);
                    if ($same_as !== '') {
                        $author_node['sameAs'] = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $same_as) ?: [])));
                    }

                    $article = [
                        '@type'            => $schema_type,
                        '@id'              => $canonical . '#article',
                        'headline'         => get_the_title($post),
                        'datePublished'    => get_the_date('c', $post),
                        'dateModified'     => get_the_modified_date('c', $post),
                        'mainEntityOfPage' => ['@id' => $webpage['@id']],
                        'publisher'        => ['@id' => $org_node['@id']],
                        'author'           => $author_node,
                    ];
                    if (has_post_thumbnail($post->ID)) {
                        $img = wp_get_attachment_image_url((int) get_post_thumbnail_id($post->ID), 'full');
                        if ($img) {
                            $article['image'] = $img;
                        }
                    }
                    $graph['article'] = $article;
                }
            }
        }

        // 6. ItemList on product category / taxonomy archives
        if (function_exists('is_product_taxonomy') && is_product_taxonomy()) {
            global $wp_query;
            $term = get_queried_object();
            if ($term instanceof \WP_Term && !empty($wp_query->posts)) {
                $items = [];
                $pos   = 1;
                foreach ($wp_query->posts as $p) {
                    $items[] = [
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'url'      => get_permalink($p->ID),
                        'name'     => get_the_title($p->ID),
                    ];
                }
                $graph['itemlist'] = [
                    '@type'           => 'ItemList',
                    '@id'             => $canonical . '#itemList',
                    'name'            => $term->name,
                    'itemListElement' => $items,
                ];
            }
        }

        // 7. LocalBusiness schema when Local SEO module is active
        if (Options::is_module_active('local_seo')) {
            $local = $this->build_local_business($site_url, $site_name, $org_node);
            if (!empty($local)) {
                $graph['local_business'] = $local;
            }
        }

        return $graph;
    }

    /**
     * @param array<string, mixed> $org_node
     * @return array<string, mixed>
     */
    private function build_local_business(string $site_url, string $site_name, array $org_node): array
    {
        $type   = (string) Options::get('general', 'local_business_type', 'Store');
        $street = (string) Options::get('general', 'local_street', '');
        $postal = (string) Options::get('general', 'local_postal_code', '');
        $city   = (string) Options::get('general', 'org_locality', '');
        $country= (string) Options::get('general', 'org_country', '');

        $node = [
            '@type'      => $type ?: 'LocalBusiness',
            '@id'        => $site_url . '#localbusiness',
            'name'       => $site_name,
            'url'        => $site_url,
            'parentOrganization' => ['@id' => $org_node['@id']],
        ];

        $phone = (string) Options::get('general', 'org_phone', '');
        if ($phone !== '') {
            $node['telephone'] = $phone;
        }
        if ($street !== '' || $city !== '' || $country !== '') {
            $node['address'] = array_filter([
                '@type'           => 'PostalAddress',
                'streetAddress'   => $street,
                'addressLocality' => $city,
                'postalCode'      => $postal,
                'addressCountry'  => $country,
            ]);
        }

        $lat = (string) Options::get('general', 'local_lat', '');
        $lng = (string) Options::get('general', 'local_lng', '');
        if ($lat !== '' && $lng !== '') {
            $node['geo'] = [
                '@type'     => 'GeoCoordinates',
                'latitude'  => (float) $lat,
                'longitude' => (float) $lng,
            ];
        }

        $price = (string) Options::get('general', 'local_price_range', '');
        if ($price !== '') {
            $node['priceRange'] = $price;
        }
        $hours = (string) Options::get('general', 'local_opening_hours', '');
        if ($hours !== '') {
            $node['openingHours'] = $hours;
        }

        return $node;
    }

    /**
     * @return array<string, mixed>
     */
    private function build_organization(string $site_url, string $site_name): array
    {
        $type = Options::get('general', 'knowledge_type', 'organization') === 'person'
            ? 'Person'
            : (class_exists('WooCommerce') ? ['Organization', 'OnlineStore'] : 'Organization');

        $node = [
            '@type' => $type,
            '@id'   => $site_url . '#organization',
            'name'  => $site_name,
            'url'   => $site_url,
        ];

        $legal = (string) Options::get('general', 'org_legal_name', '');
        if ($legal !== '') {
            $node['legalName'] = $legal;
        }

        $logo = (string) Options::get('general', 'org_logo', '');
        if ($logo === '' && has_custom_logo()) {
            $logo_id = (int) get_theme_mod('custom_logo');
            $logo    = (string) wp_get_attachment_image_url($logo_id, 'full');
        }
        if ($logo !== '') {
            $node['logo'] = [
                '@type' => 'ImageObject',
                'url'   => $logo,
            ];
        }

        $profiles = Options::get('general', 'social_profiles', []);
        if (is_array($profiles) && !empty($profiles)) {
            $node['sameAs'] = array_values(array_filter($profiles));
        }

        $locality = (string) Options::get('general', 'org_locality', '');
        $country  = (string) Options::get('general', 'org_country', '');
        if ($locality !== '' || $country !== '') {
            $node['address'] = array_filter([
                '@type'           => 'PostalAddress',
                'addressLocality' => $locality,
                'addressCountry'  => $country,
            ]);
        }

        $phone = (string) Options::get('general', 'org_phone', '');
        $email = (string) Options::get('general', 'org_email', '');
        if ($phone !== '' || $email !== '') {
            $node['contactPoint'] = array_filter([
                '@type'       => 'ContactPoint',
                'telephone'   => $phone,
                'email'       => $email,
                'contactType' => 'customer service',
            ]);
        }

        return $node;
    }

    private function resolve_webpage_type(): string
    {
        if (is_search()) {
            return 'SearchResultsPage';
        }
        if (is_archive() || is_home() || (function_exists('is_shop') && is_shop())) {
            return 'CollectionPage';
        }
        return 'WebPage';
    }

    /**
     * @return array<string, mixed>
     */
    private function build_breadcrumbs(string $site_url, string $site_name, string $canonical, string $title): array
    {
        $items = [
            [
                '@type'    => 'ListItem',
                'position' => 1,
                'name'     => $site_name ?: 'Home',
                'item'     => $site_url,
            ],
        ];
        $pos = 2;

        if (function_exists('is_product') && is_product()) {
            $shop_id = (int) wc_get_page_id('shop');
            if ($shop_id > 0) {
                $items[] = [
                    '@type'    => 'ListItem',
                    'position' => $pos++,
                    'name'     => get_the_title($shop_id),
                    'item'     => get_permalink($shop_id),
                ];
            }
            $terms = get_the_terms(get_queried_object_id(), 'product_cat');
            if (is_array($terms) && !empty($terms)) {
                $term = $terms[0];
                $link = get_term_link($term);
                if (!is_wp_error($link)) {
                    $items[] = [
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'name'     => $term->name,
                        'item'     => $link,
                    ];
                }
            }
        } elseif (is_singular('post')) {
            $terms = get_the_terms(get_queried_object_id(), 'category');
            if (is_array($terms) && !empty($terms) && $terms[0]->slug !== 'uncategorized') {
                $link = get_term_link($terms[0]);
                if (!is_wp_error($link)) {
                    $items[] = [
                        '@type'    => 'ListItem',
                        'position' => $pos++,
                        'name'     => $terms[0]->name,
                        'item'     => $link,
                    ];
                }
            }
        }

        $items[] = [
            '@type'    => 'ListItem',
            'position' => $pos,
            'name'     => $title,
            'item'     => $canonical,
        ];

        return [
            '@type'           => 'BreadcrumbList',
            '@id'             => $canonical . '#breadcrumb',
            'itemListElement' => $items,
        ];
    }
}
