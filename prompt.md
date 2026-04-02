# WP Access Control Block

### https://github.com/miziomon/wp-access-control-block

## Contesto e obiettivo

Sviluppa un plugin WordPress chiamato **"WP Access Control Block"** che aggiunge a **tutti i blocchi Gutenberg nativi** la possibilità di controllare la visibilità in base allo stato di autenticazione dell'utente.

Il plugin permette all'autore di decidere, blocco per blocco, se il contenuto deve essere visibile a tutti, solo agli utenti loggati, oppure solo ai visitatori anonimi (non loggati). Opzionalmente, per ogni singolo blocco è possibile configurare un messaggio teaser personalizzato mostrato al posto del contenuto nascosto. Questo consente di creare pagine con contenuto misto — pubblico e riservato — senza duplicare pagine, usare shortcode, o installare plugin di membership complessi.

---

## Requisiti tecnici di base

- **PHP:** >= 8.1 (usa typed properties, union types, match expression dove appropriato)
- **WordPress:** >= 6.0 (i filtri Gutenberg `blocks.registerBlockType` e `editor.BlockEdit` sono stabili da questa versione)
- **Node.js:** >= 18 (per il build process con `@wordpress/scripts`)
- **Licenza:** GPLv2 or later
- **Text Domain:** `wp-access-control-block`
- **Prefisso funzioni/hook:** `wacb_`
- **Nessuna dipendenza PHP esterna:** il plugin deve funzionare standalone lato server
- **Nessuna custom table:** usa solo gli attributi nativi dei blocchi Gutenberg e le opzioni WordPress
- **I commenti nel codice PHP e JS/JSX devono essere in italiano** per ogni funzione e per ogni passaggio logico delicato o non ovvio

---

## Build system e tooling

### Approccio: `@wordpress/scripts`

Il progetto usa **`@wordpress/scripts`** come build tool. Questo è il tool ufficiale di WordPress che wrappa webpack con una configurazione pre-ottimizzata per lo sviluppo di blocchi e plugin Gutenberg.

Vantaggi:
- Supporto JSX nativo
- Compilazione SCSS → CSS automatica
- Generazione automatica del file `.asset.php` con dipendenze e versione (hash) per l'enqueue
- Estrazione automatica delle dipendenze `@wordpress/*`
- Compatibilità garantita con l'ecosistema Gutenberg

### `package.json`

```json
{
  "name": "wp-access-control-block",
  "version": "1.0.0",
  "description": "Control the visibility of any Gutenberg block based on user login status.",
  "author": "TUOUSER",
  "license": "GPL-2.0-or-later",
  "scripts": {
    "build": "wp-scripts build",
    "start": "wp-scripts start",
    "lint:js": "wp-scripts lint-js src/js",
    "lint:css": "wp-scripts lint-style src/scss"
  },
  "devDependencies": {
    "@wordpress/scripts": "^28.0.0"
  }
}
```

### `webpack.config.js`

Estendi la configurazione di default di `@wordpress/scripts` per gestire i due entry point (JS editor e SCSS editor):

```javascript
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const path = require( 'path' );

module.exports = {
    ...defaultConfig,
    entry: {
        'editor': path.resolve( __dirname, 'src/js/editor.jsx' ),
        'editor-style': path.resolve( __dirname, 'src/scss/editor.scss' ),
    },
    output: {
        path: path.resolve( __dirname, 'build' ),
        filename: '[name].js',
    },
};
```

### Comandi

| Comando | Uso |
|---------|-----|
| `npm run start` | Sviluppo con watch e source map |
| `npm run build` | Build di produzione (minificato, senza source map) |

---

## Architettura del plugin

### Struttura file

