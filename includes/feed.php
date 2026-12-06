<?php
/**
 * Daten-Feed: Marktampel und Stage-2-Top-50 werden von außen (Push-Skript) per REST eingespielt.
 * Authentifizierung über WordPress-Anwendungspasswörter, Rolle "Feed-Bot".
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BO_FEED_MAX_BYTES', 400000 );

/* ------------------------------------------------------------------
 * Bereinigung und Prüfung der Eingangsdaten
 * ------------------------------------------------------------------ */

function bo_f_str( $v, $max = 200 ) {
	$v = is_scalar( $v ) ? (string) $v : '';
	$v = sanitize_text_field( $v );
	return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max ) : substr( $v, 0, $max );
}

function bo_f_num( $v ) {
	return ( is_int( $v ) || is_float( $v ) || ( is_string( $v ) && is_numeric( $v ) ) ) ? (float) $v : null;
}

function bo_f_int( $v, $default = 0 ) {
	return ( is_int( $v ) || is_float( $v ) || ( is_string( $v ) && is_numeric( $v ) ) ) ? (int) round( (float) $v ) : $default;
}

function bo_f_enum( $v, $allowed, $default ) {
	return in_array( $v, $allowed, true ) ? $v : $default;
}

function bo_f_date( $v ) {
	return ( is_string( $v ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) && strtotime( $v ) ) ? $v : '';
}

function bo_feed_clean_marktampel( $d ) {
	$datum = bo_f_date( isset( $d['datum'] ) ? $d['datum'] : '' );
	if ( '' === $datum ) {
		return new WP_Error( 'bo_feed', 'Feld "datum" (YYYY-MM-DD) fehlt oder ist ungültig.' );
	}
	$out = array(
		'datum'      => $datum,
		'stand'      => bo_f_str( isset( $d['stand'] ) ? $d['stand'] : '', 240 ),
		'kommentar'  => bo_f_str( isset( $d['kommentar'] ) ? $d['kommentar'] : '', 600 ),
		'horizonte'  => array(),
		'survey'     => array(),
	);
	foreach ( array( 'langfristig', 'mittelfristig', 'kurzfristig' ) as $h ) {
		if ( empty( $d['horizonte'][ $h ] ) || ! is_array( $d['horizonte'][ $h ] ) ) {
			return new WP_Error( 'bo_feed', 'Horizont fehlt: ' . $h );
		}
		$x     = $d['horizonte'][ $h ];
		$stufe = isset( $x['stufe'] ) ? $x['stufe'] : '';
		if ( ! in_array( $stufe, array( 'positiv', 'moderat_positiv', 'neutral', 'moderat_negativ', 'negativ' ), true ) ) {
			return new WP_Error( 'bo_feed', 'Ungültige Stufe bei ' . $h . ' (erlaubt: positiv, moderat_positiv, neutral, moderat_negativ, negativ).' );
		}
		$sig = array();
		if ( ! empty( $x['signale'] ) && is_array( $x['signale'] ) ) {
			foreach ( array_slice( $x['signale'], 0, 40 ) as $s ) {
				if ( ! is_array( $s ) ) {
					continue;
				}
				$sig[] = array(
					'signal'  => bo_f_str( isset( $s['signal'] ) ? $s['signal'] : '', 160 ),
					'wert'    => bo_f_num( isset( $s['wert'] ) ? $s['wert'] : null ),
					'quelle'  => bo_f_str( isset( $s['quelle'] ) ? $s['quelle'] : '', 20 ),
					'hinweis' => bo_f_str( isset( $s['hinweis'] ) ? $s['hinweis'] : '', 160 ),
				);
			}
		}
		$out['horizonte'][ $h ] = array(
			'stufe'   => $stufe,
			'score'   => bo_f_num( isset( $x['score'] ) ? $x['score'] : null ),
			'signale' => $sig,
		);
	}
	if ( ! empty( $d['survey'] ) && is_array( $d['survey'] ) ) {
		foreach ( array_slice( $d['survey'], 0, 8 ) as $s ) {
			if ( ! is_array( $s ) ) {
				continue;
			}
			$out['survey'][] = array(
				'name'        => bo_f_str( isset( $s['name'] ) ? $s['name'] : '', 40 ),
				'woche'       => bo_f_str( isset( $s['woche'] ) ? $s['woche'] : '', 40 ),
				'anteil_s12'  => bo_f_num( isset( $s['anteil_s12'] ) ? $s['anteil_s12'] : null ),
				'schwelle_pos' => bo_f_num( isset( $s['schwelle_pos'] ) ? $s['schwelle_pos'] : null ),
				'schwelle_neg' => bo_f_num( isset( $s['schwelle_neg'] ) ? $s['schwelle_neg'] : null ),
			);
		}
	}
	return $out;
}

