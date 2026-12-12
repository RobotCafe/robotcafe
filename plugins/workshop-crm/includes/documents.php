<?php
/**
 * Quote and invoice documents: one layout used for the print view (save as PDF from the
 * browser), the email sent to the client, and a plain-text version for "Open in Gmail".
 *
 * Sending: From "<business> <from_email>" (on the site's domain, so it passes spam checks),
 * Reply-To the owner's email unless from_email is a mailbox sent through SMTP (see mail.php and
 * wcrm_reply_to_owner()), BCC the owner. "Open in Gmail" instead opens a Gmail draft in the
 * owner's own account to send personally (attach the PDF from the print view).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything a document shows. $over replaces saved values with unsaved ones from the edit form
 * (live preview): type, client_id, result, calc_terms, date, until, job.
 */
function wcrm_doc( $id, array $over = array() ) {
	$type      = $over['type'] ?? get_post_type( $id );
	$client_id = (int) ( $over['client_id'] ?? wcrm_get( $id, 'client_id' ) );
	$result    = $over['result'] ?? wcrm_get( $id, 'result', array() );
	if ( ! $result ) {
		$result = wcrm_compute( $id );
	}
	$s     = wcrm_settings();
	$terms = array_filter( array_map( 'trim', explode( "\n", (string) ( 'wcrm_quote' === $type ? $s['quote_terms'] : $s['invoice_terms'] ) ) ) );
	$terms = array_merge( $terms, (array) ( $over['calc_terms'] ?? wcrm_get( $id, 'calc_terms', array() ) ) );
	if ( ! empty( $result['credit'] ) ) {
		$terms[] = 'New client pricing applied to first order.';
	}
	return array(
		'id'       => $id,
		'type'     => $type,
		'kind'     => 'wcrm_quote' === $type ? 'Quote' : 'Invoice',
		'number'   => wcrm_get( $id, 'number' ),
		'date'     => $over['date'] ?? wcrm_get( $id, 'date' ),
		'until'    => $over['until'] ?? wcrm_get( $id, 'wcrm_quote' === $type ? 'valid_until' : 'due' ),
		'job'      => $over['job'] ?? wcrm_get( $id, 'job' ),
		'status'   => wcrm_get( $id, 'status', 'draft' ),
		'paid_on'  => wcrm_get( $id, 'paid_on' ),
		'paid_by'  => wcrm_pay_methods()[ wcrm_get( $id, 'paid_by' ) ] ?? '',
		'client'   => array(
			'name'    => $client_id ? get_the_title( $client_id ) : '',
			'company' => wcrm_get( $client_id, 'company' ),
			'email'   => wcrm_get( $client_id, 'email' ),
			'phone'   => wcrm_get( $client_id, 'phone' ),
			'address' => wcrm_get( $client_id, 'address' ),
		),
		'r'        => $result,
		'terms'    => $terms,
		'payment'  => 'wcrm_invoice' === $type ? array_filter( array_map( 'trim', explode( "\n", (string) $s['payment'] ) ) ) : array(),
		's'        => $s,
	);
}

function wcrm_date_text( $ymd ) {
	if ( ! $ymd ) {
		return '';
	}
	$t = strtotime( $ymd . ' 12:00' );
	return $t ? wp_date( 'M j, Y', $t ) : $ymd;
}

/** The totals rows after the lines: [label, amount, class]. Shared by every format. */
function wcrm_total_rows( array $r ) {
	$rows   = array();
	$rows[] = array( 'Subtotal', $r['subtotal'], 'sub' );
	if ( $r['rush'] > 0 ) {
		$rows[] = array( 'Rush service (' . wcrm_num( $r['rush_pct'] ) . ' %)', $r['rush'], '' );
	}
	if ( $r['break'] > 0 ) {
		$rows[] = array( 'Quantity discount (' . wcrm_num( $r['break_pct'] ) . ' % for ' . (int) $r['pieces'] . ' pieces)', -$r['break'], '' );
	}
	if ( $r['credit'] > 0 ) {
		$rows[] = array( 'New client credit', -$r['credit'], '' );
	}
	if ( $r['minimum_applied'] ) {
		$rows[] = array( 'Minimum order', $r['minimum'], 'sub' );
	}
	foreach ( $r['taxes'] as $t ) {
		$rows[] = array( $t['label'] . ' ' . wcrm_num( $t['rate'] ) . ' %' . ( $t['number'] ? ' (' . $t['number'] . ')' : '' ), $t['amount'], '' );
	}
	$rows[] = array( 'TOTAL (CAD)', $r['total'], 'total' );
	return $rows;
}

