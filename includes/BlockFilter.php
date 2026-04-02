<?php
/**
 * Classe WACB_Block_Filter — filtraggio server-side della visibilità dei blocchi.
 *
 * SICUREZZA CRITICA: il controllo della visibilità avviene ESCLUSIVAMENTE
 * in PHP lato server tramite il filtro render_block. Il contenuto nascosto
 * non viene mai incluso nell'HTML della risposta HTTP, quindi non è
 * accessibile tramite "Visualizza sorgente" nel browser.
 *
 * Non si usa mai CSS (display:none) o JavaScript per nascondere il contenuto,
 * perché in quel caso il testo sarebbe comunque presente nel sorgente HTML.
 *
 * Gerarchia del teaser (dal più specifico al più generico):
 *   1. Messaggio personalizzato del blocco (wacbTeaserMessage) — se wacbShowTeaser è true
 *   2. Messaggio predefinito globale (opzione wacb_settings.default_teaser_message)
 *      — se enable_default_teaser è true nelle impostazioni
 *   3. Nessun output — il blocco viene rimosso silenziosamente
 *
 * Pattern consigliato con blocchi contenitore:
 * Impostando la visibilità su un blocco core/group, core/columns o core/column,
 * tutto il contenuto annidato viene automaticamente nascosto con il contenitore.
 * Questo è il comportamento naturale di render_block (il contenitore non
 * renderizza, quindi i figli non vengono elaborati). Non serve logica aggiuntiva.
 */

// Blocca l'accesso diretto al file al di fuori di WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestisce il filtro render_block per il controllo della visibilità.
 */
class WACB_Block_Filter {

	/**
	 * Registra il filtro render_block con la priorità di default (10).
	 *
	 * @return void
	 */
	public function register(): void {
		// Priorità 10, 3 argomenti: $block_content, $block, $instance.
		add_filter( 'render_block', array( $this, 'filter_block_render' ), 10, 2 );
	}

	/**
	 * Filtra il rendering di ogni blocco in base alla visibilità configurata.
	 *
	 * Viene chiamato per ogni blocco renderizzato nel frontend.
	 * Early return immediato per i blocchi con visibilità 'all' (la maggioranza):
	 * questo ottimizza le performance perché la logica successiva
	 * non viene mai eseguita per il caso normale.
	 *
	 * @param string $block_content L'HTML del blocco già renderizzato.
	 * @param array  $block         Dati del blocco (blockName, attrs, innerBlocks).
	 * @return string HTML del blocco, del teaser, o stringa vuota.
	 */
	public function filter_block_render( string $block_content, array $block ): string {
		// Legge l'attributo di visibilità; default 'all' se non impostato.
		$visibility = $block['attrs']['wacbVisibility'] ?? 'all';

		// ── Early return: visibilità 'all' ──────────────────────────────
		// La stragrande maggioranza dei blocchi non ha restrizioni.
		// Questo percorso deve essere il più veloce possibile.
		if ( 'all' === $visibility ) {
			return $block_content;
		}

		// ── Determina se il blocco deve essere visibile ─────────────────
		$is_logged_in    = is_user_logged_in(); // Già cached da WordPress, nessuna query.
		$should_render   = $this->calculate_should_render( $visibility, $is_logged_in );

		/**
		 * Filtro wacb_should_render — permette a sviluppatori terzi di
		 * sovrascrivere la logica di visibilità per questo blocco.
		 *
		 * Esempio: mostrare blocchi 'logged_in' anche agli utenti anonimi
		 * se la preview è attiva, o aggiungere logica basata sui ruoli.
		 *
		 * @param bool   $should_render  Se il blocco dovrebbe essere renderizzato.
		 * @param array  $block          Dati del blocco (nome, attributi, innerBlocks).
		 * @param string $visibility     Il valore di wacbVisibility.
		 */
		$should_render = (bool) apply_filters( 'wacb_should_render', $should_render, $block, $visibility );

		// ── Il blocco è visibile: renderizza normalmente ─────────────────
		if ( $should_render ) {
			return $block_content;
		}

		// ── Il blocco è nascosto ─────────────────────────────────────────

		/**
		 * Azione wacb_block_hidden — eseguita ogni volta che un blocco
		 * viene nascosto. Utile per logging, analytics, o integrazioni.
		 *
		 * @param array  $block      Dati del blocco nascosto.
		 * @param string $visibility Il valore di wacbVisibility.
		 */
		do_action( 'wacb_block_hidden', $block, $visibility );

		// Calcola il messaggio teaser da mostrare (può essere stringa vuota).
		$teaser_html = $this->get_teaser_html( $block, $visibility );

		/**
		 * Filtro wacb_restricted_content — permette di personalizzare
		 * l'HTML mostrato al posto del blocco nascosto.
		 *
		 * Restituire una stringa vuota per non mostrare nulla.
		 *
		 * @param string $teaser_html L'HTML del messaggio teaser (o '').
		 * @param array  $block       Dati del blocco nascosto.
		 * @param string $visibility  Il valore di wacbVisibility.
		 */
		$teaser_html = (string) apply_filters( 'wacb_restricted_content', $teaser_html, $block, $visibility );

		return $teaser_html;
	}

