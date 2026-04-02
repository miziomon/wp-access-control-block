<?php
/**
 * Classe WACB_Settings — pagina impostazioni globali del plugin.
 *
 * Implementa la pagina "Impostazioni → Controllo Accesso Blocchi" usando
 * la Settings API di WordPress. I nonce sono gestiti automaticamente
 * dalla Settings API.
 *
 * Opzioni salvate nell'opzione 'wacb_settings' (array):
 *   - enable_default_teaser  (bool)   Se attiva, blocchi nascosti senza teaser
 *                                      per-blocco mostrano il messaggio predefinito.
 *   - default_teaser_message (string) Messaggio teaser predefinito (HTML sicuro).
 *
 * Il controllo fine (teaser per-blocco) rimane nell'Inspector Sidebar dell'editor.
 * Le impostazioni qui servono come configurazione di fallback globale.
 */

// Blocca l'accesso diretto al file al di fuori di WordPress.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gestisce la pagina impostazioni del plugin nel menu Impostazioni.
 */
class WACB_Settings {

	/** Slug della pagina impostazioni. */
	const PAGE_SLUG = 'wacb-settings';

	/** Nome dell'opzione salvata in wp_options. */
	const OPTION_NAME = 'wacb_settings';

	/** Nome del gruppo impostazioni per la Settings API. */
	const SETTINGS_GROUP = 'wacb_settings_group';

	/**
	 * Registra i hook WordPress per la pagina impostazioni.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Aggiunge la voce di menu "Controllo Accesso Blocchi" sotto "Impostazioni".
	 *
	 * @return void
	 */
	public function add_settings_page(): void {
		add_options_page(
			esc_html__( 'Controllo Accesso Blocchi', 'wp-access-control-block' ), // Titolo pagina
			esc_html__( 'Controllo Accesso Blocchi', 'wp-access-control-block' ), // Titolo menu
			'manage_options',        // Capability richiesta: solo amministratori
			self::PAGE_SLUG,         // Slug univoco della pagina
			array( $this, 'render_settings_page' ) // Callback di rendering
		);
	}

	/**
	 * Registra le impostazioni, le sezioni e i campi con la Settings API.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		// Registra l'opzione principale con callback di sanitizzazione.
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_NAME,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(
					'enable_default_teaser'  => false,
					'default_teaser_message' => '',
				),
			)
		);

		// ── Sezione principale ───────────────────────────────────────────
		add_settings_section(
			'wacb_section_teaser',
			esc_html__( 'Messaggio Teaser Predefinito', 'wp-access-control-block' ),
			array( $this, 'render_section_teaser' ),
			self::PAGE_SLUG
		);

		// ── Campo: abilita teaser predefinito ────────────────────────────
		add_settings_field(
			'enable_default_teaser',
			esc_html__( 'Abilita teaser predefinito', 'wp-access-control-block' ),
			array( $this, 'render_field_enable_teaser' ),
			self::PAGE_SLUG,
			'wacb_section_teaser'
		);

		// ── Campo: testo del teaser predefinito ──────────────────────────
		add_settings_field(
			'default_teaser_message',
			esc_html__( 'Messaggio teaser predefinito', 'wp-access-control-block' ),
			array( $this, 'render_field_teaser_message' ),
			self::PAGE_SLUG,
			'wacb_section_teaser'
		);
	}

	/**
	 * Sanitizza i valori delle impostazioni prima del salvataggio.
	 *
	 * Applica le funzioni di sanitizzazione appropriate per ogni campo:
	 * - absint() per i valori booleani (checkbox → 0 o 1)
	 * - wp_kses_post() per l'HTML del teaser (permette link e grassetto)
	 *
	 * @param mixed $input I dati grezzi dal form di impostazioni.
	 * @return array I dati sanitizzati pronti per il salvataggio.
	 */
	public function sanitize_settings( mixed $input ): array {
		$sanitized = array();

		// Checkbox: usa absint() (1 se spuntata, 0 altrimenti).
		$sanitized['enable_default_teaser'] = absint( $input['enable_default_teaser'] ?? 0 );

		// Textarea HTML: permette tag sicuri (es. <a href>), rimuove script.
		$sanitized['default_teaser_message'] = wp_kses_post( $input['default_teaser_message'] ?? '' );

		return $sanitized;
	}

