<?php
/**
 * Settings: business details, taxes, pricing rules, and one rate card per calculator.
 * Stored in two options: wcrm_settings (array) and wcrm_rates (calculator id => rates).
 * Private details (email, phone, payment instructions) live here, never in the code.
 */

defined( 'ABSPATH' ) || exit;

function wcrm_setting_defaults() {
	$host = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return array(
		// Business.
		'business_name'      => get_bloginfo( 'name' ),
		'tagline'            => get_bloginfo( 'description' ),
		'logo'               => 0, // Media library attachment ID; shown at the top of documents.
		// Look of documents; empty = the theme's (filter wcrm_doc_style) or the plain defaults.
		'doc_accent'         => '',
		'doc_highlight'      => '',
		'doc_paper'          => '',
		'doc_head_font'      => '',
		'doc_body_font'      => '',
		'owner_email'        => get_option( 'admin_email' ),
		'phone'              => '',
		'address'            => '',
		'website'            => home_url( '/' ),
		'from_email'         => 'invoices@' . $host,
		'prefix'             => wcrm_initials( get_bloginfo( 'name' ) ) ?: 'WS',
		// Documents.
		'quote_valid_days'   => 14,
		'quote_terms'        => "Quote valid for 14 days from the date above.\nPayment due on pickup/delivery.",
		'invoice_due_days'   => 0,
		'invoice_terms'      => 'Payment due on pickup/delivery.',
		'payment'            => '',
		'thanks'             => 'Thank you for your business!',
		// Pricing rules (shared by every calculator).
		'default_calculator' => 'laser',
		'rush_pct'           => 25,
		'breaks'             => '10:10, 50:15',
		'breaks_default'     => 1,
		'minimum'            => 40,
		'minimum_default'    => 1,
		// Taxes. BC: GST 5 % (federal) and PST 7 % (provincial), both charged on the price.
		// Only charge a tax you are registered for; the numbers are printed on invoices.
		'taxes'              => array(
			array( 'label' => 'GST', 'rate' => 5, 'number' => '', 'default' => 0 ),
			array( 'label' => 'PST', 'rate' => 7, 'number' => '', 'default' => 0 ),
			array( 'label' => '', 'rate' => 0, 'number' => '', 'default' => 0 ),
		),
	);
}

/** "Robot Café" -> "RC": first letter of each word, A-Z only. */
function wcrm_initials( $name ) {
	$out = '';
	foreach ( preg_split( '/\s+/', remove_accents( (string) $name ) ) as $w ) {
		if ( preg_match( '/[A-Za-z0-9]/', $w, $m ) ) {
			$out .= strtoupper( $m[0] );
		}
	}
	return substr( $out, 0, 4 );
}

/** All settings, defaults filled in. */
function wcrm_settings() {
	$saved = get_option( 'wcrm_settings', array() );
	$s     = array_merge( wcrm_setting_defaults(), is_array( $saved ) ? $saved : array() );
	$s['taxes'] = array_values( array_filter( (array) $s['taxes'], fn( $t ) => is_array( $t ) ) );
	return $s;
}

function wcrm_setting( $key ) {
	$s = wcrm_settings();
	return $s[ $key ] ?? null;
}

/** Taxes that have a name and a rate, with their index as key (used by quote checkboxes). */
function wcrm_taxes() {
	$out = array();
	foreach ( wcrm_settings()['taxes'] as $i => $t ) {
		if ( '' !== trim( (string) $t['label'] ) && (float) $t['rate'] > 0 ) {
			$out[ $i ] = $t;
		}
	}
	return $out;
}

/** Saved rate card for a calculator (raw; the calculator fills defaults). */
function wcrm_rates( $calc_id ) {
	$all = get_option( 'wcrm_rates', array() );
	return is_array( $all[ $calc_id ] ?? null ) ? $all[ $calc_id ] : array();
}

