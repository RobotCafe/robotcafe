<?php
/**
 * Plugin Name: Robot Café Core
 * Description: Services list, the quote form ([robotcafe_quote]), where quote requests are sent, and the one-page home layout's addresses. Kept separate from the theme so content survives a theme change.
 * Version: 1.2.0
 * Author: Nicolas de Cosson
 * License: GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

const ROBOTCAFE_CORE_VERSION = '1.2.0';

/* -------------------------------------------------------------------------
 * Services: one item per service on the home page (title, text, picture).
 * Order: the "Order" box under Page Attributes (lowest first).
 * ---------------------------------------------------------------------- */
add_action( 'init', function () {
	register_post_type( 'service', array(
		'labels'        => array(
			'name'          => 'Services',
			'singular_name' => 'Service',
			'add_new_item'  => 'Add New Service',
			'edit_item'     => 'Edit Service',
			'all_items'     => 'All Services',
		),
		'description'   => 'The service tiles on the home page.',
		'public'        => false, // shown on the home page only, no page of their own
		'show_ui'       => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-hammer',
		'menu_position' => 5,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes', 'custom-fields' ),
	) );

	// Strikingly id of each imported item, so re-running the importer updates instead of duplicating.
	$auth = function () {
		return current_user_can( 'edit_posts' );
	};
	foreach ( array( 'attachment', 'service', 'page' ) as $type ) {
		register_post_meta( $type, 'rc_source_id', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	}
} );

// /wp/v2/media?rc_source_id=<id> for the importer.
add_filter( 'rest_attachment_query', function ( $args, $request ) {
	$id = $request->get_param( 'rc_source_id' );
	if ( $id ) {
		$args['meta_query'] = array( array( 'key' => 'rc_source_id', 'value' => sanitize_text_field( $id ) ) );
	}
	return $args;
}, 10, 2 );

/** Services in display order. */
function robotcafe_services() {
	return get_posts( array(
		'post_type'      => 'service',
		'posts_per_page' => 50,
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
	) );
}

/* -------------------------------------------------------------------------
 * Where quote requests go: Settings > General > "Quote requests go to".
 * ---------------------------------------------------------------------- */
add_action( 'init', function () {
	register_setting( 'general', 'rc_quote_email', array(
		'type'              => 'string',
		'sanitize_callback' => 'sanitize_email',
		'show_in_rest'      => true,
		'default'           => '',
	) );
} );
add_action( 'admin_init', function () {
	add_settings_field( 'rc_quote_email', 'Quote requests go to', function () {
		printf(
			'<input type="email" class="regular-text" name="rc_quote_email" value="%s"><p class="description">The quote form on the home page sends here. Empty: the Administration Email Address above.</p>',
			esc_attr( get_option( 'rc_quote_email' ) )
		);
	}, 'general' );
} );

function robotcafe_quote_to() {
	$to = get_option( 'rc_quote_email' );
	return is_email( $to ) ? $to : get_option( 'admin_email' );
}

/* -------------------------------------------------------------------------
 * Quote form: [robotcafe_quote]
 * Spam protection: a hidden field people never fill, a minimum fill time (the start time is
 * signed, so a bot cannot fake it), at most 5 messages per hour from one address, and Cloudflare
 * Turnstile ("are you human", usually invisible) when its keys are on the server. No nonce: pages
 * are cached, and a cached nonce expires after a day and would block real visitors.
 *
 * Turnstile keys live outside git, in wp-content/robotcafe-turnstile.php:
 *   <?php defined( 'ABSPATH' ) || exit; return array( 'site' => '0x...', 'secret' => '0x...' );
 * No file: no Turnstile (the other checks still apply).
 *
 * Sales pitches typed by people (SEO, marketing, "I reviewed your website") pass every check
 * above, so the wording is screened too: two or more signs and the request is not emailed. With
 * the CRM it is kept as a lead with status Spam (no client record made), so a real customer caught
 * by mistake can still be found; change the status to New to treat it as a normal lead.
 * ---------------------------------------------------------------------- */
const ROBOTCAFE_QUOTE_MAX_MB = 10;

/** Turnstile keys (array with 'site' and 'secret'), or false. */
function robotcafe_turnstile() {
	static $keys = null;
	if ( null === $keys ) {
		$keys = false;
		$file = apply_filters( 'robotcafe_turnstile_file', WP_CONTENT_DIR . '/robotcafe-turnstile.php' );
		if ( $file && is_readable( $file ) ) {
			$k = include $file;
			if ( is_array( $k ) && ! empty( $k['site'] ) && ! empty( $k['secret'] ) ) {
				$keys = $k;
			}
		}
	}
	return $keys;
}

/** The form's start time, signed so it cannot be faked: "time.signature". */
function robotcafe_quote_stamp( $t = null ) {
	$t = null === $t ? time() : (int) $t;
	return $t . '.' . substr( hash_hmac( 'sha256', 'rc_quote|' . $t, wp_salt( 'nonce' ) ), 0, 16 );
}

/** Seconds since a signed start time, or -1 if the signature is wrong. */
function robotcafe_quote_age( $stamp ) {
	$t = (int) strtok( (string) $stamp, '.' );
	return $t && hash_equals( robotcafe_quote_stamp( $t ), (string) $stamp ) ? time() - $t : -1;
}

/** Ask Cloudflare whether the Turnstile answer is good. Network trouble lets the message through. */
function robotcafe_turnstile_ok( $token ) {
	$keys = robotcafe_turnstile();
	if ( ! $keys ) {
		return true;
	}
	if ( '' === $token ) {
		return false;
	}
	$r = wp_remote_post(
		'https://challenges.cloudflare.com/turnstile/v0/siteverify',
		array(
			'timeout' => 10,
			'body'    => array(
				'secret'   => $keys['secret'],
				'response' => $token,
				'remoteip' => (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ),
			),
		)
	);
	if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
		return true; // Cloudflare unreachable: do not lose a real request; the other checks still ran.
	}
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	return ! empty( $j['success'] );
}