	/**
	 * Renderizza il testo descrittivo della sezione "Messaggio Teaser Predefinito".
	 *
	 * @return void
	 */
	public function render_section_teaser(): void {
		echo '<p>' . esc_html__(
			'Configura il messaggio mostrato ai visitatori quando un blocco è nascosto. ' .
			'Questo è il messaggio di fallback: ogni blocco può averne uno personalizzato.',
			'wp-access-control-block'
		) . '</p>';
	}

	/**
	 * Renderizza il campo checkbox "Abilita teaser predefinito".
	 *
	 * @return void
	 */
	public function render_field_enable_teaser(): void {
		$options = get_option( self::OPTION_NAME, array() );
		$enabled = ! empty( $options['enable_default_teaser'] );
		?>
		<label>
			<input
				type="checkbox"
				name="<?php echo esc_attr( self::OPTION_NAME . '[enable_default_teaser]' ); ?>"
				value="1"
				<?php checked( $enabled, true ); ?>
			/>
			<?php esc_html_e(
				'Se attivo, i blocchi nascosti senza teaser per-blocco mostrano il messaggio predefinito qui sotto.',
				'wp-access-control-block'
			); ?>
		</label>
		<?php
	}

	/**
	 * Renderizza il campo textarea per il messaggio teaser predefinito.
	 *
	 * @return void
	 */
	public function render_field_teaser_message(): void {
		$options = get_option( self::OPTION_NAME, array() );

		// Usa un messaggio di default suggerito se il campo è ancora vuoto.
		$default_placeholder = __( 'Questo contenuto è riservato agli utenti registrati. <a href="{login_url}">Accedi</a> per visualizzarlo.', 'wp-access-control-block' );
		$message             = $options['default_teaser_message'] ?? '';
		?>
		<textarea
			name="<?php echo esc_attr( self::OPTION_NAME . '[default_teaser_message]' ); ?>"
			rows="4"
			cols="60"
			class="large-text"
			placeholder="<?php echo esc_attr( $default_placeholder ); ?>"
		><?php echo esc_textarea( $message ); ?></textarea>
		<p class="description">
			<?php esc_html_e(
				'Puoi usare HTML (es. link). Usa {login_url} come segnaposto per il link alla pagina di login WordPress.',
				'wp-access-control-block'
			); ?>
		</p>
		<?php
	}

	/**
	 * Renderizza l'intera pagina impostazioni.
	 *
	 * @return void
	 */
	public function render_settings_page(): void {
		// Verifica che l'utente abbia i permessi per accedere alla pagina.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Non hai i permessi per accedere a questa pagina.', 'wp-access-control-block' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Controllo Accesso Blocchi', 'wp-access-control-block' ); ?></h1>

			<p>
				<?php esc_html_e(
					'Configura le impostazioni globali per WP Access Control Block. ' .
					'Le impostazioni per singolo blocco si trovano nell\'Inspector Sidebar dell\'editor.',
					'wp-access-control-block'
				); ?>
			</p>

			<form method="post" action="options.php">
				<?php
				// Emette i campi hidden (nonce, action, option_page) richiesti dalla Settings API.
				settings_fields( self::SETTINGS_GROUP );

				// Emette le sezioni e i campi registrati per questa pagina.
				do_settings_sections( self::PAGE_SLUG );

				// Pulsante di salvataggio.
				submit_button( esc_html__( 'Salva impostazioni', 'wp-access-control-block' ) );
				?>
			</form>
		</div>
		<?php
	}
}
