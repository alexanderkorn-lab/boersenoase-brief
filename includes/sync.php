<?php
/**
 * Automatische Synchronisation: Die Webseite holt sich stündlich Marktampel, Stage-2-Top-50 und
 * veröffentlichte Prozess-Dokumente aus einem privaten GitHub-Repository (nur Lesezugriff per Token).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BO_SYNC_HOOK', 'bo_pull_feeds' );

add_action( 'init', function () {
	if ( ! wp_next_scheduled( BO_SYNC_HOOK ) ) {
		wp_schedule_event( time() + 120, 'hourly', BO_SYNC_HOOK );
	}
} );
add_action( BO_SYNC_HOOK, 'bo_pull_run' );

function bo_github_token() {
	if ( defined( 'BO_GITHUB_TOKEN' ) && BO_GITHUB_TOKEN ) {
		return BO_GITHUB_TOKEN;
	}
	return (string) bo_setting( 'pull_token' );
}

function bo_pull_config_ok() {
	$repo = bo_setting( 'pull_repo' );
	return $repo && preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) && bo_github_token();
}

/**
 * Eine Datei aus dem Repository laden. Rückgabe: array('status'=>'ok'|'unveraendert'|'fehler', 'body'=>..., 'msg'=>...)
 */
function bo_pull_file( $file ) {
	$repo   = bo_setting( 'pull_repo' );
	$branch = bo_setting( 'pull_branch' ) ? bo_setting( 'pull_branch' ) : 'main';
	$path   = trim( (string) bo_setting( 'pull_path' ), '/' );
	$path   = $path ? $path : 'data/website';
	if ( ! preg_match( '#^[A-Za-z0-9_./-]+$#', $path ) || false !== strpos( $path, '..' ) || ! preg_match( '#^[A-Za-z0-9_.-]+$#', $branch ) ) {
		return array( 'status' => 'fehler', 'msg' => 'Ungültiger Pfad oder Branch in den Einstellungen.' );
	}
	$url  = 'https://api.github.com/repos/' . $repo . '/contents/' . $path . '/' . $file . '?ref=' . rawurlencode( $branch );
	$etags = get_option( 'bo_pull_etags', array() );
	$hdr  = array(
		'Authorization'        => 'Bearer ' . bo_github_token(),
		'Accept'               => 'application/vnd.github.raw+json',
		'X-GitHub-Api-Version' => '2022-11-28',
		'User-Agent'           => 'boersenoase-brief',
	);
	if ( ! empty( $etags[ $file ] ) ) {
		$hdr['If-None-Match'] = $etags[ $file ];
	}
	$res = wp_remote_get( $url, array( 'timeout' => 20, 'headers' => $hdr ) );
	if ( is_wp_error( $res ) ) {
		return array( 'status' => 'fehler', 'msg' => 'Verbindung fehlgeschlagen: ' . $res->get_error_message() );
	}
	$code = wp_remote_retrieve_response_code( $res );
	if ( 304 === $code ) {
		return array( 'status' => 'unveraendert' );
	}
	if ( 404 === $code ) {
		return array( 'status' => 'fehlt', 'msg' => 'Datei nicht gefunden.' );
	}
	if ( 200 !== $code ) {
		return array( 'status' => 'fehler', 'msg' => 'GitHub antwortet mit Status ' . (int) $code . ( in_array( $code, array( 401, 403 ), true ) ? ' (Token ungültig, abgelaufen oder ohne Leserecht).' : '.' ) );
	}
	$body = wp_remote_retrieve_body( $res );
	if ( strlen( $body ) > BO_FEED_MAX_BYTES * 2 ) {
		return array( 'status' => 'fehler', 'msg' => 'Datei zu groß.' );
	}
	$etag = wp_remote_retrieve_header( $res, 'etag' );
	if ( $etag ) {
		$etags[ $file ] = $etag;
		update_option( 'bo_pull_etags', $etags, false );
	}
	return array( 'status' => 'ok', 'body' => $body );
}

