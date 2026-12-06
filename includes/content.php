<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Inhaltstypen: Investmentprozess (bo_prozess) und Einzelwert-Check (bo_check)
 * ------------------------------------------------------------------ */

function bo_register_content_types() {
	register_post_type( 'bo_prozess', array(
		'labels'       => array(
			'name'          => 'Investmentprozess',
			'singular_name' => 'Prozess-Baustein',
			'add_new_item'  => 'Neuen Baustein anlegen',
			'edit_item'     => 'Baustein bearbeiten',
			'menu_name'     => 'Investmentprozess',
		),
		'public'       => true,
		'has_archive'  => false,
		'rewrite'      => array( 'slug' => 'prozess' ),
		'menu_icon'    => 'dashicons-chart-line',
		'supports'     => array( 'title', 'editor', 'excerpt', 'page-attributes', 'thumbnail' ),
		'show_in_rest' => true,
	) );

	register_taxonomy( 'bo_bereich', 'bo_prozess', array(
		'labels'       => array( 'name' => 'Prozess-Bereiche', 'singular_name' => 'Bereich' ),
		'hierarchical' => true,
		'public'       => true,
		'rewrite'      => array( 'slug' => 'bereich' ),
		'show_in_rest' => true,
		'show_admin_column' => true,
	) );

	register_post_type( 'bo_check', array(
		'labels'       => array(
			'name'          => 'Einzelwert-Checks',
			'singular_name' => 'Einzelwert-Check',
			'add_new_item'  => 'Neuen Check anlegen',
			'edit_item'     => 'Check bearbeiten',
			'menu_name'     => 'Einzelwert-Checks',
		),
		'public'       => true,
		'has_archive'  => false,
		'rewrite'      => array( 'slug' => 'check' ),
		'menu_icon'    => 'dashicons-analytics',
		'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
		'show_in_rest' => true,
	) );
}
add_action( 'init', 'bo_register_content_types' );

function bo_seed_terms() {
	$terms = array(
		'1 Markt – Marktampel',
		'2 Branche – Lila Liste',
		'3 Einzelwert – Stage-2-Screener',
		'4 Entscheidung – Kaufplan & Stop',
		'Regeln & Risikomanagement',
		'Wochenbericht',
		'Methodik',
	);
	foreach ( $terms as $t ) {
		if ( ! term_exists( $t, 'bo_bereich' ) ) {
			wp_insert_term( $t, 'bo_bereich' );
		}
	}
}

/* ------------------------------------------------------------------
 * Seiten anlegen und URLs finden
 * ------------------------------------------------------------------ */

function bo_page_defs() {
	return array(
		'start'             => array( 'Start – Börsenoase Brief', '[bo_startseite]', false ),
		'login'             => array( 'Login', '[bo_login]', false ),
		'mitglieder'        => array( 'Mitgliederbereich', '[bo_dashboard]', true ),
		'newsletter'        => array( 'Newsletter', '[bo_newsletter_archiv]', true ),
		'investmentprozess' => array( 'Investmentprozess', '[bo_prozess_uebersicht]', true ),
		'einzelwert-checks' => array( 'Einzelwert-Checks', '[bo_checks]', true ),
		'marktampel'        => array( 'Marktampel', '[bo_marktampel_detail]', true ),
		'stage-2-top-50'    => array( 'Stage-2-Top-50', '[bo_s2_top50]', true ),
		'tagesradar'        => array( 'Tagesradar', '[bo_tagesradar]', true ),
		'trading'           => array( 'Trading', '[bo_trading]', true ),
		'uebersicht'        => array( 'Tagesübersicht', '[bo_tagesuebersicht]', true ),
		'disclaimer'        => array( 'Disclaimer und Risikohinweise', '[bo_disclaimer]', false ),
		'datenschutz-mitglieder' => array( 'Datenschutz Mitgliederbereich', '[bo_datenschutz_mitglieder]', false ),
	);
}

