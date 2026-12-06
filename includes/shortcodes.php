<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Hilfsfunktionen
 * ------------------------------------------------------------------ */

function bo_ampel_label( $v ) {
	$map = array( 'positiv' => 'Positiv', 'moderat_positiv' => 'Moderat positiv', 'neutral' => 'Neutral', 'moderat_negativ' => 'Moderat negativ', 'negativ' => 'Negativ' );
	return isset( $map[ $v ] ) ? $map[ $v ] : 'Neutral';
}

function bo_marktampel_html() {
	// Automatisch eingespielte Daten haben Vorrang vor den manuellen Einstellungen.
	$feed = function_exists( 'bo_feed_get' ) ? bo_feed_get( 'marktampel' ) : null;
	if ( $feed ) {
		return bo_marktampel_from_feed( $feed );
	}
	$s    = bo_get_settings();
	$rows = array( 'ampel_lang' => 'Langfristig', 'ampel_mittel' => 'Mittelfristig', 'ampel_kurz' => 'Kurzfristig' );
	$html = '<section class="bo-ampel" aria-label="Marktampel"><div class="bo-ampel-head"><h3>Marktampel</h3>';
	if ( $s['ampel_datum'] ) {
		$html .= '<span class="bo-muted">Stand ' . esc_html( $s['ampel_datum'] ) . '</span>';
	}
	$html .= '</div><div class="bo-ampel-grid">';
	foreach ( $rows as $k => $label ) {
		$v     = in_array( $s[ $k ], array( 'positiv', 'moderat_positiv', 'neutral', 'moderat_negativ', 'negativ' ), true ) ? $s[ $k ] : 'neutral';
		$html .= '<div class="bo-ampel-item bo-ampel-' . esc_attr( $v ) . '"><span class="bo-dot" aria-hidden="true"></span><span class="bo-ampel-label">' . esc_html( $label ) . '</span><strong>' . esc_html( bo_ampel_label( $v ) ) . '</strong></div>';
	}
	$html .= '</div>';
	if ( $s['ampel_kommentar'] ) {
		$html .= '<p class="bo-ampel-note">' . esc_html( $s['ampel_kommentar'] ) . '</p>';
	}
	return $html . '</section>';
}
add_shortcode( 'bo_marktampel', 'bo_marktampel_html' );

function bo_list_item( $post, $meta = '' ) {
	return '<li><a href="' . esc_url( get_permalink( $post ) ) . '"><span class="bo-li-title">' . esc_html( get_the_title( $post ) ) . '</span></a>'
		. '<span class="bo-li-meta">' . esc_html( $meta ? $meta : get_the_date( 'd.m.Y', $post ) ) . '</span></li>';
}

function bo_newsletter_query( $per_page, $paged = 1 ) {
	$ids = bo_newsletter_term_ids();
	if ( ! $ids ) {
		return null;
	}
	return new WP_Query( array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'category__in'        => $ids,
		'posts_per_page'      => $per_page,
		'paged'               => $paged,
		'ignore_sticky_posts' => true,
	) );
}

/* ------------------------------------------------------------------
 * [bo_dashboard]
 * ------------------------------------------------------------------ */

