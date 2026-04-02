# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-04-02

### Added
- Block visibility control in Inspector Sidebar (above Advanced panel) for all native Gutenberg blocks
- Three visibility modes: all visitors (`all`), logged-in only (`logged_in`), anonymous only (`logged_out`)
- Per-block teaser message with toggle and custom text field
- Global default teaser message in **Settings → Block Access Control**
- Teaser message hierarchy: block-level > global default > none
- `{login_url}` placeholder in teaser messages, replaced with the WordPress login URL
- Visual indicators in the editor: colored left border + text badge (BEM methodology)
  - Orange border + "🔒 Solo loggati" for `logged_in` blocks
  - Blue border + "👁 Solo anonimi" for `logged_out` blocks
- Server-side rendering filter (`render_block`) for secure content hiding — content never appears in HTML source
- Support for Group/Columns/Column blocks as visibility containers (nested content hidden automatically)
- Developer hooks:
  - `wacb_should_render` filter — override visibility logic per block
  - `wacb_restricted_content` filter — customize teaser HTML output
  - `wacb_block_hidden` action — logging and analytics
- Full i18n support with `.pot` translation template
- Build system with `@wordpress/scripts` (JSX + SCSS compilation)
- Performance optimization: early return in `render_block` when visibility is `all`
- Uninstall cleanup: removes `wacb_settings` from `wp_options`
