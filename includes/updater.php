<?php
/**
 * Selbst-Update aus GitHub (ab 1.3.1): Das Plugin prüft stündlich die Version im Repo
 * und bietet sie über den normalen WordPress-Update-Weg an (Auto-Update möglich).
 * Öffentliches Repo, kein Token nötig. Quellcode enthält keine Zugangsdaten.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'BO_UPDATE_REPO' ) ) {
	define( 'BO_UPDATE_REPO', 'alexanderkorn-lab/boersenoase-brief' );
}
if ( ! defined( 'BO_UPDATE_BRANCH' ) ) {
	define( 'BO_UPDATE_BRANCH', 'main' );
}

function bo_remote_version() {
	if ( is_admin() && ! empty( $_GET['force-check'] ) ) {
		delete_transient( 'bo_remote_version' );
	}
	$cached = get_transient( 'bo_remote_version' );
	if ( false !== $cached ) {
		return $cached;
	}
	$url = 'https://raw.githubusercontent.com/' . BO_UPDATE_REPO . '/' . BO_UPDATE_BRANCH . '/boersenoase-brief.php?t=' . time();
	$r   = wp_remote_get( $url, array( 'timeout' => 10 ) );
	$ver = '';
	if ( ! is_wp_error( $r ) && 200 === wp_remote_retrieve_response_code( $r ) ) {
		if ( preg_match( '/^\s*\*\s*Version:\s*([0-9][0-9.]*)\s*$/mi', wp_remote_retrieve_body( $r ), $m ) ) {
			$ver = $m[1];
		}
	}
	set_transient( 'bo_remote_version', $ver, $ver ? 15 * MINUTE_IN_SECONDS : 5 * MINUTE_IN_SECONDS );
	return $ver;
}

add_filter( 'pre_set_site_transient_update_plugins', function ( $t ) {
	if ( ! is_object( $t ) ) {
		return $t;
	}
	$remote = bo_remote_version();
	if ( $remote && version_compare( $remote, BO_VERSION, '>' ) ) {
		$file                = plugin_basename( BO_DIR . 'boersenoase-brief.php' );
		$t->response[ $file ] = (object) array(
			'slug'        => 'boersenoase-brief',
			'plugin'      => $file,
			'new_version' => $remote,
			'url'         => 'https://github.com/' . BO_UPDATE_REPO,
			'package'     => 'https://github.com/' . BO_UPDATE_REPO . '/archive/refs/heads/' . BO_UPDATE_BRANCH . '.zip',
		);
	}
	return $t;
} );

/* GitHub-Zip hat den Ordner "repo-branch": auf boersenoase-brief umbenennen. */
add_filter( 'upgrader_source_selection', function ( $source, $remote_source, $upgrader, $hook_extra ) {
	if ( empty( $hook_extra['plugin'] ) || false === strpos( $hook_extra['plugin'], 'boersenoase-brief' ) ) {
		return $source;
	}
	$new = trailingslashit( $remote_source ) . 'boersenoase-brief/';
	if ( trailingslashit( $source ) === $new ) {
		return $source;
	}
	global $wp_filesystem;
	if ( $wp_filesystem && $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $new ), true ) ) {
		return $new;
	}
	return new WP_Error( 'bo_update_rename', 'Update konnte nicht vorbereitet werden.' );
}, 10, 4 );

/* Automatische Updates für dieses Plugin einschalten. */
add_filter( 'auto_update_plugin', function ( $update, $item ) {
	if ( isset( $item->slug ) && 'boersenoase-brief' === $item->slug ) {
		return true;
	}
	return $update;
}, 10, 2 );

/* Nach dem Update Cache leeren. */
add_action( 'upgrader_process_complete', function () {
	delete_transient( 'bo_remote_version' );
}, 10, 0 );