function bo_pull_run() {
	if ( ! bo_pull_config_ok() ) {
		return;
	}
	$status = array( 'zeit' => time(), 'dateien' => array() );
	$map    = array( 'marktampel.json' => 'marktampel', 's2.json' => 's2', 'dokumente.json' => 'dokumente', 'radar.json' => 'radar', 'trading.json' => 'trading' );
	foreach ( $map as $file => $key ) {
		$r = bo_pull_file( $file );
		if ( 'ok' !== $r['status'] ) {
			$status['dateien'][ $file ] = array( $r['status'], isset( $r['msg'] ) ? $r['msg'] : '' );
			continue;
		}
		$data = json_decode( $r['body'], true );
		if ( ! is_array( $data ) ) {
			$status['dateien'][ $file ] = array( 'fehler', 'Kein gültiges JSON.' );
			bo_pull_forget_etag( $file );
			continue;
		}
		if ( 'dokumente' === $key ) {
			$res = bo_docs_import( $data );
			$status['dateien'][ $file ] = is_wp_error( $res ) ? array( 'fehler', $res->get_error_message() ) : array( 'ok', $res );
		} else {
			$clean = ( 'marktampel' === $key ) ? bo_feed_clean_marktampel( $data ) : ( 'radar' === $key ? bo_feed_clean_radar( $data ) : ( 'trading' === $key ? bo_feed_clean_trading( $data ) : bo_feed_clean_s2( $data ) ) );
			if ( is_wp_error( $clean ) ) {
				// Letzten gültigen Stand behalten und erneut versuchen.
				$status['dateien'][ $file ] = array( 'fehler', 'Daten abgelehnt: ' . $clean->get_error_message() );
				bo_pull_forget_etag( $file );
			} else {
				update_option( 'bo_feed_' . $key, array( 'updated' => time(), 'data' => $clean ), false );
				$status['dateien'][ $file ] = array( 'ok', 'übernommen' );
			}
		}
	}
	update_option( 'bo_pull_status', $status, false );
}

function bo_pull_forget_etag( $file ) {
	$etags = get_option( 'bo_pull_etags', array() );
	unset( $etags[ $file ] );
	update_option( 'bo_pull_etags', $etags, false );
}

/* Manuell auslösen (Einstellungsseite) */
add_action( 'admin_post_bo_pull_now', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'bo_pull_now' ) ) {
		wp_die( 'Keine Berechtigung.' );
	}
	update_option( 'bo_pull_etags', array(), false );
	bo_pull_run();
	wp_safe_redirect( admin_url( 'options-general.php?page=bo-settings&bo_pulled=1' ) );
	exit;
} );

/* Hinweis im Backend, wenn die Synchronisation hakt */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || ! bo_pull_config_ok() ) {
		return;
	}
	$st = get_option( 'bo_pull_status' );
	if ( ! $st ) {
		return;
	}
	$errors = array();
	foreach ( $st['dateien'] as $f => $r ) {
		if ( 'fehler' === $r[0] ) {
			$errors[] = $f . ': ' . $r[1];
		}
	}
	if ( $errors ) {
		echo '<div class="notice notice-error"><p><strong>Börsenoase Brief:</strong> Synchronisation fehlerhaft (' . esc_html( wp_date( 'd.m.Y H:i', $st['zeit'] ) ) . '). ' . esc_html( implode( ' | ', $errors ) ) . '</p></div>';
	}
} );

/* ------------------------------------------------------------------
 * Prozess-Dokumente aus dem Repository
 * ------------------------------------------------------------------ */

/**
 * Sehr kleiner, sicherer Markdown-Konverter (Überschriften, Listen, Tabellen, Fett, Kursiv, Code, Links).
 * Alles wird zuerst maskiert; erlaubt sind nur die hier erzeugten Elemente.
 */
