<?php
/**
 * Classe WACB_Editor_Assets — gestisce il caricamento degli asset dell'editor.
 *
 * Registra e carica il file JavaScript e il foglio di stile CSS compilati
 * da @wordpress/scripts, utilizzando il file .asset.php generato dal build
 * per le dipendenze e la versione (hash del contenuto).
 *
 * Gli asset vengono caricati SOLO nel contesto dell'editor (hook
 * enqueue_block_editor_assets), mai nel frontend.
 */

// Blocca l'accesso diretto al file al di fuori di WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestisce l'enqueue degli asset dell'editor per WP Access Control Block.
 */
class WACB_Editor_Assets {

	/**
	 * Registra i hook WordPress necessari per il caricamento degli asset.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
	}

	/**
	 * Carica il JavaScript e il CSS dell'editor.
	 *
	 * Legge le dipendenze e la versione dal file .asset.php generato
	 * automaticamente da @wordpress/scripts durante il build. Non è
	 * necessario dichiarare manualmente le dipendenze @wordpress/*.
	 *
	 * @return void
	 */
	public function enqueue_editor_assets(): void {
		// ── JavaScript dell'editor ──────────────────────────────────────

		$js_asset_file = WACB_PLUGIN_DIR . 'build/editor.asset.php';

		// Se il file di build non esiste, il plugin non è stato compilato.
		// Esce silenziosamente per evitare errori fatali.
		if ( ! file_exists( $js_asset_file ) ) {
			return;
		}

		// Il file .asset.php contiene un array con 'dependencies' e 'version'.
		// Le dipendenze sono estratte automaticamente dagli import @wordpress/*.
		$js_asset = require $js_asset_file;

		wp_enqueue_script(
			'wacb-editor',
			WACB_PLUGIN_URL . 'build/editor.js',
			$js_asset['dependencies'],
			$js_asset['version'],
			true // Carica in fondo alla pagina (best practice).
		);

		// Abilita le traduzioni per le stringhe __() usate nel file JS compilato.
		wp_set_script_translations(
			'wacb-editor',
			'wp-access-control-block',
			WACB_PLUGIN_DIR . 'languages'
		);

		// ── CSS dell'editor ─────────────────────────────────────────────

		$css_asset_file = WACB_PLUGIN_DIR . 'build/editor-style.asset.php';

		// Usa la versione dal file .asset.php se disponibile,
		// altrimenti cade su WACB_VERSION per il cache busting.
		$css_asset = file_exists( $css_asset_file )
			? require $css_asset_file
			: array( 'version' => WACB_VERSION );

		wp_enqueue_style(
			'wacb-editor-style',
			WACB_PLUGIN_URL . 'build/editor-style.css',
			array(), // Nessuna dipendenza CSS esterna.
			$css_asset['version']
		);
	}
}