```
wp-access-control-block/
├── wp-access-control-block.php       # File principale del plugin (bootstrap)
├── readme.txt                         # Readme per WordPress.org (formato standard)
├── README.md                          # Readme per GitHub (in inglese)
├── CHANGELOG.md                       # Changelog (formato Keep a Changelog)
├── .gitignore                         # Git ignore
├── package.json                       # Dipendenze npm e script
├── webpack.config.js                  # Configurazione webpack custom
├── languages/
│   └── wp-access-control-block.pot    # Template di traduzione
├── includes/
│   ├── BlockFilter.php                # Classe PHP — filtro render_block
│   ├── EditorAssets.php               # Classe PHP — enqueue degli asset editor
│   └── Settings.php                   # Classe PHP — pagina impostazioni (defaults teaser)
├── src/                               # Sorgenti (NON distribuiti, usati dal build)
│   ├── js/
│   │   ├── editor.jsx                 # Entry point JS — registra filtri Gutenberg
│   │   ├── components/
│   │   │   ├── VisibilityControls.jsx # Componente pannello controllo visibilità
│   │   │   └── VisibilityIndicator.jsx# Componente indicatore visuale nel block list
│   │   └── hooks/
│   │       └── useVisibilityOptions.js# Hook custom per le opzioni del dropdown
│   └── scss/
│       ├── editor.scss                # Entry point SCSS
│       ├── _variables.scss            # Variabili (colori, spacing)
│       ├── _indicator.scss            # Stili indicatore visuale (BEM)
│       └── _teaser.scss               # Stili campo teaser nell'editor (BEM)
├── build/                             # Output del build (generato da npm run build)
│   ├── editor.js                      # JS compilato
│   ├── editor.asset.php               # Dipendenze e versione (generato automaticamente)
│   ├── editor-style.css               # CSS compilato
│   └── editor-style.asset.php         # Asset info per il CSS
└── uninstall.php                      # Pulizia alla disinstallazione
```

**Nota importante:** la cartella `build/` viene committata nel repo (è necessaria per la distribuzione e per WordPress.org). La cartella `node_modules/` invece NO.

### File principale del plugin (`wp-access-control-block.php`)

```php
<?php
/**
 * Plugin Name:       WP Access Control Block
 * Plugin URI:        https://github.com/TUOUSER/wp-access-control-block
 * Description:       Control the visibility of any Gutenberg block based on user login status. Show or hide blocks for logged-in users, anonymous visitors, or everyone.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            TUOUSER
 * Author URI:        https://TUODOMINIO
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-access-control-block
 * Domain Path:       /languages
 */
```

Il file principale deve:
- Definire le costanti del plugin (`WACB_VERSION`, `WACB_PLUGIN_DIR`, `WACB_PLUGIN_URL`)
- Caricare le classi da `includes/` con `require_once`
- Inizializzare le classi sugli hook appropriati
- Caricare il text domain per le traduzioni

---

## Funzionalità core

### 1. Attributi di visibilità sui blocchi

Aggiungi attributi custom a **tutti i blocchi** registrati in Gutenberg usando il filtro JavaScript `blocks.registerBlockType`.

Gli attributi aggiunti sono:

| Attributo | Tipo | Default | Descrizione |
|-----------|------|---------|-------------|
| `wacbVisibility` | `string` | `'all'` | Modalità di visibilità del blocco |
| `wacbShowTeaser` | `boolean` | `false` | Se mostrare un messaggio teaser al posto del blocco nascosto |
| `wacbTeaserMessage` | `string` | `''` | Messaggio teaser personalizzato per questo specifico blocco (se vuoto, usa il default globale dalle impostazioni) |

Valori possibili di `wacbVisibility`:

| Valore | Significato |
|--------|-------------|
| `all` | Visibile a tutti (default — comportamento normale) |
| `logged_in` | Visibile solo agli utenti autenticati |
| `logged_out` | Visibile solo ai visitatori anonimi (non loggati) |

Il valore di default **deve** essere `all` in modo che tutti i blocchi esistenti continuino a funzionare normalmente senza alcuna modifica.

### 2. Controlli nell'Inspector Sidebar — sezione sopra "Advanced"

I controlli di visibilità devono apparire nell'Inspector Sidebar (pannello destro dell'editor) come sezione **posizionata immediatamente sopra il pannello "Advanced"** (Avanzate).

**Implementazione tecnica:** usa il filtro `editor.BlockEdit` con `createHigherOrderComponent`. Renderizza i controlli dentro `<InspectorControls>` (senza prop `group`) wrappati in un `<PanelBody>`. In Gutenberg, i `<PanelBody>` renderizzati dentro `<InspectorControls>` senza attributo `group` appaiono naturalmente prima del pannello "Advanced", che è esattamente la posizione desiderata.

