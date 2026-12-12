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
 * signed the message (e.g. robotcafe-core), nothing is changed. Mail sent through a sending
 * service (see wcrm-smtp.php below) is not signed here: the service signs it itself.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'phpmailer_init', function ( $mailer ) {
	if ( ! empty( $mailer->DKIM_domain ) || wcrm_smtp_service_for( $mailer ) ) {
		return; // Already signed by something else, or the sending service signs it.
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

/*
 * Optional: send through SMTP (a mailbox on the site's domain, or a sending service such as Brevo
 * or SMTP2GO) instead of the host's PHP mail.
 * On shared hosting PHP mail leaves through a shared relay, with the server's own address as the
 * envelope sender (no MX, SPF not aligned) and a relay IP that blocklists sometimes list. Through
 * the mailbox, the Return-Path is the site's domain and SPF aligns. Enabled by a file outside the
 * plugin and outside git:
 *
 *   wp-content/wcrm-smtp.php
 *   <?php defined( 'ABSPATH' ) || exit; return array( 'host' => 'smtp-relay.brevo.com', 'port' => 587,
 *       'user' => 'xxxx@smtp-brevo.com', 'pass' => '...', 'from' => 'invoices@example.com' );
 *
 * 'from' is the address this applies to; leave it out when the login is that address (a mailbox).
 * Only mail whose From is that address is sent this way. The file name can be changed
 * with the 'wcrm_smtp_file' filter.
 */
function wcrm_smtp_config() {
	static $cfg = null;
	if ( null === $cfg ) {
		$cfg  = false;
		$file = apply_filters( 'wcrm_smtp_file', WP_CONTENT_DIR . '/wcrm-smtp.php' );
		if ( $file && is_readable( $file ) ) {
			$c = include $file;
			if ( is_array( $c ) && ! empty( $c['host'] ) && ! empty( $c['user'] ) && ! empty( $c['pass'] ) ) {
				$c['from'] = strtolower( (string) ( $c['from'] ?? $c['user'] ) );
				$cfg       = is_email( $c['from'] ) ? $c : false;
			}
		}
	}
	return $cfg;
}

/** The From address that is sent through SMTP; '' if none. */
function wcrm_smtp_address() {
	$c = wcrm_smtp_config();
	return $c ? $c['from'] : '';
}

/**
 * True when this message goes through a sending service (the login is not the From address,
 * e.g. Brevo). Such a service signs with its own DKIM key for the domain and rewrites the body
 * (tracking pixel, links), which would break a signature added here, so none is added.
 */
function wcrm_smtp_service_for( $mailer ) {
	$c = wcrm_smtp_config();
	return $c && strtolower( (string) $mailer->From ) === $c['from'] && strtolower( (string) $c['user'] ) !== $c['from'];
}

add_action( 'phpmailer_init', function ( $mailer ) {
	$c = wcrm_smtp_config();
	if ( ! $c || strtolower( (string) $mailer->From ) !== $c['from'] ) {
		return;
	}
	if ( wcrm_smtp_service_for( $mailer ) ) {
		// Drop a signature another plugin added earlier (robotcafe-core signs at priority 10).
		$mailer->DKIM_domain         = '';
		$mailer->DKIM_selector       = '';
		$mailer->DKIM_private_string = '';
		$mailer->DKIM_identity       = '';
	}
	$port = (int) ( $c['port'] ?? 465 );
	$mailer->isSMTP();
	$mailer->Host       = $c['host'];
	$mailer->Port       = $port;
	$mailer->SMTPAuth   = true;
	$mailer->Username   = $c['user'];
	$mailer->Password   = $c['pass'];
	$mailer->SMTPSecure = $c['secure'] ?? ( 465 === $port ? 'ssl' : 'tls' );
	$mailer->Sender     = $c['from']; // A mailbox keeps it; a sending service uses its own bounce address.
}, 15 );
