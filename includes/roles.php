<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bo_register_roles() {
	if ( ! get_role( 'bo_mitglied' ) ) {
		add_role( 'bo_mitglied', 'Mitglied', array( 'read' => true ) );
	}
	// Technischer Benutzer, der nur Daten einspielen darf (Marktampel, Stage-2-Top-50).
	if ( ! get_role( 'bo_feed' ) ) {
		add_role( 'bo_feed', 'Feed-Bot', array( 'read' => true, 'bo_push_feed' => true ) );
	}
}
add_action( 'init', 'bo_register_roles' );

/**
 * Mitglieder sehen keine Admin-Leiste und kommen nicht ins Backend.
 */
function bo_is_member_only( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	if ( ! $user || ! $user->exists() ) {
		return false;
	}
	return in_array( 'bo_mitglied', (array) $user->roles, true ) && count( $user->roles ) === 1;
}

add_filter( 'show_admin_bar', function ( $show ) {
	return bo_is_member_only() ? false : $show;
} );

add_action( 'admin_init', function () {
	if ( wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	if ( bo_is_member_only() ) {
		wp_safe_redirect( bo_page_url( 'mitglieder' ) );
		exit;
	}
} );

/**
 * Zugangsstufen: 1 = Basis, 2 = Premium.
 */
function bo_user_level( $user_id ) {
	$level = (int) get_user_meta( $user_id, 'bo_level', true );
	return $level >= 1 ? min( 2, $level ) : 2;
}

function bo_user_expired( $user_id ) {
	$until = get_user_meta( $user_id, 'bo_access_until', true );
	if ( ! $until ) {
		return false;
	}
	$ts = strtotime( $until . ' 23:59:59' );
	return $ts && $ts < current_time( 'timestamp' );
}

/**
 * Abgelaufene Mitglieder können sich nicht mehr anmelden.
 */
add_filter( 'wp_authenticate_user', function ( $user, $password ) {
	if ( is_wp_error( $user ) || ! $user instanceof WP_User ) {
		return $user;
	}
	// Erst bei korrektem Passwort verraten, dass der Zugang abgelaufen ist (keine Kontoabfrage von außen).
	if ( in_array( 'bo_mitglied', (array) $user->roles, true )
		&& bo_user_expired( $user->ID )
		&& wp_check_password( $password, $user->user_pass, $user->ID ) ) {
		return new WP_Error( 'bo_expired', 'Ihr Zugang ist abgelaufen.' );
	}
	return $user;
}, 20, 2 );

/**
 * Mindestlänge für neue Passwörter beim Zurücksetzen.
 */
add_action( 'validate_password_reset', function ( $errors, $user ) {
	$pass = isset( $_POST['pass1'] ) ? wp_unslash( $_POST['pass1'] ) : '';
	if ( $pass !== '' && strlen( $pass ) < 12 ) {
		$errors->add( 'bo_pw_short', 'Das Passwort muss mindestens 12 Zeichen lang sein.' );
	}
}, 10, 2 );