/** Settings page. */
function wcrm_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s     = wcrm_settings();
	$calcs = wcrm_calculators();
	$tab   = sanitize_key( $_GET['tab'] ?? 'business' ); // phpcs:ignore WordPress.Security.NonceVerification
	$tabs  = array( 'business' => 'Business', 'pricing' => 'Pricing & tax' );
	foreach ( $calcs as $c ) {
		$tabs[ 'calc_' . $c->id() ] = $c->label();
	}
	if ( ! isset( $tabs[ $tab ] ) ) {
		$tab = 'business';
	}
	$field = function ( $key, $label, $type = 'text', $help = '' ) use ( $s ) {
		$v = $s[ $key ] ?? '';
		echo '<tr><th scope="row"><label for="wcrm-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) {
			echo '<textarea class="large-text" rows="4" id="wcrm-' . esc_attr( $key ) . '" name="s[' . esc_attr( $key ) . ']">' . esc_textarea( $v ) . '</textarea>';
		} elseif ( 'checkbox' === $type ) {
			echo '<label><input type="checkbox" id="wcrm-' . esc_attr( $key ) . '" name="s[' . esc_attr( $key ) . ']" value="1"' . checked( ! empty( $v ), true, false ) . '> ' . esc_html( $help ) . '</label>';
			$help = '';
		} else {
			$extra = 'number' === $type ? ' step="any" min="0" class="small-text"' : ' class="regular-text"';
			echo '<input type="' . esc_attr( $type ) . '" id="wcrm-' . esc_attr( $key ) . '" name="s[' . esc_attr( $key ) . ']" value="' . esc_attr( $v ) . '"' . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	};
	?>
	<div class="wrap wcrm">
		<h1>CRM settings</h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Saved.</p></div>
		<?php endif; ?>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $k => $label ) : ?>
				<a class="nav-tab<?php echo $k === $tab ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=wcrm-settings&tab=' . $k ) ); ?>"><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wcrm_save_settings">
			<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
			<?php wp_nonce_field( 'wcrm_settings' ); ?>
			<table class="form-table" role="presentation">
			<?php
			if ( 'business' === $tab ) {
				$field( 'business_name', 'Business name' );
				$field( 'tagline', 'Tagline', 'text', 'Under the name on quotes and invoices, e.g. "Laser cutting & engraving".' );
				$logo = (int) wcrm_setting( 'logo' );
				$src  = $logo ? wp_get_attachment_image_url( $logo, 'medium' ) : '';
				echo '<tr><th scope="row">Logo</th><td class="wcrm-logo">';
				echo '<input type="hidden" name="s[logo]" value="' . esc_attr( $logo ?: '' ) . '">';
				echo '<img src="' . esc_url( (string) $src ) . '" alt="" style="max-height:80px;max-width:240px;display:' . ( $src ? 'block' : 'none' ) . ';margin-bottom:8px">';
				echo '<button type="button" class="button wcrm-logo-pick">Choose logo</button> ';
				echo '<button type="button" class="button-link wcrm-logo-clear"' . ( $src ? '' : ' hidden' ) . '>Remove</button>';
				echo '<p class="description">Shown at the top of quotes and invoices (print view and email). A PNG with a transparent or white background, about 400 px wide, works best. Click Save after choosing.</p>';
				echo '</td></tr>';
				$field( 'owner_email', 'Your email', 'email', 'Shown on documents. Replies from clients come here, and you get a copy (BCC) of everything sent.' );
				$field( 'phone', 'Phone' );
				$field( 'address', 'Address', 'textarea', 'Optional. Shown on documents.' );
				$field( 'website', 'Website', 'url' );
				$field( 'from_email', 'Send from', 'email', 'The address clients see as the sender. It must be on this site\'s domain so the mail passes spam checks; best is a real mailbox with that address, sent through it (see the manual: Mail that reaches the inbox), forwarding replies to you. Without one, replies go to your email.' );
				$field( 'prefix', 'Number prefix', 'text', 'Quotes are numbered PREFIX-Q-2026-001, invoices PREFIX-2026-001.' );
				$field( 'quote_valid_days', 'Quote valid for (days)', 'number' );
				$field( 'quote_terms', 'Quote terms', 'textarea', 'One per line. Calculator notes (e.g. customer-supplied material) are added automatically.' );
				$field( 'invoice_due_days', 'Invoice due after (days)', 'number', '0 = due on pickup/delivery.' );
				$field( 'invoice_terms', 'Invoice terms', 'textarea' );
				$field( 'payment', 'How to pay', 'textarea', 'Printed on invoices, e.g. "e-Transfer to you@example.com" and "Cash on pickup". One per line.' );
				$field( 'thanks', 'Closing line', 'text' );
				$now = function_exists( 'wcrm_doc_style' ) ? wcrm_doc_style() : array();
				echo '<tr><th colspan="2"><h2 style="margin:12px 0 0">Look of quotes and invoices</h2><p class="description" style="font-weight:normal">Leave empty to use the website theme’s colours and fonts' . ( $now ? ' (now: ' . esc_html( $now['accent'] . ', ' . $now['highlight'] . ', ' . ( $now['head_font'] ?: 'Arial' ) . ' / ' . ( $now['body_font'] ?: 'Arial' ) ) . ')' : '' ) . '.</p></th></tr>';
				$field( 'doc_accent', 'Main colour', 'text', 'e.g. #c63f5c. Document title, headings and the line under the header.' );
				$field( 'doc_highlight', 'Highlight colour', 'text', 'e.g. #ef9631. The glowing dot and the total amount.' );
				$field( 'doc_paper', 'Page colour', 'text', 'e.g. #f6f2ea, or #ffffff for plain white.' );
				$field( 'doc_head_font', 'Heading font', 'text', 'A Google Fonts name, e.g. Chakra Petch. Email programs that cannot load it fall back to Arial.' );
				$field( 'doc_body_font', 'Text font', 'text', 'A Google Fonts name, e.g. DM Sans.' );
			} elseif ( 'pricing' === $tab ) {
				$calc_opts = '';
				foreach ( $calcs as $c ) {
					$calc_opts .= '<option value="' . esc_attr( $c->id() ) . '"' . selected( $s['default_calculator'], $c->id(), false ) . '>' . esc_html( $c->label() ) . '</option>';
				}
				echo '<tr><th scope="row">Default calculator</th><td><select name="s[default_calculator]">' . $calc_opts . '<option value=""' . selected( $s['default_calculator'], '', false ) . '>None (type the lines)</option></select></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
				$field( 'rush_pct', 'Rush surcharge (%)', 'number', 'Added to the subtotal when a quote is marked rush. Suggested 25-50 %.' );
				$field( 'breaks', 'Quantity breaks', 'text', '"From pieces : % off", e.g. 10:10, 50:15 = 10 % off from 10 pieces, 15 % off from 50.' );
				$field( 'breaks_default', 'Use quantity breaks', 'checkbox', 'Ticked on new quotes' );
				$field( 'minimum', 'Minimum order ($)', 'number', 'A quote below this is raised to it. Suggested $30-50.' );
				$field( 'minimum_default', 'Use the minimum', 'checkbox', 'Ticked on new quotes (untick on a quote to charge the actual price)' );
				echo '<tr><th scope="row">Taxes</th><td><p class="description">BC: GST 5 % and PST 7 %, both on the price. Charge only a tax you are registered for, and put your registration number here: it is printed on invoices. "On by default" ticks it on new quotes.</p><table class="wcrm-taxes"><tr><th>Name</th><th>Rate %</th><th>Registration number</th><th>On by default</th></tr>';
				foreach ( $s['taxes'] as $i => $t ) {
					printf(
						'<tr><td><input name="s[taxes][%1$d][label]" value="%2$s" class="small-text"></td><td><input type="number" step="any" min="0" name="s[taxes][%1$d][rate]" value="%3$s" class="small-text"></td><td><input name="s[taxes][%1$d][number]" value="%4$s"></td><td><input type="checkbox" name="s[taxes][%1$d][default]" value="1"%5$s></td></tr>',
						(int) $i,
						esc_attr( $t['label'] ),
						esc_attr( $t['rate'] ),
						esc_attr( $t['number'] ),
						checked( ! empty( $t['default'] ), true, false )
					);
				}
				echo '</table></td></tr>';
			} else {
				$calc  = $calcs[ substr( $tab, 5 ) ];
				$rates = $calc->clean_rates( wcrm_rates( $calc->id() ) );
				echo '<tr><td colspan="2"><p class="description">Rate card for ' . esc_html( $calc->label() ) . '. Changes apply to quotes saved from now on; quotes already sent keep their amounts.</p></td></tr>';
				foreach ( $calc->rates() as $key => $f ) {
					printf(
						'<tr><th scope="row"><label for="r-%1$s">%2$s</label></th><td><input type="number" step="any" min="0" class="small-text" id="r-%1$s" name="r[%1$s]" value="%3$s"> <span class="description">%4$s (default %5$s)</span></td></tr>',
						esc_attr( $key ),
						esc_html( $f['label'] ),
						esc_attr( $rates[ $key ] ),
						esc_html( $f['help'] ?? '' ),
						esc_html( $f['default'] )
					);
				}
				echo '<input type="hidden" name="calc" value="' . esc_attr( $calc->id() ) . '">';
			}
			?>
			</table>
			<?php submit_button( 'Save' ); ?>
		</form>
		<?php if ( 'business' !== $tab && 'pricing' !== $tab ) : ?>
			<p class="description">More calculators: put a PHP file in <code>wp-content/workshop-crm-calculators/</code> (see the example at the top of the plugin's <code>includes/calculators.php</code>).</p>
		<?php endif; ?>
	</div>
	<?php
}

