<?php

namespace ProtoXen\SEO\Admin;

use ProtoXen\SEO\Core\Meta;

defined('ABSPATH') || exit;

/**
 * Post & Product Editor Metabox with live SERP & Social previews and SEO checklist.
 */
final class Metabox
{
    private const NONCE_ACTION = 'protoxen_seo_save_meta';
    private const NONCE_NAME   = 'protoxen_seo_meta_nonce';

    public function register(): void
    {
        add_action('add_meta_boxes', [$this, 'add_meta_box']);
        add_action('save_post', [$this, 'save'], 10, 2);
    }

    public function add_meta_box(): void
    {
        $post_types = get_post_types(['public' => true], 'names');
        unset($post_types['attachment']);

        foreach ($post_types as $post_type) {
            add_meta_box(
                'protoxen-seo-metabox',
                __('ProtoXen SEO', 'protoxen-seo'),
                [$this, 'render'],
                $post_type,
                'normal',
                'high'
            );
        }
    }

    public function render(\WP_Post $post): void
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME);

        $title         = (string) Meta::get_post($post->ID, 'title', '');
        $description   = (string) Meta::get_post($post->ID, 'description', '');
        $focus_kw      = (string) Meta::get_post($post->ID, 'focus_keyword', '');
        $canonical     = (string) Meta::get_post($post->ID, 'canonical', '');
        $robots        = (array) Meta::get_post($post->ID, 'robots', []);
        $og_title      = (string) Meta::get_post($post->ID, 'og_title', '');
        $og_desc       = (string) Meta::get_post($post->ID, 'og_description', '');
        $og_image      = (string) Meta::get_post($post->ID, 'og_image', '');
        $schema_type   = (string) Meta::get_post($post->ID, 'schema_type', '');
        $cornerstone   = (bool) Meta::get_post($post->ID, 'cornerstone', false);
        $plain_content = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $post->post_content)) ?? '');
        $word_count    = $plain_content !== '' ? str_word_count($plain_content) : 0;
        $has_headings  = (bool) preg_match('/<h[2-4]\b/i', (string) $post->post_content);

        $permalink     = get_permalink($post) ?: home_url('/');
        $site_name     = (string) get_bloginfo('name');
        $fallback_title = get_the_title($post) . ' | ' . $site_name;
        $thumb_url     = has_post_thumbnail($post->ID)
            ? (string) wp_get_attachment_image_url((int) get_post_thumbnail_id($post->ID), 'large')
            : '';

        $initial_state = [
            'tab'           => 'serp',
            'device'        => 'desktop',
            'title'         => $title,
            'description'   => $description,
            'focus_kw'      => $focus_kw,
            'canonical'     => $canonical,
            'noindex'       => in_array('noindex', $robots, true),
            'nofollow'      => in_array('nofollow', $robots, true),
            'noarchive'     => in_array('noarchive', $robots, true),
            'og_title'      => $og_title,
            'og_description'=> $og_desc,
            'og_image'      => $og_image,
            'schema_type'   => $schema_type,
            'cornerstone'   => $cornerstone,
            'wordCount'     => $word_count,
            'hasHeadings'   => $has_headings,
            'postId'        => $post->ID,
            'suggestions'   => [],
            'loadingLinks'  => false,
            'fallbackTitle' => $fallback_title,
            'permalink'     => $permalink,
            'siteName'      => $site_name,
            'thumbUrl'      => $thumb_url,
        ];
        ?>
        <div
            class="px-seo-root px-seo-metabox"
            x-data="pxSeoMetabox(<?php echo esc_attr(wp_json_encode($initial_state)); ?>)"
        >
            <!-- Tabs -->
            <div class="px-seo-tabs">
                <div class="px-metabox-brand" title="ProtoXen SEO">
                    <img src="<?php echo esc_url(PROTOXEN_SEO_URL . 'assets/brand/logo-mark.svg'); ?>" alt="ProtoXen SEO" width="22" height="22" />
                </div>
                <button type="button" @click="tab = 'serp'" :class="tab === 'serp' ? 'is-active' : ''" class="px-seo-tab">
                    <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <span><?php esc_html_e('SERP & Meta', 'protoxen-seo'); ?></span>
                </button>
                <button type="button" @click="tab = 'social'" :class="tab === 'social' ? 'is-active' : ''" class="px-seo-tab">
                    <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/></svg>
                    <span><?php esc_html_e('Social Card', 'protoxen-seo'); ?></span>
                </button>
                <button type="button" @click="tab = 'advanced'" :class="tab === 'advanced' ? 'is-active' : ''" class="px-seo-tab">
                    <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/></svg>
                    <span><?php esc_html_e('Robots & Schema', 'protoxen-seo'); ?></span>
                </button>
                <button type="button" @click="loadSuggestions()" :class="tab === 'links' ? 'is-active' : ''" class="px-seo-tab">
                    <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                    <span><?php esc_html_e('Link Suggestions', 'protoxen-seo'); ?></span>
                </button>
                <span class="px-score-pill" :class="seoScore() >= 4 ? 'is-good' : 'is-warn'" x-text="`SEO: ${seoScore()}/5`"></span>
            </div>

            <!-- Tab 1: SERP & Meta -->
            <div x-show="tab === 'serp'" class="px-seo-panel">
                <div class="px-seo-grid-2">
                    <div class="px-seo-fields">
                        <div class="px-field">
                            <label for="px_seo_focus_kw"><?php esc_html_e('Focus Keyword', 'protoxen-seo'); ?></label>
                            <input id="px_seo_focus_kw" type="text" name="protoxen_seo[focus_keyword]" x-model="focus_kw" placeholder="<?php esc_attr_e('e.g. baby stroller bangladesh', 'protoxen-seo'); ?>" />
                        </div>

                        <div class="px-field">
                            <div class="px-field-head">
                                <label for="px_seo_title"><?php esc_html_e('SEO Title', 'protoxen-seo'); ?></label>
                                <span class="px-counter" :class="displayTitle().length > 60 ? 'is-warn' : 'is-ok'">
                                    <span x-text="displayTitle().length"></span> / 60
                                </span>
                            </div>
                            <input id="px_seo_title" type="text" name="protoxen_seo[title]" x-model="title" :placeholder="fallbackTitle" />
                        </div>

                        <div class="px-field">
                            <div class="px-field-head">
                                <label for="px_seo_desc"><?php esc_html_e('Meta Description', 'protoxen-seo'); ?></label>
                                <span class="px-counter" :class="description.length > 160 ? 'is-warn' : (description.length >= 70 ? 'is-ok' : '')">
                                    <span x-text="description.length"></span> / 160
                                </span>
                            </div>
                            <textarea id="px_seo_desc" rows="3" name="protoxen_seo[description]" x-model="description" placeholder="<?php esc_attr_e('Write a compelling search snippet...', 'protoxen-seo'); ?>"></textarea>
                        </div>
                    </div>

                    <!-- Live SERP Preview + Checklist -->
                    <div class="px-seo-preview-col">
                        <div class="px-serp-card">
                            <div class="px-serp-toolbar">
                                <span class="px-serp-label"><?php esc_html_e('Google Preview', 'protoxen-seo'); ?></span>
                                <div class="px-seg">
                                    <button type="button" @click="device = 'desktop'" :class="device === 'desktop' ? 'is-active' : ''"><?php esc_html_e('Desktop', 'protoxen-seo'); ?></button>
                                    <button type="button" @click="device = 'mobile'" :class="device === 'mobile' ? 'is-active' : ''"><?php esc_html_e('Mobile', 'protoxen-seo'); ?></button>
                                </div>
                            </div>
                            <div class="px-serp-body" :class="device === 'mobile' ? 'is-mobile' : ''">
                                <div class="px-serp-site">
                                    <div class="px-serp-fav" x-text="(siteName || 'S').charAt(0).toUpperCase()"></div>
                                    <div>
                                        <div class="px-serp-sitename" x-text="siteName"></div>
                                        <div class="px-serp-url" x-text="permalink"></div>
                                    </div>
                                </div>
                                <div class="px-serp-title" x-text="displayTitle()"></div>
                                <div class="px-serp-desc" x-text="description || '<?php echo esc_js(__('Add a meta description to control how this page appears in search results.', 'protoxen-seo')); ?>'"></div>
                            </div>
                        </div>

                        <div class="px-checklist">
                            <div class="px-check-item" :class="displayTitle().length >= 25 && displayTitle().length <= 60 ? 'is-pass' : 'is-warn'">
                                <span class="px-dot"></span>
                                <span x-text="displayTitle().length <= 60 ? '<?php echo esc_js(__('Title length is within 60 chars', 'protoxen-seo')); ?>' : '<?php echo esc_js(__('Title exceeds 60 chars (may truncate)', 'protoxen-seo')); ?>'"></span>
                            </div>
                            <div class="px-check-item" :class="description.length >= 70 && description.length <= 160 ? 'is-pass' : 'is-warn'">
                                <span class="px-dot"></span>
                                <span x-text="description.length === 0 ? '<?php echo esc_js(__('Meta description is empty (auto-excerpt will be used)', 'protoxen-seo')); ?>' : (description.length <= 160 ? '<?php echo esc_js(__('Meta description length looks good', 'protoxen-seo')); ?>' : '<?php echo esc_js(__('Meta description exceeds 160 chars', 'protoxen-seo')); ?>')"></span>
                            </div>
                            <div class="px-check-item" :class="wordCount >= 300 ? 'is-pass' : 'is-warn'">
                                <span class="px-dot"></span>
                                <span x-text="`Content length: ${wordCount} words`"></span>
                            </div>
                            <div class="px-check-item" :class="hasHeadings ? 'is-pass' : 'is-warn'">
                                <span class="px-dot"></span>
                                <span x-text="hasHeadings ? '<?php echo esc_js(__('Subheadings (H2-H4) detected for readability', 'protoxen-seo')); ?>' : '<?php echo esc_js(__('Consider adding H2/H3 subheadings for readability', 'protoxen-seo')); ?>'"></span>
                            </div>
                            <template x-if="focus_kw.trim().length > 0">
                                <div class="px-check-item" :class="displayTitle().toLowerCase().includes(focus_kw.trim().toLowerCase()) ? 'is-pass' : 'is-warn'">
                                    <span class="px-dot"></span>
                                    <span x-text="displayTitle().toLowerCase().includes(focus_kw.trim().toLowerCase()) ? '<?php echo esc_js(__('Focus keyword appears in SEO title', 'protoxen-seo')); ?>' : '<?php echo esc_js(__('Focus keyword missing from SEO title', 'protoxen-seo')); ?>'"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Social Card -->
            <div x-show="tab === 'social'" class="px-seo-panel" style="display:none;">
                <div class="px-seo-grid-2">
                    <div class="px-seo-fields">
                        <div class="px-field">
                            <label for="px_seo_og_title"><?php esc_html_e('Social Title (OpenGraph / X)', 'protoxen-seo'); ?></label>
                            <input id="px_seo_og_title" type="text" name="protoxen_seo[og_title]" x-model="og_title" :placeholder="displayTitle()" />
                        </div>
                        <div class="px-field">
                            <label for="px_seo_og_desc"><?php esc_html_e('Social Description', 'protoxen-seo'); ?></label>
                            <textarea id="px_seo_og_desc" rows="3" name="protoxen_seo[og_description]" x-model="og_description" :placeholder="description"></textarea>
                        </div>
                        <div class="px-field">
                            <label for="px_seo_og_image"><?php esc_html_e('Social Image URL (1200x630)', 'protoxen-seo'); ?></label>
                            <input id="px_seo_og_image" type="url" name="protoxen_seo[og_image]" x-model="og_image" :placeholder="thumbUrl || 'https://...'" />
                        </div>
                    </div>
                    <div class="px-seo-preview-col">
                        <div class="px-social-card">
                            <div class="px-social-img" :style="previewImage() ? `background-image:url('${previewImage()}')` : ''">
                                <span x-show="!previewImage()"><?php esc_html_e('No Image Set (Fallback will be used)', 'protoxen-seo'); ?></span>
                            </div>
                            <div class="px-social-meta">
                                <div class="px-social-host" x-text="siteName"></div>
                                <div class="px-social-title" x-text="og_title || displayTitle()"></div>
                                <div class="px-social-desc" x-text="og_description || description"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Robots & Schema -->
            <div x-show="tab === 'advanced'" class="px-seo-panel" style="display:none;">
                <div class="px-seo-grid-2">
                    <div class="px-seo-fields">
                        <div class="px-field">
                            <label><?php esc_html_e('Robots Directives', 'protoxen-seo'); ?></label>
                            <div class="px-checkbox-row">
                                <label class="px-check-pill">
                                    <input type="checkbox" name="protoxen_seo[robots][]" value="noindex" x-model="noindex" />
                                    <span>noindex</span>
                                </label>
                                <label class="px-check-pill">
                                    <input type="checkbox" name="protoxen_seo[robots][]" value="nofollow" x-model="nofollow" />
                                    <span>nofollow</span>
                                </label>
                                <label class="px-check-pill">
                                    <input type="checkbox" name="protoxen_seo[robots][]" value="noarchive" x-model="noarchive" />
                                    <span>noarchive</span>
                                </label>
                            </div>
                        </div>
                        <div class="px-field">
                            <label for="px_seo_canonical"><?php esc_html_e('Canonical URL Override', 'protoxen-seo'); ?></label>
                            <input id="px_seo_canonical" type="url" name="protoxen_seo[canonical]" x-model="canonical" :placeholder="permalink" />
                        </div>
                    </div>
                    <div class="px-seo-fields">
                        <div class="px-field">
                            <label><?php esc_html_e('Schema Type Override', 'protoxen-seo'); ?></label>
                            <input type="hidden" name="protoxen_seo[schema_type]" x-model="schema_type" />
                            <div class="px-dropdown" x-data="pxDropdown([{value:'',label:'Automatic (Default)'},{value:'Article',label:'Article'},{value:'BlogPosting',label:'BlogPosting'},{value:'NewsArticle',label:'NewsArticle'},{value:'WebPage',label:'WebPage'}], '')" x-modelable="value" x-model="schema_type" @click.outside="open = false" @keydown.escape.window="open = false">
                                <button type="button" class="px-dropdown-trigger" :class="open ? 'is-open' : ''" @click="open = !open" :aria-expanded="open">
                                    <span x-text="selectedLabel()"></span>
                                    <svg class="px-dropdown-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                                <div class="px-dropdown-menu" x-show="open" x-transition style="display:none;">
                                    <template x-for="opt in options" :key="opt.value">
                                        <button type="button" class="px-dropdown-item" :class="String(value) === String(opt.value) ? 'is-selected' : ''" @click="choose(opt.value)">
                                            <span x-text="opt.label"></span>
                                            <svg class="px-dropdown-check" x-show="String(value) === String(opt.value)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div class="px-field">
                            <label><?php esc_html_e('Content Priority', 'protoxen-seo'); ?></label>
                            <label class="px-check-pill">
                                <input type="checkbox" name="protoxen_seo[cornerstone]" value="1" x-model="cornerstone" />
                                <span><?php esc_html_e('Mark as Cornerstone / Pillar Content', 'protoxen-seo'); ?></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 4: Link Suggestions -->
            <div x-show="tab === 'links'" class="px-seo-panel" style="display:none;">
                <p class="px-hint" style="margin-top:0;"><?php esc_html_e('Suggested internal pages & products to link to from this content:', 'protoxen-seo'); ?></p>
                <div x-show="loadingLinks" class="px-muted"><?php esc_html_e('Scanning related content...', 'protoxen-seo'); ?></div>
                <div x-show="!loadingLinks && suggestions.length === 0" class="px-muted"><?php esc_html_e('No strong keyword matches found yet. Add a title or focus keyword to get suggestions.', 'protoxen-seo'); ?></div>
                <div class="px-suggestions-list" x-show="!loadingLinks && suggestions.length > 0">
                    <template x-for="item in suggestions" :key="item.id">
                        <div class="px-suggestion-row">
                            <div>
                                <strong x-text="item.title"></strong>
                                <span class="px-badge" x-text="item.post_type" style="margin-left:6px;"></span>
                                <div class="px-mono px-muted" x-text="item.url"></div>
                            </div>
                            <button type="button" class="px-btn-secondary" @click="copyUrl(item.url, $event.currentTarget)"><?php esc_html_e('Copy URL', 'protoxen-seo'); ?></button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
        <?php
    }

    public function save(int $post_id, \WP_Post $post): void
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_NAME])), self::NONCE_ACTION)) {
            return;
        }
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        if (!isset($_POST['protoxen_seo']) || !is_array($_POST['protoxen_seo'])) {
            return;
        }

        $data = wp_unslash($_POST['protoxen_seo']);

        Meta::set_post($post_id, 'title', sanitize_text_field((string) ($data['title'] ?? '')));
        Meta::set_post($post_id, 'description', sanitize_textarea_field((string) ($data['description'] ?? '')));
        Meta::set_post($post_id, 'focus_keyword', sanitize_text_field((string) ($data['focus_keyword'] ?? '')));
        Meta::set_post($post_id, 'canonical', esc_url_raw((string) ($data['canonical'] ?? '')));
        Meta::set_post($post_id, 'og_title', sanitize_text_field((string) ($data['og_title'] ?? '')));
        Meta::set_post($post_id, 'og_description', sanitize_textarea_field((string) ($data['og_description'] ?? '')));
        Meta::set_post($post_id, 'og_image', esc_url_raw((string) ($data['og_image'] ?? '')));
        Meta::set_post($post_id, 'schema_type', sanitize_text_field((string) ($data['schema_type'] ?? '')));
        Meta::set_post($post_id, 'cornerstone', !empty($data['cornerstone']) ? '1' : '');

        $allowed_robots = ['noindex', 'nofollow', 'noarchive'];
        $robots = [];
        if (isset($data['robots']) && is_array($data['robots'])) {
            foreach ($data['robots'] as $r) {
                $r = sanitize_key((string) $r);
                if (in_array($r, $allowed_robots, true)) {
                    $robots[] = $r;
                }
            }
        }
        Meta::set_post($post_id, 'robots', array_values(array_unique($robots)));
    }
}
