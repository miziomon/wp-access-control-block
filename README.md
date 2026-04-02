# WP Access Control Block

![Version](https://img.shields.io/badge/version-1.0.0-blue)
![License](https://img.shields.io/badge/license-GPLv2%2B-green)
![PHP](https://img.shields.io/badge/PHP-%3E%3D8.1-purple)
![WordPress](https://img.shields.io/badge/WordPress-%3E%3D6.0-blue)
![Node](https://img.shields.io/badge/Node-%3E%3D18-brightgreen)

Control the visibility of any native Gutenberg block based on user login status. Show or hide blocks for logged-in users, anonymous visitors, or everyone — directly from the block's Inspector Sidebar, without shortcodes or complex membership plugins.

---

## Features

- **Per-block visibility control** — choose "Visible to everyone", "Logged-in only", or "Anonymous only" for any native block
- **Visual indicators in the editor** — colored left border + text badge so you can see at a glance which blocks are restricted
- **Per-block teaser message** — optionally show a custom message instead of the hidden block
- **Global default teaser** — configure a fallback message in Settings → Block Access Control
- **Teaser hierarchy**: block-level message > global default > silent removal
- **Server-side rendering only** — content is never present in the HTML source (no CSS/JS hide tricks)
- **Works with container blocks** — set visibility on a Group or Columns block to hide all nested content at once
- **Developer hooks** — three hooks for extending visibility logic, customizing teaser output, or logging
- **Full i18n support** — all strings translatable, including JavaScript via `wp_set_script_translations`
- **No database tables** — uses only block attributes and WordPress options

---

## Screenshots

> *(Screenshots will be added after the first stable release)*

1. Inspector Sidebar with the "Controllo Accesso" panel open
2. Editor view showing visual indicators (colored border + badge) on restricted blocks
3. Settings page (Settings → Block Access Control)
4. Frontend: teaser message shown to anonymous visitors

---

## Installation

### From WordPress.org (recommended)

1. Go to **Plugins → Add New** in your WordPress admin
2. Search for "WP Access Control Block"
3. Click **Install Now**, then **Activate**

### Manual installation

1. Download the latest ZIP from the [Releases](../../releases) page
2. Go to **Plugins → Add New → Upload Plugin**
3. Upload the ZIP and click **Install Now**, then **Activate**

---

## Usage

### Basic usage

1. Open any post or page in the WordPress block editor
2. Select any block
3. In the **Inspector Sidebar** (right panel), scroll down and open the **"Controllo Accesso"** panel
4. Choose a visibility mode from the dropdown:
   - **Visibile a tutti** — default, block is always shown
   - **Solo utenti loggati** — block is hidden from non-authenticated visitors
   - **Solo visitatori anonimi** — block is hidden from logged-in users

### Teaser messages

When a block is hidden, you can show a teaser message instead:

1. Set visibility to anything other than "Visible to everyone"
2. Toggle **"Mostra messaggio teaser"**
3. Optionally enter a custom message in the **"Messaggio teaser"** field
4. Use `{login_url}` as a placeholder for the WordPress login URL

If the per-block message is empty, the plugin falls back to the **global default teaser** configured in **Settings → Block Access Control**.

### Hiding entire sections

Use a **Group block** (`core/group`) as a container:

1. Add a Group block
2. Place all content you want to restrict inside it
3. Set the visibility on the **Group block** (not on individual inner blocks)
4. All nested content is automatically hidden with the container

This works the same way with Columns (`core/columns`) and Column (`core/column`) blocks.

### Global settings

Go to **Settings → Block Access Control** to configure:

- **Enable default teaser** — if checked, blocks hidden without a per-block teaser will show the default message
- **Default teaser message** — the fallback message (HTML allowed, use `{login_url}` for the login link)

---

## Development

### Requirements

- Node.js >= 18
- npm >= 9

### Setup

```bash
git clone https://github.com/mauriziopelizzone/wp-access-control-block.git
cd wp-access-control-block
npm install
```

### Commands

| Command | Description |
|---------|-------------|
| `npm run start` | Development mode with watch + source maps |
| `npm run build` | Production build (minified, no source maps) |
| `npm run lint:js` | Lint JavaScript/JSX files |
| `npm run lint:css` | Lint SCSS files |

### Project structure

```
wp-access-control-block/
├── wp-access-control-block.php   # Plugin bootstrap
├── includes/
│   ├── BlockFilter.php           # render_block filter (server-side visibility)
│   ├── EditorAssets.php          # Editor asset enqueue
│   └── Settings.php              # Settings page (Settings API)
├── src/
│   ├── js/
│   │   ├── editor.jsx            # Editor entry point (registers 3 Gutenberg filters)
│   │   ├── components/
│   │   │   ├── VisibilityControls.jsx    # Inspector Sidebar panel
│   │   │   └── VisibilityIndicator.jsx  # Visual editor indicator
│   │   └── hooks/
│   │       └── useVisibilityOptions.js  # Dropdown options
│   └── scss/
│       ├── editor.scss           # SCSS entry point
│       ├── _variables.scss       # Colors and spacing
│       ├── _indicator.scss       # Editor visual indicator (BEM)
│       └── _teaser.scss          # Editor controls styles (BEM)
└── build/                        # Compiled output (committed to repo)
```

---

## FAQ

### Does this work with page caching?

Page caching plugins (WP Super Cache, W3 Total Cache, WP Rocket, etc.) can cause issues because they may serve the same cached HTML to both logged-in and anonymous users.

**Solution:** Configure your caching plugin to:
- Exclude pages that contain conditional blocks from the cache, **or**
- Vary the cache by login status (most caching plugins support this via a cookie check)

WP Rocket: enable **"Cache for logged-in WordPress users"** or use the **Cache exclusions** feature. W3 Total Cache: use **"Vary cache"** settings. If in doubt, add the page URL to the cache exclusion list.

### Is the hidden content secure?

Yes. Visibility filtering happens **exclusively server-side** in PHP via the `render_block` filter. Content that should be hidden is never included in the HTML response sent to the browser. You can verify this by viewing the page source (`Ctrl+U`) — the hidden block's HTML will not be present at all.

This is fundamentally different from CSS/JS-based hiding (e.g., `display:none`), where the content is still in the page source and can be accessed by anyone who reads the HTML.

### What happens if I deactivate the plugin?

All blocks become visible again immediately. No content is lost. The `wacbVisibility`, `wacbShowTeaser`, and `wacbTeaserMessage` attributes remain stored in the post content, but since the plugin is not active, they are simply ignored by Gutenberg.

Reactivating the plugin restores all visibility settings automatically.

### Does this work with the Group block?

Yes, and this is the **recommended pattern** for hiding sections. When you set visibility on a Group block (`core/group`), the entire group — including all nested blocks — is hidden as a unit. This is the natural behavior of `render_block`: if the container is not rendered, its children are never processed.

This works the same way with `core/columns` and `core/column`.

### Does this work with the REST API?

Not in v1.0.0. The `render_block` filter only applies to standard WordPress page rendering. REST API responses (`/wp-json/wp/v2/posts`) return raw block markup without applying `render_block`, so visibility restrictions are **not enforced** via the REST API.

**Workaround:** If you use the REST API to render page content, ensure your REST endpoint applies `render_block` filters or implement additional access control at the REST layer. This is a known limitation planned for a future version.

### How does the teaser message priority work?

The plugin uses this priority order (highest to lowest):

1. **Per-block message**: if "Mostra messaggio teaser" is enabled on the block **and** a custom message is entered → use it
2. **Global default message**: if "Abilita teaser predefinito" is checked in Settings **and** the global message is not empty → use it
3. **Silent removal**: the block is simply not rendered, no message is shown

---

## Hooks for developers

### Filter: `wacb_should_render`

Override the visibility logic for a specific block.

```php
/**
 * Example: show 'logged_in' blocks in preview mode regardless of login status.
 */
add_filter( 'wacb_should_render', function( $should_render, $block, $visibility ) {
    if ( 'logged_in' === $visibility && is_preview() ) {
        return true;
    }
    return $should_render;
}, 10, 3 );
```

### Filter: `wacb_restricted_content`

Customize the HTML shown instead of the hidden block.

```php
/**
 * Example: add a CSS class to the teaser wrapper based on visibility mode.
 */
add_filter( 'wacb_restricted_content', function( $teaser_html, $block, $visibility ) {
    if ( '' === $teaser_html ) {
        return $teaser_html;
    }
    // Add a modifier class based on visibility type.
    return str_replace(
        'class="wacb-teaser"',
        'class="wacb-teaser wacb-teaser--' . esc_attr( $visibility ) . '"',
        $teaser_html
    );
}, 10, 3 );
```

### Action: `wacb_block_hidden`

Fired every time a block is hidden. Useful for logging or analytics.

```php
/**
 * Example: log hidden blocks to the WordPress debug log.
 */
add_action( 'wacb_block_hidden', function( $block, $visibility ) {
    if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
        error_log( sprintf(
            '[WACB] Block hidden: %s | Visibility: %s | Post: %d',
            $block['blockName'] ?? 'unknown',
            $visibility,
            get_the_ID()
        ) );
    }
}, 10, 2 );
```

---

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

---

## Contributing

1. Fork the repository
2. Run `npm install` to install build dependencies
3. Run `npm run start` to start the development build with watch mode
4. Make your changes to the source files in `src/`
5. Run `npm run build` before committing to update the `build/` directory
6. Submit a pull request

Please follow [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/) for PHP and the `@wordpress/scripts` ESLint config for JavaScript.

---

## License

GPLv2 or later — see [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html)