function bo_md_inline( $t ) {
	$t = esc_html( $t );
	$t = preg_replace( '/`([^`]+)`/', '<code>$1</code>', $t );
	$t = preg_replace( '/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $t );
	$t = preg_replace( '/(?<![*\w])\*([^*\s][^*]*)\*(?![*\w])/', '<em>$1</em>', $t );
	$t = preg_replace_callback( '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', function ( $m ) {
		return '<a href="' . esc_url( html_entity_decode( $m[2] ) ) . '" rel="noopener nofollow">' . $m[1] . '</a>';
	}, $t );
	return $t;
}

function bo_md_to_html( $md ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $md );
	$out   = '';
	$para  = array();
	$list  = null;
	$tbl   = array();
	$code  = null;
	$flush_para = function () use ( &$para, &$out ) {
		if ( $para ) {
			$out .= '<p>' . bo_md_inline( implode( ' ', $para ) ) . '</p>';
			$para = array();
		}
	};
	$flush_list = function () use ( &$list, &$out ) {
		if ( $list ) {
			$html = '';
			foreach ( $list['i'] as $k => $i ) {
				$html .= '<li>' . bo_md_inline( $i );
				if ( ! empty( $list['sub'][ $k ] ) ) {
					$html .= '<ul>' . implode( '', array_map( function ( $x ) {
						return '<li>' . bo_md_inline( $x ) . '</li>';
					}, $list['sub'][ $k ] ) ) . '</ul>';
				}
				$html .= '</li>';
			}
			$out .= '<' . $list['t'] . '>' . $html . '</' . $list['t'] . '>';
			$list = null;
		}
	};
	$flush_tbl = function () use ( &$tbl, &$out ) {
		if ( $tbl ) {
			$rows = array();
			foreach ( $tbl as $r ) {
				if ( preg_match( '/^\|?\s*:?-{2,}/', $r ) ) {
					continue;
				}
				$rows[] = array_map( 'trim', explode( '|', trim( trim( $r ), '|' ) ) );
			}
			if ( $rows ) {
				$head = array_shift( $rows );
				$h    = '<div class="bo-table-wrap"><table class="bo-table"><thead><tr>';
				foreach ( $head as $c ) {
					$h .= '<th>' . bo_md_inline( $c ) . '</th>';
				}
				$h .= '</tr></thead><tbody>';
				foreach ( $rows as $r ) {
					$h .= '<tr>';
					foreach ( $r as $c ) {
						$h .= '<td>' . bo_md_inline( $c ) . '</td>';
					}
					$h .= '</tr>';
				}
				$out .= $h . '</tbody></table></div>';
			}
			$tbl = array();
		}
	};
	foreach ( $lines as $ln ) {
		if ( null !== $code ) {
			if ( preg_match( '/^```/', $ln ) ) {
				$out .= '<pre><code>' . esc_html( implode( "\n", $code ) ) . '</code></pre>';
				$code = null;
			} else {
				$code[] = $ln;
			}
			continue;
		}
		if ( preg_match( '/^```/', $ln ) ) {
			$flush_para();
			$flush_list();
			$flush_tbl();
			$code = array();
			continue;
		}
		if ( preg_match( '/^\s*\|.*\|\s*$/', $ln ) ) {
			$flush_para();
			$flush_list();
			$tbl[] = $ln;
			continue;
		}
		$flush_tbl();
		if ( preg_match( '/^(#{1,4})\s+(.*)$/', $ln, $m ) ) {
			$flush_para();
			$flush_list();
			$lvl  = min( 4, strlen( $m[1] ) + 1 ); // h1 im Beitrag nicht nötig → ab h2
			$out .= '<h' . $lvl . '>' . bo_md_inline( $m[2] ) . '</h' . $lvl . '>';
		} elseif ( $list && $list['i'] && preg_match( '/^\s{2,}[-*]\s+(.*)$/', $ln, $m ) ) {
			$list['sub'][ count( $list['i'] ) - 1 ][] = $m[1];
		} elseif ( preg_match( '/^\s*[-*]\s+(.*)$/', $ln, $m ) ) {
			$flush_para();
			if ( ! $list || 'ul' !== $list['t'] ) {
				$flush_list();
				$list = array( 't' => 'ul', 'i' => array(), 'sub' => array() );
			}
			$list['i'][] = $m[1];
		} elseif ( preg_match( '/^\s*\d+[.)]\s+(.*)$/', $ln, $m ) ) {
			$flush_para();
			if ( ! $list || 'ol' !== $list['t'] ) {
				$flush_list();
				$list = array( 't' => 'ol', 'i' => array(), 'sub' => array() );
			}
			$list['i'][] = $m[1];
		} elseif ( preg_match( '/^\s*(-{3,}|\*{3,})\s*$/', $ln ) ) {
			$flush_para();
			$flush_list();
			$out .= '<hr>';
		} elseif ( '' === trim( $ln ) ) {
			$flush_para();
			$flush_list();
		} else {
			$flush_list();
			$para[] = trim( $ln );
		}
	}
	if ( null !== $code ) {
		$out .= '<pre><code>' . esc_html( implode( "\n", $code ) ) . '</code></pre>';
	}
	$flush_para();
	$flush_list();
	$flush_tbl();
	return wp_kses_post( $out );
}

