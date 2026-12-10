document.addEventListener('alpine:init', () => {
    Alpine.data('pxSeoApp', () => ({
        section: 'overview',
        search: '',
        loading: true,
        saving: false,
        migrating: false,
        version: (window.ProtoXenSeoConfig && window.ProtoXenSeoConfig.version) || '1.0.0',
        settings: {
            modules: { sitemap: true, schema: true, opengraph: true, woocommerce: true, llms_txt: true, redirects: true, monitor_404: true, indexnow: true, link_assistant: true, image_seo: true, breadcrumbs: true, local_seo: false },
            general: {},
            titles: {},
            social: {},
            sitemap: {},
            woocommerce: {},
        },
        orphans: [],
        redirects: [],
        redirectForm: { id: 0, source_url: '', target_url: '', match_type: 'exact', status_code: 301, from_404_id: 0 },
        logs404: [],
        indexnow: { key: '', key_url: '', log: [] },
        indexnowUrls: '',
        submittingIndexNow: false,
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
                    `Migrated ${data.post_meta_migrated || 0} post meta, ${data.term_meta_migrated || 0} term meta, ${data.redirects_migrated || 0} redirects, and ${data.logs_404_migrated || 0} 404 logs.`,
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

        async openRedirects() {
            this.section = 'redirects';
            const res = await fetch(`${ProtoXenSeoConfig.restUrl}/redirects`, { headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce } });
            const data = await res.json();
            this.redirects = data.items || [];
        },

        resetRedirectForm() {
            this.redirectForm = { id: 0, source_url: '', target_url: '', match_type: 'exact', status_code: 301, from_404_id: 0 };
        },

        editRedirect(row) {
            this.redirectForm = { id: row.id, source_url: row.source_url, target_url: row.target_url, match_type: row.match_type, status_code: Number(row.status_code), from_404_id: 0 };
        },

        async saveRedirect() {
            const res = await fetch(`${ProtoXenSeoConfig.restUrl}/redirects`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': ProtoXenSeoConfig.nonce },
                body: JSON.stringify(this.redirectForm),
            });
            const data = await res.json();
            if (res.ok && data.saved) {
                this.notify('Redirect saved.', 'success');
                this.resetRedirectForm();
                this.openRedirects();
            } else {
                this.notify(data.message || 'Failed to save redirect.', 'error');
            }
        },

        async deleteRedirect(id) {
            await fetch(`${ProtoXenSeoConfig.restUrl}/redirects/${id}`, { method: 'DELETE', headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce } });
            this.redirects = this.redirects.filter(r => r.id !== id);
            this.notify('Redirect deleted.', 'success');
        },

        async open404() {
            this.section = 'monitor404';
            const res = await fetch(`${ProtoXenSeoConfig.restUrl}/404-logs`, { headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce } });
            const data = await res.json();
            this.logs404 = data.items || [];
        },

        convert404(row) {
            this.redirectForm = { id: 0, source_url: row.uri, target_url: '/', match_type: 'exact', status_code: 301, from_404_id: row.id };
            this.openRedirects();
        },

        async delete404(id) {
            await fetch(`${ProtoXenSeoConfig.restUrl}/404-logs/${id}`, { method: 'DELETE', headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce } });
            this.logs404 = this.logs404.filter(r => r.id !== id);
        },

        async clear404Logs() {
            await fetch(`${ProtoXenSeoConfig.restUrl}/404-logs`, { method: 'DELETE', headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce } });
            this.logs404 = [];
            this.notify('404 logs cleared.', 'success');
        },

        async openIndexNow() {
            this.section = 'indexnow';
            const res = await fetch(`${ProtoXenSeoConfig.restUrl}/indexnow`, { headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce } });
            const data = await res.json();
            this.indexnow = data;
        },

        async submitIndexNow() {
            this.submittingIndexNow = true;
            try {
                const res = await fetch(`${ProtoXenSeoConfig.restUrl}/indexnow`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': ProtoXenSeoConfig.nonce },
                    body: JSON.stringify({ urls: this.indexnowUrls }),
                });
                const data = await res.json();
                if (data.log) this.indexnow.log = data.log;
                this.notify(data.message || 'Submitted.', data.success ? 'success' : 'error');
                if (data.success) this.indexnowUrls = '';
            } finally {
                this.submittingIndexNow = false;
            }
        },

        async regenerateIndexNowKey() {
            const res = await fetch(`${ProtoXenSeoConfig.restUrl}/indexnow/regenerate`, { method: 'POST', headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce } });
            const data = await res.json();
            this.indexnow.key = data.key;
            this.indexnow.key_url = data.key_url;
            this.notify('IndexNow key regenerated.', 'success');
        },

        async openOrphans() {
            this.section = 'orphans';
            const res = await fetch(`${ProtoXenSeoConfig.restUrl}/links/orphans`, { headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce } });
            const data = await res.json();
            this.orphans = data.items || [];
        },

        notify(message, type = 'success') {
            this.toast = { show: true, type, message };
            setTimeout(() => { this.toast.show = false; }, 3200);
        },
    }));

    Alpine.data('pxDropdown', (options = [], initialValue = '') => ({
        open: false,
        value: initialValue,
        options,
        selectedLabel() {
            const found = this.options.find(o => String(o.value) === String(this.value));
            return found ? found.label : (this.options[0] ? this.options[0].label : 'Select...');
        },
        choose(val) {
            this.value = val;
            this.open = false;
        },
    }));

    Alpine.data('pxSeoMetabox', (initial) => ({
        ...initial,
        displayTitle() {
            return this.title && this.title.trim() !== '' ? this.title : this.fallbackTitle;
        },
        seoScore() {
            let score = 0;
            const t = this.displayTitle();
            if (t.length >= 25 && t.length <= 60) score++;
            if (this.description.length >= 70 && this.description.length <= 160) score++;
            if (this.wordCount >= 300) score++;
            if (this.hasHeadings) score++;
            if (this.focus_kw.trim().length > 0 && t.toLowerCase().includes(this.focus_kw.trim().toLowerCase())) score++;
            return score;
        },
        previewImage() {
            return this.og_image && this.og_image.trim() !== '' ? this.og_image : this.thumbUrl;
        },
        async loadSuggestions() {
            this.tab = 'links';
            if (this.suggestions.length > 0 || !this.postId) return;
            this.loadingLinks = true;
            try {
                const res = await fetch(`${ProtoXenSeoConfig.restUrl}/links/suggestions?post_id=${this.postId}`, {
                    headers: { 'X-WP-Nonce': ProtoXenSeoConfig.nonce },
                });
                const data = await res.json();
                this.suggestions = data.items || [];
            } finally {
                this.loadingLinks = false;
            }
        },
        copyUrl(url, btn) {
            navigator.clipboard.writeText(url);
            const orig = btn.textContent;
            btn.textContent = 'Copied';
            setTimeout(() => { btn.textContent = orig; }, 1500);
        },
    }));
});