/**
 * Colours and fonts of the documents. Order: neutral defaults, then the filter `wcrm_doc_style`
 * (a theme can hand over its own design), then anything filled in under CRM > Settings > Business.
 */
function wcrm_doc_style() {
	$st = apply_filters(
		'wcrm_doc_style',
		array(
			'accent'    => '#2f5d8a', // Kind of document, headings, laser line.
			'highlight' => '#e0a030', // The dot on the line, the total amount.
			'ink'       => '#1d1917', // Text.
			'paper'     => '#ffffff', // Page background.
			'dark'      => '#1d1917', // The TOTAL band.
			'head_font' => '',        // Google Fonts family name, e.g. "Chakra Petch". Empty = Arial.
			'body_font' => '',
		)
	);
	$s = wcrm_settings();
	foreach ( array( 'accent', 'highlight', 'paper' ) as $k ) {
		if ( ! empty( $s[ 'doc_' . $k ] ) && sanitize_hex_color( $s[ 'doc_' . $k ] ) ) {
			$st[ $k ] = $s[ 'doc_' . $k ];
		}
	}
	foreach ( array( 'head_font', 'body_font' ) as $k ) {
		if ( ! empty( $s[ 'doc_' . $k ] ) ) {
			$st[ $k ] = $s[ 'doc_' . $k ];
		}
	}
	foreach ( array( 'accent', 'highlight', 'ink', 'paper', 'dark' ) as $k ) {
		$st[ $k ] = sanitize_hex_color( $st[ $k ] ?? '' ) ?: '#1d1917';
	}
	foreach ( array( 'head_font', 'body_font' ) as $k ) {
		$st[ $k ] = trim( preg_replace( '/[^A-Za-z0-9 ]/', '', (string) ( $st[ $k ] ?? '' ) ) );
	}
	$stack         = fn( $f ) => ( $f ? "'" . $f . "'," : '' ) . 'Arial,Helvetica,sans-serif';
	$st['head']    = $stack( $st['head_font'] );
	$st['body']    = $stack( $st['body_font'] );
	$st['mono']    = 'ui-monospace,Consolas,Menlo,monospace';
	$st['muted']   = wcrm_mix( $st['ink'], $st['paper'], 0.38 );
	$st['rule']    = wcrm_mix( $st['ink'], $st['paper'], 0.86 );
	$st['fade']    = wcrm_mix( $st['accent'], $st['paper'], 0.8 );
	$fams          = array_unique( array_filter( array( $st['head_font'], $st['body_font'] ) ) );
	$st['fonts']   = $fams ? 'https://fonts.googleapis.com/css2?' . implode( '&', array_map( fn( $f ) => 'family=' . str_replace( ' ', '+', $f ) . ':wght@400;600;700', $fams ) ) . '&display=swap' : '';
	return $st;
}

/** Hex colour $a moved towards $b by $t (0..1). */
function wcrm_mix( $a, $b, $t ) {
	$x = array_map( 'hexdec', str_split( ltrim( $a, '#' ), 2 ) );
	$y = array_map( 'hexdec', str_split( ltrim( $b, '#' ), 2 ) );
	$o = '#';
	for ( $i = 0; $i < 3; $i++ ) {
		$o .= sprintf( '%02x', (int) round( $x[ $i ] + ( $y[ $i ] - $x[ $i ] ) * $t ) );
	}
	return $o;
}

