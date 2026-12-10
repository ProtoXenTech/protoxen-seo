<?php
defined('ABSPATH') || exit;
?>
<div class="px-seo-root px-seo-wrap" x-data="pxSeoApp()" x-init="init()">
    <!-- Top Header -->
    <header class="px-topbar">
        <div class="px-brand">
            <div class="px-logo">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            </div>
            <div>
                <h1><?php esc_html_e('ProtoXen SEO', 'protoxen-seo'); ?></h1>
                <span class="px-version" x-text="'v' + version"></span>
            </div>
        </div>

        <div class="px-topbar-actions">
            <div class="px-search-box">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" x-model="search" placeholder="<?php esc_attr_e('Filter settings...', 'protoxen-seo'); ?>" />
            </div>

            <button
                type="button"
                class="px-btn-primary"
                @click="save()"
                :disabled="saving || loading"
            >
                <span x-show="!saving"><?php esc_html_e('Save Changes', 'protoxen-seo'); ?></span>
                <span x-show="saving" style="display:none;"><?php esc_html_e('Saving...', 'protoxen-seo'); ?></span>
            </button>
        </div>
    </header>

    <!-- Toast Notification -->
    <div x-show="toast.show" x-transition class="px-toast" :class="toast.type === 'error' ? 'is-error' : 'is-success'" style="display:none;">
        <span x-text="toast.message"></span>
    </div>

    <div class="px-shell">
        <!-- Left Navigation -->
        <nav class="px-nav">
            <button type="button" @click="section = 'overview'" :class="section === 'overview' ? 'is-active' : ''" class="px-nav-item">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                <span><?php esc_html_e('Overview & Modules', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="section = 'general'" :class="section === 'general' ? 'is-active' : ''" class="px-nav-item">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20M2 12h20"/></svg>
                <span><?php esc_html_e('Site & Knowledge Graph', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="section = 'titles'" :class="section === 'titles' ? 'is-active' : ''" class="px-nav-item">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M4 7V4h16v3M9 20h6M12 4v16"/></svg>
                <span><?php esc_html_e('Titles & Meta', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="section = 'social'" :class="section === 'social' ? 'is-active' : ''" class="px-nav-item">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/></svg>
                <span><?php esc_html_e('Social & OpenGraph', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="section = 'sitemap'" :class="section === 'sitemap' ? 'is-active' : ''" class="px-nav-item">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                <span><?php esc_html_e('XML Sitemaps', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="section = 'woocommerce'" :class="section === 'woocommerce' ? 'is-active' : ''" class="px-nav-item" x-show="health.woocommerce">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                <span><?php esc_html_e('WooCommerce SEO', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="section = 'tools'" :class="section === 'tools' ? 'is-active' : ''" class="px-nav-item">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span><?php esc_html_e('Tools & Migration', 'protoxen-seo'); ?></span>
            </button>
        </nav>

        <!-- Main Content -->
        <main class="px-main" x-show="!loading">
            <!-- Overview & Modules -->
            <section x-show="section === 'overview' || search.length > 0" class="px-section">
                <div class="px-stats-grid">
                    <div class="px-stat-card">
                        <div class="px-stat-label"><?php esc_html_e('Search Visibility', 'protoxen-seo'); ?></div>
                        <div class="px-stat-val" x-text="health.search_visible ? 'Indexable' : 'Discouraged'"></div>
                    </div>
                    <div class="px-stat-card">
                        <div class="px-stat-label"><?php esc_html_e('Published Posts', 'protoxen-seo'); ?></div>
                        <div class="px-stat-val tabular-nums" x-text="health.published_posts"></div>
                    </div>
                    <div class="px-stat-card">
                        <div class="px-stat-label"><?php esc_html_e('Published Pages', 'protoxen-seo'); ?></div>
                        <div class="px-stat-val tabular-nums" x-text="health.published_pages"></div>
                    </div>
                    <div class="px-stat-card" x-show="health.woocommerce">
                        <div class="px-stat-label"><?php esc_html_e('Published Products', 'protoxen-seo'); ?></div>
                        <div class="px-stat-val tabular-nums" x-text="health.published_prods"></div>
                    </div>
                </div>

                <h2 class="px-section-title"><?php esc_html_e('Core Modules', 'protoxen-seo'); ?></h2>
                <div class="px-modules-grid">
                    <label class="px-module-card">
                        <div>
                            <h3><?php esc_html_e('XML Sitemaps', 'protoxen-seo'); ?></h3>
                            <p><?php esc_html_e('Clean standard XML sitemaps for posts, pages, products, and categories.', 'protoxen-seo'); ?></p>
                        </div>
                        <input type="checkbox" x-model="settings.modules.sitemap" />
                    </label>
                    <label class="px-module-card">
                        <div>
                            <h3><?php esc_html_e('Schema (JSON-LD)', 'protoxen-seo'); ?></h3>
                            <p><?php esc_html_e('Structured @graph data for Organization, WebSite, Breadcrumbs, and Articles.', 'protoxen-seo'); ?></p>
                        </div>
                        <input type="checkbox" x-model="settings.modules.schema" />
                    </label>
                    <label class="px-module-card">
                        <div>
                            <h3><?php esc_html_e('OpenGraph & X Cards', 'protoxen-seo'); ?></h3>
                            <p><?php esc_html_e('Social sharing metadata with automatic featured & fallback image resolution.', 'protoxen-seo'); ?></p>
                        </div>
                        <input type="checkbox" x-model="settings.modules.opengraph" />
                    </label>
                    <label class="px-module-card">
                        <div>
                            <h3><?php esc_html_e('WooCommerce SEO', 'protoxen-seo'); ?></h3>
                            <p><?php esc_html_e('Product/Offer schema, Brand/GTIN fields, and filtered shop URL noindex.', 'protoxen-seo'); ?></p>
                        </div>
                        <input type="checkbox" x-model="settings.modules.woocommerce" />
                    </label>
                    <label class="px-module-card">
                        <div>
                            <h3><?php esc_html_e('LLMS.txt', 'protoxen-seo'); ?></h3>
                            <p><?php esc_html_e('Serve /llms.txt to guide AI search engines to your key pages and categories.', 'protoxen-seo'); ?></p>
                        </div>
                        <input type="checkbox" x-model="settings.modules.llms_txt" />
                    </label>
                </div>
            </section>

            <!-- General & Knowledge Graph -->
            <section x-show="section === 'general' || search.length > 0" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('Site & Knowledge Graph', 'protoxen-seo'); ?></h2>
                <div class="px-card px-form-grid">
                    <div class="px-field">
                        <label><?php esc_html_e('Title Separator', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.general.separator" maxlength="5" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Knowledge Graph Type', 'protoxen-seo'); ?></label>
                        <select x-model="settings.general.knowledge_type">
                            <option value="organization">Organization / Store</option>
                            <option value="person">Person</option>
                        </select>
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Organization / Brand Name', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.general.org_name" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Legal Name', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.general.org_legal_name" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Logo URL', 'protoxen-seo'); ?></label>
                        <input type="url" x-model="settings.general.org_logo" placeholder="https://..." />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Support Phone', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.general.org_phone" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('City / Locality', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.general.org_locality" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Country Code (ISO-2)', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.general.org_country" placeholder="US, GB, BD..." maxlength="4" />
                    </div>
                    <div class="px-field px-col-span-2">
                        <label><?php esc_html_e('Custom robots.txt Rules (Appended)', 'protoxen-seo'); ?></label>
                        <textarea rows="3" x-model="settings.general.robots_txt_extra" placeholder="Disallow: /private/"></textarea>
                    </div>
                    <div class="px-field px-col-span-2">
                        <label><?php esc_html_e('llms.txt Summary Intro', 'protoxen-seo'); ?></label>
                        <textarea rows="2" x-model="settings.general.llms_txt_intro" placeholder="Brief summary of your site for AI crawlers..."></textarea>
                    </div>
                </div>
            </section>

            <!-- Titles & Meta -->
            <section x-show="section === 'titles' || search.length > 0" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('Titles & Meta Templates', 'protoxen-seo'); ?></h2>
                <p class="px-hint"><?php esc_html_e('Available tokens: %title%, %sitename%, %sitedesc%, %sep%, %term%, %excerpt%, %wc_price%, %wc_brand%, %currentyear%', 'protoxen-seo'); ?></p>
                <div class="px-card px-form-grid">
                    <div class="px-field">
                        <label><?php esc_html_e('Homepage Title', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.titles.home_title" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Homepage Description', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.titles.home_description" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Post Title Template', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.titles.post_title" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Page Title Template', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.titles.page_title" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Product Title Template', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.titles.product_title" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Product Category Title Template', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.titles.product_cat_title" />
                    </div>
                </div>

                <div class="px-card px-toggles-list" style="margin-top:16px;">
                    <label class="px-toggle-row">
                        <span><?php esc_html_e('Noindex empty category & taxonomy archives', 'protoxen-seo'); ?></span>
                        <input type="checkbox" x-model="settings.titles.noindex_empty_archives" />
                    </label>
                    <label class="px-toggle-row">
                        <span><?php esc_html_e('Noindex internal search results pages', 'protoxen-seo'); ?></span>
                        <input type="checkbox" x-model="settings.titles.noindex_search" />
                    </label>
                    <label class="px-toggle-row">
                        <span><?php esc_html_e('Noindex date archives', 'protoxen-seo'); ?></span>
                        <input type="checkbox" x-model="settings.titles.noindex_date" />
                    </label>
                </div>
            </section>

            <!-- Social & OpenGraph -->
            <section x-show="section === 'social' || search.length > 0" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('Social & OpenGraph', 'protoxen-seo'); ?></h2>
                <div class="px-card px-form-grid">
                    <div class="px-field px-col-span-2">
                        <label><?php esc_html_e('Default OpenGraph Image URL (Fallback)', 'protoxen-seo'); ?></label>
                        <input type="url" x-model="settings.social.default_og_image" placeholder="https://..." />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('X / Twitter Card Type', 'protoxen-seo'); ?></label>
                        <select x-model="settings.social.twitter_card_type">
                            <option value="summary_large_image">Summary Large Image</option>
                            <option value="summary">Summary</option>
                        </select>
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('X / Twitter @handle', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.social.twitter_site" placeholder="@brand" />
                    </div>
                </div>
            </section>

            <!-- XML Sitemaps -->
            <section x-show="section === 'sitemap' || search.length > 0" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('XML Sitemaps', 'protoxen-seo'); ?></h2>
                <div class="px-card px-form-grid">
                    <div class="px-field">
                        <label><?php esc_html_e('Sitemap Index URL', 'protoxen-seo'); ?></label>
                        <div class="px-inline-link">
                            <a :href="health.sitemap_url" target="_blank" x-text="health.sitemap_url"></a>
                        </div>
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('URLs Per Sitemap Page', 'protoxen-seo'); ?></label>
                        <input type="number" min="100" max="5000" x-model.number="settings.sitemap.items_per_page" />
                    </div>
                    <label class="px-toggle-row px-col-span-2">
                        <span><?php esc_html_e('Include featured <image:image> tags in sitemaps', 'protoxen-seo'); ?></span>
                        <input type="checkbox" x-model="settings.sitemap.include_images" />
                    </label>
                </div>
            </section>

            <!-- WooCommerce SEO -->
            <section x-show="(section === 'woocommerce' || search.length > 0) && health.woocommerce" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('WooCommerce SEO & Merchant Schema', 'protoxen-seo'); ?></h2>
                <div class="px-card px-form-grid">
                    <div class="px-field">
                        <label><?php esc_html_e('Default Product Brand Fallback', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.woocommerce.default_brand" placeholder="Store Brand Name" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Return Window (Days, 0 = disabled)', 'protoxen-seo'); ?></label>
                        <input type="number" min="0" x-model.number="settings.woocommerce.return_policy_days" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Return Country (ISO-2)', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.woocommerce.return_country" placeholder="US, GB, BD..." maxlength="4" />
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('Return Policy URL', 'protoxen-seo'); ?></label>
                        <input type="url" x-model="settings.woocommerce.return_policy_url" placeholder="https://..." />
                    </div>
                    <label class="px-toggle-row px-col-span-2">
                        <span><?php esc_html_e('Include OfferShippingDetails from active WooCommerce Flat-Rate Zones', 'protoxen-seo'); ?></span>
                        <input type="checkbox" x-model="settings.woocommerce.include_shipping" />
                    </label>
                </div>
            </section>

            <!-- Tools & Migration -->
            <section x-show="section === 'tools' || search.length > 0" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('Tools & Rank Math Migration', 'protoxen-seo'); ?></h2>
                <div class="px-card px-tools-list">
                    <div class="px-tool-row">
                        <div>
                            <h3><?php esc_html_e('Import Rank Math SEO Metadata', 'protoxen-seo'); ?></h3>
                            <p><?php esc_html_e('Safely copies SEO titles, descriptions, canonicals, focus keywords, and robots directives from Rank Math to ProtoXen SEO.', 'protoxen-seo'); ?></p>
                        </div>
                        <button type="button" class="px-btn-secondary" @click="migrate()" :disabled="migrating">
                            <span x-show="!migrating"><?php esc_html_e('Run Migration', 'protoxen-seo'); ?></span>
                            <span x-show="migrating" style="display:none;"><?php esc_html_e('Migrating...', 'protoxen-seo'); ?></span>
                        </button>
                    </div>
                    <div class="px-tool-row">
                        <div>
                            <h3><?php esc_html_e('Flush Sitemap Cache & Rewrite Rules', 'protoxen-seo'); ?></h3>
                            <p><?php esc_html_e('Regenerates XML sitemap transients and flushes WordPress permalink rules.', 'protoxen-seo'); ?></p>
                        </div>
                        <button type="button" class="px-btn-secondary" @click="flushSitemap()">
                            <?php esc_html_e('Flush Now', 'protoxen-seo'); ?>
                        </button>
                    </div>
                </div>
            </section>
        </main>
    </div>
</div>