function bo_feed_clean_s2( $d ) {
	$woche = bo_f_date( isset( $d['woche'] ) ? $d['woche'] : '' );
	if ( '' === $woche ) {
		return new WP_Error( 'bo_feed', 'Feld "woche" (Wochenschluss, YYYY-MM-DD) fehlt oder ist ungültig.' );
	}
	if ( empty( $d['rows'] ) || ! is_array( $d['rows'] ) ) {
		return new WP_Error( 'bo_feed', 'Feld "rows" fehlt oder ist leer.' );
	}
	$out = array(
		'woche'         => $woche,
		'tag'           => bo_f_date( isset( $d['tag'] ) ? $d['tag'] : '' ),
		'regel'         => bo_f_int( isset( $d['regel'] ) ? $d['regel'] : 0 ),
		'gescannt'      => bo_f_int( isset( $d['gescannt'] ) ? $d['gescannt'] : 0 ),
		'treffer_woche' => bo_f_int( isset( $d['treffer_woche'] ) ? $d['treffer_woche'] : 0 ),
		'treffer_jung'  => bo_f_int( isset( $d['treffer_jung'] ) ? $d['treffer_jung'] : 0 ),
		'vollstaendig'  => ! empty( $d['vollstaendig'] ) ? 1 : 0,
		'rows'          => array(),
		'ereignisse'    => array(),
	);
	foreach ( array_slice( $d['rows'], 0, 100 ) as $r ) {
		if ( ! is_array( $r ) || empty( $r['symbol'] ) ) {
			continue;
		}
		$out['rows'][] = array(
			'rang'   => bo_f_int( isset( $r['rang'] ) ? $r['rang'] : 0 ),
			'symbol' => bo_f_str( $r['symbol'], 40 ),
			'name'   => bo_f_str( isset( $r['name'] ) ? $r['name'] : '', 80 ),
			'region' => bo_f_str( isset( $r['region'] ) ? $r['region'] : '', 20 ),
			'score'  => bo_f_num( isset( $r['score'] ) ? $r['score'] : null ),
			'signal' => bo_f_enum( bo_f_int( isset( $r['signal'] ) ? $r['signal'] : 0 ), array( 0, 1, 2 ), 0 ),
			'typ'    => bo_f_enum( bo_f_int( isset( $r['typ'] ) ? $r['typ'] : 0 ), array( 0, 1, 2 ), 0 ),
			'wochen' => bo_f_int( isset( $r['wochen'] ) ? $r['wochen'] : 0 ),
			'vol'    => bo_f_num( isset( $r['vol'] ) ? $r['vol'] : null ),
			'mrs'    => bo_f_int( isset( $r['mrs'] ) ? $r['mrs'] : 0 ),
			'ext'    => bo_f_int( isset( $r['ext'] ) ? $r['ext'] : 0 ),
			'dist2'  => bo_f_int( isset( $r['dist2'] ) ? $r['dist2'] : 0 ),
			'alter'  => bo_f_enum( isset( $r['alter'] ) ? $r['alter'] : '', array( 'jung', 'reif' ), '' ),
		);
	}
	if ( ! $out['rows'] ) {
		return new WP_Error( 'bo_feed', 'Keine gültigen Zeilen in "rows".' );
	}
	$arten = array( 'Neu', 'Neues Signal', 'Raus', 'Vorläufig neu', 'Vorläufig neues Signal', 'Gefährdet' );
	if ( ! empty( $d['ereignisse'] ) && is_array( $d['ereignisse'] ) ) {
		foreach ( array_slice( $d['ereignisse'], 0, 200 ) as $e ) {
			if ( ! is_array( $e ) || empty( $e['symbol'] ) || ! isset( $e['art'] ) || ! in_array( $e['art'], $arten, true ) ) {
				continue;
			}
			$out['ereignisse'][] = array(
				'art'    => $e['art'],
				'symbol' => bo_f_str( $e['symbol'], 40 ),
				'name'   => bo_f_str( isset( $e['name'] ) ? $e['name'] : '', 80 ),
				'grund'  => bo_f_str( isset( $e['grund'] ) ? $e['grund'] : '', 160 ),
				'rang'   => bo_f_int( isset( $e['rang'] ) ? $e['rang'] : 0 ),
			);
		}
	}
	return $out;
}

/* ------------------------------------------------------------------
 * REST-Schnittstelle
 * ------------------------------------------------------------------ */

function bo_feed_can_push() {
	return current_user_can( 'bo_push_feed' ) || current_user_can( 'manage_options' );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'boersenoase/v1', '/feed/(?P<key>marktampel|s2)', array(
		array(
			'methods'             => 'POST',
			'callback'            => 'bo_feed_receive',
			'permission_callback' => 'bo_feed_can_push',
		),
		array(
			'methods'             => 'GET',
			'callback'            => 'bo_feed_status',
			'permission_callback' => 'bo_feed_can_push',
		),
	) );
} );

