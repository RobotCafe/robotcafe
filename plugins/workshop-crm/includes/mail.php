<?php
/**
 * Mail that passes spam checks on shared hosting.
 *
 * On Hostinger shared hosting (and many others) PHP mail leaves through a relay that rewrites
 * the envelope sender to the server's own address, so SPF can never match the site's domain and
 * DMARC fails. A DKIM signature for the site's domain fixes that. This signs every message whose
 * From is on the site's domain, if a key file exists:
 *
 *   wp-content/wcrm-dkim.php   (outside the plugin, never in git)
 *   <?php defined( 'ABSPATH' ) || exit; return array( 'selector' => 'wc1', 'key' => '-----BEGIN PRIVATE KEY-----...' );
 *
 * and the DNS has TXT <selector>._domainkey.<domain> = "v=DKIM1; k=rsa; p=<public key>".
 * The file name can be changed with the 'wcrm_dkim_file' filter. If another plugin already
 * signed the message (e.g. robotcafe-core), nothing is changed.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'phpmailer_init', function ( $mailer ) {
	if ( ! empty( $mailer->DKIM_domain ) ) {
		return; // Already signed by something else.
	}
	$file = apply_filters( 'wcrm_dkim_file', WP_CONTENT_DIR . '/wcrm-dkim.php' );
	if ( ! $file || ! is_readable( $file ) ) {
		return;
	}
	$host = strtolower( preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	if ( ! $host || ! str_ends_with( strtolower( (string) $mailer->From ), '@' . $host ) ) {
		return;
	}
	$cfg = include $file;
	if ( is_array( $cfg ) && ! empty( $cfg['selector'] ) && ! empty( $cfg['key'] ) ) {
		$mailer->DKIM_domain         = $host;
		$mailer->DKIM_selector       = $cfg['selector'];
		$mailer->DKIM_private_string = $cfg['key'];
		$mailer->DKIM_identity       = $mailer->From;
	}
}, 20 ); // After site plugins at the default priority.
