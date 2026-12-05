<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Eigene Login-Seite mit Schutz vor Passwort-Raten
 * ------------------------------------------------------------------ */

function bo_lock_key( $login ) {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'bo_att_' . md5( $ip . '|' . strtolower( $login ) );
}

add_action( 'init', function () {
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_POST['bo_login_nonce'] ) ) {
		return;
	}
	$login_url = bo_page_url( 'login' );
	$redirect  = '';
	if ( ! empty( $_POST['redirect_to'] ) ) {
		$redirect = wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' );
	}
	$back = function ( $err ) use ( $login_url, $redirect ) {
		$args = array( 'bo_err' => $err );
		if ( $redirect ) {
			$args['redirect_to'] = rawurlencode( $redirect );
		}
		wp_safe_redirect( add_query_arg( $args, $login_url ) );
		exit;
	};

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bo_login_nonce'] ) ), 'bo_login' ) ) {
		$back( 'nonce' );
	}

	$log = isset( $_POST['log'] ) ? trim( wp_unslash( $_POST['log'] ) ) : '';
	$pwd = isset( $_POST['pwd'] ) ? wp_unslash( $_POST['pwd'] ) : '';
	if ( '' === $log || '' === $pwd ) {
		$back( 'empty' );
	}

	$key      = bo_lock_key( $log );
	$attempts = (int) get_transient( $key );
	if ( $attempts >= 5 ) {
		$back( 'locked' );
	}

	$user = wp_signon( array(
		'user_login'    => $log,
		'user_password' => $pwd,
		'remember'      => ! empty( $_POST['rememberme'] ),
	), is_ssl() );

	if ( is_wp_error( $user ) ) {
		if ( 'bo_expired' === $user->get_error_code() ) {
			$back( 'expired' );
		}
		set_transient( $key, $attempts + 1, 15 * MINUTE_IN_SECONDS );
		$back( 'failed' );
	}

	delete_transient( $key );
	$target = $redirect ? $redirect : bo_page_url( 'mitglieder' );
	wp_safe_redirect( $target );
	exit;
} );

/**
 * wp-login.php leitet normale Anmeldungen auf die eigene Seite um.
 * Notausgang: wp-login.php?bo_admin=1
 */
add_action( 'login_init', function () {
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( $_REQUEST['action'] ) : 'login';
	if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'GET' !== $_SERVER['REQUEST_METHOD'] ) {
		return;
	}
	if ( 'login' !== $action || ! empty( $_GET['bo_admin'] ) || ! empty( $_GET['interim-login'] ) || ! bo_page_id( 'login' ) ) {
		return;
	}
	$args = array();
	if ( ! empty( $_GET['redirect_to'] ) ) {
		$args['redirect_to'] = rawurlencode( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) );
	}
	if ( ! empty( $_GET['loggedout'] ) ) {
		$args['bo_msg'] = 'loggedout';
	}
	wp_safe_redirect( add_query_arg( $args, bo_page_url( 'login' ) ) );
	exit;
} );

add_filter( 'login_redirect', function ( $redirect, $requested, $user ) {
	if ( $user instanceof WP_User && bo_is_member_only( $user ) ) {
		return bo_page_url( 'mitglieder' );
	}
	return $redirect;
}, 10, 3 );

add_filter( 'logout_redirect', function ( $redirect ) {
	return add_query_arg( 'bo_msg', 'loggedout', bo_page_url( 'login' ) );
} );

add_filter( 'login_headerurl', function () {
	return home_url( '/' );
} );
add_filter( 'login_headertext', function () {
	return 'Börsenoase';
} );

/* ------------------------------------------------------------------
 * Shortcode [bo_login]
 * ------------------------------------------------------------------ */