**NON usare `<InspectorAdvancedControls>`** — quello posiziona i controlli *dentro* il pannello Advanced, non sopra di esso.

**Struttura del pannello:**

```
┌─────────────────────────────────┐
│ [Altre impostazioni del blocco] │
├─────────────────────────────────┤
│ ▼ Controllo Accesso             │  ← PanelBody (inizialmente chiuso)
│                                 │
│   Visibilità:                   │
│   ┌─────────────────────────┐   │
│   │ Visibile a tutti      ▼ │   │  ← SelectControl
│   └─────────────────────────┘   │
│                                 │
│   ☐ Mostra messaggio teaser     │  ← ToggleControl (solo se visibilità ≠ 'all')
│                                 │
│   Messaggio teaser:             │  ← TextareaControl (solo se toggle è attivo)
│   ┌─────────────────────────┐   │
│   │ Effettua il login per   │   │
│   │ vedere questo contenuto │   │
│   └─────────────────────────┘   │
│   ℹ️ Lascia vuoto per usare    │  ← Testo di aiuto
│     il messaggio predefinito    │
│                                 │
├─────────────────────────────────┤
│ ▶ Advanced                      │  ← Pannello nativo WordPress
└─────────────────────────────────┘
```

**Logica di visibilità condizionale dei controlli:**
- Il `SelectControl` per la visibilità è sempre visibile
- Il `ToggleControl` "Mostra messaggio teaser" appare solo quando la visibilità è diversa da `all`
- Il `TextareaControl` per il messaggio personalizzato appare solo quando il toggle teaser è attivo
- Un testo helper sotto il textarea indica: "Lascia vuoto per usare il messaggio predefinito dalle impostazioni. Puoi usare {login_url} per inserire il link al login."

### 3. Indicatore visuale nell'editor

Quando un blocco ha una visibilità diversa da `all`, deve essere visivamente distinguibile nell'editor:

- Usa il filtro `editor.BlockListBlock` con `createHigherOrderComponent` per wrappare il blocco con un elemento contenitore dotato di classe CSS BEM
- Il wrapper deve avere:
  - Un bordo sinistro colorato (arancione per `logged_in`, blu per `logged_out`)
  - Un piccolo **badge testuale** in overlay nell'angolo in alto a destra che indica lo stato (es. "🔒 Solo loggati", "👁 Solo anonimi")
- Lo stile deve essere discreto e non interferire con il layout del blocco
- Le classi CSS seguono la convenzione BEM (vedi sezione SCSS)

### 4. Filtraggio server-side (CRITICO per la sicurezza)

**Il filtraggio della visibilità DEVE avvenire esclusivamente in PHP, lato server, tramite il filtro `render_block`.**

Non deve MAI essere implementato con CSS (`display:none`) o JavaScript frontend — altrimenti il contenuto riservato sarebbe visibile nel sorgente HTML della pagina.

La logica nel filtro `render_block`:

```
Per ogni blocco renderizzato:
  1. Leggi l'attributo wacbVisibility (default: 'all')
  2. Se il valore è 'all' → renderizza normalmente (early return)
  3. Determina se il blocco deve essere visibile (logica + filtro wacb_should_render)
  4. Se il blocco NON deve essere visibile:
     a. Esegui do_action('wacb_block_hidden', ...)
     b. Determina il teaser da mostrare:
        - Se wacbShowTeaser è true E wacbTeaserMessage non è vuoto → usa quello
        - Se wacbShowTeaser è true E wacbTeaserMessage è vuoto → usa il default globale (opzione wacb_default_teaser)
        - Se wacbShowTeaser è false → controlla se nelle impostazioni globali il teaser è abilitato di default
        - Applica il filtro wacb_restricted_content al risultato
     c. Ritorna il teaser HTML (wrappato in div.wacb-teaser) oppure stringa vuota
  5. Se il blocco DEVE essere visibile → renderizza normalmente
```

**Gerarchia del teaser (dal più specifico al più generico):**
1. Messaggio personalizzato del blocco (`wacbTeaserMessage`) — se presente e `wacbShowTeaser` è true
2. Messaggio predefinito globale (opzione `wacb_default_teaser` dalla pagina impostazioni) — se il teaser è abilitato
3. Nessun messaggio — il blocco viene semplicemente rimosso

