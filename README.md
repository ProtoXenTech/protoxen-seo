![ProtoXen SEO Banner](assets/brand/banner-1544x500.png)

# ProtoXen SEO

Lightweight, modern, and modular WordPress & WooCommerce SEO plugin with zero bloat.

## Phase 1 Features
- **Meta & Titles**: Configurable title/description variable engine (`%title%`, `%sitename%`, `%sep%`, `%term%`, `%excerpt%`, `%wc_price%`, `%wc_brand%`, etc.), unified `robots`, canonicals, and pagination links.
- **OpenGraph & X Cards**: Automatic image fallback chain (custom OG image -> featured image -> category thumbnail -> default OG image) plus WooCommerce `product:*` tags.
- **JSON-LD `@graph`**: `Organization`/`OnlineStore`, `WebSite` + `SearchAction`, `WebPage`, `BreadcrumbList`, `Article`, `ItemList`, and rich WooCommerce `Product`/`Offer` (`brand`, `gtin`, `sku`, `hasMerchantReturnPolicy`, `OfferShippingDetails`).
- **Clean XML Sitemaps**: `/sitemap_index.xml` and `/{type}-sitemap.xml` with `<image:image>` support, transient caching, and no deprecated XSLT stylesheets.
- **Technical Files**: Virtual `robots.txt` rules and `/llms.txt` for AI crawlers.
- **Modern Admin UI & Editor Metabox**: Alpine.js-powered SPA settings (`wp-admin/admin.php?page=protoxen-seo`) and live Desktop/Mobile SERP & Social Card previews.
- **Rank Math Migration**: Run `wp protoxen-seo migrate` (or use **Tools & Migration** in the admin UI).

## Extension Filters
- `protoxen_seo/frontend/title`
- `protoxen_seo/frontend/description`
- `protoxen_seo/frontend/robots`
- `protoxen_seo/frontend/canonical`
- `protoxen_seo/opengraph/image`
- `protoxen_seo/schema/graph`
- `protoxen_seo/schema/product_entity`
- `protoxen_seo/robots_txt`
- `protoxen_seo/llms_txt`