function bo_feed_receive( WP_REST_Request $req ) {
	$key  = $req['key'];
	$body = $req->get_body();
	if ( strlen( $body ) > BO_FEED_MAX_BYTES ) {
		return new WP_Error( 'bo_feed_size', 'Daten zu groß.', array( 'status' => 413 ) );
	}
	$data = json_decode( $body, true );
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'bo_feed_json', 'Kein gültiges JSON.', array( 'status' => 400 ) );
	}
	$clean = ( 'marktampel' === $key ) ? bo_feed_clean_marktampel( $data ) : bo_feed_clean_s2( $data );
	if ( is_wp_error( $clean ) ) {
		return new WP_Error( 'bo_feed_invalid', $clean->get_error_message(), array( 'status' => 422 ) );
	}
	$now = time();
	update_option( 'bo_feed_' . $key, array( 'updated' => $now, 'data' => $clean ), false );
	return array(
		'ok'      => true,
		'key'     => $key,
		'updated' => gmdate( 'c', $now ),
		'rows'    => isset( $clean['rows'] ) ? count( $clean['rows'] ) : null,
	);
}

function bo_feed_status( WP_REST_Request $req ) {
	$f = bo_feed_get( $req['key'] );
	return array(
		'key'     => $req['key'],
		'vorhanden' => (bool) $f,
		'updated' => $f ? gmdate( 'c', $f['updated'] ) : null,
	);
}

function bo_feed_get( $key ) {
	$f = get_option( 'bo_feed_' . $key );
	return ( is_array( $f ) && ! empty( $f['data'] ) && ! empty( $f['updated'] ) ) ? $f : null;
}

/* ------------------------------------------------------------------
 * Anzeige
 * ------------------------------------------------------------------ */

function bo_feed_meta_html( $f, $max_days, $label ) {
	$age_days = ( time() - (int) $f['updated'] ) / DAY_IN_SECONDS;
	$html     = '<p class="bo-muted bo-feed-meta">' . esc_html( $label ) . ' · aktualisiert ' . esc_html( wp_date( 'd.m.Y, H:i', (int) $f['updated'] ) ) . ' Uhr</p>';
	if ( $age_days > $max_days ) {
		$html .= '<div class="bo-notice bo-notice-err" role="alert">Achtung: Die Daten wurden seit ' . (int) floor( $age_days ) . ' Tagen nicht aktualisiert und sind möglicherweise nicht mehr aktuell.</div>';
	}
	return $html;
}

function bo_stufe_symbol( $stufe ) {
	return array( 'positiv' => '▲', 'negativ' => '▼', 'neutral' => '●' )[ $stufe ] ?? '●';
}

function bo_marktampel_from_feed( $f ) {
	$d     = $f['data'];
	$rows  = array( 'langfristig' => 'Langfristig', 'mittelfristig' => 'Mittelfristig', 'kurzfristig' => 'Kurzfristig' );
	$html  = '<section class="bo-ampel" aria-label="Marktampel"><div class="bo-ampel-head"><h3>Marktampel</h3>';
	$html .= '<span class="bo-muted">Stand ' . esc_html( date_i18n( 'd.m.Y', strtotime( $d['datum'] ) ) ) . '</span></div><div class="bo-ampel-grid">';
	foreach ( $rows as $k => $label ) {
		$v     = $d['horizonte'][ $k ]['stufe'];
		$html .= '<div class="bo-ampel-item bo-ampel-' . esc_attr( $v ) . '"><span class="bo-dot" aria-hidden="true"></span><span class="bo-ampel-label">' . esc_html( $label ) . '</span><strong>' . esc_html( bo_ampel_label( $v ) ) . '</strong></div>';
	}
	$html .= '</div>';
	if ( $d['kommentar'] ) {
		$html .= '<p class="bo-ampel-note">' . esc_html( $d['kommentar'] ) . '</p>';
	}
	if ( ( time() - (int) $f['updated'] ) / DAY_IN_SECONDS > 9 ) {
		$html .= '<p class="bo-ampel-note">Hinweis: Letzte Aktualisierung ' . esc_html( wp_date( 'd.m.Y', (int) $f['updated'] ) ) . ', Daten möglicherweise veraltet.</p>';
	}
	return $html . '</section>';
}

/**
 * Marktfilter nach Prozessregel: lang negativ → nur beobachten;
 * lang nicht negativ und mittel nicht positiv → nur Teilpositionen; sonst Kaufkandidaten.
 */