function bo_create_pages() {
	$ids = get_option( 'bo_pages', array() );
	foreach ( bo_page_defs() as $slug => $def ) {
		if ( ! empty( $ids[ $slug ] ) && get_post( $ids[ $slug ] ) ) {
			continue;
		}
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $def[0],
			'post_name'    => $slug,
			'post_content' => $def[1],
		) );
		if ( $id && ! is_wp_error( $id ) ) {
			$ids[ $slug ] = $id;
			if ( $def[2] ) {
				update_post_meta( $id, '_bo_protected', 1 );
				if ( in_array( $slug, array( 'investmentprozess', 'einzelwert-checks', 'stage-2-top-50', 'tagesradar', 'trading', 'uebersicht' ), true ) ) {
					update_post_meta( $id, '_bo_min_level', 2 );
				}
			}
		}
	}
	update_option( 'bo_pages', $ids );
}

function bo_page_url( $slug ) {
	$ids = get_option( 'bo_pages', array() );
	if ( ! empty( $ids[ $slug ] ) && get_post_status( $ids[ $slug ] ) === 'publish' ) {
		return get_permalink( $ids[ $slug ] );
	}
	return home_url( '/' );
}

function bo_page_id( $slug ) {
	$ids = get_option( 'bo_pages', array() );
	return isset( $ids[ $slug ] ) ? (int) $ids[ $slug ] : 0;
}

/* ------------------------------------------------------------------
 * Meta-Box: Schutz und Mindeststufe (Beiträge, Seiten, Bausteine, Checks)
 * ------------------------------------------------------------------ */

add_action( 'add_meta_boxes', function () {
	foreach ( array( 'post', 'page', 'bo_prozess', 'bo_check' ) as $pt ) {
		add_meta_box( 'bo_protect', 'Mitgliederzugang', 'bo_protect_box', $pt, 'side', 'high' );
	}
	add_meta_box( 'bo_check_data', 'Check-Daten', 'bo_check_box', 'bo_check', 'normal', 'high' );
} );

function bo_protect_box( $post ) {
	wp_nonce_field( 'bo_protect_save', 'bo_protect_nonce' );
	$always = in_array( $post->post_type, array( 'bo_prozess', 'bo_check' ), true );
	$prot   = (int) get_post_meta( $post->ID, '_bo_protected', true );
	$level  = (int) get_post_meta( $post->ID, '_bo_min_level', true );
	if ( $always ) {
		echo '<p>Dieser Inhaltstyp ist immer nur für Mitglieder sichtbar.</p>';
	} else {
		echo '<p><label><input type="checkbox" name="bo_protected" value="1" ' . checked( $prot, 1, false ) . '> Nur für Mitglieder</label></p>';
		echo '<p class="description">Beiträge der Newsletter-Kategorie sind automatisch geschützt.</p>';
	}
	echo '<p><label for="bo_min_level">Mindeststufe (nur bei aktiven Abo-Stufen)</label><br>';
	echo '<select name="bo_min_level" id="bo_min_level">';
	echo '<option value="0" ' . selected( $level, 0, false ) . '>Standard</option>';
	echo '<option value="1" ' . selected( $level, 1, false ) . '>Basis</option>';
	echo '<option value="2" ' . selected( $level, 2, false ) . '>Premium</option>';
	echo '</select></p>';
}

function bo_check_fields() {
	return array(
		'ticker'  => 'Ticker / ISIN',
		'stage'   => 'Stage (1–4)',
		'markt'   => 'Marktfilter',
		'gruppe'  => 'Branche / Gruppe',
		'status'  => 'Status',
		'einstieg' => 'Kaufpunkt',
		'stop'    => 'Stop',
		'datum'   => 'Stand (Datum)',
	);
}

function bo_check_status_options() {
	return array( 'Beobachtung', 'Kaufsignal', 'Gekauft', 'Verkauft', 'Abgelehnt' );
}