Il messaggio teaser supporta il placeholder `{login_url}` che viene sostituito con `wp_login_url( get_permalink() )`.

Il teaser viene wrappato in: `<div class="wacb-teaser">...</div>`

**Supporto blocco Gruppo:** quando la visibilità è impostata su un blocco di tipo `core/group`, `core/columns`, o `core/column`, tutto il contenuto annidato viene automaticamente nascosto insieme al blocco contenitore. Questo è il comportamento naturale di `render_block` (il contenitore non renderizza, quindi i figli non appaiono) — non serve logica aggiuntiva, ma **documentalo esplicitamente** nel README e nei commenti del codice come pattern consigliato.

### 5. Pagina impostazioni globali

Nella pagina **Impostazioni → Controllo Accesso Blocchi** (sottomenu di "Impostazioni"):

- **Checkbox "Abilita teaser predefinito"**: se attiva, i blocchi nascosti che NON hanno un teaser personalizzato e NON hanno `wacbShowTeaser` attivo mostreranno comunque il messaggio predefinito (default: disattivata)
- **Textarea "Messaggio teaser predefinito"**: il messaggio mostrato quando il teaser è abilitato globalmente ma il blocco non ha un messaggio personalizzato. Valore di default suggerito: `Questo contenuto è riservato agli utenti registrati. <a href="{login_url}">Accedi</a> per visualizzarlo.`
- Usa la Settings API di WordPress (`register_setting`, `add_settings_section`, `add_settings_field`)

Questa pagina serve come configurazione di fallback. Il controllo fine rimane a livello di singolo blocco nell'editor.

### 6. Hook per sviluppatori

Fornisci i seguenti hook per permettere estensioni da parte di sviluppatori terzi:

#### Filtro: `wacb_should_render`

```php
/**
 * Filtra la decisione di renderizzare un blocco.
 *
 * Permette a sviluppatori terzi di sovrascrivere la logica di visibilità.
 * Ritorna true per mostrare il blocco, false per nasconderlo.
 *
 * @param bool   $should_render Se il blocco dovrebbe essere renderizzato.
 * @param array  $block         I dati del blocco (nome, attributi, innerBlocks).
 * @param string $visibility    Il valore di wacbVisibility ('all', 'logged_in', 'logged_out').
 */
apply_filters( 'wacb_should_render', $should_render, $block, $visibility );
```

#### Filtro: `wacb_restricted_content`

```php
/**
 * Filtra il contenuto mostrato al posto di un blocco nascosto.
 *
 * Permette di personalizzare il messaggio teaser per blocco o contesto.
 * Ritorna stringa vuota per non mostrare nulla.
 *
 * @param string $teaser_html   L'HTML del messaggio teaser (o stringa vuota).
 * @param array  $block         I dati del blocco nascosto.
 * @param string $visibility    Il valore di wacbVisibility.
 */
apply_filters( 'wacb_restricted_content', $teaser_html, $block, $visibility );
```

#### Azione: `wacb_block_hidden`

```php
/**
 * Azione eseguita ogni volta che un blocco viene nascosto.
 *
 * Utile per logging, analytics, o integrazioni esterne.
 *
 * @param array  $block      I dati del blocco nascosto.
 * @param string $visibility Il valore di wacbVisibility.
 */
do_action( 'wacb_block_hidden', $block, $visibility );
```

### 7. Internazionalizzazione (i18n)

- Carica il text domain con `load_plugin_textdomain()` sull'hook `init`
- **Tutte** le stringhe visibili all'utente (PHP e JSX) devono essere wrappate in funzioni di traduzione:
  - PHP: `__()`, `_e()`, `esc_html__()`, `esc_attr__()`
  - JSX: usa `import { __ } from '@wordpress/i18n';`
- Imposta le traduzioni JS con `wp_set_script_translations()` nell'enqueue
- Genera il file `.pot` nella cartella `languages/`

---

## Asset JSX per l'editor

### Entry point (`src/js/editor.jsx`)

