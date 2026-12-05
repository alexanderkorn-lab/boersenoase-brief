<?php
/**
 * Website-Design (ab 1.3.0): Kopfzeile, Fuß, Stylesheet. Keine externen Schriften.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'bo-theme', BO_URL . 'assets/css/bo-theme.css', array( 'bo-style' ), BO_VERSION );
}, 30 );

/* Externe Google-Schrift des Themes entfernen (Datenschutz). */
add_action( 'wp_enqueue_scripts', function () {
	wp_dequeue_style( 'ct-founder-google-fonts' );
	wp_deregister_style( 'ct-founder-google-fonts' );
}, 100 );

add_filter( 'body_class', function ( $c ) {
	$c[] = 'bo-themed';
	if ( is_page() && (int) get_queried_object_id() === bo_page_id( 'login' ) ) {
		$c[] = 'bo-is-login';
	}
	return $c;
} );

/* Kopfzeile */
add_action( 'wp_body_open', function () {
	$menu_id = 0;
	$locs    = get_nav_menu_locations();
	if ( ! empty( $locs ) ) {
		$menu_id = (int) reset( $locs );
	}
	echo '<header class="bo-nav"><div class="bo-nav-in">';
	echo '<a class="bo-brand" href="' . esc_url( home_url( '/' ) ) . '"><i></i>Börsenoase</a>';
	echo '<input type="checkbox" id="bo-nav-check" class="bo-nav-check">';
	echo '<label for="bo-nav-check" class="bo-nav-toggle">Menü</label>';
	echo '<div class="bo-nav-panel">';
	if ( $menu_id && is_user_logged_in() ) {
		wp_nav_menu( array(
			'menu'        => $menu_id,
			'container'   => false,
			'menu_class'  => 'bo-menu',
			'items_wrap'  => '<ul class="%2$s">%3$s</ul>',
			'depth'       => 1,
			'fallback_cb' => false,
		) );
	}
	echo '<span class="bo-nav-cta">';
	if ( is_user_logged_in() ) {
		echo '<a class="bo-pill bo-pill-line" href="' . esc_url( wp_logout_url() ) . '">Abmelden</a>';
	} else {
		echo '<a class="bo-pill" href="' . esc_url( bo_page_url( 'login' ) ) . '">Anmelden</a>';
	}
	echo '</span></div></div></header>';
}, 5 );

/* Fuß */
add_action( 'wp_footer', function () {
	echo '<footer class="bo-footer"><div class="bo-footer-in">';
	echo '<div class="bo-footer-note">Alle Inhalte dienen der Information und sind keine Anlageberatung. Wertpapieranlagen bergen Risiken bis hin zum Totalverlust.</div>';
	echo '<div>' . bo_legal_link( 'impressum', 'Impressum' ) . bo_legal_link( 'datenschutz', 'Datenschutz' )
		. '<a href="' . esc_url( bo_page_url( 'disclaimer' ) ) . '">Disclaimer</a></div>';
	echo '</div></footer>';
}, 1 );
