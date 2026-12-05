<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Was ist geschützt?
 * ------------------------------------------------------------------ */

function bo_newsletter_term_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$cat = (int) bo_setting( 'newsletter_cat' );
	$ids = array();
	if ( $cat > 0 ) {
		$ids[] = $cat;
		$children = get_term_children( $cat, 'category' );
		if ( ! is_wp_error( $children ) ) {
			$ids = array_merge( $ids, array_map( 'intval', $children ) );
		}
	}
	return $ids;
}

/**
 * Seiten, die auch ohne Anmeldung sichtbar bleiben (Login, rechtliche Pflichtseiten).
 * Alles andere ist seit 1.2.2 geschützt (Filter 'bo_public_slugs' zum Ändern).
 */
function bo_public_page_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$ids = array();
	$pages = get_option( 'bo_pages', array() );
	foreach ( array( 'login', 'disclaimer', 'datenschutz-mitglieder' ) as $k ) {
		if ( ! empty( $pages[ $k ] ) ) {
			$ids[] = (int) $pages[ $k ];
		}
	}
	$slugs = apply_filters( 'bo_public_slugs', array( 'impressum', 'datenschutz', 'datenschutzerklaerung' ) );
	foreach ( $slugs as $slug ) {
		$p = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $p ) {
			$ids[] = (int) $p->ID;
		}
	}
	return $ids;
}

function bo_is_protected( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return false;
	}
	if ( in_array( $post->post_type, array( 'post', 'page', 'attachment' ), true ) && ! in_array( (int) $post->ID, bo_public_page_ids(), true ) ) {
		return true;
	}
	if ( in_array( $post->post_type, array( 'bo_prozess', 'bo_check' ), true ) ) {
		return true;
	}
	if ( get_post_meta( $post->ID, '_bo_protected', true ) ) {
		return true;
	}
	if ( 'post' === $post->post_type ) {
		$ids = bo_newsletter_term_ids();
		if ( $ids && has_term( $ids, 'category', $post ) ) {
			return true;
		}
	}
	return false;
}

function bo_required_level( $post ) {
	$post  = get_post( $post );
	$level = (int) get_post_meta( $post->ID, '_bo_min_level', true );
	if ( $level > 0 ) {
		return $level;
	}
	return in_array( $post->post_type, array( 'bo_prozess', 'bo_check' ), true ) ? 2 : 1;
}

/**
 * Darf der aktuelle Besucher den Inhalt sehen?
 */
function bo_can_view( $post ) {
	$post = get_post( $post );
	if ( ! $post || ! bo_is_protected( $post ) ) {
		return true;
	}
	return bo_member_access( bo_required_level( $post ) );
}

function bo_member_access( $required_level = 1 ) {
	if ( ! is_user_logged_in() ) {
		return false;
	}
	if ( current_user_can( 'edit_posts' ) ) {
		return true;
	}
	$user = wp_get_current_user();
	if ( ! in_array( 'bo_mitglied', (array) $user->roles, true ) ) {
		return false;
	}
	if ( bo_user_expired( $user->ID ) ) {
		return false;
	}
	if ( bo_setting( 'tiers_enabled' ) && bo_user_level( $user->ID ) < $required_level ) {
		return false;
	}
	return true;
}

function bo_login_url( $redirect = '' ) {
	$url = bo_page_url( 'login' );
	if ( $redirect ) {
		$url = add_query_arg( 'redirect_to', rawurlencode( $redirect ), $url );
	}
	return $url;
}

function bo_current_url() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
	return home_url( $uri );
}

/* ------------------------------------------------------------------
 * Zugriff erzwingen
 * ------------------------------------------------------------------ */

add_action( 'template_redirect', function () {
	// Login- und Mitgliederseiten nie cachen.
	$login_id = bo_page_id( 'login' );
	if ( ( $login_id && is_page( $login_id ) ) || is_singular() && bo_is_protected( get_queried_object() ) ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}

	// Bereichs-Archive nur für Mitglieder.
	if ( is_tax( 'bo_bereich' ) && ! bo_member_access( 2 ) ) {
		wp_safe_redirect( bo_login_url( bo_current_url() ) );
		exit;
	}

	if ( ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post || bo_can_view( $post ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( bo_login_url( get_permalink( $post ) ) );
		exit;
	}
	wp_die(
		'<p>Ihr Zugang umfasst diesen Inhalt nicht oder ist abgelaufen. Bitte wenden Sie sich an ' . esc_html( bo_setting( 'support_mail' ) ) . '.</p>',
		'Kein Zugriff',
		array( 'response' => 403, 'link_url' => bo_page_url( 'mitglieder' ), 'link_text' => 'Zum Mitgliederbereich' )
	);
}, 1 );

/**
 * Sicherheitsnetz für Listen, Suche, Feeds, Auszüge.
 */
function bo_locked_notice() {
	if ( is_user_logged_in() ) {
		$msg = 'Dieser Inhalt ist in Ihrem Zugang nicht enthalten.';
		$btn = '';
	} else {
		$msg = 'Dieser Inhalt ist Mitgliedern vorbehalten.';
		$btn = ' <a class="bo-btn bo-btn-small" href="' . esc_url( bo_login_url( bo_current_url() ) ) . '">Zum Login</a>';
	}
	return '<div class="bo-locked"><span class="bo-lock-icon" aria-hidden="true">&#128274;</span> ' . esc_html( $msg ) . $btn . '</div>';
}

add_filter( 'the_content', function ( $content ) {
	$post = get_post();
	if ( $post && bo_is_protected( $post ) && ! bo_can_view( $post ) ) {
		return bo_locked_notice();
	}
	return $content;
}, 1 );

add_filter( 'get_the_excerpt', function ( $excerpt, $post ) {
	if ( $post && bo_is_protected( $post ) && ! bo_can_view( $post ) ) {
		return 'Nur für Mitglieder.';
	}
	return $excerpt;
}, 1, 2 );

add_filter( 'the_content', function ( $content ) {
	if ( is_singular() && in_the_loop() && is_main_query() && bo_is_protected( get_the_ID() ) && bo_can_view( get_the_ID() ) ) {
		$content .= bo_disclaimer_box();
	}
	return $content;
}, 99 );

/**
 * Suche und Feeds: geschützte Inhalte gar nicht erst ausspielen.
 */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_search() || $q->is_feed() ) ) {
		return;
	}
	if ( bo_member_access( 1 ) ) {
		return;
	}
	$pub = bo_public_page_ids();
	$q->set( 'post_type', array( 'page' ) );
	$q->set( 'post__in', $pub ? $pub : array( 0 ) );
} );