	/**
	 * Calcola se il blocco deve essere renderizzato in base alla visibilità
	 * e allo stato di autenticazione dell'utente corrente.
	 *
	 * @param string $visibility  Il valore di wacbVisibility ('logged_in'|'logged_out').
	 * @param bool   $is_logged_in Se l'utente è autenticato.
	 * @return bool True se il blocco deve essere renderizzato.
	 */
	private function calculate_should_render( string $visibility, bool $is_logged_in ): bool {
		return match ( $visibility ) {
			// Blocco riservato agli utenti loggati: visibile solo se loggato.
			'logged_in'  => $is_logged_in,
			// Blocco riservato agli anonimi: visibile solo se non loggato.
			'logged_out' => ! $is_logged_in,
			// Valore sconosciuto: renderizza per sicurezza (fail open).
			default      => true,
		};
	}

	/**
	 * Determina e costruisce l'HTML del messaggio teaser da mostrare
	 * al posto del blocco nascosto, seguendo la gerarchia di priorità.
	 *
	 * Gerarchia:
	 *   1. Messaggio personalizzato del blocco (se wacbShowTeaser è true e non vuoto)
	 *   2. Messaggio predefinito globale (se enable_default_teaser è true)
	 *   3. Stringa vuota (nessun output)
	 *
	 * @param array  $block      Dati del blocco nascosto.
	 * @param string $visibility Il valore di wacbVisibility.
	 * @return string HTML wrappato in div.wacb-teaser, oppure stringa vuota.
	 */
	private function get_teaser_html( array $block, string $visibility ): string {
		$show_teaser     = ! empty( $block['attrs']['wacbShowTeaser'] );
		$teaser_message  = $block['attrs']['wacbTeaserMessage'] ?? '';

		// ── 1. Messaggio personalizzato del blocco ───────────────────────
		if ( $show_teaser && '' !== $teaser_message ) {
			return $this->wrap_teaser( $teaser_message );
		}

		// ── 2. Messaggio predefinito globale ─────────────────────────────
		// Usa get_option con array vuoto come default per evitare query
		// aggiuntive quando l'opzione non esiste ancora.
		$settings = get_option( 'wacb_settings', array() );
		$enable_default = ! empty( $settings['enable_default_teaser'] );

		if ( $enable_default ) {
			// Usa il messaggio globale se presente, altrimenti il testo di fallback.
			$default_message = $settings['default_teaser_message'] ?? '';

			if ( '' !== $default_message ) {
				return $this->wrap_teaser( $default_message );
			}

			// Fallback finale: testo generico se il campo globale è vuoto.
			$fallback = __( 'Questo contenuto è riservato. Accedi per visualizzarlo.', 'wp-access-control-block' );
			return $this->wrap_teaser( $fallback );
		}

		// ── 3. Nessun output ─────────────────────────────────────────────
		return '';
	}

	/**
	 * Sostituisce il placeholder {login_url} nel testo teaser e
	 * wrappa il risultato in un div.wacb-teaser.
	 *
	 * Il placeholder {login_url} viene sostituito con l'URL della pagina
	 * di login WordPress, con redirect alla pagina corrente dopo il login.
	 *
	 * @param string $message Il testo del teaser (può contenere HTML sicuro).
	 * @return string HTML del teaser wrappato.
	 */
	private function wrap_teaser( string $message ): string {
		// Sostituisce {login_url} con l'URL di login che redirige alla pagina corrente.
		$login_url = wp_login_url( get_permalink() );
		$message   = str_replace( '{login_url}', esc_url( $login_url ), $message );

		// Permette HTML sicuro nel messaggio teaser (es. link, grassetto).
		// wp_kses_post è già applicato al salvataggio nelle impostazioni,
		// ma applichiamo comunque una sanitizzazione in output per sicurezza.
		$safe_message = wp_kses_post( $message );

		return '<div class="wacb-teaser">' . $safe_message . '</div>';
	}
}
