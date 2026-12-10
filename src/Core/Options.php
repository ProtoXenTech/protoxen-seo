<?php

namespace ProtoXen\SEO\Core;

defined('ABSPATH') || exit;

/**
 * Typed settings repository for ProtoXen SEO.
 */
final class Options
{
    public const GROUPS = [
        'general'     => 'protoxen_seo_general',
        'titles'      => 'protoxen_seo_titles',
        'sitemap'     => 'protoxen_seo_sitemap',
        'social'      => 'protoxen_seo_social',
        'woocommerce' => 'protoxen_seo_woocommerce',
        'modules'     => 'protoxen_seo_modules',
    ];

    /** @var array<string, array<string, mixed>> */
    private static array $cache = [];

    /**
     * Default values for each option group.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defaults(): array
    {
        return [
            'modules' => [
                'sitemap'        => true,
                'schema'         => true,
                'opengraph'      => true,
                'woocommerce'    => true,
                'llms_txt'       => true,
                'redirects'      => true,
                'monitor_404'    => true,
                'indexnow'       => true,
                'link_assistant' => true,
                'image_seo'      => true,
                'breadcrumbs'    => true,
                'local_seo'      => false,
            ],
            'general' => [
                'separator'         => '|',
                'knowledge_type'    => 'organization',
                'org_name'          => get_bloginfo('name') ?: '',
                'org_legal_name'    => '',
                'org_logo'          => '',
                'org_phone'         => '',
                'org_email'         => '',
                'org_locality'      => '',
                'org_country'       => '',
                'social_profiles'   => [],
                'robots_txt_extra'  => '',
                'llms_txt_intro'    => '',
                'auto_redirect_slugs'  => true,
                'indexnow_post_types'  => ['post', 'page', 'product'],
                'image_alt_template'   => '%title%',
                'image_title_template' => '',
                'breadcrumb_home'      => 'Home',
                'breadcrumb_sep'       => '/',
                'local_business_type'  => 'Store',
                'local_street'         => '',
                'local_postal_code'    => '',
                'local_lat'            => '',
                'local_lng'            => '',
                'local_price_range'    => '',
                'local_opening_hours'  => '',
            ],
            'titles' => [
                'home_title'             => '%sitename% %sep% %sitedesc%',
                'home_description'       => '%sitedesc%',
                'post_title'             => '%title% %sep% %sitename%',
                'post_description'       => '%excerpt%',
                'page_title'             => '%title% %sep% %sitename%',
                'page_description'       => '%excerpt%',
                'product_title'          => '%title% %sep% %sitename%',
                'product_description'    => '%excerpt%',
                'category_title'         => '%term% %sep% %sitename%',
                'category_description'   => '%term_description%',
                'product_cat_title'      => '%term% %sep% %sitename%',
                'product_cat_description'=> '%term_description%',
                'noindex_empty_archives' => true,
                'noindex_search'         => true,
                'noindex_author'         => false,
                'noindex_date'           => true,
                'noindex_paginated'      => false,
            ],
            'social' => [
                'default_og_image'  => '',
                'twitter_card_type' => 'summary_large_image',
                'twitter_site'      => '',
                'fb_app_id'         => '',
            ],
            'sitemap' => [
                'items_per_page'     => 1000,
                'include_images'     => true,
                'post_types'         => ['post', 'page', 'product'],
                'taxonomies'         => ['category', 'product_cat'],
                'exclude_term_slugs' => ['uncategorized'],
            ],
            'woocommerce' => [
                'noindex_filter_params' => [
                    'category', 'categories', 'age', 'min_price', 'max_price',
                    'orderby', 'search', 'featured', 'on_sale', 'rating_filter',
                    'filter_', 'query_type_',
                ],
                'default_brand'         => '',
                'return_policy_days'    => 0,
                'return_policy_url'     => '',
                'return_country'        => '',
                'include_shipping'      => false,
                'handling_min_days'     => 0,
                'handling_max_days'     => 1,
                'transit_min_days'      => 1,
                'transit_max_days'      => 5,
            ],
        ];
    }

    public static function ensure_defaults(): void
    {
        foreach (self::GROUPS as $group => $option_name) {
            if (get_option($option_name, null) === null) {
                add_option($option_name, self::defaults()[$group] ?? [], '', true);
            }
        }
    }

    /**
     * Get an entire group or a specific key within a group.
     *
     * @param string      $group   One of self::GROUPS keys.
     * @param string|null $key     Optional key inside the group.
     * @param mixed       $default Fallback value.
     * @return mixed
     */
    public static function get(string $group, ?string $key = null, mixed $default = null): mixed
    {
        if (!isset(self::GROUPS[$group])) {
            return $default;
        }

        if (!isset(self::$cache[$group])) {
            $stored   = get_option(self::GROUPS[$group], []);
            $defaults = self::defaults()[$group] ?? [];
            self::$cache[$group] = is_array($stored) ? array_merge($defaults, $stored) : $defaults;
        }

        if ($key === null) {
            return self::$cache[$group];
        }

        return self::$cache[$group][$key] ?? $default;
    }

    /**
     * Update an option group (merges with existing values).
     *
     * @param string               $group
     * @param array<string, mixed> $values
     */
    public static function update(string $group, array $values): bool
    {
        if (!isset(self::GROUPS[$group])) {
            return false;
        }

        $current = self::get($group);
        $merged  = array_merge(is_array($current) ? $current : [], $values);
        self::$cache[$group] = $merged;

        return update_option(self::GROUPS[$group], $merged, true);
    }

    public static function is_module_active(string $module): bool
    {
        return (bool) self::get('modules', $module, false);
    }

    public static function flush_cache(): void
    {
        self::$cache = [];
    }
}
