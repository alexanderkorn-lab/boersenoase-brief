<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Einstellungen lesen (mit Defaults).
 */
function bo_get_settings() {
	$defaults = array(
		'tiers_enabled'     => 0,   // 0 = alle Mitglieder sehen alles; 1 = Stufen (Basis/Premium) aktiv
		'newsletter_cat'    => 0,   // Kategorie-ID der Newsletter-Beiträge
		'support_mail'      => get_option( 'admin_email' ),
		'ampel_lang'        => 'neutral',
		'ampel_mittel'      => 'neutral',
		'ampel_kurz'        => 'neutral',
		'ampel_datum'       => '',
		'ampel_kommentar'   => '',
		'interessenkonflikt' => 'Der Autor ist Gesellschafter der UV Unternehmervermögen GmbH, Rosenheim, und setzt für sich und für Mandanten vergleichbare Strategien ein. Er und/oder mit ihm verbundene Personen können Positionen in den besprochenen Wertpapieren halten. Daraus können Interessenkonflikte entstehen.',
		'herausgeber'       => 'Alexander Korn, Gießenbachstraße 7a, 83022 Rosenheim (privat)',
		'pull_repo'         => '',
		'pull_branch'       => 'main',
		'pull_path'         => 'data/website',
		'pull_token'        => '',
		'docs_autopublish'  => 0,
	);
	$saved = get_option( 'bo_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

function bo_setting( $key ) {
	$s = bo_get_settings();
	return isset( $s[ $key ] ) ? $s[ $key ] : '';
}

add_action( 'admin_menu', function () {
	add_options_page( 'Börsenoase Brief', 'Börsenoase Brief', 'manage_options', 'bo-settings', 'bo_render_settings_page' );
} );

add_action( 'admin_init', function () {
	register_setting( 'bo_settings_group', 'bo_settings', array( 'sanitize_callback' => 'bo_sanitize_settings' ) );
} );

function bo_sanitize_settings( $in ) {
	$ampel = array( 'positiv', 'moderat_positiv', 'neutral', 'moderat_negativ', 'negativ' );
	$out   = array();
	$out['tiers_enabled']      = empty( $in['tiers_enabled'] ) ? 0 : 1;
	$out['newsletter_cat']     = isset( $in['newsletter_cat'] ) ? absint( $in['newsletter_cat'] ) : 0;
	$out['support_mail']       = isset( $in['support_mail'] ) ? sanitize_email( $in['support_mail'] ) : '';
	foreach ( array( 'ampel_lang', 'ampel_mittel', 'ampel_kurz' ) as $k ) {
		$out[ $k ] = ( isset( $in[ $k ] ) && in_array( $in[ $k ], $ampel, true ) ) ? $in[ $k ] : 'neutral';
	}
	$out['ampel_datum']        = isset( $in['ampel_datum'] ) ? sanitize_text_field( $in['ampel_datum'] ) : '';
	$out['ampel_kommentar']    = isset( $in['ampel_kommentar'] ) ? sanitize_textarea_field( $in['ampel_kommentar'] ) : '';
	$out['interessenkonflikt'] = isset( $in['interessenkonflikt'] ) ? sanitize_textarea_field( $in['interessenkonflikt'] ) : '';
	$out['herausgeber']        = isset( $in['herausgeber'] ) ? sanitize_text_field( $in['herausgeber'] ) : '';
	$out['pull_repo']          = ( isset( $in['pull_repo'] ) && preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', trim( $in['pull_repo'] ) ) ) ? trim( $in['pull_repo'] ) : '';
	$out['pull_branch']        = ( isset( $in['pull_branch'] ) && preg_match( '#^[A-Za-z0-9_.-]+$#', trim( $in['pull_branch'] ) ) ) ? trim( $in['pull_branch'] ) : 'main';
	$path                      = isset( $in['pull_path'] ) ? trim( $in['pull_path'], " /" ) : '';
	$out['pull_path']          = ( $path && preg_match( '#^[A-Za-z0-9_./-]+$#', $path ) && false === strpos( $path, '..' ) ) ? $path : 'data/website';
	// Leeres Tokenfeld = bestehendes Token behalten.
	$old                       = get_option( 'bo_settings', array() );
	$new_token                 = isset( $in['pull_token'] ) ? trim( $in['pull_token'] ) : '';
	$out['pull_token']         = '' !== $new_token ? sanitize_text_field( $new_token ) : ( isset( $old['pull_token'] ) ? $old['pull_token'] : '' );
	$out['docs_autopublish']   = empty( $in['docs_autopublish'] ) ? 0 : 1;
	return $out;
}

function bo_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s = bo_get_settings();
	$opts = array( 'positiv' => 'Positiv (grün)', 'moderat_positiv' => 'Moderat positiv (hellgrün)', 'neutral' => 'Neutral (gelb)', 'moderat_negativ' => 'Moderat negativ (orange)', 'negativ' => 'Negativ (rot)' );
	?>
	<div class="wrap">
		<h1>Börsenoase Brief</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'bo_settings_group' ); ?>
			<h2>Zugang</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Abo-Stufen</th>
					<td><label><input type="checkbox" name="bo_settings[tiers_enabled]" value="1" <?php checked( $s['tiers_enabled'], 1 ); ?>> Stufen aktiv (Basis = Newsletter, Premium = Investmentprozess &amp; Checks)</label>
					<p class="description">Aus: Jedes freigeschaltete Mitglied sieht alles. Die Stufe je Mitglied wird im Benutzerprofil gepflegt.</p></td>
				</tr>
				<tr>
					<th scope="row">Newsletter-Kategorie</th>
					<td><?php wp_dropdown_categories( array(
						'name'             => 'bo_settings[newsletter_cat]',
						'selected'         => (int) $s['newsletter_cat'],
						'hide_empty'       => false,
						'show_option_none' => '— bitte wählen —',
						'option_none_value' => 0,
						'hierarchical'     => true,
					) ); ?>
					<p class="description">Alle Beiträge in dieser Kategorie (und Unterkategorien) sind nur für Mitglieder sichtbar.</p></td>
				</tr>
				<tr>
					<th scope="row">Kontakt für Zugangsanfragen</th>
					<td><input type="email" class="regular-text" name="bo_settings[support_mail]" value="<?php echo esc_attr( $s['support_mail'] ); ?>"></td>
				</tr>
			</table>
			<h2>Marktampel (Startseite des Mitgliederbereichs)</h2>
			<table class="form-table" role="presentation">
				<?php
				$rows = array( 'ampel_lang' => 'Langfristig', 'ampel_mittel' => 'Mittelfristig', 'ampel_kurz' => 'Kurzfristig' );
				foreach ( $rows as $k => $label ) :
					?>
					<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td>
						<select name="bo_settings[<?php echo esc_attr( $k ); ?>]">
							<?php foreach ( $opts as $v => $l ) : ?>
								<option value="<?php echo esc_attr( $v ); ?>" <?php selected( $s[ $k ], $v ); ?>><?php echo esc_html( $l ); ?></option>
							<?php endforeach; ?>
						</select></td></tr>
				<?php endforeach; ?>
				<tr><th scope="row">Stand (Datum)</th><td><input type="text" class="regular-text" name="bo_settings[ampel_datum]" value="<?php echo esc_attr( $s['ampel_datum'] ); ?>" placeholder="z. B. 28.11.2026"></td></tr>
				<tr><th scope="row">Kurzkommentar</th><td><textarea class="large-text" rows="3" name="bo_settings[ampel_kommentar]"><?php echo esc_textarea( $s['ampel_kommentar'] ); ?></textarea></td></tr>
			</table>
			<h2>Pflichtangaben</h2>
			<table class="form-table" role="presentation">
				<tr><th scope="row">Herausgeber</th><td><input type="text" class="regular-text" name="bo_settings[herausgeber]" value="<?php echo esc_attr( $s['herausgeber'] ); ?>"></td></tr>
				<tr><th scope="row">Hinweis auf Interessenkonflikte</th><td><textarea class="large-text" rows="4" name="bo_settings[interessenkonflikt]"><?php echo esc_textarea( $s['interessenkonflikt'] ); ?></textarea>
				<p class="description">Wird unter jedem geschützten Inhalt eingeblendet. Bitte vor Livegang mit Ihrer Compliance abstimmen.</p></td></tr>
			</table>
			<h2>Automatische Synchronisation</h2>
			<p class="description">Die Seite holt stündlich Marktampel, Stage-2-Top-50 und Prozess-Dokumente aus einem privaten GitHub-Repository.</p>
			<table class="form-table" role="presentation">
				<tr><th scope="row">Repository</th><td><input type="text" class="regular-text" name="bo_settings[pull_repo]" value="<?php echo esc_attr( $s['pull_repo'] ); ?>" placeholder="alexanderkorn-lab/weinstein-ampel"></td></tr>
				<tr><th scope="row">Branch / Ordner</th><td><input type="text" name="bo_settings[pull_branch]" value="<?php echo esc_attr( $s['pull_branch'] ); ?>" size="12"> <input type="text" name="bo_settings[pull_path]" value="<?php echo esc_attr( $s['pull_path'] ); ?>" size="24"></td></tr>
				<tr><th scope="row">Zugriffstoken</th><td>
					<?php if ( defined( 'BO_GITHUB_TOKEN' ) && BO_GITHUB_TOKEN ) : ?>
						<em>Token ist in der wp-config.php hinterlegt (empfohlen).</em>
					<?php else : ?>
						<input type="password" class="regular-text" name="bo_settings[pull_token]" value="" autocomplete="new-password" placeholder="<?php echo $s['pull_token'] ? '•••••••• (gespeichert; leer lassen = beibehalten)' : 'GitHub Fine-grained Token, nur Lesen'; ?>">
						<p class="description">Besser: in der wp-config.php <code>define( 'BO_GITHUB_TOKEN', '…' );</code> setzen. Token nur mit Leserecht „Contents: Read-only“ auf genau dieses Repository.</p>
					<?php endif; ?>
				</td></tr>
				<tr><th scope="row">Neue Dokumente</th><td><label><input type="checkbox" name="bo_settings[docs_autopublish]" value="1" <?php checked( $s['docs_autopublish'], 1 ); ?>> Sofort veröffentlichen (sonst zuerst als Entwurf zur Freigabe)</label></td></tr>
			</table>
			<?php submit_button(); ?>
		</form>
		<?php
		$st = get_option( 'bo_pull_status' );
		if ( isset( $_GET['bo_pulled'] ) ) {
			echo '<div class="notice notice-success inline"><p>Synchronisation ausgeführt.</p></div>';
		}
		?>
		<h2>Status der Synchronisation</h2>
		<?php if ( $st ) : ?>
			<p>Letzter Lauf: <?php echo esc_html( wp_date( 'd.m.Y H:i', $st['zeit'] ) ); ?> Uhr</p>
			<ul>
			<?php foreach ( $st['dateien'] as $f => $r ) : ?>
				<li><strong><?php echo esc_html( $f ); ?></strong>: <?php echo esc_html( $r[0] . ( $r[1] ? ' – ' . $r[1] : '' ) ); ?></li>
			<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p>Noch kein Lauf.</p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bo_pull_now">
			<?php wp_nonce_field( 'bo_pull_now' ); ?>
			<?php submit_button( 'Jetzt synchronisieren', 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}