/** The document as HTML with inline styles (works in email and in print). $over: see wcrm_doc(). */
function wcrm_render_doc( $id, array $over = array(), $fonts_link = true ) {
	$d    = wcrm_doc( $id, $over );
	$s    = $d['s'];
	$r    = $d['r'];
	$c    = $d['client'];
	$st   = wcrm_doc_style();
	$e    = fn( $v ) => esc_attr( $v );
	$td   = 'padding:9px 0;border-bottom:1px solid ' . $st['rule'] . ';vertical-align:top;';
	$num  = 'text-align:right;white-space:nowrap;';
	$lab  = 'font-family:' . $st['mono'] . ';font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:' . $st['muted'] . ';';
	$h3   = 'font-family:' . $st['head'] . ';font-size:13px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:' . $st['accent'] . ';margin:26px 0 6px;';
	$logo = ! empty( $s['logo'] ) ? wp_get_attachment_image_url( (int) $s['logo'], 'medium' ) : '';
	ob_start();
	?>
<?php if ( $fonts_link && $st['fonts'] ) : ?><link rel="stylesheet" href="<?php echo esc_url( $st['fonts'] ); ?>"><?php endif; ?>
<div style="font-family:<?php echo $e( $st['body'] ); ?>;color:<?php echo $e( $st['ink'] ); ?>;background:<?php echo $e( $st['paper'] ); ?>;max-width:720px;margin:0 auto;padding:34px 38px 30px;border-radius:10px;font-size:14px;line-height:1.5;-webkit-print-color-adjust:exact;print-color-adjust:exact">
	<table role="presentation" style="width:100%;border-collapse:collapse"><tr>
		<td style="vertical-align:top">
			<?php if ( $logo ) : ?><img src="<?php echo esc_url( $logo ); ?>" alt="<?php echo $e( $s['business_name'] ); ?>" style="display:block;max-height:72px;max-width:220px;height:auto;margin-bottom:10px;border:0"><?php endif; ?>
			<div style="font-family:<?php echo $e( $st['head'] ); ?>;font-size:20px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;line-height:1.15"><?php echo esc_html( $s['business_name'] ); ?></div>
			<?php if ( $s['tagline'] ) : ?><div style="color:<?php echo $e( $st['muted'] ); ?>;margin-top:2px"><?php echo esc_html( $s['tagline'] ); ?></div><?php endif; ?>
			<div style="color:<?php echo $e( $st['muted'] ); ?>;font-size:13px;margin-top:4px">
				<?php echo esc_html( implode( '  ·  ', array_filter( array( $s['owner_email'], $s['phone'] ) ) ) ); ?>
				<?php if ( $s['address'] ) : ?><br><?php echo nl2br( esc_html( $s['address'] ) ); ?><?php endif; ?>
			</div>
		</td>
		<td style="vertical-align:top;text-align:right;white-space:nowrap;padding-left:16px">
			<div style="font-family:<?php echo $e( $st['head'] ); ?>;font-size:30px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:<?php echo $e( $st['accent'] ); ?>;line-height:1"><?php echo esc_html( $d['kind'] ); ?></div>
			<?php if ( $d['number'] ) : ?><div style="<?php echo $e( $lab ); ?>margin-top:8px"><?php echo esc_html( $d['number'] ); ?></div><?php endif; ?>
			<?php if ( 'paid' === $d['status'] ) : ?>
				<div style="display:inline-block;margin-top:10px;padding:3px 12px;border:2px solid #2e7d32;color:#2e7d32;font-family:<?php echo $e( $st['head'] ); ?>;font-weight:700;letter-spacing:.12em;border-radius:4px">PAID<?php echo $d['paid_on'] ? ' ' . esc_html( wcrm_date_text( $d['paid_on'] ) ) : ''; ?></div>
			<?php endif; ?>
		</td>
	</tr></table>

	<?php /* The laser line from the site header: a line that brightens towards a glowing dot. */ ?>
	<table role="presentation" style="width:100%;border-collapse:collapse;margin:22px 0 20px"><tr>
		<td style="height:2px;padding:0;font-size:0;line-height:0;background:<?php echo $e( $st['accent'] ); ?>;background-image:linear-gradient(90deg,<?php echo $e( $st['fade'] ); ?>,<?php echo $e( $st['accent'] ); ?>)">&nbsp;</td>
		<td style="width:8px;padding:0;vertical-align:middle"><div style="width:8px;height:8px;border-radius:50%;background:#ffffff;border:1px solid <?php echo $e( $st['highlight'] ); ?>;box-shadow:0 0 6px 2px <?php echo $e( $st['highlight'] ); ?>"></div></td>
	</tr></table>

	<table role="presentation" style="margin:0 0 22px;border-collapse:collapse">
		<?php
		$meta = array(
			'Date'         => wcrm_date_text( $d['date'] ),
			( 'wcrm_quote' === $d['type'] ? 'Valid until' : 'Due' ) => $d['until'] ? wcrm_date_text( $d['until'] ) : ( 'wcrm_invoice' === $d['type'] ? 'On pickup/delivery' : '' ),
			'Prepared for' => trim( $c['name'] . ( $c['company'] ? ', ' . $c['company'] : '' ) ),
			'Job'          => $d['job'],
		);
		foreach ( $meta as $k => $v ) {
			if ( '' !== (string) $v ) {
				echo '<tr><td style="' . $e( $lab ) . 'padding:4px 22px 4px 0;vertical-align:baseline">' . esc_html( $k ) . '</td><td style="padding:4px 0;font-weight:700;vertical-align:baseline">' . esc_html( $v ) . '</td></tr>';
			}
		}
		?>
	</table>

	<table role="presentation" style="width:100%;border-collapse:collapse">
		<tr>
			<th style="<?php echo $e( $td ); ?>text-align:left;border-bottom:2px solid <?php echo $e( $st['ink'] ); ?>;font-family:<?php echo $e( $st['head'] ); ?>;font-size:12px;letter-spacing:.12em;text-transform:uppercase">Description</th>
			<th style="<?php echo $e( $td . $num ); ?>border-bottom:2px solid <?php echo $e( $st['ink'] ); ?>;font-family:<?php echo $e( $st['head'] ); ?>;font-size:12px;letter-spacing:.12em;text-transform:uppercase">Amount</th>
		</tr>
		<?php foreach ( $r['lines'] as $l ) : ?>
			<tr><td style="<?php echo $e( $td ); ?>padding-right:16px"><?php echo esc_html( $l['desc'] ); ?></td><td style="<?php echo $e( $td . $num ); ?>"><?php echo esc_html( wcrm_price_text( $l['amount'] ) ); ?></td></tr>
		<?php endforeach; ?>
		<?php foreach ( wcrm_total_rows( $r ) as $row ) : ?>
			<?php if ( 'total' === $row[2] ) : ?>
				<tr><td colspan="2" style="padding:14px 0 0">
					<table role="presentation" style="width:100%;border-collapse:collapse"><tr>
						<td style="background:<?php echo $e( $st['dark'] ); ?>;color:#ffffff;padding:13px 18px;border-radius:10px 0 0 10px;text-align:right;font-family:<?php echo $e( $st['head'] ); ?>;font-size:15px;font-weight:700;letter-spacing:.14em;text-transform:uppercase"><?php echo esc_html( $row[0] ); ?></td>
						<td style="background:<?php echo $e( $st['dark'] ); ?>;color:<?php echo $e( $st['highlight'] ); ?>;padding:13px 18px;border-radius:0 10px 10px 0;<?php echo $e( $num ); ?>width:1%;font-family:<?php echo $e( $st['head'] ); ?>;font-size:20px;font-weight:700"><?php echo esc_html( wcrm_price_text( $row[1] ) ); ?></td>
					</tr></table>
				</td></tr>
			<?php else : ?>
				<?php $style = $td . ( 'sub' === $row[2] ? 'font-weight:700;' : 'color:' . $st['muted'] . ';' ); ?>
				<tr><td style="<?php echo $e( $style ); ?>text-align:right;padding-right:18px"><?php echo esc_html( $row[0] ); ?></td><td style="<?php echo $e( $style . $num ); ?>"><?php echo esc_html( wcrm_price_text( $row[1] ) ); ?></td></tr>
			<?php endif; ?>
		<?php endforeach; ?>
	</table>

	<?php if ( $d['payment'] && 'paid' !== $d['status'] ) : ?>
		<div style="<?php echo $e( $h3 ); ?>">How to pay</div>
		<?php foreach ( $d['payment'] as $p ) : ?><div><?php echo esc_html( $p ); ?></div><?php endforeach; ?>
		<div style="color:<?php echo $e( $st['muted'] ); ?>;font-size:13px">Please put <?php echo esc_html( $d['number'] ); ?> in the message.</div>
	<?php endif; ?>
	<?php if ( 'paid' === $d['status'] && $d['paid_by'] ) : ?>
		<p style="margin-top:24px">Paid by <?php echo esc_html( $d['paid_by'] ); ?><?php echo $d['paid_on'] ? ' on ' . esc_html( wcrm_date_text( $d['paid_on'] ) ) : ''; ?>. Thank you!</p>
	<?php endif; ?>
	<?php if ( $d['terms'] ) : ?>
		<div style="<?php echo $e( $h3 ); ?>">Terms</div>
		<?php foreach ( $d['terms'] as $t ) : ?><div style="font-size:13px;color:<?php echo $e( $st['muted'] ); ?>"><?php echo esc_html( $t ); ?></div><?php endforeach; ?>
	<?php endif; ?>
	<?php if ( $s['thanks'] ) : ?><div style="margin-top:28px;font-family:<?php echo $e( $st['head'] ); ?>;font-size:16px;font-weight:700;letter-spacing:.04em;color:<?php echo $e( $st['accent'] ); ?>"><?php echo esc_html( $s['thanks'] ); ?></div><?php endif; ?>
	<?php if ( $s['website'] ) : ?><div style="<?php echo $e( $lab ); ?>margin-top:6px;letter-spacing:.1em;text-transform:none"><?php echo esc_html( preg_replace( '#^https?://|/$#', '', $s['website'] ) ); ?></div><?php endif; ?>
</div>
	<?php
	return ob_get_clean();
}

