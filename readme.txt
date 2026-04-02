=== WP Access Control Block ===
Contributors: mauriziopelizzone
Tags: gutenberg, blocks, visibility, access control, login
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Control the visibility of any Gutenberg block based on user login status.

== Description ==

WP Access Control Block adds per-block visibility control to all native Gutenberg blocks. From the block's Inspector Sidebar, you can decide whether a block should be visible to everyone, only to logged-in users, or only to anonymous visitors.

Content filtering happens **server-side in PHP** — hidden content is never present in the HTML source, ensuring true security (not just CSS hiding).

**Features:**

* Per-block visibility: "Visible to everyone", "Logged-in only", "Anonymous only"
* Visual indicators in the editor: colored left border + text badge
* Per-block teaser message (shown instead of hidden content)
* Global default teaser in Settings → Block Access Control
* Works with Group, Columns, and Column blocks as containers
* Developer hooks: `wacb_should_render`, `wacb_restricted_content`, `wacb_block_hidden`
* Full i18n support
* No database tables, no external PHP dependencies

== Installation ==

1. Upload the `wp-access-control-block` folder to `/wp-content/plugins/`
2. Activate the plugin through the **Plugins** menu in WordPress
3. Open any post or page in the block editor and select a block
4. Open the **"Controllo Accesso"** panel in the Inspector Sidebar (right panel, above "Advanced")

== Frequently Asked Questions ==

= Does this work with page caching? =

Page caching can serve the same HTML to both logged-in and anonymous users. Configure your caching plugin to vary the cache by login status, or exclude pages with conditional blocks from the cache.

= Is the hidden content secure? =

Yes. Content is filtered server-side via `render_block`. Hidden blocks are never present in the HTML response — you can verify this with "View Source" in your browser.

= What happens if I deactivate the plugin? =

All blocks become visible again immediately. No content is lost. Reactivating the plugin restores all visibility settings.

= Does this work with the Group block? =

Yes. Setting visibility on a Group block hides all nested content automatically. This is the recommended pattern for hiding entire sections.

= Does this work with the REST API? =

Not in v1.0.0. The `render_block` filter does not apply to REST API responses. This is a known limitation planned for a future version.

= How does the teaser message priority work? =

Priority order: 1) per-block custom message (if toggle is on and message is not empty), 2) global default message (if enabled in Settings), 3) silent removal (no output).

== Screenshots ==

1. Inspector Sidebar with the "Controllo Accesso" panel
2. Editor view with visual indicators on restricted blocks
3. Settings page (Settings → Block Access Control)

== Changelog ==

= 1.0.0 =
* Initial release
* Per-block visibility control for all native Gutenberg blocks
* Visual editor indicators (colored border + badge)
* Per-block and global teaser messages
* Server-side rendering filter for secure content hiding
* Developer hooks: wacb_should_render, wacb_restricted_content, wacb_block_hidden
* Full i18n support

== Upgrade Notice ==

= 1.0.0 =
Initial release.
