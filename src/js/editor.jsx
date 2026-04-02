/**
 * Entry point dell'editor — registra i filtri Gutenberg per aggiungere
 * il controllo di visibilità a tutti i blocchi nativi.
 *
 * Registra tre filtri:
 *  1. blocks.registerBlockType   → aggiunge gli attributi di visibilità
 *  2. editor.BlockEdit           → inietta il pannello controllo nella sidebar
 *  3. editor.BlockListBlock      → aggiunge l'indicatore visuale nell'editor
 */
import { addFilter } from '@wordpress/hooks';
import { createHigherOrderComponent } from '@wordpress/compose';
import { Fragment } from '@wordpress/element';

// Componenti del plugin
import VisibilityControls from './components/VisibilityControls';
import VisibilityIndicator from './components/VisibilityIndicator';

// ─────────────────────────────────────────────
// 1. Filtro blocks.registerBlockType
//    Aggiunge gli attributi di visibilità a tutti i blocchi registrati.
// ─────────────────────────────────────────────

/**
 * Aggiunge gli attributi di visibilità a tutti i blocchi al momento
 * della loro registrazione in Gutenberg.
 *
 * Il default di wacbVisibility è 'all' in modo che tutti i blocchi
 * esistenti continuino a funzionare normalmente senza alcuna modifica.
 *
 * @param {Object} settings Configurazione del tipo di blocco.
 * @param {string} name     Nome del tipo di blocco (es. 'core/paragraph').
 * @return {Object} Configurazione del blocco con gli attributi aggiunti.
 */
function addVisibilityAttributes( settings, name ) {
	// Salta i blocchi che non hanno attributi (caso limite difensivo).
	if ( ! settings.attributes ) {
		return settings;
	}

	return {
		...settings,
		attributes: {
			...settings.attributes,

			// Modalità di visibilità: 'all' | 'logged_in' | 'logged_out'
			wacbVisibility: {
				type: 'string',
				default: 'all',
			},

			// Se mostrare un messaggio teaser al posto del blocco nascosto.
			wacbShowTeaser: {
				type: 'boolean',
				default: false,
			},

			// Messaggio teaser personalizzato per questo blocco.
			// Se vuoto, usa il messaggio predefinito dalle impostazioni globali.
			wacbTeaserMessage: {
				type: 'string',
				default: '',
			},
		},
	};
}

addFilter(
	'blocks.registerBlockType',
	'wacb/add-visibility-attributes',
	addVisibilityAttributes
);

// ─────────────────────────────────────────────
// 2. Filtro editor.BlockEdit
//    Inietta il pannello controllo accesso nell'Inspector Sidebar.
// ─────────────────────────────────────────────

/**
 * Higher-Order Component che inietta <VisibilityControls> nell'Inspector
 * Sidebar di ogni blocco. Il pannello si posiziona sopra "Advanced"
 * perché usa <InspectorControls> senza prop 'group'.
 */
const withVisibilityControls = createHigherOrderComponent( ( BlockEdit ) => {
	/**
	 * Componente wrappato che aggiunge i controlli di visibilità.
	 *
	 * @param {Object} props Props del blocco (inclusi attributes e setAttributes).
	 * @return {JSX.Element} Il blocco originale più il pannello controllo accesso.
	 */
	return ( props ) => {
		const { attributes, setAttributes } = props;

		return (
			<Fragment>
				{/* Componente originale del blocco */}
				<BlockEdit { ...props } />

				{/* Pannello controllo accesso nell'Inspector Sidebar */}
				<VisibilityControls
					attributes={ attributes }
					setAttributes={ setAttributes }
				/>
			</Fragment>
		);
	};
}, 'withVisibilityControls' );

addFilter(
	'editor.BlockEdit',
	'wacb/with-visibility-controls',
	withVisibilityControls
);

// ─────────────────────────────────────────────
// 3. Filtro editor.BlockListBlock
//    Aggiunge l'indicatore visuale ai blocchi con visibilità condizionale.
// ─────────────────────────────────────────────

/**
 * Higher-Order Component che wrappa il blocco nell'editor con
 * un elemento visuale (bordo colorato + badge) quando la visibilità
 * è diversa da 'all'.
 */
const withVisibilityIndicator = createHigherOrderComponent( ( BlockListBlock ) => {
	/**
	 * Componente wrappato che aggiunge l'indicatore visuale.
	 *
	 * @param {Object} props Props del blocco (inclusi block.attributes).
	 * @return {JSX.Element} Il blocco con o senza wrapper visuale.
	 */
	return ( props ) => {
		const { block } = props;
		const visibility = block?.attributes?.wacbVisibility ?? 'all';

		return (
			<VisibilityIndicator visibility={ visibility }>
				<BlockListBlock { ...props } />
			</VisibilityIndicator>
		);
	};
}, 'withVisibilityIndicator' );

addFilter(
	'editor.BlockListBlock',
	'wacb/with-visibility-indicator',
	withVisibilityIndicator
);