function bo_marktfilter( $d ) {
	$lang  = $d['horizonte']['langfristig']['stufe'];
	$mittel = $d['horizonte']['mittelfristig']['stufe'];
	if ( in_array( $lang, array( 'negativ', 'moderat_negativ' ), true ) ) {
		return array( 'negativ', 'Marktfilter: Langfristig negativ (inkl. moderat negativ). Treffer nur beobachten, keine Neukäufe.' );
	}
	if ( ! in_array( $mittel, array( 'positiv', 'moderat_positiv' ), true ) ) {
		return array( 'neutral', 'Marktfilter: Mittelfristig nicht positiv. Nur Teilpositionen nach Einzelcheck.' );
	}
	return array( 'positiv', 'Marktfilter: Markt trägt. Treffer sind Kaufkandidaten für den Einzelcheck.' );
}

add_shortcode( 'bo_marktampel_detail', function () {
	$f = bo_feed_get( 'marktampel' );
	if ( ! $f ) {
		return bo_marktampel_html() . '<p class="bo-muted">Noch keine automatische Auswertung eingespielt.</p>';
	}
	$d    = $f['data'];
	$out  = '<div class="bo-dash">' . bo_marktampel_from_feed( $f ) . bo_feed_meta_html( $f, 9, 'Drei-Trend-Matrix' );
	if ( $d['stand'] ) {
		$out .= '<p class="bo-muted">' . esc_html( $d['stand'] ) . '</p>';
	}
	if ( $d['survey'] ) {
		$out .= '<section class="bo-card"><h3>Aktien-Survey (Anteil Stage 1 + 2)</h3><div class="bo-table-wrap"><table class="bo-table"><thead><tr><th>Markt</th><th>Woche</th><th>Anteil</th><th>Schwellen</th></tr></thead><tbody>';
		foreach ( $d['survey'] as $s ) {
			$sch  = ( null !== $s['schwelle_pos'] && null !== $s['schwelle_neg'] ) ? 'positiv ab ' . $s['schwelle_pos'] . ' %, negativ bis ' . $s['schwelle_neg'] . ' %' : '–';
			$out .= '<tr><td>' . esc_html( $s['name'] ) . '</td><td>' . esc_html( $s['woche'] ) . '</td><td>' . ( null !== $s['anteil_s12'] ? esc_html( number_format_i18n( $s['anteil_s12'], 1 ) ) . ' %' : '–' ) . '</td><td>' . esc_html( $sch ) . '</td></tr>';
		}
		$out .= '</tbody></table></div></section>';
	}
	$titles = array( 'langfristig' => 'Langfristiger Trend', 'mittelfristig' => 'Mittelfristiger Trend', 'kurzfristig' => 'Kurzfristiger Trend' );
	foreach ( $titles as $k => $title ) {
		$h    = $d['horizonte'][ $k ];
		$out .= '<section class="bo-card"><h3>' . esc_html( $title ) . ': ' . esc_html( bo_ampel_label( $h['stufe'] ) );
		if ( null !== $h['score'] ) {
			$out .= ' <span class="bo-muted">(Score ' . esc_html( number_format_i18n( $h['score'], 2 ) ) . ')</span>';
		}
		$out .= '</h3>';
		if ( $h['signale'] ) {
			$out .= '<details><summary>Einzelsignale anzeigen (' . count( $h['signale'] ) . ')</summary><ul class="bo-list">';
			foreach ( $h['signale'] as $s ) {
				if ( null === $s['wert'] ) {
					$sym = '–';
					$txt = 'offen';
				} elseif ( $s['wert'] > 0 ) {
					$sym = '▲';
					$txt = 'positiv';
				} elseif ( $s['wert'] < 0 ) {
					$sym = '▼';
					$txt = 'negativ';
				} else {
					$sym = '●';
					$txt = 'neutral';
				}
				$out .= '<li><span>' . esc_html( $s['signal'] ) . ( $s['hinweis'] ? ' <span class="bo-muted">(' . esc_html( $s['hinweis'] ) . ')</span>' : '' ) . '</span><span class="bo-li-meta">' . esc_html( $sym . ' ' . $txt ) . '</span></li>';
			}
			$out .= '</ul></details>';
		}
		$out .= '</section>';
	}
	return $out . '</div>';
} );

function bo_check_ticker_map() {
	$map = array();
	$q   = new WP_Query( array( 'post_type' => 'bo_check', 'post_status' => 'publish', 'posts_per_page' => 300, 'fields' => 'ids', 'no_found_rows' => true ) );
	foreach ( $q->posts as $id ) {
		$t = get_post_meta( $id, '_bo_c_ticker', true );
		if ( $t ) {
			$map[ strtoupper( $t ) ] = get_permalink( $id );
		}
	}
	return $map;
}

