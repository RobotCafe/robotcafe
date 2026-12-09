<?php
/**
 * Quote and invoice documents: one layout used for the print view (save as PDF from the
 * browser), the email sent to the client, and a plain-text version for "Open in Gmail".
 *
 * Sending: From "<business> <from_email>" (on the site's domain, so it passes spam checks),
 * Reply-To the owner's email, BCC the owner. "Open in Gmail" instead opens a Gmail draft in the
 * owner's own account to send personally (attach the PDF from the print view).
 */

defined( 'ABSPATH' ) || exit;

/** Everything a document shows. */
function wcrm_doc( $id ) {
	$type      = get_post_type( $id );
	$client_id = (int) wcrm_get( $id, 'client_id' );
	$result    = wcrm_get( $id, 'result', array() );
	if ( ! $result ) {
		$result = wcrm_compute( $id );
	}
	$s     = wcrm_settings();
	$terms = array_filter( array_map( 'trim', explode( "\n", (string) ( 'wcrm_quote' === $type ? $s['quote_terms'] : $s['invoice_terms'] ) ) ) );
	$terms = array_merge( $terms, (array) wcrm_get( $id, 'calc_terms', array() ) );
	if ( ! empty( $result['credit'] ) ) {
		$terms[] = 'New client pricing applied to first order.';
	}
	return array(
		'id'       => $id,
		'type'     => $type,
		'kind'     => 'wcrm_quote' === $type ? 'Quote' : 'Invoice',
		'number'   => wcrm_get( $id, 'number' ),
		'date'     => wcrm_get( $id, 'date' ),
		'until'    => wcrm_get( $id, 'wcrm_quote' === $type ? 'valid_until' : 'due' ),
		'job'      => wcrm_get( $id, 'job' ),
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

/** The document as HTML with inline styles (works in email and in print). */
function wcrm_render_doc( $id ) {
	$d   = wcrm_doc( $id );
	$s   = $d['s'];
	$r   = $d['r'];
	$c   = $d['client'];
	$td  = 'padding:6px 0;border-bottom:1px solid #e6e1da;';
	$num = 'text-align:right;white-space:nowrap;';
	ob_start();
	?>
<div style="font-family:Arial,Helvetica,sans-serif;color:#1d1917;max-width:680px;margin:0 auto;font-size:14px;line-height:1.45">
	<table role="presentation" style="width:100%;border-collapse:collapse"><tr>
		<td style="vertical-align:top">
			<div style="font-size:22px;font-weight:bold"><?php echo esc_html( $s['business_name'] ); ?></div>
			<?php if ( $s['tagline'] ) : ?><div style="color:#6b625a"><?php echo esc_html( $s['tagline'] ); ?></div><?php endif; ?>
			<div style="color:#6b625a;font-size:13px">
				<?php echo esc_html( implode( '  |  ', array_filter( array( $s['owner_email'], $s['phone'] ) ) ) ); ?>
				<?php if ( $s['address'] ) : ?><br><?php echo nl2br( esc_html( $s['address'] ) ); ?><?php endif; ?>
			</div>
		</td>
		<td style="vertical-align:top;text-align:right">
			<div style="font-size:26px;font-weight:bold;letter-spacing:2px"><?php echo esc_html( strtoupper( $d['kind'] ) ); ?></div>
			<?php if ( 'paid' === $d['status'] ) : ?>
				<div style="display:inline-block;margin-top:4px;padding:2px 10px;border:2px solid #2e7d32;color:#2e7d32;font-weight:bold;border-radius:4px">PAID<?php echo $d['paid_on'] ? ' ' . esc_html( wcrm_date_text( $d['paid_on'] ) ) : ''; ?></div>
			<?php endif; ?>
		</td>
	</tr></table>

	<table role="presentation" style="margin:18px 0;border-collapse:collapse;font-size:14px">
		<?php
		$meta = array(
			$d['kind'] . ' #' => $d['number'],
			'Date'            => wcrm_date_text( $d['date'] ),
			( 'wcrm_quote' === $d['type'] ? 'Valid until' : 'Due' ) => $d['until'] ? wcrm_date_text( $d['until'] ) : ( 'wcrm_invoice' === $d['type'] ? 'On pickup/delivery' : '' ),
			'Prepared for'    => trim( $c['name'] . ( $c['company'] ? ', ' . $c['company'] : '' ) ),
			'Job'             => $d['job'],
		);
		foreach ( $meta as $k => $v ) {
			if ( '' !== (string) $v ) {
				echo '<tr><td style="padding:2px 18px 2px 0;color:#6b625a">' . esc_html( $k ) . '</td><td style="padding:2px 0;font-weight:bold">' . esc_html( $v ) . '</td></tr>';
			}
		}
		?>
	</table>

	<table role="presentation" style="width:100%;border-collapse:collapse">
		<tr><th style="<?php echo esc_attr( $td ); ?>text-align:left;border-bottom:2px solid #1d1917">Description</th><th style="<?php echo esc_attr( $td . $num ); ?>border-bottom:2px solid #1d1917">Amount</th></tr>
		<?php foreach ( $r['lines'] as $l ) : ?>
			<tr><td style="<?php echo esc_attr( $td ); ?>"><?php echo esc_html( $l['desc'] ); ?></td><td style="<?php echo esc_attr( $td . $num ); ?>"><?php echo esc_html( wcrm_price_text( $l['amount'] ) ); ?></td></tr>
		<?php endforeach; ?>
		<?php foreach ( wcrm_total_rows( $r ) as $row ) : ?>
			<?php
			$style = 'total' === $row[2] ? 'padding:10px 0;font-size:17px;font-weight:bold;border-top:2px solid #1d1917;' : ( 'sub' === $row[2] ? $td . 'font-weight:bold;' : $td );
			?>
			<tr><td style="<?php echo esc_attr( $style ); ?>text-align:right;padding-right:18px"><?php echo esc_html( $row[0] ); ?></td><td style="<?php echo esc_attr( $style . $num ); ?>"><?php echo esc_html( wcrm_price_text( $row[1] ) ); ?></td></tr>
		<?php endforeach; ?>
	</table>

	<?php if ( $d['payment'] && 'paid' !== $d['status'] ) : ?>
		<h3 style="font-size:15px;margin:22px 0 4px">How to pay</h3>
		<?php foreach ( $d['payment'] as $p ) : ?><div><?php echo esc_html( $p ); ?></div><?php endforeach; ?>
		<div style="color:#6b625a;font-size:13px">Please put <?php echo esc_html( $d['number'] ); ?> in the message.</div>
	<?php endif; ?>
	<?php if ( 'paid' === $d['status'] && $d['paid_by'] ) : ?>
		<p style="margin-top:22px">Paid by <?php echo esc_html( $d['paid_by'] ); ?><?php echo $d['paid_on'] ? ' on ' . esc_html( wcrm_date_text( $d['paid_on'] ) ) : ''; ?>. Thank you!</p>
	<?php endif; ?>
	<?php if ( $d['terms'] ) : ?>
		<h3 style="font-size:15px;margin:22px 0 4px">Terms</h3>
		<?php foreach ( $d['terms'] as $t ) : ?><div style="font-size:13px"><?php echo esc_html( $t ); ?></div><?php endforeach; ?>
	<?php endif; ?>
	<?php if ( $s['thanks'] ) : ?><p style="margin-top:24px;font-weight:bold"><?php echo esc_html( $s['thanks'] ); ?></p><?php endif; ?>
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
		$headers[] = 'Reply-To: ' . wcrm_header_name( $s['business_name'] ) . ' <' . $s['owner_email'] . '>';
		$headers[] = 'Bcc: ' . $s['owner_email'];
	}
	$intro = '<p style="font-family:Arial,Helvetica,sans-serif;font-size:14px">' . nl2br( esc_html( strtok( wcrm_doc_text( $id ), "\n" ) ) ) . '</p>'
		. '<p style="font-family:Arial,Helvetica,sans-serif;font-size:14px">' . esc_html( 'Quote' === $d['kind'] ? 'Your quote is below. Just reply to this email with any questions, or to go ahead.' : 'Your invoice is below. Just reply to this email with any questions.' ) . '</p><hr style="border:0;border-top:1px solid #e6e1da;margin:16px 0">';
	$ok    = wp_mail( $to, wcrm_doc_subject( $id ), '<!DOCTYPE html><html><body>' . $intro . wcrm_render_doc( $id ) . '</body></html>', $headers );
	return $ok ? true : 'The server did not accept the email.';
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