Il file entry point deve:
1. Importare i componenti `VisibilityControls` e `VisibilityIndicator`
2. Registrare il filtro `blocks.registerBlockType` per aggiungere gli attributi
3. Registrare il filtro `editor.BlockEdit` per iniettare il pannello di controllo
4. Registrare il filtro `editor.BlockListBlock` per l'indicatore visuale

### Pattern JSX da seguire

```jsx
/**
 * Entry point dell'editor — registra i filtri Gutenberg
 * per aggiungere il controllo di visibilità a tutti i blocchi.
 */
import { addFilter } from '@wordpress/hooks';
import { createHigherOrderComponent } from '@wordpress/compose';
import { __ } from '@wordpress/i18n';

// Componenti del plugin
import VisibilityControls from './components/VisibilityControls';
import VisibilityIndicator from './components/VisibilityIndicator';

/**
 * Aggiunge gli attributi di visibilità a tutti i blocchi registrati.
 * Questo filtro viene eseguito per ogni tipo di blocco al momento della registrazione.
 */
function addVisibilityAttributes( settings ) {
    // ... aggiunta attributi wacbVisibility, wacbShowTeaser, wacbTeaserMessage
    return settings;
}

addFilter(
    'blocks.registerBlockType',
    'wacb/add-visibility-attributes',
    addVisibilityAttributes
);

// ... registrazione degli altri filtri
```

`@wordpress/scripts` gestisce automaticamente l'estrazione delle dipendenze `@wordpress/*` nel file `.asset.php` generato durante il build. Non serve dichiararle manualmente nell'enqueue.

### Componente `VisibilityControls.jsx`

Questo componente renderizza i controlli nel pannello Inspector:

```jsx
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl, TextareaControl } from '@wordpress/components';

/**
 * Componente che renderizza i controlli di visibilità nell'Inspector Sidebar.
 * Si posiziona sopra il pannello "Advanced" grazie a InspectorControls senza prop group.
 */
const VisibilityControls = ( { attributes, setAttributes } ) => {
    const { wacbVisibility, wacbShowTeaser, wacbTeaserMessage } = attributes;

    return (
        <InspectorControls>
            <PanelBody
                title={ __( 'Controllo Accesso', 'wp-access-control-block' ) }
                initialOpen={ false }
            >
                { /* SelectControl per la visibilità — sempre visibile */ }
                { /* ToggleControl per il teaser — solo se visibilità ≠ 'all' */ }
                { /* TextareaControl per il messaggio — solo se toggle attivo */ }
            </PanelBody>
        </InspectorControls>
    );
};

export default VisibilityControls;
```

### Componente `VisibilityIndicator.jsx`

Questo componente wrappa il blocco nell'editor con l'indicatore visuale:

```jsx
/**
 * Componente che aggiunge l'indicatore visuale (bordo + badge)
 * ai blocchi con visibilità condizionale nell'editor.
 * Usa classi BEM per lo styling.
 */
const VisibilityIndicator = ( { children, visibility } ) => {
    // Se la visibilità è 'all', renderizza il blocco senza wrapper
    if ( visibility === 'all' ) {
        return children;
    }

    const modifierClass = `wacb-indicator--${ visibility.replace( '_', '-' ) }`;
    const badgeText = visibility === 'logged_in'
        ? __( '🔒 Solo loggati', 'wp-access-control-block' )
        : __( '👁 Solo anonimi', 'wp-access-control-block' );

    return (
        <div className={ `wacb-indicator ${ modifierClass }` }>
            <span className="wacb-indicator__badge">{ badgeText }</span>
            { children }
        </div>
    );
};

export default VisibilityIndicator;
```

### Enqueue degli asset compilati