/** Plain text for an email body (Gmail draft). */
function wcrm_doc_text( $id ) {
	$d    = wcrm_doc( $id );
	$name = $d['client']['name'] ? strtok( $d['client']['name'], ' ' ) : '';
	$out  = 'Hi' . ( $name ? ' ' . $name : '' ) . ",\n\n";
	$out .= ( 'Quote' === $d['kind'] ? 'Here is your quote' : 'Here is your invoice' ) . ( $d['job'] ? ' for ' . $d['job'] : '' ) . ' (' . $d['number'] . ").\n\n";
	foreach ( $d['r']['lines'] as $l ) {
		$out .= $l['desc'] . ': ' . wcrm_price_text( $l['amount'] ) . "\n";
	}
	$out .= "\n";
	foreach ( wcrm_total_rows( $d['r'] ) as $row ) {
		$out .= $row[0] . ': ' . wcrm_price_text( $row[1] ) . "\n";
	}
	if ( $d['until'] && 'Quote' === $d['kind'] ) {
		$out .= "\nValid until " . wcrm_date_text( $d['until'] ) . ".\n";
	}
	if ( $d['payment'] && 'paid' !== $d['status'] ) {
		$out .= "\nHow to pay:\n" . implode( "\n", $d['payment'] ) . "\nPlease put " . $d['number'] . " in the message.\n";
	}
	$out .= "\n" . $d['s']['thanks'] . "\n" . $d['s']['business_name'];
	return $out;
}

