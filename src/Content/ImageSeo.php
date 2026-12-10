<?php

namespace ProtoXen\SEO\Content;

use ProtoXen\SEO\Core\Options;
use ProtoXen\SEO\Core\Variables;

defined('ABSPATH') || exit;

/**
 * Dynamic Image SEO: populates missing alt and title attributes on render.
 */
final class ImageSeo
{
    public function register(): void
    {
        add_filter('wp_get_attachment_image_attributes', [$this, 'filter_attachment_attributes'], 20, 3);
        add_filter('the_content', [$this, 'filter_content_images'], 20);
    }

    /**
     * @param array<string, string> $attr
     * @param \WP_Post              $attachment
     * @param string|int[]          $size
     * @return array<string, string>
     */
    public function filter_attachment_attributes(array $attr, \WP_Post $attachment, mixed $size): array
    {
        $alt_tpl   = (string) Options::get('general', 'image_alt_template', '%title%');
        $title_tpl = (string) Options::get('general', 'image_title_template', '');

        $context_post = get_post();
        $vars_context = $context_post instanceof \WP_Post ? ['post' => $context_post] : ['title' => $attachment->post_title];

        if (empty($attr['alt']) && $alt_tpl !== '') {
            $resolved = Variables::replace($alt_tpl, $vars_context);
            if ($resolved === '') {
                $resolved = self::humanize_filename((string) get_attached_file($attachment->ID));
            }
            if ($resolved !== '') {
                $attr['alt'] = $resolved;
            }
        }

        if (empty($attr['title']) && $title_tpl !== '') {
            $resolved_title = Variables::replace($title_tpl, $vars_context);
            if ($resolved_title !== '') {
                $attr['title'] = $resolved_title;
            }
        }

        return $attr;
    }

    public function filter_content_images(string $content): string
    {
        if ($content === '' || !str_contains($content, '<img')) {
            return $content;
        }

        $alt_tpl = (string) Options::get('general', 'image_alt_template', '%title%');
        if ($alt_tpl === '') {
            return $content;
        }

        $fallback = Variables::replace($alt_tpl);
        if ($fallback === '') {
            return $content;
        }

        return (string) preg_replace_callback('/<img\s+([^>]+)>/i', static function (array $m) use ($fallback): string {
            $attrs = $m[1];
            if (preg_match('/\balt=["\']([^"\']*)["\']/i', $attrs, $alt_m)) {
                if (trim($alt_m[1]) !== '') {
                    return $m[0];
                }
                return '<img ' . preg_replace('/\balt=["\'][^"\']*["\']/i', 'alt="' . esc_attr($fallback) . '"', $attrs) . '>';
            }
            return '<img alt="' . esc_attr($fallback) . '" ' . $attrs . '>';
        }, $content);
    }

    public static function humanize_filename(string $path): string
    {
        $base = pathinfo($path, PATHINFO_FILENAME);
        $base = preg_replace('/[-_]+/', ' ', (string) $base) ?? '';
        return ucwords(trim($base));
    }
}