```php
/**
 * Registra e carica gli asset dell'editor generati dal build.
 * Il file .asset.php contiene dipendenze e versione generati automaticamente.
 */
public function enqueue_editor_assets(): void {
    // Percorso al file di asset generato dal build
    $asset_file = WACB_PLUGIN_DIR . 'build/editor.asset.php';

    if ( ! file_exists( $asset_file ) ) {
        return;
    }

    // Carica dipendenze e hash versione dal file generato
    $asset = require $asset_file;

    wp_enqueue_script(
        'wacb-editor',
        WACB_PLUGIN_URL . 'build/editor.js',
        $asset['dependencies'],
        $asset['version'],
        true
    );

    // Abilita le traduzioni per il file JS compilato
    wp_set_script_translations(
        'wacb-editor',
        'wp-access-control-block',
        WACB_PLUGIN_DIR . 'languages'
    );

    // CSS dell'editor (indicatori visuali)
    $style_asset_file = WACB_PLUGIN_DIR . 'build/editor-style.asset.php';
    $style_asset = file_exists( $style_asset_file )
        ? require $style_asset_file
        : [ 'version' => WACB_VERSION ];

    wp_enqueue_style(
        'wacb-editor-style',
        WACB_PLUGIN_URL . 'build/editor-style.css',
        array(),
        $style_asset['version']
    );
}
```

Hook: `enqueue_block_editor_assets` — gli asset devono essere caricati **solo nel contesto dell'editor**, mai nel frontend.

---

## SCSS con metodologia BEM

### Convenzione di naming

Il blocco BEM radice è `.wacb`. Tutti gli stili del plugin seguono questa convenzione:

```
.wacb-indicator                      → Block: wrapper dell'indicatore nell'editor
.wacb-indicator--logged-in           → Modifier: variante per "solo loggati"
.wacb-indicator--logged-out          → Modifier: variante per "solo anonimi"
.wacb-indicator__badge               → Element: badge testuale overlay
.wacb-teaser                         → Block: wrapper del messaggio teaser (frontend)
.wacb-teaser__message                → Element: testo del messaggio
.wacb-teaser__login-link             → Element: link al login
.wacb-controls                       → Block: wrapper dei controlli nell'editor
.wacb-controls__select               → Element: dropdown visibilità
.wacb-controls__toggle               → Element: toggle teaser
.wacb-controls__textarea             → Element: campo messaggio personalizzato
.wacb-controls__help                 → Element: testo di aiuto
```

### File SCSS

#### `src/scss/_variables.scss`

```scss
// Colori per gli indicatori di visibilità
$wacb-color-logged-in: #e67e22;      // Arancione — contenuto per utenti loggati
$wacb-color-logged-out: #3498db;     // Blu — contenuto per visitatori anonimi
$wacb-color-badge-bg: rgba(0, 0, 0, 0.7);
$wacb-color-badge-text: #ffffff;

// Spacing
$wacb-indicator-border-width: 3px;
$wacb-badge-padding: 2px 8px;
$wacb-badge-font-size: 11px;
$wacb-badge-border-radius: 3px;
```

#### `src/scss/_indicator.scss`

```scss
// Indicatore visuale nell'editor — mostra bordo e badge
// sui blocchi con visibilità condizionale
.wacb-indicator {
    position: relative;
    transition: border-color 0.2s ease;

    // Modificatore: contenuto riservato agli utenti loggati
    &--logged-in {
        border-left: $wacb-indicator-border-width solid $wacb-color-logged-in;
    }

    // Modificatore: contenuto visibile solo ai visitatori anonimi
    &--logged-out {
        border-left: $wacb-indicator-border-width solid $wacb-color-logged-out;
    }

    // Badge testuale sovrapposto al blocco
    &__badge {
        position: absolute;
        top: -2px;
        right: -2px;
        background: $wacb-color-badge-bg;
        color: $wacb-color-badge-text;
        padding: $wacb-badge-padding;
        font-size: $wacb-badge-font-size;
        line-height: 1;
        border-radius: $wacb-badge-border-radius;
        z-index: 1;
        pointer-events: none;
        white-space: nowrap;
    }
}
```

#### `src/scss/_teaser.scss`

```scss
// Stili per il campo teaser personalizzato nell'inspector dell'editor
.wacb-controls {

    &__textarea {
        width: 100%;
        min-height: 80px;
        margin-top: 8px;
    }

    &__help {
        font-size: 12px;
        color: #757575;
        margin-top: 4px;
        font-style: italic;
    }
}
```

#### `src/scss/editor.scss` (entry point)

```scss
// Entry point SCSS — importa tutti i partial
@import 'variables';
@import 'indicator';
@import 'teaser';
```

---

