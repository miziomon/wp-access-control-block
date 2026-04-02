<?php
/**
 * Plugin Name:       WP Access Control Block
 * Plugin URI:        https://github.com/mauriziopelizzone/wp-access-control-block
 * Description:       Control the visibility of any Gutenberg block based on user login status. Show or hide blocks for logged-in users, anonymous visitors, or everyone.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            Maurizio Pelizzone
 * Author URI:        https://mavida.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-access-control-block
 * Domain Path:       /languages
 */

// Blocca l'accesso diretto al file al di fuori di WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ─────────────────────────────────────────────
// Costanti del plugin
// ─────────────────────────────────────────────

/** Versione corrente del plugin. */
define( 'WACB_VERSION', '1.0.0' );

/** Percorso assoluto alla cartella del plugin (con slash finale). */
define( 'WACB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/** URL base del plugin (con slash finale). */
define( 'WACB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// ─────────────────────────────────────────────
// Caricamento delle classi
// ─────────────────────────────────────────────

require_once WACB_PLUGIN_DIR . 'includes/BlockFilter.php';
require_once WACB_PLUGIN_DIR . 'includes/EditorAssets.php';
require_once WACB_PLUGIN_DIR . 'includes/Settings.php';

// ─────────────────────────────────────────────
// Inizializzazione
// ─────────────────────────────────────────────

/**
 * Inizializza il plugin registrando tutti i sotto-sistemi.
 * Viene eseguito sull'hook 'plugins_loaded' per garantire che
 * WordPress sia completamente caricato prima di procedere.
 */
function wacb_init(): void {
	// Filtro render_block — gestisce la visibilità server-side.
	$block_filter = new WACB_Block_Filter();
	$block_filter->register();

	// Enqueue degli asset editor (JS + CSS).
	$editor_assets = new WACB_Editor_Assets();
	$editor_assets->register();

	// Pagina impostazioni in bacheca.
	$settings = new WACB_Settings();
	$settings->register();
}
add_action( 'plugins_loaded', 'wacb_init' );

/**
 * Carica il text domain per le traduzioni PHP del plugin.
 * Priorità 11 per compatibilità con WordPress 6.7+ (che ha cambiato
 * il momento in cui le traduzioni vengono caricate).
 */
function wacb_load_textdomain(): void {
	load_plugin_textdomain(
		'wp-access-control-block',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'init', 'wacb_load_textdomain', 11 );