/**
 * Signs that a message is a sales pitch or spam: a list of the ones found (empty = looks fine).
 * Each sign counts once. Change the list with the 'robotcafe_quote_spam_signs' filter
 * (label => regular expression).
 */
function robotcafe_quote_spam_signs( $name, $mail, $msg ) {
	$signs = apply_filters(
		'robotcafe_quote_spam_signs',
		array(
			'SEO'                    => '/\bs\.?e\.?o\b|search engine/i',
			'Google ranking'         => '/\b(google|search)\s+(rank\w*|visibility|first page|page one|results)|first page of google|rank\w* (higher|on google)/i',
			'organic traffic'        => '/\borganic\s+(search|traffic|growth|reach)/i',
			'backlinks'              => '/\bback-?links?\b|guest post/i',
			'website services'       => '/\b(web\s?site|site)\s+(traffic|redesign|audit|analysis|revamp|speed)|\bweb (design|development) (services|agency|team)/i',
			'marketing'              => '/\b(digital|social media|online|email) marketing|marketing (agency|services|strategy)|lead generation|more (leads|clients|traffic)\b/i',
			'reviewed your website'  => '/\b(i|we)\s+(have\s+)?(reviewed|analy[sz]ed|audited|checked|went through|came across|noticed)\s+(your|ur)\s+(web\s?site|site)/i',
			'competitors'            => '/\bcompetitors?\b/i',
			'no-obligation offer'    => '/\bno[- ]obligation|\bfree (audit|analysis|report|consultation|trial)\b/i',
			'apps and outsourcing'   => '/\b(mobile )?app development|\boutsourc\w*|\bvirtual assistant/i',
			'money or crypto'        => '/\b(crypto\w*|bitcoin|forex|casino|loan offer|investment opportunity|business funding)\b/i',
			'reply prompt'           => '/\bunsubscribe\b|reply (with )?["\']?(yes|stop|interested)\b|would you like (to see|me to send)/i',
			'several links'          => '/(https?:\/\/|www\.).*(https?:\/\/|www\.)/is',
		)
	);
	$text  = $name . "\n" . $mail . "\n" . $msg;
	$found = array();
	foreach ( $signs as $label => $re ) {
		if ( @preg_match( $re, $text ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			$found[] = $label;
		}
	}
	return $found;
}

/** File types the quote form accepts (emailed only, never published). */
function robotcafe_quote_file_types() {
	return array_flip( array( 'jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'pdf', 'svg', 'dxf', 'ai', 'eps', 'stl', '3mf', 'obj', 'zip' ) );
}

add_shortcode( 'robotcafe_quote', function () {
	$status = isset( $_GET['quote'] ) ? sanitize_key( $_GET['quote'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	ob_start();
	if ( 'sent' === $status ) {
		echo '<p class="rc-form-msg" role="status">Thanks! Your message is on its way. We usually reply within a couple of days.</p>';
	} elseif ( 'error' === $status ) {
		echo '<p class="rc-form-msg rc-form-err" role="alert">Sorry, the message could not be sent. Please check your name, email and message, and try again.</p>';
	} elseif ( 'human' === $status ) {
		echo '<p class="rc-form-msg rc-form-err" role="alert">Sorry, we could not confirm you are a person. Please wait for the check above the Send button to finish (or tick its box), then send again. Your browser may need to allow challenges.cloudflare.com.</p>';
	}
	$keys = robotcafe_turnstile();
	if ( $keys ) {
		wp_enqueue_script( 'cf-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, array( 'in_footer' => true, 'strategy' => 'defer' ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
	}
	?>
	<form class="rc-quote" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="robotcafe_quote">
		<input type="hidden" name="rc_t" value="<?php echo esc_attr( robotcafe_quote_stamp() ); ?>">
		<p><label for="rc-name">Name</label><input id="rc-name" type="text" name="rc_name" required maxlength="100" autocomplete="name"></p>
		<p><label for="rc-email">Email</label><input id="rc-email" type="email" name="rc_email" required maxlength="200" autocomplete="email"></p>
		<p><label for="rc-message">Message</label><textarea id="rc-message" name="rc_message" required rows="6" maxlength="5000" placeholder="What would you like made? Material, size, quantity, deadline: anything you know so far."></textarea></p>
		<p class="rc-file"><label for="rc-file">Attach a file <span>(optional)</span></label><input id="rc-file" type="file" name="rc_file" accept="<?php echo esc_attr( '.' . implode( ',.', array_keys( robotcafe_quote_file_types() ) ) ); ?>"><small>Logo, sketch, photo or design file (<?php echo esc_html( strtoupper( implode( ', ', array_keys( robotcafe_quote_file_types() ) ) ) ); ?>), up to <?php echo (int) ROBOTCAFE_QUOTE_MAX_MB; ?> MB.</small></p>
		<p class="rc-hp" aria-hidden="true"><label>Leave this empty <input type="text" name="rc_website" tabindex="-1" autocomplete="off"></label></p>
		<?php if ( $keys ) : ?>
		<div class="cf-turnstile rc-turnstile" data-sitekey="<?php echo esc_attr( $keys['site'] ); ?>" data-theme="auto" data-size="flexible"></div>
		<?php endif; ?>
		<p><button type="submit">Send request</button></p>
	</form>
	<?php
	return ob_get_clean();
} );

function robotcafe_quote_handle() {
	$back = wp_get_referer() ?: home_url( '/' );
	$back = remove_query_arg( 'quote', $back );
	$go   = function ( $status ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'quote', $status, $back ) . '#contact' );
		exit;
	};
	$name = sanitize_text_field( wp_unslash( $_POST['rc_name'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$mail = sanitize_email( wp_unslash( $_POST['rc_email'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$msg  = sanitize_textarea_field( wp_unslash( $_POST['rc_message'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$hp   = (string) ( $_POST['rc_website'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$age  = robotcafe_quote_age( wp_unslash( $_POST['rc_t'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	// Bots: pretend success so they learn nothing.
	if ( '' !== $hp || $age < 3 ) {
		$go( 'sent' );
	}
	// Turnstile: always say so, so a real person (slow check, blocked script) knows to retry.
	$token = sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! robotcafe_turnstile_ok( $token ) ) {
		$go( 'human' );
	}
	if ( '' === $name || ! is_email( $mail ) || '' === $msg ) {
		$go( 'error' );
	}
	$key   = 'rc_quote_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$count = (int) get_transient( $key );
	if ( $count >= 5 ) {
		$go( 'sent' );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	// Optional attachment: checked, emailed, then deleted. Never stored in the media library.
	$attach = array();
	$tmpdir = '';
	$note   = '';
	$f      = $_FILES['rc_file'] ?? null; // phpcs:ignore WordPress.Security.NonceVerification
	if ( $f && UPLOAD_ERR_NO_FILE !== (int) $f['error'] ) {
		$types = robotcafe_quote_file_types();
		$fname = sanitize_file_name( wp_basename( (string) $f['name'] ) );
		$ext   = strtolower( pathinfo( $fname, PATHINFO_EXTENSION ) );
		if ( UPLOAD_ERR_OK !== (int) $f['error'] || ! isset( $types[ $ext ] ) || (int) $f['size'] > ROBOTCAFE_QUOTE_MAX_MB * MB_IN_BYTES || ! is_uploaded_file( $f['tmp_name'] ) ) {
			$go( 'error' );
		}
		$tmpdir = trailingslashit( get_temp_dir() ) . 'rc-quote-' . wp_generate_password( 12, false );
		if ( wp_mkdir_p( $tmpdir ) && move_uploaded_file( $f['tmp_name'], $tmpdir . '/' . $fname ) ) {
			$attach[] = $tmpdir . '/' . $fname;
			$note     = "\nAttached: $fname (" . size_format( (int) $f['size'] ) . ')';
		}
	}

	// Sales pitches: no email; kept in the CRM as Spam (if active) in case it was a real customer.
	$signs = robotcafe_quote_spam_signs( $name, $mail, $msg );
	if ( count( $signs ) >= 2 ) {
		if ( function_exists( 'wcrm_capture_lead' ) ) {
			wcrm_capture_lead(
				array(
					'name'    => $name,
					'email'   => $mail,
					'message' => $msg . "\n\n[Held as spam: " . implode( ', ', $signs ) . '. Change the status to New if this is a real request.]',
					'source'  => 'Quote form on the website (held as spam)',
					'status'  => 'spam',
				)
			);
		}
		foreach ( $attach as $p ) {
			wp_delete_file( $p );
		}
		if ( $tmpdir ) {
			@rmdir( $tmpdir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		}
		$go( 'sent' );
	}

	// Workshop CRM (if active): save the request as a lead, with its file, and link to it.
	$crm = '';
	if ( function_exists( 'wcrm_capture_lead' ) ) {
		$files = array();
		foreach ( $attach as $p ) {
			$files[] = array( 'path' => $p, 'name' => wp_basename( $p ) );
		}
		$lead = wcrm_capture_lead(
			array(
				'name'    => $name,
				'email'   => $mail,
				'message' => $msg,
				'source'  => 'Quote form on the website',
				'files'   => $files,
			)
		);
		if ( $lead ) {
			$crm = "\n\nOpen in the CRM (lead, make a quote): " . wcrm_admin_link( $lead );
		}
	}

	$sent = wp_mail(
		robotcafe_quote_to(),
		'[Robot Café] Quote request from ' . $name,
		"Name: $name\nEmail: $mail$note\n\n$msg$crm\n\n-- \nSent from the quote form on " . home_url( '/' ),
		array( 'Reply-To: ' . $name . ' <' . $mail . '>' ),
		$attach
	);
	foreach ( $attach as $p ) {
		wp_delete_file( $p );
	}
	if ( $tmpdir ) {
		@rmdir( $tmpdir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	$go( $sent ? 'sent' : 'error' );
}
add_action( 'admin_post_nopriv_robotcafe_quote', 'robotcafe_quote_handle' );
add_action( 'admin_post_robotcafe_quote', 'robotcafe_quote_handle' );

/* -------------------------------------------------------------------------
 * Outgoing mail passes DMARC by DKIM signature.
 * Hostinger's relay (MailChannels) always rewrites the envelope sender to the server's own
 * address (noreply@srvNNN.main-hosting.eu), so SPF can never align with robotcafe.ca; setting
 * PHPMailer's Sender was tried in 1.0.1 and had no effect. Instead every message whose From is
 * on the site's domain is DKIM-signed for that domain. The key lives outside the plugin and
 * outside git, in wp-content/robotcafe-dkim.php (returns selector + PEM key); the public key is
 * the DNS TXT record <selector>._domainkey.<domain>. No key file: mail is sent unsigned.
 * ---------------------------------------------------------------------- */
add_filter( 'wp_mail_from_name', function ( $name ) {
	return 'WordPress' === $name ? 'Robot Café' : $name;
} );
add_action( 'phpmailer_init', function ( $mailer ) {
	$file = WP_CONTENT_DIR . '/robotcafe-dkim.php';
	if ( ! is_readable( $file ) ) {
		return;
	}
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$host = preg_replace( '/^www\./', '', $host );
	if ( ! $host || ! str_ends_with( strtolower( (string) $mailer->From ), '@' . $host ) ) {
		return;
	}
	$cfg = include $file;
	if ( ! is_array( $cfg ) || empty( $cfg['selector'] ) || empty( $cfg['key'] ) ) {
		return;
	}
	$mailer->DKIM_domain         = $host;
	$mailer->DKIM_selector       = $cfg['selector'];
	$mailer->DKIM_private_string = $cfg['key'];
	$mailer->DKIM_identity       = $mailer->From;
} );

/* -------------------------------------------------------------------------
 * Addresses. The home page is one long page made of four pages (Home, Services, About,
 * Contact), each edited on its own. /services/, /about/ and /contact/ jump to their section.
 * The old Strikingly menu used /#2 and /#4; the theme keeps those anchors too.
 * ---------------------------------------------------------------------- */
function robotcafe_section_pages() {
	return array( 'services' => 'services', 'ideas' => 'ideas', 'about' => 'about', 'contact' => 'contact' );
}
add_action( 'template_redirect', function () {
	if ( is_admin() || is_preview() || is_customize_preview() ) {
		return;
	}
	foreach ( robotcafe_section_pages() as $slug => $anchor ) {
		if ( is_page( $slug ) ) {
			wp_safe_redirect( home_url( '/#' . $anchor ), 302 );
			exit;
		}
	}
} );

/* -------------------------------------------------------------------------
 * One-time setup: plain /page-name/ addresses, then rebuild the rewrite rules.
 * ---------------------------------------------------------------------- */
function robotcafe_core_setup() {
	global $wp_rewrite;
	if ( ! get_option( 'robotcafe_core_setup_done' ) ) {
		// set_permalink_structure() updates the option AND the in-memory rules, so the flush
		// below builds rules for the new structure (update_option alone does not).
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		update_option( 'robotcafe_core_setup_done', 1 );
	}
	// Switch to the Robot Café theme once (the REST API cannot activate themes). Later theme
	// changes in Appearance > Themes are left alone.
	if ( ! get_option( 'robotcafe_theme_switched' ) && wp_get_theme( 'robotcafe' )->exists() ) {
		update_option( 'robotcafe_theme_switched', 1 );
		if ( 'robotcafe' !== get_stylesheet() ) {
			switch_theme( 'robotcafe' );
		}
	}
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, function () {
	delete_option( 'robotcafe_core_version' );
} );
add_action( 'init', function () {
	if ( get_option( 'robotcafe_core_version' ) !== ROBOTCAFE_CORE_VERSION ) {
		robotcafe_core_setup();
		update_option( 'robotcafe_core_version', ROBOTCAFE_CORE_VERSION );
	}
}, 99 );