## Best practice WordPress da seguire

### Sicurezza
- Sanitizza tutti gli input con `sanitize_text_field()`, `wp_kses_post()` dove appropriato
- Escape tutti gli output con `esc_html()`, `esc_attr()`, `wp_kses_post()`
- Usa i nonce per i form delle impostazioni (la Settings API li gestisce automaticamente)
- Il filtraggio dei blocchi avviene solo server-side — nessun dato sensibile nel frontend

### Coding standard
- Segui i [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/) per PHP
- Segui lo stile `@wordpress/scripts` per JSX (ESLint config inclusa)
- Usa PHPDoc blocks per tutte le funzioni e classi
- Nomina le funzioni con il prefisso `wacb_` per quelle globali
- Le classi PHP usano il namespace `WACB\` oppure il prefisso `WACB_` nel nome
- Indentazione: tab per PHP (standard WP), tab per JS/JSX (configurato da `@wordpress/scripts`)

### Performance
- Non eseguire query al database nel filtro `render_block` — usa solo `is_user_logged_in()` che è già cached da WordPress
- Per le opzioni globali del teaser, usa `get_option()` con il secondo parametro di default per evitare query inutili
- Carica gli asset JS/CSS solo nell'editor, mai nel frontend
- Il filtro `render_block` deve avere early return quando `wacbVisibility` è `all` (la stragrande maggioranza dei blocchi)

### Disinstallazione pulita
- Il file `uninstall.php` deve rimuovere le opzioni salvate (`wacb_settings`) dalla tabella `wp_options`
- Gli attributi `wacbVisibility`, `wacbShowTeaser`, `wacbTeaserMessage` nei blocchi rimangono nel contenuto dei post ma vengono ignorati (nessun danno — Gutenberg ignora attributi sconosciuti)

---

## File di repository

### README.md (in inglese)

Il README.md deve includere:

- **Badge:** versione, licenza, PHP minimo, WP minimo, Node minimo
- **Descrizione:** cosa fa il plugin, in un paragrafo
- **Features:** lista delle funzionalità principali
- **Screenshots / GIF:** placeholder per screenshot dell'editor
- **Installation:** istruzioni per installazione manuale e da WordPress.org
- **Development:** istruzioni per setup sviluppo (`npm install`, `npm run start`, `npm run build`)
- **Usage:** come usare il plugin passo-passo con esempi, incluso il pattern del messaggio teaser per-blocco
- **FAQ:** includere obbligatoriamente:
  - "Does this work with page caching?" → spiegare il problema della cache e come risolverlo (escludere pagine con contenuto condizionale dalla cache, o configurare la cache per variare in base ai cookie di login)
  - "Is the hidden content secure?" → spiegare che il filtraggio è server-side, il contenuto non è mai presente nell'HTML
  - "What happens if I deactivate the plugin?" → tutti i blocchi tornano visibili, nessun contenuto perso
  - "Does this work with the Group block?" → sì, spiegare il pattern contenitore
  - "Does this work with the REST API?" → no, limitazione nota per v1
  - "How does the teaser message priority work?" → spiegare la gerarchia blocco → globale → nessuno
- **Hooks for developers:** documentare i tre hook con esempi di codice
- **Changelog:** link al CHANGELOG.md
- **Contributing:** istruzioni base per contribuire (include setup del build)
- **License:** GPLv2 or later

### CHANGELOG.md (formato [Keep a Changelog](https://keepachangelog.com/en/1.1.0/))

```markdown
# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - YYYY-MM-DD

### Added
- Block visibility control in Inspector Sidebar (above Advanced panel)
- Three visibility modes: all visitors, logged-in only, anonymous only
- Per-block teaser message with toggle and custom text
- Global default teaser message in Settings → Block Access Control
- Teaser message hierarchy: block-level > global default > none
- Visual indicators in the editor (colored border + badge) with BEM methodology
- Server-side rendering filter for secure content hiding
- Developer hooks: `wacb_should_render`, `wacb_restricted_content`, `wacb_block_hidden`
- Support for Group/Columns blocks as visibility containers
- Full i18n support with .pot template
- Build system with @wordpress/scripts (JSX + SCSS)
- Uninstall cleanup
```

### .gitignore

```
# Dependencies
node_modules/

