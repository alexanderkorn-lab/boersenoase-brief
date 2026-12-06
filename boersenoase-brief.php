<?php
/**
 * Plugin Name: Börsenoase Brief
 * Description: Geschlossener Mitgliederbereich für boersenoase.de – Login, Newsletter-Archiv, Investmentprozess und Einzelwert-Checks nach Stan Weinstein. Mit vorbereiteter Abo-Logik.
 * Version: 1.10.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Alexander Korn
 * Text Domain: boersenoase-brief
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BO_VERSION', '1.10.0' );
define( 'BO_DIR', plugin_dir_path( __FILE__ ) );
define( 'BO_URL', plugin_dir_url( __FILE__ ) );

require_once BO_DIR . 'includes/settings.php';
require_once BO_DIR . 'includes/roles.php';
require_once BO_DIR . 'includes/content.php';
require_once BO_DIR . 'includes/access.php';
require_once BO_DIR . 'includes/login.php';
require_once BO_DIR . 'includes/shortcodes.php';
require_once BO_DIR . 'includes/admin-users.php';
require_once BO_DIR . 'includes/feed.php';
require_once BO_DIR . 'includes/sync.php';
require_once BO_DIR . 'includes/pages.php';
require_once BO_DIR . 'includes/grafiken.php';
require_once BO_DIR . 'includes/theme.php';
require_once BO_DIR . 'includes/updater.php';

/**
 * Nach Plugin-Updates fehlende Seiten und Rollen nachziehen.
 */
add_action( 'init', function () {
	if ( get_option( 'bo_db_version' ) !== BO_VERSION ) {
		bo_register_roles();
		bo_create_pages();
		update_option( 'bo_db_version', BO_VERSION );
	}
}, 20 );

register_activation_hook( __FILE__, 'bo_activate' );
register_deactivation_hook( __FILE__, 'bo_deactivate' );

function bo_activate() {
	bo_register_roles();
	bo_register_content_types();
	bo_seed_terms();
	bo_create_pages();
	flush_rewrite_rules();
}

function bo_deactivate() {
	wp_clear_scheduled_hook( 'bo_pull_feeds' );
	flush_rewrite_rules();
}

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'bo-style', BO_URL . 'assets/css/bo.css', array(), BO_VERSION );
} );

add_action( 'login_enqueue_scripts', function () {
	wp_enqueue_style( 'bo-style', BO_URL . 'assets/css/bo.css', array(), BO_VERSION );
} );
