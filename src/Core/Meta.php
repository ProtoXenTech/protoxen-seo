<?php

namespace ProtoXen\SEO\Core;

defined('ABSPATH') || exit;

/**
 * Post & Term SEO meta repository with Rank Math fallback read support.
 */
final class Meta
{
    public const PREFIX = 'protoxen_seo_';

    /** @var array<string, string> */
    private const RANK_MATH_MAP = [
        'title'         => 'rank_math_title',
        'description'   => 'rank_math_description',
        'canonical'     => 'rank_math_canonical_url',
        'focus_keyword' => 'rank_math_focus_keyword',
        'robots'        => 'rank_math_robots',
        'og_title'      => 'rank_math_facebook_title',
        'og_description'=> 'rank_math_facebook_description',
        'og_image'      => 'rank_math_facebook_image',
        'twitter_title' => 'rank_math_twitter_title',
        'twitter_desc'  => 'rank_math_twitter_description',
        'schema_type'   => 'rank_math_rich_snippet',
    ];

    public static function get_post(int $post_id, string $key, mixed $default = ''): mixed
    {
        $value = get_post_meta($post_id, self::PREFIX . $key, true);
        if ($value !== '' && $value !== [] && $value !== false) {
            return $value;
        }

        if (isset(self::RANK_MATH_MAP[$key])) {
            $legacy = get_post_meta($post_id, self::RANK_MATH_MAP[$key], true);
            if ($legacy !== '' && $legacy !== [] && $legacy !== false) {
                return $legacy;
            }
        }

        return $default;
    }

    public static function set_post(int $post_id, string $key, mixed $value): void
    {
        $meta_key = self::PREFIX . $key;
        if ($value === '' || $value === [] || $value === null) {
            delete_post_meta($post_id, $meta_key);
            return;
        }
        update_post_meta($post_id, $meta_key, $value);
    }

    public static function get_term(int $term_id, string $key, mixed $default = ''): mixed
    {
        $value = get_term_meta($term_id, self::PREFIX . $key, true);
        if ($value !== '' && $value !== [] && $value !== false) {
            return $value;
        }

        if (isset(self::RANK_MATH_MAP[$key])) {
            $legacy = get_term_meta($term_id, self::RANK_MATH_MAP[$key], true);
            if ($legacy !== '' && $legacy !== [] && $legacy !== false) {
                return $legacy;
            }
        }

        return $default;
    }

    public static function set_term(int $term_id, string $key, mixed $value): void
    {
        $meta_key = self::PREFIX . $key;
        if ($value === '' || $value === [] || $value === null) {
            delete_term_meta($term_id, $meta_key);
            return;
        }
        update_term_meta($term_id, $meta_key, $value);
    }

    /**
     * @return array<string, string>
     */
    public static function rank_math_key_map(): array
    {
        return self::RANK_MATH_MAP;
    }
}
