/**
 * Componente VisibilityControls — pannello nell'Inspector Sidebar dell'editor.
 *
 * Renderizza i controlli di visibilità (SelectControl, ToggleControl,
 * TextareaControl) dentro <InspectorControls> senza prop 'group', in modo
 * che il PanelBody si posizioni naturalmente sopra il pannello "Advanced".
 *
 * NON usare <InspectorAdvancedControls>: quello posiziona i controlli
 * *dentro* il pannello Advanced, non sopra di esso.
 */
import { __ } from '@wordpress/i18n';
import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl, TextareaControl } from '@wordpress/components';
import useVisibilityOptions from '../hooks/useVisibilityOptions';

/**
 * Pannello "Controllo Accesso" nell'Inspector Sidebar.
 *
 * @param {Object}   props               Props del componente.
 * @param {Object}   props.attributes    Attributi del blocco corrente.
 * @param {Function} props.setAttributes Callback per aggiornare gli attributi.
 * @return {JSX.Element} Il pannello di controllo accesso.
 */
const VisibilityControls = ( { attributes, setAttributes } ) => {
	const { wacbVisibility, wacbShowTeaser, wacbTeaserMessage } = attributes;

	// Opzioni per il dropdown di visibilità.
	const visibilityOptions = useVisibilityOptions();

	// Il blocco ha una visibilità condizionale (non "tutti").
	const hasConditionalVisibility = wacbVisibility !== 'all';

	return (
		<InspectorControls>
			{/*
			 * PanelBody senza prop 'group' → si posiziona sopra "Advanced".
			 * initialOpen={false} per non ingombrare la sidebar di default.
			 */}
			<PanelBody
				title={ __( 'Controllo Accesso', 'wp-access-control-block' ) }
				initialOpen={ false }
				className="wacb-controls"
			>
				{/* Dropdown visibilità — sempre visibile */}
				<SelectControl
					label={ __( 'Visibilità', 'wp-access-control-block' ) }
					value={ wacbVisibility }
					options={ visibilityOptions }
					onChange={ ( value ) =>
						setAttributes( {
							wacbVisibility: value,
							// Se si torna a "tutti", resetta anche il teaser
							// per evitare dati orfani.
							wacbShowTeaser: value === 'all' ? false : wacbShowTeaser,
						} )
					}
					className="wacb-controls__select"
				/>

				{/*
				 * Toggle teaser — appare solo quando la visibilità è condizionale.
				 * Permette di mostrare un messaggio al posto del blocco nascosto.
				 */}
				{ hasConditionalVisibility && (
					<ToggleControl
						label={ __( 'Mostra messaggio teaser', 'wp-access-control-block' ) }
						help={
							wacbShowTeaser
								? __( 'Un messaggio verrà mostrato al posto del blocco nascosto.', 'wp-access-control-block' )
								: __( 'Il blocco nascosto non mostrerà nulla (a meno che il teaser globale sia attivo).', 'wp-access-control-block' )
						}
						checked={ wacbShowTeaser }
						onChange={ ( value ) => setAttributes( { wacbShowTeaser: value } ) }
						className="wacb-controls__toggle"
					/>
				) }

				{/*
				 * Textarea messaggio personalizzato — appare solo se il toggle è attivo.
				 * Se lasciato vuoto, usa il messaggio predefinito dalle impostazioni globali.
				 */}
				{ hasConditionalVisibility && wacbShowTeaser && (
					<>
						<TextareaControl
							label={ __( 'Messaggio teaser', 'wp-access-control-block' ) }
							value={ wacbTeaserMessage }
							onChange={ ( value ) => setAttributes( { wacbTeaserMessage: value } ) }
							className="wacb-controls__textarea"
							rows={ 3 }
						/>
						{/* Testo di aiuto sul placeholder {login_url} */}
						<p className="wacb-controls__help">
							{ __(
								'Lascia vuoto per usare il messaggio predefinito dalle impostazioni. Puoi usare {login_url} per inserire il link al login.',
								'wp-access-control-block'
							) }
						</p>
					</>
				) }
			</PanelBody>
		</InspectorControls>
	);
};

export default VisibilityControls;