add_shortcode( 'bo_dashboard', function () {
	$user = wp_get_current_user();
	$out  = '<div class="bo-dash">';
	$out .= '<header class="bo-dash-head"><div><p class="bo-eyebrow">Mitgliederbereich</p><h2>Willkommen, ' . esc_html( $user->display_name ) . '</h2></div>';
	$out .= '<a class="bo-link" href="' . esc_url( wp_logout_url() ) . '">Abmelden</a></header>';
	$out .= bo_marktampel_html();
	$out .= '<div class="bo-cards">';

	// Newsletter
	$out .= '<section class="bo-card"><h3>Newsletter</h3><p class="bo-muted">Die jüngsten Ausgaben</p><ul class="bo-list">';
	$q = bo_newsletter_query( 3 );
	if ( $q && $q->have_posts() ) {
		foreach ( $q->posts as $p ) {
			$out .= bo_list_item( $p );
		}
	} else {
		$out .= '<li class="bo-muted">Noch keine Ausgabe vorhanden.</li>';
	}
	wp_reset_postdata();
	$out .= '</ul><a class="bo-btn bo-btn-small" href="' . esc_url( bo_page_url( 'newsletter' ) ) . '">Zum Newsletter-Archiv</a></section>';

	// Investmentprozess
	$out .= '<section class="bo-card"><h3>Investmentprozess</h3><p class="bo-muted">Neueste Bausteine</p><ul class="bo-list">';
	if ( bo_member_access( 2 ) ) {
		$pq = new WP_Query( array( 'post_type' => 'bo_prozess', 'posts_per_page' => 3, 'orderby' => 'date', 'order' => 'DESC', 'post_status' => 'publish' ) );
		if ( $pq->have_posts() ) {
			foreach ( $pq->posts as $p ) {
				$out .= bo_list_item( $p );
			}
		} else {
			$out .= '<li class="bo-muted">Noch keine Inhalte vorhanden.</li>';
		}
		wp_reset_postdata();
		$out .= '</ul><a class="bo-btn bo-btn-small" href="' . esc_url( bo_page_url( 'investmentprozess' ) ) . '">Zum Investmentprozess</a>';
	} else {
		$out .= '<li class="bo-muted">Nicht in Ihrem Zugang enthalten.</li></ul>';
	}
	$out .= '</section></div>';

	// Checks
	if ( bo_member_access( 2 ) ) {
		$out .= '<section class="bo-card bo-card-wide"><h3>Aktuelle Einzelwert-Checks</h3>';
		$out .= bo_checks_table( 5, '' );
		$out .= '<p><a class="bo-link" href="' . esc_url( bo_page_url( 'einzelwert-checks' ) ) . '">Alle Checks ansehen</a></p></section>';
	}
	$out .= '</div>';
	return $out;
} );

/* ------------------------------------------------------------------
 * [bo_newsletter_archiv]
 * ------------------------------------------------------------------ */

add_shortcode( 'bo_newsletter_archiv', function () {
	if ( ! bo_newsletter_term_ids() ) {
		return current_user_can( 'manage_options' )
			? '<div class="bo-notice bo-notice-err">Bitte unter Einstellungen → Börsenoase Brief die Newsletter-Kategorie wählen.</div>'
			: '';
	}
	$paged = isset( $_GET['np'] ) ? max( 1, absint( $_GET['np'] ) ) : 1;
	$q     = bo_newsletter_query( 10, $paged );
	$out   = '<div class="bo-archive">';
	if ( $q && $q->have_posts() ) {
		$out .= '<ul class="bo-posts">';
		foreach ( $q->posts as $p ) {
			$out .= '<li class="bo-post"><span class="bo-post-date">' . esc_html( get_the_date( 'd.m.Y', $p ) ) . '</span>';
			$out .= '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>';
			$ex = wp_trim_words( wp_strip_all_tags( strip_shortcodes( $p->post_excerpt ? $p->post_excerpt : $p->post_content ) ), 38 );
			if ( $ex && bo_can_view( $p ) ) {
				$out .= '<p>' . esc_html( $ex ) . '</p>';
			}
			$out .= '</li>';
		}
		$out .= '</ul>';
		$links = paginate_links( array(
			'base'      => add_query_arg( 'np', '%#%' ),
			'format'    => '',
			'current'   => $paged,
			'total'     => (int) $q->max_num_pages,
			'prev_text' => '‹ Neuere',
			'next_text' => 'Ältere ›',
		) );
		if ( $links ) {
			$out .= '<nav class="bo-pagination">' . $links . '</nav>';
		}
	} else {
		$out .= '<p class="bo-muted">Noch keine Ausgabe vorhanden.</p>';
	}
	wp_reset_postdata();
	return $out . '</div>';
} );