function wcrm_doc_subject( $id ) {
	$d = wcrm_doc( $id );
	return $d['kind'] . ' ' . $d['number'] . ' from ' . $d['s']['business_name'] . ( $d['job'] ? ': ' . $d['job'] : '' );
}

/** Gmail compose link in the owner's account, to send personally. */
function wcrm_gmail_url( $id ) {
	$d = wcrm_doc( $id );
	return 'https://mail.google.com/mail/?' . http_build_query(
		array(
			'view'     => 'cm',
			'fs'       => 1,
			'authuser' => $d['s']['owner_email'],
			'to'       => $d['client']['email'],
			'su'       => wcrm_doc_subject( $id ),
			'body'     => wcrm_doc_text( $id ),
		),
		'',
		'&',
		PHP_QUERY_RFC3986
	);
}

/** Email the document to the client. Returns true or an error message. */
function wcrm_send_doc( $id ) {
	$d  = wcrm_doc( $id );
	$to = $d['client']['email'];
	if ( ! is_email( $to ) ) {
		return 'The client has no valid email address.';
	}
	$s       = $d['s'];
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( is_email( $s['from_email'] ) ) {
		$headers[] = 'From: ' . wcrm_header_name( $s['business_name'] ) . ' <' . $s['from_email'] . '>';
	}
	if ( is_email( $s['owner_email'] ) ) {
		if ( wcrm_reply_to_owner( $s ) ) {
			$headers[] = 'Reply-To: ' . wcrm_header_name( $s['business_name'] ) . ' <' . $s['owner_email'] . '>';
		}
		$headers[] = 'Bcc: ' . $s['owner_email'];
	}
	$intro = '<p style="font-family:Arial,Helvetica,sans-serif;font-size:14px">' . nl2br( esc_html( strtok( wcrm_doc_text( $id ), "\n" ) ) ) . '</p>'
		. '<p style="font-family:Arial,Helvetica,sans-serif;font-size:14px">' . esc_html( 'Quote' === $d['kind'] ? 'Your quote is below. Just reply to this email with any questions, or to go ahead.' : 'Your invoice is below. Just reply to this email with any questions.' ) . '</p><hr style="border:0;border-top:1px solid #e6e1da;margin:16px 0">';
	// A full HTML document (no external stylesheet: spam filters dislike it, and Gmail ignores it)
	// plus a plain-text version of the same content (HTML-only mail scores as spam).
	$html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( wcrm_doc_subject( $id ) ) . '</title></head>'
		. '<body style="margin:0;padding:16px;background:#ffffff">' . $intro . wcrm_render_doc( $id, array(), false ) . '</body></html>';
	$text = wcrm_doc_text( $id );
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$alt  = function ( $m ) use ( $text, $host ) {
		$m->AltBody = $text;
		if ( $host ) {
			$m->MessageID = '<' . wp_generate_uuid4() . '@' . $host . '>';
		}
	};
	add_action( 'phpmailer_init', $alt, 5 );
	$ok = wp_mail( $to, wcrm_doc_subject( $id ), $html, $headers );
	remove_action( 'phpmailer_init', $alt, 5 );
	return $ok ? true : 'The server did not accept the email.';
}