function bo_check_box( $post ) {
	wp_nonce_field( 'bo_check_save', 'bo_check_nonce' );
	$get = function ( $k ) use ( $post ) {
		return get_post_meta( $post->ID, '_bo_c_' . $k, true );
	};
	echo '<table class="form-table"><tbody>';
	foreach ( bo_check_fields() as $k => $label ) {
		echo '<tr><th><label for="bo_c_' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'stage' === $k ) {
			echo '<select name="bo_c_stage" id="bo_c_stage"><option value="">–</option>';
			for ( $i = 1; $i <= 4; $i++ ) {
				echo '<option value="' . $i . '" ' . selected( (string) $get( 'stage' ), (string) $i, false ) . '>Stage ' . $i . '</option>';
			}
			echo '</select>';
		} elseif ( 'markt' === $k ) {
			echo '<select name="bo_c_markt" id="bo_c_markt"><option value="">–</option>';
			foreach ( array( 'positiv', 'neutral', 'negativ' ) as $o ) {
				echo '<option value="' . esc_attr( $o ) . '" ' . selected( $get( 'markt' ), $o, false ) . '>' . esc_html( ucfirst( $o ) ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'status' === $k ) {
			echo '<select name="bo_c_status" id="bo_c_status">';
			foreach ( bo_check_status_options() as $o ) {
				echo '<option value="' . esc_attr( $o ) . '" ' . selected( $get( 'status' ), $o, false ) . '>' . esc_html( $o ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input type="text" class="regular-text" name="bo_c_' . esc_attr( $k ) . '" id="bo_c_' . esc_attr( $k ) . '" value="' . esc_attr( $get( $k ) ) . '">';
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['bo_protect_nonce'] ) && wp_verify_nonce( $_POST['bo_protect_nonce'], 'bo_protect_save' ) ) {
		update_post_meta( $post_id, '_bo_protected', empty( $_POST['bo_protected'] ) ? 0 : 1 );
		$lvl = isset( $_POST['bo_min_level'] ) ? absint( $_POST['bo_min_level'] ) : 0;
		update_post_meta( $post_id, '_bo_min_level', in_array( $lvl, array( 0, 1, 2 ), true ) ? $lvl : 0 );
	}
	if ( 'bo_check' === $post->post_type && isset( $_POST['bo_check_nonce'] ) && wp_verify_nonce( $_POST['bo_check_nonce'], 'bo_check_save' ) ) {
		foreach ( array_keys( bo_check_fields() ) as $k ) {
			$v = isset( $_POST[ 'bo_c_' . $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'bo_c_' . $k ] ) ) : '';
			if ( 'stage' === $k && ! in_array( $v, array( '', '1', '2', '3', '4' ), true ) ) {
				$v = '';
			}
			if ( 'markt' === $k && ! in_array( $v, array( '', 'positiv', 'neutral', 'negativ' ), true ) ) {
				$v = '';
			}
			if ( 'status' === $k && ! in_array( $v, bo_check_status_options(), true ) ) {
				$v = 'Beobachtung';
			}
			update_post_meta( $post_id, '_bo_c_' . $k, $v );
		}
	}
}, 10, 2 );

/* ------------------------------------------------------------------
 * Check-Daten über dem Beitragstext anzeigen
 * ------------------------------------------------------------------ */

add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'bo_check' ) || ! in_the_loop() || ! is_main_query() || ! bo_can_view( get_the_ID() ) ) {
		return $content;
	}
	$id = get_the_ID();
	$g  = function ( $k ) use ( $id ) {
		return get_post_meta( $id, '_bo_c_' . $k, true );
	};
	$rows = array(
		'Ticker'          => $g( 'ticker' ),
		'Stage'           => $g( 'stage' ) ? 'Stage ' . $g( 'stage' ) : '',
		'Marktfilter'     => $g( 'markt' ) ? ucfirst( $g( 'markt' ) ) : '',
		'Branche / Gruppe' => $g( 'gruppe' ),
		'Status'          => $g( 'status' ),
		'Kaufpunkt'       => $g( 'einstieg' ),
		'Stop'            => $g( 'stop' ),
		'Stand'           => $g( 'datum' ),
	);
	$html = '<div class="bo-checkbox"><dl>';
	foreach ( $rows as $label => $val ) {
		if ( $val === '' ) {
			continue;
		}
		$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $val ) . '</dd></div>';
	}
	$html .= '</dl></div>';
	return $html . $content;
}, 5 );