/* ------------------------------------------------------------------
 * [bo_prozess_uebersicht]
 * ------------------------------------------------------------------ */

add_shortcode( 'bo_prozess_uebersicht', function () {
	$terms = get_terms( array( 'taxonomy' => 'bo_bereich', 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}
	$out = '<div class="bo-process">';
	$out .= '<section class="bo-card bo-card-wide"><h3>Live-Auswertungen</h3><p class="bo-muted">Automatisch aktualisiert aus dem Investmentprozess.</p><ul class="bo-list">'
		. '<li><a href="' . esc_url( bo_page_url( 'marktampel' ) ) . '"><span class="bo-li-title">Marktampel: Drei-Trend-Matrix und Survey</span></a><span class="bo-li-meta">wöchentlich</span></li>'
		. '<li><a href="' . esc_url( bo_page_url( 'stage-2-top-50' ) ) . '"><span class="bo-li-title">Stage-2-Top-50: neue Ausbrüche nach Weinstein</span></a><span class="bo-li-meta">täglich</span></li>'
		. '<li><a href="' . esc_url( bo_page_url( 'tagesradar' ) ) . '"><span class="bo-li-title">Tagesradar: Kaufpunkte und Lauerpositionen</span></a><span class="bo-li-meta">täglich</span></li>'
		. '<li><a href="' . esc_url( bo_page_url( 'trading' ) ) . '"><span class="bo-li-title">Trading: Marktfenster und Bounce-Kandidaten</span></a><span class="bo-li-meta">täglich</span></li>'
		. '<li><a href="' . esc_url( bo_page_url( 'uebersicht' ) ) . '"><span class="bo-li-title">Tagesübersicht aller Auswertungen</span></a><span class="bo-li-meta">täglich</span></li>'
		. '</ul></section>';
	foreach ( $terms as $t ) {
		$q = new WP_Query( array(
			'post_type'      => 'bo_prozess',
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			'tax_query'      => array( array( 'taxonomy' => 'bo_bereich', 'field' => 'term_id', 'terms' => $t->term_id ) ),
		) );
		$out .= '<section class="bo-card"><h3>' . esc_html( $t->name ) . '</h3>';
		if ( $t->description ) {
			$out .= '<p class="bo-muted">' . esc_html( $t->description ) . '</p>';
		}
		$out .= '<ul class="bo-list">';
		if ( $q->have_posts() ) {
			foreach ( $q->posts as $p ) {
				$out .= bo_list_item( $p );
			}
		} else {
			$out .= '<li class="bo-muted">Noch keine Inhalte.</li>';
		}
		$out .= '</ul>';
		if ( $q->found_posts > 8 ) {
			$out .= '<a class="bo-link" href="' . esc_url( get_term_link( $t ) ) . '">Alle ' . (int) $q->found_posts . ' anzeigen</a>';
		}
		$out .= '</section>';
		wp_reset_postdata();
	}
	return $out . '</div>';
} );

/* ------------------------------------------------------------------
 * [bo_checks] – Tabelle der Einzelwert-Checks
 * ------------------------------------------------------------------ */

function bo_checks_table( $limit = 50, $status = '' ) {
	$args = array(
		'post_type'      => 'bo_check',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( $status && in_array( $status, bo_check_status_options(), true ) ) {
		$args['meta_query'] = array( array( 'key' => '_bo_c_status', 'value' => $status ) );
	}
	$q = new WP_Query( $args );
	if ( ! $q->have_posts() ) {
		return '<p class="bo-muted">Keine Checks vorhanden.</p>';
	}
	$out = '<div class="bo-table-wrap"><table class="bo-table"><thead><tr><th>Datum</th><th>Wert</th><th>Stage</th><th>Status</th><th>Kaufpunkt</th><th>Stop</th></tr></thead><tbody>';
	foreach ( $q->posts as $p ) {
		$g  = function ( $k ) use ( $p ) {
			return get_post_meta( $p->ID, '_bo_c_' . $k, true );
		};
		$st = $g( 'status' );
		$out .= '<tr><td>' . esc_html( $g( 'datum' ) ? $g( 'datum' ) : get_the_date( 'd.m.Y', $p ) ) . '</td>'
			. '<td><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a>' . ( $g( 'ticker' ) ? ' <span class="bo-muted">' . esc_html( $g( 'ticker' ) ) . '</span>' : '' ) . '</td>'
			. '<td>' . ( $g( 'stage' ) ? esc_html( 'S' . $g( 'stage' ) ) : '–' ) . '</td>'
			. '<td><span class="bo-chip bo-chip-' . esc_attr( sanitize_html_class( strtolower( $st ) ) ) . '">' . esc_html( $st ) . '</span></td>'
			. '<td>' . esc_html( $g( 'einstieg' ) ? $g( 'einstieg' ) : '–' ) . '</td>'
			. '<td>' . esc_html( $g( 'stop' ) ? $g( 'stop' ) : '–' ) . '</td></tr>';
	}
	wp_reset_postdata();
	return $out . '</tbody></table></div>';
}

add_shortcode( 'bo_checks', function () {
	$status = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
	$base   = bo_page_url( 'einzelwert-checks' );
	$out    = '<div class="bo-checks"><nav class="bo-filter" aria-label="Filter">';
	$out   .= '<a class="' . ( $status ? '' : 'is-active' ) . '" href="' . esc_url( $base ) . '">Alle</a>';
	foreach ( bo_check_status_options() as $o ) {
		$out .= '<a class="' . ( $o === $status ? 'is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'status', rawurlencode( $o ), $base ) ) . '">' . esc_html( $o ) . '</a>';
	}
	$out .= '</nav>' . bo_checks_table( 100, $status ) . '</div>';
	return $out;
} );

/* ------------------------------------------------------------------
 * [bo_disclaimer]
 * ------------------------------------------------------------------ */

add_shortcode( 'bo_disclaimer', function () {
	$h = esc_html( bo_setting( 'herausgeber' ) );
	$k = esc_html( bo_setting( 'interessenkonflikt' ) );
	return '<div class="bo-legal">'
		. '<h3>Herausgeber</h3><p>' . $h . '</p>'
		. '<h3>Keine Anlageberatung</h3><p>Die Inhalte dieses Angebots dienen ausschließlich Informationszwecken. Sie stellen weder eine individuelle Anlageberatung noch eine Aufforderung oder ein Angebot zum Kauf oder Verkauf von Wertpapieren oder anderen Finanzinstrumenten dar. Sie berücksichtigen nicht die persönlichen Verhältnisse, Kenntnisse, Ziele oder die Risikotragfähigkeit einzelner Leser.</p>'
		. '<h3>Risikohinweis</h3><p>Anlagen an den Kapitalmärkten sind mit Risiken verbunden, einschließlich des Risikos eines Totalverlusts. Hebelprodukte und Einzelwerte mit geringer Marktkapitalisierung unterliegen besonders hohen Schwankungen. Die Wertentwicklung der Vergangenheit ist kein verlässlicher Indikator für künftige Ergebnisse. Stop-Marken und Kaufpunkte sind Orientierungswerte; eine Ausführung zu diesen Kursen ist nicht gewährleistet.</p>'
		. '<h3>Interessenkonflikte</h3><p>' . $k . '</p>'
		. '<h3>Quellen und Aktualität</h3><p>Die Auswertungen beruhen auf Kursdaten Dritter, die für Genauigkeit und Vollständigkeit nicht garantiert werden können. Alle Angaben geben den Stand zum jeweils genannten Datum wieder und werden nicht laufend aktualisiert.</p>'
		. '<h3>Urheberrecht</h3><p>Alle Inhalte sind urheberrechtlich geschützt. Weitergabe, Vervielfältigung und Veröffentlichung, auch auszugsweise, sind ohne schriftliche Zustimmung nicht gestattet.</p>'
		. '</div>';
} );
