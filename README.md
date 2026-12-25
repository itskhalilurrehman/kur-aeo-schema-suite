# KUR AEO & JSON-LD Schema Suite

A lightweight, WordPress Coding Standards (WPCS) compliant plugin that serves a dynamic `/llms.txt` Markdown endpoint and outputs clean `schema.org` JSON-LD structured data for Answer Engine Optimization (AEO).

## Key Features
- **Dynamic `/llms.txt` Endpoint:** Generates a clean, LLM-friendly Markdown index of your published pages and recent posts using native WordPress rewrite rules.
- **Clean JSON-LD `@graph` Output:** Injects `Organization`, `WebSite`, and `Article` structured data without external bloat.
- **Security & Performance First:**
  - Strict nonce verification (`wp_verify_nonce`) and capability checks (`current_user_can( 'manage_options' )`).
  - Complete input sanitization and output escaping (`esc_html`, `esc_attr`, `esc_textarea`, `wp_json_encode`).
  - Optimized queries using `no_found_rows => true` to avoid unnecessary `SQL_CALC_FOUND_ROWS` overhead.
- **Developer Extensibility:** Includes `kur_aeo_llms_txt_lines`, `kur_aeo_schema_graph`, `kur_aeo_llms_excluded_page_ids` and `kur_aeo_output_schema` filter hooks.
- **Private by Default:** Password-protected posts and pages, and the WooCommerce cart, checkout and account pages, are left out of `/llms.txt`.
- **No Duplicate Schema:** JSON-LD is paused while Yoast SEO, Rank Math, All in One SEO, SEOPress or The SEO Framework is active. Return `true` from `kur_aeo_output_schema` to override.

## Changelog
### 1.1.0
- Security: password-protected content no longer appears in `/llms.txt`.
- Fixed HTML entities and shortcodes in the output, the trailing-slash redirect, the disabled state (now a 404) and the duplicate settings notice.
- Added logo, social profile and article image schema.

## Installation
1. Upload the `kur-aeo-schema-suite` folder to `/wp-content/plugins/`.
2. Activate the plugin via **Plugins > Installed Plugins** in WordPress.
3. Visit **Settings > AEO & Schema** to configure your brand name and AI context summary.
4. Visit `https://yourdomain.com/llms.txt` to verify the live Markdown output.

## Requirements
- WordPress 6.2 or higher
- PHP 8.0 or higher

## Author
**Khalil Ur Rehman** — [khalilurrehman.com](https://khalilurrehman.com/)