add_shortcode( 'bo_s2_top50', function () {
	$f = bo_feed_get( 's2' );
	if ( ! $f ) {
		return '<p class="bo-muted">Noch keine Auswertung eingespielt.</p>';
	}
	$d   = $f['data'];
	$out = '<div class="bo-s2">' . bo_feed_meta_html( $f, 4, 'Stage-2-Screener, Wochenschluss ' . date_i18n( 'd.m.Y', strtotime( $d['woche'] ) ) );

	if ( ! $d['vollstaendig'] ) {
		$out .= '<div class="bo-notice bo-notice-err" role="alert">Der letzte Lauf war unvollständig. Einzelne Märkte fehlen möglicherweise.</div>';
	}
	$m = bo_feed_get( 'marktampel' );
	if ( $m ) {
		list( $lvl, $txt ) = bo_marktfilter( $m['data'] );
		$out .= '<div class="bo-filterbox bo-filterbox-' . esc_attr( $lvl ) . '"><strong>' . esc_html( $txt ) . '</strong></div>';
	}
	$out .= '<p class="bo-muted">' . esc_html( $d['gescannt'] ) . ' Titel gescannt, ' . esc_html( $d['treffer_woche'] ) . ' Treffer, davon ' . esc_html( $d['treffer_jung'] ) . ' junge Stage 2. Dargestellt sind die besten ' . count( $d['rows'] ) . '.</p>';

	// Regionenfilter
	$region = isset( $_GET['region'] ) ? sanitize_text_field( wp_unslash( $_GET['region'] ) ) : '';
	$base   = bo_page_url( 'stage-2-top-50' );
	$out   .= '<nav class="bo-filter" aria-label="Region">';
	$out   .= '<a class="' . ( $region ? '' : 'is-active' ) . '" href="' . esc_url( $base ) . '">Alle</a>';
	foreach ( array( 'USA', 'Europa', 'Japan', 'Asien' ) as $r ) {
		$out .= '<a class="' . ( $r === $region ? 'is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'region', rawurlencode( $r ), $base ) ) . '">' . esc_html( $r ) . '</a>';
	}
	$out .= '</nav>';

	$tick = bo_check_ticker_map();
	$sig  = array( 2 => 'Volumen ≥ 2×', 1 => 'ohne Volumen', 0 => '–' );
	$typ  = array( 1 => 'Erstausbruch', 2 => 'Fortsetzung', 0 => '–' );
	$out .= '<div class="bo-table-wrap"><table class="bo-table"><thead><tr><th>#</th><th>Wert</th><th>Region</th><th>Score</th><th>Signal</th><th>Typ</th><th>Wochen</th><th>RS</th><th>MA30</th><th>2J-Hoch</th></tr></thead><tbody>';
	$n    = 0;
	foreach ( $d['rows'] as $r ) {
		if ( $region && $r['region'] !== $region ) {
			continue;
		}
		$n++;
		$name = $r['name'] ? $r['name'] : $r['symbol'];
		$cell = esc_html( $name ) . ' <span class="bo-muted">' . esc_html( $r['symbol'] ) . '</span>';
		$key  = strtoupper( $r['symbol'] );
		if ( isset( $tick[ $key ] ) ) {
			$cell = '<a href="' . esc_url( $tick[ $key ] ) . '">' . esc_html( $name ) . '</a> <span class="bo-muted">' . esc_html( $r['symbol'] ) . '</span> <span class="bo-chip bo-chip-gekauft">Check</span>';
		}
		$out .= '<tr><td>' . esc_html( $r['rang'] ) . '</td><td>' . $cell . '</td><td>' . esc_html( $r['region'] ) . '</td>'
			. '<td>' . ( null !== $r['score'] ? esc_html( number_format_i18n( $r['score'], 1 ) ) : '–' ) . '</td>'
			. '<td>' . esc_html( $sig[ $r['signal'] ] ) . '</td><td>' . esc_html( $typ[ $r['typ'] ] ) . '</td>'
			. '<td>' . esc_html( $r['wochen'] ) . '</td><td>' . esc_html( $r['mrs'] ) . '</td>'
			. '<td>' . esc_html( $r['ext'] ) . ' %</td><td>' . esc_html( $r['dist2'] ) . ' %</td></tr>';
	}
	if ( 0 === $n ) {
		$out .= '<tr><td colspan="10" class="bo-muted">Keine Treffer in dieser Region.</td></tr>';
	}
	$out .= '</tbody></table></div>';

	// Ereignisse
	if ( $d['ereignisse'] ) {
		$groups = array();
		foreach ( $d['ereignisse'] as $e ) {
			$groups[ $e['art'] ][] = $e;
		}
		$out .= '<div class="bo-cards">';
		foreach ( array( 'Neu', 'Neues Signal', 'Raus', 'Vorläufig neu', 'Gefährdet' ) as $art ) {
			if ( empty( $groups[ $art ] ) ) {
				continue;
			}
			$out .= '<section class="bo-card"><h3>' . esc_html( $art ) . ' <span class="bo-muted">(' . count( $groups[ $art ] ) . ')</span></h3><ul class="bo-list">';
			foreach ( array_slice( $groups[ $art ], 0, 15 ) as $e ) {
				$out .= '<li><span>' . esc_html( $e['name'] ? $e['name'] : $e['symbol'] ) . ' <span class="bo-muted">' . esc_html( $e['symbol'] ) . '</span></span><span class="bo-li-meta">' . esc_html( $e['grund'] ) . '</span></li>';
			}
			$out .= '</ul></section>';
		}
		$out .= '</div>';
	}
	$out .= '<aside class="bo-disclaimer"><p>Ergebnis eines regelbasierten Screenings (Ausbruch über das 20-Wochen-Basishoch bei steigender 30-Wochen-Linie). Es ist keine Kauf- oder Verkaufsempfehlung. Vor jeder Entscheidung folgt der Einzelcheck nach Markt, Branche und Aktie. Vorläufige Signale der laufenden Woche können bis zum Wochenschluss entfallen.</p></aside>';
	return $out . '</div>';
} );

/* ------------------------------------------------------------------
 * Tagesradar und Kaufsignale der Woche (radar.json)
 * ------------------------------------------------------------------ */

function bo_feed_clean_radar_pos( $x ) {
	if ( ! is_array( $x ) || empty( $x['symbol'] ) ) {
		return null;
	}
	return array(
		'symbol'   => bo_f_str( $x['symbol'], 40 ),
		'name'     => bo_f_str( isset( $x['name'] ) ? $x['name'] : '', 80 ),
		'branche'  => bo_f_str( isset( $x['branche'] ) ? $x['branche'] : '', 80 ),
		'liste'    => bo_f_str( isset( $x['liste'] ) ? $x['liste'] : '', 80 ),
		'setup'    => bo_f_str( isset( $x['setup'] ) ? $x['setup'] : '', 8 ),
		'trigger'  => bo_f_num( isset( $x['trigger'] ) ? $x['trigger'] : null ),
		'stop'     => bo_f_num( isset( $x['stop'] ) ? $x['stop'] : null ),
		'schluss'  => bo_f_num( isset( $x['schluss'] ) ? $x['schluss'] : null ),
		'abstand'  => bo_f_num( isset( $x['abstand'] ) ? $x['abstand'] : null ),
		'risiko'   => bo_f_num( isset( $x['risiko'] ) ? $x['risiko'] : null ),
		'seit_text' => bo_f_str( isset( $x['seit_text'] ) ? $x['seit_text'] : '', 80 ),
		'grund'    => bo_f_str( isset( $x['grund'] ) ? $x['grund'] : '', 160 ),
	);
}

function bo_feed_clean_radar( $d ) {
	$datum = bo_f_date( isset( $d['datum'] ) ? $d['datum'] : '' );
	if ( '' === $datum ) {
		return new WP_Error( 'bo_feed', 'Feld "datum" fehlt oder ist ungültig.' );
	}
	$out = array(
		'datum'      => $datum,
		'status'     => bo_f_str( isset( $d['status'] ) ? $d['status'] : '', 20 ),
		'vorlaeufig' => bo_f_str( isset( $d['vorlaeufig'] ) ? $d['vorlaeufig'] : '', 80 ),
		'screening_woche' => bo_f_date( isset( $d['screening_woche'] ) ? $d['screening_woche'] : '' ),
		'benchmarks' => array(),
		'ausgeloest' => array(),
		'lauer'      => array(),
		'gestrichen' => array(),
		'kaufsignale' => array( 'woche' => '', 'zeilen' => array() ),
	);
	foreach ( array_slice( isset( $d['benchmarks'] ) && is_array( $d['benchmarks'] ) ? $d['benchmarks'] : array(), 0, 12 ) as $b ) {
		if ( ! is_array( $b ) || empty( $b['marke'] ) ) {
			continue;
		}
		$ev = array();
		foreach ( isset( $b['ereignisse'] ) && is_array( $b['ereignisse'] ) ? $b['ereignisse'] : array() as $e ) {
			$ev[] = bo_f_str( $e, 80 );
		}
		$out['benchmarks'][] = array(
			'marke'  => bo_f_str( $b['marke'], 40 ),
			'schluss' => bo_f_num( isset( $b['schluss'] ) ? $b['schluss'] : null ),
			'abstand_sma50'  => bo_f_num( isset( $b['abstand_sma50'] ) ? $b['abstand_sma50'] : null ),
			'abstand_sma200' => bo_f_num( isset( $b['abstand_sma200'] ) ? $b['abstand_sma200'] : null ),
			'ereignisse' => $ev,
		);
	}
	foreach ( array( 'ausgeloest', 'lauer', 'gestrichen' ) as $k ) {
		foreach ( array_slice( isset( $d[ $k ] ) && is_array( $d[ $k ] ) ? $d[ $k ] : array(), 0, 60 ) as $x ) {
			$r = bo_feed_clean_radar_pos( $x );
			if ( $r ) {
				if ( 'ausgeloest' === $k ) {
					$r['haelt'] = ! empty( $x['haelt'] );
				}
				$out[ $k ][] = $r;
			}
		}
	}
	if ( ! empty( $d['kaufsignale']['zeilen'] ) && is_array( $d['kaufsignale']['zeilen'] ) ) {
		$out['kaufsignale']['woche'] = bo_f_date( isset( $d['kaufsignale']['woche'] ) ? $d['kaufsignale']['woche'] : '' );
		foreach ( array_slice( $d['kaufsignale']['zeilen'], 0, 60 ) as $r ) {
			if ( ! is_array( $r ) || empty( $r['symbol'] ) ) {
				continue;
			}
			$out['kaufsignale']['zeilen'][] = array(
				'symbol'  => bo_f_str( $r['symbol'], 40 ),
				'name'    => bo_f_str( isset( $r['name'] ) ? $r['name'] : '', 80 ),
				'gruppe'  => bo_f_str( isset( $r['gruppe'] ) ? $r['gruppe'] : '', 80 ),
				'setup'   => bo_f_str( isset( $r['setup'] ) ? $r['setup'] : '', 8 ),
				'phase'   => bo_f_str( isset( $r['phase'] ) ? $r['phase'] : '', 60 ),
				'kurs'    => bo_f_num( isset( $r['kurs'] ) ? $r['kurs'] : null ),
				'trigger' => bo_f_num( isset( $r['trigger'] ) ? $r['trigger'] : null ),
				'stop'    => bo_f_num( isset( $r['stop'] ) ? $r['stop'] : null ),
			);
		}
	}
	return $out;
}

function bo_zahl( $v, $dez = 2 ) {
	return null === $v ? '–' : esc_html( number_format_i18n( $v, $dez ) );
}

function bo_radar_tabelle( $rows, $kopf_extra = '' ) {
	if ( ! $rows ) {
		return '<p class="bo-muted">Keine Einträge.</p>';
	}
	$h = '<div class="bo-table-wrap"><table class="bo-table"><thead><tr><th>Wert</th><th>Setup</th><th>Kauf-Trigger</th><th>Stop</th><th>Schluss</th><th>Abstand</th><th>Risiko</th><th>Stand</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$h .= '<tr><td>' . esc_html( $r['name'] ? $r['name'] : $r['symbol'] ) . ' <span class="bo-muted">' . esc_html( $r['symbol'] ) . '</span>'
			. ( $r['branche'] ? '<br><span class="bo-muted">' . esc_html( $r['branche'] ) . '</span>' : '' ) . '</td>'
			. '<td>' . esc_html( $r['setup'] ) . '</td><td>' . bo_zahl( $r['trigger'] ) . '</td><td>' . bo_zahl( $r['stop'] ) . '</td><td>' . bo_zahl( $r['schluss'] ) . '</td>'
			. '<td>' . ( null !== $r['abstand'] ? bo_zahl( $r['abstand'] ) . ' %' : '–' ) . '</td><td>' . ( null !== $r['risiko'] ? bo_zahl( $r['risiko'], 1 ) . ' %' : '–' ) . '</td>'
			. '<td>' . esc_html( $r['seit_text'] ) . '</td></tr>';
	}
	return $h . '</tbody></table></div>';
}

