<?php
/**
 * Pulizia alla disinstallazione del plugin.
 *
 * Questo file viene eseguito automaticamente da WordPress quando l'utente
 * disinstalla il plugin dalla bacheca (non alla semplice disattivazione).
 *
 * Rimuove solo le opzioni salvate dal plugin in wp_options.
 * Gli attributi wacbVisibility, wacbShowTeaser, wacbTeaserMessage nei blocchi
 * rimangono nel contenuto dei post ma vengono ignorati da Gutenberg
 * (gli attributi sconosciuti non causano danni o errori).
 */

// Blocca l'esecuzione diretta: questo file deve essere chiamato solo
// da WordPress durante il processo di disinstallazione del plugin.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Rimuove le impostazioni globali del plugin salvate in wp_options.
delete_option( 'wacb_settings' );
