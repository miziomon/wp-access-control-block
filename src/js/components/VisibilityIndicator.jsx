/**
 * Componente VisibilityIndicator — indicatore visuale nell'editor.
 *
 * Wrappa il blocco con un elemento contenitore dotato di classi BEM
 * quando la visibilità è condizionale. Mostra un bordo colorato e un
 * badge testuale per rendere immediatamente visibile lo stato del blocco.
 *
 * Classi BEM usate:
 *   .wacb-indicator                   → Block (wrapper)
 *   .wacb-indicator--logged-in        → Modifier (bordo arancione)
 *   .wacb-indicator--logged-out       → Modifier (bordo blu)
 *   .wacb-indicator__badge            → Element (badge testuale overlay)
 */
import { __ } from '@wordpress/i18n';

/**
 * Wrapper visuale per blocchi con visibilità condizionale nell'editor.
 *
 * @param {Object}      props            Props del componente.
 * @param {JSX.Element} props.children   Contenuto del blocco (passato dal HOC).
 * @param {string}      props.visibility Valore di wacbVisibility ('all'|'logged_in'|'logged_out').
 * @return {JSX.Element} Il blocco con o senza wrapper visuale.
 */
const VisibilityIndicator = ( { children, visibility } ) => {
	// Se la visibilità è "tutti", renderizza il blocco senza alcun wrapper.
	// Early return per performance: la maggior parte dei blocchi sarà 'all'.
	if ( visibility === 'all' ) {
		return children;
	}

	// Converti 'logged_in' → 'logged-in' per rispettare la convenzione BEM CSS.
	const modifierClass = `wacb-indicator--${ visibility.replace( '_', '-' ) }`;

	// Testo del badge in base alla modalità di visibilità.
	const badgeText =
		visibility === 'logged_in'
			? __( '🔒 Solo loggati', 'wp-access-control-block' )
			: __( '👁 Solo anonimi', 'wp-access-control-block' );

	return (
		<div className={ `wacb-indicator ${ modifierClass }` }>
			{/* Badge testuale posizionato in overlay nell'angolo in alto a destra */}
			<span className="wacb-indicator__badge">{ badgeText }</span>
			{ children }
		</div>
	);
};

export default VisibilityIndicator;
