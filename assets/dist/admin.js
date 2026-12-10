document.addEventListener('alpine:init', () => {
    Alpine.data('pxSeoApp', () => ({
        section: 'overview',
        search: '',
        loading: true,
        saving: false,
        migrating: false,
        version: (window.ProtoXenSeoConfig && window.ProtoXenSeoConfig.version) || '1.0.0',
        settings: {
            modules: { sitemap: true, schema: true, opengraph: true, woocommerce: true, llms_txt: true },
            general: {},
            titles: {},
            social: {},
            sitemap: {},
            woocommerce: {},
        },
        health: {
            sitemap_url: '',
            published_posts: 0,
            published_pages: 0,
            published_prods: 0,
            search_visible: true,
            woocommerce: false,
        },
        toast: { show: false, type: 'success', message: '' },

        async init() {
            try {
                const res = await fetch(`${ProtoXenSeoConfig.restUrl}/settings`, {
                    headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce },
                });
                const data = await res.json();
                if (data.settings) {
                    this.settings = data.settings;
                }
                if (data.health) {
                    this.health = data.health;
                }
            } catch (e) {
                this.notify('Failed to load settings.', 'error');
            } finally {
                this.loading = false;
            }
        },

        async save() {
            this.saving = true;
            try {
                const res = await fetch(`${ProtoXenSeoConfig.restUrl}/settings`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': ProtoXenSeoConfig.nonce,
                    },
                    body: JSON.stringify(this.settings),
                });
                const data = await res.json();
                if (res.ok && data.saved) {
                    this.notify('Settings saved.', 'success');
                } else {
                    this.notify(data.message || 'Save failed.', 'error');
                }
            } catch (e) {
                this.notify('Network error while saving.', 'error');
            } finally {
                this.saving = false;
            }
        },

        async migrate() {
            this.migrating = true;
            try {
                const res = await fetch(`${ProtoXenSeoConfig.restUrl}/migrate`, {
                    method: 'POST',
                    headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce },
                });
                const data = await res.json();
                this.notify(
                    `Migrated ${data.post_meta_migrated || 0} post meta and ${data.term_meta_migrated || 0} term meta entries.`,
                    'success'
                );
            } catch (e) {
                this.notify('Migration failed.', 'error');
            } finally {
                this.migrating = false;
            }
        },

        async flushSitemap() {
            try {
                await fetch(`${ProtoXenSeoConfig.restUrl}/sitemap/flush`, {
                    method: 'POST',
                    headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce },
                });
                this.notify('Sitemap cache and rewrite rules flushed.', 'success');
            } catch (e) {
                this.notify('Flush failed.', 'error');
            }
        },

        notify(message, type = 'success') {
            this.toast = { show: true, type, message };
            setTimeout(() => { this.toast.show = false; }, 3200);
        },
    }));

    Alpine.data('pxSeoMetabox', (initial) => ({
        ...initial,
        displayTitle() {
            return this.title && this.title.trim() !== '' ? this.title : this.fallbackTitle;
        },
        previewImage() {
            return this.og_image && this.og_image.trim() !== '' ? this.og_image : this.thumbUrl;
        },
    }));
});
