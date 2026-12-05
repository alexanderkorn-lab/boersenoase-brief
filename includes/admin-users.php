<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Mitgliederdaten im Benutzerprofil (nur für Administratoren)
 * ------------------------------------------------------------------ */

function bo_user_fields( $user ) {
	if ( ! current_user_can( 'promote_users' ) ) {
		return;
	}
	if ( ! in_array( 'bo_mitglied', (array) $user->roles, true ) ) {
		return;
	}
	wp_nonce_field( 'bo_user_save', 'bo_user_nonce' );
	$level = bo_user_level( $user->ID );
	$until = get_user_meta( $user->ID, 'bo_access_until', true );
	$note  = get_user_meta( $user->ID, 'bo_note', true );
	?>
	<h2>Börsenoase – Mitgliedschaft</h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="bo_level">Stufe</label></th>
			<td>
				<select name="bo_level" id="bo_level">
					<option value="1" <?php selected( $level, 1 ); ?>>Basis (Newsletter)</option>
					<option value="2" <?php selected( $level, 2 ); ?>>Premium (Newsletter, Investmentprozess, Checks)</option>
				</select>
				<p class="description">Wirkt nur, wenn die Abo-Stufen in den Einstellungen aktiv sind.</p>
			</td>
		</tr>
		<tr>
			<th><label for="bo_access_until">Zugang bis</label></th>
			<td><input type="date" name="bo_access_until" id="bo_access_until" value="<?php echo esc_attr( $until ); ?>">
			<p class="description">Leer = unbefristet.</p></td>
		</tr>
		<tr>
			<th><label for="bo_note">Notiz</label></th>
			<td><textarea name="bo_note" id="bo_note" rows="3" class="regular-text"><?php echo esc_textarea( $note ); ?></textarea></td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'bo_user_fields' );
add_action( 'edit_user_profile', 'bo_user_fields' );

function bo_user_fields_save( $user_id ) {
	if ( ! current_user_can( 'promote_users' ) || ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	if ( ! isset( $_POST['bo_user_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bo_user_nonce'] ) ), 'bo_user_save' ) ) {
		return;
	}
	$level = isset( $_POST['bo_level'] ) ? absint( $_POST['bo_level'] ) : 2;
	update_user_meta( $user_id, 'bo_level', in_array( $level, array( 1, 2 ), true ) ? $level : 2 );

	$until = isset( $_POST['bo_access_until'] ) ? sanitize_text_field( wp_unslash( $_POST['bo_access_until'] ) ) : '';
	if ( $until && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $until ) ) {
		$until = '';
	}
	update_user_meta( $user_id, 'bo_access_until', $until );
	update_user_meta( $user_id, 'bo_note', isset( $_POST['bo_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bo_note'] ) ) : '' );
}
add_action( 'personal_options_update', 'bo_user_fields_save' );
add_action( 'edit_user_profile_update', 'bo_user_fields_save' );

/* Spalten in der Benutzerliste */
add_filter( 'manage_users_columns', function ( $cols ) {
	$cols['bo_level'] = 'Stufe';
	$cols['bo_until'] = 'Zugang bis';
	return $cols;
} );

add_filter( 'manage_users_custom_column', function ( $out, $col, $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user || ! in_array( 'bo_mitglied', (array) $user->roles, true ) ) {
		return $out;
	}
	if ( 'bo_level' === $col ) {
		return bo_user_level( $user_id ) === 1 ? 'Basis' : 'Premium';
	}
	if ( 'bo_until' === $col ) {
		$until = get_user_meta( $user_id, 'bo_access_until', true );
		if ( ! $until ) {
			return 'unbefristet';
		}
		$txt = esc_html( date_i18n( 'd.m.Y', strtotime( $until ) ) );
		return bo_user_expired( $user_id ) ? '<span style="color:#b32d2e">' . $txt . ' (abgelaufen)</span>' : $txt;
	}
	return $out;
}, 10, 3 );
