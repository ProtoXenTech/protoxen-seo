<?php

namespace ProtoXen\SEO\Admin;

use ProtoXen\SEO\Core\Meta;

defined('ABSPATH') || exit;

/**
 * Taxonomy Term SEO fields (Categories, Tags, WooCommerce Product Categories).
 */
final class TermMetabox
{
    private const NONCE_ACTION = 'protoxen_seo_save_term';
    private const NONCE_NAME   = 'protoxen_seo_term_nonce';

    public function register(): void
    {
        add_action('admin_init', [$this, 'hook_taxonomies']);
    }

    public function hook_taxonomies(): void
    {
        $taxonomies = get_taxonomies(['public' => true], 'names');
        foreach ($taxonomies as $tax) {
            add_action("{$tax}_edit_form_fields", [$this, 'render'], 20);
            add_action("edited_{$tax}", [$this, 'save']);
        }
    }

    public function render(\WP_Term $term): void
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $title     = (string) Meta::get_term($term->term_id, 'title', '');
        $desc      = (string) Meta::get_term($term->term_id, 'description', '');
        $canonical = (string) Meta::get_term($term->term_id, 'canonical', '');
        $og_image  = (string) Meta::get_term($term->term_id, 'og_image', '');
        $robots    = (array) Meta::get_term($term->term_id, 'robots', []);
        ?>
        <tr class="form-field">
            <th scope="row" colspan="2">
                <h2 style="margin:12px 0 4px;padding-top:12px;border-top:1px solid #dcdcde;font-size:15px;">
                    <?php esc_html_e('ProtoXen SEO', 'protoxen-seo'); ?>
                </h2>
            </th>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="px_term_title"><?php esc_html_e('SEO Title', 'protoxen-seo'); ?></label></th>
            <td>
                <input id="px_term_title" type="text" name="protoxen_seo_term[title]" value="<?php echo esc_attr($title); ?>" class="large-text" placeholder="<?php echo esc_attr($term->name . ' | ' . get_bloginfo('name')); ?>" />
            </td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="px_term_desc"><?php esc_html_e('Meta Description', 'protoxen-seo'); ?></label></th>
            <td>
                <textarea id="px_term_desc" name="protoxen_seo_term[description]" rows="3" class="large-text"><?php echo esc_textarea($desc); ?></textarea>
            </td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="px_term_canonical"><?php esc_html_e('Canonical URL', 'protoxen-seo'); ?></label></th>
            <td>
                <input id="px_term_canonical" type="url" name="protoxen_seo_term[canonical]" value="<?php echo esc_attr($canonical); ?>" class="large-text" />
            </td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="px_term_og_image"><?php esc_html_e('Social Image URL', 'protoxen-seo'); ?></label></th>
            <td>
                <input id="px_term_og_image" type="url" name="protoxen_seo_term[og_image]" value="<?php echo esc_attr($og_image); ?>" class="large-text" />
            </td>
        </tr>
        <tr class="form-field">
            <th scope="row"><?php esc_html_e('Robots Directives', 'protoxen-seo'); ?></th>
            <td>
                <label style="margin-right:16px;">
                    <input type="checkbox" name="protoxen_seo_term[robots][]" value="noindex" <?php checked(in_array('noindex', $robots, true)); ?> />
                    noindex
                </label>
                <label>
                    <input type="checkbox" name="protoxen_seo_term[robots][]" value="nofollow" <?php checked(in_array('nofollow', $robots, true)); ?> />
                    nofollow
                </label>
            </td>
        </tr>
        <?php
    }

    public function save(int $term_id): void
    {
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_NAME])), self::NONCE_ACTION)) {
            return;
        }
        if (!current_user_can('manage_categories')) {
            return;
        }
        if (!isset($_POST['protoxen_seo_term']) || !is_array($_POST['protoxen_seo_term'])) {
            return;
        }

        $data = wp_unslash($_POST['protoxen_seo_term']);
        Meta::set_term($term_id, 'title', sanitize_text_field((string) ($data['title'] ?? '')));
        Meta::set_term($term_id, 'description', sanitize_textarea_field((string) ($data['description'] ?? '')));
        Meta::set_term($term_id, 'canonical', esc_url_raw((string) ($data['canonical'] ?? '')));
        Meta::set_term($term_id, 'og_image', esc_url_raw((string) ($data['og_image'] ?? '')));

        $robots = [];
        if (isset($data['robots']) && is_array($data['robots'])) {
            foreach ($data['robots'] as $r) {
                $r = sanitize_key((string) $r);
                if (in_array($r, ['noindex', 'nofollow'], true)) {
                    $robots[] = $r;
                }
            }
        }
        Meta::set_term($term_id, 'robots', array_values(array_unique($robots)));
    }
}