# IDE
.idea/
.vscode/
*.swp
*.swo
*~

# OS
.DS_Store
Thumbs.db

# Logs
*.log
npm-debug.log*

# Opzionale: decommentare se NON si vuole committare il build
# build/
```

---

## Piano di sviluppo incrementale (per iterazioni di vibe coding)

Se preferisci sviluppare il plugin in fasi successive, segui questo ordine:

### Fase 1 — Scheletro, build system, e attributi
Crea la struttura file completa, configura `package.json` e `webpack.config.js`, e implementa il JSX che aggiunge gli attributi (`wacbVisibility`, `wacbShowTeaser`, `wacbTeaserMessage`) a tutti i blocchi. Crea il componente `VisibilityControls.jsx` con il pannello nell'Inspector posizionato sopra Advanced. Verifica che nell'editor compaia il dropdown nella sidebar destra, che i controlli teaser appaiano condizionalmente, e che i valori vengano salvati. Esegui `npm run build` e verifica che i file compilati in `build/` siano generati correttamente.

### Fase 2 — Filtraggio server-side
Implementa la classe `BlockFilter.php` con il filtro `render_block` e la logica completa di visibilità. Implementa la gerarchia del teaser (blocco → globale → nessuno). Verifica che un blocco con visibilità `logged_in` non sia visibile nel frontend in una finestra in incognito. Verifica che il sorgente HTML della pagina (View Source) non contenga il blocco nascosto (non solo nascosto via CSS). Verifica che il messaggio teaser per-blocco venga mostrato correttamente.

### Fase 3 — Indicatori visuali nell'editor (SCSS/BEM)
Implementa il componente `VisibilityIndicator.jsx` e i file SCSS con metodologia BEM. Aggiungi il filtro `editor.BlockListBlock` per mostrare bordo colorato e badge sui blocchi con visibilità condizionale. Verifica che l'esperienza editoriale sia chiara e che gli stili non interferiscano con il layout dei blocchi.

### Fase 4 — Pagina impostazioni globali
Implementa la classe `Settings.php` con la pagina impostazioni usando la Settings API: checkbox per abilitare il teaser di default e textarea per il messaggio predefinito. Verifica l'interazione tra impostazioni globali e override per-blocco.

### Fase 5 — Hook, i18n, e file di repo
Aggiungi i tre hook per sviluppatori, predisponi le traduzioni con il file `.pot`, crea README.md, CHANGELOG.md, .gitignore, e uninstall.php. Verifica che le traduzioni JS funzionino con `wp_set_script_translations()`.

---

## Note importanti per l'LLM

- **Usa JSX e `@wordpress/scripts`** — il codice sorgente JSX sta in `src/js/`, il build compila in `build/`
- **Non includere dipendenze `@wordpress/*` manualmente nell'enqueue** — il file `.asset.php` generato dal build le gestisce automaticamente
- **Non nascondere contenuto via CSS o JS frontend** — solo filtraggio PHP server-side
- **Testa sempre** la funzionalità verificando che il sorgente HTML della pagina (View Source) non contenga il blocco nascosto
- **Non creare tabelle database** — usa solo attributi dei blocchi e opzioni WordPress
- **Commenti nel codice in italiano** — per ogni funzione e per i passaggi logici delicati
- **Stringhe UI traducibili** — wrappate in `__()` da `@wordpress/i18n` in JSX e nelle funzioni PHP appropriate
- **Early return nel filtro render_block** — la maggior parte dei blocchi avrà visibilità `all`, ottimizza per quel caso
- **SCSS con BEM** — tutte le classi CSS seguono la convenzione `.wacb-block__element--modifier`
- **Il pannello dei controlli va dentro `<InspectorControls>` senza prop `group`** — questo lo posiziona naturalmente sopra "Advanced" nell'Inspector Sidebar. NON usare `<InspectorAdvancedControls>`.
- **Il teaser è configurabile per singolo blocco** — con fallback al messaggio globale delle impostazioni
- **La cartella `build/` va committata** — è necessaria per la distribuzione del plugin
- **La cartella `node_modules/` NON va committata** — è nel `.gitignore`
