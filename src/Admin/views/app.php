<?php
defined('ABSPATH') || exit;
?>
<div class="px-seo-root px-seo-wrap" x-data="pxSeoApp()" x-init="init()">
    <!-- Obsidian Command Topbar -->
    <header class="px-topbar">
        <div class="px-brand">
            <img src="<?php echo esc_url(PROTOXEN_SEO_URL . 'assets/brand/logo-mark.svg'); ?>" alt="ProtoXen SEO" class="px-logo-img" width="34" height="34" />
            <div class="px-brand-meta">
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
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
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
            <button type="button" @click="openRedirects()" :class="section === 'redirects' ? 'is-active' : ''" class="px-nav-item" x-show="settings.modules.redirects">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M18 8L22 12L18 16"/><path d="M2 12H22"/></svg>
                <span><?php esc_html_e('Redirections', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="open404()" :class="section === 'monitor404' ? 'is-active' : ''" class="px-nav-item" x-show="settings.modules.monitor_404">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                <span><?php esc_html_e('404 Monitor', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="openIndexNow()" :class="section === 'indexnow' ? 'is-active' : ''" class="px-nav-item" x-show="settings.modules.indexnow">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                <span><?php esc_html_e('IndexNow', 'protoxen-seo'); ?></span>
            </button>
            <button type="button" @click="openOrphans()" :class="section === 'orphans' ? 'is-active' : ''" class="px-nav-item" x-show="settings.modules.link_assistant">
                <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                <span><?php esc_html_e('Links & Orphans', 'protoxen-seo'); ?></span>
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

        <!-- Skeleton Loader while fetching settings -->
        <main class="px-main" x-show="loading">
            <div class="px-skeleton-grid">
                <div class="px-skeleton-box"></div>
                <div class="px-skeleton-box"></div>
                <div class="px-skeleton-box"></div>
                <div class="px-skeleton-box"></div>
            </div>
            <div class="px-skeleton-cards">
                <div class="px-skeleton-card"></div>
                <div class="px-skeleton-card"></div>
                <div class="px-skeleton-card"></div>
                <div class="px-skeleton-card"></div>
                <div class="px-skeleton-card"></div>
                <div class="px-skeleton-card"></div>
            </div>
        </main>

        <!-- Main Content -->
        <main class="px-main" x-show="!loading" style="display:none;">
            <!-- Overview & Modules -->
            <section x-show="section === 'overview' || search.length > 0" class="px-section">
                <div class="px-stats-grid">
                    <div class="px-stat-card">
                        <div class="px-stat-icon" :class="health.search_visible ? 'is-ok' : 'is-warn'">
                            <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        </div>
                        <div>
                            <div class="px-stat-label"><?php esc_html_e('Search Visibility', 'protoxen-seo'); ?></div>
                            <div class="px-stat-val">
                                <span class="px-status-dot" :class="health.search_visible ? 'is-ok' : 'is-warn'"></span>
                                <span x-text="health.search_visible ? 'Indexable' : 'Discouraged'"></span>
                            </div>
                        </div>
                    </div>
                    <div class="px-stat-card">
                        <div class="px-stat-icon is-accent">
                            <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </div>
                        <div>
                            <div class="px-stat-label"><?php esc_html_e('Published Posts', 'protoxen-seo'); ?></div>
                            <div class="px-stat-val tabular-nums" x-text="health.published_posts"></div>
                        </div>
                    </div>
                    <div class="px-stat-card">
                        <div class="px-stat-icon">
                            <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/></svg>
                        </div>
                        <div>
                            <div class="px-stat-label"><?php esc_html_e('Published Pages', 'protoxen-seo'); ?></div>
                            <div class="px-stat-val tabular-nums" x-text="health.published_pages"></div>
                        </div>
                    </div>
                    <div class="px-stat-card" x-show="health.woocommerce">
                        <div class="px-stat-icon is-accent">
                            <svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        </div>
                        <div>
                            <div class="px-stat-label"><?php esc_html_e('Published Products', 'protoxen-seo'); ?></div>
                            <div class="px-stat-val tabular-nums" x-text="health.published_prods"></div>
                        </div>
                    </div>
                </div>

                <!-- Live Technical Endpoints Strip -->
                <div class="px-quick-strip">
                    <span class="px-quick-label"><?php esc_html_e('Live Discovery Endpoints', 'protoxen-seo'); ?></span>
                    <div class="px-quick-links">
                        <a :href="health.sitemap_url" target="_blank" class="px-endpoint-pill">
                            <span>/sitemap_index.xml</span>
                            <svg class="px-icon" style="width:12px;height:12px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                        </a>
                        <a :href="health.llms_url" target="_blank" class="px-endpoint-pill" x-show="settings.modules.llms_txt">
                            <span>/llms.txt</span>
                            <svg class="px-icon" style="width:12px;height:12px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                        </a>
                        <a :href="health.robots_url" target="_blank" class="px-endpoint-pill">
                            <span>/robots.txt</span>
                            <svg class="px-icon" style="width:12px;height:12px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                        </a>
                    </div>
                </div>

                <div class="px-section-head">
                    <h2 class="px-section-title"><?php esc_html_e('Core Modules', 'protoxen-seo'); ?></h2>
                </div>
                <div class="px-modules-grid">
                    <!-- Sitemaps -->
                    <div class="px-module-card" :class="settings.modules.sitemap ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('XML Sitemaps', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Clean standard XML sitemaps for posts, pages, products, and categories.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.sitemap" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.sitemap ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" @click="section = 'sitemap'"><?php esc_html_e('Configure →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- Schema -->
                    <div class="px-module-card" :class="settings.modules.schema ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m18 16 4-4-4-4M6 8l-4 4 4 4M14.5 4l-5 16"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('Schema (JSON-LD)', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Structured @graph data for Organization, WebSite, Breadcrumbs, and Articles.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.schema" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.schema ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" @click="section = 'general'"><?php esc_html_e('Knowledge Graph →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- OpenGraph -->
                    <div class="px-module-card" :class="settings.modules.opengraph ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('OpenGraph & X Cards', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Social sharing metadata with automatic featured & fallback image resolution.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.opengraph" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.opengraph ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" @click="section = 'social'"><?php esc_html_e('Configure →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- WooCommerce -->
                    <div class="px-module-card" :class="settings.modules.woocommerce ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('WooCommerce SEO', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Product/Offer schema, Brand/GTIN fields, and filtered shop URL noindex.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.woocommerce" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.woocommerce ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" x-show="health.woocommerce" @click="section = 'woocommerce'"><?php esc_html_e('Configure →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- Redirections -->
                    <div class="px-module-card" :class="settings.modules.redirects ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M18 8L22 12L18 16"/><path d="M2 12H22"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('Redirections', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('301/302/410 URL redirect manager with automatic slug-change protection.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.redirects" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.redirects ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" x-show="settings.modules.redirects" @click="openRedirects()"><?php esc_html_e('Manage Rules →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- 404 Monitor -->
                    <div class="px-module-card" :class="settings.modules.monitor_404 ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('404 Monitor', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Track broken URLs with bot/asset noise filtering and 1-click redirect creation.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.monitor_404" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.monitor_404 ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" x-show="settings.modules.monitor_404" @click="open404()"><?php esc_html_e('View Logs →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- IndexNow -->
                    <div class="px-module-card" :class="settings.modules.indexnow ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('IndexNow', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Instantly notify Bing, Yandex, and Naver when posts or products change.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.indexnow" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.indexnow ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" x-show="settings.modules.indexnow" @click="openIndexNow()"><?php esc_html_e('Submit URLs →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- Link Assistant -->
                    <div class="px-module-card" :class="settings.modules.link_assistant ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('Link Assistant', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Track internal/external links, detect orphan pages, and suggest internal links.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.link_assistant" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.link_assistant ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" x-show="settings.modules.link_assistant" @click="openOrphans()"><?php esc_html_e('Orphan Pages →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- Image SEO -->
                    <div class="px-module-card" :class="settings.modules.image_seo ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('Image SEO', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Dynamically populate missing image alt and title attributes from templates.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.image_seo" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.image_seo ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" @click="section = 'general'"><?php esc_html_e('Alt Template →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- LLMS.txt -->
                    <div class="px-module-card" :class="settings.modules.llms_txt ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2M20 14h2M15 13v2M9 13v2"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('LLMS.txt', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Serve /llms.txt to guide AI search engines to your key pages and categories.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.llms_txt" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.llms_txt ? 'Active' : 'Disabled'"></span>
                            <a :href="health.llms_url" target="_blank" class="px-mod-link" x-show="settings.modules.llms_txt"><?php esc_html_e('View /llms.txt →', 'protoxen-seo'); ?></a>
                        </div>
                    </div>

                    <!-- Breadcrumbs -->
                    <div class="px-module-card" :class="settings.modules.breadcrumbs ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="m9 18 6-6-6-6"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('Breadcrumbs', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Schema-synced [protoxen_seo_breadcrumbs] shortcode and template helper.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.breadcrumbs" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.breadcrumbs ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" @click="section = 'general'"><?php esc_html_e('Label →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>

                    <!-- Local SEO -->
                    <div class="px-module-card" :class="settings.modules.local_seo ? 'is-enabled' : ''">
                        <div class="px-module-top">
                            <div class="px-module-head">
                                <div class="px-mod-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></div>
                                <div>
                                    <h3><?php esc_html_e('Local SEO', 'protoxen-seo'); ?></h3>
                                    <p><?php esc_html_e('Emit LocalBusiness JSON-LD with street address, geo coordinates, and hours.', 'protoxen-seo'); ?></p>
                                </div>
                            </div>
                            <label class="px-switch"><input type="checkbox" x-model="settings.modules.local_seo" /><span class="px-switch-track"></span></label>
                        </div>
                        <div class="px-module-foot">
                            <span class="px-mod-state" x-text="settings.modules.local_seo ? 'Active' : 'Disabled'"></span>
                            <button type="button" class="px-mod-link" @click="section = 'general'"><?php esc_html_e('Address & Geo →', 'protoxen-seo'); ?></button>
                        </div>
                    </div>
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
                        <div class="px-dropdown" x-data="pxDropdown([{value:'organization',label:'Organization / Store'},{value:'person',label:'Person'}], 'organization')" x-modelable="value" x-model="settings.general.knowledge_type" @click.outside="open = false" @keydown.escape.window="open = false">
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
                    <div class="px-field" x-show="settings.modules.image_seo">
                        <label><?php esc_html_e('Image Alt Fallback Template', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.general.image_alt_template" placeholder="%title%" />
                    </div>
                    <div class="px-field" x-show="settings.modules.breadcrumbs">
                        <label><?php esc_html_e('Breadcrumb Home Label', 'protoxen-seo'); ?></label>
                        <input type="text" x-model="settings.general.breadcrumb_home" placeholder="Home" />
                    </div>
                    <template x-if="settings.modules.local_seo">
                        <div class="px-form-grid px-col-span-2" style="padding-top:12px;border-top:1px solid var(--px-border);">
                            <div class="px-field">
                                <label><?php esc_html_e('Local Business Type', 'protoxen-seo'); ?></label>
                                <input type="text" x-model="settings.general.local_business_type" placeholder="Store, LocalBusiness, BabyStore..." />
                            </div>
                            <div class="px-field">
                                <label><?php esc_html_e('Street Address', 'protoxen-seo'); ?></label>
                                <input type="text" x-model="settings.general.local_street" />
                            </div>
                            <div class="px-field">
                                <label><?php esc_html_e('Postal Code', 'protoxen-seo'); ?></label>
                                <input type="text" x-model="settings.general.local_postal_code" />
                            </div>
                            <div class="px-field">
                                <label><?php esc_html_e('Opening Hours (Schema format)', 'protoxen-seo'); ?></label>
                                <input type="text" x-model="settings.general.local_opening_hours" placeholder="Mo-Sa 10:00-20:00" />
                            </div>
                            <div class="px-field">
                                <label><?php esc_html_e('Latitude', 'protoxen-seo'); ?></label>
                                <input type="text" x-model="settings.general.local_lat" />
                            </div>
                            <div class="px-field">
                                <label><?php esc_html_e('Longitude', 'protoxen-seo'); ?></label>
                                <input type="text" x-model="settings.general.local_lng" />
                            </div>
                        </div>
                    </template>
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
                        <span class="px-switch"><input type="checkbox" x-model="settings.titles.noindex_empty_archives" /><span class="px-switch-track"></span></span>
                    </label>
                    <label class="px-toggle-row">
                        <span><?php esc_html_e('Noindex internal search results pages', 'protoxen-seo'); ?></span>
                        <span class="px-switch"><input type="checkbox" x-model="settings.titles.noindex_search" /><span class="px-switch-track"></span></span>
                    </label>
                    <label class="px-toggle-row">
                        <span><?php esc_html_e('Noindex date archives', 'protoxen-seo'); ?></span>
                        <span class="px-switch"><input type="checkbox" x-model="settings.titles.noindex_date" /><span class="px-switch-track"></span></span>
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
                        <div class="px-dropdown" x-data="pxDropdown([{value:'summary_large_image',label:'Summary Large Image'},{value:'summary',label:'Summary'}], 'summary_large_image')" x-modelable="value" x-model="settings.social.twitter_card_type" @click.outside="open = false" @keydown.escape.window="open = false">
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
                        <div>
                            <a :href="health.sitemap_url" target="_blank" class="px-endpoint-pill" x-text="health.sitemap_url"></a>
                        </div>
                    </div>
                    <div class="px-field">
                        <label><?php esc_html_e('URLs Per Sitemap Page', 'protoxen-seo'); ?></label>
                        <input type="number" min="100" max="5000" x-model.number="settings.sitemap.items_per_page" />
                    </div>
                    <label class="px-toggle-row px-col-span-2">
                        <span><?php esc_html_e('Include featured <image:image> tags in sitemaps', 'protoxen-seo'); ?></span>
                        <span class="px-switch"><input type="checkbox" x-model="settings.sitemap.include_images" /><span class="px-switch-track"></span></span>
                    </label>
                </div>
            </section>

            <!-- Redirections -->
            <section x-show="section === 'redirects'" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('Redirections Manager', 'protoxen-seo'); ?></h2>
                <div class="px-card" style="margin-bottom:16px;">
                    <div class="px-form-grid">
                        <div class="px-field">
                            <label><?php esc_html_e('Source Path', 'protoxen-seo'); ?></label>
                            <input type="text" x-model="redirectForm.source_url" placeholder="/old-page/" />
                        </div>
                        <div class="px-field">
                            <label><?php esc_html_e('Destination URL', 'protoxen-seo'); ?></label>
                            <input type="text" x-model="redirectForm.target_url" placeholder="/new-page/ or https://..." />
                        </div>
                        <div class="px-field">
                            <label><?php esc_html_e('Match Type', 'protoxen-seo'); ?></label>
                            <div class="px-dropdown" x-data="pxDropdown([{value:'exact',label:'Exact Match'},{value:'starts',label:'Starts With'},{value:'contains',label:'Contains'},{value:'regex',label:'Regex'}], 'exact')" x-modelable="value" x-model="redirectForm.match_type" @click.outside="open = false" @keydown.escape.window="open = false">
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
                            <label><?php esc_html_e('HTTP Status Code', 'protoxen-seo'); ?></label>
                            <div class="px-dropdown" x-data="pxDropdown([{value:301,label:'301 Permanent'},{value:302,label:'302 Temporary'},{value:307,label:'307 Temporary Redirect'},{value:410,label:'410 Content Deleted'},{value:451,label:'451 Legal'}], 301)" x-modelable="value" x-model="redirectForm.status_code" @click.outside="open = false" @keydown.escape.window="open = false">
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
                    </div>
                    <div style="display:flex;gap:8px;justify-content:flex-end;">
                        <button type="button" class="px-btn-secondary" x-show="redirectForm.id" @click="resetRedirectForm()"><?php esc_html_e('Cancel', 'protoxen-seo'); ?></button>
                        <button type="button" class="px-btn-primary" @click="saveRedirect()"><?php esc_html_e('Save Redirect', 'protoxen-seo'); ?></button>
                    </div>
                </div>

                <div class="px-card px-table-wrap">
                    <div class="px-empty-state" x-show="redirects.length === 0">
                        <div class="px-empty-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M18 8L22 12L18 16"/><path d="M2 12H22"/></svg></div>
                        <h4><?php esc_html_e('No custom redirects yet', 'protoxen-seo'); ?></h4>
                        <p><?php esc_html_e('Add a source path and destination above to create a 301/302 rule, or convert any 404 log entry with one click.', 'protoxen-seo'); ?></p>
                    </div>
                    <table class="px-table" x-show="redirects.length > 0">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Source', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Target', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Type', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Hits', 'protoxen-seo'); ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in redirects" :key="row.id">
                                <tr>
                                    <td class="px-mono" x-text="row.source_url"></td>
                                    <td class="px-mono" x-text="row.target_url || '—'"></td>
                                    <td><span class="px-badge" x-text="row.status_code + ' · ' + row.match_type"></span></td>
                                    <td class="tabular-nums" x-text="row.hits"></td>
                                    <td class="px-actions-cell">
                                        <button type="button" class="px-link-btn" @click="editRedirect(row)"><?php esc_html_e('Edit', 'protoxen-seo'); ?></button>
                                        <button type="button" class="px-link-btn is-danger" @click="deleteRedirect(row.id)"><?php esc_html_e('Delete', 'protoxen-seo'); ?></button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- 404 Monitor -->
            <section x-show="section === 'monitor404'" class="px-section" style="display:none;">
                <div class="px-section-head">
                    <h2 class="px-section-title"><?php esc_html_e('404 Monitor', 'protoxen-seo'); ?></h2>
                    <button type="button" class="px-btn-secondary" @click="clear404Logs()" x-show="logs404.length > 0"><?php esc_html_e('Clear All Logs', 'protoxen-seo'); ?></button>
                </div>
                <div class="px-card px-table-wrap">
                    <div class="px-empty-state" x-show="logs404.length === 0">
                        <div class="px-empty-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
                        <h4><?php esc_html_e('No 404 errors logged', 'protoxen-seo'); ?></h4>
                        <p><?php esc_html_e('Broken page visits will appear here automatically (static assets and scanner probes are filtered out).', 'protoxen-seo'); ?></p>
                    </div>
                    <table class="px-table" x-show="logs404.length > 0">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('URI', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Referrer', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Hits', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Last Seen', 'protoxen-seo'); ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in logs404" :key="row.id">
                                <tr>
                                    <td class="px-mono" x-text="row.uri"></td>
                                    <td class="px-muted" x-text="row.referrer || '—'"></td>
                                    <td class="tabular-nums" x-text="row.hits"></td>
                                    <td class="tabular-nums px-muted" x-text="row.last_accessed"></td>
                                    <td class="px-actions-cell">
                                        <button type="button" class="px-link-btn" @click="convert404(row)"><?php esc_html_e('Redirect', 'protoxen-seo'); ?></button>
                                        <button type="button" class="px-link-btn is-danger" @click="delete404(row.id)"><?php esc_html_e('Dismiss', 'protoxen-seo'); ?></button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- IndexNow -->
            <section x-show="section === 'indexnow'" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('IndexNow Instant Indexing', 'protoxen-seo'); ?></h2>
                <div class="px-card" style="margin-bottom:16px;">
                    <div class="px-field">
                        <label><?php esc_html_e('API Key & Verification File', 'protoxen-seo'); ?></label>
                        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                            <code class="px-code" x-text="indexnow.key"></code>
                            <a :href="indexnow.key_url" target="_blank" class="px-endpoint-pill" x-text="indexnow.key_url"></a>
                            <button type="button" class="px-btn-secondary" @click="regenerateIndexNowKey()"><?php esc_html_e('Regenerate Key', 'protoxen-seo'); ?></button>
                        </div>
                    </div>
                    <div class="px-field" style="margin-top:14px;">
                        <label><?php esc_html_e('Submit URLs Manually (one per line)', 'protoxen-seo'); ?></label>
                        <textarea rows="3" x-model="indexnowUrls" placeholder="https://example.com/product/sample/"></textarea>
                    </div>
                    <div style="display:flex;justify-content:flex-end;">
                        <button type="button" class="px-btn-primary" @click="submitIndexNow()" :disabled="submittingIndexNow">
                            <span x-show="!submittingIndexNow"><?php esc_html_e('Submit to IndexNow', 'protoxen-seo'); ?></span>
                            <span x-show="submittingIndexNow" style="display:none;"><?php esc_html_e('Submitting...', 'protoxen-seo'); ?></span>
                        </button>
                    </div>
                </div>

                <div class="px-card px-table-wrap">
                    <div class="px-empty-state" x-show="indexnow.log.length === 0">
                        <div class="px-empty-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/></svg></div>
                        <h4><?php esc_html_e('No IndexNow submissions yet', 'protoxen-seo'); ?></h4>
                        <p><?php esc_html_e('URLs are pinged automatically when you publish or update content, or you can submit URLs manually above.', 'protoxen-seo'); ?></p>
                    </div>
                    <table class="px-table" x-show="indexnow.log.length > 0">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Time (UTC)', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('URLs', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Status', 'protoxen-seo'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(entry, idx) in indexnow.log" :key="idx">
                                <tr>
                                    <td class="tabular-nums px-muted" x-text="entry.time"></td>
                                    <td class="px-mono" x-text="(entry.urls || []).join(', ')"></td>
                                    <td><span class="px-badge" x-text="entry.message"></span></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Links & Orphans -->
            <section x-show="section === 'orphans'" class="px-section" style="display:none;">
                <h2 class="px-section-title"><?php esc_html_e('Orphan Pages (0 Incoming Internal Links)', 'protoxen-seo'); ?></h2>
                <p class="px-hint"><?php esc_html_e('Published pages, posts, and products with no incoming internal links tracked yet. Link to these from related content to strengthen crawl equity.', 'protoxen-seo'); ?></p>
                <div class="px-card px-table-wrap">
                    <div class="px-empty-state" x-show="orphans.length === 0">
                        <div class="px-empty-icon"><svg class="px-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg></div>
                        <h4><?php esc_html_e('No orphan pages detected', 'protoxen-seo'); ?></h4>
                        <p><?php esc_html_e('All indexed pages have incoming internal links.', 'protoxen-seo'); ?></p>
                    </div>
                    <table class="px-table" x-show="orphans.length > 0">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Title', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Type', 'protoxen-seo'); ?></th>
                                <th><?php esc_html_e('Outbound', 'protoxen-seo'); ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="row in orphans" :key="row.id">
                                <tr>
                                    <td>
                                        <span x-text="row.title"></span>
                                        <span class="px-badge" x-show="row.cornerstone" style="margin-left:6px;">Pillar</span>
                                    </td>
                                    <td><span class="px-badge" x-text="row.post_type"></span></td>
                                    <td class="tabular-nums" x-text="row.outbound"></td>
                                    <td class="px-actions-cell">
                                        <a :href="row.edit_url" class="px-link-btn"><?php esc_html_e('Edit', 'protoxen-seo'); ?></a>
                                        <a :href="row.url" target="_blank" class="px-link-btn"><?php esc_html_e('View', 'protoxen-seo'); ?></a>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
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
                        <span class="px-switch"><input type="checkbox" x-model="settings.woocommerce.include_shipping" /><span class="px-switch-track"></span></span>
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
                            <p><?php esc_html_e('Safely copies SEO titles, descriptions, canonicals, focus keywords, redirects, 404 logs, and robots directives from Rank Math to ProtoXen SEO.', 'protoxen-seo'); ?></p>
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
