/**
 * Hook custom che restituisce le opzioni disponibili per il SelectControl
 * della visibilità. Centralizza le etichette traducibili in un unico punto.
 */
import { __ } from '@wordpress/i18n';

/**
 * Restituisce l'array delle opzioni di visibilità per il SelectControl.
 * Usa una funzione (anziché una costante) per garantire che le etichette
 * vengano tradotte al momento dell'uso, non al momento dell'import.
 *
 * @return {Array} Array di oggetti { label, value } per SelectControl.
 */
const useVisibilityOptions = () => [
	{
		label: __( 'Visibile a tutti', 'wp-access-control-block' ),
		value: 'all',
	},
	{
		label: __( 'Solo utenti loggati', 'wp-access-control-block' ),
		value: 'logged_in',
	},
	{
		label: __( 'Solo visitatori anonimi', 'wp-access-control-block' ),
		value: 'logged_out',
	},
];

export default useVisibilityOptions;
