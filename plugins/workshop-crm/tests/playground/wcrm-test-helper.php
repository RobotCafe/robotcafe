<?php
/**
 * TEST ONLY, for a local WordPress Playground (mounted as an mu-plugin). Never upload to a site.
 * /wp-admin/admin-post.php?action=wcrm_test_lead makes a lead the way a website form does,
 * with a small attached file.
 */

defined( 'ABSPATH' ) || exit;

$wcrm_test = function () {
	$tmp = wp_tempnam( 'logo.svg' );
	file_put_contents( $tmp, '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>' ); // phpcs:ignore
	$id = wcrm_capture_lead(
		array(
			'name'    => 'Form Visitor',
			'email'   => 'visitor@example.com',
			'message' => 'Could you engrave our logo on 60 bamboo coasters?',
			'source'  => 'Quote form on the website (test)',
			'files'   => array( array( 'path' => $tmp, 'name' => 'logo.svg' ) ),
		)
	);
	wp_delete_file( $tmp );
	wp_send_json( array( 'lead' => $id, 'link' => wcrm_admin_link( $id ) ) );
};
add_action( 'admin_post_nopriv_wcrm_test_lead', $wcrm_test );
add_action( 'admin_post_wcrm_test_lead', $wcrm_test );

// Sign every message at priority 10, as robotcafe-core does on the live site, with a throwaway key
// the walk makes and posts to admin-post.php?action=wcrm_test_dkim_key (Playground's PHP cannot make
// keys: no openssl.cnf), so the walk can check the signature is dropped when a sending service sends.
add_action( 'admin_post_wcrm_test_dkim_key', function () {
	update_option( 'wcrm_test_dkim_key', wp_unslash( $_POST['key'] ?? '' ), false ); // phpcs:ignore
	wp_send_json( array( 'dkim' => 'on' ) );
} );
add_action( 'phpmailer_init', function ( $m ) {
	$key = get_option( 'wcrm_test_dkim_key' );
	if ( $key ) {
		$m->DKIM_domain         = 'example.com';
		$m->DKIM_selector       = 'test1';
		$m->DKIM_private_string = $key;
		$m->DKIM_identity       = $m->From;
	}
}, 10 );

// Keep the last outgoing message as PHPMailer built it (Playground cannot send mail);
// /wp-admin/admin-post.php?action=wcrm_test_last_mail shows it.
add_action( 'phpmailer_init', function ( $m ) {
	$m->preSend(); // Builds the MIME message without sending.
	update_option( 'wcrm_test_last_mail', $m->getSentMIMEMessage(), false );
}, 99 );
add_action( 'admin_post_wcrm_test_last_mail', function () {
	header( 'Content-Type: text/plain; charset=utf-8' );
	echo get_option( 'wcrm_test_last_mail', '(none)' ); // phpcs:ignore
	exit;
} );

// /wp-admin/admin-post.php?action=wcrm_test_smtp_on pretends the "Send from" address is an SMTP
// mailbox (fake server on a closed local port, so sending fails at once; the message is still kept).
add_filter( 'wcrm_smtp_file', function ( $file ) {
	if ( ! get_option( 'wcrm_test_smtp' ) ) {
		return $file;
	}
	$f = WP_CONTENT_DIR . '/wcrm-test-smtp.php';
	$s = wcrm_settings();
	file_put_contents( $f, "<?php return array( 'host' => '127.0.0.1', 'port' => 2, 'user' => 'login@smtp.example', 'pass' => 'x', 'from' => " . var_export( $s['from_email'], true ) . " );" ); // phpcs:ignore
	return $f;
} );
add_action( 'admin_post_wcrm_test_smtp_on', function () {
	update_option( 'wcrm_test_smtp', 1, false );
	wp_send_json( array( 'smtp' => 'on' ) );
} );
