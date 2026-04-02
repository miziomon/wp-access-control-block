# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Comandi principali

```bash
npm install          # Installa le dipendenze (da eseguire al primo clone)
npm run start        # Build in watch mode con source maps (sviluppo)
npm run build        # Build di produzione (minificata, senza source maps)
npm run lint:js      # Lint JavaScript/JSX in src/js/
npm run lint:css     # Lint SCSS in src/scss/
```

> Il build usa `@wordpress/scripts` con webpack personalizzato (`webpack.config.js`).
> La cartella `build/` è committata nel repository e **deve essere aggiornata** prima di ogni commit che modifica file in `src/`.

## Architettura generale

Il plugin è un WordPress block filter plugin (non registra blocchi propri): aggiunge attributi di visibilità a **tutti** i blocchi nativi Gutenberg tramite i filtri JavaScript di WordPress, e li applica server-side tramite il filtro PHP `render_block`.

### Layer PHP (`includes/`)

| File | Classe | Responsabilità |
|------|--------|----------------|
| [includes/BlockFilter.php](includes/BlockFilter.php) | `WACB_Block_Filter` | Filtro `render_block` — controllo visibilità server-side |
| [includes/EditorAssets.php](includes/EditorAssets.php) | `WACB_Editor_Assets` | Enqueue JS + CSS solo in editor (hook `enqueue_block_editor_assets`) |
| [includes/Settings.php](includes/Settings.php) | `WACB_Settings` | Pagina Impostazioni → Settings API, opzione `wacb_settings` |

Le tre classi vengono istanziate e registrate in `wacb_init()` (hook `plugins_loaded`) nel file principale [wp-access-control-block.php](wp-access-control-block.php).

### Layer JavaScript (`src/js/`)

| File | Responsabilità |
|------|----------------|
| [src/js/editor.jsx](src/js/editor.jsx) | Entry point — registra 3 filtri Gutenberg |
| [src/js/components/VisibilityControls.jsx](src/js/components/VisibilityControls.jsx) | Pannello Inspector Sidebar per il singolo blocco |
| [src/js/components/VisibilityIndicator.jsx](src/js/components/VisibilityIndicator.jsx) | Wrapper visuale (bordo colorato + badge) nell'editor |
| [src/js/hooks/useVisibilityOptions.js](src/js/hooks/useVisibilityOptions.js) | Hook con le opzioni del dropdown di visibilità |

I tre filtri Gutenberg registrati in `editor.jsx`:
1. `blocks.registerBlockType` → aggiunge gli attributi `wacbVisibility`, `wacbShowTeaser`, `wacbTeaserMessage` a ogni blocco
2. `editor.BlockEdit` → HOC che inietta `<VisibilityControls>` nell'Inspector Sidebar
3. `editor.BlockListBlock` → HOC che wrappa i blocchi condizionali con `<VisibilityIndicator>`

### Layer SCSS (`src/scss/`)

Entry point: `src/scss/editor.scss` — compila in `build/editor-style.css`.
Usa BEM. I file parziali sono `_variables.scss`, `_indicator.scss` (bordo/badge editor), `_teaser.scss` (messaggio frontend).

## Attributi dei blocchi

| Attributo | Tipo | Valori |
|-----------|------|--------|
| `wacbVisibility` | `string` | `'all'` (default), `'logged_in'`, `'logged_out'` |
| `wacbShowTeaser` | `boolean` | `false` (default) |
| `wacbTeaserMessage` | `string` | Testo/HTML del teaser per-blocco |

## Gerarchia teaser (BlockFilter.php)

1. Messaggio per-blocco (`wacbTeaserMessage`) — se `wacbShowTeaser` è `true` e il campo non è vuoto
2. Messaggio globale (`wacb_settings.default_teaser_message`) — se `enable_default_teaser` è `true`
3. Rimozione silenziosa (nessun output)

Il placeholder `{login_url}` viene sostituito con `wp_login_url( get_permalink() )` in `wrap_teaser()`.

## Hook per sviluppatori

- `wacb_should_render` (filter) — sovrascrive la logica di visibilità per un blocco
- `wacb_restricted_content` (filter) — personalizza l'HTML mostrato al posto del blocco nascosto
- `wacb_block_hidden` (action) — eseguita ogni volta che un blocco viene nascosto

## Costanti PHP

| Costante | Valore |
|----------|--------|
| `WACB_VERSION` | Versione del plugin |
| `WACB_PLUGIN_DIR` | Path assoluto alla cartella (con slash finale) |
| `WACB_PLUGIN_URL` | URL base del plugin (con slash finale) |

## Note importanti

- **Sicurezza**: la visibilità è applicata **esclusivamente server-side** tramite `render_block`. Non usare mai CSS/JS per nascondere contenuto.
- **Caching**: il plugin non è compatibile con page caching che non separa la cache per stato di login.
- **REST API**: in v1.0.0 il filtro `render_block` non si applica alle risposte REST — limitazione nota.
- **Build committato**: la cartella `build/` è inclusa nel repository (standard per plugin WordPress.org). Ricordarsi di eseguire `npm run build` prima di committare modifiche ai sorgenti.
- **Traduzioni PHP**: text domain `wp-access-control-block`, cartella `languages/`. Le traduzioni JS usano `wp_set_script_translations()` con lo stesso text domain.
- **PHP minimo**: 8.1 (si usa `match`, `mixed` type hint, named arguments).