/**
 * Whether client replies are pointed at the owner's email with a Reply-To header.
 * A Reply-To on a free-mail domain (Gmail etc.) under a From on the site's domain is a strong spam
 * signal (SpamAssassin FREEMAIL_FORGED_REPLYTO, 2.5 points). So when the From address is a real
 * mailbox sent through SMTP, there is no Reply-To: replies land in that mailbox (forward it to
 * yourself). Without a mailbox the Reply-To stays, or replies would bounce.
 */
function wcrm_reply_to_owner( $s ) {
	$from  = strtolower( (string) $s['from_email'] );
	$owner = strtolower( (string) $s['owner_email'] );
	if ( ! is_email( $owner ) || $owner === $from ) {
		return false;
	}
	return ! ( $from && $from === wcrm_smtp_address() );
}

/** A name safe for an email header. */
function wcrm_header_name( $name ) {
	$name = trim( preg_replace( '/[\r\n"<>]+/', ' ', (string) $name ) );
	return '"' . $name . '"';
}

/** Print view: the document on its own page; the browser saves it as PDF. */
add_action( 'admin_post_wcrm_print', function () {
	$id = (int) ( $_GET['id'] ?? 0 );
	if ( ! current_user_can( 'manage_options' ) || ! in_array( get_post_type( $id ), array( 'wcrm_quote', 'wcrm_invoice' ), true ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'wcrm_print_' . $id );
	$title = wcrm_doc( $id )['kind'] . ' ' . wcrm_get( $id, 'number' );
	?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title><?php echo esc_html( $title ); ?></title>
<style>
	body { margin: 0; padding: 32px 16px; background: #f4f1ec; }
	.sheet { background: #fff; max-width: 760px; margin: 0 auto; padding: 40px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
	.bar { max-width: 760px; margin: 0 auto 16px; font-family: Arial, sans-serif; display: flex; gap: 12px; align-items: center; }
	.bar button { font-size: 15px; padding: 8px 18px; cursor: pointer; }
	@media print { body { background: #fff; padding: 0; } .sheet { box-shadow: none; padding: 0; } .bar { display: none; } }
</style></head>
<body>
	<div class="bar"><button onclick="window.print()">Print / Save as PDF</button><span>In the print window, choose "Save as PDF" to get a file to attach.</span></div>
	<div class="sheet"><?php echo wcrm_render_doc( $id ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
</body></html>
	<?php
	exit;
} );

function wcrm_print_url( $id ) {
	return wp_nonce_url( admin_url( 'admin-post.php?action=wcrm_print&id=' . (int) $id ), 'wcrm_print_' . (int) $id );
}
