<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Öffentliche Startseite [bo_startseite]
 * ------------------------------------------------------------------ */

function bo_legal_link( $slug, $label ) {
	$page = get_page_by_path( $slug );
	$url  = $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
	return '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

function bo_landing_sections() {
	$mail = bo_setting( 'support_mail' );
	$o  = '<section class="bo-numbered" id="prozess"><p class="bo-eyebrow2">01 | Prozess</p>';
	$o .= '<h2>So entsteht eine <em>Entscheidung</em>.</h2>' . do_shortcode( '[bo_grafik typ="trichter"]' ) . '<div class="bo-steps4">';
	$o .= '<div class="bo-tile"><span class="n">SCHRITT 1</span><h3>Markt</h3><p>Drei-Trend-Matrix aus lang-, mittel- und kurzfristigem Trend. Steht die Ampel auf Rot, wird nichts Neues gekauft.</p></div>';
	$o .= '<div class="bo-tile"><span class="n">SCHRITT 2</span><h3>Branche</h3><p>Nur Branchen mit positiver relativer Stärke kommen in die engere Wahl.</p></div>';
	$o .= '<div class="bo-tile"><span class="n">SCHRITT 3</span><h3>Einzelwert</h3><p>Der Stage-2-Screener liefert neue Ausbrüche aus einer Basis, weltweit und branchenunabhängig.</p></div>';
	$o .= '<div class="bo-tile"><span class="n">SCHRITT 4</span><h3>Entscheidung</h3><p>Kaufplan und Stop stehen vor dem Einstieg fest. Vermögensschutz geht vor.</p></div>';
	$o .= '</div>' . do_shortcode( '[bo_grafik typ="stages"]' ) . '</section>';

	$o .= '<section class="bo-numbered" id="inhalte"><p class="bo-eyebrow2">02 | Inhalte</p>';
	$o .= '<h2>Alles, was Sie für die <em>wöchentliche Entscheidung</em> brauchen.</h2><div class="bo-steps3">';
	$o .= '<div class="bo-tile"><h3>Newsletter</h3><p>Die wöchentliche Einschätzung zu Leitindizes, Branchenstärke und Marktphase. Alle Ausgaben im Archiv.</p></div>';
	$o .= '<div class="bo-tile"><h3>Marktampel</h3><p>Die Drei-Trend-Matrix mit Aktien-Survey und Hinweisen, jede Woche neu berechnet.</p></div>';
	$o .= '<div class="bo-tile"><h3>Einzelwert-Checks</h3><p>Kandidaten mit Stage, Marktfilter, Kaufpunkt und Stop. Jeder Check folgt derselben Prüfung.</p></div>';
	$o .= '</div></section>';

	$o .= '<section class="bo-numbered" id="ueber"><p class="bo-eyebrow2">03 | Dahinter</p>';
	$o .= '<h2>Alexander Korn, <em>Portfoliomanager</em>.</h2>';
	$o .= '<p class="bo-lead2">Portfoliomanager und Gesellschafter der UV Unternehmervermögen in Rosenheim. Seit über 30 Jahren an den Börsen, mit einem trendfolgenden Ansatz aus relativer Stärke und Sektorrotation. Diese Website betreibe ich privat.</p></section>';

	if ( $mail ) {
		$o .= '<section class="bo-numbered"><p class="bo-eyebrow2">04 | Zugang</p><h2>Noch kein <em>Zugang</em>?</h2>';
		$o .= '<p class="bo-lead2">Der Mitgliederbereich ist geschlossen. Schreiben Sie uns, wir melden uns persönlich.</p>';
		$o .= '<a class="bo-pill" href="mailto:' . esc_attr( antispambot( $mail ) ) . '">Zugang anfragen</a></section>';
	}
	return $o;
}

add_shortcode( 'bo_startseite', function () {
	$mail = bo_setting( 'support_mail' );
	$in   = is_user_logged_in();
	$cta  = $in
		? '<a class="bo-pill" href="' . esc_url( bo_page_url( 'mitglieder' ) ) . '">Zum Mitgliederbereich</a>'
		: '<a class="bo-pill" href="' . esc_url( bo_page_url( 'login' ) ) . '">Mitgliederlogin</a>' . ( $mail ? '<a class="bo-pill bo-pill-line" href="mailto:' . esc_attr( antispambot( $mail ) ) . '">Zugang anfragen</a>' : '' );
	$o  = '<div class="bo-landing"><section class="bo-hero2" style="grid-template-columns:1fr"><div>';
	$o .= '<p class="bo-eyebrow2">Börsenoase | Trendfolge nach Stan Weinstein</p>';
	$o .= '<h1>Trends erkennen.<span>Vermögen <strong>schützen</strong>.</span></h1>';
	$o .= '<p class="bo-lead2">Der Börsenbrief mit nachvollziehbarem Investmentprozess: erst der Markt, dann die Branche, dann der Einzelwert. Mit klaren Regeln für Einstieg und Stop.</p>';
	$o .= '<div class="bo-hero-cta">' . $cta . '</div></div></section>';
	$o .= bo_landing_sections() . '</div>';
	return $o;
} );

/* ------------------------------------------------------------------
 * Datenschutz-Ergänzung für den Mitgliederbereich
 * ------------------------------------------------------------------ */

add_shortcode( 'bo_datenschutz_mitglieder', function () {
	$h    = esc_html( bo_setting( 'herausgeber' ) );
	$mail = esc_html( bo_setting( 'support_mail' ) );
	return '<div class="bo-legal">'
		. '<p>Diese Hinweise ergänzen die allgemeine Datenschutzerklärung dieser Website für den geschlossenen Mitgliederbereich.</p>'
		. '<h3>Verantwortlicher</h3><p>' . $h . ', Kontakt: ' . $mail . '</p>'
		. '<h3>Verarbeitete Daten</h3><p>Benutzername, E-Mail-Adresse, Passwort (nur als verschlüsselter Hashwert), Zugangsstufe und Laufzeit des Zugangs, Zeitpunkt der letzten Anmeldung sowie technisch notwendige Verbindungsdaten (IP-Adresse) in den Server-Logs des Hosters.</p>'
		. '<h3>Zwecke und Rechtsgrundlagen</h3><p>Die Daten werden zur Bereitstellung des Mitgliederbereichs und zur Verwaltung Ihres Zugangs verarbeitet (Art. 6 Abs. 1 lit. b DSGVO) sowie zur Sicherheit des Angebots, etwa zur Abwehr von Passwort-Angriffen (Art. 6 Abs. 1 lit. f DSGVO).</p>'
		. '<h3>Cookies</h3><p>Bei der Anmeldung setzt WordPress technisch notwendige Cookies, um Ihre Sitzung zu erkennen. Sie sind für den Login erforderlich. Tracking- oder Werbe-Cookies setzt der Mitgliederbereich nicht. Es werden keine externen Schriften oder Dienste nachgeladen.</p>'
		. '<h3>Speicherdauer</h3><p>Ihre Daten werden gelöscht, sobald der Zugang beendet ist und keine gesetzlichen Aufbewahrungspflichten entgegenstehen.</p>'
		. '<h3>Ihre Rechte</h3><p>Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch sowie das Recht, sich bei einer Datenschutz-Aufsichtsbehörde zu beschweren.</p>'
		. '</div>';
} );

/* ------------------------------------------------------------------
 * Menü einmalig anlegen (wird nicht automatisch einem Themenbereich zugewiesen)
 * ------------------------------------------------------------------ */

function bo_create_menu() {
	if ( get_option( 'bo_menu_created' ) ) {
		return;
	}
	$name = 'Börsenoase Mitglieder';
	if ( wp_get_nav_menu_object( $name ) ) {
		update_option( 'bo_menu_created', 1 );
		return;
	}
	$menu_id = wp_create_nav_menu( $name );
	if ( is_wp_error( $menu_id ) ) {
		return;
	}
	foreach ( array( 'start', 'newsletter', 'investmentprozess', 'marktampel', 'stage-2-top-50', 'tagesradar', 'einzelwert-checks', 'mitglieder' ) as $slug ) {
		$id = bo_page_id( $slug );
		if ( $id ) {
			wp_update_nav_menu_item( $menu_id, 0, array(
				'menu-item-object-id' => $id,
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			) );
		}
	}
	update_option( 'bo_menu_created', 1 );
}
add_action( 'init', 'bo_create_menu', 30 );

/* Seite "Tagesradar" nachträglich ins bestehende Menü aufnehmen (einmalig) */
add_action( 'init', function () {
	if ( get_option( 'bo_menu_radar' ) ) {
		return;
	}
	$menu = wp_get_nav_menu_object( 'Börsenoase Mitglieder' );
	$id   = bo_page_id( 'tagesradar' );
	if ( ! $menu || ! $id ) {
		return;
	}
	wp_update_nav_menu_item( $menu->term_id, 0, array(
		'menu-item-object-id' => $id,
		'menu-item-object'    => 'page',
		'menu-item-type'      => 'post_type',
		'menu-item-status'    => 'publish',
	) );
	update_option( 'bo_menu_radar', 1 );
}, 40 );

/* Seiten "Tagesübersicht" und "Trading" nachträglich ins bestehende Menü aufnehmen (einmalig) */
add_action( 'init', function () {
	if ( get_option( 'bo_menu_trading' ) ) {
		return;
	}
	$menu = wp_get_nav_menu_object( 'Börsenoase Mitglieder' );
	if ( ! $menu ) {
		return;
	}
	foreach ( array( 'uebersicht', 'trading' ) as $slug ) {
		$id = bo_page_id( $slug );
		if ( $id ) {
			wp_update_nav_menu_item( $menu->term_id, 0, array(
				'menu-item-object-id' => $id,
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			) );
		}
	}
	update_option( 'bo_menu_trading', 1 );
}, 45 );