/**
 * REST-API: Inhalt geschützter Einträge für Unberechtigte leeren.
 */
add_action( 'rest_api_init', function () {
	foreach ( array( 'post', 'page', 'bo_prozess', 'bo_check' ) as $type ) {
		add_filter( 'rest_prepare_' . $type, function ( $response, $post ) {
			if ( bo_is_protected( $post ) && ! bo_can_view( $post ) ) {
				$data = $response->get_data();
				if ( isset( $data['content'] ) ) {
					$data['content']['rendered']  = '';
					$data['content']['protected'] = true;
				}
				if ( isset( $data['excerpt'] ) ) {
					$data['excerpt']['rendered']  = '';
					$data['excerpt']['protected'] = true;
				}
				$response->set_data( $data );
			}
			return $response;
		}, 10, 2 );
	}
} );

/**
 * REST-API: Beitrags-, Seiten- und Mediensammlungen nur für angemeldete Nutzer
 * (sonst wären Titel und Datum geschützter Einträge öffentlich lesbar).
 */
add_filter( 'rest_authentication_errors', function ( $result ) {
	if ( ! empty( $result ) || is_user_logged_in() ) {
		return $result;
	}
	$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
	if ( '' === $route && ! empty( $_SERVER['REQUEST_URI'] ) ) {
		$route = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH );
	}
	if ( preg_match( '#/wp/v2/(posts|pages|bo_prozess|bo_check|media|search|comments|categories|tags)(/|$)#', $route ) ) {
		return new WP_Error( 'bo_rest_forbidden', 'Nur für Mitglieder.', array( 'status' => 401 ) );
	}
	return $result;
} );

/**
 * Benutzernamen nicht öffentlich auslesbar machen (REST-Benutzerliste, Autoren-Archiv).
 */
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );

add_action( 'template_redirect', function () {
	if ( is_author() && ! is_user_logged_in() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 2 );

/**
 * Suchmaschinen: geschützte Inhalte und Login nicht indexieren.
 */
add_filter( 'wp_robots', function ( $robots ) {
	$login_id = bo_page_id( 'login' );
	$hit      = ( $login_id && is_page( $login_id ) ) || ( is_singular() && bo_is_protected( get_queried_object() ) ) || is_tax( 'bo_bereich' );
	if ( $hit ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
		unset( $robots['max-image-preview'] );
	}
	return $robots;
} );

add_filter( 'wp_sitemaps_post_types', function ( $types ) {
	unset( $types['bo_prozess'], $types['bo_check'] );
	return $types;
} );

add_filter( 'wp_sitemaps_taxonomies', function ( $taxonomies ) {
	unset( $taxonomies['bo_bereich'] );
	return $taxonomies;
} );

add_filter( 'wp_sitemaps_posts_query_args', function ( $args ) {
	$ids = bo_newsletter_term_ids();
	if ( $ids ) {
		$args['category__not_in'] = $ids;
	}
	$args['meta_query'] = array(
		'relation' => 'OR',
		array( 'key' => '_bo_protected', 'compare' => 'NOT EXISTS' ),
		array( 'key' => '_bo_protected', 'value' => '1', 'compare' => '!=' ),
	);
	return $args;
} );

/* ------------------------------------------------------------------
 * Pflichtangaben
 * ------------------------------------------------------------------ */

function bo_disclaimer_box() {
	$herausgeber = bo_setting( 'herausgeber' );
	$konflikt    = bo_setting( 'interessenkonflikt' );
	$link        = bo_page_url( 'disclaimer' );
	$html  = '<aside class="bo-disclaimer"><strong>Wichtiger Hinweis</strong>';
	$html .= '<p>Dieser Inhalt dient ausschließlich der Information und stellt keine individuelle Anlageberatung, keine Aufforderung zum Kauf oder Verkauf von Wertpapieren und keine Steuer- oder Rechtsberatung dar. Wertpapieranlagen sind mit Risiken verbunden bis hin zum Totalverlust. Die Wertentwicklung der Vergangenheit ist kein verlässlicher Indikator für zukünftige Ergebnisse.</p>';
	if ( $konflikt ) {
		$html .= '<p><strong>Interessenkonflikte:</strong> ' . esc_html( $konflikt ) . '</p>';
	}
	$html .= '<p class="bo-disclaimer-meta">Herausgeber: ' . esc_html( $herausgeber ) . ' · <a href="' . esc_url( $link ) . '">Vollständiger Disclaimer</a></p></aside>';
	return $html;
}