add_shortcode( 'bo_login', function () {
	$msgs = array(
		'failed'  => 'Anmeldung nicht möglich. Bitte prüfen Sie Benutzername und Passwort.',
		'empty'   => 'Bitte geben Sie Benutzername und Passwort ein.',
		'locked'  => 'Zu viele Fehlversuche. Bitte warten Sie 15 Minuten und versuchen Sie es erneut.',
		'expired' => 'Ihr Zugang ist abgelaufen. Bitte kontaktieren Sie uns zur Verlängerung.',
		'nonce'   => 'Die Sitzung ist abgelaufen. Bitte laden Sie die Seite neu und versuchen Sie es erneut.',
	);
	$err = isset( $_GET['bo_err'] ) ? sanitize_key( $_GET['bo_err'] ) : '';
	$msg = isset( $_GET['bo_msg'] ) ? sanitize_key( $_GET['bo_msg'] ) : '';

	$redirect = '';
	if ( ! empty( $_GET['redirect_to'] ) ) {
		$redirect = wp_validate_redirect( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ), '' );
	}

	ob_start();
	echo '<div class="bo-landing"><section class="bo-hero2"><div>';
	echo '<p class="bo-eyebrow2">Börsenoase | Trendfolge nach Stan Weinstein</p>';
	echo '<h1>Trends erkennen.<span>Vermögen <strong>schützen</strong>.</span></h1>';
	echo '<p class="bo-lead2">Wöchentliche Marktampel, Branchenstärke und Einzelwert-Checks mit Kaufplan und Stop. Ein Prozess, den Sie Woche für Woche nachvollziehen können.</p>';
	echo '<div class="bo-hero-cta"><a class="bo-pill bo-pill-light" href="#prozess">Der Prozess</a><a class="bo-pill bo-pill-line" href="#inhalte">Die Inhalte</a></div>';
	echo '</div><div class="bo-logincard" id="login">';

	if ( is_user_logged_in() ) {
		$u = wp_get_current_user();
		echo '<h3>Sie sind angemeldet</h3>';
		echo '<p>Angemeldet als ' . esc_html( $u->display_name ) . '.</p>';
		echo '<p><a class="bo-pill" href="' . esc_url( bo_page_url( 'mitglieder' ) ) . '">Zum Mitgliederbereich</a></p>';
		echo '<p><a class="bo-link" href="' . esc_url( wp_logout_url() ) . '">Abmelden</a></p>';
	} else {
		echo '<h3>Mitgliederlogin</h3>';
		if ( 'loggedout' === $msg ) {
			echo '<div class="bo-notice bo-notice-ok" role="status">Sie wurden abgemeldet.</div>';
		}
		if ( $err && isset( $msgs[ $err ] ) ) {
			echo '<div class="bo-notice bo-notice-err" role="alert">' . esc_html( $msgs[ $err ] ) . '</div>';
		}
		echo '<form method="post" action="' . esc_url( bo_page_url( 'login' ) ) . '" autocomplete="on">';
		wp_nonce_field( 'bo_login', 'bo_login_nonce' );
		echo '<input type="hidden" name="redirect_to" value="' . esc_attr( $redirect ) . '">';
		echo '<p><label for="bo_log">Benutzername oder E-Mail</label><input type="text" name="log" id="bo_log" autocomplete="username" required></p>';
		echo '<p><label for="bo_pwd">Passwort</label><input type="password" name="pwd" id="bo_pwd" autocomplete="current-password" required></p>';
		echo '<p class="bo-row"><label class="bo-check"><input type="checkbox" name="rememberme" value="1"> Angemeldet bleiben</label>';
		echo '<a class="bo-link" href="' . esc_url( wp_lostpassword_url() ) . '">Passwort vergessen?</a></p>';
		echo '<p><button type="submit" class="bo-pill bo-btn-block">Anmelden</button></p>';
		echo '</form>';
		$mail = bo_setting( 'support_mail' );
		if ( $mail ) {
			echo '<p class="bo-hint">Noch kein Zugang? <a class="bo-link" href="mailto:' . esc_attr( antispambot( $mail ) ) . '">Zugang anfragen</a></p>';
		}
	}
	echo '</div></section>';
	echo bo_landing_sections();
	echo '</div>';
	return ob_get_clean();
} );
