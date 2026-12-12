<?php
/**
 * Leads from contact forms.
 *
 * Any form can hand a request to the CRM:
 *
 *   if ( function_exists( 'wcrm_capture_lead' ) ) {
 *       $lead_id = wcrm_capture_lead( array(
 *           'name' => $name, 'email' => $email, 'phone' => '', 'message' => $msg,
 *           'source' => 'Quote form',
 *           'status' => 'new', // or 'spam': kept for a look, no client record made
 *           'files' => array( array( 'path' => $tmp_file, 'name' => 'logo.png' ) ),
 *       ) );
 *       $link = wcrm_admin_link( $lead_id ); // For the notification email.
 *   }
 *
 * Files are copied into uploads/wcrm-private/ (web access denied) and downloaded only through
 * an admin-only link.
 */

defined( 'ABSPATH' ) || exit;

function wcrm_capture_lead( array $d ) {
	$name  = sanitize_text_field( $d['name'] ?? '' );
	$email = sanitize_email( $d['email'] ?? '' );
	$phone = sanitize_text_field( $d['phone'] ?? '' );
	$msg   = sanitize_textarea_field( $d['message'] ?? '' );
	$status = array_key_exists( $d['status'] ?? '', wcrm_statuses( 'wcrm_lead' ) ) ? $d['status'] : 'new';
	$client = 'spam' === $status ? 0 : wcrm_client_for( $name, $email, $phone );
	$id     = wp_insert_post(
		array(
			'post_type'   => 'wcrm_lead',
			'post_status' => 'private',
			'post_title'  => ( $name ?: $email ) . ' — ' . wp_trim_words( $msg, 8, '…' ),
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	wcrm_set( $id, 'client_id', $client );
	wcrm_set( $id, 'name', $name );
	wcrm_set( $id, 'email', $email );
	wcrm_set( $id, 'phone', $phone );
	wcrm_set( $id, 'message', $msg );
	wcrm_set( $id, 'source', sanitize_text_field( $d['source'] ?? '' ) );
	wcrm_set( $id, 'status', $status );

	$files = array();
	foreach ( (array) ( $d['files'] ?? array() ) as $f ) {
		$stored = wcrm_store_private_file( $f['path'] ?? '', $f['name'] ?? '' );
		if ( $stored ) {
			$files[] = $stored;
		}
	}
	wcrm_set( $id, 'files', $files );
	return (int) $id;
}

/** Edit-screen link for any CRM record. */
function wcrm_admin_link( $id ) {
	return admin_url( 'post.php?post=' . (int) $id . '&action=edit' );
}

/** The private folder, created with web access denied. */
function wcrm_private_dir() {
	$dir = trailingslashit( wp_upload_dir()['basedir'] ) . 'wcrm-private';
	if ( ! is_dir( $dir ) ) {
		wp_mkdir_p( $dir );
	}
	if ( ! file_exists( $dir . '/.htaccess' ) ) {
		file_put_contents( $dir . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( ! file_exists( $dir . '/index.php' ) ) {
		file_put_contents( $dir . '/index.php', "<?php // Silence.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	return $dir;
}

/** Copy a file into the private folder under a random name. Returns [name, file, size] or null. */
function wcrm_store_private_file( $path, $name ) {
	if ( ! $path || ! is_readable( $path ) ) {
		return null;
	}
	$name = sanitize_file_name( wp_basename( $name ?: $path ) );
	$file = wp_generate_password( 20, false ) . '-' . $name;
	if ( ! copy( $path, wcrm_private_dir() . '/' . $file ) ) {
		return null;
	}
	return array( 'name' => $name, 'file' => $file, 'size' => (int) filesize( $path ) );
}

function wcrm_file_url( $lead_id, $index ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=wcrm_file&lead=' . (int) $lead_id . '&i=' . (int) $index ), 'wcrm_file_' . (int) $lead_id );
}

add_action( 'admin_post_wcrm_file', function () {
	$lead = (int) ( $_GET['lead'] ?? 0 );
	if ( ! current_user_can( 'manage_options' ) || 'wcrm_lead' !== get_post_type( $lead ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'wcrm_file_' . $lead );
	$files = (array) wcrm_get( $lead, 'files', array() );
	$f     = $files[ (int) ( $_GET['i'] ?? -1 ) ] ?? null;
	$path  = $f ? wcrm_private_dir() . '/' . basename( $f['file'] ) : '';
	if ( ! $path || ! is_readable( $path ) ) {
		wp_die( 'File not found.' );
	}
	$type = wp_check_filetype( $f['name'] )['type'] ?: 'application/octet-stream';
	nocache_headers();
	header( 'Content-Type: ' . $type );
	header( 'Content-Disposition: attachment; filename="' . str_replace( '"', '', $f['name'] ) . '"' );
	header( 'Content-Length: ' . filesize( $path ) );
	readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	exit;
} );

/** Deleting a lead for good also deletes its files. */
add_action( 'before_delete_post', function ( $id ) {
	if ( 'wcrm_lead' !== get_post_type( $id ) ) {
		return;
	}
	foreach ( (array) wcrm_get( $id, 'files', array() ) as $f ) {
		$path = wcrm_private_dir() . '/' . basename( $f['file'] ?? '' );
		if ( is_file( $path ) ) {
			wp_delete_file( $path );
		}
	}
} );