add_shortcode( 'bo_tagesradar', function () {
	$f = bo_feed_get( 'radar' );
	if ( ! $f ) {
		return '<p class="bo-muted">Noch keine Auswertung eingespielt.</p>';
	}
	$d   = $f['data'];
	$out = '<div class="bo-dash">' . bo_feed_meta_html( $f, 5, 'Tagesradar, Handelstag ' . date_i18n( 'd.m.Y', strtotime( $d['datum'] ) ) );
	if ( 'ok' !== $d['status'] ) {
		$out .= '<div class="bo-notice bo-notice-err" role="alert">Der letzte Lauf war nicht vollständig. Die Angaben sind mit Vorsicht zu lesen.</div>';
	}
	$m = bo_feed_get( 'marktampel' );
	if ( $m ) {
		list( $lvl, $txt ) = bo_marktfilter( $m['data'] );
		$out .= '<div class="bo-filterbox bo-filterbox-' . esc_attr( $lvl ) . '"><strong>' . esc_html( $txt ) . '</strong></div>';
	}
	$out .= '<p class="bo-muted">Prüfung der Kandidaten aus dem Wochenscreening (Stand ' . ( $d['screening_woche'] ? esc_html( date_i18n( 'd.m.Y', strtotime( $d['screening_woche'] ) ) ) : '–' ) . ') nach US-Schluss.'
		. ( $d['vorlaeufig'] ? ' Alle Meldungen ' . esc_html( $d['vorlaeufig'] ) . '.' : '' ) . '</p>';

	if ( $d['benchmarks'] ) {
		$out .= '<section class="bo-card"><h3>Leitindizes</h3><div class="bo-table-wrap"><table class="bo-table"><thead><tr><th>Index</th><th>Schluss</th><th>zur 50-Tage-Linie</th><th>zur 200-Tage-Linie</th><th>Ereignis</th></tr></thead><tbody>';
		foreach ( $d['benchmarks'] as $b ) {
			$out .= '<tr><td>' . esc_html( $b['marke'] ) . '</td><td>' . bo_zahl( $b['schluss'] ) . '</td><td>' . ( null !== $b['abstand_sma50'] ? bo_zahl( $b['abstand_sma50'] ) . ' %' : '–' ) . '</td><td>' . ( null !== $b['abstand_sma200'] ? bo_zahl( $b['abstand_sma200'] ) . ' %' : '–' ) . '</td><td>' . esc_html( $b['ereignisse'] ? implode( '; ', $b['ereignisse'] ) : '–' ) . '</td></tr>';
		}
		$out .= '</tbody></table></div></section>';
	}
	$out .= '<section class="bo-card"><h3>Kaufpunkt ausgelöst <span class="bo-muted">(' . count( $d['ausgeloest'] ) . ')</span></h3>' . bo_radar_tabelle( $d['ausgeloest'] ) . '</section>';
	$out .= '<section class="bo-card"><h3>Lauerpositionen <span class="bo-muted">(' . count( $d['lauer'] ) . ')</span></h3><p class="bo-muted">Kandidaten knapp unter ihrem Kauf-Trigger. Der Kauf erfolgt nur per Buy-Stop über dem Widerstand.</p>' . bo_radar_tabelle( $d['lauer'] ) . '</section>';
	if ( $d['gestrichen'] ) {
		$out .= '<section class="bo-card"><h3>Gestrichen <span class="bo-muted">(' . count( $d['gestrichen'] ) . ')</span></h3><ul class="bo-list">';
		foreach ( $d['gestrichen'] as $g ) {
			$out .= '<li><span>' . esc_html( $g['name'] ? $g['name'] : $g['symbol'] ) . ' <span class="bo-muted">' . esc_html( $g['symbol'] ) . '</span></span><span class="bo-li-meta">' . esc_html( $g['grund'] ) . '</span></li>';
		}
		$out .= '</ul></section>';
	}
	if ( $d['kaufsignale']['zeilen'] ) {
		$out .= '<section class="bo-card"><h3>Kaufsignale der Woche <span class="bo-muted">(Wochenschluss ' . esc_html( date_i18n( 'd.m.Y', strtotime( $d['kaufsignale']['woche'] ) ) ) . ')</span></h3><p class="bo-muted">Aktien aus Branchen mit grüner Ampel mit Setup A+/A/F. Ob daraus gekauft wird, entscheidet der Marktfilter oben.</p><div class="bo-table-wrap"><table class="bo-table"><thead><tr><th>Wert</th><th>Branche</th><th>Setup</th><th>Kurs</th><th>Kauf-Trigger</th><th>Stop</th></tr></thead><tbody>';
		foreach ( $d['kaufsignale']['zeilen'] as $r ) {
			$out .= '<tr><td>' . esc_html( $r['name'] ? $r['name'] : $r['symbol'] ) . ' <span class="bo-muted">' . esc_html( $r['symbol'] ) . '</span></td><td>' . esc_html( $r['gruppe'] ) . '</td><td>' . esc_html( $r['setup'] ) . '</td><td>' . bo_zahl( $r['kurs'] ) . '</td><td>' . bo_zahl( $r['trigger'] ) . '</td><td>' . bo_zahl( $r['stop'] ) . '</td></tr>';
		}
		$out .= '</tbody></table></div></section>';
	}
	$out .= '<aside class="bo-disclaimer"><p>Ergebnis eines regelbasierten Screenings. Es ist keine Kauf- oder Verkaufsempfehlung und keine Anlageberatung. Vor jeder Entscheidung folgt der Einzelcheck nach Markt, Branche und Aktie. Tageswerte sind vorläufig bis zum Wochenschluss.</p></aside>';
	return $out . '</div>';
} );
