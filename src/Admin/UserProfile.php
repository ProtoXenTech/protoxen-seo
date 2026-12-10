<?php

namespace ProtoXen\SEO\Admin;

defined('ABSPATH') || exit;

/**
 * Author E-E-A-T SEO fields on WordPress User Profile screens.
 */
final class UserProfile
{
    public function register(): void
    {
        add_action('show_user_profile', [$this, 'render']);
        add_action('edit_user_profile', [$this, 'render']);
        add_action('personal_options_update', [$this, 'save']);
        add_action('edit_user_profile_update', [$this, 'save']);
    }

    public function render(\WP_User $user): void
    {
        $job_title   = (string) get_user_meta($user->ID, 'protoxen_seo_job_title', true);
        $credentials = (string) get_user_meta($user->ID, 'protoxen_seo_credentials', true);
        $same_as     = (string) get_user_meta($user->ID, 'protoxen_seo_same_as', true);
        ?>
        <h2><?php esc_html_e('ProtoXen SEO — Author E-E-A-T Profile', 'protoxen-seo'); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th><label for="px_job_title"><?php esc_html_e('Job Title / Role', 'protoxen-seo'); ?></label></th>
                <td>
                    <input type="text" name="protoxen_seo_job_title" id="px_job_title" value="<?php echo esc_attr($job_title); ?>" class="regular-text" placeholder="e.g. Pediatric Nutrition Specialist" />
                    <p class="description"><?php esc_html_e('Emitted as Person.jobTitle in Article JSON-LD schema.', 'protoxen-seo'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="px_credentials"><?php esc_html_e('Expertise / Topics (comma-separated)', 'protoxen-seo'); ?></label></th>
                <td>
                    <input type="text" name="protoxen_seo_credentials" id="px_credentials" value="<?php echo esc_attr($credentials); ?>" class="regular-text" placeholder="e.g. Child Safety, Baby Nutrition" />
                    <p class="description"><?php esc_html_e('Emitted as Person.knowsAbout in JSON-LD schema.', 'protoxen-seo'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="px_same_as"><?php esc_html_e('Author Social / Authority URLs (one per line)', 'protoxen-seo'); ?></label></th>
                <td>
                    <textarea name="protoxen_seo_same_as" id="px_same_as" rows="3" class="large-text" placeholder="https://www.linkedin.com/in/..."><?php echo esc_textarea($same_as); ?></textarea>
                    <p class="description"><?php esc_html_e('Emitted as Person.sameAs for E-E-A-T verification.', 'protoxen-seo'); ?></p>
                </td>
            </tr>
        </table>
        <?php
    }

    public function save(int $user_id): void
    {
        if (!current_user_can('edit_user', $user_id)) {
            return;
        }
        if (isset($_POST['protoxen_seo_job_title'])) {
            update_user_meta($user_id, 'protoxen_seo_job_title', sanitize_text_field(wp_unslash($_POST['protoxen_seo_job_title'])));
        }
        if (isset($_POST['protoxen_seo_credentials'])) {
            update_user_meta($user_id, 'protoxen_seo_credentials', sanitize_text_field(wp_unslash($_POST['protoxen_seo_credentials'])));
        }
        if (isset($_POST['protoxen_seo_same_as'])) {
            update_user_meta($user_id, 'protoxen_seo_same_as', sanitize_textarea_field(wp_unslash($_POST['protoxen_seo_same_as'])));
        }
    }
}
