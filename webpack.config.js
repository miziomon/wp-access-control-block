/**
 * Configurazione webpack personalizzata per WP Access Control Block.
 * Estende la configurazione di default di @wordpress/scripts aggiungendo
 * due entry point separati: il JS dell'editor e il CSS dell'editor.
 */
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const path = require( 'path' );

module.exports = {
	...defaultConfig,
	entry: {
		// Entry point JavaScript — registra i filtri Gutenberg
		'editor': path.resolve( __dirname, 'src/js/editor.jsx' ),
		// Entry point SCSS — stili per l'editor (indicatori visuali, controlli)
		'editor-style': path.resolve( __dirname, 'src/scss/editor.scss' ),
	},
	output: {
		path: path.resolve( __dirname, 'build' ),
		filename: '[name].js',
	},
};