add_action( 'admin_post_wcrm_save_settings', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'wcrm_settings' );
	$tab = sanitize_key( $_POST['tab'] ?? 'business' );
	if ( isset( $_POST['calc'] ) ) {
		$calc = wcrm_calculator( sanitize_key( $_POST['calc'] ) );
		if ( $calc ) {
			$all   = get_option( 'wcrm_rates', array() );
			$all   = is_array( $all ) ? $all : array();
			$rates = array();
			foreach ( $calc->rates() as $key => $f ) {
				$v             = wp_unslash( $_POST['r'][ $key ] ?? '' );
				$rates[ $key ] = '' === $v ? '' : (float) $v;
			}
			$all[ $calc->id() ] = $rates;
			update_option( 'wcrm_rates', $all, false );
		}
	} else {
		$in  = wp_unslash( $_POST['s'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$s   = wcrm_settings();
		$txt = array( 'business_name', 'tagline', 'phone', 'prefix', 'thanks', 'breaks', 'default_calculator' );
		$big = array( 'address', 'quote_terms', 'invoice_terms', 'payment' );
		$num = array( 'quote_valid_days', 'invoice_due_days', 'rush_pct', 'minimum' );
		foreach ( array( 'doc_accent', 'doc_highlight', 'doc_paper' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$s[ $k ] = (string) sanitize_hex_color( trim( $in[ $k ] ) );
			}
		}
		foreach ( array( 'doc_head_font', 'doc_body_font' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$s[ $k ] = trim( preg_replace( '/[^A-Za-z0-9 ]/', '', $in[ $k ] ) );
			}
		}
		if ( isset( $in['logo'] ) ) {
			$logo      = absint( $in['logo'] );
			$s['logo'] = $logo && wp_attachment_is_image( $logo ) ? $logo : 0;
		}
		$chk = array( 'pricing' => array( 'breaks_default', 'minimum_default' ) );
		foreach ( $txt as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$s[ $k ] = sanitize_text_field( $in[ $k ] );
			}
		}
		foreach ( $big as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$s[ $k ] = sanitize_textarea_field( $in[ $k ] );
			}
		}
		foreach ( $num as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$s[ $k ] = max( 0, (float) $in[ $k ] );
			}
		}
		foreach ( array( 'owner_email', 'from_email' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				$s[ $k ] = sanitize_email( $in[ $k ] );
			}
		}
		if ( isset( $in['website'] ) ) {
			$s['website'] = esc_url_raw( $in['website'] );
		}
		foreach ( $chk[ $tab ] ?? array() as $k ) {
			$s[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		if ( 'pricing' === $tab ) {
			$s['prefix'] = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $s['prefix'] ) );
			$taxes       = array();
			foreach ( (array) ( $in['taxes'] ?? array() ) as $t ) {
				$taxes[] = array(
					'label'   => sanitize_text_field( $t['label'] ?? '' ),
					'rate'    => max( 0, (float) ( $t['rate'] ?? 0 ) ),
					'number'  => sanitize_text_field( $t['number'] ?? '' ),
					'default' => empty( $t['default'] ) ? 0 : 1,
				);
			}
			$s['taxes'] = $taxes;
		}
		$s['prefix'] = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $s['prefix'] ) );
		update_option( 'wcrm_settings', $s, false );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=wcrm-settings&tab=' . $tab . '&saved=1' ) );
	exit;
} );