function bo_docs_import( $data ) {
	if ( empty( $data['dokumente'] ) || ! is_array( $data['dokumente'] ) ) {
		return new WP_Error( 'bo_docs', 'Feld "dokumente" fehlt.' );
	}
	$terms = get_terms( array( 'taxonomy' => 'bo_bereich', 'hide_empty' => false, 'fields' => 'names' ) );
	$terms = is_wp_error( $terms ) ? array() : $terms;
	$neu   = 0;
	$upd   = 0;
	foreach ( array_slice( $data['dokumente'], 0, 40 ) as $d ) {
		if ( ! is_array( $d ) || empty( $d['slug'] ) || empty( $d['titel'] ) || ! isset( $d['markdown'] ) ) {
			continue;
		}
		$slug = sanitize_title( $d['slug'] );
		$md   = is_string( $d['markdown'] ) ? substr( $d['markdown'], 0, 60000 ) : '';
		if ( '' === $slug || '' === trim( $md ) ) {
			continue;
		}
		$hash   = md5( $md . '|' . $d['titel'] );
		$exist  = get_posts( array( 'post_type' => 'bo_prozess', 'post_status' => 'any', 'meta_key' => '_bo_doc_slug', 'meta_value' => $slug, 'posts_per_page' => 1, 'fields' => 'ids' ) );
		$bereich = ( isset( $d['bereich'] ) && in_array( $d['bereich'], $terms, true ) ) ? $d['bereich'] : 'Methodik';
		$stand   = bo_f_str( isset( $d['stand'] ) ? $d['stand'] : '', 40 );
		$html    = bo_md_to_html( $md );
		if ( $stand ) {
			$html = '<p class="bo-muted">Stand: ' . esc_html( $stand ) . '</p>' . $html;
		}
		$args = array(
			'post_type'    => 'bo_prozess',
			'post_title'   => bo_f_str( $d['titel'], 150 ),
			'post_content' => $html,
			'menu_order'   => bo_f_int( isset( $d['reihenfolge'] ) ? $d['reihenfolge'] : 0 ),
		);
		if ( $exist ) {
			$id = (int) $exist[0];
			if ( get_post_meta( $id, '_bo_doc_hash', true ) === $hash ) {
				continue;
			}
			$args['ID'] = $id;
			wp_update_post( wp_slash( $args ) );
			$upd++;
		} else {
			// Neue Dokumente erscheinen zuerst als Entwurf und werden einmal von Ihnen freigegeben.
			$args['post_status'] = bo_setting( 'docs_autopublish' ) ? 'publish' : 'draft';
			$args['post_name']   = $slug;
			$id = wp_insert_post( wp_slash( $args ), true );
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, '_bo_doc_slug', $slug );
			$neu++;
		}
		update_post_meta( $id, '_bo_doc_hash', $hash );
		wp_set_object_terms( $id, $bereich, 'bo_bereich' );
	}
	return $neu . ' neu (als Entwurf), ' . $upd . ' aktualisiert';
}
